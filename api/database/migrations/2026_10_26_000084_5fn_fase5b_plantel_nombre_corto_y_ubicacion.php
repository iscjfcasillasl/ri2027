<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Incorpora nombre_corto a planteles_medio_superior y planteles_configuracion,
     * expone nombre_asentamiento y tipo_asentamiento en las vistas de planteles
     * y actualiza sp_actualizar_datos_plantel_general.
     */
    public function up(): void
    {
        // 1. Agregar columna nombre_corto a planteles_medio_superior si no existe
        if (Schema::hasTable('planteles_medio_superior') && !Schema::hasColumn('planteles_medio_superior', 'nombre_corto')) {
            Schema::table('planteles_medio_superior', function (Blueprint $table) {
                $table->string('nombre_corto', 100)->nullable()->after('nombre')->comment('Nombre corto o siglas del plantel');
            });
        }

        // 2. Agregar columna nombre_corto a planteles_configuracion si no existe
        if (Schema::hasTable('planteles_configuracion') && !Schema::hasColumn('planteles_configuracion', 'nombre_corto')) {
            Schema::table('planteles_configuracion', function (Blueprint $table) {
                $table->string('nombre_corto', 100)->nullable()->after('nombre_institucion')->comment('Nombre corto o siglas del plantel');
            });
        }

        // 3. Actualizar vista vw_planteles_participantes_convocatoria
        DB::statement("CREATE OR REPLACE VIEW vw_planteles_participantes_convocatoria AS
            SELECT cpp.codigo_convocatoria,
                   cpp.clave_plantel,
                   cpp.codigo_estado AS estado_participacion,
                   cpp.codigo_estado,
                   p.nombre AS nombre_plantel,
                   p.nombre,
                   p.nombre_corto,
                   v.estado,
                   v.entidad,
                   v.municipio,
                   v.localidad,
                   v.nombre_asentamiento,
                   v.tipo_asentamiento,
                   v.codigo_postal,
                   v.id_asentamiento,
                   p.codigo_subsistema,
                   p.tipo_sostenimiento,
                   p.participa_evento,
                   p.activo,
                   p.deleted_at,
                   COALESCE(cs.siglas, v.siglas_subsistema, p.codigo_subsistema, 'EMS') AS siglas_subsistema,
                   COALESCE(cs.nombre_subsistema, v.nombre_subsistema, p.codigo_subsistema) AS nombre_subsistema,
                   cs.ruta_logotipo AS logo_subsistema,
                   cfg.ruta_logotipo AS logo_plantel,
                   cfg.telefono_contacto,
                   cfg.correo_contacto,
                   cfg.sitio_web,
                   cfg.curp_director_actual,
                   cfg.nombre_director_manual,
                   COALESCE(TRIM(CONCAT(COALESCE(dir.nombre, ''), ' ', COALESCE(dir.primer_apellido, ''), IFNULL(CONCAT(' ', dir.segundo_apellido), ''))), cfg.nombre_director_manual) AS nombre_director,
                   cs.cve_subsistema
            FROM convocatoria_planteles_participantes cpp
            JOIN planteles_medio_superior p ON p.clave_plantel = cpp.clave_plantel
            LEFT JOIN vw_planteles_medio_superior_detalle v ON v.clave_plantel = p.clave_plantel
            LEFT JOIN cat_subsistemas cs ON cs.cve_subsistema = p.codigo_subsistema
            LEFT JOIN planteles_configuracion cfg ON cfg.clave_plantel = p.clave_plantel
            LEFT JOIN personas dir ON dir.curp = cfg.curp_director_actual");

        // 4. Actualizar vista vw_planteles_detalle_completo
        DB::statement("CREATE OR REPLACE VIEW vw_planteles_detalle_completo AS
            SELECT p.clave_plantel,
                   p.nombre AS nombre_plantel,
                   p.nombre,
                   p.nombre_corto,
                   v.estado,
                   v.entidad,
                   v.municipio,
                   v.localidad,
                   v.nombre_asentamiento,
                   v.tipo_asentamiento,
                   COALESCE(p.codigo_postal, v.codigo_postal) AS codigo_postal,
                   COALESCE(p.id_asentamiento, v.id_asentamiento) AS id_asentamiento,
                   p.codigo_subsistema,
                   p.tipo_sostenimiento,
                   p.participa_evento,
                   p.activo,
                   p.deleted_at,
                   COALESCE(cs.siglas, v.siglas_subsistema, p.codigo_subsistema, 'EMS') AS siglas_subsistema,
                   COALESCE(cs.nombre_subsistema, v.nombre_subsistema, p.codigo_subsistema) AS nombre_subsistema,
                   cs.ruta_logotipo AS logo_subsistema,
                   COALESCE(p.calle_y_numero, cfg.calle_y_numero) AS calle_y_numero,
                   COALESCE(p.telefono_contacto, cfg.telefono_contacto) AS telefono_contacto,
                   COALESCE(p.correo_contacto, cfg.correo_contacto) AS correo_contacto,
                   cfg.ruta_logotipo AS logo_plantel,
                   cfg.sitio_web,
                   cfg.curp_director_actual,
                   cfg.nombre_director_manual,
                   dir.nombre AS director_nombre,
                   dir.primer_apellido AS director_primer_apellido,
                   dir.segundo_apellido AS director_segundo_apellido,
                   COALESCE(dir.correo_electronico, dd.correo_institucional, cfg.correo_contacto) AS director_correo,
                   COALESCE(TRIM(CONCAT(COALESCE(dir.nombre, ''), ' ', COALESCE(dir.primer_apellido, ''), IFNULL(CONCAT(' ', dir.segundo_apellido), ''))), cfg.nombre_director_manual) AS nombre_director,
                   cs.cve_subsistema
            FROM planteles_medio_superior p
            LEFT JOIN vw_planteles_medio_superior_detalle v ON v.clave_plantel = p.clave_plantel
            LEFT JOIN cat_subsistemas cs ON cs.cve_subsistema = p.codigo_subsistema
            LEFT JOIN planteles_configuracion cfg ON cfg.clave_plantel = p.clave_plantel
            LEFT JOIN personas dir ON dir.curp = cfg.curp_director_actual
            LEFT JOIN directores dd ON dd.curp = cfg.curp_director_actual");

        // 5. Actualizar procedimiento sp_actualizar_datos_plantel_general con p_nombre_corto
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_actualizar_datos_plantel_general');
        DB::unprepared("
            CREATE PROCEDURE sp_actualizar_datos_plantel_general(
                IN p_clave_plantel VARCHAR(30),
                IN p_nombre VARCHAR(350),
                IN p_nombre_corto VARCHAR(100),
                IN p_tipo_sostenimiento VARCHAR(20),
                IN p_codigo_subsistema VARCHAR(50),
                IN p_codigo_postal VARCHAR(5),
                IN p_id_asentamiento VARCHAR(10),
                IN p_calle_y_numero VARCHAR(180),
                IN p_telefono_contacto VARCHAR(25),
                IN p_correo_contacto VARCHAR(150),
                IN p_sitio_web VARCHAR(255),
                IN p_curp_director VARCHAR(18),
                IN p_nombre_director_manual VARCHAR(180),
                IN p_participa_evento TINYINT,
                IN p_ruta_logotipo VARCHAR(255)
            )
            BEGIN
                UPDATE planteles_medio_superior
                SET nombre = COALESCE(p_nombre, nombre),
                    nombre_corto = COALESCE(p_nombre_corto, nombre_corto),
                    tipo_sostenimiento = COALESCE(p_tipo_sostenimiento, tipo_sostenimiento),
                    codigo_subsistema = COALESCE(p_codigo_subsistema, codigo_subsistema),
                    codigo_postal = COALESCE(p_codigo_postal, codigo_postal),
                    id_asentamiento = COALESCE(p_id_asentamiento, id_asentamiento),
                    calle_y_numero = COALESCE(p_calle_y_numero, calle_y_numero),
                    telefono_contacto = COALESCE(p_telefono_contacto, telefono_contacto),
                    correo_contacto = COALESCE(p_correo_contacto, correo_contacto),
                    participa_evento = COALESCE(p_participa_evento, participa_evento)
                WHERE clave_plantel = p_clave_plantel;

                INSERT INTO planteles_configuracion (
                    clave_plantel, nombre_corto, codigo_postal, id_asentamiento, calle_y_numero,
                    telefono_contacto, correo_contacto, sitio_web,
                    curp_director_actual, nombre_director_manual,
                    ruta_logotipo, fecha_verificacion_datos, deleted_at
                ) VALUES (
                    p_clave_plantel, p_nombre_corto, p_codigo_postal, p_id_asentamiento, p_calle_y_numero,
                    p_telefono_contacto, p_correo_contacto, p_sitio_web,
                    p_curp_director, p_nombre_director_manual,
                    p_ruta_logotipo, NOW(), NULL
                )
                ON DUPLICATE KEY UPDATE
                    nombre_corto = COALESCE(p_nombre_corto, nombre_corto),
                    codigo_postal = COALESCE(p_codigo_postal, codigo_postal),
                    id_asentamiento = COALESCE(p_id_asentamiento, id_asentamiento),
                    calle_y_numero = COALESCE(p_calle_y_numero, calle_y_numero),
                    telefono_contacto = COALESCE(p_telefono_contacto, telefono_contacto),
                    correo_contacto = COALESCE(p_correo_contacto, correo_contacto),
                    sitio_web = COALESCE(p_sitio_web, sitio_web),
                    curp_director_actual = p_curp_director,
                    nombre_director_manual = COALESCE(p_nombre_director_manual, nombre_director_manual),
                    ruta_logotipo = COALESCE(p_ruta_logotipo, ruta_logotipo),
                    fecha_verificacion_datos = NOW(),
                    deleted_at = NULL;
            END
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Procedimiento previo (14 parámetros)
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_actualizar_datos_plantel_general');
        DB::unprepared("
            CREATE PROCEDURE sp_actualizar_datos_plantel_general(
                IN p_clave_plantel VARCHAR(30),
                IN p_nombre VARCHAR(350),
                IN p_tipo_sostenimiento VARCHAR(20),
                IN p_codigo_subsistema VARCHAR(50),
                IN p_codigo_postal VARCHAR(5),
                IN p_id_asentamiento VARCHAR(10),
                IN p_calle_y_numero VARCHAR(180),
                IN p_telefono_contacto VARCHAR(25),
                IN p_correo_contacto VARCHAR(150),
                IN p_sitio_web VARCHAR(255),
                IN p_curp_director VARCHAR(18),
                IN p_nombre_director_manual VARCHAR(180),
                IN p_participa_evento TINYINT,
                IN p_ruta_logotipo VARCHAR(255)
            )
            BEGIN
                UPDATE planteles_medio_superior
                SET nombre = COALESCE(p_nombre, nombre),
                    tipo_sostenimiento = COALESCE(p_tipo_sostenimiento, tipo_sostenimiento),
                    codigo_subsistema = COALESCE(p_codigo_subsistema, codigo_subsistema),
                    codigo_postal = COALESCE(p_codigo_postal, codigo_postal),
                    id_asentamiento = COALESCE(p_id_asentamiento, id_asentamiento),
                    calle_y_numero = COALESCE(p_calle_y_numero, calle_y_numero),
                    telefono_contacto = COALESCE(p_telefono_contacto, telefono_contacto),
                    correo_contacto = COALESCE(p_correo_contacto, correo_contacto),
                    participa_evento = COALESCE(p_participa_evento, participa_evento)
                WHERE clave_plantel = p_clave_plantel;

                INSERT INTO planteles_configuracion (
                    clave_plantel, codigo_postal, id_asentamiento, calle_y_numero,
                    telefono_contacto, correo_contacto, sitio_web,
                    curp_director_actual, nombre_director_manual,
                    ruta_logotipo, fecha_verificacion_datos, deleted_at
                ) VALUES (
                    p_clave_plantel, p_codigo_postal, p_id_asentamiento, p_calle_y_numero,
                    p_telefono_contacto, p_correo_contacto, p_sitio_web,
                    p_curp_director, p_nombre_director_manual,
                    p_ruta_logotipo, NOW(), NULL
                )
                ON DUPLICATE KEY UPDATE
                    codigo_postal = COALESCE(p_codigo_postal, codigo_postal),
                    id_asentamiento = COALESCE(p_id_asentamiento, id_asentamiento),
                    calle_y_numero = COALESCE(p_calle_y_numero, calle_y_numero),
                    telefono_contacto = COALESCE(p_telefono_contacto, telefono_contacto),
                    correo_contacto = COALESCE(p_correo_contacto, correo_contacto),
                    sitio_web = COALESCE(p_sitio_web, sitio_web),
                    curp_director_actual = p_curp_director,
                    nombre_director_manual = COALESCE(p_nombre_director_manual, nombre_director_manual),
                    ruta_logotipo = COALESCE(p_ruta_logotipo, ruta_logotipo),
                    fecha_verificacion_datos = NOW(),
                    deleted_at = NULL;
            END
        ");

        if (Schema::hasColumn('planteles_medio_superior', 'nombre_corto')) {
            Schema::table('planteles_medio_superior', function (Blueprint $table) {
                $table->dropColumn('nombre_corto');
            });
        }
        if (Schema::hasColumn('planteles_configuracion', 'nombre_corto')) {
            Schema::table('planteles_configuracion', function (Blueprint $table) {
                $table->dropColumn('nombre_corto');
            });
        }
    }
};
