/**
 * Reto Iguana ITNN — Estado Situacional Participantes-Only (PLA-147 / PLA-152)
 * Modos: Panorama Global, Por Subsistema, Por Plantel y Comparativas.
 */
(function () {
    'use strict';

    function leerDatos(root) {
        var scope = root || document;
        var el = scope.querySelector('#riSituacionalChartsData') || document.getElementById('riSituacionalChartsData');
        if (!el) return null;
        try {
            return JSON.parse(el.textContent || '{}');
        } catch (_) {
            return null;
        }
    }

    function navegarSituacional(params) {
        if (typeof window.cargarModuloAsincrono === 'function') {
            window.cargarModuloAsincrono('estado-situacional', params);
        }
    }

    function poblarSelectParticipantes(selectEl, lista, valorActual) {
        if (!selectEl || !Array.isArray(lista)) return;
        selectEl.textContent = '';
        if (lista.length === 0) {
            var optVacio = document.createElement('option');
            optVacio.value = '';
            optVacio.textContent = 'Sin planteles participantes coincidentes';
            selectEl.appendChild(optVacio);
            return;
        }
        lista.forEach(function (pl) {
            var opt = document.createElement('option');
            opt.value = pl.clave_plantel || '';
            opt.setAttribute('data-subsistema', pl.codigo_subsistema || '');
            opt.setAttribute('data-cp', pl.codigo_postal || '');
            opt.setAttribute(
                'data-search',
                [pl.clave_plantel, pl.nombre, pl.codigo_postal, pl.municipio, pl.codigo_subsistema, pl.siglas_subsistema]
                    .filter(Boolean)
                    .join(' ')
                    .toLowerCase()
            );
            var label = '[' + (pl.clave_plantel || '') + '] ' + (pl.nombre || '') +
                ' (' + (pl.siglas_subsistema || pl.codigo_subsistema || 'EMS') + ')' +
                (pl.codigo_postal ? ' · C.P. ' + pl.codigo_postal : '');
            opt.textContent = label;
            if (valorActual && opt.value === valorActual) {
                opt.selected = true;
            }
            selectEl.appendChild(opt);
        });
    }

    function enlazarControles(root) {
        var mod = (root || document).querySelector('#moduloEstadoSituacional') || document.getElementById('moduloEstadoSituacional');
        if (!mod || mod.dataset.riSitBound === '1') return;
        mod.dataset.riSitBound = '1';

        var modoActual = mod.getAttribute('data-modo-actual') || 'global';
        var subActual = mod.getAttribute('data-subsistema-actual') || '';
        var plantelActual = mod.getAttribute('data-plantel-actual') || '';

        // 1. Tabs de modo (Panorama Global / Por Subsistema / Por Plantel / Comparativas)
        mod.querySelectorAll('.sit-modo-tab').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var modoDestino = btn.getAttribute('data-sit-modo') || 'global';
                var payload = { modo: modoDestino };
                if (modoDestino === 'subsistema' && subActual) {
                    payload.subsistema = subActual;
                } else if (modoDestino === 'plantel' && plantelActual && plantelActual !== 'RED-ESTATAL' && plantelActual !== 'COMPARATIVO') {
                    payload.plantel = plantelActual;
                }
                navegarSituacional(payload);
            });
        });

        // 2. Selector de subsistema
        var selSub = mod.querySelector('#selectorSubsistemaSituacional');
        if (selSub) {
            selSub.addEventListener('change', function () {
                navegarSituacional({ modo: 'subsistema', subsistema: selSub.value });
            });
        }

        // 3. Buscador + selector de plantel participante
        var inpBuscar = mod.querySelector('#buscarPlantelSituacionalInput');
        var selPlantel = mod.querySelector('#selectorPlantelSituacional');
        var selSubPicker = mod.querySelector('#filtroSubsistemaPickerSit');
        var searchTimer = null;

        function filtrarOpcionesLocales() {
            if (!selPlantel) return;
            var q = String(inpBuscar ? inpBuscar.value : '').trim().toLowerCase();
            var subFilt = String(selSubPicker ? selSubPicker.value : '').trim().toUpperCase();
            Array.from(selPlantel.options).forEach(function (opt) {
                var txt = (opt.getAttribute('data-search') || opt.textContent || '').toLowerCase();
                var optSub = String(opt.getAttribute('data-subsistema') || '').toUpperCase();
                var okSub = !subFilt || optSub === subFilt;
                var okQ = !q || txt.includes(q);
                opt.hidden = !(okSub && okQ);
            });
        }

        function buscarParticipantesAsync() {
            if (!selPlantel) return;
            var q = String(inpBuscar ? inpBuscar.value : '').trim();
            var subFilt = String(selSubPicker ? selSubPicker.value : '').trim();
            var base = (window.BASE_URL || '').replace(/\/+$/, '');
            var url = base + '/dashboard/planteles/buscar?solo_participantes=1&limit=30' +
                (q ? '&q=' + encodeURIComponent(q) : '') +
                (subFilt ? '&subsistema=' + encodeURIComponent(subFilt) : '');
            fetch(url, {
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            })
                .then(function (r) { return r.ok ? r.json() : null; })
                .then(function (data) {
                    if (data && data.success && Array.isArray(data.planteles)) {
                        poblarSelectParticipantes(selPlantel, data.planteles, plantelActual);
                    }
                })
                .catch(function () {});
        }

        if (inpBuscar && selPlantel) {
            inpBuscar.addEventListener('input', function () {
                filtrarOpcionesLocales();
                clearTimeout(searchTimer);
                searchTimer = setTimeout(buscarParticipantesAsync, 260);
            });
            inpBuscar.addEventListener('keydown', function (event) {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    var vis = Array.from(selPlantel.options).find(function (o) { return !o.hidden && o.value; });
                    if (vis) {
                        selPlantel.value = vis.value;
                        navegarSituacional({ modo: 'plantel', plantel: vis.value });
                    }
                }
            });
        }

        if (selSubPicker && selPlantel) {
            selSubPicker.addEventListener('change', function () {
                filtrarOpcionesLocales();
                buscarParticipantesAsync();
            });
        }

        if (selPlantel) {
            selPlantel.addEventListener('change', function () {
                if (selPlantel.value) {
                    navegarSituacional({ modo: 'plantel', plantel: selPlantel.value });
                }
            });
        }

        // 4. Botones de acceso rápido desde tabla de participantes
        mod.querySelectorAll('.btn-sit-abrir-plantel').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var clave = btn.getAttribute('data-sit-abrir-plantel');
                if (clave) {
                    navegarSituacional({ modo: 'plantel', plantel: clave });
                }
            });
        });

        // 5. Selectores de comparativa (Subsistema vs Subsistema y Plantel vs Plantel)
        if (modoActual === 'comparativo') {
            var compSubA = mod.querySelector('#compSubA');
            var compSubB = mod.querySelector('#compSubB');
            var compPlA = mod.querySelector('#compPlantelA');
            var compPlB = mod.querySelector('#compPlantelB');
            var recargarComp = function () {
                navegarSituacional({
                    modo: 'comparativo',
                    sub_a: compSubA ? compSubA.value : '',
                    sub_b: compSubB ? compSubB.value : '',
                    plantel_a: compPlA ? compPlA.value : '',
                    plantel_b: compPlB ? compPlB.value : ''
                });
            };
            [compSubA, compSubB, compPlA, compPlB].forEach(function (el) {
                if (el) el.addEventListener('change', recargarComp);
            });
        }
    }

    function renderizarComparativo(canvasId, entidadA, entidadB, etiquetaA, etiquetaB) {
        var canvas = document.getElementById(canvasId);
        if (!canvas || !entidadA || !entidadB) return;
        if (canvas._riChart) canvas._riChart.destroy();
        canvas._riChart = new window.Chart(canvas, {
            type: 'bar',
            data: {
                labels: ['Alumnos', 'Exámenes Fin.', 'Promedio (pts)', 'Avance (%)', 'Reactivos Aprob.'],
                datasets: [
                    {
                        label: etiquetaA,
                        data: [
                            Number(entidadA.alumnos || 0),
                            Number(entidadA.examenes_finalizados || 0),
                            Number(entidadA.promedio || 0),
                            Number(entidadA.tasa_evaluacion_pct || 0),
                            Number(entidadA.reactivos_aprobados || 0)
                        ],
                        backgroundColor: '#0f766e',
                        borderRadius: 5
                    },
                    {
                        label: etiquetaB,
                        data: [
                            Number(entidadB.alumnos || 0),
                            Number(entidadB.examenes_finalizados || 0),
                            Number(entidadB.promedio || 0),
                            Number(entidadB.tasa_evaluacion_pct || 0),
                            Number(entidadB.reactivos_aprobados || 0)
                        ],
                        backgroundColor: '#facc15',
                        borderRadius: 5
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: { y: { beginAtZero: true } }
            }
        });
    }

    function renderizar(root, intento) {
        var n = typeof intento === 'number' ? intento : 0;
        enlazarControles(root);

        var datos = leerDatos(root);
        if (!datos) return;

        if (typeof window.Chart !== 'function') {
            if (n < 25) {
                setTimeout(function () { renderizar(root, n + 1); }, 180);
            }
            return;
        }

        var ejesData = Array.isArray(datos.ejes) ? datos.ejes : [];
        var macroData = Array.isArray(datos.macro) ? datos.macro : [];
        var fortalezasData = Array.isArray(datos.fortalezas) ? datos.fortalezas : [];
        var debilesData = Array.isArray(datos.debiles) ? datos.debiles : [];

        var cEjes = document.getElementById('chartSituacionalEjes');
        if (cEjes) {
            if (cEjes._riChart) cEjes._riChart.destroy();
            cEjes._riChart = new window.Chart(cEjes, {
                type: 'bar',
                data: {
                    labels: ejesData.length ? ejesData.map(function (x) { return x.label; }) : ['Sin datos'],
                    datasets: [{
                        label: 'Promedio (pts)',
                        data: ejesData.length ? ejesData.map(function (x) { return x.valor; }) : [0],
                        backgroundColor: '#0f766e',
                        borderRadius: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: { y: { beginAtZero: true, max: 100 } },
                    plugins: { legend: { display: false } }
                }
            });
        }

        var cReac = document.getElementById('chartSituacionalReactivos');
        if (cReac) {
            if (cReac._riChart) cReac._riChart.destroy();
            var combinado = fortalezasData.slice(0, 3).concat(debilesData.slice(0, 3));
            cReac._riChart = new window.Chart(cReac, {
                type: 'bar',
                data: {
                    labels: combinado.length ? combinado.map(function (x) { return x.label; }) : ['Sin aplicaciones'],
                    datasets: [
                        {
                            label: '% Acierto',
                            data: combinado.length ? combinado.map(function (x) { return x.acierto; }) : [0],
                            backgroundColor: '#10b981',
                            borderRadius: 4
                        },
                        {
                            label: '% Error',
                            data: combinado.length ? combinado.map(function (x) { return x.error; }) : [0],
                            backgroundColor: '#ef4444',
                            borderRadius: 4
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: { y: { beginAtZero: true, max: 100 } }
                }
            });
        }

        var cMacro = document.getElementById('chartSituacionalMacroareas');
        if (cMacro) {
            if (cMacro._riChart) cMacro._riChart.destroy();
            var tieneMacro = macroData.some(function (x) { return Number(x.valor || 0) > 0; });
            cMacro._riChart = new window.Chart(cMacro, {
                type: 'doughnut',
                data: {
                    labels: tieneMacro ? macroData.map(function (x) { return x.label; }) : ['Sin sesiones completadas'],
                    datasets: [{
                        data: tieneMacro ? macroData.map(function (x) { return x.valor; }) : [1],
                        backgroundColor: tieneMacro ? macroData.map(function (x) { return x.color || '#0f766e'; }) : ['#cbd5e1']
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: { boxWidth: 10, font: { size: 10 } }
                        }
                    }
                }
            });
        }

        if (datos.compSubsistemas && datos.compSubsistemas.a && datos.compSubsistemas.b) {
            renderizarComparativo(
                'chartSituacionalComparativoSub',
                datos.compSubsistemas.a,
                datos.compSubsistemas.b,
                datos.compSubsistemas.a.subsistema || 'Subsistema A',
                datos.compSubsistemas.b.subsistema || 'Subsistema B'
            );
        }
        if (datos.compPlanteles && datos.compPlanteles.a && datos.compPlanteles.b) {
            renderizarComparativo(
                'chartSituacionalComparativoPlantel',
                datos.compPlanteles.a,
                datos.compPlanteles.b,
                datos.compPlanteles.a.clave_plantel || 'Plantel A',
                datos.compPlanteles.b.clave_plantel || 'Plantel B'
            );
        }
    }

    window.RetoIguana = window.RetoIguana || {};
    window.RetoIguana.EstadoSituacional = { init: renderizar };

    if (document.readyState !== 'loading') {
        renderizar(document, 0);
    } else {
        document.addEventListener('DOMContentLoaded', function () { renderizar(document, 0); });
    }
})();
