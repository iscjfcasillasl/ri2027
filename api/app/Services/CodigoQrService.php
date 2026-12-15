<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Generador nativo de Códigos QR estándar ISO/IEC 18004 (Modo Byte, ECC Nivel M/H)
 * sin dependencias externas, compatible con lectores móviles reales y DomPDF.
 */
class CodigoQrService
{
    /** @var array<int, array{cap: int, ecPerBlock: int, blocks: array<int, array{count: int, data: int}>}> */
    private const VERSION_TABLE_M = [
        1  => ['cap' => 14,  'ecPerBlock' => 10, 'blocks' => [[1, 16]]],
        2  => ['cap' => 26,  'ecPerBlock' => 16, 'blocks' => [[1, 28]]],
        3  => ['cap' => 42,  'ecPerBlock' => 26, 'blocks' => [[1, 44]]],
        4  => ['cap' => 62,  'ecPerBlock' => 18, 'blocks' => [[2, 32]]],
        5  => ['cap' => 84,  'ecPerBlock' => 24, 'blocks' => [[2, 43]]],
        6  => ['cap' => 106, 'ecPerBlock' => 16, 'blocks' => [[4, 27]]],
        7  => ['cap' => 122, 'ecPerBlock' => 18, 'blocks' => [[4, 31]]],
        8  => ['cap' => 152, 'ecPerBlock' => 22, 'blocks' => [[2, 38], [2, 39]]],
        9  => ['cap' => 180, 'ecPerBlock' => 22, 'blocks' => [[3, 36], [2, 37]]],
        10 => ['cap' => 213, 'ecPerBlock' => 26, 'blocks' => [[4, 43], [1, 44]]],
    ];

    /** @var array<int, array<int, int>> */
    private const ALIGNMENT_CENTERS = [
        1  => [],
        2  => [6, 18],
        3  => [6, 22],
        4  => [6, 26],
        5  => [6, 30],
        6  => [6, 34],
        7  => [6, 22, 38],
        8  => [6, 24, 42],
        9  => [6, 26, 46],
        10 => [6, 28, 50],
    ];

    /** @var array<int, int> Format info strings for ECC M (00) + mask 0..7 */
    private const FORMAT_INFO_M = [
        0 => 0x5412,
        1 => 0x5125,
        2 => 0x5E7C,
        3 => 0x5B4B,
        4 => 0x45F9,
        5 => 0x40CE,
        6 => 0x4F97,
        7 => 0x4AA0,
    ];

    /** @var array<int, int> Version info bitstreams for versions >= 7 */
    private const VERSION_INFO = [
        7  => 0x07C94,
        8  => 0x085BC,
        9  => 0x09A99,
        10 => 0x0A4D3,
    ];

