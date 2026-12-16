@php
    $userActual = auth('web')->user() ?? $user;
    $curpActual = $userActual?->curp;
    $examen = $examenSesion ?? null;
    $folioSesion = session('folio_examen_activo');

    if (!$examen && $curpActual) {
        try {
            $cronometro = app(\App\Services\ExamenCronometradoService::class);
            $examenModel = null;

            if (!empty($folioSesion)) {
                $examenModel = \App\Models\Examen::where('folio_examen', $folioSesion)
                    ->where('curp_alumno', $curpActual)
                    ->first();
            }

            if (!$examenModel) {
                $examenModel = \App\Models\Examen::where('curp_alumno', $curpActual)
                    ->orderByDesc('fecha_programada')
                    ->first();
            }

            if (!$examenModel) {
                $folioRow = \Illuminate\Support\Facades\DB::table('vw_examenes_asignados')
                    ->where('curp_alumno', $curpActual)
                    ->orderByDesc('fecha_programada')
                    ->first();
                if ($folioRow) {
                    $examenModel = \App\Models\Examen::where('folio_examen', $folioRow->folio_examen)->first();
                }
            }

            // Fallback exclusivo para entorno DEMO: buscar examen de este alumno demo
            if (!$examenModel && str_starts_with((string) $curpActual, 'DEMO')) {
                $examenModel = \App\Models\Examen::where('curp_alumno', $curpActual)->first();
            }

            if ($examenModel) {
                $examen = $cronometro->obtenerOSincronizarSesion($examenModel->folio_examen, false);
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Error cargando examen en seccion_aplicacion_fase1: ' . $e->getMessage());
        }
    }

    $folioFinal = $examen['folio_examen'] ?? 'EX-SIM-DEMO-01';
    $codigoEstado = $examen['codigo_estado'] ?? 'PROG';
    $duracionMinutos = $examen['duracion_minutos'] ?? 90;
    $alumno = $examen['alumno'] ?? [];
    $nombreAlumno = $userActual?->persona?->nombre_completo ?? $alumno['nombre_completo'] ?? $userActual?->name ?? 'Aspirante Sustentante';
    $plantelAlumno = $userActual?->plantel?->nombre_plantel ?? $alumno['plantel'] ?? 'Plantel EMS Oficial';
    $subsistemaAlumno = $userActual?->plantel?->codigo_subsistema ?? $alumno['subsistema'] ?? 'DGETI';
    $codigoEje = $examen['codigo_eje'] ?? $alumno['codigo_eje'] ?? 'MAT';
    $totalReactivos = $examen['total_reactivos'] ?? 0;
    $finalizado = (bool) ($examen['finalizado'] ?? false);

    // Asegurar listado completo de ejes temáticos del certamen (PLA-141)
    $ejesExamenLista = $ejesExamenAlumno ?? [];
    if (empty($ejesExamenLista)) {
        try {
            $ejesActivosLocal = \Illuminate\Support\Facades\DB::table('vw_cat_ejes_conocimiento_activos')
                ->orderBy('nombre')
                ->get();
            $examenesLocalPorEje = !empty($curpActual)
                ? \Illuminate\Support\Facades\DB::table('vw_examenes_asignados')
                    ->where('curp_alumno', $curpActual)
                    ->orderByDesc('fecha_programada')
                    ->get()
                    ->keyBy(fn ($r) => strtoupper((string) $r->codigo_eje))
                : collect();
            $nombresCortosLocal = [
                'MAT' => 'Matemáticas',
                'MATEMATICAS' => 'Ciencias Exactas',
                'FIS' => 'Física',
                'FISICA' => 'Física',
                'QUI' => 'Química',
                'QUIMICA' => 'Química',
                'BIO' => 'Biología',
                'BIOLOGIA' => 'Biología',
                'ADM' => 'Administración',
                'ECO' => 'Economía',
            ];
            $codActivoUpper = strtoupper((string) $codigoEje);
            $foliosTodosEjes = $examenesLocalPorEje->pluck('folio_examen')->filter()->values()->all();
            $conteoRespondidasPorFolio = [];
            if ($foliosTodosEjes !== []) {
                foreach (\Illuminate\Support\Facades\DB::table('vw_examen_evidencias_alumno')
                    ->whereIn('folio_examen', $foliosTodosEjes)
                    ->whereNotNull('letra_opcion_seleccionada')
                    ->selectRaw('folio_examen, COUNT(*) as cnt')
                    ->groupBy('folio_examen')
                    ->get() as $cntRow) {
                    $conteoRespondidasPorFolio[(string) $cntRow->folio_examen] = (int) $cntRow->cnt;
                }
            }
            foreach ($ejesActivosLocal as $ejeRow) {
                $cod = strtoupper((string) $ejeRow->codigo_eje);
                $exRow = $examenesLocalPorEje->get($cod);
                $fEje = $exRow?->folio_examen;
                $ejesExamenLista[] = [
                    'codigo_eje'       => $cod,
                    'nombre'           => (string) ($ejeRow->nombre ?? $cod),
                    'nombre_corto'     => $nombresCortosLocal[$cod] ?? (string) ($ejeRow->nombre ?? $cod),
                    'folio_examen'     => $fEje,
                    'codigo_estado'    => $exRow?->codigo_estado ?? 'DISP',
                    'total_reactivos'  => (int) ($exRow?->total_reactivos ?? 0),
                    'contestadas'      => $fEje ? (int) ($conteoRespondidasPorFolio[(string) $fEje] ?? 0) : 0,
                    'duracion_minutos' => (int) ($exRow?->duracion_minutos ?? 90),
                    'activo_en_sala'   => $cod !== '' && $cod === $codActivoUpper,
                ];
            }
        } catch (\Throwable) {
            $ejesExamenLista = [];
        }
    }
    $ejesCompletadosCount = collect($ejesExamenLista)->filter(fn ($e) => in_array(strtoupper((string) ($e['codigo_estado'] ?? '')), ['ENTR', 'EXPI', 'EVAL'], true))->count();
    $nombreEjeActual = collect($ejesExamenLista)->firstWhere('codigo_eje', strtoupper((string) $codigoEje))['nombre_corto'] ?? $codigoEje;
@endphp

@if(!empty($ejesExamenLista))
    <div class="bs-tabs-coupled">
    <section id="selectorEjesSalaExamen" class="pt-3 px-3 sm:pt-4 sm:px-4 pb-0 rounded-t-2xl border border-b-0 border-slate-300 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-900/60 shadow-xs space-y-2.5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <span class="size-7 rounded-lg bg-teal-50 dark:bg-teal-950/60 border border-teal-200 dark:border-teal-800 text-teal-700 dark:text-teal-300 flex items-center justify-center text-xs">
                    <i class="fas fa-layer-group"></i>
                </span>
                <div>
                    <h2 class="text-xs sm:text-sm font-black text-slate-900 dark:text-white tracking-tight">
                        Ejes Temáticos del Examen (<span id="conteoEjesCompletadosSala">{{ $ejesCompletadosCount ?? 0 }}</span> de {{ count($ejesExamenLista) }} concluidos)
                    </h2>
                    <p class="text-[10px] text-slate-500 dark:text-slate-400">
                        Avanza eje por eje: tu progreso se guarda automáticamente y retomas justo donde te quedaste.
                    </p>
                </div>
            </div>
            <span id="avisoCambioEjeSala" class="hidden text-[11px] font-bold text-teal-700 dark:text-teal-300">
                <i class="fas fa-spinner fa-spin mr-1"></i> Cambiando de eje...
            </span>
        </div>

        <ul class="bs-nav-tabs" role="tablist" aria-label="Ejes temáticos del examen">
            @foreach($ejesExamenLista as $ejeItem)
                @php
                    $stEje = strtoupper((string) ($ejeItem['codigo_estado'] ?? 'DISP'));
                    $esActivoEje = (bool) ($ejeItem['activo_en_sala'] ?? false);
                    $etiquetaEstado = match ($stEje) {
                        'INIC' => 'En curso',
                        'ENTR', 'EXPI', 'EVAL' => 'Finalizado',
                        'PROG' => 'Listo',
                        default => 'Disponible',
                    };
                    $claseEstado = match ($stEje) {
                        'INIC' => 'bg-amber-100 text-amber-800 dark:bg-amber-900/50 dark:text-amber-200',
                        'ENTR', 'EXPI', 'EVAL' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-200',
                        'PROG' => 'bg-sky-100 text-sky-800 dark:bg-sky-900/50 dark:text-sky-200',
                        default => 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300',
                    };
                @endphp
                <li class="bs-tab-item">
                    <button type="button"
                            role="tab"
                            aria-selected="{{ $esActivoEje ? 'true' : 'false' }}"
                            data-eje-tab="{{ $ejeItem['codigo_eje'] }}"
                            data-eje-estado="{{ $stEje }}"
                            data-accion-sala="seleccionar-eje"
                            class="btn-tab-eje-examen bs-tab cursor-pointer {{ $esActivoEje ? 'bs-tab-active' : 'bs-tab-inactive' }}">
                        <span class="truncate max-w-[160px]" title="{{ $ejeItem['nombre'] }}">{{ $ejeItem['nombre_corto'] }}</span>
                        @if(($ejeItem['total_reactivos'] ?? 0) > 0)
                            <span class="eje-progreso-pill font-mono text-[10px] font-bold opacity-85" data-eje-progreso="{{ $ejeItem['codigo_eje'] }}">
                                {{ (int) ($ejeItem['contestadas'] ?? 0) }}/{{ (int) $ejeItem['total_reactivos'] }}
                            </span>
                        @endif
                        <span class="eje-estado-pill px-1.5 py-0.5 rounded-full text-[9px] font-black uppercase {{ $esActivoEje ? 'bg-amber-400 text-slate-950' : $claseEstado }}">
                            {{ $etiquetaEstado }}
                        </span>
                    </button>
                </li>
            @endforeach
        </ul>
    </section>
    <div class="bs-tab-panel-wrapper">
@endif

@if(!$examen)
    <div class="text-center space-y-4 max-w-2xl mx-auto py-4">
        <div class="size-20 rounded-3xl bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400 border border-amber-200 dark:border-amber-800 flex items-center justify-center mx-auto text-3xl shadow-sm">
            <i class="fas fa-calendar-check"></i>
        </div>
        <div class="space-y-1">
            <span class="block text-[11px] font-black uppercase tracking-wider text-teal-700 dark:text-teal-300">Aplicación de Examen — Fase 1 (Ciencias Básicas)</span>
            <h3 class="text-xl font-black text-slate-900 dark:text-white">Selecciona un Eje Temático para Iniciar</h3>
            <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-400 leading-relaxed">
                Estimado/a aspirante <strong class="text-slate-800 dark:text-slate-200">{{ $nombreAlumno }}</strong>, haz clic en cualquiera de los ejes temáticos superiores para cargar o ensamblar tu evaluación conforme a la exclusión de plantel.
            </p>
        </div>
        <div class="pt-2">
            <button type="button" data-accion-sala="volver-dashboard" class="ri-btn ri-btn-primary text-xs px-6 py-2.5 cursor-pointer">
                <i class="fas fa-home mr-1.5" aria-hidden="true"></i> Volver a mi Panel Principal
            </button>
        </div>
    </div>
    <script src="{{ asset('js/modulos/sala-examen-dashboard.js') }}?v={{ filemtime(public_path('js/modulos/sala-examen-dashboard.js')) }}"></script>
@else

<!-- Renderizador Seguro HTML + KaTeX para Fórmulas Matemáticas, Físicas y Químicas (PLA-140) -->
<script src="{{ asset('js/core/ri-rich-editor.js') }}?v={{ file_exists(public_path('js/core/ri-rich-editor.js')) ? filemtime(public_path('js/core/ri-rich-editor.js')) : '1' }}"></script>
<script src="https://cdn.jsdelivr.net/npm/mathjax@3/es5/tex-mml-chtml.js" id="MathJax-script" async></script>

<div id="contenedorSalaExamenDashboard" class="space-y-3" data-examen="{{ json_encode($examen) }}" data-sustentante="{{ $nombreAlumno }}">
    <span class="sr-only">Sustentante activo: {{ $nombreAlumno }}</span>

    <!-- FRANGA COMPACTA SUPERIOR DE EVALUACIÓN (SIN REDUNDANCIA NI DESBORDAMIENTO) -->
    <header class="rounded-2xl px-4 py-2.5 text-white shadow-md border border-teal-900/40 bg-gradient-to-r from-slate-900 via-teal-800 to-teal-700 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5 flex-wrap min-w-0">
            <span id="badgeEjeActivoSala" class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-amber-400 text-slate-950 font-mono">
                Fase 1 · {{ $nombreEjeActual }}
            </span>
            <span id="badgeFolioActivoSala" class="px-2 py-0.5 rounded-md bg-white/10 text-teal-100 border border-white/20 font-mono text-[10px] font-bold">
                Folio: {{ $folioFinal }}
            </span>
            <span class="hidden md:inline-flex items-center gap-1.5 text-[11px] text-teal-100">
                <i class="fas fa-cloud-check text-emerald-300"></i>
                <span>Guardado automático activo en cada respuesta</span>
            </span>
        </div>

        <div class="flex items-center gap-2.5 shrink-0">
            <span id="badgeResumenDuracionSala" class="hidden sm:inline-flex px-2 py-0.5 rounded-md bg-teal-950/60 text-teal-200 border border-teal-700/60 font-mono text-[10px]">
                {{ $duracionMinutos }} min · {{ $totalReactivos }} preguntas
            </span>
            <div id="badgeTemporizador" class="flex items-center gap-2 px-3 py-1 rounded-xl bg-slate-950/80 border border-teal-400/40 text-teal-200 font-mono shadow-xs">
                <span class="text-sm text-amber-400" aria-hidden="true">⏳</span>
                <span id="tiempoRestanteSala" class="text-base sm:text-lg font-black tracking-wider text-white">
                    01:30:00
                </span>
            </div>
        </div>
    </header>

    <!-- ===================================================================== -->
    <!-- VISTA 1: SALA DE ESPERA Y VALIDACIÓN PREVIA (ESTADO 'PROG') -->
    <!-- ===================================================================== -->
    <div id="panelEsperaExamen" class="{{ $codigoEstado === 'PROG' && !$finalizado ? '' : 'hidden' }} space-y-3">
        <div class="bg-slate-50 dark:bg-slate-900/60 px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-600 dark:text-slate-300">
            <span class="inline-flex items-center gap-1.5"><i class="fas fa-check-double text-teal-600"></i> Identidad verificada</span>
            <span class="inline-flex items-center gap-1.5"><i class="fas fa-user-lock text-sky-600"></i> Reactivos imparciales sin docentes de tu plantel</span>
            <span class="inline-flex items-center gap-1.5"><i class="fas fa-stopwatch text-amber-600"></i> {{ $duracionMinutos }} min reglamentarios</span>
        </div>

        <!-- Código de Honor e Inicio del Examen -->
        <div class="bg-white dark:bg-slate-900 rounded-2xl sm:rounded-3xl p-6 border border-slate-200 dark:border-slate-800 shadow-sm space-y-4">
            <div class="flex items-center gap-2.5 pb-3 border-b border-slate-200 dark:border-slate-800">
                <div class="size-8 rounded-lg bg-amber-400 text-slate-950 flex items-center justify-center font-bold text-sm">
                    <i class="fas fa-gavel"></i>
                </div>
                <div>
                    <h3 class="font-black text-sm sm:text-base text-slate-900 dark:text-white">Código de Integridad Académica ITNN</h3>
                    <p class="text-[11px] text-slate-500">Compromiso ético para sustentar la Olimpiada Reto Iguana 2027</p>
                </div>
            </div>

            <ul class="space-y-2 text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                <li class="flex items-start gap-2">
                    <i class="fas fa-check text-teal-600 dark:text-teal-400 mt-0.5"></i>
                    <span>Resolverás personalmente todos los reactivos, sin auxilio de terceras personas ni dispositivos externos no autorizados.</span>
                </li>
                <li class="flex items-start gap-2">
                    <i class="fas fa-check text-teal-600 dark:text-teal-400 mt-0.5"></i>
                    <span>Tus respuestas se guardan de forma instantánea y unitaria cada vez que seleccionas una opción.</span>
                </li>
                <li class="flex items-start gap-2">
                    <i class="fas fa-check text-teal-600 dark:text-teal-400 mt-0.5"></i>
                    <span>Al concluir o al expirar el tiempo reglamentario, tu evaluación se cerrará y entrará en dictaminación colegiada.</span>
                </li>
            </ul>

            <div class="pt-4 border-t border-slate-200 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <label class="flex items-center gap-2.5 text-xs text-slate-700 dark:text-slate-300 font-medium cursor-pointer">
                    <input type="checkbox" id="chkAceptoHonor" checked class="rounded-md text-teal-600 focus:ring-teal-500 size-4">
                    <span>Acepto el Código de Integridad Académica y estoy listo para presentar mi examen.</span>
                </label>
                <button type="button" id="btnIniciarExamenDashboard" data-accion-sala="iniciar-examen"
                        class="px-6 py-3 rounded-2xl bg-teal-600 hover:bg-teal-700 text-white font-bold text-xs sm:text-sm shadow-lg hover:shadow-xl transition-all flex items-center justify-center gap-2 cursor-pointer">
                    <i class="fas fa-play-circle text-base"></i>
                    <span>Entrar a la Sala Virtual</span>
                </button>
            </div>
        </div>
    </div>

    <!-- ===================================================================== -->
    <!-- VISTA 2: SALA DE EXAMEN EN VIVO (DISEÑO COMPACTO 0 SCROLL VERTICAL) -->
    <!-- ===================================================================== -->
    <div id="panelExamenEnVivo" class="{{ $codigoEstado === 'INIC' && !$finalizado ? '' : 'hidden' }}">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-3.5 items-start">

            <!-- COLUMNA PRINCIPAL: REACTIVO ACTIVO Y OPCIONES EN 2 COLUMNAS -->
            <div class="lg:col-span-9 bg-white dark:bg-slate-900 rounded-2xl p-4 sm:p-5 border border-slate-200 dark:border-slate-800 shadow-sm space-y-3.5">

                <!-- Encabezado compacto del reactivo -->
                <div class="flex items-center justify-between pb-2.5 border-b border-slate-200 dark:border-slate-800 gap-2 flex-wrap">
                    <div class="flex items-center gap-2.5">
                        <div class="size-9 rounded-xl bg-amber-400 text-slate-950 flex items-center justify-center font-black text-sm shadow-xs shrink-0">
                            #<span id="numReactivoActual">1</span>
                        </div>
                        <div>
                            <span class="text-[10px] font-mono uppercase tracking-wider text-teal-700 dark:text-teal-400 font-bold block" id="temaReactivo">
                                Ciencias Básicas
                            </span>
                            <h2 class="text-xs font-bold text-slate-800 dark:text-slate-200">
                                Pregunta <span id="numReactivoActual_Sub">1</span> de <span id="totalReactivosSala">{{ $totalReactivos }}</span>
                            </h2>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <div id="feedbackGuardadoInstantaneo" class="text-[11px] transition-opacity duration-300 opacity-0 flex items-center gap-1 font-mono"></div>
                        <span id="badgeRequiereEvidenciaHeader" class="hidden inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wide bg-amber-100 text-amber-900 border border-amber-300">
                            <x-ui.heroicon name="paper-clip" class="w-3.5 h-3.5" />
                            <span id="textoBadgeEvidenciaHeader">Requiere evidencia</span>
                        </span>
                        <span class="ri-badge ri-badge-accent text-[10px]">Evaluación Oficial</span>
                    </div>
                </div>

                <!-- Planteamiento del Reactivo con Soporte MathJax -->
                <div class="text-sm sm:text-[15px] text-slate-800 dark:text-slate-100 font-medium leading-relaxed" id="planteamientoReactivo">
                    Cargando reactivo oficial...
                </div>

                <!-- Opciones Aleatorias (2 columnas en escritorio para evitar scroll vertical, sin letras A/B/C/D) -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-2.5 pt-1" id="contenedorOpcionesReactivo">
                    <!-- Renderizadas dinámicamente por JS -->
                </div>

                <!-- Evidencia Obligatoria Selectiva (SPEC-035: visible SOLO cuando reactivo.requiere_evidencia = 1) -->
                <div id="bloqueEvidenciaReactivo" class="hidden rounded-2xl border-2 border-sky-200 dark:border-sky-800 bg-sky-50/70 dark:bg-sky-950/30 p-3.5 space-y-2.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="size-7 rounded-lg bg-sky-600 text-white inline-flex items-center justify-center shrink-0">
                                <x-ui.heroicon name="paper-clip" class="w-4 h-4" />
                            </span>
                            <div>
                                <p class="text-xs font-black text-sky-950 dark:text-sky-100">Evidencia de Procedimiento Obligatoria</p>
                                <p class="text-[11px] text-sky-800 dark:text-sky-300">Este reactivo exige adjuntar fotografía clara o PDF de tu desarrollo manuscrito (máx. 5 MB).</p>
                            </div>
                        </div>
                        <span id="badgeEstadoEvidencia" class="ri-badge ri-badge-warning text-[10px] font-black">Evidencia pendiente</span>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <input type="file" id="inputEvidenciaExamen" accept="image/jpeg,image/png,image/webp,application/pdf" class="hidden">
                        <button type="button" id="btnSubirEvidenciaExamen" data-accion-sala="subir-evidencia"
                                class="ri-btn ri-btn-primary text-xs px-3.5 py-2 font-bold inline-flex items-center gap-1.5 cursor-pointer">
                            <x-ui.heroicon name="arrow-up-tray" class="w-4 h-4" />
                            <span>Adjuntar Evidencia</span>
                        </button>
                        <span id="estadoEvidenciaReactivo" class="text-[11px] font-mono text-slate-600 dark:text-slate-300"></span>
                    </div>
                    <div id="previewEvidenciaReactivo" class="hidden pt-1"></div>
                </div>

                <!-- Botones de Navegación del Reactivo -->
                <div class="pt-3 border-t border-slate-200 dark:border-slate-800 flex items-center justify-between gap-2 flex-wrap">
                    <button type="button" id="btnReactivoAnterior" data-accion-sala="anterior"
                            class="px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs font-bold transition flex items-center gap-1.5 cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed">
                        <i class="fas fa-arrow-left text-[10px]" aria-hidden="true"></i>
                        <span>Anterior</span>
                    </button>

                    <div class="flex items-center gap-2">
                        <button type="button" data-accion-sala="abrir-finalizar"
                                class="px-3.5 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-amber-300 font-bold text-xs transition flex items-center gap-1.5 shadow-xs cursor-pointer">
                            <i class="fas fa-flag-checkered text-[10px]" aria-hidden="true"></i>
                            <span>Concluir Examen</span>
                        </button>

                        <button type="button" id="btnReactivoSiguiente" data-accion-sala="siguiente"
                                class="px-4 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white font-bold text-xs transition flex items-center gap-1.5 shadow-sm cursor-pointer">
                            <span>Siguiente</span>
                            <i class="fas fa-arrow-right text-[10px]" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
            </div>

            <!-- COLUMNA DERECHA COMPACTA: AVANCE Y NAVEGADOR DE REACTIVOS -->
            <aside class="lg:col-span-3 bg-white dark:bg-slate-900 rounded-2xl p-3.5 border border-slate-200 dark:border-slate-800 shadow-sm space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[10px] uppercase font-extrabold text-slate-500 tracking-wider">Avance</span>
                    <span class="text-xs font-black text-teal-600 dark:text-teal-400 font-mono" id="textoAvanceExamen">0%</span>
                </div>
                <div class="w-full h-2 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                    <div id="barraAvanceExamen" class="h-full w-0 bg-gradient-to-r from-teal-500 to-amber-400 transition-all duration-300 rounded-full"></div>
                </div>
                <p class="text-[11px] font-bold text-slate-700 dark:text-slate-300" id="conteoAvanceExamen">
                    0 de {{ $totalReactivos }} respondidos
                </p>
                <div id="resumenEvidenciasLateral" class="hidden rounded-xl bg-sky-50 dark:bg-sky-950/40 border border-sky-200 dark:border-sky-800 px-2.5 py-2 space-y-1.5">
                    <div class="flex items-center justify-between gap-1 text-[11px] font-bold text-sky-900 dark:text-sky-200">
                        <span class="inline-flex items-center gap-1">
                            <x-ui.heroicon name="paper-clip" class="w-3.5 h-3.5 text-sky-600" />
                            <span>Evidencias</span>
                        </span>
                        <span id="conteoEvidenciasExamen" class="font-mono font-black">0/0</span>
                    </div>
                    <button type="button" id="btnIrEvidenciaPendiente" data-accion-sala="ir-evidencia-pendiente"
                            class="hidden w-full text-[10px] font-black text-amber-900 bg-amber-100 hover:bg-amber-200 border border-amber-300 rounded-lg px-2 py-1 transition cursor-pointer">
                        Ir a evidencia pendiente
                    </button>
                </div>

                <div class="pt-2.5 border-t border-slate-100 dark:border-slate-800 space-y-2">
                    <span class="text-[11px] font-bold text-slate-700 dark:text-slate-300 block">Navegador:</span>
                    <div id="gridNavegadorReactivos" class="flex items-center gap-2 flex-wrap p-1">
                        <!-- Renderizado dinámico por JS -->
                    </div>
                    <div class="grid grid-cols-2 gap-1.5 pt-1 text-[10px] text-slate-500 dark:text-slate-400">
                        <span class="flex items-center gap-1"><span class="size-2 rounded-full bg-teal-600"></span> Contestada</span>
                        <span class="flex items-center gap-1"><span class="size-2 rounded-full bg-amber-400"></span> Actual</span>
                        <span class="flex items-center gap-1"><span class="size-2 rounded-full bg-slate-300 dark:bg-slate-700"></span> Pendiente</span>
                        <span class="flex items-center gap-1"><span class="size-2 rounded-full bg-sky-600"></span> Con evidencia</span>
                    </div>
                </div>
            </aside>

        </div>
    </div>

    <!-- ===================================================================== -->
    <!-- VISTA 3: EXAMEN FINALIZADO / CALIFICADO (ESTADOS 'ENTR', 'EXPI', 'EVAL') -->
    <!-- ===================================================================== -->
    <div id="panelExamenFinalizado" class="{{ $finalizado || in_array($codigoEstado, ['ENTR', 'EXPI', 'EVAL'], true) ? '' : 'hidden' }} bg-white dark:bg-slate-900 rounded-3xl p-8 sm:p-12 border border-slate-200 dark:border-slate-800 shadow-xl text-center relative overflow-hidden">
        
        <div class="max-w-xl mx-auto space-y-6 relative z-10">
            <div class="size-20 rounded-3xl bg-teal-50 dark:bg-teal-950/60 border border-teal-200 dark:border-teal-800 flex items-center justify-center text-4xl mx-auto shadow-inner text-teal-600 dark:text-teal-400">
                🏆
            </div>

            <div>
                <span class="ri-badge ri-badge-accent text-xs">Evaluación Entregada Satisfactoriamente</span>
                <h2 class="text-2xl sm:text-3xl font-black text-slate-900 dark:text-white tracking-tight mt-2">
                    ¡Examen Concluido con Éxito!
                </h2>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-2 leading-relaxed">
                    Aspirante <strong class="text-slate-800 dark:text-white">{{ $nombreAlumno }}</strong>, tu participación oficial en la Olimpiada <strong class="text-teal-600 dark:text-teal-400">Reto Iguana 2027</strong> ha quedado formalmente registrada en la base de datos oficial.
                </p>
            </div>

            <!-- Panel de Resultados Públicos (si el Comité ya los publicó) -->
            <div id="resMetricasPublicadas" class="hidden grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                <div class="p-4 rounded-2xl bg-teal-50 dark:bg-teal-950/50 border border-teal-200 dark:border-teal-800">
                    <span class="text-[10px] uppercase font-bold text-teal-800 dark:text-teal-300 block">Calificación Obtenida</span>
                    <span id="resCalificacionValor" class="text-3xl font-black text-teal-700 dark:text-teal-300 font-mono mt-1 block">--</span>
                    <span class="text-[10px] text-teal-600 dark:text-teal-400">Escala 0 - 100</span>
                </div>
                <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                    <span class="text-[10px] uppercase font-bold text-slate-500 block">Aciertos Totales</span>
                    <span id="resAciertosValor" class="text-3xl font-black text-slate-800 dark:text-white font-mono mt-1 block">--</span>
                    <span class="text-[10px] text-slate-500">Reactivos acertados</span>
                </div>
            </div>

            <!-- Panel de Custodia del Comité Evaluador (Confidencialidad Reglamentaria) -->
            <div id="resCustodiaComite" class="p-5 rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 text-left space-y-2">
                <div class="flex items-start gap-3">
                    <span class="text-2xl text-amber-600 dark:text-amber-400">🔒</span>
                    <div>
                        <h4 class="text-xs sm:text-sm font-bold text-amber-900 dark:text-amber-300">Respuestas en Custodia del Comité Evaluador</h4>
                        <p class="text-[11px] text-amber-800/80 dark:text-amber-200/80 mt-0.5 leading-relaxed">
                            Conforme a las bases del Reto Iguana 2027, los puntajes finales permanecen en estricta confidencialidad hasta la sesión de dictaminación colegiada. Los resultados definitivos y la lista de clasificados serán publicados por el Comité Académico.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Ficha del Folio de Certificación -->
            <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 flex items-center justify-between text-xs text-slate-600 dark:text-slate-300">
                <span class="font-medium">Folio Oficial de Sustentación:</span>
                <span class="font-mono font-bold text-slate-900 dark:text-white" id="resFolioCertificacion">{{ $folioFinal }}</span>
            </div>

            <div class="pt-2 flex flex-wrap items-center justify-center gap-2.5">
                <button type="button" id="btnSiguienteEjeExamen" data-accion-sala="siguiente-eje" class="hidden ri-btn ri-btn-primary text-xs px-6 py-2.5 cursor-pointer inline-flex items-center gap-1.5">
                    <span id="textoBtnSiguienteEje">Continuar al siguiente eje</span>
                    <x-ui.heroicon name="arrow-right" class="w-4 h-4" />
                </button>
                <button type="button" data-accion-sala="volver-dashboard" class="ri-btn ri-btn-outline text-xs px-5 py-2.5 cursor-pointer inline-flex items-center gap-1.5">
                    <x-ui.heroicon name="home" class="w-4 h-4" />
                    <span>Panel Principal</span>
                </button>
            </div>
        </div>
    </div>

    <!-- ===================================================================== -->
    <!-- MODAL DE CONFIRMACIÓN DE ENTREGA DEFINITIVA -->
    <!-- ===================================================================== -->
    <div id="modalConfirmarFinalizacionExamen" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/70 backdrop-blur-xs hidden" role="dialog" aria-modal="true" aria-labelledby="tituloModalFinalizarExamen">
        <div class="ri-modal-shell bg-[var(--ri-card-bg)] rounded-2xl shadow-2xl border border-slate-200 dark:border-slate-700 w-full max-w-md overflow-hidden flex flex-col text-slate-800 dark:text-slate-100">
            <div class="ri-modal-header flex items-center justify-between gap-3 px-6 py-3.5 border-b border-slate-200 dark:border-slate-700 shrink-0">
                <div>
                    <h3 id="tituloModalFinalizarExamen" class="text-sm font-black uppercase tracking-wide text-slate-800 dark:text-white">¿Concluir y Enviar Examen?</h3>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Revisa tu resumen antes de la entrega final</p>
                </div>
                <button type="button" data-accion-sala="cerrar-finalizar" aria-label="Cerrar"
                        class="ri-modal-close h-8 w-8 rounded-lg border border-slate-300 dark:border-slate-600 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer flex items-center justify-center">
                    <i class="fas fa-times text-xs" aria-hidden="true"></i>
                </button>
            </div>

            <div class="p-6 space-y-4 text-xs">
                <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-slate-600 dark:text-slate-300">Reactivos Respondidos:</span>
                        <span class="font-mono font-bold text-teal-600 dark:text-teal-400" id="modalResumenContestadas">0</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-slate-600 dark:text-slate-300">Reactivos Pendientes:</span>
                        <span class="font-mono font-bold text-amber-600 dark:text-amber-400" id="modalResumenPendientes">0</span>
                    </div>
                </div>

                <div id="modalAvisoPendientes" class="hidden p-3 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-[11px] text-rose-800 dark:text-rose-300">
                    Aún tienes reactivos sin responder. Si concluyes ahora, se computarán como no contestados.
                </div>
            </div>

            <div class="ri-modal-footer flex items-center justify-between gap-2 px-6 py-3.5 border-t border-slate-200 dark:border-slate-700 shrink-0 flex-wrap">
                <button type="button" data-accion-sala="cerrar-finalizar" class="ri-btn ri-btn-secondary text-xs px-4 py-2 cursor-pointer">
                    Seguir revisando
                </button>
                <button type="button" id="btnModalIrEvidencia" data-accion-sala="ir-evidencia-pendiente" class="hidden ri-btn ri-btn-outline text-xs px-3.5 py-2 cursor-pointer border-amber-400 text-amber-800">
                    Adjuntar evidencia pendiente
                </button>
                <button type="button" id="btnConfirmarEnvioDefinitivo" data-accion-sala="confirmar-finalizar" class="ri-btn ri-btn-primary text-xs px-5 py-2.5 flex items-center gap-1.5 shadow-md cursor-pointer">
                    <x-ui.heroicon name="paper-airplane" class="w-4 h-4" />
                    <span>Enviar Eje</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Script modular desacoplado para la Sala Virtual Nativa -->
    <script src="{{ asset('js/modulos/sala-examen-dashboard.js') }}?v={{ filemtime(public_path('js/modulos/sala-examen-dashboard.js')) }}"></script>
</div>
@endif
@if(!empty($ejesExamenLista))
    </div>
    </div>
@endif
