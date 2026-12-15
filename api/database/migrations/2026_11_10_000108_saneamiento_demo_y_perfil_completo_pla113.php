<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Registrar el módulo embebido 'mi-pase' dentro del Dashboard (0 ventanas externas)
        DB::unprepared("
            INSERT IGNORE INTO cat_modulos (codigo_modulo, nombre, activo)
            VALUES ('mi-pase', 'Mi Pase Oficial', 1);
        ");

        // 2. Garantizar afiliación histórica vigente del alumno DEMO al plantel EMS 18DCT0100F
        DB::unprepared("
            INSERT IGNORE INTO historial_alumnos_plantel
                (curp, clave_plantel, fecha_inicio, codigo_estado, numero_control_ems)
            SELECT
                'DEMO010101HNNSAL01',
                '18DCT0100F',
                '2026-08-01',
                'ACT',
                'DEMO-2027-01'
            FROM DUAL
            WHERE EXISTS (SELECT 1 FROM alumnos WHERE curp = 'DEMO010101HNNSAL01')
              AND EXISTS (SELECT 1 FROM planteles_medio_superior WHERE clave_plantel = '18DCT0100F')
              AND NOT EXISTS (
                  SELECT 1 FROM historial_alumnos_plantel WHERE curp = 'DEMO010101HNNSAL01'
              );
        ");

        // 3. Corregir vista vw_mision_instinto_pase_oficial (UTF-8 limpio + respaldo real de plantel)
        DB::unprepared("
            CREATE OR REPLACE SQL SECURITY DEFINER VIEW vw_mision_instinto_pase_oficial AS
            SELECT
                p.curp AS curp,
                p.nombre AS nombre,
                p.primer_apellido AS primer_apellido,
                p.segundo_apellido AS segundo_apellido,
                TRIM(CONCAT(p.nombre, ' ', p.primer_apellido, ' ', COALESCE(p.segundo_apellido, ''))) AS nombre_completo,
                p.correo_electronico AS correo_electronico,
                a.numero_control_ems AS numero_control_ems,
                a.semestre AS semestre,
                COALESCE(pl.nombre, _utf8mb4'Plantel de Educación Media Superior' COLLATE utf8mb4_unicode_ci) AS nombre_plantel,
                COALESCE(pl.clave_plantel, COALESCE(ap.clave_plantel_actual, '18DCT0100F')) AS clave_plantel,
                COALESCE(prog.completado, 0) AS n1_completado,
                COALESCE(prog.puntaje_obtenido, 0) AS puntaje_n1,
                prog.fecha_finalizacion AS fecha_pase,
                CONCAT('RI2027-PASE-', UPPER(SUBSTR(MD5(CONCAT(p.curp, '2027-TEKI')), 1, 8))) AS folio_pase
            FROM personas p
            INNER JOIN alumnos a ON p.curp = a.curp
            LEFT JOIN vw_alumnos_perfil ap ON a.curp = ap.curp
            LEFT JOIN planteles_medio_superior pl
                ON pl.clave_plantel = COALESCE(
                    ap.clave_plantel_actual,
                    (SELECT up.clave_plantel
                     FROM usuario_planteles up
                     WHERE up.curp = p.curp AND up.activo = 1
                     ORDER BY up.es_principal DESC
                     LIMIT 1),
                    '18DCT0100F'
                )
            LEFT JOIN alumno_progreso_ronda prog
                ON a.curp = prog.curp_alumno AND prog.codigo_nivel = 'N1';
        ");

        // 4. Actualizar sp_sanear_cuentas_demo(): limpia psicométricos, juego, exámenes y restaura DEMO010101HNNSAL01
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_sanear_cuentas_demo;");
        DB::unprepared("
            CREATE PROCEDURE sp_sanear_cuentas_demo()
            BEGIN
                -- Respuestas de exámenes académicos demo (respuestas_alumnos y evaluaciones_respuestas)
                DELETE ra FROM respuestas_alumnos ra
                INNER JOIN examenes_hechos eh ON ra.folio_examen = eh.folio_examen
                WHERE eh.curp LIKE 'DEMO%'
                   OR eh.folio_examen LIKE 'EX-SIM-DEMO%'
                   OR eh.folio_examen LIKE 'EXMATEAL0%'
                   OR eh.folio_examen LIKE 'EXFISIAL0%'
                   OR eh.folio_examen LIKE 'EXQUIMAL0%';

                DELETE er FROM evaluaciones_respuestas er
                LEFT JOIN examenes_hechos eh ON er.folio_examen = eh.folio_examen
                WHERE eh.curp LIKE 'DEMO%'
                   OR er.folio_examen LIKE 'EX-SIM-DEMO%'
                   OR er.folio_examen LIKE 'EXMATEAL0%'
                   OR er.folio_examen LIKE 'EXFISIAL0%'
                   OR er.folio_examen LIKE 'EXQUIMAL0%';

                -- Reiniciar exámenes demo a estado programado 'PROG'
                UPDATE examenes_hechos eh
                SET eh.codigo_estado = 'PROG',
                    eh.fecha_inicio = NULL,
                    eh.fecha_finalizacion = NULL,
                    eh.calificacion_obtenida = NULL,
                    eh.verificado_comite = 0,
                    eh.resultados_publicados = 0,
                    eh.curp_evaluador_verifico = NULL,
                    eh.fecha_verificacion = NULL
                WHERE eh.curp LIKE 'DEMO%'
                   OR eh.folio_examen LIKE 'EX-SIM-DEMO%'
                   OR eh.folio_examen LIKE 'EXMATEAL0%'
                   OR eh.folio_examen LIKE 'EXFISIAL0%'
                   OR eh.folio_examen LIKE 'EXQUIMAL0%';

                -- Limpiar documentos expedidos demo
                DELETE de FROM documentos_expedidos de
                WHERE de.curp_destinatario LIKE 'DEMO%';

                -- Limpiar baterías psicométricas (Vocacional e IQ) de cuentas DEMO para iniciar siempre en 0
                DELETE rap FROM respuestas_aspirantes_psi rap
                INNER JOIN evaluaciones_aspirantes ea
                    ON rap.folio_evaluacion_psi = ea.folio_evaluacion_psi
                WHERE ea.curp_alumno LIKE 'DEMO%';

                DELETE ea FROM evaluaciones_aspirantes ea
                WHERE ea.curp_alumno LIKE 'DEMO%';

                -- Limpiar progreso e insignias del videojuego Misión Instinto de cuentas DEMO
                DELETE ai FROM alumno_insignia ai
                WHERE ai.curp_alumno LIKE 'DEMO%';

                DELETE apr FROM alumno_progreso_ronda apr
                WHERE apr.curp_alumno LIKE 'DEMO%';

                -- Limpiar telemetría y estimaciones de Misión Instinto para cuentas DEMO
                DELETE pe FROM perfil_estimacion pe
                WHERE pe.curp_alumno LIKE 'DEMO%';

                DELETE pf FROM perfil_features pf
                INNER JOIN perfil_sesion ps ON pf.codigo_sesion_juego = ps.codigo_sesion_juego
                WHERE ps.curp_alumno LIKE 'DEMO%';

                DELETE ev FROM perfil_evento ev
                INNER JOIN perfil_sesion ps ON ev.codigo_sesion_juego = ps.codigo_sesion_juego
                WHERE ps.curp_alumno LIKE 'DEMO%';

                DELETE ps FROM perfil_sesion ps
                WHERE ps.curp_alumno LIKE 'DEMO%';

                -- Restaurar identidad limpia de DEMO010101HNNSAL01 si fue alterada por pruebas
                UPDATE personas
                SET nombre = 'JUAN CARLOS',
                    primer_apellido = 'HERNANDEZ',
                    segundo_apellido = 'SALAZAR',
                    codigo_genero = 'M',
                    telefono = '3191234501',
                    correo_electronico = 'demo.alumno@retoiguana.mx'
                WHERE curp = 'DEMO010101HNNSAL01';

                UPDATE alumnos
                SET numero_control_ems = 'DEMO-2027-01',
                    semestre = 4
                WHERE curp = 'DEMO010101HNNSAL01';
            END
        ");

        // 5. Stored Procedure para que cualquier usuario autenticado edite sus datos personales/contacto permitidos
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_actualizar_perfil_usuario_permitido;");
        DB::unprepared("
            CREATE PROCEDURE sp_actualizar_perfil_usuario_permitido(
                IN p_curp CHAR(18),
                IN p_nombre VARCHAR(100),
                IN p_primer_apellido VARCHAR(100),
                IN p_segundo_apellido VARCHAR(100),
                IN p_telefono VARCHAR(20),
                IN p_correo_electronico VARCHAR(150)
            )
            BEGIN
                IF NOT EXISTS (SELECT 1 FROM personas WHERE curp = p_curp) THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'No se encontró la identidad asociada a esta CURP.';
                END IF;

                UPDATE personas
                SET nombre = COALESCE(NULLIF(TRIM(p_nombre), ''), nombre),
                    primer_apellido = COALESCE(NULLIF(TRIM(p_primer_apellido), ''), primer_apellido),
                    segundo_apellido = NULLIF(TRIM(COALESCE(p_segundo_apellido, '')), ''),
                    telefono = NULLIF(TRIM(COALESCE(p_telefono, '')), ''),
                    correo_electronico = COALESCE(NULLIF(TRIM(p_correo_electronico), ''), correo_electronico)
                WHERE curp = p_curp;

                SELECT
                    curp,
                    nombre,
                    primer_apellido,
                    segundo_apellido,
                    TRIM(CONCAT(nombre, ' ', primer_apellido, ' ', COALESCE(segundo_apellido, ''))) AS nombre_completo,
                    telefono,
                    correo_electronico
                FROM personas
                WHERE curp = p_curp;
            END
        ");
    }

    public function down(): void
    {
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_actualizar_perfil_usuario_permitido;");
        DB::unprepared("DELETE FROM cat_modulos WHERE codigo_modulo = 'mi-pase';");
    }
};
