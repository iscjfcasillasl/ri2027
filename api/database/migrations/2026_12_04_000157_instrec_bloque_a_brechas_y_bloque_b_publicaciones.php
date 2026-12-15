<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * PLA-157 · Brechas Aditivas Bloque A (A-01..A-04) + Esquema Completo Bloque B
 * (Editor de Publicaciones, Plantillas Combo y Mensajería Privada / Outbox CID).
 *
 * Conciliado 100% contra `docs/auditoria/FASE0_INSTREC_BLOQUES_A_B.md`.
 * MariaDB 10.4.32 (`utf8mb4_unicode_ci`), cero AUTO_INCREMENT, cero ENUM,
 * cero JSON_TABLE, SP-Only / View-Only estricto.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->aplicarBrechasBloqueA();
        $this->crearCatalogosBloqueB();
        $this->crearTablasOperativasBloqueB();
        $this->sembrarCatalogosCombosYPermisos();
        $this->crearVistasOficiales();
        $this->crearProcedimientosAlmacenados();
    }

    public function down(): void
    {
        $sps = [
            'sp_outbox_actualizar_estado',
            'sp_outbox_encolar',
            'sp_cancelar_publicacion',
            'sp_aprobar_y_publicar_comunicado',
            'sp_pub_registrar_media_asset',
            'sp_pub_agregar_objetivo',
            'sp_pub_limpiar_objetivos',
            'sp_pub_guardar_borrador',
            'sp_pub_guardar_combo',
            'sp_doc_guardar_plantilla_firmante',
        ];
        foreach ($sps as $sp) {
            DB::unprepared("DROP PROCEDURE IF EXISTS `{$sp}`");
        }

        $vistas = [
            'vw_notification_outbox',
            'vw_pub_feed_interno_segmentado',
            'vw_carrusel_departamentos_landing',
            'vw_publicaciones_landing_home',
            'vw_pub_auditoria_eventos',
            'vw_pub_media_assets',
            'vw_pub_audiencia_objetivos',
            'vw_pub_publicaciones_gestion',
            'vw_pub_plantillas_combo',
            'vw_cat_tipos_objetivo_audiencia',
            'vw_cat_estilos_miniatura_combo',
            'vw_cat_audiencias_publicacion',
            'vw_cat_estados_publicacion',
            'vw_cat_tipos_publicacion',
        ];
        foreach ($vistas as $vista) {
            DB::unprepared("DROP VIEW IF EXISTS `{$vista}`");
        }

        $tablas = [
            'pub_auditoria_eventos',
            'notification_outbox',
            'pub_media_assets',
            'pub_audiencia_objetivos',
            'pub_publicaciones',
            'pub_plantillas_combo',
            'cat_estados_outbox',
            'cat_tipos_evento_outbox',
            'cat_acciones_auditoria_pub',
            'cat_tipos_objetivo_audiencia',
            'cat_estilos_miniatura_combo',
            'cat_audiencias_publicacion',
            'cat_estados_publicacion',
            'cat_tipos_publicacion',
        ];
        foreach ($tablas as $tabla) {
            DB::unprepared("DROP TABLE IF EXISTS `{$tabla}`");
        }
    }

    /**
     * Brechas A-01 y preparación de A-03 sin romper PLA-155.
     */
    private function aplicarBrechasBloqueA(): void
    {
        if (! Schema::hasColumn('cat_tipos_documento_expedido', 'requiere_libro')) {
            DB::unprepared("
                ALTER TABLE cat_tipos_documento_expedido
                ADD COLUMN requiere_libro TINYINT(1) NOT NULL DEFAULT 1 AFTER requiere_aprobacion_sub_acad
            ");
        }

        if (! Schema::hasColumn('cat_tipos_documento_expedido', 'regimen_foliacion')) {
            DB::unprepared("
                ALTER TABLE cat_tipos_documento_expedido
                ADD COLUMN regimen_foliacion VARCHAR(32) NOT NULL DEFAULT 'LIBRO_MAESTRO_HEX' AFTER requiere_libro
            ");
        }

        DB::unprepared("
            INSERT IGNORE INTO cat_tamanios_papel (codigo, nombre, ancho_mm_vertical, alto_mm_vertical, activo) VALUES
                ('HALF_LETTER', 'Media Carta (Pase Directo)', 139.70, 215.90, 1),
                ('LEGAL', 'Legal Internacional', 215.90, 355.60, 1);

            INSERT IGNORE INTO cat_mascaras_folio (codigo, nombre, patron_ejemplo, activo) VALUES
                ('FULL_HEX', 'Folio Hexadecimal Extendido (16 hex)', 'RI2027DIPL0123456789ABCDEF', 1),
                ('BASE36', 'Código Compacto Base36 (8-10 chars)', 'RI27-K9M4P2Q8', 1);

            INSERT IGNORE INTO cat_tipos_documento_expedido
                (codigo_tipo_documento, prefijo_folio, nombre, descripcion, destinatario_tipo, requiere_aprobacion_sub_acad, requiere_libro, regimen_foliacion, activo, created_at, updated_at)
            VALUES
                ('CARTA_ACEPTACION', 'CART', 'Carta de Aceptación Oficial', 'Carta oficial de aceptación para participantes o sedes del certamen.', 'ALUMNO', 0, 1, 'LIBRO_MAESTRO_HEX', 1, NOW(), NOW()),
                ('PREMIO_PLANTEL', 'PRPL', 'Premio por Plantel EMS', 'Reconocimiento de premiación al mejor desempeño por plantel EMS.', 'PLANTEL', 1, 1, 'LIBRO_MAESTRO_HEX', 1, NOW(), NOW()),
                ('PREMIO_SUBSISTEMA', 'PRSB', 'Premio por Subsistema', 'Reconocimiento de premiación estatal por subsistema educativo.', 'ALUMNO', 1, 1, 'LIBRO_MAESTRO_HEX', 1, NOW(), NOW()),
                ('PREMIO_GENERAL', 'PRGN', 'Premio General Reto Iguana', 'Máximo galardón general de la Olimpiada del Conocimiento Reto Iguana.', 'ALUMNO', 1, 1, 'LIBRO_MAESTRO_HEX', 1, NOW(), NOW());
        ");

        DB::unprepared("
            CREATE OR REPLACE VIEW vw_cat_tipos_documento_expedido AS
            SELECT
                codigo_tipo_documento,
                prefijo_folio,
                nombre,
                descripcion,
                destinatario_tipo,
                requiere_aprobacion_sub_acad,
                requiere_libro,
                regimen_foliacion,
                activo,
                created_at,
                updated_at
            FROM cat_tipos_documento_expedido;
        ");
    }

    /**
     * 8 catálogos normalizados del Bloque B (0 ENUM, PK natural, utf8mb4_unicode_ci).
     */
    private function crearCatalogosBloqueB(): void
    {
        DB::unprepared("
            CREATE TABLE IF NOT EXISTS cat_tipos_publicacion (
                codigo VARCHAR(32) NOT NULL PRIMARY KEY,
                nombre VARCHAR(100) NOT NULL,
                es_privado_def TINYINT(1) NOT NULL DEFAULT 0,
                activo TINYINT(1) NOT NULL DEFAULT 1
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::unprepared("
            CREATE TABLE IF NOT EXISTS cat_estados_publicacion (
                codigo VARCHAR(24) NOT NULL PRIMARY KEY,
                descripcion VARCHAR(120) NOT NULL,
                activo TINYINT(1) NOT NULL DEFAULT 1
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::unprepared("
            CREATE TABLE IF NOT EXISTS cat_audiencias_publicacion (
                codigo VARCHAR(32) NOT NULL PRIMARY KEY,
                nombre VARCHAR(100) NOT NULL,
                permite_landing_home TINYINT(1) NOT NULL DEFAULT 0,
                activo TINYINT(1) NOT NULL DEFAULT 1
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::unprepared("
            CREATE TABLE IF NOT EXISTS cat_estilos_miniatura_combo (
                codigo VARCHAR(24) NOT NULL PRIMARY KEY,
                nombre VARCHAR(80) NOT NULL,
                activo TINYINT(1) NOT NULL DEFAULT 1
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::unprepared("
            CREATE TABLE IF NOT EXISTS cat_tipos_objetivo_audiencia (
                codigo VARCHAR(24) NOT NULL PRIMARY KEY,
                nombre VARCHAR(80) NOT NULL,
                activo TINYINT(1) NOT NULL DEFAULT 1
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::unprepared("
            CREATE TABLE IF NOT EXISTS cat_acciones_auditoria_pub (
                codigo VARCHAR(32) NOT NULL PRIMARY KEY,
                descripcion VARCHAR(120) NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::unprepared("
            CREATE TABLE IF NOT EXISTS cat_tipos_evento_outbox (
                codigo VARCHAR(48) NOT NULL PRIMARY KEY,
                descripcion VARCHAR(140) NOT NULL,
                activo TINYINT(1) NOT NULL DEFAULT 1
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::unprepared("
            CREATE TABLE IF NOT EXISTS cat_estados_outbox (
                codigo VARCHAR(20) NOT NULL PRIMARY KEY,
                descripcion VARCHAR(100) NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");
    }

    /**
     * 6 tablas operativas del Bloque B conciliadas con PKs/FKs reales de reto_iguanas_v2.
     */
    private function crearTablasOperativasBloqueB(): void
    {
        DB::unprepared("
            CREATE TABLE IF NOT EXISTS pub_plantillas_combo (
                id CHAR(26) NOT NULL PRIMARY KEY,
                codigo_combo VARCHAR(32) NOT NULL UNIQUE,
                tipo_publicacion_cod VARCHAR(32) NOT NULL,
                nombre VARCHAR(140) NOT NULL,
                estilo_miniatura_cod VARCHAR(24) NOT NULL DEFAULT 'BLUR_TRANSLUCIDO',
                color_acento_hex CHAR(7) NOT NULL DEFAULT '#0F766E',
                encabezado_bloqueado TINYINT(1) NOT NULL DEFAULT 1,
                pie_bloqueado TINYINT(1) NOT NULL DEFAULT 1,
                config_combo_json LONGTEXT NOT NULL CHECK (JSON_VALID(config_combo_json)),
                activo TINYINT(1) NOT NULL DEFAULT 1,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                CONSTRAINT fk_pub_combo_tipo FOREIGN KEY (tipo_publicacion_cod)
                    REFERENCES cat_tipos_publicacion(codigo)
                    ON UPDATE CASCADE ON DELETE RESTRICT,
                CONSTRAINT fk_pub_combo_estilo FOREIGN KEY (estilo_miniatura_cod)
                    REFERENCES cat_estilos_miniatura_combo(codigo)
                    ON UPDATE CASCADE ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::unprepared("
            CREATE TABLE IF NOT EXISTS pub_publicaciones (
                id CHAR(26) NOT NULL PRIMARY KEY,
                codigo_convocatoria VARCHAR(20) NULL,
                tipo_publicacion_cod VARCHAR(32) NOT NULL,
                combo_id CHAR(26) NOT NULL,
                audiencia_cod VARCHAR(32) NOT NULL,
                estado_cod VARCHAR(24) NOT NULL DEFAULT 'BORRADOR',
                mostrar_en_landing_home TINYINT(1) NOT NULL DEFAULT 0,
                enviar_correo_privado TINYINT(1) NOT NULL DEFAULT 0,
                departamento_emisor_cod VARCHAR(20) NOT NULL,
                titulo VARCHAR(220) NOT NULL,
                subtitulo VARCHAR(260) NULL,
                resumen_corto VARCHAR(400) NULL,
                content_schema_json LONGTEXT NOT NULL CHECK (JSON_VALID(content_schema_json)),
                creado_por_curp CHAR(18) NOT NULL,
                aprobado_por_curp CHAR(18) NULL,
                publicado_at TIMESTAMP NULL DEFAULT NULL,
                vigente_hasta_at TIMESTAMP NULL DEFAULT NULL,
                cancelado_por_curp CHAR(18) NULL,
                cancelado_at TIMESTAMP NULL DEFAULT NULL,
                motivo_cancelacion VARCHAR(255) NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                deleted_at TIMESTAMP NULL DEFAULT NULL,
                INDEX idx_pub_landing (estado_cod, mostrar_en_landing_home, publicado_at),
                INDEX idx_pub_depto (departamento_emisor_cod, estado_cod),
                INDEX idx_pub_aud (audiencia_cod, estado_cod),
                CONSTRAINT fk_pub_conv FOREIGN KEY (codigo_convocatoria)
                    REFERENCES convocatorias(codigo_convocatoria)
                    ON UPDATE CASCADE ON DELETE SET NULL,
                CONSTRAINT fk_pub_tipo FOREIGN KEY (tipo_publicacion_cod)
                    REFERENCES cat_tipos_publicacion(codigo)
                    ON UPDATE CASCADE ON DELETE RESTRICT,
                CONSTRAINT fk_pub_combo FOREIGN KEY (combo_id)
                    REFERENCES pub_plantillas_combo(id)
                    ON UPDATE CASCADE ON DELETE RESTRICT,
                CONSTRAINT fk_pub_aud FOREIGN KEY (audiencia_cod)
                    REFERENCES cat_audiencias_publicacion(codigo)
                    ON UPDATE CASCADE ON DELETE RESTRICT,
                CONSTRAINT fk_pub_est FOREIGN KEY (estado_cod)
                    REFERENCES cat_estados_publicacion(codigo)
                    ON UPDATE CASCADE ON DELETE RESTRICT,
                CONSTRAINT fk_pub_depto FOREIGN KEY (departamento_emisor_cod)
                    REFERENCES cat_roles(codigo_rol)
                    ON UPDATE CASCADE ON DELETE RESTRICT,
                CONSTRAINT fk_pub_creado FOREIGN KEY (creado_por_curp)
                    REFERENCES personas(curp)
                    ON UPDATE CASCADE ON DELETE RESTRICT,
                CONSTRAINT fk_pub_aprobado FOREIGN KEY (aprobado_por_curp)
                    REFERENCES personas(curp)
                    ON UPDATE CASCADE ON DELETE RESTRICT,
                CONSTRAINT fk_pub_cancelado FOREIGN KEY (cancelado_por_curp)
                    REFERENCES personas(curp)
                    ON UPDATE CASCADE ON DELETE RESTRICT,
                CONSTRAINT chk_no_fuga_landing CHECK (
                    mostrar_en_landing_home = 0 OR audiencia_cod = 'TODOS_PUBLICO'
                ),
                CONSTRAINT chk_privado_correo CHECK (
                    audiencia_cod <> 'PRIVADO_CORREO' OR (mostrar_en_landing_home = 0 AND enviar_correo_privado = 1)
                )
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::unprepared("
            CREATE TABLE IF NOT EXISTS pub_audiencia_objetivos (
                id CHAR(26) NOT NULL PRIMARY KEY,
                publicacion_id CHAR(26) NOT NULL,
                tipo_objetivo_cod VARCHAR(24) NOT NULL,
                clave_objetivo VARCHAR(50) NOT NULL,
                UNIQUE KEY uq_pub_obj (publicacion_id, tipo_objetivo_cod, clave_objetivo),
                INDEX idx_pao_clave (tipo_objetivo_cod, clave_objetivo),
                CONSTRAINT fk_pao_pub FOREIGN KEY (publicacion_id)
                    REFERENCES pub_publicaciones(id)
                    ON DELETE CASCADE ON UPDATE CASCADE,
                CONSTRAINT fk_pao_tipo FOREIGN KEY (tipo_objetivo_cod)
                    REFERENCES cat_tipos_objetivo_audiencia(codigo)
                    ON UPDATE CASCADE ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::unprepared("
            CREATE TABLE IF NOT EXISTS pub_media_assets (
                id CHAR(26) NOT NULL PRIMARY KEY,
                publicacion_id CHAR(26) NULL,
                mime_original VARCHAR(64) NOT NULL,
                sha256_original CHAR(64) NOT NULL,
                path_web_webp VARCHAR(255) NOT NULL,
                path_thumb_webp VARCHAR(255) NOT NULL,
                path_email_print VARCHAR(255) NOT NULL,
                alt_text VARCHAR(220) NOT NULL,
                ancho_px INT UNSIGNED NOT NULL,
                alto_px INT UNSIGNED NOT NULL,
                peso_bytes INT UNSIGNED NOT NULL DEFAULT 0,
                subido_por_curp CHAR(18) NOT NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_pma_pub (publicacion_id),
                CONSTRAINT fk_pma_pub FOREIGN KEY (publicacion_id)
                    REFERENCES pub_publicaciones(id)
                    ON DELETE SET NULL ON UPDATE CASCADE,
                CONSTRAINT fk_pma_persona FOREIGN KEY (subido_por_curp)
                    REFERENCES personas(curp)
                    ON UPDATE CASCADE ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::unprepared("
            CREATE TABLE IF NOT EXISTS notification_outbox (
                id CHAR(26) NOT NULL PRIMARY KEY,
                evento_tipo_cod VARCHAR(48) NOT NULL,
                referencia_id CHAR(26) NOT NULL,
                destinatario_email VARCHAR(180) NOT NULL,
                asunto VARCHAR(220) NOT NULL,
                payload_json LONGTEXT NOT NULL CHECK (JSON_VALID(payload_json)),
                estado_envio_cod VARCHAR(20) NOT NULL DEFAULT 'PENDIENTE',
                intentos TINYINT UNSIGNED NOT NULL DEFAULT 0,
                ultimo_error VARCHAR(255) NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                procesado_at TIMESTAMP NULL DEFAULT NULL,
                INDEX idx_outbox_pend (estado_envio_cod, created_at),
                INDEX idx_outbox_ref (evento_tipo_cod, referencia_id),
                CONSTRAINT fk_outbox_evento FOREIGN KEY (evento_tipo_cod)
                    REFERENCES cat_tipos_evento_outbox(codigo)
                    ON UPDATE CASCADE ON DELETE RESTRICT,
                CONSTRAINT fk_outbox_estado FOREIGN KEY (estado_envio_cod)
                    REFERENCES cat_estados_outbox(codigo)
                    ON UPDATE CASCADE ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::unprepared("
            CREATE TABLE IF NOT EXISTS pub_auditoria_eventos (
                id CHAR(26) NOT NULL PRIMARY KEY,
                publicacion_id CHAR(26) NOT NULL,
                accion_cod VARCHAR(32) NOT NULL,
                actor_curp CHAR(18) NOT NULL,
                detalle VARCHAR(255) NULL,
                registrado_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_pae_pub (publicacion_id, registrado_at),
                CONSTRAINT fk_pae_pub FOREIGN KEY (publicacion_id)
                    REFERENCES pub_publicaciones(id)
                    ON UPDATE CASCADE ON DELETE CASCADE,
                CONSTRAINT fk_pae_accion FOREIGN KEY (accion_cod)
                    REFERENCES cat_acciones_auditoria_pub(codigo)
                    ON UPDATE CASCADE ON DELETE RESTRICT,
                CONSTRAINT fk_pae_actor FOREIGN KEY (actor_curp)
                    REFERENCES personas(curp)
                    ON UPDATE CASCADE ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");
    }

    /**
     * Semillas obligatorias de catálogos, plantillas combo base y permisos RBAC.
     */
    private function sembrarCatalogosCombosYPermisos(): void
    {
        DB::unprepared("
            INSERT IGNORE INTO cat_tipos_publicacion (codigo, nombre, es_privado_def, activo) VALUES
                ('AVISO_CONVOCATORIA', 'Aviso Oficial de Convocatoria', 0, 1),
                ('COMUNICADO_ACADEMICO', 'Comunicado Académico / Fases', 0, 1),
                ('NOTICIA_EVENTO', 'Noticia y Cobertura de Evento', 0, 1),
                ('MENSAJE_PRIVADO', 'Mensaje Privado Institucional (Correo)', 1, 1);

            INSERT IGNORE INTO cat_estados_publicacion (codigo, descripcion, activo) VALUES
                ('BORRADOR', 'En edición por redactor', 1),
                ('EN_REVISION', 'Pendiente de aprobación', 1),
                ('PUBLICADA', 'Activa y visible a su audiencia', 1),
                ('CANCELADA', 'Retirada por gobernanza institucional', 1);

            INSERT IGNORE INTO cat_audiencias_publicacion (codigo, nombre, permite_landing_home, activo) VALUES
                ('TODOS_PUBLICO', 'Todos (Visible en Landing-Home)', 1, 1),
                ('SOLO_ALUMNOS', 'Solo Alumnos Inscritos', 0, 1),
                ('SOLO_DOCENTES', 'Solo Docentes EMS', 0, 1),
                ('PLANTEL_ESPECIFICO', 'Plantel(es) EMS Específico(s)', 0, 1),
                ('SUBSISTEMA_ESPECIFICO', 'Subsistema Educativo Específico', 0, 1),
                ('PRIVADO_CORREO', 'Envío Privado vía Correo Oficial', 0, 1);

            INSERT IGNORE INTO cat_estilos_miniatura_combo (codigo, nombre, activo) VALUES
                ('FONDO_CLARO', 'Fondo Claro Institucional', 1),
                ('BLUR_TRANSLUCIDO', 'Blur Translúcido Editorial', 1),
                ('SOLO_CORREO', 'Formato Exclusivo Correo CID', 1);

            INSERT IGNORE INTO cat_tipos_objetivo_audiencia (codigo, nombre, activo) VALUES
                ('PLANTEL', 'Plantel EMS (Clave CCT)', 1),
                ('SUBSISTEMA', 'Subsistema Educativo', 1),
                ('USUARIO_CURP', 'Usuario Individual (CURP)', 1);

            INSERT IGNORE INTO cat_acciones_auditoria_pub (codigo, descripcion) VALUES
                ('CREAR', 'Creación de borrador de publicación'),
                ('EDITAR', 'Edición de contenido o segmentación'),
                ('ENVIAR_REVISION', 'Envío de publicación a revisión editorial'),
                ('APROBAR', 'Aprobación y publicación oficial'),
                ('CANCELAR', 'Cancelación y retiro de publicación');

            INSERT IGNORE INTO cat_tipos_evento_outbox (codigo, descripcion, activo) VALUES
                ('PUBLICACION_PRIVADA', 'Envío privado institucional vía correo CID', 1),
                ('COMUNICADO_SEGMENTADO', 'Comunicado académico segmentado a audiencia', 1),
                ('DOCUMENTO_OFICIAL', 'Aviso de disponibilidad de documento oficial emitido', 1);

            INSERT IGNORE INTO cat_estados_outbox (codigo, descripcion) VALUES
                ('PENDIENTE', 'En cola esperando procesamiento'),
                ('PROCESANDO', 'En envío por worker de correo'),
                ('ENVIADO', 'Entregado correctamente al servidor SMTP'),
                ('FALLIDO', 'Error en entrega después de reintentos');
        ");

        $configAviso = json_encode([
            'editable_por_autor' => false,
            'miniatura_carrusel' => ['estilo' => 'BLUR_TRANSLUCIDO', 'ratio' => '16:9'],
            'encabezado' => ['hereda_perfil_itnn' => true, 'logos' => ['TECNM', 'ITNN', 'RETO_IGUANA']],
            'marco_titulo' => ['color_fondo' => '#0F766E', 'color_texto' => '#FFFFFF'],
            'marco_imagen' => ['borde' => '1px solid #CBD5E1', 'radio_px' => 8, 'leyenda_obligatoria' => true],
            'correo_oficial' => ['incrustacion_cid' => true, 'ancho_max_px' => 600, 'pie_legal_itnn' => true],
        ], JSON_UNESCAPED_UNICODE);

        $configAcad = json_encode([
            'editable_por_autor' => false,
            'miniatura_carrusel' => ['estilo' => 'BLUR_TRANSLUCIDO', 'ratio' => '16:9'],
            'encabezado' => ['hereda_perfil_itnn' => true, 'logos' => ['TECNM', 'ITNN', 'RETO_IGUANA']],
            'marco_titulo' => ['color_fondo' => '#0F2942', 'color_texto' => '#FFFFFF'],
            'marco_imagen' => ['borde' => '1px solid #CBD5E1', 'radio_px' => 8, 'leyenda_obligatoria' => true],
            'correo_oficial' => ['incrustacion_cid' => true, 'ancho_max_px' => 600, 'pie_legal_itnn' => true],
        ], JSON_UNESCAPED_UNICODE);

        $configNoticia = json_encode([
            'editable_por_autor' => false,
            'miniatura_carrusel' => ['estilo' => 'FONDO_CLARO', 'ratio' => '16:9'],
            'encabezado' => ['hereda_perfil_itnn' => true, 'logos' => ['TECNM', 'ITNN', 'RETO_IGUANA']],
            'marco_titulo' => ['color_fondo' => '#0F766E', 'color_texto' => '#FFFFFF'],
            'marco_imagen' => ['borde' => '1px solid #CBD5E1', 'radio_px' => 8, 'leyenda_obligatoria' => true],
            'correo_oficial' => ['incrustacion_cid' => true, 'ancho_max_px' => 600, 'pie_legal_itnn' => true],
        ], JSON_UNESCAPED_UNICODE);

        $configPrivado = json_encode([
            'editable_por_autor' => false,
            'miniatura_carrusel' => ['estilo' => 'SOLO_CORREO', 'ratio' => '16:9'],
            'encabezado' => ['hereda_perfil_itnn' => true, 'logos' => ['TECNM', 'ITNN', 'RETO_IGUANA']],
            'marco_titulo' => ['color_fondo' => '#0F2942', 'color_texto' => '#FFFFFF'],
            'marco_imagen' => ['borde' => '1px solid #CBD5E1', 'radio_px' => 8, 'leyenda_obligatoria' => false],
            'correo_oficial' => ['incrustacion_cid' => true, 'ancho_max_px' => 600, 'pie_legal_itnn' => true],
        ], JSON_UNESCAPED_UNICODE);

        $combosBase = [
            ['01JPUBC0MB0AVIS00000000001', 'COMBO-AVISO-2027', 'AVISO_CONVOCATORIA', 'Combo Oficial Aviso de Convocatoria ITNN', 'BLUR_TRANSLUCIDO', '#0F766E', $configAviso],
            ['01JPUBC0MB0ACAD00000000002', 'COMBO-ACAD-2027', 'COMUNICADO_ACADEMICO', 'Combo Oficial Comunicado Académico ITNN', 'BLUR_TRANSLUCIDO', '#0F2942', $configAcad],
            ['01JPUBC0MB0NOTI00000000003', 'COMBO-NOTICIA-2027', 'NOTICIA_EVENTO', 'Combo Oficial Noticia y Cobertura ITNN', 'FONDO_CLARO', '#0F766E', $configNoticia],
            ['01JPUBC0MB0PRIV00000000004', 'COMBO-PRIVADO-2027', 'MENSAJE_PRIVADO', 'Combo Oficial Mensaje Privado Correo CID', 'SOLO_CORREO', '#0F2942', $configPrivado],
        ];

        foreach ($combosBase as $c) {
            DB::statement(
                'INSERT IGNORE INTO pub_plantillas_combo (id, codigo_combo, tipo_publicacion_cod, nombre, estilo_miniatura_cod, color_acento_hex, encabezado_bloqueado, pie_bloqueado, config_combo_json, activo) VALUES (?, ?, ?, ?, ?, ?, 1, 1, ?, 1)',
                $c
            );
        }

        // Permisos RBAC publications.* en cat_permisos y rol_permisos
        DB::unprepared("
            INSERT IGNORE INTO cat_permisos (codigo_permiso, nombre, modulo, codigo_ambito, descripcion, activo) VALUES
                ('publications.view', 'Consultar publicaciones y feed institucional', 'PUBLICACIONES', 'GLOBAL', 'Permite ver publicaciones de gestión o feed segmentado según rol.', 1),
                ('publications.create', 'Crear borradores de publicaciones y mensajes', 'PUBLICACIONES', 'INSTITUTION', 'Permite redactar comunicados, avisos y mensajes privados.', 1),
                ('publications.update', 'Editar borradores de publicaciones', 'PUBLICACIONES', 'INSTITUTION', 'Permite editar borradores y publicaciones en revisión.', 1),
                ('publications.media.upload', 'Subir activos multimedia para publicaciones', 'PUBLICACIONES', 'INSTITUTION', 'Permite subir y procesar imágenes institucionales.', 1),
                ('publications.approve', 'Aprobar y publicar comunicados', 'PUBLICACIONES', 'INSTITUTION', 'Permite aprobar comunicados y encolar envíos CID.', 1),
                ('publications.publish_landing', 'Publicar comunicados en Landing-Home', 'PUBLICACIONES', 'GLOBAL', 'Autoriza visibilidad pública en la página principal.', 1),
                ('publications.cancel', 'Cancelar publicaciones vigentes', 'PUBLICACIONES', 'INSTITUTION', 'Retira publicaciones del feed público e interno.', 1),
                ('publications.combos.manage', 'Administrar plantillas combo oficiales', 'PUBLICACIONES', 'GLOBAL', 'Exclusivo SUPER_ADMIN y DIR_ITNN para crear o editar combos.', 1);
        ");

        $rolesTotal = ['SUPER_ADMIN', 'ADM', 'DIR_ITNN', 'SUB_ACAD'];
        $rolesDepto = ['SUB_ADM', 'SUB_PLAN', 'DPTO_ACAD', 'DPTO_VINC', 'DPTO_PLAN', 'DPTO_DEP', 'DPTO_ESC', 'DPTO_FIN', 'DPTO_ING', 'DPTO_MAT', 'DPTO_PPP', 'DPTO_RH'];
        $rolesSoloLectura = ['DIR_EMS', 'DIR_PLANT', 'COORD', 'COORD_EMS', 'DOC_EMS', 'DOC_ASESOR', 'DOC_EVAL', 'DOC_ORIENT', 'ALUM'];

        $asignaciones = [];
        foreach ($rolesTotal as $rol) {
            foreach (['publications.view', 'publications.create', 'publications.update', 'publications.media.upload', 'publications.approve', 'publications.publish_landing', 'publications.cancel'] as $perm) {
                $asignaciones[] = [$rol, $perm, 'GLOBAL'];
            }
            if (in_array($rol, ['SUPER_ADMIN', 'DIR_ITNN'], true)) {
                $asignaciones[] = [$rol, 'publications.combos.manage', 'GLOBAL'];
            }
        }
        foreach ($rolesDepto as $rol) {
            foreach (['publications.view', 'publications.create', 'publications.update', 'publications.media.upload', 'publications.approve', 'publications.cancel'] as $perm) {
                $asignaciones[] = [$rol, $perm, 'INSTITUTION'];
            }
        }
        foreach (['publications.view', 'publications.create', 'publications.update', 'publications.media.upload'] as $perm) {
            $asignaciones[] = ['COMITE_CB', $perm, 'OWN'];
        }
        foreach ($rolesSoloLectura as $rol) {
            $asignaciones[] = [$rol, 'publications.view', 'OWN'];
        }

        foreach ($asignaciones as [$rol, $perm, $ambito]) {
            DB::statement(
                'INSERT IGNORE INTO rol_permisos (codigo_rol, codigo_permiso, codigo_ambito_efectivo, activo) VALUES (?, ?, ?, 1)',
                [$rol, $perm, $ambito]
            );
        }
    }

    /**
     * Vistas SQL oficiales (CQRS lectura SP-Only Baseline 0).
     */
    private function crearVistasOficiales(): void
    {
        DB::unprepared("CREATE OR REPLACE VIEW vw_cat_tipos_publicacion AS SELECT * FROM cat_tipos_publicacion;");
        DB::unprepared("CREATE OR REPLACE VIEW vw_cat_estados_publicacion AS SELECT * FROM cat_estados_publicacion;");
        DB::unprepared("CREATE OR REPLACE VIEW vw_cat_audiencias_publicacion AS SELECT * FROM cat_audiencias_publicacion;");
        DB::unprepared("CREATE OR REPLACE VIEW vw_cat_estilos_miniatura_combo AS SELECT * FROM cat_estilos_miniatura_combo;");
        DB::unprepared("CREATE OR REPLACE VIEW vw_cat_tipos_objetivo_audiencia AS SELECT * FROM cat_tipos_objetivo_audiencia;");

        DB::unprepared("
            CREATE OR REPLACE VIEW vw_pub_plantillas_combo AS
            SELECT
                c.id,
                c.codigo_combo,
                c.tipo_publicacion_cod,
                tp.nombre AS tipo_publicacion_nombre,
                tp.es_privado_def,
                c.nombre,
                c.estilo_miniatura_cod,
                em.nombre AS estilo_miniatura_nombre,
                c.color_acento_hex,
                c.encabezado_bloqueado,
                c.pie_bloqueado,
                c.config_combo_json,
                c.activo,
                c.created_at,
                c.updated_at
            FROM pub_plantillas_combo c
            INNER JOIN cat_tipos_publicacion tp ON tp.codigo = c.tipo_publicacion_cod
            INNER JOIN cat_estilos_miniatura_combo em ON em.codigo = c.estilo_miniatura_cod;
        ");

        DB::unprepared("
            CREATE OR REPLACE VIEW vw_pub_publicaciones_gestion AS
            SELECT
                p.id,
                p.codigo_convocatoria,
                p.tipo_publicacion_cod,
                tp.nombre AS tipo_publicacion_nombre,
                p.combo_id,
                c.codigo_combo,
                c.nombre AS combo_nombre,
                c.estilo_miniatura_cod,
                c.color_acento_hex,
                p.audiencia_cod,
                a.nombre AS audiencia_nombre,
                a.permite_landing_home,
                p.estado_cod,
                e.descripcion AS estado_descripcion,
                p.mostrar_en_landing_home,
                p.enviar_correo_privado,
                p.departamento_emisor_cod,
                r.nombre AS departamento_emisor_nombre,
                p.titulo,
                p.subtitulo,
                p.resumen_corto,
                p.content_schema_json,
                p.creado_por_curp,
                CONCAT_WS(' ', pc.nombre, pc.primer_apellido, pc.segundo_apellido) AS creado_por_nombre,
                p.aprobado_por_curp,
                CONCAT_WS(' ', pa.nombre, pa.primer_apellido, pa.segundo_apellido) AS aprobado_por_nombre,
                p.publicado_at,
                p.vigente_hasta_at,
                p.cancelado_por_curp,
                p.cancelado_at,
                p.motivo_cancelacion,
                p.created_at,
                p.updated_at,
                p.deleted_at
            FROM pub_publicaciones p
            INNER JOIN cat_tipos_publicacion tp ON tp.codigo = p.tipo_publicacion_cod
            INNER JOIN pub_plantillas_combo c ON c.id = p.combo_id
            INNER JOIN cat_audiencias_publicacion a ON a.codigo = p.audiencia_cod
            INNER JOIN cat_estados_publicacion e ON e.codigo = p.estado_cod
            INNER JOIN cat_roles r ON r.codigo_rol = p.departamento_emisor_cod
            INNER JOIN personas pc ON pc.curp = p.creado_por_curp
            LEFT JOIN personas pa ON pa.curp = p.aprobado_por_curp
            WHERE p.deleted_at IS NULL;
        ");

        DB::unprepared("
            CREATE OR REPLACE VIEW vw_pub_audiencia_objetivos AS
            SELECT
                o.id,
                o.publicacion_id,
                o.tipo_objetivo_cod,
                t.nombre AS tipo_objetivo_nombre,
                o.clave_objetivo
            FROM pub_audiencia_objetivos o
            INNER JOIN cat_tipos_objetivo_audiencia t ON t.codigo = o.tipo_objetivo_cod;
        ");

        DB::unprepared("
            CREATE OR REPLACE VIEW vw_pub_media_assets AS
            SELECT
                m.id,
                m.publicacion_id,
                m.mime_original,
                m.sha256_original,
                m.path_web_webp,
                m.path_thumb_webp,
                m.path_email_print,
                m.alt_text,
                m.ancho_px,
                m.alto_px,
                m.peso_bytes,
                m.subido_por_curp,
                m.created_at
            FROM pub_media_assets m;
        ");

        DB::unprepared("
            CREATE OR REPLACE VIEW vw_pub_auditoria_eventos AS
            SELECT
                ev.id,
                ev.publicacion_id,
                ev.accion_cod,
                ac.descripcion AS accion_descripcion,
                ev.actor_curp,
                CONCAT_WS(' ', pe.nombre, pe.primer_apellido, pe.segundo_apellido) AS actor_nombre,
                ev.detalle,
                ev.registrado_at
            FROM pub_auditoria_eventos ev
            INNER JOIN cat_acciones_auditoria_pub ac ON ac.codigo = ev.accion_cod
            INNER JOIN personas pe ON pe.curp = ev.actor_curp;
        ");

        DB::unprepared("
            CREATE OR REPLACE VIEW vw_publicaciones_landing_home AS
            SELECT
                p.id,
                p.codigo_convocatoria,
                p.tipo_publicacion_cod,
                tp.nombre AS tipo_publicacion,
                p.departamento_emisor_cod,
                r.nombre AS departamento_emisor_nombre,
                p.titulo,
                p.subtitulo,
                p.resumen_corto,
                c.codigo_combo,
                c.estilo_miniatura_cod,
                c.color_acento_hex,
                p.publicado_at,
                p.vigente_hasta_at
            FROM pub_publicaciones p
            INNER JOIN cat_tipos_publicacion tp ON tp.codigo = p.tipo_publicacion_cod
            INNER JOIN pub_plantillas_combo c ON c.id = p.combo_id
            INNER JOIN cat_roles r ON r.codigo_rol = p.departamento_emisor_cod
            WHERE p.estado_cod = 'PUBLICADA'
              AND p.mostrar_en_landing_home = 1
              AND p.audiencia_cod = 'TODOS_PUBLICO'
              AND p.deleted_at IS NULL
              AND (p.vigente_hasta_at IS NULL OR p.vigente_hasta_at >= CURRENT_TIMESTAMP);
        ");

        DB::unprepared("
            CREATE OR REPLACE VIEW vw_carrusel_departamentos_landing AS
            SELECT
                departamento_emisor_cod,
                departamento_emisor_nombre,
                COUNT(*) AS total_publicaciones_activas,
                MAX(publicado_at) AS ultima_publicacion_at
            FROM vw_publicaciones_landing_home
            GROUP BY departamento_emisor_cod, departamento_emisor_nombre;
        ");

        DB::unprepared("
            CREATE OR REPLACE VIEW vw_pub_feed_interno_segmentado AS
            SELECT
                p.id,
                p.codigo_convocatoria,
                p.tipo_publicacion_cod,
                tp.nombre AS tipo_publicacion_nombre,
                p.combo_id,
                c.codigo_combo,
                c.estilo_miniatura_cod,
                c.color_acento_hex,
                p.audiencia_cod,
                p.departamento_emisor_cod,
                r.nombre AS departamento_emisor_nombre,
                p.titulo,
                p.subtitulo,
                p.resumen_corto,
                p.content_schema_json,
                p.publicado_at,
                p.vigente_hasta_at
            FROM pub_publicaciones p
            INNER JOIN cat_tipos_publicacion tp ON tp.codigo = p.tipo_publicacion_cod
            INNER JOIN pub_plantillas_combo c ON c.id = p.combo_id
            INNER JOIN cat_roles r ON r.codigo_rol = p.departamento_emisor_cod
            WHERE p.estado_cod = 'PUBLICADA'
              AND p.deleted_at IS NULL
              AND (p.vigente_hasta_at IS NULL OR p.vigente_hasta_at >= CURRENT_TIMESTAMP);
        ");

        DB::unprepared("
            CREATE OR REPLACE VIEW vw_notification_outbox AS
            SELECT
                o.id,
                o.evento_tipo_cod,
                et.descripcion AS evento_tipo_descripcion,
                o.referencia_id,
                o.destinatario_email,
                o.asunto,
                o.payload_json,
                o.estado_envio_cod,
                eo.descripcion AS estado_envio_descripcion,
                o.intentos,
                o.ultimo_error,
                o.created_at,
                o.procesado_at
            FROM notification_outbox o
            INNER JOIN cat_tipos_evento_outbox et ON et.codigo = o.evento_tipo_cod
            INNER JOIN cat_estados_outbox eo ON eo.codigo = o.estado_envio_cod;
        ");
    }

    /**
     * Procedimientos Almacenados CQRS (Bloque A-03 + Bloque B completo).
     */
    private function crearProcedimientosAlmacenados(): void
    {
        // A-03: Upsert de firmante en slot 1-4 de una plantilla documental
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_doc_guardar_plantilla_firmante");
        DB::unprepared("
            CREATE PROCEDURE sp_doc_guardar_plantilla_firmante(
                IN p_id CHAR(26),
                IN p_plantilla_id CHAR(26),
                IN p_autoridad_id CHAR(26),
                IN p_slot_numero TINYINT UNSIGNED,
                IN p_nombre_override VARCHAR(180),
                IN p_cargo_override VARCHAR(200),
                IN p_mostrar_linea TINYINT(1),
                IN p_mostrar_firma TINYINT(1),
                IN p_mostrar_cargo TINYINT(1),
                IN p_escala_firma SMALLINT UNSIGNED
            )
            BEGIN
                IF p_slot_numero < 1 OR p_slot_numero > 4 THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El slot de firmante debe estar entre 1 y 4.';
                END IF;

                INSERT INTO doc_plantilla_firmantes (
                    id, plantilla_id, autoridad_id, slot_numero,
                    nombre_override, cargo_override, mostrar_linea,
                    mostrar_firma, mostrar_cargo, escala_firma,
                    created_at, updated_at
                ) VALUES (
                    p_id, p_plantilla_id, p_autoridad_id, p_slot_numero,
                    p_nombre_override, p_cargo_override, p_mostrar_linea,
                    p_mostrar_firma, p_mostrar_cargo, COALESCE(p_escala_firma, 100),
                    CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
                )
                ON DUPLICATE KEY UPDATE
                    autoridad_id = VALUES(autoridad_id),
                    nombre_override = VALUES(nombre_override),
                    cargo_override = VALUES(cargo_override),
                    mostrar_linea = VALUES(mostrar_linea),
                    mostrar_firma = VALUES(mostrar_firma),
                    mostrar_cargo = VALUES(mostrar_cargo),
                    escala_firma = VALUES(escala_firma),
                    updated_at = CURRENT_TIMESTAMP;

                SELECT * FROM vw_doc_plantilla_firmantes
                WHERE plantilla_id = p_plantilla_id AND slot_numero = p_slot_numero
                LIMIT 1;
            END
        ");

        // B-01: Guardar/actualizar Plantilla Combo
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_pub_guardar_combo");
        DB::unprepared("
            CREATE PROCEDURE sp_pub_guardar_combo(
                IN p_id CHAR(26),
                IN p_codigo_combo VARCHAR(32),
                IN p_tipo_cod VARCHAR(32),
                IN p_nombre VARCHAR(140),
                IN p_estilo_mini_cod VARCHAR(24),
                IN p_color_hex CHAR(7),
                IN p_config_json LONGTEXT,
                IN p_activo TINYINT(1)
            )
            BEGIN
                DECLARE v_existe INT DEFAULT 0;

                SELECT COUNT(*) INTO v_existe FROM pub_plantillas_combo WHERE id = p_id;

                IF v_existe > 0 THEN
                    UPDATE pub_plantillas_combo
                    SET codigo_combo = p_codigo_combo,
                        tipo_publicacion_cod = p_tipo_cod,
                        nombre = p_nombre,
                        estilo_miniatura_cod = p_estilo_mini_cod,
                        color_acento_hex = p_color_hex,
                        config_combo_json = p_config_json,
                        activo = p_activo,
                        updated_at = CURRENT_TIMESTAMP
                    WHERE id = p_id;
                ELSE
                    INSERT INTO pub_plantillas_combo (
                        id, codigo_combo, tipo_publicacion_cod, nombre,
                        estilo_miniatura_cod, color_acento_hex,
                        encabezado_bloqueado, pie_bloqueado,
                        config_combo_json, activo
                    ) VALUES (
                        p_id, p_codigo_combo, p_tipo_cod, p_nombre,
                        p_estilo_mini_cod, p_color_hex,
                        1, 1,
                        p_config_json, p_activo
                    );
                END IF;

                SELECT * FROM vw_pub_plantillas_combo WHERE id = p_id LIMIT 1;
            END
        ");

        // B-02: Guardar/actualizar Borrador de Publicación
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_pub_guardar_borrador");
        DB::unprepared("
            CREATE PROCEDURE sp_pub_guardar_borrador(
                IN p_id CHAR(26),
                IN p_codigo_convocatoria VARCHAR(20),
                IN p_tipo_cod VARCHAR(32),
                IN p_combo_id CHAR(26),
                IN p_audiencia_cod VARCHAR(32),
                IN p_mostrar_landing TINYINT(1),
                IN p_enviar_correo TINYINT(1),
                IN p_depto_cod VARCHAR(20),
                IN p_titulo VARCHAR(220),
                IN p_subtitulo VARCHAR(260),
                IN p_resumen VARCHAR(400),
                IN p_content_json LONGTEXT,
                IN p_actor_curp CHAR(18),
                IN p_vigente_hasta TIMESTAMP,
                IN p_audit_id CHAR(26)
            )
            BEGIN
                DECLARE v_estado_actual VARCHAR(24) DEFAULT NULL;
                DECLARE v_landing_seguro TINYINT(1) DEFAULT 0;
                DECLARE v_correo_seguro TINYINT(1) DEFAULT 0;

                DECLARE EXIT HANDLER FOR SQLEXCEPTION
                BEGIN
                    ROLLBACK;
                    RESIGNAL;
                END;

                SET v_landing_seguro = IF(p_audiencia_cod = 'TODOS_PUBLICO' AND p_mostrar_landing = 1, 1, 0);
                SET v_correo_seguro = IF(p_audiencia_cod = 'PRIVADO_CORREO', 1, IF(p_enviar_correo = 1, 1, 0));

                START TRANSACTION;

                SELECT estado_cod INTO v_estado_actual
                FROM pub_publicaciones
                WHERE id = p_id AND deleted_at IS NULL
                FOR UPDATE;

                IF v_estado_actual IS NOT NULL THEN
                    IF v_estado_actual = 'CANCELADA' THEN
                        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No se puede editar una publicación CANCELADA.';
                    END IF;

                    UPDATE pub_publicaciones
                    SET codigo_convocatoria = p_codigo_convocatoria,
                        tipo_publicacion_cod = p_tipo_cod,
                        combo_id = p_combo_id,
                        audiencia_cod = p_audiencia_cod,
                        mostrar_en_landing_home = v_landing_seguro,
                        enviar_correo_privado = v_correo_seguro,
                        departamento_emisor_cod = p_depto_cod,
                        titulo = p_titulo,
                        subtitulo = p_subtitulo,
                        resumen_corto = p_resumen,
                        content_schema_json = p_content_json,
                        vigente_hasta_at = p_vigente_hasta,
                        updated_at = CURRENT_TIMESTAMP
                    WHERE id = p_id;

                    INSERT INTO pub_auditoria_eventos (id, publicacion_id, accion_cod, actor_curp, detalle)
                    VALUES (p_audit_id, p_id, 'EDITAR', p_actor_curp, 'Actualización de borrador editorial');
                ELSE
                    INSERT INTO pub_publicaciones (
                        id, codigo_convocatoria, tipo_publicacion_cod, combo_id,
                        audiencia_cod, estado_cod, mostrar_en_landing_home,
                        enviar_correo_privado, departamento_emisor_cod,
                        titulo, subtitulo, resumen_corto, content_schema_json,
                        creado_por_curp, vigente_hasta_at
                    ) VALUES (
                        p_id, p_codigo_convocatoria, p_tipo_cod, p_combo_id,
                        p_audiencia_cod, 'BORRADOR', v_landing_seguro,
                        v_correo_seguro, p_depto_cod,
                        p_titulo, p_subtitulo, p_resumen, p_content_json,
                        p_actor_curp, p_vigente_hasta
                    );

                    INSERT INTO pub_auditoria_eventos (id, publicacion_id, accion_cod, actor_curp, detalle)
                    VALUES (p_audit_id, p_id, 'CREAR', p_actor_curp, 'Creación de borrador editorial');
                END IF;

                COMMIT;

                SELECT * FROM vw_pub_publicaciones_gestion WHERE id = p_id LIMIT 1;
            END
        ");

        // B-03a: Limpiar objetivos de audiencia de una publicación (sin JSON_TABLE para MariaDB 10.4)
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_pub_limpiar_objetivos");
        DB::unprepared("
            CREATE PROCEDURE sp_pub_limpiar_objetivos(
                IN p_publicacion_id CHAR(26)
            )
            BEGIN
                DELETE FROM pub_audiencia_objetivos WHERE publicacion_id = p_publicacion_id;
                SELECT ROW_COUNT() AS eliminados;
            END
        ");

        // B-03b: Agregar un objetivo de audiencia
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_pub_agregar_objetivo");
        DB::unprepared("
            CREATE PROCEDURE sp_pub_agregar_objetivo(
                IN p_id CHAR(26),
                IN p_publicacion_id CHAR(26),
                IN p_tipo_objetivo_cod VARCHAR(24),
                IN p_clave_objetivo VARCHAR(50)
            )
            BEGIN
                INSERT IGNORE INTO pub_audiencia_objetivos (
                    id, publicacion_id, tipo_objetivo_cod, clave_objetivo
                ) VALUES (
                    p_id, p_publicacion_id, p_tipo_objetivo_cod, p_clave_objetivo
                );

                SELECT * FROM vw_pub_audiencia_objetivos
                WHERE publicacion_id = p_publicacion_id
                  AND tipo_objetivo_cod = p_tipo_objetivo_cod
                  AND clave_objetivo = p_clave_objetivo
                LIMIT 1;
            END
        ");

        // B-04: Registrar activo multimedia procesado
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_pub_registrar_media_asset");
        DB::unprepared("
            CREATE PROCEDURE sp_pub_registrar_media_asset(
                IN p_id CHAR(26),
                IN p_publicacion_id CHAR(26),
                IN p_mime VARCHAR(64),
                IN p_sha256 CHAR(64),
                IN p_web VARCHAR(255),
                IN p_thumb VARCHAR(255),
                IN p_email VARCHAR(255),
                IN p_alt VARCHAR(220),
                IN p_ancho INT UNSIGNED,
                IN p_alto INT UNSIGNED,
                IN p_peso INT UNSIGNED,
                IN p_actor_curp CHAR(18)
            )
            BEGIN
                INSERT INTO pub_media_assets (
                    id, publicacion_id, mime_original, sha256_original,
                    path_web_webp, path_thumb_webp, path_email_print,
                    alt_text, ancho_px, alto_px, peso_bytes, subido_por_curp
                ) VALUES (
                    p_id, p_publicacion_id, p_mime, p_sha256,
                    p_web, p_thumb, p_email,
                    p_alt, p_ancho, p_alto, p_peso, p_actor_curp
                );

                SELECT * FROM vw_pub_media_assets WHERE id = p_id LIMIT 1;
            END
        ");

        // B-05: Aprobar y publicar comunicado de forma atómica con blindaje anti-fuga Landing
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_aprobar_y_publicar_comunicado");
        DB::unprepared("
            CREATE PROCEDURE sp_aprobar_y_publicar_comunicado(
                IN p_publicacion_id CHAR(26),
                IN p_aprobador_curp CHAR(18),
                IN p_permitir_landing TINYINT(1),
                IN p_audit_id CHAR(26)
            )
            BEGIN
                DECLARE v_audiencia VARCHAR(32) DEFAULT NULL;
                DECLARE v_estado VARCHAR(24) DEFAULT NULL;
                DECLARE v_landing_final TINYINT(1) DEFAULT 0;

                DECLARE EXIT HANDLER FOR SQLEXCEPTION
                BEGIN
                    ROLLBACK;
                    RESIGNAL;
                END;

                START TRANSACTION;

                SELECT audiencia_cod, estado_cod
                INTO v_audiencia, v_estado
                FROM pub_publicaciones
                WHERE id = p_publicacion_id AND deleted_at IS NULL
                FOR UPDATE;

                IF v_estado IS NULL OR v_estado NOT IN ('BORRADOR', 'EN_REVISION') THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Publicación no elegible para aprobación.';
                END IF;

                SET v_landing_final = IF(p_permitir_landing = 1 AND v_audiencia = 'TODOS_PUBLICO', 1, 0);

                UPDATE pub_publicaciones
                SET estado_cod = 'PUBLICADA',
                    mostrar_en_landing_home = v_landing_final,
                    aprobado_por_curp = p_aprobador_curp,
                    publicado_at = CURRENT_TIMESTAMP,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = p_publicacion_id;

                INSERT INTO pub_auditoria_eventos (id, publicacion_id, accion_cod, actor_curp, detalle)
                VALUES (
                    p_audit_id,
                    p_publicacion_id,
                    'APROBAR',
                    p_aprobador_curp,
                    IF(v_landing_final = 1, 'Aprobada y publicada en Landing-Home', 'Aprobada y publicada para audiencia segmentada')
                );

                COMMIT;

                SELECT * FROM vw_pub_publicaciones_gestion WHERE id = p_publicacion_id LIMIT 1;
            END
        ");

        // B-06: Cancelar publicación de forma atómica
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_cancelar_publicacion");
        DB::unprepared("
            CREATE PROCEDURE sp_cancelar_publicacion(
                IN p_publicacion_id CHAR(26),
                IN p_actor_curp CHAR(18),
                IN p_motivo VARCHAR(255),
                IN p_audit_id CHAR(26)
            )
            BEGIN
                DECLARE v_estado VARCHAR(24) DEFAULT NULL;

                DECLARE EXIT HANDLER FOR SQLEXCEPTION
                BEGIN
                    ROLLBACK;
                    RESIGNAL;
                END;

                START TRANSACTION;

                SELECT estado_cod INTO v_estado
                FROM pub_publicaciones
                WHERE id = p_publicacion_id AND deleted_at IS NULL
                FOR UPDATE;

                IF v_estado IS NULL OR v_estado = 'CANCELADA' THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La publicación no existe o ya se encuentra CANCELADA.';
                END IF;

                UPDATE pub_publicaciones
                SET estado_cod = 'CANCELADA',
                    mostrar_en_landing_home = 0,
                    cancelado_por_curp = p_actor_curp,
                    cancelado_at = CURRENT_TIMESTAMP,
                    motivo_cancelacion = p_motivo,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = p_publicacion_id;

                INSERT INTO pub_auditoria_eventos (id, publicacion_id, accion_cod, actor_curp, detalle)
                VALUES (p_audit_id, p_publicacion_id, 'CANCELAR', p_actor_curp, p_motivo);

                COMMIT;

                SELECT * FROM vw_pub_publicaciones_gestion WHERE id = p_publicacion_id LIMIT 1;
            END
        ");

        // B-07: Encolar notificación en Transactional Outbox (compartido A/B, sin CURP/DRM)
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_outbox_encolar");
        DB::unprepared("
            CREATE PROCEDURE sp_outbox_encolar(
                IN p_id CHAR(26),
                IN p_evento_tipo_cod VARCHAR(48),
                IN p_referencia_id CHAR(26),
                IN p_email VARCHAR(180),
                IN p_asunto VARCHAR(220),
                IN p_payload_json LONGTEXT
            )
            BEGIN
                INSERT INTO notification_outbox (
                    id, evento_tipo_cod, referencia_id, destinatario_email,
                    asunto, payload_json, estado_envio_cod, intentos
                ) VALUES (
                    p_id, p_evento_tipo_cod, p_referencia_id, p_email,
                    p_asunto, p_payload_json, 'PENDIENTE', 0
                );

                SELECT * FROM vw_notification_outbox WHERE id = p_id LIMIT 1;
            END
        ");

        // B-08: Actualizar estado de envío en Outbox
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_outbox_actualizar_estado");
        DB::unprepared("
            CREATE PROCEDURE sp_outbox_actualizar_estado(
                IN p_id CHAR(26),
                IN p_estado_cod VARCHAR(20),
                IN p_ultimo_error VARCHAR(255)
            )
            BEGIN
                UPDATE notification_outbox
                SET estado_envio_cod = p_estado_cod,
                    intentos = intentos + 1,
                    ultimo_error = p_ultimo_error,
                    procesado_at = CASE WHEN p_estado_cod IN ('ENVIADO', 'FALLIDO') THEN CURRENT_TIMESTAMP ELSE procesado_at END
                WHERE id = p_id;

                SELECT * FROM vw_notification_outbox WHERE id = p_id LIMIT 1;
            END
        ");
    }
};
