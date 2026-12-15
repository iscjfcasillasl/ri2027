<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PantallasFaltantesTipografiaHeroiconsYRegistroFixTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * Valida conforme a Misión Instinto que no exista auto pre-registro estudiantil público en /registro (403),
     * y que los componentes públicos y layout conserven el interceptor de Livewire sin bloqueos.
     */
    public function test_preregistro_carga_sin_bloqueo_con_interceptor_y_ajuste_a_content(): void
    {
        $response = $this->get('/registro');

        $response->assertStatus(403);
        $content = $response->getContent();

        $this->assertStringContainsString('no existe pre-registro abierto o individual', $content);
        $this->assertStringNotContainsString('id="curp"', $content);
        $this->assertStringContainsString('Livewire.hook', $content);
        $this->assertStringContainsString('preventDefault', $content);
    }

    /**
     * Valida que todos los elementos y submenús del sidebar cuenten con su Heroicon descriptivo y tipografía oficial TecNM.
     */
    public function test_sidebar_cuenta_con_heroicons_en_submenus_y_tipografia_oficial(): void
    {
        $admin = User::whereIn('codigo_rol', ['SUPER_ADMIN', 'ADM'])->first();
        if (!$admin) {
            $admin = User::first();
        }

        $response = $this->actingAs($admin, 'web')->get('/dashboard/admin');
        $response->assertStatus(200);
        $html = $response->getContent();

        // 1. Verificación de que cada submenú tiene su contenedor de icono descriptivo
        $this->assertStringContainsString('nav-subicon-wrapper', $html);

        // 2. Verificación de tipografía oficial TecNM (Montserrat / font-display) y tamaños legibles
        $this->assertStringContainsString('font-display', $html);
        $this->assertStringContainsString('text-sm', $html);

        // 3. Verificación de que los iconos requeridos existen como partials Blade
        $iconosEsperados = [
            'users', 'chart-bar', 'sparkles', 'beaker', 'play-circle', 'clock',
            'archive-box', 'exclamation-triangle', 'document-text', 'megaphone',
            'arrow-trending-up', 'table-cells', 'calendar', 'key', 'shield-exclamation',
            'adjustments-horizontal', 'check-badge', 'chevron-right'
        ];

        foreach ($iconosEsperados as $icono) {
            $path = resource_path("views/partials/heroicons/{$icono}.blade.php");
            $this->assertFileExists($path, "El componente Heroicon [{$icono}] no existe.");
        }
    }

    /**
     * Valida que todas las pantallas y módulos del sidebar se generen operativamente sin caer en la tarjeta genérica de fallback.
     */
    public function test_todas_las_pantallas_del_sidebar_cargan_con_exito_y_contenido_operativo(): void
    {
        $admin = User::whereIn('codigo_rol', ['SUPER_ADMIN', 'ADM'])->first();
        if (!$admin) {
            $admin = User::first();
        }

        $modulos = [
            'simulacros'              => 'Simuladores de Examen — Reto Iguana 2027',
            'aplicacion-fase1'        => 'Aplicación de Examen — Fase 1 (Ciencias Básicas)',
            'horarios'                => 'Horarios y Ventanas de Aplicación por Plantel',
            'banco-reactivos'         => 'Banco Oficial de Reactivos y Tests — Reto Iguana 2027',
            'planteles'               => 'Planteles EMS',
            'participacion'           => 'Cobertura Regional y Participación de Planteles EMS',
            'conversion'              => 'Panorama de Participación y Áreas del Conocimiento',
            'subsistemas'             => 'Análisis Comparativo por Subsistema Educativo',
            'comunicados'             => 'Comunicados y Boletines Oficiales',
            'bases-oficiales'         => 'Bases Oficiales — Olimpiada del Conocimiento Reto Iguana 2027',
            'cronograma'              => 'Gestión Integral de Convocatorias y Calendario',
            'usuarios'                => 'Gestión de Cuentas y Accesos Institucionales',
            'auditoria'               => 'Bitácora de Auditoría del Sistema',
            'soporte'                 => 'Mesa de Ayuda y Soporte Técnico',
            'resultados'              => 'Resultados Oficiales Dictaminados',
            'psicometrico-vocacional' => 'Psicometría y Orientación Vocacional STEM ITNN',
            'tipos-usuario'           => 'Roles y Permisos Institucionales',
            'perfil-institucional'    => 'Perfil Institucional del Plantel ITNN',
        ];

        foreach ($modulos as $modulo => $cadenaEsperada) {
            $response = $this->actingAs($admin, 'web')
                ->get("/dashboard/modulo/{$modulo}", [
                    'HTTP_ACCEPT' => 'application/json',
                    'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest'
                ]);

            $this->assertEquals(
                200, 
                $response->status(), 
                "El módulo [{$modulo}] falló con status {$response->status()}"
            );

            $html = $response->json('html');
            $this->assertNotEmpty($html, "El HTML retornado para [{$modulo}] está vacío.");

            // Asegurar que no sea el fallback genérico de 'Sección en Proceso'
            $this->assertStringNotContainsString(
                'Sección en Proceso de Convocatoria', 
                $html, 
                "El módulo [{$modulo}] cayó en el estado vacío genérico 'Sección en Proceso'."
            );

            // Asegurar que renderiza su título y contenido operativo específico
            $this->assertStringContainsString(
                $cadenaEsperada, 
                $html, 
                "El módulo [{$modulo}] no contiene la cadena operativa esperada [{$cadenaEsperada}]."
            );
        }
    }
}
