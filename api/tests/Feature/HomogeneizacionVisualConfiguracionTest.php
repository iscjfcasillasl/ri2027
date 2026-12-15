<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Test de guardia PLA-041 — Homogeneización visual y configuración.
 *
 * Verifica de forma automática que:
 *  1. El bundle `public/css/theme-default.css` está sincronizado con sus fuentes
 *     (`retoiguana:publicar-tema --check`) y expone los tokens canónicos.
 *  2. La configuración apunta a la BD `reto_iguanas`, a la URL real del proyecto
 *     y no conserva rutas del despliegue anterior (`ciencias-basicas`).
 *  3. Ninguna vista de interfaz reintroduce hex heredados del diseño v24–v40
 *     (sin contar las excepciones documentadas de emails/exports/reconocimientos).
 *  4. Ninguna vista de interfaz reintroduce tipografías retiradas
 *     (Lilita One, Nunito, Kalam, Plus Jakarta Sans).
 *  5. La estructura canónica de los layouts (público, dashboard y auth) sigue
 *     presente: `#body-home-content`, `ri-nav-principal`, `sidebar-institucional`,
 *     `ri-auth-card`/`ri-auth-header`/`ri-auth-body` y la hoja del tema.
 *
 * Norma: docs/sistema-diseno-visual.md §9 y plan PLA-041 fase G.
 */
class HomogeneizacionVisualConfiguracionTest extends TestCase
{
    /**
     * Hex de interfaz retirados por PLA-041 (docs/sistema-diseno-visual.md §10).
     * La búsqueda es insensible a mayúsculas/minúsculas.
     */
    private const HEX_PROHIBIDOS = [
        '#142340', // navy ad-hoc v39 (sidebar viejo)
        '#0a1122', // navy ad-hoc del shell oscuro viejo
        '#0b132b', // navy ad-hoc del shell oscuro viejo
        '#1b396a', // azul TecNM v24 (topbar/sidebar viejo)
        '#0284c7', // azul de botones viejo
        '#059669', // verde viejo de botones
        '#d97706', // ámbar viejo de botones
        '#14b8a6', // teal viejo de avatar/acentos
        '#fbbf24', // amarillo viejo de CTA
        '#162e60', // gradiente viejo de portada/hero
    ];

    /**
     * Tipografías retiradas de la interfaz (docs/sistema-diseno-visual.md §4).
     * Sólo se permiten en emails/exports/PDF/reconocimientos y arte aprobado.
     */
    private const FUENTES_PROHIBIDAS = [
        'Lilita One',
        'Nunito',
        'Kalam',
        'Plus Jakarta Sans',
    ];

    /**
     * Allowlist explícita y comentada de hex legítimos por archivo de interfaz.
     * Clave: ruta relativa a `resources/views` con separador `/`.
     * Valor: lista de hex permitidos en ese archivo.
     *
     * A fecha PLA-041 no hay excepciones cromáticas en las vistas de interfaz:
     * los fills de marca Google del botón OAuth (#4285F4, #34A853, #FBBC05,
     * #EA4335) no forman parte de la lista de hex heredados prohibidos, por lo
     * que no necesitan entrar en esta allowlist.
     *
     * @var array<string, array<int, string>>
     */
    private const ALLOWLIST_HEX = [
        // 'auth/login_plataforma.blade.php' => ['#4285F4', '#34A853', '#FBBC05', '#EA4335'],
    ];

    // ---------------------------------------------------------------------
    // 1. Bundle de tema sincronizado y tokens canónicos
    // ---------------------------------------------------------------------

    public function test_bundle_theme_default_esta_sincronizado_y_expone_tokens_canonicos(): void
    {
        $exitCode = Artisan::call('retoiguana:publicar-tema', ['--check' => true]);

        $this->assertSame(
            0,
            $exitCode,
            'El bundle public/css/theme-default.css está desfasado de resources/css/{tokens,themes/theme-default}.css: '
            . 'ejecuta `php artisan retoiguana:publicar-tema`.'
        );

        $ruta = public_path('css/theme-default.css');
        $this->assertFileExists($ruta, 'Debe existir el bundle generado public/css/theme-default.css.');

        $css = File::get($ruta);
        $tokensRequeridos = [
            '--ri-primary:',
            '--ri-sidebar-bg:',
            '--ri-accent:',
            '--ri-gold:',
            '--shadow-natural: 0 4px 20px rgba(0, 0, 0, 0.04);',
            '--radius-card: 4px;',
        ];

        foreach ($tokensRequeridos as $token) {
            $this->assertStringContainsString(
                $token,
                $css,
                "El bundle theme-default.css debe contener el token canónico [{$token}]."
            );
        }
    }

