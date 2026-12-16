<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // =====================================================================
        // FASE B5 (SPEC-033): CONSOLIDACIÓN MISIÓN INSTINTO Y RETIRO LEGACY
        // =====================================================================

        // 1. Preservar metadatos de microjuego_catalogo en mi_l2_catalogo_microjuegos.esquema_visual_json y retirar tabla legada
        if (Schema::hasTable('microjuego_catalogo') && Schema::hasTable('mi_l2_catalogo_microjuegos')) {
            $legados = DB::table('microjuego_catalogo')->orderBy('dificultad_base')->get();
            foreach ($legados as $idx => $m) {
                $ordenObjetivo = (int) ($m->dificultad_base ?? ($idx + 1));
                $l2 = DB::table('mi_l2_catalogo_microjuegos')
                    ->where('numero_orden', $ordenObjetivo)
                    ->first();

                if ($l2 && empty($l2->esquema_visual_json)) {
                    DB::table('mi_l2_catalogo_microjuegos')
                        ->where('codigo_microjuego', $l2->codigo_microjuego)
                        ->update([
                            'esquema_visual_json' => json_encode([
                                'referencia_arcade_v1' => [
                                    'codigo_legacy' => $m->codigo_microjuego,
                                    'tipo'          => $m->codigo_tipo_microjuego,
                                    'nivel'         => $m->codigo_nivel,
                                    'titulo'        => $m->titulo,
                                    'duracion_seg'  => (int) $m->duracion_segundos,
                                ],
                            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                        ]);
                }
            }

            DB::statement('DROP TABLE IF EXISTS microjuego_catalogo');
        }

        // 2. Retirar los 7 wrappers sp_*_legacy + SP huérfano sp_auditar_cobertura_banco
        $spsRetirar = [
            'sp_crear_intento_examen_legacy',
            'sp_crear_pregunta_legacy',
            'sp_crear_usuario_legacy',
            'sp_guardar_justificacion_imagen_legacy',
            'sp_guardar_respuesta_estudiante_legacy',
            'sp_registrar_bitacora_auditoria_legacy',
            'sp_registrar_bitacora_legacy_coordinador',
            'sp_auditar_cobertura_banco',
        ];

        foreach ($spsRetirar as $sp) {
            DB::unprepared("DROP PROCEDURE IF EXISTS `{$sp}`");
        }
    }

    public function down(): void
    {
        // Limpieza irreversible de wrappers legacy y catálogo duplicado de microjuegos
    }
};
