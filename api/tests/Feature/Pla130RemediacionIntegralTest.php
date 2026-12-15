<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * PLA-130: Pruebas integrales de remediación UI/UX, Login Split-Screen, Carta Pase Oficial,
 * Arte e interactividad de Misión Instinto, Perfil Integral Cruzado, Selector de Avatar y
 * Sala de Examen compacta sin letras de opción.
 */
class Pla130RemediacionIntegralTest extends TestCase
{
    use DatabaseTransactions;

    public function test_login_home_split_screen_y_bundle_vite_actualizado(): void
    {
        $css = (string) file_get_contents(public_path('css/theme-default.css'));
        $this->assertTrue(
            str_contains($css, 'grid-template-columns: 52% 48%;') || str_contains($css, 'grid-template-columns: 58% 42%;') || str_contains($css, 'grid-template-columns: 70% 30%;'),
            'El tema debe definir la proporción split-screen de escritorio.'
        );
        $this->assertStringContainsString('.login-panel__box', $css);
        $this->assertStringContainsString('.ri-pase-carta', $css);

        $manifestPath = public_path('build/manifest.json');
        $this->assertFileExists($manifestPath);
        $manifest = json_decode((string) file_get_contents($manifestPath), true, 512, JSON_THROW_ON_ERROR);
        $cssEntry = $manifest['resources/css/app.css']['file'] ?? null;
        $this->assertNotEmpty($cssEntry);
        $this->assertFileExists(public_path('build/' . $cssEntry));

        $resp = $this->get('/login');
        $resp->assertStatus(200);
        $html = (string) $resp->getContent();
        $this->assertStringContainsString('login-shell', $html);
        $this->assertStringContainsString('login-hero', $html);
        $this->assertStringContainsString('login-panel__box', $html);
        $this->assertStringContainsString('login-logos-bar', $html);
        $this->assertStringContainsString('images/teki/fondo_login_home.webp', $html);
        $this->assertStringContainsString('images/teki/iguana.png', $html);
    }

    public function test_pase_oficial_usa_plantilla_carta_aceptacion_y_director_itnn(): void
    {
        $alumno = User::where('curp', 'DEMO010101HNNSAL02')->firstOrFail();

        $resp = $this->actingAs($alumno, 'web')->get('/mision-instinto/pase');
        $resp->assertStatus(200);
        $html = (string) $resp->getContent();

        $this->assertStringContainsString('Pase Oficial de Aceptación', $html);
        $this->assertStringContainsString('ri-pase-carta', $html);
        $this->assertStringContainsString('Firma Digital Institucional', $html);
        $this->assertStringContainsString('Validación de Autenticidad', $html);
        $this->assertStringNotContainsString('Stealth', $html);
        $this->assertStringNotContainsString('Gate N1', $html);
        $this->assertStringNotContainsString('cdn.tailwindcss.com', $html);
    }

    public function test_escenarios_mision_instinto_generados_y_sin_jerga_en_canvas(): void
    {
        $escenarios = [
            'bg-escenario-apagon',
            'bg-escenario-taller',
            'bg-escenario-estacion',
            'bg-escenario-red',
            'bg-escenario-ecosistema',
            'bg-escenario-crisis',
        ];

        foreach ($escenarios as $nombre) {
            $png = public_path("images/mision-instinto/{$nombre}.png");
            $webp = public_path("images/mision-instinto/{$nombre}.webp");
            $this->assertFileExists($png);
            $this->assertFileExists($webp);
            $this->assertGreaterThan(10000, filesize($png));
            $this->assertGreaterThan(10000, filesize($webp));
        }

        $engineJs = (string) file_get_contents(public_path('js/mision-instinto/engine.js'));
        $this->assertStringContainsString('bg-escenario-apagon.webp', $engineJs);
        $this->assertStringContainsString('¡PAUSA DE ALERTA', $engineJs);
        $this->assertStringNotContainsString('! GLITCH INHIBITORIO', $engineJs);
        $this->assertStringNotContainsString('(${mj.tipo_motor}${faseBadge})', $engineJs);
        $this->assertStringNotContainsString('Lectura Typewriter', $engineJs);
    }

