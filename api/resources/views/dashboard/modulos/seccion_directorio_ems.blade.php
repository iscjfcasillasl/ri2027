<div class="space-y-6" id="contenedorDirectorioEms">
    <!-- 1. Encabezado compacto del Directorio de Escuelas de Nivel Medio Superior -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <h2 class="ri-section-title text-lg sm:text-xl flex items-center gap-2.5">
                    <span class="w-8 h-8 rounded-lg flex items-center justify-center bg-[var(--ri-accent-soft)] text-[var(--ri-accent)]">
                        <i class="fas fa-school text-sm" aria-hidden="true"></i>
                    </span>
                    <span>Escuelas de Nivel Medio Superior (Bachilleratos y Preparatorias)</span>
                    <span class="sr-only">Planteles EMS</span>
                </h2>
                <span id="faseActivaEms" class="ri-badge ri-badge-accent" title="Fase activa de la convocatoria">Fase 1</span>
            </div>
            <p class="text-xs sm:text-sm text-slate-500">Padrón de bachilleratos, preparatorias y colegios de Educación Media Superior</p>
        </div>

        <div class="flex items-center gap-2 shrink-0">
            <button type="button" onclick="abrirModalAgregarPlantelEms()" class="ri-btn ri-btn-primary">
                <i class="fas fa-plus"></i>
                <span>Agregar plantel</span>
            </button>
            <button type="button" onclick="abrirModalLogosSubsistemas()" class="ri-btn ri-btn-outline">
                <i class="fas fa-layer-group"></i>
                <span>Logotipos</span>
            </button>
            <button type="button" onclick="recargarDirectorioEms()" title="Actualizar"
                aria-label="Actualizar padrón" class="ri-btn ri-btn-outline px-3">
                <i class="fas fa-rotate" id="iconoRecargaEms"></i>
            </button>
        </div>
    </div>


    <!-- 2. KPIs reales del padrón nacional -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3" id="metricasDirectorioEms">
        <div class="ri-card p-4 flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-teal-50 dark:bg-teal-950/60 text-teal-600 dark:text-teal-300 flex items-center justify-center shrink-0">
                <i class="fas fa-school"></i>
            </div>
            <div>
                <span class="block text-[11px] uppercase tracking-wider text-slate-500 dark:text-slate-400 font-bold">Planteles inscritos</span>
                <span class="text-xl font-black text-slate-800 dark:text-slate-100 font-mono" id="statPlantelesInscritos">0</span>
            </div>
        </div>

        <div class="ri-card p-4 flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-300 flex items-center justify-center shrink-0">
                <i class="fas fa-circle-check"></i>
            </div>
            <div>
                <span class="block text-[11px] uppercase tracking-wider text-slate-500 dark:text-slate-400 font-bold">Participantes activos</span>
                <span class="text-xl font-black text-emerald-600 dark:text-emerald-300 font-mono" id="statParticipantesActivos">0</span>
            </div>
        </div>

        <div class="ri-card p-4 flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-sky-50 dark:bg-sky-950/60 text-sky-600 dark:text-sky-300 flex items-center justify-center shrink-0">
                <i class="fas fa-layer-group"></i>
            </div>
            <div>
                <span class="block text-[11px] uppercase tracking-wider text-slate-500 dark:text-slate-400 font-bold">Subsistemas participantes</span>
                <span class="text-xl font-black text-sky-600 dark:text-sky-300 font-mono" id="statSubsistemasParticipantes">0</span>
            </div>
        </div>
    </div>

    <!-- 3. Barra de Filtros Dinámicos -->
    <div class="bg-[var(--ri-card-bg)] rounded-2xl p-5 border border-slate-200 dark:border-slate-700 shadow-xs space-y-4">
        <div class="flex flex-col md:flex-row items-center gap-3">
            <!-- Búsqueda en texto libre -->
            <div class="relative flex-1 w-full">
                <i class="fas fa-search absolute left-4 top-3 text-slate-400 dark:text-slate-300 text-xs"></i>
                <input type="text" id="buscadorTextoEms" oninput="alCambiarBuscadorEms()" maxlength="120"
                    placeholder="Buscar CCT, plantel o localidad…"
                    class="ri-input ri-input--icon-left text-xs sm:text-sm" />
            </div>

            <!-- Botón limpiar -->
            <button type="button" onclick="limpiarFiltrosEms()"
                class="ri-btn ri-btn-outline text-xs flex items-center gap-2 shrink-0 cursor-pointer">
                <i class="fas fa-broom"></i>
                <span>Limpiar</span>
            </button>
        </div>

        <!-- Fila de Selectores de Filtro -->
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-3 pt-2 border-t border-[var(--ri-border-subtle)]">
            <!-- Estado -->
            <div>
                <label for="filtroEstadoEms" class="ri-label text-[11px]">
                    <i class="fas fa-map-location-dot text-teal-600 dark:text-teal-300 mr-1"></i> Estado
                </label>
                <select id="filtroEstadoEms" onchange="alCambiarEstadoEms()" class="ri-select text-xs font-medium">
                    <option value="TODOS" selected>Todos los estados</option>
                </select>
            </div>

            <!-- Municipio -->
            <div>
                <label for="filtroMunicipioEms" class="ri-label text-[11px]">
                    <i class="fas fa-city text-teal-600 dark:text-teal-300 mr-1"></i> Municipio
                </label>
                <select id="filtroMunicipioEms" onchange="alCambiarMunicipioEms()" disabled
                    class="ri-select text-xs font-medium disabled:opacity-60 disabled:cursor-not-allowed">
                    <option value="TODOS">Selecciona un estado primero</option>
                </select>
            </div>

            <!-- Localidad -->
            <div>
                <label for="filtroLocalidadEms" class="ri-label text-[11px]">
                    <i class="fas fa-location-dot text-teal-600 dark:text-teal-300 mr-1"></i> Localidad
                </label>
                <select id="filtroLocalidadEms" onchange="alCambiarLocalidadEms()" disabled
                    class="ri-select text-xs font-medium disabled:opacity-60 disabled:cursor-not-allowed">
                    <option value="TODOS">Selecciona un municipio primero</option>
                </select>
            </div>

            <!-- Subsistema -->
            <div>
                <label for="filtroSubsistemaEms" class="ri-label text-[11px]">
                    <i class="fas fa-sitemap text-teal-600 dark:text-teal-300 mr-1"></i> Subsistema
                </label>
                <select id="filtroSubsistemaEms" onchange="consultarPlantelesEms(1)" class="ri-select text-xs font-medium">
                    <option value="TODOS">Todos los subsistemas</option>
                </select>
            </div>

            <!-- Sostenimiento / Régimen (Dinámico PLA-067) -->
            <div>
                <label for="filtroSostenimientoEms" class="ri-label text-[11px]">
                    <i class="fas fa-landmark text-teal-600 dark:text-teal-300 mr-1"></i> Régimen
                </label>
                <select id="filtroSostenimientoEms" onchange="consultarPlantelesEms(1)" class="ri-select text-xs font-medium">
                    <option value="TODOS">Todos los regímenes</option>
                </select>
            </div>

        </div>
    </div>

    <!-- 4. Tabla Dinámica de Planteles EMS Inscritos -->
    <div class="bg-[var(--ri-card-bg)] rounded-2xl border border-slate-200 dark:border-slate-700 shadow-xs overflow-hidden relative">
        <!-- Indicador de Carga -->
        <div id="cargandoPlantelesEms"
            class="hidden absolute inset-0 bg-white/70 dark:bg-slate-900/75 backdrop-blur-xs z-20 flex items-center justify-center">
            <div
                class="flex items-center gap-3 px-5 py-3 rounded-2xl bg-[var(--ri-card-bg)] border border-slate-200 dark:border-slate-700 shadow-lg">
                <i class="fas fa-spinner fa-spin text-teal-600 dark:text-teal-300 text-lg"></i>
                <span class="text-xs font-bold text-slate-700 dark:text-slate-200">Cargando planteles...</span>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs sm:text-sm" id="tablaDirectorioPlanteles">
                <thead>
                    <tr
                        class="bg-slate-50 dark:bg-slate-900 border-b border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-200 uppercase tracking-wider text-[11px]">
                        <th class="py-3.5 px-4 font-bold">Plantel / CCT</th>
                        <th class="py-3.5 px-4 font-bold">Subsistema</th>
                        <th class="py-3.5 px-4 font-bold">Ubicación</th>
                        <th class="py-3.5 px-4 font-bold">Director / Contacto</th>
                        <th class="py-3.5 px-4 font-bold text-center">Estado</th>
                        <th class="py-3.5 px-4 font-bold text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-700 text-slate-700 dark:text-slate-200" id="tbodyPlantelesEms">
                    <!-- Filas renderizadas vía JS -->
                </tbody>
            </table>
        </div>

        <!-- 5. Pie de Paginación Institucional (PLA-069) -->
        <div class="ri-datagrid-footer" id="footerPaginacionEms">
            <div class="ri-datagrid-per-page">
                <label for="perPageEms" class="text-xs">Filas por página:</label>
                <select id="perPageEms" onchange="cambiarFilasPorPaginaEms(this.value)" class="ri-select-per-page">
                    <option value="10" selected>10</option>
                    <option value="20">20</option>
                    <option value="30">30</option>
                </select>
            </div>
            <div class="ri-datagrid-info" id="infoPaginacionEms">
                Cargando registros...
            </div>
            <div class="ri-datagrid-pagination" id="controlesPaginacionEms">
                <!-- Botones de paginación dinámicos -->
            </div>
        </div>
    </div>
