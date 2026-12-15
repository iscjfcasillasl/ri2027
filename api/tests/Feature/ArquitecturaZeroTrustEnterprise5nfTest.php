<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\Participantes\RegistrarParticipanteAction;
use App\Actions\Planteles\ActualizarPlantelAction;
use App\Filament\Admin\Resources\PreregistroResource;
use App\Models\Vistas\VwConvocatoriaResumen;
use App\Models\Vistas\VwPlantelDetalle;
use App\Models\Vistas\VwPreregistroDetalle;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ArquitecturaZeroTrustEnterprise5nfTest extends TestCase
{
    #[Test]
    public function readonly_view_model_bloquea_mutaciones_directas_de_orm(): void
    {
        $modelo = new VwConvocatoriaResumen();

        // 1. Bloqueo de create()
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Acceso Denegado (Zero-Trust Data Layer)');
        VwConvocatoriaResumen::create(['cve_convocatoria' => 'TEST']);
    }

    #[Test]
    public function readonly_view_model_bloquea_guardado_y_eliminacion(): void
    {
        $registro = VwConvocatoriaResumen::first();
        $this->assertNotNull($registro);

        // Bloqueo de save()
        try {
            $registro->save();
            $this->fail('Se esperaba RuntimeException al intentar save() en vista.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('Acceso Denegado', $e->getMessage());
        }

        // Bloqueo de delete()
        try {
            $registro->delete();
            $this->fail('Se esperaba RuntimeException al intentar delete() en vista.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('Prohibido eliminar registros desde la plataforma web', $e->getMessage());
        }
    }

    #[Test]
    public function funcion_mysql_validar_curp_ejecuta_validacion_formal_renapo(): void
    {
        $curpValida = DB::selectOne("SELECT fn_validar_curp('CALF791229HNTSML00') AS es_valida")->es_valida;
        $this->assertEquals(1, $curpValida, 'Debe ser válida según el patrón RENAPO');

        $curpInvalida = DB::selectOne("SELECT fn_validar_curp('CALF791229XXXXX') AS es_valida")->es_valida;
        $this->assertEquals(0, $curpInvalida, 'Debe ser rechazada por longitud o formato incorrecto');
    }

    #[Test]
    public function funcion_mysql_generar_folio_compacto_retorna_nueve_caracteres_base32(): void
    {
        $folio = DB::selectOne("SELECT fn_generar_folio_compacto('RI27', 'TEST:CONVOCATORIA:123') AS folio")->folio;

        $this->assertSame(9, strlen($folio));
        $this->assertMatchesRegularExpression('/^RI27-[23456789ABCDEFGHJKLMNPQRSTUVWXYZ]{4}$/', $folio);
        $this->assertDoesNotMatchRegularExpression('/[0O1I]/', substr($folio, 5));
    }

    #[Test]
    public function registrar_participante_action_invoca_sp_y_retorna_folio_atomico(): void
    {
        $action = app(RegistrarParticipanteAction::class);
        $curpPrueba = 'ZTST010101HNNEEE02';

        // Aislamiento: el SP confirma su propia transacción (no participa del
        // DatabaseTransactions de otros tests), por lo que se eliminan registros
        // previos del CURP de prueba para evitar colisiones del folio determinista
        // cuando cambia la convocatoria activa (CRI2027 → CONV2027, PLA-050).
        $foliosPrevios = DB::table('inscripciones')
            ->where('curp_alumno', $curpPrueba)
            ->pluck('folio_inscripcion');

        if ($foliosPrevios->isNotEmpty()) {
            DB::table('inscripciones_ejes')->whereIn('folio_inscripcion', $foliosPrevios)->delete();
            DB::table('inscripciones')->whereIn('folio_inscripcion', $foliosPrevios)->delete();
        }

        $folio = $action->execute([
            'cve_convocatoria' => 'CONV2027',
            'curp' => $curpPrueba,
            'nombres' => 'MARIA FERNANDA',
            'primer_apellido' => 'LOPEZ',
            'segundo_apellido' => 'SOTO',
            'correo_electronico' => 'mflopez_zt@nortenayarit.tecnm.mx',
            'telefono_contacto' => '3119876543',
            'cve_institucion' => '18UBH0017C',
            'cve_categoria' => 'MAT',
            'nombre_equipo' => 'Equipo Delfines',
            'nombre_asesor' => 'Mtro. Pérez',
        ], '127.0.0.1');

        $this->assertNotNull($folio);
        $this->assertSame(9, strlen($folio));
        $this->assertStringStartsWith('RI27-', $folio);

        // Validar que la vista de consumo consolidada refleja el registro inmediatamente
        $registroVista = VwPreregistroDetalle::where('folio_preregistro', $folio)->first();
        $this->assertNotNull($registroVista);
        $this->assertSame($curpPrueba, $registroVista->curp);
        $this->assertSame('MARIA FERNANDA LOPEZ SOTO', $registroVista->nombre_completo);
        $this->assertSame('IR', $registroVista->estado_registro);
    }

    #[Test]
    public function actualizacion_de_plantel_dispara_on_update_cascade_y_auditoria_sha256(): void
    {
        // 1. Obtener un plantel de prueba
        $plantel = DB::table('planteles_medio_superior')->first();
        $this->assertNotNull($plantel);
        $cveOriginal = $plantel->clave_plantel;
        $cveTemporal = $cveOriginal . 'X';

        $action = app(ActualizarPlantelAction::class);

        // 2. Modificar la clave natural del plantel
        $action->execute($cveOriginal, [
            'cve_institucion' => $cveTemporal,
            'nombre_institucion' => $plantel->nombre,
            'cve_subsistema' => $plantel->codigo_subsistema,
            'codigo_postal' => $plantel->codigo_postal,
            'id_asentamiento' => $plantel->id_asentamiento,
        ]);

        // 3. Validar que la bitácora inmutable registró el hash SHA-256 del evento
        $bitacora = DB::table('bitacora_auditoria_sistema')
            ->where('nombre_tabla', 'planteles_medio_superior')
            ->where('tipo_operacion', 'UPDATE_PK')
            ->where('clave_primaria_anterior', $cveOriginal)
            ->where('clave_primaria_nueva', $cveTemporal)
            ->first();

        $this->assertNotNull($bitacora, 'El trigger trg_planteles_medio_superior_au_auditoria debió registrar el evento en bitacora_auditoria_sistema');
        $this->assertSame(64, strlen($bitacora->hash_evento), 'El hash_evento debe ser un digest SHA-256 de 64 caracteres hex');

        // 4. Revertir para mantener la integridad de los datos
        $action->execute($cveTemporal, [
            'cve_institucion' => $cveOriginal,
            'nombre_institucion' => $plantel->nombre,
            'cve_subsistema' => $plantel->codigo_subsistema,
            'codigo_postal' => $plantel->codigo_postal,
            'id_asentamiento' => $plantel->id_asentamiento,
        ]);
    }

    #[Test]
    public function preregistro_resource_de_filament_prohibe_borrado_de_raiz(): void
    {
        $registro = VwPreregistroDetalle::first();
        $this->assertNotNull($registro);

        $this->assertFalse(PreregistroResource::canDelete($registro));
        $this->assertFalse(PreregistroResource::canDeleteAny());
    }

    #[Test]
    public function vistas_sql_de_consumo_responden_correctamente(): void
    {
        $totalConvocatorias = VwConvocatoriaResumen::count();
        $this->assertGreaterThan(0, $totalConvocatorias);

        $totalPlanteles = VwPlantelDetalle::count();
        $this->assertGreaterThan(0, $totalPlanteles);

        $totalPreregistros = VwPreregistroDetalle::count();
        $this->assertGreaterThan(0, $totalPreregistros);
    }
}
