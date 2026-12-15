@php
    $userMision = $user ?? auth('web')->user() ?? auth('api')->user();
    $curpMision = $curp ?? $userMision?->curp ?? 'DEMO010101HNNSAL01';
    if (! isset($estadoProgreso)) {
        try {
            $estadoProgreso = \Illuminate\Support\Facades\DB::select('CALL sp_mision_obtener_estado_alumno(?)', [$curpMision]);
        } catch (\Throwable) {
            $estadoProgreso = [];
        }
    }
    if (! isset($paseOficial)) {
        $paseOficial = \Illuminate\Support\Facades\DB::table('vw_mision_instinto_pase_oficial')->where('curp', $curpMision)->first();
    }
    if (! isset($consentimientoMision)) {
        $consentimientoMision = \Illuminate\Support\Facades\DB::table('vw_mision_consentimientos')->where('curp_alumno', $curpMision)->first();
    }
    $consentOtorgado = strtoupper((string) ($consentimientoMision->estado_consentimiento ?? '')) === 'OTORGADO';
    $aceptaOrientador = $consentOtorgado && (int) ($consentimientoMision->acepta_vinculacion_vocacional ?? 0) === 1;
    $aceptaAnonimato = $consentOtorgado && (int) ($consentimientoMision->acepta_anonimato_orientador ?? 0) === 1;
    $asentimientoTutor = strtoupper((string) ($consentimientoMision->tipo_asentimiento ?? '')) === 'MENOR_CON_TUTOR';

    $nivelesCompletados = collect($estadoProgreso ?? [])
        ->filter(fn ($row) => (int) ($row->completado ?? 0) === 1)
        ->pluck('codigo_nivel')
        ->map(fn ($v) => strtoupper((string) $v))
        ->values()
        ->all();
    $n1Completado = (bool) ($paseOficial?->n1_completado ?? in_array('N1', $nivelesCompletados, true));
    $institucionalPase = \Illuminate\Support\Facades\DB::table('vw_perfil_institucional_completo')
        ->orderByRaw("CASE WHEN clave_plantel = '18DIT0005W' THEN 0 ELSE 1 END")
        ->first();
    $firmaDirectorPase = \Illuminate\Support\Facades\DB::table('vw_firmas_autografas_vigentes')
        ->where('activo', 1)
        ->orderByDesc('fecha_registro')
        ->first();
    $personaPase = \Illuminate\Support\Facades\DB::table('vw_personas_identidad')->where('curp', $curpMision)->first();
    $perfilAlumPase = \Illuminate\Support\Facades\DB::table('vw_alumnos_perfil')->where('curp', $curpMision)->first();
    $cvePlantelPase = $paseOficial?->clave_plantel ?? $perfilAlumPase?->clave_plantel_actual ?? null;
    $plantelLogoUrlModal = null;
    if (! empty($cvePlantelPase)) {
        $plantelLogoUrlModal = \Illuminate\Support\Facades\DB::table('vw_institucional_recursos_graficos')
            ->where('clave_plantel', $cvePlantelPase)
            ->whereIn('codigo_tipo_recurso', ['LOGO_PRINCIPAL', 'LOGOTIPO'])
            ->where('es_activo', 1)
            ->orderByDesc('version')
            ->value('ruta_archivo');
    }
    $fasesMeta = [
        ['id' => 'N1', 'nombre' => 'La Cría'],
        ['id' => 'N2', 'nombre' => 'El Escamoso'],
        ['id' => 'N3', 'nombre' => 'La Cresta de Fuego'],
        ['id' => 'N4', 'nombre' => 'El Dragón de la Selva'],
        ['id' => 'N5', 'nombre' => 'La Iguana Alfa'],
    ];
    $siguienteNivel = collect(['N1', 'N2', 'N3', 'N4', 'N5'])->first(fn ($n) => !in_array($n, $nivelesCompletados, true)) ?? 'COMPLETO';
    $engineJsPath = public_path('js/mision-instinto/engine.js');
    $engineJsVer = file_exists($engineJsPath) ? filemtime($engineJsPath) : time();
@endphp

<link rel="stylesheet" href="{{ asset('css/mision-instinto-consola.css') }}?v={{ file_exists(public_path('css/mision-instinto-consola.css')) ? filemtime(public_path('css/mision-instinto-consola.css')) : '1' }}">

