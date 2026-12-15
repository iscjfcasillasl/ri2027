{{-- PLA-119 / PLA-135 / PLA-152 / PLA-153: Ventanas Diferidas y Contingencias con Modales Estándar --}}
@php
    $rbacRep = app(\App\Services\Rbac\RbacAutorizacionService::class);
    $rolAct = $user ? $rbacRep->obtenerRolEfectivo($user) : strtoupper((string) ($rol ?? ''));
    $ambitoRep = $user ? $rbacRep->obtenerAmbitoEfectivo($user) : 'GLOBAL';
    $esAmbitoEscuelaReprog = $ambitoRep === 'SCHOOL'
        || in_array($rolAct, ['DIR_EMS', 'DIR_PLANT', 'COORD_EMS', 'COORD_PLANT', 'DOC_EMS'], true);
    $plantelActorReprog = $esAmbitoEscuelaReprog
        ? strtoupper(trim((string) ($rbacRep->obtenerPlantelAutorizado($user) ?? '')))
        : '';

    $esSubAcad = in_array($rolAct, ['SUPER_ADMIN', 'ADM', 'SUB_ACAD'], true);
    $esAutoridadVentana = in_array($rolAct, ['SUPER_ADMIN', 'ADM', 'SUB_ACAD', 'DPTO_ACAD', 'DIR_ITNN'], true);

    $convActivaRep = null;
    try {
        $convActivaRep = \Illuminate\Support\Facades\DB::table('vw_convocatorias_activas')
            ->where('activo', 1)
            ->orderByDesc('anio')
            ->first();
    } catch (\Throwable) {
        $convActivaRep = null;
    }
    $codigoConvActiva = (string) ($convActivaRep?->codigo_convocatoria ?? 'CONV2027');
    $nombreConvActiva = (string) ($convActivaRep?->nombre ?? 'Convocatoria Activa');
    $convIniBound = ! empty($convActivaRep?->fecha_inicio_inscripcion)
        ? \Carbon\Carbon::parse($convActivaRep->fecha_inicio_inscripcion)->format('Y-m-d')
        : '';
    $convFinBound = ! empty($convActivaRep?->fecha_evento)
        ? \Carbon\Carbon::parse($convActivaRep->fecha_evento)->format('Y-m-d')
        : '';

    $fasesDisponibles = collect($fasesConvocatoriaActiva ?? [])
        ->where('codigo_convocatoria', $codigoConvActiva)
        ->values();
    if ($fasesDisponibles->isEmpty()) {
        try {
            $fasesDisponibles = \Illuminate\Support\Facades\DB::table('vw_fases_convocatoria')
                ->where('codigo_convocatoria', $codigoConvActiva)
                ->orderBy('numero_fase')
                ->get();
        } catch (\Throwable) {
            $fasesDisponibles = collect();
        }
    }

    $fasesExamenDisponibles = $fasesDisponibles
        ->filter(static fn ($f): bool => (int) ($f->es_fase_examen ?? 1) === 1)
        ->values();
    if ($fasesExamenDisponibles->isEmpty()) {
        $fasesExamenDisponibles = $fasesDisponibles;
    }

    $ejesReprogCat = collect();
    try {
        $ejesReprogCat = \Illuminate\Support\Facades\DB::table('vw_cat_ejes_conocimiento_activos')
            ->orderBy('nombre')
            ->get(['codigo_eje', 'nombre']);
    } catch (\Throwable) {
        $ejesReprogCat = collect([
            (object) ['codigo_eje' => 'MAT', 'nombre' => 'Matemáticas'],
            (object) ['codigo_eje' => 'FIS', 'nombre' => 'Física'],
            (object) ['codigo_eje' => 'QUI', 'nombre' => 'Química'],
            (object) ['codigo_eje' => 'BIO', 'nombre' => 'Biología'],
            (object) ['codigo_eje' => 'ADM', 'nombre' => 'Económico - Administrativo'],
        ]);
    }

    $tiposContingenciaCat = collect($tiposContingenciaCatalogo ?? []);
    if ($tiposContingenciaCat->isEmpty()) {
        try {
            $tiposContingenciaCat = \Illuminate\Support\Facades\DB::table('vw_cat_tipos_contingencia')
                ->orderBy('orden')
                ->get(['codigo_tipo_contingencia', 'nombre', 'descripcion']);
        } catch (\Throwable) {
            $tiposContingenciaCat = collect([
                (object) ['codigo_tipo_contingencia' => 'FALLA_ELECTRICA', 'nombre' => 'Falla de Suministro Eléctrico', 'descripcion' => 'Interrupción del servicio eléctrico en el plantel o zona escolar.'],
                (object) ['codigo_tipo_contingencia' => 'FALLA_INTERNET', 'nombre' => 'Falla de Conectividad / Internet', 'descripcion' => 'Corte de enlace de internet o caída de red del proveedor.'],
                (object) ['codigo_tipo_contingencia' => 'CLIMA_EXTREMO', 'nombre' => 'Fenómeno Meteorológico / Clima Extremo', 'descripcion' => 'Lluvias intensas, tormentas o contingencias climáticas oficiales.'],
                (object) ['codigo_tipo_contingencia' => 'EMERGENCIA_SANITARIA', 'nombre' => 'Emergencia Sanitaria o Protección Civil', 'descripcion' => 'Disposición de autoridad sanitaria o evacuación preventiva.'],
                (object) ['codigo_tipo_contingencia' => 'INFRAESTRUCTURA', 'nombre' => 'Incidencia de Infraestructura / Cómputo', 'descripcion' => 'Falla mayor en laboratorio de cómputo o instalaciones.'],
                (object) ['codigo_tipo_contingencia' => 'EVENTO_INSTITUCIONAL', 'nombre' => 'Evento Institucional Oficial', 'descripcion' => 'Actividad oficial escolar previamente documentada.'],
                (object) ['codigo_tipo_contingencia' => 'OTRA_CONTINGENCIA', 'nombre' => 'Otra Contingencia Documentada', 'descripcion' => 'Causa extraordinaria distinta debidamente sustentada.'],
            ]);
        }
    }

    $reprogColeccion = collect($reprogramacionesLista ?? []);
    $evidenciasPorReprog = collect($evidenciasReprogramacion ?? [])->groupBy('codigo_reprogramacion');
    if ($evidenciasPorReprog->isEmpty() && $reprogColeccion->isNotEmpty()) {
        try {
            $codigosReprog = $reprogColeccion->pluck('codigo_reprogramacion')->filter()->unique()->values()->all();
            if ($codigosReprog !== []) {
                $evidenciasPorReprog = \Illuminate\Support\Facades\DB::table('vw_reprogramacion_evidencias')
                    ->whereIn('codigo_reprogramacion', $codigosReprog)
                    ->get()
                    ->groupBy('codigo_reprogramacion');
            }
        } catch (\Throwable) {
            $evidenciasPorReprog = collect();
        }
    }

    $mapaNombresFases = [];
    foreach ($fasesDisponibles as $fMapa) {
        $mapaNombresFases[(string) $fMapa->codigo_fase] = (string) ($fMapa->nombre ?? $fMapa->codigo_fase);
    }
    $mapaNombresFases['FASE1'] = $mapaNombresFases['FASE1LOC'] ?? 'Fase 1: Eliminatoria Local';
    $mapaNombresFases['FASE2'] = $mapaNombresFases['FASE2FIN'] ?? ($mapaNombresFases['FASE2ITNN'] ?? 'Fase 2: Gran Final');

    $nombrePlantelActor = $plantelActorReprog;
    if ($esAmbitoEscuelaReprog && $plantelActorReprog !== '') {
        try {
            $plRow = \Illuminate\Support\Facades\DB::table('vw_planteles_busqueda_completa')
                ->where('clave_plantel', $plantelActorReprog)
                ->first(['nombre']);
            if ($plRow && ! empty($plRow->nombre)) {
                $nombrePlantelActor = (string) $plRow->nombre;
            }
        } catch (\Throwable) {
            // Mantener clave del plantel como respaldo
        }
    }

    $primeraFase = $fasesExamenDisponibles->first();
    $minFaseDefault = $primeraFase && ! empty($primeraFase->fecha_inicio)
        ? \Carbon\Carbon::parse($primeraFase->fecha_inicio)->format('Y-m-d\T00:00')
        : '';
    $maxFaseDefault = $primeraFase && ! empty($primeraFase->fecha_fin)
        ? \Carbon\Carbon::parse($primeraFase->fecha_fin)->format('Y-m-d\T23:59')
        : '';
