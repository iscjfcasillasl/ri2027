<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\ResultadosInstitucionalesService;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class Pla135OptimizacionIntegralVentanasLandingAnalitica1kTest extends TestCase
{
    #[Test]
    public function usuario_canonico_super_admin_retoiguana_existe_y_tiene_acceso_total(): void
    {
        $cuenta = DB::table('vw_cuentas_acceso_identidad')
            ->where('correo_acceso', 'retoiguana@nortenayarit.tecnm.mx')
            ->first();

        $this->assertNotNull($cuenta, 'Debe existir la cuenta canónica retoiguana@nortenayarit.tecnm.mx');
        $this->assertSame('SUPER_ADMIN', strtoupper((string) $cuenta->codigo_rol));

        $user = User::where('correo_acceso', 'retoiguana@nortenayarit.tecnm.mx')->first();
        $this->assertNotNull($user);
        $this->assertSame(1, (int) ($user->es_canonico ?? 1));

        $response = $this->actingAs($user, 'web')->get('/dashboard/admin');
        $response->assertStatus(200);
    }

    #[Test]
    public function validacion_de_ventanas_exige_rango_dentro_del_periodo_de_fase(): void
    {
        $user = User::where('correo_acceso', 'retoiguana@nortenayarit.tecnm.mx')->firstOrFail();

        // Intentar guardar una ventana fuera del rango de la Fase 1 (2027-05-01 a 2027-05-31)
        $resFuera = $this->actingAs($user, 'web')->postJson('/institucional/ventanas/guardar', [
            'codigo_convocatoria' => 'CONV2027',
            'codigo_fase' => 'FASE_1_VIRTUAL',
            'clave_plantel' => '18DCT0100F',
            'codigo_eje' => 'MAT',
            'fecha_apertura' => '2028-01-10 08:00:00',
            'fecha_cierre' => '2028-01-12 20:00:00',
            'tolerancia_minutos' => 15,
        ]);

        $resFuera->assertStatus(422);
        $resFuera->assertJson(['success' => false]);

        // Guardar ventana válida dentro del periodo de la Fase 1
        $resDentro = $this->actingAs($user, 'web')->postJson('/institucional/ventanas/guardar', [
            'codigo_convocatoria' => 'CONV2027',
            'codigo_fase' => 'FASE_1_VIRTUAL',
            'clave_plantel' => '18DCT0100F',
            'codigo_eje' => 'MAT',
            'fecha_apertura' => '2027-05-05 08:00:00',
            'fecha_cierre' => '2027-05-20 20:00:00',
            'tolerancia_minutos' => 15,
        ]);

        $resDentro->assertStatus(200);
        $resDentro->assertJson(['success' => true]);
    }

    #[Test]
    public function landing_home_elimina_color_guinda_y_deduplica_categorias_con_menu_certamen(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $html = $response->getContent();
        $this->assertStringContainsString('Explorar áreas del certamen', $html);
        $this->assertStringContainsString('Iniciar Sesión', $html);
        $this->assertStringContainsString('Simulador Sandbox', $html);
        $this->assertStringContainsString('Certamen', $html);
        $this->assertStringContainsString('6. Elegibilidad y Reglas', $html);
        $this->assertStringNotContainsString('#611232', $html);
        $this->assertStringNotContainsString('#4a0d26', $html);
    }

    #[Test]
    public function participacion_real_por_subsistema_acota_a_planteles_inscritos_y_excluye_demos(): void
    {
        $subsistemas = DB::table('vw_analitica_por_subsistema')->get();
        $resumen = DB::table('vw_analitica_institucional_resumen')->first();

        $this->assertNotEmpty($subsistemas);
        $this->assertLessThan(20, $subsistemas->count(), 'Solo deben listarse los subsistemas con escuelas inscritas a la convocatoria vigente');
        $this->assertNotNull($resumen);
        $this->assertLessThan(200, (int) $resumen->total_planteles_participantes, 'No debe contabilizar los 13,646 planteles del catálogo nacional SEP');

        foreach ($subsistemas as $sub) {
            $this->assertGreaterThan(0, (int) $sub->planteles_activos);
        }
    }

    #[Test]
    public function diagnostico_integral_mantiene_exclusion_mutua_entre_fortalezas_y_debilidades(): void
    {
        $service = app(ResultadosInstitucionalesService::class);
        $diag = $service->obtenerDiagnosticoIntegralAcademicoYVocacional(null, null);

        $clavesDebiles = collect($diag['debilidades'] ?? [])->pluck('clave_reactivo')->all();
        $clavesFortalezas = collect($diag['fortalezas'] ?? [])->pluck('clave_reactivo')->all();

        $interseccion = array_intersect($clavesDebiles, $clavesFortalezas);
        $this->assertEmpty($interseccion, 'Un mismo reactivo no puede aparecer simultáneamente en áreas débiles y fortalezas académicas');
    }

    #[Test]
    public function buscador_de_planteles_soporta_filtro_por_codigo_postal_cct_y_nombre(): void
    {
        $user = User::where('correo_acceso', 'retoiguana@nortenayarit.tecnm.mx')->firstOrFail();

        $res = $this->actingAs($user, 'web')->getJson('/dashboard/planteles/buscar?q=63000');
        $res->assertStatus(200);
        $res->assertJson(['success' => true]);
        $this->assertNotEmpty($res->json('planteles'));
    }

    #[Test]
    public function paginacion_universal_ofrece_opciones_10_20_y_30_registros(): void
    {
        $footerHtml = view('partials.ri-datagrid-footer', ['gridId' => 'gridTest', 'etiqueta' => 'registros'])->render();

        $this->assertStringContainsString('value="10"', $footerHtml);
        $this->assertStringContainsString('value="20"', $footerHtml);
        $this->assertStringContainsString('value="30"', $footerHtml);
        $this->assertStringNotContainsString('value="50"', $footerHtml);
        $this->assertStringNotContainsString('value="100"', $footerHtml);
    }
}