</div>

<!-- ========================================================================= -->
<!-- MODAL: Editar y Complementar Información del Plantel EMS (PLA-056)         -->
<!-- ========================================================================= -->
<div id="modalEditarPlantelEms" class="fixed inset-0 z-50 hidden overflow-y-auto bg-slate-900/70 backdrop-blur-xs p-4" role="dialog" aria-modal="true" aria-labelledby="tituloModalEditarPlantelEms">
    <div class="modal-dialog-ems ri-modal-shell w-full max-w-[min(1440px,98vw)] max-h-[92vh] mx-auto my-6 flex flex-col">
        <!-- Encabezado compacto -->
        <div class="ri-modal-header">
            <div>
                <h3 id="tituloModalEditarPlantelEms" class="ri-modal-title">Editar Información del Plantel EMS</h3>
                <p class="ri-modal-subtitle" id="modalPlantelSubtitulo">CCT: -</p>
            </div>
            <button type="button" onclick="cerrarModalEditarPlantel()" aria-label="Cerrar" class="ri-modal-close">
                <i class="fas fa-times text-xs"></i>
            </button>
        </div>

        <!-- Barra de TabNav Wizard Estándar Institucional (3 Pestañas · PLA-148 / PLA-152) -->
        <div class="ri-modal-tabs px-6 pt-3 pb-0 shrink-0">
            <ul class="bs-nav-tabs" role="tablist" aria-label="Pasos de edición del plantel">
                <li class="bs-tab-item">
                    <button type="button" id="tabWizardBtnPaso1" data-ems-wizard-tab="1" role="tab"
                        aria-selected="true"
                        class="bs-tab bs-tab-active cursor-pointer">
                        <span class="w-5 h-5 rounded-full bg-teal-100 dark:bg-teal-900/60 text-teal-800 dark:text-teal-200 flex items-center justify-center text-[10px] font-bold">1</span>
                        <i class="fas fa-school text-xs"></i>
                        <span>Datos del Plantel</span>
                    </button>
                </li>
                <li class="bs-tab-item">
                    <button type="button" id="tabWizardBtnPaso2" data-ems-wizard-tab="2" role="tab"
                        aria-selected="false"
                        class="bs-tab bs-tab-inactive cursor-pointer">
                        <span class="w-5 h-5 rounded-full bg-slate-200 dark:bg-slate-700 text-slate-600 dark:text-slate-200 flex items-center justify-center text-[10px] font-bold">2</span>
                        <i class="fas fa-location-dot text-xs"></i>
                        <span>Localización y Domicilio</span>
                    </button>
                </li>
                <li class="bs-tab-item">
                    <button type="button" id="tabWizardBtnPaso3" data-ems-wizard-tab="3" role="tab"
                        aria-selected="false"
                        class="bs-tab bs-tab-inactive cursor-pointer">
                        <span class="w-5 h-5 rounded-full bg-slate-200 dark:bg-slate-700 text-slate-600 dark:text-slate-200 flex items-center justify-center text-[10px] font-bold">3</span>
                        <i class="fas fa-user-tie text-xs"></i>
                        <span>Designación del Director(a) actual</span>
                    </button>
                </li>
            </ul>
        </div>

        <!-- Formulario Modal (novalidate para validar explícitamente por pestaña sin bloqueo silencioso · PLA-150) -->
        <form id="formEditarPlantelEms" novalidate class="p-6 space-y-4 overflow-y-auto flex-1">
            <input type="hidden" id="editClavePlantel" name="clave_plantel" />

            <!-- ============================================================= -->
            <!-- PASO 1: DATOS DEL PLANTEL Y CONTACTO (Logotipo Sin Marco)      -->
            <!-- ============================================================= -->
            <div id="pasoWizardPlantelUbicacion" class="space-y-4">

                <!-- Fila Superior: Logotipo Oficial sin marco a la izquierda + Datos del Plantel a la derecha -->
                <div class="flex flex-col md:flex-row gap-6 items-start">

                    <!-- A la izquierda: Logotipo oficial del plantel (SIN MARCO · PLA-148) -->
                    <div class="w-full md:w-52 shrink-0 flex flex-col items-center justify-center p-2 text-center bg-transparent border-0">
                        <span class="text-[11px] font-black uppercase tracking-wide text-teal-700 dark:text-teal-400 block mb-2.5">
                            <i class="fas fa-image mr-1"></i> Logotipo oficial
                        </span>

                        <div class="w-28 h-28 bg-transparent border-0 flex items-center justify-center overflow-hidden shrink-0 mb-2.5">
                            <img id="previewLogoPlantel" src="" alt="Logo oficial del plantel"
                                class="max-w-full max-h-full object-contain hidden bg-transparent border-0 shadow-none" />
                            <span id="placeholderLogoPlantel" class="text-slate-400 text-[11px] font-semibold px-2">Sin logotipo</span>
                        </div>

                        <div class="w-full">
                            <input type="file" id="editFileLogoPlantel" name="logo_plantel"
                                accept="image/png,image/jpeg,image/webp"
                                onchange="alSeleccionarLogoPlantel(event)"
                                class="block w-full text-[10px] text-slate-500 file:mr-1 file:py-1 file:px-2.5 file:rounded-md file:border-0 file:text-[10px] file:font-bold file:bg-teal-50 file:text-teal-700 hover:file:bg-teal-100 cursor-pointer" />
                            <p class="text-[9.5px] text-slate-400 mt-1">PNG, JPG o WEBP · Máx. 2 MB</p>
                        </div>
                    </div>

                    <!-- A la derecha: Datos del plantel escolar y contacto -->
                    <div class="flex-1 min-w-0 space-y-3.5">
                        <div class="flex items-center gap-2 text-[11px] font-black uppercase tracking-wide text-teal-700 dark:text-teal-400 pb-1 border-b border-slate-100 dark:border-slate-800">
                            <i class="fas fa-id-card"></i>
                            <span>Datos del plantel escolar</span>
                        </div>

                        <!-- Primera fila: CCT, Subsistema Educativo, Régimen -->
                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                            <div class="sm:col-span-3">
                                <label for="editCctDisplay" class="ri-label">CCT</label>
                                <input type="text" id="editCctDisplay" readonly
                                    class="ri-input bg-slate-100 dark:bg-slate-800 font-mono font-bold text-teal-700 dark:text-teal-300" />
                            </div>
                            <div class="sm:col-span-5">
                                <label for="editCodigoSubsistema" class="ri-label">Subsistema educativo</label>
                                <select id="editCodigoSubsistema" name="codigo_subsistema" class="ri-select">
                                    <!-- Opciones cargadas por JS -->
                                </select>
                            </div>
                            <div class="sm:col-span-4">
                                <label for="editTipoSostenimiento" class="ri-label">Régimen</label>
                                <select id="editTipoSostenimiento" name="tipo_sostenimiento" class="ri-select">
                                    <option value="PUBLICO">PÚBLICO</option>
                                    <option value="PRIVADO">PRIVADO</option>
                                </select>
                            </div>
                        </div>

                        <!-- Segunda fila: Nombre oficial y Nombre corto -->
                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                            <div class="sm:col-span-8">
                                <label for="editNombrePlantel" class="ri-label">Nombre oficial <span class="text-rose-600">*</span></label>
                                <input type="text" id="editNombrePlantel" name="nombre" required maxlength="350"
                                    placeholder="NOMBRE COMPLETO DEL PLANTEL"
                                    oninput="this.value = this.value.toUpperCase();"
                                    class="ri-input uppercase font-semibold" />
                            </div>
                            <div class="sm:col-span-4">
                                <label for="editNombreCorto" class="ri-label">Nombre corto</label>
                                <input type="text" id="editNombreCorto" name="nombre_corto" maxlength="100"
                                    placeholder="EJ. CECYTEN SAN PEDRO" oninput="this.value = this.value.toUpperCase();"
                                    class="ri-input uppercase font-semibold" />
                            </div>
                        </div>

                        <!-- Tercera fila: Contacto institucional -->
                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 pt-1">
                            <div class="sm:col-span-3">
                                <label for="editTelefono" class="ri-label">Teléfono</label>
                                <input type="tel" id="editTelefono" name="telefono_contacto" maxlength="15"
                                    placeholder="3111234567" class="ri-input font-mono" />
                            </div>
                            <div class="sm:col-span-5">
                                <label for="editCorreo" class="ri-label">Correo electrónico <span class="text-rose-600">*</span></label>
                                <input type="email" id="editCorreo" name="correo_contacto" required maxlength="150"
                                    placeholder="direccion@cbtis100.edu.mx" class="ri-input" />
                            </div>
                            <div class="sm:col-span-4">
                                <label for="editSitioWeb" class="ri-label">Sitio web</label>
                                <input type="text" id="editSitioWeb" name="sitio_web" maxlength="255"
                                    placeholder="https://..." class="ri-input" />
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ============================================================= -->
            <!-- PASO 2: LOCALIZACIÓN Y DOMICILIO DEL PLANTEL (SEPOMEX)        -->
            <!-- ============================================================= -->
            <div id="pasoWizardDomicilioPlantel" class="hidden space-y-4">
                <x-buscador-domicilio-sepomex
                    prefix="plantel_ems"
                    cp-id="plantel_ems_codigo_postal"
                    asentamiento-id="plantel_ems_id_asentamiento"
                    titulo="Localización de domicilio"
                    :requerido="true" />

                <!-- Domicilio homogenizado: Calle, Número y Número interior (opcional) (PLA-150) -->
                <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 pt-2 border-t border-slate-100 dark:border-slate-800">
                    <div class="sm:col-span-6">
                        <label for="editCalle" class="ri-label">Calle</label>
                        <input type="text" id="editCalle" name="calle" maxlength="120"
                            placeholder="EJ. AV. PRINCIPAL"
                            class="ri-input uppercase" />
                    </div>
                    <div class="sm:col-span-3">
                        <label for="editNumeroExterior" class="ri-label">Número</label>
                        <input type="text" id="editNumeroExterior" name="numero_exterior" maxlength="30"
                            placeholder="EJ. 123 O S/N"
                            class="ri-input uppercase font-mono" />
                    </div>
                    <div class="sm:col-span-3">
                        <label for="editNumeroInterior" class="ri-label">Número interior (opcional)</label>
                        <input type="text" id="editNumeroInterior" name="numero_interior" maxlength="30"
                            placeholder="Opcional"
                            class="ri-input uppercase font-mono" />
                    </div>
                </div>
                <input type="hidden" id="editCalleNumero" name="calle_y_numero" />
            </div>

            <!-- ============================================================= -->
            <!-- PASO 3: DESIGNACIÓN Y VERIFICACIÓN DEL DIRECTOR(A) ACTUAL     -->
            <!-- ============================================================= -->
            <div id="pasoWizardDirector" class="hidden space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2 pb-1 border-b border-slate-100 dark:border-slate-800">
                    <div class="flex items-center gap-2 text-[11px] font-black uppercase tracking-wide text-teal-700 dark:text-teal-400">
                        <i class="fas fa-user-tie"></i>
                        <span>Designación del Director(a) actual</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span id="editDirectorCurpCounter" class="text-[10.5px] font-mono font-bold text-slate-500">0 / 18</span>
                        <span id="editDirectorIdentidadBadge" class="hidden ri-badge ri-badge-primary">CURP verificada en padrón</span>
                    </div>
                </div>

                <!-- Verificación previa de CURP del Director(a) -->
                <div class="space-y-2">
                    <label for="editCurpDirector" class="ri-label">CURP del director(a) <span class="text-rose-600">*</span></label>
                    <div class="flex flex-col sm:flex-row gap-2">
                        <input type="text" id="editCurpDirector" name="curp_director_actual" maxlength="18" autocomplete="off"
                            placeholder="Ingresa los 18 caracteres RENAPO..."
                            oninput="alEscribirCurpDirector()"
                            class="ri-input flex-1 font-mono font-bold uppercase tracking-widest" />
                        <button type="button" id="btnConsultarCurpDirector" onclick="consultarCurpDirectorPlantel()"
                            class="ri-btn ri-btn-secondary shrink-0 text-xs cursor-pointer">
                            <i class="fas fa-search"></i>
                            <span>Verificar CURP</span>
                        </button>
                        <button type="button" id="btnCambiarCurpDirector" onclick="habilitarCambioPersonaDirector()"
                            class="hidden ri-btn ri-btn-outline shrink-0 text-xs cursor-pointer"
                            title="Limpiar y asignar otra persona o CURP como director(a) del plantel">
                            <i class="fas fa-user-pen"></i>
                            <span>Cambiar persona / CURP</span>
                        </button>
                    </div>
                    <span class="ri-help">Al completar 18 caracteres se verifica automáticamente si existe en el padrón y se valida que no sea alumno ni esté asignado en otro plantel.</span>
                    <div id="editDirectorCurpEstadoBox" class="hidden rounded-xl p-3 border text-xs"></div>
                </div>

                <!-- Datos estructurados obligatorios del Director(a) -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label for="editDirectorNombre" class="ri-label">Nombre(s) <span class="text-rose-600">*</span></label>
                        <input type="text" id="editDirectorNombre" name="director_nombre" maxlength="100"
                            placeholder="EJ. JUAN CARLOS"
                            oninput="this.value = this.value.toUpperCase();"
                            class="ri-input uppercase font-semibold" />
                    </div>
                    <div>
                        <label for="editDirectorPrimerApellido" class="ri-label">Primer apellido <span class="text-rose-600">*</span></label>
                        <input type="text" id="editDirectorPrimerApellido" name="director_primer_apellido" maxlength="100"
                            placeholder="EJ. PÉREZ"
                            oninput="this.value = this.value.toUpperCase();"
                            class="ri-input uppercase font-semibold" />
                    </div>
                    <div>
                        <label for="editDirectorSegundoApellido" class="ri-label">Segundo apellido</label>
                        <input type="text" id="editDirectorSegundoApellido" name="director_segundo_apellido" maxlength="100"
                            placeholder="EJ. GONZÁLEZ (OPCIONAL)"
                            oninput="this.value = this.value.toUpperCase();"
                            class="ri-input uppercase font-semibold" />
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                    <div class="sm:col-span-5">
                        <label for="editDirectorCorreo" class="ri-label">Correo electrónico del director(a) <span class="text-rose-600">*</span></label>
                        <input type="email" id="editDirectorCorreo" name="director_correo" maxlength="150"
                            placeholder="director@plantel.edu.mx"
                            class="ri-input" />
                        <span class="ri-help">Se enviará invitación/notificación a este correo y al correo oficial del plantel.</span>
                    </div>
                    <div class="sm:col-span-3">
                        <label for="editDirectorTelefono" class="ri-label">Teléfono del director(a)</label>
                        <input type="tel" id="editDirectorTelefono" name="director_telefono" maxlength="15"
                            placeholder="3111234567"
                            class="ri-input font-mono" />
                    </div>
                    <div class="sm:col-span-2">
                        <label for="editDirectorGenero" class="ri-label">Género</label>
                        <select id="editDirectorGenero" name="director_codigo_genero" class="ri-select">
                            <option value="">--</option>
                            <option value="M">Masculino</option>
                            <option value="F">Femenino</option>
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="editDirectorFechaNacimiento" class="ri-label">Fecha nac.</label>
                        <input type="date" id="editDirectorFechaNacimiento" name="director_fecha_nacimiento" class="ri-input" />
                    </div>
                </div>

                <input type="hidden" id="editNombreDirectorManual" name="nombre_director_manual" />

                <!-- Participación activa y activación automática en Reto Iguana -->
                <div class="flex items-center justify-between gap-4 pt-3 border-t border-slate-200 dark:border-slate-700">
                    <div>
                        <span class="text-xs font-black uppercase tracking-wide text-teal-900 dark:text-teal-300 block">
                            Participación activa en Reto Iguana (Estado: ACTIVO)
                        </span>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                            Al guardar con director verificado y correos válidos, se envía notificación/invitación al plantel y al director y el estado pasa a <strong>ACTIVO</strong>.
                        </p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer shrink-0">
                        <input type="checkbox" id="editParticipaEvento" name="participa_evento" value="1"
                            class="sr-only peer">
                        <div
                            class="w-11 h-6 bg-slate-300 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-teal-600">
                        </div>
                    </label>
                </div>
            </div>

            <!-- Footer / Botonera de Navegación del Wizard -->
            <div class="ri-modal-footer justify-between px-0 pb-0 pt-4 shrink-0">
                <button type="button" id="btnCerrarModalEditarPlantel" class="ri-btn ri-btn-outline">
                    Cancelar
                </button>

                <div class="flex items-center gap-2">
                    <!-- Botón Volver a Paso anterior -->
                    <button type="button" id="btnWizardAnterior" data-ems-wizard-nav="-1"
                        class="ri-btn ri-btn-secondary hidden">
                        <i class="fas fa-arrow-left"></i>
                        <span>Anterior</span>
                    </button>

                    <!-- Botón Ir a Paso siguiente -->
                    <button type="button" id="btnWizardSiguiente" data-ems-wizard-nav="1"
                        class="ri-btn ri-btn-secondary">
                        <span>Localización y Domicilio</span>
                        <i class="fas fa-arrow-right"></i>
                    </button>

                    <!-- Botón Guardar cambios (siempre disponible) -->
                    <button type="submit" id="btnGuardarPlantel" class="ri-btn ri-btn-primary">
                        <i class="fas fa-save"></i>
                        <span>Guardar cambios</span>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- ========================================================================= -->
