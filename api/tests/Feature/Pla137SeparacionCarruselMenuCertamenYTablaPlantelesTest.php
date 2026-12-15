<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class Pla137SeparacionCarruselMenuCertamenYTablaPlantelesTest extends TestCase
{
    #[Test]
    public function carrusel_tiene_separacion_con_nav_incluye_imagen_hero_teki_e_iluminacion_optimizada(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $html = $response->getContent();
        // Separación explícita en blanco (PLA-139 / PLA-137)
        $this->assertStringContainsString('h-6 sm:h-8 lg:h-10 w-full bg-white', $html);
        // Imagen 4 hero de Teki frente al ITNN
        $this->assertStringContainsString('hero-4-teki-itnn.webp', $html);
        // Iluminación optimizada de la veladura
        $this->assertStringContainsString('brightness-125', $html);
        // Botón explorar certamen apunta a bienvenida (no al final)
        $this->assertStringContainsString('href="#bienvenida-title"', $html);
    }

    #[Test]
    public function menu_certamen_no_tiene_opciones_deshabilitadas_y_despliega_submenus(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $html = $response->getContent();
        $this->assertStringContainsString('Categorías y Ejes de Conocimiento', $html);
        $this->assertStringContainsString('Premios y Estímulos', $html);
        $this->assertStringContainsString('Consultas · Folio Libro Maestro', $html);
        $this->assertStringContainsString('Resultados Oficiales', $html);
        $this->assertStringContainsString('Simulador / Práctica Sandbox', $html);
        $this->assertStringNotContainsString('pointer-events-none group-hover:pointer-events-auto', $html);
    }

    #[Test]
    public function planteles_validados_ofrece_vista_tabla_con_paginacion_filtros_y_miniatura_escudo(): void
    {
        $response = $this->get('/planteles');
        $response->assertStatus(200);

        $html = $response->getContent();
        // Vista de tabla / lista con DataGrid
        $this->assertStringContainsString('vistaModalidad', $html);
        $this->assertStringContainsString('Lista (Tabla)', $html);
        $this->assertStringContainsString('Escudo', $html);
        $this->assertStringContainsString('Clave CCT', $html);
        // Paginación 10, 20, 30
        $this->assertStringContainsString('porPagina', $html);
        $this->assertStringContainsString('<option value="10">10</option>', $html);
        $this->assertStringContainsString('<option value="20">20</option>', $html);
        $this->assertStringContainsString('<option value="30">30</option>', $html);
        // Función de resolución de escudo / logotipo miniatura
        $this->assertStringContainsString('resolverLogo', $html);
        // Verificación de datos en base de datos
        $plantel = DB::table('vw_planteles_participantes_postal')->where('clave_plantel', '18ETC0010X')->first();
        $this->assertNotNull($plantel);
        $this->assertNotNull($plantel->ruta_emblema);
    }
}
