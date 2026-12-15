<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Providers\Filament\AdminPanelProvider;
use App\Providers\Filament\DirectorPanelProvider;
use App\Services\IdentidadPortalService;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

/**
 * Paneles Filament (admin/director) homologados a PLA-041.
 *
 * Nota: `PortalPanelProvider` fue eliminado en la fase F del PLA-041 por ser un
 * duplicado no registrado (id 'admin', ruta 'panel', sin uso). Este test ya no
 * lo importa ni lo instancia; en su lugar se valida que ambos paneles reales
 * sirven la hoja única `theme-default.css` por HEAD_START y no reintroducen el
 * azul TecNM heredado (#1b396a).
 */
class FilamentPanelTriadaLogosSidebarTest extends TestCase
{
    /**
     * Test 1: Configuración oficial de colores y layout en AdminPanelProvider.
     */
    public function test_admin_panel_provider_configura_paleta_oficial_y_sidebar_colapsable(): void
    {
        $panel = Filament::getPanel('admin');

        $this->assertEquals('admin', $panel->getId());
        $this->assertTrue($panel->hasSpaMode());
        $this->assertTrue($panel->isSidebarCollapsibleOnDesktop());
        $this->assertEquals('16.5rem', $panel->getSidebarWidth());
        $this->assertEquals('4.5rem', $panel->getCollapsedSidebarWidth());
        $this->assertEquals('2.5rem', $panel->getBrandLogoHeight());
    }

    /**
     * Test 2: Configuración oficial en DirectorPanelProvider.
     */
    public function test_director_panel_provider_configura_paleta_oficial_y_sidebar_colapsable(): void
    {
        $panel = Filament::getPanel('director');

        $this->assertEquals('director', $panel->getId());
        $this->assertTrue($panel->hasSpaMode());
        $this->assertTrue($panel->isSidebarCollapsibleOnDesktop());
        $this->assertEquals('16.5rem', $panel->getSidebarWidth());
        $this->assertEquals('4.5rem', $panel->getCollapsedSidebarWidth());
        $this->assertEquals('2.5rem', $panel->getBrandLogoHeight());
    }

    /**
     * Test 3: Los dos paneles reales responden 200 en su login, sirven la hoja
     * única `theme-default.css` (hook HEAD_START) y no exponen `#1b396a`.
     */
    public function test_logins_de_paneles_sirven_theme_default_css_por_head_start(): void
    {
        foreach (['/admin/login', '/director/login'] as $uri) {
            $response = $this->get($uri);

            $response->assertOk();

            $html = $response->getContent();

            $this->assertStringContainsString(
                'css/theme-default.css',
                $html,
                "El login del panel [{$uri}] debe cargar la hoja única css/theme-default.css vía HEAD_START."
            );
            $this->assertStringContainsString(
                '.fi-sidebar',
                $html,
                "El login del panel [{$uri}] debe incluir los estilos de homologación (.fi-sidebar)."
            );
            $this->assertStringNotContainsString(
                '#1b396a',
                strtolower($html),
                "El login del panel [{$uri}] no debe reintroducir el azul TecNM heredado #1b396a."
            );
            $this->assertStringNotContainsString(
                '#142340',
                strtolower($html),
                "El login del panel [{$uri}] no debe reintroducir el navy heredado #142340."
            );
        }
    }

    /**
     * Test 4: Renderizado de la tríada de logotipos sin errores y con dimensiones CLS.
     */
    public function test_vista_topbar_triada_logos_renderiza_correctamente(): void
    {
        $html = Blade::render('@include("filament.partials.topbar-triada-logos")');

        $this->assertStringContainsString('Logo Reto Iguana', $html);
        $this->assertStringContainsString('Logo Oficial ITNN', $html);
        $this->assertStringContainsString('Logo Oficial TecNM', $html);
        $this->assertStringContainsString('h-5 w-px bg-slate-200', $html);
        $this->assertStringContainsString('width="28"', $html);
    }

    /**
     * Test 5: Renderizado del brand institucional del sidebar.
     */
    public function test_vista_sidebar_brand_renderiza_correctamente(): void
    {
        $html = Blade::render('@include("filament.partials.sidebar-brand")');

        $this->assertStringContainsString('Logo Oficial ITNN', $html);
        $this->assertStringContainsString('Logo Reto Iguana', $html);
        $this->assertStringContainsString('Reto Iguana', $html);
    }

    /**
     * Test 6: Botón colapsador flotante posicionado exactamente a la mitad vertical (50% Y).
     */
    public function test_vista_sidebar_mid_toggle_contiene_conmutador_centrado(): void
    {
        $html = Blade::render('@include("filament.partials.sidebar-mid-toggle")');

        $this->assertStringContainsString('top-1/2 -translate-y-1/2', $html);
        $this->assertStringContainsString('$store.sidebar.isOpen', $html);
        $this->assertStringContainsString('$store.sidebar.close()', $html);
        $this->assertStringContainsString('$store.sidebar.open()', $html);
        $this->assertStringContainsString('left: 16.5rem', $html);
        $this->assertStringContainsString('left: 4.5rem', $html);
    }

    /**
     * Test 7: Distintivo de rol y adscripción institucional en el menú de usuario.
     */
    public function test_vista_user_role_badge_renderiza_datos_de_usuario_autenticado(): void
    {
        $usuario = new User([
            'curp' => 'TEST990101HNNRXX01',
            'correo_acceso' => 'admin.test@tecnm.mx',
            'codigo_rol' => 'ADM',
        ]);
        $this->actingAs($usuario);

        $html = Blade::render('@include("filament.partials.user-role-badge")');

        $this->assertTrue(str_contains($html, 'Super Administrador') || str_contains($html, 'Administrador ITNN'));

        // El punto de estado usa la clase del tema con token (antes bg-[#10b981]).
        $this->assertStringContainsString('fi-user-badge-dot', $html);
        $this->assertStringContainsString('fi-user-badge-name', $html);
    }

    /**
     * Test 8: Pie de página oficial de administración y tema de estilos por tokens.
     */
    public function test_admin_footer_y_theme_styles_renderizan(): void
    {
        $footerHtml = Blade::render('@include("filament.partials.admin-footer")');
        $this->assertStringContainsString('Instituto Tecnológico del Norte de Nayarit', $footerHtml);
        $this->assertStringContainsString('Reto Iguana 2027', $footerHtml);

        $stylesHtml = Blade::render('@include("filament.partials.theme-styles")');

        // Homologación por tokens canónicos (ya no hex sueltos #1b396a/#f59e0b).
        $this->assertStringContainsString('.fi-sidebar', $stylesHtml);
        $this->assertStringContainsString('var(--ri-sidebar-bg)', $stylesHtml);
        $this->assertStringContainsString('var(--ri-primary)', $stylesHtml);
        $this->assertStringContainsString('var(--ri-amber)', $stylesHtml);
        $this->assertStringNotContainsString('#1b396a', strtolower($stylesHtml));
        $this->assertStringNotContainsString('#142340', strtolower($stylesHtml));
    }

    /**
     * Test 9: IdentidadPortalService resuelve metadatos en caché para ITNN y Reto Iguana.
     */
    public function test_identidad_portal_service_resuelve_metadatos_en_cache(): void
    {
        $identidades = IdentidadPortalService::obtenerIdentidad();

        $this->assertIsArray($identidades);
        $this->assertArrayHasKey('itnn', $identidades);
        $this->assertArrayHasKey('reto_iguana', $identidades);
    }
}
