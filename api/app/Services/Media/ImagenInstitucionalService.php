<?php

declare(strict_types=1);

namespace App\Services\Media;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Servicio único institucional de validación binaria, almacenamiento sanitizado
 * (ULID), generación de miniaturas WebP y limpieza de archivos huérfanos (SPEC-003).
 *
 * Perfiles soportados:
 * - firma_sello: PNG obligatorio con canal alfa/transparencia, máx. 2 MB.
 * - logo_institucional: PNG/WebP/JPG, máx. 3 MB.
 * - avatar_usuario: JPG/PNG/WebP, máx. 2 MB, min 200x200, max 4096x4096.
 * - fondo_plantilla: PNG/JPG/WebP, máx. 8 MB.
 * - evidencia_noticia: PNG/JPG/WebP, máx. 5 MB.
 */
class ImagenInstitucionalService
{
    /**
     * @var array<string, array{
     *   mimes: array<int, string>,
     *   extensions: array<int, string>,
     *   max_kb: int,
     *   min_w: int,
     *   min_h: int,
     *   max_w: int,
     *   max_h: int,
     *   require_alpha: bool,
     *   thumb_max_px: int
     * }>
     */
    private const PERFILES = [
        'firma_sello' => [
            'mimes' => ['image/png'],
            'extensions' => ['png'],
            'max_kb' => 2048,
            'min_w' => 100,
            'min_h' => 40,
            'max_w' => 6000,
            'max_h' => 6000,
            'require_alpha' => true,
            'thumb_max_px' => 360,
        ],
        'logo_institucional' => [
            'mimes' => ['image/png', 'image/webp', 'image/jpeg'],
            'extensions' => ['png', 'webp', 'jpg', 'jpeg'],
            'max_kb' => 3072,
            'min_w' => 64,
            'min_h' => 64,
            'max_w' => 6000,
            'max_h' => 6000,
            'require_alpha' => false,
            'thumb_max_px' => 320,
        ],
        'avatar_usuario' => [
            'mimes' => ['image/jpeg', 'image/png', 'image/webp'],
            'extensions' => ['jpg', 'jpeg', 'png', 'webp'],
            'max_kb' => 2048,
            'min_w' => 200,
            'min_h' => 200,
            'max_w' => 4096,
            'max_h' => 4096,
            'require_alpha' => false,
            'thumb_max_px' => 256,
        ],
        'fondo_plantilla' => [
            'mimes' => ['image/png', 'image/jpeg', 'image/webp'],
            'extensions' => ['png', 'jpg', 'jpeg', 'webp'],
            'max_kb' => 8192,
            'min_w' => 600,
            'min_h' => 400,
            'max_w' => 10000,
            'max_h' => 10000,
            'require_alpha' => false,
            'thumb_max_px' => 480,
        ],
        'evidencia_noticia' => [
            'mimes' => ['image/png', 'image/jpeg', 'image/webp'],
            'extensions' => ['png', 'jpg', 'jpeg', 'webp'],
            'max_kb' => 5120,
            'min_w' => 100,
            'min_h' => 100,
            'max_w' => 8000,
            'max_h' => 8000,
            'require_alpha' => false,
            'thumb_max_px' => 480,
        ],
    ];

    /**
     * Devuelve la configuración pública de un perfil para hidratar el componente UI.
     *
     * @return array<string, mixed>
     */
    public function obtenerPerfil(string $categoria): array
    {
        $clave = strtolower(trim($categoria));
        if (! isset(self::PERFILES[$clave])) {
            throw new InvalidArgumentException("Categoría de imagen no soportada: {$categoria}");
        }

        return self::PERFILES[$clave];
    }

