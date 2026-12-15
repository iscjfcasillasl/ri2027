{{-- Módulo Oficial: Cronograma General de Hitos — Reto Iguana --}}
@php
    $ctxConv = $ctxConv ?? app(\App\Services\ConvocatoriaPublicadaService::class)->obtenerContextoOficial();
    $conv = $ctxConv['convocatoria'] ?? null;
    $fasesBd = collect($ctxConv['fases'] ?? [])->sortBy('numero_fase');
    $hitosBd = collect($ctxConv['hitos'] ?? [])->sortBy('orden');
    $casosNoPrevistos = $ctxConv['casosNoPrevistos'] ?? null;
    $faseActiva = $fasesBd->firstWhere('activa_efectiva', 1) ?? $fasesBd->firstWhere('activa', 1);
@endphp

<div class="space-y-4" id="moduloCronogramaITNN">
    <!-- Encabezado compacto -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-3 border-b border-slate-200 dark:border-slate-800">
        <div class="min-w-0 flex-1">
            <span class="ri-section-kicker">Calendario Rector Oficial · {{ $conv?->codigo_convocatoria ?? 'Convocatoria Activa' }}</span>
            <h2 class="ri-section-title text-lg sm:text-xl font-black text-slate-900 dark:text-white flex items-center gap-2">
                <i class="fas fa-calendar-days text-amber-500 dark:text-[#ffcd65]"></i>
                <span>Cronograma General de Hitos y Etapas ({{ $conv?->periodo ?? ($conv?->anio ?? date('Y')) }})</span>
            </h2>
            <p class="ri-help text-xs text-slate-500 dark:text-slate-400">
                Línea de tiempo y etapas normativas vigentes registradas exclusivamente para la convocatoria activa.
            </p>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <span class="ri-badge ri-badge-gold font-bold">
                <span class="size-2 rounded-full bg-[#ffcd65] animate-pulse mr-1"></span>
                {{ $faseActiva ? ('Fase Activa: ' . $faseActiva->nombre) : 'Calendario en Preparación' }}
            </span>
        </div>
    </div>

    <!-- Tabla dinámica de fases reales filtradas a la convocatoria activa -->
    <div class="ri-card overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
        <div class="overflow-x-auto">
            <table class="ri-table w-full text-left">
                <thead>
                    <tr class="bg-slate-50 dark:bg-slate-800/60 text-xs uppercase tracking-wider text-slate-600 dark:text-slate-300 border-b border-slate-200 dark:border-slate-700">
                        <th class="py-3 px-4 font-black">Hito / Etapa</th>
                        <th class="py-3 px-4 font-black">Fecha / Periodo</th>
                        <th class="py-3 px-4 font-black">Sede y Modalidad</th>
                        <th class="py-3 px-4 font-black">Detalle Operativo</th>
                        <th class="py-3 px-4 font-black text-center">Estado</th>
                    </tr>
                </thead>
                <tbody data-ri-autolist="gridCronograma" data-ri-empty="No hay etapas registradas en el calendario de la convocatoria activa." class="divide-y divide-slate-100 dark:divide-slate-800 text-xs">
                    @foreach($fasesBd as $fase)
                        @php $enCurso = !empty($fase->activa) || !empty($fase->activa_por_fecha); @endphp
                        <tr>
                            <td class="py-3 px-4 font-bold text-slate-900 dark:text-white whitespace-nowrap">
                                {{ (int) ($fase->numero_fase ?? 0) }}. {{ $fase->nombre }}
                            </td>
                            <td class="py-3 px-4 font-mono font-bold {{ $enCurso ? 'text-teal-700 dark:text-teal-300' : 'text-slate-600 dark:text-slate-300' }} whitespace-nowrap">
                                {{ !empty($fase->fecha_inicio) ? \Carbon\Carbon::parse($fase->fecha_inicio)->format('d/m/Y') : 'Por definir' }}
                                –
                                {{ !empty($fase->fecha_fin) ? \Carbon\Carbon::parse($fase->fecha_fin)->format('d/m/Y') : 'Por definir' }}
                            </td>
                            <td class="py-3 px-4 text-slate-600 dark:text-slate-300">
                                {{ $fase->sede ?? 'Sede Oficial' }} ({{ $fase->modalidad ?? 'Mixta' }})
                            </td>
                            <td class="py-3 px-4 text-slate-600 dark:text-slate-300">
                                {{ $fase->descripcion ?? 'Etapa oficial conforme a convocatoria vigente.' }}
                            </td>
                            <td class="py-3 px-4 text-center">
                                @if($enCurso)
                                    <span class="ri-badge ri-badge-gold font-bold">En Curso</span>
                                @elseif(!empty($fase->fecha_fin) && \Carbon\Carbon::parse($fase->fecha_fin)->isPast())
                                    <span class="ri-badge ri-badge-accent font-bold">Concluido</span>
                                @else
                                    <span class="ri-badge ri-badge-muted font-bold">Programado</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @include('partials.ri-datagrid-footer', ['gridId' => 'gridCronograma', 'etiqueta' => 'etapas'])
    </div>

    @if($hitosBd->isNotEmpty())
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3">
            @foreach($hitosBd as $hito)
                <div class="ri-card p-3.5 text-xs space-y-1">
                    <span class="font-mono font-bold text-teal-700 dark:text-teal-300 block">
                        {{ \Carbon\Carbon::parse($hito->fecha_inicio)->format('d/m/Y') }} – {{ \Carbon\Carbon::parse($hito->fecha_fin)->format('d/m/Y') }}
                    </span>
                    <strong class="block text-slate-900 dark:text-white">{{ $hito->titulo }}</strong>
                    <p class="text-slate-600 dark:text-slate-300 leading-snug">{{ $hito->descripcion }}</p>
                </div>
            @endforeach
        </div>
    @endif

    @if(!empty($casosNoPrevistos?->contenido_texto))
        <div class="p-4 rounded-xl bg-amber-50 dark:bg-amber-950/30 border border-amber-300 dark:border-amber-800 text-xs text-amber-950 dark:text-amber-100 leading-relaxed">
            <strong class="uppercase tracking-wider block mb-0.5 text-amber-900 dark:text-[#ffcd65]">
                <i class="fas fa-gavel mr-1"></i> {{ $casosNoPrevistos->titulo_seccion ?? 'Casos No Previstos' }}
            </strong>
            <span>{{ $casosNoPrevistos->contenido_texto }}</span>
        </div>
    @endif
</div>
