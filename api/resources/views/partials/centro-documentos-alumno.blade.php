@php
    $usuarioCentro = $user ?? auth()->user();
    $curpCentro = strtoupper(trim((string) ($usuarioCentro->curp ?? '')));
    $correoDefaultCentro = trim((string) ($usuarioCentro->correo_acceso ?? $usuarioCentro->email ?? ''));
    $ocultarBotonReconocimiento = (bool) ($ocultarBotonReconocimiento ?? false);
    $folioServiceCentro = app(\App\Services\FolioHexadecimalService::class);
    $documentosCentro = [];

    if ($curpCentro !== '') {
        try {
            $docsExp = \Illuminate\Support\Facades\DB::table('vw_documentos_expedidos_detalle')
                ->where('curp_destinatario', $curpCentro)
                ->whereIn('codigo_estado', ['EMITIDO', 'ACTIVO'])
                ->orderByDesc('fecha_expedicion')
                ->get();

            $foliosVistos = [];
            foreach ($docsExp as $docItem) {
                $folioDocItem = trim((string) ($docItem->folio_documento ?? ''));
                if ($folioDocItem === '' || isset($foliosVistos[$folioDocItem])) {
                    continue;
                }
                $foliosVistos[$folioDocItem] = true;

                $tipoCodItem = strtoupper(trim((string) ($docItem->codigo_tipo_documento ?? 'CONSTANCIA_PARTICIPANTE')));
                $etiquetaTipo = match ($tipoCodItem) {
                    'PASE_DIRECTO_ITNN' => 'Certificado Oficial de Admisión y Pase Directo al ITNN',
                    'DIPLOMA_GANADOR' => 'Diploma de Excelencia Académica',
                    default => 'Reconocimiento Oficial de Participación',
                };

                $partHex = trim((string) ($docItem->folio_registro_participante ?? ''));
                if ($partHex === '' || !preg_match('/^RI27-[0-9A-F]{8}$/', $partHex)) {
                    $partHex = 'RI27-' . strtoupper(substr(md5($curpCentro . '|RI27'), 0, 8));
                }

                $libroNum = (int) ($docItem->numero_libro ?? 2027);
                $hojaNum = max(1, (int) ($docItem->numero_hoja ?? 1));
                $regNum = max(1, (int) ($docItem->numero_registro_hoja ?? 1));
                $folioUrlHexItem = $folioServiceCentro->codificarFolioUrlHex($folioDocItem);

                $documentosCentro[] = [
                    'folio' => $folioDocItem,
                    'tipo_label' => $etiquetaTipo,
                    'titulo' => $etiquetaTipo . ' · ' . $folioDocItem,
                    'folio_participante' => $partHex,
                    'libro' => 'Libro ' . $libroNum . ' · Hoja ' . str_pad((string) $hojaNum, 3, '0', STR_PAD_LEFT) . ' · Reg. ' . str_pad((string) $regNum, 2, '0', STR_PAD_LEFT),
                    'fecha' => !empty($docItem->fecha_expedicion) ? \Carbon\Carbon::parse($docItem->fecha_expedicion)->format('d/m/Y H:i') : date('d/m/Y H:i'),
                    'pdf_url' => route('reconocimiento.pdf', ['folio' => $folioDocItem]),
                    'verify_url' => route('verificar.documento', ['folio' => $folioUrlHexItem]),
                ];
            }

            $paseRowCentro = \Illuminate\Support\Facades\DB::table('vw_mision_instinto_pase_oficial')
                ->where('curp', $curpCentro)
                ->first();

            if ($paseRowCentro && !empty($paseRowCentro->folio_pase)) {
                $folioPaseCentro = trim((string) $paseRowCentro->folio_pase);
                if (!isset($foliosVistos[$folioPaseCentro])) {
                    $consecutivoHexC = hexdec(substr(md5($curpCentro), 0, 2)) + 1;
                    $hojaLibroC = (int) ceil($consecutivoHexC / 25.0);
                    $regHojaC = (($consecutivoHexC - 1) % 25) + 1;
                    $partHexC = trim((string) ($paseRowCentro->folio_participante_hex ?? ('RI27-' . strtoupper(substr(md5($curpCentro . '|RI27'), 0, 8)))));
                    $folioUrlHexPase = $folioServiceCentro->codificarFolioUrlHex($folioPaseCentro);

                    $documentosCentro[] = [
                        'folio' => $folioPaseCentro,
                        'tipo_label' => 'Carta Oficial de Aceptación y Pase — Fase 1 Virtual',
                        'titulo' => 'Carta Oficial de Aceptación y Pase · ' . $folioPaseCentro,
                        'folio_participante' => $partHexC,
                        'libro' => 'Libro 2027 · Hoja ' . str_pad((string) $hojaLibroC, 3, '0', STR_PAD_LEFT) . ' · Reg. ' . str_pad((string) $regHojaC, 2, '0', STR_PAD_LEFT),
                        'fecha' => !empty($paseRowCentro->fecha_pase) ? \Carbon\Carbon::parse($paseRowCentro->fecha_pase)->format('d/m/Y H:i') : date('d/m/Y H:i'),
                        'pdf_url' => route('reconocimiento.pdf', ['folio' => $folioPaseCentro]),
                        'verify_url' => route('verificar.documento', ['folio' => $folioUrlHexPase]),
                    ];
                }
            }
        } catch (\Throwable $e) {
            // Silencioso en caso de vistas no disponibles en pruebas unitarias aisladas
        }
    }

    $docInicialCentro = $documentosCentro[0] ?? null;
