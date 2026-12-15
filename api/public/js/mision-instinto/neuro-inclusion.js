/**
 * Módulo Neuro-Inclusivo Oficial — Misión Instinto L1 y L2 (SPEC-004)
 * 100% CSP-safe (sin scripts inline ni inyección HTML dinámica).
 * Capacidades:
 *   1. Modo Lectura Amigable para Dislexia (persistido en localStorage).
 *   2. Audio-Lectura TTS en español (window.speechSynthesis).
 *   3. Viewport Lock absoluto (h-dvh w-screen overflow-hidden).
 */
(function () {
    'use strict';

    const KEY_DISLEXIA = 'ri_mi_modo_dislexia';
    const KEY_TTS = 'ri_mi_audio_tts';

    function leerStorage(key) {
        try {
            return window.localStorage.getItem(key) === '1';
        } catch (_) {
            return false;
        }
    }

    function guardarStorage(key, activo) {
        try {
            window.localStorage.setItem(key, activo ? '1' : '0');
        } catch (_) {
            // Ignorar si el navegador bloquea storage
        }
    }

    const estado = {
        dislexia: leerStorage(KEY_DISLEXIA),
        tts: leerStorage(KEY_TTS),
        viewportLock: false,
    };

    function aplicarDislexia(activo) {
        estado.dislexia = Boolean(activo);
        guardarStorage(KEY_DISLEXIA, estado.dislexia);
        document.documentElement.classList.toggle('mi-modo-dislexia', estado.dislexia);
        document.querySelectorAll('[data-mi-toggle-dislexia]').forEach(function (btn) {
            btn.setAttribute('aria-pressed', estado.dislexia ? 'true' : 'false');
            btn.classList.toggle('is-active', estado.dislexia);
        });
    }

    function detenerTts() {
        if ('speechSynthesis' in window) {
            try {
                window.speechSynthesis.cancel();
            } catch (_) {
                // Sin soporte activo
            }
        }
    }

    function leerTexto(texto) {
        if (!estado.tts || !texto || !('speechSynthesis' in window)) {
            return;
        }
        const limpio = String(texto).replace(/\s+/g, ' ').trim();
        if (!limpio) {
            return;
        }
        detenerTts();
        const utterance = new SpeechSynthesisUtterance(limpio);
        utterance.lang = 'es-MX';
        utterance.rate = 0.94;
        utterance.pitch = 1.0;
        window.speechSynthesis.speak(utterance);
    }

    function leerObjetivoActual(scope) {
        const root = scope || document;
        const target = root.querySelector('[data-mi-tts-target]:not(.hidden)') || root.querySelector('[data-mi-tts-target]');
        if (target && target.textContent) {
            leerTexto(target.textContent);
        }
    }

    function aplicarTts(activo, scope) {
        estado.tts = Boolean(activo);
        guardarStorage(KEY_TTS, estado.tts);
        if (!estado.tts) {
            detenerTts();
        }
        document.querySelectorAll('[data-mi-toggle-tts]').forEach(function (btn) {
            btn.setAttribute('aria-pressed', estado.tts ? 'true' : 'false');
            btn.classList.toggle('is-active', estado.tts);
        });
        if (estado.tts) {
            leerObjetivoActual(scope);
        }
    }

    function aplicarViewportLock(activo, targetSelector) {
        estado.viewportLock = Boolean(activo);
        const target = targetSelector
            ? document.querySelector(targetSelector)
            : document.querySelector('[data-mi-viewport-target]');

        document.documentElement.classList.toggle('overflow-hidden', estado.viewportLock);
        document.body.classList.toggle('overflow-hidden', estado.viewportLock);

        if (target) {
            target.classList.toggle('mi-viewport-lock', estado.viewportLock);
            target.classList.toggle('h-dvh', estado.viewportLock);
            target.classList.toggle('w-screen', estado.viewportLock);
            target.classList.toggle('overflow-hidden', estado.viewportLock);
        }

        document.querySelectorAll('[data-mi-toggle-viewport]').forEach(function (btn) {
            btn.setAttribute('aria-pressed', estado.viewportLock ? 'true' : 'false');
            btn.classList.toggle('is-active', estado.viewportLock);
        });
    }

    function bindToolbar(root) {
        const scope = root || document;
        scope.querySelectorAll('[data-mi-toggle-dislexia]').forEach(function (btn) {
            if (btn.dataset.miBound === '1') return;
            btn.dataset.miBound = '1';
            btn.addEventListener('click', function () {
                aplicarDislexia(!estado.dislexia);
            });
        });

        scope.querySelectorAll('[data-mi-toggle-tts]').forEach(function (btn) {
            if (btn.dataset.miBound === '1') return;
            btn.dataset.miBound = '1';
            btn.addEventListener('click', function () {
                aplicarTts(!estado.tts, scope);
            });
        });

        scope.querySelectorAll('[data-mi-tts-leer]').forEach(function (btn) {
            if (btn.dataset.miBound === '1') return;
            btn.dataset.miBound = '1';
            btn.addEventListener('click', function () {
                if (!estado.tts) {
                    aplicarTts(true, scope);
                } else {
                    leerObjetivoActual(scope);
                }
            });
        });

        scope.querySelectorAll('[data-mi-toggle-viewport]').forEach(function (btn) {
            if (btn.dataset.miBound === '1') return;
            btn.dataset.miBound = '1';
            btn.addEventListener('click', function () {
                aplicarViewportLock(!estado.viewportLock, btn.dataset.miViewportSelector || null);
            });
        });

        aplicarDislexia(estado.dislexia);
        aplicarTts(estado.tts, scope);
    }

    document.addEventListener('keydown', function (ev) {
        if (ev.key === 'Escape' && estado.viewportLock) {
            aplicarViewportLock(false, null);
        }
    });

    window.RiNeuroInclusion = {
        boot: bindToolbar,
        aplicarDislexia: aplicarDislexia,
        aplicarTts: aplicarTts,
        leerTexto: leerTexto,
        detenerTts: detenerTts,
        aplicarViewportLock: aplicarViewportLock,
        estado: function () {
            return {
                dislexia: estado.dislexia,
                tts: estado.tts,
                viewportLock: estado.viewportLock,
            };
        },
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { bindToolbar(document); });
    } else {
        bindToolbar(document);
    }
})();
