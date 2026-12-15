<!-- SOPORTE OFICIAL MATHJAX V3 PARA RENDERIZADO DE FÓRMULAS Y SÍMBOLOS MATEMÁTICOS -->
<script>
    window.MathJax = {
        tex: {
            inlineMath: [['$', '$'], ['\\(', '\\)']],
            displayMath: [['$$', '$$'], ['\\[', '\\]']],
            processEscapes: true
        },
        options: {
            skipHtmlTags: ['script', 'noscript', 'style', 'textarea', 'pre', 'code']
        }
    };

    // Re-renderizado de expresiones matemáticas MathJax v3 en transiciones Livewire
    document.addEventListener('livewire:initialized', () => {
        Livewire.hook('commit', ({ succeed }) => {
            succeed(() => {
                if (window.MathJax && window.MathJax.typesetPromise) {
                    window.MathJax.typesetPromise();
                }
            });
        });
    });

</script>
<script src="https://cdn.jsdelivr.net/npm/mathjax@3/es5/tex-mml-chtml.js" id="MathJax-script" async></script>
<div class="min-h-screen bg-[var(--ri-marino-950)] text-[var(--ri-cielo-100)] py-6 px-4 sm:px-6 lg:px-8 font-sans"
     wire:poll.30s="sincronizarEstado">

    <!-- CONTENEDOR PRINCIPAL -->
    <div class="max-w-7xl mx-auto space-y-6">

        <!-- MENSAJES DE ALERTA O ERROR -->
        @if (session()->has('error'))
            <div class="ri-alert ri-alert-danger items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="text-xl">⚠️</span>
                    <span>{{ session('error') }}</span>
                </div>
                <button type="button" onclick="this.parentElement.remove()" class="font-bold hover:opacity-70" aria-label="Cerrar alerta">&times;</button>
            </div>
        @endif

        <!-- ENCABEZADO INSTITUCIONAL DE LA SALA VIRTUAL -->
        <header class="bg-[var(--ri-marino-900)] border border-[var(--ri-marino-700)] rounded-2xl p-4 sm:p-6 shadow-2xl">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">

                <!-- Datos del Aspirante y Concurso -->
                <div class="flex items-center gap-4">
                    <div class="size-14 rounded-2xl bg-teal-600/30 border border-teal-400/40 flex items-center justify-center p-2 shadow-lg shrink-0">
                        <img src="{{ asset('images/logos/logo-iguana.webp') }}" data-ri-fallback-src="{{ asset('images/logos/logo-reto-iguana.png') }}" class="size-11 object-contain filter drop-shadow" alt="Iguana Reto Iguana">
                    </div>
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="ri-badge ri-badge-gold">
                                Reto Iguana 2027 · Sala Oficial en Vivo
                            </span>
                            <span class="ri-badge ri-badge-muted">
                                Folio: {{ $folio_examen }}
                            </span>
                        </div>
                        <h1 class="text-xl sm:text-2xl font-black text-white tracking-tight mt-1">
                            {{ $alumno['nombre_completo'] ?? 'Aspirante' }}
                        </h1>
                        <p class="text-xs text-[var(--ri-cielo-300)] flex items-center gap-2 flex-wrap mt-0.5">
                            <span>🏫 {{ $alumno['plantel'] ?? 'Plantel EMS' }}</span>
                            <span>•</span>
                            <span class="text-[var(--ri-gold)] font-medium">🔬 Eje: {{ $alumno['codigo_eje'] ?? 'Ciencias Básicas' }}</span>
                        </p>
                    </div>
                </div>

                <!-- Temporizador Sincronizado por Servidor / Redis -->
                @if (!$finalizado)
                    <div x-data="temporizadorExamen({{ $segundos_restantes }}, {{ $finalizado ? 'true' : 'false' }})"
                         x-init="iniciar()"
                         class="flex items-center gap-4 bg-[var(--ri-marino-950)] border border-[var(--ri-marino-700)] rounded-xl px-5 py-3 shadow-inner self-start lg:self-auto">
                        <div class="text-right">
                            <div class="text-[10px] uppercase font-bold tracking-widest text-[var(--ri-cielo-300)] flex items-center justify-end gap-1.5">
                                <span class="size-2 rounded-full"
                                      :class="esCritico ? 'bg-[var(--ri-amber)] animate-ping' : (esAlerta ? 'bg-[var(--ri-gold)] animate-pulse' : 'bg-[var(--ri-accent)] animate-pulse')"></span>
                                Tiempo Restante
                            </div>
                            <div class="font-mono font-black text-2xl sm:text-3xl tracking-wider"
                                 :class="esCritico ? 'text-[var(--ri-amber)] animate-pulse' : (esAlerta ? 'text-[var(--ri-gold)]' : 'text-white')"
                                 x-text="formateado">
                                --:--:--
                            </div>
                        </div>
                        <div class="text-3xl" :class="esCritico ? 'animate-bounce' : ''">
                            ⏳
                        </div>
                    </div>
                @else
                    <div class="flex items-center gap-3 bg-[var(--ri-marino-900)] border border-[var(--ri-accent)] rounded-xl px-5 py-3">
                        <span class="text-2xl">🏁</span>
                        <div>
                            <span class="text-[10px] uppercase tracking-wider font-bold text-[var(--ri-cielo-200)] block">Estado del Examen</span>
                            <span class="text-base font-extrabold text-white">
                                {{ $codigo_estado === 'EXPI' ? 'Concluido por Expiración' : 'Concluido y Calificado' }}
                            </span>
                        </div>
                    </div>
                @endif
            </div>

            <!-- Banner Informativo de Resiliencia y Recuperación de Avance -->
            <div class="mt-4 pt-3 border-t border-[var(--ri-marino-700)] flex flex-col sm:flex-row sm:items-center sm:justify-between text-xs text-[var(--ri-cielo-300)] gap-2">
                <div class="flex items-center gap-2">
                    <span class="text-[var(--ri-gold)]">🛡️</span>
                    <span><strong class="text-white">Mecanismo de Resiliencia:</strong> Cada respuesta se guarda al instante. Si sufres interrupción de conexión o requieres una pausa fisiológica, tus respuestas permanecen intactas al reingresar.</span>
                </div>
                <div class="flex items-center gap-3 font-mono text-[11px] shrink-0">
                    <span class="text-[var(--ri-cielo-300)]">Duración: {{ $duracion_minutos }} min</span>
                    <span>•</span>
                    <span class="text-[var(--ri-gold)]">Avance: {{ $totalContestadas }}/{{ $total_reactivos }}</span>
                </div>
            </div>
        </header>

        <!-- PANTALLA 1: EXAMEN FINALIZADO / EVALUADO -->
        @if ($finalizado)
            <div class="bg-[var(--ri-marino-900)] border border-[var(--ri-marino-700)] rounded-2xl p-8 sm:p-12 text-center shadow-2xl relative overflow-hidden">
                <div class="absolute -top-24 -left-24 size-72 bg-[var(--ri-accent)] opacity-10 rounded-full blur-3xl pointer-events-none"></div>
                <div class="absolute -bottom-24 -right-24 size-72 bg-[var(--ri-gold)] opacity-10 rounded-full blur-3xl pointer-events-none"></div>

                <div class="max-w-xl mx-auto space-y-6 relative z-10">
                    <div class="size-20 rounded-full {{ $codigo_estado === 'EXPI' ? 'bg-[var(--ri-amber)]' : 'bg-[var(--ri-accent)]' }} flex items-center justify-center text-4xl mx-auto shadow-xl">
                        {{ $codigo_estado === 'EXPI' ? '⏱️' : '🏆' }}
                    </div>

                    <div>
                        <span class="{{ $codigo_estado === 'EXPI' ? 'ri-badge ri-badge-gold' : 'ri-badge ri-badge-accent' }}">
                            {{ $codigo_estado === 'EXPI' ? 'Tiempo Reglamentario Agotado' : 'Examen Entregado Exitosamente' }}
                        </span>
                        <h2 class="text-3xl sm:text-4xl font-black text-white tracking-tight mt-3">
                            {{ $codigo_estado === 'EXPI' ? 'Examen Enviado por Expiración' : '¡Evaluación Completada!' }}
                        </h2>
                        <p class="text-[var(--ri-cielo-300)] text-sm mt-2">
                            Aspirante <span class="text-white font-semibold">{{ $alumno['nombre_completo'] ?? '' }}</span>, tu participación en el <span class="text-[var(--ri-gold)]">Reto Iguana 2027</span> ha sido registrada y formalmente calificada en la base de datos oficial.
                        </p>
                    </div>

                    <!-- Tarjetas de Resultados o Panel de Confidencialidad Colegiada -->
                    @if ($resultados_publicados)
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-4">
                            <div class="bg-[var(--ri-marino-950)] border border-[var(--ri-marino-700)] rounded-xl p-4">
                                <span class="text-xs text-[var(--ri-cielo-300)] uppercase tracking-wider block font-medium">Calificación</span>
                                <span class="text-3xl font-black text-[var(--ri-gold)] font-mono mt-1 block">
                                    {{ number_format((float) ($calificacion ?? 0), 2) }}
                                </span>
                                <span class="text-[10px] text-[var(--ri-cielo-300)]">Escala 0 - 100</span>
                            </div>
                            <div class="bg-[var(--ri-marino-950)] border border-[var(--ri-marino-700)] rounded-xl p-4">
                                <span class="text-xs text-[var(--ri-cielo-300)] uppercase tracking-wider block font-medium">Aciertos</span>
                                <span class="text-3xl font-black text-white font-mono mt-1 block">
                                    {{ $aciertos }}
                                </span>
                                <span class="text-[10px] text-[var(--ri-cielo-300)]">De {{ $total_reactivos }} reactivos</span>
                            </div>
                            <div class="bg-[var(--ri-marino-950)] border border-[var(--ri-marino-700)] rounded-xl p-4">
                                <span class="text-xs text-[var(--ri-cielo-300)] uppercase tracking-wider block font-medium">Efectividad</span>
                                <span class="text-3xl font-black text-white font-mono mt-1 block">
                                    {{ $total_reactivos > 0 ? round(($aciertos / $total_reactivos) * 100) : 0 }}%
                                </span>
                                <span class="text-[10px] text-[var(--ri-cielo-300)]">Índice de precisión</span>
                            </div>
                        </div>
                    @else
                        <div class="bg-[var(--ri-marino-950)] border border-[var(--ri-oro-700)] rounded-xl p-6 text-left space-y-3">
                            <div class="flex items-start gap-3">
                                <span class="text-3xl">🔒</span>
                                <div>
                                    <h4 class="text-base font-bold text-[var(--ri-gold)]">Respuestas en Custodia del Comité Evaluador</h4>
                                    <p class="text-xs text-[var(--ri-cielo-300)] mt-1 leading-relaxed">
                                        Conforme a las bases normativas del certamen académico <strong class="text-white">Reto Iguana 2027</strong>, los puntajes finales permanecen bajo estricta confidencialidad institucional y no son desplegados al aspirante hasta que el Comité Evaluador concluya la verificación formal y dictaminación colegiada de las respuestas correctas.
                                    </p>
                                </div>
                            </div>
                            <div class="pt-3 border-t border-[var(--ri-marino-700)] flex items-center justify-between text-xs text-[var(--ri-cielo-300)] flex-wrap gap-2">
                                <span class="flex items-center gap-1.5 text-[var(--ri-gold)] font-semibold">
                                    <span class="size-2 rounded-full bg-[var(--ri-gold)] animate-pulse"></span>
                                    Fase: En Dictaminación Oficial
                                </span>
                                <span class="font-mono text-[11px]">Folio de Recepción: {{ $folio_examen }}</span>
                            </div>
                        </div>
                    @endif


                    <div class="p-4 rounded-xl bg-[var(--ri-marino-950)] border border-[var(--ri-marino-700)] text-xs text-[var(--ri-cielo-300)] text-left space-y-1">
                        <p class="flex items-center gap-1.5 text-[var(--ri-gold)] font-semibold">
                            <span>📌</span> Información de Convocatoria Oficial
                        </p>
                        <p>Los resultados definitivos y la tabla de finalistas por subsistema serán publicados por el Comité Académico del ITNN conforme a las bases de la convocatoria.</p>
                        <p class="font-mono text-[11px]">Folio de Certificación: {{ $folio_examen }}</p>
                    </div>
                </div>
            </div>

        <!-- PANTALLA 2: SALA DE EXAMEN EN VIVO (ACTIVA) -->
        @else
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

                <!-- COLUMNA PRINCIPAL: REACTIVO ACTUAL Y OPCIONES (8 cols) -->
                <main class="lg:col-span-8 space-y-4">

                    @if ($reactivoActual)
                        <div x-data="{ tiempoInicio: Date.now(), getSegundos() { return Math.max(1, Math.round((Date.now() - this.tiempoInicio) / 1000)); } }"
                             x-init="tiempoInicio = Date.now()"
                             class="bg-[var(--ri-marino-900)] border border-[var(--ri-marino-700)] rounded-2xl p-6 sm:p-8 shadow-2xl relative">

                            <!-- Encabezado del Reactivo de Alto Impacto Visual -->
                            <div class="flex items-center justify-between pb-4 border-b border-slate-700/80 gap-3 flex-wrap">
                                <div class="flex items-center gap-3">
                                    <div class="size-11 rounded-2xl bg-gradient-to-br from-amber-400 to-[#bc955c] text-[#0d1b33] flex items-center justify-center font-black text-base shadow-lg border border-amber-300">
                                        #{{ $indice_actual + 1 }}
                                    </div>
                                    <div>
                                        <span class="text-xs uppercase tracking-wider text-slate-300 font-bold block">
                                            Reactivo {{ $indice_actual + 1 }} de {{ $total_reactivos }} · Navegación Unitaria
                                        </span>
                                        <span class="inline-flex items-center gap-1.5 text-xs text-[#ffcd65] font-bold">
                                            <i class="fas fa-atom text-[10px]"></i>
                                            <span>Asignatura: {{ $reactivoActual['nombre_asignatura'] ?? ($reactivoActual['codigo_asignatura'] ?? 'Ciencias Básicas STEM') }}</span>
                                        </span>
                                    </div>
                                </div>

                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-black uppercase tracking-wider bg-teal-950 text-teal-300 border border-teal-500/40 shadow-xs flex items-center gap-1">
                                        <i class="fas fa-forward-step text-[#ffcd65]"></i>
                                        <span>Auto-Avance 1x1</span>
                                    </span>

                                    @if($totalContestadas > 0)
                                        <span class="px-2.5 py-1 rounded-full text-[11px] font-mono font-bold bg-slate-800 text-amber-300 border border-amber-400/40 shadow-xs flex items-center gap-1" title="Porcentaje de avance completado">
                                            <i class="fas fa-bullseye text-[#ffcd65]"></i>
                                            <span>{{ $total_reactivos > 0 ? round(($totalContestadas / $total_reactivos) * 100, 1) : 0 }}% Avance</span>
                                        </span>
                                    @endif

                                    <span class="px-3 py-1 rounded-full text-xs font-black uppercase tracking-wider bg-slate-800 text-sky-300 border border-sky-400/50 shadow-xs">
                                        Nivel {{ $reactivoActual['nivel_dificultad'] ?? 2 }}
                                    </span>

                                    <!-- Indicadores de Estado con Badges de Alto Contraste (WCAG AAA) -->
                                    @if (isset($respuestas[$reactivoActual['clave_reactivo']]))
                                        <span class="px-3.5 py-1 rounded-full text-xs font-black uppercase tracking-wider bg-emerald-400 text-slate-950 flex items-center gap-1.5 shadow-md border border-emerald-300">
                                            <i class="fas fa-circle-check text-xs"></i>
                                            <span>Respondida</span>
                                        </span>
                                    @else
                                        <span class="px-3.5 py-1 rounded-full text-xs font-black uppercase tracking-wider bg-[#ffcd65] text-slate-950 flex items-center gap-1.5 shadow-md border border-amber-300 animate-pulse">
                                            <i class="fas fa-circle text-[9px]"></i>
                                            <span>Pendiente</span>
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <!-- Notificación de guardado automático sutil -->
                            @if ($notificacion_guardado)
                                <div class="mt-3 py-2 px-3.5 rounded-xl bg-teal-900/60 border border-teal-400 text-teal-200 text-xs font-bold flex items-center gap-2 shadow-sm animate-pulse">
                                    <i class="fas fa-cloud-arrow-up text-[#ffcd65]"></i>
                                    <span>{{ $notificacion_guardado }} en la base de datos oficial.</span>
                                </div>
                            @endif

                            <!-- Tarjeta Moderna del Planteamiento del Problema -->
                            <div class="mt-6 mb-6">
                                <div class="flex items-center justify-between mb-2">
                                    <h3 class="text-xs uppercase tracking-widest font-black text-[#ffcd65] flex items-center gap-1.5">
                                        <i class="fas fa-file-lines text-xs"></i>
                                        <span>Planteamiento del Problema</span>
                                    </h3>
                                    <span class="text-[10px] text-slate-400 font-mono">ID: {{ $reactivoActual['clave_reactivo'] }}</span>
                                </div>
                                <div class="text-base sm:text-lg text-white font-medium leading-relaxed bg-[#071120] p-6 rounded-2xl border-2 border-slate-700/80 shadow-inner mathjax-latex-content space-y-4">
                                    @if (!empty($reactivoActual['planteamiento']))
                                        @php
                                            $htmlPlanteamiento = app(\App\Services\HtmlSanitizerService::class)->sanitizar((string) $reactivoActual['planteamiento']);
                                        @endphp
                                        <div>
                                            {!! $htmlPlanteamiento !!}
                                        </div>
                                    @endif
                                    @if (!empty($reactivoActual['ruta_imagen']))
                                        <div class="p-3 rounded-xl bg-white/5 border border-slate-700 flex justify-center">
                                            <img src="{{ asset($reactivoActual['ruta_imagen']) }}"
                                                 alt="Estímulo visual de pregunta {{ $reactivoActual['clave_reactivo'] }}"
                                                 class="max-h-72 max-w-full rounded-lg object-contain shadow-md">
                                        </div>
                                    @endif
                                </div>
                            </div>

                            <!-- Opciones de Respuesta Agrupadas en Cards Interactivas (Texto y/o Imagen) -->
                            <div class="space-y-3.5">
                                <h3 class="text-xs uppercase tracking-wider font-bold text-slate-300 mb-2 flex items-center gap-1.5">
                                    <i class="fas fa-circle-dot text-[#ffcd65] text-xs"></i>
                                    <span>Selecciona la respuesta correcta:</span>
                                </h3>

                                @php
                                    $letrasVisuales = ['A', 'B', 'C', 'D', 'E', 'F'];
                                    $respuestaSeleccionada = $respuestas[$reactivoActual['clave_reactivo']] ?? null;
                                @endphp

                                @foreach ($reactivoActual['opciones'] as $opIndex => $opcion)
                                    @php
                                        $esEstaSeleccionada = ($respuestaSeleccionada === $opcion['letra_opcion']);
                                    @endphp

                                    <button type="button"
                                            wire:click="seleccionarRespuesta('{{ $reactivoActual['clave_reactivo'] }}', '{{ $opcion['letra_opcion'] }}', getSegundos()); tiempoInicio = Date.now();"
                                            class="w-full text-left p-4 sm:p-5 rounded-2xl border-2 transition-all duration-200 flex items-center gap-4 cursor-pointer outline-none focus:ring-4 focus:ring-[#ffcd65]/40 {{ $esEstaSeleccionada ? 'bg-gradient-to-r from-teal-950/90 via-slate-900 to-teal-950/70 border-[#ffcd65] shadow-xl ring-2 ring-[#ffcd65]/70 text-white' : 'bg-[#0a1628] border-slate-700/80 hover:border-[#bc955c] hover:bg-slate-800/80 text-slate-200 hover:text-white' }}">

                                        <!-- Indicador Visual Interactivo de Selección (sin letras para evitar copia) -->
                                        <div class="size-7 rounded-full flex items-center justify-center shrink-0 transition-colors {{ $esEstaSeleccionada ? 'bg-[#ffcd65] text-slate-950 font-black shadow-md' : 'border-2 border-slate-600 bg-slate-800/50' }}">
                                            @if ($esEstaSeleccionada)
                                                <i class="fas fa-check text-xs"></i>
                                            @endif
                                        </div>

                                        <!-- Texto y/o Imagen de la Opción de Respuesta -->
                                        <div class="flex-1 space-y-2 text-sm sm:text-base font-semibold leading-normal mathjax-latex-content {{ $esEstaSeleccionada ? 'text-white font-bold' : 'text-slate-200' }}">
                                            @if (!empty($opcion['texto_opcion']))
                                                <div>{{ $opcion['texto_opcion'] }}</div>
                                            @endif
                                            @if (!empty($opcion['ruta_imagen']))
                                                <div class="inline-block p-2 rounded-xl bg-white/95 border border-slate-600 shadow-xs">
                                                    <img src="{{ asset($opcion['ruta_imagen']) }}"
                                                         alt="Opción de respuesta"
                                                         class="max-h-36 max-w-full object-contain rounded">
                                                </div>
                                            @endif
                                        </div>
                                    </button>
                                @endforeach
                            </div>

                            <!-- Botones de Navegación Paginada -->
                            <div class="mt-8 pt-6 border-t border-[var(--ri-marino-700)] flex items-center justify-between gap-4">
                                <button type="button"
                                        wire:click="preguntaAnterior"
                                        @if ($indice_actual === 0) disabled @endif
                                        class="px-5 py-2.5 rounded-xl border border-[var(--ri-marino-600)] text-sm font-semibold transition-all flex items-center gap-2 {{ $indice_actual === 0 ? 'opacity-40 cursor-not-allowed text-[var(--ri-cielo-300)]' : 'hover:bg-[var(--ri-marino-800)] text-white' }}">
                                    <span>←</span> Anterior
                                </button>

                                <span class="text-xs text-[var(--ri-cielo-300)] font-mono hidden sm:inline">
                                    {{ $indice_actual + 1 }} de {{ $total_reactivos }}
                                </span>

                                @if ($indice_actual < $total_reactivos - 1)
                                    <button type="button"
                                            wire:click="preguntaSiguiente"
                                            class="ri-btn ri-btn-primary">
                                        Siguiente <span>→</span>
                                    </button>
                                @else
                                    <button type="button"
                                            wire:click="abrirModalFinalizar"
                                            class="ri-btn ri-btn-gold">
                                        <span>🏁</span> Finalizar Examen
                                    </button>
                                @endif
                            </div>

                        </div>
                    @else
                        <div class="bg-[var(--ri-marino-900)] border border-[var(--ri-marino-700)] rounded-2xl p-8 text-center text-[var(--ri-cielo-300)]">
                            No hay reactivos asignados disponibles para este examen.
                        </div>
                    @endif

                </main>

                <!-- COLUMNA LATERAL: CUADRÍCULA DE NAVEGACIÓN Y AVANCE (4 cols) -->
                <aside class="lg:col-span-4 space-y-6">

                    <!-- Tarjeta de Progreso General -->
                    <div class="bg-[var(--ri-marino-900)] border border-[var(--ri-marino-700)] rounded-2xl p-5 shadow-xl">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs uppercase font-bold text-[var(--ri-cielo-300)] tracking-wider">Avance Global</span>
                            <span class="text-xs font-mono font-bold text-[var(--ri-gold)]">
                                {{ $totalContestadas }}/{{ $total_reactivos }}
                                ({{ $total_reactivos > 0 ? round(($totalContestadas / $total_reactivos) * 100) : 0 }}%)
                            </span>
                        </div>

                        <!-- Barra de Progreso Visual -->
                        <div class="w-full bg-[var(--ri-marino-950)] rounded-full h-2.5 overflow-hidden border border-[var(--ri-marino-700)]">
                            <div class="bg-[var(--ri-accent-hover)] h-2.5 rounded-full transition-all duration-300"
                                 style="width: {{ $total_reactivos > 0 ? ($totalContestadas / $total_reactivos) * 100 : 0 }}%"></div>
                        </div>

                        <!-- Cuadrícula Paginada de Reactivos -->
                        <div class="mt-5">
                            <span class="text-xs text-[var(--ri-cielo-300)] font-semibold block mb-3">Navegador de Reactivos:</span>
                            <div class="grid grid-cols-5 sm:grid-cols-6 lg:grid-cols-5 gap-2 max-h-72 overflow-y-auto pr-1">
                                @foreach ($reactivos as $idx => $r)
                                    @php
                                        $estaRespondida = isset($respuestas[$r['clave_reactivo']]);
                                        $esActual = ($indice_actual === $idx);
                                    @endphp

                                    <button type="button"
                                            wire:click="cambiarPregunta({{ $idx }})"
                                            title="Pregunta {{ $idx + 1 }} {{ $estaRespondida ? '(Respondida)' : '(Pendiente)' }}"
                                            class="h-10 rounded-lg text-xs font-bold transition-all relative flex items-center justify-center {{ $esActual ? 'ring-2 ring-[var(--ri-gold)] bg-[var(--ri-marino-800)] text-[var(--ri-gold)] shadow-md' : ($estaRespondida ? 'bg-[var(--ri-accent)] hover:bg-[var(--ri-accent-hover)] text-white shadow-sm' : 'bg-[var(--ri-marino-950)] border border-[var(--ri-marino-700)] hover:border-[var(--ri-marino-500)] text-[var(--ri-cielo-300)] hover:text-white') }}">
                                        {{ $idx + 1 }}
                                        @if ($estaRespondida && !$esActual)
                                            <span class="absolute top-0.5 right-0.5 text-[8px] leading-none text-white">✓</span>
                                        @endif
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <!-- Leyenda de Estados de Reactivos -->
                        <div class="mt-4 pt-3 border-t border-[var(--ri-marino-700)] flex items-center justify-between text-[11px] text-[var(--ri-cielo-300)]">
                            <div class="flex items-center gap-1.5">
                                <span class="size-3 rounded bg-[var(--ri-accent)] inline-block"></span>
                                <span>Contestada</span>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <span class="size-3 rounded bg-[var(--ri-marino-800)] border border-[var(--ri-gold)] inline-block"></span>
                                <span>Actual</span>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <span class="size-3 rounded bg-[var(--ri-marino-950)] border border-[var(--ri-marino-700)] inline-block"></span>
                                <span>Pendiente</span>
                            </div>
                        </div>

                        <!-- Botón Principal Concluir Examen -->
                        <div class="mt-6 pt-4 border-t border-[var(--ri-marino-700)]">
                            <button type="button"
                                    wire:click="abrirModalFinalizar"
                                    class="ri-btn ri-btn-gold w-full py-3">
                                <span>🏁</span> Concluir y Enviar Examen
                            </button>
                            <p class="text-[10px] text-[var(--ri-cielo-300)] text-center mt-2">
                                Puedes concluir voluntariamente en cualquier momento antes de que expire el tiempo.
                            </p>
                        </div>
                    </div>

                </aside>

            </div>
        @endif

    </div>

    <!-- MODAL DE CONFIRMACIÓN DE ENTREGA -->
    @if ($mostrar_modal_finalizar)
        <div class="fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-[var(--ri-marino-900)] border border-[var(--ri-marino-700)] rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-4">
                <div class="size-12 rounded-full bg-[var(--ri-marino-800)] border border-[var(--ri-oro-700)] text-[var(--ri-gold)] flex items-center justify-center text-2xl mx-auto">
                    ⚠️
                </div>

                <div class="text-center">
                    <h3 class="text-lg font-black text-white">¿Deseas finalizar tu examen?</h3>
                    <p class="text-xs text-[var(--ri-cielo-300)] mt-2">
                        Has respondido <strong class="text-white">{{ $totalContestadas }}</strong> de <strong class="text-white">{{ $total_reactivos }}</strong> reactivos.
                        @php
                            $pendientes = $total_reactivos - $totalContestadas;
                        @endphp
                        @if ($pendientes > 0)
                            <span class="text-[var(--ri-gold)] block mt-1 font-semibold">
                                Tienes {{ $pendientes }} {{ $pendientes === 1 ? 'reactivo pendiente' : 'reactivos pendientes' }} sin contestar.
                            </span>
                        @endif
                    </p>
                    <p class="text-[11px] text-[var(--ri-cielo-300)] mt-2">
                        Al confirmar, tu examen será cerrado definitivamente y calificado en tiempo real. No podrás modificar tus respuestas posteriormente.
                    </p>
                </div>

                <div class="grid grid-cols-2 gap-3 pt-2">
                    <button type="button"
                            wire:click="cerrarModalFinalizar"
                            class="py-2.5 px-4 rounded-xl border border-[var(--ri-marino-600)] text-xs font-semibold hover:bg-[var(--ri-marino-800)] text-[var(--ri-cielo-100)] transition-colors">
                        Continuar Examen
                    </button>
                    <button type="button"
                            wire:click="finalizarExamen"
                            class="py-2.5 px-4 rounded-xl bg-[var(--ri-gold)] hover:bg-[var(--ri-oro-400)] text-[var(--ri-marino-950)] text-xs font-black transition-colors shadow-lg">
                        Sí, Concluir Examen
                    </button>
                </div>
            </div>
        </div>
    @endif

