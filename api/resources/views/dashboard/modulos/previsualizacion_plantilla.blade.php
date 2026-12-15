<!DOCTYPE html>
<html lang="es">
<head>
    @php
        $tieneDisenoCapas = !empty($disenoDocumento) && !empty($disenoDocumento['capas']) && is_array($disenoDocumento['capas']);
        $orientDoc = $tieneDisenoCapas
            ? strtoupper((string) ($disenoDocumento['orientacion'] ?? $plantilla->orientacion ?? 'HORIZONTAL'))
            : strtoupper((string) ($plantilla->orientacion ?? 'HORIZONTAL'));
        $esHorizontal = $orientDoc === 'HORIZONTAL';
        $colPrim = $tieneDisenoCapas
            ? ($disenoDocumento['color_principal'] ?? '#0d1b33')
            : ($plantilla->color_texto_principal ?? '#0d1b33');
        $colAcc = $tieneDisenoCapas
            ? ($disenoDocumento['color_acento'] ?? '#bc955c')
            : ($plantilla->color_texto_acento ?? '#bc955c');
        $fuente = $plantilla->fuente_familia ?? 'Inter, system-ui, sans-serif';
        $bloquesRender = !empty($bloquesDiseno) && is_array($bloquesDiseno)
            ? $bloquesDiseno
            : app(\App\Services\PlantillaDisenoService::class)->obtenerBloques((string) ($plantilla->codigo_plantilla ?? ''));
        usort($bloquesRender, static fn (array $a, array $b): int => ((int) ($a['orden'] ?? 99)) <=> ((int) ($b['orden'] ?? 99)));
    @endphp
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Previsualización: {{ $plantilla->nombre_plantilla ?? 'Plantilla Oficial' }}</title>
    <style>
        @page {
            size: {{ $esHorizontal ? 'letter landscape' : 'letter portrait' }};
            margin: 0;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: {{ $fuente }};
            background-color: #f1f5f9;
            color: {{ $colPrim }};
            display: flex;
            flex-direction: column;
            align-items: center;
            min-height: 100vh;
            padding: 1rem;
            gap: 0.75rem;
        }
        @media print {
            body { background: #ffffff; padding: 0; }
            .diploma-canvas, .hoja-carta { box-shadow: none !important; border-radius: 0 !important; }
            .badge-preview, .preview-meta-bar { display: none !important; }
        }
        .preview-meta-bar {
            width: 100%;
            max-width: {{ $esHorizontal ? '1056px' : '816px' }};
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 0.5rem 0.85rem;
            font-size: 0.72rem;
            color: #334155;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            gap: 0.5rem;
        }
        .hoja-carta {
            width: {{ $esHorizontal ? '1056px' : '816px' }};
            height: {{ $esHorizontal ? '816px' : '1056px' }};
            background-color: #ffffff;
            position: relative;
            box-shadow: 0 12px 30px -6px rgba(15, 23, 42, 0.18);
            overflow: hidden;
            border: 10px double {{ $colAcc }};
        }
        .hoja-fondo {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            opacity: 0.20;
            z-index: 0;
            pointer-events: none;
        }
        .diploma-canvas {
            width: {{ $esHorizontal ? '980px' : '760px' }};
            min-height: {{ $esHorizontal ? '740px' : '990px' }};
            background-color: #ffffff;
            position: relative;
            border-radius: 6px;
            box-shadow: 0 12px 30px -6px rgba(15, 23, 42, 0.18);
            overflow: hidden;
            padding: 2rem 2.6rem;
            border: 10px double {{ $colAcc }};
        }
        .fondo-img {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            opacity: 0.16;
            pointer-events: none;
            z-index: 0;
        }
        .canvas-inner { position: relative; z-index: 1; }
        .header-bar { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid {{ $colAcc }}; padding-bottom: 0.8rem; }
        .header-logos { display: flex; align-items: center; gap: 1rem; }
        .header-logos img { height: 44px; object-fit: contain; }
        .inst-sub { font-size: 0.72rem; letter-spacing: 0.12em; text-transform: uppercase; color: #475569; font-weight: 700; }
        .inst-main { font-size: 1.05rem; font-weight: 900; color: {{ $colPrim }}; text-transform: uppercase; }
        .doc-kicker { font-size: 0.78rem; letter-spacing: 0.14em; font-weight: 800; text-transform: uppercase; color: {{ $colAcc }}; }
        .doc-title { font-size: 2rem; font-weight: 900; color: {{ $colPrim }}; line-height: 1.12; text-transform: uppercase; }
        .doc-subtitle { font-size: 0.78rem; font-weight: 800; color: #0f766e; letter-spacing: 0.1em; text-transform: uppercase; margin-top: 4px; }
        .recipient-name {
            font-size: 1.65rem;
            font-weight: 900;
            color: {{ $colPrim }};
            border-bottom: 2px solid {{ $colAcc }};
            padding: 0.2rem 1.5rem;
            display: inline-block;
            font-family: 'Times New Roman', Georgia, serif;
        }
        .recipient-meta { font-size: 0.76rem; font-family: monospace; font-weight: 700; color: #475569; margin-top: 0.35rem; }
        .motive-text { font-size: 0.96rem; line-height: 1.55; color: #334155; max-width: 820px; margin: 0 auto; }
        .plantel-title { font-size: 1.02rem; font-weight: 800; color: {{ $colPrim }}; text-transform: uppercase; }
        .plantel-sub { font-size: 0.8rem; color: #475569; }
        .accreditation-text { font-size: 0.8rem; color: #64748b; font-style: italic; max-width: 780px; margin: 0 auto; }
        .signatures-section { display: flex; justify-content: space-between; align-items: flex-end; gap: 1rem; width: 100%; }
        .signature-box { text-align: center; flex: 1; }
        .signature-image { height: 54px; display: flex; align-items: center; justify-content: center; margin-bottom: 0.2rem; }
        .signature-image img { max-height: 52px; max-width: 180px; object-fit: contain; }
        .signature-line { width: 80%; max-width: 240px; height: 1.5px; background: #94a3b8; margin: 0 auto 0.3rem; }
        .signee-name { font-size: 0.82rem; font-weight: 800; color: {{ $colPrim }}; text-transform: uppercase; }
        .signee-title { font-size: 0.72rem; color: #64748b; }
        .security-footer {
            border-top: 1px solid #cbd5e1;
            font-size: 0.68rem;
            color: #475569;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 0.6rem 0.8rem;
        }
        .security-hash { font-family: monospace; font-size: 0.62rem; color: #64748b; word-break: break-all; }
        .badge-preview {
            position: absolute; top: 10px; right: 10px; z-index: 50;
            background: #0f766e; color: #fff; font-size: 10px; font-weight: 800;
            padding: 3px 10px; border-radius: 9999px; text-transform: uppercase;
        }
    </style>
</head>
<body>
    @if($tieneDisenoCapas)
        <div class="preview-meta-bar">
            <div>
                <strong>Folio Oficial:</strong> {{ $folio_documento }} &nbsp;|&nbsp;
                <strong>Plantilla:</strong> {{ $plantilla->codigo_plantilla }}
            </div>
            <div style="font-family: monospace;">
                <strong>Sello Digital:</strong> {{ substr((string) $sello_hash, 0, 24) }}...
            </div>
        </div>

        <div class="hoja-carta">
            @if(!empty($disenoDocumento['fondo_src']))
                <img src="{{ $disenoDocumento['fondo_src'] }}" class="hoja-fondo" alt="">
            @endif
            <div class="badge-preview">Muestra Fiel · {{ $plantilla->codigo_convocatoria ?? '2027' }}</div>

            @foreach($disenoDocumento['capas'] as $capa)
                @php
                    $tipoCapa = $capa['tipo'] ?? 'texto';
                    $fuenteCss = match($capa['fuente'] ?? 'DejaVu Sans') {
                        'Times-Roman', 'DejaVu Serif' => "'Times New Roman', Georgia, serif",
                        'Courier', 'DejaVu Sans Mono' => "'Courier New', monospace",
                        default => 'Helvetica, Arial, sans-serif',
                    };
                    $estiloCapa = sprintf(
                        'position: absolute; left: %s%%; top: %s%%; width: %s%%; height: %s%%; z-index: %d; font-family: %s; font-size: %spt; color: %s; font-weight: %s; font-style: %s; text-decoration: %s; text-align: %s; line-height: 1.25; overflow: hidden;',
                        $capa['x_pct'],
                        $capa['y_pct'],
                        $capa['w_pct'],
                        $capa['h_pct'],
                        (int) ($capa['z_index'] ?? 1),
                        $fuenteCss,
                        $capa['tamano_pt'] ?? 12,
                        $capa['color'] ?? $colPrim,
                        !empty($capa['negrita']) ? 'bold' : 'normal',
                        !empty($capa['cursiva']) ? 'italic' : 'normal',
                        !empty($capa['subrayado']) ? 'underline' : 'none',
                        $capa['alineacion'] ?? 'center'
                    );
                @endphp
                <div style="{{ $estiloCapa }}">
                    @if($tipoCapa === 'linea')
                        <div style="width: 100%; height: 2px; background-color: {{ $capa['color'] ?? $colAcc }}; margin-top: 3px;"></div>
                    @elseif($tipoCapa === 'imagen')
                        @if(!empty($capa['imagen_src']))
                            <img src="{{ $capa['imagen_src'] }}" alt="" style="width: 100%; height: 100%; object-fit: contain;">
                        @endif
                    @elseif($tipoCapa === 'qr')
                        <div style="text-align: center; width: 100%; height: 100%;">
                            @if(!empty($capa['imagen_src']))
                                <img src="{{ $capa['imagen_src'] }}" alt="QR" style="max-width: 100%; max-height: 82%; object-fit: contain; border: 1px solid #e2e8f0; padding: 2px; background: #fff;">
                            @endif
                            <div style="font-size: 7.5pt; font-weight: bold; margin-top: 2px;">{!! $capa['texto_render'] ?? '' !!}</div>
                        </div>
                    @elseif($tipoCapa === 'firma_director' || $tipoCapa === 'firma_2')
                        <div style="text-align: center; width: 100%; height: 100%; display: flex; flex-direction: column; justify-content: flex-end; align-items: center;">
                            @if($tipoCapa === 'firma_director' && !empty($capa['imagen_src']))
                                <img src="{{ $capa['imagen_src'] }}" alt="Firma Director" style="max-height: 48px; max-width: 165px; object-fit: contain; margin-bottom: 2px;">
                            @endif
                            <div style="width: 80%; border-top: 1px solid #94a3b8; padding-top: 3px;">
                                {!! $capa['texto_render'] ?? '' !!}
                            </div>
                        </div>
                    @else
                        {!! $capa['texto_render'] ?? '' !!}
                    @endif
                </div>
            @endforeach
        </div>
    @else
        <div class="diploma-canvas">
            @if(!empty($fondo_url))
                <img src="{{ $fondo_url }}" class="fondo-img" alt="">
            @endif
            <div class="badge-preview">Muestra Fiel · {{ $plantilla->codigo_convocatoria ?? '2027' }}</div>

            <div class="canvas-inner">
                @foreach($bloquesRender as $bloque)
                    @if(empty($bloque['visible']))
                        @continue
                    @endif
                    @php
                        $codB = strtoupper((string) ($bloque['codigo_bloque'] ?? ''));
                        $alinCss = strtolower((string) ($bloque['codigo_alineacion'] ?? 'center'));
                        if (!in_array($alinCss, ['left', 'center', 'right'], true)) { $alinCss = 'center'; }
                        $escala = max(70, min(160, (int) ($bloque['escala_fuente'] ?? 100)));
                        $mtPx = max(0, min(30, (int) ($bloque['margen_superior_mm'] ?? 3))) * 3.5;
                        $etqPers = trim((string) ($bloque['etiqueta_personalizada'] ?? ''));
                        $styleBox = "text-align: {$alinCss}; margin-top: {$mtPx}px; font-size: {$escala}%;";
                    @endphp

                    @if($codB === 'ENCABEZADO_LOGOS')
                        <header class="header-bar" style="margin-top: {{ $mtPx }}px;">
                            <div class="header-logos">
                                @if(!empty($encabezado_url))
                                    <img src="{{ $encabezado_url }}" alt="Encabezado Institucional">
                                @else
                                    <img src="{{ asset('images/logos/logo-tecnm.png') }}" alt="TecNM">
                                @endif
                            </div>
                            <div class="header-logos">
                                <img src="{{ asset('images/logos/logo_itnn.png') }}" alt="Logo ITNN">
                                <img src="{{ asset('images/logos/logo-reto-iguana.png') }}" alt="Reto Iguana">
                            </div>
                        </header>
                    @elseif($codB === 'INSTITUCION_SEDE')
                        <div style="{{ $styleBox }}">
                            @if($etqPers !== '')
                                <div class="inst-main">{{ $etqPers }}</div>
                            @else
                                <div class="inst-sub">Tecnológico Nacional de México</div>
                                <div class="inst-main">Instituto Tecnológico del Norte de Nayarit</div>
                            @endif
                        </div>
                    @elseif($codB === 'ENCABEZADO_TEXTO')
                        <div style="{{ $styleBox }}">
                            <span class="doc-kicker">{{ $etqPers !== '' ? $etqPers : ($plantilla->texto_introductorio ?? 'EL INSTITUTO TECNOLÓGICO DEL NORTE DE NAYARIT OTORGA EL PRESENTE') }}</span>
                        </div>
                    @elseif($codB === 'TITULO_DOCUMENTO')
                        <div style="{{ $styleBox }}">
                            <h1 class="doc-title">{{ $etqPers !== '' ? $etqPers : ($plantilla->nombre_plantilla ?? 'RECONOCIMIENTO OFICIAL') }}</h1>
                            <div class="doc-subtitle">{{ $plantilla->nombre_tipo_documento ?? 'Documento Institucional' }}</div>
                        </div>
                    @elseif($codB === 'DESTINATARIO')
                        <div style="{{ $styleBox }}">
                            @if($etqPers !== '')
                                <div style="font-style: italic; color: #475569; margin-bottom: 4px;">{{ $etqPers }}</div>
                            @endif
                            <div class="recipient-name">{{ $destinatario_nombre }}</div>
                            <div class="recipient-meta">CURP: {{ $destinatario_curp ?? 'ALUM080510HNTABC01' }} · Folio Participante: A1B2C3D41352F509E8F7A6B</div>
                        </div>
                    @elseif($codB === 'MOTIVO_MERITO')
                        <div style="{{ $styleBox }}">
                            <p class="motive-text" style="text-align: {{ $alinCss }};">
                                {{ $etqPers !== '' ? $etqPers : ($plantilla->texto_motivo ?? 'Por su destacada participación en la Olimpiada Regional del Conocimiento Reto Iguana.') }}
                            </p>
                        </div>
                    @elseif($codB === 'PLANTEL_ADSCRIPCION')
                        <div style="{{ $styleBox }}">
                            <div class="plantel-title">{{ $destinatario_plantel }}</div>
                            <div class="plantel-sub">Subsistema: {{ $destinatario_subsistema }} · Educación Media Superior</div>
                        </div>
                    @elseif($codB === 'TEXTO_LEGAL')
                        <div style="{{ $styleBox }}">
                            <p class="accreditation-text" style="text-align: {{ $alinCss }};">
                                {{ $etqPers !== '' ? $etqPers : ($plantilla->texto_legal_acreditacion ?: 'Documento emitido con fundamento en el Reglamento Oficial de la Olimpiada Reto Iguana ITNN.') }}
                            </p>
                            <div style="font-size: 0.8rem; font-weight: 700; color: #475569; margin-top: 6px;">Ruiz, Nayarit, a {{ $fecha_impresion }}</div>
                        </div>
                    @elseif($codB === 'FIRMAS_Y_QR')
                        <section class="signatures-section" style="margin-top: {{ max(14, $mtPx) }}px;">
                            @if(!empty($plantilla->incluye_codigo_qr))
                                <div style="text-align: left; width: 110px;">
                                    <img src="{{ route('reconocimiento.qr', ['folio' => $folio_documento]) }}" alt="QR" style="width: 70px; height: 70px; object-fit: contain; border: 1px solid #e2e8f0; padding: 2px; background: #fff;">
                                    <div style="font-size: 9px; font-weight: 800; color: #475569; text-transform: uppercase;">Validación QR</div>
                                </div>
                            @endif

                            <div class="signature-box">
                                <div class="signature-image">
                                    @if(!empty($firma_director_url))
                                        <img src="{{ $firma_director_url }}" alt="Firma Director">
                                    @else
                                        <span style="font-family: monospace; font-size: 11px; color: #0f766e; font-weight: bold;">[FIRMA DIGITAL OFICIAL]</span>
                                    @endif
                                </div>
                                <div class="signature-line"></div>
                                <div class="signee-name">{{ $director_nombre }}</div>
                                <div class="signee-title">{{ $director_cargo }}</div>
                            </div>

                            @if(!empty($firmante_2_nombre))
                                <div class="signature-box">
                                    <div class="signature-image"></div>
                                    <div class="signature-line"></div>
                                    <div class="signee-name">{{ $firmante_2_nombre }}</div>
                                    <div class="signee-title">{{ $firmante_2_cargo }}</div>
                                </div>
                            @endif
                        </section>
                    @elseif($codB === 'PIE_VALIDACION')
                        <footer class="security-footer" style="margin-top: {{ max(12, $mtPx) }}px;">
                            <div>
                                <strong>Folio Oficial:</strong> {{ $folio_documento }} &nbsp;|&nbsp;
                                <strong>Libro:</strong> {{ $plantilla->anio_convocatoria ?? 2027 }} · Hoja 1 · Reg. 1 &nbsp;|&nbsp;
                                <strong>Plantilla:</strong> {{ $plantilla->codigo_plantilla }}
                            </div>
                            <div class="security-hash">Sello Digital: {{ $sello_hash }}</div>
                            @if(!empty($pie_url))
                                <div style="text-align: center; margin-top: 8px;">
                                    <img src="{{ $pie_url }}" alt="Pie Institucional" style="max-height: 32px; object-fit: contain;">
                                </div>
                            @endif
                        </footer>
                    @endif
                @endforeach
            </div>
        </div>
    @endif
</body>
</html>
