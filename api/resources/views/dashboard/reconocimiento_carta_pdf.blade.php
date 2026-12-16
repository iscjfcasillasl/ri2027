<!DOCTYPE html>
<html lang="es">
<head>
    @php
        $tieneDisenoCapas = !empty($disenoDocumento) && !empty($disenoDocumento['capas']) && is_array($disenoDocumento['capas']);
        $orient = $tieneDisenoCapas
            ? strtoupper((string) ($disenoDocumento['orientacion'] ?? $orientacionDocumento ?? 'VERTICAL'))
            : strtoupper((string) ($orientacionDocumento ?? 'VERTICAL'));
        $esHorizontal = ($orient === 'HORIZONTAL');
        $wIn = $esHorizontal ? '11in' : '8.5in';
        $hIn = $esHorizontal ? '8.42in' : '10.92in';
        $colPrim = $tieneDisenoCapas ? ($disenoDocumento['color_principal'] ?? $colorPrincipal ?? '#0d1b33') : ($colorPrincipal ?? '#0d1b33');
        $colAcc  = $tieneDisenoCapas ? ($disenoDocumento['color_acento'] ?? $colorAcento ?? '#bc955c') : ($colorAcento ?? '#bc955c');
        $fuente  = $fuenteFamilia ?? 'Helvetica, Arial, sans-serif';
        $urlVerifFinal = $urlVerificacionHex ?? url('/verificar-documento/' . ($folioUrlHex ?? app(\App\Services\FolioHexadecimalService::class)->codificarFolioUrlHex((string) $folio)));
        $bloquesRender = !empty($bloquesDiseno) && is_array($bloquesDiseno)
            ? $bloquesDiseno
            : app(\App\Services\PlantillaDisenoService::class)->bloquesPredeterminados();
        usort($bloquesRender, static fn (array $a, array $b): int => ((int) ($a['orden'] ?? 99)) <=> ((int) ($b['orden'] ?? 99)));
    @endphp
    <meta charset="UTF-8">
    <title>{{ $tituloDocumento ?? 'Reconocimiento Oficial' }} — {{ $folio }} | ITNN</title>
    <style>
        @page {
            size: letter {{ $esHorizontal ? 'landscape' : 'portrait' }};
            margin: 0;
        }
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            font-family: {{ $fuente }};
            color: {{ $colPrim }};
            background-color: #ffffff;
            width: {{ $wIn }};
            height: {{ $hIn }};
            overflow: hidden;
        }
        .hoja-carta {
            position: relative;
            width: {{ $wIn }};
            height: {{ $hIn }};
            background: #ffffff;
            overflow: hidden;
        }
        .fondo-frame {
            position: absolute;
            top: 0;
            left: 0;
            width: {{ $wIn }};
            height: {{ $hIn }};
            z-index: 0;
            opacity: 0.90;
        }
        .contenido-carta {
            position: relative;
            z-index: 1;
            padding: {{ $esHorizontal ? '0.45in 0.65in 0.38in 0.65in' : '0.52in 0.66in 0.40in 0.66in' }};
            height: 100%;
        }
        .header-logos-table {
            width: 100%;
            border-collapse: collapse;
        }
        .header-logos-table td {
            vertical-align: middle;
        }
        .titulo-inst-1 {
            font-size: 8.5pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            color: #475569;
        }
        .titulo-inst-2 {
            font-size: 11pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 1.3px;
            color: {{ $colPrim }};
            margin-top: 1.5px;
        }
        .subtitulo-inst {
            font-size: 7.5pt;
            font-weight: bold;
            color: #0f766e;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-top: 2px;
        }
        .otorgamiento {
            font-size: 8.5pt;
            font-weight: bold;
            letter-spacing: 1.6px;
            text-transform: uppercase;
            color: {{ $colAcc }};
        }
        .gran-titulo {
            font-size: {{ $esHorizontal ? '23pt' : (!empty($esPaseDirecto) ? '19pt' : '27pt') }};
            font-weight: bold;
            letter-spacing: {{ !empty($esPaseDirecto) ? '1.6px' : '3px' }};
            text-transform: uppercase;
            color: {{ $colPrim }};
            line-height: 1.12;
        }
        .subtitulo-doc {
            font-size: 8.5pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 1.3px;
            color: #0f766e;
            margin-top: 1.5mm;
        }
        .leyenda-participante {
            font-size: 10pt;
            font-style: italic;
            color: #475569;
            margin-bottom: 1.5mm;
            font-family: 'Times New Roman', Times, serif;
        }
        .nombre-alumno {
            font-size: {{ $esHorizontal ? '19pt' : '20pt' }};
            font-weight: bold;
            text-transform: uppercase;
            color: {{ $colPrim }};
            letter-spacing: 0.7px;
            padding: 1mm 4mm;
            border-bottom: 2px solid {{ $colAcc }};
            display: inline-block;
            font-family: 'Times New Roman', Times, serif;
            line-height: 1.18;
        }
        .identidad-linea {
            font-size: 8pt;
            font-family: 'Courier', monospace;
            font-weight: bold;
            color: #475569;
            margin-top: 2mm;
        }
        .motivo-texto {
            font-size: 9.8pt;
            line-height: 1.48;
            color: #334155;
            width: 92%;
            margin: 0 auto;
        }
        .plantel-nombre {
            font-size: 10.8pt;
            font-weight: bold;
            text-transform: uppercase;
            color: {{ $colPrim }};
        }
        .plantel-meta {
            font-size: 8.2pt;
            color: #475569;
            margin-top: 1mm;
        }
        .fecha-sede {
            font-size: 8.8pt;
            font-weight: bold;
            color: #475569;
            margin-top: 3mm;
        }
        .firmas-table {
            width: 100%;
            border-collapse: collapse;
        }
        .firmas-table td {
            vertical-align: bottom;
        }
        .cargo-firma {
            font-size: 8.4pt;
            font-weight: bold;
            text-transform: uppercase;
            color: {{ $colPrim }};
            margin-top: 1mm;
        }
        .inst-firma {
            font-size: 7.4pt;
            color: #475569;
            margin-top: 0.5mm;
        }
        .info-cripto {
            font-size: 6.7pt;
            font-family: 'Courier', monospace;
            color: #475569;
            text-align: right;
            line-height: 1.38;
        }
        .registro-pie-box {
            width: 100%;
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 5px;
            padding: 2mm 3mm;
            margin-bottom: 2mm;
        }
        .registro-grid {
            width: 100%;
            border-collapse: collapse;
        }
        .registro-grid td {
            vertical-align: top;
            text-align: left;
            padding-right: 2mm;
            font-size: 6.8pt;
            color: #334155;
        }
        .reg-lbl {
            font-size: 5.8pt;
            font-weight: bold;
            text-transform: uppercase;
            color: #64748b;
            display: block;
            margin-bottom: 1px;
        }
        .reg-val {
            font-weight: bold;
            color: {{ $colPrim }};
        }
        .reg-mono {
            font-family: 'Courier', monospace;
            font-weight: bold;
            color: #0f766e;
        }
        .url-verif {
            margin-top: 1.5mm;
            padding-top: 1mm;
            border-top: 1px solid #e2e8f0;
            font-family: 'Courier', monospace;
            font-size: 5.8pt;
            color: #475569;
            word-break: break-all;
        }
        .pie-grafico {
            text-align: center;
        }
    </style>
