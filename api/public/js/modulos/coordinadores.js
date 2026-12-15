/**
 * =============================================================================
 * Plataforma Reto Iguana ITNN - Módulo Coordinadores EMS
 * Archivo: public/js/modulos/coordinadores.js
 * =============================================================================
 * Gestión de enlaces oficiales de planteles EMS para la validación académica
 * (ABAC) de sustentantes en la Olimpiada Reto Iguana ITNN.
 * 
 * PLA-070: Desacoplamiento y Modularización Integral con JSDoc exhaustivo,
 * patrón Namespace (window.RetoIguana.Coordinadores) y retrocompatibilidad total.
 * =============================================================================
 */

(function (window, document) {
    'use strict';

    // Inicializar el espacio de nombres institucional si no existe
    window.RetoIguana = window.RetoIguana || {};

    /**
     * Objeto del módulo Coordinadores EMS
     * @namespace window.RetoIguana.Coordinadores
     */
    const Coordinadores = {
        /**
         * Estado global reactivo del padrón de coordinadores
         * @property {Array<Object>} listadoGlobal - Lista completa de coordinadores recuperada del servidor
         * @property {Array<Object>} listaFiltrada - Lista de coordinadores tras aplicar filtros de búsqueda
         * @property {number} paginaActual - Página activa en la paginación (PLA-069)
         * @property {number} filasPorPagina - Cantidad de registros por página (PLA-069)
         * @property {boolean} esDirector - Bandera que indica si el usuario autenticado es Director de Plantel
         * @property {string} clavePlantelDirector - Clave CCT de adscripción del director
         */
        estado: {
            listadoGlobal: [],
            listaFiltrada: [],
            paginaActual: 1,
            filasPorPagina: 10,
            esDirector: false,
            clavePlantelDirector: '',
            plantelesDisponibles: [],
            pasoWizard: 1,
            requiereTraslado: false,
            identidadBloqueada: false,
            curpConsultada: '',
            curpEsAlumno: false,
            curpBloqueada: false
        },

        /**
         * Inicializa el módulo leyendo configuración del DOM o parámetros externos.
         * @function inicializar
         * @memberof window.RetoIguana.Coordinadores
         * @param {Object} [config={}] - Opciones de configuración inicial
         * @param {boolean} [config.esDirector] - Si el usuario es director
         * @param {string} [config.clavePlantel] - Clave de plantel asignada
         */
        inicializar(config = {}) {
            const contenedor = document.getElementById('contenedorCoordinadores') || document.querySelector('.seccion-coordinadores');
            if (contenedor) {
                if (config.esDirector !== undefined) {
                    this.estado.esDirector = Boolean(config.esDirector);
                } else if (contenedor.dataset.esDirector !== undefined) {
                    this.estado.esDirector = contenedor.dataset.esDirector === 'true';
                }

                if (config.clavePlantel !== undefined) {
                    this.estado.clavePlantelDirector = String(config.clavePlantel);
                } else if (contenedor.dataset.clavePlantel !== undefined) {
                    this.estado.clavePlantelDirector = String(contenedor.dataset.clavePlantel);
                }
            }

            // Carga inmediata de coordinadores
            this.cargarListadoCoordinadores();

            // Si no es director, cargar selector general de planteles para el modal
            if (!this.estado.esDirector) {
                this.cargarPlantelesParaSelectCoordinador();
            }

            const curpInput = document.getElementById('coord_curp');
            if (curpInput && !curpInput.dataset.curpListenerBound) {
                curpInput.dataset.curpListenerBound = '1';
                const procesarCurpAuto = () => {
                    const limpio = curpInput.value.toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 18);
                    if (curpInput.value !== limpio) curpInput.value = limpio;
                    this.actualizarContadorCurp(limpio);

                    if (limpio.length === 18) {
                        const validacion = this.validarCurpRenapoLocal(limpio);
                        if (!validacion.valida) {
                            this.estado.curpConsultada = '';
                            this.estado.curpEsAlumno = false;
                            this.estado.curpBloqueada = true;
                            this.desbloquearIdentidadCoordinador();
                            this.mostrarFeedbackCurp('danger', validacion.mensaje);
                            this.mostrarBotonCambiarPersona(true);
                            this.actualizarBotonesPorEstadoCurp();
                            return;
                        }
                        this.estado.curpBloqueada = false;
                        this.derivarDatosDesdeCurp(limpio, false);
                        if (limpio !== this.estado.curpConsultada) {
                            this.consultarCurpCoordinador();
                        }
                    } else {
                        this.estado.curpConsultada = '';
                        this.estado.curpEsAlumno = false;
                        this.estado.curpBloqueada = false;
                        if (this.estado.identidadBloqueada) {
                            this.desbloquearIdentidadCoordinador();
                        } else {
                            document.getElementById('coordIdentidadLockBadge')?.classList.add('hidden');
                            document.getElementById('coord_curp_estado_box')?.classList.add('hidden');
                        }
                        this.mostrarBotonCambiarPersona(limpio.length > 0);
                        this.actualizarBotonesPorEstadoCurp();
                    }
                };
                curpInput.addEventListener('input', procesarCurpAuto);
                curpInput.addEventListener('change', procesarCurpAuto);
            }

            if (window.RetoIguana?.SepomexUnificado?.init) {
                window.RetoIguana.SepomexUnificado.init(contenedor || document);
            }
        },

        actualizarContadorCurp(valor = '') {
            const limpio = String(valor || '').trim().toUpperCase().slice(0, 18);
            const counter = document.getElementById('coord_curp_counter');
            if (counter) {
                counter.textContent = `${limpio.length} / 18`;
                counter.className = limpio.length === 18
                    ? 'text-[10.5px] font-mono font-bold text-teal-700 dark:text-teal-400'
                    : 'text-[10.5px] font-mono font-bold text-slate-500';
            }
        },

        mostrarBotonCambiarPersona(visible = true) {
            const btn = document.getElementById('btnCambiarCurpCoord');
            if (btn) btn.classList.toggle('hidden', !visible);
        },

        /**
         * Permite reemplazar libremente a la persona / CURP del coordinador actual
         * o resolver cualquier conflicto de CURP (ej. CURP de alumno o error RENAPO).
         */
        habilitarCambioPersonaCoordinador() {
            this.desbloquearIdentidadCoordinador();
            this.estado.curpConsultada = '';
            this.estado.curpEsAlumno = false;
            this.estado.curpBloqueada = false;
            this.estado.requiereTraslado = false;

            const curpEl = document.getElementById('coord_curp');
            if (curpEl) {
                curpEl.readOnly = false;
                curpEl.classList.remove('bg-slate-100', 'dark:bg-slate-800', 'cursor-not-allowed', 'opacity-80');
                curpEl.value = '';
            }
            [
                'coord_nombre', 'coord_primer_apellido', 'coord_segundo_apellido',
                'coord_codigo_genero', 'coord_fecha_nacimiento',
                'coord_calle', 'coord_numero_exterior', 'coord_numero_interior',
                'coord_correo', 'coord_telefono', 'coord_oficio'
            ].forEach((id) => {
                const el = document.getElementById(id);
                if (el) el.value = '';
            });
            window.RetoIguana?.SepomexUnificado?.limpiar('coord');
            this.actualizarContadorCurp('');
            this.mostrarBotonCambiarPersona(false);
            this.actualizarBotonesPorEstadoCurp();
            this.mostrarFeedbackCurp('info', 'Captura la nueva CURP de 18 caracteres para designar o relevar al coordinador del plantel.');
            curpEl?.focus();
        },

        validarCurpRenapoLocal(curp) {
            const c = String(curp || '').trim().toUpperCase();
            if (c.length !== 18) {
                return { valida: false, mensaje: 'La CURP oficial debe contener exactamente 18 caracteres.' };
            }
            if (!/^[A-Z]{4}[0-9]{6}[HM][A-Z]{5}[0-9A-Z][0-9]$/.test(c)) {
                return { valida: false, mensaje: 'La CURP no cumple la estructura RENAPO (4 letras, fecha AAMMDD, sexo H/M, entidad, consonantes y homoclave).' };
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

        mostrarFeedbackCurp(tipo, mensaje) {
            const box = document.getElementById('coord_curp_estado_box');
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

        actualizarBotonesPorEstadoCurp() {
            const bloqueado = Boolean(this.estado.curpEsAlumno || this.estado.curpBloqueada);
            const btnSig = document.getElementById('btnCoordPaso2Siguiente');
            const btnGuardar = document.getElementById('btnGuardarCoordinador');
            if (btnSig) {
                btnSig.disabled = bloqueado;
                btnSig.classList.toggle('opacity-50', bloqueado);
                btnSig.classList.toggle('cursor-not-allowed', bloqueado);
            }
            if (btnGuardar) {
                btnGuardar.disabled = bloqueado;
                btnGuardar.classList.toggle('opacity-50', bloqueado);
                btnGuardar.classList.toggle('cursor-not-allowed', bloqueado);
            }
        },

        derivarDatosDesdeCurp(curp, forzar = false) {
            if (!this.validarCurpRenapoLocal(curp).valida) return;
            const yy = parseInt(curp.substring(4, 6), 10);
            const mm = curp.substring(6, 8);
            const dd = curp.substring(8, 10);
            const sexo = curp.charAt(10);
            const homoclave = curp.charAt(16);
            const anio = /[0-9]/.test(homoclave) ? (1900 + yy) : (2000 + yy);
            const fechaEl = document.getElementById('coord_fecha_nacimiento');
            const genEl = document.getElementById('coord_codigo_genero');
            if (fechaEl && (forzar || !fechaEl.value)) {
                fechaEl.value = `${anio}-${mm}-${dd}`;
            }
            if (genEl && (forzar || !genEl.value)) {
                genEl.value = sexo === 'H' ? 'M' : 'F';
            }
        },

        async consultarCodigoPostalCoordinador(cp, idAsentamientoSeleccionar = '', resumen = '') {
            if (window.RetoIguana?.SepomexUnificado?.hidratar) {
                await window.RetoIguana.SepomexUnificado.hidratar('coord', {
                    codigo_postal: cp || '',
                    id_asentamiento: idAsentamientoSeleccionar || '',
                    resumen: resumen || ''
                });
            }
        },

        /**
         * Carga los planteles inscritos en la convocatoria vigente para el modal de designación.
         * @async
         * @function cargarPlantelesParaSelectCoordinador
         * @memberof window.RetoIguana.Coordinadores
         * @returns {Promise<void>}
         */
        async cargarPlantelesParaSelectCoordinador() {
            try {
                const sel = document.getElementById('coord_clave_plantel');
                if (!sel) return;

                const baseUrl = window.BASE_URL || '';
                const resPlanteles = await fetch(`${baseUrl}/dashboard/coordinadores/planteles-elegibles`, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
                const dataPlanteles = await resPlanteles.json();
                if (dataPlanteles.success && Array.isArray(dataPlanteles.data)) {
                    this.estado.plantelesDisponibles = dataPlanteles.data;
                    const tagConv = document.getElementById('coordConvocatoriaTag');
                    if (tagConv && dataPlanteles.codigo_convocatoria) {
                        tagConv.textContent = dataPlanteles.codigo_convocatoria;
                    }
                    this.renderizarOpcionesPlanteles(this.estado.plantelesDisponibles);
                }
            } catch (err) {
                console.error('Error cargando planteles para coordinador:', err);
            }
        },

        /**
         * Renderiza las opciones en el elemento <select> de planteles con formato enriquecido.
         * @param {Array<Object>} [lista=null] - Lista de planteles a renderizar
         */
        renderizarOpcionesPlanteles(lista = null) {
            const sel = document.getElementById('coord_clave_plantel');
            if (!sel) return;

            const items = Array.isArray(lista) ? lista : this.estado.plantelesDisponibles;
            const valorPrevio = sel.value;

            sel.innerHTML = `<option value="">Seleccione el plantel del listado (${items.length} disponibles)...</option>`;
            items.forEach(p => {
                const opt = document.createElement('option');
                opt.value = p.clave_plantel;
                const subs = p.codigo_subsistema || p.subsistema || '';
                const nom = p.nombre_plantel || p.nombre || '';
                const mun = p.municipio ? ` (${p.municipio})` : '';
                opt.textContent = `[${p.clave_plantel}] ${nom} ${subs ? '· ' + subs : ''}${mun}`;
                if (opt.value === valorPrevio) {
                    opt.selected = true;
                }
                sel.appendChild(opt);
            });
        },

        /**
         * Filtra reactivamente el listado de planteles en el selector según el término ingresado.
         * @param {string} termino - Texto a buscar en CCT, nombre o municipio
         */
        filtrarPlantelesSelect(termino = '') {
            const q = (termino || '').trim().toLowerCase();
            if (!q) {
                this.renderizarOpcionesPlanteles(this.estado.plantelesDisponibles);
                return;
            }

            const filtrados = this.estado.plantelesDisponibles.filter(p => {
                const cct = (p.clave_plantel || '').toLowerCase();
                const nom = (p.nombre_plantel || p.nombre || '').toLowerCase();
                const subs = (p.codigo_subsistema || p.subsistema || '').toLowerCase();
                const mun = (p.municipio || '').toLowerCase();
                return cct.includes(q) || nom.includes(q) || subs.includes(q) || mun.includes(q);
            });

            this.renderizarOpcionesPlanteles(filtrados);
            const sel = document.getElementById('coord_clave_plantel');
            if (sel && filtrados.length === 1) {
                sel.value = filtrados[0].clave_plantel;
            }
        },

        /**
         * Asigna inmediatamente un plantel de prueba o demo con 1 solo clic.
         * @param {string} cct - Clave de Centro de Trabajo del plantel
         */
        seleccionarPlantelRapido(cct) {
            this.renderizarOpcionesPlanteles(this.estado.plantelesDisponibles);
            const sel = document.getElementById('coord_clave_plantel');
            const search = document.getElementById('coord_buscar_plantel');
            if (sel) {
                sel.value = cct;
                if (!sel.value) {
                    // Si no estaba en el select, agregarlo como opción seleccionada
                    const opt = document.createElement('option');
                    opt.value = cct;
                    opt.textContent = `[${cct}] Plantel Seleccionado`;
                    opt.selected = true;
                    sel.appendChild(opt);
                }
                sel.dispatchEvent(new Event('change'));
            }
            if (search) {
                search.value = cct;
            }
        },

        /**
         * Obtiene el listado oficial de coordinadores desde la API y renderiza la tabla.
         * @async
         * @function cargarListadoCoordinadores
         * @memberof window.RetoIguana.Coordinadores
         * @returns {Promise<void>}
         */
        async cargarListadoCoordinadores() {
            const tbody = document.getElementById('cuerpoTablaCoordinadores');
            if (!tbody) return;

            tbody.innerHTML = `
                <tr>
                    <td colspan="7" class="text-center py-8 text-slate-500">
                        <i class="fas fa-spinner fa-spin text-xl text-teal-600 mb-2"></i>
                        <p class="text-xs">Cargando padrón de coordinadores...</p>
                    </td>
                </tr>
            `;

            try {
                const baseUrl = window.BASE_URL || '';
                const res = await fetch(`${baseUrl}/dashboard/coordinadores/listar`, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
                const data = await res.json();

                if (!data.success || !Array.isArray(data.coordinadores) || data.coordinadores.length === 0) {
                    tbody.innerHTML = `
                        <tr>
                            <td colspan="7" class="text-center py-8 text-slate-500">
                                <i class="fas fa-user-slash text-2xl text-slate-400 mb-2"></i>
                                <h4 class="font-bold text-sm text-slate-700">Sin coordinadores registrados</h4>
                                <p class="text-xs text-slate-500">Aún no se han designado coordinadores para los planteles.</p>
                            </td>
                        </tr>
                    `;
                    const badge = document.getElementById('badgeTotalCoordinadores');
                    if (badge) badge.innerText = '0 coordinadores';
                    this.estado.listadoGlobal = [];
                    this.estado.listaFiltrada = [];
                    this.actualizarPaginacionCoordinadores();
                    return;
                }

                this.estado.listadoGlobal = data.coordinadores;
                this.estado.listaFiltrada = data.coordinadores;
                this.estado.paginaActual = 1;
                const badge = document.getElementById('badgeTotalCoordinadores');
                if (badge) badge.innerText = `${data.total} coordinadores`;
                this.actualizarPaginacionCoordinadores();
            } catch (err) {
                console.error('Error cargando coordinadores:', err);
                tbody.innerHTML = `
                    <tr>
                        <td colspan="7" class="text-center py-8 text-red-500">
                            <i class="fas fa-exclamation-triangle text-2xl mb-2"></i>
                            <p class="text-xs font-semibold">Error al conectar con el servidor.</p>
                        </td>
                    </tr>
                `;
            }
        },

        /**
         * Modifica el número de filas visibles por página (PLA-069).
         * @function cambiarFilasPorPaginaCoordinadores
         * @memberof window.RetoIguana.Coordinadores
         * @param {string|number} valor - Filas por página deseadas
         */
        cambiarFilasPorPaginaCoordinadores(valor) {
            this.estado.filasPorPagina = Math.min(30, Math.max(10, parseInt(valor, 10) || 10));
            this.estado.paginaActual = 1;
            this.actualizarPaginacionCoordinadores();
        },

        /**
         * Conmuta a una página específica dentro del data-grid.
         * @function cambiarPaginaCoordinadores
         * @memberof window.RetoIguana.Coordinadores
         * @param {number} pagina - Número de página destino
         */
        cambiarPaginaCoordinadores(pagina) {
            this.estado.paginaActual = pagina;
            this.actualizarPaginacionCoordinadores();
        },

        /**
         * Calcula y actualiza los controles numéricos y botones de paginación.
         * @function actualizarPaginacionCoordinadores
         * @memberof window.RetoIguana.Coordinadores
         */
        actualizarPaginacionCoordinadores() {
            const total = this.estado.listaFiltrada.length;
            const totalPaginas = Math.ceil(total / this.estado.filasPorPagina) || 1;

            if (this.estado.paginaActual > totalPaginas) {
                this.estado.paginaActual = totalPaginas;
            }
            if (this.estado.paginaActual < 1) {
                this.estado.paginaActual = 1;
            }

            const desde = (this.estado.paginaActual - 1) * this.estado.filasPorPagina;
            const hasta = Math.min(desde + this.estado.filasPorPagina, total);
            const items = this.estado.listaFiltrada.slice(desde, hasta);

            this.renderizarTablaCoordinadores(items);

            // Actualizar etiqueta métrica informativa
            const info = document.getElementById('infoPaginacionCoordinadores');
            if (info) {
                info.innerHTML = `Mostrando <strong>${total > 0 ? desde + 1 : 0}</strong> a <strong>${hasta}</strong> de <strong>${total}</strong> coordinadores`;
            }

            // Renderizar botones de paginación
            const controles = document.getElementById('controlesPaginacionCoordinadores');
            if (controles) {
                let html = '';
                // Botón Anterior
                html += `
                    <button
                        type="button"
                        onclick="cambiarPaginaCoordinadores(${this.estado.paginaActual - 1})"
                        class="ri-pagination-btn"
                        ${this.estado.paginaActual <= 1 ? 'disabled' : ''}
                        aria-label="Página anterior">
                        <i class="fas fa-chevron-left text-[11px]"></i>
                    </button>
                `;

                // Botón Página Actual
                html += `
                    <span class="ri-pagination-current text-xs">
                        ${this.estado.paginaActual} / ${totalPaginas}
                    </span>
                `;

                // Botón Siguiente
                html += `
                    <button
                        type="button"
                        onclick="cambiarPaginaCoordinadores(${this.estado.paginaActual + 1})"
                        class="ri-pagination-btn"
                        ${this.estado.paginaActual >= totalPaginas ? 'disabled' : ''}
                        aria-label="Página siguiente">
                        <i class="fas fa-chevron-right text-[11px]"></i>
                    </button>
                `;

                controles.innerHTML = html;
            }
        },

        /**
         * Renderiza los elementos correspondientes a la página activa en el cuerpo de la tabla.
         * @function renderizarTablaCoordinadores
         * @memberof window.RetoIguana.Coordinadores
         * @param {Array<Object>} lista - Subconjunto de coordinadores a renderizar
         */
        renderizarTablaCoordinadores(lista) {
            const tbody = document.getElementById('cuerpoTablaCoordinadores');
            if (!tbody) return;

            tbody.replaceChildren();
            if (lista.length === 0) {
                const trEmpty = document.createElement('tr');
                const tdEmpty = document.createElement('td');
                tdEmpty.colSpan = 7;
                tdEmpty.className = 'text-center py-6 text-slate-500 dark:text-slate-400';
                const pEmpty = document.createElement('p');
                pEmpty.className = 'text-xs';
                pEmpty.textContent = 'No se encontraron coordinadores para los criterios seleccionados.';
                tdEmpty.appendChild(pEmpty);
                trEmpty.appendChild(tdEmpty);
                tbody.appendChild(trEmpty);
                return;
            }

            const crearNodo = (tag, className, texto) => {
                const node = document.createElement(tag);
                if (className) node.className = className;
                if (texto !== undefined) node.textContent = texto;
                return node;
            };

            lista.forEach(c => {
                const esActivo = c.codigo_estado === 'ACT' && !c.fecha_fin;
                const tr = document.createElement('tr');

                const tdPlantel = crearNodo('td');
                tdPlantel.appendChild(crearNodo('div', 'font-semibold text-slate-800 dark:text-slate-100 text-xs', c.nombre_plantel || 'Plantel EMS'));
                tdPlantel.appendChild(crearNodo('span', 'font-mono text-[10px] text-teal-700 dark:text-teal-300 font-bold', c.clave_plantel || ''));

                const tdCoord = crearNodo('td');
                tdCoord.appendChild(crearNodo('div', 'font-bold text-slate-800 dark:text-slate-100 text-xs', c.nombre_completo || 'Coordinador Designado'));
                tdCoord.appendChild(crearNodo('span', 'font-mono text-[10px] text-slate-500 dark:text-slate-400', c.curp_coordinador || ''));

                const tdContacto = crearNodo('td');
                tdContacto.appendChild(crearNodo('div', 'text-slate-700 dark:text-slate-200 text-xs', c.correo_contacto || 'Sin correo'));
                tdContacto.appendChild(crearNodo('span', 'text-[10px] text-slate-500 dark:text-slate-400', `Tel: ${c.telefono || 'N/A'}`));

                const periodoTexto = `${c.fecha_inicio ? String(c.fecha_inicio).substring(0, 10) : '2026'}${c.fecha_fin ? ' → ' + String(c.fecha_fin).substring(0, 10) : ' (Vigente)'}`;
                const tdPeriodo = crearNodo('td', 'text-center font-mono text-[11px] text-slate-600 dark:text-slate-300', periodoTexto);

                const tdOficio = crearNodo('td', 'text-center');
                tdOficio.appendChild(crearNodo('span', 'text-[11px] font-mono text-slate-600 dark:text-slate-300', c.oficio_designacion || 'N/D'));

                const tdEstado = crearNodo('td', 'text-center');
                tdEstado.appendChild(crearNodo(
                    'span',
                    esActivo ? 'ri-badge ri-badge-accent' : 'ri-badge ri-badge-muted',
                    esActivo ? '✓ Activo' : 'Concluido'
                ));

                const tdAcciones = crearNodo('td', 'text-center');
                const bar = crearNodo('div', 'flex items-center justify-center gap-1.5');

                const btnEditar = crearNodo('button', 'ri-btn ri-btn-secondary text-xs cursor-pointer');
                btnEditar.type = 'button';
                btnEditar.title = 'Editar / Ratificar';
                btnEditar.appendChild(crearNodo('i', 'fas fa-edit'));
                btnEditar.addEventListener('click', () => {
                    if (typeof window.prepararEdicionCoordinador === 'function') {
                        window.prepararEdicionCoordinador(
                            c.clave_plantel,
                            c.curp_coordinador,
                            encodeURIComponent(c.nombre || ''),
                            encodeURIComponent(c.primer_apellido || ''),
                            encodeURIComponent(c.segundo_apellido || ''),
                            c.correo_contacto || '',
                            c.telefono || '',
                            encodeURIComponent(c.oficio_designacion || '')
                        );
                    }
                });
                bar.appendChild(btnEditar);

                if (esActivo) {
                    const btnConcluir = crearNodo('button', 'ri-btn ri-btn-gold text-xs cursor-pointer');
                    btnConcluir.type = 'button';
                    btnConcluir.title = 'Concluir Periodo';
                    btnConcluir.appendChild(crearNodo('i', 'fas fa-user-clock'));
                    btnConcluir.addEventListener('click', () => {
                        if (typeof window.concluirPeriodoCoordinador === 'function') {
                            window.concluirPeriodoCoordinador(c.clave_plantel, c.curp_coordinador);
                        }
                    });
                    bar.appendChild(btnConcluir);
                }

                tdAcciones.appendChild(bar);
                tr.append(tdPlantel, tdCoord, tdContacto, tdPeriodo, tdOficio, tdEstado, tdAcciones);
                tbody.appendChild(tr);
            });
        },

        /**
         * Filtra localmente el listado de coordinadores por nombre, CURP o plantel.
         * @function filtrarTablaCoordinadoresLocal
         * @memberof window.RetoIguana.Coordinadores
         */
        filtrarTablaCoordinadoresLocal() {
            const query = (document.getElementById('buscarCoordinadorInput')?.value || '').toLowerCase().trim();
            if (!query) {
                this.estado.listaFiltrada = this.estado.listadoGlobal;
            } else {
                this.estado.listaFiltrada = this.estado.listadoGlobal.filter(c => {
                    const nombre = (c.nombre_completo || '').toLowerCase();
                    const curp = (c.curp_coordinador || '').toLowerCase();
                    const plantel = (c.nombre_plantel || '').toLowerCase();
                    const cct = (c.clave_plantel || '').toLowerCase();
                    return nombre.includes(query) || curp.includes(query) || plantel.includes(query) || cct.includes(query);
                });
            }

            this.estado.paginaActual = 1;
            this.actualizarPaginacionCoordinadores();
        },

        /**
         * Abre el modal para designar un nuevo coordinador y limpia sus campos.
         * @function abrirModalDesignarCoordinador
         * @memberof window.RetoIguana.Coordinadores
         */
        abrirModalDesignarCoordinador() {
            const modal = document.getElementById('modalDesignarCoordinador');
            if (!modal) return;
            const form = document.getElementById('formDesignarCoordinador');
            if (form) form.reset();
            const search = document.getElementById('coord_buscar_plantel');
            if (search) search.value = '';
            this.renderizarOpcionesPlanteles(this.estado.plantelesDisponibles);
            this.desbloquearIdentidadCoordinador();
            this.estado.curpEsAlumno = false;
            this.estado.curpBloqueada = false;
            this.estado.curpConsultada = '';
            const curpEl = document.getElementById('coord_curp');
            if (curpEl) {
                curpEl.readOnly = false;
                curpEl.classList.remove('bg-slate-100', 'dark:bg-slate-800', 'cursor-not-allowed', 'opacity-80');
            }
            this.actualizarContadorCurp('');
            this.mostrarBotonCambiarPersona(false);
            window.RetoIguana?.SepomexUnificado?.limpiar('coord');
            this.actualizarBotonesPorEstadoCurp();
            this.irPasoWizardCoordinador(this.estado.esDirector ? 2 : 1, true);
            const tit = document.getElementById('tituloModalCoordinador');
            if (tit) tit.innerText = 'Designar Coordinador de Plantel EMS';
            modal.classList.remove('hidden');
        },

        /**
         * Cierra el modal de designación de coordinador.
         * @function cerrarModalDesignarCoordinador
         * @memberof window.RetoIguana.Coordinadores
         */
        cerrarModalDesignarCoordinador() {
            const modal = document.getElementById('modalDesignarCoordinador');
            if (modal) modal.classList.add('hidden');
        },

        /**
         * Cambia el paso activo del Wizard Tab del modal (4 pestañas: Plantel, Identidad, Domicilio, Contacto y Oficio).
         */
        irPasoWizardCoordinador(pasoObjetivo, forzar = false) {
            const paso = Math.min(4, Math.max(1, parseInt(pasoObjetivo, 10) || 1));
            const actual = this.estado.pasoWizard || 1;

            if (!forzar && paso > actual) {
                if (actual <= 1) {
                    const clave = (document.getElementById('coord_clave_plantel')?.value || '').trim();
                    if (!clave) {
                        window.mostrarAvisoInstitucional?.('Selecciona primero un plantel participante de la convocatoria vigente.', 'warning', 'Paso 1 Incompleto');
                        return false;
                    }
                }
                if (paso >= 3) {
                    const curp = (document.getElementById('coord_curp')?.value || '').trim().toUpperCase();
                    const validCurp = this.validarCurpRenapoLocal(curp);
                    if (!validCurp.valida) {
                        window.mostrarAvisoInstitucional?.(validCurp.mensaje, 'warning', 'Validación de CURP');
                        this.mostrarFeedbackCurp('danger', validCurp.mensaje);
                        this.mostrarBotonCambiarPersona(true);
                        this.irPasoWizardCoordinador(2, true);
                        return false;
                    }
                    if (this.estado.curpEsAlumno || this.estado.curpBloqueada) {
                        window.mostrarAvisoInstitucional?.('La CURP ingresada no es elegible para ser designada como Coordinador de Plantel. Puedes cambiar la persona o CURP en el Paso 2.', 'danger', 'CURP Bloqueada');
                        this.mostrarBotonCambiarPersona(true);
                        this.irPasoWizardCoordinador(2, true);
                        return false;
                    }
                    const nom = (document.getElementById('coord_nombre')?.value || '').trim();
                    const ape1 = (document.getElementById('coord_primer_apellido')?.value || '').trim();
                    if (nom.length < 2 || ape1.length < 2) {
                        window.mostrarAvisoInstitucional?.('Nombre(s) y Primer Apellido son obligatorios (mínimo 2 caracteres).', 'warning', 'Identidad Incompleta');
                        this.irPasoWizardCoordinador(2, true);
                        return false;
                    }
                    if (this.estado.requiereTraslado && !document.getElementById('coord_confirmar_traslado')?.checked) {
                        window.mostrarAvisoInstitucional?.('Debes confirmar el traslado desde el plantel previo antes de continuar.', 'warning', 'Confirmación Requerida');
                        this.irPasoWizardCoordinador(2, true);
                        return false;
                    }
                }
            }

            this.estado.pasoWizard = paso;
            [1, 2, 3, 4].forEach((idx) => {
                const panel = document.getElementById('coordWizardPanel' + idx);
                if (panel) panel.classList.toggle('hidden', idx !== paso);
                const tab = document.querySelector(`[data-coord-step="${idx}"]`);
                if (tab) {
                    const badge = tab.querySelector('span');
                    if (idx === paso) {
                        tab.className = 'coord-wiz-tab bs-tab bs-tab-active cursor-pointer';
                        tab.setAttribute('aria-selected', 'true');
                        if (badge) badge.className = 'w-5 h-5 rounded-full bg-teal-100 dark:bg-teal-900/60 text-teal-800 dark:text-teal-200 flex items-center justify-center text-[10px] font-bold';
                    } else {
                        tab.className = 'coord-wiz-tab bs-tab bs-tab-inactive cursor-pointer';
                        tab.setAttribute('aria-selected', 'false');
                        if (badge) badge.className = 'w-5 h-5 rounded-full bg-slate-200 dark:bg-slate-700 text-slate-600 dark:text-slate-200 flex items-center justify-center text-[10px] font-bold';
                    }
                }
            });
            return true;
        },

        /**
         * Libera los campos de identidad para alta de una nueva persona por CURP.
         */
        desbloquearIdentidadCoordinador() {
            this.estado.identidadBloqueada = false;
            this.estado.requiereTraslado = false;
            ['coord_nombre', 'coord_primer_apellido', 'coord_segundo_apellido', 'coord_correo', 'coord_telefono'].forEach((id) => {
                const el = document.getElementById(id);
                if (el) {
                    el.readOnly = false;
                    el.classList.remove('bg-slate-100', 'dark:bg-slate-800', 'cursor-not-allowed', 'opacity-80');
                }
            });
            document.getElementById('coordIdentidadLockBadge')?.classList.add('hidden');
            document.getElementById('coord_alerta_traslado')?.classList.add('hidden');
            document.getElementById('coord_curp_estado_box')?.classList.add('hidden');
            const chk = document.getElementById('coord_confirmar_traslado');
            if (chk) chk.checked = false;
        },

        /**
         * Consulta la CURP ingresada para hidratar y proteger identidad o solicitar confirmación de traslado.
         */
        async consultarCurpCoordinador() {
            const curpEl = document.getElementById('coord_curp');
            const clavePlantel = (document.getElementById('coord_clave_plantel')?.value || '').trim();
            const curp = (curpEl?.value || '').trim().toUpperCase();
            if (curpEl) {
                curpEl.value = curp;
                curpEl.readOnly = false;
                curpEl.classList.remove('bg-slate-100', 'dark:bg-slate-800', 'cursor-not-allowed', 'opacity-80');
            }
            this.actualizarContadorCurp(curp);

            const validacionLocal = this.validarCurpRenapoLocal(curp);
            if (!validacionLocal.valida) {
                this.estado.curpBloqueada = true;
                document.getElementById('coordIdentidadLockBadge')?.classList.add('hidden');
                this.mostrarFeedbackCurp('danger', validacionLocal.mensaje);
                this.mostrarBotonCambiarPersona(true);
                this.actualizarBotonesPorEstadoCurp();
                window.mostrarAvisoInstitucional?.(validacionLocal.mensaje, 'warning', 'Formato de CURP');
                return;
            }

            const baseUrl = window.BASE_URL || '';
            const btn = document.getElementById('btnConsultarCurpCoord');
            if (btn) btn.disabled = true;

            try {
                const url = `${baseUrl}/dashboard/coordinadores/consultar-curp?curp=${encodeURIComponent(curp)}&clave_plantel=${encodeURIComponent(clavePlantel)}`;
                const res = await fetch(url, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
                const data = await res.json().catch(() => null);
                if (!res.ok || !data?.success) {
                    this.estado.curpBloqueada = true;
                    document.getElementById('coordIdentidadLockBadge')?.classList.add('hidden');
                    this.mostrarFeedbackCurp('danger', data?.message || 'No fue posible validar la CURP.');
                    this.mostrarBotonCambiarPersona(true);
                    this.actualizarBotonesPorEstadoCurp();
                    window.mostrarAvisoInstitucional?.(data?.message || 'No fue posible consultar la CURP.', 'danger', 'Consulta CURP');
                    return;
                }

                this.estado.curpConsultada = curp;
                this.estado.curpEsAlumno = Boolean(data.es_alumno);
                this.estado.curpBloqueada = Boolean(data.es_alumno || data.bloqueado);
                this.desbloquearIdentidadCoordinador();

                const alertaTraslado = document.getElementById('coord_alerta_traslado');
                const detTraslado = document.getElementById('coord_traslado_detalle');

                // Bloqueo preventivo estricto si la CURP pertenece a un alumno registrado (PLA-148 / PLA-149)
                // Siempre deja la CURP editable y visible el botón "Cambiar persona / CURP" para resolver el conflicto sin fricción.
                if (data.es_alumno || data.bloqueado) {
                    if (curpEl) curpEl.readOnly = false;
                    document.getElementById('coordIdentidadLockBadge')?.classList.add('hidden');
                    ['coord_nombre', 'coord_primer_apellido', 'coord_segundo_apellido', 'coord_codigo_genero', 'coord_fecha_nacimiento'].forEach((id) => {
                        const el = document.getElementById(id);
                        if (el) el.value = '';
                    });
                    window.RetoIguana?.SepomexUnificado?.limpiar('coord');
                    const msgBloqueo = (data.mensaje_bloqueo || 'Esta CURP pertenece a un estudiante registrado y no puede ser designada como Coordinador de Plantel.') + ' Edita la CURP o pulsa «Cambiar persona / CURP» para asignar a otra persona.';
                    this.mostrarFeedbackCurp('danger', msgBloqueo);
                    this.mostrarBotonCambiarPersona(true);
                    this.actualizarBotonesPorEstadoCurp();
                    window.mostrarAvisoInstitucional?.(msgBloqueo, 'danger', 'CURP No Elegible');
                    return;
                }

                this.derivarDatosDesdeCurp(curp, false);
                this.actualizarBotonesPorEstadoCurp();
                this.mostrarBotonCambiarPersona(true);

                const aplicarReadOnly = (ids) => {
                    ids.forEach((id) => {
                        const el = document.getElementById(id);
                        if (el) {
                            el.readOnly = true;
                            el.classList.add('bg-slate-100', 'dark:bg-slate-800', 'cursor-not-allowed', 'opacity-80');
                        }
                    });
                };

                if (data.existe_persona && data.persona) {
                    const p = data.persona;
                    const setVal = (id, val) => { const el = document.getElementById(id); if (el) el.value = val ?? ''; };
                    setVal('coord_nombre', p.nombre || '');
                    setVal('coord_primer_apellido', p.primer_apellido || '');
                    setVal('coord_segundo_apellido', p.segundo_apellido || '');
                    setVal('coord_codigo_genero', p.codigo_genero || data.datos_derivados_curp?.codigo_genero || '');
                    setVal('coord_fecha_nacimiento', p.fecha_nacimiento ? String(p.fecha_nacimiento).substring(0, 10) : (data.datos_derivados_curp?.fecha_nacimiento || ''));
                    if (p.correo_electronico) setVal('coord_correo', p.correo_electronico);
                    if (p.telefono) setVal('coord_telefono', p.telefono);
                    if (p.codigo_postal || p.id_asentamiento) {
                        this.consultarCodigoPostalCoordinador(String(p.codigo_postal || ''), String(p.id_asentamiento || ''), String(p.domicilio_resumen || ''));
                    } else {
                        window.RetoIguana?.SepomexUnificado?.limpiar('coord');
                    }
                    if (p.calle) setVal('coord_calle', p.calle);
                    if (p.numero_exterior) setVal('coord_numero_exterior', p.numero_exterior);
                    if (p.numero_interior) setVal('coord_numero_interior', p.numero_interior);
                    if (data.oficio_actual) setVal('coord_oficio', data.oficio_actual);

                    this.estado.identidadBloqueada = true;
                    document.getElementById('coordIdentidadLockBadge')?.classList.remove('hidden');

                    if (data.coincide_plantel_actual) {
                        aplicarReadOnly(['coord_nombre', 'coord_primer_apellido', 'coord_segundo_apellido', 'coord_correo', 'coord_telefono']);
                        this.mostrarFeedbackCurp('teal', 'Persona encontrada y asignada actualmente al plantel seleccionado. Puedes ratificarla o pulsar «Cambiar persona / CURP» para relevar al coordinador.');
                    } else if (data.requiere_confirmacion_traslado && data.plantel_activo_actual) {
                        aplicarReadOnly(['coord_nombre', 'coord_primer_apellido', 'coord_segundo_apellido']);
                        this.estado.requiereTraslado = true;
                        if (alertaTraslado && detTraslado) {
                            const pa = data.plantel_activo_actual;
                            detTraslado.textContent = `Actualmente coordina el plantel [${pa.clave_plantel}] ${pa.nombre_plantel} desde ${pa.fecha_inicio || 'gestión vigente'}. Un coordinador solo puede estar activo en un plantel a la vez.`;
                            alertaTraslado.classList.remove('hidden');
                        }
                    } else {
                        aplicarReadOnly(['coord_nombre', 'coord_primer_apellido', 'coord_segundo_apellido']);
                        this.mostrarFeedbackCurp('info', 'CURP localizada en el padrón oficial. Su nombre completo se hidrató y protegió para preservar su identidad; puedes cambiar la CURP si deseas asignar a otra persona.');
                    }
                } else {
                    this.derivarDatosDesdeCurp(curp, true);
                    this.mostrarFeedbackCurp('success', 'CURP válida y disponible para nuevo registro institucional. Género y fecha de nacimiento precargados automáticamente.');
                }
            } catch (err) {
                console.error('Error consultando CURP:', err);
            } finally {
                if (btn) btn.disabled = false;
            }
        },

        /**
         * Prepara el modal con los datos existentes de un coordinador para ratificación, actualización o relevo de persona/CURP.
         */
        prepararEdicionCoordinador(clave, curp, nom, ape1, ape2, correo, tel, ofi) {
            this.abrirModalDesignarCoordinador();
            const tit = document.getElementById('tituloModalCoordinador');
            if (tit) tit.innerText = 'Consultar / Ratificar o Relevar Coordinador';

            const setVal = (id, val) => {
                const el = document.getElementById(id);
                if (el) el.value = val;
            };

            const curpLimpia = String(curp || '').trim().toUpperCase();
            setVal('coord_clave_plantel', clave);
            setVal('coord_curp', curpLimpia);
            const curpEl = document.getElementById('coord_curp');
            if (curpEl) {
                // PLA-149: permitir siempre editar o sustituir la CURP/persona del coordinador
                curpEl.readOnly = false;
                curpEl.classList.remove('bg-slate-100', 'dark:bg-slate-800', 'cursor-not-allowed', 'opacity-80');
            }
            this.actualizarContadorCurp(curpLimpia);
            this.mostrarBotonCambiarPersona(true);
            setVal('coord_nombre', decodeURIComponent(nom));
            setVal('coord_primer_apellido', decodeURIComponent(ape1));
            setVal('coord_segundo_apellido', decodeURIComponent(ape2));
            setVal('coord_correo', correo);
            setVal('coord_telefono', tel);
            setVal('coord_oficio', decodeURIComponent(ofi));
            this.irPasoWizardCoordinador(2, true);
            this.consultarCurpCoordinador();
        },

        /**
         * Envía la solicitud asíncrona para guardar o ratificar la designación del coordinador.
         */
        async guardarDesignacionCoordinador(event) {
            event.preventDefault();
            const getVal = (id) => (document.getElementById(id)?.value || '').trim();
            const tel = getVal('coord_telefono');
            if (tel && !/^[0-9]{10}$/.test(tel)) {
                window.mostrarAvisoInstitucional?.('El teléfono de contacto debe tener exactamente 10 dígitos numéricos.', 'warning', 'Validación de Teléfono');
                this.irPasoWizardCoordinador(4, true);
                return;
            }

            if (this.estado.curpEsAlumno || this.estado.curpBloqueada) {
                window.mostrarAvisoInstitucional?.('Esta CURP no es elegible para Coordinador. Edita la CURP o pulsa «Cambiar persona / CURP» en el Paso 2.', 'danger', 'CURP Bloqueada');
                this.mostrarBotonCambiarPersona(true);
                this.irPasoWizardCoordinador(2, true);
                return;
            }

            if (this.estado.requiereTraslado && !document.getElementById('coord_confirmar_traslado')?.checked) {
                window.mostrarAvisoInstitucional?.('Confirma el traslado del coordinador desde el plantel anterior en el Paso 2.', 'warning', 'Confirmación Requerida');
                this.irPasoWizardCoordinador(2, true);
                return;
            }

            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const btn = document.getElementById('btnGuardarCoordinador');
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Guardando...';
            }

            const payload = {
                clave_plantel: getVal('coord_clave_plantel'),
                curp: getVal('coord_curp').toUpperCase(),
                nombre: getVal('coord_nombre'),
                primer_apellido: getVal('coord_primer_apellido'),
                segundo_apellido: getVal('coord_segundo_apellido'),
                codigo_genero: getVal('coord_codigo_genero') || null,
                fecha_nacimiento: getVal('coord_fecha_nacimiento') || null,
                codigo_postal: getVal('coord_codigo_postal') || null,
                id_asentamiento: getVal('coord_id_asentamiento') || null,
                calle: getVal('coord_calle') || null,
                numero_exterior: getVal('coord_numero_exterior') || null,
                numero_interior: getVal('coord_numero_interior') || null,
                correo_acceso: getVal('coord_correo'),
                telefono: tel,
                oficio_designacion: getVal('coord_oficio'),
                fecha_inicio: getVal('coord_fecha_inicio'),
                confirmar_traslado: Boolean(document.getElementById('coord_confirmar_traslado')?.checked),
            };

            try {
                const baseUrl = window.BASE_URL || '';
                const res = await fetch(`${baseUrl}/dashboard/coordinadores/designar`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': token,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(payload)
                });

                const data = await res.json().catch(() => null);

                if (res.ok && data?.success) {
                    if (window.mostrarAvisoInstitucional) {
                        window.mostrarAvisoInstitucional(data.message, 'success', 'Designación Exitosa');
                    }
                    this.cerrarModalDesignarCoordinador();
                    this.cargarListadoCoordinadores();
                } else if (res.status === 409 && data?.code === 'TRASLADO_REQUERIDO') {
                    this.estado.requiereTraslado = true;
                    const alerta = document.getElementById('coord_alerta_traslado');
                    const det = document.getElementById('coord_traslado_detalle');
                    if (alerta && det) {
                        det.textContent = data.message;
                        alerta.classList.remove('hidden');
                    }
                    this.irPasoWizardCoordinador(2, true);
                    window.mostrarAvisoInstitucional?.(data.message, 'warning', 'Confirmación de Traslado Requerida');
                } else {
                    const msg = data?.message || (data?.errors ? Object.values(data.errors).flat().join('<br>') : 'Error al designar coordinador.');
                    if (window.mostrarAvisoInstitucional) {
                        window.mostrarAvisoInstitucional(msg, 'danger', 'Validación de Registro');
                    }
                }
            } catch (err) {
                console.error('Error al guardar designación:', err);
                if (window.mostrarAvisoInstitucional) {
                    window.mostrarAvisoInstitucional(err.message || 'Error de conexión.', 'danger', 'Error de Red');
                }
            } finally {
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fas fa-check-circle mr-1"></i> Guardar y Acreditar Coordinador';
                }
            }
        },

        /**
         * Concluye formalmente el periodo de coordinación de un docente en un plantel.
         * @async
         * @function concluirPeriodoCoordinador
         * @memberof window.RetoIguana.Coordinadores
         * @param {string} clave - Clave CCT del plantel
         * @param {string} curp - CURP del coordinador
         * @returns {Promise<void>}
         */
        async concluirPeriodoCoordinador(clave, curp) {
            const confirmado = await window.appConfirm(
                `¿Desea concluir formalmente el periodo de coordinación de ${curp} en el plantel ${clave}?`,
                'Concluir Periodo de Coordinador'
            );
            if (!confirmado) {
                return;
            }

            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

            try {
                const baseUrl = window.BASE_URL || '';
                const res = await fetch(`${baseUrl}/dashboard/coordinadores/${encodeURIComponent(clave)}/${encodeURIComponent(curp)}/concluir`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': token,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                });

                const data = await res.json().catch(() => null);

                if (res.ok && data?.success) {
                    if (window.mostrarAvisoInstitucional) {
                        window.mostrarAvisoInstitucional(data.message, 'success', 'Periodo Concluido');
                    }
                    this.cargarListadoCoordinadores();
                } else {
                    if (window.mostrarAvisoInstitucional) {
                        window.mostrarAvisoInstitucional(data?.message || 'Error al concluir periodo.', 'danger', 'Aviso Institucional');
                    }
                }
            } catch (err) {
                console.error('Error al concluir periodo:', err);
                if (window.mostrarAvisoInstitucional) {
                    window.mostrarAvisoInstitucional(err.message || 'Error de red.', 'danger', 'Error de Red');
                }
            }
        }
    };

    // Publicar en espacio de nombres institucional
    window.RetoIguana.Coordinadores = Coordinadores;

    // Aliases globales en window para garantizar retrocompatibilidad total sin colapsos
    window.cargarListadoCoordinadores = Coordinadores.cargarListadoCoordinadores.bind(Coordinadores);
    window.cargarPlantelesParaSelectCoordinador = Coordinadores.cargarPlantelesParaSelectCoordinador.bind(Coordinadores);
    window.cambiarFilasPorPaginaCoordinadores = Coordinadores.cambiarFilasPorPaginaCoordinadores.bind(Coordinadores);
    window.cambiarPaginaCoordinadores = Coordinadores.cambiarPaginaCoordinadores.bind(Coordinadores);
    window.actualizarPaginacionCoordinadores = Coordinadores.actualizarPaginacionCoordinadores.bind(Coordinadores);
    window.renderizarTablaCoordinadores = Coordinadores.renderizarTablaCoordinadores.bind(Coordinadores);
    window.filtrarTablaCoordinadoresLocal = Coordinadores.filtrarTablaCoordinadoresLocal.bind(Coordinadores);
    window.abrirModalDesignarCoordinador = Coordinadores.abrirModalDesignarCoordinador.bind(Coordinadores);
    window.cerrarModalDesignarCoordinador = Coordinadores.cerrarModalDesignarCoordinador.bind(Coordinadores);
    window.prepararEdicionCoordinador = Coordinadores.prepararEdicionCoordinador.bind(Coordinadores);
    window.guardarDesignacionCoordinador = Coordinadores.guardarDesignacionCoordinador.bind(Coordinadores);
    window.concluirPeriodoCoordinador = Coordinadores.concluirPeriodoCoordinador.bind(Coordinadores);
    window.filtrarPlantelesSelect = Coordinadores.filtrarPlantelesSelect.bind(Coordinadores);
    window.seleccionarPlantelRapido = Coordinadores.seleccionarPlantelRapido.bind(Coordinadores);
    window.irPasoWizardCoordinador = Coordinadores.irPasoWizardCoordinador.bind(Coordinadores);
    window.consultarCurpCoordinador = Coordinadores.consultarCurpCoordinador.bind(Coordinadores);
    window.habilitarCambioPersonaCoordinador = Coordinadores.habilitarCambioPersonaCoordinador.bind(Coordinadores);

    // Auto-inicialización inmediata si el elemento contenedor ya está montado
    if (document.readyState === 'complete' || document.readyState === 'interactive') {
        setTimeout(() => {
            if (document.getElementById('contenedorCoordinadores') || document.querySelector('.seccion-coordinadores')) {
                Coordinadores.inicializar();
            }
        }, 50);
    } else {
        document.addEventListener('DOMContentLoaded', () => {
            if (document.getElementById('contenedorCoordinadores') || document.querySelector('.seccion-coordinadores')) {
                Coordinadores.inicializar();
            }
        });
    }

})(window, document);
