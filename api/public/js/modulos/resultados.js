/**
 * @fileoverview Filtros y Visualización de Resultados Dictaminados - Reto Iguana ITNN
 * @description Gestión de filtrado dinámico por eje temático (Matemáticas, Física, Química, Biología)
 *              en la tabla oficial de calificaciones y dictámenes de examen.
 * @module RetoIguana/Resultados
 * @author Tecnológico Nacional de México / Instituto Tecnológico del Norte de Nayarit
 * @version 1.0.0
 */

(function (window, document) {
    'use strict';

    window.RetoIguana = window.RetoIguana || {};

    /**
     * @namespace Resultados
     * @description Controlador de la vista de resultados de sustentantes.
     */
    const Resultados = {
        /**
         * Filtra las filas de la tabla de resultados según el eje temático seleccionado.
         * @function filtrarResultadosPorEje
         * @memberof module:RetoIguana/Resultados
         * @param {string} eje - Código del eje temático ('MAT', 'FIS', 'QUI', 'BIO' o cadena vacía para todos).
         * @returns {void}
         */
        filtrarResultadosPorEje(eje) {
            const rows = document.querySelectorAll('#tablaResultadosExamen tbody tr');
            rows.forEach(row => {
                if (!eje || row.className.includes('row-eje-' + eje)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        }
    };

    if (!document.body.dataset.resultadosListeners) {
        document.body.dataset.resultadosListeners = '1';
        document.addEventListener('click', (e) => {
            const btn = e.target.closest('.btn-navegar-modulo-resultados[data-modulo-destino]');
            if (btn) {
                const mod = btn.getAttribute('data-modulo-destino');
                if (mod && typeof window.cargarModuloAsincrono === 'function') {
                    window.cargarModuloAsincrono(mod);
                }
            }
        });
        document.addEventListener('change', (e) => {
            if (e.target && e.target.id === 'filtroEjeResultados') {
                Resultados.filtrarResultadosPorEje(e.target.value);
            }
        });
    }

    // Publicación en Namespace
    window.RetoIguana.Resultados = Resultados;

    // Alias global para retrocompatibilidad con Blade onchange
    window.filtrarResultadosPorEje = Resultados.filtrarResultadosPorEje.bind(Resultados);

})(window, document);
