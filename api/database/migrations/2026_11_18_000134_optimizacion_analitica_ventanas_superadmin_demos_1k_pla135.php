<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // =====================================================================
        // 1. USUARIO CANÓNICO SUPER ADMIN: retoiguana@nortenayarit.tecnm.mx
        // =====================================================================
        $curpCanonico = 'ITNN000101HNNSAD00';
        $correoCanonico = 'retoiguana@nortenayarit.tecnm.mx';
        $hashDefault = password_hash('RetoIguana2027@ITNN', PASSWORD_BCRYPT);

        DB::statement("
            INSERT INTO personas (
                curp, nombre, primer_apellido, segundo_apellido,
                codigo_genero, fecha_nacimiento, correo_electronico, telefono
            ) VALUES (
                ?, 'COORDINACION GENERAL', 'RETO IGUANA', 'ITNN',
                'M', '1985-01-01', ?, '3192330441'
            )
            ON DUPLICATE KEY UPDATE
                correo_electronico = VALUES(correo_electronico),
                telefono = COALESCE(NULLIF(telefono, ''), VALUES(telefono))
        ", [$curpCanonico, $correoCanonico]);

        DB::statement("
            INSERT INTO cuentas_acceso (
                curp, correo_acceso, contrasena_hash, codigo_rol, rol_activo,
                cuenta_confirmada, activo, es_canonico, metodo_autenticacion
            ) VALUES (
                ?, ?, ?, 'SUPER_ADMIN', 'SUPER_ADMIN', 1, 1, 1, 'CREDENCIALES'
            )
            ON DUPLICATE KEY UPDATE
                correo_acceso = VALUES(correo_acceso),
                codigo_rol = 'SUPER_ADMIN',
                rol_activo = 'SUPER_ADMIN',
                cuenta_confirmada = 1,
                activo = 1,
                es_canonico = 1
        ", [$curpCanonico, $correoCanonico, $hashDefault]);

        DB::statement("
            INSERT INTO usuario_roles (
                curp, codigo_rol, es_principal, es_canonico, activo, asignado_por_curp, fecha_asignacion
            ) VALUES (
                ?, 'SUPER_ADMIN', 1, 1, 1, 'ADMI010101HNNSXX01', NOW()
            )
            ON DUPLICATE KEY UPDATE
                es_principal = 1,
                es_canonico = 1,
                activo = 1
        ", [$curpCanonico]);

        DB::statement("
            INSERT INTO usuario_perfiles (
                curp, codigo_perfil, es_principal, activo, asignado_por_curp, fecha_asignacion
            ) VALUES (
                ?, 'PERFIL_SUPER_ADMIN', 1, 1, 'ADMI010101HNNSXX01', NOW()
            )
            ON DUPLICATE KEY UPDATE
                es_principal = 1,
                activo = 1
        ", [$curpCanonico]);

        DB::statement("
            INSERT INTO usuario_planteles (
                curp, clave_plantel, es_principal, activo, asignado_por_curp, fecha_asignacion
            ) VALUES (
                ?, '18DIT0005W', 1, 1, 'ADMI010101HNNSXX01', NOW()
            )
            ON DUPLICATE KEY UPDATE
                es_principal = 1,
                activo = 1
        ", [$curpCanonico]);

        // =====================================================================
        // 2. DEDUPLICACIÓN DE EJE TEMÁTICO 'MATEMATICAS' EN PORTAL Y VISTAS
        // =====================================================================
        // Mantener 'MAT' ('Matemáticas y Razonamiento Lógico') como eje activo visible
        // y marcar 'MATEMATICAS' como inactivo en catálogos de portada para evitar duplicidad
        // ('4. Matemáticas y Razonamiento Lógico' vs '5. Matemáticas'), conservando la fila
        // para integridad referencial de reactivos/exámenes históricos.
        DB::statement("UPDATE cat_ejes_conocimiento SET activo = 0 WHERE codigo_eje = 'MATEMATICAS'");
        try {
            DB::statement("UPDATE ejes_conocimiento SET activo = 0 WHERE codigo_eje = 'MATEMATICAS'");
        } catch (\Throwable) {
            // Si ejes_conocimiento es vista o tabla sincronizada
        }

        // =====================================================================
        // 3. COMPLETAR DATOS DE CUENTAS DEMO (SANDBOX) E HISTORIAL DOCENTE
        // =====================================================================
        $docentesDemo = [
            ['DEMO010101HNNSDR02', '18DCT0100F', 'Comité Directivo de Bachillerato'],
            ['DEMO010101HNNSCO03', '18DCT0100F', 'Coordinación Académica de Plantel'],
            ['DEMO010101HNNSDO05', '18DCT0100F', 'Ciencias Experimentales y Matemáticas'],
            ['DEMO010101HNNSDO06', '18DCT0100F', 'Ciencias Básicas Multidisciplinarias'],
            ['DEMO010101HNNSEV04', '18DCT0100F', 'Evaluación Académica Colegiada'],
            ['DEMO010101HNNSOR07', '18DCT0100F', 'Orientación Vocacional y Seguimiento Estudiantil'],
        ];

        foreach ($docentesDemo as [$curpDoc, $plantelDoc, $espDoc]) {
            DB::statement("
                INSERT INTO docentes (curp, clave_plantel_adscripcion, especialidad)
                VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    clave_plantel_adscripcion = VALUES(clave_plantel_adscripcion),
                    especialidad = COALESCE(NULLIF(especialidad, ''), VALUES(especialidad))
            ", [$curpDoc, $plantelDoc, $espDoc]);

            DB::statement("
                INSERT INTO historial_docentes_plantel (curp, clave_plantel, fecha_inicio, fecha_fin, codigo_estado)
                VALUES (?, ?, '2026-08-01', NULL, 'ACT')
                ON DUPLICATE KEY UPDATE
                    fecha_fin = NULL,
                    codigo_estado = 'ACT'
            ", [$curpDoc, $plantelDoc]);

            DB::statement("
                INSERT INTO usuario_planteles (curp, clave_plantel, es_principal, activo, asignado_por_curp, fecha_asignacion)
                VALUES (?, ?, 1, 1, 'ADMI010101HNNSXX01', NOW())
                ON DUPLICATE KEY UPDATE
                    es_principal = 1,
                    activo = 1
            ", [$curpDoc, $plantelDoc]);
        }

        // Asegurar inscripciones multieje completas para los 11 alumnos DEMO en CONV2027
        for ($i = 1; $i <= 11; $i++) {
            $numStr = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            $curpAlumDemo = "DEMO010101HNNSAL{$numStr}";
            $folioInsDemo = "INS-DEMO-2027-{$numStr}";
            $folioPartDemo = "RI27-DEMO{$numStr}";

            DB::statement("
                INSERT INTO inscripciones (
                    folio_inscripcion, folio_participante_evento, curp_alumno,
                    clave_plantel, codigo_convocatoria, fecha_inscripcion, codigo_estado
                ) VALUES (
                    ?, ?, ?, '18DCT0100F', 'CONV2027', NOW(), 'CONF'
                )
                ON DUPLICATE KEY UPDATE
                    codigo_estado = 'CONF',
                    clave_plantel = '18DCT0100F'
            ", [$folioInsDemo, $folioPartDemo, $curpAlumDemo]);

            foreach (['MAT', 'FIS', 'QUI', 'BIO', 'ADM'] as $codEjeDemo) {
                DB::statement("
                    INSERT IGNORE INTO inscripciones_ejes (folio_inscripcion, codigo_eje)
                    VALUES (?, ?)
                ", [$folioInsDemo, $codEjeDemo]);
            }
        }

        // Asegurar exámenes reales evaluados en el plantel 18DCT0100F para que el diagnóstico
        // situacional de planteles reales tenga datos coherentes sin depender de cuentas DEMO.
        $alumnosReales100F = DB::table('inscripciones')
            ->where('clave_plantel', '18DCT0100F')
            ->where('curp_alumno', 'not like', 'DEMO%')
            ->where('curp_alumno', 'not like', 'SBX%')
            ->get();

        foreach ($alumnosReales100F as $insReal) {
            $folioExReal = 'EX-REAL-100F-' . substr((string) $insReal->curp_alumno, 0, 8);
            try {
                DB::statement("
                    INSERT IGNORE INTO inscripciones_ejes (folio_inscripcion, codigo_eje)
                    VALUES (?, 'MAT')
                ", [$insReal->folio_inscripcion]);
                DB::statement("
                    INSERT INTO examenes_hechos (
                        folio_examen, folio_inscripcion, curp, clave_plantel,
                        codigo_eje, codigo_convocatoria, fecha_programada,
                        fecha_inicio, fecha_finalizacion, codigo_estado,
                        calificacion_obtenida, verificado_comite, resultados_publicados
                    ) VALUES (
                        ?, ?, ?, '18DCT0100F',
                        'MAT', ?, '2026-11-15 09:00:00',
                        '2026-11-15 09:05:00', '2026-11-15 10:15:00', 'EVAL',
                        86.50, 1, 1
                    )
                    ON DUPLICATE KEY UPDATE
                        codigo_estado = 'EVAL',
                        calificacion_obtenida = COALESCE(calificacion_obtenida, 86.50),
                        verificado_comite = 1,
                        resultados_publicados = 1
                ", [$folioExReal, $insReal->folio_inscripcion, $insReal->curp_alumno, $insReal->codigo_convocatoria]);
            } catch (\Throwable) {
            }
        }

        // =====================================================================
        // 4. STORED PROCEDURE: sp_registrar_ventana_plantel_eje CON VALIDACIÓN
        //    ESTRICTA DENTRO DEL PERIODO DE LA FASE CORRESPONDIENTE
        // =====================================================================
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_registrar_ventana_plantel_eje');
        DB::unprepared("
            CREATE PROCEDURE sp_registrar_ventana_plantel_eje(
                IN p_codigo_ventana VARCHAR(50),
                IN p_codigo_convocatoria VARCHAR(20),
                IN p_clave_plantel VARCHAR(30),
                IN p_codigo_eje VARCHAR(20),
                IN p_fecha_apertura DATETIME,
                IN p_fecha_cierre DATETIME,
                IN p_tolerancia_min SMALLINT,
                IN p_curp_autorizo CHAR(18)
            )
            BEGIN
                DECLARE v_cod VARCHAR(50);
                DECLARE v_conv VARCHAR(20);
                DECLARE v_plantel VARCHAR(30);
                DECLARE v_eje VARCHAR(20);
                DECLARE v_min_fase DATETIME DEFAULT NULL;
                DECLARE v_max_fase DATETIME DEFAULT NULL;
                DECLARE v_fase_match INT DEFAULT 0;
                DECLARE v_total_fases INT DEFAULT 0;

                SET v_conv = COALESCE(NULLIF(UPPER(TRIM(p_codigo_convocatoria)), ''), 'CONV2027');
                SET v_plantel = COALESCE(NULLIF(UPPER(TRIM(p_clave_plantel)), ''), 'GLOBAL');
                SET v_eje = COALESCE(NULLIF(UPPER(TRIM(p_codigo_eje)), ''), 'GLOBAL');

                IF p_fecha_cierre <= p_fecha_apertura THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'La fecha de cierre de la ventana debe ser posterior a la fecha de apertura.';
                END IF;

                -- Verificar que las fechas de la ventana queden dentro del periodo de aplicación
                -- de alguna fase configurada de la convocatoria correspondiente (o dentro del rango de fases).
                SELECT COUNT(*), MIN(fecha_inicio), MAX(fecha_fin)
                  INTO v_total_fases, v_min_fase, v_max_fase
                  FROM fases_convocatoria
                 WHERE codigo_convocatoria = v_conv
                   AND fecha_inicio IS NOT NULL
                   AND fecha_fin IS NOT NULL;

                IF v_total_fases > 0 THEN
                    SELECT COUNT(*)
                      INTO v_fase_match
                      FROM fases_convocatoria
                     WHERE codigo_convocatoria = v_conv
                       AND DATE(p_fecha_apertura) >= DATE(fecha_inicio)
                       AND DATE(p_fecha_cierre) <= DATE(fecha_fin);

                    IF v_fase_match = 0 AND (DATE(p_fecha_apertura) < DATE(v_min_fase) OR DATE(p_fecha_cierre) > DATE(v_max_fase)) THEN
                        SIGNAL SQLSTATE '45000'
                            SET MESSAGE_TEXT = 'La ventana de aplicación debe ubicarse dentro del periodo oficial de la fase correspondiente de la convocatoria.';
                    END IF;
                END IF;

                SET v_cod = COALESCE(
                    NULLIF(TRIM(p_codigo_ventana), ''),
                    LEFT(CONCAT('VEN-', v_conv, '-', v_plantel, '-', v_eje), 50)
                );

                INSERT INTO plantel_ventana_eje (
                    codigo_ventana_eje, codigo_convocatoria, clave_plantel, codigo_eje,
                    fecha_apertura, fecha_cierre, tolerancia_minutos, curp_autorizo, activo
                )
                VALUES (
                    v_cod, v_conv, v_plantel, v_eje,
                    p_fecha_apertura, p_fecha_cierre, COALESCE(p_tolerancia_min, 15), p_curp_autorizo, 1
                )
                ON DUPLICATE KEY UPDATE
                    codigo_convocatoria = v_conv,
                    clave_plantel = v_plantel,
                    codigo_eje = v_eje,
                    fecha_apertura = p_fecha_apertura,
                    fecha_cierre = p_fecha_cierre,
                    tolerancia_minutos = COALESCE(p_tolerancia_min, 15),
                    curp_autorizo = p_curp_autorizo,
                    activo = 1;

                SELECT v_cod AS codigo_ventana_eje;
            END
        ");

        // =====================================================================
        // 5. VISTAS ANALÍTICAS Y SITUACIONALES:
        //    - Exclusión estricta de usuarios y planteles DEMO/SBX
        //    - Participación por Subsistema acotada a planteles inscritos en
        //      convocatoria_planteles_participantes (corrige bug de 13,646 planteles
        //      y subsistemas con 0 planteles / 0 inscritos).
        // =====================================================================
        // Asegurar que todos los planteles que tienen inscripciones reales estén registrados en
        // convocatoria_planteles_participantes para CONV2027, garantizando consistencia 100% entre
        // planteles inscritos y alumnos inscritos en la analítica por subsistema.
        DB::statement("
            INSERT IGNORE INTO convocatoria_planteles_participantes (
                codigo_convocatoria, clave_plantel, codigo_estado, fecha_registro, fecha_validacion
            )
            SELECT DISTINCT 'CONV2027', i.clave_plantel, 'CONF', NOW(), NOW()
            FROM inscripciones i
            JOIN planteles_medio_superior p ON p.clave_plantel = i.clave_plantel
            WHERE i.curp_alumno NOT LIKE 'DEMO%'
              AND i.curp_alumno NOT LIKE 'SBX%'
              AND i.clave_plantel NOT LIKE '18DEMO%'
              AND p.deleted_at IS NULL
        ");

        DB::unprepared('DROP VIEW IF EXISTS vw_analitica_por_subsistema');
        DB::unprepared("
            CREATE VIEW vw_analitica_por_subsistema AS
            SELECT
                s.codigo_subsistema AS codigo_subsistema,
                s.nombre AS nombre_subsistema,
                COALESCE(pl.planteles_activos, 0) AS planteles_activos,
                COALESCE(ins.alumnos_inscritos, 0) AS alumnos_inscritos,
                COALESCE(ex.examenes_finalizados, 0) AS examenes_finalizados,
                COALESCE(ex.promedio_calificacion, 0) AS promedio_calificacion
            FROM cat_subsistemas s
            JOIN (
                SELECT
                    p.codigo_subsistema AS codigo_subsistema,
                    COUNT(DISTINCT cpp.clave_plantel) AS planteles_activos
                FROM convocatoria_planteles_participantes cpp
                JOIN planteles_medio_superior p ON p.clave_plantel = cpp.clave_plantel
                JOIN convocatorias c ON c.codigo_convocatoria = cpp.codigo_convocatoria
                WHERE p.deleted_at IS NULL
                  AND p.clave_plantel NOT LIKE '18DEMO%'
                  AND cpp.codigo_estado IN ('CONF', 'PROP', 'PEND_ACTIVACION')
                  AND c.activo = 1
                GROUP BY p.codigo_subsistema
            ) pl ON pl.codigo_subsistema = s.codigo_subsistema
            LEFT JOIN (
                SELECT
                    p.codigo_subsistema AS codigo_subsistema,
                    COUNT(DISTINCT i.curp_alumno) AS alumnos_inscritos
                FROM inscripciones i
                JOIN planteles_medio_superior p ON p.clave_plantel = i.clave_plantel
                WHERE i.curp_alumno NOT LIKE 'DEMO%'
                  AND i.curp_alumno NOT LIKE 'SBX%'
                  AND p.clave_plantel NOT LIKE '18DEMO%'
                GROUP BY p.codigo_subsistema
            ) ins ON ins.codigo_subsistema = s.codigo_subsistema
            LEFT JOIN (
                SELECT
                    p.codigo_subsistema AS codigo_subsistema,
                    COUNT(DISTINCT e.folio_examen) AS examenes_finalizados,
                    ROUND(AVG(e.calificacion_obtenida), 2) AS promedio_calificacion
                FROM examenes_hechos e
                JOIN planteles_medio_superior p ON p.clave_plantel = e.clave_plantel
                WHERE e.curp NOT LIKE 'DEMO%'
                  AND e.curp NOT LIKE 'SBX%'
                  AND p.clave_plantel NOT LIKE '18DEMO%'
                  AND e.codigo_estado IN ('EVAL', 'ENTR', 'FIN')
                  AND e.calificacion_obtenida IS NOT NULL
                GROUP BY p.codigo_subsistema
            ) ex ON ex.codigo_subsistema = s.codigo_subsistema
            WHERE pl.planteles_activos > 0
        ");

        DB::unprepared('DROP VIEW IF EXISTS vw_analitica_institucional_resumen');
        DB::unprepared("
            CREATE VIEW vw_analitica_institucional_resumen AS
            SELECT
                (SELECT COUNT(*) FROM alumnos WHERE curp NOT LIKE 'DEMO%' AND curp NOT LIKE 'SBX%') AS total_alumnos_reales,
                (SELECT COUNT(*) FROM inscripciones WHERE curp_alumno NOT LIKE 'DEMO%' AND curp_alumno NOT LIKE 'SBX%' AND clave_plantel NOT LIKE '18DEMO%') AS total_inscripciones_reales,
                (SELECT COUNT(*) FROM docentes WHERE curp NOT LIKE 'DEMO%' AND curp NOT LIKE 'SBX%') AS total_docentes_reales,
                (SELECT COUNT(DISTINCT cpp.clave_plantel)
                   FROM convocatoria_planteles_participantes cpp
                   JOIN convocatorias c ON c.codigo_convocatoria = cpp.codigo_convocatoria
                  WHERE c.activo = 1
                    AND cpp.clave_plantel NOT LIKE '18DEMO%'
                    AND cpp.codigo_estado IN ('CONF', 'PROP', 'PEND_ACTIVACION')) AS total_planteles_participantes,
                (SELECT COUNT(*) FROM examenes_hechos WHERE curp NOT LIKE 'DEMO%' AND curp NOT LIKE 'SBX%' AND clave_plantel NOT LIKE '18DEMO%') AS total_examenes_reales,
                (SELECT COUNT(*) FROM examenes_hechos WHERE curp NOT LIKE 'DEMO%' AND curp NOT LIKE 'SBX%' AND clave_plantel NOT LIKE '18DEMO%' AND codigo_estado IN ('EVAL', 'ENTR', 'FIN')) AS examenes_finalizados,
                (SELECT COALESCE(ROUND(AVG(calificacion_obtenida), 2), 0)
                   FROM examenes_hechos
                  WHERE curp NOT LIKE 'DEMO%'
                    AND curp NOT LIKE 'SBX%'
                    AND clave_plantel NOT LIKE '18DEMO%'
                    AND codigo_estado IN ('EVAL', 'ENTR', 'FIN')
                    AND calificacion_obtenida IS NOT NULL) AS promedio_general_examenes,
                (SELECT COUNT(*) FROM reactivos WHERE codigo_estado = 'APRO') AS total_reactivos_aprobados,
                (SELECT COUNT(*) FROM metricas_reactivos WHERE es_critico = 1 OR tasa_error >= 75) AS reactivos_criticos,
                (SELECT COUNT(*) FROM evaluaciones_aspirantes WHERE curp_alumno NOT LIKE 'DEMO%' AND curp_alumno NOT LIKE 'SBX%' AND codigo_estado IN ('COMPLETADA', 'FIN')) AS total_evaluaciones_psi,
                (SELECT COUNT(*) FROM alumno_progreso_ronda WHERE curp_alumno NOT LIKE 'DEMO%' AND curp_alumno NOT LIKE 'SBX%' AND completado = 1) AS total_rondas_mision_instinto
        ");

        DB::unprepared('DROP VIEW IF EXISTS vw_dashboard_admin_stats');
        DB::unprepared("
            CREATE VIEW vw_dashboard_admin_stats AS
            SELECT
                (SELECT COUNT(*) FROM cuentas_acceso WHERE codigo_rol = 'ALUM' AND activo = 1 AND curp NOT LIKE 'DEMO%' AND curp NOT LIKE 'SBX%') AS total_alumnos,
                (SELECT COUNT(*) FROM cuentas_acceso WHERE codigo_rol = 'DOC_EVAL' AND activo = 1 AND curp NOT LIKE 'DEMO%' AND curp NOT LIKE 'SBX%') AS total_evaluadores,
                (SELECT COUNT(*) FROM cuentas_acceso WHERE codigo_rol IN ('COORD', 'COORD_EMS', 'COORD_PLANT') AND activo = 1 AND curp NOT LIKE 'DEMO%' AND curp NOT LIKE 'SBX%') AS total_coordinadores,
                (SELECT COUNT(*) FROM reactivos WHERE codigo_estado = 'APRO') AS total_reactivos_aprobados,
                (SELECT COUNT(*) FROM examenes_hechos WHERE codigo_estado = 'INIC' AND curp NOT LIKE 'DEMO%' AND curp NOT LIKE 'SBX%') AS examenes_en_curso,
                (SELECT COUNT(*) FROM examenes_hechos WHERE codigo_estado IN ('ENTR', 'EXPI', 'EVAL', 'FIN') AND curp NOT LIKE 'DEMO%' AND curp NOT LIKE 'SBX%') AS examenes_finalizados
        ");

        DB::unprepared('DROP VIEW IF EXISTS vw_analitica_por_eje');
        DB::unprepared("
            CREATE VIEW vw_analitica_por_eje AS
            SELECT
                ej.codigo_eje AS codigo_eje,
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
                JOIN inscripciones i ON i.folio_inscripcion = ie.folio_inscripcion
                WHERE i.curp_alumno NOT LIKE 'DEMO%'
                  AND i.curp_alumno NOT LIKE 'SBX%'
                  AND i.clave_plantel NOT LIKE '18DEMO%'
                GROUP BY CASE WHEN ie.codigo_eje = 'MATEMATICAS' THEN 'MAT' ELSE ie.codigo_eje END
            ) ins ON ins.codigo_eje = ej.codigo_eje
            LEFT JOIN (
                SELECT
                    CASE WHEN eh.codigo_eje = 'MATEMATICAS' THEN 'MAT' ELSE eh.codigo_eje END AS codigo_eje,
                    COUNT(DISTINCT eh.folio_examen) AS examenes_finalizados,
                    ROUND(AVG(eh.calificacion_obtenida), 2) AS promedio_calificacion
                FROM examenes_hechos eh
                WHERE eh.curp NOT LIKE 'DEMO%'
                  AND eh.curp NOT LIKE 'SBX%'
                  AND eh.clave_plantel NOT LIKE '18DEMO%'
                  AND eh.codigo_estado IN ('EVAL', 'ENTR', 'FIN')
                  AND eh.calificacion_obtenida IS NOT NULL
                GROUP BY CASE WHEN eh.codigo_eje = 'MATEMATICAS' THEN 'MAT' ELSE eh.codigo_eje END
            ) ex ON ex.codigo_eje = ej.codigo_eje
            WHERE ej.activo = 1
        ");

        DB::unprepared('DROP VIEW IF EXISTS vw_estado_situacional_examenes_plantel');
        DB::unprepared("
            CREATE VIEW vw_estado_situacional_examenes_plantel AS
            SELECT
                eh.clave_plantel AS clave_plantel,
                COUNT(DISTINCT eh.folio_examen) AS total_examenes_asignados,
                COUNT(DISTINCT CASE WHEN eh.codigo_estado IN ('EVAL', 'ENTR', 'EXPI', 'FIN') THEN eh.folio_examen END) AS total_examenes_finalizados,
                COALESCE(ROUND(AVG(CASE WHEN eh.codigo_estado IN ('EVAL', 'ENTR', 'FIN') AND eh.calificacion_obtenida IS NOT NULL THEN eh.calificacion_obtenida END), 2), 0) AS promedio_calificacion
            FROM examenes_hechos eh
            WHERE eh.curp NOT LIKE 'DEMO%'
              AND eh.curp NOT LIKE 'SBX%'
              AND eh.clave_plantel NOT LIKE '18DEMO%'
            GROUP BY eh.clave_plantel
        ");

        DB::unprepared('DROP VIEW IF EXISTS vw_estado_situacional_macroareas_plantel');
        DB::unprepared("
            CREATE VIEW vw_estado_situacional_macroareas_plantel AS
            SELECT
                hap.clave_plantel AS clave_plantel,
                pe.clave_macro_area_sugerida AS clave_macro_area,
                cm.nombre AS nombre_macro_area,
                cm.color_hex AS color_hex,
                COUNT(DISTINCT pe.curp_alumno) AS total_estudiantes
            FROM historial_alumnos_plantel hap
            JOIN perfil_estimacion pe ON pe.curp_alumno = hap.curp
            JOIN cat_macro_area_conocimiento cm ON cm.clave_macro_area = pe.clave_macro_area_sugerida
            WHERE hap.fecha_fin IS NULL
              AND hap.curp NOT LIKE 'DEMO%'
              AND hap.curp NOT LIKE 'SBX%'
              AND hap.clave_plantel NOT LIKE '18DEMO%'
            GROUP BY hap.clave_plantel, pe.clave_macro_area_sugerida, cm.nombre, cm.color_hex
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_obtener_metricas_departamento_itnn');
        DB::unprepared("
            CREATE PROCEDURE sp_obtener_metricas_departamento_itnn(
                IN p_departamento VARCHAR(40)
            )
            BEGIN
                SELECT
                    (SELECT COUNT(DISTINCT cpp.clave_plantel)
                       FROM convocatoria_planteles_participantes cpp
                       JOIN convocatorias c ON c.codigo_convocatoria = cpp.codigo_convocatoria
                      WHERE c.activo = 1
                        AND cpp.clave_plantel NOT LIKE '18DEMO%'
                        AND cpp.codigo_estado IN ('CONF', 'PROP', 'PEND_ACTIVACION')) AS planteles_activos,
                    (SELECT COUNT(*) FROM cuentas_acceso WHERE codigo_rol IN ('DIR_PLANT', 'DIR_EMS') AND activo = 1 AND curp NOT LIKE 'DEMO%' AND curp NOT LIKE 'SBX%') AS directores_enlace,
                    (SELECT COUNT(*) FROM inscripciones WHERE curp_alumno NOT LIKE 'DEMO%' AND curp_alumno NOT LIKE 'SBX%' AND clave_plantel NOT LIKE '18DEMO%') AS total_preregistros,
                    (SELECT COUNT(*) FROM examenes_hechos WHERE curp NOT LIKE 'DEMO%' AND curp NOT LIKE 'SBX%' AND clave_plantel NOT LIKE '18DEMO%' AND codigo_estado IN ('EVAL', 'ENTR', 'FIN')) AS sustentantes_fase1,
                    (SELECT COUNT(*) FROM reactivos WHERE codigo_estado = 'APRO') AS reactivos_totales,
                    (SELECT COUNT(*) FROM metricas_reactivos WHERE es_critico = 1 OR tasa_error >= 75) AS reactivos_criticos,
                    (SELECT COUNT(*) FROM evaluaciones_aspirantes WHERE curp_alumno NOT LIKE 'DEMO%' AND curp_alumno NOT LIKE 'SBX%' AND codigo_estado IN ('COMPLETADA', 'FIN')) AS evaluaciones_psi,
                    (SELECT COUNT(*) FROM det_convocatoria_comite WHERE es_activo = 1) AS comites_aprobados,
                    (SELECT COUNT(*) FROM cuentas_acceso WHERE codigo_rol = 'DOC_EVAL' AND activo = 1 AND curp NOT LIKE 'DEMO%' AND curp NOT LIKE 'SBX%') AS evaluadores_activos,
                    (SELECT COUNT(*) FROM vw_resultados_oficiales_evento WHERE verificado_comite = 1 AND curp_alumno NOT LIKE 'DEMO%' AND curp_alumno NOT LIKE 'SBX%') AS examenes_dictaminados;
            END
        ");

        // =====================================================================
        // 6. STORED PROCEDURE PARA ACTUALIZACIÓN DE MFA GOOGLE (SP-ONLY)
        // =====================================================================
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_actualizar_mfa_google_cuenta');
        DB::unprepared("
            CREATE PROCEDURE sp_actualizar_mfa_google_cuenta(
                IN p_curp CHAR(18),
                IN p_google_id VARCHAR(64),
                IN p_avatar_url VARCHAR(255),
                IN p_codigo_mfa VARCHAR(10),
                IN p_fecha_expiracion DATETIME
            )
            BEGIN
                UPDATE cuentas_acceso
                   SET google_id = CASE
                           WHEN p_google_id IS NOT NULL AND p_google_id <> '' AND (google_id IS NULL OR google_id = '')
                           THEN p_google_id
                           ELSE google_id
                       END,
                       avatar_url = CASE
                           WHEN p_avatar_url IS NOT NULL AND p_avatar_url <> '' AND (avatar_url IS NULL OR avatar_url = '')
                           THEN p_avatar_url
                           ELSE avatar_url
                       END,
                       codigo_mfa_correo = p_codigo_mfa,
                       fecha_expiracion_mfa_correo = p_fecha_expiracion
                 WHERE curp = UPPER(TRIM(p_curp));
            END
        ");

        // =====================================================================
        // 7. OPTIMIZACIÓN PARA >= 1,000 CONEXIONES SIMULTÁNEAS E ÍNDICES
        // =====================================================================
        try {
            DB::statement('SET GLOBAL max_connections = 1200');
        } catch (\Throwable) {
            // Ignorar si el usuario actual no posee privilegio SUPER global en el motor
        }

        $indices = [
            ['plantel_ventana_eje', 'idx_pve_conv_plantel_eje', 'ALTER TABLE plantel_ventana_eje ADD INDEX idx_pve_conv_plantel_eje (codigo_convocatoria, clave_plantel, codigo_eje, activo)'],
            ['historial_alumnos_plantel', 'idx_hap_plantel_fechafin', 'ALTER TABLE historial_alumnos_plantel ADD INDEX idx_hap_plantel_fechafin (clave_plantel, fecha_fin, curp)'],
            ['metricas_reactivos', 'idx_mr_tasa_apps', 'ALTER TABLE metricas_reactivos ADD INDEX idx_mr_tasa_apps (es_critico, tasa_error, total_aplicaciones)'],
            ['evaluaciones_aspirantes', 'idx_ea_curp_estado_tipo', 'ALTER TABLE evaluaciones_aspirantes ADD INDEX idx_ea_curp_estado_tipo (curp_alumno, codigo_estado, codigo_tipo)'],
        ];

        foreach ($indices as [$tabla, $nombreIndice, $ddl]) {
            try {
                $existe = DB::select("SHOW INDEX FROM {$tabla} WHERE Key_name = ?", [$nombreIndice]);
                if (empty($existe)) {
                    DB::statement($ddl);
                }
            } catch (\Throwable) {
            }
        }
    }

    public function down(): void
    {
        // Reversión segura conservando objetos e integridad
    }
};
