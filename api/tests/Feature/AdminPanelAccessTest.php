<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AdminPanelAccessTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * Valida que el superadministrador acceda al panel Filament con estado 200 y assets publicados.
     */
    public function test_superadmin_accede_correctamente_al_panel_admin_filament(): void
    {
        $superadmin = User::where('curp', 'ADMI010101HNNSXX01')->firstOrFail();

        $response = $this->actingAs($superadmin, 'web')->get('/admin');

        $response->assertStatus(200);
        $response->assertSee('Reto Iguana ITNN - Administración');
        $response->assertSee('Escritorio');
        $response->assertSee('Seguimiento Pre-Registros');
        $response->assertSee('Publicación de Resultados');
        $response->assertSee('Auditoría de Reactivos Críticos');

        // Verificar que los assets de Filament estén compilados y publicados en public/
        $this->assertFileExists(public_path('css/filament/filament/app.css'));
        $this->assertFileExists(public_path('js/filament/filament/app.js'));
    }

    /**
     * Valida que la pantalla de Auditoría de Reactivos Críticos cargue sin errores de Actions.
     */
    public function test_superadmin_accede_auditoria_reactivos(): void
    {
        $superadmin = User::where('curp', 'ADMI010101HNNSXX01')->firstOrFail();

        $response = $this->actingAs($superadmin, 'web')->get('/admin/auditoria-reactivos');

        $response->assertStatus(200);
        $response->assertSee('Auditoría de Reactivos Críticos');
    }

    /**
     * Valida que la pantalla de Seguimiento de Pre-Registros cargue correctamente.
     */
    public function test_superadmin_accede_seguimiento_pre_registros(): void
    {
        $superadmin = User::where('curp', 'ADMI010101HNNSXX01')->firstOrFail();

        $response = $this->actingAs($superadmin, 'web')->get('/admin/seguimiento-pre-registros');

        $response->assertStatus(200);
        $response->assertSee('Seguimiento Pre-Registros');
    }

    /**
     * Valida que la pantalla de Evaluadores de Plantel cargue correctamente.
     */
    public function test_superadmin_accede_evaluadores_plantel(): void
    {
        $superadmin = User::where('curp', 'ADMI010101HNNSXX01')->firstOrFail();

        $response = $this->actingAs($superadmin, 'web')->get('/admin/evaluadores-plantel');

        $response->assertStatus(200);
        $response->assertSee('Evaluadores de Plantel');
    }

    /**
     * Valida que la pantalla de Convocatorias Oficiales cargue correctamente.
     */
    public function test_superadmin_accede_convocatorias(): void
    {
        $superadmin = User::where('curp', 'ADMI010101HNNSXX01')->firstOrFail();

        $response = $this->actingAs($superadmin, 'web')->get('/admin/convocatorias');

        $response->assertStatus(200);
        $response->assertSee('Convocatoria Oficial');
    }

    /**
     * Valida que la pantalla de Publicación de Resultados cargue correctamente.
     */
    public function test_superadmin_accede_publicacion_resultados(): void
    {
        $superadmin = User::where('curp', 'ADMI010101HNNSXX01')->firstOrFail();

        $response = $this->actingAs($superadmin, 'web')->get('/admin/publicacion-resultados');

        $response->assertStatus(200);
        $response->assertSee('Publicación de Resultados');
    }
}
