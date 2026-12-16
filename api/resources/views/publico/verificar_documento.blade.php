<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $qrConfig['titulo_portal'] ?? 'Verificación Oficial de Documentos' }} · Reto Iguana ITNN</title>
    <link rel="stylesheet" href="{{ asset('css/verificar-documento-v34.css') }}">
</head>
<body>
    <header class="top-header">
        <h1>{{ $qrConfig['titulo_portal'] ?? 'Verificación Oficial de Documentos' }}</h1>
        <p>{{ $qrConfig['subtitulo_portal'] ?? (($perfil['nombre_oficial'] ?? 'Instituto Tecnológico del Norte de Nayarit') . ' · Reto Iguana') }}</p>
    </header>

    <main class="container">
        <section class="card">
            <form method="GET" action="{{ route('verificar.documento') }}" class="search-form">
                <label for="inputCodigoVerificacion" class="sr-only">Folio oficial o código corto QR</label>
                <input
                    id="inputCodigoVerificacion"
                    type="text"
                    name="codigo"
                    class="search-input"
                    value="{{ $codigo }}"
                    placeholder="Ingresa el folio oficial o código corto QR (ej. RI-2027-DIPL-...)"
                    required
                >
                <button type="submit" class="search-btn">Verificar Autenticidad</button>
            </form>
        </section>

        @if($dictamen !== null)
            <section class="card">
                @if($dictamen === 'VIGENTE')
                    <div class="badge-row">
                        <span class="badge badge-vigente">DICTAMEN: VIGENTE</span>
                        @if(!empty($documento['es_sandbox']))
                            <span class="badge badge-sandbox">ENTORNO SANDBOX · PRUEBA</span>
                        @endif
                    </div>
                    @if(!empty($documento['es_sandbox']))
                        <div class="sandbox-notice">
                            <strong>Documento de Simulación Sandbox:</strong> El folio y el sello criptográfico coinciden con un registro válido del entorno aislado de pruebas Reto Iguana ITNN (sin validez oficial externa).
                        </div>
                    @else
                        <p>{{ $qrConfig['texto_vigente'] ?? 'Documento auténtico registrado en el Libro Maestro Oficial del ITNN.' }}</p>
                    @endif
                @elseif($dictamen === 'RECTIFICADO')
                    <div class="badge-row">
                        <span class="badge badge-rectificado">DICTAMEN: RECTIFICADO</span>
                        @if(!empty($documento['es_sandbox']))
                            <span class="badge badge-sandbox">ENTORNO SANDBOX · PRUEBA</span>
                        @endif
                    </div>
                    <p>{{ $qrConfig['texto_rectificado'] ?? 'Este documento fue sustituido mediante acta de rectificación oficial.' }}</p>
                @else
                    <span class="badge badge-invalido">DICTAMEN: NO VÁLIDO</span>
                    <p>{{ $qrConfig['texto_no_valido'] ?? 'El folio consultado no existe en el registro oficial o fue revocado.' }}</p>
                @endif

                @if($documento !== null)
                    <div class="grid">
                        <div class="field">
                            <div class="field-label">Folio Oficial</div>
                            <div class="field-value mono">{{ $documento['folio_principal'] }}</div>
                        </div>
                        <div class="field">
                            <div class="field-label">Tipo de Documento</div>
                            <div class="field-value">{{ $documento['tipo_documento_nombre'] ?? $documento['tipo_documento'] }}</div>
                        </div>
                        <div class="field">
                            <div class="field-label">Destinatario</div>
                            <div class="field-value">{{ $documento['destinatario_nombre'] }}</div>
                        </div>
                        @if(!empty($documento['plantel_nombre']))
                            <div class="field">
                                <div class="field-label">Plantel EMS</div>
                                <div class="field-value">{{ $documento['plantel_nombre'] }}</div>
                            </div>
                        @endif
                        @if(!empty($documento['convocatoria_nombre']))
                            <div class="field">
                                <div class="field-label">Convocatoria</div>
                                <div class="field-value">{{ $documento['convocatoria_nombre'] }}</div>
                            </div>
                        @endif
                        @if($qrConfig['mostrar_libro_hash'] ?? true)
                            <div class="field">
                                <div class="field-label">Registro en Libro Maestro</div>
                                <div class="field-value mono">{{ $documento['codigo_libro'] }} · Hoja {{ $documento['numero_hoja'] }} · Reg. {{ $documento['numero_registro_en_hoja'] }}</div>
                            </div>
                        @endif
                        <div class="field">
                            <div class="field-label">Fecha de Emisión</div>
                            <div class="field-value">{{ $documento['emitido_at'] }}</div>
                        </div>
                        @if($qrConfig['mostrar_libro_hash'] ?? true)
                            <div class="field">
                                <div class="field-label">Sello Criptográfico SHA-256</div>
                                <div class="field-value mono">{{ substr((string) $documento['sha256_documento'], 0, 24) }}...</div>
                            </div>
                        @endif
                    </div>

                    @if(!empty($documento['motivo_rectificacion']))
                        <div class="field field-mt">
                            <div class="field-label">Observación de Rectificación</div>
                            <div class="field-value">{{ $documento['motivo_rectificacion'] }}</div>
                        </div>
                    @endif

                    @if(($qrConfig['mostrar_preview_doc'] ?? true) && !empty($documento['codigo_corto_qr'] ?? $documento['folio_principal'] ?? ''))
                        <div class="actions-row">
                            <a href="{{ route('verificar.documento.constancia', ['folio' => $documento['codigo_corto_qr'] ?? $documento['folio_principal']]) }}" class="cert-link">
                                Ver Comprobante Oficial de Verificación
                            </a>
                        </div>
                    @endif
                @endif
            </section>
        @endif

        <p class="footer-note">
            {{ $qrConfig['pie_legal'] ?? 'Tecnológico Nacional de México · Campus Norte de Nayarit · Validación criptográfica SHA-256.' }}
        </p>
    </main>
</body>
</html>
