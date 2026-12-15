<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Mantener TODAS las cuentas DEMO* en 18DCT0100F (CBTIS 100 · UEMSTIS)
        DB::table('usuario_planteles')
            ->where('curp', 'DEMO010101HNNSDO06')
            ->delete();
        DB::table('usuario_planteles')->updateOrInsert(
            ['curp' => 'DEMO010101HNNSDO06', 'clave_plantel' => '18DCT0100F'],
            [
                'es_principal' => 1,
                'activo' => 1,
                'asignado_por_curp' => 'ADMI010101HNNSXX01',
                'fecha_asignacion' => now(),
            ]
        );
        DB::table('docentes')
            ->where('curp', 'DEMO010101HNNSDO06')
            ->update(['clave_plantel_adscripcion' => '18DCT0100F']);
        DB::table('historial_docentes_plantel')
            ->where('curp', 'DEMO010101HNNSDO06')
            ->update(['clave_plantel' => '18DCT0100F']);

        // Crear autor Sandbox externo (SBXAUT010101HNNS06) adscrito a 18DCT0157G (UEMSTIS externo) para reactivos READEM*
        $curpExt = 'SBXAUT010101HNNS06';
        DB::table('personas')->updateOrInsert(
            ['curp' => $curpExt],
            [
                'nombre' => 'AUTOR EXTERNO',
                'primer_apellido' => 'SANDBOX',
                'segundo_apellido' => 'UEMSTIS',
                'codigo_genero' => 'M',
                'telefono' => '3191234516',
                'correo_electronico' => 'sbx.autor.ext@retoiguana.mx',
            ]
        );
        DB::table('docentes')->updateOrInsert(
            ['curp' => $curpExt],
            [
                'clave_plantel_adscripcion' => '18DCT0157G',
                'especialidad' => 'Ciencias Exactas Sandbox',
            ]
        );
        DB::table('historial_docentes_plantel')->updateOrInsert(
            ['curp' => $curpExt, 'clave_plantel' => '18DCT0157G', 'fecha_inicio' => '2025-01-01'],
            ['fecha_fin' => null, 'codigo_estado' => 'ACT']
        );
        if (! DB::table('cuentas_acceso')->where('curp', $curpExt)->exists()) {
            DB::table('cuentas_acceso')->insert([
                'curp' => $curpExt,
                'correo_acceso' => 'sbx.autor.ext@retoiguana.mx',
                'contrasena_hash' => Hash::make('SbxAuto#Locked2027'),
                'codigo_rol' => 'DOC_EMS',
                'activo' => 1,
                'es_canonico' => 0,
            ]);
        }
        DB::table('usuario_planteles')->updateOrInsert(
            ['curp' => $curpExt, 'clave_plantel' => '18DCT0157G'],
            [
                'es_principal' => 1,
                'activo' => 1,
                'asignado_por_curp' => 'ADMI010101HNNSXX01',
                'fecha_asignacion' => now(),
            ]
        );
        DB::table('usuario_roles')->updateOrInsert(
            ['curp' => $curpExt, 'codigo_rol' => 'DOC_EMS'],
            ['activo' => 1, 'es_principal' => 1, 'asignado_por_curp' => 'ADMI010101HNNSXX01', 'fecha_asignacion' => now()]
        );

        DB::table('reactivos')
            ->where('clave_reactivo', 'like', 'READEM%')
            ->update([
                'curp_autor' => $curpExt,
                'clave_plantel_autor' => '18DCT0157G',
                'codigo_subsistema_autor' => 'UEMSTIS',
            ]);

        // 2. Restaurar fixture histórico 5FN de anomalía documentada (NormalizacionExamenes5FNTest)
        if (! DB::table('inscripciones')->where('folio_inscripcion', 'INSTESTSIN01')->exists()
            && DB::table('alumnos')->where('curp', 'ALUM090909HNNRXX02')->exists()) {
            DB::table('inscripciones')->insert([
                'folio_inscripcion' => 'INSTESTSIN01',
                'folio_participante_evento' => 'RI26-TEST',
                'curp_alumno' => 'ALUM090909HNNRXX02',
                'clave_plantel' => '18ETC0010X',
                'codigo_convocatoria' => 'CONV-2026',
                'fecha_inscripcion' => '2026-10-15 18:19:26',
                'codigo_estado' => 'CONF',
            ]);
        }
        if (DB::table('inscripciones')->where('folio_inscripcion', 'INSTESTSIN01')->exists()
            && DB::table('alumnos')->where('curp', 'ALUM080808HNNRXX01')->exists()
            && ! DB::table('examenes_hechos')->where('folio_examen', 'EXMATALUM08261015182203')->exists()) {
            DB::table('plantel_oferta_ejes')->updateOrInsert(
                ['clave_plantel' => '18ETC0010X', 'codigo_eje' => 'MAT', 'codigo_convocatoria' => 'CONV-2026'],
                []
            );
            DB::table('alumno_elegibilidad_eje')->updateOrInsert(
                ['curp' => 'ALUM080808HNNRXX01', 'codigo_eje' => 'MAT', 'codigo_convocatoria' => 'CONV-2026'],
                []
            );
            DB::table('alumno_sede_registro')->updateOrInsert(
                ['curp' => 'ALUM080808HNNRXX01', 'clave_plantel' => '18ETC0010X', 'codigo_convocatoria' => 'CONV-2026'],
                ['fecha_registro' => '2026-10-15']
            );
            DB::table('examenes_hechos')->insert([
                'folio_examen' => 'EXMATALUM08261015182203',
                'folio_inscripcion' => 'INSTESTSIN01',
                'curp' => 'ALUM080808HNNRXX01',
                'clave_plantel' => '18ETC0010X',
                'codigo_eje' => 'MAT',
                'codigo_convocatoria' => 'CONV-2026',
                'fecha_programada' => '2026-10-15 18:22:03',
                'fecha_inicio' => null,
                'fecha_finalizacion' => null,
                'duracion_minutos' => 90,
                'total_reactivos' => 10,
                'calificacion_obtenida' => null,
                'verificado_comite' => 0,
                'resultados_publicados' => 0,
                'curp_evaluador_verifico' => null,
                'fecha_verificacion' => null,
                'codigo_estado' => 'PROG',
            ]);
        }

        // 3. Limpiar docente residual DOCD850101HNNRXX01 antes de reforzar sp_sanear_cuentas_demo()
        DB::table('convocatoria_docentes_plantel')->where('curp_docente', 'DOCD850101HNNRXX01')->delete();
        DB::table('historial_docentes_plantel')->where('curp', 'DOCD850101HNNRXX01')->delete();
        DB::table('plantel_coordinadores')->where('curp_coordinador', 'DOCD850101HNNRXX01')->delete();
        DB::table('usuario_planteles')->where('curp', 'DOCD850101HNNRXX01')->delete();
        DB::table('usuario_roles')->where('curp', 'DOCD850101HNNRXX01')->delete();
        DB::table('usuario_ejes')->where('curp', 'DOCD850101HNNRXX01')->delete();
        DB::table('preferencias_usuario')->where('curp', 'DOCD850101HNNRXX01')->delete();
        DB::table('cuentas_acceso')->where('curp', 'DOCD850101HNNRXX01')->delete();
        DB::table('docentes')->where('curp', 'DOCD850101HNNRXX01')->delete();
        DB::table('sandbox_registros_temporales')->where('clave_registro', 'DOCD850101HNNRXX01')->delete();
        if (! DB::table('auditoria_eventos_atomicos')->where('curp_actor', 'DOCD850101HNNRXX01')->exists()) {
            DB::table('personas')->where('curp', 'DOCD850101HNNRXX01')->delete();
        }

        // 4. Reemplazar sp_sanear_cuentas_demo() contemplando TODAS las FKs hijas (incl. convocatoria_docentes_plantel)
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_sanear_cuentas_demo');
        DB::unprepared(<<<'SQL'
            CREATE PROCEDURE sp_sanear_cuentas_demo()
            BEGIN
                -- A. Respuestas y exámenes generados dinámicamente en Sandbox o sobre cuentas DEMO
                DELETE ra FROM respuestas_alumnos ra
                INNER JOIN examenes_hechos eh ON ra.folio_examen = eh.folio_examen
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'EXAMEN' AND srt.clave_registro = eh.folio_examen
                WHERE eh.curp LIKE 'DEMO%'
                   OR eh.folio_examen LIKE 'EX-SIM-DEMO%'
                   OR eh.folio_examen LIKE 'EXMATEAL0%'
                   OR eh.folio_examen LIKE 'EXFISIAL0%'
                   OR eh.folio_examen LIKE 'EXQUIMAL0%'
                   OR srt.clave_registro IS NOT NULL;

                DELETE er FROM evaluaciones_respuestas er
                LEFT JOIN examenes_hechos eh ON er.folio_examen = eh.folio_examen
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'EXAMEN' AND srt.clave_registro = er.folio_examen
                WHERE eh.curp LIKE 'DEMO%'
                   OR er.folio_examen LIKE 'EX-SIM-DEMO%'
                   OR er.folio_examen LIKE 'EXMATEAL0%'
                   OR er.folio_examen LIKE 'EXFISIAL0%'
                   OR er.folio_examen LIKE 'EXQUIMAL0%'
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
                   OR eh.folio_examen LIKE 'EX-SIM-DEMO%'
                   OR eh.folio_examen LIKE 'EXMATEAL0%'
                   OR eh.folio_examen LIKE 'EXFISIAL0%'
                   OR eh.folio_examen LIKE 'EXQUIMAL0%';

                -- B. Reactivos temporales creados en Sandbox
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
                WHERE clave_reactivo_psi LIKE 'IQDEM%'
                   OR clave_reactivo_psi LIKE 'VOCDEM%';

                -- C. Limpiar psicométricos, documentos, juego Misión Instinto, dictámenes y egresados DEMO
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
                DELETE FROM dictamenes_doble_arbitro WHERE curp_sustentante LIKE 'DEMO%';
                DELETE FROM seguimiento_egresados WHERE curp_alumno LIKE 'DEMO%';

                -- D. Eliminar inscripciones creadas en Sandbox (no las base INS-DEMO-2027-%)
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

                UPDATE inscripciones
                SET codigo_estado = 'CONF'
                WHERE folio_inscripcion LIKE 'INS-DEMO-2027-%';

                -- Purgar alumnos y docentes efímeros creados exclusivamente en Sandbox (orden hijo -> padre)
                DELETE aee FROM alumno_elegibilidad_eje aee
                INNER JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'ALUMNO' AND srt.clave_registro = aee.curp
                WHERE srt.clave_registro NOT LIKE 'DEMO010101%'
                  AND NOT EXISTS (SELECT 1 FROM examenes_hechos eh WHERE eh.curp = aee.curp AND eh.codigo_eje = aee.codigo_eje AND eh.codigo_convocatoria = aee.codigo_convocatoria);

                DELETE asr FROM alumno_sede_registro asr
                INNER JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'ALUMNO' AND srt.clave_registro = asr.curp
                WHERE srt.clave_registro NOT LIKE 'DEMO010101%'
                  AND NOT EXISTS (SELECT 1 FROM examenes_hechos eh WHERE eh.curp = asr.curp AND eh.clave_plantel = asr.clave_plantel AND eh.codigo_convocatoria = asr.codigo_convocatoria);

                DELETE hap FROM historial_alumnos_plantel hap
                INNER JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'ALUMNO' AND srt.clave_registro = hap.curp
                WHERE srt.clave_registro NOT LIKE 'DEMO010101%';

                DELETE cdp FROM convocatoria_docentes_plantel cdp
                INNER JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'DOCENTE' AND srt.clave_registro = cdp.curp_docente
                WHERE srt.clave_registro NOT LIKE 'DEMO010101%'
                  AND srt.clave_registro <> 'SBXAUT010101HNNS06';

                DELETE hdp FROM historial_docentes_plantel hdp
                INNER JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'DOCENTE' AND srt.clave_registro = hdp.curp
                WHERE srt.clave_registro NOT LIKE 'DEMO010101%'
                  AND srt.clave_registro <> 'SBXAUT010101HNNS06';

                DELETE pc FROM plantel_coordinadores pc
                INNER JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'DOCENTE' AND srt.clave_registro = pc.curp_coordinador
                WHERE srt.clave_registro NOT LIKE 'DEMO010101%';

                DELETE ue FROM usuario_ejes ue
                INNER JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad IN ('ALUMNO', 'DOCENTE') AND srt.clave_registro = ue.curp
                WHERE srt.clave_registro NOT LIKE 'DEMO010101%';

                DELETE up FROM usuario_planteles up
                INNER JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad IN ('ALUMNO', 'DOCENTE') AND srt.clave_registro = up.curp
                WHERE srt.clave_registro NOT LIKE 'DEMO010101%'
                  AND srt.clave_registro <> 'SBXAUT010101HNNS06';

                DELETE ur FROM usuario_roles ur
                INNER JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad IN ('ALUMNO', 'DOCENTE') AND srt.clave_registro = ur.curp
                WHERE srt.clave_registro NOT LIKE 'DEMO010101%'
                  AND srt.clave_registro <> 'SBXAUT010101HNNS06';

                DELETE upe FROM usuario_perfiles upe
                INNER JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad IN ('ALUMNO', 'DOCENTE') AND srt.clave_registro = upe.curp
                WHERE srt.clave_registro NOT LIKE 'DEMO010101%';

                DELETE usec FROM usuario_secciones_estado usec
                INNER JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad IN ('ALUMNO', 'DOCENTE') AND srt.clave_registro = usec.curp
                WHERE srt.clave_registro NOT LIKE 'DEMO010101%';

                DELETE pu FROM preferencias_usuario pu
                INNER JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad IN ('ALUMNO', 'DOCENTE') AND srt.clave_registro = pu.curp
                WHERE srt.clave_registro NOT LIKE 'DEMO010101%';

                DELETE hc FROM historial_contrasenas hc
                INNER JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad IN ('ALUMNO', 'DOCENTE') AND srt.clave_registro = hc.curp
                WHERE srt.clave_registro NOT LIKE 'DEMO010101%';

                DELETE trc FROM tokens_recuperacion_contrasena trc
                INNER JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad IN ('ALUMNO', 'DOCENTE') AND srt.clave_registro = trc.curp
                WHERE srt.clave_registro NOT LIKE 'DEMO010101%';

                DELETE a FROM alumnos a
                INNER JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'ALUMNO' AND srt.clave_registro = a.curp
                WHERE srt.clave_registro NOT LIKE 'DEMO010101%'
                  AND NOT EXISTS (SELECT 1 FROM inscripciones i WHERE i.curp_alumno = a.curp)
                  AND NOT EXISTS (SELECT 1 FROM evaluaciones_aspirantes ea WHERE ea.curp_alumno = a.curp)
                  AND NOT EXISTS (SELECT 1 FROM historial_alumnos_plantel hap WHERE hap.curp = a.curp);

                DELETE d FROM docentes d
                INNER JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'DOCENTE' AND srt.clave_registro = d.curp
                WHERE srt.clave_registro NOT LIKE 'DEMO010101%'
                  AND srt.clave_registro <> 'SBXAUT010101HNNS06'
                  AND NOT EXISTS (SELECT 1 FROM reactivos r WHERE r.curp_autor = d.curp)
                  AND NOT EXISTS (SELECT 1 FROM inscripciones_ejes ie WHERE ie.curp_docente_asesor = d.curp)
                  AND NOT EXISTS (SELECT 1 FROM convocatoria_docentes_plantel cdp WHERE cdp.curp_docente = d.curp)
                  AND NOT EXISTS (SELECT 1 FROM historial_docentes_plantel hdp WHERE hdp.curp = d.curp);

                DELETE ca FROM cuentas_acceso ca
                INNER JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad IN ('ALUMNO', 'DOCENTE') AND srt.clave_registro = ca.curp
                WHERE srt.clave_registro NOT LIKE 'DEMO010101%'
                  AND srt.clave_registro <> 'SBXAUT010101HNNS06'
                  AND NOT EXISTS (SELECT 1 FROM alumnos al WHERE al.curp = ca.curp)
                  AND NOT EXISTS (SELECT 1 FROM docentes dc WHERE dc.curp = ca.curp)
                  AND NOT EXISTS (SELECT 1 FROM convocatoria_planteles_participantes cpp WHERE cpp.curp_valido_por = ca.curp)
                  AND NOT EXISTS (SELECT 1 FROM preferencias_usuario pu WHERE pu.curp = ca.curp)
                  AND NOT EXISTS (SELECT 1 FROM historial_contrasenas hc WHERE hc.curp = ca.curp)
                  AND NOT EXISTS (SELECT 1 FROM tokens_recuperacion_contrasena trc WHERE trc.curp = ca.curp);

                DELETE p FROM personas p
                INNER JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad IN ('ALUMNO', 'DOCENTE') AND srt.clave_registro = p.curp
                WHERE srt.clave_registro NOT LIKE 'DEMO010101%'
                  AND srt.clave_registro <> 'SBXAUT010101HNNS06'
                  AND NOT EXISTS (SELECT 1 FROM cuentas_acceso ca WHERE ca.curp = p.curp)
                  AND NOT EXISTS (SELECT 1 FROM alumnos al WHERE al.curp = p.curp)
                  AND NOT EXISTS (SELECT 1 FROM docentes dc WHERE dc.curp = p.curp)
                  AND NOT EXISTS (SELECT 1 FROM directores dir WHERE dir.curp = p.curp)
                  AND NOT EXISTS (SELECT 1 FROM plantel_coordinadores pc WHERE pc.curp_coordinador = p.curp)
                  AND NOT EXISTS (SELECT 1 FROM planteles_configuracion pconf WHERE pconf.curp_director_actual = p.curp OR pconf.curp_enlace_academico = p.curp)
                  AND NOT EXISTS (SELECT 1 FROM cat_firmante_autorizado cfa WHERE cfa.curp = p.curp)
                  AND NOT EXISTS (SELECT 1 FROM documentos_expedidos dexp WHERE dexp.curp_destinatario = p.curp)
                  AND NOT EXISTS (SELECT 1 FROM reprogramacion_ventana rv WHERE rv.curp_alumno = p.curp)
                  AND NOT EXISTS (SELECT 1 FROM dictamenes_doble_arbitro dda WHERE dda.curp_sustentante = p.curp)
                  AND NOT EXISTS (SELECT 1 FROM evaluaciones_respuestas er WHERE er.curp_evaluador = p.curp)
                  AND NOT EXISTS (SELECT 1 FROM examenes_hechos eh WHERE eh.curp_evaluador_verifico = p.curp)
                  AND NOT EXISTS (SELECT 1 FROM alumno_elegibilidad_eje aee WHERE aee.curp = p.curp)
                  AND NOT EXISTS (SELECT 1 FROM alumno_sede_registro asr WHERE asr.curp = p.curp)
                  AND NOT EXISTS (SELECT 1 FROM auditoria_eventos_atomicos aea WHERE aea.curp_actor = p.curp);

                -- E. Restaurar datos canónicos de perfiles base DEMO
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

                UPDATE personas SET nombre = 'DIRECTOR DEMO', primer_apellido = 'PLANTEL', segundo_apellido = 'SANDBOX', correo_electronico = 'demo.director@retoiguana.mx', telefono = '3191234502' WHERE curp = 'DEMO010101HNNSDR02';
                UPDATE personas SET nombre = 'COORDINADOR DEMO', primer_apellido = 'ACADEMICO', segundo_apellido = 'SANDBOX', correo_electronico = 'demo.coordinador@retoiguana.mx', telefono = '3191234503' WHERE curp = 'DEMO010101HNNSCO03';
                UPDATE personas SET nombre = 'DOCENTE ASESOR DEMO', primer_apellido = 'EVALUADOR', segundo_apellido = 'SANDBOX', correo_electronico = 'demo.evaluador@retoiguana.mx', telefono = '3191234504' WHERE curp = 'DEMO010101HNNSEV04';
                UPDATE personas SET nombre = 'DOCENTE DEMO', primer_apellido = 'ACADEMICO', segundo_apellido = 'SANDBOX', correo_electronico = 'demo.docente@retoiguana.mx', telefono = '3191234505' WHERE curp = 'DEMO010101HNNSDO05';
                UPDATE personas SET nombre = 'ORIENTADOR VOCACIONAL DEMO', primer_apellido = 'TUTORIA', segundo_apellido = 'SANDBOX', correo_electronico = 'demo.orientador@retoiguana.mx', telefono = '3191234507' WHERE curp = 'DEMO010101HNNSOR07';

                UPDATE cuentas_acceso SET activo = 1, correo_acceso = 'demo.director@retoiguana.mx' WHERE curp = 'DEMO010101HNNSDR02';
                UPDATE cuentas_acceso SET activo = 1, correo_acceso = 'demo.coordinador@retoiguana.mx' WHERE curp = 'DEMO010101HNNSCO03';
                UPDATE cuentas_acceso SET activo = 1, correo_acceso = 'demo.evaluador@retoiguana.mx' WHERE curp = 'DEMO010101HNNSEV04';
                UPDATE cuentas_acceso SET activo = 1, correo_acceso = 'demo.docente@retoiguana.mx' WHERE curp = 'DEMO010101HNNSDO05';
                UPDATE cuentas_acceso SET activo = 1, correo_acceso = 'demo.orientador@retoiguana.mx' WHERE curp = 'DEMO010101HNNSOR07';

                DELETE FROM sandbox_registros_temporales;
            END;
        SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_sanear_cuentas_demo');
    }
};
