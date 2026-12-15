@php
    $convocatoriasCat = DB::table('vw_convocatorias_catalogo')->orderByDesc('anio')->get();
    $convocatoriaActivaSistema = $convocatoriasCat->firstWhere('activo', 1) ?? $convocatoriasCat->first();
    $codigoConvSeleccionada = strtoupper(trim((string) request()->query('codigo_convocatoria', $convocatoriaActivaSistema?->codigo_convocatoria ?? 'CONV2027')));
    $convocatoriaVigente = $convocatoriasCat->firstWhere('codigo_convocatoria', $codigoConvSeleccionada) ?? $convocatoriaActivaSistema;
    $codigoConvEfectiva = (string) ($convocatoriaVigente?->codigo_convocatoria ?? 'CONV2027');
    $esCerradaActual = (int) ($convocatoriaVigente?->es_cerrada ?? 0) === 1;
    $tabConvInicial = in_array((string) request()->query('conv_tab', 'parametros'), ['parametros', 'fases', 'planteles', 'bases'], true)
        ? (string) request()->query('conv_tab', 'parametros')
        : 'parametros';

    $fasesLista = DB::table('vw_fases_convocatoria')
        ->where('codigo_convocatoria', $codigoConvEfectiva)
        ->orderBy('numero_fase', 'asc')
        ->get();

    $plantelesInscritosConv = collect();
    try {
        $plantelesInscritosConv = DB::table('vw_convocatoria_planteles_participantes as cpp')
            ->join('vw_planteles_busqueda_completa as pl', 'pl.clave_plantel', '=', 'cpp.clave_plantel')
            ->where('cpp.codigo_convocatoria', $codigoConvEfectiva)
            ->select([
                'cpp.clave_plantel',
                'pl.nombre as nombre_plantel',
                'pl.siglas_subsistema',
                'pl.municipio',
                'cpp.codigo_estado',
                'cpp.fecha_registro',
            ])
            ->orderBy('pl.nombre')
            ->limit(200)
            ->get();
    } catch (\Throwable) {
        $plantelesInscritosConv = collect();
    }

    $usuarioFases = $user ?? (auth('web')->user() ?? auth('api')->user());
    $rbacFases = app(\App\Services\Rbac\RbacAutorizacionService::class);
    $rolFases = $usuarioFases ? $rbacFases->obtenerRolEfectivo($usuarioFases) : strtoupper((string) ($rol ?? ''));
    $esAdminFases = ($usuarioFases && $rbacFases->esUsuarioRealSuperAdmin($usuarioFases))
        || in_array($rolFases, ['SUPER_ADMIN', 'ADM', 'DIR_ITNN', 'SUB_ACAD'], true);
    $esSandboxFases = app(\App\Services\SandboxGuardService::class)->esSandboxActivo(request(), $usuarioFases);
    $puedeGenerarExamenes = $esAdminFases
        || ($esSandboxFases && in_array($rolFases, ['DIR_EMS', 'DIR_PLANT', 'COORD_EMS', 'COORD_PLANT'], true));
    $reporteGeneracion = \App\Services\GeneradorExamenesMasivoService::obtenerUltimoReporte($codigoConvEfectiva, $esSandboxFases);
    $convService = app(\App\Services\ConvocatoriaPublicadaService::class);
    $seccionesNormativas = $convService->obtenerSeccionesParaAdministracion($codigoConvEfectiva);
    $ctxConvEfectiva = $convService->obtenerContextoOficial($codigoConvEfectiva);
    $casosNoPrevistosConv = $ctxConvEfectiva['casosNoPrevistos'] ?? null;
    $cronogramaHitos = collect($ctxConvEfectiva['cronograma'] ?? [])->sortBy('orden')->values();
    $indicacionesSeccionConv = ($ctxConvEfectiva['gruposBases']['indicaciones'] ?? collect())->first();
    $indicacionesTextoActual = trim((string) ($indicacionesSeccionConv?->contenido_texto ?? ''));
    $tiposSeccionCatalogo = [
        'INDICACIONES'       => 'Indicaciones Generales y Logística',
        'CASOS_NO_PREVISTOS' => 'Casos No Previstos',
        'PROPOSITO'          => 'Propósito e Identidad',
        'BASES'              => 'Bases Generales',
        'DIRIGIDA_A'         => 'Población Convocada y Requisitos',
        'PARTICIPANTES'      => 'Requisitos de Participantes',
        'INSCRIPCION'        => 'Inscripción Institucional por Plantel EMS',
        'DISCIPLINAS'        => 'Ejes Disciplinares y Subtemas',
        'VENTANAS'           => 'Ventanas de Aplicación y Horarios',
        'METAMORFOSIS'       => 'Misión Instinto: De la Cría al Alfa',
        'FASES'              => 'Etapas Clasificatoria y Final Estatal',
        'ETAPAS'             => 'Etapas del Certamen',
        'EVALUACION'         => 'Criterios de Evaluación',
        'DESEMPATE'          => 'Criterios Jerárquicos de Desempate',
        'CONTINGENCIAS'      => 'Reprogramación por Contingencias',
        'SEGURIDAD'          => 'Integridad, Anticolusión y Evidencias',
        'PREMIOS'            => 'Premios, Medallas y Becas ITNN',
        'PREMIACION'         => 'Premios y Estímulos',
        'RECONOCIMIENTOS'    => 'Reconocimientos y Vigencia',
        'FIRMAS'             => 'Validación Oficial QR y Firmas',
        'PRIVACIDAD'         => 'Consentimiento y Protección de Datos',
        'CRONOGRAMA'         => 'Calendario Oficial de Hitos',
        'CONTACTO'           => 'Sede Anfitriona y Directorio',
        'COMITE'             => 'Comité Organizador',
    ];
@endphp

