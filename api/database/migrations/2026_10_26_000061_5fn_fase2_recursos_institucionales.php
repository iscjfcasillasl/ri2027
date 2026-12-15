<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * PLA-059 · Fase 2a: normalización 4FN de los recursos gráficos institucionales.
 *
 * Reglas absolutas respetadas:
 *  - SIN claves autoincrementales (PK compuesta natural).
 *  - SIN tipos ENUM (catálogo cat_tipos_recurso).
 *  - SIN JSON como estructura relacional (una fila atómica por recurso/versión).
 *  - Las rutas vigentes del perfil se reconstruyen por vista (compatibilidad);
 *    la tabla base del perfil no se modifica en esta fase.
 */
return new class extends Migration
{
    /** Versión de esquema de esta fase. */
    private const VERSION_ESQUEMA = '5FN-2.0';

    /** Versión histórica previa (se conserva, sólo deja de ser la actual). */
    private const VERSION_ANTERIOR = '5FN-1.0';

    /**
     * Tipos de recurso gráfico institucional y columna del perfil que los respalda.
     *
     * @var array<string, array{nombre: string, columna: string}>
     */
    private array $tipos = [
        'LOGO_PRINCIPAL'  => ['nombre' => 'Logotipo principal', 'columna' => 'ruta_logo_principal'],
        'ISOTIPO'         => ['nombre' => 'Isotipo', 'columna' => 'ruta_isotipo'],
        'LOGO_SECUNDARIO' => ['nombre' => 'Logotipo secundario', 'columna' => 'ruta_logo_secundario'],
        'BANNER_PORTADA'  => ['nombre' => 'Banner de portada', 'columna' => 'ruta_banner_portada'],
        'FAVICON'         => ['nombre' => 'Favicon', 'columna' => 'ruta_favicon'],
    ];

    public function up(): void
    {
        $this->crearCatalogoTipos();
        $this->crearTablaRecursos();
        $this->backfillRecursosPerfil();
        $this->crearVistas();
        $this->crearProcedimientos();
        $this->registrarVersion();
    }

    public function down(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_obtener_recursos_institucionales');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_activar_version_recurso');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_guardar_recurso_institucional');
        DB::statement('DROP VIEW IF EXISTS vw_perfil_institucional_recursos');
        DB::statement('DROP VIEW IF EXISTS vw_institucional_recursos');

        Schema::dropIfExists('institucional_recursos_graficos');
        Schema::dropIfExists('cat_tipos_recurso');

        if (Schema::hasTable('esquema_versiones')) {
            DB::table('esquema_versiones')->where('codigo_version', self::VERSION_ESQUEMA)->delete();
            DB::table('esquema_versiones')->where('codigo_version', self::VERSION_ANTERIOR)->update(['es_actual' => 1]);
        }
    }

    // =========================================================================
    // 1. Catálogo de tipos de recurso gráfico
    // =========================================================================

    private function crearCatalogoTipos(): void
    {
        if (! Schema::hasTable('cat_tipos_recurso')) {
            Schema::create('cat_tipos_recurso', function (Blueprint $table): void {
                $table->string('codigo_tipo_recurso', 30)->primary();
                $table->string('nombre', 120);
                $table->unsignedTinyInteger('activo')->default(1);
            });
        }

        $filas = [];
        foreach ($this->tipos as $codigo => $definicion) {
            $filas[] = [
                'codigo_tipo_recurso' => $codigo,
                'nombre' => $definicion['nombre'],
                'activo' => 1,
            ];
        }

        DB::table('cat_tipos_recurso')->insertOrIgnore($filas);
    }

    // =========================================================================
    // 2. Tabla atómica de recursos gráficos versionados
    // =========================================================================

    private function crearTablaRecursos(): void
    {
        if (Schema::hasTable('institucional_recursos_graficos')) {
            return;
        }

        Schema::create('institucional_recursos_graficos', function (Blueprint $table): void {
            $table->char('clave_plantel', 10);
            $table->string('codigo_tipo_recurso', 30);
            $table->unsignedSmallInteger('version');
            $table->string('ruta_archivo', 255);
            $table->char('hash_sha256', 64)->nullable();
            $table->unsignedTinyInteger('es_activo')->default(1);
            $table->dateTime('fecha_carga')->useCurrent();
            $table->char('curp_actor', 18)->nullable();

            $table->primary(['clave_plantel', 'codigo_tipo_recurso', 'version'], 'pk_irg');
            $table->index(['clave_plantel', 'codigo_tipo_recurso', 'es_activo'], 'idx_irg_plantel_tipo_activo');

            $table->foreign('clave_plantel', 'fk_irg_perfil')
                ->references('clave_plantel')->on('perfil_institucional_itnn')
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            $table->foreign('codigo_tipo_recurso', 'fk_irg_tipo')
                ->references('codigo_tipo_recurso')->on('cat_tipos_recurso')
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            $table->foreign('curp_actor', 'fk_irg_actor')
                ->references('curp')->on('personas')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        });
    }

    // =========================================================================
    // 3. Backfill desde el perfil institucional (versión 1 activa)
    // =========================================================================

    private function backfillRecursosPerfil(): void
    {
        $perfiles = DB::table('perfil_institucional_itnn')->get([
            'clave_plantel',
            'ruta_logo_principal',
            'ruta_isotipo',
            'ruta_logo_secundario',
            'ruta_banner_portada',
            'ruta_favicon',
            'curp_actualizador',
            'updated_at',
            'created_at',
        ]);

        if ($perfiles->isEmpty()) {
            return;
        }

        $curpsValidas = DB::table('personas')->pluck('curp')->all();
        $curpsValidas = array_flip($curpsValidas);

        foreach ($perfiles as $perfil) {
            $curpActor = $perfil->curp_actualizador;
            if ($curpActor === null || ! isset($curpsValidas[$curpActor])) {
                $curpActor = null;
            }

            $fechaCarga = $perfil->updated_at ?? $perfil->created_at ?? now();

            foreach ($this->tipos as $codigoTipo => $definicion) {
                $ruta = trim((string) ($perfil->{$definicion['columna']} ?? ''));
                if ($ruta === '') {
                    continue;
                }

                DB::table('institucional_recursos_graficos')->insertOrIgnore([
                    'clave_plantel' => $perfil->clave_plantel,
                    'codigo_tipo_recurso' => $codigoTipo,
                    'version' => 1,
                    'ruta_archivo' => $ruta,
                    'hash_sha256' => $this->calcularHashSiExiste($ruta),
                    'es_activo' => 1,
                    'fecha_carga' => $fechaCarga,
                    'curp_actor' => $curpActor,
                ]);
            }
        }
    }

    /**
     * Calcula el SHA-256 del archivo si existe físicamente en el proyecto.
     */
    private function calcularHashSiExiste(string $ruta): ?string
    {
        $ruta = ltrim(trim($ruta), '/');
        if ($ruta === '') {
            return null;
        }

        $candidatos = array_unique([
            public_path($ruta),
            public_path('storage/' . $ruta),
            storage_path('app/public/' . $ruta),
            base_path($ruta),
            base_path('public/' . $ruta),
        ]);

        foreach ($candidatos as $candidato) {
            if (is_file($candidato)) {
                $hash = hash_file('sha256', $candidato);

                return $hash !== false ? $hash : null;
            }
        }

        return null;
    }

    // =========================================================================
    // 4. Vistas de recursos y compatibilidad del perfil
    // =========================================================================

    private function crearVistas(): void
    {
        DB::statement("
            CREATE OR REPLACE VIEW vw_institucional_recursos AS
            SELECT
                r.clave_plantel,
                p.nombre_oficial,
                p.nombre_corto,
                r.codigo_tipo_recurso,
                t.nombre AS nombre_tipo,
                r.version,
                r.ruta_archivo,
                r.hash_sha256,
                r.es_activo,
                r.fecha_carga,
                r.curp_actor
            FROM institucional_recursos_graficos r
            JOIN cat_tipos_recurso t ON t.codigo_tipo_recurso = r.codigo_tipo_recurso
            JOIN perfil_institucional_itnn p ON p.clave_plantel = r.clave_plantel
        ");

        DB::statement("
            CREATE OR REPLACE VIEW vw_perfil_institucional_recursos AS
            SELECT
                p.clave_plantel,
                p.nombre_oficial,
                p.nombre_corto,
                (SELECT r.ruta_archivo
                   FROM institucional_recursos_graficos r
                  WHERE r.clave_plantel = p.clave_plantel
                    AND r.codigo_tipo_recurso = 'LOGO_PRINCIPAL'
                    AND r.es_activo = 1
                  ORDER BY r.version DESC LIMIT 1) AS ruta_logo_principal,
                (SELECT r.ruta_archivo
                   FROM institucional_recursos_graficos r
                  WHERE r.clave_plantel = p.clave_plantel
                    AND r.codigo_tipo_recurso = 'ISOTIPO'
                    AND r.es_activo = 1
                  ORDER BY r.version DESC LIMIT 1) AS ruta_isotipo,
                (SELECT r.ruta_archivo
                   FROM institucional_recursos_graficos r
                  WHERE r.clave_plantel = p.clave_plantel
                    AND r.codigo_tipo_recurso = 'LOGO_SECUNDARIO'
                    AND r.es_activo = 1
                  ORDER BY r.version DESC LIMIT 1) AS ruta_logo_secundario,
                (SELECT r.ruta_archivo
                   FROM institucional_recursos_graficos r
                  WHERE r.clave_plantel = p.clave_plantel
                    AND r.codigo_tipo_recurso = 'BANNER_PORTADA'
                    AND r.es_activo = 1
                  ORDER BY r.version DESC LIMIT 1) AS ruta_banner_portada,
                (SELECT r.ruta_archivo
                   FROM institucional_recursos_graficos r
                  WHERE r.clave_plantel = p.clave_plantel
                    AND r.codigo_tipo_recurso = 'FAVICON'
                    AND r.es_activo = 1
                  ORDER BY r.version DESC LIMIT 1) AS ruta_favicon
            FROM perfil_institucional_itnn p
        ");
    }

    // =========================================================================
    // 5. Procedimientos almacenados de recursos institucionales
    // =========================================================================

    private function crearProcedimientos(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_guardar_recurso_institucional');
        DB::unprepared("
            CREATE PROCEDURE sp_guardar_recurso_institucional(
                IN p_clave_plantel CHAR(10),
                IN p_codigo_tipo_recurso VARCHAR(30),
                IN p_ruta_archivo VARCHAR(255),
                IN p_hash_sha256 CHAR(64),
                IN p_curp_actor CHAR(18)
            )
            BEGIN
                DECLARE v_version SMALLINT UNSIGNED;
                DECLARE v_curp CHAR(18);
                DECLARE v_hash CHAR(64);
                DECLARE EXIT HANDLER FOR SQLEXCEPTION
                BEGIN
                    ROLLBACK;
                    RESIGNAL;
                END;

                IF NOT EXISTS (SELECT 1 FROM perfil_institucional_itnn WHERE clave_plantel = p_clave_plantel) THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'El perfil institucional del plantel no existe.';
                END IF;

                IF NOT EXISTS (
                    SELECT 1 FROM cat_tipos_recurso
                    WHERE codigo_tipo_recurso = p_codigo_tipo_recurso AND activo = 1
                ) THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'El tipo de recurso gráfico no existe o está inactivo.';
                END IF;

                IF p_ruta_archivo IS NULL OR TRIM(p_ruta_archivo) = '' THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'La ruta del recurso gráfico es obligatoria.';
                END IF;

                SET v_curp = p_curp_actor;
                IF v_curp IS NOT NULL AND NOT EXISTS (SELECT 1 FROM personas WHERE curp = v_curp) THEN
                    SET v_curp = NULL;
                END IF;

                SET v_hash = p_hash_sha256;
                IF v_hash IS NOT NULL AND CHAR_LENGTH(v_hash) <> 64 THEN
                    SET v_hash = NULL;
                END IF;

                START TRANSACTION;

                    SELECT COALESCE(MAX(version), 0) + 1
                      INTO v_version
                      FROM institucional_recursos_graficos
                     WHERE clave_plantel = p_clave_plantel
                       AND codigo_tipo_recurso = p_codigo_tipo_recurso;

                    UPDATE institucional_recursos_graficos
                       SET es_activo = 0
                     WHERE clave_plantel = p_clave_plantel
                       AND codigo_tipo_recurso = p_codigo_tipo_recurso
                       AND es_activo = 1;

                    INSERT INTO institucional_recursos_graficos (
                        clave_plantel, codigo_tipo_recurso, version, ruta_archivo,
                        hash_sha256, es_activo, fecha_carga, curp_actor
                    ) VALUES (
                        p_clave_plantel, p_codigo_tipo_recurso, v_version, TRIM(p_ruta_archivo),
                        v_hash, 1, NOW(), v_curp
                    );

                COMMIT;

                SELECT * FROM vw_institucional_recursos
                 WHERE clave_plantel = p_clave_plantel
                   AND codigo_tipo_recurso = p_codigo_tipo_recurso
                   AND es_activo = 1;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_activar_version_recurso');
        DB::unprepared("
            CREATE PROCEDURE sp_activar_version_recurso(
                IN p_clave_plantel CHAR(10),
                IN p_codigo_tipo_recurso VARCHAR(30),
                IN p_version SMALLINT UNSIGNED
            )
            BEGIN
                DECLARE EXIT HANDLER FOR SQLEXCEPTION
                BEGIN
                    ROLLBACK;
                    RESIGNAL;
                END;

                IF NOT EXISTS (
                    SELECT 1 FROM institucional_recursos_graficos
                    WHERE clave_plantel = p_clave_plantel
                      AND codigo_tipo_recurso = p_codigo_tipo_recurso
                      AND version = p_version
                ) THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'La versión solicitada del recurso gráfico no existe.';
                END IF;

                START TRANSACTION;

                    UPDATE institucional_recursos_graficos
                       SET es_activo = 0
                     WHERE clave_plantel = p_clave_plantel
                       AND codigo_tipo_recurso = p_codigo_tipo_recurso;

                    UPDATE institucional_recursos_graficos
                       SET es_activo = 1
                     WHERE clave_plantel = p_clave_plantel
                       AND codigo_tipo_recurso = p_codigo_tipo_recurso
                       AND version = p_version;

                COMMIT;

                SELECT * FROM vw_institucional_recursos
                 WHERE clave_plantel = p_clave_plantel
                   AND codigo_tipo_recurso = p_codigo_tipo_recurso
                   AND es_activo = 1;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_obtener_recursos_institucionales');
        DB::unprepared("
            CREATE PROCEDURE sp_obtener_recursos_institucionales(
                IN p_clave_plantel CHAR(10)
            )
            BEGIN
                SELECT *
                  FROM vw_institucional_recursos
                 WHERE clave_plantel = p_clave_plantel
                 ORDER BY codigo_tipo_recurso, version DESC;
            END
        ");
    }

    // =========================================================================
    // 6. Versionado de esquema (histórico preservado)
    // =========================================================================

    private function registrarVersion(): void
    {
        if (! Schema::hasTable('esquema_versiones')) {
            Schema::create('esquema_versiones', function (Blueprint $table): void {
                $table->string('codigo_version', 20)->primary();
                $table->string('descripcion', 255);
                $table->dateTime('fecha_aplicacion')->useCurrent();
                $table->unsignedTinyInteger('es_actual')->default(0);
            });
        }

        DB::table('esquema_versiones')->update(['es_actual' => 0]);

        DB::table('esquema_versiones')->updateOrInsert(
            ['codigo_version' => self::VERSION_ESQUEMA],
            [
                'descripcion' => 'Fase 2a 5FN: recursos gráficos institucionales normalizados en catálogo de tipos, versionado con hash y acceso por vistas/procedimientos.',
                'fecha_aplicacion' => now(),
                'es_actual' => 1,
            ]
        );
    }
};
