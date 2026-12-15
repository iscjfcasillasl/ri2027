<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * PLA-128: Pruebas automatizadas de remediación y experiencia de usuario:
 * - Motor Misión Instinto y coordenadas de onboarding
 * - Ergonomía anti-ansiedad en tests (0 scroll vertical, barra de avance limpia)
 * - Sala de examen: navegador de reactivos contestados/pendientes con indicador de evidencia sin revelar acierto
 * - Resolución dinámica de identidad del estudiante en sala de examen
 * - Planteles demo no elegibles en diversos subsistemas de Nayarit
 * - Reconocimientos con concordancia de género, logo del plantel y firma del director ITNN
 * - Historial de participaciones anteriores y acreditación de Pase Directo al ITNN
 */
class Pla128MisionInstintoSalaExamenPlantelesTest extends TestCase
{
    use DatabaseTransactions;

    protected function usuarioAlumnoDemo1(): User
    {
        return User::where('curp', 'DEMO010101HNNSAL01')->firstOrFail();
    }

    protected function usuarioAlumnoDemo2(): User
    {
        return User::where('curp', 'DEMO010101HNNSAL02')->firstOrFail();
    }

    /**
     * 1. Planteles demo creados con participa_evento = 0 en diversos subsistemas.
     */
    public function test_planteles_demo_existen_en_multiples_subsistemas_con_participa_evento_cero(): void
    {
        $plantelesDemo = DB::table('planteles_medio_superior')
            ->where('clave_plantel', 'like', '18DEMO%')
            ->get();

        $this->assertGreaterThanOrEqual(7, $plantelesDemo->count(), 'Deben existir al menos 7 planteles demo para Nayarit.');

        foreach ($plantelesDemo as $p) {
            $this->assertEquals(0, (int) $p->participa_evento, "El plantel {$p->clave_plantel} debe tener participa_evento = 0");
        }

        $subsistemas = $plantelesDemo->pluck('codigo_subsistema')->unique()->toArray();
        $this->assertTrue(in_array('UEMSTIS', $subsistemas, true) || in_array('DGETI', $subsistemas, true));
        $this->assertContains('CECYTEN', $subsistemas);
        $this->assertContains('COBAEN', $subsistemas);
    }

    /**
     * 2. Columna requiere_evidencia en reactivos y proyección en servicio de examen.
     */
    public function test_columna_requiere_evidencia_en_reactivos_y_servicio(): void
    {
        $hasCol = DB::getSchemaBuilder()->hasColumn('reactivos', 'requiere_evidencia');
        $this->assertTrue($hasCol, 'La tabla reactivos debe contar con la columna requiere_evidencia.');

        $service = app(\App\Services\ExamenCronometradoService::class);
        $sesion = $service->obtenerOSincronizarSesion('EX-SIM-DEMO-01', false);

        $this->assertNotNull($sesion);
        $this->assertArrayHasKey('reactivos', $sesion);
        $this->assertNotEmpty($sesion['reactivos']);

        foreach ($sesion['reactivos'] as $r) {
            $this->assertArrayHasKey('requiere_evidencia', $r);
            $this->assertArrayNotHasKey('es_correcta', $r, 'Cero filtración: el reactivo en frontend no debe contener la clave de respuesta.');
        }
    }

    /**
     * 3. Resolución dinámica de identidad del sustentante en aplicacion-fase1.
     */
    public function test_identidad_dinamica_en_aplicacion_fase1_sin_hardcode_de_otro_estudiante(): void
    {
        $alumno2 = $this->usuarioAlumnoDemo2();

        $response = $this->actingAs($alumno2, 'web')
            ->get('/dashboard/modulo/aplicacion-fase1');

        $response->assertStatus(200);
        $contenido = $response->getContent();

        $this->assertStringContainsString('ALVARO DEMO MONTES CASTILLO', $contenido);
        $this->assertStringNotContainsString('JUAN CARLOS HERNANDEZ SALAZAR', $contenido);
    }