    // ---------------------------------------------------------------------
    // 2. Configuración: BD reto_iguanas, URL canónica y ausencia de rutas viejas
    // ---------------------------------------------------------------------

    public function test_configuracion_apunta_a_la_base_de_datos_reto_iguanas(): void
    {
        $this->assertContains(
            DB::connection()->getDatabaseName(),
            ['reto_iguanas', 'reto_iguanas_v2'],
            'La suite debe ejecutarse contra la BD de pruebas reto_iguanas o reto_iguanas_v2 (nunca contra retoiguana).'
        );

        $this->assertContains(
            config('database.connections.mysql.database'),
            ['reto_iguanas', 'reto_iguanas_v2'],
            'config/database.php (conexión mysql) debe resolver a reto_iguanas o reto_iguanas_v2.'
        );

        $phpunitXml = File::get(base_path('phpunit.xml'));
        $this->assertStringContainsString(
            'reto_iguanas',
            $phpunitXml,
            'phpunit.xml debe declarar DB_DATABASE=reto_iguanas para aislar la suite.'
        );

        $this->assertStringNotContainsString(
            'retoIguana',
            $phpunitXml,
            'phpunit.xml no debe conservar el nombre anterior de la BD (retoIguana).'
        );
    }

    public function test_configuracion_de_url_canonica_y_sin_ciencias_basicas(): void
    {
        $urlCanonica = 'http://localhost/retoiguana/api/public';

        // El .env es la fuente real de la URL de la aplicación.
        $env = File::get(base_path('.env'));
        $this->assertStringContainsString(
            'APP_URL=' . $urlCanonica,
            $env,
            "El .env debe declarar APP_URL={$urlCanonica}."
        );

        // En el entorno de pruebas phpunit.xml fuerza APP_URL=http://localhost
        // (para que route()/url() generen URIs locales). Ambos valores son
        // válidos; lo prohibido es conservar la ruta obsoleta ciencias-basicas.
        $appUrl = (string) config('app.url');
        $this->assertStringNotContainsString(
            'ciencias-basicas',
            $appUrl,
            'config(app.url) no debe conservar la ruta obsoleta /ciencias-basicas/.'
        );
        $this->assertContains(
            $appUrl,
            [$urlCanonica, 'http://localhost'],
            'config(app.url) debe ser la URL canónica o el override de testing de phpunit.xml.'
        );

        $services = File::get(base_path('config/services.php'));
        $this->assertStringNotContainsString(
            'ciencias-basicas',
            $services,
            'config/services.php no debe contener rutas/credenciales del despliegue ciencias-basicas.'
        );
    }

    // ---------------------------------------------------------------------
    // 3. Guarda de hex heredados en vistas de interfaz
    // ---------------------------------------------------------------------

    public function test_vistas_de_interfaz_no_contienen_hex_heredados(): void
    {
        $infracciones = [];

        foreach ($this->vistasDeInterfaz() as $rutaRelativa => $contenido) {
            $permitidos = self::ALLOWLIST_HEX[$rutaRelativa] ?? [];

            foreach (self::HEX_PROHIBIDOS as $hex) {
                if (stripos($contenido, $hex) === false) {
                    continue;
                }

                $permitido = false;
                foreach ($permitidos as $hexPermitido) {
                    if (strcasecmp($hexPermitido, $hex) === 0) {
                        $permitido = true;
                        break;
                    }
                }

                if (! $permitido) {
                    $infracciones[] = "{$rutaRelativa}: {$hex}";
                }
            }
        }

        $this->assertSame(
            [],
            $infracciones,
            "Vistas de interfaz con hex heredados de PLA-041 (usa tokens var(--ri-*) o clases del tema):\n - "
            . implode("\n - ", $infracciones)
        );
    }

    // ---------------------------------------------------------------------
    // 4. Guarda de tipografías retiradas en vistas de interfaz
    // ---------------------------------------------------------------------

    public function test_vistas_de_interfaz_no_contienen_fuentes_retiradas(): void
    {
        $infracciones = [];

        foreach ($this->vistasDeInterfaz() as $rutaRelativa => $contenido) {
            foreach (self::FUENTES_PROHIBIDAS as $fuente) {
                if (stripos($contenido, $fuente) !== false) {
                    $infracciones[] = "{$rutaRelativa}: {$fuente}";
                }
            }
        }

        $this->assertSame(
            [],
            $infracciones,
            "Vistas de interfaz con tipografías retiradas (sólo Inter/Montserrat; el resto se reserva a emails/exports/PDF):\n - "
            . implode("\n - ", $infracciones)
        );
    }

    // ---------------------------------------------------------------------
    // 5. Guarda de estructura canónica de layouts y autenticación
    // ---------------------------------------------------------------------

