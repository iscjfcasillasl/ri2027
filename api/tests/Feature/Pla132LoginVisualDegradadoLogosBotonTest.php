<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * PLA-132: Verificación de Rediseño Visual y Ergonómico del Login Oficial.
 *
 * 1. Proporción Split-Screen 58/42 para mayor visibilidad de la portada del ITNN y Tekí.
 * 2. Degradado suave de fusión al blanco en el borde derecho (.login-hero::after).
 * 3. Reubicación del botón "Volver al Portal Oficial" con icono iguana.png abajo a la izquierda.
 * 4. Header de logotipos oficiales ampliado y visible (TecNM, ITNN, Reto Iguana).
 * 5. Tipografía de inputs, labels y botones escalada proporcionalmente garantizando 0 scroll.
 */
class Pla132LoginVisualDegradadoLogosBotonTest extends TestCase
{
    use DatabaseTransactions;

    public function test_login_shell_usa_proporcion_70_30_y_degradado_lateral(): void
    {
        $css = (string) file_get_contents(resource_path('css/themes/theme-default.css'));

        $this->assertTrue(
            str_contains($css, 'grid-template-columns: 70% 30%;') || str_contains($css, 'grid-template-columns: 58% 42%;'),
            'El tema debe definir la proporción split-screen de escritorio.'
        );
        $this->assertStringContainsString('.login-hero::after', $css);
        $this->assertStringContainsString('linear-gradient(to right,', $css);
        $this->assertStringContainsString('.login-btn-volver', $css);
        $this->assertStringContainsString('.login-card', $css);
    }

    public function test_login_hero_incluye_boton_volver_con_icono_iguana_abajo_a_la_izquierda(): void
    {
        $response = $this->get('/login');
        $response->assertOk();

        $html = (string) $response->getContent();

        // El hero visual contiene la imagen y el botón de retorno abajo a la izquierda
        $this->assertStringContainsString('images/teki/fondo_login_home.webp', $html);
        $this->assertStringContainsString('login-btn-volver', $html);
        $this->assertStringContainsString('images/teki/iguana.png', $html);
        $this->assertStringContainsString('Volver al Portal Oficial', $html);
        $this->assertStringContainsString('Reto Iguana 2027', $html);
        $this->assertStringContainsString('Olimpiada Regional · Sede ITNN', $html);
    }

    public function test_login_logos_bar_y_formulario_proporcional(): void
    {
        $response = $this->get('/login');
        $response->assertOk();

        $html = (string) $response->getContent();

        // Verificación de los logotipos oficiales requeridos
        $this->assertStringContainsString('images/logos/logo-tecnm.webp', $html);
        $this->assertStringContainsString('images/logos/logo-itnn.webp', $html);
        $this->assertStringContainsString('images/logos/logo-reto-iguana.webp', $html);

        // Clases de escala y tarjeta elevada con sombra
        $this->assertStringContainsString('login-card', $html);
        $this->assertStringContainsString('font-black text-[#0d1b33]', $html);
        $this->assertStringContainsString('text-sm font-semibold', $html);
        $this->assertStringContainsString('text-sm uppercase tracking-wider', $html);

        // Campos esenciales
        $this->assertStringContainsString('name="identificador"', $html);
        $this->assertStringContainsString('name="password"', $html);
        $this->assertStringContainsString('btnTogglePasswordLogin', $html);
        $this->assertStringContainsString('Ingresar a la Plataforma', $html);
        $this->assertStringContainsString('Google Institucional', $html);
    }

    public function test_login_mobile_fallback_volver_al_portal_presente(): void
    {
        $response = $this->get('/login');
        $response->assertOk();

        $html = (string) $response->getContent();

        // Fallback para dispositivos móviles (< 1024px)
        $this->assertStringContainsString('lg:hidden text-center', $html);
    }
}