    /**
     * Codifica una cadena de texto/URL en matriz booleana ISO/IEC 18004.
     *
     * @return array<int, array<int, bool>>
     */
    public function generarMatriz(string $payload): array
    {
        $bytes = array_values(unpack('C*', $payload) ?: []);
        $len = count($bytes);
        $version = 10;
        foreach (self::VERSION_TABLE_M as $v => $meta) {
            if ($len <= $meta['cap']) {
                $version = $v;
                break;
            }
        }
        if ($len > self::VERSION_TABLE_M[10]['cap']) {
            $bytes = array_slice($bytes, 0, self::VERSION_TABLE_M[10]['cap']);
            $len = count($bytes);
        }

        $meta = self::VERSION_TABLE_M[$version];
        $totalDataCw = 0;
        foreach ($meta['blocks'] as [$cnt, $dcw]) {
            $totalDataCw += $cnt * $dcw;
        }

        // Construir flujo de bits: Modo Byte (0100) + Longitud (8 bits para v1-9, 16 bits para v10)
        $bits = [];
        $pushBits = static function (array &$arr, int $val, int $width): void {
            for ($i = $width - 1; $i >= 0; $i--) {
                $arr[] = ($val >> $i) & 1;
            }
        };

        $pushBits($bits, 0b0100, 4);
        $pushBits($bits, $len, $version >= 10 ? 16 : 8);
        foreach ($bytes as $b) {
            $pushBits($bits, $b, 8);
        }

        $maxBits = $totalDataCw * 8;
        $termLen = min(4, $maxBits - count($bits));
        for ($i = 0; $i < $termLen; $i++) {
            $bits[] = 0;
        }
        while (count($bits) % 8 !== 0) {
            $bits[] = 0;
        }

        $dataCodewords = [];
        for ($i = 0; $i < count($bits); $i += 8) {
            $cw = 0;
            for ($j = 0; $j < 8; $j++) {
                $cw = ($cw << 1) | $bits[$i + $j];
            }
            $dataCodewords[] = $cw;
        }

        $padToggle = 0;
        while (count($dataCodewords) < $totalDataCw) {
            $dataCodewords[] = ($padToggle % 2 === 0) ? 0xEC : 0x11;
            $padToggle++;
        }

        // Dividir en bloques y calcular Reed-Solomon ECC
        $dataBlocks = [];
        $ecBlocks = [];
        $offset = 0;
        foreach ($meta['blocks'] as [$cnt, $dcw]) {
            for ($b = 0; $b < $cnt; $b++) {
                $slice = array_slice($dataCodewords, $offset, $dcw);
                $offset += $dcw;
                $dataBlocks[] = $slice;
                $ecBlocks[] = $this->reedSolomonEcc($slice, $meta['ecPerBlock']);
            }
        }

        // Interleaving de codewords de datos y ECC
        $finalCodewords = [];
        $maxDataLen = max(array_map('count', $dataBlocks));
        for ($i = 0; $i < $maxDataLen; $i++) {
            foreach ($dataBlocks as $blk) {
                if (isset($blk[$i])) {
                    $finalCodewords[] = $blk[$i];
                }
            }
        }
        for ($i = 0; $i < $meta['ecPerBlock']; $i++) {
            foreach ($ecBlocks as $blk) {
                if (isset($blk[$i])) {
                    $finalCodewords[] = $blk[$i];
                }
            }
        }

        $size = $version * 4 + 17;
        $matrix = array_fill(0, $size, array_fill(0, $size, false));
        $reserved = array_fill(0, $size, array_fill(0, $size, false));

        $this->colocarPatronesFuncion($matrix, $reserved, $version, $size);
        $this->colocarDatos($matrix, $reserved, $size, $finalCodewords);

        // Elegir la mejor máscara (0..7) con menor penalización
        $bestMask = 0;
        $bestScore = PHP_INT_MAX;
        $bestMatrix = $matrix;

        for ($mask = 0; $mask < 8; $mask++) {
            $cand = $this->aplicarMascara($matrix, $reserved, $size, $mask);
            $this->escribirFormatoYVersion($cand, $size, $version, $mask);
            $score = $this->calcularPenalizacion($cand, $size);
            if ($score < $bestScore) {
                $bestScore = $score;
                $bestMask = $mask;
                $bestMatrix = $cand;
            }
        }

        return $bestMatrix;
    }

    /**
     * Renderiza la matriz ISO/IEC 18004 a PNG binario con GD y emblema ITNN opcional.
     */
    public function generarPng(string $payload, int $sizePx = 300, ?string $logoPath = null): string
    {
        $matrix = $this->generarMatriz($payload);
        $modules = count($matrix);
        $quiet = 4;
        $totalModules = $modules + ($quiet * 2);
        $scale = max(2, (int) floor($sizePx / $totalModules));
        $imgSize = $totalModules * $scale;

        $im = imagecreatetruecolor($imgSize, $imgSize);
        $white = imagecolorallocate($im, 255, 255, 255);
        $navy = imagecolorallocate($im, 13, 27, 51);
        imagefilledrectangle($im, 0, 0, $imgSize, $imgSize, $white);

        for ($r = 0; $r < $modules; $r++) {
            for ($c = 0; $c < $modules; $c++) {
                if ($matrix[$r][$c]) {
                    $x1 = ($c + $quiet) * $scale;
                    $y1 = ($r + $quiet) * $scale;
                    imagefilledrectangle($im, $x1, $y1, $x1 + $scale - 1, $y1 + $scale - 1, $navy);
                }
            }
        }

        // Emblema institucional discreto (<= 16% del ancho para mantener 100% escaneabilidad ECC M)
        if ($logoPath !== null && is_file($logoPath)) {
            $logo = @imagecreatefrompng($logoPath);
            if ($logo) {
                imagealphablending($im, true);
                imagesavealpha($im, true);
                $lw = imagesx($logo);
                $lh = imagesy($logo);
                $badge = (int) round($imgSize * 0.16);
                $bx = (int) round(($imgSize - $badge) / 2);
                $by = (int) round(($imgSize - $badge) / 2);

                imagefilledrectangle($im, $bx - 3, $by - 3, $bx + $badge + 3, $by + $badge + 3, $white);
                imagecopyresampled($im, $logo, $bx, $by, 0, 0, $badge, $badge, $lw, $lh);
                imagedestroy($logo);
            }
        }

        // Escalar exactamente a $sizePx con nearest-neighbor (bordes nítidos)
        if ($imgSize !== $sizePx) {
            $out = imagecreatetruecolor($sizePx, $sizePx);
            $wOut = imagecolorallocate($out, 255, 255, 255);
            imagefilledrectangle($out, 0, 0, $sizePx, $sizePx, $wOut);
            imagecopyresized($out, $im, 0, 0, 0, 0, $sizePx, $sizePx, $imgSize, $imgSize);
            imagedestroy($im);
            $im = $out;
        }

        ob_start();
        imagepng($im, null, 6);
        $png = (string) ob_get_clean();
        imagedestroy($im);

        return $png;
    }

