<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * SPEC-017 — Corrige los 4 bloques de cabecera del Kárdex (`PLT-ITNN-2027-KDX-OF001`)
 * asignando `type: 'text'` y `token` explícito (`documento.lugar_y_fecha`,
 * `documento.numero_oficio`, `documento.asunto`, `certamen.nombre`) para eliminar
 * la repetición de `destinatario.nombre_completo`.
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

        $mapaMeta = [
            'kdx_meta_fecha' => ['text' => '{{documento.lugar_y_fecha}}', 'token' => 'documento.lugar_y_fecha'],
            'kdx_meta_oficio' => ['text' => 'Oficio No. {{documento.numero_oficio}}', 'token' => 'documento.numero_oficio'],
            'kdx_meta_asunto' => ['text' => 'Asunto: {{documento.asunto}}', 'token' => 'documento.asunto'],
            'kdx_meta_certamen' => ['text' => '{{certamen.nombre}}', 'token' => 'certamen.nombre'],
        ];

        foreach ($schema['elements'] as &$el) {
            if (! is_array($el)) {
                continue;
            }
            $idEl = (string) ($el['id'] ?? '');
            if (isset($mapaMeta[$idEl])) {
                $el['type'] = 'text';
                $el['text'] = $mapaMeta[$idEl]['text'];
                $el['token'] = $mapaMeta[$idEl]['token'];
            }
        }
        unset($el);

        DB::table('doc_plantillas')
            ->where('id', $row->id)
            ->update([
                'schema_json' => json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ]);
    }

    public function down(): void
    {
        // Reversión no destructiva
    }
};
