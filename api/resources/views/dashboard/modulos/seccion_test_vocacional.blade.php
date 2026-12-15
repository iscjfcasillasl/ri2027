{{-- Módulo Interactivo: Test Vocacional Holland (RIASEC) --}}
@php
    $curp = (string) ($user?->curp ?? '');
    $evaluacion = \Illuminate\Support\Facades\DB::table('vw_evaluaciones_aspirantes')
        ->where('curp_alumno', $curp)
        ->where('codigo_tipo', 'VOCACIONAL_RIASEC')
        ->orderBy('fecha_inicio', 'desc')
        ->first();

    if (!$evaluacion && $curp !== '') {
        try {
            $evaluacion = app(\App\Http\Controllers\PsicometricoEstudianteController::class)
                ->asegurarEvaluacionActiva($curp, 'VOCACIONAL_RIASEC');
        } catch (\Throwable $e) {
            $evaluacion = null;
        }
    }

    $estaCompletada = ($evaluacion?->codigo_estado ?? '') === 'COMPLETADA';

    $reactivos = \Illuminate\Support\Facades\DB::table('vw_reactivos_psicometricos_catalogo')
        ->where('codigo_tipo', 'VOCACIONAL_RIASEC')
        ->where('activo', 1)
        ->orderBy('orden', 'asc')
        ->get();

    $respuestasGuardadas = [];
    if ($evaluacion) {
        $respuestasGuardadas = \Illuminate\Support\Facades\DB::table('vw_respuestas_aspirantes_psi')
            ->where('folio_evaluacion_psi', $evaluacion->folio_evaluacion_psi)
            ->pluck('letra_opcion_seleccionada', 'clave_reactivo_psi')
            ->toArray();
    }
@endphp