<!-- MODAL: Agregar plantel desde el padrón nacional (PLA-055)                  -->
<!-- ========================================================================= -->
<div id="modalAgregarPlantelEms" class="fixed inset-0 z-50 hidden overflow-y-auto bg-slate-900/70 backdrop-blur-xs p-4" role="dialog" aria-modal="true" aria-labelledby="tituloModalAgregarPlantelEms">
    <div class="ri-modal-shell w-full max-w-[min(1280px,96vw)] max-h-[90vh] mx-auto my-8 flex flex-col">
        <!-- Encabezado simple -->
        <div class="ri-modal-header">
            <div>
                <h3 id="tituloModalAgregarPlantelEms" class="ri-modal-title">Agregar plantel</h3>
                <p class="ri-modal-subtitle">Selecciona Estado, Municipio y Localidad para filtrar el padrón.</p>
            </div>
            <button type="button" onclick="cerrarModalAgregarPlantelEms()" aria-label="Cerrar" class="ri-modal-close">
                <i class="fas fa-times text-xs"></i>
            </button>
        </div>

        <div class="p-5 space-y-3 overflow-y-auto flex-1">
            <!-- Una sola fila de filtros -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-2">
                <div>
                    <label for="agregarEstadoEms" class="ri-label">Estado</label>
                    <select id="agregarEstadoEms" onchange="alCambiarEstadoDisponiblesEms()" class="ri-select">
                        <option value="TODOS">Seleccione un estado</option>
                    </select>
                </div>
                <div>
                    <label for="agregarMunicipioEms" class="ri-label">Municipio</label>
                    <select id="agregarMunicipioEms" onchange="alCambiarMunicipioDisponiblesEms()" class="ri-select"
                        disabled>
                        <option value="TODOS">Seleccione un municipio</option>
                    </select>
                </div>
                <div>
                    <label for="agregarLocalidadEms" class="ri-label">Localidad</label>
                    <select id="agregarLocalidadEms" onchange="alCambiarLocalidadDisponiblesEms()" class="ri-select" disabled>
                        <option value="TODOS">Todas</option>
                    </select>
                </div>
                <div>
                    <label for="agregarSubsistemaEms" class="ri-label">Subsistema</label>
                    <select id="agregarSubsistemaEms" onchange="cargarDisponiblesEms()" class="ri-select" disabled>
                        <option value="TODOS">Todos</option>
                    </select>
                </div>
            </div>

            <div class="flex items-center justify-between gap-2">
                <span id="estadoDisponiblesEms" class="text-[11px] text-slate-500 dark:text-slate-400">Seleccione un estado.</span>
            </div>

            <!-- Resultados del padrón -->
            <div id="resultadosAgregarPlantelEms"
                class="max-h-[45vh] overflow-y-auto divide-y divide-slate-100 dark:divide-slate-700 border border-slate-200 dark:border-slate-700 rounded-xl">
                <div class="p-6 text-center text-[11px] text-slate-400 dark:text-slate-300">Seleccione un estado para listar planteles
                    disponibles.</div>
            </div>
        </div>

        <!-- Pie -->
        <div class="ri-modal-footer justify-between px-5 py-3">
            <span id="mensajeAgregarPlantelEms" class="text-[11px] text-slate-500 dark:text-slate-400"></span>
            <div class="flex items-center gap-2">
                <button type="button" onclick="cerrarModalAgregarPlantelEms()"
                    class="ri-btn ri-btn-outline">Cerrar</button>
                <button type="button" id="btnTerminarAgregarEms" onclick="cerrarModalAgregarPlantelEms()"
                    class="ri-btn ri-btn-primary">
                    <i class="fas fa-check"></i>
                    <span>Terminar</span>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ========================================================================= -->
