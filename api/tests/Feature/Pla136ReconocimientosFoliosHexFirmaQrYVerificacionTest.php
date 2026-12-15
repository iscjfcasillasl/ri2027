<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Mail\EnvioDocumentoOficialAlumnoMailable;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class Pla136ReconocimientosFoliosHexFirmaQrYVerificacionTest extends TestCase
{
    #[Test]
    public function sp_expedir_documento_foliado_genera_folios_hexadecimales_y_respeta_libro_maestro(): void
    {
        $alumno = User::where('curp', 'DEMO010101HNNSAL01')->firstOrFail();

        DB::statement('CALL sp_expedir_documento_foliado(?, ?, ?, ?, ?, ?, ?, @p_folio, @p_sello, @p_qr)', [
            'PLANTILLA-PART-RI2027',
            'ALUMNO',
            $alumno->curp,
            '18DCT0100F',
            (string) $alumno->name,
            'Por su destacada participación académica en la Olimpiada Reto Iguana 2027',
            'DITN010101HNNDIR01',
        ]);

        $out = DB::selectOne('SELECT @p_folio AS folio, @p_sello AS sello, @p_qr AS qr');
        $this->assertNotNull($out);
        $this->assertMatchesRegularExpression('/^ITNN-2027-RECO-[0-9A-F]{8}$/', (string) $out->folio);

        $doc = DB::table('vw_documentos_expedidos_detalle')
            ->where('folio_documento', $out->folio)
            ->first();
        $this->assertNotNull($doc);
        $this->assertSame(2027, (int) $doc->numero_libro);
        $this->assertGreaterThanOrEqual(1, (int) $doc->numero_hoja);
        $this->assertGreaterThanOrEqual(1, (int) $doc->numero_registro_hoja);
        $this->assertLessThanOrEqual(25, (int) $doc->numero_registro_hoja);
        $this->assertMatchesRegularExpression('/^RI27-[0-9A-F]{8}$/', (string) $doc->folio_registro_participante);
    }

    #[Test]
    public function modulo_reconocimiento_muestra_titulo_reconocimiento_folios_hex_convencion_libro_y_pie(): void
    {
        $alumno = User::where('curp', 'DEMO010101HNNSAL01')->firstOrFail();

        $res = $this->actingAs($alumno, 'web')->get('/dashboard/modulo/reconocimiento');
        $res->assertStatus(200);
        $html = $res->getContent();

        $this->assertStringContainsString('RECONOCIMIENTO', $html);
        $this->assertStringContainsString('Libro Maestro', $html);
        $this->assertStringContainsString('Folio del Documento', $html);
        $this->assertStringContainsString('Folio de Participante', $html);
        $this->assertTrue(str_contains($html, 'img/footer.png') || str_contains($html, 'img/pie_documentos_tecnm.png'));
        $this->assertStringNotContainsString('CONSTANCIA OFICIAL DE PARTICIPACIÓN', $html);
    }

    #[Test]
    public function carta_de_aceptacion_carga_firma_autografa_existente_y_codigo_qr_png_real(): void
    {
        $alumno = User::where('curp', 'DEMO010101HNNSAL01')->firstOrFail();

        $res = $this->actingAs($alumno, 'web')->get('/estudiante/mision-instinto/pase');
        $res->assertStatus(200);
        $html = $res->getContent();

        $this->assertStringContainsString('Carta Oficial de Aceptación y Pase', $html);
        $this->assertStringContainsString('/reconocimiento/qr/', $html);
        $this->assertStringContainsString('Folio de Participante', $html);
        $this->assertStringContainsString('Libro 2027', $html);
        $this->assertStringNotContainsString('institucional/18DIT0005W/firma-director_rQiUQ2wxZtkKyxOI.png', $html);
    }

    #[Test]
    public function verificacion_publica_del_documento_muestra_datos_de_participacion_libro_logos_y_folios_hex(): void
    {
        $doc = DB::table('vw_documentos_expedidos_detalle')
            ->where('curp_destinatario', 'DEMO010101HNNSAL01')
            ->orderByDesc('fecha_expedicion')
            ->first();

        $this->assertNotNull($doc);

        $res = $this->get('/verificar-documento/' . $doc->folio_documento);
        $res->assertStatus(200);
        $html = $res->getContent();

        $this->assertStringContainsString('Documento Auténtico y Verificado en el Libro Maestro', $html);
        $this->assertStringContainsString('Datos de Registro del Documento en el Libro Maestro Institucional', $html);
        $this->assertStringContainsString('Datos de Participación y Escuela de Procedencia', $html);
        $this->assertStringContainsString('Folio del Documento', $html);
        $this->assertStringContainsString('Folio de Participante', $html);
        $this->assertStringContainsString((string) $doc->folio_documento, $html);
    }

    #[Test]
    public function descarga_pdf_de_reconocimiento_y_de_pase_directo_retorna_pdf_valido(): void
    {
        $alumno = User::where('curp', 'DEMO010101HNNSAL01')->firstOrFail();

        $docReco = DB::table('vw_documentos_expedidos_detalle')
            ->where('curp_destinatario', $alumno->curp)
            ->where('codigo_tipo_documento', '<>', 'PASE_DIRECTO_ITNN')
            ->orderByDesc('fecha_expedicion')
            ->first();

        $this->assertNotNull($docReco);
        $resPdfReco = $this->actingAs($alumno, 'web')->get('/reconocimiento/pdf/' . $docReco->folio_documento);
        $resPdfReco->assertStatus(200);
        $resPdfReco->assertHeader('content-type', 'application/pdf');

        $docPase = DB::table('vw_documentos_expedidos_detalle')
            ->where('curp_destinatario', $alumno->curp)
            ->where('codigo_tipo_documento', 'PASE_DIRECTO_ITNN')
            ->orderByDesc('fecha_expedicion')
            ->first();

        if ($docPase) {
            $resPdfPase = $this->actingAs($alumno, 'web')->get('/reconocimiento/pdf/' . $docPase->folio_documento);
            $resPdfPase->assertStatus(200);
            $resPdfPase->assertHeader('content-type', 'application/pdf');
        }
    }

    #[Test]
    public function tests_vocacional_e_iq_garantizan_contraste_barra_progreso_visible_y_preguntas_grandes(): void
    {
        $alumno = User::where('curp', 'DEMO010101HNNSAL01')->firstOrFail();

        $resVoc = $this->actingAs($alumno, 'web')->get('/dashboard/modulo/test-vocacional');
        $resVoc->assertStatus(200);
        $htmlVoc = $resVoc->getContent();
        $this->assertStringContainsString('bg-[#0d1b33]', $htmlVoc);

        $srcVoc = (string) file_get_contents(resource_path('views/dashboard/modulos/seccion_test_vocacional.blade.php'));
        $this->assertStringContainsString('barraProgresoVocacional', $srcVoc);
        $this->assertStringContainsString('text-lg sm:text-xl lg:text-2xl', $srcVoc);
        $this->assertStringContainsString('actualizarProgresoVocacional', $srcVoc);

        $resIq = $this->actingAs($alumno, 'web')->get('/dashboard/modulo/test-iq');
        $resIq->assertStatus(200);
        $htmlIq = $resIq->getContent();
        $this->assertStringContainsString('actualizarProgresoIq', $htmlIq);

        $srcIq = (string) file_get_contents(resource_path('views/dashboard/modulos/seccion_test_iq.blade.php'));
        $this->assertStringContainsString('barraProgresoIq', $srcIq);
        $this->assertStringContainsString('text-lg sm:text-xl lg:text-2xl', $srcIq);
        $this->assertStringContainsString('bg-[#0d1b33]', $srcIq);
    }

    #[Test]
    public function css_compilado_vite_no_contiene_sintaxis_rota_de_gradiente_doble_direccion(): void
    {
        $manifestPath = public_path('build/manifest.json');
        $this->assertFileExists($manifestPath);

        $manifest = json_decode((string) file_get_contents($manifestPath), true);
        $cssFile = $manifest['resources/css/app.css']['file'] ?? null;
        $this->assertNotEmpty($cssFile);

        $cssPath = public_path('build/' . $cssFile);
        $this->assertFileExists($cssPath);
        $css = (string) file_get_contents($cssPath);

        $this->assertStringNotContainsString('linear-gradient(to bottom right,var(--tw-gradient-stops', $css);
        $this->assertStringNotContainsString('linear-gradient(to right,var(--tw-gradient-stops', $css);
    }

    #[Test]
    public function centro_descarga_y_envio_correo_aparece_en_modulos_alumno_y_envia_pdf_con_logos_itnn_y_evento(): void
    {
        Mail::fake();

        $alumno = User::where('curp', 'DEMO010101HNNSAL01')->firstOrFail();

        foreach (['/dashboard/modulo/reconocimiento', '/dashboard/modulo/mi-pase', '/dashboard/modulo/resultados'] as $urlModulo) {
            $resModulo = $this->actingAs($alumno, 'web')->get($urlModulo);
            $resModulo->assertStatus(200);
            $htmlModulo = $resModulo->getContent();
            $this->assertStringContainsString('Centro de Descarga y Envío de Documentos Oficiales', $htmlModulo, "Falta centro de documentos en {$urlModulo}");
            $this->assertStringContainsString('docElegidoSelect', $htmlModulo, "Falta selector de documento en {$urlModulo}");
            $this->assertStringContainsString('btnDescargarDocElegido', $htmlModulo, "Falta botón descarga PDF en {$urlModulo}");
            $this->assertStringContainsString('btnEnviarDocCorreo', $htmlModulo, "Falta botón envío correo en {$urlModulo}");
        }

        $doc = DB::table('vw_documentos_expedidos_detalle')
            ->where('curp_destinatario', $alumno->curp)
            ->orderByDesc('fecha_expedicion')
            ->first();
        $this->assertNotNull($doc);

        $correoDestino = 'sustentante.prueba@nortenayarit.tecnm.mx';
        $resPost = $this->actingAs($alumno, 'web')->postJson('/estudiante/documento/enviar-correo', [
            'folio' => $doc->folio_documento,
            'correo_destino' => $correoDestino,
        ]);

        $resPost->assertStatus(200)->assertJson([
            'success' => true,
            'folio' => $doc->folio_documento,
            'correo_destino' => $correoDestino,
        ]);

        Mail::assertSent(EnvioDocumentoOficialAlumnoMailable::class, function (EnvioDocumentoOficialAlumnoMailable $mail) use ($correoDestino, $doc) {
            if (! $mail->hasTo($correoDestino)) {
                return false;
            }
            $adjuntos = $mail->attachments();
            if (count($adjuntos) < 1) {
                return false;
            }
            $html = $mail->render();

            return str_contains($html, (string) $doc->folio_documento)
                && str_contains($html, 'alt="Logo Oficial ITNN"')
                && str_contains($html, 'alt="Logo Reto Iguana 2027"')
                && str_contains($html, 'Instituto Tecnológico del Norte de Nayarit')
                && str_contains($html, 'Reto Iguana');
        });
    }
}