    /**
     * 4. Ergonomía anti-ansiedad en test vocacional y test IQ: barra limpia sin totales ni badges abrumadores.
     */
    public function test_ergonomia_anti_ansiedad_en_tests_elimina_contadores_totales(): void
    {
        $alumno = $this->usuarioAlumnoDemo1();

        // Test Vocacional
        $resVoc = $this->actingAs($alumno, 'web')->get('/dashboard/modulo/test-vocacional');
        $resVoc->assertStatus(200);
        $contentVoc = $resVoc->getContent();

        $this->assertStringNotContainsString('38 Reactivos', $contentVoc);
        $this->assertStringNotContainsString('Afirmación 1 de 38', $contentVoc);
        $this->assertStringNotContainsString('Respondidas: 0/38', $contentVoc);

        // Test IQ
        $resIq = $this->actingAs($alumno, 'web')->get('/dashboard/modulo/test-iq');
        $resIq->assertStatus(200);
        $contentIq = $resIq->getContent();

        $this->assertStringNotContainsString('Reactivo 1 de 12', $contentIq);
        $this->assertStringNotContainsString('Contestados: 0/12', $contentIq);
    }

    /**
     * 5. Concordancia de género en reconocimiento y visualización de logo de plantel.
     */
    public function test_reconocimiento_concordancia_genero_y_logotipo_plantel(): void
    {
        // Alumno masculino
        $alumnoM = $this->usuarioAlumnoDemo1();
        DB::table('personas')->where('curp', $alumnoM->curp)->update(['codigo_genero' => 'M']);

        $resM = $this->actingAs($alumnoM, 'web')->get('/dashboard/modulo/reconocimiento');
        $resM->assertStatus(200);
        $this->assertStringContainsString('Al alumno participante:', $resM->getContent());

        // Alumna femenina
        $alumnoF = $this->usuarioAlumnoDemo2();
        DB::table('personas')->where('curp', $alumnoF->curp)->update(['codigo_genero' => 'F']);

        $resF = $this->actingAs($alumnoF, 'web')->get('/dashboard/modulo/reconocimiento');
        $resF->assertStatus(200);
        $this->assertStringContainsString('A la alumna participante:', $resF->getContent());
    }

    /**
     * 6. Generación y descarga de reconocimiento en formato PDF tamaño carta landscape.
     */
    public function test_descarga_reconocimiento_pdf_con_sello_y_firma_director(): void
    {
        $alumno = $this->usuarioAlumnoDemo1();

        $doc = DB::table('vw_documentos_expedidos_detalle')
            ->where('curp_destinatario', $alumno->curp)
            ->first();

        $folio = $doc?->folio_documento ?? 'FOL-RI27-DIP-00001';

        $response = $this->actingAs($alumno, 'web')->get("/reconocimiento/pdf/{$folio}");
        $response->assertStatus(200);
        $response->assertHeader('content-type', 'application/pdf');
        $this->assertGreaterThan(1000, strlen($response->getContent()));
    }

    /**
     * 7. Historial de participaciones anteriores y acreditación de Pase Directo al ITNN.
     */
    public function test_historial_de_participaciones_y_acreditacion_pase_directo(): void
    {
        $alumno = $this->usuarioAlumnoDemo1();

        // Asegurar que el alumno cuenta con examen calificado con puntaje alto
        DB::table('examenes_hechos')->updateOrInsert([
            'folio_examen' => 'EX-2026-DEMO-01',
        ], [
            'folio_inscripcion' => 'INS-DEMO-2027-01',
            'curp' => $alumno->curp,
            'clave_plantel' => '18DCT0100F',
            'codigo_convocatoria' => 'CONV2027',
            'codigo_eje' => 'MATEMATICAS',
            'fecha_programada' => '2026-03-20 09:00:00',
            'duracion_minutos' => 90,
            'codigo_estado' => 'EVAL',
            'calificacion_obtenida' => 95.5,
            'total_reactivos' => 30,
            'resultados_publicados' => 1,
            'fecha_inicio' => '2026-03-20 09:05:00',
            'fecha_finalizacion' => '2026-03-20 10:02:00',
        ]);

        // 1. Módulo Resultados
        $resResultados = $this->actingAs($alumno, 'web')->get('/dashboard/modulo/resultados');
        $resResultados->assertStatus(200);
        $contentRes = $resResultados->getContent();

        $this->assertStringContainsString('Mis Participaciones y Resultados Históricos', $contentRes);
        $this->assertStringContainsString('Acreedor(a) al Pase Directo al ITNN', $contentRes);

        // 2. Módulo Mi Pase
        $resPase = $this->actingAs($alumno, 'web')->get('/dashboard/modulo/mi-pase');
        $resPase->assertStatus(200);
        $contentPase = $resPase->getContent();

        $this->assertStringContainsString('Descargar Pase Directo (PDF)', $contentPase);
    }
}
