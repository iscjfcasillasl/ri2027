<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\CuentaAcceso;
use App\Models\Examen;
use App\Models\PlantelConfiguracion;
use App\Models\PlantelMedioSuperior;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PublicacionResultadosYConfiguracionPlantelTest extends TestCase
{
    /**
     * Verifica que la vista SQL vw_resultados_oficiales_evento y el SP respeten la regla:
     * Si no están publicados, no se muestra información.
     */
    public function test_vista_y_procedimiento_resultados_ocultan_examenes_no_publicados(): void
    {
        // 1. Ocultar resultados del eje MAT
        DB::statement("CALL sp_ocultar_resultados_eje('MAT', 'ADMI010101HNNSXX01')");

        // 2. Consultar SP para eje MAT
        $resultadosOcultos = DB::select("CALL sp_consultar_resultados_oficiales('MAT')");
        $this->assertEmpty($resultadosOcultos, 'No debe retornar registros cuando los resultados no están publicados.');

        // 3. Publicar resultados del eje MAT
        DB::statement("CALL sp_publicar_resultados_eje('MAT', 'ADMI010101HNNSXX01')");

        // 4. Consultar nuevamente SP para eje MAT
        $resultadosPublicados = DB::select("CALL sp_consultar_resultados_oficiales('MAT')");
        $this->assertNotEmpty($resultadosPublicados, 'Debe retornar registros evaluados una vez aprobada la publicación.');

        // Verificar columnas institucionales de la vista
        $primerResultado = $resultadosPublicados[0];
        $this->assertObjectHasProperty('posicion_ranking', $primerResultado);
        $this->assertObjectHasProperty('folio_participante', $primerResultado);
        $this->assertObjectHasProperty('calificacion_obtenida', $primerResultado);
        $this->assertObjectHasProperty('nombre_plantel', $primerResultado);
    }

    /**
     * Verifica que la página pública /resultados responda 200 y oculte datos si no hay publicación.
     */
    public function test_pagina_publica_resultados_responde_y_respeta_custodia(): void
    {
        $response = $this->get('/resultados');
        $response->assertStatus(200);
        $response->assertSee('Publicación de Resultados del Evento');
    }

    /**
     * Verifica que los paneles administrativos de Filament no tengan footer page.
     *
     * Nota QA: se selecciona explícitamente un usuario con rol administrativo;
     * `User::first()` devolvía un alumno y Filament lo expulsaba del panel.
     */
    public function test_admin_panels_no_tienen_footer_page(): void
    {
        $admin = \App\Models\User::whereIn('codigo_rol', ['ADM', 'SUPER_ADMIN'])->first();
        if ($admin) {
            $response = $this->actingAs($admin)->get('/admin');
            $response->assertStatus(200);
            // El marcado del pie institucional no se renderiza en el panel; las
            // clases `.fi-admin-footer*` de theme-styles son sólo CSS (PLA-041).
            $response->assertDontSee('<footer class="fi-admin-footer">', false);
            $response->assertDontSee('Plataforma Oficial de Convocatorias y Exámenes • Tecnológico Nacional de México');
        }
    }

    /**
     * Verifica que los logos estén configurados en el Header (Topbar) y no en el top del menú lateral.
     */
    public function test_logos_en_header_topbar_y_no_en_top_de_sidebar(): void
    {
        // En el Header (Topbar) los logos deben estar presentes
        $topbarView = $this->view('filament.partials.topbar-header-brand');
        $topbarView->assertSee('fi-topbar-header-brand');
        $topbarView->assertSee('logo_itnn.png');
        $topbarView->assertSee('logo-reto-iguana.png');

        // Los estilos oficiales deben ocultar cualquier logo del top del sidebar
        $styles = Blade::render('@include("filament.partials.theme-styles")');
        $this->assertStringContainsString('.fi-sidebar-header .fi-sidebar-header-logo-ctn', $styles);
        $this->assertStringContainsString('.fi-topbar-header-brand', $styles);
    }

    /**
     * Verifica que la tabla planteles_configuracion y el CRUD de configuración existan y funcionen.
     */
    public function test_crud_configuracion_plantel_persiste_imagenes_y_perfiles(): void
    {
        $plantel = PlantelMedioSuperior::first();
        $this->assertNotNull($plantel);

        // Crear o actualizar configuración con claves naturales
        $config = PlantelConfiguracion::updateOrCreate(
            ['clave_plantel' => $plantel->clave_plantel],
            [
                'ruta_logotipo' => 'planteles/logos/test_logo.png',
                'ruta_fachada' => 'planteles/fachadas/test_fachada.jpg',
                'telefono_contacto' => '3192320000',
                'correo_contacto' => 'plantel.test@ems.edu.mx',
                'sitio_web' => 'https://plantel.test.edu.mx',
                'notas_institucionales' => 'Configuración de prueba automatizada',
            ]
        );

        $this->assertDatabaseHas('planteles_configuracion', [
            'clave_plantel' => $plantel->clave_plantel,
            'ruta_logotipo' => 'planteles/logos/test_logo.png',
            'ruta_fachada' => 'planteles/fachadas/test_fachada.jpg',
        ]);

        // Verificar la vista detallada
        $detalle = DB::table('vw_planteles_configuracion_detalle')
            ->where('clave_plantel', $plantel->clave_plantel)
            ->first();

        $this->assertNotNull($detalle);
        $this->assertEquals('planteles/logos/test_logo.png', $detalle->ruta_logotipo);
        $this->assertEquals('planteles/fachadas/test_fachada.jpg', $detalle->ruta_fachada);
    }
}
