/**
 * @fileoverview Analítica Psicométrica, Orientación Vocacional EMS y Gráficas Interactivas (PLA-154)
 * @module RetoIguana/PsicometricoVocacional
 */
(function (window, document) {
    'use strict';

    window.RetoIguana = window.RetoIguana || {};

    var PALETA_TEAL_ORO = [
        '#0f766e',
        '#0284c7',
        '#d97706',
        '#7c3aed',
        '#059669',
        '#db2777',
        '#64748b'
    ];

    function esModoOscuro() {
        return document.documentElement.classList.contains('dark');
    }

    function obtenerColoresTema() {
        var dark = esModoOscuro();
        return {
            texto: dark ? '#e2e8f0' : '#334155',
            subtexto: dark ? '#94a3b8' : '#64748b',
            reja: dark ? 'rgba(148, 163, 184, 0.16)' : 'rgba(15, 23, 42, 0.08)'
        };
    }

    function obtenerFilasEvaluaciones(scope) {
        var tabla = (scope || document).querySelector('#tablaEvaluacionesIq') || document.getElementById('tablaEvaluacionesIq');
        if (!tabla) return [];
        return Array.prototype.slice.call(tabla.querySelectorAll('tbody tr')).filter(function (tr) {
            return tr.dataset.riStaticEmpty !== '1' && tr.dataset.riEmptyRow !== '1';
        });
    }

    function leerFiltrosActivos(scope) {
        var root = scope || document;
        var val = function (id) {
            var el = root.querySelector('#' + id) || document.getElementById(id);
            return el ? String(el.value || '').trim() : '';
        };
        return {
            tipo: val('filtroTipoTest').toUpperCase(),
            subsistema: val('filtroSubsistemaPsi'),
            genero: val('filtroGeneroPsi'),
            plantel: val('filtroPlantelPsi'),
            macro: val('filtroMacroAreaPsi'),
            busqueda: val('filtroBusquedaPsi').toLowerCase()
        };
    }

    function filaCoincideFiltros(tr, filtros) {
        if (filtros.tipo && String(tr.dataset.psiTipo || '').toUpperCase() !== filtros.tipo) {
            return false;
        }
        if (filtros.subsistema && String(tr.dataset.psiSubsistema || '') !== filtros.subsistema) {
            return false;
        }
        if (filtros.genero && String(tr.dataset.psiGenero || '') !== filtros.genero) {
            return false;
        }
        if (filtros.plantel && String(tr.dataset.psiPlantel || '') !== filtros.plantel) {
            return false;
        }
        if (filtros.macro && String(tr.dataset.psiMacro || '') !== filtros.macro) {
            return false;
        }
        if (filtros.busqueda) {
            var txt = String(tr.dataset.psiSearch || tr.textContent || '').toLowerCase();
            if (!txt.includes(filtros.busqueda)) {
                return false;
            }
        }
        return true;
    }

    function calcularAnaliticaDesdeFilas(filasVisibles) {
        var totalIq = 0;
        var totalVoc = 0;
        var sumaCi = 0;
        var conteoCi = 0;
        var prefCount = {};
        var subMap = {};
        var genMap = {};
        var nivelesCi = {
            'Sobresaliente (115+)': 0,
            'Superior (105 - 114)': 0,
            'Promedio esperado (90 - 104)': 0,
            'En desarrollo (< 90)': 0
        };

        filasVisibles.forEach(function (tr) {
            var tipo = String(tr.dataset.psiTipo || '');
            var sub = String(tr.dataset.psiSubsistema || 'Sin subsistema');
            var gen = String(tr.dataset.psiGenero || 'Sin especificar');
            var macro = String(tr.dataset.psiMacro || 'Formación Científica y Tecnológica General');
            var ciStr = String(tr.dataset.psiCi || '').trim();
            var nivelCi = String(tr.dataset.psiNivelCi || '').trim();

            if (!subMap[sub]) {
                subMap[sub] = { label: sub, vocacional: 0, iq: 0, total: 0, areas: {} };
            }
            subMap[sub].total++;

            if (!genMap[gen]) {
                genMap[gen] = { label: gen, vocacional: 0, iq: 0, total: 0, areas: {} };
            }
            genMap[gen].total++;

            if (tipo === 'IQ') {
                totalIq++;
                subMap[sub].iq++;
                genMap[gen].iq++;
                if (ciStr !== '' && !Number.isNaN(Number(ciStr))) {
                    sumaCi += Number(ciStr);
                    conteoCi++;
                }
                if (nivelCi && Object.prototype.hasOwnProperty.call(nivelesCi, nivelCi)) {
                    nivelesCi[nivelCi]++;
                }
            } else {
                totalVoc++;
                subMap[sub].vocacional++;
                genMap[gen].vocacional++;
                prefCount[macro] = (prefCount[macro] || 0) + 1;
                subMap[sub].areas[macro] = (subMap[sub].areas[macro] || 0) + 1;
                genMap[gen].areas[macro] = (genMap[gen].areas[macro] || 0) + 1;
            }
        });

        var prefsOrdenadas = Object.keys(prefCount)
            .map(function (k) {
                var c = prefCount[k];
                return {
                    label: k,
                    count: c,
                    pct: totalVoc > 0 ? Math.round((c / totalVoc) * 1000) / 10 : 0
                };
            })
            .sort(function (a, b) { return b.count - a.count; });

        var topAreaDe = function (areasObj) {
            var bestKey = '';
            var bestVal = -1;
            Object.keys(areasObj).forEach(function (k) {
                if (areasObj[k] > bestVal) {
                    bestVal = areasObj[k];
                    bestKey = k;
                }
            });
            return bestKey || 'Sin perfil vocacional aún';
        };

        var subsOrdenados = Object.keys(subMap)
            .map(function (k) {
                var s = subMap[k];
                return { label: s.label, vocacional: s.vocacional, iq: s.iq, total: s.total, top_area: topAreaDe(s.areas) };
            })
            .sort(function (a, b) { return b.total - a.total; });

        var gensOrdenados = Object.keys(genMap)
            .map(function (k) {
                var g = genMap[k];
                return { label: g.label, vocacional: g.vocacional, iq: g.iq, total: g.total, top_area: topAreaDe(g.areas) };
            })
            .sort(function (a, b) { return b.total - a.total; });

        return {
            total: filasVisibles.length,
            totalIq: totalIq,
            totalVoc: totalVoc,
            promedioCi: conteoCi > 0 ? Math.round(sumaCi / conteoCi) : null,
            preferencias: prefsOrdenadas,
            subsistemas: subsOrdenados,
            generos: gensOrdenados,
            nivelesCi: Object.keys(nivelesCi).map(function (k) {
                return { label: k, count: nivelesCi[k] };
            })
        };
    }

    function actualizarKpisEInterpretacion(scope, stats) {
        var setText = function (id, txt) {
            var el = (scope || document).querySelector('#' + id) || document.getElementById(id);
            if (el) el.textContent = txt;
        };

        setText('kpiPsiValorIq', String(stats.totalIq));
        setText('kpiPsiValorVoc', String(stats.totalVoc));
        setText('kpiPsiValorCi', stats.promedioCi !== null ? '~' + stats.promedioCi : '—');
        setText('badgePsiTotalFiltered', stats.total + ' baterías aplicadas');
        setText('badgeMuestraInterpretacionPsi', stats.total + ' registros analizados');
        setText('lblConteoTablaPsi', stats.total + ' registros disponibles');

        var topPref = stats.preferencias[0] || null;
        var segPref = stats.preferencias[1] || null;
        var topSub = stats.subsistemas[0] || null;
        var genDominante = stats.generos.find(function (g) { return g.label !== 'Sin especificar'; }) || stats.generos[0] || null;

        var textoPref = topPref
            ? 'La mayor inclinación vocacional y preferencia de estudio se concentra en ' + topPref.label +
              ' (' + topPref.pct + '% de las evaluaciones vocacionales, ' + topPref.count + ' casos)' +
              (segPref ? ', seguida por ' + segPref.label + ' (' + segPref.pct + '%).' : '.')
            : 'No hay evaluaciones de orientación vocacional bajo los filtros actuales.';

        var textoSubGen = '';
        if (topSub && genDominante) {
            textoSubGen = 'El subsistema líder en la selección es ' + topSub.label + ' (' + topSub.total + ' baterías; preferencia: ' + topSub.top_area + '). ' +
                'Por género, ' + genDominante.label + ' aporta ' + genDominante.total + ' registros' +
                (genDominante.vocacional > 0 ? ' con afinidad principal hacia ' + genDominante.top_area + '.' : '.');
        } else if (topSub) {
            textoSubGen = 'El subsistema con mayor representación es ' + topSub.label + ' (' + topSub.total + ' baterías).';
        } else {
            textoSubGen = 'Sin registros suficientes para agrupar por subsistema y género.';
        }

        var textoCi = stats.promedioCi !== null
            ? 'El índice promedio estandarizado de Resolución Práctica es ~' + stats.promedioCi +
              ' a partir de ' + stats.totalIq + ' evaluaciones lógicas aplicadas.'
            : 'Sin evaluaciones de Resolución Práctica dentro de los filtros seleccionados.';

        setText('interpPrefDominante', textoPref);
        setText('interpSubsistemaGenero', textoSubGen);
        setText('interpCapacidadLogica', textoCi);
    }

    function renderizarGraficas(stats, intento) {
        var n = typeof intento === 'number' ? intento : 0;
        if (typeof window.Chart !== 'function') {
            if (n < 25) {
                setTimeout(function () { renderizarGraficas(stats, n + 1); }, 180);
            }
            return;
        }

        var tema = obtenerColoresTema();

        // 1. Preferencias de estudio (barras horizontales)
        var cPref = document.getElementById('chartPsiPreferenciasEstudio');
        if (cPref) {
            if (cPref._riChart) cPref._riChart.destroy();
            var hayPrefs = stats.preferencias.length > 0;
            cPref._riChart = new window.Chart(cPref, {
                type: 'bar',
                data: {
                    labels: hayPrefs ? stats.preferencias.map(function (x) { return x.label; }) : ['Sin perfiles vocacionales'],
                    datasets: [{
                        label: 'Estudiantes / Baterías',
                        data: hayPrefs ? stats.preferencias.map(function (x) { return x.count; }) : [0],
                        backgroundColor: hayPrefs ? stats.preferencias.map(function (_x, i) { return PALETA_TEAL_ORO[i % PALETA_TEAL_ORO.length]; }) : ['#94a3b8'],
                        borderRadius: 6
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        x: { beginAtZero: true, ticks: { color: tema.texto, precision: 0 }, grid: { color: tema.reja } },
                        y: { ticks: { color: tema.texto, font: { size: 11 } }, grid: { display: false } }
                    }
                }
            });
        }

        // 2. Comparativa por Subsistema
        var cSub = document.getElementById('chartPsiSubsistemas');
        if (cSub) {
            if (cSub._riChart) cSub._riChart.destroy();
            var subs = stats.subsistemas.slice(0, 8);
            cSub._riChart = new window.Chart(cSub, {
                type: 'bar',
                data: {
                    labels: subs.length ? subs.map(function (x) { return x.label; }) : ['Sin subsistemas'],
                    datasets: [
                        {
                            label: 'Orientación Vocacional',
                            data: subs.length ? subs.map(function (x) { return x.vocacional; }) : [0],
                            backgroundColor: '#0f766e',
                            borderRadius: 5
                        },
                        {
                            label: 'Resolución Práctica',
                            data: subs.length ? subs.map(function (x) { return x.iq; }) : [0],
                            backgroundColor: '#f59e0b',
                            borderRadius: 5
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { labels: { color: tema.texto } } },
                    scales: {
                        x: { ticks: { color: tema.texto }, grid: { display: false } },
                        y: { beginAtZero: true, ticks: { color: tema.texto, precision: 0 }, grid: { color: tema.reja } }
                    }
                }
            });
        }

        // 3. Distribución por Género
        var cGen = document.getElementById('chartPsiGenero');
        if (cGen) {
            if (cGen._riChart) cGen._riChart.destroy();
            var gens = stats.generos;
            var tieneGen = gens.some(function (g) { return g.total > 0; });
            cGen._riChart = new window.Chart(cGen, {
                type: 'doughnut',
                data: {
                    labels: tieneGen ? gens.map(function (x) { return x.label + ' (' + x.total + ')'; }) : ['Sin datos'],
                    datasets: [{
                        data: tieneGen ? gens.map(function (x) { return x.total; }) : [1],
                        backgroundColor: tieneGen ? ['#0284c7', '#db2777', '#0f766e', '#64748b'] : ['#cbd5e1']
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { position: 'bottom', labels: { color: tema.texto } } }
                }
            });
        }

        // 4. Niveles de Resolución Práctica
        var cNiv = document.getElementById('chartPsiNivelesResolucion');
        if (cNiv) {
            if (cNiv._riChart) cNiv._riChart.destroy();
            cNiv._riChart = new window.Chart(cNiv, {
                type: 'bar',
                data: {
                    labels: stats.nivelesCi.map(function (x) { return x.label; }),
                    datasets: [{
                        label: 'Alumnos',
                        data: stats.nivelesCi.map(function (x) { return x.count; }),
                        backgroundColor: ['#059669', '#0284c7', '#f59e0b', '#94a3b8'],
                        borderRadius: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        x: { ticks: { color: tema.texto, font: { size: 10 } }, grid: { display: false } },
                        y: { beginAtZero: true, ticks: { color: tema.texto, precision: 0 }, grid: { color: tema.reja } }
                    }
                }
            });
        }
    }

    var ultimasStats = null;

    function aplicarFiltrosPsi(scope) {
        var filtros = leerFiltrosActivos(scope);
        var filas = obtenerFilasEvaluaciones(scope);
        var visibles = [];

        filas.forEach(function (tr) {
            var ok = filaCoincideFiltros(tr, filtros);
            tr.dataset.riOculto = ok ? '0' : '1';
            tr.style.display = ok ? '' : 'none';
            if (ok) {
                visibles.push(tr);
            }
        });

        var stats = calcularAnaliticaDesdeFilas(visibles);
        ultimasStats = stats;
        actualizarKpisEInterpretacion(scope, stats);
        renderizarGraficas(stats);

        var grid = window.RetoIguana?.obtenerDataGrid?.('gridPsicometrico');
        if (grid && typeof grid.refresh === 'function') {
            grid.currentPage = 1;
            grid.refresh();
        }
    }

    function filtrarTipoTest(tipo) {
        var select = document.getElementById('filtroTipoTest');
        if (select) {
            select.value = String(tipo || '');
        }
        aplicarFiltrosPsi(document);
    }

    function init(root) {
        var scope = root || document;
        var mod = scope.querySelector('#moduloPsicometricoVocacional') || document.getElementById('moduloPsicometricoVocacional');
        if (!mod) return;

        if (mod.dataset.riPsiBound !== '1') {
            mod.dataset.riPsiBound = '1';

            ['filtroTipoTest', 'filtroSubsistemaPsi', 'filtroGeneroPsi', 'filtroPlantelPsi', 'filtroMacroAreaPsi'].forEach(function (id) {
                var el = mod.querySelector('#' + id) || document.getElementById(id);
                if (el) {
                    el.addEventListener('change', function () { aplicarFiltrosPsi(mod); });
                }
            });

            var inpBusq = mod.querySelector('#filtroBusquedaPsi') || document.getElementById('filtroBusquedaPsi');
            if (inpBusq) {
                inpBusq.addEventListener('input', function () { aplicarFiltrosPsi(mod); });
            }

            var btnLimpiar = mod.querySelector('#btnLimpiarFiltrosPsi') || document.getElementById('btnLimpiarFiltrosPsi');
            if (btnLimpiar) {
                btnLimpiar.addEventListener('click', function () {
                    ['filtroTipoTest', 'filtroSubsistemaPsi', 'filtroGeneroPsi', 'filtroPlantelPsi', 'filtroMacroAreaPsi', 'filtroBusquedaPsi'].forEach(function (id) {
                        var ctrl = mod.querySelector('#' + id) || document.getElementById(id);
                        if (ctrl) ctrl.value = '';
                    });
                    aplicarFiltrosPsi(mod);
                });
            }
        }

        aplicarFiltrosPsi(mod);

        if (!window._riPsiThemeObserver) {
            window._riPsiThemeObserver = new MutationObserver(function () {
                if (document.getElementById('moduloPsicometricoVocacional') && ultimasStats) {
                    renderizarGraficas(ultimasStats);
                }
            });
            window._riPsiThemeObserver.observe(document.documentElement, {
                attributes: true,
                attributeFilter: ['class']
            });
        }
    }

    var moduloApi = {
        init: init,
        filtrarTipoTest: filtrarTipoTest,
        aplicarFiltros: function () { aplicarFiltrosPsi(document); }
    };

    window.RetoIguana.PsicometricoVocacional = moduloApi;
    window.RetoIguana.Psicometrico = moduloApi;

    if (typeof window.RetoIguana.registrarModulo === 'function') {
        window.RetoIguana.registrarModulo('psicometrico-vocacional', {
            mount: function (container) { init(container); }
        });
    }

    window.addEventListener('ri:modulo-cargado', function (ev) {
        if (ev?.detail?.modulo === 'psicometrico-vocacional') {
            init(ev.detail.container || document);
        }
    });

    if (document.readyState !== 'loading') {
        init(document);
    } else {
        document.addEventListener('DOMContentLoaded', function () { init(document); });
    }
})(window, document);
