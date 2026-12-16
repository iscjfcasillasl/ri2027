<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * SPEC-036:
 * 1. Soporte integral de imágenes en reactivos psicométricos (Vocacional + Razonamiento):
 *    agrega `texto_alt_imagen` a `reactivos_psicometricos`, expone en `vw_reactivos_psicometricos_catalogo`
 *    y provee `sp_actualizar_imagen_reactivo_psicometrico`.
 * 2. Autoguardado y reanudación exacta en ambos tests:
 *    agrega `ultimo_reactivo_clave` y `updated_at` a `evaluaciones_aspirantes`,
 *    expone en `vw_evaluaciones_aspirantes` y actualiza `sp_guardar_respuesta_psicometrica`.
 * 3. Saneamiento monoeje + evidencia selectiva para exámenes Sandbox (`EX-SBX-*`):
 *    garantiza que cada examen `EX-SBX-*` tenga 5 reactivos estrictamente de su mismo eje
 *    con al menos 1-2 reactivos con `requiere_evidencia = 1`.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('reactivos_psicometricos') && ! Schema::hasColumn('reactivos_psicometricos', 'texto_alt_imagen')) {
            DB::statement("ALTER TABLE reactivos_psicometricos ADD COLUMN texto_alt_imagen VARCHAR(180) NULL AFTER ruta_imagen");
        }

        if (Schema::hasTable('evaluaciones_aspirantes')) {
            if (! Schema::hasColumn('evaluaciones_aspirantes', 'ultimo_reactivo_clave')) {
                DB::statement("ALTER TABLE evaluaciones_aspirantes ADD COLUMN ultimo_reactivo_clave VARCHAR(25) NULL AFTER codigo_estado");
            }
            if (! Schema::hasColumn('evaluaciones_aspirantes', 'updated_at')) {
                DB::statement("ALTER TABLE evaluaciones_aspirantes ADD COLUMN updated_at DATETIME NULL AFTER ultimo_reactivo_clave");
            }
        }

        // Vista catálogo de reactivos psicométricos (Vocacional + Razonamiento) con ruta_imagen y texto_alt_imagen
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE VIEW vw_reactivos_psicometricos_catalogo AS
            SELECT
                rp.clave_reactivo_psi AS clave,
                rp.codigo_tipo AS codigo_tipo,
                t.nombre AS nombre_tipo,
                rp.codigo_area AS codigo_area,
                a.nombre AS nombre_area,
                rp.planteamiento AS planteamiento,
                rp.instrucciones AS instrucciones,
                rp.ruta_imagen AS ruta_imagen,
                rp.texto_alt_imagen AS texto_alt_imagen,
                rp.orden AS orden,
                rp.activo AS activo
            FROM reactivos_psicometricos rp
            LEFT JOIN cat_tipos_test_psicometrico t ON rp.codigo_tipo = t.codigo_tipo
            LEFT JOIN cat_areas_vocacionales a ON rp.codigo_area = a.codigo_area
        SQL);

        // Vista evaluaciones aspirantes con trazabilidad de último reactivo contestado para retomar sesión
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE VIEW vw_evaluaciones_aspirantes AS
            SELECT
                ea.folio_evaluacion_psi,
                ea.curp_alumno,
                ea.codigo_tipo,
                ea.folio_inscripcion,
                ea.puntaje_obtenido,
                ea.percentil_estimado,
                ea.perfil_resultante,
                ea.codigo_area_primaria,
                ea.codigo_area_secundaria,
                ea.fecha_inicio,
                ea.fecha_finalizacion,
                ea.codigo_estado,
                ea.ultimo_reactivo_clave,
                ea.updated_at
            FROM evaluaciones_aspirantes ea
        SQL);

        // SP de guardado de respuesta psicométrica: actualiza también ultimo_reactivo_clave y updated_at
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_guardar_respuesta_psicometrica');
        DB::unprepared(<<<'SQL'
            CREATE PROCEDURE sp_guardar_respuesta_psicometrica(
                IN p_folio_evaluacion VARCHAR(35),
                IN p_clave_reactivo VARCHAR(25),
                IN p_letra_opcion CHAR(1),
                IN p_puntaje DECIMAL(5,2)
            )
            BEGIN
                INSERT INTO respuestas_aspirantes_psi (
                    folio_evaluacion_psi, clave_reactivo_psi, letra_opcion_seleccionada,
                    puntaje_asignado, fecha_registro
                ) VALUES (
                    p_folio_evaluacion, p_clave_reactivo, p_letra_opcion,
                    p_puntaje, NOW()
                )
                ON DUPLICATE KEY UPDATE
                    letra_opcion_seleccionada = p_letra_opcion,
                    puntaje_asignado = p_puntaje,
                    fecha_registro = NOW();

                UPDATE evaluaciones_aspirantes
                SET ultimo_reactivo_clave = p_clave_reactivo,
                    updated_at = NOW()
                WHERE folio_evaluacion_psi = p_folio_evaluacion;
            END
        SQL);

        // SP CQRS para gestionar imagen de estímulo en reactivos de ambos tests (Vocacional y Razonamiento)
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_actualizar_imagen_reactivo_psicometrico');
        DB::unprepared(<<<'SQL'
            CREATE PROCEDURE sp_actualizar_imagen_reactivo_psicometrico(
                IN p_clave_reactivo VARCHAR(25),
                IN p_ruta_imagen VARCHAR(255),
                IN p_texto_alt VARCHAR(180)
            )
            BEGIN
                UPDATE reactivos_psicometricos
                SET ruta_imagen = NULLIF(TRIM(p_ruta_imagen), ''),
                    texto_alt_imagen = NULLIF(TRIM(p_texto_alt), '')
                WHERE clave_reactivo_psi = p_clave_reactivo;
            END
        SQL);

        // Saneamiento monoeje de exámenes Sandbox (EX-SBX-*): asignar 5 reactivos del mismo eje (con evidencia selectiva)
        $examenesSbx = DB::table('vw_examenes_asignados')
            ->where('folio_examen', 'like', 'EX-SBX-%')
            ->get(['folio_examen', 'codigo_eje']);

        if ($examenesSbx->isNotEmpty()) {
            $reactivosPorEje = DB::table('reactivos as r')
                ->join('vw_cat_asignaturas as a', 'a.codigo_asignatura', '=', 'r.codigo_asignatura')
                ->where('r.clave_reactivo', 'like', 'READEM%')
                ->orderByDesc('r.requiere_evidencia')
                ->orderBy('r.clave_reactivo')
                ->get(['r.clave_reactivo', 'a.codigo_eje', 'r.requiere_evidencia'])
                ->groupBy(static fn (object $row): string => strtoupper(trim((string) $row->codigo_eje)));

            foreach ($examenesSbx as $ex) {
                $eje = strtoupper(trim((string) $ex->codigo_eje));
                $pool = $reactivosPorEje->get($eje);
                if (! $pool || $pool->isEmpty()) {
                    continue;
                }

                // Ordenar colocando evidencia en posiciones intermedias (ej. #2 y #4)
                $conEvi = $pool->filter(static fn (object $r): bool => (int) $r->requiere_evidencia === 1)->values();
                $sinEvi = $pool->filter(static fn (object $r): bool => (int) $r->requiere_evidencia !== 1)->values();
                $seleccion = [];
                if ($sinEvi->get(0)) {
                    $seleccion[] = $sinEvi->get(0)->clave_reactivo;
                }
                if ($conEvi->get(0)) {
                    $seleccion[] = $conEvi->get(0)->clave_reactivo;
                }
                if ($sinEvi->get(1)) {
                    $seleccion[] = $sinEvi->get(1)->clave_reactivo;
                }
                if ($conEvi->get(1)) {
                    $seleccion[] = $conEvi->get(1)->clave_reactivo;
                }
                foreach ($pool as $cand) {
                    if (count($seleccion) >= 5) {
                        break;
                    }
                    if (! in_array($cand->clave_reactivo, $seleccion, true)) {
                        $seleccion[] = $cand->clave_reactivo;
                    }
                }

                if ($seleccion !== []) {
                    DB::table('examenes_reactivos')
                        ->where('folio_examen', $ex->folio_examen)
                        ->delete();
                    foreach ($seleccion as $idx => $claveRea) {
                        DB::table('examenes_reactivos')->insert([
                            'folio_examen'       => $ex->folio_examen,
                            'clave_reactivo'     => $claveRea,
                            'orden_presentacion' => $idx + 1,
                        ]);
                    }
                }
            }
        }
    }

    public function down(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_actualizar_imagen_reactivo_psicometrico');
    }
};
