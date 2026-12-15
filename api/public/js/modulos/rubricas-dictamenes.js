/**
 * @fileoverview Módulo desacoplado de Rúbricas Oficiales y Dictámenes (PLA-153 · Req #1 y #3).
 * 100% CSP-safe (sin inline onclick/onsubmit/oninput/style, sin alert/confirm/prompt, sin .innerHTML).
 */
(function (window, document) {
    'use strict';

    window.RetoIguana = window.RetoIguana || {};

    function shell() {
        return window.RetoIguana?.DashboardShell || null;
    }

    function notificar(mensaje, tipo = 'info', titulo = 'Dictámenes y Rúbricas') {
        if (shell()?.appAlert) return shell().appAlert(mensaje, tipo, titulo);
        if (typeof window.appAlert === 'function') return window.appAlert(mensaje, tipo, titulo);
        return Promise.resolve();
    }

    function recargarModulo(modulo) {
        if (shell()?.cargarModuloAsincrono) {
            return shell().cargarModuloAsincrono(modulo);
        }
        if (typeof window.cargarModuloAsincrono === 'function') {
            return window.cargarModuloAsincrono(modulo);
        }
        return Promise.resolve();
    }

    const RubricasDictamenes = {
        inicializar() {
            const root = document.getElementById('seccionRubricasDictamenes');
            if (!root) return;

            if (root.dataset.riRubricasBound !== '1') {
                root.dataset.riRubricasBound = '1';

                root.addEventListener('click', (ev) => {
                    const target = ev.target.closest('[data-accion]');
                    if (!target || !root.contains(target)) return;

                    const accion = target.dataset.accion;
                    if (accion === 'abrir-doble-arbitro') return this.abrirModalDobleArbitro();
                    if (accion === 'cerrar-doble-arbitro') return this.cerrarModalDobleArbitro();
                    if (accion === 'abrir-nuevo-dictamen') return this.abrirModalNuevoDictamen();
                    if (accion === 'cerrar-nuevo-dictamen') return this.cerrarModalNuevoDictamen();
                });

                root.addEventListener('input', (ev) => {
                    const target = ev.target;
                    if (
                        target &&
                        ['daCriterioContenido', 'daCriterioProc', 'daCriterioClaridad'].includes(target.id)
                    ) {
                        this.actualizarSumaDobleArbitro();
                    }
                });

                root.addEventListener('submit', (ev) => {
                    if (ev.target?.id === 'formDobleArbitro') {
                        this.enviarDobleArbitro(ev);
                    } else if (ev.target?.id === 'formNuevoDictamen') {
                        this.enviarNuevoDictamen(ev);
                    }
                });
            }

            this.actualizarSumaDobleArbitro();
        },

        abrirModalNuevoDictamen() {
            document.getElementById('modalNuevoDictamen')?.classList.remove('hidden');
        },

        cerrarModalNuevoDictamen() {
            document.getElementById('modalNuevoDictamen')?.classList.add('hidden');
        },

        abrirModalDobleArbitro() {
            document.getElementById('modalDobleArbitro')?.classList.remove('hidden');
            this.actualizarSumaDobleArbitro();
        },

        cerrarModalDobleArbitro() {
            document.getElementById('modalDobleArbitro')?.classList.add('hidden');
        },

        actualizarSumaDobleArbitro() {
            const c1 = parseFloat(document.getElementById('daCriterioContenido')?.value || '0');
            const c2 = parseFloat(document.getElementById('daCriterioProc')?.value || '0');
            const c3 = parseFloat(document.getElementById('daCriterioClaridad')?.value || '0');

            const lbl1 = document.getElementById('lblDaContenido');
            const lbl2 = document.getElementById('lblDaProc');
            const lbl3 = document.getElementById('lblDaClaridad');
            const lblTot = document.getElementById('daPuntajeTotal');

            if (lbl1) lbl1.textContent = `${c1.toFixed(2)} pts`;
            if (lbl2) lbl2.textContent = `${c2.toFixed(2)} pts`;
            if (lbl3) lbl3.textContent = `${c3.toFixed(2)} pts`;
            if (lblTot) lblTot.textContent = `Total: ${(c1 + c2 + c3).toFixed(2)} / 8 pts`;
        },

        async enviarDobleArbitro(e) {
            e.preventDefault();
            const form = document.getElementById('formDobleArbitro');
            if (!form) return;

            const formData = new FormData(form);
            const btn = document.getElementById('btnGuardarDobleArbitro');
            const fb = document.getElementById('daFeedback');
            if (btn) btn.disabled = true;

            try {
                const baseUrl = window.BASE_URL || '';
                const res = await fetch(`${baseUrl}/institucional/dictamenes/doble-arbitro`, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify(Object.fromEntries(formData))
                });

                const data = await res.json().catch(() => null);
                if (!res.ok || !data || !data.success) {
                    throw new Error(data?.message || 'Error al registrar el dictamen colegiado.');
                }

                if (fb) {
                    fb.classList.remove('hidden', 'bg-red-50', 'text-red-700', 'dark:bg-red-950/40', 'dark:text-red-300');
                    fb.classList.add('bg-emerald-50', 'text-emerald-700', 'dark:bg-emerald-950/40', 'dark:text-emerald-300');
                    fb.textContent = data.message;
                }

                window.setTimeout(() => {
                    this.cerrarModalDobleArbitro();
                    form.reset();
                    recargarModulo('rubricas-dictamenes');
                }, 1300);
            } catch (err) {
                if (fb) {
                    fb.classList.remove('hidden', 'bg-emerald-50', 'text-emerald-700', 'dark:bg-emerald-950/40', 'dark:text-emerald-300');
                    fb.classList.add('bg-red-50', 'text-red-700', 'dark:bg-red-950/40', 'dark:text-red-300');
                    fb.textContent = err?.message || 'No fue posible registrar la evaluación.';
                }
            } finally {
                if (btn) btn.disabled = false;
            }
        },

        async enviarNuevoDictamen(e) {
            e.preventDefault();
            const form = document.getElementById('formNuevoDictamen');
            if (!form) return;

            const formData = new FormData(form);
            const btn = document.getElementById('btnGuardarDictamen');
            if (btn) btn.disabled = true;

            try {
                const baseUrl = window.BASE_URL || '';
                const res = await fetch(`${baseUrl}/institucional/dictamenes/registrar`, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify(Object.fromEntries(formData))
                });

                const data = await res.json().catch(() => null);
                if (!res.ok || !data || !data.success) {
                    throw new Error(data?.message || 'Error al registrar el dictamen colegiado.');
                }

                await notificar(data.message, 'success', 'Dictamen Registrado');
                this.cerrarModalNuevoDictamen();
                form.reset();
                recargarModulo('resultados');
            } catch (err) {
                await notificar(err?.message || 'No fue posible registrar el dictamen.', 'error', 'Error');
            } finally {
                if (btn) btn.disabled = false;
            }
        }
    };

    window.RetoIguana.RubricasDictamenes = RubricasDictamenes;

    const mountRubricas = () => {
        if (document.getElementById('seccionRubricasDictamenes')) {
            RubricasDictamenes.inicializar();
        }
    };

    if (shell()?.registrarModulo) {
        shell().registrarModulo('rubricas-dictamenes', { mount: mountRubricas });
        shell().registrarModulo('evaluacion-proyectos', { mount: mountRubricas });
    }

    if (document.readyState === 'complete' || document.readyState === 'interactive') {
        window.setTimeout(mountRubricas, 30);
    } else {
        document.addEventListener('DOMContentLoaded', mountRubricas);
    }
})(window, document);
