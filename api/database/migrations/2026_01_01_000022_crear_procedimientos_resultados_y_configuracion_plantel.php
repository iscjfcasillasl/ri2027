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
        // 1. Tabla 5NF planteles_configuracion (Carga de activos visuales y perfiles asignados)
        if (!Schema::hasTable('planteles_configuracion')) {
            Schema::create('planteles_configuracion', function (Blueprint $table) {
                $table->string('clave_plantel', 30)->primary();
                $table->string('ruta_logotipo', 255)->nullable()->comment('Logotipo oficial del plantel EMS');
                $table->string('ruta_fachada', 255)->nullable()->comment('Fotografía o imagen de la fachada/campus');
                $table->string('telefono_contacto', 20)->nullable();
                $table->string('correo_contacto', 150)->nullable();
                $table->string('sitio_web', 255)->nullable();
                $table->char('curp_director_actual', 18)->nullable()->comment('Perfil del director del plantel');
                $table->char('curp_enlace_academico', 18)->nullable()->comment('Perfil del docente enlace');
                $table->text('notas_institucionales')->nullable();
                $table->timestamp('fecha_registro')->useCurrent();
                $table->timestamp('fecha_actualizacion')->useCurrent()->useCurrentOnUpdate();
                $table->softDeletes();

                $table->foreign('clave_plantel')
                    ->references('clave_plantel')
                    ->on('planteles_medio_superior')
                    ->onUpdate('cascade')
                    ->onDelete('restrict');

                $table->foreign('curp_director_actual')
                    ->references('curp')
                    ->on('personas')
                    ->onUpdate('cascade')
                    ->onDelete('set null');

                $table->foreign('curp_enlace_academico')
                    ->references('curp')
                    ->on('personas')
                    ->onUpdate('cascade')
                    ->onDelete('set null');
            });
        }

        // 2. Vista Detallada de Configuración de Planteles
        DB::statement("
            CREATE OR REPLACE VIEW vw_planteles_configuracion_detalle AS
            SELECT 
                pl.clave_plantel,
                pl.nombre AS nombre_plantel,
                pl.codigo_subsistema,
                COALESCE(sub.nombre, sub.siglas, pl.codigo_subsistema) AS nombre_subsistema,
                COALESCE(sub.siglas, 'EMS') AS siglas_subsistema,
                pl.entidad,
                pl.municipio,
                pl.localidad,
                pl.codigo_postal,
                pl.activo,
                cfg.ruta_logotipo,
                cfg.ruta_fachada,
                cfg.telefono_contacto,
                cfg.correo_contacto,
                cfg.sitio_web,
                cfg.curp_director_actual,
                TRIM(CONCAT(p_dir.nombre, ' ', p_dir.primer_apellido, IFNULL(CONCAT(' ', p_dir.segundo_apellido), ''))) AS nombre_director_actual,
                cfg.curp_enlace_academico,
                TRIM(CONCAT(p_enl.nombre, ' ', p_enl.primer_apellido, IFNULL(CONCAT(' ', p_enl.segundo_apellido), ''))) AS nombre_enlace_academico,
                cfg.notas_institucionales,
                cfg.fecha_actualizacion
            FROM planteles_medio_superior pl
            LEFT JOIN planteles_configuracion cfg ON pl.clave_plantel = cfg.clave_plantel
            LEFT JOIN cat_subsistemas sub ON pl.codigo_subsistema = sub.codigo_subsistema
            LEFT JOIN personas p_dir ON cfg.curp_director_actual = p_dir.curp
            LEFT JOIN personas p_enl ON cfg.curp_enlace_academico = p_enl.curp
            WHERE pl.deleted_at IS NULL;
        ");

        // 3. Vista de Publicación de Resultados Oficiales del Evento
        // Regla: Si no existen resultados verificados y publicados, retorna 0 registros (si no existe todavía no se muestra información)
        DB::statement("
            CREATE OR REPLACE VIEW vw_resultados_oficiales_evento AS
            SELECT 
                DENSE_RANK() OVER (PARTITION BY e.codigo_eje ORDER BY e.calificacion_obtenida DESC) AS posicion_ranking,
                e.folio_examen,
                COALESCE(i.folio_participante_evento, 'SIN-FOLIO') AS folio_participante,
                e.codigo_eje,
                ej.nombre AS nombre_eje,
                e.curp_alumno,
                TRIM(CONCAT(p.nombre, ' ', p.primer_apellido, IFNULL(CONCAT(' ', p.segundo_apellido), ''))) AS nombre_alumno,
                p.correo_electronico,
                pl.clave_plantel,
                pl.nombre AS nombre_plantel,
                COALESCE(sub.siglas, 'EMS') AS subsistema_siglas,
                e.calificacion_obtenida,
                e.verificado_comite,
                e.resultados_publicados,
                e.curp_evaluador_verifico,
                e.fecha_verificacion
            FROM examenes e
            INNER JOIN inscripciones i ON e.folio_inscripcion = i.folio_inscripcion
            INNER JOIN ejes_conocimiento ej ON e.codigo_eje = ej.codigo_eje
            INNER JOIN personas p ON e.curp_alumno = p.curp
            INNER JOIN planteles_medio_superior pl ON e.clave_plantel_alumno = pl.clave_plantel
            LEFT JOIN cat_subsistemas sub ON pl.codigo_subsistema = sub.codigo_subsistema
            WHERE e.verificado_comite = 1
              AND e.resultados_publicados = 1
              AND e.codigo_estado = 'EVAL';
        ");

        // 4. Stored Procedure: sp_publicar_resultados_eje
        DB::unprepared("
            DROP PROCEDURE IF EXISTS sp_publicar_resultados_eje;
            CREATE PROCEDURE sp_publicar_resultados_eje(
                IN p_codigo_eje VARCHAR(30),
                IN p_curp_evaluador CHAR(18)
            )
            BEGIN
                DECLARE v_afectados INT DEFAULT 0;

                UPDATE examenes
                SET verificado_comite = 1,
                    resultados_publicados = 1,
                    curp_evaluador_verifico = p_curp_evaluador,
                    fecha_verificacion = NOW()
                WHERE codigo_eje = p_codigo_eje
                  AND codigo_estado IN ('EVAL', 'APLI', 'PROG');

                SET v_afectados = ROW_COUNT();

                SELECT v_afectados AS total_publicados, p_codigo_eje AS codigo_eje;
            END;
        ");

        // 5. Stored Procedure: sp_ocultar_resultados_eje
        DB::unprepared("
            DROP PROCEDURE IF EXISTS sp_ocultar_resultados_eje;
            CREATE PROCEDURE sp_ocultar_resultados_eje(
                IN p_codigo_eje VARCHAR(30),
                IN p_curp_evaluador CHAR(18)
            )
            BEGIN
                DECLARE v_afectados INT DEFAULT 0;

                UPDATE examenes
                SET resultados_publicados = 0
                WHERE codigo_eje = p_codigo_eje;

                SET v_afectados = ROW_COUNT();

                SELECT v_afectados AS total_ocultados, p_codigo_eje AS codigo_eje;
            END;
        ");

        // 6. Stored Procedure: sp_consultar_resultados_oficiales
        DB::unprepared("
            DROP PROCEDURE IF EXISTS sp_consultar_resultados_oficiales;
            CREATE PROCEDURE sp_consultar_resultados_oficiales(
                IN p_codigo_eje VARCHAR(30)
            )
            BEGIN
                IF p_codigo_eje IS NOT NULL AND p_codigo_eje != '' THEN
                    SELECT * 
                    FROM vw_resultados_oficiales_evento 
                    WHERE codigo_eje = p_codigo_eje 
                    ORDER BY posicion_ranking ASC, nombre_alumno ASC;
                ELSE
                    SELECT * 
                    FROM vw_resultados_oficiales_evento 
                    ORDER BY codigo_eje ASC, posicion_ranking ASC, nombre_alumno ASC;
                END IF;
            END;
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_consultar_resultados_oficiales;");
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_ocultar_resultados_eje;");
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_publicar_resultados_eje;");
        DB::statement("DROP VIEW IF EXISTS vw_resultados_oficiales_evento;");
        DB::statement("DROP VIEW IF EXISTS vw_planteles_configuracion_detalle;");
        Schema::dropIfExists('planteles_configuracion');
    }
};