</div>

<!-- SCRIPT ALPINE.JS DEL TEMPORIZADOR CRONOMETRADO EN CLIENTE CON AUTO-ENVÍO -->
<script>
    function temporizadorExamen(segundosIniciales, finalizadoInicial) {
        return {
            segundos: segundosIniciales,
            finalizado: finalizadoInicial,
            intervalo: null,
            iniciar() {
                if (this.finalizado) return;
                if (this.intervalo) clearInterval(this.intervalo);
                this.intervalo = setInterval(() => {
                    if (this.segundos > 0) {
                        this.segundos--;
                    } else {
                        clearInterval(this.intervalo);
                        this.finalizado = true;
                        // Disparar auto-envío por expiración en Livewire
                        @this.tiempoAgotado();
                    }
                }, 1000);
            },
            get formateado() {
                if (this.segundos <= 0) return '00:00:00';
                const h = Math.floor(this.segundos / 3600);
                const m = Math.floor((this.segundos % 3600) / 60);
                const s = this.segundos % 60;
                return [h, m, s].map(v => String(v).padStart(2, '0')).join(':');
            },
            get esCritico() {
                return this.segundos <= 300 && this.segundos > 0;
            },
            get esAlerta() {
                return this.segundos <= 900 && this.segundos > 300;
            }
        };
    }
</script>
