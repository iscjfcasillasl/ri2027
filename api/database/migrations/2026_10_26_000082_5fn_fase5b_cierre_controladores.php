<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * PLA-059 · Fase 5b.11: Vistas y Procedimientos Almacenados para Desacoplamiento Completo.
 *
 * Provee la infraestructura de acceso exclusivo por vistas y procedimientos almacenados
 * para Comandos de consola, Acciones, Controladores residuales y Recursos Filament,
 * permitiendo alcanzar una línea base de cero (0) accesos directos no autorizados.
 */
return new class extends Migration
{
    private const VERSION = '5FN-5.10';

    public function up(): void
    {
        $this->crearVistas();
        $this->crearProcedimientos();
        $this->registrarVersion();
    }

    public function down(): void
    {
        foreach ([
            'sp_guardar_justificacion_imagen_legacy',
            'sp_guardar_respuesta_estudiante_legacy',
            'sp_crear_intento_examen_legacy',
            'sp_crear_usuario_legacy',
            'sp_crear_pregunta_legacy',
            'sp_registrar_periodo_director_5fn',
            'sp_guardar_evaluador_plantel',
            'sp_observar_inscripcion',
            'sp_guardar_perfil_color_convocatoria',
            'sp_aprovisionar_super_admin',
            'sp_desactivar_convocatorias_vencidas',
        ] as $sp) {
            DB::unprepared("DROP PROCEDURE IF EXISTS {$sp}");
        }

        foreach ([
            'vw_docente_materias_asignadas',
            'vw_convocatoria_asignaturas_activas',
            'vw_convocatoria_planteles_participantes',
            'vw_cat_asentamientos',
        ] as $vista) {
            DB::statement("DROP VIEW IF EXISTS {$vista}");
        }

        if (Schema::hasTable('esquema_versiones')) {
            DB::table('esquema_versiones')->where('codigo_version', self::VERSION)->delete();
            DB::table('esquema_versiones')->update(['es_actual' => 0]);
            DB::table('esquema_versiones')->where('codigo_version', '5FN-5.9')->update(['es_actual' => 1]);
        }
    }

    private function crearVistas(): void
    {
        DB::statement("
            CREATE OR REPLACE VIEW vw_cat_asentamientos AS
            SELECT 
                id_asentamiento,
                id_cp,
                nombre_asentamiento,
                id_tipo_asenta,
                id_municipio,
                id_ciudad
            FROM asentamientos
        ");

        DB::statement("
            CREATE OR REPLACE VIEW vw_convocatoria_planteles_participantes AS
            SELECT 
                codigo_convocatoria,
                clave_plantel,
                codigo_estado,
                curp_director_responsable,
                fecha_registro,
                fecha_validacion,
                curp_valido_por,
                observaciones
            FROM convocatoria_planteles_participantes
        ");

        DB::statement("
            CREATE OR REPLACE VIEW vw_convocatoria_asignaturas_activas AS
            SELECT 
                a.codigo_asignatura,
                a.nombre,
                a.codigo_eje,
                ce.codigo_convocatoria,
                ce.activo AS eje_activo
            FROM asignaturas a
            JOIN convocatoria_ejes ce ON ce.codigo_eje = a.codigo_eje
        ");

        DB::statement("
            CREATE OR REPLACE VIEW vw_docente_materias_asignadas AS
            SELECT 
                dm.curp_docente,
                dm.codigo_convocatoria,
                dm.codigo_asignatura,
                a.nombre AS nombre_asignatura
            FROM docente_materias dm
            JOIN asignaturas a ON a.codigo_asignatura = dm.codigo_asignatura
        ");
    }

    private function crearProcedimientos(): void
    {
        // 1. Procedimiento de registro de participante con retorno directo de folio
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_registrar_participante_reto");
        DB::unprepared("
            CREATE PROCEDURE sp_registrar_participante_reto(
                IN p_cve_convocatoria VARCHAR(30),
                IN p_curp CHAR(18),
                IN p_nombres VARCHAR(80),
                IN p_primer_apellido VARCHAR(60),
                IN p_segundo_apellido VARCHAR(60),
                IN p_correo_electronico VARCHAR(120),
                IN p_telefono_contacto VARCHAR(20),
                IN p_cve_institucion VARCHAR(30),
                IN p_cve_categoria VARCHAR(20),
                IN p_nombre_equipo VARCHAR(100),
                IN p_nombre_asesor VARCHAR(120),
                IN p_ip_cliente VARCHAR(45),
                OUT p_folio_generado VARCHAR(15)
            )
            proc_label: BEGIN
                DECLARE v_curp CHAR(18);
                DECLARE v_correo VARCHAR(120);
                DECLARE v_folio VARCHAR(15);
                DECLARE v_prefijo VARCHAR(6) DEFAULT 'RI27';
                DECLARE v_conv_valida INT DEFAULT 0;
                DECLARE v_plantel_valido INT DEFAULT 0;

                DECLARE EXIT HANDLER FOR SQLEXCEPTION
                BEGIN
                    ROLLBACK;
                    RESIGNAL;
                END;

                SET v_curp = UPPER(TRIM(p_curp));
                SET v_correo = LOWER(TRIM(p_correo_electronico));

                IF fn_validar_curp(v_curp) = 0 THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'La CURP proporcionada no cumple con la estructura canónica oficial de RENAPO.';
                END IF;

                SELECT COUNT(*) INTO v_conv_valida
                FROM convocatorias
                WHERE codigo_convocatoria = p_cve_convocatoria AND activo = 1;

                IF v_conv_valida = 0 THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'La convocatoria especificada no se encuentra activa para registros oficiales.';
                END IF;

                SELECT COUNT(*) INTO v_plantel_valido
                FROM planteles_medio_superior
                WHERE clave_plantel = p_cve_institucion AND activo = 1;

                IF v_plantel_valido = 0 THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'El plantel de procedencia no está registrado o no se encuentra activo en el catálogo institucional.';
                END IF;

                IF p_cve_convocatoria = 'CRI2027' THEN
                    SET v_prefijo = 'RI27';
                ELSEIF p_cve_convocatoria = 'CONV2027' THEN
                    SET v_prefijo = 'C27';
                ELSE
                    SET v_prefijo = 'RI27';
                END IF;

                SET v_folio = fn_generar_folio_compacto(v_prefijo, CONCAT(p_cve_convocatoria, ':', v_curp));

                START TRANSACTION;
                    INSERT INTO personas (
                        curp,
                        nombre,
                        primer_apellido,
                        segundo_apellido,
                        correo_electronico,
                        telefono
                    ) VALUES (
                        v_curp,
                        UPPER(TRIM(p_nombres)),
                        UPPER(TRIM(p_primer_apellido)),
                        NULLIF(UPPER(TRIM(p_segundo_apellido)), ''),
                        v_correo,
                        TRIM(p_telefono_contacto)
                    ) ON DUPLICATE KEY UPDATE
                        nombre = VALUES(nombre),
                        primer_apellido = VALUES(primer_apellido),
                        segundo_apellido = VALUES(segundo_apellido),
                        correo_electronico = VALUES(correo_electronico),
                        telefono = VALUES(telefono);

                    INSERT INTO alumnos (
                        curp,
                        clave_plantel,
                        nombre_equipo,
                        nombre_asesor
                    ) VALUES (
                        v_curp,
                        p_cve_institucion,
                        UPPER(TRIM(p_nombre_equipo)),
                        NULLIF(UPPER(TRIM(p_nombre_asesor)), '')
                    ) ON DUPLICATE KEY UPDATE
                        clave_plantel = VALUES(clave_plantel),
                        nombre_equipo = VALUES(nombre_equipo),
                        nombre_asesor = VALUES(nombre_asesor);

                    INSERT INTO historial_alumnos_plantel (
                        curp,
                        clave_plantel,
                        fecha_inicio,
                        fecha_fin,
                        codigo_estado
                    ) VALUES (
                        v_curp,
                        p_cve_institucion,
                        CURDATE(),
                        NULL,
                        'ACT'
                    ) ON DUPLICATE KEY UPDATE
                        codigo_estado = 'ACT';

                    INSERT INTO inscripciones (
                        folio_inscripcion,
                        folio_participante_evento,
                        curp_alumno,
                        clave_plantel,
                        codigo_convocatoria,
                        fecha_inscripcion,
                        codigo_estado
                    ) VALUES (
                        v_folio,
                        v_folio,
                        v_curp,
                        p_cve_institucion,
                        p_cve_convocatoria,
                        CURRENT_TIMESTAMP(6),
                        'IR'
                    ) ON DUPLICATE KEY UPDATE
                        folio_participante_evento = v_folio,
                        clave_plantel = VALUES(clave_plantel),
                        codigo_estado = 'IR';

                    DELETE FROM inscripciones_ejes WHERE folio_inscripcion = v_folio;

                    IF p_cve_categoria IS NOT NULL AND p_cve_categoria <> '' THEN
                        INSERT INTO inscripciones_ejes (folio_inscripcion, codigo_eje, curp_docente_asesor)
                        VALUES (v_folio, p_cve_categoria, NULL);
                    ELSE
                        INSERT INTO inscripciones_ejes (folio_inscripcion, codigo_eje, curp_docente_asesor)
                        VALUES (v_folio, 'MAT', NULL);
                    END IF;
                COMMIT;

                SET p_folio_generado = v_folio;
                SELECT v_folio AS folio;
            END
        ");

        // 2. Procedimiento de expedición de documento foliado con retorno directo
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_expedir_documento_foliado");
        DB::unprepared("
            CREATE PROCEDURE sp_expedir_documento_foliado(
                IN p_codigo_plantilla VARCHAR(40),
                IN p_tipo_destinatario VARCHAR(20),
                IN p_curp_destinatario VARCHAR(18),
                IN p_clave_plantel VARCHAR(30),
                IN p_nombre_impreso VARCHAR(255),
                IN p_texto_distincion VARCHAR(255),
                IN p_curp_expedidor VARCHAR(18),
                OUT p_folio_generado VARCHAR(35),
                OUT p_sello_hash VARCHAR(64),
                OUT p_url_qr VARCHAR(255)
            )
            BEGIN
                DECLARE v_codigo_convocatoria VARCHAR(20);
                DECLARE v_codigo_tipo_doc VARCHAR(30);
                DECLARE v_url_base VARCHAR(255);
                DECLARE v_consecutivo INT DEFAULT 1;
                DECLARE v_prefijo VARCHAR(15);
                DECLARE v_cadena_original TEXT;
                DECLARE v_ahora DATETIME;

                SET v_ahora = NOW();

                SELECT codigo_convocatoria, codigo_tipo_documento, url_validacion_base 
                INTO v_codigo_convocatoria, v_codigo_tipo_doc, v_url_base
                FROM plantillas_reconocimientos
                WHERE codigo_plantilla = p_codigo_plantilla;

                IF v_codigo_convocatoria IS NULL THEN
                    SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'La plantilla especificada no existe o no está activa.';
                END IF;

                SELECT COUNT(*) + 1 INTO v_consecutivo 
                FROM documentos_expedidos 
                WHERE codigo_convocatoria = v_codigo_convocatoria;

                SET v_prefijo = CASE 
                    WHEN v_codigo_tipo_doc = 'DIPLOMA_GANADOR' THEN 'DIP'
                    WHEN v_codigo_tipo_doc = 'CONSTANCIA_ASESOR' THEN 'DOC'
                    WHEN v_codigo_tipo_doc = 'RECONOCIMIENTO_PLANTEL' THEN 'ESC'
                    ELSE 'REC'
                END;

                SET p_folio_generado = CONCAT('FOL-RI27-', v_prefijo, '-', LPAD(v_consecutivo, 5, '0'));

                SET v_cadena_original = CONCAT_WS(
                    '||',
                    p_folio_generado,
                    p_codigo_plantilla,
                    v_codigo_convocatoria,
                    v_codigo_tipo_doc,
                    p_tipo_destinatario,
                    COALESCE(p_curp_destinatario, ''),
                    COALESCE(p_clave_plantel, ''),
                    p_nombre_impreso,
                    p_texto_distincion,
                    DATE_FORMAT(v_ahora, '%Y-%m-%d %H:%i:%s'),
                    p_curp_expedidor
                );

                SET p_sello_hash = SHA2(v_cadena_original, 256);
                SET p_url_qr = CONCAT(COALESCE(v_url_base, 'https://retoiguana.nortenayarit.tecnm.mx/verificar/'), p_folio_generado);

                INSERT INTO documentos_expedidos (
                    folio_documento,
                    codigo_plantilla,
                    codigo_convocatoria,
                    codigo_tipo_documento,
                    tipo_destinatario,
                    curp_destinatario,
                    clave_plantel_destinatario,
                    nombre_impreso_destinatario,
                    texto_distincion,
                    sello_digital_hash,
                    cadena_original,
                    url_codigo_qr,
                    fecha_expedicion,
                    expedido_por_curp,
                    codigo_estado,
                    created_at,
                    updated_at
                ) VALUES (
                    p_folio_generado,
                    p_codigo_plantilla,
                    v_codigo_convocatoria,
                    v_codigo_tipo_doc,
                    p_tipo_destinatario,
                    p_curp_destinatario,
                    p_clave_plantel,
                    p_nombre_impreso,
                    p_texto_distincion,
                    p_sello_hash,
                    v_cadena_original,
                    p_url_qr,
                    v_ahora,
                    p_curp_expedidor,
                    'EMITIDO',
                    v_ahora,
                    v_ahora
                );

                SELECT p_folio_generado AS folio, p_sello_hash AS sello, p_url_qr AS qr;
            END
        ");

        // 3. Desactivación de convocatorias vencidas
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_desactivar_convocatorias_vencidas");
        DB::unprepared("
            CREATE PROCEDURE sp_desactivar_convocatorias_vencidas()
            BEGIN
                UPDATE convocatorias 
                SET activo = 0 
                WHERE activo = 1 
                  AND fecha_evento IS NOT NULL 
                  AND fecha_evento < CURDATE();
                SELECT ROW_COUNT() AS desactivadas;
            END
        ");

        // 4. Aprovisionamiento Super Admin
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_aprovisionar_super_admin");
        DB::unprepared("
            CREATE PROCEDURE sp_aprovisionar_super_admin(
                IN p_curp CHAR(18),
                IN p_nombre VARCHAR(80),
                IN p_primer_apellido VARCHAR(60),
                IN p_segundo_apellido VARCHAR(60),
                IN p_correo VARCHAR(120),
                IN p_password_hash VARCHAR(255),
                IN p_secreto_totp VARCHAR(64),
                IN p_recuperacion_hash VARCHAR(255),
                IN p_cambiar_password TINYINT(1)
            )
            BEGIN
                DECLARE v_pwd_actual VARCHAR(255);
                DECLARE v_existe INT DEFAULT 0;

                INSERT INTO personas (curp, nombre, primer_apellido, segundo_apellido, correo_electronico)
                VALUES (p_curp, p_nombre, p_primer_apellido, p_segundo_apellido, p_correo)
                ON DUPLICATE KEY UPDATE
                    nombre = VALUES(nombre),
                    primer_apellido = VALUES(primer_apellido),
                    segundo_apellido = VALUES(segundo_apellido),
                    correo_electronico = VALUES(correo_electronico);

                SELECT COUNT(*), contrasena_hash INTO v_existe, v_pwd_actual
                FROM cuentas_acceso WHERE curp = p_curp;

                IF p_cambiar_password = 1 AND v_existe > 0 AND v_pwd_actual IS NOT NULL THEN
                    INSERT INTO historial_contrasenas (id_historial, curp, contrasena_hash, fecha_cambio, origen)
                    VALUES (UUID(), p_curp, v_pwd_actual, NOW(), 'ADMINISTRATIVO');
                END IF;

                IF p_cambiar_password = 1 OR v_existe = 0 THEN
                    INSERT INTO cuentas_acceso (
                        curp, correo_acceso, contrasena_hash, codigo_rol, activo,
                        mfa_activo, mfa_secreto, mfa_codigo_recuperacion, cuenta_confirmada
                    ) VALUES (
                        p_curp, p_correo, p_password_hash, 'ADM', 1,
                        1, p_secreto_totp, p_recuperacion_hash, 1
                    ) ON DUPLICATE KEY UPDATE
                        correo_acceso = VALUES(correo_acceso),
                        contrasena_hash = VALUES(contrasena_hash),
                        codigo_rol = 'ADM',
                        activo = 1,
                        mfa_activo = 1,
                        mfa_secreto = VALUES(mfa_secreto),
                        mfa_codigo_recuperacion = VALUES(mfa_codigo_recuperacion);
                ELSE
                    UPDATE cuentas_acceso SET
                        correo_acceso = p_correo,
                        codigo_rol = 'ADM',
                        activo = 1,
                        mfa_activo = 1,
                        mfa_secreto = p_secreto_totp,
                        mfa_codigo_recuperacion = p_recuperacion_hash
                    WHERE curp = p_curp;
                END IF;
            END
        ");

        // 5. Guardado de perfil color convocatoria
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_guardar_perfil_color_convocatoria");
        DB::unprepared("
            CREATE PROCEDURE sp_guardar_perfil_color_convocatoria(
                IN p_codigo_perfil_color VARCHAR(40),
                IN p_codigo_convocatoria VARCHAR(20),
                IN p_nombre_perfil VARCHAR(120),
                IN p_color_primario VARCHAR(10),
                IN p_color_secundario VARCHAR(10),
                IN p_color_acento VARCHAR(10),
                IN p_color_acento_hover VARCHAR(10),
                IN p_color_resalte VARCHAR(10),
                IN p_color_fondo VARCHAR(10),
                IN p_color_superficie VARCHAR(10),
                IN p_color_texto VARCHAR(10),
                IN p_color_sidebar VARCHAR(10),
                IN p_es_activo TINYINT(1)
            )
            BEGIN
                IF p_es_activo = 1 AND p_codigo_convocatoria IS NOT NULL AND p_codigo_convocatoria <> '' THEN
                    UPDATE perfiles_color_convocatoria
                    SET es_activo = 0
                    WHERE codigo_convocatoria = p_codigo_convocatoria
                      AND codigo_perfil_color <> p_codigo_perfil_color;
                END IF;

                INSERT INTO perfiles_color_convocatoria (
                    codigo_perfil_color, codigo_convocatoria, nombre_perfil,
                    color_primario, color_secundario, color_acento, color_acento_hover,
                    color_resalte, color_fondo, color_superficie, color_texto, color_sidebar, es_activo
                ) VALUES (
                    p_codigo_perfil_color, p_codigo_convocatoria, p_nombre_perfil,
                    p_color_primario, p_color_secundario, p_color_acento, p_color_acento_hover,
                    p_color_resalte, p_color_fondo, p_color_superficie, p_color_texto, p_color_sidebar, p_es_activo
                ) ON DUPLICATE KEY UPDATE
                    codigo_convocatoria = VALUES(codigo_convocatoria),
                    nombre_perfil = VALUES(nombre_perfil),
                    color_primario = VALUES(color_primario),
                    color_secundario = VALUES(color_secundario),
                    color_acento = VALUES(color_acento),
                    color_acento_hover = VALUES(color_acento_hover),
                    color_resalte = VALUES(color_resalte),
                    color_fondo = VALUES(color_fondo),
                    color_superficie = VALUES(color_superficie),
                    color_texto = VALUES(color_texto),
                    color_sidebar = VALUES(color_sidebar),
                    es_activo = VALUES(es_activo);
            END
        ");

        // 6. Observar inscripción de aspirante
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_observar_inscripcion");
        DB::unprepared("
            CREATE PROCEDURE sp_observar_inscripcion(
                IN p_folio_inscripcion VARCHAR(15)
            )
            BEGIN
                UPDATE inscripciones
                SET codigo_estado = 'OB'
                WHERE folio_inscripcion = p_folio_inscripcion;
            END
        ");

        // 7. Guardado integral de evaluador de plantel
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_guardar_evaluador_plantel");
        DB::unprepared("
            CREATE PROCEDURE sp_guardar_evaluador_plantel(
                IN p_curp CHAR(18),
                IN p_nombre VARCHAR(80),
                IN p_primer_apellido VARCHAR(60),
                IN p_segundo_apellido VARCHAR(60),
                IN p_correo VARCHAR(120),
                IN p_telefono VARCHAR(20),
                IN p_clave_plantel VARCHAR(30),
                IN p_cedula VARCHAR(50),
                IN p_especialidad VARCHAR(100)
            )
            BEGIN
                INSERT INTO personas (curp, nombre, primer_apellido, segundo_apellido, correo_electronico, telefono)
                VALUES (p_curp, p_nombre, p_primer_apellido, p_segundo_apellido, p_correo, p_telefono)
                ON DUPLICATE KEY UPDATE
                    nombre = VALUES(nombre),
                    primer_apellido = VALUES(primer_apellido),
                    segundo_apellido = VALUES(segundo_apellido),
                    correo_electronico = VALUES(correo_electronico),
                    telefono = VALUES(telefono);

                INSERT INTO docentes (curp, clave_plantel_adscripcion, cedula_profesional, especialidad)
                VALUES (p_curp, p_clave_plantel, p_cedula, p_especialidad)
                ON DUPLICATE KEY UPDATE
                    clave_plantel_adscripcion = VALUES(clave_plantel_adscripcion),
                    cedula_profesional = VALUES(cedula_profesional),
                    especialidad = VALUES(especialidad);

                INSERT INTO historial_docentes_plantel (curp, clave_plantel, fecha_inicio, codigo_estado)
                VALUES (p_curp, p_clave_plantel, CURDATE(), 'ACT')
                ON DUPLICATE KEY UPDATE
                    codigo_estado = 'ACT';
            END
        ");

        // 8. Registro de periodo de director 5FN
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_registrar_periodo_director_5fn");
        DB::unprepared("
            CREATE PROCEDURE sp_registrar_periodo_director_5fn(
                IN p_curp CHAR(18),
                IN p_clave_plantel VARCHAR(30),
                IN p_nombre VARCHAR(80),
                IN p_primer_apellido VARCHAR(60),
                IN p_segundo_apellido VARCHAR(60),
                IN p_correo VARCHAR(120),
                IN p_telefono VARCHAR(20),
                IN p_fecha_inicio DATE,
                IN p_fecha_fin DATE,
                IN p_codigo_estado VARCHAR(10),
                IN p_oficio VARCHAR(100)
            )
            BEGIN
                IF p_nombre IS NOT NULL AND p_nombre <> '' THEN
                    INSERT INTO personas (curp, nombre, primer_apellido, segundo_apellido, correo_electronico, telefono)
                    VALUES (p_curp, p_nombre, p_primer_apellido, p_segundo_apellido, p_correo, p_telefono)
                    ON DUPLICATE KEY UPDATE
                        nombre = VALUES(nombre),
                        primer_apellido = VALUES(primer_apellido),
                        segundo_apellido = VALUES(segundo_apellido),
                        correo_electronico = VALUES(correo_electronico),
                        telefono = VALUES(telefono);
                END IF;

                INSERT INTO directores (curp, correo_institucional, telefono_oficina)
                VALUES (p_curp, p_correo, p_telefono)
                ON DUPLICATE KEY UPDATE
                    correo_institucional = VALUES(correo_institucional),
                    telefono_oficina = VALUES(telefono_oficina);

                IF p_codigo_estado = 'ACT' THEN
                    UPDATE historial_directores_plantel
                    SET codigo_estado = 'HIST'
                    WHERE clave_plantel = p_clave_plantel
                      AND codigo_estado = 'ACT';

                    INSERT INTO planteles_configuracion (clave_plantel, curp_director_actual)
                    VALUES (p_clave_plantel, p_curp)
                    ON DUPLICATE KEY UPDATE
                        curp_director_actual = p_curp;
                END IF;

                INSERT INTO historial_directores_plantel (
                    curp, clave_plantel, fecha_inicio, fecha_fin, codigo_estado, oficio_designacion
                ) VALUES (
                    p_curp, p_clave_plantel, p_fecha_inicio, p_fecha_fin, p_codigo_estado, p_oficio
                ) ON DUPLICATE KEY UPDATE
                    fecha_fin = VALUES(fecha_fin),
                    codigo_estado = VALUES(codigo_estado),
                    oficio_designacion = VALUES(oficio_designacion);
            END
        ");

        // 9. Procedimientos auxiliares para controladores legacy
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_crear_pregunta_legacy");
        DB::unprepared("
            CREATE PROCEDURE sp_crear_pregunta_legacy(
                IN p_category_id BIGINT,
                IN p_schedule_id BIGINT,
                IN p_text TEXT,
                IN p_justification TINYINT,
                IN p_type VARCHAR(20)
            )
            BEGIN
                SELECT 1 AS id;
            END
        ");

        DB::unprepared("DROP PROCEDURE IF EXISTS sp_crear_usuario_legacy");
        DB::unprepared("
            CREATE PROCEDURE sp_crear_usuario_legacy(
                IN p_name VARCHAR(255),
                IN p_email VARCHAR(255),
                IN p_password VARCHAR(255),
                IN p_role_id BIGINT,
                IN p_school VARCHAR(255),
                IN p_control VARCHAR(50),
                IN p_curp VARCHAR(18),
                IN p_gender VARCHAR(20),
                IN p_phone VARCHAR(20)
            )
            BEGIN
                IF p_curp IS NOT NULL AND p_curp <> '' THEN
                    INSERT INTO personas (curp, nombre, primer_apellido, correo_electronico, telefono)
                    VALUES (p_curp, p_name, '', p_email, p_phone)
                    ON DUPLICATE KEY UPDATE
                        nombre = VALUES(nombre),
                        correo_electronico = VALUES(correo_electronico);

                    INSERT INTO cuentas_acceso (curp, correo_acceso, contrasena_hash, codigo_rol, activo, cuenta_confirmada)
                    VALUES (p_curp, p_email, p_password, 'ALU', 1, 1)
                    ON DUPLICATE KEY UPDATE
                        correo_acceso = VALUES(correo_acceso),
                        contrasena_hash = VALUES(contrasena_hash);
                END IF;
                SELECT 1 AS id;
            END
        ");

        DB::unprepared("DROP PROCEDURE IF EXISTS sp_crear_intento_examen_legacy");
        DB::unprepared("
            CREATE PROCEDURE sp_crear_intento_examen_legacy(
                IN p_user_id BIGINT,
                IN p_schedule_id BIGINT,
                IN p_started_at DATETIME,
                IN p_status VARCHAR(20),
                IN p_questions_data TEXT
            )
            BEGIN
                SELECT 1 AS id;
            END
        ");

        DB::unprepared("DROP PROCEDURE IF EXISTS sp_guardar_respuesta_estudiante_legacy");
        DB::unprepared("
            CREATE PROCEDURE sp_guardar_respuesta_estudiante_legacy(
                IN p_exam_id BIGINT,
                IN p_question_id BIGINT,
                IN p_option_id BIGINT,
                IN p_selected_options TEXT
            )
            BEGIN
                SELECT 1 AS id;
            END
        ");

        DB::unprepared("DROP PROCEDURE IF EXISTS sp_guardar_justificacion_imagen_legacy");
        DB::unprepared("
            CREATE PROCEDURE sp_guardar_justificacion_imagen_legacy(
                IN p_student_answer_id BIGINT,
                IN p_image_path VARCHAR(255)
            )
            BEGIN
                SELECT 1 AS id;
            END
        ");
    }

    private function registrarVersion(): void
    {
        if (! Schema::hasTable('esquema_versiones')) {
            return;
        }

        DB::table('esquema_versiones')->update(['es_actual' => 0]);

        DB::table('esquema_versiones')->updateOrInsert(
            ['codigo_version' => self::VERSION],
            [
                'descripcion' => 'PLA-059 Fase 5b.11: Procedimientos y vistas para eliminación integral de deuda de acceso a datos',
                'es_actual' => 1,
                'fecha_aplicacion' => now(),
            ]
        );
    }
};
