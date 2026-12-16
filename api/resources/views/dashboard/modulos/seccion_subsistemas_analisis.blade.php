@php
    $resumenSub = $analiticaConsolidada['resumen'] ?? null;
    $subsistemasSub = $analiticaConsolidada['subsistemas'] ?? collect();
    $ejesSub = $analiticaConsolidada['ejes'] ?? collect();
    $ejePrincipal = $ejesSub->first()?->nombre_eje ?? 'Evaluación General';

    // SPEC-023: Calcular eje con mayor demanda real por cada subsistema cruzando vistas CQRS
    $ejePorSubsistema = [];
    try {
        $ejesPlantel = \Illuminate\Support\Facades\DB::table('vw_estado_situacional_ejes_plantel as ep')
            ->join('vw_reporte_participacion_plantel as pp', 'pp.clave_plantel', '=', 'ep.clave_plantel')
            ->select('pp.codigo_subsistema', 'ep.nombre_eje', 'ep.codigo_eje', 'ep.total_examenes', 'ep.examenes_finalizados')
            ->get();
        $agrupado = [];
        foreach ($ejesPlantel as $ep) {
            $codSub = strtoupper(trim((string) ($ep->codigo_subsistema ?? '')));
            $nomEje = trim((string) ($ep->nombre_eje ?? $ep->codigo_eje ?? ''));
            $cnt = (int) ($ep->total_examenes ?? $ep->examenes_finalizados ?? 0);
            if ($codSub !== '' && $nomEje !== '') {
                $agrupado[$codSub][$nomEje] = ($agrupado[$codSub][$nomEje] ?? 0) + $cnt;
            }
        }
        foreach ($agrupado as $codSub => $mapaEjes) {
            arsort($mapaEjes);
            $ejePorSubsistema[$codSub] = (string) array_key_first($mapaEjes);
        }
    } catch (\Throwable) {
        $ejePorSubsistema = [];
    }
@endphp

<div class="space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="ri-section-title text-lg sm:text-xl">Análisis Comparativo por Subsistema Educativo</h2>
            <p class="ri-help">Indicadores reales de planteles activos, sustentantes inscritos y desempeño promedio por red educativa.</p>
        </div>
        <div class="flex items-center gap-2 shrink-0 flex-wrap">
            <span class="ri-badge ri-badge-primary">{{ count($subsistemasSub) }} subsistemas</span>
            <span class="ri-badge ri-badge-muted">Promedio general: {{ number_format((float) ($resumenSub->promedio_general_examenes ?? 0), 1) }} / 100</span>
            <a href="{{ route('dashboard.exportar', ['modulo' => 'subsistemas', 'formato' => 'xlsx']) }}" target="_blank" title="Exportar análisis de subsistemas en Excel (.xlsx)" aria-label="Exportar análisis de subsistemas en Excel" class="inline-flex items-center justify-center w-9 h-9 rounded-xl border border-emerald-300 dark:border-emerald-700 text-emerald-700 dark:text-emerald-300 hover:bg-emerald-50 dark:hover:bg-emerald-950/40 transition">
                <x-ui.heroicon name="arrow-down-tray" class="w-4 h-4" />
            </a>
            <a href="{{ route('dashboard.exportar', ['modulo' => 'subsistemas', 'formato' => 'pdf']) }}" target="_blank" title="Exportar análisis de subsistemas en PDF" aria-label="Exportar análisis de subsistemas en PDF" class="inline-flex items-center justify-center w-9 h-9 rounded-xl border border-rose-300 dark:border-rose-700 text-rose-700 dark:text-rose-300 hover:bg-rose-50 dark:hover:bg-rose-950/40 transition">
                <x-ui.heroicon name="eye" class="w-4 h-4" />
            </a>
        </div>
    </div>

    <div class="ri-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="ri-table">
                <thead>
                    <tr>
                        <th>Subsistema</th>
                        <th class="text-center">Planteles</th>
                        <th class="text-center">Alumnos</th>
                        <th class="text-center">Promedio</th>
                        <th>Eje con Mayor Demanda</th>
                        <th class="text-center">Exámenes Evaluados</th>
                    </tr>
                </thead>
                <tbody data-ri-autolist="gridSubsistemas" data-ri-empty="Sin registros de subsistemas disponibles en este periodo.">
                    @foreach($subsistemasSub as $sub)
                        @php
                            $inscritos = max(1, (int) ($sub->alumnos_inscritos ?? 0));
                            $fin = (int) ($sub->examenes_finalizados ?? 0);
                            $avance = min(100, round(($fin / $inscritos) * 100, 1));
                        @endphp
                        <tr>
                            <td>
                                <span class="font-bold text-slate-900 dark:text-slate-100 block">{{ $sub->codigo_subsistema }}</span>
                                <span class="text-xs text-slate-500 dark:text-slate-400">{{ $sub->nombre_subsistema }}</span>
                            </td>
                            <td class="text-center font-semibold text-slate-800 dark:text-slate-100">{{ (int) ($sub->planteles_activos ?? 0) }}</td>
                            <td class="text-center font-mono font-bold text-slate-800 dark:text-slate-100">{{ number_format((int) ($sub->alumnos_inscritos ?? 0)) }}</td>
                            <td class="text-center font-mono font-bold ri-text-accent">{{ number_format((float) ($sub->promedio_calificacion ?? 0), 1) }}</td>
                            <td><span class="ri-badge ri-badge-primary">{{ $ejePorSubsistema[strtoupper(trim((string) ($sub->codigo_subsistema ?? '')))] ?? $ejePrincipal }}</span></td>
                            <td class="text-center font-bold ri-text-accent">{{ $fin }} ({{ $avance }}%)</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @include('partials.ri-datagrid-footer', ['gridId' => 'gridSubsistemas', 'etiqueta' => 'subsistemas'])
    </div>
</div>