<div class="w-full h-full space-y-3">
    <!-- Barra Superior Compacta de Controles y Estado -->
    <div class="ri-card flex flex-wrap items-center justify-between gap-2 px-4 py-3 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs">
        <div class="flex items-center gap-3 min-w-0">
            <img src="{{ asset('images/mision-instinto/teki-agente-secreto-itnn.webp') }}"
                 alt="Agente Tekí ITNN"
                 class="size-10 object-contain shrink-0"
                 data-ri-fallback-src="{{ asset('images/optimized/teki-oficial.webp') }}">
            <div class="min-w-0">
                <h1 class="text-sm sm:text-base font-black text-slate-900 dark:text-white font-montserrat uppercase tracking-tight truncate">
                    Misión Instinto: El Despertar Vocacional
                </h1>
                <span class="sr-only">Las 5 Fases de Metamorfosis de la Iguana</span>
                <span id="estadoFaseMisionText" class="text-[11px] text-slate-600 dark:text-slate-300 font-medium block truncate">
                    @if($siguienteNivel === 'COMPLETO')
                        Las 5 fases completadas con éxito
                    @elseif(count($nivelesCompletados) === 0)
                        Listo para iniciar · Etapa 1
                    @else
                        Etapa {{ $siguienteNivel }} habilitada
                    @endif
                </span>
            </div>
        </div>

        <!-- Progreso Compacto de las 5 Etapas -->
        <div class="flex items-center flex-wrap gap-1.5">
            @foreach($fasesMeta as $fase)
                @php
                    $estaCompleta = in_array($fase['id'], $nivelesCompletados, true);
                    $estaDesbloqueada = $estaCompleta || $fase['id'] === $siguienteNivel || $fase['id'] === 'N1';
                @endphp
                <span class="rank-pill {{ $estaCompleta ? 'completed unlocked active' : ($estaDesbloqueada ? 'unlocked active' : '') }}"
                      data-fase-nodo="{{ $fase['id'] }}">
                    <span>{{ $fase['id'] }}</span>
                    <span class="hidden md:inline">· {{ $fase['nombre'] }}</span>
                </span>
            @endforeach
        </div>

        <div class="flex items-center flex-wrap gap-1.5 shrink-0">
            <button type="button" id="btnAbrirArcadeRanking" data-mi-action="abrir-arcade"
               class="px-3 py-2 rounded-xl text-[11px] font-bold uppercase tracking-wider text-white bg-indigo-600 hover:bg-indigo-700 transition flex items-center gap-1.5 cursor-pointer"
               title="Explorar 40 microjuegos en Modo Arcade (15 niveles) y Ranking">
                <i class="fas fa-gamepad"></i>
                <span>Modo Arcade y Ranking</span>
            </button>
            <button type="button" id="btnLgpdConsentimiento" data-mi-action="abrir-consentimiento"
               class="px-3 py-2 rounded-xl text-[11px] font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 border border-slate-300 dark:border-slate-700 transition flex items-center gap-1.5 cursor-pointer"
               title="Consentimiento Informado y Privacidad de Datos">
                <i class="fas fa-shield-halved text-teal-600 dark:text-teal-400"></i>
                <span class="hidden md:inline">Privacidad y Consentimiento</span>
            </button>
            <button type="button" id="btnAbrirPaseEnDashboard" data-mi-action="abrir-pase"
               class="px-3 py-2 rounded-xl text-[11px] font-bold uppercase tracking-wider text-white bg-emerald-600 hover:bg-emerald-700 transition flex items-center gap-1.5 cursor-pointer">
                <i class="fas fa-id-card"></i>
                <span>Mi Pase Oficial</span>
            </button>
            <button type="button" data-mi-action="reiniciar"
                    class="px-3 py-2 rounded-xl text-[11px] font-bold uppercase tracking-wider text-slate-800 dark:text-slate-100 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 border border-slate-300 dark:border-slate-700 transition flex items-center gap-1.5 cursor-pointer">
                <i class="fas fa-rotate-right text-amber-600"></i>
                <span class="hidden sm:inline">Reiniciar</span>
            </button>
            <button type="button" id="btnModoDislexiaMision" data-mi-toggle-dislexia aria-pressed="false"
                    class="mi-neuro-pill" title="Activar modo de lectura amigable para dislexia">
                <x-ui.heroicon name="document-text" class="w-4 h-4" />
                <span class="hidden md:inline">Lectura Fácil</span>
            </button>
            <button type="button" id="btnAudioTtsMision" data-mi-toggle-tts aria-pressed="false"
                    class="mi-neuro-pill" title="Activar audio-lectura en español (TTS)">
                <x-ui.heroicon name="eye" class="w-4 h-4" />
                <span class="hidden md:inline">Audio-Lectura</span>
            </button>
            <button type="button" id="btnViewportLockMision" data-mi-toggle-viewport data-mi-viewport-selector="#gameContainer" aria-pressed="false"
                    class="mi-neuro-pill" title="Fijar pantalla inmersiva sin scroll (Esc para salir)">
                <x-ui.heroicon name="lock-closed" class="w-4 h-4" />
                <span class="hidden lg:inline">Pantalla Fija</span>
            </button>
            <button type="button" id="btnFullscreenMision" data-mi-action="fullscreen"
                    class="px-3 py-2 rounded-xl text-[11px] font-bold uppercase tracking-wider text-slate-900 bg-amber-400 hover:bg-amber-300 transition flex items-center gap-1.5 cursor-pointer"
                    title="Alternar Pantalla Completa (Tecla F)">
                <i id="icoFullscreenMision" class="fas fa-expand"></i>
                <span id="txtFullscreenMision" class="hidden sm:inline">Pantalla Completa</span>
            </button>
        </div>
    </div>

    <!-- Guía accesible oculta para Audio-Lectura TTS -->
    <p class="sr-only" data-mi-tts-target>
        Bienvenido a Misión Instinto. Explora cada reto a tu propio ritmo, sin cronómetros visibles ni presión. Puedes activar Lectura Fácil o Audio-Lectura en cualquier momento.
    </p>

    <!-- Área Completa Exclusiva del Videojuego (Viewport Lock SPEC-004) -->
    <div class="game-viewport mi-neuro-scope" id="gameContainer" data-mi-viewport-target>
        <canvas id="misionInstintoCanvas" width="960" height="540"></canvas>
    </div>
