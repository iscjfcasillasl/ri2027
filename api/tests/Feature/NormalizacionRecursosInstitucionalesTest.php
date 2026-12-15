<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * PLA-059 · Fase 2a — Normalización 4FN de recursos gráficos institucionales.
 *
 * Valida catálogo de tipos, tabla atómica con PK compuesta y versionado, el
 * backfill de los 5 recursos del perfil institucional, la exclusividad del
 * recurso activo por tipo, los procedimientos de guardado/activación y las
 * vistas de lectura/compatibilidad.
 *
 * Nota: los SP de esta fase abren su propia transacción (START TRANSACTION /
 * COMMIT), por lo que este test restaura el estado base en tearDown en lugar de
 * usar DatabaseTransactions.
 */
class NormalizacionRecursosInstitucionalesTest extends TestCase
{
    private const PLANTEL = '18DIT0005W';

    /** @var array<int, string> */
    private const TIPOS = [
        'LOGO_PRINCIPAL',
        'ISOTIPO',
        'LOGO_SECUNDARIO',
        'BANNER_PORTADA',
        'FAVICON',
    ];

    protected function tearDown(): void
    {
        $this->restaurarRecursosBase();

        parent::tearDown();
    }

    /**
     * Deja el plantel de prueba con su versión 1 activa y elimina versiones creadas por test.
     */
    private function restaurarRecursosBase(): void
    {
        DB::table('institucional_recursos_graficos')
            ->where('clave_plantel', self::PLANTEL)
            ->whereIn('codigo_tipo_recurso', self::TIPOS)
            ->where('version', '>', 1)
            ->delete();

        DB::table('institucional_recursos_graficos')
            ->where('clave_plantel', self::PLANTEL)
            ->whereIn('codigo_tipo_recurso', self::TIPOS)
            ->update(['es_activo' => 0]);

        DB::table('institucional_recursos_graficos')
            ->where('clave_plantel', self::PLANTEL)
            ->whereIn('codigo_tipo_recurso', self::TIPOS)
            ->where('version', 1)
            ->update(['es_activo' => 1]);
    }

    public function test_estructura_catalogo_tipos_pk_compuesta_sin_autoincrement_ni_enum_ni_json(): void
    {
        $this->assertTrue(Schema::hasTable('cat_tipos_recurso'));
        $this->assertTrue(Schema::hasTable('institucional_recursos_graficos'));

        $tipos = DB::table('cat_tipos_recurso')->pluck('codigo_tipo_recurso')->all();
        foreach (self::TIPOS as $tipo) {
            $this->assertContains($tipo, $tipos, "El catálogo debe incluir el tipo {$tipo}.");
        }
        $this->assertSame(
            5,
            DB::table('cat_tipos_recurso')->whereIn('codigo_tipo_recurso', self::TIPOS)->where('activo', 1)->count()
        );

        // PK compuesta (clave_plantel, codigo_tipo_recurso, version).
        $pk = DB::select(
            "SELECT COLUMN_NAME FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = 'institucional_recursos_graficos'
               AND INDEX_NAME = 'PRIMARY'
             ORDER BY SEQ_IN_INDEX"
        );
        $this->assertSame(
            ['clave_plantel', 'codigo_tipo_recurso', 'version'],
            array_map(static fn (object $columna): string => (string) $columna->COLUMN_NAME, $pk)
        );

        foreach (['cat_tipos_recurso', 'institucional_recursos_graficos'] as $tabla) {
            $columnas = DB::select(
                'SELECT COLUMN_NAME, DATA_TYPE, EXTRA FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
                [$tabla]
            );
            $this->assertNotEmpty($columnas, "La tabla {$tabla} debe existir con columnas.");

            foreach ($columnas as $columna) {
                $tipoDato = strtolower((string) $columna->DATA_TYPE);
                $extra = strtolower((string) $columna->EXTRA);

                $this->assertStringNotContainsString('enum', $tipoDato, "{$tabla}.{$columna->COLUMN_NAME} no debe ser ENUM.");
                $this->assertStringNotContainsString('json', $tipoDato, "{$tabla}.{$columna->COLUMN_NAME} no debe ser JSON.");
                $this->assertStringNotContainsString('auto_increment', $extra, "{$tabla}.{$columna->COLUMN_NAME} no debe ser autoincremental.");
            }
        }

        $referencias = DB::select(
            "SELECT DISTINCT REFERENCED_TABLE_NAME FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = 'institucional_recursos_graficos'
               AND REFERENCED_TABLE_NAME IS NOT NULL"
        );
        $tablasReferenciadas = array_map(
            static fn (object $fila): string => strtolower((string) $fila->REFERENCED_TABLE_NAME),
            $referencias
        );

        $this->assertContains('perfil_institucional_itnn', $tablasReferenciadas);
        $this->assertContains('cat_tipos_recurso', $tablasReferenciadas);
        $this->assertContains('personas', $tablasReferenciadas);
        $this->assertTrue(Schema::hasColumn('institucional_recursos_graficos', 'hash_sha256'));
        $this->assertTrue(Schema::hasColumn('institucional_recursos_graficos', 'curp_actor'));
    }

