<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class Pla139SeparacionBlancaSinScrollLogosYMapaTest extends TestCase
{
    #[Test]
    public function separacion_carrusel_es_blanca_y_botones_no_tienen_scroll_horizontal(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $html = $response->getContent();

        // 1. Separación de carrusel al menú en color blanco
        $this->assertStringContainsString('h-6 sm:h-8 lg:h-10 w-full bg-white border-b border-slate-200', $html);

        // 2. Erradicación total de overflow-x-auto en el contenedor de botones del hero
        $this->assertStringNotContainsString('overflow-x-auto pb-1', $html);
        $this->assertStringContainsString('flex flex-wrap items-center gap-2.5 sm:gap-3 pt-2', $html);

        // 3. Texto informativo sin forzar desbordamiento horizontal
        $this->assertStringContainsString('inline-flex max-w-full items-center gap-2', $html);
    }

    #[Test]
    public function footer_presenta_logos_ampliados_y_mapa_con_mayor_dimension(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $html = $response->getContent();

        // Logos de la primera columna ampliados (h-16 sm:h-20 lg:h-22)
        $this->assertStringContainsString('h-16 sm:h-20 lg:h-22 w-auto object-contain bg-transparent drop-shadow-md', $html);

        // Imagen que abre el mapa ampliada (h-52 sm:h-60 lg:h-64)
        $this->assertStringContainsString('w-full h-52 sm:h-60 lg:h-64 object-cover group-hover:scale-105', $html);
        $this->assertStringContainsString('Ver ubicación en el mapa', $html);
    }
}
