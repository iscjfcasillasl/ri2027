{{-- Módulo Exclusivo: Tablero del Alumno Sustentante (Reto Iguana 2027) --}}
@php
    $curpAlumno = $user?->curp ?? '';
    $alumnoInfo = \Illuminate\Support\Facades\DB::table('vw_alumnos_perfil')->where('curp', $curpAlumno)->first();
    
    $clavePlantel = $alumnoInfo?->clave_plantel_actual ?? $alumnoInfo?->clave_plantel ?? ($user?->clave_plantel_asignada ?? '');

    $plantelDetalle = $clavePlantel !== ''
        ? \Illuminate\Support\Facades\DB::table('vw_planteles_medio_superior_detalle')->where('clave_plantel', $clavePlantel)->first()
        : null;

    $folioInscripcion = \Illuminate\Support\Facades\DB::table('vw_inscripciones_aspirantes')->where('curp_alumno', $curpAlumno)->value('folio_inscripcion')
        ?? 'Sin folio asignado';

    $evalVoc = \Illuminate\Support\Facades\DB::table('vw_evaluaciones_aspirantes')
        ->where('curp_alumno', $curpAlumno)
        ->where('codigo_tipo', 'VOCACIONAL_RIASEC')
        ->where('codigo_estado', 'COMPLETADA')
        ->first();

    $evalIq = \Illuminate\Support\Facades\DB::table('vw_evaluaciones_aspirantes')
        ->where('curp_alumno', $curpAlumno)
        ->where('codigo_tipo', 'IQ_LOGICO')
        ->where('codigo_estado', 'COMPLETADA')
        ->first();

    $examenAsignado = \Illuminate\Support\Facades\DB::table('vw_examenes_asignados')
        ->where('curp_alumno', $curpAlumno)
        ->first();

    // PLA-109: Misión Instinto & Pase Oficial Gate N1
    $paseMision = null;
    $gateN1Aprobado = false;
    $nivelMaximo = 1;
    try {
        $paseMision = \Illuminate\Support\Facades\DB::table('vw_mision_instinto_pase_oficial')
            ->where('curp', $curpAlumno)
            ->first();
        $gateN1Aprobado = (bool) ($paseMision?->n1_completado ?? false);

        $progresoMision = \Illuminate\Support\Facades\DB::select('CALL sp_mision_obtener_estado_alumno(?)', [$curpAlumno]);
        if (!empty($progresoMision)) {
            foreach ($progresoMision as $st) {
                if ((int) ($st->completado ?? $st->aprobado ?? 0) === 1) {
                    $nivelMaximo = max($nivelMaximo, min(5, ((int) ($st->numero_orden ?? $st->orden ?? 1)) + 1));
                }
            }
        }
    } catch (\Throwable $e) {
        // En caso de usuario sin registros aún
    }
    $nombresRangos = [
        1 => 'La Cría · Nivel N1',
        2 => 'El Escamoso · Nivel N2',
        3 => 'La Cresta · Nivel N3',
        4 => 'El Dragón · Nivel N4',
        5 => 'Iguana Alfa · Nivel N5',
    ];
    $rangoActualTexto = $nombresRangos[$nivelMaximo] ?? 'La Cría · Nivel N1';
@endphp

