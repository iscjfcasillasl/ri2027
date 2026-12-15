<?php

declare(strict_types=1);

namespace App\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;

/**
 * Servicio centralizado de diseño visual para Plantillas Oficiales (5FN + Capas v1).
 * Garantiza fidelidad visual 1:1 entre el Editor en Vivo, Previsualización, Impresión, Exportación PDF Protegido y Adjunto por Correo.
 */
class PlantillaDisenoService
{
    /** @var list<string> */
    public const FUENTES_PERMITIDAS = [
        'DejaVu Sans',
        'DejaVu Serif',
        'DejaVu Sans Mono',
        'Helvetica',
        'Times-Roman',
        'Courier',
    ];

    /** @var list<string> */
    public const TIPOS_CAPA_PERMITIDOS = [
        'texto',
        'imagen',
        'firma_director',
        'firma_2',
        'qr',
        'linea',
    ];

    /** @var list<string> */
    public const PLACEHOLDERS_DOCUMENTO = [
        '{{NOMBRE_ALUMNO}}',
        '{{CURP}}',
        '{{PLANTEL}}',
        '{{SUBSISTEMA}}',
        '{{EJE_TEMATICO}}',
        '{{CONVOCATORIA}}',
        '{{FOLIO}}',
        '{{FECHA_EMISION}}',
        '{{DIRECTOR_NOMBRE}}',
        '{{DIRECTOR_CARGO}}',
    ];
    /**
     * Catálogo canónico de bloques de composición en su orden predeterminado.
     *
     * @return array<int, array<string, mixed>>
     */
    public function bloquesPredeterminados(): array
    {
        return [
            ['codigo_bloque' => 'ENCABEZADO_LOGOS',    'nombre_bloque' => 'Logotipos Institucionales',      'orden' => 1,  'visible' => 1, 'codigo_alineacion' => 'CENTER', 'escala_fuente' => 100, 'margen_superior_mm' => 0, 'etiqueta_personalizada' => ''],
            ['codigo_bloque' => 'INSTITUCION_SEDE',    'nombre_bloque' => 'Nombre de Institución y Sede',   'orden' => 2,  'visible' => 1, 'codigo_alineacion' => 'CENTER', 'escala_fuente' => 100, 'margen_superior_mm' => 2, 'etiqueta_personalizada' => 'Tecnológico Nacional de México · Instituto Tecnológico del Norte de Nayarit'],
            ['codigo_bloque' => 'ENCABEZADO_TEXTO',    'nombre_bloque' => 'Leyenda Introductoria',          'orden' => 3,  'visible' => 1, 'codigo_alineacion' => 'CENTER', 'escala_fuente' => 100, 'margen_superior_mm' => 4, 'etiqueta_personalizada' => ''],
            ['codigo_bloque' => 'TITULO_DOCUMENTO',    'nombre_bloque' => 'Título y Tipo de Documento',     'orden' => 4,  'visible' => 1, 'codigo_alineacion' => 'CENTER', 'escala_fuente' => 100, 'margen_superior_mm' => 2, 'etiqueta_personalizada' => ''],
            ['codigo_bloque' => 'DESTINATARIO',        'nombre_bloque' => 'Nombre del Destinatario y CURP', 'orden' => 5,  'visible' => 1, 'codigo_alineacion' => 'CENTER', 'escala_fuente' => 100, 'margen_superior_mm' => 3, 'etiqueta_personalizada' => ''],
            ['codigo_bloque' => 'MOTIVO_MERITO',       'nombre_bloque' => 'Texto de Motivo y Mérito',       'orden' => 6,  'visible' => 1, 'codigo_alineacion' => 'CENTER', 'escala_fuente' => 100, 'margen_superior_mm' => 3, 'etiqueta_personalizada' => ''],
            ['codigo_bloque' => 'PLANTEL_ADSCRIPCION', 'nombre_bloque' => 'Plantel EMS y Subsistema',       'orden' => 7,  'visible' => 1, 'codigo_alineacion' => 'CENTER', 'escala_fuente' => 100, 'margen_superior_mm' => 3, 'etiqueta_personalizada' => ''],
            ['codigo_bloque' => 'TEXTO_LEGAL',         'nombre_bloque' => 'Fundamento Legal y Fecha',       'orden' => 8,  'visible' => 1, 'codigo_alineacion' => 'CENTER', 'escala_fuente' => 100, 'margen_superior_mm' => 3, 'etiqueta_personalizada' => ''],
            ['codigo_bloque' => 'FIRMAS_Y_QR',         'nombre_bloque' => 'Firmas Autógrafas y Código QR',  'orden' => 9,  'visible' => 1, 'codigo_alineacion' => 'CENTER', 'escala_fuente' => 100, 'margen_superior_mm' => 5, 'etiqueta_personalizada' => ''],
            ['codigo_bloque' => 'PIE_VALIDACION',      'nombre_bloque' => 'Libro Maestro y Pie Oficial',    'orden' => 10, 'visible' => 1, 'codigo_alineacion' => 'CENTER', 'escala_fuente' => 100, 'margen_superior_mm' => 4, 'etiqueta_personalizada' => ''],
        ];
    }

