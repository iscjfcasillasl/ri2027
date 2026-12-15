<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * PLA-131:
 * 1. Crea SP sp_reiniciar_alumno_sandbox(IN p_curp CHAR(18)) para reiniciar de forma integral
 *    todas las respuestas, evaluaciones psicométricas, avance de Misión Instinto y exámenes de
 *    un alumno demo cada vez que inicia el entorno de pruebas.
 * 2. Restaura y refuerza sp_sanear_cuentas_demo() (eliminando también ranking_arcade_mision,
 *    perfil_arcade_alias y reprogramacion_evidencia omitidos en 000128).
 * 3. Inscribe a las inscripciones demo activas en todos los ejes de conocimiento activos.
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1. Inscripción universal en todos los ejes de conocimiento activos para inscripciones existentes
        DB::statement(<<<'SQL'
            INSERT IGNORE INTO inscripciones_ejes (folio_inscripcion, codigo_eje, curp_docente_asesor)
            SELECT i.folio_inscripcion, e.codigo_eje, NULL
            FROM inscripciones i
            CROSS JOIN cat_ejes_conocimiento e
            WHERE e.activo = 1
        SQL);

        // 2. SP dedicado para reiniciar un alumno sandbox específico
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_reiniciar_alumno_sandbox');
        DB::unprepared(<<<'SQL'
            CREATE PROCEDURE sp_reiniciar_alumno_sandbox(IN p_curp CHAR(18))
            BEGIN
                DECLARE v_curp VARCHAR(18);
                SET v_curp = UPPER(TRIM(COALESCE(p_curp, '')));

                IF v_curp NOT LIKE 'DEMO%' AND v_curp NOT LIKE 'SBX%' THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'sp_reiniciar_alumno_sandbox solo puede operar sobre cuentas DEMO o SBX.';
                END IF;

                DELETE ra FROM respuestas_alumnos ra
                INNER JOIN examenes_hechos eh ON ra.folio_examen = eh.folio_examen
                WHERE eh.curp = v_curp;

                DELETE er FROM evaluaciones_respuestas er
                INNER JOIN examenes_hechos eh ON er.folio_examen = eh.folio_examen
                WHERE eh.curp = v_curp;

                DELETE re FROM reprogramacion_evidencia re
                INNER JOIN reprogramacion_ventana rv ON re.codigo_reprogramacion = rv.codigo_reprogramacion
                WHERE rv.curp_alumno = v_curp;

                DELETE FROM reprogramacion_ventana WHERE curp_alumno = v_curp;

                DELETE xr FROM examenes_reactivos xr
                INNER JOIN examenes_hechos eh ON xr.folio_examen = eh.folio_examen
                WHERE eh.curp = v_curp AND eh.folio_examen NOT LIKE 'EX-SIM-DEMO%';

                DELETE FROM examenes_hechos
                WHERE curp = v_curp AND folio_examen NOT LIKE 'EX-SIM-DEMO%';

                UPDATE examenes_hechos eh
                SET eh.codigo_estado = 'PROG',
                    eh.fecha_inicio = NULL,
                    eh.fecha_finalizacion = NULL,
                    eh.calificacion_obtenida = NULL,
                    eh.verificado_comite = 0,
                    eh.resultados_publicados = 0,
                    eh.curp_evaluador_verifico = NULL,
                    eh.fecha_verificacion = NULL
                WHERE eh.curp = v_curp;

                DELETE FROM documentos_expedidos WHERE curp_destinatario = v_curp;
                DELETE rap FROM respuestas_aspirantes_psi rap
                INNER JOIN evaluaciones_aspirantes ea ON rap.folio_evaluacion_psi = ea.folio_evaluacion_psi
                WHERE ea.curp_alumno = v_curp;
                DELETE FROM evaluaciones_aspirantes WHERE curp_alumno = v_curp;

                DELETE FROM alumno_insignia WHERE curp_alumno = v_curp;
                DELETE FROM alumno_progreso_ronda WHERE curp_alumno = v_curp;
                DELETE FROM alumno_creacion_n4 WHERE curp_alumno = v_curp;
                DELETE FROM alumno_crisis_n5 WHERE curp_alumno = v_curp;
                DELETE FROM alumno_fracaso WHERE curp_alumno = v_curp;
                DELETE FROM perfil_consentimiento WHERE curp_alumno = v_curp;
                DELETE FROM perfil_arquetipo WHERE curp_alumno = v_curp;
                DELETE FROM perfil_macro_area_puntaje WHERE curp_alumno = v_curp;
                DELETE FROM perfil_estimacion WHERE curp_alumno = v_curp;
                DELETE pf FROM perfil_features pf
                INNER JOIN perfil_sesion ps ON pf.codigo_sesion_juego = ps.codigo_sesion_juego
                WHERE ps.curp_alumno = v_curp;
                DELETE ev FROM perfil_evento ev
                INNER JOIN perfil_sesion ps ON ev.codigo_sesion_juego = ps.codigo_sesion_juego
                WHERE ps.curp_alumno = v_curp;
                DELETE FROM perfil_sesion WHERE curp_alumno = v_curp;
                DELETE FROM ranking_arcade_mision WHERE curp_alumno = v_curp;
                DELETE FROM perfil_arcade_alias WHERE curp_alumno = v_curp;
                DELETE FROM dictamenes_doble_arbitro WHERE curp_sustentante = v_curp;
                DELETE FROM seguimiento_egresados WHERE curp_alumno = v_curp;

                UPDATE inscripciones
                SET codigo_estado = 'CONF'
                WHERE curp_alumno = v_curp AND folio_inscripcion LIKE 'INS-DEMO-2027-%';
            END
        SQL);

        // 3. Reforzar sp_sanear_cuentas_demo incluyendo reprogramacion_evidencia, ranking_arcade_mision y perfil_arcade_alias
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_sanear_cuentas_demo');
        DB::unprepared(<<<'SQL'
            CREATE PROCEDURE sp_sanear_cuentas_demo()
            BEGIN
                DELETE ra FROM respuestas_alumnos ra
                INNER JOIN examenes_hechos eh ON ra.folio_examen = eh.folio_examen
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'EXAMEN' AND srt.clave_registro = eh.folio_examen
                WHERE eh.curp LIKE 'DEMO%'
                   OR eh.folio_examen LIKE 'EX-SIM-DEMO%'
                   OR srt.clave_registro IS NOT NULL;

                DELETE er FROM evaluaciones_respuestas er
                INNER JOIN examenes_hechos eh ON er.folio_examen = eh.folio_examen
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'EXAMEN' AND srt.clave_registro = eh.folio_examen
                WHERE eh.curp LIKE 'DEMO%'
                   OR eh.folio_examen LIKE 'EX-SIM-DEMO%'
                   OR srt.clave_registro IS NOT NULL;

                DELETE re FROM reprogramacion_evidencia re
                INNER JOIN reprogramacion_ventana rv ON re.codigo_reprogramacion = rv.codigo_reprogramacion
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'EXAMEN' AND srt.clave_registro = rv.folio_examen
                WHERE rv.curp_alumno LIKE 'DEMO%'
                   OR srt.clave_registro IS NOT NULL;

                DELETE rv FROM reprogramacion_ventana rv
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'EXAMEN' AND srt.clave_registro = rv.folio_examen
                WHERE rv.curp_alumno LIKE 'DEMO%'
                   OR srt.clave_registro IS NOT NULL;

                DELETE xr FROM examenes_reactivos xr
                INNER JOIN examenes_hechos eh ON xr.folio_examen = eh.folio_examen
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'EXAMEN' AND srt.clave_registro = eh.folio_examen
                WHERE (eh.curp LIKE 'DEMO%' AND eh.folio_examen NOT LIKE 'EX-SIM-DEMO%')
                   OR srt.clave_registro IS NOT NULL;

                DELETE eh FROM examenes_hechos eh
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'EXAMEN' AND srt.clave_registro = eh.folio_examen
                WHERE (eh.curp LIKE 'DEMO%' AND eh.folio_examen NOT LIKE 'EX-SIM-DEMO%')
                   OR srt.clave_registro IS NOT NULL;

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
                   OR eh.folio_examen LIKE 'EX-SIM-DEMO%';

                DELETE ra FROM respuestas_alumnos ra
                INNER JOIN reactivos r ON r.clave_reactivo = ra.clave_reactivo
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'REACTIVO_STEM' AND srt.clave_registro = r.clave_reactivo
                WHERE r.clave_reactivo LIKE 'REASBX%' OR srt.clave_registro IS NOT NULL;

                DELETE er FROM evaluaciones_respuestas er
                INNER JOIN reactivos r ON r.clave_reactivo = er.clave_reactivo
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'REACTIVO_STEM' AND srt.clave_registro = r.clave_reactivo
                WHERE r.clave_reactivo LIKE 'REASBX%' OR srt.clave_registro IS NOT NULL;

                DELETE xr FROM examenes_reactivos xr
                INNER JOIN reactivos r ON r.clave_reactivo = xr.clave_reactivo
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'REACTIVO_STEM' AND srt.clave_registro = r.clave_reactivo
                WHERE r.clave_reactivo LIKE 'REASBX%' OR srt.clave_registro IS NOT NULL;

                DELETE ij FROM imagenes_justificacion ij
                INNER JOIN reactivos r ON r.clave_reactivo = ij.clave_reactivo
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'REACTIVO_STEM' AND srt.clave_registro = r.clave_reactivo
                WHERE r.clave_reactivo LIKE 'REASBX%' OR srt.clave_registro IS NOT NULL;

                DELETE mr FROM metricas_reactivos mr
                INNER JOIN reactivos r ON r.clave_reactivo = mr.clave_reactivo
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'REACTIVO_STEM' AND srt.clave_registro = r.clave_reactivo
                WHERE r.clave_reactivo LIKE 'REASBX%' OR srt.clave_registro IS NOT NULL;

                DELETE o FROM opciones_respuesta o
                INNER JOIN reactivos r ON r.clave_reactivo = o.clave_reactivo
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'REACTIVO_STEM' AND srt.clave_registro = r.clave_reactivo
                WHERE r.clave_reactivo LIKE 'REASBX%' OR srt.clave_registro IS NOT NULL;

                DELETE r FROM reactivos r
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'REACTIVO_STEM' AND srt.clave_registro = r.clave_reactivo
                WHERE r.clave_reactivo LIKE 'REASBX%' OR srt.clave_registro IS NOT NULL;

                UPDATE reactivos SET codigo_estado = 'APRO' WHERE clave_reactivo LIKE 'READEM%';

                DELETE rap FROM respuestas_aspirantes_psi rap
                INNER JOIN reactivos_psicometricos rp ON rp.clave_reactivo_psi = rap.clave_reactivo_psi
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'REACTIVO_PSI' AND srt.clave_registro = rp.clave_reactivo_psi
                WHERE rp.clave_reactivo_psi LIKE 'IQSBX%'
                   OR rp.clave_reactivo_psi LIKE 'VOCSBX%'
                   OR srt.clave_registro IS NOT NULL;

                DELETE op FROM opciones_psicometricas op
                INNER JOIN reactivos_psicometricos rp ON rp.clave_reactivo_psi = op.clave_reactivo_psi
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'REACTIVO_PSI' AND srt.clave_registro = rp.clave_reactivo_psi
                WHERE rp.clave_reactivo_psi LIKE 'IQSBX%'
                   OR rp.clave_reactivo_psi LIKE 'VOCSBX%'
                   OR srt.clave_registro IS NOT NULL;

                DELETE rp FROM reactivos_psicometricos rp
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'REACTIVO_PSI' AND srt.clave_registro = rp.clave_reactivo_psi
                WHERE rp.clave_reactivo_psi LIKE 'IQSBX%'
                   OR rp.clave_reactivo_psi LIKE 'VOCSBX%'
                   OR srt.clave_registro IS NOT NULL;

                UPDATE reactivos_psicometricos
                SET activo = 1
                WHERE clave_reactivo_psi LIKE 'IQDEM%' OR clave_reactivo_psi LIKE 'VOCDEM%';

                DELETE FROM documentos_expedidos WHERE curp_destinatario LIKE 'DEMO%';
                DELETE rap FROM respuestas_aspirantes_psi rap INNER JOIN evaluaciones_aspirantes ea ON rap.folio_evaluacion_psi = ea.folio_evaluacion_psi WHERE ea.curp_alumno LIKE 'DEMO%';
                DELETE FROM evaluaciones_aspirantes WHERE curp_alumno LIKE 'DEMO%';
                DELETE FROM alumno_insignia WHERE curp_alumno LIKE 'DEMO%';
                DELETE FROM alumno_progreso_ronda WHERE curp_alumno LIKE 'DEMO%';
                DELETE FROM alumno_creacion_n4 WHERE curp_alumno LIKE 'DEMO%';
                DELETE FROM alumno_crisis_n5 WHERE curp_alumno LIKE 'DEMO%';
                DELETE FROM alumno_fracaso WHERE curp_alumno LIKE 'DEMO%';
                DELETE FROM perfil_consentimiento WHERE curp_alumno LIKE 'DEMO%';
                DELETE FROM perfil_arquetipo WHERE curp_alumno LIKE 'DEMO%';
                DELETE FROM perfil_macro_area_puntaje WHERE curp_alumno LIKE 'DEMO%';
                DELETE FROM perfil_estimacion WHERE curp_alumno LIKE 'DEMO%';
                DELETE pf FROM perfil_features pf INNER JOIN perfil_sesion ps ON pf.codigo_sesion_juego = ps.codigo_sesion_juego WHERE ps.curp_alumno LIKE 'DEMO%';
                DELETE ev FROM perfil_evento ev INNER JOIN perfil_sesion ps ON ev.codigo_sesion_juego = ps.codigo_sesion_juego WHERE ps.curp_alumno LIKE 'DEMO%';
                DELETE FROM perfil_sesion WHERE curp_alumno LIKE 'DEMO%';
                DELETE FROM ranking_arcade_mision WHERE curp_alumno LIKE 'DEMO%';
                DELETE FROM perfil_arcade_alias WHERE curp_alumno LIKE 'DEMO%';
                DELETE FROM dictamenes_doble_arbitro WHERE curp_sustentante LIKE 'DEMO%';
                DELETE FROM seguimiento_egresados WHERE curp_alumno LIKE 'DEMO%';

                DELETE ie FROM inscripciones_ejes ie
                INNER JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'INSCRIPCION' AND srt.clave_registro = ie.folio_inscripcion;

                DELETE rap FROM respuestas_aspirantes_psi rap
                INNER JOIN evaluaciones_aspirantes ea ON rap.folio_evaluacion_psi = ea.folio_evaluacion_psi
                INNER JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'INSCRIPCION' AND srt.clave_registro = ea.folio_inscripcion;

                DELETE ea FROM evaluaciones_aspirantes ea
                INNER JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'INSCRIPCION' AND srt.clave_registro = ea.folio_inscripcion;

                DELETE i FROM inscripciones i
                INNER JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'INSCRIPCION' AND srt.clave_registro = i.folio_inscripcion
                WHERE i.folio_inscripcion NOT LIKE 'INS-DEMO-2027-%';

                UPDATE inscripciones SET codigo_estado = 'CONF' WHERE folio_inscripcion LIKE 'INS-DEMO-2027-%';

                UPDATE personas SET nombre = 'JUAN CARLOS', primer_apellido = 'HERNANDEZ', segundo_apellido = 'SALAZAR', codigo_genero = 'M', telefono = '3191234501', correo_electronico = 'demo.alumno@retoiguana.mx' WHERE curp = 'DEMO010101HNNSAL01';
                UPDATE personas SET nombre = 'ALVARO DEMO', primer_apellido = 'MONTES', segundo_apellido = 'CASTILLO', codigo_genero = 'M', telefono = '3191234512', correo_electronico = 'alvaro.demo@retoiguana.mx' WHERE curp = 'DEMO010101HNNSAL02';
                UPDATE personas SET nombre = 'BEATRIZ DEMO', primer_apellido = 'SANDOVAL', segundo_apellido = 'LOPEZ', codigo_genero = 'F', telefono = '3191234513', correo_electronico = 'beatriz.demo@retoiguana.mx' WHERE curp = 'DEMO010101HNNSAL03';

                UPDATE personas SET nombre = 'FERNANDO', primer_apellido = 'SALGADO', segundo_apellido = 'RIOS', codigo_genero = 'M', correo_electronico = 'demo.director@retoiguana.mx', telefono = '3191234502' WHERE curp = 'DEMO010101HNNSDR02';
                UPDATE personas SET nombre = 'CARMEN', primer_apellido = 'DELGADILLO', segundo_apellido = 'LOPEZ', codigo_genero = 'F', correo_electronico = 'demo.coordinador@retoiguana.mx', telefono = '3191234503' WHERE curp = 'DEMO010101HNNSCO03';
                UPDATE personas SET nombre = 'MANUEL', primer_apellido = 'VALENZUELA', segundo_apellido = 'ORTIZ', codigo_genero = 'M', correo_electronico = 'demo.evaluador@retoiguana.mx', telefono = '3191234504' WHERE curp = 'DEMO010101HNNSEV04';
                UPDATE personas SET nombre = 'RICARDO', primer_apellido = 'MENDOZA', segundo_apellido = 'TORRES', codigo_genero = 'M', correo_electronico = 'demo.docente@retoiguana.mx', telefono = '3191234505' WHERE curp = 'DEMO010101HNNSDO05';
                UPDATE personas SET nombre = 'VALERIA', primer_apellido = 'RIOS', segundo_apellido = 'CASTILLO', codigo_genero = 'F', correo_electronico = 'demo.orientador@retoiguana.mx', telefono = '3191234507' WHERE curp = 'DEMO010101HNNSOR07';

                UPDATE cuentas_acceso SET activo = 1, correo_acceso = 'demo.director@retoiguana.mx' WHERE curp = 'DEMO010101HNNSDR02';
                UPDATE cuentas_acceso SET activo = 1, correo_acceso = 'demo.coordinador@retoiguana.mx' WHERE curp = 'DEMO010101HNNSCO03';
                UPDATE cuentas_acceso SET activo = 1, correo_acceso = 'demo.evaluador@retoiguana.mx' WHERE curp = 'DEMO010101HNNSEV04';
                UPDATE cuentas_acceso SET activo = 1, correo_acceso = 'demo.docente@retoiguana.mx' WHERE curp = 'DEMO010101HNNSDO05';
                UPDATE cuentas_acceso SET activo = 1, correo_acceso = 'demo.orientador@retoiguana.mx' WHERE curp = 'DEMO010101HNNSOR07';

                DELETE FROM sandbox_registros_temporales;
            END
        SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_reiniciar_alumno_sandbox');
    }
};
