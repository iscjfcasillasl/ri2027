<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\ResultadosInstitucionalesService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class TiposUsuarioYResultadosScopedTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * Valida que exista un solo login unificado y que todos los perfiles converjan en el dashboard de la plataforma.
     */
    public function test_login_unificado_permite_acceso_a_cualquier_rol_y_converge_en_dashboard(): void
    {
        // 1. Director EMS
        $respDirector = $this->post('/login', [
            'identificador' => 'director.cbta@nortenayarit.tecnm.mx',
            'password' => 'Director#2027',
            'codigo_mfa' => '123456',
        ]);
        $respDirector->assertRedirect('/dashboard/admin');
        $this->assertTrue(Auth::guard('web')->check());
        $userDirector = Auth::guard('web')->user();
        $this->assertEquals('DIR_PLANT', $userDirector->codigo_rol);
        $this->assertNotEmpty($userDirector->clave_plantel_asignada);
        Auth::guard('web')->logout();

        // 2. Super Admin
        $respAdmin = $this->post('/login', [
            'identificador' => 'admin_service@nortenayarit.tecnm.mx',
            'password' => 'Macm1979@Ana',
            'codigo_mfa' => '123456',
        ]);
        $respAdmin->assertRedirect('/dashboard/admin');
        $this->assertTrue(Auth::guard('web')->check());
        $this->assertEquals('ADM', Auth::guard('web')->user()->codigo_rol);
        Auth::guard('web')->logout();
    }

    /**
     * Valida que el endpoint de catálogo de tipos de usuario retorne los 9 perfiles institucionales solicitados.
     */
    public function test_catalogo_tipos_usuario_retorna_todos_los_perfiles_requeridos_con_permisos(): void
    {
        // Anónimos deben recibir 401 tras bloqueo de catálogo interno en WS1
        $this->getJson('/institucional/tipos-usuario')->assertStatus(401);

        $superAdmin = User::whereIn('codigo_rol', ['SUPER_ADMIN', 'ADM'])->firstOrFail();
        $response = $this->actingAs($superAdmin, 'web')->getJson('/institucional/tipos-usuario');

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'total_perfiles' => 9,
        ]);

        $rolesEsperados = [
            'SUPER_ADMIN',
            'DIR_ITNN',
            'DIR_EMS',
            'DOC_EVAL',
            'ALUM',
            'DPTO_VINC',
            'DPTO_PLAN',
            'DPTO_ACAD',
            'SUB_ACAD'
        ];

        $perfiles = $response->json('tipos_usuario');
        $codigosObtenidos = array_column($perfiles, 'codigo_rol');

        foreach ($rolesEsperados as $rol) {
            $this->assertContains($rol, $codigosObtenidos, "El catálogo debe contener el perfil {$rol}");
        }

        // Validar que Director EMS especifique exactamente los permisos solicitados
        $directorEms = collect($perfiles)->firstWhere('codigo_rol', 'DIR_EMS');
        $this->assertNotNull($directorEms);
        $permisosEms = implode(' ', $directorEms['permisos']);
        $this->assertStringContainsString('Docentes de su plantel', $permisosEms);
        $this->assertStringContainsString('Alumnos inscritos de su plantel', $permisosEms);
        $this->assertStringContainsString('Resultados de exámenes de sus alumnos', $permisosEms);
        $this->assertStringContainsString('Resultados de razonamiento lógico de sus alumnos', $permisosEms);
        $this->assertStringContainsString('Preferencias vocacionales de sus alumnos', $permisosEms);
        $this->assertStringContainsString('Personal docente designado como evaluador', $permisosEms);
    }

    /**
     * Valida que un Director EMS reciba exclusivamente los resultados de exámenes de su propio plantel.
     */
    public function test_director_ems_recibe_resultados_estrictamente_delimitados_a_su_institucion(): void
    {
        $director = User::whereIn('codigo_rol', ['DIR_EMS', 'DIR_PLANT'])->first();
        $this->assertNotNull($director, 'Debe existir un usuario Director EMS para la prueba');

        $clavePlantel = $director->clave_plantel_asignada ?? '18DIT0001A';

        $response = $this->actingAs($director, 'web')
            ->getJson('/institucional/resultados');

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $resultados = $response->json('resultados');

        // Todo resultado devuelto debe pertenecer forzosamente al plantel asignado
        foreach ($resultados as $resultado) {
            $this->assertEquals(
                $clavePlantel,
                $resultado['clave_plantel'],
                "Regla de aislamiento: Director EMS no debe ver resultados de otros planteles"
            );
        }
    }

    /**
     * Valida que un Super Admin pueda consultar los resultados institucionales a nivel global.
     */
    public function test_super_admin_recibe_resultados_institucionales_globales(): void
    {
        $superAdmin = User::whereIn('codigo_rol', ['SUPER_ADMIN', 'ADM'])->first();
        $this->assertNotNull($superAdmin);

        $response = $this->actingAs($superAdmin, 'web')
            ->getJson('/institucional/resultados');

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);
        $this->assertIsArray($response->json('resultados'));
    }

    /**
     * Valida que el Director EMS consulte las evaluaciones psicométricas de IQ y RIASEC de sus alumnos con carreras afines.
     */
    public function test_director_ems_recibe_evaluaciones_iq_y_vocacionales_unicamente_de_sus_alumnos(): void
    {
        $director = User::whereIn('codigo_rol', ['DIR_EMS', 'DIR_PLANT'])->first();
        $clavePlantel = $director?->clave_plantel_asignada ?? '18DIT0001A';

        $response = $this->actingAs($director, 'web')
            ->getJson('/institucional/evaluaciones-iq-vocacional');

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $evaluaciones = $response->json('evaluaciones');
        $this->assertIsArray($evaluaciones);

        foreach ($evaluaciones as $eval) {
            $this->assertEquals($clavePlantel, $eval['clave_plantel']);
            $this->assertNotEmpty($eval['carreras_afines_itnn']);
        }
    }

    /**
     * Valida que el Director EMS consulte su plantilla de docentes y la distinción de evaluadores acreditados.
     */
    public function test_director_ems_recibe_docentes_de_su_plantel_con_distincion_de_evaluadores_acreditados(): void
    {
        $director = User::whereIn('codigo_rol', ['DIR_EMS', 'DIR_PLANT'])->first();
        $clavePlantel = $director?->clave_plantel_asignada ?? '18DIT0001A';

        $response = $this->actingAs($director, 'web')
            ->getJson('/institucional/docentes-evaluadores');

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $docentes = $response->json('docentes');
        $this->assertIsArray($docentes);

        foreach ($docentes as $docente) {
            $this->assertEquals($clavePlantel, $docente['clave_plantel']);
            $this->assertArrayHasKey('es_evaluador_acreditado', $docente);
        }
    }

    /**
     * Valida que el Director EMS consulte el padrón de alumnos inscritos delimitado a su institución.
     */
    public function test_director_ems_recibe_alumnos_inscritos_de_su_institucion(): void
    {
        $director = User::whereIn('codigo_rol', ['DIR_EMS', 'DIR_PLANT'])->first();
        $clavePlantel = $director?->clave_plantel_asignada ?? '18DIT0001A';

        $response = $this->actingAs($director, 'web')
            ->getJson('/institucional/alumnos');

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $alumnos = $response->json('alumnos');
        $this->assertIsArray($alumnos);

        foreach ($alumnos as $alumno) {
            $this->assertEquals($clavePlantel, $alumno['clave_plantel']);
        }
    }

    /**
     * Valida que la carga asíncrona del módulo tipos-usuario renderice la matriz de roles y el conmutador de simulación.
     */
    public function test_carga_asincrona_modulo_tipos_usuario_renderiza_matriz_rbac(): void
    {
        $superAdmin = User::whereIn('codigo_rol', ['SUPER_ADMIN', 'ADM'])->first();

        $response = $this->actingAs($superAdmin, 'web')
            ->get('/dashboard/modulo/tipos-usuario', [
                'HTTP_ACCEPT' => 'application/json',
                'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest'
            ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true, 'modulo' => 'tipos-usuario']);
        $html = $response->json('html');

        $this->assertStringContainsString('Roles y Permisos Institucionales', $html);
        $this->assertStringContainsString('Simulador de Perfiles', $html);
        $this->assertStringContainsString('Matriz de Permisos', $html);
        $this->assertStringContainsString('Super Admin', $html);
        $this->assertStringContainsString('Director EMS', $html);
    }

    /**
     * Valida que la carga asíncrona del módulo de resultados renderice los datos reales y no un placeholder.
     */
    public function test_carga_asincrona_modulo_resultados_renderiza_tabla_real(): void
    {
        $superAdmin = User::whereIn('codigo_rol', ['SUPER_ADMIN', 'ADM'])->first();

        $response = $this->actingAs($superAdmin, 'web')
            ->get('/dashboard/modulo/resultados', [
                'HTTP_ACCEPT' => 'application/json',
                'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest'
            ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true, 'modulo' => 'resultados']);
        $html = $response->json('html');

        $this->assertStringContainsString('Resultados Oficiales Dictaminados', $html);
        $this->assertStringContainsString('tablaResultadosExamen', $html);
        $this->assertStringNotContainsString('Contenido Modular Cargado Correctamente', $html);
    }

    /**
     * Valida que la carga asíncrona del módulo psicometrico-vocacional renderice diagnósticos de IQ y afinidad ITNN.
     */
    public function test_carga_asincrona_modulo_psicometrico_vocacional_renderiza_iq_y_carreras_itnn(): void
    {
        $superAdmin = User::whereIn('codigo_rol', ['SUPER_ADMIN', 'ADM'])->first();

        $response = $this->actingAs($superAdmin, 'web')
            ->get('/dashboard/modulo/psicometrico-vocacional', [
                'HTTP_ACCEPT' => 'application/json',
                'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest'
            ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true, 'modulo' => 'psicometrico-vocacional']);
        $html = $response->json('html');

        $this->assertStringContainsString('Psicometría y Orientación Vocacional STEM ITNN', $html);
        $this->assertStringContainsString('tablaEvaluacionesIq', $html);
        $this->assertStringNotContainsString('Ingeniería en TIC', $html);
    }

    /**
     * Valida que la simulación de perfil permita alternar roles a usuarios autorizados.
     */
    public function test_simulacion_perfil_permite_alternar_roles(): void
    {
        $superAdmin = User::whereIn('codigo_rol', ['SUPER_ADMIN', 'ADM'])->first();

        $response = $this->actingAs($superAdmin, 'web')
            ->postJson('/institucional/simular-perfil', [
                'codigo_rol' => 'DIR_EMS',
            ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'rol_simulado' => 'DIR_EMS',
        ]);
    }
}
