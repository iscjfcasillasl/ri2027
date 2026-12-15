@php
    $rbacServiceVista = app(\App\Services\Rbac\RbacAutorizacionService::class);
    $usuariosCanonicos = $rbacServiceVista->obtenerUsuariosCanonicosItnn();
    $canonicosCurps = array_values(array_filter(array_map(
        static fn($c) => strtoupper((string) ($c['curp'] ?? '')),
        (array) $usuariosCanonicos
    )));
    $listaUsuarios = !empty($usuariosAsignacion) ? $usuariosAsignacion : ($usuariosLista ?? []);
    $rolesDisponibles = !empty($rolesGestion) ? $rolesGestion : $rbacServiceVista->obtenerRolesGestion();
    $ejesDisponibles = !empty($ejesCatalogo)
        ? $ejesCatalogo
        : \Illuminate\Support\Facades\DB::table('vw_cat_ejes_conocimiento_activos')->orderBy('nombre')->get();
    $totalUsuarios = count($listaUsuarios);
@endphp

<div class="space-y-5" id="moduloGestionUsuarios">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <span class="ri-section-kicker">Seguridad Institucional · Gestión de Usuarios y Permisos</span>
            <h2 class="ri-section-title text-lg sm:text-xl">Gestión de Cuentas y Accesos Institucionales</h2>
            <p class="ri-help">Padrón oficial paginado, control de accesos según nivel de cargo y adscripción ITNN / Planteles EMS.</p>
        </div>
        <div class="flex items-center gap-2 shrink-0 flex-wrap">
            <span class="ri-badge ri-badge-primary font-bold">{{ $totalUsuarios }}+ cuentas en padrón</span>
            <span class="ri-badge ri-badge-accent font-bold">{{ count($usuariosCanonicos) }} cuentas institucionales ITNN</span>
            <span class="ri-badge ri-badge-muted text-xs">Acceso protegido · Historial inmutable</span>
        </div>
    </div>

    <div class="bs-tabs-coupled">
    <ul class="bs-nav-tabs" role="tablist" aria-label="Gestión de Cuentas y Accesos">
        <li class="bs-tab-item">
            <button type="button" role="tab" aria-selected="true" data-accion="tab" data-tab="padron" id="tabBtnPadron"
                    class="bs-tab bs-tab-active whitespace-nowrap">
                <span class="size-4 inline-flex items-center justify-center shrink-0">@include('partials.heroicons.users', ['solid' => false])</span>
                <span>Padrón General de Cuentas</span>
            </button>
        </li>
        <li class="bs-tab-item">
            <button type="button" role="tab" aria-selected="false" data-accion="tab" data-tab="canonicos" id="tabBtnCanonicos"
                    class="bs-tab bs-tab-inactive whitespace-nowrap">
                <span class="size-4 inline-flex items-center justify-center shrink-0">@include('partials.heroicons.shield-check', ['solid' => false])</span>
                <span>Cuentas Institucionales del ITNN ({{ count($usuariosCanonicos) }})</span>
            </button>
        </li>
        <li class="bs-tab-item">
            <button type="button" role="tab" aria-selected="false" data-accion="tab" data-tab="lote" id="tabBtnLote"
                    class="bs-tab bs-tab-inactive whitespace-nowrap">
                <span class="size-4 inline-flex items-center justify-center shrink-0">@include('partials.heroicons.document-text', ['solid' => false])</span>
                <span>Carga Masiva Personal EMS</span>
            </button>
        </li>
    </ul>

    <!-- SECCIÓN 1: PADRÓN GENERAL PAGINADO EN SERVIDOR -->
    <div id="seccionPadronUsuarios" class="bs-tab-panel-wrapper space-y-4">
        <div class="ri-card p-4 space-y-3">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                <div class="flex-1 grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                    <div>
                        <label for="filtroBusquedaUsuario" class="sr-only">Buscar cuenta</label>
                        <input type="text" id="filtroBusquedaUsuario" placeholder="Buscar por CURP, nombre, correo o plantel..." class="ri-input text-xs font-medium" />
                    </div>
                    <div>
                        <label for="filtroRolUsuario" class="sr-only">Filtrar por rol</label>
                        <select id="filtroRolUsuario" class="ri-select text-xs font-bold">
                            <option value="">Todos los Roles</option>
                            @foreach($rolesDisponibles as $r)
                                <option value="{{ $r->codigo_rol }}">{{ $r->nombre }} ({{ $r->codigo_rol }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="filtroEstadoUsuario" class="sr-only">Filtrar por estado</label>
                        <select id="filtroEstadoUsuario" class="ri-select text-xs font-bold">
                            <option value="">Todos los Estados</option>
                            <option value="1">Cuentas Activas</option>
                            <option value="0">Cuentas Inactivas</option>
                        </select>
                    </div>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <button type="button" data-accion="abrir-nuevo-usuario"
                            class="ri-btn ri-btn-primary text-xs px-4 py-2 rounded-xl flex items-center gap-1.5 font-bold cursor-pointer shadow-xs">
                        <i class="fas fa-user-plus text-xs"></i>
                        <span>Nuevo Usuario</span>
                    </button>
                </div>
            </div>
        </div>

        <div class="ri-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="ri-table text-xs w-full" id="tablaGeneralUsuarios">
                    <thead>
                        <tr>
                            <th class="p-3 text-left">Identidad / CURP</th>
                            <th class="p-3 text-left">Titular y Correo</th>
                            <th class="p-3 text-center">Rol Institucional</th>
                            <th class="p-3 text-left">Plantel Asignado</th>
                            <th class="p-3 text-center">Estado</th>
                            <th class="p-3 text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--ri-border-subtle)]" id="cuerpoTablaUsuarios">
                        @forelse($listaUsuarios as $usr)
                            @php
                                $curpUpper = strtoupper((string) $usr->curp);
                                $esCanonico = in_array($curpUpper, $canonicosCurps, true);
                                $rolCode = strtoupper((string) ($usr->codigo_rol ?? ($usr->codigo_rol_principal ?? '')));
                                $clavePlantel = (string) ($usr->clave_plantel ?? ($usr->clave_plantel_asignada ?? ''));
                            @endphp
                            <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition fila-usuario">
                                <td class="p-3 whitespace-nowrap">
                                    <div class="font-mono font-bold text-teal-800 dark:text-teal-300 flex items-center gap-1.5">
                                        <span>{{ $curpUpper }}</span>
                                        @if($esCanonico)
                                            <span title="Cuenta Institucional del ITNN" class="text-amber-500 text-xs"><i class="fas fa-shield-alt"></i></span>
                                        @endif
                                    </div>
                                    <span class="text-[10px] text-slate-400 font-mono">{{ $esCanonico ? 'Institucional ITNN' : 'Usuario Registrado' }}</span>
                                </td>
                                <td class="p-3">
                                    <div class="font-bold text-slate-800 dark:text-slate-100">{{ $usr->nombre_completo }}</div>
                                    <div class="text-[11px] text-slate-500 font-mono flex items-center gap-1 mt-0.5">
                                        <i class="fas fa-envelope text-[10px] text-slate-400"></i>
                                        <span>{{ $usr->correo_acceso }}</span>
                                    </div>
                                </td>
                                <td class="p-3 text-center">
                                    <span class="ri-badge ri-badge-primary font-bold text-[10.5px]">{{ $rolCode }}</span>
                                </td>
                                <td class="p-3">
                                    <div class="font-bold text-slate-800 dark:text-slate-100 text-xs">{{ $clavePlantel !== '' ? $clavePlantel : 'Sin adscripción' }}</div>
                                    @if(!empty($usr->nombre_plantel))
                                        <div class="text-[10px] text-slate-500 truncate max-w-[180px]">{{ $usr->nombre_plantel }}</div>
                                    @endif
                                </td>
                                <td class="p-3 text-center">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $usr->activo ? 'bg-emerald-100 dark:bg-emerald-950/60 text-emerald-800 dark:text-emerald-300' : 'bg-red-100 dark:bg-rose-950/60 text-red-800 dark:text-rose-300' }}">
                                        {{ $usr->activo ? 'Activo' : 'Inactivo' }}
                                    </span>
                                </td>
                                <td class="p-3 text-center">
                                    <button type="button" data-accion="editar-usuario"
                                            data-curp="{{ $curpUpper }}"
                                            data-nombre="{{ $usr->nombre ?? '' }}"
                                            data-primer-apellido="{{ $usr->primer_apellido ?? '' }}"
                                            data-segundo-apellido="{{ $usr->segundo_apellido ?? '' }}"
                                            data-nombre-completo="{{ $usr->nombre_completo ?? '' }}"
                                            data-correo="{{ $usr->correo_acceso ?? '' }}"
                                            data-telefono="{{ $usr->telefono ?? '' }}"
                                            data-plantel="{{ $clavePlantel }}"
                                            data-nombre-plantel="{{ $usr->nombre_plantel ?? '' }}"
                                            data-canonico="{{ $esCanonico ? '1' : '0' }}"
                                            class="p-1.5 rounded-lg text-slate-600 dark:text-slate-300 hover:text-indigo-600 dark:hover:text-indigo-300 hover:bg-indigo-50 dark:hover:bg-indigo-950/40 transition cursor-pointer" title="Editar usuario">
                                        <i class="fas fa-user-pen text-xs"></i>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr data-ri-static-empty="1">
                                <td colspan="6" class="p-8 text-center text-slate-400 font-semibold">No se encontraron cuentas registradas.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @include('partials.ri-datagrid-footer', ['gridId' => 'gridUsuariosPadron', 'etiqueta' => 'cuentas'])
        </div>
    </div>

    <!-- SECCIÓN 2: CUENTAS INSTITUCIONALES DEL ITNN -->
    <div id="seccionCanonicosUsuarios" class="bs-tab-panel-wrapper space-y-4 hidden">
        <div class="ri-alert ri-alert-warning">
            <span class="text-base leading-none">🛡️</span>
            <div>
                <h4 class="text-xs font-black uppercase tracking-wider">Estructura Directiva y Departamental ITNN (Plantel 18DIT0005W)</h4>
                <p class="text-xs mt-0.5 leading-relaxed">
                    Todas las cuentas directivas y de departamentos del ITNN están adscritas al plantel anfitrión <strong>18DIT0005W</strong>. Puedes editar el titular responsable, correo o credenciales respetando la jerarquía de cargos.
                </p>
            </div>
        </div>

        <div class="ri-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="ri-table text-xs w-full">
                    <thead>
                        <tr>
                            <th class="p-3 text-left">CURP / Identidad</th>
                            <th class="p-3 text-left">Titular y Correo Oficial</th>
                            <th class="p-3 text-center">Cargo Institucional</th>
                            <th class="p-3 text-center">Ámbito</th>
                            <th class="p-3 text-left">Adscripción</th>
                            <th class="p-3 text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--ri-border-subtle)]" data-ri-autolist="gridUsuariosCanonicos" data-ri-empty="No hay cuentas institucionales configuradas.">
                        @foreach($usuariosCanonicos as $cuenta)
                            @php
                                $curpCan = strtoupper((string) ($cuenta['curp'] ?? ''));
                                $plantelCan = (string) ($cuenta['clave_plantel_asignada'] ?? '18DIT0005W');
                            @endphp
                            <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40">
                                <td class="p-3 font-mono font-bold text-teal-800 dark:text-teal-300 whitespace-nowrap">{{ $curpCan }}</td>
                                <td class="p-3">
                                    <div class="font-bold text-slate-900 dark:text-slate-100">{{ $cuenta['nombre_titular'] ?? '' }}</div>
                                    <div class="text-[11px] text-slate-500 font-mono">{{ $cuenta['email'] ?? '' }}</div>
                                </td>
                                <td class="p-3 text-center"><span class="ri-badge ri-badge-primary font-bold">{{ $cuenta['rol_canonico'] ?? '' }}</span></td>
                                <td class="p-3 text-center"><span class="ri-badge ri-badge-gold font-bold">{{ $cuenta['codigo_ambito'] ?? 'GLOBAL' }}</span></td>
                                <td class="p-3 text-slate-600 dark:text-slate-300 font-mono text-xs">{{ $plantelCan }}</td>
                                <td class="p-3 text-center">
                                    <button type="button" data-accion="editar-usuario"
                                            data-curp="{{ $curpCan }}"
                                            data-nombre="{{ $cuenta['nombre'] ?? ($cuenta['nombre_titular'] ?? '') }}"
                                            data-primer-apellido="{{ $cuenta['primer_apellido'] ?? '' }}"
                                            data-segundo-apellido="{{ $cuenta['segundo_apellido'] ?? '' }}"
                                            data-nombre-completo="{{ $cuenta['nombre_titular'] ?? '' }}"
                                            data-correo="{{ $cuenta['email'] ?? '' }}"
                                            data-telefono="{{ $cuenta['telefono'] ?? '' }}"
                                            data-plantel="{{ $plantelCan }}"
                                            data-nombre-plantel="Instituto Tecnológico del Norte de Nayarit"
                                            data-canonico="1"
                                            class="ri-btn ri-btn-outline text-[11px] px-2.5 py-1 cursor-pointer">
                                        <i class="fas fa-user-pen mr-1"></i> Editar Titular
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @include('partials.ri-datagrid-footer', ['gridId' => 'gridUsuariosCanonicos', 'etiqueta' => 'cuentas institucionales'])
        </div>
    </div>

    <!-- SECCIÓN 3: CARGA MASIVA PERSONAL EMS -->
    <div id="seccionLoteUsuarios" class="bs-tab-panel-wrapper space-y-4 hidden">
        <div class="ri-card p-6 space-y-4">
            <div>
                <h3 class="ri-section-title text-base font-extrabold flex items-center gap-2">
                    <i class="fas fa-file-csv text-[var(--ri-accent)]"></i>
                    <span>Importación Masiva de Personal Docente, Evaluadores y Coordinadores EMS</span>
                </h3>
                <p class="ri-help text-xs">Registra en lote personal docente y comités mediante un archivo CSV.</p>
            </div>
            <div class="p-4 rounded-xl bg-teal-50/60 dark:bg-teal-950/20 border border-teal-200 dark:border-teal-800/50 space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-black text-teal-900 dark:text-teal-200 uppercase tracking-wider">Estructura CSV:</span>
                    <button type="button" data-accion="descargar-csv"
                            class="text-xs font-bold text-teal-700 dark:text-teal-300 hover:underline flex items-center gap-1 cursor-pointer">
                        <i class="fas fa-download"></i> Descargar Plantilla CSV
                    </button>
                </div>
                <div class="font-mono text-[11px] text-teal-800 dark:text-teal-300 bg-white dark:bg-slate-900 p-2.5 rounded-lg border border-teal-200 dark:border-teal-800 overflow-x-auto">
                    curp,nombre,primer_apellido,segundo_apellido,correo,rol,clave_plantel,codigo_eje
                </div>
            </div>
            <div data-accion="abrir-selector-csv" class="border-2 border-dashed border-slate-300 dark:border-slate-700 rounded-2xl p-8 text-center hover:border-teal-500 transition cursor-pointer">
                <input type="file" id="inputCsvPersonal" accept=".csv,.txt" class="hidden" />
                <div class="w-12 h-12 rounded-full bg-teal-100 dark:bg-teal-900/40 text-teal-700 dark:text-teal-300 flex items-center justify-center mx-auto mb-3">
                    <i class="fas fa-cloud-arrow-up text-xl"></i>
                </div>
                <h4 class="text-sm font-bold text-slate-800 dark:text-slate-200">Haz clic para seleccionar archivo CSV</h4>
                <p class="text-xs text-slate-500 mt-1">Archivo de texto delimitado por comas.</p>
            </div>
            <div id="contenedorPreviaCsv" class="hidden space-y-3">
                <div class="flex items-center justify-between">
                    <h4 class="text-xs font-black uppercase tracking-wider text-slate-700 dark:text-slate-300">
                        Previsualización (<span id="contadorPreviaCsv">0</span> registros):
                    </h4>
                    <button type="button" id="btnConfirmarImportacionCsv" data-accion="confirmar-csv"
                            class="ri-btn ri-btn-primary px-4 py-2 text-xs font-bold flex items-center gap-1.5 cursor-pointer">
                        <i class="fas fa-check-circle"></i> Confirmar e Importar
                    </button>
                </div>
                <div class="overflow-x-auto rounded-xl border border-[var(--ri-border-subtle)]">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-100 dark:bg-slate-800 font-bold">
                            <tr>
                                <th class="p-2">CURP</th><th class="p-2">Nombre</th><th class="p-2">Correo</th><th class="p-2">Rol</th><th class="p-2">Plantel</th><th class="p-2">Eje</th>
                            </tr>
                        </thead>
                        <tbody id="cuerpoPreviaCsv" class="divide-y divide-slate-200 dark:divide-slate-800 font-mono text-[11px]"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    </div>

    <!-- MODAL EDITAR USUARIO / TITULAR / SUPER ADMIN -->
    <div id="modalEditarUsuarioInst" class="hidden fixed inset-0 z-50 bg-slate-900/70 backdrop-blur-xs flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="tituloModalEditarUsuarioInst">
        <div class="ri-modal-shell w-full max-w-xl max-h-[92vh] overflow-hidden flex flex-col">
            <div class="ri-modal-header">
                <div>
                    <h3 id="tituloModalEditarUsuarioInst" class="ri-modal-title">Editar Cuenta / Titular Responsable</h3>
                    <p id="euCurpLabel" class="ri-modal-subtitle font-mono"></p>
                </div>
                <button type="button" data-accion="cerrar-modal" data-modal="modalEditarUsuarioInst" aria-label="Cerrar" class="ri-modal-close">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>
            <form id="formEditarUsuarioInst" class="flex-1 overflow-y-auto flex flex-col">
                <div class="p-6 space-y-3 text-xs flex-1">
                    <div id="euAvisoJerarquia" class="hidden p-3 rounded-xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800 text-[11px] text-amber-900 dark:text-amber-200">
                        <i class="fas fa-shield-halved mr-1"></i>
                        Cuenta institucional del ITNN: puedes actualizar al titular, correo o contraseña. La edición de cuentas del mismo nivel requiere autorización especial.
                    </div>
                    <input type="hidden" id="euCurpInput" name="curp_objetivo" />
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label for="euNombre" class="ri-label">Nombre(s) *</label>
                            <input type="text" id="euNombre" name="nombre" required maxlength="100" class="ri-input" />
                        </div>
                        <div>
                            <label for="euPrimerApellido" class="ri-label">Primer Apellido *</label>
                            <input type="text" id="euPrimerApellido" name="primer_apellido" required maxlength="80" class="ri-input" />
                        </div>
                        <div>
                            <label for="euSegundoApellido" class="ri-label">Segundo Apellido</label>
                            <input type="text" id="euSegundoApellido" name="segundo_apellido" maxlength="80" class="ri-input" />
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="euCorreo" class="ri-label">Correo Institucional *</label>
                            <input type="email" id="euCorreo" name="correo_acceso" required maxlength="150" class="ri-input" />
                        </div>
                        <div>
                            <label for="euTelefono" class="ri-label">Teléfono de Contacto</label>
                            <input type="text" id="euTelefono" name="telefono" maxlength="20" class="ri-input font-mono" />
                        </div>
                    </div>
                    <div class="relative">
                        <label for="euPlantelInput" class="ri-label">Plantel de Adscripción (Buscador de planteles)</label>
                        <input type="hidden" id="euPlantelClave" name="clave_plantel" />
                        <input type="text" id="euPlantelInput" autocomplete="off" placeholder="Escribe CCT (ej. 18DIT0005W) o nombre del plantel..." class="ri-input" />
                        <div id="euPlantelResultados" class="hidden absolute z-30 left-0 right-0 mt-1 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 shadow-xl max-h-52 overflow-y-auto"></div>
                    </div>
                    <div>
                        <label for="euPassword" class="ri-label">Nueva Contraseña (Opcional - mínimo 8 caracteres)</label>
                        <div class="relative">
                            <input type="password" id="euPassword" name="contrasena" minlength="8" maxlength="100" autocomplete="new-password" placeholder="Dejar en blanco para conservar actual" class="ri-input pr-10 font-mono" />
                            <button type="button" data-accion="toggle-password" data-handler="togglePasswordVisibility" data-input="euPassword" data-icon="euPasswordIcon" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-500 dark:text-slate-300 hover:text-slate-700 dark:hover:text-white cursor-pointer">
                                <i id="euPasswordIcon" class="fas fa-eye text-xs"></i>
                            </button>
                        </div>
                    </div>
                </div>
                <div class="ri-modal-footer">
                    <button type="button" data-accion="cerrar-modal" data-modal="modalEditarUsuarioInst" class="ri-btn ri-btn-outline px-4 py-2 font-bold cursor-pointer">Cancelar</button>
                    <button type="submit" id="btnGuardarEdicionUsuario" class="ri-btn ri-btn-primary px-5 py-2 font-bold cursor-pointer">Guardar Cambios</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL ASIGNAR PLANTEL -->
    <div id="modalAsignarPlantelUsuario" data-modal-handler="abrirModalAsignarPlantel" class="hidden fixed inset-0 z-50 bg-slate-900/70 backdrop-blur-xs flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="tituloModalAsignarPlantelUsuario">
        <div class="ri-modal-shell w-full max-w-lg max-h-[92vh] overflow-hidden flex flex-col">
            <div class="ri-modal-header">
                <div>
                    <h3 id="tituloModalAsignarPlantelUsuario" class="ri-modal-title">Asignar Plantel Educativo</h3>
                    <p class="ri-modal-subtitle font-mono" id="apCurpUsuario"></p>
                </div>
                <button type="button" data-accion="cerrar-modal" data-modal="modalAsignarPlantelUsuario" aria-label="Cerrar" class="ri-modal-close">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>
            <div class="p-6 space-y-3 text-xs overflow-y-auto flex-1">
                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-[var(--ri-border-subtle)]">
                    <span class="text-[11px] text-slate-500 dark:text-slate-400 block">Usuario Seleccionado:</span>
                    <div class="font-extrabold text-slate-800 dark:text-slate-100 text-sm" id="apNombreUsuario"></div>
                </div>
                <div class="relative">
                    <div class="flex items-center justify-between mb-1">
                        <label for="apPlantelInput" class="ri-label font-bold">Buscar Plantel (Catálogo ITNN / EMS) *</label>
                        <button type="button" data-accion="plantel-itnn-rapido" class="text-[11px] font-bold text-teal-700 dark:text-teal-300 hover:underline cursor-pointer">
                            Sede ITNN (18DIT0005W)
                        </button>
                    </div>
                    <input type="hidden" id="apPlantelClave" />
                    <input type="text" id="apPlantelInput" autocomplete="off" placeholder="Escribe CCT, municipio o nombre de escuela..." class="ri-input" />
                    <div id="apPlantelResultados" class="hidden absolute z-30 left-0 right-0 mt-1 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 shadow-xl max-h-52 overflow-y-auto"></div>
                </div>
                <label class="flex items-center gap-2 cursor-pointer pt-1">
                    <input type="checkbox" id="apEsPrincipal" checked class="rounded text-teal-700 border-slate-300" />
                    <span class="text-[11px] font-bold text-slate-700 dark:text-slate-300">Establecer como Plantel Principal</span>
                </label>
            </div>
            <div class="ri-modal-footer">
                <button type="button" data-accion="cerrar-modal" data-modal="modalAsignarPlantelUsuario" class="ri-btn ri-btn-outline px-4 py-2 font-bold cursor-pointer">Cancelar</button>
                <button type="button" id="btnGuardarAsignarPlantel" data-accion="guardar-plantel" class="ri-btn ri-btn-primary px-5 py-2 font-bold cursor-pointer">Guardar Asignación</button>
            </div>
        </div>
    </div>

    <!-- MODAL NUEVO USUARIO -->
    <div id="modalNuevoUsuarioInst" class="hidden fixed inset-0 z-50 bg-slate-900/70 backdrop-blur-xs flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="tituloModalNuevoUsuarioInst">
        <div class="ri-modal-shell w-full max-w-xl max-h-[92vh] overflow-hidden flex flex-col">
            <div class="ri-modal-header">
                <div>
                    <h3 id="tituloModalNuevoUsuarioInst" class="ri-modal-title">Alta de Usuario Institucional</h3>
                    <p class="ri-modal-subtitle">Registro unificado por CURP, rol y adscripción institucional</p>
                </div>
                <button type="button" data-accion="cerrar-modal" data-modal="modalNuevoUsuarioInst" aria-label="Cerrar" class="ri-modal-close">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>
            <form id="formNuevoUsuarioInst" class="flex-1 overflow-y-auto flex flex-col">
                <div class="p-6 space-y-3 text-xs flex-1">
                    <div>
                        <label for="nuCurp" class="ri-label">CURP Oficial (18 caracteres) *</label>
                        <input type="text" id="nuCurp" name="curp" required minlength="18" maxlength="18" pattern="[A-Za-z0-9]{18}" placeholder="AAAA000000HNNXXX00" class="ri-input font-mono uppercase font-bold" />
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="nuNombre" class="ri-label">Nombre Completo *</label>
                            <input type="text" id="nuNombre" name="name" required maxlength="100" class="ri-input" />
                        </div>
                        <div>
                            <label for="nuEmail" class="ri-label">Correo Institucional *</label>
                            <input type="email" id="nuEmail" name="email" required maxlength="150" placeholder="usuario@nortenayarit.tecnm.mx" class="ri-input" />
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="nuRol" class="ri-label">Rol Institucional *</label>
                            <select id="nuRol" name="role" required class="ri-select font-bold">
                                @foreach($rolesDisponibles as $r)
                                    <option value="{{ $r->codigo_rol }}" {{ $r->codigo_rol === 'DOC_EMS' ? 'selected' : '' }}>
                                        {{ $r->nombre }} ({{ $r->codigo_rol }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="relative">
                            <label for="nuPlantelInput" class="ri-label">Buscador de planteles</label>
                            <input type="hidden" id="nuPlantelClave" name="school" />
                            <input type="text" id="nuPlantelInput" autocomplete="off" placeholder="Buscar CCT o escuela..." class="ri-input" />
                            <div id="nuPlantelResultados" class="hidden absolute z-30 left-0 right-0 mt-1 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 shadow-xl max-h-52 overflow-y-auto"></div>
                        </div>
                    </div>
                    <div>
                        <label for="nuEje" class="ri-label">Eje Temático Asignado:</label>
                        <select id="nuEje" name="codigo_eje" class="ri-select">
                            <option value="">Sin eje asignado</option>
                            @foreach($ejesDisponibles as $eje)
                                <option value="{{ $eje->codigo_eje }}">{{ $eje->nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="nuPassword" class="ri-label">Contraseña (Opcional - mínimo 8 caracteres)</label>
                        <div class="relative">
                            <input type="password" id="nuPassword" name="password" minlength="8" maxlength="100" autocomplete="new-password" class="ri-input pr-10 font-mono" />
                            <button type="button" data-accion="toggle-password" data-handler="togglePasswordVisibility" data-input="nuPassword" data-icon="nuPasswordIcon" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-500 dark:text-slate-300 hover:text-slate-700 dark:hover:text-white cursor-pointer">
                                <i id="nuPasswordIcon" class="fas fa-eye text-xs"></i>
                            </button>
                        </div>
                    </div>
                </div>
                <div class="ri-modal-footer">
                    <button type="button" data-accion="cerrar-modal" data-modal="modalNuevoUsuarioInst" class="ri-btn ri-btn-outline px-4 py-2 font-bold cursor-pointer">Cancelar</button>
                    <button type="submit" id="btnGuardarNuevoUsuario" class="ri-btn ri-btn-primary px-5 py-2 font-bold cursor-pointer">Registrar Usuario</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL GESTIÓN DE ROLES DEL USUARIO -->
    <div id="modalGestionRolesUsuario" class="hidden fixed inset-0 z-50 bg-slate-900/70 backdrop-blur-xs flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="mgrTituloUsuario">
        <div class="ri-modal-shell w-full max-w-lg max-h-[92vh] overflow-hidden flex flex-col">
            <div class="ri-modal-header">
                <div>
                    <h3 class="ri-modal-title" id="mgrTituloUsuario">Gestión de Roles</h3>
                    <p class="ri-modal-subtitle font-mono" id="mgrCurpUsuario"></p>
                </div>
                <button type="button" data-accion="cerrar-modal" data-modal="modalGestionRolesUsuario" aria-label="Cerrar" class="ri-modal-close">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>
            <div class="p-6 space-y-4 overflow-y-auto flex-1 text-xs">
                <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 space-y-3">
                    <label for="mgrSelectRol" class="block font-bold text-[11px]">Asignar Rol Estándar o Personalizado:</label>
                    <select id="mgrSelectRol" class="ri-select font-bold">
                        @foreach($rolesDisponibles as $r)
                            <option value="{{ $r->codigo_rol }}">{{ $r->nombre }} ({{ $r->codigo_rol }})</option>
                        @endforeach
                    </select>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" id="mgrEsPrincipal" class="rounded text-teal-700 border-slate-300" />
                        <span class="text-[11px] font-bold">Establecer como Rol Principal</span>
                    </label>
                    <div class="flex justify-end">
                        <button type="button" id="btnEjecutarAsignacionRol" data-accion="ejecutar-asignar-rol" class="ri-btn ri-btn-primary px-4 py-1.5 text-xs font-bold cursor-pointer">
                            <i class="fas fa-plus mr-1"></i> Asignar Rol
                        </button>
                    </div>
                </div>
                <div class="space-y-2">
                    <span class="text-[11px] font-black uppercase tracking-wider text-slate-700 dark:text-slate-300 block">Roles Actualmente Asignados</span>
                    <div id="mgrListaRolesActuales" class="space-y-1.5"></div>
                </div>
            </div>
            <div class="ri-modal-footer">
                <button type="button" data-accion="cerrar-modal" data-modal="modalGestionRolesUsuario" class="ri-btn ri-btn-outline px-4 py-1.5 text-xs font-bold cursor-pointer">Cerrar</button>
            </div>
        </div>
    </div>

    <!-- MODAL EJES TEMÁTICOS DEL USUARIO -->
    <div id="modalEjesUsuarioInst" class="hidden fixed inset-0 z-50 bg-slate-900/70 backdrop-blur-xs flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="tituloModalEjesUsuarioInst">
        <div class="ri-modal-shell w-full max-w-md max-h-[92vh] overflow-hidden flex flex-col">
            <div class="ri-modal-header">
                <div>
                    <h3 id="tituloModalEjesUsuarioInst" class="ri-modal-title">Asignar Ejes Temáticos</h3>
                    <p id="ejesCurpLabel" class="ri-modal-subtitle font-mono"></p>
                </div>
                <button type="button" data-accion="cerrar-modal" data-modal="modalEjesUsuarioInst" aria-label="Cerrar" class="ri-modal-close">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>
            <form id="formEjesUsuarioInst" class="flex-1 overflow-y-auto flex flex-col">
                <div class="p-6 space-y-3 text-xs flex-1">
                    <p id="ejesNombreLabel" class="text-xs font-bold text-slate-700 dark:text-slate-200"></p>
                    <div class="grid grid-cols-1 gap-2">
                        @foreach($ejesDisponibles as $eje)
                            <label class="flex items-center gap-2.5 p-2.5 rounded-xl border border-[var(--ri-border-subtle)] hover:bg-slate-50 dark:hover:bg-slate-800/40 cursor-pointer">
                                <input type="checkbox" name="ejes_usuario[]" value="{{ $eje->codigo_eje }}" class="rounded text-teal-700 border-slate-300" />
                                <span class="font-bold text-slate-800 dark:text-slate-100">{{ $eje->nombre }}</span>
                                <span class="ml-auto font-mono text-[10px] text-slate-500 dark:text-slate-400">{{ $eje->codigo_eje }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
                <div class="ri-modal-footer">
                    <button type="button" data-accion="cerrar-modal" data-modal="modalEjesUsuarioInst" class="ri-btn ri-btn-outline px-4 py-2 font-bold cursor-pointer">Cancelar</button>
                    <button type="submit" id="btnGuardarEjesUsuario" class="ri-btn ri-btn-primary px-5 py-2 font-bold cursor-pointer">Guardar Ejes</button>
                </div>
            </form>
        </div>
    </div>
</div>
