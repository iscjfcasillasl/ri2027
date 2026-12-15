/**
 * @fileoverview Buscador Asíncrono de Planteles (EMS + Sede ITNN 18DIT0005W) - Evita volcar 13k <option> al DOM (PLA-124)
 */
(function (window, document) {
    'use strict';

    window.RetoIguana = window.RetoIguana || {};

    function montarBuscadorPlantel(config) {
        const input = typeof config.input === 'string' ? document.getElementById(config.input) : config.input;
        const hidden = typeof config.hidden === 'string' ? document.getElementById(config.hidden) : config.hidden;
        const listEl = typeof config.list === 'string' ? document.getElementById(config.list) : config.list;
        if (!input || !hidden || !listEl) return null;

        const incluirItnn = config.incluirItnn !== false;
        const baseUrl = (window.BASE_URL || '').replace(/\/+$/, '');
        let timer = null;
        let controller = null;

        function ocultar() {
            listEl.classList.add('hidden');
        }

        function seleccionar(plantel) {
            hidden.value = plantel.clave_plantel || '';
            input.value = plantel.clave_plantel
                ? `${plantel.clave_plantel} — ${plantel.nombre}`
                : '';
            ocultar();
            if (typeof config.onSelect === 'function') {
                config.onSelect(plantel);
            }
        }

        function renderLista(items) {
            while (listEl.firstChild) listEl.removeChild(listEl.firstChild);
            if (!Array.isArray(items) || items.length === 0) {
                const empty = document.createElement('div');
                empty.className = 'px-3 py-2.5 text-xs text-slate-500 dark:text-slate-400';
                empty.textContent = 'Sin coincidencias de planteles para la búsqueda.';
                listEl.appendChild(empty);
                listEl.classList.remove('hidden');
                return;
            }

            items.forEach((item) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'w-full text-left px-3 py-2 hover:bg-teal-50 dark:hover:bg-teal-900/30 border-b border-slate-100 dark:border-slate-800 last:border-b-0 flex flex-col gap-0.5 cursor-pointer';

                const top = document.createElement('div');
                top.className = 'flex items-center justify-between gap-2';

                const cct = document.createElement('span');
                cct.className = 'font-mono text-xs font-black text-teal-700 dark:text-teal-300';
                cct.textContent = item.clave_plantel || '';

                const sub = document.createElement('span');
                sub.className = 'text-[10px] font-bold px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300';
                sub.textContent = item.siglas_subsistema || item.codigo_subsistema || 'EMS';

                top.appendChild(cct);
                top.appendChild(sub);

                const nombre = document.createElement('div');
                nombre.className = 'text-xs font-semibold text-slate-800 dark:text-slate-200 truncate';
                nombre.textContent = item.nombre || '';

                const mun = document.createElement('div');
                mun.className = 'text-[10px] text-slate-500 dark:text-slate-400';
                mun.textContent = [item.municipio, item.estado].filter(Boolean).join(', ');

                btn.appendChild(top);
                btn.appendChild(nombre);
                if (mun.textContent) btn.appendChild(mun);

                btn.addEventListener('click', () => seleccionar(item));
                listEl.appendChild(btn);
            });

            listEl.classList.remove('hidden');
        }

        async function consultar(q) {
            if (controller) {
                try { controller.abort(); } catch (_) {}
            }
            controller = new AbortController();
            const qs = new URLSearchParams({
                q: q || '',
                incluir_itnn: incluirItnn ? '1' : '0',
                limit: '20',
            });
            try {
                const token = localStorage.getItem('jwt_token') || '';
                const headers = { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
                if (token) headers['Authorization'] = 'Bearer ' + token;
                const res = await fetch(`${baseUrl}/dashboard/planteles/buscar?${qs.toString()}`, {
                    headers,
                    credentials: 'same-origin',
                    signal: controller.signal,
                });
                if (!res.ok) return;
                const data = await res.json();
                renderLista(data.planteles || []);
            } catch (_) {}
        }

        input.addEventListener('focus', () => {
            consultar(input.value.includes('—') ? '' : input.value.trim());
        });

        input.addEventListener('input', () => {
            if (!input.value.includes('—')) {
                hidden.value = '';
            }
            clearTimeout(timer);
            timer = setTimeout(() => {
                consultar(input.value.trim());
            }, 220);
        });

        const docClick = (e) => {
            if (!input.contains(e.target) && !listEl.contains(e.target)) {
                ocultar();
            }
        };
        document.addEventListener('click', docClick);

        return {
            setPlantel(clave, nombre) {
                hidden.value = clave || '';
                input.value = clave ? (nombre ? `${clave} — ${nombre}` : clave) : '';
            },
            destroy() {
                document.removeEventListener('click', docClick);
                if (controller) try { controller.abort(); } catch (_) {}
            },
        };
    }

    window.RetoIguana.montarBuscadorPlantel = montarBuscadorPlantel;
})(window, document);
