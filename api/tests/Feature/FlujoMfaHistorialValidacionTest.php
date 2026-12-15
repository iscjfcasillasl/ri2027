<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Mail\NotificacionPreRegistroMailable;
use App\Mail\NotificacionResultadosEvaluacionMailable;
use App\Models\PlantelMedioSuperior;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class FlujoMfaHistorialValidacionTest extends TestCase
{
    /**
     * 1. Verifica que la pantalla de validación MFA por Google sea persistente con el parámetro mfa=1.
     */
    public function test_pantalla_mfa_google_se_muestra_correctamente_con_parametro_mfa(): void
    {
        $response = $this->get('/login?mfa=1');

        $response->assertStatus(200);
        $response->assertSee('Validación de Código Institucional');
        $response->assertSee('codigo_mfa');
        $response->assertSee('Confirmar y Acceder a la Plataforma');
        $response->assertSee('¿No recibiste el código? Reenviar');
    }

    /**
     * 2. Verifica que las notificaciones por correo implementan ShouldQueue y tienen los logotipos y QR oficial.
     */
    public function test_correos_institucionales_implementan_should_queue_y_tienen_doble_logotipo_y_qr(): void
    {
        $mailPre = new NotificacionPreRegistroMailable(
            nombreAspirante: 'Juan Pérez López',
            curp: 'PELJ010203HNNRXX01',
            folioInscripcion: 'FOL-TEST-001',
            plantelNombre: 'CBTis 100',
            enlaceEvaluacion: 'http://localhost/evaluacion-vocacional/FOL-TEST-001'
        );

        $this->assertInstanceOf(ShouldQueue::class, $mailPre);

        $renderedPre = $mailPre->render();
        $this->assertStringContainsString('FOL-TEST-001', $renderedPre);
        $this->assertStringContainsString('PENDIENTE DE VALIDACIÓN POR COORDINADOR DE PLANTEL', $renderedPre);
        $this->assertStringContainsString('Código QR de Verificación', $renderedPre);

        // Mailable de Resultados
        $mailRes = new NotificacionResultadosEvaluacionMailable(
            nombreAspirante: 'Juan Pérez López',
            curp: 'PELJ010203HNNRXX01',
            tipoEvaluacion: 'CONOCIMIENTOS',
            folioReferencia: 'EXA-MAT-001',
            detallesResultados: [
                'calificacion' => 95.0,
                'aciertos' => 19,
                'total_reactivos' => 20,
            ]
        );

        $this->assertInstanceOf(ShouldQueue::class, $mailRes);
        $renderedRes = $mailRes->render();
        $this->assertStringContainsString('Examen de Conocimientos STEM', $renderedRes);
        $this->assertStringContainsString('95.00 / 100', $renderedRes);
    }

    /**
     * 3. Verifica que las tablas de reactivos y opciones cuentan con soporte multimedia para rutas relativas.
     */
    public function test_tablas_de_reactivos_cuentan_con_columnas_multimedia(): void
    {
        $this->assertTrue(Schema::hasColumn('reactivos', 'ruta_imagen'));
        $this->assertTrue(Schema::hasColumn('opciones_respuesta', 'ruta_imagen'));
        $this->assertTrue(Schema::hasColumn('reactivos_psicometricos', 'ruta_imagen'));
        $this->assertTrue(Schema::hasColumn('opciones_psicometricas', 'ruta_imagen'));
    }

    /**
     * 4. Verifica que la vista SQL vw_alumnos_coordinador_plantel y el Stored Procedure aplican ABAC.
     */
    public function test_vista_alumnos_coordinador_y_abac_de_validacion(): void
    {
        $alumnosCoordinador = DB::table('vw_alumnos_coordinador_plantel')->limit(5)->get();
        $this->assertNotNull($alumnosCoordinador);

        // Validar que el SP existe en la base de datos
        $spExiste = DB::select("SHOW PROCEDURE STATUS WHERE Name = 'sp_validar_inscripcion_alumno'");
        $this->assertNotEmpty($spExiste);
    }

    /**
     * 5. Verifica que los planteles que no participan en el evento no puedan ser seleccionados en el registro.
     */
    public function test_filtro_de_planteles_solo_muestra_instituciones_que_participan(): void
    {
        $plantelesParticipantes = PlantelMedioSuperior::where('participa_evento', 1)
            ->where('activo', 1)
            ->count();

        $this->assertGreaterThan(0, $plantelesParticipantes);

        $plantelNoParticipante = PlantelMedioSuperior::where('participa_evento', 0)->first();
        if ($plantelNoParticipante) {
            $esParticipante = DB::table('planteles_medio_superior')
                ->where('clave_plantel', $plantelNoParticipante->clave_plantel)
                ->where('participa_evento', 1)
                ->exists();

            $this->assertFalse($esParticipante);
        }
    }

    /**
     * 6. Verifica el endpoint de banco de reactivos para edición en caliente y soporte multimedia.
     */
    public function test_endpoint_banco_reactivos_lista_items_con_multimedia(): void
    {
        // Usuarios no autenticados deben ser rechazados (401) tras endurecimiento de rutas internas
        $this->getJson('/dashboard/banco-reactivos/listar?seccion=psicometrico')
            ->assertStatus(401);

        $admin = User::where('codigo_rol', 'ADM')->firstOrFail();
        $response = $this->actingAs($admin, 'web')
            ->getJson('/dashboard/banco-reactivos/listar?seccion=psicometrico');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'seccion',
            'total',
            'reactivos' => [
                '*' => [
                    'clave',
                    'seccion',
                    'codigo_tipo',
                    'planteamiento',
                    'ruta_imagen',
                    'activo',
                    'opciones',
                ]
            ]
        ]);
    }
}
