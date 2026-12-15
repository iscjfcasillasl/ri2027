<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Director;
use App\Models\DocumentoExpedido;
use App\Models\HistorialDirectorPlantel;
use App\Models\IdentidadInstitucional;
use App\Models\Persona;
use App\Models\PlantelConfiguracion;
use App\Models\PlantelMedioSuperior;
use App\Models\PlantillaReconocimiento;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class GestionPlantelesDirectoresReconocimientosTest extends TestCase
{
    /**
     * Test 1: Los planteles de EMS se listan en su totalidad y resuelven sus directores y configuración.
     */
    public function test_planteles_ems_resuelven_configuracion_e_historial_directores(): void
    {
        $plantel = PlantelMedioSuperior::first();
        $this->assertNotNull($plantel, 'Debe existir al menos un plantel de EMS en la base de datos.');

        $this->assertNotEmpty($plantel->clave_plantel);
        $this->assertNotEmpty($plantel->nombre);

        // Relación configuracion
        $config = $plantel->configuracion;
        // Puede ser null o instancia de PlantelConfiguracion
        if ($config) {
            $this->assertInstanceOf(PlantelConfiguracion::class, $config);
        }

        // Relación historicoDirectores
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Collection::class, $plantel->historicoDirectores);
    }

    /**
     * Test 2: Asignación y registro de un director con su periodo histórico de mandato.
     */
    public function test_asignacion_y_registro_de_director_con_periodo(): void
    {
        $plantel = PlantelMedioSuperior::firstOrFail();
        $curpTest = 'DIRT990101HNNRXX01';

        // 1. Crear persona para director
        Persona::updateOrCreate(
            ['curp' => $curpTest],
            [
                'nombre' => 'DIRECTOR',
                'primer_apellido' => 'PRUEBA',
                'segundo_apellido' => 'ITNN',
                'correo_electronico' => 'director.test@ems.edu.mx',
                'telefono' => '3191112233',
            ]
        );

        // 2. Crear director
        Director::updateOrCreate(
            ['curp' => $curpTest],
            [
                'correo_institucional' => 'director.test@ems.edu.mx',
                'telefono_oficina' => '3191112233',
            ]
        );

        // 3. Cerrar periodo activo previo si existe para este plantel y registrar periodo activo
        HistorialDirectorPlantel::where('clave_plantel', $plantel->clave_plantel)
            ->where('codigo_estado', 'ACT')
            ->update([
                'fecha_fin' => '2026-01-14',
                'codigo_estado' => 'CONC',
            ]);

        HistorialDirectorPlantel::updateOrCreate(
            [
                'curp' => $curpTest,
                'clave_plantel' => $plantel->clave_plantel,
                'fecha_inicio' => '2026-01-15',
            ],
            [
                'fecha_fin' => null,
                'codigo_estado' => 'ACT',
                'oficio_designacion' => 'OF-SEMS-TEST-001',
            ]
        );

        // 4. Actualizar en planteles_configuracion
        PlantelConfiguracion::updateOrCreate(
            ['clave_plantel' => $plantel->clave_plantel],
            ['curp_director_actual' => $curpTest]
        );

        // Verificar que el plantel resuelva su director activo
        $plantelActualizado = PlantelMedioSuperior::with('historicoDirectores.director.persona')->findOrFail($plantel->clave_plantel);
        $directorActivo = $plantelActualizado->historicoDirectores->firstWhere('codigo_estado', 'ACT');

        $this->assertNotNull($directorActivo);
        $this->assertEquals($curpTest, $directorActivo->curp);
        $this->assertEquals('DIRECTOR PRUEBA ITNN', $directorActivo->director->persona->nombre_completo);
    }

    /**
     * Test 3: Identidad Institucional del ITNN configurada con datos oficiales y logos.
     */
    public function test_identidad_institucional_itnn_persiste_metadatos_oficiales(): void
    {
        $itnn = IdentidadInstitucional::where('codigo_institucion', 'ITNN')->first();
        $this->assertNotNull($itnn, 'La identidad institucional del ITNN debe existir en la base de datos.');

        $this->assertEquals('ITNN', $itnn->siglas);
        $this->assertStringContainsString('Instituto Tecnológico del Norte de Nayarit', $itnn->nombre_oficial);
        $this->assertNotEmpty($itnn->lema);
        $this->assertNotEmpty($itnn->direccion_fiscal);
        $this->assertNotEmpty($itnn->telefono_contacto);
        $this->assertTrue((bool) $itnn->activo);
    }

    /**
     * Test 4: Procedimiento almacenado sp_expedir_documento_foliado y firma digital SHA-256.
     */
    public function test_sp_expedir_documento_foliado_genera_folio_sello_y_qr(): void
    {
        $plantilla = PlantillaReconocimiento::where('codigo_plantilla', 'PLANTILLA-DIPLOMA-RI2027')->first();
        $this->assertNotNull($plantilla);

        $plantel = PlantelMedioSuperior::firstOrFail();

        // Invocar SP
        DB::statement('CALL sp_expedir_documento_foliado(?, ?, ?, ?, ?, ?, ?, @folio, @sello, @qr)', [
            'PLANTILLA-DIPLOMA-RI2027',
            'ALUMNO',
            'ADMI010101HNNSXX01',
            $plantel->clave_plantel,
            'MARIA ELENA SANCHEZ LOPEZ',
            'Primer Lugar Regional en Ciencias Básicas',
            'ADMI010101HNNSXX01',
        ]);

        $res = DB::select('SELECT @folio as folio, @sello as sello, @qr as qr')[0];

        $this->assertNotEmpty($res->folio);
        $this->assertTrue(
            str_starts_with($res->folio, 'ITNN-2027-DIPL-') || str_starts_with($res->folio, 'FOL-RI27-DIP-'),
            "El folio generado [{$res->folio}] debe cumplir con la máscara institucional de Libro Maestro."
        );
        $this->assertEquals(64, strlen($res->sello), 'El sello digital debe ser un hash SHA-256 de 64 caracteres.');
        $this->assertStringContainsString('/verificar-documento/' . $res->folio, $res->qr);

        // Verificar registro en la vista consolidada
        $documento = DB::table('vw_documentos_expedidos_detalle')
            ->where('folio_documento', $res->folio)
            ->first();

        $this->assertNotNull($documento);
        $this->assertEquals('MARIA ELENA SANCHEZ LOPEZ', $documento->nombre_impreso_destinatario);
        $this->assertEquals('Primer Lugar Regional en Ciencias Básicas', $documento->texto_distincion);
        $this->assertEquals('EMITIDO', $documento->codigo_estado);
    }

    /**
     * Test 5: Ruta pública de verificación con QR /verificar-documento/{folio}.
     */
    public function test_ruta_publica_verificacion_documento_muestra_autenticidad(): void
    {
        // 1. Obtener un documento expedido
        $doc = DocumentoExpedido::first();
        $this->assertNotNull($doc, 'Debe existir un documento expedido para verificar.');

        // 2. Consultar URL con folio válido
        $response = $this->get('/verificar-documento/' . $doc->folio_documento);
        $response->assertStatus(200);
        $response->assertSee('Documento Auténtico y Verificado');
        $response->assertSee($doc->folio_documento);
        $response->assertSee($doc->nombre_impreso_destinatario);
        $response->assertSee('Sello Digital Criptográfico');

        // 3. Consultar URL con folio inexistente
        $responseInexistente = $this->get('/verificar-documento/FOLIO-INEXISTENTE-999');
        $responseInexistente->assertStatus(200);
        $responseInexistente->assertSee('Documento No Localizado o Inválido');
    }

    /**
     * Test 6: Accesibilidad del panel administrativo a los nuevos recursos.
     */
    public function test_admin_accede_a_recursos_reconocimientos_e_identidad(): void
    {
        $admin = User::where('curp', 'ADMI010101HNNSXX01')->firstOrFail();

        $responsePlantillas = $this->actingAs($admin, 'web')->get('/admin/plantillas-reconocimientos');
        $responsePlantillas->assertStatus(200);

        $responseDocumentos = $this->actingAs($admin, 'web')->get('/admin/documentos-expedidos');
        $responseDocumentos->assertStatus(200);

        $responseIdentidad = $this->actingAs($admin, 'web')->get('/admin/identidad-institucional');
        $responseIdentidad->assertStatus(200);
    }
}
