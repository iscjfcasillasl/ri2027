{{-- Módulo Interactivo: Test de Coeficiente Intelectual (IQ) y Razonamiento Lógico --}}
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

    $clavesReactivos = $reactivos->map(fn($r) => $r->clave ?? $r->clave_reactivo_psi)->toArray();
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
@endphp

<div class="{{ $estaCompletada ? 'space-y-6' : 'h-[calc(100vh-116px)] max-h-[calc(100vh-116px)] overflow-hidden flex flex-col justify-between gap-2.5 w-full max-w-full' }}" id="contenedorTestIq">

    <!-- Encabezado Compacto del Módulo -->
    <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-slate-200 dark:border-slate-800 shrink-0">
        <div class="flex items-center gap-2.5 min-w-0">
            <span class="size-8 rounded-xl bg-amber-50 dark:bg-amber-950/60 border border-amber-200 dark:border-amber-800 text-amber-600 dark:text-[#ffcd65] flex items-center justify-center shrink-0">
                <i class="fas fa-brain text-sm"></i>
            </span>
            <div class="min-w-0">
                <h2 class="text-base sm:text-lg font-black text-slate-900 dark:text-white leading-tight truncate">
                    Desafío de Razonamiento Lógico y Abstracción
                </h2>
                <p class="text-[11px] text-slate-600 dark:text-slate-300 truncate">
                    Patrones visuales, deducción formal y secuencias lógicas a tu propio ritmo
                </p>
            </div>
        </div>
        <div class="flex items-center gap-2 shrink-0 flex-wrap">
            @if($estaCompletada)
                <span class="ri-badge ri-badge-gold font-bold text-[11px]"><i class="fas fa-award mr-1"></i> Diagnóstico Completado</span>
                <button type="button" onclick="reiniciarEvaluacionIq()" class="ri-btn ri-btn-outline text-xs cursor-pointer">
                    <i class="fas fa-rotate mr-1"></i> Reintentar Batería
                </button>
            @else
                <span id="telemetriaTiempoIq" class="px-2.5 py-1 rounded-full text-[10.5px] font-mono font-bold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 border border-slate-300 dark:border-slate-700">
                    <i class="fas fa-stopwatch mr-1 text-amber-600"></i> <span id="segundosEnPreguntaIq">0s</span>
                </span>
                <span id="porcentajeIq" class="px-2.5 py-1 rounded-full text-xs font-mono font-black bg-amber-50 dark:bg-amber-950 text-amber-800 dark:text-[#ffcd65] border border-amber-300 dark:border-amber-800">
                    {{ count($reactivos) > 0 ? round((count($respuestasGuardadas) / count($reactivos)) * 100) : 0 }}%
                </span>
            @endif
        </div>
    </div>

    @if($estaCompletada)
        <!-- VISTA DE RESULTADO DE RAZONAMIENTO LÓGICO -->
        <div class="space-y-6">
            <div class="bg-[#0d1b33] text-white p-6 sm:p-8 rounded-3xl shadow-xl border border-amber-500/30 relative overflow-hidden"
                 style="background: linear-gradient(135deg, #0d1b33 0%, #143d4d 55%, #0f766e 100%);">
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
                            <button type="button" onclick="navegarSidebar('mision-instinto')" class="ri-btn ri-btn-secondary text-xs cursor-pointer">
                                <i class="fas fa-gamepad mr-1"></i> Integrar con Misión Instinto
                            </button>
                            <button type="button" onclick="navegarSidebar('test-vocacional')" class="ri-btn ri-btn-ghost-inverse text-xs cursor-pointer">
                                <i class="fas fa-compass mr-1"></i> Ver Intereses Profesionales
                            </button>
                        </div>
                    </div>

                    <!-- Insignia de Razonamiento -->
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

            <!-- Indicadores de Aptitud Cognitiva (Dinámicos según percentil real) -->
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

            <!-- Tarjeta de Repetibilidad -->
            <div class="ri-card p-5 rounded-2xl border border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h4 class="text-sm font-black text-[var(--ri-text)]">Repetibilidad Dinámica y Entrenamiento</h4>
                    <p class="text-xs text-[var(--ri-text-secondary)]">Puedes volver a realizar la Evaluación de Razonamiento Lógico cuantas veces desees. El sistema recalcula tu agilidad y conserva el historial de desempeño.</p>
                </div>
                <button type="button" onclick="reiniciarEvaluacionIq()" class="ri-btn ri-btn-primary text-xs shrink-0 cursor-pointer">
                    <i class="fas fa-rotate mr-1"></i> Realizar Nueva Evaluación
                </button>
            </div>
        </div>

    @else
        <!-- VISTA DE CUESTIONARIO DE RAZONAMIENTO AJUSTADO AL PANEL (0 SCROLL VERTICAL Y HORIZONTAL · PLA-141) -->
        <div class="flex-1 min-h-0 flex flex-col justify-between gap-2.5 overflow-hidden w-full max-w-4xl mx-auto" id="cuestionarioUnitarioIq">
            <!-- Barra de progreso compacta -->
            <div class="shrink-0 px-1 space-y-1.5">
                <div class="flex items-center justify-between text-[11px] font-bold text-slate-700 dark:text-slate-300">
                    <span id="textoContadorIq" class="text-amber-800 dark:text-[#ffcd65] font-black">Razonamiento Lógico</span>
                    <span>Avance automático · Cada respuesta se guarda al instante</span>
                </div>
                <div class="w-full h-2.5 rounded-full bg-slate-200 dark:bg-slate-800 overflow-hidden">
                    <div id="barraProgresoIq"
                         class="h-full rounded-full transition-all duration-300"
                         style="width: {{ count($reactivos) > 0 ? round((count($respuestasGuardadas) / count($reactivos)) * 100) : 0 }}%; background: linear-gradient(90deg, #f59e0b 0%, #0f766e 100%);"></div>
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

            <!-- Formulario de Reactivos (Ajustado al espacio restante sin desbordamiento) -->
            <form id="formTestIq" class="flex-1 min-h-0 flex flex-col justify-center overflow-hidden">
                <input type="hidden" id="iqFolio" value="{{ $evaluacion?->folio_evaluacion_psi ?? '' }}">

                @foreach($reactivos as $index => $reactivo)
                    @php
                        $claveReactivo = $reactivo->clave ?? $reactivo->clave_reactivo_psi ?? '';
                        $respuestaActual = $respuestasGuardadas[$claveReactivo] ?? null;
                        $opcionesReactivo = $opciones[$claveReactivo] ?? collect();
                    @endphp
                    <div class="iq-card-item {{ $index === 0 ? 'flex' : 'hidden' }} flex-col justify-between flex-1 min-h-0 ri-card p-4 sm:p-6 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm transition-all duration-200 overflow-hidden"
                         id="card_iq_{{ $claveReactivo }}"
                         data-index="{{ $index }}"
                         data-clave="{{ $claveReactivo }}">

                        <!-- Planteamiento Centrado -->
                        <div class="flex-1 min-h-0 flex flex-col items-center justify-center text-center px-2 space-y-2">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-amber-50 dark:bg-amber-950 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800">
                                Ejercicio #{{ $index + 1 }}
                            </span>
                            @if(!empty($reactivo->planteamiento))
                                <p class="text-lg sm:text-xl lg:text-2xl font-extrabold text-slate-900 dark:text-white leading-snug max-w-3xl">
                                    {{ $reactivo->planteamiento }}
                                </p>
                            @endif

                            @if(!empty($reactivo->ruta_imagen))
                                <div class="p-2 rounded-xl bg-slate-50 border border-slate-200 flex justify-center">
                                    <img src="{{ asset($reactivo->ruta_imagen) }}" alt="Diagrama de estímulo lógico" class="max-h-32 sm:max-h-36 object-contain rounded-lg bg-white p-1">
                                </div>
                            @endif
                        </div>

                        <!-- Opciones en Cuadrícula Ergonómica 2x2 -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 sm:gap-3 max-w-3xl w-full mx-auto py-2 shrink-0">
                            @foreach($opcionesReactivo as $op)
                                @php
                                    $esSeleccionada = ($respuestaActual === $op->letra_opcion);
                                @endphp
                                <label class="opcion-iq-label flex items-center gap-3 px-4 py-3 rounded-2xl border-2 transition-all duration-150 cursor-pointer text-sm sm:text-base font-bold shadow-xs {{ $esSeleccionada ? 'border-amber-500 bg-amber-50 text-amber-950 ring-2 ring-amber-500/40' : 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 hover:border-amber-400 hover:bg-slate-50 text-slate-900 dark:text-slate-100' }}">
                                    <input type="radio"
                                           name="resp_iq_{{ $claveReactivo }}"
                                           value="{{ $op->letra_opcion }}"
                                           {{ $esSeleccionada ? 'checked' : '' }}
                                           onchange="seleccionarOpcionIqConAvance('{{ $claveReactivo }}', '{{ $op->letra_opcion }}', {{ $index }}, this)"
                                           class="sr-only">
                                    <span class="iq-badge-letra size-5 rounded-full flex items-center justify-center shrink-0 transition border-2 {{ $esSeleccionada ? 'bg-amber-500 border-amber-500 text-slate-950' : 'border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 text-transparent' }}">
                                        <i class="fas fa-check text-[9px]"></i>
                                    </span>
                                    <span class="flex-1 space-y-1">
                                        @if(!empty($op->texto_opcion))
                                            <span class="block text-slate-900 dark:text-slate-100 leading-tight">{{ $op->texto_opcion }}</span>
                                        @endif
                                        @if(!empty($op->ruta_imagen))
                                            <img src="{{ asset($op->ruta_imagen) }}" alt="Opción visual" class="max-h-16 max-w-full object-contain rounded-lg bg-white p-0.5 border border-slate-200">
                                        @endif
                                    </span>
                                    <i class="fas fa-check iq-check-icon text-amber-600 dark:text-[#ffcd65] {{ $esSeleccionada ? '' : 'hidden' }}"></i>
                                </label>
                            @endforeach
                        </div>

                        <!-- Controles de Navegación Compactos -->
                        <div class="pt-2.5 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between gap-2 shrink-0">
                            <button type="button"
                                    onclick="anteriorPreguntaIq()"
                                    {{ $index === 0 ? 'disabled' : '' }}
                                    class="ri-btn ri-btn-outline text-xs py-1.5 px-3.5 {{ $index === 0 ? 'opacity-40 cursor-not-allowed' : 'cursor-pointer' }}">
                                <i class="fas fa-arrow-left mr-1"></i> Anterior
                            </button>

                            <span id="feedback_iq_{{ $claveReactivo }}" class="hidden text-[11px] font-bold text-amber-700 dark:text-amber-300">
                                <i class="fas fa-check-circle mr-1"></i> Guardado...
                            </span>

                            @if($index < count($reactivos) - 1)
                                <button type="button"
                                        onclick="siguientePreguntaIq()"
                                        class="ri-btn ri-btn-primary text-xs py-1.5 px-4 cursor-pointer">
                                    <span>Siguiente</span> <i class="fas fa-arrow-right ml-1"></i>
                                </button>
                            @else
                                <button type="button"
                                        onclick="mostrarPantallaConclusionIq()"
                                        class="ri-btn ri-btn-primary text-xs py-1.5 px-4 cursor-pointer font-bold">
                                    <span>Revisar y Concluir</span> <i class="fas fa-flag-checkered ml-1"></i>
                                </button>
                            @endif
                        </div>
                    </div>
                @endforeach

                <!-- PANTALLA COMPLETA DE CONCLUSIÓN DE RAZONAMIENTO (PLA-141) -->
                <div id="pantallaConclusionIq"
                     class="hidden flex-1 min-h-0 flex-col items-center justify-center text-center ri-card p-6 sm:p-10 rounded-2xl border border-amber-200 dark:border-amber-800 shadow-md space-y-5">
                    <img src="{{ asset('images/optimized/teki-oficial.webp') }}" alt="Tekí" class="size-24 object-contain mx-auto">
                    <div class="space-y-2 max-w-lg">
                        <span class="ri-badge ri-badge-gold text-[11px] font-black uppercase">Desafío Completado al 100%</span>
                        <h3 class="text-xl sm:text-2xl font-black text-slate-900 dark:text-white">
                            ¡Misión lógica completada! Has contestado todos los ejercicios
                        </h3>
                        <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300">
                            Presiona el botón para generar tu percentil de razonamiento y actualizar tu Perfil Integral de Talento.
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center justify-center gap-3 pt-1">
                        <button type="button"
                                onclick="volverARevisarIq()"
                                class="ri-btn ri-btn-outline text-xs px-4 py-2.5 cursor-pointer">
                            <i class="fas fa-arrow-left mr-1.5"></i> Revisar último ejercicio
                        </button>
                        <button type="button"
                                onclick="finalizarEvaluacionIq()"
                                id="btnFinalizarIq"
                                class="ri-btn ri-btn-primary px-7 py-3 text-sm font-black shadow-lg cursor-pointer bg-amber-500 hover:bg-amber-600 text-slate-950 border-none">
                            <i class="fas fa-check-circle mr-2"></i> Concluir y Obtener Diagnóstico
                        </button>
                    </div>
                </div>
            </form>
        </div>
    @endif

