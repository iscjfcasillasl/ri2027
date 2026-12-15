<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\CodigoQrService;
use App\Services\FolioHexadecimalService;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Pla141PlantelesExamenDocumentosPerfilTestsMisionTest extends TestCase
{
    public function test_planteles_validados_excluye_fixtures_y_muestra_logos_en_home_y_directorio(): void
    {
        $filas = DB::table('vw_planteles_participantes_postal')->get();
        $this->assertNotEmpty($filas);

        foreach ($filas as $p) {
            $clave = strtoupper((string) $p->clave_plantel);
            $nombre = strtoupper((string) $p->nombre_plantel);
            $this->assertFalse(str_starts_with($clave, '18TST'), "Fixture 18TST filtrado incorrectamente: {$clave}");
            $this->assertStringNotContainsString('PLANTEL ALUMNO', $nombre);
            $this->assertStringNotContainsString('PLANTEL DIRECTOR', $nombre);
            $this->assertStringNotContainsString('OTRO PLANTEL', $nombre);
        }

        $respHome = $this->get('/');
        $respHome->assertOk();
        $respHome->assertSee('Bachilleratos y Preparatorias Participantes');
        $respHome->assertDontSee('CBTIS 100 - Plantel Alumno');
        $respHome->assertDontSee('CBTIS 200 - Otro Plantel');

        $respDir = $this->get('/planteles');
        $respDir->assertOk();
        $respDir->assertDontSee('CBTIS 100 - Plantel Alumno');
        $respDir->assertDontSee('CBTIS 100 - Plantel Director');
    }

    public function test_folio_hex_completo_en_url_qr_iso_18004_y_verificacion_publica(): void
    {
        $folioService = app(FolioHexadecimalService::class);
        $folioEjemplo = 'ITNN-2027-PART-00000045';
        $tokenHex = $folioService->codificarFolioUrlHex($folioEjemplo);

        $this->assertMatchesRegularExpression('/^[0-9A-F]+$/', $tokenHex);
        $this->assertStringNotContainsString('-', $tokenHex);
        $this->assertSame($folioEjemplo, $folioService->decodificarFolioUrlHex($tokenHex));

        $variantes = $folioService->obtenerVariantesBusqueda($tokenHex);
        $this->assertContains($folioEjemplo, $variantes);

        // QR estándar ISO/IEC 18004 válido en PNG
        $qrService = app(CodigoQrService::class);
        $matriz = $qrService->generarMatriz('https://retoiguana.itnn.mx/verificar-documento/' . $tokenHex);
        $this->assertGreaterThanOrEqual(21, count($matriz));
        $this->assertSame(count($matriz), count($matriz[0]));

        $respQr = $this->get('/reconocimiento/qr/' . $tokenHex);
        $respQr->assertOk();
        $respQr->assertHeader('Content-Type', 'image/png');
        $this->assertStringStartsWith("\x89PNG", (string) $respQr->getContent());

        // Verificación pública usando el token hexadecimal completo de un documento real
        $docReal = DB::table('vw_documentos_expedidos_detalle')->orderByDesc('fecha_expedicion')->first();
        if ($docReal && ! empty($docReal->folio_documento)) {
            $tokenReal = $folioService->codificarFolioUrlHex((string) $docReal->folio_documento);
            $respVerif = $this->get('/verificar-documento/' . $tokenReal);
            $respVerif->assertOk();
            $respVerif->assertSee('Documento Auténtico y Verificado en el Libro Maestro');
            $respVerif->assertDontSee('(HEX)');
        }
    }

    public function test_reconocimiento_pase_y_centro_documentos_sin_etiquetas_hex_y_sin_boton_redundante(): void
    {
        $alumno = User::where('codigo_rol', 'ALUM')->first();
        $this->assertNotNull($alumno);

        // Verificar plantillas v2 oficiales TecNM con archivos reales en disco
        $plantillaV2 = DB::table('plantillas_reconocimientos')
            ->where('codigo_plantilla', 'PLANTILLA-PART-RI2027-V2')
            ->first();
        $this->assertNotNull($plantillaV2);
        $this->assertTrue(is_file(public_path((string) $plantillaV2->ruta_fondo)));
        $this->assertTrue(is_file(public_path((string) $plantillaV2->ruta_encabezado)));
        $this->assertTrue(is_file(public_path((string) $plantillaV2->ruta_pie_pagina)));

        $respReco = $this->actingAs($alumno, 'web')->get('/dashboard/modulo/reconocimiento');
        $respReco->assertOk();
        $htmlReco = (string) $respReco->getContent();
        $this->assertStringContainsString('Reconocimiento Oficial de Participación', $htmlReco);
        $this->assertTrue(
            str_contains($htmlReco, 'img/background_frame.jpg') || str_contains($htmlReco, 'img/fondo_diploma_reto_iguana.png'),
            'El reconocimiento debe renderizar la imagen oficial de fondo.'
        );
        $this->assertTrue(
            str_contains($htmlReco, 'img/footer.png') || str_contains($htmlReco, 'img/pie_documentos_tecnm.png'),
            'El reconocimiento debe renderizar el pie de página gráfico institucional.'
        );
        $this->assertStringNotContainsString('(HEX)', $htmlReco);
        $this->assertStringNotContainsString('FOLIO HEX:', $htmlReco);
        $this->assertStringNotContainsString('Ir a Mi Reconocimiento', $htmlReco);

        $respPase = $this->actingAs($alumno, 'web')->get('/dashboard/modulo/mi-pase');
        $respPase->assertOk();
        $htmlPase = (string) $respPase->getContent();
        $this->assertStringContainsString('Carta Oficial de Aceptación y Pase', $htmlPase);
        $this->assertStringNotContainsString('(HEX)', $htmlPase);
    }

    public function test_sala_examen_muestra_todos_los_ejes_activos_y_endpoint_seleccionar_eje(): void
    {
        $alumno = User::where('codigo_rol', 'ALUM')->first();
        $this->assertNotNull($alumno);

        $ejesActivos = DB::table('vw_cat_ejes_conocimiento_activos')->get();
        $this->assertGreaterThan(1, $ejesActivos->count());

        $respSala = $this->actingAs($alumno, 'web')->get('/dashboard/modulo/aplicacion-fase1');
        $respSala->assertOk();
        $htmlSala = (string) $respSala->getContent();
        $this->assertStringContainsString('selectorEjesSalaExamen', $htmlSala);
        $this->assertStringContainsString('Ejes Temáticos de Participación', $htmlSala);
        foreach ($ejesActivos as $eje) {
            $this->assertStringContainsString('data-eje-tab="' . strtoupper((string) $eje->codigo_eje) . '"', $htmlSala);
        }

        // Endpoint seleccionar eje responde JSON estructurado sin error 500
        $primerEje = strtoupper((string) $ejesActivos->first()->codigo_eje);
        $respSel = $this->actingAs($alumno, 'web')->postJson('/dashboard/examen/seleccionar-eje', [
            'codigo_eje' => $primerEje,
        ]);
        $respSel->assertOk();
        $this->assertArrayHasKey('success', $respSel->json());
    }

    public function test_mi_perfil_wizard_tabs_heroicons_y_perfil_integral_en_dashboard_alumno(): void
    {
        $alumno = User::where('codigo_rol', 'ALUM')->first();
        $this->assertNotNull($alumno);

        $respPerfil = $this->actingAs($alumno, 'web')->get('/dashboard/modulo/perfil');
        $respPerfil->assertOk();
        $htmlPerfil = (string) $respPerfil->getContent();
        $this->assertStringContainsString('perfilWizardContenedor', $htmlPerfil);
        $this->assertStringContainsString('perfil-wiz-tab', $htmlPerfil);
        $this->assertStringContainsString('-mb-px', $htmlPerfil);
        $this->assertStringContainsString('role="tablist"', $htmlPerfil);

        $respDash = $this->actingAs($alumno, 'web')->get('/dashboard/modulo/dashboard');
        $respDash->assertOk();
        $htmlDash = (string) $respDash->getContent();
        $this->assertStringContainsString('panelMiPerfilIntegralTalento', $htmlDash);
        $this->assertStringContainsString('Mi Perfil Integral de Talento', $htmlDash);
        $this->assertStringContainsString('chartPerfilIntegral_', $htmlDash);
    }

    public function test_tests_vocacional_e_iq_sin_scroll_sin_numeros_con_teki_y_pantalla_conclusion(): void
    {
        $vocView = (string) file_get_contents(resource_path('views/dashboard/modulos/seccion_test_vocacional.blade.php'));
        $iqView = (string) file_get_contents(resource_path('views/dashboard/modulos/seccion_test_iq.blade.php'));

        $this->assertStringContainsString('overflow-hidden', $vocView);
        $this->assertStringNotContainsString('voc-badge-valor', $vocView);
        $this->assertStringContainsString('Totalmente en desacuerdo', $vocView);
        $this->assertStringContainsString('pantallaConclusionVocacional', $vocView);
        $this->assertStringContainsString('Concluir y Obtener Diagnóstico', $vocView);

        $this->assertStringContainsString('overflow-hidden', $iqView);
        $this->assertStringContainsString('pantallaConclusionIq', $iqView);
        $this->assertStringContainsString('Concluir y Obtener Diagnóstico', $iqView);
    }

    public function test_mision_instinto_agente_teki_fullscreen_consentimiento_aceptar_todo_y_ranking(): void
    {
        $this->assertTrue(is_file(public_path('images/mision-instinto/teki-agente-secreto-itnn.png')));
        $this->assertTrue(is_file(public_path('images/mision-instinto/teki-agente-secreto-itnn.webp')));

        $engineJs = (string) file_get_contents(public_path('js/mision-instinto/engine.js'));
        $this->assertStringContainsString('teki-agente-secreto-itnn.webp', $engineJs);
        $this->assertStringContainsString('brightness(1.16)', $engineJs);
        $this->assertStringContainsString('rgba(13, 27, 51, 0.44)', $engineJs);
        $this->assertStringContainsString('hidratarProgresoDesdeBackend', $engineJs);
        $this->assertStringContainsString('entrarAMisionConConsentimiento', $engineJs);

        $alumno = User::where('codigo_rol', 'ALUM')->first();
        $this->assertNotNull($alumno);

        $respMod = $this->actingAs($alumno, 'web')->get('/dashboard/modulo/mision-instinto');
        $respMod->assertOk();
        $htmlMod = (string) $respMod->getContent();
        $this->assertStringContainsString('consentimiento-aceptar-todo', $htmlMod);
        $this->assertStringContainsString('Aceptar todo y comenzar', $htmlMod);
        $this->assertStringContainsString('btnFullscreenMision', $htmlMod);
        $this->assertStringContainsString('subtabBtnHistoria', $htmlMod);

        $respEstado = $this->actingAs($alumno, 'web')->getJson('/api/mision-instinto/estado');
        $respEstado->assertOk();
        $respEstado->assertJsonStructure(['success', 'consentimiento_otorgado', 'niveles_completados', 'siguiente_nivel', 'puntaje_acumulado']);

        $respRank = $this->actingAs($alumno, 'web')->getJson('/api/mision-instinto/arcade/ranking');
        $respRank->assertOk();
        $respRank->assertJsonStructure(['success', 'ranking_global', 'ranking_historia']);
    }
}
