{{-- Estado Situacional Participantes-Only (Global, Subsistema, Plantel y Comparativas · PLA-140 / PLA-152) --}}
@php
    $modoSit = (string) ($estadoSituacional['modo'] ?? 'plantel');
    $puedeCambiarModo = (bool) ($estadoSituacional['puede_cambiar_modo'] ?? false);
    $plantelInfo = $estadoSituacional['plantel'] ?? [];
    $subInfo = $estadoSituacional['subsistema_actual'] ?? null;
    $kpis = $estadoSituacional['kpis'] ?? [];
    $macroareas = $estadoSituacional['macroareas'] ?? [];
    $desempenoEjes = $estadoSituacional['desempeno_ejes'] ?? [];
    $usaComparativaEjes = (bool) ($estadoSituacional['usa_comparativa_red_ejes'] ?? false);
    $areasDebiles = $estadoSituacional['areas_debiles'] ?? [];
    $fortalezas = $estadoSituacional['fortalezas_academicas'] ?? [];
    $resumenGlobal = $estadoSituacional['resumen_global'] ?? [];
    $preguntas = $estadoSituacional['preguntas_estrategicas'] ?? [];
    $selectorPlanteles = collect($estadoSituacional['planteles_selector'] ?? []);
    $selectorSubsistemas = collect($estadoSituacional['subsistemas_selector'] ?? []);
    $plantelesAlcance = $estadoSituacional['planteles_alcance'] ?? [];
    $compSubs = $estadoSituacional['comparativa_subsistemas'] ?? ['lista' => [], 'sub_a' => null, 'sub_b' => null];
    $compPlant = $estadoSituacional['comparativa_planteles'] ?? ['lista' => [], 'plantel_a' => null, 'plantel_b' => null];

    $mapaCortoSit = [
        'BIO' => 'Biología',
        'MATEMATICAS' => 'Ciencias Exactas',
        'ADM' => 'Economía y Admin.',
        'FIS' => 'Física',
        'MAT' => 'Matemáticas',
        'QUI' => 'Química',
    ];
    $acortarEjeSit = static fn (string $cod, string $nom): string => $mapaCortoSit[strtoupper(trim($cod))] ?? $nom;

    $exportParams = array_filter([
        'modulo'     => 'estado-situacional',
        'modo'       => $modoSit,
        'subsistema' => $subInfo['codigo_subsistema'] ?? null,
        'plantel'    => $modoSit === 'plantel' ? ($plantelInfo['clave_plantel'] ?? null) : null,
        'sub_a'      => $compSubs['sub_a']['codigo_subsistema'] ?? null,
        'sub_b'      => $compSubs['sub_b']['codigo_subsistema'] ?? null,
        'plantel_a'  => $compPlant['plantel_a']['clave_plantel'] ?? null,
        'plantel_b'  => $compPlant['plantel_b']['clave_plantel'] ?? null,
    ], static fn ($v) => $v !== null && $v !== '');
@endphp

