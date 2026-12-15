<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Reconocimientos\Services\DocumentRenderService;
use App\Domains\Reconocimientos\Services\DrmPasswordService;
use App\Domains\Reconocimientos\Services\DynamicTokenHydratorService;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * PLA-156: Verificación integral de binarios nativos (QPDF, Ghostscript, Chrome),
 * configuración centralizada `config/reconocimientos.php`, cifrado real PDF AES-256
 * auditado con `qpdf --show-encryption`, sanitización HTMLPurifier y comando Artisan.
 */
final class Pla156BinariosDrmYEntorno1kTest extends TestCase
{
    public function test_config_reconocimientos_existe_y_resuelve_binarios_nativos_y_colas(): void
    {
        $this->assertFileExists(config_path('reconocimientos.php'));

        $cfg = config('reconocimientos');
        $this->assertIsArray($cfg);
        $this->assertArrayHasKey('binarios', $cfg);
        $this->assertArrayHasKey('drm', $cfg);
        $this->assertArrayHasKey('colas', $cfg);

        $this->assertSame('documents', $cfg['colas']['documents'] ?? null);
        $this->assertSame('notifications', $cfg['colas']['notifications'] ?? null);
        $this->assertIsBool($cfg['drm']['vectorizar'] ?? null);

        $drm = app(DrmPasswordService::class);
        $render = app(DocumentRenderService::class);

        $qpdf = $drm->resolverBinarioQpdf();
        $gs = $drm->resolverBinarioGs();
        $chrome = $render->resolverBinarioChrome();

        $this->assertNotNull($qpdf, 'QPDF debe estar instalado y resuelto en el entorno.');
        $this->assertFileExists($qpdf);

        $this->assertNotNull($gs, 'Ghostscript debe estar instalado y resuelto en el entorno.');
        $this->assertFileExists($gs);

        $this->assertNotNull($chrome, 'Chrome/Chromium debe estar instalado y resuelto en el entorno.');
        $this->assertFileExists($chrome);
    }

    public function test_renderizar_pdf_protegido_aplica_cifrado_real_qpdf_aes256_verificado_con_show_encryption(): void
    {
        $drm = app(DrmPasswordService::class);
        $render = app(DocumentRenderService::class);

        $creds = $drm->generarCredenciales('PLT-TEST-156');
        $resultado = $render->renderizarPdfProtegido(
            [
                'id_plantilla' => 'PLT-TEST-156',
                'titulo' => 'Reconocimiento Oficial de Prueba AES-256',
                'papel_codigo' => 'CARTA',
                'orientacion' => 'H',
                'color_fondo' => '#FFFFFF',
                'borde_decorativo' => true,
            ],
            [
                'destinatario' => ['nombre_completo' => 'MARÍA FERNANDA LÓPEZ GARCÍA'],
                'plantel' => ['nombre_oficial' => 'CBTIS 27 RUIZ, NAYARIT'],
                'registro' => ['folio_principal' => 'RI-2026-000156', 'codigo_corto_qr' => 'RI156QR'],
            ],
            $creds['owner_password'],
            false,
        );

        $this->assertStringStartsWith('%PDF-', $resultado['bytes']);
        $this->assertStringContainsString('qpdf_aes256', $resultado['engine']);
        $this->assertSame(64, strlen($resultado['sha256']));

        $tmpPdf = storage_path('app/private/tmp_test_pla156_' . Str::uuid() . '.pdf');
        @mkdir(dirname($tmpPdf), 0775, true);
        file_put_contents($tmpPdf, $resultado['bytes']);

        try {
            $auditoria = $drm->auditarCifradoPdf($tmpPdf);

            $this->assertTrue($auditoria['ok'], 'qpdf --show-encryption debe ejecutarse correctamente: ' . ($auditoria['error'] ?? ''));
            $this->assertTrue($auditoria['cifrado'], 'El PDF debe estar cifrado.');
            $this->assertTrue($auditoria['aes_256'], 'El PDF debe usar cifrado 256-bit AES.');
            $this->assertSame(6, $auditoria['r_level'], 'El nivel de revisión de cifrado debe ser R = 6 (AES-256).');
            $this->assertTrue($auditoria['apertura_sin_clave_usuario'], 'El PDF debe abrir sin contraseña de usuario.');
            $this->assertSame('full', $auditoria['print'], 'La impresión completa debe estar permitida.');
            $this->assertSame('not allowed', $auditoria['extract'], 'La extracción/copia de contenido debe estar bloqueada.');
            $this->assertSame('none', $auditoria['modify'], 'La modificación del documento debe estar bloqueada.');
            $this->assertStringContainsString('R = 6', $auditoria['raw_output']);
            $this->assertStringContainsString('AESv3', $auditoria['raw_output']);
        } finally {
            @unlink($tmpPdf);
        }
    }

    public function test_comando_verificar_entorno_reconocimientos_termina_con_exit_0(): void
    {
        $this->artisan('retoiguana:verificar-entorno-reconocimientos')
            ->expectsOutputToContain('Auditoría DRM AES-256 verificada en vivo')
            ->assertExitCode(0);
    }

    public function test_htmlpurifier_y_hydrator_sanean_xss_preservando_tokens_dinamicos(): void
    {
        $this->assertTrue(class_exists(\HTMLPurifier::class), 'ezyang/htmlpurifier debe estar instalado.');

        $hydrator = app(DynamicTokenHydratorService::class);
        $html = '<p>Otorgado a <span class="dyn-token" data-token="destinatario.nombre_completo" style="color: #1B396A; font-weight: 700;">{{destinatario.nombre_completo}}</span><script>alert(1)</script><img src=x onerror=alert(2)></p>';
        $salida = $hydrator->hidratarHtml($html, [
            'destinatario' => ['nombre_completo' => '<b>JUAN PÉREZ</b>'],
        ]);

        $this->assertStringNotContainsString('<script', strtolower($salida));
        $this->assertStringNotContainsString('onerror', strtolower($salida));
        $this->assertStringContainsString('class="dyn-token"', $salida);
        $this->assertStringContainsString('data-token="destinatario.nombre_completo"', $salida);
        $this->assertStringContainsString('&lt;b&gt;JUAN PÉREZ&lt;/b&gt;', $salida);
    }
}
