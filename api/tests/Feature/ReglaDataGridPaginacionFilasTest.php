<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReglaDataGridPaginacionFilasTest extends TestCase
{
    /**
     * Test 1: La norma institucional docs/sistema-diseno-visual.md documenta la Sección 12
     * de Data-Grids y Paginación obligatoria con selector de filas por página.
     */
    public function test_documentacion_normativa_incluye_regla_datagrids_y_paginacion(): void
    {
        $rutaDoc = base_path('../docs/sistema-diseno-visual.md');
        $this->assertFileExists($rutaDoc, 'Debe existir el documento normativo docs/sistema-diseno-visual.md');

        $contenido = file_get_contents($rutaDoc);
        $this->assertStringContainsString('Regla de Diseño para Data-Grids y Tablas Interactivas', $contenido);
        $this->assertStringContainsString('Paginación Obligatoria', $contenido);
        $this->assertStringContainsString('Selector de Filas por Página', $contenido);
        $this->assertStringContainsString('10', $contenido);
        $this->assertStringContainsString('25', $contenido);
        $this->assertStringContainsString('50', $contenido);
        $this->assertStringContainsString('100', $contenido);
        $this->assertStringContainsString('.ri-datagrid-footer', $contenido);
    }

    /**
     * Test 2: theme-default.css y el bundle generado contienen las clases canónicas de data-grid y paginación.
     */
    public function test_hojas_estilos_incorporan_clases_canonica_datagrid_paginacion(): void
    {
        $cssFuente = file_get_contents(resource_path('css/themes/theme-default.css'));
        $this->assertStringContainsString('.ri-datagrid-footer', $cssFuente);
        $this->assertStringContainsString('.ri-datagrid-per-page', $cssFuente);
        $this->assertStringContainsString('.ri-pagination-btn', $cssFuente);
        $this->assertStringContainsString('.ri-pagination-current', $cssFuente);

        $cssBundle = file_get_contents(public_path('css/theme-default.css'));
        $this->assertStringContainsString('.ri-datagrid-footer', $cssBundle);
        $this->assertStringContainsString('.ri-datagrid-per-page', $cssBundle);
        $this->assertStringContainsString('.ri-pagination-btn', $cssBundle);
    }

    /**
     * Test 3: Las vistas clave (Directorio EMS, Coordinadores y Alumnos) incorporan
     * el footer .ri-datagrid-footer y el selector de filas por página con opciones 10, 25, 50, 100.
     */
    public function test_vistas_datagrid_incluyen_selector_filas_por_pagina(): void
    {
        // 1. Directorio EMS
        $vistaEms = file_get_contents(resource_path('views/dashboard/modulos/seccion_directorio_ems.blade.php'));
        $this->assertStringContainsString('ri-datagrid-footer', $vistaEms);
        $this->assertStringContainsString('id="perPageEms"', $vistaEms);
        $this->assertStringContainsString('cambiarFilasPorPaginaEms', $vistaEms);
        $this->assertTrue(str_contains($vistaEms, '<option value="10">10</option>') || str_contains($vistaEms, '<option value="10" selected>10</option>'));
        $this->assertStringContainsString('<option value="25"', $vistaEms);
        $this->assertStringContainsString('<option value="50">50</option>', $vistaEms);
        $this->assertStringContainsString('<option value="100">100</option>', $vistaEms);

        // 2. Coordinadores
        $vistaCoord = file_get_contents(resource_path('views/dashboard/modulos/seccion_coordinadores.blade.php'));
        $this->assertStringContainsString('ri-datagrid-footer', $vistaCoord);
        $this->assertStringContainsString('id="perPageCoordinadores"', $vistaCoord);
        $this->assertStringContainsString('cambiarFilasPorPaginaCoordinadores', $vistaCoord);
        $this->assertStringContainsString('<option value="10">10</option>', $vistaCoord);
        $this->assertStringContainsString('<option value="25">25</option>', $vistaCoord);
        $this->assertStringContainsString('<option value="50">50</option>', $vistaCoord);
        $this->assertStringContainsString('<option value="100">100</option>', $vistaCoord);

        // 3. Alumnos Sustentantes
        $vistaAlum = file_get_contents(resource_path('views/dashboard/modulos/seccion_alumnos.blade.php'));
        $this->assertStringContainsString('ri-datagrid-footer', $vistaAlum);
        $this->assertStringContainsString('id="perPageAlumnos"', $vistaAlum);
        $this->assertStringContainsString('cambiarFilasPorPaginaAlumnos', $vistaAlum);
        $this->assertStringContainsString('<option value="10">10</option>', $vistaAlum);
        $this->assertStringContainsString('<option value="25">25</option>', $vistaAlum);
        $this->assertStringContainsString('<option value="50">50</option>', $vistaAlum);
        $this->assertStringContainsString('<option value="100">100</option>', $vistaAlum);
    }

    /**
     * Test 4: Endpoint /dashboard/planteles-ems/listar respeta el parámetro per_page enviado por el usuario.
     */
    public function test_endpoint_listar_planteles_respeta_parametro_per_page(): void
    {
        $admin = User::whereIn('codigo_rol', ['ADM', 'SUPER_ADMIN'])->first();
        $this->assertNotNull($admin, 'Se requiere un usuario administrador.');

        $res10 = $this->actingAs($admin, 'web')->getJson('/dashboard/planteles-ems/listar?per_page=10');
        $res10->assertStatus(200)
            ->assertJson([
                'success'  => true,
                'per_page' => 10,
            ]);

        $res25 = $this->actingAs($admin, 'web')->getJson('/dashboard/planteles-ems/listar?per_page=25');
        $res25->assertStatus(200)
            ->assertJson([
                'success'  => true,
                'per_page' => 25,
            ]);
    }
}
