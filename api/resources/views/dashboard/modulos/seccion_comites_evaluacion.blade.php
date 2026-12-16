{{--
    SPEC-035: Módulo Operativo de Conformación de Comités de Evaluación — Reto Iguana ITNN
    Gestiona Presidencia, Coordinación General, Comités por Eje Temático y Jueces Evaluadores,
    respetando la regla de exclusión de plantel y sincronizando asignación ABAC de ejes.
    100 % Heroicons v2.0.0, CSP-Safe y conectado a BD (CQRS).
--}}
@php
    $usuarioCom = $user ?? (auth('web')->user() ?? auth('api')->user());
    $rbacCom = app(\App\Services\Rbac\RbacAutorizacionService::class);
    $rolCom = $rbacCom->obtenerRolEfectivo($usuarioCom);
    $puedeGestionarComite = in_array($rolCom, ['SUPER_ADMIN', 'ADM', 'DIR_ITNN', 'SUB_ACAD', 'COMITE_CB'], true)
        || $rbacCom->tienePermiso($usuarioCom, 'comites.manage');
@endphp

<div class="space-y-5" id="moduloComitesEvaluacion"
     data-api-datos="{{ route('dashboard.comites.datos') }}"
     data-api-guardar="{{ route('dashboard.comites.guardar') }}"
     data-api-desactivar="{{ route('dashboard.comites.desactivar') }}"
     data-puede-gestionar="{{ $puedeGestionarComite ? '1' : '0' }}">

    {{-- Encabezado --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <span class="ri-section-kicker">Gobernanza Académica y Jurado</span>
            <h2 class="ri-section-title text-lg sm:text-xl">Conformación de Comités de Evaluación</h2>
            <p class="ri-help">Integra el Comité General y los jurados por eje temático garantizando la regla de exclusión de plantel y autorización automática de ejes.</p>
        </div>
        <div class="flex items-center gap-2 shrink-0 flex-wrap">
            @if($puedeGestionarComite)
                <button type="button" data-comite-action="abrir-form" class="ri-btn ri-btn-primary text-xs px-3.5 py-2 font-black inline-flex items-center gap-1.5 cursor-pointer">
                    <x-ui.heroicon name="plus" class="w-4 h-4" />
                    <span>Agregar Integrante</span>
                </button>
            @endif
            <x-ui.action-icon icon="arrow-path" label="Actualizar comités" data-comite-action="refresh" />
        </div>
    </div>

    <div id="comiteStatusBar" class="hidden p-3 rounded-xl text-xs font-bold border border-teal-200 bg-teal-50 text-teal-900"></div>

    {{-- Indicadores KPI --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="ri-card p-4">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Integrantes Activos</span>
            <p id="comiteKpiActivos" class="text-2xl font-black text-[#11244D] dark:text-white mt-1">0</p>
        </div>
        <div class="ri-card p-4">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Comité General</span>
            <p id="comiteKpiGeneral" class="text-2xl font-black text-teal-700 dark:text-teal-300 mt-1">0</p>
        </div>
        <div class="ri-card p-4">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Jurados por Eje</span>
            <p id="comiteKpiPorEje" class="text-2xl font-black text-amber-600 dark:text-amber-300 mt-1">0</p>
        </div>
        <div class="ri-card p-4">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Exclusión de Plantel</span>
            <p class="text-xs font-extrabold text-emerald-700 dark:text-emerald-300 mt-2 inline-flex items-center gap-1">
                <x-ui.heroicon name="shield-check" class="w-4 h-4" />
                <span>Activa por adscripción</span>
            </p>
        </div>
    </div>

    {{-- Filtros de Convocatoria y Eje --}}
    <div class="ri-card p-4">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end text-xs">
            <div class="md:col-span-5">
                <label for="comiteFiltroConvocatoria" class="ri-label font-bold block mb-1">Convocatoria</label>
                <div class="ri-input-icon-wrap">
                    <span class="ri-input-icon-slot" aria-hidden="true"><x-ui.heroicon name="calendar" class="w-4 h-4" /></span>
                    <select id="comiteFiltroConvocatoria" class="ri-select ri-input-with-icon w-full text-xs font-bold"></select>
                </div>
            </div>
            <div class="md:col-span-4">
                <label for="comiteFiltroEje" class="ri-label font-bold block mb-1">Ámbito / Eje Temático</label>
                <div class="ri-input-icon-wrap">
                    <span class="ri-input-icon-slot" aria-hidden="true"><x-ui.heroicon name="funnel" class="w-4 h-4" /></span>
                    <select id="comiteFiltroEje" class="ri-select ri-input-with-icon w-full text-xs font-bold">
                        <option value="TODOS">Todos los comités y ejes</option>
                        <option value="GENERAL">Comité General Institucional</option>
                    </select>
                </div>
            </div>
            <div class="md:col-span-3">
                <label for="comiteBuscarInput" class="ri-label font-bold block mb-1">Buscar integrante</label>
                <div class="ri-input-icon-wrap">
                    <span class="ri-input-icon-slot" aria-hidden="true"><x-ui.heroicon name="magnifying-glass" class="w-4 h-4" /></span>
                    <input type="search" id="comiteBuscarInput" class="ri-input ri-input-with-icon w-full text-xs" placeholder="Nombre, CURP o cargo...">
                </div>
            </div>
        </div>
    </div>

    {{-- Formulario Plegable de Alta / Edición de Integrante --}}
    @if($puedeGestionarComite)
        <div id="comiteFormCard" class="hidden ri-card p-5 border-2 border-teal-200 dark:border-teal-800 space-y-4">
            <div class="flex items-center justify-between gap-2 pb-2 border-b border-[var(--ri-border-subtle)]">
                <div>
                    <h3 id="comiteFormTitulo" class="text-sm font-black uppercase tracking-wider text-slate-900 dark:text-white">Registrar Integrante del Comité</h3>
                    <p class="text-[11px] ri-text-soft">Si asignas un eje temático, el sistema sincroniza automáticamente el permiso de eje y registra su plantel de procedencia para exclusión.</p>
                </div>
                <x-ui.action-icon icon="x-mark" label="Cerrar formulario" data-comite-action="cerrar-form" />
            </div>

            <form id="formComiteIntegrante" class="grid grid-cols-1 sm:grid-cols-12 gap-3 text-xs">
                <div class="sm:col-span-6">
                    <label for="comitePersonaSelect" class="ri-label font-bold block mb-1">Integrante (Personal ITNN / Evaluador) *</label>
                    <div class="ri-input-icon-wrap">
                        <span class="ri-input-icon-slot" aria-hidden="true"><x-ui.heroicon name="user" class="w-4 h-4" /></span>
                        <select id="comitePersonaSelect" class="ri-select ri-input-with-icon w-full text-xs font-bold" required></select>
                    </div>
                </div>
                <div class="sm:col-span-6">
                    <label for="comiteCargoSelect" class="ri-label font-bold block mb-1">Cargo en el Comité *</label>
                    <div class="ri-input-icon-wrap">
                        <span class="ri-input-icon-slot" aria-hidden="true"><x-ui.heroicon name="shield-check" class="w-4 h-4" /></span>
                        <select id="comiteCargoSelect" class="ri-select ri-input-with-icon w-full text-xs font-bold" required></select>
                    </div>
                </div>
                <div class="sm:col-span-4">
                    <label for="comiteEjeSelect" class="ri-label font-bold block mb-1">Eje Temático (Opcional)</label>
                    <div class="ri-input-icon-wrap">
                        <span class="ri-input-icon-slot" aria-hidden="true"><x-ui.heroicon name="academic-cap" class="w-4 h-4" /></span>
                        <select id="comiteEjeSelect" class="ri-select ri-input-with-icon w-full text-xs">
                            <option value="">Comité General (Sin eje único)</option>
                        </select>
                    </div>
                </div>
                <div class="sm:col-span-2">
                    <label for="comiteGradoInput" class="ri-label font-bold block mb-1">Grado *</label>
                    <input type="text" id="comiteGradoInput" class="ri-input w-full text-xs font-bold" value="M.C." maxlength="25" required>
                </div>
                <div class="sm:col-span-4">
                    <label for="comiteDeptoInput" class="ri-label font-bold block mb-1">Adscripción / Departamento *</label>
                    <input type="text" id="comiteDeptoInput" class="ri-input w-full text-xs" value="Depto. de Ciencias Básicas ITNN" maxlength="120" required>
                </div>
                <div class="sm:col-span-2">
                    <label for="comiteOrdenInput" class="ri-label font-bold block mb-1">Orden Firma</label>
                    <input type="number" id="comiteOrdenInput" class="ri-input w-full text-xs font-mono" value="1" min="1" max="99">
                </div>

                <div class="sm:col-span-12 flex items-center justify-end gap-2 pt-2 border-t border-[var(--ri-border-subtle)]">
                    <button type="button" data-comite-action="cerrar-form" class="ri-btn ri-btn-outline text-xs px-4 py-2 font-bold cursor-pointer">Cancelar</button>
                    <button type="submit" class="ri-btn ri-btn-primary text-xs px-5 py-2 font-black cursor-pointer">Guardar Integrante</button>
                </div>
            </form>
        </div>
    @endif

    {{-- DataGrid de Integrantes --}}
    <div class="ri-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 dark:bg-slate-800/70 border-b border-[var(--ri-border)] text-[11px] uppercase tracking-wider text-slate-600 dark:text-slate-300">
                        <th class="px-4 py-3 font-black">Integrante y Rol</th>
                        <th class="px-4 py-3 font-black">Cargo en Comité</th>
                        <th class="px-4 py-3 font-black">Ámbito / Eje</th>
                        <th class="px-4 py-3 font-black">Plantel Adscrito (Exclusión)</th>
                        <th class="px-4 py-3 font-black text-center">Estatus</th>
                        <th class="px-4 py-3 font-black text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody id="comiteTablaBody" class="divide-y divide-[var(--ri-border-subtle)]">
                    <tr>
                        <td colspan="6" class="px-4 py-6 text-center text-slate-500">Cargando conformación de comités...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
