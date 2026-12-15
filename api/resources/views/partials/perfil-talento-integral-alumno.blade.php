{{-- Partial Reutilizable: Mi Perfil Integral de Talento del Estudiante (PLA-141 / PLA-153) --}}
@php
    $perfilData = is_array($perfilIntegralAlumno ?? null) ? $perfilIntegralAlumno : [];
    $evCol = collect($evaluacionesAlumnoResumen ?? []);

    $evVocP = $evCol->first(static fn ($e): bool => in_array(
        strtoupper((string) ($e->codigo_tipo ?? '')),
        ['VOCACIONAL_RIASEC', 'RIASEC', 'VOCACIONAL', 'VOC'],
        true
    ));
    $evIqP = $evCol->first(static fn ($e): bool => in_array(
        strtoupper((string) ($e->codigo_tipo ?? '')),
        ['IQ_LOGICO', 'IQ', 'IQ_RAVEN'],
        true
    ));

    $vocCompletado = $evVocP && in_array(strtoupper((string) ($evVocP->codigo_estado ?? '')), ['COMPLETADA', 'FIN'], true);
    $iqCompletado = $evIqP && in_array(strtoupper((string) ($evIqP->codigo_estado ?? '')), ['COMPLETADA', 'FIN'], true);

    $nivelesRaw = $perfilData['niveles_completados'] ?? [];
    $nivelesJuegoCount = is_array($nivelesRaw) ? count($nivelesRaw) : (int) $nivelesRaw;
    $misionAvanzada = $nivelesJuegoCount > 0;

    $pilaresCalculados = ($vocCompletado ? 1 : 0) + ($iqCompletado ? 1 : 0) + ($misionAvanzada ? 1 : 0);
    $pilaresCompletos = isset($perfilData['pilares_completados'])
        ? max((int) $perfilData['pilares_completados'], $pilaresCalculados)
        : $pilaresCalculados;

    $estadoDiagnostico = strtoupper((string) ($perfilData['estado_diagnostico'] ?? ($pilaresCompletos === 0 ? 'PENDIENTE' : ($pilaresCompletos >= 3 ? 'COMPLETO' : 'PARCIAL'))));
    $esPendiente = $estadoDiagnostico === 'PENDIENTE' || $pilaresCompletos === 0;

    $arquetiposObj = is_array($perfilData['arquetipos'] ?? null) ? $perfilData['arquetipos'] : [];
    $arqPrincipalRaw = $arquetiposObj['arquetipo_principal'] ?? null;
    $arquetipoNombre = is_array($arqPrincipalRaw)
        ? (isset($arqPrincipalRaw['nombre']) ? (string) $arqPrincipalRaw['nombre'] : null)
        : (is_string($arqPrincipalRaw) && trim($arqPrincipalRaw) !== '' ? trim($arqPrincipalRaw) : null);

    $macroAreaNombre = is_string($perfilData['nombre_macro_area'] ?? null) && trim((string) $perfilData['nombre_macro_area']) !== ''
        ? trim((string) $perfilData['nombre_macro_area'])
        : null;
    $afinidadGlobal = round((float) ($perfilData['afinidad_integral'] ?? 0.0), 1);

    $radarDimensiones = is_array($perfilData['radar_dimensiones'] ?? null) && count($perfilData['radar_dimensiones']) >= 5
        ? $perfilData['radar_dimensiones']
        : [
            ['etiqueta' => 'Razonamiento Lógico', 'valor' => (float) ($perfilData['radar_normalizado'][0] ?? 0.0)],
            ['etiqueta' => 'Claridad Vocacional', 'valor' => (float) ($perfilData['radar_normalizado'][1] ?? 0.0)],
            ['etiqueta' => 'Desempeño en Escenarios', 'valor' => (float) ($perfilData['radar_normalizado'][2] ?? 0.0)],
            ['etiqueta' => 'Resiliencia y Adaptación', 'valor' => (float) ($perfilData['radar_normalizado'][3] ?? 0.0)],
            ['etiqueta' => 'Consistencia del Perfil', 'valor' => (float) ($perfilData['radar_normalizado'][4] ?? 0.0)],
        ];

    $percentilIqVal = round((float) ($evIqP?->percentil_estimado ?? $perfilData['percentil_ci'] ?? $perfilData['percentil_resolucion'] ?? $radarDimensiones[0]['valor'] ?? 0), 0);
    $topMacroAreas = is_array($perfilData['top_macro_areas'] ?? null) ? $perfilData['top_macro_areas'] : [];
    $perfilRiasec = is_array($perfilData['perfil_riasec_detalle'] ?? null) ? $perfilData['perfil_riasec_detalle'] : null;
    $fortalezasLista = array_slice(is_array($perfilData['fortalezas_clave'] ?? null) ? $perfilData['fortalezas_clave'] : ($arquetiposObj['fortalezas'] ?? []), 0, 4);
    $areasOportunidad = array_slice(is_array($perfilData['areas_oportunidad'] ?? null) ? $perfilData['areas_oportunidad'] : ($arquetiposObj['areas_a_explorar'] ?? []), 0, 3);
    $carrerasRecomendadas = is_array($perfilData['carreras_recomendadas'] ?? null) ? $perfilData['carreras_recomendadas'] : [];
    $rutaSiguientePaso = trim((string) ($perfilData['ruta_siguiente_paso'] ?? ''));

    $diagnosticoTexto = trim((string) ($perfilData['diagnostico_integral'] ?? ''));
    if ($diagnosticoTexto === '') {
        $diagnosticoTexto = $esPendiente
            ? 'Aún no cuentas con evaluaciones completadas (0/3 fuentes). Completa Misión Instinto, tus Preferencias Vocacionales o el Desafío de Razonamiento Lógico para generar un diagnóstico real.'
            : 'Combina tus respuestas vocacionales, razonamiento lógico y decisiones en Misión Instinto para explorar áreas afines.';
    }

    $chartIdPerfil = 'chartPerfilIntegral_' . substr(md5(($contextoPerfil ?? 'dash') . '_' . ($curpAlumno ?? 'usr')), 0, 8);
    $payloadMapaJs = [
        'estado_diagnostico'  => $estadoDiagnostico,
        'pilares_completados' => $pilaresCompletos,
        'radar_dimensiones'   => $radarDimensiones,
        'top_macro_areas'     => $topMacroAreas,
    ];