<div id="sec-dashboard-alumno" class="space-y-6">

    <!-- 1. BANNER DE BIENVENIDA Y ESTATUS OFICIAL DEL SUSTENTANTE -->
    <div class="relative overflow-hidden rounded-3xl p-6 sm:p-8 text-white shadow-xl border border-white/10"
         style="background: linear-gradient(135deg, #0d1b33 0%, #0f766e 60%, #14294d 100%);">
        
        <!-- Elementos decorativos translúcidos -->
        <div class="absolute -right-12 -bottom-12 w-64 h-64 rounded-full bg-teal-500/10 blur-2xl pointer-events-none"></div>
        <div class="absolute right-32 -top-12 w-48 h-48 rounded-full bg-amber-400/10 blur-xl pointer-events-none"></div>

        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
            <div class="space-y-2">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-black uppercase tracking-wider text-[#ffcd65] bg-black/40 border border-[#bc955c]/40 shadow-xs">
                    <span class="size-2 rounded-full bg-[#ffcd65] animate-pulse"></span>
                    <span>Olimpiada Regional del Conocimiento · Edición 2027</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-black text-white tracking-tight uppercase"
                    style="font-family: 'Montserrat', sans-serif;">
                    {{ $user?->name ?? 'Aspirante Sustentante' }}
                </h1>
                <p class="text-xs sm:text-sm text-slate-200 font-normal max-w-2xl leading-relaxed">
                    Bienvenido a tu portal individual del <strong class="text-[#ffcd65]">Reto Iguana 2027</strong>. Aquí podrás realizar de forma independiente tu Test Vocacional, tu Evaluación de Resolución Práctica, presentar tu examen oficial de ciencias básicas y descargar tu reconocimiento con validez oficial TecNM.
                </p>
            </div>

            <!-- Ficha resumida de Identidad -->
            <div class="bg-black/30 backdrop-blur-md border border-white/15 rounded-2xl p-4 sm:p-5 shrink-0 space-y-2 min-w-[260px]">
                <div class="flex items-center justify-between text-xs pb-2 border-b border-white/10">
                    <span class="text-slate-300 font-bold uppercase tracking-wider text-[10px]">Folio Oficial:</span>
                    <span class="font-mono font-black text-[#ffcd65] text-sm">{{ $folioInscripcion }}</span>
                </div>
                <div class="flex items-center justify-between text-xs pb-2 border-b border-white/10">
                    <span class="text-slate-300 font-bold uppercase tracking-wider text-[10px]">CURP Identidad:</span>
                    <span class="font-mono font-bold text-white text-xs">{{ $curpAlumno }}</span>
                </div>
                <div class="flex items-center justify-between text-xs gap-2">
                    <span class="text-slate-300 font-bold uppercase tracking-wider text-[10px]">Ejes de Conocimiento:</span>
                    <span class="font-bold text-teal-300 text-xs text-right">Todos los ejes oficiales</span>
                </div>
            </div>
        </div>
    </div>

    <!-- BANNER HERO: MISIÓN INSTINTO - EL DESPERTAR VOCACIONAL (GATE OBLIGATORIO PLA-109) -->
    <div class="relative overflow-hidden rounded-3xl p-6 sm:p-7 text-white shadow-xl border border-teal-500/30"
         style="background: linear-gradient(135deg, #061325 0%, #0c333a 50%, #0d1e3a 100%);">
        
        <!-- Glows de ambientación -->
        <div class="absolute -right-16 -top-16 w-64 h-64 rounded-full bg-teal-500/15 blur-3xl pointer-events-none"></div>
        <div class="absolute -left-16 -bottom-16 w-64 h-64 rounded-full bg-amber-400/15 blur-3xl pointer-events-none"></div>

        <div class="relative z-10 flex flex-col lg:flex-row items-center justify-between gap-6">
            
            <!-- Columna Tekí Avatar y Estatus de Metamorfosis -->
            <div class="flex items-center gap-5 w-full lg:w-auto">
                @php
                    $nivelHeroTeki = max(1, min(5, (int) ($nivelMaximo ?? 1)));
                    $tekiAvataresHero = [
                        1 => 'images/teki/Mascota iguana con sudadera azul.png',
                        2 => 'images/optimized/teki-idco.webp',
                        3 => 'images/optimized/teki-itic.webp',
                        4 => 'images/optimized/teki-igem.webp',
                        5 => 'images/teki/Mascota Teki, ingeniero empresarial.png',
                    ];
                    $tekiNombresHero = [
                        1 => 'N1 · La Cría',
                        2 => 'N2 · El Escamoso',
                        3 => 'N3 · Cresta de Fuego',
                        4 => 'N4 · Dragón de la Selva',
                        5 => 'N5 · Iguana Alfa',
                    ];
                @endphp
                <div class="relative size-24 sm:size-28 shrink-0 rounded-2xl p-2 bg-slate-900/80 border-2 border-teal-400/50 shadow-lg shadow-teal-500/20 group" title="{{ $tekiNombresHero[$nivelHeroTeki] }}">
                    <img src="{{ asset($tekiAvataresHero[$nivelHeroTeki]) }}"
                         alt="Tekí - {{ $tekiNombresHero[$nivelHeroTeki] }}"
                         class="w-full h-full object-contain filter drop-shadow group-hover:scale-105 transition-transform duration-300"
                         data-ri-fallback-src="{{ asset('images/optimized/teki-oficial.webp') }}">
                    <span class="absolute -bottom-2 -right-2 px-2 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-amber-400 text-slate-950 shadow">
                        N{{ $nivelHeroTeki }} {{ str_repeat('★', $nivelHeroTeki) }}
                    </span>
                </div>

                <div class="space-y-1.5 min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        @if($gateN1Aprobado)
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-black uppercase tracking-wider text-emerald-300 bg-emerald-950/70 border border-emerald-400/50 shadow-xs">
                                <i class="fas fa-circle-check text-emerald-400 text-xs"></i>
                                <span>Etapa Inicial Completada</span>
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-black uppercase tracking-wider text-amber-300 bg-amber-950/70 border border-amber-400/50 shadow-xs animate-pulse">
                                <i class="fas fa-shield-halved text-amber-400 text-xs"></i>
                                <span>Paso Inicial Requerido</span>
                            </span>
                        @endif

                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-mono font-bold text-teal-300 bg-teal-950/50 border border-teal-500/30">
                            <i class="fas fa-dragon text-[10px]"></i>
                            <span>{{ $rangoActualTexto }}</span>
                        </span>
                    </div>

                    <h2 class="text-xl sm:text-2xl font-black text-white uppercase tracking-tight font-montserrat">
                        Misión Instinto: <span class="text-transparent bg-clip-text bg-gradient-to-r from-teal-300 via-emerald-300 to-amber-300">El Despertar Vocacional</span>
                    </h2>

                    <p class="text-xs sm:text-sm text-slate-200 font-light max-w-xl leading-relaxed">
                        @if($gateN1Aprobado)
                            ¡Felicidades! Has superado el desafío <strong class="text-emerald-300">N1: El Patrón Oculto</strong>. Tu <strong>Pase Oficial</strong> para la Olimpiada está emitido con firma digital y folio institucional. Puedes continuar explorando los niveles N2 al N5 para afinar tu mapa de las 15 Áreas del Conocimiento.
                        @else
                            Para obtener tu <strong class="text-amber-300 font-bold">Pase Oficial de Acceso a Examen</strong>, debes acompañar a la mascota oficial <strong class="text-teal-300">Tekí</strong> a resolver la falla energética del laboratorio en el nivel <strong class="text-white">N1 (El Patrón Oculto)</strong>.
                        @endif
                    </p>
                </div>
            </div>

            <!-- Botonera de Acción Directa -->
            <div class="flex flex-col sm:flex-row lg:flex-col gap-2.5 w-full lg:w-auto shrink-0">
                @if($gateN1Aprobado)
                    <button type="button" onclick="cargarModuloAsincrono('mi-pase')"
                       class="px-5 py-3 rounded-2xl font-black text-xs uppercase tracking-wider text-slate-950 bg-gradient-to-r from-emerald-400 to-teal-300 hover:from-emerald-300 hover:to-teal-200 shadow-lg shadow-emerald-500/20 hover:scale-105 transition-all flex items-center justify-center gap-2 border border-emerald-300 cursor-pointer">
                        <i class="fas fa-qrcode text-sm"></i>
                        <span>Ver Mi Pase Oficial</span>
                    </button>
                    <button type="button" onclick="cargarModuloAsincrono('mision-instinto')"
                       class="px-5 py-2.5 rounded-2xl font-bold text-xs uppercase tracking-wider text-white bg-slate-900/80 hover:bg-slate-800 border border-teal-500/40 hover:border-amber-400 transition-all flex items-center justify-center gap-2 cursor-pointer">
                        <i class="fas fa-gamepad text-amber-300 text-xs"></i>
                        <span>Continuar Videojuego</span>
                    </button>
                @else
                    <button type="button" onclick="cargarModuloAsincrono('mision-instinto')"
                       class="px-6 py-3.5 rounded-2xl font-black text-xs uppercase tracking-wider text-slate-950 bg-gradient-to-r from-amber-400 via-yellow-300 to-teal-300 hover:from-amber-300 hover:to-teal-200 shadow-xl shadow-amber-500/25 hover:scale-105 transition-all flex items-center justify-center gap-2 border border-amber-300 cursor-pointer">
                        <i class="fas fa-play text-slate-950 text-xs"></i>
                        <span>Jugar Misión Instinto Ahora</span>
                    </button>
                @endif
            </div>

        </div>

        <!-- Indicador de los 5 Pasos de Metamorfosis Biológica -->
        <div class="mt-5 pt-4 border-t border-white/10 grid grid-cols-5 gap-2 text-center">
            @php
                $pasosMeta = [
                    1 => ['nombre' => 'La Cría', 'desc' => 'N1: Gate'],
                    2 => ['nombre' => 'El Escamoso', 'desc' => 'N2: Taller'],
                    3 => ['nombre' => 'La Cresta', 'desc' => 'N3: Equipo'],
                    4 => ['nombre' => 'El Dragón', 'desc' => 'N4: Creación'],
                    5 => ['nombre' => 'Iguana Alfa', 'desc' => 'N5: Crisis'],
                ];
            @endphp
            @foreach($pasosMeta as $num => $infoPaso)
                @php
                    $completadoPaso = ($num < $nivelMaximo) || ($num === 1 && $gateN1Aprobado);
                    $actualPaso = ($num === $nivelMaximo);
                @endphp
                <div class="flex flex-col items-center">
                    <div class="size-7 sm:size-8 rounded-full flex items-center justify-center text-xs font-mono font-black mb-1 transition-all
                        {{ $completadoPaso ? 'bg-emerald-500 text-slate-950 shadow-md shadow-emerald-500/30 ring-2 ring-emerald-300' : ($actualPaso ? 'bg-amber-400 text-slate-950 ring-2 ring-amber-300 animate-pulse' : 'bg-white/10 text-slate-400 border border-white/15') }}">
                        @if($completadoPaso)
                            ✓
                        @else
                            {{ $num }}
                        @endif
                    </div>
                    <span class="text-[10px] sm:text-[11px] font-bold {{ $completadoPaso ? 'text-emerald-300' : ($actualPaso ? 'text-amber-300 font-black' : 'text-slate-400') }} truncate max-w-full">
                        {{ $infoPaso['nombre'] }}
                    </span>
                    <span class="text-[9px] text-slate-400 hidden sm:block">
                        {{ $infoPaso['desc'] }}
                    </span>
                </div>
            @endforeach
        </div>

    </div>

    <!-- 1B. MI PERFIL INTEGRAL DE TALENTO (TESTS VOCACIONAL + RAZONAMIENTO + MISIÓN INSTINTO · PLA-141) -->
    @include('partials.perfil-talento-integral-alumno', [
        'perfilIntegralAlumno'      => $perfilIntegralAlumno ?? null,
        'evaluacionesAlumnoResumen' => $evaluacionesAlumnoResumen ?? collect(),
        'curpAlumno'                => $curpAlumno,
        'contextoPerfil'            => 'dashboard_alumno',
    ])

    <!-- 2. FICHA ESCOLAR OFICIAL DEL PLANTEL DE PERTENENCIA (DATOS NO EDITABLES) -->
    <div class="bg-white dark:bg-slate-900 rounded-3xl p-6 sm:p-7 border border-slate-200 dark:border-slate-800 shadow-sm relative overflow-hidden">
        
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-5 border-b border-slate-100 dark:border-slate-800">
            <div class="flex items-center gap-3.5">
                <div class="size-12 rounded-2xl bg-teal-50 dark:bg-teal-950/60 border border-teal-300 dark:border-teal-800 text-teal-800 dark:text-teal-300 flex items-center justify-center text-xl shrink-0 shadow-xs">
                    <i class="fas fa-school"></i>
                </div>
                <div>
                    <span class="text-[10px] font-black uppercase tracking-widest text-teal-700 dark:text-[#ffcd65] block">
                        Ficha Escolar de Acreditación Oficial
                    </span>
                    <h2 class="text-base sm:text-lg font-black text-slate-900 dark:text-white leading-tight">
                        Plantel Educativo de Procedencia
                    </h2>
                </div>
            </div>

            <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-300 dark:border-amber-700 text-amber-900 dark:text-amber-200 text-xs font-semibold">
                <i class="fas fa-shield-halved text-amber-600 text-xs"></i>
                <span>Datos validados por tu Dirección EMS · No modificables por el alumno</span>
            </div>
        </div>

        <div class="flex flex-col md:flex-row items-start gap-6 pt-5">
            
            <!-- Logotipo Institucional del Plantel o Subsistema -->
            <div class="w-full md:w-44 shrink-0 flex flex-col items-center justify-center p-4 rounded-2xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 text-center">
                <div class="size-20 rounded-2xl bg-white dark:bg-slate-900 p-2 border border-slate-200 dark:border-slate-700 flex items-center justify-center shadow-xs mb-2">
                    <img src="{{ asset('images/logos/logo_itnn.png') }}"
                         alt="Logotipo del Plantel EMS"
                         class="max-h-16 max-w-full object-contain"
                         data-ri-fallback-src="{{ asset('images/logos/logo-reto-iguana.png') }}">
                </div>
                <span class="text-[10px] font-black uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    {{ $plantelDetalle?->siglas_subsistema ?? 'DGETAyCM' }}
                </span>
                <span class="text-[11px] font-bold text-slate-800 dark:text-slate-200 font-mono mt-0.5">
                    CCT: {{ $plantelDetalle?->clave_plantel ?? $clavePlantel }}
                </span>
            </div>

            <!-- Datos Generales y Ubicación Completa del Plantel -->
            <div class="flex-1 min-w-0 space-y-3.5 w-full">
                <div>
                    <span class="text-[10px] uppercase font-bold text-slate-400 tracking-wider block">Nombre Oficial de la Institución:</span>
                    <h3 class="text-base sm:text-lg font-black text-slate-900 dark:text-white leading-snug break-words">
                        {{ $plantelDetalle?->nombre_plantel ?? $plantelDetalle?->nombre ?? 'CENTRO DE ESTUDIOS TECNOLOGICOS DEL MAR NUM. 06' }}
                    </h3>
                    <p class="text-xs text-slate-600 dark:text-slate-300 font-medium mt-0.5">
                        {{ $plantelDetalle?->nombre_subsistema ?? 'Unidad de Educación Media Superior Tecnológica Agropecuaria y Ciencias del Mar' }}
                    </p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 pt-2 border-t border-slate-100 dark:border-slate-800">
                    <div class="min-w-0">
                        <span class="text-[10px] uppercase font-bold text-slate-400 tracking-wider block">Localidad / Colonia:</span>
                        <span class="text-xs font-bold text-slate-800 dark:text-slate-200 truncate block">
                            {{ $plantelDetalle?->nombre_asentamiento ?? $plantelDetalle?->localidad ?? 'Cruz de Huanacaxtle' }}
                        </span>
                    </div>
                    <div class="min-w-0">
                        <span class="text-[10px] uppercase font-bold text-slate-400 tracking-wider block">Municipio y Estado:</span>
                        <span class="text-xs font-bold text-slate-800 dark:text-slate-200 truncate block">
                            {{ $plantelDetalle?->municipio ?? 'Bahía de Banderas' }}, {{ $plantelDetalle?->estado ?? 'Nayarit' }}
                        </span>
                    </div>
                    <div class="min-w-0">
                        <span class="text-[10px] uppercase font-bold text-slate-400 tracking-wider block">Código Postal SEPOMEX:</span>
                        <span class="text-xs font-mono font-bold text-teal-700 dark:text-teal-300 block">
                            C.P. {{ $plantelDetalle?->codigo_postal ?? '63734' }}
                        </span>
                    </div>
                </div>
            </div>

        </div>

    </div>

    <!-- 3. CUADRÍCULA DE LAS 5 EVALUACIONES Y ACCIONES DEL SUSTENTANTE -->
    <div class="space-y-3">
        <div class="flex items-center justify-between">
            <h2 class="text-base font-black uppercase tracking-wider text-slate-900 dark:text-white flex items-center gap-2">
                <i class="fas fa-layer-group text-[#bc955c]"></i>
                <span>Tus Evaluaciones y Reconocimientos</span>
            </h2>
            <span class="text-xs text-slate-500 font-medium">Concurso Académico Reto Iguana 2027</span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-4">

            <!-- Card 0: Misión Instinto (Gate Obligatorio N1) -->
            <div class="bg-white dark:bg-slate-900 rounded-3xl p-5 border-2 {{ $gateN1Aprobado ? 'border-emerald-500/50' : 'border-amber-500/50' }} hover:border-teal-500 transition-all duration-200 shadow-sm flex flex-col justify-between space-y-4 group">
                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <div class="size-11 rounded-2xl bg-teal-50 dark:bg-teal-950/60 border border-teal-200 dark:border-teal-800 text-teal-700 dark:text-teal-300 flex items-center justify-center text-lg font-bold shadow-xs">
                            <i class="fas fa-gamepad"></i>
                        </div>
                        @if($gateN1Aprobado)
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300 border border-emerald-300">
                                Acreditado
                            </span>
                        @else
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300 border border-amber-300 animate-pulse">
                                Requerido
                            </span>
                        @endif
                    </div>
                    <div>
                        <h3 class="text-sm font-black text-slate-900 dark:text-white group-hover:text-teal-700 dark:group-hover:text-[#ffcd65] transition">
                            0. Misión Instinto
                        </h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed mt-1">
                            Primer paso requerido: aventura interactiva con Tekí, 5 niveles de exploración y pase oficial a la olimpiada.
                        </p>
                    </div>
                </div>

                <div class="pt-2 border-t border-slate-100 dark:border-slate-800">
                    @if($gateN1Aprobado)
                        <button type="button" onclick="cargarModuloAsincrono('mi-pase')"
                           class="w-full py-2.5 px-3.5 rounded-xl text-xs font-bold text-white bg-emerald-700 hover:bg-emerald-800 transition flex items-center justify-between shadow-xs cursor-pointer">
                            <span>Ver Mi Pase en este Panel</span>
                            <i class="fas fa-id-card text-[11px]"></i>
                        </button>
                    @else
                        <button type="button" onclick="cargarModuloAsincrono('mision-instinto')"
                           class="w-full py-2.5 px-3.5 rounded-xl text-xs font-bold text-slate-900 bg-amber-400 hover:bg-amber-300 transition flex items-center justify-between shadow-xs cursor-pointer">
                            <span>Jugar Misión Instinto</span>
                            <i class="fas fa-play text-[11px]"></i>
                        </button>
                    @endif
                </div>
            </div>

            <!-- Card 1: Test Vocacional RIASEC -->
            <div class="bg-white dark:bg-slate-900 rounded-3xl p-5 border-2 border-slate-200 dark:border-slate-800 hover:border-teal-600 dark:hover:border-teal-500 transition-all duration-200 shadow-sm flex flex-col justify-between space-y-4 group">
                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <div class="size-11 rounded-2xl bg-teal-50 dark:bg-teal-950/60 border border-teal-200 dark:border-teal-800 text-teal-700 dark:text-teal-300 flex items-center justify-center text-lg font-bold shadow-xs">
                            <i class="fas fa-compass"></i>
                        </div>
                        @if($evalVoc)
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300 border border-emerald-300">
                                Completado
                            </span>
                        @else
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300 border border-amber-300 animate-pulse">
                                Disponible
                            </span>
                        @endif
                    </div>
                    <div>
                        <h3 class="text-sm font-black text-slate-900 dark:text-white group-hover:text-teal-700 dark:group-hover:text-[#ffcd65] transition">
                            1. Exploración de Intereses Vocacionales
                        </h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed mt-1">
                            Diagnóstico estandarizado de afinidades académicas y ocupacionales en 6 áreas de interés. 100% neutral y objetivo.
                        </p>
                    </div>
                </div>

                <div class="pt-2 border-t border-slate-100 dark:border-slate-800">
                    <a href="#test-vocacional" data-nav-modulo="test-vocacional" data-nav-grupo="mi-participacion"
                       class="w-full py-2.5 px-3.5 rounded-xl text-xs font-bold text-white bg-teal-700 hover:bg-teal-800 transition flex items-center justify-between shadow-xs cursor-pointer">
                        <span>{{ $evalVoc ? 'Ver Mi Diagnóstico' : 'Explorar Intereses Vocacionales' }}</span>
                        <i class="fas fa-arrow-right text-[11px]"></i>
                    </a>
                </div>
            </div>

            <!-- Card 2: Test de IQ Lógico-Cognitivo -->
            <div class="bg-white dark:bg-slate-900 rounded-3xl p-5 border-2 border-slate-200 dark:border-slate-800 hover:border-amber-500 dark:hover:border-amber-400 transition-all duration-200 shadow-sm flex flex-col justify-between space-y-4 group">
                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <div class="size-11 rounded-2xl bg-amber-50 dark:bg-amber-950/60 border border-amber-200 dark:border-amber-800 text-amber-700 dark:text-amber-300 flex items-center justify-center text-lg font-bold shadow-xs">
                            <i class="fas fa-brain"></i>
                        </div>
                        @if($evalIq)
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300 border border-emerald-300">
                                Completado
                            </span>
                        @else
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300 border border-amber-300 animate-pulse">
                                Disponible
                            </span>
                        @endif
                    </div>
                    <div>
                        <h3 class="text-sm font-black text-slate-900 dark:text-white group-hover:text-amber-600 dark:group-hover:text-[#ffcd65] transition">
                            2. Evaluación de Resolución Práctica
                        </h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed mt-1">
                            Evaluación psicométrica independiente: razonamiento lógico, series deductivas y matrices abstractas.
                        </p>
                    </div>
                </div>

                <div class="pt-2 border-t border-slate-100 dark:border-slate-800">
                    <a href="#test-iq" data-nav-modulo="test-iq" data-nav-grupo="mi-participacion"
                       class="w-full py-2.5 px-3.5 rounded-xl text-xs font-bold text-slate-900 bg-[#ffcd65] hover:bg-amber-400 transition flex items-center justify-between shadow-xs cursor-pointer">
                        <span>{{ $evalIq ? 'Ver Mi Evaluación' : 'Realizar Evaluación de Resolución' }}</span>
                        <i class="fas fa-arrow-right text-[11px]"></i>
                    </a>
                </div>
            </div>

            <!-- Card 3: Sala de Examen Oficial (Fase 1) -->
            <div class="bg-white dark:bg-slate-900 rounded-3xl p-5 border-2 border-slate-200 dark:border-slate-800 hover:border-sky-500 dark:hover:border-sky-400 transition-all duration-200 shadow-sm flex flex-col justify-between space-y-4 group">
                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <div class="size-11 rounded-2xl bg-sky-50 dark:bg-sky-950/60 border border-sky-200 dark:border-sky-800 text-sky-700 dark:text-sky-300 flex items-center justify-center text-lg font-bold shadow-xs">
                            <i class="fas fa-stopwatch"></i>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase bg-sky-100 text-sky-800 dark:bg-sky-950/60 dark:text-sky-300 border border-sky-300">
                            Sesión Segura
                        </span>
                    </div>
                    <div>
                        <h3 class="text-sm font-black text-slate-900 dark:text-white group-hover:text-sky-600 dark:group-hover:text-sky-300 transition">
                            3. Sala de Examen Oficial
                        </h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed mt-1">
                            Examen cronometrado en vivo con resiliencia de guardado al instante y exclusión por plantel activa.
                        </p>
                    </div>
                </div>

                <div class="pt-2 border-t border-slate-100 dark:border-slate-800">
                    <a href="#aplicacion-fase1" data-nav-modulo="aplicacion-fase1" data-nav-grupo="mi-participacion"
                       class="w-full py-2.5 px-3.5 rounded-xl text-xs font-bold text-white bg-slate-900 hover:bg-slate-800 dark:bg-sky-700 dark:hover:bg-sky-600 transition flex items-center justify-between shadow-xs cursor-pointer">
                        <span>Ingresar a Examen</span>
                        <i class="fas fa-arrow-right text-[11px]"></i>
                    </a>
                </div>
            </div>

            <!-- Card 4: Reconocimiento Oficial con QR -->
            <div class="bg-white dark:bg-slate-900 rounded-3xl p-5 border-2 border-slate-200 dark:border-slate-800 hover:border-emerald-500 dark:hover:border-emerald-400 transition-all duration-200 shadow-sm flex flex-col justify-between space-y-4 group">
                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <div class="size-11 rounded-2xl bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 flex items-center justify-center text-lg font-bold shadow-xs">
                            <i class="fas fa-award"></i>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300 border border-emerald-300">
                            Firma Digital
                        </span>
                    </div>
                    <div>
                        <h3 class="text-sm font-black text-slate-900 dark:text-white group-hover:text-emerald-600 dark:group-hover:text-emerald-300 transition">
                            4. Reconocimiento Oficial
                        </h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed mt-1">
                            Constancia institucional foliada con sello digital oficial y código QR de verificación pública.
                        </p>
                    </div>
                </div>

                <div class="pt-2 border-t border-slate-100 dark:border-slate-800">
                    <a href="#reconocimiento" data-nav-modulo="reconocimiento" data-nav-grupo="mi-participacion"
                       class="w-full py-2.5 px-3.5 rounded-xl text-xs font-bold text-white bg-emerald-700 hover:bg-emerald-800 transition flex items-center justify-between shadow-xs cursor-pointer">
                        <span>Descargar Diploma (PDF)</span>
                        <i class="fas fa-download text-[11px]"></i>
                    </a>
                </div>
            </div>

        </div>
    </div>

    <!-- 4. GARANTÍAS Y REGLAS ACADÉMICAS DEL CERTAMEN -->
    <div class="rounded-3xl p-6 bg-slate-50 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700/60 grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
        <div class="flex items-start gap-3">
            <span class="size-8 rounded-xl bg-teal-100 dark:bg-teal-950 text-teal-800 dark:text-teal-300 flex items-center justify-center text-sm font-bold shrink-0 mt-0.5">
                🛡️
            </span>
            <div>
                <strong class="font-bold text-slate-900 dark:text-white block">Regla de Exclusión por Plantel</strong>
                <p class="text-slate-600 dark:text-slate-400 mt-0.5">El sistema garantiza matemáticamente que jamás responderás reactivos creados por docentes de tu propio plantel.</p>
            </div>
        </div>

        <div class="flex items-start gap-3">
            <span class="size-8 rounded-xl bg-amber-100 dark:bg-amber-950 text-amber-800 dark:text-amber-300 flex items-center justify-center text-sm font-bold shrink-0 mt-0.5">
                💾
            </span>
            <div>
                <strong class="font-bold text-slate-900 dark:text-white block">Persistencia y Resiliencia Total</strong>
                <p class="text-slate-600 dark:text-slate-400 mt-0.5">Cada respuesta se guarda en la nube al instante. Si se interrumpe tu conexión, tus respuestas se conservan intactas.</p>
            </div>
        </div>

        <div class="flex items-start gap-3">
            <span class="size-8 rounded-xl bg-sky-100 dark:bg-sky-950 text-sky-800 dark:text-sky-300 flex items-center justify-center text-sm font-bold shrink-0 mt-0.5">
                ⚖️
            </span>
            <div>
                <strong class="font-bold text-slate-900 dark:text-white block">Dictaminación Confidencial</strong>
                <p class="text-slate-600 dark:text-slate-400 mt-0.5">Las calificaciones son resguardadas hasta que el Comité Evaluador concluya la verificación colegiada oficial.</p>
            </div>
        </div>
    </div>

</div>
