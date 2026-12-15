<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * PLA-046 · Fase F1: planteles participantes por convocatoria, periodos de
 * director, docentes por materia y coordinadores de plantel.
 *
 * Reglas absolutas:
 *  - Sin claves autoincrementales (PK naturales/compuestas).
 *  - Sin tipos ENUM (catálogos normalizados).
 *  - Sin JSON como estructura relacional.
 *  - El histórico nunca se borra: los cierres son lógicos (fecha_fin + estado).
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1. Catálogo de estado de participación del plantel en una convocatoria.
        if (! Schema::hasTable('cat_estados_participacion_plantel')) {
            Schema::create('cat_estados_participacion_plantel', function (Blueprint $table): void {
                $table->string('codigo_estado', 15)->primary();
                $table->string('nombre', 60);
                $table->string('descripcion', 255)->nullable();
                $table->boolean('activo')->default(true);
            });

            DB::table('cat_estados_participacion_plantel')->insert([
                ['codigo_estado' => 'PROP', 'nombre' => 'Propuesto', 'descripcion' => 'Plantel inscrito, pendiente de validación.', 'activo' => 1],
                ['codigo_estado' => 'CONF', 'nombre' => 'Confirmado', 'descripcion' => 'Participación validada por el Comité.', 'activo' => 1],
                ['codigo_estado' => 'RECH', 'nombre' => 'Rechazado', 'descripcion' => 'Solicitud de participación rechazada.', 'activo' => 1],
                ['codigo_estado' => 'BAJA', 'nombre' => 'Baja', 'descripcion' => 'El plantel causó baja de la convocatoria.', 'activo' => 1],
            ]);
        }

        // 2. Estado de cierre de mandato (reemplaza el uso inválido de 'HIST').
        if (! DB::table('cat_estados_historial')->where('codigo_estado', 'CONC')->exists()) {
            DB::table('cat_estados_historial')->insert([
                'codigo_estado' => 'CONC',
                'nombre' => 'Mandato concluido / periodo cerrado',
            ]);
        }

        // 3. Categorías (ejes) convocadas por edición.
        if (! Schema::hasTable('convocatoria_ejes')) {
            Schema::create('convocatoria_ejes', function (Blueprint $table): void {
                $table->string('codigo_convocatoria', 20);
                $table->string('codigo_eje', 20);
                $table->decimal('ponderacion', 5, 2)->nullable();
                $table->unsignedSmallInteger('minimo_reactivos')->nullable();
                $table->boolean('activo')->default(true);

                $table->primary(['codigo_convocatoria', 'codigo_eje']);
                $table->foreign('codigo_convocatoria', 'fk_ce_conv')
                    ->references('codigo_convocatoria')->on('convocatorias');
                $table->foreign('codigo_eje', 'fk_ce_eje')
                    ->references('codigo_eje')->on('cat_ejes_conocimiento');
            });
        }

        // Siembra: todas las convocatorias con todos los ejes activos (idempotente).
        DB::statement(
            'INSERT IGNORE INTO convocatoria_ejes (codigo_convocatoria, codigo_eje, activo)
             SELECT c.codigo_convocatoria, e.codigo_eje, 1
             FROM convocatorias c CROSS JOIN cat_ejes_conocimiento e
             WHERE e.activo = 1'
        );

        // 4. Pivote central: plantel inscrito a una convocatoria.
        if (! Schema::hasTable('convocatoria_planteles_participantes')) {
            Schema::create('convocatoria_planteles_participantes', function (Blueprint $table): void {
                $table->string('codigo_convocatoria', 20);
                $table->string('clave_plantel', 30);
                $table->string('codigo_estado', 15)->default('PROP');
                $table->char('curp_director_responsable', 18)->nullable();
                $table->timestamp('fecha_registro')->useCurrent();
                $table->dateTime('fecha_validacion')->nullable();
                $table->char('curp_valido_por', 18)->nullable();
                $table->string('observaciones', 500)->nullable();

                $table->primary(['codigo_convocatoria', 'clave_plantel'], 'pk_cpp');
                $table->foreign('codigo_convocatoria', 'fk_cpp_conv')
                    ->references('codigo_convocatoria')->on('convocatorias');
                $table->foreign('clave_plantel', 'fk_cpp_plantel')
                    ->references('clave_plantel')->on('planteles_medio_superior');
                $table->foreign('codigo_estado', 'fk_cpp_estado')
                    ->references('codigo_estado')->on('cat_estados_participacion_plantel');
                $table->foreign('curp_director_responsable', 'fk_cpp_director')
                    ->references('curp')->on('directores');
                $table->foreign('curp_valido_por', 'fk_cpp_usuario')
                    ->references('curp')->on('cuentas_acceso');
            });
        }

        // 5. Docentes adscritos a la convocatoria por plantel.
        if (! Schema::hasTable('convocatoria_docentes_plantel')) {
            Schema::create('convocatoria_docentes_plantel', function (Blueprint $table): void {
                $table->string('codigo_convocatoria', 20);
                $table->char('curp_docente', 18);
                $table->string('clave_plantel', 30);
                $table->string('codigo_estado', 10)->default('ACT');
                $table->date('fecha_registro');

                $table->primary(['codigo_convocatoria', 'curp_docente'], 'pk_cdp');
                $table->foreign('codigo_convocatoria', 'fk_cdp_conv')
                    ->references('codigo_convocatoria')->on('convocatorias');
                $table->foreign('curp_docente', 'fk_cdp_doc')
                    ->references('curp')->on('docentes');
                $table->foreign('clave_plantel', 'fk_cdp_plantel')
                    ->references('clave_plantel')->on('planteles_medio_superior');
                $table->foreign('codigo_estado', 'fk_cdp_estado')
                    ->references('codigo_estado')->on('cat_estados_historial');
            });
        }

        // 6. Materias que imparte cada docente en la convocatoria.
        if (! Schema::hasTable('docente_materias')) {
            Schema::create('docente_materias', function (Blueprint $table): void {
                $table->string('codigo_convocatoria', 20);
                $table->char('curp_docente', 18);
                $table->string('codigo_asignatura', 20);
                $table->date('fecha_registro');

                $table->primary(['codigo_convocatoria', 'curp_docente', 'codigo_asignatura'], 'pk_dm');
                $table->foreign(['codigo_convocatoria', 'curp_docente'], 'fk_dm_cdp')
                    ->references(['codigo_convocatoria', 'curp_docente'])->on('convocatoria_docentes_plantel')
                    ->cascadeOnDelete();
                $table->foreign('codigo_asignatura', 'fk_dm_asignatura')
                    ->references('codigo_asignatura')->on('asignaturas');
            });
        }

        // 7. Coordinadores del plantel EMS con periodos históricos.
        if (! Schema::hasTable('plantel_coordinadores')) {
            Schema::create('plantel_coordinadores', function (Blueprint $table): void {
                $table->string('clave_plantel', 30);
                $table->char('curp_coordinador', 18);
                $table->date('fecha_inicio');
                $table->date('fecha_fin')->nullable();
                $table->string('codigo_estado', 10)->default('ACT');
                $table->string('oficio_designacion', 100)->nullable();

                $table->primary(['clave_plantel', 'curp_coordinador', 'fecha_inicio'], 'pk_pc');
                $table->foreign('clave_plantel', 'fk_pc_plantel')
                    ->references('clave_plantel')->on('planteles_medio_superior');
                $table->foreign('curp_coordinador', 'fk_pc_persona')
                    ->references('curp')->on('personas');
                $table->foreign('codigo_estado', 'fk_pc_estado')
                    ->references('codigo_estado')->on('cat_estados_historial');
            });
        }
        $this->agregarColumnaVigente('plantel_coordinadores', 'curp_coordinador', 'vigente_pc');
        $this->agregarIndiceUnico('plantel_coordinadores', 'uk_pc_coord_vigente', ['curp_coordinador', 'vigente_pc']);

        // 8. Número de control emitido por el plantel (historial + auditoría).
        if (! Schema::hasTable('historial_alumnos_plantel')) {
            throw new RuntimeException('Falta la tabla historial_alumnos_plantel.');
        }
        foreach (['numero_control_ems', 'curp_asigno_numero'] as $columna) {
            if (! Schema::hasColumn('historial_alumnos_plantel', $columna)) {
                Schema::table('historial_alumnos_plantel', function (Blueprint $table) use ($columna): void {
                    if ($columna === 'numero_control_ems') {
                        $table->string('numero_control_ems', 50)->nullable();
                    } else {
                        $table->char('curp_asigno_numero', 18)->nullable();
                    }
                });
            }
        }
        if (! Schema::hasColumn('historial_alumnos_plantel', 'fecha_asignacion_numero')) {
            Schema::table('historial_alumnos_plantel', function (Blueprint $table): void {
                $table->dateTime('fecha_asignacion_numero')->nullable();
            });
        }
        $this->agregarIndiceUnico('historial_alumnos_plantel', 'uk_hap_plantel_numero', ['clave_plantel', 'numero_control_ems']);

        // 9. Verificación de datos del plantel.
        foreach (['fecha_verificacion_datos' => 'dateTime', 'curp_verifico_datos' => 'char18'] as $columna => $tipo) {
            if (! Schema::hasColumn('planteles_configuracion', $columna)) {
                Schema::table('planteles_configuracion', function (Blueprint $table) use ($columna, $tipo): void {
                    $tipo === 'dateTime'
                        ? $table->dateTime($columna)->nullable()
                        : $table->char($columna, 18)->nullable();
                });
            }
        }

        // 10. Saneamiento de directores y regla de exclusividad vigente.
        $this->cerrarDirectoresDuplicados();
        $this->agregarColumnaVigente('historial_directores_plantel', 'clave_plantel', 'vigente_hdp');
        $this->agregarIndiceUnico('historial_directores_plantel', 'uk_hdp_plantel_vigente', ['clave_plantel', 'vigente_hdp']);
        $this->agregarIndiceUnico('historial_directores_plantel', 'uk_hdp_director_vigente', ['curp', 'vigente_hdp']);

        // 11. Saneamiento de docentes y exclusividad vigente.
        $this->cerrarDocentesDuplicados();
        $this->agregarColumnaVigente('historial_docentes_plantel', 'curp', 'vigente_hdcp');
        $this->agregarIndiceUnico('historial_docentes_plantel', 'uk_hdcp_docente_vigente', ['curp', 'vigente_hdcp']);

        // 12. Vista del coordinador con número de control.
        $this->recrearVistaCoordinador();
    }

    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS vw_alumnos_coordinador_plantel');
        DB::statement('CREATE VIEW vw_alumnos_coordinador_plantel AS
            SELECT i.folio_inscripcion, i.folio_participante_evento, i.curp_alumno,
                   TRIM(CONCAT(p.nombre, " ", p.primer_apellido, " ", COALESCE(p.segundo_apellido, ""))) AS nombre_completo,
                   p.nombre, p.primer_apellido, p.segundo_apellido, p.correo_electronico, p.telefono,
                   p.codigo_genero, p.fecha_nacimiento,
                   pl.clave_plantel, pl.nombre AS nombre_plantel, pl.municipio AS municipio_plantel,
                   pl.entidad AS estado_plantel, pl.codigo_subsistema,
                   i.codigo_convocatoria, c.nombre AS nombre_convocatoria, i.fecha_inscripcion,
                   i.codigo_estado AS estado_inscripcion, a.semestre, a.promedio_general,
                   (SELECT GROUP_CONCAT(ie.codigo_eje SEPARATOR ", ") FROM inscripciones_ejes ie WHERE ie.folio_inscripcion = i.folio_inscripcion) AS ejes_inscritos
            FROM inscripciones i
            JOIN alumnos a ON i.curp_alumno = a.curp
            JOIN personas p ON a.curp = p.curp
            JOIN planteles_medio_superior pl ON i.clave_plantel = pl.clave_plantel
            JOIN convocatorias c ON i.codigo_convocatoria = c.codigo_convocatoria');

        foreach ([
            'historial_docentes_plantel' => ['uk_hdcp_docente_vigente', 'vigente_hdcp'],
            'historial_directores_plantel' => ['uk_hdp_plantel_vigente', 'uk_hdp_director_vigente', 'vigente_hdp'],
            'plantel_coordinadores' => ['uk_pc_coord_vigente', 'vigente_pc'],
        ] as $tabla => $objetos) {
            foreach ($objetos as $objeto) {
                $this->soltarIndiceOColumna($tabla, $objeto);
            }
        }

        Schema::dropIfExists('docente_materias');
        Schema::dropIfExists('convocatoria_docentes_plantel');
        Schema::dropIfExists('convocatoria_planteles_participantes');
        Schema::dropIfExists('convocatoria_ejes');
        Schema::dropIfExists('plantel_coordinadores');
        Schema::dropIfExists('cat_estados_participacion_plantel');
        DB::table('cat_estados_historial')->where('codigo_estado', 'CONC')->delete();
    }

    private function agregarColumnaVigente(string $tabla, string $columnaLlave, string $nombreGenerada): void
    {
        if (Schema::hasColumn($tabla, $nombreGenerada)) {
            return;
        }

        DB::statement(sprintf(
            'ALTER TABLE `%s` ADD COLUMN `%s` CHAR(1) AS (IF(`codigo_estado` = "ACT", "S", NULL)) PERSISTENT',
            $tabla,
            $nombreGenerada
        ));
    }

    /**
     * @param  array<int, string>  $columnas
     */
    private function agregarIndiceUnico(string $tabla, string $nombre, array $columnas): void
    {
        $existente = DB::selectOne(
            'SELECT COUNT(*) AS total FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?',
            [$tabla, $nombre]
        );
        if ((int) ($existente->total ?? 0) > 0) {
            return;
        }

        $lista = implode('`, `', $columnas);
        DB::statement(sprintf('ALTER TABLE `%s` ADD UNIQUE KEY `%s` (`%s`)', $tabla, $nombre, $lista));
    }

    private function soltarIndiceOColumna(string $tabla, string $nombre): void
    {
        $indice = DB::selectOne(
            'SELECT COUNT(*) AS total FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?',
            [$tabla, $nombre]
        );
        if ((int) ($indice->total ?? 0) > 0) {
            DB::statement(sprintf('ALTER TABLE `%s` DROP INDEX `%s`', $tabla, $nombre));

            return;
        }
        if (Schema::hasColumn($tabla, $nombre)) {
            DB::statement(sprintf('ALTER TABLE `%s` DROP COLUMN `%s`', $tabla, $nombre));
        }
    }

    private function cerrarDirectoresDuplicados(): void
    {
        // Cierra todos los periodos ACT que no sean el elegido por plantel
        // (prioriza planteles_configuracion.curp_director_actual, luego el más antiguo).
        DB::statement(
            'UPDATE historial_directores_plantel h
             JOIN (
                SELECT h2.curp, h2.clave_plantel, h2.fecha_inicio,
                       ROW_NUMBER() OVER (
                         PARTITION BY h2.clave_plantel
                         ORDER BY (h2.curp = COALESCE(cfg.curp_director_actual, "")) DESC, h2.fecha_inicio ASC, h2.curp ASC
                       ) AS rn
                FROM historial_directores_plantel h2
                LEFT JOIN planteles_configuracion cfg ON cfg.clave_plantel = h2.clave_plantel
                WHERE h2.codigo_estado = "ACT"
             ) d ON d.curp = h.curp AND d.clave_plantel = h.clave_plantel
                  AND d.fecha_inicio = h.fecha_inicio
             SET h.codigo_estado = "CONC",
                 h.fecha_fin = COALESCE(h.fecha_fin, CURDATE())
             WHERE d.rn > 1'
        );

        // Cierra periodos ACT de una misma persona en más de un plantel (conserva el más reciente).
        DB::statement(
            'UPDATE historial_directores_plantel h
             JOIN (
                SELECT curp, clave_plantel, fecha_inicio,
                       ROW_NUMBER() OVER (PARTITION BY curp ORDER BY fecha_inicio DESC, clave_plantel ASC) AS rn
                FROM historial_directores_plantel
                WHERE codigo_estado = "ACT"
             ) d ON d.curp = h.curp AND d.clave_plantel = h.clave_plantel AND d.fecha_inicio = h.fecha_inicio
             SET h.codigo_estado = "CONC",
                 h.fecha_fin = COALESCE(h.fecha_fin, CURDATE())
             WHERE d.rn > 1'
        );
    }

    private function cerrarDocentesDuplicados(): void
    {
        DB::statement(
            'UPDATE historial_docentes_plantel h
             JOIN (
                SELECT curp, clave_plantel, fecha_inicio,
                       ROW_NUMBER() OVER (PARTITION BY curp ORDER BY fecha_inicio DESC, clave_plantel ASC) AS rn
                FROM historial_docentes_plantel
                WHERE codigo_estado = "ACT"
             ) d ON d.curp = h.curp AND d.clave_plantel = h.clave_plantel AND d.fecha_inicio = h.fecha_inicio
             SET h.codigo_estado = "CONC",
                 h.fecha_fin = COALESCE(h.fecha_fin, CURDATE())
             WHERE d.rn > 1'
        );
    }

    private function recrearVistaCoordinador(): void
    {
        DB::statement('DROP VIEW IF EXISTS vw_alumnos_coordinador_plantel');
        DB::statement(
            'CREATE VIEW vw_alumnos_coordinador_plantel AS
             SELECT i.folio_inscripcion,
                    i.folio_participante_evento,
                    i.curp_alumno,
                    TRIM(CONCAT(p.nombre, " ", p.primer_apellido, " ", COALESCE(p.segundo_apellido, ""))) AS nombre_completo,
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
                    COALESCE(h.numero_control_ems, a.numero_control_ems) AS numero_control_ems,
                    (SELECT MAX(h2.numero_control_ems) FROM historial_alumnos_plantel h2
                      WHERE h2.curp = i.curp_alumno AND h2.clave_plantel = i.clave_plantel) AS numero_control_historial,
                    (SELECT GROUP_CONCAT(ie.codigo_eje SEPARATOR ", ")
                       FROM inscripciones_ejes ie WHERE ie.folio_inscripcion = i.folio_inscripcion) AS ejes_inscritos
             FROM inscripciones i
             JOIN alumnos a ON i.curp_alumno = a.curp
             JOIN personas p ON a.curp = p.curp
             JOIN planteles_medio_superior pl ON i.clave_plantel = pl.clave_plantel
             JOIN convocatorias c ON i.codigo_convocatoria = c.codigo_convocatoria
             LEFT JOIN historial_alumnos_plantel h
                    ON h.curp = i.curp_alumno AND h.clave_plantel = i.clave_plantel AND h.fecha_fin IS NULL'
        );
    }
};
