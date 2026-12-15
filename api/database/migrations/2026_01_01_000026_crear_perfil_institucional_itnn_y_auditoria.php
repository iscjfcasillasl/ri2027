<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // =========================================================================
        // 1. CATÁLOGOS NORMALIZADOS (5NF - Erradicación Estricta de ENUMs)
        // =========================================================================

        // A. Catálogo de Estatus de Perfil Institucional
        if (!Schema::hasTable('cat_estatus_perfil')) {
            Schema::create('cat_estatus_perfil', function (Blueprint $table) {
                $table->string('cve_estatus_perfil', 20)->primary()->comment('PK Natural: ACTIVO, INACTIVO, BORRADOR, SUSPENDIDO');
                $table->string('nombre_estatus', 60)->comment('Nombre descriptivo del estatus');
                $table->unsignedTinyInteger('es_activo')->default(1);
            });

            DB::table('cat_estatus_perfil')->insertOrIgnore([
                ['cve_estatus_perfil' => 'ACTIVO',     'nombre_estatus' => 'Perfil Institucional Activo y Oficial', 'es_activo' => 1],
                ['cve_estatus_perfil' => 'INACTIVO',   'nombre_estatus' => 'Perfil Institucional Desactivado',      'es_activo' => 1],
                ['cve_estatus_perfil' => 'BORRADOR',   'nombre_estatus' => 'Perfil en Edición / Borrador',         'es_activo' => 1],
                ['cve_estatus_perfil' => 'SUSPENDIDO', 'nombre_estatus' => 'Perfil Temporalmente Suspendido',      'es_activo' => 1],
            ]);
        }

        // B. Catálogo de Tipos de Medios Institucionales
        if (!Schema::hasTable('cat_tipos_medio_institucional')) {
            Schema::create('cat_tipos_medio_institucional', function (Blueprint $table) {
                $table->string('cve_tipo_medio', 25)->primary()->comment('PK Natural: LOGO_PRINCIPAL, ISOTIPO, etc.');
                $table->string('nombre_tipo', 60)->comment('Nombre descriptivo del medio');
                $table->unsignedTinyInteger('es_activo')->default(1);
            });

            DB::table('cat_tipos_medio_institucional')->insertOrIgnore([
                ['cve_tipo_medio' => 'LOGO_PRINCIPAL',  'nombre_tipo' => 'Logotipo Principal Oficial',       'es_activo' => 1],
                ['cve_tipo_medio' => 'ISOTIPO',         'nombre_tipo' => 'Isotipo o Escudo Institucional',   'es_activo' => 1],
                ['cve_tipo_medio' => 'LOGO_SECUNDARIO', 'nombre_tipo' => 'Logotipo Secundario / Monocromo', 'es_activo' => 1],
                ['cve_tipo_medio' => 'BANNER',          'nombre_tipo' => 'Banner o Portada Institucional',   'es_activo' => 1],
                ['cve_tipo_medio' => 'FAVICON',         'nombre_tipo' => 'Icono Favicon de Navegador',       'es_activo' => 1],
                ['cve_tipo_medio' => 'FOTO_DIRECTOR',   'nombre_tipo' => 'Fotografía Oficial de Dirección',  'es_activo' => 1],
                ['cve_tipo_medio' => 'OTRO',            'nombre_tipo' => 'Activo Digital Complementario',    'es_activo' => 1],
            ]);
        }

        // C. Catálogo de Estatus de Cargo de Dirección
        if (!Schema::hasTable('cat_estatus_cargo_director')) {
            Schema::create('cat_estatus_cargo_director', function (Blueprint $table) {
                $table->string('cve_estatus_cargo', 20)->primary()->comment('PK Natural: ACTIVO, INACTIVO, LICENCIA');
                $table->string('nombre_estatus', 60);
                $table->unsignedTinyInteger('es_activo')->default(1);
            });

            DB::table('cat_estatus_cargo_director')->insertOrIgnore([
                ['cve_estatus_cargo' => 'ACTIVO',   'nombre_estatus' => 'En Funciones Oficiales', 'es_activo' => 1],
                ['cve_estatus_cargo' => 'INACTIVO', 'nombre_estatus' => 'Gestión Concluida',      'es_activo' => 1],
                ['cve_estatus_cargo' => 'LICENCIA', 'nombre_estatus' => 'En Periodo de Licencia', 'es_activo' => 1],
            ]);
        }

        // =========================================================================
        // 2. TABLA PRINCIPAL: perfil_institucional_itnn (5NF, Sin Autoincrementales)
        // PK Natural: clave_plantel CHAR(10) ('18DIT0002Z')
        // =========================================================================
        if (!Schema::hasTable('perfil_institucional_itnn')) {
            Schema::create('perfil_institucional_itnn', function (Blueprint $table) {
                // Clave Primaria Natural
                $table->char('clave_plantel', 10)->primary()->comment('PK Natural institucional: 18DIT0002Z');

                // A. Identidad Institucional
                $table->string('nombre_oficial', 200)->comment('Ej. Tecnológico Nacional de México - ITNN');
                $table->string('nombre_corto', 50)->comment('Ej. ITNN');
                $table->string('subsistema', 100)->default('TecNM');
                $table->string('tipo_institucion', 80)->default('Educación Superior');
                $table->string('lema', 255)->comment('Lema institucional oficial');
                $table->string('eslogan_campana', 150)->nullable()->comment('Ej. Somos Iguanas');
                $table->string('rfc_institucional', 15)->nullable();
                $table->string('clave_institucional', 30)->nullable();
                $table->string('descripcion', 500)->nullable();

                // B. Imagen Institucional
                $table->string('ruta_logo_principal', 255);
                $table->string('ruta_isotipo', 255)->nullable();
                $table->string('ruta_logo_secundario', 255)->nullable();
                $table->string('ruta_banner_portada', 255)->nullable();
                $table->string('ruta_favicon', 255)->nullable();

                // C. Contacto Institucional
                $table->string('sitio_web', 255);
                $table->string('correo_institucional', 120);
                $table->string('telefono_principal', 20);
                $table->string('extension_telefonica', 10)->nullable();
                $table->string('telefono_secundario', 20)->nullable();
                $table->string('telefono_soporte', 20)->nullable();
                $table->string('correo_soporte', 120)->nullable();

                // D. Dirección Oficial
                $table->string('calle', 150);
                $table->string('numero_exterior', 20);
                $table->string('numero_interior', 20)->nullable();
                $table->string('colonia_comunidad', 120);
                $table->string('municipio', 80);
                $table->string('estado', 80);
                $table->char('codigo_postal', 5);
                $table->string('referencia_direccion', 255)->nullable();
                $table->decimal('latitud', 10, 7)->nullable();
                $table->decimal('longitud', 10, 7)->nullable();

                // E. Dirección Actual del Plantel
                $table->string('director_nombre', 150);
                $table->string('director_cargo', 150)->default('Director(a) del Instituto Tecnológico del Norte de Nayarit');
                $table->string('director_correo', 120);
                $table->string('director_telefono', 20)->nullable();
                $table->string('director_extension', 10)->nullable();
                $table->date('director_fecha_inicio')->nullable();
                $table->date('director_fecha_fin')->nullable();
                $table->string('director_ruta_fotografia', 255)->nullable();
                $table->string('cve_estatus_cargo', 20)->default('ACTIVO');

                // F. Redes Sociales y Canales Oficiales
                $table->string('red_facebook', 255)->nullable();
                $table->string('red_twitter_x', 255)->nullable();
                $table->string('red_instagram', 255)->nullable();
                $table->string('red_youtube', 255)->nullable();
                $table->string('red_tiktok', 255)->nullable();
                $table->string('red_otros', 255)->nullable();

                // Metadatos y Auditoría
                $table->string('cve_estatus_perfil', 20)->default('ACTIVO');
                $table->char('curp_creador', 18)->nullable();
                $table->char('curp_actualizador', 18)->nullable();
                $table->char('curp_aprobador', 18)->nullable();
                $table->timestamp('fecha_aprobacion')->nullable();
                $table->timestamps();

                // Índices
                $table->index('cve_estatus_perfil', 'idx_perfil_itnn_estatus');
                $table->index('nombre_corto', 'idx_perfil_itnn_nombre_corto');
                $table->index('nombre_oficial', 'idx_perfil_itnn_nombre_oficial');
                $table->index('curp_creador', 'idx_perfil_itnn_creador');
                $table->index('curp_actualizador', 'idx_perfil_itnn_actualizador');

                // Llaves Foráneas
                $table->foreign('cve_estatus_perfil', 'fk_perfil_itnn_estatus')
                    ->references('cve_estatus_perfil')
                    ->on('cat_estatus_perfil')
                    ->onUpdate('cascade')
                    ->onDelete('restrict');

                $table->foreign('cve_estatus_cargo', 'fk_perfil_itnn_cargo_dir')
                    ->references('cve_estatus_cargo')
                    ->on('cat_estatus_cargo_director')
                    ->onUpdate('cascade')
                    ->onDelete('restrict');
            });
        }

        // =========================================================================
        // 3. TABLA SECUNDARIA DE MEDIOS: medios_institucionales (PK UUID)
        // =========================================================================
        if (!Schema::hasTable('medios_institucionales')) {
            Schema::create('medios_institucionales', function (Blueprint $table) {
                $table->char('id_medio', 36)->primary()->comment('PK UUID');
                $table->char('clave_plantel', 10);
                $table->string('cve_tipo_medio', 25);
                $table->string('nombre_archivo', 255);
                $table->string('ruta_archivo', 255);
                $table->string('tipo_mime', 100);
                $table->unsignedInteger('peso_bytes');
                $table->string('texto_alternativo', 255)->nullable();
                $table->unsignedTinyInteger('es_principal')->default(0);
                $table->string('cve_estatus_perfil', 20)->default('ACTIVO');
                $table->char('curp_creador', 18)->nullable();
                $table->timestamps();

                $table->index('clave_plantel', 'idx_medios_itnn_plantel');
                $table->index('cve_tipo_medio', 'idx_medios_itnn_tipo');

                $table->foreign('clave_plantel', 'fk_medios_itnn_plantel')
                    ->references('clave_plantel')
                    ->on('perfil_institucional_itnn')
                    ->onUpdate('cascade')
                    ->onDelete('cascade');

                $table->foreign('cve_tipo_medio', 'fk_medios_itnn_tipo')
                    ->references('cve_tipo_medio')
                    ->on('cat_tipos_medio_institucional')
                    ->onUpdate('cascade')
                    ->onDelete('restrict');
            });
        }

        // =========================================================================
        // 4. TABLA DE AUDITORÍA: auditoria_perfil_institucional (PK UUID)
        // =========================================================================
        if (!Schema::hasTable('auditoria_perfil_institucional')) {
            Schema::create('auditoria_perfil_institucional', function (Blueprint $table) {
                $table->char('id_auditoria', 36)->primary()->comment('PK UUID');
                $table->char('clave_plantel', 10);
                $table->char('curp_usuario', 18)->nullable();
                $table->string('accion', 50)->comment('CREAR, ACTUALIZAR, SUBIR_MEDIO, etc.');
                $table->string('campo_modificado', 100)->nullable();
                $table->text('valor_anterior')->nullable();
                $table->text('valor_nuevo')->nullable();
                $table->string('direccion_ip', 45)->nullable();
                $table->string('agente_usuario', 255)->nullable();
                $table->timestamp('fecha_cambio')->useCurrent();

                $table->index(['clave_plantel', 'fecha_cambio'], 'idx_audit_perfil_plantel_fecha');
                $table->index('curp_usuario', 'idx_audit_perfil_usuario');
            });
        }

        // =========================================================================
        // 5. REGISTRO INICIAL OFICIAL DEL ITNN (18DIT0002Z)
        // =========================================================================
        DB::table('perfil_institucional_itnn')->insertOrIgnore([
            'clave_plantel'            => '18DIT0002Z',
            'nombre_oficial'           => 'Tecnológico Nacional de México - Instituto Tecnológico del Norte de Nayarit',
            'nombre_corto'             => 'ITNN',
            'subsistema'               => 'TecNM',
            'tipo_institucion'         => 'Educación Superior',
            'lema'                     => 'Ciencia, Tecnología e Innovación para el Desarrollo',
            'eslogan_campana'          => 'Somos Iguanas · Reto Iguana 2027',
            'rfc_institucional'        => 'ITN1009087H5',
            'clave_institucional'      => '18DIT0002Z',
            'descripcion'              => 'Institución de educación superior tecnológica de excelencia, promotora de vocaciones científicas e ingenieriles en el norte de Nayarit.',
            'ruta_logo_principal'      => 'images/logos/logo_itnn.png',
            'ruta_isotipo'             => 'images/logos/logo-reto-iguana.png',
            'ruta_logo_secundario'     => 'images/logos/logo_itnn.png',
            'ruta_banner_portada'      => 'img/banner_convocatoria_reto_iguana_2027.png',
            'ruta_favicon'             => 'favicon.ico',
            'sitio_web'                => 'https://nortenayarit.tecnm.mx',
            'correo_institucional'     => 'contacto@nortenayarit.tecnm.mx',
            'telefono_principal'       => '3192330440',
            'extension_telefonica'     => '101',
            'telefono_secundario'      => '3192330441',
            'telefono_soporte'         => '3192330440',
            'correo_soporte'           => 'soporte.retoiguana@nortenayarit.tecnm.mx',
            'calle'                    => 'Carretera Ruiz - San Pedro',
            'numero_exterior'          => 'Km 3.5',
            'numero_interior'          => 'S/N',
            'colonia_comunidad'        => 'El Venado',
            'municipio'                => 'Ruiz',
            'estado'                   => 'Nayarit',
            'codigo_postal'            => '63400',
            'referencia_direccion'     => 'Frente al entronque San Pedro Lagunillas, campus ITNN',
            'latitud'                  => 21.9542000,
            'longitud'                 => -105.1438000,
            'director_nombre'          => 'Dirección Institucional ITNN',
            'director_cargo'           => 'Director(a) del Instituto Tecnológico del Norte de Nayarit',
            'director_correo'          => 'direccion@nortenayarit.tecnm.mx',
            'director_telefono'        => '3192330440',
            'director_extension'       => '102',
            'director_fecha_inicio'    => '2024-01-01',
            'director_ruta_fotografia' => null,
            'cve_estatus_cargo'        => 'ACTIVO',
            'red_facebook'             => 'https://www.facebook.com/ITNorteNayarit',
            'red_twitter_x'            => 'https://twitter.com/ITNorteNayarit',
            'red_instagram'            => 'https://www.instagram.com/itnortenayarit',
            'red_youtube'              => 'https://www.youtube.com/@ITNorteNayarit',
            'red_tiktok'               => 'https://www.tiktok.com/@itnortenayarit',
            'red_otros'                => null,
            'cve_estatus_perfil'       => 'ACTIVO',
            'curp_creador'             => null,
            'curp_actualizador'        => null,
            'created_at'               => now(),
            'updated_at'               => now(),
        ]);

        // =========================================================================
        // 6. VISTAS SQL (Compatibilidad en Inglés y Vistas de Dominio Seguro)
        // =========================================================================

        // Vista de compatibilidad en inglés: institution_profiles
        DB::statement("
            CREATE OR REPLACE VIEW institution_profiles AS
            SELECT 
                clave_plantel AS id,
                nombre_oficial AS official_name,
                nombre_corto AS short_name,
                tipo_institucion AS institution_type,
                subsistema AS subsistema,
                lema AS motto,
                eslogan_campana AS campaign_slogan,
                descripcion AS description,
                sitio_web AS website,
                correo_institucional AS institutional_email,
                telefono_principal AS main_phone,
                extension_telefonica AS phone_extension,
                telefono_secundario AS secondary_phone,
                telefono_soporte AS support_phone,
                correo_soporte AS support_email,
                calle AS address_street,
                numero_exterior AS address_ext_number,
                numero_interior AS address_int_number,
                colonia_comunidad AS neighborhood,
                municipio AS municipality,
                estado AS state,
                codigo_postal AS postal_code,
                referencia_direccion AS address_reference,
                latitud AS latitude,
                longitud AS longitude,
                ruta_logo_principal AS main_logo_path,
                ruta_isotipo AS isotipo_path,
                ruta_logo_secundario AS secondary_logo_path,
                ruta_banner_portada AS banner_path,
                ruta_favicon AS favicon_path,
                director_nombre AS director_name,
                director_cargo AS director_position,
                director_correo AS director_email,
                director_telefono AS director_phone,
                director_ruta_fotografia AS director_photo_path,
                director_fecha_inicio AS director_start_date,
                director_fecha_fin AS director_end_date,
                cve_estatus_cargo AS director_status,
                cve_estatus_perfil AS status,
                curp_creador AS created_by,
                curp_actualizador AS updated_by,
                curp_aprobador AS approved_by,
                fecha_aprobacion AS approved_at,
                created_at,
                updated_at
            FROM perfil_institucional_itnn;
        ");

        // Vista de compatibilidad en inglés: institution_media
        DB::statement("
            CREATE OR REPLACE VIEW institution_media AS
            SELECT 
                id_medio AS id,
                clave_plantel AS institution_profile_id,
                cve_tipo_medio AS media_type,
                nombre_archivo AS file_name,
                ruta_archivo AS file_path,
                tipo_mime AS mime_type,
                peso_bytes AS file_size,
                texto_alternativo AS alt_text,
                es_principal AS is_primary,
                cve_estatus_perfil AS status,
                curp_creador AS created_by,
                created_at,
                updated_at
            FROM medios_institucionales;
        ");

        // Vista de compatibilidad en inglés: institution_profile_audits
        DB::statement("
            CREATE OR REPLACE VIEW institution_profile_audits AS
            SELECT 
                id_auditoria AS id,
                clave_plantel AS institution_profile_id,
                curp_usuario AS user_id,
                accion AS action,
                campo_modificado AS field_changed,
                valor_anterior AS old_value,
                valor_nuevo AS new_value,
                direccion_ip AS ip_address,
                agente_usuario AS user_agent,
                fecha_cambio AS created_at
            FROM auditoria_perfil_institucional;
        ");

        // Vista Detallada de Dominio: vw_perfil_institucional_completo
        DB::statement("
            CREATE OR REPLACE VIEW vw_perfil_institucional_completo AS
            SELECT 
                p.*,
                cep.nombre_estatus AS estatus_perfil_descripcion,
                ecd.nombre_estatus AS estatus_cargo_descripcion
            FROM perfil_institucional_itnn p
            INNER JOIN cat_estatus_perfil cep ON p.cve_estatus_perfil = cep.cve_estatus_perfil
            INNER JOIN cat_estatus_cargo_director ecd ON p.cve_estatus_cargo = ecd.cve_estatus_cargo;
        ");

        // Vista Pública Sanitizada: vw_perfil_institucional_publico (Sin datos sensibles)
        DB::statement("
            CREATE OR REPLACE VIEW vw_perfil_institucional_publico AS
            SELECT 
                clave_plantel,
                nombre_oficial,
                nombre_corto,
                subsistema,
                tipo_institucion,
                lema,
                eslogan_campana,
                descripcion,
                sitio_web,
                correo_institucional,
                telefono_principal,
                calle,
                numero_exterior,
                colonia_comunidad,
                municipio,
                estado,
                codigo_postal,
                ruta_logo_principal,
                ruta_isotipo,
                ruta_logo_secundario,
                ruta_banner_portada,
                ruta_favicon,
                director_nombre,
                director_cargo,
                red_facebook,
                red_twitter_x,
                red_instagram,
                red_youtube,
                red_tiktok,
                cve_estatus_perfil
            FROM perfil_institucional_itnn
            WHERE cve_estatus_perfil = 'ACTIVO';
        ");

        // =========================================================================
        // 7. PROCEDIMIENTOS ALMACENADOS (Zero-Trust Data Access Layer)
        // =========================================================================

        // A. sp_obtener_perfil_institucional (Interno / Administrativo)
        DB::unprepared("
            DROP PROCEDURE IF EXISTS sp_obtener_perfil_institucional;
            CREATE PROCEDURE sp_obtener_perfil_institucional(
                IN p_clave_plantel VARCHAR(10)
            )
            BEGIN
                SELECT * FROM vw_perfil_institucional_completo
                WHERE clave_plantel = p_clave_plantel
                LIMIT 1;
            END;
        ");

        // B. sp_get_institution_profile (Sinónimo en inglés)
        DB::unprepared("
            DROP PROCEDURE IF EXISTS sp_get_institution_profile;
            CREATE PROCEDURE sp_get_institution_profile(
                IN p_institution_id VARCHAR(10)
            )
            BEGIN
                SELECT * FROM institution_profiles
                WHERE id = p_institution_id
                LIMIT 1;
            END;
        ");

        // C. sp_obtener_perfil_institucional_publico / sp_get_public_institution_profile
        DB::unprepared("
            DROP PROCEDURE IF EXISTS sp_obtener_perfil_institucional_publico;
            CREATE PROCEDURE sp_obtener_perfil_institucional_publico(
                IN p_clave_plantel VARCHAR(10)
            )
            BEGIN
                SELECT * FROM vw_perfil_institucional_publico
                WHERE clave_plantel = p_clave_plantel
                LIMIT 1;
            END;
        ");

        DB::unprepared("
            DROP PROCEDURE IF EXISTS sp_get_public_institution_profile;
            CREATE PROCEDURE sp_get_public_institution_profile(
                IN p_institution_id VARCHAR(10)
            )
            BEGIN
                SELECT * FROM vw_perfil_institucional_publico
                WHERE clave_plantel = p_institution_id
                LIMIT 1;
            END;
        ");

        // D. sp_guardar_perfil_institucional (Upsert y sincronización con planteles_configuracion)
        DB::unprepared("
            DROP PROCEDURE IF EXISTS sp_guardar_perfil_institucional;
            CREATE PROCEDURE sp_guardar_perfil_institucional(
                IN p_clave_plantel VARCHAR(10),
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
                IN p_codigo_postal CHAR(5),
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
                        telefono_principal       = p_telefono_principal,
                        extension_telefonica     = p_extension_telefonica,
                        telefono_secundario      = p_telefono_secundario,
                        telefono_soporte         = p_telefono_soporte,
                        correo_soporte           = p_correo_soporte,
                        calle                    = p_calle,
                        numero_exterior          = p_numero_exterior,
                        numero_interior          = p_numero_interior,
                        colonia_comunidad        = p_colonia_comunidad,
                        municipio                = p_municipio,
                        estado                   = p_estado,
                        codigo_postal            = p_codigo_postal,
                        referencia_direccion     = p_referencia_direccion,
                        latitud                  = p_latitud,
                        longitud                 = p_longitud,
                        ruta_logo_principal      = COALESCE(p_ruta_logo_principal, ruta_logo_principal),
                        ruta_isotipo             = COALESCE(p_ruta_isotipo, ruta_isotipo),
                        ruta_logo_secundario     = COALESCE(p_ruta_logo_secundario, ruta_logo_secundario),
                        ruta_banner_portada      = COALESCE(p_ruta_banner_portada, ruta_banner_portada),
                        ruta_favicon             = COALESCE(p_ruta_favicon, ruta_favicon),
                        director_nombre          = p_director_nombre,
                        director_cargo           = p_director_cargo,
                        director_correo          = p_director_correo,
                        director_telefono        = p_director_telefono,
                        director_extension       = p_director_extension,
                        director_fecha_inicio    = p_director_fecha_inicio,
                        director_fecha_fin       = p_director_fecha_fin,
                        director_ruta_fotografia = COALESCE(p_director_ruta_fotografia, director_ruta_fotografia),
                        cve_estatus_cargo        = p_cve_estatus_cargo,
                        red_facebook             = p_red_facebook,
                        red_twitter_x            = p_red_twitter_x,
                        red_instagram            = p_red_instagram,
                        red_youtube              = p_red_youtube,
                        red_tiktok               = p_red_tiktok,
                        red_otros                = p_red_otros,
                        cve_estatus_perfil       = p_cve_estatus_perfil,
                        curp_actualizador        = p_curp_operador,
                        updated_at               = NOW()
                    WHERE clave_plantel = p_clave_plantel;
                ELSE
                    INSERT INTO perfil_institucional_itnn (
                        clave_plantel, nombre_oficial, nombre_corto, subsistema, tipo_institucion,
                        lema, eslogan_campana, rfc_institucional, clave_institucional, descripcion,
                        sitio_web, correo_institucional, telefono_principal, extension_telefonica,
                        telefono_secundario, telefono_soporte, correo_soporte, calle, numero_exterior,
                        numero_interior, colonia_comunidad, municipio, estado, codigo_postal,
                        referencia_direccion, latitud, longitud, ruta_logo_principal, ruta_isotipo,
                        ruta_logo_secundario, ruta_banner_portada, ruta_favicon, director_nombre,
                        director_cargo, director_correo, director_telefono, director_extension,
                        director_fecha_inicio, director_fecha_fin, director_ruta_fotografia,
                        cve_estatus_cargo, red_facebook, red_twitter_x, red_instagram, red_youtube,
                        red_tiktok, red_otros, cve_estatus_perfil, curp_creador, curp_actualizador,
                        created_at, updated_at
                    ) VALUES (
                        p_clave_plantel, p_nombre_oficial, p_nombre_corto, p_subsistema, p_tipo_institucion,
                        p_lema, p_eslogan_campana, p_rfc_institucional, p_clave_institucional, p_descripcion,
                        p_sitio_web, p_correo_institucional, p_telefono_principal, p_extension_telefonica,
                        p_telefono_secundario, p_telefono_soporte, p_correo_soporte, p_calle, p_numero_exterior,
                        p_numero_interior, p_colonia_comunidad, p_municipio, p_estado, p_codigo_postal,
                        p_referencia_direccion, p_latitud, p_longitud, p_ruta_logo_principal, p_ruta_isotipo,
                        p_ruta_logo_secundario, p_ruta_banner_portada, p_ruta_favicon, p_director_nombre,
                        p_director_cargo, p_director_correo, p_director_telefono, p_director_extension,
                        p_director_fecha_inicio, p_director_fecha_fin, p_director_ruta_fotografia,
                        p_cve_estatus_cargo, p_red_facebook, p_red_twitter_x, p_red_instagram, p_red_youtube,
                        p_red_tiktok, p_red_otros, p_cve_estatus_perfil, p_curp_operador, p_curp_operador,
                        NOW(), NOW()
                    );
                END IF;

                -- Sincronizar espejo en planteles_configuracion para compatibilidad de vistas legacy
                UPDATE planteles_configuracion SET
                    nombre_institucion       = p_nombre_oficial,
                    siglas                   = p_nombre_corto,
                    codigo_postal            = p_codigo_postal,
                    calle_y_numero           = CONCAT(p_calle, ' ', p_numero_exterior),
                    telefono_principal       = LEFT(REGEXP_REPLACE(p_telefono_principal, '[^0-9]', ''), 10),
                    telefono_contacto        = LEFT(REGEXP_REPLACE(p_telefono_principal, '[^0-9]', ''), 10),
                    correo_contacto          = p_correo_institucional,
                    sitio_web                = p_sitio_web,
                    ruta_logo_institucional  = COALESCE(p_ruta_logo_principal, ruta_logo_institucional),
                    ruta_logotipo            = COALESCE(p_ruta_logo_principal, ruta_logotipo),
                    ruta_portada_itnn        = COALESCE(p_ruta_banner_portada, ruta_portada_itnn),
                    fecha_actualizacion      = NOW()
                WHERE clave_plantel = p_clave_plantel;

                -- Retornar perfil actualizado
                SELECT * FROM vw_perfil_institucional_completo 
                WHERE clave_plantel = p_clave_plantel;
            END;
        ");

        // Sinónimo en inglés: sp_upsert_institution_profile
        DB::unprepared("
            DROP PROCEDURE IF EXISTS sp_upsert_institution_profile;
            CREATE PROCEDURE sp_upsert_institution_profile(
                IN p_clave_plantel VARCHAR(10),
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
                IN p_codigo_postal CHAR(5),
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
                CALL sp_guardar_perfil_institucional(
                    p_clave_plantel, p_nombre_oficial, p_nombre_corto, p_subsistema, p_tipo_institucion,
                    p_lema, p_eslogan_campana, p_rfc_institucional, p_clave_institucional, p_descripcion,
                    p_sitio_web, p_correo_institucional, p_telefono_principal, p_extension_telefonica,
                    p_telefono_secundario, p_telefono_soporte, p_correo_soporte, p_calle, p_numero_exterior,
                    p_numero_interior, p_colonia_comunidad, p_municipio, p_estado, p_codigo_postal,
                    p_referencia_direccion, p_latitud, p_longitud, p_ruta_logo_principal, p_ruta_isotipo,
                    p_ruta_logo_secundario, p_ruta_banner_portada, p_ruta_favicon, p_director_nombre,
                    p_director_cargo, p_director_correo, p_director_telefono, p_director_extension,
                    p_director_fecha_inicio, p_director_fecha_fin, p_director_ruta_fotografia,
                    p_cve_estatus_cargo, p_red_facebook, p_red_twitter_x, p_red_instagram, p_red_youtube,
                    p_red_tiktok, p_red_otros, p_cve_estatus_perfil, p_curp_operador
                );
            END;
        ");

        // E. sp_guardar_medio_institucional / sp_save_institution_media
        DB::unprepared("
            DROP PROCEDURE IF EXISTS sp_guardar_medio_institucional;
            CREATE PROCEDURE sp_guardar_medio_institucional(
                IN p_id_medio CHAR(36),
                IN p_clave_plantel VARCHAR(10),
                IN p_cve_tipo_medio VARCHAR(25),
                IN p_nombre_archivo VARCHAR(255),
                IN p_ruta_archivo VARCHAR(255),
                IN p_tipo_mime VARCHAR(100),
                IN p_peso_bytes INT UNSIGNED,
                IN p_texto_alternativo VARCHAR(255),
                IN p_es_principal TINYINT(1),
                IN p_curp_creador CHAR(18)
            )
            BEGIN
                IF p_es_principal = 1 THEN
                    UPDATE medios_institucionales 
                    SET es_principal = 0 
                    WHERE clave_plantel = p_clave_plantel 
                      AND cve_tipo_medio = p_cve_tipo_medio;
                END IF;

                INSERT INTO medios_institucionales (
                    id_medio, clave_plantel, cve_tipo_medio, nombre_archivo,
                    ruta_archivo, tipo_mime, peso_bytes, texto_alternativo,
                    es_principal, cve_estatus_perfil, curp_creador, created_at, updated_at
                ) VALUES (
                    p_id_medio, p_clave_plantel, p_cve_tipo_medio, p_nombre_archivo,
                    p_ruta_archivo, p_tipo_mime, p_peso_bytes, p_texto_alternativo,
                    p_es_principal, 'ACTIVO', p_curp_creador, NOW(), NOW()
                );

                SELECT * FROM medios_institucionales WHERE id_medio = p_id_medio;
            END;
        ");

        DB::unprepared("
            DROP PROCEDURE IF EXISTS sp_save_institution_media;
            CREATE PROCEDURE sp_save_institution_media(
                IN p_id_medio CHAR(36),
                IN p_clave_plantel VARCHAR(10),
                IN p_cve_tipo_medio VARCHAR(25),
                IN p_nombre_archivo VARCHAR(255),
                IN p_ruta_archivo VARCHAR(255),
                IN p_tipo_mime VARCHAR(100),
                IN p_peso_bytes INT UNSIGNED,
                IN p_texto_alternativo VARCHAR(255),
                IN p_es_principal TINYINT(1),
                IN p_curp_creador CHAR(18)
            )
            BEGIN
                CALL sp_guardar_medio_institucional(
                    p_id_medio, p_clave_plantel, p_cve_tipo_medio, p_nombre_archivo,
                    p_ruta_archivo, p_tipo_mime, p_peso_bytes, p_texto_alternativo,
                    p_es_principal, p_curp_creador
                );
            END;
        ");

        // F. sp_registrar_auditoria_perfil / sp_log_institution_audit
        DB::unprepared("
            DROP PROCEDURE IF EXISTS sp_registrar_auditoria_perfil;
            CREATE PROCEDURE sp_registrar_auditoria_perfil(
                IN p_id_auditoria CHAR(36),
                IN p_clave_plantel VARCHAR(10),
                IN p_curp_usuario CHAR(18),
                IN p_accion VARCHAR(50),
                IN p_campo_modificado VARCHAR(100),
                IN p_valor_anterior TEXT,
                IN p_valor_nuevo TEXT,
                IN p_direccion_ip VARCHAR(45),
                IN p_agente_usuario VARCHAR(255)
            )
            BEGIN
                INSERT INTO auditoria_perfil_institucional (
                    id_auditoria, clave_plantel, curp_usuario, accion,
                    campo_modificado, valor_anterior, valor_nuevo,
                    direccion_ip, agente_usuario, fecha_cambio
                ) VALUES (
                    p_id_auditoria, p_clave_plantel, p_curp_usuario, p_accion,
                    p_campo_modificado, p_valor_anterior, p_valor_nuevo,
                    p_direccion_ip, p_agente_usuario, NOW()
                );
            END;
        ");

        DB::unprepared("
            DROP PROCEDURE IF EXISTS sp_log_institution_audit;
            CREATE PROCEDURE sp_log_institution_audit(
                IN p_id_auditoria CHAR(36),
                IN p_clave_plantel VARCHAR(10),
                IN p_curp_usuario CHAR(18),
                IN p_accion VARCHAR(50),
                IN p_campo_modificado VARCHAR(100),
                IN p_valor_anterior TEXT,
                IN p_valor_nuevo TEXT,
                IN p_direccion_ip VARCHAR(45),
                IN p_agente_usuario VARCHAR(255)
            )
            BEGIN
                CALL sp_registrar_auditoria_perfil(
                    p_id_auditoria, p_clave_plantel, p_curp_usuario, p_accion,
                    p_campo_modificado, p_valor_anterior, p_valor_nuevo,
                    p_direccion_ip, p_agente_usuario
                );
            END;
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Procedimientos Almacenados
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_log_institution_audit;");
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_registrar_auditoria_perfil;");
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_save_institution_media;");
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_guardar_medio_institucional;");
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_upsert_institution_profile;");
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_guardar_perfil_institucional;");
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_get_public_institution_profile;");
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_obtener_perfil_institucional_publico;");
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_get_institution_profile;");
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_obtener_perfil_institucional;");

        // Vistas
        DB::statement("DROP VIEW IF EXISTS vw_perfil_institucional_publico;");
        DB::statement("DROP VIEW IF EXISTS vw_perfil_institucional_completo;");
        DB::statement("DROP VIEW IF EXISTS institution_profile_audits;");
        DB::statement("DROP VIEW IF EXISTS institution_media;");
        DB::statement("DROP VIEW IF EXISTS institution_profiles;");

        // Tablas
        Schema::dropIfExists('auditoria_perfil_institucional');
        Schema::dropIfExists('medios_institucionales');
        Schema::dropIfExists('perfil_institucional_itnn');
        Schema::dropIfExists('cat_estatus_cargo_director');
        Schema::dropIfExists('cat_tipos_medio_institucional');
        Schema::dropIfExists('cat_estatus_perfil');
    }
};
