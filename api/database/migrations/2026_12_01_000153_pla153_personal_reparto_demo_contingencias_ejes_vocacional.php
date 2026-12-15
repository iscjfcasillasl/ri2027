<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * PLA-153 (Ola 1 — Arquitecto de Datos MariaDB 10.4 / 5FN):
 * 1. Reparto equitativo 1 a 1 de reactivos a evaluadores por eje (cat_estado_revision_reactivo,
 *    reactivo_asignacion_evaluador con clave_reactivo_vigente STORED UNIQUE, vista
 *    vw_reactivo_asignaciones_evaluador, SPs sp_distribuir_reactivos_evaluadores_eje con GET_LOCK
 *    y sp_actualizar_estado_asignacion_reactivo, y usuario_ejes canónicos Demo).
 * 2. Coherencia total del plantel Demo 18DCT0100F, fase FASE0VAL (es_fase_examen = 0) en CONV2027 y
 *    sp_crear_convocatoria, tiempo_invertido_seg en vw_resultados_oficiales_evento, aislamiento de
 *    sp_obtener_alumnos_inscritos_resultados (3 params) y sp_obtener_docentes_evaluadores_plantel (1 param),
 *    25 reactivos APRO (READEM01..25) + 5 REVI (READEM26..30) sin prefijo [DEMO], limpieza [DEMO] en
 *    reactivos_psicometricos, y reconstrucción monoeje de EX-SIM-DEMO-* con respuestas congruentes.
 * 3. Barrera BD monoeje en sp_asignar_reactivo_examen (4 params) con aislamiento Sandbox vs Producción.
 * 4. Contingencias 5FN (cat_tipo_contingencia, reprogramacion_tipo_contingencia,
 *    reprogramacion_eje_afectado, historial_reprogramacion_ventana, extensiones de reprogramacion_ventana
 *    y reprogramacion_evidencia, índices uq_pve_conv_plantel_eje e idx_eh_plantel_eje_estado,
 *    vistas SP-Only con vw_reprogramaciones_ventana singular, SPs de registro/evidencia/3 estados
 *    y trigger AFTER UPDATE atómico trg_reprogramacion_ventana_au_sync_fechas).
 * 5. Vocacional Demo n = 10 >= 10 (AL02..11 con 10 macro-áreas distintas, AL01 limpio 0/3, exactamente
 *    14 evaluaciones_aspirantes en AL02..08), catálogo 5FN de carreras (cat_nivel_formativo_carrera +
 *    cat_carrera_orientacion + vw_catalogo_carreras_orientacion), vistas SP-Only faltantes,
 *    deduplicación ROW_NUMBER() en vw_orientador_arquetipos y actualización de sp_sanear_cuentas_demo,
 *    sp_sembrar_simulacion_demo_base y sp_reiniciar_alumno_sandbox.
 */
