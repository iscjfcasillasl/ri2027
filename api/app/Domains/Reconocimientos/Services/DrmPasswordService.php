<?php

declare(strict_types=1);

namespace App\Domains\Reconocimientos\Services;

use Illuminate\Support\Facades\Crypt;
use Symfony\Component\Process\Process;

/**
 * Servicio criptográfico DRM por `id_plantilla` (v3.4).
 *
 * Política: Abrir sin clave, imprimir 300 DPI permitido, copiar/editar/extraer bloqueado
 * salvo con la clave de propietario `UNLOCK@{id_plantilla}#{salt}`.
 */
final class DrmPasswordService
{
    /**
     * @return array{salt: string, owner_password: string, hash: string, encrypted: string}
     */
    public function generarCredenciales(string $idPlantilla): array
    {
        $idLimpio = strtoupper(trim($idPlantilla));
        $salt = strtoupper(bin2hex(random_bytes(6)));
        $ownerPassword = "UNLOCK@{$idLimpio}#{$salt}";
        $hash = hash('sha256', $ownerPassword);
        $encrypted = Crypt::encryptString($ownerPassword);

        return [
            'salt' => $salt,
            'owner_password' => $ownerPassword,
            'hash' => $hash,
            'encrypted' => $encrypted,
        ];
    }

    public function verificarClave(string $claveIngresada, string $hashEsperado): bool
    {
        $hashCalculado = hash('sha256', $claveIngresada);

        return hash_equals(strtolower($hashEsperado), strtolower($hashCalculado));
    }

    public function descifrarClave(string $encrypted): string
    {
        return Crypt::decryptString($encrypted);
    }

    public function resolverBinarioQpdf(): ?string
    {
        $configurado = trim((string) config('reconocimientos.binarios.qpdf', ''));
        if ($configurado !== '' && is_file($configurado)) {
            return $configurado;
        }

        $candidatos = [
            '/usr/bin/qpdf',
            '/usr/local/bin/qpdf',
            'C:\\Program Files\\qpdf\\bin\\qpdf.exe',
            'C:\\tools\\qpdf\\bin\\qpdf.exe',
        ];

        foreach ($candidatos as $ruta) {
            if (is_file($ruta)) {
                return $ruta;
            }
        }

        foreach (['C:\\Program Files\\qpdf*\\bin\\qpdf.exe', 'C:\\tools\\qpdf*\\bin\\qpdf.exe'] as $patron) {
            $coincidencias = glob($patron);
            if (is_array($coincidencias) && $coincidencias !== []) {
                rsort($coincidencias, SORT_NATURAL);
                foreach ($coincidencias as $ruta) {
                    if (is_file($ruta)) {
                        return $ruta;
                    }
                }
            }
        }

        return null;
    }

    public function resolverBinarioGs(): ?string
    {
        $configurado = trim((string) config('reconocimientos.binarios.gs', ''));
        if ($configurado !== '' && is_file($configurado)) {
            return $configurado;
        }

        $candidatos = [
            '/usr/bin/gs',
            '/usr/local/bin/gs',
            'C:\\Program Files\\gs\\bin\\gswin64c.exe',
            'C:\\tools\\gs\\bin\\gswin64c.exe',
        ];

        foreach ($candidatos as $ruta) {
            if (is_file($ruta)) {
                return $ruta;
            }
        }

        foreach (['C:\\Program Files\\gs\\gs*\\bin\\gswin64c.exe', 'C:\\tools\\gs\\gs*\\bin\\gswin64c.exe'] as $patron) {
            $coincidencias = glob($patron);
            if (is_array($coincidencias) && $coincidencias !== []) {
                rsort($coincidencias, SORT_NATURAL);
                foreach ($coincidencias as $ruta) {
                    if (is_file($ruta)) {
                        return $ruta;
                    }
                }
            }
        }

        return null;
    }

