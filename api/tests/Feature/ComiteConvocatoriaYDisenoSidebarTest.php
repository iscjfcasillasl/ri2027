<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\CatCargoComite;
use App\Models\CatTipoComite;
use App\Models\Convocatoria;
use App\Models\DetConvocatoriaComite;
use App\Models\IdentidadInstitucional;
use App\Models\Persona;
use App\Models\PlantelConfiguracion;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ComiteConvocatoriaYDisenoSidebarTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * 1. Verifica que los estilos del tema ocultan .fi-sidebar-header y aplican
     * los colores institucionales por tokens `var(--ri-*)` (PLA-041).
     */
    public function test_estilos_sidebar_header_oculto_y_colores_institucionales_presentes(): void
    {
        $view = Blade::render('@include("filament.partials.theme-styles")');

        // Eliminación del contenedor blanco redundante arriba de Escritorio
        $this->assertStringContainsString('.fi-sidebar-header', $view);
        $this->assertStringContainsString('display: none !important;', $view);

        // Alineación del menú lateral abarcando el total de la página a lo alto (Full-Height 100vh)
        $this->assertStringContainsString('.fi-sidebar', $view);
        $this->assertStringContainsString('top: 0 !important;', $view);
        $this->assertStringContainsString('height: 100vh !important;', $view);

        // Consistencia de fondo de lienzo y topbar por tokens canónicos
        // (equivalente a los antiguos #f4f6f9 y #1b396a).
        $this->assertStringContainsString('var(--ri-canvas)', $view);
        $this->assertStringContainsString('var(--ri-sidebar-bg)', $view);
        $this->assertStringContainsString('var(--ri-header-bg)', $view);
        $this->assertStringNotContainsString('#f4f6f9', strtolower($view));
        $this->assertStringNotContainsString('#1b396a', strtolower($view));
    }

    /**
     * 2. Verifica que el Topbar renderiza estrictamente los dos logotipos sin rótulos de texto lateral.
     */
    public function test_topbar_renderiza_estrictamente_dos_logotipos_sin_texto_redundante(): void
    {
        $view = Blade::render('@include("filament.partials.topbar-header-brand")');

        // Deben existir los dos logotipos (ITNN y Reto Iguana)
        $this->assertStringContainsString('Logo Oficial ITNN', $view);
        $this->assertStringContainsString('Logo Reto Iguana', $view);

        // No debe contener rótulos redundantes de texto al lado de los logotipos
        $this->assertStringNotContainsString('fi-sidebar-brand-text', $view);
        $this->assertStringNotContainsString('fi-sidebar-brand-title', $view);
        $this->assertStringNotContainsString('fi-sidebar-brand-subtitle', $view);
    }

    /**
     * 3. Verifica la ejecución del Stored Procedure sp_guardar_configuracion_plantel (ITNN Sede vs Plantel NMS).
     */
    public function test_stored_procedure_guardar_configuracion_plantel_itnn_y_nms(): void
    {
        // A. Guardar configuración ITNN (con portada)
        $resItnn = DB::select('CALL sp_guardar_configuracion_plantel(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
            '18DIT0005W',
            'TECNM',
            1, // es_sede_itnn
            'Instituto Tecnológico del Norte de Nayarit',
            'ITNN',
            '63400',
            '00001',
            'Carretera Ruiz-San Pedro km 3.5',
            '3192330440',
            '3192330441',
            'contacto@nortenayarit.tecnm.mx',
            null,
            'M.C.',
            'images/logos/logo_itnn.png',
            'img/banner_convocatoria_reto_iguana_2027.png',
            1
        ]);

        $this->assertNotEmpty($resItnn);
        $this->assertEquals('CONFIGURACION_GUARDADA', $resItnn[0]->estatus);

        $cfgItnn = DB::table('planteles_configuracion')->where('clave_plantel', '18DIT0005W')->first();
        $this->assertNotNull($cfgItnn);
        $this->assertEquals(1, $cfgItnn->es_sede_itnn);
        $this->assertEquals('img/banner_convocatoria_reto_iguana_2027.png', $cfgItnn->ruta_portada_itnn);

        // B. Guardar configuración Plantel NMS (sin portada: debe quedar en NULL)
        // Asegurar que existe un plantel de prueba en planteles_medio_superior
        // PLA-050: sin entidad/municipio/localidad; ubicación por asentamiento.
        DB::table('planteles_medio_superior')->updateOrInsert(
            ['clave_plantel' => '18ETC0001Z'],
            [
                'codigo_subsistema' => 'CECYTEN',
                'nombre' => 'CECYTEN Plantel 01 Ruiz',
                'codigo_postal' => '63400',
                'id_asentamiento' => '00001',
                'activo' => 1,
            ]
        );

        $resNms = DB::select('CALL sp_guardar_configuracion_plantel(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
            '18ETC0001Z',
            'CECYTEN',
            0, // es_sede_itnn = false
            'CECYTEN Plantel 01 Ruiz',
            'CECYTEN-01',
            '63400',
            '00001',
            'Av. Principal s/n',
            '3192330999',
            null,
            'cecyten01@cecyten.edu.mx',
            null,
            'LIC.',
            'planteles/logos/cecyten.png',
            'intento_de_portada_itnn.png', // Debe anularse porque no es sede
            1
        ]);

        $this->assertNotEmpty($resNms);
        $cfgNms = DB::table('planteles_configuracion')->where('clave_plantel', '18ETC0001Z')->first();
        $this->assertNotNull($cfgNms);
        $this->assertEquals(0, $cfgNms->es_sede_itnn);
        $this->assertNull($cfgNms->ruta_portada_itnn, 'La portada debe ser estrictamente NULL para planteles NMS participantes');
    }

    /**
     * 4. Verifica los Stored Procedures del Comité (Registro, Actualización y Baja Lógica).
     */
    public function test_stored_procedures_comite_convocatoria_registro_actualizacion_y_baja_logica(): void
    {
        // Asegurar que existe una persona de prueba
        $curpTest = 'TEST800101HNNXXX01';
        Persona::updateOrCreate(
            ['curp' => $curpTest],
            [
                'nombre'             => 'ROBERTO',
                'primer_apellido'    => 'HERNANDEZ',
                'segundo_apellido'   => 'LINARES',
                'correo_electronico' => 'rhernandez@nortenayarit.tecnm.mx',
                'telefono'           => '3192331122',
            ]
        );

        $convocatoria = Convocatoria::first();
        $cveConvocatoria = $convocatoria ? $convocatoria->codigo_convocatoria : 'CONV2027';

        // 1. Registro vía Stored Procedure
        $resReg = DB::select('CALL sp_registrar_integrante_comite(?, ?, ?, ?, ?, ?, ?)', [
            $cveConvocatoria,
            $curpTest,
            'COORD-CB',
            'DR.',
            'Departamento de Ciencias Básicas ITNN',
            3,
            1
        ]);

        $this->assertNotEmpty($resReg);
        $this->assertEquals('REGISTRADO', $resReg[0]->estatus);

        // 2. Consulta en la vista 5NF
        $vistaRow = DB::table('vw_convocatoria_comite_detalle')
            ->where('cve_convocatoria', $cveConvocatoria)
            ->where('curp', $curpTest)
            ->where('cve_cargo_comite', 'COORD-CB')
            ->first();

        $this->assertNotNull($vistaRow);
        $this->assertEquals('DR. ROBERTO HERNANDEZ LINARES', $vistaRow->integrante_nombre_completo);
        $this->assertEquals('Coordinador de Ciencias Básicas', $vistaRow->nombre_cargo);
        $this->assertEquals('EVALUADOR', $vistaRow->tipo_comite);
        $this->assertEquals(1, $vistaRow->aparece_en_constancias);

        // 3. Actualización vía Stored Procedure
        $resAct = DB::select('CALL sp_actualizar_integrante_comite(?, ?, ?, ?, ?, ?, ?)', [
            $cveConvocatoria,
            $curpTest,
            'COORD-CB',
            'DR.',
            'División de Estudios Superiores y Ciencias Básicas',
            2,
            1
        ]);

        $this->assertNotEmpty($resAct);
        $this->assertEquals('ACTUALIZADO', $resAct[0]->estatus);

        $rowAct = DB::table('det_convocatoria_comite')
            ->where('cve_convocatoria', $cveConvocatoria)
            ->where('curp', $curpTest)
            ->where('cve_cargo_comite', 'COORD-CB')
            ->first();

        $this->assertEquals(2, $rowAct->orden_firma);
        $this->assertEquals('División de Estudios Superiores y Ciencias Básicas', $rowAct->departamento_adscripcion);

        // 4. Baja Lógica vía Stored Procedure (sin borrado físico)
        $resDel = DB::select('CALL sp_eliminar_integrante_comite(?, ?, ?)', [
            $cveConvocatoria,
            $curpTest,
            'COORD-CB',
        ]);

        $this->assertNotEmpty($resDel);
        $this->assertEquals('DESACTIVADO', $resDel[0]->estatus);

        $rowDes = DB::table('det_convocatoria_comite')
            ->where('cve_convocatoria', $cveConvocatoria)
            ->where('curp', $curpTest)
            ->where('cve_cargo_comite', 'COORD-CB')
            ->first();

        $this->assertNotNull($rowDes, 'El registro no debe eliminarse físicamente de la base de datos');
        $this->assertEquals(0, $rowDes->es_activo, 'El registro debe marcarse como inactivo');
    }

    /**
     * 5. Verifica que la tabla de identidad institucional distingue los dos emblemas oficiales.
     */
    public function test_identidad_institucional_distingue_logo_itnn_y_logo_reto_iguana(): void
    {
        $itnn = DB::table('identidad_institucional')->where('codigo_institucion', 'ITNN')->first();
        $reto = DB::table('identidad_institucional')->where('codigo_institucion', 'RETO_IGUANA')->first();

        $this->assertNotNull($itnn);
        $this->assertNotNull($reto);

        // Deben ser rutas de archivos o identificadores diferentes
        $this->assertNotEquals($itnn->ruta_logotipo_png, $reto->ruta_logotipo_png);
    }

    /**
     * 6. Verifica que ComiteRelationManager se renderiza y monta acciones sin excepciones de clases.
     */
    public function test_comite_relation_manager_se_renderiza_sin_excepciones(): void
    {
        $convocatoria = Convocatoria::first();
        if (!$convocatoria) {
            $convocatoria = Convocatoria::create([
                'codigo_convocatoria' => 'CONV2027',
                'nombre' => 'Convocatoria Oficial Reto Iguana 2027',
                'anio' => 2027,
                'fecha_publicacion' => '2026-01-01',
                'fecha_inicio_registro' => '2026-01-01',
                'fecha_cierre_registro' => '2026-03-31',
                'activa' => 1,
            ]);
        }

        \Livewire\Livewire::test(
            \App\Filament\Admin\Resources\ConvocatoriaResource\RelationManagers\ComiteRelationManager::class,
            [
                'ownerRecord' => $convocatoria,
                'pageClass'   => \App\Filament\Admin\Resources\ConvocatoriaResource\Pages\EditConvocatoria::class,
            ]
        )
            ->assertSuccessful()
            ->assertTableActionExists('create');
    }
}

