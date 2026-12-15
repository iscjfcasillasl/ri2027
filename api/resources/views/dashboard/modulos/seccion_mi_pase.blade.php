@php
    $curp = (string) ($user?->curp ?? 'DEMO010101HNNSAL01');
    $pase = \Illuminate\Support\Facades\DB::table('vw_mision_instinto_pase_oficial')
        ->where('curp', $curp)
        ->first();

    $n1Completado = (bool) ($pase?->n1_completado ?? false);
    $nombreCompleto = $pase?->nombre_completo ?? ($user?->name ?? 'Estudiante Participante');
    $folioPase = $pase?->folio_pase ?? 'Pendiente de acreditación';
    $plantelNombre = $pase?->nombre_plantel ?? 'Sin plantel asignado';
    $clavePlantel = $pase?->clave_plantel ?? ($user?->clave_plantel_asignada ?? 'Sin CCT');
    $semestre = $pase?->semestre ?? 'Por asignar';
    $numeroControl = $pase?->numero_control_ems ?? 'Por asignar';
    $fechaPase = $pase?->fecha_pase ?? null;

    $paseDirectoDoc = \Illuminate\Support\Facades\DB::table('vw_documentos_expedidos_detalle')
        ->where('curp_destinatario', $curp)
        ->where('codigo_tipo_documento', 'PASE_DIRECTO_ITNN')
        ->first();
@endphp