<div class="{{ $estaCompletada ? 'space-y-6 mi-neuro-scope' : 'h-[calc(100vh-116px)] max-h-[calc(100vh-116px)] overflow-hidden flex flex-col justify-between gap-2.5 w-full max-w-full mi-neuro-scope' }}" id="contenedorTestVocacional" data-mi-viewport-target data-hero-accent="bg-[#0d1b33]">

    <!-- Encabezado Compacto del Módulo -->
    <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-slate-200 dark:border-slate-800 shrink-0">
        <div class="flex items-center gap-2.5 min-w-0">
            <span class="size-8 rounded-xl bg-teal-50 dark:bg-teal-950/60 border border-teal-200 dark:border-teal-800 text-teal-700 dark:text-[#ffcd65] flex items-center justify-center shrink-0">
                <i class="fas fa-compass text-sm"></i>
            </span>
            <div class="min-w-0">
                <h2 class="text-base sm:text-lg font-black text-slate-900 dark:text-white leading-tight truncate">
                    Exploración de Intereses Vocacionales
                </h2>
                <p class="text-[11px] text-slate-600 dark:text-slate-300 truncate" data-mi-tts-target>
                    Responde con calma según lo que disfrutas hacer · No hay respuestas correctas ni incorrectas
                </p>
            </div>
        </div>
        <div class="flex items-center gap-2 shrink-0 flex-wrap">
            <button type="button" data-mi-toggle-dislexia aria-pressed="false" class="mi-neuro-pill" title="Modo de lectura amigable para dislexia">
                <x-ui.heroicon name="document-text" class="w-4 h-4" />
                <span>Lectura Fácil</span>
            </button>
            <button type="button" data-mi-toggle-tts aria-pressed="false" class="mi-neuro-pill" title="Audio-lectura en español (TTS)">
                <x-ui.heroicon name="eye" class="w-4 h-4" />
                <span>Audio-Lectura</span>
            </button>
            <button type="button" data-mi-toggle-viewport data-mi-viewport-selector="#contenedorTestVocacional" aria-pressed="false" class="mi-neuro-pill" title="Fijar pantalla sin scroll">
                <x-ui.heroicon name="lock-closed" class="w-4 h-4" />
                <span>Pantalla Fija</span>
            </button>
            @if($estaCompletada)
                <span class="ri-badge ri-badge-accent font-bold text-[11px]"><i class="fas fa-check-circle mr-1"></i> Perfil Explorado</span>
                <button type="button" data-voc-action="reiniciar" class="ri-btn ri-btn-outline text-xs cursor-pointer">
                    <i class="fas fa-rotate mr-1"></i> Realizar Nueva Iteración
                </button>
            @else
                <!-- Telemetría interna oculta (SPEC-004: cero cronómetros ni porcentajes visibles) -->
                <span id="telemetriaTiempoVoc" class="hidden" aria-hidden="true"><span id="segundosEnPregunta">0s</span></span>
                <span id="porcentajeVocacional" class="hidden" aria-hidden="true">0</span>
            @endif
        </div>
    </div>
    <script src="{{ asset('js/mision-instinto/neuro-inclusion.js') }}" defer></script>

    @if($estaCompletada)
        <!-- VISTA DE RESULTADOS Y DESGLOSE NEUTRAL HOLLAND -->
        <div class="space-y-6">
            <div class="bg-[#0d1b33] text-white p-6 sm:p-8 rounded-3xl shadow-xl border border-teal-500/30 relative overflow-hidden"
                 style="background: linear-gradient(135deg, #0d1b33 0%, #0f4c5c 55%, #0f766e 100%);">
                <div class="relative z-10 space-y-4">
                    <div class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full text-xs font-black uppercase text-[#ffcd65] bg-[#091426]/80 border border-[#bc955c]/50">
                        <span>Resultados de tu Perfil de Intereses</span>
                    </div>
                    <h3 class="text-2xl sm:text-3xl font-black text-white">
                        {{ $evaluacion->perfil_resultante ?? 'Perfil Analítico y Metódico' }}
                    </h3>
                    <p class="text-sm text-slate-100 max-w-3xl leading-relaxed font-medium">
                        @php
                            $descHolland = match ($evaluacion->codigo_area_primaria ?? '') {
                                'R_REALISTA' => 'Predominio práctico y técnico orientado a ingeniería aplicada, laboratorio y operación de sistemas.',
                                'I_INVESTIGATIVO' => 'Predominio analítico y científico orientado a deducción formal, tecnología e investigación aplicada.',
                                'A_ARTISTICO' => 'Predominio creativo y de diseño orientado a soluciones visuales, arquitectura de software e innovación.',
                                'S_SOCIAL' => 'Predominio colaborativo y comunitario orientado a liderazgo empático, educación y desarrollo regional.',
                                'E_EMPRENDEDOR' => 'Predominio estratégico y directivo orientado a gestión empresarial, proyectos productivos y toma de decisiones.',
                                'C_CONVENCIONAL' => 'Predominio sistemático y metódico orientado a análisis de datos, calidad y optimización operativa.',
                                default => 'Tus respuestas reflejan tu perfil base de intereses profesionales y se integran con tu experiencia en Misión Instinto.',
                            };
                        @endphp
                        {{ $descHolland }}
                    </p>
                    <div class="pt-2 flex flex-wrap gap-2">
                        <button type="button" data-voc-action="navegar" data-voc-modulo="mision-instinto" class="ri-btn ri-btn-secondary text-xs cursor-pointer">
                            <i class="fas fa-gamepad mr-1"></i> Reforzar perfil en Misión Instinto
                        </button>
                        <button type="button" data-voc-action="navegar" data-voc-modulo="test-iq" class="ri-btn ri-btn-ghost-inverse text-xs cursor-pointer">
                            <i class="fas fa-brain mr-1"></i> Complementar con Razonamiento Lógico
                        </button>
                    </div>
                </div>
            </div>

            <!-- Desglose de las 6 Dimensiones Holland -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                @php
                    $dimensiones = [
                        ['codigo' => 'R_REALISTA', 'nombre' => 'Realista (Técnico / Práctico)', 'desc' => 'Habilidad manual, manejo de instrumentos y aplicación empírica.', 'icono' => 'tools', 'color' => 'teal'],
                        ['codigo' => 'I_INVESTIGATIVO', 'nombre' => 'Investigativo (Científico / Analítico)', 'desc' => 'Resolución de problemas abstractos, lógica formal e indagación.', 'icono' => 'microscope', 'color' => 'blue'],
                        ['codigo' => 'A_ARTISTICO', 'nombre' => 'Artístico (Creativo / Expresivo)', 'desc' => 'Pensamiento lateral, originalidad y sensibilidad de diseño.', 'icono' => 'palette', 'color' => 'purple'],
                        ['codigo' => 'S_SOCIAL', 'nombre' => 'Social (Colaborativo / Asistencial)', 'desc' => 'Trabajo en equipo, docencia y comunicación empática.', 'icono' => 'users', 'color' => 'emerald'],
                        ['codigo' => 'E_EMPRENDEDOR', 'nombre' => 'Emprendedor (Iniciativa / Liderazgo)', 'desc' => 'Negociación, gestión de proyectos y persuasión estratégica.', 'icono' => 'chart-line', 'color' => 'amber'],
                        ['codigo' => 'C_CONVENCIONAL', 'nombre' => 'Convencional (Estructura / Método)', 'desc' => 'Sistematicidad, manejo de datos y fidelidad a protocolos.', 'icono' => 'clipboard-check', 'color' => 'slate'],
                    ];
                @endphp

                @foreach($dimensiones as $dim)
                    @php
                        $esPrimaria = ($evaluacion->codigo_area_primaria ?? '') === $dim['codigo'];
                        $esSecundaria = ($evaluacion->codigo_area_secundaria ?? '') === $dim['codigo'];
                    @endphp
                    <div class="ri-card p-5 rounded-2xl border-2 {{ $esPrimaria ? 'border-teal-500 shadow-md ring-2 ring-teal-500/20' : ($esSecundaria ? 'border-amber-400' : 'border-slate-200 dark:border-slate-800') }}">
                        <div class="flex items-center justify-between mb-3">
                            <span class="size-10 rounded-xl bg-slate-100 dark:bg-slate-800 text-teal-700 dark:text-[#ffcd65] flex items-center justify-center text-lg">
                                <i class="fas fa-{{ $dim['icono'] }}"></i>
                            </span>
                            @if($esPrimaria)
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase bg-teal-100 text-teal-800 dark:bg-teal-950 dark:text-teal-300">
                                    Afinidad Primaria
                                </span>
                            @elseif($esSecundaria)
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300">
                                    Afinidad Secundaria
                                </span>
                            @endif
                        </div>
                        <h4 class="text-sm font-black text-[var(--ri-text)]">{{ $dim['nombre'] }}</h4>
                        <p class="text-xs text-[var(--ri-text-secondary)] mt-1 leading-relaxed">{{ $dim['desc'] }}</p>
                    </div>
                @endforeach
            </div>

            <!-- Botón de reintento para afinar habilidades -->
            <div class="ri-card p-5 rounded-2xl border border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h4 class="text-sm font-black text-[var(--ri-text)]">Cálculo Iterativo y Repetibilidad</h4>
                    <p class="text-xs text-[var(--ri-text-secondary)]">Puedes volver a responder la batería vocacional cuantas veces desees. El sistema recalcula y afina la precisión de tus habilidades.</p>
                </div>
                <button type="button" data-voc-action="reiniciar" class="ri-btn ri-btn-primary text-xs shrink-0 cursor-pointer">
                    <i class="fas fa-rotate mr-1"></i> Iniciar Nueva Evaluación
                </button>
            </div>
        </div>

    @else
        <!-- VISTA DE CUESTIONARIO UNITARIO AJUSTADO AL PANEL (0 SCROLL VERTICAL Y HORIZONTAL · PLA-141) -->
        <div class="flex-1 min-h-0 flex flex-col justify-between gap-2.5 overflow-hidden w-full max-w-4xl mx-auto" id="cuestionarioUnitarioVocacional">
            <!-- Barra de progreso compacta -->
            <div class="shrink-0 px-1 space-y-1.5">
                <div class="flex items-center justify-between text-[11px] font-bold text-slate-700 dark:text-slate-300">
                    <span id="textoContadorVocacional" class="text-teal-800 dark:text-[#ffcd65] font-black">Exploración Vocacional</span>
                    <span>Avance automático · Cada respuesta se guarda al instante</span>
                </div>
                <div class="w-full h-2.5 rounded-full bg-slate-200 dark:bg-slate-800 overflow-hidden">
                    <div id="barraProgresoVocacional"
                         class="h-full rounded-full transition-all duration-300"
                         style="width: {{ count($reactivos) > 0 ? round((count($respuestasGuardadas) / count($reactivos)) * 100) : 0 }}%; background: linear-gradient(90deg, #0f766e 0%, #0d9488 60%, #bc955c 100%);"></div>
                </div>
                <div class="hidden">
                    @foreach($reactivos as $idx => $r)
                        @php
                            $cClave = $r->clave ?? $r->clave_reactivo_psi ?? '';
                            $cRespondida = isset($respuestasGuardadas[$cClave]);
                        @endphp
                        <button type="button" id="pill_voc_{{ $idx }}" data-respondida="{{ $cRespondida ? '1' : '0' }}">{{ $idx + 1 }}</button>
                    @endforeach
                </div>
            </div>

            <!-- Formulario de Reactivos (Ajustado al espacio restante sin desbordamiento) -->
            <form id="formTestVocacional" class="flex-1 min-h-0 flex flex-col justify-center overflow-hidden">
                <input type="hidden" id="vocacionalFolio" value="{{ $evaluacion?->folio_evaluacion_psi ?? '' }}">

                @foreach($reactivos as $index => $reactivo)
                    @php
                        $claveReactivo = $reactivo->clave ?? $reactivo->clave_reactivo_psi ?? '';
                        $respuestaActual = $respuestasGuardadas[$claveReactivo] ?? null;
                    @endphp
                    <div class="voc-card-item {{ $index === 0 ? 'flex' : 'hidden' }} flex-col justify-between flex-1 min-h-0 ri-card p-4 sm:p-6 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm transition-all duration-200 overflow-hidden"
                         id="card_voc_{{ $claveReactivo }}"
                         data-index="{{ $index }}"
                         data-clave="{{ $claveReactivo }}">

                        <!-- Planteamiento Centrado -->
                        <div class="flex-1 min-h-0 flex flex-col items-center justify-center text-center px-2 space-y-2">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-teal-50 dark:bg-teal-950 text-teal-800 dark:text-teal-300 border border-teal-200 dark:border-teal-800">
                                Afirmación #{{ $index + 1 }}
                            </span>
                            @if(!empty($reactivo->planteamiento))
                                <p class="text-lg sm:text-xl lg:text-2xl font-extrabold text-slate-900 dark:text-white leading-snug max-w-3xl">
                                    {{ $reactivo->planteamiento }}
                                </p>
                            @endif
                            @if(!empty($reactivo->ruta_imagen))
                                <img src="{{ asset($reactivo->ruta_imagen) }}" alt="Estímulo vocacional" class="max-h-28 object-contain rounded-lg bg-white p-1 border border-slate-200">
                            @endif
                            <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Elige el gesto de Tekí que mejor refleja tu afinidad:</p>
                        </div>

                        <!-- Opciones de Afinidad SIN Números + Caras Expresivas de Tekí (Cuadrícula 2x2) -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 sm:gap-3 max-w-3xl w-full mx-auto py-2 shrink-0">
                            @php
                                $opcionesLikert = [
                                    ['letra' => 'A', 'texto' => 'Totalmente en desacuerdo', 'color' => 'rose',  'gesto' => 'muy_desacuerdo'],
                                    ['letra' => 'B', 'texto' => 'En desacuerdo',            'color' => 'amber', 'gesto' => 'desacuerdo'],
                                    ['letra' => 'C', 'texto' => 'De acuerdo',               'color' => 'sky',   'gesto' => 'acuerdo'],
                                    ['letra' => 'D', 'texto' => 'Totalmente de acuerdo',    'color' => 'teal',  'gesto' => 'muy_acuerdo'],
                                ];
                            @endphp
                            @foreach($opcionesLikert as $op)
                                @php
                                    $esSeleccionada = ($respuestaActual === $op['letra']);
                                    $colorClases = match($op['color']) {
                                        'rose'  => $esSeleccionada ? 'border-rose-500 bg-rose-50/90 dark:bg-rose-950/40 text-rose-950 dark:text-rose-100 ring-2 ring-rose-400/50 shadow-sm' : 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 hover:border-rose-400 hover:bg-rose-50/40 text-slate-900 dark:text-slate-100',
                                        'amber' => $esSeleccionada ? 'border-amber-500 bg-amber-50/90 dark:bg-amber-950/40 text-amber-950 dark:text-amber-100 ring-2 ring-amber-400/50 shadow-sm' : 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 hover:border-amber-400 hover:bg-amber-50/40 text-slate-900 dark:text-slate-100',
                                        'sky'   => $esSeleccionada ? 'border-sky-500 bg-sky-50/90 dark:bg-sky-950/40 text-sky-950 dark:text-sky-100 ring-2 ring-sky-400/50 shadow-sm' : 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 hover:border-sky-400 hover:bg-sky-50/40 text-slate-900 dark:text-slate-100',
                                        'teal'  => $esSeleccionada ? 'border-teal-600 bg-teal-50/90 dark:bg-teal-950/40 text-teal-950 dark:text-teal-100 ring-2 ring-teal-500/50 shadow-sm' : 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 hover:border-teal-500 hover:bg-teal-50/40 text-slate-900 dark:text-slate-100',
                                    };
                                @endphp
                                <label class="opcion-likert-label flex items-center gap-3 px-3.5 py-3 rounded-2xl border-2 transition-all duration-150 cursor-pointer text-sm sm:text-[15px] font-bold shadow-xs {{ $colorClases }}"
                                       data-color="{{ $op['color'] }}">
                                    <input type="radio"
                                           name="resp_{{ $claveReactivo }}"
                                           value="{{ $op['letra'] }}"
                                           {{ $esSeleccionada ? 'checked' : '' }}
                                           data-voc-change-opcion="1"
                                           data-voc-clave="{{ $claveReactivo }}"
                                           data-voc-letra="{{ $op['letra'] }}"
                                           data-voc-index="{{ $index }}"
                                           data-voc-color="{{ $op['color'] }}"
                                           class="sr-only">
                                    <!-- Rostro Expresivo SVG de Tekí Iguana -->
                                    <span class="size-10 shrink-0 inline-flex items-center justify-center rounded-full bg-emerald-50 dark:bg-slate-800 border border-emerald-200/80 dark:border-slate-700" aria-hidden="true">
                                        <svg viewBox="0 0 48 48" class="size-9">
                                            <!-- Crestas naranja-amarillo de Tekí -->
                                            <path d="M16 10 L19 4 L22 9 L25 3 L28 9 L32 5 L32 12" fill="#f59e0b" stroke="#ea580c" stroke-width="1.2" stroke-linejoin="round"/>
                                            <!-- Cabeza verde Tekí -->
                                            <ellipse cx="24" cy="27" rx="16" ry="14" fill="#65a30d" stroke="#365314" stroke-width="1.6"/>
                                            <ellipse cx="24" cy="31" rx="12" ry="8" fill="#bef264" opacity="0.65"/>
                                            @if($op['gesto'] === 'muy_desacuerdo')
                                                <!-- Cejas fruncidas y boca muy molesta -->
                                                <path d="M13 20 L20 23 M35 20 L28 23" stroke="#1e293b" stroke-width="2.2" stroke-linecap="round"/>
                                                <circle cx="17.5" cy="24.5" r="2.2" fill="#0f172a"/>
                                                <circle cx="30.5" cy="24.5" r="2.2" fill="#0f172a"/>
                                                <path d="M16 34 Q24 27 32 34" fill="none" stroke="#9f1239" stroke-width="2.6" stroke-linecap="round"/>
                                            @elseif($op['gesto'] === 'desacuerdo')
                                                <!-- Ojos dudosos y boca ligeramente inclinada -->
                                                <circle cx="17.5" cy="24" r="3" fill="#fff"/>
                                                <circle cx="30.5" cy="24" r="3" fill="#fff"/>
                                                <circle cx="18.2" cy="24.4" r="1.6" fill="#0f172a"/>
                                                <circle cx="31.2" cy="24.4" r="1.6" fill="#0f172a"/>
                                                <path d="M17 33 Q24 30.5 31 32.5" fill="none" stroke="#92400e" stroke-width="2.4" stroke-linecap="round"/>
                                            @elseif($op['gesto'] === 'acuerdo')
                                                <!-- Ojos alegres y sonrisa cálida -->
                                                <circle cx="17.5" cy="23.5" r="3.2" fill="#fff"/>
                                                <circle cx="30.5" cy="23.5" r="3.2" fill="#fff"/>
                                                <circle cx="17.8" cy="23.5" r="1.8" fill="#0f172a"/>
                                                <circle cx="30.8" cy="23.5" r="1.8" fill="#0f172a"/>
                                                <path d="M16.5 30.5 Q24 36 31.5 30.5" fill="none" stroke="#065f46" stroke-width="2.5" stroke-linecap="round"/>
                                            @else
                                                <!-- Ojos brillantes con destello y gran sonrisa entusiasta -->
                                                <circle cx="17.5" cy="23" r="3.6" fill="#fff"/>
                                                <circle cx="30.5" cy="23" r="3.6" fill="#fff"/>
                                                <circle cx="17.8" cy="23" r="2.1" fill="#0f172a"/>
                                                <circle cx="30.8" cy="23" r="2.1" fill="#0f172a"/>
                                                <circle cx="16.8" cy="21.8" r="0.9" fill="#facc15"/>
                                                <circle cx="29.8" cy="21.8" r="0.9" fill="#facc15"/>
                                                <path d="M15 29.5 Q24 39 33 29.5 Z" fill="#065f46" stroke="#064e3b" stroke-width="1.4"/>
                                            @endif
                                        </svg>
                                    </span>
                                    <span class="flex-1 leading-tight">{{ $op['texto'] }}</span>
                                    <i class="fas fa-check voc-check-icon text-teal-600 dark:text-[#ffcd65] {{ $esSeleccionada ? '' : 'hidden' }}"></i>
                                </label>
                            @endforeach
                        </div>

                        <!-- Controles de Navegación Unitaria Compactos -->
                        <div class="pt-2.5 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between gap-2 shrink-0">
                            <button type="button"
                                    data-voc-action="anterior"
                                    {{ $index === 0 ? 'disabled' : '' }}
                                    class="ri-btn ri-btn-outline text-xs py-1.5 px-3.5 {{ $index === 0 ? 'opacity-40 cursor-not-allowed' : 'cursor-pointer' }}">
                                <i class="fas fa-arrow-left mr-1"></i> Anterior
                            </button>

                            <span id="feedback_voc_{{ $claveReactivo }}" class="hidden text-[11px] font-bold text-teal-700 dark:text-teal-300">
                                <i class="fas fa-check-circle mr-1"></i> Guardado...
                            </span>

                            @if($index < count($reactivos) - 1)
                                <button type="button"
                                        data-voc-action="siguiente"
                                        class="ri-btn ri-btn-primary text-xs py-1.5 px-4 cursor-pointer">
                                    <span>Siguiente</span> <i class="fas fa-arrow-right ml-1"></i>
                                </button>
                            @else
                                <button type="button"
                                        data-voc-action="mostrar-conclusion"
                                        class="ri-btn ri-btn-primary text-xs py-1.5 px-4 cursor-pointer font-bold">
                                    <span>Revisar y Concluir</span> <i class="fas fa-flag-checkered ml-1"></i>
                                </button>
                            @endif
                        </div>
                    </div>
                @endforeach

                <!-- PANTALLA COMPLETA DE CONCLUSIÓN (AL TERMINAR TODAS LAS PREGUNTAS · PLA-141) -->
                <div id="pantallaConclusionVocacional"
                     class="hidden flex-1 min-h-0 flex-col items-center justify-center text-center ri-card p-6 sm:p-10 rounded-2xl border border-teal-200 dark:border-teal-800 shadow-md space-y-5">
                    <img src="{{ asset('images/optimized/teki-oficial.webp') }}" alt="Tekí" class="size-24 object-contain mx-auto">
                    <div class="space-y-2 max-w-lg">
                        <span class="ri-badge ri-badge-accent text-[11px] font-black uppercase">Exploración Completada</span>
                        <h3 class="text-xl sm:text-2xl font-black text-slate-900 dark:text-white">
                            ¡Excelente trabajo! Has respondido todas las afirmaciones
                        </h3>
                        <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300">
                            Presiona el botón para conocer tu perfil de intereses vocacionales y actualizar tu Perfil Integral de Talento.
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center justify-center gap-3 pt-1">
                        <button type="button"
                                data-voc-action="volver-revisar"
                                class="ri-btn ri-btn-outline text-xs px-4 py-2.5 cursor-pointer">
                            <i class="fas fa-arrow-left mr-1.5"></i> Revisar última afirmación
                        </button>
                        <button type="button"
                                data-voc-action="finalizar"
                                id="btnFinalizarVocacional"
                                class="ri-btn ri-btn-primary px-7 py-3 text-sm font-black shadow-lg cursor-pointer">
                            <i class="fas fa-check-circle mr-2"></i> Concluir y Ver Perfil de Intereses
                        </button>
                    </div>
                </div>
            </form>
        </div>
    @endif

</div>

<script>
    let indiceActualVocacional = 0;
    let tiempoInicioPreguntaVoc = Date.now();
    let intervaloTiempoVoc = null;

    function iniciarContadorTiempoVoc() {
        tiempoInicioPreguntaVoc = Date.now();
        if (intervaloTiempoVoc) clearInterval(intervaloTiempoVoc);
        intervaloTiempoVoc = setInterval(() => {
            const seg = Math.round((Date.now() - tiempoInicioPreguntaVoc) / 1000);
            const el = document.getElementById('segundosEnPregunta');
            if (el) el.innerText = `${seg}s`;
        }, 1000);
    }

    function mostrarPantallaConclusionVocacional() {
        document.querySelectorAll('.voc-card-item').forEach(card => {
            card.classList.add('hidden');
            card.classList.remove('flex', 'block');
        });
        const cierre = document.getElementById('pantallaConclusionVocacional');
        if (cierre) {
            cierre.classList.remove('hidden');
            cierre.classList.add('flex');
        }
    }

    function volverARevisarVocacional() {
        const cierre = document.getElementById('pantallaConclusionVocacional');
        if (cierre) {
            cierre.classList.add('hidden');
            cierre.classList.remove('flex');
        }
        mostrarPreguntaVocacional(Math.max(0, {{ count($reactivos) }} - 1));
    }

    function mostrarPreguntaVocacional(indice) {
        const cierre = document.getElementById('pantallaConclusionVocacional');
        if (cierre) {
            cierre.classList.add('hidden');
            cierre.classList.remove('flex');
        }
        const cards = document.querySelectorAll('.voc-card-item');
        if (!cards.length) return;

        if (indice < 0) indice = 0;
        if (indice >= cards.length) indice = cards.length - 1;
        indiceActualVocacional = indice;

        cards.forEach((card, idx) => {
            if (idx === indice) {
                card.classList.remove('hidden', 'block');
                card.classList.add('flex');
            } else {
                card.classList.add('hidden');
                card.classList.remove('flex', 'block');
            }
        });

        const numEl = document.getElementById('numPreguntaActual');
        if (numEl) numEl.innerText = (indice + 1);

        iniciarContadorTiempoVoc();
    }

    function siguientePreguntaVocacional() {
        const total = {{ count($reactivos) }};
        if (indiceActualVocacional < total - 1) {
            mostrarPreguntaVocacional(indiceActualVocacional + 1);
        }
    }

    function anteriorPreguntaVocacional() {
        if (indiceActualVocacional > 0) {
            mostrarPreguntaVocacional(indiceActualVocacional - 1);
        }
    }

    function irAPreguntaVocacional(indice) {
        mostrarPreguntaVocacional(indice);
    }

    async function seleccionarOpcionVocacionalConAvance(claveReactivo, letraOpcion, index, color = 'teal') {
        const segundos = Math.max(1, Math.round((Date.now() - tiempoInicioPreguntaVoc) / 1000));

        // Resaltado instantáneo en DOM de la opción Likert seleccionada con semántica decorativa
        const card = document.getElementById(`card_voc_${claveReactivo}`);
        if (card) {
            card.querySelectorAll('.opcion-likert-label').forEach(lbl => {
                const radio = lbl.querySelector('input[type="radio"]');
                const check = lbl.querySelector('.voc-check-icon');
                const activo = radio && radio.value === letraOpcion;
                const c = lbl.dataset.color || 'teal';

                // Limpiar posibles estados activos previos
                lbl.classList.remove('border-rose-500', 'border-amber-500', 'border-sky-500', 'border-teal-600',
                                     'bg-rose-50/90', 'bg-amber-50/90', 'bg-sky-50/90', 'bg-teal-50/90',
                                     'ring-2', 'ring-rose-400/50', 'ring-amber-400/50', 'ring-sky-400/50', 'ring-teal-500/50');

                if (activo) {
                    const borderCls = c === 'rose' ? 'border-rose-500' : (c === 'amber' ? 'border-amber-500' : (c === 'sky' ? 'border-sky-500' : 'border-teal-600'));
                    const bgCls = c === 'rose' ? 'bg-rose-50/90' : (c === 'amber' ? 'bg-amber-50/90' : (c === 'sky' ? 'bg-sky-50/90' : 'bg-teal-50/90'));
                    const ringCls = c === 'rose' ? 'ring-rose-400/50' : (c === 'amber' ? 'ring-amber-400/50' : (c === 'sky' ? 'ring-sky-400/50' : 'ring-teal-500/50'));
                    lbl.classList.add(borderCls, bgCls, 'ring-2', ringCls);
                    lbl.classList.remove('border-slate-200', 'dark:border-slate-700');
                } else {
                    lbl.classList.add('border-slate-200', 'dark:border-slate-700');
                }
                if (check) check.classList.toggle('hidden', !activo);
            });
        }
        
        // Feedback visual inmediato
        const feedback = document.getElementById(`feedback_voc_${claveReactivo}`);
        if (feedback) feedback.classList.remove('hidden');

        // Marcar pill como respondida de forma explícita
        const pill = document.getElementById(`pill_voc_${index}`);
        if (pill) {
            pill.dataset.respondida = '1';
        }

        // Actualizar barra de progreso inmediatamente al seleccionar respuesta
        actualizarProgresoVocacional();

        // Guardado asíncrono en backend con telemetría
        await guardarOpcionVocacional(claveReactivo, letraOpcion, segundos);

        // Auto-avance unitario después de 240ms; al concluir la última pregunta abre la pantalla completa de conclusión
        setTimeout(() => {
            if (feedback) feedback.classList.add('hidden');
            const total = {{ count($reactivos) }};
            const marcados = document.querySelectorAll('#formTestVocacional input[type="radio"]:checked').length;
            if (index < total - 1) {
                siguientePreguntaVocacional();
            } else if (marcados >= total) {
                mostrarPantallaConclusionVocacional();
            }
        }, 240);
    }

    async function guardarOpcionVocacional(claveReactivo, letraOpcion, tiempoSegundos = 0) {
        const folioInput = document.getElementById('vocacionalFolio');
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
                actualizarProgresoVocacional();
            }
        } catch (e) {
            console.error('Error al guardar respuesta vocacional:', e);
        }
    }

    function actualizarProgresoVocacional() {
        const total = {{ count($reactivos) }};
        const marcados = document.querySelectorAll('#formTestVocacional input[type="radio"]:checked').length;
        const porcentaje = total > 0 ? Math.round((marcados / total) * 100) : 0;

        const countEl = document.getElementById('respondidasCount');
        const pctEl = document.getElementById('porcentajeVocacional');
        const barraEl = document.getElementById('barraProgresoVocacional');

        if (countEl) countEl.innerText = marcados;
        if (pctEl) pctEl.innerText = `${porcentaje}%`;
        if (barraEl) barraEl.style.width = `${porcentaje}%`;
    }

    // Auto-arranque al cargar y sincronización inicial de la barra de progreso
    iniciarContadorTiempoVoc();
    actualizarProgresoVocacional();

    async function finalizarEvaluacionVocacional() {
        const folio = document.getElementById('vocacionalFolio')?.value || '';
        const total = {{ count($reactivos) }};
        const marcados = document.querySelectorAll('#formTestVocacional input[type="radio"]:checked').length;

        if (marcados < total) {
            const faltan = total - marcados;
            const continuar = await window.appConfirm(
                `Aún tienes ${faltan} afirmación(es) sin responder. ¿Deseas concluir la evaluación con las respuestas actuales?`,
                'Concluir Test Vocacional'
            );
            if (!continuar) return;
        }

        try {
            const baseUrl = window.BASE_URL || '';
            const res = await fetch(`${baseUrl}/estudiante/psicometrico/finalizar-vocacional`, {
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
                if (typeof window.appAlert === 'function') {
                    await window.appAlert('¡Evaluación Vocacional completada exitosamente! Mostrando tu perfil de intereses...', 'success', 'Test Vocacional Completado');
                }
                if (typeof window.cargarModuloAsincrono === 'function') {
                    window.cargarModuloAsincrono('test-vocacional');
                }
            } else if (typeof window.appAlert === 'function') {
                await window.appAlert(data?.message || 'Ocurrió un error al procesar el perfil.', 'warning', 'Aviso de Evaluación');
            }
        } catch (e) {
            if (typeof window.appAlert === 'function') {
                await window.appAlert('Error de conexión al finalizar evaluación: ' + e.message, 'error', 'Error de Red');
            }
        }
    }

    async function reiniciarEvaluacionVocacional() {
        const confirmar = await window.appConfirm(
            '¿Deseas responder nuevamente el Test Vocacional? Podrás actualizar tus intereses desde cero.',
            'Nueva Evaluación Vocacional'
        );
        if (!confirmar) return;

        try {
            const baseUrl = window.BASE_URL || '';
            const res = await fetch(`${baseUrl}/estudiante/psicometrico/vocacional/reiniciar`, {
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
                    window.cargarModuloAsincrono('test-vocacional');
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

    (function bindDelegacionAccionesVocacionales() {
        const cont = document.getElementById('contenedorTestVocacional');
        if (!cont || cont.dataset.vocActionsBound === '1') return;
        cont.dataset.vocActionsBound = '1';
        cont.addEventListener('click', function (ev) {
            const btn = ev.target.closest('[data-voc-action]');
            if (!btn || btn.disabled) return;
            const accion = btn.dataset.vocAction;
            if (accion === 'reiniciar') reiniciarEvaluacionVocacional();
            else if (accion === 'navegar' && typeof navegarSidebar === 'function') navegarSidebar(btn.dataset.vocModulo || '');
            else if (accion === 'anterior') anteriorPreguntaVocacional();
            else if (accion === 'siguiente') siguientePreguntaVocacional();
            else if (accion === 'mostrar-conclusion') mostrarPantallaConclusionVocacional();
            else if (accion === 'volver-revisar') volverARevisarVocacional();
            else if (accion === 'finalizar') finalizarEvaluacionVocacional();
        });
        cont.addEventListener('change', function (ev) {
            const radio = ev.target.closest('input[data-voc-change-opcion="1"]');
            if (!radio) return;
            seleccionarOpcionVocacionalConAvance(
                radio.dataset.vocClave || '',
                radio.dataset.vocLetra || '',
                Number(radio.dataset.vocIndex || 0),
                radio.dataset.vocColor || ''
            );
        });
    })();
</script>
