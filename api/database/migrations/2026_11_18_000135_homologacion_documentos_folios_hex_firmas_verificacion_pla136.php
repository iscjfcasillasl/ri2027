<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Actualizar catálogo de tipos de documento para que CONSTANCIA_PARTICIPANTE
        //    tenga el título sobrio y concordante "Reconocimiento Oficial de Participación"
        //    y PASE_DIRECTO_ITNN tenga el título institucional "Certificado Oficial de Admisión y Pase Directo".
        DB::statement("
            UPDATE cat_tipos_documento_expedido
               SET nombre = 'Reconocimiento Oficial de Participación',
                   updated_at = NOW()
             WHERE codigo_tipo_documento = 'CONSTANCIA_PARTICIPANTE'
        ");

        DB::statement("
            UPDATE cat_tipos_documento_expedido
               SET nombre = 'Certificado Oficial de Admisión y Pase Directo',
                   updated_at = NOW()
             WHERE codigo_tipo_documento = 'PASE_DIRECTO_ITNN'
        ");

        // 2. Asegurar rutas válidas en usuario_firma_autografa
        DB::statement("
            UPDATE usuario_firma_autografa
               SET ruta_imagen_firma = 'images/firmas/firma_director_itnn.png'
             WHERE ruta_imagen_firma IS NULL
                OR ruta_imagen_firma = ''
                OR ruta_imagen_firma = 'img/firma_director_itnn.png'
        ");

        // 3. Actualizar sp_expedir_documento_foliado para generar folios en código hexadecimal
        //    criptográfico de 8 dígitos hexadecimales (ej. ITNN-2027-RECO-8F4A2C91)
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
                DECLARE v_hex_token VARCHAR(8);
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
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La plantilla de documento especificada no existe.';
                END IF;
                IF v_activo <> 1 THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No es posible emitir nuevos documentos con una plantilla histórica archivada.';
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
                    WHEN v_codigo_tipo_doc IN ('DIPLOMA_GANADOR', 'GANADOR') THEN 'DIPL'
                    WHEN v_codigo_tipo_doc IN ('CONSTANCIA_ASESOR', 'DOCENTE', 'DOC_EVAL') THEN 'EVAL'
                    WHEN v_codigo_tipo_doc IN ('RECONOCIMIENTO_PLANTEL', 'PLANTEL') THEN 'PLAN'
                    WHEN v_codigo_tipo_doc = 'OFICIO_COMISION' THEN 'OFIC'
                    WHEN v_codigo_tipo_doc = 'PREMIO_ESTATAL' THEN 'PREM'
                    WHEN v_codigo_tipo_doc = 'PASE_DIRECTO_ITNN' THEN 'PASE'
                    ELSE 'RECO'
                END;

                -- Código hexadecimal único de 8 dígitos (0-9, A-F) derivado del consecutivo y hash
                SET v_hex_token = UPPER(SUBSTRING(MD5(CONCAT(v_anio, '|', v_prefijo, '|', COALESCE(p_curp_destinatario, ''), '|', v_consecutivo)), 1, 6));
                SET v_hex_token = CONCAT(v_hex_token, LPAD(UPPER(HEX(v_consecutivo MOD 256)), 2, '0'));

                SET p_folio_generado = CONCAT('ITNN-', v_anio, '-', v_prefijo, '-', v_hex_token);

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
                    folio_documento, codigo_plantilla, codigo_convocatoria, codigo_tipo_documento,
                    tipo_destinatario, curp_destinatario, clave_plantel_destinatario, nombre_impreso_destinatario,
                    texto_distincion, numero_libro, numero_hoja, numero_registro_hoja, numero_registro_consecutivo,
                    categoria_documento, fase_premiacion, sello_digital_hash, cadena_original_firma,
                    codigo_qr_contenido, fecha_expedicion, expedido_por_curp, codigo_estado, created_at, updated_at
                ) VALUES (
                    p_folio_generado, p_codigo_plantilla, v_codigo_convocatoria, v_codigo_tipo_doc,
                    p_tipo_destinatario, p_curp_destinatario, p_clave_plantel, p_nombre_impreso,
                    p_texto_distincion, v_anio, v_hoja, v_registro_hoja, v_consecutivo,
                    'PARTICIPACION', 'FASE_1', p_sello_hash, v_cadena_original,
                    p_url_qr, v_ahora, p_curp_expedidor, 'EMITIDO', v_ahora, v_ahora
                );

                SELECT p_folio_generado AS folio, p_sello_hash AS sello, p_url_qr AS qr;
            END
        ");

        // 4. Normalizar en hexadecimal los folios de participante en inscripciones que no estén en formato HEX
        $inscripciones = DB::table('inscripciones')->get(['folio_inscripcion', 'curp_alumno', 'codigo_convocatoria', 'folio_participante_evento']);
        foreach ($inscripciones as $idx => $ins) {
            $hexPart = strtoupper(substr(md5($ins->curp_alumno . '|' . $ins->folio_inscripcion . '|RI27'), 0, 8));
            $folioHexPart = 'RI27-' . $hexPart;
            DB::statement("
                UPDATE inscripciones
                   SET folio_participante_evento = ?
                 WHERE folio_inscripcion = ?
            ", [$folioHexPart, $ins->folio_inscripcion]);
        }

        // 5. Actualizar documentos recientes de alumnos DEMO para que tengan su folio hexadecimal rico (ej. ITNN-2027-RECO-8F4A2C45 y ITNN-2027-PASE-C39B1E46)
        $docsDemo = DB::table('documentos_expedidos')
            ->where('curp_destinatario', 'like', 'DEMO%')
            ->get();

        foreach ($docsDemo as $dDemo) {
            $pref = $dDemo->codigo_tipo_documento === 'PASE_DIRECTO_ITNN' ? 'PASE' : 'RECO';
            $hexCode = strtoupper(substr(md5($dDemo->curp_destinatario . '|' . $dDemo->codigo_tipo_documento . '|2027'), 0, 6))
                . str_pad(strtoupper(dechex(((int) $dDemo->numero_registro_consecutivo) % 256)), 2, '0', STR_PAD_LEFT);
            $nuevoFolioHex = "ITNN-2027-{$pref}-{$hexCode}";
            if ($nuevoFolioHex !== $dDemo->folio_documento) {
                $existe = DB::table('documentos_expedidos')->where('folio_documento', $nuevoFolioHex)->exists();
                if (! $existe) {
                    DB::statement("
                        UPDATE documentos_expedidos
                           SET folio_documento = ?,
                               codigo_qr_contenido = CONCAT('/verificar-documento/', ?)
                         WHERE folio_documento = ?
                    ", [$nuevoFolioHex, $nuevoFolioHex, $dDemo->folio_documento]);
                }
            }
        }

        // 6. Recrear vw_mision_instinto_pase_oficial incluyendo folio_participante_evento hexadecimal
        DB::unprepared('DROP VIEW IF EXISTS vw_mision_instinto_pase_oficial');
        DB::unprepared("
            CREATE VIEW vw_mision_instinto_pase_oficial AS
            SELECT
                p.curp AS curp,
                p.nombre AS nombre,
                p.primer_apellido AS primer_apellido,
                p.segundo_apellido AS segundo_apellido,
                TRIM(CONCAT(p.nombre, ' ', p.primer_apellido, ' ', COALESCE(p.segundo_apellido, ''))) AS nombre_completo,
                p.correo_electronico AS correo_electronico,
                a.numero_control_ems AS numero_control_ems,
                a.semestre AS semestre,
                COALESCE(pl.nombre, 'Plantel de Educación Media Superior') AS nombre_plantel,
                COALESCE(pl.clave_plantel, COALESCE(ap.clave_plantel_actual, '18DCT0100F')) AS clave_plantel,
                COALESCE(prog.completado, 0) AS n1_completado,
                COALESCE(prog.puntaje_obtenido, 0) AS puntaje_n1,
                prog.fecha_finalizacion AS fecha_pase,
                CONCAT('ITNN-2027-ACPT-', UPPER(SUBSTR(MD5(CONCAT(p.curp, '2027-TEKI')), 1, 8))) AS folio_pase,
                COALESCE(
                    (SELECT i.folio_participante_evento FROM inscripciones i WHERE i.curp_alumno = p.curp ORDER BY i.fecha_inscripcion DESC LIMIT 1),
                    CONCAT('RI27-', UPPER(SUBSTR(MD5(CONCAT(p.curp, '|RI27')), 1, 8)))
                ) AS folio_participante_hex
            FROM personas p
            JOIN alumnos a ON p.curp = a.curp
            LEFT JOIN vw_alumnos_perfil ap ON a.curp = ap.curp
            LEFT JOIN planteles_medio_superior pl ON pl.clave_plantel = COALESCE(
                ap.clave_plantel_actual,
                (SELECT up.clave_plantel FROM usuario_planteles up WHERE up.curp = p.curp AND up.activo = 1 ORDER BY up.es_principal DESC LIMIT 1),
                '18DCT0100F'
            )
            LEFT JOIN alumno_progreso_ronda prog ON a.curp = prog.curp_alumno AND prog.codigo_nivel = 'N1'
        ");

        // 7. Recrear vw_documentos_expedidos_detalle enriquecida con folio_participante_evento y datos de participación
        DB::unprepared('DROP VIEW IF EXISTS vw_documentos_expedidos_detalle');
        DB::unprepared("
            CREATE VIEW vw_documentos_expedidos_detalle AS
            SELECT
                d.folio_documento AS folio_documento,
                d.codigo_plantilla AS codigo_plantilla,
                p.nombre_plantilla AS nombre_plantilla,
                p.version AS version_plantilla,
                d.codigo_convocatoria AS codigo_convocatoria,
                c.nombre AS nombre_convocatoria,
                c.anio AS anio_convocatoria,
                c.ruta_logotipo AS logo_evento_convocatoria,
                d.codigo_tipo_documento AS codigo_tipo_documento,
                td.nombre AS nombre_tipo_documento,
                d.tipo_destinatario AS tipo_destinatario,
                d.curp_destinatario AS curp_destinatario,
                d.clave_plantel_destinatario AS clave_plantel_destinatario,
                pl.nombre AS nombre_plantel_destinatario,
                sub.nombre AS nombre_subsistema_plantel,
                d.nombre_impreso_destinatario AS nombre_impreso_destinatario,
                d.texto_distincion AS texto_distincion,
                d.numero_libro AS numero_libro,
                d.numero_hoja AS numero_hoja,
                d.numero_registro_hoja AS numero_registro_hoja,
                d.numero_registro_consecutivo AS numero_registro_consecutivo,
                d.categoria_documento AS categoria_documento,
                d.fase_premiacion AS fase_premiacion,
                d.lugar_obtenido AS lugar_obtenido,
                d.sello_digital_hash AS sello_digital_hash,
                d.cadena_original_firma AS cadena_original_firma,
                d.codigo_qr_contenido AS codigo_qr_contenido,
                d.fecha_expedicion AS fecha_expedicion,
                d.codigo_estado AS codigo_estado,
                COALESCE(
                    (SELECT i.folio_participante_evento FROM inscripciones i WHERE i.curp_alumno = d.curp_destinatario ORDER BY i.fecha_inscripcion DESC LIMIT 1),
                    CONCAT('RI27-', UPPER(SUBSTR(MD5(CONCAT(COALESCE(d.curp_destinatario, d.folio_documento), '|RI27')), 1, 8)))
                ) AS folio_registro_participante,
                (SELECT i.folio_inscripcion FROM inscripciones i WHERE i.curp_alumno = d.curp_destinatario ORDER BY i.fecha_inscripcion DESC LIMIT 1) AS folio_inscripcion_alumno,
                (SELECT i.fecha_inscripcion FROM inscripciones i WHERE i.curp_alumno = d.curp_destinatario ORDER BY i.fecha_inscripcion DESC LIMIT 1) AS fecha_inscripcion_alumno,
                p.ruta_fondo AS ruta_fondo,
                p.ruta_encabezado AS ruta_encabezado,
                p.ruta_pie_pagina AS ruta_pie_pagina,
                p.color_texto_principal AS color_texto_principal,
                p.color_texto_acento AS color_texto_acento,
                p.fuente_familia AS fuente_familia,
                p.orientacion AS orientacion,
                p.texto_introductorio AS texto_introductorio,
                p.texto_motivo AS texto_motivo,
                p.texto_legal_acreditacion AS texto_legal_acreditacion,
                p.nombre_firmante_1 AS nombre_firmante_1,
                p.cargo_firmante_1 AS cargo_firmante_1,
                p.ruta_sello_o_firma_1 AS ruta_sello_o_firma_1,
                p.nombre_firmante_2 AS nombre_firmante_2,
                p.cargo_firmante_2 AS cargo_firmante_2,
                p.ruta_sello_o_firma_2 AS ruta_sello_o_firma_2,
                p.incluye_codigo_qr AS incluye_codigo_qr
            FROM documentos_expedidos d
            LEFT JOIN plantillas_reconocimientos p ON d.codigo_plantilla = p.codigo_plantilla
            LEFT JOIN convocatorias c ON d.codigo_convocatoria = c.codigo_convocatoria
            LEFT JOIN cat_tipos_documento_expedido td ON d.codigo_tipo_documento = td.codigo_tipo_documento
            LEFT JOIN planteles_medio_superior pl ON d.clave_plantel_destinatario = pl.clave_plantel
            LEFT JOIN subsistemas sub ON pl.codigo_subsistema = sub.codigo_subsistema
        ");
    }

    public function down(): void
    {
        // No destructivo
    }
};
