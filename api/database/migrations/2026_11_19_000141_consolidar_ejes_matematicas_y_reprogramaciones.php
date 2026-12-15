<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Consolidación de duplicidad de eje MATEMATICAS -> MAT (PLA-143)
     * Soporte institucional de contingencias por plantel y eje temático (PLA-143)
     */
    public function up(): void
    {
        // 1. CONSOLIDAR EJE TEMÁTICO DE MATEMÁTICAS DUPLICADO (MAT vs MATEMATICAS)
        $existeMat = DB::table('cat_ejes_conocimiento')->where('codigo_eje', 'MAT')->exists();
        $existeMatematicas = DB::table('cat_ejes_conocimiento')->where('codigo_eje', 'MATEMATICAS')->exists();

        if ($existeMat && $existeMatematicas) {
            DB::statement('SET FOREIGN_KEY_CHECKS=0');

            // F) examenes_hechos primero
            if (Schema::hasTable('examenes_hechos')) {
                DB::statement("
                    UPDATE examenes_hechos
                    SET codigo_eje = 'MAT'
                    WHERE codigo_eje = 'MATEMATICAS'
                ");
            }
            // A) inscripciones_ejes: eliminar duplicados de MATEMATICAS donde ya exista MAT para el mismo folio
            DB::statement("
                DELETE ie_dup FROM inscripciones_ejes ie_dup
                INNER JOIN inscripciones_ejes ie_orig
                    ON ie_dup.folio_inscripcion = ie_orig.folio_inscripcion
                    AND ie_orig.codigo_eje = 'MAT'
                WHERE ie_dup.codigo_eje = 'MATEMATICAS'
            ");
            // Para los que no tengan MAT, actualizar MATEMATICAS a MAT
            DB::statement("
                UPDATE inscripciones_ejes
                SET codigo_eje = 'MAT'
                WHERE codigo_eje = 'MATEMATICAS'
            ");

            // B) alumno_elegibilidad_eje
            if (Schema::hasTable('alumno_elegibilidad_eje')) {
                DB::statement("
                    DELETE aee_dup FROM alumno_elegibilidad_eje aee_dup
                    INNER JOIN alumno_elegibilidad_eje aee_orig
                        ON aee_dup.curp = aee_orig.curp
                        AND aee_dup.codigo_convocatoria = aee_orig.codigo_convocatoria
                        AND aee_orig.codigo_eje = 'MAT'
                    WHERE aee_dup.codigo_eje = 'MATEMATICAS'
                ");
                DB::statement("
                    UPDATE alumno_elegibilidad_eje
                    SET codigo_eje = 'MAT'
                    WHERE codigo_eje = 'MATEMATICAS'
                ");
            }

            // C) plantel_oferta_ejes
            if (Schema::hasTable('plantel_oferta_ejes')) {
                DB::statement("
                    DELETE poe_dup FROM plantel_oferta_ejes poe_dup
                    INNER JOIN plantel_oferta_ejes poe_orig
                        ON poe_dup.clave_plantel = poe_orig.clave_plantel
                        AND poe_orig.codigo_eje = 'MAT'
                    WHERE poe_dup.codigo_eje = 'MATEMATICAS'
                ");
                DB::statement("
                    UPDATE plantel_oferta_ejes
                    SET codigo_eje = 'MAT'
                    WHERE codigo_eje = 'MATEMATICAS'
                ");
            }

            // D) convocatoria_ejes
            if (Schema::hasTable('convocatoria_ejes')) {
                DB::statement("
                    DELETE ce_dup FROM convocatoria_ejes ce_dup
                    INNER JOIN convocatoria_ejes ce_orig
                        ON ce_dup.codigo_convocatoria = ce_orig.codigo_convocatoria
                        AND ce_orig.codigo_eje = 'MAT'
                    WHERE ce_dup.codigo_eje = 'MATEMATICAS'
                ");
                DB::statement("
                    UPDATE convocatoria_ejes
                    SET codigo_eje = 'MAT'
                    WHERE codigo_eje = 'MATEMATICAS'
                ");
            }

            // E) asignaturas
            if (Schema::hasTable('asignaturas')) {
                DB::statement("
                    UPDATE asignaturas
                    SET codigo_eje = 'MAT'
                    WHERE codigo_eje = 'MATEMATICAS'
                ");
            }

            // F) examenes_hechos
            if (Schema::hasTable('examenes_hechos')) {
                DB::statement("
                    UPDATE examenes_hechos
                    SET codigo_eje = 'MAT'
                    WHERE codigo_eje = 'MATEMATICAS'
                ");
            }

            // G) ventanas_aplicacion
            if (Schema::hasTable('ventanas_aplicacion') && Schema::hasColumn('ventanas_aplicacion', 'codigo_eje')) {
                DB::statement("
                    UPDATE ventanas_aplicacion
                    SET codigo_eje = 'MAT'
                    WHERE codigo_eje = 'MATEMATICAS'
                ");
            }

            // H) usuario_ejes / docentes
            if (Schema::hasTable('usuario_ejes')) {
                DB::statement("
                    DELETE ue_dup FROM usuario_ejes ue_dup
                    INNER JOIN usuario_ejes ue_orig
                        ON ue_dup.curp = ue_orig.curp
                        AND ue_orig.codigo_eje = 'MAT'
                    WHERE ue_dup.codigo_eje = 'MATEMATICAS'
                ");
                DB::statement("
                    UPDATE usuario_ejes
                    SET codigo_eje = 'MAT'
                    WHERE codigo_eje = 'MATEMATICAS'
                ");
            }

            // I) Eliminar MATEMATICAS de cat_ejes_conocimiento
            DB::statement("DELETE FROM cat_ejes_conocimiento WHERE codigo_eje = 'MATEMATICAS'");

            // J) Asegurar nombre canónico para MAT
            DB::statement("
                UPDATE cat_ejes_conocimiento
                SET nombre = 'Matemáticas y Razonamiento Lógico'
                WHERE codigo_eje = 'MAT'
            ");

            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }

        // 2. SOPORTE DE CONTINGENCIAS POR PLANTEL Y EJE TEMÁTICO
        if (Schema::hasTable('reprogramacion_ventana')) {
            // Modificar curp_alumno para permitir NULL (en caso de contingencia colectiva por plantel)
            DB::statement("ALTER TABLE reprogramacion_ventana MODIFY COLUMN curp_alumno CHAR(18) NULL");

            if (!Schema::hasColumn('reprogramacion_ventana', 'clave_plantel')) {
                DB::statement("ALTER TABLE reprogramacion_ventana ADD COLUMN clave_plantel VARCHAR(20) NULL AFTER curp_alumno");
            }
            if (!Schema::hasColumn('reprogramacion_ventana', 'codigo_eje')) {
                DB::statement("ALTER TABLE reprogramacion_ventana ADD COLUMN codigo_eje VARCHAR(20) NULL AFTER clave_plantel");
            }
        }

        // Actualizar vista vw_reprogramaciones_ventana
        DB::statement("DROP VIEW IF EXISTS vw_reprogramaciones_ventana");
        DB::statement("
            CREATE VIEW vw_reprogramaciones_ventana AS
            SELECT 
                rv.codigo_reprogramacion,
                rv.curp_alumno,
                CASE 
                    WHEN rv.curp_alumno IS NOT NULL THEN CONCAT_WS(' ', p.nombre, p.primer_apellido, p.segundo_apellido)
                    ELSE CONCAT('Contingencia Institucional · Plantel ', COALESCE(pm.nombre, rv.clave_plantel, 'EMS'))
                END AS nombre_alumno,
                COALESCE(rv.clave_plantel, ap.clave_plantel_actual) AS clave_plantel,
                COALESCE(pm.nombre, rv.clave_plantel) AS nombre_plantel,
                rv.codigo_eje,
                COALESCE(ej.nombre, rv.codigo_eje, 'TODOS LOS EJES') AS nombre_eje,
                rv.folio_examen,
                rv.codigo_fase,
                rv.folio_telefonico,
                rv.motivo_solicitud,
                rv.codigo_estado,
                COALESCE(ce.nombre, rv.codigo_estado) AS nombre_estado,
                rv.fecha_solicitud,
                rv.fecha_nueva_asignada,
                rv.curp_aprobador,
                rv.observaciones_aprobador
            FROM reprogramacion_ventana rv
            LEFT JOIN personas p ON p.curp = rv.curp_alumno
            LEFT JOIN vw_alumnos_perfil ap ON ap.curp = rv.curp_alumno
            LEFT JOIN planteles_medio_superior pm ON pm.clave_plantel = COALESCE(rv.clave_plantel, ap.clave_plantel_actual)
            LEFT JOIN cat_ejes_conocimiento ej ON ej.codigo_eje = rv.codigo_eje
            LEFT JOIN cat_estado_reprogramacion ce ON ce.codigo_estado = rv.codigo_estado
            ORDER BY rv.fecha_solicitud DESC
        ");

        // Stored procedure para reprogramación de contingencia por plantel y eje
        DB::statement("DROP PROCEDURE IF EXISTS sp_reprogramar_contingencia_plantel_eje");
        DB::statement("
            CREATE PROCEDURE sp_reprogramar_contingencia_plantel_eje(
                IN p_clave_plantel VARCHAR(20),
                IN p_codigo_eje VARCHAR(20),
                IN p_codigo_fase VARCHAR(20),
                IN p_folio_telefonico VARCHAR(40),
                IN p_motivo TEXT,
                IN p_curp_solicitante CHAR(18)
            )
            BEGIN
                DECLARE v_codigo_gen VARCHAR(50);
                SET v_codigo_gen = LEFT(CONCAT('CONT-', UPPER(TRIM(p_clave_plantel)), '-', DATE_FORMAT(NOW(6), '%y%m%d%H%i%s')), 50);

                INSERT INTO reprogramacion_ventana (
                    codigo_reprogramacion,
                    curp_alumno,
                    clave_plantel,
                    codigo_eje,
                    folio_examen,
                    codigo_fase,
                    folio_telefonico,
                    motivo_solicitud,
                    codigo_estado,
                    fecha_solicitud,
                    fecha_nueva_asignada,
                    curp_aprobador,
                    observaciones_aprobador
                )
                VALUES (
                    v_codigo_gen,
                    NULL,
                    UPPER(TRIM(p_clave_plantel)),
                    NULLIF(TRIM(p_codigo_eje), ''),
                    NULL,
                    COALESCE(NULLIF(TRIM(p_codigo_fase), ''), 'FASE1'),
                    NULLIF(TRIM(p_folio_telefonico), ''),
                    p_motivo,
                    'SOLICITADA',
                    NOW(),
                    NULL,
                    NULL,
                    CONCAT('Solicitado por Director/Coordinador EMS (CURP: ', COALESCE(p_curp_solicitante, 'N/A'), ')')
                );

                SELECT v_codigo_gen AS codigo_reprogramacion;
            END
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revertir vista
        DB::statement("DROP PROCEDURE IF EXISTS sp_reprogramar_contingencia_plantel_eje");
    }
};
