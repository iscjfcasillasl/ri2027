/* Controlador de Exploración Vocacional L1 (extraído a módulo externo CSP-safe · SPEC-010) */
(function () {
    'use strict';
    const bootEl = document.getElementById('riTestVocacionalBootstrap');
    const boot = bootEl ? JSON.parse(bootEl.textContent || '{}') : {};
    const RI_VOC_TOTAL_REACTIVOS = Number(boot.totalReactivos || 0);
    let indiceActualVocacional = Number(boot.indiceInicial || 0);
    const RI_VOC_ABRIR_CONCLUSION = Boolean(boot.abrirConclusion);
    let tiempoInicioPreguntaVoc = Date.now();
    let intervaloTiempoVoc = null;

    function iniciarContadorTiempoVoc() {
        tiempoInicioPreguntaVoc = Date.now();
        if (intervaloTiempoVoc) clearInterval(intervaloTiempoVoc);
        intervaloTiempoVoc = setInterval(() => {
            const seg = Math.round((Date.now() - tiempoInicioPreguntaVoc) / 1000);
            const el = document.getElementById('segundosEnPregunta');
            if (el) el.innerText = `${seg}s`;
        }, 1000);
    }

    function mostrarPantallaConclusionVocacional() {
        document.querySelectorAll('.voc-card-item').forEach(card => {
            card.classList.add('hidden');
            card.classList.remove('flex', 'block');
        });
        const cierre = document.getElementById('pantallaConclusionVocacional');
        if (cierre) {
            cierre.classList.remove('hidden');
            cierre.classList.add('flex');
        }
    }

    function volverARevisarVocacional() {
        const cierre = document.getElementById('pantallaConclusionVocacional');
        if (cierre) {
            cierre.classList.add('hidden');
            cierre.classList.remove('flex');
        }
        mostrarPreguntaVocacional(Math.max(0, RI_VOC_TOTAL_REACTIVOS - 1));
    }

    function mostrarPreguntaVocacional(indice) {
        const cierre = document.getElementById('pantallaConclusionVocacional');
        if (cierre) {
            cierre.classList.add('hidden');
            cierre.classList.remove('flex');
        }
        const cards = document.querySelectorAll('.voc-card-item');
        if (!cards.length) return;

        if (indice < 0) indice = 0;
        if (indice >= cards.length) indice = cards.length - 1;
        indiceActualVocacional = indice;

        cards.forEach((card, idx) => {
            if (idx === indice) {
                card.classList.remove('hidden', 'block');
                card.classList.add('flex');
            } else {
                card.classList.add('hidden');
                card.classList.remove('flex', 'block');
            }
        });

        const numEl = document.getElementById('numPreguntaActual');
        if (numEl) numEl.innerText = (indice + 1);

        // Sincronizar tira visual de puntos (sin contadores numéricos)
        document.querySelectorAll('.voc-nav-dot').forEach((dot) => {
            const dIdx = Number(dot.dataset.vocDot || 0);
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

        iniciarContadorTiempoVoc();
    }

    function siguientePreguntaVocacional() {
        const total = RI_VOC_TOTAL_REACTIVOS;
        if (indiceActualVocacional < total - 1) {
            mostrarPreguntaVocacional(indiceActualVocacional + 1);
        }
    }

    function anteriorPreguntaVocacional() {
        if (indiceActualVocacional > 0) {
            mostrarPreguntaVocacional(indiceActualVocacional - 1);
        }
    }

    function irAPreguntaVocacional(indice) {
        mostrarPreguntaVocacional(indice);
    }

    async function seleccionarOpcionVocacionalConAvance(claveReactivo, letraOpcion, index, color = 'teal') {
        const segundos = Math.max(1, Math.round((Date.now() - tiempoInicioPreguntaVoc) / 1000));

        // Resaltado instantáneo en DOM de la opción Likert seleccionada con semántica decorativa
        const card = document.getElementById(`card_voc_${claveReactivo}`);
        if (card) {
            card.querySelectorAll('.opcion-likert-label').forEach(lbl => {
                const radio = lbl.querySelector('input[type="radio"]');
                const activo = Boolean(radio && radio.value === letraOpcion);
                const c = lbl.dataset.color || 'teal';

                // Limpiar posibles estados activos previos y garantizar 1 sola paloma visible (.is-selected)
                lbl.classList.remove('is-selected', 'border-rose-500', 'border-amber-500', 'border-sky-500', 'border-teal-600',
                                     'bg-rose-50/90', 'bg-amber-50/90', 'bg-sky-50/90', 'bg-teal-50/90',
                                     'ring-2', 'ring-rose-400/50', 'ring-amber-400/50', 'ring-sky-400/50', 'ring-teal-500/50');

                if (activo) {
                    const borderCls = c === 'rose' ? 'border-rose-500' : (c === 'amber' ? 'border-amber-500' : (c === 'sky' ? 'border-sky-500' : 'border-teal-600'));
                    const bgCls = c === 'rose' ? 'bg-rose-50/90' : (c === 'amber' ? 'bg-amber-50/90' : (c === 'sky' ? 'bg-sky-50/90' : 'bg-teal-50/90'));
                    const ringCls = c === 'rose' ? 'ring-rose-400/50' : (c === 'amber' ? 'ring-amber-400/50' : (c === 'sky' ? 'ring-sky-400/50' : 'ring-teal-500/50'));
                    lbl.classList.add('is-selected', borderCls, bgCls, 'ring-2', ringCls);
                    lbl.classList.remove('border-slate-200', 'dark:border-slate-700');
                } else {
                    lbl.classList.add('border-slate-200', 'dark:border-slate-700');
                }
            });
        }
        
        // Feedback visual inmediato
        const feedback = document.getElementById(`feedback_voc_${claveReactivo}`);
        if (feedback) feedback.classList.remove('hidden');

        // Marcar pill y puntos visuales como respondidos de forma explícita (SPEC-035)
        const pill = document.getElementById(`pill_voc_${index}`);
        if (pill) {
            pill.dataset.respondida = '1';
        }
        document.querySelectorAll(`.voc-nav-dot[data-voc-dot="${index}"]`).forEach((dot) => {
            dot.dataset.respondida = '1';
        });

        // Actualizar barra de progreso inmediatamente al seleccionar respuesta
        actualizarProgresoVocacional();

        // Guardado asíncrono en backend con libre arrepentimiento (SIN auto-salto bloqueante · SPEC-035)
        await guardarOpcionVocacional(claveReactivo, letraOpcion, segundos);
    }

    async function guardarOpcionVocacional(claveReactivo, letraOpcion, tiempoSegundos = 0) {
        const folioInput = document.getElementById('vocacionalFolio');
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
                actualizarProgresoVocacional();
            }
        } catch (e) {
            console.error('Error al guardar respuesta vocacional:', e);
        }
    }

    function actualizarProgresoVocacional() {
        const total = RI_VOC_TOTAL_REACTIVOS;
        const marcados = document.querySelectorAll('#formTestVocacional input[type="radio"]:checked').length;
        const porcentaje = total > 0 ? Math.round((marcados / total) * 100) : 0;

        const countEl = document.getElementById('respondidasCount');
        const pctEl = document.getElementById('porcentajeVocacional');
        const barraEl = document.getElementById('barraProgresoVocacional');

        if (countEl) countEl.innerText = marcados;
        if (pctEl) pctEl.innerText = `${porcentaje}%`;
        if (barraEl) barraEl.style.width = `${porcentaje}%`;
    }

    // Auto-arranque al cargar: retoma automáticamente donde se quedó el estudiante (SPEC-036)
    if (RI_VOC_ABRIR_CONCLUSION && RI_VOC_TOTAL_REACTIVOS > 0) {
        mostrarPantallaConclusionVocacional();
    } else if (RI_VOC_TOTAL_REACTIVOS > 0) {
        mostrarPreguntaVocacional(indiceActualVocacional);
    }
    iniciarContadorTiempoVoc();
    actualizarProgresoVocacional();

    async function finalizarEvaluacionVocacional() {
        const folio = document.getElementById('vocacionalFolio')?.value || '';
        const total = RI_VOC_TOTAL_REACTIVOS;
        const marcados = document.querySelectorAll('#formTestVocacional input[type="radio"]:checked').length;

        if (marcados < total) {
            const faltan = total - marcados;
            const continuar = await window.appConfirm(
                `Aún tienes ${faltan} afirmación(es) sin responder. ¿Deseas concluir la evaluación con las respuestas actuales?`,
                'Concluir Test Vocacional'
            );
            if (!continuar) return;
        }

        try {
            const baseUrl = window.BASE_URL || '';
            const res = await fetch(`${baseUrl}/estudiante/psicometrico/finalizar-vocacional`, {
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
                if (typeof window.appAlert === 'function') {
                    await window.appAlert('¡Evaluación Vocacional completada exitosamente! Mostrando tu perfil de intereses...', 'success', 'Test Vocacional Completado');
                }
                if (typeof window.cargarModuloAsincrono === 'function') {
                    window.cargarModuloAsincrono('test-vocacional');
                }
            } else if (typeof window.appAlert === 'function') {
                await window.appAlert(data?.message || 'Ocurrió un error al procesar el perfil.', 'warning', 'Aviso de Evaluación');
            }
        } catch (e) {
            if (typeof window.appAlert === 'function') {
                await window.appAlert('Error de conexión al finalizar evaluación: ' + e.message, 'error', 'Error de Red');
            }
        }
    }

    async function reiniciarEvaluacionVocacional() {
        const confirmar = await window.appConfirm(
            '¿Deseas responder nuevamente el Test Vocacional? Podrás actualizar tus intereses desde cero.',
            'Nueva Evaluación Vocacional'
        );
        if (!confirmar) return;

        try {
            const baseUrl = window.BASE_URL || '';
            const res = await fetch(`${baseUrl}/estudiante/psicometrico/vocacional/reiniciar`, {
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
                    window.cargarModuloAsincrono('test-vocacional');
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

    (function bindDelegacionAccionesVocacionales() {
        const cont = document.getElementById('contenedorTestVocacional');
        if (!cont || cont.dataset.vocActionsBound === '1') return;
        cont.dataset.vocActionsBound = '1';
        cont.addEventListener('click', function (ev) {
            const btn = ev.target.closest('[data-voc-action]');
            if (!btn || btn.disabled) return;
            const accion = btn.dataset.vocAction;
            if (accion === 'reiniciar') reiniciarEvaluacionVocacional();
            else if (accion === 'navegar' && typeof navegarSidebar === 'function') navegarSidebar(btn.dataset.vocModulo || '');
            else if (accion === 'anterior') anteriorPreguntaVocacional();
            else if (accion === 'siguiente') siguientePreguntaVocacional();
            else if (accion === 'ir-a') irAPreguntaVocacional(Number(btn.dataset.vocIndex || 0));
            else if (accion === 'mostrar-conclusion') mostrarPantallaConclusionVocacional();
            else if (accion === 'volver-revisar') volverARevisarVocacional();
            else if (accion === 'finalizar') finalizarEvaluacionVocacional();
        });
        cont.addEventListener('change', function (ev) {
            const radio = ev.target.closest('input[data-voc-change-opcion="1"]');
            if (!radio) return;
            seleccionarOpcionVocacionalConAvance(
                radio.dataset.vocClave || '',
                radio.dataset.vocLetra || '',
                Number(radio.dataset.vocIndex || 0),
                radio.dataset.vocColor || ''
            );
        });
    })();
    window.anteriorPreguntaVocacional = anteriorPreguntaVocacional;
    window.siguientePreguntaVocacional = siguientePreguntaVocacional;
    window.mostrarPantallaConclusionVocacional = mostrarPantallaConclusionVocacional;
    window.volverARevisarVocacional = volverARevisarVocacional;
    window.finalizarEvaluacionVocacional = finalizarEvaluacionVocacional;
    window.reiniciarEvaluacionVocacional = reiniciarEvaluacionVocacional;
})();
