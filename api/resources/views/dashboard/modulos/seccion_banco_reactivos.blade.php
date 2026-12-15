<div class="space-y-4" id="contenedorBancoReactivos">
    <!-- 1. Encabezado -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-3 border-b border-slate-200 dark:border-slate-700">
        <div>
            <h2 class="text-base sm:text-lg font-black uppercase tracking-wide text-slate-800 dark:text-white">Banco de Reactivos</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400">Elaboración por eje temático con fórmulas, tablas e imágenes. Los reactivos aprobados quedan cerrados a edición.</p>
        </div>
        <div class="flex items-center gap-2 shrink-0 flex-wrap">
            <button type="button" id="btnCrearEnEjeSeleccionado" data-accion="crear-en-eje" class="ri-btn ri-btn-secondary text-xs shadow-xs cursor-pointer">
                <i class="fas fa-layer-group text-xs"></i>
                <span id="txtCrearEnEjeSeleccionado">+ Crear Reactivo en Eje Seleccionado</span>
            </button>
            <button type="button" data-accion="nuevo-reactivo" class="ri-btn ri-btn-primary text-xs shadow-xs cursor-pointer">
                <i class="fas fa-plus-circle text-xs"></i>
                <span>Nuevo Reactivo</span>
            </button>
            <button type="button" data-accion="recargar-banco" title="Recargar reactivos" class="ri-btn ri-btn-outline text-xs cursor-pointer">
                <i class="fas fa-rotate text-sm" id="iconoRecargaBanco"></i>
                <span>Recargar</span>
            </button>
        </div>
    </div>

    <!-- 2. Pestañas de Navegación STEM / Psicométrico -->
    <div class="bg-[var(--ri-card-bg)] rounded-2xl border border-slate-200 dark:border-slate-700/80 p-1.5 shadow-xs flex flex-wrap gap-2">
        <button type="button"
                id="tabStem"
                data-accion="cambiar-seccion"
                data-seccion="stem"
                class="flex-1 min-w-[180px] py-2.5 px-4 rounded-xl font-bold text-xs uppercase tracking-wider flex items-center justify-center gap-2 transition cursor-pointer bg-[var(--ri-accent)] text-white shadow-xs">
            <i class="fas fa-atom text-sm"></i>
            <span>Conocimientos STEM</span>
            <span class="px-2 py-0.5 rounded-full bg-white/20 text-white text-[11px] font-mono ml-1" id="contadorBadgeStem">-</span>
        </button>

        <button type="button"
                id="tabPsicometrico"
                data-accion="cambiar-seccion"
                data-seccion="psicometrico"
                class="flex-1 min-w-[180px] py-2.5 px-4 rounded-xl font-bold text-xs uppercase tracking-wider flex items-center justify-center gap-2 transition cursor-pointer bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-200 dark:hover:bg-slate-700">
            <i class="fas fa-brain text-sm text-amber-500"></i>
            <span>Psicométrico</span>
            <span class="px-2 py-0.5 rounded-full bg-slate-200 dark:bg-slate-700 text-slate-800 dark:text-slate-100 text-[11px] font-mono ml-1" id="contadorBadgePsi">-</span>
        </button>
    </div>

    <!-- 3. Barra Interactiva de Generación y Conteo por Eje Temático (STEM) -->
    <div id="barraEjesConteoBanco" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2.5"></div>

    <!-- 3b. Panel de Distribución Equitativa 1 a 1 entre Evaluadores (Administración / Coordinación) -->
    <div id="panelDistribucionEquitativa" class="hidden bg-[var(--ri-card-bg)] rounded-2xl border border-teal-200 dark:border-teal-800/70 p-4 shadow-xs space-y-3">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
            <div>
                <h3 class="text-xs sm:text-sm font-black uppercase tracking-wide text-slate-800 dark:text-white flex items-center gap-2">
                    <i class="fas fa-scale-balanced text-teal-600 dark:text-teal-300"></i>
                    <span>Distribución Equitativa por Eje Temático</span>
                </h3>
                <p class="text-[11px] text-slate-600 dark:text-slate-300">
                    Reparte reactivos en revisión 1 a 1 entre evaluadores activos del eje (respetando exclusión por plantel).
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <label for="selectEjeDistribucion" class="sr-only">Eje para distribuir</label>
                <select id="selectEjeDistribucion" class="ri-select text-xs font-semibold w-auto min-w-[190px]">
                    <option value="TODOS">Todos los ejes activos</option>
                </select>
                <label class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-slate-700 dark:text-slate-200 px-2.5 py-1.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/70 cursor-pointer">
                    <input type="checkbox" id="chkIncluirBorradoresDist" class="rounded text-teal-700 border-slate-300 dark:border-slate-600">
                    <span>Incluir en redacción</span>
                </label>
                <button type="button" id="btnDistribuirEquitativamente" data-accion="distribuir-equitativamente"
                        class="ri-btn ri-btn-primary text-xs shadow-xs cursor-pointer flex items-center gap-1.5">
                    <i class="fas fa-arrows-split-up-and-left text-xs"></i>
                    <span>Distribuir equitativamente por eje</span>
                </button>
                <button type="button" id="btnVerResumenDistribucion" data-accion="ver-resumen-distribucion"
                        class="ri-btn ri-btn-outline text-xs cursor-pointer flex items-center gap-1.5">
                    <i class="fas fa-chart-simple text-xs"></i>
                    <span>Ver carga</span>
                </button>
            </div>
        </div>
        <div id="resumenDistribucionBox" class="hidden pt-2 border-t border-slate-200 dark:border-slate-700 space-y-2.5"></div>
    </div>

    <!-- 4. Barra de Filtros y Búsqueda Dinámica -->
    <div class="bg-[var(--ri-card-bg)] rounded-2xl border border-slate-200 dark:border-slate-700/80 p-4 sm:p-5 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="flex flex-wrap items-center gap-2">
            <div class="flex flex-wrap items-center gap-2" id="contenedorFiltrosSubcategoria"></div>
            <button type="button" id="btnSoloAsignadosBanco" data-accion="toggle-solo-asignados"
                    class="hidden px-3 py-1.5 rounded-xl text-xs font-bold uppercase tracking-wider transition cursor-pointer bg-amber-100 dark:bg-amber-950/60 text-amber-900 dark:text-amber-200 border border-amber-300 dark:border-amber-700 flex items-center gap-1.5">
                <i class="fas fa-user-check text-[11px]"></i>
                <span>Mis reactivos asignados</span>
            </button>
        </div>

        <div class="relative w-full md:w-80">
            <i class="fas fa-search absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 dark:text-slate-300 text-xs"></i>
            <input type="text"
                   id="inputBusquedaReactivo"
                   placeholder="Buscar por clave, autor o texto..."
                   class="ri-input pl-9 pr-4 text-xs" />
        </div>
    </div>

    <!-- 5. Listado de Reactivos -->
    <div class="bg-[var(--ri-card-bg)] rounded-2xl border border-slate-200 dark:border-slate-700/80 shadow-xs overflow-hidden">
        <div id="cargandoReactivos" class="p-12 text-center text-slate-500">
            <i class="fas fa-circle-notch fa-spin text-3xl text-[var(--ri-accent)] mb-3"></i>
            <p class="text-xs font-bold uppercase tracking-wider">Cargando reactivos del banco oficial...</p>
        </div>

        <div id="tablaReactivosWrapper" class="hidden overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs sm:text-sm">
                <thead>
                    <tr class="bg-slate-50 dark:bg-slate-800/80 border-b border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 uppercase tracking-wider text-[11px]">
                        <th class="py-3.5 px-4 font-bold">Clave / Categoría</th>
                        <th class="py-3.5 px-4 font-bold">Planteamiento y Estímulo</th>
                        <th class="py-3.5 px-4 font-bold">Opciones (Texto / Imagen)</th>
                        <th class="py-3.5 px-4 font-bold">Autor / Procedencia</th>
                        <th class="py-3.5 px-4 font-bold text-center">Estado Editorial</th>
                        <th class="py-3.5 px-4 font-bold text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody id="cuerpoTablaReactivos" class="divide-y divide-slate-100 dark:divide-slate-800 text-[var(--ri-text-secondary)]"></tbody>
            </table>
        </div>

        <div id="sinReactivosMsg" class="hidden p-12 text-center text-slate-500 dark:text-slate-300">
            <i class="fas fa-folder-open text-3xl text-slate-400 dark:text-slate-400 mb-2"></i>
            <p class="text-xs font-bold uppercase tracking-wider">No se encontraron preguntas con los criterios seleccionados.</p>
        </div>

        <!-- Pie de Paginación Institucional -->
        <div class="ri-datagrid-footer p-4 border-t border-slate-200 dark:border-slate-700/80 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs bg-slate-50/50 dark:bg-slate-900/30" id="footerPaginacionReactivos">
            <div class="ri-datagrid-per-page flex items-center gap-2 text-slate-600 dark:text-slate-400">
                <label for="perPageReactivos" class="font-bold text-xs">Filas por página:</label>
                <select id="perPageReactivos"
                        class="ri-select-per-page px-2.5 py-1 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 text-xs font-bold text-slate-800 dark:text-slate-200 outline-none focus:border-teal-500">
                    <option value="10" selected>10</option>
                    <option value="20">20</option>
                    <option value="30">30</option>
                </select>
            </div>

            <div class="ri-datagrid-info font-medium text-slate-600 dark:text-slate-400" id="infoPaginacionReactivos">
                Cargando reactivos...
            </div>

            <div class="ri-datagrid-pagination flex items-center gap-1" id="controlesPaginacionReactivos"></div>
        </div>
    </div>

    <!-- =========================================================================
         6. MODAL UNIFICADO (.bs-nav-tabs 3 PESTAÑAS): ELABORACIÓN Y EDICIÓN
         ========================================================================= -->
    <div id="modalEdicionReactivo" class="fixed inset-0 z-50 hidden bg-slate-950/75 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="tituloModalEdicion">
        <div class="ri-modal-shell bg-[var(--ri-card-bg)] rounded-2xl max-w-4xl w-full shadow-2xl border border-slate-200 dark:border-slate-700 overflow-hidden flex flex-col my-4 max-h-[92vh] text-slate-800 dark:text-slate-100">
            <!-- Encabezado estándar -->
            <div class="ri-modal-header flex items-center justify-between gap-3 px-6 py-3.5 border-b border-slate-200 dark:border-slate-700 shrink-0">
                <div>
                    <h3 class="text-sm font-black uppercase tracking-wide text-slate-800 dark:text-white" id="tituloModalEdicion">
                        Elaborar / Editar Reactivo
                    </h3>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 font-mono" id="subtituloModalEdicion">Clave: REA-000</p>
                </div>
                <button type="button" data-accion="cerrar-modal-edicion" aria-label="Cerrar"
                        class="h-8 w-8 rounded-lg border border-slate-300 dark:border-slate-600 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer flex items-center justify-center">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>

            <!-- Barra Nav-Tab Estándar (.bs-nav-tabs · 3 Pestañas) -->
            <div class="px-6 pt-3 bg-slate-50/70 dark:bg-slate-900/60 shrink-0">
                <ul class="bs-nav-tabs" role="tablist" aria-label="Secciones de edición de reactivo">
                    <li class="bs-tab-item">
                        <button type="button" id="tabReactivo1" role="tab" aria-selected="true"
                                data-accion="tab-wizard" data-paso="1"
                                class="reactivo-tab-btn bs-tab bs-tab-active whitespace-nowrap cursor-pointer">
                            <i class="fas fa-pen-nib text-xs"></i>
                            <span>1. Eje y Planteamiento</span>
                        </button>
                    </li>
                    <li class="bs-tab-item">
                        <button type="button" id="tabReactivo2" role="tab" aria-selected="false"
                                data-accion="tab-wizard" data-paso="2"
                                class="reactivo-tab-btn bs-tab bs-tab-inactive whitespace-nowrap cursor-pointer">
                            <i class="fas fa-list-check text-xs"></i>
                            <span>2. Opciones de Respuesta</span>
                        </button>
                    </li>
                    <li class="bs-tab-item">
                        <button type="button" id="tabReactivo3" role="tab" aria-selected="false"
                                data-accion="tab-wizard" data-paso="3"
                                class="reactivo-tab-btn bs-tab bs-tab-inactive whitespace-nowrap cursor-pointer">
                            <i class="fas fa-eye text-xs"></i>
                            <span>3. Vista Previa de Examen</span>
                        </button>
                    </li>
                </ul>
            </div>

            <!-- Formulario de Elaboración / Edición -->
            <form id="formEdicionReactivo" novalidate class="p-6 space-y-4 overflow-y-auto flex-1">
                <input type="hidden" id="editModo" name="modo" value="editar">
                <input type="hidden" id="editClave" name="clave">
                <input type="hidden" id="editSeccion" name="seccion">

                <!-- ==================== TAB 1: EJE Y PLANTEAMIENTO ==================== -->
                <div id="wizardPaso1Pregunta" class="space-y-4">
                    <div id="bloqueClasificacionNuevo" class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-3.5 rounded-2xl bg-teal-50/60 dark:bg-teal-950/30 border border-teal-200 dark:border-teal-800/70">
                        <div>
                            <label for="selectSeccionReactivo" class="ri-label">
                                Tipo de Evaluación <span class="text-rose-500">*</span>
                            </label>
                            <select id="selectSeccionReactivo" class="ri-select text-xs font-bold">
                                <option value="stem">Examen Académico STEM</option>
                                <option value="psicometrico">Razonamiento Lógico / Preferencias Vocacionales</option>
                            </select>
                        </div>

                        <div id="wrapperAsignaturaStem">
                            <label for="selectAsignaturaStem" class="ri-label">
                                Asignatura / Eje de Conocimiento <span class="text-rose-500">*</span>
                            </label>
                            <select id="selectAsignaturaStem" name="codigo_asignatura" class="ri-select text-xs font-semibold">
                                <option value="MAT_ALG">Álgebra y Funciones</option>
                            </select>
                        </div>

                        <div id="wrapperTipoPsi" class="hidden grid grid-cols-2 gap-2">
                            <div>
                                <label for="selectTipoPsi" class="ri-label">
                                    Batería Test <span class="text-rose-500">*</span>
                                </label>
                                <select id="selectTipoPsi" name="codigo_tipo" class="ri-select text-xs font-semibold">
                                    <option value="IQ_LOGICO">Razonamiento Lógico-Abstracto</option>
                                    <option value="VOCACIONAL_RIASEC">Exploración Vocacional</option>
                                </select>
                            </div>
                            <div>
                                <label for="selectAreaPsi" class="ri-label">
                                    Área Vocacional
                                </label>
                                <select id="selectAreaPsi" name="codigo_area" class="ri-select text-xs font-semibold">
                                    <option value="">N/A (Razonamiento Lógico)</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700" id="bloqueConfiguracionReactivo">
                        <div>
                            <label for="editTipoPregunta" class="ri-label">
                                Tipo de Pregunta <span class="text-rose-500">*</span>
                            </label>
                            <select id="editTipoPregunta" name="codigo_tipo_pregunta" class="ri-select text-xs font-semibold">
                                <option value="OPC_UNI">Opción Múltiple (Respuesta Única)</option>
                                <option value="OPC_MUL">Opción Múltiple (Respuestas Múltiples)</option>
                                <option value="VER_FAL">Verdadero / Falso</option>
                                <option value="ABI_JUS">Problema con Justificación por Imagen</option>
                            </select>
                        </div>

                        <div>
                            <label for="editDificultad" class="ri-label">
                                Nivel de Dificultad <span class="text-rose-500">*</span>
                            </label>
                            <select id="editDificultad" name="nivel_dificultad" class="ri-select text-xs font-bold">
                                <option value="1">1 — Básico / Introductorio</option>
                                <option value="2" selected>2 — Intermedio / Estándar</option>
                                <option value="3">3 — Avanzado / Olímpico</option>
                            </select>
                        </div>

                        <div class="flex flex-col justify-center">
                            <span class="block text-[11px] font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200 mb-1">
                                Evidencia Requerida
                            </span>
                            <label class="inline-flex items-center gap-2 cursor-pointer pt-0.5">
                                <input type="checkbox" id="editRequiereEvidencia" name="requiere_evidencia_imagen" value="1"
                                       class="rounded text-[var(--ri-accent)] focus:ring-[var(--ri-accent)]" />
                                <span class="text-xs font-semibold text-slate-700 dark:text-slate-200">Justificación con imagen</span>
                            </label>
                        </div>
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1.5 flex-wrap gap-2">
                            <label for="editPlanteamiento" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200">
                                Planteamiento de la Pregunta (Texto / LaTeX / Tablas — Opcional si adjuntas imagen)
                            </label>
                            <button type="button" data-accion="toggle-previa-inline" class="text-xs font-bold text-[var(--ri-accent)] hover:underline flex items-center gap-1 cursor-pointer">
                                <i class="fas fa-eye text-[11px]"></i>
                                <span id="btnTextoPreviaPlanteamiento">Ver Vista Previa</span>
                            </button>
                        </div>

                        <div class="flex flex-wrap items-center gap-1 p-2 bg-slate-100 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-t-xl text-xs border-b-0 select-none">
                            <div class="flex items-center gap-0.5 pr-2 border-r border-slate-300 dark:border-slate-600">
                                <button type="button" data-accion="fmt-plan" data-antes="<b>" data-despues="</b>" data-defecto="negrita" title="Negrita" class="p-1.5 hover:bg-white dark:hover:bg-slate-700 rounded text-slate-700 dark:text-slate-200 font-black cursor-pointer"><b>B</b></button>
                                <button type="button" data-accion="fmt-plan" data-antes="<i>" data-despues="</i>" data-defecto="cursiva" title="Cursiva" class="p-1.5 hover:bg-white dark:hover:bg-slate-700 rounded text-slate-700 dark:text-slate-200 italic font-serif cursor-pointer"><i>I</i></button>
                                <button type="button" data-accion="fmt-plan" data-antes="<u>" data-despues="</u>" data-defecto="subrayado" title="Subrayado" class="p-1.5 hover:bg-white dark:hover:bg-slate-700 rounded text-slate-700 dark:text-slate-200 underline cursor-pointer"><u>U</u></button>
                                <button type="button" data-accion="fmt-plan" data-antes="<sup>" data-despues="</sup>" data-defecto="2" title="Superíndice" class="px-1.5 py-1 hover:bg-white dark:hover:bg-slate-700 rounded text-slate-700 dark:text-slate-200 font-bold cursor-pointer">x<sup>2</sup></button>
                                <button type="button" data-accion="fmt-plan" data-antes="<sub>" data-despues="</sub>" data-defecto="i" title="Subíndice" class="px-1.5 py-1 hover:bg-white dark:hover:bg-slate-700 rounded text-slate-700 dark:text-slate-200 font-bold cursor-pointer">x<sub>i</sub></button>
                            </div>

                            <div class="flex items-center gap-0.5 px-2 border-r border-slate-300 dark:border-slate-600">
                                <button type="button" data-accion="fmt-plan" data-antes="<ul><li>" data-despues="</li></ul>" data-defecto="Elemento" title="Lista con viñetas" class="p-1.5 hover:bg-white dark:hover:bg-slate-700 rounded text-slate-700 dark:text-slate-200 cursor-pointer"><i class="fas fa-list-ul"></i></button>
                                <button type="button" data-accion="fmt-plan" data-antes="<ol><li>" data-despues="</li></ol>" data-defecto="Paso 1" title="Lista numerada" class="p-1.5 hover:bg-white dark:hover:bg-slate-700 rounded text-slate-700 dark:text-slate-200 cursor-pointer"><i class="fas fa-list-ol"></i></button>
                                <button type="button" data-accion="insertar-tabla" title="Insertar Tabla HTML" class="px-2 py-1 hover:bg-white dark:hover:bg-slate-700 rounded text-slate-700 dark:text-slate-200 font-semibold text-[11px] cursor-pointer flex items-center gap-1"><i class="fas fa-table"></i><span>Tabla</span></button>
                            </div>

                            <div class="flex items-center gap-0.5 px-2 border-r border-slate-300 dark:border-slate-600">
                                <button type="button" data-accion="fmt-plan" data-antes="$" data-despues="$" data-defecto="x^2" title="Fórmula en línea" class="px-2 py-1 hover:bg-white dark:hover:bg-slate-700 rounded font-mono font-bold text-amber-700 dark:text-amber-300 text-xs cursor-pointer">$x$</button>
                                <button type="button" data-accion="fmt-plan" data-antes="$$\n" data-despues="\n$$" data-defecto="\lim_{x \to 0} f(x)" title="Ecuación en bloque" class="px-2 py-1 hover:bg-white dark:hover:bg-slate-700 rounded font-mono font-bold text-amber-700 dark:text-amber-300 text-xs cursor-pointer">$$eq$$</button>
                                <button type="button" data-accion="fmt-plan" data-antes="\frac{" data-despues="}{b}" data-defecto="a" title="Fracción" class="px-1.5 py-1 hover:bg-white dark:hover:bg-slate-700 rounded font-mono text-slate-700 dark:text-slate-200 text-xs cursor-pointer">a/b</button>
                                <button type="button" data-accion="fmt-plan" data-antes="\sqrt{" data-despues="}" data-defecto="x" title="Raíz cuadrada" class="px-1.5 py-1 hover:bg-white dark:hover:bg-slate-700 rounded font-mono text-slate-700 dark:text-slate-200 text-xs cursor-pointer">√x</button>
                                <button type="button" data-accion="fmt-plan" data-antes="\int_{" data-despues="}^{b} f(x)dx" data-defecto="a" title="Integral definida" class="px-1.5 py-1 hover:bg-white dark:hover:bg-slate-700 rounded font-mono text-slate-700 dark:text-slate-200 text-xs cursor-pointer">∫</button>
                            </div>

                            <div class="flex items-center gap-0.5 pl-2">
                                <button type="button" data-accion="subir-img-plan" data-en-texto="1" title="Subir e insertar imagen dentro del texto" class="px-2 py-1 hover:bg-white dark:hover:bg-slate-700 rounded text-slate-700 dark:text-slate-200 font-semibold text-xs flex items-center gap-1 cursor-pointer">
                                    <i class="fas fa-image text-amber-600 dark:text-amber-400"></i>
                                    <span>Insertar Imagen</span>
                                </button>
                            </div>
                        </div>

                        <textarea id="editPlanteamiento" name="planteamiento" rows="4" maxlength="10000"
                                  placeholder="Escribe el planteamiento de la pregunta, fórmulas LaTeX o sube una imagen descriptiva debajo..."
                                  class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-b-xl text-xs sm:text-sm text-slate-900 dark:text-white focus:border-[var(--ri-accent)] focus:outline-hidden font-mono"></textarea>

                        <div id="cajaPreviaPlanteamiento" class="hidden mt-2 p-4 rounded-xl bg-white dark:bg-slate-950 border-2 border-amber-300 dark:border-amber-600 shadow-inner">
                            <span class="text-[10px] uppercase font-bold tracking-wider text-amber-700 dark:text-amber-300 block mb-1">
                                Previsualización en Examen:
                            </span>
                            <div id="contenidoPreviaPlanteamiento" class="text-sm text-slate-800 dark:text-slate-100 font-medium leading-relaxed"></div>
                        </div>
                    </div>

                    <div id="campoJustificacionWrapper">
                        <label for="editJustificacion" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200 mb-1">
                            Justificación Académica / Solución (Visible en Revisión del Comité)
                        </label>
                        <textarea id="editJustificacion" name="justificacion" rows="2" maxlength="5000"
                                  placeholder="Explicación o procedimiento esperado para el comité evaluador..."
                                  class="w-full px-3.5 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl text-xs font-mono text-slate-900 dark:text-white focus:border-[var(--ri-accent)] focus:outline-hidden"></textarea>
                    </div>

                    <div id="campoInstruccionesWrapper" class="hidden">
                        <label for="editInstrucciones" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200 mb-1">
                            Instrucciones Específicas
                        </label>
                        <input type="text" id="editInstrucciones" name="instrucciones" maxlength="255"
                               class="w-full px-3.5 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl text-xs text-slate-900 dark:text-white focus:border-[var(--ri-accent)] focus:outline-hidden" />
                    </div>

                    <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 space-y-2.5">
                        <div class="flex items-center justify-between flex-wrap gap-2">
                            <label for="editRutaImagen" class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200 flex items-center gap-1.5">
                                <i class="fas fa-image text-amber-500"></i>
                                <span>Imagen / Estímulo Visual de la Pregunta</span>
                            </label>
                            <input type="file" id="inputFileImagenPregunta" accept="image/png,image/jpeg,image/webp,image/gif,image/svg+xml" class="hidden">
                            <button type="button" data-accion="subir-img-plan" data-en-texto="0" class="px-3 py-1.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold text-[11px] flex items-center gap-1.5 shadow-xs cursor-pointer transition">
                                <i class="fas fa-cloud-arrow-up"></i>
                                <span>Subir Imagen (JPG/PNG/WebP/SVG)</span>
                            </button>
                        </div>
                        <div class="flex gap-2">
                            <input type="text" id="editRutaImagen" name="ruta_imagen" maxlength="255"
                                   placeholder="images/reactivos/... (se llena automáticamente al subir imagen)"
                                   class="flex-1 px-3 py-1.5 bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-lg text-xs font-mono text-slate-800 dark:text-slate-100" />
                            <button type="button" data-accion="limpiar-img-plan" title="Quitar imagen de pregunta"
                                    class="px-3 py-1 text-xs text-slate-500 dark:text-slate-300 hover:text-rose-500 dark:hover:text-rose-400 border border-slate-300 dark:border-slate-700 rounded-lg cursor-pointer">
                                <i class="fas fa-trash-can"></i>
                            </button>
                        </div>

                        <div id="previewImagenModalBox" class="hidden mt-2 p-3 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-center">
                            <span class="text-[10px] font-bold text-slate-400 block mb-1.5">Previsualización de Imagen de la Pregunta:</span>
                            <img id="previewImagenModalImg" src="" alt="Previsualización de pregunta" class="max-h-40 max-w-full mx-auto rounded-lg object-contain shadow-xs">
                        </div>
                    </div>

                    <div id="bloqueActivoPsiWrapper" class="hidden flex items-center justify-between p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700">
                        <div>
                            <span class="text-xs font-bold text-slate-800 dark:text-white block">Estatus del Reactivo Psicométrico</span>
                            <span class="text-[11px] text-slate-500 dark:text-slate-400">Si se desactiva, no se incluirá en las evaluaciones.</span>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" id="editActivo" name="activo" value="1" class="sr-only peer" checked>
                            <div class="w-11 h-6 bg-slate-300 dark:bg-slate-600 peer-focus:outline-hidden rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-[var(--ri-accent)]"></div>
                        </label>
                    </div>
                </div><!-- /#wizardPaso1Pregunta -->

                <!-- ==================== TAB 2: OPCIONES DE RESPUESTA ==================== -->
                <div id="wizardPaso2Respuestas" class="hidden space-y-4">
                    <div class="p-3 rounded-2xl bg-teal-50/60 dark:bg-teal-950/30 border border-teal-200 dark:border-teal-800/70">
                        <span class="text-[10px] font-black uppercase tracking-wider text-teal-800 dark:text-[#ffcd65] block mb-1">
                            Planteamiento en Redacción (Paso 1)
                        </span>
                        <div id="resumenWizardPregunta" class="text-xs text-slate-800 dark:text-slate-100 leading-relaxed"></div>
                    </div>

                    <div class="space-y-3">
                        <div class="flex items-center justify-between flex-wrap gap-2">
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200">
                                    Respuestas del Reactivo (Sin incisos A/B/C/D)
                                </label>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400">Las respuestas se presentan sin letras al sustentante para evitar compartir la opción correcta.</p>
                            </div>
                            <button type="button" data-accion="nueva-respuesta" class="ri-btn ri-btn-primary text-xs px-3.5 py-2 flex items-center gap-1.5 cursor-pointer">
                                <i class="fas fa-plus-circle text-xs"></i>
                                <span>Nueva Respuesta</span>
                            </button>
                        </div>

                        <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-700">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-slate-50 dark:bg-slate-800/80 border-b border-slate-200 dark:border-slate-700 text-[11px] uppercase tracking-wider text-slate-600 dark:text-slate-300">
                                    <tr>
                                        <th class="py-2.5 px-3">Contenido (Texto enriquecido / Fórmulas)</th>
                                        <th class="py-2.5 px-3 w-24 text-center">Imagen</th>
                                        <th class="py-2.5 px-3 w-28 text-center">Correcta</th>
                                        <th class="py-2.5 px-3 w-28 text-center">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody id="contenedorOpcionesModal" class="divide-y divide-slate-200 dark:divide-slate-700 bg-white dark:bg-slate-900"></tbody>
                            </table>
                        </div>
                    </div>
                </div><!-- /#wizardPaso2Respuestas -->

                <!-- ==================== TAB 3: VISTA PREVIA DE EXAMEN ==================== -->
                <div id="wizardPaso3Previa" class="hidden space-y-4">
                    <div id="contenedorWizardVistaPrevia" class="p-4 sm:p-5 rounded-2xl bg-slate-50 dark:bg-slate-950/60 border border-slate-200 dark:border-slate-700 space-y-4"></div>
                </div><!-- /#wizardPaso3Previa -->

                <!-- Pie unificado del modal -->
                <div class="flex items-center justify-between gap-2 pt-3 border-t border-slate-200 dark:border-slate-800">
                    <button type="button" data-accion="cerrar-modal-edicion" class="ri-btn ri-btn-outline text-xs cursor-pointer">
                        Cancelar
                    </button>
                    <div class="flex items-center gap-2">
                        <button type="button" id="btnWizardAnterior" data-accion="wizard-nav" data-dir="-1" class="hidden ri-btn ri-btn-outline text-xs cursor-pointer">
                            <i class="fas fa-arrow-left mr-1"></i> Anterior
                        </button>
                        <button type="button" id="btnWizardSiguiente" data-accion="wizard-nav" data-dir="1" class="ri-btn ri-btn-secondary text-xs cursor-pointer">
                            Siguiente <i class="fas fa-arrow-right ml-1"></i>
                        </button>
                        <button type="submit" id="btnGuardarEdicionReactivo" class="ri-btn ri-btn-primary text-xs flex items-center gap-2 shadow-md cursor-pointer">
                            <i class="fas fa-floppy-disk"></i>
                            <span id="txtBtnGuardarReactivo">Guardar Borrador</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- =========================================================================
         7. MODAL SECUNDARIO: CAPTURA / EDICIÓN DE RESPUESTA
         ========================================================================= -->
    <div id="modalCapturarRespuesta" class="fixed inset-0 z-[60] hidden bg-slate-950/75 backdrop-blur-xs flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="tituloModalRespuesta">
        <div class="ri-modal-shell bg-[var(--ri-card-bg)] rounded-2xl max-w-2xl w-full shadow-2xl border border-slate-200 dark:border-slate-700 overflow-hidden flex flex-col max-h-[90vh]">
            <div class="ri-modal-header flex items-center justify-between gap-3 px-5 py-3 border-b border-slate-200 dark:border-slate-700">
                <div>
                    <h3 id="tituloModalRespuesta" class="text-sm font-black uppercase tracking-wide text-slate-800 dark:text-white">Capturar respuesta</h3>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Usa texto enriquecido, fórmulas LaTeX y/o imagen ilustrativa.</p>
                </div>
                <button type="button" data-accion="cerrar-modal-respuesta" aria-label="Cerrar"
                        class="h-8 w-8 rounded-lg border border-slate-300 dark:border-slate-600 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer flex items-center justify-center">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>
            <div class="p-5 space-y-4 overflow-y-auto text-xs">
                <input type="hidden" id="respModalIndice" value="-1">

                <div class="space-y-1.5">
                    <label for="respModalTexto" class="ri-label block font-semibold">Contenido de la Respuesta</label>
                    <div class="flex flex-wrap items-center gap-1 px-2.5 py-1.5 bg-slate-100 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-t-xl border-b-0 text-[11px] select-none">
                        <button type="button" data-accion="fmt-resp" data-antes="<b>" data-despues="</b>" data-defecto="negrita" class="px-2 py-0.5 rounded hover:bg-white dark:hover:bg-slate-700 font-black cursor-pointer" title="Negrita">B</button>
                        <button type="button" data-accion="fmt-resp" data-antes="<i>" data-despues="</i>" data-defecto="cursiva" class="px-2 py-0.5 rounded hover:bg-white dark:hover:bg-slate-700 italic font-serif cursor-pointer" title="Cursiva">I</button>
                        <button type="button" data-accion="fmt-resp" data-antes="<u>" data-despues="</u>" data-defecto="subrayado" class="px-2 py-0.5 rounded hover:bg-white dark:hover:bg-slate-700 underline cursor-pointer" title="Subrayado">U</button>
                        <button type="button" data-accion="fmt-resp" data-antes="<sup>" data-despues="</sup>" data-defecto="2" class="px-2 py-0.5 rounded hover:bg-white dark:hover:bg-slate-700 font-bold cursor-pointer" title="Superíndice">x²</button>
                        <button type="button" data-accion="fmt-resp" data-antes="<sub>" data-despues="</sub>" data-defecto="2" class="px-2 py-0.5 rounded hover:bg-white dark:hover:bg-slate-700 font-bold cursor-pointer" title="Subíndice">xᵢ</button>
                        <button type="button" data-accion="fmt-resp" data-antes="<ul><li>" data-despues="</li></ul>" data-defecto="Elemento" class="px-2 py-0.5 rounded hover:bg-white dark:hover:bg-slate-700 cursor-pointer" title="Lista"><i class="fas fa-list-ul"></i></button>
                        <button type="button" data-accion="fmt-resp" data-antes="\(" data-despues="\)" data-defecto="x^2 + y^2 = r^2" class="px-2 py-0.5 rounded hover:bg-white dark:hover:bg-slate-700 font-mono font-bold text-amber-700 dark:text-amber-300 cursor-pointer" title="Fórmula LaTeX">\(x\)</button>
                    </div>
                    <textarea id="respModalTexto" rows="3" placeholder="Escribe la respuesta o fórmula (ej. \((x-3)^2 + (y+2)^2 = 25\) o H<sub>2</sub>O)..."
                              class="w-full px-3 py-2 bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-b-xl text-xs font-mono text-slate-900 dark:text-white"></textarea>

                    <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-700">
                        <span class="text-[10px] font-bold uppercase text-slate-400 block mb-1">Vista previa como la verá el estudiante:</span>
                        <div id="respModalPrevia" class="text-sm text-slate-900 dark:text-white min-h-[1.5rem] leading-relaxed"></div>
                    </div>
                </div>

                <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 space-y-2">
                    <div class="flex items-center justify-between gap-2 flex-wrap">
                        <label class="font-bold text-slate-700 dark:text-slate-200">Imagen de la Respuesta (Opcional)</label>
                        <input type="file" id="respModalFileInput" accept="image/png,image/jpeg,image/webp,image/gif,image/svg+xml" class="hidden">
                        <button type="button" data-accion="subir-img-resp" class="ri-btn ri-btn-outline text-[11px] px-3 py-1 cursor-pointer">
                            <i class="fas fa-cloud-arrow-up mr-1"></i> Subir imagen
                        </button>
                    </div>
                    <div class="flex items-center gap-2">
                        <input type="text" id="respModalRutaImg" placeholder="images/reactivos/... (opcional)" class="ri-input flex-1 text-xs font-mono">
                        <button type="button" data-accion="limpiar-img-resp" class="px-2.5 py-1.5 rounded-lg border border-slate-300 dark:border-slate-600 text-slate-500 dark:text-slate-300 hover:text-rose-600 dark:hover:text-rose-400 cursor-pointer" title="Quitar imagen"><i class="fas fa-trash-can"></i></button>
                    </div>
                    <div id="respModalImgBox" class="hidden p-2 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-center">
                        <img id="respModalImgPreview" src="" alt="Miniatura respuesta" class="max-h-32 mx-auto object-contain rounded">
                    </div>
                </div>

                <label class="flex items-center gap-2.5 p-3 rounded-xl bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 cursor-pointer select-none">
                    <input type="checkbox" id="respModalEsCorrecta" class="rounded text-emerald-600 focus:ring-emerald-500">
                    <span class="font-bold text-emerald-900 dark:text-emerald-200">Marcar como respuesta correcta</span>
                </label>
            </div>
            <div class="flex items-center justify-end gap-2 px-5 py-3 border-t border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900">
                <button type="button" data-accion="cerrar-modal-respuesta" class="ri-btn ri-btn-outline text-xs px-4 py-2 cursor-pointer">Cancelar</button>
                <button type="button" data-accion="guardar-respuesta-modal" class="ri-btn ri-btn-primary text-xs px-4 py-2 cursor-pointer">
                    <i class="fas fa-check mr-1"></i> Guardar Respuesta
                </button>
            </div>
        </div>
    </div>

    <!-- =========================================================================
         8. MODAL VISTA PREVIA DE TARJETA DE EXAMEN (#modalVistaPreviaReactivo)
         ========================================================================= -->
    <div id="modalVistaPreviaReactivo" class="fixed inset-0 z-[55] hidden bg-slate-950/75 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="tituloModalVistaPrevia">
        <div class="ri-modal-shell bg-[var(--ri-card-bg)] rounded-2xl max-w-3xl w-full shadow-2xl border border-slate-200 dark:border-slate-700 overflow-hidden flex flex-col max-h-[92vh] text-slate-800 dark:text-slate-100">
            <div class="ri-modal-header flex items-center justify-between gap-3 px-6 py-3.5 border-b border-slate-200 dark:border-slate-700 shrink-0">
                <div>
                    <h3 id="tituloModalVistaPrevia" class="text-sm font-black uppercase tracking-wide text-slate-800 dark:text-white">
                        Vista Previa de Reactivo en Examen
                    </h3>
                    <p id="subtituloModalVistaPrevia" class="text-[11px] font-mono text-slate-500 dark:text-slate-400">Clave: —</p>
                </div>
                <button type="button" data-accion="cerrar-vista-previa" aria-label="Cerrar"
                        class="h-8 w-8 rounded-lg border border-slate-300 dark:border-slate-600 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer flex items-center justify-center">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>

            <div id="cuerpoVistaPreviaReactivo" class="p-6 space-y-4 overflow-y-auto flex-1 text-xs sm:text-sm"></div>

            <div id="footerVistaPreviaReactivo" class="flex items-center justify-between gap-2 px-6 py-3.5 border-t border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 shrink-0">
                <div id="accionesWorkflowVistaPrevia" class="flex items-center gap-2 flex-wrap"></div>
                <button type="button" data-accion="cerrar-vista-previa" class="ri-btn ri-btn-outline text-xs cursor-pointer">
                    Cerrar
                </button>
            </div>
        </div>
    </div>
</div>