@endphp

<section id="centroDocumentosAlumno" class="ri-no-print bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
    <div class="bg-[#0d1b33] text-white px-5 py-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <p class="text-[11px] font-black uppercase tracking-widest text-[#ffcd65]">Expediente Digital · Descarga y Envío Oficial</p>
            <h3 class="text-base sm:text-lg font-black text-white flex items-center gap-2 mt-0.5">
                <i class="fas fa-envelope-open-text text-[#ffcd65]"></i>
                <span>Centro de Descarga y Envío de Documentos Oficiales</span>
            </h3>
        </div>
        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/10 text-[#ffcd65] text-xs font-bold shrink-0">
            <i class="fas fa-shield-alt"></i>
            <span>{{ count($documentosCentro) }} {{ count($documentosCentro) === 1 ? 'documento disponible' : 'documentos disponibles' }}</span>
        </span>
    </div>

    <div class="p-5 sm:p-6 space-y-5 bg-white text-slate-900">
        @if(empty($documentosCentro))
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 text-sm text-slate-700 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <p class="font-bold text-slate-900">Aún no cuentas con documentos foliados expedidos.</p>
                    <p class="text-xs text-slate-600 mt-0.5">Completa tu Etapa 1 en Misión Instinto o ingresa a la sección de Reconocimiento para generar tus folios oficiales.</p>
                </div>
                @if(!$ocultarBotonReconocimiento)
                    <button type="button" data-modulo-destino="reconocimiento" id="btnIrGenerarReconocimientoCentro" class="ri-btn ri-btn-primary text-xs shrink-0 cursor-pointer">
                        <i class="fas fa-award mr-1.5"></i> Ir a Mi Reconocimiento
                    </button>
                @endif
            </div>
        @else
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-end">
                <div class="lg:col-span-6 space-y-1.5">
                    <label for="docElegidoSelect" class="block text-xs font-black uppercase tracking-wider text-slate-700">
                        1. Selecciona el documento oficial que deseas descargar o enviar
                    </label>
                    <select id="docElegidoSelect" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm font-semibold text-slate-900 focus:border-[#0f766e] focus:ring-2 focus:ring-[#0f766e]/20">
                        @foreach($documentosCentro as $idx => $docC)
                            <option
                                value="{{ $docC['folio'] }}"
                                data-tipo="{{ $docC['tipo_label'] }}"
                                data-participante="{{ $docC['folio_participante'] }}"
                                data-libro="{{ $docC['libro'] }}"
                                data-fecha="{{ $docC['fecha'] }}"
                                data-pdf="{{ $docC['pdf_url'] }}"
                                data-verify="{{ $docC['verify_url'] }}"
                                {{ $idx === 0 ? 'selected' : '' }}
                            >
                                {{ $docC['titulo'] }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-6 space-y-1.5">
                    <label for="docCorreoDestino" class="block text-xs font-black uppercase tracking-wider text-slate-700">
                        2. Correo electrónico destinatario (incluye logos oficiales del ITNN y del Evento)
                    </label>
                    <div class="flex flex-col sm:flex-row gap-2">
                        <input
                            type="email"
                            id="docCorreoDestino"
                            value="{{ $correoDefaultCentro }}"
                            placeholder="estudiante@correo.com"
                            class="flex-1 rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm font-medium text-slate-900 focus:border-[#0f766e] focus:ring-2 focus:ring-[#0f766e]/20"
                        >
                        <button
                            type="button"
                            id="btnEnviarDocCorreo"
                            data-endpoint="{{ route('estudiante.documento.enviar_correo') }}"
                            title="Enviar documento oficial a este correo"
                            class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-[#0d1b33] hover:bg-[#0f4c5c] text-white text-xs sm:text-sm font-black shadow-sm transition cursor-pointer shrink-0"
                        >
                            <x-ui.heroicon name="paper-airplane" class="w-4 h-4 text-[#ffcd65]" />
                            <span>Enviar</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Metadatos del documento seleccionado y descarga directa -->
            <div class="rounded-xl bg-slate-50 border border-slate-200 p-4 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 flex-1">
                    <div>
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-500">Folio del Documento</p>
                        <p id="docPreviewFolio" class="text-xs sm:text-sm font-mono font-black text-slate-900 mt-0.5">{{ $docInicialCentro['folio'] }}</p>
                    </div>
                    <div>
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-500">Folio de Participante</p>
                        <p id="docPreviewParticipante" class="text-xs sm:text-sm font-mono font-bold text-slate-800 mt-0.5">{{ $docInicialCentro['folio_participante'] }}</p>
                    </div>
                    <div>
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-500">Libro Maestro y Fecha</p>
                        <p id="docPreviewLibro" class="text-xs font-bold text-slate-800 mt-0.5">{{ $docInicialCentro['libro'] }} · {{ $docInicialCentro['fecha'] }}</p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <a
                        id="btnDescargarDocElegido"
                        href="{{ $docInicialCentro['pdf_url'] }}"
                        title="Descargar documento oficial en PDF"
                        class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-[#0f766e] hover:bg-[#0f4c5c] text-white text-xs sm:text-sm font-black shadow-sm transition cursor-pointer"
                    >
                        <x-ui.heroicon name="arrow-down-tray" class="w-4 h-4" />
                        <span>Descargar PDF</span>
                    </a>
                    <a
                        id="btnVerificarDocElegido"
                        href="{{ $docInicialCentro['verify_url'] }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        title="Verificar autenticidad mediante código QR"
                        aria-label="Verificar autenticidad QR"
                        class="inline-flex items-center justify-center gap-1.5 px-3 py-2.5 rounded-xl bg-white border border-slate-300 hover:bg-slate-100 text-slate-800 text-xs font-bold transition cursor-pointer"
                    >
                        <x-ui.heroicon name="qr-code" class="w-4 h-4 text-[#0f766e]" />
                        <span>QR</span>
                    </a>
                </div>
            </div>

            <div id="docCorreoFeedback" class="hidden rounded-xl px-4 py-3 text-xs sm:text-sm font-semibold" role="status" aria-live="polite"></div>
        @endif
    </div>
</section>

<script>
(function () {
    const selectDoc = document.getElementById('docElegidoSelect');
    const previewFolio = document.getElementById('docPreviewFolio');
    const previewPart = document.getElementById('docPreviewParticipante');
    const previewLibro = document.getElementById('docPreviewLibro');
    const btnDescargar = document.getElementById('btnDescargarDocElegido');
    const btnVerificar = document.getElementById('btnVerificarDocElegido');
    const btnEnviar = document.getElementById('btnEnviarDocCorreo');
    const inputCorreo = document.getElementById('docCorreoDestino');
    const feedback = document.getElementById('docCorreoFeedback');
    const btnGenerar = document.getElementById('btnIrGenerarReconocimientoCentro');

    if (btnGenerar && typeof window.cargarModuloAsincrono === 'function') {
        btnGenerar.addEventListener('click', function () {
            window.cargarModuloAsincrono('reconocimiento');
        });
    }

    function actualizarVistaDocumentoSeleccionado() {
        if (!selectDoc || selectDoc.selectedIndex < 0) return;
        const opt = selectDoc.options[selectDoc.selectedIndex];
        if (!opt) return;

        if (previewFolio) previewFolio.textContent = opt.value || '';
        if (previewPart) previewPart.textContent = opt.getAttribute('data-participante') || '';
        if (previewLibro) {
            const libro = opt.getAttribute('data-libro') || '';
            const fecha = opt.getAttribute('data-fecha') || '';
            previewLibro.textContent = libro + (fecha ? ' · ' + fecha : '');
        }
        if (btnDescargar && opt.getAttribute('data-pdf')) {
            btnDescargar.href = opt.getAttribute('data-pdf');
        }
        if (btnVerificar && opt.getAttribute('data-verify')) {
            btnVerificar.href = opt.getAttribute('data-verify');
        }
    }

    function mostrarFeedback(esExito, mensaje) {
        if (!feedback) return;
        feedback.classList.remove('hidden', 'bg-emerald-50', 'border', 'border-emerald-200', 'text-emerald-900', 'bg-rose-50', 'border-rose-200', 'text-rose-900');
        if (esExito) {
            feedback.classList.add('bg-emerald-50', 'border', 'border-emerald-200', 'text-emerald-900');
        } else {
            feedback.classList.add('bg-rose-50', 'border', 'border-rose-200', 'text-rose-900');
        }
        feedback.textContent = mensaje;
    }

    if (selectDoc) {
        selectDoc.addEventListener('change', actualizarVistaDocumentoSeleccionado);
        actualizarVistaDocumentoSeleccionado();
    }

    if (btnEnviar) {
        btnEnviar.addEventListener('click', async function () {
            if (!selectDoc || !selectDoc.value) {
                mostrarFeedback(false, 'Selecciona un documento oficial antes de enviarlo.');
                return;
            }
            const correo = inputCorreo ? String(inputCorreo.value || '').trim() : '';
            if (!correo) {
                mostrarFeedback(false, 'Ingresa un correo electrónico válido para enviar el documento.');
                if (inputCorreo) inputCorreo.focus();
                return;
            }

            const endpoint = btnEnviar.getAttribute('data-endpoint');
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

            btnEnviar.disabled = true;
            const textoOriginal = btnEnviar.querySelector('span');
            if (textoOriginal) textoOriginal.textContent = 'Enviando...';

            try {
                const resp = await fetch(endpoint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({
                        folio: selectDoc.value,
                        correo_destino: correo
                    })
                });

                const data = await resp.json().catch(function () { return {}; });
                if (resp.ok && data.success) {
                    mostrarFeedback(true, data.message || 'Documento enviado correctamente a tu correo electrónico.');
                } else {
                    mostrarFeedback(false, data.message || 'No fue posible enviar el documento por correo electrónico.');
                }
            } catch (err) {
                mostrarFeedback(false, 'Error de red al intentar enviar el documento por correo.');
            } finally {
                btnEnviar.disabled = false;
                if (textoOriginal) textoOriginal.textContent = 'Enviar';
            }
        });
    }
})();
</script>
