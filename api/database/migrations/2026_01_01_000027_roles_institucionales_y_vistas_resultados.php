<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // =========================================================================
        // 1. CONSOLIDACIÓN DE ROLES Y PERFILES INSTITUCIONALES (5NF - Erradicación de ENUMs)
        // =========================================================================
        $rolesOficiales = [
            [
                'codigo_rol' => 'SUPER_ADMIN',
                'nombre'     => 'Super Administrador',
                'descripcion'=> 'Acceso total y sin restricciones a todos los módulos, planteles, configuraciones y auditorías de la plataforma.'
            ],
            [
                'codigo_rol' => 'ADM',
                'nombre'     => 'Administrador General ITNN',
                'descripcion'=> 'Administración operativa global del concurso, convocatorias, bancos y emisión de reconocimientos.'
            ],
            [
                'codigo_rol' => 'DIR_ITNN',
                'nombre'     => 'Director(a) Plantel ITNN',
                'descripcion'=> 'Dirección del Instituto Tecnológico del Norte de Nayarit (Sede Anfitriona). Consulta institucional, comités y rankings.'
            ],
            [
                'codigo_rol' => 'DIR_EMS',
                'nombre'     => 'Director(a) Plantel EMS',
                'descripcion'=> 'Director(a) de escuela preparatoria / bachillerato. Acceso estrictamente delimitado a los datos de su institución.'
            ],
            [
                'codigo_rol' => 'DIR_PLANT',
                'nombre'     => 'Director(a) de Plantel (Compatibilidad)',
                'descripcion'=> 'Identificador histórico de director de plantel EMS, vinculado automáticamente a DIR_EMS.'
            ],
            [
                'codigo_rol' => 'DOC_EVAL',
                'nombre'     => 'Docente Evaluador / Jurado',
                'descripcion'=> 'Revisión y calificación de reactivos y justificaciones en su eje temático, con regla de exclusión de su propio plantel.'
            ],
            [
                'codigo_rol' => 'ALUM',
                'nombre'     => 'Alumno Participante / Sustentante',
                'descripcion'=> 'Inscripción, acceso a sala virtual de examen, simulacros, evaluación psicométrica de IQ y consulta de resultados personales.'
            ],
            [
                'codigo_rol' => 'DPTO_VINC',
                'nombre'     => 'Personal ITNN - Depto. de Vinculación',
                'descripcion'=> 'Gestión y vinculación con los planteles de Educación Media Superior, enlace con directores y convenios.'
            ],
            [
                'codigo_rol' => 'DPTO_PLAN',
                'nombre'     => 'Personal ITNN - Depto. de Planeación',
                'descripcion'=> 'Estadísticas de participación, conversión de aspirantes, indicadores demográficos y métricas por subsistema.'
            ],
            [
                'codigo_rol' => 'DPTO_ACAD',
                'nombre'     => 'Personal ITNN - Depto. de Desarrollo Académico',
                'descripcion'=> 'Análisis pedagógico, detección de reactivos críticos (error >= 75%) y diagnósticos psicométricos.'
            ],
            [
                'codigo_rol' => 'SUB_ACAD',
                'nombre'     => 'Personal ITNN - Subdirección Académica',
                'descripcion'=> 'Supervisión académica general, validación de comités de evaluación y dictamen oficial de ganadores.'
            ],
        ];

        foreach ($rolesOficiales as $r) {
            DB::table('roles')->updateOrInsert(
                ['codigo_rol' => $r['codigo_rol']],
                ['nombre' => $r['nombre'], 'descripcion' => $r['descripcion']]
            );
        }

        // =========================================================================
        // 2. PROCEDIMIENTOS ALMACENADOS PARA ACCESO SCOPED A RESULTADOS Y EVALUACIONES
        // =========================================================================

        // A. sp_obtener_resultados_institucionales
        DB::unprepared("
            DROP PROCEDURE IF EXISTS sp_obtener_resultados_institucionales;
            CREATE PROCEDURE sp_obtener_resultados_institucionales(
                IN p_curp_usuario VARCHAR(18),
                IN p_codigo_rol VARCHAR(20),
                IN p_clave_plantel VARCHAR(10),
                IN p_codigo_eje VARCHAR(50)
            )
            BEGIN
                -- 1. Si es Director EMS, forzar estricto scoping a su plantel asignado
                IF p_codigo_rol IN ('DIR_EMS', 'DIR_PLANT') THEN
                    SELECT * 
                    FROM vw_resultados_oficiales_evento
                    WHERE clave_plantel = p_clave_plantel
                      AND (p_codigo_eje IS NULL OR p_codigo_eje = '' OR codigo_eje = p_codigo_eje)
                    ORDER BY posicion_ranking ASC, calificacion_obtenida DESC;

                -- 2. Si es Alumno, solo puede ver sus propios resultados
                ELSEIF p_codigo_rol = 'ALUM' THEN
                    SELECT * 
                    FROM vw_resultados_oficiales_evento
                    WHERE curp_alumno = p_curp_usuario
                    ORDER BY posicion_ranking ASC;

                -- 3. Super Admin, Director ITNN, Evaluador o Personal ITNN (Acceso global con filtros opcionales)
                ELSE
                    SELECT * 
                    FROM vw_resultados_oficiales_evento
                    WHERE (p_clave_plantel IS NULL OR p_clave_plantel = '' OR clave_plantel = p_clave_plantel)
                      AND (p_codigo_eje IS NULL OR p_codigo_eje = '' OR codigo_eje = p_codigo_eje)
                    ORDER BY posicion_ranking ASC, calificacion_obtenida DESC;
                END IF;
            END;
        ");

        // B. sp_obtener_evaluaciones_iq_vocacional
        DB::unprepared("
            DROP PROCEDURE IF EXISTS sp_obtener_evaluaciones_iq_vocacional;
            CREATE PROCEDURE sp_obtener_evaluaciones_iq_vocacional(
                IN p_curp_usuario VARCHAR(18),
                IN p_codigo_rol VARCHAR(20),
                IN p_clave_plantel VARCHAR(10),
                IN p_tipo_test VARCHAR(20)
            )
            BEGIN
                IF p_codigo_rol IN ('DIR_EMS', 'DIR_PLANT') THEN
                    SELECT 
                        ea.folio_evaluacion_psi,
                        ea.curp_alumno,
                        p.nombre,
                        p.primer_apellido,
                        p.segundo_apellido,
                        CONCAT_WS(' ', p.nombre, p.primer_apellido, p.segundo_apellido) AS nombre_completo,
                        p.correo_electronico,
                        ea.codigo_tipo,
                        ea.puntaje_obtenido,
                        ea.percentil_estimado,
                        ea.perfil_resultante,
                        ea.codigo_area_primaria,
                        ea.codigo_area_secundaria,
                        ea.fecha_inicio,
                        ea.fecha_finalizacion,
                        ea.codigo_estado,
                        i.clave_plantel,
                        COALESCE(pl.nombre, 'Plantel Asignado') AS nombre_plantel
                    FROM evaluaciones_aspirantes ea
                    INNER JOIN personas p ON ea.curp_alumno = p.curp
                    LEFT JOIN inscripciones i ON (ea.folio_inscripcion = i.folio_inscripcion OR ea.curp_alumno = i.curp_alumno)
                    LEFT JOIN planteles_medio_superior pl ON i.clave_plantel = pl.clave_plantel
                    WHERE i.clave_plantel = p_clave_plantel
                      AND (p_tipo_test IS NULL OR p_tipo_test = '' OR ea.codigo_tipo LIKE CONCAT('%', p_tipo_test, '%'))
                    ORDER BY ea.fecha_finalizacion DESC;

                ELSEIF p_codigo_rol = 'ALUM' THEN
                    SELECT 
                        ea.folio_evaluacion_psi,
                        ea.curp_alumno,
                        p.nombre,
                        p.primer_apellido,
                        p.segundo_apellido,
                        CONCAT_WS(' ', p.nombre, p.primer_apellido, p.segundo_apellido) AS nombre_completo,
                        p.correo_electronico,
                        ea.codigo_tipo,
                        ea.puntaje_obtenido,
                        ea.percentil_estimado,
                        ea.perfil_resultante,
                        ea.codigo_area_primaria,
                        ea.codigo_area_secundaria,
                        ea.fecha_inicio,
                        ea.fecha_finalizacion,
                        ea.codigo_estado,
                        i.clave_plantel,
                        COALESCE(pl.nombre, 'Mi Plantel') AS nombre_plantel
                    FROM evaluaciones_aspirantes ea
                    INNER JOIN personas p ON ea.curp_alumno = p.curp
                    LEFT JOIN inscripciones i ON (ea.folio_inscripcion = i.folio_inscripcion OR ea.curp_alumno = i.curp_alumno)
                    LEFT JOIN planteles_medio_superior pl ON i.clave_plantel = pl.clave_plantel
                    WHERE ea.curp_alumno = p_curp_usuario
                      AND (p_tipo_test IS NULL OR p_tipo_test = '' OR ea.codigo_tipo LIKE CONCAT('%', p_tipo_test, '%'))
                    ORDER BY ea.fecha_finalizacion DESC;

                ELSE
                    SELECT 
                        ea.folio_evaluacion_psi,
                        ea.curp_alumno,
                        p.nombre,
                        p.primer_apellido,
                        p.segundo_apellido,
                        CONCAT_WS(' ', p.nombre, p.primer_apellido, p.segundo_apellido) AS nombre_completo,
                        p.correo_electronico,
                        ea.codigo_tipo,
                        ea.puntaje_obtenido,
                        ea.percentil_estimado,
                        ea.perfil_resultante,
                        ea.codigo_area_primaria,
                        ea.codigo_area_secundaria,
                        ea.fecha_inicio,
                        ea.fecha_finalizacion,
                        ea.codigo_estado,
                        i.clave_plantel,
                        COALESCE(pl.nombre, 'Plantel EMS') AS nombre_plantel
                    FROM evaluaciones_aspirantes ea
                    INNER JOIN personas p ON ea.curp_alumno = p.curp
                    LEFT JOIN inscripciones i ON (ea.folio_inscripcion = i.folio_inscripcion OR ea.curp_alumno = i.curp_alumno)
                    LEFT JOIN planteles_medio_superior pl ON i.clave_plantel = pl.clave_plantel
                    WHERE (p_clave_plantel IS NULL OR p_clave_plantel = '' OR i.clave_plantel = p_clave_plantel)
                      AND (p_tipo_test IS NULL OR p_tipo_test = '' OR ea.codigo_tipo LIKE CONCAT('%', p_tipo_test, '%'))
                    ORDER BY ea.fecha_finalizacion DESC;
                END IF;
            END;
        ");

        // C. sp_obtener_docentes_evaluadores_plantel
        DB::unprepared("
            DROP PROCEDURE IF EXISTS sp_obtener_docentes_evaluadores_plantel;
            CREATE PROCEDURE sp_obtener_docentes_evaluadores_plantel(
                IN p_clave_plantel VARCHAR(10)
            )
            BEGIN
                SELECT 
                    d.curp,
                    CONCAT_WS(' ', p.nombre, p.primer_apellido, p.segundo_apellido) AS nombre_completo,
                    p.correo_electronico,
                    p.telefono AS telefono_contacto,
                    COALESCE(d.clave_plantel_adscripcion, hd.clave_plantel) AS clave_plantel,
                    COALESCE(pl.nombre, 'Plantel EMS') AS nombre_plantel,
                    d.cedula_profesional,
                    d.especialidad,
                    CASE 
                        WHEN ca.codigo_rol = 'DOC_EVAL' OR dcc.curp IS NOT NULL THEN 1 
                        ELSE 0 
                    END AS es_evaluador_acreditado,
                    COALESCE(cc.nombre_cargo, 'Docente de Plantel') AS cargo_evento,
                    hd.codigo_estado AS estado_historial
                FROM docentes d
                INNER JOIN personas p ON d.curp = p.curp
                LEFT JOIN historial_docentes_plantel hd ON d.curp = hd.curp AND (hd.fecha_fin IS NULL OR hd.codigo_estado = 'ACT')
                LEFT JOIN planteles_medio_superior pl ON COALESCE(d.clave_plantel_adscripcion, hd.clave_plantel) = pl.clave_plantel
                LEFT JOIN cuentas_acceso ca ON d.curp = ca.curp
                LEFT JOIN det_convocatoria_comite dcc ON d.curp = dcc.curp AND dcc.es_activo = 1
                LEFT JOIN cat_cargos_comite cc ON dcc.cve_cargo_comite = cc.cve_cargo_comite
                WHERE (p_clave_plantel IS NULL OR p_clave_plantel = '' OR COALESCE(d.clave_plantel_adscripcion, hd.clave_plantel) = p_clave_plantel)
                ORDER BY es_evaluador_acreditado DESC, nombre_completo ASC;
            END;
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_obtener_docentes_evaluadores_plantel;");
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_obtener_evaluaciones_iq_vocacional;");
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_obtener_resultados_institucionales;");
    }
};
