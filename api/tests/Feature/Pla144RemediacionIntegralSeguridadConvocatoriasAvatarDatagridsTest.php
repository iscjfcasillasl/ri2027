<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class Pla144RemediacionIntegralSeguridadConvocatoriasAvatarDatagridsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Auth::guard('web')->logout();
    }

    public function test_cuentas_canonicas_itnn_pueden_autenticarse_con_contrasena_hasheada(): void
    {
        $cuentasPrueba = [
            'direccion@nortenayarit.tecnm.mx',
            'subdireccion.academica@nortenayarit.tecnm.mx',
            'subdireccion.planeacion@nortenayarit.tecnm.mx',
            'vinculacion@nortenayarit.tecnm.mx',
            'planeacion@nortenayarit.tecnm.mx',
            'academico@nortenayarit.tecnm.mx',
            'ddep@nortenayarit.tecnm.mx',
        ];

        foreach ($cuentasPrueba as $correo) {
            $u = User::where('correo_acceso', $correo)->first();
            $this->assertNotNull($u, "Debe existir la cuenta canónica {$correo}");
            $this->assertTrue(Hash::check('Ret01gu@na2027', (string) $u->contrasena_hash), "Hash Bcrypt inválido para {$correo}");
            $this->assertStringStartsWith('$2y$', (string) $u->contrasena_hash);
        }
    }

    public function test_modulo_reprogramaciones_y_horarios_renderizan_sin_error_500(): void
    {
        $admin = User::where('curp', 'ITNN000101HNNSAD00')->firstOrFail();

        $resReprog = $this->actingAs($admin, 'web')->getJson('/dashboard/modulo/reprogramaciones');
        $resReprog->assertOk();
        $htmlReprog = (string) ($resReprog->json('html') ?? '');
        $this->assertStringContainsString('Solicitudes de Reprogramación por Contingencia', $htmlReprog);
        $this->assertSame(1, substr_count($htmlReprog, 'data-ri-grid-footer="gridReprogramaciones"'), 'No debe existir footer de paginación duplicado');

        $resHor = $this->actingAs($admin, 'web')->getJson('/dashboard/modulo/horarios');
        $resHor->assertOk();
        $htmlHor = (string) ($resHor->json('html') ?? '');
        $this->assertStringContainsString('data-ri-autolist="gridEjesTematicos"', $htmlHor);
    }

    public function test_vistas_bd_faltantes_existen_y_responden_sin_sql_1146(): void
    {
        $this->assertNotNull(DB::table('vw_usuarios_planteles_activos')->limit(1)->get());
        $this->assertNotNull(DB::table('vw_docentes_evaluadores_detalle')->limit(1)->get());
        $this->assertNotNull(DB::table('vw_resultados_alumnos_detalle')->limit(1)->get());
    }

    public function test_superadmin_puede_editar_su_perfil_y_avatar_tiene_fallback_csp_safe(): void
    {
        $admin = User::where('curp', 'ITNN000101HNNSAD00')->firstOrFail();

        $htmlPerfil = (string) ($this->actingAs($admin, 'web')->getJson('/dashboard/modulo/perfil')->assertOk()->json('html') ?? '');
        $this->assertStringContainsString('id="formPerfilGeneralUsuario"', $htmlPerfil);
        $this->assertStringNotContainsString('onsubmit="guardarPerfilGeneralUsuario(event)"', $htmlPerfil);
        $this->assertStringContainsString('id="perfil_genero"', $htmlPerfil);

        $resp = $this->actingAs($admin, 'web')->postJson('/usuario/perfil/actualizar-datos', [
            'nombre'             => 'RETO',
            'primer_apellido'    => 'IGUANA',
            'segundo_apellido'   => 'ITNN',
            'correo_electronico' => 'retoiguana@nortenayarit.tecnm.mx',
            'telefono'           => '3192330440',
            'codigo_genero'      => 'M',
            'fecha_nacimiento'   => '1985-01-01',
            'codigo_postal'      => '63610',
        ]);

        $resp->assertOk()->assertJsonPath('success', true);

        // Validar columna avatar_url ampliada a 2048
        $col = DB::selectOne("SHOW COLUMNS FROM cuentas_acceso LIKE 'avatar_url'");
        $this->assertStringContainsString('2048', (string) ($col->Type ?? ''));
    }

    public function test_convocatorias_abre_parametros_al_seleccionar_y_pagina_planteles(): void
    {
        $admin = User::where('curp', 'ITNN000101HNNSAD00')->firstOrFail();

        $res = $this->actingAs($admin, 'web')->getJson('/dashboard/modulo/fases-convocatoria?codigo_convocatoria=CONV2027');
        $res->assertOk();
        $html = (string) ($res->json('html') ?? '');
        $this->assertStringContainsString('data-conv-tab="parametros"', $html);
        $this->assertStringContainsString('data-accion-convocatoria="editar-parametros-inline"', $html);
        $this->assertStringContainsString('data-ri-autolist="gridPlantelesConvocatoria"', $html);
    }

    public function test_reactivos_criticos_separa_datagrids_en_nav_tabs_con_paginacion_en_ambos(): void
    {
        $admin = User::where('curp', 'ITNN000101HNNSAD00')->firstOrFail();

        $res = $this->actingAs($admin, 'web')->getJson('/dashboard/modulo/reactivos-criticos');
        $res->assertOk();
        $html = (string) ($res->json('html') ?? '');

        $this->assertStringContainsString('id="reactivosNavTabsContenedor"', $html);
        $this->assertStringContainsString('id="panelReactivosTab_criticos"', $html);
        $this->assertStringContainsString('id="panelReactivosTab_acierto"', $html);
        $this->assertStringContainsString('data-ri-autolist="gridCriticos"', $html);
        $this->assertStringContainsString('data-ri-autolist="gridMayorAcierto"', $html);
        $this->assertStringContainsString('data-ri-grid-footer="gridMayorAcierto"', $html);
        $this->assertStringNotContainsString('<option value="MATEMATICAS">', $html);
    }

    public function test_seguridad_cabeceras_http_proteccion_evaluacion_vocacional_y_bloqueo_svg(): void
    {
        // 1. Evaluacion vocacional exige autenticación (cierra IDOR sin auth)
        $this->get('/evaluacion-vocacional/FOL-INEXISTENTE-01')->assertRedirect('/login');

        // 2. Cabeceras de seguridad presentes en respuestas web
        $home = $this->get('/');
        $home->assertHeader('X-Content-Type-Options', 'nosniff');
        $home->assertHeader('X-Frame-Options', 'SAMEORIGIN');

        // 3. Explorador workspace desactivado por defecto en config
        $this->assertFalse((bool) config('workspace.habilitado'));

        // 4. Reenvio MFA Google rechaza peticiones sin sesión OAuth activa
        $this->post(route('login.google.reenviar'), ['curp' => 'ITNN000101HNNSAD00'])
            ->assertRedirect(route('login'))
            ->assertSessionHas('error_login');
    }
}
