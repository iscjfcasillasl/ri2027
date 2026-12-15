/**
 * Reto Iguana ITNN — Motor Global Multi-Instancia de Búsqueda Unificada SEPOMEX Omnibox (PLA-148 / PLA-149 / PLA-152)
 * Opera en un solo campo por código postal o "Localidad, Municipio, Estado" separados por coma.
 * 100 % CSP-safe (cero handlers inline, cero innerHTML XSS).
 */
(function (window, document) {
    'use strict';

    window.RetoIguana = window.RetoIguana || {};

    const instancias = new Map();
    const callbacksGlobales = [];
    const callbacksPorPrefijo = new Map();
    let clickFueraInstalado = false;

    function baseUrl() {
        return (window.BASE_URL || window.baseUrlEms || '').replace(/\/+$/, '');
    }

    function resolverElementoDestino(ref) {
        const selector = String(ref || '').trim();
        if (!selector) return null;
        if (/^[A-Za-z0-9_-]+$/.test(selector)) {
            return document.getElementById(selector);
        }
        try {
            return document.querySelector(selector);
        } catch (_) {
            return document.getElementById(selector);
        }
    }

    function asignarValorDestino(selector, valor) {
        const el = resolverElementoDestino(selector);
        if (!el) return;
        const val = String(valor ?? '');
        if ('value' in el) {
            el.value = val;
            el.dispatchEvent(new Event('input', { bubbles: true }));
            el.dispatchEvent(new Event('change', { bubbles: true }));
        } else {
            el.textContent = val;
        }
    }

    function construirDetalleItem(item, fallbackCp = '', fallbackId = '', fallbackDesc = '') {
        const idAsent = String(item?.id_asentamiento || item?.id || fallbackId || '').trim();
        const cp = String(item?.codigo_postal || fallbackCp || '').trim();
        const nom = String(item?.asentamiento || item?.nombre_asentamiento || '').trim().toUpperCase();
        const tipo = String(item?.tipo_asentamiento || 'COLONIA').trim().toUpperCase();
        const localidadBase = String(item?.ciudad || item?.localidad || item?.asentamiento || item?.municipio || '').trim().toUpperCase();
        const mun = String(item?.municipio || '').trim().toUpperCase();
        const est = String(item?.estado || '').trim().toUpperCase();
        const desc = item?.descripcion_completa
            ? String(item.descripcion_completa).trim().toUpperCase()
            : (fallbackDesc
                ? String(fallbackDesc).trim().toUpperCase()
                : ([
                    nom ? `${nom} (${tipo})` : '',
                    localidadBase,
                    mun && mun !== localidadBase ? mun : '',
                    est,
                    cp ? `CP ${cp}` : ''
                ].filter(Boolean).join(' · ') || `CP ${cp || '—'}`));

        return {
            id_asentamiento: idAsent,
            codigo_postal: cp,
            localidad: nom || localidadBase,
            tipo_asentamiento: tipo,
            municipio: mun,
            estado: est,
            resumen: desc
        };
    }

    function instalarClickFuera() {
        if (clickFueraInstalado) return;
        clickFueraInstalado = true;
        document.addEventListener('click', (event) => {
            instancias.forEach((inst) => {
                if (!inst.els.root.contains(event.target)) {
                    inst.cerrarResultados();
                }
            });
        });
    }

    function crearInstancia(root) {
        const prefix = root.getAttribute('data-sepomex-prefix') || ('sep_' + Math.random().toString(36).slice(2, 8));
        const els = {
            root,
            resumenWrap: root.querySelector('[data-sepomex-resumen-wrap]'),
            resumenId: root.querySelector('[data-sepomex-resumen-id]'),
            resumenTexto: root.querySelector('[data-sepomex-resumen-texto]'),
            btnCambiar: root.querySelector('[data-sepomex-btn-cambiar]'),
            buscador: root.querySelector('[data-sepomex-buscador]'),
            inputQuery: root.querySelector('[data-sepomex-query]'),
            btnBuscar: root.querySelector('[data-sepomex-btn-buscar]'),
            resultados: root.querySelector('[data-sepomex-resultados]'),
            estadoMsg: root.querySelector('[data-sepomex-estado-msg]'),
            hiddenAsent: root.querySelector('[data-sepomex-hidden-asent]'),
            hiddenCp: root.querySelector('[data-sepomex-hidden-cp]'),
        };

        let debounceTimer = null;
        let ultimaLista = [];
        let indiceActivo = -1;
        let estadoActual = {
            id_asentamiento: (els.hiddenAsent?.value || '').trim(),
            codigo_postal: (els.hiddenCp?.value || '').trim(),
            localidad: '',
            tipo_asentamiento: '',
            municipio: '',
            estado: '',
            resumen: (els.resumenTexto?.textContent || '').trim()
        };

        function sincronizarCompaneros(detalle) {
            const syncColonia = root.getAttribute('data-sepomex-sync-colonia');
            const syncMunicipio = root.getAttribute('data-sepomex-sync-municipio');
            const syncEstado = root.getAttribute('data-sepomex-sync-estado');
            const syncResumen = root.getAttribute('data-sepomex-sync-resumen');

            if (syncColonia) asignarValorDestino(syncColonia, detalle.localidad || '');
            if (syncMunicipio) asignarValorDestino(syncMunicipio, detalle.municipio || '');
            if (syncEstado) asignarValorDestino(syncEstado, detalle.estado || '');
            if (syncResumen) asignarValorDestino(syncResumen, detalle.resumen || '');
        }

        function notificarSeleccion(detalle) {
            const evento = new CustomEvent('sepomex:seleccionado', {
                bubbles: true,
                detail: { ...detalle, prefix }
            });
            root.dispatchEvent(evento);

            const listaPrefijo = callbacksPorPrefijo.get(prefix) || [];
            listaPrefijo.forEach((cb) => {
                try { cb({ ...detalle, prefix }, api); } catch (_) {}
            });
            callbacksGlobales.forEach((cb) => {
                try { cb({ ...detalle, prefix }, api); } catch (_) {}
            });
        }

        function cerrarResultados() {
            indiceActivo = -1;
            if (els.resultados) {
                els.resultados.classList.add('hidden');
            }
            els.inputQuery?.setAttribute('aria-expanded', 'false');
        }

        function mostrarModoBuscador() {
            els.resumenWrap?.classList.add('hidden');
            els.buscador?.classList.remove('hidden');
            if (els.inputQuery && !els.inputQuery.value && estadoActual.codigo_postal) {
                els.inputQuery.value = estadoActual.codigo_postal;
            }
            setTimeout(() => els.inputQuery?.focus(), 40);
        }

        function aplicarSeleccion(detalle, emitirEvento = true) {
            estadoActual = { ...detalle };

            if (els.hiddenAsent) {
                els.hiddenAsent.value = detalle.id_asentamiento || '';
                els.hiddenAsent.dispatchEvent(new Event('change', { bubbles: true }));
            }
            if (els.hiddenCp) {
                els.hiddenCp.value = detalle.codigo_postal || '';
                els.hiddenCp.dispatchEvent(new Event('change', { bubbles: true }));
            }
            if (els.resumenId) els.resumenId.textContent = detalle.id_asentamiento || '—';
            if (els.resumenTexto) els.resumenTexto.textContent = (detalle.resumen || `CP ${detalle.codigo_postal || '—'}`).toUpperCase();

            sincronizarCompaneros(detalle);
            cerrarResultados();
            els.buscador?.classList.add('hidden');
            els.resumenWrap?.classList.remove('hidden');

            if (emitirEvento) {
                notificarSeleccion(detalle);
            }
        }

        function mostrarResumen(idAsent, cp, descripcion, detalleOpcional = null) {
            const detalle = detalleOpcional
                ? { ...detalleOpcional }
                : construirDetalleItem(null, cp, idAsent, descripcion);
            aplicarSeleccion(detalle, Boolean(detalleOpcional));
        }

        function limpiar() {
            ultimaLista = [];
            indiceActivo = -1;
            estadoActual = {
                id_asentamiento: '',
                codigo_postal: '',
                localidad: '',
                tipo_asentamiento: '',
                municipio: '',
                estado: '',
                resumen: ''
            };
            if (els.hiddenAsent) els.hiddenAsent.value = '';
            if (els.hiddenCp) els.hiddenCp.value = '';
            if (els.resumenId) els.resumenId.textContent = '—';
            if (els.resumenTexto) els.resumenTexto.textContent = '—';
            if (els.inputQuery) els.inputQuery.value = '';
            if (els.resultados) {
                els.resultados.textContent = '';
                els.resultados.classList.add('hidden');
            }
            if (els.estadoMsg) {
                els.estadoMsg.textContent = 'Ingresa un C.P. de 5 dígitos o escribe Localidad, Municipio, Estado separados por coma.';
            }
            sincronizarCompaneros(estadoActual);
            els.resumenWrap?.classList.add('hidden');
            els.buscador?.classList.remove('hidden');
            els.inputQuery?.setAttribute('aria-expanded', 'false');
        }

        function resaltarOpcion(nuevoIndice) {
            if (!els.resultados) return;
            const opciones = Array.from(els.resultados.querySelectorAll('.ri-sepomex-item'));
            if (opciones.length === 0) {
                indiceActivo = -1;
                return;
            }
            if (nuevoIndice < 0) nuevoIndice = opciones.length - 1;
            if (nuevoIndice >= opciones.length) nuevoIndice = 0;
            indiceActivo = nuevoIndice;

            opciones.forEach((btn, idx) => {
                const activo = idx === indiceActivo;
                btn.setAttribute('aria-selected', activo ? 'true' : 'false');
                btn.classList.toggle('bg-slate-100', activo);
                btn.classList.toggle('dark:bg-slate-800', activo);
                if (activo) {
                    btn.scrollIntoView({ block: 'nearest' });
                }
            });
        }

        function renderizarResultados(lista) {
            if (!els.resultados) return;
            els.resultados.textContent = '';
            indiceActivo = -1;
            ultimaLista = Array.isArray(lista) ? lista : [];

            if (ultimaLista.length === 0) {
                els.resultados.classList.add('hidden');
                els.inputQuery?.setAttribute('aria-expanded', 'false');
                if (els.estadoMsg) {
                    els.estadoMsg.textContent = 'Sin coincidencias. Prueba con C.P. (ej. 63600) o Localidad, Municipio, Estado (ej. Centro, Tepic, Nayarit).';
                }
                return;
            }

            const ordenados = ultimaLista.slice().sort((a, b) =>
                String(a.asentamiento || a.nombre_asentamiento || '').localeCompare(
                    String(b.asentamiento || b.nombre_asentamiento || ''),
                    'es'
                )
            );

            ordenados.forEach((item, idx) => {
                const detalle = construirDetalleItem(item);
                const ciudad = String(item.ciudad || item.localidad || item.municipio || '').toUpperCase();

                const btn = document.createElement('button');
                btn.type = 'button';
                btn.id = `${prefix}_sepomex_opt_${idx}`;
                btn.setAttribute('role', 'option');
                btn.setAttribute('aria-selected', 'false');
                btn.className = 'ri-sepomex-item';

                const left = document.createElement('span');
                left.className = 'min-w-0';
                const strong = document.createElement('span');
                strong.className = 'font-black block text-slate-800 dark:text-slate-100 truncate';
                strong.textContent = `${detalle.localidad} (${detalle.tipo_asentamiento})`;
                const sub = document.createElement('span');
                sub.className = 'text-[10.5px] font-semibold text-slate-500 dark:text-slate-400 block truncate';
                sub.textContent = `${ciudad}${detalle.municipio && detalle.municipio !== ciudad ? ', ' + detalle.municipio : ''}, ${detalle.estado}`;
                left.appendChild(strong);
                left.appendChild(sub);

                const badge = document.createElement('span');
                badge.className = 'ri-badge ri-badge-accent font-mono shrink-0';
                badge.textContent = `CP ${detalle.codigo_postal}`;

                btn.appendChild(left);
                btn.appendChild(badge);
                btn.addEventListener('click', () => {
                    aplicarSeleccion(detalle, true);
                });

                els.resultados.appendChild(btn);
            });

            els.resultados.hidden = false;
            els.resultados.classList.remove('hidden');
            els.inputQuery?.setAttribute('aria-expanded', 'true');
            if (els.estadoMsg) {
                els.estadoMsg.textContent = `${ordenados.length} asentamiento(s) encontrado(s). Haz clic o usa las flechas y Enter para seleccionar.`;
            }
        }

        async function ejecutarBusqueda() {
            const raw = (els.inputQuery?.value || '').trim();
            if (raw.length < 2) {
                if (els.estadoMsg) {
                    els.estadoMsg.textContent = 'Ingresa al menos 2 caracteres (C.P. o Localidad, Municipio, Estado).';
                }
                return;
            }

            if (els.estadoMsg) els.estadoMsg.textContent = 'Consultando catálogo SEPOMEX...';

            try {
                const params = new URLSearchParams();
                params.set('q', raw);
                params.set('limite', '40');

                const res = await fetch(`${baseUrl()}/dashboard/ubicaciones/buscar?${params.toString()}`, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
                const data = await res.json().catch(() => null);
                renderizarResultados(Array.isArray(data?.resultados) ? data.resultados : []);
            } catch (_) {
                if (els.estadoMsg) els.estadoMsg.textContent = 'Error de conexión al consultar SEPOMEX.';
            }
        }

        async function hidratar(datos = {}) {
            const cp = String(datos.codigo_postal || '').trim();
            const idAsent = String(datos.id_asentamiento || '').trim();
            const resumen = String(datos.resumen || '').trim();

            if (!cp && !idAsent) {
                limpiar();
                return;
            }

            if (resumen) {
                const detalle = construirDetalleItem(datos, cp, idAsent, resumen);
                aplicarSeleccion(detalle, false);
                return;
            }

            if (/^\d{5}$/.test(cp)) {
                try {
                    const res = await fetch(`${baseUrl()}/dashboard/ubicaciones/buscar?q=${encodeURIComponent(cp)}&limite=40`, {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                    });
                    const data = await res.json().catch(() => null);
                    const lista = Array.isArray(data?.resultados) ? data.resultados : [];
                    const match = lista.find((r) => String(r.id_asentamiento) === idAsent) || lista[0] || null;
                    if (match) {
                        aplicarSeleccion(construirDetalleItem(match, cp, idAsent), false);
                        return;
                    }
                } catch (_) {}
            }

            aplicarSeleccion(construirDetalleItem(datos, cp, idAsent, `CP ${cp}${idAsent ? ' · ID ' + idAsent : ''}`), false);
        }

        function obtenerEstado() {
            const idAsent = (els.hiddenAsent?.value || estadoActual.id_asentamiento || '').trim();
            const cp = (els.hiddenCp?.value || estadoActual.codigo_postal || '').trim();
            return {
                prefix,
                ...estadoActual,
                id_asentamiento: idAsent,
                codigo_postal: cp,
                resuelto: Boolean(idAsent || cp)
            };
        }

        // Enlazar eventos sin handlers inline
        els.btnCambiar?.addEventListener('click', mostrarModoBuscador);
        els.btnBuscar?.addEventListener('click', ejecutarBusqueda);

        els.inputQuery?.addEventListener('focus', () => {
            if (ultimaLista.length > 0 && els.resultados) {
                els.resultados.hidden = false;
                els.resultados.classList.remove('hidden');
                els.inputQuery?.setAttribute('aria-expanded', 'true');
            }
        });

        els.inputQuery?.addEventListener('input', () => {
            const up = els.inputQuery.value.toUpperCase();
            if (els.inputQuery.value !== up) els.inputQuery.value = up;
            if (debounceTimer) clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => {
                if (els.inputQuery.value.trim().length >= 2) {
                    ejecutarBusqueda();
                } else {
                    cerrarResultados();
                }
            }, 260);
        });

        els.inputQuery?.addEventListener('keydown', (e) => {
            const visible = els.resultados && !els.resultados.classList.contains('hidden');
            if (e.key === 'ArrowDown' && visible) {
                e.preventDefault();
                resaltarOpcion(indiceActivo + 1);
            } else if (e.key === 'ArrowUp' && visible) {
                e.preventDefault();
                resaltarOpcion(indiceActivo - 1);
            } else if (e.key === 'Enter') {
                e.preventDefault();
                if (visible && indiceActivo >= 0) {
                    const opciones = els.resultados.querySelectorAll('.ri-sepomex-item');
                    if (opciones[indiceActivo]) {
                        opciones[indiceActivo].click();
                        return;
                    }
                }
                ejecutarBusqueda();
            } else if (e.key === 'Escape') {
                cerrarResultados();
            }
        });

        // Resolver resumen completo si inicia con CP+ID sin texto descriptivo
        const initCp = (els.hiddenCp?.value || '').trim();
        const initId = (els.hiddenAsent?.value || '').trim();
        if (initCp && initId && (els.resumenTexto?.textContent || '').includes('UBICACIÓN REGISTRADA')) {
            hidratar({ codigo_postal: initCp, id_asentamiento: initId });
        }

        instalarClickFuera();

        const api = {
            prefix,
            els,
            hidratar,
            limpiar,
            mostrarModoBuscador,
            mostrarResumen,
            ejecutarBusqueda,
            cerrarResultados,
            obtenerEstado
        };
        instancias.set(prefix, api);
        root.dataset.sepomexBound = '1';
        return api;
    }

    const SepomexUnificado = {
        init(container = document) {
            const scope = container || document;
            const roots = [];
            if (typeof scope.matches === 'function' && scope.matches('[data-ri-sepomex-root="1"]')) {
                roots.push(scope);
            }
            if (typeof scope.querySelectorAll === 'function') {
                scope.querySelectorAll('[data-ri-sepomex-root="1"]').forEach((r) => roots.push(r));
            }
            roots.forEach((root) => {
                if (root.dataset.sepomexBound === '1') {
                    const p = root.getAttribute('data-sepomex-prefix');
                    if (p && instancias.has(p)) return;
                }
                crearInstancia(root);
            });
        },
        initTodo(container = document) {
            return this.init(container);
        },
        obtener(prefix) {
            const el = document.querySelector(`[data-ri-sepomex-root="1"][data-sepomex-prefix="${prefix}"]`);
            if (!el) return null;
            const existente = instancias.get(prefix);
            if (!existente || existente.els.root !== el) {
                return crearInstancia(el);
            }
            return existente;
        },
        hidratar(prefix, datos) {
            const inst = this.obtener(prefix);
            if (inst) return inst.hidratar(datos);
            return Promise.resolve();
        },
        limpiar(prefix) {
            const inst = this.obtener(prefix);
            if (inst) inst.limpiar();
        },
        obtenerEstado(prefix) {
            const inst = this.obtener(prefix);
            return inst ? inst.obtenerEstado() : null;
        },
        registrarCallback(prefixOCallback, callbackOpcional) {
            if (typeof prefixOCallback === 'function') {
                callbacksGlobales.push(prefixOCallback);
                return;
            }
            const prefix = String(prefixOCallback || '').trim();
            if (!prefix || typeof callbackOpcional !== 'function') return;
            const actual = callbacksPorPrefijo.get(prefix) || [];
            actual.push(callbackOpcional);
            callbacksPorPrefijo.set(prefix, actual);
        }
    };

    window.RetoIguana.SepomexUnificado = SepomexUnificado;
    window.SepomexUnificado = SepomexUnificado;

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => SepomexUnificado.init(document));
    } else {
        SepomexUnificado.init(document);
    }
})(window, document);
