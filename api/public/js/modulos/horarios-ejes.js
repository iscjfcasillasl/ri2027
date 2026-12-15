/**
 * Gestión desacoplada de Ventanas de Aplicación (Global/Plantel/Eje)
 * y Catálogo de Ejes Temáticos de Evaluación (PLA-134).
 */
(function (window, document) {
    'use strict';

    window.RetoIguana = window.RetoIguana || {};

    const obtenerCsrf = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    const postJson = async (ruta, payload) => {
        const base = (window.BASE_URL || '').replace(/\/+$/, '');
        const res = await fetch(base + ruta, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': obtenerCsrf(),
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify(payload)
        });
        const data = await res.json().catch(() => ({}));
        return { ok: res.ok, status: res.status, data };
    };

    const recargarHorarios = () => {
        if (typeof window.cargarModuloAsincrono === 'function') {
            window.cargarModuloAsincrono('horarios');
        } else {
            window.location.reload();
        }
    };

    const activarTab = (root, tabName) => {
        const panelWin = root.querySelector('#tabHorariosVentanas');
        const panelEjes = root.querySelector('#tabHorariosEjes');
        if (panelWin) panelWin.classList.toggle('hidden', tabName !== 'ventanas');
        if (panelEjes) panelEjes.classList.toggle('hidden', tabName !== 'ejes');

        root.querySelectorAll('[data-horarios-tab]').forEach((btn) => {
            const activo = btn.getAttribute('data-horarios-tab') === tabName;
            btn.setAttribute('aria-selected', activo ? 'true' : 'false');
            btn.className = 'horarios-wiz-tab bs-tab whitespace-nowrap ' + (activo ? 'bs-tab-active' : 'bs-tab-inactive');
        });
    };

    const HorariosEjes = {
        inicializar(rootEl) {
            const root = rootEl || document.getElementById('moduloHorariosEjes');
            if (!root || root.dataset.boundHorarios === '1') return;
            root.dataset.boundHorarios = '1';

            root.addEventListener('click', async (ev) => {
                const tabBtn = ev.target.closest('[data-horarios-tab]');
                if (tabBtn) {
                    activarTab(root, tabBtn.getAttribute('data-horarios-tab'));
                    return;
                }

                const btnLimpiarWin = ev.target.closest('#btnLimpiarFormVentana');
                if (btnLimpiarWin) {
                    root.querySelector('#formGestionVentana')?.reset();
                    const cod = root.querySelector('#win_codigo_ventana');
                    if (cod) cod.value = '';
                    const lbl = root.querySelector('#lblFormVentanaTitulo');
                    if (lbl) lbl.textContent = 'Configurar / Editar Ventana de Aplicación';
                    return;
                }

                const btnEditWin = ev.target.closest('.js-editar-ventana');
                if (btnEditWin) {
                    const setVal = (id, v) => { const el = root.querySelector('#' + id); if (el) el.value = v || ''; };
                    setVal('win_codigo_ventana', btnEditWin.dataset.codigo);
                    setVal('win_codigo_convocatoria', btnEditWin.dataset.conv);
                    setVal('win_clave_plantel', btnEditWin.dataset.plantel);
                    setVal('win_codigo_eje', btnEditWin.dataset.eje);
                    setVal('win_fecha_apertura', btnEditWin.dataset.apertura);
                    setVal('win_fecha_cierre', btnEditWin.dataset.cierre);
                    setVal('win_tolerancia', btnEditWin.dataset.tolerancia);
                    const lbl = root.querySelector('#lblFormVentanaTitulo');
                    if (lbl) lbl.textContent = 'Editando Ventana: ' + (btnEditWin.dataset.codigo || '');
                    root.querySelector('#formGestionVentana')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    return;
                }

                const btnToggleWin = ev.target.closest('.js-conmutar-ventana');
                if (btnToggleWin) {
                    btnToggleWin.disabled = true;
                    const res = await postJson('/institucional/ventanas/conmutar', {
                        codigo_ventana_eje: btnToggleWin.dataset.codigo,
                        activo: btnToggleWin.dataset.nuevoActivo === '1'
                    });
                    if (res.ok && res.data?.success) {
                        window.mostrarAvisoInstitucional?.(res.data.message, 'success', 'Ventana Actualizada');
                        recargarHorarios();
                    } else {
                        btnToggleWin.disabled = false;
                        window.mostrarAvisoInstitucional?.(res.data?.message || 'Error al actualizar ventana.', 'danger', 'Error');
                    }
                    return;
                }

                const btnLimpiarEje = ev.target.closest('#btnLimpiarFormEje');
                if (btnLimpiarEje) {
                    root.querySelector('#formGestionEjeTematico')?.reset();
                    const cod = root.querySelector('#eje_codigo');
                    if (cod) cod.readOnly = false;
                    const lbl = root.querySelector('#lblFormEjeTitulo');
                    if (lbl) lbl.textContent = 'Agregar / Editar Eje Temático';
                    return;
                }

                const btnEditEje = ev.target.closest('.js-editar-eje');
                if (btnEditEje) {
                    const codEl = root.querySelector('#eje_codigo');
                    const nomEl = root.querySelector('#eje_nombre');
                    const descEl = root.querySelector('#eje_descripcion');
                    if (codEl) {
                        codEl.value = btnEditEje.dataset.codigo || '';
                        codEl.readOnly = true;
                    }
                    if (nomEl) nomEl.value = btnEditEje.dataset.nombre || '';
                    if (descEl) descEl.value = btnEditEje.dataset.descripcion || '';
                    const lbl = root.querySelector('#lblFormEjeTitulo');
                    if (lbl) lbl.textContent = 'Editando Eje: ' + (btnEditEje.dataset.codigo || '');
                    activarTab(root, 'ejes');
                    return;
                }

                const btnToggleEje = ev.target.closest('.js-conmutar-eje');
                if (btnToggleEje) {
                    btnToggleEje.disabled = true;
                    const res = await postJson('/institucional/ejes/conmutar', {
                        codigo_eje: btnToggleEje.dataset.codigo,
                        activo: btnToggleEje.dataset.nuevoActivo === '1'
                    });
                    if (res.ok && res.data?.success) {
                        window.mostrarAvisoInstitucional?.(res.data.message, 'success', 'Eje Actualizado');
                        recargarHorarios();
                    } else {
                        btnToggleEje.disabled = false;
                        window.mostrarAvisoInstitucional?.(res.data?.message || 'Error al cambiar estado del eje.', 'danger', 'Error');
                    }
                }
            });

            const busqWinPlantel = root.querySelector('#win_buscar_plantel');
            const selWinPlantel = root.querySelector('#win_clave_plantel');
            if (busqWinPlantel && selWinPlantel) {
                busqWinPlantel.addEventListener('input', () => {
                    const q = String(busqWinPlantel.value || '').trim().toLowerCase();
                    Array.from(selWinPlantel.options).forEach((opt, idx) => {
                        if (idx === 0) return;
                        const hay = (opt.getAttribute('data-search') || opt.textContent || '').toLowerCase();
                        opt.hidden = q !== '' && !hay.includes(q);
                    });
                });
            }

            const selWinFase = root.querySelector('#win_codigo_fase');
            const inWinApertura = root.querySelector('#win_fecha_apertura');
            const inWinCierre = root.querySelector('#win_fecha_cierre');
            if (selWinFase && inWinApertura && inWinCierre) {
                selWinFase.addEventListener('change', () => {
                    const opt = selWinFase.options[selWinFase.selectedIndex];
                    const fIn = opt?.getAttribute('data-inicio') || '';
                    const fFin = opt?.getAttribute('data-fin') || '';
                    if (fIn && fFin) {
                        inWinApertura.min = fIn;
                        inWinApertura.max = fFin;
                        inWinCierre.min = fIn;
                        inWinCierre.max = fFin;
                        if (inWinApertura.value < fIn || inWinApertura.value > fFin) {
                            inWinApertura.value = fIn.slice(0, 10) + 'T08:00';
                        }
                        if (inWinCierre.value < fIn || inWinCierre.value > fFin) {
                            inWinCierre.value = fFin.slice(0, 10) + 'T20:00';
                        }
                    }
                });
            }

            root.querySelector('#formGestionVentana')?.addEventListener('submit', async (ev) => {
                ev.preventDefault();
                const btn = root.querySelector('#btnGuardarVentana');
                if (btn) btn.disabled = true;
                const val = (id) => (root.querySelector('#' + id)?.value || '').trim();
                const res = await postJson('/institucional/ventanas/guardar', {
                    codigo_ventana_eje: val('win_codigo_ventana'),
                    codigo_convocatoria: val('win_codigo_convocatoria'),
                    codigo_fase: val('win_codigo_fase'),
                    clave_plantel: val('win_clave_plantel'),
                    codigo_eje: val('win_codigo_eje'),
                    fecha_apertura: val('win_fecha_apertura'),
                    fecha_cierre: val('win_fecha_cierre'),
                    tolerancia_minutos: parseInt(val('win_tolerancia') || '15', 10)
                });
                if (res.ok && res.data?.success) {
                    window.mostrarAvisoInstitucional?.(res.data.message, 'success', 'Ventana Guardada');
                    recargarHorarios();
                } else {
                    if (btn) btn.disabled = false;
                    window.mostrarAvisoInstitucional?.(res.data?.message || 'No se pudo guardar la ventana.', 'danger', 'Validación');
                }
            });

            root.querySelector('#formGestionEjeTematico')?.addEventListener('submit', async (ev) => {
                ev.preventDefault();
                const btn = root.querySelector('#btnGuardarEje');
                if (btn) btn.disabled = true;
                const val = (id) => (root.querySelector('#' + id)?.value || '').trim();
                const res = await postJson('/institucional/ejes/guardar', {
                    codigo_eje: val('eje_codigo').toUpperCase(),
                    nombre: val('eje_nombre'),
                    descripcion: val('eje_descripcion'),
                    activo: true
                });
                if (res.ok && res.data?.success) {
                    window.mostrarAvisoInstitucional?.(res.data.message, 'success', 'Eje Temático Guardado');
                    recargarHorarios();
                } else {
                    if (btn) btn.disabled = false;
                    window.mostrarAvisoInstitucional?.(res.data?.message || 'No se pudo guardar el eje temático.', 'danger', 'Validación');
                }
            });
        }
    };

    window.RetoIguana.HorariosEjes = HorariosEjes;

    if (typeof window.RetoIguana.registrarModulo === 'function') {
        window.RetoIguana.registrarModulo('horarios', {
            mount: (container) => HorariosEjes.inicializar(container?.querySelector('#moduloHorariosEjes') || container)
        });
        window.RetoIguana.registrarModulo('examenes', {
            mount: (container) => HorariosEjes.inicializar(container?.querySelector('#moduloHorariosEjes') || container)
        });
    }

    if (document.getElementById('moduloHorariosEjes')) {
        HorariosEjes.inicializar(document.getElementById('moduloHorariosEjes'));
    }
})(window, document);
