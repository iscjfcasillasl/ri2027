<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Suite SPEC-015 — Consistencia BD–Formularios y Eliminación de Fallas Recurrentes:
 * - Parcial `partials.heroicons.globe-alt` existe y renderiza SVG válido.
 * - Validadores alineados a longitudes reales de BD (`id_asentamiento` `max:5`,
 *   `tipo_sostenimiento` `max:20`, `director_telefono` `max:20`, `director_codigo_genero` `max:1`).
 * - `PreferenciaUsuarioController` persiste cambios de `numero_exterior`/`numero_interior`/`id_asentamiento`.
 * - `FasesYDictamenesController` valida `fecha_evento` >= `fecha_cierre_inscripcion`.
 */
class Spec015ConsistenciaBdFormulariosYFallasRecurrentesTest extends TestCase
{
    public function test_parcial_heroicon_globe_alt_existe_y_renderiza(): void
    {
        $this->assertFileExists(resource_path('views/partials/heroicons/globe-alt.blade.php'));
        $svg = Blade::render("@include('partials.heroicons.globe-alt', ['solid' => false])");
        $this->assertStringContainsString('<svg', $svg);
    }

    public function test_validadores_alineados_a_longitudes_reales_de_bd_y_sin_perdida_domicilio(): void
    {
        $pref = File::get(app_path('Http/Controllers/PreferenciaUsuarioController.php'));
        $this->assertStringNotContainsString("'id_asentamiento'    => ['nullable', 'string', 'max:30']", $pref);
        $this->assertStringContainsString("'id_asentamiento'    => ['nullable', 'string', 'max:5']", $pref);
        $this->assertStringContainsString('$numExt !== null || $numInt !== null || $cp !== null || $idAsent !== null', $pref);

        $personal = File::get(app_path('Services/Planteles/PersonalPlantelService.php'));
        $this->assertStringNotContainsString("'max:10'],", $personal);

        $edicion = File::get(app_path('Services/Planteles/PlantelEdicionYNotificacionService.php'));
        $this->assertStringContainsString("'tipo_sostenimiento' => 'nullable|string|max:20'", $edicion);
        $this->assertStringContainsString("'director_telefono' => 'nullable|string|max:20'", $edicion);
        $this->assertStringContainsString("'director_codigo_genero' => 'nullable|string|max:1|in:M,F,H,X'", $edicion);

        $fases = File::get(app_path('Http/Controllers/FasesYDictamenesController.php'));
        $this->assertStringContainsString("'fecha_evento'             => 'nullable|date|after_or_equal:fecha_cierre_inscripcion'", $fases);
    }
}
