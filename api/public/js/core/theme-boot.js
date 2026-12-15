/**
 * Reto Iguana ITNN — Bootstrap síncrono anti-FOUC y respaldo CSP-safe de imágenes (PLA-147)
 * Reemplaza bloques <script> inline de layouts y atributos onerror="..." en vistas Blade.
 */
(function () {
    'use strict';

    var htmlEl = document.documentElement;

    // 1. Exponer URLs base desde data-attributes del documento sin scripts inline
    var baseUrl = htmlEl.getAttribute('data-base-url');
    var apiUrl = htmlEl.getAttribute('data-api-url');
    if (baseUrl) {
        window.BASE_URL = baseUrl;
    }
    if (apiUrl) {
        window.API_URL = apiUrl;
    }

    // 2. Anti-FOUC para tema visual y barra lateral
    try {
        if (htmlEl.getAttribute('data-force-light') === '1') {
            htmlEl.classList.remove('dark');
            htmlEl.setAttribute('data-theme', 'light');
        } else if (htmlEl.hasAttribute('data-user-theme')) {
            var userCurp = htmlEl.getAttribute('data-user-curp') || '';
            var dbTheme = htmlEl.getAttribute('data-user-theme') || 'light';
            if (userCurp) {
                localStorage.setItem('ri_theme_curp', userCurp);
                localStorage.setItem('theme_mode', dbTheme);
            }
            var effectiveTheme = userCurp ? dbTheme : (localStorage.getItem('theme_mode') || 'light');
            var systemDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
            if (effectiveTheme === 'dark' || (effectiveTheme === 'system' && systemDark)) {
                htmlEl.classList.add('dark');
            } else {
                htmlEl.classList.remove('dark');
            }

            var dbSidebar = htmlEl.getAttribute('data-sidebar-collapsed');
            if (userCurp && (dbSidebar === '0' || dbSidebar === '1')) {
                localStorage.setItem('sidebar_collapsed', dbSidebar === '1' ? 'true' : 'false');
            }
            var sidebarCollapsed = localStorage.getItem('sidebar_collapsed') === 'true';
            if (sidebarCollapsed && window.innerWidth >= 768) {
                htmlEl.classList.add('sidebar-is-collapsed');
            } else {
                htmlEl.classList.remove('sidebar-is-collapsed');
            }
        }
    } catch (_) {
        // Silenciar restricciones de almacenamiento privado
    }

    // 3. Manejador global en fase de captura para respaldos de imágenes sin onerror="..."
    document.addEventListener('error', function (ev) {
        var img = ev.target;
        if (!img || img.tagName !== 'IMG') {
            return;
        }

        // a) Respaldo de avatar con monograma hermano (PLA-144)
        if (img.getAttribute('data-ri-avatar-img') === '1') {
            img.classList.add('hidden');
            var nextEl = img.nextElementSibling;
            if (nextEl && nextEl.getAttribute('data-ri-avatar-fallback') === '1') {
                nextEl.classList.remove('hidden');
            }
            return;
        }

        // b) Ocultamiento limpio si el recurso opcional no existe
        if (img.getAttribute('data-ri-fallback-hide') === '1') {
            img.classList.add('hidden');
            return;
        }

        // c) Reemplazo seguro por insignia de texto (sin outerHTML/innerHTML)
        var badgeText = img.getAttribute('data-ri-fallback-badge');
        if (badgeText !== null && badgeText !== '') {
            var span = document.createElement('span');
            span.className = img.getAttribute('data-ri-fallback-badge-class')
                || 'px-2 py-0.5 bg-slate-100 text-slate-700 border border-slate-200 rounded text-[10px] font-bold';
            span.textContent = badgeText;
            img.replaceWith(span);
            return;
        }

        // d) Sustitución por URL alternativa de respaldo (una sola vez para evitar bucles)
        var fallbackSrc = img.getAttribute('data-ri-fallback-src');
        if (fallbackSrc && img.getAttribute('data-ri-fallback-applied') !== '1') {
            img.setAttribute('data-ri-fallback-applied', '1');
            img.src = fallbackSrc;
        }
    }, true);
})();
