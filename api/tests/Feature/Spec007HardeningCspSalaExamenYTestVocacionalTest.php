<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Suite integral SPEC-007:
 * - Hardening CSP de `sala-examen-dashboard.js` (0 `.innerHTML`, 0 `onclick=`).
 * - Limpieza CSP y neuro-inclusiva residual en `seccion_test_vocacional.blade.php`
 *   (0 `onclick=`, delegación `data-voc-action`, 0 "100%" ni "Diagnóstico").
 */
class Spec007HardeningCspSalaExamenYTestVocacionalTest extends TestCase
{
    public function test_sala_examen_dashboard_tiene_cero_innerhtml_y_cero_onclick(): void
    {
        $js = File::get(public_path('js/modulos/sala-examen-dashboard.js'));
        $this->assertStringNotContainsString('.innerHTML', $js);
        $this->assertStringNotContainsString('onclick=', $js);
        $this->assertStringContainsString('renderizarBotonContenido(', $js);
        $this->assertStringContainsString('renderizarTextoConImagenesMarkdown(', $js);
        $this->assertStringContainsString('replaceChildren(', $js);
    }

    public function test_seccion_test_vocacional_tiene_cero_onclick_y_cero_lenguaje_clinico_o_porcentaje_visible(): void
    {
        $blade = File::get(resource_path('views/dashboard/modulos/seccion_test_vocacional.blade.php'));
        $this->assertStringNotContainsString('onclick=', $blade);
        $this->assertStringNotContainsString('Batería Completada al 100%', $blade);
        $this->assertStringNotContainsString('Diagnóstico', $blade);
        $this->assertStringNotContainsString('diagnóstico', $blade);
        $this->assertStringContainsString('data-voc-action=', $blade);
        $this->assertStringContainsString('Exploración Completada', $blade);
        $this->assertStringContainsString('Concluir y Ver Perfil de Intereses', $blade);
    }
}
