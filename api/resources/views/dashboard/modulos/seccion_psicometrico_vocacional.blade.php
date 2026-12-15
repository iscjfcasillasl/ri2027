<div class="seccion-psicometrico-vocacional space-y-5" id="moduloPsicometricoVocacional">
    @php
        $rbacPsi = app(\App\Services\Rbac\RbacAutorizacionService::class);
        $srvPsi = app(\App\Services\ResultadosInstitucionalesService::class);
        $rolEfectivoPsi = $user ? $rbacPsi->obtenerRolEfectivo($user) : '';
        $esDirectorEms = in_array($rolEfectivoPsi, ['DIR_EMS', 'DIR_PLANT', 'COORD_EMS', 'COORD_PLANT', 'DOC_ORIENT', 'DOC_EMS'], true);

        $evaluacionesRaw = is_array($evaluaciones ?? null) ? $evaluaciones : iterator_to_array($evaluaciones ?? []);
        $evaluacionesLista = array_map(function ($item) use ($srvPsi) {
            $e = (array) $item;
            if (! isset($e['macro_area_preferida']) || ! isset($e['area_primaria_nombre']) || str_contains((string) ($e['area_primaria_nombre'] ?? ''), '_')) {
                $tipoUpper = strtoupper((string) ($e['codigo_tipo'] ?? $e['codigo_tipo_evaluacion'] ?? ''));
                $esIqLocal = in_array($tipoUpper, ['IQ', 'IQ_LOGICO'], true);
                $areaCod = strtoupper(trim((string) ($e['codigo_area_primaria'] ?? '')));
                $e['es_iq'] = $esIqLocal;
                $e['tipo_clave'] = $esIqLocal ? 'IQ' : 'RIASEC';
                $e['tipo_etiqueta'] = $esIqLocal ? 'Resolución Práctica' : 'Orientación Vocacional';
                $e['area_primaria_nombre'] = match (true) {
                    str_contains($areaCod, 'INVESTIGATIVO') || str_starts_with($areaCod, 'I_') => 'Investigativo / Científico',
                    str_contains($areaCod, 'REALISTA') || str_starts_with($areaCod, 'R_')      => 'Realista / Práctico-Operativo',
                    str_contains($areaCod, 'EMPRENDEDOR') || str_starts_with($areaCod, 'E_')   => 'Emprendedor / Liderazgo-Gestión',
                    str_contains($areaCod, 'CONVENCIONAL') || str_starts_with($areaCod, 'C_')  => 'Convencional / Metódico-Organización',
                    str_contains($areaCod, 'SOCIAL') || str_starts_with($areaCod, 'S_')        => 'Social / Humanístico-Asistencial',
                    str_contains($areaCod, 'ARTISTICO') || str_starts_with($areaCod, 'A_')     => 'Artístico / Expresivo-Creativo',
                    default => 'Perfil Vocacional Integral',
                };
                $e['macro_area_preferida'] = match (true) {
                    str_contains($areaCod, 'INVESTIGATIVO') || str_starts_with($areaCod, 'I_') => 'Ciencias Exactas, Físico-Matemáticas y TIC',
                    str_contains($areaCod, 'REALISTA') || str_starts_with($areaCod, 'R_')      => 'Ingenierías Industriales, Agropecuarias y Procesos',
                    str_contains($areaCod, 'EMPRENDEDOR') || str_starts_with($areaCod, 'E_')   => 'Gestión Empresarial, Negocios y Liderazgo',
                    str_contains($areaCod, 'CONVENCIONAL') || str_starts_with($areaCod, 'C_')  => 'Finanzas, Contabilidad y Ciencia de Datos',
                    str_contains($areaCod, 'SOCIAL') || str_starts_with($areaCod, 'S_')        => 'Ciencias Sociales, Salud y Educación',
                    str_contains($areaCod, 'ARTISTICO') || str_starts_with($areaCod, 'A_')     => 'Arquitectura, Diseño y Medios Digitales',
                    default => $esIqLocal ? 'Razonamiento Lógico y Resolución STEM' : 'Formación Científica y Tecnológica General',
                };
                $rawP = (float) ($e['puntaje_obtenido'] ?? $e['coeficiente_intelectual'] ?? 0);
                $pctE = (float) ($e['percentil_estimado'] ?? $e['percentil'] ?? 0);
                $e['ci_normalizado'] = $esIqLocal
                    ? ($rawP <= 0 ? ($pctE > 0 ? (int) round(85 + (($pctE / 100) * 45)) : null) : ($rawP <= 35 ? (int) round(85 + (min(1, $rawP / 15) * 45)) : (int) round($rawP)))
                    : null;
                $e['nivel_resolucion'] = match (true) {
                    !$esIqLocal || $e['ci_normalizado'] === null => '',
                    $e['ci_normalizado'] >= 115 => 'Sobresaliente (115+)',
                    $e['ci_normalizado'] >= 105 => 'Superior (105 - 114)',
                    $e['ci_normalizado'] >= 90  => 'Promedio esperado (90 - 104)',
                    default                     => 'En desarrollo (< 90)',
                };
                $e['siglas_subsistema'] = trim((string) ($e['siglas_subsistema'] ?? $e['codigo_subsistema'] ?? 'Sin subsistema')) ?: 'Sin subsistema';
                $e['genero_etiqueta'] = trim((string) ($e['genero_etiqueta'] ?? 'Sin especificar')) ?: 'Sin especificar';
            }
            return $e;
        }, $evaluacionesRaw);

        $analiticaPsi = $srvPsi->construirAnaliticaPsicometricaVocacional($evaluacionesLista);
        $totalEvaluaciones = (int) ($analiticaPsi['kpis']['total'] ?? count($evaluacionesLista));
        $totalIq = (int) ($analiticaPsi['kpis']['total_iq'] ?? 0);
        $totalVoc = (int) ($analiticaPsi['kpis']['total_vocacional'] ?? 0);
        $promedioCi = $analiticaPsi['kpis']['promedio_ci'] ?? null;

        $registrosChartCompact = array_map(static function (array $e): array {
            return [
                'tipo'          => (string) ($e['tipo_clave'] ?? 'RIASEC'),
                'subsistema'    => (string) ($e['siglas_subsistema'] ?? 'Sin subsistema'),
                'genero'        => (string) ($e['genero_etiqueta'] ?? 'Sin especificar'),
                'plantel'       => (string) ($e['clave_plantel'] ?? ''),
                'plantel_label' => (string) ($e['nombre_plantel'] ?? 'Plantel EMS'),
                'area'          => (string) ($e['area_primaria_nombre'] ?? 'Perfil Vocacional Integral'),
                'macro'         => (string) ($e['macro_area_preferida'] ?? ''),
                'ci'            => $e['ci_normalizado'] ?? null,
                'nivel_ci'      => (string) ($e['nivel_resolucion'] ?? ''),
            ];
        }, $evaluacionesLista);

        $psiJson = json_encode([
            'registros' => $registrosChartCompact,
            'inicial'   => $analiticaPsi,
        ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?: '{}';
    @endphp

    <!-- Encabezado compacto -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div class="min-w-0 flex-1">
            <span class="ri-section-kicker">Psicometría y Orientación Vocacional de Nivel Medio Superior</span>
            <h2 class="ri-section-title text-lg sm:text-xl">
                @if($esDirectorEms)
                    Analítica Vocacional y Resolución Práctica de Mis Alumnos
                @else
                    Analítica Vocacional EMS: Fortalezas, Preferencias de Estudio y Segmentación
                @endif
            </h2>
            <p class="ri-help">Descubre en qué macroáreas concentran mayor fortaleza vocacional las y los estudiantes, qué prefieren estudiar y su desempeño comparativo por subsistema y género.</p>
        </div>
        <div class="flex items-center gap-2 shrink-0 flex-wrap">
            <span class="ri-badge ri-badge-muted">{{ $esDirectorEms ? 'Plantel: ' . ($user?->clave_plantel_asignada ?? 'EMS') : 'Panorama Estatal EMS' }}</span>
            <span class="ri-badge ri-badge-primary" id="badgePsiTotalFiltered">{{ $totalEvaluaciones }} baterías aplicadas</span>
            <a href="{{ route('dashboard.exportar', ['modulo' => 'psicometrico-vocacional', 'formato' => 'pdf']) }}" target="_blank" class="ri-btn ri-btn-outline text-xs px-3 py-1.5">
                <i class="fas fa-file-pdf text-rose-600 mr-1"></i> Oficio PDF
            </a>
            <a href="{{ route('dashboard.exportar', ['modulo' => 'psicometrico-vocacional', 'formato' => 'xlsx']) }}" target="_blank" class="ri-btn ri-btn-outline text-xs px-3 py-1.5">
                <i class="fas fa-file-excel text-emerald-600 mr-1"></i> Excel
            </a>
        </div>
    </div>

    <!-- KPIs Dinámicos (máximo 3) -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <div class="ri-stat-card">
            <span class="ri-stat-label">Resolución Práctica</span>
            <span class="ri-stat-value" id="kpiPsiValorIq">{{ $totalIq }}</span>
            <span class="ri-help">Evaluaciones de razonamiento lógico</span>
        </div>
        <div class="ri-stat-card">
            <span class="ri-stat-label">Perfiles Vocacionales</span>
            <span class="ri-stat-value" id="kpiPsiValorVoc">{{ $totalVoc }}</span>
            <span class="ri-help">Áreas de interés y carreras preferidas</span>
        </div>
        <div class="ri-stat-card">
            <span class="ri-stat-label">Resolución Práctica Estimada</span>
            <span class="ri-stat-value" id="kpiPsiValorCi">{{ $promedioCi !== null ? '~' . $promedioCi : '—' }}</span>
            <span class="ri-help">{{ $promedioCi !== null ? 'Escala estandarizada promedio' : 'Sin registros evaluados aún' }}</span>
        </div>
    </div>

    <!-- Barra de Filtros Multidimensionales -->
    <div class="ri-card p-4 space-y-3">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h3 class="text-xs font-black uppercase tracking-wider text-slate-700 dark:text-slate-200 flex items-center gap-2">
                    <i class="fas fa-sliders-h text-teal-600 dark:text-amber-400"></i>
                    <span>Filtros de Segmentación Vocacional (Gráficas + Interpretación + Padrón)</span>
                </h3>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">Combina subsistema, género, plantel o área de interés para analizar exactamente qué prefiere estudiar cada grupo.</p>
            </div>
            <button type="button" id="btnLimpiarFiltrosPsi" class="ri-btn ri-btn-outline text-xs px-3 py-1.5 cursor-pointer shrink-0">
                <i class="fas fa-rotate-left mr-1"></i> Limpiar Filtros
            </button>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-2.5 text-xs">
            <div>
                <label for="filtroTipoTest" class="ri-label block font-semibold mb-1">Tipo de Batería</label>
                <select id="filtroTipoTest" class="ri-select w-full text-xs">
                    <option value="">Todas las evaluaciones</option>
                    <option value="RIASEC">Solo Orientación Vocacional</option>
                    <option value="IQ">Solo Resolución Práctica</option>
                </select>
            </div>
            <div>
                <label for="filtroSubsistemaPsi" class="ri-label block font-semibold mb-1">Subsistema EMS</label>
                <select id="filtroSubsistemaPsi" class="ri-select w-full text-xs">
                    <option value="">Todos los subsistemas</option>
                    @foreach($analiticaPsi['filtros']['subsistemas'] ?? [] as $subOpt)
                        <option value="{{ $subOpt }}">{{ $subOpt }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="filtroGeneroPsi" class="ri-label block font-semibold mb-1">Género</label>
                <select id="filtroGeneroPsi" class="ri-select w-full text-xs">
                    <option value="">Todos los géneros</option>
                    @foreach($analiticaPsi['filtros']['generos'] ?? [] as $genOpt)
                        <option value="{{ $genOpt }}">{{ $genOpt }}</option>
                    @endforeach
                </select>
            </div>
            @if(!$esDirectorEms)
                <div>
                    <label for="filtroPlantelPsi" class="ri-label block font-semibold mb-1">Plantel EMS</label>
                    <select id="filtroPlantelPsi" class="ri-select w-full text-xs">
                        <option value="">Todos los planteles</option>
                        @foreach($analiticaPsi['filtros']['planteles'] ?? [] as $clvPl => $nomPl)
                            <option value="{{ $clvPl }}">{{ $nomPl }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div>
                <label for="filtroMacroAreaPsi" class="ri-label block font-semibold mb-1">Área / Preferencia de Estudio</label>
                <select id="filtroMacroAreaPsi" class="ri-select w-full text-xs">
                    <option value="">Todas las áreas vocacionales</option>
                    @foreach($analiticaPsi['filtros']['macro_areas'] ?? [] as $maOpt)
                        <option value="{{ $maOpt }}">{{ $maOpt }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="filtroBusquedaPsi" class="ri-label block font-semibold mb-1">Buscar Alumno / Folio</label>
                <input type="text" id="filtroBusquedaPsi" placeholder="Nombre, folio o afinidad..." class="ri-input w-full text-xs">
            </div>
        </div>
    </div>

    <!-- Panel de Interpretación Vocacional EMS -->
    <div id="panelInterpretacionVocacionalPsi" class="ri-card p-5 border-l-4 border-l-teal-600 dark:border-l-amber-400 space-y-3">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <span class="text-[10px] font-black uppercase tracking-wider text-teal-700 dark:text-amber-400">Lectura Automática de Resultados EMS</span>
                <h3 class="text-sm sm:text-base font-black text-slate-900 dark:text-white">¿Dónde está la mayor fortaleza vocacional y qué prefieren estudiar?</h3>
            </div>
            <span class="ri-badge ri-badge-accent text-[11px]" id="badgeMuestraInterpretacionPsi">{{ $totalEvaluaciones }} registros analizados</span>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
            <div class="ri-card-flat p-3.5 space-y-1">
                <span class="font-extrabold text-teal-800 dark:text-teal-300 flex items-center gap-1.5">
                    <i class="fas fa-compass"></i> Preferencia de Estudio Dominante
                </span>
                <p id="interpPrefDominante" class="text-slate-600 dark:text-slate-300 leading-relaxed">
                    {{ $analiticaPsi['interpretacion']['preferencia_dominante'] ?? 'Sin datos vocacionales.' }}
                </p>
            </div>
            <div class="ri-card-flat p-3.5 space-y-1">
                <span class="font-extrabold text-sky-800 dark:text-sky-300 flex items-center gap-1.5">
                    <i class="fas fa-school"></i> Tendencia por Subsistema y Género
                </span>
                <p id="interpSubsistemaGenero" class="text-slate-600 dark:text-slate-300 leading-relaxed">
                    {{ $analiticaPsi['interpretacion']['fortaleza_subsistema'] ?? 'Sin datos agrupados.' }}
                </p>
            </div>
            <div class="ri-card-flat p-3.5 space-y-1">
                <span class="font-extrabold text-amber-800 dark:text-amber-300 flex items-center gap-1.5">
                    <i class="fas fa-brain"></i> Capacidad de Resolución Práctica
                </span>
                <p id="interpCapacidadLogica" class="text-slate-600 dark:text-slate-300 leading-relaxed">
                    {{ $analiticaPsi['interpretacion']['capacidad_resolucion'] ?? 'Sin datos lógicos.' }}
                </p>
            </div>
        </div>
    </div>

    <!-- Gráficas Analíticas Interactivas (Chart.js · CSP-Safe · Dark Mode) -->
    @if($totalEvaluaciones > 0)
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <div class="ri-card p-4 space-y-2">
                <div class="flex items-center justify-between">
                    <h3 class="text-xs font-black uppercase tracking-wider text-slate-800 dark:text-slate-100">
                        ¿Qué Prefieren Estudiar? (Macroáreas Vocacionales)
                    </h3>
                    <span class="text-[10px] font-semibold text-slate-500 dark:text-slate-400">Perfiles vocacionales</span>
                </div>
                <div class="relative h-64">
                    <canvas id="chartPsiPreferenciasEstudio" aria-label="Gráfica de áreas vocacionales preferidas"></canvas>
                </div>
            </div>

            <div class="ri-card p-4 space-y-2">
                <div class="flex items-center justify-between">
                    <h3 class="text-xs font-black uppercase tracking-wider text-slate-800 dark:text-slate-100">
                        Comparativa por Subsistema EMS
                    </h3>
                    <span class="text-[10px] font-semibold text-slate-500 dark:text-slate-400">Vocacional vs Resolución Práctica</span>
                </div>
                <div class="relative h-64">
                    <canvas id="chartPsiSubsistemas" aria-label="Gráfica comparativa por subsistema"></canvas>
                </div>
            </div>

            <div class="ri-card p-4 space-y-2">
                <div class="flex items-center justify-between">
                    <h3 class="text-xs font-black uppercase tracking-wider text-slate-800 dark:text-slate-100">
                        Distribución por Género
                    </h3>
                    <span class="text-[10px] font-semibold text-slate-500 dark:text-slate-400">Participación evaluada</span>
                </div>
                <div class="relative h-64">
                    <canvas id="chartPsiGenero" aria-label="Gráfica de distribución por género"></canvas>
                </div>
            </div>

            <div class="ri-card p-4 space-y-2">
                <div class="flex items-center justify-between">
                    <h3 class="text-xs font-black uppercase tracking-wider text-slate-800 dark:text-slate-100">
                        Niveles de Resolución Práctica
                    </h3>
                    <span class="text-[10px] font-semibold text-slate-500 dark:text-slate-400">Distribución de puntajes</span>
                </div>
                <div class="relative h-64">
                    <canvas id="chartPsiNivelesResolucion" aria-label="Gráfica de niveles de resolución práctica"></canvas>
                </div>
            </div>
        </div>
    @endif

    <!-- Tabla de evaluaciones -->
    <div class="ri-card overflow-hidden">
        <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-200 dark:border-slate-700">
            <h3 class="ri-section-title text-sm">Registro Individual de Resolución Práctica y Perfil Vocacional</h3>
            <span class="text-[11px] text-slate-500 dark:text-slate-400" id="lblConteoTablaPsi">{{ $totalEvaluaciones }} registros disponibles</span>
        </div>

        @if($totalEvaluaciones === 0)
            <div class="ri-empty">
                <i class="fas fa-circle-info text-2xl"></i>
                <h4 class="ri-empty-title text-sm">Sin evaluaciones psicométricas registradas</h4>
                <p class="ri-help">Los alumnos de este plantel no han completado sus baterías psicométricas o vocacionales.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="ri-table" id="tablaEvaluacionesIq">
                    <thead>
                        <tr>
                            <th>Folio / Fecha</th>
                            <th>Alumno Sustentante</th>
                            <th>Subsistema · Género</th>
                            <th>Tipo de Evaluación</th>
                            <th class="text-center">Resultado / Perfil</th>
                            <th>Diagnóstico / Nivel</th>
                            <th>Sectores Vocacionales de Afinidad</th>
                        </tr>
                    </thead>
                    <tbody data-ri-autolist="gridPsicometrico" data-ri-empty="Sin evaluaciones psicométricas que coincidan con los filtros seleccionados.">
                        @foreach($evaluacionesLista as $ev)
                            @php
                                $esIq = ! empty($ev['es_iq']);
                                $ciCalculado = $ev['ci_normalizado'] ?? null;
                                $folioEv = $ev['folio_evaluacion_psi'] ?? $ev['folio_evaluacion'] ?? 'Sin folio';
                                $fechaEv = $ev['fecha_finalizacion'] ?? $ev['fecha_aplicacion'] ?? $ev['fecha_inicio'] ?? null;
                                $diagnosticoEv = $ev['perfil_resultante'] ?? $ev['nivel_inteligencia'] ?? $ev['descripcion_resultado'] ?? ($esIq ? 'Resolución práctica completada' : 'Perfil de Preferencias Vocacionales');
                                $percentilEv = $ev['percentil_estimado'] ?? $ev['percentil'] ?? null;
                                $areaLegible = (string) ($ev['area_primaria_nombre'] ?? 'Perfil Vocacional Integral');
                                $macroPreferida = (string) ($ev['macro_area_preferida'] ?? '');
                                $subSiglas = (string) ($ev['siglas_subsistema'] ?? 'Sin subsistema');
                                $genEtiqueta = (string) ($ev['genero_etiqueta'] ?? 'Sin especificar');
                                $clavePlantelEv = (string) ($ev['clave_plantel'] ?? '');
                                $nombrePlantelEv = (string) ($ev['nombre_plantel'] ?? 'Plantel EMS');
                                $carreras = is_array($ev['sectores_afines'] ?? null) ? $ev['sectores_afines'] : [];
                                $textoBusq = strtolower(implode(' ', [
                                    $folioEv,
                                    $ev['nombre_alumno'] ?? $ev['nombre_completo'] ?? '',
                                    $ev['curp_alumno'] ?? '',
                                    $nombrePlantelEv,
                                    $subSiglas,
                                    $genEtiqueta,
                                    $areaLegible,
                                    $macroPreferida,
                                    $diagnosticoEv,
                                    implode(' ', $carreras),
                                ]));
                            @endphp
                            <tr class="row-tipo-{{ $esIq ? 'IQ' : 'RIASEC' }}"
                                data-psi-tipo="{{ $esIq ? 'IQ' : 'RIASEC' }}"
                                data-psi-subsistema="{{ $subSiglas }}"
                                data-psi-genero="{{ $genEtiqueta }}"
                                data-psi-plantel="{{ $clavePlantelEv }}"
                                data-psi-plantel-label="{{ $nombrePlantelEv }}"
                                data-psi-area="{{ $areaLegible }}"
                                data-psi-macro="{{ $macroPreferida }}"
                                data-psi-ci="{{ $ciCalculado ?? '' }}"
                                data-psi-nivel-ci="{{ $ev['nivel_resolucion'] ?? '' }}"
                                data-psi-search="{{ $textoBusq }}">
                                <td>
                                    <div class="font-mono font-bold ri-text-accent">
                                        {{ $folioEv }}
                                    </div>
                                    <span class="text-[10px] text-slate-500">
                                        {{ $fechaEv ? date('d/m/Y H:i', strtotime((string) $fechaEv)) : 'En proceso' }}
                                    </span>
                                </td>
                                <td>
                                    <div class="font-bold text-slate-800 dark:text-slate-100 leading-tight">
                                        {{ $ev['nombre_alumno'] ?? $ev['nombre_completo'] ?? 'Aspirante Evaluado' }}
                                    </div>
                                    <span class="text-[10px] text-slate-500 font-mono block">{{ $ev['curp_alumno'] ?? '' }}</span>
                                    <span class="text-[10px] text-slate-500 dark:text-slate-400">{{ $nombrePlantelEv }}</span>
                                </td>
                                <td>
                                    <div class="flex flex-col items-start gap-1">
                                        <span class="ri-badge ri-badge-muted text-[10px]">{{ $subSiglas }}</span>
                                        <span class="text-[11px] font-semibold text-slate-600 dark:text-slate-300">{{ $genEtiqueta }}</span>
                                    </div>
                                </td>
                                <td>
                                    @if($esIq)
                                        <span class="ri-badge ri-badge-accent"><i class="fas fa-brain mr-1"></i> Resolución Práctica</span>
                                    @else
                                        <span class="ri-badge ri-badge-primary"><i class="fas fa-compass mr-1"></i> Orientación Vocacional</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    @if($esIq)
                                        <span class="ri-badge ri-badge-gold">{{ $ciCalculado !== null ? 'Índice ~' . $ciCalculado : 'Sin cálculo' }}</span>
                                    @else
                                        <span class="ri-badge ri-badge-muted">{{ $areaLegible }}</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="font-bold text-slate-800 dark:text-slate-100">
                                        {{ $diagnosticoEv }}
                                    </div>
                                    @if(!empty($percentilEv))
                                        <span class="text-[10px] ri-text-accent font-semibold">Percentil poblacional: P{{ round((float) $percentilEv, 1) }}</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="flex flex-wrap gap-1">
                                        @forelse($carreras as $carrera)
                                            <span class="ri-chip">{{ $carrera }}</span>
                                        @empty
                                            <span class="text-[11px] text-slate-400">Sin afinidad registrada</span>
                                        @endforelse
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @include('partials.ri-datagrid-footer', ['gridId' => 'gridPsicometrico', 'etiqueta' => 'evaluaciones'])
        @endif
    </div>
</div>
<script type="application/json" id="riPsicometricoData">{!! $psiJson !!}</script>
<script src="{{ asset('js/modulos/psicometrico-vocacional.js') }}?v={{ filemtime(public_path('js/modulos/psicometrico-vocacional.js')) }}"></script>
