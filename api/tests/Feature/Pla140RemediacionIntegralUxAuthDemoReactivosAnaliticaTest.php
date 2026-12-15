<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\RecuperacionContrasenaService;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class Pla140RemediacionIntegralUxAuthDemoReactivosAnaliticaTest extends TestCase
{
    #[Test]
    public function menu_certamen_tiene_z_index_sticky_y_temporizador_estable(): void
    {
        $css = (string) file_get_contents(public_path('css/theme-default.css'));
        $this->assertStringContainsString('z-index: 60;', $css);
        $this->assertStringContainsString('position: sticky;', $css);

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('programarCierre()', $html);
        $this->assertStringContainsString('z-[80]', $html);
    }

    #[Test]
    public function recuperar_y_restablecer_contrasena_usan_diseno_login_home_y_ocultan_datos_de_cuenta(): void
    {
        $resRec = $this->get(route('password.request'))->assertOk()->getContent();
        $this->assertStringContainsString('login-shell', $resRec);
        $this->assertStringContainsString('fondo_login_home.webp', $resRec);
        $this->assertStringContainsString('login-btn-volver', $resRec);
        $this->assertStringContainsString('login-logos-bar', $resRec);

        $svc = app(RecuperacionContrasenaService::class);
        $solicitud = $svc->solicitarRecuperacion('retoiguana@nortenayarit.tecnm.mx');
        $this->assertTrue($solicitud['exito'] ?? false);
        $token = basename((string) ($solicitud['enlace'] ?? ''));
        $this->assertNotEmpty($token);

        $resReset = $this->get(route('password.reset', ['token' => $token]))->assertOk()->getContent();
        $this->assertStringContainsString('login-shell', $resReset);
        $this->assertStringContainsString('fondo_login_home.webp', $resReset);
        $this->assertStringContainsString('login-logos-bar', $resReset);
        // Privacidad estricta: NO mostrar correo ni CURP en restablecimiento
        $this->assertStringNotContainsString('retoiguana@nortenayarit.tecnm.mx', $resReset);
        $this->assertStringNotContainsString('ITNN000101HNNSAD00', $resReset);
        $this->assertStringNotContainsString('CUENTA IDENTIFICADA', $resReset);
    }

    #[Test]
    public function google_oauth_actualiza_avatar_largo_y_lo_habilita_en_modelo_y_parcial(): void
    {
        $admin = User::where('curp', 'ITNN000101HNNSAD00')->firstOrFail();
        $avatarOriginal = $admin->getRawOriginal('avatar_url');
        $estiloOriginal = $admin->avatar_style;
        $urlLargaGoogle = 'https://lh3.googleusercontent.com/a/' . str_repeat('ACg8ocX', 45) . '=s96-c';

        DB::statement('CALL sp_actualizar_mfa_google_cuenta(?, ?, ?, ?, ?)', [
            $admin->curp,
            $admin->google_id,
            $urlLargaGoogle,
            '654321',
            now()->addMinutes(10)->format('Y-m-d H:i:s'),
        ]);
        DB::select('CALL sp_actualizar_estilo_avatar_usuario(?, ?)', [$admin->curp, 'google']);

        $admin->unsetRelation('preferencias');
        $admin->refresh();
        $this->assertSame($urlLargaGoogle, $admin->getRawOriginal('avatar_url'));
        $this->assertSame('google', $admin->tipo_avatar_efectivo);
        $this->assertSame($urlLargaGoogle, $admin->avatar_efectivo);

        // Probar estilo 'google' en parcial user-avatar con referrerpolicy="no-referrer"
        $htmlAvatar = view('partials.user-avatar', [
            'user' => $admin,
            'size' => 'md',
        ])->render();
        $this->assertStringContainsString('referrerpolicy="no-referrer"', $htmlAvatar);
        $this->assertStringContainsString($urlLargaGoogle, $htmlAvatar);

        // Restaurar estado original
        DB::statement('UPDATE cuentas_acceso SET avatar_url = ? WHERE curp = ?', [$avatarOriginal, $admin->curp]);
        DB::select('CALL sp_actualizar_estilo_avatar_usuario(?, ?)', [$admin->curp, $estiloOriginal ?: 'auto']);
    }

    #[Test]
    public function logo_dashboard_ampliado_sin_fondo_y_exclusion_demo_en_estudiantes_real(): void
    {
        $admin = User::where('curp', 'ITNN000101HNNSAD00')->firstOrFail();

        $dashHtml = $this->actingAs($admin, 'web')->get('/dashboard/admin')->assertOk()->getContent();
        $this->assertStringContainsString('w-14 h-14 sm:w-16 sm:h-16 object-contain shrink-0 bg-transparent', $dashHtml);
        $this->assertStringNotContainsString('header-logo-chip', $dashHtml);

        $estHtml = $this->actingAs($admin, 'web')->get('/dashboard/modulo/estudiantes')->assertOk()->getContent();
        $this->assertStringNotContainsString('JULIA DEMO', $estHtml);
        $this->assertStringNotContainsString('DEMO010101', $estHtml);
        $this->assertStringContainsString('camara-sin-fondo.js', $estHtml);
        $this->assertStringContainsString('max-w-5xl', $estHtml);
        $this->assertStringContainsString('alum_reg_cp', $estHtml);
    }

    #[Test]
    public function coordinadores_bloquea_curp_de_alumno_y_usa_encabezado_minimalista_con_domicilio(): void
    {
        $admin = User::where('curp', 'ITNN000101HNNSAD00')->firstOrFail();
        $curpAlumno = (string) DB::table('vw_curp_es_alumno')->value('curp');
        $this->assertNotEmpty($curpAlumno);

        $resConsulta = $this->actingAs($admin, 'web')
            ->getJson('/dashboard/coordinadores/consultar-curp?curp=' . urlencode($curpAlumno));
        $resConsulta->assertOk()
            ->assertJsonPath('es_alumno', true);

        $htmlCoord = $this->actingAs($admin, 'web')->get('/dashboard/modulo/coordinadores')->assertOk()->getContent();
        $this->assertStringContainsString('coord_codigo_postal', $htmlCoord);
        $this->assertStringContainsString('coord_calle', $htmlCoord);
        $this->assertStringNotContainsString('linear-gradient(135deg, #0d1b33 0%, #0f766e 65%', $htmlCoord);
    }

    #[Test]
    public function banco_reactivos_sin_letras_abcd_con_grid_modal_katex_y_nombres_cortos(): void
    {
        $admin = User::where('curp', 'ITNN000101HNNSAD00')->firstOrFail();

        $htmlBanco = $this->actingAs($admin, 'web')->get('/dashboard/modulo/banco-reactivos')->assertOk()->getContent();
        $this->assertStringContainsString('modalCapturarRespuesta', $htmlBanco);
        $this->assertStringContainsString('Sin incisos A/B/C/D', $htmlBanco);
        $this->assertStringContainsString('Conocimientos STEM', $htmlBanco);
        $this->assertStringContainsString('Psicométrico', $htmlBanco);

        $jsBanco = (string) file_get_contents(public_path('js/modulos/banco-reactivos.js'));
        $this->assertStringContainsString('nombreCortoEje', $jsBanco);
        $this->assertStringContainsString('renderizarGridRespuestasModal', $jsBanco);
        $this->assertStringContainsString('renderizarFormulasTabla', $jsBanco);
    }

    #[Test]
    public function reactivos_criticos_muestra_mayor_acierto_reporte_pedagogico_es_distinto_y_estado_situacional_tiene_graficas(): void
    {
        $admin = User::where('curp', 'ITNN000101HNNSAD00')->firstOrFail();

        // 1. Reactivos Críticos incluye Reactivos con Mayor Tasa de Acierto
        $htmlCrit = $this->actingAs($admin, 'web')->get('/dashboard/modulo/reactivos-criticos')->assertOk()->getContent();
        $this->assertStringContainsString('Reactivos críticos (Mayor tasa de error)', $htmlCrit);
        $this->assertStringContainsString('Reactivos con mayor tasa de acierto (Fortalezas)', $htmlCrit);
        $this->assertStringContainsString('tablaReactivosMayorAcierto', $htmlCrit);

        // 2. Reporte Pedagógico es una página completamente diferenciada (cero duplicidad)
        $htmlPed = $this->actingAs($admin, 'web')->get('/dashboard/modulo/reporte-pedagogico')->assertOk()->getContent();
        $this->assertStringContainsString('moduloReportePedagogico', $htmlPed);
        $this->assertStringContainsString('Diagnóstico Curricular y Orientaciones por Asignatura', $htmlPed);
        $this->assertStringContainsString('chartPedagogicoEjes', $htmlPed);
        $this->assertStringNotContainsString('tablaReactivosCriticos', $htmlPed);

        // 3. Estado Situacional tiene encabezado minimalista + 3 gráficas reales desde vistas SQL
        $htmlSit = $this->actingAs($admin, 'web')->get('/dashboard/modulo/estado-situacional')->assertOk()->getContent();
        $this->assertStringNotContainsString('ri-situacional-hero', $htmlSit);
        $this->assertStringContainsString('chartSituacionalEjes', $htmlSit);
        $this->assertStringContainsString('chartSituacionalReactivos', $htmlSit);
        $this->assertStringContainsString('chartSituacionalMacroareas', $htmlSit);
    }
}
