<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Índices idempotentes en tablas SEPOMEX para búsqueda unificada omnibox sin escaneos lentos
        $crearIndice = static function (string $tabla, string $nombre, string $definicion): void {
            $existe = DB::selectOne(
                'SELECT 1 AS e FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ? LIMIT 1',
                [$tabla, $nombre]
            );
            if (! $existe) {
                try {
                    DB::statement("ALTER TABLE {$tabla} ADD INDEX {$nombre} ({$definicion})");
                } catch (\Throwable) {
                    // Omitir si la tabla es vista o no soporta índice
                }
            }
        };

        $crearIndice('asentamientos', 'idx_asentamientos_nombre_prefijo', 'nombre_asentamiento(40)');
        $crearIndice('municipios', 'idx_municipios_nombre_estado', 'codigo_estado, nombre_municipio(40)');
        $crearIndice('estados', 'idx_estados_nombre', 'nombre_estado(40)');
        $crearIndice('evaluaciones_aspirantes', 'idx_eval_curp_tipo_fin', 'curp_alumno, codigo_tipo, fecha_finalizacion');

        // 2. Vistas de lectura para Perfil Psicométrico Integral (Misión Instinto + RIASEC + IQ) bajo gobernanza SP-Only
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE VIEW vw_mision_instinto_progreso_rondas AS
            SELECT
                apr.codigo_progreso,
                apr.curp_alumno,
                apr.codigo_nivel,
                cn.nombre_nivel,
                cn.numero_orden,
                apr.puntaje_obtenido,
                apr.tiempo_empleado_segundos,
                apr.completado,
                apr.fecha_inicio,
                apr.fecha_finalizacion,
                COALESCE(cdr.puntos_meta, 100) AS puntos_meta,
                COALESCE(cdr.tiempo_limite_segundos, 180) AS tiempo_limite_segundos
            FROM alumno_progreso_ronda apr
            LEFT JOIN cat_nivel_metamorfosis cn
                ON cn.codigo_nivel = apr.codigo_nivel
            LEFT JOIN config_dificultad_ronda cdr
                ON cdr.codigo_nivel = apr.codigo_nivel;

            CREATE OR REPLACE VIEW vw_mision_instinto_sesiones AS
            SELECT
                ps.codigo_sesion_juego,
                ps.curp_alumno,
                ps.fecha_inicio,
                ps.fecha_fin,
                ps.estado_sesion,
                pe.codigo_estimacion,
                pe.clave_macro_area_sugerida,
                pe.carrera_itnn_recomendada,
                pe.porcentaje_afinidad,
                pe.analisis_cualitativo,
                pe.fecha_calculo
            FROM perfil_sesion ps
            LEFT JOIN perfil_estimacion pe
                ON pe.codigo_sesion_juego = ps.codigo_sesion_juego;

            CREATE OR REPLACE VIEW vw_mision_instinto_telemetria_resumen AS
            SELECT
                pe.codigo_sesion_juego,
                COUNT(*) AS total_eventos,
                COALESCE(AVG(NULLIF(pe.tiempo_delta_ms, 0)), 0) AS latencia_promedio_ms,
                SUM(CASE WHEN pe.tipo_evento LIKE 'MICROJUEGO_%' THEN 1 ELSE 0 END) AS total_eventos_microjuego,
                SUM(CASE WHEN pe.tipo_evento IN ('RESILIENCIA', 'FALLO_RECUPERADO', 'INTENTO_FALLIDO') THEN 1 ELSE 0 END) AS eventos_resiliencia,
                MAX(pe.fecha_evento) AS ultimo_evento_at
            FROM perfil_evento pe
            GROUP BY pe.codigo_sesion_juego;
        SQL);

        // 3. Optimización de vistas analíticas: eliminar fan-out cartesiano y corregir estados reales ('APRO', 'COMPLETADA')
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE VIEW vw_analitica_por_subsistema AS
            SELECT
                s.codigo_subsistema,
                s.nombre AS nombre_subsistema,
                COALESCE(pl.planteles_activos, 0) AS planteles_activos,
                COALESCE(ins.alumnos_inscritos, 0) AS alumnos_inscritos,
                COALESCE(ex.examenes_finalizados, 0) AS examenes_finalizados,
                COALESCE(ex.promedio_calificacion, 0) AS promedio_calificacion
            FROM cat_subsistemas s
            LEFT JOIN (
                SELECT
                    codigo_subsistema,
                    COUNT(DISTINCT CASE WHEN participa_evento = 1 AND deleted_at IS NULL THEN clave_plantel END) AS planteles_activos
                FROM planteles_medio_superior
                GROUP BY codigo_subsistema
            ) pl ON pl.codigo_subsistema = s.codigo_subsistema
            LEFT JOIN (
                SELECT
                    p.codigo_subsistema,
                    COUNT(DISTINCT i.curp_alumno) AS alumnos_inscritos
                FROM inscripciones i
                INNER JOIN planteles_medio_superior p ON p.clave_plantel = i.clave_plantel
                WHERE i.curp_alumno NOT LIKE 'DEMO%'
                GROUP BY p.codigo_subsistema
            ) ins ON ins.codigo_subsistema = s.codigo_subsistema
            LEFT JOIN (
                SELECT
                    p.codigo_subsistema,
                    COUNT(DISTINCT e.folio_examen) AS examenes_finalizados,
                    ROUND(AVG(e.calificacion_obtenida), 2) AS promedio_calificacion
                FROM examenes_hechos e
                INNER JOIN planteles_medio_superior p ON p.clave_plantel = e.clave_plantel
                WHERE e.curp NOT LIKE 'DEMO%'
                  AND e.codigo_estado = 'FIN'
                  AND e.calificacion_obtenida IS NOT NULL
                GROUP BY p.codigo_subsistema
            ) ex ON ex.codigo_subsistema = s.codigo_subsistema;

            CREATE OR REPLACE VIEW vw_analitica_por_eje AS
            SELECT
                ej.codigo_eje,
                ej.nombre AS nombre_eje,
                COALESCE(ins.total_inscritos, 0) AS total_inscritos,
                COALESCE(ex.examenes_finalizados, 0) AS examenes_finalizados,
                COALESCE(ex.promedio_calificacion, 0) AS promedio_calificacion
            FROM cat_ejes_conocimiento ej
            LEFT JOIN (
                SELECT
                    ie.codigo_eje,
                    COUNT(DISTINCT i.folio_inscripcion) AS total_inscritos
                FROM inscripciones_ejes ie
                INNER JOIN inscripciones i ON i.folio_inscripcion = ie.folio_inscripcion
                WHERE i.curp_alumno NOT LIKE 'DEMO%'
                GROUP BY ie.codigo_eje
            ) ins ON ins.codigo_eje = ej.codigo_eje
            LEFT JOIN (
                SELECT
                    codigo_eje,
                    COUNT(DISTINCT folio_examen) AS examenes_finalizados,
                    ROUND(AVG(calificacion_obtenida), 2) AS promedio_calificacion
                FROM examenes_hechos
                WHERE curp NOT LIKE 'DEMO%'
                  AND codigo_estado = 'FIN'
                  AND calificacion_obtenida IS NOT NULL
                GROUP BY codigo_eje
            ) ex ON ex.codigo_eje = ej.codigo_eje;

            CREATE OR REPLACE VIEW vw_analitica_institucional_resumen AS
            SELECT
                (SELECT COUNT(*) FROM alumnos WHERE curp NOT LIKE 'DEMO%') AS total_alumnos_reales,
                (SELECT COUNT(*) FROM inscripciones WHERE curp_alumno NOT LIKE 'DEMO%') AS total_inscripciones_reales,
                (SELECT COUNT(*) FROM docentes WHERE curp NOT LIKE 'DEMO%') AS total_docentes_reales,
                (SELECT COUNT(*) FROM planteles_medio_superior WHERE participa_evento = 1 AND deleted_at IS NULL) AS total_planteles_participantes,
                (SELECT COUNT(*) FROM examenes_hechos WHERE curp NOT LIKE 'DEMO%') AS total_examenes_reales,
                (SELECT COUNT(*) FROM examenes_hechos WHERE curp NOT LIKE 'DEMO%' AND codigo_estado = 'FIN') AS examenes_finalizados,
                (SELECT COALESCE(ROUND(AVG(calificacion_obtenida), 2), 0) FROM examenes_hechos WHERE curp NOT LIKE 'DEMO%' AND codigo_estado = 'FIN' AND calificacion_obtenida IS NOT NULL) AS promedio_general_examenes,
                (SELECT COUNT(*) FROM reactivos WHERE codigo_estado = 'APRO') AS total_reactivos_aprobados,
                (SELECT COUNT(*) FROM metricas_reactivos WHERE es_critico = 1 OR tasa_error >= 75) AS reactivos_criticos,
                (SELECT COUNT(*) FROM evaluaciones_aspirantes WHERE curp_alumno NOT LIKE 'DEMO%' AND codigo_estado IN ('COMPLETADA', 'FIN')) AS total_evaluaciones_psi,
                (SELECT COUNT(*) FROM alumno_progreso_ronda WHERE curp_alumno NOT LIKE 'DEMO%' AND completado = 1) AS total_rondas_mision_instinto;
        SQL);

        // 4. Optimizar sp_obtener_evaluaciones_iq_vocacional (sin OR join que multiplica filas) y sp_seguridad_buscar_principal_identificador (sargable)
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_obtener_evaluaciones_iq_vocacional');
        DB::unprepared('
            CREATE PROCEDURE sp_obtener_evaluaciones_iq_vocacional(
                IN p_curp_usuario VARCHAR(18),
                IN p_codigo_rol VARCHAR(30),
                IN p_clave_plantel VARCHAR(30),
                IN p_tipo_test VARCHAR(30)
            )
            BEGIN
                IF p_codigo_rol IN ("DIR_EMS", "DIR_PLANT", "COORD_EMS") THEN
                    SELECT
                        ea.folio_evaluacion_psi,
                        ea.curp_alumno,
                        p.nombre,
                        p.primer_apellido,
                        p.segundo_apellido,
                        CONCAT_WS(" ", p.nombre, p.primer_apellido, p.segundo_apellido) AS nombre_completo,
                        p.correo_electronico,
                        ea.codigo_tipo,
                        ea.puntaje_obtenido,
                        ea.percentil_estimado,
                        ea.perfil_resultante,
                        ea.codigo_area_primaria,
                        ea.codigo_area_secundaria,
                        ea.fecha_inicio,
                        ea.fecha_finalizacion,
                        ea.codigo_estado,
                        COALESCE(i.clave_plantel, hap.clave_plantel) AS clave_plantel,
                        COALESCE(pl.nombre, "Plantel Asignado") AS nombre_plantel
                    FROM evaluaciones_aspirantes ea
                    INNER JOIN personas p ON ea.curp_alumno = p.curp
                    LEFT JOIN inscripciones i ON i.folio_inscripcion = ea.folio_inscripcion
                    LEFT JOIN historial_alumnos_plantel hap ON hap.curp = ea.curp_alumno AND hap.fecha_fin IS NULL
                    LEFT JOIN planteles_medio_superior pl ON COALESCE(i.clave_plantel, hap.clave_plantel) = pl.clave_plantel
                    WHERE COALESCE(i.clave_plantel, hap.clave_plantel) = p_clave_plantel
                      AND (p_tipo_test IS NULL OR p_tipo_test = "" OR ea.codigo_tipo LIKE CONCAT("%", p_tipo_test, "%"))
                    ORDER BY ea.fecha_finalizacion DESC;
                ELSEIF p_codigo_rol = "ALUM" THEN
                    SELECT
                        ea.folio_evaluacion_psi,
                        ea.curp_alumno,
                        p.nombre,
                        p.primer_apellido,
                        p.segundo_apellido,
                        CONCAT_WS(" ", p.nombre, p.primer_apellido, p.segundo_apellido) AS nombre_completo,
                        p.correo_electronico,
                        ea.codigo_tipo,
                        ea.puntaje_obtenido,
                        ea.percentil_estimado,
                        ea.perfil_resultante,
                        ea.codigo_area_primaria,
                        ea.codigo_area_secundaria,
                        ea.fecha_inicio,
                        ea.fecha_finalizacion,
                        ea.codigo_estado,
                        COALESCE(i.clave_plantel, hap.clave_plantel) AS clave_plantel,
                        COALESCE(pl.nombre, "Mi Plantel") AS nombre_plantel
                    FROM evaluaciones_aspirantes ea
                    INNER JOIN personas p ON ea.curp_alumno = p.curp
                    LEFT JOIN inscripciones i ON i.folio_inscripcion = ea.folio_inscripcion
                    LEFT JOIN historial_alumnos_plantel hap ON hap.curp = ea.curp_alumno AND hap.fecha_fin IS NULL
                    LEFT JOIN planteles_medio_superior pl ON COALESCE(i.clave_plantel, hap.clave_plantel) = pl.clave_plantel
                    WHERE ea.curp_alumno = p_curp_usuario
                      AND (p_tipo_test IS NULL OR p_tipo_test = "" OR ea.codigo_tipo LIKE CONCAT("%", p_tipo_test, "%"))
                    ORDER BY ea.fecha_finalizacion DESC;
                ELSE
                    SELECT
                        ea.folio_evaluacion_psi,
                        ea.curp_alumno,
                        p.nombre,
                        p.primer_apellido,
                        p.segundo_apellido,
                        CONCAT_WS(" ", p.nombre, p.primer_apellido, p.segundo_apellido) AS nombre_completo,
                        p.correo_electronico,
                        ea.codigo_tipo,
                        ea.puntaje_obtenido,
                        ea.percentil_estimado,
                        ea.perfil_resultante,
                        ea.codigo_area_primaria,
                        ea.codigo_area_secundaria,
                        ea.fecha_inicio,
                        ea.fecha_finalizacion,
                        ea.codigo_estado,
                        COALESCE(i.clave_plantel, hap.clave_plantel) AS clave_plantel,
                        COALESCE(pl.nombre, "Plantel EMS") AS nombre_plantel
                    FROM evaluaciones_aspirantes ea
                    INNER JOIN personas p ON ea.curp_alumno = p.curp
                    LEFT JOIN inscripciones i ON i.folio_inscripcion = ea.folio_inscripcion
                    LEFT JOIN historial_alumnos_plantel hap ON hap.curp = ea.curp_alumno AND hap.fecha_fin IS NULL
                    LEFT JOIN planteles_medio_superior pl ON COALESCE(i.clave_plantel, hap.clave_plantel) = pl.clave_plantel
                    WHERE (p_clave_plantel IS NULL OR p_clave_plantel = "" OR COALESCE(i.clave_plantel, hap.clave_plantel) = p_clave_plantel)
                      AND (p_tipo_test IS NULL OR p_tipo_test = "" OR ea.codigo_tipo LIKE CONCAT("%", p_tipo_test, "%"))
                    ORDER BY ea.fecha_finalizacion DESC;
                END IF;
            END
        ');

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_seguridad_buscar_principal_identificador');
        DB::unprepared('
            CREATE PROCEDURE sp_seguridad_buscar_principal_identificador(
                IN p_identificador VARCHAR(150)
            )
            BEGIN
                DECLARE v_id VARCHAR(150);
                SET v_id = TRIM(COALESCE(p_identificador, ""));
                SELECT *
                FROM vw_usuarios_seguridad_principal
                WHERE correo_acceso = v_id
                   OR curp = UPPER(v_id)
                LIMIT 1;
            END
        ');
    }

    public function down(): void
    {
        DB::unprepared('DROP VIEW IF EXISTS vw_mision_instinto_telemetria_resumen');
        DB::unprepared('DROP VIEW IF EXISTS vw_mision_instinto_sesiones');
        DB::unprepared('DROP VIEW IF EXISTS vw_mision_instinto_progreso_rondas');
    }
};

