/**
 * @fileoverview Panel del Orientador / Coach (Enfoque No Etiquetador + Privacidad n>=10)
 * @module RetoIguana/OrientadorVocacional
 * Módulo ES6 externo CSP-seguro: sin scripts inline, sin .innerHTML inseguro.
 */

function aplicarAnchosBarras(scope) {
    (scope || document).querySelectorAll('[data-ri-bar-pct]').forEach((bar) => {
        const val = Math.min(100, Math.max(0, Number(bar.getAttribute('data-ri-bar-pct') || 0)));
        bar.style.width = `${val}%`;
    });
}

function enlazarFiltroOrientador(scope) {
    const mod = (scope || document).querySelector('#moduloOrientador') || document.getElementById('moduloOrientador');
    if (!mod) return;

    aplicarAnchosBarras(mod);

    if (mod.dataset.riOrientBound === '1') return;
    mod.dataset.riOrientBound = '1';

    const inp = mod.querySelector('#filtroOrientadorAlumno');
    if (inp) {
        inp.addEventListener('input', () => {
            const q = inp.value.trim().toLowerCase();
            mod.querySelectorAll('#tablaOrientadorPerfiles tbody tr.fila-orientador').forEach((tr) => {
                const coincide = !q || (tr.textContent || '').toLowerCase().includes(q);
                tr.dataset.riOculto = coincide ? '0' : '1';
                tr.style.display = coincide ? '' : 'none';
            });
            const grid = window.RetoIguana?.obtenerDataGrid?.('gridOrientador');
            if (grid && typeof grid.refresh === 'function') {
                grid.currentPage = 1;
                grid.refresh();
            }
        });
    }

    mod.querySelectorAll('.btn-ver-guion-orientador').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const curp = btn.getAttribute('data-curp-orientador') || '';
            if (!curp) return;

            const base = (window.BASE_URL || '').replace(/\/+$/, '');
            try {
                const res = await fetch(`${base}/institucional/orientador/resumen?curp=${encodeURIComponent(curp)}`, {
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                });
                if (!res.ok) return;
                const data = await res.json().catch(() => null);
                const detalle = data?.detalle_alumno;
                const arqs = detalle?.arquetipos;
                if (!arqs) return;

                const panel = mod.querySelector('#panelDetalleOrientador') || document.getElementById('panelDetalleOrientador');
                if (panel) panel.classList.remove('hidden');

                const tituloEl = mod.querySelector('#detalleOrientadorTitulo') || document.getElementById('detalleOrientadorTitulo');
                if (tituloEl) {
                    const etiquetaArq = arqs.arquetipo_principal || 'Perfil en evolución';
                    const macroTxt = detalle?.nombre_macro_area ? ` · ${detalle.nombre_macro_area}` : '';
                    tituloEl.textContent = `Perfil Orientador · ${curp} (${etiquetaArq}${macroTxt})`;
                }

                const confEl = mod.querySelector('#detalleOrientadorConfianza') || document.getElementById('detalleOrientadorConfianza');
                if (confEl) {
                    confEl.textContent = `Confianza: ${arqs.nivel_confianza || 'BAJO'}`;
                }

                const fUl = mod.querySelector('#detalleOrientadorFortalezas') || document.getElementById('detalleOrientadorFortalezas');
                if (fUl) {
                    fUl.textContent = '';
                    (arqs.fortalezas || []).forEach((f) => {
                        const li = document.createElement('li');
                        li.textContent = String(f);
                        fUl.appendChild(li);
                    });
                }

                const aUl = mod.querySelector('#detalleOrientadorAreas') || document.getElementById('detalleOrientadorAreas');
                if (aUl) {
                    aUl.textContent = '';
                    (arqs.areas_a_explorar || []).forEach((a) => {
                        const li = document.createElement('li');
                        li.textContent = String(a);
                        aUl.appendChild(li);
                    });
                }

                const guionEl = mod.querySelector('#detalleOrientadorGuion') || document.getElementById('detalleOrientadorGuion');
                if (guionEl) {
                    guionEl.textContent = String(arqs.guion_conversacion || '');
                }

                const rutaEl = mod.querySelector('#detalleOrientadorRuta') || document.getElementById('detalleOrientadorRuta');
                if (rutaEl) {
                    rutaEl.textContent = arqs.ruta_no_universitaria
                        ? `Ruta técnica complementaria: ${arqs.ruta_no_universitaria}`
                        : '';
                }
            } catch (_) {
                // Silencio seguro ante cancelación de red
            }
        });
    });
}

export function initOrientadorVocacional(scope = document) {
    enlazarFiltroOrientador(scope);
}

window.RetoIguana = window.RetoIguana || {};
window.RetoIguana.OrientadorVocacional = {
    init: initOrientadorVocacional,
};

if (typeof window.RetoIguana.registrarModulo === 'function') {
    window.RetoIguana.registrarModulo('orientador', {
        mount: (container) => initOrientadorVocacional(container),
    });
}

window.addEventListener('ri:modulo-cargado', (ev) => {
    if (ev?.detail?.modulo === 'orientador') {
        initOrientadorVocacional(ev.detail.container || document);
    }
});

if (document.readyState !== 'loading') {
    initOrientadorVocacional(document);
} else {
    document.addEventListener('DOMContentLoaded', () => initOrientadorVocacional(document));
}