@endphp

<div id="moduloReprogramacionesVentanas"
     class="space-y-5"
     data-convocatoria="{{ $codigoConvActiva }}"
     data-conv-inicio="{{ $convIniBound }}"
     data-conv-fin="{{ $convFinBound }}">

    {{-- Encabezado limpio sin compresión horizontal + tira horizontal de fases de aplicación --}}
    <div class="ri-card p-5 space-y-3 border border-slate-200 dark:border-slate-700">
        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
            <div class="min-w-0 flex-1 space-y-1">
                <span class="ri-section-kicker">Operación Jornadas · Contingencias Institucionales</span>
                <h2 class="ri-section-title text-lg sm:text-xl flex items-center gap-2.5">
                    <span class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 bg-[var(--ri-accent-soft)] text-teal-700 dark:text-teal-300">
                        @include('partials.heroicons.clock', ['solid' => false])
                    </span>
                    <span class="min-w-0">Ventanas Diferidas por Escuela y Reprogramaciones</span>
                </h2>
                <p class="ri-help">Control de horarios escalonados dentro del periodo oficial de cada fase de evaluación ({{ $nombreConvActiva }}) y gestión de contingencias con evidencias documentales, dictamen en tres etapas y bitácora histórica.</p>
            </div>
            <div class="shrink-0 flex items-center gap-2">
                <button type="button" id="btnAbrirModalSolicitarReprog"
                        class="ri-btn ri-btn-secondary text-xs flex items-center gap-1.5 shadow-sm cursor-pointer">
                    <i class="fas fa-plus-circle text-current" aria-hidden="true"></i>
                    <span>Nueva Solicitud de Contingencia</span>
                </button>
            </div>
        </div>

        @if($fasesExamenDisponibles->isNotEmpty())
            <div class="flex flex-wrap items-center gap-2 pt-3 border-t border-slate-200/70 dark:border-slate-800">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mr-1">Fases de Aplicación:</span>
                @foreach($fasesExamenDisponibles as $fBadge)
                    <span class="ri-badge {{ !empty($fBadge->activa) ? 'ri-badge-accent' : 'ri-badge-primary' }} text-[11px]">
                        {{ $fBadge->nombre ?? 'Fase' }}: {{ \Carbon\Carbon::parse($fBadge->fecha_inicio)->format('d/m/Y') }} – {{ \Carbon\Carbon::parse($fBadge->fecha_fin)->format('d/m/Y') }}
                    </span>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Nav-Tabs oficiales acoplados para separar las 2 tablas (PLA-154) --}}
    <div class="bs-tabs-coupled">
    <ul class="bs-nav-tabs" id="reprogramacionesNavTabs" role="tablist" aria-label="Ventanas y reprogramaciones">
        <li class="bs-tab-item">
            <button type="button" role="tab" aria-selected="true" data-reprog-tab="ventanas"
                    class="reprog-main-tab bs-tab bs-tab-active whitespace-nowrap cursor-pointer">
                <span class="size-4 inline-flex items-center justify-center shrink-0">@include('partials.heroicons.clock', ['solid' => false])</span>
                <span>1. Programación de Ventanas ({{ count($ventanasPlantel ?? []) }})</span>
            </button>
        </li>
        <li class="bs-tab-item">
            <button type="button" role="tab" aria-selected="false" data-reprog-tab="solicitudes"
                    class="reprog-main-tab bs-tab bs-tab-inactive whitespace-nowrap cursor-pointer">
                <span class="size-4 inline-flex items-center justify-center shrink-0">@include('partials.heroicons.phone-arrow-up-right', ['solid' => false])</span>
                <span>2. Solicitudes de Contingencia ({{ $reprogColeccion->count() }})</span>
            </button>
        </li>
    </ul>

    {{-- TAB 1: Programación de Ventanas --}}
    <div id="panelReprogVentanas" class="bs-tab-panel-wrapper space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 border-b border-slate-200 dark:border-slate-800 pb-3">
            <div class="min-w-0 flex-1">
                <h3 class="ri-section-title text-sm flex items-center gap-2">
                    <span class="text-teal-700 dark:text-teal-300">@include('partials.heroicons.clock', ['solid' => false])</span>
                    <span>Programación de Ventanas Diferidas de Aplicación</span>
                </h3>
                <p class="text-[11px] ri-text-soft">Toda ventana programada debe ubicarse dentro del rango oficial de la fase de aplicación seleccionada.</p>
            </div>
            <span id="lblRangoFaseVentana" class="ri-badge ri-badge-accent text-[11px] font-mono shrink-0">
                @if($primeraFase)
                    Vigencia Fase: {{ \Carbon\Carbon::parse($primeraFase->fecha_inicio)->format('d/m/Y') }} al {{ \Carbon\Carbon::parse($primeraFase->fecha_fin)->format('d/m/Y') }}
                @else
                    Vigencia sujeta al calendario oficial vigente
                @endif
            </span>
        </div>

        @if($esAutoridadVentana)
            <form id="formNuevaVentanaEje" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end p-4 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 text-xs">
                <div class="lg:col-span-3 space-y-1">
                    <label for="venPlantel" class="ri-label">Bachillerato o Preparatoria *</label>
                    <input type="search" id="buscarPlantelVentanaInput" placeholder="Filtrar por CCT, nombre o C.P..."
                           class="ri-input text-xs py-1 px-2.5 mb-1" autocomplete="off" />
                    <select id="venPlantel" name="clave_plantel" required class="ri-select">
                        <option value="">-- Seleccionar escuela inscrita --</option>
                        @foreach($plantelesCatalogo ?? [] as $pl)
                            <option value="{{ $pl->clave_plantel }}"
                                    data-cp="{{ $pl->codigo_postal ?? '' }}"
                                    data-search="{{ strtolower(($pl->clave_plantel ?? '') . ' ' . ($pl->nombre ?? '') . ' ' . ($pl->codigo_postal ?? '') . ' ' . ($pl->codigo_subsistema ?? '')) }}">
                                {{ $pl->clave_plantel }} · {{ $pl->nombre }} @if(!empty($pl->codigo_postal)) (C.P. {{ $pl->codigo_postal }}) @endif
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="lg:col-span-2">
                    <label for="venFase" class="ri-label">Fase de Aplicación *</label>
                    <select id="venFase" name="codigo_fase" required class="ri-select">
                        @forelse($fasesExamenDisponibles as $fOpt)
                            <option value="{{ $fOpt->codigo_fase }}"
                                    data-inicio="{{ \Carbon\Carbon::parse($fOpt->fecha_inicio)->format('Y-m-d\T00:00') }}"
                                    data-fin="{{ \Carbon\Carbon::parse($fOpt->fecha_fin)->format('Y-m-d\T23:59') }}"
                                    data-label="{{ \Carbon\Carbon::parse($fOpt->fecha_inicio)->format('d/m/Y') }} al {{ \Carbon\Carbon::parse($fOpt->fecha_fin)->format('d/m/Y') }}">
                                {{ $fOpt->nombre ?? 'Fase de aplicación' }}
                            </option>
                        @empty
                            <option value="FASE1LOC" data-inicio="2027-05-05T00:00" data-fin="2027-05-20T23:59" data-label="05/05/2027 al 20/05/2027">Fase 1: Eliminatoria Local</option>
                        @endforelse
                    </select>
                </div>
                <div class="lg:col-span-2">
                    <label for="venEje" class="ri-label">Eje de Conocimiento *</label>
                    <select id="venEje" name="codigo_eje" required class="ri-select">
                        @foreach($ejesReprogCat as $eOpt)
                            <option value="{{ $eOpt->codigo_eje }}">{{ $eOpt->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="lg:col-span-2">
                    <label for="venApertura" class="ri-label">Apertura *</label>
                    <input type="datetime-local" id="venApertura" name="fecha_apertura" required
                           @if($minFaseDefault) min="{{ $minFaseDefault }}" @endif
                           @if($maxFaseDefault) max="{{ $maxFaseDefault }}" @endif
                           class="ri-input font-mono text-xs" />
                </div>
                <div class="lg:col-span-2">
                    <label for="venCierre" class="ri-label">Cierre *</label>
                    <input type="datetime-local" id="venCierre" name="fecha_cierre" required
                           @if($minFaseDefault) min="{{ $minFaseDefault }}" @endif
                           @if($maxFaseDefault) max="{{ $maxFaseDefault }}" @endif
                           class="ri-input font-mono text-xs" />
                </div>
                <div class="lg:col-span-1">
                    <button type="submit" class="ri-btn ri-btn-primary w-full text-xs cursor-pointer">
                        <i class="fas fa-clock text-current" aria-hidden="true"></i> Guardar
                    </button>
                </div>
            </form>
        @endif

        <div class="overflow-x-auto">
            <table class="ri-table text-xs">
                <thead>
                    <tr>
                        <th>Código</th>
                        <th>Bachillerato / Preparatoria</th>
                        <th>Eje Temático</th>
                        <th>Ventana Programada</th>
                        <th class="text-center">Tolerancia</th>
                    </tr>
                </thead>
                <tbody data-ri-autolist="gridVentanasEje" data-ri-empty="Sin ventanas diferidas configuradas.">
                    @foreach($ventanasPlantel ?? [] as $v)
                        <tr>
                            <td class="font-mono font-bold ri-text-accent">{{ $v->codigo_ventana_eje }}</td>
                            <td class="font-semibold text-slate-900 dark:text-slate-100">{{ $v->nombre_plantel ?? $v->clave_plantel }}</td>
                            <td><span class="ri-badge ri-badge-primary">{{ $v->nombre_eje ?? $v->codigo_eje }}</span></td>
                            <td class="font-mono text-slate-700 dark:text-slate-200">{{ $v->fecha_apertura }} → {{ $v->fecha_cierre }}</td>
                            <td class="text-center">{{ $v->tolerancia_minutos }} min</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @include('partials.ri-datagrid-footer', ['gridId' => 'gridVentanasEje', 'etiqueta' => 'ventanas'])
    </div>

    {{-- TAB 2: Solicitudes de Reprogramación --}}
    <div id="panelReprogSolicitudes" class="bs-tab-panel-wrapper space-y-4 hidden">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-slate-200 dark:border-slate-800 pb-3">
            <div class="min-w-0 flex-1">
                <h3 class="ri-section-title text-sm flex items-center gap-2">
                    <span class="text-amber-600 dark:text-amber-300">@include('partials.heroicons.phone-arrow-up-right', ['solid' => false])</span>
                    <span>Solicitudes de Reprogramación por Contingencia</span>
                </h3>
                <p class="text-[11px] ri-text-soft">Seguimiento integral: Solicitada → En revisión → Aprobada o Rechazada, con resguardo privado de evidencias y sincronización automática de ventanas al aprobar.</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="ri-table text-xs">
                <thead>
                    <tr>
                        <th>Folio / Incidencia</th>
                        <th>Plantel / Escuela</th>
                        <th>Tipos y Eje(s)</th>
                        <th>Fase / Ventana</th>
                        <th>Motivo y Evidencias</th>
                        <th class="text-center">Estatus</th>
                        <th>Acciones y Trazabilidad</th>
                    </tr>
                </thead>
                <tbody data-ri-autolist="gridReprogramaciones" data-ri-empty="No existen solicitudes de contingencia registradas.">
                    @foreach($reprogColeccion as $rep)
                        @php
                            $estadoCod = strtoupper((string) ($rep->codigo_estado ?? 'SOLICITADA'));
                            $estadoEtiqueta = match ($estadoCod) {
                                'EN_REVISION' => 'En revisión',
                                'APROBADA'    => 'Aprobada',
                                'RECHAZADA'   => 'Rechazada',
                                default       => 'Solicitada',
                            };
                            $estadoBadgeClass = match ($estadoCod) {
                                'EN_REVISION' => 'ri-badge-primary',
                                'APROBADA'    => 'ri-badge-accent',
                                'RECHAZADA'   => 'ri-badge-danger',
                                default       => 'ri-badge-gold',
                            };
                            $tiposNombres = array_values(array_filter(array_map('trim', explode(',', (string) ($rep->tipos_contingencia_nombres ?? '')))));
                            $ejesNombres = trim((string) ($rep->ejes_afectados_nombres ?? ''));
                            $etiquetaEjes = $ejesNombres !== '' ? $ejesNombres : (string) ($rep->nombre_eje ?? 'Todos los ejes');
                            $faseCodRep = (string) ($rep->codigo_fase ?? 'FASE1LOC');
                            $faseNombreRep = $mapaNombresFases[$faseCodRep] ?? $faseCodRep;
                            $evidenciasItem = $evidenciasPorReprog->get($rep->codigo_reprogramacion, collect());
                            $fechaSugeridaAprobar = ! empty($rep->fecha_propuesta_inicio)
                                ? \Carbon\Carbon::parse($rep->fecha_propuesta_inicio)->format('Y-m-d\TH:i')
                                : '';
                        @endphp
                        <tr>
                            <td class="align-top">
                                <div class="font-mono font-bold ri-text-accent">{{ $rep->codigo_reprogramacion }}</div>
                                @if(!empty($rep->fecha_incidencia))
                                    <div class="text-[10px] text-slate-600 dark:text-slate-300 mt-0.5">
                                        Incidencia: {{ \Carbon\Carbon::parse($rep->fecha_incidencia)->format('d/m/Y') }}
                                    </div>
                                @endif
                            </td>
                            <td class="align-top">
                                <div class="font-bold text-slate-900 dark:text-slate-100">{{ $rep->nombre_plantel ?? $rep->clave_plantel ?? $rep->nombre_alumno }}</div>
                                <div class="font-mono text-[10px] text-slate-600 dark:text-slate-300">
                                    {{ $rep->clave_plantel ? 'CCT: ' . $rep->clave_plantel : ($rep->curp_alumno ? 'CURP: ' . $rep->curp_alumno : '') }}
                                </div>
                            </td>
                            <td class="align-top space-y-1">
                                <div class="flex flex-wrap gap-1">
                                    @forelse($tiposNombres as $tNom)
                                        <span class="ri-badge ri-badge-muted text-[10px]">{{ $tNom }}</span>
                                    @empty
                                        <span class="ri-badge ri-badge-muted text-[10px]">Contingencia documentada</span>
                                    @endforelse
                                </div>
                                <div>
                                    <span class="ri-badge ri-badge-primary text-[10px] font-bold">{{ $etiquetaEjes }}</span>
                                </div>
                            </td>
                            <td class="align-top text-slate-700 dark:text-slate-200 space-y-0.5">
                                <div class="font-semibold">{{ $faseNombreRep }}</div>
                                @if(!empty($rep->folio_telefonico))
                                    <div class="font-mono text-[10px] text-slate-600 dark:text-slate-300">Ref.: {{ $rep->folio_telefonico }}</div>
                                @endif
                                @if(!empty($rep->fecha_propuesta_inicio))
                                    <div class="font-mono text-[10px] text-slate-600 dark:text-slate-300">
                                        Propuesta: {{ \Carbon\Carbon::parse($rep->fecha_propuesta_inicio)->format('d/m/Y H:i') }}
                                    </div>
                                @endif
                                @if(!empty($rep->fecha_nueva_asignada))
                                    <div class="font-mono text-[10px] text-teal-700 dark:text-teal-300 font-semibold">
                                        Autorizada: {{ \Carbon\Carbon::parse($rep->fecha_nueva_asignada)->format('d/m/Y H:i') }}
                                    </div>
                                @endif
                            </td>
                            <td class="align-top text-slate-700 dark:text-slate-200 max-w-xs space-y-1.5">
                                <p class="leading-snug">{{ $rep->motivo_solicitud }}</p>
                                @if(!empty($rep->desglose_afectacion))
                                    <p class="text-[10.5px] text-slate-500 dark:text-slate-300 line-clamp-2">{{ $rep->desglose_afectacion }}</p>
                                @endif
                                @if($evidenciasItem->isNotEmpty())
                                    <div class="flex flex-wrap gap-1 pt-0.5">
                                        @foreach($evidenciasItem as $ev)
                                            <a href="{{ url('/dashboard/contingencias/evidencia/' . $ev->codigo_evidencia) }}"
                                               target="_blank"
                                               rel="noopener noreferrer"
                                               class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md border border-slate-300 dark:border-slate-600 bg-slate-50 dark:bg-slate-800 text-[10px] font-semibold text-teal-700 dark:text-teal-300 hover:bg-teal-50 dark:hover:bg-slate-700 transition">
                                                <i class="fas fa-file-arrow-down text-[10px]" aria-hidden="true"></i>
                                                <span class="truncate max-w-[130px]">{{ $ev->nombre_original ?? 'Evidencia adjunta' }}</span>
                                            </a>
                                        @endforeach
                                    </div>
                                @else
                                    <span class="text-[10px] text-slate-500 dark:text-slate-400">Sin archivos adjuntos</span>
                                @endif
                            </td>
                            <td class="align-top text-center">
                                <span class="ri-badge {{ $estadoBadgeClass }}">{{ $estadoEtiqueta }}</span>
                            </td>
                            <td class="align-top">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <button type="button"
                                            data-codigo="{{ $rep->codigo_reprogramacion }}"
                                            class="btn-ver-historial-reprog ri-btn ri-btn-outline text-[11px] py-1 px-2 cursor-pointer"
                                            title="Ver historial de estados y evidencias">
                                        <i class="fas fa-history text-slate-700 dark:text-slate-200" aria-hidden="true"></i>
                                        <span>Historial</span>
                                    </button>

                                    @if($esSubAcad)
                                        @if($estadoCod === 'SOLICITADA')
                                            <button type="button"
                                                    data-codigo="{{ $rep->codigo_reprogramacion }}"
                                                    data-curp="{{ $rep->curp_alumno ?? '' }}"
                                                    data-fase="{{ $faseCodRep }}"
                                                    class="btn-iniciar-revision-reprog ri-btn ri-btn-secondary text-[11px] py-1 px-2 cursor-pointer"
                                                    title="Marcar solicitud en revisión">
                                                <i class="fas fa-magnifying-glass text-current" aria-hidden="true"></i>
                                                <span>Iniciar revisión</span>
                                            </button>
                                        @endif

                                        @if(in_array($estadoCod, ['SOLICITADA', 'EN_REVISION'], true))
                                            <button type="button"
                                                    data-codigo="{{ $rep->codigo_reprogramacion }}"
                                                    data-curp="{{ $rep->curp_alumno ?? '' }}"
                                                    data-fase="{{ $faseCodRep }}"
                                                    data-fecha-propuesta="{{ $fechaSugeridaAprobar }}"
                                                    data-plantel="{{ $rep->nombre_plantel ?? $rep->clave_plantel ?? '' }}"
                                                    class="btn-abrir-aprobar-reprog ri-btn ri-btn-primary text-[11px] py-1 px-2 cursor-pointer">
                                                <i class="fas fa-check text-current" aria-hidden="true"></i>
                                                <span>Aprobar</span>
                                            </button>
                                            <button type="button"
                                                    data-codigo="{{ $rep->codigo_reprogramacion }}"
                                                    data-curp="{{ $rep->curp_alumno ?? '' }}"
                                                    data-fase="{{ $faseCodRep }}"
                                                    data-plantel="{{ $rep->nombre_plantel ?? $rep->clave_plantel ?? '' }}"
                                                    class="btn-abrir-rechazar-reprog ri-btn ri-btn-outline text-[11px] py-1 px-2 text-rose-700 dark:text-rose-300 border-rose-300 dark:border-rose-700 hover:bg-rose-50 dark:hover:bg-rose-950/40 cursor-pointer">
                                                <i class="fas fa-ban text-current" aria-hidden="true"></i>
                                                <span>Rechazar</span>
                                            </button>
                                        @else
                                            <span class="inline-flex items-center gap-1 text-[10.5px] font-semibold {{ $estadoCod === 'APROBADA' ? 'text-emerald-700 dark:text-emerald-300' : 'text-rose-700 dark:text-rose-300' }}">
                                                <i class="fas {{ $estadoCod === 'APROBADA' ? 'fa-circle-check' : 'fa-circle-xmark' }}" aria-hidden="true"></i>
                                                <span>{{ $estadoCod === 'APROBADA' ? 'Ventana actualizada' : 'Cerrada' }}</span>
                                            </span>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @include('partials.ri-datagrid-footer', ['gridId' => 'gridReprogramaciones', 'etiqueta' => 'solicitudes'])
    </div>
    </div>

    {{-- MODAL OFICIAL ESTÁNDAR 3 PASOS: Nueva Solicitud de Contingencia --}}
    <div id="modalSolicitarReprogContingencia"
         class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-slate-900/70 backdrop-blur-xs hidden"
         role="dialog" aria-modal="true" aria-labelledby="tituloModalReprogContingencia">
        <div class="ri-modal-shell bg-[var(--ri-card-bg)] rounded-2xl shadow-2xl border border-slate-200 dark:border-slate-700 w-full max-w-3xl max-h-[92vh] overflow-hidden flex flex-col text-slate-800 dark:text-slate-100">
            <div class="ri-modal-header flex items-center justify-between gap-3 px-6 py-3.5 border-b border-slate-200 dark:border-slate-700 shrink-0">
                <div class="min-w-0">
                    <h3 id="tituloModalReprogContingencia" class="text-sm font-black uppercase tracking-wide text-slate-800 dark:text-white">
                        Nueva Solicitud de Contingencia
                    </h3>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">
                        El folio institucional se genera automáticamente por plantel y eje al registrar la solicitud
                    </p>
                </div>
                <button type="button" id="btnCerrarModalReprog" aria-label="Cerrar modal"
                        class="ri-modal-close h-8 w-8 rounded-lg border border-slate-300 dark:border-slate-600 text-slate-600 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer flex items-center justify-center shrink-0">
                    <i class="fas fa-times text-xs" aria-hidden="true"></i>
                </button>
            </div>

            <div class="ri-modal-tabs px-6 pt-3 bg-slate-50/70 dark:bg-slate-900/60 shrink-0">
                <ul class="bs-nav-tabs" id="modalReprogTabs" role="tablist" aria-label="Secciones de solicitud de contingencia">
                    <li class="bs-tab-item">
                        <button type="button" role="tab" aria-selected="true" data-modal-reprog-tab="alcance"
                                class="modal-reprog-tab bs-tab bs-tab-active whitespace-nowrap cursor-pointer">
                            <i class="fas fa-school text-xs" aria-hidden="true"></i>
                            <span>1. Plantel, Tipos y Ejes</span>
                        </button>
                    </li>
                    <li class="bs-tab-item">
                        <button type="button" role="tab" aria-selected="false" data-modal-reprog-tab="detalles"
                                class="modal-reprog-tab bs-tab bs-tab-inactive whitespace-nowrap cursor-pointer">
                            <i class="fas fa-calendar-days text-xs" aria-hidden="true"></i>
                            <span>2. Fase, Fechas y Desglose</span>
                        </button>
                    </li>
                    <li class="bs-tab-item">
                        <button type="button" role="tab" aria-selected="false" data-modal-reprog-tab="evidencias"
                                class="modal-reprog-tab bs-tab bs-tab-inactive whitespace-nowrap cursor-pointer">
                            <i class="fas fa-paperclip text-xs" aria-hidden="true"></i>
                            <span>3. Evidencias (Oficio / Imágenes)</span>
                        </button>
                    </li>
                </ul>
            </div>

            <form id="formSolicitarReprog" enctype="multipart/form-data" class="p-6 space-y-4 text-xs overflow-y-auto flex-1">
                {{-- TAB 1 MODAL: Plantel, Tipos y Ejes --}}
                <div id="panelModalReprogAlcance" class="space-y-4">
                    <div>
                        <label for="repPlantel" class="ri-label">Plantel Educativo *</label>
                        @if($esAmbitoEscuelaReprog)
                            <input type="hidden" id="repPlantel" name="clave_plantel" value="{{ $plantelActorReprog }}">
                            <div class="px-3 py-2.5 rounded-xl bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 font-semibold text-slate-800 dark:text-slate-100 flex items-center justify-between gap-2">
                                <span>{{ $plantelActorReprog }} · {{ $nombrePlantelActor }}</span>
                                <span class="ri-badge ri-badge-primary text-[10px]">Plantel Asignado</span>
                            </div>
                        @else
                            <select id="repPlantel" name="clave_plantel" required class="ri-select">
                                <option value="">-- Seleccionar plantel participante --</option>
                                @foreach($plantelesCatalogo ?? [] as $pl)
                                    <option value="{{ $pl->clave_plantel }}">{{ $pl->clave_plantel }} · {{ $pl->nombre }}</option>
                                @endforeach
                            </select>
                        @endif
                    </div>

                    <div class="space-y-2">
                        <span class="ri-label block">Tipo(s) de Contingencia *</span>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Marca una o varias causas que originaron la afectación en el plantel.</p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 pt-1">
                            @foreach($tiposContingenciaCat as $tOpt)
                                <label class="flex items-start gap-2.5 p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50 hover:border-teal-500/60 cursor-pointer">
                                    <input type="checkbox" name="tipos_contingencia[]" value="{{ $tOpt->codigo_tipo_contingencia }}"
                                           class="rep-tipo-check mt-0.5 rounded border-slate-300 dark:border-slate-600 text-teal-600">
                                    <span class="min-w-0">
                                        <span class="block font-bold text-slate-800 dark:text-slate-100">{{ $tOpt->nombre }}</span>
                                        @if(!empty($tOpt->descripcion))
                                            <span class="block text-[10.5px] text-slate-500 dark:text-slate-400 leading-snug">{{ $tOpt->descripcion }}</span>
                                        @endif
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="space-y-2">
                        <span class="ri-label block">Eje(s) Temático(s) Afectado(s) *</span>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Selecciona "Todos los Ejes" o marca uno o varios ejes específicos.</p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 pt-1">
                            <label class="flex items-center gap-2 p-2.5 rounded-xl border border-teal-300 bg-teal-50/70 dark:bg-teal-950/30 dark:border-teal-800 cursor-pointer font-bold text-slate-800 dark:text-slate-100">
                                <input type="checkbox" id="repEjeTodos" name="ejes[]" value="TODOS" checked class="rounded border-slate-300 dark:border-slate-600 text-teal-600">
                                <span>Todos los Ejes (Contingencia General)</span>
                            </label>
                            @foreach($ejesReprogCat as $eOpt)
                                <label class="flex items-center gap-2 p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/40 cursor-pointer text-slate-800 dark:text-slate-100">
                                    <input type="checkbox" name="ejes[]" value="{{ $eOpt->codigo_eje }}" class="rep-eje-check rounded border-slate-300 dark:border-slate-600 text-teal-600">
                                    <span>{{ $eOpt->nombre }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- TAB 2 MODAL: Fase, Fechas y Desglose --}}
                <div id="panelModalReprogDetalles" class="space-y-4 hidden">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="repFase" class="ri-label">Fase de Aplicación *</label>
                            <select id="repFase" name="codigo_fase" required class="ri-select">
                                @forelse($fasesExamenDisponibles as $fOpt)
                                    <option value="{{ $fOpt->codigo_fase }}"
                                            data-inicio="{{ \Carbon\Carbon::parse($fOpt->fecha_inicio)->format('Y-m-d') }}"
                                            data-fin="{{ \Carbon\Carbon::parse($fOpt->fecha_fin)->format('Y-m-d') }}">
                                        {{ $fOpt->nombre ?? 'Fase de aplicación' }} ({{ \Carbon\Carbon::parse($fOpt->fecha_inicio)->format('d/m/Y') }} – {{ \Carbon\Carbon::parse($fOpt->fecha_fin)->format('d/m/Y') }})
                                    </option>
                                @empty
                                    <option value="FASE1LOC" data-inicio="2027-05-05" data-fin="2027-05-20">Fase 1: Eliminatoria Local (05/05/2027 – 20/05/2027)</option>
                                    <option value="FASE2FIN" data-inicio="2027-06-17" data-fin="2027-06-18">Fase 2: Gran Final (17/06/2027 – 18/06/2027)</option>
                                @endforelse
                            </select>
                        </div>
                        <div>
                            <label for="repFechaIncidencia" class="ri-label">Fecha de la Incidencia *</label>
                            <input type="date" id="repFechaIncidencia" name="fecha_incidencia"
                                   @if($convIniBound) min="{{ $convIniBound }}" @endif
                                   @if($convFinBound) max="{{ $convFinBound }}" @endif
                                   class="ri-input font-mono" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="repFechaPropInicio" class="ri-label">Ventana Propuesta — Apertura</label>
                            <input type="datetime-local" id="repFechaPropInicio" name="fecha_propuesta_inicio"
                                   class="ri-input font-mono" />
                        </div>
                        <div>
                            <label for="repFechaPropFin" class="ri-label">Ventana Propuesta — Cierre</label>
                            <input type="datetime-local" id="repFechaPropFin" name="fecha_propuesta_fin"
                                   class="ri-input font-mono" />
                        </div>
                    </div>

                    <div>
                        <label for="repFolioTel" class="ri-label">Folio Incidencia ISP / Reporte CFE / Protección Civil</label>
                        <input type="text" id="repFolioTel" name="folio_telefonico" maxlength="40" placeholder="Ej. CFE-98745 o ISP-2027-01" class="ri-input font-mono" />
                    </div>

                    <div>
                        <label for="repMotivo" class="ri-label">Motivo Resumido de la Contingencia *</label>
                        <textarea id="repMotivo" name="motivo_solicitud" required minlength="10" maxlength="500" rows="2"
                                  placeholder="Describa brevemente la causa principal de la contingencia..."
                                  class="ri-input w-full"></textarea>
                    </div>

                    <div>
                        <label for="repDesglose" class="ri-label">Desglose Detallado de Afectación</label>
                        <textarea id="repDesglose" name="desglose_afectacion" maxlength="2000" rows="3"
                                  placeholder="Indique horarios del corte, laboratorios o grupos afectados, número aproximado de sustentantes y medidas tomadas..."
                                  class="ri-input w-full"></textarea>
                    </div>
                </div>

                {{-- TAB 3 MODAL: Evidencias (Oficio / Imágenes) --}}
                <div id="panelModalReprogEvidencias" class="space-y-4 hidden">
                    <div class="p-4 rounded-xl border border-dashed border-slate-300 dark:border-slate-600 bg-slate-50/70 dark:bg-slate-800/50 space-y-3">
                        <div class="flex items-start gap-3">
                            <span class="w-9 h-9 rounded-lg flex items-center justify-center shrink-0 bg-[var(--ri-accent-soft)] text-teal-700 dark:text-teal-300">
                                <i class="fas fa-upload text-sm" aria-hidden="true"></i>
                            </span>
                            <div class="min-w-0 flex-1 space-y-1">
                                <label for="repEvidencias" class="ri-label mb-0 cursor-pointer">Adjuntar Oficios o Evidencias Fotográficas</label>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                    Formatos permitidos: <strong>PDF, JPG, PNG o WEBP</strong>. Máximo <strong>5 archivos</strong> de hasta <strong>5 MB</strong> cada uno. Se resguardan en almacenamiento privado institucional.
                                </p>
                            </div>
                        </div>
                        <input type="file" id="repEvidencias" name="evidencias[]" multiple
                               accept=".pdf,.jpg,.jpeg,.png,.webp,application/pdf,image/jpeg,image/png,image/webp"
                               class="ri-input w-full cursor-pointer file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-[var(--ri-accent-soft)] file:text-teal-800 dark:file:text-teal-200" />
                    </div>

                    <div class="space-y-2">
                        <span class="ri-label block">Archivos preparados para envío</span>
                        <ul id="listaPreviewEvidencias" class="space-y-2 text-xs">
                            <li class="text-slate-500 dark:text-slate-400 italic">Aún no has seleccionado archivos adjuntos (opcional).</li>
                        </ul>
                    </div>
                </div>

                <div class="ri-modal-footer flex items-center justify-between gap-2 pt-3 border-t border-slate-200 dark:border-slate-800">
                    <button type="button" id="btnCancelarModalReprog" class="ri-btn ri-btn-outline text-xs cursor-pointer">
                        Cancelar
                    </button>
                    <div class="flex items-center gap-2">
                        <button type="button" id="btnModalReprogPrev" class="ri-btn ri-btn-outline text-xs hidden cursor-pointer">
                            ← Anterior
                        </button>
                        <button type="button" id="btnModalReprogNext" class="ri-btn ri-btn-secondary text-xs cursor-pointer">
                            Siguiente →
                        </button>
                        <button type="submit" id="btnEnviarSolicitudReprog" class="ri-btn ri-btn-primary text-xs hidden items-center gap-1.5 shadow-sm cursor-pointer">
                            <i class="fas fa-paper-plane text-current" aria-hidden="true"></i>
                            <span>Enviar Solicitud</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- MODAL OFICIAL ESTÁNDAR: Dictaminar Contingencia (Aprobar / Rechazar) --}}
    @if($esSubAcad)
        <div id="modalResolverReprogContingencia"
             class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-slate-900/70 backdrop-blur-xs hidden"
             role="dialog" aria-modal="true" aria-labelledby="tituloModalResolverReprog">
            <div class="ri-modal-shell bg-[var(--ri-card-bg)] rounded-2xl shadow-2xl border border-slate-200 dark:border-slate-700 w-full max-w-lg overflow-hidden flex flex-col text-slate-800 dark:text-slate-100">
                <div class="ri-modal-header flex items-center justify-between gap-3 px-6 py-3.5 border-b border-slate-200 dark:border-slate-700 shrink-0">
                    <div class="min-w-0">
                        <h3 id="tituloModalResolverReprog" class="text-sm font-black uppercase tracking-wide text-slate-800 dark:text-white">
                            Dictaminar Contingencia
                        </h3>
                        <p id="subtituloModalResolverReprog" class="text-[11px] text-slate-500 dark:text-slate-400">
                            Resolución oficial de Subdirección Académica
                        </p>
                    </div>
                    <button type="button" id="btnCerrarModalResolverReprog" aria-label="Cerrar modal"
                            class="ri-modal-close h-8 w-8 rounded-lg border border-slate-300 dark:border-slate-600 text-slate-600 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer flex items-center justify-center shrink-0">
                        <i class="fas fa-times text-xs" aria-hidden="true"></i>
                    </button>
                </div>

                <form id="formResolverReprog" class="p-6 space-y-4 text-xs">
                    <input type="hidden" id="resReprogCodigo" name="codigo_reprogramacion" value="">
                    <input type="hidden" id="resReprogCurp" name="curp_alumno" value="">
                    <input type="hidden" id="resReprogFase" name="codigo_fase" value="">
                    <input type="hidden" id="resReprogEstado" name="codigo_estado" value="APROBADA">

                    <div id="resReprogGrupoFecha" class="space-y-1">
                        <label for="resReprogFechaNueva" class="ri-label">Nueva Fecha y Hora Autorizada de Aplicación *</label>
                        <input type="datetime-local" id="resReprogFechaNueva" name="fecha_nueva_asignada" class="ri-input font-mono w-full" />
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Al aprobar, se actualizará automáticamente la ventana del plantel y los exámenes programados correspondientes.</p>
                    </div>

                    <div class="space-y-1">
                        <label for="resReprogObservaciones" id="lblResReprogObs" class="ri-label">Observaciones / Dictamen</label>
                        <textarea id="resReprogObservaciones" name="observaciones" rows="3" maxlength="1000"
                                  placeholder="Fundamente la resolución emitida por Subdirección Académica..."
                                  class="ri-input w-full"></textarea>
                    </div>

                    <div class="ri-modal-footer flex items-center justify-between gap-2 pt-3 border-t border-slate-200 dark:border-slate-800">
                        <button type="button" id="btnCancelarModalResolverReprog" class="ri-btn ri-btn-outline text-xs cursor-pointer">
                            Cancelar
                        </button>
                        <button type="submit" id="btnConfirmarResolverReprog" class="ri-btn ri-btn-primary text-xs cursor-pointer">
                            <i class="fas fa-check text-current" aria-hidden="true"></i>
                            <span>Confirmar Dictamen</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- MODAL OFICIAL ESTÁNDAR: Historial Inmutable de Cambios de Estado --}}
    <div id="modalHistorialReprogContingencia"
         class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-slate-900/70 backdrop-blur-xs hidden"
         role="dialog" aria-modal="true" aria-labelledby="tituloModalHistorialReprog">
        <div class="ri-modal-shell bg-[var(--ri-card-bg)] rounded-2xl shadow-2xl border border-slate-200 dark:border-slate-700 w-full max-w-2xl max-h-[90vh] overflow-hidden flex flex-col text-slate-800 dark:text-slate-100">
            <div class="ri-modal-header flex items-center justify-between gap-3 px-6 py-3.5 border-b border-slate-200 dark:border-slate-700 shrink-0">
                <div class="min-w-0">
                    <h3 id="tituloModalHistorialReprog" class="text-sm font-black uppercase tracking-wide text-slate-800 dark:text-white">
                        Historial de Cambios y Evidencias
                    </h3>
                    <p id="subtituloModalHistorialReprog" class="text-[11px] text-slate-500 dark:text-slate-400">
                        Bitácora inmutable de seguimiento de la contingencia
                    </p>
                </div>
                <button type="button" id="btnCerrarModalHistorialReprog" aria-label="Cerrar modal"
                        class="ri-modal-close h-8 w-8 rounded-lg border border-slate-300 dark:border-slate-600 text-slate-600 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer flex items-center justify-center shrink-0">
                    <i class="fas fa-times text-xs" aria-hidden="true"></i>
                </button>
            </div>

            <div class="p-6 space-y-4 overflow-y-auto flex-1 text-xs">
                <div id="historialResumenBox" class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 space-y-1"></div>

                <div class="space-y-2">
                    <h4 class="font-bold uppercase tracking-wider text-[11px] text-slate-600 dark:text-slate-300">Evidencias Documentales</h4>
                    <div id="historialEvidenciasLista" class="flex flex-wrap gap-2"></div>
                </div>

                <div class="space-y-2">
                    <h4 class="font-bold uppercase tracking-wider text-[11px] text-slate-600 dark:text-slate-300">Línea de Tiempo de Estados</h4>
                    <div id="historialTimelineLista" class="space-y-2"></div>
                </div>
            </div>

            <div class="ri-modal-footer flex items-center justify-end px-6 py-3 border-t border-slate-200 dark:border-slate-800 shrink-0">
                <button type="button" id="btnAceptarModalHistorialReprog" class="ri-btn ri-btn-outline text-xs cursor-pointer">
                    Cerrar
                </button>
            </div>
        </div>
    </div>
</div>

<script src="{{ asset('js/modulos/reprogramaciones.js') }}?v={{ filemtime(public_path('js/modulos/reprogramaciones.js')) }}"></script>