</head>
<body>
    @if($tieneDisenoCapas)
        <div class="hoja-carta" style="border: 8pt double {{ $colAcc }};">
            @if(!empty($disenoDocumento['fondo_src']))
                <img src="{{ $disenoDocumento['fondo_src'] }}" class="fondo-frame" style="opacity: 0.20;" alt="">
            @endif
            @foreach($disenoDocumento['capas'] as $capa)
                @php
                    $tipoCapa = $capa['tipo'] ?? 'texto';
                    $fuenteCss = match($capa['fuente'] ?? 'DejaVu Sans') {
                        'Times-Roman', 'DejaVu Serif' => "'Times New Roman', Times, serif",
                        'Courier', 'DejaVu Sans Mono' => "'Courier', monospace",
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
                        <div style="width: 100%; height: 2px; background-color: {{ $capa['color'] ?? $colAcc }}; margin-top: 2px;"></div>
                    @elseif($tipoCapa === 'imagen')
                        @if(!empty($capa['imagen_src']))
                            <img src="{{ $capa['imagen_src'] }}" alt="" style="max-width: 100%; max-height: 100%;">
                        @endif
                    @elseif($tipoCapa === 'qr')
                        <div style="text-align: center; width: 100%;">
                            @if(!empty($capa['imagen_src']))
                                <img src="{{ $capa['imagen_src'] }}" alt="QR" style="width: 68px; height: 68px; border: 1px solid #e2e8f0; padding: 2px; background: #fff;">
                            @endif
                            <div style="font-size: 6pt; font-weight: bold; margin-top: 2px;">{!! $capa['texto_render'] ?? '' !!}</div>
                        </div>
                    @elseif($tipoCapa === 'firma_director' || $tipoCapa === 'firma_2')
                        <table style="width: 100%; height: 100%; border-collapse: collapse;">
                            <tr>
                                <td style="vertical-align: bottom; text-align: center;">
                                    @if($tipoCapa === 'firma_director' && !empty($capa['imagen_src']))
                                        <img src="{{ $capa['imagen_src'] }}" alt="Firma Director" style="max-height: 44px; max-width: 155px; display: inline-block; margin-bottom: 2px;">
                                    @endif
                                    <div style="width: 80%; height: 1px; background: #94a3b8; margin: 1mm auto;"></div>
                                    <div>{!! $capa['texto_render'] ?? '' !!}</div>
                                </td>
                            </tr>
                        </table>
                    @else
                        {!! $capa['texto_render'] ?? '' !!}
                    @endif
                </div>
            @endforeach
        </div>
    @else
    <div class="hoja-carta">
        @if(!empty($fondoPlantillaBase64))
            <img src="{{ $fondoPlantillaBase64 }}" class="fondo-frame" alt="">
        @endif

        <div class="contenido-carta">
            @foreach($bloquesRender as $bloque)
                @if(empty($bloque['visible']))
                    @continue
                @endif
                @php
                    $codB = strtoupper((string) ($bloque['codigo_bloque'] ?? ''));
                    $alinCss = strtolower((string) ($bloque['codigo_alineacion'] ?? 'center'));
                    if (!in_array($alinCss, ['left', 'center', 'right'], true)) {
                        $alinCss = 'center';
                    }
                    $escala = max(70, min(160, (int) ($bloque['escala_fuente'] ?? 100)));
                    $mtMm = max(0, min(30, (int) ($bloque['margen_superior_mm'] ?? 3)));
                    $etqPers = trim((string) ($bloque['etiqueta_personalizada'] ?? ''));
                    $styleBox = "text-align: {$alinCss}; margin-top: {$mtMm}mm; font-size: {$escala}%;";
                @endphp

                @if($codB === 'ENCABEZADO_LOGOS')
                    <div style="margin-top: {{ $mtMm }}mm; margin-bottom: 2mm;">
                        <table class="header-logos-table">
                            <tr>
                                <td style="width: 58%; text-align: left;">
                                    @if(!empty($encabezadoPlantillaBase64))
                                        <img src="{{ $encabezadoPlantillaBase64 }}" style="height: {{ $esHorizontal ? '34px' : '38px' }}; width: auto;" alt="SEP · TecNM">
                                    @elseif(!empty($logoTecnmBase64))
                                        <img src="{{ $logoTecnmBase64 }}" style="height: {{ $esHorizontal ? '34px' : '38px' }}; width: auto;" alt="TecNM">
                                    @endif
                                </td>
                                <td style="width: 42%; text-align: right;">
                                    @if(!empty($logoItnnBase64))
                                        <img src="{{ $logoItnnBase64 }}" style="height: {{ $esHorizontal ? '38px' : '42px' }}; vertical-align: middle; margin-right: 8px;" alt="ITNN">
                                    @endif
                                    @if(!empty($logoRetoBase64))
                                        <img src="{{ $logoRetoBase64 }}" style="height: {{ $esHorizontal ? '40px' : '44px' }}; vertical-align: middle;" alt="Reto Iguana">
                                    @endif
                                </td>
                            </tr>
                        </table>
                    </div>
                @elseif($codB === 'INSTITUCION_SEDE')
                    <div style="{{ $styleBox }}">
                        @if($etqPers !== '')
                            <div class="titulo-inst-2">{{ $etqPers }}</div>
                        @else
                            <div class="titulo-inst-1">Tecnológico Nacional de México</div>
                            <div class="titulo-inst-2">Instituto Tecnológico del Norte de Nayarit</div>
                        @endif
                        <div class="subtitulo-inst">Sede Oficial Ruiz, Nayarit · {{ $nombreConvocatoria ?? 'Olimpiada Regional del Conocimiento Reto Iguana 2027' }}</div>
                    </div>
                @elseif($codB === 'ENCABEZADO_TEXTO')
                    <div style="{{ $styleBox }}">
                        <div class="otorgamiento">{{ $etqPers !== '' ? $etqPers : ($encabezadoTexto ?? 'EL INSTITUTO TECNOLÓGICO DEL NORTE DE NAYARIT OTORGA EL PRESENTE') }}</div>
                    </div>
                @elseif($codB === 'TITULO_DOCUMENTO')
                    <div style="{{ $styleBox }}">
                        <div class="gran-titulo">{{ $etqPers !== '' ? $etqPers : ($tituloDocumento ?? 'RECONOCIMIENTO') }}</div>
                        <div class="subtitulo-doc">{{ $subtituloTipoDoc ?? 'Reconocimiento Oficial de Participación Académica' }}</div>
                    </div>
                @elseif($codB === 'DESTINATARIO')
                    <div style="{{ $styleBox }}">
                        <div class="leyenda-participante">{{ $etqPers !== '' ? $etqPers : ($prefijoParticipante ?? 'Al alumno participante:') }}</div>
                        @if(!empty($fotoAlumnoBase64))
                            <div style="margin-bottom: 2mm;">
                                <img src="{{ $fotoAlumnoBase64 }}" style="width: 42px; height: 48px; object-fit: cover; border-radius: 4px; display: inline-block;" alt="Participante">
                            </div>
                        @endif
                        <div class="nombre-alumno">{{ $nombreAlumno }}</div>
                        <div class="identidad-linea">CURP: {{ $curp }} · Folio de Participante: {{ $folioParticipanteHex ?? $folio }}</div>
                    </div>
                @elseif($codB === 'MOTIVO_MERITO')
                    <div style="{{ $styleBox }}">
                        <div class="motivo-texto" style="text-align: {{ $alinCss }};">
                            {{ $etqPers !== '' ? $etqPers : ($cuerpoTexto ?? 'Por su comprometida y destacada participación académica representando dignamente a su institución educativa:') }}
                        </div>
                    </div>
                @elseif($codB === 'PLANTEL_ADSCRIPCION')
                    <div style="{{ $styleBox }}">
                        @if(!empty($logoPlantelBase64))
                            <img src="{{ $logoPlantelBase64 }}" style="max-height: 24px; max-width: 44px; vertical-align: middle; margin-right: 6px; display: inline-block;" alt="Escudo Escuela">
                        @endif
                        <span class="plantel-nombre" style="vertical-align: middle;">{{ $nombrePlantel }}</span>
                        <div class="plantel-meta">
                            CCT: <strong>{{ $clavePlantel }}</strong> · {{ $subsistemaPlantel ?? 'Educación Media Superior' }} · {{ $municipioPlantel }}, Nayarit
                        </div>
                    </div>
                @elseif($codB === 'TEXTO_LEGAL')
                    <div style="{{ $styleBox }}">
                        <div class="motivo-texto" style="font-size: 8.8pt; text-align: {{ $alinCss }};">
                            @if($etqPers !== '')
                                {{ $etqPers }}
                            @elseif(!empty($piePaginaTexto))
                                {!! app(\App\Services\HtmlSanitizerService::class)->sanitizar((string) $piePaginaTexto) !!}
                            @else
                                En el marco de la <strong>{{ $nombreConvocatoria ?? 'Olimpiada Regional del Conocimiento Reto Iguana 2027' }}</strong>, demostrando excelencia académica, ética y talento científico en los Ejes de Conocimiento Oficiales del certamen.
                            @endif
                        </div>
                        <div class="fecha-sede">Ruiz, Nayarit, a {{ $fechaExpedicion }}</div>
                    </div>
                @elseif($codB === 'FIRMAS_Y_QR')
                    <div style="margin-top: {{ $mtMm }}mm;">
                        <table class="firmas-table">
                            <tr>
                                <td style="width: 22%; text-align: left;">
                                    @if(!empty($qrBase64))
                                        <img src="{{ $qrBase64 }}" style="width: 72px; height: 72px; border: 1px solid #e2e8f0; padding: 2px; background: #fff;" alt="QR Validación Oficial">
                                        <div style="font-size: 5.8pt; font-weight: bold; color: #475569; margin-top: 2px; text-transform: uppercase;">Validación Pública QR</div>
                                    @endif
                                </td>
                                <td style="width: {{ !empty($nombreFirmante2) ? '30%' : '56%' }}; text-align: center;">
                                    <div style="height: 46px; text-align: center;">
                                        @if(!empty($firmaDirectorBase64))
                                            <img src="{{ $firmaDirectorBase64 }}" style="max-height: 44px; max-width: 155px; display: inline-block;" alt="Firma Dirección ITNN">
                                        @endif
                                    </div>
                                    <div style="width: 78%; height: 1px; background: #94a3b8; margin: 1mm auto;"></div>
                                    <div class="cargo-firma">{{ $nombreDirector ?? 'Dirección General ITNN' }}</div>
                                    <div class="inst-firma">{{ $cargoDirector ?? 'Director del Instituto Tecnológico del Norte de Nayarit' }}</div>
                                </td>
                                @if(!empty($nombreFirmante2))
                                    <td style="width: 28%; text-align: center;">
                                        <div style="height: 46px; text-align: center;"></div>
                                        <div style="width: 78%; height: 1px; background: #94a3b8; margin: 1mm auto;"></div>
                                        <div class="cargo-firma">{{ $nombreFirmante2 }}</div>
                                        <div class="inst-firma">{{ $cargoFirmante2 ?? 'Comité Evaluador' }}</div>
                                    </td>
                                @endif
                                <td style="width: {{ !empty($nombreFirmante2) ? '20%' : '22%' }}; text-align: right;" class="info-cripto">
                                    <div style="font-weight: bold; color: {{ $colPrim }}; font-size: 7pt;">Certificación Digital ITNN</div>
                                    <div>Sello: {{ substr($selloHash, 0, 16) }}...</div>
                                    <div>Fase: {{ str_replace('_', ' ', (string) ($faseEvento ?? 'FASE 1')) }}</div>
                                    <div>Sede: Ruiz, Nayarit</div>
                                </td>
                            </tr>
                        </table>
                    </div>
                @elseif($codB === 'PIE_VALIDACION')
                    <div style="margin-top: {{ $mtMm }}mm;">
                        <div class="registro-pie-box">
                            <table class="registro-grid">
                                <tr>
                                    <td style="width: 27%;">
                                        <span class="reg-lbl">Libro Maestro</span>
                                        <span class="reg-val">Libro {{ $numeroLibro ?? 2027 }} · Hoja {{ $numeroHoja ?? 1 }} · Reg. {{ $numeroRegistroHoja ?? 1 }}</span>
                                    </td>
                                    <td style="width: 27%;">
                                        <span class="reg-lbl">Folio del Documento</span>
                                        <span class="reg-mono">{{ $folio }}</span>
                                    </td>
                                    <td style="width: 23%;">
                                        <span class="reg-lbl">Folio de Participante</span>
                                        <span class="reg-mono">{{ $folioParticipanteHex ?? $folio }}</span>
                                    </td>
                                    <td style="width: 23%;">
                                        <span class="reg-lbl">Fecha · Tipo</span>
                                        <span class="reg-val">{{ $fechaExpedicion }} · {{ $tipoDestinatario ?? 'ALUMNO' }}</span>
                                    </td>
                                </tr>
                            </table>
                            <div class="url-verif">Verificación oficial: {{ $urlVerifFinal }}</div>
                        </div>
                        <div class="pie-grafico">
                            @if(!empty($piePlantillaBase64))
                                <img src="{{ $piePlantillaBase64 }}" style="width: 100%; max-height: 38px; object-fit: contain;" alt="Pie Institucional TecNM">
                            @else
                                <div style="font-size: 6.6pt; color: #64748b;">
                                    <strong>Instituto Tecnológico del Norte de Nayarit (TecNM)</strong> · {{ $domicilioItnn ?? 'Carretera Ruiz - San Pedro Km 3.5, Ruiz, Nayarit' }} · Tel. {{ $telefonoItnn ?? '319 233 0440' }}
                                </div>
                            @endif
                        </div>
                    </div>
                @endif
            @endforeach
        </div>
    </div>
    @endif
</body>
</html>
