<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Reconocimientos\Services\DocumentRenderService;
use App\Domains\Reconocimientos\Services\PlantillaDatosOrigenService;
use App\Services\CodigoQrService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Suite integral SPEC-016 — Coherencia Total de Plantillas, Logos BD sin 404, QR con Logo ITNN,
 * Cabecera Editable en Kárdex, Fondo/Encabezado/Pie/Marca de Agua 1:1 y Grid Orientativo Real.
 */
class Spec016CoherenciaPlantillasLogosQrKardexYPageConfigTest extends TestCase
{
    public function test_qr_svg_incluye_logo_itnn_al_centro(): void
    {
        $svg = app(CodigoQrService::class)->generarSvg('https://retoiguana.itnn.edu.mx/verificar-documento/TEST2027');
        $this->assertStringContainsString('<svg', $svg);
        $this->assertStringContainsString('<image href="data:image/', $svg, 'El QR SVG debe incrustar el logotipo institucional ITNN al centro.');
    }

    public function test_kardex_integral_tiene_cuatro_bloques_de_cabecera_editables_independientes(): void
    {
        $row = DB::table('vw_doc_plantillas')->where('id_plantilla', 'PLT-ITNN-2027-KDX-OF001')->first();
        $this->assertNotNull($row);
        $schema = json_decode((string) $row->schema_json, true);
        $this->assertIsArray($schema);
        $ids = collect($schema['elements'] ?? [])->pluck('id')->all();

        $this->assertNotContains('kdx_oficio_meta', $ids, 'El bloque monolítico kdx_oficio_meta debe haberse separado.');
        $this->assertContains('kdx_meta_fecha', $ids);
        $this->assertContains('kdx_meta_oficio', $ids);
        $this->assertContains('kdx_meta_asunto', $ids);
        $this->assertContains('kdx_meta_certamen', $ids);
        $this->assertArrayHasKey('page_config', $schema);
    }

    public function test_grid_orientativo_en_modo_real_no_inyecta_datos_ficticios_y_page_config_renderiza_en_html(): void
    {
        /** @var PlantillaDatosOrigenService $origen */
        $origen = app(PlantillaDatosOrigenService::class);
        $filasInexistente = $origen->resolverFilas('PERFIL_RIASEC', ['participante' => ['curp' => 'ZZZZ010101HNNXXX99']], 'real');
        $this->assertSame([], $filasInexistente, 'En modo real, un estudiante sin perfil orientativo no debe recibir filas ficticias de muestra.');

        /** @var DocumentRenderService $render */
        $render = app(DocumentRenderService::class);
        $html = $render->renderizarHtmlDocumento([
            'id_plantilla' => 'PLT-TEST-PAGE-CFG',
            'titulo' => 'Prueba Page Config',
            'papel_codigo' => 'CARTA',
            'orientacion' => 'V',
            'schema_json' => [
                'page_config' => [
                    'header_height_mm' => 18,
                    'header_bg' => '#11244D',
                    'footer_height_mm' => 12,
                    'footer_bg' => '#0F766E',
                    'watermark_text' => 'ITNN OFICIAL',
                    'watermark_opacity' => 0.1,
                ],
                'elements' => [
                    ['type' => 'text', 'text' => 'Contenido Oficial', 'x_mm' => 20, 'y_mm' => 40, 'w_mm' => 100, 'h_mm' => 10],
                ],
            ],
        ], [], false);

        $this->assertStringContainsString('height:18mm;background:#11244D', $html);
        $this->assertStringContainsString('height:12mm;background:#0F766E', $html);
        $this->assertStringContainsString('ITNN OFICIAL', $html);
    }

    public function test_editor_tiene_controles_xywh_formas_y_page_config(): void
    {
        $blade = File::get(resource_path('views/dashboard/modulos/seccion_plantillas_documentos.blade.php'));
        $this->assertStringContainsString('id="inputHeaderHeightMm"', $blade);
        $this->assertStringContainsString('id="inputFooterHeightMm"', $blade);
        $this->assertStringContainsString('id="inputBackgroundImageUrl"', $blade);
        $this->assertStringContainsString('id="inputWatermarkText"', $blade);

        $js = File::get(public_path('js/modulos/estudio-plantillas-unificado.js'));
        $this->assertStringContainsString('getCurrentPageConfig()', $js);
        $this->assertStringContainsString("['X', 'x_mm', 'x']", $js);
        $this->assertStringContainsString("type === 'line' || type === 'shape' || type === 'shape_block'", $js);
    }
}
