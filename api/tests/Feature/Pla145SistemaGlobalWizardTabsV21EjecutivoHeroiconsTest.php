<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class Pla145SistemaGlobalWizardTabsV21EjecutivoHeroiconsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Auth::guard('web')->logout();
    }

    public function test_archivos_centralizados_v21_y_css_global_existen(): void
    {
        $appCss = file_get_contents(resource_path('css/app.css')) ?: '';
        $this->assertStringContainsString('.bs-wizard-card', $appCss);
        $this->assertStringContainsString('.bs-nav-executive', $appCss);
        $this->assertStringContainsString('.bs-exec-active', $appCss);
        $this->assertStringContainsString('.bs-nav-pills', $appCss);
        $this->assertStringContainsString('.bs-nav-tabs', $appCss);
        $this->assertStringContainsString('.bs-tab-panel-wrapper', $appCss);

        $wizardJs = file_get_contents(resource_path('js/components/wizard-tabs.js')) ?: '';
        $this->assertStringContainsString("Alpine.data('wizardTabs'", $wizardJs);
        $this->assertStringContainsString('HEROICONS', $wizardJs);
        $this->assertStringContainsString('hydrateVanillaWizardTabs', $wizardJs);

        $appJs = file_get_contents(resource_path('js/app.js')) ?: '';
        $this->assertStringContainsString("import './components/wizard-tabs'", $appJs);

        $this->assertFileExists(resource_path('views/components/wizard-tabs.blade.php'));
        $this->assertFileExists(resource_path('views/components/wizard-step.blade.php'));
    }

    public function test_componente_blade_wizard_tabs_renderiza_variantes_executive_y_tabs_con_heroicons(): void
    {
        $htmlExec = Blade::render(<<<'BLADE'
            <x-wizard-tabs
                :steps="[
                    ['label' => 'Resumen General', 'icon' => 'chart-bar'],
                    ['label' => 'Auditoría', 'icon' => 'shield-check'],
                ]"
                variant="executive"
                :wizard="false"
                :show-controls="false"
            >
                <x-wizard-step :number="1">Contenido 1</x-wizard-step>
                <x-wizard-step :number="2">Contenido 2</x-wizard-step>
            </x-wizard-tabs>
        BLADE);

        $this->assertStringContainsString('bs-wizard-card', $htmlExec);
        $this->assertStringContainsString('bs-nav-executive', $htmlExec);
        $this->assertStringContainsString('wizardTabs(', $htmlExec);
        $this->assertStringContainsString('data-bs-wizard-root="1"', $htmlExec);
        $this->assertStringContainsString('Contenido 1', $htmlExec);

        $htmlTabs = Blade::render(<<<'BLADE'
            <x-wizard-tabs
                :steps="[
                    ['label' => '1. Identidad', 'icon' => 'building'],
                    ['label' => '2. Ubicación', 'icon' => 'map-pin'],
                ]"
                variant="tabs"
                :wizard="true"
                :validate="true"
                submit-label="Guardar Todo"
            >
                <x-wizard-step :number="1">Paso Uno</x-wizard-step>
                <x-wizard-step :number="2">Paso Dos</x-wizard-step>
            </x-wizard-tabs>
        BLADE);

        $this->assertStringContainsString('bs-nav-tabs', $htmlTabs);
        $this->assertStringContainsString('bs-tab-panel-wrapper', $htmlTabs);
        $this->assertStringContainsString('Guardar Todo', $htmlTabs);
    }

    public function test_modulos_dashboard_aplican_estilos_v21_wizard_tabs_globalmente(): void
    {
        $admin = User::where('curp', 'ITNN000101HNNSAD00')->firstOrFail();

        $modulosTabs = [
            'perfil'               => ['bs-nav-tabs', 'bs-tab-active', 'bs-tab-panel-wrapper'],
            'reactivos-criticos'   => ['bs-nav-tabs', 'bs-tab-active', 'bs-tab-panel-wrapper'],
            'fases-convocatoria'   => ['bs-nav-tabs', 'bs-tab-active'],
            'horarios'             => ['bs-nav-tabs', 'bs-tab-active'],
            'usuarios'             => ['bs-nav-tabs', 'bs-tab-active'],
            'roles'                => ['bs-nav-tabs', 'bs-tab-active'],
            'perfil-institucional' => ['bs-nav-tabs', 'bs-tab-active'],
        ];

        foreach ($modulosTabs as $modulo => $clasesEsperadas) {
            $res = $this->actingAs($admin, 'web')->getJson("/dashboard/modulo/{$modulo}");
            $res->assertOk();
            $html = (string) ($res->json('html') ?? '');
            foreach ($clasesEsperadas as $clase) {
                $this->assertStringContainsString($clase, $html, "El módulo '{$modulo}' debe usar la clase v2.1 '{$clase}'.");
            }
        }
    }
}