</div>
<script src="{{ asset('js/mision-instinto/neuro-inclusion.js') }}" defer></script>

<!-- Modal Integrado del Pase Oficial (Carta Formal de Aceptación) -->
<div id="modalPaseRapido" class="fixed inset-0 z-50 bg-slate-900/75 backdrop-blur-sm flex items-center justify-center p-4 overflow-y-auto hidden" role="dialog" aria-modal="true" aria-labelledby="tituloModalPaseRapido">
    <div class="ri-modal-shell w-full max-w-3xl max-h-[92vh] overflow-hidden flex flex-col my-auto">
        <div class="ri-modal-header ri-no-print">
            <div>
                <h3 id="tituloModalPaseRapido" class="ri-modal-title">Documento Oficial de Aceptación</h3>
                <p class="ri-modal-subtitle">Pase oficial de participación · Misión Instinto</p>
            </div>
            <button type="button" data-mi-action="cerrar-pase" class="ri-modal-close" aria-label="Cerrar pase">
                <i class="fas fa-times text-xs"></i>
            </button>
        </div>

        <div id="cartaPaseModalImprimible" class="p-4 sm:p-6 overflow-y-auto flex-1">
            @include('partials.carta-pase-oficial', [
                'pase'           => $paseOficial,
                'user'           => $userMision,
                'institucional'  => $institucionalPase ?? null,
                'firmaDirector'  => $firmaDirectorPase ?? null,
                'plantelLogoUrl' => $plantelLogoUrlModal ?? null,
                'generoAlumno'   => $personaPase?->codigo_genero ?? $userMision?->persona?->codigo_genero ?? null,
                'n1Aprobado'     => $n1Completado,
            ])
        </div>

        <div class="ri-modal-footer justify-between px-6 py-3.5 ri-no-print flex-wrap">
            <a href="{{ route('estudiante.mision-instinto.pase') }}" target="_blank" rel="noopener noreferrer"
               class="inline-flex items-center gap-1.5 text-xs font-bold text-teal-700 dark:text-teal-300 hover:underline">
                <i class="fas fa-arrow-up-right-from-square"></i>
                <span>Abrir carta en pestaña independiente</span>
            </a>
            <div class="flex items-center gap-2.5">
                <button type="button" data-mi-action="cerrar-pase" class="ri-btn ri-btn-outline text-xs cursor-pointer">
                    Cerrar
                </button>
                <button type="button" data-mi-action="imprimir-pase"
                        class="ri-btn ri-btn-primary text-xs font-bold flex items-center gap-2 cursor-pointer">
                    <i class="fas fa-print text-amber-300"></i>
                    <span>Imprimir / Guardar PDF</span>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal de Consentimiento Informado y Protección de Datos Personales -->