<!-- MODAL: Gestión de Logotipos de Subsistemas Educativos                      -->
<!-- ========================================================================= -->
<div id="modalLogosSubsistemas"
    class="fixed inset-0 z-50 hidden overflow-y-auto bg-slate-900/70 backdrop-blur-xs flex items-center justify-center p-4"
    role="dialog" aria-modal="true" aria-labelledby="tituloModalLogosSubsistemas">
    <div class="ri-modal-shell max-w-2xl w-full max-h-[90vh] overflow-hidden flex flex-col my-8">
        <div class="ri-modal-header">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-teal-50 dark:bg-teal-950/60 border border-teal-200 dark:border-teal-800 flex items-center justify-center text-teal-700 dark:text-teal-300 text-sm shrink-0">
                    <i class="fas fa-layer-group"></i>
                </div>
                <div>
                    <h3 id="tituloModalLogosSubsistemas" class="ri-modal-title">Logotipos por Subsistema Educativo</h3>
                    <p class="ri-modal-subtitle">Administra la identidad gráfica institucional de cada subsistema EMS</p>
                </div>
            </div>
            <button type="button" onclick="cerrarModalLogosSubsistemas()" aria-label="Cerrar" class="ri-modal-close">
                <i class="fas fa-times text-xs"></i>
            </button>
        </div>

        <div class="p-6 flex-1 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-700"
            id="listaSubsistemasLogos">
            <!-- Renderizado dinámico vía JS -->
        </div>

        <div class="ri-modal-footer px-6 py-4">
            <button type="button" onclick="cerrarModalLogosSubsistemas()"
                class="ri-btn ri-btn-secondary text-xs cursor-pointer">
                Cerrar Ventana
            </button>
        </div>
    </div>
