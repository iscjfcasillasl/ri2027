@php
    $rolActual = strtoupper((string) ($user?->codigo_rol ?? ''));
    $esSuperAdmin = in_array($rolActual, ['ADM', 'SUPER_ADMIN'], true);
    $esDirectorEms = in_array($rolActual, ['DIR_EMS', 'DIR_PLANT'], true);
    $puedeDesignar = $esSuperAdmin || $esDirectorEms;
    $clavePlantelUser = $user?->clave_plantel_asignada ?? '';
@endphp
<div class="seccion-coordinadores space-y-4" id="contenedorCoordinadores" data-es-director="{{ $esDirectorEms ? 'true' : 'false' }}" data-clave-plantel="{{ $clavePlantelUser }}">

    <!-- Encabezado compacto institucional -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <span class="ri-section-kicker">Enlaces Académicos Institucionales</span>
            <h2 class="ri-section-title text-lg sm:text-xl">
                @if($esDirectorEms)
                    Coordinadores de Mi Plantel Educativo
                @else
                    Padrón y Asignación de Coordinadores de Plantel EMS
                @endif
            </h2>
            <p class="ri-help">Gestión de enlaces oficiales responsables de la validación institucional por plantel de aspirantes ante el ITNN.</p>
        </div>
        <div class="flex items-center gap-2 shrink-0 flex-wrap">
            <span id="badgeTotalCoordinadores" class="ri-badge ri-badge-primary">0 coordinadores</span>
            <span class="ri-badge ri-badge-accent">Validación Institucional por Plantel</span>
            @if($puedeDesignar)
                <button
                    type="button"
                    onclick="abrirModalDesignarCoordinador()"
                    class="ri-btn ri-btn-primary flex items-center gap-1.5 text-xs shadow-md">
                    <i class="fas fa-user-plus"></i> Designar Coordinador
                </button>
            @endif
        </div>
    </div>

    <!-- Regla de Validación Institucional por Plantel -->
    <div class="ri-alert ri-alert-warning">
        <span class="text-base leading-none">🛡️</span>
        <p class="text-xs leading-relaxed">
            <strong>Validación Institucional por Plantel:</strong> Cada coordinador designado cuenta con facultades exclusivas para revisar, observar y acreditar las fichas de inscripción de sustentantes pertenecientes a su propio plantel de adscripción.
        </p>
    </div>

    <!-- Tabla de Coordinadores -->
    <div class="ri-card overflow-hidden">
        <div class="p-3 border-b border-slate-200 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div class="relative flex-1 max-w-sm">
                <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                <input
                    type="text"
                    id="buscarCoordinadorInput"
                    onkeyup="filtrarTablaCoordinadoresLocal()"
                    placeholder="Buscar por nombre, CURP o plantel..."
                    class="ri-input w-full pl-8 pr-3 py-1.5 text-xs font-medium">
            </div>
            <button type="button" onclick="cargarListadoCoordinadores();" class="ri-btn ri-btn-secondary text-xs flex items-center gap-1.5">
                <i class="fas fa-sync-alt"></i> Actualizar
            </button>
        </div>

        <div class="overflow-x-auto">
            <table class="ri-table" id="tablaCoordinadoresPlantel">
                <thead>
                    <tr>
                        <th>Plantel Educativo</th>
                        <th>Coordinador(a) / Identidad</th>
                        <th>Contacto Institucional</th>
                        <th class="text-center">Periodo de Gestión</th>
                        <th class="text-center">Oficio</th>
                        <th class="text-center">Estatus</th>
                        <th class="text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody id="cuerpoTablaCoordinadores">
                    <tr>
                        <td colspan="7" class="text-center py-8 text-slate-500">
                            <i class="fas fa-spinner fa-spin text-xl text-teal-600 mb-2"></i>
                            <p class="text-xs">Cargando padrón de coordinadores...</p>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Pie de Paginación Institucional (PLA-069) -->
        <div class="ri-datagrid-footer" id="footerPaginacionCoordinadores">
            <div class="ri-datagrid-per-page">
                <label for="perPageCoordinadores" class="text-xs">Filas por página:</label>
                <select id="perPageCoordinadores" onchange="cambiarFilasPorPaginaCoordinadores(this.value)" class="ri-select-per-page">
                    <option value="10" selected>10</option>
                    <option value="20">20</option>
                    <option value="30">30</option>
                </select>
            </div>
            <div class="ri-datagrid-info" id="infoPaginacionCoordinadores">
                Mostrando <strong>0</strong> a <strong>0</strong> de <strong>0</strong> coordinadores
            </div>
            <div class="ri-datagrid-pagination" id="controlesPaginacionCoordinadores">
                <!-- Botones renderizados por JS -->
            </div>
        </div>
    </div>

    <!-- Modal Wizard para Designar / Ratificar / Relevar Coordinador (Estándar Oficial Plantel EMS + SEPOMEX Omnibox · PLA-149) -->
    <div id="modalDesignarCoordinador" class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-5 bg-slate-900/70 backdrop-blur-xs hidden transition-all duration-300" role="dialog" aria-modal="true" aria-labelledby="tituloModalCoordinador">
        <div class="ri-modal-shell bg-[var(--ri-card-bg)] rounded-2xl shadow-2xl border border-slate-200 dark:border-slate-700 w-full max-w-5xl overflow-hidden transform transition-all duration-300 max-h-[92vh] flex flex-col text-slate-800 dark:text-slate-100">

            <!-- Encabezado Estándar Oficial (Estilo Plantel EMS) -->
            <div class="ri-modal-header flex items-center justify-between gap-3 px-6 py-3.5 border-b border-slate-200 dark:border-slate-700 shrink-0">
                <div>
                    <h3 id="tituloModalCoordinador" class="text-sm font-black uppercase tracking-wide text-slate-800 dark:text-white">Designar coordinador de plantel</h3>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Selecciona plantel, valida la CURP oficial (18 caracteres), localiza su domicilio SEPOMEX y registra contacto.</p>
                </div>
                <button type="button" onclick="cerrarModalDesignarCoordinador()" aria-label="Cerrar"
                    class="h-8 w-8 rounded-lg border border-slate-300 dark:border-slate-600 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer flex items-center justify-center">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>

            <!-- Barra de TabNav Wizard Estándar Institucional (4 Pestañas Limpias · PLA-149 / PLA-152) -->
            <div class="ri-modal-tabs px-6 pt-3 pb-0 bg-slate-50/60 dark:bg-slate-900/60 shrink-0" id="coordWizardTabs">
                <ul class="bs-nav-tabs" role="tablist" aria-label="Pasos de designación de coordinador">
                    <li class="bs-tab-item">
                        <button type="button" data-coord-step="1" onclick="irPasoWizardCoordinador(1)" role="tab" aria-selected="true"
                            class="coord-wiz-tab bs-tab bs-tab-active cursor-pointer">
                            <span class="w-5 h-5 rounded-full bg-teal-100 text-teal-800 flex items-center justify-center text-[10px] font-bold">1</span>
                            <span class="shrink-0">@include('partials.heroicons.building-library', ['solid' => false])</span>
                            <span>Plantel</span>
                        </button>
                    </li>
                    <li class="bs-tab-item">
                        <button type="button" data-coord-step="2" onclick="irPasoWizardCoordinador(2)" role="tab" aria-selected="false"
                            class="coord-wiz-tab bs-tab bs-tab-inactive cursor-pointer">
                            <span class="w-5 h-5 rounded-full bg-slate-200 text-slate-600 flex items-center justify-center text-[10px] font-bold">2</span>
                            <span class="shrink-0">@include('partials.heroicons.user', ['solid' => false])</span>
                            <span>CURP e Identidad</span>
                        </button>
                    </li>
                    <li class="bs-tab-item">
                        <button type="button" data-coord-step="3" onclick="irPasoWizardCoordinador(3)" role="tab" aria-selected="false"
                            class="coord-wiz-tab bs-tab bs-tab-inactive cursor-pointer">
                            <span class="w-5 h-5 rounded-full bg-slate-200 text-slate-600 flex items-center justify-center text-[10px] font-bold">3</span>
                            <i class="fas fa-location-dot text-xs shrink-0"></i>
                            <span>Domicilio</span>
                        </button>
                    </li>
                    <li class="bs-tab-item">
                        <button type="button" data-coord-step="4" onclick="irPasoWizardCoordinador(4)" role="tab" aria-selected="false"
                            class="coord-wiz-tab bs-tab bs-tab-inactive cursor-pointer">
                            <span class="w-5 h-5 rounded-full bg-slate-200 text-slate-600 flex items-center justify-center text-[10px] font-bold">4</span>
                            <span class="shrink-0">@include('partials.heroicons.document-check', ['solid' => false])</span>
                            <span>Contacto y Oficio</span>
                        </button>
                    </li>
                </ul>
            </div>

            <!-- Formulario Wizard (Superficie limpia sin paneles anidados innecesarios) -->
            <form id="formDesignarCoordinador" onsubmit="guardarDesignacionCoordinador(event)" class="p-6 sm:p-7 overflow-y-auto flex-1 text-xs space-y-5">

                <!-- PASO 1: PLANTEL REGISTRADO EN CONVOCATORIA VIGENTE -->
                <div id="coordWizardPanel1" class="coord-wiz-panel space-y-4">
                    <div class="space-y-3">
                        <div class="flex items-center justify-between gap-2 pb-1 border-b border-slate-100 dark:border-slate-800">
                            <label class="font-bold text-slate-800 dark:text-slate-100 text-xs sm:text-sm flex items-center gap-2">
                                <span class="text-teal-600 dark:text-teal-400">@include('partials.heroicons.building-library', ['solid' => false])</span>
                                <span>Plantel EMS Inscrito en la Convocatoria Vigente</span>
                                <span class="text-red-500 font-bold">*</span>
                            </label>
                            <span id="coordConvocatoriaTag" class="ri-badge ri-badge-primary">Convocatoria Activa</span>
                        </div>

                        @if($esDirectorEms && !empty($clavePlantelUser))
                            <input type="hidden" id="coord_clave_plantel" value="{{ $clavePlantelUser }}">
                            <select class="ri-select hidden" aria-hidden="true" tabindex="-1">
                                <option value="{{ $clavePlantelUser }}" selected>{{ $clavePlantelUser }}</option>
                            </select>
                            <div class="py-2 flex items-center justify-between gap-3">
                                <div class="flex items-center gap-3">
                                    <div class="size-9 rounded-lg bg-teal-600 text-white flex items-center justify-center font-mono font-bold text-xs">
                                        CCT
                                    </div>
                                    <div>
                                        <span class="text-xs font-bold text-slate-900 dark:text-white font-mono">{{ $clavePlantelUser }}</span>
                                        <span class="text-[11px] text-teal-700 dark:text-teal-300 block">Solo puedes administrar o relevar coordinadores de tu plantel asignado</span>
                                    </div>
                                </div>
                                <span class="ri-badge ri-badge-accent">Plantel Propio</span>
                            </div>
                        @else
                            <div class="space-y-2.5">
                                <div class="relative">
                                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                                        <i class="fas fa-search text-xs"></i>
                                    </span>
                                    <input type="text" id="coord_buscar_plantel" oninput="filtrarPlantelesSelect(this.value)" placeholder="Buscar por clave CCT, nombre de preparatoria o municipio..." class="ri-input w-full pl-8 text-xs font-medium">
                                </div>

                                <select id="coord_clave_plantel" required class="ri-select w-full text-xs font-semibold py-2.5">
                                    <option value="">Cargando planteles registrados en la convocatoria vigente...</option>
                                </select>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                    Únicamente se muestran los planteles incorporados a la convocatoria activa del Reto Iguana.
                                </p>
                            </div>
                        @endif
                    </div>

                    <div class="flex items-center justify-between pt-3 border-t border-slate-200 dark:border-slate-800">
                        <button type="button" onclick="cerrarModalDesignarCoordinador()" class="ri-btn ri-btn-outline text-xs px-4 py-2 cursor-pointer">
                            Cancelar
                        </button>
                        <button type="button" onclick="irPasoWizardCoordinador(2)" class="ri-btn ri-btn-primary text-xs px-5 py-2.5 cursor-pointer">
                            Siguiente: CURP e Identidad <i class="fas fa-arrow-right ml-1"></i>
                        </button>
                    </div>
                </div>

                <!-- PASO 2: CURP E IDENTIDAD (CON RELEVO / CAMBIO DE PERSONA SIEMPRE DISPONIBLE) -->
                <div id="coordWizardPanel2" class="coord-wiz-panel hidden space-y-4">
                    <div class="space-y-4">
                        <div>
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                                <label for="coord_curp" class="ri-label font-bold text-slate-800 dark:text-slate-100">
                                    CURP Oficial del Coordinador(a) <span class="text-red-500">*</span>
                                </label>
                                <div class="flex items-center gap-2">
                                    <span id="coord_curp_counter" class="text-[10.5px] font-mono font-bold text-slate-500">0 / 18</span>
                                    <span id="coordIdentidadLockBadge" class="hidden ri-badge ri-badge-primary">Identidad verificada (protegida)</span>
                                </div>
                            </div>
                            <div class="flex flex-col sm:flex-row gap-2">
                                <input type="text" id="coord_curp" minlength="18" maxlength="18" required autocomplete="off"
                                    placeholder="Ingresa los 18 caracteres de la CURP..."
                                    class="ri-input flex-1 font-mono text-xs uppercase font-bold tracking-widest text-slate-900 dark:text-white">
                                <button type="button" id="btnConsultarCurpCoord" onclick="consultarCurpCoordinador()" class="ri-btn ri-btn-secondary text-xs px-4 py-2 shrink-0 cursor-pointer">
                                    <i class="fas fa-search mr-1"></i> Consultar CURP
                                </button>
                                <button type="button" id="btnCambiarCurpCoord" onclick="habilitarCambioPersonaCoordinador()" class="hidden ri-btn ri-btn-outline text-xs px-3.5 py-2 shrink-0 cursor-pointer" title="Limpiar y asignar otra persona o CURP como coordinador del plantel">
                                    <i class="fas fa-user-pen mr-1"></i> Cambiar persona / CURP
                                </button>
                            </div>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                                Al completar los 18 caracteres se valida en el padrón. Puedes editar la CURP o usar <strong>Cambiar persona / CURP</strong> para relevar al coordinador o corregir cualquier conflicto.
                            </p>
                        </div>

                        <!-- Feedback de consulta CURP -->
                        <div id="coord_curp_estado_box" class="hidden rounded-xl p-3 border text-xs"></div>

                        <!-- Alerta de Traslado entre Planteles (1 coordinador = 1 plantel) -->
                        <div id="coord_alerta_traslado" class="hidden rounded-xl p-3.5 bg-amber-50 dark:bg-amber-950/50 border border-amber-300 dark:border-amber-700 space-y-2">
                            <div class="flex items-start gap-2.5 text-amber-900 dark:text-amber-200">
                                <i class="fas fa-exchange-alt mt-0.5 text-amber-600"></i>
                                <div>
                                    <p class="font-black text-xs">Coordinador(a) Vigente en Otro Plantel</p>
                                    <p id="coord_traslado_detalle" class="text-[11px] leading-relaxed mt-0.5"></p>
                                </div>
                            </div>
                            <label class="flex items-center gap-2 text-xs font-bold text-amber-950 dark:text-amber-100 cursor-pointer select-none pt-1">
                                <input type="checkbox" id="coord_confirmar_traslado" class="rounded border-amber-400 text-teal-600 focus:ring-teal-500">
                                <span>Confirmo mover a esta persona al plantel seleccionado y concluir su periodo previo.</span>
                            </label>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5 pt-1">
                            <div>
                                <label for="coord_nombre" class="ri-label block font-semibold mb-1 text-slate-700 dark:text-slate-300">Nombre(s) <span class="text-red-500">*</span></label>
                                <input type="text" id="coord_nombre" minlength="2" maxlength="100" required placeholder="Ej. Ana Patricia" class="ri-input w-full text-xs font-medium">
                            </div>
                            <div>
                                <label for="coord_primer_apellido" class="ri-label block font-semibold mb-1 text-slate-700 dark:text-slate-300">Primer Apellido <span class="text-red-500">*</span></label>
                                <input type="text" id="coord_primer_apellido" minlength="2" maxlength="100" required placeholder="Ej. Ramos" class="ri-input w-full text-xs font-medium">
                            </div>
                            <div>
                                <label for="coord_segundo_apellido" class="ri-label block font-semibold mb-1 text-slate-700 dark:text-slate-300">Segundo Apellido</label>
                                <input type="text" id="coord_segundo_apellido" maxlength="100" placeholder="Ej. Silva (opcional)" class="ri-input w-full text-xs font-medium">
                            </div>
                            <div>
                                <label for="coord_codigo_genero" class="ri-label block font-semibold mb-1 text-slate-700 dark:text-slate-300">Género</label>
                                <select id="coord_codigo_genero" class="ri-select w-full text-xs font-medium">
                                    <option value="">-- Seleccionar --</option>
                                    <option value="M">Masculino</option>
                                    <option value="F">Femenino</option>
                                </select>
                            </div>
                            <div class="sm:col-span-2">
                                <label for="coord_fecha_nacimiento" class="ri-label block font-semibold mb-1 text-slate-700 dark:text-slate-300">Fecha de Nacimiento</label>
                                <input type="date" id="coord_fecha_nacimiento" class="ri-input w-full text-xs font-medium">
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-between pt-3 border-t border-slate-200 dark:border-slate-800">
                        <button type="button" onclick="irPasoWizardCoordinador(1)" class="ri-btn ri-btn-outline text-xs px-4 py-2 cursor-pointer">
                            <i class="fas fa-arrow-left mr-1"></i> Anterior: Plantel
                        </button>
                        <button type="button" id="btnCoordPaso2Siguiente" onclick="irPasoWizardCoordinador(3)" class="ri-btn ri-btn-primary text-xs px-5 py-2.5 cursor-pointer">
                            Siguiente: Domicilio <i class="fas fa-arrow-right ml-1"></i>
                        </button>
                    </div>
                </div>

                <!-- PASO 3: LOCALIZACIÓN Y DOMICILIO PARTICULAR (SEPOMEX OMNIBOX · PLA-149) -->
                <div id="coordWizardPanel3" class="coord-wiz-panel hidden space-y-4">
                    <div class="space-y-4">
                        <x-buscador-domicilio-sepomex
                            prefix="coord"
                            cp-id="coord_codigo_postal"
                            asentamiento-id="coord_id_asentamiento"
                            titulo="Localización de Domicilio Particular" />

                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 pt-2 border-t border-slate-100 dark:border-slate-800">
                            <div class="sm:col-span-6">
                                <label for="coord_calle" class="ri-label block font-semibold mb-1 text-slate-700 dark:text-slate-300">Calle</label>
                                <input type="text" id="coord_calle" maxlength="150" placeholder="Ej. Av. Hidalgo" class="ri-input w-full text-xs uppercase font-medium">
                            </div>
                            <div class="sm:col-span-3">
                                <label for="coord_numero_exterior" class="ri-label block font-semibold mb-1 text-slate-700 dark:text-slate-300">Número</label>
                                <input type="text" id="coord_numero_exterior" maxlength="30" placeholder="Ej. 124 o S/N" class="ri-input w-full text-xs font-medium font-mono">
                            </div>
                            <div class="sm:col-span-3">
                                <label for="coord_numero_interior" class="ri-label block font-semibold mb-1 text-slate-700 dark:text-slate-300">Número interior (opcional)</label>
                                <input type="text" id="coord_numero_interior" maxlength="30" placeholder="Opcional" class="ri-input w-full text-xs font-medium font-mono">
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-between pt-3 border-t border-slate-200 dark:border-slate-800">
                        <button type="button" onclick="irPasoWizardCoordinador(2)" class="ri-btn ri-btn-outline text-xs px-4 py-2 cursor-pointer">
                            <i class="fas fa-arrow-left mr-1"></i> Anterior: Identidad
                        </button>
                        <button type="button" onclick="irPasoWizardCoordinador(4)" class="ri-btn ri-btn-primary text-xs px-5 py-2.5 cursor-pointer">
                            Siguiente: Contacto y Oficio <i class="fas fa-arrow-right ml-1"></i>
                        </button>
                    </div>
                </div>

                <!-- PASO 4: CONTACTO, OFICIO Y VIGENCIA -->
                <div id="coordWizardPanel4" class="coord-wiz-panel hidden space-y-4">
                    <div class="space-y-3">
                        <label class="font-bold text-slate-800 dark:text-slate-100 text-xs sm:text-sm flex items-center gap-2 pb-1 border-b border-slate-100 dark:border-slate-800">
                            <span class="text-teal-600 dark:text-teal-400">@include('partials.heroicons.document-check', ['solid' => false])</span>
                            <span>Acceso Institucional, Contacto y Nombramiento Oficial</span>
                        </label>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <label for="coord_correo" class="ri-label block font-semibold mb-1 text-slate-700 dark:text-slate-300">Correo Electrónico Oficial <span class="text-red-500">*</span></label>
                                <input type="email" id="coord_correo" maxlength="150" required placeholder="coordinador@institucion.edu.mx" class="ri-input w-full text-xs font-medium">
                                <span class="text-[10px] text-teal-600 dark:text-teal-400 mt-1 block">Cuenta de acceso único con rol COORD.</span>
                            </div>
                            <div>
                                <label for="coord_telefono" class="ri-label block font-semibold mb-1 text-slate-700 dark:text-slate-300">Teléfono de Contacto (10 dígitos)</label>
                                <input type="tel" id="coord_telefono" maxlength="10" pattern="[0-9]{10}" placeholder="Ej. 3111234567" class="ri-input w-full text-xs font-medium font-mono">
                                <span class="text-[10px] text-slate-500 dark:text-slate-400 mt-1 block">10 dígitos numéricos sin espacios ni guiones.</span>
                            </div>
                            <div>
                                <label for="coord_oficio" class="ri-label block font-semibold mb-1 text-slate-700 dark:text-slate-300">Oficio de Designación Institucional</label>
                                <input type="text" id="coord_oficio" maxlength="100" placeholder="Ej. OF-ITNN-2027-019" class="ri-input w-full text-xs font-medium">
                            </div>
                            <div>
                                <label for="coord_fecha_inicio" class="ri-label block font-semibold mb-1 text-slate-700 dark:text-slate-300">Fecha de Inicio de Gestión <span class="text-red-500">*</span></label>
                                <input type="date" id="coord_fecha_inicio" required value="{{ date('Y-m-d') }}" class="ri-input w-full text-xs font-medium">
                            </div>
                        </div>
                    </div>

                    <!-- Botones de Acción -->
                    <div class="flex items-center justify-between gap-3 pt-4 border-t border-slate-200 dark:border-slate-800 shrink-0">
                        <button type="button" onclick="irPasoWizardCoordinador(3)" class="ri-btn ri-btn-outline text-xs px-4 py-2 cursor-pointer">
                            <i class="fas fa-arrow-left mr-1"></i> Anterior: Domicilio
                        </button>
                        <div class="flex items-center gap-2">
                            <button type="button" onclick="cerrarModalDesignarCoordinador()" class="ri-btn ri-btn-outline text-xs px-4 py-2 cursor-pointer">
                                Cancelar
                            </button>
                            <button type="submit" id="btnGuardarCoordinador" class="ri-btn ri-btn-primary text-xs px-5 py-2.5 flex items-center gap-2 shadow-lg cursor-pointer">
                                <i class="fas fa-check-circle"></i> Guardar y Acreditar Coordinador
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Carga modular del asset desacoplado con control de versiones dinámico (PLA-070) -->
    <script src="{{ asset('js/modulos/coordinadores.js') }}?v={{ filemtime(public_path('js/modulos/coordinadores.js')) }}"></script>
    <script>
        if (window.RetoIguana && window.RetoIguana.Coordinadores) {
            window.RetoIguana.Coordinadores.inicializar({
                esDirector: {{ $esDirectorEms ? 'true' : 'false' }},
                clavePlantel: '{{ $clavePlantelUser }}'
            });
        }
    </script>
</div>
