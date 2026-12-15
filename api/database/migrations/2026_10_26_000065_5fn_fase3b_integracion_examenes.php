<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * PLA-059 · Fase 3b: integración del modelo y servicios de examen a la capa 5FN.
 *
 * - `examenes_hechos` incorpora los datos de verificación del Comité.
 * - `examenes_reactivos` pasa a depender del hecho 5FN (no de `examenes`).
 * - Nuevos SP para asegurar padres, asignar reactivos y transiciones de estado.
 * - `vw_examenes_asignados` reconstruye también las columnas de verificación.
 * - Los SP de publicación/ocultamiento de resultados actualizan la capa 5FN y,
 *   de forma transitoria, la tabla legacy mientras no se ejecute el drop (3c).
 */
return new class extends Migration
{
    private const VERSION = '5FN-3.1';

    public function up(): void
    {
        $this->agregarColumnasVerificacionHechos();
        $this->migrarReactivosAlHecho5fn();
        $this->recrearVistaAsignados();
        $this->crearProcedimientosIntegracion();
        $this->actualizarProcedimientosPublicacion();
        $this->registrarVersion();
    }

    public function down(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_verificar_publicar_examen');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_finalizar_examen');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_iniciar_examen');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_asignar_reactivo_examen');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_asegurar_asignacion_examen');

        $this->restaurarProcedimientosPublicacion();
        $this->revertirReactivosAHLegacy();
        $this->revertirColumnasVerificacionHechos();

        // Restaurar la vista de la fase 3a (15 columnas).
        DB::statement("
            CREATE OR REPLACE VIEW vw_examenes_asignados AS
            SELECT
                h.folio_examen, h.folio_inscripcion, h.codigo_eje,
                h.curp AS curp_alumno, h.clave_plantel AS clave_plantel_alumno,
                p.codigo_subsistema AS codigo_subsistema_alumno,
                h.fecha_programada, h.fecha_inicio, h.fecha_finalizacion,
                h.duracion_minutos, h.total_reactivos, h.calificacion_obtenida,
                h.verificado_comite, h.resultados_publicados, h.codigo_estado
            FROM examenes_hechos h
            INNER JOIN planteles_medio_superior p ON p.clave_plantel = h.clave_plantel
        ");

        if (Schema::hasTable('esquema_versiones')) {
            DB::table('esquema_versiones')->where('codigo_version', self::VERSION)->delete();
            DB::table('esquema_versiones')->update(['es_actual' => 0]);
            DB::table('esquema_versiones')->where('codigo_version', '5FN-3.0')->update(['es_actual' => 1]);
        }
    }

    // =========================================================================
    // 1. Columnas de verificación en examenes_hechos
    // =========================================================================

    private function agregarColumnasVerificacionHechos(): void
    {
        if (! Schema::hasColumn('examenes_hechos', 'curp_evaluador_verifico')) {
            Schema::table('examenes_hechos', function (Blueprint $table): void {
                $table->char('curp_evaluador_verifico', 18)->nullable()->after('resultados_publicados');
                $table->dateTime('fecha_verificacion')->nullable()->after('curp_evaluador_verifico');

                $table->foreign('curp_evaluador_verifico', 'fk_eh_evaluador')
                    ->references('curp')->on('personas')
                    ->cascadeOnUpdate()->nullOnDelete();
            });
        }
    }

    private function revertirColumnasVerificacionHechos(): void
    {
        if (! Schema::hasColumn('examenes_hechos', 'curp_evaluador_verifico')) {
            return;
        }

        Schema::table('examenes_hechos', function (Blueprint $table): void {
            $table->dropForeign('fk_eh_evaluador');
            $table->dropColumn(['curp_evaluador_verifico', 'fecha_verificacion']);
        });
    }

    // =========================================================================
    // 2. examenes_reactivos depende del hecho 5FN
    // =========================================================================

    private function migrarReactivosAlHecho5fn(): void
    {
        if (! Schema::hasColumn('examenes_reactivos', 'ponderacion')) {
            Schema::table('examenes_reactivos', function (Blueprint $table): void {
                $table->decimal('ponderacion', 5, 2)->nullable()->after('orden_presentacion');
            });
        }

        $fkActual = $this->buscarFk('examenes_reactivos', 'examenes');
        if ($fkActual !== null) {
            Schema::table('examenes_reactivos', function (Blueprint $table) use ($fkActual): void {
                $table->dropForeign($fkActual);
            });
        }

        if ($this->buscarFk('examenes_reactivos', 'examenes_hechos') === null) {
            Schema::table('examenes_reactivos', function (Blueprint $table): void {
                $table->foreign('folio_examen', 'fk_er_hecho')
                    ->references('folio_examen')->on('examenes_hechos')
                    ->cascadeOnUpdate()->cascadeOnDelete();
            });
        }
    }

    private function revertirReactivosAHLegacy(): void
    {
        $fkHecho = $this->buscarFk('examenes_reactivos', 'examenes_hechos');
        if ($fkHecho !== null) {
            Schema::table('examenes_reactivos', function (Blueprint $table) use ($fkHecho): void {
                $table->dropForeign($fkHecho);
            });
        }

        if ($this->buscarFk('examenes_reactivos', 'examenes') === null) {
            Schema::table('examenes_reactivos', function (Blueprint $table): void {
                $table->foreign('folio_examen', 'examenes_reactivos_folio_examen_foreign')
                    ->references('folio_examen')->on('examenes')
                    ->cascadeOnDelete()->cascadeOnUpdate();
            });
        }

        if (Schema::hasColumn('examenes_reactivos', 'ponderacion')) {
            Schema::table('examenes_reactivos', function (Blueprint $table): void {
                $table->dropColumn('ponderacion');
            });
        }
    }

    /**
     * Devuelve el nombre del FK que referencia la tabla indicada, si existe.
     */
    private function buscarFk(string $tabla, string $referencia): ?string
    {
        $fila = DB::selectOne(
            "SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND REFERENCED_TABLE_NAME = ?
             LIMIT 1",
            [$tabla, $referencia]
        );

        return $fila?->CONSTRAINT_NAME;
    }

    // =========================================================================
    // 3. Vista con columnas de verificación
    // =========================================================================

    private function recrearVistaAsignados(): void
    {
        DB::statement("
            CREATE OR REPLACE VIEW vw_examenes_asignados AS
            SELECT
                h.folio_examen,
                h.folio_inscripcion,
                h.codigo_eje,
                h.curp AS curp_alumno,
                h.clave_plantel AS clave_plantel_alumno,
                p.codigo_subsistema AS codigo_subsistema_alumno,
                h.fecha_programada,
                h.fecha_inicio,
                h.fecha_finalizacion,
                h.duracion_minutos,
                h.total_reactivos,
                h.calificacion_obtenida,
                h.verificado_comite,
                h.resultados_publicados,
                h.curp_evaluador_verifico,
                h.fecha_verificacion,
                h.codigo_estado
            FROM examenes_hechos h
            INNER JOIN planteles_medio_superior p ON p.clave_plantel = h.clave_plantel
        ");
    }

    // =========================================================================
    // 4. Procedimientos de integración
    // =========================================================================

    private function crearProcedimientosIntegracion(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_asegurar_asignacion_examen');
        DB::unprepared("
            CREATE PROCEDURE sp_asegurar_asignacion_examen(
                IN p_curp CHAR(18),
                IN p_clave_plantel VARCHAR(30),
                IN p_codigo_eje VARCHAR(20),
                IN p_codigo_convocatoria VARCHAR(20),
                IN p_fecha_registro DATETIME
            )
            BEGIN
                IF NOT EXISTS (SELECT 1 FROM personas WHERE curp = p_curp) THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'La CURP del alumno no existe en el padrón de personas.';
                END IF;

                IF NOT EXISTS (SELECT 1 FROM planteles_medio_superior WHERE clave_plantel = p_clave_plantel) THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'El plantel indicado no existe.';
                END IF;

                IF NOT EXISTS (SELECT 1 FROM cat_ejes_conocimiento WHERE codigo_eje = p_codigo_eje) THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'El eje de conocimiento indicado no existe.';
                END IF;

                IF NOT EXISTS (SELECT 1 FROM convocatorias WHERE codigo_convocatoria = p_codigo_convocatoria) THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'La convocatoria indicada no existe.';
                END IF;

                INSERT IGNORE INTO plantel_oferta_ejes (clave_plantel, codigo_eje, codigo_convocatoria)
                VALUES (p_clave_plantel, p_codigo_eje, p_codigo_convocatoria);

                INSERT IGNORE INTO alumno_elegibilidad_eje (curp, codigo_eje, codigo_convocatoria)
                VALUES (p_curp, p_codigo_eje, p_codigo_convocatoria);

                INSERT IGNORE INTO alumno_sede_registro (curp, clave_plantel, codigo_convocatoria, fecha_registro)
                VALUES (p_curp, p_clave_plantel, p_codigo_convocatoria, COALESCE(p_fecha_registro, NOW()));

                SELECT
                    p_curp AS curp,
                    p_clave_plantel AS clave_plantel,
                    p_codigo_eje AS codigo_eje,
                    p_codigo_convocatoria AS codigo_convocatoria,
                    (SELECT COUNT(*) FROM plantel_oferta_ejes
                      WHERE clave_plantel = p_clave_plantel AND codigo_eje = p_codigo_eje
                        AND codigo_convocatoria = p_codigo_convocatoria) AS oferta_asegurada,
                    (SELECT COUNT(*) FROM alumno_elegibilidad_eje
                      WHERE curp = p_curp AND codigo_eje = p_codigo_eje
                        AND codigo_convocatoria = p_codigo_convocatoria) AS elegibilidad_asegurada,
                    (SELECT COUNT(*) FROM alumno_sede_registro
                      WHERE curp = p_curp AND clave_plantel = p_clave_plantel
                        AND codigo_convocatoria = p_codigo_convocatoria) AS sede_asegurada;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_asignar_reactivo_examen');
        DB::unprepared("
            CREATE PROCEDURE sp_asignar_reactivo_examen(
                IN p_folio_examen VARCHAR(30),
                IN p_clave_reactivo VARCHAR(25),
                IN p_orden_presentacion SMALLINT,
                IN p_ponderacion DECIMAL(5, 2)
            )
            BEGIN
                IF NOT EXISTS (SELECT 1 FROM examenes_hechos WHERE folio_examen = p_folio_examen) THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'El examen indicado no existe en la capa 5FN.';
                END IF;

                IF NOT EXISTS (SELECT 1 FROM reactivos WHERE clave_reactivo = p_clave_reactivo) THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'El reactivo indicado no existe en el banco.';
                END IF;

                INSERT INTO examenes_reactivos (folio_examen, clave_reactivo, orden_presentacion, ponderacion)
                VALUES (p_folio_examen, p_clave_reactivo, COALESCE(p_orden_presentacion, 1), p_ponderacion)
                ON DUPLICATE KEY UPDATE
                    orden_presentacion = VALUES(orden_presentacion),
                    ponderacion = VALUES(ponderacion);

                SELECT folio_examen, clave_reactivo, orden_presentacion, ponderacion
                FROM examenes_reactivos
                WHERE folio_examen = p_folio_examen AND clave_reactivo = p_clave_reactivo;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_iniciar_examen');
        DB::unprepared("
            CREATE PROCEDURE sp_iniciar_examen(
                IN p_folio_examen VARCHAR(30)
            )
            BEGIN
                IF NOT EXISTS (SELECT 1 FROM examenes_hechos WHERE folio_examen = p_folio_examen) THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'El examen indicado no existe en la capa 5FN.';
                END IF;

                UPDATE examenes_hechos
                   SET fecha_inicio = COALESCE(fecha_inicio, NOW()),
                       codigo_estado = 'INIC'
                 WHERE folio_examen = p_folio_examen
                   AND codigo_estado = 'PROG';

                SELECT * FROM vw_examenes_asignados WHERE folio_examen = p_folio_examen;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_finalizar_examen');
        DB::unprepared("
            CREATE PROCEDURE sp_finalizar_examen(
                IN p_folio_examen VARCHAR(30),
                IN p_codigo_estado VARCHAR(15),
                IN p_calificacion_obtenida DECIMAL(5, 2)
            )
            BEGIN
                IF NOT EXISTS (SELECT 1 FROM examenes_hechos WHERE folio_examen = p_folio_examen) THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'El examen indicado no existe en la capa 5FN.';
                END IF;

                IF NOT EXISTS (SELECT 1 FROM cat_estados_examen WHERE codigo_estado = p_codigo_estado) THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'El estado de examen indicado no existe.';
                END IF;

                UPDATE examenes_hechos
                   SET fecha_finalizacion = COALESCE(fecha_finalizacion, NOW()),
                       codigo_estado = p_codigo_estado,
                       calificacion_obtenida = p_calificacion_obtenida
                 WHERE folio_examen = p_folio_examen;

                SELECT * FROM vw_examenes_asignados WHERE folio_examen = p_folio_examen;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_verificar_publicar_examen');
        DB::unprepared("
            CREATE PROCEDURE sp_verificar_publicar_examen(
                IN p_folio_examen VARCHAR(30),
                IN p_curp_evaluador CHAR(18)
            )
            BEGIN
                IF NOT EXISTS (SELECT 1 FROM examenes_hechos WHERE folio_examen = p_folio_examen) THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'El examen indicado no existe en la capa 5FN.';
                END IF;

                IF p_curp_evaluador IS NOT NULL AND NOT EXISTS (SELECT 1 FROM personas WHERE curp = p_curp_evaluador) THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'El evaluador indicado no existe en el padrón de personas.';
                END IF;

                UPDATE examenes_hechos
                   SET verificado_comite = 1,
                       resultados_publicados = 1,
                       curp_evaluador_verifico = p_curp_evaluador,
                       fecha_verificacion = NOW()
                 WHERE folio_examen = p_folio_examen;

                SELECT * FROM vw_examenes_asignados WHERE folio_examen = p_folio_examen;
            END
        ");
    }

    // =========================================================================
    // 5. Publicación/ocultamiento de resultados (5FN + espejo transitorio legacy)
    // =========================================================================

    private function actualizarProcedimientosPublicacion(): void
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

                -- Espejo transitorio en la tabla legacy (se retira en la fase 3c).
                UPDATE examenes
                   SET verificado_comite = 1,
                       resultados_publicados = 1,
                       curp_evaluador_verifico = p_curp_evaluador,
                       fecha_verificacion = NOW()
                 WHERE codigo_eje = p_codigo_eje
                   AND codigo_estado IN ('EVAL', 'APLI', 'PROG');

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

                -- Espejo transitorio en la tabla legacy (se retira en la fase 3c).
                UPDATE examenes
                   SET resultados_publicados = 0
                 WHERE codigo_eje = p_codigo_eje;

                SELECT v_afectados AS total_ocultados, p_codigo_eje AS codigo_eje;
            END
        ");
    }

    private function restaurarProcedimientosPublicacion(): void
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
                'descripcion' => 'Fase 3b 5FN: integración de Examen y servicios de asignación/cronometrado a la vista vw_examenes_asignados y procedimientos de estado.',
                'fecha_aplicacion' => now(),
                'es_actual' => 1,
            ]
        );
    }
};
