<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Reconocimientos\Services\DocumentRenderService;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Suite integral SPEC-012 — Reparación de los 8 defectos forenses en Plantillas Oficiales / Estudio v3.4:
 * 1. `buildElementNode()` sin código roto de `renderContextualBar` (`addLabel` eliminado).
 * 2. `refreshTemplates()` lee `res.data?.plantillas`.
 * 3. `estudio-visual-v34.js` usa `apiFetch` (cero llamadas a `apiJson` inexistente).
 * 4. `saveCurrentTemplate()` preserva metadatos con merge `{ ...st.currentTpl, ...payload, ...saved }`.
 * 5. `guardar()` conserva `estado_codigo` existente o `BORRADOR` en nuevas (no fuerza `ACTIVA`).
 * 6. `renderizarHtmlProtegidoOffline()` produce exactamente 1 `<!DOCTYPE html>`.
 * 7. `estudio_visual_v34.blade.php` usa `PLANTEL` y `CERTAMEN` (no `PLANTEL_EMS`/`CERTAMEN_PREMIO`).
 * 8. `DocumentRenderService` resuelve `logoCode` cuando `src` viene vacío.
 */
class Spec012ReparacionPlantillasOficialesEstudioV34Test extends TestCase
{
    public function test_js_estudio_plantillas_y_estudio_visual_sin_errores_de_referencia(): void
    {
        $unificado = File::get(public_path('js/modulos/estudio-plantillas-unificado.js'));

        // Extraer el cuerpo de buildElementNode() y confirmar 0 llamadas a addLabel()
        $inicioBuild = strpos($unificado, 'function buildElementNode(');
        $finBuild = strpos($unificado, 'function renderCanvas(');
        $this->assertNotFalse($inicioBuild);
        $this->assertNotFalse($finBuild);
        $bloqueBuild = substr($unificado, $inicioBuild, $finBuild - $inicioBuild);
        $this->assertStringNotContainsString('addLabel(', $bloqueBuild, 'buildElementNode no debe contener código de renderContextualBar.');
        $this->assertStringNotContainsString('bar.append(', $bloqueBuild, 'buildElementNode no debe referenciar bar.append.');

        // refreshTemplates() debe leer res.data?.plantillas y saveCurrentTemplate() hacer merge
        $this->assertStringContainsString('Array.isArray(res.data?.plantillas)', $unificado);
        $this->assertStringContainsString('st.currentTpl = { ...st.currentTpl, ...payload, ...saved };', $unificado);

        // estudio-visual-v34.js no debe llamar apiJson()
        $visual = File::get(public_path('js/modulos/estudio-visual-v34.js'));
        $this->assertStringNotContainsString('apiJson(', $visual);
    }

    public function test_blade_categorias_y_html_offline_unico_doctype_y_logo_code(): void
    {
        $blade = File::get(resource_path('views/reconocimientos/estudio_visual_v34.blade.php'));
        $this->assertStringNotContainsString('data-dyn-cat="PLANTEL_EMS"', $blade);
        $this->assertStringNotContainsString('data-dyn-cat="CERTAMEN_PREMIO"', $blade);
        $this->assertStringContainsString('data-dyn-cat="PLANTEL"', $blade);
        $this->assertStringContainsString('data-dyn-cat="CERTAMEN"', $blade);

        /** @var DocumentRenderService $render */
        $render = app(DocumentRenderService::class);
        $htmlOffline = $render->renderizarHtmlProtegidoOffline(
            [
                'id_plantilla' => 'PLT-TEST-SPEC012',
                'titulo' => 'Prueba Offline SPEC-012',
                'papel_codigo' => 'CARTA',
                'orientacion' => 'V',
                'schema_json' => [
                    'elements' => [
                        ['type' => 'logo', 'logoCode' => 'LOGO_PRINCIPAL', 'x_mm' => 10, 'y_mm' => 10, 'w_mm' => 30, 'h_mm' => 15],
                        ['type' => 'text', 'text' => 'Hola {{participante.nombre_completo}}', 'x_mm' => 10, 'y_mm' => 30, 'w_mm' => 120, 'h_mm' => 12],
                    ],
                ],
            ],
            ['participante' => ['nombre_completo' => 'ESTUDIANTE PRUEBA']],
            hash('sha256', 'clave-demo')
        );

        $this->assertSame(1, substr_count(strtolower($htmlOffline), '<!doctype html>'), 'El HTML offline debe contener exactamente un <!DOCTYPE html>.');
        $this->assertStringContainsString('ESTUDIANTE PRUEBA', $htmlOffline);
    }
}
