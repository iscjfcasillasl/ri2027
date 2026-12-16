{{-- Módulo Interactivo: Desafío de Razonamiento Lógico y Abstracción (Ancho completo, 0 scroll, CSP-safe · SPEC-036) --}}
@php
    $curp = (string) ($user?->curp ?? '');
    $evaluacion = \Illuminate\Support\Facades\DB::table('vw_evaluaciones_aspirantes')
        ->where('curp_alumno', $curp)
        ->where('codigo_tipo', 'IQ_LOGICO')
        ->orderBy('fecha_inicio', 'desc')
        ->first();

    if (!$evaluacion && $curp !== '') {
        try {
            $evaluacion = app(\App\Http\Controllers\PsicometricoEstudianteController::class)
                ->asegurarEvaluacionActiva($curp, 'IQ_LOGICO');
        } catch (\Throwable $e) {
            $evaluacion = null;
        }
    }

    $estaCompletada = ($evaluacion?->codigo_estado ?? '') === 'COMPLETADA';

    $reactivos = \Illuminate\Support\Facades\DB::table('vw_reactivos_psicometricos_catalogo')
        ->where('codigo_tipo', 'IQ_LOGICO')
        ->where('activo', 1)
        ->orderBy('orden', 'asc')
        ->get();

    $clavesReactivos = $reactivos->map(fn ($r) => $r->clave ?? $r->clave_reactivo_psi)->toArray();
    $opciones = \Illuminate\Support\Facades\DB::table('vw_opciones_psicometricas_catalogo')
        ->whereIn('clave_reactivo_psi', $clavesReactivos)
        ->orderBy('letra_opcion', 'asc')
        ->get()
        ->groupBy('clave_reactivo_psi');

    $respuestasGuardadas = [];
    if ($evaluacion) {
        $respuestasGuardadas = \Illuminate\Support\Facades\DB::table('vw_respuestas_aspirantes_psi')
            ->where('folio_evaluacion_psi', $evaluacion->folio_evaluacion_psi)
            ->pluck('letra_opcion_seleccionada', 'clave_reactivo_psi')
            ->toArray();
    }

    // SPEC-036: Retomar exactamente en el primer ejercicio sin responder (o conclusión si ya terminó)
    $totalReactivosIq = count($reactivos);
    $indiceInicialIq = 0;
    $abrirConclusionIq = false;
    if (!$estaCompletada && $totalReactivosIq > 0 && count($respuestasGuardadas) > 0) {
        $primerPendienteIq = null;
        foreach ($reactivos as $idxR => $rItem) {
            $kClave = $rItem->clave ?? $rItem->clave_reactivo_psi ?? '';
            if (!isset($respuestasGuardadas[$kClave])) {
                $primerPendienteIq = $idxR;
                break;
            }
        }
        if ($primerPendienteIq !== null) {
            $indiceInicialIq = $primerPendienteIq;
        } else {
            $indiceInicialIq = $totalReactivosIq - 1;
            $abrirConclusionIq = true;
        }
    }
@endphp

