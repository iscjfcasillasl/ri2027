<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * PLA-059 · Fase 3c: cierre de la 5FN de exámenes.
 *
 * - Recrea las vistas dependientes sobre la capa nueva (`vw_examenes_asignados`).
 * - Retira el espejo dual de publicación/ocultamiento.
 * - Migra la FK de `respuestas_alumnos` a `examenes_hechos`.
 * - Elimina la tabla legacy `examenes` tras verificar que no quedan dependencias.
 */
return new class extends Migration
{
    private const VERSION = '5FN-3.2';

    public function up(): void
    {
        $this->recrearVistasDependientes();
        $this->retirarEspejoPublicacion();
        $this->eliminarSpGenerarExamenAleatorio();
        $this->migrarFkRespuestasAlumnos();
        $this->verificarSinDependencias();
        $this->eliminarTablaLegacy();
        $this->registrarVersion();
    }

    public function down(): void
    {
        $this->recrearTablaLegacy();
        $this->revertirFkRespuestasAlumnos();
        $this->restaurarVistasLegacy();
        $this->restaurarEspejoPublicacion();

        if (Schema::hasTable('esquema_versiones')) {
            DB::table('esquema_versiones')->where('codigo_version', self::VERSION)->delete();
            DB::table('esquema_versiones')->update(['es_actual' => 0]);
            DB::table('esquema_versiones')->where('codigo_version', '5FN-3.1')->update(['es_actual' => 1]);
        }
    }

    // =========================================================================
    // 1. Vistas dependientes
    // =========================================================================

    private function recrearVistasDependientes(): void
    {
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
            FROM vw_examenes_asignados e
            INNER JOIN inscripciones i ON e.folio_inscripcion = i.folio_inscripcion
            INNER JOIN ejes_conocimiento ej ON e.codigo_eje = ej.codigo_eje
            INNER JOIN personas p ON e.curp_alumno = p.curp
            INNER JOIN planteles_medio_superior pl ON e.clave_plantel_alumno = pl.clave_plantel
            LEFT JOIN cat_subsistemas sub ON pl.codigo_subsistema = sub.codigo_subsistema
            WHERE e.verificado_comite = 1
              AND e.resultados_publicados = 1
              AND e.codigo_estado = 'EVAL'
        ");

        DB::statement("
            CREATE OR REPLACE VIEW vista_ranking_planteles AS
            SELECT
                ins.codigo_convocatoria,
                p.clave_plantel,
                p.nombre AS nombre_plantel,
                s.siglas AS subsistema,
                COUNT(DISTINCT ex.folio_examen) AS examenes_evaluados,
                ROUND(AVG(ex.calificacion_obtenida), 2) AS promedio_plantel,
                ROUND(AVG(TIMESTAMPDIFF(SECOND, ex.fecha_inicio, ex.fecha_finalizacion)), 0) AS promedio_segundos
            FROM vw_examenes_asignados ex
            INNER JOIN inscripciones ins ON ins.folio_inscripcion = ex.folio_inscripcion
            INNER JOIN planteles_medio_superior p ON p.clave_plantel = ex.clave_plantel_alumno
            INNER JOIN cat_subsistemas s ON s.cve_subsistema = ex.codigo_subsistema_alumno
            WHERE ex.codigo_estado = 'EVAL'
            GROUP BY ins.codigo_convocatoria, p.clave_plantel, p.nombre, s.siglas
        ");
    }

    private function restaurarVistasLegacy(): void
    {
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
              AND e.codigo_estado = 'EVAL'
        ");

        DB::statement("
            CREATE OR REPLACE VIEW vista_ranking_planteles AS
            SELECT
                ins.codigo_convocatoria,
                p.clave_plantel,
                p.nombre AS nombre_plantel,
                s.siglas AS subsistema,
                COUNT(DISTINCT ex.folio_examen) AS examenes_evaluados,
                ROUND(AVG(ex.calificacion_obtenida), 2) AS promedio_plantel,
                ROUND(AVG(TIMESTAMPDIFF(SECOND, ex.fecha_inicio, ex.fecha_finalizacion)), 0) AS promedio_segundos
            FROM examenes ex
            INNER JOIN inscripciones ins ON ins.folio_inscripcion = ex.folio_inscripcion
            INNER JOIN planteles_medio_superior p ON p.clave_plantel = ex.clave_plantel_alumno
            INNER JOIN cat_subsistemas s ON s.cve_subsistema = ex.codigo_subsistema_alumno
            WHERE ex.codigo_estado = 'EVAL'
            GROUP BY ins.codigo_convocatoria, p.clave_plantel, p.nombre, s.siglas
        ");
    }

    // =========================================================================
    // 2. Publicación/ocultamiento sin espejo legacy
    // =========================================================================

    private function retirarEspejoPublicacion(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_publicar_resultados_eje');
        DB::unprepared("
            CREATE PROCEDURE sp_publicar_resultados_eje(
                IN p_codigo_eje VARCHAR(30),
                IN p_curp_evaluador CHAR(18)
            )
            BEGIN
                DECLARE v_afectados INT DEFAULT 0;

                UPDATE examenes_hechos
                   SET verificado_comite = 1,
                       resultados_publicados = 1,
                       curp_evaluador_verifico = p_curp_evaluador,
                       fecha_verificacion = NOW()
                 WHERE codigo_eje = p_codigo_eje
                   AND codigo_estado IN ('EVAL', 'APLI', 'PROG');

                SET v_afectados = ROW_COUNT();

                SELECT v_afectados AS total_publicados, p_codigo_eje AS codigo_eje;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_ocultar_resultados_eje');
        DB::unprepared("
            CREATE PROCEDURE sp_ocultar_resultados_eje(
                IN p_codigo_eje VARCHAR(30),
                IN p_curp_evaluador CHAR(18)
            )
            BEGIN
                DECLARE v_afectados INT DEFAULT 0;

                UPDATE examenes_hechos
                   SET resultados_publicados = 0
                 WHERE codigo_eje = p_codigo_eje;

                SET v_afectados = ROW_COUNT();

                SELECT v_afectados AS total_ocultados, p_codigo_eje AS codigo_eje;
            END
        ");
    }

    private function restaurarEspejoPublicacion(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_publicar_resultados_eje');
        DB::unprepared("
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
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_ocultar_resultados_eje');
        DB::unprepared("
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
            END
        ");
    }

    /**
     * El procedimiento referenciaba columnas inexistentes del esquema legacy y
     * no tiene consumidores en app/ ni tests; se retira definitivamente.
     */
    private function eliminarSpGenerarExamenAleatorio(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_generar_examen_aleatorio');
    }

    // =========================================================================
    // 3. FK de respuestas_alumnos → examenes_hechos
    // =========================================================================

    private function migrarFkRespuestasAlumnos(): void
    {
        $huerfanos = (int) DB::table('respuestas_alumnos as r')
            ->leftJoin('examenes_hechos as h', 'h.folio_examen', '=', 'r.folio_examen')
            ->whereNull('h.folio_examen')
            ->count();

        if ($huerfanos > 0) {
            throw new RuntimeException(
                "No es posible migrar la FK de respuestas_alumnos: existen {$huerfanos} filas huérfanas sin hecho 5FN."
            );
        }

        $fkLegacy = DB::selectOne(
            "SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'respuestas_alumnos'
               AND REFERENCED_TABLE_NAME = 'examenes' LIMIT 1"
        );

        if ($fkLegacy !== null) {
            Schema::table('respuestas_alumnos', function (Blueprint $table) use ($fkLegacy): void {
                $table->dropForeign($fkLegacy->CONSTRAINT_NAME);
            });
        }

        $fkHecho = DB::selectOne(
            "SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'respuestas_alumnos'
               AND REFERENCED_TABLE_NAME = 'examenes_hechos' LIMIT 1"
        );

        if ($fkHecho === null) {
            Schema::table('respuestas_alumnos', function (Blueprint $table): void {
                $table->foreign('folio_examen', 'respuestas_alumnos_folio_examen_foreign')
                    ->references('folio_examen')->on('examenes_hechos')
                    ->cascadeOnDelete()->cascadeOnUpdate();
            });
        }
    }

    private function revertirFkRespuestasAlumnos(): void
    {
        $fkHecho = DB::selectOne(
            "SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'respuestas_alumnos'
               AND REFERENCED_TABLE_NAME = 'examenes_hechos' LIMIT 1"
        );

        if ($fkHecho !== null) {
            Schema::table('respuestas_alumnos', function (Blueprint $table) use ($fkHecho): void {
                $table->dropForeign($fkHecho->CONSTRAINT_NAME);
            });
        }

        if (Schema::hasTable('examenes')) {
            Schema::table('respuestas_alumnos', function (Blueprint $table): void {
                $table->foreign('folio_examen', 'respuestas_alumnos_folio_examen_foreign')
                    ->references('folio_examen')->on('examenes')
                    ->cascadeOnDelete()->cascadeOnUpdate();
            });
        }
    }

    // =========================================================================
    // 4. Verificación de dependencias y DROP
    // =========================================================================

    private function verificarSinDependencias(): void
    {
        $fks = DB::select(
            "SELECT TABLE_NAME, CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = DATABASE() AND REFERENCED_TABLE_NAME = 'examenes'"
        );

        if ($fks !== []) {
            throw new RuntimeException('Aún existen FKs que referencian la tabla legacy examenes.');
        }

        $vistas = DB::select(
            "SELECT TABLE_NAME FROM information_schema.VIEWS
             WHERE TABLE_SCHEMA = DATABASE()
               AND VIEW_DEFINITION LIKE CONCAT('%', CHAR(96), 'examenes', CHAR(96), '%')"
        );

        if ($vistas !== []) {
            $nombres = implode(', ', array_map(static fn (object $f): string => (string) $f->TABLE_NAME, $vistas));
            throw new RuntimeException("Aún existen vistas dependientes de examenes: {$nombres}");
        }

        $rutinas = DB::select(
            "SELECT ROUTINE_NAME FROM information_schema.ROUTINES
             WHERE ROUTINE_SCHEMA = DATABASE()
               AND (ROUTINE_DEFINITION LIKE '%UPDATE examenes %'
                    OR ROUTINE_DEFINITION LIKE '%FROM examenes %'
                    OR ROUTINE_DEFINITION LIKE '%JOIN examenes %'
                    OR ROUTINE_DEFINITION LIKE CONCAT('%', CHAR(96), 'examenes', CHAR(96), '%'))"
        );

        if ($rutinas !== []) {
            $nombres = implode(', ', array_map(static fn (object $f): string => (string) $f->ROUTINE_NAME, $rutinas));
            throw new RuntimeException("Aún existen rutinas dependientes de examenes: {$nombres}");
        }
    }

    private function eliminarTablaLegacy(): void
    {
        Schema::dropIfExists('examenes');
    }

    // =========================================================================
    // 5. Restauración para rollback
    // =========================================================================

    private function recrearTablaLegacy(): void
    {
        if (Schema::hasTable('examenes')) {
            return;
        }

        Schema::create('examenes', function (Blueprint $table): void {
            $table->string('folio_examen', 30)->primary();
            $table->string('folio_inscripcion', 25);
            $table->string('codigo_eje', 20);
            $table->char('curp_alumno', 18);
            $table->string('clave_plantel_alumno', 30);
            $table->string('codigo_subsistema_alumno', 50);
            $table->dateTime('fecha_programada');
            $table->dateTime('fecha_inicio')->nullable();
            $table->dateTime('fecha_finalizacion')->nullable();
            $table->smallInteger('duracion_minutos')->default(90);
            $table->tinyInteger('total_reactivos')->default(30);
            $table->decimal('calificacion_obtenida', 5, 2)->nullable();
            $table->unsignedTinyInteger('verificado_comite')->default(0);
            $table->unsignedTinyInteger('resultados_publicados')->default(0);
            $table->char('curp_evaluador_verifico', 18)->nullable();
            $table->dateTime('fecha_verificacion')->nullable();
            $table->string('codigo_estado', 15);
        });

        // Poblar desde la vista consolidada (best-effort para rollback).
        DB::statement("
            INSERT INTO examenes (
                folio_examen, folio_inscripcion, codigo_eje, curp_alumno, clave_plantel_alumno,
                codigo_subsistema_alumno, fecha_programada, fecha_inicio, fecha_finalizacion,
                duracion_minutos, total_reactivos, calificacion_obtenida, verificado_comite,
                resultados_publicados, curp_evaluador_verifico, fecha_verificacion, codigo_estado
            )
            SELECT
                folio_examen, folio_inscripcion, codigo_eje, curp_alumno, clave_plantel_alumno,
                codigo_subsistema_alumno, fecha_programada, fecha_inicio, fecha_finalizacion,
                duracion_minutos, total_reactivos, calificacion_obtenida, verificado_comite,
                resultados_publicados, curp_evaluador_verifico, fecha_verificacion, codigo_estado
            FROM vw_examenes_asignados
        ");
    }

    // =========================================================================
    // 6. Versionado
    // =========================================================================

    private function registrarVersion(): void
    {
        if (! Schema::hasTable('esquema_versiones')) {
            return;
        }

        DB::table('esquema_versiones')->update(['es_actual' => 0]);

        DB::table('esquema_versiones')->updateOrInsert(
            ['codigo_version' => self::VERSION],
            [
                'descripcion' => 'Fase 3c 5FN: drop de la tabla legacy examenes, vistas dependientes y FK de respuestas migradas a examenes_hechos.',
                'fecha_aplicacion' => now(),
                'es_actual' => 1,
            ]
        );
    }
};
