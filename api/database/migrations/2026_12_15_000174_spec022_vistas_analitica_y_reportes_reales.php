<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * SPEC-022: Aislamiento estricto `es_sandbox = 0` en vistas analíticas institucionales
 * y creación de vistas CQRS de verificación de información requisitada y reportes ejecutivos:
 *   - vw_analitica_institucional_resumen (endurecida con es_sandbox = 0)
 *   - vw_analitica_por_eje (endurecida con es_sandbox = 0)
 *   - vw_analitica_por_subsistema (endurecida con es_sandbox = 0)
 *   - vw_reporte_integridad_datos_requisitos
 *   - vw_reporte_participacion_plantel
 *   - vw_reporte_avance_evaluaciones_y_contingencias
 *   - vw_reporte_emision_documentos_resumen
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1. Endurecer vw_analitica_institucional_resumen (es_sandbox = 0 estricto)
        DB::unprepared('DROP VIEW IF EXISTS vw_analitica_institucional_resumen');
        DB::unprepared(<<<'SQL'
            CREATE VIEW vw_analitica_institucional_resumen AS
            SELECT
                (SELECT COUNT(0) FROM alumnos a
                 INNER JOIN personas p ON p.curp = a.curp
                 WHERE p.es_sandbox = 0 AND a.curp NOT LIKE 'DEMO%' AND a.curp NOT LIKE 'SBX%') AS total_alumnos_reales,
                (SELECT COUNT(0) FROM inscripciones i
                 WHERE i.es_sandbox = 0 AND i.curp_alumno NOT LIKE 'DEMO%' AND i.curp_alumno NOT LIKE 'SBX%' AND i.clave_plantel NOT LIKE '18DEMO%') AS total_inscripciones_reales,
                (SELECT COUNT(0) FROM docentes d
                 INNER JOIN personas p ON p.curp = d.curp
                 WHERE p.es_sandbox = 0 AND d.curp NOT LIKE 'DEMO%' AND d.curp NOT LIKE 'SBX%') AS total_docentes_reales,
                (SELECT COUNT(DISTINCT cpp.clave_plantel)
                 FROM convocatoria_planteles_participantes cpp
                 INNER JOIN convocatorias c ON c.codigo_convocatoria = cpp.codigo_convocatoria
                 INNER JOIN planteles_medio_superior pms ON pms.clave_plantel = cpp.clave_plantel
                 WHERE c.activo = 1 AND c.es_sandbox = 0 AND pms.es_sandbox = 0
                   AND cpp.clave_plantel NOT LIKE '18DEMO%'
                   AND cpp.codigo_estado IN ('CONF','PROP','PEND_ACTIVACION')) AS total_planteles_participantes,
                (SELECT COUNT(0) FROM examenes_hechos eh
                 WHERE eh.es_sandbox = 0 AND eh.curp NOT LIKE 'DEMO%' AND eh.curp NOT LIKE 'SBX%' AND eh.clave_plantel NOT LIKE '18DEMO%') AS total_examenes_reales,
                (SELECT COUNT(0) FROM examenes_hechos eh
                 WHERE eh.es_sandbox = 0 AND eh.curp NOT LIKE 'DEMO%' AND eh.curp NOT LIKE 'SBX%' AND eh.clave_plantel NOT LIKE '18DEMO%'
                   AND eh.codigo_estado IN ('EVAL','ENTR','FIN')) AS examenes_finalizados,
                (SELECT COALESCE(ROUND(AVG(eh.calificacion_obtenida), 2), 0) FROM examenes_hechos eh
                 WHERE eh.es_sandbox = 0 AND eh.curp NOT LIKE 'DEMO%' AND eh.curp NOT LIKE 'SBX%' AND eh.clave_plantel NOT LIKE '18DEMO%'
                   AND eh.codigo_estado IN ('EVAL','ENTR','FIN') AND eh.calificacion_obtenida IS NOT NULL) AS promedio_general_examenes,
                (SELECT COUNT(0) FROM reactivos WHERE codigo_estado = 'APRO') AS total_reactivos_aprobados,
                (SELECT COUNT(0) FROM metricas_reactivos WHERE es_critico = 1 OR tasa_error >= 75) AS reactivos_criticos,
                (SELECT COUNT(0) FROM evaluaciones_aspirantes ea
                 INNER JOIN personas p ON p.curp = ea.curp_alumno
                 WHERE p.es_sandbox = 0 AND ea.curp_alumno NOT LIKE 'DEMO%' AND ea.curp_alumno NOT LIKE 'SBX%'
                   AND ea.codigo_estado IN ('COMPLETADA','FIN')) AS total_evaluaciones_psi,
                (SELECT COUNT(0) FROM alumno_progreso_ronda apr
                 INNER JOIN personas p ON p.curp = apr.curp_alumno
                 WHERE p.es_sandbox = 0 AND apr.curp_alumno NOT LIKE 'DEMO%' AND apr.curp_alumno NOT LIKE 'SBX%'
                   AND apr.completado = 1) AS total_rondas_mision_instinto
        SQL);

        // 2. Endurecer vw_analitica_por_eje (es_sandbox = 0 y consolidando alias MATEMATICAS -> MAT)
        DB::unprepared('DROP VIEW IF EXISTS vw_analitica_por_eje');
        DB::unprepared(<<<'SQL'
            CREATE VIEW vw_analitica_por_eje AS
            SELECT
                ej.codigo_eje,
                ej.nombre AS nombre_eje,
                COALESCE(ins.total_inscritos, 0) AS total_inscritos,
                COALESCE(ex.examenes_finalizados, 0) AS examenes_finalizados,
                COALESCE(ex.promedio_calificacion, 0) AS promedio_calificacion
            FROM cat_ejes_conocimiento ej
            LEFT JOIN (
                SELECT
                    CASE WHEN ie.codigo_eje = 'MATEMATICAS' THEN 'MAT' ELSE ie.codigo_eje END AS codigo_eje,
                    COUNT(DISTINCT i.folio_inscripcion) AS total_inscritos
                FROM inscripciones_ejes ie
                INNER JOIN inscripciones i ON i.folio_inscripcion = ie.folio_inscripcion
                WHERE i.es_sandbox = 0 AND i.curp_alumno NOT LIKE 'DEMO%' AND i.curp_alumno NOT LIKE 'SBX%' AND i.clave_plantel NOT LIKE '18DEMO%'
                GROUP BY CASE WHEN ie.codigo_eje = 'MATEMATICAS' THEN 'MAT' ELSE ie.codigo_eje END
            ) ins ON ins.codigo_eje = ej.codigo_eje
            LEFT JOIN (
                SELECT
                    CASE WHEN eh.codigo_eje = 'MATEMATICAS' THEN 'MAT' ELSE eh.codigo_eje END AS codigo_eje,
                    COUNT(DISTINCT eh.folio_examen) AS examenes_finalizados,
                    ROUND(AVG(eh.calificacion_obtenida), 2) AS promedio_calificacion
                FROM examenes_hechos eh
                WHERE eh.es_sandbox = 0 AND eh.curp NOT LIKE 'DEMO%' AND eh.curp NOT LIKE 'SBX%' AND eh.clave_plantel NOT LIKE '18DEMO%'
                  AND eh.codigo_estado IN ('EVAL','ENTR','FIN')
                  AND eh.calificacion_obtenida IS NOT NULL
                GROUP BY CASE WHEN eh.codigo_eje = 'MATEMATICAS' THEN 'MAT' ELSE eh.codigo_eje END
            ) ex ON ex.codigo_eje = ej.codigo_eje
            WHERE ej.activo = 1 AND ej.codigo_eje <> 'MATEMATICAS'
        SQL);

        // 3. Endurecer vw_analitica_por_subsistema (es_sandbox = 0)
        DB::unprepared('DROP VIEW IF EXISTS vw_analitica_por_subsistema');
        DB::unprepared(<<<'SQL'
            CREATE VIEW vw_analitica_por_subsistema AS
            SELECT
                s.codigo_subsistema,
                s.nombre AS nombre_subsistema,
                COALESCE(pl.planteles_activos, 0) AS planteles_activos,
                COALESCE(ins.alumnos_inscritos, 0) AS alumnos_inscritos,
                COALESCE(ex.examenes_finalizados, 0) AS examenes_finalizados,
                COALESCE(ex.promedio_calificacion, 0) AS promedio_calificacion
            FROM cat_subsistemas s
            INNER JOIN (
                SELECT p.codigo_subsistema, COUNT(DISTINCT cpp.clave_plantel) AS planteles_activos
                FROM convocatoria_planteles_participantes cpp
                INNER JOIN planteles_medio_superior p ON p.clave_plantel = cpp.clave_plantel
                INNER JOIN convocatorias c ON c.codigo_convocatoria = cpp.codigo_convocatoria
                WHERE p.deleted_at IS NULL AND p.es_sandbox = 0 AND c.es_sandbox = 0
                  AND p.clave_plantel NOT LIKE '18DEMO%'
                  AND cpp.codigo_estado IN ('CONF','PROP','PEND_ACTIVACION')
                  AND c.activo = 1
                GROUP BY p.codigo_subsistema
            ) pl ON pl.codigo_subsistema = s.codigo_subsistema
            LEFT JOIN (
                SELECT p.codigo_subsistema, COUNT(DISTINCT i.curp_alumno) AS alumnos_inscritos
                FROM inscripciones i
                INNER JOIN planteles_medio_superior p ON p.clave_plantel = i.clave_plantel
                WHERE i.es_sandbox = 0 AND p.es_sandbox = 0
                  AND i.curp_alumno NOT LIKE 'DEMO%' AND i.curp_alumno NOT LIKE 'SBX%' AND p.clave_plantel NOT LIKE '18DEMO%'
                GROUP BY p.codigo_subsistema
            ) ins ON ins.codigo_subsistema = s.codigo_subsistema
            LEFT JOIN (
                SELECT p.codigo_subsistema, COUNT(DISTINCT e.folio_examen) AS examenes_finalizados,
                       ROUND(AVG(e.calificacion_obtenida), 2) AS promedio_calificacion
                FROM examenes_hechos e
                INNER JOIN planteles_medio_superior p ON p.clave_plantel = e.clave_plantel
                WHERE e.es_sandbox = 0 AND p.es_sandbox = 0
                  AND e.curp NOT LIKE 'DEMO%' AND e.curp NOT LIKE 'SBX%' AND p.clave_plantel NOT LIKE '18DEMO%'
                  AND e.codigo_estado IN ('EVAL','ENTR','FIN')
                  AND e.calificacion_obtenida IS NOT NULL
                GROUP BY p.codigo_subsistema
            ) ex ON ex.codigo_subsistema = s.codigo_subsistema
            WHERE pl.planteles_activos > 0
        SQL);

        // 4. Vista de verificación de información requisitada (Real vs Sandbox)
        DB::unprepared('DROP VIEW IF EXISTS vw_reporte_integridad_datos_requisitos');
        DB::unprepared(<<<'SQL'
            CREATE VIEW vw_reporte_integridad_datos_requisitos AS
            SELECT 'CONVOCATORIAS_ACTIVAS' AS codigo_requisito, 'Convocatorias oficiales activas' AS etiqueta,
                   (SELECT COUNT(*) FROM convocatorias WHERE activo = 1 AND es_sandbox = 0) AS total_real,
                   (SELECT COUNT(*) FROM convocatorias WHERE activo = 1 AND es_sandbox = 1) AS total_sandbox,
                   1 AS requisito_minimo,
                   IF((SELECT COUNT(*) FROM convocatorias WHERE activo = 1 AND es_sandbox = 0) >= 1, 'COMPLETO', 'REQUIERE_CAPTURA') AS estatus_requisito
            UNION ALL
            SELECT 'PLANTELES_PARTICIPANTES', 'Planteles EMS participantes en convocatoria real',
                   (SELECT COUNT(DISTINCT cpp.clave_plantel) FROM convocatoria_planteles_participantes cpp INNER JOIN convocatorias c ON c.codigo_convocatoria = cpp.codigo_convocatoria INNER JOIN planteles_medio_superior p ON p.clave_plantel = cpp.clave_plantel WHERE c.activo = 1 AND c.es_sandbox = 0 AND p.es_sandbox = 0),
                   (SELECT COUNT(*) FROM planteles_medio_superior WHERE es_sandbox = 1),
                   1,
                   IF((SELECT COUNT(DISTINCT cpp.clave_plantel) FROM convocatoria_planteles_participantes cpp INNER JOIN convocatorias c ON c.codigo_convocatoria = cpp.codigo_convocatoria INNER JOIN planteles_medio_superior p ON p.clave_plantel = cpp.clave_plantel WHERE c.activo = 1 AND c.es_sandbox = 0 AND p.es_sandbox = 0) >= 1, 'COMPLETO', 'REQUIERE_CAPTURA')
            UNION ALL
            SELECT 'INSCRIPCIONES_ALUMNOS', 'Alumnos inscritos en operación real',
                   (SELECT COUNT(*) FROM inscripciones WHERE es_sandbox = 0),
                   (SELECT COUNT(*) FROM inscripciones WHERE es_sandbox = 1),
                   1,
                   IF((SELECT COUNT(*) FROM inscripciones WHERE es_sandbox = 0) >= 1, 'COMPLETO', 'REQUIERE_CAPTURA')
            UNION ALL
            SELECT 'REACTIVOS_APROBADOS', 'Reactivos aprobados en banco de evaluación',
                   (SELECT COUNT(*) FROM reactivos WHERE codigo_estado = 'APRO'),
                   0,
                   10,
                   IF((SELECT COUNT(*) FROM reactivos WHERE codigo_estado = 'APRO') >= 10, 'COMPLETO', 'REQUIERE_CAPTURA')
            UNION ALL
            SELECT 'EXAMENES_APLICADOS', 'Exámenes aplicados / finalizados en operación real',
                   (SELECT COUNT(*) FROM examenes_hechos WHERE es_sandbox = 0),
                   (SELECT COUNT(*) FROM examenes_hechos WHERE es_sandbox = 1),
                   1,
                   IF((SELECT COUNT(*) FROM examenes_hechos WHERE es_sandbox = 0) >= 1, 'COMPLETO', 'REQUIERE_CAPTURA')
            UNION ALL
            SELECT 'MISION_INSTINTO_L1', 'Sesiones vocacionales RIASEC (Línea 1)',
                   (SELECT COUNT(*) FROM mi_l1_sesiones_vocacionales WHERE es_sandbox = 0),
                   (SELECT COUNT(*) FROM mi_l1_sesiones_vocacionales WHERE es_sandbox = 1),
                   1,
                   IF((SELECT COUNT(*) FROM mi_l1_sesiones_vocacionales WHERE es_sandbox = 0) >= 1, 'COMPLETO', 'REQUIERE_CAPTURA')
            UNION ALL
            SELECT 'MISION_INSTINTO_L2', 'Sesiones psicométricas cognitivas (Línea 2)',
                   (SELECT COUNT(*) FROM mi_l2_sesiones_cognitivas WHERE es_sandbox = 0),
                   (SELECT COUNT(*) FROM mi_l2_sesiones_cognitivas WHERE es_sandbox = 1),
                   1,
                   IF((SELECT COUNT(*) FROM mi_l2_sesiones_cognitivas WHERE es_sandbox = 0) >= 1, 'COMPLETO', 'REQUIERE_CAPTURA')
            UNION ALL
            SELECT 'DOCUMENTOS_EXPEDIDOS', 'Documentos oficiales / constancias expedidas (Reales)',
                   (SELECT COUNT(*) FROM documentos_expedidos WHERE es_sandbox = 0),
                   (SELECT COUNT(*) FROM documentos_expedidos WHERE es_sandbox = 1),
                   1,
                   IF((SELECT COUNT(*) FROM documentos_expedidos WHERE es_sandbox = 0) >= 1, 'COMPLETO', 'REQUIERE_CAPTURA')
        SQL);

        // 5. Reporte ejecutivo de participación y avance por plantel EMS (es_sandbox = 0)
        DB::unprepared('DROP VIEW IF EXISTS vw_reporte_participacion_plantel');
        DB::unprepared(<<<'SQL'
            CREATE VIEW vw_reporte_participacion_plantel AS
            SELECT
                p.clave_plantel,
                p.nombre AS nombre_plantel,
                p.codigo_subsistema,
                COALESCE(s.nombre, p.codigo_subsistema) AS nombre_subsistema,
                cpp.codigo_convocatoria,
                cpp.codigo_estado AS codigo_estado_participacion,
                COALESCE(ins.alumnos_inscritos, 0) AS alumnos_inscritos,
                COALESCE(ex.examenes_iniciados, 0) AS examenes_iniciados,
                COALESCE(ex.examenes_finalizados, 0) AS examenes_finalizados,
                CASE
                    WHEN COALESCE(ins.alumnos_inscritos, 0) > 0
                        THEN ROUND((COALESCE(ex.examenes_finalizados, 0) * 100.0) / ins.alumnos_inscritos, 1)
                    ELSE 0
                END AS pct_avance_evaluacion,
                COALESCE(ex.promedio_calificacion, 0) AS promedio_calificacion
            FROM convocatoria_planteles_participantes cpp
            INNER JOIN convocatorias c ON c.codigo_convocatoria = cpp.codigo_convocatoria
            INNER JOIN planteles_medio_superior p ON p.clave_plantel = cpp.clave_plantel
            LEFT JOIN cat_subsistemas s ON s.codigo_subsistema = p.codigo_subsistema
            LEFT JOIN (
                SELECT clave_plantel, codigo_convocatoria, COUNT(DISTINCT curp_alumno) AS alumnos_inscritos
                FROM inscripciones
                WHERE es_sandbox = 0
                GROUP BY clave_plantel, codigo_convocatoria
            ) ins ON ins.clave_plantel = cpp.clave_plantel AND ins.codigo_convocatoria = cpp.codigo_convocatoria
            LEFT JOIN (
                SELECT clave_plantel, codigo_convocatoria,
                       COUNT(DISTINCT folio_examen) AS examenes_iniciados,
                       SUM(CASE WHEN codigo_estado IN ('EVAL','ENTR','FIN') THEN 1 ELSE 0 END) AS examenes_finalizados,
                       ROUND(AVG(CASE WHEN codigo_estado IN ('EVAL','ENTR','FIN') THEN calificacion_obtenida ELSE NULL END), 2) AS promedio_calificacion
                FROM examenes_hechos
                WHERE es_sandbox = 0
                GROUP BY clave_plantel, codigo_convocatoria
            ) ex ON ex.clave_plantel = cpp.clave_plantel AND ex.codigo_convocatoria = cpp.codigo_convocatoria
            WHERE c.activo = 1 AND c.es_sandbox = 0 AND p.es_sandbox = 0 AND p.deleted_at IS NULL
        SQL);

        // 6. Reporte operativo de avance de evaluaciones y contingencias por eje (es_sandbox = 0)
        DB::unprepared('DROP VIEW IF EXISTS vw_reporte_avance_evaluaciones_y_contingencias');
        DB::unprepared(<<<'SQL'
            CREATE VIEW vw_reporte_avance_evaluaciones_y_contingencias AS
            SELECT
                ej.codigo_eje,
                ej.nombre AS nombre_eje,
                COALESCE(ins.inscritos_eje, 0) AS inscritos_eje,
                COALESCE(ex.examenes_iniciados, 0) AS examenes_iniciados,
                COALESCE(ex.examenes_finalizados, 0) AS examenes_finalizados,
                GREATEST(0, COALESCE(ins.inscritos_eje, 0) - COALESCE(ex.examenes_finalizados, 0)) AS examenes_pendientes,
                COALESCE(ex.promedio_eje, 0) AS promedio_eje
            FROM cat_ejes_conocimiento ej
            LEFT JOIN (
                SELECT CASE WHEN ie.codigo_eje = 'MATEMATICAS' THEN 'MAT' ELSE ie.codigo_eje END AS codigo_eje,
                       COUNT(DISTINCT i.folio_inscripcion) AS inscritos_eje
                FROM inscripciones_ejes ie
                INNER JOIN inscripciones i ON i.folio_inscripcion = ie.folio_inscripcion
                WHERE i.es_sandbox = 0
                GROUP BY CASE WHEN ie.codigo_eje = 'MATEMATICAS' THEN 'MAT' ELSE ie.codigo_eje END
            ) ins ON ins.codigo_eje = ej.codigo_eje
            LEFT JOIN (
                SELECT CASE WHEN eh.codigo_eje = 'MATEMATICAS' THEN 'MAT' ELSE eh.codigo_eje END AS codigo_eje,
                       COUNT(DISTINCT eh.folio_examen) AS examenes_iniciados,
                       SUM(CASE WHEN eh.codigo_estado IN ('EVAL','ENTR','FIN') THEN 1 ELSE 0 END) AS examenes_finalizados,
                       ROUND(AVG(CASE WHEN eh.codigo_estado IN ('EVAL','ENTR','FIN') THEN eh.calificacion_obtenida ELSE NULL END), 2) AS promedio_eje
                FROM examenes_hechos eh
                WHERE eh.es_sandbox = 0
                GROUP BY CASE WHEN eh.codigo_eje = 'MATEMATICAS' THEN 'MAT' ELSE eh.codigo_eje END
            ) ex ON ex.codigo_eje = ej.codigo_eje
            WHERE ej.activo = 1 AND ej.codigo_eje <> 'MATEMATICAS'
        SQL);

        // 7. Reporte consolidado de emisión de documentos oficiales / Kárdex (es_sandbox = 0)
        DB::unprepared('DROP VIEW IF EXISTS vw_reporte_emision_documentos_resumen');
        DB::unprepared(<<<'SQL'
            CREATE VIEW vw_reporte_emision_documentos_resumen AS
            SELECT
                de.codigo_tipo_documento,
                de.categoria_documento,
                COALESCE(de.clave_plantel_destinatario, 'SIN_PLANTEL') AS clave_plantel,
                COALESCE(p.nombre, 'Plantel / General ITNN') AS nombre_plantel,
                COUNT(*) AS total_emitidos,
                SUM(CASE WHEN de.codigo_estado = 'EMITIDO' THEN 1 ELSE 0 END) AS total_vigentes,
                MAX(de.fecha_expedicion) AS ultima_expedicion
            FROM documentos_expedidos de
            LEFT JOIN planteles_medio_superior p ON p.clave_plantel = de.clave_plantel_destinatario
            WHERE de.es_sandbox = 0
            GROUP BY de.codigo_tipo_documento, de.categoria_documento, COALESCE(de.clave_plantel_destinatario, 'SIN_PLANTEL'), COALESCE(p.nombre, 'Plantel / General ITNN')
        SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP VIEW IF EXISTS vw_reporte_emision_documentos_resumen');
        DB::unprepared('DROP VIEW IF EXISTS vw_reporte_avance_evaluaciones_y_contingencias');
        DB::unprepared('DROP VIEW IF EXISTS vw_reporte_participacion_plantel');
        DB::unprepared('DROP VIEW IF EXISTS vw_reporte_integridad_datos_requisitos');
    }
};