<div class="space-y-5" id="seccionFasesConvocatoria" data-spa-reload="cargarModuloAsincrono('fases-convocatoria')" data-codigo-conv-activa="{{ $codigoConvEfectiva }}" data-conv-tab="{{ $tabConvInicial }}">
    {{-- Encabezado Principal --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <span class="ri-section-kicker">{{ $esAdminFases ? 'Gobernanza de Convocatorias y Fases' : 'Cronograma Oficial · Reto Iguana' }}</span>
            <h2 class="ri-section-title text-lg sm:text-xl">
                {{ $esAdminFases ? 'Gestión Integral de Convocatorias y Calendario' : 'Cronograma Oficial y Calendario de Fases' }}
            </h2>
            <p class="ri-help">
                {{ $esAdminFases ? 'Administra convocatorias por edición anual. Al seleccionar una convocatoria, el espacio de trabajo inferior se aísla exclusivamente a esa edición.' : 'Fechas clave, etapas evaluativas y ceremonia de clausura de la Olimpiada del Conocimiento ITNN.' }}
            </p>
        </div>
        <div class="flex items-center gap-2 shrink-0 flex-wrap">
            <span class="ri-badge ri-badge-primary font-bold">{{ $codigoConvEfectiva }}</span>
            <span class="ri-badge ri-badge-accent font-bold">{{ count($fasesLista) }} fases</span>
            @if($esAdminFases)
                <button type="button" data-accion-convocatoria="nueva" class="ri-btn ri-btn-primary text-xs px-3.5 py-2 flex items-center gap-1.5 cursor-pointer shadow-sm">
                    <i class="fas fa-plus"></i>
                    <span>Nueva Convocatoria</span>
                </button>
            @endif
        </div>
    </div>

    @if($esAdminFases)
        {{-- Selector Rápido y Catálogo General con Miniaturas de Logotipo (PLA-134) --}}
        <div class="ri-card p-4 rounded-2xl border border-slate-200 dark:border-slate-800 flex flex-col md:flex-row md:items-center justify-between gap-3 bg-slate-50 dark:bg-slate-900">
            <div class="flex flex-col sm:flex-row sm:items-center gap-2.5 flex-1">
                <label for="selectorConvocatoriaActiva" class="text-xs font-black uppercase tracking-wider text-slate-700 dark:text-slate-200 whitespace-nowrap">
                    Convocatoria en Consulta / Edición:
                </label>
                <select id="selectorConvocatoriaActiva" class="ri-input text-xs font-bold max-w-md">
                    @foreach($convocatoriasCat as $cItem)
                        @php $itemCerrada = (int) ($cItem->es_cerrada ?? 0) === 1; @endphp
                        <option value="{{ $cItem->codigo_convocatoria }}" {{ $cItem->codigo_convocatoria === $codigoConvEfectiva ? 'selected' : '' }}>
                            {{ $cItem->codigo_convocatoria }} · {{ $cItem->nombre }} ({{ $cItem->anio }}) {{ !empty($cItem->activo) ? '[ACTIVA]' : ($itemCerrada ? '[CERRADA · SOLO LECTURA]' : '[EN PREPARACIÓN]') }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-center gap-2 shrink-0 flex-wrap">
                @if($convocatoriaVigente && !$convocatoriaVigente->activo && !$esCerradaActual)
                    <button type="button"
                            data-accion-convocatoria="activar"
                            data-codigo="{{ $codigoConvEfectiva }}"
                            class="ri-btn text-xs px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl cursor-pointer shadow-sm">
                        <i class="fas fa-bolt mr-1"></i> Publicar como Activa
                    </button>
                @elseif($esCerradaActual)
                    <span class="px-3 py-1.5 rounded-xl bg-slate-200 text-slate-700 dark:bg-slate-800 dark:text-slate-300 text-xs font-black">
                        <i class="fas fa-lock mr-1"></i> Cerrada (Solo Visualización)
                    </span>
                @else
                    <span class="px-3 py-1.5 rounded-xl bg-emerald-100 text-emerald-900 dark:bg-emerald-950/60 dark:text-emerald-200 border border-emerald-200 dark:border-emerald-800/70 text-xs font-black">
                        <i class="fas fa-check-circle mr-1"></i> Vigente en Portal
                    </span>
                @endif
            </div>
        </div>

        {{-- DataGrid de Convocatorias con Logotipos y Acciones Claras --}}
        <div class="ri-card overflow-hidden border border-[var(--ri-border-subtle)] rounded-2xl">
            <div class="px-4 py-3 bg-slate-50 dark:bg-slate-900 border-b border-[var(--ri-border-subtle)] flex items-center justify-between gap-2">
                <span class="text-xs font-black uppercase tracking-wider text-slate-700 dark:text-slate-200">
                    Catálogo de Convocatorias Registradas ({{ count($convocatoriasCat) }})
                </span>
                <span class="text-[11px] text-slate-500">Las ediciones concluidas solo admiten visualización histórica</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-100 dark:bg-slate-800 font-bold text-[10.5px] uppercase text-slate-600 dark:text-slate-300">
                        <tr>
                            <th class="p-3">Logo / Código</th>
                            <th class="p-3">Nombre Oficial y Sede</th>
                            <th class="p-3">Inscripción y Evento</th>
                            <th class="p-3 text-center">Estado</th>
                            <th class="p-3 text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody data-ri-autolist="gridConvocatorias" data-ri-empty="No hay convocatorias registradas." class="divide-y divide-[var(--ri-border-subtle)]">
                        @foreach($convocatoriasCat as $cItem)
                            @php
                                $logoConvPath = trim((string) ($cItem->ruta_logotipo ?? ''));
                                if ($logoConvPath === '' || (!str_starts_with($logoConvPath, 'http') && !file_exists(public_path(ltrim($logoConvPath, '/'))))) {
                                    $logoConvPath = 'images/logos/logo-reto-iguana.png';
                                }
                                $cCerrada = (int) ($cItem->es_cerrada ?? 0) === 1;
                                $esSelFila = $cItem->codigo_convocatoria === $codigoConvEfectiva;
                            @endphp
                            <tr class="{{ $esSelFila ? 'bg-teal-50/70 dark:bg-teal-950/30' : '' }}">
                                <td class="p-3">
                                    <div class="flex items-center gap-3">
                                        <img src="{{ str_starts_with($logoConvPath, 'http') ? $logoConvPath : asset(ltrim($logoConvPath, '/')) }}"
                                             alt="Logo {{ $cItem->codigo_convocatoria }}"
                                             class="w-10 h-10 object-contain rounded-xl border border-slate-200 dark:border-slate-700 bg-white p-1 shrink-0" />
                                        <div>
                                            <div class="font-mono font-black text-teal-800 dark:text-[#ffcd65]">{{ $cItem->codigo_convocatoria }}</div>
                                            <div class="text-[10.5px] text-slate-500">Año {{ $cItem->anio }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="p-3">
                                    <div class="font-bold text-slate-800 dark:text-slate-100">{{ $cItem->nombre }}</div>
                                    <div class="text-[10.5px] text-slate-500">{{ $cItem->periodo ?? '—' }} · {{ $cItem->sede_campus ?? 'ITNN' }}</div>
                                </td>
                                <td class="p-3 font-mono text-[11px] text-slate-600 dark:text-slate-300">
                                    <div>Inscr: {{ substr((string) ($cItem->fecha_inicio_inscripcion ?? ''), 0, 10) }} → {{ substr((string) ($cItem->fecha_cierre_inscripcion ?? ''), 0, 10) }}</div>
                                    <div>Final: {{ substr((string) ($cItem->fecha_evento ?? ''), 0, 10) }}</div>
                                </td>
                                <td class="p-3 text-center">
                                    @if(!empty($cItem->activo))
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-800">ACTIVA</span>
                                    @elseif($cCerrada)
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-rose-100 text-rose-800 dark:bg-rose-950 dark:text-rose-200">CERRADA</span>
                                    @else
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-200">EN PREPARACIÓN</span>
                                    @endif
                                </td>
                                <td class="p-3 text-right whitespace-nowrap space-x-1">
                                    <button type="button"
                                            data-accion-convocatoria="seleccionar-conv"
                                            data-codigo="{{ $cItem->codigo_convocatoria }}"
                                            class="ri-btn {{ $esSelFila ? 'ri-btn-primary' : 'ri-btn-secondary' }} text-[11px] px-2.5 py-1 cursor-pointer">
                                        @if($cCerrada)
                                            <i class="fas fa-eye mr-1"></i> Visualizar
                                        @else
                                            <i class="fas fa-folder-open mr-1"></i> {{ $esSelFila ? 'Seleccionada' : 'Trabajar Aquí' }}
                                        @endif
                                    </button>
                                    @if(!$cCerrada)
                                        <button type="button"
                                                data-accion-convocatoria="editar"
                                                data-conv='@json($cItem)'
                                                class="ri-btn ri-btn-outline text-[11px] px-2.5 py-1 cursor-pointer">
                                            <i class="fas fa-edit mr-1"></i> Editar Fechas / Datos
                                        </button>
                                        <button type="button"
                                                data-accion-convocatoria="editar-parametros-inline"
                                                data-codigo="{{ $cItem->codigo_convocatoria }}"
                                                class="ri-btn ri-btn-outline text-[11px] px-2.5 py-1 cursor-pointer">
                                            <i class="fas fa-pen mr-1"></i> Parámetros e Indicaciones
                                        </button>
                                        @if(empty($cItem->activo))
                                            <button type="button"
                                                    data-accion-convocatoria="activar"
                                                    data-codigo="{{ $cItem->codigo_convocatoria }}"
                                                    class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold cursor-pointer">
                                                Publicar
                                            </button>
                                        @endif
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @include('partials.ri-datagrid-footer', ['gridId' => 'gridConvocatorias', 'etiqueta' => 'convocatorias'])
        </div>
    @endif

    {{-- BANNER DE AISLAMIENTO DE CONVOCATORIA ACTIVA / SELECCIONADA (PLA-134) --}}
    @php
        $logoSel = trim((string) ($convocatoriaVigente?->ruta_logotipo ?? ''));
        if ($logoSel === '' || (!str_starts_with($logoSel, 'http') && !file_exists(public_path(ltrim($logoSel, '/'))))) {
            $logoSel = 'images/logos/logo-reto-iguana.png';
        }
    @endphp
    <div class="ri-card p-4 rounded-2xl border {{ $esCerradaActual ? 'border-rose-300 bg-rose-50/70 dark:border-rose-800 dark:bg-rose-950/30' : 'border-teal-300 bg-teal-50/50 dark:border-teal-800 dark:bg-teal-950/30' }} flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <img src="{{ str_starts_with($logoSel, 'http') ? $logoSel : asset(ltrim($logoSel, '/')) }}"
                 alt="Logo {{ $codigoConvEfectiva }}"
                 class="w-12 h-12 object-contain rounded-xl bg-white border border-slate-200 p-1 shrink-0" />
            <div>
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="text-[10px] font-black uppercase tracking-wider {{ $esCerradaActual ? 'text-rose-700 dark:text-rose-300' : 'text-teal-700 dark:text-teal-300' }}">
                        Espacio Aislado para Convocatoria Seleccionada
                    </span>
                    <span class="ri-badge {{ $esCerradaActual ? 'ri-badge-danger' : 'ri-badge-accent' }}">
                        {{ $esCerradaActual ? 'CERRADA · SOLO VISUALIZACIÓN' : (!empty($convocatoriaVigente?->activo) ? 'ACTIVA EN PORTAL' : 'EN PREPARACIÓN') }}
                    </span>
                </div>
                <h3 class="text-sm sm:text-base font-black text-slate-900 dark:text-white mt-0.5">
                    {{ $codigoConvEfectiva }} · {{ $convocatoriaVigente?->nombre ?? 'Convocatoria Oficial' }} ({{ $convocatoriaVigente?->anio ?? date('Y') }})
                </h3>
            </div>
        </div>
        @if($esAdminFases && !$esCerradaActual)
            <button type="button"
                    data-accion-convocatoria="sincronizar-fechas"
                    data-codigo="{{ $codigoConvEfectiva }}"
                    class="ri-btn ri-btn-secondary text-xs px-3.5 py-2 cursor-pointer shrink-0">
                <i class="fas fa-sync-alt mr-1"></i> Sincronizar Fases por Fechas
            </button>
        @endif
    </div>

    {{-- CONTENEDOR ACOPLADO DE NAV-TABS + CUERPO (.bs-tabs-coupled · PLA-154) --}}
    <div class="{{ $esAdminFases ? 'bs-tabs-coupled' : '' }}">
    @if($esAdminFases)
        <ul class="bs-nav-tabs" id="convocatoriaWizardTabs" role="tablist">
            <li class="bs-tab-item">
                <button type="button" data-conv-tab="parametros" role="tab" aria-selected="{{ $tabConvInicial === 'parametros' ? 'true' : 'false' }}"
                    class="conv-wiz-tab bs-tab {{ $tabConvInicial === 'parametros' ? 'bs-tab-active' : 'bs-tab-inactive' }} whitespace-nowrap">
                    <span class="size-4 inline-flex items-center justify-center shrink-0">
                        @include('partials.heroicons.adjustments-horizontal', ['solid' => false])
                    </span>
                    <span>1. Parámetros, Fechas e Indicaciones</span>
                </button>
            </li>
            <li class="bs-tab-item">
                <button type="button" data-conv-tab="fases" role="tab" aria-selected="{{ $tabConvInicial === 'fases' ? 'true' : 'false' }}"
                    class="conv-wiz-tab bs-tab {{ $tabConvInicial === 'fases' ? 'bs-tab-active' : 'bs-tab-inactive' }} whitespace-nowrap">
                    <span class="size-4 inline-flex items-center justify-center shrink-0">
                        @include('partials.heroicons.calendar', ['solid' => false])
                    </span>
                    <span>2. Cronograma y Fases ({{ count($fasesLista) }})</span>
                </button>
            </li>
            <li class="bs-tab-item">
                <button type="button" data-conv-tab="planteles" role="tab" aria-selected="{{ $tabConvInicial === 'planteles' ? 'true' : 'false' }}"
                    class="conv-wiz-tab bs-tab {{ $tabConvInicial === 'planteles' ? 'bs-tab-active' : 'bs-tab-inactive' }} whitespace-nowrap">
                    <span class="size-4 inline-flex items-center justify-center shrink-0">
                        @include('partials.heroicons.building-library', ['solid' => false])
                    </span>
                    <span>3. Planteles Participantes ({{ count($plantelesInscritosConv) }})</span>
                </button>
            </li>
            <li class="bs-tab-item">
                <button type="button" data-conv-tab="bases" role="tab" aria-selected="{{ $tabConvInicial === 'bases' ? 'true' : 'false' }}"
                    class="conv-wiz-tab bs-tab {{ $tabConvInicial === 'bases' ? 'bs-tab-active' : 'bs-tab-inactive' }} whitespace-nowrap">
                    <span class="size-4 inline-flex items-center justify-center shrink-0">
                        @include('partials.heroicons.document-text', ['solid' => false])
                    </span>
                    <span>4. Bases, Reglas y Casos No Previstos ({{ count($seccionesNormativas) }})</span>
                </button>
            </li>
        </ul>
    @endif

    {{-- TAB PANEL 2: CUADRÍCULA DE FASES OFICIALES + CRONOGRAMA DE HITOS --}}
    <div id="panelConvTabFases" class="{{ $esAdminFases ? (($tabConvInicial !== 'fases' ? 'hidden ' : '') . 'bs-tab-panel-wrapper space-y-5') : 'space-y-4' }}">
        @if($puedeGenerarExamenes && !$esCerradaActual)
            <div class="ri-card p-4 rounded-2xl border border-teal-200 dark:border-teal-800/80 bg-teal-50/40 dark:bg-teal-950/20 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="space-y-1 min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="text-[10px] font-black uppercase tracking-wider text-teal-800 dark:text-teal-300">
                            Generación Automática de Exámenes · {{ $codigoConvEfectiva }}
                        </span>
                        @if($esSandboxFases)
                            <span class="ri-badge ri-badge-primary text-[10px]">Entorno Sandbox</span>
                        @endif
                    </div>
                    <p class="text-xs text-slate-700 dark:text-slate-300">
                        Al concluir la etapa de elaboración y validación de reactivos se generan automáticamente los exámenes por eje inscrito. Si hubo déficit de banco, puedes volver a ejecutar la generación aquí sin duplicar exámenes existentes.
                    </p>
                </div>
                <button type="button"
                        id="btnGenerarExamenesPendientes"
                        data-accion-convocatoria="generar-examenes-pendientes"
                        data-conv="{{ $codigoConvEfectiva }}"
                        class="ri-btn ri-btn-primary text-xs px-4 py-2 shrink-0 flex items-center gap-1.5 cursor-pointer shadow-sm">
                    <i class="fas fa-cogs" aria-hidden="true"></i>
                    <span>Generar Exámenes Pendientes</span>
                </button>
            </div>

            @php
                $deficitsReporte = is_array($reporteGeneracion['pendientes_por_deficit'] ?? null)
                    ? $reporteGeneracion['pendientes_por_deficit']
                    : [];
                $hayDeficits = count($deficitsReporte) > 0;
            @endphp
            <div id="alertaGeneracionExamenesConv"
                 class="{{ $reporteGeneracion ? '' : 'hidden' }} p-4 rounded-2xl border text-xs space-y-2 {{ $hayDeficits ? 'bg-amber-50/80 dark:bg-amber-950/30 border-amber-300 dark:border-amber-700 text-amber-950 dark:text-amber-100' : 'bg-emerald-50/80 dark:bg-emerald-950/30 border-emerald-300 dark:border-emerald-700 text-emerald-950 dark:text-emerald-100' }}">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <strong class="font-black uppercase tracking-wider flex items-center gap-1.5">
                        <i class="fas {{ $hayDeficits ? 'fa-exclamation-triangle text-amber-600 dark:text-amber-400' : 'fa-check-circle text-emerald-600 dark:text-emerald-400' }}" aria-hidden="true"></i>
                        <span>Resumen de Generación Automática de Exámenes</span>
                    </strong>
                    @if($reporteGeneracion)
                        <span class="font-mono text-[11px]">
                            Generados: <strong>{{ (int) ($reporteGeneracion['generados'] ?? 0) }}</strong> ·
                            Existentes: <strong>{{ (int) ($reporteGeneracion['omitidos_existentes'] ?? 0) }}</strong> ·
                            Pendientes por déficit: <strong>{{ count($deficitsReporte) }}</strong>
                        </span>
                    @endif
                </div>
                @if($hayDeficits)
                    <div class="max-h-40 overflow-y-auto space-y-1 pt-1 border-t border-amber-200 dark:border-amber-800/70">
                        @foreach(array_slice($deficitsReporte, 0, 15) as $defItem)
                            <div class="text-[11px] flex flex-wrap items-center gap-x-2 gap-y-0.5">
                                <span class="font-mono font-bold">{{ $defItem['folio_inscripcion'] ?? '' }}</span>
                                <span>· Plantel {{ $defItem['clave_plantel'] ?? '' }}</span>
                                <span>· Eje {{ $defItem['codigo_eje'] ?? '' }}</span>
                                <span class="opacity-85">— {{ $defItem['motivo'] ?? '' }}</span>
                            </div>
                        @endforeach
                        @if(count($deficitsReporte) > 15)
                            <div class="text-[11px] font-bold">… y {{ count($deficitsReporte) - 15 }} caso(s) adicional(es) con déficit de banco.</div>
                        @endif
                    </div>
                @endif
            </div>
        @endif

        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">
            @forelse($fasesLista as $fase)
                @php
                    $faseActivaManual = !empty($fase->activa);
                    $faseActivaPorFecha = !empty($fase->activa_por_fecha);
                    $faseEfectiva = $faseActivaManual || $faseActivaPorFecha;
                @endphp
                <div class="ri-card p-5 rounded-2xl flex flex-col justify-between space-y-4 border {{ $faseEfectiva ? 'border-teal-500 shadow-md ring-2 ring-teal-500/20' : 'border-[var(--ri-border-subtle)]' }}">
                    <div class="space-y-2.5">
                        <div class="flex items-center justify-between gap-2 flex-wrap">
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider {{ $faseEfectiva ? 'bg-teal-100 text-teal-800 dark:bg-teal-950 dark:text-teal-300' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400' }}">
                                Fase {{ $fase->numero_fase }} · {{ $faseEfectiva ? 'ACTIVA AHORA' : 'INACTIVA' }}
                            </span>
                            <span class="text-xs font-mono font-bold text-slate-400">{{ $fase->codigo_fase }}</span>
                        </div>

                        <div class="flex flex-wrap gap-1.5 text-[10px]">
                            <span class="px-2 py-0.5 rounded-md font-bold {{ $faseActivaManual ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-500' }}">
                                Manual: {{ $faseActivaManual ? 'Sí' : 'No' }}
                            </span>
                            <span class="px-2 py-0.5 rounded-md font-bold {{ $faseActivaPorFecha ? 'bg-blue-50 text-blue-700 border border-blue-200' : 'bg-slate-100 text-slate-500' }}">
                                Auto-Fecha: {{ $faseActivaPorFecha ? 'Dentro de rango' : 'Fuera de rango' }}
                            </span>
                        </div>

                        <h3 class="text-base font-extrabold text-slate-800 dark:text-slate-100 leading-snug">
                            {{ $fase->nombre }}
                        </h3>

                        <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                            {{ $fase->descripcion }}
                        </p>

                        <div class="p-2.5 rounded-xl bg-[var(--ri-surface-muted)] border border-[var(--ri-border-subtle)] space-y-1 text-[11px]">
                            <div class="flex items-center gap-1.5 font-bold text-slate-700 dark:text-slate-300">
                                <i class="fas fa-map-marker-alt text-teal-600"></i>
                                <span>{{ $fase->sede }}</span>
                            </div>
                            <div class="text-[10px] text-slate-500">
                                <strong>Modalidad:</strong> {{ $fase->modalidad }}
                            </div>
                            <div class="text-[10.5px] font-mono text-teal-700 dark:text-teal-300 mt-1">
                                <i class="fas fa-calendar-alt mr-1"></i>
                                {{ \Carbon\Carbon::parse($fase->fecha_inicio)->format('d/m/Y H:i') }} — {{ \Carbon\Carbon::parse($fase->fecha_fin)->format('d/m/Y H:i') }}
                            </div>
                        </div>
                    </div>

                    <div class="pt-2 border-t border-[var(--ri-border-subtle)] flex items-center justify-between">
                        <span class="text-[11px] text-slate-500 font-medium">
                            {{ $faseEfectiva ? 'Etapa en curso' : 'Etapa programada' }}
                        </span>
                        @if($esAdminFases && !$esCerradaActual)
                            <div class="flex items-center gap-2">
                                <button
                                    type="button"
                                    data-accion-convocatoria="editar-fase"
                                    data-fase-json='@json($fase)'
                                    class="px-3 py-1.5 rounded-xl text-xs font-bold border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 cursor-pointer flex items-center gap-1"
                                    title="Editar parámetros y fechas de esta fase"
                                >
                                    <i class="fas fa-pen text-[10px]"></i>
                                    <span>Editar Fechas</span>
                                </button>
                                <button
                                    type="button"
                                    data-accion-convocatoria="conmutar-fase"
                                    data-conv="{{ $fase->codigo_convocatoria }}"
                                    data-fase="{{ $fase->codigo_fase }}"
                                    data-estado="{{ $fase->activa ? 0 : 1 }}"
                                    class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition cursor-pointer flex items-center gap-1.5 {{ $fase->activa ? 'bg-amber-100 text-amber-900 dark:bg-amber-950/60 dark:text-amber-200 hover:bg-amber-200 border border-amber-300' : 'bg-teal-700 text-white hover:bg-teal-800 shadow-xs' }}"
                                >
                                    <i class="fas {{ $fase->activa ? 'fa-pause' : 'fa-play' }} text-[10px]"></i>
                                    <span>{{ $fase->activa ? 'Desactivar Fase' : 'Activar Fase' }}</span>
                                </button>
                            </div>
                        @elseif($esCerradaActual)
                            <span class="ri-badge ri-badge-muted"><i class="fas fa-lock mr-1"></i> Solo Lectura</span>
                        @else
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold {{ $faseEfectiva ? 'bg-teal-50 text-teal-800 border border-teal-200' : 'bg-slate-100 text-slate-600' }}">
                                <span class="size-2 rounded-full {{ $faseEfectiva ? 'bg-teal-500 animate-pulse' : 'bg-slate-400' }}"></span>
                                <span>{{ $faseEfectiva ? 'Fase Activa' : 'Próxima' }}</span>
                            </span>
                        @endif
                    </div>
                </div>
            @empty
                <div class="col-span-full p-8 text-center text-slate-400">
                    No hay fases registradas para la convocatoria seleccionada ({{ $codigoConvEfectiva }}).
                </div>
            @endforelse
        </div>

        {{-- CRONOGRAMA OFICIAL DE HITOS EDITABLE --}}
        <div class="ri-card-flat p-4 sm:p-5 rounded-2xl border border-slate-200 dark:border-slate-700 space-y-3">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <span class="text-[10px] font-black uppercase tracking-wider text-teal-700 dark:text-[#ffcd65]">Calendario Oficial Publicado</span>
                    <h4 class="text-sm font-black text-slate-900 dark:text-white">Hitos y Fechas Clave de {{ $codigoConvEfectiva }}</h4>
                </div>
                @if($esAdminFases && !$esCerradaActual)
                    <button type="button" data-accion-convocatoria="nuevo-hito" data-conv="{{ $codigoConvEfectiva }}"
                            class="ri-btn ri-btn-outline text-xs px-3 py-1.5 cursor-pointer shrink-0">
                        <i class="fas fa-plus mr-1"></i> Agregar Hito al Calendario
                    </button>
                @endif
            </div>
            <div class="overflow-x-auto">
                <table class="ri-table text-xs">
                    <thead>
                        <tr>
                            <th class="w-12 text-center">#</th>
                            <th>Etiqueta / Rango de Fechas</th>
                            <th>Inicio — Término</th>
                            <th>Actividad Oficial</th>
                            <th>Sede / Canal</th>
                            @if($esAdminFases && !$esCerradaActual)
                                <th class="text-right">Acciones</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($cronogramaHitos as $hitoItem)
                            <tr>
                                <td class="text-center font-mono font-bold">{{ $hitoItem->orden }}</td>
                                <td class="font-bold text-teal-800 dark:text-teal-300">{{ $hitoItem->fecha_texto }}</td>
                                <td class="font-mono text-[11px] text-slate-600 dark:text-slate-300">
                                    {{ \Carbon\Carbon::parse($hitoItem->fecha_inicio)->format('d/m/Y') }} — {{ \Carbon\Carbon::parse($hitoItem->fecha_fin)->format('d/m/Y') }}
                                </td>
                                <td class="font-semibold">{{ $hitoItem->actividad }}</td>
                                <td class="text-slate-500">{{ $hitoItem->sede_canal ?: 'Plataforma / Campus ITNN' }}</td>
                                @if($esAdminFases && !$esCerradaActual)
                                    <td class="text-right">
                                        <button type="button"
                                                data-accion-convocatoria="editar-hito"
                                                data-hito-json='@json($hitoItem)'
                                                class="ri-btn ri-btn-outline text-[11px] px-2.5 py-1 cursor-pointer">
                                            <i class="fas fa-pen mr-1"></i> Editar Fecha / Texto
                                        </button>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ ($esAdminFases && !$esCerradaActual) ? 6 : 5 }}" class="text-center text-slate-500 py-4">
                                    No hay hitos cargados en el calendario de {{ $codigoConvEfectiva }}.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if(!$esAdminFases && !empty($casosNoPrevistosConv?->contenido_texto))
            <div class="p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/30 border border-amber-300 dark:border-amber-800 text-xs text-amber-950 dark:text-amber-100 leading-relaxed">
                <strong class="uppercase tracking-wider block mb-0.5 text-amber-900 dark:text-[#ffcd65]">
                    <i class="fas fa-gavel mr-1"></i> {{ $casosNoPrevistosConv->titulo_seccion ?? 'Casos No Previstos' }}
                </strong>
                <span>{{ $casosNoPrevistosConv->contenido_texto }}</span>
            </div>
        @endif
    </div>

    @if($esAdminFases)
        @php
            $fase1 = $fasesLista->firstWhere('codigo_fase', 'FASE1LOC') ?? $fasesLista->firstWhere('numero_fase', 1);
        @endphp

        {{-- TAB PANEL 1: PARÁMETROS, INDICACIONES Y LOGOTIPOS DE LA CONVOCATORIA SELECCIONADA --}}
        <div id="panelConvTabParametros" class="{{ $tabConvInicial !== 'parametros' ? 'hidden' : '' }} bs-tab-panel-wrapper space-y-6">
                <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-4">
                    <div class="flex items-center gap-3">
                        <div class="size-11 rounded-2xl bg-teal-50 dark:bg-teal-950/60 border border-teal-300 dark:border-teal-800 text-teal-800 dark:text-teal-300 flex items-center justify-center shrink-0">
                            @include('partials.heroicons.adjustments-horizontal', ['solid' => false])
                        </div>
                        <div>
                            <span class="text-[10px] font-black uppercase tracking-wider text-teal-700 dark:text-teal-400 block">Gobernanza Exclusiva</span>
                            <h3 class="font-extrabold text-base text-slate-900 dark:text-white">Parámetros de {{ $codigoConvEfectiva }} ({{ $convocatoriaVigente?->anio ?? date('Y') }})</h3>
                        </div>
                    </div>
                    <span class="ri-badge {{ $esCerradaActual ? 'ri-badge-danger' : 'ri-badge-accent' }} font-bold">
                        {{ $esCerradaActual ? 'Cerrada · Solo Visualización' : ($convocatoriaVigente?->activo ? 'Activa en Portal' : 'En Preparación') }}
                    </span>
                </div>

                <form id="formParametrosConvocatoria" class="space-y-5 text-xs">
                    <input type="hidden" name="codigo_convocatoria" value="{{ $codigoConvEfectiva }}">
                    <fieldset {{ $esCerradaActual ? 'disabled' : '' }} class="space-y-5">
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                            <div class="lg:col-span-2">
                                <label class="ri-label block font-semibold mb-1">Nombre Oficial del Certamen <span class="text-red-500">*</span></label>
                                <input type="text" id="conv_nombre" name="nombre" required maxlength="150" value="{{ $convocatoriaVigente?->nombre }}" class="ri-input w-full text-xs font-semibold">
                            </div>
                            <div>
                                <label class="ri-label block font-semibold mb-1">Periodo Escolar</label>
                                <input type="text" id="conv_periodo" name="periodo" maxlength="50" value="{{ $convocatoriaVigente?->periodo }}" placeholder="Ej. Enero - Junio {{ date('Y') }}" class="ri-input w-full text-xs">
                            </div>

                            <div class="lg:col-span-2">
                                <label class="ri-label block font-semibold mb-1">Lema Oficial</label>
                                <input type="text" id="conv_lema" name="lema" maxlength="200" value="{{ $convocatoriaVigente?->lema }}" class="ri-input w-full text-xs">
                            </div>
                            <div>
                                <label class="ri-label block font-semibold mb-1">Sede del Campus</label>
                                <input type="text" id="conv_sede_campus" name="sede_campus" maxlength="150" value="{{ $convocatoriaVigente?->sede_campus }}" class="ri-input w-full text-xs">
                            </div>

                            <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700/80 space-y-2">
                                <label class="font-bold text-slate-800 dark:text-slate-200 text-xs flex items-center gap-1.5">
                                    <i class="fas fa-calendar-plus text-teal-600"></i> Apertura de Inscripción <span class="text-red-500">*</span>
                                </label>
                                <input type="date" id="conv_fecha_inicio_inscripcion" name="fecha_inicio_inscripcion" required value="{{ $convocatoriaVigente?->fecha_inicio_inscripcion }}" class="ri-input w-full text-xs font-mono">
                            </div>

                            <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700/80 space-y-2">
                                <label class="font-bold text-slate-800 dark:text-slate-200 text-xs flex items-center gap-1.5">
                                    <i class="fas fa-calendar-times text-rose-600"></i> Cierre de Inscripción <span class="text-red-500">*</span>
                                </label>
                                <input type="date" id="conv_fecha_cierre_inscripcion" name="fecha_cierre_inscripcion" required value="{{ $convocatoriaVigente?->fecha_cierre_inscripcion }}" class="ri-input w-full text-xs font-mono">
                            </div>

                            <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700/80 space-y-2">
                                <label class="font-bold text-slate-800 dark:text-slate-200 text-xs flex items-center gap-1.5">
                                    <i class="fas fa-trophy text-amber-500"></i> Gran Final y Premiación
                                </label>
                                <input type="date" id="conv_fecha_evento" name="fecha_evento" value="{{ $convocatoriaVigente?->fecha_evento }}" class="ri-input w-full text-xs font-mono">
                            </div>

                            <div class="p-3.5 rounded-2xl bg-teal-50/50 dark:bg-teal-950/30 border border-teal-200 dark:border-teal-800 space-y-2">
                                <label class="font-bold text-teal-900 dark:text-teal-200 text-xs flex items-center gap-1.5">
                                    <i class="fas fa-laptop-code text-teal-600"></i> Inicio Fase 1 (Virtual)
                                </label>
                                <input type="date" id="conv_fecha_fase1_inicio" name="fecha_fase1_inicio" value="{{ $fase1 ? substr($fase1->fecha_inicio, 0, 10) : '' }}" class="ri-input w-full text-xs font-mono">
                            </div>

                            <div class="p-3.5 rounded-2xl bg-teal-50/50 dark:bg-teal-950/30 border border-teal-200 dark:border-teal-800 space-y-2">
                                <label class="font-bold text-teal-900 dark:text-teal-200 text-xs flex items-center gap-1.5">
                                    <i class="fas fa-flag-checkered text-teal-600"></i> Término Fase 1 (Virtual)
                                </label>
                                <input type="date" id="conv_fecha_fase1_fin" name="fecha_fase1_fin" value="{{ $fase1 ? substr($fase1->fecha_fin, 0, 10) : '' }}" class="ri-input w-full text-xs font-mono">
                            </div>

                            <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700/80 flex items-center justify-between">
                                <div>
                                    <span class="font-bold text-xs text-slate-800 dark:text-slate-200 block">Pre-Registro en Línea</span>
                                    <span class="text-[10px] text-slate-500">Habilitar postulaciones</span>
                                </div>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="hidden" name="permite_registro" value="0">
                                    <input type="checkbox" id="conv_permite_registro" name="permite_registro" value="1" {{ $convocatoriaVigente?->permite_registro ? 'checked' : '' }} class="sr-only peer">
                                    <div class="w-11 h-6 bg-slate-300 rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-teal-600"></div>
                                </label>
                            </div>
                        </div>

                        <div>
                            <label for="conv_objetivo_general" class="ri-label block font-semibold mb-1">Objetivo General y Propósito del Certamen</label>
                            <textarea id="conv_objetivo_general" name="objetivo_general" rows="3" maxlength="3000" class="ri-input w-full text-xs">{{ $convocatoriaVigente?->objetivo_general }}</textarea>
                        </div>

                        <div>
                            <label for="conv_indicaciones_generales" class="ri-label block font-semibold mb-1">Indicaciones Generales y Logística Operativa para Planteles / Alumnos</label>
                            <textarea id="conv_indicaciones_generales" name="indicaciones_generales" rows="3" maxlength="10000" placeholder="Redacta las indicaciones operativas, horarios recomendados, requisitos de conectividad, vestimenta o instrucciones previas..." class="ri-input w-full text-xs">{{ $indicacionesTextoActual }}</textarea>
                            <p class="ri-help mt-1">Se publica de inmediato en el portal y en Bases Oficiales junto con las reglas y casos no previstos.</p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3.5 pt-2">
                            <div class="p-3 rounded-2xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 space-y-2">
                                <span class="text-[11px] font-bold text-slate-700 dark:text-slate-300 block">Banner Oficial</span>
                                <input type="file" id="conv_archivo_banner" name="archivo_banner" accept="image/*" class="text-[10px] w-full">
                            </div>
                            <div class="p-3 rounded-2xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 space-y-2">
                                <span class="text-[11px] font-bold text-slate-700 dark:text-slate-300 block">Logotipo Convocatoria</span>
                                <input type="file" id="conv_archivo_logotipo" name="archivo_logotipo" accept="image/*" class="text-[10px] w-full">
                            </div>
                            <div class="p-3 rounded-2xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 space-y-2">
                                <span class="text-[11px] font-bold text-slate-700 dark:text-slate-300 block">Logotipo TecNM</span>
                                <input type="file" id="conv_archivo_logo_tecnm" name="archivo_logo_tecnm" accept="image/*" class="text-[10px] w-full">
                            </div>
                            <div class="p-3 rounded-2xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 space-y-2">
                                <span class="text-[11px] font-bold text-slate-700 dark:text-slate-300 block">Logotipo ITNN</span>
                                <input type="file" id="conv_archivo_logo_itnn" name="archivo_logo_itnn" accept="image/*" class="text-[10px] w-full">
                            </div>
                        </div>
                    </fieldset>

                    @if(!$esCerradaActual)
                        <div class="flex flex-wrap items-center justify-between gap-2 pt-3 border-t border-slate-100 dark:border-slate-800">
                            <div class="flex flex-wrap items-center gap-2">
                                <button type="button" data-conv-tab="fases" class="ri-btn ri-btn-outline text-xs px-3 py-2 cursor-pointer">
                                    <i class="fas fa-calendar-alt mr-1"></i> Editar Fechas de Fases / Hitos
                                </button>
                                <button type="button" data-conv-tab="bases" class="ri-btn ri-btn-outline text-xs px-3 py-2 cursor-pointer">
                                    <i class="fas fa-gavel mr-1"></i> Editar Bases, Reglas y Casos No Previstos
                                </button>
                            </div>
                            <button type="submit" id="btnGuardarParametrosConv" class="ri-btn ri-btn-primary text-xs px-5 py-2.5 flex items-center gap-2 shadow-md cursor-pointer">
                                <i class="fas fa-save"></i>
                                <span>Guardar Parámetros de {{ $codigoConvEfectiva }}</span>
                            </button>
                        </div>
                    @endif
                </form>
        </div>

        {{-- TAB PANEL 3: PLANTELES PARTICIPANTES DE ESTA CONVOCATORIA --}}
        <div id="panelConvTabPlanteles" class="{{ $tabConvInicial !== 'planteles' ? 'hidden' : '' }} bs-tab-panel-wrapper space-y-4">
            @if(!$esCerradaActual)
                <div class="ri-card p-6 rounded-3xl border border-slate-200 dark:border-slate-800 shadow-sm space-y-4 bg-white dark:bg-slate-900">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-100 dark:border-slate-800 pb-3">
                        <div>
                            <span class="text-[10px] font-black uppercase tracking-wider text-teal-700 dark:text-[#ffcd65]">Padrón Exclusivo de {{ $codigoConvEfectiva }}</span>
                            <h3 class="text-sm font-black text-slate-900 dark:text-white">Acreditar e Incorporar Plantel EMS en {{ $codigoConvEfectiva }}</h3>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-3 text-xs items-end">
                        <div class="md:col-span-2">
                            <label class="ri-label block font-semibold mb-1">Plantel de Educación Media Superior *</label>
                            <input type="hidden" id="convPlantelClave" value="">
                            <div id="buscadorPlantelConvHost"></div>
                        </div>
                        <div>
                            <label for="cuotaMaxPlantelConv" class="ri-label block font-semibold mb-1">Cupo Máximo Alumnos</label>
                            <input type="number" id="cuotaMaxPlantelConv" min="1" max="500" value="30" class="ri-input w-full text-xs font-mono">
                        </div>
                        <div>
                            <button type="button" data-accion-convocatoria="inscribir-plantel" data-conv="{{ $codigoConvEfectiva }}" class="ri-btn ri-btn-primary w-full text-xs py-2.5 cursor-pointer">
                                <i class="fas fa-school mr-1"></i> Incorporar al Evento
                            </button>
                        </div>
                    </div>
                </div>
            @endif

            <div class="ri-card overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-800">
                <div class="px-4 py-3 bg-slate-50 dark:bg-slate-900 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                    <span class="text-xs font-black uppercase text-slate-700 dark:text-slate-200">
                        Planteles Incorporados en {{ $codigoConvEfectiva }} ({{ count($plantelesInscritosConv) }})
                    </span>
                </div>
                <div class="overflow-x-auto">
                    <table class="ri-table text-xs">
                        <thead>
                            <tr>
                                <th>CCT</th>
                                <th>Plantel EMS</th>
                                <th>Subsistema</th>
                                <th>Municipio</th>
                                <th class="text-center">Estatus</th>
                            </tr>
                        </thead>
                        <tbody data-ri-autolist="gridPlantelesConvocatoria" data-ri-empty="Aún no hay planteles registrados en {{ $codigoConvEfectiva }}.">
                            @foreach($plantelesInscritosConv as $plConv)
                                <tr>
                                    <td class="font-mono font-bold text-teal-700 dark:text-teal-300">{{ $plConv->clave_plantel }}</td>
                                    <td class="font-semibold">{{ $plConv->nombre_plantel }}</td>
                                    <td><span class="ri-badge ri-badge-primary">{{ $plConv->siglas_subsistema ?: 'EMS' }}</span></td>
                                    <td>{{ $plConv->municipio ?: '—' }}</td>
                                    <td class="text-center"><span class="ri-badge ri-badge-accent">{{ $plConv->codigo_estado }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @include('partials.ri-datagrid-footer', ['gridId' => 'gridPlantelesConvocatoria', 'etiqueta' => 'planteles'])
            </div>
        </div>

        {{-- TAB PANEL 4: BASES, REGLAS Y CASOS NO PREVISTOS --}}
        <div id="panelConvTabBases" class="{{ $tabConvInicial !== 'bases' ? 'hidden' : '' }} bs-tab-panel-wrapper space-y-5">
            <div class="space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 dark:border-slate-800 pb-3">
                    <div class="min-w-0 flex-1">
                        <span class="text-[10px] font-black uppercase tracking-wider text-teal-700 dark:text-[#ffcd65]">Normativa Oficial Publicada · {{ $codigoConvEfectiva }}</span>
                        <h3 class="text-sm sm:text-base font-black text-slate-900 dark:text-white">Indicaciones, Bases, Reglas, Reconocimientos y Casos No Previstos</h3>
                    </div>
                    @if(!$esCerradaActual)
                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <button type="button" data-accion-convocatoria="editar-indicaciones"
                                    class="ri-btn ri-btn-outline text-xs px-3 py-1.5 cursor-pointer">
                                <i class="fas fa-bullhorn mr-1"></i> Editar Indicaciones
                            </button>
                            <button type="button" data-accion-convocatoria="nueva-casos-no-previstos"
                                    class="ri-btn ri-btn-gold text-xs px-3 py-1.5 cursor-pointer">
                                <i class="fas fa-gavel mr-1"></i> Editar Casos No Previstos
                            </button>
                            <button type="button" data-accion-convocatoria="nueva-seccion"
                                    class="ri-btn ri-btn-primary text-xs px-3 py-1.5 cursor-pointer">
                                <i class="fas fa-plus mr-1"></i> Nueva Sección / Regla
                            </button>
                        </div>
                    @endif
                </div>

                @if(!empty($casosNoPrevistosConv?->contenido_texto))
                    <div class="p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/30 border border-amber-300 dark:border-amber-800 text-xs text-amber-950 dark:text-amber-100 space-y-1">
                        <div class="flex items-center justify-between gap-2">
                            <strong class="uppercase tracking-wider text-amber-900 dark:text-[#ffcd65]">
                                <i class="fas fa-gavel mr-1"></i> {{ $casosNoPrevistosConv->titulo_seccion ?? 'Casos No Previstos' }}
                            </strong>
                            <span class="font-mono text-[10px] font-bold text-amber-800 dark:text-amber-300">{{ $casosNoPrevistosConv->codigo_seccion ?? 'SEC-17-CASOS-NO-PREVISTOS' }}</span>
                        </div>
                        <p class="leading-relaxed">{{ $casosNoPrevistosConv->contenido_texto }}</p>
                    </div>
                @endif

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    @forelse($seccionesNormativas as $secNorm)
                        @php
                            $esCasosItem = ($secNorm->codigo_seccion ?? '') === 'SEC-17-CASOS-NO-PREVISTOS'
                                || ($secNorm->codigo_tipo_seccion ?? '') === 'CASOS_NO_PREVISTOS';
                            $secActivaItem = (int) ($secNorm->seccion_activa ?? 1) === 1;
                        @endphp
                        <article class="p-4 rounded-2xl border {{ $esCasosItem ? 'border-amber-300 bg-amber-50/70 dark:border-amber-700 dark:bg-amber-950/20' : 'border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800/40' }} flex flex-col justify-between gap-2.5 text-xs">
                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between gap-2 flex-wrap">
                                    <span class="font-mono text-[10px] font-black text-teal-700 dark:text-[#ffcd65]">
                                        #{{ $secNorm->orden_seccion }} · {{ $secNorm->codigo_seccion }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $secActivaItem ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600' }}">
                                        {{ $secActivaItem ? 'Publicada' : 'Oculta' }}
                                    </span>
                                </div>
                                <h4 class="font-bold text-slate-900 dark:text-white leading-snug">{{ $secNorm->titulo_seccion }}</h4>
                                <p class="text-[11px] text-slate-600 dark:text-slate-300 leading-relaxed line-clamp-3">{{ $secNorm->contenido_texto }}</p>
                            </div>
                            @if(!$esCerradaActual)
                                <div class="pt-2 border-t border-slate-200/80 dark:border-slate-700/80 flex items-center justify-between gap-2">
                                    <span class="text-[10px] text-slate-500">{{ $secNorm->nombre_tipo_seccion ?: $secNorm->codigo_tipo_seccion }}</span>
                                    <button type="button"
                                            data-accion-convocatoria="editar-seccion"
                                            data-seccion-json='@json($secNorm)'
                                            class="ri-btn ri-btn-outline text-[11px] px-2.5 py-1 cursor-pointer">
                                        <i class="fas fa-pen mr-1"></i> Editar
                                    </button>
                                </div>
                            @endif
                        </article>
                    @empty
                        <div class="md:col-span-2 p-6 text-center text-xs text-slate-500">
                            No hay secciones normativas registradas para {{ $codigoConvEfectiva }}. Usa el botón "Nueva Sección" o "Editar Casos No Previstos" para publicarlas.
                        </div>
                    @endforelse
                </div>
            </div>

            @if(!$esCerradaActual)
                <div id="editorSeccionConvocatoriaCard" class="ri-card p-5 sm:p-6 rounded-3xl border border-teal-300 dark:border-teal-800 shadow-sm bg-white dark:bg-slate-900 space-y-4">
                    <div class="flex items-center justify-between gap-2 border-b border-slate-100 dark:border-slate-800 pb-3">
                        <div>
                            <span class="text-[10px] font-black uppercase tracking-wider text-teal-700 dark:text-[#ffcd65]">Editor Normativo</span>
                            <h4 id="tituloEditorSeccionConv" class="text-sm font-black text-slate-900 dark:text-white">Crear o Actualizar Sección de Bases</h4>
                        </div>
                        <span class="ri-badge ri-badge-accent">{{ $codigoConvEfectiva }}</span>
                    </div>
                    <form id="formSeccionConvocatoria" class="space-y-3.5 text-xs">
                        <input type="hidden" id="sec_codigo_convocatoria" name="codigo_convocatoria" value="{{ $codigoConvEfectiva }}">
                        <input type="hidden" id="sec_codigo_bloque" name="codigo_bloque" value="">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                            <div>
                                <label for="sec_codigo_seccion" class="ri-label block font-semibold mb-1">Código de Sección *</label>
                                <input type="text" id="sec_codigo_seccion" name="codigo_seccion" required maxlength="40" placeholder="SEC-17-CASOS-NO-PREVISTOS" class="ri-input w-full text-xs font-mono uppercase">
                            </div>
                            <div>
                                <label for="sec_codigo_tipo_seccion" class="ri-label block font-semibold mb-1">Categoría Normativa *</label>
                                <select id="sec_codigo_tipo_seccion" name="codigo_tipo_seccion" required class="ri-input w-full text-xs">
                                    @foreach($tiposSeccionCatalogo as $codTipo => $nomTipo)
                                        <option value="{{ $codTipo }}">{{ $nomTipo }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="sec_orden" class="ri-label block font-semibold mb-1">Orden de Aparición *</label>
                                <input type="number" id="sec_orden" name="orden" required min="1" max="999" value="{{ count($seccionesNormativas) + 1 }}" class="ri-input w-full text-xs font-mono">
                            </div>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <div>
                                <label for="sec_titulo" class="ri-label block font-semibold mb-1">Título de la Sección *</label>
                                <input type="text" id="sec_titulo" name="titulo" required maxlength="255" placeholder="17. Casos No Previstos y Disposiciones Finales" class="ri-input w-full text-xs">
                            </div>
                            <div>
                                <label for="sec_subtitulo" class="ri-label block font-semibold mb-1">Subtítulo del Bloque</label>
                                <input type="text" id="sec_subtitulo" name="subtitulo" maxlength="255" placeholder="Resolución Definitiva por el Comité Académico y Comité Organizador" class="ri-input w-full text-xs">
                            </div>
                        </div>
                        <div>
                            <label for="sec_contenido_texto" class="ri-label block font-semibold mb-1">Redacción Normativa Oficial *</label>
                            <textarea id="sec_contenido_texto" name="contenido_texto" rows="4" required maxlength="10000" class="ri-input w-full text-xs" placeholder="Redacta las reglas, criterios o cláusula de Casos No Previstos..."></textarea>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-slate-100 dark:border-slate-800">
                            <label class="inline-flex items-center gap-2 font-semibold cursor-pointer">
                                <input type="checkbox" id="sec_activo" name="activo" value="1" checked class="rounded text-teal-600">
                                <span>Publicar sección en portal público y módulos internos</span>
                            </label>
                            <button type="submit" id="btnGuardarSeccionConv" class="ri-btn ri-btn-primary text-xs px-4 py-2 cursor-pointer shadow-sm">
                                <i class="fas fa-save mr-1"></i> Guardar Sección Normativa
                            </button>
                        </div>
                    </form>
                </div>
            @endif
        </div>
    </div>

    {{-- MODAL: CREAR NUEVA CONVOCATORIA --}}
        <div id="modalNuevaConvocatoria" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-slate-900/70 backdrop-blur-xs" role="dialog" aria-modal="true" aria-labelledby="tituloModalNuevaConv">
            <div class="ri-modal-shell bg-[var(--ri-card-bg)] rounded-2xl shadow-2xl border border-slate-200 dark:border-slate-700 w-full max-w-2xl max-h-[92vh] overflow-hidden flex flex-col text-slate-800 dark:text-slate-100">
                <div class="ri-modal-header flex items-center justify-between gap-3 px-6 py-3.5 border-b border-slate-200 dark:border-slate-700 shrink-0">
                    <div>
                        <h3 id="tituloModalNuevaConv" class="text-sm font-black uppercase tracking-wide text-slate-800 dark:text-white">Nueva Convocatoria Reto Iguana ITNN</h3>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Creación de edición anual, fechas oficiales y etapas del certamen</p>
                    </div>
                    <button type="button" data-accion-convocatoria="cerrar-nueva" aria-label="Cerrar"
                            class="ri-modal-close h-8 w-8 rounded-lg border border-slate-300 dark:border-slate-600 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer flex items-center justify-center">
                        <i class="fas fa-times text-xs" aria-hidden="true"></i>
                    </button>
                </div>
                <form id="formNuevaConvocatoria" class="flex flex-col flex-1 min-h-0">
                    <div class="p-6 space-y-3.5 overflow-y-auto flex-1 text-xs">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label class="ri-label block font-semibold mb-1">Código Único *</label>
                                <input type="text" name="codigo_convocatoria" required maxlength="20" placeholder="CONV2028" class="ri-input w-full text-xs font-mono uppercase">
                            </div>
                            <div>
                                <label class="ri-label block font-semibold mb-1">Año *</label>
                                <input type="number" name="anio" required min="2025" max="2045" value="{{ (int) date('Y') + 1 }}" class="ri-input w-full text-xs font-mono">
                            </div>
                            <div>
                                <label class="ri-label block font-semibold mb-1">Periodo *</label>
                                <input type="text" name="periodo" required maxlength="50" value="Enero - Junio {{ (int) date('Y') + 1 }}" class="ri-input w-full text-xs">
                            </div>
                        </div>
                        <div>
                            <label class="ri-label block font-semibold mb-1">Nombre Oficial *</label>
                            <input type="text" name="nombre" required maxlength="150" placeholder="Olimpiada Regional del Conocimiento Reto Iguana" class="ri-input w-full text-xs">
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="ri-label block font-semibold mb-1">Lema</label>
                                <input type="text" name="lema" maxlength="200" value="Descubre tu talento, impulsa tu futuro" class="ri-input w-full text-xs">
                            </div>
                            <div>
                                <label class="ri-label block font-semibold mb-1">Sede Campus *</label>
                                <input type="text" name="sede_campus" required maxlength="150" value="ITNN — Ruiz, Nayarit" class="ri-input w-full text-xs">
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label class="ri-label block font-semibold mb-1">Inicio Inscripción EMS *</label>
                                <input type="date" name="fecha_inicio_inscripcion" required class="ri-input w-full text-xs">
                            </div>
                            <div>
                                <label class="ri-label block font-semibold mb-1">Cierre Inscripción EMS *</label>
                                <input type="date" name="fecha_cierre_inscripcion" required class="ri-input w-full text-xs">
                            </div>
                            <div>
                                <label class="ri-label block font-semibold mb-1">Fecha Evento *</label>
                                <input type="date" name="fecha_evento" required class="ri-input w-full text-xs">
                            </div>
                        </div>
                        <div>
                            <label class="ri-label block font-semibold mb-1">Objetivo General *</label>
                            <textarea name="objetivo_general" rows="2" required maxlength="3000" class="ri-input w-full text-xs">Fomentar la excelencia académica en ciencia, tecnología y gestión en estudiantes de Educación Media Superior.</textarea>
                        </div>
                        <label class="inline-flex items-center gap-2 font-semibold cursor-pointer">
                            <input type="checkbox" name="activar" value="1" class="rounded text-teal-600">
                            <span>Publicar e inmediatamente marcar como convocatoria activa del portal</span>
                        </label>
                    </div>
                    <div class="ri-modal-footer flex items-center justify-between gap-3 px-6 py-3.5 border-t border-slate-200 dark:border-slate-700 shrink-0">
                        <button type="button" data-accion-convocatoria="cerrar-nueva" class="ri-btn ri-btn-secondary text-xs cursor-pointer">Cancelar</button>
                        <button type="submit" id="btnCrearNuevaConvocatoria" class="ri-btn ri-btn-primary text-xs px-4 py-2 cursor-pointer shadow-md">Crear Convocatoria</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- MODAL: EDITAR CONVOCATORIA --}}
        <div id="modalEditarConvocatoria" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-slate-900/70 backdrop-blur-xs" role="dialog" aria-modal="true" aria-labelledby="tituloModalEditarConv">
            <div class="ri-modal-shell bg-[var(--ri-card-bg)] rounded-2xl shadow-2xl border border-slate-200 dark:border-slate-700 w-full max-w-2xl max-h-[92vh] overflow-hidden flex flex-col text-slate-800 dark:text-slate-100">
                <div class="ri-modal-header flex items-center justify-between gap-3 px-6 py-3.5 border-b border-slate-200 dark:border-slate-700 shrink-0">
                    <div>
                        <h3 id="tituloModalEditarConv" class="text-sm font-black uppercase tracking-wide text-slate-800 dark:text-white">Editar Convocatoria <span id="edit_conv_codigo_label" class="font-mono text-teal-700 dark:text-teal-300"></span></h3>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Actualización de fechas generales, sede y publicación oficial</p>
                    </div>
                    <button type="button" data-accion-convocatoria="cerrar-editar" aria-label="Cerrar"
                            class="ri-modal-close h-8 w-8 rounded-lg border border-slate-300 dark:border-slate-600 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer flex items-center justify-center">
                        <i class="fas fa-times text-xs" aria-hidden="true"></i>
                    </button>
                </div>
                <form id="formEditarConvocatoria" class="flex flex-col flex-1 min-h-0">
                    <div class="p-6 space-y-3.5 overflow-y-auto flex-1 text-xs">
                        <input type="hidden" id="edit_conv_codigo" name="codigo_convocatoria">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div class="sm:col-span-2">
                                <label for="edit_conv_nombre" class="ri-label block font-semibold mb-1">Nombre Oficial *</label>
                                <input type="text" id="edit_conv_nombre" name="nombre" required maxlength="150" class="ri-input w-full text-xs">
                            </div>
                            <div>
                                <label for="edit_conv_anio" class="ri-label block font-semibold mb-1">Año *</label>
                                <input type="number" id="edit_conv_anio" name="anio" required min="2025" max="2045" class="ri-input w-full text-xs font-mono">
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label for="edit_conv_periodo" class="ri-label block font-semibold mb-1">Periodo</label>
                                <input type="text" id="edit_conv_periodo" name="periodo" maxlength="50" class="ri-input w-full text-xs">
                            </div>
                            <div>
                                <label for="edit_conv_lema" class="ri-label block font-semibold mb-1">Lema</label>
                                <input type="text" id="edit_conv_lema" name="lema" maxlength="200" class="ri-input w-full text-xs">
                            </div>
                            <div>
                                <label for="edit_conv_sede_campus" class="ri-label block font-semibold mb-1">Sede Campus</label>
                                <input type="text" id="edit_conv_sede_campus" name="sede_campus" maxlength="150" class="ri-input w-full text-xs">
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label for="edit_conv_inicio_inscripcion" class="ri-label block font-semibold mb-1">Inicio de Inscripciones *</label>
                                <input type="date" id="edit_conv_inicio_inscripcion" name="fecha_inicio_inscripcion" required class="ri-input w-full text-xs">
                            </div>
                            <div>
                                <label for="edit_conv_cierre_inscripcion" class="ri-label block font-semibold mb-1">Cierre de Inscripciones *</label>
                                <input type="date" id="edit_conv_cierre_inscripcion" name="fecha_cierre_inscripcion" required class="ri-input w-full text-xs">
                            </div>
                            <div>
                                <label for="edit_conv_fecha_evento" class="ri-label block font-semibold mb-1">Fecha Evento *</label>
                                <input type="date" id="edit_conv_fecha_evento" name="fecha_evento" required class="ri-input w-full text-xs">
                            </div>
                        </div>
                        <div>
                            <label for="edit_conv_objetivo_general" class="ri-label block font-semibold mb-1">Objetivo General</label>
                            <textarea id="edit_conv_objetivo_general" name="objetivo_general" rows="2" maxlength="3000" class="ri-input w-full text-xs"></textarea>
                        </div>
                        <div class="flex flex-wrap items-center gap-4">
                            <label class="inline-flex items-center gap-2 font-semibold cursor-pointer">
                                <input type="checkbox" id="edit_conv_permite_registro" name="permite_registro" value="1" class="rounded text-teal-600">
                                <span>Permitir pre-registro en línea</span>
                            </label>
                            <label class="inline-flex items-center gap-2 font-semibold cursor-pointer">
                                <input type="checkbox" id="edit_conv_activo" name="activo" value="1" class="rounded text-teal-600">
                                <span>Convocatoria Activa en Portal</span>
                            </label>
                        </div>
                    </div>
                    <div class="ri-modal-footer flex items-center justify-between gap-3 px-6 py-3.5 border-t border-slate-200 dark:border-slate-700 shrink-0">
                        <button type="button" data-accion-convocatoria="cerrar-editar" class="ri-btn ri-btn-secondary text-xs cursor-pointer">Cancelar</button>
                        <button type="submit" id="btnActualizarConvocatoria" class="ri-btn ri-btn-primary text-xs px-4 py-2 cursor-pointer shadow-md">Guardar Cambios</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- MODAL: EDITAR FASE --}}
        <div id="modalEditarFase" class="hidden fixed inset-0 z-50 bg-slate-900/70 backdrop-blur-xs items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="tituloModalEditarFase">
            <div class="ri-modal-shell w-full max-w-xl rounded-2xl bg-[var(--ri-card-bg)] border border-slate-200 dark:border-slate-700 shadow-2xl max-h-[92vh] overflow-hidden flex flex-col text-slate-800 dark:text-slate-100">
                <div class="ri-modal-header flex items-center justify-between gap-3 px-6 py-3.5 border-b border-slate-200 dark:border-slate-700 shrink-0">
                    <div>
                        <h4 id="tituloModalEditarFase" class="text-sm font-black uppercase tracking-wide text-slate-800 dark:text-white">Editar Fase y Fechas del Cronograma</h4>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Configuración de modalidad, sede, vigencia y estado operativo de la etapa</p>
                    </div>
                    <button type="button" data-accion-convocatoria="cerrar-editar-fase" aria-label="Cerrar"
                            class="ri-modal-close h-8 w-8 rounded-lg border border-slate-300 dark:border-slate-600 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer flex items-center justify-center">
                        <i class="fas fa-times text-xs" aria-hidden="true"></i>
                    </button>
                </div>
                <form id="formEditarFase" class="flex flex-col flex-1 min-h-0">
                    <div class="p-6 space-y-3 overflow-y-auto flex-1 text-xs">
                        <input type="hidden" id="edit_fase_conv" name="codigo_convocatoria">
                        <input type="hidden" id="edit_fase_codigo" name="codigo_fase">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="edit_fase_nombre" class="ri-label block font-semibold mb-1">Nombre de la Fase *</label>
                                <input type="text" id="edit_fase_nombre" name="nombre" required maxlength="120" class="ri-input w-full text-xs">
                            </div>
                            <div>
                                <label for="edit_fase_modalidad" class="ri-label block font-semibold mb-1">Modalidad *</label>
                                <input type="text" id="edit_fase_modalidad" name="modalidad" required maxlength="60" class="ri-input w-full text-xs">
                            </div>
                        </div>
                        <div>
                            <label for="edit_fase_sede" class="ri-label block font-semibold mb-1">Sede</label>
                            <input type="text" id="edit_fase_sede" name="sede" maxlength="150" class="ri-input w-full text-xs">
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="edit_fase_inicio" class="ri-label block font-semibold mb-1">Fecha y Hora de Inicio *</label>
                                <input type="datetime-local" id="edit_fase_inicio" name="fecha_inicio" required class="ri-input w-full text-xs">
                            </div>
                            <div>
                                <label for="edit_fase_fin" class="ri-label block font-semibold mb-1">Fecha y Hora de Cierre *</label>
                                <input type="datetime-local" id="edit_fase_fin" name="fecha_fin" required class="ri-input w-full text-xs">
                            </div>
                        </div>
                        <div>
                            <label for="edit_fase_descripcion" class="ri-label block font-semibold mb-1">Descripción</label>
                            <textarea id="edit_fase_descripcion" name="descripcion" rows="2" maxlength="1000" class="ri-input w-full text-xs"></textarea>
                        </div>
                        <div>
                            <label for="edit_fase_regla" class="ri-label block font-semibold mb-1">Regla Operativa Clave</label>
                            <input type="text" id="edit_fase_regla" name="regla_clave" maxlength="250" class="ri-input w-full text-xs">
                        </div>
                        <label class="inline-flex items-center gap-2 font-semibold cursor-pointer">
                            <input type="checkbox" id="edit_fase_activa" name="activa" value="1" class="rounded text-teal-600">
                            <span>Fase Activa en Portal y Plataforma</span>
                        </label>
                    </div>
                    <div class="ri-modal-footer flex items-center justify-between gap-3 px-6 py-3.5 border-t border-slate-200 dark:border-slate-700 shrink-0">
                        <button type="button" data-accion-convocatoria="cerrar-editar-fase" class="ri-btn ri-btn-secondary text-xs cursor-pointer">Cancelar</button>
                        <button type="submit" id="btnGuardarFaseEditada" class="ri-btn ri-btn-primary text-xs px-4 py-2 cursor-pointer shadow-md">Guardar Fase</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- MODAL: CREAR / EDITAR HITO DEL CALENDARIO --}}
        <div id="modalEditarHito" class="hidden fixed inset-0 z-50 bg-slate-900/70 backdrop-blur-xs items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="tituloModalEditarHito">
            <div class="ri-modal-shell w-full max-w-xl rounded-2xl bg-[var(--ri-card-bg)] border border-slate-200 dark:border-slate-700 shadow-2xl max-h-[92vh] overflow-hidden flex flex-col text-slate-800 dark:text-slate-100">
                <div class="ri-modal-header flex items-center justify-between gap-3 px-6 py-3.5 border-b border-slate-200 dark:border-slate-700 shrink-0">
                    <div>
                        <h4 id="tituloModalEditarHito" class="text-sm font-black uppercase tracking-wide text-slate-800 dark:text-white">Editar Hito del Calendario</h4>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Actualiza fechas y descripción publicadas en el cronograma oficial</p>
                    </div>
                    <button type="button" data-accion-convocatoria="cerrar-editar-hito" aria-label="Cerrar"
                            class="ri-modal-close h-8 w-8 rounded-lg border border-slate-300 dark:border-slate-600 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer flex items-center justify-center">
                        <i class="fas fa-times text-xs" aria-hidden="true"></i>
                    </button>
                </div>
                <form id="formEditarHito" class="flex flex-col flex-1 min-h-0">
                    <div class="p-6 space-y-3 overflow-y-auto flex-1 text-xs">
                        <input type="hidden" id="edit_hito_conv" name="codigo_convocatoria" value="{{ $codigoConvEfectiva }}">
                        <input type="hidden" id="edit_hito_codigo" name="codigo_hito" value="">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label for="edit_hito_orden" class="ri-label block font-semibold mb-1">Orden *</label>
                                <input type="number" id="edit_hito_orden" name="orden" min="1" max="99" value="1" required class="ri-input w-full text-xs font-mono">
                            </div>
                            <div class="sm:col-span-2">
                                <label for="edit_hito_fecha_texto" class="ri-label block font-semibold mb-1">Etiqueta Visible de Fechas</label>
                                <input type="text" id="edit_hito_fecha_texto" name="fecha_texto" maxlength="100" placeholder="Ej. 05 may - 20 may 2027" class="ri-input w-full text-xs">
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="edit_hito_inicio" class="ri-label block font-semibold mb-1">Fecha y Hora de Inicio *</label>
                                <input type="datetime-local" id="edit_hito_inicio" name="fecha_inicio" required class="ri-input w-full text-xs">
                            </div>
                            <div>
                                <label for="edit_hito_fin" class="ri-label block font-semibold mb-1">Fecha y Hora de Cierre *</label>
                                <input type="datetime-local" id="edit_hito_fin" name="fecha_fin" required class="ri-input w-full text-xs">
                            </div>
                        </div>
                        <div>
                            <label for="edit_hito_actividad" class="ri-label block font-semibold mb-1">Actividad Oficial *</label>
                            <input type="text" id="edit_hito_actividad" name="actividad" required maxlength="255" class="ri-input w-full text-xs">
                        </div>
                        <div>
                            <label for="edit_hito_sede" class="ri-label block font-semibold mb-1">Sede o Canal de Atención</label>
                            <input type="text" id="edit_hito_sede" name="sede_canal" maxlength="150" placeholder="Ej. Plataforma en Línea / Campus ITNN" class="ri-input w-full text-xs">
                        </div>
                    </div>
                    <div class="ri-modal-footer flex items-center justify-between gap-3 px-6 py-3.5 border-t border-slate-200 dark:border-slate-700 shrink-0">
                        <button type="button" data-accion-convocatoria="cerrar-editar-hito" class="ri-btn ri-btn-secondary text-xs cursor-pointer">Cancelar</button>
                        <button type="submit" id="btnGuardarHitoConv" class="ri-btn ri-btn-primary text-xs px-4 py-2 cursor-pointer shadow-md">Guardar Hito</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
