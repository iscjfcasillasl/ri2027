<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\ExportacionAnaliticaService;
use App\Services\FolioHexadecimalService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RefactorizacionMaestraSprintTest extends TestCase
{
    use DatabaseTransactions;
    /**
     * Verifica que el endpoint de auto-refresco CSRF esté activo y entregue tokens válidos.
     */
    public function test_endpoint_csrf_token_entrega_token_valido(): void
    {
        $response = $this->get('/csrf-token');
        $response->assertStatus(200);
        $response->assertJsonStructure(['csrf_token']);
        $this->assertNotEmpty($response->json('csrf_token'));
    }

    /**
     * Verifica que la barra de navegación sea Single-Row y contenga "Consultas" y el login enmascarado.
     */
    public function test_navbar_single_row_con_consultas_y_login_enmascarado(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        // Sin doble fila de identidades aislada
        $response->assertDontSee('id="bloque-identidades-header"', false);

        // Contiene la sección Consultas formal en el menú
        $response->assertSee('Consultas', false);
        $response->assertSee('#libro-maestro-consulta', false);

        // Contiene botón Iniciar Sesión enmascarado con el logotipo
        $response->assertSee('Iniciar Sesión', false);
        $response->assertSee('Acceso Seguro', false);
        $response->assertSee('logo-reto-iguana.png', false);
    }

    /**
     * Verifica la dualidad de máscaras hexadecimales en folios digitales y Libro Maestro.
     */
    public function test_dualidad_mascaras_hexadecimales_isomorficas(): void
    {
        $servicio = app(FolioHexadecimalService::class);

        // Generación de Máscara 1 y Máscara 2
        $mascara1 = $servicio->generarMascaraEstandar('2027', 'PART', 1);
        $mascara2 = $servicio->generarMascaraAsciiHex('2027', 'PART', 1);

        $this->assertEquals('ITNN-2027-PART-00000001', $mascara1);
        $this->assertEquals('49544E4E-2027-50415254-00000001', $mascara2);

        // Conversión bidireccional
        $this->assertEquals($mascara1, $servicio->convertirAsciiHexAEstandar($mascara2));
        $this->assertEquals($mascara2, $servicio->convertirEstandarAAsciiHex($mascara1));

        // Registro de un documento de prueba en el Libro Maestro para consultar con ambas máscaras
        DB::statement('CALL sp_registrar_documento_libro_maestro(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
            $mascara1,
            'PLANTILLA-PART-RI2027',
            'CONV2027',
            'CONSTANCIA_PARTICIPANTE',
            'ALUMNO',
            'DEMO010101HNNSAL01',
            '18DCT0100F',
            'JUAN PÉREZ DEMO',
            'Por su destacada participación',
            'PARTICIPACION',
            'FASE_1',
            1,
            'ADMI010101HNNSXX01',
        ]);

        // Consulta pública con Máscara Estándar 1
        $res1 = $this->get("/api/public/certificados/consultar?folio={$mascara1}");
        $res1->assertStatus(200);
        $res1->assertJsonPath('autentico', true);
        $res1->assertJsonPath('documento.folio_estandar', $mascara1);
        $res1->assertJsonPath('documento.folio_ascii_hex', $mascara2);

        // Consulta pública con Máscara Completa ASCII 2
        $res2 = $this->get("/api/public/certificados/consultar?folio={$mascara2}");
        $res2->assertStatus(200);
        $res2->assertJsonPath('autentico', true);
        $res2->assertJsonPath('documento.folio_estandar', $mascara1);
        $res2->assertJsonPath('documento.folio_ascii_hex', $mascara2);
    }

    /**
     * Verifica la exportación multiformato en los 4 formatos requeridos: xlsx, csv, pdf, docx.
     */
    public function test_servicio_exportacion_multiformato_cuatro_formatos(): void
    {
        $servicio = app(ExportacionAnaliticaService::class);
        $encabezados = ['Identificador', 'Nombre', 'Plantel', 'Puntaje'];
        $filas = [
            ['id' => 'ALUM01', 'nombre' => 'Alumno Uno', 'plantel' => 'CBTIS 100', 'puntaje' => '95.5'],
            ['id' => 'ALUM02', 'nombre' => 'Alumno Dos', 'plantel' => 'CETIS 110', 'puntaje' => '88.0'],
        ];

        // 1. CSV
        $resCsv = $servicio->exportarCsv('Reporte_Prueba', $encabezados, $filas);
        $this->assertEquals(200, $resCsv->getStatusCode());
        $this->assertStringContainsString('text/csv', (string) $resCsv->headers->get('Content-Type'));

        // 2. XLSX OpenXML
        $resXlsx = $servicio->exportarExcelXlsx('Reporte_Prueba', $encabezados, $filas);
        $this->assertEquals(200, $resXlsx->getStatusCode());
        $this->assertStringContainsString('spreadsheetml', (string) $resXlsx->headers->get('Content-Type'));
        $this->assertStringStartsWith('PK', $resXlsx->getContent()); // Cabecera estándar ZIP OpenXML

        // 3. DOCX OpenXML
        $resDocx = $servicio->exportarWordDocx('Reporte_Prueba', $encabezados, $filas);
        $this->assertEquals(200, $resDocx->getStatusCode());
        $this->assertStringContainsString('wordprocessingml', (string) $resDocx->headers->get('Content-Type'));
        $this->assertStringStartsWith('PK', $resDocx->getContent()); // Cabecera estándar ZIP OpenXML

        // 4. PDF Carta
        $resPdf = $servicio->exportarPdf('Reporte_Prueba', $encabezados, $filas);
        $this->assertEquals(200, $resPdf->getStatusCode());
        $this->assertStringContainsString('application/pdf', (string) $resPdf->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $resPdf->getContent());
    }

    /**
     * Verifica que el registro de docentes soporte asignación dual DOC_EVAL_COORD y excluya ITNN de planteles EMS.
     */
    public function test_registro_docente_soporta_rol_dual_y_excluye_itnn(): void
    {
        // 1. Verificar que ITNN (18DIT0005W) no está activo en planteles_medio_superior
        $conteoItnn = DB::table('vw_planteles_medio_superior_detalle')
            ->where('clave_plantel', '18DIT0005W')
            ->count();
        $this->assertEquals(0, $conteoItnn, 'El ITNN (18DIT0005W) no debe figurar en el catálogo de planteles EMS.');

        // 2. Director EMS registra docente con función dual DOC_EVAL_COORD
        $director = User::where('curp', 'DEMO010101HNNSDR02')->first();
        $curpDocenteDual = 'DOCD850101HNNRXX01';

        // Limpiar previo en orden de integridad referencial
        DB::table('cuentas_acceso')->where('curp', $curpDocenteDual)->delete();
        DB::table('convocatoria_docentes_plantel')->where('curp_docente', $curpDocenteDual)->delete();
        DB::table('historial_docentes_plantel')->where('curp', $curpDocenteDual)->delete();
        DB::table('docentes')->where('curp', $curpDocenteDual)->delete();
        DB::table('personas')->where('curp', $curpDocenteDual)->delete();

        $response = $this->actingAs($director)->postJson('/dashboard/planteles-ems/docentes/registrar', [
            'curp'                  => $curpDocenteDual,
            'nombre'                => 'DOCENTE DUAL PRUEBA',
            'primer_apellido'       => 'HERNÁNDEZ',
            'segundo_apellido'      => 'GÓMEZ',
            'codigo_genero'         => 'H',
            'telefono'              => '3119876543',
            'correo_electronico'    => 'docente.dual.prueba@tecnm.mx',
            'funcion_institucional' => 'DOC_EVAL_COORD',
            'especialidad'          => 'Ciencias Básicas (Matemáticas / Física)',
            'clave_plantel'         => '18DCT0100F',
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);

        // Verificar que la cuenta de acceso fue creada con su perfil
        $cuenta = DB::table('cuentas_acceso')->where('curp', $curpDocenteDual)->first();
        $this->assertNotNull($cuenta);
        $this->assertEquals('DOC_EVAL', $cuenta->codigo_rol);
    }
}
