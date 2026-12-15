<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ExamenUnitariaYReconocimientoCartaTest extends TestCase
{
    private ?User $alumno = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->alumno = User::where('curp', 'TEST060515HNLRNS09')->first()
            ?? User::where('curp', 'DEMO010101HNNSAL01')->first()
            ?? User::where('codigo_rol', 'ALUM')->first();
    }

    /**
     * Valida que el menú lateral del alumno NO contenga la opción de simulacros.
     */
    public function test_menu_sidebar_alumno_no_contiene_simulacros(): void
    {
        $this->assertNotNull($this->alumno, 'Debe existir un usuario alumno para la prueba.');

        $response = $this->actingAs($this->alumno, 'web')->get('/dashboard/admin');
        $response->assertStatus(200);

        $content = $response->getContent();
        // Debe contener la Sala de Examen oficial activa
        $this->assertStringContainsString('Sala de Examen (Fase 1)', $content);
        $this->assertStringContainsString('aplicacion-fase1', $content);

        // NO debe contener "Simulacros de Examen" en el menú de navegación del alumno
        $this->assertStringNotContainsString('mis-simulacros', $content);
    }

    /**
     * Valida que el módulo aplicacion-fase1 renderice sin error 500 (SQL 1054 corregido).
     */
    public function test_modulo_aplicacion_fase1_renderiza_exitosamente(): void
    {
        $this->assertNotNull($this->alumno);

        $response = $this->actingAs($this->alumno, 'web')
            ->getJson('/dashboard/modulo/aplicacion-fase1');

        $response->assertStatus(200);
        $data = $response->json();
        $this->assertTrue($data['success']);
        $this->assertStringContainsString('Aplicación de Examen — Fase 1', $data['html']);
        $this->assertStringContainsString('Entrar a la Sala Virtual', $data['html']);
    }

    /**
     * Valida que el test vocacional y test de IQ cuenten con navegación unitaria 1x1 y telemetría.
     */
    public function test_modulos_psicometricos_cuentan_con_navegacion_unitaria(): void
    {
        $this->assertNotNull($this->alumno);

        // Test Vocacional
        $resVoc = $this->actingAs($this->alumno, 'web')
            ->getJson('/dashboard/modulo/test-vocacional');
        $resVoc->assertStatus(200);
        $vocHtml = $resVoc->json()['html'];
        $this->assertStringContainsString('Auto-Avance 1x1', $vocHtml);
        $this->assertStringContainsString('cuestionarioUnitarioVocacional', $vocHtml);

        // Test IQ
        $resIq = $this->actingAs($this->alumno, 'web')
            ->getJson('/dashboard/modulo/test-iq');
        $resIq->assertStatus(200);
        $iqHtml = $resIq->json()['html'];
        $this->assertStringContainsString('Auto-Avance 1x1', $iqHtml);
        $this->assertStringContainsString('cuestionarioUnitarioIq', $iqHtml);
    }

    /**
     * Valida la generación dinámica del código QR con logotipo del ITNN.
     */
    public function test_generador_qr_con_logo_itnn(): void
    {
        $this->assertNotNull($this->alumno);

        $folio = 'FOL-RI27-TEST-0001';
        $response = $this->actingAs($this->alumno, 'web')
            ->get("/reconocimiento/qr/{$folio}");

        $response->assertStatus(200);
        $this->assertEquals('image/png', $response->headers->get('Content-Type'));
        $this->assertNotEmpty($response->getContent());
    }

    /**
     * Valida la descarga del reconocimiento en formato estándar Tamaño Carta.
     */
    public function test_descarga_reconocimiento_carta_pdf(): void
    {
        $this->assertNotNull($this->alumno);

        $folio = 'FOL-RI27-TEST-0001';
        $response = $this->actingAs($this->alumno, 'web')
            ->get("/reconocimiento/pdf/{$folio}");

        $response->assertStatus(200);
        $this->assertEquals('application/pdf', $response->headers->get('Content-Type'));
        $disposition = $response->headers->get('Content-Disposition') ?? '';
        $this->assertStringContainsString('Reconocimiento_Oficial_', $disposition);
        $this->assertStringContainsString('.pdf', $disposition);
    }

    /**
     * Valida que el módulo de comunicados consulte y muestre las noticias sincronizadas de la BD.
     */
    public function test_modulo_comunicados_sincronizado_con_noticias_itnn(): void
    {
        $this->assertNotNull($this->alumno);

        $response = $this->actingAs($this->alumno, 'web')
            ->getJson('/dashboard/modulo/comunicados');

        $response->assertStatus(200);
        $html = $response->json()['html'];
        $this->assertStringContainsString('Comunicados y Boletines Oficiales', $html);
        $this->assertStringContainsString('nortenayarit.tecnm.mx', $html);
    }
}
