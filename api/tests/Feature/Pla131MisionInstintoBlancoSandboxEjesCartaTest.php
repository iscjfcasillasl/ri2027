<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * PLA-131: Remediación integral de UX Misión Instinto, Sandbox, Carta y Ejes de Conocimiento:
 * 1. Microjuegos sobre fondo blanco puro, música de fondo Web Audio, cero duplicidad de Tekí
 *    y evolución progresiva de Tekí (N1..N5 + rondas).
 * 2. Eliminación de la leyenda "ENTORNO SANDBOX AISLADO" en el dashboard.
 * 3. Reinicio completo del progreso del alumno demo en cada inicio de sesión Sandbox.
 * 4. Documentos de acreditación y reconocimientos en formato Carta vertical, sin marcos exteriores, 1 hoja.
 * 5. Inscripción universal en todos los ejes de conocimiento activos y lenguaje claro sin acrónimo STEM.
 */
class Pla131MisionInstintoBlancoSandboxEjesCartaTest extends TestCase
{
    use DatabaseTransactions;

    public function test_sandbox_alumno_reinicia_progreso_psicometrico_examen_y_mision_al_iniciar(): void
    {
        $curpDemo = 'DEMO010101HNNSAL01';
        $userDemo = User::where('curp', $curpDemo)->firstOrFail();

        // Crear progreso previo real en Misión Instinto y marcar examen demo como finalizado
        $this->actingAs($userDemo, 'web')
            ->postJson('/api/mision-instinto/iniciar', ['curp' => $curpDemo])
            ->assertOk();

        $this->assertGreaterThan(
            0,
            DB::table('perfil_sesion')->where('curp_alumno', $curpDemo)->count()
        );

        DB::table('examenes_hechos')
            ->where('folio_examen', 'EX-SIM-DEMO-01')
            ->update(['codigo_estado' => 'ENTR']);

        // Iniciar sesión Sandbox como alumno demo dispara sp_reiniciar_alumno_sandbox
        $resp = $this->get('/simulador?curp=' . $curpDemo);
        $resp->assertStatus(302);

        $this->assertSame(
            0,
            DB::table('perfil_sesion')->where('curp_alumno', $curpDemo)->count(),
            'Al iniciar sesión sandbox con alumno demo debe reiniciarse su historial de Misión Instinto.'
        );
        $this->assertSame(
            0,
            DB::table('evaluaciones_aspirantes')->where('curp_alumno', $curpDemo)->count(),
            'Al iniciar sesión sandbox con alumno demo deben reiniciarse sus evaluaciones psicométricas.'
        );

        $estadoExamen = DB::table('examenes_hechos')
            ->where('folio_examen', 'EX-SIM-DEMO-01')
            ->value('codigo_estado');
        $this->assertSame('PROG', $estadoExamen, 'El examen demo asignado al alumno debe volver a estado PROG al reiniciar.');

        $this->assertSame(
            0,
            DB::table('respuestas_alumnos')->where('folio_examen', 'EX-SIM-DEMO-01')->count(),
            'Las respuestas previas del examen demo deben eliminarse al reiniciar.'
        );
    }

    public function test_dashboard_omite_leyenda_entorno_sandbox_y_muestra_cambio_perfil_en_menu(): void
    {
        $userDemo = User::where('curp', 'DEMO010101HNNSAL01')->firstOrFail();

        $resp = $this->actingAs($userDemo, 'web')->get('/dashboard/admin');
        $resp->assertStatus(200);
        $resp->assertDontSee('ENTORNO SANDBOX AISLADO');
        $resp->assertDontSee('id="sandboxIsolationBanner"', false);
        $resp->assertSee('Cambiar perfil de prueba');
        $resp->assertSee('Ejes de Conocimiento');
        $resp->assertDontSee('Ciencias Básicas STEM');
    }

