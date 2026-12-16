/* Controlador de Razonamiento Lógico (extraído a módulo externo CSP-safe con autoguardado y reanudación · SPEC-036) */
(function () {
    'use strict';

    const bootEl = document.getElementById('riTestIqBootstrap');
    const boot = bootEl ? JSON.parse(bootEl.textContent || '{}') : {};
    const RI_IQ_TOTAL_REACTIVOS = Number(boot.totalReactivos || 0);
    let indiceActualIq = Number(boot.indiceInicial || 0);
    const RI_IQ_ABRIR_CONCLUSION = Boolean(boot.abrirConclusion);
    let tiempoInicioPreguntaIq = Date.now();
    let intervaloTiempoIq = null;

    function iniciarContadorTiempoIq() {
        tiempoInicioPreguntaIq = Date.now();
        if (intervaloTiempoIq) clearInterval(intervaloTiempoIq);
        intervaloTiempoIq = setInterval(() => {
            const seg = Math.round((Date.now() - tiempoInicioPreguntaIq) / 1000);
            const el = document.getElementById('segundosEnPreguntaIq');
            if (el) el.textContent = `${seg}s`;
        }, 1000);
    }

    function mostrarPantallaConclusionIq() {
        document.querySelectorAll('.iq-card-item').forEach((card) => {
            card.classList.add('hidden');
            card.classList.remove('flex', 'block');
        });
        const cierre = document.getElementById('pantallaConclusionIq');
        if (cierre) {
            cierre.classList.remove('hidden');
            cierre.classList.add('flex');
        }
    }

    function volverARevisarIq() {
        const cierre = document.getElementById('pantallaConclusionIq');
        if (cierre) {
            cierre.classList.add('hidden');
            cierre.classList.remove('flex');
        }
        mostrarPreguntaIq(Math.max(0, RI_IQ_TOTAL_REACTIVOS - 1));
    }

    function mostrarPreguntaIq(indice) {
        const cierre = document.getElementById('pantallaConclusionIq');
        if (cierre) {
            cierre.classList.add('hidden');
            cierre.classList.remove('flex');
        }
        const cards = document.querySelectorAll('.iq-card-item');
        if (!cards.length) return;

        if (indice < 0) indice = 0;
        if (indice >= cards.length) indice = cards.length - 1;
        indiceActualIq = indice;

        cards.forEach((card, idx) => {
            if (idx === indice) {
                card.classList.remove('hidden', 'block');
                card.classList.add('flex');
            } else {
                card.classList.add('hidden');
                card.classList.remove('flex', 'block');
            }
        });

        document.querySelectorAll('.iq-nav-dot').forEach((dot) => {
            const dIdx = Number(dot.dataset.iqDot || 0);
            const resp = dot.dataset.respondida === '1';
            dot.classList.remove('bg-amber-400', 'ring-2', 'ring-amber-300', 'scale-125', 'bg-teal-600', 'bg-slate-300', 'dark:bg-slate-700');
            if (dIdx === indice) {
                dot.classList.add('bg-amber-400', 'ring-2', 'ring-amber-300', 'scale-125');
            } else if (resp) {
                dot.classList.add('bg-teal-600');
            } else {
                dot.classList.add('bg-slate-300', 'dark:bg-slate-700');
            }
        });

        iniciarContadorTiempoIq();
    }

    function siguientePreguntaIq() {
        if (indiceActualIq < RI_IQ_TOTAL_REACTIVOS - 1) {
            mostrarPreguntaIq(indiceActualIq + 1);
        }
    }

    function anteriorPreguntaIq() {
        if (indiceActualIq > 0) {
            mostrarPreguntaIq(indiceActualIq - 1);
        }
    }

    function irAPreguntaIq(indice) {
        mostrarPreguntaIq(indice);
    }

    async function seleccionarOpcionIq(claveReactivo, letraOpcion, index) {
        const segundos = Math.max(1, Math.round((Date.now() - tiempoInicioPreguntaIq) / 1000));

        const card = document.getElementById(`card_iq_${claveReactivo}`);
        if (card) {
            card.querySelectorAll('.opcion-iq-label').forEach((lbl) => {
                const radio = lbl.querySelector('input[type="radio"]');
                const badge = lbl.querySelector('.iq-badge-letra');
                const activo = Boolean(radio && radio.value === letraOpcion);

                lbl.classList.toggle('is-selected', activo);
                lbl.classList.toggle('border-amber-500', activo);
                lbl.classList.toggle('bg-amber-50/90', activo);
                lbl.classList.toggle('dark:bg-amber-950/40', activo);
                lbl.classList.toggle('ring-2', activo);
                lbl.classList.toggle('ring-amber-500/40', activo);
                lbl.classList.toggle('border-slate-200', !activo);
                lbl.classList.toggle('dark:border-slate-700', !activo);

                if (badge) {
                    badge.classList.toggle('bg-amber-500', activo);
                    badge.classList.toggle('border-amber-500', activo);
                    badge.classList.toggle('text-slate-950', activo);
                    badge.classList.toggle('border-slate-300', !activo);
                    badge.classList.toggle('dark:border-slate-600', !activo);
                    badge.classList.toggle('text-slate-500', !activo);
                }
            });
        }

        const feedback = document.getElementById(`feedback_iq_${claveReactivo}`);
        if (feedback) feedback.classList.remove('hidden');

        const pill = document.getElementById(`pill_iq_${index}`);
        if (pill) pill.dataset.respondida = '1';

        document.querySelectorAll(`.iq-nav-dot[data-iq-dot="${index}"]`).forEach((dot) => {
            dot.dataset.respondida = '1';
        });

        actualizarProgresoIq();
        await guardarOpcionIq(claveReactivo, letraOpcion, segundos);
    }

    async function guardarOpcionIq(claveReactivo, letraOpcion, tiempoSegundos = 0) {
        const folioInput = document.getElementById('iqFolio');
        const folio = folioInput?.value || '';
        try {
            const baseUrl = window.BASE_URL || '';
            const res = await fetch(`${baseUrl}/estudiante/psicometrico/guardar`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    folio: folio,
                    clave_reactivo: claveReactivo,
                    letra_opcion: letraOpcion,
                    tiempo_segundos: tiempoSegundos
                })
            });

            const data = await res.json().catch(() => null);
            if (res.ok && data?.success) {
                if (data.folio && folioInput && !folioInput.value) {
                    folioInput.value = data.folio;
                }
                actualizarProgresoIq();
            }
        } catch (e) {
            console.error('Error al guardar respuesta de razonamiento:', e);
        }
    }

    function actualizarProgresoIq() {
        const total = RI_IQ_TOTAL_REACTIVOS;
        const marcados = document.querySelectorAll('#formTestIq input[type="radio"]:checked').length;
        const porcentaje = total > 0 ? Math.round((marcados / total) * 100) : 0;

        const pctEl = document.getElementById('porcentajeIq');
        const barraEl = document.getElementById('barraProgresoIq');
        if (pctEl) pctEl.textContent = `${porcentaje}%`;
        if (barraEl) barraEl.style.width = `${porcentaje}%`;
    }

    async function finalizarEvaluacionIq() {
        const folio = document.getElementById('iqFolio')?.value || '';
        const total = RI_IQ_TOTAL_REACTIVOS;
        const marcados = document.querySelectorAll('#formTestIq input[type="radio"]:checked').length;

        if (marcados < total && typeof window.appConfirm === 'function') {
            const faltan = total - marcados;
            const continuar = await window.appConfirm(
                `Aún tienes ${faltan} ejercicio(s) sin contestar. ¿Deseas concluir ahora?`,
                'Concluir Desafío Lógico'
            );
            if (!continuar) return;
        }

        try {
            const baseUrl = window.BASE_URL || '';
            const res = await fetch(`${baseUrl}/estudiante/psicometrico/finalizar-iq`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({ folio: folio })
            });

            const data = await res.json().catch(() => null);
            if (res.ok && data?.success) {
                const msgExito = `¡Listo! Percentil estimado: P${data.resultado?.percentil ?? ''}.`;
                if (typeof window.appAlert === 'function') {
                    await window.appAlert(msgExito, 'success', 'Razonamiento Lógico Completado');
                }
                if (typeof window.cargarModuloAsincrono === 'function') {
                    window.cargarModuloAsincrono('test-iq');
                }
            } else if (typeof window.appAlert === 'function') {
                await window.appAlert(data?.message || 'Error al calificar evaluación.', 'warning', 'Aviso');
            }
        } catch (e) {
            if (typeof window.appAlert === 'function') {
                await window.appAlert('Error de conexión al finalizar: ' + e.message, 'error', 'Error de Red');
            }
        }
    }

    async function reiniciarEvaluacionIq() {
        if (typeof window.appConfirm === 'function') {
            const confirmar = await window.appConfirm(
                '¿Deseas iniciar una nueva práctica de Razonamiento Lógico?',
                'Nueva Práctica'
            );
            if (!confirmar) return;
        }

        try {
            const baseUrl = window.BASE_URL || '';
            const res = await fetch(`${baseUrl}/estudiante/psicometrico/iq/reiniciar`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            const data = await res.json().catch(() => null);
            if (res.ok && data?.success) {
                if (typeof window.cargarModuloAsincrono === 'function') {
                    window.cargarModuloAsincrono('test-iq');
                }
            } else if (typeof window.appAlert === 'function') {
                await window.appAlert(data?.message || 'Error al reiniciar prueba.', 'error', 'Error');
            }
        } catch (e) {
            if (typeof window.appAlert === 'function') {
                await window.appAlert('Error al reiniciar: ' + e.message, 'error', 'Error de Red');
            }
        }
    }

    (function bindDelegacionAccionesIq() {
        const cont = document.getElementById('contenedorTestIq');
        if (!cont || cont.dataset.iqActionsBound === '1') return;
        cont.dataset.iqActionsBound = '1';

        cont.addEventListener('click', function (ev) {
            const btn = ev.target.closest('[data-iq-action]');
            if (!btn || btn.disabled) return;
            const accion = btn.dataset.iqAction;
            if (accion === 'reiniciar') reiniciarEvaluacionIq();
            else if (accion === 'navegar' && typeof window.navegarSidebar === 'function') window.navegarSidebar(btn.dataset.iqModulo || '');
            else if (accion === 'anterior') anteriorPreguntaIq();
            else if (accion === 'siguiente') siguientePreguntaIq();
            else if (accion === 'ir-a') irAPreguntaIq(Number(btn.dataset.iqIndex || 0));
            else if (accion === 'mostrar-conclusion') mostrarPantallaConclusionIq();
            else if (accion === 'volver-revisar') volverARevisarIq();
            else if (accion === 'finalizar') finalizarEvaluacionIq();
        });

        cont.addEventListener('change', function (ev) {
            const radio = ev.target.closest('input[data-iq-change-opcion="1"]');
            if (!radio) return;
            seleccionarOpcionIq(
                radio.dataset.iqClave || '',
                radio.dataset.iqLetra || '',
                Number(radio.dataset.iqIndex || 0)
            );
        });
    })();

    // Auto-arranque: retoma automáticamente donde lo dejó el estudiante (SPEC-036)
    if (RI_IQ_ABRIR_CONCLUSION && RI_IQ_TOTAL_REACTIVOS > 0) {
        mostrarPantallaConclusionIq();
    } else if (RI_IQ_TOTAL_REACTIVOS > 0) {
        mostrarPreguntaIq(indiceActualIq);
    }
    iniciarContadorTiempoIq();
    actualizarProgresoIq();

    window.anteriorPreguntaIq = anteriorPreguntaIq;
    window.siguientePreguntaIq = siguientePreguntaIq;
    window.mostrarPantallaConclusionIq = mostrarPantallaConclusionIq;
    window.volverARevisarIq = volverARevisarIq;
    window.finalizarEvaluacionIq = finalizarEvaluacionIq;
    window.reiniciarEvaluacionIq = reiniciarEvaluacionIq;
})();
