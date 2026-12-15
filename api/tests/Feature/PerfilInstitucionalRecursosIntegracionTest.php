<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\PerfilInstitucionalItnn;
use App\Models\User;
use App\Services\PerfilInstitucionalService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * PLA-059 · Fase 2b — Integración del perfil institucional con la capa 4FN de
 * recursos gráficos.
 *
 * Valida que `PerfilInstitucionalService` lea/escriba por vistas/SP, que las
 * cinco rutas provengan del recurso activo, que guardar una ruta nueva cree una
 * versión y que guardar la misma ruta no duplique versiones. Las columnas legacy
 * del perfil se conservan (su retiro corresponde a la fase 2c).
 */
class PerfilInstitucionalRecursosIntegracionTest extends TestCase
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

        Cache::forget(PerfilInstitucionalService::CLAVE_CACHE . '_' . self::PLANTEL);

        parent::tearDown();
    }

    /**
     * Deja la versión 1 activa por tipo y elimina versiones creadas por las pruebas.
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

    public function test_obtener_perfil_devuelve_las_rutas_desde_los_recursos_activos(): void
    {
        $servicio = app(PerfilInstitucionalService::class);
        $rutaNueva = 'images/logos/isotipo_5fn_2b_test.png';

        DB::select('CALL sp_guardar_recurso_institucional(?, ?, ?, ?, ?)', [
            self::PLANTEL,
            'ISOTIPO',
            $rutaNueva,
            null,
            null,
        ]);

        $perfil = $servicio->obtenerPerfil(self::PLANTEL, true);

        $this->assertNotNull($perfil);
        $this->assertSame($rutaNueva, $perfil->ruta_isotipo);
        $this->assertSame($rutaNueva, $perfil->getRawOriginal('ruta_isotipo'));

        $vista = DB::table('vw_perfil_institucional_completo')->where('clave_plantel', self::PLANTEL)->first();
        $this->assertNotNull($vista);
        $this->assertSame($rutaNueva, $vista->ruta_isotipo);
    }

    public function test_guardar_perfil_con_nueva_ruta_crea_version_y_la_vista_la_refleja(): void
    {
        Storage::fake('public');

        $admin = User::query()->where('codigo_rol', 'ADM')->firstOrFail();
        $servicio = app(PerfilInstitucionalService::class);

        $actual = $servicio->obtenerPerfil(self::PLANTEL, true);
        $this->assertNotNull($actual);

        $versionAntes = (int) DB::table('institucional_recursos_graficos')
            ->where('clave_plantel', self::PLANTEL)
            ->where('codigo_tipo_recurso', 'LOGO_PRINCIPAL')
            ->max('version');

        $archivo = UploadedFile::fake()->image('logo_principal_5fn_2b.png', 128, 128);

        $perfil = $servicio->guardarPerfil(
            $this->datosBase($actual),
            ['logo_principal' => $archivo],
            $admin,
        );

        $versionDespues = (int) DB::table('institucional_recursos_graficos')
            ->where('clave_plantel', self::PLANTEL)
            ->where('codigo_tipo_recurso', 'LOGO_PRINCIPAL')
            ->max('version');

        $this->assertSame($versionAntes + 1, $versionDespues, 'Una ruta nueva debe crear una versión adicional.');

        $activo = DB::table('institucional_recursos_graficos')
            ->where('clave_plantel', self::PLANTEL)
            ->where('codigo_tipo_recurso', 'LOGO_PRINCIPAL')
            ->where('es_activo', 1)
            ->first();

        $this->assertNotNull($activo);
        $this->assertSame($versionDespues, (int) $activo->version);
        $this->assertStringContainsString('institucional/' . self::PLANTEL . '/logo-principal_', (string) $activo->ruta_archivo);
        $this->assertSame($activo->ruta_archivo, $perfil->ruta_logo_principal);

        $vista = DB::table('vw_perfil_institucional_completo')->where('clave_plantel', self::PLANTEL)->first();
        $this->assertNotNull($vista);
        $this->assertSame($activo->ruta_archivo, $vista->ruta_logo_principal);
    }

    public function test_guardar_perfil_con_la_misma_ruta_no_crea_version_extra(): void
    {
        $admin = User::query()->where('codigo_rol', 'ADM')->firstOrFail();
        $servicio = app(PerfilInstitucionalService::class);

        $actual = $servicio->obtenerPerfil(self::PLANTEL, true);
        $this->assertNotNull($actual);

        $totalAntes = DB::table('institucional_recursos_graficos')
            ->where('clave_plantel', self::PLANTEL)
            ->count();

        $servicio->guardarPerfil($this->datosBase($actual), [], $admin);

        $totalDespues = DB::table('institucional_recursos_graficos')
            ->where('clave_plantel', self::PLANTEL)
            ->count();

        $this->assertSame($totalAntes, $totalDespues, 'Guardar sin cambiar rutas no debe generar nuevas versiones.');
    }

    public function test_sp_sincronizar_recursos_perfil_es_idempotente_sin_cambios(): void
    {
        $servicio = app(PerfilInstitucionalService::class);
        $perfil = $servicio->obtenerPerfil(self::PLANTEL, true);
        $this->assertNotNull($perfil);

        $totalAntes = DB::table('institucional_recursos_graficos')
            ->where('clave_plantel', self::PLANTEL)
            ->count();

        DB::select('CALL sp_sincronizar_recursos_perfil(?, ?, ?, ?, ?, ?, ?)', [
            self::PLANTEL,
            $perfil->ruta_logo_principal,
            $perfil->ruta_isotipo,
            $perfil->ruta_logo_secundario,
            $perfil->ruta_banner_portada,
            $perfil->ruta_favicon,
            null,
        ]);

        $totalDespues = DB::table('institucional_recursos_graficos')
            ->where('clave_plantel', self::PLANTEL)
            ->count();

        $this->assertSame($totalAntes, $totalDespues);
    }

    public function test_perfil_expone_cinco_rutas_y_columnas_legacy_fueron_retiradas(): void
    {
        $servicio = app(PerfilInstitucionalService::class);
        $perfil = $servicio->obtenerPerfil(self::PLANTEL, true);

        $this->assertNotNull($perfil);

        foreach (['ruta_logo_principal', 'ruta_isotipo', 'ruta_logo_secundario', 'ruta_banner_portada', 'ruta_favicon'] as $columna) {
            $this->assertNotSame('', trim((string) $perfil->{$columna}), "La ruta {$columna} debe exponerse desde el recurso activo.");
            $this->assertFalse(
                Schema::hasColumn('perfil_institucional_itnn', $columna),
                "La columna legacy {$columna} fue retirada en la fase 2c."
            );
            $this->assertTrue(
                Schema::hasColumn('vw_perfil_institucional_completo', $columna),
                "La vista debe seguir exponiendo {$columna} desde la capa de recursos."
            );
        }

        // Vistas válidas y con el contrato de columnas esperado.
        DB::select('SELECT * FROM vw_perfil_institucional_completo LIMIT 0');
        DB::select('SELECT * FROM vw_perfil_institucional_publico LIMIT 0');
        DB::select('SELECT * FROM institution_profiles LIMIT 0');

        $publica = DB::table('vw_perfil_institucional_publico')->where('clave_plantel', self::PLANTEL)->first();
        $this->assertNotNull($publica);
        $this->assertFalse(property_exists($publica, 'director_telefono'));
        $this->assertFalse(property_exists($publica, 'director_correo'));
        $this->assertTrue(property_exists($publica, 'ruta_logo_principal'));

        // Compatibilidad en inglés también resuelve rutas desde recursos.
        $compatibilidad = DB::table('institution_profiles')->where('id', self::PLANTEL)->first();
        $this->assertNotNull($compatibilidad);
        $this->assertSame($perfil->ruta_logo_principal, $compatibilidad->main_logo_path);
        $this->assertSame($perfil->ruta_favicon, $compatibilidad->favicon_path);
    }

    /**
     * Construye el payload base del perfil a partir de su estado actual.
     *
     * @return array<string, mixed>
     */
    private function datosBase(PerfilInstitucionalItnn $perfil): array
    {
        return [
            'clave_plantel' => self::PLANTEL,
            'nombre_oficial' => $perfil->nombre_oficial,
            'nombre_corto' => $perfil->nombre_corto,
            'subsistema' => $perfil->subsistema,
            'tipo_institucion' => $perfil->tipo_institucion,
            'lema' => $perfil->lema,
            'sitio_web' => $perfil->sitio_web,
            'correo_institucional' => $perfil->correo_institucional,
            'telefono_principal' => $perfil->telefono_principal,
            'calle' => $perfil->calle,
            'numero_exterior' => $perfil->numero_exterior,
            'colonia_comunidad' => $perfil->colonia_comunidad,
            'municipio' => $perfil->municipio,
            'estado' => $perfil->estado,
            'codigo_postal' => $perfil->codigo_postal,
            'director_nombre' => $perfil->director_nombre,
            'director_cargo' => $perfil->director_cargo,
            'director_correo' => $perfil->director_correo,
        ];
    }
}
