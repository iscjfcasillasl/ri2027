<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Asegurar entrada de módulo 'convocatorias' en cat_modulos si existe
        if (Schema::hasTable('cat_modulos')) {
            $cols = Schema::getColumnListing('cat_modulos');
            if (!DB::table('cat_modulos')->where('codigo_modulo', 'convocatorias')->exists()) {
                $row = ['codigo_modulo' => 'convocatorias', 'activo' => 1];
                if (in_array('nombre', $cols, true)) {
                    $row['nombre'] = 'Convocatorias y Fases';
                }
                if (in_array('titulo', $cols, true)) {
                    $row['titulo'] = 'Convocatorias y Fases';
                }
                if (in_array('categoria', $cols, true)) {
                    $row['categoria'] = 'GESTIÓN ACADÉMICA';
                }
                if (in_array('created_at', $cols, true)) {
                    $row['created_at'] = now();
                }
                if (in_array('updated_at', $cols, true)) {
                    $row['updated_at'] = now();
                }
                DB::table('cat_modulos')->insert($row);
            }
        }

        // 2. SP sp_guardar_periodo_coordinador (cierra periodo previo del plantel Y traslado si estaba activo en otro plantel)
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_guardar_periodo_coordinador');
        DB::unprepared("
            CREATE PROCEDURE sp_guardar_periodo_coordinador(
                IN p_clave_plantel VARCHAR(30),
                IN p_curp_coordinador CHAR(18),
                IN p_fecha_inicio DATE,
                IN p_oficio_designacion VARCHAR(100)
            )
            BEGIN
                DECLARE v_cerrados INT DEFAULT 0;

                -- Cerrar periodo activo vigente en el mismo plantel
                UPDATE plantel_coordinadores
                   SET codigo_estado = 'CONC', fecha_fin = p_fecha_inicio
                 WHERE clave_plantel = p_clave_plantel
                   AND codigo_estado = 'ACT';

                SET v_cerrados = ROW_COUNT();

                -- Si se autorizó traslado, concluir adscripción activa en otro plantel (1 coordinador = 1 plantel activo)
                UPDATE plantel_coordinadores
                   SET codigo_estado = 'CONC', fecha_fin = p_fecha_inicio
                 WHERE curp_coordinador = p_curp_coordinador
                   AND codigo_estado = 'ACT'
                   AND clave_plantel <> p_clave_plantel;

                SET v_cerrados = v_cerrados + ROW_COUNT();

                IF EXISTS (
                    SELECT 1 FROM plantel_coordinadores
                    WHERE clave_plantel = p_clave_plantel
                      AND curp_coordinador = p_curp_coordinador
                      AND fecha_inicio = p_fecha_inicio
                ) THEN
                    UPDATE plantel_coordinadores
                       SET fecha_fin = NULL, codigo_estado = 'ACT',
                           oficio_designacion = p_oficio_designacion
                     WHERE clave_plantel = p_clave_plantel
                       AND curp_coordinador = p_curp_coordinador
                       AND fecha_inicio = p_fecha_inicio;
                ELSE
                    INSERT INTO plantel_coordinadores (
                        clave_plantel, curp_coordinador, fecha_inicio, fecha_fin,
                        codigo_estado, oficio_designacion
                    ) VALUES (
                        p_clave_plantel, p_curp_coordinador, p_fecha_inicio, NULL,
                        'ACT', p_oficio_designacion
                    );
                END IF;

                SELECT p_clave_plantel AS clave_plantel,
                       p_curp_coordinador AS curp_coordinador,
                       p_fecha_inicio AS fecha_inicio,
                       'ACT' AS codigo_estado,
                       p_oficio_designacion AS oficio_designacion,
                       v_cerrados AS periodos_cerrados;
            END
        ");

        // 3. Ventanas de aplicación (activas e inactivas + soporte GLOBAL) y Ejes temáticos
        DB::unprepared("
            CREATE OR REPLACE VIEW vw_plantel_ventanas_eje AS
            SELECT
                pve.codigo_ventana_eje,
                pve.codigo_convocatoria,
                pve.clave_plantel,
                COALESCE(pm.nombre, IF(pve.clave_plantel = 'GLOBAL', 'Todos los Planteles (Global)', pve.clave_plantel)) AS nombre_plantel,
                COALESCE(pm.codigo_subsistema, IF(pve.clave_plantel = 'GLOBAL', 'GLOBAL', 'EMS')) AS codigo_subsistema,
                pve.codigo_eje,
                pve.fecha_apertura,
                pve.fecha_cierre,
                pve.tolerancia_minutos,
                pve.curp_autorizo,
                pve.activo
            FROM plantel_ventana_eje pve
            LEFT JOIN planteles_medio_superior pm ON pm.clave_plantel = pve.clave_plantel
            ORDER BY pve.fecha_apertura
        ");

        DB::unprepared("
            CREATE OR REPLACE VIEW vw_horarios_ventanas_resumen AS
            SELECT
                v.codigo_ventana_eje,
                v.clave_plantel,
                v.nombre_plantel,
                v.codigo_subsistema,
                v.codigo_convocatoria,
                v.codigo_eje,
                COALESCE(e.nombre, IF(v.codigo_eje = 'GLOBAL', 'Todos los Ejes Temáticos (Global)', v.codigo_eje)) AS nombre_eje,
                v.fecha_apertura,
                v.fecha_cierre,
                v.tolerancia_minutos,
                v.activo,
                IF(v.activo = 1 AND CURRENT_TIMESTAMP() BETWEEN v.fecha_apertura AND v.fecha_cierre, 1, 0) AS ventana_abierta_ahora
            FROM vw_plantel_ventanas_eje v
            LEFT JOIN cat_ejes_conocimiento e ON e.codigo_eje = v.codigo_eje
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_conmutar_ventana_plantel_eje');
        DB::unprepared("
            CREATE PROCEDURE sp_conmutar_ventana_plantel_eje(
                IN p_codigo_ventana VARCHAR(50),
                IN p_activo TINYINT
            )
            BEGIN
                IF NOT EXISTS (SELECT 1 FROM plantel_ventana_eje WHERE codigo_ventana_eje = p_codigo_ventana) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La ventana de aplicación especificada no existe.';
                END IF;
                UPDATE plantel_ventana_eje
                   SET activo = p_activo,
                       updated_at = NOW()
                 WHERE codigo_ventana_eje = p_codigo_ventana;

                SELECT codigo_ventana_eje, activo FROM plantel_ventana_eje WHERE codigo_ventana_eje = p_codigo_ventana LIMIT 1;
            END
        ");

        DB::unprepared("
            CREATE OR REPLACE VIEW vw_cat_ejes_conocimiento_todos AS
            SELECT codigo_eje, nombre, descripcion, activo
            FROM cat_ejes_conocimiento
            ORDER BY activo DESC, nombre ASC
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_guardar_eje_conocimiento');
        DB::unprepared("
            CREATE PROCEDURE sp_guardar_eje_conocimiento(
                IN p_codigo_eje VARCHAR(20),
                IN p_nombre VARCHAR(100),
                IN p_descripcion VARCHAR(255),
                IN p_activo TINYINT
            )
            BEGIN
                IF TRIM(COALESCE(p_codigo_eje, '')) = '' OR TRIM(COALESCE(p_nombre, '')) = '' THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La clave y el nombre del eje temático son obligatorios.';
                END IF;

                INSERT INTO cat_ejes_conocimiento (codigo_eje, nombre, descripcion, activo)
                VALUES (UPPER(TRIM(p_codigo_eje)), TRIM(p_nombre), NULLIF(TRIM(COALESCE(p_descripcion, '')), ''), COALESCE(p_activo, 1))
                ON DUPLICATE KEY UPDATE
                    nombre = VALUES(nombre),
                    descripcion = VALUES(descripcion),
                    activo = VALUES(activo);

                SELECT codigo_eje, nombre, descripcion, activo
                FROM cat_ejes_conocimiento
                WHERE codigo_eje = UPPER(TRIM(p_codigo_eje))
                LIMIT 1;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_conmutar_eje_conocimiento');
        DB::unprepared("
            CREATE PROCEDURE sp_conmutar_eje_conocimiento(
                IN p_codigo_eje VARCHAR(20),
                IN p_activo TINYINT
            )
            BEGIN
                IF NOT EXISTS (SELECT 1 FROM cat_ejes_conocimiento WHERE codigo_eje = p_codigo_eje) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El eje temático especificado no existe.';
                END IF;
                UPDATE cat_ejes_conocimiento
                   SET activo = p_activo
                 WHERE codigo_eje = p_codigo_eje;

                SELECT codigo_eje, nombre, descripcion, activo
                FROM cat_ejes_conocimiento
                WHERE codigo_eje = p_codigo_eje
                LIMIT 1;
            END
        ");

        // 4. Vistas y SPs de Convocatorias (es_cerrada) y Fases (activación por fecha + manual)
        DB::unprepared("
            CREATE OR REPLACE VIEW vw_convocatorias_catalogo AS
            SELECT
                c.codigo_convocatoria,
                c.nombre,
                c.anio,
                c.periodo,
                c.lema,
                c.ruta_banner,
                c.ruta_logotipo,
                c.ruta_logo_institucional,
                c.ruta_logo_tecnm,
                c.institucion_convocante,
                c.objetivo_general,
                c.sitio_web,
                c.correo_contacto,
                c.redes_sociales,
                c.sede_campus,
                c.es_gratuita,
                c.fecha_inicio_inscripcion,
                c.fecha_cierre_inscripcion,
                c.fecha_evento,
                c.activo,
                c.permite_registro,
                IF(c.activo = 0 AND c.fecha_evento IS NOT NULL AND c.fecha_evento < CURDATE(), 1, 0) AS es_cerrada,
                (SELECT COUNT(0) FROM fases_convocatoria fc WHERE fc.codigo_convocatoria = c.codigo_convocatoria) AS total_fases,
                (SELECT COUNT(0) FROM convocatoria_planteles_participantes cpp WHERE cpp.codigo_convocatoria = c.codigo_convocatoria AND cpp.codigo_estado <> 'BAJA') AS total_planteles,
                (SELECT COUNT(0) FROM inscripciones ins WHERE ins.codigo_convocatoria = c.codigo_convocatoria) AS total_inscritos,
                (SELECT COUNT(0) FROM plantillas_reconocimientos pr WHERE pr.codigo_convocatoria = c.codigo_convocatoria AND pr.activo = 1) AS total_plantillas_activas
            FROM convocatorias c
            ORDER BY c.activo DESC, c.anio DESC
        ");

        DB::unprepared("
            CREATE OR REPLACE VIEW vw_fases_convocatoria AS
            SELECT
                f.codigo_fase,
                f.codigo_convocatoria,
                f.numero_fase,
                f.nombre,
                f.modalidad,
                f.sede,
                f.descripcion,
                f.regla_clave,
                f.fecha_inicio,
                f.fecha_fin,
                f.activa,
                IF(NOW() BETWEEN f.fecha_inicio AND f.fecha_fin, 1, 0) AS activa_por_fecha,
                IF(f.activa = 1 OR (NOW() BETWEEN f.fecha_inicio AND f.fecha_fin), 1, 0) AS activa_efectiva
            FROM fases_convocatoria f
            ORDER BY f.numero_fase
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_sincronizar_fases_convocatoria_por_fecha');
        DB::unprepared("
            CREATE PROCEDURE sp_sincronizar_fases_convocatoria_por_fecha(
                IN p_codigo_convocatoria VARCHAR(20)
            )
            BEGIN
                UPDATE fases_convocatoria f
                INNER JOIN convocatorias c ON c.codigo_convocatoria = f.codigo_convocatoria
                SET f.activa = CASE
                    WHEN f.fecha_inicio IS NOT NULL AND f.fecha_fin IS NOT NULL AND NOW() BETWEEN f.fecha_inicio AND f.fecha_fin THEN 1
                    ELSE 0
                END
                WHERE (p_codigo_convocatoria IS NULL OR TRIM(p_codigo_convocatoria) = '' OR f.codigo_convocatoria = p_codigo_convocatoria)
                  AND NOT (c.activo = 0 AND c.fecha_evento IS NOT NULL AND c.fecha_evento < CURDATE());

                SELECT ROW_COUNT() AS fases_sincronizadas;
            END
        ");

        // 5. Directores ITNN: vista enriquecida con hash SHA-256 de firma y SP de edición (exclusiva Super Admin)
        DB::unprepared("
            CREATE OR REPLACE VIEW vw_historial_directores_itnn AS
            SELECT
                h.clave_plantel,
                h.curp_director,
                h.fecha_inicio,
                h.fecha_fin,
                COALESCE(NULLIF(TRIM(CONCAT_WS(' ', per.nombre, per.primer_apellido, per.segundo_apellido)), ''), h.nombre_director) AS nombre_director,
                h.cargo_director,
                h.correo_institucional,
                h.oficio_designacion,
                h.ruta_firma_director,
                h.ruta_fotografia_director,
                h.cve_estatus_cargo,
                COALESCE(ecd.nombre_estatus, h.cve_estatus_cargo) AS estatus_cargo_descripcion,
                h.vigente,
                h.created_at,
                (
                    SELECT ufa.hash_sha256_firma
                    FROM usuario_firma_autografa ufa
                    WHERE ufa.curp = h.curp_director
                    ORDER BY ufa.activo DESC, ufa.fecha_registro DESC
                    LIMIT 1
                ) AS hash_sha256_firma
            FROM historial_directores_itnn h
            LEFT JOIN personas per ON per.curp = h.curp_director
            LEFT JOIN cat_estatus_cargo_director ecd ON ecd.cve_estatus_cargo = h.cve_estatus_cargo
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_actualizar_director_itnn_historico');
        DB::unprepared("
            CREATE PROCEDURE sp_actualizar_director_itnn_historico(
                IN p_clave_plantel CHAR(10),
                IN p_curp_director CHAR(18),
                IN p_fecha_inicio DATE,
                IN p_nombre_director VARCHAR(150),
                IN p_cargo VARCHAR(150),
                IN p_correo VARCHAR(120),
                IN p_oficio VARCHAR(100),
                IN p_fecha_fin DATE,
                IN p_cve_estatus_cargo VARCHAR(20),
                IN p_vigente CHAR(1),
                IN p_ruta_firma VARCHAR(255)
            )
            BEGIN
                IF NOT EXISTS (
                    SELECT 1 FROM historial_directores_itnn
                    WHERE clave_plantel = p_clave_plantel
                      AND curp_director = p_curp_director
                      AND fecha_inicio = p_fecha_inicio
                ) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El registro histórico del director solicitado no existe.';
                END IF;

                IF NOT EXISTS (SELECT 1 FROM cat_estatus_cargo_director WHERE cve_estatus_cargo = p_cve_estatus_cargo) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El estatus del cargo indicado no es válido en el catálogo.';
                END IF;

                IF p_vigente = 'S' THEN
                    UPDATE historial_directores_itnn
                    SET vigente = NULL,
                        cve_estatus_cargo = 'INACTIVO',
                        fecha_fin = COALESCE(fecha_fin, CURDATE())
                    WHERE clave_plantel = p_clave_plantel
                      AND vigente = 'S'
                      AND NOT (curp_director = p_curp_director AND fecha_inicio = p_fecha_inicio);
                END IF;

                UPDATE historial_directores_itnn
                SET nombre_director = COALESCE(NULLIF(TRIM(p_nombre_director), ''), nombre_director),
                    cargo_director = COALESCE(NULLIF(TRIM(p_cargo), ''), cargo_director),
                    correo_institucional = COALESCE(NULLIF(TRIM(p_correo), ''), correo_institucional),
                    oficio_designacion = NULLIF(TRIM(COALESCE(p_oficio, '')), ''),
                    fecha_fin = CASE WHEN p_vigente = 'S' THEN NULL ELSE COALESCE(p_fecha_fin, fecha_fin, CURDATE()) END,
                    cve_estatus_cargo = p_cve_estatus_cargo,
                    vigente = IF(p_vigente = 'S', 'S', NULL),
                    ruta_firma_director = COALESCE(NULLIF(TRIM(p_ruta_firma), ''), ruta_firma_director)
                WHERE clave_plantel = p_clave_plantel
                  AND curp_director = p_curp_director
                  AND fecha_inicio = p_fecha_inicio;

                SELECT * FROM vw_historial_directores_itnn
                WHERE clave_plantel = p_clave_plantel
                  AND curp_director = p_curp_director
                  AND fecha_inicio = p_fecha_inicio
                LIMIT 1;
            END
        ");

        // 6. Vistas analíticas de Reportes Estratégicos (Fortalezas, Debilidades y Capacidades Nivel Superior)
        DB::unprepared("
            CREATE OR REPLACE VIEW vw_metricas_reactivos_detalladas AS
            SELECT
                r.clave_reactivo,
                a.codigo_eje,
                e.nombre AS nombre_eje,
                r.codigo_asignatura,
                a.nombre AS nombre_asignatura,
                r.clave_plantel_autor,
                r.codigo_subsistema_autor,
                r.planteamiento,
                COALESCE(m.total_aplicaciones, 0) AS total_aplicaciones,
                COALESCE(m.total_errores, 0) AS total_errores,
                CASE
                    WHEN COALESCE(m.tasa_error, 0) <= 1 AND COALESCE(m.total_aplicaciones, 0) > 0 AND COALESCE(m.tasa_error, 0) > 0
                    THEN ROUND(m.tasa_error * 100, 2)
                    ELSE COALESCE(m.tasa_error, 0)
                END AS tasa_error_pct,
                CASE
                    WHEN COALESCE(m.total_aplicaciones, 0) = 0 THEN 0.00
                    WHEN COALESCE(m.tasa_error, 0) <= 1 AND COALESCE(m.tasa_error, 0) > 0 THEN ROUND(100 - (m.tasa_error * 100), 2)
                    ELSE ROUND(GREATEST(0, 100 - COALESCE(m.tasa_error, 0)), 2)
                END AS tasa_exito_pct,
                COALESCE(m.es_critico, 0) AS es_critico
            FROM reactivos r
            JOIN asignaturas a ON a.codigo_asignatura = r.codigo_asignatura
            JOIN cat_ejes_conocimiento e ON e.codigo_eje = a.codigo_eje
            LEFT JOIN metricas_reactivos m ON m.clave_reactivo = r.clave_reactivo
            WHERE r.codigo_estado <> 'OBSO'
        ");
    }

    public function down(): void
    {
        DB::unprepared('DROP VIEW IF EXISTS vw_metricas_reactivos_detalladas');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_actualizar_director_itnn_historico');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_sincronizar_fases_convocatoria_por_fecha');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_conmutar_eje_conocimiento');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_guardar_eje_conocimiento');
        DB::unprepared('DROP VIEW IF EXISTS vw_cat_ejes_conocimiento_todos');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_conmutar_ventana_plantel_eje');
    }
};
