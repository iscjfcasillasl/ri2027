<div class="space-y-4" id="moduloHorariosEjes" data-module-init="horarios-ejes">
    @php
        $rolHorario = strtoupper((string) ($user?->codigo_rol ?? $rol ?? ''));
        $puedeGestionarHorarios = in_array($rolHorario, ['SUPER_ADMIN', 'ADM', 'SUB_ACAD', 'DPTO_ACAD', 'DIR_ITNN'], true);
        $convActivaHor = collect($convocatoriasCat ?? [])->firstWhere('activo', 1) ?? collect($convocatoriasCat ?? [])->first();
        $codigoConvDefault = (string) ($convActivaHor->codigo_convocatoria ?? 'CONV2027');
        $fasesHorarios = collect($fasesConvocatoriaActiva ?? []);
        if ($fasesHorarios->isEmpty()) {
            try {
                $fasesHorarios = \Illuminate\Support\Facades\DB::table('vw_fases_convocatoria')
                    ->where('codigo_convocatoria', $codigoConvDefault)
                    ->orderBy('numero_fase')
                    ->get();
            } catch (\Throwable) {
                $fasesHorarios = collect();
            }
        }
        $faseHorDefault = $fasesHorarios->first();
        $minHorDefault = $faseHorDefault && !empty($faseHorDefault->fecha_inicio) ? \Carbon\Carbon::parse($faseHorDefault->fecha_inicio)->format('Y-m-d\T08:00') : now()->format('Y-m-d\T08:00');
        $maxHorDefault = $faseHorDefault && !empty($faseHorDefault->fecha_fin) ? \Carbon\Carbon::parse($faseHorDefault->fecha_fin)->format('Y-m-d\T20:00') : now()->addDays(5)->format('Y-m-d\T20:00');
    @endphp

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="ri-section-title text-lg sm:text-xl">Horarios y Ventanas de Aplicación por Escuela</h2>
            <span class="sr-only">Horarios y Ventanas de Aplicación por Plantel</span>
            <p class="ri-help">Administración global o por bachillerato de ventanas de examen dentro de las fechas de cada fase, y gestión del catálogo de ejes temáticos de evaluación.</p>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <span class="ri-badge ri-badge-primary">{{ count($horariosVentanas ?? []) }} ventanas registradas</span>
            <span class="ri-badge ri-badge-accent">{{ count($ejesTodos ?? []) }} ejes temáticos</span>
        </div>
    </div>

    {{-- Nav-Tabs Oficiales Globales + Heroicons acoplados al cuerpo (PLA-154) --}}
    <div class="bs-tabs-coupled">
    <ul class="bs-nav-tabs" id="horariosWizardTabs" role="tablist">
        <li class="bs-tab-item">
            <button type="button" data-horarios-tab="ventanas" role="tab" aria-selected="true"
                class="horarios-wiz-tab bs-tab bs-tab-active whitespace-nowrap">
                <span class="size-4 inline-flex items-center justify-center shrink-0">
                    @include('partials.heroicons.clock', ['solid' => false])
                </span>
                <span>1. Ventanas de Aplicación (Global o Plantel)</span>
            </button>
        </li>
        <li class="bs-tab-item">
            <button type="button" data-horarios-tab="ejes" role="tab" aria-selected="false"
                class="horarios-wiz-tab bs-tab bs-tab-inactive whitespace-nowrap">
                <span class="size-4 inline-flex items-center justify-center shrink-0">
                    @include('partials.heroicons.academic-cap', ['solid' => false])
                </span>
                <span>2. Catálogo de Ejes Temáticos</span>
            </button>
        </li>
    </ul>

    {{-- TAB 1: VENTANAS DE APLICACIÓN --}}
    <div id="tabHorariosVentanas" class="bs-tab-panel-wrapper space-y-4">
        @if($puedeGestionarHorarios)
            <div class="ri-card p-5 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-200 dark:border-slate-800 pb-3">
                    <div class="flex items-center gap-2 font-black text-sm ri-text">
                        <span class="text-teal-600 dark:text-teal-400">@include('partials.heroicons.clock', ['solid' => false])</span>
                        <span id="lblFormVentanaTitulo">Configurar / Editar Ventana de Aplicación</span>
                    </div>
                    <button type="button" id="btnLimpiarFormVentana" class="ri-btn ri-btn-outline text-xs px-3 py-1.5 cursor-pointer">
                        Nueva Ventana
                    </button>
                </div>

                <form id="formGestionVentana" class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-12 gap-3 text-xs items-end">
                    <input type="hidden" id="win_codigo_ventana" value="">

                    <div class="lg:col-span-2">
                        <label for="win_codigo_convocatoria" class="ri-label block font-semibold mb-1">Convocatoria <span class="text-red-500">*</span></label>
                        <select id="win_codigo_convocatoria" required class="ri-select w-full text-xs">
                            @forelse($convocatoriasCat ?? [] as $cItem)
                                @if(empty($cItem->es_cerrada))
                                    <option value="{{ $cItem->codigo_convocatoria }}" {{ $cItem->codigo_convocatoria === $codigoConvDefault ? 'selected' : '' }}>
                                        {{ $cItem->codigo_convocatoria }} ({{ $cItem->anio ?? date('Y') }})
                                    </option>
                                @endif
                            @empty
                                <option value="CONV2027">CONV2027</option>
                            @endforelse
                        </select>
                    </div>

                    <div class="lg:col-span-2">
                        <label for="win_codigo_fase" class="ri-label block font-semibold mb-1">Fase Oficial <span class="text-red-500">*</span></label>
                        <select id="win_codigo_fase" class="ri-select w-full text-xs">
                            @forelse($fasesHorarios as $fH)
                                <option value="{{ $fH->codigo_fase }}"
                                        data-inicio="{{ \Carbon\Carbon::parse($fH->fecha_inicio)->format('Y-m-d\T00:00') }}"
                                        data-fin="{{ \Carbon\Carbon::parse($fH->fecha_fin)->format('Y-m-d\T23:59') }}">
                                    {{ $fH->nombre ?? $fH->codigo_fase }} ({{ \Carbon\Carbon::parse($fH->fecha_inicio)->format('d/m') }}-{{ \Carbon\Carbon::parse($fH->fecha_fin)->format('d/m/Y') }})
                                </option>
                            @empty
                                <option value="FASE_1_VIRTUAL" data-inicio="2027-05-01T00:00" data-fin="2027-05-31T23:59">Fase 1 Virtual (01/05-31/05/2027)</option>
                                <option value="FASE_2_PRESENCIAL" data-inicio="2027-06-01T00:00" data-fin="2027-06-15T23:59">Fase 2 Presencial (01/06-15/06/2027)</option>
                            @endforelse
                        </select>
                    </div>

                    <div class="lg:col-span-2">
                        <label for="win_clave_plantel" class="ri-label block font-semibold mb-1">Alcance Escuela <span class="text-red-500">*</span></label>
                        <input type="search" id="win_buscar_plantel" placeholder="Buscar CCT, nombre o C.P..." class="ri-input w-full text-xs py-1 px-2 mb-1" autocomplete="off">
                        <select id="win_clave_plantel" required class="ri-select w-full text-xs">
                            <option value="GLOBAL">GLOBAL (Todas las escuelas)</option>
                            @foreach($plantelesCatalogo ?? [] as $plItem)
                                <option value="{{ $plItem->clave_plantel }}"
                                        data-search="{{ strtolower(($plItem->clave_plantel ?? '') . ' ' . ($plItem->nombre ?? '') . ' ' . ($plItem->codigo_postal ?? '')) }}">
                                    [{{ $plItem->clave_plantel }}] {{ $plItem->nombre }} @if(!empty($plItem->codigo_postal)) (C.P. {{ $plItem->codigo_postal }}) @endif
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="lg:col-span-2">
                        <label for="win_codigo_eje" class="ri-label block font-semibold mb-1">Eje Temático <span class="text-red-500">*</span></label>
                        <select id="win_codigo_eje" required class="ri-select w-full text-xs">
                            <option value="GLOBAL">GLOBAL (Todos los ejes)</option>
                            @foreach($ejesTodos ?? [] as $eItem)
                                <option value="{{ $eItem->codigo_eje }}">{{ $eItem->nombre }} ({{ $eItem->codigo_eje }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="lg:col-span-2">
                        <label for="win_fecha_apertura" class="ri-label block font-semibold mb-1">Apertura <span class="text-red-500">*</span></label>
                        <input type="datetime-local" id="win_fecha_apertura" required value="{{ $minHorDefault }}" class="ri-input w-full text-xs">
                    </div>

                    <div class="lg:col-span-2">
                        <label for="win_fecha_cierre" class="ri-label block font-semibold mb-1">Cierre <span class="text-red-500">*</span></label>
                        <div class="flex gap-2">
                            <input type="datetime-local" id="win_fecha_cierre" required value="{{ $maxHorDefault }}" class="ri-input w-full text-xs">
                            <input type="hidden" id="win_tolerancia" value="15">
                            <button type="submit" id="btnGuardarVentana" class="ri-btn ri-btn-primary text-xs px-3 shrink-0 cursor-pointer">
                                Guardar
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        @endif

        <div class="ri-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="ri-table">
                    <thead>
                        <tr>
                            <th>Apertura y Cierre</th>
                            <th>Alcance Plantel / Subsistema</th>
                            <th>Eje Temático</th>
                            <th>Tolerancia</th>
                            <th class="text-center">Estatus</th>
                            @if($puedeGestionarHorarios)
                                <th class="text-center">Acciones</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody data-ri-autolist="gridHorarios" data-ri-empty="No hay ventanas horarias configuradas para esta convocatoria todavía.">
                        @foreach($horariosVentanas ?? [] as $win)
                            @php
                                $estaActiva = (int) ($win->activo ?? 0) === 1;
                                $apIso = \Carbon\Carbon::parse($win->fecha_apertura)->format('Y-m-d\TH:i');
                                $ciIso = \Carbon\Carbon::parse($win->fecha_cierre)->format('Y-m-d\TH:i');
                            @endphp
                            <tr>
                                <td class="whitespace-nowrap">
                                    <span class="block font-bold ri-text-accent">{{ \Carbon\Carbon::parse($win->fecha_apertura)->format('d/m/Y H:i') }}</span>
                                    <span class="font-mono text-xs text-slate-500 dark:text-slate-400">Cierre: {{ \Carbon\Carbon::parse($win->fecha_cierre)->format('d/m/Y H:i') }}</span>
                                    <span class="block text-[10px] font-mono text-slate-400">{{ $win->codigo_convocatoria ?? 'CONV2027' }}</span>
                                </td>
                                <td>
                                    <span class="font-semibold text-slate-800 dark:text-slate-100 block">{{ $win->nombre_plantel ?: $win->clave_plantel }}</span>
                                    <span class="block text-xs text-slate-500 dark:text-slate-400">{{ $win->clave_plantel }} · {{ $win->codigo_subsistema ?: 'EMS' }}</span>
                                </td>
                                <td>
                                    <span class="ri-badge ri-badge-primary">{{ $win->nombre_eje ?: $win->codigo_eje }}</span>
                                </td>
                                <td class="font-mono text-xs text-slate-700 dark:text-slate-300">
                                    {{ (int) ($win->tolerancia_minutos ?? 15) }} min
                                </td>
                                <td class="text-center">
                                    @if(!$estaActiva)
                                        <span class="ri-badge ri-badge-muted">Desactivada</span>
                                    @elseif(!empty($win->ventana_abierta_ahora))
                                        <span class="ri-badge ri-badge-accent">Abierta Ahora</span>
                                    @else
                                        <span class="ri-badge ri-badge-gold">Programada</span>
                                    @endif
                                </td>
                                @if($puedeGestionarHorarios)
                                    <td class="text-center whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <button type="button"
                                                class="ri-btn ri-btn-secondary text-[11px] px-2.5 py-1 cursor-pointer js-editar-ventana"
                                                data-codigo="{{ $win->codigo_ventana_eje }}"
                                                data-conv="{{ $win->codigo_convocatoria ?? 'CONV2027' }}"
                                                data-plantel="{{ $win->clave_plantel }}"
                                                data-eje="{{ $win->codigo_eje }}"
                                                data-apertura="{{ $apIso }}"
                                                data-cierre="{{ $ciIso }}"
                                                data-tolerancia="{{ (int) ($win->tolerancia_minutos ?? 15) }}">
                                                Editar
                                            </button>
                                            <button type="button"
                                                class="ri-btn {{ $estaActiva ? 'ri-btn-outline' : 'ri-btn-primary' }} text-[11px] px-2.5 py-1 cursor-pointer js-conmutar-ventana"
                                                data-codigo="{{ $win->codigo_ventana_eje }}"
                                                data-nuevo-activo="{{ $estaActiva ? '0' : '1' }}">
                                                {{ $estaActiva ? 'Desactivar' : 'Activar' }}
                                            </button>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @include('partials.ri-datagrid-footer', ['gridId' => 'gridHorarios', 'etiqueta' => 'ventanas'])
        </div>
    </div>

    {{-- TAB 2: EJES TEMÁTICOS DE EVALUACIÓN --}}
    <div id="tabHorariosEjes" class="hidden bs-tab-panel-wrapper space-y-4">
        @if($puedeGestionarHorarios)
            <div class="ri-card p-5 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-200 dark:border-slate-800 pb-3">
                    <div class="flex items-center gap-2 font-black text-sm ri-text">
                        <span class="text-teal-600 dark:text-teal-400">@include('partials.heroicons.academic-cap', ['solid' => false])</span>
                        <span id="lblFormEjeTitulo">Agregar / Editar Eje Temático</span>
                    </div>
                    <button type="button" id="btnLimpiarFormEje" class="ri-btn ri-btn-outline text-xs px-3 py-1.5 cursor-pointer">
                        Nuevo Eje
                    </button>
                </div>

                <form id="formGestionEjeTematico" class="grid grid-cols-1 md:grid-cols-12 gap-3 text-xs items-end">
                    <div class="md:col-span-3">
                        <label for="eje_codigo" class="ri-label block font-semibold mb-1">Código Único <span class="text-red-500">*</span></label>
                        <input type="text" id="eje_codigo" maxlength="20" required pattern="[A-Za-z0-9_-]+" placeholder="Ej. ROB" class="ri-input w-full text-xs font-mono uppercase">
                    </div>
                    <div class="md:col-span-4">
                        <label for="eje_nombre" class="ri-label block font-semibold mb-1">Nombre del Eje Temático <span class="text-red-500">*</span></label>
                        <input type="text" id="eje_nombre" maxlength="100" required placeholder="Ej. Robótica y Automatización" class="ri-input w-full text-xs">
                    </div>
                    <div class="md:col-span-3">
                        <label for="eje_descripcion" class="ri-label block font-semibold mb-1">Descripción</label>
                        <input type="text" id="eje_descripcion" maxlength="255" placeholder="Alcance académico del eje..." class="ri-input w-full text-xs">
                    </div>
                    <div class="md:col-span-2 flex gap-2">
                        <button type="submit" id="btnGuardarEje" class="ri-btn ri-btn-primary text-xs px-4 py-2 w-full cursor-pointer">
                            Guardar Eje
                        </button>
                    </div>
                </form>
            </div>
        @endif

        <div class="ri-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="ri-table">
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Nombre del Eje Temático</th>
                            <th>Descripción</th>
                            <th class="text-center">Estado</th>
                            @if($puedeGestionarHorarios)
                                <th class="text-center">Acciones</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody data-ri-autolist="gridEjesTematicos" data-ri-empty="Sin ejes temáticos registrados.">
                        @foreach($ejesTodos ?? [] as $eje)
                            @php $ejeActivo = (int) ($eje->activo ?? 0) === 1; @endphp
                            <tr>
                                <td class="font-mono font-black text-teal-700 dark:text-teal-300">{{ $eje->codigo_eje }}</td>
                                <td class="font-bold text-slate-800 dark:text-slate-100">{{ $eje->nombre }}</td>
                                <td class="text-xs text-slate-600 dark:text-slate-400">{{ $eje->descripcion ?: 'Sin descripción registrada' }}</td>
                                <td class="text-center">
                                    <span class="ri-badge {{ $ejeActivo ? 'ri-badge-accent' : 'ri-badge-muted' }}">
                                        {{ $ejeActivo ? 'Activo' : 'Inactivo' }}
                                    </span>
                                </td>
                                @if($puedeGestionarHorarios)
                                    <td class="text-center whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <button type="button"
                                                class="ri-btn ri-btn-secondary text-[11px] px-2.5 py-1 cursor-pointer js-editar-eje"
                                                data-codigo="{{ $eje->codigo_eje }}"
                                                data-nombre="{{ $eje->nombre }}"
                                                data-descripcion="{{ $eje->descripcion ?? '' }}">
                                                Editar
                                            </button>
                                            <button type="button"
                                                class="ri-btn {{ $ejeActivo ? 'ri-btn-outline' : 'ri-btn-primary' }} text-[11px] px-2.5 py-1 cursor-pointer js-conmutar-eje"
                                                data-codigo="{{ $eje->codigo_eje }}"
                                                data-nuevo-activo="{{ $ejeActivo ? '0' : '1' }}">
                                                {{ $ejeActivo ? 'Desactivar' : 'Activar' }}
                                            </button>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @include('partials.ri-datagrid-footer', ['gridId' => 'gridEjesTematicos', 'etiqueta' => 'ejes'])
        </div>
    </div>
    </div>

    <script src="{{ asset('js/modulos/horarios-ejes.js') }}?v={{ file_exists(public_path('js/modulos/horarios-ejes.js')) ? filemtime(public_path('js/modulos/horarios-ejes.js')) : time() }}"></script>
</div>