    /**
     * Genera un Código QR vectorial SVG real (estándar ISO/IEC 18004) escaneable por lectores
     * móviles y compatible con navegador, Chromium PDF y DomPDF, incrustando el logo del ITNN al centro.
     */
    public function generarSvg(string $payload, string $colorHex = '#11244D', int $quiet = 2, ?string $logoPath = null, bool $conLogo = true): string
    {
        $matrix = $this->generarMatriz($payload);
        $modules = count($matrix);
        $total = $modules + ($quiet * 2);
        $color = preg_match('/^#[0-9a-fA-F]{6}$/', trim($colorHex)) === 1 ? strtoupper(trim($colorHex)) : '#11244D';

        $paths = [];
        for ($r = 0; $r < $modules; $r++) {
            for ($c = 0; $c < $modules; $c++) {
                if ($matrix[$r][$c]) {
                    $x = $c + $quiet;
                    $y = $r + $quiet;
                    $paths[] = "M{$x},{$y}h1v1h-1z";
                }
            }
        }

        $d = implode('', $paths);
        $logoMarkup = $conLogo ? $this->construirCapaLogoCentroSvg($total, $logoPath) : '';

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $total . ' ' . $total . '" width="100%" height="100%" shape-rendering="crispEdges" role="img" aria-label="Código QR de Validación Oficial">'
            . '<rect width="' . $total . '" height="' . $total . '" fill="#FFFFFF"/>'
            . '<path d="' . $d . '" fill="' . $color . '"/>'
            . $logoMarkup
            . '</svg>';
    }

