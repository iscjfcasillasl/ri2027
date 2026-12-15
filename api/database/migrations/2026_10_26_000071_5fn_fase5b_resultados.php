<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * PLA-059 · Fase 5b: resultados institucionales por vista + SP.
 *
 * - Vista `vw_alumnos_inscritos_resultados` (sin filtro de rol).
 * - `sp_obtener_alumnos_inscritos_resultados(curp, rol, clave_plantel)` aplica
 *   el alcance por rol (director: su plantel; alumno: su CURP; global: filtro opcional).
 * - `sp_obtener_metricas_departamento_itnn(departamento)` devuelve los conteos
 *   departamentales en una sola fila.
 *
 * No modifica la versión de esquema (Fase 5b no crea entidades nuevas).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            CREATE OR REPLACE VIEW vw_alumnos_inscritos_resultados AS
            SELECT
                i.folio_inscripcion,
                i.folio_participante_evento AS folio_participante,
                i.folio_participante_evento,
                i.curp_alumno,
                CONCAT_WS(' ', p.nombre, p.primer_apellido, p.segundo_apellido) AS nombre_completo,
                p.correo_electronico,
                p.telefono AS telefono_contacto,
                i.clave_plantel,
                pl.nombre AS nombre_plantel,
                i.codigo_convocatoria,
                i.fecha_inscripcion,
                i.codigo_estado
            FROM inscripciones i
            INNER JOIN personas p ON p.curp = i.curp_alumno
            LEFT JOIN planteles_medio_superior pl ON pl.clave_plantel = i.clave_plantel
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_obtener_alumnos_inscritos_resultados');
        DB::unprepared("
            CREATE PROCEDURE sp_obtener_alumnos_inscritos_resultados(
                IN p_curp_usuario CHAR(18),
                IN p_rol VARCHAR(30),
                IN p_clave_plantel VARCHAR(30)
            )
            BEGIN
                DECLARE v_rol VARCHAR(30) DEFAULT UPPER(TRIM(COALESCE(p_rol, '')));

                IF v_rol IN ('DIR_EMS', 'DIR_PLANT') THEN
                    SELECT * FROM vw_alumnos_inscritos_resultados
                    WHERE clave_plantel = p_clave_plantel
                    ORDER BY fecha_inscripcion DESC;

                ELSEIF v_rol = 'ALUM' THEN
                    SELECT * FROM vw_alumnos_inscritos_resultados
                    WHERE curp_alumno = p_curp_usuario
                    ORDER BY fecha_inscripcion DESC;

                ELSEIF p_clave_plantel IS NULL OR TRIM(p_clave_plantel) = '' THEN
                    SELECT * FROM vw_alumnos_inscritos_resultados
                    ORDER BY fecha_inscripcion DESC;

                ELSE
                    SELECT * FROM vw_alumnos_inscritos_resultados
                    WHERE clave_plantel = p_clave_plantel
                    ORDER BY fecha_inscripcion DESC;
                END IF;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_obtener_metricas_departamento_itnn');
        DB::unprepared("
            CREATE PROCEDURE sp_obtener_metricas_departamento_itnn(
                IN p_departamento VARCHAR(40)
            )
            BEGIN
                SELECT
                    (SELECT COUNT(*) FROM planteles_medio_superior WHERE activo = 1) AS planteles_activos,
                    (SELECT COUNT(*) FROM cuentas_acceso WHERE codigo_rol IN ('DIR_PLANT', 'DIR_EMS')) AS directores_enlace,
                    (SELECT COUNT(*) FROM inscripciones) AS total_preregistros,
                    (SELECT COUNT(*) FROM examenes_hechos) AS sustentantes_fase1,
                    (SELECT COUNT(*) FROM reactivos) AS reactivos_totales,
                    (SELECT COUNT(*) FROM metricas_reactivos WHERE es_critico = 1) AS reactivos_criticos,
                    (SELECT COUNT(*) FROM evaluaciones_aspirantes) AS evaluaciones_psi,
                    (SELECT COUNT(*) FROM det_convocatoria_comite WHERE es_activo = 1) AS comites_aprobados,
                    (SELECT COUNT(*) FROM cuentas_acceso WHERE codigo_rol = 'DOC_EVAL') AS evaluadores_activos,
                    (SELECT COUNT(*) FROM vw_resultados_oficiales_evento WHERE verificado_comite = 1) AS examenes_dictaminados;
            END
        ");
    }

    public function down(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_obtener_metricas_departamento_itnn');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_obtener_alumnos_inscritos_resultados');
        DB::statement('DROP VIEW IF EXISTS vw_alumnos_inscritos_resultados');
    }
};
