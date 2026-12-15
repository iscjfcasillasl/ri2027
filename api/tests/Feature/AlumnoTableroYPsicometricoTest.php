<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AlumnoTableroYPsicometricoTest extends TestCase
{
    private string $curpAlumnoPrueba = 'ABCE281222HTNSML00';

    protected function setUp(): void
    {
        parent::setUp();

        // Asegurar que exista el usuario alumno en cuentas_acceso y personas
        $existe = DB::table('cuentas_acceso')->where('curp', $this->curpAlumnoPrueba)->exists();
        if (!$existe) {
            DB::table('personas')->updateOrInsert(
                ['curp' => $this->curpAlumnoPrueba],
                [
                    'nombre' => 'JUAN CARLOS',
                    'primer_apellido' => 'PEREZ',
                    'segundo_apellido' => 'LOPEZ',
                    'email_contacto' => 'juan.perez@alumnos.tecnm.mx',
                    'telefono_contacto' => '3111234567',
                ]
            );

            DB::table('cuentas_acceso')->insert([
                'curp' => $this->curpAlumnoPrueba,
                'email' => 'juan.perez@alumnos.tecnm.mx',
                'password' => bcrypt('Password123*'),
                'codigo_rol' => 'ALUM',
                'activo' => 1,
            ]);
        }
    }

    public function test_alumno_no_puede_acceder_a_modulos_administrativos(): void
    {
        $user = User::where('curp', $this->curpAlumnoPrueba)->first();
        $this->assertNotNull($user);

        $response = $this->actingAs($user)
            ->getJson('/dashboard/modulo/tipos-usuario');

        $response->assertStatus(403);
        $response->assertJson([
            'success' => false,
        ]);
    }

    public function test_alumno_no_puede_conmutar_fases_de_convocatoria(): void
    {
        $user = User::where('curp', $this->curpAlumnoPrueba)->first();
        $this->assertNotNull($user);

        $response = $this->actingAs($user)
            ->postJson('/institucional/convocatoria/fases/conmutar', [
                'codigo_convocatoria' => 'CONV2027',
                'codigo_fase' => 'FASE_01_REG',
                'activa' => false,
            ]);

        $response->assertStatus(403);
    }

    public function test_alumno_puede_iniciar_y_consultar_bateria_vocacional(): void
    {
        $user = User::where('curp', $this->curpAlumnoPrueba)->first();
        $this->assertNotNull($user);

        $response = $this->actingAs($user)
            ->getJson('/estudiante/psicometrico/vocacional');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'evaluacion' => ['folio', 'codigo_tipo', 'codigo_estado'],
            'reactivos',
        ]);
    }

    public function test_alumno_puede_guardar_respuesta_vocacional_y_finalizar(): void
    {
        $user = User::where('curp', $this->curpAlumnoPrueba)->first();
        $this->assertNotNull($user);

        // Iniciar
        $initRes = $this->actingAs($user)->getJson('/estudiante/psicometrico/vocacional');
        $folio = $initRes->json('evaluacion.folio');
        $this->assertNotEmpty($folio);

        // Guardar opción
        $saveRes = $this->actingAs($user)->postJson('/estudiante/psicometrico/guardar', [
            'folio' => $folio,
            'clave_reactivo' => 'VOC_I_01',
            'letra_opcion' => 'D',
        ]);
        $saveRes->assertStatus(200);

        // Finalizar
        $finishRes = $this->actingAs($user)->postJson('/estudiante/psicometrico/finalizar-vocacional', [
            'folio' => $folio,
        ]);
        $finishRes->assertStatus(200);
        $finishRes->assertJsonStructure([
            'success',
            'perfil' => ['area_primaria', 'area_secundaria', 'puntaje_total', 'desglose_areas', 'descripcion_neutral'],
        ]);
    }

    public function test_alumno_puede_iniciar_y_finalizar_test_de_iq(): void
    {
        $user = User::where('curp', $this->curpAlumnoPrueba)->first();
        $this->assertNotNull($user);

        $initRes = $this->actingAs($user)->getJson('/estudiante/psicometrico/iq');
        $initRes->assertStatus(200);
        $folio = $initRes->json('evaluacion.folio');
        $this->assertNotEmpty($folio);

        // Guardar respuesta correcta
        $saveRes = $this->actingAs($user)->postJson('/estudiante/psicometrico/guardar', [
            'folio' => $folio,
            'clave_reactivo' => 'IQ_001',
            'letra_opcion' => 'B',
        ]);
        $saveRes->assertStatus(200);

        // Finalizar
        $finishRes = $this->actingAs($user)->postJson('/estudiante/psicometrico/finalizar-iq', [
            'folio' => $folio,
        ]);
        $finishRes->assertStatus(200);
        $finishRes->assertJsonStructure([
            'success',
            'resultado' => ['aciertos', 'total_reactivos', 'ci_estimado', 'percentil', 'clasificacion'],
        ]);
    }

    public function test_alumno_puede_obtener_reconocimiento_oficial_con_sello_sha256(): void
    {
        $user = User::where('curp', $this->curpAlumnoPrueba)->first();
        $this->assertNotNull($user);

        $response = $this->actingAs($user)->getJson('/estudiante/reconocimiento');
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'documento' => ['folio', 'curp_destinatario', 'sello_hash', 'codigo_qr'],
        ]);

        $hash = $response->json('documento.sello_hash');
        $this->assertEquals(64, strlen($hash)); // Sello SHA-256
    }
}
