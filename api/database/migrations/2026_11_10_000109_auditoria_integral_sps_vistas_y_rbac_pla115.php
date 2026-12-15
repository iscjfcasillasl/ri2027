<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Garantizar módulos faltantes en catálogo normalizado
        DB::statement("
            INSERT IGNORE INTO cat_modulos (codigo_modulo, nombre, activo) VALUES
            ('fases-convocatoria', 'Fases y Configuración de Convocatoria', 1),
            ('mision-instinto', 'Misión Instinto STEM', 1)
        ");

        // 2. Vista de Convocatoria Activa alineada 100% con el esquema real de `convocatorias`
        DB::statement("
            CREATE OR REPLACE VIEW vw_convocatorias_activas AS
            SELECT
                codigo_convocatoria,
                nombre,
                anio,
                periodo,
                lema,
                ruta_banner,
                ruta_logotipo,
                ruta_logo_institucional,
                ruta_logo_tecnm,
                institucion_convocante,
                objetivo_general,
                sitio_web,
                correo_contacto,
                redes_sociales,
                sede_campus,
                es_gratuita,
                fecha_inicio_inscripcion,
                fecha_cierre_inscripcion,
                fecha_evento,
                activo,
                permite_registro
            FROM convocatorias
            WHERE activo = 1
        ");

        // 3. SP de Configuración de Convocatoria corregido contra columnas reales
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_guardar_parametros_convocatoria');
        DB::unprepared("
            CREATE PROCEDURE sp_guardar_parametros_convocatoria(
                IN p_codigo_convocatoria VARCHAR(20),
                IN p_nombre VARCHAR(150),
                IN p_periodo VARCHAR(50),
                IN p_lema VARCHAR(200),
                IN p_objetivo_general TEXT,
                IN p_sede_campus VARCHAR(150),
                IN p_fecha_inicio_inscripcion DATE,
                IN p_fecha_cierre_inscripcion DATE,
                IN p_fecha_evento DATE,
                IN p_permite_registro TINYINT(1),
                IN p_ruta_banner VARCHAR(255),
                IN p_ruta_logotipo VARCHAR(255),
                IN p_ruta_logo_institucional VARCHAR(255),
                IN p_ruta_logo_tecnm VARCHAR(255),
                IN p_fase1_inicio DATETIME,
                IN p_fase1_fin DATETIME
            )
            BEGIN
                UPDATE convocatorias
                SET
                    nombre = COALESCE(NULLIF(TRIM(p_nombre), ''), nombre),
                    periodo = COALESCE(NULLIF(TRIM(p_periodo), ''), periodo),
                    lema = COALESCE(NULLIF(TRIM(p_lema), ''), lema),
                    objetivo_general = COALESCE(NULLIF(TRIM(p_objetivo_general), ''), objetivo_general),
                    sede_campus = COALESCE(NULLIF(TRIM(p_sede_campus), ''), sede_campus),
                    fecha_inicio_inscripcion = COALESCE(p_fecha_inicio_inscripcion, fecha_inicio_inscripcion),
                    fecha_cierre_inscripcion = COALESCE(p_fecha_cierre_inscripcion, fecha_cierre_inscripcion),
                    fecha_evento = COALESCE(p_fecha_evento, fecha_evento),
                    permite_registro = COALESCE(p_permite_registro, permite_registro),
                    ruta_banner = COALESCE(NULLIF(TRIM(p_ruta_banner), ''), ruta_banner),
                    ruta_logotipo = COALESCE(NULLIF(TRIM(p_ruta_logotipo), ''), ruta_logotipo),
                    ruta_logo_institucional = COALESCE(NULLIF(TRIM(p_ruta_logo_institucional), ''), ruta_logo_institucional),
                    ruta_logo_tecnm = COALESCE(NULLIF(TRIM(p_ruta_logo_tecnm), ''), ruta_logo_tecnm)
                WHERE codigo_convocatoria = p_codigo_convocatoria
                   OR (p_codigo_convocatoria IS NULL AND activo = 1);

                IF p_fecha_inicio_inscripcion IS NOT NULL OR p_fecha_cierre_inscripcion IS NOT NULL THEN
                    UPDATE cronograma_convocatoria
                    SET
                        fecha_inicio = COALESCE(p_fecha_inicio_inscripcion, fecha_inicio),
                        fecha_fin = COALESCE(p_fecha_cierre_inscripcion, fecha_fin)
                    WHERE codigo_hito = 'HITO01';
                END IF;

                IF p_fase1_inicio IS NOT NULL THEN
                    UPDATE cronograma_convocatoria
                    SET
                        fecha_inicio = DATE(p_fase1_inicio),
                        fecha_fin = DATE(COALESCE(p_fase1_fin, p_fase1_inicio))
                    WHERE codigo_hito = 'HITO04';

                    UPDATE fases_convocatoria
                    SET
                        fecha_inicio = p_fase1_inicio,
                        fecha_fin = COALESCE(p_fase1_fin, p_fase1_inicio)
                    WHERE codigo_fase = 'FASE1LOC' OR numero_fase = 1;
                END IF;

                IF p_fecha_evento IS NOT NULL THEN
                    UPDATE cronograma_convocatoria
                    SET
                        fecha_inicio = p_fecha_evento,
                        fecha_fin = DATE_ADD(p_fecha_evento, INTERVAL 1 DAY)
                    WHERE codigo_hito = 'HITO06';

                    UPDATE fases_convocatoria
                    SET
                        fecha_inicio = TIMESTAMP(p_fecha_evento, '08:00:00'),
                        fecha_fin = TIMESTAMP(DATE_ADD(p_fecha_evento, INTERVAL 1 DAY), '17:00:00')
                    WHERE codigo_fase = 'FASE2FIN' OR numero_fase = 3;
                END IF;
            END
        ");

        // 4. SPs de Ciclo de Vida de Sesión Única (SP-Only PLA-115)
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_registrar_sesion_usuario');
        DB::unprepared("
            CREATE PROCEDURE sp_registrar_sesion_usuario(
                IN p_curp VARCHAR(18),
                IN p_token VARCHAR(120)
            )
            BEGIN
                UPDATE cuentas_acceso
                SET
                    token_sesion_activa = p_token,
                    ultimo_acceso = NOW()
                WHERE curp = p_curp;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_cerrar_sesion_usuario');
        DB::unprepared("
            CREATE PROCEDURE sp_cerrar_sesion_usuario(
                IN p_curp VARCHAR(18)
            )
            BEGIN
                UPDATE cuentas_acceso
                SET token_sesion_activa = NULL
                WHERE curp = p_curp;
            END
        ");

        // 5. Vistas Analíticas Reales sin datos ficticios
        DB::statement("
            CREATE OR REPLACE VIEW vw_analitica_institucional_resumen AS
            SELECT
                (SELECT COUNT(*) FROM alumnos WHERE curp NOT LIKE 'DEMO%') AS total_alumnos_reales,
                (SELECT COUNT(*) FROM inscripciones WHERE curp_alumno NOT LIKE 'DEMO%') AS total_inscripciones_reales,
                (SELECT COUNT(*) FROM docentes WHERE curp NOT LIKE 'DEMO%') AS total_docentes_reales,
                (SELECT COUNT(*) FROM planteles_medio_superior WHERE participa_evento = 1 AND deleted_at IS NULL) AS total_planteles_participantes,
                (SELECT COUNT(*) FROM examenes_hechos WHERE curp NOT LIKE 'DEMO%') AS total_examenes_reales,
                (SELECT COUNT(*) FROM examenes_hechos WHERE curp NOT LIKE 'DEMO%' AND codigo_estado = 'FIN') AS examenes_finalizados,
                (SELECT COALESCE(ROUND(AVG(calificacion_obtenida), 2), 0) FROM examenes_hechos WHERE curp NOT LIKE 'DEMO%' AND codigo_estado = 'FIN' AND calificacion_obtenida IS NOT NULL) AS promedio_general_examenes,
                (SELECT COUNT(*) FROM reactivos WHERE codigo_estado = 'APR') AS total_reactivos_aprobados,
                (SELECT COUNT(*) FROM metricas_reactivos WHERE es_critico = 1 OR tasa_error >= 75) AS reactivos_criticos,
                (SELECT COUNT(*) FROM evaluaciones_aspirantes WHERE curp_alumno NOT LIKE 'DEMO%' AND codigo_estado = 'FIN') AS total_evaluaciones_psi,
                (SELECT COUNT(*) FROM alumno_progreso_ronda WHERE curp_alumno NOT LIKE 'DEMO%' AND completado = 1) AS total_rondas_mision_instinto
        ");

        DB::statement("
            CREATE OR REPLACE VIEW vw_analitica_por_subsistema AS
            SELECT
                s.codigo_subsistema,
                s.nombre AS nombre_subsistema,
                COUNT(DISTINCT CASE WHEN p.participa_evento = 1 AND p.deleted_at IS NULL THEN p.clave_plantel END) AS planteles_activos,
                COUNT(DISTINCT CASE WHEN i.curp_alumno NOT LIKE 'DEMO%' THEN i.curp_alumno END) AS alumnos_inscritos,
                COUNT(DISTINCT CASE WHEN e.curp NOT LIKE 'DEMO%' AND e.codigo_estado = 'FIN' THEN e.folio_examen END) AS examenes_finalizados,
                COALESCE(ROUND(AVG(CASE WHEN e.curp NOT LIKE 'DEMO%' AND e.codigo_estado = 'FIN' THEN e.calificacion_obtenida END), 2), 0) AS promedio_calificacion
            FROM cat_subsistemas s
            LEFT JOIN planteles_medio_superior p ON p.codigo_subsistema = s.codigo_subsistema
            LEFT JOIN inscripciones i ON i.clave_plantel = p.clave_plantel
            LEFT JOIN examenes_hechos e ON e.clave_plantel = p.clave_plantel
            GROUP BY s.codigo_subsistema, s.nombre
        ");

        DB::statement("
            CREATE OR REPLACE VIEW vw_analitica_por_eje AS
            SELECT
                ej.codigo_eje,
                ej.nombre AS nombre_eje,
                COUNT(DISTINCT CASE WHEN i.curp_alumno NOT LIKE 'DEMO%' THEN i.folio_inscripcion END) AS total_inscritos,
                COUNT(DISTINCT CASE WHEN e.curp NOT LIKE 'DEMO%' AND e.codigo_estado = 'FIN' THEN e.folio_examen END) AS examenes_finalizados,
                COALESCE(ROUND(AVG(CASE WHEN e.curp NOT LIKE 'DEMO%' AND e.codigo_estado = 'FIN' THEN e.calificacion_obtenida END), 2), 0) AS promedio_calificacion
            FROM cat_ejes_conocimiento ej
            LEFT JOIN inscripciones_ejes ie ON ie.codigo_eje = ej.codigo_eje
            LEFT JOIN inscripciones i ON i.folio_inscripcion = ie.folio_inscripcion
            LEFT JOIN examenes_hechos e ON e.codigo_eje = ej.codigo_eje
            GROUP BY ej.codigo_eje, ej.nombre
        ");
    }

    public function down(): void
    {
        DB::unprepared('DROP VIEW IF EXISTS vw_analitica_por_eje');
        DB::unprepared('DROP VIEW IF EXISTS vw_analitica_por_subsistema');
        DB::unprepared('DROP VIEW IF EXISTS vw_analitica_institucional_resumen');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_cerrar_sesion_usuario');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_registrar_sesion_usuario');
    }
};

