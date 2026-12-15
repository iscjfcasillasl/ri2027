<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * PLA-059 · Fase 3a: descomposición 5FN de la asignación de examen.
 *
 * Modelo:
 *  - `plantel_oferta_ejes`      (plantel, eje, convocatoria)      → oferta académica
 *  - `alumno_elegibilidad_eje`  (alumno, eje, convocatoria)       → elegibilidad
 *  - `alumno_sede_registro`     (alumno, plantel, convocatoria)   → sede de aplicación
 *  - `examenes_hechos`          (hecho del examen)                → FKs compuestas a las 3 anteriores
 *
 * Reglas: sin autoincrement (PKs naturales/compuestas), sin ENUM, sin JSON.
 * La tabla legacy `examenes` NO se modifica; sólo se lee para el backfill.
 */
return new class extends Migration
{
    private const VERSION = '5FN-3.0';

    /** @var array<int, string> */
    private array $tablasPadre = [
        'plantel_oferta_ejes',
        'alumno_elegibilidad_eje',
        'alumno_sede_registro',
    ];

    public function up(): void
    {
        $this->crearPlantelOfertaEjes();
        $this->crearAlumnoElegibilidadEje();
        $this->crearAlumnoSedeRegistro();
        $this->crearExamenesHechos();
        $this->backfillPadresDesdeInscripciones();
        $this->asegurarPadresDesdeExamenes();
        $this->backfillExamenesHechos();
        $this->recrearVistaAsignados();
        $this->crearSpRegistrarExamenHecho();
        $this->registrarVersion();
    }

    public function down(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_registrar_examen_hecho');
        DB::statement('DROP VIEW IF EXISTS vw_examenes_asignados');

        Schema::dropIfExists('examenes_hechos');

        foreach ($this->tablasPadre as $tabla) {
            Schema::dropIfExists($tabla);
        }

        if (Schema::hasTable('esquema_versiones')) {
            DB::table('esquema_versiones')->where('codigo_version', self::VERSION)->delete();
            DB::table('esquema_versiones')->update(['es_actual' => 0]);
            DB::table('esquema_versiones')->where('codigo_version', '5FN-2.1')->update(['es_actual' => 1]);
        }
    }

    // =========================================================================
    // 1. Tablas de descomposición
    // =========================================================================

    private function crearPlantelOfertaEjes(): void
    {
        if (Schema::hasTable('plantel_oferta_ejes')) {
            return;
        }

        Schema::create('plantel_oferta_ejes', function (Blueprint $table): void {
            $table->string('clave_plantel', 30);
            $table->string('codigo_eje', 20);
            $table->string('codigo_convocatoria', 20);

            $table->primary(['clave_plantel', 'codigo_eje', 'codigo_convocatoria'], 'pk_poe');

            $table->foreign('clave_plantel', 'fk_poe_plantel')
                ->references('clave_plantel')->on('planteles_medio_superior')
                ->cascadeOnUpdate()->restrictOnDelete();

            $table->foreign('codigo_eje', 'fk_poe_eje')
                ->references('codigo_eje')->on('cat_ejes_conocimiento')
                ->cascadeOnUpdate()->restrictOnDelete();

            $table->foreign('codigo_convocatoria', 'fk_poe_convocatoria')
                ->references('codigo_convocatoria')->on('convocatorias')
                ->cascadeOnUpdate()->restrictOnDelete();
        });
    }

    private function crearAlumnoElegibilidadEje(): void
    {
        if (Schema::hasTable('alumno_elegibilidad_eje')) {
            return;
        }

        Schema::create('alumno_elegibilidad_eje', function (Blueprint $table): void {
            $table->char('curp', 18);
            $table->string('codigo_eje', 20);
            $table->string('codigo_convocatoria', 20);

            $table->primary(['curp', 'codigo_eje', 'codigo_convocatoria'], 'pk_aee');

            $table->foreign('curp', 'fk_aee_persona')
                ->references('curp')->on('personas')
                ->cascadeOnUpdate()->restrictOnDelete();

            $table->foreign('codigo_eje', 'fk_aee_eje')
                ->references('codigo_eje')->on('cat_ejes_conocimiento')
                ->cascadeOnUpdate()->restrictOnDelete();

            $table->foreign('codigo_convocatoria', 'fk_aee_convocatoria')
                ->references('codigo_convocatoria')->on('convocatorias')
                ->cascadeOnUpdate()->restrictOnDelete();
        });
    }

    private function crearAlumnoSedeRegistro(): void
    {
        if (Schema::hasTable('alumno_sede_registro')) {
            return;
        }

        Schema::create('alumno_sede_registro', function (Blueprint $table): void {
            $table->char('curp', 18);
            $table->string('clave_plantel', 30);
            $table->string('codigo_convocatoria', 20);
            $table->dateTime('fecha_registro')->useCurrent();

            $table->primary(['curp', 'clave_plantel', 'codigo_convocatoria'], 'pk_asr');

            $table->foreign('curp', 'fk_asr_persona')
                ->references('curp')->on('personas')
                ->cascadeOnUpdate()->restrictOnDelete();

            $table->foreign('clave_plantel', 'fk_asr_plantel')
                ->references('clave_plantel')->on('planteles_medio_superior')
                ->cascadeOnUpdate()->restrictOnDelete();

            $table->foreign('codigo_convocatoria', 'fk_asr_convocatoria')
                ->references('codigo_convocatoria')->on('convocatorias')
                ->cascadeOnUpdate()->restrictOnDelete();
        });
    }

    private function crearExamenesHechos(): void
    {
        if (Schema::hasTable('examenes_hechos')) {
            return;
        }

        Schema::create('examenes_hechos', function (Blueprint $table): void {
            $table->string('folio_examen', 30)->primary();
            $table->string('folio_inscripcion', 25);
            $table->char('curp', 18);
            $table->string('clave_plantel', 30);
            $table->string('codigo_eje', 20);
            $table->string('codigo_convocatoria', 20);
            $table->dateTime('fecha_programada');
            $table->dateTime('fecha_inicio')->nullable();
            $table->dateTime('fecha_finalizacion')->nullable();
            $table->smallInteger('duracion_minutos')->default(90);
            $table->tinyInteger('total_reactivos')->default(30);
            $table->decimal('calificacion_obtenida', 5, 2)->nullable();
            $table->unsignedTinyInteger('verificado_comite')->default(0);
            $table->unsignedTinyInteger('resultados_publicados')->default(0);
            $table->string('codigo_estado', 15);

            // FKs compuestas a la descomposición 5FN.
            $table->foreign(['clave_plantel', 'codigo_eje', 'codigo_convocatoria'], 'fk_eh_oferta')
                ->references(['clave_plantel', 'codigo_eje', 'codigo_convocatoria'])->on('plantel_oferta_ejes')
                ->cascadeOnUpdate()->restrictOnDelete();

            $table->foreign(['curp', 'codigo_eje', 'codigo_convocatoria'], 'fk_eh_elegibilidad')
                ->references(['curp', 'codigo_eje', 'codigo_convocatoria'])->on('alumno_elegibilidad_eje')
                ->cascadeOnUpdate()->restrictOnDelete();

            $table->foreign(['curp', 'clave_plantel', 'codigo_convocatoria'], 'fk_eh_sede')
                ->references(['curp', 'clave_plantel', 'codigo_convocatoria'])->on('alumno_sede_registro')
                ->cascadeOnUpdate()->restrictOnDelete();

            $table->foreign('folio_inscripcion', 'fk_eh_inscripcion')
                ->references('folio_inscripcion')->on('inscripciones')
                ->cascadeOnUpdate()->restrictOnDelete();

            $table->foreign('codigo_estado', 'fk_eh_estado')
                ->references('codigo_estado')->on('cat_estados_examen')
                ->cascadeOnUpdate()->restrictOnDelete();
        });
    }

    // =========================================================================
    // 2. Backfill de padres
    // =========================================================================

    private function backfillPadresDesdeInscripciones(): void
    {
        // Oferta de ejes por plantel/convocatoria declarada en la inscripción.
        DB::statement("
            INSERT IGNORE INTO plantel_oferta_ejes (clave_plantel, codigo_eje, codigo_convocatoria)
            SELECT DISTINCT i.clave_plantel, ie.codigo_eje, i.codigo_convocatoria
            FROM inscripciones i
            INNER JOIN inscripciones_ejes ie ON ie.folio_inscripcion = i.folio_inscripcion
        ");

        // Elegibilidad del alumno por eje declarado en su inscripción.
        DB::statement("
            INSERT IGNORE INTO alumno_elegibilidad_eje (curp, codigo_eje, codigo_convocatoria)
            SELECT DISTINCT i.curp_alumno, ie.codigo_eje, i.codigo_convocatoria
            FROM inscripciones i
            INNER JOIN inscripciones_ejes ie ON ie.folio_inscripcion = i.folio_inscripcion
        ");

        // Sede/plantel de registro del alumno.
        DB::statement("
            INSERT IGNORE INTO alumno_sede_registro (curp, clave_plantel, codigo_convocatoria, fecha_registro)
            SELECT DISTINCT i.curp_alumno, i.clave_plantel, i.codigo_convocatoria,
                   COALESCE(i.fecha_inscripcion, NOW())
            FROM inscripciones i
        ");
    }

    /**
     * Asegura los padres usando los valores del propio examen cuando la
     * inscripción no los declara (p. ej. la anomalía de CURP distinta).
     */
    private function asegurarPadresDesdeExamenes(): void
    {
        DB::statement("
            INSERT IGNORE INTO plantel_oferta_ejes (clave_plantel, codigo_eje, codigo_convocatoria)
            SELECT DISTINCT e.clave_plantel_alumno, e.codigo_eje, i.codigo_convocatoria
            FROM examenes e
            INNER JOIN inscripciones i ON i.folio_inscripcion = e.folio_inscripcion
        ");

        DB::statement("
            INSERT IGNORE INTO alumno_elegibilidad_eje (curp, codigo_eje, codigo_convocatoria)
            SELECT DISTINCT e.curp_alumno, e.codigo_eje, i.codigo_convocatoria
            FROM examenes e
            INNER JOIN inscripciones i ON i.folio_inscripcion = e.folio_inscripcion
        ");

        DB::statement("
            INSERT IGNORE INTO alumno_sede_registro (curp, clave_plantel, codigo_convocatoria, fecha_registro)
            SELECT DISTINCT e.curp_alumno, e.clave_plantel_alumno, i.codigo_convocatoria,
                   COALESCE(i.fecha_inscripcion, NOW())
            FROM examenes e
            INNER JOIN inscripciones i ON i.folio_inscripcion = e.folio_inscripcion
        ");
    }

    // =========================================================================
    // 3. Backfill de hechos de examen
    // =========================================================================

    private function backfillExamenesHechos(): void
    {
        DB::statement("
            INSERT IGNORE INTO examenes_hechos (
                folio_examen, folio_inscripcion, curp, clave_plantel, codigo_eje,
                codigo_convocatoria, fecha_programada, fecha_inicio, fecha_finalizacion,
                duracion_minutos, total_reactivos, calificacion_obtenida,
                verificado_comite, resultados_publicados, codigo_estado
            )
            SELECT
                e.folio_examen, e.folio_inscripcion, e.curp_alumno, e.clave_plantel_alumno,
                e.codigo_eje, i.codigo_convocatoria, e.fecha_programada, e.fecha_inicio,
                e.fecha_finalizacion, e.duracion_minutos, e.total_reactivos,
                e.calificacion_obtenida, e.verificado_comite, e.resultados_publicados,
                e.codigo_estado
            FROM examenes e
            INNER JOIN inscripciones i ON i.folio_inscripcion = e.folio_inscripcion
        ");

        // Red de seguridad: ningún examen legacy puede quedar sin hecho.
        $faltantes = DB::table('examenes as e')
            ->leftJoin('examenes_hechos as h', 'h.folio_examen', '=', 'e.folio_examen')
            ->whereNull('h.folio_examen')
            ->get([
                'e.folio_examen',
                'e.folio_inscripcion',
                'e.curp_alumno',
                'e.clave_plantel_alumno',
                'e.codigo_eje',
                'e.fecha_programada',
                'e.fecha_inicio',
                'e.fecha_finalizacion',
                'e.duracion_minutos',
                'e.total_reactivos',
                'e.calificacion_obtenida',
                'e.verificado_comite',
                'e.resultados_publicados',
                'e.codigo_estado',
            ]);

        if ($faltantes->isEmpty()) {
            return;
        }

        $convocatoriaRespaldo = DB::table('convocatorias')->where('activo', 1)
            ->orderByDesc('anio')
            ->value('codigo_convocatoria') ?? 'CONV2027';

        foreach ($faltantes as $examen) {
            $convocatoria = DB::table('inscripciones')
                ->where('folio_inscripcion', $examen->folio_inscripcion)
                ->value('codigo_convocatoria') ?? $convocatoriaRespaldo;

            DB::table('plantel_oferta_ejes')->insertOrIgnore([
                'clave_plantel' => $examen->clave_plantel_alumno,
                'codigo_eje' => $examen->codigo_eje,
                'codigo_convocatoria' => $convocatoria,
            ]);

            DB::table('alumno_elegibilidad_eje')->insertOrIgnore([
                'curp' => $examen->curp_alumno,
                'codigo_eje' => $examen->codigo_eje,
                'codigo_convocatoria' => $convocatoria,
            ]);

            DB::table('alumno_sede_registro')->insertOrIgnore([
                'curp' => $examen->curp_alumno,
                'clave_plantel' => $examen->clave_plantel_alumno,
                'codigo_convocatoria' => $convocatoria,
                'fecha_registro' => now(),
            ]);

            if (! DB::table('inscripciones')->where('folio_inscripcion', $examen->folio_inscripcion)->exists()) {
                // Sin folio de inscripción válido no se puede respetar la FK legacy.
                continue;
            }

            DB::table('examenes_hechos')->insertOrIgnore([
                'folio_examen' => $examen->folio_examen,
                'folio_inscripcion' => $examen->folio_inscripcion,
                'curp' => $examen->curp_alumno,
                'clave_plantel' => $examen->clave_plantel_alumno,
                'codigo_eje' => $examen->codigo_eje,
                'codigo_convocatoria' => $convocatoria,
                'fecha_programada' => $examen->fecha_programada,
                'fecha_inicio' => $examen->fecha_inicio,
                'fecha_finalizacion' => $examen->fecha_finalizacion,
                'duracion_minutos' => $examen->duracion_minutos,
                'total_reactivos' => $examen->total_reactivos,
                'calificacion_obtenida' => $examen->calificacion_obtenida,
                'verificado_comite' => $examen->verificado_comite,
                'resultados_publicados' => $examen->resultados_publicados,
                'codigo_estado' => $examen->codigo_estado,
            ]);
        }
    }

    // =========================================================================
    // 4. Vista de reconstrucción legacy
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
                h.codigo_estado
            FROM examenes_hechos h
            INNER JOIN planteles_medio_superior p ON p.clave_plantel = h.clave_plantel
        ");
    }

    // =========================================================================
    // 5. SP de registro de examen hecho
    // =========================================================================

    private function crearSpRegistrarExamenHecho(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_registrar_examen_hecho');
        DB::unprepared("
            CREATE PROCEDURE sp_registrar_examen_hecho(
                IN p_folio_examen VARCHAR(30),
                IN p_folio_inscripcion VARCHAR(25),
                IN p_curp CHAR(18),
                IN p_clave_plantel VARCHAR(30),
                IN p_codigo_eje VARCHAR(20),
                IN p_codigo_convocatoria VARCHAR(20),
                IN p_fecha_programada DATETIME,
                IN p_fecha_inicio DATETIME,
                IN p_fecha_finalizacion DATETIME,
                IN p_duracion_minutos SMALLINT,
                IN p_total_reactivos TINYINT,
                IN p_calificacion DECIMAL(5, 2),
                IN p_verificado_comite TINYINT,
                IN p_resultados_publicados TINYINT,
                IN p_codigo_estado VARCHAR(15)
            )
            BEGIN
                IF p_folio_examen IS NULL OR TRIM(p_folio_examen) = '' THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'El folio de examen es obligatorio.';
                END IF;

                IF EXISTS (SELECT 1 FROM examenes_hechos WHERE folio_examen = p_folio_examen) THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'El folio de examen ya se encuentra registrado.';
                END IF;

                IF NOT EXISTS (
                    SELECT 1 FROM inscripciones WHERE folio_inscripcion = p_folio_inscripcion
                ) THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'La inscripción indicada no existe; no es posible registrar el examen.';
                END IF;

                IF NOT EXISTS (
                    SELECT 1 FROM plantel_oferta_ejes
                    WHERE clave_plantel = p_clave_plantel
                      AND codigo_eje = p_codigo_eje
                      AND codigo_convocatoria = p_codigo_convocatoria
                ) THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'No existe la oferta del plantel para el eje y la convocatoria indicados.';
                END IF;

                IF NOT EXISTS (
                    SELECT 1 FROM alumno_elegibilidad_eje
                    WHERE curp = p_curp
                      AND codigo_eje = p_codigo_eje
                      AND codigo_convocatoria = p_codigo_convocatoria
                ) THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'El alumno no cuenta con elegibilidad para el eje y la convocatoria indicados.';
                END IF;

                IF NOT EXISTS (
                    SELECT 1 FROM alumno_sede_registro
                    WHERE curp = p_curp
                      AND clave_plantel = p_clave_plantel
                      AND codigo_convocatoria = p_codigo_convocatoria
                ) THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'El alumno no cuenta con registro de sede para el plantel y la convocatoria indicados.';
                END IF;

                IF NOT EXISTS (
                    SELECT 1 FROM cat_estados_examen WHERE codigo_estado = p_codigo_estado
                ) THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'El estado de examen indicado no existe.';
                END IF;

                INSERT INTO examenes_hechos (
                    folio_examen, folio_inscripcion, curp, clave_plantel, codigo_eje,
                    codigo_convocatoria, fecha_programada, fecha_inicio, fecha_finalizacion,
                    duracion_minutos, total_reactivos, calificacion_obtenida,
                    verificado_comite, resultados_publicados, codigo_estado
                ) VALUES (
                    p_folio_examen, p_folio_inscripcion, p_curp, p_clave_plantel, p_codigo_eje,
                    p_codigo_convocatoria, p_fecha_programada, p_fecha_inicio, p_fecha_finalizacion,
                    p_duracion_minutos, p_total_reactivos, p_calificacion,
                    COALESCE(p_verificado_comite, 0), COALESCE(p_resultados_publicados, 0), p_codigo_estado
                );

                SELECT * FROM vw_examenes_asignados WHERE folio_examen = p_folio_examen;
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
                'descripcion' => 'Fase 3a 5FN: descomposición de la asignación de examen (oferta, elegibilidad y sede) con FKs compuestas, vista y SP de registro.',
                'fecha_aplicacion' => now(),
                'es_actual' => 1,
            ]
        );
    }
};
