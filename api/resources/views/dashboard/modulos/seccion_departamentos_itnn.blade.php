<div class="seccion-departamentos-itnn space-y-4">
    @php
        $rawRole = strtoupper((string) ($user?->codigo_rol ?? 'ADM'));
        $esVinculacion = in_array($rawRole, ['DPTO_VINC', 'VINCULACION'], true);
        $esPlaneacion = in_array($rawRole, ['DPTO_PLAN', 'PLANEACION'], true);
        $esDesarrolloAcad = in_array($rawRole, ['DPTO_ACAD', 'DESARROLLO_ACADEMICO'], true);
        $esSubdireccionAcad = in_array($rawRole, ['SUB_ACAD', 'SUBDIRECCION_ACADEMICA'], true);
    @endphp

    <!-- Encabezado compacto -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <span class="ri-section-kicker">Área Especializada ITNN · Sede Norte de Nayarit</span>
            <h2 class="ri-section-title text-lg sm:text-xl">{{ $metricasDepto['departamento'] ?? 'Área Administrativa y Académica del ITNN' }}</h2>
            <p class="ri-help">Indicadores de gestión operativa conforme a las facultades del perfil departamental.</p>
        </div>
    </div>

    <!-- CASO 1: DEPARTAMENTO DE VINCULACIÓN -->
    @if($esVinculacion || in_array($modulo, ['cobertura-ems', 'planteles'], true))
        <div class="space-y-3">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="ri-stat-card">
                    <span class="ri-stat-label">Directorio EMS Activo</span>
                    <span class="ri-stat-value">{{ number_format((int) ($metricasDepto['planteles_cobertura'] ?? 0)) }}</span>
                    <span class="ri-help">Planteles registrados en catálogo oficial</span>
                </div>
                <div class="ri-stat-card">
                    <span class="ri-stat-label">Planteles Participantes</span>
                    <span class="ri-stat-value">{{ number_format((int) ($metricasDepto['planteles_activos'] ?? 0)) }}</span>
                    <span class="ri-help">Con participación activa en Convocatoria 2027</span>
                </div>
                <div class="ri-stat-card">
                    <span class="ri-stat-label">Subsistemas Vinculados</span>
                    <span class="ri-stat-value">{{ (int) ($metricasDepto['total_subsistemas'] ?? count($metricasDepto['subsistemas'] ?? [])) }}</span>
                    <span class="ri-help">Subsistemas EMS activos en base de datos</span>
                </div>
            </div>

            <div class="ri-card p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h3 class="ri-section-title text-sm">Enlaces Directivos Acreditados</h3>
                    <p class="ri-help">{{ (int) ($metricasDepto['directores_enlace'] ?? 0) }} autoridades EMS vinculadas formalmente a sus planteles.</p>
                </div>
                <span class="ri-badge ri-badge-accent shrink-0">Datos en Tiempo Real</span>
            </div>
        </div>
    @endif

    <!-- CASO 2: DEPARTAMENTO DE PLANEACIÓN -->
    @if($esPlaneacion || in_array($modulo, ['metricas-planeacion', 'conversion', 'subsistemas', 'participacion'], true))
        @php
            $subsistemasDesglose = $metricasDepto['desglose_subsistemas'] ?? [];
        @endphp
        <div class="space-y-3">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="ri-stat-card">
                    <span class="ri-stat-label">Tasa de Conversión</span>
                    <span class="ri-stat-value">{{ $metricasDepto['tasa_conversion'] ?? '0%' }}</span>
                    <span class="ri-help">Inscripciones que finalizaron evaluación</span>
                </div>
                <div class="ri-stat-card">
                    <span class="ri-stat-label">Cobertura de Orientación STEM</span>
                    <span class="ri-stat-value">{{ $metricasDepto['retencion_vocacional'] ?? '0%' }}</span>
                    <span class="ri-help">Evaluaciones lógicas y vocacionales concluidas</span>
                </div>
                <div class="ri-stat-card">
                    <span class="ri-stat-label">Sustentantes Reales</span>
                    <span class="ri-stat-value">{{ number_format((int) ($metricasDepto['total_preregistros'] ?? 0)) }}</span>
                    <span class="ri-help">Inscripciones activas (excluyendo Entorno de Práctica)</span>
                </div>
            </div>

            <div class="ri-card p-4">
                <h3 class="ri-section-title text-sm mb-3">Distribución Real de Sustentantes por Subsistema Educativo</h3>
                <div class="space-y-2.5">
                    @forelse($subsistemasDesglose as $subItem)
                        <div>
                            <div class="flex justify-between text-xs font-bold mb-1">
                                <span>{{ $subItem['codigo'] }} — {{ $subItem['nombre'] }} ({{ $subItem['planteles'] }} planteles)</span>
                                <span class="ri-text-accent">{{ $subItem['porcentaje'] }}% ({{ $subItem['alumnos'] }} alumnos · Prom. {{ $subItem['promedio'] }})</span>
                            </div>
                            <div class="w-full bg-slate-100 dark:bg-slate-800 h-2 rounded-full overflow-hidden">
                                @php $pctSubDepto = (float) ($subItem['porcentaje'] ?? 0); @endphp
                                <div class="bg-[var(--ri-accent)] h-2 rounded-full" style="width: {{ $pctSubDepto > 0 ? min(100, $pctSubDepto) : 0 }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-slate-500 dark:text-slate-400">Aún no existen inscripciones oficiales registradas por subsistema.</p>
                    @endforelse
                </div>
            </div>
        </div>
    @endif

    <!-- CASO 3: REACTIVOS CRÍTICOS Y MAYOR TASA DE ACIERTO (PLA-140) -->
    @if($esDesarrolloAcad || $modulo === 'reactivos-criticos')
        <div class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="ri-stat-card">
                    <span class="ri-stat-label">Reactivos Aprobados</span>
                    <span class="ri-stat-value">{{ number_format((int) ($metricasDepto['reactivos_totales'] ?? 0)) }}</span>
                    <span class="ri-help">Banco STEM validado y activo</span>
                </div>
                <div class="ri-stat-card">
                    <span class="ri-stat-label">Reactivos Críticos (≥ 75% Error)</span>
                    <span class="ri-stat-value text-[var(--ri-danger)]">{{ number_format((int) ($metricasDepto['reactivos_criticos'] ?? 0)) }}</span>
                    <span class="ri-help">Requieren revisión psicométrica</span>
                </div>
                <div class="ri-stat-card">
                    <span class="ri-stat-label">Top Mayor Acierto</span>
                    <span class="ri-stat-value text-emerald-600 dark:text-emerald-300">{{ !empty($reactivosMayorAcierto) ? number_format((float) ($reactivosMayorAcierto[0]['tasa_exito_pct'] ?? 0), 1) . '%' : '0.0%' }}</span>
                    <span class="ri-help">Tasa más alta de dominio estudiantil</span>
                </div>
            </div>

            <!-- NAVEGACIÓN POR PESTAÑAS NAV-TAB v2.1 ACOPLADAS (PLA-144 / PLA-145) -->
            <div id="reactivosNavTabsContenedor" class="w-full">
                <ul class="bs-nav-tabs" role="tablist" aria-label="Análisis Psicométrico de Reactivos">
                    <li class="bs-tab-item shrink-0">
                        <button type="button" role="tab" id="tabReactivosBtn_criticos" aria-selected="true"
                                aria-controls="panelReactivosTab_criticos" data-reactivos-tab="criticos"
                                class="reactivos-nav-tab bs-tab bs-tab-active is-active">
                            <span class="size-4 text-rose-600 dark:text-rose-300">@include('partials.heroicons.exclamation-triangle', ['solid' => false])</span>
                            <span>1. Reactivos Críticos (Mayor Error)</span>
                            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-black bg-rose-100 text-rose-700 dark:bg-rose-950 dark:text-rose-300">{{ count($reactivosCriticos ?? []) }}</span>
                        </button>
                    </li>
                    <li class="bs-tab-item shrink-0">
                        <button type="button" role="tab" id="tabReactivosBtn_acierto" aria-selected="false"
                                aria-controls="panelReactivosTab_acierto" data-reactivos-tab="acierto"
                                class="reactivos-nav-tab bs-tab bs-tab-inactive">
                            <span class="size-4 text-emerald-600 dark:text-emerald-300">@include('partials.heroicons.check-badge', ['solid' => false])</span>
                            <span>2. Mayor Tasa de Acierto (Fortalezas)</span>
                            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300">{{ count($reactivosMayorAcierto ?? []) }}</span>
                        </button>
                    </li>
                </ul>

                <div class="bs-tab-panel-wrapper relative z-0">

                    <!-- PANEL TAB 1: REACTIVOS CRÍTICOS (MAYOR TASA DE ERROR) -->
                    <div id="panelReactivosTab_criticos" data-reactivos-panel="criticos" role="tabpanel" aria-labelledby="tabReactivosBtn_criticos" class="space-y-4">
                        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 pb-3 border-b border-slate-200 dark:border-slate-700">
                            <div>
                                <h3 class="text-sm font-black uppercase tracking-wide text-slate-800 dark:text-white">Reactivos críticos (Mayor tasa de error)</h3>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400">Calibración psicométrica de reactivos con mayor dificultad o error en evaluaciones.</p>
                            </div>
                            <div class="flex items-center gap-2 flex-wrap">
                                <button type="button" id="btnExportarCriticosCsv" class="ri-btn ri-btn-outline text-xs px-3 py-1.5 flex items-center gap-1.5 cursor-pointer">
                                    <i class="fas fa-file-csv text-emerald-600 dark:text-emerald-300"></i>
                                    <span>Exportar CSV</span>
                                </button>
                                <button type="button" id="btnImprimirCriticos" class="ri-btn ri-btn-outline text-xs px-3 py-1.5 flex items-center gap-1.5 cursor-pointer">
                                    <i class="fas fa-print"></i>
                                    <span>Imprimir</span>
                                </button>
                            </div>
                        </div>

                        <!-- Barra de Filtros Dinámicos -->
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 bg-[var(--ri-surface-muted)] p-3 rounded-xl border border-[var(--ri-border-subtle)]">
                            <div>
                                <label for="filtroUmbralError" class="block text-[11px] font-bold text-slate-600 dark:text-slate-400 mb-1">
                                    Umbral de Error Mínimo:
                                </label>
                                <select id="filtroUmbralError" class="ri-select w-full text-xs py-1.5 px-2.5 font-bold">
                                    <option value="75" selected>≥ 75% Error (Crítico)</option>
                                    <option value="50">≥ 50% Error (Alta)</option>
                                    <option value="25">≥ 25% Error (Media)</option>
                                    <option value="0">Todos los Reactivos</option>
                                </select>
                            </div>
                            <div>
                                <label for="filtroEjeCriticos" class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">
                                    Eje Temático:
                                </label>
                                <select id="filtroEjeCriticos" class="ri-select w-full text-xs py-1.5 px-2.5 font-bold">
                                    <option value="">Todos los ejes</option>
                                    <option value="MAT">Matemáticas</option>
                                    <option value="FIS">Física</option>
                                    <option value="QUI">Química</option>
                                    <option value="BIO">Biología</option>
                                    <option value="ADM">Economía y Admin.</option>
                                </select>
                            </div>
                            <div>
                                <label for="busquedaReactivoCritico" class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">
                                    Búsqueda Rápida:
                                </label>
                                <input type="text" id="busquedaReactivoCritico" maxlength="80" placeholder="Buscar por clave o concepto..." class="ri-input w-full text-xs py-1.5 px-2.5">
                            </div>
                        </div>

                        <!-- Tabla de Resultados Psicométricos -->
                        <div class="overflow-x-auto rounded-xl border border-[var(--ri-border-subtle)]">
                            <table class="w-full text-left text-xs" id="tablaReactivosCriticos">
                                <thead class="bg-slate-100 dark:bg-slate-900/80 font-black text-slate-700 dark:text-slate-300 uppercase tracking-wider text-[10.5px]">
                                    <tr>
                                        <th scope="col" class="p-3">Clave / Asignatura</th>
                                        <th scope="col" class="p-3">Eje Temático</th>
                                        <th scope="col" class="p-3 text-center">Aplicaciones</th>
                                        <th scope="col" class="p-3 text-center">Aciertos / Fallas</th>
                                        <th scope="col" class="p-3 text-center">Tasa de Error</th>
                                        <th scope="col" class="p-3 text-center">Dificultad (p)</th>
                                        <th scope="col" class="p-3 text-center">Diagnóstico</th>
                                        <th scope="col" class="p-3 text-center">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody data-ri-autolist="gridCriticos" data-ri-search="busquedaReactivoCritico" data-ri-empty="No se detectaron reactivos críticos con el umbral especificado." class="divide-y divide-[var(--ri-border-subtle)]" id="cuerpoTablaCriticos">
                                    @foreach($reactivosCriticos ?? [] as $rc)
                                        <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition fila-reactivo-critico"
                                            data-error="{{ $rc['tasa_error_pct'] }}"
                                            data-eje="{{ strtoupper($rc['codigo_eje']) }}"
                                            data-clave="{{ strtolower($rc['clave_reactivo']) }}"
                                            data-asignatura="{{ strtolower($rc['nombre_asignatura']) }}">
                                            <td class="p-3 font-semibold">
                                                <div class="font-mono font-bold text-teal-800 dark:text-teal-300">{{ $rc['clave_reactivo'] }}</div>
                                                <div class="text-[11px] text-slate-500">{{ $rc['nombre_asignatura'] }}</div>
                                            </td>
                                            <td class="p-3">
                                                <span class="ri-badge ri-badge-outline text-[11px] font-bold">{{ $rc['nombre_eje'] }}</span>
                                                <div class="text-[10px] text-slate-400 mt-0.5">{{ $rc['codigo_subsistema_autor'] }} · {{ $rc['nombre_plantel_autor'] }}</div>
                                            </td>
                                            <td class="p-3 text-center font-bold font-mono">{{ $rc['total_aplicaciones'] }}</td>
                                            <td class="p-3 text-center">
                                                <span class="text-emerald-600 dark:text-emerald-300 font-bold font-mono">{{ $rc['total_aciertos'] }}</span> /
                                                <span class="text-red-600 dark:text-rose-300 font-bold font-mono">{{ $rc['total_errores'] }}</span>
                                            </td>
                                            <td class="p-3 text-center">
                                                <div class="flex items-center justify-center gap-1.5">
                                                    <span class="font-black text-xs font-mono {{ $rc['tasa_error_pct'] >= 75 ? 'text-red-600 dark:text-rose-300' : 'text-amber-600 dark:text-amber-300' }}">
                                                        {{ $rc['tasa_error_pct'] }}%
                                                    </span>
                                                </div>
                                                <div class="w-16 mx-auto bg-slate-200 dark:bg-slate-700 h-1.5 rounded-full overflow-hidden mt-1">
                                                    <div class="h-1.5 rounded-full {{ $rc['tasa_error_pct'] >= 75 ? 'bg-red-500' : 'bg-amber-500' }}" style="width: {{ min(100, $rc['tasa_error_pct']) }}%"></div>
                                                </div>
                                            </td>
                                            <td class="p-3 text-center font-mono font-bold">{{ $rc['indice_dificultad'] }}</td>
                                            <td class="p-3 text-center">
                                                @if($rc['tasa_error_pct'] >= 75)
                                                    <span class="ri-badge ri-badge-danger text-[10.5px]">Crítico (Revisar)</span>
                                                @elseif($rc['tasa_error_pct'] >= 50)
                                                    <span class="ri-badge ri-badge-warning text-[10.5px]">Dificultad Alta</span>
                                                @else
                                                    <span class="ri-badge ri-badge-primary text-[10.5px]">Aceptable</span>
                                                @endif
                                            </td>
                                            <td class="p-3 text-center">
                                                <button
                                                    type="button"
                                                    data-ficha-reactivo='@json($rc)'
                                                    class="js-ver-ficha-pedagogica px-2.5 py-1 rounded-lg text-xs font-bold bg-teal-50 dark:bg-teal-950/60 text-teal-700 dark:text-teal-300 hover:bg-teal-100 dark:hover:bg-teal-900 border border-teal-200 dark:border-teal-800 transition cursor-pointer"
                                                >
                                                    <i class="fas fa-eye text-[10px]"></i> Ver Ficha
                                                </button>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        @include('partials.ri-datagrid-footer', ['gridId' => 'gridCriticos', 'etiqueta' => 'reactivos'])
                    </div>

                    <!-- PANEL TAB 2: REACTIVOS CON MAYOR TASA DE ACIERTO (FORTALEZAS ACADÉMICAS · PAGINACIÓN OBLIGATORIA) -->
                    <div id="panelReactivosTab_acierto" data-reactivos-panel="acierto" role="tabpanel" aria-labelledby="tabReactivosBtn_acierto" class="hidden space-y-4">
                        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-2 pb-3 border-b border-slate-200 dark:border-slate-700">
                            <div>
                                <h3 class="text-sm font-black uppercase tracking-wide text-emerald-700 dark:text-emerald-400">Reactivos con mayor tasa de acierto (Fortalezas)</h3>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400">Ítems con mayor índice de respuesta correcta en las evaluaciones aplicadas.</p>
                            </div>
                            <span class="ri-badge ri-badge-accent text-[11px]">{{ count($reactivosMayorAcierto ?? []) }} reactivos destacados</span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 bg-[var(--ri-surface-muted)] p-3 rounded-xl border border-[var(--ri-border-subtle)]">
                            <div>
                                <label for="filtroEjeAcierto" class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">Filtrar por Eje Temático:</label>
                                <select id="filtroEjeAcierto" class="ri-select w-full text-xs py-1.5 px-2.5 font-bold">
                                    <option value="">Todos los ejes</option>
                                    <option value="MAT">Matemáticas</option>
                                    <option value="FIS">Física</option>
                                    <option value="QUI">Química</option>
                                    <option value="BIO">Biología</option>
                                    <option value="ADM">Economía y Admin.</option>
                                </select>
                            </div>
                            <div>
                                <label for="busquedaReactivoAcierto" class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">Búsqueda Rápida:</label>
                                <input type="text" id="busquedaReactivoAcierto" maxlength="80" placeholder="Buscar por clave, asignatura o texto..." class="ri-input w-full text-xs py-1.5 px-2.5">
                            </div>
                        </div>

                        <div class="overflow-x-auto rounded-xl border border-[var(--ri-border-subtle)]">
                            <table class="w-full text-left text-xs" id="tablaReactivosMayorAcierto">
                                <thead class="bg-slate-100 dark:bg-slate-900/80 font-black text-slate-700 dark:text-slate-300 uppercase tracking-wider text-[10.5px]">
                                    <tr>
                                        <th scope="col" class="p-3">Clave / Asignatura</th>
                                        <th scope="col" class="p-3">Eje</th>
                                        <th scope="col" class="p-3">Planteamiento</th>
                                        <th scope="col" class="p-3 text-center">Aplicaciones</th>
                                        <th scope="col" class="p-3 text-center">Aciertos</th>
                                        <th scope="col" class="p-3 text-center">Tasa de Acierto</th>
                                    </tr>
                                </thead>
                                <tbody data-ri-autolist="gridMayorAcierto" data-ri-search="busquedaReactivoAcierto" data-ri-empty="Aún no existen aplicaciones evaluadas para calcular tasas de acierto." class="divide-y divide-[var(--ri-border-subtle)]" id="cuerpoTablaMayorAcierto">
                                    @foreach($reactivosMayorAcierto ?? [] as $ra)
                                        <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition fila-reactivo-acierto"
                                            data-eje="{{ strtoupper((string) ($ra['codigo_eje'] ?? '')) }}">
                                            <td class="p-3 font-semibold">
                                                <div class="font-mono font-bold text-emerald-700 dark:text-emerald-400">{{ $ra['clave_reactivo'] }}</div>
                                                <div class="text-[11px] text-slate-500">{{ $ra['nombre_asignatura'] }}</div>
                                            </td>
                                            <td class="p-3">
                                                <span class="ri-badge ri-badge-outline text-[11px] font-bold">{{ $ra['nombre_eje'] }}</span>
                                            </td>
                                            <td class="p-3 max-w-md text-slate-700 dark:text-slate-200">
                                                <span class="line-clamp-2">{{ strip_tags($ra['planteamiento'] ?: 'Sin planteamiento') }}</span>
                                            </td>
                                            <td class="p-3 text-center font-mono">{{ number_format((int) $ra['total_aplicaciones']) }}</td>
                                            <td class="p-3 text-center font-mono font-bold text-emerald-700 dark:text-emerald-400">{{ number_format((int) $ra['total_aciertos']) }}</td>
                                            <td class="p-3 text-center">
                                                <div class="inline-flex items-center gap-2">
                                                    <div class="w-16 h-2 rounded-full bg-slate-200 dark:bg-slate-700 overflow-hidden">
                                                        <div class="h-full bg-emerald-600 rounded-full" style="width: {{ min(100, (float) $ra['tasa_exito_pct']) }}%"></div>
                                                    </div>
                                                    <span class="font-mono font-black text-emerald-700 dark:text-emerald-400">{{ number_format((float) $ra['tasa_exito_pct'], 1) }}%</span>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        @include('partials.ri-datagrid-footer', ['gridId' => 'gridMayorAcierto', 'etiqueta' => 'reactivos destacados'])
                    </div>
                </div>
            </div>

            <!-- Modal / Ficha de Justificación Pedagógica (Encabezado minimalista) -->
            <div id="modalFichaPedagogica" class="hidden fixed inset-0 z-50 overflow-y-auto bg-slate-900/70 backdrop-blur-xs flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="tituloModalFichaPedagogica">
                <div class="ri-modal-shell w-full max-w-2xl max-h-[92vh] overflow-hidden flex flex-col">
                    <div class="ri-modal-header">
                        <div>
                            <h3 id="tituloModalFichaPedagogica" class="ri-modal-title">Ficha pedagógica del reactivo</h3>
                            <p class="ri-modal-subtitle">Detalle psicométrico y solución oficial.</p>
                        </div>
                        <button type="button" onclick="cerrarFichaPedagogica()" aria-label="Cerrar" class="ri-modal-close">
                            <i class="fas fa-times text-xs"></i>
                        </button>
                    </div>
                    <div class="p-6 space-y-3 text-xs overflow-y-auto flex-1">
                        <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700">
                            <span class="font-bold text-slate-600 dark:text-slate-300 block mb-1">Enunciado / Planteamiento:</span>
                            <p id="fichaPlanteamiento" class="font-semibold text-slate-800 dark:text-slate-200 leading-relaxed"></p>
                        </div>
                        <div class="p-3 rounded-xl bg-amber-50/60 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40">
                            <span class="font-bold text-amber-800 dark:text-amber-300 block mb-1">Justificación y Solución Oficial:</span>
                            <p id="fichaJustificacion" class="text-amber-950 dark:text-amber-200 leading-relaxed"></p>
                        </div>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-center">
                            <div class="p-2 rounded-lg bg-[var(--ri-surface-muted)]">
                                <span class="text-[10px] text-slate-500 dark:text-slate-400 block">Total Aplicaciones</span>
                                <span id="fichaAplicaciones" class="font-black text-sm"></span>
                            </div>
                            <div class="p-2 rounded-lg bg-[var(--ri-surface-muted)]">
                                <span class="text-[10px] text-slate-500 dark:text-slate-400 block">Tasa de Falla</span>
                                <span id="fichaTasaError" class="font-black text-sm text-red-600 dark:text-rose-300"></span>
                            </div>
                            <div class="p-2 rounded-lg bg-[var(--ri-surface-muted)]">
                                <span class="text-[10px] text-slate-500 dark:text-slate-400 block">Índice Dificultad</span>
                                <span id="fichaDificultad" class="font-black text-sm"></span>
                            </div>
                            <div class="p-2 rounded-lg bg-[var(--ri-surface-muted)]">
                                <span class="text-[10px] text-slate-500 dark:text-slate-400 block">Discriminación</span>
                                <span id="fichaDiscriminacion" class="font-black text-sm text-emerald-600 dark:text-emerald-300"></span>
                            </div>
                        </div>
                    </div>
                    <div class="ri-modal-footer">
                        <button type="button" onclick="cerrarFichaPedagogica()" class="ri-btn ri-btn-primary px-4 py-2 text-xs font-bold cursor-pointer">
                            Cerrar Ficha
                        </button>
                    </div>
                </div>
            </div>

            <script>
                function filtrarTablaReactivosCriticos() {
                    const umbral = parseFloat(document.getElementById('filtroUmbralError')?.value || '0');
                    const eje = (document.getElementById('filtroEjeCriticos')?.value || '').toUpperCase();
                    const busqueda = (document.getElementById('busquedaReactivoCritico')?.value || '').toLowerCase();
                    const filas = document.querySelectorAll('.fila-reactivo-critico');

                    filas.forEach(fila => {
                        const error = parseFloat(fila.getAttribute('data-error') || '0');
                        const ejeFila = (fila.getAttribute('data-eje') || '').toUpperCase();
                        const clave = fila.getAttribute('data-clave') || '';
                        const asig = fila.getAttribute('data-asignatura') || '';

                        const cumpleUmbral = error >= umbral;
                        const cumpleEje = !eje || ejeFila.includes(eje);
                        const cumpleBusqueda = !busqueda || clave.includes(busqueda) || asig.includes(busqueda);

                        fila.dataset.riOculto = (cumpleUmbral && cumpleEje && cumpleBusqueda) ? '0' : '1';
                    });
                    const grid = window.RetoIguana?.obtenerDataGrid?.('gridCriticos');
                    if (grid) {
                        grid.currentPage = 1;
                        grid.refresh();
                    }
                }

                function verDetallePedagogico(item) {
                    document.getElementById('fichaPlanteamiento').textContent = item.planteamiento || 'No registrado.';
                    document.getElementById('fichaJustificacion').textContent = item.justificacion || 'Sin justificación técnica disponible.';
                    document.getElementById('fichaAplicaciones').textContent = item.total_aplicaciones || '0';
                    document.getElementById('fichaTasaError').textContent = (item.tasa_error_pct || '0') + '%';
                    document.getElementById('fichaDificultad').textContent = item.indice_dificultad || '0';
                    document.getElementById('fichaDiscriminacion').textContent = (item.discriminacion_biserial !== null && item.discriminacion_biserial !== undefined) ? item.discriminacion_biserial : 'Sin cálculo';
                    document.getElementById('modalFichaPedagogica')?.classList.remove('hidden');
                }

                function cerrarFichaPedagogica() {
                    document.getElementById('modalFichaPedagogica')?.classList.add('hidden');
                }

                function exportarReactivosCriticosCSV() {
                    let csv = 'Clave,Asignatura,Eje,PlantelAutor,Subsistema,Aplicaciones,Aciertos,Errores,TasaErrorPct,IndiceDificultad\n';
                    const filas = document.querySelectorAll('.fila-reactivo-critico');
                    filas.forEach(fila => {
                        if (fila.dataset.riOculto !== '1') {
                            const celdas = fila.querySelectorAll('td');
                            const clave = celdas[0]?.querySelector('div')?.innerText.trim() || '';
                            const asig = celdas[0]?.querySelectorAll('div')[1]?.innerText.trim() || '';
                            const eje = celdas[1]?.querySelector('span')?.innerText.trim() || '';
                            const plantel = celdas[1]?.querySelector('div')?.innerText.trim() || '';
                            const apps = celdas[2]?.innerText.trim() || '';
                            const aciertos = celdas[3]?.querySelectorAll('span')[0]?.innerText.trim() || '';
                            const errores = celdas[3]?.querySelectorAll('span')[1]?.innerText.trim() || '';
                            const tasa = fila.getAttribute('data-error') || '';
                            const dif = celdas[5]?.innerText.trim() || '';
                            csv += `"${clave}","${asig}","${eje}","${plantel}","","${apps}","${aciertos}","${errores}","${tasa}%","${dif}"\n`;
                        }
                    });
                    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
                    const url = URL.createObjectURL(blob);
                    const link = document.createElement('a');
                    link.setAttribute('href', url);
                    link.setAttribute('download', `reporte_reactivos_criticos_itnn_${Date.now()}.csv`);
                    document.body.appendChild(link);
                    link.click();
                    document.body.removeChild(link);
                }

                (function inicializarTabsYEventosReactivos() {
                    const cont = document.getElementById('reactivosNavTabsContenedor');
                    if (cont && !cont.dataset.boundTabs) {
                        cont.dataset.boundTabs = '1';
                        cont.addEventListener('click', function (ev) {
                            const tabBtn = ev.target.closest('[data-reactivos-tab]');
                            if (tabBtn) {
                                const target = tabBtn.getAttribute('data-reactivos-tab');
                                cont.querySelectorAll('[data-reactivos-tab]').forEach((b) => {
                                    const act = b.getAttribute('data-reactivos-tab') === target;
                                    b.classList.toggle('bs-tab-active', act);
                                    b.classList.toggle('is-active', act);
                                    b.classList.toggle('bs-tab-inactive', !act);
                                    b.setAttribute('aria-selected', act ? 'true' : 'false');
                                });
                                cont.querySelectorAll('[data-reactivos-panel]').forEach((p) => {
                                    p.classList.toggle('hidden', p.getAttribute('data-reactivos-panel') !== target);
                                });
                                return;
                            }
                            const fichaBtn = ev.target.closest('.js-ver-ficha-pedagogica');
                            if (fichaBtn) {
                                try {
                                    verDetallePedagogico(JSON.parse(fichaBtn.getAttribute('data-ficha-reactivo') || '{}'));
                                } catch (_) {}
                            }
                        });
                    }

                    document.getElementById('filtroUmbralError')?.addEventListener('change', filtrarTablaReactivosCriticos);
                    document.getElementById('filtroEjeCriticos')?.addEventListener('change', filtrarTablaReactivosCriticos);
                    document.getElementById('busquedaReactivoCritico')?.addEventListener('input', filtrarTablaReactivosCriticos);
                    document.getElementById('btnExportarCriticosCsv')?.addEventListener('click', exportarReactivosCriticosCSV);
                    document.getElementById('btnImprimirCriticos')?.addEventListener('click', () => window.print());

                    const selEjeAcierto = document.getElementById('filtroEjeAcierto');
                    if (selEjeAcierto) {
                        selEjeAcierto.addEventListener('change', function () {
                            const eje = String(this.value || '').toUpperCase();
                            document.querySelectorAll('.fila-reactivo-acierto').forEach((tr) => {
                                const eFila = (tr.getAttribute('data-eje') || '').toUpperCase();
                                tr.dataset.riOculto = (!eje || eFila === eje) ? '0' : '1';
                            });
                            const g = window.RetoIguana?.obtenerDataGrid?.('gridMayorAcierto');
                            if (g) { g.currentPage = 1; g.refresh(); }
                        });
                    }
                })();
            </script>
        </div>
    @endif

    <!-- CASO 4: SUBDIRECCIÓN ACADÉMICA -->
    @if($esSubdireccionAcad || in_array($modulo, ['aprobacion-resultados'], true))
        <div class="ri-card p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h3 class="ri-section-title text-sm">Supervisión y Dictamen Oficial de Resultados</h3>
                <p class="ri-help">Acta de Dictamen Fase 1: Ciencias Básicas 2027 · auditoría de reactivos y justificaciones completada.</p>
            </div>
            <span class="ri-badge ri-badge-accent shrink-0">Dictamen Autorizado</span>
        </div>
    @endif
</div>
