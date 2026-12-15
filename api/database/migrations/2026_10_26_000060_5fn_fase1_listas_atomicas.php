<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * PLA-059 · Fase 1 de normalización 5FN: atomicidad de listas y versionado.
 *
 * Reglas absolutas respetadas:
 *  - SIN claves autoincrementales (PK naturales/compuestas).
 *  - SIN tipos ENUM (catálogos normalizados: cat_modulos, cat_disciplinas).
 *  - SIN JSON como estructura relacional: las listas CSV se descomponen en
 *    filas hijas (`usuario_secciones_estado`, `track_disciplinas`).
 *  - Acceso a preferencias y tracks por vistas/procedimientos almacenados.
 */
return new class extends Migration
{
    /** Versión de esquema que introduce esta migración. */
    private const VERSION_ESQUEMA = '5FN-1.0';

    /**
     * Módulos válidos de la plataforma (mismos que valida PreferenciaUsuarioController).
     *
     * @var array<int, string>
     */
    private array $modulos = [
        'dashboard', 'convocatoria', 'bases-oficiales', 'cronograma', 'comunicados',
        'registro', 'planteles', 'directorio-ems', 'coordinadores', 'estudiantes', 'mis-alumnos',
        'examenes', 'eval-examenes', 'horarios', 'simulacros', 'mis-simulacros', 'aplicacion-fase1', 'mi-sala-examen',
        'resultados', 'mis-resultados', 'resultados-fase1', 'finalistas', 'rankings',
        'psicometrico-vocacional', 'mi-iq-vocacional', 'iq-vocacional-alumnos', 'docentes-plantel', 'tipos-usuario',
        'cobertura-ems', 'cobertura-convenios', 'metricas-planeacion', 'aprobacion-resultados',
        'reactivos', 'banco-reactivos', 'eval-reactivos', 'reactivos-criticos', 'reporte-pedagogico',
        'innovatec', 'proyectos', 'evaluacion-proyectos', 'feria-presencial',
        'reportes', 'participacion', 'conversion', 'subsistemas',
        'administracion', 'usuarios', 'roles', 'auditoria', 'configuracion',
        'perfil', 'soporte', 'perfil-institucional',
    ];

    public function up(): void
    {
        $this->crearVersionado();
        $this->crearCatalogoModulos();
        $this->crearSeccionesUsuario();
        $this->crearCatalogosDisciplinas();
        $this->recrearVistasPreferencias();
        $this->recrearProcedimientosPreferencias();
        $this->crearVistasYProcedimientosTracks();
        $this->backfillSecciones();
        $this->backfillDisciplinas();
        $this->eliminarColumnasCsv();
        $this->registrarVersion();
    }

    public function down(): void
    {
        // 1. Restaurar columnas CSV (antes de borrar las tablas hijas).
        if (! Schema::hasColumn('preferencias_usuario', 'secciones_abiertas')) {
            Schema::table('preferencias_usuario', function (Blueprint $table): void {
                $table->string('secciones_abiertas', 255)->nullable()
                    ->comment('Lista CSV de acordeones abiertos')
                    ->after('codigo_estilo_avatar');
            });
        }

        if (! Schema::hasColumn('tracks_convocatoria', 'disciplinas')) {
            Schema::table('tracks_convocatoria', function (Blueprint $table): void {
                $table->text('disciplinas')->nullable()->after('carrera_alineada');
            });
        }

        // 2. Volver a poblar las columnas CSV desde las tablas hijas.
        if (Schema::hasTable('usuario_secciones_estado')) {
            DB::statement(
                'UPDATE preferencias_usuario p
                 JOIN (
                    SELECT curp, GROUP_CONCAT(codigo_modulo ORDER BY codigo_modulo SEPARATOR ",") AS csv
                    FROM usuario_secciones_estado
                    WHERE estado_expandido = 1
                    GROUP BY curp
                 ) h ON h.curp = p.curp
                 SET p.secciones_abiertas = h.csv'
            );
        }

        if (Schema::hasTable('track_disciplinas') && Schema::hasTable('cat_disciplinas')) {
            DB::statement(
                'UPDATE tracks_convocatoria t
                 JOIN (
                    SELECT td.codigo_track, GROUP_CONCAT(d.nombre ORDER BY d.nombre SEPARATOR ", ") AS csv
                    FROM track_disciplinas td
                    JOIN cat_disciplinas d ON d.codigo_disciplina = td.codigo_disciplina
                    GROUP BY td.codigo_track
                 ) h ON h.codigo_track = t.codigo_track
                 SET t.disciplinas = h.csv'
            );
        }

        // 3. Restaurar vistas y procedimientos previos a la fase 5FN.
        $this->restaurarVistasPrevias();
        $this->restaurarProcedimientosPrevios();

        // 4. Eliminar la capa atómica.
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_obtener_track_disciplinas');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_guardar_track_disciplinas');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_obtener_secciones_usuario');
        DB::statement('DROP VIEW IF EXISTS vw_tracks_disciplinas');
        DB::statement('DROP VIEW IF EXISTS vw_preferencias_usuario');

        Schema::dropIfExists('track_disciplinas');
        Schema::dropIfExists('cat_disciplinas');
        Schema::dropIfExists('usuario_secciones_estado');
        Schema::dropIfExists('cat_modulos');

        DB::table('esquema_versiones')->where('codigo_version', self::VERSION_ESQUEMA)->delete();
        Schema::dropIfExists('esquema_versiones');
    }

    // =========================================================================
    // 1. Versionado de esquema
    // =========================================================================

    private function crearVersionado(): void
    {
        if (Schema::hasTable('esquema_versiones')) {
            return;
        }

        Schema::create('esquema_versiones', function (Blueprint $table): void {
            $table->string('codigo_version', 20)->primary();
            $table->string('descripcion', 255);
            $table->dateTime('fecha_aplicacion')->useCurrent();
            $table->unsignedTinyInteger('es_actual')->default(0);
        });
    }

    private function registrarVersion(): void
    {
        DB::table('esquema_versiones')->update(['es_actual' => 0]);

        DB::table('esquema_versiones')->updateOrInsert(
            ['codigo_version' => self::VERSION_ESQUEMA],
            [
                'descripcion' => 'Fase 1 5FN: listas atómicas de preferencias y disciplinas de tracks, vistas y procedimientos con acceso exclusivo.',
                'fecha_aplicacion' => now(),
                'es_actual' => 1,
            ]
        );
    }

    // =========================================================================
    // 2. Catálogo de módulos
    // =========================================================================

    private function crearCatalogoModulos(): void
    {
        if (! Schema::hasTable('cat_modulos')) {
            Schema::create('cat_modulos', function (Blueprint $table): void {
                $table->string('codigo_modulo', 60)->primary();
                $table->string('nombre', 150);
                $table->unsignedTinyInteger('activo')->default(1);
            });
        }

        $filas = [];
        foreach ($this->modulos as $codigo) {
            $filas[] = [
                'codigo_modulo' => $codigo,
                'nombre' => mb_convert_case(str_replace('-', ' ', $codigo), MB_CASE_TITLE, 'UTF-8'),
                'activo' => 1,
            ];
        }

        DB::table('cat_modulos')->insertOrIgnore($filas);
    }

    // =========================================================================
    // 3. Estado atómico de secciones (acordeones) por usuario
    // =========================================================================

    private function crearSeccionesUsuario(): void
    {
        if (! Schema::hasTable('usuario_secciones_estado')) {
            Schema::create('usuario_secciones_estado', function (Blueprint $table): void {
                $table->char('curp', 18);
                $table->string('codigo_modulo', 60);
                $table->unsignedTinyInteger('estado_expandido')->default(1);
                $table->dateTime('fecha_interaccion')->useCurrent();

                $table->primary(['curp', 'codigo_modulo'], 'pk_use');
                $table->index('curp', 'idx_use_curp');

                $table->foreign('curp', 'fk_use_persona')
                    ->references('curp')->on('personas')
                    ->cascadeOnUpdate()
                    ->cascadeOnDelete();

                $table->foreign('codigo_modulo', 'fk_use_modulo')
                    ->references('codigo_modulo')->on('cat_modulos')
                    ->cascadeOnUpdate()
                    ->cascadeOnDelete();
            });
        }
    }

    // =========================================================================
    // 4. Catálogos de disciplinas y relación atómica track-disciplina
    // =========================================================================

    private function crearCatalogosDisciplinas(): void
    {
        if (! Schema::hasTable('cat_disciplinas')) {
            Schema::create('cat_disciplinas', function (Blueprint $table): void {
                $table->string('codigo_disciplina', 30)->primary();
                $table->string('nombre', 120);
                $table->unsignedTinyInteger('activo')->default(1);
            });
        }

        if (! Schema::hasTable('track_disciplinas')) {
            Schema::create('track_disciplinas', function (Blueprint $table): void {
                $table->string('codigo_track', 30);
                $table->string('codigo_disciplina', 30);
                $table->unsignedTinyInteger('es_obligatoria')->default(1);

                $table->primary(['codigo_track', 'codigo_disciplina'], 'pk_td');

                $table->foreign('codigo_track', 'fk_td_track')
                    ->references('codigo_track')->on('tracks_convocatoria')
                    ->cascadeOnUpdate()
                    ->cascadeOnDelete();

                $table->foreign('codigo_disciplina', 'fk_td_disciplina')
                    ->references('codigo_disciplina')->on('cat_disciplinas')
                    ->cascadeOnUpdate()
                    ->cascadeOnDelete();
            });
        }
    }

    // =========================================================================
    // 5. Vistas de preferencias (lectura compat 5FN)
    // =========================================================================

    private function recrearVistasPreferencias(): void
    {
        DB::statement("
            CREATE OR REPLACE VIEW vw_preferencias_usuario AS
            SELECT
                p.curp,
                p.codigo_modo_tema,
                p.sidebar_colapsado,
                p.codigo_estilo_avatar,
                p.ultimo_modulo,
                p.fecha_creacion,
                p.fecha_actualizacion,
                GROUP_CONCAT(use_sec.codigo_modulo ORDER BY use_sec.codigo_modulo SEPARATOR ',') AS secciones_abiertas
            FROM preferencias_usuario p
            LEFT JOIN usuario_secciones_estado use_sec
                   ON use_sec.curp = p.curp
                  AND use_sec.estado_expandido = 1
            GROUP BY
                p.curp,
                p.codigo_modo_tema,
                p.sidebar_colapsado,
                p.codigo_estilo_avatar,
                p.ultimo_modulo,
                p.fecha_creacion,
                p.fecha_actualizacion
        ");

        DB::statement("
            CREATE OR REPLACE VIEW vw_preferencias_usuario_detalle AS
            SELECT
                p.curp,
                per.nombre,
                per.primer_apellido,
                per.segundo_apellido,
                TRIM(CONCAT(COALESCE(per.nombre, ''), ' ', COALESCE(per.primer_apellido, ''), ' ', COALESCE(per.segundo_apellido, ''))) AS nombre_completo,
                per.codigo_genero,
                g.nombre AS genero_nombre,
                ca.correo_acceso,
                ca.codigo_rol,
                r.nombre AS nombre_rol,
                ca.avatar_url,
                p.codigo_modo_tema,
                cmt.nombre_modo AS modo_tema_nombre,
                p.sidebar_colapsado,
                p.codigo_estilo_avatar,
                cea.nombre_estilo AS estilo_avatar_nombre,
                p.secciones_abiertas,
                p.ultimo_modulo,
                p.fecha_creacion,
                p.fecha_actualizacion
            FROM vw_preferencias_usuario p
            JOIN cuentas_acceso ca ON p.curp = ca.curp
            LEFT JOIN personas per ON p.curp = per.curp
            LEFT JOIN generos g ON per.codigo_genero = g.codigo_genero
            LEFT JOIN roles r ON ca.codigo_rol = r.codigo_rol
            LEFT JOIN cat_modos_tema cmt ON p.codigo_modo_tema = cmt.codigo_modo_tema
            LEFT JOIN cat_estilos_avatar cea ON p.codigo_estilo_avatar = cea.codigo_estilo_avatar
        ");

        DB::statement("
            CREATE OR REPLACE VIEW user_preferences AS
            SELECT
                curp AS id,
                curp AS user_id,
                codigo_modo_tema AS theme_mode,
                sidebar_colapsado AS sidebar_collapsed,
                codigo_estilo_avatar AS avatar_style,
                secciones_abiertas AS open_sections,
                ultimo_modulo AS last_module,
                fecha_creacion AS created_at,
                fecha_actualizacion AS updated_at
            FROM vw_preferencias_usuario
        ");
    }

    // =========================================================================
    // 6. Procedimientos de preferencias (escritura/lectura exclusiva)
    // =========================================================================

    private function recrearProcedimientosPreferencias(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_guardar_preferencias_usuario');
        DB::unprepared("
            CREATE PROCEDURE sp_guardar_preferencias_usuario(
                IN p_curp CHAR(18),
                IN p_modo_tema VARCHAR(10),
                IN p_sidebar_colapsado TINYINT(1),
                IN p_secciones VARCHAR(255),
                IN p_ultimo_modulo VARCHAR(60)
            )
            BEGIN
                DECLARE v_tema VARCHAR(10);
                DECLARE v_colapsado TINYINT(1);
                DECLARE v_modulo VARCHAR(60);
                DECLARE v_resto VARCHAR(255);
                DECLARE v_token VARCHAR(60);
                DECLARE v_pos INT;

                SET v_tema = COALESCE(p_modo_tema, 'system');
                SET v_colapsado = COALESCE(p_sidebar_colapsado, 0);
                SET v_modulo = COALESCE(p_ultimo_modulo, 'dashboard');

                IF NOT EXISTS (SELECT 1 FROM cat_modos_tema WHERE codigo_modo_tema = v_tema) THEN
                    SET v_tema = 'system';
                END IF;

                IF NOT EXISTS (SELECT 1 FROM cuentas_acceso WHERE curp = p_curp) THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'La CURP indicada no existe en cuentas de acceso.';
                END IF;

                INSERT INTO preferencias_usuario (
                    curp, codigo_modo_tema, sidebar_colapsado, ultimo_modulo, fecha_actualizacion
                ) VALUES (
                    p_curp, v_tema, v_colapsado, v_modulo, NOW()
                )
                ON DUPLICATE KEY UPDATE
                    codigo_modo_tema = VALUES(codigo_modo_tema),
                    sidebar_colapsado = VALUES(sidebar_colapsado),
                    ultimo_modulo = VALUES(ultimo_modulo),
                    fecha_actualizacion = NOW();

                -- Reemplazo atómico de las filas hijas a partir del CSV recibido.
                DELETE FROM usuario_secciones_estado WHERE curp = p_curp;

                SET v_resto = TRIM(COALESCE(p_secciones, ''));
                WHILE v_resto <> '' DO
                    SET v_pos = LOCATE(',', v_resto);
                    IF v_pos = 0 THEN
                        SET v_token = TRIM(v_resto);
                        SET v_resto = '';
                    ELSE
                        SET v_token = TRIM(LEFT(v_resto, v_pos - 1));
                        SET v_resto = TRIM(SUBSTRING(v_resto, v_pos + 1));
                    END IF;

                    IF v_token <> '' AND EXISTS (SELECT 1 FROM cat_modulos WHERE codigo_modulo = v_token AND activo = 1) THEN
                        INSERT INTO usuario_secciones_estado (curp, codigo_modulo, estado_expandido, fecha_interaccion)
                        VALUES (p_curp, v_token, 1, NOW())
                        ON DUPLICATE KEY UPDATE
                            estado_expandido = 1,
                            fecha_interaccion = NOW();
                    END IF;
                END WHILE;

                SELECT * FROM vw_preferencias_usuario_detalle WHERE curp = p_curp;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_obtener_preferencias_usuario');
        DB::unprepared("
            CREATE PROCEDURE sp_obtener_preferencias_usuario(
                IN p_curp CHAR(18)
            )
            BEGIN
                IF NOT EXISTS (SELECT 1 FROM preferencias_usuario WHERE curp = p_curp) THEN
                    IF EXISTS (SELECT 1 FROM cuentas_acceso WHERE curp = p_curp) THEN
                        INSERT IGNORE INTO preferencias_usuario (
                            curp, codigo_modo_tema, sidebar_colapsado, codigo_estilo_avatar, ultimo_modulo
                        ) VALUES (
                            p_curp, 'system', 0, 'auto', 'dashboard'
                        );
                    END IF;
                END IF;

                SELECT * FROM vw_preferencias_usuario_detalle WHERE curp = p_curp;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_obtener_secciones_usuario');
        DB::unprepared("
            CREATE PROCEDURE sp_obtener_secciones_usuario(
                IN p_curp CHAR(18)
            )
            BEGIN
                SELECT
                    use_sec.codigo_modulo,
                    m.nombre AS nombre_modulo,
                    use_sec.estado_expandido,
                    use_sec.fecha_interaccion
                FROM usuario_secciones_estado use_sec
                JOIN cat_modulos m ON m.codigo_modulo = use_sec.codigo_modulo
                WHERE use_sec.curp = p_curp
                ORDER BY use_sec.codigo_modulo;
            END
        ");
    }

    // =========================================================================
    // 7. Vistas y procedimientos de tracks/disciplinas
    // =========================================================================

    private function crearVistasYProcedimientosTracks(): void
    {
        DB::statement("
            CREATE OR REPLACE VIEW vw_tracks_disciplinas AS
            SELECT
                t.codigo_track,
                t.codigo_convocatoria,
                t.nombre AS nombre_track,
                d.codigo_disciplina,
                d.nombre AS nombre_disciplina,
                d.activo AS disciplina_activa,
                td.es_obligatoria
            FROM track_disciplinas td
            JOIN tracks_convocatoria t ON t.codigo_track = td.codigo_track
            JOIN cat_disciplinas d ON d.codigo_disciplina = td.codigo_disciplina
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_guardar_track_disciplinas');
        DB::unprepared("
            CREATE PROCEDURE sp_guardar_track_disciplinas(
                IN p_codigo_track VARCHAR(30),
                IN p_disciplinas VARCHAR(1000)
            )
            BEGIN
                DECLARE v_resto VARCHAR(1000);
                DECLARE v_token VARCHAR(120);
                DECLARE v_codigo VARCHAR(30);
                DECLARE v_pos INT;

                IF NOT EXISTS (SELECT 1 FROM tracks_convocatoria WHERE codigo_track = p_codigo_track) THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'El track indicado no existe.';
                END IF;

                DELETE FROM track_disciplinas WHERE codigo_track = p_codigo_track;

                SET v_resto = TRIM(COALESCE(p_disciplinas, ''));
                WHILE v_resto <> '' DO
                    SET v_pos = LOCATE(',', v_resto);
                    IF v_pos = 0 THEN
                        SET v_token = TRIM(v_resto);
                        SET v_resto = '';
                    ELSE
                        SET v_token = TRIM(LEFT(v_resto, v_pos - 1));
                        SET v_resto = TRIM(SUBSTRING(v_resto, v_pos + 1));
                    END IF;

                    IF v_token <> '' THEN
                        SET v_codigo = UPPER(v_token);
                        SET v_codigo = REPLACE(v_codigo, 'Á', 'A');
                        SET v_codigo = REPLACE(v_codigo, 'É', 'E');
                        SET v_codigo = REPLACE(v_codigo, 'Í', 'I');
                        SET v_codigo = REPLACE(v_codigo, 'Ó', 'O');
                        SET v_codigo = REPLACE(v_codigo, 'Ú', 'U');
                        SET v_codigo = REPLACE(v_codigo, 'Ü', 'U');
                        SET v_codigo = REPLACE(v_codigo, 'Ñ', 'N');
                        SET v_codigo = REGEXP_REPLACE(v_codigo, '[^A-Z0-9]+', '_');
                        SET v_codigo = TRIM(BOTH '_' FROM v_codigo);

                        IF v_codigo <> '' THEN
                            IF CHAR_LENGTH(v_codigo) > 30 THEN
                                SET v_codigo = LEFT(v_codigo, 30);
                            END IF;

                            INSERT INTO cat_disciplinas (codigo_disciplina, nombre, activo)
                            VALUES (v_codigo, v_token, 1)
                            ON DUPLICATE KEY UPDATE nombre = VALUES(nombre), activo = 1;

                            INSERT INTO track_disciplinas (codigo_track, codigo_disciplina, es_obligatoria)
                            VALUES (p_codigo_track, v_codigo, 1)
                            ON DUPLICATE KEY UPDATE es_obligatoria = 1;
                        END IF;
                    END IF;
                END WHILE;

                SELECT * FROM vw_tracks_disciplinas WHERE codigo_track = p_codigo_track ORDER BY nombre_disciplina;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_obtener_track_disciplinas');
        DB::unprepared("
            CREATE PROCEDURE sp_obtener_track_disciplinas(
                IN p_codigo_track VARCHAR(30)
            )
            BEGIN
                SELECT codigo_disciplina, nombre_disciplina, es_obligatoria
                FROM vw_tracks_disciplinas
                WHERE codigo_track = p_codigo_track
                ORDER BY nombre_disciplina;
            END
        ");
    }

    // =========================================================================
    // 8. Backfill y eliminación de columnas CSV
    // =========================================================================

    private function backfillSecciones(): void
    {
        if (! Schema::hasColumn('preferencias_usuario', 'secciones_abiertas')) {
            return;
        }

        $modulosValidos = DB::table('cat_modulos')->pluck('codigo_modulo')->all();
        $modulosValidos = array_flip($modulosValidos);

        $preferencias = DB::table('preferencias_usuario')
            ->whereNotNull('secciones_abiertas')
            ->where('secciones_abiertas', '<>', '')
            ->get(['curp', 'secciones_abiertas', 'fecha_actualizacion']);

        foreach ($preferencias as $preferencia) {
            $vistos = [];
            foreach (explode(',', (string) $preferencia->secciones_abiertas) as $token) {
                $codigo = trim($token);
                if ($codigo === '' || isset($vistos[$codigo]) || ! isset($modulosValidos[$codigo])) {
                    continue;
                }
                $vistos[$codigo] = true;

                DB::table('usuario_secciones_estado')->insertOrIgnore([
                    'curp' => $preferencia->curp,
                    'codigo_modulo' => $codigo,
                    'estado_expandido' => 1,
                    'fecha_interaccion' => $preferencia->fecha_actualizacion ?? now(),
                ]);
            }
        }
    }

    private function backfillDisciplinas(): void
    {
        if (! Schema::hasColumn('tracks_convocatoria', 'disciplinas')) {
            return;
        }

        $tracks = DB::table('tracks_convocatoria')
            ->whereNotNull('disciplinas')
            ->where('disciplinas', '<>', '')
            ->get(['codigo_track', 'disciplinas']);

        foreach ($tracks as $track) {
            DB::statement('CALL sp_guardar_track_disciplinas(?, ?)', [
                $track->codigo_track,
                $track->disciplinas,
            ]);
        }
    }

    private function eliminarColumnasCsv(): void
    {
        if (Schema::hasColumn('preferencias_usuario', 'secciones_abiertas')) {
            Schema::table('preferencias_usuario', function (Blueprint $table): void {
                $table->dropColumn('secciones_abiertas');
            });
        }

        if (Schema::hasColumn('tracks_convocatoria', 'disciplinas')) {
            Schema::table('tracks_convocatoria', function (Blueprint $table): void {
                $table->dropColumn('disciplinas');
            });
        }
    }

    // =========================================================================
    // 9. Restauración para rollback (down)
    // =========================================================================

    private function restaurarVistasPrevias(): void
    {
        DB::statement("
            CREATE OR REPLACE VIEW user_preferences AS
            SELECT
                curp AS id,
                curp AS user_id,
                codigo_modo_tema AS theme_mode,
                sidebar_colapsado AS sidebar_collapsed,
                codigo_estilo_avatar AS avatar_style,
                secciones_abiertas AS open_sections,
                ultimo_modulo AS last_module,
                fecha_creacion AS created_at,
                fecha_actualizacion AS updated_at
            FROM preferencias_usuario
        ");

        DB::statement("
            CREATE OR REPLACE VIEW vw_preferencias_usuario_detalle AS
            SELECT
                p.curp,
                per.nombre,
                per.primer_apellido,
                per.segundo_apellido,
                TRIM(CONCAT(COALESCE(per.nombre, ''), ' ', COALESCE(per.primer_apellido, ''), ' ', COALESCE(per.segundo_apellido, ''))) AS nombre_completo,
                per.codigo_genero,
                g.nombre AS genero_nombre,
                ca.correo_acceso,
                ca.codigo_rol,
                r.nombre AS nombre_rol,
                ca.avatar_url,
                p.codigo_modo_tema,
                cmt.nombre_modo AS modo_tema_nombre,
                p.sidebar_colapsado,
                p.codigo_estilo_avatar,
                cea.nombre_estilo AS estilo_avatar_nombre,
                p.secciones_abiertas,
                p.ultimo_modulo,
                p.fecha_creacion,
                p.fecha_actualizacion
            FROM preferencias_usuario p
            JOIN cuentas_acceso ca ON p.curp = ca.curp
            LEFT JOIN personas per ON p.curp = per.curp
            LEFT JOIN generos g ON per.codigo_genero = g.codigo_genero
            LEFT JOIN roles r ON ca.codigo_rol = r.codigo_rol
            LEFT JOIN cat_modos_tema cmt ON p.codigo_modo_tema = cmt.codigo_modo_tema
            LEFT JOIN cat_estilos_avatar cea ON p.codigo_estilo_avatar = cea.codigo_estilo_avatar
        ");
    }

    private function restaurarProcedimientosPrevios(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_guardar_preferencias_usuario');
        DB::unprepared("
            CREATE PROCEDURE sp_guardar_preferencias_usuario(
                IN p_curp CHAR(18),
                IN p_modo_tema VARCHAR(10),
                IN p_sidebar_colapsado TINYINT(1),
                IN p_secciones VARCHAR(255),
                IN p_ultimo_modulo VARCHAR(60)
            )
            BEGIN
                DECLARE v_tema VARCHAR(10);
                DECLARE v_colapsado TINYINT(1);
                DECLARE v_modulo VARCHAR(60);

                SET v_tema = COALESCE(p_modo_tema, 'system');
                SET v_colapsado = COALESCE(p_sidebar_colapsado, 0);
                SET v_modulo = COALESCE(p_ultimo_modulo, 'dashboard');

                IF NOT EXISTS (SELECT 1 FROM cat_modos_tema WHERE codigo_modo_tema = v_tema) THEN
                    SET v_tema = 'system';
                END IF;

                INSERT INTO preferencias_usuario (
                    curp, codigo_modo_tema, sidebar_colapsado, secciones_abiertas, ultimo_modulo, fecha_actualizacion
                ) VALUES (
                    p_curp, v_tema, v_colapsado, p_secciones, v_modulo, NOW()
                )
                ON DUPLICATE KEY UPDATE
                    codigo_modo_tema = VALUES(codigo_modo_tema),
                    sidebar_colapsado = VALUES(sidebar_colapsado),
                    secciones_abiertas = VALUES(secciones_abiertas),
                    ultimo_modulo = VALUES(ultimo_modulo),
                    fecha_actualizacion = NOW();

                SELECT * FROM vw_preferencias_usuario_detalle WHERE curp = p_curp;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_obtener_preferencias_usuario');
        DB::unprepared("
            CREATE PROCEDURE sp_obtener_preferencias_usuario(
                IN p_curp CHAR(18)
            )
            BEGIN
                IF NOT EXISTS (SELECT 1 FROM preferencias_usuario WHERE curp = p_curp) THEN
                    IF EXISTS (SELECT 1 FROM cuentas_acceso WHERE curp = p_curp) THEN
                        INSERT IGNORE INTO preferencias_usuario (
                            curp, codigo_modo_tema, sidebar_colapsado, codigo_estilo_avatar, ultimo_modulo
                        ) VALUES (
                            p_curp, 'system', 0, 'auto', 'dashboard'
                        );
                    END IF;
                END IF;

                SELECT * FROM vw_preferencias_usuario_detalle WHERE curp = p_curp;
            END
        ");
    }
};
