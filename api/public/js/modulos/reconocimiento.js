/**
 * @fileoverview Visualizador y Generador de Reconocimientos Oficiales - Reto Iguana ITNN
 * @description Controla el renderizado responsivo del diploma oficial, la exportación
 *              a documento PDF de alta fidelidad vía html2pdf.js, el envío asíncrono
 *              por correo electrónico y las notificaciones toast institucionales.
 * @module RetoIguana/Reconocimiento
 * @author Tecnológico Nacional de México / Instituto Tecnológico del Norte de Nayarit
 * @version 1.0.0
 */

(function (window, document) {
    'use strict';

    window.RetoIguana = window.RetoIguana || {};

    /**
     * @namespace Reconocimiento
     * @description Controlador de previsualización y exportación de certificados oficiales.
     */
    const Reconocimiento = {
        /**
         * Obtiene las opciones de configuración para la biblioteca html2pdf.
         * @function getHtml2PdfOptions
         * @memberof module:RetoIguana/Reconocimiento
         * @returns {Object} Configuración para la conversión a PDF.
         */
        getHtml2PdfOptions() {
            const cfg = window.RetoIguana.ReconocimientoConfig || {};
            const studentName = cfg.studentName || window.studentName || 'Participante';
            return {
                margin: 0,
                filename: `Reconocimiento_${studentName}.pdf`,
                image: { type: 'jpeg', quality: 1.0 },
                html2canvas: { scale: 2, useCORS: true, letterRendering: true },
                jsPDF: { unit: 'in', format: 'letter', orientation: 'portrait' }
            };
        },

        /**
         * Muestra una notificación emergente tipo toast institucional.
         * @function showToast
         * @memberof module:RetoIguana/Reconocimiento
         * @param {string} msg - Mensaje a mostrar.
         * @param {string} [type='info'] - Tipo ('info', 'success', 'error').
         * @param {boolean} [persist=false] - Si debe permanecer visible indefinidamente.
         * @returns {void}
         */
        showToast(msg, type = 'info', persist = false) {
            const toast = document.getElementById('toastNotification');
            const icon = document.getElementById('toastIcon');
            const text = document.getElementById('toastMessage');
            if (!toast || !icon || !text) return;

            toast.className = 'toast-notification show ' + type;
            text.innerText = msg;

            if (type === 'success') {
                icon.className = 'fas fa-check-circle';
            } else if (type === 'error') {
                icon.className = 'fas fa-exclamation-circle';
            } else if (type === 'info') {
                icon.className = persist ? 'fas fa-spinner fa-spin' : 'fas fa-info-circle';
            }

            if (!persist) {
                setTimeout(() => {
                    toast.classList.remove('show');
                }, 4000);
            }
        },

        /**
         * Genera y descarga el documento PDF del reconocimiento en el dispositivo del usuario.
         * @function descargarPDF
         * @memberof module:RetoIguana/Reconocimiento
         * @returns {void}
         */
        descargarPDF() {
            this.showToast('Generando documento PDF de alta fidelidad...', 'info', true);
            const element = document.querySelector('.certificate-container');
            if (!element) return;

            if (typeof window.html2pdf === 'function') {
                window.html2pdf().set(this.getHtml2PdfOptions()).from(element).save().then(() => {
                    this.showToast('¡Tu reconocimiento se ha descargado con éxito!', 'success');
                }).catch(err => {
                    console.error('Error al generar PDF:', err);
                    this.showToast('Error al generar el PDF.', 'error');
                });
            } else {
                window.print();
            }
        },

        /**
         * Envía por correo electrónico el reconocimiento oficial al destinatario registrado.
         * @async
         * @function enviarPorCorreo
         * @memberof module:RetoIguana/Reconocimiento
         * @returns {Promise<void>}
         */
        async enviarPorCorreo() {
            const cfg = window.RetoIguana.ReconocimientoConfig || {};
            const btn = document.getElementById('btnSendEmail');
            if (btn) btn.disabled = true;
            this.showToast('Generando certificado oficial y enviando al correo...', 'info', true);

            try {
                const formData = new FormData();
                formData.append('tipo', cfg.tipo || 'participacion');
                if (cfg.lugar) formData.append('lugar', cfg.lugar);
                if (cfg.categoria) formData.append('categoria', cfg.categoria);

                const sendUrl = cfg.sendUrl || window.location.href;
                const csrfToken = cfg.csrfToken || document.querySelector('meta[name="csrf-token"]')?.content || '';

                const response = await fetch(sendUrl, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrfToken },
                    body: formData
                });

                const data = await response.json();

                if (response.ok) {
                    this.showToast(data.message || 'El correo ha sido enviado con éxito.', 'success');
                } else {
                    this.showToast(data.message || 'Error al intentar enviar el correo.', 'error');
                }
            } catch (e) {
                console.error(e);
                this.showToast('Error en la conexión con el servidor o generación del PDF.', 'error');
            } finally {
                if (btn) btn.disabled = false;
            }
        },

        /**
         * Ajusta la escala visual del contenedor del certificado para ajustarse al ancho de pantalla.
         * @function resizeCertificate
         * @memberof module:RetoIguana/Reconocimiento
         * @returns {void}
         */
        resizeCertificate() {
            const container = document.querySelector('.certificate-container');
            const wrapper = document.querySelector('.certificate-wrapper');
            if (!container || !wrapper) return;

            const wrapperWidth = wrapper.offsetWidth;
            const scale = Math.min(wrapperWidth / 816, 1);

            container.style.transform = `scale(${scale})`;
            container.style.transformOrigin = 'top center';
            wrapper.style.height = `${1056 * scale}px`;
        },

        /**
         * Inicializa la interfaz y escucha de eventos del visor de reconocimientos.
         * @function init
         * @memberof module:RetoIguana/Reconocimiento
         * @returns {void}
         */
        init() {
            this.resizeCertificate();
            window.addEventListener('resize', () => this.resizeCertificate());

            this.showToast('Reconocimiento generado y listo para guardar.', 'success');

            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.get('send_email') === 'true') {
                setTimeout(() => {
                    this.enviarPorCorreo();
                }, 1000);
            }
        }
    };

    // Publicación en Namespace
    window.RetoIguana.Reconocimiento = Reconocimiento;

    // Exportación de aliases globales para retrocompatibilidad
    window.getHtml2PdfOptions = Reconocimiento.getHtml2PdfOptions.bind(Reconocimiento);
    window.showToast = Reconocimiento.showToast.bind(Reconocimiento);
    window.descargarPDF = Reconocimiento.descargarPDF.bind(Reconocimiento);
    window.enviarPorCorreo = Reconocimiento.enviarPorCorreo.bind(Reconocimiento);
    window.resizeCertificate = Reconocimiento.resizeCertificate.bind(Reconocimiento);

    // Auto-arranque
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => Reconocimiento.init());
    } else {
        Reconocimiento.init();
    }

})(window, document);