</div>

<script>
    let indiceActualIq = 0;
    let tiempoInicioPreguntaIq = Date.now();
    let intervaloTiempoIq = null;

    function iniciarContadorTiempoIq() {
        tiempoInicioPreguntaIq = Date.now();
        if (intervaloTiempoIq) clearInterval(intervaloTiempoIq);
        intervaloTiempoIq = setInterval(() => {
            const seg = Math.round((Date.now() - tiempoInicioPreguntaIq) / 1000);
            const el = document.getElementById('segundosEnPreguntaIq');
            if (el) el.innerText = `${seg}s`;
        }, 1000);
    }

    function mostrarPantallaConclusionIq() {
        document.querySelectorAll('.iq-card-item').forEach(card => {
            card.classList.add('hidden');
            card.classList.remove('flex', 'block');
        });
        const cierre = document.getElementById('pantallaConclusionIq');
        if (cierre) {
            cierre.classList.remove('hidden');
            cierre.classList.add('flex');
        }
    }

    function volverARevisarIq() {
        const cierre = document.getElementById('pantallaConclusionIq');
        if (cierre) {
            cierre.classList.add('hidden');
            cierre.classList.remove('flex');
        }
        mostrarPreguntaIq(Math.max(0, {{ count($reactivos) }} - 1));
    }

    function mostrarPreguntaIq(indice) {
        const cierre = document.getElementById('pantallaConclusionIq');
        if (cierre) {
            cierre.classList.add('hidden');
            cierre.classList.remove('flex');
        }
        const cards = document.querySelectorAll('.iq-card-item');
        if (!cards.length) return;

        if (indice < 0) indice = 0;
        if (indice >= cards.length) indice = cards.length - 1;
        indiceActualIq = indice;

        cards.forEach((card, idx) => {
            if (idx === indice) {
                card.classList.remove('hidden', 'block');
                card.classList.add('flex');
            } else {
                card.classList.add('hidden');
                card.classList.remove('flex', 'block');
            }
        });

        const numEl = document.getElementById('numPreguntaActualIq');
        if (numEl) numEl.innerText = (indice + 1);

        iniciarContadorTiempoIq();
    }

    function siguientePreguntaIq() {
        const total = {{ count($reactivos) }};
        if (indiceActualIq < total - 1) {
            mostrarPreguntaIq(indiceActualIq + 1);
        }
    }

    function anteriorPreguntaIq() {
        if (indiceActualIq > 0) {
            mostrarPreguntaIq(indiceActualIq - 1);
        }
    }

    function irAPreguntaIq(indice) {
        mostrarPreguntaIq(indice);
    }

    async function seleccionarOpcionIqConAvance(claveReactivo, letraOpcion, index, inputEl = null) {
        const segundos = Math.max(1, Math.round((Date.now() - tiempoInicioPreguntaIq) / 1000));

        // Actualizar estilos visuales de la tarjeta seleccionada en tiempo real
        const card = document.getElementById(`card_iq_${claveReactivo}`);
        if (card) {
            card.querySelectorAll('.opcion-iq-label').forEach(lbl => {
                const radio = lbl.querySelector('input[type="radio"]');
                const badge = lbl.querySelector('.iq-badge-letra');
                const check = lbl.querySelector('.iq-check-icon');
                const activo = radio && radio.value === letraOpcion;
                lbl.classList.toggle('border-amber-500', activo);
                lbl.classList.toggle('bg-amber-50/90', activo);
                lbl.classList.toggle('dark:bg-amber-950/50', activo);
                lbl.classList.toggle('ring-2', activo);
                lbl.classList.toggle('ring-amber-500/40', activo);
                lbl.classList.toggle('border-slate-200', !activo);
                lbl.classList.toggle('dark:border-slate-700', !activo);
                if (badge) {
                    badge.classList.toggle('bg-amber-500', activo);
                    badge.classList.toggle('text-slate-950', activo);
                }
                if (check) check.classList.toggle('hidden', !activo);
            });
        }

        // Feedback visual inmediato
        const feedback = document.getElementById(`feedback_iq_${claveReactivo}`);
        if (feedback) feedback.classList.remove('hidden');

        // Marcar pill
        const pill = document.getElementById(`pill_iq_${index}`);
        if (pill) {
            pill.dataset.respondida = '1';
        }

        // Actualizar barra de progreso inmediatamente al responder
        actualizarProgresoIq();

        // Guardado asíncrono en backend con telemetría
        await guardarOpcionIq(claveReactivo, letraOpcion, segundos);

        // Auto-avance unitario después de 240ms; al concluir la última pregunta abre la pantalla completa de conclusión
        setTimeout(() => {
            if (feedback) feedback.classList.add('hidden');
            const total = {{ count($reactivos) }};
            const marcados = document.querySelectorAll('#formTestIq input[type="radio"]:checked').length;
            if (index < total - 1) {
                siguientePreguntaIq();
            } else if (marcados >= total) {
                mostrarPantallaConclusionIq();
            }
        }, 240);
    }

    async function guardarOpcionIq(claveReactivo, letraOpcion, tiempoSegundos = 0) {
        const folioInput = document.getElementById('iqFolio');
        const folio = folioInput?.value || '';
        try {
            const baseUrl = window.BASE_URL || '';
            const res = await fetch(`${baseUrl}/estudiante/psicometrico/guardar`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    folio: folio,
                    clave_reactivo: claveReactivo,
                    letra_opcion: letraOpcion,
                    tiempo_segundos: tiempoSegundos
                })
            });

            const data = await res.json().catch(() => null);
            if (res.ok && data?.success) {
                if (data.folio && folioInput && !folioInput.value) {
                    folioInput.value = data.folio;
                }
                actualizarProgresoIq();
            }
        } catch (e) {
            console.error('Error al guardar respuesta de IQ:', e);
        }
    }

    function actualizarProgresoIq() {
        const total = {{ count($reactivos) }};
        const marcados = document.querySelectorAll('#formTestIq input[type="radio"]:checked').length;
        const porcentaje = total > 0 ? Math.round((marcados / total) * 100) : 0;

        const countEl = document.getElementById('respondidasCountIq');
        const pctEl = document.getElementById('porcentajeIq');
        const barraEl = document.getElementById('barraProgresoIq');

        if (countEl) countEl.innerText = marcados;
        if (pctEl) pctEl.innerText = `${porcentaje}%`;
        if (barraEl) barraEl.style.width = `${porcentaje}%`;
    }

    // Auto-arranque al cargar y sincronización inicial de la barra de progreso
    iniciarContadorTiempoIq();
    actualizarProgresoIq();

    async function finalizarEvaluacionIq() {
        const folio = document.getElementById('iqFolio')?.value || '';
        const total = {{ count($reactivos) }};
        const marcados = document.querySelectorAll('#formTestIq input[type="radio"]:checked').length;

        if (marcados < total) {
            const faltan = total - marcados;
            const continuar = await window.appConfirm(
                `Aún tienes ${faltan} reactivo(s) de lógica sin contestar. ¿Deseas calificar tu test ahora?`,
                'Confirmar Entrega de Test IQ'
            );
            if (!continuar) return;
        }

        try {
            const baseUrl = window.BASE_URL || '';
            const res = await fetch(`${baseUrl}/estudiante/psicometrico/finalizar-iq`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({ folio: folio })
            });

            const data = await res.json().catch(() => null);
            if (res.ok && data?.success) {
                const msgExito = `¡Diagnóstico completado! Percentil estimado: P${data.resultado.percentil}.`;
                if (typeof window.appAlert === 'function') {
                    await window.appAlert(msgExito, 'success', 'Razonamiento Lógico Completado');
                }
                if (typeof window.cargarModuloAsincrono === 'function') {
                    window.cargarModuloAsincrono('test-iq');
                }
            } else {
                const msgErr = data?.message || 'Error al calificar evaluación de razonamiento.';
                if (typeof window.appAlert === 'function') {
                    await window.appAlert(msgErr, 'warning', 'Aviso de Evaluación');
                }
            }
        } catch (e) {
            if (typeof window.appAlert === 'function') {
                await window.appAlert('Error de conexión al finalizar diagnóstico: ' + e.message, 'error', 'Error de Red');
            }
        }
    }

    async function reiniciarEvaluacionIq() {
        const confirmar = await window.appConfirm(
            '¿Deseas iniciar una nueva sesión de Razonamiento Lógico? Podrás resolver nuevos patrones y actualizar tu resultado.',
            'Nueva Sesión de Razonamiento'
        );
        if (!confirmar) return;

        try {
            const baseUrl = window.BASE_URL || '';
            const res = await fetch(`${baseUrl}/estudiante/psicometrico/iq/reiniciar`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            const data = await res.json().catch(() => null);
            if (res.ok && data?.success) {
                if (typeof window.cargarModuloAsincrono === 'function') {
                    window.cargarModuloAsincrono('test-iq');
                }
            } else if (typeof window.appAlert === 'function') {
                await window.appAlert(data?.message || 'Error al reiniciar prueba.', 'error', 'Error');
            }
        } catch (e) {
            if (typeof window.appAlert === 'function') {
                await window.appAlert('Error al reiniciar: ' + e.message, 'error', 'Error de Red');
            }
        }
    }
</script>
