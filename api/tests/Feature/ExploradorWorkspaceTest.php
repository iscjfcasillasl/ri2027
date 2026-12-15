<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\Workspace\ExploradorWorkspaceService;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Pruebas del Explorador del Workspace (PLA-042):
 * control de acceso y motor de instantáneas/cambios/diffs.
 */
class ExploradorWorkspaceTest extends TestCase
{
    private string $fixture;

    private string $almacen;

    private ExploradorWorkspaceService $servicio;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fixture = storage_path('app/testing/workspace_' . Str::random(10));
        $this->almacen = storage_path('app/testing/workspace_store_' . Str::random(10));

        mkdir($this->fixture . '/api/app', 0775, true);
        mkdir($this->fixture . '/api/vendor', 0775, true);

        file_put_contents($this->fixture . '/api/app/Hola.php', "<?php\n\necho 'hola';\n");
        file_put_contents($this->fixture . '/api/vendor/ignorado.php', "<?php\n// vendor no debe inventariarse\n");
        file_put_contents($this->fixture . '/.env', "APP_NAME=Reto\nMAIL_PASSWORD=secreto123\nDB_DATABASE=reto_iguanas\n");

        $this->servicio = new ExploradorWorkspaceService($this->fixture, $this->almacen);
        $this->app->instance(ExploradorWorkspaceService::class, $this->servicio);
    }

    protected function tearDown(): void
    {
        $this->borrarDirectorio($this->fixture);
        $this->borrarDirectorio($this->almacen);

        parent::tearDown();
    }

    public function test_invitado_es_redirigido_al_login(): void
    {
        $this->get('/workspace')->assertRedirect('/login');
    }

    public function test_estudiante_no_puede_acceder_al_explorador(): void
    {
        $estudiante = User::where('codigo_rol', 'ALUM')->first();
        if (! $estudiante) {
            $estudiante = User::create([
                'curp' => 'TESTWSALUMNO000001',
                'name' => 'Alumno Workspace',
                'email' => 'alumno_ws@nortenayarit.tecnm.mx',
                'password' => bcrypt('Password123!'),
                'codigo_rol' => 'ALUM',
                'activo' => 1,
            ]);
        }

        $this->actingAs($estudiante)->get('/workspace')->assertStatus(403);
    }

    public function test_administrador_visualiza_el_explorador(): void
    {
        $admin = User::whereIn('codigo_rol', ['SUPER_ADMIN', 'ADM'])->first();
        if (! $admin) {
            $admin = User::create([
                'curp' => 'TESTWSADMIN0000001',
                'name' => 'Admin Workspace',
                'email' => 'admin_ws@nortenayarit.tecnm.mx',
                'password' => bcrypt('AdminSecure123!'),
                'codigo_rol' => 'ADM',
                'activo' => 1,
            ]);
        }

        $response = $this->actingAs($admin)->get('/workspace');
        $response->assertStatus(200);
        $response->assertSee('Explorador del Workspace');
        $response->assertSee('Sin instantáneas', false);
        $response->assertSee('Nueva instantánea', false);
    }

    public function test_instantanea_detecta_archivos_nuevos_modificados_y_eliminados(): void
    {
        $meta = $this->servicio->crearInstantanea('Prueba PLA-042', 'test');

        $this->assertSame(2, $meta['archivos'], 'Deben inventariarse 2 archivos (vendor excluido).');
        $this->assertDirectoryExists($this->almacen . '/snapshots/' . $meta['id']);
        $this->assertFileExists($this->almacen . '/snapshots/' . $meta['id'] . '/manifest.json');

        // Al inicio todo está igual.
        $this->assertSame([], $this->servicio->cambios($meta['id']));

        // Modificar, agregar y eliminar.
        file_put_contents($this->fixture . '/api/app/Hola.php', "<?php\n\necho 'hola mundo';\n");
        file_put_contents($this->fixture . '/api/app/Nuevo.md', "# Nuevo\n");
        unlink($this->fixture . '/.env');
        $this->servicio->limpiarCache();

        $cambios = collect($this->servicio->cambios($meta['id']))->keyBy('ruta');
        $this->assertSame('modificado', $cambios['api/app/Hola.php']['estado']);
        $this->assertSame('nuevo', $cambios['api/app/Nuevo.md']['estado']);
        $this->assertSame('eliminado', $cambios['.env']['estado']);

        $resumen = $this->servicio->resumen($meta['id']);
        $this->assertSame(1, $resumen['modificados']);
        $this->assertSame(1, $resumen['nuevos']);
        $this->assertSame(1, $resumen['eliminados']);
    }

    public function test_env_se_enmascara_en_contenido_e_instantanea(): void
    {
        $meta = $this->servicio->crearInstantanea('Env', 'test');

        $archivo = $this->servicio->archivo('.env', $meta['id']);
        $this->assertTrue($archivo['existe']);
        $this->assertStringContainsString('APP_NAME=Reto', $archivo['contenido']);
        $this->assertStringContainsString('MAIL_PASSWORD="••••••••"', $archivo['contenido']);
        $this->assertStringNotContainsString('secreto123', $archivo['contenido']);

        // El blob almacenado tampoco contiene el secreto.
        $manifest = json_decode(
            (string) file_get_contents($this->almacen . '/snapshots/' . $meta['id'] . '/manifest.json'),
            true
        );
        $hash = $manifest['archivos']['.env']['h'];
        $blob = (string) file_get_contents($this->almacen . '/blobs/' . substr($hash, 0, 2) . '/' . $hash . '.txt');
        $this->assertStringNotContainsString('secreto123', $blob);
    }

    public function test_diff_unificado_de_archivo_modificado(): void
    {
        $meta = $this->servicio->crearInstantanea('Diff', 'test');
        file_put_contents($this->fixture . '/api/app/Hola.php', "<?php\n\necho 'hola mundo';\n");
        $this->servicio->limpiarCache();

        $diff = $this->servicio->diffArchivo('api/app/Hola.php', $meta['id']);
        $this->assertTrue($diff['disponible']);
        $this->assertGreaterThan(0, $diff['agregadas']);
        $this->assertGreaterThan(0, $diff['eliminadas']);
        $this->assertNotEmpty($diff['lineas']);

        $tipos = array_column($diff['lineas'], 'tipo');
        $this->assertContains('add', $tipos);
        $this->assertContains('del', $tipos);
    }

    public function test_archivo_nuevo_completo_y_eliminado_son_diffeables(): void
    {
        $meta = $this->servicio->crearInstantanea('Altas y bajas', 'test');

        file_put_contents($this->fixture . '/api/app/Nuevo.php', "<?php\n// archivo nuevo\n");
        $this->servicio->limpiarCache();
        $diffNuevo = $this->servicio->diffArchivo('api/app/Nuevo.php', $meta['id']);
        $this->assertTrue($diffNuevo['disponible']);
        $this->assertSame('nuevo', $diffNuevo['estado']);

        unlink($this->fixture . '/api/app/Hola.php');
        $this->servicio->limpiarCache();
        $diffEliminado = $this->servicio->diffArchivo('api/app/Hola.php', $meta['id']);
        $this->assertTrue($diffEliminado['disponible']);
        $this->assertGreaterThan(0, $diffEliminado['eliminadas']);
    }

    public function test_exclusiones_y_busqueda(): void
    {
        $meta = $this->servicio->crearInstantanea('Exclusiones', 'test');

        $rutas = array_column($this->servicio->buscar('vendor', $meta['id']), 'ruta');
        $this->assertSame([], $rutas, 'api/vendor debe estar excluido del inventario.');

        $resultados = array_column($this->servicio->buscar('Hola', $meta['id']), 'ruta');
        $this->assertContains('api/app/Hola.php', $resultados);
    }

    private function borrarDirectorio(string $directorio): void
    {
        if (! is_dir($directorio)) {
            return;
        }

        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directorio, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($items as $item) {
            $item->isDir() && ! $item->isLink() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
        }
        @rmdir($directorio);
    }
}
