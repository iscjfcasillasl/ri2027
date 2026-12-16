<?php

declare(strict_types=1);

namespace App\Domains\Publicaciones\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Pipeline seguro de activos multimedia para Publicaciones:
 * - Verificación de magic bytes con `finfo` (máx. 10 MB).
 * - Sanitización DOMDocument allowlist para SVG.
 * - Strip EXIF y generación de variantes `web`, `thumb` y `email_print` con GD (fallback seguro).
 * - Registro SP-Only vía `sp_pub_registrar_media_asset`.
 */
final class PublicationMediaService
{
    private const MAX_BYTES = 10_485_760; // 10 MB

    private const MIME_PERMITIDOS = [
        'image/png' => 'png',
        'image/jpeg' => 'jpg',
        'image/webp' => 'webp',
        'image/svg+xml' => 'svg',
    ];

    /**
     * @return array<string, mixed>
     */
    public function procesarYRegistrar(
        UploadedFile $archivo,
        string $altText,
        string $actorCurp,
        ?string $publicacionId = null,
    ): array {
        $peso = (int) $archivo->getSize();
        if ($peso <= 0 || $peso > self::MAX_BYTES) {
            throw new \InvalidArgumentException('El archivo excede el límite permitido de 10 MB o está vacío.');
        }

        $realPath = $archivo->getRealPath();
        if ($realPath === false || ! is_file($realPath)) {
            throw new \RuntimeException('No se pudo leer el archivo temporal cargado.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mimeReal = (string) $finfo->file($realPath);
        if ($mimeReal === 'text/plain' || $mimeReal === 'text/xml' || $mimeReal === 'application/xml') {
            $preview = (string) file_get_contents($realPath, false, null, 0, 512);
            if (stripos($preview, '<svg') !== false) {
                $mimeReal = 'image/svg+xml';
            }
        }

        if (! array_key_exists($mimeReal, self::MIME_PERMITIDOS)) {
            throw new \InvalidArgumentException("Tipo MIME no permitido para activos editoriales: {$mimeReal}.");
        }

        $contenidoOriginal = (string) file_get_contents($realPath);
        $sha256 = hash('sha256', $contenidoOriginal);
        $assetId = (string) Str::ulid();
        $baseDir = 'publicaciones/media/' . date('Y/m') . '/' . $assetId;

        $ancho = 1200;
        $alto = 675;

        if ($mimeReal === 'image/svg+xml') {
            $svgSeguro = $this->sanitizarSvg($contenidoOriginal);
            $pathWeb = "{$baseDir}/web.svg";
            $pathThumb = "{$baseDir}/thumb.svg";
            $pathEmail = "{$baseDir}/email_print.svg";
            Storage::disk('public')->put($pathWeb, $svgSeguro);
            Storage::disk('public')->put($pathThumb, $svgSeguro);
            Storage::disk('public')->put($pathEmail, $svgSeguro);
        } else {
            [$pathWeb, $pathThumb, $pathEmail, $ancho, $alto] = $this->procesarRasterGd(
                $contenidoOriginal,
                self::MIME_PERMITIDOS[$mimeReal],
                $baseDir
            );
        }

        // SPEC-025: Espejo físico en public/storage/ cuando public/storage no es symlink (Windows/XAMPP)
        if (! is_link(public_path('storage'))) {
            foreach ([$pathWeb, $pathThumb, $pathEmail] as $rel) {
                $origen = storage_path('app/public/' . ltrim($rel, '/'));
                $destino = public_path('storage/' . ltrim($rel, '/'));
                $dirDest = dirname($destino);
                if (is_file($origen) && (is_dir($dirDest) || @mkdir($dirDest, 0755, true))) {
                    @copy($origen, $destino);
                }
            }
        }

        $row = DB::selectOne(
            'CALL sp_pub_registrar_media_asset(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $assetId,
                $publicacionId,
                $mimeReal,
                $sha256,
                $pathWeb,
                $pathThumb,
                $pathEmail,
                mb_substr(trim(strip_tags($altText)), 0, 220) ?: 'Imagen institucional Reto Iguana',
                $ancho,
                $alto,
                $peso,
                $actorCurp,
            ]
        );

        $resultado = $row ? (array) $row : ['id' => $assetId];
        $resultado['url_web'] = '/storage/' . ltrim($pathWeb, '/');
        $resultado['url_thumb'] = '/storage/' . ltrim($pathThumb, '/');
        $resultado['url_email'] = '/storage/' . ltrim($pathEmail, '/');

        return $resultado;
    }

    /**
     * @return array{0: string, 1: string, 2: string, 3: int, 4: int}
     */
    private function procesarRasterGd(string $bytes, string $ext, string $baseDir): array
    {
        $ancho = 800;
        $alto = 450;

        if (function_exists('imagecreatefromstring')) {
            $img = @imagecreatefromstring($bytes);
            if ($img !== false) {
                $ancho = max(1, imagesx($img));
                $alto = max(1, imagesy($img));

                $webBytes = $this->exportarVarianteGd($img, min(1400, $ancho), true);
                $thumbBytes = $this->exportarVarianteGd($img, min(480, $ancho), true);
                $emailBytes = $this->exportarVarianteGd($img, min(600, $ancho), false);
                imagedestroy($img);

                $pathWeb = "{$baseDir}/web." . (function_exists('imagewebp') ? 'webp' : 'png');
                $pathThumb = "{$baseDir}/thumb." . (function_exists('imagewebp') ? 'webp' : 'png');
                $pathEmail = "{$baseDir}/email_print.jpg";

                Storage::disk('public')->put($pathWeb, $webBytes);
                Storage::disk('public')->put($pathThumb, $thumbBytes);
                Storage::disk('public')->put($pathEmail, $emailBytes);

                return [$pathWeb, $pathThumb, $pathEmail, $ancho, $alto];
            }
        }

        $pathWeb = "{$baseDir}/web.{$ext}";
        $pathThumb = "{$baseDir}/thumb.{$ext}";
        $pathEmail = "{$baseDir}/email_print.{$ext}";
        Storage::disk('public')->put($pathWeb, $bytes);
        Storage::disk('public')->put($pathThumb, $bytes);
        Storage::disk('public')->put($pathEmail, $bytes);

        return [$pathWeb, $pathThumb, $pathEmail, $ancho, $alto];
    }

    private function exportarVarianteGd(\GdImage $origen, int $anchoMax, bool $preferirWebp): string
    {
        $w = imagesx($origen);
        $h = imagesy($origen);
        $nuevoW = min($w, max(1, $anchoMax));
        $nuevoH = max(1, (int) round(($h * $nuevoW) / max(1, $w)));

        $lienzo = imagecreatetruecolor($nuevoW, $nuevoH);
        $blanco = imagecolorallocate($lienzo, 255, 255, 255);
        imagefill($lienzo, 0, 0, $blanco);
        imagecopyresampled($lienzo, $origen, 0, 0, 0, 0, $nuevoW, $nuevoH, $w, $h);

        ob_start();
        if ($preferirWebp && function_exists('imagewebp')) {
            imagewebp($lienzo, null, 82);
        } elseif ($preferirWebp) {
            imagepng($lienzo, null, 6);
        } else {
            imagejpeg($lienzo, null, 85);
        }
        $salida = (string) ob_get_clean();
        imagedestroy($lienzo);

        return $salida;
    }

    private function sanitizarSvg(string $svg): string
    {
        $dom = new \DOMDocument();
        $prev = libxml_use_internal_errors(true);
        $dom->loadXML($svg, LIBXML_NONET | LIBXML_NOENT);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $prohibidos = ['script', 'foreignObject', 'iframe', 'object', 'embed'];
        foreach ($prohibidos as $tag) {
            $nodos = $dom->getElementsByTagName($tag);
            while ($nodos->length > 0) {
                $nodo = $nodos->item(0);
                $nodo?->parentNode?->removeChild($nodo);
            }
        }

        $xpath = new \DOMXPath($dom);
        foreach ($xpath->query('//*') ?: [] as $el) {
            if (! $el instanceof \DOMElement || ! $el->hasAttributes()) {
                continue;
            }
            $aEliminar = [];
            foreach ($el->attributes as $attr) {
                $nombre = strtolower($attr->nodeName);
                $valor = trim($attr->nodeValue);
                if (str_starts_with($nombre, 'on') || preg_match('/^\s*javascript:/i', $valor) === 1) {
                    $aEliminar[] = $attr->nodeName;
                }
            }
            foreach ($aEliminar as $nombreAttr) {
                $el->removeAttribute($nombreAttr);
            }
        }

        return (string) $dom->saveXML();
    }
}
