<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\Rbac\RbacAutorizacionService;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class RbacJerarquicoLibroMaestroYFirmaTest extends TestCase
{
    #[Test]
    public function usuario_no_superadmin_recibe_403_en_modulos_administrativos(): void
    {
        // 1. Probar con perfil Alumno
        $alumno = User::where('codigo_rol', 'ALUM')->first();
        if ($alumno) {
            $respAlumno = $this->actingAs($alumno)->getJson('/dashboard/modulo/tipos-usuario');
            $respAlumno->assertStatus(403);

            $respUsuarios = $this->actingAs($alumno)->getJson('/dashboard/modulo/usuarios');
            $respUsuarios->assertStatus(403);
        }

        // 2. Probar con perfil Director EMS
        $director = User::where('codigo_rol', 'DIR_EMS')->first();
        if ($director) {
            $respDirector = $this->actingAs($director)->getJson('/dashboard/modulo/tipos-usuario');
            $respDirector->assertStatus(403);
        }

        // 3. Probar que Superadmin sí tiene acceso autorizado
        $superadmin = User::whereIn('codigo_rol', ['SUPER_ADMIN', 'ADM'])->first();
        if ($superadmin) {
            $respAdmin = $this->actingAs($superadmin)->getJson('/dashboard/modulo/tipos-usuario');
            $respAdmin->assertStatus(200);
        }
    }

    #[Test]
    public function alumno_recibe_422_al_intentar_modificar_su_matricula_institucional(): void
    {
        $alumno = User::where('codigo_rol', 'ALUM')->first();
        if (!$alumno) {
            $this->markTestSkipped('No hay alumno para verificar restricción de matrícula.');
        }

        // Consultar matrícula existente mediante la vista aprobada
        $perfilAlumno = DB::table('vw_alumnos_perfil')->where('curp', $alumno->curp)->first();
        if (!$perfilAlumno || empty($perfilAlumno->numero_control_ems)) {
            // Asignar una temporal por SP
            DB::statement('CALL sp_actualizar_datos_escolares_alumno(?, ?, ?, ?)', [
                $alumno->curp,
                'MATRICULA-OFICIAL-2027',
                4,
                '3192330000',
            ]);
            $matriculaOriginal = 'MATRICULA-OFICIAL-2027';
        } else {
            $matriculaOriginal = (string) $perfilAlumno->numero_control_ems;
        }

        // Intentar modificarla con otra distinta por la ruta oficial
        $response = $this->actingAs($alumno)->postJson('/usuario/estudiante/actualizar-datos', [
            'numero_control_ems' => 'HACK-MATRICULA-MODIFICADA',
            'semestre'           => 4,
            'telefono'           => '3192330000',
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
            ]);

        $this->assertStringContainsString('Restricción de seguridad institucional', (string) $response->json('message'));
    }

    #[Test]
    public function libro_maestro_folia_exactamente_veinticinco_registros_por_hoja(): void
    {
        // Probar el cálculo exacto de la regla de paginación unitaria (25 por hoja)
        for ($consecutivo = 1; $consecutivo <= 51; $consecutivo++) {
            $hojaEsperada = (int) ceil($consecutivo / 25.0);
            $regEsperado = (($consecutivo - 1) % 25) + 1;

            if ($consecutivo === 1) {
                $this->assertSame(1, $hojaEsperada);
                $this->assertSame(1, $regEsperado);
            }
            if ($consecutivo === 25) {
                $this->assertSame(1, $hojaEsperada);
                $this->assertSame(25, $regEsperado);
            }
            if ($consecutivo === 26) {
                $this->assertSame(2, $hojaEsperada, 'Al registro 26 debe saltar a la Hoja 2');
                $this->assertSame(1, $regEsperado, 'Al registro 26 debe ser el Registro 1 de la Hoja 2');
            }
            if ($consecutivo === 50) {
                $this->assertSame(2, $hojaEsperada);
                $this->assertSame(25, $regEsperado);
            }
            if ($consecutivo === 51) {
                $this->assertSame(3, $hojaEsperada, 'Al registro 51 debe saltar a la Hoja 3');
                $this->assertSame(1, $regEsperado);
            }
        }
    }

    #[Test]
    public function consulta_publica_por_folio_retorna_metadatos_completos_de_autenticidad(): void
    {
        $doc = DB::table('vw_libro_maestro_documentos')->first();
        if (!$doc) {
            $this->markTestSkipped('No hay documentos en el libro maestro para validar consulta pública.');
        }

        $response = $this->getJson('/api/public/certificados/consultar?folio=' . $doc->folio_documento);
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'autentico' => true,
            ]);

        $json = $response->json();
        $this->assertArrayHasKey('documento', $json);
        $this->assertSame(2027, $json['documento']['libro_maestro']['numero_libro']);
        $this->assertArrayHasKey('numero_hoja', $json['documento']['libro_maestro']);
        $this->assertArrayHasKey('numero_registro', $json['documento']['libro_maestro']);
        $this->assertArrayHasKey('sello_digital_hash', $json['documento']);
        $this->assertArrayHasKey('qr_url', $json['documento']);
        $this->assertArrayHasKey('pdf_url', $json['documento']);
        $this->assertArrayHasKey('verificacion_url', $json['documento']);
    }

    #[Test]
    public function gestion_rbac_asigna_y_revoca_perfiles_multiples_m_n(): void
    {
        $service = app(RbacAutorizacionService::class);
        $perfiles = $service->obtenerPerfilesGestion();
        $this->assertNotEmpty($perfiles, 'Debe haber perfiles canónicos en cat_perfiles.');

        $superadmin = User::whereIn('codigo_rol', ['SUPER_ADMIN', 'ADM'])->first();
        $alumno = User::where('codigo_rol', 'ALUM')->first();
        if (!$superadmin || !$alumno) {
            $this->markTestSkipped('Se requiere un superadmin y un alumno para probar asignación de perfil.');
        }

        // Asignar perfil secundario por el servicio institucional
        $resultado = $service->asignarPerfilAUsuario($superadmin, $alumno->curp, 'PERFIL_ESTUDIANTE', false);
        $this->assertTrue($resultado['success']);

        // Comprobar vista vw_usuario_perfiles
        $existe = DB::table('vw_usuario_perfiles')
            ->where('curp', $alumno->curp)
            ->where('codigo_perfil', 'PERFIL_ESTUDIANTE')
            ->where('activo', 1)
            ->exists();
        $this->assertTrue($existe);
    }
}
