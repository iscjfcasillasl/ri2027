@php
    $resumenPart = $analiticaConsolidada['resumen'] ?? null;
    $subsistemasPart = $analiticaConsolidada['subsistemas'] ?? collect();
    $plantelesPart = (int) ($analiticaConsolidada['plantelesTotal'] ?? ($resumenPart->total_planteles_participantes ?? 0));
    $alumnosPart = (int) ($resumenPart->total_alumnos_reales ?? 0);
    $docentesPart = (int) ($resumenPart->total_docentes_reales ?? 0);
    $examenesFinPart = (int) ($resumenPart->examenes_finalizados ?? 0);
@endphp

<div class="space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="ri-section-title text-lg sm:text-xl flex items-center gap-2.5">
                <span class="w-8 h-8 rounded-lg flex items-center justify-center bg-[var(--ri-accent-soft)] text-[var(--ri-accent)]">
                    <i class="fas fa-school text-sm" aria-hidden="true"></i>
                </span>
                <span>Cobertura Regional y Participación de Escuelas de Nivel Medio Superior</span>
                <span class="sr-only">Cobertura Regional y Participación de Planteles EMS</span>
            </h2>
            <p class="ri-help">Avance real de bachilleratos y preparatorias inscritas en la convocatoria vigente, matrícula registrada y participación académica.</p>
        </div>
        <div class="flex items-center gap-2 shrink-0 flex-wrap">
            <span class="ri-badge ri-badge-muted">{{ number_format($docentesPart) }} docentes registrados</span>
            <span class="ri-badge ri-badge-gold">{{ number_format($examenesFinPart) }} evaluaciones concluidas</span>
            <a href="{{ route('dashboard.exportar', ['modulo' => 'participacion', 'formato' => 'pdf']) }}" target="_blank" class="ri-btn ri-btn-outline text-xs px-3 py-1.5">
                <i class="fas fa-file-pdf text-rose-600 mr-1"></i> Oficio PDF
            </a>
            <a href="{{ route('dashboard.exportar', ['modulo' => 'participacion', 'formato' => 'xlsx']) }}" target="_blank" class="ri-btn ri-btn-outline text-xs px-3 py-1.5">
                <i class="fas fa-file-excel text-emerald-600 mr-1"></i> Excel
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <div class="ri-stat-card">
            <span class="ri-stat-label">Bachilleratos y Preparatorias Participantes</span>
            <span class="ri-stat-value">{{ number_format($plantelesPart) }}</span>
            <span class="ri-help">Escuelas inscritas a la convocatoria vigente</span>
        </div>
        <div class="ri-stat-card">
            <span class="ri-stat-label">Estudiantes Inscritos</span>
            <span class="ri-stat-value">{{ number_format($alumnosPart) }}</span>
            <span class="ri-help">Pre-registro y confirmación emitidos por cada escuela</span>
        </div>
        <div class="ri-stat-card">
            <span class="ri-stat-label">Subsistemas con Escuelas Inscritas</span>
            <span class="ri-stat-value">{{ count($subsistemasPart) }}</span>
            <span class="ri-help">Cobertura equitativa entre subsistemas educativos</span>
        </div>
    </div>

    <div class="ri-card overflow-hidden">
        <div class="ri-card-header flex items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <i class="fas fa-school ri-text-accent"></i>
                <span>Participación Desglosada por Subsistema Educativo (Escuelas Inscritas a la Convocatoria)</span>
            </div>
        </div>
        <div data-ri-autolist="gridParticipacionCobertura" data-ri-empty="Aún no existen escuelas inscritas en la convocatoria activa para mostrar cobertura." class="divide-y divide-slate-200 dark:divide-slate-800">
            @forelse($subsistemasPart as $sub)
                <div data-ri-item="1" class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <span class="font-bold text-slate-900 dark:text-slate-100 block">{{ $sub->nombre_subsistema ?: $sub->codigo_subsistema }}</span>
                        <p class="ri-help">{{ (int) ($sub->planteles_activos ?? 0) }} escuelas inscritas · {{ number_format((int) ($sub->alumnos_inscritos ?? 0)) }} estudiantes inscritos</p>
                    </div>
                    <span class="ri-badge ri-badge-accent shrink-0">
                        {{ number_format((int) ($sub->examenes_finalizados ?? 0)) }} exámenes evaluados
                    </span>
                </div>
            @empty
                <div data-ri-empty-row="1" class="p-6 text-center text-xs text-slate-500 dark:text-slate-400">
                    Aún no existen escuelas inscritas en la convocatoria activa para mostrar cobertura.
                </div>
            @endforelse
        </div>
        @include('partials.ri-datagrid-footer', ['gridId' => 'gridParticipacionCobertura', 'etiqueta' => 'subsistemas'])
    </div>
</div>
