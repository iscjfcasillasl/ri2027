/**
 * @fileoverview Motor Central y Shell de Navegación del Dashboard - Reto Iguana ITNN
 * @description Gestiona la experiencia global del usuario: conmutación de temas (Claro/Oscuro/Sistema),
 *              colapso y persistencia del sidebar, navegación asíncrona SPA con carga parcial,
 *              autocolapso inteligente de submenús acordeón por scroll, sincronización de perfil
 *              y cuadro de diálogos accesibles institucionales.
 * @module RetoIguana/DashboardShell
 * @author Tecnológico Nacional de México / Instituto Tecnológico del Norte de Nayarit
 * @version 1.0.0
 */

(function (window, document) {
    'use strict';

    window.RetoIguana = window.RetoIguana || {};

    let appDialogResolve = null;
    const temaMediaQuery = window.matchMedia('(prefers-color-scheme: dark)');

    /**
     * @namespace DashboardShell
     * @description API central del contenedor y navegación de la plataforma Reto Iguana.
     */
    const DashboardShell = {
        /**
         * @property {string} apiUrl - URL base de los endpoints REST de la API.
         */
        apiUrl: (function() {
            if (window.API_URL) return window.API_URL.replace(/\/+$/, '');
            const metaApi = document.querySelector('meta[name="api-url"]')?.getAttribute('content');
            if (metaApi) return metaApi.replace(/\/+$/, '');
            const match = window.location.pathname.match(/^(.*?\/public)/);
            if (match) return window.location.origin + match[1] + '/api';
            return '/api';
        })(),

        /**
         * @property {string} baseUrl - URL raíz de la aplicación web.
         */
        baseUrl: (function() {
            if (window.BASE_URL) return window.BASE_URL.replace(/\/+$/, '');
            const metaBase = document.querySelector('meta[name="base-url"]')?.getAttribute('content');
            if (metaBase) return metaBase.replace(/\/+$/, '');
            const match = window.location.pathname.match(/^(.*?\/public)/);
            if (match) return window.location.origin + match[1];
            return '';
        })(),

        // =====================================================================
        // 1. SISTEMA DE AVATAR POR GÉNERO E INICIALES
        // =====================================================================

        /**
         * Extrae las iniciales del nombre de una persona para desplegar en el avatar monograma.
         * @function getUserInitials
         * @param {string} [name=''] - Nombre completo del usuario.
         * @returns {string} Iniciales de 1 a 2 caracteres en mayúsculas (ej. "JU").
         */
        getUserInitials: function (name) {
            if (!name) return 'U';
            const clean = name.trim().replace(/\s+/g, ' ').toUpperCase();
            const words = clean.split(' ');
            if (words.length === 0 || !words[0]) return 'U';
            if (words.length === 1) return words[0].substring(0, Math.min(2, words[0].length));
            return words[0].charAt(0) + words[1].charAt(0);
        },

        /**
         * Sincroniza los datos de la sesión almacenados en localStorage con los elementos de la interfaz.
         * @function sincronizarDatosUsuarioUI
         * @returns {void}
         */
        sincronizarDatosUsuarioUI: function () {
            const user = JSON.parse(localStorage.getItem('user') || '{}');
            if (!user || !user.name) return;

            const name = user.name;
            const initials = this.getUserInitials(name);
            const roleName = user.role?.nombre || user.rol_etiqueta || 'Perfil Institucional';

            ['userName', 'topbarUserName', 'menuUserName', 'sidebarFooterName'].forEach(id => {
                const el = document.getElementById(id);
                if (el) el.textContent = name;
            });

            ['userRole', 'topbarUserRole', 'sidebarFooterRole'].forEach(id => {
                const el = document.getElementById(id);
                if (el) el.textContent = roleName;
            });

            const emailEl = document.getElementById('menuUserEmail');
            if (emailEl && user.email) emailEl.textContent = user.email;

            const monogramEls = document.querySelectorAll('.user-avatar-wrapper .text-amber-300, #userAvatar');
            monogramEls.forEach(el => {
                el.textContent = initials;
            });
        },

        // =====================================================================
        // 2. SISTEMA DE MODO CLARO / OSCURO (Detección del SO + Persistencia)
        // =====================================================================

        /**
         * Aplica clases CSS y estados visuales para el modo claro u oscuro.
         * @function aplicarTemaVisual
         * @param {('light'|'dark'|'system')} mode - Modo visual seleccionado.
         * @returns {void}
         */
        aplicarTemaVisual: function (mode) {
            const html = document.documentElement;
            const oscuro = mode === 'dark' || (mode !== 'light' && temaMediaQuery.matches);
            html.classList.toggle('dark', oscuro);
            this.actualizarBotonesTema(mode);
        },

        /**
         * Establece y persiste la preferencia de tema visual en almacenamiento local y servidor.
         * @function setPlatformTheme
         * @param {('light'|'dark'|'system')} mode - Modo visual seleccionado.
         * @param {boolean} [persistir=true] - Indica si debe enviarse la preferencia a la API.
         * @returns {void}
         */
        setPlatformTheme: function (mode, persistir = true) {
            if (!['light', 'dark', 'system'].includes(mode)) mode = 'system';
            this.aplicarTemaVisual(mode);
            localStorage.setItem('theme_mode', mode);

            if (persistir) {
                this.guardarPreferenciaEnServidor({ theme_mode: mode });
            }
        },

        /**
         * Alterna rápidamente entre modo claro y modo oscuro.
         * @function togglePlatformTheme
         * @returns {void}
         */
        togglePlatformTheme: function () {
            const isDark = document.documentElement.classList.contains('dark');
            this.setPlatformTheme(isDark ? 'light' : 'dark');
        },

        /**
         * Recupera la preferencia de tema guardada en el perfil del usuario para sincronizarla.
         * @async
         * @function sincronizarTemaDesdePerfil
         * @returns {Promise<void>}
         */
        sincronizarTemaDesdePerfil: async function () {
            try {
                const modoHtml = document.documentElement.dataset.userTheme;
                const res = await fetch(this.baseUrl + '/usuario/preferencias', {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin'
                });
                if (!res.ok) return;
                let data = null;
                try {
                    data = await res.json();
                } catch (parseErr) {
                    throw new Error('Respuesta inválida del servidor (' + res.status + ').');
                }
                const modoPerfil = data?.preferencias?.theme_mode || modoHtml;
                if (modoPerfil && modoPerfil !== localStorage.getItem('theme_mode')) {
                    this.setPlatformTheme(modoPerfil, false);
                } else if (modoPerfil) {
                    this.actualizarBotonesTema(modoPerfil);
                }
            } catch (e) {
                // Silencioso: si no hay red, se conserva la preferencia local
            }
        },

        /**
         * Actualiza el estado visual de los botones de conmutación de tema en la barra superior.
         * @function actualizarBotonesTema
         * @param {('light'|'dark'|'system')} mode - Modo activo.
         * @returns {void}
         */
        actualizarBotonesTema: function (mode) {
            ['themeBtnLight', 'themeBtnDark', 'themeBtnSystem'].forEach(id => {
                const btn = document.getElementById(id);
                if (!btn) return;
                btn.classList.remove('bg-teal-600', 'text-white', 'shadow-xs');
                btn.classList.add('text-slate-700', 'dark:text-slate-300');
            });

            const targetId = mode === 'dark' ? 'themeBtnDark' : (mode === 'light' ? 'themeBtnLight' : 'themeBtnSystem');
            const activeBtn = document.getElementById(targetId);
            if (activeBtn) {
                activeBtn.classList.add('bg-teal-600', 'text-white', 'shadow-xs');
                activeBtn.classList.remove('text-slate-700', 'dark:text-slate-300');
            }
        },

        // =====================================================================
        // 3. SIDEBAR COLAPSABLE CON BOTÓN FLOTANTE CENTRAL (50% Y)
        // =====================================================================

        /**
         * Alterna el estado colapsado del menú lateral en escritorio y persiste la preferencia.
         * @function toggleSidebarColapso
         * @returns {void}
         */
        toggleSidebarColapso: function () {
            const html = document.documentElement;
            const isCollapsed = html.classList.toggle('sidebar-is-collapsed');
            const toggleBtn = document.getElementById('sidebarCenterToggle');

            if (toggleBtn) {
                toggleBtn.setAttribute('aria-expanded', (!isCollapsed).toString());
                toggleBtn.setAttribute('aria-label', isCollapsed ? 'Expandir menú lateral' : 'Colapsar menú lateral');
                toggleBtn.setAttribute('title', isCollapsed ? 'Expandir menú' : 'Colapsar menú');
            }

            localStorage.setItem('sidebar_collapsed', isCollapsed.toString());
            this.guardarPreferenciaEnServidor({ sidebar_collapsed: isCollapsed });
        },

        /**
         * Alterna la visibilidad del sidebar en pantallas móviles / tabletas.
         * @function toggleSidebarMobile
         * @returns {void}
         */
        toggleSidebarMobile: function () {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarMobileOverlay');
            if (!sidebar || !overlay) return;

            sidebar.classList.toggle('mobile-open');
            overlay.classList.toggle('hidden');
        },

        // =====================================================================
        // 4. SUBMENÚS CON COMPORTAMIENTO DE ACORDEÓN AUTOCOLAPSABLE EN SCROLL
        // =====================================================================

        /**
         * Cierra automáticamente submenús inactivos si el contenido del sidebar excede la altura visible.
         * @function verificarYAutoColapsarScrollSidebar
         * @param {string|null} [idActual=null] - Identificador del submenú que debe permanecer abierto.
         * @returns {void}
         */
        verificarYAutoColapsarScrollSidebar: function (idActual = null) {
            const nav = document.getElementById('sidebarNavList');
            if (!nav) return;

            if (nav.scrollHeight > nav.clientHeight) {
                const submenusAbiertos = Array.from(document.querySelectorAll('.submenu-accordion:not(.hidden)'));
                for (const menu of submenusAbiertos) {
                    if (idActual && menu.id === 'submenu-' + idActual) {
                        continue;
                    }

                    menu.classList.add('hidden');
                    const otherBtn = document.getElementById(menu.getAttribute('aria-labelledby'));
                    if (otherBtn) {
                        otherBtn.setAttribute('aria-expanded', 'false');
                        const chev = otherBtn.querySelector('.chevron-accordion');
                        if (chev) chev.style.transform = 'rotate(0deg)';
                    }

                    if (nav.scrollHeight <= nav.clientHeight) {
                        break;
                    }
                }
            }
        },

        /**
         * Expande o colapsa un submenú acordeón en el sidebar.
         * @function toggleAccordion
         * @param {string} id - Identificador de la sección del acordeón.
         * @returns {void}
         */
        toggleAccordion: function (id) {
            const submenu = document.getElementById('submenu-' + id);
            const parentBtn = document.getElementById('btn-parent-' + id);
            if (!submenu || !parentBtn) return;

            const grupo = parentBtn.closest('.nav-group-item');
            const isOpen = !submenu.classList.contains('hidden');

            if (isOpen) {
                submenu.classList.add('hidden');
                parentBtn.setAttribute('aria-expanded', 'false');
                if (grupo) grupo.classList.remove('submenu-open');
                const chev = parentBtn.querySelector('.chevron-accordion');
                if (chev) chev.style.transform = 'rotate(0deg)';
            } else {
                submenu.classList.remove('hidden');
                parentBtn.setAttribute('aria-expanded', 'true');
                if (grupo) grupo.classList.add('submenu-open');
                const chev = parentBtn.querySelector('.chevron-accordion');
                if (chev) chev.style.transform = 'rotate(180deg)';

                requestAnimationFrame(() => {
                    this.verificarYAutoColapsarScrollSidebar(id);
                });
            }
        },

        /**
         * Garantiza que el submenú padre esté abierto al navegar a un elemento hijo.
         * @function abrirAcordeonPadre
         * @param {string} parentId - Identificador del grupo padre.
         * @returns {void}
         */
        abrirAcordeonPadre: function (parentId) {
            const submenu = document.getElementById('submenu-' + parentId);
            const parentBtn = document.getElementById('btn-parent-' + parentId);
            if (!submenu || !parentBtn) return;

            submenu.classList.remove('hidden');
            parentBtn.setAttribute('aria-expanded', 'true');
            const grupo = parentBtn.closest('.nav-group-item');
            if (grupo) grupo.classList.add('submenu-open');
            const chev = parentBtn.querySelector('.chevron-accordion');
            if (chev) chev.style.transform = 'rotate(180deg)';
        },

        // =====================================================================
        // 5. NAVEGACIÓN ASÍNCRONA OFICIAL (SPA Sin Recarga)
        // =====================================================================

        /**
         * Navega a un módulo del sidebar de forma fluida y sin recargar la página completa.
         * @async
         * @function navegarSidebar
         * @param {string} modulo - Slug o identificador del módulo solicitado.
         * @param {string|null} [parentId=null] - Identificador del contenedor padre en el acordeón.
         * @returns {Promise<void>}
         */
        navegarSidebar: async function (modulo, parentOrOpts = null) {
            const parentId = (typeof parentOrOpts === 'object' && parentOrOpts !== null)
                ? (parentOrOpts.parentId || null)
                : parentOrOpts;

            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarMobileOverlay');
            if (sidebar && sidebar.classList.contains('mobile-open')) {
                sidebar.classList.remove('mobile-open');
                if (overlay) overlay.classList.add('hidden');
            }

            document.querySelectorAll('.nav-link-btn, .submenu-item').forEach(el => {
                el.classList.remove('is-active');
                el.removeAttribute('aria-current');
            });

            const activeSub = document.getElementById('subnav-' + modulo);
            if (activeSub) {
                activeSub.classList.add('is-active');
                activeSub.setAttribute('aria-current', 'page');
            }
            const activeNav = document.getElementById('nav-' + modulo);
            if (activeNav) {
                activeNav.classList.add('is-active');
                activeNav.setAttribute('aria-current', 'page');
            }

            if (parentId) {
                this.abrirAcordeonPadre(parentId);
            }

            // Compatibilidad con vistas monolíticas tradicionales (showSection)
            const sectionTarget = document.getElementById('sec-' + modulo);
            if (sectionTarget && typeof window.showSection === 'function') {
                window.showSection(modulo);
                history.pushState({ modulo, parentId }, '', window.location.pathname + '?seccion=' + encodeURIComponent(modulo));
                return;
            }

            await this.cargarModuloAsincrono(modulo, parentOrOpts);
        },

        /**
         * Realiza la petición AJAX para obtener la vista parcial del módulo e inyectarla en el DOM.
         * Soporta parámetros de consulta opcionales y espera a que los scripts externos carguen
         * antes de emitir `ri:modulo-cargado`.
         * @async
         * @function cargarModuloAsincrono
         * @param {string} modulo - Identificador del módulo a renderizar.
         * @param {string|Object|null} [parentOrOpts=null] - Grupo padre en el sidebar o mapa de query params.
         * @returns {Promise<void>}
         */
        cargarModuloAsincrono: async function (modulo, parentOrOpts = null) {
            const skeleton = document.getElementById('mainContentSkeleton');
            const container = document.getElementById('moduleViewContainer') || document.getElementById('main-body-content');
            if (!container) return;

            let parentId = null;
            let replaceHistory = false;
            const extraParams = new URLSearchParams();
            if (parentOrOpts && typeof parentOrOpts === 'object') {
                parentId = parentOrOpts.parentId || null;
                replaceHistory = Boolean(parentOrOpts.replaceState);
                Object.entries(parentOrOpts).forEach(([k, v]) => {
                    if (k !== 'parentId' && k !== 'replaceState' && v !== undefined && v !== null && v !== '') {
                        extraParams.set(k, String(v));
                    }
                });
            } else {
                parentId = parentOrOpts;
            }

            if (this._abortController) {
                try {
                    this._abortController.abort();
                } catch (_) {}
            }
            this._abortController = new AbortController();
            const signal = this._abortController.signal;

            this.ejecutarCleanups();

            const querySuffix = extraParams.toString() ? '?' + extraParams.toString() : '';

            if (skeleton) skeleton.classList.remove('hidden');
            container.style.opacity = '0.3';

            try {
                const token = localStorage.getItem('jwt_token') || '';
                const reqHeaders = {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                };
                if (token) reqHeaders['Authorization'] = 'Bearer ' + token;

                const res = await fetch(this.baseUrl + '/dashboard/modulo/' + encodeURIComponent(modulo) + querySuffix, {
                    headers: reqHeaders,
                    credentials: 'same-origin',
                    signal
                });

                if (!res.ok) {
                    if (res.status === 401) {
                        localStorage.clear();
                        sessionStorage.clear();
                        window.location.replace((window.BASE_URL || '') + '/login');
                        return;
                    }
                    if (res.status === 403) {
                        throw new Error('Acceso denegado (403): tu perfil activo no tiene autorización para este módulo.');
                    }
                    throw new Error('No se pudo cargar el módulo solicitado (' + res.status + ')');
                }

                let data = null;
                try {
                    data = await res.json();
                } catch (parseErr) {
                    throw new Error('Respuesta inválida del servidor (' + res.status + ').');
                }
                if (signal.aborted) return;

                if (data.success && data.html) {
                    container.innerHTML = data.html;
                    this._moduloActual = data.modulo || modulo;

                    // Ejecución secuencial de scripts externos e inline para preservar orden de inicialización
                    const cspNonce = document.querySelector('meta[name="csp-nonce"]')?.getAttribute('content') || '';
                    const scripts = Array.from(container.querySelectorAll('script'));
                    for (const scriptAntiguo of scripts) {
                        const tipoScript = (scriptAntiguo.getAttribute('type') || '').toLowerCase();
                        if (tipoScript === 'application/json' || tipoScript === 'application/ld+json') {
                            continue;
                        }
                        await new Promise((resolve) => {
                            const scriptNuevo = document.createElement('script');
                            Array.from(scriptAntiguo.attributes).forEach((atributo) => {
                                scriptNuevo.setAttribute(atributo.name, atributo.value);
                            });
                            if (cspNonce && !scriptNuevo.getAttribute('nonce')) {
                                scriptNuevo.setAttribute('nonce', cspNonce);
                            }
                            const src = scriptAntiguo.getAttribute('src');
                            if (src) {
                                scriptNuevo.async = false;
                                scriptNuevo.onload = () => resolve();
                                scriptNuevo.onerror = () => {
                                    console.warn('[DashboardShell] No se pudo cargar script de módulo:', src);
                                    resolve();
                                };
                                try {
                                    scriptAntiguo.parentNode.replaceChild(scriptNuevo, scriptAntiguo);
                                } catch (error) {
                                    console.warn('[DashboardShell] Error al reemplazar script externo:', error);
                                    resolve();
                                }
                            } else {
                                scriptNuevo.text = scriptAntiguo.textContent;
                                try {
                                    scriptAntiguo.parentNode.replaceChild(scriptNuevo, scriptAntiguo);
                                } catch (error) {
                                    console.warn('[DashboardShell] Error al inicializar script de módulo:', error);
                                }
                                resolve();
                            }
                        });
                    }

                    const titleEl = document.getElementById('topbarModuleTitle');
                    if (titleEl) {
                        titleEl.textContent = data.modulo ? data.modulo.toUpperCase() : 'Módulo';
                    }

                    const pushUrl = window.location.pathname + '?modulo=' + encodeURIComponent(modulo) + (extraParams.toString() ? '&' + extraParams.toString() : '');
                    if (replaceHistory || window.location.search === ('?modulo=' + encodeURIComponent(modulo) + (extraParams.toString() ? '&' + extraParams.toString() : ''))) {
                        history.replaceState({ modulo, parentId }, '', pushUrl);
                    } else {
                        history.pushState({ modulo, parentId }, '', pushUrl);
                        this.guardarPreferenciaEnServidor({ last_module: modulo });
                    }

                    const modName = data.modulo || modulo;
                    const detalle = { modulo: modName, parentId, container, query: Object.fromEntries(extraParams.entries()) };
                    if (typeof window.RetoIguana?.autoMountDataGrids === 'function') {
                        window.RetoIguana.autoMountDataGrids(container);
                    }
                    if (typeof window.RetoIguana?.WizardTabs?.init === 'function') {
                        window.RetoIguana.WizardTabs.init(container);
                    }
                    if (typeof window.RetoIguana?.SepomexUnificado?.init === 'function') {
                        window.RetoIguana.SepomexUnificado.init(container);
                    }
                    if (typeof window.RetoIguana?.EstadoSituacional?.init === 'function') {
                        window.RetoIguana.EstadoSituacional.init(container);
                    }
                    this.montarModuloRegistrado(modName, container, detalle);
                    window.dispatchEvent(new CustomEvent('ri:modulo-cargado', { detail: detalle }));
                }
            } catch (err) {
                const wrapper = document.createElement('div');
                wrapper.className = 'ri-card p-8 text-center';
                wrapper.innerHTML = `
                    <div class="w-12 h-12 rounded-full bg-red-100 dark:bg-red-900/40 text-red-600 flex items-center justify-center mx-auto mb-3">
                        <i class="fas fa-exclamation-triangle text-xl"></i>
                    </div>
                    <h3 class="text-base font-bold text-red-800 dark:text-red-300">Error al Cargar el Módulo</h3>
                    <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-4" data-error-msg></p>
                    <button type="button" data-retry-btn class="ri-btn ri-btn-danger px-4 py-2 text-xs">
                        Reintentar Carga
                    </button>
                `;
                wrapper.querySelector('[data-error-msg]').textContent = err?.message || 'Error desconocido al cargar.';
                wrapper.querySelector('[data-retry-btn]').addEventListener('click', () => {
                    this.cargarModuloAsincrono(modulo, parentOrOpts);
                });
                container.replaceChildren(wrapper);
            } finally {
                if (skeleton) skeleton.classList.add('hidden');
                container.style.opacity = '1';
            }
        },

        // =====================================================================
        // 6. MENÚ DESPLEGABLE DE USUARIO (Popover Accesible)
        // =====================================================================

        /**
         * Alterna la visibilidad del menú popover de perfil de usuario.
         * @function toggleUserMenu
         * @returns {void}
         */
        toggleUserMenu: function () {
            const menu = document.getElementById('userDropdownMenu');
            const chevron = document.getElementById('userMenuChevron');
            const btn = document.getElementById('userMenuButton');
            if (!menu) return;

            const isHidden = menu.classList.contains('hidden');
            if (isHidden) {
                menu.classList.remove('hidden');
                if (btn) btn.setAttribute('aria-expanded', 'true');
                if (chevron) chevron.style.transform = 'rotate(180deg)';
            } else {
                this.closeUserMenu();
            }
        },

        /**
         * Cierra el menú desplegable de usuario.
         * @function closeUserMenu
         * @returns {void}
         */
        closeUserMenu: function () {
            const menu = document.getElementById('userDropdownMenu');
            const chevron = document.getElementById('userMenuChevron');
            const btn = document.getElementById('userMenuButton');
            if (!menu) return;

            menu.classList.add('hidden');
            if (btn) btn.setAttribute('aria-expanded', 'false');
            if (chevron) chevron.style.transform = 'rotate(0deg)';
        },

        // =====================================================================
        // 7. PERSISTENCIA EN SERVIDOR VÍA API (Preferencias)
        // =====================================================================

        /**
         * Envía las preferencias del usuario a la API para persistencia en base de datos.
         * @async
         * @function guardarPreferenciaEnServidor
         * @param {Object} datos - Objeto clave/valor con las preferencias a guardar.
         * @returns {Promise<void>}
         */
        guardarPreferenciaEnServidor: async function (datos) {
            const token = localStorage.getItem('jwt_token');

            try {
                await fetch(this.baseUrl + '/usuario/preferencias', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                        'Authorization': token ? ('Bearer ' + token) : ''
                    },
                    body: JSON.stringify(datos)
                });
            } catch (e) {
                // Silencioso para no obstaculizar la interacción del usuario
            }
        },

        // =====================================================================
        // 8. CIERRE DE SESIÓN SEGURO
        // =====================================================================

        /**
         * Cierra la sesión activa del usuario y limpia tokens locales.
         * @async
         * @function cerrarSesionPlataforma
         * @returns {Promise<void>}
         */
        cerrarSesionPlataforma: function () {
            try {
                localStorage.clear();
                sessionStorage.clear();
            } catch (e) {}

            const form = document.createElement('form');
            form.method = 'POST';
            form.action = (this.baseUrl || '') + '/logout';

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            if (csrfToken) {
                const csrfInput = document.createElement('input');
                csrfInput.type = 'hidden';
                csrfInput.name = '_token';
                csrfInput.value = csrfToken;
                form.appendChild(csrfInput);
            }

            document.body.appendChild(form);
            form.submit();
        },

        // =====================================================================
        // 9. DIÁLOGOS GLOBALES APP (Alert / Confirm)
        // =====================================================================

        /**
         * Cierra el modal de diálogo institucional y resuelve la promesa asociada.
         * @function closeAppDialog
         * @param {boolean} result - Valor de respuesta de la interacción.
         * @returns {void}
         */
        closeAppDialog: function (result) {
            const overlay = document.getElementById('appDialogOverlay');
            if (overlay) overlay.classList.remove('show');
            if (appDialogResolve) {
                appDialogResolve(result);
                appDialogResolve = null;
            }
        },

        /**
         * Muestra una alerta institucional personalizada no bloqueante basada en Promesas.
         * @function appAlert
         * @param {string} message - Mensaje a comunicar.
         * @param {('info'|'success'|'warning'|'error')} [type='info'] - Tipo visual de la alerta.
         * @param {string|null} [title=null] - Título personalizado opcional.
         * @returns {Promise<boolean>}
         */
        appAlert: function (message, type = 'info', title = null) {
            return new Promise(resolve => {
                appDialogResolve = resolve;
                const overlay = document.getElementById('appDialogOverlay');
                const titleEl = document.getElementById('appDialogTitle');
                const msgEl = document.getElementById('appDialogMessage');
                const iconEl = document.getElementById('appDialogIcon');
                const btnsEl = document.getElementById('appDialogButtons');

                if (!overlay) {
                    // Fallback nativo
                    window.alert(message);
                    resolve(true);
                    return;
                }

                titleEl.textContent = title || (
                    type === 'error' ? 'Aviso del Sistema' :
                    (type === 'success' ? 'Operación Exitosa' :
                    (type === 'warning' ? 'Advertencia Institucional' : 'Aviso Institucional'))
                );
                msgEl.textContent = message;

                if (type === 'error') iconEl.innerHTML = '<i class="fas fa-exclamation-circle text-rose-500"></i>';
                else if (type === 'success') iconEl.innerHTML = '<i class="fas fa-check-circle text-emerald-500"></i>';
                else if (type === 'warning') iconEl.innerHTML = '<i class="fas fa-exclamation-triangle text-amber-500"></i>';
                else iconEl.innerHTML = '<i class="fas fa-info-circle text-teal-500"></i>';

                btnsEl.replaceChildren();
                const btnOk = document.createElement('button');
                btnOk.type = 'button';
                btnOk.className = 'ri-btn ri-btn-secondary font-black';
                btnOk.textContent = 'Aceptar y Continuar';
                btnOk.addEventListener('click', () => this.closeAppDialog(true));
                btnsEl.appendChild(btnOk);
                overlay.classList.add('show');
            });
        },

        /**
         * Muestra un diálogo modal de confirmación con botones Aceptar / Cancelar.
         * @function appConfirm
         * @param {string} message - Pregunta o confirmación requerida.
         * @param {string} [title='Confirmar Acción'] - Título de la modal.
         * @returns {Promise<boolean>} Resuelve `true` si confirma o `false` si cancela.
         */
        appConfirm: function (message, title = 'Confirmar Acción') {
            return new Promise(resolve => {
                appDialogResolve = resolve;
                const overlay = document.getElementById('appDialogOverlay');
                const titleEl = document.getElementById('appDialogTitle');
                const msgEl = document.getElementById('appDialogMessage');
                const iconEl = document.getElementById('appDialogIcon');
                const btnsEl = document.getElementById('appDialogButtons');

                if (!overlay) {
                    const ans = window.confirm(message);
                    resolve(ans);
                    return;
                }

                titleEl.textContent = title;
                msgEl.textContent = message;
                iconEl.innerHTML = '<i class="fas fa-question-circle text-teal-500"></i>';

                btnsEl.replaceChildren();
                const btnCancel = document.createElement('button');
                btnCancel.type = 'button';
                btnCancel.className = 'ri-btn ri-btn-outline';
                btnCancel.textContent = 'Cancelar';
                btnCancel.addEventListener('click', () => this.closeAppDialog(false));

                const btnConfirm = document.createElement('button');
                btnConfirm.type = 'button';
                btnConfirm.className = 'ri-btn ri-btn-primary font-black';
                btnConfirm.textContent = 'Confirmar';
                btnConfirm.addEventListener('click', () => this.closeAppDialog(true));

                btnsEl.appendChild(btnCancel);
                btnsEl.appendChild(btnConfirm);
                overlay.classList.add('show');
            });
        },

        // =====================================================================
        // 10. CLIENTE HTTP Y AVISOS CONTEXTUALES (fetchAPI & showAlert)
        // =====================================================================

        /**
         * Realiza una petición HTTP autenticada a la API con token JWT y CSRF de Laravel.
         * @async
         * @function fetchAPI
         * @param {string} endpoint - Ruta relativa o completa del endpoint (ej. '/admin/stats').
         * @param {RequestInit} [options={}] - Parámetros de fetch (método, body, headers).
         * @returns {Promise<Response|null>} Objeto Response de fetch o null si redirige por 401.
         */
        fetchAPI: async function (endpoint, options = {}) {
            const token = localStorage.getItem('jwt_token');
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const isAbsolute = endpoint.startsWith('http://') || endpoint.startsWith('https://');
            let url = endpoint;
            if (!isAbsolute) {
                if (endpoint.startsWith('/api')) {
                    url = this.baseUrl + endpoint;
                } else if (endpoint.startsWith('/')) {
                    url = this.baseUrl + '/api' + endpoint;
                } else {
                    url = this.apiUrl + '/' + endpoint;
                }
            }

            const defaultHeaders = {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrfToken
            };

            if (options.body && !(options.body instanceof FormData)) {
                defaultHeaders['Content-Type'] = 'application/json';
            }

            if (token) {
                defaultHeaders['Authorization'] = 'Bearer ' + token;
            }

            const fetchOptions = {
                credentials: 'same-origin',
                ...options,
                headers: {
                    ...defaultHeaders,
                    ...(options.headers || {})
                }
            };

            try {
                const response = await fetch(url, fetchOptions);
                if (response.status === 401) {
                    console.warn('[DashboardShell] Petición no autorizada (401) en endpoint:', url);
                    localStorage.removeItem('jwt_token');

                    // Salvaguarda estricta contra ciclos infinitos de recarga
                    const ahora = Date.now();
                    const ultimoIntento = parseInt(sessionStorage.getItem('ri_ultimo_auth_redirect') || '0', 10);
                    const estaEnLogin = window.location.pathname.endsWith('/login');

                    if (!estaEnLogin && (ahora - ultimoIntento > 12000)) {
                        sessionStorage.setItem('ri_ultimo_auth_redirect', ahora.toString());
                        window.location.href = this.baseUrl + '/login';
                    }
                    return null;
                }
                return response;
            } catch (error) {
                console.error('[DashboardShell] Error en fetchAPI:', error);
                throw error;
            }
        },

        /**
         * Despliega una alerta visual contextual en un contenedor específico del DOM o modal global.
         * @function showAlert
         * @param {string} targetId - ID del elemento contenedor del aviso (ej. 'alertEval').
         * @param {string} message - Mensaje a desplegar.
         * @param {('info'|'success'|'warning'|'error')} [type='info'] - Tipo visual de la alerta.
         * @returns {void}
         */
        showAlert: function (targetId, message, type = 'info') {
            const el = document.getElementById(targetId);
            if (!el) {
                this.appAlert(message, type);
                return;
            }
            el.className = `alert ri-alert ri-alert-${type} show`;
            el.textContent = String(message ?? '');
            el.style.display = 'block';
        },

        // =====================================================================
        // 11. INICIALIZACIÓN GLOBAL
        // =====================================================================

        /**
         * Inicializa los listeners y estado del dashboard shell al cargarse la página.
         * @function inicializar
         * @returns {void}
         */
        _moduleCleanups: [],
        _registeredModules: {},
        _mountedModule: null,
        _abortController: null,
        _moduloActual: null,
        _katexPromise: null,

        registrarModulo: function (nombre, handler) {
            if (!nombre || !handler) return;
            this._registeredModules[nombre] = handler;
            if (this._moduloActual === nombre && this._mountedModule !== nombre) {
                const container = document.getElementById('moduleViewContainer') || document.getElementById('main-body-content');
                this.montarModuloRegistrado(nombre, container, { modulo: nombre, container });
            }
        },

        montarModuloRegistrado: function (nombre, container, detail) {
            const mod = this._registeredModules[nombre];
            if (mod && typeof mod.mount === 'function') {
                this._mountedModule = nombre;
                try {
                    mod.mount(container, detail || { modulo: nombre, container });
                } catch (err) {
                    console.error('[DashboardShell] Error montando módulo ' + nombre + ':', err);
                }
            }
        },

        cargarKaTeX: function () {
            if (window.katex && typeof window.renderMathInElement === 'function') {
                return Promise.resolve(window.katex);
            }
            if (this._katexPromise) return this._katexPromise;

            this._katexPromise = new Promise((resolve) => {
                if (!document.querySelector('link[href*="katex.min.css"]')) {
                    const link = document.createElement('link');
                    link.rel = 'stylesheet';
                    link.href = 'https://cdn.jsdelivr.net/npm/katex@0.16.8/dist/katex.min.css';
                    document.head.appendChild(link);
                }
                const loadScript = (src) => new Promise((res) => {
                    const existing = document.querySelector('script[src="' + src + '"]');
                    if (existing) { res(); return; }
                    const s = document.createElement('script');
                    s.src = src;
                    s.defer = true;
                    s.onload = () => res();
                    s.onerror = () => res();
                    document.head.appendChild(s);
                });
                loadScript('https://cdn.jsdelivr.net/npm/katex@0.16.8/dist/katex.min.js')
                    .then(() => loadScript('https://cdn.jsdelivr.net/npm/katex@0.16.8/dist/contrib/auto-render.min.js'))
                    .then(() => resolve(window.katex || null));
            });

            return this._katexPromise;
        },

        apiFetch: async function (url, options = {}) {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const token = localStorage.getItem('jwt_token') || '';
            const headers = Object.assign({
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            }, options.headers || {});
            if (csrf && !headers['X-CSRF-TOKEN']) headers['X-CSRF-TOKEN'] = csrf;
            if (token && !headers['Authorization']) headers['Authorization'] = 'Bearer ' + token;
            if (options.body && !(options.body instanceof FormData) && !headers['Content-Type']) {
                headers['Content-Type'] = 'application/json';
            }

            const target = /^https?:\/\//i.test(url) ? url : (this.baseUrl + (url.startsWith('/') ? url : '/' + url));
            const res = await fetch(target, Object.assign({ credentials: 'same-origin' }, options, { headers }));
            const text = await res.text();
            let data = null;
            try { data = text ? JSON.parse(text) : {}; } catch (_) { data = { success: res.ok, message: text || res.statusText }; }
            return { ok: res.ok, status: res.status, data };
        },

        registrarCleanup: function (fn) {
            if (typeof fn === 'function') {
                this._moduleCleanups.push(fn);
            }
        },

        ejecutarCleanups: function () {
            if (this._mountedModule && this._registeredModules[this._mountedModule]?.unmount) {
                try {
                    this._registeredModules[this._mountedModule].unmount();
                } catch (err) {
                    console.warn('[DashboardShell] Error en unmount de módulo:', err);
                }
            }
            this._mountedModule = null;

            while (this._moduleCleanups.length > 0) {
                const fn = this._moduleCleanups.pop();
                try {
                    fn();
                } catch (err) {
                    console.warn('[DashboardShell] Error en cleanup de módulo:', err);
                }
            }
        },

        inicializar: function () {
            const bodyEl = document.getElementById('riDashboardBody');
            if (bodyEl) {
                if (bodyEl.dataset.apiUrl) window.API_URL = bodyEl.dataset.apiUrl;
                if (bodyEl.dataset.baseUrl) window.BASE_URL = bodyEl.dataset.baseUrl;
                if (bodyEl.dataset.jwtToken) localStorage.setItem('jwt_token', bodyEl.dataset.jwtToken);
                if (bodyEl.dataset.userJson) localStorage.setItem('user', bodyEl.dataset.userJson);
            }

            this.apiUrl = (window.API_URL || this.apiUrl).replace(/\/+$/, '');
            this.baseUrl = (window.BASE_URL || this.baseUrl).replace(/\/+$/, '');

            this.sincronizarDatosUsuarioUI();

            const currentTheme = document.documentElement.dataset.userTheme || localStorage.getItem('theme_mode') || 'light';
            this.actualizarBotonesTema(currentTheme);
            this.sincronizarTemaDesdePerfil();

            // Reactividad en vivo al tema del sistema operativo
            temaMediaQuery.addEventListener('change', () => {
                if ((localStorage.getItem('theme_mode') || 'system') === 'system') {
                    this.aplicarTemaVisual('system');
                }
            });

            // Delegación global de clics del shell y sidebar (sin atributos inline)
            document.addEventListener('click', (e) => {
                const container = document.getElementById('userDropdownContainer');
                if (container && !container.contains(e.target)) {
                    this.closeUserMenu();
                }

                const sidebarToggleBtn = e.target.closest('[data-sidebar-toggle="colapso"]');
                if (sidebarToggleBtn) {
                    e.preventDefault();
                    this.toggleSidebarColapso();
                    return;
                }

                const mobileToggleBtn = e.target.closest('[data-sidebar-mobile-toggle]');
                if (mobileToggleBtn) {
                    e.preventDefault();
                    this.toggleSidebarMobile();
                    return;
                }

                const accordionBtn = e.target.closest('[data-accordion-toggle]');
                if (accordionBtn) {
                    e.preventDefault();
                    this.toggleAccordion(accordionBtn.getAttribute('data-accordion-toggle'));
                    return;
                }

                const restoreBtn = e.target.closest('#rbacRestoreProfileBtn');
                if (restoreBtn) {
                    e.preventDefault();
                    if (typeof window.simularRol === 'function') {
                        window.simularRol('SUPER_ADMIN');
                    } else {
                        const url = restoreBtn.getAttribute('data-detener-simulacion-url');
                        fetch(url, {
                            method: 'POST',
                            credentials: 'same-origin',
                            headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '' }
                        }).then(() => this.cargarModuloAsincrono('dashboard'));
                    }
                    return;
                }

                const navEl = e.target.closest('[data-nav-modulo]');
                if (navEl) {
                    const href = navEl.getAttribute('href') || '';
                    if (href.startsWith('#') || navEl.tagName === 'BUTTON') {
                        e.preventDefault();
                        const mod = navEl.getAttribute('data-nav-modulo');
                        const parentId = navEl.getAttribute('data-nav-parent') || null;
                        const tab = navEl.getAttribute('data-nav-tab') || '';
                        if (tab) {
                            this.navegarSidebar(mod, { parentId, tab });
                        } else {
                            this.navegarSidebar(mod, parentId);
                        }
                    }
                }
            });

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    this.closeUserMenu();
                    const overlay = document.getElementById('appDialogOverlay');
                    if (overlay && overlay.classList.contains('show')) {
                        this.closeAppDialog(false);
                    }
                }
            });

            // Escucha del historial del navegador (botón Atrás/Adelante)
            window.addEventListener('popstate', (e) => {
                if (e.state && e.state.modulo) {
                    this.navegarSidebar(e.state.modulo, e.state.parentId);
                }
            });

            // Detección inicial de parámetros en la URL (evitando doble recarga en carga inicial)
            const urlParams = new URLSearchParams(window.location.search);
            const moduloUrl = urlParams.get('modulo') || urlParams.get('seccion');
            const container = document.getElementById('moduleViewContainer');
            const initialMod = container?.dataset.initialModulo || '';

            if (moduloUrl && initialMod !== moduloUrl) {
                const subItem = document.getElementById('subnav-' + moduloUrl);
                const parentId = subItem ? subItem.getAttribute('data-parent') : null;
                const opts = { parentId, replaceState: true };
                urlParams.forEach((v, k) => {
                    if (k !== 'modulo' && k !== 'seccion') opts[k] = v;
                });
                this.navegarSidebar(moduloUrl, opts);
            } else if (initialMod && container) {
                this._moduloActual = initialMod;
                if (typeof window.RetoIguana?.autoMountDataGrids === 'function') {
                    window.RetoIguana.autoMountDataGrids(container);
                }
                this.montarModuloRegistrado(initialMod, container, { modulo: initialMod, container });
            }
        }
    };

    // Publicación en el espacio de nombres principal
    window.RetoIguana.DashboardShell = DashboardShell;
    window.RetoIguana.registrarModulo = DashboardShell.registrarModulo.bind(DashboardShell);
    window.RetoIguana.cargarKaTeX = DashboardShell.cargarKaTeX.bind(DashboardShell);
    window.RetoIguana.apiFetch = DashboardShell.apiFetch.bind(DashboardShell);

    // =========================================================================
    // RETROCOMPATIBILIDAD GLOBAL DIRECTA EN WINDOW
    // Permite que atributos inline (onclick, onchange) sigan funcionando 100%
    // =========================================================================
    window.getUserInitials = DashboardShell.getUserInitials.bind(DashboardShell);
    window.sincronizarDatosUsuarioUI = DashboardShell.sincronizarDatosUsuarioUI.bind(DashboardShell);
    window.aplicarTemaVisual = DashboardShell.aplicarTemaVisual.bind(DashboardShell);
    window.setPlatformTheme = DashboardShell.setPlatformTheme.bind(DashboardShell);
    window.togglePlatformTheme = DashboardShell.togglePlatformTheme.bind(DashboardShell);
    window.sincronizarTemaDesdePerfil = DashboardShell.sincronizarTemaDesdePerfil.bind(DashboardShell);
    window.actualizarBotonesTema = DashboardShell.actualizarBotonesTema.bind(DashboardShell);
    window.toggleSidebarColapso = DashboardShell.toggleSidebarColapso.bind(DashboardShell);
    window.toggleSidebarCollapse = window.toggleSidebarColapso;
    DashboardShell.toggleSidebarCollapse = DashboardShell.toggleSidebarColapso;
    window.toggleSidebarMobile = DashboardShell.toggleSidebarMobile.bind(DashboardShell);
    window.verificarYAutoColapsarScrollSidebar = DashboardShell.verificarYAutoColapsarScrollSidebar.bind(DashboardShell);
    window.toggleAccordion = DashboardShell.toggleAccordion.bind(DashboardShell);
    window.abrirAcordeonPadre = DashboardShell.abrirAcordeonPadre.bind(DashboardShell);
    window.navegarSidebar = DashboardShell.navegarSidebar.bind(DashboardShell);
    window.cargarModuloAsincrono = DashboardShell.cargarModuloAsincrono.bind(DashboardShell);
    window.toggleUserMenu = DashboardShell.toggleUserMenu.bind(DashboardShell);
    window.closeUserMenu = DashboardShell.closeUserMenu.bind(DashboardShell);
    window.guardarPreferenciaEnServidor = DashboardShell.guardarPreferenciaEnServidor.bind(DashboardShell);
    window.cerrarSesionPlataforma = DashboardShell.cerrarSesionPlataforma.bind(DashboardShell);
    window.closeAppDialog = DashboardShell.closeAppDialog.bind(DashboardShell);
    window.appAlert = DashboardShell.appAlert.bind(DashboardShell);
    window.appConfirm = DashboardShell.appConfirm.bind(DashboardShell);
    window.fetchAPI = DashboardShell.fetchAPI.bind(DashboardShell);
    window.showAlert = DashboardShell.showAlert.bind(DashboardShell);

    window.mostrarAvisoInstitucional = function (mensaje, tipo = 'info', titulo = null) {
        return DashboardShell.appAlert(mensaje, tipo, titulo);
    };

    // Sobrescritura elegante del alert tradicional
    window.alert = function (mensaje) {
        return DashboardShell.appAlert(mensaje, 'info', 'Aviso Institucional');
    };

    // Respaldo CSP-safe contra imágenes de avatar rotas (Google expirado / 404 · PLA-144)
    document.addEventListener('error', function (ev) {
        const img = ev.target;
        if (!img || img.tagName !== 'IMG' || img.getAttribute('data-ri-avatar-img') !== '1') return;
        img.classList.add('hidden');
        const fallback = img.nextElementSibling;
        if (fallback && fallback.getAttribute('data-ri-avatar-fallback') === '1') {
            fallback.classList.remove('hidden');
            fallback.classList.add('flex');
        }
    }, true);

    // Autoarranque al cargar el DOM
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            DashboardShell.inicializar();
        });
    } else {
        DashboardShell.inicializar();
    }

})(window, document);
