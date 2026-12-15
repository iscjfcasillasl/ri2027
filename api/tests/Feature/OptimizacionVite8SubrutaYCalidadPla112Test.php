<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\EvaluacionPsicometricaAspirante;
use App\Models\EvaluacionAspirante;
use App\Models\Inscripcion;
use App\Models\PerfilColorConvocatoria;
use App\Services\ResultadosInstitucionalesService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class OptimizacionVite8SubrutaYCalidadPla112Test extends TestCase
{
    #[Test]
    public function public_index_aisla_env_mod_php_y_paleta_es_resiliente(): void
    {
        $indexPhp = (string) file_get_contents(public_path('index.php'));
        $this->assertStringContainsString('Env::disablePutenv()', $indexPhp);
        $this->assertStringContainsString("PHP_SAPI !== 'cli'", $indexPhp);

        $fallback = PerfilColorConvocatoria::paletaRespaldoOficial();
        $this->assertSame('#11244d', $fallback->color_primario);
        $this->assertSame('#0f766e', $fallback->color_acento);

        $activa = PerfilColorConvocatoria::obtenerPerfilActivo();
        $this->assertInstanceOf(PerfilColorConvocatoria::class, $activa);

        PerfilColorConvocatoria::invalidarCache();
        $this->assertFalse(Cache::has('paleta_convocatoria_activa___activa__'));
    }

    #[Test]
    public function package_json_y_manifest_compilado_corresponden_a_vite_8(): void
    {
        $pkg = json_decode((string) file_get_contents(base_path('package.json')), true);
        $this->assertIsArray($pkg);
        $this->assertSame('^8.0.0', $pkg['devDependencies']['vite'] ?? null);
        $this->assertSame('^3.2.1', $pkg['devDependencies']['laravel-vite-plugin'] ?? null);
        $this->assertFileExists(public_path('build/manifest.json'));
    }

    #[Test]
    public function vistas_error_y_login_y_subrutas_xampp_son_consistentes(): void
    {
        foreach (['403', '404', '419', '500', 'custom'] as $codigo) {
            $this->assertFileExists(resource_path("views/errors/{$codigo}.blade.php"));
        }

        $login = (string) file_get_contents(resource_path('views/auth/login_plataforma.blade.php'));
        $this->assertDoesNotMatchRegularExpression('/<body\s*<!--/', $login);
        $this->assertStringContainsString('overflow-y: auto !important;', $login);
        $this->assertStringNotContainsString('onclick="togglePasswordFallback()"', $login);

        $pase = (string) file_get_contents(resource_path('views/dashboard/mision-instinto-pase.blade.php'));
        $this->assertStringContainsString('Reto Iguana_ Misión Instinto.png', $pase);
        $this->assertStringNotContainsString('Misin Instinto', $pase);
        $this->assertStringContainsString('images/optimized/logo-sep.webp', $pase);
        $this->assertStringContainsString('images/optimized/logo-itnn.webp', $pase);

        $engine = (string) file_get_contents(public_path('js/mision-instinto/engine.js'));
        $this->assertStringContainsString("assetUrl('/api/mision-instinto/iniciar')", $engine);
        $this->assertStringContainsString('this.n1m1Pattern', $engine);
        $this->assertStringContainsString('this.n1m2Switches', $engine);

        $evalBlade = (string) file_get_contents(resource_path('views/livewire/evaluacion-psicometrica-aspirante.blade.php'));
        $this->assertStringNotContainsString('href="/registro"', $evalBlade);
        $this->assertStringNotContainsString("route('registro.aspirante')", $evalBlade);
        $this->assertStringContainsString("url('/dashboard/admin')", $evalBlade);
        $this->assertStringContainsString('1 Reactivo / Pantalla', $evalBlade);
        $this->assertStringContainsString('$reactivo->ruta_imagen', $evalBlade);
        $this->assertStringContainsString('$opcion->ruta_imagen', $evalBlade);

        $perfil = (string) file_get_contents(resource_path('views/dashboard/modulos/seccion_perfil.blade.php'));
        $this->assertStringNotContainsString("fetch('/usuario/estudiante/actualizar-datos'", $perfil);
        $this->assertStringContainsString("url('/usuario/estudiante/actualizar-datos')", $perfil);

        $fase1 = (string) file_get_contents(resource_path('views/dashboard/modulos/seccion_aplicacion_fase1.blade.php'));
        $this->assertStringNotContainsString("DB::table('examenes_hechos')", $fase1);
        $this->assertStringContainsString('images/logos/logo-iguana.webp', $fase1);
    }

    #[Test]
    public function componentes_js_y_modulos_saneados_respetan_dialogos_institucionales_y_csp(): void
    {
        $archivos = [
            public_path('js/modulos/coordinadores.js'),
            public_path('js/modulos/tipos-usuario.js'),
            public_path('js/modulos/admin.js'),
            public_path('js/modulos/directorio-ems.js'),
            public_path('js/modulos/perfil-usuario.js'),
            public_path('js/modulos/simulacros.js'),
            public_path('js/modulos/sala-examen-dashboard.js'),
            public_path('js/modulos/banco-reactivos.js'),
        ];

        foreach ($archivos as $ruta) {
            $contenido = (string) file_get_contents($ruta);
            $this->assertDoesNotMatchRegularExpression('/\balert\s*\(/', $contenido, "No debe existir alert() en {$ruta}");
            $this->assertDoesNotMatchRegularExpression('/\bconfirm\s*\(/', $contenido, "No debe existir confirm() en {$ruta}");
            $this->assertDoesNotMatchRegularExpression('/\bprompt\s*\(/', $contenido, "No debe existir prompt() en {$ruta}");
        }

        $bancoJs = (string) file_get_contents(public_path('js/modulos/banco-reactivos.js'));
        $this->assertStringContainsString('requiere_evidencia:', $bancoJs);
        $this->assertStringContainsString('resolverUrlImagen(', $bancoJs);

        $simJs = (string) file_get_contents(public_path('js/modulos/simulacros.js'));
        $this->assertStringContainsString('if (this.estado.verificadas[r.clave]) return;', $simJs);

        $fases = (string) file_get_contents(resource_path('views/dashboard/modulos/seccion_fases_convocatoria.blade.php'));
        $this->assertStringContainsString("cargarModuloAsincrono('fases-convocatoria')", $fases);
        $this->assertDoesNotMatchRegularExpression('/\balert\s*\(|\bconfirm\s*\(/', $fases);
    }

    #[Test]
    public function evaluacion_psicometrica_livewire_navega_un_reactivo_por_pantalla(): void
    {
        $inscripcion = Inscripcion::query()->first();
        if (!$inscripcion) {
            $this->markTestSkipped('No hay inscripciones disponibles en BD para probar navegación unitaria.');
        }

        // Probar sobre una copia conceptual sin evaluaciones previas cerradas cuando exista folio disponible
        $sinCompletar = Inscripcion::whereDoesntHave('evaluacionesPsicometricas', function ($q): void {
            $q->where('codigo_tipo', 'VOCACIONAL_RIASEC')->where('codigo_estado', 'COMPLETADA');
        })->first();

        if (!$sinCompletar) {
            // Verificar al menos que si ya completó carga resultados sin errores
            Livewire::test(EvaluacionPsicometricaAspirante::class, ['folio' => $inscripcion->folio_inscripcion])
                ->assertSet('folio_inscripcion', $inscripcion->folio_inscripcion);
            return;
        }

        Livewire::test(EvaluacionPsicometricaAspirante::class, ['folio' => $sinCompletar->folio_inscripcion])
            ->assertSet('paso_actual', 'VOCACIONAL')
            ->assertSet('indice_vocacional', 0)
            ->call('siguienteVocacional')
            ->call('anteriorVocacional')
            ->assertSet('indice_vocacional', 0)
            ->call('aceptarTestIQ')
            ->assertSet('paso_actual', 'IQ_TEST')
            ->assertSet('indice_iq', 0);
    }

    #[Test]
    public function filtro_reactivos_criticos_usa_escala_porcentual_correcta_sin_falsos_positivos(): void
    {
        $serviceCode = (string) file_get_contents(app_path('Services/ResultadosInstitucionalesService.php'));
        $this->assertStringNotContainsString('$umbralNormalizado / 100', $serviceCode);

        $servicio = app(ResultadosInstitucionalesService::class);
        $lista = $servicio->obtenerReactivosCriticosDetalle(null, null, 75.0);
        foreach ($lista as $item) {
            $this->assertGreaterThanOrEqual(75.0, (float) $item['tasa_error_pct']);
            $this->assertTrue((bool) $item['es_critico']);
        }
    }
}
