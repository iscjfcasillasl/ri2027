<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * PLA-059 · Fase 5b.7: Planteles EMS Controller por Vistas y Stored Procedures.
 *
 * Desacopla las operaciones de lectura y escritura de PlantelesEmsController
 * mediante vistas de consulta optimizadas y procedimientos almacenados transaccionales.
 */
return new class extends Migration
{
    private const VERSION = '5FN-5.6';

    public function up(): void
    {
        $this->crearVistas();
        $this->crearProcedimientos();
        $this->registrarVersion();
    }

    public function down(): void
    {
        foreach ([
            'sp_actualizar_logotipo_subsistema',
            'sp_actualizar_datos_plantel_general',
            'sp_conmutar_participacion_plantel',
            'sp_quitar_o_eliminar_participacion_plantel',
            'sp_obtener_metricas_planteles_ems',
        ] as $sp) {
            DB::unprepared("DROP PROCEDURE IF EXISTS {$sp}");
        }

        foreach ([
            'vw_planteles_detalle_completo',
            'vw_planteles_participantes_convocatoria',
            'vw_cat_subsistemas_activos',
            'vw_fases_convocatoria',
            'vw_convocatorias_activas',
        ] as $vista) {
            DB::statement("DROP VIEW IF EXISTS {$vista}");
        }

        if (Schema::hasTable('esquema_versiones')) {
            DB::table('esquema_versiones')->where('codigo_version', self::VERSION)->delete();
            DB::table('esquema_versiones')->update(['es_actual' => 0]);
            DB::table('esquema_versiones')->where('codigo_version', '5FN-5.5')->update(['es_actual' => 1]);
        }
    }

    private function crearVistas(): void
    {
        // 1. Convocatorias activas
        DB::statement("CREATE OR REPLACE VIEW vw_convocatorias_activas AS
            SELECT codigo_convocatoria, nombre, anio, periodo, lema,
                   fecha_inicio_inscripcion, fecha_cierre_inscripcion, fecha_evento, activo
            FROM convocatorias
            WHERE activo = 1");

        // 2. Fases de convocatorias
        DB::statement("CREATE OR REPLACE VIEW vw_fases_convocatoria AS
            SELECT codigo_fase, codigo_convocatoria, numero_fase, nombre, fecha_inicio, fecha_fin, activa
            FROM fases_convocatoria");

        // 3. Catálogo de subsistemas activos
        DB::statement("CREATE OR REPLACE VIEW vw_cat_subsistemas_activos AS
            SELECT cve_subsistema, nombre_subsistema, siglas, ruta_logotipo, tipo_sostenimiento, activo, deleted_at
            FROM cat_subsistemas
            WHERE activo = 1 AND deleted_at IS NULL");

        // 4. Planteles participantes por convocatoria
        DB::statement("CREATE OR REPLACE VIEW vw_planteles_participantes_convocatoria AS
            SELECT cpp.codigo_convocatoria,
                   cpp.clave_plantel,
                   cpp.codigo_estado AS estado_participacion,
                   cpp.codigo_estado,
                   p.nombre AS nombre_plantel,
                   p.nombre,
                   v.estado,
                   v.entidad,
                   v.municipio,
                   v.localidad,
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

        // 5. Detalle completo de plantel EMS
        DB::statement("CREATE OR REPLACE VIEW vw_planteles_detalle_completo AS
            SELECT p.clave_plantel,
                   p.nombre AS nombre_plantel,
                   p.nombre,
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
    }

    private function crearProcedimientos(): void
    {
        // 1. sp_obtener_metricas_planteles_ems
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_obtener_metricas_planteles_ems');
        DB::unprepared("
            CREATE PROCEDURE sp_obtener_metricas_planteles_ems(
                IN p_codigo_convocatoria VARCHAR(30)
            )
            BEGIN
                DECLARE v_total_planteles INT DEFAULT 0;
                DECLARE v_total_participantes INT DEFAULT 0;
                DECLARE v_estados_representados INT DEFAULT 0;
                DECLARE v_planteles_inscritos INT DEFAULT 0;
                DECLARE v_participantes_activos INT DEFAULT 0;
                DECLARE v_subsistemas_participantes INT DEFAULT 0;

                SELECT COUNT(*) INTO v_total_planteles
                FROM planteles_medio_superior
                WHERE deleted_at IS NULL;

                SELECT COUNT(*) INTO v_total_participantes
                FROM planteles_medio_superior
                WHERE participa_evento = 1 AND deleted_at IS NULL;

                SELECT COUNT(DISTINCT estado) INTO v_estados_representados
                FROM vw_planteles_medio_superior_detalle
                WHERE activo = 1 AND estado IS NOT NULL AND estado <> '';

                IF p_codigo_convocatoria IS NOT NULL AND p_codigo_convocatoria <> '' THEN
                    SELECT COUNT(*) INTO v_planteles_inscritos
                    FROM convocatoria_planteles_participantes
                    WHERE codigo_convocatoria = p_codigo_convocatoria
                      AND codigo_estado IN ('PROP', 'CONF');

                    SELECT COUNT(*) INTO v_participantes_activos
                    FROM convocatoria_planteles_participantes
                    WHERE codigo_convocatoria = p_codigo_convocatoria
                      AND codigo_estado = 'CONF';

                    SELECT COUNT(DISTINCT p.codigo_subsistema) INTO v_subsistemas_participantes
                    FROM convocatoria_planteles_participantes cpp
                    JOIN planteles_medio_superior p ON p.clave_plantel = cpp.clave_plantel
                    WHERE cpp.codigo_convocatoria = p_codigo_convocatoria
                      AND cpp.codigo_estado IN ('PROP', 'CONF')
                      AND p.deleted_at IS NULL;
                END IF;

                SELECT v_total_planteles AS total_planteles,
                       v_total_participantes AS total_participantes,
                       v_estados_representados AS estados_representados,
                       v_planteles_inscritos AS planteles_inscritos,
                       v_participantes_activos AS participantes_activos,
                       v_subsistemas_participantes AS subsistemas_participantes;
            END
        ");

        // 2. sp_quitar_o_eliminar_participacion_plantel
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_quitar_o_eliminar_participacion_plantel');
        DB::unprepared("
            CREATE PROCEDURE sp_quitar_o_eliminar_participacion_plantel(
                IN p_codigo_convocatoria VARCHAR(30),
                IN p_clave_plantel VARCHAR(30),
                IN p_curp_usuario CHAR(18),
                IN p_motivo VARCHAR(255)
            )
            BEGIN
                DECLARE v_alumnos INT DEFAULT 0;
                DECLARE v_modo VARCHAR(20) DEFAULT 'ninguno';

                SELECT COUNT(*) INTO v_alumnos
                FROM inscripciones
                WHERE clave_plantel = p_clave_plantel
                  AND codigo_convocatoria = p_codigo_convocatoria
                  AND codigo_estado <> 'IC';

                IF v_alumnos > 0 THEN
                    UPDATE convocatoria_planteles_participantes
                    SET codigo_estado = 'BAJA',
                        curp_valido_por = COALESCE(p_curp_usuario, curp_valido_por),
                        observaciones = CONCAT(COALESCE(observaciones, ''), ' | ', COALESCE(p_motivo, 'Baja PLA-055 con alumnos inscritos'))
                    WHERE codigo_convocatoria = p_codigo_convocatoria
                      AND clave_plantel = p_clave_plantel;
                    SET v_modo = 'baja';
                ELSE
                    DELETE FROM convocatoria_planteles_participantes
                    WHERE codigo_convocatoria = p_codigo_convocatoria
                      AND clave_plantel = p_clave_plantel;
                    SET v_modo = 'eliminado';
                END IF;

                SELECT v_modo AS modo, v_alumnos AS alumnos_inscritos;
            END
        ");

        // 3. sp_conmutar_participacion_plantel
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_conmutar_participacion_plantel');
        DB::unprepared("
            CREATE PROCEDURE sp_conmutar_participacion_plantel(
                IN p_clave_plantel VARCHAR(30),
                IN p_participa TINYINT
            )
            BEGIN
                UPDATE planteles_medio_superior
                SET participa_evento = p_participa
                WHERE clave_plantel = p_clave_plantel;
            END
        ");

        // 4. sp_actualizar_datos_plantel_general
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

        // 5. sp_actualizar_logotipo_subsistema
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_actualizar_logotipo_subsistema');
        DB::unprepared("
            CREATE PROCEDURE sp_actualizar_logotipo_subsistema(
                IN p_cve_subsistema VARCHAR(50),
                IN p_ruta_logotipo VARCHAR(255)
            )
            BEGIN
                UPDATE cat_subsistemas
                SET ruta_logotipo = p_ruta_logotipo
                WHERE cve_subsistema = p_cve_subsistema;
            END
        ");
    }

    private function registrarVersion(): void
    {
        if (! Schema::hasTable('esquema_versiones')) {
            return;
        }

        DB::table('esquema_versiones')->update(['es_actual' => 0]);
        DB::table('esquema_versiones')->updateOrInsert(
            ['codigo_version' => self::VERSION],
            [
                'descripcion' => 'PLA-059 Fase 5b.7: Planteles EMS Controller por Vistas/SP',
                'fecha_aplicacion' => now(),
                'es_actual' => 1,
            ]
        );
    }
};
