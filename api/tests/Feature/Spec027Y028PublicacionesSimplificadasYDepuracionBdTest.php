<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Spec027Y028PublicacionesSimplificadasYDepuracionBdTest extends TestCase
{
    private function obtenerSuperAdmin(): User
    {
        $user = User::where('codigo_rol', 'SUPER_ADMIN')->first()
            ?? User::where('codigo_rol', 'ADM')->first()
            ?? User::first();
        $this->assertNotNull($user);

        return $user;
    }

    public function test_spec027_publicaciones_simplificadas_3_pestanas_sin_conflicto_css(): void
    {
        $admin = $this->obtenerSuperAdmin();
        $html = view('dashboard.modulos.seccion_publicaciones_combo', ['user' => $admin])->render();

        $this->assertStringContainsString('1. Publicaciones', $html);
        $this->assertStringContainsString('2. Editor de Publicación', $html);
        $this->assertStringContainsString('3. Notificaciones Directas', $html);
        $this->assertStringNotContainsString('4. Notificaciones Directas', $html);
        $this->assertStringNotContainsString('5. Historial de Correos', $html);
        $this->assertStringContainsString('<details', $html);

        $css = (string) file_get_contents(public_path('css/publicaciones-v34.css'));
        $this->assertStringContainsString('.pub-panel.is-active:not(.hidden)', $css);
    }

    public function test_spec028_objetos_huerfanos_nivel_a_fueron_depurados_sin_romper_sistema(): void
    {
        $spEliminados = DB::select(
            "SELECT ROUTINE_NAME FROM INFORMATION_SCHEMA.ROUTINES WHERE ROUTINE_SCHEMA = DATABASE() AND ROUTINE_TYPE = 'PROCEDURE' AND ROUTINE_NAME IN ('sp_get_institution_profile','sp_upsert_institution_profile','sp_guardar_respuesta_alumno')"
        );
        $this->assertCount(0, $spEliminados, 'Los SPs huérfanos legacy deben haber sido depurados.');

        $tablasEliminadas = DB::select(
            "SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE' AND TABLE_NAME IN ('convocatoria_bloque_lista_item','mision_nodo_opcion','premios_asignados')"
        );
        $this->assertCount(0, $tablasEliminadas, 'Las tablas base vacías huérfanas deben haber sido depuradas.');

        $vistasEliminadas = DB::select(
            "SELECT TABLE_NAME FROM INFORMATION_SCHEMA.VIEWS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('plantel_ems','user_preferences','vista_ranking_planteles','vw_ranking_plantel_vigente')"
        );
        $this->assertCount(0, $vistasEliminadas, 'Las vistas alias/huérfanas deben haber sido depuradas.');

        // Verificar que los índices duplicados exactos ya no existan
        $idxDup = DB::select(
            "SELECT INDEX_NAME FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND ((TABLE_NAME = 'asentamientos' AND INDEX_NAME = 'idx_asentamientos_cp_pla123') OR (TABLE_NAME = 'plantel_ventana_eje' AND INDEX_NAME = 'uq_ventana_conv_pl_eje'))"
        );
        $this->assertCount(0, $idxDup, 'Los índices duplicados exactos deben haber sido eliminados.');
    }
}