<div class="space-y-6" id="moduloMiPaseDashboard">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 border-b border-slate-200">
        <div>
            <span class="ri-section-kicker">Acreditación Oficial · Reto Iguana 2027</span>
            <h2 class="ri-section-title text-xl sm:text-2xl font-black text-slate-900 flex items-center gap-2.5">
                <i class="fas fa-id-card text-teal-600"></i>
                <span>Mi Pase Oficial a la Olimpiada</span>
            </h2>
            <p class="ri-help text-xs sm:text-sm text-slate-600">
                Consulta e imprime tu pase oficial directamente desde tu panel sin abrir ventanas externas.
            </p>
        </div>
        <div class="flex items-center gap-2 shrink-0 flex-wrap">
            @if($paseDirectoDoc)
                <a href="{{ route('reconocimiento.pdf', ['folio' => $paseDirectoDoc->folio_documento]) }}" class="ri-btn ri-btn-primary text-xs cursor-pointer shadow-md inline-flex items-center gap-1.5" title="Descargar Acreditación Oficial de Pase Directo al ITNN">
                    <i class="fas fa-file-pdf"></i>
                    <span>Descargar Pase Directo (PDF)</span>
                </a>
            @endif
            @if($n1Completado)
                <button type="button" onclick="window.print()" class="ri-btn ri-btn-outline text-xs cursor-pointer">
                    <i class="fas fa-print mr-1.5"></i> Imprimir Credencial
                </button>
            @endif
            <button type="button" onclick="cargarModuloAsincrono('mision-instinto')" class="ri-btn ri-btn-ghost text-xs cursor-pointer">
                <i class="fas fa-gamepad mr-1.5"></i> Ir a Misión Instinto
            </button>
        </div>
    </div>

    @include('partials.centro-documentos-alumno', ['user' => $user])

    @if($paseDirectoDoc)
        <!-- Acreditación Oficial de Pase Directo al ITNN (PLA-128) -->
        <div class="ri-card p-6 sm:p-8 rounded-3xl border-2 border-emerald-500/40 bg-gradient-to-r from-emerald-50/90 via-teal-50/80 to-white dark:from-emerald-950/40 dark:via-teal-950/30 dark:to-slate-900 shadow-xl space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-center gap-4">
                    <div class="size-16 rounded-2xl bg-emerald-600 text-white flex items-center justify-center text-3xl shadow-lg shrink-0">
                        <i class="fas fa-award"></i>
                    </div>
                    <div>
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-black bg-emerald-100 text-emerald-800 dark:bg-emerald-900/60 dark:text-emerald-200 border border-emerald-300">
                            <i class="fas fa-check-double"></i> Pase Directo Autorizado
                        </span>
                        <h3 class="text-xl sm:text-2xl font-black text-slate-900 dark:text-white mt-1">
                            Acreditación Oficial de Pase Directo al ITNN
                        </h3>
                        <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300">
                            Documento oficial con validez jurídica que certifica tu ingreso directo al Instituto Tecnológico del Norte de Nayarit sin presentar examen de admisión adicional.
                        </p>
                    </div>
                </div>
                <div class="flex items-center gap-2 shrink-0 flex-wrap">
                    <a href="{{ route('reconocimiento.pdf', ['folio' => $paseDirectoDoc->folio_documento]) }}" class="ri-btn ri-btn-primary text-xs px-4 py-2.5 inline-flex items-center gap-2 shadow-md">
                        <i class="fas fa-download"></i>
                        <span>Descargar PDF</span>
                    </a>
                    <a href="{{ url('/verificar-documento/' . $paseDirectoDoc->folio_documento) }}" target="_blank" class="ri-btn ri-btn-outline text-xs px-4 py-2.5 inline-flex items-center gap-1.5">
                        <i class="fas fa-qrcode"></i>
                        <span>Verificar QR</span>
                    </a>
                </div>
            </div>
            <div class="pt-3 border-t border-emerald-200 dark:border-emerald-800/50 flex flex-wrap items-center justify-between gap-3 text-xs font-mono">
                <span class="text-slate-700 dark:text-slate-300 font-bold">FOLIO: <strong class="text-emerald-700 dark:text-emerald-400">{{ $paseDirectoDoc->folio_documento }}</strong></span>
                <span class="text-slate-500 truncate max-w-md" title="{{ $paseDirectoDoc->sello_digital_hash }}">SELLO: {{ substr($paseDirectoDoc->sello_digital_hash, 0, 28) }}...</span>
                <span class="text-slate-500 font-sans">Expedición: {{ date('d/m/Y', strtotime($paseDirectoDoc->fecha_expedicion)) }}</span>
            </div>
        </div>
    @endif

    @if(!$n1Completado)
        <div class="ri-card p-6 sm:p-8 rounded-3xl border border-amber-300 dark:border-amber-800 bg-amber-50/70 dark:bg-amber-950/30 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                <div class="size-16 rounded-2xl bg-white dark:bg-slate-800 border border-amber-200 dark:border-amber-700 p-1.5 flex items-center justify-center shrink-0">
                    <img src="{{ asset('images/optimized/teki-oficial.webp') }}"
                         alt="Tekí"
                         class="size-12 object-contain"
                         data-ri-fallback-src="{{ asset('images/optimized/logo-iguana.webp') }}">
                </div>
                <div class="space-y-1 flex-1">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-200/70 text-amber-900 dark:bg-amber-900/60 dark:text-amber-200">
                        <i class="fas fa-hourglass-half"></i> Primer paso pendiente
                    </span>
                    <h3 class="text-lg font-black text-slate-900 dark:text-white">Tu pase aún no se ha desbloqueado</h3>
                    <p class="text-xs sm:text-sm text-slate-700 dark:text-slate-300 leading-relaxed">
                        Completa el <strong>Nivel 1 de Misión Instinto</strong> junto a Tekí para acreditar tu participación y generar tu pase con código QR aquí mismo.
                    </p>
                </div>
            </div>

            <div class="pt-2">
                <button type="button" onclick="cargarModuloAsincrono('mision-instinto')"
                   class="ri-btn ri-btn-primary text-xs sm:text-sm inline-flex items-center gap-2 cursor-pointer">
                    <i class="fas fa-play"></i>
                    <span>Iniciar Misión Instinto (Nivel 1)</span>
                </button>
            </div>
        </div>
    @else
        <div class="ri-card p-6 sm:p-8 rounded-3xl border border-slate-200 bg-white shadow-md space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-5 border-b border-slate-200">
                <div class="flex items-center gap-3">
                    <img src="{{ asset('images/optimized/logo-tecnm.webp') }}" alt="TecNM" class="h-10 w-auto object-contain">
                    <img src="{{ asset('images/optimized/logo-itnn.webp') }}" alt="ITNN" class="h-10 w-auto object-contain">
                </div>
                <div class="text-left sm:text-right">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                        <i class="fas fa-check-circle"></i> Acreditación Oficial Fase 1
                    </span>
                    <p class="text-[11px] text-slate-500 mt-1 font-medium">Convocatoria Oficial Reto Iguana 2027</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 items-center">
                <div class="flex flex-col items-center text-center p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-2">
                    <img src="{{ asset('images/optimized/teki-oficial.webp') }}"
                         alt="Tekí"
                         class="size-24 object-contain">
                    <span class="px-3 py-1 rounded-full text-[11px] font-bold bg-amber-100 text-amber-900">
                        Nivel 1 Completado
                    </span>
                    <p class="text-[11px] text-slate-600 font-medium">Pase Personal Intransferible</p>
                </div>

                <div class="md:col-span-2 space-y-4">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-teal-700">Sustentante Acreditado</span>
                        <h3 class="text-xl sm:text-2xl font-black text-slate-900 uppercase mt-0.5">{{ $nombreCompleto }}</h3>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                            <span class="text-[10px] font-bold uppercase text-slate-500 block">CURP</span>
                            <span class="font-mono font-bold text-slate-900">{{ $curp }}</span>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                            <span class="text-[10px] font-bold uppercase text-slate-500 block">Folio del Pase</span>
                            <span class="font-mono font-bold text-teal-700">{{ $folioPase }}</span>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 sm:col-span-2">
                            <span class="text-[10px] font-bold uppercase text-slate-500 block">Plantel de Procedencia</span>
                            <span class="font-bold text-slate-900 block">{{ $plantelNombre }}</span>
                            <span class="text-[11px] text-slate-500">Clave: {{ $clavePlantel }} · Semestre: {{ $semestre }} · Matrícula: {{ $numeroControl }}</span>
                        </div>
                    </div>

                    <div class="flex items-center gap-4 p-4 rounded-2xl bg-slate-50 border border-slate-200">
                        <div class="size-20 bg-white p-1.5 rounded-xl border border-slate-200 shrink-0 flex items-center justify-center">
                            <img src="{{ route('reconocimiento.qr', ['folio' => $folioPase]) }}"
                                 alt="Código QR de verificación oficial"
                                 class="w-full h-full object-contain">
                        </div>
                        <div class="text-xs space-y-1">
                            <p class="font-bold text-slate-900">Registro Validado en Libro Maestro ITNN</p>
                            <p class="text-slate-600 leading-relaxed">
                                Acredita tu acceso oficial a la Olimpiada del Conocimiento Reto Iguana 2027. Folio de Participante: <strong class="font-mono text-teal-800">{{ $pase->folio_participante_hex ?? $folioPase }}</strong> · Fecha de emisión: {{ $fechaPase ?? date('d/m/Y') }}.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
