<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DataGridPaginacionYAsignacionPlantelTest extends TestCase
{
    /**
     * Valida que todos los usuarios demo sandbox estén asignados al plantel demo en UEMSTIS.
     */
    public function test_usuarios_demo_estan_asignados_a_plantel_demo_en_mismo_subsistema(): void
    {
        $demos = DB::table('vw_usuarios_roles_asignacion')
            ->where('curp', 'like', 'DEMO%')
            ->get();

        $this->assertNotEmpty($demos, 'Deben existir usuarios demo en la base de datos.');

        foreach ($demos as $demo) {
            $this->assertEquals(
                '18DCT0100F',
                $demo->clave_plantel,
                "El usuario demo {$demo->curp} debe estar asignado al plantel demo 18DCT0100F"
            );
            $this->assertEquals(
                'UEMSTIS',
                $demo->codigo_subsistema,
                "El subsistema del usuario demo {$demo->curp} debe ser UEMSTIS"
            );
        }
    }

    /**
     * Valida que el endpoint de asignación de plantel funcione y registre la relación correctamente.
     */
    public function test_endpoint_asignar_plantel_a_usuario_persiste_correctamente(): void
    {
        $admin = User::where('curp', 'ADMI010101HNNSXX01')->first();
        $this->assertNotNull($admin, 'El usuario super admin debe existir.');

        $this->withoutExceptionHandling();

        $alumnoDemo = 'DEMO010101HNNSAL01';
        $plantelDestino = '18DCT0100F';

        $response = $this->actingAs($admin)
            ->postJson('/dashboard/rbac/usuarios/asignar-plantel', [
                'curp_objetivo' => $alumnoDemo,
                'clave_plantel' => $plantelDestino,
                'es_principal'  => true,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        // Verificar en usuario_planteles
        $relacion = DB::table('usuario_planteles')
            ->where('curp', $alumnoDemo)
            ->where('clave_plantel', $plantelDestino)
            ->first();

        $this->assertNotNull($relacion, 'La relación usuario_planteles debe haberse registrado.');
        $this->assertEquals(1, $relacion->es_principal);
    }

    /**
     * Valida que las plantillas de data-grid cumplan con la Sección 12 (PLA-069):
     * - Presencia de .ri-datagrid-footer
     * - Selector de filas con valor 10 por defecto
     * - Opciones 10, 25, 50, 100
     */
    public function test_vistas_datagrid_cumplen_norma_seccion_12_paginacion(): void
    {
        $admin = User::where('curp', 'ADMI010101HNNSXX01')->first();

        $response = $this->actingAs($admin)
            ->get('/dashboard/modulo/usuarios');

        $response->assertStatus(200);
        $html = $response->getContent();

        $this->assertStringContainsString('ri-datagrid-footer', $html, 'Debe incluir el pie institucional .ri-datagrid-footer');
        $this->assertStringContainsString('ri-select-per-page', $html, 'Debe incluir el selector .ri-select-per-page');
        $this->assertStringContainsString('<option value="10" selected>10</option>', $html, 'La opción 10 debe ser la predeterminada');
        $this->assertStringContainsString('value="25"', $html);
        $this->assertStringContainsString('value="50"', $html);
        $this->assertStringContainsString('value="100"', $html);
        $this->assertStringContainsString('modalAsignarPlantelUsuario', $html, 'Debe incluir el modal para asignar plantel');
        $this->assertStringContainsString('abrirModalAsignarPlantel', $html, 'Debe incluir la función JS para asignar plantel');
    }

    /**
     * Valida que el módulo de docentes también cuente con el footer de paginación institucional.
     */
    public function test_vista_docentes_plantel_contiene_datagrid_footer(): void
    {
        $dirDemo = User::where('curp', 'DEMO010101HNNSDR02')->first();
        $this->assertNotNull($dirDemo, 'El director demo debe existir.');

        $response = $this->actingAs($dirDemo)
            ->get('/dashboard/modulo/docentes-plantel');

        $response->assertStatus(200);
        $html = $response->getContent();

        $this->assertStringContainsString('ri-datagrid-footer', $html);
        $this->assertStringContainsString('perPageDocentes', $html);
    }
}