<div class="{{ $estaCompletada ? 'space-y-6 mi-neuro-scope' : 'h-[calc(100vh-116px)] max-h-[calc(100vh-116px)] overflow-hidden flex flex-col justify-between gap-2.5 w-full max-w-full mi-neuro-scope' }}" id="contenedorTestIq" data-mi-viewport-target data-hero-accent="bg-[#0d1b33]">

    <!-- Encabezado Compacto Icono-Primero -->
    <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-slate-200 dark:border-slate-800 shrink-0">
        <div class="flex items-center gap-2.5 min-w-0">
            <span class="size-8 rounded-xl bg-amber-50 dark:bg-amber-950/60 border border-amber-200 dark:border-amber-800 text-amber-600 dark:text-[#ffcd65] flex items-center justify-center shrink-0">
                <x-ui.heroicon name="light-bulb" class="w-4 h-4" />
            </span>
            <div class="min-w-0">
                <h2 class="text-base sm:text-lg font-black text-slate-900 dark:text-white leading-tight truncate">
                    Desafío de Razonamiento Lógico
                </h2>
                <p class="text-[11px] text-slate-600 dark:text-slate-300 truncate" data-mi-tts-target>
                    Patrones, lógica y secuencias a tu propio ritmo · puedes cambiar tu respuesta antes de terminar
                </p>
            </div>
        </div>
        <div class="flex items-center gap-1.5 shrink-0 flex-wrap">
            <button type="button" data-mi-toggle-dislexia aria-pressed="false" class="mi-neuro-pill" title="Lectura amigable para dislexia">
                <x-ui.heroicon name="document-text" class="w-4 h-4" />
                <span class="hidden sm:inline">Lectura fácil</span>
            </button>
            <button type="button" data-mi-toggle-tts aria-pressed="false" class="mi-neuro-pill" title="Escuchar pregunta en voz alta">
                <x-ui.heroicon name="speaker-wave" class="w-4 h-4" />
                <span class="hidden sm:inline">Escuchar</span>
            </button>
            <button type="button" data-mi-toggle-viewport data-mi-viewport-selector="#contenedorTestIq" aria-pressed="false" class="mi-neuro-pill" title="Fijar pantalla sin desplazamiento">
                <x-ui.heroicon name="arrows-pointing-out" class="w-4 h-4" />
                <span class="hidden sm:inline">Pantalla fija</span>
            </button>
            @if($estaCompletada)
                <span class="ri-badge ri-badge-gold font-bold text-[11px] inline-flex items-center gap-1">
                    <x-ui.heroicon name="trophy" class="w-3.5 h-3.5" />
                    <span>Completado</span>
                </span>
                <button type="button" data-iq-action="reiniciar" class="ri-btn ri-btn-outline text-xs cursor-pointer inline-flex items-center gap-1" title="Volver a presentar">
                    <x-ui.heroicon name="arrow-path" class="w-4 h-4" />
                    <span>Repetir</span>
                </button>
            @else
                <!-- Telemetría interna oculta (SPEC-036: cero cronómetros ni porcentajes visibles) -->
                <span id="telemetriaTiempoIq" class="hidden" aria-hidden="true"><span id="segundosEnPreguntaIq">0s</span></span>
                <span id="porcentajeIq" class="hidden" aria-hidden="true">0</span>
            @endif
        </div>
    </div>
    <link rel="stylesheet" href="{{ asset('css/mision-instinto-consola.css') }}?v={{ file_exists(public_path('css/mision-instinto-consola.css')) ? filemtime(public_path('css/mision-instinto-consola.css')) : '1' }}">
    <script src="{{ asset('js/mision-instinto/neuro-inclusion.js') }}" defer></script>

    @if($estaCompletada)
        <!-- VISTA DE RESULTADO DE RAZONAMIENTO LÓGICO -->
        <div class="space-y-6">
            <div class="mi-voc-hero-banner text-white p-6 sm:p-8 rounded-3xl shadow-xl border border-amber-500/30 relative overflow-hidden">
                <div class="relative z-10 flex flex-col sm:flex-row sm:items-center justify-between gap-6">
                    @php
                        $rawCiIq = (float) ($evaluacion->puntaje_obtenido ?? 0);
                        $ciNormalizadoIq = ($rawCiIq > 0 && $rawCiIq <= 35)
                            ? (int) round(85 + (min(1, $rawCiIq / 15) * 45))
                            : ($rawCiIq > 0 ? (int) round($rawCiIq) : 100);
                        $percentilEst = (float) ($evaluacion->percentil_estimado ?? min(99, max(50, 50 + (($ciNormalizadoIq - 85) / 45) * 49)));
                    @endphp
                    <div class="space-y-3">
                        <div class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full text-xs font-black uppercase text-[#ffcd65] bg-[#091426]/80 border border-[#bc955c]/50">
                            <span>Diagnóstico de Razonamiento y Abstracción</span>
                        </div>
                        <h3 class="text-2xl sm:text-3xl font-black text-white">
                            Percentil Estimado P{{ number_format($percentilEst, 0) }} · Nivel {{ $ciNormalizadoIq >= 115 ? 'Destacado' : ($ciNormalizadoIq >= 100 ? 'Consolidado' : 'En Desarrollo') }}
                        </h3>
                        <p class="text-sm text-slate-100 max-w-2xl leading-relaxed font-medium">
                            Has completado el bloque de razonamiento abstracto y deducción formal. Este indicador complementa tu exploración de intereses junto con Misión Instinto y tu cuestionario vocacional.
                        </p>
                        <div class="pt-1 flex flex-wrap gap-2">
                            <button type="button" data-iq-action="navegar" data-iq-modulo="mision-instinto" class="ri-btn ri-btn-secondary text-xs cursor-pointer inline-flex items-center gap-1.5">
                                <x-ui.heroicon name="puzzle-piece" class="w-4 h-4" />
                                <span>Ir a Misión Instinto</span>
                            </button>
                            <button type="button" data-iq-action="navegar" data-iq-modulo="test-vocacional" class="ri-btn ri-btn-ghost-inverse text-xs cursor-pointer inline-flex items-center gap-1.5">
                                <x-ui.heroicon name="compass" class="w-4 h-4" />
                                <span>Ver Intereses</span>
                            </button>
                        </div>
                    </div>

                    <div class="bg-black/40 backdrop-blur-md border border-amber-400/30 rounded-3xl p-6 text-center shrink-0 min-w-[200px] space-y-1">
                        <span class="text-[10px] uppercase font-bold tracking-widest text-[#ffcd65] block">Razonamiento Lógico</span>
                        <div class="text-4xl sm:text-5xl font-black font-mono text-white tracking-tight">
                            P{{ number_format($percentilEst, 0) }}
                        </div>
                        <span class="text-xs text-amber-200 font-semibold block">
                            Percentil Estimado
                        </span>
                    </div>
                </div>
            </div>

            @php
                $nivelDeductivo = $percentilEst >= 80 ? 'Nivel Destacado' : ($percentilEst >= 60 ? 'Nivel Consolidado' : 'En Fortalecimiento');
                $nivelPatrones = $percentilEst >= 75 ? 'Alta Precisión' : ($percentilEst >= 55 ? 'Precisión Consistente' : 'En Desarrollo');
                $nivelVelocidad = $ciNormalizadoIq >= 115 ? 'Resolución Ágil' : ($ciNormalizadoIq >= 100 ? 'Ritmo Equilibrado' : 'Ritmo Reflexivo');
            @endphp
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="ri-card p-5 rounded-2xl border border-slate-200 space-y-2">
                    <span class="text-xs font-bold uppercase text-slate-500">Razonamiento Deductivo</span>
                    <h4 class="text-base font-black text-[var(--ri-text)]">{{ $nivelDeductivo }}</h4>
                    <p class="text-xs text-[var(--ri-text-secondary)]">Capacidad estimada para derivar conclusiones válidas a partir de premisas y silogismos (Percentil P{{ number_format($percentilEst, 0) }}).</p>
                </div>
                <div class="ri-card p-5 rounded-2xl border border-slate-200 space-y-2">
                    <span class="text-xs font-bold uppercase text-slate-500">Patrones y Series</span>
                    <h4 class="text-base font-black text-[var(--ri-text)]">{{ $nivelPatrones }}</h4>
                    <p class="text-xs text-[var(--ri-text-secondary)]">Habilidad para identificar progresiones numéricas, secuencias lógicas y matrices espaciales.</p>
                </div>
                <div class="ri-card p-5 rounded-2xl border border-slate-200 space-y-2">
                    <span class="text-xs font-bold uppercase text-slate-500">Ritmo Analítico</span>
                    <h4 class="text-base font-black text-[var(--ri-text)]">{{ $nivelVelocidad }}</h4>
                    <p class="text-xs text-[var(--ri-text-secondary)]">Equilibrio entre precisión y análisis en problemas de analogía geométrica y cálculo mental.</p>
                </div>
            </div>

            <div class="ri-card p-5 rounded-2xl border border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h4 class="text-sm font-black text-[var(--ri-text)]">Entrenamiento continuo</h4>
                    <p class="text-xs text-[var(--ri-text-secondary)]">Puedes volver a practicar las veces que quieras; tu historial se mantiene actualizado.</p>
                </div>
                <button type="button" data-iq-action="reiniciar" class="ri-btn ri-btn-primary text-xs shrink-0 cursor-pointer inline-flex items-center gap-1.5">
                    <x-ui.heroicon name="arrow-path" class="w-4 h-4" />
                    <span>Nueva práctica</span>
                </button>
            </div>
        </div>

    @else
        <!-- VISTA DE CUESTIONARIO A ANCHO COMPLETO (0 SCROLL VERTICAL Y HORIZONTAL · SPEC-036) -->
        <div class="flex-1 min-h-0 flex flex-col justify-between gap-2 overflow-hidden w-full" id="cuestionarioUnitarioIq">
            <!-- Barra de progreso compacta -->
            <div class="shrink-0 px-0.5 space-y-1">
                <div class="flex items-center justify-between text-[11px] font-bold text-slate-700 dark:text-slate-300">
                    <span id="textoContadorIq" class="text-amber-800 dark:text-[#ffcd65] font-black">Razonamiento Lógico</span>
                    <span class="inline-flex items-center gap-1 text-slate-500 dark:text-slate-400">
                        <x-ui.heroicon name="cloud-arrow-up" class="w-3.5 h-3.5 text-amber-600" />
                        <span>Se guarda solo · retomas donde lo dejaste</span>
                    </span>
                </div>
                <div class="w-full h-2 rounded-full bg-slate-200 dark:bg-slate-800 overflow-hidden">
                    <div id="barraProgresoIq" class="mi-iq-progress-fill h-full rounded-full transition-all duration-300"></div>
                </div>
                <div class="hidden">
                    @foreach($reactivos as $idx => $r)
                        @php
                            $cClave = $r->clave ?? $r->clave_reactivo_psi ?? '';
                            $cRespondida = isset($respuestasGuardadas[$cClave]);
                        @endphp
                        <button type="button" id="pill_iq_{{ $idx }}" data-respondida="{{ $cRespondida ? '1' : '0' }}">{{ $idx + 1 }}</button>
                    @endforeach
                </div>
            </div>

            <!-- Formulario de Reactivos a Ancho Completo sin Desbordamiento -->
            <form id="formTestIq" class="flex-1 min-h-0 flex flex-col justify-center overflow-hidden w-full">
                <input type="hidden" id="iqFolio" value="{{ $evaluacion?->folio_evaluacion_psi ?? '' }}">

                @foreach($reactivos as $index => $reactivo)
                    @php
                        $claveReactivo = $reactivo->clave ?? $reactivo->clave_reactivo_psi ?? '';
                        $respuestaActual = $respuestasGuardadas[$claveReactivo] ?? null;
                        $opcionesReactivo = $opciones[$claveReactivo] ?? collect();
                        $mostrarEstaCardIq = (!$abrirConclusionIq && $index === $indiceInicialIq);
                        $tieneImagenIq = !empty($reactivo->ruta_imagen);
                    @endphp
                    <div class="iq-card-item {{ $mostrarEstaCardIq ? 'flex' : 'hidden' }} flex-col justify-between flex-1 min-h-0 w-full ri-card p-4 sm:p-6 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm transition-all duration-200 overflow-hidden"
                         id="card_iq_{{ $claveReactivo }}"
                         data-index="{{ $index }}"
                         data-clave="{{ $claveReactivo }}">

                        <!-- Planteamiento a Ancho Completo (con imagen lateral cuando exista en BD) -->
                        <div class="flex-1 min-h-0 flex items-center justify-center w-full px-1 sm:px-3">
                            @if($tieneImagenIq)
                                <div class="grid grid-cols-1 md:grid-cols-12 gap-4 items-center w-full">
                                    <div class="md:col-span-7 text-left space-y-2">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-amber-50 dark:bg-amber-950 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800">
                                            Desafío lógico
                                        </span>
                                        @if(!empty($reactivo->planteamiento))
                                            <p class="text-lg sm:text-xl lg:text-2xl font-extrabold text-slate-900 dark:text-white leading-snug" data-mi-tts-target>
                                                {{ $reactivo->planteamiento }}
                                            </p>
                                        @endif
                                    </div>
                                    <div class="md:col-span-5 flex justify-center">
                                        <div class="p-2 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700">
                                            <img src="{{ asset($reactivo->ruta_imagen) }}"
                                                 alt="{{ $reactivo->texto_alt_imagen ?? 'Diagrama de estímulo lógico' }}"
                                                 class="max-h-[28vh] max-w-full object-contain rounded-xl bg-white p-1">
                                        </div>
                                    </div>
                                </div>
                            @else
                                <div class="flex flex-col items-center justify-center text-center space-y-2 w-full max-w-5xl mx-auto">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-amber-50 dark:bg-amber-950 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800">
                                        Desafío lógico
                                    </span>
                                    @if(!empty($reactivo->planteamiento))
                                        <p class="text-xl sm:text-2xl lg:text-[26px] font-extrabold text-slate-900 dark:text-white leading-snug w-full" data-mi-tts-target>
                                            {{ $reactivo->planteamiento }}
                                        </p>
                                    @endif
                                </div>
                            @endif
                        </div>

                        <!-- Opciones en Cuadrícula Ancha 2x2 (1 sola paloma activa · SPEC-036) -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 sm:gap-3 w-full py-2 shrink-0">
                            @foreach($opcionesReactivo as $op)
                                @php
                                    $esSeleccionada = ($respuestaActual === $op->letra_opcion);
                                @endphp
                                <label class="opcion-iq-label flex items-center gap-3 px-4 py-3 rounded-2xl border-2 transition-all duration-150 cursor-pointer text-sm sm:text-base font-bold shadow-xs {{ $esSeleccionada ? 'is-selected border-amber-500 bg-amber-50/90 dark:bg-amber-950/40 text-amber-950 dark:text-amber-100 ring-2 ring-amber-500/40' : 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 hover:border-amber-400 hover:bg-slate-50 text-slate-900 dark:text-slate-100' }}">
                                    <input type="radio"
                                           name="resp_iq_{{ $claveReactivo }}"
                                           value="{{ $op->letra_opcion }}"
                                           {{ $esSeleccionada ? 'checked' : '' }}
                                           data-iq-change-opcion="1"
                                           data-iq-clave="{{ $claveReactivo }}"
                                           data-iq-letra="{{ $op->letra_opcion }}"
                                           data-iq-index="{{ $index }}"
                                           class="sr-only">
                                    <span class="iq-badge-letra size-6 rounded-full flex items-center justify-center shrink-0 transition border-2 text-xs font-black {{ $esSeleccionada ? 'bg-amber-500 border-amber-500 text-slate-950' : 'border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-500' }}">
                                        {{ $op->letra_opcion }}
                                    </span>
                                    <span class="flex-1 flex items-center gap-3 min-w-0">
                                        @if(!empty($op->ruta_imagen))
                                            <img src="{{ asset($op->ruta_imagen) }}"
                                                 alt="{{ !empty($op->texto_opcion) ? $op->texto_opcion : 'Opción visual ' . $op->letra_opcion }}"
                                                 class="size-14 sm:size-16 shrink-0 object-contain rounded-xl bg-white p-1 border border-slate-200 shadow-xs">
                                        @endif
                                        @if(!empty($op->texto_opcion))
                                            <span class="block text-slate-900 dark:text-slate-100 leading-tight">{{ $op->texto_opcion }}</span>
                                        @endif
                                    </span>
                                    <span class="ri-opt-check shrink-0 text-amber-600 dark:text-[#ffcd65]" aria-hidden="true">
                                        <x-ui.heroicon name="check-circle" class="w-5 h-5" />
                                    </span>
                                </label>
                            @endforeach
                        </div>

                        <!-- Tira Visual de Puntos sin Contadores Numéricos (Libre Regreso / Cambio) -->
                        <div class="flex items-center justify-center gap-1.5 flex-wrap py-1" role="navigation" aria-label="Navegar entre desafíos para revisar o cambiar">
                            @foreach($reactivos as $dotIdx => $dotReactivo)
                                @php
                                    $dotClave = $dotReactivo->clave ?? $dotReactivo->clave_reactivo_psi ?? '';
                                    $dotRespondida = isset($respuestasGuardadas[$dotClave]);
                                @endphp
                                <button type="button"
                                        data-iq-action="ir-a"
                                        data-iq-index="{{ $dotIdx }}"
                                        data-iq-dot="{{ $dotIdx }}"
                                        data-respondida="{{ $dotRespondida ? '1' : '0' }}"
                                        title="Ir a este ejercicio"
                                        aria-label="Ir a ejercicio"
                                        class="iq-nav-dot size-2.5 rounded-full transition-all duration-150 cursor-pointer {{ $dotIdx === $index ? 'bg-amber-400 ring-2 ring-amber-300 scale-125' : ($dotRespondida ? 'bg-teal-600' : 'bg-slate-300 dark:bg-slate-700 hover:bg-slate-400') }}"></button>
                            @endforeach
                        </div>

                        <!-- Controles Icono-Primero -->
                        <div class="pt-2 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between gap-2 shrink-0">
                            <button type="button"
                                    data-iq-action="anterior"
                                    title="Ejercicio anterior"
                                    aria-label="Ejercicio anterior"
                                    {{ $index === 0 ? 'disabled' : '' }}
                                    class="ri-btn ri-btn-outline text-xs py-1.5 px-3 inline-flex items-center gap-1.5 {{ $index === 0 ? 'opacity-40 cursor-not-allowed' : 'cursor-pointer' }}">
                                <x-ui.heroicon name="arrow-left" class="w-4 h-4" />
                                <span class="hidden sm:inline">Atrás</span>
                            </button>

                            <span id="feedback_iq_{{ $claveReactivo }}" class="hidden text-[11px] font-bold text-amber-700 dark:text-amber-300 inline-flex items-center gap-1">
                                <x-ui.heroicon name="check-circle" class="w-4 h-4" />
                                <span>Guardado</span>
                            </span>

                            @if($index < count($reactivos) - 1)
                                <button type="button"
                                        data-iq-action="siguiente"
                                        title="Siguiente ejercicio"
                                        aria-label="Siguiente ejercicio"
                                        class="ri-btn ri-btn-primary text-xs py-1.5 px-4 cursor-pointer inline-flex items-center gap-1.5">
                                    <span>Siguiente</span>
                                    <x-ui.heroicon name="arrow-right" class="w-4 h-4" />
                                </button>
                            @else
                                <button type="button"
                                        data-iq-action="mostrar-conclusion"
                                        title="Terminar desafío"
                                        class="ri-btn ri-btn-primary text-xs py-1.5 px-4 cursor-pointer font-bold inline-flex items-center gap-1.5">
                                    <x-ui.heroicon name="flag" class="w-4 h-4" />
                                    <span>Terminar</span>
                                </button>
                            @endif
                        </div>
                    </div>
                @endforeach

                <!-- PANTALLA COMPLETA DE CONCLUSIÓN -->
                <div id="pantallaConclusionIq"
                     class="{{ $abrirConclusionIq ? 'flex' : 'hidden' }} flex-1 min-h-0 flex-col items-center justify-center text-center ri-card p-6 sm:p-10 rounded-2xl border border-amber-200 dark:border-amber-800 shadow-md space-y-5 w-full">
                    <img src="{{ asset('images/teki/teki-oficial-completo.webp') }}" alt="Tekí Oficial" class="size-28 object-contain mx-auto">
                    <div class="space-y-2 max-w-lg">
                        <span class="ri-badge ri-badge-gold text-[11px] font-black uppercase">¡Listo!</span>
                        <h3 class="text-xl sm:text-2xl font-black text-slate-900 dark:text-white">
                            Respondiste todos los desafíos lógicos
                        </h3>
                        <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300">
                            Si quieres revisar o cambiar alguna respuesta puedes volver atrás. Cuando estés listo(a), obtén tu resultado.
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center justify-center gap-3 pt-1">
                        <button type="button"
                                data-iq-action="volver-revisar"
                                class="ri-btn ri-btn-outline text-xs px-4 py-2.5 cursor-pointer inline-flex items-center gap-1.5">
                            <x-ui.heroicon name="arrow-left" class="w-4 h-4" />
                            <span>Revisar respuestas</span>
                        </button>
                        <button type="button"
                                data-iq-action="finalizar"
                                id="btnFinalizarIq"
                                class="ri-btn ri-btn-primary px-7 py-3 text-sm font-black shadow-lg cursor-pointer inline-flex items-center gap-2">
                            <x-ui.heroicon name="sparkles" class="w-4 h-4" />
                            <span>Ver mi resultado</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    @endif

</div>

@php
    $iqBootPayload = [
        'totalReactivos'  => count($reactivos),
        'indiceInicial'   => $indiceInicialIq,
        'abrirConclusion' => $abrirConclusionIq,
    ];
@endphp
<script type="application/json" id="riTestIqBootstrap">{!! json_encode($iqBootPayload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
<script src="{{ asset('js/mision-instinto/test-iq.js') }}?v={{ file_exists(public_path('js/mision-instinto/test-iq.js')) ? filemtime(public_path('js/mision-instinto/test-iq.js')) : '1' }}" defer></script>
