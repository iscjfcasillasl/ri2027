<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\AutenticacionSesionUnicaService;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

class AuditoriaIntegralDiezIteracionesPla115Test extends TestCase
{
    public function test_contraste_y_diseno_institucional_docs_main_en_landing_y_login(): void
    {
        $landing = $this->get('/');
        $landing->assertStatus(200);
        $landing->assertSee('bg-white text-slate-900', false);
        $landing->assertSee('site-nav', false);
        $landing->assertSee('welcome-panel', false);
        $landing->assertSee('career-card', false);
        $landing->assertSee('footer-contact', false);

        $login = $this->get('/login');
        $login->assertStatus(200);
        $login->assertSee(route('simulador.acceso'), false);
        $login->assertDontSee('cargarCredencialesDemo', false);
        $login->assertDontSee('P@55word&2027', false);

        $themeCss = (string) file_get_contents(public_path('css/theme-default.css'));
        $this->assertStringContainsString('#0f172a', $themeCss);
        $this->assertStringContainsString('--itnn-guinda', $themeCss);
        $this->assertStringNotContainsString(".login-hero {\n    background-color: var(--ri-marino-950);", $themeCss);
    }

    public function test_sandbox_aislado_desacoplado_y_bloquea_escrituras_oficiales(): void
    {
        $this->get('/simulador')->assertStatus(200)->assertSee('Simulador Oficial');
        $this->get('/sandbox')->assertStatus(200)->assertSee('Reiniciar Datos Sandbox Ahora');

        $respEnter = $this->get('/simulador?curp=DEMO010101HNNSDR02');
        $respEnter->assertRedirect('/dashboard/admin');
        $this->assertTrue((bool) session('es_sesion_sandbox'));

        // Intentar mutar configuración global de convocatoria desde Sandbox sigue bloqueado (403)
        $blockedConv = $this->postJson('/institucional/convocatoria/parametros/guardar', [
            'nombre' => 'Intento Sandbox',
            'fecha_inicio_inscripcion' => '2027-02-01',
            'fecha_cierre_inscripcion' => '2027-02-28',
        ]);
        $blockedConv->assertStatus(403);
        $blockedConv->assertJson(['sandbox_isolated' => true]);

        // En Sandbox SÍ se pueden elaborar reactivos vinculados al ámbito Demo
        $crearDemoReactivo = $this->postJson('/dashboard/banco-reactivos/crear', [
            'seccion' => 'stem',
            'codigo_asignatura' => 'MATEMATICAS',
            'planteamiento' => 'Reactivo operativo de práctica en Sandbox',
            'opciones' => [
                ['texto_opcion' => '4', 'es_correcta' => true],
                ['texto_opcion' => '5', 'es_correcta' => false],
                ['texto_opcion' => '6', 'es_correcta' => false],
                ['texto_opcion' => '7', 'es_correcta' => false],
            ],
        ]);
        $crearDemoReactivo->assertStatus(201)->assertJson(['success' => true]);

        // En Sandbox está prohibido editar reactivos reales de producción
        $blockedProdReactivo = $this->postJson('/dashboard/banco-reactivos/REA_AJENO_01/actualizar', [
            'seccion' => 'stem',
            'planteamiento' => 'Intento de alteración sobre reactivo oficial',
        ]);
        $blockedProdReactivo->assertStatus(403)->assertJson(['sandbox_isolated' => true]);

        // En Sandbox está terminantemente prohibido modificar contraseñas
        $blockedPassword = $this->postJson('/recuperar-contrasena', [
            'identificador' => 'demo.director@retoiguana.mx',
        ]);
        $blockedPassword->assertStatus(403)->assertJson(['sandbox_password_locked' => true]);

        $reset = $this->postJson('/sandbox/reiniciar');
        $reset->assertStatus(200)->assertJson(['success' => true]);
    }

    public function test_logout_destruye_sesion_web_token_bd_y_lista_negra_jwt(): void
    {
        $admin = User::where('curp', 'ADMI010101HNNSXX01')->firstOrFail();

        // 1. Sesión web con token único en BD
        $this->actingAs($admin, 'web');
        $tokenSesion = app(AutenticacionSesionUnicaService::class)->registrarInicioSesion($admin);
        $this->assertNotEmpty($tokenSesion);

        $logoutResp = $this->post('/logout');
        $logoutResp->assertRedirect(route('inicio'));
        $cacheHeader = strtolower((string) $logoutResp->headers->get('Cache-Control', ''));
        $this->assertStringContainsString('no-store', $cacheHeader);
        $this->assertFalse(auth('web')->check());

        $tokenEnBd = User::where('curp', 'ADMI010101HNNSXX01')
            ->value('token_sesion_activa');
        $this->assertNull($tokenEnBd);

        // 2. Token JWT emitido -> logout -> reutilización rechazada con 401
        $jwt = JWTAuth::fromUser($admin);
        app(AutenticacionSesionUnicaService::class)->registrarInicioSesion($admin, 'jwt_' . substr($jwt, 0, 12));

        $this->withHeader('Authorization', 'Bearer ' . $jwt)
            ->getJson('/api/perfil')
            ->assertStatus(200);

        $this->withHeader('Authorization', 'Bearer ' . $jwt)
            ->postJson('/api/logout')
            ->assertStatus(200);

        $this->withHeader('Authorization', 'Bearer ' . $jwt)
            ->getJson('/api/perfil')
            ->assertStatus(401);

        // 3. Sin autenticación, cabecera forjada X-User-Curp no otorga acceso
        auth()->forgetGuards();
        $this->withHeader('X-User-Curp', 'ADMI010101HNNSXX01')
            ->postJson('/dashboard/banco-reactivos/crear', ['seccion' => 'stem'])
            ->assertStatus(401);
    }

