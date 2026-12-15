/**
 * @fileoverview Evaluación Psicométrica y Vocacional - Reto Iguana ITNN
 * @description Gestión de filtrado y visualización de resultados psicométricos:
 *              tests de inteligencia (IQ) y pruebas de orientación vocacional (RIASEC).
 * @module RetoIguana/Psicometrico
 * @author Tecnológico Nacional de México / Instituto Tecnológico del Norte de Nayarit
 * @version 1.0.0
 */

(function (window, document) {
    'use strict';

    window.RetoIguana = window.RetoIguana || {};

    /**
     * @namespace Psicometrico
     * @description Controlador de la vista de evaluaciones psicométricas y vocacionales.
     */
    const Psicometrico = {
        /**
         * Filtra la tabla de evaluaciones psicométricas según el tipo de test ('iq', 'vocacional' o todos).
         * @function filtrarTipoTest
         * @memberof module:RetoIguana/Psicometrico
         * @param {string} tipo - Tipo de evaluación seleccionada.
         * @returns {void}
         */
        filtrarTipoTest(tipo) {
            const rows = document.querySelectorAll('#tablaEvaluacionesIq tbody tr');
            rows.forEach(row => {
                if (!tipo || row.className.includes('row-tipo-' + tipo)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        }
    };

    // Publicación en Namespace
    window.RetoIguana.Psicometrico = Psicometrico;

    // Alias global para retrocompatibilidad con Blade
    window.filtrarTipoTest = Psicometrico.filtrarTipoTest.bind(Psicometrico);

})(window, document);
