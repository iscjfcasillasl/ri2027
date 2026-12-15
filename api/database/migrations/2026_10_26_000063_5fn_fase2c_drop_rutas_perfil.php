<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * PLA-059 · Fase 2c: cierre de la 4FN del perfil institucional.
 *
 * - Las cinco rutas del perfil se leen EXCLUSIVAMENTE de la capa de recursos
 *   (`vw_perfil_institucional_recursos`), sin fallback a columnas legacy.
 * - Se recrea `sp_guardar_perfil_institucional` con la misma firma de 49
 *   parámetros, pero las 5 rutas quedan como parámetros ignorados; la
 *   sincronización real la hace `sp_sincronizar_recursos_perfil`.
 * - Se eliminan (DROP) las cinco columnas legacy del perfil.
 * - Se registra la versión de esquema `5FN-2.1` conservando el historial.
 */
return new class extends Migration
{
    private const VERSION = '5FN-2.1';

    /** @var array<int, string> */
    private array $rutasLegacy = [
        'ruta_logo_principal',
        'ruta_isotipo',
        'ruta_logo_secundario',
        'ruta_banner_portada',
        'ruta_favicon',
    ];

    public function up(): void
    {
        $this->recrearVistaCompleta();
        $this->recrearVistaPublica();
        $this->recrearVistaCompatibilidadIngles();
        $this->recrearSpGuardarPerfil();
        $this->eliminarColumnasLegacy();
        $this->registrarVersion();
    }

    public function down(): void
    {
        // 1. Restaurar columnas legacy (nullable) y poblarlas desde el recurso activo.
        foreach ($this->rutasLegacy as $columna) {
            if (! Schema::hasColumn('perfil_institucional_itnn', $columna)) {
                Schema::table('perfil_institucional_itnn', function (Blueprint $table) use ($columna): void {
                    $table->string($columna, 255)->nullable();
                });
            }
        }

        DB::statement("
            UPDATE perfil_institucional_itnn p
            LEFT JOIN vw_perfil_institucional_recursos r ON r.clave_plantel = p.clave_plantel
            SET p.ruta_logo_principal = r.ruta_logo_principal,
                p.ruta_isotipo = r.ruta_isotipo,
                p.ruta_logo_secundario = r.ruta_logo_secundario,
                p.ruta_banner_portada = r.ruta_banner_portada,
                p.ruta_favicon = r.ruta_favicon
        ");

        // 2. Restaurar vistas de la fase 2b (con fallback COALESCE a columnas).
        $this->recrearVistasConFallback();
        $this->restaurarVistaCompatibilidadInglesLegacy();

        // 3. Restaurar el SP de guardado con persistencia de rutas.
        $this->restaurarSpGuardarPerfilConRutas();

        // 4. Versionado: 5FN-2.0 vuelve a ser actual; 2.1 se retira del historial.
        DB::table('esquema_versiones')->where('codigo_version', self::VERSION)->delete();
        DB::table('esquema_versiones')->update(['es_actual' => 0]);
        DB::table('esquema_versiones')->where('codigo_version', '5FN-2.0')->update(['es_actual' => 1]);
    }

    // =========================================================================
    // Vistas
    // =========================================================================

    private function recrearVistaCompleta(): void
    {
        DB::statement("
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
                p.telefono_principal,
                p.extension_telefonica,
                p.telefono_secundario,
                p.telefono_soporte,
                p.correo_soporte,
                p.calle,
                p.numero_exterior,
                p.numero_interior,
                p.colonia_comunidad,
                p.municipio,
                p.estado,
                p.codigo_postal,
                p.referencia_direccion,
                p.latitud,
                p.longitud,
                p.director_nombre,
                p.director_cargo,
                p.director_correo,
                p.director_telefono,
                p.director_extension,
                p.director_fecha_inicio,
                p.director_fecha_fin,
                p.director_ruta_fotografia,
                p.cve_estatus_cargo,
                p.red_facebook,
                p.red_twitter_x,
                p.red_instagram,
                p.red_youtube,
                p.red_tiktok,
                p.red_otros,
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
            INNER JOIN cat_estatus_perfil cep ON p.cve_estatus_perfil = cep.cve_estatus_perfil
            INNER JOIN cat_estatus_cargo_director ecd ON p.cve_estatus_cargo = ecd.cve_estatus_cargo
            LEFT JOIN vw_perfil_institucional_recursos pr ON pr.clave_plantel = p.clave_plantel
        ");
    }

    private function recrearVistaPublica(): void
    {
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
            FROM vw_perfil_institucional_completo
            WHERE cve_estatus_perfil = 'ACTIVO'
        ");
    }

    /**
     * Vista de compatibilidad en inglés (usada por pruebas y consumidores legacy).
     */
    private function recrearVistaCompatibilidadIngles(): void
    {
        DB::statement("
            CREATE OR REPLACE VIEW institution_profiles AS
            SELECT
                c.clave_plantel AS id,
                c.nombre_oficial AS official_name,
                c.nombre_corto AS short_name,
                c.tipo_institucion AS institution_type,
                c.subsistema,
                c.lema AS motto,
                c.eslogan_campana AS campaign_slogan,
                c.descripcion AS description,
                c.sitio_web AS website,
                c.correo_institucional AS institutional_email,
                c.telefono_principal AS main_phone,
                c.extension_telefonica AS phone_extension,
                c.telefono_secundario AS secondary_phone,
                c.telefono_soporte AS support_phone,
                c.correo_soporte AS support_email,
                c.calle AS address_street,
                c.numero_exterior AS address_ext_number,
                c.numero_interior AS address_int_number,
                c.colonia_comunidad AS neighborhood,
                c.municipio AS municipality,
                c.estado AS state,
                c.codigo_postal AS postal_code,
                c.referencia_direccion AS address_reference,
                c.latitud AS latitude,
                c.longitud AS longitude,
                c.ruta_logo_principal AS main_logo_path,
                c.ruta_isotipo AS isotipo_path,
                c.ruta_logo_secundario AS secondary_logo_path,
                c.ruta_banner_portada AS banner_path,
                c.ruta_favicon AS favicon_path,
                c.director_nombre AS director_name,
                c.director_cargo AS director_position,
                c.director_correo AS director_email,
                c.director_telefono AS director_phone,
                c.director_ruta_fotografia AS director_photo_path,
                c.director_fecha_inicio AS director_start_date,
                c.director_fecha_fin AS director_end_date,
                c.cve_estatus_cargo AS director_status,
                c.cve_estatus_perfil AS status,
                c.curp_creador AS created_by,
                c.curp_actualizador AS updated_by,
                c.curp_aprobador AS approved_by,
                c.fecha_aprobacion AS approved_at,
                c.created_at,
                c.updated_at
            FROM vw_perfil_institucional_completo c
        ");
    }

    // =========================================================================
    // Procedimiento de guardado (misma firma, rutas ignoradas)
    // =========================================================================

    private function recrearSpGuardarPerfil(): void
    {
        $this->crearSpGuardarPerfil(conRutas: false);
    }

    private function restaurarSpGuardarPerfilConRutas(): void
    {
        $this->crearSpGuardarPerfil(conRutas: true);
    }

    private function crearSpGuardarPerfil(bool $conRutas): void
    {
        $columnasRuta = $conRutas ? "
                        ruta_logo_principal      = COALESCE(p_ruta_logo_principal, ruta_logo_principal),
                        ruta_isotipo             = COALESCE(p_ruta_isotipo, ruta_isotipo),
                        ruta_logo_secundario     = COALESCE(p_ruta_logo_secundario, ruta_logo_secundario),
                        ruta_banner_portada      = COALESCE(p_ruta_banner_portada, ruta_banner_portada),
                        ruta_favicon             = COALESCE(p_ruta_favicon, ruta_favicon),
" : '';

        $columnasInsert = $conRutas ? '
                        referencia_direccion, latitud, longitud, ruta_logo_principal, ruta_isotipo,
                        ruta_logo_secundario, ruta_banner_portada, ruta_favicon, director_nombre,' : '
                        referencia_direccion, latitud, longitud, director_nombre,';

        $valoresInsert = $conRutas ? '
                        p_referencia_direccion, p_latitud, p_longitud, p_ruta_logo_principal, p_ruta_isotipo,
                        p_ruta_logo_secundario, p_ruta_banner_portada, p_ruta_favicon, p_director_nombre,' : '
                        p_referencia_direccion, p_latitud, p_longitud, p_director_nombre,';

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_guardar_perfil_institucional');
        DB::unprepared("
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
                        {$columnasRuta}                        director_nombre          = p_director_nombre,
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
                        numero_interior, colonia_comunidad, municipio, estado, codigo_postal,{$columnasInsert}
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
                        p_numero_interior, p_colonia_comunidad, p_municipio, p_estado, p_codigo_postal,{$valoresInsert}
                        p_director_cargo, p_director_correo, p_director_telefono, p_director_extension,
                        p_director_fecha_inicio, p_director_fecha_fin, p_director_ruta_fotografia,
                        p_cve_estatus_cargo, p_red_facebook, p_red_twitter_x, p_red_instagram, p_red_youtube,
                        p_red_tiktok, p_red_otros, p_cve_estatus_perfil, p_curp_operador, p_curp_operador,
                        NOW(), NOW()
                    );
                END IF;

                -- Espejo en planteles_configuracion (columnas propias de configuración).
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

                SELECT * FROM vw_perfil_institucional_completo
                WHERE clave_plantel = p_clave_plantel;
            END
        ");
    }

    // =========================================================================
    // Drop de columnas legacy
    // =========================================================================

    private function eliminarColumnasLegacy(): void
    {
        $existentes = array_values(array_filter(
            $this->rutasLegacy,
            static fn (string $columna): bool => Schema::hasColumn('perfil_institucional_itnn', $columna)
        ));

        if ($existentes === []) {
            return;
        }

        Schema::table('perfil_institucional_itnn', function (Blueprint $table) use ($existentes): void {
            $table->dropColumn($existentes);
        });
    }

    // =========================================================================
    // Versionado
    // =========================================================================

    private function registrarVersion(): void
    {
        DB::table('esquema_versiones')->update(['es_actual' => 0]);

        DB::table('esquema_versiones')->updateOrInsert(
            ['codigo_version' => self::VERSION],
            [
                'descripcion' => 'Fase 2c 5FN: cierre de la 4FN del perfil institucional; rutas exclusivas desde recursos y retiro de columnas legacy.',
                'fecha_aplicacion' => now(),
                'es_actual' => 1,
            ]
        );
    }

    // =========================================================================
    // Restauración para rollback (down)
    // =========================================================================

    private function recrearVistasConFallback(): void
    {
        DB::statement("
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
                COALESCE(pr.ruta_logo_principal, p.ruta_logo_principal) AS ruta_logo_principal,
                COALESCE(pr.ruta_isotipo, p.ruta_isotipo) AS ruta_isotipo,
                COALESCE(pr.ruta_logo_secundario, p.ruta_logo_secundario) AS ruta_logo_secundario,
                COALESCE(pr.ruta_banner_portada, p.ruta_banner_portada) AS ruta_banner_portada,
                COALESCE(pr.ruta_favicon, p.ruta_favicon) AS ruta_favicon,
                p.sitio_web,
                p.correo_institucional,
                p.telefono_principal,
                p.extension_telefonica,
                p.telefono_secundario,
                p.telefono_soporte,
                p.correo_soporte,
                p.calle,
                p.numero_exterior,
                p.numero_interior,
                p.colonia_comunidad,
                p.municipio,
                p.estado,
                p.codigo_postal,
                p.referencia_direccion,
                p.latitud,
                p.longitud,
                p.director_nombre,
                p.director_cargo,
                p.director_correo,
                p.director_telefono,
                p.director_extension,
                p.director_fecha_inicio,
                p.director_fecha_fin,
                p.director_ruta_fotografia,
                p.cve_estatus_cargo,
                p.red_facebook,
                p.red_twitter_x,
                p.red_instagram,
                p.red_youtube,
                p.red_tiktok,
                p.red_otros,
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
            INNER JOIN cat_estatus_perfil cep ON p.cve_estatus_perfil = cep.cve_estatus_perfil
            INNER JOIN cat_estatus_cargo_director ecd ON p.cve_estatus_cargo = ecd.cve_estatus_cargo
            LEFT JOIN vw_perfil_institucional_recursos pr ON pr.clave_plantel = p.clave_plantel
        ");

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
            FROM vw_perfil_institucional_completo
            WHERE cve_estatus_perfil = 'ACTIVO'
        ");
    }

    private function restaurarVistaCompatibilidadInglesLegacy(): void
    {
        DB::statement("
            CREATE OR REPLACE VIEW institution_profiles AS
            SELECT
                p.clave_plantel AS id,
                p.nombre_oficial AS official_name,
                p.nombre_corto AS short_name,
                p.tipo_institucion AS institution_type,
                p.subsistema,
                p.lema AS motto,
                p.eslogan_campana AS campaign_slogan,
                p.descripcion AS description,
                p.sitio_web AS website,
                p.correo_institucional AS institutional_email,
                p.telefono_principal AS main_phone,
                p.extension_telefonica AS phone_extension,
                p.telefono_secundario AS secondary_phone,
                p.telefono_soporte AS support_phone,
                p.correo_soporte AS support_email,
                p.calle AS address_street,
                p.numero_exterior AS address_ext_number,
                p.numero_interior AS address_int_number,
                p.colonia_comunidad AS neighborhood,
                p.municipio AS municipality,
                p.estado AS state,
                p.codigo_postal AS postal_code,
                p.referencia_direccion AS address_reference,
                p.latitud AS latitude,
                p.longitud AS longitude,
                p.ruta_logo_principal AS main_logo_path,
                p.ruta_isotipo AS isotipo_path,
                p.ruta_logo_secundario AS secondary_logo_path,
                p.ruta_banner_portada AS banner_path,
                p.ruta_favicon AS favicon_path,
                p.director_nombre AS director_name,
                p.director_cargo AS director_position,
                p.director_correo AS director_email,
                p.director_telefono AS director_phone,
                p.director_ruta_fotografia AS director_photo_path,
                p.director_fecha_inicio AS director_start_date,
                p.director_fecha_fin AS director_end_date,
                p.cve_estatus_cargo AS director_status,
                p.cve_estatus_perfil AS status,
                p.curp_creador AS created_by,
                p.curp_actualizador AS updated_by,
                p.curp_aprobador AS approved_by,
                p.fecha_aprobacion AS approved_at,
                p.created_at,
                p.updated_at
            FROM perfil_institucional_itnn p
        ");
    }
};