@endphp

<section id="panelMiPerfilIntegralTalento"
    class="ri-card rounded-3xl p-5 sm:p-6 border border-teal-500/25 bg-white dark:bg-slate-900 shadow-sm space-y-5"
    @if(! $esPendiente)
        data-ri-mapa-vocacional="1"
        data-perfil-json='@json($payloadMapaJs)'
    @endif>

    <!-- Encabezado y Progreso de 3 Pilares -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-4 border-b border-slate-200 dark:border-slate-800">
        <div class="space-y-1">
            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-teal-50 dark:bg-teal-950/60 text-teal-800 dark:text-teal-300 border border-teal-200 dark:border-teal-800">
                <i class="fas fa-compass"></i> Mi Perfil Integral de Talento ({{ $pilaresCompletos }}/3 fuentes integradas)
            </span>
            <h3 class="text-lg sm:text-xl font-black text-slate-900 dark:text-white font-montserrat">
                @if($esPendiente)
                    Diagnóstico Vocacional Pendiente
                    <span class="text-slate-500 dark:text-slate-400 font-semibold text-base">· Sin evidencia suficiente aún</span>
                @elseif($arquetipoNombre !== null && $macroAreaNombre !== null)
                    {{ $arquetipoNombre }} · <span class="text-teal-700 dark:text-amber-300">{{ $macroAreaNombre }}</span>
                @elseif($macroAreaNombre !== null)
                    Perfil en Construcción · <span class="text-teal-700 dark:text-amber-300">{{ $macroAreaNombre }}</span>
                @else
                    Perfil Vocacional en Progreso
                @endif
            </h3>
            <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed max-w-3xl">
                {{ $diagnosticoTexto }}
            </p>
        </div>

        <div class="flex items-center gap-2.5 shrink-0">
            <div class="px-4 py-2.5 rounded-2xl bg-slate-900 dark:bg-slate-800 border border-slate-700 text-white text-center min-w-[115px]">
                <span class="text-[9.5px] uppercase tracking-wider text-amber-300 font-bold block">Afinidad Global</span>
                <span class="text-2xl font-black font-mono">{{ ! $esPendiente && $afinidadGlobal > 0 ? $afinidadGlobal . '%' : '—' }}</span>
            </div>
            <div class="px-4 py-2.5 rounded-2xl bg-teal-700 dark:bg-teal-800 text-white text-center min-w-[115px]">
                <span class="text-[9.5px] uppercase tracking-wider text-teal-100 font-bold block">Fuentes Activas</span>
                <span class="text-2xl font-black font-mono">{{ $pilaresCompletos }}/3</span>
            </div>
        </div>
    </div>

    @if($esPendiente)
        <!-- Estado honesto 0/3 sin métricas ni arquetipos fabricados -->
        <div class="p-4 rounded-2xl bg-amber-50/80 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800 flex items-start gap-3">
            <span class="size-9 rounded-xl bg-amber-500/20 text-amber-800 dark:text-amber-300 flex items-center justify-center shrink-0">
                <i class="fas fa-hourglass-half"></i>
            </span>
            <div class="text-xs space-y-1">
                <p class="font-black text-amber-950 dark:text-amber-200">
                    Tu mapa visual de fortalezas y recomendaciones de carrera se activarán cuando completes tu primera fuente (0/3)
                </p>
                <p class="text-amber-900 dark:text-amber-100/90 leading-relaxed">
                    No generamos etiquetas ni carreras al azar. Realiza al menos una de las tres exploraciones inferiores para calcular tus fortalezas reales en escala 0–100 y proponerte opciones profesionales compatibles.
                </p>
            </div>
        </div>
    @else
        <!-- Cuerpo en 2 Columnas: Mapa Radar Normalizado 0-100 + Top 3 Macro-Áreas -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            <!-- Mapa Visual Radar 0-100 -->
            <div class="lg:col-span-5 p-4 rounded-2xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700 space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-black uppercase tracking-wider text-slate-800 dark:text-slate-100">
                        Mapa Visual de Fortalezas
                    </span>
                    <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-slate-200/80 dark:bg-slate-700 text-slate-700 dark:text-slate-200">
                        Escala 0 – 100
                    </span>
                </div>
                <div class="relative h-64 w-full">
                    <canvas id="{{ $chartIdPerfil }}" data-ri-radar-vocacional="1" aria-label="Mapa visual de fortalezas normalizado de 0 a 100"></canvas>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-2 gap-2 pt-1">
                    @foreach($radarDimensiones as $dim)
                        <div class="px-2.5 py-1.5 rounded-xl bg-white dark:bg-slate-900/80 border border-slate-200 dark:border-slate-700 flex items-center justify-between gap-2 text-[11px]">
                            <span class="text-slate-600 dark:text-slate-300 truncate">{{ $dim['etiqueta'] }}</span>
                            <span class="font-mono font-black text-teal-700 dark:text-teal-300">{{ round((float) $dim['valor'], 0) }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Top 3 Macro-Áreas + Perfil RIASEC -->
            <div class="lg:col-span-7 space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-black uppercase tracking-wider text-slate-800 dark:text-slate-100">
                        <i class="fas fa-layer-group text-teal-600 dark:text-teal-300 mr-1"></i> Principales Macro-Áreas de Afinidad
                    </span>
                    <span class="text-[10px] text-slate-500 dark:text-slate-400">Basado en tus fuentes completadas</span>
                </div>

                <div class="space-y-2.5" data-ri-barras-macroareas="1">
                    @foreach($topMacroAreas as $idxMacro => $macroItem)
                        <div class="p-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800/60 space-y-1">
                            <div class="flex items-center justify-between gap-2 text-xs font-bold">
                                <span class="text-slate-900 dark:text-slate-100">#{{ $idxMacro + 1 }} {{ $macroItem['nombre'] ?? '' }}</span>
                                <span class="font-mono font-black text-teal-700 dark:text-teal-300">{{ number_format((float) ($macroItem['afinidad_pct'] ?? 0), 1) }}%</span>
                            </div>
                            <p class="text-[11px] text-slate-600 dark:text-slate-300 leading-snug">{{ $macroItem['explicacion'] ?? '' }}</p>
                        </div>
                    @endforeach
                </div>

                @if($perfilRiasec !== null)
                    <div class="p-3.5 rounded-xl border border-teal-200 dark:border-teal-800 bg-teal-50/50 dark:bg-teal-950/25 space-y-1">
                        <div class="flex items-center justify-between gap-2 flex-wrap">
                            <span class="text-[10.5px] font-black uppercase tracking-wider text-teal-800 dark:text-teal-300">
                                <i class="fas fa-user-check mr-1"></i> Perfil RIASEC: {{ $perfilRiasec['nombre_primario'] ?? '' }}
                                @if(!empty($perfilRiasec['nombre_secundario']))
                                    · Complementario: {{ $perfilRiasec['nombre_secundario'] }}
                                @endif
                            </span>
                            <span class="font-mono text-[10px] font-black px-2 py-0.5 rounded-md bg-teal-700 text-white">
                                {{ ($perfilRiasec['letra_primaria'] ?? '') . ($perfilRiasec['letra_secundaria'] ? '-' . $perfilRiasec['letra_secundaria'] : '') }}
                            </span>
                        </div>
                        <p class="text-[11.5px] text-slate-700 dark:text-slate-200 leading-relaxed">
                            {{ $perfilRiasec['descripcion'] ?? '' }}
                        </p>
                    </div>
                @endif
            </div>
        </div>
    @endif

    <!-- Desglose de los 3 Pilares (Navegación CSP-segura con data-nav-modulo) -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-3 pt-1">
        <!-- 1. Test Vocacional -->
        <div class="p-3.5 rounded-2xl border {{ $vocCompletado ? 'border-teal-200 dark:border-teal-800 bg-teal-50/40 dark:bg-teal-950/20' : 'border-slate-200 dark:border-slate-700 bg-slate-50/60 dark:bg-slate-800/40' }} flex flex-col justify-between gap-3">
            <div class="flex items-start gap-3">
                <span class="size-9 rounded-xl bg-teal-700 text-white flex items-center justify-center shrink-0">
                    <i class="fas fa-compass"></i>
                </span>
                <div>
                    <p class="text-xs font-black text-slate-900 dark:text-white">
                        1. Test Vocacional
                    </p>
                    <span class="inline-block mt-0.5 text-[10px] font-bold px-2 py-0.5 rounded-full {{ $vocCompletado ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/70 dark:text-emerald-300' : 'bg-amber-100 text-amber-800 dark:bg-amber-950/70 dark:text-amber-300' }}">
                        {{ $vocCompletado ? 'Completado' : 'Pendiente' }}
                    </span>
                    <p class="text-[11px] text-slate-600 dark:text-slate-300 mt-1">
                        @if($vocCompletado)
                            {{ $perfilRiasec['nombre_primario'] ?? ($evVocP->perfil_resultante ?? 'Diagnosticado') }}
                        @else
                            Descubre qué actividades y entornos profesionales disfrutas más.
                        @endif
                    </p>
                </div>
            </div>
            <button type="button" data-nav-modulo="test-vocacional" class="ri-btn {{ $vocCompletado ? 'ri-btn-outline' : 'ri-btn-primary' }} text-[11px] py-1.5 px-3 w-full justify-center cursor-pointer">
                {{ $vocCompletado ? 'Ver detalle' : 'Realizar test' }}
            </button>
        </div>

        <!-- 2. Desafío de Razonamiento Lógico -->
        <div class="p-3.5 rounded-2xl border {{ $iqCompletado ? 'border-amber-200 dark:border-amber-800 bg-amber-50/40 dark:bg-amber-950/20' : 'border-slate-200 dark:border-slate-700 bg-slate-50/60 dark:bg-slate-800/40' }} flex flex-col justify-between gap-3">
            <div class="flex items-start gap-3">
                <span class="size-9 rounded-xl bg-amber-500 text-slate-950 flex items-center justify-center shrink-0">
                    <i class="fas fa-brain"></i>
                </span>
                <div>
                    <p class="text-xs font-black text-slate-900 dark:text-white">
                        2. Razonamiento Lógico
                    </p>
                    <span class="inline-block mt-0.5 text-[10px] font-bold px-2 py-0.5 rounded-full {{ $iqCompletado ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/70 dark:text-emerald-300' : 'bg-amber-100 text-amber-800 dark:bg-amber-950/70 dark:text-amber-300' }}">
                        {{ $iqCompletado ? 'Completado' : 'Pendiente' }}
                    </span>
                    <p class="text-[11px] text-slate-600 dark:text-slate-300 mt-1">
                        @if($iqCompletado)
                            Percentil <strong class="text-amber-700 dark:text-amber-300">P{{ number_format($percentilIqVal, 0) }}</strong> · {{ $percentilIqVal >= 75 ? 'Nivel Destacado' : ($percentilIqVal >= 55 ? 'Consolidado' : 'En Desarrollo') }}
                        @else
                            Resuelve secuencias lógicas para medir tu agilidad deductiva.
                        @endif
                    </p>
                </div>
            </div>
            <button type="button" data-nav-modulo="test-iq" class="ri-btn {{ $iqCompletado ? 'ri-btn-outline' : 'ri-btn-primary' }} text-[11px] py-1.5 px-3 w-full justify-center cursor-pointer">
                {{ $iqCompletado ? 'Ver detalle' : 'Iniciar desafío' }}
            </button>
        </div>

        <!-- 3. Videojuego Misión Instinto -->
        <div class="p-3.5 rounded-2xl border {{ $misionAvanzada ? 'border-indigo-200 dark:border-indigo-800 bg-indigo-50/40 dark:bg-indigo-950/20' : 'border-slate-200 dark:border-slate-700 bg-slate-50/60 dark:bg-slate-800/40' }} flex flex-col justify-between gap-3">
            <div class="flex items-start gap-3">
                <span class="size-9 rounded-xl bg-indigo-600 text-white flex items-center justify-center shrink-0">
                    <i class="fas fa-gamepad"></i>
                </span>
                <div>
                    <p class="text-xs font-black text-slate-900 dark:text-white">
                        3. Misión Instinto
                    </p>
                    <span class="inline-block mt-0.5 text-[10px] font-bold px-2 py-0.5 rounded-full {{ $misionAvanzada ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/70 dark:text-emerald-300' : 'bg-amber-100 text-amber-800 dark:bg-amber-950/70 dark:text-amber-300' }}">
                        {{ $nivelesJuegoCount }}/5 etapas
                    </span>
                    <p class="text-[11px] text-slate-600 dark:text-slate-300 mt-1">
                        @if($misionAvanzada)
                            @if($arquetipoNombre !== null)
                                Estilo: <strong class="text-indigo-700 dark:text-indigo-300">{{ $arquetipoNombre }}</strong>
                            @else
                                {{ $nivelesJuegoCount }} etapa(s) completada(s).
                            @endif
                        @else
                            Juega con Tekí para evaluar tu toma de decisiones en escenarios reales.
                        @endif
                    </p>
                </div>
            </div>
            <button type="button" data-nav-modulo="mision-instinto" class="ri-btn {{ $misionAvanzada ? 'ri-btn-outline' : 'ri-btn-primary' }} text-[11px] py-1.5 px-3 w-full justify-center cursor-pointer">
                {{ $misionAvanzada ? 'Seguir jugando' : 'Jugar Misión' }}
            </button>
        </div>
    </div>

    @if(! $esPendiente)
        <!-- Fortalezas Clave y Áreas de Oportunidad -->
        @if(!empty($fortalezasLista) || !empty($areasOportunidad))
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2 border-t border-slate-100 dark:border-slate-800 text-xs">
                @if(!empty($fortalezasLista))
                    <div class="p-3.5 rounded-xl bg-emerald-50/60 dark:bg-emerald-950/25 border border-emerald-200/70 dark:border-emerald-900">
                        <p class="font-black uppercase tracking-wider text-emerald-800 dark:text-emerald-300 text-[10.5px] mb-2">
                            <i class="fas fa-star mr-1"></i> Fortalezas Clave Detectadas
                        </p>
                        <ul class="space-y-1.5 text-slate-700 dark:text-slate-200">
                            @foreach($fortalezasLista as $fort)
                                <li class="flex items-start gap-1.5"><i class="fas fa-check text-emerald-600 dark:text-emerald-400 mt-0.5 text-[10px]"></i><span>{{ $fort }}</span></li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                @if(!empty($areasOportunidad))
                    <div class="p-3.5 rounded-xl bg-sky-50/60 dark:bg-sky-950/25 border border-sky-200/70 dark:border-sky-900">
                        <p class="font-black uppercase tracking-wider text-sky-800 dark:text-sky-300 text-[10.5px] mb-2">
                            <i class="fas fa-bullseye mr-1"></i> Áreas de Oportunidad y Consolidación
                        </p>
                        <ul class="space-y-1.5 text-slate-700 dark:text-slate-200">
                            @foreach($areasOportunidad as $areaOp)
                                <li class="flex items-start gap-1.5"><i class="fas fa-arrow-right text-sky-600 dark:text-sky-400 mt-0.5 text-[10px]"></i><span>{{ $areaOp }}</span></li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        @endif

        <!-- Carreras Profesionales Recomendadas -->
        @if(!empty($carrerasRecomendadas))
            <div class="pt-3 border-t border-slate-100 dark:border-slate-800 space-y-3">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <h4 class="text-sm font-black text-slate-900 dark:text-white flex items-center gap-1.5">
                            <i class="fas fa-graduation-cap text-teal-600 dark:text-teal-300"></i>
                            Carreras Profesionales Recomendadas
                        </h4>
                        <p class="text-[11px] text-slate-600 dark:text-slate-300">
                            Opciones universitarias y de Técnico Superior Universitario ordenadas imparcialmente según tu afinidad real.
                        </p>
                    </div>
                    <span class="ri-badge ri-badge-accent shrink-0">{{ count($carrerasRecomendadas) }} opciones sugeridas</span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
                    @foreach($carrerasRecomendadas as $carrera)
                        <article class="p-3.5 rounded-2xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800/60 flex flex-col justify-between gap-2.5">
                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[10px] font-black uppercase px-2 py-0.5 rounded-md bg-slate-200 dark:bg-slate-700 text-slate-800 dark:text-slate-200">
                                        {{ $carrera['nivel_formativo'] ?? 'Profesional' }}
                                    </span>
                                    <span class="font-mono text-xs font-black text-teal-700 dark:text-teal-300">
                                        {{ number_format((float) ($carrera['afinidad_pct'] ?? 0), 1) }}% afinidad
                                    </span>
                                </div>
                                <h5 class="text-xs sm:text-[13px] font-black text-slate-900 dark:text-white leading-snug">
                                    {{ $carrera['nombre_carrera'] ?? '' }}
                                </h5>
                                <p class="text-[10.5px] font-semibold text-teal-700 dark:text-amber-300">
                                    {{ $carrera['nombre_macro_area'] ?? '' }}
                                </p>
                                <p class="text-[11px] text-slate-600 dark:text-slate-300 leading-snug">
                                    {{ $carrera['motivo_afinidad'] ?? '' }}
                                </p>
                            </div>
                            <div class="pt-2 border-t border-slate-200/70 dark:border-slate-700/80 space-y-1.5 text-[10.5px]">
                                @if(!empty($carrera['campo_ocupacional']))
                                    <p class="text-slate-600 dark:text-slate-300 leading-snug">
                                        <strong class="text-slate-800 dark:text-slate-100">Campo ocupacional:</strong> {{ $carrera['campo_ocupacional'] }}
                                    </p>
                                @endif
                                @if(!empty($carrera['ofertada_itnn']))
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-teal-100 dark:bg-teal-950/70 text-teal-800 dark:text-teal-300 border border-teal-200 dark:border-teal-800 font-bold text-[10px]">
                                        <i class="fas fa-university"></i> Ofertada en el ITNN
                                    </span>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        @endif

        @if($rutaSiguientePaso !== '')
            <div class="p-3.5 rounded-2xl bg-slate-100/80 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700 flex items-start gap-2.5 text-xs">
                <i class="fas fa-route text-teal-700 dark:text-teal-300 mt-0.5"></i>
                <p class="text-slate-700 dark:text-slate-200 leading-relaxed">
                    <strong class="text-slate-900 dark:text-white">Siguiente paso recomendado:</strong> {{ $rutaSiguientePaso }}
                </p>
            </div>
        @endif
    @endif
</section>