    private function construirCapaLogoCentroSvg(int $total, ?string $logoPath = null): string
    {
        $rutaFisica = $this->resolverRutaLogoItnn($logoPath);
        if ($rutaFisica === null) {
            return '';
        }

        $binario = @file_get_contents($rutaFisica);
        if (! is_string($binario) || $binario === '') {
            return '';
        }

        $ext = strtolower(pathinfo($rutaFisica, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'jpg', 'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            'svg' => 'image/svg+xml',
            default => 'image/png',
        };
        $dataUri = 'data:' . $mime . ';base64,' . base64_encode($binario);

        $badgeSize = round($total * 0.21, 2);
        $badgePos = round(($total - $badgeSize) / 2, 2);
        $imgPad = round($badgeSize * 0.12, 2);
        $imgSize = round($badgeSize - ($imgPad * 2), 2);
        $imgPos = round($badgePos + $imgPad, 2);
        $radius = round($badgeSize * 0.18, 2);

        return '<rect x="' . $badgePos . '" y="' . $badgePos . '" width="' . $badgeSize . '" height="' . $badgeSize . '" rx="' . $radius . '" fill="#FFFFFF" stroke="#E2E8F0" stroke-width="0.25"/>'
            . '<image href="' . $dataUri . '" x="' . $imgPos . '" y="' . $imgPos . '" width="' . $imgSize . '" height="' . $imgSize . '" preserveAspectRatio="xMidYMid meet"/>';
    }

    private function resolverRutaLogoItnn(?string $logoPath = null): ?string
    {
        if (is_string($logoPath) && trim($logoPath) !== '' && is_file($logoPath)) {
            return $logoPath;
        }

        static $rutaCache = null;
        if ($rutaCache !== null) {
            return $rutaCache !== '' ? $rutaCache : null;
        }

        try {
            $rutaBd = \Illuminate\Support\Facades\DB::table('vw_institucional_recursos_graficos')
                ->whereIn('codigo_tipo_recurso', ['LOGO_PRINCIPAL', 'LOGO_ITNN'])
                ->where('es_activo', 1)
                ->orderByDesc('version')
                ->value('ruta_archivo');

            if (is_string($rutaBd) && trim($rutaBd) !== '') {
                $rel = ltrim(trim($rutaBd), '/');
                $candidatos = [
                    public_path($rel),
                    storage_path('app/public/' . preg_replace('#^storage/#', '', $rel)),
                ];
                foreach ($candidatos as $cand) {
                    if (is_file($cand)) {
                        $rutaCache = $cand;
                        return $cand;
                    }
                }
            }
        } catch (\Throwable) {
            // Fallback local
        }

        $fallback = public_path('images/logos/logo_itnn.png');
        $rutaCache = is_file($fallback) ? $fallback : '';

        return $rutaCache !== '' ? $rutaCache : null;
    }

    /**
     * @param  array<int, int>  $data
     * @return array<int, int>
     */
    private function reedSolomonEcc(array $data, int $degree): array
    {
        $gen = [1];
        $root = 1;
        for ($i = 0; $i < $degree; $i++) {
            $next = array_fill(0, count($gen) + 1, 0);
            for ($j = 0; $j < count($gen); $j++) {
                $next[$j] ^= $gen[$j];
                $next[$j + 1] ^= $this->gfMul($gen[$j], $root);
            }
            $gen = $next;
            $root = $this->gfMul($root, 2);
        }

        $rem = array_fill(0, $degree, 0);
        foreach ($data as $byte) {
            $factor = $byte ^ array_shift($rem);
            $rem[] = 0;
            for ($i = 0; $i < $degree; $i++) {
                $rem[$i] ^= $this->gfMul($gen[$i + 1], $factor);
            }
        }

        return $rem;
    }

    private function gfMul(int $a, int $b): int
    {
        $res = 0;
        for ($i = 0; $i < 8; $i++) {
            if (($b & 1) !== 0) {
                $res ^= $a;
            }
            $hi = ($a & 0x80) !== 0;
            $a = ($a << 1) & 0xFF;
            if ($hi) {
                $a ^= 0x1D;
            }
            $b >>= 1;
        }

        return $res;
    }

    private function colocarPatronesFuncion(array &$m, array &$res, int $version, int $size): void
    {
        // 3 Finder patterns + separadores
        $finders = [[0, 0], [0, $size - 7], [$size - 7, 0]];
        foreach ($finders as [$fr, $fc]) {
            for ($dr = -1; $dr <= 7; $dr++) {
                for ($dc = -1; $dc <= 7; $dc++) {
                    $r = $fr + $dr;
                    $c = $fc + $dc;
                    if ($r < 0 || $r >= $size || $c < 0 || $c >= $size) {
                        continue;
                    }
                    $res[$r][$c] = true;
                    $inBorder = ($dr === 0 || $dr === 6 || $dc === 0 || $dc === 6) && $dr >= 0 && $dr <= 6 && $dc >= 0 && $dc <= 6;
                    $inCore = $dr >= 2 && $dr <= 4 && $dc >= 2 && $dc <= 4;
                    $m[$r][$c] = $inBorder || $inCore;
                }
            }
        }

        // Alignment patterns
        $centers = self::ALIGNMENT_CENTERS[$version] ?? [];
        foreach ($centers as $ar) {
            foreach ($centers as $ac) {
                if ($res[$ar][$ac]) {
                    continue;
                }
                for ($dr = -2; $dr <= 2; $dr++) {
                    for ($dc = -2; $dc <= 2; $dc++) {
                        $r = $ar + $dr;
                        $c = $ac + $dc;
                        $res[$r][$c] = true;
                        $m[$r][$c] = (max(abs($dr), abs($dc)) !== 1);
                    }
                }
            }
        }

        // Timing patterns
        for ($i = 8; $i < $size - 8; $i++) {
            $res[6][$i] = true;
            $m[6][$i] = ($i % 2 === 0);
            $res[$i][6] = true;
            $m[$i][6] = ($i % 2 === 0);
        }

        // Dark module
        $res[$size - 8][8] = true;
        $m[$size - 8][8] = true;

        // Reservar áreas de formato
        for ($i = 0; $i < 9; $i++) {
            if ($i !== 6) {
                $res[8][$i] = true;
                $res[$i][8] = true;
            }
        }
        for ($i = $size - 8; $i < $size; $i++) {
            $res[8][$i] = true;
            $res[$i][8] = true;
        }

        // Reservar áreas de versión si version >= 7
        if ($version >= 7) {
            for ($i = 0; $i < 6; $i++) {
                for ($j = 0; $j < 3; $j++) {
                    $res[$i][$size - 11 + $j] = true;
                    $res[$size - 11 + $j][$i] = true;
                }
            }
        }
    }

    private function colocarDatos(array &$m, array $res, int $size, array $codewords): void
    {
        $bitIdx = 0;
        $totalBits = count($codewords) * 8;
        $upward = true;

        for ($col = $size - 1; $col >= 1; $col -= 2) {
            if ($col === 6) {
                $col = 5;
            }
            for ($step = 0; $step < $size; $step++) {
                $r = $upward ? ($size - 1 - $step) : $step;
                for ($dx = 0; $dx < 2; $dx++) {
                    $c = $col - $dx;
                    if ($res[$r][$c]) {
                        continue;
                    }
                    $bit = false;
                    if ($bitIdx < $totalBits) {
                        $cw = $codewords[intdiv($bitIdx, 8)];
                        $bit = (($cw >> (7 - ($bitIdx % 8))) & 1) === 1;
                    }
                    $m[$r][$c] = $bit;
                    $bitIdx++;
                }
            }
            $upward = ! $upward;
        }
    }

    private function aplicarMascara(array $m, array $res, int $size, int $mask): array
    {
        $out = $m;
        for ($r = 0; $r < $size; $r++) {
            for ($c = 0; $c < $size; $c++) {
                if ($res[$r][$c]) {
                    continue;
                }
                $invert = match ($mask) {
                    0 => (($r + $c) % 2) === 0,
                    1 => ($r % 2) === 0,
                    2 => ($c % 3) === 0,
                    3 => (($r + $c) % 3) === 0,
                    4 => ((intdiv($r, 2) + intdiv($c, 3)) % 2) === 0,
                    5 => ((($r * $c) % 2) + (($r * $c) % 3)) === 0,
                    6 => (((($r * $c) % 2) + (($r * $c) % 3)) % 2) === 0,
                    7 => (((($r + $c) % 2) + (($r * $c) % 3)) % 2) === 0,
                    default => false,
                };
                if ($invert) {
                    $out[$r][$c] = ! $out[$r][$c];
                }
            }
        }

        return $out;
    }

    private function escribirFormatoYVersion(array &$m, int $size, int $version, int $mask): void
    {
        $fmt = self::FORMAT_INFO_M[$mask];
        for ($i = 0; $i < 6; $i++) {
            $m[$i][8] = (($fmt >> $i) & 1) === 1;
        }
        $m[7][8] = (($fmt >> 6) & 1) === 1;
        $m[8][8] = (($fmt >> 7) & 1) === 1;
        $m[8][7] = (($fmt >> 8) & 1) === 1;
        for ($i = 9; $i < 15; $i++) {
            $m[8][14 - $i] = (($fmt >> $i) & 1) === 1;
        }
        for ($i = 0; $i < 8; $i++) {
            $m[8][$size - 1 - $i] = (($fmt >> $i) & 1) === 1;
        }
        for ($i = 8; $i < 15; $i++) {
            $m[$size - 15 + $i][8] = (($fmt >> $i) & 1) === 1;
        }
        $m[$size - 8][8] = true;

        if ($version >= 7 && isset(self::VERSION_INFO[$version])) {
            $vbits = self::VERSION_INFO[$version];
            for ($i = 0; $i < 18; $i++) {
                $bit = (($vbits >> $i) & 1) === 1;
                $a = intdiv($i, 3);
                $b = $size - 11 + ($i % 3);
                $m[$a][$b] = $bit;
                $m[$b][$a] = $bit;
            }
        }
    }

    private function calcularPenalizacion(array $m, int $size): int
    {
        $score = 0;
        for ($r = 0; $r < $size; $r++) {
            $runColor = $m[$r][0];
            $runLen = 1;
            for ($c = 1; $c < $size; $c++) {
                if ($m[$r][$c] === $runColor) {
                    $runLen++;
                } else {
                    if ($runLen >= 5) {
                        $score += 3 + ($runLen - 5);
                    }
                    $runColor = $m[$r][$c];
                    $runLen = 1;
                }
            }
            if ($runLen >= 5) {
                $score += 3 + ($runLen - 5);
            }
        }
        for ($c = 0; $c < $size; $c++) {
            $runColor = $m[0][$c];
            $runLen = 1;
            for ($r = 1; $r < $size; $r++) {
                if ($m[$r][$c] === $runColor) {
                    $runLen++;
                } else {
                    if ($runLen >= 5) {
                        $score += 3 + ($runLen - 5);
                    }
                    $runColor = $m[$r][$c];
                    $runLen = 1;
                }
            }
            if ($runLen >= 5) {
                $score += 3 + ($runLen - 5);
            }
        }
        for ($r = 0; $r < $size - 1; $r++) {
            for ($c = 0; $c < $size - 1; $c++) {
                $v = $m[$r][$c];
                if ($v === $m[$r][$c + 1] && $v === $m[$r + 1][$c] && $v === $m[$r + 1][$c + 1]) {
                    $score += 3;
                }
            }
        }

        return $score;
    }
}
