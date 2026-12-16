/**
 * SPEC-024: Gráficas CSP-Safe para Reporte Pedagógico Diferenciado (cero <script> inline).
 */
(function () {
    'use strict';

    function renderChartsPedagogico() {
        const dataEl = document.getElementById('reportePedagogicoChartsData');
        if (!dataEl) return;

        if (typeof window.Chart !== 'function') {
            window.setTimeout(renderChartsPedagogico, 180);
            return;
        }

        let payload = {};
        try {
            payload = JSON.parse(dataEl.textContent || '{}');
        } catch {
            payload = {};
        }

        const ejes = Array.isArray(payload.ejes) ? payload.ejes : [];
        const subs = Array.isArray(payload.subs) ? payload.subs : [];

        const c1 = document.getElementById('chartPedagogicoEjes');
        if (c1) {
            if (c1._riChart) c1._riChart.destroy();
            c1._riChart = new window.Chart(c1, {
                type: 'bar',
                data: {
                    labels: ejes.length ? ejes.map((x) => x.nombre) : ['Sin datos'],
                    datasets: [{
                        label: 'Promedio (pts)',
                        data: ejes.length ? ejes.map((x) => x.promedio) : [0],
                        backgroundColor: '#0f766e',
                        borderRadius: 6,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: { y: { beginAtZero: true, max: 100 } },
                    plugins: { legend: { display: false } },
                },
            });
        }

        const c2 = document.getElementById('chartPedagogicoSubsistemas');
        if (c2) {
            if (c2._riChart) c2._riChart.destroy();
            c2._riChart = new window.Chart(c2, {
                type: 'bar',
                data: {
                    labels: subs.length ? subs.map((x) => x.nombre) : ['Sin datos'],
                    datasets: [{
                        label: 'Promedio (pts)',
                        data: subs.length ? subs.map((x) => x.promedio) : [0],
                        backgroundColor: '#0d1b33',
                        borderRadius: 6,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: { y: { beginAtZero: true, max: 100 } },
                    plugins: { legend: { display: false } },
                },
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', renderChartsPedagogico);
    } else {
        renderChartsPedagogico();
    }
    window.addEventListener('ri:modulo-cargado', (ev) => {
        if (!ev?.detail?.modulo || ev.detail.modulo === 'reporte-pedagogico') {
            renderChartsPedagogico();
        }
    });
})();
