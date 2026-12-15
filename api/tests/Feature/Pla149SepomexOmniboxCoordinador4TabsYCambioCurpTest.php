<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\CatalogoPostalService;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Suite integral PLA-149:
 * 1. Componente <x-buscador-domicilio-sepomex> en un solo input Omnibox (sin selects ni paneles anidados).
 * 2. Búsqueda unificada backend por C.P. y formato "Localidad, Municipio, Estado" separado por comas.
 * 3. Modal Coordinadores dividido en 4 pestañas (Plantel, CURP e Identidad, Domicilio, Contacto y Oficio) sin paneles grises redundantes.
 * 4. Cambio libre de persona / CURP en edición/ratificación y ante cualquier conflicto de CURP (sin bloqueo readOnly permanente).
 * 5. Prioridad CSS de .hidden sobre .ri-badge y estilos .ri-sepomex-results publicados en theme-default.css.
 */
class Pla149SepomexOmniboxCoordinador4TabsYCambioCurpTest extends TestCase
{
    public function test_componente_sepomex_es_omnibox_de_un_solo_input_sin_selects_ni_paneles(): void
    {
        $blade = File::get(resource_path('views/components/buscador-domicilio-sepomex.blade.php'));
        $this->assertStringNotContainsString('<select', $blade, 'El componente SEPOMEX omnibox no debe contener selectores de estado/municipio.');
        $this->assertStringNotContainsString('bg-slate-50', $blade, 'El componente SEPOMEX omnibox no debe envolver los campos en un panel gris anidado.');
        $this->assertStringContainsString('data-sepomex-query', $blade);
        $this->assertStringContainsString('ri-sepomex-results', $blade);
        $this->assertStringContainsString('Localidad, Municipio, Estado', $blade);

        $js = File::get(public_path('js/core/sepomex-unificado.js'));
        $this->assertStringContainsString('ri-sepomex-item', $js);
        $this->assertStringContainsString('/dashboard/ubicaciones/buscar?', $js);
        $this->assertStringNotContainsString('.innerHTML', $js, 'sepomex-unificado.js debe construir resultados de forma 100 % XSS/CSP-safe.');
    }

    public function test_busqueda_sepomex_soporta_cp_y_formato_separado_por_comas(): void
    {
        /** @var CatalogoPostalService $svc */
        $svc = app(CatalogoPostalService::class);

        // 1. Búsqueda por código postal exacto
        $porCp = $svc->buscarUbicacionesUnificadas('63600', null, null, 20);
        $this->assertNotEmpty($porCp, 'Debe resolver asentamientos para C.P. 63600.');
        $this->assertSame('63600', $porCp[0]['codigo_postal']);

        // 2. Búsqueda estructurada en un solo input con comas: "Localidad, Municipio, Estado"
        $primero = $porCp[0];
        $queryTresSegmentos = "{$primero['asentamiento']}, {$primero['municipio']}, {$primero['estado']}";
        $resTres = $svc->buscarUbicacionesUnificadas($queryTresSegmentos, null, null, 20);
        $this->assertNotEmpty($resTres, "La consulta '{$queryTresSegmentos}' debe devolver resultados.");
        $ids = array_column($resTres, 'id_asentamiento');
        $this->assertContains($primero['id_asentamiento'], $ids);

        // 3. Búsqueda estructurada con 2 segmentos: "Localidad, Municipio"
        $queryDosSegmentos = "{$primero['asentamiento']}, {$primero['municipio']}";
        $resDos = $svc->buscarUbicacionesUnificadas($queryDosSegmentos, null, null, 20);
        $this->assertNotEmpty($resDos);
        $this->assertContains($primero['id_asentamiento'], array_column($resDos, 'id_asentamiento'));

        // 4. Endpoint HTTP autenticado /dashboard/ubicaciones/buscar con comas
        $admin = User::whereIn('codigo_rol', ['SUPER_ADMIN', 'ADM'])->first();
        $this->assertNotNull($admin);

        $resp = $this->actingAs($admin, 'web')
            ->getJson('/dashboard/ubicaciones/buscar?q=' . urlencode($queryTresSegmentos) . '&limite=20');
        $resp->assertOk()
            ->assertJson(['success' => true]);
        $this->assertNotEmpty($resp->json('resultados'));
    }

