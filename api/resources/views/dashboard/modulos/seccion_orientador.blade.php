{{-- PLA-119 / PLA-153: Panel del Orientador / Coach (Enfoque No Etiquetador + Privacidad n>=10) --}}
@php
    $grupo = $orientadorDatos['grupo'] ?? [
        'privacidad_protegida' => true,
        'n_muestra'            => 0,
        'distribucion'         => [],
        'macro_areas'          => [],
        'mensaje'              => 'Sin muestra grupal disponible aún.',
    ];
    $privacidadProtegida = ! empty($grupo['privacidad_protegida']);
    $perfiles = $privacidadProtegida ? [] : ($orientadorDatos['perfiles'] ?? []);
    $macroAreasGrupo = is_array($grupo['macro_areas'] ?? null) ? $grupo['macro_areas'] : [];
@endphp

<div id="moduloOrientador" class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <span class="ri-section-kicker">Acompañamiento Vocacional Dual STEM · Enfoque No Etiquetador</span>
            <h2 class="ri-section-title text-lg sm:text-xl">Panel del Orientador / Coach</h2>
            <p class="ri-help">Hipótesis conductuales de estilo resolutivo (sin CI determinista ni etiquetas rígidas). Incluye guion de entrevista y rutas técnicas complementarias.</p>
        </div>
        <div class="flex items-center gap-2 shrink-0 flex-wrap">
            <span class="ri-badge ri-badge-primary">{{ $privacidadProtegida ? 0 : count($perfiles) }} perfiles analizados</span>
            <span class="ri-badge ri-badge-accent">Umbral de Privacidad: n ≥ 10</span>
        </div>
    </div>

    <div class="ri-alert ri-alert-info">
        <i class="fas fa-comments mt-0.5 text-sky-700 dark:text-sky-300"></i>
        <p class="text-xs leading-relaxed text-slate-700 dark:text-slate-200">
            <strong>Principio Orientador:</strong> Los arquetipos conductuales reflejan preferencias momentáneas de decisión (latencia, reiteración y resiliencia tras el fallo) y sirven como detonador de conversación abierta, nunca como diagnóstico definitivo.
        </p>
    </div>

    <!-- Comparativo Grupal (Protegido por umbral n >= 10) -->
    <div class="ri-card p-5 space-y-4">
        <div class="flex items-center justify-between flex-wrap gap-2">
            <h3 class="ri-section-title text-sm">Distribución Grupal de Estilos Conductuales y Áreas Vocacionales</h3>
            <span class="ri-badge ri-badge-muted">Muestra única: {{ $grupo['n_muestra'] ?? 0 }}</span>
        </div>

        @if($privacidadProtegida)
            <div class="p-4 rounded-xl bg-amber-50 dark:bg-amber-950/50 border border-amber-200 dark:border-amber-800 text-xs text-amber-900 dark:text-amber-200 font-semibold flex items-start gap-2.5">
                <i class="fas fa-user-shield mt-0.5 text-amber-700 dark:text-amber-300"></i>
                <span>{{ $grupo['mensaje'] ?? 'Comparativa grupal e individual bloqueada hasta alcanzar n >= 10 sustentantes.' }}</span>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                @foreach($grupo['distribucion'] ?? [] as $dist)
                    <div class="ri-card-flat p-3.5 space-y-1.5 border border-slate-200 dark:border-slate-700 bg-slate-50/80 dark:bg-slate-800/70 rounded-xl">
                        <div class="flex items-center justify-between text-xs font-bold gap-2">
                            <span class="text-slate-900 dark:text-slate-100">{{ $dist['arquetipo'] }}</span>
                            <span class="font-mono text-teal-700 dark:text-teal-300 shrink-0">{{ $dist['cantidad'] ?? 0 }} ({{ $dist['porcentaje'] }}%)</span>
                        </div>
                        <div class="w-full h-2 rounded-full bg-slate-200 dark:bg-slate-700 overflow-hidden">
                            <div class="h-2 rounded-full bg-teal-600 dark:bg-teal-400 transition-all duration-300" data-ri-bar-pct="{{ min(100, (float) $dist['porcentaje']) }}"></div>
                        </div>
                    </div>
                @endforeach
            </div>

            @if(!empty($macroAreasGrupo))
                <div class="pt-3 border-t border-slate-200 dark:border-slate-700 space-y-2">
                    <p class="text-[11px] font-black uppercase tracking-wider text-slate-700 dark:text-slate-300">
                        <i class="fas fa-layer-group text-teal-600 dark:text-teal-300 mr-1"></i> Macro-Áreas Vocacionales Predominantes en la Muestra
                    </p>
                    <div class="flex flex-wrap gap-2">
                        @foreach($macroAreasGrupo as $ma)
                            <span class="ri-badge ri-badge-muted text-[11px] dark:bg-slate-800 dark:text-slate-200 dark:border-slate-700">
                                {{ $ma['macro_area'] }}: <strong class="ml-1 font-mono text-teal-700 dark:text-teal-300">{{ $ma['cantidad'] }} ({{ $ma['porcentaje'] }}%)</strong>
                            </span>
                        @endforeach
                    </div>
                </div>
            @endif
        @endif
    </div>

    <!-- Padrón Individual para Entrevista Vocacional (Suprimido si n < 10 por privacidad) -->
    @if($privacidadProtegida)
        <div class="ri-card p-5">
            <div class="flex items-start gap-3 text-xs text-slate-700 dark:text-slate-200">
                <i class="fas fa-lock text-amber-600 dark:text-amber-300 mt-0.5 text-sm"></i>
                <div>
                    <p class="font-bold text-slate-900 dark:text-white">Detalle individual protegido por umbral de privacidad (n &lt; 10)</p>
                    <p class="text-slate-600 dark:text-slate-300 mt-1">
                        Para evitar inferencias individuales en grupos pequeños, el listado nominal de entrevistas se habilita únicamente cuando existen al menos 10 perfiles completados en el ámbito consultado.
                    </p>
                </div>
            </div>
        </div>
    @else
        <div class="ri-card overflow-hidden">
            <div class="p-4 border-b border-[var(--ri-border)] flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <h3 class="ri-section-title text-sm">Perfiles Conductuales Individuales</h3>
                <input type="text" id="filtroOrientadorAlumno" maxlength="80" placeholder="Filtrar por CURP o nombre..." class="ri-input text-xs sm:w-64" />
            </div>
            <div class="overflow-x-auto">
                <table class="ri-table text-xs" id="tablaOrientadorPerfiles">
                    <thead>
                        <tr>
                            <th>Estudiante / Plantel</th>
                            <th>Área Vocacional Sugerida</th>
                            <th>Hipótesis Principal (Top-3)</th>
                            <th class="text-center">Rondas</th>
                            <th class="text-center">Confianza</th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody data-ri-autolist="gridOrientador" data-ri-search="filtroOrientadorAlumno" data-ri-empty="Aún no hay sesiones de Misión Instinto finalizadas en este ámbito.">
                        @foreach($perfiles as $pf)
                            <tr class="fila-orientador">
                                <td>
                                    <div class="font-bold text-slate-900 dark:text-slate-100">{{ $pf->nombre_completo }}</div>
                                    <div class="font-mono text-[10px] text-slate-600 dark:text-slate-300">{{ $pf->curp_alumno }} · {{ $pf->nombre_plantel ?? $pf->clave_plantel }}</div>
                                </td>
                                <td>
                                    @if(!empty($pf->nombre_macro_area_sugerida))
                                        <span class="ri-badge ri-badge-accent">{{ $pf->nombre_macro_area_sugerida }}</span>
                                    @else
                                        <span class="text-slate-500 dark:text-slate-400">En consolidación</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="flex flex-wrap gap-1">
                                        <span class="ri-badge ri-badge-primary">{{ $pf->arquetipo_1 }} ({{ $pf->prob_1 }}%)</span>
                                        <span class="ri-badge ri-badge-muted">{{ $pf->arquetipo_2 }} ({{ $pf->prob_2 }}%)</span>
                                    </div>
                                </td>
                                <td class="text-center font-mono font-bold text-slate-800 dark:text-slate-100">{{ $pf->rondas_completadas }}</td>
                                <td class="text-center">
                                    <span class="ri-badge {{ $pf->nivel_confianza === 'ALTO' ? 'ri-badge-accent' : ($pf->nivel_confianza === 'MEDIO' ? 'ri-badge-gold' : 'ri-badge-muted') }}">
                                        {{ $pf->nivel_confianza }}
                                    </span>
                                </td>
                                <td>
                                    <button type="button" data-curp-orientador="{{ $pf->curp_alumno }}" class="btn-ver-guion-orientador ri-btn ri-btn-outline text-[11px] py-1.5 px-3 cursor-pointer">
                                        <i class="fas fa-comments"></i> Guion y Fortalezas
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @include('partials.ri-datagrid-footer', ['gridId' => 'gridOrientador', 'etiqueta' => 'perfiles'])
        </div>

        <!-- Detalle Dinámico No Etiquetador -->
        <div id="panelDetalleOrientador" class="hidden ri-card p-5 space-y-3 border-2 border-[var(--ri-accent)]">
            <div class="flex items-center justify-between flex-wrap gap-2">
                <h3 class="ri-section-title text-sm" id="detalleOrientadorTitulo">Guion de Conversación y Señales</h3>
                <span class="ri-badge ri-badge-accent" id="detalleOrientadorConfianza">Confianza</span>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                <div class="ri-card-flat p-3.5 space-y-1.5 bg-slate-50 dark:bg-slate-800/70 rounded-xl border border-slate-200 dark:border-slate-700">
                    <span class="font-black uppercase text-teal-700 dark:text-teal-300">3 Fortalezas Observadas</span>
                    <ul id="detalleOrientadorFortalezas" class="list-disc list-inside space-y-1 text-slate-700 dark:text-slate-200"></ul>
                </div>
                <div class="ri-card-flat p-3.5 space-y-1.5 bg-slate-50 dark:bg-slate-800/70 rounded-xl border border-slate-200 dark:border-slate-700">
                    <span class="font-black uppercase text-amber-700 dark:text-amber-300">2 Áreas a Explorar</span>
                    <ul id="detalleOrientadorAreas" class="list-disc list-inside space-y-1 text-slate-700 dark:text-slate-200"></ul>
                </div>
            </div>
            <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700 text-xs space-y-1">
                <span class="font-black uppercase text-slate-800 dark:text-slate-100 block">Guion Sugerido de Entrevista Abierta</span>
                <p id="detalleOrientadorGuion" class="text-slate-700 dark:text-slate-200 italic"></p>
                <p id="detalleOrientadorRuta" class="text-teal-800 dark:text-teal-300 font-semibold pt-1"></p>
            </div>
        </div>
    @endif
</div>
