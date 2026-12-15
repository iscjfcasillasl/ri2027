@php
    $rbacServiceLocal = $rbacService ?? app(\App\Services\Rbac\RbacAutorizacionService::class);
    $rolesLista = !empty($rolesGestion) ? $rolesGestion : $rbacServiceLocal->obtenerRolesGestion();
    $permisosListaFilas = !empty($permisosFilas) ? $permisosFilas : $rbacServiceLocal->obtenerPermisosCatalogoFilas();
    $modulosUnicos = array_values(array_unique(array_filter(array_map(
        static fn($p) => strtoupper((string) ($p->modulo ?? '')),
        is_array($permisosListaFilas) ? $permisosListaFilas : $permisosListaFilas->all()
    ))));
    sort($modulosUnicos);
    $totalRolesSistema = count(array_filter((array) $rolesLista, static fn($r) => !empty($r->es_sistema)));
    $totalRolesPersonalizados = count(array_filter((array) $rolesLista, static fn($r) => empty($r->es_sistema)));
@endphp

<div class="seccion-tipos-usuario space-y-5" id="moduloRolesYPermisos">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <span class="ri-section-kicker">Seguridad Institucional · Perfiles de Acceso por Cargo y Plantel</span>
            <h2 class="ri-section-title text-lg sm:text-xl">Roles y Permisos Institucionales en Filas</h2>
            <p class="ri-help">Visualización tabular paginada de roles y permisos: edita roles existentes, genera permisos personalizados y configura asignaciones por rol.</p>
        </div>
        <div class="flex items-center gap-2 shrink-0 flex-wrap">
            <span class="ri-badge ri-badge-primary font-bold">{{ count($rolesLista) }} roles</span>
            <span class="ri-badge ri-badge-accent font-bold">{{ $totalRolesSistema }} sistema</span>
            @if($totalRolesPersonalizados > 0)
                <span class="ri-badge ri-badge-gold font-bold">{{ $totalRolesPersonalizados }} personalizados</span>
            @endif
            <span class="ri-badge ri-badge-muted font-bold">{{ count($permisosListaFilas) }} permisos</span>
        </div>
    </div>

    <div class="bs-tabs-coupled">
    <ul class="bs-nav-tabs" role="tablist" aria-label="Roles y Permisos Institucionales">
        <li class="bs-tab-item">
            <button type="button" role="tab" aria-selected="true" data-accion="tab-rol" data-tab="catalogo" id="tabBtnRolesCatalogo"
                    class="bs-tab bs-tab-active whitespace-nowrap">
                <span class="size-4 inline-flex items-center justify-center shrink-0">@include('partials.heroicons.table-cells', ['solid' => false])</span>
                <span>Roles (En Filas)</span>
            </button>
        </li>
        <li class="bs-tab-item">
            <button type="button" role="tab" aria-selected="false" data-accion="tab-rol" data-tab="nuevo" id="tabBtnRolesNuevo"
                    class="bs-tab bs-tab-inactive whitespace-nowrap">
                <span class="size-4 inline-flex items-center justify-center shrink-0">@include('partials.heroicons.sparkles', ['solid' => false])</span>
                <span>Nuevo Rol Personalizado</span>
            </button>
        </li>
        <li class="bs-tab-item">
            <button type="button" role="tab" aria-selected="false" data-accion="tab-rol" data-tab="matriz" id="tabBtnRolesMatriz"
                    class="bs-tab bs-tab-inactive whitespace-nowrap">
                <span class="size-4 inline-flex items-center justify-center shrink-0">@include('partials.heroicons.key', ['solid' => false])</span>
                <span>Matriz de Permisos y Asignación</span>
            </button>
        </li>
        <li class="bs-tab-item">
            <button type="button" role="tab" aria-selected="false" data-accion="tab-rol" data-tab="simulador" id="tabBtnRolesSimulador"
                    class="bs-tab bs-tab-inactive whitespace-nowrap">
                <span class="size-4 inline-flex items-center justify-center shrink-0">@include('partials.heroicons.adjustments-horizontal', ['solid' => false])</span>
                <span>Simulador de Perfiles</span>
            </button>
        </li>
    </ul>

    <!-- PESTAÑA 1: ROLES EN FILAS PAGINADAS -->
    <div id="seccionRolesCatalogo" class="bs-tab-panel-wrapper space-y-4">
        <div class="ri-card p-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div class="flex-1 max-w-md">
                <label for="buscadorRolesFilas" class="sr-only">Buscar rol</label>
                <input type="text" id="buscadorRolesFilas" placeholder="Filtrar roles por código, nombre, ámbito o descripción..." class="ri-input text-xs" />
            </div>
            <button type="button" data-accion="tab-rol" data-tab="nuevo" class="ri-btn ri-btn-primary text-xs px-3.5 py-2 cursor-pointer">
                <i class="fas fa-plus mr-1"></i> Nuevo Rol Personalizado
            </button>
        </div>

        <div class="ri-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="ri-table text-xs w-full">
                    <thead>
                        <tr>
                            <th class="p-3 text-left">Código / Rol</th>
                            <th class="p-3 text-left">Descripción Funcional</th>
                            <th class="p-3 text-center">Tipo</th>
                            <th class="p-3 text-center">Ámbito</th>
                            <th class="p-3 text-center">Jerarquía</th>
                            <th class="p-3 text-center">Permisos / Usuarios</th>
                            <th class="p-3 text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--ri-border-subtle)]" data-ri-autolist="gridRolesRows" data-ri-search="buscadorRolesFilas" data-ri-empty="No hay roles que coincidan con el filtro.">
                        @foreach($rolesLista as $r)
                            @php $esSis = !empty($r->es_sistema); @endphp
                            <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition">
                                <td class="p-3 whitespace-nowrap">
                                    <div class="font-bold text-slate-900 dark:text-white">{{ $r->nombre }}</div>
                                    <div class="font-mono text-[10.5px] font-bold text-teal-700 dark:text-teal-300">{{ $r->codigo_rol }}</div>
                                </td>
                                <td class="p-3 max-w-sm">
                                    <p class="text-[11.5px] text-slate-600 dark:text-slate-300">{{ $r->descripcion ?: 'Sin descripción.' }}</p>
                                </td>
                                <td class="p-3 text-center">
                                    <span class="ri-badge {{ $esSis ? 'ri-badge-primary' : 'ri-badge-gold' }} text-[10px] font-black">
                                        {{ $esSis ? 'Sistema' : 'Personalizado' }}
                                    </span>
                                </td>
                                <td class="p-3 text-center font-mono font-bold text-teal-700 dark:text-teal-300">{{ $r->codigo_ambito }}</td>
                                <td class="p-3 text-center font-bold font-mono">{{ $r->jerarquia }}</td>
                                <td class="p-3 text-center">
                                    <span class="font-bold text-amber-600 dark:text-amber-400">{{ $r->total_permisos ?? 0 }}</span> perm.
                                    · <span class="font-semibold text-slate-600 dark:text-slate-300">{{ $r->total_usuarios ?? 0 }}</span> usr.
                                </td>
                                <td class="p-3 text-center whitespace-nowrap">
                                    <div class="flex items-center justify-center gap-1.5">
                                        <button type="button" data-accion="editar-rol"
                                                data-codigo-rol="{{ $r->codigo_rol }}"
                                                data-nombre="{{ $r->nombre }}"
                                                data-descripcion="{{ $r->descripcion }}"
                                                data-ambito="{{ $r->codigo_ambito }}"
                                                data-jerarquia="{{ $r->jerarquia }}"
                                                data-activo="{{ $r->activo ?? 1 }}"
                                                class="px-2.5 py-1 rounded-lg text-[10.5px] font-bold bg-indigo-50 dark:bg-indigo-950/40 text-indigo-700 dark:text-indigo-300 hover:bg-indigo-100 transition cursor-pointer"
                                                title="Editar rol">
                                            <i class="fas fa-pen-to-square mr-1"></i> Editar
                                        </button>
                                        <button type="button" data-accion="configurar-permisos-rol"
                                                data-codigo-rol="{{ $r->codigo_rol }}"
                                                class="px-2.5 py-1 rounded-lg text-[10.5px] font-bold bg-teal-50 dark:bg-teal-950/40 text-teal-700 dark:text-teal-300 hover:bg-teal-100 transition cursor-pointer"
                                                title="Asignar permisos en filas">
                                            <i class="fas fa-sliders mr-1"></i> Permisos
                                        </button>
                                        @if(!$esSis)
                                            <button type="button" data-accion="eliminar-rol"
                                                    data-codigo-rol="{{ $r->codigo_rol }}"
                                                    class="px-2 py-1 rounded-lg text-[10.5px] font-bold bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 hover:bg-rose-100 transition cursor-pointer"
                                                    title="Eliminar rol personalizado">
                                                <i class="fas fa-trash-can"></i>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @include('partials.ri-datagrid-footer', ['gridId' => 'gridRolesRows', 'etiqueta' => 'roles'])
        </div>
    </div>

    <!-- PESTAÑA 2: CREAR NUEVO ROL PERSONALIZADO -->
    <div id="seccionRolesNuevo" class="hidden bs-tab-panel-wrapper space-y-4">
        <div class="ri-card p-6 max-w-2xl mx-auto rounded-2xl">
            <div class="flex items-center gap-3 pb-4 mb-4 border-b border-[var(--ri-border-subtle)]">
                <div class="size-10 rounded-xl bg-teal-50 dark:bg-teal-950/50 text-teal-700 dark:text-teal-300 flex items-center justify-center text-lg">
                    <i class="fas fa-shield-halved"></i>
                </div>
                <div>
                    <h3 class="text-sm font-black text-slate-900 dark:text-white uppercase tracking-wider">Crear Nuevo Rol Personalizado</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Configuración institucional personalizada con código propio de rol.</p>
                </div>
            </div>
            <form id="formCrearRolPersonalizado" class="space-y-4 text-xs">
                <div>
                    <label for="inputNuevoCodigoRol" class="ri-label">Código del Rol (Mayúsculas y Guiones Bajos) *</label>
                    <input type="text" id="inputNuevoCodigoRol" name="codigo_rol" required maxlength="20" pattern="^[A-Z0-9_]+$" placeholder="Ej. ROL_TUTOR_EMS" class="ri-input text-xs font-mono uppercase font-bold" />
                </div>
                <div>
                    <label for="inputNuevoNombreRol" class="ri-label">Nombre Descriptivo *</label>
                    <input type="text" id="inputNuevoNombreRol" name="nombre" required maxlength="50" placeholder="Ej. Tutor de Acompañamiento STEM" class="ri-input text-xs font-semibold" />
                </div>
                <div>
                    <label for="inputNuevaDescripcionRol" class="ri-label">Descripción de Responsabilidades *</label>
                    <textarea id="inputNuevaDescripcionRol" name="descripcion" required maxlength="255" rows="3" class="ri-textarea text-xs"></textarea>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="selectNuevoAmbitoRol" class="ri-label">Ámbito *</label>
                        <select id="selectNuevoAmbitoRol" name="codigo_ambito" required class="ri-select text-xs font-bold">
                            <option value="GLOBAL">GLOBAL (Toda la plataforma)</option>
                            <option value="INSTITUTION">INSTITUTION (Sede ITNN)</option>
                            <option value="SCHOOL" selected>SCHOOL (Solo su Plantel EMS)</option>
                            <option value="AXIS">AXIS (Por Eje Temático STEM)</option>
                            <option value="OWN">OWN (Solo datos propios)</option>
                        </select>
                    </div>
                    <div>
                        <label for="inputNuevaJerarquiaRol" class="ri-label">Jerarquía (1 - 80) *</label>
                        <input type="number" id="inputNuevaJerarquiaRol" name="jerarquia" min="1" max="80" value="40" required class="ri-input text-xs font-bold font-mono" />
                    </div>
                </div>
                <div class="pt-3 flex justify-end gap-2 border-t border-[var(--ri-border-subtle)]">
                    <button type="button" data-accion="tab-rol" data-tab="catalogo" class="ri-btn ri-btn-outline text-xs cursor-pointer">Cancelar</button>
                    <button type="submit" id="btnSubmitCrearRol" class="ri-btn ri-btn-primary text-xs shadow-md flex items-center gap-1.5 cursor-pointer">
                        <i class="fas fa-check text-[var(--ri-gold)]"></i>
                        <span>Registrar Rol Personalizado</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- PESTAÑA 3: PERMISOS EN FILAS Y ASIGNACIÓN GRANULAR -->
    <div id="seccionRolesMatriz" class="hidden bs-tab-panel-wrapper space-y-4">
        <div class="ri-card p-4 space-y-3">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 pb-3 border-b border-[var(--ri-border-subtle)]">
                <div class="flex flex-wrap items-center gap-2.5">
                    <label for="selectRolParaMatriz" class="text-xs font-black uppercase tracking-wider text-slate-700 dark:text-slate-300">Rol a Configurar:</label>
                    <select id="selectRolParaMatriz" class="ri-select text-xs font-bold w-auto min-w-[240px]">
                        @foreach($rolesLista as $r)
                            <option value="{{ $r->codigo_rol }}">{{ $r->nombre }} ({{ $r->codigo_rol }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" data-accion="nuevo-permiso" class="ri-btn ri-btn-outline text-xs px-3 py-1.5 cursor-pointer">
                        <i class="fas fa-plus mr-1 text-teal-600 dark:text-teal-300"></i> Nuevo / Personalizar Permiso
                    </button>
                    <button type="button" data-accion="marcar-todos-permisos" data-estado="1" class="px-3 py-1.5 rounded-lg text-[11px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 cursor-pointer">
                        Marcar visibles
                    </button>
                    <button type="button" data-accion="marcar-todos-permisos" data-estado="0" class="px-3 py-1.5 rounded-lg text-[11px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 cursor-pointer">
                        Desmarcar visibles
                    </button>
                    <button type="button" id="btnGuardarPermisosMatriz" data-accion="guardar-permisos-rol" class="ri-btn ri-btn-primary px-4 py-1.5 text-xs font-bold cursor-pointer">
                        <i class="fas fa-floppy-disk mr-1"></i> Guardar Asignación al Rol
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                <div>
                    <label for="buscadorPermisosFilas" class="sr-only">Buscar permiso</label>
                    <input type="text" id="buscadorPermisosFilas" placeholder="Buscar permiso por código, nombre o rol..." class="ri-input text-xs" />
                </div>
                <div>
                    <label for="filtroModuloPermisosFilas" class="sr-only">Filtrar por módulo</label>
                    <select id="filtroModuloPermisosFilas" class="ri-select text-xs font-bold">
                        <option value="">Todos los Módulos</option>
                        @foreach($modulosUnicos as $modNom)
                            <option value="{{ $modNom }}">{{ $modNom }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <div class="ri-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="ri-table text-xs w-full">
                    <thead>
                        <tr>
                            <th class="p-3 text-center w-12">Asignar</th>
                            <th class="p-3 text-left">Código de Permiso</th>
                            <th class="p-3 text-left">Nombre y Descripción</th>
                            <th class="p-3 text-center">Módulo</th>
                            <th class="p-3 text-center">Ámbito</th>
                            <th class="p-3 text-left">Roles con Acceso</th>
                            <th class="p-3 text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody id="cuerpoTablaPermisosFilas" class="divide-y divide-[var(--ri-border-subtle)]" data-ri-autolist="gridPermisosFilas" data-ri-search="buscadorPermisosFilas" data-ri-empty="No se encontraron permisos con los filtros actuales.">
                        @foreach($permisosListaFilas as $perm)
                            <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition" data-modulo="{{ strtoupper((string) ($perm->modulo ?? '')) }}">
                                <td class="p-3 text-center">
                                    <input type="checkbox" value="{{ $perm->codigo_permiso }}" class="checkbox-permiso-fila rounded text-teal-700 border-slate-300" aria-label="Asignar {{ $perm->codigo_permiso }}" />
                                </td>
                                <td class="p-3 font-mono font-bold text-teal-800 dark:text-teal-300 whitespace-nowrap">{{ $perm->codigo_permiso }}</td>
                                <td class="p-3">
                                    <div class="font-bold text-slate-900 dark:text-white">{{ $perm->nombre }}</div>
                                    @if(!empty($perm->descripcion))
                                        <div class="text-[11px] text-slate-500">{{ $perm->descripcion }}</div>
                                    @endif
                                </td>
                                <td class="p-3 text-center"><span class="ri-badge ri-badge-muted text-[10px] font-bold">{{ $perm->modulo }}</span></td>
                                <td class="p-3 text-center font-mono text-[11px]">{{ $perm->codigo_ambito ?? 'GLOBAL' }}</td>
                                <td class="p-3 max-w-xs">
                                    <span class="text-[11px] font-mono text-slate-600 dark:text-slate-300">{{ $perm->roles_asignados_csv ?: 'Sin roles asignados' }}</span>
                                </td>
                                <td class="p-3 text-center">
                                    <button type="button" data-accion="editar-permiso"
                                            data-codigo-permiso="{{ $perm->codigo_permiso }}"
                                            data-nombre="{{ $perm->nombre }}"
                                            data-modulo="{{ $perm->modulo }}"
                                            data-ambito="{{ $perm->codigo_ambito ?? 'GLOBAL' }}"
                                            data-descripcion="{{ $perm->descripcion ?? '' }}"
                                            data-activo="{{ $perm->activo ?? 1 }}"
                                            class="px-2.5 py-1 rounded-lg text-[10.5px] font-bold bg-indigo-50 dark:bg-indigo-950/40 text-indigo-700 dark:text-indigo-300 hover:bg-indigo-100 cursor-pointer">
                                        <i class="fas fa-pen-to-square mr-1"></i> Editar
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @include('partials.ri-datagrid-footer', ['gridId' => 'gridPermisosFilas', 'etiqueta' => 'permisos'])
        </div>
    </div>

    <!-- PESTAÑA 4: SIMULADOR INTERACTIVO DE PERFILES -->
    <div id="seccionRolesSimulador" class="hidden bs-tab-panel-wrapper space-y-4">
        <div class="ri-card rounded-2xl p-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 mb-4 border-b border-slate-100 dark:border-slate-800">
                <div>
                    <h3 class="text-sm font-black text-slate-800 dark:text-white uppercase tracking-wider flex items-center gap-2">
                        <i class="fas fa-arrows-rotate text-teal-600 dark:text-teal-300"></i>
                        <span>Conmutador de Prueba / Simulador de Perfiles</span>
                    </h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Simula vistas bajo un perfil específico para validar privilegios de navegación sin alterar cuentas reales.
                    </p>
                </div>
                <span class="text-[10px] font-bold px-2.5 py-1 rounded-md bg-teal-50 dark:bg-teal-950/40 text-teal-700 dark:text-teal-300 border border-teal-200 dark:border-teal-800">1 Solo Login Unificado</span>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2.5">
                @foreach([
                    ['SUPER_ADMIN', 'Acceso Total', 'Super Admin'],
                    ['DIR_ITNN', 'Sede Anfitriona', 'Director ITNN'],
                    ['DIR_EMS', 'Solo su Plantel', 'Director EMS'],
                    ['DOC_EVAL', 'Por Eje Asignado', 'Evaluador'],
                    ['ALUM', 'Individual', 'Alumno'],
                    ['DPTO_VINC', 'Personal ITNN', 'Vinculación'],
                    ['DPTO_PLAN', 'Personal ITNN', 'Planeación'],
                    ['DPTO_ACAD', 'Personal ITNN', 'Des. Académico'],
                    ['SUB_ACAD', 'Personal ITNN', 'Subdirección Acad.'],
                ] as [$codSim, $subSim, $titSim])
                    <button type="button" data-accion="simular-rol" data-codigo-rol="{{ $codSim }}"
                            class="p-2.5 text-left rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800/40 hover:bg-teal-50 dark:hover:bg-teal-950/30 transition cursor-pointer">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-teal-700 dark:text-teal-300 block">{{ $subSim }}</span>
                        <span class="text-xs font-black text-slate-800 dark:text-slate-100">{{ $titSim }}</span>
                    </button>
                @endforeach
            </div>
        </div>
    </div>
    </div>

    <!-- MODAL EDITAR ROL EXISTENTE -->
    <div id="modalEditarRol" class="hidden fixed inset-0 z-50 bg-slate-900/70 backdrop-blur-xs flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="tituloModalEditarRol">
        <div class="ri-modal-shell w-full max-w-lg max-h-[92vh] overflow-hidden flex flex-col">
            <div class="ri-modal-header">
                <div>
                    <h3 id="tituloModalEditarRol" class="ri-modal-title">Editar Rol Institucional</h3>
                    <p id="erCodigoDisplay" class="ri-modal-subtitle font-mono text-teal-700 dark:text-teal-300"></p>
                </div>
                <button type="button" data-accion="cerrar-modal" data-modal="modalEditarRol" aria-label="Cerrar" class="ri-modal-close">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>
            <form id="formEditarRol" class="flex-1 overflow-y-auto flex flex-col">
                <div class="p-6 space-y-3 text-xs flex-1">
                    <input type="hidden" id="erCodigoRol" />
                    <div>
                        <label for="erNombre" class="ri-label">Nombre del Rol *</label>
                        <input type="text" id="erNombre" required maxlength="50" class="ri-input" />
                    </div>
                    <div>
                        <label for="erDescripcion" class="ri-label">Descripción *</label>
                        <textarea id="erDescripcion" required maxlength="255" rows="3" class="ri-textarea"></textarea>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="erAmbito" class="ri-label">Ámbito *</label>
                            <select id="erAmbito" class="ri-select font-bold">
                                <option value="GLOBAL">GLOBAL</option>
                                <option value="INSTITUTION">INSTITUTION</option>
                                <option value="SCHOOL">SCHOOL</option>
                                <option value="AXIS">AXIS</option>
                                <option value="OWN">OWN</option>
                            </select>
                        </div>
                        <div>
                            <label for="erJerarquia" class="ri-label">Jerarquía (1 - 100) *</label>
                            <input type="number" id="erJerarquia" min="1" max="100" required class="ri-input font-mono font-bold" />
                        </div>
                    </div>
                    <label class="flex items-center gap-2 cursor-pointer pt-1">
                        <input type="checkbox" id="erActivo" checked class="rounded text-teal-700 border-slate-300" />
                        <span class="font-bold">Rol Activo</span>
                    </label>
                </div>
                <div class="ri-modal-footer">
                    <button type="button" data-accion="cerrar-modal" data-modal="modalEditarRol" class="ri-btn ri-btn-outline px-4 py-2 font-bold cursor-pointer">Cancelar</button>
                    <button type="submit" id="btnGuardarEditarRol" class="ri-btn ri-btn-primary px-5 py-2 font-bold cursor-pointer">Guardar Cambios</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL CREAR / EDITAR PERMISO -->
    <div id="modalGuardarPermiso" class="hidden fixed inset-0 z-50 bg-slate-900/70 backdrop-blur-xs flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="gpTituloModal">
        <div class="ri-modal-shell w-full max-w-lg max-h-[92vh] overflow-hidden flex flex-col">
            <div class="ri-modal-header">
                <div>
                    <h3 id="gpTituloModal" class="ri-modal-title">Nuevo / Personalizar Permiso</h3>
                    <p class="ri-modal-subtitle">Definición de capacidad y ámbito de seguridad RBAC</p>
                </div>
                <button type="button" data-accion="cerrar-modal" data-modal="modalGuardarPermiso" aria-label="Cerrar" class="ri-modal-close">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>
            <form id="formGuardarPermiso" class="flex-1 overflow-y-auto flex flex-col">
                <div class="p-6 space-y-3 text-xs flex-1">
                    <div>
                        <label for="gpCodigoPermiso" class="ri-label">Código del Permiso *</label>
                        <input type="text" id="gpCodigoPermiso" required maxlength="60" pattern="^[a-z0-9_.]+$" placeholder="Ej. usuarios.editar_mismo_nivel" class="ri-input font-mono font-bold" />
                    </div>
                    <div>
                        <label for="gpNombre" class="ri-label">Nombre Legible *</label>
                        <input type="text" id="gpNombre" required maxlength="100" class="ri-input" />
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="gpModulo" class="ri-label">Módulo *</label>
                            <input type="text" id="gpModulo" required maxlength="50" class="ri-input font-mono uppercase" />
                        </div>
                        <div>
                            <label for="gpAmbito" class="ri-label">Ámbito *</label>
                            <select id="gpAmbito" class="ri-select font-bold">
                                <option value="GLOBAL">GLOBAL</option>
                                <option value="INSTITUTION">INSTITUTION</option>
                                <option value="SCHOOL">SCHOOL</option>
                                <option value="AXIS">AXIS</option>
                                <option value="OWN">OWN</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label for="gpDescripcion" class="ri-label">Descripción Funcional</label>
                        <textarea id="gpDescripcion" maxlength="255" rows="2" class="ri-textarea"></textarea>
                    </div>
                    <label class="flex items-center gap-2 cursor-pointer pt-1">
                        <input type="checkbox" id="gpActivo" checked class="rounded text-teal-700 border-slate-300" />
                        <span class="font-bold">Permiso Activo</span>
                    </label>
                </div>
                <div class="ri-modal-footer">
                    <button type="button" data-accion="cerrar-modal" data-modal="modalGuardarPermiso" class="ri-btn ri-btn-outline px-4 py-2 font-bold cursor-pointer">Cancelar</button>
                    <button type="submit" id="btnGuardarPermisoCatalogo" class="ri-btn ri-btn-primary px-5 py-2 font-bold cursor-pointer">Guardar Permiso</button>
                </div>
            </form>
        </div>
    </div>
</div>
