/**
 * Protección Global de Formularios — Reto Iguana ITNN (SPEC-003)
 * 100% CSP-safe (sin scripts inline ni inyección HTML dinámica).
 * - Anti-doble envío (`data-ri-guard-submit="1"`): deshabilita botón submit y muestra "Guardando...".
 * - Dirty-state (`data-ri-dirty-guard="1"`): advierte al salir si existen cambios sin guardar.
 */
(function () {
    'use strict';

    const dirtyForms = new Set();

    function markDirty(form) {
        if (!form || form.dataset.riDirtyGuard !== '1') return;
        form.dataset.riIsDirty = '1';
        dirtyForms.add(form);
    }

    function clearDirty(form) {
        if (!form) return;
        form.dataset.riIsDirty = '0';
        dirtyForms.delete(form);
    }

    function bindForm(form) {
        if (!form || form.dataset.riFormGuardInit === '1') return;
        form.dataset.riFormGuardInit = '1';

        if (form.dataset.riDirtyGuard === '1') {
            ['input', 'change'].forEach(function (evName) {
                form.addEventListener(evName, function () {
                    markDirty(form);
                });
            });
            form.addEventListener('reset', function () {
                clearDirty(form);
            });
        }

        if (form.dataset.riGuardSubmit === '1') {
            form.addEventListener('submit', function () {
                const submitBtn = form.querySelector('button[type="submit"]:not([disabled])');
                if (!submitBtn) return;

                if (submitBtn.dataset.riSubmitting === '1') {
                    return;
                }
                submitBtn.dataset.riSubmitting = '1';
                submitBtn.disabled = true;
                submitBtn.setAttribute('aria-busy', 'true');

                const labelSpan = submitBtn.querySelector('span');
                if (labelSpan) {
                    submitBtn.dataset.riOriginalText = labelSpan.textContent || '';
                    labelSpan.textContent = submitBtn.dataset.riLoadingText || 'Guardando...';
                }

                // Liberación de respaldo si el envío es AJAX gestionado por módulo externo
                window.setTimeout(function () {
                    if (submitBtn.dataset.riSubmitting === '1') {
                        submitBtn.dataset.riSubmitting = '0';
                        submitBtn.disabled = false;
                        submitBtn.removeAttribute('aria-busy');
                        if (labelSpan && submitBtn.dataset.riOriginalText) {
                            labelSpan.textContent = submitBtn.dataset.riOriginalText;
                        }
                    }
                }, 4000);
            });
        }
    }

    window.addEventListener('beforeunload', function (ev) {
        if (dirtyForms.size > 0) {
            ev.preventDefault();
            ev.returnValue = '';
        }
    });

    function bootAll(container) {
        const scope = container || document;
        scope.querySelectorAll('form[data-ri-guard-submit="1"], form[data-ri-dirty-guard="1"]').forEach(bindForm);
    }

    window.RiFormGuard = {
        bootAll: bootAll,
        bindForm: bindForm,
        markDirty: markDirty,
        clearDirty: clearDirty,
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { bootAll(document); });
    } else {
        bootAll(document);
    }
})();
