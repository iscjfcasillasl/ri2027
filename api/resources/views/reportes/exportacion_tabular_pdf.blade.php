<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>{{ $titulo }}</title>
    <style>
        @page {
            size: letter {{ $orientacion ?? 'landscape' }};
            margin: 1.2cm 1.4cm 1.6cm 1.4cm;
        }
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 9px;
            color: #1e293b;
            margin: 0;
            padding: 0;
        }
        .oficio-banner {
            width: 100%;
            border-bottom: 2.5px solid #0f766e;
            padding-bottom: 8px;
            margin-bottom: 10px;
        }
        .oficio-banner table {
            width: 100%;
            border-collapse: collapse;
        }
        .logo-cell {
            width: 16%;
            text-align: center;
            vertical-align: middle;
        }
        .logo-img {
            max-height: 44px;
            max-width: 95px;
        }
        .center-head {
            text-align: center;
            vertical-align: middle;
            padding: 0 8px;
        }
        .inst-name {
            font-size: 12px;
            font-weight: bold;
            color: #0d1b33;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }
        .inst-sub {
            font-size: 9px;
            font-weight: bold;
            color: #0f766e;
            margin-top: 2px;
        }
        .inst-lema {
            font-size: 7.5px;
            color: #64748b;
            margin-top: 2px;
        }
        .oficio-meta-bar {
            width: 100%;
            background-color: #f8fafc;
            border: 1px solid #cbd5e1;
            border-left: 4px solid #bc955c;
            padding: 6px 10px;
            margin-bottom: 10px;
        }
        .oficio-meta-bar table {
            width: 100%;
            border-collapse: collapse;
        }
        .oficio-meta-bar td {
            font-size: 8px;
            color: #334155;
            padding: 1px 0;
        }
        .resumen-box {
            margin-bottom: 10px;
            border: 1px solid #cbd5e1;
            background-color: #f0fdfa;
            padding: 7px 10px;
        }
        .resumen-title {
            font-size: 8.5px;
            font-weight: bold;
            color: #0f766e;
            text-transform: uppercase;
            margin-bottom: 4px;
        }
        .resumen-item {
            font-size: 8px;
            color: #1e293b;
            margin-bottom: 2px;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 4px;
        }
        table.data-table th {
            background-color: #0d1b33;
            color: #ffffff;
            font-size: 7.5px;
            font-weight: bold;
            text-transform: uppercase;
            padding: 5px 6px;
            border: 1px solid #1e293b;
            text-align: left;
        }
        table.data-table td {
            padding: 4px 6px;
            border: 1px solid #cbd5e1;
            font-size: 8px;
            vertical-align: top;
        }
        table.data-table tr:nth-child(even) td {
            background-color: #f8fafc;
        }
        .firma-section {
            margin-top: 16px;
            page-break-inside: avoid;
            width: 100%;
        }
        .firma-card {
            width: 340px;
            margin: 0 auto;
            text-align: center;
            border-top: 1px solid #e2e8f0;
            padding-top: 8px;
        }
        .firma-atentamente {
            font-size: 8px;
            font-weight: bold;
            color: #0d1b33;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            margin-bottom: 4px;
        }
        .firma-img {
            max-height: 46px;
            max-width: 180px;
            margin: 2px auto;
        }
        .firma-nombre {
            font-size: 9px;
            font-weight: bold;
            color: #0f172a;
            border-top: 1px solid #334155;
            padding-top: 3px;
            display: inline-block;
            min-width: 220px;
        }
        .firma-cargo {
            font-size: 7.5px;
            color: #475569;
            margin-top: 1px;
        }
        .firma-hash {
            font-family: monospace;
            font-size: 6.5px;
            color: #64748b;
            margin-top: 3px;
            word-break: break-all;
        }
        .footer {
            position: fixed;
            bottom: -18px;
            left: 0;
            right: 0;
            font-size: 7px;
            color: #64748b;
            border-top: 1px solid #cbd5e1;
            padding-top: 3px;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="oficio-banner">
        <table>
            <tr>
                <td class="logo-cell">
                    @if(!empty($logos['tecnm']))
                        <img src="{{ $logos['tecnm'] }}" class="logo-img" alt="TecNM">
                    @endif
                </td>
                <td class="center-head">
                    <div class="inst-name">{{ $institucion['nombre'] ?? 'Instituto Tecnológico del Norte de Nayarit' }}</div>
                    <div class="inst-sub">RETO IGUANA · ESTRATEGIA ACADÉMICA ESTATAL EMS · CLAVE CCT {{ $institucion['clave_plantel'] ?? '18DIT0005W' }}</div>
                    <div class="inst-lema">{{ $institucion['ubicacion'] ?? 'Ruiz, Nayarit' }} · Documento Oficial Emitido por Plataforma Institucional</div>
                </td>
                <td class="logo-cell">
                    @if(!empty($logos['itnn']))
                        <img src="{{ $logos['itnn'] }}" class="logo-img" alt="ITNN">
                    @elseif(!empty($logos['evento']))
                        <img src="{{ $logos['evento'] }}" class="logo-img" alt="Reto Iguana">
                    @endif
                </td>
            </tr>
        </table>
    </div>

    <div class="oficio-meta-bar">
        <table>
            <tr>
                <td style="width: 58%;">
                    <div><strong>ASUNTO:</strong> {{ mb_strtoupper($titulo, 'UTF-8') }}</div>
                    <div><strong>OFICIO N.°:</strong> <span style="font-family: monospace;">{{ $numeroOficio ?? ('OF-ITNN-RI-' . date('Ymd-His')) }}</span></div>
                </td>
                <td style="width: 42%; text-align: right;">
                    <div><strong>LUGAR Y FECHA:</strong> Ruiz, Nayarit a {{ $fecha }}</div>
                    <div><strong>REGISTROS EN ANEXO:</strong> {{ count($filas) }}</div>
                </td>
            </tr>
        </table>
    </div>

    @if(!empty($resumenEstrategico))
        <div class="resumen-box">
            <div class="resumen-title">Síntesis Ejecutiva de Indicadores Estratégicos</div>
            @foreach($resumenEstrategico as $itemRes)
                <div class="resumen-item">
                    <strong>{{ $itemRes['label'] ?? 'Indicador' }}:</strong> {{ $itemRes['valor'] ?? '' }}
                </div>
            @endforeach
        </div>
    @endif

    <table class="data-table">
        <thead>
            <tr>
                @foreach($encabezados as $h)
                    <th>{{ $h }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse($filas as $fila)
                <tr>
                    @foreach($fila as $val)
                        <td>{{ is_scalar($val) ? $val : '' }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ max(1, count($encabezados)) }}" style="text-align: center; padding: 14px; color: #64748b;">
                        No existen registros disponibles para el ámbito consultado en este corte.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="firma-section">
        <div class="firma-card">
            <div class="firma-atentamente">ATENTAMENTE · Excelencia en Educación Tecnológica</div>
            @if(!empty($logos['firma_director']))
                <div><img src="{{ $logos['firma_director'] }}" class="firma-img" alt="Firma Autoridad ITNN"></div>
            @endif
            <div class="firma-nombre">{{ $firmanteOficial['nombre'] ?? 'Dirección General del Instituto Tecnológico del Norte de Nayarit' }}</div>
            <div class="firma-cargo">{{ $firmanteOficial['cargo'] ?? 'Dirección del Plantel ITNN' }}</div>
            @if(!empty($firmanteOficial['hash_sha256']))
                <div class="firma-hash">Sello Digital Autógrafo SHA-256: {{ $firmanteOficial['hash_sha256'] }}</div>
            @endif
        </div>
    </div>

    <div class="footer">
        Oficio Digital Reto Iguana · TecNM Campus Norte de Nayarit ({{ $institucion['clave_plantel'] ?? '18DIT0005W' }}) · Generado el {{ $fecha }}
    </div>
</body>
</html>
