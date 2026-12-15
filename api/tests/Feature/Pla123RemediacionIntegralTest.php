<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Alumno;
use App\Models\Persona;
use App\Models\User;
use App\Services\CatalogoPostalService;
use App\Services\PerfilPsicometricoIntegralService;
use App\Services\ResultadosInstitucionalesService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class Pla123RemediacionIntegralTest extends TestCase
{
    use DatabaseTransactions;

    private function crearUsuarioTemporal(string $codigoRol, string $prefijo = 'P123'): User
    {
        $curp = strtoupper(substr($prefijo, 0, 4)) . '010101HNT' . str_pad((string) random_int(10000, 99999), 5, '0', STR_PAD_LEFT);
        $curp = substr(str_pad($curp, 18, '0'), 0, 18);
        $correo = strtolower($curp) . '@test.itnn.edu.mx';

        Persona::create([
            'curp' => $curp,
            'nombre' => 'Prueba',
            'primer_apellido' => 'Integracion',
            'segundo_apellido' => 'Pla123',
            'codigo_genero' => 'M',
            'fecha_nacimiento' => '2002-05-10',
            'correo_electronico' => $correo,
            'telefono' => '3110000000',
        ]);

        $usuario = User::create([
            'curp' => $curp,
            'correo_acceso' => $correo,
            'contrasena_hash' => Hash::make('ClaveSegura#123'),
            'codigo_rol' => $codigoRol,
            'activo' => true,
            'cuenta_confirmada' => true,
        ]);

        if (str_starts_with($codigoRol, 'ALUM')) {
            Alumno::create([
                'curp' => $curp,
                'numero_control_ems' => '2201' . str_pad((string) random_int(1000, 9999), 4, '0', STR_PAD_LEFT),
                'semestre' => 6,
                'promedio_general' => 9.10,
            ]);
        }

        return $usuario->fresh();
    }

    public function test_ws1_endpoints_protegidos_rechazan_anonimos_y_spoofing_curp(): void
    {
        // Rutas administrativas, RBAC, coordinadores y Misión Instinto requieren autenticación
        $this->getJson('/dashboard/rbac/perfiles')->assertStatus(401);
        $this->postJson('/dashboard/rbac/roles', ['codigo_rol' => 'HACK'])->assertStatus(401);
        $this->getJson('/dashboard/coordinadores/listar')->assertStatus(401);
        $this->postJson('/api/mision-instinto/iniciar', [])->assertStatus(401);
        $this->postJson('/api/mision-instinto/consentimiento', ['aceptado' => true])->assertStatus(401);

        // Suplantación por cabecera X-User-Curp sin sesión debe ser ignorada por completo
        $this->withHeaders(['X-User-Curp' => 'ADM000000000000000'])
            ->getJson('/dashboard/rbac/perfiles')
            ->assertStatus(401);

        $this->get('/mision-instinto/pase/ALUM00000000000000')->assertRedirect('/login');

        // Backdoor Google eliminado: redirige a login sin autenticar al usuario
        $this->post('/auth/google', ['email' => 'admin@itnn.edu.mx'])
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_ws1_can_access_panel_bloquea_alumno_y_permite_admin(): void
    {
        $alumno = $this->crearUsuarioTemporal('ALUM', 'ALPN');
        $admin = $this->crearUsuarioTemporal('ADM', 'ADPN');

        $panelAdmin = Filament::getPanel('admin');
        $panelDirector = Filament::getPanel('director');

        $this->assertFalse($alumno->canAccessPanel($panelAdmin));
        $this->assertFalse($alumno->canAccessPanel($panelDirector));
        $this->assertTrue($admin->canAccessPanel($panelAdmin));
    }

    public function test_ws1_logout_invalida_token_sesion_activa_y_school_sin_plantel_no_fuga_datos(): void
    {
        $admin = $this->crearUsuarioTemporal('ADM', 'LOG1');
        $admin->token_sesion_activa = 'token-activo-demo-pla123';
        $admin->save();

        $this->actingAs($admin)
            ->post('/logout')
            ->assertRedirect();

        $this->assertGuest();
        $this->assertNull($admin->fresh()->token_sesion_activa);

        // Usuario SCHOOL (DIR_EMS) sin clave_plantel asignada debe ser bloqueado con 403 y jamás heredar 18DIT0001A
        $directorSinPlantel = $this->crearUsuarioTemporal('DIR_EMS', 'DSPL');
        $directorSinPlantel->clave_plantel_asignada = null;

        $servicio = app(ResultadosInstitucionalesService::class);
        $capturado403 = false;
        try {
            $servicio->obtenerEstadoSituacionalPlantel($directorSinPlantel);
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            $capturado403 = ($e->getStatusCode() === 403);
        }
        $this->assertTrue($capturado403, 'Una cuenta SCHOOL sin clave_plantel activa debe recibir HttpException 403.');
    }

    public function test_ws1_resultados_publicos_omiten_curp_y_correo(): void
    {
        $resp = $this->getJson('/api/publico/convocatorias/RETOIGUANA2026/resultados');
        $resp->assertStatus(200);
        $data = $resp->json('resultados') ?? [];
        foreach ($data as $fila) {
            $this->assertArrayNotHasKey('curp_alumno', $fila);
            $this->assertArrayNotHasKey('correo_electronico', $fila);
        }
    }

    public function test_ws2_busqueda_postal_unificada_funciona_por_cp_prefijo_y_municipio_sin_switcheo(): void
    {
        $servicio = app(CatalogoPostalService::class);

        $porCp = $servicio->buscarUbicacionesUnificadas('636', null, null, 15);
        $this->assertNotEmpty($porCp, 'La búsqueda unificada por prefijo CP 636 debe devolver asentamientos reales.');

        $primerEstado = (string) ($porCp[0]['estado'] ?? '');
        $primerMunicipio = (string) ($porCp[0]['municipio'] ?? '');
        $this->assertNotSame('', $primerEstado);
        $this->assertNotSame('', $primerMunicipio);

        $porFiltroGeo = $servicio->buscarUbicacionesUnificadas(null, $primerEstado, $primerMunicipio, 15);
        $this->assertNotEmpty($porFiltroGeo, 'La búsqueda unificada por estado y municipio sin CP debe devolver resultados.');

        // El endpoint /dashboard/ubicaciones/buscar exige sesión autenticada; /api/v1/ubicaciones/buscar es público
        $this->getJson('/dashboard/ubicaciones/buscar?q=63600')->assertStatus(401);

        $endpointPublico = $this->getJson('/api/v1/ubicaciones/buscar?q=63600&estado=' . urlencode($primerEstado));
        $endpointPublico->assertStatus(200)
            ->assertJsonPath('success', true);
    }

    public function test_ws3_dashboard_shell_y_modulos_sin_fugas_ni_reload(): void
    {
        $orientador = $this->crearUsuarioTemporal('DOC_ORIENT', 'ORNT');

        $shellResp = $this->actingAs($orientador)->get('/dashboard/admin');
        $shellResp->assertStatus(200);
        $htmlShell = $shellResp->getContent();

        $this->assertStringContainsString('id="main-body-content"', $htmlShell);
        $this->assertStringContainsString('theme-default.css', $htmlShell);
        // Un docente orientador EMS no debe ver menús exclusivos de administración ITNN (ej. auditoria en sidebar)
        $this->assertStringNotContainsString('data-modulo="auditoria"', $htmlShell);

        $admin = $this->crearUsuarioTemporal('ADM', 'ADM2');
        $auditResp = $this->actingAs($admin)->get('/dashboard/modulo/auditoria');
        $auditResp->assertStatus(200);

        $situacionalResp = $this->actingAs($admin)->get('/dashboard/modulo/estado-situacional');
        $situacionalResp->assertStatus(200);

        $shellJs = file_get_contents(public_path('js/core/dashboard-shell.js')) ?: '';
        $this->assertStringContainsString('registrarCleanup', $shellJs);
        $this->assertStringNotContainsString('X-User-Curp', $shellJs);
        $this->assertStringNotContainsString('location.reload', $shellJs);
    }

    public function test_ws4_imparcialidad_absoluta_y_cero_jerga_en_mision_instinto(): void
    {
        $alumno = $this->crearUsuarioTemporal('ALUM', 'ALU9');

        $perfilService = app(PerfilPsicometricoIntegralService::class);
        $perfil = $perfilService->calcularPerfilIntegral($alumno->curp, null, 'MED', 'MED');

        $this->assertSame('NEUTRO', $perfil['carrera_recomendada'] ?? null);
        $this->assertNull($perfil['nombre_carrera_itnn'] ?? null);

        $serializado = json_encode($perfil, JSON_UNESCAPED_UNICODE) ?: '';
        $this->assertStringNotContainsString('ITIC', $serializado);
        $this->assertStringNotContainsString('IGEM', $serializado);
        $this->assertStringNotContainsString('IDCO', $serializado);
        $this->assertStringNotContainsString('CI ~', $serializado);

        $moduloHtml = $this->actingAs($alumno)
            ->get('/dashboard/modulo/mision-instinto')
            ->assertStatus(200)
            ->getContent();

        $this->assertStringNotContainsString('LGPDPPSO', $moduloHtml);
        $this->assertSame(
            0,
            preg_match('/<input[^>]*type=["\']checkbox["\'][^>]*\bchecked\b/i', $moduloHtml),
            'Los checkboxes de consentimiento nunca deben iniciar pre-marcados.'
        );

        $engineJs = file_get_contents(public_path('js/mision-instinto/engine.js')) ?: '';
        $this->assertStringContainsString('MAPA_CANONICO_MACRO_AREA', $engineJs);
        $this->assertStringContainsString('R4_ECOSISTEMA_VIVO', $engineJs);
        $this->assertStringContainsString('registrarCleanup', $engineJs);
        $this->assertStringContainsString('SoundFX', $engineJs);

        $this->assertStringNotContainsString('AREA_INTERNAL_CAR', $engineJs);
        $this->assertStringNotContainsString('R4_CAMPUS_ITNN', $engineJs);
        $this->assertStringNotContainsString('R-PROV-', $engineJs);
        $this->assertStringNotContainsString('R-FRACASO-', $engineJs);
        $this->assertStringNotContainsString('LGPDPPSO', $engineJs);
    }
}
