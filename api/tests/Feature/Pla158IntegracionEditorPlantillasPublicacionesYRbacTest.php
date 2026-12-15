<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\Rbac\RbacAutorizacionService;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Pla158IntegracionEditorPlantillasPublicacionesYRbacTest extends TestCase
{
    private function obtenerUsuarioPorRoles(array $roles): User
    {
        $curp = DB::table('vw_cuentas_acceso_identidad')
            ->whereIn('codigo_rol', $roles)
            ->value('curp');

        $this->assertNotEmpty($curp, 'Debe existir una cuenta para rol: ' . implode(',', $roles));

        /** @var User $user */
        $user = User::where('curp', $curp)->firstOrFail();

        return $user;
    }

    public function test_a_modulos_activos_y_privilegios_superadmin_visibles_en_rbac_y_perfil(): void
    {
        $this->assertTrue(
            DB::table('vw_cat_modulos_activos')->where('codigo_modulo', 'publicaciones')->where('activo', 1)->exists(),
            'El módulo publicaciones debe estar registrado en cat_modulos / vw_cat_modulos_activos.'
        );
        $this->assertTrue(
            DB::table('vw_cat_modulos_activos')->where('codigo_modulo', 'plantillas-publicaciones')->where('activo', 1)->exists(),
            'El módulo plantillas-publicaciones debe estar registrado en cat_modulos.'
        );
        $this->assertTrue(
            DB::table('vw_cat_modulos_activos')->where('codigo_modulo', 'reconocimientos-plantel')->where('activo', 1)->exists(),
            'El módulo reconocimientos-plantel debe estar registrado en cat_modulos.'
        );

        $rbac = app(RbacAutorizacionService::class);
        $admin = $this->obtenerUsuarioPorRoles(['SUPER_ADMIN', 'ADM']);

        $this->assertTrue($rbac->puedeAccederModulo($admin, 'publicaciones'));
        $this->assertTrue($rbac->puedeAccederModulo($admin, 'plantillas-publicaciones'));
        $this->assertTrue($rbac->puedeAccederModulo($admin, 'plantillas-documentos'));
        $this->assertTrue($rbac->puedeAccederModulo($admin, 'reconocimientos-plantel'));

        // Verificar que la matriz de permisos de BD incluya publications.combos.manage y reconocimientos.* para ADM y SUPER_ADMIN
        foreach (['ADM', 'SUPER_ADMIN'] as $rolAdmin) {
            $permisosRol = DB::table('vw_rbac_rol_permisos')
                ->where('codigo_rol', $rolAdmin)
                ->pluck('codigo_permiso')
                ->all();

            $this->assertContains('publications.create', $permisosRol);
            $this->assertContains('publications.approve', $permisosRol);
            $this->assertContains('publications.combos.manage', $permisosRol);
            $this->assertContains('reconocimientos.disenar', $permisosRol);
            $this->assertContains('reconocimientos.drm_consultar', $permisosRol);
        }

        // Filtro por módulo en Roles y Permisos funciona sin importar mayúsculas/minúsculas
        $filasPub = $rbac->obtenerPermisosCatalogoFilas('', 'publicaciones');
        $this->assertNotEmpty($filasPub);

        // El sidebar y Mi Perfil muestran el enlace y los privilegios legibles para SuperAdmin
        $sidebarHtml = view('partials.dashboard-sidebar', ['user' => $admin])->render();
        $this->assertStringContainsString('Publicaciones y Mensajería', $sidebarHtml);
        $this->assertStringContainsString('Plantillas Oficiales', $sidebarHtml);

        $resPerfil = $this->actingAs($admin)->get('/dashboard/modulo/perfil');
        $resPerfil->assertOk();
        $perfilHtml = (string) $resPerfil->getContent();
        $this->assertStringContainsString('Privilegios y Facultades', $perfilHtml);
        $this->assertStringContainsString('Publicaciones, Combos y Mensajería Institucional', $perfilHtml);
        $this->assertStringContainsString('Motor Documental, Estudio Visual v3.4 y Libro Maestro', $perfilHtml);
    }

    public function test_b_editor_plantillas_v34_integrado_en_dashboard_spa_y_semillas_iniciales(): void
    {
        $this->assertGreaterThanOrEqual(7, DB::table('vw_doc_plantillas')->count(), 'Deben existir al menos 7 plantillas oficiales v3.4 sembradas.');
        $this->assertGreaterThanOrEqual(4, DB::table('vw_cat_autoridades_firmantes')->where('activo', 1)->count());
        $this->assertGreaterThanOrEqual(1, DB::table('vw_doc_convocatoria_plantillas')->count());

        $admin = $this->obtenerUsuarioPorRoles(['SUPER_ADMIN', 'ADM']);

        $res = $this->actingAs($admin)->get('/dashboard/modulo/plantillas-documentos');
        $res->assertOk();
        $html = (string) $res->getContent();

        $this->assertStringContainsString('id="moduloMotorPlantillasV34"', $html);
        $this->assertStringContainsString('id="screenCatalogoPlantillas"', $html);
        $this->assertStringContainsString('id="catalogoPlantillasGrid"', $html);
        $this->assertStringContainsString('id="studioV34App"', $html);
        $this->assertStringContainsString('Guardar y volver', $html);
        $this->assertStringContainsString('Abrir Estudio Visual v3.4', $html);
        $this->assertStringContainsString('Portal Verificación QR', $html);

        // Endpoint resumen operativo y consulta auditada DRM funcionando para ADM / SUPER_ADMIN
        $resOp = $this->actingAs($admin)->getJson('/api/reconocimientos/v34/resumen-operativo');
        $resOp->assertOk()->assertJsonPath('success', true);
        $primeraId = $resOp->json('data.plantillas.0.id');
        $this->assertNotEmpty($primeraId);

        $resDrm = $this->actingAs($admin)->getJson("/api/reconocimientos/v34/plantillas/{$primeraId}/drm-clave");
        $resDrm->assertOk()->assertJsonPath('success', true)->assertJsonStructure(['drm_owner_password']);
    }

    public function test_c_editor_publicaciones_combo_integrado_en_dashboard_spa_y_comunicados(): void
    {
        $this->assertGreaterThanOrEqual(2, DB::table('vw_pub_publicaciones_gestion')->where('estado_cod', 'PUBLICADA')->count());

        $admin = $this->obtenerUsuarioPorRoles(['SUPER_ADMIN', 'ADM']);

        $resPub = $this->actingAs($admin)->get('/dashboard/modulo/publicaciones');
        $resPub->assertOk();
        $pubHtml = (string) $resPub->getContent();

        $this->assertStringContainsString('id="moduloPublicacionesComboV34"', $pubHtml);
        $this->assertStringContainsString('1. Redactar y Enviar', $pubHtml);
        $this->assertStringContainsString('2. Vista Previa de Tarjeta y Correo', $pubHtml);
        $this->assertStringContainsString('3. Publicaciones Realizadas', $pubHtml);
        $this->assertStringContainsString('4. Historial de Correos', $pubHtml);
        $this->assertStringContainsString('Guardar y Publicar Oficialmente', $pubHtml);

        // Apartado separado de Plantillas de Publicaciones y Mensajería
        $resTplPub = $this->actingAs($admin)->get('/dashboard/modulo/plantillas-publicaciones');
        $resTplPub->assertOk();
        $this->assertStringContainsString('Plantillas de Publicaciones y Mensajería', (string) $resTplPub->getContent());

        // Comunicados conecta con el feed segmentado y ofrece acceso al editor para SuperAdmin
        $resCom = $this->actingAs($admin)->get('/dashboard/modulo/comunicados');
        $resCom->assertOk();
        $comHtml = (string) $resCom->getContent();
        $this->assertStringContainsString('Abrir Editor de Publicaciones y Mensajería', $comHtml);
        $this->assertStringContainsString('Publicaciones y Avisos Oficiales Dirigidos a tu Perfil', $comHtml);

        // Aislamiento RBAC: alumno no puede aprobar publicaciones ni abrir plantillas-documentos
        $alumno = $this->obtenerUsuarioPorRoles(['ALUM']);
        $this->actingAs($alumno)->get('/dashboard/modulo/plantillas-documentos')->assertStatus(403);
        $this->actingAs($alumno)->get('/dashboard/modulo/publicaciones')->assertStatus(403);
        $this->actingAs($alumno)->get('/dashboard/modulo/comunicados')->assertOk();
        $this->actingAs($alumno)->get('/dashboard/modulo/reconocimiento')->assertOk();
    }

    public function test_d_director_ems_accede_a_reconocimientos_de_su_plantel(): void
    {
        $directorEms = $this->obtenerUsuarioPorRoles(['DIR_EMS', 'DIR_PLANT']);
        $res = $this->actingAs($directorEms)->get('/dashboard/modulo/reconocimientos-plantel');
        $res->assertOk();
        $this->assertStringContainsString('Reconocimientos y Constancias Oficiales del Plantel', (string) $res->getContent());
    }
}
