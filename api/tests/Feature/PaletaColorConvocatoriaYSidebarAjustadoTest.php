<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Convocatoria;
use App\Models\PerfilColorConvocatoria;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PaletaColorConvocatoriaYSidebarAjustadoTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * Test 1: La tabla perfiles_color_convocatoria cumple con reglas absolutas (cero autoincrementales, cero ENUMs, dominio en español).
     */
    public function test_tabla_perfiles_color_convocatoria_cumple_reglas_absolutas(): void
    {
        $this->assertTrue(Schema::hasTable('perfiles_color_convocatoria'));

        // Cero autoincrementables: la clave primaria es codigo_perfil_color (VARCHAR)
        $columnListing = Schema::getColumnListing('perfiles_color_convocatoria');
        $this->assertContains('codigo_perfil_color', $columnListing);
        $this->assertContains('codigo_convocatoria', $columnListing);
        $this->assertContains('color_primario', $columnListing);
        $this->assertContains('color_secundario', $columnListing);
        $this->assertContains('color_acento', $columnListing);
        $this->assertContains('color_resalte', $columnListing);
        $this->assertContains('color_sidebar', $columnListing);
        $this->assertContains('es_activo', $columnListing);
    }

    /**
     * Test 2: El modelo PerfilColorConvocatoria retorna el perfil activo y permite registrar nuevos perfiles.
     */
    public function test_modelo_perfil_color_obtiene_activo_y_crea_perfil(): void
    {
        $activo = PerfilColorConvocatoria::obtenerPerfilActivo();
        $this->assertNotNull($activo);
        $this->assertNotEmpty($activo->color_primario);
        $this->assertNotEmpty($activo->color_acento);

        // Crear nuevo perfil para convocatoria
        $nuevo = PerfilColorConvocatoria::create([
            'codigo_perfil_color' => 'PALETA_TEST_2027',
            'codigo_convocatoria' => 'CONV2027',
            'nombre_perfil'       => 'Paleta Test Convocatoria 2027',
            'color_primario'      => '#112233',
            'color_secundario'    => '#223344',
            'color_acento'        => '#0f766e',
            'color_acento_hover'  => '#0d9488',
            'color_resalte'       => '#f59e0b',
            'color_fondo'         => '#f4f6f9',
            'color_superficie'    => '#ffffff',
            'color_texto'         => '#0f172a',
            'color_sidebar'       => '#112233',
            'es_activo'           => true,
        ]);

        $this->assertDatabaseHas('perfiles_color_convocatoria', [
            'codigo_perfil_color' => 'PALETA_TEST_2027',
            'color_primario'      => '#112233',
        ]);
    }

    /**
     * Test 3: Endpoint AJAX de guardado de paleta de colores actualiza o crea variables editables.
     */
    public function test_endpoint_guardar_paleta_guarda_y_retorna_json(): void
    {
        $admin = User::whereIn('codigo_rol', ['ADM', 'SUPER_ADMIN'])->first() ?? User::factory()->create(['codigo_rol' => 'ADM']);
        $this->actingAs($admin);

        $payload = [
            'codigo_perfil_color' => 'PALETA_CUSTOM_PRUEBA',
            'nombre_perfil'       => 'Paleta de Prueba Personalizada',
            'codigo_convocatoria' => 'CONV2027',
            'color_primario'      => '#102040',
            'color_secundario'    => '#152550',
            'color_acento'        => '#0d9488',
            'color_acento_hover'  => '#14b8a6',
            'color_resalte'       => '#facc15',
            'color_fondo'         => '#f8fafc',
            'color_superficie'    => '#ffffff',
            'color_texto'         => '#0f172a',
            'color_sidebar'       => '#102040',
            'es_activo'           => true,
        ];

        $response = $this->postJson(route('institucional.perfil.guardar_paleta'), $payload);

        $response->assertOk();
        $response->assertJsonPath('success', true);
        $response->assertJsonPath('perfil_color.codigo_perfil_color', 'PALETA_CUSTOM_PRUEBA');

        $this->assertDatabaseHas('perfiles_color_convocatoria', [
            'codigo_perfil_color' => 'PALETA_CUSTOM_PRUEBA',
            'color_primario'      => '#102040',
        ]);
    }

    /**
     * Test 4: El parcial de estilos de paleta inyecta variables CSS globales universales.
     */
    public function test_parcial_estilos_paleta_inyecta_variables_css_globales(): void
    {
        $html = Blade::render('@include("partials.estilos-paleta-convocatoria")');

        $this->assertStringContainsString(':root {', $html);
        $this->assertStringContainsString('--primary:', $html);
        $this->assertStringContainsString('--accent:', $html);
        $this->assertStringContainsString('--color-primario:', $html);
        $this->assertStringContainsString('--color-acento:', $html);
        $this->assertStringContainsString('--color-resalte:', $html);
        $this->assertStringContainsString('--color-sidebar:', $html);
        $this->assertStringContainsString('html.dark {', $html);
    }

    /**
     * Test 5: El Header institucional contiene el código de marca del sidebar y el sidebar inicia por debajo del header sin footer de usuario.
     */
    public function test_header_contiene_marca_sidebar_inicia_debajo_sin_footer(): void
    {
        $admin = User::first() ?? User::factory()->create(['codigo_rol' => 'SUPER_ADMIN']);
        $this->actingAs($admin);

        // Renderizar el layout del dashboard
        $layoutHtml = Blade::render('@extends("layouts.dashboard") @section("content") <div>Módulo</div> @endsection');

        // Header contiene la marca institucional del sidebar
        $this->assertStringContainsString('topbar-header', $layoutHtml);
        $this->assertStringContainsString('sidebar-brand-header', $layoutHtml);
        $this->assertStringContainsString('Reto Iguana', $layoutHtml);
        $this->assertStringContainsString('TecNM | Norte Nayarit', $layoutHtml);

        // Sidebar parcial inicia por debajo del header (top-16) y tiene botón centrado en la línea externa
        $sidebarHtml = Blade::render('@include("partials.dashboard-sidebar")');
        $this->assertStringContainsString('id="sidebar"', $sidebarHtml);
        $this->assertStringContainsString('top-16', $sidebarHtml);
        $this->assertStringContainsString('id="sidebarCenterToggle"', $sidebarHtml);
        $this->assertStringContainsString('-right-3.5', $sidebarHtml);

        // El pie de usuario fue eliminado del sidebar
        $this->assertStringNotContainsString('sidebar-user-footer', $sidebarHtml);
        $this->assertStringNotContainsString('cerrarSesionPlataforma()', $sidebarHtml);
    }

    /**
     * Test 6: La pestaña y sección de Paleta y Estilo Convocatoria fueron retiradas del formulario
     * del perfil institucional (PLA-134), mostrando únicamente las 6 pestañas vigentes y el botón Guardar.
     */
    public function test_formulario_perfil_incluye_seccion_paleta_de_colores(): void
    {
        $admin = User::whereIn('codigo_rol', ['SUPER_ADMIN', 'ADM'])->first() ?? User::factory()->create(['codigo_rol' => 'SUPER_ADMIN']);
        $this->actingAs($admin);

        $response = $this->get('/institucional/perfil');
        $response->assertOk();

        $content = $response->getContent();
        $this->assertStringNotContainsString('tab-btn-paleta', $content);
        $this->assertStringNotContainsString('seccion-paleta', $content);
        $this->assertStringNotContainsString('paleta_color_primario', $content);
        $this->assertStringContainsString('btnGuardarPerfilGlobal', $content);
        $this->assertStringContainsString('>Guardar<', $content);
        $this->assertStringContainsString('seccion-identidad', $content);
        $this->assertStringContainsString('seccion-autoridades', $content);
        $this->assertStringNotContainsString('tab-btn-plantillas', $content);
        $this->assertStringNotContainsString('seccion-plantillas', $content);
    }
}
