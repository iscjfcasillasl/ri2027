<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Agregar soporte multimedia a reactivos_psicometricos (Test de IQ, matrices progresivas, secuencias)
        if (Schema::hasTable('reactivos_psicometricos') && !Schema::hasColumn('reactivos_psicometricos', 'ruta_imagen')) {
            Schema::table('reactivos_psicometricos', function (Blueprint $table) {
                $table->string('ruta_imagen', 255)->nullable()->after('instrucciones');
            });
        }

        // 2. Agregar soporte multimedia a opciones_psicometricas
        if (Schema::hasTable('opciones_psicometricas') && !Schema::hasColumn('opciones_psicometricas', 'ruta_imagen')) {
            Schema::table('opciones_psicometricas', function (Blueprint $table) {
                $table->string('ruta_imagen', 255)->nullable()->after('texto_opcion');
            });
        }

        // 3. Agregar soporte multimedia a reactivos STEM
        if (Schema::hasTable('reactivos') && !Schema::hasColumn('reactivos', 'ruta_imagen')) {
            Schema::table('reactivos', function (Blueprint $table) {
                $table->string('ruta_imagen', 255)->nullable()->after('planteamiento');
            });
        }

        // 4. Agregar soporte multimedia a opciones_respuesta STEM
        if (Schema::hasTable('opciones_respuesta') && !Schema::hasColumn('opciones_respuesta', 'ruta_imagen')) {
            Schema::table('opciones_respuesta', function (Blueprint $table) {
                $table->string('ruta_imagen', 255)->nullable()->after('texto_opcion');
            });
        }

        // 5. Crear Vista SQL vw_alumnos_coordinador_plantel (Jerarquía de Validación 5NF y Scoping RBAC/ABAC)
        DB::statement("DROP VIEW IF EXISTS vw_alumnos_coordinador_plantel");
        DB::statement("
            CREATE VIEW vw_alumnos_coordinador_plantel AS
            SELECT 
                i.folio_inscripcion,
                i.folio_participante_evento,
                i.curp_alumno,
                TRIM(CONCAT(p.nombre, ' ', p.primer_apellido, ' ', COALESCE(p.segundo_apellido, ''))) AS nombre_completo,
                p.nombre,
                p.primer_apellido,
                p.segundo_apellido,
                p.correo_electronico,
                p.telefono,
                p.codigo_genero,
                p.fecha_nacimiento,
                pl.clave_plantel,
                pl.nombre AS nombre_plantel,
                pl.municipio AS municipio_plantel,
                pl.entidad AS estado_plantel,
                pl.codigo_subsistema,
                i.codigo_convocatoria,
                c.nombre AS nombre_convocatoria,
                i.fecha_inscripcion,
                i.codigo_estado AS estado_inscripcion,
                a.semestre,
                a.promedio_general,
                (
                    SELECT GROUP_CONCAT(ie.codigo_eje SEPARATOR ', ')
                    FROM inscripciones_ejes ie
                    WHERE ie.folio_inscripcion = i.folio_inscripcion
                ) AS ejes_inscritos
            FROM inscripciones i
            INNER JOIN alumnos a ON i.curp_alumno = a.curp
            INNER JOIN personas p ON a.curp = p.curp
            INNER JOIN planteles_medio_superior pl ON i.clave_plantel = pl.clave_plantel
            INNER JOIN convocatorias c ON i.codigo_convocatoria = c.codigo_convocatoria
        ");

        // 6. Stored Procedure para Validación RBAC/ABAC de Inscripciones por el Coordinador del Plantel
        DB::statement("DROP PROCEDURE IF EXISTS sp_validar_inscripcion_alumno");
        DB::statement("
            CREATE PROCEDURE sp_validar_inscripcion_alumno(
                IN p_folio_inscripcion VARCHAR(25),
                IN p_curp_coordinador CHAR(18),
                IN p_nuevo_estado VARCHAR(15),
                IN p_observaciones TEXT
            )
            BEGIN
                DECLARE v_clave_plantel_alumno VARCHAR(30);
                DECLARE v_clave_plantel_coord VARCHAR(30);
                DECLARE v_rol_coord VARCHAR(20);
                DECLARE v_existe INT DEFAULT 0;

                -- Obtener plantel de la inscripción del alumno
                SELECT COUNT(*), clave_plantel INTO v_existe, v_clave_plantel_alumno
                FROM inscripciones
                WHERE folio_inscripcion = p_folio_inscripcion
                GROUP BY clave_plantel;

                IF v_existe = 0 THEN
                    SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'Inscripción no encontrada.';
                END IF;

                -- Verificar rol del coordinador/usuario
                SELECT codigo_rol INTO v_rol_coord
                FROM cuentas_acceso
                WHERE curp = p_curp_coordinador
                LIMIT 1;

                -- SuperAdmin tiene bypass global
                IF v_rol_coord != 'ADM' THEN
                    -- Verificar plantel asignado al docente/director en historial vigente
                    SELECT clave_plantel INTO v_clave_plantel_coord
                    FROM historial_docentes_plantel
                    WHERE curp_docente = p_curp_coordinador
                      AND fecha_fin IS NULL
                    LIMIT 1;

                    IF v_clave_plantel_coord IS NULL THEN
                        SELECT clave_plantel INTO v_clave_plantel_coord
                        FROM planteles_configuracion
                        WHERE curp_director = p_curp_coordinador
                        LIMIT 1;
                    END IF;

                    -- Regla ABAC estricta: Solo puede validar alumnos de su propio plantel
                    IF v_clave_plantel_coord IS NULL OR v_clave_plantel_coord != v_clave_plantel_alumno THEN
                        SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'ABAC Denegado: No cuenta con permisos para validar aspirantes de una institución distinta a la suya.';
                    END IF;
                END IF;

                -- Actualizar estado de la inscripción
                UPDATE inscripciones
                SET codigo_estado = p_nuevo_estado
                WHERE folio_inscripcion = p_folio_inscripcion;

                -- Registrar auditoría inmutable
                INSERT INTO bitacora_auditoria_sistema (
                    curp_usuario,
                    accion,
                    tabla_afectada,
                    registro_id,
                    detalles,
                    fecha_evento
                ) VALUES (
                    p_curp_coordinador,
                    CONCAT('VALIDACION_INSCRIPCION_', p_nuevo_estado),
                    'inscripciones',
                    p_folio_inscripcion,
                    JSON_OBJECT(
                        'nuevo_estado', p_nuevo_estado,
                        'observaciones', p_observaciones,
                        'plantel', v_clave_plantel_alumno
                    ),
                    NOW()
                );
            END
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("DROP PROCEDURE IF EXISTS sp_validar_inscripcion_alumno");
        DB::statement("DROP VIEW IF EXISTS vw_alumnos_coordinador_plantel");

        if (Schema::hasTable('opciones_respuesta') && Schema::hasColumn('opciones_respuesta', 'ruta_imagen')) {
            Schema::table('opciones_respuesta', function (Blueprint $table) {
                $table->dropColumn('ruta_imagen');
            });
        }

        if (Schema::hasTable('reactivos') && Schema::hasColumn('reactivos', 'ruta_imagen')) {
            Schema::table('reactivos', function (Blueprint $table) {
                $table->dropColumn('ruta_imagen');
            });
        }

        if (Schema::hasTable('opciones_psicometricas') && Schema::hasColumn('opciones_psicometricas', 'ruta_imagen')) {
            Schema::table('opciones_psicometricas', function (Blueprint $table) {
                $table->dropColumn('ruta_imagen');
            });
        }

        if (Schema::hasTable('reactivos_psicometricos') && Schema::hasColumn('reactivos_psicometricos', 'ruta_imagen')) {
            Schema::table('reactivos_psicometricos', function (Blueprint $table) {
                $table->dropColumn('ruta_imagen');
            });
        }
    }
};