<div id="moduloEstadoSituacional"
     class="space-y-5"
     data-modo-actual="{{ $modoSit }}"
     data-subsistema-actual="{{ $subInfo['codigo_subsistema'] ?? '' }}"
     data-plantel-actual="{{ $plantelInfo['clave_plantel'] ?? '' }}">

    {{-- Encabezado Minimalista + Exportación --}}
    <div class="ri-card p-5 space-y-4 border border-slate-200 dark:border-slate-700">
        <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4 pb-3 border-b border-slate-200 dark:border-slate-700">
            <div class="min-w-0 flex-1 space-y-1">
                <div class="flex items-center gap-2 flex-wrap">
                    <h2 class="text-base sm:text-lg font-black uppercase tracking-wide text-slate-800 dark:text-white truncate">
                        {{ $plantelInfo['nombre'] ?? 'Estado Situacional' }}
                    </h2>
                    @if(!empty($plantelInfo['clave_plantel']))
                        <span class="px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 font-mono text-xs font-bold text-slate-700 dark:text-slate-200">
                            {{ $plantelInfo['clave_plantel'] }}
                        </span>
                    @endif
                </div>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    {{ $plantelInfo['subsistema'] ?? 'Nivel Medio Superior' }} · {{ $plantelInfo['localidad'] ?? 'Nayarit' }}, {{ $plantelInfo['municipio'] ?? '' }}
                    @if(!empty($plantelInfo['codigo_postal'])) · C.P. {{ $plantelInfo['codigo_postal'] }} @endif
                    · {{ $plantelInfo['ciclo_escolar'] ?? '2026-2027' }}
                </p>
            </div>

            <div class="flex items-center gap-2 shrink-0 flex-wrap">
                <a href="{{ route('dashboard.exportar', array_merge($exportParams, ['formato' => 'pdf'])) }}" target="_blank" class="ri-btn ri-btn-outline text-xs px-3 py-1.5 inline-flex items-center gap-1.5">
                    <i class="fas fa-file-pdf text-rose-600"></i> Oficio PDF
                </a>
                <a href="{{ route('dashboard.exportar', array_merge($exportParams, ['formato' => 'xlsx'])) }}" target="_blank" class="ri-btn ri-btn-outline text-xs px-3 py-1.5 inline-flex items-center gap-1.5">
                    <i class="fas fa-file-excel text-emerald-600"></i> Excel
                </a>
            </div>
        </div>

        @if($puedeCambiarModo)
            {{-- Nav-Tabs oficiales acoplados para los 4 modos de Estado Situacional (Solo Planteles Participantes) --}}
            <div class="bs-tabs-coupled">
            <ul class="bs-nav-tabs" id="situacionalModoTabs" role="tablist" aria-label="Modos de estado situacional">
                <li class="bs-tab-item">
                    <button type="button" role="tab" data-sit-modo="global"
                            aria-selected="{{ $modoSit === 'global' ? 'true' : 'false' }}"
                            class="sit-modo-tab bs-tab {{ $modoSit === 'global' ? 'bs-tab-active' : 'bs-tab-inactive' }} whitespace-nowrap">
                        <span class="size-4 inline-flex items-center justify-center shrink-0">@include('partials.heroicons.presentation-chart-bar', ['solid' => false])</span>
                        <span>Panorama Global</span>
                    </button>
                </li>
                <li class="bs-tab-item">
                    <button type="button" role="tab" data-sit-modo="subsistema"
                            aria-selected="{{ $modoSit === 'subsistema' ? 'true' : 'false' }}"
                            class="sit-modo-tab bs-tab {{ $modoSit === 'subsistema' ? 'bs-tab-active' : 'bs-tab-inactive' }} whitespace-nowrap">
                        <span class="size-4 inline-flex items-center justify-center shrink-0">@include('partials.heroicons.table-cells', ['solid' => false])</span>
                        <span>Por Subsistema</span>
                    </button>
                </li>
                <li class="bs-tab-item">
                    <button type="button" role="tab" data-sit-modo="plantel"
                            aria-selected="{{ $modoSit === 'plantel' ? 'true' : 'false' }}"
                            class="sit-modo-tab bs-tab {{ $modoSit === 'plantel' ? 'bs-tab-active' : 'bs-tab-inactive' }} whitespace-nowrap">
                        <span class="size-4 inline-flex items-center justify-center shrink-0">@include('partials.heroicons.building-library', ['solid' => false])</span>
                        <span>Por Plantel</span>
                    </button>
                </li>
                <li class="bs-tab-item">
                    <button type="button" role="tab" data-sit-modo="comparativo"
                            aria-selected="{{ $modoSit === 'comparativo' ? 'true' : 'false' }}"
                            class="sit-modo-tab bs-tab {{ $modoSit === 'comparativo' ? 'bs-tab-active' : 'bs-tab-inactive' }} whitespace-nowrap">
                        <span class="size-4 inline-flex items-center justify-center shrink-0">@include('partials.heroicons.chart-bar', ['solid' => false])</span>
                        <span>Comparativas</span>
                    </button>
                </li>
            </ul>
            <div class="bs-tab-panel-wrapper space-y-5">
        @endif

        {{-- Controles de filtro según el modo activo --}}
        @if($puedeCambiarModo && $modoSit === 'subsistema' && $selectorSubsistemas->isNotEmpty())
            <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                <div class="md:col-span-6">
                    <label for="selectorSubsistemaSituacional" class="block text-[11px] font-bold uppercase text-slate-600 dark:text-slate-300 mb-1">
                        Subsistema Participante Activo
                    </label>
                    <select id="selectorSubsistemaSituacional" class="ri-select w-full text-xs font-semibold py-2">
                        @foreach($selectorSubsistemas as $subOpt)
                            <option value="{{ $subOpt->codigo_subsistema }}" @selected(($subInfo['codigo_subsistema'] ?? '') === $subOpt->codigo_subsistema)>
                                {{ $subOpt->siglas_subsistema ?? $subOpt->codigo_subsistema }} — {{ $subOpt->nombre_subsistema }} ({{ $subOpt->total_planteles_activos }} planteles)
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-6 text-xs text-slate-500 dark:text-slate-400">
                    Métricas consolidadas exclusivamente con planteles inscritos y activos en la convocatoria vigente.
                </div>
            </div>
        @elseif($puedeCambiarModo && $modoSit === 'plantel' && $selectorPlanteles->isNotEmpty())
            <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                <div class="md:col-span-3">
                    <label for="filtroSubsistemaPickerSit" class="block text-[11px] font-bold uppercase text-slate-600 dark:text-slate-300 mb-1">
                        Subsistema
                    </label>
                    <select id="filtroSubsistemaPickerSit" class="ri-select w-full text-xs py-2">
                        <option value="">Todos los participantes</option>
                        @foreach($selectorSubsistemas as $subOpt)
                            <option value="{{ $subOpt->codigo_subsistema }}">
                                {{ $subOpt->siglas_subsistema ?? $subOpt->codigo_subsistema }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-4">
                    <label for="buscarPlantelSituacionalInput" class="block text-[11px] font-bold uppercase text-slate-600 dark:text-slate-300 mb-1">
                        Buscar participante (CCT, nombre o C.P.)
                    </label>
                    <input type="search"
                           id="buscarPlantelSituacionalInput"
                           placeholder="Buscar plantel participante..."
                           autocomplete="off"
                           class="ri-input w-full text-xs py-2" />
                </div>
                <div class="md:col-span-5">
                    <label for="selectorPlantelSituacional" class="block text-[11px] font-bold uppercase text-slate-600 dark:text-slate-300 mb-1">
                        Plantel Participante Seleccionado
                    </label>
                    <select id="selectorPlantelSituacional" class="ri-select w-full text-xs font-semibold py-2">
                        @foreach($selectorPlanteles as $pl)
                            <option value="{{ $pl->clave_plantel }}"
                                    data-subsistema="{{ $pl->codigo_subsistema ?? '' }}"
                                    data-cp="{{ $pl->codigo_postal ?? '' }}"
                                    data-search="{{ strtolower(($pl->clave_plantel ?? '') . ' ' . ($pl->nombre ?? '') . ' ' . ($pl->codigo_postal ?? '') . ' ' . ($pl->municipio ?? '') . ' ' . ($pl->codigo_subsistema ?? '') . ' ' . ($pl->siglas_subsistema ?? '')) }}"
                                    @selected($pl->clave_plantel === ($plantelInfo['clave_plantel'] ?? ''))>
                                [{{ $pl->clave_plantel }}] {{ $pl->nombre }} ({{ $pl->siglas_subsistema ?? $pl->codigo_subsistema }}) @if(!empty($pl->codigo_postal)) · C.P. {{ $pl->codigo_postal }} @endif
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
        @elseif($puedeCambiarModo && $modoSit === 'comparativo')
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 pt-1">
                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700 space-y-2">
                    <div class="text-[11px] font-black uppercase tracking-wider text-slate-600 dark:text-slate-300">
                        Comparativa Subsistema vs Subsistema
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        <select id="compSubA" class="ri-select text-xs py-1.5" aria-label="Subsistema A">
                            @foreach($compSubs['lista'] ?? [] as $sItem)
                                <option value="{{ $sItem['codigo_subsistema'] }}" @selected(($compSubs['sub_a']['codigo_subsistema'] ?? '') === $sItem['codigo_subsistema'])>
                                    {{ $sItem['subsistema'] }} ({{ $sItem['planteles_activos'] }} planteles)
                                </option>
                            @endforeach
                        </select>
                        <select id="compSubB" class="ri-select text-xs py-1.5" aria-label="Subsistema B">
                            @foreach($compSubs['lista'] ?? [] as $sItem)
                                <option value="{{ $sItem['codigo_subsistema'] }}" @selected(($compSubs['sub_b']['codigo_subsistema'] ?? '') === $sItem['codigo_subsistema'])>
                                    {{ $sItem['subsistema'] }} ({{ $sItem['planteles_activos'] }} planteles)
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700 space-y-2">
                    <div class="text-[11px] font-black uppercase tracking-wider text-slate-600 dark:text-slate-300">
                        Comparativa Plantel vs Plantel Participante
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        <select id="compPlantelA" class="ri-select text-xs py-1.5" aria-label="Plantel A">
                            @foreach($compPlant['lista'] ?? [] as $pItem)
                                <option value="{{ $pItem['clave_plantel'] }}" @selected(($compPlant['plantel_a']['clave_plantel'] ?? '') === $pItem['clave_plantel'])>
                                    [{{ $pItem['clave_plantel'] }}] {{ $pItem['nombre'] }}
                                </option>
                            @endforeach
                        </select>
                        <select id="compPlantelB" class="ri-select text-xs py-1.5" aria-label="Plantel B">
                            @foreach($compPlant['lista'] ?? [] as $pItem)
                                <option value="{{ $pItem['clave_plantel'] }}" @selected(($compPlant['plantel_b']['clave_plantel'] ?? '') === $pItem['clave_plantel'])>
                                    [{{ $pItem['clave_plantel'] }}] {{ $pItem['nombre'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
        @endif
    </div>

    {{-- Grid de Tarjetas KPI Situacionales --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
        <div class="ri-card p-3.5 space-y-1 border-l-4 border-blue-600">
            <span class="text-[10px] font-black uppercase tracking-wider text-slate-500 block">Alumnos Inscritos</span>
            <span class="text-2xl font-black text-slate-900 dark:text-white font-mono">{{ number_format($kpis['alumnos_inscritos'] ?? 0) }}</span>
            <span class="text-[10px] text-slate-500 block">
                @if($modoSit === 'plantel')
                    Red estatal: {{ number_format($resumenGlobal['alumnos_reales'] ?? 0) }}
                @else
                    {{ (int) ($kpis['planteles_alcance'] ?? 0) }} planteles activos
                @endif
            </span>
        </div>

        <div class="ri-card p-3.5 space-y-1 border-l-4 border-teal-600">
            <span class="text-[10px] font-black uppercase tracking-wider text-slate-500 block">Misión Instinto</span>
            <span class="text-2xl font-black text-teal-700 dark:text-teal-400 font-mono">{{ number_format($kpis['mision_iniciados'] ?? 0) }}</span>
            <span class="text-[10px] text-slate-500 block">{{ $kpis['mision_n5_completados'] ?? 0 }} concluyeron · {{ number_format((float) ($kpis['tasa_participacion_pct'] ?? 0), 1) }}%</span>
        </div>

        <div class="ri-card p-3.5 space-y-1 border-l-4 border-indigo-600">
            <span class="text-[10px] font-black uppercase tracking-wider text-slate-500 block">Fase 1 Examen</span>
            <span class="text-2xl font-black text-indigo-700 dark:text-indigo-400 font-mono">{{ number_format($kpis['examenes_fase1_fin'] ?? 0) }}</span>
            <span class="text-[10px] text-slate-500 block">de {{ $kpis['examenes_fase1_asign'] ?? 0 }} asignados ({{ number_format((float) ($kpis['tasa_evaluacion_pct'] ?? 0), 1) }}%)</span>
        </div>

        <div class="ri-card p-3.5 space-y-1 border-l-4 border-amber-500">
            <span class="text-[10px] font-black uppercase tracking-wider text-slate-500 block">Promedio Ciencias</span>
            <span class="text-2xl font-black text-amber-700 dark:text-amber-400 font-mono">{{ number_format($kpis['promedio_aciertos'] ?? 0, 1) }} pts</span>
            <span class="text-[10px] text-slate-500 block">Red: {{ number_format($resumenGlobal['promedio_general'] ?? 0, 1) }} pts</span>
        </div>

        <div class="ri-card p-3.5 space-y-1 border-l-4 border-emerald-600">
            <span class="text-[10px] font-black uppercase tracking-wider text-slate-500 block">Cuerpo Docente</span>
            <span class="text-2xl font-black text-emerald-700 dark:text-emerald-400 font-mono">{{ number_format($kpis['docentes_totales'] ?? 0) }}</span>
            <span class="text-[10px] text-slate-500 block">{{ $kpis['docentes_evaluadores'] ?? 0 }} evaluadores</span>
        </div>

        <div class="ri-card p-3.5 space-y-1 border-l-4 border-slate-500">
            <span class="text-[10px] font-black uppercase tracking-wider text-slate-500 block">Reactivos Aportados</span>
            <span class="text-2xl font-black text-slate-800 dark:text-white font-mono">{{ number_format($kpis['reactivos_aprobados'] ?? 0) }}</span>
            <span class="text-[10px] text-slate-500 block">de {{ $kpis['reactivos_aportados'] ?? 0 }} enviados</span>
        </div>
    </div>

    {{-- SECCIÓN COMPARATIVA LADO A LADO (solo en modo comparativo) --}}
    @if($modoSit === 'comparativo')
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <div class="ri-card p-4 space-y-3">
                <div class="border-b border-slate-200 dark:border-slate-700 pb-2">
                    <h3 class="text-xs font-black uppercase tracking-wide text-slate-800 dark:text-white">
                        Subsistema vs Subsistema (Participantes)
                    </h3>
                    <p class="text-[10.5px] text-slate-500">
                        {{ $compSubs['sub_a']['subsistema'] ?? 'N/D' }} vs {{ $compSubs['sub_b']['subsistema'] ?? 'N/D' }}
                    </p>
                </div>
                <div class="h-56 relative">
                    <canvas id="chartSituacionalComparativoSub"></canvas>
                </div>
                @if(!empty($compSubs['sub_a']) && !empty($compSubs['sub_b']))
                    <div class="grid grid-cols-2 gap-2 text-xs">
                        @foreach(['A' => $compSubs['sub_a'], 'B' => $compSubs['sub_b']] as $lado => $sComp)
                            <div class="p-2.5 rounded-lg bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 space-y-1">
                                <div class="font-black text-slate-800 dark:text-white truncate">{{ $sComp['subsistema'] }}</div>
                                <div class="text-[11px] text-slate-500">{{ $sComp['planteles_activos'] }} planteles · {{ $sComp['alumnos'] }} alumnos</div>
                                <div class="text-[11px] font-mono text-teal-700 dark:text-teal-400">Prom: {{ number_format((float) ($sComp['promedio'] ?? 0), 1) }} pts · Avance: {{ number_format((float) ($sComp['tasa_evaluacion_pct'] ?? 0), 1) }}%</div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="ri-card p-4 space-y-3">
                <div class="border-b border-slate-200 dark:border-slate-700 pb-2">
                    <h3 class="text-xs font-black uppercase tracking-wide text-slate-800 dark:text-white">
                        Plantel vs Plantel (Participantes)
                    </h3>
                    <p class="text-[10.5px] text-slate-500">
                        {{ $compPlant['plantel_a']['clave_plantel'] ?? 'N/D' }} vs {{ $compPlant['plantel_b']['clave_plantel'] ?? 'N/D' }}
                    </p>
                </div>
                <div class="h-56 relative">
                    <canvas id="chartSituacionalComparativoPlantel"></canvas>
                </div>
                @if(!empty($compPlant['plantel_a']) && !empty($compPlant['plantel_b']))
                    <div class="grid grid-cols-2 gap-2 text-xs">
                        @foreach(['A' => $compPlant['plantel_a'], 'B' => $compPlant['plantel_b']] as $lado => $pComp)
                            <div class="p-2.5 rounded-lg bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 space-y-1">
                                <div class="font-black text-slate-800 dark:text-white truncate">[{{ $pComp['clave_plantel'] }}] {{ $pComp['nombre'] }}</div>
                                <div class="text-[11px] text-slate-500">{{ $pComp['siglas_subsistema'] }} · {{ $pComp['alumnos'] }} alumnos</div>
                                <div class="text-[11px] font-mono text-teal-700 dark:text-teal-400">Prom: {{ number_format((float) ($pComp['promedio'] ?? 0), 1) }} pts · Avance: {{ number_format((float) ($pComp['tasa_evaluacion_pct'] ?? 0), 1) }}%</div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    @endif

    {{-- TABLA DE PLANTELES PARTICIPANTES EN ALCANCE (modos global / subsistema / comparativo) --}}
    @if($puedeCambiarModo && in_array($modoSit, ['global', 'subsistema', 'comparativo'], true))
        <div class="ri-card p-5 space-y-3">
            <div class="flex items-center justify-between border-b border-slate-200 dark:border-slate-700 pb-2">
                <div>
                    <h3 class="text-xs font-black uppercase tracking-wide text-slate-800 dark:text-white">
                        Planteles Participantes Activos ({{ count($plantelesAlcance) }})
                    </h3>
                    <p class="text-[11px] text-slate-500">Solo bachilleratos con registro confirmado en la convocatoria vigente.</p>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="ri-table text-xs">
                    <thead>
                        <tr>
                            <th>CCT</th>
                            <th>Plantel Participante</th>
                            <th>Subsistema</th>
                            <th class="text-center">Alumnos</th>
                            <th class="text-center">Exámenes Fin.</th>
                            <th class="text-center">Promedio</th>
                            <th class="text-center">Reactivos Aprob.</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($plantelesAlcance as $plRow)
                            <tr>
                                <td class="font-mono font-bold">
                                    <button type="button"
                                            data-sit-abrir-plantel="{{ $plRow['clave_plantel'] }}"
                                            class="btn-sit-abrir-plantel text-teal-700 dark:text-teal-400 hover:underline font-mono font-bold cursor-pointer">
                                        {{ $plRow['clave_plantel'] }}
                                    </button>
                                </td>
                                <td class="font-semibold text-slate-800 dark:text-slate-100">{{ $plRow['nombre_plantel'] }}</td>
                                <td><span class="ri-badge ri-badge-primary">{{ $plRow['siglas_subsistema'] }}</span></td>
                                <td class="text-center font-mono">{{ $plRow['alumnos_inscritos'] }}</td>
                                <td class="text-center font-mono">{{ $plRow['examenes_finalizados'] }} / {{ $plRow['examenes_asignados'] }}</td>
                                <td class="text-center font-mono font-bold">{{ number_format((float) ($plRow['promedio_calificacion'] ?? 0), 1) }} pts</td>
                                <td class="text-center font-mono">{{ $plRow['reactivos_aprobados'] }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center py-4 text-slate-500">Sin planteles participantes en este filtro.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- GRÁFICAS DE DIAGNÓSTICO INSTITUCIONAL --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="ri-card p-4 space-y-2.5">
            <div class="flex items-center justify-between border-b border-slate-200 dark:border-slate-700 pb-2">
                <div>
                    <h3 class="text-xs font-black uppercase tracking-wide text-slate-800 dark:text-white">Desempeño por Eje</h3>
                    <p class="text-[10.5px] text-slate-500">{{ $usaComparativaEjes ? 'Referencia de la red estatal' : 'Resultados del alcance' }}</p>
                </div>
            </div>
            <div class="h-56 relative">
                <canvas id="chartSituacionalEjes"></canvas>
            </div>
        </div>

        <div class="ri-card p-4 space-y-2.5">
            <div class="flex items-center justify-between border-b border-slate-200 dark:border-slate-700 pb-2">
                <div>
                    <h3 class="text-xs font-black uppercase tracking-wide text-slate-800 dark:text-white">Fortalezas vs Refuerzo</h3>
                    <p class="text-[10.5px] text-slate-500">Tasas de acierto y oportunidades de refuerzo</p>
                </div>
            </div>
            <div class="h-56 relative">
                <canvas id="chartSituacionalReactivos"></canvas>
            </div>
        </div>

        <div class="ri-card p-4 space-y-2.5">
            <div class="flex items-center justify-between border-b border-slate-200 dark:border-slate-700 pb-2">
                <div>
                    <h3 class="text-xs font-black uppercase tracking-wide text-slate-800 dark:text-white">Afinidades Vocacionales</h3>
                    <p class="text-[10.5px] text-slate-500">Distribución de perfiles y áreas de afinidad</p>
                </div>
            </div>
            <div class="h-56 relative">
                <canvas id="chartSituacionalMacroareas"></canvas>
            </div>
        </div>
    </div>

    {{-- Diagnóstico Situacional: Preguntas y Respuestas Clave --}}
    <div class="ri-card p-5 space-y-3">
        <div class="flex items-center justify-between border-b border-slate-200 dark:border-slate-700 pb-2">
            <div>
                <h3 class="text-xs font-black uppercase tracking-wide text-slate-800 dark:text-white">Diagnóstico Situacional: Preguntas Clave</h3>
                <p class="text-[11px] text-slate-500">Síntesis automatizada de indicadores académicos del alcance seleccionado.</p>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            @foreach($preguntas as $p)
                @php
                    $colorBadge = match($p['estado'] ?? 'info') {
                        'success' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                        'warning' => 'bg-amber-50 text-amber-700 border-amber-200',
                        'danger'  => 'bg-rose-50 text-rose-700 border-rose-200',
                        default   => 'bg-blue-50 text-blue-700 border-blue-200',
                    };
                @endphp
                <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 flex items-start gap-3">
                    <span class="size-7 rounded-lg border flex items-center justify-center shrink-0 mt-0.5 {{ $colorBadge }}">
                        <i class="fas fa-check text-xs"></i>
                    </span>
                    <div class="space-y-1">
                        <h4 class="text-xs font-extrabold text-slate-900 dark:text-white">{{ $p['pregunta'] ?? '' }}</h4>
                        <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">{{ $p['respuesta'] ?? '' }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
    @if($puedeCambiarModo)
            </div>
        </div>
    @endif
</div>

@php
    $ejesChartSit = array_map(
        static fn ($e) => ['label' => $acortarEjeSit($e['codigo_eje'], $e['nombre_eje']), 'valor' => (float) ($e['promedio'] ?? 0)],
        $desempenoEjes
    );
    $macroChartSit = array_map(
        static fn ($m) => [
            'label' => (string) ($m['nombre'] ?? ''),
            'valor' => (int) ($m['total_estudiantes'] ?? 0),
            'color' => (string) ($m['color'] ?? '#0f766e'),
        ],
        $macroareas
    );
    $fortChartSit = array_map(
        static fn ($f) => ['label' => (string) ($f->clave_reactivo ?? ''), 'acierto' => round((float) ($f->tasa_exito_pct ?? 0), 1), 'error' => round((float) ($f->tasa_error_pct ?? 0), 1)],
        $fortalezas
    );
    $debilesChartSit = array_map(
        static fn ($d) => ['label' => (string) ($d->clave_reactivo ?? ''), 'acierto' => round((float) ($d->tasa_exito_pct ?? 0), 1), 'error' => round((float) ($d->tasa_error_pct ?? 0), 1)],
        $areasDebiles
    );
    $chartsSituacionalJson = json_encode(
        [
            'ejes'              => $ejesChartSit,
            'macro'             => $macroChartSit,
            'fortalezas'        => $fortChartSit,
            'debiles'           => $debilesChartSit,
            'compSubsistemas'   => [
                'a' => $compSubs['sub_a'] ?? null,
                'b' => $compSubs['sub_b'] ?? null,
            ],
            'compPlanteles'     => [
                'a' => $compPlant['plantel_a'] ?? null,
                'b' => $compPlant['plantel_b'] ?? null,
            ],
        ],
        JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    ) ?: '{}';
@endphp

<script type="application/json" id="riSituacionalChartsData">{!! $chartsSituacionalJson !!}</script>
<script src="{{ asset('js/modulos/estado-situacional.js') }}?v={{ filemtime(public_path('js/modulos/estado-situacional.js')) }}"></script>
