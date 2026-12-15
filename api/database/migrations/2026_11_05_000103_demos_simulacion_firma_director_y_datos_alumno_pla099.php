<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Demos Sandbox, Simulación Dinámica, Firma del Director y Datos Escolares (PLA-099).
     */
    public function up(): void
    {
        // 1. Agregar columna firma_director a perfil_institucional_itnn si no existe
        if (Schema::hasTable('perfil_institucional_itnn')) {
            if (!Schema::hasColumn('perfil_institucional_itnn', 'firma_director')) {
                DB::statement("ALTER TABLE perfil_institucional_itnn ADD COLUMN firma_director VARCHAR(255) NULL DEFAULT '/images/firmas/firma_director_itnn.png' AFTER director_ruta_fotografia");
            }

            // Actualizar la firma oficial del director
            DB::table('perfil_institucional_itnn')
                ->whereNull('firma_director')
                ->orWhere('firma_director', '')
                ->update(['firma_director' => '/images/firmas/firma_director_itnn.png']);
        }

        // 2. Actualizar vistas de perfil institucional para incluir firma_director
        DB::statement("DROP VIEW IF EXISTS vw_perfil_institucional_publico");
        DB::statement("DROP VIEW IF EXISTS vw_perfil_institucional_completo");

        DB::statement("
            CREATE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW vw_perfil_institucional_completo AS 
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
                p.firma_director,
                p.cve_estatus_cargo,
                (SELECT rs.url_perfil FROM perfil_redes_sociales rs WHERE rs.clave_plantel = p.clave_plantel AND rs.codigo_red_social = 'FACEBOOK' LIMIT 1) AS red_facebook,
                (SELECT rs.url_perfil FROM perfil_redes_sociales rs WHERE rs.clave_plantel = p.clave_plantel AND rs.codigo_red_social = 'X_TWITTER' LIMIT 1) AS red_twitter_x,
                (SELECT rs.url_perfil FROM perfil_redes_sociales rs WHERE rs.clave_plantel = p.clave_plantel AND rs.codigo_red_social = 'INSTAGRAM' LIMIT 1) AS red_instagram,
                (SELECT rs.url_perfil FROM perfil_redes_sociales rs WHERE rs.clave_plantel = p.clave_plantel AND rs.codigo_red_social = 'YOUTUBE' LIMIT 1) AS red_youtube,
                (SELECT rs.url_perfil FROM perfil_redes_sociales rs WHERE rs.clave_plantel = p.clave_plantel AND rs.codigo_red_social = 'TIKTOK' LIMIT 1) AS red_tiktok,
                (SELECT rs.url_perfil FROM perfil_redes_sociales rs WHERE rs.clave_plantel = p.clave_plantel AND rs.codigo_red_social NOT IN ('FACEBOOK','X_TWITTER','INSTAGRAM','YOUTUBE','TIKTOK') LIMIT 1) AS red_otros,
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
            LEFT JOIN vista_consulta_codigo_postal geo ON geo.id_asentamiento = p.id_asentamiento AND geo.codigo_postal = p.codigo_postal
        ");

        DB::statement("
            CREATE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW vw_perfil_institucional_publico AS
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
                firma_director,
                red_facebook,
                red_twitter_x,
                red_instagram,
                red_youtube,
                red_tiktok,
                cve_estatus_perfil
            FROM vw_perfil_institucional_completo
            WHERE cve_estatus_perfil = 'ACTIVO'
        ");

        // 3. Stored Procedure para actualizar firma del director
        DB::statement("DROP PROCEDURE IF EXISTS sp_actualizar_firma_director");
        DB::statement("
            CREATE PROCEDURE sp_actualizar_firma_director(
                IN p_clave_plantel VARCHAR(20),
                IN p_ruta_firma VARCHAR(255)
            )
            BEGIN
                UPDATE perfil_institucional_itnn
                SET firma_director = p_ruta_firma,
                    updated_at = NOW()
                WHERE clave_plantel = p_clave_plantel;

                SELECT 'OK' AS estatus, 'Firma digital de dirección actualizada correctamente.' AS mensaje;
            END
        ");

        // 4. Stored Procedure para actualizar datos escolares del estudiante
        DB::statement("DROP PROCEDURE IF EXISTS sp_actualizar_datos_escolares_alumno");
        DB::statement("
            CREATE PROCEDURE sp_actualizar_datos_escolares_alumno(
                IN p_curp CHAR(18),
                IN p_numero_control VARCHAR(50),
                IN p_semestre INT,
                IN p_telefono VARCHAR(15)
            )
            BEGIN
                -- 1. Actualizar tabla alumnos
                UPDATE alumnos
                SET numero_control_ems = TRIM(p_numero_control),
                    semestre = p_semestre
                WHERE curp = p_curp;

                -- 2. Actualizar teléfono en personas si se proporciona
                IF p_telefono IS NOT NULL AND TRIM(p_telefono) != '' THEN
                    UPDATE personas
                    SET telefono = TRIM(p_telefono)
                    WHERE curp = p_curp;
                END IF;

                SELECT 'OK' AS estatus, 'Datos escolares del alumno actualizados exitosamente.' AS mensaje;
            END
        ");
    }

    public function down(): void
    {
        DB::statement("DROP PROCEDURE IF EXISTS sp_actualizar_datos_escolares_alumno");
        DB::statement("DROP PROCEDURE IF EXISTS sp_actualizar_firma_director");
    }
};