    /**
     * Obtiene los bloques ordenados de una plantilla desde la vista 5FN vw_plantilla_bloques_diseno,
     * combinando valores por defecto para cualquier bloque no configurado aún.
     *
     * @return array<int, array<string, mixed>>
     */
    public function obtenerBloques(string $codigoPlantilla): array
    {
        $codigo = strtoupper(trim($codigoPlantilla));
        $defaults = [];
        foreach ($this->bloquesPredeterminados() as $b) {
            $defaults[$b['codigo_bloque']] = $b;
        }

        if ($codigo !== '') {
            try {
                $guardados = DB::table('vw_plantilla_bloques_diseno')
                    ->where('codigo_plantilla', $codigo)
                    ->orderBy('orden')
                    ->get();

                foreach ($guardados as $row) {
                    $cod = strtoupper((string) $row->codigo_bloque);
                    if (! isset($defaults[$cod])) {
                        continue;
                    }
                    $defaults[$cod] = [
                        'codigo_bloque'          => $cod,
                        'nombre_bloque'          => (string) ($row->nombre_bloque ?? $defaults[$cod]['nombre_bloque']),
                        'orden'                  => (int) ($row->orden ?? $defaults[$cod]['orden']),
                        'visible'                => (int) ($row->visible ?? 1),
                        'codigo_alineacion'      => strtoupper((string) ($row->codigo_alineacion ?? 'CENTER')),
                        'escala_fuente'          => (int) ($row->escala_fuente ?? 100),
                        'margen_superior_mm'     => (int) ($row->margen_superior_mm ?? 3),
                        'etiqueta_personalizada' => (string) ($row->etiqueta_personalizada ?? ''),
                    ];
                }
            } catch (\Throwable) {
                // Fallback seguro a predeterminados si la vista aún no existe en algún entorno parcial
            }
        }

        $lista = array_values($defaults);
        usort($lista, static fn (array $a, array $b): int => $a['orden'] <=> $b['orden']);

        return $lista;
    }