    public function test_documentos_acreditacion_formato_carta_vertical_sin_marcos_ni_acronimo_stem(): void
    {
        $cartaPdfSrc = (string) file_get_contents(resource_path('views/dashboard/reconocimiento_carta_pdf.blade.php'));
        $this->assertStringContainsString('size: letter portrait', $cartaPdfSrc);
        $this->assertStringNotContainsString('.marco-exterior', $cartaPdfSrc);
        $this->assertStringNotContainsString('.marco-interior', $cartaPdfSrc);
        $this->assertSame(0, preg_match('/\bSTEM\b/', $cartaPdfSrc));

        $recAlumnoSrc = (string) file_get_contents(resource_path('views/dashboard/modulos/seccion_reconocimiento_alumno.blade.php'));
        $this->assertStringContainsString('size: letter portrait', $recAlumnoSrc);
        $this->assertStringNotContainsString('border-8 border-double', $recAlumnoSrc);
        $this->assertSame(0, preg_match('/\bSTEM\b/', $recAlumnoSrc));

        $ctrlSrc = (string) file_get_contents(app_path('Http/Controllers/PsicometricoEstudianteController.php'));
        $this->assertStringContainsString("setPaper('letter', 'portrait')", $ctrlSrc);

        $userDemo = User::where('curp', 'DEMO010101HNNSAL01')->firstOrFail();
        $respPase = $this->actingAs($userDemo, 'web')->get('/mision-instinto/pase/' . $userDemo->curp);
        $respPase->assertStatus(200);
        $respPase->assertSee('Pase Oficial de Aceptación');
        $respPase->assertSee('Ejes de Conocimiento Oficiales');
        $respPase->assertDontSee('border-2 border-teal-800 rounded-2xl', false);
        $this->assertSame(0, preg_match('/\bSTEM\b/', (string) $respPase->getContent()));
    }

    public function test_participantes_inscritos_en_todos_los_ejes_activos_y_vistas_sin_acronimo_stem(): void
    {
        $ejesActivos = DB::table('cat_ejes_conocimiento')
            ->where('activo', 1)
            ->pluck('codigo_eje')
            ->sort()
            ->values()
            ->all();

        $this->assertNotEmpty($ejesActivos);

        $folioDemo = DB::table('inscripciones')
            ->where('curp_alumno', 'DEMO010101HNNSAL01')
            ->value('folio_inscripcion');

        $this->assertNotNull($folioDemo);

        $ejesInscritosDemo = DB::table('inscripciones_ejes')
            ->where('folio_inscripcion', $folioDemo)
            ->pluck('codigo_eje')
            ->sort()
            ->values()
            ->all();

        foreach ($ejesActivos as $eje) {
            $this->assertContains($eje, $ejesInscritosDemo, "El participante demo debe estar inscrito en el eje activo {$eje}.");
        }

        // Selector sandbox y landing sin acrónimo STEM
        $respSimulador = $this->get('/simulador');
        $respSimulador->assertStatus(200);
        $this->assertSame(0, preg_match('/\bSTEM\b/', (string) $respSimulador->getContent()));

        foreach ([
            'views/dashboard/modulos/seccion_dashboard_alumno.blade.php',
            'views/dashboard/modulos/seccion_bases_oficiales.blade.php',
            'views/dashboard/modulos/seccion_resultados.blade.php',
            'views/livewire/paginas/inicio.blade.php',
            'views/livewire/paginas/premiacion.blade.php',
        ] as $relPath) {
            $contenido = (string) file_get_contents(resource_path($relPath));
            $this->assertSame(0, preg_match('/\bSTEM\b/', $contenido), "{$relPath} no debe exponer el acrónimo técnico STEM.");
        }
    }

    public function test_engine_js_blanco_musica_evolucion_teki_sin_duplicado_y_instrucciones_claras(): void
    {
        $engine = (string) file_get_contents(public_path('js/mision-instinto/engine.js'));

        foreach ([
            'startBgm',
            'stopBgm',
            'getTekiNivelNumero',
            'getTekiSpritePorNivel',
            'getN2CircuitStatus',
            "this.ctx.fillStyle = '#ffffff'",
            'MEMORIA DE SECUENCIA DE LUCES',
            'CONECTA EL CIRCUITO',
        ] as $necesario) {
            $this->assertStringContainsString($necesario, $engine, "engine.js debe incluir {$necesario}.");
        }

        // Sin siglas de carrera en texto de canvas ni jerga de motor en títulos de reto
        $this->assertStringNotContainsString('RETO 1A: CODE-SIMON HOLOGRÁFICO (GRID_ENGINE)', $engine);
        $this->assertStringNotContainsString('${s.motor}', $engine);
        $this->assertSame(0, preg_match('/\b(ITIC|IGEM|IDCO)\b/', $engine));

        // Cero renderTekWithAura en pantallas con Tekí ya integrado en escenario
        foreach ([
            'renderN1Onboarding',
            'renderN1Premisa',
            'renderN1Nodo2',
            'renderN1Nodo3',
            'renderFracasoControlado',
            'renderFinalReport',
        ] as $metodo) {
            $inicio = strpos($engine, "{$metodo}()");
            $this->assertNotFalse($inicio, "Debe existir {$metodo}()");
            $bloque = substr($engine, (int) $inicio, 650);
            $this->assertStringNotContainsString('renderTekWithAura', $bloque, "{$metodo}() no debe duplicar a Tekí con renderTekWithAura().");
        }
    }
}
