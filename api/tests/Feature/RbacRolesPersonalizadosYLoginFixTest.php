<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RbacRolesPersonalizadosYLoginFixTest extends TestCase
{
    protected string $curpAdmin = 'ADMI010101HNNSXX01';
    protected string $codigoRolPrueba = 'ROL_TEST_PLA097';

    protected function tearDown(): void
    {
        // Limpieza de datos de prueba
        try {
            DB::statement('DELETE FROM rol_permisos WHERE codigo_rol = ?', [$this->codigoRolPrueba]);
            DB::statement('DELETE FROM usuario_roles WHERE codigo_rol = ?', [$this->codigoRolPrueba]);
            DB::statement('DELETE FROM cat_roles WHERE codigo_rol = ?', [$this->codigoRolPrueba]);
        } catch (\Throwable) {}

        parent::tearDown();
    }

    /**
     * Valida que una excepción de token CSRF (TokenMismatchException) sea interceptada
     * y redirija amigablemente al login con mensaje amigable sin crash 419 crudo.
     */
    public function test_token_mismatch_es_interceptado_y_redirige_a_login(): void
    {
        // En petición normal (HTML), TokenMismatchException debe redirigir a route('login')
        $request = \Illuminate\Http\Request::create('/login', 'POST');
        $exception = new TokenMismatchException('CSRF token mismatch.');

        $handler = app(\Illuminate\Contracts\Debug\ExceptionHandler::class);
        $response = $handler->render($request, $exception);

        $this->assertEquals(302, $response->getStatusCode());
        $this->assertTrue(str_contains($response->headers->get('Location') ?? '', '/login'));
    }

    /**
     * Valida que el botón de colapso del sidebar esté maquetado exactamente en el centro vertical (top 50%).
     */
    public function test_sidebar_boton_colapso_centrado_verticalmente(): void
    {
        $contenidoLayout = file_get_contents(resource_path('views/layouts/dashboard.blade.php'));
        $this->assertStringContainsString('top: 50% !important;', $contenidoLayout);
        $this->assertStringContainsString('transform: translateY(-50%) !important;', $contenidoLayout);
        $this->assertStringNotContainsString('top: 1rem !important;', $contenidoLayout);

        $contenidoSidebar = file_get_contents(resource_path('views/partials/dashboard-sidebar.blade.php'));
        $this->assertStringContainsString('top-1/2 -translate-y-1/2', $contenidoSidebar);
    }

    /**
     * Valida la creación de un Rol Personalizado mediante SP y su reflejo en la vista vw_rbac_roles_gestion.
     */
    public function test_crear_rol_personalizado_via_sp_y_consultar_en_vista(): void
    {
        DB::statement('CALL sp_rbac_crear_rol_personalizado(?, ?, ?, ?, ?, ?)', [
            $this->curpAdmin,
            $this->codigoRolPrueba,
            'Rol Evaluador Senior Prueba',
            'Rol de soporte y validación temporal de reactivos',
            'SCHOOL',
            45,
        ]);

        $rol = DB::table('vw_rbac_roles_gestion')
            ->where('codigo_rol', $this->codigoRolPrueba)
            ->first();

        $this->assertNotNull($rol);
        $this->assertEquals('Rol Evaluador Senior Prueba', $rol->nombre);
        $this->assertEquals(0, (int) $rol->es_sistema);
        $this->assertEquals(1, (int) $rol->activo);
        $this->assertEquals('SCHOOL', $rol->codigo_ambito);
        $this->assertEquals(45, (int) $rol->jerarquia);
    }

    /**
     * Valida la asignación granular de permisos a un rol personalizado vía SP.
     */
    public function test_asignar_permisos_granulares_a_rol_personalizado(): void
    {
        // 1. Crear el rol de prueba
        DB::statement('CALL sp_rbac_crear_rol_personalizado(?, ?, ?, ?, ?, ?)', [
            $this->curpAdmin,
            $this->codigoRolPrueba,
            'Rol Evaluador Test',
            'Descripción de prueba',
            'AXIS',
            40,
        ]);

        // 2. Asignar conjunto granular de permisos
        DB::statement('CALL sp_rbac_guardar_permisos_rol(?, ?, ?)', [
            $this->curpAdmin,
            $this->codigoRolPrueba,
            'alumnos.view,docentes.view,reactivos.view',
        ]);

        $permisosAsignados = DB::table('vw_rbac_rol_permisos')
            ->where('codigo_rol', $this->codigoRolPrueba)
            ->where('activo', 1)
            ->pluck('codigo_permiso')
            ->toArray();

        $this->assertCount(3, $permisosAsignados);
        $this->assertContains('alumnos.view', $permisosAsignados);
        $this->assertContains('docentes.view', $permisosAsignados);
        $this->assertContains('reactivos.view', $permisosAsignados);
    }

    /**
     * Valida la asignación y revocación de rol a un usuario vía SP.
     */
    public function test_asignar_y_revocar_rol_a_usuario_via_sp(): void
    {
        $curpObjetivo = 'DEMO010101HNNSCO03'; // Coordinador Demo

        // 1. Crear rol personalizado
        DB::statement('CALL sp_rbac_crear_rol_personalizado(?, ?, ?, ?, ?, ?)', [
            $this->curpAdmin,
            $this->codigoRolPrueba,
            'Rol Extra Coordinador',
            'Rol secundario de prueba',
            'SCHOOL',
            50,
        ]);

        // 2. Asignar rol como secundario
        DB::statement('CALL sp_rbac_asignar_rol_usuario(?, ?, ?, ?)', [
            $this->curpAdmin,
            $curpObjetivo,
            $this->codigoRolPrueba,
            0, // es_principal = false
        ]);

        $asignacion = DB::table('usuario_roles')
            ->where('curp', $curpObjetivo)
            ->where('codigo_rol', $this->codigoRolPrueba)
            ->where('activo', 1)
            ->first();

        $this->assertNotNull($asignacion);
        $this->assertEquals(0, (int) $asignacion->es_principal);

        // 3. Revocar rol
        DB::statement('CALL sp_rbac_revocar_rol_usuario(?, ?, ?)', [
            $this->curpAdmin,
            $curpObjetivo,
            $this->codigoRolPrueba,
        ]);

        $asignacionRevocada = DB::table('usuario_roles')
            ->where('curp', $curpObjetivo)
            ->where('codigo_rol', $this->codigoRolPrueba)
            ->first();

        $this->assertEquals(0, (int) $asignacionRevocada->activo);
    }

    /**
     * Valida que esté terminantemente prohibido eliminar roles del sistema (es_sistema = 1).
     */
    public function test_prohibido_eliminar_roles_del_sistema(): void
    {
        $this->expectException(\Illuminate\Database\QueryException::class);

        DB::statement('CALL sp_rbac_eliminar_rol_personalizado(?, ?)', [
            $this->curpAdmin,
            'DIR_ITNN',
        ]);
    }

    /**
     * Valida que los campos de contraseña enmascaren el texto por defecto con type="password".
     */
    public function test_campos_contrasena_usan_type_password_y_toggle(): void
    {
        $loginView = file_get_contents(resource_path('views/auth/login_plataforma.blade.php'));
        $this->assertStringContainsString('type="password"', $loginView);
        $this->assertStringContainsString('togglePasswordFallback', $loginView);

        $usuariosView = file_get_contents(resource_path('views/dashboard/modulos/seccion_usuarios_gestion.blade.php'));
        $this->assertStringContainsString('type="password"', $usuariosView);
        $this->assertStringContainsString('togglePasswordVisibility', $usuariosView);
    }
}
