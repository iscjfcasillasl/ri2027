<?php

namespace Tests\Feature;

use App\Domains\Reconocimientos\Services\DynamicTokenHydratorService;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Spec026CeroDatosQuemadosBdYSandboxRealTest extends TestCase
{
    private function obtenerSuperAdmin(): User
    {
        $user = User::where('codigo_rol', 'SUPER_ADMIN')->first()
            ?? User::where('codigo_rol', 'ADM')->first()
            ?? User::first();
        $this->assertNotNull($user);

        return $user;
    }

    public function test_sandbox_se_hidrata_desde_bd_real_sin_valeria_sofia_quemada(): void
    {
        /** @var DynamicTokenHydratorService $hydrator */
        $hydrator = app(DynamicTokenHydratorService::class);
        $datos = $hydrator->obtenerDatosSandbox();

        $this->assertNotSame('VALERIA SOFÍA MENDOZA RODRÍGUEZ', (string) ($datos['destinatario']['nombre_completo'] ?? ''));
        $this->assertNotEmpty($datos['institucion']['nombre_oficial'] ?? '');
        $this->assertNotEmpty($datos['convocatoria']['nombre'] ?? '');
        $this->assertNotEmpty($datos['destinatario']['curp'] ?? '');

        $clavesSandbox = DB::table('vw_planteles_sandbox')->pluck('clave_plantel')->all();
        if ($clavesSandbox !== [] && ! empty($datos['plantel']['cct'])) {
            $this->assertContains($datos['plantel']['cct'], $clavesSandbox, 'El plantel del contexto sandbox debe provenir de vw_planteles_sandbox.');
        }
    }

    public function test_vistas_sin_datos_quemados_ni_consultas_directas_a_tablas_base(): void
    {
        $soporteHtml = view('dashboard.modulos.seccion_soporte_ayuda')->render();
        $this->assertStringNotContainsString('retoiguana@nortenayarit.tecnm.mx', $soporteHtml);
        $this->assertStringNotContainsString('3192320140', $soporteHtml);

        $resBlade = (string) file_get_contents(resource_path('views/dashboard/modulos/seccion_resultados.blade.php'));
        $this->assertStringNotContainsString("DB::table('examenes_hechos", $resBlade);
        $this->assertStringNotContainsString('DITN010101HNNDIR01', $resBlade);
        $this->assertStringNotContainsString('18DCT0100F', $resBlade);

        $alumBlade = (string) file_get_contents(resource_path('views/dashboard/modulos/seccion_alumnos.blade.php'));
        $this->assertStringNotContainsString("DB::table('ejes_conocimiento')", $alumBlade);
    }

    public function test_smoke_http_200_en_todos_los_modulos_criticos_del_dashboard(): void
    {
        $admin = $this->obtenerSuperAdmin();
        $modulos = [
            'reportes',
            'publicaciones',
            'perfil-institucional',
            'plantillas-documentos',
            'resultados',
            'participacion',
            'subsistemas',
            'conversion',
            'reporte-pedagogico',
            'soporte',
        ];

        foreach ($modulos as $mod) {
            $resp = $this->actingAs($admin)->get('/dashboard/modulo/' . $mod);
            $resp->assertStatus(200, "El módulo /dashboard/modulo/{$mod} devolvió HTTP {$resp->status()} en lugar de 200.");
        }

        // Verificar también rol ALUM en /dashboard/modulo/resultados (cubre vw_resultados_alumnos_detalle)
        $alum = User::where('codigo_rol', 'ALUM')->first();
        if ($alum) {
            $this->actingAs($alum)->get('/dashboard/modulo/resultados')->assertStatus(200);
        }

        // Verificar resolución de correo por plantel en notificación directa (vw_planteles_detalle_completo.correo_contacto)
        $plantelConCorreo = DB::table('vw_planteles_detalle_completo')
            ->where(function ($q) {
                $q->whereNotNull('correo_contacto')->orWhereNotNull('director_correo');
            })
            ->value('clave_plantel');
        if ($plantelConCorreo) {
            $this->actingAs($admin)->postJson('/api/v1/publications/notificacion-directa', [
                'codigo_evento' => 'VALIDACION_PLANTEL_DIRECTOR',
                'clave_plantel' => $plantelConCorreo,
                'variables'     => ['estatus' => 'VALIDADO'],
            ])->assertStatus(201);
        }
    }
}
