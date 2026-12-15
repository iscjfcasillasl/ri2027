<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * PLA-131: Restaura en sp_sanear_cuentas_demo() la purga completa de alumnos/docentes
 * efímeros creados en Sandbox (sandbox_registros_temporales + prefijo SBX%) que fue
 * omitida al reemplazar el procedimiento en 000128, preservando los datos concordantes
 * de cuentas DEMO base (PLA-129) y la limpieza arcade/evidencias (PLA-131).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_sanear_cuentas_demo');
        DB::unprepared(<<<'SQL'
            CREATE PROCEDURE sp_sanear_cuentas_demo()
            BEGIN
                DELETE ra FROM respuestas_alumnos ra
                INNER JOIN examenes_hechos eh ON ra.folio_examen = eh.folio_examen
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'EXAMEN' AND srt.clave_registro = eh.folio_examen
                WHERE eh.curp LIKE 'DEMO%'
                   OR eh.curp LIKE 'SBX%'
                   OR eh.folio_examen LIKE 'EX-SIM-DEMO%'
                   OR srt.clave_registro IS NOT NULL;

                DELETE er FROM evaluaciones_respuestas er
                INNER JOIN examenes_hechos eh ON er.folio_examen = eh.folio_examen
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'EXAMEN' AND srt.clave_registro = eh.folio_examen
                WHERE eh.curp LIKE 'DEMO%'
                   OR eh.curp LIKE 'SBX%'
                   OR eh.folio_examen LIKE 'EX-SIM-DEMO%'
                   OR srt.clave_registro IS NOT NULL;

                DELETE re FROM reprogramacion_evidencia re
                INNER JOIN reprogramacion_ventana rv ON re.codigo_reprogramacion = rv.codigo_reprogramacion
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'EXAMEN' AND srt.clave_registro = rv.folio_examen
                WHERE rv.curp_alumno LIKE 'DEMO%'
                   OR rv.curp_alumno LIKE 'SBX%'
                   OR srt.clave_registro IS NOT NULL;

                DELETE rv FROM reprogramacion_ventana rv
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'EXAMEN' AND srt.clave_registro = rv.folio_examen
                WHERE rv.curp_alumno LIKE 'DEMO%'
                   OR rv.curp_alumno LIKE 'SBX%'
                   OR srt.clave_registro IS NOT NULL;

                DELETE xr FROM examenes_reactivos xr
                INNER JOIN examenes_hechos eh ON xr.folio_examen = eh.folio_examen
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'EXAMEN' AND srt.clave_registro = eh.folio_examen
                WHERE ((eh.curp LIKE 'DEMO%' OR eh.curp LIKE 'SBX%') AND eh.folio_examen NOT LIKE 'EX-SIM-DEMO%')
                   OR srt.clave_registro IS NOT NULL;

                DELETE eh FROM examenes_hechos eh
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'EXAMEN' AND srt.clave_registro = eh.folio_examen
                WHERE ((eh.curp LIKE 'DEMO%' OR eh.curp LIKE 'SBX%') AND eh.folio_examen NOT LIKE 'EX-SIM-DEMO%')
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

                UPDATE reactivos
                SET codigo_estado = 'APRO'
                WHERE clave_reactivo LIKE 'READEM%';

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

                DELETE FROM documentos_expedidos WHERE curp_destinatario LIKE 'DEMO%' OR curp_destinatario LIKE 'SBX%';
                DELETE rap FROM respuestas_aspirantes_psi rap INNER JOIN evaluaciones_aspirantes ea ON rap.folio_evaluacion_psi = ea.folio_evaluacion_psi WHERE ea.curp_alumno LIKE 'DEMO%' OR ea.curp_alumno LIKE 'SBX%';
                DELETE FROM evaluaciones_aspirantes WHERE curp_alumno LIKE 'DEMO%' OR curp_alumno LIKE 'SBX%';
                DELETE FROM alumno_insignia WHERE curp_alumno LIKE 'DEMO%' OR curp_alumno LIKE 'SBX%';
                DELETE FROM alumno_progreso_ronda WHERE curp_alumno LIKE 'DEMO%' OR curp_alumno LIKE 'SBX%';
                DELETE FROM alumno_creacion_n4 WHERE curp_alumno LIKE 'DEMO%' OR curp_alumno LIKE 'SBX%';
                DELETE FROM alumno_crisis_n5 WHERE curp_alumno LIKE 'DEMO%' OR curp_alumno LIKE 'SBX%';
                DELETE FROM alumno_fracaso WHERE curp_alumno LIKE 'DEMO%' OR curp_alumno LIKE 'SBX%';
                DELETE FROM perfil_consentimiento WHERE curp_alumno LIKE 'DEMO%' OR curp_alumno LIKE 'SBX%';
                DELETE FROM perfil_arquetipo WHERE curp_alumno LIKE 'DEMO%' OR curp_alumno LIKE 'SBX%';
                DELETE FROM perfil_macro_area_puntaje WHERE curp_alumno LIKE 'DEMO%' OR curp_alumno LIKE 'SBX%';
                DELETE FROM perfil_estimacion WHERE curp_alumno LIKE 'DEMO%' OR curp_alumno LIKE 'SBX%';
                DELETE pf FROM perfil_features pf INNER JOIN perfil_sesion ps ON pf.codigo_sesion_juego = ps.codigo_sesion_juego WHERE ps.curp_alumno LIKE 'DEMO%' OR ps.curp_alumno LIKE 'SBX%';
                DELETE ev FROM perfil_evento ev INNER JOIN perfil_sesion ps ON ev.codigo_sesion_juego = ps.codigo_sesion_juego WHERE ps.curp_alumno LIKE 'DEMO%' OR ps.curp_alumno LIKE 'SBX%';
                DELETE FROM perfil_sesion WHERE curp_alumno LIKE 'DEMO%' OR curp_alumno LIKE 'SBX%';
                DELETE FROM ranking_arcade_mision WHERE curp_alumno LIKE 'DEMO%' OR curp_alumno LIKE 'SBX%';
                DELETE FROM perfil_arcade_alias WHERE curp_alumno LIKE 'DEMO%' OR curp_alumno LIKE 'SBX%';
                DELETE FROM dictamenes_doble_arbitro WHERE curp_sustentante LIKE 'DEMO%' OR curp_sustentante LIKE 'SBX%';
                DELETE FROM seguimiento_egresados WHERE curp_alumno LIKE 'DEMO%' OR curp_alumno LIKE 'SBX%';

                DELETE ie FROM inscripciones_ejes ie
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'INSCRIPCION' AND srt.clave_registro = ie.folio_inscripcion
                INNER JOIN inscripciones i ON i.folio_inscripcion = ie.folio_inscripcion
                WHERE (srt.clave_registro IS NOT NULL OR i.curp_alumno LIKE 'SBX%')
                  AND i.folio_inscripcion NOT LIKE 'INS-DEMO-2027-%';

                DELETE rap FROM respuestas_aspirantes_psi rap
                INNER JOIN evaluaciones_aspirantes ea ON rap.folio_evaluacion_psi = ea.folio_evaluacion_psi
                INNER JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'INSCRIPCION' AND srt.clave_registro = ea.folio_inscripcion;

                DELETE ea FROM evaluaciones_aspirantes ea
                INNER JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'INSCRIPCION' AND srt.clave_registro = ea.folio_inscripcion;

                DELETE i FROM inscripciones i
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'INSCRIPCION' AND srt.clave_registro = i.folio_inscripcion
                WHERE (srt.clave_registro IS NOT NULL OR i.curp_alumno LIKE 'SBX%')
                  AND i.folio_inscripcion NOT LIKE 'INS-DEMO-2027-%';

                UPDATE inscripciones SET codigo_estado = 'CONF' WHERE folio_inscripcion LIKE 'INS-DEMO-2027-%';

                DELETE aee FROM alumno_elegibilidad_eje aee
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'ALUMNO' AND srt.clave_registro = aee.curp
                WHERE (srt.clave_registro IS NOT NULL OR aee.curp LIKE 'SBX%')
                  AND aee.curp NOT LIKE 'DEMO010101%';

                DELETE asr FROM alumno_sede_registro asr
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'ALUMNO' AND srt.clave_registro = asr.curp
                WHERE (srt.clave_registro IS NOT NULL OR asr.curp LIKE 'SBX%')
                  AND asr.curp NOT LIKE 'DEMO010101%';

                DELETE hap FROM historial_alumnos_plantel hap
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'ALUMNO' AND srt.clave_registro = hap.curp
                WHERE (srt.clave_registro IS NOT NULL OR hap.curp LIKE 'SBX%')
                  AND hap.curp NOT LIKE 'DEMO010101%';

                DELETE ue FROM usuario_ejes ue
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad IN ('ALUMNO', 'DOCENTE') AND srt.clave_registro = ue.curp
                WHERE (srt.clave_registro IS NOT NULL OR ue.curp LIKE 'SBX%')
                  AND ue.curp NOT LIKE 'DEMO010101%';

                DELETE up FROM usuario_planteles up
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad IN ('ALUMNO', 'DOCENTE') AND srt.clave_registro = up.curp
                WHERE (srt.clave_registro IS NOT NULL OR up.curp LIKE 'SBX%')
                  AND up.curp NOT LIKE 'DEMO010101%';

                DELETE ur FROM usuario_roles ur
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad IN ('ALUMNO', 'DOCENTE') AND srt.clave_registro = ur.curp
                WHERE (srt.clave_registro IS NOT NULL OR ur.curp LIKE 'SBX%')
                  AND ur.curp NOT LIKE 'DEMO010101%';

                DELETE upe FROM usuario_perfiles upe
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad IN ('ALUMNO', 'DOCENTE') AND srt.clave_registro = upe.curp
                WHERE (srt.clave_registro IS NOT NULL OR upe.curp LIKE 'SBX%')
                  AND upe.curp NOT LIKE 'DEMO010101%';

                DELETE usec FROM usuario_secciones_estado usec
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad IN ('ALUMNO', 'DOCENTE') AND srt.clave_registro = usec.curp
                WHERE (srt.clave_registro IS NOT NULL OR usec.curp LIKE 'SBX%')
                  AND usec.curp NOT LIKE 'DEMO010101%';

                DELETE pu FROM preferencias_usuario pu
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad IN ('ALUMNO', 'DOCENTE') AND srt.clave_registro = pu.curp
                WHERE (srt.clave_registro IS NOT NULL OR pu.curp LIKE 'SBX%')
                  AND pu.curp NOT LIKE 'DEMO010101%';

                DELETE a FROM alumnos a
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'ALUMNO' AND srt.clave_registro = a.curp
                WHERE (srt.clave_registro IS NOT NULL OR a.curp LIKE 'SBX%')
                  AND a.curp NOT LIKE 'DEMO010101%'
                  AND NOT EXISTS (SELECT 1 FROM inscripciones i WHERE i.curp_alumno = a.curp);

                DELETE hdp FROM historial_docentes_plantel hdp
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'DOCENTE' AND srt.clave_registro = hdp.curp
                WHERE (srt.clave_registro IS NOT NULL OR hdp.curp LIKE 'SBX%')
                  AND hdp.curp NOT LIKE 'DEMO010101%';

                DELETE pc FROM plantel_coordinadores pc
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'DOCENTE' AND srt.clave_registro = pc.curp_coordinador
                WHERE (srt.clave_registro IS NOT NULL OR pc.curp_coordinador LIKE 'SBX%')
                  AND pc.curp_coordinador NOT LIKE 'DEMO010101%';

                DELETE d FROM docentes d
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'DOCENTE' AND srt.clave_registro = d.curp
                WHERE (srt.clave_registro IS NOT NULL OR d.curp LIKE 'SBX%')
                  AND d.curp NOT LIKE 'DEMO010101%'
                  AND NOT EXISTS (SELECT 1 FROM reactivos r WHERE r.curp_autor = d.curp)
                  AND NOT EXISTS (SELECT 1 FROM inscripciones_ejes ie WHERE ie.curp_docente_asesor = d.curp);

                DELETE ca FROM cuentas_acceso ca
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad IN ('ALUMNO', 'DOCENTE') AND srt.clave_registro = ca.curp
                WHERE (srt.clave_registro IS NOT NULL OR ca.curp LIKE 'SBX%')
                  AND ca.curp NOT LIKE 'DEMO010101%'
                  AND NOT EXISTS (SELECT 1 FROM alumnos al WHERE al.curp = ca.curp)
                  AND NOT EXISTS (SELECT 1 FROM docentes dc WHERE dc.curp = ca.curp)
                  AND NOT EXISTS (SELECT 1 FROM convocatoria_planteles_participantes cpp WHERE cpp.curp_valido_por = ca.curp);

                DELETE p FROM personas p
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad IN ('ALUMNO', 'DOCENTE') AND srt.clave_registro = p.curp
                WHERE (srt.clave_registro IS NOT NULL OR p.curp LIKE 'SBX%')
                  AND p.curp NOT LIKE 'DEMO010101%'
                  AND NOT EXISTS (SELECT 1 FROM cuentas_acceso ca WHERE ca.curp = p.curp)
                  AND NOT EXISTS (SELECT 1 FROM alumnos al WHERE al.curp = p.curp)
                  AND NOT EXISTS (SELECT 1 FROM docentes dc WHERE dc.curp = p.curp)
                  AND NOT EXISTS (SELECT 1 FROM auditoria_eventos_atomicos aea WHERE aea.curp_actor = p.curp);

                UPDATE personas SET nombre = 'JUAN CARLOS', primer_apellido = 'HERNANDEZ', segundo_apellido = 'SALAZAR', codigo_genero = 'M', telefono = '3191234501', correo_electronico = 'demo.alumno@retoiguana.mx' WHERE curp = 'DEMO010101HNNSAL01';
                UPDATE alumnos SET numero_control_ems = 'DEMO-2027-01', semestre = 4 WHERE curp = 'DEMO010101HNNSAL01';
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

        DB::statement('CALL sp_sanear_cuentas_demo()');
    }

    public function down(): void
    {
        // Forward-only SP cleanup
    }
};
