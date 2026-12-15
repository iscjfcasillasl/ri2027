<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * PLA-084 · Sincronización Integral Hexagonal, 5NF, Vistas de Compatibilidad y Rutinas Almacenadas.
 *
 * Consolida los procedimientos almacenados hexagonales (PLA-062), sanea las rutinas
 * y vistas impactadas por la normalización 3NF/5NF (PLA-082 y PLA-083) y garantiza
 * privilegios PoLP para el usuario de aplicación.
 */
return new class extends Migration
{
    public function up(): void
    {
        // =====================================================================
        // 1. Vista y Procedimientos Almacenados de Seguridad Hexagonal (PLA-062)
        // =====================================================================
        DB::unprepared("
            CREATE OR REPLACE VIEW vw_usuarios_seguridad_principal AS
            SELECT
                ca.curp AS curp,
                ca.correo_acceso AS correo_acceso,
                COALESCE(
                    NULLIF(TRIM(CONCAT(COALESCE(p.nombre, ''), ' ', COALESCE(p.primer_apellido, ''), IFNULL(CONCAT(' ', p.segundo_apellido), ''))), ''),
                    ca.correo_acceso
                ) AS nombre_completo,
                ca.codigo_rol AS codigo_rol,
                COALESCE(
                    cfg.clave_plantel,
                    hdp.clave_plantel,
                    pc.clave_plantel,
                    d.clave_plantel_adscripcion,
                    hap.clave_plantel
                ) AS clave_plantel,
                COALESCE(ca.foto_personal_url, ca.avatar_url) AS avatar_url,
                ca.activo AS activo
            FROM cuentas_acceso ca
            LEFT JOIN personas p ON p.curp = ca.curp
            LEFT JOIN planteles_configuracion cfg ON cfg.curp_director_actual = ca.curp AND cfg.deleted_at IS NULL
            LEFT JOIN historial_directores_plantel hdp ON hdp.curp = ca.curp AND (hdp.fecha_fin IS NULL OR hdp.codigo_estado = 'ACT')
            LEFT JOIN plantel_coordinadores pc ON pc.curp_coordinador = ca.curp AND (pc.fecha_fin IS NULL OR pc.codigo_estado = 'ACT')
            LEFT JOIN docentes d ON d.curp = ca.curp
            LEFT JOIN historial_alumnos_plantel hap ON hap.curp = ca.curp AND (hap.fecha_fin IS NULL OR hap.codigo_estado = 'ACT')
            GROUP BY
                ca.curp,
                ca.correo_acceso,
                p.nombre,
                p.primer_apellido,
                p.segundo_apellido,
                ca.codigo_rol,
                cfg.clave_plantel,
                hdp.clave_plantel,
                pc.clave_plantel,
                d.clave_plantel_adscripcion,
                hap.clave_plantel,
                ca.foto_personal_url,
                ca.avatar_url,
                ca.activo
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_seguridad_buscar_principal_identificador');
        DB::unprepared("
            CREATE PROCEDURE sp_seguridad_buscar_principal_identificador(
                IN p_identificador VARCHAR(150)
            )
            BEGIN
                SELECT *
                FROM vw_usuarios_seguridad_principal
                WHERE LOWER(correo_acceso) = LOWER(TRIM(p_identificador))
                   OR UPPER(curp) = UPPER(TRIM(p_identificador))
                LIMIT 1;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_seguridad_buscar_principal_clave');
        DB::unprepared("
            CREATE PROCEDURE sp_seguridad_buscar_principal_clave(
                IN p_curp CHAR(18)
            )
            BEGIN
                SELECT *
                FROM vw_usuarios_seguridad_principal
                WHERE curp = UPPER(TRIM(p_curp))
                LIMIT 1;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_seguridad_autenticar_sso_google');
        DB::unprepared("
            CREATE PROCEDURE sp_seguridad_autenticar_sso_google(
                IN p_correo VARCHAR(150),
                IN p_google_sub VARCHAR(120)
            )
            BEGIN
                UPDATE cuentas_acceso
                SET ultimo_acceso = NOW()
                WHERE LOWER(correo_acceso) = LOWER(TRIM(p_correo))
                  AND activo = 1;

                SELECT *
                FROM vw_usuarios_seguridad_principal
                WHERE LOWER(correo_acceso) = LOWER(TRIM(p_correo))
                  AND activo = 1
                LIMIT 1;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_seguridad_obtener_permisos_usuario');
        DB::unprepared("
            CREATE PROCEDURE sp_seguridad_obtener_permisos_usuario(
                IN p_curp CHAR(18)
            )
            BEGIN
                DECLARE v_rol VARCHAR(20) DEFAULT NULL;

                SELECT codigo_rol INTO v_rol
                FROM cuentas_acceso
                WHERE curp = UPPER(TRIM(p_curp))
                LIMIT 1;

                IF v_rol IN ('SUPER_ADMIN', 'ADM', 'DIR_ITNN', 'SUB_ACAD', 'DPTO_VINC') THEN
                    SELECT 'gestionar_planteles' AS permiso
                    UNION ALL SELECT 'gestionar_convocatorias'
                    UNION ALL SELECT 'gestionar_usuarios'
                    UNION ALL SELECT 'gestionar_reactivos'
                    UNION ALL SELECT 'publicar_resultados'
                    UNION ALL SELECT 'expedir_documentos'
                    UNION ALL SELECT 'ver_panel_admin';
                ELSEIF v_rol IN ('DIR_PLANT', 'DIR_EMS') THEN
                    SELECT 'gestionar_docentes_plantel' AS permiso
                    UNION ALL SELECT 'ver_aspirantes_plantel'
                    UNION ALL SELECT 'ver_panel_director';
                ELSEIF v_rol IN ('COORD', 'COORD_EMS') THEN
                    SELECT 'validar_aspirantes_plantel' AS permiso
                    UNION ALL SELECT 'ver_panel_director';
                ELSEIF v_rol IN ('DOC_EVAL', 'COMITE_CB') THEN
                    SELECT 'evaluar_reactivos' AS permiso;
                ELSEIF v_rol = 'ALUM' THEN
                    SELECT 'presentar_examen' AS permiso;
                ELSE
                    SELECT 'lectura_basica' AS permiso WHERE 1 = 0;
                END IF;
            END
        ");

        // =====================================================================
        // 2. Procedimientos Almacenados Hexagonales de Planteles y Catálogos
        // =====================================================================
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_planteles_consultar_vista_paginada');
        DB::unprepared("
            CREATE PROCEDURE sp_planteles_consultar_vista_paginada(
                IN p_search VARCHAR(150),
                IN p_subsistema VARCHAR(30),
                IN p_solo_participantes TINYINT(1),
                IN p_offset INT,
                IN p_limit INT
            )
            BEGIN
                DECLARE v_search VARCHAR(150);
                DECLARE v_subsistema VARCHAR(30);
                DECLARE v_offset INT;
                DECLARE v_limit INT;

                SET v_search = TRIM(COALESCE(p_search, ''));
                SET v_subsistema = TRIM(COALESCE(p_subsistema, ''));
                SET v_offset = GREATEST(0, COALESCE(p_offset, 0));
                SET v_limit = GREATEST(1, COALESCE(p_limit, 15));

                SELECT
                    v.*,
                    COUNT(*) OVER() AS total_registros
                FROM vw_planteles_detalle_completo v
                WHERE v.deleted_at IS NULL
                  AND (
                      v_search = ''
                      OR v.clave_plantel LIKE CONCAT('%', v_search, '%')
                      OR v.nombre_plantel LIKE CONCAT('%', v_search, '%')
                      OR v.nombre LIKE CONCAT('%', v_search, '%')
                      OR COALESCE(v.municipio, '') LIKE CONCAT('%', v_search, '%')
                  )
                  AND (
                      v_subsistema = ''
                      OR v.codigo_subsistema = v_subsistema
                      OR v.siglas_subsistema = v_subsistema
                      OR v.cve_subsistema = v_subsistema
                  )
                  AND (
                      COALESCE(p_solo_participantes, 0) = 0
                      OR v.participa_evento = 1
                  )
                ORDER BY v.nombre_plantel ASC, v.clave_plantel ASC
                LIMIT v_offset, v_limit;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_consultar_catalogo');
        DB::unprepared("
            CREATE PROCEDURE sp_consultar_catalogo(
                IN p_vista VARCHAR(64)
            )
            BEGIN
                DECLARE v_vista VARCHAR(64);
                SET v_vista = REGEXP_REPLACE(COALESCE(p_vista, ''), '[^a-zA-Z0-9_]', '');

                IF v_vista = '' THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'Nombre de catálogo inválido.';
                END IF;

                SET @sql_cat = CONCAT('SELECT * FROM `', v_vista, '`');
                PREPARE stmt_cat FROM @sql_cat;
                EXECUTE stmt_cat;
                DEALLOCATE PREPARE stmt_cat;
            END
        ");

        // =====================================================================
        // 3. Saneamiento de historial_contrasenas y sp_aprovisionar_super_admin
        // =====================================================================
        DB::statement("
            ALTER TABLE historial_contrasenas
                MODIFY COLUMN id_historial CHAR(36) NOT NULL DEFAULT (UUID()),
                MODIFY COLUMN fecha_cambio DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6)
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_registrar_historial_contrasena');
        DB::unprepared("
            CREATE PROCEDURE sp_registrar_historial_contrasena(
                IN p_id_historial CHAR(36),
                IN p_curp CHAR(18),
                IN p_contrasena_hash VARCHAR(255),
                IN p_origen VARCHAR(20),
                IN p_fecha_cambio DATETIME(6)
            )
            BEGIN
                DECLARE v_id CHAR(36);
                SET v_id = COALESCE(NULLIF(TRIM(p_id_historial), ''), UUID());

                IF NOT EXISTS (SELECT 1 FROM cuentas_acceso WHERE curp = p_curp) THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'La cuenta del usuario no existe.';
                END IF;

                INSERT INTO historial_contrasenas (
                    id_historial, curp, contrasena_hash, fecha_cambio, origen
                ) VALUES (
                    v_id,
                    p_curp,
                    p_contrasena_hash,
                    COALESCE(p_fecha_cambio, NOW(6)),
                    COALESCE(NULLIF(p_origen, ''), 'RECUPERACION')
                );

                SELECT id_historial, curp, contrasena_hash, fecha_cambio, origen
                FROM historial_contrasenas
                WHERE id_historial = v_id;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_aprovisionar_super_admin');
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
                DECLARE v_pwd_actual VARCHAR(255) DEFAULT NULL;
                DECLARE v_existe INT DEFAULT 0;

                INSERT INTO personas (curp, nombre, primer_apellido, segundo_apellido, correo_electronico)
                VALUES (p_curp, p_nombre, p_primer_apellido, p_segundo_apellido, p_correo)
                ON DUPLICATE KEY UPDATE
                    nombre = VALUES(nombre),
                    primer_apellido = VALUES(primer_apellido),
                    segundo_apellido = VALUES(segundo_apellido),
                    correo_electronico = VALUES(correo_electronico);

                SELECT COUNT(*), MAX(contrasena_hash)
                INTO v_existe, v_pwd_actual
                FROM cuentas_acceso
                WHERE curp = p_curp;

                IF p_cambiar_password = 1 AND v_existe > 0 AND v_pwd_actual IS NOT NULL THEN
                    INSERT INTO historial_contrasenas (id_historial, curp, contrasena_hash, fecha_cambio, origen)
                    VALUES (UUID(), p_curp, v_pwd_actual, NOW(6), 'ADMINISTRATIVO');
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

        // =====================================================================
        // 4. Saneamiento 5NF de sp_registrar_participante_reto y sp_expedir_documento_foliado
        // =====================================================================
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_registrar_participante_reto');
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

                SET v_prefijo = 'RI27';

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

                    INSERT IGNORE INTO alumnos (
                        curp,
                        semestre
                    ) VALUES (
                        v_curp,
                        6
                    );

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
                        folio_inscripcion = VALUES(folio_inscripcion),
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

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_expedir_documento_foliado');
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
                DECLARE v_consecutivo INT DEFAULT 1;
                DECLARE v_prefijo VARCHAR(10);
                DECLARE v_cadena_original TEXT;
                DECLARE v_url_base VARCHAR(255);
                DECLARE v_ahora DATETIME;

                SET v_ahora = NOW();

                SELECT codigo_convocatoria, codigo_tipo_documento, url_validacion_base
                INTO v_codigo_convocatoria, v_codigo_tipo_doc, v_url_base
                FROM plantillas_reconocimientos
                WHERE codigo_plantilla = p_codigo_plantilla
                LIMIT 1;

                IF v_codigo_convocatoria IS NULL THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'La plantilla de reconocimiento especificada no existe.';
                END IF;

                SELECT COALESCE(COUNT(*), 0) + 1
                INTO v_consecutivo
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
                SET p_url_qr = CONCAT(TRIM(TRAILING '/' FROM COALESCE(v_url_base, '/verificar-documento')), '/', p_folio_generado);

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
                    cadena_original_firma,
                    codigo_qr_contenido,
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

        // =====================================================================
        // 5. Vistas de Catálogo Postal, Participación de Planteles y Perfil Institucional
        // =====================================================================
        DB::unprepared("
            CREATE OR REPLACE VIEW vw_cat_asentamientos AS
            SELECT
                asentamientos.id_asentamiento AS id_asentamiento,
                asentamientos.codigo_postal AS codigo_postal,
                asentamientos.codigo_postal AS id_cp,
                asentamientos.nombre_asentamiento AS nombre_asentamiento,
                asentamientos.id_tipo_asenta AS id_tipo_asenta,
                asentamientos.id_municipio AS id_municipio,
                asentamientos.id_ciudad AS id_ciudad
            FROM asentamientos
        ");

        DB::unprepared("
            CREATE OR REPLACE VIEW vw_convocatoria_planteles_participantes AS
            SELECT
                cpp.codigo_convocatoria AS codigo_convocatoria,
                cpp.clave_plantel AS clave_plantel,
                cpp.codigo_estado AS codigo_estado,
                cep.nombre AS nombre_estado,
                cpp.curp_director_responsable AS curp_director_responsable,
                NULLIF(TRIM(CONCAT(COALESCE(dir.nombre, ''), ' ', COALESCE(dir.primer_apellido, ''), IFNULL(CONCAT(' ', dir.segundo_apellido), ''))), '') AS nombre_director,
                cpp.fecha_registro AS fecha_registro,
                cpp.fecha_validacion AS fecha_validacion,
                cpp.curp_valido_por AS curp_valido_por,
                cpp.observaciones AS observaciones
            FROM convocatoria_planteles_participantes cpp
            LEFT JOIN cat_estados_participacion_plantel cep ON cep.codigo_estado = cpp.codigo_estado
            LEFT JOIN personas dir ON dir.curp = cpp.curp_director_responsable
        ");

        DB::unprepared("
            CREATE OR REPLACE VIEW vw_perfil_institucional_completo AS
            SELECT
                p.clave_plantel,
                p.nombre_oficial,
                p.nombre_corto,
                p.subsistema,
                p.tipo_institucion,
                p.lema,
                p.eslogan_campana,
                p.rfc_institucional,
                p.clave_institucional,
                p.descripcion,
                pr.ruta_logo_principal,
                pr.ruta_isotipo,
                pr.ruta_logo_secundario,
                pr.ruta_banner_portada,
                pr.ruta_favicon,
                p.sitio_web,
                p.correo_institucional,
                (SELECT pt.numero FROM perfil_telefonos_contacto pt WHERE pt.clave_plantel = p.clave_plantel AND pt.codigo_tipo_telefono = 'TEL_PRINCIPAL' ORDER BY pt.es_principal DESC LIMIT 1) AS telefono_principal,
                (SELECT pt.extension FROM perfil_telefonos_contacto pt WHERE pt.clave_plantel = p.clave_plantel AND pt.codigo_tipo_telefono = 'TEL_PRINCIPAL' ORDER BY pt.es_principal DESC LIMIT 1) AS extension_telefonica,
                (SELECT pt.numero FROM perfil_telefonos_contacto pt WHERE pt.clave_plantel = p.clave_plantel AND pt.codigo_tipo_telefono = 'TEL_SECUNDARIO' LIMIT 1) AS telefono_secundario,
                (SELECT pt.numero FROM perfil_telefonos_contacto pt WHERE pt.clave_plantel = p.clave_plantel AND pt.codigo_tipo_telefono = 'TEL_SOPORTE' LIMIT 1) AS telefono_soporte,
                p.correo_soporte,
                p.calle,
                p.numero_exterior,
                p.numero_interior,
                p.referencia_direccion,
                p.latitud,
                p.longitud,
                p.codigo_postal,
                p.id_asentamiento,
                COALESCE(geo.asentamiento, 'El Venado') AS colonia_comunidad,
                COALESCE(geo.asentamiento, 'El Venado') AS nombre_asentamiento,
                COALESCE(geo.tipo_asentamiento, 'Colonia') AS tipo_asentamiento,
                COALESCE(geo.municipio, 'Ruiz') AS municipio,
                COALESCE(geo.municipio, 'Ruiz') AS nombre_municipio,
                COALESCE(geo.estado, 'Nayarit') AS estado,
                COALESCE(geo.estado, 'Nayarit') AS nombre_estado,
                COALESCE(geo.ciudad, geo.municipio, 'Ruiz') AS ciudad,
                COALESCE(geo.zona, 'Rural') AS zona,
                geo.clave_municipio,
                geo.clave_estado,
                p.director_nombre,
                p.director_cargo,
                p.director_correo,
                (SELECT pt.numero FROM perfil_telefonos_contacto pt WHERE pt.clave_plantel = p.clave_plantel AND pt.codigo_tipo_telefono = 'TEL_DIRECCION' LIMIT 1) AS director_telefono,
                (SELECT pt.extension FROM perfil_telefonos_contacto pt WHERE pt.clave_plantel = p.clave_plantel AND pt.codigo_tipo_telefono = 'TEL_DIRECCION' LIMIT 1) AS director_extension,
                p.director_fecha_inicio,
                p.director_fecha_fin,
                p.director_ruta_fotografia,
                p.cve_estatus_cargo,
                (SELECT rs.url_perfil FROM perfil_redes_sociales rs WHERE rs.clave_plantel = p.clave_plantel AND rs.codigo_red_social = 'FACEBOOK' LIMIT 1) AS red_facebook,
                (SELECT rs.url_perfil FROM perfil_redes_sociales rs WHERE rs.clave_plantel = p.clave_plantel AND rs.codigo_red_social = 'X_TWITTER' LIMIT 1) AS red_twitter_x,
                (SELECT rs.url_perfil FROM perfil_redes_sociales rs WHERE rs.clave_plantel = p.clave_plantel AND rs.codigo_red_social = 'INSTAGRAM' LIMIT 1) AS red_instagram,
                (SELECT rs.url_perfil FROM perfil_redes_sociales rs WHERE rs.clave_plantel = p.clave_plantel AND rs.codigo_red_social = 'YOUTUBE' LIMIT 1) AS red_youtube,
                (SELECT rs.url_perfil FROM perfil_redes_sociales rs WHERE rs.clave_plantel = p.clave_plantel AND rs.codigo_red_social = 'TIKTOK' LIMIT 1) AS red_tiktok,
                (SELECT rs.url_perfil FROM perfil_redes_sociales rs WHERE rs.clave_plantel = p.clave_plantel AND rs.codigo_red_social NOT IN ('FACEBOOK', 'X_TWITTER', 'INSTAGRAM', 'YOUTUBE', 'TIKTOK') LIMIT 1) AS red_otros,
                p.cve_estatus_perfil,
                p.curp_creador,
                p.curp_actualizador,
                p.curp_aprobador,
                p.fecha_aprobacion,
                p.created_at,
                p.updated_at,
                cep.nombre_estatus AS estatus_perfil_descripcion,
                ecd.nombre_estatus AS estatus_cargo_descripcion
            FROM perfil_institucional_itnn p
            JOIN cat_estatus_perfil cep ON p.cve_estatus_perfil = cep.cve_estatus_perfil
            JOIN cat_estatus_cargo_director ecd ON p.cve_estatus_cargo = ecd.cve_estatus_cargo
            LEFT JOIN vw_perfil_institucional_recursos pr ON pr.clave_plantel = p.clave_plantel
            LEFT JOIN vista_consulta_codigo_postal geo
                ON geo.id_asentamiento = p.id_asentamiento
               AND geo.codigo_postal = p.codigo_postal
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_guardar_perfil_institucional');
        DB::unprepared("
            CREATE PROCEDURE sp_guardar_perfil_institucional(
                IN p_clave_plantel CHAR(10),
                IN p_nombre_oficial VARCHAR(200),
                IN p_nombre_corto VARCHAR(50),
                IN p_subsistema VARCHAR(100),
                IN p_tipo_institucion VARCHAR(80),
                IN p_lema VARCHAR(255),
                IN p_eslogan_campana VARCHAR(150),
                IN p_rfc_institucional VARCHAR(15),
                IN p_clave_institucional VARCHAR(30),
                IN p_descripcion VARCHAR(500),
                IN p_sitio_web VARCHAR(255),
                IN p_correo_institucional VARCHAR(120),
                IN p_telefono_principal VARCHAR(20),
                IN p_extension_telefonica VARCHAR(10),
                IN p_telefono_secundario VARCHAR(20),
                IN p_telefono_soporte VARCHAR(20),
                IN p_correo_soporte VARCHAR(120),
                IN p_calle VARCHAR(150),
                IN p_numero_exterior VARCHAR(20),
                IN p_numero_interior VARCHAR(20),
                IN p_colonia_comunidad VARCHAR(120),
                IN p_municipio VARCHAR(80),
                IN p_estado VARCHAR(80),
                IN p_codigo_postal VARCHAR(5),
                IN p_id_asentamiento VARCHAR(5),
                IN p_referencia_direccion VARCHAR(255),
                IN p_latitud DECIMAL(10, 7),
                IN p_longitud DECIMAL(10, 7),
                IN p_ruta_logo_principal VARCHAR(255),
                IN p_ruta_isotipo VARCHAR(255),
                IN p_ruta_logo_secundario VARCHAR(255),
                IN p_ruta_banner_portada VARCHAR(255),
                IN p_ruta_favicon VARCHAR(255),
                IN p_director_nombre VARCHAR(150),
                IN p_director_cargo VARCHAR(150),
                IN p_director_correo VARCHAR(120),
                IN p_director_telefono VARCHAR(20),
                IN p_director_extension VARCHAR(10),
                IN p_director_fecha_inicio DATE,
                IN p_director_fecha_fin DATE,
                IN p_director_ruta_fotografia VARCHAR(255),
                IN p_cve_estatus_cargo VARCHAR(20),
                IN p_red_facebook VARCHAR(255),
                IN p_red_twitter_x VARCHAR(255),
                IN p_red_instagram VARCHAR(255),
                IN p_red_youtube VARCHAR(255),
                IN p_red_tiktok VARCHAR(255),
                IN p_red_otros VARCHAR(255),
                IN p_cve_estatus_perfil VARCHAR(20),
                IN p_curp_operador CHAR(18)
            )
            BEGIN
                DECLARE v_existe INT DEFAULT 0;
                DECLARE v_cp VARCHAR(5);
                DECLARE v_asenta VARCHAR(5);

                SET v_cp = COALESCE(NULLIF(TRIM(p_codigo_postal), ''), '63400');
                SET v_asenta = COALESCE(NULLIF(TRIM(p_id_asentamiento), ''), '01XIV');

                IF NOT EXISTS (SELECT 1 FROM asentamientos WHERE codigo_postal = v_cp AND id_asentamiento = v_asenta) THEN
                    SELECT id_asentamiento INTO v_asenta
                    FROM asentamientos
                    WHERE codigo_postal = v_cp
                    LIMIT 1;
                    IF v_asenta IS NULL THEN
                        SET v_cp = '63400';
                        SET v_asenta = '01XIV';
                    END IF;
                END IF;

                SELECT COUNT(*) INTO v_existe
                FROM perfil_institucional_itnn
                WHERE clave_plantel = p_clave_plantel;

                IF v_existe > 0 THEN
                    UPDATE perfil_institucional_itnn SET
                        nombre_oficial           = p_nombre_oficial,
                        nombre_corto             = p_nombre_corto,
                        subsistema               = p_subsistema,
                        tipo_institucion         = p_tipo_institucion,
                        lema                     = p_lema,
                        eslogan_campana          = p_eslogan_campana,
                        rfc_institucional        = p_rfc_institucional,
                        clave_institucional      = p_clave_institucional,
                        descripcion              = p_descripcion,
                        sitio_web                = p_sitio_web,
                        correo_institucional     = p_correo_institucional,
                        correo_soporte           = p_correo_soporte,
                        calle                    = p_calle,
                        numero_exterior          = p_numero_exterior,
                        numero_interior          = p_numero_interior,
                        codigo_postal            = v_cp,
                        id_asentamiento          = v_asenta,
                        referencia_direccion     = p_referencia_direccion,
                        latitud                  = p_latitud,
                        longitud                 = p_longitud,
                        director_nombre          = p_director_nombre,
                        director_cargo           = p_director_cargo,
                        director_correo          = p_director_correo,
                        director_fecha_inicio    = p_director_fecha_inicio,
                        director_fecha_fin       = p_director_fecha_fin,
                        director_ruta_fotografia = COALESCE(p_director_ruta_fotografia, director_ruta_fotografia),
                        cve_estatus_cargo        = p_cve_estatus_cargo,
                        cve_estatus_perfil       = p_cve_estatus_perfil,
                        curp_actualizador        = p_curp_operador,
                        updated_at               = NOW()
                    WHERE clave_plantel = p_clave_plantel;
                ELSE
                    INSERT INTO perfil_institucional_itnn (
                        clave_plantel, nombre_oficial, nombre_corto, subsistema, tipo_institucion,
                        lema, eslogan_campana, rfc_institucional, clave_institucional, descripcion,
                        sitio_web, correo_institucional, correo_soporte, calle, numero_exterior,
                        numero_interior, codigo_postal, id_asentamiento, referencia_direccion,
                        latitud, longitud, director_nombre, director_cargo, director_correo,
                        director_fecha_inicio, director_fecha_fin, director_ruta_fotografia,
                        cve_estatus_cargo, cve_estatus_perfil, curp_creador, curp_actualizador,
                        created_at, updated_at
                    ) VALUES (
                        p_clave_plantel, p_nombre_oficial, p_nombre_corto, p_subsistema, p_tipo_institucion,
                        p_lema, p_eslogan_campana, p_rfc_institucional, p_clave_institucional, p_descripcion,
                        p_sitio_web, p_correo_institucional, p_correo_soporte, p_calle, p_numero_exterior,
                        p_numero_interior, v_cp, v_asenta, p_referencia_direccion,
                        p_latitud, p_longitud, p_director_nombre, p_director_cargo, p_director_correo,
                        p_director_fecha_inicio, p_director_fecha_fin, p_director_ruta_fotografia,
                        p_cve_estatus_cargo, p_cve_estatus_perfil, p_curp_operador, p_curp_operador,
                        NOW(), NOW()
                    );
                END IF;

                -- Sincronizar contactos telefónicos 1:N
                IF p_telefono_principal IS NOT NULL AND TRIM(p_telefono_principal) <> '' THEN
                    DELETE FROM perfil_telefonos_contacto WHERE clave_plantel = p_clave_plantel AND codigo_tipo_telefono = 'TEL_PRINCIPAL';
                    INSERT INTO perfil_telefonos_contacto (clave_plantel, codigo_tipo_telefono, numero, extension, es_principal, fecha_registro)
                    VALUES (p_clave_plantel, 'TEL_PRINCIPAL', TRIM(p_telefono_principal), p_extension_telefonica, 1, NOW());
                END IF;

                IF p_telefono_secundario IS NOT NULL AND TRIM(p_telefono_secundario) <> '' THEN
                    DELETE FROM perfil_telefonos_contacto WHERE clave_plantel = p_clave_plantel AND codigo_tipo_telefono = 'TEL_SECUNDARIO';
                    INSERT INTO perfil_telefonos_contacto (clave_plantel, codigo_tipo_telefono, numero, extension, es_principal, fecha_registro)
                    VALUES (p_clave_plantel, 'TEL_SECUNDARIO', TRIM(p_telefono_secundario), NULL, 0, NOW());
                END IF;

                IF p_telefono_soporte IS NOT NULL AND TRIM(p_telefono_soporte) <> '' THEN
                    DELETE FROM perfil_telefonos_contacto WHERE clave_plantel = p_clave_plantel AND codigo_tipo_telefono = 'TEL_SOPORTE';
                    INSERT INTO perfil_telefonos_contacto (clave_plantel, codigo_tipo_telefono, numero, extension, es_principal, fecha_registro)
                    VALUES (p_clave_plantel, 'TEL_SOPORTE', TRIM(p_telefono_soporte), NULL, 0, NOW());
                END IF;

                IF p_director_telefono IS NOT NULL AND TRIM(p_director_telefono) <> '' THEN
                    DELETE FROM perfil_telefonos_contacto WHERE clave_plantel = p_clave_plantel AND codigo_tipo_telefono = 'TEL_DIRECCION';
                    INSERT INTO perfil_telefonos_contacto (clave_plantel, codigo_tipo_telefono, numero, extension, es_principal, fecha_registro)
                    VALUES (p_clave_plantel, 'TEL_DIRECCION', TRIM(p_director_telefono), p_director_extension, 0, NOW());
                END IF;

                -- Sincronizar redes sociales 1:N
                IF p_red_facebook IS NOT NULL AND TRIM(p_red_facebook) <> '' THEN
                    INSERT INTO perfil_redes_sociales (clave_plantel, codigo_red_social, url_perfil, es_oficial, fecha_registro)
                    VALUES (p_clave_plantel, 'FACEBOOK', TRIM(p_red_facebook), 1, NOW())
                    ON DUPLICATE KEY UPDATE url_perfil = VALUES(url_perfil);
                END IF;

                IF p_red_twitter_x IS NOT NULL AND TRIM(p_red_twitter_x) <> '' THEN
                    INSERT INTO perfil_redes_sociales (clave_plantel, codigo_red_social, url_perfil, es_oficial, fecha_registro)
                    VALUES (p_clave_plantel, 'X_TWITTER', TRIM(p_red_twitter_x), 1, NOW())
                    ON DUPLICATE KEY UPDATE url_perfil = VALUES(url_perfil);
                END IF;

                IF p_red_instagram IS NOT NULL AND TRIM(p_red_instagram) <> '' THEN
                    INSERT INTO perfil_redes_sociales (clave_plantel, codigo_red_social, url_perfil, es_oficial, fecha_registro)
                    VALUES (p_clave_plantel, 'INSTAGRAM', TRIM(p_red_instagram), 1, NOW())
                    ON DUPLICATE KEY UPDATE url_perfil = VALUES(url_perfil);
                END IF;

                IF p_red_youtube IS NOT NULL AND TRIM(p_red_youtube) <> '' THEN
                    INSERT INTO perfil_redes_sociales (clave_plantel, codigo_red_social, url_perfil, es_oficial, fecha_registro)
                    VALUES (p_clave_plantel, 'YOUTUBE', TRIM(p_red_youtube), 1, NOW())
                    ON DUPLICATE KEY UPDATE url_perfil = VALUES(url_perfil);
                END IF;

                IF p_red_tiktok IS NOT NULL AND TRIM(p_red_tiktok) <> '' THEN
                    INSERT INTO perfil_redes_sociales (clave_plantel, codigo_red_social, url_perfil, es_oficial, fecha_registro)
                    VALUES (p_clave_plantel, 'TIKTOK', TRIM(p_red_tiktok), 1, NOW())
                    ON DUPLICATE KEY UPDATE url_perfil = VALUES(url_perfil);
                END IF;

                UPDATE planteles_configuracion SET
                    nombre_institucion       = p_nombre_oficial,
                    siglas                   = p_nombre_corto,
                    codigo_postal            = v_cp,
                    id_asentamiento          = v_asenta,
                    calle_y_numero           = CONCAT(p_calle, ' ', p_numero_exterior),
                    telefono_principal       = LEFT(REGEXP_REPLACE(COALESCE(p_telefono_principal, ''), '[^0-9]', ''), 10),
                    telefono_contacto        = LEFT(REGEXP_REPLACE(COALESCE(p_telefono_principal, ''), '[^0-9]', ''), 10),
                    correo_contacto          = p_correo_institucional,
                    sitio_web                = p_sitio_web,
                    ruta_logo_institucional  = COALESCE(p_ruta_logo_principal, ruta_logo_institucional),
                    ruta_logotipo            = COALESCE(p_ruta_logo_principal, ruta_logotipo),
                    ruta_portada_itnn        = COALESCE(p_ruta_banner_portada, ruta_portada_itnn),
                    fecha_actualizacion      = NOW()
                WHERE clave_plantel = p_clave_plantel;

                SELECT * FROM vw_perfil_institucional_completo
                WHERE clave_plantel = p_clave_plantel;
            END
        ");

        // =====================================================================
        // 6. sp_crear_cuenta_director: soporte para transición de correo institucional
        // =====================================================================
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_crear_cuenta_director');
        DB::unprepared("
            CREATE PROCEDURE sp_crear_cuenta_director(
                IN p_curp CHAR(18),
                IN p_correo VARCHAR(150),
                IN p_contrasena_hash VARCHAR(255),
                IN p_token_activacion VARCHAR(64),
                IN p_fecha_expiracion DATETIME
            )
            BEGIN
                DECLARE v_curp_existente CHAR(18) DEFAULT NULL;
                DECLARE v_token_existente VARCHAR(64) DEFAULT NULL;
                DECLARE v_correo_existente VARCHAR(150) DEFAULT NULL;
                DECLARE v_rol_existente VARCHAR(20) DEFAULT NULL;

                SELECT curp, token_activacion, correo_acceso, codigo_rol
                INTO v_curp_existente, v_token_existente, v_correo_existente, v_rol_existente
                FROM cuentas_acceso
                WHERE curp = p_curp
                LIMIT 1;

                -- Si el correo institucional estaba asignado a un director anterior (distinta CURP), liberar el correo
                UPDATE cuentas_acceso
                SET correo_acceso = CONCAT(LOWER(curp), '.hist@ems.edu.mx')
                WHERE LOWER(correo_acceso) = LOWER(TRIM(p_correo))
                  AND curp <> p_curp
                  AND codigo_rol IN ('DIR_PLANT', 'DIR_EMS');

                IF v_curp_existente IS NOT NULL THEN
                    UPDATE cuentas_acceso
                    SET codigo_rol = CASE WHEN codigo_rol IN ('DIR_EMS', 'DIR_PLANT') THEN 'DIR_PLANT' ELSE codigo_rol END,
                        correo_acceso = COALESCE(NULLIF(TRIM(p_correo), ''), correo_acceso),
                        token_activacion = COALESCE(p_token_activacion, token_activacion),
                        fecha_expiracion_token = COALESCE(p_fecha_expiracion, fecha_expiracion_token)
                    WHERE curp = p_curp;

                    SELECT 0 AS cuenta_creada,
                           COALESCE(p_token_activacion, v_token_existente) AS token_activacion,
                           COALESCE(NULLIF(TRIM(p_correo), ''), v_correo_existente) AS correo_acceso;
                ELSE
                    INSERT INTO cuentas_acceso (
                        curp, correo_acceso, contrasena_hash, codigo_rol, activo,
                        cuenta_confirmada, metodo_autenticacion, token_activacion, fecha_expiracion_token
                    ) VALUES (
                        p_curp, p_correo, p_contrasena_hash, 'DIR_PLANT', 1,
                        0, 'PASSWORD', p_token_activacion, p_fecha_expiracion
                    );
                    SELECT 1 AS cuenta_creada, p_token_activacion AS token_activacion, p_correo AS correo_acceso;
                END IF;
            END
        ");

        // =====================================================================
        // 7. sp_confirmar_activacion_plantel, FKs ON UPDATE CASCADE y asentamiento ('63400', '00001')
        // =====================================================================
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_confirmar_activacion_plantel');
        DB::unprepared("
            CREATE PROCEDURE sp_confirmar_activacion_plantel(
                IN p_token_activacion VARCHAR(100)
            )
            BEGIN
                DECLARE v_curp CHAR(18) DEFAULT NULL;
                DECLARE v_cuenta_confirmada TINYINT DEFAULT 0;
                DECLARE v_fecha_expiracion DATETIME DEFAULT NULL;
                DECLARE v_clave_plantel VARCHAR(30) DEFAULT NULL;
                DECLARE v_codigo_convocatoria VARCHAR(30) DEFAULT NULL;
                DECLARE v_nombre_plantel VARCHAR(200) DEFAULT NULL;
                DECLARE v_estado_resultado VARCHAR(30) DEFAULT 'TOKEN_INVALIDO';

                SELECT curp, cuenta_confirmada, fecha_expiracion_token
                INTO v_curp, v_cuenta_confirmada, v_fecha_expiracion
                FROM cuentas_acceso
                WHERE token_activacion = p_token_activacion
                LIMIT 1;

                IF v_curp IS NOT NULL THEN
                    SELECT cpp.clave_plantel, cpp.codigo_convocatoria, p.nombre
                    INTO v_clave_plantel, v_codigo_convocatoria, v_nombre_plantel
                    FROM convocatoria_planteles_participantes cpp
                    JOIN planteles_medio_superior p ON p.clave_plantel = cpp.clave_plantel
                    LEFT JOIN planteles_configuracion cfg ON cfg.clave_plantel = cpp.clave_plantel
                    LEFT JOIN historial_directores_plantel hdp ON hdp.clave_plantel = cpp.clave_plantel AND hdp.codigo_estado = 'ACT'
                    WHERE cpp.curp_director_responsable = v_curp
                       OR cfg.curp_director_actual = v_curp
                       OR hdp.curp = v_curp
                    ORDER BY (cpp.codigo_estado = 'PEND_ACTIVACION') DESC, cpp.fecha_registro DESC
                    LIMIT 1;

                    IF v_fecha_expiracion IS NOT NULL AND v_fecha_expiracion < NOW() THEN
                        SET v_estado_resultado = 'EXPIRADO';
                        UPDATE convocatoria_planteles_participantes
                        SET codigo_estado = 'EXPIRADO'
                        WHERE (curp_director_responsable = v_curp OR clave_plantel = v_clave_plantel)
                          AND codigo_estado = 'PEND_ACTIVACION';
                    ELSE
                        SET v_estado_resultado = 'ACTIVO';
                        UPDATE convocatoria_planteles_participantes
                        SET codigo_estado = 'CONF',
                            fecha_validacion = NOW()
                        WHERE (curp_director_responsable = v_curp OR clave_plantel = v_clave_plantel)
                          AND codigo_estado IN ('PEND_ACTIVACION', 'PROP');

                        UPDATE planteles_medio_superior p
                        SET p.participa_evento = 1
                        WHERE p.clave_plantel = v_clave_plantel;

                        IF v_cuenta_confirmada = 1 THEN
                            UPDATE cuentas_acceso
                            SET activo = 1
                            WHERE curp = v_curp;
                        END IF;
                    END IF;
                END IF;

                SELECT v_estado_resultado AS estado,
                       v_clave_plantel AS clave_plantel,
                       v_nombre_plantel AS nombre_plantel,
                       v_codigo_convocatoria AS codigo_convocatoria,
                       v_curp AS curp,
                       v_cuenta_confirmada AS cuenta_confirmada;
            END
        ");

        // Asegurar ON UPDATE CASCADE en llaves foráneas hacia planteles_medio_superior(clave_plantel)
        foreach ([
            ['table' => 'convocatoria_docentes_plantel', 'fk' => 'fk_cdp_plantel'],
            ['table' => 'convocatoria_planteles_participantes', 'fk' => 'fk_cpp_plantel'],
            ['table' => 'plantel_coordinadores', 'fk' => 'fk_pc_plantel'],
        ] as $fkConfig) {
            $rule = DB::selectOne("
                SELECT UPDATE_RULE
                FROM information_schema.REFERENTIAL_CONSTRAINTS
                WHERE CONSTRAINT_SCHEMA = DATABASE()
                  AND TABLE_NAME = ?
                  AND CONSTRAINT_NAME = ?
            ", [$fkConfig['table'], $fkConfig['fk']]);

            if ($rule && $rule->UPDATE_RULE !== 'CASCADE') {
                DB::statement("ALTER TABLE `{$fkConfig['table']}` DROP FOREIGN KEY `{$fkConfig['fk']}`");
                DB::statement("
                    ALTER TABLE `{$fkConfig['table']}`
                    ADD CONSTRAINT `{$fkConfig['fk']}`
                    FOREIGN KEY (`clave_plantel`) REFERENCES `planteles_medio_superior` (`clave_plantel`)
                    ON UPDATE CASCADE ON DELETE RESTRICT
                ");
            }
        }

        // Si uk_asentamientos_id sigue siendo UNIQUE, reemplazar por índice no único para permitir ('00001', '63400')
        $ukAsenta = DB::selectOne("
            SELECT INDEX_NAME
            FROM information_schema.STATISTICS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'asentamientos'
              AND INDEX_NAME = 'uk_asentamientos_id'
            LIMIT 1
        ");
        if ($ukAsenta) {
            DB::statement('ALTER TABLE asentamientos ADD INDEX idx_asentamientos_id (id_asentamiento), DROP INDEX uk_asentamientos_id');
        }

        DB::statement("
            INSERT IGNORE INTO asentamientos (
                id_asentamiento, codigo_postal, id_municipio, id_ciudad, id_tipo_asenta, nombre_asentamiento
            )
            SELECT
                '00001', '63400', id_municipio, id_ciudad, id_tipo_asenta, nombre_asentamiento
            FROM asentamientos
            WHERE codigo_postal = '63400'
            LIMIT 1
        ");

        // Restaurar director base de 01DBH0004I si fue modificado por pruebas previas
        if (DB::table('personas')->where('curp', 'DIRT990101HNNRXX01')->exists()) {
            DB::table('planteles_configuracion')
                ->where('clave_plantel', '01DBH0004I')
                ->update(['curp_director_actual' => 'DIRT990101HNNRXX01']);

            DB::table('historial_directores_plantel')
                ->where('clave_plantel', '01DBH0004I')
                ->where('curp', '!=', 'DIRT990101HNNRXX01')
                ->update([
                    'fecha_fin' => now()->toDateString(),
                    'codigo_estado' => 'CONC',
                ]);

            DB::table('historial_directores_plantel')
                ->where('clave_plantel', '01DBH0004I')
                ->where('curp', 'DIRT990101HNNRXX01')
                ->update([
                    'fecha_fin' => null,
                    'codigo_estado' => 'ACT',
                ]);

            DB::table('convocatoria_planteles_participantes')
                ->where('clave_plantel', '01DBH0004I')
                ->update([
                    'codigo_estado' => 'CONF',
                    'curp_director_responsable' => 'DIRT990101HNNRXX01',
                ]);
        }

        // Restaurar cuenta canónica de director EMS (DIRE010101HNNEEE01) si fue modificada por pruebas sin transacción
        if (DB::table('personas')->where('curp', 'DIRE010101HNNEEE01')->exists()) {
            DB::table('personas')
                ->where('curp', 'DIRE010101HNNEEE01')
                ->update([
                    'correo_electronico' => 'director.cbta@nortenayarit.tecnm.mx',
                ]);

            DB::table('cuentas_acceso')
                ->where('curp', 'DIRE010101HNNEEE01')
                ->update([
                    'correo_acceso' => 'director.cbta@nortenayarit.tecnm.mx',
                    'contrasena_hash' => bcrypt('Director#2027'),
                    'codigo_rol' => 'DIR_PLANT',
                    'cuenta_confirmada' => 1,
                    'activo' => 1,
                ]);
        }
    }

    public function down(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_consultar_catalogo');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_planteles_consultar_vista_paginada');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_seguridad_obtener_permisos_usuario');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_seguridad_autenticar_sso_google');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_seguridad_buscar_principal_clave');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_seguridad_buscar_principal_identificador');
        DB::unprepared('DROP VIEW IF EXISTS vw_usuarios_seguridad_principal');
    }
};
