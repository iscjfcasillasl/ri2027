<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * PLA-059 · Fase 2b: integración del perfil institucional con la capa 4FN de
 * recursos gráficos.
 *
 * - Recrea `vw_perfil_institucional_completo` conservando TODAS sus columnas,
 *   tomando las cinco rutas del recurso ACTIVO por tipo y con fallback a la
 *   columna legacy del perfil (el drop de columnas queda para la fase 2c).
 * - Recrea `vw_perfil_institucional_publico` sobre la nueva vista.
 * - Crea `sp_sincronizar_recursos_perfil` para versionar/deduplicar rutas.
 *
 * Reglas: sin autoincrement, sin ENUM, sin JSON; la tabla base del perfil no se
 * modifica en esta migración.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->recrearVistaCompleta();
        $this->recrearVistaPublica();
        $this->crearProcedimientoSincronizacion();
    }

    public function down(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_sincronizar_recursos_perfil');

        // Restaurar las vistas legacy (columnas del perfil como fuente única).
        DB::statement("
            CREATE OR REPLACE VIEW vw_perfil_institucional_completo AS
            SELECT
                p.*,
                cep.nombre_estatus AS estatus_perfil_descripcion,
                ecd.nombre_estatus AS estatus_cargo_descripcion
            FROM perfil_institucional_itnn p
            INNER JOIN cat_estatus_perfil cep ON p.cve_estatus_perfil = cep.cve_estatus_perfil
            INNER JOIN cat_estatus_cargo_director ecd ON p.cve_estatus_cargo = ecd.cve_estatus_cargo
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
            FROM perfil_institucional_itnn
            WHERE cve_estatus_perfil = 'ACTIVO'
        ");
    }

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

    private function crearProcedimientoSincronizacion(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_sincronizar_recursos_perfil');
        DB::unprepared("
            CREATE PROCEDURE sp_sincronizar_recursos_perfil(
                IN p_clave_plantel CHAR(10),
                IN p_ruta_logo_principal VARCHAR(255),
                IN p_ruta_isotipo VARCHAR(255),
                IN p_ruta_logo_secundario VARCHAR(255),
                IN p_ruta_banner_portada VARCHAR(255),
                IN p_ruta_favicon VARCHAR(255),
                IN p_curp_actor CHAR(18)
            )
            BEGIN
                DECLARE v_curp CHAR(18);
                DECLARE v_ruta VARCHAR(255);
                DECLARE v_actual VARCHAR(255);
                DECLARE v_version SMALLINT UNSIGNED;
                DECLARE EXIT HANDLER FOR SQLEXCEPTION
                BEGIN
                    ROLLBACK;
                    RESIGNAL;
                END;

                IF NOT EXISTS (SELECT 1 FROM perfil_institucional_itnn WHERE clave_plantel = p_clave_plantel) THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'El perfil institucional del plantel no existe.';
                END IF;

                SET v_curp = p_curp_actor;
                IF v_curp IS NOT NULL AND NOT EXISTS (SELECT 1 FROM personas WHERE curp = v_curp) THEN
                    SET v_curp = NULL;
                END IF;

                START TRANSACTION;

                    -- LOGO_PRINCIPAL
                    SET v_ruta = TRIM(COALESCE(p_ruta_logo_principal, ''));
                    IF v_ruta <> '' THEN
                        SET v_actual = (
                            SELECT ruta_archivo FROM institucional_recursos_graficos
                             WHERE clave_plantel = p_clave_plantel
                               AND codigo_tipo_recurso = 'LOGO_PRINCIPAL'
                               AND es_activo = 1
                             ORDER BY version DESC LIMIT 1
                        );
                        IF v_actual IS NULL OR v_actual <> v_ruta THEN
                            SET v_version = (
                                SELECT COALESCE(MAX(version), 0) + 1 FROM institucional_recursos_graficos
                                 WHERE clave_plantel = p_clave_plantel
                                   AND codigo_tipo_recurso = 'LOGO_PRINCIPAL'
                            );
                            UPDATE institucional_recursos_graficos SET es_activo = 0
                             WHERE clave_plantel = p_clave_plantel
                               AND codigo_tipo_recurso = 'LOGO_PRINCIPAL'
                               AND es_activo = 1;
                            INSERT INTO institucional_recursos_graficos
                                (clave_plantel, codigo_tipo_recurso, version, ruta_archivo, hash_sha256, es_activo, fecha_carga, curp_actor)
                            VALUES
                                (p_clave_plantel, 'LOGO_PRINCIPAL', v_version, v_ruta, NULL, 1, NOW(), v_curp);
                        END IF;
                    END IF;

                    -- ISOTIPO
                    SET v_ruta = TRIM(COALESCE(p_ruta_isotipo, ''));
                    IF v_ruta <> '' THEN
                        SET v_actual = (
                            SELECT ruta_archivo FROM institucional_recursos_graficos
                             WHERE clave_plantel = p_clave_plantel
                               AND codigo_tipo_recurso = 'ISOTIPO'
                               AND es_activo = 1
                             ORDER BY version DESC LIMIT 1
                        );
                        IF v_actual IS NULL OR v_actual <> v_ruta THEN
                            SET v_version = (
                                SELECT COALESCE(MAX(version), 0) + 1 FROM institucional_recursos_graficos
                                 WHERE clave_plantel = p_clave_plantel
                                   AND codigo_tipo_recurso = 'ISOTIPO'
                            );
                            UPDATE institucional_recursos_graficos SET es_activo = 0
                             WHERE clave_plantel = p_clave_plantel
                               AND codigo_tipo_recurso = 'ISOTIPO'
                               AND es_activo = 1;
                            INSERT INTO institucional_recursos_graficos
                                (clave_plantel, codigo_tipo_recurso, version, ruta_archivo, hash_sha256, es_activo, fecha_carga, curp_actor)
                            VALUES
                                (p_clave_plantel, 'ISOTIPO', v_version, v_ruta, NULL, 1, NOW(), v_curp);
                        END IF;
                    END IF;

                    -- LOGO_SECUNDARIO
                    SET v_ruta = TRIM(COALESCE(p_ruta_logo_secundario, ''));
                    IF v_ruta <> '' THEN
                        SET v_actual = (
                            SELECT ruta_archivo FROM institucional_recursos_graficos
                             WHERE clave_plantel = p_clave_plantel
                               AND codigo_tipo_recurso = 'LOGO_SECUNDARIO'
                               AND es_activo = 1
                             ORDER BY version DESC LIMIT 1
                        );
                        IF v_actual IS NULL OR v_actual <> v_ruta THEN
                            SET v_version = (
                                SELECT COALESCE(MAX(version), 0) + 1 FROM institucional_recursos_graficos
                                 WHERE clave_plantel = p_clave_plantel
                                   AND codigo_tipo_recurso = 'LOGO_SECUNDARIO'
                            );
                            UPDATE institucional_recursos_graficos SET es_activo = 0
                             WHERE clave_plantel = p_clave_plantel
                               AND codigo_tipo_recurso = 'LOGO_SECUNDARIO'
                               AND es_activo = 1;
                            INSERT INTO institucional_recursos_graficos
                                (clave_plantel, codigo_tipo_recurso, version, ruta_archivo, hash_sha256, es_activo, fecha_carga, curp_actor)
                            VALUES
                                (p_clave_plantel, 'LOGO_SECUNDARIO', v_version, v_ruta, NULL, 1, NOW(), v_curp);
                        END IF;
                    END IF;

                    -- BANNER_PORTADA
                    SET v_ruta = TRIM(COALESCE(p_ruta_banner_portada, ''));
                    IF v_ruta <> '' THEN
                        SET v_actual = (
                            SELECT ruta_archivo FROM institucional_recursos_graficos
                             WHERE clave_plantel = p_clave_plantel
                               AND codigo_tipo_recurso = 'BANNER_PORTADA'
                               AND es_activo = 1
                             ORDER BY version DESC LIMIT 1
                        );
                        IF v_actual IS NULL OR v_actual <> v_ruta THEN
                            SET v_version = (
                                SELECT COALESCE(MAX(version), 0) + 1 FROM institucional_recursos_graficos
                                 WHERE clave_plantel = p_clave_plantel
                                   AND codigo_tipo_recurso = 'BANNER_PORTADA'
                            );
                            UPDATE institucional_recursos_graficos SET es_activo = 0
                             WHERE clave_plantel = p_clave_plantel
                               AND codigo_tipo_recurso = 'BANNER_PORTADA'
                               AND es_activo = 1;
                            INSERT INTO institucional_recursos_graficos
                                (clave_plantel, codigo_tipo_recurso, version, ruta_archivo, hash_sha256, es_activo, fecha_carga, curp_actor)
                            VALUES
                                (p_clave_plantel, 'BANNER_PORTADA', v_version, v_ruta, NULL, 1, NOW(), v_curp);
                        END IF;
                    END IF;

                    -- FAVICON
                    SET v_ruta = TRIM(COALESCE(p_ruta_favicon, ''));
                    IF v_ruta <> '' THEN
                        SET v_actual = (
                            SELECT ruta_archivo FROM institucional_recursos_graficos
                             WHERE clave_plantel = p_clave_plantel
                               AND codigo_tipo_recurso = 'FAVICON'
                               AND es_activo = 1
                             ORDER BY version DESC LIMIT 1
                        );
                        IF v_actual IS NULL OR v_actual <> v_ruta THEN
                            SET v_version = (
                                SELECT COALESCE(MAX(version), 0) + 1 FROM institucional_recursos_graficos
                                 WHERE clave_plantel = p_clave_plantel
                                   AND codigo_tipo_recurso = 'FAVICON'
                            );
                            UPDATE institucional_recursos_graficos SET es_activo = 0
                             WHERE clave_plantel = p_clave_plantel
                               AND codigo_tipo_recurso = 'FAVICON'
                               AND es_activo = 1;
                            INSERT INTO institucional_recursos_graficos
                                (clave_plantel, codigo_tipo_recurso, version, ruta_archivo, hash_sha256, es_activo, fecha_carga, curp_actor)
                            VALUES
                                (p_clave_plantel, 'FAVICON', v_version, v_ruta, NULL, 1, NOW(), v_curp);
                        END IF;
                    END IF;

                COMMIT;

                SELECT * FROM vw_perfil_institucional_recursos WHERE clave_plantel = p_clave_plantel;
            END
        ");
    }
};
