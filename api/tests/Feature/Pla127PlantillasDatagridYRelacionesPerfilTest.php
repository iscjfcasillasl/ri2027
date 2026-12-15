<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * PLA-127: Pruebas automatizadas de remediación arquitectónica:
 * - DataGrid y previsualización de plantillas oficiales con inmutabilidad
 * - Bóveda de firmas digitales y relevo de directores ITNN
 * - Remediación relacional de cat_estatus_cargo_director en historial_directores_itnn
 * - Desacoplamiento de menús obsoletos y centralización en perfil institucional
 */
class Pla127PlantillasDatagridYRelacionesPerfilTest extends TestCase
{
    use DatabaseTransactions;

    protected function usuarioAdmin(): User
    {
        $admin = User::where('codigo_rol', 'SUPER_ADMIN')->orWhere('codigo_rol', 'ADMIN')->first();
        if (! $admin) {
            $admin = User::first();
        }
        return $admin;
    }

    public function test_relacion_cat_estatus_cargo_director_esta_en_historial_y_no_en_perfil(): void
    {
        // 1. Verificar que historial_directores_itnn tiene FK hacia cat_estatus_cargo_director
        $fkHistorial = DB::table('information_schema.TABLE_CONSTRAINTS as tc')
            ->join('information_schema.KEY_COLUMN_USAGE as kcu', function ($join): void {
                $join->on('tc.CONSTRAINT_NAME', '=', 'kcu.CONSTRAINT_NAME')
                    ->on('tc.TABLE_SCHEMA', '=', 'kcu.TABLE_SCHEMA');
            })
            ->where('tc.TABLE_SCHEMA', DB::raw('DATABASE()'))
            ->where('tc.TABLE_NAME', 'historial_directores_itnn')
            ->where('tc.CONSTRAINT_TYPE', 'FOREIGN KEY')
            ->where('kcu.COLUMN_NAME', 'cve_estatus_cargo')
            ->first();

        $this->assertNotNull($fkHistorial, 'historial_directores_itnn debe tener una llave foránea en cve_estatus_cargo');

        // 2. Verificar que perfil_institucional_itnn NO tiene fk_perfil_itnn_cargo_dir
        $fkPerfil = DB::table('information_schema.TABLE_CONSTRAINTS')
            ->where('TABLE_SCHEMA', DB::raw('DATABASE()'))
            ->where('TABLE_NAME', 'perfil_institucional_itnn')
            ->where('CONSTRAINT_NAME', 'fk_perfil_itnn_cargo_dir')
            ->first();

        $this->assertNull($fkPerfil, 'perfil_institucional_itnn no debe tener la restricción fk_perfil_itnn_cargo_dir');

        // 3. Verificar que vw_historial_directores_itnn expone estatus_cargo_descripcion
        $vista = DB::table('vw_historial_directores_itnn')->first();
        if ($vista) {
            $this->assertTrue(property_exists($vista, 'estatus_cargo_descripcion'));
        }
    }

    public function test_sp_registrar_director_itnn_historico_con_11_parametros_preserva_historial(): void
    {
        $curpDirectorPrueba = 'TEST850101MDFRRN09';
        $clavePlantel = '18DIT0005W';

        // Ejecutar procedimiento con 11 parámetros exactos definidos en la migración PLA-127:
        // (p_clave_plantel, p_curp_director, p_nombre, p_primer_apellido, p_segundo_apellido,
        //  p_cargo, p_correo, p_fecha_inicio, p_oficio, p_cve_estatus_cargo, p_ruta_firma)
        DB::statement('CALL sp_registrar_director_itnn_historico(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
            $clavePlantel,
            $curpDirectorPrueba,
            'DIRECTOR DE PRUEBAS',
            'AUTOMATIZADAS',
            'ITNN',
            'Director General Interino',
            'director.test@nortenayarit.tecnm.mx',
            date('Y-m-d'),
            'OFICIO-PLA127-01',
            'ACTIVO',
            'images/firmas/firma_director_itnn.png',
        ]);

        // Verificar inserción en historial_directores_itnn
        $registroHistorial = DB::table('historial_directores_itnn')
            ->where('clave_plantel', $clavePlantel)
            ->where('curp_director', $curpDirectorPrueba)
            ->first();

        $this->assertNotNull($registroHistorial);
        $this->assertSame('ACTIVO', $registroHistorial->cve_estatus_cargo);
        $this->assertSame('S', $registroHistorial->vigente);

        // Verificar que la proyección normalizada vw_perfil_institucional_completo refleja al nuevo director vigente
        $perfil = DB::table('vw_perfil_institucional_completo')->where('clave_plantel', $clavePlantel)->first();
        $this->assertNotNull($perfil);
        $this->assertSame($curpDirectorPrueba, $perfil->curp_director);
    }

    public function test_previsualizacion_de_plantilla_requiere_autenticacion_y_retorna_html(): void
    {
        $plantilla = DB::table('vw_plantillas_reconocimientos_catalogo')->first();
        $this->assertNotNull($plantilla, 'Debe existir al menos una plantilla documental en el catálogo');

        $codigo = $plantilla->codigo_plantilla;

        // 1. Acceso sin autenticar -> Redirige a login
        $this->get("/institucional/plantillas/{$codigo}/previsualizar")
            ->assertRedirect();

        // 2. Acceso autenticado como Admin -> Retorna 200 con HTML y componentes de seguridad
        $admin = $this->usuarioAdmin();
        $response = $this->actingAs($admin)->get("/institucional/plantillas/{$codigo}/previsualizar");
        $response->assertStatus(200);
        $response->assertSee('Folio Oficial:');
        $response->assertSee('Sello Digital');
        $response->assertSee($codigo);

        // 3. Petición JSON (AJAX) retorna payload estructurado con HTML renderizado
        $ajaxResponse = $this->actingAs($admin)
            ->getJson("/institucional/plantillas/{$codigo}/previsualizar");
        $ajaxResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
                'codigo' => $codigo,
            ]);
        $this->assertNotEmpty($ajaxResponse->json('html'));
    }

    public function test_previsualizacion_de_plantilla_inexistente_retorna_404(): void
    {
        $admin = $this->usuarioAdmin();
        $response = $this->actingAs($admin)
            ->getJson('/institucional/plantillas/PLANTILLA_NO_EXISTE_9999/previsualizar');
        $response->assertStatus(404)
            ->assertJson(['success' => false]);
    }

    public function test_redireccion_retrocompatible_de_modulos_obsoletos_a_perfil_institucional(): void
    {
        $admin = $this->usuarioAdmin();

        // 1. /dashboard/modulo/plantillas-documentos se resuelve a perfil-institucional
        $res1 = $this->actingAs($admin)->get('/dashboard/modulo/plantillas-documentos');
        $res1->assertStatus(200);
        $res1->assertSee('Plantillas Oficiales');

        // 2. /dashboard/modulo/firmas-oficiales se resuelve a perfil-institucional
        $res2 = $this->actingAs($admin)->get('/dashboard/modulo/firmas-oficiales');
        $res2->assertStatus(200);
        $res2->assertSee('Dirección Actual del Plantel ITNN');
    }

    public function test_entidades_contacto_bd_expone_telefonos_y_redes_normalizadas(): void
    {
        $admin = $this->usuarioAdmin();
        $res = $this->actingAs($admin)->getJson('/institucional/perfil/entidades');
        $res->assertStatus(200)->assertJson(['success' => true]);

        $this->assertIsArray($res->json('telefonos'));
        $this->assertIsArray($res->json('redes'));
        $this->assertIsArray($res->json('historial_directores'));
    }
}
