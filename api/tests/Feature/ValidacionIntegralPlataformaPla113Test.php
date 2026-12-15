<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ValidacionIntegralPlataformaPla113Test extends TestCase
{
    #[Test]
    public function landing_y_login_usan_fondo_blanco_letras_oscuras_y_sin_cuadro_blanco_en_logos(): void
    {
        $resHome = $this->get('/');
        $resHome->assertOk();
        $htmlHome = (string) $resHome->getContent();
        $this->assertStringContainsString('bg-white text-slate-900', $htmlHome);
        $this->assertStringContainsString('Plantel EMS', $htmlHome);
        $this->assertStringNotContainsString('brightness-0 invert', $htmlHome);

        $resLogin = $this->get('/login');
        $resLogin->assertOk();
        $htmlLogin = (string) $resLogin->getContent();
        $this->assertStringContainsString('background-color: #ffffff', $htmlLogin);
        $this->assertStringContainsString('text-slate-900', $htmlLogin);
        $this->assertStringContainsString('Nivel Medio Superior', $htmlLogin);
        $this->assertStringNotContainsString('brightness-0 invert', $htmlLogin);
        $this->assertDoesNotMatchRegularExpression('/<span[^>]*>P@55word&2027<\/span>/', $htmlLogin);
    }

    #[Test]
    public function mision_instinto_es_imparcial_repara_canvas_y_muestra_pase_en_dashboard(): void
    {
        $alumno = User::where('curp', 'DEMO010101HNNSAL01')->firstOrFail();

        $resGame = $this->actingAs($alumno)->get('/estudiante/mision-instinto');
        $resGame->assertOk();
        $htmlGame = (string) $resGame->getContent();
        $this->assertStringContainsString('data-fase-nodo="N1"', $htmlGame);
        $this->assertStringContainsString('btnAbrirPaseEnDashboard', $htmlGame);
        $this->assertStringContainsString('height: calc(100vh - 150px);', $htmlGame);
        $this->assertStringNotContainsString('Evaluación Vocacional Stealth', $htmlGame);
        $this->assertStringNotContainsString('Carreras STEM Vinculadas', $htmlGame);
        $this->assertStringNotContainsString('Motor Stealth Canvas 2D', $htmlGame);
        $this->assertStringNotContainsString('¿En qué consiste tu recorrido', $htmlGame);

        $engine = (string) file_get_contents(public_path('js/mision-instinto/engine.js'));
        $this->assertStringContainsString('img.naturalWidth > 0', $engine);
        $this->assertStringContainsString('CREAR_SCORES_NEUTRALES', $engine);
        $this->assertStringContainsString('ESCENARIOS_INICIALES', $engine);
        $this->assertStringContainsString('SECTORES_PROFESIONALES', $engine);
        $this->assertStringContainsString('getDiffFactor()', $engine);
        $this->assertStringContainsString('this.abrirPaseEnDashboard()', $engine);

        // Verificar que existen los 2 microjuegos por cada uno de los 5 niveles
        foreach (['N1_MICRO1', 'N1_MICRO2', 'N2_MICRO1', 'N2_MICRO2', 'N3_MICRO1', 'N3_MICRO2', 'N4_MICRO1', 'N4_MICRO2', 'N5_MICRO1', 'N5_MICRO2'] as $micro) {
            $this->assertStringContainsString($micro, $engine);
        }

        // Cero pistas de rasgos, macro-áreas, radar psicométrico o sesgo hacia oferta educativa ITNN
        foreach (['Macro-Área:', 'Rasgo:', 'revela tu instinto dominante', 'RADAR 15 MACRO-ÁREAS', 'OFERTA EDUCATIVA ITNN RECOMENDADA', 'PERFIL STEALTH', 'window.open(this.paseUrl'] as $prohibido) {
            $this->assertStringNotContainsString($prohibido, $engine);
        }

        // Ilustraciones de escenarios existen físicamente
        foreach (['bg-title.svg', 'bg-escenario-apagon.svg', 'bg-escenario-estacion.svg', 'bg-escenario-taller.svg', 'bg-escenario-red.svg', 'bg-escenario-ecosistema.svg', 'bg-escenario-crisis.svg'] as $svg) {
            $this->assertFileExists(public_path("images/mision-instinto/{$svg}"));
        }

        $resPaseMod = $this->actingAs($alumno)->get('/dashboard/modulo/mi-pase');
        $resPaseMod->assertOk();
        $this->assertStringContainsString('Mi Pase Oficial', (string) $resPaseMod->getContent());
    }

    #[Test]
    public function test_vocacional_una_sola_fila_sin_codigos_y_autofolio(): void
    {
        DB::statement('CALL sp_sanear_cuentas_demo()');
        $alumno = User::where('curp', 'DEMO010101HNNSAL01')->firstOrFail();

        $resVoc = $this->actingAs($alumno)->get('/dashboard/modulo/test-vocacional');
        $resVoc->assertOk();
        $html = (string) $resVoc->getContent();

        $this->assertStringContainsString('sm:grid-cols-4', $html);
        $this->assertStringContainsString('data-respondida="0"', $html);
        $this->assertDoesNotMatchRegularExpression('/>\s*VOC_S_01\s*</', $html);
        $this->assertStringNotContainsString('Dimensión:', $html);
        $this->assertStringNotContainsString('(Holland)', $html);

        // Guardar respuesta incluso omitiendo folio debe auto-inicializar folio sin validation.required
        $resSave = $this->actingAs($alumno)->postJson('/estudiante/psicometrico/guardar', [
            'folio' => '',
            'clave_reactivo' => 'VOC_R_01',
            'letra_opcion' => 'D',
            'tiempo_segundos' => 2,
        ]);
        $resSave->assertOk();
        $resSave->assertJsonPath('success', true);
        $this->assertNotEmpty($resSave->json('folio'));

        // Traducción natural en español si falta un campo realmente obligatorio
        $resErr = $this->actingAs($alumno)->postJson('/estudiante/psicometrico/guardar', []);
        $resErr->assertStatus(422);
        $this->assertStringNotContainsString('validation.required', (string) $resErr->json('message'));

        // Dejar cuenta DEMO intacta para usuarios finales
        DB::statement('CALL sp_sanear_cuentas_demo()');
    }

    #[Test]
    public function edicion_de_perfil_permitido_y_saneamiento_demo_completo(): void
    {
        $director = User::where('codigo_rol', 'DIR_EMS')->first()
            ?? User::where('curp', 'ADMI010101HNNSXX01')->firstOrFail();
        $personaOrig = $director->persona;

        $resModulo = $this->actingAs($director)->get('/dashboard/modulo/perfil');
        $resModulo->assertOk();
        $this->assertStringContainsString('formPerfilGeneralUsuario', (string) $resModulo->getContent());

        $resUpdate = $this->actingAs($director)->postJson('/usuario/perfil/actualizar-datos', [
            'nombre' => $personaOrig?->nombre ?? 'DIRECTOR',
            'primer_apellido' => $personaOrig?->primer_apellido ?? 'PLANTEL',
            'segundo_apellido' => $personaOrig?->segundo_apellido ?? '',
            'telefono' => '3195551234',
            'correo_electronico' => $personaOrig?->correo_electronico ?? 'director.plantel@retoiguana.mx',
        ]);
        $resUpdate->assertOk();
        $resUpdate->assertJsonPath('success', true);

        // Verificar que sp_sanear_cuentas_demo deja limpio DEMO010101HNNSAL01
        DB::statement('CALL sp_sanear_cuentas_demo()');
        $this->assertSame(0, DB::table('alumno_progreso_ronda')->where('curp_alumno', 'DEMO010101HNNSAL01')->count());
        $this->assertSame(0, DB::table('evaluaciones_aspirantes')->where('curp_alumno', 'DEMO010101HNNSAL01')->count());
        $personaDemo = DB::table('personas')->where('curp', 'DEMO010101HNNSAL01')->first();
        $this->assertNotNull($personaDemo);
        $this->assertStringNotContainsString('MODIFICADO', (string) $personaDemo->nombre);
    }
}
