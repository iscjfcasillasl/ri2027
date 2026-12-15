<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. sp_rbac_actualizar_usuario: Validaciones preliminares SIN transacción + handler de rollback atómico
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_rbac_actualizar_usuario');
        DB::unprepared(<<<'SQL'
            CREATE PROCEDURE sp_rbac_actualizar_usuario(
                IN p_curp_actor CHAR(18),
                IN p_curp_objetivo CHAR(18),
                IN p_nombre VARCHAR(100),
                IN p_primer_apellido VARCHAR(80),
                IN p_segundo_apellido VARCHAR(80),
                IN p_correo VARCHAR(150),
                IN p_telefono VARCHAR(20),
                IN p_contrasena_hash VARCHAR(255),
                IN p_clave_plantel VARCHAR(30),
                IN p_permitir_mismo_nivel TINYINT(1)
            )
            BEGIN
                DECLARE v_es_canonico TINYINT(1) DEFAULT 0;
                DECLARE EXIT HANDLER FOR SQLEXCEPTION
                BEGIN
                    ROLLBACK;
                    RESIGNAL;
                END;

                -- A. Validaciones de Sandbox y Cuentas Demo sin abrir transacción
                IF UPPER(TRIM(p_curp_actor)) LIKE 'DEMO%'
                   AND NOT (
                       UPPER(TRIM(p_curp_objetivo)) LIKE 'DEMO%'
                       OR EXISTS (
                           SELECT 1 FROM sandbox_registros_temporales srt
                           WHERE srt.tipo_entidad IN ('ALUMNO', 'DOCENTE')
                             AND srt.clave_registro = UPPER(TRIM(p_curp_objetivo))
                       )
                   ) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[403] Las cuentas Demo solo pueden gestionar registros Demo del entorno Sandbox.';
                END IF;

                IF TRIM(COALESCE(p_contrasena_hash, '')) <> ''
                   AND (
                       UPPER(TRIM(p_curp_actor)) LIKE 'DEMO%'
                       OR UPPER(TRIM(p_curp_objetivo)) LIKE 'DEMO%'
                       OR EXISTS (
                           SELECT 1 FROM sandbox_registros_temporales srt
                           WHERE srt.tipo_entidad IN ('ALUMNO', 'DOCENTE')
                             AND srt.clave_registro = UPPER(TRIM(p_curp_objetivo))
                       )
                   ) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[403] En el entorno Sandbox o cuentas Demo está prohibido modificar contraseñas.';
                END IF;

                -- B. Validación de permisos RBAC y jerarquía sin abrir transacción
                CALL sp_rbac_validar_gestion_usuario(p_curp_actor, p_curp_objetivo, p_permitir_mismo_nivel, NULL, 1);

                IF TRIM(COALESCE(p_nombre, '')) = '' OR TRIM(COALESCE(p_primer_apellido, '')) = '' OR TRIM(COALESCE(p_correo, '')) = '' THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[422] Nombre, primer apellido y correo son obligatorios.';
                END IF;

                IF EXISTS (SELECT 1 FROM cuentas_acceso WHERE correo_acceso = TRIM(p_correo) AND curp <> p_curp_objetivo) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[409] El correo institucional ya está asignado a otra cuenta.';
                END IF;

                -- C. Transacción atómica de escritura con handler seguro
                START TRANSACTION;

                SELECT COALESCE(es_canonico, 0) INTO v_es_canonico
                FROM cuentas_acceso WHERE curp = p_curp_objetivo FOR UPDATE;

                UPDATE personas
                SET nombre = TRIM(p_nombre),
                    primer_apellido = TRIM(p_primer_apellido),
                    segundo_apellido = NULLIF(TRIM(COALESCE(p_segundo_apellido, '')), ''),
                    correo_electronico = LOWER(TRIM(p_correo)),
                    telefono = COALESCE(NULLIF(TRIM(COALESCE(p_telefono, '')), ''), telefono)
                WHERE curp = p_curp_objetivo;

                UPDATE cuentas_acceso
                SET correo_acceso = LOWER(TRIM(p_correo)),
                    contrasena_hash = CASE WHEN TRIM(COALESCE(p_contrasena_hash, '')) <> '' THEN p_contrasena_hash ELSE contrasena_hash END
                WHERE curp = p_curp_objetivo;

                IF TRIM(COALESCE(p_clave_plantel, '')) <> '' AND v_es_canonico = 0 THEN
                    UPDATE usuario_planteles SET es_principal = 0 WHERE curp = p_curp_objetivo;
                    INSERT INTO usuario_planteles (curp, clave_plantel, es_principal, activo, asignado_por_curp, fecha_asignacion)
                    VALUES (p_curp_objetivo, UPPER(TRIM(p_clave_plantel)), 1, 1, p_curp_actor, NOW())
                    ON DUPLICATE KEY UPDATE
                        es_principal = 1,
                        activo = 1,
                        asignado_por_curp = p_curp_actor,
                        fecha_asignacion = NOW();

                    UPDATE docentes
                    SET clave_plantel_adscripcion = UPPER(TRIM(p_clave_plantel))
                    WHERE curp = p_curp_objetivo;
                END IF;

                COMMIT;
                SELECT * FROM vw_usuarios_roles_asignacion WHERE curp = p_curp_objetivo LIMIT 1;
            END;
        SQL);

        // 2. sp_rbac_alternar_estado_usuario: Validación previa + handler de rollback atómico
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_rbac_alternar_estado_usuario');
        DB::unprepared(<<<'SQL'
            CREATE PROCEDURE sp_rbac_alternar_estado_usuario(
                IN p_curp_actor CHAR(18),
                IN p_curp_objetivo CHAR(18),
                IN p_activo TINYINT(1),
                IN p_permitir_mismo_nivel TINYINT(1)
            )
            BEGIN
                DECLARE v_es_canonico TINYINT(1) DEFAULT 0;
                DECLARE v_es_superadmin_obj TINYINT(1) DEFAULT 0;
                DECLARE v_superadmins_activos INT DEFAULT 0;
                DECLARE EXIT HANDLER FOR SQLEXCEPTION
                BEGIN
                    ROLLBACK;
                    RESIGNAL;
                END;

                -- Validación de gestión previa SIN abrir transacción
                CALL sp_rbac_validar_gestion_usuario(p_curp_actor, p_curp_objetivo, p_permitir_mismo_nivel, NULL, 0);

                START TRANSACTION;

                SELECT COALESCE(es_canonico, 0) INTO v_es_canonico
                FROM cuentas_acceso WHERE curp = p_curp_objetivo FOR UPDATE;

                IF p_activo = 0 AND v_es_canonico = 1 THEN
                    ROLLBACK;
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[403] Las cuentas canónicas oficiales del ITNN no pueden desactivarse.';
                END IF;

                SELECT COUNT(*) INTO v_es_superadmin_obj
                FROM usuario_roles ur
                WHERE ur.curp = p_curp_objetivo AND ur.activo = 1 AND ur.codigo_rol IN ('ADM', 'SUPER_ADMIN');

                IF p_activo = 0 AND v_es_superadmin_obj > 0 THEN
                    SELECT COUNT(DISTINCT c.curp) INTO v_superadmins_activos
                    FROM cuentas_acceso c
                    INNER JOIN usuario_roles ur ON ur.curp = c.curp AND ur.activo = 1
                    WHERE c.activo = 1 AND ur.codigo_rol IN ('ADM', 'SUPER_ADMIN')
                    FOR UPDATE;

                    IF v_superadmins_activos <= 1 THEN
                        ROLLBACK;
                        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[409] Debe permanecer al menos un Super Administrador activo.';
                    END IF;
                END IF;

                UPDATE cuentas_acceso SET activo = p_activo WHERE curp = p_curp_objetivo;
                UPDATE usuario_roles SET activo = p_activo WHERE curp = p_curp_objetivo;
                UPDATE usuario_planteles SET activo = p_activo WHERE curp = p_curp_objetivo;

                COMMIT;
                SELECT 'OK' AS estatus, p_curp_objetivo AS curp, p_activo AS activo;
            END;
        SQL);

        // 3. sp_rbac_sincronizar_ejes_usuario: Validación previa + handler de rollback atómico
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_rbac_sincronizar_ejes_usuario');
        DB::unprepared(<<<'SQL'
            CREATE PROCEDURE sp_rbac_sincronizar_ejes_usuario(
                IN p_curp_actor CHAR(18),
                IN p_curp_objetivo CHAR(18),
                IN p_ejes_csv MEDIUMTEXT,
                IN p_permitir_mismo_nivel TINYINT(1)
            )
            BEGIN
                DECLARE v_eje VARCHAR(20);
                DECLARE v_pos INT;
                DECLARE v_csv MEDIUMTEXT;
                DECLARE EXIT HANDLER FOR SQLEXCEPTION
                BEGIN
                    ROLLBACK;
                    RESIGNAL;
                END;

                -- Validación de permisos RBAC previa SIN abrir transacción
                CALL sp_rbac_validar_gestion_usuario(p_curp_actor, p_curp_objetivo, p_permitir_mismo_nivel, NULL, 1);

                -- Validación de catálogos de ejes antes de iniciar escritura
                SET v_csv = TRIM(COALESCE(p_ejes_csv, ''));
                WHILE LENGTH(v_csv) > 0 DO
                    SET v_pos = INSTR(v_csv, ',');
                    IF v_pos > 0 THEN
                        SET v_eje = UPPER(TRIM(SUBSTRING(v_csv, 1, v_pos - 1)));
                        SET v_csv = TRIM(SUBSTRING(v_csv, v_pos + 1));
                    ELSE
                        SET v_eje = UPPER(TRIM(v_csv));
                        SET v_csv = '';
                    END IF;

                    IF LENGTH(v_eje) > 0 THEN
                        IF NOT EXISTS (SELECT 1 FROM cat_ejes_conocimiento WHERE codigo_eje = v_eje AND activo = 1) THEN
                            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[422] Eje temático inválido o inactivo en catálogo oficial.';
                        END IF;
                    END IF;
                END WHILE;

                START TRANSACTION;
                UPDATE usuario_ejes SET activo = 0 WHERE curp = p_curp_objetivo;

                SET v_csv = TRIM(COALESCE(p_ejes_csv, ''));
                WHILE LENGTH(v_csv) > 0 DO
                    SET v_pos = INSTR(v_csv, ',');
                    IF v_pos > 0 THEN
                        SET v_eje = UPPER(TRIM(SUBSTRING(v_csv, 1, v_pos - 1)));
                        SET v_csv = TRIM(SUBSTRING(v_csv, v_pos + 1));
                    ELSE
                        SET v_eje = UPPER(TRIM(v_csv));
                        SET v_csv = '';
                    END IF;

                    IF LENGTH(v_eje) > 0 THEN
                        INSERT INTO usuario_ejes (curp, codigo_eje, activo, asignado_por_curp, fecha_asignacion)
                        VALUES (p_curp_objetivo, v_eje, 1, p_curp_actor, NOW())
                        ON DUPLICATE KEY UPDATE
                            activo = 1,
                            asignado_por_curp = p_curp_actor,
                            fecha_asignacion = NOW();
                    END IF;
                END WHILE;

                COMMIT;
                SELECT * FROM vw_rbac_usuario_ejes WHERE curp = p_curp_objetivo AND activo = 1;
            END;
        SQL);

        // 4. sp_rbac_asignar_rol_usuario: Validación previa + handler de rollback atómico
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_rbac_asignar_rol_usuario');
        DB::unprepared(<<<'SQL'
            CREATE PROCEDURE sp_rbac_asignar_rol_usuario(
                IN p_curp_actor CHAR(18),
                IN p_curp_objetivo CHAR(18),
                IN p_codigo_rol VARCHAR(20),
                IN p_es_principal TINYINT(1)
            )
            BEGIN
                DECLARE v_es_canonico_objetivo TINYINT(1) DEFAULT 0;
                DECLARE EXIT HANDLER FOR SQLEXCEPTION
                BEGIN
                    ROLLBACK;
                    RESIGNAL;
                END;

                CALL sp_rbac_validar_gestion_usuario(p_curp_actor, p_curp_objetivo, 0, p_codigo_rol, 0);

                START TRANSACTION;

                SELECT COALESCE(es_canonico, 0) INTO v_es_canonico_objetivo
                FROM cuentas_acceso WHERE curp = p_curp_objetivo FOR UPDATE;

                IF p_es_principal = 1 AND v_es_canonico_objetivo = 0 THEN
                    UPDATE usuario_roles SET es_principal = 0 WHERE curp = p_curp_objetivo;
                    UPDATE cuentas_acceso SET codigo_rol = p_codigo_rol, rol_activo = p_codigo_rol WHERE curp = p_curp_objetivo;
                END IF;

                INSERT INTO usuario_roles (curp, codigo_rol, es_principal, es_canonico, activo, asignado_por_curp, fecha_asignacion)
                VALUES (p_curp_objetivo, p_codigo_rol, p_es_principal, v_es_canonico_objetivo, 1, p_curp_actor, NOW())
                ON DUPLICATE KEY UPDATE
                    activo = 1,
                    es_principal = GREATEST(es_principal, p_es_principal),
                    asignado_por_curp = p_curp_actor,
                    fecha_asignacion = NOW();

                COMMIT;
                SELECT 'OK' AS estatus, p_curp_objetivo AS curp, p_codigo_rol AS codigo_rol;
            END;
        SQL);

        // 5. sp_rbac_revocar_rol_usuario: Validación previa + handler de rollback atómico
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_rbac_revocar_rol_usuario');
        DB::unprepared(<<<'SQL'
            CREATE PROCEDURE sp_rbac_revocar_rol_usuario(
                IN p_curp_actor CHAR(18),
                IN p_curp_objetivo CHAR(18),
                IN p_codigo_rol VARCHAR(20)
            )
            BEGIN
                DECLARE v_es_canonico TINYINT(1) DEFAULT 0;
                DECLARE v_es_principal TINYINT(1) DEFAULT 0;
                DECLARE v_roles_activos INT DEFAULT 0;
                DECLARE EXIT HANDLER FOR SQLEXCEPTION
                BEGIN
                    ROLLBACK;
                    RESIGNAL;
                END;

                CALL sp_rbac_validar_gestion_usuario(p_curp_actor, p_curp_objetivo, 0, p_codigo_rol, 0);

                START TRANSACTION;

                SELECT COALESCE(es_canonico, 0), COALESCE(es_principal, 0)
                INTO v_es_canonico, v_es_principal
                FROM usuario_roles
                WHERE curp = p_curp_objetivo AND codigo_rol = p_codigo_rol
                LIMIT 1;

                IF v_es_canonico = 1 AND v_es_principal = 1 THEN
                    ROLLBACK;
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[403] Operación bloqueada: no se puede revocar el rol principal de una cuenta canónica del ITNN.';
                END IF;

                SELECT COUNT(*) INTO v_roles_activos
                FROM usuario_roles WHERE curp = p_curp_objetivo AND activo = 1;

                IF v_roles_activos <= 1 AND v_es_principal = 1 THEN
                    ROLLBACK;
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[422] El usuario debe conservar al menos un rol principal activo.';
                END IF;

                UPDATE usuario_roles SET activo = 0
                WHERE curp = p_curp_objetivo AND codigo_rol = p_codigo_rol;

                COMMIT;
                SELECT 'OK' AS estatus, p_curp_objetivo AS curp, p_codigo_rol AS codigo_rol_revocado;
            END;
        SQL);

        // 6. sp_rbac_asignar_plantel_usuario: Validación previa + handler de rollback atómico
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_rbac_asignar_plantel_usuario');
        DB::unprepared(<<<'SQL'
            CREATE PROCEDURE sp_rbac_asignar_plantel_usuario(
                IN p_curp_actor CHAR(18),
                IN p_curp_objetivo CHAR(18),
                IN p_clave_plantel VARCHAR(30),
                IN p_es_principal TINYINT(1)
            )
            BEGIN
                DECLARE EXIT HANDLER FOR SQLEXCEPTION
                BEGIN
                    ROLLBACK;
                    RESIGNAL;
                END;

                CALL sp_rbac_validar_gestion_usuario(p_curp_actor, p_curp_objetivo, 0, NULL, 1);

                START TRANSACTION;

                IF p_es_principal = 1 THEN
                    UPDATE usuario_planteles SET es_principal = 0 WHERE curp = p_curp_objetivo;
                END IF;

                INSERT INTO usuario_planteles (curp, clave_plantel, es_principal, activo, asignado_por_curp, fecha_asignacion)
                VALUES (p_curp_objetivo, UPPER(TRIM(p_clave_plantel)), p_es_principal, 1, p_curp_actor, NOW())
                ON DUPLICATE KEY UPDATE
                    es_principal = VALUES(es_principal),
                    activo = 1,
                    asignado_por_curp = p_curp_actor,
                    fecha_asignacion = NOW();

                COMMIT;
                SELECT 'OK' AS estatus, p_curp_objetivo AS curp, UPPER(TRIM(p_clave_plantel)) AS clave_plantel;
            END;
        SQL);

        // 7. sp_sanear_cuentas_demo: Optimización de bloqueo (omite escaneos en tablas hijas cuando sandbox_registros_temporales está vacía)
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_sanear_cuentas_demo');
        DB::unprepared(<<<'SQL'
            CREATE PROCEDURE sp_sanear_cuentas_demo()
            BEGIN
                DECLARE v_hay_temporales INT DEFAULT 0;

                -- A. Respuestas y exámenes de cuentas canónicas DEMO base
                DELETE ra FROM respuestas_alumnos ra
                INNER JOIN examenes_hechos eh ON ra.folio_examen = eh.folio_examen
                WHERE eh.curp LIKE 'DEMO%'
                   OR eh.folio_examen LIKE 'EX-SIM-DEMO%'
                   OR eh.folio_examen LIKE 'EXMATEAL0%'
                   OR eh.folio_examen LIKE 'EXFISIAL0%'
                   OR eh.folio_examen LIKE 'EXQUIMAL0%';

                DELETE er FROM evaluaciones_respuestas er
                LEFT JOIN examenes_hechos eh ON er.folio_examen = eh.folio_examen
                WHERE (eh.curp IS NOT NULL AND eh.curp LIKE 'DEMO%')
                   OR er.folio_examen LIKE 'EX-SIM-DEMO%'
                   OR er.folio_examen LIKE 'EXMATEAL0%'
                   OR er.folio_examen LIKE 'EXFISIAL0%'
                   OR er.folio_examen LIKE 'EXQUIMAL0%';

                DELETE re FROM reprogramacion_evidencia re
                INNER JOIN reprogramacion_ventana rv ON re.codigo_reprogramacion = rv.codigo_reprogramacion
                WHERE rv.curp_alumno LIKE 'DEMO%';

                DELETE FROM reprogramacion_ventana WHERE curp_alumno LIKE 'DEMO%';

                DELETE xr FROM examenes_reactivos xr
                INNER JOIN examenes_hechos eh ON xr.folio_examen = eh.folio_examen
                WHERE eh.curp LIKE 'DEMO%' AND eh.folio_examen NOT LIKE 'EX-SIM-DEMO%';

                DELETE FROM examenes_hechos
                WHERE curp LIKE 'DEMO%' AND folio_examen NOT LIKE 'EX-SIM-DEMO%';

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
                   OR eh.folio_examen LIKE 'EX-SIM-DEMO%'
                   OR eh.folio_examen LIKE 'EXMATEAL0%'
                   OR eh.folio_examen LIKE 'EXFISIAL0%'
                   OR eh.folio_examen LIKE 'EXQUIMAL0%';

                -- B. Reactivos demo canónicos
                UPDATE reactivos
                SET codigo_estado = 'APRO'
                WHERE clave_reactivo LIKE 'READEM%';

                UPDATE reactivos_psicometricos
                SET activo = 1
                WHERE clave_reactivo_psi LIKE 'IQDEM%'
                   OR clave_reactivo_psi LIKE 'VOCDEM%';

                -- C. Datos transaccionales y psicométricos DEMO
                DELETE FROM documentos_expedidos WHERE curp_destinatario LIKE 'DEMO%';
                DELETE rap FROM respuestas_aspirantes_psi rap
                INNER JOIN evaluaciones_aspirantes ea ON rap.folio_evaluacion_psi = ea.folio_evaluacion_psi
                WHERE ea.curp_alumno LIKE 'DEMO%';
                DELETE FROM evaluaciones_aspirantes WHERE curp_alumno LIKE 'DEMO%';
                DELETE FROM alumno_insignia WHERE curp_alumno LIKE 'DEMO%';
                DELETE FROM alumno_progreso_ronda WHERE curp_alumno LIKE 'DEMO%';
                DELETE FROM alumno_creacion_n4 WHERE curp_alumno LIKE 'DEMO%';
                DELETE FROM alumno_crisis_n5 WHERE curp_alumno LIKE 'DEMO%';
                DELETE FROM alumno_fracaso WHERE curp_alumno LIKE 'DEMO%';
                DELETE FROM perfil_consentimiento WHERE curp_alumno LIKE 'DEMO%';
                DELETE FROM perfil_arquetipo WHERE curp_alumno LIKE 'DEMO%';
                DELETE FROM perfil_macro_area_puntaje WHERE curp_alumno LIKE 'DEMO%';
                DELETE FROM perfil_estimacion WHERE curp_alumno LIKE 'DEMO%';
                DELETE pf FROM perfil_features pf
                INNER JOIN perfil_sesion ps ON pf.codigo_sesion_juego = ps.codigo_sesion_juego
                WHERE ps.curp_alumno LIKE 'DEMO%';
                DELETE ev FROM perfil_evento ev
                INNER JOIN perfil_sesion ps ON ev.codigo_sesion_juego = ps.codigo_sesion_juego
                WHERE ps.curp_alumno LIKE 'DEMO%';
                DELETE FROM perfil_sesion WHERE curp_alumno LIKE 'DEMO%';
                DELETE FROM dictamenes_doble_arbitro WHERE curp_sustentante LIKE 'DEMO%';
                DELETE FROM seguimiento_egresados WHERE curp_alumno LIKE 'DEMO%';

                UPDATE inscripciones
                SET codigo_estado = 'CONF'
                WHERE folio_inscripcion LIKE 'INS-DEMO-2027-%';

                -- D. Solo si existen artefactos creados en Sandbox, purgar tablas dinámicas
                SELECT COUNT(*) INTO v_hay_temporales FROM sandbox_registros_temporales;
                IF v_hay_temporales > 0 THEN
                    -- Exámenes temporales
                    DELETE ra FROM respuestas_alumnos ra
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad = 'EXAMEN' AND srt.clave_registro = ra.folio_examen;

                    DELETE er FROM evaluaciones_respuestas er
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad = 'EXAMEN' AND srt.clave_registro = er.folio_examen;

                    DELETE xr FROM examenes_reactivos xr
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad = 'EXAMEN' AND srt.clave_registro = xr.folio_examen;

                    DELETE eh FROM examenes_hechos eh
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad = 'EXAMEN' AND srt.clave_registro = eh.folio_examen;

                    -- Reactivos STEM temporales
                    DELETE ra FROM respuestas_alumnos ra
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad = 'REACTIVO_STEM' AND srt.clave_registro = ra.clave_reactivo;

                    DELETE er FROM evaluaciones_respuestas er
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad = 'REACTIVO_STEM' AND srt.clave_registro = er.clave_reactivo;

                    DELETE xr FROM examenes_reactivos xr
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad = 'REACTIVO_STEM' AND srt.clave_registro = xr.clave_reactivo;

                    DELETE ij FROM imagenes_justificacion ij
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad = 'REACTIVO_STEM' AND srt.clave_registro = ij.clave_reactivo;

                    DELETE mr FROM metricas_reactivos mr
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad = 'REACTIVO_STEM' AND srt.clave_registro = mr.clave_reactivo;

                    DELETE o FROM opciones_respuesta o
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad = 'REACTIVO_STEM' AND srt.clave_registro = o.clave_reactivo;

                    DELETE r FROM reactivos r
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad = 'REACTIVO_STEM' AND srt.clave_registro = r.clave_reactivo;

                    -- Reactivos Psicométricos temporales
                    DELETE rap FROM respuestas_aspirantes_psi rap
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad = 'REACTIVO_PSI' AND srt.clave_registro = rap.clave_reactivo_psi;

                    DELETE op FROM opciones_psicometricas op
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad = 'REACTIVO_PSI' AND srt.clave_registro = op.clave_reactivo_psi;

                    DELETE rp FROM reactivos_psicometricos rp
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad = 'REACTIVO_PSI' AND srt.clave_registro = rp.clave_reactivo_psi;

                    -- Inscripciones temporales
                    DELETE ie FROM inscripciones_ejes ie
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad = 'INSCRIPCION' AND srt.clave_registro = ie.folio_inscripcion;

                    DELETE rap FROM respuestas_aspirantes_psi rap
                    INNER JOIN evaluaciones_aspirantes ea ON rap.folio_evaluacion_psi = ea.folio_evaluacion_psi
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad = 'INSCRIPCION' AND srt.clave_registro = ea.folio_inscripcion;

                    DELETE ea FROM evaluaciones_aspirantes ea
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad = 'INSCRIPCION' AND srt.clave_registro = ea.folio_inscripcion;

                    DELETE i FROM inscripciones i
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad = 'INSCRIPCION' AND srt.clave_registro = i.folio_inscripcion
                    WHERE i.folio_inscripcion NOT LIKE 'INS-DEMO-2027-%';

                    -- Alumnos y Docentes efímeros creados en Sandbox
                    DELETE aee FROM alumno_elegibilidad_eje aee
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad = 'ALUMNO' AND srt.clave_registro = aee.curp
                    WHERE srt.clave_registro NOT LIKE 'DEMO010101%';

                    DELETE asr FROM alumno_sede_registro asr
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad = 'ALUMNO' AND srt.clave_registro = asr.curp
                    WHERE srt.clave_registro NOT LIKE 'DEMO010101%';

                    DELETE hap FROM historial_alumnos_plantel hap
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad = 'ALUMNO' AND srt.clave_registro = hap.curp
                    WHERE srt.clave_registro NOT LIKE 'DEMO010101%';

                    DELETE cdp FROM convocatoria_docentes_plantel cdp
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad = 'DOCENTE' AND srt.clave_registro = cdp.curp_docente
                    WHERE srt.clave_registro NOT LIKE 'DEMO010101%'
                      AND srt.clave_registro <> 'SBXAUT010101HNNS06';

                    DELETE hdp FROM historial_docentes_plantel hdp
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad = 'DOCENTE' AND srt.clave_registro = hdp.curp
                    WHERE srt.clave_registro NOT LIKE 'DEMO010101%'
                      AND srt.clave_registro <> 'SBXAUT010101HNNS06';

                    DELETE pc FROM plantel_coordinadores pc
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad = 'DOCENTE' AND srt.clave_registro = pc.curp_coordinador
                    WHERE srt.clave_registro NOT LIKE 'DEMO010101%';

                    DELETE ue FROM usuario_ejes ue
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad IN ('ALUMNO', 'DOCENTE') AND srt.clave_registro = ue.curp
                    WHERE srt.clave_registro NOT LIKE 'DEMO010101%';

                    DELETE up FROM usuario_planteles up
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad IN ('ALUMNO', 'DOCENTE') AND srt.clave_registro = up.curp
                    WHERE srt.clave_registro NOT LIKE 'DEMO010101%'
                      AND srt.clave_registro <> 'SBXAUT010101HNNS06';

                    DELETE ur FROM usuario_roles ur
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad IN ('ALUMNO', 'DOCENTE') AND srt.clave_registro = ur.curp
                    WHERE srt.clave_registro NOT LIKE 'DEMO010101%'
                      AND srt.clave_registro <> 'SBXAUT010101HNNS06';

                    DELETE upe FROM usuario_perfiles upe
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad IN ('ALUMNO', 'DOCENTE') AND srt.clave_registro = upe.curp
                    WHERE srt.clave_registro NOT LIKE 'DEMO010101%';

                    DELETE usec FROM usuario_secciones_estado usec
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad IN ('ALUMNO', 'DOCENTE') AND srt.clave_registro = usec.curp
                    WHERE srt.clave_registro NOT LIKE 'DEMO010101%';

                    DELETE pu FROM preferencias_usuario pu
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad IN ('ALUMNO', 'DOCENTE') AND srt.clave_registro = pu.curp
                    WHERE srt.clave_registro NOT LIKE 'DEMO010101%';

                    DELETE hc FROM historial_contrasenas hc
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad IN ('ALUMNO', 'DOCENTE') AND srt.clave_registro = hc.curp
                    WHERE srt.clave_registro NOT LIKE 'DEMO010101%';

                    DELETE trc FROM tokens_recuperacion_contrasena trc
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad IN ('ALUMNO', 'DOCENTE') AND srt.clave_registro = trc.curp
                    WHERE srt.clave_registro NOT LIKE 'DEMO010101%';

                    DELETE a FROM alumnos a
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad = 'ALUMNO' AND srt.clave_registro = a.curp
                    WHERE srt.clave_registro NOT LIKE 'DEMO010101%'
                      AND NOT EXISTS (SELECT 1 FROM inscripciones i WHERE i.curp_alumno = a.curp)
                      AND NOT EXISTS (SELECT 1 FROM evaluaciones_aspirantes ea WHERE ea.curp_alumno = a.curp)
                      AND NOT EXISTS (SELECT 1 FROM historial_alumnos_plantel hap WHERE hap.curp = a.curp);

                    DELETE d FROM docentes d
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad = 'DOCENTE' AND srt.clave_registro = d.curp
                    WHERE srt.clave_registro NOT LIKE 'DEMO010101%'
                      AND srt.clave_registro <> 'SBXAUT010101HNNS06'
                      AND NOT EXISTS (SELECT 1 FROM reactivos r WHERE r.curp_autor = d.curp)
                      AND NOT EXISTS (SELECT 1 FROM inscripciones_ejes ie WHERE ie.curp_docente_asesor = d.curp)
                      AND NOT EXISTS (SELECT 1 FROM convocatoria_docentes_plantel cdp WHERE cdp.curp_docente = d.curp)
                      AND NOT EXISTS (SELECT 1 FROM historial_docentes_plantel hdp WHERE hdp.curp = d.curp);

                    DELETE ca FROM cuentas_acceso ca
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad IN ('ALUMNO', 'DOCENTE') AND srt.clave_registro = ca.curp
                    WHERE srt.clave_registro NOT LIKE 'DEMO010101%'
                      AND srt.clave_registro <> 'SBXAUT010101HNNS06'
                      AND NOT EXISTS (SELECT 1 FROM alumnos al WHERE al.curp = ca.curp)
                      AND NOT EXISTS (SELECT 1 FROM docentes dc WHERE dc.curp = ca.curp)
                      AND NOT EXISTS (SELECT 1 FROM convocatoria_planteles_participantes cpp WHERE cpp.curp_valido_por = ca.curp)
                      AND NOT EXISTS (SELECT 1 FROM preferencias_usuario pu WHERE pu.curp = ca.curp)
                      AND NOT EXISTS (SELECT 1 FROM historial_contrasenas hc WHERE hc.curp = ca.curp)
                      AND NOT EXISTS (SELECT 1 FROM tokens_recuperacion_contrasena trc WHERE trc.curp = ca.curp);

                    DELETE p FROM personas p
                    INNER JOIN sandbox_registros_temporales srt
                        ON srt.tipo_entidad IN ('ALUMNO', 'DOCENTE') AND srt.clave_registro = p.curp
                    WHERE srt.clave_registro NOT LIKE 'DEMO010101%'
                      AND srt.clave_registro <> 'SBXAUT010101HNNS06'
                      AND NOT EXISTS (SELECT 1 FROM cuentas_acceso ca WHERE ca.curp = p.curp)
                      AND NOT EXISTS (SELECT 1 FROM alumnos al WHERE al.curp = p.curp)
                      AND NOT EXISTS (SELECT 1 FROM docentes dc WHERE dc.curp = p.curp)
                      AND NOT EXISTS (SELECT 1 FROM directores dir WHERE dir.curp = p.curp)
                      AND NOT EXISTS (SELECT 1 FROM plantel_coordinadores pc WHERE pc.curp_coordinador = p.curp)
                      AND NOT EXISTS (SELECT 1 FROM planteles_configuracion pconf WHERE pconf.curp_director_actual = p.curp OR pconf.curp_enlace_academico = p.curp)
                      AND NOT EXISTS (SELECT 1 FROM cat_firmante_autorizado cfa WHERE cfa.curp = p.curp)
                      AND NOT EXISTS (SELECT 1 FROM documentos_expedidos dexp WHERE dexp.curp_destinatario = p.curp)
                      AND NOT EXISTS (SELECT 1 FROM reprogramacion_ventana rv WHERE rv.curp_alumno = p.curp)
                      AND NOT EXISTS (SELECT 1 FROM dictamenes_doble_arbitro dda WHERE dda.curp_sustentante = p.curp)
                      AND NOT EXISTS (SELECT 1 FROM evaluaciones_respuestas er WHERE er.curp_evaluador = p.curp)
                      AND NOT EXISTS (SELECT 1 FROM examenes_hechos eh WHERE eh.curp_evaluador_verifico = p.curp)
                      AND NOT EXISTS (SELECT 1 FROM alumno_elegibilidad_eje aee WHERE aee.curp = p.curp)
                      AND NOT EXISTS (SELECT 1 FROM alumno_sede_registro asr WHERE asr.curp = p.curp)
                      AND NOT EXISTS (SELECT 1 FROM auditoria_eventos_atomicos aea WHERE aea.curp_actor = p.curp);

                    DELETE FROM sandbox_registros_temporales;
                END IF;

                -- E. Restaurar datos canónicos de perfiles base DEMO
                UPDATE personas
                SET nombre = 'JUAN CARLOS',
                    primer_apellido = 'HERNANDEZ',
                    segundo_apellido = 'SALAZAR',
                    codigo_genero = 'M',
                    telefono = '3191234501',
                    correo_electronico = 'demo.alumno@retoiguana.mx'
                WHERE curp = 'DEMO010101HNNSAL01';

                UPDATE alumnos
                SET numero_control_ems = 'DEMO-2027-01',
                    semestre = 4
                WHERE curp = 'DEMO010101HNNSAL01';

                UPDATE personas SET nombre = 'DIRECTOR DEMO', primer_apellido = 'PLANTEL', segundo_apellido = 'SANDBOX', correo_electronico = 'demo.director@retoiguana.mx', telefono = '3191234502' WHERE curp = 'DEMO010101HNNSDR02';
                UPDATE personas SET nombre = 'COORDINADOR DEMO', primer_apellido = 'ACADEMICO', segundo_apellido = 'SANDBOX', correo_electronico = 'demo.coordinador@retoiguana.mx', telefono = '3191234503' WHERE curp = 'DEMO010101HNNSCO03';
                UPDATE personas SET nombre = 'DOCENTE ASESOR DEMO', primer_apellido = 'EVALUADOR', segundo_apellido = 'SANDBOX', correo_electronico = 'demo.evaluador@retoiguana.mx', telefono = '3191234504' WHERE curp = 'DEMO010101HNNSEV04';
                UPDATE personas SET nombre = 'DOCENTE DEMO', primer_apellido = 'ACADEMICO', segundo_apellido = 'SANDBOX', correo_electronico = 'demo.docente@retoiguana.mx', telefono = '3191234505' WHERE curp = 'DEMO010101HNNSDO05';
                UPDATE personas SET nombre = 'ORIENTADOR VOCACIONAL DEMO', primer_apellido = 'TUTORIA', segundo_apellido = 'SANDBOX', correo_electronico = 'demo.orientador@retoiguana.mx', telefono = '3191234507' WHERE curp = 'DEMO010101HNNSOR07';

                UPDATE cuentas_acceso SET activo = 1, correo_acceso = 'demo.director@retoiguana.mx' WHERE curp = 'DEMO010101HNNSDR02';
                UPDATE cuentas_acceso SET activo = 1, correo_acceso = 'demo.coordinador@retoiguana.mx' WHERE curp = 'DEMO010101HNNSCO03';
                UPDATE cuentas_acceso SET activo = 1, correo_acceso = 'demo.evaluador@retoiguana.mx' WHERE curp = 'DEMO010101HNNSEV04';
                UPDATE cuentas_acceso SET activo = 1, correo_acceso = 'demo.docente@retoiguana.mx' WHERE curp = 'DEMO010101HNNSDO05';
                UPDATE cuentas_acceso SET activo = 1, correo_acceso = 'demo.orientador@retoiguana.mx' WHERE curp = 'DEMO010101HNNSOR07';
            END;
        SQL);
    }

    public function down(): void
    {
        // Procedimientos idempotentes
    }
};
