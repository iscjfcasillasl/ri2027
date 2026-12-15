@php
    $resumenMacro = $analiticaConsolidada['resumen'] ?? null;
    $macroAreasStats = $analiticaConsolidada['macroAreas'] ?? collect();
    $totalInscritosMacro = (int) ($resumenMacro->total_alumnos_reales ?? 0);
    $totalExamenesFin = (int) ($resumenMacro->examenes_finalizados ?? 0);
    $totalPsi = (int) ($resumenMacro->total_evaluaciones_psi ?? 0);
    $totalRondasMision = (int) ($resumenMacro->total_rondas_mision_instinto ?? 0);
    $totalMacroDistrib = max(1, (int) $macroAreasStats->sum('total_estudiantes'));
@endphp

<div class="space-y-4">
    <!-- Encabezado imparcial -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="ri-section-title text-lg sm:text-xl">Panorama de Participación y Áreas del Conocimiento</h2>
            <p class="ri-help">Distribución imparcial de intereses exploratorios entre las 15 áreas universales del conocimiento.</p>
        </div>
        <div class="flex items-center gap-2 shrink-0 flex-wrap">
            <span class="ri-badge ri-badge-accent">{{ number_format($totalInscritosMacro) }} estudiantes registrados</span>
            <span class="ri-badge ri-badge-muted">{{ count($macroAreasStats) }} áreas con actividad</span>
            <a href="{{ route('dashboard.exportar', ['modulo' => 'conversion', 'formato' => 'pdf']) }}" target="_blank" class="ri-btn ri-btn-outline text-xs px-3 py-1.5">
                <i class="fas fa-file-pdf text-rose-600 mr-1"></i> Oficio PDF
            </a>
            <a href="{{ route('dashboard.exportar', ['modulo' => 'conversion', 'formato' => 'xlsx']) }}" target="_blank" class="ri-btn ri-btn-outline text-xs px-3 py-1.5">
                <i class="fas fa-file-excel text-emerald-600 mr-1"></i> Excel
            </a>
        </div>
    </div>

    <!-- Indicadores reales sin sesgo de oferta educativa -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <div class="ri-stat-card">
            <span class="ri-stat-label">Estudiantes Participantes</span>
            <span class="ri-stat-value text-xl">{{ number_format($totalInscritosMacro) }}</span>
            <span class="ri-help">Padrón total de aspirantes en planteles EMS</span>
        </div>
        <div class="ri-stat-card">
            <span class="ri-stat-label">Exámenes Finalizados</span>
            <span class="ri-stat-value text-xl">{{ number_format($totalExamenesFin) }}</span>
            <span class="ri-help">Participación efectiva en evaluación académica</span>
        </div>
        <div class="ri-stat-card">
            <span class="ri-stat-label">Exploración Vocacional y Juego</span>
            <span class="ri-stat-value text-xl">{{ number_format($totalPsi + $totalRondasMision) }}</span>
            <span class="ri-help">{{ number_format($totalPsi) }} cuestionarios · {{ number_format($totalRondasMision) }} etapas de Misión Instinto</span>
        </div>
    </div>

    <!-- Tabla imparcial por Macro-Área Universal -->
    <div class="ri-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="ri-table">
                <thead>
                    <tr>
                        <th>Área Universal del Conocimiento</th>
                        <th>Clave</th>
                        <th class="text-center">Estudiantes Explorando</th>
                        <th class="text-center">Proporción Observada</th>
                    </tr>
                </thead>
                <tbody data-ri-autolist="gridConversion" data-ri-empty="Aún no existen perfiles de macro-áreas calculados en la convocatoria vigente.">
                    @foreach($macroAreasStats as $ma)
                        @php
                            $cant = (int) ($ma->total_estudiantes ?? 0);
                            $pct = round(($cant / $totalMacroDistrib) * 100, 1);
                        @endphp
                        <tr>
                            <td class="font-bold text-slate-900 dark:text-slate-100 whitespace-nowrap">{{ $ma->nombre_macro_area }}</td>
                            <td><span class="ri-badge ri-badge-muted font-mono">{{ $ma->clave_macro_area }}</span></td>
                            <td class="text-center font-mono font-bold ri-text-accent">{{ number_format($cant) }}</td>
                            <td class="text-center font-mono font-bold text-slate-700 dark:text-slate-200">{{ $pct }}%</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @include('partials.ri-datagrid-footer', ['gridId' => 'gridConversion', 'etiqueta' => 'áreas'])
    </div>
</div>
