<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Bandera es_sandbox en convocatorias (sin tocar datos productivos)
        if (! Schema::hasColumn('convocatorias', 'es_sandbox')) {
            DB::unprepared("
                ALTER TABLE convocatorias
                ADD COLUMN es_sandbox TINYINT(1) NOT NULL DEFAULT 0 AFTER permite_registro,
                ADD INDEX idx_conv_sandbox (es_sandbox, activo)
            ");
        }

        // Actualizar vw_convocatorias_activas para excluir convocatorias sandbox (ING-04)
        DB::unprepared("
            CREATE OR REPLACE VIEW vw_convocatorias_activas AS
            SELECT
                codigo_convocatoria,
                nombre,
                anio,
                periodo,
                lema,
                ruta_banner,
                ruta_logotipo,
                ruta_logo_institucional,
                ruta_logo_tecnm,
                institucion_convocante,
                objetivo_general,
                sitio_web,
                correo_contacto,
                redes_sociales,
                sede_campus,
                es_gratuita,
                fecha_inicio_inscripcion,
                fecha_cierre_inscripcion,
                fecha_evento,
                activo,
                permite_registro,
                es_sandbox
            FROM convocatorias
            WHERE activo = 1
              AND es_sandbox = 0
        ");

        // 2. Catálogos normalizados (0 ENUM, 0 AUTO_INCREMENT, utf8mb4_unicode_ci)
        DB::unprepared("
            CREATE TABLE IF NOT EXISTS cat_estados_apelacion (
                codigo VARCHAR(24) NOT NULL,
                nombre VARCHAR(100) NOT NULL,
                activo TINYINT(1) NOT NULL DEFAULT 1,
                PRIMARY KEY (codigo)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        DB::unprepared("
            INSERT IGNORE INTO cat_estados_apelacion (codigo, nombre, activo) VALUES
            ('ABIERTA', 'Apelación abierta pendiente de turno', 1),
            ('EN_REVISION', 'Apelación en revisión por evaluador externo', 1),
            ('RESUELTA', 'Apelación resuelta con dictamen definitivo', 1),
            ('DESECHADA', 'Apelación improcedente o desechada', 1)
        ");

        DB::unprepared("
            CREATE TABLE IF NOT EXISTS cat_niveles_ranking (
                codigo VARCHAR(32) NOT NULL,
                nombre VARCHAR(120) NOT NULL,
                orden TINYINT UNSIGNED NOT NULL DEFAULT 1,
                activo TINYINT(1) NOT NULL DEFAULT 1,
                PRIMARY KEY (codigo)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        DB::unprepared("
            INSERT IGNORE INTO cat_niveles_ranking (codigo, nombre, orden, activo) VALUES
            ('PLANTEL', 'Ranking Interno por Plantel EMS', 1, 1),
            ('SUBSISTEMA', 'Ranking por Subsistema Educativo', 2, 1),
            ('EJE_ESTATAL', 'Ranking Estatal por Eje de Conocimiento', 3, 1),
            ('GENERAL_ESTATAL', 'Ranking General Estatal Absoluto', 4, 1),
            ('MEDALLERO', 'Medallero Oficial Estatal (Oro, Plata y Bronce)', 5, 1)
        ");

        // 3. Reglas parametrizables de ranking por convocatoria
        DB::unprepared("
            CREATE TABLE IF NOT EXISTS ranking_reglas_convocatoria (
                id CHAR(26) NOT NULL COMMENT 'ULID',
                codigo_convocatoria VARCHAR(20) NOT NULL,
                umbral_minimo_plantel INT UNSIGNED NOT NULL DEFAULT 10,
                peso_fase_1_pct DECIMAL(5,2) NOT NULL DEFAULT 40.00,
                peso_fase_2_pct DECIMAL(5,2) NOT NULL DEFAULT 60.00,
                bloquear_con_apelaciones TINYINT(1) NOT NULL DEFAULT 1,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uq_ranking_reglas_conv (codigo_convocatoria),
                CONSTRAINT fk_ranking_reglas_conv FOREIGN KEY (codigo_convocatoria)
                    REFERENCES convocatorias(codigo_convocatoria) ON UPDATE CASCADE ON DELETE RESTRICT,
                CONSTRAINT chk_ranking_pesos_100 CHECK (peso_fase_1_pct + peso_fase_2_pct = 100.00)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // 4. Tabla de apelaciones de evaluación con bloqueo ABAC evaluador <> plantel alumno (PLT-05)
        DB::unprepared("
            CREATE TABLE IF NOT EXISTS evaluacion_apelaciones (
                id CHAR(26) NOT NULL COMMENT 'ULID',
                codigo_convocatoria VARCHAR(20) NOT NULL,
                folio_examen VARCHAR(30) NOT NULL,
                curp_alumno CHAR(18) NOT NULL,
                clave_plantel_alumno VARCHAR(30) NOT NULL,
                curp_evaluador CHAR(18) NULL,
                clave_plantel_evaluador VARCHAR(30) NULL,
                codigo_estado VARCHAR(24) NOT NULL DEFAULT 'ABIERTA',
                motivo VARCHAR(500) NOT NULL,
                resolucion TEXT NULL,
                creado_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                actualizado_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                INDEX idx_apel_conv_est (codigo_convocatoria, codigo_estado),
                INDEX idx_apel_folio (folio_examen),
                CONSTRAINT fk_apel_conv FOREIGN KEY (codigo_convocatoria)
                    REFERENCES convocatorias(codigo_convocatoria) ON UPDATE CASCADE ON DELETE RESTRICT,
                CONSTRAINT fk_apel_examen FOREIGN KEY (folio_examen)
                    REFERENCES examenes_hechos(folio_examen) ON UPDATE CASCADE ON DELETE RESTRICT,
                CONSTRAINT fk_apel_alumno FOREIGN KEY (curp_alumno)
                    REFERENCES personas(curp) ON UPDATE CASCADE ON DELETE RESTRICT,
                CONSTRAINT fk_apel_plantel_al FOREIGN KEY (clave_plantel_alumno)
                    REFERENCES planteles_medio_superior(clave_plantel) ON UPDATE CASCADE ON DELETE RESTRICT,
                CONSTRAINT fk_apel_evaluador FOREIGN KEY (curp_evaluador)
                    REFERENCES personas(curp) ON UPDATE CASCADE ON DELETE RESTRICT,
                CONSTRAINT fk_apel_plantel_ev FOREIGN KEY (clave_plantel_evaluador)
                    REFERENCES planteles_medio_superior(clave_plantel) ON UPDATE CASCADE ON DELETE RESTRICT,
                CONSTRAINT fk_apel_estado FOREIGN KEY (codigo_estado)
                    REFERENCES cat_estados_apelacion(codigo) ON UPDATE CASCADE ON DELETE RESTRICT,
                CONSTRAINT chk_apelacion_abac CHECK (clave_plantel_evaluador IS NULL OR clave_plantel_evaluador <> clave_plantel_alumno)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // 5. Maestro de snapshots de ranking consolidados
        DB::unprepared("
            CREATE TABLE IF NOT EXISTS ranking_snapshots (
                id CHAR(26) NOT NULL COMMENT 'ULID',
                codigo_convocatoria VARCHAR(20) NOT NULL,
                es_vigente TINYINT(1) NOT NULL DEFAULT 1,
                total_evaluados INT UNSIGNED NOT NULL DEFAULT 0,
                total_filas_detalle INT UNSIGNED NOT NULL DEFAULT 0,
                umbral_minimo_plantel INT UNSIGNED NOT NULL DEFAULT 10,
                actor_curp CHAR(18) NULL,
                hash_consolidacion CHAR(64) NOT NULL,
                consolidado_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                INDEX idx_rnk_snap_conv_vig (codigo_convocatoria, es_vigente, consolidado_at),
                CONSTRAINT fk_rnk_snap_conv FOREIGN KEY (codigo_convocatoria)
                    REFERENCES convocatorias(codigo_convocatoria) ON UPDATE CASCADE ON DELETE RESTRICT,
                CONSTRAINT fk_rnk_snap_actor FOREIGN KEY (actor_curp)
                    REFERENCES personas(curp) ON UPDATE CASCADE ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // 6. Detalle de los 5 niveles de ranking por snapshot
        DB::unprepared("
            CREATE TABLE IF NOT EXISTS ranking_snapshot_detalle (
                id CHAR(26) NOT NULL COMMENT 'ULID',
                snapshot_id CHAR(26) NOT NULL,
                codigo_convocatoria VARCHAR(20) NOT NULL,
                codigo_nivel VARCHAR(32) NOT NULL,
                participante_curp CHAR(18) NULL,
                clave_plantel VARCHAR(30) NULL,
                codigo_subsistema VARCHAR(50) NULL,
                codigo_eje VARCHAR(20) NULL,
                posicion INT UNSIGNED NOT NULL,
                puntaje_ponderado DECIMAL(10,4) NOT NULL DEFAULT 0.0000,
                aciertos_alta_complejidad INT UNSIGNED NOT NULL DEFAULT 0,
                tiempo_efectivo_ms BIGINT UNSIGNED NOT NULL DEFAULT 0,
                total_participantes INT UNSIGNED NOT NULL DEFAULT 1,
                es_elegible_premio TINYINT(1) NOT NULL DEFAULT 1,
                medalla VARCHAR(20) NULL,
                hash_fila CHAR(64) NOT NULL,
                consolidado_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                INDEX idx_rnk_det_snap_niv (snapshot_id, codigo_nivel, posicion),
                INDEX idx_rnk_det_conv_niv (codigo_convocatoria, codigo_nivel, posicion),
                INDEX idx_rnk_det_curp (participante_curp),
                CONSTRAINT fk_rnk_det_snap FOREIGN KEY (snapshot_id)
                    REFERENCES ranking_snapshots(id) ON UPDATE CASCADE ON DELETE CASCADE,
                CONSTRAINT fk_rnk_det_conv FOREIGN KEY (codigo_convocatoria)
                    REFERENCES convocatorias(codigo_convocatoria) ON UPDATE CASCADE ON DELETE RESTRICT,
                CONSTRAINT fk_rnk_det_niv FOREIGN KEY (codigo_nivel)
                    REFERENCES cat_niveles_ranking(codigo) ON UPDATE CASCADE ON DELETE RESTRICT,
                CONSTRAINT fk_rnk_det_curp FOREIGN KEY (participante_curp)
                    REFERENCES personas(curp) ON UPDATE CASCADE ON DELETE RESTRICT,
                CONSTRAINT fk_rnk_det_plantel FOREIGN KEY (clave_plantel)
                    REFERENCES planteles_medio_superior(clave_plantel) ON UPDATE CASCADE ON DELETE RESTRICT,
                CONSTRAINT fk_rnk_det_eje FOREIGN KEY (codigo_eje)
                    REFERENCES cat_ejes_conocimiento(codigo_eje) ON UPDATE CASCADE ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // 7. Corridas de auditoría forense (7 controles FOR-01..FOR-07)
        DB::unprepared("
            CREATE TABLE IF NOT EXISTS auditoria_forense_corridas (
                id CHAR(26) NOT NULL COMMENT 'ULID',
                codigo_convocatoria VARCHAR(20) NOT NULL,
                actor_curp CHAR(18) NULL,
                for_01_duplicados INT UNSIGNED NOT NULL DEFAULT 0,
                for_02_mismo_plantel INT UNSIGNED NOT NULL DEFAULT 0,
                for_03_post_cierre INT UNSIGNED NOT NULL DEFAULT 0,
                for_04_sandbox_en_prod INT UNSIGNED NOT NULL DEFAULT 0,
                for_05_conflicto_apelacion INT UNSIGNED NOT NULL DEFAULT 0,
                for_06_apelaciones_abiertas INT UNSIGNED NOT NULL DEFAULT 0,
                for_07_libro_maestro INT UNSIGNED NOT NULL DEFAULT 0,
                total_anomalias INT UNSIGNED NOT NULL DEFAULT 0,
                veredicto VARCHAR(10) NOT NULL,
                hash_corrida CHAR(64) NOT NULL,
                ejecutado_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                INDEX idx_aud_for_conv_fec (codigo_convocatoria, ejecutado_at),
                CONSTRAINT fk_aud_for_conv FOREIGN KEY (codigo_convocatoria)
                    REFERENCES convocatorias(codigo_convocatoria) ON UPDATE CASCADE ON DELETE RESTRICT,
                CONSTRAINT fk_aud_for_actor FOREIGN KEY (actor_curp)
                    REFERENCES personas(curp) ON UPDATE CASCADE ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // 8. Vistas CQRS (lectura exclusiva vw_*)
        DB::unprepared("
            CREATE OR REPLACE VIEW vw_resultados_evaluacion_consolidables AS
            SELECT
                h.folio_examen,
                h.codigo_convocatoria,
                COALESCE(c.es_sandbox, 0) AS es_sandbox,
                h.curp AS participante_curp,
                h.clave_plantel,
                p.codigo_subsistema,
                h.codigo_eje,
                CAST(COALESCE(h.calificacion_obtenida, 0) AS DECIMAL(10,4)) AS puntaje_ponderado,
                CAST(COALESCE(SUM(CASE WHEN ra.es_correcta = 1 AND r.nivel_dificultad >= 3 THEN 1 ELSE 0 END), 0) AS UNSIGNED) AS aciertos_alta_complejidad,
                GREATEST(0, COALESCE(TIMESTAMPDIFF(SECOND, h.fecha_inicio, h.fecha_finalizacion), 0) * 1000) AS tiempo_efectivo_ms,
                h.codigo_estado,
                h.fecha_inicio,
                h.fecha_finalizacion
            FROM examenes_hechos h
            INNER JOIN convocatorias c
                ON c.codigo_convocatoria = h.codigo_convocatoria
            INNER JOIN planteles_medio_superior p
                ON p.clave_plantel = h.clave_plantel
            LEFT JOIN respuestas_alumnos ra
                ON ra.folio_examen = h.folio_examen
            LEFT JOIN reactivos r
                ON r.clave_reactivo = ra.clave_reactivo
            WHERE h.codigo_estado IN ('ENTR', 'EVAL')
            GROUP BY
                h.folio_examen,
                h.codigo_convocatoria,
                c.es_sandbox,
                h.curp,
                h.clave_plantel,
                p.codigo_subsistema,
                h.codigo_eje,
                h.calificacion_obtenida,
                h.fecha_inicio,
                h.fecha_finalizacion,
                h.codigo_estado
        ");

        DB::unprepared("
            CREATE OR REPLACE VIEW vw_ranking_snapshots AS
            SELECT
                rs.id,
                rs.codigo_convocatoria,
                c.nombre AS nombre_convocatoria,
                c.es_sandbox,
                rs.es_vigente,
                rs.total_evaluados,
                rs.total_filas_detalle,
                rs.umbral_minimo_plantel,
                rs.actor_curp,
                rs.hash_consolidacion,
                rs.consolidado_at
            FROM ranking_snapshots rs
            INNER JOIN convocatorias c
                ON c.codigo_convocatoria = rs.codigo_convocatoria
            WHERE c.es_sandbox = 0
        ");

        DB::unprepared("
            CREATE OR REPLACE VIEW vw_ranking_snapshot_detalle AS
            SELECT
                d.id,
                d.snapshot_id,
                d.codigo_convocatoria,
                d.codigo_nivel,
                n.nombre AS nombre_nivel,
                d.participante_curp,
                d.clave_plantel,
                d.codigo_subsistema,
                d.codigo_eje,
                d.posicion,
                d.puntaje_ponderado,
                d.aciertos_alta_complejidad,
                d.tiempo_efectivo_ms,
                d.total_participantes,
                d.es_elegible_premio,
                d.medalla,
                d.hash_fila,
                d.consolidado_at
            FROM ranking_snapshot_detalle d
            INNER JOIN ranking_snapshots rs
                ON rs.id = d.snapshot_id
            INNER JOIN convocatorias c
                ON c.codigo_convocatoria = d.codigo_convocatoria
            INNER JOIN cat_niveles_ranking n
                ON n.codigo = d.codigo_nivel
            WHERE rs.es_vigente = 1
              AND c.es_sandbox = 0
        ");

        DB::unprepared("
            CREATE OR REPLACE VIEW vw_ranking_global_vigente AS
            SELECT
                codigo_convocatoria,
                participante_curp,
                clave_plantel,
                codigo_subsistema,
                posicion,
                puntaje_ponderado,
                aciertos_alta_complejidad,
                tiempo_efectivo_ms,
                es_elegible_premio,
                consolidado_at
            FROM vw_ranking_snapshot_detalle
            WHERE codigo_nivel = 'GENERAL_ESTATAL'
            ORDER BY posicion ASC
        ");

        DB::unprepared("
            CREATE OR REPLACE VIEW vw_ranking_plantel_vigente AS
            SELECT
                codigo_convocatoria,
                clave_plantel,
                participante_curp,
                posicion,
                puntaje_ponderado,
                aciertos_alta_complejidad,
                tiempo_efectivo_ms,
                consolidado_at
            FROM vw_ranking_snapshot_detalle
            WHERE codigo_nivel = 'PLANTEL'
            ORDER BY clave_plantel ASC, posicion ASC
        ");

        DB::unprepared("
            CREATE OR REPLACE VIEW vw_auditoria_forense_corridas AS
            SELECT
                a.id,
                a.codigo_convocatoria,
                c.nombre AS nombre_convocatoria,
                c.es_sandbox,
                a.actor_curp,
                a.for_01_duplicados,
                a.for_02_mismo_plantel,
                a.for_03_post_cierre,
                a.for_04_sandbox_en_prod,
                a.for_05_conflicto_apelacion,
                a.for_06_apelaciones_abiertas,
                a.for_07_libro_maestro,
                a.total_anomalias,
                a.veredicto,
                a.hash_corrida,
                a.ejecutado_at
            FROM auditoria_forense_corridas a
            INNER JOIN convocatorias c
                ON c.codigo_convocatoria = a.codigo_convocatoria
        ");

        DB::unprepared("
            CREATE OR REPLACE VIEW vw_evaluacion_apelaciones AS
            SELECT
                ap.id,
                ap.codigo_convocatoria,
                ap.folio_examen,
                ap.curp_alumno,
                ap.clave_plantel_alumno,
                ap.curp_evaluador,
                ap.clave_plantel_evaluador,
                ap.codigo_estado,
                ce.nombre AS nombre_estado,
                ap.motivo,
                ap.resolucion,
                ap.creado_at,
                ap.actualizado_at
            FROM evaluacion_apelaciones ap
            INNER JOIN cat_estados_apelacion ce
                ON ce.codigo = ap.codigo_estado
        ");

        DB::unprepared("
            CREATE OR REPLACE VIEW vw_planteles_activos AS
            SELECT
                clave_plantel,
                codigo_subsistema,
                nombre,
                nombre_corto,
                activo,
                participa_evento
            FROM planteles_medio_superior
            WHERE activo = 1
              AND deleted_at IS NULL
        ");

        // Vistas auxiliares SP-Only para fachada /api/v1/*
        DB::unprepared("
            CREATE OR REPLACE VIEW vw_v1_cuentas_sandbox AS
            SELECT
                ca.curp,
                ca.correo_acceso,
                ca.codigo_rol,
                ca.rol_activo,
                ca.activo,
                ca.cuenta_confirmada,
                ca.contrasena_hash,
                ca.token_sesion_activa,
                hap.clave_plantel
            FROM cuentas_acceso ca
            LEFT JOIN historial_alumnos_plantel hap
                ON hap.curp = ca.curp
               AND hap.codigo_estado = 'ACT'
        ");

        DB::unprepared("
            CREATE OR REPLACE VIEW vw_v1_examen_reactivos_asignados AS
            SELECT
                er.folio_examen,
                er.clave_reactivo,
                er.orden_presentacion,
                er.ponderacion,
                r.codigo_asignatura,
                r.planteamiento,
                r.ruta_imagen,
                r.nivel_dificultad,
                r.codigo_tipo_pregunta,
                r.requiere_evidencia,
                r.clave_plantel_autor,
                h.curp AS curp_alumno,
                h.clave_plantel AS clave_plantel_alumno,
                h.codigo_convocatoria,
                h.codigo_estado AS estado_examen,
                h.fecha_inicio,
                h.fecha_finalizacion,
                h.duracion_minutos
            FROM examenes_reactivos er
            INNER JOIN reactivos r
                ON r.clave_reactivo = er.clave_reactivo
            INNER JOIN examenes_hechos h
                ON h.folio_examen = er.folio_examen
        ");

        DB::unprepared("
            CREATE OR REPLACE VIEW vw_v1_opciones_respuesta AS
            SELECT
                clave_reactivo,
                letra_opcion,
                texto_opcion,
                ruta_imagen,
                es_correcta
            FROM opciones_respuesta
        ");

        DB::unprepared("
            CREATE OR REPLACE VIEW vw_v1_respuestas_alumnos AS
            SELECT
                folio_examen,
                clave_reactivo,
                letra_opcion_seleccionada,
                es_correcta,
                tiempo_respuesta_segundos,
                fecha_registro,
                ruta_evidencia_imagen,
                hash_sha256_evidencia
            FROM respuestas_alumnos
        ");

        // 9. Triggers USR-06 de inmutabilidad en respuestas_alumnos tras cierre de examen
        DB::unprepared('DROP TRIGGER IF EXISTS trg_respuestas_alumnos_bloqueo_insert');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_respuestas_alumnos_bloqueo_update');

        DB::unprepared("
            CREATE TRIGGER trg_respuestas_alumnos_bloqueo_insert
            BEFORE INSERT ON respuestas_alumnos
            FOR EACH ROW
            BEGIN
                DECLARE v_estado VARCHAR(15) DEFAULT NULL;
                DECLARE v_fecha_fin DATETIME DEFAULT NULL;

                SELECT codigo_estado, fecha_finalizacion
                  INTO v_estado, v_fecha_fin
                  FROM examenes_hechos
                 WHERE folio_examen = NEW.folio_examen
                 LIMIT 1;

                IF v_fecha_fin IS NOT NULL OR v_estado IN ('ENTR', 'EVAL', 'EXPI') THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'USR-06: Examen cerrado o expirado; no se permiten nuevas respuestas.';
                END IF;
            END
        ");

        DB::unprepared("
            CREATE TRIGGER trg_respuestas_alumnos_bloqueo_update
            BEFORE UPDATE ON respuestas_alumnos
            FOR EACH ROW
            BEGIN
                DECLARE v_estado VARCHAR(15) DEFAULT NULL;
                DECLARE v_fecha_fin DATETIME DEFAULT NULL;

                SELECT codigo_estado, fecha_finalizacion
                  INTO v_estado, v_fecha_fin
                  FROM examenes_hechos
                 WHERE folio_examen = NEW.folio_examen
                 LIMIT 1;

                IF v_fecha_fin IS NOT NULL OR v_estado IN ('ENTR', 'EVAL', 'EXPI') THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'USR-06: Examen cerrado o expirado; respuestas inmutables.';
                END IF;
            END
        ");

        // 10. Procedimientos Almacenados (SP-Only)
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_registrar_apelacion_evaluacion');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_auditar_cobertura_banco');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_consolidar_snapshot_ranking');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_ejecutar_auditoria_forense');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_v1_iniciar_o_reanudar_examen');

        DB::unprepared("
            CREATE PROCEDURE sp_registrar_apelacion_evaluacion(
                IN p_id CHAR(26),
                IN p_codigo_convocatoria VARCHAR(20),
                IN p_folio_examen VARCHAR(30),
                IN p_curp_alumno CHAR(18),
                IN p_clave_plantel_alumno VARCHAR(30),
                IN p_curp_evaluador CHAR(18),
                IN p_clave_plantel_evaluador VARCHAR(30),
                IN p_motivo VARCHAR(500)
            )
            BEGIN
                IF p_clave_plantel_evaluador IS NOT NULL AND p_clave_plantel_evaluador = p_clave_plantel_alumno THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'PLT-05: Conflicto de interés: el evaluador pertenece al mismo plantel que el alumno.';
                END IF;

                INSERT INTO evaluacion_apelaciones (
                    id, codigo_convocatoria, folio_examen, curp_alumno, clave_plantel_alumno,
                    curp_evaluador, clave_plantel_evaluador, codigo_estado, motivo, creado_at, actualizado_at
                ) VALUES (
                    p_id, p_codigo_convocatoria, p_folio_examen, p_curp_alumno, p_clave_plantel_alumno,
                    p_curp_evaluador, p_clave_plantel_evaluador, 'ABIERTA', p_motivo, NOW(), NOW()
                );

                SELECT * FROM vw_evaluacion_apelaciones WHERE id = p_id;
            END
        ");

        DB::unprepared("
            CREATE PROCEDURE sp_auditar_cobertura_banco(
                IN p_codigo_convocatoria VARCHAR(20),
                IN p_minimo_por_eje INT
            )
            BEGIN
                SELECT
                    cpp.clave_plantel AS plantel_evaluado,
                    ce.codigo_eje AS eje_tematico,
                    COUNT(DISTINCT r.clave_reactivo) AS reactivos_externos_disponibles,
                    IF(COUNT(DISTINCT r.clave_reactivo) >= p_minimo_por_eje, 'OK', 'INSUFICIENTE') AS estado_cobertura
                FROM convocatoria_planteles_participantes cpp
                INNER JOIN convocatoria_ejes ce
                    ON ce.codigo_convocatoria = cpp.codigo_convocatoria
                   AND ce.activo = 1
                LEFT JOIN asignaturas a
                    ON a.codigo_eje = ce.codigo_eje
                LEFT JOIN reactivos r
                    ON r.codigo_asignatura = a.codigo_asignatura
                   AND r.codigo_estado = 'APRO'
                   AND r.clave_plantel_autor <> cpp.clave_plantel
                WHERE cpp.codigo_convocatoria = p_codigo_convocatoria
                GROUP BY cpp.clave_plantel, ce.codigo_eje
                HAVING COUNT(DISTINCT r.clave_reactivo) < p_minimo_por_eje;
            END
        ");

        DB::unprepared("
            CREATE PROCEDURE sp_consolidar_snapshot_ranking(
                IN p_codigo_convocatoria VARCHAR(20),
                IN p_actor_curp CHAR(18)
            )
            BEGIN
                DECLARE v_es_sandbox TINYINT(1) DEFAULT 0;
                DECLARE v_bloquear TINYINT(1) DEFAULT 1;
                DECLARE v_umbral_plantel INT UNSIGNED DEFAULT 10;
                DECLARE v_apelaciones_abiertas INT UNSIGNED DEFAULT 0;
                DECLARE v_snapshot_id CHAR(26);
                DECLARE v_total_evaluados INT UNSIGNED DEFAULT 0;
                DECLARE v_total_filas INT UNSIGNED DEFAULT 0;
                DECLARE v_hash CHAR(64);

                DECLARE EXIT HANDLER FOR SQLEXCEPTION
                BEGIN
                    ROLLBACK;
                    RESIGNAL;
                END;

                IF NOT EXISTS (SELECT 1 FROM convocatorias WHERE codigo_convocatoria = p_codigo_convocatoria) THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'Convocatoria inexistente para consolidación de ranking.';
                END IF;

                SELECT COALESCE(es_sandbox, 0)
                  INTO v_es_sandbox
                  FROM convocatorias
                 WHERE codigo_convocatoria = p_codigo_convocatoria
                 LIMIT 1;

                IF v_es_sandbox = 1 THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'ING-04: Prohibido consolidar snapshot productivo para una convocatoria sandbox.';
                END IF;

                SELECT COALESCE(MAX(bloquear_con_apelaciones), 1),
                       COALESCE(MAX(umbral_minimo_plantel), 10)
                  INTO v_bloquear, v_umbral_plantel
                  FROM ranking_reglas_convocatoria
                 WHERE codigo_convocatoria = p_codigo_convocatoria;

                SELECT COUNT(*)
                  INTO v_apelaciones_abiertas
                  FROM evaluacion_apelaciones
                 WHERE codigo_convocatoria = p_codigo_convocatoria
                   AND codigo_estado IN ('ABIERTA', 'EN_REVISION');

                IF v_bloquear = 1 AND v_apelaciones_abiertas > 0 THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'RNK-01: Consolidación bloqueada por existir apelaciones abiertas.';
                END IF;

                SET v_snapshot_id = UPPER(LEFT(SHA2(CONCAT(p_codigo_convocatoria, '|', COALESCE(p_actor_curp, ''), '|', UUID(), '|', NOW(6)), 256), 26));
                SET v_hash = SHA2(CONCAT(v_snapshot_id, '|', p_codigo_convocatoria, '|', COALESCE(p_actor_curp, ''), '|', NOW()), 256);

                START TRANSACTION;

                UPDATE ranking_snapshots
                   SET es_vigente = 0
                 WHERE codigo_convocatoria = p_codigo_convocatoria
                   AND es_vigente = 1;

                INSERT INTO ranking_snapshots (
                    id, codigo_convocatoria, es_vigente, total_evaluados, total_filas_detalle,
                    umbral_minimo_plantel, actor_curp, hash_consolidacion, consolidado_at
                ) VALUES (
                    v_snapshot_id, p_codigo_convocatoria, 1, 0, 0,
                    v_umbral_plantel, p_actor_curp, v_hash, NOW()
                );

                -- Nivel 1: PLANTEL (ranking interno por plantel)
                INSERT INTO ranking_snapshot_detalle (
                    id, snapshot_id, codigo_convocatoria, codigo_nivel,
                    participante_curp, clave_plantel, codigo_subsistema, codigo_eje,
                    posicion, puntaje_ponderado, aciertos_alta_complejidad, tiempo_efectivo_ms,
                    total_participantes, es_elegible_premio, medalla, hash_fila, consolidado_at
                )
                SELECT
                    UPPER(LEFT(SHA2(CONCAT(v_snapshot_id, '|PLANTEL|', t.clave_plantel, '|', t.participante_curp), 256), 26)),
                    v_snapshot_id,
                    p_codigo_convocatoria,
                    'PLANTEL',
                    t.participante_curp,
                    t.clave_plantel,
                    t.codigo_subsistema,
                    NULL,
                    ROW_NUMBER() OVER (
                        PARTITION BY t.clave_plantel
                        ORDER BY t.puntaje_ponderado DESC,
                                 t.aciertos_alta_complejidad DESC,
                                 t.tiempo_efectivo_ms ASC,
                                 t.participante_curp ASC
                    ),
                    t.puntaje_ponderado,
                    t.aciertos_alta_complejidad,
                    t.tiempo_efectivo_ms,
                    1,
                    1,
                    NULL,
                    SHA2(CONCAT(v_snapshot_id, '|PLANTEL|', t.participante_curp, '|', t.puntaje_ponderado), 256),
                    NOW()
                FROM (
                    SELECT
                        participante_curp,
                        clave_plantel,
                        codigo_subsistema,
                        CAST(AVG(puntaje_ponderado) AS DECIMAL(10,4)) AS puntaje_ponderado,
                        SUM(aciertos_alta_complejidad) AS aciertos_alta_complejidad,
                        SUM(tiempo_efectivo_ms) AS tiempo_efectivo_ms
                    FROM vw_resultados_evaluacion_consolidables
                    WHERE codigo_convocatoria = p_codigo_convocatoria
                      AND es_sandbox = 0
                    GROUP BY participante_curp, clave_plantel, codigo_subsistema
                ) t;

                -- Nivel 2: SUBSISTEMA (ranking por subsistema educativo)
                INSERT INTO ranking_snapshot_detalle (
                    id, snapshot_id, codigo_convocatoria, codigo_nivel,
                    participante_curp, clave_plantel, codigo_subsistema, codigo_eje,
                    posicion, puntaje_ponderado, aciertos_alta_complejidad, tiempo_efectivo_ms,
                    total_participantes, es_elegible_premio, medalla, hash_fila, consolidado_at
                )
                SELECT
                    UPPER(LEFT(SHA2(CONCAT(v_snapshot_id, '|SUBSISTEMA|', t.codigo_subsistema, '|', t.participante_curp), 256), 26)),
                    v_snapshot_id,
                    p_codigo_convocatoria,
                    'SUBSISTEMA',
                    t.participante_curp,
                    t.clave_plantel,
                    t.codigo_subsistema,
                    NULL,
                    ROW_NUMBER() OVER (
                        PARTITION BY t.codigo_subsistema
                        ORDER BY t.puntaje_ponderado DESC,
                                 t.aciertos_alta_complejidad DESC,
                                 t.tiempo_efectivo_ms ASC,
                                 t.participante_curp ASC
                    ),
                    t.puntaje_ponderado,
                    t.aciertos_alta_complejidad,
                    t.tiempo_efectivo_ms,
                    1,
                    1,
                    NULL,
                    SHA2(CONCAT(v_snapshot_id, '|SUBSISTEMA|', t.participante_curp, '|', t.puntaje_ponderado), 256),
                    NOW()
                FROM (
                    SELECT
                        participante_curp,
                        clave_plantel,
                        codigo_subsistema,
                        CAST(AVG(puntaje_ponderado) AS DECIMAL(10,4)) AS puntaje_ponderado,
                        SUM(aciertos_alta_complejidad) AS aciertos_alta_complejidad,
                        SUM(tiempo_efectivo_ms) AS tiempo_efectivo_ms
                    FROM vw_resultados_evaluacion_consolidables
                    WHERE codigo_convocatoria = p_codigo_convocatoria
                      AND es_sandbox = 0
                    GROUP BY participante_curp, clave_plantel, codigo_subsistema
                ) t;

                -- Nivel 3: EJE_ESTATAL (ranking estatal por eje de conocimiento)
                INSERT INTO ranking_snapshot_detalle (
                    id, snapshot_id, codigo_convocatoria, codigo_nivel,
                    participante_curp, clave_plantel, codigo_subsistema, codigo_eje,
                    posicion, puntaje_ponderado, aciertos_alta_complejidad, tiempo_efectivo_ms,
                    total_participantes, es_elegible_premio, medalla, hash_fila, consolidado_at
                )
                SELECT
                    UPPER(LEFT(SHA2(CONCAT(v_snapshot_id, '|EJE_ESTATAL|', t.codigo_eje, '|', t.participante_curp), 256), 26)),
                    v_snapshot_id,
                    p_codigo_convocatoria,
                    'EJE_ESTATAL',
                    t.participante_curp,
                    t.clave_plantel,
                    t.codigo_subsistema,
                    t.codigo_eje,
                    ROW_NUMBER() OVER (
                        PARTITION BY t.codigo_eje
                        ORDER BY t.puntaje_ponderado DESC,
                                 t.aciertos_alta_complejidad DESC,
                                 t.tiempo_efectivo_ms ASC,
                                 t.participante_curp ASC
                    ),
                    t.puntaje_ponderado,
                    t.aciertos_alta_complejidad,
                    t.tiempo_efectivo_ms,
                    1,
                    1,
                    NULL,
                    SHA2(CONCAT(v_snapshot_id, '|EJE_ESTATAL|', t.codigo_eje, '|', t.participante_curp, '|', t.puntaje_ponderado), 256),
                    NOW()
                FROM (
                    SELECT
                        participante_curp,
                        clave_plantel,
                        codigo_subsistema,
                        codigo_eje,
                        CAST(AVG(puntaje_ponderado) AS DECIMAL(10,4)) AS puntaje_ponderado,
                        SUM(aciertos_alta_complejidad) AS aciertos_alta_complejidad,
                        SUM(tiempo_efectivo_ms) AS tiempo_efectivo_ms
                    FROM vw_resultados_evaluacion_consolidables
                    WHERE codigo_convocatoria = p_codigo_convocatoria
                      AND es_sandbox = 0
                    GROUP BY participante_curp, clave_plantel, codigo_subsistema, codigo_eje
                ) t;

                -- Nivel 4: GENERAL_ESTATAL (top global estatal)
                INSERT INTO ranking_snapshot_detalle (
                    id, snapshot_id, codigo_convocatoria, codigo_nivel,
                    participante_curp, clave_plantel, codigo_subsistema, codigo_eje,
                    posicion, puntaje_ponderado, aciertos_alta_complejidad, tiempo_efectivo_ms,
                    total_participantes, es_elegible_premio, medalla, hash_fila, consolidado_at
                )
                SELECT
                    UPPER(LEFT(SHA2(CONCAT(v_snapshot_id, '|GENERAL_ESTATAL|', t.participante_curp), 256), 26)),
                    v_snapshot_id,
                    p_codigo_convocatoria,
                    'GENERAL_ESTATAL',
                    t.participante_curp,
                    t.clave_plantel,
                    t.codigo_subsistema,
                    NULL,
                    ROW_NUMBER() OVER (
                        ORDER BY t.puntaje_ponderado DESC,
                                 t.aciertos_alta_complejidad DESC,
                                 t.tiempo_efectivo_ms ASC,
                                 t.participante_curp ASC
                    ),
                    t.puntaje_ponderado,
                    t.aciertos_alta_complejidad,
                    t.tiempo_efectivo_ms,
                    1,
                    1,
                    NULL,
                    SHA2(CONCAT(v_snapshot_id, '|GENERAL_ESTATAL|', t.participante_curp, '|', t.puntaje_ponderado), 256),
                    NOW()
                FROM (
                    SELECT
                        participante_curp,
                        clave_plantel,
                        codigo_subsistema,
                        CAST(AVG(puntaje_ponderado) AS DECIMAL(10,4)) AS puntaje_ponderado,
                        SUM(aciertos_alta_complejidad) AS aciertos_alta_complejidad,
                        SUM(tiempo_efectivo_ms) AS tiempo_efectivo_ms
                    FROM vw_resultados_evaluacion_consolidables
                    WHERE codigo_convocatoria = p_codigo_convocatoria
                      AND es_sandbox = 0
                    GROUP BY participante_curp, clave_plantel, codigo_subsistema
                ) t;

                -- Nivel 5: MEDALLERO (Top 3 General Estatal: Oro, Plata, Bronce)
                INSERT INTO ranking_snapshot_detalle (
                    id, snapshot_id, codigo_convocatoria, codigo_nivel,
                    participante_curp, clave_plantel, codigo_subsistema, codigo_eje,
                    posicion, puntaje_ponderado, aciertos_alta_complejidad, tiempo_efectivo_ms,
                    total_participantes, es_elegible_premio, medalla, hash_fila, consolidado_at
                )
                SELECT
                    UPPER(LEFT(SHA2(CONCAT(v_snapshot_id, '|MEDALLERO|', d.participante_curp), 256), 26)),
                    v_snapshot_id,
                    p_codigo_convocatoria,
                    'MEDALLERO',
                    d.participante_curp,
                    d.clave_plantel,
                    d.codigo_subsistema,
                    NULL,
                    d.posicion,
                    d.puntaje_ponderado,
                    d.aciertos_alta_complejidad,
                    d.tiempo_efectivo_ms,
                    1,
                    1,
                    CASE d.posicion
                        WHEN 1 THEN 'ORO'
                        WHEN 2 THEN 'PLATA'
                        ELSE 'BRONCE'
                    END,
                    SHA2(CONCAT(v_snapshot_id, '|MEDALLERO|', d.participante_curp, '|', d.posicion), 256),
                    NOW()
                FROM ranking_snapshot_detalle d
                WHERE d.snapshot_id = v_snapshot_id
                  AND d.codigo_nivel = 'GENERAL_ESTATAL'
                  AND d.posicion <= 3;

                SELECT COUNT(*)
                  INTO v_total_evaluados
                  FROM ranking_snapshot_detalle
                 WHERE snapshot_id = v_snapshot_id
                   AND codigo_nivel = 'GENERAL_ESTATAL';

                SELECT COUNT(*)
                  INTO v_total_filas
                  FROM ranking_snapshot_detalle
                 WHERE snapshot_id = v_snapshot_id;

                UPDATE ranking_snapshots
                   SET total_evaluados = v_total_evaluados,
                       total_filas_detalle = v_total_filas
                 WHERE id = v_snapshot_id;

                COMMIT;

                SELECT * FROM vw_ranking_snapshots WHERE id = v_snapshot_id;
            END
        ");

        DB::unprepared("
            CREATE PROCEDURE sp_ejecutar_auditoria_forense(
                IN p_codigo_convocatoria VARCHAR(20),
                IN p_actor_curp CHAR(18)
            )
            BEGIN
                DECLARE v_corrida_id CHAR(26);
                DECLARE v_for01 INT UNSIGNED DEFAULT 0;
                DECLARE v_for02 INT UNSIGNED DEFAULT 0;
                DECLARE v_for03 INT UNSIGNED DEFAULT 0;
                DECLARE v_for04 INT UNSIGNED DEFAULT 0;
                DECLARE v_for05 INT UNSIGNED DEFAULT 0;
                DECLARE v_for06 INT UNSIGNED DEFAULT 0;
                DECLARE v_for07_v34 INT UNSIGNED DEFAULT 0;
                DECLARE v_for07_leg INT UNSIGNED DEFAULT 0;
                DECLARE v_for07 INT UNSIGNED DEFAULT 0;
                DECLARE v_total INT UNSIGNED DEFAULT 0;
                DECLARE v_veredicto VARCHAR(10);
                DECLARE v_hash CHAR(64);

                IF NOT EXISTS (SELECT 1 FROM convocatorias WHERE codigo_convocatoria = p_codigo_convocatoria) THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'Convocatoria inexistente para auditoría forense.';
                END IF;

                -- FOR-01: Cero respuestas duplicadas por (folio_examen, clave_reactivo)
                SELECT COUNT(*) INTO v_for01
                FROM (
                    SELECT ra.folio_examen, ra.clave_reactivo
                    FROM respuestas_alumnos ra
                    INNER JOIN examenes_hechos h ON h.folio_examen = ra.folio_examen
                    WHERE h.codigo_convocatoria = p_codigo_convocatoria
                    GROUP BY ra.folio_examen, ra.clave_reactivo
                    HAVING COUNT(*) > 1
                ) t1;

                -- FOR-02: Cero reactivos asignados del mismo plantel de origen (PLT-02)
                SELECT COUNT(*) INTO v_for02
                FROM examenes_reactivos er
                INNER JOIN reactivos r ON r.clave_reactivo = er.clave_reactivo
                INNER JOIN examenes_hechos h ON h.folio_examen = er.folio_examen
                WHERE h.codigo_convocatoria = p_codigo_convocatoria
                  AND r.clave_plantel_autor = h.clave_plantel;

                -- FOR-03: Cero respuestas registradas después de fecha_finalizacion (USR-06)
                SELECT COUNT(*) INTO v_for03
                FROM respuestas_alumnos ra
                INNER JOIN examenes_hechos h ON h.folio_examen = ra.folio_examen
                WHERE h.codigo_convocatoria = p_codigo_convocatoria
                  AND h.fecha_finalizacion IS NOT NULL
                  AND ra.fecha_registro > h.fecha_finalizacion;

                -- FOR-04: Cero contaminación de es_sandbox = 1 en ranking productivo (ING-04)
                SELECT COUNT(*) INTO v_for04
                FROM ranking_snapshots rs
                INNER JOIN convocatorias c ON c.codigo_convocatoria = rs.codigo_convocatoria
                WHERE rs.codigo_convocatoria = p_codigo_convocatoria
                  AND c.es_sandbox = 1;

                -- FOR-05: Cero conflictos de interés evaluador-plantel en apelaciones (PLT-05)
                SELECT COUNT(*) INTO v_for05
                FROM evaluacion_apelaciones ap
                WHERE ap.codigo_convocatoria = p_codigo_convocatoria
                  AND ap.clave_plantel_evaluador IS NOT NULL
                  AND ap.clave_plantel_evaluador = ap.clave_plantel_alumno;

                -- FOR-06: Cero apelaciones abiertas en convocatoria consolidada (RNK-01)
                SELECT COUNT(*) INTO v_for06
                FROM evaluacion_apelaciones ap
                WHERE ap.codigo_convocatoria = p_codigo_convocatoria
                  AND ap.codigo_estado IN ('ABIERTA', 'EN_REVISION');

                -- FOR-07: Cero duplicados en Libro Maestro (v3.4 + legado)
                SELECT COUNT(*) INTO v_for07_v34
                FROM (
                    SELECT h.codigo_libro, h.numero_hoja, e.numero_registro_en_hoja
                    FROM doc_emisiones_reconocimientos e
                    INNER JOIN doc_libro_maestro_hojas h ON h.id = e.hoja_id
                    WHERE e.codigo_convocatoria = p_codigo_convocatoria
                    GROUP BY h.codigo_libro, h.numero_hoja, e.numero_registro_en_hoja
                    HAVING COUNT(*) > 1
                ) t7a;

                SELECT COUNT(*) INTO v_for07_leg
                FROM (
                    SELECT numero_libro, numero_hoja, numero_registro_hoja
                    FROM documentos_expedidos
                    WHERE codigo_convocatoria = p_codigo_convocatoria
                    GROUP BY numero_libro, numero_hoja, numero_registro_hoja
                    HAVING COUNT(*) > 1
                ) t7b;

                SET v_for07 = v_for07_v34 + v_for07_leg;
                SET v_total = v_for01 + v_for02 + v_for03 + v_for04 + v_for05 + v_for06 + v_for07;
                SET v_veredicto = IF(v_total = 0, 'GO', 'NO-GO');
                SET v_corrida_id = UPPER(LEFT(SHA2(CONCAT('FORENSE|', p_codigo_convocatoria, '|', UUID(), '|', NOW(6)), 256), 26));
                SET v_hash = SHA2(CONCAT(v_corrida_id, '|', p_codigo_convocatoria, '|', v_total, '|', v_veredicto), 256);

                INSERT INTO auditoria_forense_corridas (
                    id, codigo_convocatoria, actor_curp,
                    for_01_duplicados, for_02_mismo_plantel, for_03_post_cierre,
                    for_04_sandbox_en_prod, for_05_conflicto_apelacion, for_06_apelaciones_abiertas,
                    for_07_libro_maestro, total_anomalias, veredicto, hash_corrida, ejecutado_at
                ) VALUES (
                    v_corrida_id, p_codigo_convocatoria, p_actor_curp,
                    v_for01, v_for02, v_for03,
                    v_for04, v_for05, v_for06,
                    v_for07, v_total, v_veredicto, v_hash, NOW()
                );

                SELECT * FROM vw_auditoria_forense_corridas WHERE id = v_corrida_id;
            END
        ");

        DB::unprepared("
            CREATE PROCEDURE sp_v1_iniciar_o_reanudar_examen(
                IN p_curp CHAR(18),
                IN p_es_sandbox TINYINT(1),
                IN p_limite_reactivos SMALLINT
            )
            BEGIN
                DECLARE v_folio_examen VARCHAR(30) DEFAULT NULL;
                DECLARE v_folio_inscripcion VARCHAR(25) DEFAULT NULL;
                DECLARE v_clave_plantel VARCHAR(30) DEFAULT NULL;
                DECLARE v_codigo_eje VARCHAR(20) DEFAULT NULL;
                DECLARE v_codigo_conv VARCHAR(20) DEFAULT NULL;
                DECLARE v_count_reactivos INT DEFAULT 0;
                DECLARE v_limite INT DEFAULT 10;

                SET v_limite = IF(p_limite_reactivos IS NULL OR p_limite_reactivos <= 0, 10, p_limite_reactivos);

                -- Buscar examen existente del alumno en convocatoria del tipo solicitado
                SELECT h.folio_examen, h.clave_plantel, h.codigo_eje, h.codigo_convocatoria
                  INTO v_folio_examen, v_clave_plantel, v_codigo_eje, v_codigo_conv
                  FROM examenes_hechos h
                  INNER JOIN convocatorias c ON c.codigo_convocatoria = h.codigo_convocatoria
                 WHERE h.curp = p_curp
                   AND COALESCE(c.es_sandbox, 0) = p_es_sandbox
                 ORDER BY FIELD(h.codigo_estado, 'INIC', 'PROG', 'ENTR', 'EVAL', 'EXPI'), h.fecha_programada DESC
                 LIMIT 1;

                -- Si no existe aún, crearlo a partir de su inscripción activa
                IF v_folio_examen IS NULL THEN
                    SELECT i.folio_inscripcion, i.clave_plantel, i.codigo_convocatoria, ie.codigo_eje
                      INTO v_folio_inscripcion, v_clave_plantel, v_codigo_conv, v_codigo_eje
                      FROM inscripciones i
                      INNER JOIN convocatorias c ON c.codigo_convocatoria = i.codigo_convocatoria
                      INNER JOIN inscripciones_ejes ie ON ie.folio_inscripcion = i.folio_inscripcion
                     WHERE i.curp_alumno = p_curp
                       AND COALESCE(c.es_sandbox, 0) = p_es_sandbox
                     ORDER BY i.fecha_inscripcion DESC
                     LIMIT 1;

                    IF v_folio_inscripcion IS NULL THEN
                        SIGNAL SQLSTATE '45000'
                            SET MESSAGE_TEXT = 'No existe inscripción vigente para iniciar examen.';
                    END IF;

                    SET v_folio_examen = CONCAT('EXV1-', UPPER(LEFT(SHA2(CONCAT(p_curp, '|', v_codigo_conv, '|', v_codigo_eje), 256), 20)));

                    INSERT INTO examenes_hechos (
                        folio_examen, folio_inscripcion, curp, clave_plantel, codigo_eje,
                        codigo_convocatoria, fecha_programada, fecha_inicio, duracion_minutos,
                        total_reactivos, codigo_estado
                    ) VALUES (
                        v_folio_examen, v_folio_inscripcion, p_curp, v_clave_plantel, v_codigo_eje,
                        v_codigo_conv, NOW(), NOW(), 90, v_limite, 'INIC'
                    );
                ELSE
                    UPDATE examenes_hechos
                       SET fecha_inicio = COALESCE(fecha_inicio, NOW()),
                           codigo_estado = 'INIC'
                     WHERE folio_examen = v_folio_examen
                       AND codigo_estado = 'PROG';
                END IF;

                -- Garantizar asignación de reactivos con exclusión estricta por plantel (PLT-02)
                SELECT COUNT(*) INTO v_count_reactivos
                  FROM examenes_reactivos
                 WHERE folio_examen = v_folio_examen;

                IF v_count_reactivos = 0 THEN
                    INSERT IGNORE INTO examenes_reactivos (folio_examen, clave_reactivo, orden_presentacion, ponderacion)
                    SELECT
                        v_folio_examen,
                        t.clave_reactivo,
                        ROW_NUMBER() OVER (ORDER BY t.clave_reactivo ASC),
                        10.00
                    FROM (
                        SELECT r.clave_reactivo
                          FROM reactivos r
                          INNER JOIN asignaturas a ON a.codigo_asignatura = r.codigo_asignatura
                         WHERE a.codigo_eje = v_codigo_eje
                           AND r.codigo_estado = 'APRO'
                           AND r.clave_plantel_autor <> v_clave_plantel
                         ORDER BY RAND()
                         LIMIT 10
                    ) t;

                    UPDATE examenes_hechos
                       SET total_reactivos = (SELECT COUNT(*) FROM examenes_reactivos WHERE folio_examen = v_folio_examen)
                     WHERE folio_examen = v_folio_examen;
                END IF;

                SELECT * FROM vw_examenes_asignados WHERE folio_examen = v_folio_examen;
            END
        ");
    }

    public function down(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_v1_iniciar_o_reanudar_examen');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_ejecutar_auditoria_forense');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_consolidar_snapshot_ranking');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_auditar_cobertura_banco');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_registrar_apelacion_evaluacion');

        DB::unprepared('DROP TRIGGER IF EXISTS trg_respuestas_alumnos_bloqueo_update');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_respuestas_alumnos_bloqueo_insert');

        DB::unprepared('DROP VIEW IF EXISTS vw_v1_respuestas_alumnos');
        DB::unprepared('DROP VIEW IF EXISTS vw_v1_opciones_respuesta');
        DB::unprepared('DROP VIEW IF EXISTS vw_v1_examen_reactivos_asignados');
        DB::unprepared('DROP VIEW IF EXISTS vw_v1_cuentas_sandbox');
        DB::unprepared('DROP VIEW IF EXISTS vw_planteles_activos');
        DB::unprepared('DROP VIEW IF EXISTS vw_evaluacion_apelaciones');
        DB::unprepared('DROP VIEW IF EXISTS vw_auditoria_forense_corridas');
        DB::unprepared('DROP VIEW IF EXISTS vw_ranking_plantel_vigente');
        DB::unprepared('DROP VIEW IF EXISTS vw_ranking_global_vigente');
        DB::unprepared('DROP VIEW IF EXISTS vw_ranking_snapshot_detalle');
        DB::unprepared('DROP VIEW IF EXISTS vw_ranking_snapshots');
        DB::unprepared('DROP VIEW IF EXISTS vw_resultados_evaluacion_consolidables');

        DB::unprepared('DROP TABLE IF EXISTS auditoria_forense_corridas');
        DB::unprepared('DROP TABLE IF EXISTS ranking_snapshot_detalle');
        DB::unprepared('DROP TABLE IF EXISTS ranking_snapshots');
        DB::unprepared('DROP TABLE IF EXISTS evaluacion_apelaciones');
        DB::unprepared('DROP TABLE IF EXISTS ranking_reglas_convocatoria');
        DB::unprepared('DROP TABLE IF EXISTS cat_niveles_ranking');
        DB::unprepared('DROP TABLE IF EXISTS cat_estados_apelacion');
    }
};
