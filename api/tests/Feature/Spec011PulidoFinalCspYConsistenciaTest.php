<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Suite SPEC-011 — Pulido Final de Consistencia (`README.md`) y CSP `0 style=` en Test Vocacional L1.
 */
class Spec011PulidoFinalCspYConsistenciaTest extends TestCase
{
    public function test_test_vocacional_tiene_cero_style_inline_y_usa_clases_semanticas(): void
    {
        $blade = File::get(resource_path('views/dashboard/modulos/seccion_test_vocacional.blade.php'));
        $this->assertStringNotContainsString('style="', $blade);
        $this->assertStringNotContainsString('<style>', $blade);
        $this->assertStringNotContainsString('onclick=', $blade);
        $this->assertStringNotContainsString('onchange=', $blade);
        $this->assertStringContainsString('mi-voc-hero-banner', $blade);
        $this->assertStringContainsString('mi-voc-progress-fill', $blade);

        $css = File::get(public_path('css/mision-instinto-consola.css'));
        $this->assertStringContainsString('.mi-voc-hero-banner', $css);
        $this->assertStringContainsString('.mi-voc-progress-fill', $css);
        $this->assertStringContainsString('var(--ri-accent)', $css);
    }

    public function test_readme_raiz_sin_referencias_obsoletas_a_laravel12_o_bd_antigua(): void
    {
        $readme = File::get(dirname(base_path()) . '/README.md');
        $this->assertStringNotContainsString('Laravel 12', $readme);
        $this->assertStringNotContainsString('PHP 8.2+', $readme);
        $this->assertStringNotContainsString('BD reto_iguanas)', $readme);
        $this->assertStringNotContainsString('**`reto_iguanas`**', $readme);
        $this->assertStringContainsString('reto_iguanas_v2', $readme);
        $this->assertStringContainsString('Laravel 13', $readme);
    }
}