    /**
     * Persiste la composición visual de bloques mediante SP-Only (sp_guardar_bloque_diseno_plantilla).
     *
     * @param array<int, array<string, mixed>> $bloques
     */
    public function guardarBloques(string $codigoPlantilla, array $bloques): void
    {
        $codigo = strtoupper(trim($codigoPlantilla));
        if ($codigo === '' || $bloques === []) {
            return;
        }

        $validos = array_column($this->bloquesPredeterminados(), 'codigo_bloque');
        $ordenFallback = 1;

        foreach ($bloques as $item) {
            if (! is_array($item)) {
                continue;
            }
            $codBloque = strtoupper(trim((string) ($item['codigo_bloque'] ?? '')));
            if (! in_array($codBloque, $validos, true)) {
                continue;
            }

            $orden = max(1, min(20, (int) ($item['orden'] ?? $ordenFallback++)));
            $visible = filter_var($item['visible'] ?? true, FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
            $alineacion = strtoupper(trim((string) ($item['codigo_alineacion'] ?? 'CENTER')));
            if (! in_array($alineacion, ['LEFT', 'CENTER', 'RIGHT'], true)) {
                $alineacion = 'CENTER';
            }
            $escala = max(70, min(160, (int) ($item['escala_fuente'] ?? 100)));
            $margen = max(0, min(30, (int) ($item['margen_superior_mm'] ?? 3)));
            $etiqueta = trim((string) ($item['etiqueta_personalizada'] ?? ''));

            DB::statement('CALL sp_guardar_bloque_diseno_plantilla(?, ?, ?, ?, ?, ?, ?, ?)', [
                $codigo,
                $codBloque,
                $orden,
                $visible,
                $alineacion,
                $escala,
                $margen,
                $etiqueta !== '' ? mb_substr($etiqueta, 0, 255) : null,
            ]);
        }
    }

    /**
     * Convierte una ruta relativa (public/ o storage/app/public/) en data URI base64 seguro para DomPDF e impresión offline.
     * Transcodifica imágenes .webp a PNG automáticamente para compatibilidad total con DomPDF.
     */
    public function resolverImagenBase64(?string $rutaRelativa, array $fallbacks = []): string
    {
        $candidatos = array_values(array_filter(array_merge([$rutaRelativa], $fallbacks), static fn ($v) => is_string($v) && trim($v) !== ''));

        foreach ($candidatos as $cand) {
            $limpia = ltrim(str_replace('\\', '/', trim($cand)), '/');
            if ($limpia === '' || str_contains($limpia, '..') || str_contains($limpia, '://')) {
                continue;
            }
            $posibles = [
                public_path($limpia),
                public_path('storage/' . $limpia),
                storage_path('app/public/' . $limpia),
            ];
            foreach ($posibles as $abs) {
                if (! is_file($abs) || ! is_readable($abs)) {
                    continue;
                }
                $ext = strtolower(pathinfo($abs, PATHINFO_EXTENSION));
                if ($ext === 'webp') {
                    $pngUri = $this->transcodificarWebpADataUri($abs);
                    if ($pngUri !== '') {
                        return $pngUri;
                    }
                    continue;
                }
                $mime = match ($ext) {
                    'jpg', 'jpeg' => 'image/jpeg',
                    'svg'         => 'image/svg+xml',
                    'gif'         => 'image/gif',
                    default       => 'image/png',
                };
                $bin = @file_get_contents($abs);
                if ($bin !== false && $bin !== '') {
                    return "data:{$mime};base64," . base64_encode($bin);
                }
            }
        }

        return '';
    }

    /**
     * Transcodifica un archivo .webp en Data URI PNG compatible con DomPDF.
     */
    private function transcodificarWebpADataUri(string $rutaAbsoluta): string
    {
        if (! function_exists('imagecreatefromwebp') || ! function_exists('imagepng')) {
            return '';
        }

        $img = @imagecreatefromwebp($rutaAbsoluta);
        if (! $img) {
            return '';
        }

        try {
            imagealphablending($img, false);
            imagesavealpha($img, true);
            ob_start();
            imagepng($img);
            $pngBytes = ob_get_clean();

            return is_string($pngBytes) && $pngBytes !== ''
                ? 'data:image/png;base64,' . base64_encode($pngBytes)
                : '';
        } finally {
            imagedestroy($img);
        }
    }

    /**
     * Resuelve en vivo al firmante principal (Director(a) ITNN vigente cuando usar_director_vigente = 1).
     *
     * @return array{nombre:string, cargo:string, ruta_firma:string, firma_base64:string, firma_url:string, curp:string, correo:string}
     */
    public function resolverFirmantePrincipal(?object $plantilla): array
    {
        $usarVigente = (int) ($plantilla->usar_director_vigente ?? 1) === 1;
        $perfilService = app(PerfilInstitucionalService::class);
        $directorActivo = $perfilService->obtenerDirectorVigenteItnn();
        $perfilItnn = null;
        $firmaVigente = null;

        try {
            $perfilItnn = DB::table('vw_perfil_institucional_completo')
                ->where('clave_plantel', PerfilInstitucionalService::CLAVE_PLANTEL_ITNN)
                ->first();
            $firmaVigente = DB::table('vw_firmas_autografas_vigentes')->first();
        } catch (\Throwable) {
            // fallback seguro si alguna vista no está disponible en prueba aislada
        }

        $nombreActivo = trim((string) ($directorActivo->nombre_director ?? $perfilItnn?->director_nombre ?? $firmaVigente?->nombre_firmante ?? 'Dirección General ITNN'));
        $cargoActivo = trim((string) ($directorActivo->cargo_director ?? $perfilItnn?->director_cargo ?? $firmaVigente?->cargo_oficial ?? 'Director del Instituto Tecnológico del Norte de Nayarit'));
        $rutaFirmaActiva = trim((string) ($directorActivo->ruta_firma_director ?? $perfilItnn?->firma_director ?? $firmaVigente?->ruta_imagen_firma ?? 'images/firmas/firma_director_itnn.png'));
        $curpActiva = trim((string) ($directorActivo->curp_director ?? $perfilItnn?->curp_director ?? $firmaVigente?->curp ?? ''));
        $correoActivo = trim((string) ($directorActivo->correo_institucional ?? $perfilItnn?->director_correo ?? 'direccion@nortenayarit.tecnm.mx'));

        if ($usarVigente) {
            $nombre = $nombreActivo;
            $cargo = $cargoActivo;
            $rutaFirma = $rutaFirmaActiva;
        } else {
            $nombre = trim((string) ($plantilla->nombre_firmante_1 ?? '')) ?: $nombreActivo;
            $cargo = trim((string) ($plantilla->cargo_firmante_1 ?? '')) ?: $cargoActivo;
            $rutaFirma = trim((string) ($plantilla->ruta_sello_o_firma_1 ?? '')) ?: $rutaFirmaActiva;
        }

        return [
            'nombre'       => $nombre,
            'cargo'        => $cargo,
            'ruta_firma'   => $rutaFirma,
            'firma_base64' => $this->resolverImagenBase64($rutaFirma, ['images/firmas/firma_director_itnn.png']),
            'firma_url'    => $this->resolverUrlPublica($rutaFirma, 'images/firmas/firma_director_itnn.png'),
            'curp'         => $curpActiva,
            'correo'       => $correoActivo,
        ];
    }

    /**
     * Renderiza un PDF tamaño Carta seguro con DomPDF (sin acceso remoto y protegido contra edición, permitiendo impresión).
     *
     * @param array<string, mixed> $datos
     */
    public function renderizarPdfProtegido(
        string $vista,
        array $datos,
        string $orientacion = 'portrait',
        string $folio = 'DOC-ITNN'
    ): string {
        $oriNorm = strtolower(trim($orientacion));
        $paperOrient = in_array($oriNorm, ['horizontal', 'landscape'], true) ? 'landscape' : 'portrait';

        $pdf = Pdf::loadView($vista, $datos);
        $pdf->setPaper('letter', $paperOrient);
        $pdf->setOption('isRemoteEnabled', false);

        $ownerPass = substr(hash_hmac('sha256', $folio . '|' . (string) config('app.key', 'ITNN-RI'), 'pdf-owner-lock'), 0, 24);
        $pdf->setEncryption('', $ownerPass, ['print']);

        return (string) $pdf->output();
    }

    /**
     * Valida y sanea una ruta relativa local dentro de public/ o storage/app/public/.
     * Bloquea traversal (..), file://, http://, https:// y data:.
     */
    public function sanitizarRutaImagenLocal(?string $ruta): string
    {
        $raw = str_replace('\\', '/', trim((string) $ruta));
        if ($raw === '' || str_contains($raw, "\0") || str_contains($raw, '..')) {
            return '';
        }

        $lower = strtolower($raw);
        if (
            str_starts_with($lower, 'file://')
            || str_starts_with($lower, 'http://')
            || str_starts_with($lower, 'https://')
            || str_starts_with($lower, 'data:')
            || str_contains($lower, '://')
        ) {
            return '';
        }

        $limpia = ltrim($raw, '/');
        if (str_starts_with($limpia, 'public/')) {
            $limpia = substr($limpia, 7);
        }

        if (! preg_match('#^(images|img|storage|institucional)/[A-Za-z0-9/_\.\-]+$#', $limpia)) {
            return '';
        }

        $publicRoot = realpath(public_path()) ?: public_path();
        $storageRoot = realpath(storage_path('app/public')) ?: storage_path('app/public');

        $candidatos = [
            public_path($limpia),
            public_path('storage/' . $limpia),
            storage_path('app/public/' . $limpia),
        ];

        foreach ($candidatos as $abs) {
            $real = realpath($abs);
            if ($real !== false && is_file($real)) {
                $realNorm = str_replace('\\', '/', $real);
                $pubNorm = str_replace('\\', '/', $publicRoot);
                $stoNorm = str_replace('\\', '/', $storageRoot);
                if (str_starts_with($realNorm, $pubNorm . '/') || str_starts_with($realNorm, $stoNorm . '/')) {
                    return $limpia;
                }
            }
        }

        return '';
    }

    /**
     * Normaliza y sanitiza el documento JSON v1 de diseño de plantilla tipo procesador de textos.
     *
     * @param array<string, mixed>|null $raw
     * @param array<string, mixed> $defaults
     * @return array<string, mixed>
     */
    public function normalizarDisenoDocumento(?array $raw, array $defaults = []): array
    {
        if (! is_array($raw) || empty($raw['capas']) || ! is_array($raw['capas'])) {
            return $this->generarDisenoPredeterminadoDesdeLegado($defaults);
        }

        $orientacion = strtoupper(trim((string) ($raw['orientacion'] ?? $defaults['orientacion'] ?? 'HORIZONTAL')));
        if (! in_array($orientacion, ['HORIZONTAL', 'VERTICAL'], true)) {
            $orientacion = 'HORIZONTAL';
        }

        $fondoRuta = $this->sanitizarRutaImagenLocal((string) ($raw['fondo_ruta'] ?? $defaults['ruta_fondo'] ?? ''));
        $colPrim = $this->normalizarHex((string) ($raw['color_principal'] ?? $defaults['color_texto_principal'] ?? '#0d1b33'), '#0d1b33');
        $colAcc = $this->normalizarHex((string) ($raw['color_acento'] ?? $defaults['color_texto_acento'] ?? '#bc955c'), '#bc955c');
        $usarDirVigente = (int) ($raw['usar_director_vigente'] ?? $defaults['usar_director_vigente'] ?? 1) === 0 ? 0 : 1;

        $sanitizer = app(HtmlSanitizerService::class);
        $capasNormalizadas = [];
        $idx = 1;

        foreach ($raw['capas'] as $capa) {
            if (! is_array($capa)) {
                continue;
            }
            $tipo = strtolower(trim((string) ($capa['tipo'] ?? 'texto')));
            if (! in_array($tipo, self::TIPOS_CAPA_PERMITIDOS, true)) {
                continue;
            }

            $idRaw = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($capa['id'] ?? ''));
            $id = $idRaw !== '' ? mb_substr($idRaw, 0, 40) : 'capa_' . $idx;
            $idx++;

            $x = max(0.0, min(96.0, round((float) ($capa['x_pct'] ?? 8.0), 2)));
            $y = max(0.0, min(96.0, round((float) ($capa['y_pct'] ?? 8.0), 2)));
            $w = max(2.0, min(100.0 - $x, round((float) ($capa['w_pct'] ?? 84.0), 2)));
            $h = max(1.0, min(100.0 - $y, round((float) ($capa['h_pct'] ?? 10.0), 2)));
            $z = max(1, min(100, (int) ($capa['z_index'] ?? $idx)));

            $fuente = $this->normalizarFuenteDocumento((string) ($capa['fuente'] ?? $defaults['fuente_familia'] ?? 'DejaVu Sans'));
            $tamanoPt = max(6.0, min(72.0, round((float) ($capa['tamano_pt'] ?? 12.0), 1)));
            $color = $this->normalizarHex((string) ($capa['color'] ?? $colPrim), $colPrim);
            $alineacion = strtolower(trim((string) ($capa['alineacion'] ?? 'center')));
            if (! in_array($alineacion, ['left', 'center', 'right', 'justify'], true)) {
                $alineacion = 'center';
            }

            $textoSan = $sanitizer->sanitizarHtmlDocumento((string) ($capa['texto'] ?? ''));
            $rutaImg = $tipo === 'imagen'
                ? $this->sanitizarRutaImagenLocal((string) ($capa['ruta_imagen'] ?? ''))
                : '';

            if ($tipo === 'imagen' && $rutaImg === '') {
                continue;
            }

            $capasNormalizadas[] = [
                'id'          => $id,
                'tipo'        => $tipo,
                'x_pct'       => $x,
                'y_pct'       => $y,
                'w_pct'       => $w,
                'h_pct'       => $h,
                'z_index'     => $z,
                'fuente'      => $fuente,
                'tamano_pt'   => $tamanoPt,
                'color'       => $color,
                'negrita'     => filter_var($capa['negrita'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'cursiva'     => filter_var($capa['cursiva'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'subrayado'   => filter_var($capa['subrayado'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'alineacion'  => $alineacion,
                'texto'       => $textoSan,
                'ruta_imagen' => $rutaImg,
            ];
        }

        if ($capasNormalizadas === []) {
            return $this->generarDisenoPredeterminadoDesdeLegado($defaults);
        }

        usort($capasNormalizadas, static fn (array $a, array $b): int => $a['z_index'] <=> $b['z_index']);

        return [
            'version'               => 1,
            'orientacion'           => $orientacion,
            'ancho_px'              => $orientacion === 'HORIZONTAL' ? 1056 : 816,
            'alto_px'               => $orientacion === 'HORIZONTAL' ? 816 : 1056,
            'fondo_ruta'            => $fondoRuta,
            'color_principal'       => $colPrim,
            'color_acento'          => $colAcc,
            'usar_director_vigente' => $usarDirVigente,
            'capas'                 => $capasNormalizadas,
        ];
    }

    /**
     * Genera un diseño v1 predeterminado estilo hoja Carta a partir de los campos heredados de la plantilla.
     *
     * @param array<string, mixed> $defaults
     * @return array<string, mixed>
     */
    public function generarDisenoPredeterminadoDesdeLegado(array $defaults = []): array
    {
        $orientacion = strtoupper(trim((string) ($defaults['orientacion'] ?? 'HORIZONTAL')));
        if (! in_array($orientacion, ['HORIZONTAL', 'VERTICAL'], true)) {
            $orientacion = 'HORIZONTAL';
        }

        $colPrim = $this->normalizarHex((string) ($defaults['color_texto_principal'] ?? '#0d1b33'), '#0d1b33');
        $colAcc = $this->normalizarHex((string) ($defaults['color_texto_acento'] ?? '#bc955c'), '#bc955c');
        $fuente = $this->normalizarFuenteDocumento((string) ($defaults['fuente_familia'] ?? 'DejaVu Sans'));
        $fondo = $this->sanitizarRutaImagenLocal((string) ($defaults['ruta_fondo'] ?? 'img/background_frame.jpg'));
        $encabezado = $this->sanitizarRutaImagenLocal((string) ($defaults['ruta_encabezado'] ?? 'img/header_logos.png'));
        $pie = $this->sanitizarRutaImagenLocal((string) ($defaults['ruta_pie_pagina'] ?? 'img/pie_documentos_tecnm.png'));

        $titulo = trim((string) ($defaults['nombre_plantilla'] ?? 'RECONOCIMIENTO OFICIAL'));
        $intro = trim((string) ($defaults['texto_introductorio'] ?? 'EL INSTITUTO TECNOLÓGICO DEL NORTE DE NAYARIT OTORGA EL PRESENTE'));
        $motivo = trim((string) ($defaults['texto_motivo'] ?? 'Por su sobresaliente participación en la {{CONVOCATORIA}}.'));
        $legal = trim((string) ($defaults['texto_legal_acreditacion'] ?? 'Ruiz, Nayarit, a {{FECHA_EMISION}} · Folio {{FOLIO}}'));
        $incluyeQr = (int) ($defaults['incluye_codigo_qr'] ?? 1) === 1;
        $firmante2 = trim((string) ($defaults['nombre_firmante_2'] ?? ''));

        $capas = [];
        if ($encabezado !== '') {
            $capas[] = [
                'id' => 'logo_encabezado', 'tipo' => 'imagen', 'x_pct' => 6.0, 'y_pct' => 5.0, 'w_pct' => 36.0, 'h_pct' => 8.0, 'z_index' => 2,
                'fuente' => $fuente, 'tamano_pt' => 10.0, 'color' => $colPrim, 'negrita' => false, 'cursiva' => false, 'subrayado' => false, 'alineacion' => 'left',
                'texto' => '', 'ruta_imagen' => $encabezado,
            ];
        }
        foreach (['images/logos/logo_itnn.png' => [72.0, 5.0, 10.0, 8.0, 'logo_itnn'], 'images/logos/logo-reto-iguana.png' => [84.0, 5.0, 10.0, 8.0, 'logo_evento']] as $rutaLogo => $geom) {
            $segura = $this->sanitizarRutaImagenLocal($rutaLogo);
            if ($segura !== '') {
                $capas[] = [
                    'id' => $geom[4], 'tipo' => 'imagen', 'x_pct' => $geom[0], 'y_pct' => $geom[1], 'w_pct' => $geom[2], 'h_pct' => $geom[3], 'z_index' => 3,
                    'fuente' => $fuente, 'tamano_pt' => 10.0, 'color' => $colPrim, 'negrita' => false, 'cursiva' => false, 'subrayado' => false, 'alineacion' => 'right',
                    'texto' => '', 'ruta_imagen' => $segura,
                ];
            }
        }

        $capas[] = [
            'id' => 'txt_institucion', 'tipo' => 'texto', 'x_pct' => 8.0, 'y_pct' => 15.0, 'w_pct' => 84.0, 'h_pct' => 7.0, 'z_index' => 4,
            'fuente' => $fuente, 'tamano_pt' => 11.0, 'color' => $colPrim, 'negrita' => true, 'cursiva' => false, 'subrayado' => false, 'alineacion' => 'center',
            'texto' => 'TECNOLÓGICO NACIONAL DE MÉXICO · INSTITUTO TECNOLÓGICO DEL NORTE DE NAYARIT', 'ruta_imagen' => '',
        ];
        $capas[] = [
            'id' => 'txt_intro', 'tipo' => 'texto', 'x_pct' => 10.0, 'y_pct' => 23.0, 'w_pct' => 80.0, 'h_pct' => 6.0, 'z_index' => 5,
            'fuente' => $fuente, 'tamano_pt' => 10.0, 'color' => $colAcc, 'negrita' => true, 'cursiva' => false, 'subrayado' => false, 'alineacion' => 'center',
            'texto' => e($intro), 'ruta_imagen' => '',
        ];
        $capas[] = [
            'id' => 'txt_titulo', 'tipo' => 'texto', 'x_pct' => 8.0, 'y_pct' => 29.0, 'w_pct' => 84.0, 'h_pct' => 9.0, 'z_index' => 6,
            'fuente' => $fuente, 'tamano_pt' => 24.0, 'color' => $colPrim, 'negrita' => true, 'cursiva' => false, 'subrayado' => false, 'alineacion' => 'center',
            'texto' => e($titulo), 'ruta_imagen' => '',
        ];
        $capas[] = [
            'id' => 'txt_destinatario', 'tipo' => 'texto', 'x_pct' => 10.0, 'y_pct' => 39.0, 'w_pct' => 80.0, 'h_pct' => 10.0, 'z_index' => 7,
            'fuente' => 'Times-Roman', 'tamano_pt' => 20.0, 'color' => $colPrim, 'negrita' => true, 'cursiva' => false, 'subrayado' => false, 'alineacion' => 'center',
            'texto' => '{{NOMBRE_ALUMNO}}<br><span style="font-size: 9pt; color: #475569">CURP: {{CURP}} · {{PLANTEL}} ({{SUBSISTEMA}})</span>', 'ruta_imagen' => '',
        ];
        $capas[] = [
            'id' => 'linea_dest', 'tipo' => 'linea', 'x_pct' => 24.0, 'y_pct' => 49.5, 'w_pct' => 52.0, 'h_pct' => 1.0, 'z_index' => 8,
            'fuente' => $fuente, 'tamano_pt' => 10.0, 'color' => $colAcc, 'negrita' => false, 'cursiva' => false, 'subrayado' => false, 'alineacion' => 'center',
            'texto' => '', 'ruta_imagen' => '',
        ];
        $capas[] = [
            'id' => 'txt_motivo', 'tipo' => 'texto', 'x_pct' => 10.0, 'y_pct' => 51.5, 'w_pct' => 80.0, 'h_pct' => 12.0, 'z_index' => 9,
            'fuente' => $fuente, 'tamano_pt' => 11.0, 'color' => '#334155', 'negrita' => false, 'cursiva' => false, 'subrayado' => false, 'alineacion' => 'center',
            'texto' => e($motivo), 'ruta_imagen' => '',
        ];
        $capas[] = [
            'id' => 'txt_legal', 'tipo' => 'texto', 'x_pct' => 10.0, 'y_pct' => 64.0, 'w_pct' => 80.0, 'h_pct' => 7.0, 'z_index' => 10,
            'fuente' => $fuente, 'tamano_pt' => 9.0, 'color' => '#475569', 'negrita' => false, 'cursiva' => true, 'subrayado' => false, 'alineacion' => 'center',
            'texto' => e($legal) . ' · {{CONVOCATORIA}} · {{FECHA_EMISION}}', 'ruta_imagen' => '',
        ];

        if ($incluyeQr) {
            $capas[] = [
                'id' => 'qr_validacion', 'tipo' => 'qr', 'x_pct' => 8.0, 'y_pct' => 73.0, 'w_pct' => 13.0, 'h_pct' => 15.0, 'z_index' => 11,
                'fuente' => $fuente, 'tamano_pt' => 8.0, 'color' => $colPrim, 'negrita' => true, 'cursiva' => false, 'subrayado' => false, 'alineacion' => 'center',
                'texto' => 'Validación QR · {{FOLIO}}', 'ruta_imagen' => '',
            ];
        }

        $capas[] = [
            'id' => 'firma_dir', 'tipo' => 'firma_director', 'x_pct' => $firmante2 !== '' ? 25.0 : 31.0, 'y_pct' => 72.0, 'w_pct' => $firmante2 !== '' ? 32.0 : 38.0, 'h_pct' => 16.0, 'z_index' => 12,
            'fuente' => $fuente, 'tamano_pt' => 9.0, 'color' => $colPrim, 'negrita' => true, 'cursiva' => false, 'subrayado' => false, 'alineacion' => 'center',
            'texto' => '{{DIRECTOR_NOMBRE}}<br><span style="font-size: 8pt; color: #475569">{{DIRECTOR_CARGO}}</span>', 'ruta_imagen' => '',
        ];

        if ($firmante2 !== '') {
            $capas[] = [
                'id' => 'firma_sec', 'tipo' => 'firma_2', 'x_pct' => 60.0, 'y_pct' => 72.0, 'w_pct' => 30.0, 'h_pct' => 16.0, 'z_index' => 13,
                'fuente' => $fuente, 'tamano_pt' => 9.0, 'color' => $colPrim, 'negrita' => true, 'cursiva' => false, 'subrayado' => false, 'alineacion' => 'center',
                'texto' => e($firmante2) . '<br><span style="font-size: 8pt; color: #475569">' . e((string) ($defaults['cargo_firmante_2'] ?? 'Comité Académico')) . '</span>', 'ruta_imagen' => '',
            ];
        }

        if ($pie !== '') {
            $capas[] = [
                'id' => 'pie_institucional', 'tipo' => 'imagen', 'x_pct' => 8.0, 'y_pct' => 90.0, 'w_pct' => 84.0, 'h_pct' => 6.0, 'z_index' => 14,
                'fuente' => $fuente, 'tamano_pt' => 8.0, 'color' => '#64748b', 'negrita' => false, 'cursiva' => false, 'subrayado' => false, 'alineacion' => 'center',
                'texto' => '', 'ruta_imagen' => $pie,
            ];
        }

        return [
            'version'               => 1,
            'orientacion'           => $orientacion,
            'ancho_px'              => $orientacion === 'HORIZONTAL' ? 1056 : 816,
            'alto_px'               => $orientacion === 'HORIZONTAL' ? 816 : 1056,
            'fondo_ruta'            => $fondo,
            'color_principal'       => $colPrim,
            'color_acento'          => $colAcc,
            'usar_director_vigente' => (int) ($defaults['usar_director_vigente'] ?? 1) === 0 ? 0 : 1,
            'capas'                 => $capas,
        ];
    }

    /**
     * Reemplaza los campos dinámicos oficiales con valores escapados de forma segura contra XSS.
     *
     * @param array<string, mixed> $contexto
     */
    public function sustituirPlaceholdersDocumento(string $html, array $contexto): string
    {
        $mapa = [
            '{{NOMBRE_ALUMNO}}'   => e((string) ($contexto['NOMBRE_ALUMNO'] ?? 'C. ESTUDIANTE DE PRUEBA')),
            '{{CURP}}'            => e((string) ($contexto['CURP'] ?? '')),
            '{{PLANTEL}}'         => e((string) ($contexto['PLANTEL'] ?? '')),
            '{{SUBSISTEMA}}'      => e((string) ($contexto['SUBSISTEMA'] ?? '')),
            '{{EJE_TEMATICO}}'    => e((string) ($contexto['EJE_TEMATICO'] ?? '')),
            '{{CONVOCATORIA}}'    => e((string) ($contexto['CONVOCATORIA'] ?? '')),
            '{{FOLIO}}'           => e((string) ($contexto['FOLIO'] ?? '')),
            '{{FECHA_EMISION}}'   => e((string) ($contexto['FECHA_EMISION'] ?? '')),
            '{{DIRECTOR_NOMBRE}}' => e((string) ($contexto['DIRECTOR_NOMBRE'] ?? '')),
            '{{DIRECTOR_CARGO}}'  => e((string) ($contexto['DIRECTOR_CARGO'] ?? '')),
        ];

        return strtr($html, $mapa);
    }

    /**
     * Prepara todas las capas del diseño v1 listas para renderizado 1:1 en Preview o PDF.
     *
     * @param array<string, mixed> $diseno
     * @param array<string, mixed> $contexto
     * @return array<string, mixed>
     */
    public function prepararCapasParaRender(array $diseno, array $contexto, bool $modoPdf = false): array
    {
        $sanitizer = app(HtmlSanitizerService::class);
        $capasOut = [];

        foreach (($diseno['capas'] ?? []) as $capa) {
            if (! is_array($capa)) {
                continue;
            }
            $textoSan = $sanitizer->sanitizarHtmlDocumento((string) ($capa['texto'] ?? ''));
            $textoRender = $this->sustituirPlaceholdersDocumento($textoSan, $contexto);

            $imgSrc = '';
            $tipo = (string) ($capa['tipo'] ?? 'texto');
            if ($tipo === 'imagen' && ! empty($capa['ruta_imagen'])) {
                $rutaSeg = $this->sanitizarRutaImagenLocal((string) $capa['ruta_imagen']);
                if ($rutaSeg !== '') {
                    $imgSrc = $modoPdf
                        ? $this->resolverImagenBase64($rutaSeg)
                        : $this->resolverUrlPublica($rutaSeg);
                }
            } elseif ($tipo === 'firma_director') {
                $imgSrc = $modoPdf
                    ? (string) ($contexto['FIRMA_DIRECTOR_BASE64'] ?? '')
                    : (string) ($contexto['FIRMA_DIRECTOR_URL'] ?? '');
            } elseif ($tipo === 'qr') {
                $imgSrc = $modoPdf
                    ? (string) ($contexto['QR_BASE64'] ?? '')
                    : (string) ($contexto['QR_URL'] ?? '');
            }

            $capa['texto_render'] = $textoRender;
            $capa['imagen_src'] = $imgSrc;
            $capasOut[] = $capa;
        }

        $fondoRuta = $this->sanitizarRutaImagenLocal((string) ($diseno['fondo_ruta'] ?? ''));
        $fondoSrc = '';
        if ($fondoRuta !== '') {
            $fondoSrc = $modoPdf
                ? $this->resolverImagenBase64($fondoRuta)
                : $this->resolverUrlPublica($fondoRuta);
        }

        $diseno['capas'] = $capasOut;
        $diseno['fondo_src'] = $fondoSrc;

        return $diseno;
    }

    private function normalizarHex(string $hex, string $fallback): string
    {
        $limpio = trim($hex);
        if (preg_match('/^#[0-9a-fA-F]{6}$/', $limpio) === 1) {
            return strtolower($limpio);
        }
        if (preg_match('/^#([0-9a-fA-F])([0-9a-fA-F])([0-9a-fA-F])$/', $limpio, $m) === 1) {
            return strtolower("#{$m[1]}{$m[1]}{$m[2]}{$m[2]}{$m[3]}{$m[3]}");
        }

        return $fallback;
    }

    private function normalizarFuenteDocumento(string $fuente): string
    {
        $f = trim($fuente);
        if (in_array($f, self::FUENTES_PERMITIDAS, true)) {
            return $f;
        }

        $lower = strtolower($f);
        if (str_contains($lower, 'times') || str_contains($lower, 'georgia') || str_contains($lower, 'serif')) {
            return str_contains($lower, 'dejavu') ? 'DejaVu Serif' : 'Times-Roman';
        }
        if (str_contains($lower, 'courier') || str_contains($lower, 'mono')) {
            return str_contains($lower, 'dejavu') ? 'DejaVu Sans Mono' : 'Courier';
        }
        if (str_contains($lower, 'dejavu')) {
            return 'DejaVu Sans';
        }

        return 'Helvetica';
    }

    /**
     * Resuelve URL pública accesible desde navegador para cualquier ruta de activo (public/ o storage/).
     */
    public function resolverUrlPublica(?string $rutaRelativa, string $fallback = ''): string
    {
        $limpia = ltrim(trim((string) $rutaRelativa), '/');
        if ($limpia === '') {
            return $fallback !== '' ? asset(ltrim($fallback, '/')) : '';
        }
        if (str_starts_with($limpia, 'http://') || str_starts_with($limpia, 'https://') || str_starts_with($limpia, 'data:')) {
            return $limpia;
        }
        if (is_file(public_path($limpia))) {
            return asset($limpia);
        }
        if (is_file(public_path('storage/' . $limpia)) || is_file(storage_path('app/public/' . $limpia))) {
            return asset('storage/' . $limpia);
        }

        return $fallback !== '' ? asset(ltrim($fallback, '/')) : asset($limpia);
    }
}