    public function test_backfill_cinco_recursos_version_1_activos_con_hash_cuando_el_archivo_existe(): void
    {
        $recursos = DB::table('institucional_recursos_graficos')
            ->where('clave_plantel', self::PLANTEL)
            ->orderBy('codigo_tipo_recurso')
            ->get();

        $this->assertCount(5, $recursos, 'El backfill debe crear los 5 recursos gráficos del perfil.');
        $this->assertSame(5, $recursos->pluck('codigo_tipo_recurso')->unique()->count());

        foreach ($recursos as $recurso) {
            $this->assertSame(1, (int) $recurso->version);
            $this->assertSame(1, (int) $recurso->es_activo);
            $this->assertNotSame('', trim((string) $recurso->ruta_archivo));

            if ($recurso->hash_sha256 !== null) {
                $this->assertSame(64, strlen((string) $recurso->hash_sha256));
                $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', (string) $recurso->hash_sha256);
            }
        }

        // Los archivos presentes en public/ deben tener hash calculado.
        $conHash = $recursos->filter(static fn (object $recurso): bool => $recurso->hash_sha256 !== null)->count();
        $this->assertGreaterThanOrEqual(4, $conHash, 'Los recursos con archivo físico en public/ deben tener SHA-256.');

        // La tabla base del perfil ya no conserva columnas de ruta (fase 2c); la
        // compatibilidad de lectura se resuelve por la vista consolidada.
        $perfilVista = DB::table('vw_perfil_institucional_completo')->where('clave_plantel', self::PLANTEL)->first();
        $this->assertNotNull($perfilVista);
        $this->assertNotSame('', trim((string) $perfilVista->ruta_logo_principal));
        $this->assertNotSame('', trim((string) $perfilVista->ruta_isotipo));
        $this->assertFalse(Schema::hasColumn('perfil_institucional_itnn', 'ruta_logo_principal'));
    }

    public function test_sp_guardar_recurso_crea_siguiente_version_y_deja_un_solo_activo(): void
    {
        $admin = User::query()->where('codigo_rol', 'ADM')->first();
        $curpActor = $admin?->curp;

        $primera = DB::select('CALL sp_guardar_recurso_institucional(?, ?, ?, ?, ?)', [
            self::PLANTEL,
            'LOGO_PRINCIPAL',
            'institucional/18DIT0002Z/logo-principal_test_5fn_v2.png',
            str_repeat('a', 64),
            $curpActor,
        ]);

        $this->assertNotEmpty($primera);
        $this->assertSame(2, (int) $primera[0]->version);
        $this->assertSame(1, (int) $primera[0]->es_activo);
        $this->assertSame('institucional/18DIT0002Z/logo-principal_test_5fn_v2.png', $primera[0]->ruta_archivo);
        $this->assertSame(str_repeat('a', 64), $primera[0]->hash_sha256);

        $this->assertSame(
            1,
            DB::table('institucional_recursos_graficos')
                ->where('clave_plantel', self::PLANTEL)
                ->where('codigo_tipo_recurso', 'LOGO_PRINCIPAL')
                ->where('es_activo', 1)
                ->count(),
            'Sólo puede existir una versión activa por tipo.'
        );
        $this->assertSame(
            0,
            (int) DB::table('institucional_recursos_graficos')
                ->where('clave_plantel', self::PLANTEL)
                ->where('codigo_tipo_recurso', 'LOGO_PRINCIPAL')
                ->where('version', 1)
                ->value('es_activo')
        );

        $segunda = DB::select('CALL sp_guardar_recurso_institucional(?, ?, ?, ?, ?)', [
            self::PLANTEL,
            'LOGO_PRINCIPAL',
            'institucional/18DIT0002Z/logo-principal_test_5fn_v3.png',
            str_repeat('b', 64),
            $curpActor,
        ]);

        $this->assertSame(3, (int) $segunda[0]->version);
        $this->assertSame(
            0,
            (int) DB::table('institucional_recursos_graficos')
                ->where('clave_plantel', self::PLANTEL)
                ->where('codigo_tipo_recurso', 'LOGO_PRINCIPAL')
                ->where('version', 2)
                ->value('es_activo')
        );
        $this->assertSame(
            1,
            (int) DB::table('institucional_recursos_graficos')
                ->where('clave_plantel', self::PLANTEL)
                ->where('codigo_tipo_recurso', 'LOGO_PRINCIPAL')
                ->where('version', 3)
                ->value('es_activo')
        );
        $this->assertSame(
            3,
            DB::table('institucional_recursos_graficos')
                ->where('clave_plantel', self::PLANTEL)
                ->where('codigo_tipo_recurso', 'LOGO_PRINCIPAL')
                ->count(),
            'El histórico de versiones debe conservarse.'
        );
    }

