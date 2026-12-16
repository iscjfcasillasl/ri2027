{{-- Reporte Pedagógico Diferenciado — Análisis Curricular por Eje, Subsistema y Asignatura (PLA-140) --}}
@php
    $rp = $reportePedagogico ?? [];
    $resumenRp = $rp['resumen'] ?? [];
    $porEjeRp = $rp['por_eje'] ?? [];
    $porSubRp = $rp['por_subsistema'] ?? [];
    $porAsigRp = $rp['por_asignatura'] ?? [];
    $topAciertosRp = $rp['top_aciertos'] ?? [];

    $mapaCortoRp = [
        'BIO' => 'Biología',
        'MATEMATICAS' => 'Ciencias Exactas',
        'ADM' => 'Economía y Admin.',
        'FIS' => 'Física',
        'MAT' => 'Matemáticas',
        'QUI' => 'Química',
    ];
    $acortarEjeRp = static fn (string $cod, string $nom): string => $mapaCortoRp[strtoupper(trim($cod))] ?? $nom;
@endphp

<div class="space-y-5" id="moduloReportePedagogico">
    <!-- Encabezado minimalista -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-3 border-b border-slate-200 dark:border-slate-700">
        <div>
            <h2 class="text-base sm:text-lg font-black uppercase tracking-wide text-slate-800 dark:text-white">Reporte Pedagógico</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400">Síntesis curricular por eje temático, subsistema, brechas por asignatura y orientaciones académicas.</p>
        </div>
        <div class="flex items-center gap-1.5 flex-wrap">
            <a href="{{ url('/dashboard/exportar/reporte-pedagogico?formato=xlsx') }}" target="_blank" title="Exportar Reporte Pedagógico en Excel (.xlsx)" aria-label="Exportar Reporte Pedagógico en Excel" class="inline-flex items-center justify-center w-9 h-9 rounded-xl border border-emerald-300 dark:border-emerald-700 text-emerald-700 dark:text-emerald-300 hover:bg-emerald-50 dark:hover:bg-emerald-950/40 transition">
                <x-ui.heroicon name="arrow-down-tray" class="w-4 h-4" />
            </a>
            <a href="{{ url('/dashboard/exportar/reporte-pedagogico?formato=pdf') }}" target="_blank" title="Exportar Oficio PDF del Reporte Pedagógico" aria-label="Exportar Oficio PDF del Reporte Pedagógico" class="inline-flex items-center justify-center w-9 h-9 rounded-xl border border-rose-300 dark:border-rose-700 text-rose-700 dark:text-rose-300 hover:bg-rose-50 dark:hover:bg-rose-950/40 transition">
                <x-ui.heroicon name="eye" class="w-4 h-4" />
            </a>
        </div>
    </div>

    <!-- KPIs Pedagógicos Consolidados -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="ri-stat-card">
            <span class="ri-stat-label">Estudiantes Reales</span>
            <span class="ri-stat-value">{{ number_format((int) ($resumenRp['alumnos_reales'] ?? 0)) }}</span>
            <span class="ri-help">Excluyendo registros de prueba</span>
        </div>
        <div class="ri-stat-card">
            <span class="ri-stat-label">Exámenes Finalizados</span>
            <span class="ri-stat-value text-teal-600">{{ number_format((int) ($resumenRp['examenes_finalizados'] ?? 0)) }}</span>
            <span class="ri-help">Evaluaciones acreditadas</span>
        </div>
        <div class="ri-stat-card">
            <span class="ri-stat-label">Aprovechamiento Medio</span>
            <span class="ri-stat-value">{{ number_format((float) ($resumenRp['promedio_general'] ?? 0), 1) }} pts</span>
            <span class="ri-help">Escala 0 a 100 puntos</span>
        </div>
        <div class="ri-stat-card">
            <span class="ri-stat-label">Escuelas Activas</span>
            <span class="ri-stat-value">{{ number_format((int) ($resumenRp['planteles_activos'] ?? 0)) }}</span>
            <span class="ri-help">Bachilleratos participantes</span>
        </div>
    </div>

    <!-- Gráficas Pedagógicas: Desempeño por Eje y Comparativa por Subsistema -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div class="ri-card p-5 space-y-3">
            <div class="flex items-center justify-between border-b border-slate-200 dark:border-slate-700 pb-2">
                <h3 class="text-xs font-black uppercase tracking-wide text-slate-800 dark:text-white">Aprovechamiento por Eje Temático</h3>
                <span class="text-[10.5px] font-semibold text-slate-500">Promedio (0 – 100 pts)</span>
            </div>
            <div class="h-64 relative">
                <canvas id="chartPedagogicoEjes"></canvas>
            </div>
        </div>

        <div class="ri-card p-5 space-y-3">
            <div class="flex items-center justify-between border-b border-slate-200 dark:border-slate-700 pb-2">
                <h3 class="text-xs font-black uppercase tracking-wide text-slate-800 dark:text-white">Comparativa por Subsistema</h3>
                <span class="text-[10.5px] font-semibold text-slate-500">Desempeño por subsistema</span>
            </div>
            <div class="h-64 relative">
                <canvas id="chartPedagogicoSubsistemas"></canvas>
            </div>
        </div>
    </div>

    <!-- Tabla de Brechas y Recomendaciones Curriculares por Asignatura -->
    <div class="ri-card p-5 space-y-3">
        <div class="border-b border-slate-200 dark:border-slate-700 pb-2">
            <h3 class="text-xs font-black uppercase tracking-wide text-slate-800 dark:text-white">Diagnóstico Curricular y Orientaciones por Asignatura</h3>
            <p class="text-[11px] text-slate-500 dark:text-slate-400">Consolidado de dominio promedio, tasa de acierto y acción pedagógica recomendada.</p>
        </div>
        <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-700">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 dark:bg-slate-800/80 border-b border-slate-200 dark:border-slate-700 text-[11px] uppercase tracking-wider text-slate-600 dark:text-slate-300">
                    <tr>
                        <th class="p-3">Eje</th>
                        <th class="p-3">Asignatura</th>
                        <th class="p-3 text-center">Aplicaciones</th>
                        <th class="p-3 text-center">Tasa de Acierto</th>
                        <th class="p-3 text-center">Tasa de Error</th>
                        <th class="p-3">Orientación Pedagógica</th>
                    </tr>
                </thead>
                <tbody data-ri-autolist="gridReportePedagogico" data-ri-empty="Sin aplicaciones suficientes para emitir diagnóstico por asignatura." class="divide-y divide-slate-200 dark:divide-slate-700">
                    @foreach($porAsigRp as $asig)
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40 transition">
                            <td class="p-3 font-bold text-slate-700 dark:text-slate-200">
                                {{ $acortarEjeRp($asig['codigo_eje'], $asig['nombre_eje']) }}
                            </td>
                            <td class="p-3 font-semibold text-slate-900 dark:text-white">{{ $asig['nombre_asignatura'] }}</td>
                            <td class="p-3 text-center font-mono">{{ number_format($asig['aplicaciones']) }}</td>
                            <td class="p-3 text-center font-mono font-bold text-emerald-700 dark:text-emerald-400">{{ number_format($asig['promedio_acierto_pct'], 1) }}%</td>
                            <td class="p-3 text-center font-mono font-bold {{ $asig['promedio_error_pct'] >= 60 ? 'text-rose-600' : 'text-amber-600' }}">{{ number_format($asig['promedio_error_pct'], 1) }}%</td>
                            <td class="p-3 text-slate-600 dark:text-slate-300 leading-snug">{{ $asig['recomendacion'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @include('partials.ri-datagrid-footer', ['gridId' => 'gridReportePedagogico', 'etiqueta' => 'asignaturas'])
    </div>

    <!-- Top Fortalezas (Reactivos con Mayor Tasa de Acierto) -->
    @if(!empty($topAciertosRp))
        <div class="ri-card p-5 space-y-3">
            <div class="border-b border-slate-200 dark:border-slate-700 pb-2">
                <h3 class="text-xs font-black uppercase tracking-wide text-emerald-700 dark:text-emerald-400">Principales Fortalezas Académicas (Mayor Acierto)</h3>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                @foreach($topAciertosRp as $fort)
                    <div class="p-3.5 rounded-xl bg-emerald-50/50 dark:bg-emerald-950/20 border border-emerald-200 dark:border-emerald-800 space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-mono text-[11px] font-bold text-emerald-800 dark:text-emerald-300">{{ $fort['clave_reactivo'] }}</span>
                            <span class="px-2 py-0.5 rounded-full bg-emerald-600 text-white text-[10px] font-black">{{ number_format($fort['tasa_exito_pct'], 1) }}% acierto</span>
                        </div>
                        <div class="text-xs font-bold text-slate-800 dark:text-white">{{ $acortarEjeRp($fort['codigo_eje'], $fort['nombre_eje']) }} · {{ $fort['nombre_asignatura'] }}</div>
                        <p class="text-[11px] text-slate-600 dark:text-slate-300 line-clamp-2">{{ strip_tags($fort['planteamiento']) }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>

@php
    $ejesChartRp = array_map(
        static fn ($e) => ['nombre' => $acortarEjeRp($e['codigo_eje'], $e['nombre_eje']), 'promedio' => $e['promedio']],
        $porEjeRp
    );
    $subsChartRp = array_map(
        static fn ($s) => ['nombre' => $s['codigo_subsistema'] ?: $s['nombre_subsistema'], 'promedio' => $s['promedio'], 'alumnos' => $s['alumnos_inscritos']],
        $porSubRp
    );
@endphp

<script type="application/json" id="reportePedagogicoChartsData">@json(['ejes' => $ejesChartRp, 'subs' => $subsChartRp])</script>
<script src="{{ asset('js/modulos/reporte-pedagogico.js') }}?v={{ file_exists(public_path('js/modulos/reporte-pedagogico.js')) ? filemtime(public_path('js/modulos/reporte-pedagogico.js')) : '1' }}" defer></script>
