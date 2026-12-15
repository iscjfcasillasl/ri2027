<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * PLA-155 · Fase 1: Esquema Relacional 5FN, Catálogos sin ENUM, Vistas Oficiales
 * y Procedimientos Almacenados SP-Only para el Generador de Reconocimientos v3.4.
 *
 * Conciliado 100% contra `docs/auditoria/FASE0_MATRIZ_CONCILIACION_RECONOCIMIENTOS.md`.
 * Cero AUTO_INCREMENT (PK ULID CHAR(26) o claves naturales), cero ENUM, 100% español.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->extenderTiposDocumentoExpedido();
        $this->crearCatalogos();
        $this->crearTablasOperativas();
        $this->sembrarCatalogosYPermisos();
        $this->crearVistasOficiales();
        $this->crearProcedimientosAlmacenados();
    }

    public function down(): void
    {
        $sps = [
            'sp_doc_guardar_autoridad_firmante',
            'sp_doc_sincronizar_activo_institucional',
            'sp_doc_registrar_acceso_documento',
            'sp_doc_registrar_rectificacion',
            'sp_doc_emitir_reconocimiento',
            'sp_doc_actualizar_lote_emision',
            'sp_doc_crear_lote_emision',
            'sp_doc_asignar_convocatoria_plantilla',
            'sp_doc_publicar_version_plantilla',
            'sp_doc_clonar_plantilla',
            'sp_doc_guardar_plantilla',
        ];
        foreach ($sps as $sp) {
            DB::unprepared("DROP PROCEDURE IF EXISTS `{$sp}`");
        }

        $vistas = [
            'vw_verificacion_publica_documentos',
            'vw_doc_bitacora_accesos',
            'vw_doc_actas_rectificacion',
            'vw_doc_libro_maestro_hojas',
            'vw_doc_emisiones_reconocimientos',
            'vw_doc_lotes_emision',
            'vw_doc_convocatoria_plantillas',
            'vw_doc_plantillas_versiones',
            'vw_doc_plantilla_firmantes',
            'vw_doc_plantillas',
            'vw_doc_qr_portal_config',
            'vw_cat_autoridades_firmantes',
            'vw_cat_activos_institucionales',
            'vw_cat_campos_dinamicos',
            'vw_cat_categorias_campos_dinamicos',
            'vw_cat_estados_hoja_doc',
            'vw_cat_mascaras_folio',
            'vw_cat_tamanios_papel',
            'vw_cat_origenes_plantilla',
            'vw_cat_estados_lote_doc',
            'vw_cat_estados_emision_doc',
            'vw_cat_estados_plantilla_doc',
        ];
        foreach ($vistas as $vista) {
            DB::unprepared("DROP VIEW IF EXISTS `{$vista}`");
        }

        $tablas = [
            'doc_bitacora_accesos',
            'doc_actas_rectificacion',
            'doc_emisiones_reconocimientos',
            'doc_libro_maestro_hojas',
            'doc_lotes_emision',
            'doc_convocatoria_plantillas',
            'doc_plantillas_versiones',
            'doc_plantilla_firmantes',
            'doc_plantillas',
            'doc_qr_portal_config',
            'cat_autoridades_firmantes',
            'cat_activos_institucionales',
            'cat_campos_dinamicos',
            'cat_categorias_campos_dinamicos',
            'cat_estados_hoja_doc',
            'cat_mascaras_folio',
            'cat_tamanios_papel',
            'cat_origenes_plantilla',
            'cat_estados_lote_doc',
            'cat_estados_emision_doc',
            'cat_estados_plantilla_doc',
        ];
        foreach ($tablas as $tabla) {
            DB::unprepared("DROP TABLE IF EXISTS `{$tabla}`");
        }
    }

    private function extenderTiposDocumentoExpedido(): void
    {
        if (! Schema::hasColumn('cat_tipos_documento_expedido', 'prefijo_folio')) {
            DB::unprepared("
                ALTER TABLE cat_tipos_documento_expedido
                ADD COLUMN prefijo_folio VARCHAR(8) NULL AFTER codigo_tipo_documento
            ");
        }

        if (! Schema::hasColumn('cat_tipos_documento_expedido', 'requiere_aprobacion_sub_acad')) {
            DB::unprepared("
                ALTER TABLE cat_tipos_documento_expedido
                ADD COLUMN requiere_aprobacion_sub_acad TINYINT(1) NOT NULL DEFAULT 0 AFTER destinatario_tipo
            ");
        }

        $mapaPrefijos = [
            'CONSTANCIA_ASESOR'       => ['ASES', 0],
            'CONSTANCIA_PARTICIPANTE' => ['PART', 0],
            'DIPLOMA_GANADOR'         => ['DIPL', 1],
            'MENCION_HONORIFICA'      => ['MENC', 1],
            'OFICIO_COMISION'         => ['OFIC', 0],
            'PASE_DIRECTO_ITNN'       => ['PASE', 1],
            'PREMIO_ESTATAL'          => ['PREM', 1],
            'RECONOCIMIENTO_PLANTEL'  => ['PLAN', 0],
        ];

        foreach ($mapaPrefijos as $codigo => [$prefijo, $reqSubAcad]) {
            DB::statement(
                'UPDATE cat_tipos_documento_expedido SET prefijo_folio = COALESCE(prefijo_folio, ?), requiere_aprobacion_sub_acad = ? WHERE codigo_tipo_documento = ?',
                [$prefijo, $reqSubAcad, $codigo]
            );
        }
    }

    private function crearCatalogos(): void
    {
        DB::unprepared("
            CREATE TABLE IF NOT EXISTS cat_estados_plantilla_doc (
                codigo VARCHAR(24) NOT NULL PRIMARY KEY,
                nombre VARCHAR(60) NOT NULL,
                descripcion VARCHAR(200) NULL,
                activo TINYINT(1) NOT NULL DEFAULT 1
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::unprepared("
            CREATE TABLE IF NOT EXISTS cat_estados_emision_doc (
                codigo VARCHAR(24) NOT NULL PRIMARY KEY,
                nombre VARCHAR(60) NOT NULL,
                descripcion VARCHAR(200) NULL,
                activo TINYINT(1) NOT NULL DEFAULT 1
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::unprepared("
            CREATE TABLE IF NOT EXISTS cat_estados_lote_doc (
                codigo VARCHAR(32) NOT NULL PRIMARY KEY,
                nombre VARCHAR(80) NOT NULL,
                descripcion VARCHAR(200) NULL,
                activo TINYINT(1) NOT NULL DEFAULT 1
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::unprepared("
            CREATE TABLE IF NOT EXISTS cat_origenes_plantilla (
                codigo VARCHAR(32) NOT NULL PRIMARY KEY,
                nombre VARCHAR(100) NOT NULL,
                solo_lectura_default TINYINT(1) NOT NULL DEFAULT 0,
                activo TINYINT(1) NOT NULL DEFAULT 1
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::unprepared("
            CREATE TABLE IF NOT EXISTS cat_tamanios_papel (
                codigo VARCHAR(24) NOT NULL PRIMARY KEY,
                nombre VARCHAR(60) NOT NULL,
                ancho_mm_vertical DECIMAL(6,2) NOT NULL,
                alto_mm_vertical DECIMAL(6,2) NOT NULL,
                activo TINYINT(1) NOT NULL DEFAULT 1
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::unprepared("
            CREATE TABLE IF NOT EXISTS cat_mascaras_folio (
                codigo VARCHAR(24) NOT NULL PRIMARY KEY,
                nombre VARCHAR(100) NOT NULL,
                patron_ejemplo VARCHAR(80) NOT NULL,
                activo TINYINT(1) NOT NULL DEFAULT 1
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::unprepared("
            CREATE TABLE IF NOT EXISTS cat_estados_hoja_doc (
                codigo VARCHAR(24) NOT NULL PRIMARY KEY,
                nombre VARCHAR(60) NOT NULL,
                activo TINYINT(1) NOT NULL DEFAULT 1
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::unprepared("
            CREATE TABLE IF NOT EXISTS cat_categorias_campos_dinamicos (
                codigo VARCHAR(32) NOT NULL PRIMARY KEY,
                nombre VARCHAR(80) NOT NULL,
                color_badge CHAR(7) NOT NULL DEFAULT '#1B396A',
                icono_svg VARCHAR(40) NOT NULL DEFAULT 'database',
                orden TINYINT UNSIGNED NOT NULL DEFAULT 1,
                activo TINYINT(1) NOT NULL DEFAULT 1
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::unprepared("
            CREATE TABLE IF NOT EXISTS cat_campos_dinamicos (
                codigo VARCHAR(64) NOT NULL PRIMARY KEY,
                categoria_codigo VARCHAR(32) NOT NULL,
                etiqueta_visible VARCHAR(80) NOT NULL,
                placeholder_token VARCHAR(80) NOT NULL UNIQUE,
                tabla_origen VARCHAR(80) NOT NULL,
                columna_origen VARCHAR(80) NOT NULL,
                valor_ejemplo_sandbox VARCHAR(200) NOT NULL,
                estilo_sugerido_json LONGTEXT NULL,
                orden TINYINT UNSIGNED NOT NULL DEFAULT 1,
                activo TINYINT(1) NOT NULL DEFAULT 1,
                CONSTRAINT fk_v34_campo_categoria FOREIGN KEY (categoria_codigo)
                    REFERENCES cat_categorias_campos_dinamicos(codigo)
                    ON UPDATE CASCADE ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::unprepared("
            CREATE TABLE IF NOT EXISTS cat_activos_institucionales (
                id CHAR(26) NOT NULL PRIMARY KEY,
                asset_key VARCHAR(64) NOT NULL UNIQUE,
                asset_ref_id VARCHAR(64) NOT NULL UNIQUE,
                nombre_visible VARCHAR(120) NOT NULL,
                entidad_tabla VARCHAR(80) NOT NULL,
                entidad_columna VARCHAR(80) NOT NULL,
                entidad_registro_id VARCHAR(64) NULL,
                storage_disk VARCHAR(32) NOT NULL DEFAULT 'public',
                file_path VARCHAR(500) NULL,
                external_url VARCHAR(500) NULL,
                mime_type VARCHAR(64) NOT NULL DEFAULT 'image/png',
                sha256_archivo CHAR(64) NULL,
                es_default_qr_centro TINYINT(1) NOT NULL DEFAULT 0,
                activo TINYINT(1) NOT NULL DEFAULT 1,
                updated_by CHAR(18) NULL,
                created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                deleted_at TIMESTAMP NULL,
                INDEX idx_v34_activos_entidad (entidad_tabla, entidad_columna)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::unprepared("
            CREATE TABLE IF NOT EXISTS cat_autoridades_firmantes (
                id CHAR(26) NOT NULL PRIMARY KEY,
                curp_persona CHAR(18) NULL,
                codigo_firmante_legado VARCHAR(30) NULL,
                nombre_completo VARCHAR(180) NOT NULL,
                cargo_oficial VARCHAR(200) NOT NULL,
                abreviatura_titulo VARCHAR(40) NULL,
                firma_storage_disk VARCHAR(32) NOT NULL DEFAULT 'public',
                firma_file_path VARCHAR(500) NULL,
                firma_svg_fallback TEXT NULL,
                orden_jerarquico TINYINT UNSIGNED NOT NULL DEFAULT 1,
                activo TINYINT(1) NOT NULL DEFAULT 1,
                created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                deleted_at TIMESTAMP NULL,
                INDEX idx_v34_autoridad_curp (curp_persona),
                CONSTRAINT fk_v34_autoridad_persona FOREIGN KEY (curp_persona)
                    REFERENCES personas(curp)
                    ON UPDATE CASCADE ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::unprepared("
            CREATE TABLE IF NOT EXISTS doc_qr_portal_config (
                id CHAR(26) NOT NULL PRIMARY KEY,
                codigo VARCHAR(40) NOT NULL UNIQUE DEFAULT 'DEFAULT_ITNN',
                titulo_portal VARCHAR(160) NOT NULL DEFAULT 'Verificación Oficial de Documentos',
                subtitulo_portal VARCHAR(220) NOT NULL DEFAULT 'Instituto Tecnológico del Norte de Nayarit · Reto Iguana',
                color_header CHAR(7) NOT NULL DEFAULT '#1B396A',
                color_acento CHAR(7) NOT NULL DEFAULT '#0F766E',
                estilo_tarjeta VARCHAR(32) NOT NULL DEFAULT 'institutional',
                mostrar_logos_header TINYINT(1) NOT NULL DEFAULT 1,
                mostrar_preview_doc TINYINT(1) NOT NULL DEFAULT 1,
                mostrar_libro_hash TINYINT(1) NOT NULL DEFAULT 1,
                mostrar_sello_drm TINYINT(1) NOT NULL DEFAULT 1,
                texto_vigente VARCHAR(255) NOT NULL DEFAULT 'Documento auténtico registrado en el Libro Maestro Oficial del ITNN.',
                texto_rectificado VARCHAR(255) NOT NULL DEFAULT 'Este documento fue sustituido mediante acta de rectificación oficial.',
                texto_no_valido VARCHAR(255) NOT NULL DEFAULT 'El folio consultado no existe o presenta alteraciones respecto al sello criptográfico.',
                pie_legal VARCHAR(300) NOT NULL DEFAULT 'Tecnológico Nacional de México · Campus Norte de Nayarit · Validación SHA-256.',
                config_extra_json LONGTEXT NULL,
                updated_by CHAR(18) NULL,
                created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");
    }

    private function crearTablasOperativas(): void
    {
        DB::unprepared("
            CREATE TABLE IF NOT EXISTS doc_plantillas (
                id CHAR(26) NOT NULL PRIMARY KEY,
                id_plantilla VARCHAR(64) NOT NULL UNIQUE,
                codigo_interno VARCHAR(64) NOT NULL UNIQUE,
                titulo VARCHAR(180) NOT NULL,
                codigo_tipo_documento VARCHAR(30) NOT NULL,
                prefijo_folio VARCHAR(8) NOT NULL,
                origen_categoria_codigo VARCHAR(32) NOT NULL DEFAULT 'ACTIVO',
                estado_codigo VARCHAR(24) NOT NULL DEFAULT 'ACTIVA',
                codigo_convocatoria VARCHAR(20) NULL,
                anio_evento SMALLINT UNSIGNED NOT NULL DEFAULT 2027,
                nombre_evento VARCHAR(120) NOT NULL DEFAULT 'Reto Iguana 2027',
                copiado_de_id CHAR(26) NULL,
                qr_portal_config_id CHAR(26) NULL,
                papel_codigo VARCHAR(24) NOT NULL DEFAULT 'CARTA',
                orientacion CHAR(1) NOT NULL DEFAULT 'H',
                mascara_folio_codigo VARCHAR(24) NOT NULL DEFAULT 'STANDARD_HEX',
                color_fondo CHAR(7) NOT NULL DEFAULT '#FFFFFF',
                borde_decorativo TINYINT(1) NOT NULL DEFAULT 1,
                opacidad_marca_agua DECIMAL(4,2) NOT NULL DEFAULT 0.07,
                global_style_json LONGTEXT NULL,
                drm_salt VARCHAR(24) NOT NULL,
                drm_owner_password_hash CHAR(64) NOT NULL,
                drm_owner_password_enc TEXT NOT NULL,
                drm_vectorizar_fuentes TINYINT(1) NOT NULL DEFAULT 0,
                drm_permitir_abrir TINYINT(1) NOT NULL DEFAULT 1,
                drm_permitir_imprimir TINYINT(1) NOT NULL DEFAULT 1,
                drm_permitir_copiar TINYINT(1) NOT NULL DEFAULT 0,
                drm_permitir_modificar TINYINT(1) NOT NULL DEFAULT 0,
                version_actual INT UNSIGNED NOT NULL DEFAULT 1,
                congelada TINYINT(1) NOT NULL DEFAULT 0,
                codigo_plantilla_legado VARCHAR(40) NULL,
                notas TEXT NULL,
                schema_json LONGTEXT NOT NULL,
                created_by CHAR(18) NULL,
                updated_by CHAR(18) NULL,
                created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                deleted_at TIMESTAMP NULL,
                INDEX idx_v34_tpl_conv_tipo (codigo_convocatoria, codigo_tipo_documento),
                CONSTRAINT fk_v34_tpl_tipo FOREIGN KEY (codigo_tipo_documento)
                    REFERENCES cat_tipos_documento_expedido(codigo_tipo_documento)
                    ON UPDATE CASCADE ON DELETE RESTRICT,
                CONSTRAINT fk_v34_tpl_origen FOREIGN KEY (origen_categoria_codigo)
                    REFERENCES cat_origenes_plantilla(codigo)
                    ON UPDATE CASCADE ON DELETE RESTRICT,
                CONSTRAINT fk_v34_tpl_estado FOREIGN KEY (estado_codigo)
                    REFERENCES cat_estados_plantilla_doc(codigo)
                    ON UPDATE CASCADE ON DELETE RESTRICT,
                CONSTRAINT fk_v34_tpl_conv FOREIGN KEY (codigo_convocatoria)
                    REFERENCES convocatorias(codigo_convocatoria)
                    ON UPDATE CASCADE ON DELETE SET NULL,
                CONSTRAINT fk_v34_tpl_papel FOREIGN KEY (papel_codigo)
                    REFERENCES cat_tamanios_papel(codigo)
                    ON UPDATE CASCADE ON DELETE RESTRICT,
                CONSTRAINT fk_v34_tpl_mascara FOREIGN KEY (mascara_folio_codigo)
                    REFERENCES cat_mascaras_folio(codigo)
                    ON UPDATE CASCADE ON DELETE RESTRICT,
                CONSTRAINT fk_v34_tpl_qr FOREIGN KEY (qr_portal_config_id)
                    REFERENCES doc_qr_portal_config(id)
                    ON UPDATE CASCADE ON DELETE SET NULL,
                CONSTRAINT fk_v34_tpl_copia FOREIGN KEY (copiado_de_id)
                    REFERENCES doc_plantillas(id)
                    ON UPDATE CASCADE ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::unprepared("
            CREATE TABLE IF NOT EXISTS doc_plantilla_firmantes (
                id CHAR(26) NOT NULL PRIMARY KEY,
                plantilla_id CHAR(26) NOT NULL,
                autoridad_id CHAR(26) NOT NULL,
                slot_numero TINYINT UNSIGNED NOT NULL,
                nombre_override VARCHAR(180) NULL,
                cargo_override VARCHAR(200) NULL,
                mostrar_linea TINYINT(1) NOT NULL DEFAULT 1,
                mostrar_firma TINYINT(1) NOT NULL DEFAULT 1,
                mostrar_cargo TINYINT(1) NOT NULL DEFAULT 1,
                escala_firma SMALLINT UNSIGNED NOT NULL DEFAULT 100,
                created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uk_v34_plantilla_slot (plantilla_id, slot_numero),
                CONSTRAINT fk_v34_pf_plantilla FOREIGN KEY (plantilla_id)
                    REFERENCES doc_plantillas(id)
                    ON UPDATE CASCADE ON DELETE CASCADE,
                CONSTRAINT fk_v34_pf_autoridad FOREIGN KEY (autoridad_id)
                    REFERENCES cat_autoridades_firmantes(id)
                    ON UPDATE CASCADE ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::unprepared("
            CREATE TABLE IF NOT EXISTS doc_plantillas_versiones (
                id CHAR(26) NOT NULL PRIMARY KEY,
                plantilla_id CHAR(26) NOT NULL,
                id_plantilla_snapshot VARCHAR(64) NOT NULL,
                numero_version INT UNSIGNED NOT NULL,
                schema_json LONGTEXT NOT NULL,
                logos_snapshot_json LONGTEXT NOT NULL,
                drm_owner_password_hash CHAR(64) NOT NULL,
                sha256_schema CHAR(64) NOT NULL,
                publicado_por CHAR(18) NULL,
                publicado_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uk_v34_plantilla_version (plantilla_id, numero_version),
                CONSTRAINT fk_v34_pv_plantilla FOREIGN KEY (plantilla_id)
                    REFERENCES doc_plantillas(id)
                    ON UPDATE CASCADE ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::unprepared("
            CREATE TABLE IF NOT EXISTS doc_convocatoria_plantillas (
                id CHAR(26) NOT NULL PRIMARY KEY,
                codigo_convocatoria VARCHAR(20) NOT NULL,
                codigo_tipo_documento VARCHAR(30) NOT NULL,
                codigo_eje VARCHAR(20) NULL,
                plantilla_id CHAR(26) NOT NULL,
                plantilla_version_id CHAR(26) NOT NULL,
                vigente TINYINT(1) NOT NULL DEFAULT 1,
                asignado_por CHAR(18) NULL,
                asignado_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_v34_cp_conv_tipo (codigo_convocatoria, codigo_tipo_documento, vigente),
                CONSTRAINT fk_v34_cp_conv FOREIGN KEY (codigo_convocatoria)
                    REFERENCES convocatorias(codigo_convocatoria)
                    ON UPDATE CASCADE ON DELETE RESTRICT,
                CONSTRAINT fk_v34_cp_tipo FOREIGN KEY (codigo_tipo_documento)
                    REFERENCES cat_tipos_documento_expedido(codigo_tipo_documento)
                    ON UPDATE CASCADE ON DELETE RESTRICT,
                CONSTRAINT fk_v34_cp_eje FOREIGN KEY (codigo_eje)
                    REFERENCES cat_ejes_conocimiento(codigo_eje)
                    ON UPDATE CASCADE ON DELETE RESTRICT,
                CONSTRAINT fk_v34_cp_plantilla FOREIGN KEY (plantilla_id)
                    REFERENCES doc_plantillas(id)
                    ON UPDATE CASCADE ON DELETE RESTRICT,
                CONSTRAINT fk_v34_cp_version FOREIGN KEY (plantilla_version_id)
                    REFERENCES doc_plantillas_versiones(id)
                    ON UPDATE CASCADE ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::unprepared("
            CREATE TABLE IF NOT EXISTS doc_lotes_emision (
                id CHAR(26) NOT NULL PRIMARY KEY,
                convocatoria_plantilla_id CHAR(26) NOT NULL,
                codigo_convocatoria VARCHAR(20) NOT NULL,
                codigo_tipo_documento VARCHAR(30) NOT NULL,
                redis_batch_id VARCHAR(64) NULL,
                estado_codigo VARCHAR(32) NOT NULL DEFAULT 'PENDIENTE',
                total_elegibles INT UNSIGNED NOT NULL DEFAULT 0,
                total_emitidos INT UNSIGNED NOT NULL DEFAULT 0,
                total_omitidos_duplicado INT UNSIGNED NOT NULL DEFAULT 0,
                total_errores INT UNSIGNED NOT NULL DEFAULT 0,
                resumen_observaciones TEXT NULL,
                solicitado_por CHAR(18) NULL,
                aprobado_por CHAR(18) NULL,
                iniciado_at TIMESTAMP NULL,
                finalizado_at TIMESTAMP NULL,
                created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                CONSTRAINT fk_v34_lote_cp FOREIGN KEY (convocatoria_plantilla_id)
                    REFERENCES doc_convocatoria_plantillas(id)
                    ON UPDATE CASCADE ON DELETE RESTRICT,
                CONSTRAINT fk_v34_lote_conv FOREIGN KEY (codigo_convocatoria)
                    REFERENCES convocatorias(codigo_convocatoria)
                    ON UPDATE CASCADE ON DELETE RESTRICT,
                CONSTRAINT fk_v34_lote_tipo FOREIGN KEY (codigo_tipo_documento)
                    REFERENCES cat_tipos_documento_expedido(codigo_tipo_documento)
                    ON UPDATE CASCADE ON DELETE RESTRICT,
                CONSTRAINT fk_v34_lote_estado FOREIGN KEY (estado_codigo)
                    REFERENCES cat_estados_lote_doc(codigo)
                    ON UPDATE CASCADE ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::unprepared("
            CREATE TABLE IF NOT EXISTS doc_libro_maestro_hojas (
                id CHAR(26) NOT NULL PRIMARY KEY,
                codigo_libro VARCHAR(40) NOT NULL,
                anio SMALLINT UNSIGNED NOT NULL,
                numero_hoja INT UNSIGNED NOT NULL,
                capacidad_maxima TINYINT UNSIGNED NOT NULL DEFAULT 25,
                registros_actuales TINYINT UNSIGNED NOT NULL DEFAULT 0,
                estado_codigo VARCHAR(24) NOT NULL DEFAULT 'ABIERTA',
                cerrada_at TIMESTAMP NULL,
                created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uk_v34_libro_hoja (codigo_libro, numero_hoja),
                CONSTRAINT fk_v34_hoja_estado FOREIGN KEY (estado_codigo)
                    REFERENCES cat_estados_hoja_doc(codigo)
                    ON UPDATE CASCADE ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::unprepared("
            CREATE TABLE IF NOT EXISTS doc_emisiones_reconocimientos (
                id CHAR(26) NOT NULL PRIMARY KEY,
                hoja_id CHAR(26) NOT NULL,
                numero_registro_en_hoja TINYINT UNSIGNED NOT NULL,
                secuencial_global BIGINT UNSIGNED NOT NULL,
                plantilla_version_id CHAR(26) NOT NULL,
                lote_emision_id CHAR(26) NULL,
                codigo_convocatoria VARCHAR(20) NULL,
                participante_curp CHAR(18) NULL,
                clave_plantel VARCHAR(30) NULL,
                documento_central_id VARCHAR(60) NULL,
                folio_principal VARCHAR(64) NOT NULL UNIQUE,
                folio_hex_completo VARCHAR(80) NOT NULL UNIQUE,
                codigo_corto_qr VARCHAR(24) NOT NULL UNIQUE,
                llave_unicidad_activa VARCHAR(128) NULL UNIQUE,
                datos_hidratados_json LONGTEXT NOT NULL,
                pdf_storage_path VARCHAR(500) NOT NULL,
                sha256_documento CHAR(64) NOT NULL,
                drm_engine VARCHAR(32) NOT NULL DEFAULT 'dompdf_fallback',
                estado_codigo VARCHAR(24) NOT NULL DEFAULT 'VIGENTE',
                rectifica_a_id CHAR(26) NULL,
                motivo_rectificacion VARCHAR(300) NULL,
                notificado_at TIMESTAMP NULL,
                descargas_conteo INT UNSIGNED NOT NULL DEFAULT 0,
                emitido_por CHAR(18) NULL,
                emitido_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uk_v34_hoja_posicion (hoja_id, numero_registro_en_hoja),
                INDEX idx_v34_emision_curp (participante_curp),
                INDEX idx_v34_emision_plantel (clave_plantel),
                INDEX idx_v34_emision_conv (codigo_convocatoria),
                CONSTRAINT fk_v34_em_hoja FOREIGN KEY (hoja_id)
                    REFERENCES doc_libro_maestro_hojas(id)
                    ON UPDATE CASCADE ON DELETE RESTRICT,
                CONSTRAINT fk_v34_em_ver FOREIGN KEY (plantilla_version_id)
                    REFERENCES doc_plantillas_versiones(id)
                    ON UPDATE CASCADE ON DELETE RESTRICT,
                CONSTRAINT fk_v34_em_lote FOREIGN KEY (lote_emision_id)
                    REFERENCES doc_lotes_emision(id)
                    ON UPDATE CASCADE ON DELETE SET NULL,
                CONSTRAINT fk_v34_em_conv FOREIGN KEY (codigo_convocatoria)
                    REFERENCES convocatorias(codigo_convocatoria)
                    ON UPDATE CASCADE ON DELETE SET NULL,
                CONSTRAINT fk_v34_em_persona FOREIGN KEY (participante_curp)
                    REFERENCES personas(curp)
                    ON UPDATE CASCADE ON DELETE RESTRICT,
                CONSTRAINT fk_v34_em_plantel FOREIGN KEY (clave_plantel)
                    REFERENCES planteles_medio_superior(clave_plantel)
                    ON UPDATE CASCADE ON DELETE RESTRICT,
                CONSTRAINT fk_v34_em_doc_central FOREIGN KEY (documento_central_id)
                    REFERENCES documentos_expedidos(folio_documento)
                    ON UPDATE CASCADE ON DELETE SET NULL,
                CONSTRAINT fk_v34_em_est FOREIGN KEY (estado_codigo)
                    REFERENCES cat_estados_emision_doc(codigo)
                    ON UPDATE CASCADE ON DELETE RESTRICT,
                CONSTRAINT fk_v34_em_rect FOREIGN KEY (rectifica_a_id)
                    REFERENCES doc_emisiones_reconocimientos(id)
                    ON UPDATE CASCADE ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::unprepared("
            CREATE TABLE IF NOT EXISTS doc_actas_rectificacion (
                id CHAR(26) NOT NULL PRIMARY KEY,
                folio_acta VARCHAR(64) NOT NULL UNIQUE,
                emision_original_id CHAR(26) NOT NULL,
                emision_nueva_id CHAR(26) NULL,
                motivo VARCHAR(300) NOT NULL,
                detalle_cambios_json LONGTEXT NULL,
                autorizado_por CHAR(18) NULL,
                registrado_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                CONSTRAINT fk_v34_acta_orig FOREIGN KEY (emision_original_id)
                    REFERENCES doc_emisiones_reconocimientos(id)
                    ON UPDATE CASCADE ON DELETE RESTRICT,
                CONSTRAINT fk_v34_acta_nueva FOREIGN KEY (emision_nueva_id)
                    REFERENCES doc_emisiones_reconocimientos(id)
                    ON UPDATE CASCADE ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::unprepared("
            CREATE TABLE IF NOT EXISTS doc_bitacora_accesos (
                id CHAR(26) NOT NULL PRIMARY KEY,
                emision_id CHAR(26) NULL,
                plantilla_id CHAR(26) NULL,
                tipo_evento VARCHAR(40) NOT NULL,
                usuario_curp CHAR(18) NULL,
                rol_usuario VARCHAR(24) NULL,
                ip_origen VARCHAR(45) NULL,
                user_agent VARCHAR(255) NULL,
                detalle VARCHAR(300) NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_v34_bit_emision (emision_id),
                INDEX idx_v34_bit_plantilla (plantilla_id),
                INDEX idx_v34_bit_evento (tipo_evento),
                CONSTRAINT fk_v34_bit_emision FOREIGN KEY (emision_id)
                    REFERENCES doc_emisiones_reconocimientos(id)
                    ON UPDATE CASCADE ON DELETE SET NULL,
                CONSTRAINT fk_v34_bit_plantilla FOREIGN KEY (plantilla_id)
                    REFERENCES doc_plantillas(id)
                    ON UPDATE CASCADE ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");
    }

    private function sembrarCatalogosYPermisos(): void
    {
        DB::unprepared("
            INSERT IGNORE INTO cat_estados_plantilla_doc (codigo, nombre, descripcion) VALUES
                ('BORRADOR', 'Borrador en Diseño', 'Plantilla en edición inicial en Estudio Visual.'),
                ('ACTIVA', 'Activa y Editable', 'Plantilla disponible para diseño y publicación de versiones.'),
                ('CONGELADA', 'Congelada Inmutable', 'Plantilla histórica en solo lectura; reutilizable solo por clonación.'),
                ('ARCHIVADA', 'Archivada', 'Plantilla retirada del catálogo operativo.');

            INSERT IGNORE INTO cat_estados_emision_doc (codigo, nombre, descripcion) VALUES
                ('VIGENTE', 'Vigente', 'Documento auténtico y válido en el Libro Maestro.'),
                ('RECTIFICADO', 'Rectificado', 'Documento sustituido formalmente mediante Acta de Rectificación.'),
                ('REVOCADO', 'Revocado', 'Documento anulado por disposición de autoridad competente.'),
                ('EMITIDO', 'Emitido', 'Compatibilidad con emisiones históricas previas.');

            INSERT IGNORE INTO cat_estados_lote_doc (codigo, nombre, descripcion) VALUES
                ('PENDIENTE', 'Pendiente', 'Lote creado en espera de ejecución.'),
                ('EN_PROCESO', 'En Proceso', 'Lote en generación y cifrado DRM.'),
                ('COMPLETADO', 'Completado', 'Lote emitido exitosamente al 100%.'),
                ('COMPLETADO_CON_ERRORES', 'Completado con Observaciones', 'Lote finalizado con incidencias parciales.'),
                ('CANCELADO', 'Cancelado', 'Lote cancelado antes de su emisión.');

            INSERT IGNORE INTO cat_origenes_plantilla (codigo, nombre, solo_lectura_default) VALUES
                ('ACTIVO', 'Convocatoria Activa', 0),
                ('HISTORICO', 'Histórico de Ediciones Anteriores', 1),
                ('BASE_ITNN', 'Plantilla Base Institucional ITNN', 0),
                ('CLONADA', 'Clonada desde Histórico o Base', 0);

            INSERT IGNORE INTO cat_tamanios_papel (codigo, nombre, ancho_mm_vertical, alto_mm_vertical) VALUES
                ('CARTA', 'Carta (Letter)', 215.90, 279.40),
                ('OFICIO', 'Oficio (Legal)', 215.90, 340.00),
                ('A4', 'A4 Internacional', 210.00, 297.00),
                ('TABLOIDE', 'Tabloide (Doble Carta)', 279.40, 431.80);

            INSERT IGNORE INTO cat_mascaras_folio (codigo, nombre, patron_ejemplo) VALUES
                ('STANDARD_HEX', 'Folio Institucional Hexadecimal', 'RI-2027-DIPL-0001-A4F9C2'),
                ('ANUAL_CONSECUTIVO', 'Consecutivo Anual por Prefijo', 'ITNN-2027-PART-00001'),
                ('CORTO_QR', 'Código Corto de Verificación QR', 'RI27-DIPL-9K4M2P');

            INSERT IGNORE INTO cat_estados_hoja_doc (codigo, nombre) VALUES
                ('ABIERTA', 'Hoja Abierta'),
                ('CERRADA', 'Hoja Cerrada (25 Registros)'),
                ('SELLADA', 'Hoja Sellada Oficialmente');

            INSERT IGNORE INTO cat_categorias_campos_dinamicos (codigo, nombre, color_badge, icono_svg, orden) VALUES
                ('PARTICIPANTE', 'Participante', '#1B396A', 'user', 1),
                ('PLANTEL', 'Plantel EMS', '#0F766E', 'building', 2),
                ('CERTAMEN', 'Certamen y Premio', '#B45309', 'award', 3),
                ('LIBRO_MAESTRO', 'Libro Maestro y Folio', '#4338CA', 'book', 4),
                ('INSTITUCION', 'Institución ITNN', '#047857', 'shield', 5);

            INSERT IGNORE INTO cat_campos_dinamicos
                (codigo, categoria_codigo, etiqueta_visible, placeholder_token, tabla_origen, columna_origen, valor_ejemplo_sandbox, orden)
            VALUES
                ('destinatario_nombre_completo', 'PARTICIPANTE', 'Nombre Completo', '{{destinatario.nombre_completo}}', 'personas', 'nombre_completo', 'VALERIA SOFÍA MENDOZA RODRÍGUEZ', 1),
                ('destinatario_curp', 'PARTICIPANTE', 'CURP (Solo Impreso/Autorizado)', '{{destinatario.curp}}', 'personas', 'curp', 'MERV090514MNTDR01', 2),
                ('destinatario_rol', 'PARTICIPANTE', 'Rol en Certamen', '{{destinatario.rol}}', 'cat_roles', 'nombre', 'Estudiante Participante', 3),
                ('destinatario_correo', 'PARTICIPANTE', 'Correo Electrónico', '{{destinatario.correo}}', 'personas', 'correo_electronico', 'valeria.mendoza@ejemplo.edu.mx', 4),
                ('destinatario_grado_academico', 'PARTICIPANTE', 'Grado / Semestre', '{{destinatario.grado_academico}}', 'personas', 'grado_academico', '6° Semestre de Bachillerato', 5),

                ('plantel_nombre_oficial', 'PLANTEL', 'Nombre Oficial del Plantel', '{{plantel.nombre_oficial}}', 'planteles_medio_superior', 'nombre', 'CBTIS No. 100 — Francisco I. Madero', 1),
                ('plantel_cct', 'PLANTEL', 'Clave CCT', '{{plantel.cct}}', 'planteles_medio_superior', 'clave_plantel', '18DCT0100X', 2),
                ('plantel_subsistema', 'PLANTEL', 'Subsistema EMS', '{{plantel.subsistema}}', 'planteles_medio_superior', 'codigo_subsistema', 'DGETI', 3),
                ('plantel_municipio', 'PLANTEL', 'Municipio', '{{plantel.municipio}}', 'vw_planteles_detalle_completo', 'municipio', 'Ruiz', 4),
                ('plantel_entidad_federativa', 'PLANTEL', 'Entidad Federativa', '{{plantel.entidad_federativa}}', 'vw_planteles_detalle_completo', 'estado', 'Nayarit', 5),

                ('convocatoria_nombre', 'CERTAMEN', 'Nombre de la Convocatoria', '{{convocatoria.nombre}}', 'convocatorias', 'nombre', 'Olimpiada Regional del Conocimiento Reto Iguana 2027', 1),
                ('convocatoria_anio', 'CERTAMEN', 'Año del Certamen', '{{convocatoria.anio}}', 'convocatorias', 'anio', '2027', 2),
                ('eje_nombre', 'CERTAMEN', 'Eje de Conocimiento', '{{eje.nombre}}', 'cat_ejes_conocimiento', 'nombre', 'Matemáticas Aplicadas y Lógica', 3),
                ('eje_categoria', 'CERTAMEN', 'Categoría / Fase', '{{eje.categoria}}', 'cat_ejes_conocimiento', 'codigo_eje', 'Fase Final Regional', 4),
                ('premio_lugar_texto', 'CERTAMEN', 'Lugar Obtenido', '{{premio.lugar_texto}}', 'finalistas', 'lugar_obtenido', 'PRIMER LUGAR REGIONAL', 5),
                ('premio_descripcion', 'CERTAMEN', 'Descripción del Reconocimiento', '{{premio.descripcion}}', 'premios_asignados', 'codigo_tipo_premio', 'Medalla de Oro, Diploma Oficial y Pase Directo al ITNN', 6),

                ('registro_libro', 'LIBRO_MAESTRO', 'Código de Libro', '{{registro.libro}}', 'doc_libro_maestro_hojas', 'codigo_libro', 'LIBRO-RI-2027', 1),
                ('registro_hoja', 'LIBRO_MAESTRO', 'Número de Hoja', '{{registro.hoja}}', 'doc_libro_maestro_hojas', 'numero_hoja', '001', 2),
                ('registro_numero_registro', 'LIBRO_MAESTRO', 'Número de Registro en Hoja', '{{registro.numero_registro}}', 'doc_emisiones_reconocimientos', 'numero_registro_en_hoja', '01', 3),
                ('registro_folio_principal', 'LIBRO_MAESTRO', 'Folio Oficial Principal', '{{registro.folio_principal}}', 'doc_emisiones_reconocimientos', 'folio_principal', 'RI-2027-DIPL-0001-A4F9C2', 4),
                ('registro_folio_hex_completo', 'LIBRO_MAESTRO', 'Folio Hexadecimal Completo', '{{registro.folio_hex_completo}}', 'doc_emisiones_reconocimientos', 'folio_hex_completo', 'RI2027DIPL0001A4F9C2E81B', 5),
                ('registro_codigo_corto_qr', 'LIBRO_MAESTRO', 'Código Corto QR', '{{registro.codigo_corto_qr}}', 'doc_emisiones_reconocimientos', 'codigo_corto_qr', 'RI27-DIPL-9K4M2P', 6),
                ('registro_sha256_corto', 'LIBRO_MAESTRO', 'Huella SHA-256 (Corta)', '{{registro.sha256_corto}}', 'doc_emisiones_reconocimientos', 'sha256_documento', '9F86D081884C7D65', 7),
                ('registro_fecha_emision', 'LIBRO_MAESTRO', 'Fecha de Emisión', '{{registro.fecha_emision}}', 'doc_emisiones_reconocimientos', 'emitido_at', 'Ruiz, Nayarit, a 15 de mayo de 2027', 8),

                ('institucion_nombre_oficial', 'INSTITUCION', 'Nombre Oficial ITNN', '{{institucion.nombre_oficial}}', 'perfil_institucional_itnn', 'nombre_oficial', 'Instituto Tecnológico del Norte de Nayarit', 1),
                ('institucion_leyenda_anual', 'INSTITUCION', 'Leyenda Oficial Anual', '{{institucion.leyenda_anual}}', 'perfil_institucional_itnn', 'lema', 'Tecnología y Conocimiento para el Desarrollo Regional', 2),
                ('institucion_lugar_expedicion', 'INSTITUCION', 'Lugar de Expedición', '{{institucion.lugar_expedicion}}', 'perfil_institucional_itnn', 'municipio', 'Ruiz, Nayarit, México', 3),
                ('documento_numero_oficio', 'INSTITUCION', 'Número de Oficio', '{{documento.numero_oficio}}', 'doc_emisiones_reconocimientos', 'folio_principal', 'ITNN/DIR/2027/0155', 4),
                ('documento_asunto', 'INSTITUCION', 'Asunto del Documento', '{{documento.asunto}}', 'doc_plantillas', 'titulo', 'Reconocimiento Oficial — Olimpiada Reto Iguana 2027', 5);

            INSERT IGNORE INTO doc_qr_portal_config (id, codigo) VALUES
                ('01JDP0RTALCFGDEFAULTITNN01', 'DEFAULT_ITNN');

            INSERT IGNORE INTO cat_permisos (codigo_permiso, nombre, modulo, codigo_ambito, descripcion, activo) VALUES
                ('reconocimientos.ver', 'Consultar módulo de Reconocimientos v3.4', 'RECONOCIMIENTOS', 'GLOBAL', 'Permite ver plantillas, lotes y libro maestro según perfil.', 1),
                ('reconocimientos.disenar', 'Diseñar y clonar plantillas en Estudio Visual v3.4', 'RECONOCIMIENTOS', 'GLOBAL', 'Permite editar, clonar y publicar versiones de plantillas.', 1),
                ('reconocimientos.emitir', 'Emitir lotes de reconocimientos oficiales', 'RECONOCIMIENTOS', 'GLOBAL', 'Permite crear y ejecutar lotes de emisión con firma y DRM.', 1),
                ('reconocimientos.rectificar', 'Registrar actas de rectificación documental', 'RECONOCIMIENTOS', 'GLOBAL', 'Permite emitir actas de rectificación en Libro Maestro.', 1),
                ('reconocimientos.drm_consultar', 'Consultar clave DRM de plantilla bajo auditoría', 'RECONOCIMIENTOS', 'GLOBAL', 'Exclusivo SUPER_ADMIN y DIR_ITNN con bitácora obligatoria.', 1);
        ");
    }

    private function crearVistasOficiales(): void
    {
        DB::unprepared("
            CREATE OR REPLACE VIEW vw_cat_tipos_documento_expedido AS
            SELECT
                codigo_tipo_documento,
                prefijo_folio,
                nombre,
                descripcion,
                destinatario_tipo,
                requiere_aprobacion_sub_acad,
                activo,
                created_at,
                updated_at
            FROM cat_tipos_documento_expedido;
        ");

        DB::unprepared("CREATE OR REPLACE VIEW vw_cat_estados_plantilla_doc AS SELECT * FROM cat_estados_plantilla_doc;");
        DB::unprepared("CREATE OR REPLACE VIEW vw_cat_estados_emision_doc AS SELECT * FROM cat_estados_emision_doc;");
        DB::unprepared("CREATE OR REPLACE VIEW vw_cat_estados_lote_doc AS SELECT * FROM cat_estados_lote_doc;");
        DB::unprepared("CREATE OR REPLACE VIEW vw_cat_origenes_plantilla AS SELECT * FROM cat_origenes_plantilla;");
        DB::unprepared("CREATE OR REPLACE VIEW vw_cat_tamanios_papel AS SELECT * FROM cat_tamanios_papel;");
        DB::unprepared("CREATE OR REPLACE VIEW vw_cat_mascaras_folio AS SELECT * FROM cat_mascaras_folio;");
        DB::unprepared("CREATE OR REPLACE VIEW vw_cat_estados_hoja_doc AS SELECT * FROM cat_estados_hoja_doc;");
        DB::unprepared("CREATE OR REPLACE VIEW vw_cat_categorias_campos_dinamicos AS SELECT * FROM cat_categorias_campos_dinamicos;");
        DB::unprepared("
            CREATE OR REPLACE VIEW vw_cat_campos_dinamicos AS
            SELECT
                c.*,
                cat.nombre AS categoria_nombre,
                cat.color_badge AS categoria_color_badge,
                cat.icono_svg AS categoria_icono_svg,
                cat.orden AS categoria_orden
            FROM cat_campos_dinamicos c
            INNER JOIN cat_categorias_campos_dinamicos cat ON cat.codigo = c.categoria_codigo;
        ");
        DB::unprepared("CREATE OR REPLACE VIEW vw_cat_activos_institucionales AS SELECT * FROM cat_activos_institucionales WHERE deleted_at IS NULL;");
        DB::unprepared("CREATE OR REPLACE VIEW vw_cat_autoridades_firmantes AS SELECT * FROM cat_autoridades_firmantes WHERE deleted_at IS NULL;");
        DB::unprepared("CREATE OR REPLACE VIEW vw_doc_qr_portal_config AS SELECT * FROM doc_qr_portal_config;");

        DB::unprepared("
            CREATE OR REPLACE VIEW vw_doc_plantillas AS
            SELECT
                p.id,
                p.id_plantilla,
                p.codigo_interno,
                p.titulo,
                p.codigo_tipo_documento,
                t.nombre AS tipo_documento_nombre,
                t.requiere_aprobacion_sub_acad,
                p.prefijo_folio,
                p.origen_categoria_codigo,
                o.nombre AS origen_nombre,
                p.estado_codigo,
                e.nombre AS estado_nombre,
                p.codigo_convocatoria,
                c.nombre AS convocatoria_nombre,
                p.anio_evento,
                p.nombre_evento,
                p.copiado_de_id,
                p.qr_portal_config_id,
                p.papel_codigo,
                pa.nombre AS papel_nombre,
                pa.ancho_mm_vertical,
                pa.alto_mm_vertical,
                p.orientacion,
                p.mascara_folio_codigo,
                p.color_fondo,
                p.borde_decorativo,
                p.opacidad_marca_agua,
                p.global_style_json,
                p.drm_salt,
                p.drm_owner_password_hash,
                p.drm_owner_password_enc,
                p.drm_vectorizar_fuentes,
                p.drm_permitir_abrir,
                p.drm_permitir_imprimir,
                p.drm_permitir_copiar,
                p.drm_permitir_modificar,
                p.version_actual,
                p.congelada,
                p.codigo_plantilla_legado,
                p.notas,
                p.schema_json,
                p.created_by,
                p.updated_by,
                p.created_at,
                p.updated_at
            FROM doc_plantillas p
            INNER JOIN cat_tipos_documento_expedido t ON t.codigo_tipo_documento = p.codigo_tipo_documento
            INNER JOIN cat_origenes_plantilla o ON o.codigo = p.origen_categoria_codigo
            INNER JOIN cat_estados_plantilla_doc e ON e.codigo = p.estado_codigo
            INNER JOIN cat_tamanios_papel pa ON pa.codigo = p.papel_codigo
            LEFT JOIN convocatorias c ON c.codigo_convocatoria = p.codigo_convocatoria
            WHERE p.deleted_at IS NULL;
        ");

        DB::unprepared("
            CREATE OR REPLACE VIEW vw_doc_plantilla_firmantes AS
            SELECT
                pf.*,
                a.nombre_completo AS autoridad_nombre,
                a.cargo_oficial AS autoridad_cargo,
                a.abreviatura_titulo,
                a.firma_storage_disk,
                a.firma_file_path,
                a.firma_svg_fallback
            FROM doc_plantilla_firmantes pf
            INNER JOIN cat_autoridades_firmantes a ON a.id = pf.autoridad_id;
        ");

        DB::unprepared("
            CREATE OR REPLACE VIEW vw_doc_plantillas_versiones AS
            SELECT
                v.id,
                v.plantilla_id,
                p.id_plantilla,
                p.titulo AS plantilla_titulo,
                p.codigo_tipo_documento,
                p.prefijo_folio,
                v.id_plantilla_snapshot,
                v.numero_version,
                v.schema_json,
                v.logos_snapshot_json,
                v.drm_owner_password_hash,
                v.sha256_schema,
                v.publicado_por,
                v.publicado_at
            FROM doc_plantillas_versiones v
            INNER JOIN doc_plantillas p ON p.id = v.plantilla_id;
        ");

        DB::unprepared("
            CREATE OR REPLACE VIEW vw_doc_convocatoria_plantillas AS
            SELECT
                cp.id,
                cp.codigo_convocatoria,
                c.nombre AS convocatoria_nombre,
                c.anio AS convocatoria_anio,
                cp.codigo_tipo_documento,
                t.nombre AS tipo_documento_nombre,
                t.prefijo_folio,
                t.requiere_aprobacion_sub_acad,
                cp.codigo_eje,
                ej.nombre AS eje_nombre,
                cp.plantilla_id,
                p.id_plantilla,
                p.titulo AS plantilla_titulo,
                cp.plantilla_version_id,
                v.numero_version,
                cp.vigente,
                cp.asignado_por,
                cp.asignado_at,
                cp.created_at,
                cp.updated_at
            FROM doc_convocatoria_plantillas cp
            INNER JOIN convocatorias c ON c.codigo_convocatoria = cp.codigo_convocatoria
            INNER JOIN cat_tipos_documento_expedido t ON t.codigo_tipo_documento = cp.codigo_tipo_documento
            INNER JOIN doc_plantillas p ON p.id = cp.plantilla_id
            INNER JOIN doc_plantillas_versiones v ON v.id = cp.plantilla_version_id
            LEFT JOIN cat_ejes_conocimiento ej ON ej.codigo_eje = cp.codigo_eje;
        ");

        DB::unprepared("
            CREATE OR REPLACE VIEW vw_doc_lotes_emision AS
            SELECT
                l.id,
                l.convocatoria_plantilla_id,
                l.codigo_convocatoria,
                c.nombre AS convocatoria_nombre,
                l.codigo_tipo_documento,
                t.nombre AS tipo_documento_nombre,
                l.redis_batch_id,
                l.estado_codigo,
                est.nombre AS estado_nombre,
                l.total_elegibles,
                l.total_emitidos,
                l.total_omitidos_duplicado,
                l.total_errores,
                l.resumen_observaciones,
                l.solicitado_por,
                l.aprobado_por,
                l.iniciado_at,
                l.finalizado_at,
                l.created_at,
                l.updated_at
            FROM doc_lotes_emision l
            INNER JOIN convocatorias c ON c.codigo_convocatoria = l.codigo_convocatoria
            INNER JOIN cat_tipos_documento_expedido t ON t.codigo_tipo_documento = l.codigo_tipo_documento
            INNER JOIN cat_estados_lote_doc est ON est.codigo = l.estado_codigo;
        ");

        DB::unprepared("
            CREATE OR REPLACE VIEW vw_doc_libro_maestro_hojas AS
            SELECT
                h.id,
                h.codigo_libro,
                h.anio,
                h.numero_hoja,
                h.capacidad_maxima,
                h.registros_actuales,
                h.estado_codigo,
                e.nombre AS estado_nombre,
                h.cerrada_at,
                h.created_at,
                h.updated_at
            FROM doc_libro_maestro_hojas h
            INNER JOIN cat_estados_hoja_doc e ON e.codigo = h.estado_codigo;
        ");

        DB::unprepared("
            CREATE OR REPLACE VIEW vw_doc_emisiones_reconocimientos AS
            SELECT
                em.id,
                em.hoja_id,
                h.codigo_libro,
                h.anio AS libro_anio,
                h.numero_hoja,
                em.numero_registro_en_hoja,
                em.secuencial_global,
                em.plantilla_version_id,
                v.plantilla_id,
                p.id_plantilla,
                p.titulo AS plantilla_titulo,
                p.codigo_tipo_documento,
                t.nombre AS tipo_documento_nombre,
                v.numero_version,
                em.lote_emision_id,
                em.codigo_convocatoria,
                c.nombre AS convocatoria_nombre,
                em.participante_curp,
                em.clave_plantel,
                pl.nombre AS plantel_nombre,
                em.documento_central_id,
                em.folio_principal,
                em.folio_hex_completo,
                em.codigo_corto_qr,
                em.llave_unicidad_activa,
                em.datos_hidratados_json,
                em.pdf_storage_path,
                em.sha256_documento,
                em.drm_engine,
                em.estado_codigo,
                est.nombre AS estado_nombre,
                em.rectifica_a_id,
                em.motivo_rectificacion,
                em.notificado_at,
                em.descargas_conteo,
                em.emitido_por,
                em.emitido_at,
                em.created_at,
                em.updated_at
            FROM doc_emisiones_reconocimientos em
            INNER JOIN doc_libro_maestro_hojas h ON h.id = em.hoja_id
            INNER JOIN doc_plantillas_versiones v ON v.id = em.plantilla_version_id
            INNER JOIN doc_plantillas p ON p.id = v.plantilla_id
            INNER JOIN cat_tipos_documento_expedido t ON t.codigo_tipo_documento = p.codigo_tipo_documento
            INNER JOIN cat_estados_emision_doc est ON est.codigo = em.estado_codigo
            LEFT JOIN convocatorias c ON c.codigo_convocatoria = em.codigo_convocatoria
            LEFT JOIN planteles_medio_superior pl ON pl.clave_plantel = em.clave_plantel;
        ");

        DB::unprepared("
            CREATE OR REPLACE VIEW vw_doc_actas_rectificacion AS
            SELECT
                a.*,
                orig.folio_principal AS folio_original,
                nueva.folio_principal AS folio_nuevo
            FROM doc_actas_rectificacion a
            INNER JOIN doc_emisiones_reconocimientos orig ON orig.id = a.emision_original_id
            LEFT JOIN doc_emisiones_reconocimientos nueva ON nueva.id = a.emision_nueva_id;
        ");

        DB::unprepared("
            CREATE OR REPLACE VIEW vw_doc_bitacora_accesos AS
            SELECT * FROM doc_bitacora_accesos;
        ");

        // Vista Pública de Verificación QR: JAMÁS expone CURP, clave DRM ni pdf_storage_path
        DB::unprepared("
            CREATE OR REPLACE VIEW vw_verificacion_publica_documentos AS
            SELECT
                e.id AS emision_id,
                'V34' AS origen_registro,
                e.folio_principal,
                e.folio_hex_completo,
                e.codigo_corto_qr,
                e.estado_codigo AS estado,
                e.sha256_documento,
                e.emitido_at,
                e.motivo_rectificacion,
                e.rectifica_a_id,
                h.codigo_libro,
                h.numero_hoja,
                e.numero_registro_en_hoja,
                p.id_plantilla,
                p.titulo AS plantilla_titulo,
                p.codigo_tipo_documento AS tipo_documento,
                t.nombre AS tipo_documento_nombre,
                v.numero_version AS plantilla_version,
                COALESCE(
                    JSON_UNQUOTE(JSON_EXTRACT(e.datos_hidratados_json, '$.destinatario.nombre_completo')),
                    'Destinatario Oficial'
                ) AS destinatario_nombre,
                COALESCE(
                    JSON_UNQUOTE(JSON_EXTRACT(e.datos_hidratados_json, '$.plantel.nombre_oficial')),
                    pl.nombre
                ) AS plantel_nombre,
                JSON_UNQUOTE(JSON_EXTRACT(e.datos_hidratados_json, '$.eje.nombre')) AS eje_nombre,
                JSON_UNQUOTE(JSON_EXTRACT(e.datos_hidratados_json, '$.premio.lugar_texto')) AS premio_texto,
                JSON_UNQUOTE(JSON_EXTRACT(e.datos_hidratados_json, '$.convocatoria.nombre')) AS convocatoria_nombre
            FROM doc_emisiones_reconocimientos e
            INNER JOIN doc_libro_maestro_hojas h ON h.id = e.hoja_id
            INNER JOIN doc_plantillas_versiones v ON v.id = e.plantilla_version_id
            INNER JOIN doc_plantillas p ON p.id = v.plantilla_id
            INNER JOIN cat_tipos_documento_expedido t ON t.codigo_tipo_documento = p.codigo_tipo_documento
            LEFT JOIN planteles_medio_superior pl ON pl.clave_plantel = e.clave_plantel
            UNION ALL
            SELECT
                d.folio_documento AS emision_id,
                'LEGADO' AS origen_registro,
                d.folio_documento AS folio_principal,
                d.folio_documento AS folio_hex_completo,
                LEFT(d.folio_documento, 24) AS codigo_corto_qr,
                CASE
                    WHEN UPPER(d.codigo_estado) IN ('EMITIDO', 'VIGENTE') THEN 'VIGENTE'
                    WHEN UPPER(d.codigo_estado) = 'RECTIFICADO' THEN 'RECTIFICADO'
                    ELSE 'REVOCADO'
                END AS estado,
                d.sello_digital_hash AS sha256_documento,
                d.fecha_expedicion AS emitido_at,
                NULL AS motivo_rectificacion,
                NULL AS rectifica_a_id,
                CONCAT('LIBRO-RI-', d.numero_libro) AS codigo_libro,
                d.numero_hoja,
                d.numero_registro_hoja AS numero_registro_en_hoja,
                d.codigo_plantilla AS id_plantilla,
                d.texto_distincion AS plantilla_titulo,
                d.codigo_tipo_documento AS tipo_documento,
                t2.nombre AS tipo_documento_nombre,
                1 AS plantilla_version,
                d.nombre_impreso_destinatario AS destinatario_nombre,
                pl2.nombre AS plantel_nombre,
                d.categoria_documento AS eje_nombre,
                d.texto_distincion AS premio_texto,
                c2.nombre AS convocatoria_nombre
            FROM documentos_expedidos d
            INNER JOIN cat_tipos_documento_expedido t2 ON t2.codigo_tipo_documento = d.codigo_tipo_documento
            LEFT JOIN planteles_medio_superior pl2 ON pl2.clave_plantel = d.clave_plantel_destinatario
            LEFT JOIN convocatorias c2 ON c2.codigo_convocatoria = d.codigo_convocatoria
            WHERE NOT EXISTS (
                SELECT 1 FROM doc_emisiones_reconocimientos em2
                WHERE em2.documento_central_id = d.folio_documento
            );
        ");
    }

    private function crearProcedimientosAlmacenados(): void
    {
        // 1. sp_doc_guardar_plantilla
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_doc_guardar_plantilla;");
        DB::unprepared("
            CREATE PROCEDURE sp_doc_guardar_plantilla(
                IN p_id CHAR(26),
                IN p_id_plantilla VARCHAR(64),
                IN p_codigo_interno VARCHAR(64),
                IN p_titulo VARCHAR(180),
                IN p_codigo_tipo_documento VARCHAR(30),
                IN p_prefijo_folio VARCHAR(8),
                IN p_origen_categoria_codigo VARCHAR(32),
                IN p_estado_codigo VARCHAR(24),
                IN p_codigo_convocatoria VARCHAR(20),
                IN p_anio_evento SMALLINT UNSIGNED,
                IN p_nombre_evento VARCHAR(120),
                IN p_papel_codigo VARCHAR(24),
                IN p_orientacion CHAR(1),
                IN p_mascara_folio_codigo VARCHAR(24),
                IN p_color_fondo CHAR(7),
                IN p_borde_decorativo TINYINT(1),
                IN p_opacidad_marca_agua DECIMAL(4,2),
                IN p_global_style_json LONGTEXT,
                IN p_drm_salt VARCHAR(24),
                IN p_drm_owner_password_hash CHAR(64),
                IN p_drm_owner_password_enc TEXT,
                IN p_drm_vectorizar_fuentes TINYINT(1),
                IN p_drm_permitir_abrir TINYINT(1),
                IN p_drm_permitir_imprimir TINYINT(1),
                IN p_drm_permitir_copiar TINYINT(1),
                IN p_drm_permitir_modificar TINYINT(1),
                IN p_notas TEXT,
                IN p_schema_json LONGTEXT,
                IN p_usuario_curp CHAR(18)
            )
            BEGIN
                DECLARE v_existe INT DEFAULT 0;
                DECLARE v_congelada TINYINT(1) DEFAULT 0;
                DECLARE v_qr_id CHAR(26) DEFAULT NULL;

                SELECT COUNT(*), COALESCE(MAX(congelada), 0)
                INTO v_existe, v_congelada
                FROM doc_plantillas
                WHERE id = p_id AND deleted_at IS NULL;

                IF v_existe > 0 AND v_congelada = 1 THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'PLANTILLA_CONGELADA: La plantilla es histórica/inmutable; debe clonarla para editar.';
                END IF;

                SELECT id INTO v_qr_id FROM doc_qr_portal_config WHERE codigo = 'DEFAULT_ITNN' LIMIT 1;

                IF v_existe = 0 THEN
                    INSERT INTO doc_plantillas (
                        id, id_plantilla, codigo_interno, titulo, codigo_tipo_documento, prefijo_folio,
                        origen_categoria_codigo, estado_codigo, codigo_convocatoria, anio_evento, nombre_evento,
                        qr_portal_config_id, papel_codigo, orientacion, mascara_folio_codigo, color_fondo,
                        borde_decorativo, opacidad_marca_agua, global_style_json,
                        drm_salt, drm_owner_password_hash, drm_owner_password_enc, drm_vectorizar_fuentes,
                        drm_permitir_abrir, drm_permitir_imprimir, drm_permitir_copiar, drm_permitir_modificar,
                        version_actual, congelada, notas, schema_json, created_by, updated_by, created_at, updated_at
                    ) VALUES (
                        p_id, p_id_plantilla, p_codigo_interno, p_titulo, p_codigo_tipo_documento, p_prefijo_folio,
                        COALESCE(NULLIF(p_origen_categoria_codigo, ''), 'ACTIVO'),
                        COALESCE(NULLIF(p_estado_codigo, ''), 'ACTIVA'),
                        NULLIF(p_codigo_convocatoria, ''),
                        COALESCE(p_anio_evento, 2027),
                        COALESCE(NULLIF(p_nombre_evento, ''), 'Reto Iguana 2027'),
                        v_qr_id,
                        COALESCE(NULLIF(p_papel_codigo, ''), 'CARTA'),
                        COALESCE(NULLIF(p_orientacion, ''), 'H'),
                        COALESCE(NULLIF(p_mascara_folio_codigo, ''), 'STANDARD_HEX'),
                        COALESCE(NULLIF(p_color_fondo, ''), '#FFFFFF'),
                        COALESCE(p_borde_decorativo, 1),
                        COALESCE(p_opacidad_marca_agua, 0.07),
                        p_global_style_json,
                        p_drm_salt, p_drm_owner_password_hash, p_drm_owner_password_enc,
                        COALESCE(p_drm_vectorizar_fuentes, 0),
                        COALESCE(p_drm_permitir_abrir, 1),
                        COALESCE(p_drm_permitir_imprimir, 1),
                        COALESCE(p_drm_permitir_copiar, 0),
                        COALESCE(p_drm_permitir_modificar, 0),
                        1, 0, p_notas, p_schema_json, p_usuario_curp, p_usuario_curp, NOW(), NOW()
                    );
                ELSE
                    UPDATE doc_plantillas
                    SET
                        titulo = p_titulo,
                        codigo_tipo_documento = p_codigo_tipo_documento,
                        prefijo_folio = p_prefijo_folio,
                        origen_categoria_codigo = COALESCE(NULLIF(p_origen_categoria_codigo, ''), origen_categoria_codigo),
                        estado_codigo = COALESCE(NULLIF(p_estado_codigo, ''), estado_codigo),
                        codigo_convocatoria = NULLIF(p_codigo_convocatoria, ''),
                        anio_evento = COALESCE(p_anio_evento, anio_evento),
                        nombre_evento = COALESCE(NULLIF(p_nombre_evento, ''), nombre_evento),
                        papel_codigo = COALESCE(NULLIF(p_papel_codigo, ''), papel_codigo),
                        orientacion = COALESCE(NULLIF(p_orientacion, ''), orientacion),
                        mascara_folio_codigo = COALESCE(NULLIF(p_mascara_folio_codigo, ''), mascara_folio_codigo),
                        color_fondo = COALESCE(NULLIF(p_color_fondo, ''), color_fondo),
                        borde_decorativo = COALESCE(p_borde_decorativo, borde_decorativo),
                        opacidad_marca_agua = COALESCE(p_opacidad_marca_agua, opacidad_marca_agua),
                        global_style_json = p_global_style_json,
                        drm_vectorizar_fuentes = COALESCE(p_drm_vectorizar_fuentes, drm_vectorizar_fuentes),
                        drm_permitir_abrir = COALESCE(p_drm_permitir_abrir, drm_permitir_abrir),
                        drm_permitir_imprimir = COALESCE(p_drm_permitir_imprimir, drm_permitir_imprimir),
                        drm_permitir_copiar = COALESCE(p_drm_permitir_copiar, drm_permitir_copiar),
                        drm_permitir_modificar = COALESCE(p_drm_permitir_modificar, drm_permitir_modificar),
                        notas = p_notas,
                        schema_json = p_schema_json,
                        updated_by = p_usuario_curp,
                        updated_at = NOW()
                    WHERE id = p_id;
                END IF;

                SELECT id, id_plantilla, codigo_interno, version_actual, congelada
                FROM doc_plantillas
                WHERE id = p_id;
            END
        ");

        // 2. sp_doc_clonar_plantilla
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_doc_clonar_plantilla;");
        DB::unprepared("
            CREATE PROCEDURE sp_doc_clonar_plantilla(
                IN p_origen_id CHAR(26),
                IN p_nuevo_id CHAR(26),
                IN p_nuevo_id_plantilla VARCHAR(64),
                IN p_nuevo_codigo_interno VARCHAR(64),
                IN p_nuevo_titulo VARCHAR(180),
                IN p_codigo_convocatoria VARCHAR(20),
                IN p_anio_evento SMALLINT UNSIGNED,
                IN p_drm_salt VARCHAR(24),
                IN p_drm_owner_password_hash CHAR(64),
                IN p_drm_owner_password_enc TEXT,
                IN p_usuario_curp CHAR(18)
            )
            BEGIN
                INSERT INTO doc_plantillas (
                    id, id_plantilla, codigo_interno, titulo, codigo_tipo_documento, prefijo_folio,
                    origen_categoria_codigo, estado_codigo, codigo_convocatoria, anio_evento, nombre_evento,
                    copiado_de_id, qr_portal_config_id, papel_codigo, orientacion, mascara_folio_codigo,
                    color_fondo, borde_decorativo, opacidad_marca_agua, global_style_json,
                    drm_salt, drm_owner_password_hash, drm_owner_password_enc, drm_vectorizar_fuentes,
                    drm_permitir_abrir, drm_permitir_imprimir, drm_permitir_copiar, drm_permitir_modificar,
                    version_actual, congelada, notas, schema_json, created_by, updated_by, created_at, updated_at
                )
                SELECT
                    p_nuevo_id,
                    p_nuevo_id_plantilla,
                    p_nuevo_codigo_interno,
                    COALESCE(NULLIF(p_nuevo_titulo, ''), CONCAT(titulo, ' (Clon)')),
                    codigo_tipo_documento,
                    prefijo_folio,
                    'CLONADA',
                    'ACTIVA',
                    COALESCE(NULLIF(p_codigo_convocatoria, ''), codigo_convocatoria),
                    COALESCE(p_anio_evento, anio_evento),
                    nombre_evento,
                    id,
                    qr_portal_config_id,
                    papel_codigo,
                    orientacion,
                    mascara_folio_codigo,
                    color_fondo,
                    borde_decorativo,
                    opacidad_marca_agua,
                    global_style_json,
                    p_drm_salt,
                    p_drm_owner_password_hash,
                    p_drm_owner_password_enc,
                    drm_vectorizar_fuentes,
                    drm_permitir_abrir,
                    drm_permitir_imprimir,
                    drm_permitir_copiar,
                    drm_permitir_modificar,
                    1,
                    0,
                    notas,
                    schema_json,
                    p_usuario_curp,
                    p_usuario_curp,
                    NOW(),
                    NOW()
                FROM doc_plantillas
                WHERE id = p_origen_id AND deleted_at IS NULL;

                SELECT id, id_plantilla, codigo_interno, titulo, copiado_de_id, version_actual, congelada
                FROM doc_plantillas
                WHERE id = p_nuevo_id;
            END
        ");

        // 3. sp_doc_publicar_version_plantilla
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_doc_publicar_version_plantilla;");
        DB::unprepared("
            CREATE PROCEDURE sp_doc_publicar_version_plantilla(
                IN p_version_id CHAR(26),
                IN p_plantilla_id CHAR(26),
                IN p_logos_snapshot_json LONGTEXT,
                IN p_congelar_plantilla TINYINT(1),
                IN p_publicado_por CHAR(18)
            )
            BEGIN
                DECLARE v_siguiente_version INT UNSIGNED DEFAULT 1;
                DECLARE v_id_plantilla VARCHAR(64);
                DECLARE v_schema_json LONGTEXT;
                DECLARE v_drm_hash CHAR(64);

                SELECT id_plantilla, schema_json, drm_owner_password_hash
                INTO v_id_plantilla, v_schema_json, v_drm_hash
                FROM doc_plantillas
                WHERE id = p_plantilla_id AND deleted_at IS NULL
                FOR UPDATE;

                IF v_id_plantilla IS NULL THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'PLANTILLA_NO_ENCONTRADA';
                END IF;

                SELECT COALESCE(MAX(numero_version), 0) + 1
                INTO v_siguiente_version
                FROM doc_plantillas_versiones
                WHERE plantilla_id = p_plantilla_id;

                INSERT INTO doc_plantillas_versiones (
                    id, plantilla_id, id_plantilla_snapshot, numero_version,
                    schema_json, logos_snapshot_json, drm_owner_password_hash,
                    sha256_schema, publicado_por, publicado_at
                ) VALUES (
                    p_version_id, p_plantilla_id, v_id_plantilla, v_siguiente_version,
                    v_schema_json, COALESCE(p_logos_snapshot_json, '{}'), v_drm_hash,
                    SHA2(v_schema_json, 256), p_publicado_por, NOW()
                );

                UPDATE doc_plantillas
                SET
                    version_actual = v_siguiente_version,
                    congelada = CASE WHEN p_congelar_plantilla = 1 THEN 1 ELSE congelada END,
                    estado_codigo = CASE WHEN p_congelar_plantilla = 1 THEN 'CONGELADA' ELSE estado_codigo END,
                    updated_by = p_publicado_por,
                    updated_at = NOW()
                WHERE id = p_plantilla_id;

                SELECT id, plantilla_id, id_plantilla_snapshot, numero_version, sha256_schema, publicado_at
                FROM doc_plantillas_versiones
                WHERE id = p_version_id;
            END
        ");

        // 4. sp_doc_asignar_convocatoria_plantilla
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_doc_asignar_convocatoria_plantilla;");
        DB::unprepared("
            CREATE PROCEDURE sp_doc_asignar_convocatoria_plantilla(
                IN p_id CHAR(26),
                IN p_codigo_convocatoria VARCHAR(20),
                IN p_codigo_tipo_documento VARCHAR(30),
                IN p_codigo_eje VARCHAR(20),
                IN p_plantilla_id CHAR(26),
                IN p_plantilla_version_id CHAR(26),
                IN p_asignado_por CHAR(18)
            )
            BEGIN
                UPDATE doc_convocatoria_plantillas
                SET vigente = 0, updated_at = NOW()
                WHERE codigo_convocatoria = p_codigo_convocatoria
                  AND codigo_tipo_documento = p_codigo_tipo_documento
                  AND (
                        (p_codigo_eje IS NULL AND codigo_eje IS NULL)
                        OR (codigo_eje = NULLIF(p_codigo_eje, ''))
                      )
                  AND vigente = 1;

                INSERT INTO doc_convocatoria_plantillas (
                    id, codigo_convocatoria, codigo_tipo_documento, codigo_eje,
                    plantilla_id, plantilla_version_id, vigente, asignado_por, asignado_at, created_at, updated_at
                ) VALUES (
                    p_id, p_codigo_convocatoria, p_codigo_tipo_documento, NULLIF(p_codigo_eje, ''),
                    p_plantilla_id, p_plantilla_version_id, 1, p_asignado_por, NOW(), NOW(), NOW()
                );

                SELECT * FROM doc_convocatoria_plantillas WHERE id = p_id;
            END
        ");

        // 5. sp_doc_crear_lote_emision
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_doc_crear_lote_emision;");
        DB::unprepared("
            CREATE PROCEDURE sp_doc_crear_lote_emision(
                IN p_id CHAR(26),
                IN p_convocatoria_plantilla_id CHAR(26),
                IN p_codigo_convocatoria VARCHAR(20),
                IN p_codigo_tipo_documento VARCHAR(30),
                IN p_total_elegibles INT UNSIGNED,
                IN p_solicitado_por CHAR(18),
                IN p_aprobado_por CHAR(18),
                IN p_resumen_observaciones TEXT
            )
            BEGIN
                INSERT INTO doc_lotes_emision (
                    id, convocatoria_plantilla_id, codigo_convocatoria, codigo_tipo_documento,
                    estado_codigo, total_elegibles, total_emitidos, total_omitidos_duplicado, total_errores,
                    resumen_observaciones, solicitado_por, aprobado_por, iniciado_at, created_at, updated_at
                ) VALUES (
                    p_id, p_convocatoria_plantilla_id, p_codigo_convocatoria, p_codigo_tipo_documento,
                    'EN_PROCESO', COALESCE(p_total_elegibles, 0), 0, 0, 0,
                    p_resumen_observaciones, p_solicitado_por, NULLIF(p_aprobado_por, ''), NOW(), NOW(), NOW()
                );

                SELECT * FROM doc_lotes_emision WHERE id = p_id;
            END
        ");

        // 6. sp_doc_actualizar_lote_emision
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_doc_actualizar_lote_emision;");
        DB::unprepared("
            CREATE PROCEDURE sp_doc_actualizar_lote_emision(
                IN p_id CHAR(26),
                IN p_estado_codigo VARCHAR(32),
                IN p_total_emitidos INT UNSIGNED,
                IN p_total_omitidos_duplicado INT UNSIGNED,
                IN p_total_errores INT UNSIGNED,
                IN p_resumen_observaciones TEXT
            )
            BEGIN
                UPDATE doc_lotes_emision
                SET
                    estado_codigo = p_estado_codigo,
                    total_emitidos = p_total_emitidos,
                    total_omitidos_duplicado = p_total_omitidos_duplicado,
                    total_errores = p_total_errores,
                    resumen_observaciones = COALESCE(p_resumen_observaciones, resumen_observaciones),
                    finalizado_at = CASE WHEN p_estado_codigo IN ('COMPLETADO', 'COMPLETADO_CON_ERRORES', 'CANCELADO') THEN NOW() ELSE finalizado_at END,
                    updated_at = NOW()
                WHERE id = p_id;

                SELECT * FROM doc_lotes_emision WHERE id = p_id;
            END
        ");

        // 7. sp_doc_emitir_reconocimiento (Libro Maestro transaccional FOR UPDATE 25 reg/hoja + Idempotencia)
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_doc_emitir_reconocimiento;");
        DB::unprepared("
            CREATE PROCEDURE sp_doc_emitir_reconocimiento(
                IN p_emision_id CHAR(26),
                IN p_nueva_hoja_id CHAR(26),
                IN p_codigo_libro VARCHAR(40),
                IN p_anio SMALLINT UNSIGNED,
                IN p_plantilla_version_id CHAR(26),
                IN p_lote_emision_id CHAR(26),
                IN p_codigo_convocatoria VARCHAR(20),
                IN p_participante_curp CHAR(18),
                IN p_clave_plantel VARCHAR(30),
                IN p_documento_central_id VARCHAR(60),
                IN p_folio_principal VARCHAR(64),
                IN p_folio_hex_completo VARCHAR(80),
                IN p_codigo_corto_qr VARCHAR(24),
                IN p_llave_unicidad_activa VARCHAR(128),
                IN p_datos_hidratados_json LONGTEXT,
                IN p_pdf_storage_path VARCHAR(500),
                IN p_sha256_documento CHAR(64),
                IN p_drm_engine VARCHAR(32),
                IN p_rectifica_a_id CHAR(26),
                IN p_motivo_rectificacion VARCHAR(300),
                IN p_emitido_por CHAR(18)
            )
            BEGIN
                DECLARE v_existente_id CHAR(26) DEFAULT NULL;
                DECLARE v_hoja_id CHAR(26) DEFAULT NULL;
                DECLARE v_numero_hoja INT UNSIGNED DEFAULT 1;
                DECLARE v_registros_actuales TINYINT UNSIGNED DEFAULT 0;
                DECLARE v_capacidad TINYINT UNSIGNED DEFAULT 25;
                DECLARE v_nuevo_registro TINYINT UNSIGNED DEFAULT 1;
                DECLARE v_secuencial BIGINT UNSIGNED DEFAULT 1;

                -- Verificar idempotencia por llave_unicidad_activa
                IF p_llave_unicidad_activa IS NOT NULL AND p_llave_unicidad_activa <> '' THEN
                    SELECT id INTO v_existente_id
                    FROM doc_emisiones_reconocimientos
                    WHERE llave_unicidad_activa = p_llave_unicidad_activa
                    LIMIT 1;
                END IF;

                IF v_existente_id IS NOT NULL THEN
                    SELECT
                        e.id AS emision_id,
                        1 AS ya_existia,
                        e.hoja_id,
                        h.codigo_libro,
                        h.numero_hoja,
                        e.numero_registro_en_hoja,
                        e.secuencial_global,
                        e.folio_principal,
                        e.folio_hex_completo,
                        e.codigo_corto_qr
                    FROM doc_emisiones_reconocimientos e
                    INNER JOIN doc_libro_maestro_hojas h ON h.id = e.hoja_id
                    WHERE e.id = v_existente_id;
                ELSE
                    -- Bloqueo pesimista sobre hoja abierta del libro
                    SELECT id, numero_hoja, registros_actuales, capacidad_maxima
                    INTO v_hoja_id, v_numero_hoja, v_registros_actuales, v_capacidad
                    FROM doc_libro_maestro_hojas
                    WHERE codigo_libro = p_codigo_libro
                      AND estado_codigo = 'ABIERTA'
                      AND registros_actuales < capacidad_maxima
                    ORDER BY numero_hoja ASC
                    LIMIT 1
                    FOR UPDATE;

                    IF v_hoja_id IS NULL THEN
                        SELECT COALESCE(MAX(numero_hoja), 0) + 1
                        INTO v_numero_hoja
                        FROM doc_libro_maestro_hojas
                        WHERE codigo_libro = p_codigo_libro
                        FOR UPDATE;

                        SET v_hoja_id = p_nueva_hoja_id;
                        SET v_registros_actuales = 0;
                        SET v_capacidad = 25;

                        INSERT INTO doc_libro_maestro_hojas (
                            id, codigo_libro, anio, numero_hoja, capacidad_maxima,
                            registros_actuales, estado_codigo, created_at, updated_at
                        ) VALUES (
                            v_hoja_id, p_codigo_libro, p_anio, v_numero_hoja, v_capacidad,
                            0, 'ABIERTA', NOW(), NOW()
                        );
                    END IF;

                    SET v_nuevo_registro = v_registros_actuales + 1;

                    SELECT COALESCE(MAX(secuencial_global), 0) + 1
                    INTO v_secuencial
                    FROM doc_emisiones_reconocimientos
                    FOR UPDATE;

                    INSERT INTO doc_emisiones_reconocimientos (
                        id, hoja_id, numero_registro_en_hoja, secuencial_global,
                        plantilla_version_id, lote_emision_id, codigo_convocatoria,
                        participante_curp, clave_plantel, documento_central_id,
                        folio_principal, folio_hex_completo, codigo_corto_qr, llave_unicidad_activa,
                        datos_hidratados_json, pdf_storage_path, sha256_documento, drm_engine,
                        estado_codigo, rectifica_a_id, motivo_rectificacion,
                        emitido_por, emitido_at, created_at, updated_at
                    ) VALUES (
                        p_emision_id, v_hoja_id, v_nuevo_registro, v_secuencial,
                        p_plantilla_version_id, NULLIF(p_lote_emision_id, ''), NULLIF(p_codigo_convocatoria, ''),
                        NULLIF(p_participante_curp, ''), NULLIF(p_clave_plantel, ''), NULLIF(p_documento_central_id, ''),
                        p_folio_principal, p_folio_hex_completo, p_codigo_corto_qr, NULLIF(p_llave_unicidad_activa, ''),
                        p_datos_hidratados_json, p_pdf_storage_path, p_sha256_documento, COALESCE(NULLIF(p_drm_engine, ''), 'dompdf_fallback'),
                        'VIGENTE', NULLIF(p_rectifica_a_id, ''), NULLIF(p_motivo_rectificacion, ''),
                        NULLIF(p_emitido_por, ''), NOW(), NOW(), NOW()
                    );

                    UPDATE doc_libro_maestro_hojas
                    SET
                        registros_actuales = v_nuevo_registro,
                        estado_codigo = CASE WHEN v_nuevo_registro >= capacidad_maxima THEN 'CERRADA' ELSE 'ABIERTA' END,
                        cerrada_at = CASE WHEN v_nuevo_registro >= capacidad_maxima THEN NOW() ELSE cerrada_at END,
                        updated_at = NOW()
                    WHERE id = v_hoja_id;

                    SELECT
                        p_emision_id AS emision_id,
                        0 AS ya_existia,
                        v_hoja_id AS hoja_id,
                        p_codigo_libro AS codigo_libro,
                        v_numero_hoja AS numero_hoja,
                        v_nuevo_registro AS numero_registro_en_hoja,
                        v_secuencial AS secuencial_global,
                        p_folio_principal AS folio_principal,
                        p_folio_hex_completo AS folio_hex_completo,
                        p_codigo_corto_qr AS codigo_corto_qr;
                END IF;
            END
        ");

        // 8. sp_doc_registrar_rectificacion
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_doc_registrar_rectificacion;");
        DB::unprepared("
            CREATE PROCEDURE sp_doc_registrar_rectificacion(
                IN p_acta_id CHAR(26),
                IN p_folio_acta VARCHAR(64),
                IN p_emision_original_id CHAR(26),
                IN p_emision_nueva_id CHAR(26),
                IN p_motivo VARCHAR(300),
                IN p_detalle_cambios_json LONGTEXT,
                IN p_autorizado_por CHAR(18)
            )
            BEGIN
                UPDATE doc_emisiones_reconocimientos
                SET
                    estado_codigo = 'RECTIFICADO',
                    llave_unicidad_activa = NULL,
                    motivo_rectificacion = p_motivo,
                    updated_at = NOW()
                WHERE id = p_emision_original_id;

                INSERT INTO doc_actas_rectificacion (
                    id, folio_acta, emision_original_id, emision_nueva_id,
                    motivo, detalle_cambios_json, autorizado_por, registrado_at, created_at, updated_at
                ) VALUES (
                    p_acta_id, p_folio_acta, p_emision_original_id, NULLIF(p_emision_nueva_id, ''),
                    p_motivo, p_detalle_cambios_json, NULLIF(p_autorizado_por, ''), NOW(), NOW(), NOW()
                );

                SELECT * FROM doc_actas_rectificacion WHERE id = p_acta_id;
            END
        ");

        // 9. sp_doc_registrar_acceso_documento
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_doc_registrar_acceso_documento;");
        DB::unprepared("
            CREATE PROCEDURE sp_doc_registrar_acceso_documento(
                IN p_bitacora_id CHAR(26),
                IN p_emision_id CHAR(26),
                IN p_plantilla_id CHAR(26),
                IN p_tipo_evento VARCHAR(40),
                IN p_usuario_curp CHAR(18),
                IN p_rol_usuario VARCHAR(24),
                IN p_ip_origen VARCHAR(45),
                IN p_user_agent VARCHAR(255),
                IN p_detalle VARCHAR(300)
            )
            BEGIN
                INSERT INTO doc_bitacora_accesos (
                    id, emision_id, plantilla_id, tipo_evento,
                    usuario_curp, rol_usuario, ip_origen, user_agent, detalle, created_at
                ) VALUES (
                    p_bitacora_id, NULLIF(p_emision_id, ''), NULLIF(p_plantilla_id, ''), p_tipo_evento,
                    NULLIF(p_usuario_curp, ''), NULLIF(p_rol_usuario, ''), NULLIF(p_ip_origen, ''),
                    LEFT(COALESCE(p_user_agent, ''), 255), LEFT(COALESCE(p_detalle, ''), 300), NOW()
                );

                IF p_emision_id IS NOT NULL AND p_emision_id <> '' AND p_tipo_evento IN ('DESCARGA_PDF', 'DESCARGA_HTML') THEN
                    UPDATE doc_emisiones_reconocimientos
                    SET descargas_conteo = descargas_conteo + 1, updated_at = NOW()
                    WHERE id = p_emision_id;
                END IF;
            END
        ");

        // 10. sp_doc_sincronizar_activo_institucional
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_doc_sincronizar_activo_institucional;");
        DB::unprepared("
            CREATE PROCEDURE sp_doc_sincronizar_activo_institucional(
                IN p_id CHAR(26),
                IN p_asset_key VARCHAR(64),
                IN p_asset_ref_id VARCHAR(64),
                IN p_nombre_visible VARCHAR(120),
                IN p_entidad_tabla VARCHAR(80),
                IN p_entidad_columna VARCHAR(80),
                IN p_entidad_registro_id VARCHAR(64),
                IN p_storage_disk VARCHAR(32),
                IN p_file_path VARCHAR(500),
                IN p_external_url VARCHAR(500),
                IN p_mime_type VARCHAR(64),
                IN p_sha256_archivo CHAR(64),
                IN p_es_default_qr_centro TINYINT(1),
                IN p_updated_by CHAR(18)
            )
            BEGIN
                INSERT INTO cat_activos_institucionales (
                    id, asset_key, asset_ref_id, nombre_visible, entidad_tabla, entidad_columna,
                    entidad_registro_id, storage_disk, file_path, external_url, mime_type,
                    sha256_archivo, es_default_qr_centro, activo, updated_by, created_at, updated_at
                ) VALUES (
                    p_id, p_asset_key, p_asset_ref_id, p_nombre_visible, p_entidad_tabla, p_entidad_columna,
                    NULLIF(p_entidad_registro_id, ''), COALESCE(NULLIF(p_storage_disk, ''), 'public'),
                    NULLIF(p_file_path, ''), NULLIF(p_external_url, ''), COALESCE(NULLIF(p_mime_type, ''), 'image/png'),
                    NULLIF(p_sha256_archivo, ''), COALESCE(p_es_default_qr_centro, 0), 1, NULLIF(p_updated_by, ''), NOW(), NOW()
                )
                ON DUPLICATE KEY UPDATE
                    nombre_visible = VALUES(nombre_visible),
                    file_path = VALUES(file_path),
                    external_url = VALUES(external_url),
                    mime_type = VALUES(mime_type),
                    sha256_archivo = VALUES(sha256_archivo),
                    es_default_qr_centro = VALUES(es_default_qr_centro),
                    activo = 1,
                    updated_by = VALUES(updated_by),
                    updated_at = NOW();
            END
        ");

        // 11. sp_doc_guardar_autoridad_firmante
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_doc_guardar_autoridad_firmante;");
        DB::unprepared("
            CREATE PROCEDURE sp_doc_guardar_autoridad_firmante(
                IN p_id CHAR(26),
                IN p_curp_persona CHAR(18),
                IN p_codigo_firmante_legado VARCHAR(30),
                IN p_nombre_completo VARCHAR(180),
                IN p_cargo_oficial VARCHAR(200),
                IN p_abreviatura_titulo VARCHAR(40),
                IN p_firma_storage_disk VARCHAR(32),
                IN p_firma_file_path VARCHAR(500),
                IN p_orden_jerarquico TINYINT UNSIGNED
            )
            BEGIN
                DECLARE v_existe INT DEFAULT 0;
                SELECT COUNT(*) INTO v_existe FROM cat_autoridades_firmantes WHERE id = p_id;

                IF v_existe = 0 THEN
                    INSERT INTO cat_autoridades_firmantes (
                        id, curp_persona, codigo_firmante_legado, nombre_completo, cargo_oficial,
                        abreviatura_titulo, firma_storage_disk, firma_file_path, orden_jerarquico,
                        activo, created_at, updated_at
                    ) VALUES (
                        p_id, NULLIF(p_curp_persona, ''), NULLIF(p_codigo_firmante_legado, ''),
                        p_nombre_completo, p_cargo_oficial, NULLIF(p_abreviatura_titulo, ''),
                        COALESCE(NULLIF(p_firma_storage_disk, ''), 'public'), NULLIF(p_firma_file_path, ''),
                        COALESCE(p_orden_jerarquico, 1), 1, NOW(), NOW()
                    );
                ELSE
                    UPDATE cat_autoridades_firmantes
                    SET
                        curp_persona = NULLIF(p_curp_persona, ''),
                        nombre_completo = p_nombre_completo,
                        cargo_oficial = p_cargo_oficial,
                        abreviatura_titulo = NULLIF(p_abreviatura_titulo, ''),
                        firma_storage_disk = COALESCE(NULLIF(p_firma_storage_disk, ''), firma_storage_disk),
                        firma_file_path = COALESCE(NULLIF(p_firma_file_path, ''), firma_file_path),
                        orden_jerarquico = COALESCE(p_orden_jerarquico, orden_jerarquico),
                        activo = 1,
                        updated_at = NOW()
                    WHERE id = p_id;
                END IF;
            END
        ");
    }
};
