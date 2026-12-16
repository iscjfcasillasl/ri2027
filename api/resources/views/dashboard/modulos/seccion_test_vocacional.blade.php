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

    // SPEC-036: Calcular reactivo exacto para retomar donde lo dejó el estudiante
    $totalReactivosVoc = count($reactivos);
    $indiceInicialVoc = 0;
    $abrirConclusionVoc = false;
    if (!$estaCompletada && $totalReactivosVoc > 0 && count($respuestasGuardadas) > 0) {
        $primerPendienteVoc = null;
        foreach ($reactivos as $idxR => $rItem) {
            $kClave = $rItem->clave ?? $rItem->clave_reactivo_psi ?? '';
            if (!isset($respuestasGuardadas[$kClave])) {
                $primerPendienteVoc = $idxR;
                break;
            }
        }
        if ($primerPendienteVoc !== null) {
            $indiceInicialVoc = $primerPendienteVoc;
        } else {
            $indiceInicialVoc = $totalReactivosVoc - 1;
            $abrirConclusionVoc = true;
        }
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
        <div class="flex items-center gap-1.5 shrink-0 flex-wrap">
            <button type="button" data-mi-toggle-dislexia aria-pressed="false" class="mi-neuro-pill" title="Lectura amigable para dislexia">
                <x-ui.heroicon name="document-text" class="w-4 h-4" />
                <span class="hidden sm:inline">Lectura fácil</span>
            </button>
            <button type="button" data-mi-toggle-tts aria-pressed="false" class="mi-neuro-pill" title="Escuchar pregunta en voz alta">
                <x-ui.heroicon name="speaker-wave" class="w-4 h-4" />
                <span class="hidden sm:inline">Escuchar</span>
            </button>
            <button type="button" data-mi-toggle-viewport data-mi-viewport-selector="#contenedorTestVocacional" aria-pressed="false" class="mi-neuro-pill" title="Fijar pantalla sin desplazamiento">
                <x-ui.heroicon name="arrows-pointing-out" class="w-4 h-4" />
                <span class="hidden sm:inline">Pantalla fija</span>
            </button>
            @if($estaCompletada)
                <span class="ri-badge ri-badge-accent font-bold text-[11px] inline-flex items-center gap-1">
                    <x-ui.heroicon name="check-circle" class="w-3.5 h-3.5" />
                    <span>Perfil Explorado</span>
                </span>
                <button type="button" data-voc-action="reiniciar" class="ri-btn ri-btn-outline text-xs cursor-pointer inline-flex items-center gap-1" title="Volver a responder el test">
                    <x-ui.heroicon name="arrow-path" class="w-4 h-4" />
                    <span>Repetir</span>
                </button>
            @else
                <!-- Telemetría interna oculta (SPEC-004: cero cronómetros ni porcentajes visibles) -->
                <span id="telemetriaTiempoVoc" class="hidden" aria-hidden="true"><span id="segundosEnPregunta">0s</span></span>
                <span id="porcentajeVocacional" class="hidden" aria-hidden="true">0</span>
            @endif
        </div>
    </div>
    <link rel="stylesheet" href="{{ asset('css/mision-instinto-consola.css') }}?v={{ file_exists(public_path('css/mision-instinto-consola.css')) ? filemtime(public_path('css/mision-instinto-consola.css')) : '1' }}">
    <script src="{{ asset('js/mision-instinto/neuro-inclusion.js') }}" defer></script>

    @if($estaCompletada)
        <!-- VISTA DE RESULTADOS Y DESGLOSE NEUTRAL HOLLAND -->
        <div class="space-y-6">
            <div class="mi-voc-hero-banner text-white p-6 sm:p-8 rounded-3xl shadow-xl border border-teal-500/30 relative overflow-hidden">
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
        <!-- VISTA DE CUESTIONARIO UNITARIO A ANCHO COMPLETO (0 SCROLL VERTICAL Y HORIZONTAL · SPEC-036) -->
        <div class="flex-1 min-h-0 flex flex-col justify-between gap-2 overflow-hidden w-full" id="cuestionarioUnitarioVocacional">
            <!-- Barra de progreso compacta -->
            <div class="shrink-0 px-0.5 space-y-1">
                <div class="flex items-center justify-between text-[11px] font-bold text-slate-700 dark:text-slate-300">
                    <span id="textoContadorVocacional" class="text-teal-800 dark:text-[#ffcd65] font-black">¿Qué tanto va contigo?</span>
                    <span class="inline-flex items-center gap-1 text-slate-500 dark:text-slate-400">
                        <x-ui.heroicon name="cloud-arrow-up" class="w-3.5 h-3.5 text-teal-600" />
                        <span>Se guarda solo · retomas donde lo dejaste</span>
                    </span>
                </div>
                <div class="w-full h-2 rounded-full bg-slate-200 dark:bg-slate-800 overflow-hidden">
                    <div id="barraProgresoVocacional"
                         class="mi-voc-progress-fill h-full rounded-full transition-all duration-300"></div>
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

            <!-- Formulario de Reactivos a Ancho Completo sin Desbordamiento -->
            <form id="formTestVocacional" class="flex-1 min-h-0 flex flex-col justify-center overflow-hidden w-full">
                <input type="hidden" id="vocacionalFolio" value="{{ $evaluacion?->folio_evaluacion_psi ?? '' }}">

                @foreach($reactivos as $index => $reactivo)
                    @php
                        $claveReactivo = $reactivo->clave ?? $reactivo->clave_reactivo_psi ?? '';
                        $respuestaActual = $respuestasGuardadas[$claveReactivo] ?? null;
                        $mostrarEstaCard = (!$abrirConclusionVoc && $index === $indiceInicialVoc);
                        $tieneImagenVoc = !empty($reactivo->ruta_imagen);
                    @endphp
                    <div class="voc-card-item {{ $mostrarEstaCard ? 'flex' : 'hidden' }} flex-col justify-between flex-1 min-h-0 w-full ri-card p-4 sm:p-6 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm transition-all duration-200 overflow-hidden"
                         id="card_voc_{{ $claveReactivo }}"
                         data-index="{{ $index }}"
                         data-clave="{{ $claveReactivo }}">

                        <!-- Planteamiento a Ancho Completo (con imagen lateral cuando exista en BD) -->
                        <div class="flex-1 min-h-0 flex items-center justify-center w-full px-1 sm:px-3">
                            @if($tieneImagenVoc)
                                <div class="grid grid-cols-1 md:grid-cols-12 gap-4 items-center w-full">
                                    <div class="md:col-span-7 text-left space-y-2">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-teal-50 dark:bg-teal-950 text-teal-800 dark:text-teal-300 border border-teal-200 dark:border-teal-800">
                                            Exploración con Tekí
                                        </span>
                                        @if(!empty($reactivo->planteamiento))
                                            <p class="text-lg sm:text-xl lg:text-2xl font-extrabold text-slate-900 dark:text-white leading-snug" data-mi-tts-target>
                                                {{ $reactivo->planteamiento }}
                                            </p>
                                        @endif
                                        <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Elige la expresión de Tekí que más se parezca a ti (puedes cambiarla cuando quieras).</p>
                                    </div>
                                    <div class="md:col-span-5 flex justify-center">
                                        <div class="p-2 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700">
                                            <img src="{{ asset($reactivo->ruta_imagen) }}"
                                                 alt="{{ $reactivo->texto_alt_imagen ?? 'Ilustración de interés vocacional' }}"
                                                 class="max-h-[28vh] max-w-full object-contain rounded-xl bg-white p-1">
                                        </div>
                                    </div>
                                </div>
                            @else
                                <div class="flex flex-col items-center justify-center text-center space-y-2.5 w-full max-w-5xl mx-auto">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-teal-50 dark:bg-teal-950 text-teal-800 dark:text-teal-300 border border-teal-200 dark:border-teal-800">
                                        Exploración con Tekí
                                    </span>
                                    @if(!empty($reactivo->planteamiento))
                                        <p class="text-xl sm:text-2xl lg:text-[26px] font-extrabold text-slate-900 dark:text-white leading-snug w-full" data-mi-tts-target>
                                            {{ $reactivo->planteamiento }}
                                        </p>
                                    @endif
                                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Elige la expresión de Tekí que mejor refleja cómo te sientes con esto (si dudas, puedes cambiarla).</p>
                                </div>
                            @endif
                        </div>

                        <!-- 4 Expresiones Reales de Tekí en Lenguaje Juvenil Natural (Ancho Completo · 1 sola paloma activa · SPEC-036) -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-2.5 sm:gap-3 w-full py-2 shrink-0">
                            @php
                                $opcionesLikert = [
                                    ['letra' => 'A', 'texto' => 'Nada que ver conmigo', 'color' => 'rose',  'img' => 'images/teki/teki-likert-a.webp', 'halo' => 'bg-rose-50 border-rose-300',  'tag' => 'Paso de esto'],
                                    ['letra' => 'B', 'texto' => 'Mmm, no mucho',        'color' => 'amber', 'img' => 'images/teki/teki-likert-b.webp', 'halo' => 'bg-amber-50 border-amber-300', 'tag' => 'Poco interés'],
                                    ['letra' => 'C', 'texto' => 'Sí me late',           'color' => 'sky',   'img' => 'images/teki/teki-likert-c.webp', 'halo' => 'bg-sky-50 border-sky-300',     'tag' => 'Me atrae'],
                                    ['letra' => 'D', 'texto' => '¡Totalmente yo!',      'color' => 'teal',  'img' => 'images/teki/teki-likert-d.webp', 'halo' => 'bg-teal-50 border-teal-400',   'tag' => 'Me encanta'],
                                ];
                            @endphp
                            @foreach($opcionesLikert as $op)
                                @php
                                    $esSeleccionada = ($respuestaActual === $op['letra']);
                                    $colorClases = match($op['color']) {
                                        'rose'  => $esSeleccionada ? 'is-selected border-rose-500 bg-rose-50/90 dark:bg-rose-950/40 text-rose-950 dark:text-rose-100 ring-2 ring-rose-400/50 shadow-sm' : 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 hover:border-rose-400 hover:bg-rose-50/40 text-slate-900 dark:text-slate-100',
                                        'amber' => $esSeleccionada ? 'is-selected border-amber-500 bg-amber-50/90 dark:bg-amber-950/40 text-amber-950 dark:text-amber-100 ring-2 ring-amber-400/50 shadow-sm' : 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 hover:border-amber-400 hover:bg-amber-50/40 text-slate-900 dark:text-slate-100',
                                        'sky'   => $esSeleccionada ? 'is-selected border-sky-500 bg-sky-50/90 dark:bg-sky-950/40 text-sky-950 dark:text-sky-100 ring-2 ring-sky-400/50 shadow-sm' : 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 hover:border-sky-400 hover:bg-sky-50/40 text-slate-900 dark:text-slate-100',
                                        'teal'  => $esSeleccionada ? 'is-selected border-teal-600 bg-teal-50/90 dark:bg-teal-950/40 text-teal-950 dark:text-teal-100 ring-2 ring-teal-500/50 shadow-sm' : 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 hover:border-teal-500 hover:bg-teal-50/40 text-slate-900 dark:text-slate-100',
                                    };
                                @endphp
                                <label class="opcion-likert-label relative flex xl:flex-col items-center xl:justify-center xl:text-center gap-3 xl:gap-2 px-3.5 py-2.5 xl:py-3.5 rounded-2xl border-2 transition-all duration-150 cursor-pointer text-sm sm:text-[15px] font-bold shadow-xs {{ $colorClases }}"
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
                                    <!-- Expresión Real Única de Tekí para este Nivel (SPEC-036) -->
                                    <span class="ri-teki-avatar-frame size-14 xl:size-16 shrink-0 inline-flex items-center justify-center rounded-full border-2 overflow-hidden bg-white shadow-xs {{ $op['halo'] }}" aria-hidden="true">
                                        <img src="{{ asset($op['img']) }}"
                                             alt="Tekí — {{ $op['texto'] }}"
                                             class="size-full object-cover">
                                    </span>
                                    <span class="flex-1 xl:flex-none leading-tight">
                                        <span class="block font-extrabold">{{ $op['texto'] }}</span>
                                        <span class="block text-[11px] font-semibold opacity-75">{{ $op['tag'] }}</span>
                                    </span>
                                    <span class="ri-opt-check xl:absolute xl:top-2.5 xl:right-2.5 shrink-0 text-teal-600 dark:text-[#ffcd65]" aria-hidden="true">
                                        <x-ui.heroicon name="check-circle" class="w-5 h-5" />
                                    </span>
                                </label>
                            @endforeach
                        </div>

                        <!-- Tira Visual de Puntos sin Contadores Numéricos (Libre Regreso / Arrepentimiento · SPEC-035/036) -->
                        <div class="flex items-center justify-center gap-1.5 flex-wrap py-1" role="navigation" aria-label="Navegar entre afirmaciones para revisar o cambiar">
                            @foreach($reactivos as $dotIdx => $dotReactivo)
                                @php
                                    $dotClave = $dotReactivo->clave ?? $dotReactivo->clave_reactivo_psi ?? '';
                                    $dotRespondida = isset($respuestasGuardadas[$dotClave]);
                                @endphp
                                <button type="button"
                                        data-voc-action="ir-a"
                                        data-voc-index="{{ $dotIdx }}"
                                        data-voc-dot="{{ $dotIdx }}"
                                        data-respondida="{{ $dotRespondida ? '1' : '0' }}"
                                        title="Ir a esta afirmación"
                                        aria-label="Ir a afirmación"
                                        class="voc-nav-dot size-2.5 rounded-full transition-all duration-150 cursor-pointer {{ $dotIdx === $index ? 'bg-amber-400 ring-2 ring-amber-300 scale-125' : ($dotRespondida ? 'bg-teal-600' : 'bg-slate-300 dark:bg-slate-700 hover:bg-slate-400') }}"></button>
                            @endforeach
                        </div>

                        <!-- Controles Icono-Primero con Lenguaje Natural -->
                        <div class="pt-2 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between gap-2 shrink-0">
                            <button type="button"
                                    data-voc-action="anterior"
                                    title="Pregunta anterior"
                                    aria-label="Pregunta anterior"
                                    {{ $index === 0 ? 'disabled' : '' }}
                                    class="ri-btn ri-btn-outline text-xs py-1.5 px-3 inline-flex items-center gap-1.5 {{ $index === 0 ? 'opacity-40 cursor-not-allowed' : 'cursor-pointer' }}">
                                <x-ui.heroicon name="arrow-left" class="w-4 h-4" />
                                <span class="hidden sm:inline">Atrás</span>
                            </button>

                            <span id="feedback_voc_{{ $claveReactivo }}" class="hidden text-[11px] font-bold text-teal-700 dark:text-teal-300 inline-flex items-center gap-1">
                                <x-ui.heroicon name="check-circle" class="w-4 h-4" />
                                <span>Guardado</span>
                            </span>

                            @if($index < count($reactivos) - 1)
                                <button type="button"
                                        data-voc-action="siguiente"
                                        title="Siguiente pregunta"
                                        aria-label="Siguiente pregunta"
                                        class="ri-btn ri-btn-primary text-xs py-1.5 px-4 cursor-pointer inline-flex items-center gap-1.5">
                                    <span>Siguiente</span>
                                    <x-ui.heroicon name="arrow-right" class="w-4 h-4" />
                                </button>
                            @else
                                <button type="button"
                                        data-voc-action="mostrar-conclusion"
                                        title="Terminar exploración"
                                        class="ri-btn ri-btn-primary text-xs py-1.5 px-4 cursor-pointer font-bold inline-flex items-center gap-1.5">
                                    <x-ui.heroicon name="flag" class="w-4 h-4" />
                                    <span>Terminar</span>
                                </button>
                            @endif
                        </div>
                    </div>
                @endforeach

                <!-- PANTALLA COMPLETA DE CONCLUSIÓN -->
                <div id="pantallaConclusionVocacional"
                     class="{{ $abrirConclusionVoc ? 'flex' : 'hidden' }} flex-1 min-h-0 flex-col items-center justify-center text-center ri-card p-6 sm:p-10 rounded-2xl border border-teal-200 dark:border-teal-800 shadow-md space-y-5 w-full">
                    <img src="{{ asset('images/teki/teki-oficial-completo.webp') }}" alt="Tekí Oficial" class="size-28 object-contain mx-auto">
                    <div class="space-y-2 max-w-lg">
                        <span class="ri-badge ri-badge-accent text-[11px] font-black uppercase">Exploración Completada</span>
                        <h3 class="text-xl sm:text-2xl font-black text-slate-900 dark:text-white">
                            ¡Listo! Respondiste todas las preguntas
                        </h3>
                        <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300">
                            Si quieres cambiar alguna respuesta todavía puedes regresar. Cuando estés listo(a), descubre tu perfil de intereses.
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center justify-center gap-3 pt-1">
                        <button type="button"
                                data-voc-action="volver-revisar"
                                class="ri-btn ri-btn-outline text-xs px-4 py-2.5 cursor-pointer inline-flex items-center gap-1.5">
                            <x-ui.heroicon name="arrow-left" class="w-4 h-4" />
                            <span>Revisar respuestas</span>
                        </button>
                        <button type="button"
                                data-voc-action="finalizar"
                                id="btnFinalizarVocacional"
                                class="ri-btn ri-btn-primary px-7 py-3 text-sm font-black shadow-lg cursor-pointer inline-flex items-center gap-2">
                            <x-ui.heroicon name="sparkles" class="w-4 h-4" />
                            <span>Concluir y Ver Perfil de Intereses</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    @endif

</div>

@php
    $vocBootstrapJson = json_encode([
        'totalReactivos'  => count($reactivos),
        'indiceInicial'   => $indiceInicialVoc,
        'abrirConclusion' => $abrirConclusionVoc,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
@endphp
<script type="application/json" id="riTestVocacionalBootstrap">{!! $vocBootstrapJson !!}</script>
<script src="{{ asset('js/mision-instinto/test-vocacional.js') }}?v={{ file_exists(public_path('js/mision-instinto/test-vocacional.js')) ? filemtime(public_path('js/mision-instinto/test-vocacional.js')) : '1' }}" defer></script>