    /**
     * Vectoriza tipografías a trazados (curvas) mediante Ghostscript vía Symfony Process
     * (arreglo de argumentos, cero shell).
     *
     * @return array{ok: bool, message: string}
     */
    public function vectorizarPdfConGs(string $pdfEntrada, string $pdfSalida): array
    {
        $binario = $this->resolverBinarioGs();
        if ($binario === null) {
            return [
                'ok' => false,
                'message' => 'Ghostscript no disponible en este entorno.',
            ];
        }

        $process = new Process([
            $binario,
            '-dNoOutputFonts',
            '-sDEVICE=pdfwrite',
            '-dNOPAUSE',
            '-dBATCH',
            '-dSAFER',
            '-sOutputFile=' . $pdfSalida,
            $pdfEntrada,
        ]);
        $process->setTimeout(max(10, (int) config('reconocimientos.drm.timeout_gs_segundos', 60)));
        $process->run();

        if (! $process->isSuccessful() || ! is_file($pdfSalida)) {
            return [
                'ok' => false,
                'message' => trim($process->getErrorOutput()) ?: 'Error al vectorizar PDF con Ghostscript.',
            ];
        }

        return [
            'ok' => true,
            'message' => 'PDF vectorizado correctamente con Ghostscript.',
        ];
    }

    /**
     * Aplica cifrado AES-256 con QPDF vía Symfony Process (arreglo de argumentos, cero shell).
     *
     * @return array{ok: bool, engine: string, message: string}
     */
    public function cifrarPdfConQpdf(string $pdfEntrada, string $pdfSalida, string $ownerPassword): array
    {
        $binario = $this->resolverBinarioQpdf();
        if ($binario === null) {
            return [
                'ok' => false,
                'engine' => 'dompdf_fallback',
                'message' => 'QPDF no disponible en este entorno; se requiere fallback DomPDF.',
            ];
        }

        $process = new Process([
            $binario,
            '--encrypt',
            '',
            $ownerPassword,
            '256',
            '--print=full',
            '--extract=n',
            '--modify=none',
            '--annotate=n',
            '--assemble=n',
            '--form=n',
            '--accessibility=n',
            '--',
            $pdfEntrada,
            $pdfSalida,
        ]);
        $process->setTimeout(max(10, (int) config('reconocimientos.drm.timeout_qpdf_segundos', 30)));
        $process->run();

        if (! $process->isSuccessful() || ! is_file($pdfSalida)) {
            return [
                'ok' => false,
                'engine' => 'dompdf_fallback',
                'message' => trim($process->getErrorOutput()) ?: 'Error al cifrar con QPDF.',
            ];
        }

        return [
            'ok' => true,
            'engine' => 'qpdf_aes256',
            'message' => 'PDF protegido con QPDF AES-256.',
        ];
    }

