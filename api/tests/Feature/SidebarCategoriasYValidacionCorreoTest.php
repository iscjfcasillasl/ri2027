<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use App\Livewire\RegistroAspirante;

class SidebarCategoriasYValidacionCorreoTest extends TestCase
{
    /**
     * Valida que el sidebar incluya separadores de categorías y estructura jerárquica con línea guía.
     */
    public function test_sidebar_incluye_separadores_de_categorias_y_guias_subelementos(): void
    {
        $admin = User::whereIn('codigo_rol', ['ADM', 'SUPER_ADMIN'])->first();
        if (!$admin) {
            $admin = User::create([
                'curp' => 'ADMI010101HNNSXX01',
                'correo_acceso' => 'admin_test_sidebar@nortenayarit.tecnm.mx',
                'codigo_rol' => 'ADM',
                'contrasena_hash' => bcrypt('AdminReto2027#'),
                'activo' => 1,
                'cuenta_confirmada' => 1,
            ]);
        }

        $response = $this->actingAs($admin, 'web')->get('/dashboard/admin');
        $response->assertStatus(200);

        $html = $response->getContent();

        // 1. Verificar presencia de separadores de categorías
        $this->assertStringContainsString('sidebar-category-header', $html);
        $this->assertStringContainsString('PRINCIPAL', $html);
        $this->assertStringContainsString('PADRÓN INSTITUCIONAL', $html);
        $this->assertStringContainsString('GESTIÓN ACADÉMICA', $html);
        $this->assertStringContainsString('ADMINISTRACIÓN DEL SISTEMA', $html);
        $this->assertStringContainsString('INFORMACIÓN Y SOPORTE', $html);

        // 2. Verificar guía visual jerárquica para subelementos (clases del tema
        // PLA-041; el color del borde lo aporta `.submenu-accordion` en el bundle).
        $this->assertStringContainsString('submenu-accordion', $html);
        $this->assertStringContainsString('border-l-2', $html);

        // 3. Verificar función de acordeón autocolapsable en módulo ES6 dashboard-shell.js (CSP sin inline script)
        $this->assertStringContainsString('dashboard-shell.js', $html);
        $shellJs = file_get_contents(public_path('js/core/dashboard-shell.js')) ?: '';
        $this->assertStringContainsString('verificarYAutoColapsarScrollSidebar', $shellJs);
        $this->assertStringContainsString('scrollHeight > nav.clientHeight', $shellJs);
    }

    /**
     * Valida que el buscador de código postal muestre la información en UPPERCASE y cuente con lista de selección alfabética.
     */
    public function test_buscador_postal_despliega_informacion_en_uppercase_y_lista_alfabetica(): void
    {
        // 1. Encabezados y títulos en UPPERCASE en el componente Livewire con modo estado y municipio
        $componente = Livewire::test(RegistroAspirante::class)
            ->set('paso_actual', 2)
            ->set('modo_busqueda_domicilio', 'estado_municipio')
            ->assertSee('Lista de Selección (Orden Alfabético A-Z)')
            ->assertSee('select_asentamiento_municipio');

        // 2. Comportamiento en modo búsqueda rápida por C.P.
        $componente->set('modo_busqueda_domicilio', 'rapida')
            ->set('termino_busqueda_domicilio', '63000')
            ->assertSee('select_asentamiento_rapido')
            ->assertSee('Lista de Selección (Orden Alfabético A-Z)');

        // 3. Autocompletado georreferenciado en UPPERCASE
        $componente->set('codigo_postal', '63000');
        $this->assertEquals('NAYARIT', $componente->get('estado'));
        $this->assertEquals('TEPIC', $componente->get('municipio'));
    }

    /**
     * Valida que la duplicidad de correo electrónico sea prevenida y notificada limpiamente.
     */
    public function test_registro_aspirante_previene_duplicidad_de_correo_electronico(): void
    {
        // Correo ya existente de un usuario del sistema
        Livewire::test(RegistroAspirante::class)
            ->set('curp', 'NUEV070707HNNSEC88')
            ->set('correo_electronico', 'admin_service@nortenayarit.tecnm.mx')
            ->set('paso_actual', 2)
            ->call('siguientePaso')
            ->assertHasErrors(['correo_electronico']);
    }
}
