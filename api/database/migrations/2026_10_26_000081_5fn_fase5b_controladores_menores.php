<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * PLA-059 · Fase 5b.10: Controladores y Servicios Menores por Vistas y Stored Procedures.
 *
 * Desacopla las operaciones de AdminController, ExamController, AuthController,
 * PreferenciaUsuarioController, Livewire/Resultados, User, AsignadorExamenService,
 * AuditoriaAtomicaService, EvaluacionPsicometricaService y ExamenCronometradoService.
 */
return new class extends Migration
{
    private const VERSION = '5FN-5.9';

    public function up(): void
    {
        $this->crearVistas();
        $this->crearProcedimientos();
        $this->registrarVersion();
    }

    public function down(): void
    {
        foreach ([
            'sp_eliminar_evento_concurso',
            'sp_actualizar_evento_concurso',
            'sp_crear_evento_concurso',
            'sp_finalizar_evaluacion_iq',
            'sp_finalizar_evaluacion_vocacional',
            'sp_guardar_respuesta_psicometrica',
            'sp_iniciar_evaluacion_aspirante',
            'sp_bloquear_hecho_examen',
            'sp_guardar_respuesta_examen',
            'sp_liberar_lock_auditoria',
            'sp_obtener_lock_auditoria',
        ] as $sp) {
            DB::unprepared("DROP PROCEDURE IF EXISTS {$sp}");
        }

        foreach ([
            'vw_examenes_hechos_bloqueo',
            'vw_dashboard_admin_stats',
            'vw_cat_tipos_operacion_auditoria',
            'vw_cat_asignaturas',
            'vw_cat_modulos_activos',
        ] as $vista) {
            DB::statement("DROP VIEW IF EXISTS {$vista}");
        }

        if (Schema::hasTable('esquema_versiones')) {
            DB::table('esquema_versiones')->where('codigo_version', self::VERSION)->delete();
            DB::table('esquema_versiones')->update(['es_actual' => 0]);
            DB::table('esquema_versiones')->where('codigo_version', '5FN-5.8')->update(['es_actual' => 1]);
        }
    }

    private function crearVistas(): void
    {
        // 1. Módulos del sistema activos
        DB::statement("CREATE OR REPLACE VIEW vw_cat_modulos_activos AS
            SELECT codigo_modulo, nombre, activo
            FROM cat_modulos
            WHERE activo = 1
        ");

        // 2. Asignaturas por eje
        DB::statement("CREATE OR REPLACE VIEW vw_cat_asignaturas AS
            SELECT codigo_asignatura, nombre, codigo_eje, ponderacion_defecto
            FROM asignaturas
        ");

        // 3. Tipos de operación de auditoría
        DB::statement("CREATE OR REPLACE VIEW vw_cat_tipos_operacion_auditoria AS
            SELECT codigo_tipo_operacion, nombre, activo
            FROM cat_tipos_operacion_auditoria
        ");

        // 4. Métricas rápidas de Dashboard Administrativo
        DB::statement("CREATE OR REPLACE VIEW vw_dashboard_admin_stats AS
            SELECT
                (SELECT COUNT(*) FROM cuentas_acceso WHERE codigo_rol = 'ALUM' AND activo = 1) AS total_alumnos,
                (SELECT COUNT(*) FROM cuentas_acceso WHERE codigo_rol = 'DOC_EVAL' AND activo = 1) AS total_evaluadores,
                (SELECT COUNT(*) FROM cuentas_acceso WHERE codigo_rol = 'COORD' AND activo = 1) AS total_coordinadores,
                (SELECT COUNT(*) FROM reactivos WHERE codigo_estado = 'APRO') AS total_reactivos_aprobados,
                (SELECT COUNT(*) FROM examenes_hechos WHERE codigo_estado = 'INIC') AS examenes_en_curso,
                (SELECT COUNT(*) FROM examenes_hechos WHERE codigo_estado IN ('ENTR', 'EXPI', 'EVAL')) AS examenes_finalizados
        ");

        // 5. Vista de hechos de examen
        DB::statement("CREATE OR REPLACE VIEW vw_examenes_hechos_bloqueo AS
            SELECT folio_examen, folio_inscripcion, curp, clave_plantel,
                   codigo_eje, codigo_convocatoria, fecha_programada, fecha_inicio,
                   fecha_finalizacion, calificacion_obtenida, codigo_estado
            FROM examenes_hechos
        ");
    }

    private function crearProcedimientos(): void
    {
        // 1. Locks de serialización para auditoría
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_obtener_lock_auditoria");
        DB::unprepared("
            CREATE PROCEDURE sp_obtener_lock_auditoria(
                IN p_nombre_lock VARCHAR(64),
                IN p_timeout INT
            )
            BEGIN
                SELECT GET_LOCK(p_nombre_lock, p_timeout) AS bloqueo;
            END
        ");

        DB::unprepared("DROP PROCEDURE IF EXISTS sp_liberar_lock_auditoria");
        DB::unprepared("
            CREATE PROCEDURE sp_liberar_lock_auditoria(
                IN p_nombre_lock VARCHAR(64)
            )
            BEGIN
                SELECT RELEASE_LOCK(p_nombre_lock) AS liberado;
            END
        ");

        // 2. Guardar respuesta de examen del alumno
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_guardar_respuesta_examen");
        DB::unprepared("
            CREATE PROCEDURE sp_guardar_respuesta_examen(
                IN p_folio_examen VARCHAR(30),
                IN p_clave_reactivo VARCHAR(25),
                IN p_letra_opcion CHAR(1),
                IN p_es_correcta TINYINT(1),
                IN p_tiempo_segundos SMALLINT
            )
            BEGIN
                INSERT INTO respuestas_alumnos (
                    folio_examen, clave_reactivo, letra_opcion_seleccionada, es_correcta, tiempo_respuesta_segundos, fecha_registro
                ) VALUES (
                    p_folio_examen, p_clave_reactivo, p_letra_opcion, p_es_correcta, p_tiempo_segundos, NOW()
                )
                ON DUPLICATE KEY UPDATE
                    letra_opcion_seleccionada = p_letra_opcion,
                    es_correcta = p_es_correcta,
                    tiempo_respuesta_segundos = p_tiempo_segundos,
                    fecha_registro = NOW();
            END
        ");

        // 3. Bloqueo transaccional de hecho de examen
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_bloquear_hecho_examen");
        DB::unprepared("
            CREATE PROCEDURE sp_bloquear_hecho_examen(
                IN p_folio_examen VARCHAR(30)
            )
            BEGIN
                SELECT folio_examen, folio_inscripcion, curp, clave_plantel,
                       codigo_eje, codigo_convocatoria, fecha_programada, fecha_inicio,
                       fecha_finalizacion, calificacion_obtenida, codigo_estado
                FROM examenes_hechos
                WHERE folio_examen = p_folio_examen
                FOR UPDATE;
            END
        ");

        // 4. Iniciar evaluación psicométrica
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_iniciar_evaluacion_aspirante");
        DB::unprepared("
            CREATE PROCEDURE sp_iniciar_evaluacion_aspirante(
                IN p_folio VARCHAR(35),
                IN p_curp CHAR(18),
                IN p_codigo_tipo VARCHAR(20),
                IN p_folio_inscripcion VARCHAR(25)
            )
            BEGIN
                INSERT INTO evaluaciones_aspirantes (
                    folio_evaluacion_psi, curp_alumno, codigo_tipo, folio_inscripcion,
                    fecha_inicio, codigo_estado
                ) VALUES (
                    p_folio, p_curp, p_codigo_tipo, p_folio_inscripcion,
                    NOW(), 'EN_PROCESO'
                );
            END
        ");

        // 5. Guardar respuesta psicométrica
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_guardar_respuesta_psicometrica");
        DB::unprepared("
            CREATE PROCEDURE sp_guardar_respuesta_psicometrica(
                IN p_folio_evaluacion VARCHAR(35),
                IN p_clave_reactivo VARCHAR(25),
                IN p_letra_opcion CHAR(1),
                IN p_puntaje DECIMAL(5,2)
            )
            BEGIN
                INSERT INTO respuestas_aspirantes_psi (
                    folio_evaluacion_psi, clave_reactivo_psi, letra_opcion_seleccionada,
                    puntaje_asignado, fecha_registro
                ) VALUES (
                    p_folio_evaluacion, p_clave_reactivo, p_letra_opcion,
                    p_puntaje, NOW()
                )
                ON DUPLICATE KEY UPDATE
                    letra_opcion_seleccionada = p_letra_opcion,
                    puntaje_asignado = p_puntaje,
                    fecha_registro = NOW();
            END
        ");

        // 6. Finalizar evaluación vocacional RIASEC
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_finalizar_evaluacion_vocacional");
        DB::unprepared("
            CREATE PROCEDURE sp_finalizar_evaluacion_vocacional(
                IN p_folio VARCHAR(35),
                IN p_puntaje DECIMAL(5,2),
                IN p_area_primaria VARCHAR(20),
                IN p_area_secundaria VARCHAR(20),
                IN p_perfil VARCHAR(150)
            )
            BEGIN
                UPDATE evaluaciones_aspirantes
                SET
                    puntaje_obtenido = p_puntaje,
                    codigo_area_primaria = p_area_primaria,
                    codigo_area_secundaria = p_area_secundaria,
                    perfil_resultante = p_perfil,
                    fecha_finalizacion = NOW(),
                    codigo_estado = 'COMPLETADA'
                WHERE folio_evaluacion_psi = p_folio;
            END
        ");

        // 7. Finalizar evaluación IQ
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_finalizar_evaluacion_iq");
        DB::unprepared("
            CREATE PROCEDURE sp_finalizar_evaluacion_iq(
                IN p_folio VARCHAR(35),
                IN p_puntaje DECIMAL(5,2),
                IN p_clasificacion VARCHAR(150),
                IN p_percentil DECIMAL(5,2)
            )
            BEGIN
                UPDATE evaluaciones_aspirantes
                SET
                    puntaje_obtenido = p_puntaje,
                    perfil_resultante = p_clasificacion,
                    percentil_estimado = p_percentil,
                    fecha_finalizacion = NOW(),
                    codigo_estado = 'COMPLETADA'
                WHERE folio_evaluacion_psi = p_folio;
            END
        ");

        // 8. Crear evento de concurso
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_crear_evento_concurso");
        DB::unprepared("
            CREATE PROCEDURE sp_crear_evento_concurso(
                IN p_titulo VARCHAR(255),
                IN p_inicio DATETIME,
                IN p_fin DATETIME,
                IN p_activo TINYINT(1)
            )
            BEGIN
                IF p_activo = 1 THEN
                    UPDATE exam_schedules SET is_active = 0;
                END IF;

                INSERT INTO exam_schedules (title, start_at, end_at, is_active, created_at, updated_at)
                VALUES (p_titulo, p_inicio, p_fin, p_activo, NOW(), NOW());

                SELECT LAST_INSERT_ID() AS id;
            END
        ");

        // 9. Actualizar evento de concurso
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_actualizar_evento_concurso");
        DB::unprepared("
            CREATE PROCEDURE sp_actualizar_evento_concurso(
                IN p_id INT,
                IN p_titulo VARCHAR(255),
                IN p_inicio DATETIME,
                IN p_fin DATETIME,
                IN p_activo TINYINT(1)
            )
            BEGIN
                IF p_activo = 1 THEN
                    UPDATE exam_schedules SET is_active = 0 WHERE id != p_id;
                END IF;

                UPDATE exam_schedules
                SET
                    title = p_titulo,
                    start_at = p_inicio,
                    end_at = p_fin,
                    is_active = p_activo,
                    updated_at = NOW()
                WHERE id = p_id;
            END
        ");

        // 10. Eliminar evento de concurso
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_eliminar_evento_concurso");
        DB::unprepared("
            CREATE PROCEDURE sp_eliminar_evento_concurso(
                IN p_id INT
            )
            BEGIN
                DELETE FROM exam_schedules WHERE id = p_id;
            END
        ");
    }

    private function registrarVersion(): void
    {
        if (Schema::hasTable('esquema_versiones')) {
            DB::table('esquema_versiones')->update(['es_actual' => 0]);
            DB::table('esquema_versiones')->updateOrInsert(
                ['codigo_version' => self::VERSION],
                [
                    'descripcion' => 'PLA-059 Fase 5b.10: Vistas y Stored Procedures para controladores y servicios menores',
                    'fecha_aplicacion' => now(),
                    'es_actual' => 1,
                ]
            );
        }
    }
};
