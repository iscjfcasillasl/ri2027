<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Reconocimientos\Services\DocumentRenderService;
use App\Domains\Reconocimientos\Services\DynamicTokenHydratorService;
use App\Http\Controllers\PsicometricoEstudianteController;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use ReflectionMethod;
use Tests\TestCase;

final class Spec037PlantillasFormatoOficialEImagenesIqTest extends TestCase
{
    public function test_7_plantillas_oficiales_usan_formato_carta_vertical_e_imagenes_institucionales(): void
    {
        $idsOficiales = [
            '01JPLT34REC0PART1C1PANT001',
            '01JPLT34CARTAACEPTAC10N007',
            '01JPLT34PASED1RECT01TNN006',
            '01JPLT34C0NSTANC1AASES0005',
            '01JPLT34D1PLGANAD0RPLAN002',
            '01JPLT34D1PLSUBS1STEMAE003',
            '01JPLT34GALARD0NGENERAL004',
        ];

        $activosRequeridos = [
            'fondo_marco_tecnm.jpg',
            'encabezado_sep_tecnm.png',
            'logo_itnn_circular.png',
            'logo_reto_iguana_oficial.png',
            'pie_margarita_maza_tecnm.png',
            'firma_director_itnn.png',
        ];

        foreach ($activosRequeridos as $archivo) {
            $this->assertFileExists(storage_path('app/public/plantillas_media/oficiales/' . $archivo));
            $this->assertFileExists(public_path('storage/plantillas_media/oficiales/' . $archivo));
        }

        foreach ($idsOficiales as $id) {
            $row = DB::table('vw_doc_plantillas')->where('id', $id)->first();
            $this->assertNotNull($row, "Debe existir la plantilla {$id}");
            $this->assertSame('CARTA', strtoupper((string) $row->papel_codigo));
            $this->assertSame('V', strtoupper((string) $row->orientacion));

            $schema = json_decode((string) $row->schema_json, true);
            $this->assertIsArray($schema);
            $this->assertSame('/storage/plantillas_media/oficiales/fondo_marco_tecnm.jpg', $schema['page_config']['background_image'] ?? '');
            $this->assertSame('fill', $schema['page_config']['background_fit'] ?? '');

            $jsonStr = (string) $row->schema_json;
            $this->assertStringContainsString('encabezado_sep_tecnm.png', $jsonStr);
            $this->assertStringContainsString('pie_margarita_maza_tecnm.png', $jsonStr);
            $this->assertStringContainsString('firma_director_itnn.png', $jsonStr);
            $this->assertStringContainsString('VALIDACIÓN PÚBLICA QR', $jsonStr);
            $this->assertStringContainsString('LIBRO MAESTRO', $jsonStr);
        }
    }

    public function test_vista_previa_alumno_y_pdf_descargado_comparten_misma_plantilla_studio_v34_en_1_hoja(): void
    {
        $blade = (string) file_get_contents(resource_path('views/dashboard/modulos/seccion_reconocimiento_alumno.blade.php'));
        $this->assertStringContainsString('data-origen-plantilla="studio-v34"', $blade);
        $this->assertStringContainsString('renderizarHtmlDocumento', $blade);

        $ctrl = app(PsicometricoEstudianteController::class);
        $ref = new ReflectionMethod($ctrl, 'prepararDocumentoPdf');
        $ref->setAccessible(true);

        $user = User::where('curp', 'DEMO010101HNNSAL01')->first();
        $this->assertNotNull($user);

        // Carta de Aceptación y Pase en 1 sola hoja con fondo oficial TecNM
        $resCarta = $ref->invoke($ctrl, 'ITNN-2027-ACPT-8E8C07BA', $user);
        $this->assertSame('01JPLT34CARTAACEPTAC10N007', $resCarta['datos']['plantilla_v34_id'] ?? '');
        $this->assertSame(1, preg_match_all('/\/Type\s*\/Page\b(?!s)/', (string) $resCarta['pdfBytes']));

        // HTML renderizado incluye los data-URIs base64 del fondo, encabezado, pie y QR con logo
        $plt = (array) DB::table('vw_doc_plantillas')->where('id', '01JPLT34REC0PART1C1PANT001')->first();
        $datos = app(DynamicTokenHydratorService::class)->obtenerDatosEstudianteReal('DEMO010101HNNSAL01');
        $html = app(DocumentRenderService::class)->renderizarHtmlDocumento($plt, $datos, false);

        $this->assertStringContainsString('data:image/jpeg;base64,', $html);
        $this->assertStringContainsString('data:image/png;base64,', $html);
        $this->assertStringContainsString('VALIDACIÓN PÚBLICA QR', $html);
        $this->assertStringContainsString('LIBRO MAESTRO', $html);
    }

    public function test_test_iq_tiene_imagenes_vectoriales_en_preguntas_y_opciones_de_respuesta(): void
    {
        $preguntasConImg = DB::table('vw_reactivos_psicometricos_catalogo')
            ->where('codigo_tipo', 'IQ_LOGICO')
            ->whereNotNull('ruta_imagen')
            ->where('ruta_imagen', '<>', '')
            ->get();

        $this->assertGreaterThanOrEqual(10, $preguntasConImg->count());
        foreach ($preguntasConImg as $p) {
            $this->assertFileExists(public_path(ltrim((string) $p->ruta_imagen, '/')));
        }

        $opcionesConImg = DB::table('vw_opciones_psicometricas_catalogo')
            ->whereIn('clave_reactivo_psi', ['IQ_002', 'IQ_004', 'IQ_006', 'IQ_007', 'IQ_017'])
            ->whereNotNull('ruta_imagen')
            ->where('ruta_imagen', '<>', '')
            ->get();

        $this->assertSame(20, $opcionesConImg->count());
        foreach ($opcionesConImg as $op) {
            $this->assertFileExists(public_path(ltrim((string) $op->ruta_imagen, '/')));
        }

        $sp = DB::selectOne("
            SELECT ROUTINE_NAME FROM INFORMATION_SCHEMA.ROUTINES
            WHERE ROUTINE_SCHEMA = DATABASE() AND ROUTINE_NAME = 'sp_actualizar_imagen_opcion_psicometrica'
        ");
        $this->assertNotNull($sp);
    }
}
