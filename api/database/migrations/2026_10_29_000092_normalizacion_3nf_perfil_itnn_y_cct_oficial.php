<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * PLA-082 · Normalización 3NF/BCNF de perfil_institucional_itnn, Homologación de CCT Oficial ITNN (18DIT0005W) y Cero JSON.
 *
 * 1. Homologación de clave oficial del plantel sede ITNN a 18DIT0005W.
 * 2. Estandarización geográfica mediante la dupla referencial (id_asentamiento, codigo_postal) hacia asentamientos
 *    y eliminación de columnas redundantes (estado, municipio, colonia_comunidad).
 * 3. Normalización relacional 1:N de Redes Sociales (cat_redes_sociales + perfil_redes_sociales).
 * 4. Normalización relacional 1:N de Contactos Telefónicos (cat_tipos_telefono + perfil_telefonos_contacto).
 * 5. Triggers de auditoría relacionales en bitacora_auditoria_sistema (sin JSON).
 * 6. Vistas y Stored Procedures desacoplados (Zero-Trust SP-Only).
 */
return new class extends Migration
{
    public function up(): void
    {
        // =====================================================================
        // PASO 1: Homologación CCT Oficial ITNN: 18DIT0002Z -> 18DIT0005W
        // =====================================================================
        $cctAnterior = '18DIT0002Z';
        $cctOficial = '18DIT0005W';

        // Si existe 18DIT0002Z en planteles_medio_superior y aún no existe 18DIT0005W, actualizar con cascada
        $existeAnterior = DB::table('planteles_medio_superior')->where('clave_plantel', $cctAnterior)->exists();
        $existeOficial = DB::table('planteles_medio_superior')->where('clave_plantel', $cctOficial)->exists();

        if ($existeAnterior && !$existeOficial) {
            DB::statement("UPDATE planteles_medio_superior SET clave_plantel = '{$cctOficial}' WHERE clave_plantel = '{$cctAnterior}'");
        } elseif (!$existeOficial) {
            DB::table('planteles_medio_superior')->insert([
                'clave_plantel' => $cctOficial,
                'codigo_subsistema' => 'TECNM',
                'nombre' => 'INSTITUTO TECNOLOGICO DEL NORTE DE NAYARIT',
                'nombre_corto' => 'ITNN',
                'codigo_postal' => '63400',
                'id_asentamiento' => '01XIV',
                'calle_y_numero' => 'Carretera Ruiz - San Pedro Km 3.5',
                'telefono_contacto' => '3192330440',
                'correo_contacto' => 'contacto@nortenayarit.tecnm.mx',
                'activo' => 1,
                'participa_evento' => 1,
                'tipo_sostenimiento' => 'PUBLICO',
            ]);
        }

        // Asegurar que planteles_configuracion y perfil_institucional_itnn tengan registro con 18DIT0005W
        if (Schema::hasTable('perfil_institucional_itnn')) {
            $perfilAnterior = DB::table('perfil_institucional_itnn')->where('clave_plantel', $cctAnterior)->first();
            $perfilOficial = DB::table('perfil_institucional_itnn')->where('clave_plantel', $cctOficial)->first();

            if ($perfilAnterior && !$perfilOficial) {
                DB::statement("UPDATE perfil_institucional_itnn SET clave_plantel = '{$cctOficial}', clave_institucional = '{$cctOficial}' WHERE clave_plantel = '{$cctAnterior}'");
            }
        }

        if (Schema::hasTable('planteles_configuracion')) {
            $cfgAnterior = DB::table('planteles_configuracion')->where('clave_plantel', $cctAnterior)->first();
            $cfgOficial = DB::table('planteles_configuracion')->where('clave_plantel', $cctOficial)->first();

            if ($cfgAnterior && !$cfgOficial) {
                DB::statement("UPDATE planteles_configuracion SET clave_plantel = '{$cctOficial}' WHERE clave_plantel = '{$cctAnterior}'");
            }
        }

        // =====================================================================
        // PASO 2: Catálogos Normalizados de Redes y Teléfonos (Cero ENUMs)
        // =====================================================================
        DB::statement("
            CREATE TABLE IF NOT EXISTS cat_redes_sociales (
                codigo_red_social VARCHAR(30) NOT NULL,
                nombre VARCHAR(60) NOT NULL,
                icono_svg TEXT NULL,
                activo TINYINT(1) NOT NULL DEFAULT 1,
                fecha_registro TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT pk_cat_redes_sociales PRIMARY KEY (codigo_red_social),
                CONSTRAINT uq_cat_redes_nombre UNIQUE (nombre)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        DB::statement("
            INSERT INTO cat_redes_sociales (codigo_red_social, nombre, icono_svg, activo) VALUES
                ('FACEBOOK',  'Facebook',   '<svg viewBox=\"0 0 24 24\" fill=\"currentColor\"><path d=\"M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z\"/></svg>', 1),
                ('X_TWITTER', 'X (Twitter)','<svg viewBox=\"0 0 24 24\" fill=\"currentColor\"><path d=\"M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z\"/></svg>', 1),
                ('INSTAGRAM', 'Instagram',  '<svg viewBox=\"0 0 24 24\" fill=\"currentColor\"><path d=\"M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z\"/></svg>', 1),
                ('YOUTUBE',   'YouTube',    '<svg viewBox=\"0 0 24 24\" fill=\"currentColor\"><path d=\"M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z\"/></svg>', 1),
                ('TIKTOK',    'TikTok',     '<svg viewBox=\"0 0 24 24\" fill=\"currentColor\"><path d=\"M12.525.02c1.31-.02 2.61-.01 3.91-.02.08 1.53.63 3.09 1.75 4.17 1.12 1.11 2.7 1.62 4.24 1.79v4.03c-1.44-.05-2.89-.35-4.2-.97-.57-.26-1.1-.59-1.62-.97v7.55c.02 1.83-.58 3.69-1.78 5.06-1.39 1.6-3.48 2.45-5.57 2.37-2.07-.06-4.08-1.01-5.38-2.61-1.38-1.66-1.89-3.95-1.42-6.07.45-2.06 1.86-3.83 3.78-4.69 1.57-.72 3.39-.81 5.02-.3v4.11c-.77-.3-1.64-.37-2.45-.17-.81.19-1.52.71-1.91 1.43-.45.81-.46 1.81-.08 2.64.38.83 1.19 1.4 2.1 1.48 1.05.08 2.1-.4 2.64-1.3.36-.61.47-1.34.46-2.05V.02z\"/></svg>', 1),
                ('LINKEDIN',  'LinkedIn',   '<svg viewBox=\"0 0 24 24\" fill=\"currentColor\"><path d=\"M19 0h-14c-2.761 0-5 2.239-5 5v14c0 2.761 2.239 5 5 5h14c2.762 0 5-2.239 5-5v-14c0-2.761-2.238-5-5-5zm-11 19h-3v-11h3v11zm-1.5-12.268c-.966 0-1.75-.79-1.75-1.764s.784-1.764 1.75-1.764 1.75.79 1.75 1.764-.783 1.764-1.75 1.764zm13.5 12.268h-3v-5.604c0-3.368-4-3.113-4 0v5.604h-3v-11h3v1.765c1.396-2.586 7-2.777 7 2.476v6.759z\"/></svg>', 1),
                ('GITHUB',    'GitHub',     '<svg viewBox=\"0 0 24 24\" fill=\"currentColor\"><path d=\"M12 0C5.37 0 0 5.37 0 12c0 5.31 3.435 9.795 8.205 11.385.6.105.825-.255.825-.57 0-.285-.015-1.23-.015-2.235-3.015.555-3.795-.735-4.035-1.41-.135-.345-.72-1.41-1.23-1.695-.42-.225-1.02-.78-.015-.795.945-.015 1.62.87 1.845 1.23 1.08 1.815 2.805 1.305 3.495.99.105-.78.42-1.305.765-1.605-2.67-.3-5.46-1.335-5.46-5.925 0-1.305.465-2.385 1.23-3.225-.12-.3-.54-1.53.12-3.18 0 0 1.005-.315 3.3 1.23.96-.27 1.98-.405 3-.405s2.04.135 3 .405c2.295-1.56 3.3-1.23 3.3-1.23.66 1.65.24 2.88.12 3.18.765.84 1.23 1.905 1.23 3.225 0 4.605-2.805 5.625-5.475 5.925.435.375.81 1.095.81 2.22 0 1.605-.015 2.895-.015 3.3 0 .315.225.69.825.57A12.02 12.02 0 0 0 24 12c0-6.63-5.37-12-12-12z\"/></svg>', 1)
            ON DUPLICATE KEY UPDATE nombre = VALUES(nombre)
        ");

        DB::statement("
            CREATE TABLE IF NOT EXISTS cat_tipos_telefono (
                codigo_tipo_telefono VARCHAR(30) NOT NULL,
                nombre VARCHAR(60) NOT NULL,
                descripcion VARCHAR(150) NULL,
                activo TINYINT(1) NOT NULL DEFAULT 1,
                fecha_registro TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT pk_cat_tipos_telefono PRIMARY KEY (codigo_tipo_telefono),
                CONSTRAINT uq_cat_tipos_tel_nombre UNIQUE (nombre)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        DB::statement("
            INSERT INTO cat_tipos_telefono (codigo_tipo_telefono, nombre, descripcion, activo) VALUES
                ('TEL_PRINCIPAL',  'Conmutador Principal',    'Línea general oficial del campus ITNN', 1),
                ('TEL_SECUNDARIO', 'Línea Directa Alterna',   'Línea administrativa secundaria', 1),
                ('TEL_SOPORTE',    'Mesa de Soporte / Ayuda', 'Línea de soporte técnico y registro', 1),
                ('TEL_DIRECCION',  'Oficina de Dirección',    'Despacho de la Dirección del Plantel', 1),
                ('WHATSAPP_INST',  'WhatsApp Institucional',  'Canal oficial de mensajería', 1)
            ON DUPLICATE KEY UPDATE nombre = VALUES(nombre)
        ");

        // =====================================================================
        // PASO 3: Tablas Relacionales de Detalle (1:N, Claves Compuestas, Cero JSON)
        // =====================================================================
        DB::statement("
            CREATE TABLE IF NOT EXISTS perfil_redes_sociales (
                clave_plantel CHAR(10) NOT NULL,
                codigo_red_social VARCHAR(30) NOT NULL,
                url_perfil VARCHAR(255) NOT NULL,
                usuario_handle VARCHAR(100) NULL,
                es_oficial TINYINT(1) NOT NULL DEFAULT 1,
                fecha_registro TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT pk_perfil_redes_sociales PRIMARY KEY (clave_plantel, codigo_red_social),
                CONSTRAINT fk_prs_perfil FOREIGN KEY (clave_plantel)
                    REFERENCES perfil_institucional_itnn (clave_plantel)
                    ON UPDATE CASCADE ON DELETE CASCADE,
                CONSTRAINT fk_prs_cat_red FOREIGN KEY (codigo_red_social)
                    REFERENCES cat_redes_sociales (codigo_red_social)
                    ON UPDATE CASCADE ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        DB::statement("
            CREATE TABLE IF NOT EXISTS perfil_telefonos_contacto (
                clave_plantel CHAR(10) NOT NULL,
                codigo_tipo_telefono VARCHAR(30) NOT NULL,
                numero VARCHAR(20) NOT NULL,
                extension VARCHAR(10) NULL,
                es_principal TINYINT(1) NOT NULL DEFAULT 0,
                fecha_registro TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT pk_perfil_telefonos PRIMARY KEY (clave_plantel, codigo_tipo_telefono, numero),
                CONSTRAINT fk_ptc_perfil FOREIGN KEY (clave_plantel)
                    REFERENCES perfil_institucional_itnn (clave_plantel)
                    ON UPDATE CASCADE ON DELETE CASCADE,
                CONSTRAINT fk_ptc_cat_tipo FOREIGN KEY (codigo_tipo_telefono)
                    REFERENCES cat_tipos_telefono (codigo_tipo_telefono)
                    ON UPDATE CASCADE ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // =====================================================================
        // PASO 4: Migración de Datos Existentes (Redes y Teléfonos a 1:N)
        // =====================================================================
        if (Schema::hasTable('perfil_institucional_itnn')) {
            $perfil = DB::table('perfil_institucional_itnn')->where('clave_plantel', $cctOficial)->first()
                ?? DB::table('perfil_institucional_itnn')->first();

            if ($perfil) {
                $cct = (string) $perfil->clave_plantel;

                // Migrar redes sociales si tienen valor y existen columnas
                $mapaRedes = [
                    'red_facebook'  => 'FACEBOOK',
                    'red_twitter_x' => 'X_TWITTER',
                    'red_instagram' => 'INSTAGRAM',
                    'red_youtube'   => 'YOUTUBE',
                    'red_tiktok'    => 'TIKTOK',
                ];

                foreach ($mapaRedes as $columna => $codigoRed) {
                    if (isset($perfil->$columna) && !empty($perfil->$columna)) {
                        DB::table('perfil_redes_sociales')->insertOrIgnore([
                            'clave_plantel' => $cct,
                            'codigo_red_social' => $codigoRed,
                            'url_perfil' => (string) $perfil->$columna,
                            'usuario_handle' => null,
                            'es_oficial' => 1,
                        ]);
                    }
                }

                // Migrar teléfonos si tienen valor
                if (isset($perfil->telefono_principal) && !empty($perfil->telefono_principal)) {
                    DB::table('perfil_telefonos_contacto')->insertOrIgnore([
                        'clave_plantel' => $cct,
                        'codigo_tipo_telefono' => 'TEL_PRINCIPAL',
                        'numero' => (string) $perfil->telefono_principal,
                        'extension' => $perfil->extension_telefonica ?? null,
                        'es_principal' => 1,
                    ]);
                }

                if (isset($perfil->telefono_secundario) && !empty($perfil->telefono_secundario)) {
                    DB::table('perfil_telefonos_contacto')->insertOrIgnore([
                        'clave_plantel' => $cct,
                        'codigo_tipo_telefono' => 'TEL_SECUNDARIO',
                        'numero' => (string) $perfil->telefono_secundario,
                        'extension' => null,
                        'es_principal' => 0,
                    ]);
                }

                if (isset($perfil->telefono_soporte) && !empty($perfil->telefono_soporte)) {
                    DB::table('perfil_telefonos_contacto')->insertOrIgnore([
                        'clave_plantel' => $cct,
                        'codigo_tipo_telefono' => 'TEL_SOPORTE',
                        'numero' => (string) $perfil->telefono_soporte,
                        'extension' => null,
                        'es_principal' => 0,
                    ]);
                }
            }
        }

        // =====================================================================
        // PASO 5: Eliminación de Columnas Redundantes en perfil_institucional_itnn (3NF/BCNF)
        // =====================================================================
        // Antes de alterar columnas, asegurar que la vista que las consume sea redefinida
        DB::unprepared('DROP VIEW IF EXISTS vw_perfil_institucional_completo');

        Schema::table('perfil_institucional_itnn', function ($table) {
            $columnasGeograficas = ['estado', 'municipio', 'colonia_comunidad'];
            foreach ($columnasGeograficas as $col) {
                if (Schema::hasColumn('perfil_institucional_itnn', $col)) {
                    $table->dropColumn($col);
                }
            }

            $columnasRedes = ['red_facebook', 'red_twitter_x', 'red_instagram', 'red_youtube', 'red_tiktok', 'red_otros'];
            foreach ($columnasRedes as $col) {
                if (Schema::hasColumn('perfil_institucional_itnn', $col)) {
                    $table->dropColumn($col);
                }
            }

            $columnasTelefonos = ['telefono_principal', 'extension_telefonica', 'telefono_secundario', 'telefono_soporte', 'director_telefono', 'director_extension'];
            foreach ($columnasTelefonos as $col) {
                if (Schema::hasColumn('perfil_institucional_itnn', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        // =====================================================================
        // PASO 6: Recreación de Vistas SQL Relacionales Puras (Cero JSON)
        // =====================================================================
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
                p.correo_soporte,
                p.calle,
                p.numero_exterior,
                p.numero_interior,
                p.referencia_direccion,
                p.latitud,
                p.longitud,
                p.codigo_postal,
                p.id_asentamiento,
                
                -- Resolución Geográfica 3NF desde vista_consulta_codigo_postal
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
                p.director_fecha_inicio,
                p.director_fecha_fin,
                p.director_ruta_fotografia,
                p.cve_estatus_cargo,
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

        DB::unprepared("
            CREATE OR REPLACE VIEW vw_perfil_redes_sociales_detalle AS
            SELECT 
                prs.clave_plantel,
                prs.codigo_red_social,
                crs.nombre AS nombre_red_social,
                prs.url_perfil,
                prs.usuario_handle,
                prs.es_oficial,
                crs.icono_svg,
                prs.fecha_registro
            FROM perfil_redes_sociales prs
            JOIN cat_redes_sociales crs ON crs.codigo_red_social = prs.codigo_red_social
            WHERE crs.activo = 1
        ");

        DB::unprepared("
            CREATE OR REPLACE VIEW vw_perfil_telefonos_detalle AS
            SELECT 
                ptc.clave_plantel,
                ptc.codigo_tipo_telefono,
                ctt.nombre AS tipo_telefono,
                ptc.numero,
                ptc.extension,
                ptc.es_principal,
                ptc.fecha_registro
            FROM perfil_telefonos_contacto ptc
            JOIN cat_tipos_telefono ctt ON ctt.codigo_tipo_telefono = ptc.codigo_tipo_telefono
            WHERE ctt.activo = 1
        ");

        // =====================================================================
        // PASO 7: Triggers de Auditoría Relacionales en bitacora_auditoria_sistema
        // =====================================================================
        DB::unprepared('DROP TRIGGER IF EXISTS trg_perfil_itnn_after_update');
        DB::unprepared("
            CREATE TRIGGER trg_perfil_itnn_after_update
            AFTER UPDATE ON perfil_institucional_itnn
            FOR EACH ROW
            BEGIN
                DECLARE v_folio CHAR(36);
                DECLARE v_hash CHAR(64);
                DECLARE v_tipo_op VARCHAR(30);
                DECLARE v_descripcion TEXT;

                SET v_folio = UUID();

                IF OLD.clave_plantel <> NEW.clave_plantel THEN
                    SET v_tipo_op = 'ACTUALIZAR_PK';
                    SET v_descripcion = CONCAT(
                        'Actualización de Clave Primaria Oficial ITNN. Anterior: [', OLD.clave_plantel, 
                        '] -> Nueva: [', NEW.clave_plantel, ']. Propagada en cascada a redes y contactos.'
                    );
                ELSE
                    SET v_tipo_op = 'ACTUALIZAR';
                    SET v_descripcion = CONCAT(
                        'Actualización de perfil institucional ITNN [', NEW.clave_plantel, ']. ',
                        'Nombre: ', NEW.nombre_oficial, 
                        ' | Titular: ', NEW.director_nombre, 
                        ' | Correo: ', NEW.correo_institucional,
                        ' | CP: ', NEW.codigo_postal, 
                        ' | Asentamiento: ', NEW.id_asentamiento
                    );
                END IF;

                SET v_hash = SHA2(CONCAT(v_folio, '|perfil_institucional_itnn|', v_tipo_op, '|', NOW(6)), 256);

                INSERT INTO bitacora_auditoria_sistema (
                    folio_auditoria,
                    hash_evento,
                    nombre_tabla,
                    tipo_operacion,
                    clave_primaria_anterior,
                    clave_primaria_nueva,
                    descripcion_evento,
                    usuario_bd,
                    ip_cliente,
                    fecha_hora
                ) VALUES (
                    v_folio,
                    v_hash,
                    'perfil_institucional_itnn',
                    v_tipo_op,
                    OLD.clave_plantel,
                    NEW.clave_plantel,
                    v_descripcion,
                    CURRENT_USER(),
                    COALESCE(@ip_auditoria, '127.0.0.1'),
                    NOW(6)
                );
            END
        ");

        DB::unprepared('DROP TRIGGER IF EXISTS trg_perfil_itnn_after_delete');
        DB::unprepared("
            CREATE TRIGGER trg_perfil_itnn_after_delete
            AFTER DELETE ON perfil_institucional_itnn
            FOR EACH ROW
            BEGIN
                DECLARE v_folio CHAR(36);
                DECLARE v_hash CHAR(64);
                DECLARE v_descripcion TEXT;

                SET v_folio = UUID();
                SET v_descripcion = CONCAT(
                    'Eliminación física del perfil institucional [', OLD.clave_plantel, ']. ',
                    'Institución: ', OLD.nombre_oficial, 
                    ' | Domicilio: ', OLD.calle, ' ', OLD.numero_exterior, 
                    ' | CP: ', OLD.codigo_postal, 
                    ' | Titular: ', OLD.director_nombre,
                    ' | Cascadas ON DELETE eliminaron automáticamente sus redes y teléfonos.'
                );

                SET v_hash = SHA2(CONCAT(v_folio, '|perfil_institucional_itnn|ELIMINAR|', NOW(6)), 256);

                INSERT INTO bitacora_auditoria_sistema (
                    folio_auditoria,
                    hash_evento,
                    nombre_tabla,
                    tipo_operacion,
                    clave_primaria_anterior,
                    clave_primaria_nueva,
                    descripcion_evento,
                    usuario_bd,
                    ip_cliente,
                    fecha_hora
                ) VALUES (
                    v_folio,
                    v_hash,
                    'perfil_institucional_itnn',
                    'ELIMINAR',
                    OLD.clave_plantel,
                    NULL,
                    v_descripcion,
                    CURRENT_USER(),
                    COALESCE(@ip_auditoria, '127.0.0.1'),
                    NOW(6)
                );
            END
        ");

        // =====================================================================
        // PASO 8: Stored Procedures Zero-Trust (SP-Only, Cero JSON)
        // =====================================================================
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_obtener_redes_sociales_plantel');
        DB::unprepared("
            CREATE PROCEDURE sp_obtener_redes_sociales_plantel(
                IN p_clave_plantel VARCHAR(10)
            )
            BEGIN
                SELECT * FROM vw_perfil_redes_sociales_detalle
                WHERE clave_plantel = p_clave_plantel
                ORDER BY nombre_red_social ASC;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_obtener_telefonos_plantel');
        DB::unprepared("
            CREATE PROCEDURE sp_obtener_telefonos_plantel(
                IN p_clave_plantel VARCHAR(10)
            )
            BEGIN
                SELECT * FROM vw_perfil_telefonos_detalle
                WHERE clave_plantel = p_clave_plantel
                ORDER BY es_principal DESC, tipo_telefono ASC;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_guardar_red_social_plantel');
        DB::unprepared("
            CREATE PROCEDURE sp_guardar_red_social_plantel(
                IN p_clave_plantel VARCHAR(10),
                IN p_codigo_red_social VARCHAR(30),
                IN p_url_perfil VARCHAR(255),
                IN p_usuario_handle VARCHAR(100),
                IN p_es_oficial TINYINT(1)
            )
            BEGIN
                INSERT INTO perfil_redes_sociales (
                    clave_plantel, codigo_red_social, url_perfil, usuario_handle, es_oficial, fecha_registro
                ) VALUES (
                    p_clave_plantel, p_codigo_red_social, p_url_perfil, p_usuario_handle, COALESCE(p_es_oficial, 1), NOW()
                ) ON DUPLICATE KEY UPDATE
                    url_perfil = VALUES(url_perfil),
                    usuario_handle = VALUES(usuario_handle),
                    es_oficial = VALUES(es_oficial);

                SELECT * FROM vw_perfil_redes_sociales_detalle
                WHERE clave_plantel = p_clave_plantel AND codigo_red_social = p_codigo_red_social;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_eliminar_red_social_plantel');
        DB::unprepared("
            CREATE PROCEDURE sp_eliminar_red_social_plantel(
                IN p_clave_plantel VARCHAR(10),
                IN p_codigo_red_social VARCHAR(30)
            )
            BEGIN
                DELETE FROM perfil_redes_sociales
                WHERE clave_plantel = p_clave_plantel AND codigo_red_social = p_codigo_red_social;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_guardar_telefono_plantel');
        DB::unprepared("
            CREATE PROCEDURE sp_guardar_telefono_plantel(
                IN p_clave_plantel VARCHAR(10),
                IN p_codigo_tipo_telefono VARCHAR(30),
                IN p_numero VARCHAR(20),
                IN p_extension VARCHAR(10),
                IN p_es_principal TINYINT(1)
            )
            BEGIN
                IF p_es_principal = 1 THEN
                    UPDATE perfil_telefonos_contacto
                    SET es_principal = 0
                    WHERE clave_plantel = p_clave_plantel;
                END IF;

                INSERT INTO perfil_telefonos_contacto (
                    clave_plantel, codigo_tipo_telefono, numero, extension, es_principal, fecha_registro
                ) VALUES (
                    p_clave_plantel, p_codigo_tipo_telefono, p_numero, p_extension, COALESCE(p_es_principal, 0), NOW()
                ) ON DUPLICATE KEY UPDATE
                    extension = VALUES(extension),
                    es_principal = VALUES(es_principal);

                SELECT * FROM vw_perfil_telefonos_detalle
                WHERE clave_plantel = p_clave_plantel AND codigo_tipo_telefono = p_codigo_tipo_telefono AND numero = p_numero;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_eliminar_telefono_plantel');
        DB::unprepared("
            CREATE PROCEDURE sp_eliminar_telefono_plantel(
                IN p_clave_plantel VARCHAR(10),
                IN p_codigo_tipo_telefono VARCHAR(30),
                IN p_numero VARCHAR(20)
            )
            BEGIN
                DELETE FROM perfil_telefonos_contacto
                WHERE clave_plantel = p_clave_plantel 
                  AND codigo_tipo_telefono = p_codigo_tipo_telefono 
                  AND numero = p_numero;
            END
        ");
    }

    public function down(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_eliminar_telefono_plantel');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_guardar_telefono_plantel');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_eliminar_red_social_plantel');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_guardar_red_social_plantel');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_obtener_telefonos_plantel');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_obtener_redes_sociales_plantel');

        DB::unprepared('DROP TRIGGER IF EXISTS trg_perfil_itnn_after_delete');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_perfil_itnn_after_update');

        DB::unprepared('DROP VIEW IF EXISTS vw_perfil_telefonos_detalle');
        DB::unprepared('DROP VIEW IF EXISTS vw_perfil_redes_sociales_detalle');

        Schema::dropIfExists('perfil_telefonos_contacto');
        Schema::dropIfExists('perfil_redes_sociales');
        Schema::dropIfExists('cat_tipos_telefono');
        Schema::dropIfExists('cat_redes_sociales');
    }
};
