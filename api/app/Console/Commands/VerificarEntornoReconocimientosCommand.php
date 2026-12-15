<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domains\Reconocimientos\Services\DocumentRenderService;
use App\Domains\Reconocimientos\Services\DrmPasswordService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PDO;
use Symfony\Component\Process\Process;
use Throwable;

/**
 * Audita en vivo los binarios nativos, parámetros de runtime (MySQL, OPcache, memoria, colas)
 * y ejecuta una prueba real de cifrado PDF AES-256 + `qpdf --show-encryption`.
 */
final class VerificarEntornoReconocimientosCommand extends Command
{
    protected $signature = 'retoiguana:verificar-entorno-reconocimientos
                            {--json : Emite el reporte completo en formato JSON}';

    protected $description = 'Audita binarios nativos (QPDF, Ghostscript, Chrome), runtime PHP/MySQL/colas y valida cifrado PDF AES-256 en vivo.';

    public function handle(
        DrmPasswordService $drmService,
        DocumentRenderService $renderService,
    ): int {
        $qpdfBin = $drmService->resolverBinarioQpdf();
        $gsBin = $drmService->resolverBinarioGs();
        $chromeBin = $renderService->resolverBinarioChrome();

        $qpdfVersion = $qpdfBin !== null ? $this->obtenerVersionBinario([$qpdfBin, '--version']) : null;
        $gsVersion = $gsBin !== null ? $this->obtenerVersionBinario([$gsBin, '--version']) : null;
        $chromeVersion = $chromeBin !== null ? $this->obtenerVersionChrome($chromeBin) : null;

        $mysqlMaxConnections = $this->consultarMysqlMaxConnections();
        $opcacheHabilitado = (string) ini_get('opcache.enable') === '1';
        $opcacheCli = (string) ini_get('opcache.enable_cli') === '1';
        $memoryLimit = (string) ini_get('memory_limit');
        $queueDefault = (string) config('queue.default', 'sync');
        $queueDocuments = (string) config('reconocimientos.colas.documents', 'documents');
        $queueNotifications = (string) config('reconocimientos.colas.notifications', 'notifications');
        $htmlPurifierDisponible = class_exists(\HTMLPurifier::class);

        // Prueba real de render + cifrado DRM AES-256 + auditoría qpdf --show-encryption
        $pruebaDrm = $this->ejecutarPruebaRealDrm($drmService, $renderService);

        $reporte = [
            'binarios' => [
                'qpdf' => ['ruta' => $qpdfBin, 'disponible' => $qpdfBin !== null, 'version' => $qpdfVersion],
                'gs' => ['ruta' => $gsBin, 'disponible' => $gsBin !== null, 'version' => $gsVersion],
                'chrome' => ['ruta' => $chromeBin, 'disponible' => $chromeBin !== null, 'version' => $chromeVersion],
            ],
            'runtime' => [
                'php_version' => PHP_VERSION,
                'memory_limit' => $memoryLimit,
                'opcache_enable' => $opcacheHabilitado,
                'opcache_enable_cli' => $opcacheCli,
                'mysql_max_connections' => $mysqlMaxConnections,
                'queue_default' => $queueDefault,
                'queue_documents' => $queueDocuments,
                'queue_notifications' => $queueNotifications,
                'htmlpurifier_disponible' => $htmlPurifierDisponible,
                'drm_vectorizar' => (bool) config('reconocimientos.drm.vectorizar', false),
            ],
            'prueba_drm_aes256' => $pruebaDrm,
        ];

        $okGeneral = ($qpdfBin !== null) && ($pruebaDrm['ok'] === true);

        if ((bool) $this->option('json')) {
            $this->line((string) json_encode($reporte, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

            return $okGeneral ? self::SUCCESS : self::FAILURE;
        }

        $this->info('=== Auditoría de Entorno · Generador de Reconocimientos v3.4 (ITNN) ===');
        $this->table(
            ['Componente', 'Estado', 'Detalle'],
            [
                ['QPDF', $qpdfBin !== null ? 'OK' : 'FALTA', ($qpdfBin ?? 'No encontrado') . ($qpdfVersion ? " ({$qpdfVersion})" : '')],
                ['Ghostscript', $gsBin !== null ? 'OK' : 'FALTA', ($gsBin ?? 'No encontrado') . ($gsVersion ? " (v{$gsVersion})" : '')],
                ['Chrome / Chromium', $chromeBin !== null ? 'OK' : 'FALTA', ($chromeBin ?? 'No encontrado') . ($chromeVersion ? " ({$chromeVersion})" : '')],
                ['HTMLPurifier', $htmlPurifierDisponible ? 'OK' : 'NO INSTALADO', $htmlPurifierDisponible ? 'ezyang/htmlpurifier activo' : 'Sanitizador DOMDocument allowlist'],
                ['PHP / memory_limit', 'INFO', PHP_VERSION . " · memory_limit={$memoryLimit}"],
                ['OPcache', $opcacheHabilitado ? 'OK' : 'INACTIVO', 'enable=' . ($opcacheHabilitado ? '1' : '0') . ', enable_cli=' . ($opcacheCli ? '1' : '0')],
                ['MySQL max_connections', $mysqlMaxConnections !== null ? 'OK' : 'WARN', $mysqlMaxConnections !== null ? (string) $mysqlMaxConnections : 'No consultable'],
                ['Colas (Queue)', 'INFO', "default={$queueDefault} · documents={$queueDocuments} · notifications={$queueNotifications}"],
                ['Prueba PDF AES-256', $pruebaDrm['ok'] ? 'OK' : 'FALLO', "engine={$pruebaDrm['engine']} · R=" . ($pruebaDrm['auditoria']['r_level'] ?? 'N/A') . ' · print=' . ($pruebaDrm['auditoria']['print'] ?? 'N/A') . ' · extract=' . ($pruebaDrm['auditoria']['extract'] ?? 'N/A') . ' · modify=' . ($pruebaDrm['auditoria']['modify'] ?? 'N/A')],
            ]
        );

        if ($pruebaDrm['ok']) {
            $this->info('Auditoría DRM AES-256 verificada en vivo con `qpdf --show-encryption`.');

            return self::SUCCESS;
        }

        $this->error('Falló la verificación DRM AES-256: ' . ($pruebaDrm['error'] ?? 'Error desconocido.'));

        return self::FAILURE;
    }

    /**
     * @param list<string> $comando
     */
    private function obtenerVersionBinario(array $comando): ?string
    {
        try {
            $proc = new Process($comando);
            $proc->setTimeout(10);
            $proc->run();
            if (! $proc->isSuccessful()) {
                return null;
            }
            $lineas = preg_split('/\r\n|\r|\n/', trim($proc->getOutput())) ?: [];

            return trim((string) ($lineas[0] ?? ''));
        } catch (Throwable) {
            return null;
        }
    }

    private function obtenerVersionChrome(string $chromeBin): ?string
    {
        if (DIRECTORY_SEPARATOR === '\\') {
            return is_file($chromeBin) ? 'instalado (Windows)' : null;
        }

        return $this->obtenerVersionBinario([$chromeBin, '--version']);
    }

    private function consultarMysqlMaxConnections(): ?int
    {
        try {
            $pdo = DB::connection()->getPdo();
            $stmt = $pdo->query("SHOW VARIABLES LIKE 'max_connections'");
            if ($stmt === false) {
                return null;
            }
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (! is_array($row)) {
                return null;
            }
            $val = $row['Value'] ?? $row['value'] ?? null;

            return is_numeric($val) ? (int) $val : null;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @return array{ok: bool, engine: string, sha256: ?string, auditoria: array<string, mixed>, error: ?string}
     */
    private function ejecutarPruebaRealDrm(
        DrmPasswordService $drmService,
        DocumentRenderService $renderService,
    ): array {
        $tmpPdf = storage_path('app/private/tmp_audit_drm_' . Str::uuid() . '.pdf');
        @mkdir(dirname($tmpPdf), 0775, true);

        try {
            $creds = $drmService->generarCredenciales('PLT-AUDIT-V34');
            $render = $renderService->renderizarPdfProtegido(
                [
                    'id_plantilla' => 'PLT-AUDIT-V34',
                    'titulo' => 'Verificación Criptográfica DRM AES-256',
                    'papel_codigo' => 'CARTA',
                    'orientacion' => 'H',
                    'color_fondo' => '#FFFFFF',
                    'borde_decorativo' => true,
                ],
                [
                    'destinatario' => ['nombre_completo' => 'ESTUDIANTE PRUEBA ITNN'],
                    'plantel' => ['nombre_oficial' => 'INSTITUTO TECNOLÓGICO DEL NORTE DE NAYARIT'],
                    'registro' => ['folio_principal' => 'AUD-2026-0001', 'codigo_corto_qr' => 'AUD0001'],
                ],
                $creds['owner_password'],
                true,
            );

            file_put_contents($tmpPdf, $render['bytes']);
            $auditoria = $drmService->auditarCifradoPdf($tmpPdf);

            $cumplePolitica = $auditoria['ok']
                && $auditoria['cifrado']
                && $auditoria['aes_256']
                && $auditoria['r_level'] === 6
                && $auditoria['apertura_sin_clave_usuario']
                && $auditoria['print'] === 'full'
                && $auditoria['extract'] === 'not allowed'
                && $auditoria['modify'] === 'none';

            return [
                'ok' => $cumplePolitica,
                'engine' => $render['engine'],
                'sha256' => $render['sha256'],
                'auditoria' => $auditoria,
                'error' => $cumplePolitica ? null : ($auditoria['error'] ?? 'El PDF generado no cumple la política AES-256 R=6.'),
            ];
        } catch (Throwable $e) {
            return [
                'ok' => false,
                'engine' => 'error',
                'sha256' => null,
                'auditoria' => [],
                'error' => $e->getMessage(),
            ];
        } finally {
            @unlink($tmpPdf);
        }
    }
}
