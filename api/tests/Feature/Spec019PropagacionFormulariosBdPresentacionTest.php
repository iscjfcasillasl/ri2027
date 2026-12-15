<?php

namespace Tests\Feature;

use App\Domains\Reconocimientos\Adapters\RetoIguanaPerfilAdapter;
use App\Services\CacheInstitucionalService;
use App\Services\PerfilInstitucionalService;
use App\Services\PlantillaDisenoService;
use Tests\TestCase;

class Spec019PropagacionFormulariosBdPresentacionTest extends TestCase
{
    public function test_cache_institucional_tiene_invalidar_todo_y_versiona_namespaces(): void
    {
        /** @var CacheInstitucionalService $cache */
        $cache = app(CacheInstitucionalService::class);
        $vPlantelesAntes = $cache->obtenerVersion(CacheInstitucionalService::NS_PLANTELES);
        $vConvAntes = $cache->obtenerVersion(CacheInstitucionalService::NS_CONVOCATORIAS);

        $cache->invalidarTodo();

        $this->assertGreaterThan($vPlantelesAntes, $cache->obtenerVersion(CacheInstitucionalService::NS_PLANTELES));
        $this->assertGreaterThan($vConvAntes, $cache->obtenerVersion(CacheInstitucionalService::NS_CONVOCATORIAS));
    }

    public function test_perfil_institucional_service_expone_medios_contacto_unificados_e_invalida_convocatorias(): void
    {
        /** @var PerfilInstitucionalService $perfilSrv */
        $perfilSrv = app(PerfilInstitucionalService::class);
        /** @var CacheInstitucionalService $cache */
        $cache = app(CacheInstitucionalService::class);

        $vAntes = $cache->obtenerVersion(CacheInstitucionalService::NS_CONVOCATORIAS);
        $perfilSrv->invalidarCacheIdentidad();
        $this->assertGreaterThan($vAntes, $cache->obtenerVersion(CacheInstitucionalService::NS_CONVOCATORIAS));

        $identidad = $perfilSrv->obtenerIdentidadPublicaCompleta(PerfilInstitucionalService::CLAVE_PLANTEL_ITNN, true);
        $this->assertArrayHasKey('medios_contacto', $identidad);
        $this->assertGreaterThanOrEqual(4, count($identidad['medios_contacto']));
    }

    public function test_plantilla_diseno_service_acepta_rutas_institucional_y_adapter_superpone_logos_activos(): void
    {
        /** @var PlantillaDisenoService $diseno */
        $diseno = app(PlantillaDisenoService::class);
        $this->assertNotSame('', $diseno->sanitizarRutaImagenLocal('images/logos/logo_itnn.png'));

        /** @var RetoIguanaPerfilAdapter $adapter */
        $adapter = app(RetoIguanaPerfilAdapter::class);
        $activos = $adapter->listarActivosGraficos();
        $this->assertNotEmpty($activos);
    }

    public function test_vistas_dashboard_y_topbar_propagan_paleta_dinamica_y_clave_itnn_real(): void
    {
        $dashboard = (string) file_get_contents(resource_path('views/layouts/dashboard.blade.php'));
        $paleta = (string) file_get_contents(resource_path('views/partials/estilos-paleta-convocatoria.blade.php'));
        $topbar = (string) file_get_contents(resource_path('views/filament/partials/topbar-header-brand.blade.php'));
        $perfilBlade = (string) file_get_contents(resource_path('views/dashboard/modulos/seccion_perfil.blade.php'));

        $this->assertStringContainsString("@include('partials.estilos-paleta-convocatoria')", $dashboard);
        $this->assertStringContainsString('nonce="{{ $cspNonce }}"', $paleta);
        $this->assertStringNotContainsString('18DIT0002Z', $topbar);
        $this->assertStringContainsString('vw_planteles_configuracion_detalle', $topbar);
        $this->assertStringContainsString('resolverUrlPublica', $topbar);
        $this->assertStringContainsString('menuUserEmail', $perfilBlade);
        $this->assertStringContainsString('menuUserName', $perfilBlade);
    }
}
