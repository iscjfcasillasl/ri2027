<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $dbName = DB::getDatabaseName();

        // =====================================================================
        // 1. TIPOS DE DOCUMENTOS OFICIALES Y VERSIONADO INMUTABLE DE PLANTILLAS
        // =====================================================================
        DB::statement("
            INSERT IGNORE INTO cat_tipos_documento_expedido (codigo_tipo_documento, nombre, descripcion, destinatario_tipo, activo, created_at, updated_at) VALUES
            ('OFICIO_COMISION', 'Oficio de Comisión e Invitación Oficial', 'Oficio institucional dirigido a planteles EMS, comités evaluadores y asesores.', 'PLANTEL', 1, NOW(), NOW()),
            ('PREMIO_ESTATAL', 'Reconocimiento y Premio Estatal ITNN', 'Distinción oficial de premiación estatal entregada por el Director del ITNN.', 'ALUMNO', 1, NOW(), NOW())
        ");

        $colsPlantilla = [
            ['version', 'SMALLINT UNSIGNED NOT NULL DEFAULT 1 AFTER codigo_convocatoria'],
            ['codigo_plantilla_origen', 'VARCHAR(40) NULL AFTER version'],
            ['curp_autor', 'CHAR(18) NULL AFTER codigo_plantilla_origen'],
        ];
        foreach ($colsPlantilla as [$col, $def]) {
            $existe = DB::selectOne(
                'SELECT COUNT(1) AS c FROM information_schema.columns WHERE table_schema = ? AND table_name = ? AND column_name = ?',
                [$dbName, 'plantillas_reconocimientos', $col]
            );
            if ((int) ($existe->c ?? 0) === 0) {
                DB::unprepared("ALTER TABLE `plantillas_reconocimientos` ADD COLUMN `{$col}` {$def}");
            }
        }

        // Trigger BD R-PLANTILLA-1: impide mutar una plantilla ya usada en documentos_expedidos (solo archivar activo 1 -> 0)
        DB::unprepared('DROP TRIGGER IF EXISTS trg_plantillas_inmutabilidad_bu');
        DB::unprepared('
            CREATE TRIGGER trg_plantillas_inmutabilidad_bu
            BEFORE UPDATE ON plantillas_reconocimientos
            FOR EACH ROW
            BEGIN
                IF EXISTS (SELECT 1 FROM documentos_expedidos WHERE codigo_plantilla = OLD.codigo_plantilla LIMIT 1) THEN
                    IF (
                        OLD.nombre_plantilla <> NEW.nombre_plantilla OR
                        OLD.codigo_tipo_documento <> NEW.codigo_tipo_documento OR
                        OLD.codigo_convocatoria <> NEW.codigo_convocatoria OR
                        COALESCE(OLD.ruta_encabezado, "") <> COALESCE(NEW.ruta_encabezado, "") OR
                        COALESCE(OLD.ruta_fondo, "") <> COALESCE(NEW.ruta_fondo, "") OR
                        COALESCE(OLD.ruta_pie_pagina, "") <> COALESCE(NEW.ruta_pie_pagina, "") OR
                        COALESCE(OLD.texto_introductorio, "") <> COALESCE(NEW.texto_introductorio, "") OR
                        COALESCE(OLD.texto_motivo, "") <> COALESCE(NEW.texto_motivo, "") OR
                        COALESCE(OLD.texto_legal_acreditacion, "") <> COALESCE(NEW.texto_legal_acreditacion, "") OR
                        COALESCE(OLD.nombre_firmante_1, "") <> COALESCE(NEW.nombre_firmante_1, "") OR
                        COALESCE(OLD.cargo_firmante_1, "") <> COALESCE(NEW.cargo_firmante_1, "") OR
                        COALESCE(OLD.nombre_firmante_2, "") <> COALESCE(NEW.nombre_firmante_2, "") OR
                        COALESCE(OLD.cargo_firmante_2, "") <> COALESCE(NEW.cargo_firmante_2, "") OR
                        OLD.orientacion <> NEW.orientacion OR
                        OLD.color_texto_principal <> NEW.color_texto_principal OR
                        OLD.color_texto_acento <> NEW.color_texto_acento
                    ) THEN
                        SIGNAL SQLSTATE "45000"
                            SET MESSAGE_TEXT = "R-PLANTILLA-1: Esta plantilla ya emitió documentos oficiales; debe crearse una nueva versión histórica.";
                    END IF;
                END IF;
            END
        ');

        // Vista detallada con metadatos completos de plantilla para PDF e historial
        DB::unprepared('
            CREATE OR REPLACE VIEW vw_documentos_expedidos_detalle AS
            SELECT
                d.folio_documento,
                d.codigo_plantilla,
                p.nombre_plantilla,
                p.version AS version_plantilla,
                d.codigo_convocatoria,
                c.nombre AS nombre_convocatoria,
                d.codigo_tipo_documento,
                td.nombre AS nombre_tipo_documento,
                d.tipo_destinatario,
                d.curp_destinatario,
                d.clave_plantel_destinatario,
                pl.nombre AS nombre_plantel_destinatario,
                sub.nombre AS nombre_subsistema_plantel,
                d.nombre_impreso_destinatario,
                d.texto_distincion,
                d.numero_libro,
                d.numero_hoja,
                d.numero_registro_hoja,
                d.numero_registro_consecutivo,
                d.categoria_documento,
                d.fase_premiacion,
                d.lugar_obtenido,
                d.sello_digital_hash,
                d.cadena_original_firma,
                d.codigo_qr_contenido,
                d.fecha_expedicion,
                d.codigo_estado,
                p.ruta_fondo,
                p.ruta_encabezado,
                p.ruta_pie_pagina,
                p.color_texto_principal,
                p.color_texto_acento,
                p.fuente_familia,
                p.orientacion,
                p.texto_introductorio,
                p.texto_motivo,
                p.texto_legal_acreditacion,
                p.nombre_firmante_1,
                p.cargo_firmante_1,
                p.ruta_sello_o_firma_1,
                p.nombre_firmante_2,
                p.cargo_firmante_2,
                p.ruta_sello_o_firma_2,
                p.incluye_codigo_qr
            FROM documentos_expedidos d
            LEFT JOIN plantillas_reconocimientos p ON d.codigo_plantilla = p.codigo_plantilla
            LEFT JOIN convocatorias c ON d.codigo_convocatoria = c.codigo_convocatoria
            LEFT JOIN cat_tipos_documento_expedido td ON d.codigo_tipo_documento = td.codigo_tipo_documento
            LEFT JOIN planteles_medio_superior pl ON d.clave_plantel_destinatario = pl.clave_plantel
            LEFT JOIN subsistemas sub ON pl.codigo_subsistema = sub.codigo_subsistema
        ');

        DB::unprepared('
            CREATE OR REPLACE VIEW vw_plantillas_reconocimientos_catalogo AS
            SELECT
                p.codigo_plantilla,
                p.nombre_plantilla,
                p.codigo_tipo_documento,
                td.nombre AS nombre_tipo_documento,
                td.destinatario_tipo,
                p.codigo_convocatoria,
                c.nombre AS nombre_convocatoria,
                c.anio AS anio_convocatoria,
                c.activo AS convocatoria_activa,
                p.version,
                p.codigo_plantilla_origen,
                p.curp_autor,
                p.ruta_encabezado,
                p.ruta_fondo,
                p.ruta_pie_pagina,
                p.color_texto_principal,
                p.color_texto_acento,
                p.fuente_familia,
                p.orientacion,
                p.texto_introductorio,
                p.texto_motivo,
                p.texto_legal_acreditacion,
                p.nombre_firmante_1,
                p.cargo_firmante_1,
                p.ruta_sello_o_firma_1,
                p.nombre_firmante_2,
                p.cargo_firmante_2,
                p.ruta_sello_o_firma_2,
                p.algoritmo_firma,
                p.incluye_codigo_qr,
                p.url_validacion_base,
                p.activo,
                p.created_at,
                p.updated_at,
                (SELECT COUNT(1) FROM documentos_expedidos de WHERE de.codigo_plantilla = p.codigo_plantilla) AS total_documentos_emitidos
            FROM plantillas_reconocimientos p
            INNER JOIN cat_tipos_documento_expedido td ON td.codigo_tipo_documento = p.codigo_tipo_documento
            INNER JOIN convocatorias c ON c.codigo_convocatoria = p.codigo_convocatoria
        ');

        // SP de guardado / versionado inmutable R-PLANTILLA-1
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_guardar_plantilla_documento');
        DB::unprepared('
            CREATE PROCEDURE sp_guardar_plantilla_documento(
                IN p_codigo_plantilla VARCHAR(40),
                IN p_nombre_plantilla VARCHAR(150),
                IN p_codigo_tipo_documento VARCHAR(30),
                IN p_codigo_convocatoria VARCHAR(20),
                IN p_ruta_encabezado VARCHAR(255),
                IN p_ruta_fondo VARCHAR(255),
                IN p_ruta_pie_pagina VARCHAR(255),
                IN p_color_texto_principal VARCHAR(10),
                IN p_color_texto_acento VARCHAR(10),
                IN p_fuente_familia VARCHAR(50),
                IN p_orientacion VARCHAR(15),
                IN p_texto_introductorio TEXT,
                IN p_texto_motivo TEXT,
                IN p_texto_legal TEXT,
                IN p_nombre_firmante_1 VARCHAR(150),
                IN p_cargo_firmante_1 VARCHAR(150),
                IN p_ruta_firma_1 VARCHAR(255),
                IN p_nombre_firmante_2 VARCHAR(150),
                IN p_cargo_firmante_2 VARCHAR(150),
                IN p_ruta_firma_2 VARCHAR(255),
                IN p_incluye_qr TINYINT(1),
                IN p_url_validacion VARCHAR(255),
                IN p_activar TINYINT(1),
                IN p_curp_autor CHAR(18)
            )
            BEGIN
                DECLARE v_existe INT DEFAULT 0;
                DECLARE v_usos INT DEFAULT 0;
                DECLARE v_version_actual INT DEFAULT 1;
                DECLARE v_origen VARCHAR(40) DEFAULT NULL;
                DECLARE v_root VARCHAR(34);
                DECLARE v_nuevo_codigo VARCHAR(40);
                DECLARE v_next_ver INT DEFAULT 2;
                DECLARE v_codigo_final VARCHAR(40);
                DECLARE v_accion VARCHAR(20) DEFAULT "CREADA";

                IF NOT EXISTS (SELECT 1 FROM convocatorias WHERE codigo_convocatoria = p_codigo_convocatoria) THEN
                    SIGNAL SQLSTATE "45000" SET MESSAGE_TEXT = "La convocatoria especificada para la plantilla no existe.";
                END IF;
                IF NOT EXISTS (SELECT 1 FROM cat_tipos_documento_expedido WHERE codigo_tipo_documento = p_codigo_tipo_documento) THEN
                    SIGNAL SQLSTATE "45000" SET MESSAGE_TEXT = "El tipo de documento indicado no existe en catálogo.";
                END IF;

                SELECT COUNT(*), COALESCE(MAX(version), 1), MAX(codigo_plantilla_origen)
                INTO v_existe, v_version_actual, v_origen
                FROM plantillas_reconocimientos
                WHERE codigo_plantilla = p_codigo_plantilla;

                IF v_existe > 0 THEN
                    SELECT COUNT(*) INTO v_usos
                    FROM documentos_expedidos
                    WHERE codigo_plantilla = p_codigo_plantilla;

                    IF v_usos > 0 THEN
                        -- R-PLANTILLA-1: Inmutable por uso -> archivar anterior y versionar nueva PK
                        UPDATE plantillas_reconocimientos
                        SET activo = 0, updated_at = NOW()
                        WHERE codigo_plantilla = p_codigo_plantilla;

                        SET v_root = LEFT(REGEXP_REPLACE(COALESCE(v_origen, p_codigo_plantilla), "-V[0-9]+$", ""), 33);
                        SELECT COALESCE(MAX(version), v_version_actual) + 1 INTO v_next_ver
                        FROM plantillas_reconocimientos
                        WHERE codigo_plantilla_origen = COALESCE(v_origen, p_codigo_plantilla)
                           OR codigo_plantilla = COALESCE(v_origen, p_codigo_plantilla);

                        SET v_nuevo_codigo = CONCAT(v_root, "-V", v_next_ver);
                        WHILE EXISTS (SELECT 1 FROM plantillas_reconocimientos WHERE codigo_plantilla = v_nuevo_codigo) DO
                            SET v_next_ver = v_next_ver + 1;
                            SET v_nuevo_codigo = CONCAT(v_root, "-V", v_next_ver);
                        END WHILE;

                        IF p_activar = 1 THEN
                            UPDATE plantillas_reconocimientos
                            SET activo = 0, updated_at = NOW()
                            WHERE codigo_convocatoria = p_codigo_convocatoria
                              AND codigo_tipo_documento = p_codigo_tipo_documento;
                        END IF;

                        INSERT INTO plantillas_reconocimientos (
                            codigo_plantilla, nombre_plantilla, codigo_tipo_documento, codigo_convocatoria,
                            version, codigo_plantilla_origen, curp_autor,
                            ruta_encabezado, ruta_fondo, ruta_pie_pagina,
                            color_texto_principal, color_texto_acento, fuente_familia, orientacion,
                            texto_introductorio, texto_motivo, texto_legal_acreditacion,
                            nombre_firmante_1, cargo_firmante_1, ruta_sello_o_firma_1,
                            nombre_firmante_2, cargo_firmante_2, ruta_sello_o_firma_2,
                            algoritmo_firma, incluye_codigo_qr, url_validacion_base, activo, created_at, updated_at
                        ) VALUES (
                            v_nuevo_codigo, p_nombre_plantilla, p_codigo_tipo_documento, p_codigo_convocatoria,
                            v_next_ver, COALESCE(v_origen, p_codigo_plantilla), p_curp_autor,
                            p_ruta_encabezado, p_ruta_fondo, p_ruta_pie_pagina,
                            COALESCE(NULLIF(p_color_texto_principal, ""), "#1b396a"),
                            COALESCE(NULLIF(p_color_texto_acento, ""), "#bc955c"),
                            COALESCE(NULLIF(p_fuente_familia, ""), "Inter, sans-serif"),
                            COALESCE(NULLIF(p_orientacion, ""), "HORIZONTAL"),
                            p_texto_introductorio, p_texto_motivo, p_texto_legal,
                            p_nombre_firmante_1, p_cargo_firmante_1, p_ruta_firma_1,
                            p_nombre_firmante_2, p_cargo_firmante_2, p_ruta_firma_2,
                            "SHA256withRSA", p_incluye_qr, COALESCE(NULLIF(p_url_validacion, ""), "/verificar-documento"), p_activar, NOW(), NOW()
                        );
                        SET v_codigo_final = v_nuevo_codigo;
                        SET v_accion = "VERSIONADA";
                    ELSE
                        IF p_activar = 1 THEN
                            UPDATE plantillas_reconocimientos
                            SET activo = 0, updated_at = NOW()
                            WHERE codigo_convocatoria = p_codigo_convocatoria
                              AND codigo_tipo_documento = p_codigo_tipo_documento
                              AND codigo_plantilla <> p_codigo_plantilla;
                        END IF;

                        UPDATE plantillas_reconocimientos
                        SET
                            nombre_plantilla = p_nombre_plantilla,
                            codigo_tipo_documento = p_codigo_tipo_documento,
                            codigo_convocatoria = p_codigo_convocatoria,
                            ruta_encabezado = COALESCE(NULLIF(TRIM(p_ruta_encabezado), ""), ruta_encabezado),
                            ruta_fondo = COALESCE(NULLIF(TRIM(p_ruta_fondo), ""), ruta_fondo),
                            ruta_pie_pagina = COALESCE(NULLIF(TRIM(p_ruta_pie_pagina), ""), ruta_pie_pagina),
                            color_texto_principal = COALESCE(NULLIF(p_color_texto_principal, ""), color_texto_principal),
                            color_texto_acento = COALESCE(NULLIF(p_color_texto_acento, ""), color_texto_acento),
                            fuente_familia = COALESCE(NULLIF(p_fuente_familia, ""), fuente_familia),
                            orientacion = COALESCE(NULLIF(p_orientacion, ""), orientacion),
                            texto_introductorio = p_texto_introductorio,
                            texto_motivo = p_texto_motivo,
                            texto_legal_acreditacion = p_texto_legal,
                            nombre_firmante_1 = p_nombre_firmante_1,
                            cargo_firmante_1 = p_cargo_firmante_1,
                            ruta_sello_o_firma_1 = COALESCE(NULLIF(TRIM(p_ruta_firma_1), ""), ruta_sello_o_firma_1),
                            nombre_firmante_2 = p_nombre_firmante_2,
                            cargo_firmante_2 = p_cargo_firmante_2,
                            ruta_sello_o_firma_2 = COALESCE(NULLIF(TRIM(p_ruta_firma_2), ""), ruta_sello_o_firma_2),
                            incluye_codigo_qr = p_incluye_qr,
                            url_validacion_base = COALESCE(NULLIF(p_url_validacion, ""), url_validacion_base),
                            activo = p_activar,
                            updated_at = NOW()
                        WHERE codigo_plantilla = p_codigo_plantilla;

                        SET v_codigo_final = p_codigo_plantilla;
                        SET v_accion = "ACTUALIZADA";
                    END IF;
                ELSE
                    IF p_activar = 1 THEN
                        UPDATE plantillas_reconocimientos
                        SET activo = 0, updated_at = NOW()
                        WHERE codigo_convocatoria = p_codigo_convocatoria
                          AND codigo_tipo_documento = p_codigo_tipo_documento;
                    END IF;

                    INSERT INTO plantillas_reconocimientos (
                        codigo_plantilla, nombre_plantilla, codigo_tipo_documento, codigo_convocatoria,
                        version, codigo_plantilla_origen, curp_autor,
                        ruta_encabezado, ruta_fondo, ruta_pie_pagina,
                        color_texto_principal, color_texto_acento, fuente_familia, orientacion,
                        texto_introductorio, texto_motivo, texto_legal_acreditacion,
                        nombre_firmante_1, cargo_firmante_1, ruta_sello_o_firma_1,
                        nombre_firmante_2, cargo_firmante_2, ruta_sello_o_firma_2,
                        algoritmo_firma, incluye_codigo_qr, url_validacion_base, activo, created_at, updated_at
                    ) VALUES (
                        p_codigo_plantilla, p_nombre_plantilla, p_codigo_tipo_documento, p_codigo_convocatoria,
                        1, p_codigo_plantilla, p_curp_autor,
                        p_ruta_encabezado, p_ruta_fondo, p_ruta_pie_pagina,
                        COALESCE(NULLIF(p_color_texto_principal, ""), "#1b396a"),
                        COALESCE(NULLIF(p_color_texto_acento, ""), "#bc955c"),
                        COALESCE(NULLIF(p_fuente_familia, ""), "Inter, sans-serif"),
                        COALESCE(NULLIF(p_orientacion, ""), "HORIZONTAL"),
                        p_texto_introductorio, p_texto_motivo, p_texto_legal,
                        p_nombre_firmante_1, p_cargo_firmante_1, p_ruta_firma_1,
                        p_nombre_firmante_2, p_cargo_firmante_2, p_ruta_firma_2,
                        "SHA256withRSA", p_incluye_qr, COALESCE(NULLIF(p_url_validacion, ""), "/verificar-documento"), p_activar, NOW(), NOW()
                    );
                    SET v_codigo_final = p_codigo_plantilla;
                END IF;

                SELECT v_codigo_final AS codigo_plantilla, v_accion AS accion;
            END
        ');

        // Reforzar sp_expedir_documento_foliado para validar plantilla vigente activa
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_expedir_documento_foliado');
        DB::unprepared('
            CREATE PROCEDURE sp_expedir_documento_foliado(
                IN p_codigo_plantilla VARCHAR(40),
                IN p_tipo_destinatario VARCHAR(20),
                IN p_curp_destinatario VARCHAR(18),
                IN p_clave_plantel VARCHAR(30),
                IN p_nombre_impreso VARCHAR(255),
                IN p_texto_distincion VARCHAR(255),
                IN p_curp_expedidor VARCHAR(18),
                OUT p_folio_generado VARCHAR(60),
                OUT p_sello_hash VARCHAR(64),
                OUT p_url_qr VARCHAR(255)
            )
            BEGIN
                DECLARE v_codigo_convocatoria VARCHAR(20);
                DECLARE v_codigo_tipo_doc VARCHAR(30);
                DECLARE v_activo TINYINT(1) DEFAULT 0;
                DECLARE v_consecutivo INT DEFAULT 1;
                DECLARE v_hoja INT DEFAULT 1;
                DECLARE v_registro_hoja INT DEFAULT 1;
                DECLARE v_prefijo VARCHAR(10);
                DECLARE v_cadena_original TEXT;
                DECLARE v_url_base VARCHAR(255);
                DECLARE v_ahora DATETIME;
                DECLARE v_anio INT DEFAULT 2027;

                SET v_ahora = NOW();

                SELECT codigo_convocatoria, codigo_tipo_documento, url_validacion_base, activo
                INTO v_codigo_convocatoria, v_codigo_tipo_doc, v_url_base, v_activo
                FROM plantillas_reconocimientos
                WHERE codigo_plantilla = p_codigo_plantilla
                LIMIT 1;

                IF v_codigo_convocatoria IS NULL THEN
                    SIGNAL SQLSTATE "45000" SET MESSAGE_TEXT = "La plantilla de documento especificada no existe.";
                END IF;
                IF v_activo <> 1 THEN
                    SIGNAL SQLSTATE "45000" SET MESSAGE_TEXT = "No es posible emitir nuevos documentos con una plantilla histórica archivada.";
                END IF;

                SELECT COALESCE(anio, 2027) INTO v_anio
                FROM convocatorias
                WHERE codigo_convocatoria = v_codigo_convocatoria
                LIMIT 1;

                SELECT COALESCE(MAX(numero_registro_consecutivo), 0) + 1
                INTO v_consecutivo
                FROM documentos_expedidos
                WHERE numero_libro = v_anio
                FOR UPDATE;

                SET v_hoja = CEIL(v_consecutivo / 25.0);
                SET v_registro_hoja = ((v_consecutivo - 1) MOD 25) + 1;

                SET v_prefijo = CASE
                    WHEN v_codigo_tipo_doc IN ("DIPLOMA_GANADOR", "GANADOR") THEN "DIPL"
                    WHEN v_codigo_tipo_doc IN ("CONSTANCIA_ASESOR", "DOCENTE", "DOC_EVAL") THEN "EVAL"
                    WHEN v_codigo_tipo_doc IN ("RECONOCIMIENTO_PLANTEL", "PLANTEL") THEN "PLAN"
                    WHEN v_codigo_tipo_doc = "OFICIO_COMISION" THEN "OFIC"
                    WHEN v_codigo_tipo_doc = "PREMIO_ESTATAL" THEN "PREM"
                    ELSE "PART"
                END;

                SET p_folio_generado = CONCAT("ITNN-", v_anio, "-", v_prefijo, "-", LPAD(HEX(v_consecutivo), 8, "0"));

                SET v_cadena_original = CONCAT_WS(
                    "||",
                    p_folio_generado,
                    p_codigo_plantilla,
                    v_codigo_convocatoria,
                    v_codigo_tipo_doc,
                    p_tipo_destinatario,
                    COALESCE(p_curp_destinatario, ""),
                    COALESCE(p_clave_plantel, ""),
                    p_nombre_impreso,
                    p_texto_distincion,
                    DATE_FORMAT(v_ahora, "%Y-%m-%d %H:%i:%s"),
                    p_curp_expedidor
                );

                SET p_sello_hash = SHA2(v_cadena_original, 256);
                SET p_url_qr = CONCAT(TRIM(TRAILING "/" FROM COALESCE(v_url_base, "/verificar-documento")), "/", p_folio_generado);

                INSERT INTO documentos_expedidos (
                    folio_documento, codigo_plantilla, codigo_convocatoria, codigo_tipo_documento,
                    tipo_destinatario, curp_destinatario, clave_plantel_destinatario, nombre_impreso_destinatario,
                    texto_distincion, numero_libro, numero_hoja, numero_registro_hoja, numero_registro_consecutivo,
                    categoria_documento, fase_premiacion, sello_digital_hash, cadena_original_firma,
                    codigo_qr_contenido, fecha_expedicion, expedido_por_curp, codigo_estado, created_at, updated_at
                ) VALUES (
                    p_folio_generado, p_codigo_plantilla, v_codigo_convocatoria, v_codigo_tipo_doc,
                    p_tipo_destinatario, p_curp_destinatario, p_clave_plantel, p_nombre_impreso,
                    p_texto_distincion, v_anio, v_hoja, v_registro_hoja, v_consecutivo,
                    "PARTICIPACION", "FASE_1", p_sello_hash, v_cadena_original,
                    p_url_qr, v_ahora, p_curp_expedidor, "EMITIDO", v_ahora, v_ahora
                );

                SELECT p_folio_generado AS folio, p_sello_hash AS sello, p_url_qr AS qr;
            END
        ');

        // =====================================================================
        // 2. CONVOCATORIAS: CATÁLOGO COMPLETO, CREACIÓN NUEVA Y ACTIVACIÓN
        // =====================================================================
        DB::unprepared('
            CREATE OR REPLACE VIEW vw_convocatorias_catalogo AS
            SELECT
                c.*,
                (SELECT COUNT(*) FROM fases_convocatoria fc WHERE fc.codigo_convocatoria = c.codigo_convocatoria) AS total_fases,
                (SELECT COUNT(*) FROM convocatoria_planteles_participantes cpp WHERE cpp.codigo_convocatoria = c.codigo_convocatoria AND cpp.codigo_estado <> "BAJA") AS total_planteles,
                (SELECT COUNT(*) FROM inscripciones ins WHERE ins.codigo_convocatoria = c.codigo_convocatoria) AS total_inscritos,
                (SELECT COUNT(*) FROM plantillas_reconocimientos pr WHERE pr.codigo_convocatoria = c.codigo_convocatoria AND pr.activo = 1) AS total_plantillas_activas
            FROM convocatorias c
            ORDER BY c.activo DESC, c.anio DESC
        ');

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_crear_convocatoria');
        DB::unprepared('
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

                IF TRIM(COALESCE(p_codigo_convocatoria, "")) = "" OR TRIM(COALESCE(p_nombre, "")) = "" THEN
                    SIGNAL SQLSTATE "45000" SET MESSAGE_TEXT = "El código y nombre de la convocatoria son obligatorios.";
                END IF;

                IF EXISTS (SELECT 1 FROM convocatorias WHERE codigo_convocatoria = p_codigo_convocatoria) THEN
                    SIGNAL SQLSTATE "45000" SET MESSAGE_TEXT = "Ya existe una convocatoria registrada con ese código.";
                END IF;

                IF p_fecha_cierre_inscripcion < p_fecha_inicio_inscripcion THEN
                    SIGNAL SQLSTATE "45000" SET MESSAGE_TEXT = "La fecha de cierre no puede ser anterior al inicio de inscripciones.";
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
                    UPPER(TRIM(p_codigo_convocatoria)),
                    TRIM(p_nombre),
                    p_anio,
                    NULLIF(TRIM(p_periodo), ""),
                    COALESCE(NULLIF(TRIM(p_lema), ""), "Descubre tu talento, impulsa tu futuro"),
                    "Tecnológico Nacional de México / Instituto Tecnológico del Norte de Nayarit",
                    p_objetivo_general,
                    "https://nortenayarit.tecnm.mx/retoiguana",
                    "retoiguana@nortenayarit.tecnm.mx",
                    "@ITNorteNayarit",
                    COALESCE(NULLIF(TRIM(p_sede_campus), ""), "Campus Ruiz, Nayarit"),
                    1,
                    p_fecha_inicio_inscripcion,
                    p_fecha_cierre_inscripcion,
                    p_fecha_evento,
                    p_activar,
                    p_permite_registro
                );

                -- Crear las 3 fases base oficiales en fases_convocatoria
                INSERT IGNORE INTO fases_convocatoria (codigo_convocatoria, codigo_fase, numero_fase, nombre, modalidad, sede, descripcion, regla_clave, fecha_inicio, fecha_fin, activa) VALUES
                (UPPER(TRIM(p_codigo_convocatoria)), "FASE1LOC", 1, "Fase 1: Evaluación Local EMS y Misión Instinto", "Virtual en Planteles EMS", "Sedes Planteles EMS", "Inscripción por Coordinador EMS, Nivel 1 Misión Instinto y examen cronometrado por subsistema con exclusión por plantel.", "Sin auto pre-registro; exclusión de reactivos del mismo plantel.", CONCAT(p_fecha_inicio_inscripcion, " 08:00:00"), CONCAT(p_fecha_cierre_inscripcion, " 23:59:59"), 1),
                (UPPER(TRIM(p_codigo_convocatoria)), "FASE2ITNN", 2, "Fase 2: Gran Final Estatal en Campus ITNN", "Presencial Campus ITNN", COALESCE(NULLIF(TRIM(p_sede_campus), ""), "Campus Ruiz, ITNN"), "Evaluación presencial de mejores puntajes estatales en laboratorios y aulas del Instituto Tecnológico del Norte de Nayarit.", "Evaluación colegiada con doble árbitro.", CONCAT(p_fecha_evento, " 08:00:00"), CONCAT(p_fecha_evento, " 16:00:00"), 0),
                (UPPER(TRIM(p_codigo_convocatoria)), "FASE3PREM", 3, "Fase 3: Premiación y Libro Maestro Oficial", "Ceremonia Oficial", COALESCE(NULLIF(TRIM(p_sede_campus), ""), "Sala Magna ITNN"), "Publicación de ganadores, otorgamiento de becas ITNN y expedición de diplomas/constancias con sello SHA-256 y QR.", "Firmado por Dirección del ITNN.", CONCAT(p_fecha_evento, " 16:30:00"), CONCAT(p_fecha_evento, " 20:00:00"), 0);

                -- Cronograma base
                INSERT IGNORE INTO cronograma_convocatoria (codigo_hito, codigo_convocatoria, orden, fecha_texto, fecha_inicio, fecha_fin, actividad, sede_canal) VALUES
                (CONCAT("H1-", LEFT(UPPER(TRIM(p_codigo_convocatoria)), 12)), UPPER(TRIM(p_codigo_convocatoria)), 1, CONCAT(p_fecha_inicio_inscripcion, " al ", p_fecha_cierre_inscripcion), CONCAT(p_fecha_inicio_inscripcion, " 08:00:00"), CONCAT(p_fecha_cierre_inscripcion, " 23:59:59"), "Confirmación de Planteles EMS y Carga de Participantes por Coordinadores", "Portal Institucional EMS"),
                (CONCAT("H2-", LEFT(UPPER(TRIM(p_codigo_convocatoria)), 12)), UPPER(TRIM(p_codigo_convocatoria)), 2, CAST(p_fecha_evento AS CHAR), CONCAT(p_fecha_evento, " 08:00:00"), CONCAT(p_fecha_evento, " 20:00:00"), "Jornada Final y Ceremonia de Premiación", COALESCE(NULLIF(TRIM(p_sede_campus), ""), "ITNN Campus Ruiz"));

                -- Clonar plantillas vigentes de la convocatoria origen (o CONV2027) para no dejar la nueva convocatoria sin plantillas
                SET v_origen = NULLIF(TRIM(p_convocatoria_plantilla_origen), "");
                IF v_origen IS NULL THEN
                    SELECT codigo_convocatoria INTO v_origen FROM convocatorias WHERE codigo_convocatoria <> UPPER(TRIM(p_codigo_convocatoria)) ORDER BY anio DESC LIMIT 1;
                END IF;
                SET v_sufijo = LEFT(REGEXP_REPLACE(UPPER(TRIM(p_codigo_convocatoria)), "[^A-Z0-9]", ""), 8);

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
                        LEFT(CONCAT("PLT-", v_sufijo, "-", LEFT(codigo_tipo_documento, 12)), 40),
                        CONCAT(nombre_plantilla, " (", p_anio, ")"),
                        codigo_tipo_documento,
                        UPPER(TRIM(p_codigo_convocatoria)),
                        1,
                        LEFT(CONCAT("PLT-", v_sufijo, "-", LEFT(codigo_tipo_documento, 12)), 40),
                        ruta_encabezado, ruta_fondo, ruta_pie_pagina,
                        color_texto_principal, color_texto_acento, fuente_familia, orientacion,
                        texto_introductorio, texto_motivo, texto_legal_acreditacion,
                        nombre_firmante_1, cargo_firmante_1, ruta_sello_o_firma_1,
                        nombre_firmante_2, cargo_firmante_2, ruta_sello_o_firma_2,
                        algoritmo_firma, incluye_codigo_qr, url_validacion_base, 1, NOW(), NOW()
                    FROM plantillas_reconocimientos
                    WHERE codigo_convocatoria = v_origen AND activo = 1;
                END IF;

                SELECT * FROM vw_convocatorias_catalogo WHERE codigo_convocatoria = UPPER(TRIM(p_codigo_convocatoria));
            END
        ');

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_activar_convocatoria');
        DB::unprepared('
            CREATE PROCEDURE sp_activar_convocatoria(IN p_codigo_convocatoria VARCHAR(20))
            BEGIN
                IF NOT EXISTS (SELECT 1 FROM convocatorias WHERE codigo_convocatoria = p_codigo_convocatoria) THEN
                    SIGNAL SQLSTATE "45000" SET MESSAGE_TEXT = "La convocatoria indicada no existe.";
                END IF;

                UPDATE convocatorias SET activo = 0;
                UPDATE convocatorias SET activo = 1 WHERE codigo_convocatoria = p_codigo_convocatoria;

                SELECT * FROM vw_convocatorias_catalogo WHERE codigo_convocatoria = p_codigo_convocatoria;
            END
        ');

        // =====================================================================
        // 3. IDENTIDAD ITNN MULTI-ENTIDAD + HISTORIAL DE DIRECTORES ITNN
        // =====================================================================
        $existeColCurpDir = DB::selectOne(
            'SELECT COUNT(1) AS c FROM information_schema.columns WHERE table_schema = ? AND table_name = ? AND column_name = ?',
            [$dbName, 'perfil_institucional_itnn', 'curp_director']
        );
        if ((int) ($existeColCurpDir->c ?? 0) === 0) {
            DB::unprepared('ALTER TABLE `perfil_institucional_itnn` ADD COLUMN `curp_director` CHAR(18) NULL AFTER `director_nombre`');
        }

        DB::unprepared('
            CREATE TABLE IF NOT EXISTS `historial_directores_itnn` (
                `clave_plantel` CHAR(10) NOT NULL,
                `curp_director` CHAR(18) NOT NULL,
                `fecha_inicio` DATE NOT NULL,
                `fecha_fin` DATE NULL,
                `nombre_director` VARCHAR(150) NOT NULL,
                `cargo_director` VARCHAR(150) NOT NULL,
                `correo_institucional` VARCHAR(120) NOT NULL,
                `oficio_designacion` VARCHAR(100) NULL,
                `ruta_firma_director` VARCHAR(255) NULL,
                `cve_estatus_cargo` VARCHAR(20) NOT NULL DEFAULT "ACTIVO",
                `vigente` CHAR(1) NULL DEFAULT "S",
                `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`clave_plantel`, `curp_director`, `fecha_inicio`),
                CONSTRAINT `fk_hdi_perfil` FOREIGN KEY (`clave_plantel`) REFERENCES `perfil_institucional_itnn` (`clave_plantel`) ON DELETE CASCADE,
                CONSTRAINT `fk_hdi_persona` FOREIGN KEY (`curp_director`) REFERENCES `personas` (`curp`) ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ');

        // Poblar fila inicial histórica del director vigente ITNN si existe registro en personas
        DB::statement('
            UPDATE perfil_institucional_itnn
            SET curp_director = COALESCE(curp_director, "DITN010101HNNDIR01")
            WHERE clave_plantel = "18DIT0005W"
              AND EXISTS (SELECT 1 FROM personas WHERE curp = "DITN010101HNNDIR01")
        ');

        DB::statement('
            INSERT IGNORE INTO historial_directores_itnn (
                clave_plantel, curp_director, fecha_inicio, fecha_fin, nombre_director, cargo_director,
                correo_institucional, cve_estatus_cargo, vigente, ruta_firma_director
            )
            SELECT
                p.clave_plantel,
                COALESCE(p.curp_director, "DITN010101HNNDIR01"),
                COALESCE(p.director_fecha_inicio, CURDATE()),
                p.director_fecha_fin,
                p.director_nombre,
                p.director_cargo,
                p.director_correo,
                p.cve_estatus_cargo,
                "S",
                p.firma_director
            FROM perfil_institucional_itnn p
            WHERE p.clave_plantel = "18DIT0005W"
              AND EXISTS (SELECT 1 FROM personas WHERE curp = COALESCE(p.curp_director, "DITN010101HNNDIR01"))
        ');

        // Recrear vistas de perfil institucional sin columnas congeladas
        DB::unprepared('
            CREATE OR REPLACE VIEW vw_perfil_institucional_completo AS
            SELECT
                p.clave_plantel, p.nombre_oficial, p.nombre_corto, p.subsistema, p.tipo_institucion,
                p.lema, p.eslogan_campana, p.rfc_institucional, p.clave_institucional, p.descripcion,
                pr.ruta_logo_principal, pr.ruta_isotipo, pr.ruta_logo_secundario, pr.ruta_banner_portada, pr.ruta_favicon,
                p.sitio_web, p.correo_institucional,
                (SELECT pt.numero FROM perfil_telefonos_contacto pt WHERE pt.clave_plantel = p.clave_plantel AND pt.codigo_tipo_telefono = "TEL_PRINCIPAL" ORDER BY pt.es_principal DESC LIMIT 1) AS telefono_principal,
                (SELECT pt.extension FROM perfil_telefonos_contacto pt WHERE pt.clave_plantel = p.clave_plantel AND pt.codigo_tipo_telefono = "TEL_PRINCIPAL" ORDER BY pt.es_principal DESC LIMIT 1) AS extension_telefonica,
                (SELECT pt.numero FROM perfil_telefonos_contacto pt WHERE pt.clave_plantel = p.clave_plantel AND pt.codigo_tipo_telefono = "TEL_SECUNDARIO" LIMIT 1) AS telefono_secundario,
                (SELECT pt.numero FROM perfil_telefonos_contacto pt WHERE pt.clave_plantel = p.clave_plantel AND pt.codigo_tipo_telefono = "TEL_SOPORTE" LIMIT 1) AS telefono_soporte,
                p.correo_soporte, p.calle, p.numero_exterior, p.numero_interior, p.referencia_direccion,
                p.latitud, p.longitud, p.codigo_postal, p.id_asentamiento,
                COALESCE(geo.asentamiento, "El Venado") AS colonia_comunidad,
                COALESCE(geo.asentamiento, "El Venado") AS nombre_asentamiento,
                COALESCE(geo.tipo_asentamiento, "Colonia") AS tipo_asentamiento,
                COALESCE(geo.municipio, "Ruiz") AS municipio,
                COALESCE(geo.municipio, "Ruiz") AS nombre_municipio,
                COALESCE(geo.estado, "Nayarit") AS estado,
                COALESCE(geo.estado, "Nayarit") AS nombre_estado,
                COALESCE(geo.ciudad, geo.municipio, "Ruiz") AS ciudad,
                COALESCE(geo.zona, "Rural") AS zona,
                geo.clave_municipio, geo.clave_estado,
                p.curp_director, p.director_nombre, p.director_cargo, p.director_correo,
                (SELECT pt.numero FROM perfil_telefonos_contacto pt WHERE pt.clave_plantel = p.clave_plantel AND pt.codigo_tipo_telefono = "TEL_DIRECCION" LIMIT 1) AS director_telefono,
                (SELECT pt.extension FROM perfil_telefonos_contacto pt WHERE pt.clave_plantel = p.clave_plantel AND pt.codigo_tipo_telefono = "TEL_DIRECCION" LIMIT 1) AS director_extension,
                p.director_fecha_inicio, p.director_fecha_fin, p.director_ruta_fotografia, p.firma_director, p.fondo_hero_url,
                p.cve_estatus_cargo,
                (SELECT rs.url_perfil FROM perfil_redes_sociales rs WHERE rs.clave_plantel = p.clave_plantel AND rs.codigo_red_social = "FACEBOOK" LIMIT 1) AS red_facebook,
                (SELECT rs.url_perfil FROM perfil_redes_sociales rs WHERE rs.clave_plantel = p.clave_plantel AND rs.codigo_red_social = "X_TWITTER" LIMIT 1) AS red_twitter_x,
                (SELECT rs.url_perfil FROM perfil_redes_sociales rs WHERE rs.clave_plantel = p.clave_plantel AND rs.codigo_red_social = "INSTAGRAM" LIMIT 1) AS red_instagram,
                (SELECT rs.url_perfil FROM perfil_redes_sociales rs WHERE rs.clave_plantel = p.clave_plantel AND rs.codigo_red_social = "YOUTUBE" LIMIT 1) AS red_youtube,
                (SELECT rs.url_perfil FROM perfil_redes_sociales rs WHERE rs.clave_plantel = p.clave_plantel AND rs.codigo_red_social = "TIKTOK" LIMIT 1) AS red_tiktok,
                (SELECT rs.url_perfil FROM perfil_redes_sociales rs WHERE rs.clave_plantel = p.clave_plantel AND rs.codigo_red_social NOT IN ("FACEBOOK","X_TWITTER","INSTAGRAM","YOUTUBE","TIKTOK") LIMIT 1) AS red_otros,
                p.cve_estatus_perfil, p.curp_creador, p.curp_actualizador, p.curp_aprobador, p.fecha_aprobacion,
                p.created_at, p.updated_at,
                cep.nombre_estatus AS estatus_perfil_descripcion,
                ecd.nombre_estatus AS estatus_cargo_descripcion
            FROM perfil_institucional_itnn p
            JOIN cat_estatus_perfil cep ON p.cve_estatus_perfil = cep.cve_estatus_perfil
            JOIN cat_estatus_cargo_director ecd ON p.cve_estatus_cargo = ecd.cve_estatus_cargo
            LEFT JOIN vw_perfil_institucional_recursos pr ON pr.clave_plantel = p.clave_plantel
            LEFT JOIN vista_consulta_codigo_postal geo ON geo.id_asentamiento = p.id_asentamiento AND geo.codigo_postal = p.codigo_postal
        ');

        DB::unprepared('
            CREATE OR REPLACE VIEW vw_perfil_institucional_publico AS
            SELECT
                clave_plantel, nombre_oficial, nombre_corto, subsistema, tipo_institucion,
                lema, eslogan_campana, descripcion, sitio_web, correo_institucional, correo_soporte,
                telefono_principal, extension_telefonica, telefono_secundario, telefono_soporte,
                calle, numero_exterior, numero_interior, colonia_comunidad, municipio, estado, codigo_postal,
                referencia_direccion, latitud, longitud,
                ruta_logo_principal, ruta_isotipo, ruta_logo_secundario, ruta_banner_portada, ruta_favicon,
                curp_director, director_nombre, director_cargo, director_correo, director_ruta_fotografia, firma_director, fondo_hero_url,
                red_facebook, red_twitter_x, red_instagram, red_youtube, red_tiktok, red_otros, cve_estatus_perfil
            FROM vw_perfil_institucional_completo
        ');

        // SPs granulares de contactos telefónicos, redes sociales e historial de directores ITNN
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_registrar_director_itnn_historico');
        DB::unprepared('
            CREATE PROCEDURE sp_registrar_director_itnn_historico(
                IN p_clave_plantel CHAR(10),
                IN p_curp_director CHAR(18),
                IN p_nombre VARCHAR(100),
                IN p_primer_apellido VARCHAR(100),
                IN p_segundo_apellido VARCHAR(100),
                IN p_cargo VARCHAR(150),
                IN p_correo VARCHAR(120),
                IN p_fecha_inicio DATE,
                IN p_oficio VARCHAR(100)
            )
            BEGIN
                DECLARE v_nombre_completo VARCHAR(150);
                DECLARE v_fecha DATE;
                DECLARE v_firma VARCHAR(255);

                SET v_fecha = COALESCE(p_fecha_inicio, CURDATE());
                SET v_nombre_completo = TRIM(CONCAT_WS(" ", TRIM(p_nombre), TRIM(p_primer_apellido), NULLIF(TRIM(p_segundo_apellido), "")));

                IF NOT EXISTS (SELECT 1 FROM personas WHERE curp = p_curp_director) THEN
                    INSERT INTO personas (curp, nombre, primer_apellido, segundo_apellido, correo_electronico, fecha_registro)
                    VALUES (p_curp_director, TRIM(p_nombre), TRIM(p_primer_apellido), NULLIF(TRIM(p_segundo_apellido), ""), p_correo, NOW());
                END IF;

                INSERT IGNORE INTO directores (curp, correo_institucional) VALUES (p_curp_director, p_correo);

                SELECT firma_director INTO v_firma FROM perfil_institucional_itnn WHERE clave_plantel = p_clave_plantel LIMIT 1;

                -- Cerrar periodo previo si cambió de titular
                UPDATE historial_directores_itnn
                SET vigente = NULL,
                    fecha_fin = COALESCE(fecha_fin, v_fecha),
                    cve_estatus_cargo = "INACTIVO"
                WHERE clave_plantel = p_clave_plantel
                  AND vigente = "S"
                  AND curp_director <> p_curp_director;

                INSERT INTO historial_directores_itnn (
                    clave_plantel, curp_director, fecha_inicio, fecha_fin,
                    nombre_director, cargo_director, correo_institucional,
                    oficio_designacion, ruta_firma_director, cve_estatus_cargo, vigente, created_at
                ) VALUES (
                    p_clave_plantel, p_curp_director, v_fecha, NULL,
                    v_nombre_completo, p_cargo, p_correo,
                    NULLIF(TRIM(p_oficio), ""), v_firma, "ACTIVO", "S", NOW()
                )
                ON DUPLICATE KEY UPDATE
                    nombre_director = VALUES(nombre_director),
                    cargo_director = VALUES(cargo_director),
                    correo_institucional = VALUES(correo_institucional),
                    oficio_designacion = COALESCE(VALUES(oficio_designacion), oficio_designacion),
                    ruta_firma_director = COALESCE(VALUES(ruta_firma_director), ruta_firma_director),
                    cve_estatus_cargo = "ACTIVO",
                    vigente = "S";

                UPDATE perfil_institucional_itnn
                SET curp_director = p_curp_director,
                    director_nombre = v_nombre_completo,
                    director_cargo = p_cargo,
                    director_correo = p_correo,
                    director_fecha_inicio = v_fecha,
                    director_fecha_fin = NULL,
                    updated_at = NOW()
                WHERE clave_plantel = p_clave_plantel;
            END
        ');

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_agregar_telefono_institucional');
        DB::unprepared('
            CREATE PROCEDURE sp_agregar_telefono_institucional(
                IN p_clave_plantel CHAR(10),
                IN p_codigo_tipo VARCHAR(30),
                IN p_numero VARCHAR(20),
                IN p_extension VARCHAR(10),
                IN p_es_principal TINYINT(1)
            )
            BEGIN
                IF p_es_principal = 1 THEN
                    UPDATE perfil_telefonos_contacto SET es_principal = 0 WHERE clave_plantel = p_clave_plantel;
                END IF;

                INSERT INTO perfil_telefonos_contacto (clave_plantel, codigo_tipo_telefono, numero, extension, es_principal, fecha_registro)
                VALUES (p_clave_plantel, p_codigo_tipo, TRIM(p_numero), NULLIF(TRIM(p_extension), ""), p_es_principal, NOW())
                ON DUPLICATE KEY UPDATE
                    extension = VALUES(extension),
                    es_principal = VALUES(es_principal);
            END
        ');

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_eliminar_telefono_institucional');
        DB::unprepared('
            CREATE PROCEDURE sp_eliminar_telefono_institucional(
                IN p_clave_plantel CHAR(10),
                IN p_codigo_tipo VARCHAR(30),
                IN p_numero VARCHAR(20)
            )
            BEGIN
                DELETE FROM perfil_telefonos_contacto
                WHERE clave_plantel = p_clave_plantel
                  AND codigo_tipo_telefono = p_codigo_tipo
                  AND numero = p_numero;
            END
        ');

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_guardar_red_social_institucional');
        DB::unprepared('
            CREATE PROCEDURE sp_guardar_red_social_institucional(
                IN p_clave_plantel CHAR(10),
                IN p_codigo_red VARCHAR(30),
                IN p_url_perfil VARCHAR(255),
                IN p_handle VARCHAR(100)
            )
            BEGIN
                INSERT INTO perfil_redes_sociales (clave_plantel, codigo_red_social, url_perfil, usuario_handle, es_oficial, fecha_registro)
                VALUES (p_clave_plantel, UPPER(TRIM(p_codigo_red)), TRIM(p_url_perfil), NULLIF(TRIM(p_handle), ""), 1, NOW())
                ON DUPLICATE KEY UPDATE
                    url_perfil = VALUES(url_perfil),
                    usuario_handle = COALESCE(VALUES(usuario_handle), usuario_handle),
                    es_oficial = 1;
            END
        ');

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_eliminar_red_social_institucional');
        DB::unprepared('
            CREATE PROCEDURE sp_eliminar_red_social_institucional(
                IN p_clave_plantel CHAR(10),
                IN p_codigo_red VARCHAR(30)
            )
            BEGIN
                DELETE FROM perfil_redes_sociales
                WHERE clave_plantel = p_clave_plantel
                  AND codigo_red_social = UPPER(TRIM(p_codigo_red));
            END
        ');

        // =====================================================================
        // 4. MÓDULO PLANTILLAS + INSCRIPCIÓN DE ALUMNOS POR PLANTEL EMS (NO AUTO PRE-REGISTRO)
        // =====================================================================
        DB::statement('
            INSERT IGNORE INTO cat_modulos (codigo_modulo, nombre, activo)
            VALUES ("plantillas-documentos", "Plantillas de Documentos Oficiales", 1)
        ');

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_inscribir_alumno_institucional');
        DB::unprepared('
            CREATE PROCEDURE sp_inscribir_alumno_institucional(
                IN p_curp CHAR(18),
                IN p_nombre VARCHAR(100),
                IN p_primer_apellido VARCHAR(100),
                IN p_segundo_apellido VARCHAR(100),
                IN p_correo VARCHAR(150),
                IN p_telefono VARCHAR(20),
                IN p_numero_control VARCHAR(50),
                IN p_semestre TINYINT,
                IN p_clave_plantel VARCHAR(30),
                IN p_codigo_convocatoria VARCHAR(20),
                IN p_codigo_eje VARCHAR(20),
                IN p_folio_inscripcion VARCHAR(25),
                IN p_folio_participante VARCHAR(50),
                IN p_contrasena_hash VARCHAR(255),
                IN p_token_activacion VARCHAR(100)
            )
            BEGIN
                DECLARE v_conv VARCHAR(20);
                DECLARE v_permite TINYINT(1) DEFAULT 1;

                SET v_conv = NULLIF(TRIM(p_codigo_convocatoria), "");
                IF v_conv IS NULL THEN
                    SELECT codigo_convocatoria INTO v_conv FROM convocatorias WHERE activo = 1 ORDER BY anio DESC LIMIT 1;
                END IF;
                IF v_conv IS NULL THEN
                    SET v_conv = "CONV2027";
                END IF;

                SELECT COALESCE(permite_registro, 1) INTO v_permite
                FROM convocatorias
                WHERE codigo_convocatoria = v_conv
                LIMIT 1;

                IF v_permite = 0 THEN
                    SIGNAL SQLSTATE "45000" SET MESSAGE_TEXT = "La convocatoria seleccionada tiene cerrada la ventana de inscripción de participantes.";
                END IF;

                IF NOT EXISTS (SELECT 1 FROM planteles_medio_superior WHERE clave_plantel = p_clave_plantel) THEN
                    SIGNAL SQLSTATE "45000" SET MESSAGE_TEXT = "El plantel EMS especificado no existe en el padrón oficial.";
                END IF;

                IF EXISTS (SELECT 1 FROM alumnos WHERE curp = p_curp) THEN
                    SIGNAL SQLSTATE "45000" SET MESSAGE_TEXT = "Ya existe un participante registrado con esa CURP.";
                END IF;

                INSERT INTO personas (curp, nombre, primer_apellido, segundo_apellido, telefono, correo_electronico, fecha_registro)
                VALUES (p_curp, UPPER(TRIM(p_nombre)), UPPER(TRIM(p_primer_apellido)), NULLIF(UPPER(TRIM(p_segundo_apellido)), ""), NULLIF(TRIM(p_telefono), ""), LOWER(TRIM(p_correo)), NOW())
                ON DUPLICATE KEY UPDATE
                    telefono = COALESCE(NULLIF(TRIM(p_telefono), ""), telefono),
                    correo_electronico = COALESCE(NULLIF(LOWER(TRIM(p_correo)), ""), correo_electronico);

                INSERT INTO alumnos (curp, numero_control_ems, semestre)
                VALUES (p_curp, TRIM(p_numero_control), p_semestre);

                -- Preservar histórico de afiliación escolar
                UPDATE historial_alumnos_plantel
                SET vigente_hap = NULL, fecha_fin = CURDATE(), codigo_estado = "TRANS"
                WHERE curp = p_curp AND vigente_hap = "S";

                INSERT INTO historial_alumnos_plantel (curp, clave_plantel, fecha_inicio, fecha_fin, codigo_estado, vigente_hap)
                VALUES (p_curp, p_clave_plantel, CURDATE(), NULL, "ACT", "S");

                -- Cuenta de acceso con contraseña hasheada + token activación único
                IF NOT EXISTS (SELECT 1 FROM cuentas_acceso WHERE curp = p_curp) THEN
                    IF EXISTS (SELECT 1 FROM cuentas_acceso WHERE correo_acceso = LOWER(TRIM(p_correo))) THEN
                        SIGNAL SQLSTATE "45000" SET MESSAGE_TEXT = "El correo electrónico ya pertenece a otra cuenta registrada.";
                    END IF;

                    INSERT INTO cuentas_acceso (
                        curp, correo_acceso, contrasena_hash, codigo_rol, activo, fecha_creacion,
                        token_activacion, fecha_expiracion_token, cuenta_confirmada, metodo_autenticacion
                    ) VALUES (
                        p_curp, LOWER(TRIM(p_correo)), p_contrasena_hash, "ALUM", 1, NOW(),
                        p_token_activacion, DATE_ADD(NOW(), INTERVAL 7 DAY), 0, "LOCAL"
                    );
                END IF;

                INSERT INTO inscripciones (
                    folio_inscripcion, folio_participante_evento, curp_alumno, clave_plantel, codigo_convocatoria, fecha_inscripcion, codigo_estado
                ) VALUES (
                    p_folio_inscripcion, p_folio_participante, p_curp, p_clave_plantel, v_conv, NOW(), "REG"
                );

                IF TRIM(COALESCE(p_codigo_eje, "")) <> "" THEN
                    INSERT IGNORE INTO inscripciones_ejes (folio_inscripcion, codigo_eje) VALUES (p_folio_inscripcion, TRIM(p_codigo_eje));
                END IF;

                SELECT p_folio_inscripcion AS folio_inscripcion, p_folio_participante AS folio_participante_evento, v_conv AS codigo_convocatoria;
            END
        ');
    }

    public function down(): void
    {
        // Reversible de forma segura sin eliminar historial
    }
};