    public function test_layout_publico_conserva_estructura_canonica(): void
    {
        // El layout público inyecta theme-default.css vía
        // partials/estilos-paleta-convocatoria; se valida sobre el HTML real.
        $response = $this->get('/');
        $response->assertOk();

        $html = $response->getContent();

        $this->assertStringContainsString(
            'id="body-home-content"',
            $html,
            'El layout público debe conservar el contenedor #body-home-content.'
        );
        $this->assertStringContainsString(
            'ri-nav-principal',
            $html,
            'El layout público debe conservar la barra de navegación ri-nav-principal.'
        );
        $this->assertStringContainsString(
            'css/theme-default.css',
            $html,
            'El layout público debe cargar la hoja única css/theme-default.css.'
        );

        // El archivo del layout debe incluir la hoja única theme-default.css.
        $layout = File::get(resource_path('views/components/layouts/app.blade.php'));
        $this->assertStringContainsString('css/theme-default.css', $layout);
    }

    public function test_layout_dashboard_conserva_estructura_canonica(): void
    {
        $layout = File::get(resource_path('views/layouts/dashboard.blade.php'));

        $this->assertStringContainsString(
            'sidebar-institucional',
            $layout,
            'El layout del dashboard debe conservar la clase sidebar-institucional.'
        );
        $this->assertStringContainsString(
            'theme-default.css',
            $layout,
            'El layout del dashboard debe cargar la hoja única theme-default.css.'
        );
    }

    public function test_login_split_y_vistas_de_recuperacion_comparten_la_identidad_institucional(): void
    {
        // Login home: pantalla split-screen (hero con la convocatoria + panel derecho).
        $rutaLogin = resource_path('views/auth/login_plataforma.blade.php');
        $this->assertFileExists($rutaLogin);
        $login = File::get($rutaLogin);

        foreach (['login-hero', 'login-panel', 'login-shell', 'inputIdentificador', 'inputPassword'] as $elemento) {
            $this->assertStringContainsString(
                $elemento,
                $login,
                "La vista auth/login_plataforma.blade.php debe contener el elemento del login split [{$elemento}]."
            );
        }

        // Recuperación comparte el split-screen del login home.
        $rutaRecuperacion = resource_path('views/auth/recuperar_contrasena.blade.php');
        $this->assertFileExists($rutaRecuperacion);
        $recuperacion = File::get($rutaRecuperacion);

        foreach (['login-hero', 'login-panel', 'login-shell', 'identificador', 'Solicitar Enlace de Recuperación'] as $elemento) {
            $this->assertStringContainsString(
                $elemento,
                $recuperacion,
                "La vista auth/recuperar_contrasena.blade.php debe compartir el diseño del login split [{$elemento}]."
            );
        }

        // Restablecimiento comparte el mismo split-screen institucional.
        $rutaRestablecer = resource_path('views/auth/restablecer_contrasena.blade.php');
        $this->assertFileExists($rutaRestablecer);
        $restablecer = File::get($rutaRestablecer);

        foreach (['login-hero', 'login-panel', 'login-shell', 'id="password"', 'Actualizar Contraseña'] as $elemento) {
            $this->assertStringContainsString(
                $elemento,
                $restablecer,
                "La vista auth/restablecer_contrasena.blade.php debe compartir el diseño del login split [{$elemento}]."
            );
        }
    }

    // ---------------------------------------------------------------------
    // Utilidades
    // ---------------------------------------------------------------------

    /**
     * Devuelve todas las vistas Blade de interfaz (ruta relativa => contenido),
     * excluyendo las excepciones documentadas en docs/sistema-diseno-visual.md §8.
     *
     * @return array<string, string>
     */
    private function vistasDeInterfaz(): array
    {
        $base = resource_path('views');
        $vistas = [];

        foreach (File::allFiles($base) as $archivo) {
            if ($archivo->getExtension() !== 'php' || ! str_ends_with($archivo->getFilename(), '.blade.php')) {
                continue;
            }

            $relativa = str_replace('\\', '/', $archivo->getRelativePathname());

            if ($this->esExcepcionDocumentada($relativa)) {
                continue;
            }

            $vistas[$relativa] = File::get($archivo->getPathname());
        }

        return $vistas;
    }

    /**
     * Excepciones documentadas: correo (CSS inline por clientes), exports/PDF
     * (limitaciones de DomPDF) y reconocimientos oficiales (arte aprobado).
     */
    private function esExcepcionDocumentada(string $rutaRelativa): bool
    {
        if (str_starts_with($rutaRelativa, 'emails/') || str_starts_with($rutaRelativa, 'exports/') || str_starts_with($rutaRelativa, 'reportes/')) {
            return true;
        }

        return (bool) preg_match('#^dashboard/(reconocimiento|verificar_reconocimiento)#', $rutaRelativa);
    }
}
