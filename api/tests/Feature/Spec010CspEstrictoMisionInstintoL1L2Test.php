<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Suite SPEC-010 — CSP Estricto en Misión Instinto L1 y L2:
 * - Cero bloques `<script>` ejecutables inline y cero bloques `<style>` inline
 *   en `seccion_mision_instinto.blade.php` y `seccion_test_vocacional.blade.php`.
 * - Activos externos `mision-instinto-consola.css`, `consola-dashboard.js` y `test-vocacional.js` presentes.
 */
class Spec010CspEstrictoMisionInstintoL1L2Test extends TestCase
{
    public function test_vistas_mision_instinto_l1_y_l2_sin_scripts_ni_estilos_inline_ejecutables(): void
    {
        $this->assertFileExists(public_path('css/mision-instinto-consola.css'));
        $this->assertFileExists(public_path('js/mision-instinto/consola-dashboard.js'));
        $this->assertFileExists(public_path('js/mision-instinto/test-vocacional.js'));

        $misionBlade = File::get(resource_path('views/dashboard/modulos/seccion_mision_instinto.blade.php'));
        $this->assertStringNotContainsString('<style>', $misionBlade);
        $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*\bsrc\s*=)(?![^>]*application\/json)/i', $misionBlade);
        $this->assertStringContainsString('id="riMisionInstintoBootstrap"', $misionBlade);
        $this->assertStringContainsString('js/mision-instinto/consola-dashboard.js', $misionBlade);
        $this->assertStringContainsString('css/mision-instinto-consola.css', $misionBlade);

        $vocBlade = File::get(resource_path('views/dashboard/modulos/seccion_test_vocacional.blade.php'));
        $this->assertStringNotContainsString('<style>', $vocBlade);
        $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*\bsrc\s*=)(?![^>]*application\/json)/i', $vocBlade);
        $this->assertStringContainsString('id="riTestVocacionalBootstrap"', $vocBlade);
        $this->assertStringContainsString('js/mision-instinto/test-vocacional.js', $vocBlade);
        $this->assertStringNotContainsString('onclick=', $vocBlade);
        $this->assertStringNotContainsString('onchange=', $vocBlade);
    }
}