    public function test_cero_jerga_tecnica_y_perfil_integral_cruzado_para_alumno(): void
    {
        $alumno = User::where('curp', 'DEMO010101HNNSAL01')->firstOrFail();

        $resBases = $this->actingAs($alumno, 'web')->get('/dashboard/modulo/bases-oficiales');
        $resBases->assertStatus(200);
        $htmlBases = (string) $resBases->getContent();
        $this->assertStringNotContainsString('(SPA)', $htmlBases);
        $this->assertStringNotContainsString('KaTeX', $htmlBases);

        $resResultados = $this->actingAs($alumno, 'web')->get('/dashboard/modulo/resultados');
        $resResultados->assertStatus(200);
        $htmlResultados = (string) $resResultados->getContent();
        $this->assertStringContainsString('perfilVocacionalIntegralAlumno', $htmlResultados);
        $this->assertStringContainsString('Perfil Personal Unificado (Tests + Misión Instinto)', $htmlResultados);
        $this->assertStringNotContainsString('🔒 Scoped:', $htmlResultados);

        $resDashboard = $this->actingAs($alumno, 'web')->get('/dashboard/modulo/dashboard');
        $resDashboard->assertStatus(200);
        $htmlDash = (string) $resDashboard->getContent();
        $this->assertStringNotContainsString('Gate N1 Acreditado', $htmlDash);
        $this->assertStringNotContainsString('Gate N1 Requerido', $htmlDash);
        $this->assertStringNotContainsString('Gate Obligatorio:', $htmlDash);
    }

    public function test_selector_modo_avatar_persiste_y_respeta_iniciales_teki_y_genero(): void
    {
        $this->assertGreaterThan(
            0,
            DB::table('cat_estilos_avatar')->where('codigo_estilo_avatar', 'teki')->count(),
            'Debe existir el estilo teki en cat_estilos_avatar.'
        );

        $alumno = User::where('curp', 'DEMO010101HNNSAL01')->firstOrFail();

        // Guardar modo iniciales
        $respInit = $this->actingAs($alumno, 'web')->postJson('/usuario/preferencias', [
            'avatar_style' => 'iniciales',
        ]);
        $respInit->assertOk()->assertJsonPath('preferencias.avatar_style', 'iniciales');
        $respInit->assertJsonPath('preferencias.tipo_avatar', 'iniciales');

        $alumno->unsetRelation('preferencias');
        $this->assertNull($alumno->avatar_efectivo);
        $this->assertSame('iniciales', $alumno->tipo_avatar_efectivo);

        // Guardar modo teki
        $respTeki = $this->actingAs($alumno, 'web')->postJson('/usuario/preferencias', [
            'avatar_style' => 'teki',
        ]);
        $respTeki->assertOk()->assertJsonPath('preferencias.avatar_style', 'teki');
        $respTeki->assertJsonPath('preferencias.tipo_avatar', 'teki');

        $alumno->unsetRelation('preferencias');
        $this->assertStringContainsString('teki-oficial.webp', (string) $alumno->avatar_efectivo);
        $this->assertSame('teki', $alumno->tipo_avatar_efectivo);

        // Verificar que la vista de perfil muestra los 4 modos seleccionables
        $resPerfil = $this->actingAs($alumno, 'web')->get('/dashboard/modulo/perfil');
        $resPerfil->assertStatus(200);
        $htmlPerfil = (string) $resPerfil->getContent();
        $this->assertStringContainsString('selectorModoAvatar', $htmlPerfil);
        $this->assertStringContainsString('data-avatar-style="teki"', $htmlPerfil);
        $this->assertStringContainsString('data-avatar-style="iniciales"', $htmlPerfil);
    }

    public function test_sala_examen_compacta_sin_letras_de_opcion_ni_jerga(): void
    {
        $alumno = User::where('curp', 'DEMO010101HNNSAL01')->firstOrFail();

        $res = $this->actingAs($alumno, 'web')->get('/dashboard/modulo/aplicacion-fase1');
        $res->assertStatus(200);
        $html = (string) $res->getContent();

        $this->assertStringContainsString('data-sustentante=', $html);
        $this->assertStringContainsString('Guardado automático activo', $html);
        $this->assertStringNotContainsString('Blindaje Zero-Trust', $html);
        $this->assertStringNotContainsString('forma atómica', $html);

        $salaJs = (string) file_get_contents(public_path('js/modulos/sala-examen-dashboard.js'));
        $this->assertStringNotContainsString('${this.escaparHtml(letra)}', $salaJs);
        $this->assertStringNotContainsString('font-mono font-black text-sm', $salaJs);

        $livewireSala = (string) file_get_contents(resource_path('views/livewire/sala-examen.blade.php'));
        $this->assertStringNotContainsString('{{ $letraVisual }}', $livewireSala);
    }
}