    public function test_modal_coordinadores_separa_identidad_y_domicilio_en_4_pestanas_sin_paneles_y_permite_cambiar_curp(): void
    {
        $blade = File::get(resource_path('views/dashboard/modulos/seccion_coordinadores.blade.php'));

        // 4 pestañas wizard explícitas
        $this->assertStringContainsString('data-coord-step="1"', $blade);
        $this->assertStringContainsString('data-coord-step="2"', $blade);
        $this->assertStringContainsString('data-coord-step="3"', $blade);
        $this->assertStringContainsString('data-coord-step="4"', $blade);
        $this->assertStringContainsString('id="coordWizardPanel1"', $blade);
        $this->assertStringContainsString('id="coordWizardPanel2"', $blade);
        $this->assertStringContainsString('id="coordWizardPanel3"', $blade);
        $this->assertStringContainsString('id="coordWizardPanel4"', $blade);

        // Identidad en Paso 2 y Domicilio SEPOMEX en Paso 3 separados
        $posPanel2 = strpos($blade, 'id="coordWizardPanel2"');
        $posPanel3 = strpos($blade, 'id="coordWizardPanel3"');
        $posPanel4 = strpos($blade, 'id="coordWizardPanel4"');
        $posNombre = strpos($blade, 'id="coord_nombre"');
        $posSepomex = strpos($blade, '<x-buscador-domicilio-sepomex');
        $posCorreo = strpos($blade, 'id="coord_correo"');

        $this->assertNotFalse($posPanel2);
        $this->assertNotFalse($posPanel3);
        $this->assertNotFalse($posPanel4);
        $this->assertGreaterThan($posPanel2, $posNombre);
        $this->assertLessThan($posPanel3, $posNombre, 'Los datos de identidad deben estar en la Pestaña 2.');
        $this->assertGreaterThan($posPanel3, $posSepomex, 'El domicilio SEPOMEX debe estar separado en la Pestaña 3.');
        $this->assertLessThan($posPanel4, $posSepomex);
        $this->assertGreaterThan($posPanel4, $posCorreo, 'Contacto y Oficio debe estar en la Pestaña 4.');

        // Sin paneles grises anidados redundantes dentro del modal
        $modalHtml = substr($blade, (int) strpos($blade, 'id="modalDesignarCoordinador"'));
        $this->assertStringNotContainsString('p-4 rounded-2xl bg-slate-50', $modalHtml);

        // Botón explícito para cambiar persona / CURP
        $this->assertStringContainsString('id="btnCambiarCurpCoord"', $blade);
        $this->assertStringContainsString('habilitarCambioPersonaCoordinador()', $blade);

        // JS soporta 4 pasos, expone habilitarCambioPersonaCoordinador y nunca bloquea coord_curp en edición
        $js = File::get(public_path('js/modulos/coordinadores.js'));
        $this->assertStringContainsString('[1, 2, 3, 4].forEach', $js);
        $this->assertStringContainsString('habilitarCambioPersonaCoordinador()', $js);
        $this->assertStringContainsString('window.habilitarCambioPersonaCoordinador', $js);
        $this->assertStringNotContainsString('curpEl.readOnly = true', $js, 'No se debe bloquear en solo lectura la CURP del coordinador al editar o ante conflictos.');
        $this->assertStringContainsString('this.actualizarContadorCurp(curpLimpia)', $js);
    }

    public function test_css_publicado_garantiza_prioridad_de_hidden_y_estilos_sepomex(): void
    {
        $cssPublicado = File::get(public_path('css/theme-default.css'));
        $this->assertStringContainsString('.ri-sepomex-results', $cssPublicado);
        $this->assertStringContainsString('.ri-sepomex-item', $cssPublicado);
        $this->assertStringContainsString('.ri-badge.hidden', $cssPublicado);
        $this->assertStringContainsString('display: none !important;', $cssPublicado);
    }
}
