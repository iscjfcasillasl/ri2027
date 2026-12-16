<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class Spec023ReportePedagogicoSubsistemasConversionYCspFinalTest extends TestCase
{
    private function obtenerSuperAdmin(): User
    {
        $user = User::where('codigo_rol', 'SUPER_ADMIN')->first()
            ?? User::where('codigo_rol', 'ADM')->first()
            ?? User::first();
        $this->assertNotNull($user);

        return $user;
    }

    public function test_exportador_reporte_pedagogico_dedicado_responde_200_en_csv_y_xlsx(): void
    {
        $admin = $this->obtenerSuperAdmin();

        $csv = $this->actingAs($admin)->get('/dashboard/exportar/reporte-pedagogico?formato=csv');
        $csv->assertStatus(200);
        $contenido = (string) $csv->streamedContent();
        $this->assertStringContainsString('Eje Tem', $contenido);
        $this->assertStringNotContainsString('"Brecha Curricular","Asignatura"', $contenido);

        $this->actingAs($admin)->get('/dashboard/exportar/reporte-pedagogico?formato=xlsx')->assertStatus(200);
    }

    public function test_vistas_analitica_y_csp_final_sin_inline_ni_enlaces_incorrectos(): void
    {
        $ped = (string) file_get_contents(resource_path('views/dashboard/modulos/seccion_reporte_pedagogico.blade.php'));
        $sub = (string) file_get_contents(resource_path('views/dashboard/modulos/seccion_subsistemas_analisis.blade.php'));
        $conv = (string) file_get_contents(resource_path('views/dashboard/modulos/seccion_conversion_vocacional.blade.php'));
        $topbar = (string) file_get_contents(resource_path('views/filament/partials/topbar-header-brand.blade.php'));
        $modDin = (string) file_get_contents(resource_path('views/dashboard/modulos/modulo_dinamico.blade.php'));

        $this->assertStringContainsString('/dashboard/exportar/reporte-pedagogico', $ped);
        $this->assertStringNotContainsString('/dashboard/exportar/estado-situacional', $ped);
        $this->assertStringContainsString('vw_reporte_participacion_plantel', $sub);
        $this->assertStringContainsString('total_examenes', $sub);
        $this->assertStringContainsString('Tasa de Conversión a Examen', $conv);
        $this->assertStringContainsString("where('ofertada_itnn', 1)", $conv);
        $this->assertStringNotContainsString('style=', $topbar);
        $this->assertStringNotContainsString('onclick=', $modDin);
    }
}
