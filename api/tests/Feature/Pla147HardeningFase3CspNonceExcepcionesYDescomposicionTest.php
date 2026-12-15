<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\Planteles\PersonalPlantelService;
use App\Services\Planteles\PlantelesV1YActivacionService;
use App\Services\Planteles\UbicacionesNacionalesService;
use Illuminate\Support\Facades\File;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Tests\TestCase;

/**
 * Suite integral PLA-147 (Fase 3 Final):
 * - CSP Enforced global + CSP estricto con Nonce (cero unsafe-inline/unsafe-eval) en rutas de autenticación.
 * - Eliminación total de atributos onerror= inline en todas las vistas Blade.
 * - Migración de scripts inline de layouts, auth y estado situacional a módulos JS externos CSP-safe.
 * - Saneamiento global de excepciones (cero fugas crudas de $e->getMessage() en controladores).
 * - Descomposición arquitectónica de PlantelesEmsController en 3 servicios cohesivos de dominio.
 */
class Pla147HardeningFase3CspNonceExcepcionesYDescomposicionTest extends TestCase
{
    public function test_rutas_auth_aplican_csp_enforced_estricto_con_nonce_sin_unsafe_inline(): void
    {
        foreach (['/login', '/recuperar-contrasena'] as $ruta) {
            $resp = $this->get($ruta);
            $resp->assertStatus(200);

            $csp = (string) $resp->headers->get('Content-Security-Policy');
            $this->assertNotSame('', $csp, "La ruta {$ruta} debe emitir cabecera Content-Security-Policy enforced.");
            $this->assertStringContainsString("object-src 'none'", $csp);
            $this->assertStringContainsString("base-uri 'self'", $csp);
            $this->assertStringContainsString("frame-ancestors 'self'", $csp);
            $this->assertStringContainsString("script-src-attr 'none'", $csp);
            $this->assertMatchesRegularExpression("/script-src 'self' 'nonce-[A-Za-z0-9+\/=]+'/", $csp);
            $this->assertStringNotContainsString("script-src 'self' 'unsafe-inline'", $csp);
            $this->assertStringNotContainsString("'unsafe-eval'", $csp);

            $html = (string) $resp->getContent();
            $this->assertStringContainsString('js/core/theme-boot.js', $html);
            $this->assertStringContainsString('js/modulos/auth-portal.js', $html);
            // Verificar cero bloques <script> inline ejecutables en vistas de autenticación
            $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*\bsrc\s*=)(?![^>]*application\/json)/i', $html);
        }
    }

    public function test_csp_nonce_es_unico_por_peticion_y_rutas_generales_emiten_csp_enforced(): void
    {
        $r1 = $this->get('/login');
        $r2 = $this->get('/login');

        preg_match("/'nonce-([^']+)'/", (string) $r1->headers->get('Content-Security-Policy'), $m1);
        preg_match("/'nonce-([^']+)'/", (string) $r2->headers->get('Content-Security-Policy'), $m2);

        $this->assertNotEmpty($m1[1] ?? '');
        $this->assertNotEmpty($m2[1] ?? '');
        $this->assertNotSame($m1[1], $m2[1], 'Cada petición HTTP debe generar un nonce criptográfico distinto.');

        $home = $this->get('/');
        $home->assertStatus(200);
        $cspHome = (string) $home->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("default-src 'self'", $cspHome);
        $this->assertStringContainsString("object-src 'none'", $cspHome);
        $this->assertStringContainsString("frame-ancestors 'self'", $cspHome);
        $this->assertNotSame('', (string) $home->headers->get('Content-Security-Policy-Report-Only'));
    }

    public function test_cero_atributos_onerror_inline_en_todas_las_vistas_blade(): void
    {
        $viewsDir = resource_path('views');
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($viewsDir));
        $violaciones = [];

        foreach ($it as $file) {
            if (! $file->isFile() || ! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }
            $contenido = (string) file_get_contents($file->getPathname());
            if (preg_match('/\bonerror\s*=/i', $contenido) === 1) {
                $violaciones[] = str_replace($viewsDir . DIRECTORY_SEPARATOR, '', $file->getPathname());
            }
        }

        $this->assertSame([], $violaciones, 'No deben quedar manejadores inline onerror= en vistas Blade: ' . implode(', ', $violaciones));
        $this->assertFileExists(public_path('js/core/theme-boot.js'));
        $this->assertFileExists(public_path('js/modulos/auth-portal.js'));
        $this->assertFileExists(public_path('js/modulos/estado-situacional.js'));
    }

    public function test_layouts_y_estado_situacional_migran_scripts_inline_a_modulos_externos(): void
    {
        $archivosSinInline = [
            resource_path('views/auth/login_plataforma.blade.php'),
            resource_path('views/auth/recuperar_contrasena.blade.php'),
            resource_path('views/auth/restablecer_contrasena.blade.php'),
            resource_path('views/layouts/app.blade.php'),
            resource_path('views/layouts/dashboard.blade.php'),
            resource_path('views/dashboard/modulos/seccion_estado_situacional_plantel.blade.php'),
        ];

        foreach ($archivosSinInline as $ruta) {
            $contenido = File::get($ruta);
            $this->assertDoesNotMatchRegularExpression(
                '/<script(?![^>]*\bsrc\s*=)(?![^>]*application\/json)/i',
                $contenido,
                "El archivo {$ruta} aún contiene un bloque <script> inline ejecutable."
            );
        }

        $situacional = File::get(resource_path('views/dashboard/modulos/seccion_estado_situacional_plantel.blade.php'));
        $this->assertStringContainsString('type="application/json" id="riSituacionalChartsData"', $situacional);
        $this->assertStringContainsString('js/modulos/estado-situacional.js', $situacional);
    }

    public function test_cero_fugas_crudas_de_excepciones_throwable_en_controladores(): void
    {
        $controllersDir = app_path('Http/Controllers');
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($controllersDir));
        $fugas = [];

        foreach ($it as $file) {
            if (! $file->isFile() || ! str_ends_with($file->getFilename(), '.php')) {
                continue;
            }
            $contenido = (string) file_get_contents($file->getPathname());
            // Detectar concatenaciones crudas de $e->getMessage() en mensajes JSON devueltos al cliente
            if (preg_match("/'(?:message|error|aviso_correo|aviso_activacion)'\s*=>\s*'[^']*'\s*\.\s*\\\$(?:e|ex|excepcion)->getMessage\(\)/", $contenido) === 1) {
                $fugas[] = $file->getFilename();
            }
        }

        $this->assertSame([], $fugas, 'Se detectaron fugas crudas de $e->getMessage() en respuestas de controladores: ' . implode(', ', $fugas));
    }

    public function test_planteles_ems_controller_descompuesto_en_servicios_cohesivos_y_delgado(): void
    {
        $this->assertTrue(class_exists(UbicacionesNacionalesService::class));
        $this->assertTrue(class_exists(PersonalPlantelService::class));
        $this->assertTrue(class_exists(PlantelesV1YActivacionService::class));

        $controllerPath = app_path('Http/Controllers/PlantelesEmsController.php');
        $lineCount = count(file($controllerPath) ?: []);
        $this->assertLessThan(1500, $lineCount, "PlantelesEmsController debe permanecer compacto tras descomposición (<1500 líneas; actual: {$lineCount}).");

        $contenido = File::get($controllerPath);
        $this->assertStringContainsString('UbicacionesNacionalesService', $contenido);
        $this->assertStringContainsString('PersonalPlantelService', $contenido);
        $this->assertStringContainsString('PlantelesV1YActivacionService', $contenido);

        // Validar resolución en contenedor IoC de Laravel
        $controller = app(\App\Http\Controllers\PlantelesEmsController::class);
        $this->assertInstanceOf(\App\Http\Controllers\PlantelesEmsController::class, $controller);
    }
}