</div>

<!-- ========================================================================= -->
<!-- COMPONENTE: TOAST DE NOTIFICACIONES FLOTANTES                             -->
<!-- ========================================================================= -->
<div id="toastEms"
    class="fixed bottom-6 right-6 z-50 ri-toast-oculto transition-all duration-300 flex items-center justify-between gap-3 px-5 py-3.5 rounded-2xl shadow-xl text-xs font-bold border">
    <div class="flex items-center gap-3 min-w-0">
        <i id="toastEmsIcon" class="fas fa-check-circle text-base shrink-0"></i>
        <span id="toastEmsMsg" class="leading-tight"></span>
    </div>
    <button type="button" onclick="ocultarToastEms()" class="text-white/80 hover:text-white transition cursor-pointer shrink-0 ml-2 p-1 rounded-lg hover:bg-white/10" aria-label="Cerrar notificación" title="Cerrar notificación">
        <i class="fas fa-times text-xs"></i>
    </button>
</div>

<!-- ========================================================================= -->
<!-- ASSETS MODULARES DESACOPLADOS: Directorio EMS (PLA-065)                  -->
<!-- ========================================================================= -->
<link rel="stylesheet" href="{{ asset('css/modulos/directorio-ems.css') }}?v={{ file_exists(public_path('css/modulos/directorio-ems.css')) ? filemtime(public_path('css/modulos/directorio-ems.css')) : time() }}">
<script>
    window.baseUrlEms = '{{ url('/') }}';
</script>
<script src="{{ asset('js/modulos/directorio-ems.js') }}?v={{ file_exists(public_path('js/modulos/directorio-ems.js')) ? filemtime(public_path('js/modulos/directorio-ems.js')) : time() }}"></script>
<script>
    if (window.RetoIguana && window.RetoIguana.DirectorioEms && typeof window.RetoIguana.DirectorioEms.inicializar === 'function') {
        window.RetoIguana.DirectorioEms.inicializar();
    }
</script>

<!-- Hooks delegados en directorio-ems.js: agregarPlantelFilaEms, validarParticipanteEms, quitarParticipanteEms -->
