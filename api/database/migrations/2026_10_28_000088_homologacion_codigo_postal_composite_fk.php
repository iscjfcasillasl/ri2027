<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Homologación de Nomenclatura codigo_postal y Clave Primaria/Foránea Compuesta (PLA-058 / PLA-070).
     */
    public function up(): void
    {
        $db = config('database.connections.mysql.database');

        // Helper para comprobar existencia de restricciones
        $constraintExists = function (string $table, string $constraint) use ($db): bool {
            $res = DB::select(
                "SELECT 1 FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND CONSTRAINT_NAME = ?",
                [$db, $table, $constraint]
            );
            return !empty($res);
        };

        // Helper para comprobar existencia de columnas
        $columnExists = function (string $table, string $column) use ($db): bool {
            $res = DB::select(
                "SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?",
                [$db, $table, $column]
            );
            return !empty($res);
        };

        // 1. Armonización previa de datos para el plantel sede ITNN (18DIT0002Z)
        DB::statement("
            UPDATE perfil_institucional_itnn 
            SET id_asentamiento = '01Y80', codigo_postal = '63610', colonia_comunidad = 'El Venado', municipio = 'Ruiz', estado = 'Nayarit' 
            WHERE clave_plantel = '18DIT0002Z'
        ");

        DB::statement("
            UPDATE planteles_medio_superior 
            SET id_asentamiento = '01Y80', codigo_postal = '63610' 
            WHERE clave_plantel = '18DIT0002Z'
        ");

        // 2. Eliminación segura de claves foráneas entrantes hacia asentamientos y codigos_postales
        if ($constraintExists('perfil_institucional_itnn', 'fk_perfil_inst_asenta')) {
            DB::statement("ALTER TABLE perfil_institucional_itnn DROP FOREIGN KEY fk_perfil_inst_asenta");
        }
        if ($constraintExists('planteles_medio_superior', 'planteles_medio_superior_id_asentamiento_foreign')) {
            DB::statement("ALTER TABLE planteles_medio_superior DROP FOREIGN KEY planteles_medio_superior_id_asentamiento_foreign");
        }
        if ($constraintExists('personas', 'personas_id_asentamiento_foreign')) {
            DB::statement("ALTER TABLE personas DROP FOREIGN KEY personas_id_asentamiento_foreign");
        }
        if ($constraintExists('asentamientos', 'asentamientos_id_cp_foreign')) {
            DB::statement("ALTER TABLE asentamientos DROP FOREIGN KEY asentamientos_id_cp_foreign");
        }

        // 3. Entidad codigos_postales: renombrar id_cp a codigo_postal (NOT NULL)
        if ($columnExists('codigos_postales', 'id_cp')) {
            DB::statement("ALTER TABLE codigos_postales CHANGE COLUMN id_cp codigo_postal VARCHAR(5) NOT NULL");
        }

        // 4. Entidad asentamientos: renombrar id_cp a codigo_postal y definir PRIMARY KEY (id_asentamiento, codigo_postal)
        if ($columnExists('asentamientos', 'id_cp')) {
            DB::statement("ALTER TABLE asentamientos CHANGE COLUMN id_cp codigo_postal VARCHAR(5) NOT NULL");
        }

        // Verificar si la PK ya es compuesta
        $pkCols = DB::select("
            SELECT COLUMN_NAME FROM information_schema.KEY_COLUMN_USAGE 
            WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'asentamientos' AND CONSTRAINT_NAME = 'PRIMARY' 
            ORDER BY ORDINAL_POSITION
        ", [$db]);
        $pkColNames = array_map(fn($r) => $r->COLUMN_NAME, $pkCols);

        if ($pkColNames !== ['id_asentamiento', 'codigo_postal']) {
            DB::statement("ALTER TABLE asentamientos DROP PRIMARY KEY, ADD PRIMARY KEY (id_asentamiento, codigo_postal)");
        }

        // Asegurar clave única en id_asentamiento para permitir referencias simples si aplica
        $ukExists = DB::select("
            SELECT 1 FROM information_schema.STATISTICS 
            WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'asentamientos' AND INDEX_NAME = 'uk_asentamientos_id'
        ", [$db]);
        if (empty($ukExists)) {
            DB::statement("ALTER TABLE asentamientos ADD UNIQUE KEY uk_asentamientos_id (id_asentamiento)");
        }

        // Reconfigurar clave foránea de asentamientos hacia codigos_postales
        if (!$constraintExists('asentamientos', 'fk_asentamientos_codigo_postal')) {
            DB::statement("ALTER TABLE asentamientos ADD CONSTRAINT fk_asentamientos_codigo_postal FOREIGN KEY (codigo_postal) REFERENCES codigos_postales (codigo_postal) ON UPDATE CASCADE");
        }

        // 5. Entidad perfil_institucional_itnn: declarar NOT NULL y clave foránea compuesta
        DB::statement("ALTER TABLE perfil_institucional_itnn MODIFY COLUMN id_asentamiento VARCHAR(5) NOT NULL, MODIFY COLUMN codigo_postal VARCHAR(5) NOT NULL");
        if (!$constraintExists('perfil_institucional_itnn', 'fk_perfil_inst_asentamiento_cp')) {
            DB::statement("ALTER TABLE perfil_institucional_itnn ADD CONSTRAINT fk_perfil_inst_asentamiento_cp FOREIGN KEY (id_asentamiento, codigo_postal) REFERENCES asentamientos (id_asentamiento, codigo_postal) ON UPDATE CASCADE");
        }

        // 6. Entidad planteles_medio_superior: declarar NOT NULL y clave foránea compuesta
        DB::statement("ALTER TABLE planteles_medio_superior MODIFY COLUMN id_asentamiento VARCHAR(5) NOT NULL, MODIFY COLUMN codigo_postal VARCHAR(5) NOT NULL");
        if (!$constraintExists('planteles_medio_superior', 'fk_planteles_ems_asentamiento_cp')) {
            DB::statement("ALTER TABLE planteles_medio_superior ADD CONSTRAINT fk_planteles_ems_asentamiento_cp FOREIGN KEY (id_asentamiento, codigo_postal) REFERENCES asentamientos (id_asentamiento, codigo_postal) ON UPDATE CASCADE");
        }

        // 7. Re-vincular relación foránea de personas
        if (!$constraintExists('personas', 'personas_id_asentamiento_foreign')) {
            DB::statement("ALTER TABLE personas ADD CONSTRAINT personas_id_asentamiento_foreign FOREIGN KEY (id_asentamiento) REFERENCES asentamientos (id_asentamiento) ON UPDATE CASCADE ON DELETE SET NULL");
        }

        // 8. Recrear Vistas SQL dependientes adaptadas a codigo_postal
        DB::statement("
            CREATE OR REPLACE VIEW cat_asentamientos AS
            SELECT
                id_asentamiento AS cve_asentamiento,
                codigo_postal AS codigo_postal,
                nombre_asentamiento AS nombre_asentamiento
            FROM asentamientos
        ");

        DB::statement("
            CREATE OR REPLACE VIEW vista_consulta_codigo_postal AS
            SELECT
                CAST(LPAD(cp.cp_oficial, 5, '0') AS CHAR(5) CHARSET utf8mb4) COLLATE utf8mb4_unicode_ci AS codigo_postal,
                ase.id_asentamiento AS id_asentamiento,
                ase.nombre_asentamiento AS asentamiento,
                ta.nombre_tipo_asenta AS tipo_asentamiento,
                mun.nombre_municipio AS municipio,
                est.nombre_estado AS estado,
                COALESCE(ciu.nombre_ciudad, mun.nombre_municipio) AS ciudad,
                COALESCE(cp.zona, 'Urbano') AS zona,
                mun.id_municipio AS clave_municipio,
                est.id_estado AS clave_estado
            FROM codigos_postales cp
            JOIN asentamientos ase ON ase.codigo_postal = cp.codigo_postal
            JOIN geo_municipios mun ON mun.id_municipio = ase.id_municipio
            JOIN geo_estados est ON est.id_estado = mun.id_estado
            LEFT JOIN geo_ciudades ciu ON ciu.id_ciudad = ase.id_ciudad
            JOIN geo_tipos_asentamiento ta ON ta.id_tipo_asenta = ase.id_tipo_asenta
        ");

        DB::statement("
            CREATE OR REPLACE VIEW vw_cat_asentamientos AS
            SELECT
                id_asentamiento,
                codigo_postal,
                nombre_asentamiento,
                id_tipo_asenta,
                id_municipio,
                id_ciudad
            FROM asentamientos
        ");

        DB::statement("
            CREATE OR REPLACE VIEW vw_alumnos_coordinador_plantel AS
            SELECT
                i.folio_inscripcion,
                i.folio_participante_evento,
                i.curp_alumno,
                TRIM(CONCAT(p.nombre, ' ', p.primer_apellido, ' ', COALESCE(p.segundo_apellido, ''))) AS nombre_completo,
                p.nombre,
                p.primer_apellido,
                p.segundo_apellido,
                p.correo_electronico,
                p.telefono,
                p.codigo_genero,
                p.fecha_nacimiento,
                pl.clave_plantel,
                pl.nombre AS nombre_plantel,
                COALESCE(m.nombre_municipio, 'Nayarit') AS municipio_plantel,
                COALESCE(e.nombre_estado, 'Nayarit') AS estado_plantel,
                pl.codigo_subsistema,
                i.codigo_convocatoria,
                c.nombre AS nombre_convocatoria,
                i.fecha_inscripcion,
                i.codigo_estado AS estado_inscripcion,
                a.semestre,
                a.promedio_general,
                COALESCE(h.numero_control_ems, a.numero_control_ems) AS numero_control_ems,
                (SELECT MAX(h2.numero_control_ems) FROM historial_alumnos_plantel h2 WHERE h2.curp = i.curp_alumno AND h2.clave_plantel = i.clave_plantel) AS numero_control_historial,
                (SELECT GROUP_CONCAT(ie.codigo_eje SEPARATOR ', ') FROM inscripciones_ejes ie WHERE ie.folio_inscripcion = i.folio_inscripcion) AS ejes_inscritos
            FROM inscripciones i
            JOIN alumnos a ON a.curp = i.curp_alumno
            JOIN personas p ON p.curp = a.curp
            JOIN planteles_medio_superior pl ON pl.clave_plantel = i.clave_plantel
            LEFT JOIN asentamientos ase ON ase.id_asentamiento = pl.id_asentamiento AND ase.codigo_postal = pl.codigo_postal
            LEFT JOIN codigos_postales cp ON cp.codigo_postal = ase.codigo_postal
            LEFT JOIN cat_municipios m ON m.id_municipio = ase.id_municipio
            LEFT JOIN cat_estados e ON e.id_estado = m.id_estado
            JOIN convocatorias c ON c.codigo_convocatoria = i.codigo_convocatoria
            LEFT JOIN historial_alumnos_plantel h ON h.curp = i.curp_alumno AND h.clave_plantel = i.clave_plantel AND h.fecha_fin IS NULL
        ");

        DB::statement("
            CREATE OR REPLACE VIEW vw_planteles_medio_superior_detalle AS
            SELECT
                p.clave_plantel AS clave_plantel,
                p.clave_plantel AS cve_institucion,
                p.nombre AS nombre_plantel,
                p.nombre AS nombre,
                p.codigo_subsistema AS cve_subsistema,
                p.codigo_subsistema AS codigo_subsistema,
                COALESCE(s.nombre_subsistema, s.nombre, 'Sin subsistema') AS nombre_subsistema,
                COALESCE(s.siglas, p.codigo_subsistema) AS siglas_subsistema,
                p.id_asentamiento AS id_asentamiento,
                COALESCE(a.nombre_asentamiento, 'Centro') AS nombre_asentamiento,
                COALESCE(ta.nombre_tipo_asenta, 'Colonia') AS tipo_asentamiento,
                COALESCE(cp.cp_oficial, p.codigo_postal, '63000') AS codigo_postal,
                COALESCE(ci.nombre_ciudad, m.nombre_municipio, 'Localidad') AS localidad,
                COALESCE(m.id_municipio, '18001') AS id_municipio,
                COALESCE(m.nombre_municipio, 'Nayarit') AS municipio,
                COALESCE(e.id_estado, '18') AS id_estado,
                COALESCE(e.nombre_estado, 'Nayarit') AS estado,
                COALESCE(e.nombre_estado, 'Nayarit') AS entidad,
                COALESCE(e.siglas, 'NAY') AS estado_siglas,
                p.activo AS activo,
                p.activo AS es_activa,
                p.deleted_at AS deleted_at
            FROM planteles_medio_superior p
            LEFT JOIN cat_subsistemas s ON p.codigo_subsistema = s.cve_subsistema
            LEFT JOIN asentamientos a ON p.id_asentamiento = a.id_asentamiento AND p.codigo_postal = a.codigo_postal
            LEFT JOIN codigos_postales cp ON a.codigo_postal = cp.codigo_postal
            LEFT JOIN cat_municipios m ON a.id_municipio = m.id_municipio
            LEFT JOIN cat_estados e ON m.id_estado = e.id_estado
            LEFT JOIN cat_ciudades ci ON a.id_ciudad = ci.id_ciudad
            LEFT JOIN cat_tipos_asentamiento ta ON a.id_tipo_asenta = ta.id_tipo_asenta
            WHERE p.deleted_at IS NULL
        ");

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
                p.id_asentamiento,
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
            JOIN cat_estatus_perfil cep ON p.cve_estatus_perfil = cep.cve_estatus_perfil
            JOIN cat_estatus_cargo_director ecd ON p.cve_estatus_cargo = ecd.cve_estatus_cargo
            LEFT JOIN vw_perfil_institucional_recursos pr ON pr.clave_plantel = p.clave_plantel
        ");

        // 9. Actualización de sp_guardar_perfil_institucional con p_id_asentamiento
        DB::unprepared("
            DROP PROCEDURE IF EXISTS sp_guardar_perfil_institucional;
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
                        id_asentamiento          = p_id_asentamiento,
                        referencia_direccion     = p_referencia_direccion,
                        latitud                  = p_latitud,
                        longitud                 = p_longitud,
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
                        id_asentamiento, referencia_direccion, latitud, longitud, director_nombre,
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
                        p_id_asentamiento, p_referencia_direccion, p_latitud, p_longitud, p_director_nombre,
                        p_director_cargo, p_director_correo, p_director_telefono, p_director_extension,
                        p_director_fecha_inicio, p_director_fecha_fin, p_director_ruta_fotografia,
                        p_cve_estatus_cargo, p_red_facebook, p_red_twitter_x, p_red_instagram, p_red_youtube,
                        p_red_tiktok, p_red_otros, p_cve_estatus_perfil, p_curp_operador, p_curp_operador,
                        NOW(), NOW()
                    );
                END IF;

                UPDATE planteles_configuracion SET
                    nombre_institucion       = p_nombre_oficial,
                    siglas                   = p_nombre_corto,
                    codigo_postal            = p_codigo_postal,
                    id_asentamiento          = p_id_asentamiento,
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

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Reversión opcional
    }
};
