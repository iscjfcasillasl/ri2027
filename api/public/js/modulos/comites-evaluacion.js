/**
 * Módulo SPA: Conformación de Comités de Evaluación por Convocatoria y Eje (SPEC-035).
 * 100 % CSP-safe: cero .innerHTML, cero inline handlers, DOM API puro.
 */
(function (window, document) {
    'use strict';

    const state = {
        convocatoria: '',
        convocatorias: [],
        ejes: [],
        cargos: [],
        integrantes: [],
        candidatos: [],
        puedeGestionar: false,
        bound: false,
    };

    function qs(id) {
        return document.getElementById(id);
    }

    function clearEl(el) {
        while (el && el.firstChild) el.removeChild(el.firstChild);
    }

    function el(tag, cls, text) {
        const n = document.createElement(tag);
        if (cls) n.className = cls;
        if (text !== undefined && text !== null) n.textContent = String(text);
        return n;
    }

    function setMsg(msg, isError = false) {
        const bar = qs('comiteStatusBar');
        if (!bar) return;
        if (!msg) {
            bar.classList.add('hidden');
            return;
        }
        bar.textContent = msg;
        bar.className = isError
            ? 'p-3 rounded-xl text-xs font-bold border border-rose-200 bg-rose-50 text-rose-900'
            : 'p-3 rounded-xl text-xs font-bold border border-teal-200 bg-teal-50 text-teal-900';
    }

    function rootEl() {
        return qs('moduloComitesEvaluacion');
    }

    function csrfToken() {
        return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    }

    function poblarSelects() {
        const selConv = qs('comiteFiltroConvocatoria');
        if (selConv) {
            const prev = selConv.value || state.convocatoria;
            clearEl(selConv);
            state.convocatorias.forEach((c) => {
                const opt = document.createElement('option');
                opt.value = c.codigo_convocatoria;
                const tag = Number(c.es_sandbox) === 1 ? ' [SANDBOX]' : (Number(c.activo) === 1 ? ' [VIGENTE]' : '');
                opt.textContent = `${c.codigo_convocatoria} — ${c.nombre}${tag}`;
                if (c.codigo_convocatoria === prev) opt.selected = true;
                selConv.appendChild(opt);
            });
        }

        const selFiltroEje = qs('comiteFiltroEje');
        if (selFiltroEje && selFiltroEje.options.length <= 2) {
            state.ejes.forEach((e) => {
                const opt = document.createElement('option');
                opt.value = e.codigo_eje;
                opt.textContent = `${e.codigo_eje} — ${e.nombre}`;
                selFiltroEje.appendChild(opt);
            });
        }

        const selEjeForm = qs('comiteEjeSelect');
        if (selEjeForm) {
            clearEl(selEjeForm);
            const optGen = document.createElement('option');
            optGen.value = '';
            optGen.textContent = 'Comité General (Sin eje específico)';
            selEjeForm.appendChild(optGen);
            state.ejes.forEach((e) => {
                const opt = document.createElement('option');
                opt.value = e.codigo_eje;
                opt.textContent = `${e.codigo_eje} — ${e.nombre}`;
                selEjeForm.appendChild(opt);
            });
        }

        const selCargo = qs('comiteCargoSelect');
        if (selCargo) {
            clearEl(selCargo);
            state.cargos.forEach((cg) => {
                const opt = document.createElement('option');
                opt.value = cg.cve_cargo_comite;
                opt.textContent = `${cg.nombre_cargo} (${cg.cve_tipo_comite})`;
                selCargo.appendChild(opt);
            });
        }

        const selPers = qs('comitePersonaSelect');
        if (selPers) {
            clearEl(selPers);
            state.candidatos.forEach((p) => {
                const opt = document.createElement('option');
                opt.value = p.curp;
                opt.textContent = `${p.nombre_completo || p.curp} · ${p.codigo_rol} (${p.clave_plantel || 'ITNN'})`;
                selPers.appendChild(opt);
            });
        }
    }

    function renderTabla() {
        const tbody = qs('comiteTablaBody');
        if (!tbody) return;
        clearEl(tbody);

        const filtroTxt = (qs('comiteBuscarInput')?.value || '').trim().toLowerCase();
        const filtrados = state.integrantes.filter((row) => {
            if (!filtroTxt) return true;
            const hay = `${row.integrante_nombre_completo || ''} ${row.curp || ''} ${row.nombre_cargo || ''} ${row.nombre_eje || ''} ${row.nombre_plantel_origen || ''}`.toLowerCase();
            return hay.includes(filtroTxt);
        });

        const activos = state.integrantes.filter((r) => Number(r.es_activo) === 1);
        const gral = activos.filter((r) => !r.codigo_eje);
        const porEje = activos.filter((r) => Boolean(r.codigo_eje));
        if (qs('comiteKpiActivos')) qs('comiteKpiActivos').textContent = String(activos.length);
        if (qs('comiteKpiGeneral')) qs('comiteKpiGeneral').textContent = String(gral.length);
        if (qs('comiteKpiPorEje')) qs('comiteKpiPorEje').textContent = String(porEje.length);

        if (filtrados.length === 0) {
            const tr = document.createElement('tr');
            const td = el('td', 'px-4 py-8 text-center text-slate-500', 'No hay integrantes registrados para el filtro seleccionado.');
            td.colSpan = 6;
            tr.appendChild(td);
            tbody.appendChild(tr);
            return;
        }

        filtrados.forEach((row) => {
            const tr = document.createElement('tr');
            tr.className = 'hover:bg-slate-50/70 dark:hover:bg-slate-800/40';

            const td1 = document.createElement('td');
            td1.className = 'px-4 py-3';
            td1.appendChild(el('div', 'font-bold text-slate-900 dark:text-white', row.integrante_nombre_completo || row.curp));
            td1.appendChild(el('div', 'text-[11px] font-mono text-slate-500', `${row.curp} · ${row.codigo_rol_usuario || 'COMITÉ'}`));
            tr.appendChild(td1);

            const td2 = document.createElement('td');
            td2.className = 'px-4 py-3';
            td2.appendChild(el('div', 'font-bold text-slate-800 dark:text-slate-100', row.nombre_cargo || row.cve_cargo_comite));
            td2.appendChild(el('div', 'text-[11px] text-slate-500', row.departamento_adscripcion || ''));
            tr.appendChild(td2);

            const td3 = document.createElement('td');
            td3.className = 'px-4 py-3';
            td3.appendChild(el(
                'span',
                row.codigo_eje ? 'ri-badge ri-badge-accent text-[10px] font-bold' : 'ri-badge ri-badge-primary text-[10px] font-bold',
                row.codigo_eje ? `${row.codigo_eje} · ${row.nombre_eje}` : 'Comité General'
            ));
            tr.appendChild(td3);

            const td4 = document.createElement('td');
            td4.className = 'px-4 py-3';
            td4.appendChild(el('div', 'font-semibold text-slate-700 dark:text-slate-200', row.nombre_plantel_origen || 'ITNN'));
            td4.appendChild(el('div', 'text-[10.5px] font-mono text-slate-500', row.clave_plantel_origen || '18DIT0005W'));
            tr.appendChild(td4);

            const td5 = document.createElement('td');
            td5.className = 'px-4 py-3 text-center';
            const activo = Number(row.es_activo) === 1;
            td5.appendChild(el(
                'span',
                activo ? 'ri-badge ri-badge-success text-[10px] font-bold' : 'ri-badge ri-badge-muted text-[10px]',
                activo ? 'Activo' : 'Inactivo'
            ));
            tr.appendChild(td5);

            const td6 = document.createElement('td');
            td6.className = 'px-4 py-3 text-right';
            if (state.puedeGestionar) {
                const wrap = el('div', 'inline-flex items-center gap-1.5');
                const btnEdit = el('button', 'inline-flex items-center justify-center w-8 h-8 rounded-lg border border-slate-300 dark:border-slate-600 text-slate-700 dark:text-slate-200 hover:bg-slate-100 cursor-pointer', '✎');
                btnEdit.type = 'button';
                btnEdit.title = 'Editar integrante';
                btnEdit.setAttribute('aria-label', 'Editar integrante');
                btnEdit.addEventListener('click', () => abrirFormEdicion(row));
                wrap.appendChild(btnEdit);

                if (activo) {
                    const btnDel = el('button', 'inline-flex items-center justify-center w-8 h-8 rounded-lg border border-rose-300 text-rose-700 hover:bg-rose-50 cursor-pointer', '×');
                    btnDel.type = 'button';
                    btnDel.title = 'Desactivar integrante';
                    btnDel.setAttribute('aria-label', 'Desactivar integrante');
                    btnDel.addEventListener('click', () => desactivarIntegrante(row));
                    wrap.appendChild(btnDel);
                }
                td6.appendChild(wrap);
            } else {
                td6.appendChild(el('span', 'text-[11px] text-slate-400', 'Solo consulta'));
            }
            tr.appendChild(td6);

            tbody.appendChild(tr);
        });
    }

    function abrirFormEdicion(row = null) {
        const card = qs('comiteFormCard');
        if (!card) return;
        card.classList.remove('hidden');
        if (row) {
            if (qs('comiteFormTitulo')) qs('comiteFormTitulo').textContent = `Editar Integrante: ${row.integrante_nombre_completo}`;
            if (qs('comitePersonaSelect')) qs('comitePersonaSelect').value = row.curp;
            if (qs('comiteCargoSelect')) qs('comiteCargoSelect').value = row.cve_cargo_comite;
            if (qs('comiteEjeSelect')) qs('comiteEjeSelect').value = row.codigo_eje || '';
            if (qs('comiteGradoInput')) qs('comiteGradoInput').value = row.grado_academico || 'M.C.';
            if (qs('comiteDeptoInput')) qs('comiteDeptoInput').value = row.departamento_adscripcion || '';
            if (qs('comiteOrdenInput')) qs('comiteOrdenInput').value = String(row.orden_firma || 1);
        } else {
            if (qs('comiteFormTitulo')) qs('comiteFormTitulo').textContent = 'Registrar Integrante del Comité';
            if (qs('comiteEjeSelect')) qs('comiteEjeSelect').value = '';
            if (qs('comiteOrdenInput')) qs('comiteOrdenInput').value = String(state.integrantes.length + 1);
        }
    }

    async function cargarDatos() {
        const root = rootEl();
        if (!root) return;
        state.puedeGestionar = root.dataset.puedeGestionar === '1';

        const url = new URL(root.dataset.apiDatos, window.location.origin);
        const conv = qs('comiteFiltroConvocatoria')?.value || state.convocatoria || '';
        const eje = qs('comiteFiltroEje')?.value || 'TODOS';
        if (conv) url.searchParams.set('convocatoria', conv);
        if (eje && eje !== 'TODOS') url.searchParams.set('eje', eje);

        try {
            const res = await fetch(url.toString(), { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
            const data = await res.json();
            if (!res.ok || !data.success) throw new Error(data.message || 'Error al cargar comités.');

            state.convocatoria = data.convocatoria_activa || conv;
            state.convocatorias = data.convocatorias || [];
            state.ejes = data.ejes || [];
            state.cargos = data.cargos || [];
            state.integrantes = data.integrantes || [];
            state.candidatos = data.candidatos || [];
            state.puedeGestionar = Boolean(data.puede_gestionar);

            poblarSelects();
            renderTabla();
        } catch (err) {
            setMsg(err.message || 'No se pudieron cargar los comités de evaluación.', true);
        }
    }

    async function guardarIntegrante(ev) {
        ev.preventDefault();
        const root = rootEl();
        if (!root) return;
        const payload = {
            cve_convocatoria: qs('comiteFiltroConvocatoria')?.value || state.convocatoria,
            curp: qs('comitePersonaSelect')?.value || '',
            cve_cargo_comite: qs('comiteCargoSelect')?.value || '',
            codigo_eje: qs('comiteEjeSelect')?.value || null,
            grado_academico: qs('comiteGradoInput')?.value || 'M.C.',
            departamento_adscripcion: qs('comiteDeptoInput')?.value || 'Comité Evaluador ITNN',
            orden_firma: Number(qs('comiteOrdenInput')?.value || 1),
            es_activo: true,
        };

        try {
            const res = await fetch(root.dataset.apiGuardar, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken(),
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify(payload),
            });
            const data = await res.json();
            if (!res.ok || !data.success) throw new Error(data.message || 'No se pudo guardar el integrante.');
            qs('comiteFormCard')?.classList.add('hidden');
            setMsg(data.message || 'Integrante guardado correctamente.');
            await cargarDatos();
        } catch (err) {
            setMsg(err.message || 'Error al guardar integrante.', true);
        }
    }

    async function desactivarIntegrante(row) {
        const root = rootEl();
        if (!root) return;
        try {
            const res = await fetch(root.dataset.apiDesactivar, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken(),
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({
                    cve_convocatoria: row.cve_convocatoria,
                    curp: row.curp,
                    cve_cargo_comite: row.cve_cargo_comite,
                }),
            });
            const data = await res.json();
            if (!res.ok || !data.success) throw new Error(data.message || 'No se pudo desactivar.');
            setMsg(data.message || 'Integrante desactivado.');
            await cargarDatos();
        } catch (err) {
            setMsg(err.message || 'Error al desactivar integrante.', true);
        }
    }

    function mount() {
        const root = rootEl();
        if (!root) return;
        if (root.dataset.comiteBound !== '1') {
            root.dataset.comiteBound = '1';
            root.addEventListener('click', (ev) => {
                const btn = ev.target.closest('[data-comite-action]');
                if (!btn) return;
                const act = btn.getAttribute('data-comite-action');
                if (act === 'abrir-form') abrirFormEdicion(null);
                else if (act === 'cerrar-form') qs('comiteFormCard')?.classList.add('hidden');
                else if (act === 'refresh') cargarDatos();
            });
            qs('comiteFiltroConvocatoria')?.addEventListener('change', () => {
                state.convocatoria = qs('comiteFiltroConvocatoria')?.value || '';
                cargarDatos();
            });
            qs('comiteFiltroEje')?.addEventListener('change', cargarDatos);
            qs('comiteBuscarInput')?.addEventListener('input', renderTabla);
            qs('formComiteIntegrante')?.addEventListener('submit', guardarIntegrante);
        }
        cargarDatos();
    }

    if (window.RetoIguana?.DashboardShell?.registrarModulo) {
        window.RetoIguana.DashboardShell.registrarModulo('comites-evaluacion', { mount });
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', mount);
    } else {
        mount();
    }
})(window, document);