    public function test_sp_activar_version_recurso_alterna_el_activo_unico(): void
    {
        DB::select('CALL sp_guardar_recurso_institucional(?, ?, ?, ?, ?)', [
            self::PLANTEL,
            'LOGO_PRINCIPAL',
            'institucional/18DIT0002Z/logo-principal_activacion.png',
            null,
            null,
        ]);

        $activadas = DB::select('CALL sp_activar_version_recurso(?, ?, ?)', [
            self::PLANTEL,
            'LOGO_PRINCIPAL',
            1,
        ]);

        $this->assertNotEmpty($activadas);
        $this->assertSame(1, (int) $activadas[0]->version);
        $this->assertSame(1, (int) $activadas[0]->es_activo);
        $this->assertSame(
            0,
            (int) DB::table('institucional_recursos_graficos')
                ->where('clave_plantel', self::PLANTEL)
                ->where('codigo_tipo_recurso', 'LOGO_PRINCIPAL')
                ->where('version', 2)
                ->value('es_activo')
        );

        $reactivadas = DB::select('CALL sp_activar_version_recurso(?, ?, ?)', [
            self::PLANTEL,
            'LOGO_PRINCIPAL',
            2,
        ]);

        $this->assertSame(2, (int) $reactivadas[0]->version);
        $this->assertSame(
            1,
            DB::table('institucional_recursos_graficos')
                ->where('clave_plantel', self::PLANTEL)
                ->where('codigo_tipo_recurso', 'LOGO_PRINCIPAL')
                ->where('es_activo', 1)
                ->count()
        );
    }

    public function test_sp_obtener_y_vistas_reconstruyen_los_recursos_vigentes(): void
    {
        $filas = DB::select('CALL sp_obtener_recursos_institucionales(?)', [self::PLANTEL]);
        $this->assertGreaterThanOrEqual(5, count($filas));

        $activos = collect($filas)->filter(static fn (object $fila): bool => (int) $fila->es_activo === 1);
        $this->assertSame(5, $activos->pluck('codigo_tipo_recurso')->unique()->count());

        $vista = DB::table('vw_institucional_recursos')->where('clave_plantel', self::PLANTEL)->get();
        $this->assertGreaterThanOrEqual(5, $vista->count());
        $this->assertTrue($vista->every(static fn (object $fila): bool => isset($fila->nombre_tipo)));

        // Vistas válidas (sin referencias rotas).
        DB::select('SELECT * FROM vw_institucional_recursos LIMIT 0');
        DB::select('SELECT * FROM vw_perfil_institucional_recursos LIMIT 0');

        $compatibilidad = DB::table('vw_perfil_institucional_recursos')
            ->where('clave_plantel', self::PLANTEL)
            ->first();

        $this->assertNotNull($compatibilidad);

        foreach (['ruta_logo_principal', 'ruta_isotipo', 'ruta_logo_secundario', 'ruta_banner_portada', 'ruta_favicon'] as $columna) {
            $this->assertNotNull($compatibilidad->{$columna}, "La vista debe reconstruir {$columna}.");
            $this->assertNotSame('', trim((string) $compatibilidad->{$columna}));
        }

        $logoActivo = DB::table('institucional_recursos_graficos')
            ->where('clave_plantel', self::PLANTEL)
            ->where('codigo_tipo_recurso', 'LOGO_PRINCIPAL')
            ->where('es_activo', 1)
            ->orderByDesc('version')
            ->first();

        $this->assertNotNull($logoActivo);
        $this->assertSame($logoActivo->ruta_archivo, $compatibilidad->ruta_logo_principal);
    }

    public function test_version_esquema_actual_y_historicas_se_conservan(): void
    {
        $this->assertDatabaseHas('esquema_versiones', ['codigo_version' => '5FN-2.1']);
        $this->assertDatabaseHas('esquema_versiones', [
            'codigo_version' => '5FN-2.0',
            'es_actual' => 0,
        ]);
        $this->assertDatabaseHas('esquema_versiones', [
            'codigo_version' => '5FN-1.0',
            'es_actual' => 0,
        ]);
        $this->assertSame(1, DB::table('esquema_versiones')->where('es_actual', 1)->count());
        $this->assertGreaterThanOrEqual(3, DB::table('esquema_versiones')->count(), 'El historial de versiones no debe borrarse.');
    }
}