    /**
     * Audita el cifrado real de un PDF ejecutando `qpdf --show-encryption`
     * mediante Symfony Process en arreglo (cero shell).
     *
     * @return array{
     *     ok: bool,
     *     cifrado: bool,
     *     r_level: ?int,
     *     v_level: ?int,
     *     aes_256: bool,
     *     apertura_sin_clave_usuario: bool,
     *     print: ?string,
     *     extract: ?string,
     *     modify: ?string,
     *     annotate: ?string,
     *     assemble: ?string,
     *     form: ?string,
     *     accessibility: ?string,
     *     raw_output: string,
     *     error: ?string
     * }
     */
    public function auditarCifradoPdf(string $rutaPdf): array
    {
        $base = [
            'ok' => false,
            'cifrado' => false,
            'r_level' => null,
            'v_level' => null,
            'aes_256' => false,
            'apertura_sin_clave_usuario' => false,
            'print' => null,
            'extract' => null,
            'modify' => null,
            'annotate' => null,
            'assemble' => null,
            'form' => null,
            'accessibility' => null,
            'raw_output' => '',
            'error' => null,
        ];

        $binario = $this->resolverBinarioQpdf();
        if ($binario === null) {
            $base['error'] = 'Binario QPDF no disponible.';

            return $base;
        }

        if (! is_file($rutaPdf)) {
            $base['error'] = 'Archivo PDF no encontrado para auditoría.';

            return $base;
        }

        $process = new Process([$binario, '--show-encryption', $rutaPdf]);
        $process->setTimeout(max(10, (int) config('reconocimientos.drm.timeout_qpdf_segundos', 30)));
        $process->run();

        $salida = trim($process->getOutput());
        $error = trim($process->getErrorOutput());
        $base['raw_output'] = $salida;

        if (! $process->isSuccessful()) {
            $base['error'] = $error !== '' ? $error : 'No se pudo auditar el cifrado del PDF con QPDF.';

            return $base;
        }

        $base['ok'] = true;
        $base['apertura_sin_clave_usuario'] = true;

        if (stripos($salida, 'File is not encrypted') !== false) {
            return $base;
        }

        $base['cifrado'] = true;

        if (preg_match('/^\s*R\s*=\s*(\d+)/m', $salida, $m) === 1) {
            $base['r_level'] = (int) $m[1];
        }
        if (preg_match('/^\s*V\s*=\s*(\d+)/m', $salida, $m) === 1) {
            $base['v_level'] = (int) $m[1];
        }

        $base['aes_256'] = ($base['r_level'] === 6)
            || ($base['v_level'] === 5)
            || (stripos($salida, 'AESv3') !== false)
            || (stripos($salida, '256-bit AES') !== false);

        // Normalizar impresión (QPDF 11/12 emite print low/high resolution; versiones previas emiten print:)
        if (preg_match('/^\s*print:\s*(.+)$/mi', $salida, $m) === 1) {
            $base['print'] = strtolower(trim($m[1]));
        } else {
            $printHigh = preg_match('/^\s*print high resolution:\s*(.+)$/mi', $salida, $mh) === 1
                ? strtolower(trim($mh[1]))
                : null;
            $printLow = preg_match('/^\s*print low resolution:\s*(.+)$/mi', $salida, $ml) === 1
                ? strtolower(trim($ml[1]))
                : null;
            if ($printHigh === 'allowed') {
                $base['print'] = 'full';
            } elseif ($printLow === 'allowed') {
                $base['print'] = 'low';
            } elseif ($printHigh === 'not allowed' && $printLow === 'not allowed') {
                $base['print'] = 'none';
            }
        }

        // Normalizar extracción/copia
        if (preg_match('/^\s*extract for any purpose:\s*(.+)$/mi', $salida, $m) === 1) {
            $base['extract'] = strtolower(trim($m[1]));
        } elseif (preg_match('/^\s*extract for copying:\s*(.+)$/mi', $salida, $m) === 1) {
            $base['extract'] = strtolower(trim($m[1]));
        } elseif (preg_match('/^\s*extract:\s*(.+)$/mi', $salida, $m) === 1) {
            $base['extract'] = strtolower(trim($m[1]));
        }

        // Normalizar modificación
        if (preg_match('/^\s*modify:\s*(.+)$/mi', $salida, $m) === 1) {
            $base['modify'] = strtolower(trim($m[1]));
        } elseif (preg_match('/^\s*modify anything:\s*(.+)$/mi', $salida, $m) === 1) {
            $val = strtolower(trim($m[1]));
            $base['modify'] = $val === 'not allowed' ? 'none' : $val;
        } elseif (preg_match('/^\s*modify document:\s*(.+)$/mi', $salida, $m) === 1) {
            $val = strtolower(trim($m[1]));
            $base['modify'] = $val === 'not allowed' ? 'none' : $val;
        }

        if (preg_match('/^\s*annotate:\s*(.+)$/mi', $salida, $m) === 1) {
            $base['annotate'] = strtolower(trim($m[1]));
        } elseif (preg_match('/^\s*modify annotations:\s*(.+)$/mi', $salida, $m) === 1) {
            $base['annotate'] = strtolower(trim($m[1]));
        }

        if (preg_match('/^\s*assemble:\s*(.+)$/mi', $salida, $m) === 1) {
            $base['assemble'] = strtolower(trim($m[1]));
        } elseif (preg_match('/^\s*modify document assembly:\s*(.+)$/mi', $salida, $m) === 1) {
            $base['assemble'] = strtolower(trim($m[1]));
        } elseif (preg_match('/^\s*modify assembly:\s*(.+)$/mi', $salida, $m) === 1) {
            $base['assemble'] = strtolower(trim($m[1]));
        }

        if (preg_match('/^\s*form:\s*(.+)$/mi', $salida, $m) === 1) {
            $base['form'] = strtolower(trim($m[1]));
        } elseif (preg_match('/^\s*modify forms:\s*(.+)$/mi', $salida, $m) === 1) {
            $base['form'] = strtolower(trim($m[1]));
        }

        if (preg_match('/^\s*extract for accessibility:\s*(.+)$/mi', $salida, $m) === 1) {
            $base['accessibility'] = strtolower(trim($m[1]));
        }

        // Si `qpdf --show-encryption` abrió el PDF sin `--password` y reporta `User password =` vacío,
        // entonces el documento abre sin contraseña de usuario (política DRM v3.4).
        $userPassVacio = preg_match('/^\s*User password\s*=\s*$/m', $salida) === 1;
        $base['apertura_sin_clave_usuario'] = $userPassVacio || (stripos($salida, 'Supplied password is user password') !== false);

        return $base;
    }
}
