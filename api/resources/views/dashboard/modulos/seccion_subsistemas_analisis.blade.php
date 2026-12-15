@php
    $resumenSub = $analiticaConsolidada['resumen'] ?? null;
    $subsistemasSub = $analiticaConsolidada['subsistemas'] ?? collect();
    $ejesSub = $analiticaConsolidada['ejes'] ?? collect();
    $ejePrincipal = $ejesSub->first()?->nombre_eje ?? 'Evaluación General';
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
            <a href="{{ route('dashboard.exportar', ['modulo' => 'subsistemas', 'formato' => 'pdf']) }}" target="_blank" class="ri-btn ri-btn-outline text-xs px-3 py-1.5">
                <i class="fas fa-file-pdf text-rose-600 mr-1"></i> Oficio PDF
            </a>
            <a href="{{ route('dashboard.exportar', ['modulo' => 'subsistemas', 'formato' => 'xlsx']) }}" target="_blank" class="ri-btn ri-btn-outline text-xs px-3 py-1.5">
                <i class="fas fa-file-excel text-emerald-600 mr-1"></i> Excel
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
                            <td><span class="ri-badge ri-badge-primary">{{ $ejePrincipal }}</span></td>
                            <td class="text-center font-bold ri-text-accent">{{ $fin }} ({{ $avance }}%)</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @include('partials.ri-datagrid-footer', ['gridId' => 'gridSubsistemas', 'etiqueta' => 'subsistemas'])
    </div>
</div>