<div id="modalConsentimientoLgpd" class="fixed inset-0 z-50 bg-slate-900/75 backdrop-blur-sm flex items-center justify-center p-4 hidden" role="dialog" aria-modal="true" aria-labelledby="tituloModalConsentimiento">
    <div class="ri-modal-shell w-full max-w-xl max-h-[92vh] overflow-hidden flex flex-col">
        <div class="ri-modal-header">
            <div class="flex items-center gap-3">
                <div class="size-10 rounded-xl bg-teal-50 dark:bg-teal-950/60 border border-teal-200 dark:border-teal-800 flex items-center justify-center text-teal-700 dark:text-teal-300 text-lg shrink-0">
                    <i class="fas fa-shield-halved"></i>
                </div>
                <div>
                    <h3 id="tituloModalConsentimiento" class="ri-modal-title">Consentimiento Informado y Privacidad</h3>
                    <p class="ri-modal-subtitle">Protección y confidencialidad de datos personales · Reto Iguana</p>
                </div>
            </div>
            <button type="button" data-mi-action="cerrar-consentimiento" class="ri-modal-close" aria-label="Cerrar modal">
                <i class="fas fa-times text-xs"></i>
            </button>
        </div>

        <div class="p-6 space-y-4 overflow-y-auto flex-1">
            <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 space-y-3 text-xs leading-relaxed">
                <p class="text-slate-700 dark:text-slate-300">
                    Tu información y progreso en las actividades de orientación están protegidos bajo estrictos criterios de privacidad. Elige libremente los permisos que deseas autorizar:
                </p>

                <label class="flex items-start gap-2.5 cursor-pointer">
                    <input type="checkbox" id="checkConsentTelemetria" @checked($consentOtorgado) class="mt-0.5 rounded border-slate-300 text-teal-600 focus:ring-teal-500">
                    <span class="text-slate-700 dark:text-slate-200">
                        <strong>1. Perfil de Fortalezas Vocacionales:</strong> Autorizo el análisis de mis respuestas en los retos interactivos para conocer mis afinidades académicas sin fines comerciales.
                    </span>
                </label>

                <label class="flex items-start gap-2.5 cursor-pointer">
                    <input type="checkbox" id="checkConsentOrientador" @checked($aceptaOrientador) class="mt-0.5 rounded border-slate-300 text-teal-600 focus:ring-teal-500">
                    <span class="text-slate-700 dark:text-slate-200">
                        <strong>2. Acompañamiento con Orientador Escolar:</strong> Permito que el orientador de mi plantel consulte mi diagnóstico cualitativo para brindarme asesoría vocacional.
                    </span>
                </label>

                <label class="flex items-start gap-2.5 cursor-pointer">
                    <input type="checkbox" id="checkConsentAnonimato" @checked($aceptaAnonimato) class="mt-0.5 rounded border-slate-300 text-teal-600 focus:ring-teal-500">
                    <span class="text-slate-700 dark:text-slate-200">
                        <strong>3. Estadísticas Académicas Anonimizadas:</strong> Acepto el uso de indicadores agregados y anónimos para mejorar la calidad educativa de la olimpiada.
                    </span>
                </label>

                <div class="pt-2 border-t border-slate-200 dark:border-slate-700">
                    <label class="flex items-center gap-2 cursor-pointer font-semibold text-slate-800 dark:text-slate-200">
                        <input type="checkbox" id="checkConsentTutor" @checked($asentimientoTutor) class="rounded border-slate-300 text-teal-600 focus:ring-teal-500">
                        <span>Ratificación de Tutor / Padre de Familia (Estudiantes menores de 18 años)</span>
                    </label>
                </div>
            </div>

            <div id="consentAvisoObligatorio" class="{{ $consentOtorgado ? 'hidden' : '' }} p-3 rounded-xl bg-amber-50 dark:bg-amber-950/50 border border-amber-300 dark:border-amber-800 text-amber-900 dark:text-amber-200 text-xs font-semibold flex items-center gap-2">
                <i class="fas fa-lock text-amber-600 dark:text-amber-400 shrink-0"></i>
                <span>Para iniciar <strong>Misión Instinto</strong> y guardar tu avance oficial y ranking, confirma tu consentimiento informado.</span>
            </div>

            <div id="consentLgpdFeedback" class="hidden text-xs font-semibold p-2.5 rounded-xl"></div>
        </div>

        <div class="ri-modal-footer justify-between px-6 py-3.5 flex-wrap">
            <button type="button" data-mi-action="consentimiento-revocar"
                    class="px-3 py-2 rounded-xl text-xs font-bold text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-950/40 border border-red-200 dark:border-red-900/50 transition cursor-pointer">
                <i class="fas fa-ban mr-1"></i> Revocar
            </button>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" data-mi-action="consentimiento-aceptar-todo"
                        id="btnConsentimientoAceptarTodo"
                        class="px-4 py-2 rounded-xl text-xs font-black text-slate-950 bg-amber-400 hover:bg-amber-300 transition shadow-sm cursor-pointer">
                    <i class="fas fa-check-double mr-1"></i> Aceptar todo y comenzar
                </button>
                <button type="button" data-mi-action="consentimiento-otorgar"
                        class="ri-btn ri-btn-primary text-xs cursor-pointer">
                    <i class="fas fa-check mr-1"></i> Guardar Selección
                </button>
                <button type="button" data-mi-action="cerrar-consentimiento"
                        class="ri-btn ri-btn-outline text-xs cursor-pointer">
                    Cerrar
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Modo Arcade (40 Microjuegos · 15 Niveles) y Ranking Oficial -->
<div id="modalArcadeRanking" class="fixed inset-0 z-50 bg-slate-900/75 backdrop-blur-sm flex items-center justify-center p-4 hidden" role="dialog" aria-modal="true" aria-labelledby="tituloModalArcade">
    <div class="ri-modal-shell mi-arcade-dialog shadow-2xl relative">
        <!-- Encabezado -->
        <div class="ri-modal-header">
            <div class="flex items-center gap-3 min-w-0">
                <div class="size-10 rounded-xl bg-teal-50 dark:bg-teal-950/60 border border-teal-200 dark:border-teal-800 flex items-center justify-center text-teal-700 dark:text-teal-300 shrink-0">
                    <i class="fas fa-trophy text-lg"></i>
                </div>
                <div class="min-w-0">
                    <h3 id="tituloModalArcade" class="ri-modal-title truncate">
                        Modo Arcade (15 Niveles) y Ranking
                    </h3>
                    <p class="ri-modal-subtitle truncate">
                        Catálogo oficial de 40 microjuegos y tabla de marcas por habilidad (sin exponer datos sensibles)
                    </p>
                </div>
            </div>
            <button type="button" data-mi-action="cerrar-arcade" class="ri-modal-close" aria-label="Cerrar Modo Arcade">
                <i class="fas fa-times text-xs"></i>
            </button>
        </div>

        <!-- Cuerpo desplazable -->
        <div class="mi-arcade-scroll ri-scroll p-5 sm:p-6 space-y-5">
            <!-- Perfil Arcade Opt-In -->
            <div class="ri-card p-4 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="text-xs font-black uppercase tracking-wider ri-text-accent">
                        <i class="fas fa-user-astronaut mr-1"></i> Perfil Arcade Opt-In
                    </span>
                    <span class="ri-badge ri-badge-muted">Alias público opcional · CURP protegida</span>
                </div>
                <div class="mi-arcade-profile-grid">
                    <div>
                        <label for="arcadeAliasInput" class="ri-label text-[11px]">Alias único (3-20 caracteres)</label>
                        <input type="text" id="arcadeAliasInput" maxlength="20" minlength="3" class="ri-input text-xs py-2 px-3 w-full" placeholder="Ej. IguanaVeloz_27">
                    </div>
                    <div>
                        <label for="arcadeAvatarSelect" class="ri-label text-[11px]">Avatar de Tekí</label>
                        <select id="arcadeAvatarSelect" class="ri-select text-xs py-2 px-3 w-full">
                            <option value="TEKI_AR">TEKI_AR · Lentes AR (N1)</option>
                            <option value="TEKI_TALLER">TEKI_TALLER · Seguridad y Lupa (N2)</option>
                            <option value="TEKI_MEDIADOR">TEKI_MEDIADOR · Gorra y Silbato (N3)</option>
                            <option value="TEKI_LAB">TEKI_LAB · Tableta y Bata (N4)</option>
                            <option value="TEKI_CRISIS">TEKI_CRISIS · Casco y Chaleco (N5)</option>
                        </select>
                    </div>
                    <div>
                        <label for="arcadeOptInSelect" class="ri-label text-[11px]">Visibilidad en Ranking</label>
                        <select id="arcadeOptInSelect" class="ri-select text-xs py-2 px-3 w-full">
                            <option value="1">Opt-In Activo (Mostrar alias)</option>
                            <option value="0">Participación Privada</option>
                        </select>
                    </div>
                    <div>
                        <button type="button" id="btnGuardarAliasArcade" data-mi-action="guardar-alias-arcade" class="ri-btn ri-btn-primary w-full py-2 px-4 text-xs font-bold cursor-pointer">
                            <i class="fas fa-save mr-1"></i> Guardar Alias
                        </button>
                    </div>
                </div>
                <div id="arcadeAliasFeedback" class="hidden text-xs font-semibold p-2.5 rounded-xl"></div>
            </div>

            <!-- Tabs Principales sin Recarga (acoplados al cuerpo · PLA-154) -->
            <div class="bs-tabs-coupled">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-300 dark:border-slate-700">
                <ul class="bs-nav-tabs border-b-0" role="tablist">
                    <li class="bs-tab-item">
                        <button type="button" role="tab" aria-selected="true" id="tabBtnCatalogo" data-mi-action="arcade-tab" data-arcade-tab="catalogo" class="bs-tab bs-tab-active ri-tab is-active">
                            <i class="fas fa-th-large mr-1"></i> Catálogo (40 Microjuegos)
                        </button>
                    </li>
                    <li class="bs-tab-item">
                        <button type="button" role="tab" aria-selected="false" id="tabBtnRanking" data-mi-action="arcade-tab" data-arcade-tab="ranking" class="bs-tab bs-tab-inactive ri-tab">
                            <i class="fas fa-medal mr-1"></i> Ranking y Marcas
                        </button>
                    </li>
                </ul>
                <span id="arcadeCatalogoContador" class="ri-badge ri-badge-accent mb-1">40 microjuegos</span>
            </div>

            <!-- Panel Tab 1: Catálogo de 40 Microjuegos -->
            <div id="arcadePanelCatalogo" class="bs-tab-panel-wrapper space-y-4">
                <div class="flex flex-wrap items-center gap-2.5">
                    <select id="arcadeFiltroNivel" data-mi-filter="catalogo" class="ri-select text-xs py-1.5 px-3" aria-label="Filtrar por nivel">
                        <option value="">Todos los niveles (N1-N5)</option>
                        <option value="N1">N1 · La Cría</option>
                        <option value="N2">N2 · El Escamoso</option>
                        <option value="N3">N3 · La Cresta de Fuego</option>
                        <option value="N4">N4 · El Dragón de la Selva</option>
                        <option value="N5">N5 · La Iguana Alfa</option>
                    </select>
                    <select id="arcadeFiltroMotor" data-mi-filter="catalogo" class="ri-select text-xs py-1.5 px-3" aria-label="Filtrar por estilo de reto">
                        <option value="">Todos los estilos de reto</option>
                        <option value="GRID_ENGINE">Tablero y Lógica</option>
                        <option value="CARD_ENGINE">Cartas y Reflejos</option>
                        <option value="GRAPH_ENGINE">Rutas y Conexiones</option>
                        <option value="NARRATIVE_ENGINE">Escenas y Decisiones</option>
                        <option value="HYBRID_ENGINE">Retos Combinados</option>
                    </select>
                    <select id="arcadeFiltroHibridos" data-mi-filter="catalogo" class="ri-select text-xs py-1.5 px-3" aria-label="Filtrar híbridos">
                        <option value="">Todos (Simples e Híbridos)</option>
                        <option value="1">Solo Híbridos (2 mecánicas)</option>
                    </select>
                </div>

                <div id="arcadeCatalogoGrid" class="mi-arcade-grid"></div>
            </div>

            <!-- Panel Tab 2: Ranking -->
            <div id="arcadePanelRanking" class="bs-tab-panel-wrapper space-y-4 hidden">
                <div class="bs-tabs-coupled">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-300 dark:border-slate-700">
                    <ul class="bs-nav-tabs border-b-0" role="tablist">
                        <li class="bs-tab-item">
                            <button type="button" role="tab" aria-selected="true" id="subtabBtnHistoria" data-mi-action="ranking-subtab" data-ranking-subtab="historia" class="bs-tab bs-tab-active ri-tab is-active">Avance Historia</button>
                        </li>
                        <li class="bs-tab-item">
                            <button type="button" role="tab" aria-selected="false" id="subtabBtnMicrojuego" data-mi-action="ranking-subtab" data-ranking-subtab="microjuego" class="bs-tab bs-tab-inactive ri-tab">Top Microjuego</button>
                        </li>
                        <li class="bs-tab-item">
                            <button type="button" role="tab" aria-selected="false" id="subtabBtnNivel" data-mi-action="ranking-subtab" data-ranking-subtab="nivel" class="bs-tab bs-tab-inactive ri-tab">Top Nivel</button>
                        </li>
                        <li class="bs-tab-item">
                            <button type="button" role="tab" aria-selected="false" id="subtabBtnGlobal" data-mi-action="ranking-subtab" data-ranking-subtab="global" class="bs-tab bs-tab-inactive ri-tab">Global Arcade</button>
                        </li>
                    </ul>
                    <div class="flex flex-wrap items-center gap-2">
                        <select id="rankingFiltroMicrojuego" data-mi-filter="ranking" class="ri-select text-xs py-1.5 px-3" aria-label="Microjuego en ranking">
                            <option value="">Todos los microjuegos</option>
                        </select>
                        <select id="rankingFiltroNivel" data-mi-filter="ranking" class="ri-select text-xs py-1.5 px-3" aria-label="Nivel en ranking">
                            <option value="">Todos los niveles</option>
                            <option value="N1">N1</option>
                            <option value="N2">N2</option>
                            <option value="N3">N3</option>
                            <option value="N4">N4</option>
                            <option value="N5">N5</option>
                        </select>
                        <button type="button" data-mi-action="refrescar-ranking" class="ri-btn ri-btn-outline py-1.5 px-3 text-xs cursor-pointer">
                            <i class="fas fa-sync-alt mr-1"></i> Actualizar
                        </button>
                    </div>
                </div>

                <div class="bs-tab-panel-wrapper overflow-x-auto">
                    <table id="arcadeRankingTabla" class="ri-table">
                        <thead id="arcadeRankingTablaHead"></thead>
                        <tbody id="arcadeRankingTablaBody" data-ri-autolist="gridArcadeRanking" data-ri-empty="Aún no hay marcas registradas en el ranking."></tbody>
                    </table>
                    @include('partials.ri-datagrid-footer', ['gridId' => 'gridArcadeRanking', 'etiqueta' => 'participantes'])
                </div>
                </div>
            </div>
            </div>
        </div>
    </div>
</div>

@php
    $miBootstrapJson = json_encode([
        'baseUrl' => url('/'),
        'curp' => $curpMision,
        'paseUrl' => route('estudiante.mision-instinto.pase'),
        'consentimientoOtorgado' => $consentOtorgado,
        'nivelesCompletados' => $nivelesCompletados,
        'engineJsUrl' => asset('js/mision-instinto/engine.js') . '?v=' . $engineJsVer,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
@endphp
<script type="application/json" id="riMisionInstintoBootstrap">{!! $miBootstrapJson !!}</script>
<script src="{{ asset('js/mision-instinto/consola-dashboard.js') }}?v={{ file_exists(public_path('js/mision-instinto/consola-dashboard.js')) ? filemtime(public_path('js/mision-instinto/consola-dashboard.js')) : '1' }}" defer></script>
