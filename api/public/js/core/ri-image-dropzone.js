/**
 * Componente Global Drag & Drop de Imágenes — Reto Iguana ITNN (SPEC-003)
 * 100% CSP-safe (sin scripts inline ni inyección HTML dinámica).
 * Valida MIME/extensión, peso máximo en MB, decodificación real vía Image() y dimensiones.
 */
(function () {
    'use strict';

    function initDropzone(root) {
        if (!root || root.dataset.riDropzoneInit === '1') {
            return;
        }
        root.dataset.riDropzoneInit = '1';

        const area = root.querySelector('[data-ri-dropzone-area]');
        const input = root.querySelector('[data-ri-dropzone-input]');
        const previewWrap = root.querySelector('[data-ri-dropzone-preview-wrap]');
        const previewImg = root.querySelector('[data-ri-dropzone-preview-img]');
        const emptyBox = root.querySelector('[data-ri-dropzone-empty]');
        const metaEl = root.querySelector('[data-ri-dropzone-meta]');
        const errorEl = root.querySelector('[data-ri-dropzone-error]');
        const btnBrowse = root.querySelector('[data-ri-dropzone-browse]');
        const btnClear = root.querySelector('[data-ri-dropzone-clear]');

        if (!area || !input) {
            return;
        }

        const acceptedMimes = String(root.dataset.accept || '')
            .split(',')
            .map((s) => s.trim().toLowerCase())
            .filter(Boolean);
        const maxMb = Number(root.dataset.maxMb || 3);
        const minW = Number(root.dataset.minW || 0);
        const minH = Number(root.dataset.minH || 0);
        const maxW = Number(root.dataset.maxW || 10000);
        const maxH = Number(root.dataset.maxH || 10000);

        let activeObjectUrl = null;

        function setError(msg) {
            if (!errorEl) return;
            if (msg) {
                errorEl.textContent = msg;
                errorEl.classList.remove('hidden');
                area.classList.add('is-invalid');
            } else {
                errorEl.textContent = '';
                errorEl.classList.add('hidden');
                area.classList.remove('is-invalid');
            }
        }

        function revokeActiveUrl() {
            if (activeObjectUrl) {
                URL.revokeObjectURL(activeObjectUrl);
                activeObjectUrl = null;
            }
        }

        function clearSelection() {
            revokeActiveUrl();
            input.value = '';
            setError('');
            if (previewImg) previewImg.removeAttribute('src');
            if (previewWrap) previewWrap.classList.add('hidden');
            if (emptyBox) emptyBox.classList.remove('hidden');
            if (btnClear) btnClear.classList.add('hidden');
            if (metaEl) metaEl.textContent = 'Sin imagen seleccionada';
            root.dispatchEvent(new CustomEvent('ri:dropzone:cleared', { bubbles: true }));
        }

        function assignFileToInput(file) {
            try {
                const dt = new DataTransfer();
                dt.items.add(file);
                input.files = dt.files;
            } catch (_) {
                // Fallback en navegadores antiguos sin constructor DataTransfer
            }
        }

        function validateAndPreview(file, fromDrop) {
            setError('');
            if (!file) {
                return;
            }

            const mime = String(file.type || '').toLowerCase();
            if (acceptedMimes.length > 0 && !acceptedMimes.includes(mime)) {
                setError('Formato no permitido. Usa: ' + acceptedMimes.join(', ') + '.');
                input.value = '';
                return;
            }

            const maxBytes = maxMb * 1024 * 1024;
            if (file.size <= 0 || file.size > maxBytes) {
                setError('El archivo excede el límite máximo permitido de ' + maxMb + ' MB.');
                input.value = '';
                return;
            }

            const tempUrl = URL.createObjectURL(file);
            const probe = new Image();

            probe.onload = function () {
                const w = probe.naturalWidth || 0;
                const h = probe.naturalHeight || 0;

                if (w < minW || h < minH) {
                    URL.revokeObjectURL(tempUrl);
                    setError('Dimensiones insuficientes (' + w + '×' + h + ' px). Mínimo: ' + minW + '×' + minH + ' px.');
                    input.value = '';
                    return;
                }
                if (w > maxW || h > maxH) {
                    URL.revokeObjectURL(tempUrl);
                    setError('Dimensiones excesivas (' + w + '×' + h + ' px). Máximo: ' + maxW + '×' + maxH + ' px.');
                    input.value = '';
                    return;
                }

                revokeActiveUrl();
                activeObjectUrl = tempUrl;

                if (fromDrop) {
                    assignFileToInput(file);
                }

                if (previewImg) previewImg.src = activeObjectUrl;
                if (previewWrap) previewWrap.classList.remove('hidden');
                if (emptyBox) emptyBox.classList.add('hidden');
                if (btnClear) btnClear.classList.remove('hidden');

                if (metaEl) {
                    const kb = Math.max(1, Math.round(file.size / 1024));
                    metaEl.textContent = file.name + ' · ' + w + '×' + h + ' px · ' + kb + ' KB';
                }

                root.dispatchEvent(new CustomEvent('ri:dropzone:valid', {
                    bubbles: true,
                    detail: { file: file, width: w, height: h, mime: mime }
                }));
            };

            probe.onerror = function () {
                URL.revokeObjectURL(tempUrl);
                setError('El archivo seleccionado está dañado o no es una imagen válida.');
                input.value = '';
            };

            probe.src = tempUrl;
        }

        area.addEventListener('click', function (ev) {
            if (ev.target === input) return;
            input.click();
        });

        area.addEventListener('keydown', function (ev) {
            if (ev.key === 'Enter' || ev.key === ' ') {
                ev.preventDefault();
                input.click();
            }
        });

        if (btnBrowse) {
            btnBrowse.addEventListener('click', function () {
                input.click();
            });
        }

        if (btnClear) {
            btnClear.addEventListener('click', clearSelection);
        }

        input.addEventListener('change', function () {
            const file = input.files && input.files[0];
            if (file) {
                validateAndPreview(file, false);
            }
        });

        ['dragenter', 'dragover'].forEach(function (evtName) {
            area.addEventListener(evtName, function (ev) {
                ev.preventDefault();
                ev.stopPropagation();
                area.classList.add('is-dragover');
            });
        });

        ['dragleave', 'dragend'].forEach(function (evtName) {
            area.addEventListener(evtName, function (ev) {
                ev.preventDefault();
                ev.stopPropagation();
                area.classList.remove('is-dragover');
            });
        });

        area.addEventListener('drop', function (ev) {
            ev.preventDefault();
            ev.stopPropagation();
            area.classList.remove('is-dragover');
            const files = ev.dataTransfer && ev.dataTransfer.files;
            if (files && files.length > 0) {
                validateAndPreview(files[0], true);
            }
        });
    }

    function bootAll(container) {
        const scope = container || document;
        scope.querySelectorAll('[data-ri-dropzone="1"]').forEach(initDropzone);
    }

    window.RiImageDropzone = { init: initDropzone, bootAll: bootAll };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { bootAll(document); });
    } else {
        bootAll(document);
    }
})();
