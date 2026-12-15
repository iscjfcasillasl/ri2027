/**
 * =============================================================================
 * Plataforma Reto Iguana ITNN - Módulo Directorio EMS
 * Archivo: public/js/modulos/directorio-ems.js
 * =============================================================================
 * Lógica asíncrona, interactividad, componentes postales, filtros en cascada,
 * modales y gestión de participantes del Padrón de Planteles EMS.
 * 
 * PLA-065: Desacoplamiento y Modularización de Scripts JS con JSDoc exhaustivo,
 * patrón Namespace (window.RetoIguana.DirectorioEms) y retrocompatibilidad total.
 * =============================================================================
 */

(function (window, document) {
    'use strict';

    // Inicializar el espacio de nombres institucional si no existe
    window.RetoIguana = window.RetoIguana || {};

    /**
     * Objeto del módulo Directorio EMS
     * @namespace window.RetoIguana.DirectorioEms
     */
    const DirectorioEms = {
        /**
         * Estado global reactivo del directorio
         * @property {number} paginaActual - Página activa de la paginación de planteles
         * @property {number} porPagina - Cantidad de registros por página (PLA-069)
         * @property {Array<Object>} catalogoSubsistemas - Lista de subsistemas educativos
         * @property {Array<string>} catalogoEstados - Lista de estados con planteles inscritos
         * @property {Array<string>} catalogoMunicipios - Lista de municipios del estado seleccionado
         * @property {Array<Object>} disponibles - Planteles disponibles en el modal de incorporación
         * @property {Object|null} plantelSeleccionado - Objeto del plantel activo en edición
         * @property {number|null} temporizadorBusqueda - ID del temporizador para debounce de búsqueda
         * @property {number|null} temporizadorDisponibles - ID del temporizador para búsqueda de disponibles
         * @property {number|null} temporizadorCpEdicion - ID del temporizador para búsqueda postal
         * @property {Object|null} cpEdicion - Estado local del componente georreferenciado CP/Asentamiento
         * @property {boolean} cpListenerInstalado - Bandera para evitar listeners duplicados
         */
        estado: {
            paginaActual: 1,
            porPagina: 10,
            pasoWizardActual: 1,
            catalogoSubsistemas: [],
            catalogoEstados: [],
            catalogoMunicipios: [],
            disponibles: [],
            plantelSeleccionado: null,
            temporizadorBusqueda: null,
            temporizadorDisponibles: null,
            temporizadorToast: null
        },

        /**
         * Retorna la URL base configurada para la plataforma.
         * @returns {string} URL base sin barra final
         */
        obtenerBaseUrl() {
            return window.BASE_URL
                || window.baseUrlEms
                || document.getElementById('contenedorDirectorioEms')?.dataset?.baseUrl
                || window.location.origin;
        },

        /**
         * Inicializa la vista del directorio EMS cargando métricas, filtros y primera página.
         * @function inicializar
         * @returns {void}
         */
        inicializar() {
            this.inicializarEventosModalEdicion();
            window.RetoIguana?.SepomexUnificado?.init(document.getElementById('modalEditarPlantelEms') || document);
            this.cargarMetricasYFiltros();
            this.consultarPlanteles(1);
        },

        /**
         * Enlaza eventos del modal de edición y tabs sin atributos inline (CSP-safe).
         * @function inicializarEventosModalEdicion
         * @returns {void}
         */
        inicializarEventosModalEdicion() {
            const modal = document.getElementById('modalEditarPlantelEms');
            if (!modal || modal.dataset.emsModalBound === '1') return;
            modal.dataset.emsModalBound = '1';

            modal.querySelectorAll('[data-ems-wizard-tab]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    this.cambiarPasoWizardPlantel(btn.getAttribute('data-ems-wizard-tab'));
                });
            });

            document.getElementById('btnWizardAnterior')?.addEventListener('click', () => {
                this.cambiarPasoWizardPlantel((this.estado.pasoWizardActual || 1) - 1);
            });

            document.getElementById('btnWizardSiguiente')?.addEventListener('click', () => {
                this.cambiarPasoWizardPlantel((this.estado.pasoWizardActual || 1) + 1);
            });

            document.getElementById('btnCerrarModalEditarPlantel')?.addEventListener('click', () => {
                this.cerrarModalEditarPlantel();
            });

            document.getElementById('formEditarPlantelEms')?.addEventListener('submit', (e) => {
                this.guardarDatosPlantelEms(e);
            });

            ['editCalle', 'editNumeroExterior', 'editNumeroInterior'].forEach((id) => {
                const el = document.getElementById(id);
                if (!el) return;
                el.addEventListener('input', () => {
                    const up = el.value.toUpperCase();
                    if (el.value !== up) el.value = up;
                    this.sincronizarCalleYNumeroPlantel();
                });
            });
        },

        /**
         * Oculta inmediatamente la notificación Toast flotante institucional.
         * @function ocultarToast
         * @returns {void}
         */
        ocultarToast() {
            const toast = document.getElementById('toastEms');
            if (!toast) return;

            if (this.estado.temporizadorToast) {
                clearTimeout(this.estado.temporizadorToast);
                this.estado.temporizadorToast = null;
            }

            toast.classList.remove('ri-toast-visible', 'translate-y-0', 'opacity-100', 'pointer-events-auto');
            toast.classList.add('ri-toast-oculto', 'translate-y-20', 'opacity-0', 'pointer-events-none');
        },

        /**
         * Muestra una notificación Toast flotante institucional en pantalla.
         * @function mostrarToast
         * @param {string} mensaje - Texto descriptivo a presentar en el toast
         * @param {('success'|'warning'|'error'|'info')} [tipo='success'] - Nivel de severidad del mensaje
         * @returns {void}
         */
        mostrarToast(mensaje, tipo = 'success') {
            const toast = document.getElementById('toastEms');
            const icono = document.getElementById('toastEmsIcon');
            const texto = document.getElementById('toastEmsMsg');
            if (!toast) return;

            if (this.estado.temporizadorToast) {
                clearTimeout(this.estado.temporizadorToast);
                this.estado.temporizadorToast = null;
            }

            if (texto) texto.innerText = mensaje;

            let temaClases = 'bg-slate-800 text-white border-slate-700';
            let iconClass = 'fas fa-info-circle text-base';

            if (tipo === 'success') {
                temaClases = 'bg-emerald-600 text-white border-emerald-500';
                iconClass = 'fas fa-check-circle text-base';
            } else if (tipo === 'warning') {
                temaClases = 'bg-amber-600 text-white border-amber-500';
                iconClass = 'fas fa-triangle-exclamation text-base';
            } else if (tipo === 'error') {
                temaClases = 'bg-rose-600 text-white border-rose-500';
                iconClass = 'fas fa-triangle-exclamation text-base';
            }

            if (icono) icono.className = iconClass;

            // Limpiar clases de visibilidad y color previas, y activar estado visible
            toast.className = `fixed bottom-6 right-6 z-50 transition-all duration-300 flex items-center justify-between gap-3 px-5 py-3.5 rounded-2xl shadow-xl text-xs font-bold border ri-toast-visible ${temaClases}`;

            this.estado.temporizadorToast = setTimeout(() => {
                this.ocultarToast();
            }, 4500);
        },

        /**
         * Obtiene métricas y catálogos derivados exclusivamente de los planteles preinscritos.
         * Aplica la cascada estricta Estado -> Municipio -> Localidad (PLA-067).
         * @function cargarMetricasYFiltros
         * @param {string|null} [estadoSeleccionado=null] - Estado a fijar o consultar
         * @param {string|null} [municipioSeleccionado=null] - Municipio a fijar o consultar
         * @param {string|null} [localidadSeleccionada=null] - Localidad a fijar o consultar
         * @returns {Promise<void>}
         */
        async cargarMetricasYFiltros(estadoSeleccionado = null, municipioSeleccionado = null, localidadSeleccionada = null) {
            try {
                const estado = estadoSeleccionado !== null ? estadoSeleccionado : (document.getElementById('filtroEstadoEms')?.value || 'TODOS');
                const municipio = municipioSeleccionado !== null ? municipioSeleccionado : (document.getElementById('filtroMunicipioEms')?.value || 'TODOS');
                const localidad = localidadSeleccionada !== null ? localidadSeleccionada : (document.getElementById('filtroLocalidadEms')?.value || 'TODOS');

                const params = new URLSearchParams();
                if (estado && estado !== 'TODOS') params.append('estado', estado);
                if (municipio && municipio !== 'TODOS') params.append('municipio', municipio);
                if (localidad && localidad !== 'TODOS') params.append('localidad', localidad);

                const res = await fetch(`${this.obtenerBaseUrl()}/dashboard/planteles-ems/datos?${params.toString()}`);
                const datos = await res.json();

                if (!datos.success) return;

                // KPIs del evento: inscritos/activos/subsistemas de la convocatoria activa.
                const metricas = datos.metricas || {};
                const inscritos = document.getElementById('statPlantelesInscritos');
                const activos = document.getElementById('statParticipantesActivos');
                const subsistemasParticipantes = document.getElementById('statSubsistemasParticipantes');
                if (inscritos) inscritos.innerText = Number(metricas.planteles_inscritos ?? 0).toLocaleString('es-MX');
                if (activos) activos.innerText = Number(metricas.participantes_activos ?? 0).toLocaleString('es-MX');
                if (subsistemasParticipantes) subsistemasParticipantes.innerText = Number(metricas.subsistemas_participantes ?? 0).toLocaleString('es-MX');

                const faseEl = document.getElementById('faseActivaEms');
                if (faseEl) {
                    const fase = datos.fase || {};
                    faseEl.innerText = fase.etiqueta || 'Fase no definida';
                    faseEl.title = fase.nombre || 'Fase activa de la convocatoria';
                }

                // Guardar catálogos en el estado
                this.estado.catalogoSubsistemas = datos.subsistemas || [];
                this.estado.catalogoEstados = datos.estados || [];

                // 1. Rellenar select de Estados (solo preinscritos en la convocatoria activa)
                const selEstado = document.getElementById('filtroEstadoEms');
                if (selEstado) {
                    const valorActual = estado;
                    selEstado.innerHTML = '<option value="TODOS">Todos los estados</option>';
                    (datos.estados || []).forEach(est => {
                        if (!est) return;
                        const opt = document.createElement('option');
                        opt.value = est;
                        opt.textContent = est;
                        selEstado.appendChild(opt);
                    });
                    const existe = Array.from(selEstado.options).some(o => o.value === valorActual);
                    selEstado.value = existe ? valorActual : 'TODOS';
                }

                // 2. Rellenar select de Municipios (Cascada estricta PLA-067: bloqueado si no hay estado)
                const selMunicipio = document.getElementById('filtroMunicipioEms');
                if (selMunicipio) {
                    if (!estado || estado === 'TODOS') {
                        selMunicipio.disabled = true;
                        selMunicipio.innerHTML = '<option value="TODOS">Selecciona un estado primero</option>';
                        selMunicipio.value = 'TODOS';
                    } else {
                        selMunicipio.disabled = false;
                        const valorActual = municipio;
                        selMunicipio.innerHTML = '<option value="TODOS">Todos los municipios</option>';
                        (datos.municipios || []).forEach(mun => {
                            if (!mun) return;
                            const opt = document.createElement('option');
                            opt.value = mun;
                            opt.textContent = mun;
                            selMunicipio.appendChild(opt);
                        });
                        const existe = Array.from(selMunicipio.options).some(o => o.value === valorActual);
                        selMunicipio.value = existe ? valorActual : 'TODOS';
                    }
                }

                // 3. Rellenar select de Localidades (Cascada estricta: bloqueado si no hay estado o municipio)
                const selLocalidad = document.getElementById('filtroLocalidadEms');
                if (selLocalidad) {
                    if (!estado || estado === 'TODOS') {
                        selLocalidad.disabled = true;
                        selLocalidad.innerHTML = '<option value="TODOS">Selecciona un estado primero</option>';
                        selLocalidad.value = 'TODOS';
                    } else if (!municipio || municipio === 'TODOS') {
                        selLocalidad.disabled = true;
                        selLocalidad.innerHTML = '<option value="TODOS">Selecciona un municipio primero</option>';
                        selLocalidad.value = 'TODOS';
                    } else {
                        selLocalidad.disabled = false;
                        const valorActual = localidad;
                        selLocalidad.innerHTML = '<option value="TODOS">Todas las localidades</option>';
                        (datos.localidades || []).forEach(loc => {
                            if (!loc) return;
                            const opt = document.createElement('option');
                            opt.value = loc;
                            opt.textContent = loc;
                            selLocalidad.appendChild(opt);
                        });
                        const existe = Array.from(selLocalidad.options).some(o => o.value === valorActual);
                        selLocalidad.value = existe ? valorActual : 'TODOS';
                    }
                }

                // 4. Rellenar select de Subsistemas (Siempre accesible a escala de todos los preinscritos)
                const selSub = document.getElementById('filtroSubsistemaEms');
                const editSelSub = document.getElementById('editCodigoSubsistema');
                if (selSub) {
                    const valorActual = selSub.value || 'TODOS';
                    selSub.innerHTML = '<option value="TODOS">Todos los subsistemas</option>';
                    (datos.subsistemas || []).forEach(sub => {
                        const opt = document.createElement('option');
                        opt.value = sub.cve_subsistema;
                        opt.textContent = `${sub.siglas || sub.cve_subsistema} - ${sub.nombre_subsistema}`;
                        selSub.appendChild(opt);
                    });
                    const existe = Array.from(selSub.options).some(o => o.value === valorActual);
                    selSub.value = existe ? valorActual : 'TODOS';
                }

                if (editSelSub && editSelSub.options.length <= 1) {
                    (datos.subsistemas || []).forEach(sub => {
                        const opt2 = document.createElement('option');
                        opt2.value = sub.cve_subsistema;
                        opt2.textContent = `${sub.siglas || sub.cve_subsistema} - ${sub.nombre_subsistema}`;
                        editSelSub.appendChild(opt2);
                    });
                }

                // 5. Rellenar select de Régimen / Sostenimiento Dinámico (PLA-067)
                const selSost = document.getElementById('filtroSostenimientoEms');
                const editSelSost = document.getElementById('editTipoSostenimiento');
                if (selSost && datos.sostenimientos && Array.isArray(datos.sostenimientos)) {
                    const valorActualSost = selSost.value || 'TODOS';
                    selSost.innerHTML = '<option value="TODOS">Todos los regímenes</option>';

                    const grupoPublico = document.createElement('optgroup');
                    grupoPublico.label = 'Régimen Público';
                    const grupoPrivado = document.createElement('optgroup');
                    grupoPrivado.label = 'Régimen Particular / Privado';

                    datos.sostenimientos.forEach(s => {
                        const opt = document.createElement('option');
                        opt.value = s.codigo_sostenimiento;
                        opt.textContent = s.nombre_sostenimiento;
                        if (s.regimen_general === 'PUBLICO') {
                            grupoPublico.appendChild(opt);
                        } else {
                            grupoPrivado.appendChild(opt);
                        }
                    });

                    if (grupoPublico.children.length > 0) selSost.appendChild(grupoPublico);
                    if (grupoPrivado.children.length > 0) selSost.appendChild(grupoPrivado);

                    const existeSost = Array.from(selSost.options).some(o => o.value === valorActualSost);
                    selSost.value = existeSost ? valorActualSost : 'TODOS';
                }

                if (editSelSost && datos.sostenimientos && Array.isArray(datos.sostenimientos)) {
                    const valActualEdit = editSelSost.value || 'PUBLICO';
                    editSelSost.innerHTML = '';
                    datos.sostenimientos.forEach(s => {
                        const opt = document.createElement('option');
                        opt.value = s.codigo_sostenimiento;
                        opt.textContent = s.nombre_sostenimiento;
                        editSelSost.appendChild(opt);
                    });
                    editSelSost.value = valActualEdit;
                }
            } catch (err) {
                console.error('Error al cargar datos del directorio EMS:', err);
            }
        },

        /**
         * Manejador de evento al cambiar la selección de Estado en los filtros principales.
         * @function alCambiarEstado
         * @returns {Promise<void>}
         */
        async alCambiarEstado() {
            const est = document.getElementById('filtroEstadoEms')?.value || 'TODOS';
            await this.cargarMetricasYFiltros(est, 'TODOS', 'TODOS');
            this.consultarPlanteles(1);
        },

        /**
         * Manejador de evento al cambiar la selección de Municipio en los filtros principales.
         * @function alCambiarMunicipio
         * @returns {Promise<void>}
         */
        async alCambiarMunicipio() {
            const est = document.getElementById('filtroEstadoEms')?.value || 'TODOS';
            const mun = document.getElementById('filtroMunicipioEms')?.value || 'TODOS';
            await this.cargarMetricasYFiltros(est, mun, 'TODOS');
            this.consultarPlanteles(1);
        },

        /**
         * Manejador de evento al cambiar la selección de Localidad en los filtros principales.
         * @function alCambiarLocalidad
         * @returns {void}
         */
        alCambiarLocalidad() {
            this.consultarPlanteles(1);
        },

        /**
         * Debounce de búsqueda en texto para evitar llamadas excesivas al servidor.
         * @function alCambiarBuscador
         * @returns {void}
         */
        alCambiarBuscador() {
            clearTimeout(this.estado.temporizadorBusqueda);
            this.estado.temporizadorBusqueda = setTimeout(() => {
                this.consultarPlanteles(1);
            }, 300);
        },

        /**
         * Limpia los filtros a sus valores por defecto y recarga los datos iniciales.
         * @function limpiarFiltros
         * @returns {Promise<void>}
         */
        async limpiarFiltros() {
            const inputTxt = document.getElementById('buscadorTextoEms');
            if (inputTxt) inputTxt.value = '';
            const selEst = document.getElementById('filtroEstadoEms');
            if (selEst) selEst.value = 'TODOS';
            const selMun = document.getElementById('filtroMunicipioEms');
            if (selMun) selMun.value = 'TODOS';
            const selLoc = document.getElementById('filtroLocalidadEms');
            if (selLoc) selLoc.value = 'TODOS';
            const selSub = document.getElementById('filtroSubsistemaEms');
            if (selSub) selSub.value = 'TODOS';
            const selSost = document.getElementById('filtroSostenimientoEms');
            if (selSost) selSost.value = 'TODOS';

            await this.cargarMetricasYFiltros('TODOS', 'TODOS', 'TODOS');
            this.consultarPlanteles(1);
        },

        /**
         * Recarga los datos del padrón y rota el icono de recarga durante el proceso.
         * @function recargar
         * @returns {void}
         */
        recargar() {
            const icono = document.getElementById('iconoRecargaEms');
            if (icono) icono.classList.add('fa-spin');
            this.cargarMetricasYFiltros().finally(() => {
                this.consultarPlanteles(this.estado.paginaActual).finally(() => {
                    if (icono) icono.classList.remove('fa-spin');
                });
            });
        },

        /**
         * Realiza la consulta paginada al backend para listar los planteles inscritos.
         * @function consultarPlanteles
         * @param {number} [pagina=1] - Número de página a consultar
         * @returns {Promise<void>}
         */
        async consultarPlanteles(pagina = 1) {
            this.estado.paginaActual = pagina;
            const spinner = document.getElementById('cargandoPlantelesEms');
            if (spinner) spinner.classList.remove('hidden');

            const params = new URLSearchParams({
                page: pagina,
                per_page: this.estado.porPagina,
                estado: document.getElementById('filtroEstadoEms')?.value || '',
                municipio: document.getElementById('filtroMunicipioEms')?.value || '',
                localidad: document.getElementById('filtroLocalidadEms')?.value || '',
                subsistema: document.getElementById('filtroSubsistemaEms')?.value || '',
                sostenimiento: document.getElementById('filtroSostenimientoEms')?.value || '',
                busqueda: document.getElementById('buscadorTextoEms')?.value || ''
            });

            try {
                const res = await fetch(`${this.obtenerBaseUrl()}/dashboard/planteles-ems/listar?${params.toString()}`);
                const resp = await res.json();

                if (!resp.success) {
                    this.mostrarToast('Error al obtener la lista de planteles', 'error');
                    return;
                }

                this.estado.planteles = resp.data || [];
                this.renderizarTablaPlanteles(resp.data);
                this.renderizarPaginacion(resp);
            } catch (err) {
                console.error('Error al consultar planteles:', err);
                this.mostrarToast('No se pudo conectar con el servidor', 'error');
            } finally {
                if (spinner) spinner.classList.add('hidden');
            }
        },

        /**
         * Renderiza las filas de la tabla de planteles EMS en el DOM.
         * @function renderizarTablaPlanteles
         * @param {Array<Object>} planteles - Lista de planteles a mostrar
         */
        renderizarTablaPlanteles(planteles) {
            const tbody = document.getElementById('tbodyPlantelesEms');
            if (!tbody) return;

            if (!planteles || planteles.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="6" class="py-12 text-center text-slate-400">
                            <i class="fas fa-school-circle-xmark text-3xl mb-2 block text-slate-300"></i>
                            <span class="block font-bold text-sm">Aún no hay planteles inscritos en la convocatoria activa.</span>
                            <span class="text-xs">Usa “Agregar plantel” para inscribir uno desde el padrón.</span>
                        </td>
                    </tr>
                `;
                return;
            }

            const baseUrl = this.obtenerBaseUrl();
            let html = '';
            planteles.forEach(p => {
                const logo = p.logo_plantel ? `${baseUrl}/${p.logo_plantel}` : (p.logo_subsistema ? `${baseUrl}/${p.logo_subsistema}` : null);
                const iniciales = (p.nombre_plantel || 'EMS').substring(0, 2).toUpperCase();
                const esPrivado = ['PRIVADO', 'PRIVADO_CAPITAL', 'ASOC_CIVIL'].includes(p.tipo_sostenimiento);
                const sostenimientoClass = esPrivado
                    ? 'bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 border border-purple-200 dark:border-purple-800'
                    : 'bg-teal-100 text-teal-800 dark:bg-teal-900/40 dark:text-teal-300 border border-teal-200 dark:border-teal-800';

                // Verificación de Requisitos y Estado de Validación
                const curpDir = (p.curp_director_actual || '').trim();
                const nomDir = (p.nombre_director || p.nombre_director_manual || '').trim();
                const tieneDir = (curpDir.length === 18 && nomDir.length > 0) || (p.tiene_director === true);

                const correoP = (p.correo_contacto || p.director_correo || p.correo || '').trim();
                const regexEmail = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                const tieneMail = regexEmail.test(correoP) || (p.tiene_correo === true);

                const estadoCod = (p.codigo_estado || p.estado_participacion || '').toUpperCase();

                const escDir = (s) => String(s ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
                const claveSafe = escDir(p.clave_plantel);
                const claveJs = JSON.stringify(String(p.clave_plantel ?? '')).replace(/"/g, '&quot;');
                const logoSafe = logo ? escDir(logo) : '';
                const inicialesSafe = escDir(iniciales);

                let estadoBadge = '';
                let accionBoton = '';

                if (estadoCod === 'CONF' || p.estado_validacion === 'ACTIVO') {
                    estadoBadge = `
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-black bg-emerald-100 text-emerald-800 border border-emerald-300 dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-800">
                            <i class="fas fa-check-circle text-emerald-600 dark:text-emerald-300"></i> ACTIVO
                        </span>
                    `;
                } else if (estadoCod === 'PEND_ACTIVACION' || p.estado_validacion === 'PENDIENTE_ACTIVACION') {
                    estadoBadge = `
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-black bg-amber-100 text-amber-800 border border-amber-300 dark:bg-amber-950/60 dark:text-amber-300 dark:border-amber-800" title="Enlace enviado (vigencia 48h)">
                            <i class="fas fa-clock text-amber-600 dark:text-amber-300 animate-pulse"></i> PENDIENTE
                        </span>
                    `;
                    accionBoton = `
                        <button 
                            type="button" 
                            onclick="validarParticipanteEms(${claveJs}, this)" 
                            title="Reenviar enlace de activación al Director"
                            class="px-2.5 py-1.5 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:hover:bg-amber-900/70 dark:text-amber-300 text-xs font-bold transition flex items-center gap-1 cursor-pointer border border-amber-200 dark:border-amber-800">
                            <i class="fas fa-paper-plane"></i>
                            <span>Reenviar</span>
                        </button>
                    `;
                } else if (estadoCod === 'EXPIRADO' || p.estado_validacion === 'EXPIRADO') {
                    estadoBadge = `
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-black bg-rose-100 text-rose-800 border border-rose-300 dark:bg-rose-950/60 dark:text-rose-300 dark:border-rose-800" title="El enlace superó 48 horas sin confirmación">
                            <i class="fas fa-triangle-exclamation text-rose-600 dark:text-rose-300"></i> EXPIRADO
                        </span>
                    `;
                    accionBoton = `
                        <button 
                            type="button" 
                            onclick="validarParticipanteEms(${claveJs}, this)" 
                            title="Regenerar y reenviar nuevo enlace de activación"
                            class="px-2.5 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:hover:bg-rose-900/70 dark:text-rose-300 text-xs font-bold transition flex items-center gap-1 cursor-pointer border border-rose-200 dark:border-rose-800">
                            <i class="fas fa-rotate-right"></i>
                            <span>Reactivar</span>
                        </button>
                    `;
                } else {
                    if (!tieneDir || !tieneMail) {
                        estadoBadge = `
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-black bg-slate-100 text-slate-700 border border-slate-300 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700" title="Requiere Director y Correo institucional">
                                <i class="fas fa-circle-exclamation text-amber-500 dark:text-amber-300"></i> INCOMPLETO
                            </span>
                        `;
                    } else {
                        estadoBadge = `
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-black bg-sky-100 text-sky-800 border border-sky-300 dark:bg-sky-950/60 dark:text-sky-300 dark:border-sky-800">
                                <i class="fas fa-circle-info text-sky-600 dark:text-sky-300"></i> PROPUESTO
                            </span>
                        `;
                    }
                    accionBoton = `
                        <button 
                            type="button" 
                            onclick="validarParticipanteEms(${claveJs}, this)" 
                            title="Validar / Enviar enlace de activación al Director"
                            class="px-2.5 py-1.5 rounded-xl bg-teal-50 hover:bg-teal-100 text-teal-700 dark:bg-teal-950/60 dark:hover:bg-teal-900/70 dark:text-teal-300 text-xs font-bold transition flex items-center gap-1 cursor-pointer border border-teal-200 dark:border-teal-800">
                            <i class="fas fa-paper-plane"></i>
                            <span>Activar</span>
                        </button>
                    `;
                }

                html += `
                    <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-700/30 transition border-b border-slate-100 dark:border-slate-800">
                        <!-- Plantel / CCT -->
                        <td class="py-3.5 px-4">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 flex items-center justify-center overflow-hidden shrink-0 shadow-2xs">
                                    ${logoSafe
                        ? `<img src="${logoSafe}" alt="Logo" data-ri-avatar-img="1" class="w-full h-full object-contain p-0.5" /><span data-ri-avatar-fallback="1" class="hidden font-black text-xs text-teal-700 dark:text-teal-300 items-center justify-center">${inicialesSafe}</span>`
                        : `<span class="font-black text-xs text-teal-700 dark:text-teal-300">${inicialesSafe}</span>`
                    }
                                </div>
                                <div class="space-y-0.5 max-w-sm sm:max-w-md">
                                    <span class="font-bold text-slate-900 dark:text-white block line-clamp-2 leading-tight">
                                        ${escDir(p.nombre_plantel)}
                                    </span>
                                    <div class="flex items-center gap-2">
                                        <span class="font-mono text-[11px] font-bold text-teal-700 dark:text-teal-300 bg-teal-50 dark:bg-teal-950/60 px-2 py-0.5 rounded border border-teal-200 dark:border-teal-800">
                                            ${claveSafe}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </td>

                        <!-- Subsistema y Régimen -->
                        <td class="py-3.5 px-4 whitespace-nowrap">
                            <div class="space-y-1">
                                <span class="inline-block px-2.5 py-0.5 rounded-md text-[11px] font-black uppercase bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-200">
                                    ${escDir(p.siglas_subsistema || p.codigo_subsistema)}
                                </span>
                                <div>
                                    <span class="inline-block px-2 py-0.5 rounded text-[10px] font-extrabold uppercase ${sostenimientoClass}">
                                        ${escDir(p.tipo_sostenimiento || 'PÚBLICO')}
                                    </span>
                                </div>
                            </div>
                        </td>

                        <!-- Ubicación -->
                        <td class="py-3.5 px-4">
                            <span class="font-semibold text-slate-800 dark:text-white block">
                                ${p.nombre_asentamiento ? `${escDir(p.nombre_asentamiento)}${p.tipo_asentamiento ? ' (' + escDir(p.tipo_asentamiento) + ')' : ''}` : escDir(p.localidad || p.municipio || '—')}
                            </span>
                            <span class="text-[11px] text-slate-500 dark:text-slate-400 block">${escDir(p.municipio || '—')}</span>
                            <span class="text-[10px] text-slate-500 dark:text-slate-400 block">${escDir(p.estado || '—')}${p.codigo_postal ? ' · C.P. ' + escDir(p.codigo_postal) : ''}</span>
                        </td>

                        <!-- Director y Contacto -->
                        <td class="py-3.5 px-4">
                            <div class="space-y-1">
                                ${p.nombre_director
                        ? `<span class="font-bold text-slate-800 dark:text-white block text-xs">${escDir(p.nombre_director)}</span>`
                        : `<span class="text-xs text-amber-600 dark:text-amber-300 font-semibold italic block"><i class="fas fa-triangle-exclamation mr-1"></i> Por designar</span>`
                    }
                                ${correoP
                        ? `<span class="text-[11px] text-teal-700 dark:text-teal-300 font-mono block"><i class="fas fa-envelope mr-1 text-[10px]"></i>${escDir(correoP)}</span>`
                        : `<span class="text-[11px] text-rose-600 dark:text-rose-300 font-semibold block"><i class="fas fa-triangle-exclamation mr-1"></i> Sin Correo</span>`
                    }
                            </div>
                        </td>

                        <!-- Estado de Validación -->
                        <td class="py-3.5 px-4 text-center whitespace-nowrap">
                            ${estadoBadge}
                        </td>

                        <!-- Acciones -->
                        <td class="py-3.5 px-4 text-center whitespace-nowrap">
                            <div class="flex items-center justify-center gap-1.5">
                                ${accionBoton}
                                <button 
                                    type="button" 
                                    onclick="quitarParticipanteEms(${claveJs}, this)" 
                                    title="Quitar de la convocatoria"
                                    class="px-2.5 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:hover:bg-rose-900/70 dark:text-rose-300 text-xs font-bold transition flex items-center gap-1 cursor-pointer border border-rose-200 dark:border-rose-800">
                                    <i class="fas fa-trash-can"></i>
                                    <span>Quitar</span>
                                </button>
                                <button 
                                    type="button" 
                                    onclick="abrirModalEditarPlantel(${claveJs})" 
                                    title="Editar y complementar datos"
                                    class="px-2.5 py-1.5 rounded-xl bg-teal-50 hover:bg-teal-100 text-teal-700 dark:bg-teal-950/60 dark:hover:bg-teal-900/70 dark:text-teal-300 text-xs font-bold transition flex items-center gap-1 cursor-pointer border border-teal-200 dark:border-teal-800">
                                    <i class="fas fa-pen-to-square"></i>
                                    <span>Editar</span>
                                </button>
                            </div>
                        </td>
                    </tr>
                `;
            });

            tbody.innerHTML = html;
        },

        /**
         * Cambia la cantidad de filas por página seleccionadas por el usuario (PLA-069).
         * @function cambiarFilasPorPagina
         * @param {string|number} valor - Nueva cantidad de filas por página
         * @returns {void}
         */
        cambiarFilasPorPagina(valor) {
            this.estado.porPagina = Math.min(30, Math.max(10, parseInt(valor, 10) || 10));
            this.estado.paginaActual = 1;
            this.consultarPlanteles(1);
        },

        /**
         * Renderiza la botonera de paginación institucional (PLA-069).
         * @function renderizarPaginacion
         * @param {Object} resp - Objeto de respuesta paginada del backend
         * @returns {void}
         */
        renderizarPaginacion(resp) {
            const info = document.getElementById('infoPaginacionEms');
            const cont = document.getElementById('controlesPaginacionEms');
            const selectPerPage = document.getElementById('perPageEms');

            if (selectPerPage && resp.per_page) {
                selectPerPage.value = resp.per_page;
            }

            if (!info || !cont) return;

            const total = resp.total || 0;
            const perPage = resp.per_page || this.estado.porPagina || 10;
            const currentPage = resp.current_page || 1;
            const lastPage = resp.last_page || 1;

            const desde = total > 0 ? ((currentPage - 1) * perPage) + 1 : 0;
            const hasta = Math.min(currentPage * perPage, total);
            info.innerHTML = `Mostrando <strong>${desde}</strong> a <strong>${hasta}</strong> de <strong>${total.toLocaleString()}</strong> planteles`;

            let btns = '';
            btns += `
                <button
                    type="button"
                    onclick="consultarPlantelesEms(${currentPage - 1})"
                    class="ri-pagination-btn"
                    ${currentPage <= 1 ? 'disabled' : ''}
                    aria-label="Página anterior">
                    <i class="fas fa-chevron-left text-[11px]"></i>
                </button>
            `;

            btns += `
                <span class="ri-pagination-current text-xs">
                    ${currentPage} / ${lastPage}
                </span>
            `;

            btns += `
                <button
                    type="button"
                    onclick="consultarPlantelesEms(${currentPage + 1})"
                    class="ri-pagination-btn"
                    ${currentPage >= lastPage ? 'disabled' : ''}
                    aria-label="Página siguiente">
                    <i class="fas fa-chevron-right text-[11px]"></i>
                </button>
            `;

            cont.innerHTML = btns;
        },

        /**
         * Inicia el proceso de validación institucional y activación Double Opt-In (PLA-081).
         * Verifica estrictamente los 2 requisitos previos (Director asignado y Correo electrónico).
         * Si falta alguno, no inicia envío ni entra en loading, y muestra alerta específica.
         * Desbloquea obligatoriamente el botón en el bloque finally.
         * @function validarParticipante
         * @param {string} clavePlantel - CCT de 10 caracteres del plantel
         * @param {HTMLElement|null} boton - Elemento botón disparador de la acción
         * @returns {Promise<void>}
         */
        async validarParticipante(clavePlantel, boton) {
            // 1. Verificación previa de requisitos obligatorios antes de enviar o alterar UI
            const plantel = (this.estado.planteles || []).find(p => p.clave_plantel === clavePlantel);

            const curpDirector = (plantel?.curp_director_actual || '').trim();
            const nombreDirector = (plantel?.nombre_director || plantel?.nombre_director_manual || '').trim();
            const esPorDesignar = !nombreDirector || nombreDirector.toUpperCase().includes('DESIGNAR') || curpDirector.length !== 18;
            const tieneDirector = !esPorDesignar && ((curpDirector.length === 18 && nombreDirector.length > 0) || (plantel?.tiene_director === true));

            const correo = (plantel?.correo_contacto || plantel?.director_correo || plantel?.correo || '').trim();
            const regexEmail = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            const esSinCorreo = !correo || correo.toUpperCase().includes('SIN CORREO') || !regexEmail.test(correo);
            const tieneCorreo = !esSinCorreo && (regexEmail.test(correo) || (plantel?.tiene_correo === true));

            // Regla Estricta de Activación: Si el expediente está incompleto, NO se hace petición ni loading.
            if (!tieneDirector || !tieneCorreo) {
                this.mostrarToast('No se puede activar el plantel: Debe asignar un Director y registrar un correo electrónico institucional antes de proceder.', 'warning');
                return; // Interrupción inmediata en el cliente
            }

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            const contenidoOriginal = boton?.innerHTML || '';

            if (boton) {
                boton.disabled = true;
                boton.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i><span>Procesando...</span>';
            }

            try {
                const res = await fetch(`${this.obtenerBaseUrl()}/dashboard/planteles-ems/${encodeURIComponent(clavePlantel)}/validar-participante`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken || '',
                        'Accept': 'application/json'
                    }
                });

                const resp = await res.json().catch(() => null);

                if (res.ok && (resp?.codigo_resultado === 200 || resp?.success)) {
                    this.mostrarToast(resp.mensaje_resultado || 'Enlace de activación enviado correctamente al Director del plantel', 'success');
                    if (plantel) {
                        plantel.codigo_estado = 'PEND_ACTIVACION';
                        plantel.estado_validacion = 'PENDIENTE_ACTIVACION';
                        plantel.estado_participacion = 'PEND_ACTIVACION';
                    }
                    await this.cargarMetricasYFiltros(document.getElementById('filtroEstadoEms')?.value || 'TODOS');
                    this.consultarPlanteles(this.estado.paginaActual);
                } else if (res.status === 400 || resp?.codigo_resultado === 400 || resp?.code === 'MISSING_REQUIREMENTS') {
                    const msg = resp?.mensaje_resultado || resp?.message || 'No se puede activar el plantel: Debe asignar un Director y registrar un correo electrónico institucional antes de proceder.';
                    this.mostrarToast(msg, 'warning');
                } else {
                    this.mostrarToast(resp?.mensaje_resultado || resp?.message || 'No se pudo iniciar el proceso de activación.', 'error');
                }
            } catch (err) {
                console.error('Error al procesar activación del plantel:', err);
                this.mostrarToast('Error de red al procesar la activación del plantel.', 'error');
            } finally {
                // Desbloqueo obligatorio dentro de finally para evitar congelar la interfaz
                if (boton) {
                    boton.disabled = false;
                    boton.innerHTML = contenidoOriginal;
                }
            }
        },

        /**
         * Quita un plantel de la convocatoria activa (BAJA si tiene alumnos, eliminación si no).
         * @function quitarParticipante
         * @param {string} clavePlantel - CCT de 10 caracteres del plantel
         * @param {HTMLElement|null} boton - Elemento botón disparador de la acción
         * @returns {Promise<void>}
         */
        async quitarParticipante(clavePlantel, boton) {
            const mensajeConfirmacion = '¿Quitar este plantel de la convocatoria activa?\n\n'
                + 'Si tiene alumnos inscritos se conservará como BAJA (no participa); '
                + 'si no tiene alumnos se eliminará del evento.';

            const confirmado = typeof window.appConfirm === 'function'
                ? await window.appConfirm(mensajeConfirmacion, 'Quitar plantel')
                : false;

            if (!confirmado) return;

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            const contenidoOriginal = boton?.innerHTML;

            if (boton) {
                boton.disabled = true;
                boton.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            }

            try {
                const res = await fetch(`${this.obtenerBaseUrl()}/dashboard/planteles-ems/quitar-participante`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken || '',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ clave_plantel: clavePlantel })
                });
                const resp = await res.json();

                if (resp.success) {
                    this.mostrarToast(resp.message || 'Plantel quitado de la convocatoria.', resp.modo === 'baja' ? 'info' : 'success');
                    await this.cargarMetricasYFiltros(document.getElementById('filtroEstadoEms')?.value || 'TODOS');
                    this.consultarPlanteles(this.estado.paginaActual);
                } else {
                    this.mostrarToast(resp.message || 'No se pudo quitar el plantel.', 'error');
                    if (boton) {
                        boton.disabled = false;
                        boton.innerHTML = contenidoOriginal;
                    }
                }
            } catch (err) {
                console.error('Error al quitar plantel:', err);
                this.mostrarToast('Error de red al quitar el plantel.', 'error');
                if (boton) {
                    boton.disabled = false;
                    boton.innerHTML = contenidoOriginal;
                }
            }
        },

        /**
         * Inscribe un plantel del padrón a la convocatoria activa (PLA-050).
         * @function inscribirPlantelConvocatoria
         * @param {string} clavePlantel - CCT de 10 caracteres
         * @param {HTMLElement|null} boton - Elemento botón disparador
         * @returns {Promise<void>}
         */
        async inscribirPlantelConvocatoria(clavePlantel, boton) {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            const botonOriginal = boton?.innerHTML;

            if (boton) {
                boton.disabled = true;
                boton.innerHTML = '<i class="fas fa-spinner fa-spin"></i><span>Inscribiendo…</span>';
            }

            try {
                const res = await fetch(`${this.obtenerBaseUrl()}/dashboard/planteles-ems/${encodeURIComponent(clavePlantel)}/inscribir-convocatoria`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken || '',
                        'Accept': 'application/json'
                    }
                });

                const resp = await res.json();

                if (resp.success) {
                    this.mostrarToast(resp.message, 'success');
                    this.cargarMetricasYFiltros(document.getElementById('filtroEstadoEms')?.value || 'TODOS');
                    this.consultarPlanteles(1);
                } else {
                    this.mostrarToast(resp.message || 'No se pudo inscribir el plantel', 'error');
                }
            } catch (err) {
                this.mostrarToast('Error de red al inscribir el plantel', 'error');
            } finally {
                if (boton) {
                    boton.disabled = false;
                    boton.innerHTML = botonOriginal;
                }
            }
        },

        /**
         * Abre el modal para agregar planteles desde el padrón nacional (PLA-055).
         * @function abrirModalAgregarPlantel
         * @returns {void}
         */
        abrirModalAgregarPlantel() {
            const modal = document.getElementById('modalAgregarPlantelEms');
            if (!modal) return;

            this.estado.disponibles = [];
            document.getElementById('mensajeAgregarPlantelEms').innerText = '';
            document.getElementById('estadoDisponiblesEms').innerText = 'Seleccione un estado.';
            document.getElementById('resultadosAgregarPlantelEms').innerHTML =
                '<div class="p-6 text-center text-[11px] text-slate-400">Seleccione un estado para listar planteles disponibles.</div>';

            this.reiniciarFiltrosDisponibles();
            modal.classList.remove('hidden');
            this.cargarDisponibles();
        },

        /**
         * Cierra el modal de agregar planteles.
         * @function cerrarModalAgregarPlantel
         * @returns {void}
         */
        cerrarModalAgregarPlantel() {
            document.getElementById('modalAgregarPlantelEms')?.classList.add('hidden');
        },

        /**
         * Reinicia los selectores del modal de disponibles.
         * @function reiniciarFiltrosDisponibles
         * @returns {void}
         */
        reiniciarFiltrosDisponibles() {
            ['agregarEstadoEms', 'agregarMunicipioEms', 'agregarLocalidadEms', 'agregarSubsistemaEms'].forEach(id => {
                const sel = document.getElementById(id);
                if (sel) sel.value = 'TODOS';
            });

            const municipio = document.getElementById('agregarMunicipioEms');
            const localidad = document.getElementById('agregarLocalidadEms');
            const subsistema = document.getElementById('agregarSubsistemaEms');
            if (municipio) municipio.disabled = true;
            if (localidad) localidad.disabled = true;
            if (subsistema) subsistema.disabled = true;
        },

        /**
         * Manejador al cambiar de Estado en el modal de planteles disponibles.
         * @function alCambiarEstadoDisponibles
         * @returns {void}
         */
        alCambiarEstadoDisponibles() {
            const estado = document.getElementById('agregarEstadoEms')?.value || 'TODOS';
            const tieneEstado = estado !== '' && estado !== 'TODOS';

            const municipio = document.getElementById('agregarMunicipioEms');
            const localidad = document.getElementById('agregarLocalidadEms');
            const subsistema = document.getElementById('agregarSubsistemaEms');

            if (municipio) {
                municipio.disabled = !tieneEstado;
                municipio.value = 'TODOS';
            }
            if (localidad) {
                localidad.value = 'TODOS';
                localidad.disabled = true;
            }
            if (subsistema) {
                subsistema.disabled = !tieneEstado;
                subsistema.value = 'TODOS';
            }

            this.cargarDisponibles();
        },

        /**
         * Manejador al cambiar de Municipio en el modal de disponibles.
         * @function alCambiarMunicipioDisponibles
         * @returns {void}
         */
        alCambiarMunicipioDisponibles() {
            const municipio = document.getElementById('agregarMunicipioEms')?.value || 'TODOS';
            const tieneMunicipio = municipio !== '' && municipio !== 'TODOS';
            const localidad = document.getElementById('agregarLocalidadEms');
            if (localidad) {
                localidad.value = 'TODOS';
                localidad.disabled = !tieneMunicipio;
            }
            const subsistema = document.getElementById('agregarSubsistemaEms');
            if (subsistema) {
                subsistema.value = 'TODOS';
            }
            this.cargarDisponibles();
        },

        /**
         * Manejador al cambiar de Localidad en el modal de disponibles.
         * @function alCambiarLocalidadDisponibles
         * @returns {void}
         */
        alCambiarLocalidadDisponibles() {
            const subsistema = document.getElementById('agregarSubsistemaEms');
            if (subsistema) {
                subsistema.value = 'TODOS';
            }
            this.cargarDisponibles();
        },

        /**
         * Consulta los planteles disponibles del padrón nacional filtrados por cascada.
         * @function cargarDisponibles
         * @returns {Promise<void>}
         */
        async cargarDisponibles() {
            const estado = document.getElementById('agregarEstadoEms')?.value || 'TODOS';
            const tieneEstado = estado !== '' && estado !== 'TODOS';

            const params = new URLSearchParams({
                estado: tieneEstado ? estado : 'TODOS',
                municipio: document.getElementById('agregarMunicipioEms')?.value || 'TODOS',
                localidad: document.getElementById('agregarLocalidadEms')?.value || 'TODOS',
                subsistema: document.getElementById('agregarSubsistemaEms')?.value || 'TODOS'
            });

            const cont = document.getElementById('resultadosAgregarPlantelEms');
            if (cont) {
                cont.innerHTML = '<div class="p-6 text-center text-[11px] text-slate-400"><i class="fas fa-spinner fa-spin mr-1"></i> Buscando planteles...</div>';
            }

            try {
                const res = await fetch(`${this.obtenerBaseUrl()}/dashboard/planteles-ems/disponibles?${params.toString()}`, {
                    headers: { 'Accept': 'application/json' }
                });
                const resp = await res.json();

                if (!resp.success) {
                    this.mostrarToast(resp.message || 'No se pudo consultar el padrón', 'error');
                    return;
                }

                this.estado.disponibles = resp.data || [];
                this.actualizarCatalogosDisponibles(resp.catalogos || {});
                this.aplicarGatingCatalogosDisponibles();
                this.renderizarDisponibles(this.estado.disponibles);

                if (!tieneEstado) {
                    document.getElementById('estadoDisponiblesEms').innerText = 'Seleccione un estado.';
                } else {
                    document.getElementById('estadoDisponiblesEms').innerText = this.estado.disponibles.length === 0
                        ? 'Sin planteles disponibles con esos filtros.'
                        : `${this.estado.disponibles.length} plantel(es) disponible(s). Usa “Agregar” en la fila.`;
                }
            } catch (err) {
                console.error('Error al consultar planteles disponibles:', err);
                this.mostrarToast('No se pudo consultar el padrón', 'error');
            }
        },

        /**
         * Actualiza los selectores del modal de disponibles con los catálogos del servidor.
         * @function actualizarCatalogosDisponibles
         * @param {Object} catalogos - Objeto con listas de estados, municipios, localidades y subsistemas
         * @returns {void}
         */
        actualizarCatalogosDisponibles(catalogos) {
            const llenar = (id, valores, etiquetaTodos) => {
                const sel = document.getElementById(id);
                if (!sel) return;
                const actual = sel.value || 'TODOS';
                sel.innerHTML = '';
                const primera = document.createElement('option');
                primera.value = 'TODOS';
                primera.textContent = etiquetaTodos;
                sel.appendChild(primera);
                (valores || []).forEach(valor => {
                    if (!valor) return;
                    const opt = document.createElement('option');
                    opt.value = valor;
                    opt.textContent = valor;
                    sel.appendChild(opt);
                });
                if (Array.from(sel.options).some(o => o.value === actual)) sel.value = actual;
            };

            llenar('agregarEstadoEms', catalogos.estados || [], 'Seleccione un estado');
            llenar('agregarMunicipioEms', catalogos.municipios || [], 'Seleccione un municipio');
            llenar('agregarLocalidadEms', catalogos.localidades || [], 'Todas');

            const selSub = document.getElementById('agregarSubsistemaEms');
            if (selSub && catalogos.subsistemas !== undefined) {
                const actual = selSub.value || 'TODOS';
                selSub.innerHTML = '';
                const primera = document.createElement('option');
                primera.value = 'TODOS';
                primera.textContent = 'Todos';
                selSub.appendChild(primera);
                (catalogos.subsistemas || []).forEach(sub => {
                    const opt = document.createElement('option');
                    opt.value = sub.cve_subsistema;
                    opt.textContent = `${sub.siglas || sub.cve_subsistema} - ${sub.nombre_subsistema}`;
                    selSub.appendChild(opt);
                });
                if (Array.from(selSub.options).some(o => o.value === actual)) {
                    selSub.value = actual;
                } else {
                    selSub.value = 'TODOS';
                }
            }
        },

        /**
         * Aplica habilitación/deshabilitación en cascada a los selectores de disponibles.
         * @function aplicarGatingCatalogosDisponibles
         * @returns {void}
         */
        aplicarGatingCatalogosDisponibles() {
            const estado = document.getElementById('agregarEstadoEms')?.value || 'TODOS';
            const municipio = document.getElementById('agregarMunicipioEms')?.value || 'TODOS';
            const tieneEstado = estado !== '' && estado !== 'TODOS';
            const tieneMunicipio = municipio !== '' && municipio !== 'TODOS';

            const selMunicipio = document.getElementById('agregarMunicipioEms');
            const selLocalidad = document.getElementById('agregarLocalidadEms');
            const selSubsistema = document.getElementById('agregarSubsistemaEms');

            if (selMunicipio) selMunicipio.disabled = !tieneEstado;
            if (selSubsistema) selSubsistema.disabled = !tieneEstado;
            if (selLocalidad) selLocalidad.disabled = !tieneMunicipio;
        },

        /**
         * Renderiza la lista de planteles disponibles en la grilla del modal.
         * @function renderizarDisponibles
         * @param {Array<Object>} lista - Lista de planteles disponibles
         * @returns {void}
         */
        renderizarDisponibles(lista) {
            const cont = document.getElementById('resultadosAgregarPlantelEms');
            if (!cont) return;

            if (!lista || lista.length === 0) {
                const estado = document.getElementById('agregarEstadoEms')?.value || 'TODOS';
                const mensaje = (estado === '' || estado === 'TODOS')
                    ? 'Seleccione un estado para listar planteles disponibles.'
                    : 'Sin planteles disponibles con esos filtros.';
                cont.innerHTML = `<div class="p-6 text-center text-[11px] text-slate-400 dark:text-slate-300">${mensaje}</div>`;
                return;
            }

            const escDisp = (s) => String(s ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');

            cont.innerHTML = lista.map(p => {
                const claveSafe = escDisp(p.clave_plantel);
                const claveJs = JSON.stringify(String(p.clave_plantel ?? '')).replace(/"/g, '&quot;');
                const ubicacion = [p.localidad, p.municipio, p.estado].filter(Boolean).map(escDisp).join(', ');
                const dirInfo = p.director_curp || p.director_nombre
                    ? `Director: ${escDisp(p.director_nombre || p.director_curp)}`
                    : 'Sin director registrado';
                return `
                    <div class="px-4 py-2.5 flex items-center justify-between gap-3" data-clave-plantel="${claveSafe}">
                        <div class="min-w-0">
                            <div class="text-xs font-bold text-slate-800 dark:text-slate-100 truncate">${escDisp(p.nombre_plantel)}</div>
                            <div class="text-[11px] text-slate-500 dark:text-slate-400 truncate">
                                ${claveSafe} · ${escDisp(p.siglas_subsistema || p.codigo_subsistema || 'EMS')} ·
                                ${ubicacion}
                            </div>
                            <div class="text-[10px] ${p.director_curp || p.director_nombre ? 'text-emerald-700 dark:text-emerald-300' : 'text-amber-700 dark:text-amber-300'}">
                                ${dirInfo}
                            </div>
                        </div>
                        <button type="button" onclick="agregarPlantelFilaEms(this, ${claveJs})"
                            class="ri-btn ri-btn-primary shrink-0 px-3 py-1.5 text-[11px]">
                            <i class="fas fa-plus"></i>
                            <span>Agregar</span>
                        </button>
                    </div>
                `;
            }).join('');
        },

        /**
         * Agrega un plantel específico directamente desde la fila de la grilla de disponibles.
         * @function agregarPlantelFila
         * @param {HTMLElement} boton - Botón presionado en la fila
         * @param {string} clavePlantel - CCT del plantel a incorporar
         * @returns {Promise<void>}
         */
        async agregarPlantelFila(boton, clavePlantel) {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            const contenidoOriginal = boton.innerHTML;

            boton.disabled = true;
            boton.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

            try {
                const res = await fetch(`${this.obtenerBaseUrl()}/dashboard/planteles-ems/inscribir-participante`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken || '',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ clave_plantel: clavePlantel, mantener_director: true })
                });
                const resp = await res.json();

                if (!resp.success) {
                    boton.disabled = false;
                    boton.innerHTML = contenidoOriginal;
                    this.mostrarToast(resp.message || 'No se pudo agregar el plantel', 'error');
                    return;
                }

                // La fila desaparece únicamente de la grilla de disponibles, sin cerrar el modal.
                this.estado.disponibles = (this.estado.disponibles || [])
                    .filter(p => p.clave_plantel !== clavePlantel);
                this.renderizarDisponibles(this.estado.disponibles);

                document.getElementById('estadoDisponiblesEms').innerText = this.estado.disponibles.length === 0
                    ? 'Sin planteles disponibles con esos filtros.'
                    : `${this.estado.disponibles.length} plantel(es) disponible(s). Usa “Agregar” en la fila.`;

                this.mostrarToast(resp.message || 'Plantel agregado a la convocatoria', 'success');

                await this.cargarMetricasYFiltros(document.getElementById('filtroEstadoEms')?.value || 'TODOS');
                this.consultarPlanteles(1);
            } catch (err) {
                console.error('Error al agregar plantel:', err);
                boton.disabled = false;
                boton.innerHTML = contenidoOriginal;
                this.mostrarToast('Error de red al agregar el plantel', 'error');
            }
        },

        /**
         * Conmuta la bandera de participación de un plantel vía checkbox AJAX.
         * @function conmutarParticipacion
         * @param {string} clavePlantel - CCT del plantel
         * @param {HTMLInputElement} checkbox - Checkbox conmutado
         * @returns {Promise<void>}
         */
        async conmutarParticipacion(clavePlantel, checkbox) {
            const nuevoEstado = checkbox.checked;
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

            try {
                const res = await fetch(`${this.obtenerBaseUrl()}/dashboard/planteles-ems/${encodeURIComponent(clavePlantel)}/participacion`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken || '',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ participa: nuevoEstado ? 1 : 0 })
                });

                const resp = await res.json();
                if (resp.success) {
                    this.mostrarToast(resp.message, 'success');
                    this.cargarMetricasYFiltros(document.getElementById('filtroEstadoEms')?.value || 'TODOS');
                } else {
                    checkbox.checked = !nuevoEstado;
                    this.mostrarToast(resp.message || 'No se pudo actualizar la participación', 'error');
                }
            } catch (err) {
                checkbox.checked = !nuevoEstado;
                this.mostrarToast('Error de red al actualizar participación', 'error');
            }
        },

        /**
         * Abre el modal de edición de un plantel e hidrata sus datos completos, domicilio homogenizado y director (PLA-150).
         * @function abrirModalEditarPlantel
         * @param {string} clavePlantel - CCT del plantel a editar
         * @returns {Promise<void>}
         */
        async abrirModalEditarPlantel(clavePlantel) {
            const modal = document.getElementById('modalEditarPlantelEms');
            if (!modal) return;

            try {
                const res = await fetch(`${this.obtenerBaseUrl()}/dashboard/planteles-ems/${encodeURIComponent(clavePlantel)}`);
                const resp = await res.json();

                if (!resp.success || !resp.plantel) {
                    this.mostrarToast('No se pudo cargar la información del plantel', 'error');
                    return;
                }

                const p = resp.plantel;
                this.estado.directorConsultadoCurp = '';
                this.estado.directorBloqueado = false;
                this.estado.directorExistePersona = false;

                document.getElementById('modalPlantelSubtitulo').innerText = `Clave CCT: ${p.clave_plantel} • ${p.siglas_subsistema || p.codigo_subsistema}`;
                document.getElementById('editClavePlantel').value = p.clave_plantel;
                document.getElementById('editCctDisplay').value = p.clave_plantel;
                document.getElementById('editNombrePlantel').value = p.nombre_plantel || '';
                document.getElementById('editNombreCorto').value = p.nombre_corto || '';
                document.getElementById('editCodigoSubsistema').value = p.codigo_subsistema || '';
                document.getElementById('editTipoSostenimiento').value = p.tipo_sostenimiento || 'PUBLICO';

                // Domicilio homogenizado: Calle, Número y Número interior (opcional)
                const domFallback = this.descomponerDomicilioLocal(p.calle_y_numero || '');
                const calleEl = document.getElementById('editCalle');
                const numExtEl = document.getElementById('editNumeroExterior');
                const numIntEl = document.getElementById('editNumeroInterior');
                if (calleEl) calleEl.value = (p.calle !== undefined && p.calle !== null) ? p.calle : domFallback.calle;
                if (numExtEl) numExtEl.value = (p.numero_exterior !== undefined && p.numero_exterior !== null) ? p.numero_exterior : domFallback.numero_exterior;
                if (numIntEl) numIntEl.value = (p.numero_interior !== undefined && p.numero_interior !== null) ? p.numero_interior : domFallback.numero_interior;
                this.sincronizarCalleYNumeroPlantel();

                document.getElementById('editTelefono').value = p.telefono_contacto || '';
                document.getElementById('editCorreo').value = p.correo_contacto || '';
                document.getElementById('editSitioWeb').value = p.sitio_web || '';

                // Hidratar datos estructurados del director actual
                const curpDir = String(p.curp_director_actual || '').trim().toUpperCase();
                const setVal = (id, val) => { const el = document.getElementById(id); if (el) el.value = val ?? ''; };
                setVal('editCurpDirector', curpDir);
                setVal('editDirectorNombre', p.director_nombre || '');
                setVal('editDirectorPrimerApellido', p.director_primer_apellido || '');
                setVal('editDirectorSegundoApellido', p.director_segundo_apellido || '');
                setVal('editDirectorCorreo', p.director_correo || '');
                setVal('editDirectorTelefono', p.director_telefono || '');
                setVal('editDirectorGenero', p.director_codigo_genero || '');
                setVal('editDirectorFechaNacimiento', p.director_fecha_nacimiento || '');
                setVal('editNombreDirectorManual', p.nombre_director_manual || (p.nombre_director || ''));

                // Si solo existía nombre_director_manual sin desglose, poblar nombre/apellidos de respaldo
                if (!p.director_nombre && (p.nombre_director_manual || p.nombre_director)) {
                    const partes = String(p.nombre_director_manual || p.nombre_director).trim().split(/\s+/);
                    if (partes.length >= 2) {
                        setVal('editDirectorNombre', partes[0]);
                        setVal('editDirectorPrimerApellido', partes[1]);
                        setVal('editDirectorSegundoApellido', partes.slice(2).join(' '));
                    }
                }

                this.actualizarContadorCurpDirector(curpDir);
                document.getElementById('editDirectorCurpEstadoBox')?.classList.add('hidden');
                document.getElementById('editDirectorIdentidadBadge')?.classList.add('hidden');
                document.getElementById('btnCambiarCurpDirector')?.classList.toggle('hidden', curpDir.length === 0);
                document.getElementById('editParticipaEvento').checked = Boolean(p.participa_evento);

                // Ubicación: hidrata el componente CP/asentamiento en modo resumen.
                this.hidratarComponenteCpAsentamiento(p);

                // Activa por defecto el Paso 1 del TabNav Wizard
                this.cambiarPasoWizardPlantel(1);

                // Logotipo preview
                const prevImg = document.getElementById('previewLogoPlantel');
                const placeholder = document.getElementById('placeholderLogoPlantel');
                if (p.logo_plantel) {
                    prevImg.src = `${this.obtenerBaseUrl()}/${p.logo_plantel}`;
                    prevImg.classList.remove('hidden');
                    placeholder.classList.add('hidden');
                } else {
                    prevImg.src = '';
                    prevImg.classList.add('hidden');
                    placeholder.classList.remove('hidden');
                }

                modal.classList.remove('hidden');

                // Si el plantel ya cuenta con CURP de 18 caracteres, verificar su estado en padrón sin bloquear la apertura
                if (curpDir.length === 18) {
                    this.consultarCurpDirectorPlantel(true);
                }
            } catch (err) {
                console.error('Error al abrir modal:', err);
                this.mostrarToast('Error de comunicación con el servidor', 'error');
            }
        },

        /**
         * Descompone una cadena `calle_y_numero` en {calle, numero_exterior, numero_interior}.
         */
        descomponerDomicilioLocal(raw = '') {
            let txt = String(raw || '').trim();
            if (!txt) return { calle: '', numero_exterior: '', numero_interior: '' };
            let numero_interior = '';
            const mInt = txt.match(/\s+(?:INT\.?|INTERIOR)\s+(.+)$/i);
            if (mInt) {
                numero_interior = mInt[1].trim();
                txt = txt.replace(/\s+(?:INT\.?|INTERIOR)\s+.+$/i, '').trim();
            }
            const mHash = txt.match(/^(.+?)\s+#\s*([^\s,].*)$/i);
            if (mHash) {
                return { calle: mHash[1].trim(), numero_exterior: mHash[2].trim(), numero_interior };
            }
            const mNum = txt.match(/^(.+?)\s+(?:NO\.|NUM\.?|NÚM\.?)\s+([0-9][^\s,]*|S\/N)$/i);
            if (mNum) {
                return { calle: mNum[1].trim(), numero_exterior: mNum[2].trim(), numero_interior };
            }
            const mTail = txt.match(/^(.+?)\s+(S\/N|[0-9]+[A-Z0-9\-\/]*)$/i);
            if (mTail) {
                return { calle: mTail[1].trim(), numero_exterior: mTail[2].trim(), numero_interior };
            }
            return { calle: txt, numero_exterior: '', numero_interior };
        },

        /**
         * Sincroniza el campo oculto `calle_y_numero` a partir de Calle, Número y Número interior (opcional).
         */
        sincronizarCalleYNumeroPlantel() {
            const calle = (document.getElementById('editCalle')?.value || '').trim().toUpperCase();
            const numExt = (document.getElementById('editNumeroExterior')?.value || '').trim().toUpperCase();
            const numInt = (document.getElementById('editNumeroInterior')?.value || '').trim().toUpperCase();
            const partes = [];
            if (calle) partes.push(calle);
            if (numExt) partes.push('#' + numExt.replace(/^#+/, ''));
            if (numInt) partes.push('INT. ' + numInt);
            const hidden = document.getElementById('editCalleNumero');
            if (hidden) hidden.value = partes.join(' ');
        },

        validarCurpRenapoLocal(curp) {
            const c = String(curp || '').trim().toUpperCase();
            if (c.length !== 18) {
                return { valida: false, mensaje: 'La CURP del Director(a) debe contener exactamente 18 caracteres.' };
            }
            if (!/^[A-Z]{4}[0-9]{6}[HM][A-Z]{5}[0-9A-Z][0-9]$/.test(c)) {
                return { valida: false, mensaje: 'La CURP no cumple la estructura oficial RENAPO (4 letras, fecha AAMMDD, sexo H/M, entidad, consonantes y homoclave).' };
            }
            const yy = parseInt(c.substring(4, 6), 10);
            const mm = parseInt(c.substring(6, 8), 10);
            const dd = parseInt(c.substring(8, 10), 10);
            const anio = /[0-9]/.test(c.charAt(16)) ? (1900 + yy) : (2000 + yy);
            const d = new Date(Date.UTC(anio, mm - 1, dd));
            if (d.getUTCFullYear() !== anio || (d.getUTCMonth() + 1) !== mm || d.getUTCDate() !== dd) {
                return { valida: false, mensaje: 'La fecha de nacimiento codificada en la CURP no corresponde a una fecha válida de calendario.' };
            }
            const entidades = new Set([
                'AS','BC','BS','CC','CS','CH','CL','CM','DF','DG','GT','GR',
                'HG','JC','MC','MN','MS','NT','NL','OC','PL','QT','QR','SP',
                'SL','SR','TC','TS','TL','VZ','YN','ZS','NE','NN'
            ]);
            const ent = c.substring(11, 13);
            if (!entidades.has(ent)) {
                return { valida: false, mensaje: `El código de entidad federativa «${ent}» en la CURP no corresponde al catálogo oficial RENAPO.` };
            }
            return { valida: true, mensaje: '' };
        },

        actualizarContadorCurpDirector(valor = '') {
            const limpio = String(valor || '').trim().toUpperCase().slice(0, 18);
            const counter = document.getElementById('editDirectorCurpCounter');
            if (counter) {
                counter.textContent = `${limpio.length} / 18`;
                counter.className = limpio.length === 18
                    ? 'text-[10.5px] font-mono font-bold text-teal-700 dark:text-teal-400'
                    : 'text-[10.5px] font-mono font-bold text-slate-500';
            }
        },

        mostrarFeedbackCurpDirector(tipo, mensaje) {
            const box = document.getElementById('editDirectorCurpEstadoBox');
            if (!box) return;
            const estilos = {
                danger: 'rounded-xl p-3 border text-xs bg-rose-50 dark:bg-rose-950/50 border-rose-300 dark:border-rose-700 text-rose-800 dark:text-rose-200 font-bold',
                success: 'rounded-xl p-3 border text-xs bg-emerald-50 dark:bg-emerald-950/40 border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 font-semibold',
                info: 'rounded-xl p-3 border text-xs bg-blue-50 dark:bg-blue-950/40 border-blue-200 dark:border-blue-800 text-blue-800 dark:text-blue-200 font-semibold',
                teal: 'rounded-xl p-3 border text-xs bg-teal-50 dark:bg-teal-950/40 border-teal-200 dark:border-teal-800 text-teal-800 dark:text-teal-200 font-semibold'
            };
            box.className = estilos[tipo] || estilos.info;
            box.textContent = mensaje;
            box.classList.remove('hidden');
        },

        derivarDatosDirectorDesdeCurp(curp, forzar = false) {
            if (!this.validarCurpRenapoLocal(curp).valida) return;
            const yy = parseInt(curp.substring(4, 6), 10);
            const mm = curp.substring(6, 8);
            const dd = curp.substring(8, 10);
            const sexo = curp.charAt(10);
            const homoclave = curp.charAt(16);
            const anio = /[0-9]/.test(homoclave) ? (1900 + yy) : (2000 + yy);
            const fechaEl = document.getElementById('editDirectorFechaNacimiento');
            const genEl = document.getElementById('editDirectorGenero');
            if (fechaEl && (forzar || !fechaEl.value)) fechaEl.value = `${anio}-${mm}-${dd}`;
            if (genEl && (forzar || !genEl.value)) genEl.value = sexo === 'H' ? 'M' : 'F';
        },

        sincronizarNombreDirectorManual() {
            const nom = (document.getElementById('editDirectorNombre')?.value || '').trim().toUpperCase();
            const ap1 = (document.getElementById('editDirectorPrimerApellido')?.value || '').trim().toUpperCase();
            const ap2 = (document.getElementById('editDirectorSegundoApellido')?.value || '').trim().toUpperCase();
            const manual = [nom, ap1, ap2].filter(Boolean).join(' ');
            const el = document.getElementById('editNombreDirectorManual');
            if (el) el.value = manual;
        },

        alEscribirCurpDirector() {
            const input = document.getElementById('editCurpDirector');
            if (!input) return;
            const limpio = input.value.toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 18);
            if (input.value !== limpio) input.value = limpio;
            this.actualizarContadorCurpDirector(limpio);
            document.getElementById('btnCambiarCurpDirector')?.classList.toggle('hidden', limpio.length === 0);

            if (limpio.length === 18) {
                const v = this.validarCurpRenapoLocal(limpio);
                if (!v.valida) {
                    this.estado.directorBloqueado = true;
                    this.estado.directorConsultadoCurp = '';
                    document.getElementById('editDirectorIdentidadBadge')?.classList.add('hidden');
                    this.mostrarFeedbackCurpDirector('danger', v.mensaje);
                    return;
                }
                this.estado.directorBloqueado = false;
                this.derivarDatosDirectorDesdeCurp(limpio, false);
                if (limpio !== this.estado.directorConsultadoCurp) {
                    this.consultarCurpDirectorPlantel(false);
                }
            } else {
                this.estado.directorConsultadoCurp = '';
                this.estado.directorBloqueado = false;
                document.getElementById('editDirectorIdentidadBadge')?.classList.add('hidden');
                document.getElementById('editDirectorCurpEstadoBox')?.classList.add('hidden');
            }
        },

        habilitarCambioPersonaDirector() {
            this.estado.directorConsultadoCurp = '';
            this.estado.directorBloqueado = false;
            this.estado.directorExistePersona = false;
            [
                'editCurpDirector', 'editDirectorNombre', 'editDirectorPrimerApellido',
                'editDirectorSegundoApellido', 'editDirectorCorreo', 'editDirectorTelefono',
                'editDirectorGenero', 'editDirectorFechaNacimiento', 'editNombreDirectorManual'
            ].forEach((id) => {
                const el = document.getElementById(id);
                if (el) {
                    el.readOnly = false;
                    el.value = '';
                }
            });
            this.actualizarContadorCurpDirector('');
            document.getElementById('editDirectorIdentidadBadge')?.classList.add('hidden');
            document.getElementById('btnCambiarCurpDirector')?.classList.add('hidden');
            this.mostrarFeedbackCurpDirector('info', 'Captura la nueva CURP de 18 caracteres del Director(a) para verificarla en el padrón.');
            document.getElementById('editCurpDirector')?.focus();
        },

        /**
         * Consulta en el servidor si la CURP del director ya existe, si es alumno o si tiene conflicto en otro plantel (PLA-150).
         */
        async consultarCurpDirectorPlantel(silencioso = false) {
            const curpEl = document.getElementById('editCurpDirector');
            const clave = (document.getElementById('editClavePlantel')?.value || '').trim();
            const curp = (curpEl?.value || '').trim().toUpperCase();
            if (curpEl) curpEl.value = curp;
            this.actualizarContadorCurpDirector(curp);

            if (curp.length !== 18) {
                this.estado.directorBloqueado = true;
                this.mostrarFeedbackCurpDirector('danger', 'La CURP del Director(a) debe contener exactamente 18 caracteres.');
                if (!silencioso) this.mostrarToast('Ingresa los 18 caracteres de la CURP para verificarla.', 'warning');
                return false;
            }

            const btn = document.getElementById('btnConsultarCurpDirector');
            if (btn) btn.disabled = true;

            try {
                const url = `${this.obtenerBaseUrl()}/dashboard/planteles-ems/consultar-curp-director?curp=${encodeURIComponent(curp)}&clave_plantel=${encodeURIComponent(clave)}`;
                const res = await fetch(url, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
                const data = await res.json().catch(() => null);
                if (!res.ok || !data?.success) {
                    this.estado.directorBloqueado = true;
                    document.getElementById('editDirectorIdentidadBadge')?.classList.add('hidden');
                    document.getElementById('btnCambiarCurpDirector')?.classList.remove('hidden');
                    const msg = data?.message || 'La CURP ingresada no es válida.';
                    this.mostrarFeedbackCurpDirector('danger', msg);
                    if (!silencioso) this.mostrarToast(msg, 'error');
                    return false;
                }

                this.estado.directorConsultadoCurp = curp;
                this.estado.directorExistePersona = Boolean(data.existe_persona);
                this.estado.directorBloqueado = Boolean(data.bloqueado);
                document.getElementById('btnCambiarCurpDirector')?.classList.remove('hidden');

                if (data.bloqueado) {
                    document.getElementById('editDirectorIdentidadBadge')?.classList.add('hidden');
                    const msgBloq = (data.mensaje_bloqueo || 'Esta CURP no es elegible para Director(a) de este plantel.')
                        + ' Edita la CURP o pulsa «Cambiar persona / CURP».';
                    this.mostrarFeedbackCurpDirector('danger', msgBloq);
                    if (!silencioso) this.mostrarToast(msgBloq, 'error');
                    return false;
                }

                if (data.existe_persona && data.persona) {
                    const p = data.persona;
                    const setVal = (id, val) => { const el = document.getElementById(id); if (el && val) el.value = val; };
                    setVal('editDirectorNombre', (p.nombre || '').toUpperCase());
                    setVal('editDirectorPrimerApellido', (p.primer_apellido || '').toUpperCase());
                    setVal('editDirectorSegundoApellido', (p.segundo_apellido || '').toUpperCase());
                    setVal('editDirectorCorreo', p.correo_electronico || '');
                    setVal('editDirectorTelefono', p.telefono || '');
                    setVal('editDirectorGenero', p.codigo_genero || data.datos_derivados_curp?.codigo_genero || '');
                    setVal('editDirectorFechaNacimiento', p.fecha_nacimiento || data.datos_derivados_curp?.fecha_nacimiento || '');
                    this.sincronizarNombreDirectorManual();
                    document.getElementById('editDirectorIdentidadBadge')?.classList.remove('hidden');
                    this.mostrarFeedbackCurpDirector(
                        data.coincide_plantel_actual ? 'teal' : 'info',
                        data.coincide_plantel_actual
                            ? 'Director(a) vigente en este plantel. Puedes actualizar sus datos o cambiar persona / CURP.'
                            : 'Persona localizada en el padrón oficial sin conflictos en otros planteles. Revisa o actualiza sus datos antes de guardar.'
                    );
                } else {
                    document.getElementById('editDirectorIdentidadBadge')?.classList.add('hidden');
                    this.derivarDatosDirectorDesdeCurp(curp, true);
                    this.mostrarFeedbackCurpDirector('success', 'CURP verificada y disponible para nuevo registro de Director(a). Completa los datos obligatorios para guardar y activar el plantel.');
                }

                return true;
            } catch (err) {
                console.error('Error al verificar CURP del director:', err);
                if (!silencioso) this.mostrarToast('Error de conexión al verificar la CURP.', 'error');
                return false;
            } finally {
                if (btn) btn.disabled = false;
            }
        },

        /**
         * Conmuta los pasos del TabNav Wizard en el modal de edición de plantel (PLA-060).
         * @function cambiarPasoWizardPlantel
         * @param {number} paso - Paso a activar (1: Datos del Plantel & Ubicación, 2: Director)
         * @returns {void}
         */
        cambiarPasoWizardPlantel(paso) {
            const p1 = document.getElementById('pasoWizardPlantelUbicacion');
            const p2 = document.getElementById('pasoWizardDomicilioPlantel');
            const p3 = document.getElementById('pasoWizardDirector');
            const tab1 = document.getElementById('tabWizardBtnPaso1');
            const tab2 = document.getElementById('tabWizardBtnPaso2');
            const tab3 = document.getElementById('tabWizardBtnPaso3');
            const btnAnt = document.getElementById('btnWizardAnterior');
            const btnSig = document.getElementById('btnWizardSiguiente');

            if (!p1 || !p3 || !tab1 || !tab2) return;

            const pasoNum = Math.min(3, Math.max(1, parseInt(paso, 10) || 1));
            this.estado.pasoWizardActual = pasoNum;
            const paneles = [p1, p2, p3];
            const tabs = [tab1, tab2, tab3];

            paneles.forEach((panel, idx) => {
                if (!panel) return;
                panel.classList.toggle('hidden', (idx + 1) !== pasoNum);
            });

            tabs.forEach((tab, idx) => {
                if (!tab) return;
                const activo = (idx + 1) === pasoNum;
                const badge = tab.querySelector('span');
                tab.classList.toggle('bs-tab-active', activo);
                tab.classList.toggle('bs-tab-inactive', !activo);
                tab.setAttribute('aria-selected', activo ? 'true' : 'false');
                if (badge) {
                    badge.classList.toggle('bg-teal-100', activo);
                    badge.classList.toggle('dark:bg-teal-900/60', activo);
                    badge.classList.toggle('text-teal-800', activo);
                    badge.classList.toggle('dark:text-teal-200', activo);
                    badge.classList.toggle('bg-slate-200', !activo);
                    badge.classList.toggle('dark:bg-slate-700', !activo);
                    badge.classList.toggle('text-slate-600', !activo);
                    badge.classList.toggle('dark:text-slate-200', !activo);
                }
            });

            if (btnAnt) {
                btnAnt.classList.toggle('hidden', pasoNum === 1);
                const lblAnt = btnAnt.querySelector('span');
                if (lblAnt) {
                    lblAnt.textContent = pasoNum === 2 ? 'Datos del Plantel' : 'Localización';
                }
            }
            if (btnSig) {
                btnSig.classList.toggle('hidden', pasoNum === 3);
                const lblSig = btnSig.querySelector('span');
                if (lblSig) {
                    lblSig.textContent = pasoNum === 1 ? 'Localización y Domicilio' : 'Director(a)';
                }
            }
        },

        /**
         * Cierra el modal de edición de datos del plantel.
         * @function cerrarModalEditarPlantel
         * @returns {void}
         */
        cerrarModalEditarPlantel() {
            document.getElementById('modalEditarPlantelEms')?.classList.add('hidden');
        },

        /**
         * Hidrata el componente global SEPOMEX Unificado con los datos del plantel en edición.
         * @function hidratarComponenteCpAsentamiento
         * @param {Object} plantel - Datos del plantel (id_asentamiento, codigo_postal, etc.)
         * @returns {void}
         */
        hidratarComponenteCpAsentamiento(plantel) {
            const modal = document.getElementById('modalEditarPlantelEms');
            window.RetoIguana?.SepomexUnificado?.init(modal || document);

            const descripcion = plantel.descripcion_ubicacion
                || [
                    plantel.nombre_asentamiento
                        ? `${plantel.nombre_asentamiento}${plantel.tipo_asentamiento ? ` (${plantel.tipo_asentamiento})` : ''}`
                        : '',
                    plantel.ciudad || plantel.localidad || '',
                    plantel.municipio || '',
                    plantel.estado || '',
                    plantel.codigo_postal ? `CP ${plantel.codigo_postal}` : '',
                ].filter(Boolean).join(' · ');

            if (plantel.id_asentamiento || plantel.codigo_postal) {
                window.RetoIguana?.SepomexUnificado?.hidratar('plantel_ems', {
                    codigo_postal: plantel.codigo_postal || '',
                    id_asentamiento: plantel.id_asentamiento || '',
                    resumen: descripcion
                });
            } else {
                window.RetoIguana?.SepomexUnificado?.limpiar('plantel_ems');
            }
        },

        /**
         * Manejador al seleccionar un archivo de logotipo de plantel para previsualización local.
         * @function alSeleccionarLogoPlantel
         * @param {Event} e - Evento input change
         * @returns {void}
         */
        alSeleccionarLogoPlantel(e) {
            const archivo = e.target.files[0];
            if (!archivo) return;

            const reader = new FileReader();
            reader.onload = function (evt) {
                const prevImg = document.getElementById('previewLogoPlantel');
                const placeholder = document.getElementById('placeholderLogoPlantel');
                if (prevImg) {
                    prevImg.src = evt.target.result;
                    prevImg.classList.remove('hidden');
                }
                if (placeholder) {
                    placeholder.classList.add('hidden');
                }
            };
            reader.readAsDataURL(archivo);
        },

        /**
         * Guarda los datos editados del plantel escolar vía AJAX FormData (POST).
         * @function guardarDatosPlantelEms
         * @param {Event} e - Evento de submit del formulario
         * @returns {Promise<void>}
         */
        async guardarDatosPlantelEms(e) {
            e.preventDefault();
            const btn = document.getElementById('btnGuardarPlantel');
            const clave = document.getElementById('editClavePlantel')?.value;
            if (!clave) return;

            const regexEmail = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

            // Validación explícita Paso 1: Datos del plantel y correo oficial (evita bloqueo silencioso de inputs ocultos)
            const nombrePlantel = (document.getElementById('editNombrePlantel')?.value || '').trim();
            const correoPlantel = (document.getElementById('editCorreo')?.value || '').trim();
            if (!nombrePlantel) {
                this.cambiarPasoWizardPlantel(1);
                document.getElementById('editNombrePlantel')?.focus();
                this.mostrarToast('El nombre oficial del plantel es obligatorio (Paso 1).', 'error');
                return;
            }
            if (!correoPlantel || !regexEmail.test(correoPlantel)) {
                this.cambiarPasoWizardPlantel(1);
                document.getElementById('editCorreo')?.focus();
                this.mostrarToast('Ingresa un correo electrónico oficial válido del plantel en el Paso 1 antes de guardar.', 'error');
                return;
            }

            // Validación explícita Paso 2: Localización SEPOMEX y domicilio homogenizado
            this.sincronizarCalleYNumeroPlantel();
            const estadoSepomex = window.RetoIguana?.SepomexUnificado?.obtenerEstado('plantel_ems');
            const cpSeleccionado = (estadoSepomex?.codigo_postal || document.getElementById('plantel_ems_codigo_postal')?.value || '').trim();
            const idAsentamiento = (estadoSepomex?.id_asentamiento || document.getElementById('plantel_ems_id_asentamiento')?.value || '').trim();

            if (cpSeleccionado !== '' && !/^\d{5}$/.test(cpSeleccionado)) {
                this.cambiarPasoWizardPlantel(2);
                this.mostrarToast('El código postal debe tener 5 dígitos.', 'error');
                return;
            }

            if (cpSeleccionado !== '' && idAsentamiento === '') {
                this.cambiarPasoWizardPlantel(2);
                this.mostrarToast('Selecciona un asentamiento del catálogo SEPOMEX antes de guardar.', 'error');
                document.getElementById('plantel_ems_sepomex_query')?.focus();
                return;
            }

            // Validación explícita Paso 3: Datos obligatorios y verificación de CURP del Director(a)
            const curpDir = (document.getElementById('editCurpDirector')?.value || '').trim().toUpperCase();
            const dirNom = (document.getElementById('editDirectorNombre')?.value || '').trim();
            const dirApe1 = (document.getElementById('editDirectorPrimerApellido')?.value || '').trim();
            const dirCorreo = (document.getElementById('editDirectorCorreo')?.value || '').trim();
            const participa = Boolean(document.getElementById('editParticipaEvento')?.checked);
            const intentaDirector = curpDir !== '' || dirNom !== '' || dirApe1 !== '' || dirCorreo !== '' || participa;

            if (intentaDirector) {
                if (curpDir.length !== 18) {
                    this.cambiarPasoWizardPlantel(3);
                    document.getElementById('editCurpDirector')?.focus();
                    this.mostrarFeedbackCurpDirector('danger', 'La CURP del Director(a) (18 caracteres RENAPO) es obligatoria.');
                    this.mostrarToast('Captura y verifica la CURP del Director(a) (18 caracteres) en el Paso 3.', 'error');
                    return;
                }
                if (curpDir !== this.estado.directorConsultadoCurp) {
                    const okCurp = await this.consultarCurpDirectorPlantel(false);
                    if (!okCurp) {
                        this.cambiarPasoWizardPlantel(3);
                        document.getElementById('editCurpDirector')?.focus();
                        return;
                    }
                }
                if (this.estado.directorBloqueado) {
                    this.cambiarPasoWizardPlantel(3);
                    document.getElementById('editCurpDirector')?.focus();
                    this.mostrarToast('La CURP del Director(a) está bloqueada por conflicto. Cambia la persona / CURP para continuar.', 'error');
                    return;
                }
                if (dirNom.length < 2 || dirApe1.length < 2) {
                    this.cambiarPasoWizardPlantel(3);
                    (dirNom.length < 2 ? document.getElementById('editDirectorNombre') : document.getElementById('editDirectorPrimerApellido'))?.focus();
                    this.mostrarToast('Nombre(s) y Primer apellido del Director(a) son obligatorios (mínimo 2 caracteres).', 'error');
                    return;
                }
                if (!dirCorreo || !regexEmail.test(dirCorreo)) {
                    this.cambiarPasoWizardPlantel(3);
                    document.getElementById('editDirectorCorreo')?.focus();
                    this.mostrarToast('Ingresa un correo electrónico válido para el Director(a) en el Paso 3.', 'error');
                    return;
                }
            }

            this.sincronizarNombreDirectorManual();

            const form = document.getElementById('formEditarPlantelEms');
            const formData = new FormData(form);
            formData.set('participa_evento', participa ? '1' : '0');
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Guardando...';
            }

            try {
                const res = await fetch(`${this.obtenerBaseUrl()}/dashboard/planteles-ems/${encodeURIComponent(clave)}/guardar`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken || '',
                        'Accept': 'application/json'
                    },
                    body: formData
                });

                const resp = await res.json().catch(() => null);
                if (res.ok && (resp?.success || resp?.codigo_resultado === 200)) {
                    this.mostrarToast(resp.mensaje_resultado || resp.message || 'Plantel actualizado correctamente.', 'success');
                    this.cerrarModalEditarPlantel();
                    await this.cargarMetricasYFiltros(document.getElementById('filtroEstadoEms')?.value || 'TODOS');
                    this.consultarPlanteles(this.estado.paginaActual);
                } else {
                    const detalleErrores = resp?.errors
                        ? Object.values(resp.errors).flat().join(' ')
                        : '';
                    const msgErr = detalleErrores || resp?.mensaje_resultado || resp?.message || 'Ocurrió un error al guardar';
                    if (msgErr.toLowerCase().includes('curp') || msgErr.toLowerCase().includes('director')) {
                        this.cambiarPasoWizardPlantel(3);
                        this.mostrarFeedbackCurpDirector('danger', msgErr);
                    }
                    this.mostrarToast(msgErr, 'error');
                }
            } catch (err) {
                console.error('Error al guardar plantel:', err);
                this.mostrarToast('Error al enviar los datos del plantel', 'error');
            } finally {
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fas fa-save"></i> Guardar cambios';
                }
            }
        },

        /**
         * Abre y puebla el modal de gestión de logotipos por subsistema educativo.
         * @function abrirModalLogosSubsistemas
         * @returns {void}
         */
        abrirModalLogosSubsistemas() {
            const modal = document.getElementById('modalLogosSubsistemas');
            const contenedor = document.getElementById('listaSubsistemasLogos');
            if (!modal || !contenedor) return;

            const subs = this.estado.catalogoSubsistemas || [];
            if (subs.length === 0) {
                contenedor.innerHTML = '<p class="text-xs text-slate-400 py-4 text-center">No hay subsistemas registrados en el catálogo.</p>';
            } else {
                const baseUrl = this.obtenerBaseUrl();
                const escSub = (s) => String(s ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
                let html = '';
                subs.forEach(s => {
                    const cveSafe = escSub(s.cve_subsistema);
                    const cveJs = JSON.stringify(String(s.cve_subsistema ?? '')).replace(/"/g, '&quot;');
                    const logo = s.ruta_logotipo ? escSub(`${baseUrl}/${s.ruta_logotipo}`) : null;
                    const siglasSafe = escSub(s.siglas || s.cve_subsistema);
                    html += `
                        <div class="py-4 flex flex-col sm:flex-row items-center justify-between gap-4">
                            <div class="flex items-center gap-3 w-full sm:w-auto">
                                <div class="w-12 h-12 rounded-xl bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 flex items-center justify-center overflow-hidden shrink-0 shadow-2xs">
                                    ${logo
                            ? `<img src="${logo}" id="logoSub_${cveSafe}" class="w-full h-full object-contain p-0.5" />`
                            : `<span id="placeholderSub_${cveSafe}" class="font-black text-xs text-teal-700 dark:text-teal-300">${siglasSafe}</span>`
                        }
                                </div>
                                <div>
                                    <span class="font-bold text-slate-800 dark:text-white block text-xs sm:text-sm">
                                        ${siglasSafe}
                                    </span>
                                    <span class="text-[11px] text-slate-500 dark:text-slate-300 block max-w-xs">
                                        ${escSub(s.nombre_subsistema)}
                                    </span>
                                </div>
                            </div>

                            <div class="flex items-center gap-2 w-full sm:w-auto justify-end">
                                <label class="px-3 py-1.5 rounded-xl bg-teal-50 hover:bg-teal-100 text-teal-700 dark:bg-teal-950/60 dark:hover:bg-teal-900/70 dark:text-teal-300 border border-teal-200 dark:border-teal-800 text-xs font-bold transition cursor-pointer flex items-center gap-1.5">
                                    <i class="fas fa-upload text-[11px]"></i>
                                    <span>Subir Logo</span>
                                    <input 
                                        type="file" 
                                        accept="image/png,image/jpeg,image/webp,image/svg+xml" 
                                        class="hidden" 
                                        onchange="subirLogoSubsistema(${cveJs}, this)"
                                    />
                                </label>
                            </div>
                        </div>
                    `;
                });
                contenedor.innerHTML = html;
            }

            modal.classList.remove('hidden');
        },

        /**
         * Cierra el modal de logotipos por subsistema.
         * @function cerrarModalLogosSubsistemas
         * @returns {void}
         */
        cerrarModalLogosSubsistemas() {
            document.getElementById('modalLogosSubsistemas')?.classList.add('hidden');
        },

        /**
         * Sube el logotipo del subsistema vía AJAX FormData (POST).
         * @function subirLogoSubsistema
         * @param {string} cveSubsistema - Clave del subsistema educativo
         * @param {HTMLInputElement} input - Elemento input file
         * @returns {Promise<void>}
         */
        async subirLogoSubsistema(cveSubsistema, input) {
            const archivo = input.files[0];
            if (!archivo) return;

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            const formData = new FormData();
            formData.append('logo_subsistema', archivo);

            this.mostrarToast(`Subiendo logotipo de ${cveSubsistema}...`, 'info');

            try {
                const res = await fetch(`${this.obtenerBaseUrl()}/dashboard/subsistemas/${encodeURIComponent(cveSubsistema)}/logotipo`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken || '',
                        'Accept': 'application/json'
                    },
                    body: formData
                });

                const resp = await res.json();
                if (resp.success) {
                    this.mostrarToast(resp.message, 'success');
                    // Actualizar imagen en el modal
                    const img = document.getElementById(`logoSub_${cveSubsistema}`);
                    if (img) {
                        img.src = `${this.obtenerBaseUrl()}/${resp.ruta_logotipo}?t=${Date.now()}`;
                    } else {
                        const placeholder = document.getElementById(`placeholderSub_${cveSubsistema}`);
                        if (placeholder && placeholder.parentElement) {
                            placeholder.parentElement.innerHTML = `<img src="${this.obtenerBaseUrl()}/${resp.ruta_logotipo}?t=${Date.now()}" id="logoSub_${cveSubsistema}" class="w-full h-full object-contain p-0.5" />`;
                        }
                    }
                    // Recargar catálogo y tabla
                    this.cargarMetricasYFiltros(document.getElementById('filtroEstadoEms')?.value || 'TODOS');
                    this.consultarPlanteles(this.estado.paginaActual);
                } else {
                    this.mostrarToast(resp.message || 'Error al subir logotipo', 'error');
                }
            } catch (err) {
                this.mostrarToast('Error al enviar la imagen del subsistema', 'error');
            }
        }
    };

    // Publicar en el espacio de nombres principal
    window.RetoIguana.DirectorioEms = DirectorioEms;

    // Sincronizar referencia histórica global de estado
    window.estadoEms = DirectorioEms.estado;

    // =========================================================================
    // ALIASES GLOBALES EN WINDOW PARA RETROCOMPATIBILIDAD ABSOLUTA (CERO COLAPSO)
    // =========================================================================
    window.inicializarDirectorioEms = DirectorioEms.inicializar.bind(DirectorioEms);
    window.mostrarToastEms = DirectorioEms.mostrarToast.bind(DirectorioEms);
    window.ocultarToastEms = DirectorioEms.ocultarToast.bind(DirectorioEms);
    window.cargarMetricasYFiltrosEms = DirectorioEms.cargarMetricasYFiltros.bind(DirectorioEms);
    window.alCambiarEstadoEms = DirectorioEms.alCambiarEstado.bind(DirectorioEms);
    window.alCambiarMunicipioEms = DirectorioEms.alCambiarMunicipio.bind(DirectorioEms);
    window.alCambiarLocalidadEms = DirectorioEms.alCambiarLocalidad.bind(DirectorioEms);
    window.alCambiarBuscadorEms = DirectorioEms.alCambiarBuscador.bind(DirectorioEms);
    window.limpiarFiltrosEms = DirectorioEms.limpiarFiltros.bind(DirectorioEms);
    window.recargarDirectorioEms = DirectorioEms.recargar.bind(DirectorioEms);
    window.consultarPlantelesEms = DirectorioEms.consultarPlanteles.bind(DirectorioEms);
    window.renderizarTablaPlantelesEms = DirectorioEms.renderizarTablaPlanteles.bind(DirectorioEms);
    window.cambiarFilasPorPaginaEms = DirectorioEms.cambiarFilasPorPagina.bind(DirectorioEms);
    window.renderizarPaginacionEms = DirectorioEms.renderizarPaginacion.bind(DirectorioEms);
    window.validarParticipanteEms = DirectorioEms.validarParticipante.bind(DirectorioEms);
    window.quitarParticipanteEms = DirectorioEms.quitarParticipante.bind(DirectorioEms);
    window.inscribirPlantelConvocatoria = DirectorioEms.inscribirPlantelConvocatoria.bind(DirectorioEms);
    window.abrirModalAgregarPlantelEms = DirectorioEms.abrirModalAgregarPlantel.bind(DirectorioEms);
    window.cerrarModalAgregarPlantelEms = DirectorioEms.cerrarModalAgregarPlantel.bind(DirectorioEms);
    window.reiniciarFiltrosDisponiblesEms = DirectorioEms.reiniciarFiltrosDisponibles.bind(DirectorioEms);
    window.alCambiarEstadoDisponiblesEms = DirectorioEms.alCambiarEstadoDisponibles.bind(DirectorioEms);
    window.alCambiarMunicipioDisponiblesEms = DirectorioEms.alCambiarMunicipioDisponibles.bind(DirectorioEms);
    window.alCambiarLocalidadDisponiblesEms = DirectorioEms.alCambiarLocalidadDisponibles.bind(DirectorioEms);
    window.cargarDisponiblesEms = DirectorioEms.cargarDisponibles.bind(DirectorioEms);
    window.actualizarCatalogosDisponiblesEms = DirectorioEms.actualizarCatalogosDisponibles.bind(DirectorioEms);
    window.aplicarGatingCatalogosDisponiblesEms = DirectorioEms.aplicarGatingCatalogosDisponibles.bind(DirectorioEms);
    window.renderizarDisponiblesEms = DirectorioEms.renderizarDisponibles.bind(DirectorioEms);
    window.agregarPlantelFilaEms = DirectorioEms.agregarPlantelFila.bind(DirectorioEms);
    window.conmutarParticipacionEms = DirectorioEms.conmutarParticipacion.bind(DirectorioEms);
    window.abrirModalEditarPlantel = DirectorioEms.abrirModalEditarPlantel.bind(DirectorioEms);
    window.cambiarPasoWizardPlantel = DirectorioEms.cambiarPasoWizardPlantel.bind(DirectorioEms);
    window.cerrarModalEditarPlantel = DirectorioEms.cerrarModalEditarPlantel.bind(DirectorioEms);
    window.hidratarComponenteCpAsentamiento = DirectorioEms.hidratarComponenteCpAsentamiento.bind(DirectorioEms);
    window.alSeleccionarLogoPlantel = DirectorioEms.alSeleccionarLogoPlantel.bind(DirectorioEms);
    window.guardarDatosPlantelEms = DirectorioEms.guardarDatosPlantelEms.bind(DirectorioEms);
    window.sincronizarCalleYNumeroPlantel = DirectorioEms.sincronizarCalleYNumeroPlantel.bind(DirectorioEms);
    window.alEscribirCurpDirector = DirectorioEms.alEscribirCurpDirector.bind(DirectorioEms);
    window.consultarCurpDirectorPlantel = DirectorioEms.consultarCurpDirectorPlantel.bind(DirectorioEms);
    window.habilitarCambioPersonaDirector = DirectorioEms.habilitarCambioPersonaDirector.bind(DirectorioEms);
    window.abrirModalLogosSubsistemas = DirectorioEms.abrirModalLogosSubsistemas.bind(DirectorioEms);
    window.cerrarModalLogosSubsistemas = DirectorioEms.cerrarModalLogosSubsistemas.bind(DirectorioEms);
    window.subirLogoSubsistema = DirectorioEms.subirLogoSubsistema.bind(DirectorioEms);

    // Auto-inicialización inmediata al cargar el archivo si el DOM está disponible
    if (document.readyState === 'complete' || document.readyState === 'interactive') {
        setTimeout(() => {
            if (document.getElementById('contenedorDirectorioEms')) {
                DirectorioEms.inicializar();
            }
        }, 50);
    } else {
        document.addEventListener('DOMContentLoaded', () => {
            if (document.getElementById('contenedorDirectorioEms')) {
                DirectorioEms.inicializar();
            }
        });
    }

})(window, document);
