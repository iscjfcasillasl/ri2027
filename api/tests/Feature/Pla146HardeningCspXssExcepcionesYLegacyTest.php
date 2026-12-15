<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\HtmlSanitizerService;
use App\Support\ErrorSeguro;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class Pla146HardeningCspXssExcepcionesYLegacyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Auth::guard('web')->logout();
    }

    public function test_html_sanitizer_bloquea_xss_evasivos_y_preserva_formato_valido(): void
    {
        $san = app(HtmlSanitizerService::class);

        $peligroso = '<p>Fórmula <strong>x<sup>2</sup></strong><img/src=x onerror=alert(1)><svg/onload=alert(2)><script>evil()</script><a href="javascript:alert(3)">click</a></p>';
        $limpio = $san->sanitizar($peligroso);

        $this->assertStringContainsString('<strong>x<sup>2</sup></strong>', $limpio);
        $this->assertStringNotContainsString('onerror', strtolower($limpio));
        $this->assertStringNotContainsString('onload', strtolower($limpio));
        $this->assertStringNotContainsString('<script', strtolower($limpio));
        $this->assertStringNotContainsString('<svg', strtolower($limpio));
        $this->assertStringNotContainsString('javascript:', strtolower($limpio));
    }

    public function test_error_seguro_oculta_sql_crudo_y_preserva_reglas_de_negocio_1644(): void
    {
        $sqlErr = new \RuntimeException("SQLSTATE[42S02]: Base table or view not found: 1146 Table 'reto_iguanas_v2.secreta' doesn't exist (SQL: select * from secreta)");
        $msgSql = ErrorSeguro::mensajeSeguro($sqlErr, 'Error interno seguro.');
        $this->assertSame('Error interno seguro.', $msgSql);

        $negocioErr = new \RuntimeException("SQLSTATE[45000]: <<Unknown error>>: 1644 [422] La convocatoria ya concluyó. (Connection: mysql, SQL: CALL sp_test())");
        $msgNeg = ErrorSeguro::mensajeSeguro($negocioErr, 'Error interno seguro.');
        $this->assertSame('La convocatoria ya concluyó.', $msgNeg);
    }

    public function test_logout_rechaza_get_para_prevenir_csrf_logout(): void
    {
        $this->get('/logout')->assertStatus(405);
    }

    public function test_rutas_v1_planteles_mutantes_exigen_autenticacion(): void
    {
        $this->postJson('/api/v1/planteles/activar', ['clave_plantel' => '18DCT0100F'])->assertStatus(401);
        $this->putJson('/api/v1/planteles/actualizar', ['clave_plantel' => '18DCT0100F'])->assertStatus(401);
    }

    public function test_paginacion_obligatoria_en_delegacion_mision_y_arcade_ranking(): void
    {
        $admin = User::where('curp', 'ITNN000101HNNSAD00')->firstOrFail();

        $resAlum = $this->actingAs($admin, 'web')->getJson('/dashboard/modulo/estudiantes');
        $resAlum->assertOk();
        $this->assertStringContainsString('data-ri-grid-footer="gridDelegacionMision"', (string) ($resAlum->json('html') ?? ''));

        $resMision = $this->actingAs($admin, 'web')->getJson('/dashboard/modulo/mision-instinto');
        $resMision->assertOk();
        $this->assertStringContainsString('data-ri-grid-footer="gridArcadeRanking"', (string) ($resMision->json('html') ?? ''));
    }

    public function test_planteles_ems_controller_compactado_sin_corrupcion_de_lineas_en_blanco(): void
    {
        $path = app_path('Http/Controllers/PlantelesEmsController.php');
        $lines = count(file($path) ?: []);
        $this->assertLessThan(6000, $lines, 'PlantelesEmsController debe estar limpio sin 16k líneas en blanco corruptas.');
    }
}
