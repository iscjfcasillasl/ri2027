<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * SPEC-028: Depuración Segura Nivel A de Duplicidades en BD (`reto_iguanas_v2`).
 * - Retira 15 índices redundantes (2 duplicados exactos + 13 prefijos cubiertos por PK/compuesto).
 * - Retira 12 SPs 100 % huérfanos (0 referencias en app/views/routes/seeders/tests/BD).
 * - Retira 44 vistas 100 % huérfanas (23 alias legacy sin prefijo + 21 vistas vw_ o vista_ sin uso).
 * - Retira 7 tablas base vacías (0 filas, 0 referencias en repo/BD, 0 FKs entrantes externas).
 * - Cero pérdida de datos y cero impacto en funcionalidad activa (Nivel B documentado en artefacto).
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1. 12 Procedimientos 100 % huérfanos
        $spsHuerfanos = [
            'sp_get_institution_profile',
            'sp_get_public_institution_profile',
            'sp_log_institution_audit',
            'sp_save_institution_media',
            'sp_upsert_institution_profile',
            'sp_actualizar_datos_plantel_general',
            'sp_consultar_preregistros',
            'sp_doc_sincronizar_activo_institucional',
            'sp_guardar_respuesta_alumno',
            'sp_outbox_actualizar_estado',
            'sp_rbac_asignar_eje_usuario',
            'sp_reprogramar_contingencia_plantel_eje',
        ];
        foreach ($spsHuerfanos as $sp) {
            DB::unprepared("DROP PROCEDURE IF EXISTS `{$sp}`");
        }

        // 2. 44 Vistas 100 % huérfanas (23 alias sin prefijo + 21 vw_*/vista_*)
        $vistasHuerfanas = [
            'bitacora_cambios_catalogos',
            'cat_asentamientos',
            'ciudades',
            'estados',
            'estados_examen',
            'estados_historial',
            'estados_inscripcion',
            'estados_reactivo',
            'geo_ciudades',
            'geo_estados',
            'geo_municipios',
            'geo_tipos_asentamiento',
            'institution_media',
            'institution_profile_audits',
            'institution_profiles',
            'municipios',
            'participantes',
            'plantel_ems',
            'roles',
            'tipos_asentamiento',
            'tipos_pregunta',
            'tipos_premio',
            'user_preferences',
            'vista_ranking_planteles',
            'vista_reactivos_criticos',
            'vw_alumno_sede_registro',
            'vw_carrusel_departamentos_landing',
            'vw_cat_categorias_campos_dinamicos',
            'vw_cat_estados_emision_doc',
            'vw_cat_estados_hoja_doc',
            'vw_cat_estados_lote_doc',
            'vw_convocatoria_secciones_activas',
            'vw_dictamenes_doble_arbitro',
            'vw_doc_bitacora_accesos',
            'vw_evidencias_hash_colusion',
            'vw_examenes_hechos_bloqueo',
            'vw_mision_instinto_creaciones_n4',
            'vw_mision_instinto_fracasos',
            'vw_perfil_institucional_actores',
            'vw_perfil_roles',
            'vw_plantillas_reconocimientos_detalle',
            'vw_pub_auditoria_eventos',
            'vw_ranking_plantel_vigente',
            'vw_rbac_usuario_permisos_efectivos',
        ];
        foreach ($vistasHuerfanas as $vw) {
            DB::unprepared("DROP VIEW IF EXISTS `{$vw}`");
        }

        // 3. 7 Tablas base vacías (0 filas, 0 refs; hija antes que padre)
        $tablasHuerfanasVacias = [
            'convocatoria_bloque_lista_item',
            'convocatoria_bloque_tabla_celda',
            'convocatoria_bloque_tabla_fila',
            'convocatoria_sesion_comite',
            'convocatoria_version_historial',
            'mision_nodo_opcion',
            'premios_asignados',
        ];
        foreach ($tablasHuerfanasVacias as $tbl) {
            $existe = DB::selectOne(
                "SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE' AND TABLE_NAME = ?",
                [$tbl]
            );
            if ($existe) {
                $cnt = (int) (DB::selectOne("SELECT COUNT(*) AS c FROM `{$tbl}`")->c ?? 0);
                if ($cnt === 0) {
                    DB::unprepared("DROP TABLE IF EXISTS `{$tbl}`");
                }
            }
        }

        // 4. 15 Índices redundantes (exactos + prefijos cubiertos por PK/índice compuesto)
        $indicesRedundantes = [
            ['asentamientos', 'idx_asentamientos_cp_pla123'],
            ['plantel_ventana_eje', 'uq_ventana_conv_pl_eje'],
            ['asentamientos', 'idx_asentamientos_id'],
            ['cat_municipios', 'geo_municipios_id_estado_index'],
            ['evaluaciones_aspirantes', 'evaluaciones_aspirantes_curp_alumno_foreign'],
            ['examenes_hechos', 'fk_eh_estado'],
            ['historial_alumnos_plantel', 'historial_alumnos_plantel_clave_plantel_foreign'],
            ['historial_directores_plantel', 'historial_directores_plantel_clave_plantel_foreign'],
            ['noticias_reacciones', 'idx_noticia_reaccion_noticia'],
            ['planteles_medio_superior', 'planteles_medio_superior_codigo_subsistema_foreign'],
            ['planteles_medio_superior', 'planteles_medio_superior_id_asentamiento_foreign'],
            ['ranking_arcade_mision', 'idx_ram_curp'],
            ['reactivos', 'reactivos_clave_plantel_autor_foreign'],
            ['reactivos', 'reactivos_codigo_estado_foreign'],
            ['usuario_secciones_estado', 'idx_use_curp'],
        ];
        foreach ($indicesRedundantes as [$tabla, $idx]) {
            $existeIdx = DB::selectOne(
                'SELECT 1 AS ok FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ? LIMIT 1',
                [$tabla, $idx]
            );
            if ($existeIdx) {
                try {
                    DB::statement("ALTER TABLE `{$tabla}` DROP INDEX `{$idx}`");
                } catch (\Throwable) {
                    // Si InnoDB requiere el índice explícito por una FK específica en esta versión, conservar sin fallar
                }
            }
        }
    }

    public function down(): void
    {
        // Depuración de objetos huérfanos sin datos (Nivel A); no requiere restauración de datos.
    }
};
