<?php

namespace Tests\Feature;

use Tests\TestCase;

class Spec024CspReportePedagogicoYCoberturaPlantelTest extends TestCase
{
    public function test_reporte_pedagogico_sin_script_inline_y_con_asset_externo(): void
    {
        $this->assertFileExists(public_path('js/modulos/reporte-pedagogico.js'));
        $blade = (string) file_get_contents(resource_path('views/dashboard/modulos/seccion_reporte_pedagogico.blade.php'));

        $this->assertStringNotContainsString('<script>', $blade);
        $this->assertStringContainsString('id="reportePedagogicoChartsData"', $blade);
        $this->assertStringContainsString('js/modulos/reporte-pedagogico.js', $blade);
    }

    public function test_participacion_cobertura_muestra_desglose_por_plantel_real_y_exporta_con_heroicons(): void
    {
        $html = view('dashboard.modulos.seccion_participacion_cobertura', [
            'analiticaConsolidada' => [
                'resumen' => (object) [
                    'total_planteles_participantes' => 35,
                    'total_inscripciones_reales' => 6,
                    'total_docentes_reales' => 10,
                    'examenes_finalizados' => 2,
                ],
                'subsistemas' => collect(),
                'plantelesTotal' => 35,
            ],
        ])->render();

        $this->assertStringContainsString('Desglose de Participación por Plantel EMS (Operación Real)', $html);
        $this->assertStringContainsString('participacion-plantel', $html);
        $this->assertStringNotContainsString('onclick=', $html);
        $this->assertStringNotContainsString('style=', $html);
    }
}
