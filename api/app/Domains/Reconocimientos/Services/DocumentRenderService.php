<?php

declare(strict_types=1);

namespace App\Domains\Reconocimientos\Services;

use App\Services\CodigoQrService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

/**
 * Motor de renderizado documental v3.4:
 * - Hoja milimétrica HTML/CSS con soporte para bloques de texto, logos, QR, firmas y tablas Grid (`table_block`)
 *   con modos de borde `none` / `solid` / `dashed` / `dotted` / `double`.
 * - Exportable HTML protegido offline-safe con SHA-256 puro JS (FIPS 180-4) para `file://`.
 * - Exportable PDF protegido 300 DPI (Chromium Headless + QPDF AES-256 vía Symfony Process, con fallback DomPDF DRM).
 */
final class DocumentRenderService
{
    public function __construct(
        private readonly DynamicTokenHydratorService $hydrator,
        private readonly DrmPasswordService $drmService,
        private readonly ?PlantillaDatosOrigenService $origenesService = null,
    ) {}

    /**
     * Calcula dimensiones en milímetros según papel y orientación (`H` o `V`).
     *
     * @param array<string, mixed> $plantilla
     * @return array{ancho_mm: float, alto_mm: float, paper_dompdf: string, orientacion_dompdf: string}
     */
    public function resolverDimensiones(array $plantilla): array
    {
        $papel = strtoupper((string) ($plantilla['papel_codigo'] ?? 'CARTA'));
        $orientacion = strtoupper((string) ($plantilla['orientacion'] ?? 'H'));

        $base = match ($papel) {
            'HALF_LETTER' => [139.70, 215.90, 'half-letter'],
            'LEGAL' => [215.90, 355.60, 'legal'],
            'OFICIO' => [215.90, 340.00, 'legal'],
            'A4' => [210.00, 297.00, 'a4'],
            'TABLOIDE' => [279.40, 431.80, 'tabloid'],
            default => [215.90, 279.40, 'letter'],
        };

        $esHorizontal = $orientacion === 'H';

        return [
            'ancho_mm' => $esHorizontal ? $base[1] : $base[0],
            'alto_mm' => $esHorizontal ? $base[0] : $base[1],
            'paper_dompdf' => $base[2],
            'orientacion_dompdf' => $esHorizontal ? 'landscape' : 'portrait',
        ];
    }

    /**
     * Genera el HTML milimétrico puro del documento (usado para Sandbox, Chromium 300 DPI y DomPDF).
     *
     * @param array<string, mixed> $plantilla
     * @param array<string, mixed> $datos
     */
    public function renderizarHtmlDocumento(array $plantilla, array $datos, bool $modoSandbox = false): string
    {
        $dim = $this->resolverDimensiones($plantilla);
        $w = $dim['ancho_mm'];
        $h = $dim['alto_mm'];
        $bg = $this->sanitizarHex((string) ($plantilla['color_fondo'] ?? '#FFFFFF'), '#FFFFFF');
        $bordeDecorativo = (bool) ($plantilla['borde_decorativo'] ?? true);

        $globalStyle = $this->decodificarJson($plantilla['global_style_json'] ?? null);
        $fontFamily = $this->sanitizarFuente((string) ($globalStyle['font_family'] ?? 'Montserrat, Georgia, DejaVu Sans, sans-serif'));
        $textColor = $this->sanitizarHex((string) ($globalStyle['color'] ?? '#1B396A'), '#1B396A');
        $fontSizePt = max(7.0, min(36.0, (float) ($globalStyle['font_size_pt'] ?? 11.0)));

        $schema = $this->decodificarJson($plantilla['schema_json'] ?? null);
        $elementos = is_array($schema['elements'] ?? null) ? $schema['elements'] : [];

        // Garantizar URL de verificación QR y metadatos de oficio si no se pasaron explícitamente
        $codigoCorto = trim((string) ($datos['registro']['codigo_corto_qr'] ?? $datos['registro']['folio_principal'] ?? 'ITNN-2027'));
        if (empty($datos['registro']['url_verificacion_qr'])) {
            $datos['registro']['url_verificacion_qr'] = url('/verificar-documento/' . urlencode($codigoCorto));
        }
        $datos['documento']['numero_oficio'] ??= 'ITNN/SUB-ACAD/RI-' . date('Y') . '/0001';
        $datos['documento']['asunto'] ??= (string) ($plantilla['titulo'] ?? 'Documento Oficial Reto Iguana ITNN');
        $datos['documento']['acuse_destinatario'] ??= 'A QUIEN CORRESPONDA:';
        $datos['documento']['lugar_y_fecha'] ??= ($datos['institucion']['lugar_expedicion'] ?? 'Ruiz, Nayarit') . ', a ' . ($datos['registro']['fecha_emision'] ?? date('d/m/Y'));

        // Determinar total de páginas explícitas en el esquema (1..N)
        $maxPage = max(1, (int) ($schema['total_pages'] ?? 1));
        foreach ($elementos as $el) {
            if (is_array($el) && isset($el['page'])) {
                $maxPage = max($maxPage, (int) $el['page']);
            }
        }

        $marcoHtml = $bordeDecorativo
            ? '<div style="position:absolute;inset:7mm;border:1.2mm solid #11244D;pointer-events:none;"></div>'
              . '<div style="position:absolute;inset:9.5mm;border:0.5mm solid #FACC15;pointer-events:none;"></div>'
            : '';

        $selloSandbox = $modoSandbox
            ? '<div style="position:absolute;top:11mm;right:14mm;background:#FEF3C7;color:#92400E;border:0.35mm solid #D97706;padding:1mm 2.5mm;font-size:7.5pt;font-weight:700;letter-spacing:0.6px;z-index:99;">VISTA PREVIA</div>'
            : '';

        $sheetsHtml = '';
        for ($pageNum = 1; $pageNum <= $maxPage; $pageNum++) {
            $datosPagina = $datos;
            $datosPagina['documento']['pagina_actual'] = (string) $pageNum;
            $datosPagina['documento']['total_paginas'] = (string) $maxPage;
            $datosPagina['documento']['paginacion_texto'] = "Página {$pageNum} de {$maxPage}";
            $datosPagina['documento']['paginacion_corta'] = "{$pageNum} / {$maxPage}";

            $bloquesHtml = '';
            foreach ($elementos as $el) {
                if (! is_array($el)) {
                    continue;
                }
                $elPage = (int) ($el['page'] ?? 1);
                $repeatAll = ! empty($el['repeatOnAllPages']);
                if ($elPage !== $pageNum && ! $repeatAll) {
                    continue;
                }
                $bloquesHtml .= $this->renderizarElemento($el, $datosPagina);
            }

            if ($pageNum === 1 && $bloquesHtml === '') {
                $titulo = e((string) ($plantilla['titulo'] ?? 'Reconocimiento Oficial'));
                $nombre = e($this->hydrator->hidratarTextoPlano('{{destinatario.nombre_completo}}', $datosPagina));
                $plantel = e($this->hydrator->hidratarTextoPlano('{{plantel.nombre_oficial}}', $datosPagina));
                $folio = e($this->hydrator->hidratarTextoPlano('{{registro.folio_principal}}', $datosPagina));
                $bloquesHtml = <<<HTML
                <div style="position:absolute;left:18mm;top:24mm;right:18mm;text-align:center;">
                    <div style="font-size:13pt;letter-spacing:1.5px;color:#0F766E;font-weight:700;">INSTITUTO TECNOLÓGICO DEL NORTE DE NAYARIT</div>
                    <h1 style="margin:8mm 0 4mm 0;font-size:24pt;color:#11244D;">{$titulo}</h1>
                    <div style="font-size:11pt;color:#334155;">Otorga el presente reconocimiento a:</div>
                    <div style="margin:6mm 0;font-size:20pt;font-weight:700;color:#11244D;">{$nombre}</div>
                    <div style="font-size:11pt;color:#475569;">{$plantel}</div>
                    <div style="margin-top:16mm;font-size:8.5pt;color:#64748B;">Folio Oficial: {$folio}</div>
                </div>
HTML;
            }

            $pageConfig = is_array($schema['page_config'] ?? null) ? $schema['page_config'] : [];
            $pageLayersHtml = $this->construirCapasPaginaHtml($pageConfig);

            $breakStyle = $pageNum < $maxPage ? 'page-break-after:always;break-after:page;' : '';
            $sheetsHtml .= "<div class=\"doc-sheet\" style=\"{$breakStyle}\">{$pageLayersHtml}{$marcoHtml}{$selloSandbox}{$bloquesHtml}</div>";
        }

        $hSafe = round(max(100.0, $h - 0.6), 2);
        return <<<HTML
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>{$this->escaparTitulo($plantilla)}</title>
<style>
@page { size: {$w}mm {$h}mm; margin: 0; }
* { box-sizing: border-box; }
html, body { margin: 0; padding: 0; width: {$w}mm; background: {$bg}; font-family: {$fontFamily}; color: {$textColor}; font-size: {$fontSizePt}pt; }
.doc-sheet { position: relative; width: {$w}mm; height: {$hSafe}mm; max-height: {$hSafe}mm; overflow: hidden; background: {$bg}; page-break-inside: avoid; break-inside: avoid; }
.doc-table { width: 100%; border-collapse: collapse; table-layout: fixed; }
.doc-table td { vertical-align: middle; overflow-wrap: break-word; }
.dyn-token { display: inline; }
</style>
</head>
<body>
{$sheetsHtml}
</body>
</html>
HTML;
    }

