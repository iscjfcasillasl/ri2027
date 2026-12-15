/**
 * =============================================================================
 * Plataforma Reto Iguana ITNN - Módulo Banco de Reactivos (Req #11 · PLA-152)
 * Archivo: public/js/modulos/banco-reactivos.js
 * =============================================================================
 * Gestión por eje temático, elaboración multimedia, tablas, KaTeX,
 * bloqueo inmutable de reactivos APRO, transición controlada y vista previa de examen.
 * 100% CSP-safe (sin inline onclick/oninput, sin .innerHTML con datos de usuario).
 * =============================================================================
 */

(function (window, document) {
    'use strict';

    window.RetoIguana = window.RetoIguana || {};

    const TAGS_SEGUROS = new Set([
        'B', 'STRONG', 'I', 'EM', 'U', 'S', 'SUB', 'SUP',
        'BR', 'P', 'UL', 'OL', 'LI', 'SPAN', 'CODE', 'PRE', 'BLOCKQUOTE', 'IMG',
        'TABLE', 'THEAD', 'TBODY', 'TR', 'TH', 'TD'
    ]);

    function el(tag, className, text) {
        const node = document.createElement(tag);
        if (className) node.className = className;
        if (text !== undefined && text !== null) node.textContent = String(text);
        return node;
    }

    const BancoReactivos = {
        estado: {
            seccionActiva: 'stem',
            filtroActivo: '',
            terminoBusqueda: '',
            soloAsignados: false,
            puedeDistribuir: false,
            puedeFiltrarAsignados: false,
            reactivos: [],
            reactivosFiltrados: [],
            resumenEjes: [],
            rolActual: '',
            porPagina: 10,
            paginaActual: 1,
            pasoWizard: 1,
            reactivoEnEdicion: null,
            opcionesModal: [],
            insertarMarkdownEnTexto: false,
            abortController: null,
            catalogos: {
                asignaturas: [],
                ejes: [],
                areasPsi: [],
                tiposPsi: [],
                tiposPregunta: []
            }
        },

        inicializar(seccionInicial = 'stem') {
            const root = document.getElementById('contenedorBancoReactivos');
            if (!root) return;

            if (root.dataset.riBancoBound !== '1') {
                root.dataset.riBancoBound = '1';
                this.vincularEventosContenedor(root);
            } else if (this.estado.reactivos.length > 0 || this.estado.abortController) {
                return;
            }

            this.estado.seccionActiva = seccionInicial;
            this.renderizarFiltrosSubcategoria();
            this.renderizarBarraEjes();
            this.cargarReactivosBanco(this.estado.seccionActiva);
        },

        vincularEventosContenedor(root) {
            if (!root) return;

            root.addEventListener('click', (ev) => {
                const target = ev.target.closest('[data-accion], [data-ri-filtro-cat], [data-ri-pagina-reactivos]');
                if (!target || !root.contains(target)) return;

                if (target.hasAttribute('data-ri-filtro-cat')) {
                    this.aplicarFiltroCategoria(target.dataset.riFiltroCat || '');
                    return;
                }
                if (target.hasAttribute('data-ri-pagina-reactivos') && !target.disabled) {
                    const num = parseInt(target.dataset.riPaginaReactivos || '1', 10);
                    if (!Number.isNaN(num)) this.irAPaginaReactivos(num);
                    return;
                }

                const accion = target.dataset.accion;
                if (!accion) return;

                if (accion === 'nuevo-reactivo') return this.abrirModalNuevoReactivo();
                if (accion === 'crear-en-eje') return this.abrirModalNuevoReactivo(this.estado.filtroActivo || '');
                if (accion === 'recargar-banco') return this.recargarBancoReactivos();
                if (accion === 'cambiar-seccion') return this.cambiarSeccionBanco(target.dataset.seccion || 'stem');
                if (accion === 'seleccionar-eje-card') return this.aplicarFiltroCategoria(target.dataset.eje || '');
                if (accion === 'distribuir-equitativamente') return this.distribuirEquitativamente();
                if (accion === 'ver-resumen-distribucion') return this.cargarResumenDistribucion(true);
                if (accion === 'toggle-solo-asignados') return this.toggleSoloAsignados();
                if (accion === 'cerrar-modal-edicion') return this.cerrarModalEdicionReactivo();
                if (accion === 'tab-wizard') return this.cambiarPasoWizardReactivo(Number(target.dataset.paso || 1));
                if (accion === 'wizard-nav') {
                    const dir = Number(target.dataset.dir || 1);
                    return this.cambiarPasoWizardReactivo(Math.min(3, Math.max(1, this.estado.pasoWizard + dir)));
                }
                if (accion === 'toggle-previa-inline') return this.conmutarVistaPreviaMathJax();
                if (accion === 'fmt-plan') {
                    return this.insertarEnPlanteamiento(target.dataset.antes || '', target.dataset.despues || '', target.dataset.defecto || '');
                }
                if (accion === 'insertar-tabla') return this.insertarTablaHtml();
                if (accion === 'subir-img-plan') {
                    return this.dispararSelectorImagenPregunta(target.dataset.enTexto === '1');
                }
                if (accion === 'limpiar-img-plan') return this.limpiarImagenModal();
                if (accion === 'nueva-respuesta') return this.abrirModalCapturarRespuesta(-1);
                if (accion === 'editar-respuesta') return this.abrirModalCapturarRespuesta(Number(target.dataset.idx ?? -1));
                if (accion === 'eliminar-respuesta') return this.eliminarRespuestaGrid(Number(target.dataset.idx ?? -1));
                if (accion === 'cerrar-modal-respuesta') return this.cerrarModalCapturarRespuesta();
                if (accion === 'fmt-resp') {
                    return this.aplicarFormatoModalRespuesta(target.dataset.antes || '', target.dataset.despues || '', target.dataset.defecto || '');
                }
                if (accion === 'subir-img-resp') return document.getElementById('respModalFileInput')?.click();
                if (accion === 'limpiar-img-resp') return this.limpiarImagenModalRespuesta();
                if (accion === 'guardar-respuesta-modal') return this.guardarRespuestaDesdeModal();
                if (accion === 'editar-reactivo') return this.abrirModalEdicionReactivo(target.dataset.clave || '');
                if (accion === 'vista-previa-reactivo') return this.abrirVistaPreviaReactivo(target.dataset.clave || '');
                if (accion === 'cerrar-vista-previa') return this.cerrarVistaPreviaReactivo();
                if (accion === 'conmutar-estado') return this.conmutarEstadoReactivo(target.dataset.clave || '', target.dataset.seccion || 'stem');
                if (accion === 'transicionar-estado') {
                    return this.transicionarEstadoReactivo(target.dataset.clave || '', target.dataset.estado || '');
                }
            });

            document.getElementById('inputBusquedaReactivo')?.addEventListener('input', () => this.filtrarReactivosLocalmente());
            document.getElementById('perPageReactivos')?.addEventListener('change', (e) => this.cambiarFilasPorPaginaReactivos(e.target.value));
            document.getElementById('selectSeccionReactivo')?.addEventListener('change', (e) => this.cambiarTipoSeccionModal(e.target.value));
            document.getElementById('editTipoPregunta')?.addEventListener('change', (e) => this.conmutarTipoPreguntaModal(e.target.value));
            document.getElementById('editRequiereEvidencia')?.addEventListener('change', (e) => this.conmutarEvidenciaImagenModal(e.target.checked));
            document.getElementById('editPlanteamiento')?.addEventListener('input', () => this.actualizarPreviaEnTiempoReal());
            document.getElementById('editRutaImagen')?.addEventListener('input', (e) => this.actualizarPreviewImagenModal(e.target.value));
            document.getElementById('inputFileImagenPregunta')?.addEventListener('change', (e) => this.subirArchivoImagenPregunta(e.target));
            document.getElementById('formEdicionReactivo')?.addEventListener('submit', (e) => this.guardarEdicionReactivo(e));

            document.getElementById('respModalTexto')?.addEventListener('input', () => this.actualizarPreviaModalRespuesta());
            document.getElementById('respModalRutaImg')?.addEventListener('input', (e) => this.actualizarPreviewImgModalRespuesta(e.target.value));
            document.getElementById('respModalFileInput')?.addEventListener('change', (e) => this.subirImagenModalRespuesta(e.target));
        },

        cambiarSeccionBanco(seccion) {
            this.estado.seccionActiva = seccion;
            this.estado.filtroActivo = '';
            this.estado.terminoBusqueda = '';
            this.estado.soloAsignados = false;

            const inputBusqueda = document.getElementById('inputBusquedaReactivo');
            if (inputBusqueda) inputBusqueda.value = '';

            const tabStem = document.getElementById('tabStem');
            const tabPsi = document.getElementById('tabPsicometrico');
            const btnEje = document.getElementById('btnCrearEnEjeSeleccionado');
            const barraEjes = document.getElementById('barraEjesConteoBanco');
            const panelDist = document.getElementById('panelDistribucionEquitativa');
            const btnAsig = document.getElementById('btnSoloAsignadosBanco');

            if (tabStem && tabPsi) {
                const activoCls = 'flex-1 min-w-[180px] py-2.5 px-4 rounded-xl font-bold text-xs uppercase tracking-wider flex items-center justify-center gap-2 transition cursor-pointer bg-[var(--ri-accent)] text-white shadow-xs';
                const idleCls = 'flex-1 min-w-[180px] py-2.5 px-4 rounded-xl font-bold text-xs uppercase tracking-wider flex items-center justify-center gap-2 transition cursor-pointer bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-200 dark:hover:bg-slate-700';
                tabStem.className = seccion === 'stem' ? activoCls : idleCls;
                tabPsi.className = seccion === 'psicometrico' ? activoCls : idleCls;
            }

            if (btnEje) btnEje.classList.toggle('hidden', seccion !== 'stem');
            if (barraEjes) barraEjes.classList.toggle('hidden', seccion !== 'stem');
            if (panelDist) panelDist.classList.toggle('hidden', seccion !== 'stem' || !this.estado.puedeDistribuir);
            if (btnAsig) btnAsig.classList.toggle('hidden', seccion !== 'stem' || !this.estado.puedeFiltrarAsignados);

            this.renderizarFiltrosSubcategoria();
            this.cargarReactivosBanco(seccion);
        },

        nombreCortoEje(codigo, nombreCompleto) {
            const cod = String(codigo || '').toUpperCase().trim();
            const mapa = {
                BIO: 'Biología',
                BIOLOGIA: 'Biología',
                MATEMATICAS: 'Matemáticas',
                ADM: 'Economía y Admin.',
                FIS: 'Física',
                FISICA: 'Física',
                MAT: 'Matemáticas',
                QUI: 'Química',
                QUIMICA: 'Química',
                IQ_LOGICO: 'Razonamiento',
                VOCACIONAL_RIASEC: 'Vocacional'
            };
            if (mapa[cod]) return mapa[cod];
            const txt = String(nombreCompleto || cod);
            return txt.length > 22 ? txt.slice(0, 20) + '…' : txt;
        },

        renderizarBarraEjes() {
            const barra = document.getElementById('barraEjesConteoBanco');
            if (!barra) return;

            if (this.estado.seccionActiva !== 'stem') {
                barra.classList.add('hidden');
                barra.replaceChildren();
                return;
            }
            barra.classList.remove('hidden');

            const resumen = Array.isArray(this.estado.resumenEjes) && this.estado.resumenEjes.length > 0
                ? this.estado.resumenEjes
                : (this.estado.catalogos.ejes || []).map((e) => ({
                    codigo_eje: e.codigo_eje,
                    nombre: e.nombre,
                    borr: 0,
                    revi: 0,
                    apro: 0,
                    total: 0
                }));

            const frag = document.createDocumentFragment();
            resumen.forEach((eje) => {
                const cod = String(eje.codigo_eje || '').toUpperCase();
                const activo = this.estado.filtroActivo === cod;
                const card = document.createElement('button');
                card.type = 'button';
                card.dataset.accion = 'seleccionar-eje-card';
                card.dataset.eje = activo ? '' : cod;
                card.className = `text-left p-3 rounded-xl border transition cursor-pointer ${
                    activo
                        ? 'border-teal-600 bg-teal-50/70 dark:bg-teal-950/40 shadow-xs'
                        : 'border-slate-200 dark:border-slate-700 bg-[var(--ri-card-bg)] hover:border-teal-400'
                }`;

                const top = el('div', 'flex items-center justify-between gap-2 mb-1.5');
                top.append(
                    el('span', 'text-xs font-black text-slate-800 dark:text-white truncate', this.nombreCortoEje(cod, eje.nombre)),
                    el('span', 'text-[10px] font-bold px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300', `${eje.total || 0} total`)
                );

                const conts = el('div', 'flex items-center gap-1.5 flex-wrap text-[10px] font-bold');
                conts.append(
                    el('span', 'px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300', `${eje.borr || 0} redacción`),
                    el('span', 'px-1.5 py-0.5 rounded bg-amber-100 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300', `${eje.revi || 0} revisión`),
                    el('span', 'px-1.5 py-0.5 rounded bg-emerald-100 dark:bg-emerald-950/60 text-emerald-800 dark:text-emerald-300', `${eje.apro || 0} aprobados`)
                );

                card.append(top, conts);
                frag.appendChild(card);
            });

            barra.replaceChildren(frag);

            const txtCrearEje = document.getElementById('txtCrearEnEjeSeleccionado');
            if (txtCrearEje) {
                if (this.estado.filtroActivo) {
                    const found = resumen.find((item) => String(item.codigo_eje).toUpperCase() === this.estado.filtroActivo);
                    const corto = this.nombreCortoEje(this.estado.filtroActivo, found?.nombre || this.estado.filtroActivo);
                    txtCrearEje.textContent = `+ Crear Reactivo en ${corto}`;
                } else {
                    txtCrearEje.textContent = '+ Crear Reactivo en Eje Seleccionado';
                }
            }
        },

        renderizarFiltrosSubcategoria() {
            const contenedor = document.getElementById('contenedorFiltrosSubcategoria');
            if (!contenedor) return;

            const baseCls = 'btn-subfiltro px-3 py-1.5 rounded-xl text-xs font-bold uppercase tracking-wider transition cursor-pointer';
            const inactivoCls = 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-200 dark:hover:bg-slate-700';

            const frag = document.createDocumentFragment();
            const crearBtn = (valor, etiqueta, titulo, activoCls = 'bg-teal-600 text-white shadow-xs') => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.dataset.riFiltroCat = valor;
                if (titulo) btn.title = titulo;
                const esActivo = this.estado.filtroActivo === valor;
                btn.className = `${baseCls} ${esActivo ? activoCls : inactivoCls}`;
                btn.textContent = etiqueta;
                return btn;
            };

            frag.appendChild(crearBtn('', 'Todos', 'Mostrar todos'));

            if (this.estado.seccionActiva === 'stem') {
                const ejes = this.estado.catalogos.ejes.length > 0
                    ? this.estado.catalogos.ejes
                    : [
                        { codigo_eje: 'MAT', nombre: 'Matemáticas' },
                        { codigo_eje: 'FIS', nombre: 'Física' },
                        { codigo_eje: 'QUI', nombre: 'Química' },
                        { codigo_eje: 'BIO', nombre: 'Biología' },
                        { codigo_eje: 'ADM', nombre: 'Economía y Admin.' }
                    ];
                ejes.forEach((e) => {
                    frag.appendChild(crearBtn(e.codigo_eje, this.nombreCortoEje(e.codigo_eje, e.nombre), e.nombre));
                });
            } else {
                frag.appendChild(crearBtn('IQ_LOGICO', 'Razonamiento', 'Razonamiento Lógico', 'bg-amber-600 text-white shadow-xs'));
                frag.appendChild(crearBtn('VOCACIONAL_RIASEC', 'Vocacional', 'Exploración Vocacional', 'bg-purple-600 text-white shadow-xs'));
            }

            contenedor.replaceChildren(frag);
        },

        aplicarFiltroCategoria(filtro) {
            this.estado.filtroActivo = filtro;
            this.renderizarFiltrosSubcategoria();
            this.renderizarBarraEjes();
            this.cargarReactivosBanco(this.estado.seccionActiva);
        },

        recargarBancoReactivos() {
            const icono = document.getElementById('iconoRecargaBanco');
            if (icono) icono.classList.add('fa-spin');
            this.cargarReactivosBanco(this.estado.seccionActiva, () => {
                if (icono) icono.classList.remove('fa-spin');
            });
        },

        cargarReactivosBanco(seccion, callback = null) {
            const loader = document.getElementById('cargandoReactivos');
            const tabla = document.getElementById('tablaReactivosWrapper');
            const sinMsg = document.getElementById('sinReactivosMsg');

            if (loader) loader.classList.remove('hidden');
            if (tabla) tabla.classList.add('hidden');
            if (sinMsg) sinMsg.classList.add('hidden');

            if (this.estado.abortController) {
                try {
                    this.estado.abortController.abort();
                } catch (_e) {
                    // noop
                }
            }
            const controller = typeof AbortController === 'function' ? new AbortController() : null;
            this.estado.abortController = controller;

            const params = new URLSearchParams({
                seccion: seccion,
                filtro: this.estado.filtroActivo,
            });
            if (seccion === 'stem' && this.estado.soloAsignados) {
                params.set('solo_asignados', '1');
            }

            const baseUrl = window.BASE_URL || '';
            fetch(`${baseUrl}/dashboard/banco-reactivos/listar?${params.toString()}`, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                signal: controller ? controller.signal : undefined
            })
                .then(async (res) => {
                    const data = await res.json().catch(() => null);
                    if (!res.ok || !data) {
                        throw new Error((data && data.message) ? data.message : `HTTP ${res.status}`);
                    }
                    return data;
                })
                .then((data) => {
                    if (data.success) {
                        this.estado.reactivos = data.reactivos || [];
                        if (data.asignaturas) this.estado.catalogos.asignaturas = data.asignaturas;
                        if (data.ejes) this.estado.catalogos.ejes = data.ejes;
                        if (data.areas_psi) this.estado.catalogos.areasPsi = data.areas_psi;
                        if (data.tipos_psi) this.estado.catalogos.tiposPsi = data.tipos_psi;
                        if (data.tipos_pregunta) this.estado.catalogos.tiposPregunta = data.tipos_pregunta;
                        if (data.resumen_ejes) this.estado.resumenEjes = data.resumen_ejes;
                        if (data.rol_actual) this.estado.rolActual = data.rol_actual;
                        if (typeof data.puede_distribuir === 'boolean') {
                            this.estado.puedeDistribuir = data.puede_distribuir;
                        }
                        if (typeof data.puede_filtrar_asignados === 'boolean') {
                            this.estado.puedeFiltrarAsignados = data.puede_filtrar_asignados;
                        }

                        this.actualizarControlesDistribucion();
                        this.renderizarFiltrosSubcategoria();
                        this.renderizarBarraEjes();
                        this.hidratarSelectoresCatalogoModal();

                        if (window.bancoState) {
                            window.bancoState.reactivos = this.estado.reactivos;
                        }

                        const badge = document.getElementById(seccion === 'stem' ? 'contadorBadgeStem' : 'contadorBadgePsi');
                        if (badge) badge.textContent = String(data.total ?? 0);

                        this.renderizarTablaReactivos(this.estado.reactivos);
                    } else {
                        this.notificar(data.message || 'Error al cargar reactivos.', 'warning', 'Aviso');
                    }
                })
                .catch((err) => {
                    if (err && err.name === 'AbortError') return;
                    console.error('Error al consultar banco de reactivos:', err);
                    this.renderizarTablaReactivos([]);
                    this.notificar(err?.message && !String(err.message).startsWith('HTTP ')
                        ? err.message
                        : 'No fue posible contactar al servidor para consultar el banco de reactivos.', 'error', 'Error de Conexión');
                })
                .finally(() => {
                    if (this.estado.abortController === controller) {
                        this.estado.abortController = null;
                    }
                    if (loader) loader.classList.add('hidden');
                    if (callback) callback();
                });
        },

        hidratarSelectoresCatalogoModal() {
            const selAsig = document.getElementById('selectAsignaturaStem');
            if (selAsig && this.estado.catalogos.asignaturas.length > 0) {
                const actual = selAsig.value;
                const frag = document.createDocumentFragment();
                this.estado.catalogos.asignaturas.forEach((a) => {
                    const opt = document.createElement('option');
                    opt.value = a.codigo_asignatura;
                    opt.dataset.eje = a.codigo_eje;
                    opt.textContent = `${a.nombre} · ${this.nombreCortoEje(a.codigo_eje, a.nombre)}`;
                    frag.appendChild(opt);
                });
                selAsig.replaceChildren(frag);
                if (actual && Array.from(selAsig.options).some((o) => o.value === actual)) {
                    selAsig.value = actual;
                }
            }

            const selArea = document.getElementById('selectAreaPsi');
            if (selArea && this.estado.catalogos.areasPsi.length > 0) {
                const frag = document.createDocumentFragment();
                const defOpt = document.createElement('option');
                defOpt.value = '';
                defOpt.textContent = 'N/A (Razonamiento Lógico)';
                frag.appendChild(defOpt);
                this.estado.catalogos.areasPsi.forEach((ar) => {
                    const opt = document.createElement('option');
                    opt.value = ar.codigo_area;
                    opt.textContent = ar.nombre;
                    frag.appendChild(opt);
                });
                selArea.replaceChildren(frag);
            }

            const selTipoPregunta = document.getElementById('editTipoPregunta');
            if (selTipoPregunta && this.estado.catalogos.tiposPregunta.length > 0) {
                const actual = selTipoPregunta.value;
                const frag = document.createDocumentFragment();
                this.estado.catalogos.tiposPregunta.forEach((tp) => {
                    const opt = document.createElement('option');
                    opt.value = tp.codigo_tipo;
                    opt.textContent = tp.nombre;
                    frag.appendChild(opt);
                });
                selTipoPregunta.replaceChildren(frag);
                if (actual) selTipoPregunta.value = actual;
            }
        },

        clonarNodoSeguro(nodo, docDestino) {
            if (nodo.nodeType === Node.TEXT_NODE) {
                return docDestino.createTextNode(nodo.textContent || '');
            }
            if (nodo.nodeType !== Node.ELEMENT_NODE) {
                return null;
            }
            const tag = nodo.tagName.toUpperCase();
            if (!TAGS_SEGUROS.has(tag)) {
                const frag = docDestino.createDocumentFragment();
                Array.from(nodo.childNodes).forEach((hijo) => {
                    const limpio = this.clonarNodoSeguro(hijo, docDestino);
                    if (limpio) frag.appendChild(limpio);
                });
                return frag;
            }
            const nodoEl = docDestino.createElement(tag.toLowerCase());
            if (tag === 'IMG') {
                const src = this.resolverUrlImagen(nodo.getAttribute('src') || '');
                if (!src) return null;
                nodoEl.setAttribute('src', src);
                nodoEl.setAttribute('alt', (nodo.getAttribute('alt') || 'Imagen').slice(0, 120));
                nodoEl.className = 'max-h-40 rounded-lg my-1 inline-block object-contain';
                return nodoEl;
            }
            if (tag === 'TABLE') {
                nodoEl.className = 'w-full border-collapse border border-slate-300 dark:border-slate-700 my-2 text-xs';
            } else if (tag === 'TH') {
                nodoEl.className = 'border border-slate-300 dark:border-slate-700 bg-slate-100 dark:bg-slate-800 px-2.5 py-1.5 text-left font-bold';
            } else if (tag === 'TD') {
                nodoEl.className = 'border border-slate-300 dark:border-slate-700 px-2.5 py-1.5';
            }
            Array.from(nodo.childNodes).forEach((hijo) => {
                const limpio = this.clonarNodoSeguro(hijo, docDestino);
                if (limpio) nodoEl.appendChild(limpio);
            });
            return nodoEl;
        },

        renderizarContenidoEnriquecidoSeguro(contenedor, raw) {
            if (!contenedor) return;
            let s = String(raw ?? '');
            if (!/<[a-z][\s\S]*>/i.test(s)) {
                s = s.replace(/\n/g, '<br>');
            }
            s = s.replace(/!\[([^\]]*)\]\(([^)]+)\)/g, (_m, alt, u) => {
                const src = this.resolverUrlImagen(u);
                if (!src) return '';
                const altSafe = String(alt || '').replace(/"/g, '&quot;');
                return `<img src="${src}" alt="${altSafe}">`;
            });

            const parser = new DOMParser();
            const parsed = parser.parseFromString(s, 'text/html');
            const frag = document.createDocumentFragment();
            Array.from(parsed.body.childNodes).forEach((nodo) => {
                const limpio = this.clonarNodoSeguro(nodo, document);
                if (limpio) frag.appendChild(limpio);
            });
            contenedor.replaceChildren(frag);

            if (window.RetoIguana?.RiRichEditor?.renderizarFormulas) {
                window.RetoIguana.RiRichEditor.renderizarFormulas(contenedor);
            } else {
                this.aplicarKaTeX(contenedor);
            }
        },

        aplicarKaTeX(contenedor) {
            if (!contenedor) return;
            const texto = contenedor.textContent || '';
            if (!texto.includes('$') && !texto.includes('\\(') && !texto.includes('\\[')) return;
            const render = () => {
                if (typeof window.renderMathInElement === 'function') {
                    window.renderMathInElement(contenedor, {
                        delimiters: [
                            { left: '$$', right: '$$', display: true },
                            { left: '$', right: '$', display: false },
                            { left: '\\(', right: '\\)', display: false },
                            { left: '\\[', right: '\\]', display: true }
                        ],
                        throwOnError: false
                    });
                }
            };
            if (window.RetoIguana?.DashboardShell?.cargarKaTeX) {
                window.RetoIguana.DashboardShell.cargarKaTeX().then(render).catch(render);
            } else {
                render();
            }
        },

        crearBadgeEstadoEditorial(r) {
            if (r.seccion !== 'stem') {
                const activo = Boolean(r.activo);
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.dataset.accion = 'conmutar-estado';
                btn.dataset.clave = r.clave;
                btn.dataset.seccion = r.seccion;
                btn.title = 'Clic para cambiar estatus';
                btn.className = `px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider transition cursor-pointer ${
                    activo
                        ? 'bg-emerald-100 dark:bg-emerald-950/60 text-emerald-800 dark:text-emerald-300'
                        : 'bg-slate-200 dark:bg-slate-700 text-slate-600 dark:text-slate-300'
                }`;
                const ico = el('i', `fas ${activo ? 'fa-check-circle' : 'fa-ban'} mr-1`);
                btn.append(ico, document.createTextNode(activo ? 'Activo' : 'Inactivo'));
                return btn;
            }

            const cod = String(r.codigo_estado || 'BORR').toUpperCase();
            if (cod === 'APRO') {
                const badge = el('span', 'inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-emerald-100 dark:bg-emerald-950/60 text-emerald-800 dark:text-emerald-300 border border-emerald-300 dark:border-emerald-700');
                badge.append(el('i', 'fas fa-lock text-[9px]'), document.createTextNode('Aprobado · Solo lectura'));
                return badge;
            }
            if (cod === 'REVI') {
                const badge = el('span', 'inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-amber-100 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300');
                badge.append(el('i', 'fas fa-hourglass-half text-[9px]'), document.createTextNode('En Revisión'));
                return badge;
            }
            if (cod === 'OBSO') {
                const badge = el('span', 'inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-slate-200 dark:bg-slate-700 text-slate-600 dark:text-slate-300');
                badge.append(el('i', 'fas fa-ban text-[9px]'), document.createTextNode('Dado de baja'));
                return badge;
            }
            const badge = el('span', 'inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-sky-100 dark:bg-sky-950/60 text-sky-800 dark:text-sky-300');
            badge.append(el('i', 'fas fa-pen text-[9px]'), document.createTextNode('En Redacción'));
            return badge;
        },

        renderizarTablaReactivos(lista, resetPagina = true) {
            const cuerpo = document.getElementById('cuerpoTablaReactivos');
            const tabla = document.getElementById('tablaReactivosWrapper');
            const sinMsg = document.getElementById('sinReactivosMsg');
            const footer = document.getElementById('footerPaginacionReactivos');

            if (!cuerpo) return;

            this.estado.reactivosFiltrados = lista || [];
            if (resetPagina) {
                this.estado.paginaActual = 1;
            }

            const total = this.estado.reactivosFiltrados.length;

            if (total === 0) {
                cuerpo.replaceChildren();
                const infoEmpty = document.getElementById('infoPaginacionReactivos');
                if (infoEmpty) infoEmpty.textContent = '0 reactivos encontrados';
                const ctrlEmpty = document.getElementById('controlesPaginacionReactivos');
                if (ctrlEmpty) ctrlEmpty.replaceChildren();
                if (tabla) tabla.classList.add('hidden');
                if (sinMsg) sinMsg.classList.remove('hidden');
                if (footer) footer.classList.add('hidden');
                return;
            }

            if (tabla) tabla.classList.remove('hidden');
            if (sinMsg) sinMsg.classList.add('hidden');
            if (footer) footer.classList.remove('hidden');

            const porPagina = parseInt(this.estado.porPagina, 10) || 10;
            const totalPaginas = Math.ceil(total / porPagina) || 1;
            if (this.estado.paginaActual > totalPaginas) this.estado.paginaActual = totalPaginas;
            if (this.estado.paginaActual < 1) this.estado.paginaActual = 1;

            const inicio = (this.estado.paginaActual - 1) * porPagina;
            const fin = Math.min(inicio + porPagina, total);
            const itemsPagina = this.estado.reactivosFiltrados.slice(inicio, fin);

            const info = document.getElementById('infoPaginacionReactivos');
            if (info) {
                info.textContent = `Mostrando ${(total > 0 ? inicio + 1 : 0).toLocaleString()} a ${fin.toLocaleString()} de ${total.toLocaleString()} reactivos`;
            }

            const controles = document.getElementById('controlesPaginacionReactivos');
            if (controles) {
                const pagFrag = document.createDocumentFragment();
                const prevDisabled = this.estado.paginaActual <= 1;
                const nextDisabled = this.estado.paginaActual >= totalPaginas;

                const mkPagBtn = (pagina, contentNode, extraCls, disabled = false) => {
                    const b = document.createElement('button');
                    b.type = 'button';
                    b.dataset.riPaginaReactivos = String(pagina);
                    b.disabled = disabled;
                    b.className = extraCls;
                    b.appendChild(contentNode);
                    return b;
                };

                pagFrag.appendChild(mkPagBtn(
                    this.estado.paginaActual - 1,
                    el('i', 'fas fa-chevron-left text-[10px]'),
                    `px-2.5 py-1 rounded-lg border border-slate-300 dark:border-slate-600 text-xs ${prevDisabled ? 'opacity-40 cursor-not-allowed' : 'hover:bg-slate-200 dark:hover:bg-slate-700 cursor-pointer'}`,
                    prevDisabled
                ));

                for (let p = 1; p <= totalPaginas; p++) {
                    if (totalPaginas > 7 && Math.abs(p - this.estado.paginaActual) > 2 && p !== 1 && p !== totalPaginas) {
                        if (p === 2 || p === totalPaginas - 1) {
                            pagFrag.appendChild(el('span', 'px-1.5 py-1 text-slate-400', '...'));
                        }
                        continue;
                    }
                    const activo = p === this.estado.paginaActual;
                    pagFrag.appendChild(mkPagBtn(
                        p,
                        document.createTextNode(String(p)),
                        `px-2.5 py-1 rounded-lg text-xs font-bold transition ${activo ? 'bg-[var(--ri-accent)] text-white shadow-xs font-black' : 'border border-slate-300 dark:border-slate-600 text-slate-700 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700 cursor-pointer'}`
                    ));
                }

                pagFrag.appendChild(mkPagBtn(
                    this.estado.paginaActual + 1,
                    el('i', 'fas fa-chevron-right text-[10px]'),
                    `px-2.5 py-1 rounded-lg border border-slate-300 dark:border-slate-600 text-xs ${nextDisabled ? 'opacity-40 cursor-not-allowed' : 'hover:bg-slate-200 dark:hover:bg-slate-700 cursor-pointer'}`,
                    nextDisabled
                ));
                controles.replaceChildren(pagFrag);
            }

            const rowsFrag = document.createDocumentFragment();
            const richTargets = [];

            itemsPagina.forEach((r) => {
                const tr = document.createElement('tr');
                tr.className = 'hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition';

                const tdClave = el('td', 'py-3.5 px-4 font-bold text-slate-900 dark:text-slate-100 align-top');
                tdClave.appendChild(el('span', 'font-mono text-xs block text-slate-500', r.clave));
                const etiquetaCorta = r.seccion === 'stem'
                    ? this.nombreCortoEje(r.codigo_eje, r.eje_etiqueta || r.codigo_eje)
                    : this.nombreCortoEje(r.codigo_tipo, r.tipo_etiqueta || r.codigo_tipo);
                const badgeWrap = el('div', 'mt-1');
                badgeWrap.appendChild(el(
                    'span',
                    r.seccion === 'stem'
                        ? 'px-2 py-0.5 rounded bg-blue-100 dark:bg-blue-950/70 text-blue-800 dark:text-blue-300 text-[10px] font-bold uppercase'
                        : 'px-2 py-0.5 rounded bg-purple-100 dark:bg-purple-950/70 text-purple-800 dark:text-purple-300 text-[10px] font-bold uppercase',
                    etiquetaCorta
                ));
                tdClave.appendChild(badgeWrap);

                const tdPlan = el('td', 'py-3.5 px-4 align-top max-w-sm');
                const planDiv = el('div', 'font-sans text-xs text-slate-800 dark:text-slate-100 leading-relaxed');
                if (r.planteamiento) {
                    richTargets.push({ node: planDiv, raw: r.planteamiento });
                } else if (r.ruta_imagen) {
                    planDiv.appendChild(el('span', 'italic text-slate-400', '[Reactivo exclusivamente visual]'));
                }
                tdPlan.appendChild(planDiv);

                if (r.ruta_imagen) {
                    const urlImgPlan = this.resolverUrlImagen(r.imagen_url || r.ruta_imagen);
                    if (urlImgPlan) {
                        const imgBox = el('div', 'mt-1.5 inline-flex items-center gap-2 px-2 py-1 rounded-lg bg-amber-100 text-amber-900 text-[10px] font-bold border border-amber-300');
                        const thumb = document.createElement('img');
                        thumb.src = urlImgPlan;
                        thumb.alt = 'Miniatura';
                        thumb.className = 'h-6 w-6 rounded object-cover border border-amber-400';
                        const link = document.createElement('a');
                        link.href = urlImgPlan;
                        link.target = '_blank';
                        link.rel = 'noopener noreferrer';
                        link.className = 'text-amber-800 underline hover:opacity-80';
                        link.textContent = 'Ver';
                        imgBox.append(thumb, el('span', '', 'Estímulo Visual'), link);
                        tdPlan.appendChild(imgBox);
                    }
                }

                const tdOps = el('td', 'py-3.5 px-4 align-top');
                const opsWrap = el('div', 'space-y-1.5');
                (r.opciones || []).forEach((op) => {
                    const esCorrecta = Boolean(op.es_correcta);
                    const rowOp = el('div', `flex items-center gap-2 text-xs ${esCorrecta ? 'text-emerald-700 dark:text-emerald-300 font-bold' : 'text-slate-700 dark:text-slate-200'}`);
                    const icoWrap = el('span', 'inline-flex items-center justify-center shrink-0');
                    icoWrap.title = esCorrecta ? 'Respuesta correcta' : 'Opción';
                    icoWrap.appendChild(el('i', `fas ${esCorrecta ? 'fa-check-circle text-emerald-600 dark:text-emerald-400' : 'fa-circle text-[7px] text-slate-400 dark:text-slate-400'}`));
                    rowOp.appendChild(icoWrap);

                    if (op.ruta_imagen) {
                        const urlImgOp = this.resolverUrlImagen(op.imagen_url || op.ruta_imagen);
                        if (urlImgOp) {
                            const opThumb = document.createElement('img');
                            opThumb.src = urlImgOp;
                            opThumb.alt = 'Miniatura respuesta';
                            opThumb.className = 'h-7 w-7 rounded object-cover border border-slate-300 shrink-0';
                            rowOp.appendChild(opThumb);
                        }
                    }

                    const spanTxt = el('span', 'leading-snug');
                    if (op.texto_opcion) {
                        richTargets.push({ node: spanTxt, raw: op.texto_opcion });
                    } else if (op.ruta_imagen) {
                        spanTxt.textContent = '[Imagen]';
                    }
                    rowOp.appendChild(spanTxt);
                    opsWrap.appendChild(rowOp);
                });
                tdOps.appendChild(opsWrap);

                const tdAutor = el('td', 'py-3.5 px-4 align-top text-xs');
                tdAutor.append(
                    el('div', 'font-semibold text-slate-900 dark:text-slate-100', r.nombre_autor || 'Comité Académico ITNN'),
                    el('span', 'font-mono text-[11px] text-slate-500 block', r.nombre_plantel_autor || r.clave_plantel_autor || 'Sede Central')
                );

                const tdEstado = el('td', 'py-3.5 px-4 text-center align-top');
                tdEstado.appendChild(this.crearBadgeEstadoEditorial(r));
                if (r.seccion === 'stem' && r.asignado_a_mi) {
                    const bMi = el('div', 'mt-1.5');
                    const pill = el('span', 'inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-amber-100 dark:bg-amber-950/60 text-amber-900 dark:text-amber-200 text-[10px] font-bold border border-amber-300 dark:border-amber-700');
                    pill.append(el('i', 'fas fa-user-check text-[9px]'), document.createTextNode('Asignado a ti'));
                    bMi.appendChild(pill);
                    tdEstado.appendChild(bMi);
                } else if (r.seccion === 'stem' && r.evaluador_asignado_nombre) {
                    tdEstado.appendChild(el('div', 'mt-1 text-[10px] text-slate-600 dark:text-slate-300 font-medium', `Revisor: ${r.evaluador_asignado_nombre}`));
                }

                const tdAcciones = el('td', 'py-3.5 px-4 text-center align-top whitespace-nowrap');
                const accWrap = el('div', 'inline-flex items-center justify-center gap-1.5');

                const btnPrev = document.createElement('button');
                btnPrev.type = 'button';
                btnPrev.dataset.accion = 'vista-previa-reactivo';
                btnPrev.dataset.clave = r.clave;
                btnPrev.title = 'Vista Previa de Examen';
                btnPrev.className = 'p-2 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-200 dark:hover:bg-slate-700 transition cursor-pointer';
                btnPrev.appendChild(el('i', 'fas fa-eye text-xs'));
                accWrap.appendChild(btnPrev);

                if (r.seccion !== 'stem' || r.puede_editar) {
                    const btnEdit = document.createElement('button');
                    btnEdit.type = 'button';
                    btnEdit.dataset.accion = 'editar-reactivo';
                    btnEdit.dataset.clave = r.clave;
                    btnEdit.title = 'Editar reactivo';
                    btnEdit.className = 'p-2 rounded-xl bg-teal-50 dark:bg-teal-950/60 text-teal-700 dark:text-teal-300 hover:bg-teal-600 hover:text-white transition shadow-xs cursor-pointer';
                    btnEdit.appendChild(el('i', 'fas fa-pen-to-square text-xs'));
                    accWrap.appendChild(btnEdit);
                }

                if (r.seccion === 'stem' && r.puede_enviar_revision) {
                    const btnRev = document.createElement('button');
                    btnRev.type = 'button';
                    btnRev.dataset.accion = 'transicionar-estado';
                    btnRev.dataset.clave = r.clave;
                    btnRev.dataset.estado = 'REVI';
                    btnRev.title = 'Enviar a revisión del comité';
                    btnRev.className = 'p-2 rounded-xl bg-amber-50 dark:bg-amber-950 text-amber-700 dark:text-amber-300 hover:bg-amber-500 hover:text-white transition cursor-pointer';
                    btnRev.appendChild(el('i', 'fas fa-paper-plane text-xs'));
                    accWrap.appendChild(btnRev);
                }

                if (r.seccion === 'stem' && r.puede_aprobar) {
                    const btnApro = document.createElement('button');
                    btnApro.type = 'button';
                    btnApro.dataset.accion = 'transicionar-estado';
                    btnApro.dataset.clave = r.clave;
                    btnApro.dataset.estado = 'APRO';
                    btnApro.title = 'Aprobar reactivo para examen';
                    btnApro.className = 'p-2 rounded-xl bg-emerald-50 dark:bg-emerald-950 text-emerald-700 dark:text-emerald-300 hover:bg-emerald-600 hover:text-white transition cursor-pointer';
                    btnApro.appendChild(el('i', 'fas fa-check-double text-xs'));
                    accWrap.appendChild(btnApro);
                }

                if (r.seccion === 'stem' && String(r.codigo_estado || '').toUpperCase() !== 'OBSO') {
                    const btnBaja = document.createElement('button');
                    btnBaja.type = 'button';
                    btnBaja.dataset.accion = 'conmutar-estado';
                    btnBaja.dataset.clave = r.clave;
                    btnBaja.dataset.seccion = r.seccion;
                    btnBaja.title = 'Dar de baja reactivo';
                    btnBaja.className = 'p-2 rounded-xl bg-rose-50 dark:bg-rose-950/60 text-rose-600 dark:text-rose-300 hover:bg-rose-600 hover:text-white transition cursor-pointer';
                    btnBaja.appendChild(el('i', 'fas fa-ban text-xs'));
                    accWrap.appendChild(btnBaja);
                }

                tdAcciones.appendChild(accWrap);
                tr.append(tdClave, tdPlan, tdOps, tdAutor, tdEstado, tdAcciones);
                rowsFrag.appendChild(tr);
            });

            cuerpo.replaceChildren(rowsFrag);
            this.renderizarFormulasTabla(richTargets);
        },

        renderizarFormulasTabla(richTargets) {
            (richTargets || []).forEach((t) => {
                if (t?.raw && t?.node) {
                    this.renderizarContenidoEnriquecidoSeguro(t.node, t.raw);
                }
            });
        },

        cambiarFilasPorPaginaReactivos(cantidad) {
            this.estado.porPagina = Math.min(30, Math.max(10, parseInt(cantidad, 10) || 10));
            this.estado.paginaActual = 1;
            this.renderizarTablaReactivos(this.estado.reactivosFiltrados, false);
        },

        irAPaginaReactivos(pagina) {
            this.estado.paginaActual = parseInt(pagina, 10) || 1;
            this.renderizarTablaReactivos(this.estado.reactivosFiltrados, false);
        },

        filtrarReactivosLocalmente() {
            const input = document.getElementById('inputBusquedaReactivo');
            const query = (input?.value || '').toLowerCase().trim();
            if (!query) {
                this.renderizarTablaReactivos(this.estado.reactivos);
                return;
            }

            const filtrados = this.estado.reactivos.filter((r) =>
                (r.clave && r.clave.toLowerCase().includes(query)) ||
                (r.planteamiento && r.planteamiento.toLowerCase().includes(query)) ||
                (r.nombre_autor && r.nombre_autor.toLowerCase().includes(query))
            );

            this.renderizarTablaReactivos(filtrados);
        },

        async conmutarEstadoReactivo(clave, seccion) {
            if (!clave) return;
            if (seccion === 'stem') {
                const okConf = await this.confirmar(`¿Dar de baja el reactivo ${clave}? Esta acción impedirá que sea seleccionado en exámenes.`);
                if (!okConf) return;
            }

            const baseUrl = window.BASE_URL || '';
            fetch(`${baseUrl}/dashboard/banco-reactivos/${encodeURIComponent(clave)}/conmutar?seccion=${encodeURIComponent(seccion)}`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            })
                .then(async (res) => ({ ok: res.ok, data: await res.json().catch(() => null) }))
                .then(({ ok, data }) => {
                    if (ok && data?.success) {
                        this.notificar(data.message, 'success', 'Estado Actualizado');
                        this.cargarReactivosBanco(this.estado.seccionActiva);
                    } else {
                        this.notificar(data?.message || 'No se pudo actualizar el estado del reactivo.', 'warning', 'Aviso');
                    }
                })
                .catch((err) => {
                    console.error('Error al actualizar estatus:', err);
                    this.notificar('Error al actualizar estatus del reactivo.', 'error', 'Error');
                });
        },

        async transicionarEstadoReactivo(clave, nuevoEstado) {
            if (!clave || !nuevoEstado) return;
            const textos = {
                REVI: `¿Enviar el reactivo ${clave} a revisión del comité?`,
                APRO: `¿Aprobar definitivamente el reactivo ${clave}? Una vez aprobado quedará cerrado permanentemente a edición.`,
                OBSO: `¿Dar de baja el reactivo ${clave}?`,
                BORR: `¿Devolver el reactivo ${clave} a redacción?`
            };
            const okConf = await this.confirmar(textos[nuevoEstado] || `¿Cambiar estado de ${clave}?`, 'Flujo Editorial');
            if (!okConf) return;

            const baseUrl = window.BASE_URL || '';
            try {
                const res = await fetch(`${baseUrl}/dashboard/banco-reactivos/${encodeURIComponent(clave)}/transicionar-estado`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ nuevo_estado: nuevoEstado })
                });
                const data = await res.json().catch(() => null);
                if (res.ok && data?.success) {
                    this.cerrarVistaPreviaReactivo();
                    this.notificar(data.message || 'Estado actualizado.', 'success', 'Flujo Editorial');
                    this.cargarReactivosBanco(this.estado.seccionActiva);
                } else {
                    this.notificar(data?.message || 'No fue posible realizar la transición solicitada.', 'warning', 'Aviso');
                }
            } catch (_err) {
                this.notificar('Error de conexión al cambiar el estado del reactivo.', 'error', 'Error');
            }
        },

        abrirModalNuevoReactivo(ejePreseleccionado = '') {
            this.estado.reactivoEnEdicion = null;
            this.hidratarSelectoresCatalogoModal();

            const setVal = (id, val) => {
                const nodo = document.getElementById(id);
                if (nodo) nodo.value = val;
            };

            setVal('editModo', 'crear');
            setVal('editClave', '');
            setVal('editSeccion', this.estado.seccionActiva);
            setVal('selectSeccionReactivo', this.estado.seccionActiva);
            setVal('editPlanteamiento', '');
            setVal('editJustificacion', '');
            setVal('editInstrucciones', '');
            setVal('editRutaImagen', '');
            setVal('editTipoPregunta', 'OPC_UNI');
            setVal('editDificultad', '2');

            const ejeTarget = String(ejePreseleccionado || this.estado.filtroActivo || '').toUpperCase();
            if (ejeTarget && this.estado.seccionActiva === 'stem') {
                const selAsig = document.getElementById('selectAsignaturaStem');
                if (selAsig) {
                    const matchOpt = Array.from(selAsig.options).find(
                        (opt) => String(opt.dataset.eje || '').toUpperCase() === ejeTarget
                    );
                    if (matchOpt) selAsig.value = matchOpt.value;
                }
            }

            const selSeccion = document.getElementById('selectSeccionReactivo');
            if (selSeccion) selSeccion.disabled = false;

            const bloqueClasif = document.getElementById('bloqueClasificacionNuevo');
            if (bloqueClasif) bloqueClasif.classList.remove('hidden');

            this.cambiarTipoSeccionModal(this.estado.seccionActiva);

            const tit = document.getElementById('tituloModalEdicion');
            if (tit) tit.textContent = 'Elaborar Nuevo Reactivo (Texto, Tablas e Imágenes)';
            const sub = document.getElementById('subtituloModalEdicion');
            if (sub) sub.textContent = 'Se guarda inicialmente en borrador · Clave autogenerada';
            const btnTxt = document.getElementById('txtBtnGuardarReactivo');
            if (btnTxt) btnTxt.textContent = 'Elaborar y Guardar Borrador';

            const chkEv = document.getElementById('editRequiereEvidencia');
            if (chkEv) chkEv.checked = false;
            const chkAct = document.getElementById('editActivo');
            if (chkAct) chkAct.checked = true;

            this.actualizarPreviewImagenModal('');
            this.renderizarOpcionesModal([
                { letra_opcion: 'A', texto_opcion: '', ruta_imagen: '', es_correcta: true },
                { letra_opcion: 'B', texto_opcion: '', ruta_imagen: '', es_correcta: false },
                { letra_opcion: 'C', texto_opcion: '', ruta_imagen: '', es_correcta: false },
                { letra_opcion: 'D', texto_opcion: '', ruta_imagen: '', es_correcta: false },
            ]);

            const modal = document.getElementById('modalEdicionReactivo');
            if (modal) modal.classList.remove('hidden');
            this.cambiarPasoWizardReactivo(1);
        },

        abrirModalEdicionReactivo(clave) {
            const r = this.estado.reactivos.find((item) => item.clave === clave);
            if (!r) return;

            if (r.seccion === 'stem' && String(r.codigo_estado || '').toUpperCase() === 'APRO') {
                this.notificar('Este reactivo ya fue aprobado; su edición está cerrada permanentemente.', 'warning', 'Solo Lectura');
                this.abrirVistaPreviaReactivo(clave);
                return;
            }

            this.estado.reactivoEnEdicion = r;
            this.hidratarSelectoresCatalogoModal();

            const setVal = (id, val) => {
                const nodo = document.getElementById(id);
                if (nodo) nodo.value = val;
            };

            setVal('editModo', 'editar');
            setVal('editClave', r.clave);
            setVal('editSeccion', r.seccion);
            setVal('selectSeccionReactivo', r.seccion);

            const bloqueClasif = document.getElementById('bloqueClasificacionNuevo');
            if (bloqueClasif) bloqueClasif.classList.add('hidden');

            const tit = document.getElementById('tituloModalEdicion');
            if (tit) tit.textContent = `Editar Borrador: ${r.clave}`;
            const sub = document.getElementById('subtituloModalEdicion');
            const estadoEtiqueta = r.estado_etiqueta || ({ BORR: 'En Redacción', REVI: 'En Revisión', APRO: 'Aprobado', OBSO: 'Dado de baja' }[String(r.codigo_estado || '').toUpperCase()] || 'En Redacción');
            if (sub) sub.textContent = `Categoría: ${r.eje_etiqueta || r.tipo_etiqueta || ''} · Estado: ${estadoEtiqueta}`;
            const btnTxt = document.getElementById('txtBtnGuardarReactivo');
            if (btnTxt) btnTxt.textContent = 'Guardar Cambios';

            setVal('editPlanteamiento', r.planteamiento || '');
            setVal('editJustificacion', r.justificacion || '');
            setVal('editRutaImagen', r.ruta_imagen || '');
            setVal('editTipoPregunta', r.codigo_tipo_pregunta || 'OPC_UNI');
            setVal('editDificultad', String(r.nivel_dificultad || 2));

            const chkEvidencia = document.getElementById('editRequiereEvidencia');
            if (chkEvidencia) chkEvidencia.checked = !!(r.requiere_evidencia_imagen || r.codigo_tipo_pregunta === 'ABI_JUS');

            const chkActivo = document.getElementById('editActivo');
            if (chkActivo) chkActivo.checked = !!r.activo;

            this.actualizarPreviewImagenModal(r.ruta_imagen);

            const cajaPrevia = document.getElementById('cajaPreviaPlanteamiento');
            if (cajaPrevia) cajaPrevia.classList.add('hidden');
            const btnTextoPrevia = document.getElementById('btnTextoPreviaPlanteamiento');
            if (btnTextoPrevia) btnTextoPrevia.textContent = 'Ver Vista Previa';

            const campoInstrucciones = document.getElementById('campoInstruccionesWrapper');
            const campoJustif = document.getElementById('campoJustificacionWrapper');
            const bloqueConfig = document.getElementById('bloqueConfiguracionReactivo');
            const bloquePsiAct = document.getElementById('bloqueActivoPsiWrapper');

            if (r.seccion === 'psicometrico') {
                if (campoInstrucciones) {
                    campoInstrucciones.classList.remove('hidden');
                    setVal('editInstrucciones', r.instrucciones || '');
                }
                if (campoJustif) campoJustif.classList.add('hidden');
                if (bloqueConfig) bloqueConfig.classList.add('hidden');
                if (bloquePsiAct) bloquePsiAct.classList.remove('hidden');
            } else {
                if (campoInstrucciones) campoInstrucciones.classList.add('hidden');
                if (campoJustif) campoJustif.classList.remove('hidden');
                if (bloqueConfig) bloqueConfig.classList.remove('hidden');
                if (bloquePsiAct) bloquePsiAct.classList.add('hidden');
            }

            this.renderizarOpcionesModal(r.opciones || []);

            const modal = document.getElementById('modalEdicionReactivo');
            if (modal) modal.classList.remove('hidden');
            this.cambiarPasoWizardReactivo(1);
        },

        cambiarTipoSeccionModal(seccion) {
            const editSeccion = document.getElementById('editSeccion');
            if (editSeccion) editSeccion.value = seccion;

            const wrapStem = document.getElementById('wrapperAsignaturaStem');
            const wrapPsi = document.getElementById('wrapperTipoPsi');
            const bloqueConfig = document.getElementById('bloqueConfiguracionReactivo');
            const campoInstr = document.getElementById('campoInstruccionesWrapper');
            const campoJustif = document.getElementById('campoJustificacionWrapper');
            const bloquePsiAct = document.getElementById('bloqueActivoPsiWrapper');

            if (seccion === 'psicometrico') {
                if (wrapStem) wrapStem.classList.add('hidden');
                if (wrapPsi) wrapPsi.classList.remove('hidden');
                if (bloqueConfig) bloqueConfig.classList.add('hidden');
                if (campoInstr) campoInstr.classList.remove('hidden');
                if (campoJustif) campoJustif.classList.add('hidden');
                if (bloquePsiAct) bloquePsiAct.classList.remove('hidden');
            } else {
                if (wrapStem) wrapStem.classList.remove('hidden');
                if (wrapPsi) wrapPsi.classList.add('hidden');
                if (bloqueConfig) bloqueConfig.classList.remove('hidden');
                if (campoInstr) campoInstr.classList.add('hidden');
                if (campoJustif) campoJustif.classList.remove('hidden');
                if (bloquePsiAct) bloquePsiAct.classList.add('hidden');
            }
        },

        renderizarOpcionesModal(opciones) {
            const contOps = document.getElementById('contenedorOpcionesModal');
            if (!contOps) return;

            this.estado.opcionesModal = (opciones || []).map((op) => ({
                texto_opcion: op.texto_opcion || '',
                ruta_imagen: op.ruta_imagen || '',
                es_correcta: Boolean(op.es_correcta),
            }));
            this.renderizarGridRespuestasModal();
        },

        renderizarGridRespuestasModal() {
            const tbody = document.getElementById('contenedorOpcionesModal');
            if (!tbody) return;

            const lista = this.estado.opcionesModal || [];
            if (lista.length === 0) {
                const tr = document.createElement('tr');
                const td = el('td', 'py-6 text-center text-slate-500');
                td.colSpan = 4;
                td.textContent = 'Aún no hay respuestas capturadas. Haz clic en "Nueva Respuesta" para agregarlas.';
                tr.appendChild(td);
                tbody.replaceChildren(tr);
                return;
            }

            const frag = document.createDocumentFragment();
            const richTargets = [];

            lista.forEach((op, idx) => {
                const tr = document.createElement('tr');
                tr.className = 'hover:bg-slate-50 dark:hover:bg-slate-800/50 transition';
                tr.dataset.opcionItem = String(idx);

                const tdTxt = el('td', 'py-2.5 px-3 align-middle');
                const divRich = el('div', 'text-xs text-slate-800 dark:text-slate-100 leading-relaxed');
                if (op.texto_opcion) {
                    richTargets.push({ node: divRich, raw: op.texto_opcion });
                } else {
                    divRich.appendChild(el('span', 'italic text-slate-400', '[Solo imagen]'));
                }
                tdTxt.appendChild(divRich);

                const tdImg = el('td', 'py-2.5 px-3 text-center align-middle');
                const imgUrl = this.resolverUrlImagen(op.ruta_imagen);
                if (imgUrl) {
                    const img = document.createElement('img');
                    img.src = imgUrl;
                    img.alt = 'Miniatura';
                    img.className = 'h-10 w-10 mx-auto rounded-lg object-cover border border-slate-300 shadow-xs';
                    tdImg.appendChild(img);
                } else {
                    tdImg.appendChild(el('span', 'text-[11px] text-slate-400', '—'));
                }

                const tdOk = el('td', 'py-2.5 px-3 text-center align-middle');
                if (op.es_correcta) {
                    const bOk = el('span', 'inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-black');
                    bOk.append(el('i', 'fas fa-check-circle'), document.createTextNode('Correcta'));
                    tdOk.appendChild(bOk);
                } else {
                    tdOk.appendChild(el('span', 'text-[11px] text-slate-400', 'Opción'));
                }

                const tdAcc = el('td', 'py-2.5 px-3 text-center align-middle');
                const wrapAcc = el('div', 'inline-flex items-center gap-1.5');
                const btnEdit = document.createElement('button');
                btnEdit.type = 'button';
                btnEdit.dataset.accion = 'editar-respuesta';
                btnEdit.dataset.idx = String(idx);
                btnEdit.title = 'Editar respuesta';
                btnEdit.className = 'p-1.5 rounded-lg bg-teal-50 dark:bg-teal-950/60 text-teal-700 dark:text-teal-300 hover:bg-teal-600 hover:text-white transition cursor-pointer';
                btnEdit.appendChild(el('i', 'fas fa-pen text-[11px]'));

                const btnDel = document.createElement('button');
                btnDel.type = 'button';
                btnDel.dataset.accion = 'eliminar-respuesta';
                btnDel.dataset.idx = String(idx);
                btnDel.title = 'Borrar respuesta';
                btnDel.className = 'p-1.5 rounded-lg bg-rose-50 dark:bg-rose-950/60 text-rose-600 dark:text-rose-300 hover:bg-rose-600 hover:text-white transition cursor-pointer';
                btnDel.appendChild(el('i', 'fas fa-trash-can text-[11px]'));

                wrapAcc.append(btnEdit, btnDel);
                tdAcc.appendChild(wrapAcc);

                tr.append(tdTxt, tdImg, tdOk, tdAcc);
                frag.appendChild(tr);
            });

            tbody.replaceChildren(frag);
            richTargets.forEach((t) => this.renderizarContenidoEnriquecidoSeguro(t.node, t.raw));
        },

        abrirModalCapturarRespuesta(idx = -1) {
            const modal = document.getElementById('modalCapturarRespuesta');
            if (!modal) return;
            const lista = this.estado.opcionesModal || [];
            const editando = idx >= 0 && idx < lista.length;
            const actual = editando ? lista[idx] : { texto_opcion: '', ruta_imagen: '', es_correcta: false };

            const tit = document.getElementById('tituloModalRespuesta');
            if (tit) tit.textContent = editando ? 'Editar respuesta' : 'Nueva respuesta';
            const idxEl = document.getElementById('respModalIndice');
            if (idxEl) idxEl.value = String(editando ? idx : -1);
            const txtEl = document.getElementById('respModalTexto');
            if (txtEl) txtEl.value = actual.texto_opcion || '';
            const rutaEl = document.getElementById('respModalRutaImg');
            if (rutaEl) rutaEl.value = actual.ruta_imagen || '';
            const chkEl = document.getElementById('respModalEsCorrecta');
            if (chkEl) chkEl.checked = Boolean(actual.es_correcta);

            this.actualizarPreviewImgModalRespuesta(actual.ruta_imagen || '');
            this.actualizarPreviaModalRespuesta();
            modal.classList.remove('hidden');
        },

        cerrarModalCapturarRespuesta() {
            document.getElementById('modalCapturarRespuesta')?.classList.add('hidden');
        },

        aplicarFormatoModalRespuesta(antes, despues, defecto) {
            const ta = document.getElementById('respModalTexto');
            if (!ta) return;
            const start = ta.selectionStart ?? ta.value.length;
            const end = ta.selectionEnd ?? ta.value.length;
            const sel = ta.value.substring(start, end) || defecto;
            ta.value = ta.value.substring(0, start) + antes + sel + despues + ta.value.substring(end);
            ta.focus();
            this.actualizarPreviaModalRespuesta();
        },

        actualizarPreviaModalRespuesta() {
            const txt = document.getElementById('respModalTexto')?.value || '';
            const prev = document.getElementById('respModalPrevia');
            if (!prev) return;
            if (!txt.trim()) {
                prev.replaceChildren(el('span', 'text-slate-400 italic', 'Vista previa vacía'));
                return;
            }
            this.renderizarContenidoEnriquecidoSeguro(prev, txt);
        },

        actualizarPreviewImgModalRespuesta(ruta) {
            const box = document.getElementById('respModalImgBox');
            const img = document.getElementById('respModalImgPreview');
            const url = this.resolverUrlImagen(ruta);
            if (box && img) {
                if (url) {
                    img.src = url;
                    box.classList.remove('hidden');
                } else {
                    img.src = '';
                    box.classList.add('hidden');
                }
            }
        },

        limpiarImagenModalRespuesta() {
            const rutaEl = document.getElementById('respModalRutaImg');
            if (rutaEl) rutaEl.value = '';
            this.actualizarPreviewImgModalRespuesta('');
        },

        async subirImagenModalRespuesta(input) {
            const file = input?.files?.[0];
            if (!file) return;
            const formData = new FormData();
            formData.append('imagen', file);
            formData.append('alcance', 'opcion');
            try {
                const baseUrl = window.BASE_URL || '';
                const res = await fetch(`${baseUrl}/dashboard/banco-reactivos/subir-imagen`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    body: formData
                });
                const data = await res.json().catch(() => null);
                const rutaSubida = data?.ruta_imagen || data?.ruta || '';
                if (res.ok && data?.success && rutaSubida) {
                    const rutaEl = document.getElementById('respModalRutaImg');
                    if (rutaEl) rutaEl.value = rutaSubida;
                    this.actualizarPreviewImgModalRespuesta(rutaSubida);
                } else {
                    this.notificar(data?.message || 'No se pudo subir la imagen de la respuesta.', 'warning', 'Imagen');
                }
            } catch (_e) {
                this.notificar('Error de red al subir la imagen.', 'error', 'Error');
            } finally {
                input.value = '';
            }
        },

        guardarRespuestaDesdeModal() {
            const idx = parseInt(document.getElementById('respModalIndice')?.value || '-1', 10);
            const texto = (document.getElementById('respModalTexto')?.value || '').trim();
            const rutaImg = (document.getElementById('respModalRutaImg')?.value || '').trim();
            const esCorrecta = Boolean(document.getElementById('respModalEsCorrecta')?.checked);

            if (!texto && !rutaImg) {
                this.notificar('Captura el texto enriquecido o sube una imagen para la respuesta.', 'warning', 'Respuesta Vacía');
                return;
            }

            this.estado.opcionesModal = this.estado.opcionesModal || [];
            const item = { texto_opcion: texto, ruta_imagen: rutaImg, es_correcta: esCorrecta };

            if (idx >= 0 && idx < this.estado.opcionesModal.length) {
                this.estado.opcionesModal[idx] = item;
            } else {
                this.estado.opcionesModal.push(item);
            }

            this.renderizarGridRespuestasModal();
            this.cerrarModalCapturarRespuesta();
        },

        eliminarRespuestaGrid(idx) {
            if (!Array.isArray(this.estado.opcionesModal) || idx < 0) return;
            this.estado.opcionesModal.splice(idx, 1);
            this.renderizarGridRespuestasModal();
        },

        resolverUrlImagen(ruta) {
            if (!ruta) return '';
            const limpia = String(ruta).trim();
            if (/^javascript:/i.test(limpia) || /^data:(?!image\/)/i.test(limpia)) return '';
            if (limpia.startsWith('http://') || limpia.startsWith('https://') || limpia.startsWith('data:image/')) {
                return limpia;
            }
            const base = (window.BASE_URL || '').replace(/\/+$/, '');
            if (base && limpia.startsWith(base)) {
                return limpia;
            }
            return `${base}/${limpia.replace(/^\/+/, '')}`;
        },

        cerrarModalEdicionReactivo() {
            const modal = document.getElementById('modalEdicionReactivo');
            if (modal) modal.classList.add('hidden');
            this.estado.reactivoEnEdicion = null;
        },

        dispararSelectorImagenPregunta(insertarEnTexto = false) {
            this.estado.insertarMarkdownEnTexto = Boolean(insertarEnTexto);
            const input = document.getElementById('inputFileImagenPregunta');
            if (input) {
                input.value = '';
                input.click();
            }
        },

        async subirArchivoImagenPregunta(input) {
            const file = input?.files?.[0];
            if (!file) return;

            const resultado = await this.ejecutarUploadImagen(file, 'pregunta');
            if (!resultado) return;

            const ruta = resultado.ruta_imagen || resultado.ruta || '';
            if (this.estado.insertarMarkdownEnTexto) {
                this.insertarEnPlanteamiento(`\n![Estímulo Visual](${ruta})\n`, '', '');
            } else {
                const inputRuta = document.getElementById('editRutaImagen');
                if (inputRuta) inputRuta.value = ruta;
                this.actualizarPreviewImagenModal(ruta);
            }
            this.notificar('Imagen de pregunta cargada exitosamente.', 'success', 'Imagen Adjunta');
        },

        async ejecutarUploadImagen(file, alcance) {
            const formData = new FormData();
            formData.append('imagen', file);
            formData.append('alcance', alcance);

            const baseUrl = window.BASE_URL || '';
            try {
                const res = await fetch(`${baseUrl}/dashboard/banco-reactivos/subir-imagen`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    body: formData
                });
                const data = await res.json().catch(() => null);
                if (res.ok && data?.success) {
                    return data;
                }
                this.notificar(data?.message || 'Error al subir el archivo de imagen.', 'error', 'Error de Carga');
                return null;
            } catch (err) {
                console.error('Error subiendo imagen:', err);
                this.notificar('No se pudo conectar al servidor para subir la imagen.', 'error', 'Error de Red');
                return null;
            }
        },

        actualizarPreviewImagenModal(ruta) {
            const box = document.getElementById('previewImagenModalBox');
            const img = document.getElementById('previewImagenModalImg');
            if (!ruta || ruta.trim() === '') {
                if (box) box.classList.add('hidden');
                if (img) img.src = '';
                return;
            }
            const url = this.resolverUrlImagen(ruta);
            if (img) img.src = url;
            if (box) box.classList.remove('hidden');
        },

        limpiarImagenModal() {
            const input = document.getElementById('editRutaImagen');
            if (input) input.value = '';
            this.actualizarPreviewImagenModal('');
        },

        guardarEdicionReactivo(event) {
            event.preventDefault();

            const form = document.getElementById('formEdicionReactivo');
            const modo = document.getElementById('editModo')?.value || 'editar';
            const clave = document.getElementById('editClave')?.value;
            const seccion = document.getElementById('editSeccion')?.value || 'stem';
            const btn = document.getElementById('btnGuardarEdicionReactivo');

            const formData = new FormData(form);
            const planteamiento = String(formData.get('planteamiento') || '').trim();
            const justificacion = String(formData.get('justificacion') || '').trim();
            const rutaImagen = String(formData.get('ruta_imagen') || '').trim();

            if (!planteamiento && !rutaImagen) {
                this.notificar('Debes capturar el texto de la pregunta o subir una imagen descriptiva.', 'warning', 'Validación');
                return;
            }

            const letrasInternas = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'];
            const listaOpciones = Array.isArray(this.estado.opcionesModal) ? this.estado.opcionesModal : [];
            let opcionInvalida = false;
            const opciones = listaOpciones.map((op, i) => {
                const txt = (op.texto_opcion || '').trim();
                const img = (op.ruta_imagen || '').trim();
                if (!txt && !img) opcionInvalida = true;
                return {
                    letra_opcion: letrasInternas[i] || String(i + 1),
                    texto_opcion: txt,
                    ruta_imagen: img || null,
                    es_correcta: Boolean(op.es_correcta),
                };
            });

            if (opcionInvalida || opciones.length < 2) {
                this.cambiarPasoWizardReactivo(2);
                this.notificar('Debe haber al menos 2 respuestas en el grid y cada una requiere texto o imagen.', 'warning', 'Respuestas Incompletas');
                return;
            }

            if (btn) btn.disabled = true;

            const payload = {
                seccion: seccion,
                planteamiento: planteamiento,
                justificacion: justificacion || null,
                instrucciones: formData.get('instrucciones'),
                ruta_imagen: rutaImagen || null,
                codigo_asignatura: formData.get('codigo_asignatura'),
                codigo_tipo: formData.get('codigo_tipo'),
                codigo_area: formData.get('codigo_area'),
                codigo_tipo_pregunta: formData.get('codigo_tipo_pregunta') || 'OPC_UNI',
                nivel_dificultad: parseInt(String(formData.get('nivel_dificultad') || '2'), 10),
                requiere_evidencia: Boolean(document.getElementById('editRequiereEvidencia')?.checked),
                activo: document.getElementById('editActivo')?.checked ?? true,
                opciones: opciones,
            };

            const baseUrl = window.BASE_URL || '';
            const endpoint = modo === 'crear'
                ? `${baseUrl}/dashboard/banco-reactivos/crear`
                : `${baseUrl}/dashboard/banco-reactivos/${encodeURIComponent(clave)}/actualizar`;

            fetch(endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                body: JSON.stringify(payload),
            })
                .then(async (res) => ({ ok: res.ok, result: await res.json().catch(() => null) }))
                .then(({ ok, result }) => {
                    if (ok && result?.success) {
                        this.cerrarModalEdicionReactivo();
                        this.notificar(result.message, 'success', modo === 'crear' ? 'Reactivo Elaborado' : 'Cambios Guardados');
                        this.cargarReactivosBanco(this.estado.seccionActiva);
                    } else {
                        this.notificar(result?.message || 'No fue posible guardar el reactivo.', 'warning', 'Aviso');
                    }
                })
                .catch((err) => {
                    console.error('Error al guardar reactivo:', err);
                    this.notificar('Ocurrió un error al comunicarse con el servidor.', 'error', 'Error de Servidor');
                })
                .finally(() => {
                    if (btn) btn.disabled = false;
                });
        },

        insertarEnPlanteamiento(antes, despues, textoDefecto) {
            const textarea = document.getElementById('editPlanteamiento');
            if (!textarea) return;
            const start = textarea.selectionStart ?? textarea.value.length;
            const end = textarea.selectionEnd ?? textarea.value.length;
            const valor = textarea.value || '';
            const seleccion = valor.substring(start, end) || textoDefecto;
            textarea.value = valor.substring(0, start) + antes + seleccion + despues + valor.substring(end);
            textarea.focus();
            textarea.selectionStart = start + antes.length;
            textarea.selectionEnd = start + antes.length + seleccion.length;
            this.actualizarPreviaEnTiempoReal();
        },

        insertarTablaHtml() {
            const tabla = '\n<table>\n<thead><tr><th>Parámetro</th><th>Valor</th></tr></thead>\n<tbody><tr><td>Constante A</td><td>10.5</td></tr><tr><td>Variable X</td><td>2.0</td></tr></tbody>\n</table>\n';
            this.insertarEnPlanteamiento(tabla, '', '');
        },

        insertarTablaMarkdown() {
            this.insertarTablaHtml();
        },

        conmutarVistaPreviaMathJax() {
            const caja = document.getElementById('cajaPreviaPlanteamiento');
            const btnTexto = document.getElementById('btnTextoPreviaPlanteamiento');
            if (!caja) return;
            const oculta = caja.classList.contains('hidden');
            if (oculta) {
                caja.classList.remove('hidden');
                if (btnTexto) btnTexto.textContent = 'Ocultar Previa';
                this.actualizarPreviaEnTiempoReal();
            } else {
                caja.classList.add('hidden');
                if (btnTexto) btnTexto.textContent = 'Ver Vista Previa';
            }
        },

        actualizarPreviaEnTiempoReal() {
            const caja = document.getElementById('cajaPreviaPlanteamiento');
            if (!caja || caja.classList.contains('hidden')) return;
            const cont = document.getElementById('contenidoPreviaPlanteamiento');
            const textarea = document.getElementById('editPlanteamiento');
            if (!cont || !textarea) return;
            this.renderizarContenidoEnriquecidoSeguro(cont, textarea.value);
        },

        construirTarjetaExamen(contenedor, reactivoDatos) {
            if (!contenedor) return;
            const frag = document.createDocumentFragment();

            const meta = el('div', 'flex flex-wrap items-center gap-2 pb-3 border-b border-slate-200 dark:border-slate-700');
            if (reactivoDatos.clave) {
                meta.appendChild(el('span', 'font-mono text-xs font-bold px-2 py-0.5 rounded bg-slate-200 dark:bg-slate-800 text-slate-800 dark:text-slate-200', reactivoDatos.clave));
            }
            if (reactivoDatos.eje_etiqueta) {
                meta.appendChild(el('span', 'ri-badge ri-badge-primary text-[10px] font-bold', reactivoDatos.eje_etiqueta));
            }
            if (reactivoDatos.nivel_dificultad) {
                const difTexto = { 1: 'Nivel 1 · Básico', 2: 'Nivel 2 · Intermedio', 3: 'Nivel 3 · Avanzado' }[Number(reactivoDatos.nivel_dificultad)] || `Nivel ${reactivoDatos.nivel_dificultad}`;
                meta.appendChild(el('span', 'ri-badge ri-badge-gold text-[10px] font-bold', difTexto));
            }
            if (reactivoDatos.estado_etiqueta) {
                meta.appendChild(el('span', 'ri-badge ri-badge-muted text-[10px] font-bold', reactivoDatos.estado_etiqueta));
            }
            frag.appendChild(meta);

            const cuerpoPlan = el('div', 'text-sm text-slate-900 dark:text-slate-100 leading-relaxed');
            this.renderizarContenidoEnriquecidoSeguro(cuerpoPlan, reactivoDatos.planteamiento || '(Pregunta basada en imagen)');
            frag.appendChild(cuerpoPlan);

            const imgUrl = this.resolverUrlImagen(reactivoDatos.imagen_url || reactivoDatos.ruta_imagen);
            if (imgUrl) {
                const imgBox = el('div', 'p-3 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-center');
                const img = document.createElement('img');
                img.src = imgUrl;
                img.alt = 'Estímulo visual del reactivo';
                img.className = 'max-h-72 max-w-full mx-auto rounded-lg object-contain';
                imgBox.appendChild(img);
                frag.appendChild(imgBox);
            }

            const opsWrap = el('div', 'space-y-2');
            (reactivoDatos.opciones || []).forEach((op) => {
                const esOk = Boolean(op.es_correcta);
                const cardOp = el('div', `p-3 rounded-xl border flex items-start gap-3 ${
                    esOk
                        ? 'border-emerald-500 bg-emerald-50/70 dark:bg-emerald-950/30'
                        : 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900'
                }`);
                const bullet = el('span', `mt-0.5 w-5 h-5 rounded-full flex items-center justify-center shrink-0 text-[10px] font-bold ${
                    esOk ? 'bg-emerald-600 text-white' : 'bg-slate-200 dark:bg-slate-700 text-slate-600 dark:text-slate-300'
                }`);
                bullet.appendChild(el('i', `fas ${esOk ? 'fa-check' : 'fa-circle text-[7px]'}`));

                const contenidoOp = el('div', 'flex-1 min-w-0 space-y-1.5');
                if (op.texto_opcion) {
                    const txtDiv = el('div', 'text-xs sm:text-sm text-slate-800 dark:text-slate-100 leading-relaxed');
                    this.renderizarContenidoEnriquecidoSeguro(txtDiv, op.texto_opcion);
                    contenidoOp.appendChild(txtDiv);
                }
                const opImgUrl = this.resolverUrlImagen(op.imagen_url || op.ruta_imagen);
                if (opImgUrl) {
                    const opImg = document.createElement('img');
                    opImg.src = opImgUrl;
                    opImg.alt = 'Imagen de opción';
                    opImg.className = 'max-h-36 rounded-lg object-contain border border-slate-200 dark:border-slate-700';
                    contenidoOp.appendChild(opImg);
                }
                if (esOk) {
                    contenidoOp.appendChild(el('span', 'inline-block text-[10px] font-black uppercase text-emerald-700 dark:text-emerald-300', 'Respuesta correcta'));
                }

                cardOp.append(bullet, contenidoOp);
                opsWrap.appendChild(cardOp);
            });
            frag.appendChild(opsWrap);

            if (reactivoDatos.justificacion) {
                const justBox = el('div', 'p-3.5 rounded-xl bg-amber-50/70 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800 space-y-1');
                justBox.appendChild(el('span', 'text-[10px] font-black uppercase tracking-wider text-amber-800 dark:text-amber-300 block', 'Justificación Académica (Revisión)'));
                const justBody = el('div', 'text-xs text-slate-700 dark:text-slate-200 leading-relaxed');
                this.renderizarContenidoEnriquecidoSeguro(justBody, reactivoDatos.justificacion);
                justBox.appendChild(justBody);
                frag.appendChild(justBox);
            }

            contenedor.replaceChildren(frag);
        },

        renderizarPreviaWizardTab3() {
            const cont = document.getElementById('contenedorWizardVistaPrevia');
            if (!cont) return;

            const selAsig = document.getElementById('selectAsignaturaStem');
            const asigTxt = selAsig?.options?.[selAsig.selectedIndex]?.textContent || '';
            const rEdit = this.estado.reactivoEnEdicion;

            this.construirTarjetaExamen(cont, {
                clave: document.getElementById('editClave')?.value || 'BORRADOR-NUEVO',
                eje_etiqueta: rEdit?.eje_etiqueta || asigTxt || 'Reactivo STEM',
                nivel_dificultad: document.getElementById('editDificultad')?.value || 2,
                estado_etiqueta: rEdit?.estado_etiqueta || 'En Redacción',
                planteamiento: document.getElementById('editPlanteamiento')?.value || '',
                ruta_imagen: document.getElementById('editRutaImagen')?.value || '',
                justificacion: document.getElementById('editJustificacion')?.value || '',
                opciones: this.estado.opcionesModal || [],
            });
        },

        abrirVistaPreviaReactivo(clave) {
            const r = this.estado.reactivos.find((item) => item.clave === clave);
            if (!r) return;

            const tit = document.getElementById('tituloModalVistaPrevia');
            if (tit) tit.textContent = `Vista Previa de Examen · ${r.clave}`;
            const sub = document.getElementById('subtituloModalVistaPrevia');
            if (sub) sub.textContent = `${r.nombre_autor || 'Comité Académico'} · ${r.nombre_plantel_autor || r.clave_plantel_autor || 'Sede Central'}`;

            const cuerpo = document.getElementById('cuerpoVistaPreviaReactivo');
            this.construirTarjetaExamen(cuerpo, r);

            const accionesBox = document.getElementById('accionesWorkflowVistaPrevia');
            if (accionesBox) {
                const accFrag = document.createDocumentFragment();
                if (r.seccion === 'stem' && r.puede_enviar_revision) {
                    const btnRev = document.createElement('button');
                    btnRev.type = 'button';
                    btnRev.dataset.accion = 'transicionar-estado';
                    btnRev.dataset.clave = r.clave;
                    btnRev.dataset.estado = 'REVI';
                    btnRev.className = 'ri-btn ri-btn-secondary text-xs cursor-pointer';
                    btnRev.append(el('i', 'fas fa-paper-plane mr-1'), document.createTextNode('Enviar a Revisión'));
                    accFrag.appendChild(btnRev);
                }
                if (r.seccion === 'stem' && r.puede_aprobar) {
                    const btnApro = document.createElement('button');
                    btnApro.type = 'button';
                    btnApro.dataset.accion = 'transicionar-estado';
                    btnApro.dataset.clave = r.clave;
                    btnApro.dataset.estado = 'APRO';
                    btnApro.className = 'ri-btn ri-btn-primary text-xs cursor-pointer';
                    btnApro.append(el('i', 'fas fa-check-double mr-1'), document.createTextNode('Aprobar Reactivo'));
                    accFrag.appendChild(btnApro);
                }
                accionesBox.replaceChildren(accFrag);
            }

            document.getElementById('modalVistaPreviaReactivo')?.classList.remove('hidden');
        },

        cerrarVistaPreviaReactivo() {
            document.getElementById('modalVistaPreviaReactivo')?.classList.add('hidden');
        },

        cambiarPasoWizardReactivo(paso) {
            const p = [1, 2, 3].includes(Number(paso)) ? Number(paso) : 1;
            const p1 = document.getElementById('wizardPaso1Pregunta');
            const p2 = document.getElementById('wizardPaso2Respuestas');
            const p3 = document.getElementById('wizardPaso3Previa');

            if (p >= 2) {
                const txt = (document.getElementById('editPlanteamiento')?.value || '').trim();
                const img = (document.getElementById('editRutaImagen')?.value || '').trim();
                if (!txt && !img) {
                    this.notificar('Captura primero el planteamiento de la pregunta o una imagen en el Paso 1.', 'warning', 'Paso 1 requerido');
                    return;
                }
                const resBox = document.getElementById('resumenWizardPregunta');
                if (resBox) {
                    this.renderizarContenidoEnriquecidoSeguro(resBox, txt || '(Pregunta basada en imagen principal)');
                }
            }

            if (p === 3) {
                this.renderizarPreviaWizardTab3();
            }

            this.estado.pasoWizard = p;
            if (p1) p1.classList.toggle('hidden', p !== 1);
            if (p2) p2.classList.toggle('hidden', p !== 2);
            if (p3) p3.classList.toggle('hidden', p !== 3);

            document.querySelectorAll('#modalEdicionReactivo .reactivo-tab-btn').forEach((btn) => {
                const activo = Number(btn.dataset.paso || 1) === p;
                btn.className = `reactivo-tab-btn bs-tab ${activo ? 'bs-tab-active' : 'bs-tab-inactive'} whitespace-nowrap cursor-pointer`;
                btn.setAttribute('aria-selected', activo ? 'true' : 'false');
            });

            document.getElementById('btnWizardAnterior')?.classList.toggle('hidden', p === 1);
            document.getElementById('btnWizardSiguiente')?.classList.toggle('hidden', p === 3);
        },

        conmutarTipoPreguntaModal(tipo) {
            const chkEvidencia = document.getElementById('editRequiereEvidencia');
            if (chkEvidencia && tipo === 'ABI_JUS') {
                chkEvidencia.checked = true;
            }
            if (tipo === 'VER_FAL') {
                this.renderizarOpcionesModal([
                    { letra_opcion: 'A', texto_opcion: 'Verdadero', ruta_imagen: '', es_correcta: true },
                    { letra_opcion: 'B', texto_opcion: 'Falso', ruta_imagen: '', es_correcta: false }
                ]);
            }
        },

        conmutarEvidenciaImagenModal(checked) {
            const selTipo = document.getElementById('editTipoPregunta');
            if (checked && selTipo && selTipo.value !== 'ABI_JUS') {
                selTipo.value = 'ABI_JUS';
            } else if (!checked && selTipo && selTipo.value === 'ABI_JUS') {
                selTipo.value = 'OPC_UNI';
            }
        },

        actualizarControlesDistribucion() {
            const panelDist = document.getElementById('panelDistribucionEquitativa');
            if (panelDist) {
                panelDist.classList.toggle('hidden', this.estado.seccionActiva !== 'stem' || !this.estado.puedeDistribuir);
            }

            const selEje = document.getElementById('selectEjeDistribucion');
            if (selEje && Array.isArray(this.estado.catalogos.ejes)) {
                const actual = selEje.value || 'TODOS';
                const frag = document.createDocumentFragment();
                const optTodos = document.createElement('option');
                optTodos.value = 'TODOS';
                optTodos.textContent = 'Todos los ejes activos';
                frag.appendChild(optTodos);

                this.estado.catalogos.ejes.forEach((e) => {
                    const opt = document.createElement('option');
                    opt.value = String(e.codigo_eje || '').toUpperCase();
                    opt.textContent = String(e.nombre || this.nombreCortoEje(e.codigo_eje, e.nombre));
                    frag.appendChild(opt);
                });
                selEje.replaceChildren(frag);
                if (Array.from(selEje.options).some((o) => o.value === actual)) {
                    selEje.value = actual;
                }
            }

            const btnAsig = document.getElementById('btnSoloAsignadosBanco');
            if (btnAsig) {
                const visible = this.estado.seccionActiva === 'stem' && this.estado.puedeFiltrarAsignados;
                btnAsig.classList.toggle('hidden', !visible);
                if (visible) {
                    btnAsig.classList.toggle('ring-2', this.estado.soloAsignados);
                    btnAsig.classList.toggle('ring-amber-500', this.estado.soloAsignados);
                    btnAsig.setAttribute('aria-pressed', this.estado.soloAsignados ? 'true' : 'false');
                }
            }
        },

        toggleSoloAsignados() {
            this.estado.soloAsignados = !this.estado.soloAsignados;
            this.actualizarControlesDistribucion();
            this.cargarReactivosBanco('stem');
        },

        async distribuirEquitativamente() {
            const eje = document.getElementById('selectEjeDistribucion')?.value || 'TODOS';
            const incluirBorradores = Boolean(document.getElementById('chkIncluirBorradoresDist')?.checked);
            const btn = document.getElementById('btnDistribuirEquitativamente');
            const etiquetaEje = eje === 'TODOS' ? 'todos los ejes activos' : this.nombreCortoEje(eje, eje);

            const okConf = await this.confirmar(
                `¿Ejecutar la distribución equitativa 1 a 1 de reactivos pendientes en ${etiquetaEje}?`,
                'Distribución Equitativa'
            );
            if (!okConf) return;

            if (btn) btn.disabled = true;
            const baseUrl = window.BASE_URL || '';

            try {
                const res = await fetch(`${baseUrl}/dashboard/banco-reactivos/distribuir-equitativamente`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify({
                        codigo_eje: eje,
                        incluir_borradores: incluirBorradores
                    })
                });
                const data = await res.json().catch(() => null);
                if (!res.ok || !data?.success) {
                    throw new Error(data?.message || 'No fue posible ejecutar la distribución equitativa.');
                }

                this.notificar(data.message || 'Distribución completada.', 'success', 'Distribución Equitativa');
                await this.cargarResumenDistribucion(false);
                this.cargarReactivosBanco('stem');
            } catch (err) {
                this.notificar(err.message || 'Error al distribuir reactivos.', 'error', 'Error');
            } finally {
                if (btn) btn.disabled = false;
            }
        },

        async cargarResumenDistribucion(toggleSiAbierto = true) {
            const box = document.getElementById('resumenDistribucionBox');
            if (!box) return;
            if (toggleSiAbierto && !box.classList.contains('hidden')) {
                box.classList.add('hidden');
                return;
            }

            const eje = document.getElementById('selectEjeDistribucion')?.value || 'TODOS';
            const params = new URLSearchParams();
            if (eje && eje !== 'TODOS') {
                params.set('codigo_eje', eje);
            }
            const baseUrl = window.BASE_URL || '';

            try {
                const res = await fetch(`${baseUrl}/dashboard/banco-reactivos/resumen-distribucion?${params.toString()}`, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin'
                });
                const data = await res.json().catch(() => null);
                if (!res.ok || !data?.success) {
                    throw new Error(data?.message || 'No fue posible consultar el resumen de distribución.');
                }
                this.renderizarResumenDistribucion(data);
                box.classList.remove('hidden');
            } catch (err) {
                this.notificar(err.message || 'No se pudo cargar el resumen de carga.', 'warning', 'Aviso');
            }
        },

        renderizarResumenDistribucion(data) {
            const box = document.getElementById('resumenDistribucionBox');
            if (!box) return;

            const frag = document.createDocumentFragment();
            const totales = data?.totales || {};

            const headerStats = el('div', 'flex flex-wrap items-center gap-2 text-[11px]');
            headerStats.append(
                el('span', 'ri-badge ri-badge-primary font-bold', `Asignaciones registradas: ${totales.vigentes ?? 0}`),
                el('span', 'ri-badge ri-badge-gold font-bold', `En revisión sin asignar: ${totales.pendientes_sin_asignar ?? 0}`)
            );
            frag.appendChild(headerStats);

            const evaluadores = Array.isArray(data?.evaluadores) ? data.evaluadores : [];
            if (evaluadores.length === 0) {
                frag.appendChild(el('p', 'text-xs text-slate-600 dark:text-slate-300', 'Aún no hay evaluadores con carga asignada para el criterio seleccionado.'));
            } else {
                const grid = el('div', 'grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2');
                evaluadores.forEach((ev) => {
                    const card = el('div', 'p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/70 space-y-1 text-xs');
                    card.append(
                        el('div', 'font-bold text-slate-800 dark:text-white truncate', ev.nombre_evaluador || 'Docente Evaluador'),
                        el('div', 'text-[11px] text-teal-700 dark:text-teal-300 font-semibold', ev.nombre_eje || this.nombreCortoEje(ev.codigo_eje, ev.codigo_eje)),
                        el('div', 'flex items-center gap-2 text-[10.5px] text-slate-600 dark:text-slate-300', `Carga activa: ${ev.carga_activa ?? 0} · Aprobados: ${ev.aprobados ?? 0} · Total: ${ev.total_asignados ?? 0}`)
                    );
                    grid.appendChild(card);
                });
                frag.appendChild(grid);
            }

            box.replaceChildren(frag);
        },

        notificar(mensaje, tipo = 'info', titulo = 'Aviso Institucional') {
            if (typeof window.mostrarAvisoInstitucional === 'function') {
                window.mostrarAvisoInstitucional(mensaje, tipo, titulo);
            } else if (typeof window.appAlert === 'function') {
                window.appAlert(mensaje, tipo === 'danger' ? 'error' : tipo, titulo);
            }
        },

        confirmar(mensaje, titulo = 'Confirmación') {
            if (window.RetoIguana?.DashboardShell?.appConfirm) {
                return window.RetoIguana.DashboardShell.appConfirm(mensaje, titulo);
            }
            if (typeof window.appConfirm === 'function') {
                return window.appConfirm(mensaje, titulo);
            }
            return Promise.resolve(false);
        },

        escaparHtml(texto) {
            return String(texto ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }
    };

    window.RetoIguana.BancoReactivos = BancoReactivos;
    window.bancoState = BancoReactivos.estado;

    window.cambiarSeccionBanco = BancoReactivos.cambiarSeccionBanco.bind(BancoReactivos);
    window.renderizarFiltrosSubcategoria = BancoReactivos.renderizarFiltrosSubcategoria.bind(BancoReactivos);
    window.aplicarFiltroCategoria = BancoReactivos.aplicarFiltroCategoria.bind(BancoReactivos);
    window.recargarBancoReactivos = BancoReactivos.recargarBancoReactivos.bind(BancoReactivos);
    window.cargarReactivosBanco = BancoReactivos.cargarReactivosBanco.bind(BancoReactivos);
    window.renderizarTablaReactivos = BancoReactivos.renderizarTablaReactivos.bind(BancoReactivos);
    window.cambiarFilasPorPaginaReactivos = BancoReactivos.cambiarFilasPorPaginaReactivos.bind(BancoReactivos);
    window.irAPaginaReactivos = BancoReactivos.irAPaginaReactivos.bind(BancoReactivos);
    window.filtrarReactivosLocalmente = BancoReactivos.filtrarReactivosLocalmente.bind(BancoReactivos);
    window.conmutarEstadoReactivo = BancoReactivos.conmutarEstadoReactivo.bind(BancoReactivos);
    window.transicionarEstadoReactivo = BancoReactivos.transicionarEstadoReactivo.bind(BancoReactivos);
    window.abrirModalNuevoReactivo = BancoReactivos.abrirModalNuevoReactivo.bind(BancoReactivos);
    window.abrirModalEdicionReactivo = BancoReactivos.abrirModalEdicionReactivo.bind(BancoReactivos);
    window.abrirVistaPreviaReactivo = BancoReactivos.abrirVistaPreviaReactivo.bind(BancoReactivos);
    window.cerrarVistaPreviaReactivo = BancoReactivos.cerrarVistaPreviaReactivo.bind(BancoReactivos);
    window.cambiarTipoSeccionModal = BancoReactivos.cambiarTipoSeccionModal.bind(BancoReactivos);
    window.cerrarModalEdicionReactivo = BancoReactivos.cerrarModalEdicionReactivo.bind(BancoReactivos);
    window.dispararSelectorImagenPregunta = BancoReactivos.dispararSelectorImagenPregunta.bind(BancoReactivos);
    window.subirArchivoImagenPregunta = BancoReactivos.subirArchivoImagenPregunta.bind(BancoReactivos);
    window.actualizarPreviewImagenModal = BancoReactivos.actualizarPreviewImagenModal.bind(BancoReactivos);
    window.limpiarImagenModal = BancoReactivos.limpiarImagenModal.bind(BancoReactivos);
    window.guardarEdicionReactivo = BancoReactivos.guardarEdicionReactivo.bind(BancoReactivos);
    window.insertarEnPlanteamiento = BancoReactivos.insertarEnPlanteamiento.bind(BancoReactivos);
    window.insertarTablaMarkdown = BancoReactivos.insertarTablaMarkdown.bind(BancoReactivos);
    window.conmutarVistaPreviaMathJax = BancoReactivos.conmutarVistaPreviaMathJax.bind(BancoReactivos);
    window.actualizarPreviaEnTiempoReal = BancoReactivos.actualizarPreviaEnTiempoReal.bind(BancoReactivos);
    window.conmutarTipoPreguntaModal = BancoReactivos.conmutarTipoPreguntaModal.bind(BancoReactivos);
    window.conmutarEvidenciaImagenModal = BancoReactivos.conmutarEvidenciaImagenModal.bind(BancoReactivos);
    window.agregarNuevaOpcionModal = () => BancoReactivos.abrirModalCapturarRespuesta(-1);
    window.abrirModalCapturarRespuesta = BancoReactivos.abrirModalCapturarRespuesta.bind(BancoReactivos);
    window.cerrarModalCapturarRespuesta = BancoReactivos.cerrarModalCapturarRespuesta.bind(BancoReactivos);
    window.guardarRespuestaDesdeModal = BancoReactivos.guardarRespuestaDesdeModal.bind(BancoReactivos);
    window.eliminarRespuestaGrid = BancoReactivos.eliminarRespuestaGrid.bind(BancoReactivos);
    window.aplicarFormatoModalRespuesta = BancoReactivos.aplicarFormatoModalRespuesta.bind(BancoReactivos);
    window.actualizarPreviaModalRespuesta = BancoReactivos.actualizarPreviaModalRespuesta.bind(BancoReactivos);
    window.subirImagenModalRespuesta = BancoReactivos.subirImagenModalRespuesta.bind(BancoReactivos);
    window.actualizarPreviewImgModalRespuesta = BancoReactivos.actualizarPreviewImgModalRespuesta.bind(BancoReactivos);
    window.limpiarImagenModalRespuesta = BancoReactivos.limpiarImagenModalRespuesta.bind(BancoReactivos);
    window.cambiarPasoWizardReactivo = BancoReactivos.cambiarPasoWizardReactivo.bind(BancoReactivos);

    const mountBancoReactivos = () => {
        if (document.getElementById('contenedorBancoReactivos')) {
            BancoReactivos.inicializar('stem');
        }
    };

    if (window.RetoIguana?.DashboardShell?.registrarModulo) {
        window.RetoIguana.DashboardShell.registrarModulo('banco-reactivos', { mount: mountBancoReactivos });
        window.RetoIguana.DashboardShell.registrarModulo('reactivos', { mount: mountBancoReactivos });
        window.RetoIguana.DashboardShell.registrarModulo('eval-reactivos', { mount: mountBancoReactivos });
    }

    if (document.readyState === 'complete' || document.readyState === 'interactive') {
        setTimeout(mountBancoReactivos, 50);
    } else {
        document.addEventListener('DOMContentLoaded', mountBancoReactivos);
    }

})(window, document);