    public function test_convocatoria_sp_guardar_parametros_y_validaciones(): void
    {
        $admin = User::where('curp', 'ADMI010101HNNSXX01')->firstOrFail();
        $original = DB::table('vw_convocatorias_activas')->first();
        $this->assertNotNull($original);
        $this->assertSame(1, (int) $original->activo);

        // Rechaza exceso de longitud (>150 chars según convocatorias.nombre varchar(150))
        $this->actingAs($admin, 'web')
            ->postJson('/institucional/convocatoria/parametros/guardar', [
                'nombre' => str_repeat('A', 165),
                'fecha_inicio_inscripcion' => '2027-02-01',
                'fecha_cierre_inscripcion' => '2027-02-28',
            ])
            ->assertStatus(422);

        // Guardado válido persiste en convocatorias mediante SP corregido
        $resOk = $this->actingAs($admin, 'web')
            ->postJson('/institucional/convocatoria/parametros/guardar', [
                'nombre' => $original->nombre,
                'periodo' => $original->periodo ?? 'Enero - Junio 2027',
                'lema' => $original->lema ?? 'Descubre tu talento, impulsa tu futuro',
                'sede_campus' => 'Campus Ruiz, Nayarit, México',
                'objetivo_general' => $original->objetivo_general ?? 'Fomentar vocaciones STEM.',
                'fecha_inicio_inscripcion' => (string) $original->fecha_inicio_inscripcion,
                'fecha_cierre_inscripcion' => (string) $original->fecha_cierre_inscripcion,
                'fecha_evento' => (string) $original->fecha_evento,
                'permite_registro' => (int) ($original->permite_registro ?? 1),
            ]);

        $resOk->assertStatus(200)->assertJson(['success' => true]);
    }

    public function test_navegacion_spa_mision_instinto_y_rbac_estricto_por_rol(): void
    {
        $alumno = User::where('curp', 'DEMO010101HNNSAL01')->firstOrFail();

        // Carga modular dentro de <main> sin HTML completo
        $misionMod = $this->actingAs($alumno, 'web')
            ->getJson('/dashboard/modulo/mision-instinto');
        $misionMod->assertStatus(200);
        $html = (string) ($misionMod->json('html') ?? '');
        $this->assertStringContainsString('misionInstintoCanvas', $html);
        $this->assertStringNotContainsString('<html', $html);

        // El sidebar del alumno apunta a SPA data-modulo y oculta administración (CSP estricto sin inline onclick)
        $dashAlumno = $this->actingAs($alumno, 'web')->get('/dashboard/admin');
        $dashAlumno->assertStatus(200);
        $dashAlumno->assertSee('data-modulo="mision-instinto"', false);

        // Bloqueo RBAC estricto para Alumno
        foreach (['auditoria', 'perfil-institucional', 'fases-convocatoria', 'banco-reactivos', 'usuarios', 'roles'] as $modProhibido) {
            $this->actingAs($alumno, 'web')
                ->getJson("/dashboard/modulo/{$modProhibido}")
                ->assertStatus(403);
        }
        $this->actingAs($alumno, 'web')->getJson('/admin/stats')->assertStatus(403);

        // Docente evaluador puede ver banco-reactivos pero no auditoría ni usuarios
        $evaluador = User::where('curp', 'DEMO010101HNNSEV04')->firstOrFail();
        $this->actingAs($evaluador, 'web')->getJson('/dashboard/modulo/banco-reactivos')->assertStatus(200);
        $this->actingAs($evaluador, 'web')->getJson('/dashboard/modulo/auditoria')->assertStatus(403);
        $this->actingAs($evaluador, 'web')->getJson('/dashboard/modulo/usuarios')->assertStatus(403);
    }

    public function test_analitica_real_sin_valores_ficticios_en_departamentos_y_stats(): void
    {
        $admin = User::where('curp', 'ADMI010101HNNSXX01')->firstOrFail();

        $stats = $this->actingAs($admin, 'web')->getJson('/admin/stats');
        $stats->assertStatus(200);
        $stats->assertJsonStructure([
            'alumnos',
            'evaluadores',
            'coordinadores',
            'reactivos',
            'encurso',
            'finalizados',
            'analitica' => [
                'promedio_general',
                'planteles_activos',
                'reactivos_criticos',
                'evaluaciones_psi',
                'subsistemas',
                'ejes',
            ],
        ]);

        $planeacionMod = $this->actingAs($admin, 'web')
            ->getJson('/dashboard/modulo/metricas-planeacion');
        $planeacionMod->assertStatus(200);
        $html = (string) ($planeacionMod->json('html') ?? '');
        $this->assertStringNotContainsString('13,642', $html);
        $this->assertStringNotContainsString('85.4%', $html);
        $this->assertStringNotContainsString('72.1%', $html);
        $this->assertStringNotContainsString('118.5 CI', $html);
    }
}