    /**
     * Genera el exportable HTML protegido offline-safe (v3.4):
     * - Incrusta ÚNICAMENTE el hash SHA-256 (`OWNER_HASH`), jamás la clave en texto plano.
     * - Implementa SHA-256 puro en JavaScript (FIPS 180-4) para abrirse con doble clic en `file://`.
     * - Permite imprimir limpiamente (`@media print` oculta barra DRM) y bloquea selección/copia.
     *
     * @param array<string, mixed> $plantilla
     * @param array<string, mixed> $datos
     */
    public function renderizarHtmlProtegidoOffline(
        array $plantilla,
        array $datos,
        string $drmOwnerPasswordHash,
        bool $modoSandbox = false,
    ): string {
        $docHtml = $this->renderizarHtmlDocumento($plantilla, $datos, $modoSandbox);
        $dim = $this->resolverDimensiones($plantilla);
        $w = $dim['ancho_mm'];
        $h = $dim['alto_mm'];
        $idPlantilla = e((string) ($plantilla['id_plantilla'] ?? 'PLT-ITNN'));
        $ownerHash = strtolower(trim($drmOwnerPasswordHash));

        // Extraer únicamente el contenido interno de .doc-sheet (con o sin atributo style)
        $bodySheet = $docHtml;
        if (preg_match('/<div class="doc-sheet"[^>]*>([\s\S]*?)<\/div>\s*<\/body>/i', $docHtml, $m) === 1) {
            $bodySheet = $m[1];
        }

        return <<<HTML
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>{$this->escaparTitulo($plantilla)} — Documento Protegido ITNN</title>
<style>
* { box-sizing: border-box; }
body { margin: 0; background: #CBD5E1; font-family: Montserrat, Arial, sans-serif; color: #0F172A; }
.drm-bar { position: sticky; top: 0; z-index: 50; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; padding: 10px 18px; background: #1B396A; color: #FFFFFF; box-shadow: 0 2px 8px rgba(0,0,0,.2); }
.drm-badge { display: inline-flex; align-items: center; gap: 8px; font-size: 13px; font-weight: 600; }
.drm-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
.drm-input { padding: 6px 10px; border-radius: 6px; border: 1px solid #94A3B8; font-size: 12px; min-width: 210px; }
.drm-btn { padding: 7px 14px; border-radius: 6px; border: 0; font-size: 12px; font-weight: 700; cursor: pointer; }
.drm-btn-print { background: #0F766E; color: #FFFFFF; }
.drm-btn-unlock { background: #D4AF37; color: #12274A; }
.drm-stage { display: flex; justify-content: center; padding: 24px 12px; overflow: auto; }
.doc-sheet { position: relative; width: {$w}mm; height: {$h}mm; background: #FFFFFF; box-shadow: 0 12px 30px rgba(15,23,42,.25); overflow: hidden; }
.drm-locked .doc-sheet, .drm-locked .doc-sheet * { user-select: none; -webkit-user-select: none; }
.doc-table { width: 100%; border-collapse: collapse; table-layout: fixed; }
.doc-table td { vertical-align: middle; overflow-wrap: break-word; }
.drm-status { font-size: 12px; color: #FDE68A; }
@media print {
    body { background: #FFFFFF; }
    .drm-bar { display: none !important; }
    .drm-stage { padding: 0; }
    .doc-sheet { box-shadow: none; margin: 0; }
    @page { size: {$w}mm {$h}mm; margin: 0; }
}
</style>
</head>
<body class="drm-locked" id="drmRoot">
<header class="drm-bar">
    <div class="drm-badge">
        <span>Documento Oficial Protegido · Plantilla {$idPlantilla}</span>
        <span class="drm-status" id="drmStatus">Protección activa (impresión permitida)</span>
    </div>
    <div class="drm-actions">
        <button type="button" class="drm-btn drm-btn-print" id="btnPrintDoc">Imprimir</button>
        <input type="password" class="drm-input" id="drmKeyInput" placeholder="Clave de propietario ({$idPlantilla})">
        <button type="button" class="drm-btn drm-btn-unlock" id="btnUnlockDoc">Desbloquear copia</button>
    </div>
</header>
<main class="drm-stage">
    <div class="doc-sheet" id="docSheet">
        {$bodySheet}
    </div>
</main>
<script>
(function () {
    'use strict';
    var OWNER_HASH = '{$ownerHash}';
    var unlocked = false;

    function sha256Pure(ascii) {
        function rightRotate(value, amount) { return (value >>> amount) | (value << (32 - amount)); }
        var mathPow = Math.pow, maxWord = mathPow(2, 32), i, j, result = '';
        var words = [], asciiBitLength = ascii.length * 8;
        var hash = sha256Pure.h = sha256Pure.h || [], k = sha256Pure.k = sha256Pure.k || [];
        var primeCounter = k.length, isComposite = {};
        for (var candidate = 2; primeCounter < 64; candidate++) {
            if (!isComposite[candidate]) {
                for (i = 0; i < 313; i += candidate) { isComposite[i] = candidate; }
                hash[primeCounter] = (mathPow(candidate, 0.5) * maxWord) | 0;
                k[primeCounter++] = (mathPow(candidate, 1 / 3) * maxWord) | 0;
            }
        }
        ascii += '\x80';
        while (ascii.length % 64 - 56) { ascii += '\x00'; }
        for (i = 0; i < ascii.length; i++) {
            j = ascii.charCodeAt(i);
            if (j >> 8) { return ''; }
            words[i >> 2] |= j << ((3 - i) % 4) * 8;
        }
        words[words.length] = ((asciiBitLength / maxWord) | 0);
        words[words.length] = (asciiBitLength);
        for (j = 0; j < words.length;) {
            var w = words.slice(j, j += 16), oldHash = hash;
            hash = hash.slice(0, 8);
            for (i = 0; i < 64; i++) {
                var w15 = w[i - 15], w2 = w[i - 2];
                var a = hash[0], e = hash[4];
                var temp1 = hash[7] + (rightRotate(e, 6) ^ rightRotate(e, 11) ^ rightRotate(e, 25)) + ((e & hash[5]) ^ ((~e) & hash[6])) + k[i] + (w[i] = (i < 16) ? w[i] : (w[i - 16] + (rightRotate(w15, 7) ^ rightRotate(w15, 18) ^ (w15 >>> 3)) + w[i - 7] + (rightRotate(w2, 17) ^ rightRotate(w2, 19) ^ (w2 >>> 10))) | 0);
                var temp2 = (rightRotate(a, 2) ^ rightRotate(a, 13) ^ rightRotate(a, 22)) + ((a & hash[1]) ^ (a & hash[2]) ^ (hash[1] & hash[2]));
                hash = [(temp1 + temp2) | 0].concat(hash);
                hash[4] = (hash[4] + temp1) | 0;
            }
            for (i = 0; i < 8; i++) { hash[i] = (hash[i] + oldHash[i]) | 0; }
        }
        for (i = 0; i < 8; i++) {
            for (j = 3; j + 1; j--) {
                var b = (hash[i] >> (j * 8)) & 255;
                result += ((b < 16) ? '0' : '') + b.toString(16);
            }
        }
        return result;
    }

    function utf8Encode(str) {
        return unescape(encodeURIComponent(str));
    }

    document.addEventListener('contextmenu', function (ev) { if (!unlocked) { ev.preventDefault(); } });
    document.addEventListener('copy', function (ev) { if (!unlocked) { ev.preventDefault(); } });
    document.addEventListener('cut', function (ev) { if (!unlocked) { ev.preventDefault(); } });

    document.getElementById('btnPrintDoc').addEventListener('click', function () { window.print(); });
    document.getElementById('btnUnlockDoc').addEventListener('click', function () {
        var input = document.getElementById('drmKeyInput');
        var status = document.getElementById('drmStatus');
        var computed = sha256Pure(utf8Encode(input.value || ''));
        if (computed === OWNER_HASH) {
            unlocked = true;
            document.getElementById('drmRoot').classList.remove('drm-locked');
            status.textContent = 'Desbloqueado por propietario autorizado';
            input.value = '';
        } else {
            status.textContent = 'Clave incorrecta; protección DRM activa';
        }
    });
})();
</script>
</body>
</html>
HTML;
    }

    /**
     * Genera PDF protegido con DRM:
     * - Si Chromium Headless y QPDF están disponibles: render 300 DPI + cifrado QPDF AES-256.
     * - Fallback determinístico Windows: DomPDF con `setEncryption('', $ownerPassword, ['print'])`.
     *
     * @param array<string, mixed> $plantilla
     * @param array<string, mixed> $datos
     * @return array{bytes: string, sha256: string, engine: string}
     */
    public function renderizarPdfProtegido(
        array $plantilla,
        array $datos,
        string $ownerPassword,
        bool $modoSandbox = false,
    ): array {
        $html = $this->renderizarHtmlDocumento($plantilla, $datos, $modoSandbox);
        $chromeBin = $this->resolverBinarioChrome();
        $qpdfBin = $this->drmService->resolverBinarioQpdf();
        $vectorizar = (bool) config('reconocimientos.drm.vectorizar', false);
        $chromeTimeout = max(15, (int) config('reconocimientos.drm.timeout_chrome_segundos', 45));

        if ($chromeBin !== null && $qpdfBin !== null) {
            $tmpBase = storage_path('app/private/tmp_recon_' . Str::uuid());
            $htmlFile = $tmpBase . '.html';
            $rawPdf = $tmpBase . '_raw.pdf';
            $vecPdf = $tmpBase . '_vec.pdf';
            $encPdf = $tmpBase . '_enc.pdf';

            @mkdir(dirname($htmlFile), 0775, true);
            file_put_contents($htmlFile, $html);

            try {
                $proc = new Process([
                    $chromeBin,
                    '--headless=new',
                    '--disable-gpu',
                    '--no-sandbox',
                    '--print-to-pdf-no-header',
                    '--print-to-pdf=' . $rawPdf,
                    'file:///' . str_replace('\\', '/', $htmlFile),
                ]);
                $proc->setTimeout($chromeTimeout);
                $proc->run();

                if ($proc->isSuccessful() && is_file($rawPdf)) {
                    $pdfParaCifrar = $rawPdf;
                    $engine = 'chromium_qpdf_aes256';

                    if ($vectorizar && $this->drmService->resolverBinarioGs() !== null) {
                        $gsRes = $this->drmService->vectorizarPdfConGs($rawPdf, $vecPdf);
                        if ($gsRes['ok'] && is_file($vecPdf)) {
                            $pdfParaCifrar = $vecPdf;
                            $engine = 'chromium_gs_qpdf_aes256';
                        }
                    }

                    $qpdfRes = $this->drmService->cifrarPdfConQpdf($pdfParaCifrar, $encPdf, $ownerPassword);
                    if ($qpdfRes['ok'] && is_file($encPdf)) {
                        $bytes = (string) file_get_contents($encPdf);

                        return [
                            'bytes' => $bytes,
                            'sha256' => hash('sha256', $bytes),
                            'engine' => $engine,
                        ];
                    }
                }
            } finally {
                @unlink($htmlFile);
                @unlink($rawPdf);
                @unlink($vecPdf);
                @unlink($encPdf);
            }
        }

        // Renderizado DomPDF con dimensiones exactas en puntos (evita saltos a hoja 2 en OFICIO/CARTA)
        $dim = $this->resolverDimensiones($plantilla);
        $wPt = round($dim['ancho_mm'] * 72.0 / 25.4, 2);
        $hPt = round($dim['alto_mm'] * 72.0 / 25.4, 2);
        $pdf = Pdf::loadHTML($html)
            ->setPaper([0, 0, $wPt, $hPt], 'portrait')
            ->setOption('isRemoteEnabled', false)
            ->setOption('isHtml5ParserEnabled', true);

        $dompdf = $pdf->getDomPDF();
        $dompdf->render();

        if ($qpdfBin !== null) {
            $tmpBase = storage_path('app/private/tmp_recon_dompdf_' . Str::uuid());
            $rawPdf = $tmpBase . '_raw.pdf';
            $vecPdf = $tmpBase . '_vec.pdf';
            $encPdf = $tmpBase . '_enc.pdf';

            @mkdir(dirname($rawPdf), 0775, true);
            file_put_contents($rawPdf, (string) $dompdf->output());

            try {
                $pdfParaCifrar = $rawPdf;
                $engine = 'dompdf_qpdf_aes256';

                if ($vectorizar && $this->drmService->resolverBinarioGs() !== null) {
                    $gsRes = $this->drmService->vectorizarPdfConGs($rawPdf, $vecPdf);
                    if ($gsRes['ok'] && is_file($vecPdf)) {
                        $pdfParaCifrar = $vecPdf;
                        $engine = 'dompdf_gs_qpdf_aes256';
                    }
                }

                $qpdfRes = $this->drmService->cifrarPdfConQpdf($pdfParaCifrar, $encPdf, $ownerPassword);
                if ($qpdfRes['ok'] && is_file($encPdf)) {
                    $bytes = (string) file_get_contents($encPdf);

                    return [
                        'bytes' => $bytes,
                        'sha256' => hash('sha256', $bytes),
                        'engine' => $engine,
                    ];
                }
            } finally {
                @unlink($rawPdf);
                @unlink($vecPdf);
                @unlink($encPdf);
            }
        }

        // Fallback determinístico DomPDF con protección DRM (abrir libre, solo imprimir) únicamente si QPDF no existe
        $canvas = $dompdf->getCanvas();
        if (method_exists($canvas, 'get_cpdf')) {
            $cpdf = $canvas->get_cpdf();
            if (is_object($cpdf) && method_exists($cpdf, 'setEncryption')) {
                $cpdf->setEncryption('', $ownerPassword, ['print']);
            }
        }

        $bytes = (string) $dompdf->output();

        return [
            'bytes' => $bytes,
            'sha256' => hash('sha256', $bytes),
            'engine' => 'dompdf_fallback',
        ];
    }

    /**
     * @param array<string, mixed> $el
     * @param array<string, mixed> $datos
     */
    private function renderizarElemento(array $el, array $datos): string
    {
        if (! empty($el['hidden'])) {
            return '';
        }

        $type = strtolower((string) ($el['type'] ?? 'text_block'));
        $x = (float) ($el['x_mm'] ?? $el['x'] ?? 15);
        $y = (float) ($el['y_mm'] ?? $el['y'] ?? 15);
        $w = (float) ($el['w_mm'] ?? $el['w'] ?? $el['width'] ?? 80);
        $h = (float) ($el['h_mm'] ?? $el['h'] ?? $el['height'] ?? 20);
        $z = (int) ($el['z_index'] ?? $el['zIndex'] ?? 10);
        $opacity = isset($el['opacity']) ? max(0.05, min(1.0, (float) $el['opacity'])) : 1.0;
        $extraBox = '';
        if (! empty($el['bgColor']) && $type !== 'button') {
            $bgHex = $this->sanitizarHex((string) $el['bgColor'], '#FFFFFF');
            $extraBox .= "background:{$bgHex};";
        }
        $bStyle = strtolower((string) ($el['boxBorderStyle'] ?? 'none'));
        if ($bStyle !== 'none') {
            $bHex = $this->sanitizarHex((string) ($el['boxBorderColor'] ?? '#11244D'), '#11244D');
            $bCss = match ($bStyle) {
                'thick' => "0.7mm solid {$bHex}",
                'dashed' => "0.35mm dashed {$bHex}",
                default => "0.3mm solid {$bHex}",
            };
            $extraBox .= "border:{$bCss};";
        }

        $posStyle = "position:absolute;left:{$x}mm;top:{$y}mm;width:{$w}mm;min-height:{$h}mm;z-index:{$z};opacity:{$opacity};{$extraBox}";

        if ($type === 'data_grid') {
            return $this->renderizarDataGrid($el, $datos, $posStyle);
        }

        if ($type === 'chart_block' || $type === 'riasec') {
            return $this->renderizarGraficoSvg($el, $datos, $posStyle, $w, $h);
        }

        if ($type === 'table_block' || $type === 'table') {
            return $this->renderizarTabla($el, $datos, $posStyle);
        }

        if ($type === 'field') {
            return $this->renderizarCampoDinamico($el, $datos, $posStyle);
        }

        if ($type === 'line') {
            $color = $this->sanitizarHex((string) ($el['color'] ?? '#11244D'), '#11244D');
            return "<div style=\"{$posStyle}height:{$h}mm;display:flex;align-items:center;\"><div style=\"width:100%;height:0.7mm;background:{$color};border-radius:1mm;\"></div></div>";
        }

        if ($type === 'button') {
            $txt = e($this->hydrator->hidratarTextoPlano((string) ($el['text'] ?? 'Abrir Enlace'), $datos));
            $bg = $this->sanitizarHex((string) ($el['bgColor'] ?? '#0F766E'), '#0F766E');
            $fg = $this->sanitizarHex((string) ($el['textColor'] ?? '#FFFFFF'), '#FFFFFF');
            return "<div style=\"{$posStyle}height:{$h}mm;display:flex;align-items:center;justify-content:center;background:{$bg};color:{$fg};border-radius:2mm;font-weight:700;font-size:9.5pt;\">{$txt}</div>";
        }

        if ($type === 'image' || $type === 'logo') {
            $src = '';
            if ($type === 'logo' && ! empty($el['logoCode'])) {
                $src = $this->resolverLogoActivoPorCodigo((string) $el['logoCode']);
            }
            if ($src === '') {
                $src = trim((string) ($el['src'] ?? ''));
            }
            $fitRaw = (string) ($el['fit'] ?? 'contain');
            $fit = in_array($fitRaw, ['cover', 'contain'], true) ? $fitRaw : 'contain';
            if ($src !== '') {
                $srcRender = $this->normalizarSrcImagenParaRender($src);
                if ($srcRender !== '') {
                    $srcSafe = e($srcRender);
                    return "<div style=\"{$posStyle}height:{$h}mm;overflow:hidden;\"><img src=\"{$srcSafe}\" alt=\"Recurso visual\" style=\"width:100%;height:100%;object-fit:{$fit};\" /></div>";
                }
            }
            return "<div style=\"{$posStyle}height:{$h}mm;border:0.3mm solid #11244D;display:flex;align-items:center;justify-content:center;font-size:8pt;font-weight:700;color:#11244D;\">ITNN · RETO IGUANA</div>";
        }

        if ($type === 'qr_block' || $type === 'qr') {
            $urlQr = trim($this->hydrator->hidratarTextoPlano('{{registro.url_verificacion_qr}}', $datos));
            if ($urlQr === '' || str_contains($urlQr, '{{')) {
                $codQr = trim($this->hydrator->hidratarTextoPlano('{{registro.codigo_corto_qr}}', $datos)) ?: 'ITNN-2027';
                $urlQr = url('/verificar-documento/' . urlencode($codQr));
            }
            $qrPngUri = trim((string) ($datos['registro']['qr_png_base64'] ?? ''));
            $qrVisualHtml = $qrPngUri !== ''
                ? '<img src="' . e($qrPngUri) . '" alt="QR Validación Oficial" style="width:100%;height:auto;max-height:100%;object-fit:contain;display:block;" />'
                : app(CodigoQrService::class)->generarSvg($urlQr, '#11244D', 2);
            $caption = trim((string) ($el['caption'] ?? ''));
            $captionHtml = $caption !== ''
                ? '<div style="font-size:6.2pt;font-weight:700;letter-spacing:0.4px;text-transform:uppercase;color:#334155;text-align:center;margin-top:1.2mm;">' . e($caption) . '</div>'
                : '';
            $urlCaption = ! empty($el['showUrl'])
                ? '<div style="font-size:5.5pt;color:#334155;text-align:center;word-break:break-all;margin-top:0.5mm;">' . e($urlQr) . '</div>'
                : '';
            return "<div style=\"{$posStyle}text-align:center;\"><div style=\"background:#FFFFFF;border:0.3mm solid #CBD5E1;border-radius:1.5mm;padding:1.2mm;display:inline-block;width:{$w}mm;height:{$w}mm;\">{$qrVisualHtml}</div>{$captionHtml}{$urlCaption}</div>";
        }

        if ($type === 'pagination') {
            $style = is_array($el['style'] ?? null) ? $el['style'] : [];
            $fmt = (string) ($el['format'] ?? 'long');
            $pAct = (string) ($datos['documento']['pagina_actual'] ?? '1');
            $pTot = (string) ($datos['documento']['total_paginas'] ?? '1');
            $textoPag = match ($fmt) {
                'short' => "{$pAct} / {$pTot}",
                'sheet' => "Hoja {$pAct} de {$pTot}",
                default => "Página {$pAct} de {$pTot}",
            };
            $align = in_array((string) ($style['align'] ?? 'right'), ['left', 'center', 'right'], true) ? (string) ($style['align'] ?? 'right') : 'right';
            $color = $this->sanitizarHex((string) ($style['color'] ?? '#475569'), '#475569');
            $fontSize = max(7.0, min(18.0, (float) ($style['fontSize'] ?? 8.5)));
            $weight = ! empty($style['bold']) ? '700' : '600';
            return "<div style=\"{$posStyle}text-align:{$align};color:{$color};font-size:{$fontSize}pt;font-weight:{$weight};\">" . e($textoPag) . '</div>';
        }

        if ($type === 'signature_block' || $type === 'signature') {
            $rawNombre = trim((string) ($el['signerName'] ?? $el['nombre'] ?? ''));
            $rawCargo = trim((string) ($el['signerRole'] ?? $el['cargo'] ?? ''));
            $rawSubtitulo = trim((string) ($el['signerSubtitle'] ?? 'Tecnológico Nacional de México · Campus Norte de Nayarit'));
            $dirReal = trim((string) ($datos['institucion']['director_nombre'] ?? ''));
            $cargoReal = trim((string) ($datos['institucion']['director_cargo'] ?? ''));
            $esGenerico = $rawNombre === '' || stripos($rawNombre, 'Dirección General del ITNN') !== false || str_contains($rawNombre, '{{');
            $nombreTxt = $esGenerico && $dirReal !== ''
                ? $dirReal
                : $this->hydrator->hidratarTextoPlano($rawNombre !== '' ? $rawNombre : ($dirReal ?: 'Dirección ITNN'), $datos);
            $cargoTxt = ($rawCargo === '' || str_contains($rawCargo, '{{') || ($esGenerico && $cargoReal !== ''))
                ? ($cargoReal !== '' ? $cargoReal : $this->hydrator->hidratarTextoPlano($rawCargo ?: 'Director(a) del ITNN', $datos))
                : $this->hydrator->hidratarTextoPlano($rawCargo, $datos);
            $firmaSrc = trim((string) ($datos['institucion']['director_firma_base64'] ?? ''));
            if ($firmaSrc === '' && ! empty($el['firma_src'])) {
                $firmaSrc = $this->normalizarSrcImagenParaRender((string) $el['firma_src']);
            }
            $firmaImgHtml = $firmaSrc !== ''
                ? '<div style="height:15mm;margin-bottom:1mm;text-align:center;"><img src="' . e($firmaSrc) . '" alt="Firma" style="max-height:15mm;max-width:48mm;object-fit:contain;mix-blend-mode:multiply;" /></div>'
                : '<div style="height:11mm;"></div>';
            $nombre = e($nombreTxt);
            $cargo = e($cargoTxt);
            $subtituloHtml = $rawSubtitulo !== ''
                ? '<div style="font-size:6.8pt;color:#64748B;margin-top:0.5mm;">' . e($this->hydrator->hidratarTextoPlano($rawSubtitulo, $datos)) . '</div>'
                : '';
            return "<div style=\"{$posStyle}text-align:center;\">{$firmaImgHtml}<div style=\"font-size:8.6pt;font-weight:800;text-transform:uppercase;color:#0D1B33;\">{$nombre}</div><div style=\"font-size:7.3pt;font-weight:700;text-transform:uppercase;color:#334155;margin-top:0.4mm;\">{$cargo}</div>{$subtituloHtml}</div>";
        }

        if ($type === 'shape_block' || $type === 'shape') {
            $fill = $this->sanitizarHex((string) ($el['fill'] ?? '#FACC15'), '#FACC15');
            $radius = max(0.0, min(20.0, (float) ($el['borderRadiusMm'] ?? 0)));
            return "<div style=\"{$posStyle}height:{$h}mm;background:{$fill};border-radius:{$radius}mm;\"></div>";
        }

        $style = is_array($el['style'] ?? null) ? $el['style'] : [];
        $contenido = (string) ($el['html'] ?? $el['content'] ?? $el['text'] ?? '');
        $hidratado = $this->hydrator->hidratarHtml(str_contains($contenido, '<') ? $contenido : nl2br(e($contenido)), $datos);
        $align = in_array((string) ($style['align'] ?? $el['align'] ?? 'left'), ['left', 'center', 'right', 'justify'], true)
            ? (string) ($style['align'] ?? $el['align'] ?? 'left')
            : 'left';
        $color = $this->sanitizarHex((string) ($style['color'] ?? '#1E293B'), '#1E293B');
        $fontSize = max(6.0, min(42.0, (float) ($style['fontSize'] ?? 11.0)));
        $weight = ! empty($style['bold']) ? '700' : '400';
        if (isset($style['fontWeight']) && in_array((string) $style['fontWeight'], ['400', '500', '600', '700', '800', '900'], true)) {
            $weight = (string) $style['fontWeight'];
        }
        $italic = ! empty($style['italic']) ? 'italic' : 'normal';
        $family = $this->sanitizarFuente((string) ($style['fontFamily'] ?? 'Montserrat, DejaVu Sans, sans-serif'));
        $letterSpacing = isset($style['letterSpacing']) ? max(0.0, min(8.0, (float) $style['letterSpacing'])) . 'px' : 'normal';
        $textTransform = in_array((string) ($style['textTransform'] ?? 'none'), ['none', 'uppercase', 'lowercase', 'capitalize'], true)
            ? (string) ($style['textTransform'] ?? 'none')
            : 'none';
        $lineHeight = isset($style['lineHeight']) ? max(1.0, min(2.2, (float) $style['lineHeight'])) : 1.32;
        $paddingMm = isset($el['paddingMm']) ? max(0.0, min(10.0, (float) $el['paddingMm'])) : 0.0;
        $radiusMm = isset($el['borderRadiusMm']) ? max(0.0, min(10.0, (float) $el['borderRadiusMm'])) : 0.0;
        $extraTxtCss = ($paddingMm > 0 ? "padding:{$paddingMm}mm;" : '')
            . ($radiusMm > 0 ? "border-radius:{$radiusMm}mm;" : '');

        return "<div style=\"{$posStyle}{$extraTxtCss}text-align:{$align};color:{$color};font-size:{$fontSize}pt;font-weight:{$weight};font-style:{$italic};font-family:{$family};letter-spacing:{$letterSpacing};text-transform:{$textTransform};line-height:{$lineHeight};overflow:hidden;\">{$hidratado}</div>";
    }

    /**
     * Renderiza un bloque `field` con etiqueta opcional, disposición y control de ajuste.
     *
     * @param array<string, mixed> $el
     * @param array<string, mixed> $datos
     */
    private function renderizarCampoDinamico(array $el, array $datos, string $posStyle): string
    {
        $style = is_array($el['style'] ?? null) ? $el['style'] : [];
        $tokenRaw = trim((string) ($el['token'] ?? ''));
        if ($tokenRaw === '' && ! empty($el['text'])) {
            $textoRaw = (string) $el['text'];
            if (preg_match('/\{\{([^}]+)\}\}/', $textoRaw, $mTok) === 1) {
                $valor = e($this->hydrator->hidratarTextoPlano($textoRaw, $datos));
                $token = trim($mTok[1]);
            } else {
                $valor = e($textoRaw);
                $token = '';
            }
        } else {
            $token = trim($tokenRaw !== '' ? $tokenRaw : 'destinatario.nombre_completo', '{} ');
            $valor = e($this->hydrator->hidratarTextoPlano('{{' . $token . '}}', $datos));
        }
        $align = in_array((string) ($style['align'] ?? 'left'), ['left', 'center', 'right'], true) ? (string) $style['align'] : 'left';
        $color = $this->sanitizarHex((string) ($style['color'] ?? '#11244D'), '#11244D');
        $fontSize = max(7.0, min(32.0, (float) ($style['fontSize'] ?? 10.5)));
        $weight = ! empty($style['bold']) ? '700' : '400';

        $labelHtml = '';
        if (! empty($el['showLabel']) && ! empty($el['labelText'])) {
            $lblColor = $this->sanitizarHex((string) ($el['labelColor'] ?? '#0F766E'), '#0F766E');
            $lblWeight = ! empty($el['labelBold']) ? '700' : '400';
            $lblDisplay = ($el['layout'] ?? 'inline') === 'stacked' ? 'block' : 'inline';
            $labelHtml = '<span style="color:' . $lblColor . ';font-weight:' . $lblWeight . ';display:' . $lblDisplay . ';margin-right:1.5mm;">' . e((string) $el['labelText']) . '</span>';
        }

        $fitMode = (string) ($el['fitMode'] ?? 'auto');
        $overflowCss = $fitMode === 'ellipsis' ? 'white-space:nowrap;overflow:hidden;text-overflow:ellipsis;' : 'overflow:hidden;';

        return "<div style=\"{$posStyle}text-align:{$align};color:{$color};font-size:{$fontSize}pt;font-weight:{$weight};{$overflowCss}\">{$labelHtml}<span>{$valor}</span></div>";
    }

    /**
     * Renderiza `data_grid` conectado a `PlantillaDatosOrigenService`, respetando columnas
     * visibles, orden, encabezados personalizados, alineación, bordes y franjeado cebra.
     *
     * @param array<string, mixed> $el
     * @param array<string, mixed> $datos
     */
    private function renderizarDataGrid(array $el, array $datos, string $posStyle): string
    {
        $service = $this->origenesService ?? app(PlantillaDatosOrigenService::class);
        $sourceCode = strtoupper((string) ($el['source_code'] ?? 'RESULTADOS_EJE'));
        $filas = $service->resolverFilas($sourceCode, $datos, 'real');

        $cols = is_array($el['columns'] ?? null) ? $el['columns'] : [];
        $colsVisibles = array_values(array_filter(
            $cols,
            static fn ($c): bool => is_array($c) && ($c['visible'] ?? true) === true
        ));

        if (count($colsVisibles) === 0 && count($filas) > 0) {
            foreach (array_keys($filas[0]) as $k) {
                $colsVisibles[] = ['key' => (string) $k, 'label' => ucfirst((string) $k), 'align' => 'left', 'visible' => true];
            }
        }

        $headerBg = $this->sanitizarHex((string) ($el['headerBg'] ?? '#11244D'), '#11244D');
        $headerColor = $this->sanitizarHex((string) ($el['headerColor'] ?? '#FFFFFF'), '#FFFFFF');
        $borderStyle = strtolower((string) ($el['borderStyle'] ?? 'horizontal'));
        $zebra = (bool) ($el['zebra'] ?? true);
        $titulo = trim((string) ($el['title'] ?? ''));

        $tdBorder = match ($borderStyle) {
            'none', 'borderless' => 'border:none;',
            'full' => 'border:0.25mm solid #CBD5E1;',
            default => 'border-bottom:0.25mm solid #E2E8F0;border-left:none;border-right:none;border-top:none;',
        };

        $ths = '';
        foreach ($colsVisibles as $col) {
            $align = in_array((string) ($col['align'] ?? 'left'), ['left', 'center', 'right'], true) ? (string) $col['align'] : 'left';
            $lbl = e((string) ($col['label'] ?? $col['key'] ?? ''));
            $ths .= "<th style=\"background:{$headerBg};color:{$headerColor};text-align:{$align};padding:1.8mm 2mm;font-size:8.5pt;font-weight:700;\">{$lbl}</th>";
        }

        $trs = '';
        foreach ($filas as $idx => $fila) {
            $rowBg = ($zebra && $idx % 2 === 1) ? 'background:#F8FAFC;' : 'background:#FFFFFF;';
            $trs .= "<tr style=\"{$rowBg}\">";
            foreach ($colsVisibles as $col) {
                $key = (string) ($col['key'] ?? '');
                $align = in_array((string) ($col['align'] ?? 'left'), ['left', 'center', 'right'], true) ? (string) $col['align'] : 'left';
                $val = e((string) ($fila[$key] ?? '—'));
                $trs .= "<td style=\"{$tdBorder}text-align:{$align};padding:1.5mm 2mm;font-size:8.5pt;color:#1E293B;\">{$val}</td>";
            }
            $trs .= '</tr>';
        }

        $titleHtml = $titulo !== ''
            ? '<div style="font-size:9.5pt;font-weight:700;color:#11244D;margin-bottom:1.5mm;">' . e($titulo) . '</div>'
            : '';

        return "<div style=\"{$posStyle}\">{$titleHtml}<table class=\"doc-table\" style=\"width:100%;border-collapse:collapse;\"><thead><tr>{$ths}</tr></thead><tbody>{$trs}</tbody></table></div>";
    }

    /**
     * Renderiza `chart_block` como SVG vectorial nítido (300 DPI / Chromium / DomPDF) para los
     * 5 tipos seleccionables: BARRAS_H, BARRAS_V, RADAR, DONA y PROGRESO.
     *
     * @param array<string, mixed> $el
     * @param array<string, mixed> $datos
     */
    private function renderizarGraficoSvg(array $el, array $datos, string $posStyle, float $wMm, float $hMm): string
    {
        $service = $this->origenesService ?? app(PlantillaDatosOrigenService::class);
        $sourceCode = strtoupper((string) ($el['source_code'] ?? 'PERFIL_RIASEC'));
        $chartType = strtoupper((string) ($el['chart_type'] ?? 'BARRAS_H'));
        $titulo = trim((string) ($el['title'] ?? 'Gráfico Institucional'));
        $primary = $this->sanitizarHex((string) ($el['primaryColor'] ?? '#0F766E'), '#0F766E');
        $accent = $this->sanitizarHex((string) ($el['accentColor'] ?? '#11244D'), '#11244D');

        $filas = $service->resolverFilas($sourceCode, $datos, 'real');
        $series = $service->extraerSeriesGrafico($sourceCode, $filas);
        if (count($series) === 0) {
            $series = [['label' => 'Sin datos', 'value' => 0.0]];
        }

        $paleta = [$primary, $accent, '#F5AE06', '#458D1E', '#1B396A', '#9D2449'];
        $svgW = 460;
        $svgH = 190;
        $svgBody = '';

        if ($chartType === 'BARRAS_V') {
            $n = count($series);
            $slotW = ($svgW - 40) / max(1, $n);
            $barW = min(38, $slotW * 0.58);
            foreach ($series as $i => $item) {
                $bh = ($item['value'] / 100.0) * 120.0;
                $bx = 24 + $i * $slotW + ($slotW - $barW) / 2;
                $by = 148 - $bh;
                $col = $paleta[$i % count($paleta)];
                $lbl = e(mb_substr($item['label'], 0, 14));
                $valTxt = round($item['value']);
                $svgBody .= "<rect x=\"{$bx}\" y=\"{$by}\" width=\"{$barW}\" height=\"{$bh}\" rx=\"4\" fill=\"{$col}\" />";
                $svgBody .= '<text x="' . ($bx + $barW / 2) . '" y="' . ($by - 5) . '" text-anchor="middle" font-size="10" font-weight="700" fill="#11244D">' . $valTxt . '</text>';
                $svgBody .= '<text x="' . ($bx + $barW / 2) . '" y="166" text-anchor="middle" font-size="9" fill="#475569">' . $lbl . '</text>';
            }
        } elseif ($chartType === 'RADAR') {
            $cx = 160;
            $cy = 96;
            $rad = 68;
            $n = max(3, count($series));
            foreach ([0.33, 0.66, 1.0] as $rFact) {
                $ring = [];
                for ($i = 0; $i < $n; $i++) {
                    $ang = (-M_PI / 2) + (2 * M_PI * $i / $n);
                    $ring[] = round($cx + $rad * $rFact * cos($ang), 1) . ',' . round($cy + $rad * $rFact * sin($ang), 1);
                }
                $svgBody .= '<polygon points="' . implode(' ', $ring) . '" fill="none" stroke="#CBD5E1" stroke-width="1" />';
            }
            $pts = [];
            foreach ($series as $i => $item) {
                $ang = (-M_PI / 2) + (2 * M_PI * $i / $n);
                $r = $rad * ($item['value'] / 100.0);
                $pts[] = round($cx + $r * cos($ang), 1) . ',' . round($cy + $r * sin($ang), 1);
                $lx = round($cx + ($rad + 14) * cos($ang), 1);
                $ly = round($cy + ($rad + 14) * sin($ang), 1);
                $svgBody .= '<text x="' . $lx . '" y="' . $ly . '" text-anchor="middle" font-size="8.5" font-weight="600" fill="#11244D">' . e(mb_substr($item['label'], 0, 12)) . '</text>';
            }
            $svgBody .= '<polygon points="' . implode(' ', $pts) . '" fill="' . $primary . '" fill-opacity="0.28" stroke="' . $primary . '" stroke-width="2" />';
        } elseif ($chartType === 'DONA') {
            $cx = 105;
            $cy = 96;
            $r = 56;
            $circ = 2 * M_PI * $r;
            $total = max(1.0, array_sum(array_column($series, 'value')));
            $offset = 0.0;
            foreach ($series as $i => $item) {
                $frac = $item['value'] / $total;
                $dash = $frac * $circ;
                $col = $paleta[$i % count($paleta)];
                $svgBody .= '<circle cx="' . $cx . '" cy="' . $cy . '" r="' . $r . '" fill="none" stroke="' . $col . '" stroke-width="24" stroke-dasharray="' . round($dash, 2) . ' ' . round($circ, 2) . '" stroke-dashoffset="' . round(-$offset, 2) . '" transform="rotate(-90 ' . $cx . ' ' . $cy . ')" />';
                $offset += $dash;
                $ly = 32 + $i * 22;
                $svgBody .= "<rect x=\"210\" y=\"" . ($ly - 9) . "\" width=\"10\" height=\"10\" rx=\"2\" fill=\"{$col}\" />";
                $svgBody .= '<text x="226" y="' . $ly . '" font-size="10" fill="#1E293B">' . e(mb_substr($item['label'], 0, 26)) . ' (' . round($item['value']) . ')</text>';
            }
        } elseif ($chartType === 'PROGRESO') {
            foreach ($series as $i => $item) {
                $y = 18 + $i * 28;
                $barW = ($item['value'] / 100.0) * 260.0;
                $col = $paleta[$i % count($paleta)];
                $svgBody .= '<text x="10" y="' . ($y + 10) . '" font-size="9.5" font-weight="600" fill="#1E293B">' . e(mb_substr($item['label'], 0, 24)) . '</text>';
                $svgBody .= '<rect x="155" y="' . $y . '" width="260" height="12" rx="6" fill="#E2E8F0" />';
                $svgBody .= '<rect x="155" y="' . $y . '" width="' . round($barW, 1) . '" height="12" rx="6" fill="' . $col . '" />';
                $svgBody .= '<text x="424" y="' . ($y + 10) . '" font-size="9.5" font-weight="700" fill="#11244D">' . round($item['value']) . '%</text>';
            }
        } else {
            // BARRAS_H por defecto
            foreach ($series as $i => $item) {
                $y = 16 + $i * 28;
                $barW = ($item['value'] / 100.0) * 250.0;
                $col = $paleta[$i % count($paleta)];
                $svgBody .= '<text x="8" y="' . ($y + 11) . '" font-size="9.5" fill="#1E293B">' . e(mb_substr($item['label'], 0, 24)) . '</text>';
                $svgBody .= '<rect x="160" y="' . $y . '" width="250" height="15" rx="4" fill="#F1F5F9" />';
                $svgBody .= '<rect x="160" y="' . $y . '" width="' . round($barW, 1) . '" height="15" rx="4" fill="' . $col . '" />';
                $svgBody .= '<text x="418" y="' . ($y + 11) . '" font-size="9.5" font-weight="700" fill="#11244D">' . round($item['value']) . '</text>';
            }
        }

        $titleHtml = $titulo !== ''
            ? '<div style="font-size:9.5pt;font-weight:700;color:#11244D;margin-bottom:1.5mm;border-bottom:0.25mm solid #E2E8F0;padding-bottom:1mm;">' . e($titulo) . '</div>'
            : '';

        return "<div style=\"{$posStyle}background:#FFFFFF;border:0.3mm solid #E2E8F0;border-radius:2mm;padding:2.5mm;\">{$titleHtml}<svg viewBox=\"0 0 {$svgW} {$svgH}\" width=\"100%\" height=\"auto\" xmlns=\"http://www.w3.org/2000/svg\">{$svgBody}</svg></div>";
    }

    /**
     * Renderiza `table_block` con soporte completo de bordes `none`, `solid`, `dashed`, `dotted`, `double`.
     *
     * @param array<string, mixed> $el
     * @param array<string, mixed> $datos
     */
    private function renderizarTabla(array $el, array $datos, string $posStyle): string
    {
        $borderMode = strtolower((string) ($el['border_mode'] ?? 'all'));
        $borderStyle = strtolower((string) ($el['border_style'] ?? 'solid'));
        if (! in_array($borderStyle, ['none', 'solid', 'dashed', 'dotted', 'double'], true)) {
            $borderStyle = 'solid';
        }
        $borderWidth = max(0.0, min(3.0, (float) ($el['border_width_mm'] ?? 0.35)));
        $outerColor = $this->sanitizarHex((string) ($el['border_color_outer'] ?? '#1B396A'), '#1B396A');
        $innerColor = $this->sanitizarHex((string) ($el['border_color_inner'] ?? '#94A3B8'), '#94A3B8');
        $cellPadding = max(0.0, min(10.0, (float) ($el['cell_padding_mm'] ?? 2.0)));

        $esSinBordes = $borderMode === 'none' || $borderStyle === 'none' || $borderWidth <= 0.0;
        $tableBorder = ($esSinBordes || $borderMode === 'inner' || $borderMode === 'horizontal')
            ? 'border:none;'
            : "border:{$borderWidth}mm {$borderStyle} {$outerColor};";

        $cellBorder = match (true) {
            $esSinBordes || $borderMode === 'outer' => 'border:none;',
            $borderMode === 'horizontal' => "border-top:{$borderWidth}mm {$borderStyle} {$innerColor};border-bottom:{$borderWidth}mm {$borderStyle} {$innerColor};border-left:none;border-right:none;",
            default => "border:{$borderWidth}mm {$borderStyle} {$innerColor};",
        };

        $rows = is_array($el['rows'] ?? null) ? $el['rows'] : [];
        $rowsHtml = '';
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }
            $cells = is_array($row['cells'] ?? null) ? $row['cells'] : $row;
            $rowsHtml .= '<tr>';
            foreach ($cells as $cell) {
                $cellArr = is_array($cell) ? $cell : ['type' => 'rich_text', 'html' => (string) $cell];
                $cellType = strtolower((string) ($cellArr['type'] ?? 'rich_text'));
                if ($cellType === 'qr') {
                    $qrTxt = e($this->hydrator->hidratarTextoPlano('{{registro.codigo_corto_qr}}', $datos));
                    $inner = "<div style=\"text-align:center;font-size:7pt;color:#1B396A;\">QR {$qrTxt}</div>";
                } elseif ($cellType === 'logo') {
                    $alt = e((string) ($cellArr['label'] ?? 'Logo Institucional'));
                    $inner = "<div style=\"text-align:center;font-size:7.5pt;font-weight:700;color:#1B396A;\">{$alt}</div>";
                } else {
                    $inner = $this->hydrator->hidratarHtml((string) ($cellArr['html'] ?? $cellArr['text'] ?? ''), $datos);
                }
                $rowsHtml .= "<td style=\"{$cellBorder}padding:{$cellPadding}mm;\">{$inner}</td>";
            }
            $rowsHtml .= '</tr>';
        }

        return "<div style=\"{$posStyle}\"><table class=\"doc-table\" style=\"{$tableBorder}\">{$rowsHtml}</table></div>";
    }

    public function resolverBinarioChrome(): ?string
    {
        $configurado = trim((string) config('reconocimientos.binarios.chrome', ''));
        if ($configurado !== '' && is_file($configurado)) {
            return $configurado;
        }

        $candidatos = [
            'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
            'C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe',
            'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe',
            '/usr/bin/chromium',
            '/usr/bin/chromium-browser',
            '/usr/bin/google-chrome',
        ];

        foreach ($candidatos as $ruta) {
            if (is_file($ruta)) {
                return $ruta;
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    private function decodificarJson(mixed $valor): array
    {
        if (is_array($valor)) {
            return $valor;
        }
        if (is_string($valor) && trim($valor) !== '') {
            $decoded = json_decode($valor, true);
            return is_array($decoded) ? $decoded : [];
        }

        return [];
    }

    private function sanitizarHex(string $hex, string $default): string
    {
        return preg_match('/^#[0-9a-fA-F]{6}$/', trim($hex)) === 1 ? strtoupper(trim($hex)) : $default;
    }

    private function sanitizarFuente(string $fuente): string
    {
        return preg_match('/^[a-zA-Z0-9\s,\'"-]{1,120}$/', $fuente) === 1 ? $fuente : 'Montserrat, DejaVu Sans, sans-serif';
    }

    /**
     * @param array<string, mixed> $plantilla
     */
    private function escaparTitulo(array $plantilla): string
    {
        return e((string) ($plantilla['titulo'] ?? 'Reconocimiento Oficial ITNN'));
    }

    /**
     * Resuelve la ruta pública de un logo institucional activo a partir de su código (SPEC-012).
     */
    private function resolverLogoActivoPorCodigo(string $logoCode): string
    {
        static $cache = [];
        $code = strtoupper(trim($logoCode));
        if ($code === '') {
            return '';
        }
        if (array_key_exists($code, $cache)) {
            return $cache[$code];
        }

        try {
            $ruta = \Illuminate\Support\Facades\DB::table('vw_institucional_recursos_graficos')
                ->where('codigo_tipo_recurso', $code)
                ->where('es_activo', 1)
                ->orderByDesc('version')
                ->value('ruta_archivo');

            if (is_string($ruta) && trim($ruta) !== '') {
                $limpia = ltrim(trim($ruta), '/');
                return $cache[$code] = str_starts_with($limpia, 'http://') || str_starts_with($limpia, 'https://')
                    ? $limpia
                    : '/' . $limpia;
            }
        } catch (\Throwable) {
            // Fallback seguro si no existe recurso activo
        }

        return $cache[$code] = '';
    }

    /**
     * Renderiza capas globales de hoja (`page_config`: fondo, encabezado, pie de página y marca de agua · SPEC-016).
     *
     * @param array<string, mixed> $cfg
     */
    private function construirCapasPaginaHtml(array $cfg): string
    {
        $html = '';

        $bgImg = trim((string) ($cfg['background_image'] ?? ''));
        if ($bgImg !== '') {
            $bgRender = $this->normalizarSrcImagenParaRender($bgImg);
            if ($bgRender !== '') {
                $bgFit = in_array((string) ($cfg['background_fit'] ?? 'cover'), ['cover', 'contain', 'fill'], true) ? (string) $cfg['background_fit'] : 'cover';
                $bgOp = max(0.05, min(1.0, (float) ($cfg['background_opacity'] ?? 1.0)));
                $html .= '<img src="' . e($bgRender) . '" alt="" aria-hidden="true" style="position:absolute;top:0;left:0;width:100%;height:100%;object-fit:' . $bgFit . ';opacity:' . $bgOp . ';z-index:0;pointer-events:none;" />';
            }
        }

        $hdrH = max(0.0, min(80.0, (float) ($cfg['header_height_mm'] ?? 0)));
        if ($hdrH > 0) {
            $hdrBg = $this->sanitizarHex((string) ($cfg['header_bg'] ?? '#11244D'), '#11244D');
            $html .= "<div style=\"position:absolute;left:0;right:0;top:0;height:{$hdrH}mm;background:{$hdrBg};z-index:1;pointer-events:none;\"></div>";
        }

        $ftrH = max(0.0, min(60.0, (float) ($cfg['footer_height_mm'] ?? 0)));
        if ($ftrH > 0) {
            $ftrBg = $this->sanitizarHex((string) ($cfg['footer_bg'] ?? '#11244D'), '#11244D');
            $html .= "<div style=\"position:absolute;left:0;right:0;bottom:0;height:{$ftrH}mm;background:{$ftrBg};z-index:1;pointer-events:none;\"></div>";
        }

        $wmText = trim((string) ($cfg['watermark_text'] ?? ''));
        if ($wmText !== '') {
            $wmOp = max(0.02, min(0.4, (float) ($cfg['watermark_opacity'] ?? 0.08)));
            $html .= '<div style="position:absolute;inset:0;display:flex;align-items:center;justify-content:center;pointer-events:none;z-index:1;overflow:hidden;">'
                . '<span style="font-size:38pt;font-weight:900;letter-spacing:4px;color:#11244D;opacity:' . $wmOp . ';transform:rotate(-28deg);text-transform:uppercase;white-space:nowrap;">' . e($wmText) . '</span>'
                . '</div>';
        }

        return $html;
    }

    /**
     * Convierte rutas locales de imágenes/logos a data-URI base64 (inmune a subrutas XAMPP,
     * iframe srcdoc, HTML offline y PDF) con respaldo asset() si es externa (SPEC-017).
     */
    private function normalizarSrcImagenParaRender(string $src): string
    {
        $limpio = trim($src);
        if ($limpio === '') {
            return '';
        }
        if (str_starts_with($limpio, 'data:image/')) {
            return $limpio;
        }

        $rel = $limpio;
        if (str_starts_with($limpio, 'http://') || str_starts_with($limpio, 'https://')) {
            $pathUrl = (string) (parse_url($limpio, PHP_URL_PATH) ?? '');
            if ($pathUrl !== '' && preg_match('#/(storage|images|img)/(.+)$#i', $pathUrl, $mLocal) === 1) {
                $rel = $mLocal[1] . '/' . $mLocal[2];
            } else {
                return $limpio;
            }
        } else {
            $rel = ltrim($limpio, '/');
            if (preg_match('#^(?:.+?/)?(storage|images|img)/(.+)$#i', $rel, $mSub) === 1) {
                $rel = $mSub[1] . '/' . $mSub[2];
            }
        }

        if (str_contains($rel, '..') || str_contains($rel, "\0")) {
            return '';
        }

        $publicRoot = realpath(public_path()) ?: public_path();
        $storageRoot = realpath(storage_path('app/public')) ?: storage_path('app/public');
        $candidatos = [
            public_path($rel),
            storage_path('app/public/' . preg_replace('#^storage/#i', '', $rel)),
        ];

        foreach ($candidatos as $rutaFisica) {
            $real = realpath($rutaFisica);
            if ($real === false || ! is_file($real) || ! is_readable($real)) {
                continue;
            }
            if (! str_starts_with($real, $publicRoot) && ! str_starts_with($real, $storageRoot)) {
                continue;
            }
            $bin = @file_get_contents($real);
            if (is_string($bin) && $bin !== '') {
                $ext = strtolower(pathinfo($real, PATHINFO_EXTENSION));
                $mime = match ($ext) {
                    'jpg', 'jpeg' => 'image/jpeg',
                    'webp' => 'image/webp',
                    'gif' => 'image/gif',
                    'svg' => 'image/svg+xml',
                    default => 'image/png',
                };
                return 'data:' . $mime . ';base64,' . base64_encode($bin);
            }
        }

        return asset($rel);
    }
}
