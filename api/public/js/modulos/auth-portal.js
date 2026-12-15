/**
 * Reto Iguana ITNN — Controlador desacoplado de vistas de Autenticación (PLA-147)
 * Opera bajo CSP estricta (sin scripts inline ni atributos on*).
 */
(function () {
    'use strict';

    function initAuthPortal() {
        try {
            document.documentElement.classList.remove('dark');
            document.documentElement.setAttribute('data-theme', 'light');
        } catch (_) {}

        // 1. Login: prevención de bfcache, mostrar contraseña y renovación automática de CSRF
        var formLogin = document.getElementById('formLoginPlataforma');
        if (formLogin) {
            window.addEventListener('pageshow', function (event) {
                if (event.persisted) {
                    window.location.reload();
                }
            });

            var btnToggle = document.getElementById('btnTogglePasswordLogin');
            var inputPassword = document.getElementById('inputPassword');
            var iconToggle = document.getElementById('togglePasswordIcon');
            if (btnToggle && inputPassword && iconToggle) {
                btnToggle.addEventListener('click', function () {
                    var visible = inputPassword.type === 'text';
                    inputPassword.type = visible ? 'password' : 'text';
                    iconToggle.classList.toggle('fa-eye', visible);
                    iconToggle.classList.toggle('fa-eye-slash', !visible);
                });
            }

            var csrfUrl = formLogin.getAttribute('data-csrf-url') || '';
            var tiempoInicio = Date.now();

            async function refrescarTokenCsrf() {
                if (!csrfUrl) return;
                try {
                    var res = await fetch(csrfUrl, {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                    });
                    if (res.ok) {
                        var data = await res.json();
                        if (data && data.csrf_token) {
                            document.querySelectorAll('input[name="_token"]').forEach(function (el) {
                                el.value = data.csrf_token;
                            });
                            var meta = document.querySelector('meta[name="csrf-token"]');
                            if (meta) {
                                meta.setAttribute('content', data.csrf_token);
                            }
                        }
                    }
                } catch (_) {}
            }

            formLogin.addEventListener('submit', async function (e) {
                if (Date.now() - tiempoInicio > 90000) {
                    e.preventDefault();
                    await refrescarTokenCsrf();
                    formLogin.submit();
                }
            });

            setInterval(refrescarTokenCsrf, 180000);
        }

        // 2. Recuperar contraseña: normalización de identificador CURP o correo
        var inputId = document.getElementById('identificador');
        if (inputId && !formLogin) {
            inputId.addEventListener('input', function () {
                var val = inputId.value;
                if (val.includes('@')) {
                    inputId.value = val.replace(/\s+/g, '').toLowerCase();
                } else {
                    inputId.value = val.replace(/\s+/g, '').toUpperCase();
                }
            });
        }

        // 3. Restablecer contraseña: checklist en vivo y alternadores de visibilidad
        var pass = document.getElementById('password');
        var conf = document.getElementById('password_confirmation');
        if (pass && document.getElementById('regla-longitud')) {
            var marcar = function (id, ok) {
                var el = document.getElementById(id);
                if (!el) return;
                var ic = el.querySelector('i');
                if (ok) {
                    el.classList.remove('text-slate-600');
                    el.classList.add('text-teal-700', 'font-bold');
                    if (ic) ic.className = 'fas fa-circle-check text-teal-600 text-[11px]';
                } else {
                    el.classList.remove('text-teal-700', 'font-bold');
                    el.classList.add('text-slate-600');
                    if (ic) ic.className = 'fas fa-circle text-[7px] text-slate-300';
                }
            };

            var validar = function () {
                var v = pass ? pass.value : '';
                var c = conf ? conf.value : '';
                marcar('regla-longitud', v.length >= 8 && v.length <= 14);
                marcar('regla-mayus', /[A-Z]/.test(v));
                marcar('regla-minus', /[a-z]/.test(v));
                marcar('regla-num', /[0-9]/.test(v));
                marcar('regla-especial', /[@$!%*?&#^._-]/.test(v));
                marcar('regla-match', v.length > 0 && v === c);
            };

            pass.addEventListener('input', validar);
            if (conf) conf.addEventListener('input', validar);
        }

        document.querySelectorAll('[data-toggle-pass]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var targetId = btn.getAttribute('data-toggle-pass');
                var input = targetId ? document.getElementById(targetId) : null;
                if (!input) return;
                var icon = btn.querySelector('i');
                if (input.type === 'password') {
                    input.type = 'text';
                    if (icon) icon.className = 'fas fa-eye-slash text-sm';
                } else {
                    input.type = 'password';
                    if (icon) icon.className = 'fas fa-eye text-sm';
                }
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAuthPortal);
    } else {
        initAuthPortal();
    }
})();