return new class extends Migration
{
    public function up(): void
    {
        // =====================================================================
        // 1. REPARTO EQUITATIVO 1 A 1 DE REACTIVOS A EVALUADORES (REQ #1)
        // =====================================================================
        DB::statement("
            CREATE TABLE IF NOT EXISTS cat_estado_revision_reactivo (
                codigo_estado_revision VARCHAR(20) NOT NULL,
                nombre VARCHAR(60) NOT NULL,
                descripcion VARCHAR(255) NULL,
                orden TINYINT UNSIGNED NOT NULL DEFAULT 1,
                activo TINYINT(1) NOT NULL DEFAULT 1,
                PRIMARY KEY (codigo_estado_revision)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        DB::statement("
            INSERT INTO cat_estado_revision_reactivo (codigo_estado_revision, nombre, descripcion, orden, activo) VALUES
                ('ASIGNADO', 'Asignado a Evaluador', 'Reactivo asignado de forma equitativa pendiente de revisión.', 1, 1),
                ('EN_REVISION', 'En Revisión', 'Reactivo en análisis académico por el evaluador asignado.', 2, 1),
                ('APROBADO', 'Aprobado', 'Reactivo dictaminado favorablemente e incorporado al banco oficial.', 3, 1),
                ('RECHAZADO', 'Rechazado con Observaciones', 'Reactivo devuelto al autor con observaciones técnicas.', 4, 1),
                ('REASIGNADO', 'Reasignado', 'Asignación histórica reemplazada por una nueva asignación vigente.', 5, 1)
            ON DUPLICATE KEY UPDATE
                nombre = VALUES(nombre),
                descripcion = VALUES(descripcion),
                orden = VALUES(orden),
                activo = 1
        ");

        DB::statement("
            CREATE TABLE IF NOT EXISTS reactivo_asignacion_evaluador (
                codigo_asignacion VARCHAR(50) NOT NULL,
                clave_reactivo VARCHAR(25) NOT NULL,
                codigo_eje VARCHAR(20) NOT NULL,
                curp_evaluador CHAR(18) NOT NULL,
                codigo_estado_revision VARCHAR(20) NOT NULL DEFAULT 'ASIGNADO',
                vigente TINYINT(1) NOT NULL DEFAULT 1,
                clave_reactivo_vigente VARCHAR(25) AS (IF(vigente = 1, clave_reactivo, NULL)) STORED,
                asignado_por_curp CHAR(18) NULL,
                fecha_asignacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                fecha_resolucion DATETIME NULL,
                observaciones TEXT NULL,
                PRIMARY KEY (codigo_asignacion),
                UNIQUE KEY uq_rae_clave_reactivo_vigente (clave_reactivo_vigente),
                KEY idx_rae_eje_vig_eval (codigo_eje, vigente, curp_evaluador),
                KEY idx_rae_eval_vig_est (curp_evaluador, vigente, codigo_estado_revision),
                KEY idx_rae_reactivo_vig (clave_reactivo, vigente),
                KEY fk_rae_asignado_por (asignado_por_curp),
                KEY fk_rae_estado_rev (codigo_estado_revision),
                CONSTRAINT fk_rae_reactivo FOREIGN KEY (clave_reactivo) REFERENCES reactivos (clave_reactivo) ON UPDATE CASCADE,
                CONSTRAINT fk_rae_eje FOREIGN KEY (codigo_eje) REFERENCES cat_ejes_conocimiento (codigo_eje) ON UPDATE CASCADE,
                CONSTRAINT fk_rae_evaluador FOREIGN KEY (curp_evaluador) REFERENCES personas (curp) ON UPDATE CASCADE,
                CONSTRAINT fk_rae_estado_rev FOREIGN KEY (codigo_estado_revision) REFERENCES cat_estado_revision_reactivo (codigo_estado_revision) ON UPDATE CASCADE,
                CONSTRAINT fk_rae_asignado_por FOREIGN KEY (asignado_por_curp) REFERENCES personas (curp) ON DELETE SET NULL ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        DB::unprepared('DROP VIEW IF EXISTS vw_reactivo_asignaciones_evaluador');
        DB::unprepared("
            CREATE VIEW vw_reactivo_asignaciones_evaluador AS
            SELECT
                rae.codigo_asignacion,
                rae.clave_reactivo,
                rae.codigo_eje,
                ce.nombre AS nombre_eje,
                r.codigo_asignatura,
                a.nombre AS nombre_asignatura,
                r.planteamiento,
                r.codigo_estado AS codigo_estado_reactivo,
                r.curp_autor,
                TRIM(CONCAT_WS(' ', pa.nombre, pa.primer_apellido, pa.segundo_apellido)) AS nombre_autor,
                r.clave_plantel_autor,
                pl_a.nombre AS nombre_plantel_autor,
                r.codigo_subsistema_autor,
                rae.curp_evaluador,
                TRIM(CONCAT_WS(' ', pe.nombre, pe.primer_apellido, pe.segundo_apellido)) AS nombre_evaluador,
                pe.correo_electronico AS correo_evaluador,
                COALESCE(
                    d_ev.clave_plantel_adscripcion,
                    (
                        SELECT up.clave_plantel
                        FROM usuario_planteles up
                        WHERE up.curp = rae.curp_evaluador AND up.activo = 1
                        ORDER BY up.es_principal DESC, up.fecha_asignacion DESC
                        LIMIT 1
                    )
                ) AS clave_plantel_evaluador,
                rae.codigo_estado_revision,
                cer.nombre AS nombre_estado_revision,
                rae.vigente,
                rae.asignado_por_curp,
                TRIM(CONCAT_WS(' ', pas.nombre, pas.primer_apellido, pas.segundo_apellido)) AS nombre_asignado_por,
                rae.fecha_asignacion,
                rae.fecha_resolucion,
                rae.observaciones,
                CASE
                    WHEN rae.clave_reactivo LIKE 'READEM%'
                      OR rae.clave_reactivo LIKE 'REASBX%'
                      OR rae.curp_evaluador LIKE 'DEMO%'
                      OR rae.curp_evaluador LIKE 'SBX%'
                    THEN 1 ELSE 0
                END AS es_sandbox
            FROM reactivo_asignacion_evaluador rae
            INNER JOIN reactivos r ON r.clave_reactivo = rae.clave_reactivo
            INNER JOIN cat_ejes_conocimiento ce ON ce.codigo_eje = rae.codigo_eje
            INNER JOIN cat_estado_revision_reactivo cer ON cer.codigo_estado_revision = rae.codigo_estado_revision
            INNER JOIN personas pe ON pe.curp = rae.curp_evaluador
            LEFT JOIN asignaturas a ON a.codigo_asignatura = r.codigo_asignatura
            LEFT JOIN personas pa ON pa.curp = r.curp_autor
            LEFT JOIN planteles_medio_superior pl_a ON pl_a.clave_plantel = r.clave_plantel_autor
            LEFT JOIN docentes d_ev ON d_ev.curp = rae.curp_evaluador
            LEFT JOIN personas pas ON pas.curp = rae.asignado_por_curp
            WHERE rae.vigente = 1
            ORDER BY rae.fecha_asignacion DESC, rae.codigo_asignacion DESC
        ");

        DB::unprepared('DROP VIEW IF EXISTS vw_reactivo_asignaciones_evaluador_historial');
        DB::unprepared("
            CREATE VIEW vw_reactivo_asignaciones_evaluador_historial AS
            SELECT
                rae.codigo_asignacion,
                rae.clave_reactivo,
                rae.codigo_eje,
                ce.nombre AS nombre_eje,
                rae.curp_evaluador,
                TRIM(CONCAT_WS(' ', pe.nombre, pe.primer_apellido, pe.segundo_apellido)) AS nombre_evaluador,
                rae.codigo_estado_revision,
                cer.nombre AS nombre_estado_revision,
                rae.vigente,
                rae.asignado_por_curp,
                rae.fecha_asignacion,
                rae.fecha_resolucion,
                rae.observaciones
            FROM reactivo_asignacion_evaluador rae
            INNER JOIN cat_ejes_conocimiento ce ON ce.codigo_eje = rae.codigo_eje
            INNER JOIN cat_estado_revision_reactivo cer ON cer.codigo_estado_revision = rae.codigo_estado_revision
            INNER JOIN personas pe ON pe.curp = rae.curp_evaluador
            ORDER BY rae.fecha_asignacion DESC, rae.codigo_asignacion DESC
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_distribuir_reactivos_evaluadores_eje');
        DB::unprepared("
            CREATE PROCEDURE sp_distribuir_reactivos_evaluadores_eje(
                IN p_codigo_eje VARCHAR(20),
                IN p_solo_sandbox TINYINT(1),
                IN p_curp_ejecutor CHAR(18),
                IN p_incluir_borradores TINYINT(1)
            )
            BEGIN
                DECLARE v_eje VARCHAR(20);
                DECLARE v_solo_sbx TINYINT(1) DEFAULT 0;
                DECLARE v_incluir_borr TINYINT(1) DEFAULT 0;
                DECLARE v_ejecutor CHAR(18) DEFAULT NULL;
                DECLARE v_lock_name VARCHAR(64);
                DECLARE v_lock_ok INT DEFAULT 0;
                DECLARE v_total_evals INT DEFAULT 0;
                DECLARE v_total_reacs INT DEFAULT 0;
                DECLARE v_idx INT DEFAULT 1;
                DECLARE v_no_asignables INT DEFAULT 0;
                DECLARE v_clave_reactivo VARCHAR(25);
                DECLARE v_curp_autor CHAR(18);
                DECLARE v_plantel_autor VARCHAR(30);
                DECLARE v_eval_elegido CHAR(18);
                DECLARE v_cod_asig VARCHAR(50);
                DECLARE v_not_found TINYINT(1) DEFAULT 0;

                DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_not_found = 1;
                DECLARE EXIT HANDLER FOR SQLEXCEPTION
                BEGIN
                    DROP TEMPORARY TABLE IF EXISTS tmp_pla153_evals;
                    DROP TEMPORARY TABLE IF EXISTS tmp_pla153_eval_planteles;
                    DROP TEMPORARY TABLE IF EXISTS tmp_pla153_reacs;
                    IF v_lock_ok = 1 THEN
                        DO RELEASE_LOCK(v_lock_name);
                    END IF;
                    RESIGNAL;
                END;

                SET v_eje = UPPER(TRIM(COALESCE(p_codigo_eje, '')));
                SET v_solo_sbx = IF(COALESCE(p_solo_sandbox, 0) = 1, 1, 0);
                SET v_incluir_borr = IF(COALESCE(p_incluir_borradores, 0) = 1, 1, 0);
                SET v_ejecutor = NULLIF(UPPER(TRIM(COALESCE(p_curp_ejecutor, ''))), '');

                IF v_eje = '' OR NOT EXISTS (SELECT 1 FROM cat_ejes_conocimiento WHERE codigo_eje = v_eje) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[422] El eje de conocimiento indicado no existe en el catálogo.';
                END IF;

                IF v_ejecutor IS NOT NULL AND NOT EXISTS (SELECT 1 FROM personas WHERE curp = v_ejecutor) THEN
                    SET v_ejecutor = NULL;
                END IF;

                SET v_lock_name = CONCAT('ri_dist_eval_', v_eje, '_', v_solo_sbx);
                SET v_lock_ok = COALESCE(GET_LOCK(v_lock_name, 10), 0);
                IF v_lock_ok <> 1 THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[409] Otra distribución de reactivos para este eje está en ejecución; intenta nuevamente.';
                END IF;

                DROP TEMPORARY TABLE IF EXISTS tmp_pla153_evals;
                DROP TEMPORARY TABLE IF EXISTS tmp_pla153_eval_planteles;
                DROP TEMPORARY TABLE IF EXISTS tmp_pla153_reacs;

                CREATE TEMPORARY TABLE tmp_pla153_evals (
                    curp_evaluador CHAR(18) NOT NULL,
                    nombre_evaluador VARCHAR(255) NOT NULL,
                    tiene_plantel TINYINT(1) NOT NULL DEFAULT 0,
                    asignados_previos INT NOT NULL DEFAULT 0,
                    asignados_nuevos INT NOT NULL DEFAULT 0,
                    carga_total INT NOT NULL DEFAULT 0,
                    PRIMARY KEY (curp_evaluador)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

                CREATE TEMPORARY TABLE tmp_pla153_eval_planteles (
                    curp_evaluador CHAR(18) NOT NULL,
                    clave_plantel VARCHAR(30) NOT NULL,
                    PRIMARY KEY (curp_evaluador, clave_plantel)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

                CREATE TEMPORARY TABLE tmp_pla153_reacs (
                    orden_idx INT NOT NULL,
                    clave_reactivo VARCHAR(25) NOT NULL,
                    curp_autor CHAR(18) NOT NULL,
                    clave_plantel_autor VARCHAR(30) NULL,
                    PRIMARY KEY (orden_idx)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

                -- 1) Evaluadores activos (cuentas_acceso UNION usuario_roles) con rol DOC_EVAL y usuario_ejes activo en el eje
                INSERT INTO tmp_pla153_evals (curp_evaluador, nombre_evaluador, tiene_plantel, asignados_previos, asignados_nuevos, carga_total)
                SELECT
                    ev.curp,
                    TRIM(CONCAT_WS(' ', p.nombre, p.primer_apellido, p.segundo_apellido)) AS nombre_evaluador,
                    0,
                    COALESCE((
                        SELECT COUNT(*)
                        FROM reactivo_asignacion_evaluador rae
                        WHERE rae.curp_evaluador = ev.curp
                          AND rae.codigo_eje = v_eje
                          AND rae.vigente = 1
                          AND rae.codigo_estado_revision IN ('ASIGNADO', 'EN_REVISION')
                    ), 0) AS asignados_previos,
                    0,
                    COALESCE((
                        SELECT COUNT(*)
                        FROM reactivo_asignacion_evaluador rae
                        WHERE rae.curp_evaluador = ev.curp
                          AND rae.codigo_eje = v_eje
                          AND rae.vigente = 1
                          AND rae.codigo_estado_revision IN ('ASIGNADO', 'EN_REVISION')
                    ), 0) AS carga_total
                FROM (
                    SELECT ca.curp
                    FROM cuentas_acceso ca
                    WHERE ca.activo = 1
                      AND (UPPER(TRIM(ca.codigo_rol)) = 'DOC_EVAL' OR UPPER(TRIM(COALESCE(ca.rol_activo, ''))) = 'DOC_EVAL')
                    UNION
                    SELECT ur.curp
                    FROM usuario_roles ur
                    INNER JOIN cuentas_acceso ca2 ON ca2.curp = ur.curp AND ca2.activo = 1
                    WHERE ur.activo = 1
                      AND UPPER(TRIM(ur.codigo_rol)) = 'DOC_EVAL'
                ) ev
                INNER JOIN personas p ON p.curp = ev.curp
                INNER JOIN usuario_ejes ue ON ue.curp = ev.curp AND ue.codigo_eje = v_eje AND ue.activo = 1
                WHERE (
                    (v_solo_sbx = 1 AND (ev.curp LIKE 'DEMO%' OR ev.curp LIKE 'SBX%'))
                    OR (v_solo_sbx = 0 AND ev.curp NOT LIKE 'DEMO%' AND ev.curp NOT LIKE 'SBX%')
                );

                -- 2) Planteles asociados al evaluador (usuario_planteles UNION docentes.clave_plantel_adscripcion)
                INSERT IGNORE INTO tmp_pla153_eval_planteles (curp_evaluador, clave_plantel)
                SELECT up.curp, UPPER(TRIM(up.clave_plantel))
                FROM usuario_planteles up
                INNER JOIN tmp_pla153_evals te ON te.curp_evaluador = up.curp
                WHERE up.activo = 1
                  AND up.clave_plantel IS NOT NULL
                  AND TRIM(up.clave_plantel) <> ''
                UNION
                SELECT d.curp, UPPER(TRIM(d.clave_plantel_adscripcion))
                FROM docentes d
                INNER JOIN tmp_pla153_evals te ON te.curp_evaluador = d.curp
                WHERE d.clave_plantel_adscripcion IS NOT NULL
                  AND TRIM(d.clave_plantel_adscripcion) <> '';

                UPDATE tmp_pla153_evals te
                SET te.tiene_plantel = IF(
                    EXISTS (SELECT 1 FROM tmp_pla153_eval_planteles ep WHERE ep.curp_evaluador = te.curp_evaluador),
                    1,
                    0
                );

                -- 3) Reactivos pendientes en estado 'REVI' (y 'BORR' solo si p_incluir_borradores = 1) sin asignación activa vigente
                -- Si un reactivo volvió a 'REVI' tras un 'RECHAZADO' anterior, marcar el registro previo como no vigente para reasignar
                UPDATE reactivo_asignacion_evaluador rae
                INNER JOIN reactivos r ON r.clave_reactivo = rae.clave_reactivo
                INNER JOIN asignaturas a ON a.codigo_asignatura = r.codigo_asignatura
                SET rae.vigente = 0,
                    rae.codigo_estado_revision = 'REASIGNADO',
                    rae.fecha_resolucion = COALESCE(rae.fecha_resolucion, NOW())
                WHERE a.codigo_eje = v_eje
                  AND rae.vigente = 1
                  AND rae.codigo_estado_revision = 'RECHAZADO'
                  AND r.codigo_estado = 'REVI'
                  AND (
                      (v_solo_sbx = 1 AND (r.clave_reactivo LIKE 'READEM%' OR r.clave_reactivo LIKE 'REASBX%' OR r.curp_autor LIKE 'DEMO%' OR r.curp_autor LIKE 'SBX%'))
                      OR (v_solo_sbx = 0 AND r.clave_reactivo NOT LIKE 'READEM%' AND r.clave_reactivo NOT LIKE 'REASBX%' AND r.curp_autor NOT LIKE 'DEMO%' AND r.curp_autor NOT LIKE 'SBX%')
                  );

                SET @rn_pla153 = 0;
                INSERT INTO tmp_pla153_reacs (orden_idx, clave_reactivo, curp_autor, clave_plantel_autor)
                SELECT
                    (@rn_pla153 := @rn_pla153 + 1) AS orden_idx,
                    t.clave_reactivo,
                    t.curp_autor,
                    t.clave_plantel_autor
                FROM (
                    SELECT
                        r.clave_reactivo,
                        UPPER(TRIM(r.curp_autor)) AS curp_autor,
                        NULLIF(UPPER(TRIM(COALESCE(r.clave_plantel_autor, ''))), '') AS clave_plantel_autor
                    FROM reactivos r
                    INNER JOIN asignaturas a ON a.codigo_asignatura = r.codigo_asignatura
                    WHERE a.codigo_eje = v_eje
                      AND (
                          r.codigo_estado = 'REVI'
                          OR (v_incluir_borr = 1 AND r.codigo_estado = 'BORR')
                      )
                      AND NOT EXISTS (
                          SELECT 1
                          FROM reactivo_asignacion_evaluador rae
                          WHERE rae.clave_reactivo = r.clave_reactivo
                            AND rae.vigente = 1
                      )
                      AND (
                          (v_solo_sbx = 1 AND (r.clave_reactivo LIKE 'READEM%' OR r.clave_reactivo LIKE 'REASBX%' OR r.curp_autor LIKE 'DEMO%' OR r.curp_autor LIKE 'SBX%'))
                          OR (v_solo_sbx = 0 AND r.clave_reactivo NOT LIKE 'READEM%' AND r.clave_reactivo NOT LIKE 'REASBX%' AND r.curp_autor NOT LIKE 'DEMO%' AND r.curp_autor NOT LIKE 'SBX%')
                      )
                    ORDER BY r.fecha_creacion ASC, r.clave_reactivo ASC
                ) t;

                SELECT COUNT(*) INTO v_total_evals FROM tmp_pla153_evals;
                SELECT COUNT(*) INTO v_total_reacs FROM tmp_pla153_reacs;

                IF v_total_evals = 0 THEN
                    SET v_no_asignables = v_total_reacs;
                    DROP TEMPORARY TABLE IF EXISTS tmp_pla153_evals;
                    DROP TEMPORARY TABLE IF EXISTS tmp_pla153_eval_planteles;
                    DROP TEMPORARY TABLE IF EXISTS tmp_pla153_reacs;
                    DO RELEASE_LOCK(v_lock_name);
                    SET v_lock_ok = 0;

                    SELECT
                        v_eje AS codigo_eje,
                        CAST(NULL AS CHAR(18)) AS curp_evaluador,
                        'Sin evaluadores activos en el eje' AS nombre_evaluador,
                        0 AS asignados_previos,
                        0 AS asignados_nuevos,
                        0 AS carga_total,
                        v_no_asignables AS no_asignables,
                        0 AS total_evaluadores,
                        'No existen evaluadores activos asignados al eje indicado.' AS mensaje;
                ELSE
                    SET v_idx = 1;
                    WHILE v_idx <= v_total_reacs DO
                        SET v_not_found = 0;
                        SET v_clave_reactivo = NULL;
                        SET v_curp_autor = NULL;
                        SET v_plantel_autor = NULL;

                        SELECT clave_reactivo, curp_autor, clave_plantel_autor
                        INTO v_clave_reactivo, v_curp_autor, v_plantel_autor
                        FROM tmp_pla153_reacs
                        WHERE orden_idx = v_idx
                        LIMIT 1;

                        IF v_clave_reactivo IS NOT NULL THEN
                            SET v_not_found = 0;
                            SET v_eval_elegido = NULL;

                            -- Exigir curp_evaluador <> r.curp_autor SIEMPRE.
                            -- Relajar exclusión por plantel SOLO cuando p_solo_sandbox = 1 y tanto evaluador como reactivo son Sandbox.
                            SELECT te.curp_evaluador
                            INTO v_eval_elegido
                            FROM tmp_pla153_evals te
                            WHERE te.curp_evaluador <> v_curp_autor
                              AND (
                                  (
                                      v_solo_sbx = 1
                                      AND (te.curp_evaluador LIKE 'DEMO%' OR te.curp_evaluador LIKE 'SBX%')
                                      AND (v_clave_reactivo LIKE 'READEM%' OR v_clave_reactivo LIKE 'REASBX%')
                                  )
                                  OR (
                                      te.tiene_plantel = 1
                                      AND v_plantel_autor IS NOT NULL
                                      AND NOT EXISTS (
                                          SELECT 1
                                          FROM tmp_pla153_eval_planteles ep
                                          WHERE ep.curp_evaluador = te.curp_evaluador
                                            AND ep.clave_plantel = v_plantel_autor
                                      )
                                  )
                              )
                            ORDER BY te.carga_total ASC, te.curp_evaluador ASC
                            LIMIT 1;

                            IF v_eval_elegido IS NOT NULL THEN
                                SET v_cod_asig = LEFT(
                                    CONCAT('ASG-', LEFT(v_eje, 6), '-', DATE_FORMAT(NOW(6), '%y%m%d%H%i%s'), '-', UPPER(LEFT(REPLACE(UUID(), '-', ''), 8))),
                                    50
                                );

                                INSERT INTO reactivo_asignacion_evaluador (
                                    codigo_asignacion,
                                    clave_reactivo,
                                    codigo_eje,
                                    curp_evaluador,
                                    codigo_estado_revision,
                                    vigente,
                                    asignado_por_curp,
                                    fecha_asignacion,
                                    fecha_resolucion,
                                    observaciones
                                ) VALUES (
                                    v_cod_asig,
                                    v_clave_reactivo,
                                    v_eje,
                                    v_eval_elegido,
                                    'ASIGNADO',
                                    1,
                                    v_ejecutor,
                                    NOW(),
                                    NULL,
                                    'Asignación equitativa 1 a 1 por eje temático.'
                                );

                                UPDATE tmp_pla153_evals
                                SET asignados_nuevos = asignados_nuevos + 1,
                                    carga_total = carga_total + 1
                                WHERE curp_evaluador = v_eval_elegido;
                            ELSE
                                SET v_no_asignables = v_no_asignables + 1;
                            END IF;
                        END IF;

                        SET v_idx = v_idx + 1;
                    END WHILE;

                    SELECT
                        v_eje AS codigo_eje,
                        te.curp_evaluador,
                        te.nombre_evaluador,
                        te.asignados_previos,
                        te.asignados_nuevos,
                        te.carga_total,
                        v_no_asignables AS no_asignables,
                        v_total_evals AS total_evaluadores,
                        'OK' AS mensaje
                    FROM tmp_pla153_evals te
                    ORDER BY te.curp_evaluador ASC;

                    DROP TEMPORARY TABLE IF EXISTS tmp_pla153_evals;
                    DROP TEMPORARY TABLE IF EXISTS tmp_pla153_eval_planteles;
                    DROP TEMPORARY TABLE IF EXISTS tmp_pla153_reacs;
                    DO RELEASE_LOCK(v_lock_name);
                    SET v_lock_ok = 0;
                END IF;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_actualizar_estado_asignacion_reactivo');
        DB::unprepared("
            CREATE PROCEDURE sp_actualizar_estado_asignacion_reactivo(
                IN p_clave_reactivo VARCHAR(25),
                IN p_codigo_estado_revision VARCHAR(20),
                IN p_curp_actor CHAR(18),
                IN p_observaciones TEXT
            )
            BEGIN
                DECLARE v_clave VARCHAR(25);
                DECLARE v_estado VARCHAR(20);
                DECLARE v_cod_asig VARCHAR(50) DEFAULT NULL;

                SET v_clave = TRIM(COALESCE(p_clave_reactivo, ''));
                SET v_estado = UPPER(TRIM(COALESCE(p_codigo_estado_revision, '')));

                IF v_clave = '' THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[422] La clave del reactivo es obligatoria.';
                END IF;

                IF NOT EXISTS (SELECT 1 FROM cat_estado_revision_reactivo WHERE codigo_estado_revision = v_estado) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[422] El estado de revisión indicado no existe en el catálogo.';
                END IF;

                SET v_cod_asig = (
                    SELECT codigo_asignacion
                    FROM reactivo_asignacion_evaluador
                    WHERE clave_reactivo = v_clave
                      AND vigente = 1
                    ORDER BY fecha_asignacion DESC
                    LIMIT 1
                );

                IF v_cod_asig IS NOT NULL THEN
                    IF v_estado = 'REASIGNADO' THEN
                        UPDATE reactivo_asignacion_evaluador
                        SET codigo_estado_revision = 'REASIGNADO',
                            vigente = 0,
                            fecha_resolucion = NOW(),
                            observaciones = COALESCE(NULLIF(TRIM(p_observaciones), ''), observaciones)
                        WHERE codigo_asignacion = v_cod_asig;
                    ELSEIF v_estado IN ('APROBADO', 'RECHAZADO') THEN
                        UPDATE reactivo_asignacion_evaluador
                        SET codigo_estado_revision = v_estado,
                            fecha_resolucion = NOW(),
                            observaciones = COALESCE(NULLIF(TRIM(p_observaciones), ''), observaciones)
                        WHERE codigo_asignacion = v_cod_asig;
                    ELSE
                        UPDATE reactivo_asignacion_evaluador
                        SET codigo_estado_revision = v_estado,
                            observaciones = COALESCE(NULLIF(TRIM(p_observaciones), ''), observaciones)
                        WHERE codigo_asignacion = v_cod_asig;
                    END IF;

                    SELECT
                        codigo_asignacion,
                        clave_reactivo,
                        codigo_eje,
                        curp_evaluador,
                        codigo_estado_revision,
                        vigente,
                        fecha_asignacion,
                        fecha_resolucion,
                        observaciones,
                        1 AS actualizada
                    FROM reactivo_asignacion_evaluador
                    WHERE codigo_asignacion = v_cod_asig
                    LIMIT 1;
                ELSE
                    SELECT
                        CAST(NULL AS CHAR(50)) AS codigo_asignacion,
                        v_clave AS clave_reactivo,
                        CAST(NULL AS CHAR(20)) AS codigo_eje,
                        CAST(NULL AS CHAR(18)) AS curp_evaluador,
                        v_estado AS codigo_estado_revision,
                        0 AS vigente,
                        CAST(NULL AS DATETIME) AS fecha_asignacion,
                        CAST(NULL AS DATETIME) AS fecha_resolucion,
                        p_observaciones AS observaciones,
                        0 AS actualizada;
                END IF;
            END
        ");

        // usuario_ejes canónicos Demo
        DB::statement("DELETE FROM usuario_ejes WHERE curp IN ('DEMO010101HNNSCO03', 'DEMO010101HNNSOR07', 'DEMO010101HNNSDR02')");
        DB::statement("DELETE FROM usuario_ejes WHERE curp = 'DEMO010101HNNSDO05' AND codigo_eje NOT IN ('MAT', 'FIS', 'QUI')");
        DB::statement("DELETE FROM usuario_ejes WHERE curp = 'DEMO010101HNNSDO06' AND codigo_eje NOT IN ('BIO', 'ADM')");

        DB::statement("
            INSERT INTO usuario_ejes (curp, codigo_eje, activo, asignado_por_curp, fecha_asignacion)
            SELECT d.curp, d.codigo_eje, 1, 'DEMO010101HNNSDR02', NOW()
            FROM (
                SELECT 'DEMO010101HNNSEV04' AS curp, 'MAT' AS codigo_eje
                UNION ALL SELECT 'DEMO010101HNNSEV04', 'FIS'
                UNION ALL SELECT 'DEMO010101HNNSEV04', 'QUI'
                UNION ALL SELECT 'DEMO010101HNNSEV04', 'BIO'
                UNION ALL SELECT 'DEMO010101HNNSEV04', 'ADM'
                UNION ALL SELECT 'DEMO010101HNNSDO05', 'MAT'
                UNION ALL SELECT 'DEMO010101HNNSDO05', 'FIS'
                UNION ALL SELECT 'DEMO010101HNNSDO05', 'QUI'
                UNION ALL SELECT 'DEMO010101HNNSDO06', 'BIO'
                UNION ALL SELECT 'DEMO010101HNNSDO06', 'ADM'
            ) d
            WHERE EXISTS (SELECT 1 FROM personas p WHERE p.curp = d.curp)
              AND EXISTS (SELECT 1 FROM cat_ejes_conocimiento ce WHERE ce.codigo_eje = d.codigo_eje)
            ON DUPLICATE KEY UPDATE
                activo = 1,
                asignado_por_curp = VALUES(asignado_por_curp),
                fecha_asignacion = NOW()
        ");

        // =====================================================================
        // 2. FASE0VAL, COHERENCIA DEMO 18DCT0100F, REACTIVOS SIN [DEMO] (REQ #2, #6)
        // =====================================================================
        $hasEsFaseExamen = DB::selectOne("
            SELECT 1 AS existe FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'fases_convocatoria'
              AND COLUMN_NAME = 'es_fase_examen'
            LIMIT 1
        ");
        if (! $hasEsFaseExamen) {
            DB::statement("ALTER TABLE fases_convocatoria ADD COLUMN es_fase_examen TINYINT(1) NOT NULL DEFAULT 1 AFTER activa");
        }

        DB::statement("
            INSERT INTO fases_convocatoria (
                codigo_convocatoria, codigo_fase, numero_fase, nombre, modalidad, sede,
                descripcion, regla_clave, fecha_inicio, fecha_fin, activa, es_fase_examen
            ) VALUES (
                'CONV2027',
                'FASE0VAL',
                0,
                'Fase 0: Elaboración y Validación de Reactivos',
                'En línea — Banco Institucional',
                'Planteles EMS Participantes y Comité Académico ITNN',
                'Elaboración de reactivos por docentes de planteles EMS, asignación equitativa 1 a 1 a evaluadores externos por eje temático y validación colegiada del banco oficial.',
                'Al concluir esta fase se disparan automáticamente los exámenes monoeje por subsistema con exclusión estricta por plantel.',
                '2027-03-01 00:00:00',
                '2027-04-30 23:59:59',
                1,
                0
            )
            ON DUPLICATE KEY UPDATE
                numero_fase = 0,
                nombre = VALUES(nombre),
                modalidad = VALUES(modalidad),
                sede = VALUES(sede),
                descripcion = VALUES(descripcion),
                regla_clave = VALUES(regla_clave),
                fecha_inicio = VALUES(fecha_inicio),
                fecha_fin = VALUES(fecha_fin),
                activa = 1,
                es_fase_examen = 0
        ");

        DB::unprepared('DROP VIEW IF EXISTS vw_fases_convocatoria');
        DB::unprepared("
            CREATE VIEW vw_fases_convocatoria AS
            SELECT
                f.codigo_fase,
                f.codigo_convocatoria,
                f.numero_fase,
                f.nombre,
                f.modalidad,
                f.sede,
                f.descripcion,
                f.regla_clave,
                f.fecha_inicio,
                f.fecha_fin,
                f.activa,
                f.es_fase_examen,
                IF(CURRENT_TIMESTAMP() BETWEEN f.fecha_inicio AND f.fecha_fin, 1, 0) AS activa_por_fecha,
                IF(f.activa = 1 OR CURRENT_TIMESTAMP() BETWEEN f.fecha_inicio AND f.fecha_fin, 1, 0) AS activa_efectiva
            FROM fases_convocatoria f
            ORDER BY f.numero_fase ASC
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_crear_convocatoria');
        DB::unprepared("
            CREATE PROCEDURE sp_crear_convocatoria(
                IN p_codigo_convocatoria VARCHAR(20),
                IN p_nombre VARCHAR(150),
                IN p_anio SMALLINT,
                IN p_periodo VARCHAR(50),
                IN p_lema VARCHAR(200),
                IN p_objetivo_general TEXT,
                IN p_sede_campus VARCHAR(150),
                IN p_fecha_inicio_inscripcion DATE,
                IN p_fecha_cierre_inscripcion DATE,
                IN p_fecha_evento DATE,
                IN p_permite_registro TINYINT(1),
                IN p_activar TINYINT(1),
                IN p_convocatoria_plantilla_origen VARCHAR(20)
            )
            BEGIN
                DECLARE v_origen VARCHAR(20);
                DECLARE v_sufijo VARCHAR(10);
                DECLARE v_codigo VARCHAR(20);

                SET v_codigo = UPPER(TRIM(COALESCE(p_codigo_convocatoria, '')));

                IF v_codigo = '' OR TRIM(COALESCE(p_nombre, '')) = '' THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El código y nombre de la convocatoria son obligatorios.';
                END IF;

                IF EXISTS (SELECT 1 FROM convocatorias WHERE codigo_convocatoria = v_codigo) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Ya existe una convocatoria registrada con ese código.';
                END IF;

                IF p_fecha_cierre_inscripcion < p_fecha_inicio_inscripcion THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La fecha de cierre no puede ser anterior al inicio de inscripciones.';
                END IF;

                IF p_activar = 1 THEN
                    UPDATE convocatorias SET activo = 0;
                END IF;

                INSERT INTO convocatorias (
                    codigo_convocatoria, nombre, anio, periodo, lema,
                    institucion_convocante, objetivo_general, sitio_web, correo_contacto, redes_sociales,
                    sede_campus, es_gratuita, fecha_inicio_inscripcion, fecha_cierre_inscripcion,
                    fecha_evento, activo, permite_registro
                ) VALUES (
                    v_codigo,
                    TRIM(p_nombre),
                    p_anio,
                    NULLIF(TRIM(p_periodo), ''),
                    COALESCE(NULLIF(TRIM(p_lema), ''), 'Descubre tu talento, impulsa tu futuro'),
                    'Tecnológico Nacional de México / Instituto Tecnológico del Norte de Nayarit',
                    p_objetivo_general,
                    'https://nortenayarit.tecnm.mx/retoiguana',
                    'retoiguana@nortenayarit.tecnm.mx',
                    '@ITNorteNayarit',
                    COALESCE(NULLIF(TRIM(p_sede_campus), ''), 'Campus Ruiz, Nayarit'),
                    1,
                    p_fecha_inicio_inscripcion,
                    p_fecha_cierre_inscripcion,
                    p_fecha_evento,
                    p_activar,
                    p_permite_registro
                );

                -- Crear FASE0VAL (es_fase_examen = 0) + fases de evaluación oficiales
                INSERT IGNORE INTO fases_convocatoria (
                    codigo_convocatoria, codigo_fase, numero_fase, nombre, modalidad, sede,
                    descripcion, regla_clave, fecha_inicio, fecha_fin, activa, es_fase_examen
                ) VALUES
                (
                    v_codigo, 'FASE0VAL', 0,
                    'Fase 0: Elaboración y Validación de Reactivos',
                    'En línea — Banco Institucional',
                    'Planteles EMS Participantes y Comité Académico ITNN',
                    'Elaboración de reactivos por docentes de planteles EMS, asignación equitativa 1 a 1 a evaluadores externos y validación colegiada del banco oficial.',
                    'Al concluir esta fase se generan automáticamente los exámenes monoeje por subsistema con exclusión estricta por plantel.',
                    CONCAT(p_fecha_inicio_inscripcion, ' 08:00:00'),
                    CONCAT(p_fecha_cierre_inscripcion, ' 23:59:59'),
                    1, 0
                ),
                (
                    v_codigo, 'FASE1LOC', 1,
                    'Fase 1: Eliminatoria Local por Plantel',
                    'En Línea Supervisada',
                    'Planteles de Educación Media Superior Participantes',
                    'Evaluación clasificatoria por eje temático con duración oficial de 90 minutos en servidor y exclusión estricta de reactivos del plantel de origen.',
                    'Exclusión estricta de reactivos del plantel de origen y duración oficial de 90 minutos.',
                    CONCAT(p_fecha_inicio_inscripcion, ' 08:00:00'),
                    CONCAT(p_fecha_cierre_inscripcion, ' 23:59:59'),
                    1, 1
                ),
                (
                    v_codigo, 'FASE2ITNN', 2,
                    'Fase 2: Gran Final Estatal en Campus ITNN',
                    'Presencial Campus ITNN',
                    COALESCE(NULLIF(TRIM(p_sede_campus), ''), 'Campus Ruiz, ITNN'),
                    'Evaluación presencial de mejores puntajes estatales en laboratorios y aulas del Instituto Tecnológico del Norte de Nayarit.',
                    'Evaluación colegiada con doble árbitro.',
                    CONCAT(p_fecha_evento, ' 08:00:00'),
                    CONCAT(p_fecha_evento, ' 16:00:00'),
                    0, 1
                ),
                (
                    v_codigo, 'FASE3PREM', 3,
                    'Fase 3: Premiación y Libro Maestro Oficial',
                    'Ceremonia Oficial',
                    COALESCE(NULLIF(TRIM(p_sede_campus), ''), 'Sala Magna ITNN'),
                    'Publicación de ganadores, otorgamiento de becas ITNN y expedición de diplomas/constancias con sello SHA-256 y QR.',
                    'Firmado por Dirección del ITNN.',
                    CONCAT(p_fecha_evento, ' 16:30:00'),
                    CONCAT(p_fecha_evento, ' 20:00:00'),
                    0, 1
                );

                INSERT IGNORE INTO cronograma_convocatoria (codigo_hito, codigo_convocatoria, orden, fecha_texto, fecha_inicio, fecha_fin, actividad, sede_canal) VALUES
                (CONCAT('H1-', LEFT(v_codigo, 12)), v_codigo, 1, CONCAT(p_fecha_inicio_inscripcion, ' al ', p_fecha_cierre_inscripcion), CONCAT(p_fecha_inicio_inscripcion, ' 08:00:00'), CONCAT(p_fecha_cierre_inscripcion, ' 23:59:59'), 'Confirmación de Planteles EMS y Carga de Participantes por Coordinadores', 'Portal Institucional EMS'),
                (CONCAT('H2-', LEFT(v_codigo, 12)), v_codigo, 2, CAST(p_fecha_evento AS CHAR), CONCAT(p_fecha_evento, ' 08:00:00'), CONCAT(p_fecha_evento, ' 20:00:00'), 'Jornada Final y Ceremonia de Premiación', COALESCE(NULLIF(TRIM(p_sede_campus), ''), 'ITNN Campus Ruiz'));

                SET v_origen = NULLIF(TRIM(p_convocatoria_plantilla_origen), '');
                IF v_origen IS NULL THEN
                    SELECT codigo_convocatoria INTO v_origen FROM convocatorias WHERE codigo_convocatoria <> v_codigo ORDER BY anio DESC LIMIT 1;
                END IF;
                SET v_sufijo = LEFT(REGEXP_REPLACE(v_codigo, '[^A-Z0-9]', ''), 8);

                IF v_origen IS NOT NULL THEN
                    INSERT IGNORE INTO plantillas_reconocimientos (
                        codigo_plantilla, nombre_plantilla, codigo_tipo_documento, codigo_convocatoria,
                        version, codigo_plantilla_origen, ruta_encabezado, ruta_fondo, ruta_pie_pagina,
                        color_texto_principal, color_texto_acento, fuente_familia, orientacion,
                        texto_introductorio, texto_motivo, texto_legal_acreditacion,
                        nombre_firmante_1, cargo_firmante_1, ruta_sello_o_firma_1,
                        nombre_firmante_2, cargo_firmante_2, ruta_sello_o_firma_2,
                        algoritmo_firma, incluye_codigo_qr, url_validacion_base, activo, created_at, updated_at
                    )
                    SELECT
                        LEFT(CONCAT('PLT-', v_sufijo, '-', LEFT(codigo_tipo_documento, 12)), 40),
                        CONCAT(nombre_plantilla, ' (', p_anio, ')'),
                        codigo_tipo_documento,
                        v_codigo,
                        1,
                        LEFT(CONCAT('PLT-', v_sufijo, '-', LEFT(codigo_tipo_documento, 12)), 40),
                        ruta_encabezado, ruta_fondo, ruta_pie_pagina,
                        color_texto_principal, color_texto_acento, fuente_familia, orientacion,
                        texto_introductorio, texto_motivo, texto_legal_acreditacion,
                        nombre_firmante_1, cargo_firmante_1, ruta_sello_o_firma_1,
                        nombre_firmante_2, cargo_firmante_2, ruta_sello_o_firma_2,
                        algoritmo_firma, incluye_codigo_qr, url_validacion_base, 1, NOW(), NOW()
                    FROM plantillas_reconocimientos
                    WHERE codigo_convocatoria = v_origen AND activo = 1;
                END IF;

                SELECT * FROM vw_convocatorias_catalogo WHERE codigo_convocatoria = v_codigo;
            END
        ");

        // Asegurar vistas base vw_examenes_asignados, vw_inscripciones_ejes, vw_inscripciones_aspirantes
        DB::unprepared('DROP VIEW IF EXISTS vw_resultados_oficiales_evento');
        DB::unprepared('DROP VIEW IF EXISTS vw_examenes_asignados');
        DB::unprepared("
            CREATE VIEW vw_examenes_asignados AS
            SELECT
                h.folio_examen,
                h.folio_inscripcion,
                h.codigo_eje,
                h.curp AS curp_alumno,
                h.clave_plantel AS clave_plantel_alumno,
                p.codigo_subsistema AS codigo_subsistema_alumno,
                h.fecha_programada,
                h.fecha_inicio,
                h.fecha_finalizacion,
                h.duracion_minutos,
                h.total_reactivos,
                h.calificacion_obtenida,
                h.verificado_comite,
                h.resultados_publicados,
                h.curp_evaluador_verifico,
                h.fecha_verificacion,
                h.codigo_estado,
                h.codigo_convocatoria
            FROM examenes_hechos h
            INNER JOIN planteles_medio_superior p ON p.clave_plantel = h.clave_plantel
        ");

        DB::unprepared("
            CREATE VIEW vw_resultados_oficiales_evento AS
            SELECT
                DENSE_RANK() OVER (PARTITION BY e.codigo_eje ORDER BY e.calificacion_obtenida DESC) AS posicion_ranking,
                e.folio_examen,
                COALESCE(i.folio_participante_evento, 'SIN-FOLIO') AS folio_participante,
                e.codigo_eje,
                ej.nombre AS nombre_eje,
                e.curp_alumno,
                TRIM(CONCAT(p.nombre, ' ', p.primer_apellido, IFNULL(CONCAT(' ', p.segundo_apellido), ''))) AS nombre_alumno,
                p.correo_electronico,
                pl.clave_plantel,
                pl.nombre AS nombre_plantel,
                COALESCE(sub.siglas, 'EMS') AS subsistema_siglas,
                e.calificacion_obtenida,
                e.verificado_comite,
                e.resultados_publicados,
                e.curp_evaluador_verifico,
                e.fecha_verificacion,
                GREATEST(0, COALESCE(TIMESTAMPDIFF(SECOND, e.fecha_inicio, e.fecha_finalizacion), 0)) AS tiempo_invertido_seg
            FROM vw_examenes_asignados e
            INNER JOIN inscripciones i ON e.folio_inscripcion = i.folio_inscripcion
            INNER JOIN cat_ejes_conocimiento ej ON e.codigo_eje = ej.codigo_eje
            INNER JOIN personas p ON e.curp_alumno = p.curp
            INNER JOIN planteles_medio_superior pl ON e.clave_plantel_alumno = pl.clave_plantel
            LEFT JOIN cat_subsistemas sub ON pl.codigo_subsistema = sub.codigo_subsistema
            WHERE e.verificado_comite = 1
              AND e.resultados_publicados = 1
              AND e.codigo_estado = 'EVAL'
        ");

        DB::unprepared('DROP VIEW IF EXISTS vw_inscripciones_ejes');
        DB::unprepared("
            CREATE VIEW vw_inscripciones_ejes AS
            SELECT
                ie.folio_inscripcion,
                ie.codigo_eje,
                i.curp_alumno,
                i.clave_plantel,
                i.codigo_convocatoria,
                i.codigo_estado,
                ec.nombre AS nombre_eje,
                ie.curp_docente_asesor
            FROM inscripciones_ejes ie
            INNER JOIN inscripciones i ON i.folio_inscripcion = ie.folio_inscripcion
            LEFT JOIN cat_ejes_conocimiento ec ON ec.codigo_eje = ie.codigo_eje
        ");

        DB::unprepared('DROP VIEW IF EXISTS vw_inscripciones_aspirantes');
        DB::unprepared("
            CREATE VIEW vw_inscripciones_aspirantes AS
            SELECT
                i.folio_inscripcion,
                i.folio_participante_evento,
                i.codigo_convocatoria,
                i.curp_alumno,
                i.clave_plantel,
                i.codigo_estado,
                i.fecha_inscripcion
            FROM inscripciones i
        ");

        // sp_obtener_alumnos_inscritos_resultados (EXACTAMENTE 3 parámetros)
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_obtener_alumnos_inscritos_resultados');
        DB::unprepared("
            CREATE PROCEDURE sp_obtener_alumnos_inscritos_resultados(
                IN p_curp_usuario CHAR(18),
                IN p_rol VARCHAR(30),
                IN p_clave_plantel VARCHAR(30)
            )
            BEGIN
                DECLARE v_rol VARCHAR(30) DEFAULT UPPER(TRIM(COALESCE(p_rol, '')));
                DECLARE v_es_demo TINYINT(1) DEFAULT 0;
                DECLARE v_conv_activa VARCHAR(20) DEFAULT 'CONV2027';

                SELECT codigo_convocatoria INTO v_conv_activa
                FROM convocatorias
                WHERE activo = 1
                ORDER BY anio DESC
                LIMIT 1;

                IF v_conv_activa IS NULL OR TRIM(v_conv_activa) = '' THEN
                    SET v_conv_activa = 'CONV2027';
                END IF;

                IF UPPER(TRIM(COALESCE(p_curp_usuario, ''))) LIKE 'DEMO%'
                   OR UPPER(TRIM(COALESCE(p_curp_usuario, ''))) LIKE 'SBX%' THEN
                    SET v_es_demo = 1;
                END IF;

                IF v_rol = 'ALUM' THEN
                    SELECT * FROM vw_alumnos_inscritos_resultados
                    WHERE curp_alumno = p_curp_usuario
                      AND (v_es_demo = 0 OR (
                          codigo_convocatoria = v_conv_activa
                          AND folio_inscripcion NOT IN ('RI26-RU43', 'INS-DEMO-2026-01')
                      ))
                    ORDER BY fecha_inscripcion DESC;

                ELSEIF v_es_demo = 1 THEN
                    IF p_clave_plantel IS NULL OR TRIM(p_clave_plantel) = '' THEN
                        SELECT * FROM vw_alumnos_inscritos_resultados
                        WHERE (curp_alumno LIKE 'DEMO%' OR curp_alumno LIKE 'SBX%')
                          AND codigo_convocatoria = v_conv_activa
                          AND curp_alumno <> 'TEST060515HNLRNS88'
                          AND folio_inscripcion NOT IN ('RI26-RU43', 'INS-DEMO-2026-01')
                        ORDER BY fecha_inscripcion DESC;
                    ELSE
                        SELECT * FROM vw_alumnos_inscritos_resultados
                        WHERE clave_plantel = p_clave_plantel
                          AND (curp_alumno LIKE 'DEMO%' OR curp_alumno LIKE 'SBX%')
                          AND codigo_convocatoria = v_conv_activa
                          AND curp_alumno <> 'TEST060515HNLRNS88'
                          AND folio_inscripcion NOT IN ('RI26-RU43', 'INS-DEMO-2026-01')
                        ORDER BY fecha_inscripcion DESC;
                    END IF;

                ELSEIF p_clave_plantel IS NULL OR TRIM(p_clave_plantel) = '' THEN
                    SELECT * FROM vw_alumnos_inscritos_resultados
                    WHERE curp_alumno NOT LIKE 'DEMO%'
                      AND curp_alumno NOT LIKE 'SBX%'
                      AND COALESCE(correo_electronico, '') NOT LIKE 'demo.%'
                      AND COALESCE(correo_electronico, '') NOT LIKE '%@retoiguana.mx'
                      AND COALESCE(clave_plantel, '') NOT LIKE '18DEMO%'
                      AND COALESCE(clave_plantel, '') NOT LIKE 'DEMO%'
                    ORDER BY fecha_inscripcion DESC;

                ELSE
                    SELECT * FROM vw_alumnos_inscritos_resultados
                    WHERE clave_plantel = p_clave_plantel
                      AND curp_alumno NOT LIKE 'DEMO%'
                      AND curp_alumno NOT LIKE 'SBX%'
                      AND COALESCE(correo_electronico, '') NOT LIKE 'demo.%'
                      AND COALESCE(correo_electronico, '') NOT LIKE '%@retoiguana.mx'
                      AND COALESCE(clave_plantel, '') NOT LIKE '18DEMO%'
                      AND COALESCE(clave_plantel, '') NOT LIKE 'DEMO%'
                    ORDER BY fecha_inscripcion DESC;
                END IF;
            END
        ");

        // sp_obtener_docentes_evaluadores_plantel (EXACTAMENTE 1 parámetro!)
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_obtener_docentes_evaluadores_plantel');
        DB::unprepared("
            CREATE PROCEDURE sp_obtener_docentes_evaluadores_plantel(
                IN p_clave_plantel VARCHAR(30)
            )
            BEGIN
                DECLARE v_plantel VARCHAR(30) DEFAULT UPPER(TRIM(COALESCE(p_clave_plantel, '')));

                SELECT
                    d.curp,
                    CONCAT_WS(' ', p.nombre, p.primer_apellido, p.segundo_apellido) AS nombre_completo,
                    p.correo_electronico,
                    p.telefono AS telefono_contacto,
                    COALESCE(d.clave_plantel_adscripcion, hd.clave_plantel) AS clave_plantel,
                    COALESCE(pl.nombre, 'Plantel EMS') AS nombre_plantel,
                    d.cedula_profesional,
                    d.especialidad,
                    CASE
                        WHEN ca.codigo_rol = 'DOC_EVAL'
                          OR EXISTS (SELECT 1 FROM usuario_roles ur WHERE ur.curp = d.curp AND ur.codigo_rol = 'DOC_EVAL' AND ur.activo = 1)
                          OR dcc.curp IS NOT NULL
                        THEN 1
                        ELSE 0
                    END AS es_evaluador_acreditado,
                    COALESCE(cc.nombre_cargo, 'Docente de Plantel') AS cargo_evento,
                    hd.codigo_estado AS estado_historial
                FROM docentes d
                INNER JOIN personas p ON d.curp = p.curp
                LEFT JOIN historial_docentes_plantel hd ON d.curp = hd.curp AND (hd.fecha_fin IS NULL OR hd.codigo_estado = 'ACT')
                LEFT JOIN planteles_medio_superior pl ON COALESCE(d.clave_plantel_adscripcion, hd.clave_plantel) = pl.clave_plantel
                LEFT JOIN cuentas_acceso ca ON d.curp = ca.curp
                LEFT JOIN det_convocatoria_comite dcc ON d.curp = dcc.curp AND dcc.es_activo = 1
                LEFT JOIN cat_cargos_comite cc ON dcc.cve_cargo_comite = cc.cve_cargo_comite
                WHERE (v_plantel = '' OR COALESCE(d.clave_plantel_adscripcion, hd.clave_plantel) = v_plantel)
                  AND (
                      CASE
                          WHEN v_plantel = '18DCT0100F' OR v_plantel LIKE '18DEMO%' THEN
                              (d.curp LIKE 'DEMO%' OR d.curp LIKE 'SBX%')
                              AND d.curp <> 'DOCD850101HNNXXX01'
                          ELSE
                              d.curp NOT LIKE 'DEMO%'
                              AND d.curp NOT LIKE 'SBX%'
                      END
                  )
                ORDER BY es_evaluador_acreditado DESC, nombre_completo ASC;
            END
        ");

        // 25 reactivos APRO (READEM01..25) + 5 reactivos REVI (READEM26..30) sin prefijo [DEMO]
        // Plantel 18DCT0100F, subsistema real de 18DCT0100F (UEMSTIS, siglas DGETI) para coherencia
        // con planteles_medio_superior, AsignadorExamenService y Pla125.
        $subDemo = (string) (DB::table('planteles_medio_superior')
            ->where('clave_plantel', '18DCT0100F')
            ->value('codigo_subsistema') ?? 'UEMSTIS');

        $reactivosDemo = [
            // MAT (APRO): READEM01..05 (READEM01 mantiene codigo_asignatura = 'MATEMATICAS' por Pla125!)
            [
                'clave' => 'READEM01', 'asig' => 'MATEMATICAS', 'autor' => 'DEMO010101HNNSDO05', 'estado' => 'APRO', 'dif' => 2,
                'plant' => 'Si 3x + 7 = 22, ¿cuál es el valor real de x?',
                'just'  => 'Al restar 7 en ambos miembros se obtiene 3x = 15, por lo que x = 5.',
                'ops'   => [['A', '5', 1], ['B', '3', 0], ['C', '7', 0], ['D', '15', 0]],
            ],
            [
                'clave' => 'READEM02', 'asig' => 'MAT_ALG', 'autor' => 'DEMO010101HNNSDO05', 'estado' => 'APRO', 'dif' => 2,
                'plant' => '¿Cuál es el conjunto solución de la ecuación cuadrática x² - 5x + 6 = 0?',
                'just'  => 'Factorizando (x - 2)(x - 3) = 0 se obtienen las raíces x = 2 y x = 3.',
                'ops'   => [['A', 'x = 1 y x = 6', 0], ['B', 'x = 2 y x = 3', 1], ['C', 'x = -2 y x = -3', 0], ['D', 'x = -1 y x = 6', 0]],
            ],
            [
                'clave' => 'READEM03', 'asig' => 'MAT_CAL', 'autor' => 'DEMO010101HNNSDO05', 'estado' => 'APRO', 'dif' => 3,
                'plant' => '¿Cuál es la derivada de la función f(x) = x³ - 4x + 9 respecto a x?',
                'just'  => 'Aplicando la regla de la potencia término a término: f\'(x) = 3x² - 4.',
                'ops'   => [['A', '3x² - 4', 1], ['B', 'x² - 4', 0], ['C', '3x² - 4x', 0], ['D', '3x² + 9', 0]],
            ],
            [
                'clave' => 'READEM04', 'asig' => 'MATEMATICAS', 'autor' => 'DEMO010101HNNSDO05', 'estado' => 'APRO', 'dif' => 2,
                'plant' => 'En un triángulo rectángulo con catetos de 6 cm y 8 cm, ¿cuánto mide la hipotenusa?',
                'just'  => 'Por el teorema de Pitágoras: h = √(6² + 8²) = √(36 + 64) = √100 = 10 cm.',
                'ops'   => [['A', '14 cm', 0], ['B', '12 cm', 0], ['C', '10 cm', 1], ['D', '48 cm', 0]],
            ],
            [
                'clave' => 'READEM05', 'asig' => 'MAT_ALG', 'autor' => 'DEMO010101HNNSDO05', 'estado' => 'APRO', 'dif' => 3,
                'plant' => 'Si una recta pasa por los puntos A(1, 2) y B(5, 10), ¿cuál es el valor de su pendiente?',
                'just'  => 'La pendiente m = (10 - 2) / (5 - 1) = 8 / 4 = 2.',
                'ops'   => [['A', '1/2', 0], ['B', '4', 0], ['C', '8', 0], ['D', '2', 1]],
            ],
            // FIS (APRO): READEM06..10
            [
                'clave' => 'READEM06', 'asig' => 'FIS_CIN', 'autor' => 'DEMO010101HNNSDO05', 'estado' => 'APRO', 'dif' => 2,
                'plant' => 'Un automóvil parte del reposo con aceleración constante de 2 m/s² durante 5 segundos. ¿Qué distancia recorre?',
                'just'  => 'Usando d = v0·t + (1/2)·a·t² = 0 + 0.5 · 2 · 25 = 25 metros.',
                'ops'   => [['A', '25 metros', 1], ['B', '10 metros', 0], ['C', '50 metros', 0], ['D', '15 metros', 0]],
            ],
            [
                'clave' => 'READEM07', 'asig' => 'FIS_TRA', 'autor' => 'DEMO010101HNNSDO05', 'estado' => 'APRO', 'dif' => 2,
                'plant' => 'Si se aplica una fuerza horizontal neta de 40 N para desplazar una caja 6 metros en la misma dirección, ¿cuál es el trabajo mecánico realizado?',
                'just'  => 'El trabajo mecánico es W = F · d = 40 N · 6 m = 240 J.',
                'ops'   => [['A', '46 Joules', 0], ['B', '240 Joules', 1], ['C', '120 Joules', 0], ['D', '6.67 Joules', 0]],
            ],
            [
                'clave' => 'READEM08', 'asig' => 'FIS_CIN', 'autor' => 'DEMO010101HNNSDO05', 'estado' => 'APRO', 'dif' => 2,
                'plant' => 'Un objeto de 4 kg experimenta una fuerza neta de 20 N. De acuerdo con la segunda ley de Newton, ¿cuál es su aceleración?',
                'just'  => 'De F = m · a se despeja a = F / m = 20 N / 4 kg = 5 m/s².',
                'ops'   => [['A', '80 m/s²', 0], ['B', '0.2 m/s²', 0], ['C', '5 m/s²', 1], ['D', '16 m/s²', 0]],
            ],
            [
                'clave' => 'READEM09', 'asig' => 'FIS_TRA', 'autor' => 'DEMO010101HNNSDO05', 'estado' => 'APRO', 'dif' => 3,
                'plant' => '¿Cuál es la energía cinética de un cuerpo de 2 kg que se desplaza a una rapidez constante de 6 m/s?',
                'just'  => 'Ec = (1/2) · m · v² = 0.5 · 2 · 36 = 36 Joules.',
                'ops'   => [['A', '12 Joules', 0], ['B', '72 Joules', 0], ['C', '18 Joules', 0], ['D', '36 Joules', 1]],
            ],
            [
                'clave' => 'READEM10', 'asig' => 'FIS_CIN', 'autor' => 'DEMO010101HNNSDO05', 'estado' => 'APRO', 'dif' => 3,
                'plant' => 'Por un conductor con resistencia de 12 Ω circula una corriente eléctrica de 2 A. ¿Cuál es la diferencia de potencial entre sus extremos?',
                'just'  => 'Por la ley de Ohm: V = I · R = 2 A · 12 Ω = 24 V.',
                'ops'   => [['A', '24 Volts', 1], ['B', '6 Volts', 0], ['C', '14 Volts', 0], ['D', '10 Volts', 0]],
            ],
            // QUI (APRO): READEM11..15
            [
                'clave' => 'READEM11', 'asig' => 'QUI_EST', 'autor' => 'DEMO010101HNNSDO05', 'estado' => 'APRO', 'dif' => 2,
                'plant' => '¿Qué tipo de enlace químico predomina en el cloruro de sodio (NaCl) sólido?',
                'just'  => 'El sodio (metal) cede un electrón al cloro (no metal), formando un enlace iónico.',
                'ops'   => [['A', 'Enlace iónico', 1], ['B', 'Enlace covalente no polar', 0], ['C', 'Enlace metálico puro', 0], ['D', 'Puente de hidrógeno', 0]],
            ],
            [
                'clave' => 'READEM12', 'asig' => 'QUI_EST', 'autor' => 'DEMO010101HNNSDO05', 'estado' => 'APRO', 'dif' => 2,
                'plant' => 'Una disolución acuosa a 25 °C con un valor de pH = 3 se clasifica químicamente como:',
                'just'  => 'Todo valor de pH menor que 7 indica predominio de iones hidronio, es decir, disolución ácida.',
                'ops'   => [['A', 'Neutra', 0], ['B', 'Ácida', 1], ['C', 'Básica o alcalina', 0], ['D', 'Anfótera saturada', 0]],
            ],
            [
                'clave' => 'READEM13', 'asig' => 'QUI_EST', 'autor' => 'DEMO010101HNNSDO05', 'estado' => 'APRO', 'dif' => 2,
                'plant' => '¿Cuál es el número de electrones que posee un átomo eléctricamente neutro de carbono (Z = 6)?',
                'just'  => 'En un átomo neutro el número de electrones es igual al número atómico Z = 6.',
                'ops'   => [['A', '12', 0], ['B', '4', 0], ['C', '6', 1], ['D', '8', 0]],
            ],
            [
                'clave' => 'READEM14', 'asig' => 'QUI_EST', 'autor' => 'DEMO010101HNNSDO05', 'estado' => 'APRO', 'dif' => 3,
                'plant' => '¿Cuál es la masa molar aproximada del agua (H₂O) considerando H = 1 g/mol y O = 16 g/mol?',
                'just'  => 'Masa molar = 2(1) + 16 = 18 g/mol.',
                'ops'   => [['A', '17 g/mol', 0], ['B', '20 g/mol', 0], ['C', '34 g/mol', 0], ['D', '18 g/mol', 1]],
            ],
            [
                'clave' => 'READEM15', 'asig' => 'QUI_EST', 'autor' => 'DEMO010101HNNSDO05', 'estado' => 'APRO', 'dif' => 3,
                'plant' => 'Al balancear la ecuación química H₂ + O₂ → H₂O con coeficientes enteros mínimos, ¿qué coeficiente corresponde al agua (H₂O)?',
                'just'  => 'La ecuación balanceada es 2 H₂ + O₂ → 2 H₂O.',
                'ops'   => [['A', '2', 1], ['B', '1', 0], ['C', '3', 0], ['D', '4', 0]],
            ],
            // BIO (APRO): READEM16..20
            [
                'clave' => 'READEM16', 'asig' => 'BIO_CEL', 'autor' => 'DEMO010101HNNSDO06', 'estado' => 'APRO', 'dif' => 2,
                'plant' => '¿Qué organelo celular eucariota es el principal responsable de producir ATP mediante la respiración celular aerobia?',
                'just'  => 'La mitocondria lleva a cabo el ciclo de Krebs y la fosforilación oxidativa para sintetizar ATP.',
                'ops'   => [['A', 'Mitocondria', 1], ['B', 'Lisosoma', 0], ['C', 'Ribosoma', 0], ['D', 'Aparato de Golgi', 0]],
            ],
            [
                'clave' => 'READEM17', 'asig' => 'BIO_CEL', 'autor' => 'DEMO010101HNNSDO06', 'estado' => 'APRO', 'dif' => 2,
                'plant' => 'En un ecosistema regional, ¿qué nivel trófico ocupan los organismos fotosintéticos como plantas y algas?',
                'just'  => 'Los organismos autótrofos fotosintéticos constituyen la base de la red trófica como productores primarios.',
                'ops'   => [['A', 'Consumidores secundarios', 0], ['B', 'Productores primarios', 1], ['C', 'Descomponedores finales', 0], ['D', 'Depredadores tope', 0]],
            ],
            [
                'clave' => 'READEM18', 'asig' => 'BIO_CEL', 'autor' => 'DEMO010101HNNSDO06', 'estado' => 'APRO', 'dif' => 2,
                'plant' => '¿En qué organelo de las células vegetales se realiza el proceso de la fotosíntesis?',
                'just'  => 'Los cloroplastos contienen clorofila en sus tilacoides para captar energía lumínica.',
                'ops'   => [['A', 'Núcleo celular', 0], ['B', 'Centriolo', 0], ['C', 'Cloroplasto', 1], ['D', 'Peroxisoma', 0]],
            ],
            [
                'clave' => 'READEM19', 'asig' => 'BIO_CEL', 'autor' => 'DEMO010101HNNSDO06', 'estado' => 'APRO', 'dif' => 3,
                'plant' => '¿Cuál es el tipo de división celular que produce dos células hijas genéticamente idénticas a la célula madre diploide?',
                'just'  => 'La mitosis conserva el número cromosómico y la identidad genética para crecimiento y reparación tisular.',
                'ops'   => [['A', 'Meiosis II', 0], ['B', 'Gametogénesis', 0], ['C', 'Esporulación haploide', 0], ['D', 'Mitosis', 1]],
            ],
            [
                'clave' => 'READEM20', 'asig' => 'BIO_CEL', 'autor' => 'DEMO010101HNNSDO06', 'estado' => 'APRO', 'dif' => 2,
                'plant' => '¿Qué biomolécula almacena y transmite la información genética hereditaria en las células vivas?',
                'just'  => 'El ácido desoxirribonucleico (ADN) codifica las instrucciones genéticas de los organismos.',
                'ops'   => [['A', 'Ácido desoxirribonucleico (ADN)', 1], ['B', 'Celulosa estructural', 0], ['C', 'Triglicérido neutro', 0], ['D', 'Glucógeno hepático', 0]],
            ],
            // ADM (APRO): READEM21..25
            [
                'clave' => 'READEM21', 'asig' => 'ADM_FUN', 'autor' => 'DEMO010101HNNSDO06', 'estado' => 'APRO', 'dif' => 2,
                'plant' => 'En contabilidad básica, ¿a qué equivale la ecuación patrimonial fundamental de una entidad económica?',
                'just'  => 'El balance general se sustenta en la igualdad Activo = Pasivo + Capital Contable.',
                'ops'   => [['A', 'Activo = Pasivo + Capital Contable', 1], ['B', 'Pasivo = Activo + Capital Contable', 0], ['C', 'Capital = Activo + Pasivo', 0], ['D', 'Utilidad = Activo - Pasivo', 0]],
            ],
            [
                'clave' => 'READEM22', 'asig' => 'ADM_FUN', 'autor' => 'DEMO010101HNNSDO06', 'estado' => 'APRO', 'dif' => 2,
                'plant' => '¿Cuál de las siguientes etapas del proceso administrativo consiste en establecer objetivos, metas y cursos de acción futuros?',
                'just'  => 'La planeación define con anticipación objetivos, estrategias, políticas y presupuestos.',
                'ops'   => [['A', 'Control correctivo', 0], ['B', 'Planeación', 1], ['C', 'Auditoría posterior', 0], ['D', 'Liquidación contable', 0]],
            ],
            [
                'clave' => 'READEM23', 'asig' => 'ADM_FUN', 'autor' => 'DEMO010101HNNSDO06', 'estado' => 'APRO', 'dif' => 2,
                'plant' => 'En análisis financiero, ¿qué representa el punto de equilibrio operativo de una empresa?',
                'just'  => 'Es el nivel de ventas donde los ingresos totales igualan a los costos totales, con utilidad operativa igual a cero.',
                'ops'   => [['A', 'El máximo endeudamiento bancario permitido', 0], ['B', 'El pago total de impuestos anuales', 0], ['C', 'El volumen de ventas donde ingresos totales igualan costos totales', 1], ['D', 'La rotación mínima de inventario anual', 0]],
            ],
            [
                'clave' => 'READEM24', 'asig' => 'ADM_FUN', 'autor' => 'DEMO010101HNNSDO06', 'estado' => 'APRO', 'dif' => 2,
                'plant' => '¿Qué estado financiero básico muestra los ingresos, costos y gastos de una organización durante un periodo determinado para conocer su utilidad neta?',
                'just'  => 'El Estado de Resultados resume el desempeño financiero de un periodo para determinar utilidad o pérdida.',
                'ops'   => [['A', 'Balanza de comprobación inicial', 0], ['B', 'Catálogo de cuentas', 0], ['C', 'Libro diario auxiliar', 0], ['D', 'Estado de Resultados', 1]],
            ],
            [
                'clave' => 'READEM25', 'asig' => 'ADM_FUN', 'autor' => 'DEMO010101HNNSDO06', 'estado' => 'APRO', 'dif' => 3,
                'plant' => 'En la ley de la demanda, manteniendo constantes los demás factores (ceteris paribus), cuando el precio de un bien normal disminuye:',
                'just'  => 'Existe una relación inversa entre precio y cantidad demandada: al bajar el precio, aumenta la cantidad demandada.',
                'ops'   => [['A', 'Aumenta la cantidad demandada', 1], ['B', 'Disminuye la cantidad demandada a cero', 0], ['C', 'La oferta desaparece de inmediato', 0], ['D', 'El costo fijo unitario se duplica', 0]],
            ],
            // 5 reactivos en estado 'REVI' (READEM26..30, 1 por eje) para probar reparto equitativo 1 a 1
            [
                'clave' => 'READEM26', 'asig' => 'MAT_ALG', 'autor' => 'DEMO010101HNNSDO05', 'estado' => 'REVI', 'dif' => 3,
                'plant' => 'Si log₂(x) = 5, ¿cuál es el valor numérico de x?',
                'just'  => 'Por definición de logaritmo: x = 2⁵ = 32.',
                'ops'   => [['A', '32', 1], ['B', '10', 0], ['C', '25', 0], ['D', '64', 0]],
            ],
            [
                'clave' => 'READEM27', 'asig' => 'FIS_CIN', 'autor' => 'DEMO010101HNNSDO05', 'estado' => 'REVI', 'dif' => 3,
                'plant' => 'Una onda periódica viaja con una frecuencia de 50 Hz y una longitud de onda de 4 m. ¿Cuál es su rapidez de propagación?',
                'just'  => 'La rapidez de onda es v = f · λ = 50 Hz · 4 m = 200 m/s.',
                'ops'   => [['A', '12.5 m/s', 0], ['B', '200 m/s', 1], ['C', '54 m/s', 0], ['D', '100 m/s', 0]],
            ],
            [
                'clave' => 'READEM28', 'asig' => 'QUI_EST', 'autor' => 'DEMO010101HNNSDO05', 'estado' => 'REVI', 'dif' => 3,
                'plant' => '¿Cuántos moles hay en 44 gramos de dióxido de carbono (CO₂), si su masa molar es 44 g/mol?',
                'just'  => 'n = m / M = 44 g / 44 g/mol = 1 mol.',
                'ops'   => [['A', '2 moles', 0], ['B', '0.5 moles', 0], ['C', '1 mol', 1], ['D', '4 moles', 0]],
            ],
            [
                'clave' => 'READEM29', 'asig' => 'BIO_CEL', 'autor' => 'DEMO010101HNNSDO06', 'estado' => 'REVI', 'dif' => 3,
                'plant' => '¿Cómo se denomina el proceso mediante el cual una población biológica desarrolla adaptaciones heredables favorables frente a presiones ambientales?',
                'just'  => 'La selección natural favorece la supervivencia y reproducción diferencial de individuos con rasgos ventajosos.',
                'ops'   => [['A', 'Fermentación láctica', 0], ['B', 'Ósmosis pasiva', 0], ['C', 'Plasmólisis celular', 0], ['D', 'Selección natural', 1]],
            ],
            [
                'clave' => 'READEM30', 'asig' => 'ADM_FUN', 'autor' => 'DEMO010101HNNSDO06', 'estado' => 'REVI', 'dif' => 3,
                'plant' => 'En planeación estratégica, ¿qué significan las siglas del análisis FODA utilizado para diagnosticar una organización?',
                'just'  => 'FODA evalúa factores internos (Fortalezas y Debilidades) y externos (Oportunidades y Amenazas).',
                'ops'   => [['A', 'Fortalezas, Oportunidades, Debilidades y Amenazas', 1], ['B', 'Finanzas, Operaciones, Demanda y Activos', 0], ['C', 'Factores Operativos de Dirección Administrativa', 0], ['D', 'Flujo Operativo de Deuda Anual', 0]],
            ],
        ];

        foreach ($reactivosDemo as $rd) {
            DB::statement("
                INSERT INTO reactivos (
                    clave_reactivo, codigo_asignatura, curp_autor, clave_plantel_autor, codigo_subsistema_autor,
                    planteamiento, ruta_imagen, justificacion, nivel_dificultad, codigo_tipo_pregunta,
                    codigo_estado, requiere_evidencia, fecha_creacion, fecha_aprobacion
                ) VALUES (
                    ?, ?, ?, '18DCT0100F', ?,
                    ?, NULL, ?, ?, 'OPC_UNI',
                    ?, 0, NOW(), ?
                )
                ON DUPLICATE KEY UPDATE
                    codigo_asignatura = VALUES(codigo_asignatura),
                    curp_autor = VALUES(curp_autor),
                    clave_plantel_autor = VALUES(clave_plantel_autor),
                    codigo_subsistema_autor = VALUES(codigo_subsistema_autor),
                    planteamiento = VALUES(planteamiento),
                    justificacion = VALUES(justificacion),
                    nivel_dificultad = VALUES(nivel_dificultad),
                    codigo_tipo_pregunta = 'OPC_UNI',
                    codigo_estado = VALUES(codigo_estado),
                    fecha_aprobacion = VALUES(fecha_aprobacion)
            ", [
                $rd['clave'],
                $rd['asig'],
                $rd['autor'],
                $subDemo,
                $rd['plant'],
                $rd['just'],
                $rd['dif'],
                $rd['estado'],
                $rd['estado'] === 'APRO' ? now()->format('Y-m-d H:i:s') : null,
            ]);

            foreach ($rd['ops'] as [$letra, $texto, $esCorrecta]) {
                DB::statement("
                    INSERT INTO opciones_respuesta (clave_reactivo, letra_opcion, texto_opcion, ruta_imagen, es_correcta)
                    VALUES (?, ?, ?, NULL, ?)
                    ON DUPLICATE KEY UPDATE
                        texto_opcion = VALUES(texto_opcion),
                        es_correcta = VALUES(es_correcta)
                ", [$rd['clave'], $letra, $texto, $esCorrecta]);
            }
        }

        // Limpiar prefijo [DEMO] de reactivos_psicometricos (IQDEM* / VOCDEM*)
        DB::statement("
            UPDATE reactivos_psicometricos
            SET planteamiento = TRIM(REGEXP_REPLACE(planteamiento, '^\\\\[DEMO\\\\]\\\\s*', ''))
            WHERE clave_reactivo_psi LIKE 'IQDEM%'
               OR clave_reactivo_psi LIKE 'VOCDEM%'
               OR planteamiento LIKE '[DEMO]%'
        ");

        // =====================================================================
        // 3. BARRERA BD MONOEJE EN sp_asignar_reactivo_examen (REQ #8)
        // =====================================================================
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_asignar_reactivo_examen');
        DB::unprepared("
            CREATE PROCEDURE sp_asignar_reactivo_examen(
                IN p_folio_examen VARCHAR(30),
                IN p_clave_reactivo VARCHAR(25),
                IN p_orden SMALLINT,
                IN p_puntaje_valor DECIMAL(5, 2)
            )
            BEGIN
                DECLARE v_curp_alumno CHAR(18) DEFAULT NULL;
                DECLARE v_plantel_alumno VARCHAR(30) DEFAULT NULL;
                DECLARE v_eje_examen VARCHAR(20) DEFAULT NULL;
                DECLARE v_sub_alumno VARCHAR(50) DEFAULT NULL;
                DECLARE v_siglas_alumno VARCHAR(50) DEFAULT '';

                DECLARE v_estado_reactivo VARCHAR(15) DEFAULT NULL;
                DECLARE v_plantel_autor VARCHAR(30) DEFAULT NULL;
                DECLARE v_sub_autor VARCHAR(50) DEFAULT NULL;
                DECLARE v_siglas_autor VARCHAR(50) DEFAULT '';
                DECLARE v_curp_autor CHAR(18) DEFAULT NULL;
                DECLARE v_eje_reactivo VARCHAR(20) DEFAULT NULL;

                DECLARE v_es_sandbox TINYINT(1) DEFAULT 0;
                DECLARE v_es_reactivo_sandbox TINYINT(1) DEFAULT 0;
                DECLARE v_not_found TINYINT(1) DEFAULT 0;

                DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_not_found = 1;

                SELECT
                    eh.curp,
                    eh.clave_plantel,
                    eh.codigo_eje,
                    pms.codigo_subsistema,
                    COALESCE(cs_p.siglas, '')
                INTO
                    v_curp_alumno,
                    v_plantel_alumno,
                    v_eje_examen,
                    v_sub_alumno,
                    v_siglas_alumno
                FROM examenes_hechos eh
                LEFT JOIN planteles_medio_superior pms ON pms.clave_plantel = eh.clave_plantel
                LEFT JOIN cat_subsistemas cs_p ON cs_p.cve_subsistema = pms.codigo_subsistema
                WHERE eh.folio_examen = p_folio_examen
                LIMIT 1;

                IF v_curp_alumno IS NULL THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'El examen indicado no existe en la capa 5FN.';
                END IF;

                SET v_not_found = 0;
                SELECT
                    r.codigo_estado,
                    r.clave_plantel_autor,
                    r.codigo_subsistema_autor,
                    COALESCE(cs_r.siglas, ''),
                    r.curp_autor,
                    a.codigo_eje
                INTO
                    v_estado_reactivo,
                    v_plantel_autor,
                    v_sub_autor,
                    v_siglas_autor,
                    v_curp_autor,
                    v_eje_reactivo
                FROM reactivos r
                LEFT JOIN asignaturas a ON a.codigo_asignatura = r.codigo_asignatura
                LEFT JOIN cat_subsistemas cs_r ON cs_r.cve_subsistema = r.codigo_subsistema_autor
                WHERE r.clave_reactivo = p_clave_reactivo
                LIMIT 1;

                IF v_estado_reactivo IS NULL THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'El reactivo indicado no existe en el banco.';
                END IF;

                -- 1) Estado aprobado obligatorio
                IF UPPER(TRIM(v_estado_reactivo)) <> 'APRO' THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = '[422] Solo se pueden asignar reactivos aprobados (APRO) a un examen.';
                END IF;

                -- 2) Aislamiento monoeje estricto: asignaturas.codigo_eje = examenes_hechos.codigo_eje
                IF v_eje_reactivo IS NULL OR UPPER(TRIM(v_eje_reactivo)) <> UPPER(TRIM(COALESCE(v_eje_examen, ''))) THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = '[422] Violación de aislamiento monoeje: el reactivo pertenece a un eje temático distinto al del examen.';
                END IF;

                -- 3) Segmentación por subsistema (exacto, transversal 'TRANS' o siglas institucionales equivalentes p. ej. UEMSTIS/DGETI)
                IF v_sub_alumno IS NOT NULL AND TRIM(v_sub_alumno) <> '' THEN
                    IF UPPER(TRIM(COALESCE(v_sub_autor, ''))) NOT IN (UPPER(TRIM(v_sub_alumno)), 'TRANS')
                       AND NOT (
                           v_siglas_alumno <> ''
                           AND v_siglas_autor <> ''
                           AND UPPER(TRIM(v_siglas_alumno)) = UPPER(TRIM(v_siglas_autor))
                       ) THEN
                        SIGNAL SQLSTATE '45000'
                            SET MESSAGE_TEXT = '[422] Violación de segmentación por subsistema: el reactivo no corresponde al subsistema del alumno.';
                    END IF;
                END IF;

                -- 4) Detección estricta Sandbox (DEMO%/SBX%/sandbox_registros_temporales — NUNCA TEST%)
                SET v_es_sandbox = IF(
                    UPPER(TRIM(v_curp_alumno)) LIKE 'DEMO%'
                    OR UPPER(TRIM(v_curp_alumno)) LIKE 'SBX%'
                    OR EXISTS (
                        SELECT 1
                        FROM sandbox_registros_temporales srt
                        WHERE srt.clave_registro = v_curp_alumno
                    ),
                    1,
                    0
                );

                SET v_es_reactivo_sandbox = IF(
                    UPPER(TRIM(p_clave_reactivo)) LIKE 'READEM%'
                    OR UPPER(TRIM(p_clave_reactivo)) LIKE 'REASBX%'
                    OR UPPER(TRIM(COALESCE(v_curp_autor, ''))) LIKE 'DEMO%'
                    OR UPPER(TRIM(COALESCE(v_curp_autor, ''))) LIKE 'SBX%'
                    OR EXISTS (
                        SELECT 1
                        FROM sandbox_registros_temporales srt2
                        WHERE srt2.tipo_entidad = 'REACTIVO_STEM'
                          AND srt2.clave_registro = p_clave_reactivo
                    ),
                    1,
                    0
                );

                IF v_es_sandbox = 1 THEN
                    IF v_es_reactivo_sandbox = 0 THEN
                        SIGNAL SQLSTATE '45000'
                            SET MESSAGE_TEXT = '[403] Aislamiento Sandbox: un examen de demostración solo admite reactivos del banco Sandbox.';
                    END IF;
                ELSE
                    IF UPPER(TRIM(p_clave_reactivo)) LIKE 'READEM%'
                       OR UPPER(TRIM(p_clave_reactivo)) LIKE 'REASBX%'
                       OR UPPER(TRIM(COALESCE(v_curp_autor, ''))) LIKE 'DEMO%'
                       OR UPPER(TRIM(COALESCE(v_curp_autor, ''))) LIKE 'SBX%' THEN
                        SIGNAL SQLSTATE '45000'
                            SET MESSAGE_TEXT = '[403] Aislamiento de producción: no se pueden asignar reactivos Sandbox a exámenes oficiales.';
                    END IF;

                    IF v_plantel_autor IS NULL
                       OR TRIM(v_plantel_autor) = ''
                       OR UPPER(TRIM(v_plantel_autor)) = UPPER(TRIM(COALESCE(v_plantel_alumno, ''))) THEN
                        SIGNAL SQLSTATE '45000'
                            SET MESSAGE_TEXT = '[403] Violación de la Regla de Exclusión por Plantel: el reactivo pertenece al mismo plantel del alumno.';
                    END IF;
                END IF;

                INSERT INTO examenes_reactivos (folio_examen, clave_reactivo, orden_presentacion, ponderacion)
                VALUES (p_folio_examen, p_clave_reactivo, COALESCE(p_orden, 1), p_puntaje_valor)
                ON DUPLICATE KEY UPDATE
                    orden_presentacion = VALUES(orden_presentacion),
                    ponderacion = VALUES(ponderacion);

                SELECT folio_examen, clave_reactivo, orden_presentacion, ponderacion
                FROM examenes_reactivos
                WHERE folio_examen = p_folio_examen AND clave_reactivo = p_clave_reactivo;
            END
        ");

        // =====================================================================
        // 4. CONTINGENCIAS 5FN + 3 ESTADOS + TRIGGER AFTER UPDATE ATÓMICO (REQ #4)
        // =====================================================================
        DB::statement("
            INSERT IGNORE INTO cat_estado_reprogramacion (codigo_estado, nombre, activo) VALUES
                ('SOLICITADA', 'Solicitud Registrada', 1),
                ('EN_REVISION', 'En Revisión por Comité', 1),
                ('APROBADA', 'Reprogramación Autorizada', 1),
                ('RECHAZADA', 'Solicitud Rechazada', 1)
        ");

        DB::statement("
            CREATE TABLE IF NOT EXISTS cat_tipo_contingencia (
                codigo_tipo_contingencia VARCHAR(24) NOT NULL,
                nombre VARCHAR(100) NOT NULL,
                descripcion VARCHAR(255) NULL,
                orden TINYINT UNSIGNED NOT NULL DEFAULT 1,
                activo TINYINT(1) NOT NULL DEFAULT 1,
                PRIMARY KEY (codigo_tipo_contingencia)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        DB::statement("
            INSERT INTO cat_tipo_contingencia (codigo_tipo_contingencia, nombre, descripcion, orden, activo) VALUES
                ('FALLA_ELECTRICA', 'Falla de Energía Eléctrica', 'Interrupción o variación crítica del suministro eléctrico en las instalaciones del plantel.', 1, 1),
                ('FALLA_INTERNET', 'Falla de Conectividad / Internet', 'Caída del enlace de internet institucional o inestabilidad severa de red.', 2, 1),
                ('CLIMA_EXTREMO', 'Contingencia Climatológica', 'Lluvia intensa, tormenta eléctrica, huracán o fenómeno meteorológico que impide la aplicación.', 3, 1),
                ('EMERGENCIA_SANITARIA', 'Emergencia Sanitaria o Protección Civil', 'Suspensión preventiva dictada por autoridades sanitarias o de protección civil.', 4, 1),
                ('INFRAESTRUCTURA', 'Incidencia de Infraestructura / Cómputo', 'Falla de laboratorio de cómputo, equipo local o daño físico en las instalaciones.', 5, 1),
                ('EVENTO_INSTITUCIONAL', 'Evento Institucional Oficial', 'Actividad oficial escolar o académica impostergable previamente documentada.', 6, 1),
                ('OTRA_CONTINGENCIA', 'Otra Contingencia Documentada', 'Causa extraordinaria distinta debidamente sustentada en el desglose y evidencia.', 7, 1)
            ON DUPLICATE KEY UPDATE
                nombre = VALUES(nombre),
                descripcion = VALUES(descripcion),
                orden = VALUES(orden),
                activo = 1
        ");

        DB::statement("
            CREATE TABLE IF NOT EXISTS reprogramacion_tipo_contingencia (
                codigo_reprogramacion VARCHAR(50) NOT NULL,
                codigo_tipo_contingencia VARCHAR(24) NOT NULL,
                fecha_registro DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (codigo_reprogramacion, codigo_tipo_contingencia),
                KEY idx_rtc_tipo (codigo_tipo_contingencia),
                CONSTRAINT fk_rtc_reprog FOREIGN KEY (codigo_reprogramacion) REFERENCES reprogramacion_ventana (codigo_reprogramacion) ON DELETE CASCADE ON UPDATE CASCADE,
                CONSTRAINT fk_rtc_tipo FOREIGN KEY (codigo_tipo_contingencia) REFERENCES cat_tipo_contingencia (codigo_tipo_contingencia) ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        DB::statement("
            CREATE TABLE IF NOT EXISTS reprogramacion_eje_afectado (
                codigo_reprogramacion VARCHAR(50) NOT NULL,
                codigo_eje VARCHAR(20) NOT NULL,
                fecha_registro DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (codigo_reprogramacion, codigo_eje),
                KEY idx_rea_eje (codigo_eje),
                CONSTRAINT fk_rea_reprog FOREIGN KEY (codigo_reprogramacion) REFERENCES reprogramacion_ventana (codigo_reprogramacion) ON DELETE CASCADE ON UPDATE CASCADE,
                CONSTRAINT fk_rea_eje FOREIGN KEY (codigo_eje) REFERENCES cat_ejes_conocimiento (codigo_eje) ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        DB::statement("
            CREATE TABLE IF NOT EXISTS historial_reprogramacion_ventana (
                codigo_historial VARCHAR(64) NOT NULL,
                codigo_reprogramacion VARCHAR(50) NOT NULL,
                estado_anterior VARCHAR(20) NULL,
                estado_nuevo VARCHAR(20) NOT NULL,
                fecha_ventana_anterior DATETIME NULL,
                fecha_ventana_nueva DATETIME NULL,
                examenes_actualizados INT UNSIGNED NOT NULL DEFAULT 0,
                curp_actor CHAR(18) NULL,
                observaciones TEXT NULL,
                fecha_evento DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (codigo_historial),
                KEY idx_hrv_reprog_fecha (codigo_reprogramacion, fecha_evento),
                KEY fk_hrv_estado_nuevo (estado_nuevo),
                CONSTRAINT fk_hrv_reprog FOREIGN KEY (codigo_reprogramacion) REFERENCES reprogramacion_ventana (codigo_reprogramacion) ON DELETE CASCADE ON UPDATE CASCADE,
                CONSTRAINT fk_hrv_estado_nuevo FOREIGN KEY (estado_nuevo) REFERENCES cat_estado_reprogramacion (codigo_estado) ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // Extensión idempotente de reprogramacion_ventana
        $colsReprog = [
            'codigo_convocatoria'    => 'ALTER TABLE reprogramacion_ventana ADD COLUMN codigo_convocatoria VARCHAR(20) NULL AFTER codigo_reprogramacion',
            'curp_solicitante'       => 'ALTER TABLE reprogramacion_ventana ADD COLUMN curp_solicitante CHAR(18) NULL AFTER curp_alumno',
            'fecha_incidencia'       => 'ALTER TABLE reprogramacion_ventana ADD COLUMN fecha_incidencia DATETIME NULL AFTER fecha_solicitud',
            'fecha_propuesta_inicio' => 'ALTER TABLE reprogramacion_ventana ADD COLUMN fecha_propuesta_inicio DATETIME NULL AFTER fecha_incidencia',
            'fecha_propuesta_fin'    => 'ALTER TABLE reprogramacion_ventana ADD COLUMN fecha_propuesta_fin DATETIME NULL AFTER fecha_propuesta_inicio',
            'desglose_afectacion'    => 'ALTER TABLE reprogramacion_ventana ADD COLUMN desglose_afectacion TEXT NULL AFTER motivo_solicitud',
        ];
        foreach ($colsReprog as $col => $ddl) {
            $existe = DB::selectOne("
                SELECT 1 AS existe FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'reprogramacion_ventana' AND COLUMN_NAME = ?
                LIMIT 1
            ", [$col]);
            if (! $existe) {
                DB::statement($ddl);
            }
        }

        // Backfill codigo_convocatoria donde sea NULL
        $convActiva = (string) (DB::table('convocatorias')
            ->where('activo', 1)
            ->orderByDesc('anio')
            ->value('codigo_convocatoria') ?? 'CONV2027');

        DB::statement("
            UPDATE reprogramacion_ventana
            SET codigo_convocatoria = ?
            WHERE codigo_convocatoria IS NULL OR TRIM(codigo_convocatoria) = ''
        ", [$convActiva]);

        // Extensión idempotente de reprogramacion_evidencia
        $colsEvid = [
            'nombre_original' => 'ALTER TABLE reprogramacion_evidencia ADD COLUMN nombre_original VARCHAR(180) NULL AFTER descripcion_evidencia',
            'mime_type'       => 'ALTER TABLE reprogramacion_evidencia ADD COLUMN mime_type VARCHAR(80) NULL AFTER nombre_original',
            'tamano_bytes'    => 'ALTER TABLE reprogramacion_evidencia ADD COLUMN tamano_bytes INT UNSIGNED NULL AFTER mime_type',
            'curp_subio'      => 'ALTER TABLE reprogramacion_evidencia ADD COLUMN curp_subio CHAR(18) NULL AFTER tamano_bytes',
        ];
        foreach ($colsEvid as $col => $ddl) {
            $existe = DB::selectOne("
                SELECT 1 AS existe FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'reprogramacion_evidencia' AND COLUMN_NAME = ?
                LIMIT 1
            ", [$col]);
            if (! $existe) {
                DB::statement($ddl);
            }
        }

        // Deduplicar plantel_ventana_eje si existieran duplicados y asegurar UNIQUE KEY uq_pve_conv_plantel_eje
        DB::statement("
            DELETE p1 FROM plantel_ventana_eje p1
            INNER JOIN plantel_ventana_eje p2
                ON p1.codigo_convocatoria = p2.codigo_convocatoria
               AND p1.clave_plantel = p2.clave_plantel
               AND p1.codigo_eje = p2.codigo_eje
               AND p1.codigo_ventana_eje < p2.codigo_ventana_eje
        ");

        $hasUqPve = DB::selectOne("
            SELECT 1 AS existe FROM information_schema.STATISTICS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'plantel_ventana_eje'
              AND INDEX_NAME = 'uq_pve_conv_plantel_eje'
            LIMIT 1
        ");
        if (! $hasUqPve) {
            DB::statement("ALTER TABLE plantel_ventana_eje ADD UNIQUE KEY uq_pve_conv_plantel_eje (codigo_convocatoria, clave_plantel, codigo_eje)");
        }

        // Índice en examenes_hechos(clave_plantel, codigo_eje, codigo_estado)
        $hasIdxEh = DB::selectOne("
            SELECT 1 AS existe FROM information_schema.STATISTICS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'examenes_hechos'
              AND INDEX_NAME = 'idx_eh_plantel_eje_estado'
            LIMIT 1
        ");
        if (! $hasIdxEh) {
            DB::statement("ALTER TABLE examenes_hechos ADD INDEX idx_eh_plantel_eje_estado (clave_plantel, codigo_eje, codigo_estado)");
        }

        // Vistas de contingencias (SINGULAR vw_reprogramaciones_ventana!)
        DB::unprepared('DROP VIEW IF EXISTS vw_cat_tipos_contingencia');
        DB::unprepared("
            CREATE VIEW vw_cat_tipos_contingencia AS
            SELECT
                codigo_tipo_contingencia,
                nombre,
                descripcion,
                orden,
                activo
            FROM cat_tipo_contingencia
            WHERE activo = 1
            ORDER BY orden ASC, nombre ASC
        ");

        DB::unprepared('DROP VIEW IF EXISTS vw_reprogramaciones_ventana');
        DB::unprepared("
            CREATE VIEW vw_reprogramaciones_ventana AS
            SELECT
                rv.codigo_reprogramacion,
                rv.curp_alumno,
                CASE
                    WHEN rv.curp_alumno IS NOT NULL THEN CONCAT_WS(' ', p.nombre, p.primer_apellido, p.segundo_apellido)
                    ELSE CONCAT('Contingencia Institucional — Plantel ', COALESCE(pm.nombre, rv.clave_plantel, 'EMS'))
                END AS nombre_alumno,
                COALESCE(rv.clave_plantel, ap.clave_plantel_actual) AS clave_plantel,
                COALESCE(pm.nombre, rv.clave_plantel) AS nombre_plantel,
                rv.codigo_eje,
                COALESCE(ej.nombre, rv.codigo_eje, 'TODOS LOS EJES') AS nombre_eje,
                rv.folio_examen,
                rv.codigo_fase,
                rv.folio_telefonico,
                rv.motivo_solicitud,
                rv.codigo_estado,
                COALESCE(ce.nombre, rv.codigo_estado) AS nombre_estado,
                rv.fecha_solicitud,
                rv.fecha_nueva_asignada,
                rv.curp_aprobador,
                rv.observaciones_aprobador,
                rv.codigo_convocatoria,
                rv.curp_solicitante,
                TRIM(CONCAT_WS(' ', ps.nombre, ps.primer_apellido, ps.segundo_apellido)) AS nombre_solicitante,
                TRIM(CONCAT_WS(' ', pa.nombre, pa.primer_apellido, pa.segundo_apellido)) AS nombre_aprobador,
                rv.fecha_incidencia,
                rv.fecha_propuesta_inicio,
                rv.fecha_propuesta_fin,
                rv.desglose_afectacion,
                (
                    SELECT GROUP_CONCAT(tc.nombre ORDER BY tc.orden SEPARATOR ', ')
                    FROM reprogramacion_tipo_contingencia rtc
                    INNER JOIN cat_tipo_contingencia tc ON tc.codigo_tipo_contingencia = rtc.codigo_tipo_contingencia
                    WHERE rtc.codigo_reprogramacion = rv.codigo_reprogramacion
                ) AS tipos_contingencia_nombres,
                (
                    SELECT GROUP_CONCAT(rtc.codigo_tipo_contingencia ORDER BY rtc.codigo_tipo_contingencia SEPARATOR ',')
                    FROM reprogramacion_tipo_contingencia rtc
                    WHERE rtc.codigo_reprogramacion = rv.codigo_reprogramacion
                ) AS tipos_contingencia_codigos,
                (
                    SELECT GROUP_CONCAT(ce2.nombre ORDER BY ce2.nombre SEPARATOR ', ')
                    FROM reprogramacion_eje_afectado rea
                    INNER JOIN cat_ejes_conocimiento ce2 ON ce2.codigo_eje = rea.codigo_eje
                    WHERE rea.codigo_reprogramacion = rv.codigo_reprogramacion
                ) AS ejes_afectados_nombres,
                (
                    SELECT COUNT(*)
                    FROM reprogramacion_evidencia rev
                    WHERE rev.codigo_reprogramacion = rv.codigo_reprogramacion
                ) AS total_evidencias,
                (
                    SELECT COUNT(*)
                    FROM historial_reprogramacion_ventana hrv
                    WHERE hrv.codigo_reprogramacion = rv.codigo_reprogramacion
                ) AS total_eventos_historial,
                CASE
                    WHEN rv.curp_alumno LIKE 'DEMO%'
                      OR rv.curp_alumno LIKE 'SBX%'
                      OR rv.curp_solicitante LIKE 'DEMO%'
                      OR rv.curp_solicitante LIKE 'SBX%'
                      OR COALESCE(rv.clave_plantel, ap.clave_plantel_actual) = '18DCT0100F'
                      OR COALESCE(rv.clave_plantel, ap.clave_plantel_actual) LIKE '18DEMO%'
                    THEN 1 ELSE 0
                END AS es_sandbox
            FROM reprogramacion_ventana rv
            LEFT JOIN personas p ON p.curp = rv.curp_alumno
            LEFT JOIN vw_alumnos_perfil ap ON ap.curp = rv.curp_alumno
            LEFT JOIN planteles_medio_superior pm ON pm.clave_plantel = COALESCE(rv.clave_plantel, ap.clave_plantel_actual)
            LEFT JOIN cat_ejes_conocimiento ej ON ej.codigo_eje = rv.codigo_eje
            LEFT JOIN cat_estado_reprogramacion ce ON ce.codigo_estado = rv.codigo_estado
            LEFT JOIN personas ps ON ps.curp = rv.curp_solicitante
            LEFT JOIN personas pa ON pa.curp = rv.curp_aprobador
            ORDER BY rv.fecha_solicitud DESC
        ");

        DB::unprepared('DROP VIEW IF EXISTS vw_reprogramacion_evidencias');
        DB::unprepared("
            CREATE VIEW vw_reprogramacion_evidencias AS
            SELECT
                re.codigo_evidencia,
                re.codigo_reprogramacion,
                rv.clave_plantel,
                rv.curp_alumno,
                rv.curp_solicitante,
                re.ruta_archivo_evidencia,
                re.descripcion_evidencia,
                re.nombre_original,
                re.mime_type,
                re.tamano_bytes,
                re.curp_subio,
                TRIM(CONCAT_WS(' ', p.nombre, p.primer_apellido, p.segundo_apellido)) AS nombre_subio,
                re.fecha_subida
            FROM reprogramacion_evidencia re
            INNER JOIN reprogramacion_ventana rv ON rv.codigo_reprogramacion = re.codigo_reprogramacion
            LEFT JOIN personas p ON p.curp = re.curp_subio
            ORDER BY re.fecha_subida DESC
        ");

        DB::unprepared('DROP VIEW IF EXISTS vw_historial_reprogramaciones');
        DB::unprepared("
            CREATE VIEW vw_historial_reprogramaciones AS
            SELECT
                h.codigo_historial,
                h.codigo_reprogramacion,
                rv.clave_plantel,
                rv.codigo_eje,
                h.estado_anterior,
                COALESCE(cea.nombre, h.estado_anterior) AS nombre_estado_anterior,
                h.estado_nuevo,
                COALESCE(cen.nombre, h.estado_nuevo) AS nombre_estado_nuevo,
                h.fecha_ventana_anterior,
                h.fecha_ventana_nueva,
                h.examenes_actualizados,
                h.curp_actor,
                TRIM(CONCAT_WS(' ', p.nombre, p.primer_apellido, p.segundo_apellido)) AS nombre_actor,
                h.observaciones,
                h.fecha_evento
            FROM historial_reprogramacion_ventana h
            INNER JOIN reprogramacion_ventana rv ON rv.codigo_reprogramacion = h.codigo_reprogramacion
            LEFT JOIN cat_estado_reprogramacion cea ON cea.codigo_estado = h.estado_anterior
            LEFT JOIN cat_estado_reprogramacion cen ON cen.codigo_estado = h.estado_nuevo
            LEFT JOIN personas p ON p.curp = h.curp_actor
            ORDER BY h.fecha_evento DESC, h.codigo_historial DESC
        ");

        DB::unprepared('DROP VIEW IF EXISTS vw_reprogramacion_tipos');
        DB::unprepared("
            CREATE VIEW vw_reprogramacion_tipos AS
            SELECT
                rtc.codigo_reprogramacion,
                rtc.codigo_tipo_contingencia,
                tc.nombre AS nombre_tipo_contingencia,
                tc.descripcion,
                rtc.fecha_registro
            FROM reprogramacion_tipo_contingencia rtc
            INNER JOIN cat_tipo_contingencia tc ON tc.codigo_tipo_contingencia = rtc.codigo_tipo_contingencia
            ORDER BY tc.orden ASC, tc.nombre ASC
        ");

        DB::unprepared('DROP VIEW IF EXISTS vw_reprogramacion_ejes');
        DB::unprepared("
            CREATE VIEW vw_reprogramacion_ejes AS
            SELECT
                rea.codigo_reprogramacion,
                rea.codigo_eje,
                ce.nombre AS nombre_eje,
                rea.fecha_registro
            FROM reprogramacion_eje_afectado rea
            INNER JOIN cat_ejes_conocimiento ce ON ce.codigo_eje = rea.codigo_eje
            ORDER BY ce.nombre ASC
        ");

        // Trigger AFTER UPDATE atómico en MariaDB para sincronización de fechas + bitácora histórica
        DB::unprepared('DROP TRIGGER IF EXISTS trg_reprogramacion_ventana_au_sync_fechas');
        DB::unprepared("
            CREATE TRIGGER trg_reprogramacion_ventana_au_sync_fechas
            AFTER UPDATE ON reprogramacion_ventana
            FOR EACH ROW
            BEGIN
                DECLARE v_conv VARCHAR(20) DEFAULT NULL;
                DECLARE v_inicio DATETIME DEFAULT NULL;
                DECLARE v_fin DATETIME DEFAULT NULL;
                DECLARE v_fecha_anterior DATETIME DEFAULT NULL;
                DECLARE v_total_ex INT UNSIGNED DEFAULT 0;
                DECLARE v_es_demo TINYINT(1) DEFAULT 0;
                DECLARE v_eje VARCHAR(20) DEFAULT NULL;
                DECLARE v_cod_pve VARCHAR(50) DEFAULT NULL;
                DECLARE v_cod_hist VARCHAR(64) DEFAULT NULL;
                DECLARE v_done TINYINT(1) DEFAULT 0;

                DECLARE cur_ejes CURSOR FOR
                    SELECT eje_cod
                    FROM (
                        SELECT rea.codigo_eje AS eje_cod
                        FROM reprogramacion_eje_afectado rea
                        WHERE rea.codigo_reprogramacion = NEW.codigo_reprogramacion
                        UNION
                        SELECT ce.codigo_eje AS eje_cod
                        FROM cat_ejes_conocimiento ce
                        WHERE ce.activo = 1
                          AND ce.codigo_eje IN ('MAT', 'FIS', 'QUI', 'BIO', 'ADM')
                          AND NOT EXISTS (
                              SELECT 1 FROM reprogramacion_eje_afectado rea2
                              WHERE rea2.codigo_reprogramacion = NEW.codigo_reprogramacion
                          )
                          AND (
                              NEW.codigo_eje IS NULL
                              OR TRIM(NEW.codigo_eje) = ''
                              OR UPPER(TRIM(NEW.codigo_eje)) = 'TODOS'
                          )
                        UNION
                        SELECT UPPER(TRIM(NEW.codigo_eje)) AS eje_cod
                        FROM DUAL
                        WHERE NOT EXISTS (
                              SELECT 1 FROM reprogramacion_eje_afectado rea3
                              WHERE rea3.codigo_reprogramacion = NEW.codigo_reprogramacion
                          )
                          AND NEW.codigo_eje IS NOT NULL
                          AND TRIM(NEW.codigo_eje) <> ''
                          AND UPPER(TRIM(NEW.codigo_eje)) <> 'TODOS'
                    ) ejes_resueltos;

                DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_done = 1;

                IF OLD.codigo_estado <> NEW.codigo_estado
                   AND OLD.codigo_estado NOT IN ('APROBADA', 'RECHAZADA') THEN

                    IF NEW.codigo_estado = 'APROBADA' THEN
                        SET v_conv = NULLIF(UPPER(TRIM(COALESCE(NEW.codigo_convocatoria, ''))), '');
                        IF v_conv IS NULL THEN
                            SET v_conv = (
                                SELECT codigo_convocatoria
                                FROM convocatorias
                                WHERE activo = 1
                                ORDER BY anio DESC
                                LIMIT 1
                            );
                        END IF;
                        IF v_conv IS NULL THEN
                            SET v_conv = 'CONV2027';
                        END IF;

                        SET v_inicio = COALESCE(NEW.fecha_nueva_asignada, NEW.fecha_propuesta_inicio, NOW());
                        SET v_fin = COALESCE(NEW.fecha_propuesta_fin, DATE_ADD(v_inicio, INTERVAL 48 HOUR));
                        IF v_fin <= v_inicio THEN
                            SET v_fin = DATE_ADD(v_inicio, INTERVAL 48 HOUR);
                        END IF;

                        -- Rama 1: Individual (folio_examen o curp_alumno no nulo -> NUNCA modifica plantel_ventana_eje)
                        IF (NEW.folio_examen IS NOT NULL AND TRIM(NEW.folio_examen) <> '')
                           OR (NEW.curp_alumno IS NOT NULL AND TRIM(NEW.curp_alumno) <> '') THEN

                            IF NEW.folio_examen IS NOT NULL AND TRIM(NEW.folio_examen) <> '' THEN
                                SET v_fecha_anterior = (
                                    SELECT fecha_programada
                                    FROM examenes_hechos
                                    WHERE folio_examen = NEW.folio_examen
                                    LIMIT 1
                                );

                                UPDATE examenes_hechos
                                SET fecha_programada = v_inicio
                                WHERE folio_examen = NEW.folio_examen
                                  AND codigo_estado = 'PROG';

                                SET v_total_ex = v_total_ex + ROW_COUNT();
                            ELSE
                                SET v_fecha_anterior = (
                                    SELECT MIN(fecha_programada)
                                    FROM examenes_hechos
                                    WHERE curp = NEW.curp_alumno
                                      AND codigo_convocatoria = v_conv
                                      AND codigo_estado = 'PROG'
                                      AND (
                                          NEW.codigo_eje IS NULL
                                          OR TRIM(NEW.codigo_eje) = ''
                                          OR UPPER(TRIM(NEW.codigo_eje)) = 'TODOS'
                                          OR codigo_eje = UPPER(TRIM(NEW.codigo_eje))
                                      )
                                );

                                UPDATE examenes_hechos
                                SET fecha_programada = v_inicio
                                WHERE curp = NEW.curp_alumno
                                  AND codigo_convocatoria = v_conv
                                  AND codigo_estado = 'PROG'
                                  AND (
                                      NEW.codigo_eje IS NULL
                                      OR TRIM(NEW.codigo_eje) = ''
                                      OR UPPER(TRIM(NEW.codigo_eje)) = 'TODOS'
                                      OR codigo_eje = UPPER(TRIM(NEW.codigo_eje))
                                  );

                                SET v_total_ex = v_total_ex + ROW_COUNT();
                            END IF;

                        -- Rama 2: Colectiva por plantel (curp_alumno IS NULL AND clave_plantel IS NOT NULL)
                        ELSEIF NEW.clave_plantel IS NOT NULL AND TRIM(NEW.clave_plantel) <> '' THEN
                            SET v_es_demo = IF(
                                UPPER(TRIM(NEW.clave_plantel)) = '18DCT0100F'
                                OR UPPER(TRIM(NEW.clave_plantel)) LIKE '18DEMO%'
                                OR UPPER(TRIM(COALESCE(NEW.curp_solicitante, ''))) LIKE 'DEMO%'
                                OR UPPER(TRIM(COALESCE(NEW.curp_solicitante, ''))) LIKE 'SBX%',
                                1,
                                0
                            );

                            SET v_done = 0;
                            OPEN cur_ejes;

                            loop_ejes: LOOP
                                FETCH cur_ejes INTO v_eje;
                                IF v_done = 1 THEN
                                    LEAVE loop_ejes;
                                END IF;

                                IF v_eje IS NOT NULL AND TRIM(v_eje) <> '' THEN
                                    -- Subconsulta escalar evita disparar CONTINUE HANDLER FOR NOT FOUND
                                    SET v_fecha_anterior = COALESCE(
                                        v_fecha_anterior,
                                        (
                                            SELECT fecha_apertura
                                            FROM plantel_ventana_eje
                                            WHERE codigo_convocatoria = v_conv
                                              AND clave_plantel = UPPER(TRIM(NEW.clave_plantel))
                                              AND codigo_eje = v_eje
                                            LIMIT 1
                                        )
                                    );

                                    SET v_cod_pve = CONCAT(
                                        'PVE-',
                                        LEFT(v_conv, 8),
                                        '-',
                                        LEFT(UPPER(TRIM(NEW.clave_plantel)), 10),
                                        '-',
                                        LEFT(v_eje, 6)
                                    );

                                    INSERT INTO plantel_ventana_eje (
                                        codigo_ventana_eje,
                                        codigo_convocatoria,
                                        clave_plantel,
                                        codigo_eje,
                                        fecha_apertura,
                                        fecha_cierre,
                                        tolerancia_minutos,
                                        curp_autorizo,
                                        activo
                                    ) VALUES (
                                        v_cod_pve,
                                        v_conv,
                                        UPPER(TRIM(NEW.clave_plantel)),
                                        v_eje,
                                        v_inicio,
                                        v_fin,
                                        15,
                                        NEW.curp_aprobador,
                                        1
                                    )
                                    ON DUPLICATE KEY UPDATE
                                        fecha_apertura = VALUES(fecha_apertura),
                                        fecha_cierre = VALUES(fecha_cierre),
                                        curp_autorizo = COALESCE(VALUES(curp_autorizo), curp_autorizo),
                                        activo = 1,
                                        updated_at = NOW();

                                    UPDATE examenes_hechos
                                    SET fecha_programada = v_inicio
                                    WHERE codigo_convocatoria = v_conv
                                      AND clave_plantel = UPPER(TRIM(NEW.clave_plantel))
                                      AND codigo_eje = v_eje
                                      AND codigo_estado = 'PROG'
                                      AND (
                                          (v_es_demo = 1 AND (curp LIKE 'DEMO%' OR curp LIKE 'SBX%'))
                                          OR (v_es_demo = 0 AND curp NOT LIKE 'DEMO%' AND curp NOT LIKE 'SBX%')
                                      );

                                    SET v_total_ex = v_total_ex + ROW_COUNT();
                                END IF;
                            END LOOP;

                            CLOSE cur_ejes;
                        END IF;
                    END IF;

                    SET v_cod_hist = CONCAT(
                        'HREP-',
                        DATE_FORMAT(NOW(), '%y%m%d%H%i%s'),
                        '-',
                        UPPER(LEFT(REPLACE(UUID(), '-', ''), 8))
                    );

                    INSERT INTO historial_reprogramacion_ventana (
                        codigo_historial,
                        codigo_reprogramacion,
                        estado_anterior,
                        estado_nuevo,
                        fecha_ventana_anterior,
                        fecha_ventana_nueva,
                        examenes_actualizados,
                        curp_actor,
                        observaciones,
                        fecha_evento
                    ) VALUES (
                        v_cod_hist,
                        NEW.codigo_reprogramacion,
                        OLD.codigo_estado,
                        NEW.codigo_estado,
                        v_fecha_anterior,
                        IF(NEW.codigo_estado = 'APROBADA', v_inicio, NEW.fecha_nueva_asignada),
                        v_total_ex,
                        COALESCE(NEW.curp_aprobador, NEW.curp_solicitante),
                        NEW.observaciones_aprobador,
                        NOW()
                    );
                END IF;
            END
        ");

        // SPs de contingencias
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_registrar_reprogramacion_contingencia');
        DB::unprepared("
            CREATE PROCEDURE sp_registrar_reprogramacion_contingencia(
                IN p_codigo_convocatoria VARCHAR(20),
                IN p_clave_plantel VARCHAR(20),
                IN p_codigo_eje VARCHAR(20),
                IN p_codigo_fase VARCHAR(20),
                IN p_curp_alumno CHAR(18),
                IN p_folio_examen VARCHAR(40),
                IN p_folio_telefonico VARCHAR(40),
                IN p_fecha_incidencia DATETIME,
                IN p_fecha_propuesta_inicio DATETIME,
                IN p_fecha_propuesta_fin DATETIME,
                IN p_motivo_solicitud TEXT,
                IN p_desglose_afectacion TEXT,
                IN p_curp_solicitante CHAR(18)
            )
            BEGIN
                DECLARE v_conv VARCHAR(20);
                DECLARE v_plantel VARCHAR(20);
                DECLARE v_eje VARCHAR(20);
                DECLARE v_fase VARCHAR(20);
                DECLARE v_curp_alum CHAR(18);
                DECLARE v_curp_sol CHAR(18);
                DECLARE v_plantel_slug VARCHAR(12);
                DECLARE v_eje_slug VARCHAR(8);
                DECLARE v_fase_slug VARCHAR(8);
                DECLARE v_sufijo VARCHAR(3);
                DECLARE v_codigo_gen VARCHAR(50);
                DECLARE v_cod_hist VARCHAR(64);

                IF TRIM(COALESCE(p_motivo_solicitud, '')) = '' THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[422] El motivo de la solicitud de contingencia es obligatorio.';
                END IF;

                IF p_fecha_propuesta_inicio IS NOT NULL
                   AND p_fecha_propuesta_fin IS NOT NULL
                   AND p_fecha_propuesta_fin < p_fecha_propuesta_inicio THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[422] La fecha propuesta de cierre no puede ser anterior al inicio.';
                END IF;

                SET v_conv = NULLIF(UPPER(TRIM(COALESCE(p_codigo_convocatoria, ''))), '');
                IF v_conv IS NULL THEN
                    SET v_conv = (SELECT codigo_convocatoria FROM convocatorias WHERE activo = 1 ORDER BY anio DESC LIMIT 1);
                END IF;
                IF v_conv IS NULL THEN
                    SET v_conv = 'CONV2027';
                END IF;

                SET v_plantel = NULLIF(UPPER(TRIM(COALESCE(p_clave_plantel, ''))), '');
                SET v_eje = NULLIF(UPPER(TRIM(COALESCE(p_codigo_eje, ''))), '');
                SET v_fase = COALESCE(NULLIF(UPPER(TRIM(COALESCE(p_codigo_fase, ''))), ''), 'FASE1LOC');
                SET v_curp_alum = NULLIF(UPPER(TRIM(COALESCE(p_curp_alumno, ''))), '');
                SET v_curp_sol = NULLIF(UPPER(TRIM(COALESCE(p_curp_solicitante, ''))), '');

                SET v_plantel_slug = LEFT(COALESCE(v_plantel, 'PLANT'), 10);
                SET v_eje_slug = LEFT(COALESCE(v_eje, 'TODOS'), 6);
                SET v_fase_slug = LEFT(v_fase, 6);
                SET v_sufijo = LPAD(MOD(CONV(SUBSTR(MD5(CONCAT(UUID(), NOW(6))), 1, 6), 16, 10), 1000), 3, '0');
                SET v_codigo_gen = LEFT(CONCAT('REP-', v_plantel_slug, '-', DATE_FORMAT(NOW(6), '%y%m%d'), '-', v_eje_slug, '-', v_fase_slug, '-', v_sufijo), 50);

                WHILE EXISTS (SELECT 1 FROM reprogramacion_ventana WHERE codigo_reprogramacion = v_codigo_gen) DO
                    SET v_sufijo = LPAD(MOD(CONV(SUBSTR(MD5(CONCAT(UUID(), RAND(), NOW(6))), 1, 6), 16, 10), 1000), 3, '0');
                    SET v_codigo_gen = LEFT(CONCAT('REP-', v_plantel_slug, '-', DATE_FORMAT(NOW(6), '%y%m%d'), '-', v_eje_slug, '-', v_fase_slug, '-', v_sufijo), 50);
                END WHILE;

                INSERT INTO reprogramacion_ventana (
                    codigo_reprogramacion,
                    codigo_convocatoria,
                    curp_alumno,
                    curp_solicitante,
                    clave_plantel,
                    codigo_eje,
                    folio_examen,
                    codigo_fase,
                    folio_telefonico,
                    motivo_solicitud,
                    desglose_afectacion,
                    codigo_estado,
                    fecha_solicitud,
                    fecha_incidencia,
                    fecha_propuesta_inicio,
                    fecha_propuesta_fin,
                    fecha_nueva_asignada,
                    curp_aprobador,
                    observaciones_aprobador
                ) VALUES (
                    v_codigo_gen,
                    v_conv,
                    v_curp_alum,
                    v_curp_sol,
                    v_plantel,
                    v_eje,
                    NULLIF(TRIM(COALESCE(p_folio_examen, '')), ''),
                    v_fase,
                    NULLIF(TRIM(COALESCE(p_folio_telefonico, '')), ''),
                    TRIM(p_motivo_solicitud),
                    NULLIF(TRIM(COALESCE(p_desglose_afectacion, '')), ''),
                    'SOLICITADA',
                    NOW(),
                    p_fecha_incidencia,
                    p_fecha_propuesta_inicio,
                    p_fecha_propuesta_fin,
                    NULL,
                    NULL,
                    NULL
                );

                SET v_cod_hist = CONCAT('HREP-', DATE_FORMAT(NOW(), '%y%m%d%H%i%s'), '-', UPPER(LEFT(REPLACE(UUID(), '-', ''), 8)));
                INSERT INTO historial_reprogramacion_ventana (
                    codigo_historial,
                    codigo_reprogramacion,
                    estado_anterior,
                    estado_nuevo,
                    fecha_ventana_anterior,
                    fecha_ventana_nueva,
                    examenes_actualizados,
                    curp_actor,
                    observaciones,
                    fecha_evento
                ) VALUES (
                    v_cod_hist,
                    v_codigo_gen,
                    NULL,
                    'SOLICITADA',
                    NULL,
                    p_fecha_propuesta_inicio,
                    0,
                    v_curp_sol,
                    LEFT(TRIM(p_motivo_solicitud), 500),
                    NOW()
                );

                SELECT v_codigo_gen AS codigo_reprogramacion;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_registrar_tipo_reprogramacion');
        DB::unprepared("
            CREATE PROCEDURE sp_registrar_tipo_reprogramacion(
                IN p_codigo_reprogramacion VARCHAR(50),
                IN p_codigo_tipo_contingencia VARCHAR(24)
            )
            BEGIN
                DECLARE v_cod VARCHAR(50);
                DECLARE v_tipo VARCHAR(24);

                SET v_cod = TRIM(COALESCE(p_codigo_reprogramacion, ''));
                SET v_tipo = UPPER(TRIM(COALESCE(p_codigo_tipo_contingencia, '')));

                IF NOT EXISTS (SELECT 1 FROM reprogramacion_ventana WHERE codigo_reprogramacion = v_cod) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[404] La solicitud de contingencia especificada no existe.';
                END IF;

                IF NOT EXISTS (SELECT 1 FROM cat_tipo_contingencia WHERE codigo_tipo_contingencia = v_tipo AND activo = 1) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[422] El tipo de contingencia indicado no existe o está inactivo.';
                END IF;

                INSERT IGNORE INTO reprogramacion_tipo_contingencia (codigo_reprogramacion, codigo_tipo_contingencia, fecha_registro)
                VALUES (v_cod, v_tipo, NOW());

                SELECT * FROM vw_reprogramacion_tipos WHERE codigo_reprogramacion = v_cod;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_registrar_eje_reprogramacion');
        DB::unprepared("
            CREATE PROCEDURE sp_registrar_eje_reprogramacion(
                IN p_codigo_reprogramacion VARCHAR(50),
                IN p_codigo_eje VARCHAR(20)
            )
            BEGIN
                DECLARE v_cod VARCHAR(50);
                DECLARE v_eje VARCHAR(20);

                SET v_cod = TRIM(COALESCE(p_codigo_reprogramacion, ''));
                SET v_eje = UPPER(TRIM(COALESCE(p_codigo_eje, '')));

                IF NOT EXISTS (SELECT 1 FROM reprogramacion_ventana WHERE codigo_reprogramacion = v_cod) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[404] La solicitud de contingencia especificada no existe.';
                END IF;

                IF v_eje = 'TODOS' THEN
                    INSERT IGNORE INTO reprogramacion_eje_afectado (codigo_reprogramacion, codigo_eje, fecha_registro)
                    SELECT v_cod, codigo_eje, NOW()
                    FROM cat_ejes_conocimiento
                    WHERE activo = 1
                      AND codigo_eje IN ('MAT', 'FIS', 'QUI', 'BIO', 'ADM');
                ELSE
                    IF NOT EXISTS (SELECT 1 FROM cat_ejes_conocimiento WHERE codigo_eje = v_eje AND activo = 1) THEN
                        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[422] El eje temático indicado no existe en el catálogo activo.';
                    END IF;

                    INSERT IGNORE INTO reprogramacion_eje_afectado (codigo_reprogramacion, codigo_eje, fecha_registro)
                    VALUES (v_cod, v_eje, NOW());
                END IF;

                SELECT * FROM vw_reprogramacion_ejes WHERE codigo_reprogramacion = v_cod;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_registrar_evidencia_reprogramacion');
        DB::unprepared("
            CREATE PROCEDURE sp_registrar_evidencia_reprogramacion(
                IN p_codigo_reprogramacion VARCHAR(50),
                IN p_ruta_archivo_evidencia VARCHAR(255),
                IN p_descripcion_evidencia VARCHAR(255),
                IN p_nombre_original VARCHAR(180),
                IN p_mime_type VARCHAR(80),
                IN p_tamano_bytes INT UNSIGNED,
                IN p_curp_subio CHAR(18)
            )
            BEGIN
                DECLARE v_cod_reprog VARCHAR(50);
                DECLARE v_cod_evid VARCHAR(50);

                SET v_cod_reprog = TRIM(COALESCE(p_codigo_reprogramacion, ''));

                IF NOT EXISTS (SELECT 1 FROM reprogramacion_ventana WHERE codigo_reprogramacion = v_cod_reprog) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[404] La solicitud de contingencia especificada no existe.';
                END IF;

                IF TRIM(COALESCE(p_ruta_archivo_evidencia, '')) = '' THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[422] La ruta de la evidencia es obligatoria.';
                END IF;

                SET v_cod_evid = LEFT(
                    CONCAT('EVID-', DATE_FORMAT(NOW(6), '%y%m%d%H%i%s'), '-', UPPER(LEFT(REPLACE(UUID(), '-', ''), 8))),
                    50
                );

                INSERT INTO reprogramacion_evidencia (
                    codigo_evidencia,
                    codigo_reprogramacion,
                    ruta_archivo_evidencia,
                    descripcion_evidencia,
                    nombre_original,
                    mime_type,
                    tamano_bytes,
                    curp_subio,
                    fecha_subida
                ) VALUES (
                    v_cod_evid,
                    v_cod_reprog,
                    TRIM(p_ruta_archivo_evidencia),
                    COALESCE(NULLIF(TRIM(COALESCE(p_descripcion_evidencia, '')), ''), 'Evidencia documental de contingencia'),
                    NULLIF(TRIM(COALESCE(p_nombre_original, '')), ''),
                    NULLIF(TRIM(COALESCE(p_mime_type, '')), ''),
                    p_tamano_bytes,
                    NULLIF(UPPER(TRIM(COALESCE(p_curp_subio, ''))), ''),
                    NOW()
                );

                SELECT * FROM vw_reprogramacion_evidencias WHERE codigo_evidencia = v_cod_evid LIMIT 1;
            END
        ");

        // sp_resolver_reprogramacion_contingencia (5 params compatibles + máquina 3 estados)
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_resolver_reprogramacion_contingencia');
        DB::unprepared("
            CREATE PROCEDURE sp_resolver_reprogramacion_contingencia(
                IN p_codigo_reprogramacion VARCHAR(50),
                IN p_fecha_nueva_asignada DATETIME,
                IN p_curp_autorizador CHAR(18),
                IN p_codigo_estado VARCHAR(20),
                IN p_observaciones TEXT
            )
            BEGIN
                DECLARE v_estado_destino VARCHAR(20);
                DECLARE v_estado_actual VARCHAR(20) DEFAULT NULL;
                DECLARE v_propuesta_inicio DATETIME DEFAULT NULL;

                SET v_estado_destino = UPPER(TRIM(COALESCE(p_codigo_estado, '')));

                SELECT codigo_estado, fecha_propuesta_inicio
                INTO v_estado_actual, v_propuesta_inicio
                FROM reprogramacion_ventana
                WHERE codigo_reprogramacion = p_codigo_reprogramacion
                LIMIT 1;

                IF v_estado_actual IS NULL THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[404] No se encontró la solicitud de reprogramación indicada.';
                END IF;

                IF NOT EXISTS (SELECT 1 FROM cat_estado_reprogramacion WHERE codigo_estado = v_estado_destino) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[422] El estado de reprogramación indicado no existe en el catálogo.';
                END IF;

                IF v_estado_actual IN ('APROBADA', 'RECHAZADA') THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[409] La solicitud ya se encuentra en un estado terminal y no puede modificarse.';
                END IF;

                IF NOT (
                    (v_estado_actual = 'SOLICITADA' AND v_estado_destino IN ('EN_REVISION', 'APROBADA', 'RECHAZADA'))
                    OR (v_estado_actual = 'EN_REVISION' AND v_estado_destino IN ('APROBADA', 'RECHAZADA'))
                ) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[422] Transición de estado no permitida para la solicitud de contingencia.';
                END IF;

                IF v_estado_destino = 'RECHAZADA' AND TRIM(COALESCE(p_observaciones, '')) = '' THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[422] Debes indicar el motivo u observaciones al rechazar la contingencia.';
                END IF;

                IF v_estado_destino = 'APROBADA' AND COALESCE(p_fecha_nueva_asignada, v_propuesta_inicio) IS NULL THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[422] Debes especificar la nueva fecha de aplicación al aprobar la contingencia.';
                END IF;

                UPDATE reprogramacion_ventana
                SET fecha_nueva_asignada = CASE
                        WHEN v_estado_destino = 'APROBADA' THEN COALESCE(p_fecha_nueva_asignada, fecha_nueva_asignada, fecha_propuesta_inicio)
                        ELSE COALESCE(p_fecha_nueva_asignada, fecha_nueva_asignada)
                    END,
                    curp_aprobador = COALESCE(NULLIF(UPPER(TRIM(COALESCE(p_curp_autorizador, ''))), ''), curp_aprobador),
                    codigo_estado = v_estado_destino,
                    observaciones_aprobador = COALESCE(NULLIF(TRIM(COALESCE(p_observaciones, '')), ''), observaciones_aprobador)
                WHERE codigo_reprogramacion = p_codigo_reprogramacion;

                SELECT * FROM vw_reprogramaciones_ventana WHERE codigo_reprogramacion = p_codigo_reprogramacion LIMIT 1;
            END
        ");

        // Mantener sp_reprogramar_contingencia_plantel_eje 100% compatible (6 params)
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_reprogramar_contingencia_plantel_eje');
        DB::unprepared("
            CREATE PROCEDURE sp_reprogramar_contingencia_plantel_eje(
                IN p_clave_plantel VARCHAR(20),
                IN p_codigo_eje VARCHAR(20),
                IN p_codigo_fase VARCHAR(20),
                IN p_folio_telefonico VARCHAR(40),
                IN p_motivo TEXT,
                IN p_curp_solicitante CHAR(18)
            )
            BEGIN
                DECLARE v_conv VARCHAR(20);
                DECLARE v_plantel_slug VARCHAR(12);
                DECLARE v_eje_slug VARCHAR(8);
                DECLARE v_fase_slug VARCHAR(8);
                DECLARE v_sufijo VARCHAR(3);
                DECLARE v_codigo_gen VARCHAR(50);
                DECLARE v_cod_hist VARCHAR(64);
                DECLARE v_solicitante CHAR(18);

                SET v_conv = COALESCE(
                    (SELECT codigo_convocatoria FROM convocatorias WHERE activo = 1 ORDER BY anio DESC LIMIT 1),
                    'CONV2027'
                );
                SET v_solicitante = NULLIF(UPPER(TRIM(COALESCE(p_curp_solicitante, ''))), '');
                SET v_plantel_slug = LEFT(UPPER(TRIM(COALESCE(p_clave_plantel, 'PLANT'))), 10);
                SET v_eje_slug = LEFT(COALESCE(NULLIF(UPPER(TRIM(p_codigo_eje)), ''), 'TODOS'), 6);
                SET v_fase_slug = LEFT(COALESCE(NULLIF(UPPER(TRIM(p_codigo_fase)), ''), 'FASE1'), 6);
                SET v_sufijo = LPAD(MOD(CONV(SUBSTR(MD5(CONCAT(UUID(), NOW(6))), 1, 6), 16, 10), 1000), 3, '0');
                SET v_codigo_gen = LEFT(CONCAT('REP-', v_plantel_slug, '-', DATE_FORMAT(NOW(6), '%y%m%d'), '-', v_eje_slug, '-', v_fase_slug, '-', v_sufijo), 50);

                WHILE EXISTS (SELECT 1 FROM reprogramacion_ventana WHERE codigo_reprogramacion = v_codigo_gen) DO
                    SET v_sufijo = LPAD(MOD(CONV(SUBSTR(MD5(CONCAT(UUID(), RAND(), NOW(6))), 1, 6), 16, 10), 1000), 3, '0');
                    SET v_codigo_gen = LEFT(CONCAT('REP-', v_plantel_slug, '-', DATE_FORMAT(NOW(6), '%y%m%d'), '-', v_eje_slug, '-', v_fase_slug, '-', v_sufijo), 50);
                END WHILE;

                INSERT INTO reprogramacion_ventana (
                    codigo_reprogramacion,
                    codigo_convocatoria,
                    curp_alumno,
                    curp_solicitante,
                    clave_plantel,
                    codigo_eje,
                    folio_examen,
                    codigo_fase,
                    folio_telefonico,
                    motivo_solicitud,
                    codigo_estado,
                    fecha_solicitud,
                    fecha_nueva_asignada,
                    curp_aprobador,
                    observaciones_aprobador
                ) VALUES (
                    v_codigo_gen,
                    v_conv,
                    NULL,
                    v_solicitante,
                    UPPER(TRIM(p_clave_plantel)),
                    NULLIF(UPPER(TRIM(p_codigo_eje)), ''),
                    NULL,
                    COALESCE(NULLIF(UPPER(TRIM(p_codigo_fase)), ''), 'FASE1'),
                    NULLIF(TRIM(p_folio_telefonico), ''),
                    p_motivo,
                    'SOLICITADA',
                    NOW(),
                    NULL,
                    NULL,
                    CONCAT('Solicitado por Director/Coordinador EMS (CURP: ', COALESCE(v_solicitante, 'N/A'), ')')
                );

                SET v_cod_hist = CONCAT('HREP-', DATE_FORMAT(NOW(), '%y%m%d%H%i%s'), '-', UPPER(LEFT(REPLACE(UUID(), '-', ''), 8)));
                INSERT INTO historial_reprogramacion_ventana (
                    codigo_historial,
                    codigo_reprogramacion,
                    estado_anterior,
                    estado_nuevo,
                    fecha_ventana_anterior,
                    fecha_ventana_nueva,
                    examenes_actualizados,
                    curp_actor,
                    observaciones,
                    fecha_evento
                ) VALUES (
                    v_cod_hist,
                    v_codigo_gen,
                    NULL,
                    'SOLICITADA',
                    NULL,
                    NULL,
                    0,
                    v_solicitante,
                    LEFT(COALESCE(p_motivo, ''), 500),
                    NOW()
                );

                SELECT v_codigo_gen AS codigo_reprogramacion;
            END
        ");

        // =====================================================================
        // 5. VOCACIONAL DEMO (n = 10 >= 10), CATÁLOGO CARRERAS Y VISTAS SP-ONLY (REQ #5, #9)
        // =====================================================================
        DB::statement("
            CREATE TABLE IF NOT EXISTS cat_nivel_formativo_carrera (
                codigo_nivel_formativo VARCHAR(12) NOT NULL,
                nombre VARCHAR(60) NOT NULL,
                descripcion VARCHAR(255) NULL,
                orden TINYINT UNSIGNED NOT NULL DEFAULT 1,
                activo TINYINT(1) NOT NULL DEFAULT 1,
                PRIMARY KEY (codigo_nivel_formativo)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        DB::statement("
            INSERT INTO cat_nivel_formativo_carrera (codigo_nivel_formativo, nombre, descripcion, orden, activo) VALUES
                ('ING', 'Ingeniería', 'Formación profesional orientada al diseño, optimización y solución de problemas tecnológicos y productivos.', 1, 1),
                ('LIC', 'Licenciatura', 'Formación universitaria en ciencias exactas, salud, administración, derecho, educación, comunicación y artes.', 2, 1),
                ('TSU', 'Técnico Superior Universitario', 'Formación tecnológica intensiva de corta duración orientada a inserción práctica especializada.', 3, 1)
            ON DUPLICATE KEY UPDATE
                nombre = VALUES(nombre),
                descripcion = VALUES(descripcion),
                orden = VALUES(orden),
                activo = 1
        ");

        DB::statement("
            CREATE TABLE IF NOT EXISTS cat_carrera_orientacion (
                codigo_carrera VARCHAR(24) NOT NULL,
                clave_macro_area VARCHAR(20) NOT NULL,
                codigo_nivel_formativo VARCHAR(12) NOT NULL,
                nombre_carrera VARCHAR(120) NOT NULL,
                campo_ocupacional VARCHAR(255) NOT NULL,
                afinidad_riasec VARCHAR(20) NOT NULL,
                ofertada_itnn TINYINT(1) NOT NULL DEFAULT 0,
                activa TINYINT(1) NOT NULL DEFAULT 1,
                PRIMARY KEY (codigo_carrera),
                KEY idx_cco_macro_activa (clave_macro_area, activa),
                KEY idx_cco_nivel (codigo_nivel_formativo),
                CONSTRAINT fk_cco_macro FOREIGN KEY (clave_macro_area) REFERENCES cat_macro_area_conocimiento (clave_macro_area) ON UPDATE CASCADE,
                CONSTRAINT fk_cco_nivel FOREIGN KEY (codigo_nivel_formativo) REFERENCES cat_nivel_formativo_carrera (codigo_nivel_formativo) ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // 48 carreras reales cubriendo las 15 macro-áreas universales (mínimo 3 por macro-área)
        $carreras = [
            // ING (4)
            ['ITIC', 'ING', 'ING', 'Ingeniería en Tecnologías de la Información y Comunicaciones', 'Arquitectura de software, ciberseguridad, redes empresariales, cómputo en la nube y ciencia de datos.', 'I,R', 1],
            ['ING_SIS_COMP', 'ING', 'ING', 'Ingeniería en Sistemas Computacionales', 'Desarrollo de sistemas distribuidos, inteligencia artificial, ingeniería de datos y automatización digital.', 'I,R', 0],
            ['ING_MECATRON', 'ING', 'ING', 'Ingeniería en Mecatrónica', 'Robótica industrial, control electrónico, instrumentación inteligente y diseño electromecánico.', 'R,I', 0],
            ['TSU_DES_SOFT', 'ING', 'TSU', 'TSU en Desarrollo de Software Multiplataforma', 'Programación web y móvil, soporte de aplicaciones empresariales y pruebas de calidad de software.', 'R,C', 0],
            // CIENCIA (3)
            ['LIC_MAT_APLI', 'CIENCIA', 'LIC', 'Licenciatura en Matemáticas Aplicadas', 'Modelado estadístico, criptografía, análisis cuantitativo, actuaría e investigación matemática.', 'I,C', 0],
            ['LIC_FISICA', 'CIENCIA', 'LIC', 'Licenciatura en Física', 'Física experimental, energías renovables, óptica aplicada, metrología e investigación científica.', 'I,R', 0],
            ['ING_QUIMICA', 'CIENCIA', 'ING', 'Ingeniería Química', 'Diseño de reactores, control de calidad fisicoquímica, polímeros y procesos químicos sustentables.', 'I,R', 0],
            // BIO (3)
            ['IIAL', 'BIO', 'ING', 'Ingeniería en Industrias Alimentarias', 'Inocuidad alimentaria, biotecnología de alimentos, desarrollo de productos y control microbiológico.', 'I,R', 1],
            ['ING_BIOTEC', 'BIO', 'ING', 'Ingeniería en Biotecnología', 'Bioprocesos, genética aplicada, bioinformática, fermentaciones y desarrollo biomédico.', 'I,R', 0],
            ['LIC_BIOLOGIA', 'BIO', 'LIC', 'Licenciatura en Biología', 'Conservación de biodiversidad, laboratorios de ecología, taxonomía y gestión ambiental.', 'I,S', 0],
            // AGRO (3)
            ['IAGR', 'AGRO', 'ING', 'Ingeniería en Innovación Agrícola Sustentable', 'Agricultura de precisión, manejo integrado de cultivos, agroecología y productividad rural.', 'R,I', 1],
            ['ING_AGRONOMIA', 'AGRO', 'ING', 'Ingeniería en Agronomía', 'Producción vegetal, fertilidad de suelos, riego tecnificado y sanidad agrícola regional.', 'R,I', 0],
            ['TSU_AGROBIOT', 'AGRO', 'TSU', 'TSU en Agrobiotecnología', 'Operación de invernaderos tecnificados, propagación vegetal y análisis de suelos.', 'R,C', 0],
            // TIERRA (3)
            ['IDCO', 'TIERRA', 'ING', 'Ingeniería en Desarrollo Comunitario', 'Gestión territorial sostenible, proyectos productivos comunitarios y conservación socioambiental.', 'S,R', 1],
            ['ING_AMBIENTAL', 'TIERRA', 'ING', 'Ingeniería Ambiental', 'Tratamiento de aguas, evaluación de impacto ambiental, energías limpias y gestión de residuos.', 'I,R', 0],
            ['ING_GEOLOGIA', 'TIERRA', 'ING', 'Ingeniería Geológica', 'Hidrología, exploración de recursos minerales, prevención de riesgos geológicos y cartografía.', 'R,I', 0],
            // NEG (4)
            ['IGEM', 'NEG', 'ING', 'Ingeniería en Gestión Empresarial', 'Dirección de operaciones, planeación estratégica, emprendimiento, finanzas y mejora organizacional.', 'E,C', 1],
            ['LIC_CONTADURIA', 'NEG', 'LIC', 'Licenciatura en Contaduría Pública', 'Auditoría financiera, normatividad fiscal, costos, presupuestos y gobierno corporativo.', 'C,E', 0],
            ['LIC_ECONOMIA', 'NEG', 'LIC', 'Licenciatura en Economía y Finanzas', 'Análisis macroeconómico, valuación de proyectos, mercados financieros y políticas económicas.', 'I,E', 0],
            ['TSU_ADM_PYME', 'NEG', 'TSU', 'TSU en Administración y Formulación de Proyectos', 'Coordinación administrativa, mercadotecnia operativa y gestión de micro y pequeñas empresas.', 'E,C', 0],
            // IND (3)
            ['IIND', 'IND', 'ING', 'Ingeniería Industrial', 'Manufactura esbelta, logística, control estadístico de calidad, ergonomía y cadenas de suministro.', 'R,E', 1],
            ['ING_LOGISTICA', 'IND', 'ING', 'Ingeniería en Logística', 'Planeación de inventarios, distribución internacional, transporte multimodal y trazabilidad.', 'C,E', 0],
            ['TSU_PROC_IND', 'IND', 'TSU', 'TSU en Procesos Industriales y Manufactura', 'Supervisión de líneas de producción, mantenimiento preventivo y aseguramiento de calidad.', 'R,C', 0],
            // MED (3)
            ['LIC_MEDICINA', 'MED', 'LIC', 'Licenciatura en Médico Cirujano', 'Atención médica clínica, diagnóstico integral, prevención hospitalaria e investigación biomédica.', 'I,S', 0],
            ['LIC_ENFERMERIA', 'MED', 'LIC', 'Licenciatura en Enfermería', 'Cuidado clínico especializado, atención hospitalaria, salud materno-infantil y urgencias.', 'S,I', 0],
            ['LIC_NUTRICION', 'MED', 'LIC', 'Licenciatura en Nutrición Clínica', 'Evaluación nutricional, dietoterapia, salud metabólica y orientación alimentaria.', 'S,I', 0],
            // SALUD_PUB (3)
            ['LIC_SALUD_PUB', 'SALUD_PUB', 'LIC', 'Licenciatura en Salud Pública', 'Epidemiología, vigilancia sanitaria, diseño de campañas preventivas y administración de salud.', 'S,I', 0],
            ['LIC_FISIOTER', 'SALUD_PUB', 'LIC', 'Licenciatura en Terapia Física y Rehabilitación', 'Rehabilitación motriz comunitaria, prevención de lesiones y atención integral de movilidad.', 'S,R', 0],
            ['TSU_PARAMED', 'SALUD_PUB', 'TSU', 'TSU en Urgencias Médicas y Protección Civil', 'Atención prehospitalaria, respuesta ante contingencias y prevención de riesgos comunitarios.', 'R,S', 0],
            // VET (3)
            ['LIC_MED_VET', 'VET', 'LIC', 'Licenciatura en Medicina Veterinaria y Zootecnia', 'Salud animal, clínicas veterinarias, producción pecuaria sustentable e inspección zoosanitaria.', 'I,R', 0],
            ['ING_ZOOTECNIA', 'VET', 'ING', 'Ingeniería en Zootecnia y Sistemas Pecuarios', 'Nutrición animal, mejoramiento genético, bienestar pecuario y gestión de ranchos.', 'R,I', 0],
            ['TSU_PROD_PEC', 'VET', 'TSU', 'TSU en Producción Pecuaria y Sanidad Animal', 'Manejo sanitario de hatos, acuacultura regional y asistencia técnica veterinaria.', 'R,C', 0],
            // DER (3)
            ['LIC_DERECHO', 'DER', 'LIC', 'Licenciatura en Derecho', 'Litigio jurídico, consultoría corporativa, derechos humanos, notariado y función jurisdiccional.', 'E,S', 0],
            ['LIC_CIEN_POL', 'DER', 'LIC', 'Licenciatura en Ciencias Políticas y Administración Pública', 'Diseño de políticas públicas, gestión gubernamental, transparencia y análisis institucional.', 'E,S', 0],
            ['LIC_REL_INT', 'DER', 'LIC', 'Licenciatura en Relaciones Internacionales', 'Comercio exterior, diplomacia, cooperación internacional y análisis geopolítico.', 'E,A', 0],
            // ARTE (3)
            ['LIC_ARQUITECT', 'ARTE', 'LIC', 'Licenciatura en Arquitectura', 'Diseño arquitectónico sustentable, urbanismo, construcción bioclimática y modelado BIM.', 'A,R', 0],
            ['LIC_DIS_GRAF', 'ARTE', 'LIC', 'Licenciatura en Diseño Gráfico y Experiencia Digital', 'Identidad visual, diseño UX/UI, ilustración editorial, animación y dirección creativa.', 'A,E', 0],
            ['LIC_ARTES_VIS', 'ARTE', 'LIC', 'Licenciatura en Artes Visuales y Gestión Cultural', 'Producción artística contemporánea, curaduría, museografía y proyectos culturales.', 'A,S', 0],
            // EDU (3)
            ['LIC_PEDAGOGIA', 'EDU', 'LIC', 'Licenciatura en Pedagogía', 'Diseño curricular, innovación educativa, orientación escolar y capacitación organizacional.', 'S,A', 0],
            ['LIC_EDUCACION', 'EDU', 'LIC', 'Licenciatura en Ciencias de la Educación', 'Docencia, evaluación de aprendizajes, tecnología educativa y dirección de centros escolares.', 'S,E', 0],
            ['LIC_ENS_INGLES', 'EDU', 'LIC', 'Licenciatura en Enseñanza de Lenguas Extranjeras', 'Docencia de idiomas, traducción especializada, certificación lingüística y educación intercultural.', 'S,A', 0],
            // PSI (3)
            ['LIC_PSICOLOGIA', 'PSI', 'LIC', 'Licenciatura en Psicología', 'Psicología clínica, orientación vocacional, psicología organizacional y evaluación conductual.', 'S,I', 0],
            ['LIC_NEUROCIEN', 'PSI', 'LIC', 'Licenciatura en Neurociencias y Conducta', 'Investigación cognitiva, neuropsicología, procesos de aprendizaje y ciencia del comportamiento.', 'I,S', 0],
            ['LIC_TRAB_SOC', 'PSI', 'LIC', 'Licenciatura en Trabajo Social', 'Intervención familiar y comunitaria, inclusión social y gestión de programas de bienestar.', 'S,E', 0],
            // COM (4)
            ['LIC_COMUNICA', 'COM', 'LIC', 'Licenciatura en Ciencias de la Comunicación', 'Periodismo digital, comunicación corporativa, producción audiovisual y relaciones públicas.', 'A,E', 0],
            ['LIC_MERCADOT', 'COM', 'LIC', 'Licenciatura en Mercadotecnia y Medios Digitales', 'Estrategia de marca, analítica de audiencias, comercio electrónico y comunicación comercial.', 'E,A', 0],
            ['ING_ANIMACION', 'COM', 'ING', 'Ingeniería en Animación y Efectos Visuales', 'Producción multimedia interactiva, modelado 3D, narrativa digital y videojuegos educativos.', 'A,R', 0],
            ['TSU_PROD_MULT', 'COM', 'TSU', 'TSU en Producción Multimedia y Redes Digitales', 'Edición de video, fotografía profesional, gestión de contenidos y comunicación audiovisual.', 'A,R', 0],
        ];

        foreach ($carreras as [$cod, $macro, $nivel, $nombre, $campo, $riasec, $itnn]) {
            DB::statement("
                INSERT INTO cat_carrera_orientacion (
                    codigo_carrera, clave_macro_area, codigo_nivel_formativo,
                    nombre_carrera, campo_ocupacional, afinidad_riasec, ofertada_itnn, activa
                ) VALUES (?, ?, ?, ?, ?, ?, ?, 1)
                ON DUPLICATE KEY UPDATE
                    clave_macro_area = VALUES(clave_macro_area),
                    codigo_nivel_formativo = VALUES(codigo_nivel_formativo),
                    nombre_carrera = VALUES(nombre_carrera),
                    campo_ocupacional = VALUES(campo_ocupacional),
                    afinidad_riasec = VALUES(afinidad_riasec),
                    ofertada_itnn = VALUES(ofertada_itnn),
                    activa = 1
            ", [$cod, $macro, $nivel, $nombre, $campo, $riasec, $itnn]);
        }

        // Vistas SP-Only faltantes para motor vocacional y catálogo de carreras
        DB::unprepared('DROP VIEW IF EXISTS vw_catalogo_carreras_orientacion');
        DB::unprepared("
            CREATE VIEW vw_catalogo_carreras_orientacion AS
            SELECT
                c.codigo_carrera,
                c.clave_macro_area,
                m.nombre AS nombre_macro_area,
                m.color_hex AS color_macro_area,
                c.codigo_nivel_formativo,
                n.nombre AS nombre_nivel_formativo,
                c.nombre_carrera,
                c.campo_ocupacional,
                c.afinidad_riasec,
                c.ofertada_itnn,
                c.activa
            FROM cat_carrera_orientacion c
            INNER JOIN cat_macro_area_conocimiento m ON m.clave_macro_area = c.clave_macro_area
            INNER JOIN cat_nivel_formativo_carrera n ON n.codigo_nivel_formativo = c.codigo_nivel_formativo
            WHERE c.activa = 1
            ORDER BY m.orden ASC, c.ofertada_itnn DESC, c.nombre_carrera ASC
        ");

        DB::unprepared('DROP VIEW IF EXISTS vw_perfil_macro_area_puntaje');
        DB::unprepared("
            CREATE VIEW vw_perfil_macro_area_puntaje AS
            SELECT
                pmap.codigo_puntaje,
                pmap.codigo_sesion_juego,
                pmap.curp_alumno,
                pmap.clave_macro_area,
                m.nombre AS nombre_macro_area,
                m.descripcion AS descripcion_macro_area,
                m.color_hex,
                pmap.puntaje_ponderado,
                pmap.latencia_promedio_ms,
                pmap.z_score_subsistema,
                pmap.actualizado_en
            FROM perfil_macro_area_puntaje pmap
            LEFT JOIN cat_macro_area_conocimiento m ON m.clave_macro_area = pmap.clave_macro_area
        ");

        DB::unprepared('DROP VIEW IF EXISTS vw_perfil_estimacion');
        DB::unprepared("
            CREATE VIEW vw_perfil_estimacion AS
            SELECT
                pe.codigo_estimacion,
                pe.curp_alumno,
                pe.codigo_sesion_juego,
                pe.clave_macro_area_sugerida,
                m.nombre AS nombre_macro_area_sugerida,
                pe.carrera_itnn_recomendada,
                pe.porcentaje_afinidad,
                pe.analisis_cualitativo,
                pe.fecha_calculo
            FROM perfil_estimacion pe
            LEFT JOIN cat_macro_area_conocimiento m ON m.clave_macro_area = pe.clave_macro_area_sugerida
        ");

        // Deduplicar vw_orientador_arquetipos con ROW_NUMBER() + estado de perfil_consentimiento
        DB::unprepared('DROP VIEW IF EXISTS vw_orientador_arquetipos');
        DB::unprepared("
            CREATE VIEW vw_orientador_arquetipos AS
            SELECT
                r.codigo_registro_arq,
                r.curp_alumno,
                CONCAT_WS(' ', p.nombre, p.primer_apellido, p.segundo_apellido) AS nombre_completo,
                ap.clave_plantel_actual AS clave_plantel,
                pm.nombre AS nombre_plantel,
                pm.codigo_subsistema,
                r.codigo_sesion_juego,
                r.arquetipo_1,
                r.prob_1,
                r.arquetipo_2,
                r.prob_2,
                r.arquetipo_3,
                r.prob_3,
                r.nivel_confianza,
                r.rondas_completadas,
                r.fecha_calculo,
                COALESCE(pc.estado_consentimiento, 'PENDIENTE') AS estado_consentimiento,
                COALESCE(pc.acepta_vinculacion_vocacional, 0) AS acepta_vinculacion_vocacional,
                COALESCE(pc.acepta_anonimato_orientador, 1) AS acepta_anonimato_orientador,
                (
                    SELECT pe.clave_macro_area_sugerida
                    FROM perfil_estimacion pe
                    WHERE pe.curp_alumno = r.curp_alumno
                    ORDER BY pe.fecha_calculo DESC, pe.codigo_estimacion DESC
                    LIMIT 1
                ) AS clave_macro_area_sugerida,
                (
                    SELECT m.nombre
                    FROM perfil_estimacion pe
                    INNER JOIN cat_macro_area_conocimiento m ON m.clave_macro_area = pe.clave_macro_area_sugerida
                    WHERE pe.curp_alumno = r.curp_alumno
                    ORDER BY pe.fecha_calculo DESC, pe.codigo_estimacion DESC
                    LIMIT 1
                ) AS nombre_macro_area_sugerida,
                CASE
                    WHEN r.curp_alumno LIKE 'DEMO%' OR r.curp_alumno LIKE 'SBX%' THEN 1
                    ELSE 0
                END AS es_sandbox
            FROM (
                SELECT
                    pa.codigo_registro_arq,
                    pa.curp_alumno,
                    pa.codigo_sesion_juego,
                    pa.arquetipo_1,
                    pa.prob_1,
                    pa.arquetipo_2,
                    pa.prob_2,
                    pa.arquetipo_3,
                    pa.prob_3,
                    pa.nivel_confianza,
                    pa.rondas_completadas,
                    pa.fecha_calculo,
                    ROW_NUMBER() OVER (
                        PARTITION BY pa.curp_alumno
                        ORDER BY pa.fecha_calculo DESC, pa.codigo_registro_arq DESC
                    ) AS rn
                FROM perfil_arquetipo pa
            ) r
            INNER JOIN personas p ON p.curp = r.curp_alumno
            LEFT JOIN vw_alumnos_perfil ap ON ap.curp = r.curp_alumno
            LEFT JOIN planteles_medio_superior pm ON pm.clave_plantel = ap.clave_plantel_actual
            LEFT JOIN perfil_consentimiento pc ON pc.curp_alumno = r.curp_alumno
            WHERE r.rn = 1
            ORDER BY r.fecha_calculo DESC
        ");

        // =====================================================================
        // 6. ACTUALIZAR sp_sembrar_simulacion_demo_base, sp_sanear_cuentas_demo
        //    Y sp_reiniciar_alumno_sandbox
        // =====================================================================
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_sembrar_simulacion_demo_base');
        DB::unprepared("
            CREATE PROCEDURE sp_sembrar_simulacion_demo_base()
            BEGIN
                -- 1) Evaluaciones psicométricas (IQ_LOGICO + VOCACIONAL_RIASEC) SOLO para AL02..AL08 (exactamente 14 baterías, AL01 limpio 0/3, Pla152:778 intacto)
                INSERT INTO evaluaciones_aspirantes (
                    folio_evaluacion_psi, curp_alumno, codigo_tipo, folio_inscripcion,
                    puntaje_obtenido, percentil_estimado, perfil_resultante,
                    codigo_area_primaria, codigo_area_secundaria,
                    fecha_inicio, fecha_finalizacion, codigo_estado
                )
                SELECT
                    d.folio_iq, d.curp, 'IQ_LOGICO',
                    (SELECT i.folio_inscripcion FROM inscripciones i WHERE i.curp_alumno = d.curp AND i.codigo_convocatoria = 'CONV2027' LIMIT 1),
                    d.puntaje_iq, d.percentil_iq, d.perfil_iq,
                    NULL, NULL,
                    '2027-03-15 10:00:00', '2027-03-15 10:25:00', 'COMPLETADA'
                FROM (
                    SELECT 'EV-IQ-DEMO-2027-02' AS folio_iq, 'DEMO010101HNNSAL02' AS curp, 5.00 AS puntaje_iq, 88.00 AS percentil_iq, 'Rango Superior / Razonamiento Lógico Sólido' AS perfil_iq
                    UNION ALL SELECT 'EV-IQ-DEMO-2027-03', 'DEMO010101HNNSAL03', 6.00, 96.00, 'Rango Muy Superior / Alto Razonamiento Lógico'
                    UNION ALL SELECT 'EV-IQ-DEMO-2027-04', 'DEMO010101HNNSAL04', 4.00, 75.00, 'Rango Medio Superior / Análisis Estructurado'
                    UNION ALL SELECT 'EV-IQ-DEMO-2027-05', 'DEMO010101HNNSAL05', 5.00, 84.00, 'Rango Superior / Razonamiento Lógico Sólido'
                    UNION ALL SELECT 'EV-IQ-DEMO-2027-06', 'DEMO010101HNNSAL06', 6.00, 98.00, 'Rango Muy Superior / Alto Razonamiento Lógico'
                    UNION ALL SELECT 'EV-IQ-DEMO-2027-07', 'DEMO010101HNNSAL07', 5.00, 86.00, 'Rango Superior / Razonamiento Lógico Sólido'
                    UNION ALL SELECT 'EV-IQ-DEMO-2027-08', 'DEMO010101HNNSAL08', 4.00, 79.00, 'Rango Medio Superior / Análisis Estructurado'
                ) d
                WHERE EXISTS (SELECT 1 FROM alumnos a WHERE a.curp = d.curp)
                ON DUPLICATE KEY UPDATE
                    puntaje_obtenido = VALUES(puntaje_obtenido),
                    percentil_estimado = VALUES(percentil_estimado),
                    perfil_resultante = VALUES(perfil_resultante),
                    fecha_finalizacion = VALUES(fecha_finalizacion),
                    codigo_estado = 'COMPLETADA';

                INSERT INTO evaluaciones_aspirantes (
                    folio_evaluacion_psi, curp_alumno, codigo_tipo, folio_inscripcion,
                    puntaje_obtenido, percentil_estimado, perfil_resultante,
                    codigo_area_primaria, codigo_area_secundaria,
                    fecha_inicio, fecha_finalizacion, codigo_estado
                )
                SELECT
                    d.folio_voc, d.curp, 'VOCACIONAL_RIASEC',
                    (SELECT i.folio_inscripcion FROM inscripciones i WHERE i.curp_alumno = d.curp AND i.codigo_convocatoria = 'CONV2027' LIMIT 1),
                    d.puntaje_voc, d.percentil_voc, d.perfil_voc,
                    d.area_1, d.area_2,
                    '2027-03-15 10:30:00', '2027-03-15 10:50:00', 'COMPLETADA'
                FROM (
                    SELECT 'EV-VOC-DEMO-2027-02' AS folio_voc, 'DEMO010101HNNSAL02' AS curp, 91.50 AS puntaje_voc, 90.00 AS percentil_voc, 'Perfil Investigativo-Realista (STEM)' AS perfil_voc, 'I_INVESTIGATIVO' AS area_1, 'R_REALISTA' AS area_2
                    UNION ALL SELECT 'EV-VOC-DEMO-2027-03', 'DEMO010101HNNSAL03', 94.00, 95.00, 'Perfil Investigativo-Convencional (Ciencias Biológicas y Químicas)', 'I_INVESTIGATIVO', 'C_CONVENCIONAL'
                    UNION ALL SELECT 'EV-VOC-DEMO-2027-04', 'DEMO010101HNNSAL04', 87.00, 82.00, 'Perfil Realista-Investigativo (Agroindustrias y Sustentabilidad)', 'R_REALISTA', 'I_INVESTIGATIVO'
                    UNION ALL SELECT 'EV-VOC-DEMO-2027-05', 'DEMO010101HNNSAL05', 89.00, 86.00, 'Perfil Emprendedor-Convencional (Gestión y Finanzas)', 'E_EMPRENDEDOR', 'C_CONVENCIONAL'
                    UNION ALL SELECT 'EV-VOC-DEMO-2027-06', 'DEMO010101HNNSAL06', 96.00, 97.00, 'Perfil Realista-Investigativo (Ingeniería TIC)', 'R_REALISTA', 'I_INVESTIGATIVO'
                    UNION ALL SELECT 'EV-VOC-DEMO-2027-07', 'DEMO010101HNNSAL07', 88.50, 84.00, 'Perfil Realista-Emprendedor (Ingeniería Industrial)', 'R_REALISTA', 'E_EMPRENDEDOR'
                    UNION ALL SELECT 'EV-VOC-DEMO-2027-08', 'DEMO010101HNNSAL08', 85.00, 80.00, 'Perfil Investigativo-Social (Ciencias de la Tierra)', 'I_INVESTIGATIVO', 'S_SOCIAL'
                ) d
                WHERE EXISTS (SELECT 1 FROM alumnos a WHERE a.curp = d.curp)
                ON DUPLICATE KEY UPDATE
                    puntaje_obtenido = VALUES(puntaje_obtenido),
                    percentil_estimado = VALUES(percentil_estimado),
                    perfil_resultante = VALUES(perfil_resultante),
                    codigo_area_primaria = VALUES(codigo_area_primaria),
                    codigo_area_secundaria = VALUES(codigo_area_secundaria),
                    fecha_finalizacion = VALUES(fecha_finalizacion),
                    codigo_estado = 'COMPLETADA';

                -- 2) Consentimientos vocacionales OTORGADO para 10 alumnos Demo (AL02..AL11; AL01 limpio 0/3)
                INSERT INTO perfil_consentimiento (
                    codigo_consentimiento, curp_alumno, acepta_vinculacion_vocacional,
                    acepta_anonimato_orientador, estado_consentimiento, tipo_asentimiento,
                    ip_registro, fecha_registro, fecha_revocacion
                )
                SELECT
                    d.cod_cons, d.curp, 1, 1, 'OTORGADO', 'ESTUDIANTE_DIRECTO',
                    '127.0.0.1', '2027-03-16 08:55:00', NULL
                FROM (
                    SELECT 'CONS-DEMO-2027-02' AS cod_cons, 'DEMO010101HNNSAL02' AS curp
                    UNION ALL SELECT 'CONS-DEMO-2027-03', 'DEMO010101HNNSAL03'
                    UNION ALL SELECT 'CONS-DEMO-2027-04', 'DEMO010101HNNSAL04'
                    UNION ALL SELECT 'CONS-DEMO-2027-05', 'DEMO010101HNNSAL05'
                    UNION ALL SELECT 'CONS-DEMO-2027-06', 'DEMO010101HNNSAL06'
                    UNION ALL SELECT 'CONS-DEMO-2027-07', 'DEMO010101HNNSAL07'
                    UNION ALL SELECT 'CONS-DEMO-2027-08', 'DEMO010101HNNSAL08'
                    UNION ALL SELECT 'CONS-DEMO-2027-09', 'DEMO010101HNNSAL09'
                    UNION ALL SELECT 'CONS-DEMO-2027-10', 'DEMO010101HNNSAL10'
                    UNION ALL SELECT 'CONS-DEMO-2027-11', 'DEMO010101HNNSAL11'
                ) d
                WHERE EXISTS (SELECT 1 FROM personas p WHERE p.curp = d.curp)
                ON DUPLICATE KEY UPDATE
                    acepta_vinculacion_vocacional = 1,
                    acepta_anonimato_orientador = 1,
                    estado_consentimiento = 'OTORGADO',
                    fecha_revocacion = NULL;

                -- 3) Sesiones de Misión Instinto para 10 alumnos Demo (AL02..AL11)
                INSERT INTO perfil_sesion (
                    codigo_sesion_juego, curp_alumno, fecha_inicio, fecha_fin, estado_sesion, ip_origen, user_agent
                )
                SELECT
                    d.sesion, d.curp, '2027-03-16 09:00:00', '2027-03-16 09:24:00', 'FINALIZADA', '127.0.0.1', 'Simulador Oficial Demo'
                FROM (
                    SELECT 'SES-DEMO-BASE-2027-02' AS sesion, 'DEMO010101HNNSAL02' AS curp
                    UNION ALL SELECT 'SES-DEMO-BASE-2027-03', 'DEMO010101HNNSAL03'
                    UNION ALL SELECT 'SES-DEMO-BASE-2027-04', 'DEMO010101HNNSAL04'
                    UNION ALL SELECT 'SES-DEMO-BASE-2027-05', 'DEMO010101HNNSAL05'
                    UNION ALL SELECT 'SES-DEMO-BASE-2027-06', 'DEMO010101HNNSAL06'
                    UNION ALL SELECT 'SES-DEMO-BASE-2027-07', 'DEMO010101HNNSAL07'
                    UNION ALL SELECT 'SES-DEMO-BASE-2027-08', 'DEMO010101HNNSAL08'
                    UNION ALL SELECT 'SES-DEMO-BASE-2027-09', 'DEMO010101HNNSAL09'
                    UNION ALL SELECT 'SES-DEMO-BASE-2027-10', 'DEMO010101HNNSAL10'
                    UNION ALL SELECT 'SES-DEMO-BASE-2027-11', 'DEMO010101HNNSAL11'
                ) d
                WHERE EXISTS (SELECT 1 FROM alumnos a INNER JOIN personas p ON p.curp = a.curp WHERE a.curp = d.curp)
                ON DUPLICATE KEY UPDATE
                    estado_sesion = 'FINALIZADA',
                    fecha_fin = VALUES(fecha_fin);

                -- 4) Progreso de rondas N1..N5 en alumno_progreso_ronda para AL02..AL11
                INSERT INTO alumno_progreso_ronda (
                    codigo_progreso, curp_alumno, codigo_nivel, puntaje_obtenido,
                    tiempo_empleado_segundos, completado, fecha_inicio, fecha_finalizacion
                )
                SELECT
                    CONCAT('PRO-DEMO-2027-', d.suf, '-', n.codigo_nivel),
                    d.curp,
                    n.codigo_nivel,
                    d.base_pts + (n.numero_orden * 5),
                    110 + (n.numero_orden * 12),
                    1,
                    '2027-03-16 09:00:00',
                    '2027-03-16 09:20:00'
                FROM (
                    SELECT '02' AS suf, 'DEMO010101HNNSAL02' AS curp, 82 AS base_pts, 5 AS max_rondas
                    UNION ALL SELECT '03', 'DEMO010101HNNSAL03', 86, 5
                    UNION ALL SELECT '04', 'DEMO010101HNNSAL04', 78, 4
                    UNION ALL SELECT '05', 'DEMO010101HNNSAL05', 80, 4
                    UNION ALL SELECT '06', 'DEMO010101HNNSAL06', 88, 5
                    UNION ALL SELECT '07', 'DEMO010101HNNSAL07', 81, 4
                    UNION ALL SELECT '08', 'DEMO010101HNNSAL08', 76, 4
                    UNION ALL SELECT '09', 'DEMO010101HNNSAL09', 84, 5
                    UNION ALL SELECT '10', 'DEMO010101HNNSAL10', 79, 4
                    UNION ALL SELECT '11', 'DEMO010101HNNSAL11', 83, 4
                ) d
                INNER JOIN cat_nivel_metamorfosis n ON n.numero_orden <= d.max_rondas
                WHERE EXISTS (SELECT 1 FROM personas p WHERE p.curp = d.curp)
                ON DUPLICATE KEY UPDATE
                    puntaje_obtenido = VALUES(puntaje_obtenido),
                    tiempo_empleado_segundos = VALUES(tiempo_empleado_segundos),
                    completado = 1,
                    fecha_finalizacion = VALUES(fecha_finalizacion);

                -- 5) Telemetría realista en perfil_evento para AL02..AL11 (latencia + resiliencia)
                INSERT INTO perfil_evento (
                    codigo_evento, codigo_sesion_juego, tipo_evento, nodo_o_pantalla,
                    tiempo_delta_ms, coordenada_x, coordenada_y, payload_dato, fecha_evento
                )
                SELECT
                    CONCAT('EVD-', d.suf, '-', ev.seq_cod),
                    d.sesion,
                    ev.tipo_ev,
                    ev.nodo,
                    d.lat_ms + ev.delta_off,
                    120,
                    240,
                    ev.payload,
                    '2027-03-16 09:10:00.000'
                FROM (
                    SELECT '02' AS suf, 'SES-DEMO-BASE-2027-02' AS sesion, 3600 AS lat_ms
                    UNION ALL SELECT '03', 'SES-DEMO-BASE-2027-03', 5200
                    UNION ALL SELECT '04', 'SES-DEMO-BASE-2027-04', 4800
                    UNION ALL SELECT '05', 'SES-DEMO-BASE-2027-05', 3400
                    UNION ALL SELECT '06', 'SES-DEMO-BASE-2027-06', 2900
                    UNION ALL SELECT '07', 'SES-DEMO-BASE-2027-07', 3800
                    UNION ALL SELECT '08', 'SES-DEMO-BASE-2027-08', 5600
                    UNION ALL SELECT '09', 'SES-DEMO-BASE-2027-09', 4300
                    UNION ALL SELECT '10', 'SES-DEMO-BASE-2027-10', 3500
                    UNION ALL SELECT '11', 'SES-DEMO-BASE-2027-11', 3100
                ) d
                CROSS JOIN (
                    SELECT '01' AS seq_cod, 'MICROJUEGO_COMPLETADO' AS tipo_ev, 'N1_ESCENARIO' AS nodo, 0 AS delta_off, 'ronda_1_ok' AS payload
                    UNION ALL SELECT '02', 'MICROJUEGO_COMPLETADO', 'N2_ESCENARIO', 250, 'ronda_2_ok'
                    UNION ALL SELECT '03', 'RESILIENCIA', 'N3_CRISIS', 400, 'recuperacion_estrategica'
                    UNION ALL SELECT '04', 'FALLO_RECUPERADO', 'N4_SINERGIA', 300, 'ajuste_resiliente'
                ) ev
                WHERE EXISTS (SELECT 1 FROM perfil_sesion ps WHERE ps.codigo_sesion_juego = d.sesion)
                ON DUPLICATE KEY UPDATE
                    tiempo_delta_ms = VALUES(tiempo_delta_ms),
                    payload_dato = VALUES(payload_dato);

                -- 6) Arquetipos conductuales en perfil_arquetipo para 10 alumnos Demo (AL02..AL11, 5 arquetipos balanceados)
                INSERT INTO perfil_arquetipo (
                    codigo_registro_arq, curp_alumno, codigo_sesion_juego,
                    arquetipo_1, prob_1, arquetipo_2, prob_2, arquetipo_3, prob_3,
                    nivel_confianza, rondas_completadas, fecha_calculo
                )
                SELECT
                    d.cod_arq, d.curp, d.sesion,
                    d.arq1, d.p1, d.arq2, d.p2, d.arq3, d.p3,
                    d.conf, d.rondas, '2027-03-16 09:24:00'
                FROM (
                    SELECT 'ARQ-DEMO-2027-02' AS cod_arq, 'DEMO010101HNNSAL02' AS curp, 'SES-DEMO-BASE-2027-02' AS sesion, 'Preciso bajo presión' AS arq1, 34.50 AS p1, 'Explorador sistemático' AS arq2, 24.20 AS p2, 'Intuitivo calibrado' AS arq3, 18.80 AS p3, 'ALTO' AS conf, 5 AS rondas
                    UNION ALL SELECT 'ARQ-DEMO-2027-03', 'DEMO010101HNNSAL03', 'SES-DEMO-BASE-2027-03', 'Explorador sistemático', 36.10, 'Preciso bajo presión', 25.40, 'Adaptador flexible', 17.50, 'ALTO', 5
                    UNION ALL SELECT 'ARQ-DEMO-2027-04', 'DEMO010101HNNSAL04', 'SES-DEMO-BASE-2027-04', 'Adaptador flexible', 33.80, 'Explorador sistemático', 23.60, 'Iterador rápido', 19.10, 'ALTO', 4
                    UNION ALL SELECT 'ARQ-DEMO-2027-05', 'DEMO010101HNNSAL05', 'SES-DEMO-BASE-2027-05', 'Intuitivo calibrado', 32.90, 'Preciso bajo presión', 24.80, 'Adaptador flexible', 19.40, 'ALTO', 4
                    UNION ALL SELECT 'ARQ-DEMO-2027-06', 'DEMO010101HNNSAL06', 'SES-DEMO-BASE-2027-06', 'Iterador rápido', 35.40, 'Preciso bajo presión', 26.20, 'Intuitivo calibrado', 18.10, 'ALTO', 5
                    UNION ALL SELECT 'ARQ-DEMO-2027-07', 'DEMO010101HNNSAL07', 'SES-DEMO-BASE-2027-07', 'Preciso bajo presión', 33.20, 'Iterador rápido', 24.50, 'Explorador sistemático', 19.80, 'ALTO', 4
                    UNION ALL SELECT 'ARQ-DEMO-2027-08', 'DEMO010101HNNSAL08', 'SES-DEMO-BASE-2027-08', 'Explorador sistemático', 34.70, 'Adaptador flexible', 25.10, 'Intuitivo calibrado', 18.20, 'ALTO', 4
                    UNION ALL SELECT 'ARQ-DEMO-2027-09', 'DEMO010101HNNSAL09', 'SES-DEMO-BASE-2027-09', 'Adaptador flexible', 35.20, 'Preciso bajo presión', 23.90, 'Explorador sistemático', 18.70, 'ALTO', 5
                    UNION ALL SELECT 'ARQ-DEMO-2027-10', 'DEMO010101HNNSAL10', 'SES-DEMO-BASE-2027-10', 'Intuitivo calibrado', 34.10, 'Iterador rápido', 25.60, 'Adaptador flexible', 17.90, 'ALTO', 4
                    UNION ALL SELECT 'ARQ-DEMO-2027-11', 'DEMO010101HNNSAL11', 'SES-DEMO-BASE-2027-11', 'Iterador rápido', 33.60, 'Intuitivo calibrado', 24.90, 'Explorador sistemático', 19.30, 'ALTO', 4
                ) d
                WHERE EXISTS (SELECT 1 FROM alumnos a INNER JOIN perfil_sesion ps ON ps.codigo_sesion_juego = d.sesion WHERE a.curp = d.curp)
                ON DUPLICATE KEY UPDATE
                    arquetipo_1 = VALUES(arquetipo_1),
                    prob_1 = VALUES(prob_1),
                    arquetipo_2 = VALUES(arquetipo_2),
                    prob_2 = VALUES(prob_2),
                    arquetipo_3 = VALUES(arquetipo_3),
                    prob_3 = VALUES(prob_3),
                    nivel_confianza = VALUES(nivel_confianza),
                    rondas_completadas = VALUES(rondas_completadas),
                    fecha_calculo = VALUES(fecha_calculo);

                -- 7) Estimaciones vocacionales en perfil_estimacion para 10 alumnos Demo (10 macro-áreas distintas!)
                INSERT INTO perfil_estimacion (
                    codigo_estimacion, curp_alumno, codigo_sesion_juego,
                    clave_macro_area_sugerida, carrera_itnn_recomendada,
                    porcentaje_afinidad, analisis_cualitativo, fecha_calculo
                )
                SELECT
                    d.est, d.curp, d.sesion, d.macro, d.carrera, d.afinidad, d.analisis, '2027-03-16 09:24:00'
                FROM (
                    SELECT 'EST-DEMO-BASE-2027-02' AS est, 'DEMO010101HNNSAL02' AS curp, 'SES-DEMO-BASE-2027-02' AS sesion, 'CIENCIA' AS macro, 'ITIC' AS carrera, 91.50 AS afinidad, 'Alta precisión en modelado físico-matemático y control de tiempos bajo presión.' AS analisis
                    UNION ALL SELECT 'EST-DEMO-BASE-2027-03', 'DEMO010101HNNSAL03', 'SES-DEMO-BASE-2027-03', 'BIO', 'IIAL', 93.20, 'Sobresaliente rigor experimental en análisis químico, microbiología y procesos biológicos.'
                    UNION ALL SELECT 'EST-DEMO-BASE-2027-04', 'DEMO010101HNNSAL04', 'SES-DEMO-BASE-2027-04', 'AGRO', 'IAGR', 88.40, 'Fuerte orientación práctica hacia innovación agropecuaria sustentable y manejo de ecosistemas.'
                    UNION ALL SELECT 'EST-DEMO-BASE-2027-05', 'DEMO010101HNNSAL05', 'SES-DEMO-BASE-2027-05', 'NEG', 'IGEM', 90.10, 'Excelente criterio en gestión estratégica, liderazgo organizacional y análisis financiero.'
                    UNION ALL SELECT 'EST-DEMO-BASE-2027-06', 'DEMO010101HNNSAL06', 'SES-DEMO-BASE-2027-06', 'ING', 'ITIC', 95.80, 'Dominio destacado en lógica algorítmica, iteración rápida y resolución tecnológica.'
                    UNION ALL SELECT 'EST-DEMO-BASE-2027-07', 'DEMO010101HNNSAL07', 'SES-DEMO-BASE-2027-07', 'IND', 'IIND', 89.70, 'Capacidad analítica para optimización de procesos productivos, calidad y manufactura.'
                    UNION ALL SELECT 'EST-DEMO-BASE-2027-08', 'DEMO010101HNNSAL08', 'SES-DEMO-BASE-2027-08', 'TIERRA', 'IDCO', 86.50, 'Afinidad consistente con ciencias ambientales, geología y desarrollo comunitario sostenible.'
                    UNION ALL SELECT 'EST-DEMO-BASE-2027-09', 'DEMO010101HNNSAL09', 'SES-DEMO-BASE-2027-09', 'MED', 'NEUTRO', 91.20, 'Vocación orientada al cuidado clínico, diagnóstico de salud y servicio humano de alta responsabilidad.'
                    UNION ALL SELECT 'EST-DEMO-BASE-2027-10', 'DEMO010101HNNSAL10', 'SES-DEMO-BASE-2027-10', 'ARTE', 'NEUTRO', 87.90, 'Elevada sensibilidad visual, pensamiento creativo y enfoque hacia diseño, arquitectura y medios.'
                    UNION ALL SELECT 'EST-DEMO-BASE-2027-11', 'DEMO010101HNNSAL11', 'SES-DEMO-BASE-2027-11', 'PSI', 'NEUTRO', 89.40, 'Interés sólido en comprensión de la conducta humana, aprendizaje y acompañamiento socioemocional.'
                ) d
                WHERE EXISTS (SELECT 1 FROM alumnos a INNER JOIN perfil_sesion ps ON ps.codigo_sesion_juego = d.sesion WHERE a.curp = d.curp)
                ON DUPLICATE KEY UPDATE
                    clave_macro_area_sugerida = VALUES(clave_macro_area_sugerida),
                    carrera_itnn_recomendada = VALUES(carrera_itnn_recomendada),
                    porcentaje_afinidad = VALUES(porcentaje_afinidad),
                    analisis_cualitativo = VALUES(analisis_cualitativo),
                    fecha_calculo = VALUES(fecha_calculo);

                -- 8) Puntajes por macro-área (Top 3 por alumno) para AL02..AL11
                INSERT INTO perfil_macro_area_puntaje (
                    codigo_puntaje, codigo_sesion_juego, curp_alumno, clave_macro_area,
                    puntaje_ponderado, latencia_promedio_ms, z_score_subsistema, actualizado_en
                )
                SELECT
                    d.cod_pts, d.sesion, d.curp, d.macro, d.puntaje, d.latencia, d.zscore, '2027-03-16 09:24:00'
                FROM (
                    SELECT 'PMAP-DEMO-2027-02-CIENCIA' AS cod_pts, 'SES-DEMO-BASE-2027-02' AS sesion, 'DEMO010101HNNSAL02' AS curp, 'CIENCIA' AS macro, 91.50 AS puntaje, 1450 AS latencia, 1.350 AS zscore
                    UNION ALL SELECT 'PMAP-DEMO-2027-02-ING', 'SES-DEMO-BASE-2027-02', 'DEMO010101HNNSAL02', 'ING', 86.20, 1580, 1.050
                    UNION ALL SELECT 'PMAP-DEMO-2027-02-IND', 'SES-DEMO-BASE-2027-02', 'DEMO010101HNNSAL02', 'IND', 78.40, 1690, 0.620
                    UNION ALL SELECT 'PMAP-DEMO-2027-03-BIO', 'SES-DEMO-BASE-2027-03', 'DEMO010101HNNSAL03', 'BIO', 93.20, 1390, 1.520
                    UNION ALL SELECT 'PMAP-DEMO-2027-03-CIENCIA', 'SES-DEMO-BASE-2027-03', 'DEMO010101HNNSAL03', 'CIENCIA', 88.40, 1510, 1.180
                    UNION ALL SELECT 'PMAP-DEMO-2027-03-MED', 'SES-DEMO-BASE-2027-03', 'DEMO010101HNNSAL03', 'MED', 82.10, 1620, 0.780
                    UNION ALL SELECT 'PMAP-DEMO-2027-04-AGRO', 'SES-DEMO-BASE-2027-04', 'DEMO010101HNNSAL04', 'AGRO', 88.40, 1620, 1.120
                    UNION ALL SELECT 'PMAP-DEMO-2027-04-BIO', 'SES-DEMO-BASE-2027-04', 'DEMO010101HNNSAL04', 'BIO', 84.10, 1710, 0.890
                    UNION ALL SELECT 'PMAP-DEMO-2027-04-TIERRA', 'SES-DEMO-BASE-2027-04', 'DEMO010101HNNSAL04', 'TIERRA', 79.50, 1760, 0.610
                    UNION ALL SELECT 'PMAP-DEMO-2027-05-NEG', 'SES-DEMO-BASE-2027-05', 'DEMO010101HNNSAL05', 'NEG', 90.10, 1490, 1.290
                    UNION ALL SELECT 'PMAP-DEMO-2027-05-IND', 'SES-DEMO-BASE-2027-05', 'DEMO010101HNNSAL05', 'IND', 83.00, 1650, 0.780
                    UNION ALL SELECT 'PMAP-DEMO-2027-05-DER', 'SES-DEMO-BASE-2027-05', 'DEMO010101HNNSAL05', 'DER', 77.60, 1720, 0.510
                    UNION ALL SELECT 'PMAP-DEMO-2027-06-ING', 'SES-DEMO-BASE-2027-06', 'DEMO010101HNNSAL06', 'ING', 95.80, 1280, 1.740
                    UNION ALL SELECT 'PMAP-DEMO-2027-06-CIENCIA', 'SES-DEMO-BASE-2027-06', 'DEMO010101HNNSAL06', 'CIENCIA', 91.00, 1420, 1.410
                    UNION ALL SELECT 'PMAP-DEMO-2027-06-IND', 'SES-DEMO-BASE-2027-06', 'DEMO010101HNNSAL06', 'IND', 84.50, 1530, 0.920
                    UNION ALL SELECT 'PMAP-DEMO-2027-07-IND', 'SES-DEMO-BASE-2027-07', 'DEMO010101HNNSAL07', 'IND', 89.70, 1540, 1.210
                    UNION ALL SELECT 'PMAP-DEMO-2027-07-ING', 'SES-DEMO-BASE-2027-07', 'DEMO010101HNNSAL07', 'ING', 85.30, 1610, 0.940
                    UNION ALL SELECT 'PMAP-DEMO-2027-07-NEG', 'SES-DEMO-BASE-2027-07', 'DEMO010101HNNSAL07', 'NEG', 80.20, 1690, 0.670
                    UNION ALL SELECT 'PMAP-DEMO-2027-08-TIERRA', 'SES-DEMO-BASE-2027-08', 'DEMO010101HNNSAL08', 'TIERRA', 86.50, 1680, 1.020
                    UNION ALL SELECT 'PMAP-DEMO-2027-08-BIO', 'SES-DEMO-BASE-2027-08', 'DEMO010101HNNSAL08', 'BIO', 82.90, 1740, 0.760
                    UNION ALL SELECT 'PMAP-DEMO-2027-08-AGRO', 'SES-DEMO-BASE-2027-08', 'DEMO010101HNNSAL08', 'AGRO', 79.40, 1800, 0.540
                    UNION ALL SELECT 'PMAP-DEMO-2027-09-MED', 'SES-DEMO-BASE-2027-09', 'DEMO010101HNNSAL09', 'MED', 91.20, 1480, 1.310
                    UNION ALL SELECT 'PMAP-DEMO-2027-09-SALUD_PUB', 'SES-DEMO-BASE-2027-09', 'DEMO010101HNNSAL09', 'SALUD_PUB', 86.80, 1560, 1.040
                    UNION ALL SELECT 'PMAP-DEMO-2027-09-BIO', 'SES-DEMO-BASE-2027-09', 'DEMO010101HNNSAL09', 'BIO', 81.90, 1650, 0.720
                    UNION ALL SELECT 'PMAP-DEMO-2027-10-ARTE', 'SES-DEMO-BASE-2027-10', 'DEMO010101HNNSAL10', 'ARTE', 87.90, 1520, 1.160
                    UNION ALL SELECT 'PMAP-DEMO-2027-10-COM', 'SES-DEMO-BASE-2027-10', 'DEMO010101HNNSAL10', 'COM', 84.30, 1590, 0.880
                    UNION ALL SELECT 'PMAP-DEMO-2027-10-EDU', 'SES-DEMO-BASE-2027-10', 'DEMO010101HNNSAL10', 'EDU', 78.60, 1680, 0.550
                    UNION ALL SELECT 'PMAP-DEMO-2027-11-PSI', 'SES-DEMO-BASE-2027-11', 'DEMO010101HNNSAL11', 'PSI', 89.40, 1460, 1.240
                    UNION ALL SELECT 'PMAP-DEMO-2027-11-EDU', 'SES-DEMO-BASE-2027-11', 'DEMO010101HNNSAL11', 'EDU', 84.70, 1540, 0.910
                    UNION ALL SELECT 'PMAP-DEMO-2027-11-SALUD_PUB', 'SES-DEMO-BASE-2027-11', 'DEMO010101HNNSAL11', 'SALUD_PUB', 79.80, 1640, 0.630
                ) d
                WHERE EXISTS (SELECT 1 FROM alumnos a INNER JOIN perfil_sesion ps ON ps.codigo_sesion_juego = d.sesion WHERE a.curp = d.curp)
                ON DUPLICATE KEY UPDATE
                    puntaje_ponderado = VALUES(puntaje_ponderado),
                    latencia_promedio_ms = VALUES(latencia_promedio_ms),
                    z_score_subsistema = VALUES(z_score_subsistema),
                    actualizado_en = VALUES(actualizado_en);

                -- 9) Exámenes Demo base completados (EX-SIM-DEMO-BASE-02..06) con calificaciones congruentes con respuestas_alumnos
                INSERT INTO examenes_hechos (
                    folio_examen, folio_inscripcion, curp, clave_plantel, codigo_eje, codigo_convocatoria,
                    fecha_programada, fecha_inicio, fecha_finalizacion, duracion_minutos, total_reactivos,
                    calificacion_obtenida, verificado_comite, resultados_publicados,
                    curp_evaluador_verifico, fecha_verificacion, codigo_estado
                )
                SELECT
                    d.folio_ex, d.folio_ins, d.curp, '18DCT0100F', d.eje, 'CONV2027',
                    '2027-05-06 09:00:00', d.f_ini, d.f_fin,
                    90, 5, d.calif, 1, 1,
                    (SELECT p.curp FROM personas p WHERE p.curp = 'DEMO010101HNNSEV04' LIMIT 1),
                    '2027-05-07 12:00:00', 'EVAL'
                FROM (
                    SELECT 'EX-SIM-DEMO-BASE-02' AS folio_ex, 'INS-DEMO-2027-02' AS folio_ins, 'DEMO010101HNNSAL02' AS curp, 'FIS' AS eje, 80.00 AS calif, '2027-05-06 09:05:00' AS f_ini, '2027-05-06 10:09:00' AS f_fin
                    UNION ALL SELECT 'EX-SIM-DEMO-BASE-03', 'INS-DEMO-2027-03', 'DEMO010101HNNSAL03', 'QUI', 80.00, '2027-05-06 09:05:00', '2027-05-06 10:03:00'
                    UNION ALL SELECT 'EX-SIM-DEMO-BASE-04', 'INS-DEMO-2027-04', 'DEMO010101HNNSAL04', 'BIO', 60.00, '2027-05-06 09:05:00', '2027-05-06 10:11:00'
                    UNION ALL SELECT 'EX-SIM-DEMO-BASE-05', 'INS-DEMO-2027-05', 'DEMO010101HNNSAL05', 'ADM', 80.00, '2027-05-06 09:05:00', '2027-05-06 10:15:00'
                    UNION ALL SELECT 'EX-SIM-DEMO-BASE-06', 'INS-DEMO-2027-06', 'DEMO010101HNNSAL06', 'MAT', 100.00, '2027-05-06 09:05:00', '2027-05-06 09:57:00'
                ) d
                WHERE EXISTS (SELECT 1 FROM alumnos a WHERE a.curp = d.curp)
                  AND EXISTS (SELECT 1 FROM inscripciones i WHERE i.folio_inscripcion = d.folio_ins)
                  AND EXISTS (SELECT 1 FROM alumno_elegibilidad_eje aee WHERE aee.curp = d.curp AND aee.codigo_eje = d.eje AND aee.codigo_convocatoria = 'CONV2027')
                  AND EXISTS (SELECT 1 FROM alumno_sede_registro asr WHERE asr.curp = d.curp AND asr.clave_plantel = '18DCT0100F' AND asr.codigo_convocatoria = 'CONV2027')
                  AND EXISTS (SELECT 1 FROM plantel_oferta_ejes poe WHERE poe.clave_plantel = '18DCT0100F' AND poe.codigo_eje = d.eje AND poe.codigo_convocatoria = 'CONV2027')
                ON DUPLICATE KEY UPDATE
                    fecha_inicio = VALUES(fecha_inicio),
                    fecha_finalizacion = VALUES(fecha_finalizacion),
                    total_reactivos = 5,
                    calificacion_obtenida = VALUES(calificacion_obtenida),
                    verificado_comite = 1,
                    resultados_publicados = 1,
                    curp_evaluador_verifico = VALUES(curp_evaluador_verifico),
                    fecha_verificacion = VALUES(fecha_verificacion),
                    codigo_estado = 'EVAL';

                -- 10) Reconstruir examenes_reactivos estrictamente monoeje (5 READEM01..25 del propio eje) para todos los EX-SIM-DEMO-*
                DELETE ra FROM respuestas_alumnos ra
                INNER JOIN examenes_hechos eh ON eh.folio_examen = ra.folio_examen
                WHERE eh.folio_examen LIKE 'EX-SIM-DEMO%';

                DELETE xr FROM examenes_reactivos xr
                INNER JOIN examenes_hechos eh ON eh.folio_examen = xr.folio_examen
                WHERE eh.folio_examen LIKE 'EX-SIM-DEMO%';

                UPDATE examenes_hechos
                SET total_reactivos = 5
                WHERE folio_examen LIKE 'EX-SIM-DEMO%';

                INSERT INTO examenes_reactivos (folio_examen, clave_reactivo, orden_presentacion, ponderacion)
                SELECT
                    eh.folio_examen,
                    m.clave_reactivo,
                    m.orden_presentacion,
                    1.00
                FROM examenes_hechos eh
                INNER JOIN (
                    SELECT 'MAT' AS codigo_eje, 'READEM01' AS clave_reactivo, 1 AS orden_presentacion
                    UNION ALL SELECT 'MAT', 'READEM02', 2
                    UNION ALL SELECT 'MAT', 'READEM03', 3
                    UNION ALL SELECT 'MAT', 'READEM04', 4
                    UNION ALL SELECT 'MAT', 'READEM05', 5
                    UNION ALL SELECT 'FIS', 'READEM06', 1
                    UNION ALL SELECT 'FIS', 'READEM07', 2
                    UNION ALL SELECT 'FIS', 'READEM08', 3
                    UNION ALL SELECT 'FIS', 'READEM09', 4
                    UNION ALL SELECT 'FIS', 'READEM10', 5
                    UNION ALL SELECT 'QUI', 'READEM11', 1
                    UNION ALL SELECT 'QUI', 'READEM12', 2
                    UNION ALL SELECT 'QUI', 'READEM13', 3
                    UNION ALL SELECT 'QUI', 'READEM14', 4
                    UNION ALL SELECT 'QUI', 'READEM15', 5
                    UNION ALL SELECT 'BIO', 'READEM16', 1
                    UNION ALL SELECT 'BIO', 'READEM17', 2
                    UNION ALL SELECT 'BIO', 'READEM18', 3
                    UNION ALL SELECT 'BIO', 'READEM19', 4
                    UNION ALL SELECT 'BIO', 'READEM20', 5
                    UNION ALL SELECT 'ADM', 'READEM21', 1
                    UNION ALL SELECT 'ADM', 'READEM22', 2
                    UNION ALL SELECT 'ADM', 'READEM23', 3
                    UNION ALL SELECT 'ADM', 'READEM24', 4
                    UNION ALL SELECT 'ADM', 'READEM25', 5
                ) m ON m.codigo_eje = eh.codigo_eje
                INNER JOIN reactivos r ON r.clave_reactivo = m.clave_reactivo
                WHERE eh.folio_examen LIKE 'EX-SIM-DEMO%';

                -- 11) Poblar respuestas_alumnos congruentes para los exámenes finalizados EX-SIM-DEMO-BASE-02..06
                INSERT INTO respuestas_alumnos (
                    folio_examen, clave_reactivo, letra_opcion_seleccionada, es_correcta, tiempo_respuesta_segundos
                )
                SELECT
                    xr.folio_examen,
                    xr.clave_reactivo,
                    CASE
                        WHEN (
                            (xr.folio_examen = 'EX-SIM-DEMO-BASE-06')
                            OR (xr.folio_examen IN ('EX-SIM-DEMO-BASE-02', 'EX-SIM-DEMO-BASE-03', 'EX-SIM-DEMO-BASE-05') AND xr.orden_presentacion <= 4)
                            OR (xr.folio_examen = 'EX-SIM-DEMO-BASE-04' AND xr.orden_presentacion <= 3)
                        ) THEN (
                            SELECT o.letra_opcion FROM opciones_respuesta o
                            WHERE o.clave_reactivo = xr.clave_reactivo AND o.es_correcta = 1
                            ORDER BY o.letra_opcion LIMIT 1
                        )
                        ELSE (
                            SELECT o.letra_opcion FROM opciones_respuesta o
                            WHERE o.clave_reactivo = xr.clave_reactivo AND o.es_correcta = 0
                            ORDER BY o.letra_opcion LIMIT 1
                        )
                    END AS letra_opcion_seleccionada,
                    CASE
                        WHEN (
                            (xr.folio_examen = 'EX-SIM-DEMO-BASE-06')
                            OR (xr.folio_examen IN ('EX-SIM-DEMO-BASE-02', 'EX-SIM-DEMO-BASE-03', 'EX-SIM-DEMO-BASE-05') AND xr.orden_presentacion <= 4)
                            OR (xr.folio_examen = 'EX-SIM-DEMO-BASE-04' AND xr.orden_presentacion <= 3)
                        ) THEN 1 ELSE 0
                    END AS es_correcta,
                    480 + (xr.orden_presentacion * 45) AS tiempo_respuesta_segundos
                FROM examenes_reactivos xr
                INNER JOIN examenes_hechos eh ON eh.folio_examen = xr.folio_examen
                WHERE eh.folio_examen IN (
                    'EX-SIM-DEMO-BASE-02',
                    'EX-SIM-DEMO-BASE-03',
                    'EX-SIM-DEMO-BASE-04',
                    'EX-SIM-DEMO-BASE-05',
                    'EX-SIM-DEMO-BASE-06'
                )
                ON DUPLICATE KEY UPDATE
                    letra_opcion_seleccionada = VALUES(letra_opcion_seleccionada),
                    es_correcta = VALUES(es_correcta),
                    tiempo_respuesta_segundos = VALUES(tiempo_respuesta_segundos);
            END
        ");

        // Actualizar sp_sanear_cuentas_demo (sin FK 1451, purga tablas hijas de contingencias y asignaciones evaluador, restaura READEM01..25 APRO y READEM26..30 REVI, restaura usuario_ejes canónicos)
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_sanear_cuentas_demo');
        DB::unprepared("
            CREATE PROCEDURE sp_sanear_cuentas_demo()
            BEGIN
                -- 1) Limpiar respuestas y evaluaciones de exámenes Demo/SBX
                DELETE ra FROM respuestas_alumnos ra
                INNER JOIN examenes_hechos eh ON ra.folio_examen = eh.folio_examen
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'EXAMEN' AND srt.clave_registro = eh.folio_examen
                WHERE eh.curp LIKE 'DEMO%'
                   OR eh.curp LIKE 'SBX%'
                   OR eh.folio_examen LIKE 'EX-SIM-DEMO%'
                   OR srt.clave_registro IS NOT NULL;

                DELETE er FROM evaluaciones_respuestas er
                INNER JOIN examenes_hechos eh ON er.folio_examen = eh.folio_examen
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'EXAMEN' AND srt.clave_registro = eh.folio_examen
                WHERE eh.curp LIKE 'DEMO%'
                   OR eh.curp LIKE 'SBX%'
                   OR eh.folio_examen LIKE 'EX-SIM-DEMO%'
                   OR srt.clave_registro IS NOT NULL;

                -- 2) Purgar tablas hijas de contingencias en orden hijo -> padre (cero FK 1451)
                DELETE rtc FROM reprogramacion_tipo_contingencia rtc
                INNER JOIN reprogramacion_ventana rv ON rtc.codigo_reprogramacion = rv.codigo_reprogramacion
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'EXAMEN' AND srt.clave_registro = rv.folio_examen
                WHERE rv.curp_alumno LIKE 'DEMO%'
                   OR rv.curp_alumno LIKE 'SBX%'
                   OR rv.curp_solicitante LIKE 'DEMO%'
                   OR rv.curp_solicitante LIKE 'SBX%'
                   OR rv.clave_plantel = '18DCT0100F'
                   OR rv.clave_plantel LIKE '18DEMO%'
                   OR srt.clave_registro IS NOT NULL;

                DELETE rea FROM reprogramacion_eje_afectado rea
                INNER JOIN reprogramacion_ventana rv ON rea.codigo_reprogramacion = rv.codigo_reprogramacion
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'EXAMEN' AND srt.clave_registro = rv.folio_examen
                WHERE rv.curp_alumno LIKE 'DEMO%'
                   OR rv.curp_alumno LIKE 'SBX%'
                   OR rv.curp_solicitante LIKE 'DEMO%'
                   OR rv.curp_solicitante LIKE 'SBX%'
                   OR rv.clave_plantel = '18DCT0100F'
                   OR rv.clave_plantel LIKE '18DEMO%'
                   OR srt.clave_registro IS NOT NULL;

                DELETE hrv FROM historial_reprogramacion_ventana hrv
                INNER JOIN reprogramacion_ventana rv ON hrv.codigo_reprogramacion = rv.codigo_reprogramacion
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'EXAMEN' AND srt.clave_registro = rv.folio_examen
                WHERE rv.curp_alumno LIKE 'DEMO%'
                   OR rv.curp_alumno LIKE 'SBX%'
                   OR rv.curp_solicitante LIKE 'DEMO%'
                   OR rv.curp_solicitante LIKE 'SBX%'
                   OR rv.clave_plantel = '18DCT0100F'
                   OR rv.clave_plantel LIKE '18DEMO%'
                   OR srt.clave_registro IS NOT NULL;

                DELETE re FROM reprogramacion_evidencia re
                INNER JOIN reprogramacion_ventana rv ON re.codigo_reprogramacion = rv.codigo_reprogramacion
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'EXAMEN' AND srt.clave_registro = rv.folio_examen
                WHERE rv.curp_alumno LIKE 'DEMO%'
                   OR rv.curp_alumno LIKE 'SBX%'
                   OR rv.curp_solicitante LIKE 'DEMO%'
                   OR rv.curp_solicitante LIKE 'SBX%'
                   OR rv.clave_plantel = '18DCT0100F'
                   OR rv.clave_plantel LIKE '18DEMO%'
                   OR srt.clave_registro IS NOT NULL;

                DELETE rv FROM reprogramacion_ventana rv
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'EXAMEN' AND srt.clave_registro = rv.folio_examen
                WHERE rv.curp_alumno LIKE 'DEMO%'
                   OR rv.curp_alumno LIKE 'SBX%'
                   OR rv.curp_solicitante LIKE 'DEMO%'
                   OR rv.curp_solicitante LIKE 'SBX%'
                   OR rv.clave_plantel = '18DCT0100F'
                   OR rv.clave_plantel LIKE '18DEMO%'
                   OR srt.clave_registro IS NOT NULL;

                -- 3) Purgar asignaciones de evaluadores Demo/SBX antes de purgar REASBX%
                DELETE rae FROM reactivo_asignacion_evaluador rae
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'REACTIVO_STEM' AND srt.clave_registro = rae.clave_reactivo
                WHERE rae.clave_reactivo LIKE 'READEM%'
                   OR rae.clave_reactivo LIKE 'REASBX%'
                   OR rae.curp_evaluador LIKE 'DEMO%'
                   OR rae.curp_evaluador LIKE 'SBX%'
                   OR srt.clave_registro IS NOT NULL;

                -- 4) Limpiar exámenes temporales y restablecer EX-SIM-DEMO-*
                DELETE xr FROM examenes_reactivos xr
                INNER JOIN examenes_hechos eh ON xr.folio_examen = eh.folio_examen
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'EXAMEN' AND srt.clave_registro = eh.folio_examen
                WHERE ((eh.curp LIKE 'DEMO%' OR eh.curp LIKE 'SBX%') AND eh.folio_examen NOT LIKE 'EX-SIM-DEMO%')
                   OR srt.clave_registro IS NOT NULL;

                DELETE eh FROM examenes_hechos eh
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'EXAMEN' AND srt.clave_registro = eh.folio_examen
                WHERE ((eh.curp LIKE 'DEMO%' OR eh.curp LIKE 'SBX%') AND eh.folio_examen NOT LIKE 'EX-SIM-DEMO%')
                   OR srt.clave_registro IS NOT NULL;

                UPDATE examenes_hechos eh
                SET eh.codigo_estado = 'PROG',
                    eh.fecha_inicio = NULL,
                    eh.fecha_finalizacion = NULL,
                    eh.calificacion_obtenida = NULL,
                    eh.verificado_comite = 0,
                    eh.resultados_publicados = 0,
                    eh.curp_evaluador_verifico = NULL,
                    eh.fecha_verificacion = NULL
                WHERE eh.curp LIKE 'DEMO%'
                   OR eh.folio_examen LIKE 'EX-SIM-DEMO%';

                -- 5) Limpiar reactivos STEM temporales (REASBX%)
                DELETE ra FROM respuestas_alumnos ra
                INNER JOIN reactivos r ON r.clave_reactivo = ra.clave_reactivo
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'REACTIVO_STEM' AND srt.clave_registro = r.clave_reactivo
                WHERE r.clave_reactivo LIKE 'REASBX%' OR srt.clave_registro IS NOT NULL;

                DELETE er FROM evaluaciones_respuestas er
                INNER JOIN reactivos r ON r.clave_reactivo = er.clave_reactivo
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'REACTIVO_STEM' AND srt.clave_registro = r.clave_reactivo
                WHERE r.clave_reactivo LIKE 'REASBX%' OR srt.clave_registro IS NOT NULL;

                DELETE xr FROM examenes_reactivos xr
                INNER JOIN reactivos r ON r.clave_reactivo = xr.clave_reactivo
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'REACTIVO_STEM' AND srt.clave_registro = r.clave_reactivo
                WHERE r.clave_reactivo LIKE 'REASBX%' OR srt.clave_registro IS NOT NULL;

                DELETE ij FROM imagenes_justificacion ij
                INNER JOIN reactivos r ON r.clave_reactivo = ij.clave_reactivo
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'REACTIVO_STEM' AND srt.clave_registro = r.clave_reactivo
                WHERE r.clave_reactivo LIKE 'REASBX%' OR srt.clave_registro IS NOT NULL;

                DELETE mr FROM metricas_reactivos mr
                INNER JOIN reactivos r ON r.clave_reactivo = mr.clave_reactivo
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'REACTIVO_STEM' AND srt.clave_registro = r.clave_reactivo
                WHERE r.clave_reactivo LIKE 'REASBX%' OR srt.clave_registro IS NOT NULL;

                DELETE o FROM opciones_respuesta o
                INNER JOIN reactivos r ON r.clave_reactivo = o.clave_reactivo
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'REACTIVO_STEM' AND srt.clave_registro = r.clave_reactivo
                WHERE r.clave_reactivo LIKE 'REASBX%' OR srt.clave_registro IS NOT NULL;

                DELETE r FROM reactivos r
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'REACTIVO_STEM' AND srt.clave_registro = r.clave_reactivo
                WHERE r.clave_reactivo LIKE 'REASBX%' OR srt.clave_registro IS NOT NULL;

                -- Restaurar estado oficial: READEM01..25 -> APRO, READEM26..30 -> REVI (sin [DEMO])
                UPDATE reactivos
                SET codigo_estado = 'APRO',
                    clave_plantel_autor = '18DCT0100F',
                    planteamiento = TRIM(REGEXP_REPLACE(planteamiento, '^\\\\[DEMO\\\\]\\\\s*', ''))
                WHERE clave_reactivo IN (
                    'READEM01','READEM02','READEM03','READEM04','READEM05',
                    'READEM06','READEM07','READEM08','READEM09','READEM10',
                    'READEM11','READEM12','READEM13','READEM14','READEM15',
                    'READEM16','READEM17','READEM18','READEM19','READEM20',
                    'READEM21','READEM22','READEM23','READEM24','READEM25'
                );

                UPDATE reactivos
                SET codigo_estado = 'REVI',
                    clave_plantel_autor = '18DCT0100F',
                    planteamiento = TRIM(REGEXP_REPLACE(planteamiento, '^\\\\[DEMO\\\\]\\\\s*', ''))
                WHERE clave_reactivo IN ('READEM26','READEM27','READEM28','READEM29','READEM30');

                -- 6) Limpiar reactivos psicométricos temporales (IQSBX%/VOCSBX%) y asegurar sin [DEMO]
                DELETE rap FROM respuestas_aspirantes_psi rap
                INNER JOIN reactivos_psicometricos rp ON rp.clave_reactivo_psi = rap.clave_reactivo_psi
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'REACTIVO_PSI' AND srt.clave_registro = rp.clave_reactivo_psi
                WHERE rp.clave_reactivo_psi LIKE 'IQSBX%'
                   OR rp.clave_reactivo_psi LIKE 'VOCSBX%'
                   OR srt.clave_registro IS NOT NULL;

                DELETE op FROM opciones_psicometricas op
                INNER JOIN reactivos_psicometricos rp ON rp.clave_reactivo_psi = op.clave_reactivo_psi
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'REACTIVO_PSI' AND srt.clave_registro = rp.clave_reactivo_psi
                WHERE rp.clave_reactivo_psi LIKE 'IQSBX%'
                   OR rp.clave_reactivo_psi LIKE 'VOCSBX%'
                   OR srt.clave_registro IS NOT NULL;

                DELETE rp FROM reactivos_psicometricos rp
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'REACTIVO_PSI' AND srt.clave_registro = rp.clave_reactivo_psi
                WHERE rp.clave_reactivo_psi LIKE 'IQSBX%'
                   OR rp.clave_reactivo_psi LIKE 'VOCSBX%'
                   OR srt.clave_registro IS NOT NULL;

                UPDATE reactivos_psicometricos
                SET activo = 1,
                    planteamiento = TRIM(REGEXP_REPLACE(planteamiento, '^\\\\[DEMO\\\\]\\\\s*', ''))
                WHERE clave_reactivo_psi LIKE 'IQDEM%' OR clave_reactivo_psi LIKE 'VOCDEM%';

                -- 7) Purgar vocacional/documentos/inscripciones temporales Demo/SBX
                DELETE FROM documentos_expedidos WHERE curp_destinatario LIKE 'DEMO%' OR curp_destinatario LIKE 'SBX%';
                DELETE rap FROM respuestas_aspirantes_psi rap INNER JOIN evaluaciones_aspirantes ea ON rap.folio_evaluacion_psi = ea.folio_evaluacion_psi WHERE ea.curp_alumno LIKE 'DEMO%' OR ea.curp_alumno LIKE 'SBX%';
                DELETE FROM evaluaciones_aspirantes WHERE curp_alumno LIKE 'DEMO%' OR curp_alumno LIKE 'SBX%';
                DELETE FROM alumno_insignia WHERE curp_alumno LIKE 'DEMO%' OR curp_alumno LIKE 'SBX%';
                DELETE FROM alumno_progreso_ronda WHERE curp_alumno LIKE 'DEMO%' OR curp_alumno LIKE 'SBX%';
                DELETE FROM alumno_creacion_n4 WHERE curp_alumno LIKE 'DEMO%' OR curp_alumno LIKE 'SBX%';
                DELETE FROM alumno_crisis_n5 WHERE curp_alumno LIKE 'DEMO%' OR curp_alumno LIKE 'SBX%';
                DELETE FROM alumno_fracaso WHERE curp_alumno LIKE 'DEMO%' OR curp_alumno LIKE 'SBX%';
                DELETE FROM perfil_consentimiento WHERE curp_alumno LIKE 'DEMO%' OR curp_alumno LIKE 'SBX%';
                DELETE FROM perfil_arquetipo WHERE curp_alumno LIKE 'DEMO%' OR curp_alumno LIKE 'SBX%';
                DELETE FROM perfil_macro_area_puntaje WHERE curp_alumno LIKE 'DEMO%' OR curp_alumno LIKE 'SBX%';
                DELETE FROM perfil_estimacion WHERE curp_alumno LIKE 'DEMO%' OR curp_alumno LIKE 'SBX%';
                DELETE pf FROM perfil_features pf INNER JOIN perfil_sesion ps ON pf.codigo_sesion_juego = ps.codigo_sesion_juego WHERE ps.curp_alumno LIKE 'DEMO%' OR ps.curp_alumno LIKE 'SBX%';
                DELETE ev FROM perfil_evento ev INNER JOIN perfil_sesion ps ON ev.codigo_sesion_juego = ps.codigo_sesion_juego WHERE ps.curp_alumno LIKE 'DEMO%' OR ps.curp_alumno LIKE 'SBX%';
                DELETE FROM perfil_sesion WHERE curp_alumno LIKE 'DEMO%' OR curp_alumno LIKE 'SBX%';
                DELETE FROM ranking_arcade_mision WHERE curp_alumno LIKE 'DEMO%' OR curp_alumno LIKE 'SBX%';
                DELETE FROM perfil_arcade_alias WHERE curp_alumno LIKE 'DEMO%' OR curp_alumno LIKE 'SBX%';
                DELETE FROM dictamenes_doble_arbitro WHERE curp_sustentante LIKE 'DEMO%' OR curp_sustentante LIKE 'SBX%';
                DELETE FROM seguimiento_egresados WHERE curp_alumno LIKE 'DEMO%' OR curp_alumno LIKE 'SBX%';

                DELETE ie FROM inscripciones_ejes ie
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'INSCRIPCION' AND srt.clave_registro = ie.folio_inscripcion
                INNER JOIN inscripciones i ON i.folio_inscripcion = ie.folio_inscripcion
                WHERE (srt.clave_registro IS NOT NULL OR i.curp_alumno LIKE 'SBX%')
                  AND i.folio_inscripcion NOT LIKE 'INS-DEMO-2027-%';

                DELETE rap FROM respuestas_aspirantes_psi rap
                INNER JOIN evaluaciones_aspirantes ea ON rap.folio_evaluacion_psi = ea.folio_evaluacion_psi
                INNER JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'INSCRIPCION' AND srt.clave_registro = ea.folio_inscripcion;

                DELETE ea FROM evaluaciones_aspirantes ea
                INNER JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'INSCRIPCION' AND srt.clave_registro = ea.folio_inscripcion;

                DELETE i FROM inscripciones i
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'INSCRIPCION' AND srt.clave_registro = i.folio_inscripcion
                WHERE (srt.clave_registro IS NOT NULL OR i.curp_alumno LIKE 'SBX%')
                  AND i.folio_inscripcion NOT LIKE 'INS-DEMO-2027-%';

                UPDATE inscripciones SET codigo_estado = 'CONF' WHERE folio_inscripcion LIKE 'INS-DEMO-2027-%';

                DELETE aee FROM alumno_elegibilidad_eje aee
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'ALUMNO' AND srt.clave_registro = aee.curp
                WHERE (srt.clave_registro IS NOT NULL OR aee.curp LIKE 'SBX%')
                  AND aee.curp NOT LIKE 'DEMO010101%';

                DELETE asr FROM alumno_sede_registro asr
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'ALUMNO' AND srt.clave_registro = asr.curp
                WHERE (srt.clave_registro IS NOT NULL OR asr.curp LIKE 'SBX%')
                  AND asr.curp NOT LIKE 'DEMO010101%';

                DELETE hap FROM historial_alumnos_plantel hap
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'ALUMNO' AND srt.clave_registro = hap.curp
                WHERE (srt.clave_registro IS NOT NULL OR hap.curp LIKE 'SBX%')
                  AND hap.curp NOT LIKE 'DEMO010101%';

                DELETE ue FROM usuario_ejes ue
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad IN ('ALUMNO', 'DOCENTE') AND srt.clave_registro = ue.curp
                WHERE (srt.clave_registro IS NOT NULL OR ue.curp LIKE 'SBX%')
                  AND ue.curp NOT LIKE 'DEMO010101%';

                DELETE up FROM usuario_planteles up
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad IN ('ALUMNO', 'DOCENTE') AND srt.clave_registro = up.curp
                WHERE (srt.clave_registro IS NOT NULL OR up.curp LIKE 'SBX%')
                  AND up.curp NOT LIKE 'DEMO010101%';

                DELETE ur FROM usuario_roles ur
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad IN ('ALUMNO', 'DOCENTE') AND srt.clave_registro = ur.curp
                WHERE (srt.clave_registro IS NOT NULL OR ur.curp LIKE 'SBX%')
                  AND ur.curp NOT LIKE 'DEMO010101%';

                DELETE upe FROM usuario_perfiles upe
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad IN ('ALUMNO', 'DOCENTE') AND srt.clave_registro = upe.curp
                WHERE (srt.clave_registro IS NOT NULL OR upe.curp LIKE 'SBX%')
                  AND upe.curp NOT LIKE 'DEMO010101%';

                DELETE usec FROM usuario_secciones_estado usec
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad IN ('ALUMNO', 'DOCENTE') AND srt.clave_registro = usec.curp
                WHERE (srt.clave_registro IS NOT NULL OR usec.curp LIKE 'SBX%')
                  AND usec.curp NOT LIKE 'DEMO010101%';

                DELETE pu FROM preferencias_usuario pu
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad IN ('ALUMNO', 'DOCENTE') AND srt.clave_registro = pu.curp
                WHERE (srt.clave_registro IS NOT NULL OR pu.curp LIKE 'SBX%')
                  AND pu.curp NOT LIKE 'DEMO010101%';

                DELETE a FROM alumnos a
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'ALUMNO' AND srt.clave_registro = a.curp
                WHERE (srt.clave_registro IS NOT NULL OR a.curp LIKE 'SBX%')
                  AND a.curp NOT LIKE 'DEMO010101%'
                  AND NOT EXISTS (SELECT 1 FROM inscripciones i WHERE i.curp_alumno = a.curp);

                DELETE hdp FROM historial_docentes_plantel hdp
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'DOCENTE' AND srt.clave_registro = hdp.curp
                WHERE (srt.clave_registro IS NOT NULL OR hdp.curp LIKE 'SBX%')
                  AND hdp.curp NOT LIKE 'DEMO010101%';

                DELETE pc FROM plantel_coordinadores pc
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'DOCENTE' AND srt.clave_registro = pc.curp_coordinador
                WHERE (srt.clave_registro IS NOT NULL OR pc.curp_coordinador LIKE 'SBX%')
                  AND pc.curp_coordinador NOT LIKE 'DEMO010101%';

                DELETE cdp FROM convocatoria_docentes_plantel cdp
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'DOCENTE' AND srt.clave_registro = cdp.curp_docente
                WHERE (srt.clave_registro IS NOT NULL OR cdp.curp_docente LIKE 'SBX%')
                  AND cdp.curp_docente NOT LIKE 'DEMO010101%';

                DELETE d FROM docentes d
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'DOCENTE' AND srt.clave_registro = d.curp
                WHERE (srt.clave_registro IS NOT NULL OR d.curp LIKE 'SBX%')
                  AND d.curp NOT LIKE 'DEMO010101%'
                  AND NOT EXISTS (SELECT 1 FROM reactivos r WHERE r.curp_autor = d.curp)
                  AND NOT EXISTS (SELECT 1 FROM inscripciones_ejes ie WHERE ie.curp_docente_asesor = d.curp);

                DELETE ca FROM cuentas_acceso ca
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad IN ('ALUMNO', 'DOCENTE') AND srt.clave_registro = ca.curp
                WHERE (srt.clave_registro IS NOT NULL OR ca.curp LIKE 'SBX%')
                  AND ca.curp NOT LIKE 'DEMO010101%'
                  AND NOT EXISTS (SELECT 1 FROM alumnos al WHERE al.curp = ca.curp)
                  AND NOT EXISTS (SELECT 1 FROM docentes dc WHERE dc.curp = ca.curp)
                  AND NOT EXISTS (SELECT 1 FROM convocatoria_planteles_participantes cpp WHERE cpp.curp_valido_por = ca.curp);

                DELETE p FROM personas p
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad IN ('ALUMNO', 'DOCENTE') AND srt.clave_registro = p.curp
                WHERE (srt.clave_registro IS NOT NULL OR p.curp LIKE 'SBX%')
                  AND p.curp NOT LIKE 'DEMO010101%'
                  AND NOT EXISTS (SELECT 1 FROM cuentas_acceso ca WHERE ca.curp = p.curp)
                  AND NOT EXISTS (SELECT 1 FROM alumnos al WHERE al.curp = p.curp)
                  AND NOT EXISTS (SELECT 1 FROM docentes dc WHERE dc.curp = p.curp)
                  AND NOT EXISTS (SELECT 1 FROM auditoria_eventos_atomicos aea WHERE aea.curp_actor = p.curp);

                -- 8) Restaurar identidades y usuario_ejes canónicos Demo
                UPDATE personas SET nombre = 'JUAN CARLOS', primer_apellido = 'HERNANDEZ', segundo_apellido = 'SALAZAR', codigo_genero = 'M', telefono = '3191234501', correo_electronico = 'demo.alumno@retoiguana.mx' WHERE curp = 'DEMO010101HNNSAL01';
                UPDATE alumnos SET numero_control_ems = 'DEMO-2027-01', semestre = 4 WHERE curp = 'DEMO010101HNNSAL01';
                UPDATE personas SET nombre = 'ALVARO DEMO', primer_apellido = 'MONTES', segundo_apellido = 'CASTILLO', codigo_genero = 'M', telefono = '3191234512', correo_electronico = 'alvaro.demo@retoiguana.mx' WHERE curp = 'DEMO010101HNNSAL02';
                UPDATE personas SET nombre = 'BEATRIZ DEMO', primer_apellido = 'SANDOVAL', segundo_apellido = 'LOPEZ', codigo_genero = 'F', telefono = '3191234513', correo_electronico = 'beatriz.demo@retoiguana.mx' WHERE curp = 'DEMO010101HNNSAL03';

                UPDATE personas SET nombre = 'FERNANDO', primer_apellido = 'SALGADO', segundo_apellido = 'RIOS', codigo_genero = 'M', correo_electronico = 'demo.director@retoiguana.mx', telefono = '3191234502' WHERE curp = 'DEMO010101HNNSDR02';
                UPDATE personas SET nombre = 'CARMEN', primer_apellido = 'DELGADILLO', segundo_apellido = 'LOPEZ', codigo_genero = 'F', correo_electronico = 'demo.coordinador@retoiguana.mx', telefono = '3191234503' WHERE curp = 'DEMO010101HNNSCO03';
                UPDATE personas SET nombre = 'MANUEL', primer_apellido = 'VALENZUELA', segundo_apellido = 'ORTIZ', codigo_genero = 'M', correo_electronico = 'demo.evaluador@retoiguana.mx', telefono = '3191234504' WHERE curp = 'DEMO010101HNNSEV04';
                UPDATE personas SET nombre = 'RICARDO', primer_apellido = 'MENDOZA', segundo_apellido = 'TORRES', codigo_genero = 'M', correo_electronico = 'demo.docente@retoiguana.mx', telefono = '3191234505' WHERE curp = 'DEMO010101HNNSDO05';
                UPDATE personas SET nombre = 'VALERIA', primer_apellido = 'RIOS', segundo_apellido = 'CASTILLO', codigo_genero = 'F', correo_electronico = 'demo.orientador@retoiguana.mx', telefono = '3191234507' WHERE curp = 'DEMO010101HNNSOR07';

                UPDATE cuentas_acceso SET activo = 1, correo_acceso = 'demo.director@retoiguana.mx' WHERE curp = 'DEMO010101HNNSDR02';
                UPDATE cuentas_acceso SET activo = 1, correo_acceso = 'demo.coordinador@retoiguana.mx' WHERE curp = 'DEMO010101HNNSCO03';
                UPDATE cuentas_acceso SET activo = 1, correo_acceso = 'demo.evaluador@retoiguana.mx' WHERE curp = 'DEMO010101HNNSEV04';
                UPDATE cuentas_acceso SET activo = 1, correo_acceso = 'demo.docente@retoiguana.mx' WHERE curp = 'DEMO010101HNNSDO05';
                UPDATE cuentas_acceso SET activo = 1, correo_acceso = 'demo.orientador@retoiguana.mx' WHERE curp = 'DEMO010101HNNSOR07';

                DELETE FROM usuario_ejes WHERE curp IN ('DEMO010101HNNSCO03', 'DEMO010101HNNSOR07', 'DEMO010101HNNSDR02');
                DELETE FROM usuario_ejes WHERE curp = 'DEMO010101HNNSDO05' AND codigo_eje NOT IN ('MAT', 'FIS', 'QUI');
                DELETE FROM usuario_ejes WHERE curp = 'DEMO010101HNNSDO06' AND codigo_eje NOT IN ('BIO', 'ADM');

                INSERT INTO usuario_ejes (curp, codigo_eje, activo, asignado_por_curp, fecha_asignacion)
                SELECT d.curp, d.codigo_eje, 1, 'DEMO010101HNNSDR02', NOW()
                FROM (
                    SELECT 'DEMO010101HNNSEV04' AS curp, 'MAT' AS codigo_eje
                    UNION ALL SELECT 'DEMO010101HNNSEV04', 'FIS'
                    UNION ALL SELECT 'DEMO010101HNNSEV04', 'QUI'
                    UNION ALL SELECT 'DEMO010101HNNSEV04', 'BIO'
                    UNION ALL SELECT 'DEMO010101HNNSEV04', 'ADM'
                    UNION ALL SELECT 'DEMO010101HNNSDO05', 'MAT'
                    UNION ALL SELECT 'DEMO010101HNNSDO05', 'FIS'
                    UNION ALL SELECT 'DEMO010101HNNSDO05', 'QUI'
                    UNION ALL SELECT 'DEMO010101HNNSDO06', 'BIO'
                    UNION ALL SELECT 'DEMO010101HNNSDO06', 'ADM'
                ) d
                WHERE EXISTS (SELECT 1 FROM personas p WHERE p.curp = d.curp)
                  AND EXISTS (SELECT 1 FROM cat_ejes_conocimiento ce WHERE ce.codigo_eje = d.codigo_eje)
                ON DUPLICATE KEY UPDATE
                    activo = 1,
                    asignado_por_curp = VALUES(asignado_por_curp),
                    fecha_asignacion = NOW();

                DELETE FROM sandbox_registros_temporales;

                CALL sp_sembrar_simulacion_demo_base();
            END
        ");

        // Actualizar sp_reiniciar_alumno_sandbox para purgar hijas de reprogramacion_ventana sin FK 1451
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_reiniciar_alumno_sandbox');
        DB::unprepared("
            CREATE PROCEDURE sp_reiniciar_alumno_sandbox(IN p_curp CHAR(18))
            BEGIN
                DECLARE v_curp VARCHAR(18);
                SET v_curp = UPPER(TRIM(COALESCE(p_curp, '')));

                IF v_curp NOT LIKE 'DEMO%' AND v_curp NOT LIKE 'SBX%' THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'sp_reiniciar_alumno_sandbox solo puede operar sobre cuentas DEMO o SBX.';
                END IF;

                DELETE ra FROM respuestas_alumnos ra
                INNER JOIN examenes_hechos eh ON ra.folio_examen = eh.folio_examen
                WHERE eh.curp = v_curp;

                DELETE er FROM evaluaciones_respuestas er
                INNER JOIN examenes_hechos eh ON er.folio_examen = eh.folio_examen
                WHERE eh.curp = v_curp;

                DELETE rtc FROM reprogramacion_tipo_contingencia rtc
                INNER JOIN reprogramacion_ventana rv ON rtc.codigo_reprogramacion = rv.codigo_reprogramacion
                WHERE rv.curp_alumno = v_curp;

                DELETE rea FROM reprogramacion_eje_afectado rea
                INNER JOIN reprogramacion_ventana rv ON rea.codigo_reprogramacion = rv.codigo_reprogramacion
                WHERE rv.curp_alumno = v_curp;

                DELETE hrv FROM historial_reprogramacion_ventana hrv
                INNER JOIN reprogramacion_ventana rv ON hrv.codigo_reprogramacion = rv.codigo_reprogramacion
                WHERE rv.curp_alumno = v_curp;

                DELETE re FROM reprogramacion_evidencia re
                INNER JOIN reprogramacion_ventana rv ON re.codigo_reprogramacion = rv.codigo_reprogramacion
                WHERE rv.curp_alumno = v_curp;

                DELETE FROM reprogramacion_ventana WHERE curp_alumno = v_curp;

                DELETE xr FROM examenes_reactivos xr
                INNER JOIN examenes_hechos eh ON xr.folio_examen = eh.folio_examen
                WHERE eh.curp = v_curp AND eh.folio_examen NOT LIKE 'EX-SIM-DEMO%';

                DELETE FROM examenes_hechos
                WHERE curp = v_curp AND folio_examen NOT LIKE 'EX-SIM-DEMO%';

                UPDATE examenes_hechos eh
                SET eh.codigo_estado = 'PROG',
                    eh.fecha_inicio = NULL,
                    eh.fecha_finalizacion = NULL,
                    eh.calificacion_obtenida = NULL,
                    eh.verificado_comite = 0,
                    eh.resultados_publicados = 0,
                    eh.curp_evaluador_verifico = NULL,
                    eh.fecha_verificacion = NULL
                WHERE eh.curp = v_curp;

                DELETE FROM documentos_expedidos WHERE curp_destinatario = v_curp;
                DELETE rap FROM respuestas_aspirantes_psi rap
                INNER JOIN evaluaciones_aspirantes ea ON rap.folio_evaluacion_psi = ea.folio_evaluacion_psi
                WHERE ea.curp_alumno = v_curp;
                DELETE FROM evaluaciones_aspirantes WHERE curp_alumno = v_curp;

                DELETE FROM alumno_insignia WHERE curp_alumno = v_curp;
                DELETE FROM alumno_progreso_ronda WHERE curp_alumno = v_curp;
                DELETE FROM alumno_creacion_n4 WHERE curp_alumno = v_curp;
                DELETE FROM alumno_crisis_n5 WHERE curp_alumno = v_curp;
                DELETE FROM alumno_fracaso WHERE curp_alumno = v_curp;
                DELETE FROM perfil_consentimiento WHERE curp_alumno = v_curp;
                DELETE FROM perfil_arquetipo WHERE curp_alumno = v_curp;
                DELETE FROM perfil_macro_area_puntaje WHERE curp_alumno = v_curp;
                DELETE FROM perfil_estimacion WHERE curp_alumno = v_curp;
                DELETE pf FROM perfil_features pf
                INNER JOIN perfil_sesion ps ON pf.codigo_sesion_juego = ps.codigo_sesion_juego
                WHERE ps.curp_alumno = v_curp;
                DELETE ev FROM perfil_evento ev
                INNER JOIN perfil_sesion ps ON ev.codigo_sesion_juego = ps.codigo_sesion_juego
                WHERE ps.curp_alumno = v_curp;
                DELETE FROM perfil_sesion WHERE curp_alumno = v_curp;
                DELETE FROM ranking_arcade_mision WHERE curp_alumno = v_curp;
                DELETE FROM perfil_arcade_alias WHERE curp_alumno = v_curp;
                DELETE FROM dictamenes_doble_arbitro WHERE curp_sustentante = v_curp;
                DELETE FROM seguimiento_egresados WHERE curp_alumno = v_curp;

                UPDATE inscripciones
                SET codigo_estado = 'CONF'
                WHERE curp_alumno = v_curp AND folio_inscripcion LIKE 'INS-DEMO-2027-%';

                INSERT IGNORE INTO inscripciones_ejes (folio_inscripcion, codigo_eje)
                SELECT i.folio_inscripcion, e.codigo_eje
                FROM inscripciones i
                CROSS JOIN cat_ejes_conocimiento e
                WHERE i.curp_alumno = v_curp AND e.activo = 1;
            END
        ");

        // Ejecutar saneamiento + siembra base coherente inmediatamente al migrar
        DB::statement('CALL sp_sanear_cuentas_demo()');
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS trg_reprogramacion_ventana_au_sync_fechas');

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_distribuir_reactivos_evaluadores_eje');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_actualizar_estado_asignacion_reactivo');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_registrar_reprogramacion_contingencia');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_registrar_tipo_reprogramacion');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_registrar_eje_reprogramacion');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_registrar_evidencia_reprogramacion');

        DB::unprepared('DROP VIEW IF EXISTS vw_reactivo_asignaciones_evaluador_historial');
        DB::unprepared('DROP VIEW IF EXISTS vw_reactivo_asignaciones_evaluador');
        DB::unprepared('DROP VIEW IF EXISTS vw_cat_tipos_contingencia');
        DB::unprepared('DROP VIEW IF EXISTS vw_reprogramacion_evidencias');
        DB::unprepared('DROP VIEW IF EXISTS vw_historial_reprogramaciones');
        DB::unprepared('DROP VIEW IF EXISTS vw_reprogramacion_tipos');
        DB::unprepared('DROP VIEW IF EXISTS vw_reprogramacion_ejes');
        DB::unprepared('DROP VIEW IF EXISTS vw_catalogo_carreras_orientacion');
        DB::unprepared('DROP VIEW IF EXISTS vw_perfil_macro_area_puntaje');
        DB::unprepared('DROP VIEW IF EXISTS vw_perfil_estimacion');

        DB::statement('DROP TABLE IF EXISTS reactivo_asignacion_evaluador');
        DB::statement('DROP TABLE IF EXISTS cat_estado_revision_reactivo');
        DB::statement('DROP TABLE IF EXISTS historial_reprogramacion_ventana');
        DB::statement('DROP TABLE IF EXISTS reprogramacion_eje_afectado');
        DB::statement('DROP TABLE IF EXISTS reprogramacion_tipo_contingencia');
        DB::statement('DROP TABLE IF EXISTS cat_tipo_contingencia');
        DB::statement('DROP TABLE IF EXISTS cat_carrera_orientacion');
        DB::statement('DROP TABLE IF EXISTS cat_nivel_formativo_carrera');

        $hasIdxEh = DB::selectOne("
            SELECT 1 AS existe FROM information_schema.STATISTICS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'examenes_hechos' AND INDEX_NAME = 'idx_eh_plantel_eje_estado'
            LIMIT 1
        ");
        if ($hasIdxEh) {
            DB::statement('ALTER TABLE examenes_hechos DROP INDEX idx_eh_plantel_eje_estado');
        }

        $hasUqPve = DB::selectOne("
            SELECT 1 AS existe FROM information_schema.STATISTICS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'plantel_ventana_eje' AND INDEX_NAME = 'uq_pve_conv_plantel_eje'
            LIMIT 1
        ");
        if ($hasUqPve) {
            DB::statement('ALTER TABLE plantel_ventana_eje DROP INDEX uq_pve_conv_plantel_eje');
        }

        foreach (['curp_subio', 'tamano_bytes', 'mime_type', 'nombre_original'] as $col) {
            $existe = DB::selectOne("
                SELECT 1 AS existe FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'reprogramacion_evidencia' AND COLUMN_NAME = ?
                LIMIT 1
            ", [$col]);
            if ($existe) {
                DB::statement("ALTER TABLE reprogramacion_evidencia DROP COLUMN {$col}");
            }
        }

        // Restaurar vw_reprogramaciones_ventana antes de eliminar columnas nuevas
        DB::unprepared('DROP VIEW IF EXISTS vw_reprogramaciones_ventana');
        DB::unprepared("
            CREATE VIEW vw_reprogramaciones_ventana AS
            SELECT
                rv.codigo_reprogramacion,
                rv.curp_alumno,
                CASE
                    WHEN rv.curp_alumno IS NOT NULL THEN CONCAT_WS(' ', p.nombre, p.primer_apellido, p.segundo_apellido)
                    ELSE CONCAT('Contingencia Institucional — Plantel ', COALESCE(pm.nombre, rv.clave_plantel, 'EMS'))
                END AS nombre_alumno,
                COALESCE(rv.clave_plantel, ap.clave_plantel_actual) AS clave_plantel,
                COALESCE(pm.nombre, rv.clave_plantel) AS nombre_plantel,
                rv.codigo_eje,
                COALESCE(ej.nombre, rv.codigo_eje, 'TODOS LOS EJES') AS nombre_eje,
                rv.folio_examen,
                rv.codigo_fase,
                rv.folio_telefonico,
                rv.motivo_solicitud,
                rv.codigo_estado,
                COALESCE(ce.nombre, rv.codigo_estado) AS nombre_estado,
                rv.fecha_solicitud,
                rv.fecha_nueva_asignada,
                rv.curp_aprobador,
                rv.observaciones_aprobador
            FROM reprogramacion_ventana rv
            LEFT JOIN personas p ON p.curp = rv.curp_alumno
            LEFT JOIN vw_alumnos_perfil ap ON ap.curp = rv.curp_alumno
            LEFT JOIN planteles_medio_superior pm ON pm.clave_plantel = COALESCE(rv.clave_plantel, ap.clave_plantel_actual)
            LEFT JOIN cat_ejes_conocimiento ej ON ej.codigo_eje = rv.codigo_eje
            LEFT JOIN cat_estado_reprogramacion ce ON ce.codigo_estado = rv.codigo_estado
            ORDER BY rv.fecha_solicitud DESC
        ");

        foreach (['desglose_afectacion', 'fecha_propuesta_fin', 'fecha_propuesta_inicio', 'fecha_incidencia', 'curp_solicitante', 'codigo_convocatoria'] as $col) {
            $existe = DB::selectOne("
                SELECT 1 AS existe FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'reprogramacion_ventana' AND COLUMN_NAME = ?
                LIMIT 1
            ", [$col]);
            if ($existe) {
                DB::statement("ALTER TABLE reprogramacion_ventana DROP COLUMN {$col}");
            }
        }

        // Restaurar vw_fases_convocatoria antes de eliminar es_fase_examen
        DB::unprepared('DROP VIEW IF EXISTS vw_fases_convocatoria');
        DB::unprepared("
            CREATE VIEW vw_fases_convocatoria AS
            SELECT
                f.codigo_fase,
                f.codigo_convocatoria,
                f.numero_fase,
                f.nombre,
                f.modalidad,
                f.sede,
                f.descripcion,
                f.regla_clave,
                f.fecha_inicio,
                f.fecha_fin,
                f.activa,
                IF(CURRENT_TIMESTAMP() BETWEEN f.fecha_inicio AND f.fecha_fin, 1, 0) AS activa_por_fecha,
                IF(f.activa = 1 OR CURRENT_TIMESTAMP() BETWEEN f.fecha_inicio AND f.fecha_fin, 1, 0) AS activa_efectiva
            FROM fases_convocatoria f
            ORDER BY f.numero_fase ASC
        ");

        $hasEsFaseExamen = DB::selectOne("
            SELECT 1 AS existe FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'fases_convocatoria' AND COLUMN_NAME = 'es_fase_examen'
            LIMIT 1
        ");
        if ($hasEsFaseExamen) {
            DB::statement('ALTER TABLE fases_convocatoria DROP COLUMN es_fase_examen');
        }

        DB::statement("DELETE FROM fases_convocatoria WHERE codigo_convocatoria = 'CONV2027' AND codigo_fase = 'FASE0VAL'");
    }
};
