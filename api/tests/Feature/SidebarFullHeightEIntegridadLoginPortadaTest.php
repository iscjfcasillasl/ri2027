<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Integridad visual de los shells institucionales (PLA-042/PLA-043):
 * sidebar full-height, tema único, login split-screen sin scroll y portada
 * de la convocatoria en el portal público.
 */
class SidebarFullHeightEIntegridadLoginPortadaTest extends TestCase
{
    /**
     * Test 1: theme-styles de Filament conserva el sidebar full-height y ya no
     * reintroduce hexadecimales del diseño anterior (usa tokens --ri-*).
     */
    public function test_theme_styles_filament_conserva_sidebar_fullheight_y_tokens(): void
    {
        $ruta = resource_path('views/filament/partials/theme-styles.blade.php');
        $this->assertFileExists($ruta);
        $view = (string) file_get_contents($ruta);

        foreach (['.fi-sidebar', '100vh', '100dvh', 'margin-left: 16.5rem', 'fi-sidebar-item'] as $selector) {
            $this->assertStringContainsString(
                $selector,
                $view,
                "theme-styles.blade.php debe conservar el selector/medida [{$selector}]."
            );
        }

        $this->assertStringContainsString(
            'var(--ri-',
            $view,
            'theme-styles.blade.php debe consumir los tokens del sistema de diseño.'
        );

        // Sin los hex heredados del diseño v24.
        foreach (['#11244d', '#080d1e', '#1b396a', '#142340'] as $hexHeredado) {
            $this->assertStringNotContainsString(
                $hexHeredado,
                strtolower($view),
                "theme-styles.blade.php no debe reintroducir el hex heredado [{$hexHeredado}]."
            );
        }
    }

    /**
     * Test 2: el layout del dashboard mantiene el sidebar de altura completa,
     * el contenido principal y los enganches de tema/JS.
     */
    public function test_dashboard_layout_conserva_shell_y_tema(): void
    {
        $view = (string) file_get_contents(resource_path('views/layouts/dashboard.blade.php'));

        foreach (['sidebar-institucional', 'id="mainContent"', 'theme-default.css', 'theme_mode', 'sidebar-is-collapsed'] as $elemento) {
            $this->assertStringContainsString(
                $elemento,
                $view,
                "layouts/dashboard.blade.php debe conservar [{$elemento}]."
            );
        }

        $this->assertStringContainsString('var(--ri-', $view, 'El shell del dashboard debe usar tokens --ri-*.');
    }

    /**
     * Test 3: el login home es split-screen de altura completa y sin scroll
     * (hero con la convocatoria + panel derecho con el formulario).
     */
    public function test_login_plataforma_es_split_screen_sin_scroll(): void
    {
        $css = (string) file_get_contents(resource_path('css/themes/theme-default.css'));
        $this->assertStringContainsString('.login-shell', $css);
        $this->assertStringContainsString('overflow: hidden;', $css);
        $this->assertStringContainsString('.login-hero', $css);
        $this->assertStringContainsString('.login-panel', $css);

        $response = $this->get('/login');
        $response->assertOk();
        $response->assertViewIs('auth.login_plataforma');
        $response->assertViewHas('convocatoriaActiva');
        $response->assertViewHas('portadaConvocatoriaUrl');

        $content = (string) $response->getContent();

        $this->assertTrue(
            str_contains($content, 'convocatoria_2027.png')
            || str_contains($content, 'banner_convocatoria_reto_iguana_2027.png'),
            'El hero del login debe proyectar la imagen de la convocatoria del evento.'
        );

        foreach (['login-shell', 'login-hero', 'login-panel', 'Login Único Institucional', 'Iniciar Sesión'] as $elemento) {
            $this->assertStringContainsString($elemento, $content);
        }

        $this->assertStringContainsString('name="identificador"', $content);
        $this->assertStringContainsString('name="password"', $content);
        $this->assertStringContainsString('Ingresar con Google Institucional', $content);
        $this->assertStringNotContainsString('Pre-Registro 2027', $content);
        $this->assertStringContainsString('Ver convocatoria', $content);
    }

    /**
     * Test 4: el póster/portada oficial y el enlace a login se proyectan en el
     * portal de inicio (/).
     */
    public function test_portal_inicio_exhibe_portada_oficial_y_enlace_a_login(): void
    {
        $response = $this->get('/');
        $response->assertOk();
        $content = (string) $response->getContent();

        $this->assertTrue(
            str_contains($content, 'convocatoria_2027.png')
            || str_contains($content, 'banner_convocatoria_reto_iguana_2027.png')
        );

        $this->assertStringContainsString('href="http://localhost/login"', $content);
        $this->assertStringContainsString('Iniciar Sesión', $content);
    }

    /**
     * Test 5: la pantalla de login se renderiza dentro del layout de acceso
     * (sin header/footer públicos que generen scroll) y con tipografía oficial.
     */
    public function test_login_usa_layout_de_acceso_y_tipografia_institucional(): void
    {
        $layout = (string) file_get_contents(resource_path('views/components/layouts/auth.blade.php'));

        $this->assertStringContainsString('overflow-hidden', $layout);
        $this->assertStringContainsString('Inter', $layout);
        $this->assertStringContainsString('Montserrat', $layout);
        $this->assertStringNotContainsString('Lilita One', $layout);
        $this->assertStringNotContainsString('Nunito', $layout);

        $login = (string) file_get_contents(resource_path('views/auth/login_plataforma.blade.php'));
        $this->assertTrue(
            str_contains($login, 'x-layouts.auth') || str_contains($login, 'x-layouts.app'),
            'El login debe utilizar el layout institucional oficial.'
        );
    }
}