    /**
     * Valida binariamente la imagen (finfo + getimagesize + dimensiones + canal alfa),
     * la almacena con nombre ULID sanitizado, genera miniatura WebP y limpia archivo anterior.
     *
     * @return array{
     *   path: string,
     *   thumb_path: ?string,
     *   mime: string,
     *   width: int,
     *   height: int,
     *   size_bytes: int,
     *   sha256: string,
     *   has_alpha: bool
     * }
     */
    public function validarYGuardar(
        UploadedFile $archivo,
        string $categoria,
        string $directorioDestino,
        string $disco = 'public',
        ?string $rutaAnterior = null,
        ?string $thumbAnterior = null
    ): array {
        $perfil = $this->obtenerPerfil($categoria);
        $rutaReal = $archivo->getRealPath();
        if (! is_string($rutaReal) || ! is_file($rutaReal)) {
            throw new InvalidArgumentException('No se pudo leer el archivo cargado.');
        }

        $sizeBytes = (int) filesize($rutaReal);
        $maxBytes = $perfil['max_kb'] * 1024;
        if ($sizeBytes <= 0 || $sizeBytes > $maxBytes) {
            $maxMb = round($perfil['max_kb'] / 1024, 2);
            throw new InvalidArgumentException("El archivo excede el límite permitido de {$maxMb} MB.");
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mimeReal = (string) $finfo->file($rutaReal);
        if (! in_array($mimeReal, $perfil['mimes'], true)) {
            throw new InvalidArgumentException('El tipo real del archivo no coincide con los formatos permitidos.');
        }

        $infoImagen = @getimagesize($rutaReal);
        if ($infoImagen === false || empty($infoImagen[0]) || empty($infoImagen[1])) {
            throw new InvalidArgumentException('El archivo no es una imagen válida o está corrupto.');
        }

        $ancho = (int) $infoImagen[0];
        $alto = (int) $infoImagen[1];
        if ($ancho < $perfil['min_w'] || $alto < $perfil['min_h']) {
            throw new InvalidArgumentException(
                "Dimensiones insuficientes ({$ancho}x{$alto}px). Mínimo requerido: {$perfil['min_w']}x{$perfil['min_h']}px."
            );
        }
        if ($ancho > $perfil['max_w'] || $alto > $perfil['max_h']) {
            throw new InvalidArgumentException(
                "Dimensiones excesivas ({$ancho}x{$alto}px). Máximo permitido: {$perfil['max_w']}x{$perfil['max_h']}px."
            );
        }

        $tieneAlfa = $mimeReal === 'image/png' ? $this->pngTieneCanalAlfa($rutaReal) : false;
        if ($perfil['require_alpha'] && ! $tieneAlfa) {
            throw new InvalidArgumentException('La firma o sello oficial debe ser un PNG con fondo transparente (canal alfa).');
        }

        $extensionSegura = match ($mimeReal) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => 'jpg',
        };

        $ulid = (string) Str::ulid();
        $dirLimpio = trim($directorioDestino, '/\\');
        $rutaRelativa = ($dirLimpio !== '' ? $dirLimpio . '/' : '') . $ulid . '.' . $extensionSegura;
        $binario = (string) file_get_contents($rutaReal);
        $sha256 = hash('sha256', $binario);

        Storage::disk($disco)->put($rutaRelativa, $binario);

        $thumbRelativa = $this->generarMiniaturaWebp(
            $rutaReal,
            $mimeReal,
            $ancho,
            $alto,
            $perfil['thumb_max_px'],
            $dirLimpio,
            $ulid,
            $disco
        );

        $this->eliminarArchivoSiExiste($rutaAnterior, $disco);
        $this->eliminarArchivoSiExiste($thumbAnterior, $disco);

        return [
            'path' => $rutaRelativa,
            'thumb_path' => $thumbRelativa,
            'mime' => $mimeReal,
            'width' => $ancho,
            'height' => $alto,
            'size_bytes' => $sizeBytes,
            'sha256' => $sha256,
            'has_alpha' => $tieneAlfa,
        ];
    }

    /**
     * Elimina de forma segura un archivo previo en el disco configurado (evita huérfanos).
     */
    public function eliminarArchivoSiExiste(?string $rutaRelativa, string $disco = 'public'): bool
    {
        if (! is_string($rutaRelativa)) {
            return false;
        }
        $limpia = ltrim(trim($rutaRelativa), '/');
        if ($limpia === '' || str_contains($limpia, '..')) {
            return false;
        }

        if (Storage::disk($disco)->exists($limpia)) {
            return Storage::disk($disco)->delete($limpia);
        }

        return false;
    }

    /**
     * Detecta si un PNG contiene canal alfa (color type 4/6 en cabecera IHDR o chunk tRNS).
     */
    public function pngTieneCanalAlfa(string $rutaArchivo): bool
    {
        $contenido = @file_get_contents($rutaArchivo);
        if (! is_string($contenido) || strlen($contenido) < 26) {
            return false;
        }

        // Firma PNG estándar (8 bytes) + IHDR color type en byte offset 25
        if (substr($contenido, 0, 8) !== "\x89PNG\r\n\x1a\n") {
            return false;
        }

        $colorType = ord($contenido[25]);
        if (in_array($colorType, [4, 6], true)) {
            return true;
        }

        return str_contains($contenido, 'tRNS');
    }

    /**
     * Genera miniatura WebP optimizada en disco cuando GD soporta imagewebp.
     */
    private function generarMiniaturaWebp(
        string $rutaOrigen,
        string $mime,
        int $ancho,
        int $alto,
        int $maxPx,
        string $dirLimpio,
        string $ulid,
        string $disco
    ): ?string {
        if (! function_exists('imagewebp')) {
            return null;
        }

        $origen = match ($mime) {
            'image/png' => function_exists('imagecreatefrompng') ? @imagecreatefrompng($rutaOrigen) : false,
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($rutaOrigen) : false,
            'image/jpeg' => function_exists('imagecreatefromjpeg') ? @imagecreatefromjpeg($rutaOrigen) : false,
            default => false,
        };

        if ($origen === false) {
            return null;
        }

        try {
            $escala = min(1.0, $maxPx / max(1, $ancho, $alto));
            $nuevoW = max(1, (int) round($ancho * $escala));
            $nuevoH = max(1, (int) round($alto * $escala));

            $destino = imagecreatetruecolor($nuevoW, $nuevoH);
            if ($destino === false) {
                return null;
            }

            imagealphablending($destino, false);
            imagesavealpha($destino, true);
            $transparente = imagecolorallocatealpha($destino, 0, 0, 0, 127);
            if ($transparente !== false) {
                imagefilledrectangle($destino, 0, 0, $nuevoW, $nuevoH, $transparente);
            }

            imagecopyresampled($destino, $origen, 0, 0, 0, 0, $nuevoW, $nuevoH, $ancho, $alto);

            ob_start();
            $ok = imagewebp($destino, null, 82);
            $webpBinario = ob_get_clean();
            imagedestroy($destino);

            if (! $ok || ! is_string($webpBinario) || $webpBinario === '') {
                return null;
            }

            $rutaThumb = ($dirLimpio !== '' ? $dirLimpio . '/' : '') . 'thumbs/' . $ulid . '.webp';
            Storage::disk($disco)->put($rutaThumb, $webpBinario);

            return $rutaThumb;
        } finally {
            imagedestroy($origen);
        }
    }
}
