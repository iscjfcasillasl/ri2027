<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * SPEC-016 — Descomposición editable de la cabecera de oficio de `KARDEX_INTEGRAL`
 * (`kdx_oficio_meta` -> 4 bloques independientes movibles) + `page_config` base.
 */
return new class extends Migration
{
    public function up(): void
    {
        $row = DB::table('doc_plantillas')
            ->where('id_plantilla', 'PLT-ITNN-2027-KDX-OF001')
            ->first();

        if (! $row || ! is_string($row->schema_json)) {
            return;
        }

        $schema = json_decode($row->schema_json, true);
        if (! is_array($schema) || ! is_array($schema['elements'] ?? null)) {
            return;
        }

        $nuevosElementos = [];
        foreach ($schema['elements'] as $el) {
            if (! is_array($el)) {
                continue;
            }
            if (($el['id'] ?? '') === 'kdx_oficio_meta') {
                $baseX = (float) ($el['x_mm'] ?? 78.5);
                $baseY = (float) ($el['y_mm'] ?? 31.0);
                $baseW = (float) ($el['w_mm'] ?? 123.5);
                $style = is_array($el['style'] ?? null) ? $el['style'] : [
                    'fontFamily' => 'Inter, sans-serif',
                    'fontSize' => 8.5,
                    'color' => '#334155',
                    'align' => 'right',
                    'bold' => false,
                ];
                $bloques = [
                    ['id' => 'kdx_meta_fecha', 'text' => '{{documento.lugar_y_fecha}}', 'dy' => 0.0, 'h' => 5.0],
                    ['id' => 'kdx_meta_oficio', 'text' => 'Oficio No. {{documento.numero_oficio}}', 'dy' => 5.2, 'h' => 5.0],
                    ['id' => 'kdx_meta_asunto', 'text' => 'Asunto: {{documento.asunto}}', 'dy' => 10.4, 'h' => 5.0],
                    ['id' => 'kdx_meta_certamen', 'text' => '{{certamen.nombre}}', 'dy' => 15.6, 'h' => 5.0],
                ];
                foreach ($bloques as $b) {
                    $y = round($baseY + $b['dy'], 2);
                    $nuevosElementos[] = [
                        'id' => $b['id'],
                        'type' => 'field',
                        'text' => $b['text'],
                        'page' => (int) ($el['page'] ?? 1),
                        'x_mm' => $baseX,
                        'y_mm' => $y,
                        'w_mm' => $baseW,
                        'h_mm' => $b['h'],
                        'x' => $baseX,
                        'y' => $y,
                        'w' => $baseW,
                        'h' => $b['h'],
                        'style' => $style,
                        'locked' => false,
                    ];
                }
                continue;
            }

            // Alinear coordenadas duales x/y/w/h con x_mm/y_mm/w_mm/h_mm
            if (isset($el['x_mm'])) $el['x'] = (float) $el['x_mm'];
            if (isset($el['y_mm'])) $el['y'] = (float) $el['y_mm'];
            if (isset($el['w_mm'])) $el['w'] = (float) $el['w_mm'];
            if (isset($el['h_mm'])) $el['h'] = (float) $el['h_mm'];
            $nuevosElementos[] = $el;
        }

        $schema['elements'] = $nuevosElementos;
        $schema['page_config'] = array_merge([
            'background_image' => '',
            'background_fit' => 'cover',
            'background_opacity' => 1.0,
            'header_height_mm' => 0,
            'header_bg' => '',
            'footer_height_mm' => 0,
            'footer_bg' => '',
            'watermark_text' => '',
            'watermark_opacity' => 0.08,
        ], is_array($schema['page_config'] ?? null) ? $schema['page_config'] : []);

        DB::table('doc_plantillas')
            ->where('id', $row->id)
            ->update([
                'schema_json' => json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ]);
    }

    public function down(): void
    {
        // Reversión segura: mantiene compatibilidad sin pérdida de datos de diseño
    }
};
