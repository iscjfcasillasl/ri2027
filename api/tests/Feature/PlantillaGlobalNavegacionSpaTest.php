<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Role;
use App\Livewire\Paginas\Inicio;
use App\Livewire\Paginas\Convocatorias;
use App\Livewire\Paginas\Categorias;
use App\Livewire\Paginas\Cronograma;
use App\Livewire\Paginas\Premiacion;
use App\Livewire\Paginas\Privacidad;
use App\Livewire\Paginas\Terminos;
use App\Livewire\Paginas\Contacto;
use Livewire\Livewire;

class PlantillaGlobalNavegacionSpaTest extends TestCase
{
    /**
     * Test 1: La ruta raíz '/' carga la vista de Inicio con las 3 secciones y ancho completo.
     */
    public function test_landing_inicio_responde_ok_y_contiene_estructura_3_secciones(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Reto Iguana 2027');
        $response->assertSee('Olimpiada del Conocimiento');
        $response->assertSee('Descubre tu talento, impulsa tu futuro');
        $response->assertSee('w-full max-w-none');
        $response->assertSee('wire:navigate');
        $response->assertSee('TecNM');
        $response->assertSee('Instituto Tecnológico del Norte de Nayarit');
    }

    /**
     * Test 2: Las rutas del menú superior responden HTTP 200 y renderizan sus componentes Livewire.
     */
    public function test_rutas_menu_superior_responden_200_en_modo_spa(): void
    {
        Livewire::test(Inicio::class)->assertStatus(200);
        Livewire::test(Convocatorias::class)->assertStatus(200)->assertSee('Bases de la Convocatoria Oficial');
        Livewire::test(Categorias::class)->assertStatus(200)->assertSee('Lógica y Ciencias Exactas');
        Livewire::test(Cronograma::class)->assertStatus(200)->assertSee('Cronograma de Actividades');
        Livewire::test(Premiacion::class)->assertStatus(200)->assertSee('Premiación y Reconocimientos');
    }

    /**
     * Test 3: Las rutas legales del pie responden HTTP 200.
     */
    public function test_rutas_pie_de_pagina_responden_200(): void
    {
        Livewire::test(Privacidad::class)->assertStatus(200)->assertSee('Aviso de Privacidad');
        Livewire::test(Terminos::class)->assertStatus(200)->assertSee('Términos de Uso');
        Livewire::test(Contacto::class)->assertStatus(200)->assertSee('Contacto y Sede Oficial');
    }

    /**
     * Test 4: La navegación interna usa la directiva wire:navigate en los enlaces.
     */
    public function test_enlaces_internos_contienen_wire_navigate(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('wire:navigate');
        $response->assertSee(route('convocatoria'));
        $response->assertSee(route('categorias'));
        $response->assertSee(route('cronograma'));
        $response->assertSee(route('premiacion'));
        $response->assertDontSee('Pre-Registro 2027');
        $response->assertSee(route('privacidad'));
        $response->assertSee(route('terminos'));
        $response->assertSee(route('contacto'));
    }

    /**
     * Test 5: Los enlaces externos tienen target="_blank" y rel="noopener noreferrer".
     */
    public function test_enlaces_externos_incluyen_atributos_seguros(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('target="_blank"', false);
        $response->assertSee('rel="noopener noreferrer"', false);
        $response->assertSee('https://www.tecnm.mx');
        $response->assertSee('https://www.plataformadetransparencia.org.mx');
    }

    /**
     * Test 6: La ruta '/home' redirige correctamente a la ruta 'inicio' para compatibilidad.
     */
    public function test_ruta_home_redirige_a_inicio(): void
    {
        $response = $this->get('/home');

        $response->assertRedirect(route('inicio'));
    }

    /**
     * Test 7: El panel de administración en Filament tiene activado SPA, Top Navigation y Full Width.
     */
    public function test_panel_filament_admin_incluye_configuracion_spa_y_ancho_completo(): void
    {
        $panel = \Filament\Facades\Filament::getPanel('admin');

        $this->assertNotNull($panel);
        $this->assertTrue($panel->hasSpaMode(), 'El panel de Filament debe tener activado el modo SPA');
        $this->assertTrue($panel->isSidebarCollapsibleOnDesktop(), 'El panel de Filament debe tener barra lateral colapsable');
        $this->assertEquals(\Filament\Support\Enums\Width::Full, $panel->getMaxContentWidth());
    }

    /**
     * Test 8: El panel de directores EMS en Filament tiene activado SPA, Sidebar colapsable y Full Width.
     */
    public function test_panel_filament_director_incluye_configuracion_spa_y_ancho_completo(): void
    {
        $panel = \Filament\Facades\Filament::getPanel('director');

        $this->assertNotNull($panel);
        $this->assertTrue($panel->hasSpaMode(), 'El panel de directores debe tener activado el modo SPA');
        $this->assertTrue($panel->isSidebarCollapsibleOnDesktop(), 'El panel de directores debe tener barra lateral colapsable');
        $this->assertEquals(\Filament\Support\Enums\Width::Full, $panel->getMaxContentWidth());
    }

    /**
     * Test 9: Las vistas públicas no exponen la alineación de carreras de los tracks (solo para control interno).
     */
    public function test_vistas_publicas_no_exponen_alineacion_carreras_tracks(): void
    {
        $rutas = ['/', '/categorias', '/premiacion', '/login'];

        foreach ($rutas as $ruta) {
            $response = $this->get($ruta);
            $response->assertStatus(200);
            $response->assertDontSee('Alineado a:');
            $response->assertDontSee('Carrera Alineada en el ITNN:');
            $response->assertDontSee('Ingeniería Afín ITNN');
            $response->assertDontSee('Aplica para las carreras: ITIC, IGE e IDC.');
        }
    }
}
