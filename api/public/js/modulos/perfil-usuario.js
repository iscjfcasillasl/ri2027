/**
 * @fileoverview Módulo de Gestión de Perfil de Usuario y Avatares - Reto Iguana ITNN
 * @description Controla la subida asíncrona, previsualización en vivo, eliminación y
 *              sincronización reactiva en tiempo real del avatar del usuario según la
 *              jerarquía estricta de precedencia (Foto personal > Google > Género > Iniciales).
 * @module RetoIguana/PerfilUsuario
 * @author Tecnológico Nacional de México / Instituto Tecnológico del Norte de Nayarit
 * @version 1.0.0
 */

(function (window, document) {
    'use strict';

    window.RetoIguana = window.RetoIguana || {};

    /**
     * @namespace PerfilUsuario
     * @description Fachada para la gestión del perfil de usuario y avatar institucional.
     */
    const PerfilUsuario = {
        /**
         * @property {File|null} archivoSeleccionado - Archivo de imagen seleccionado actualmente.
         */
        archivoSeleccionado: null,

        /**
         * Resuelve la URL base de la aplicación de manera infalible.
         * @function getBaseUrl
         * @returns {string}
         */
        getBaseUrl: function () {
            if (window.BASE_URL) return window.BASE_URL.replace(/\/+$/, '');
            if (window.RetoIguana?.DashboardShell?.baseUrl) return window.RetoIguana.DashboardShell.baseUrl.replace(/\/+$/, '');
            const metaBase = document.querySelector('meta[name="base-url"]')?.getAttribute('content');
            if (metaBase) return metaBase.replace(/\/+$/, '');
            const match = window.location.pathname.match(/^(.*?\/public)/);
            if (match) return window.location.origin + match[1];
            return '';
        },

        /**
         * Genera los encabezados de autenticación completos (Web session + JWT + CURP).
         * @function getAuthHeaders
         * @param {string} [csrfToken='']
         * @returns {Object}
         */
        getAuthHeaders: function (csrfToken = '') {
            const token = localStorage.getItem('jwt_token') || '';
            const tokenCsrf = csrfToken || document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || document.querySelector('input[name="_token"]')?.value || '';
            const headers = {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            };
            if (tokenCsrf) headers['X-CSRF-TOKEN'] = tokenCsrf;
            if (token) headers['Authorization'] = 'Bearer ' + token;
            return headers;
        },

        /**
         * Inicializa los listeners de eventos para la zona de arrastre y botones del perfil.
         * @function init
         * @returns {void}
         */
        init: function () {
            if (!document.body.dataset.perfilModoListener) {
                document.body.dataset.perfilModoListener = '1';
                document.addEventListener('click', (e) => {
                    const btnModo = e.target.closest('.btn-modo-avatar[data-avatar-style]');
                    if (btnModo) {
                        const estilo = btnModo.getAttribute('data-avatar-style');
                        if (estilo) this.seleccionarEstiloAvatar(estilo);
                    }
                });
            }

            const dropzone = document.getElementById('dropzoneAvatar');
            if (!dropzone) return;

            // Prevenir comportamientos por defecto en eventos de arrastre
            ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
                dropzone.addEventListener(eventName, function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                }, false);
            });

            // Resaltar dropzone al arrastrar archivo sobre él
            ['dragenter', 'dragover'].forEach(eventName => {
                dropzone.addEventListener(eventName, function () {
                    dropzone.classList.add('border-[var(--ri-accent)]', 'bg-[var(--ri-surface)]');
                }, false);
            });

            ['dragleave', 'drop'].forEach(eventName => {
                dropzone.addEventListener(eventName, function () {
                    dropzone.classList.remove('border-[var(--ri-accent)]', 'bg-[var(--ri-surface)]');
                }, false);
            });

            // Manejar archivo soltado
            dropzone.addEventListener('drop', (e) => {
                const dt = e.dataTransfer;
                if (dt && dt.files && dt.files.length > 0) {
                    const input = document.getElementById('inputFotoPersonal');
                    if (input) {
                        input.files = dt.files;
                        this.manejarSeleccionArchivo(input);
                    }
                }
            }, false);
        },

        /**
         * Procesa el archivo de imagen seleccionado y genera la previsualización local.
         * @function manejarSeleccionArchivo
         * @param {HTMLInputElement} input - Elemento input de tipo file.
         * @returns {void}
         */
        manejarSeleccionArchivo: function (input) {
            if (!input || !input.files || input.files.length === 0) {
                return;
            }

            const file = input.files[0];
            const formatosValidos = ['image/jpeg', 'image/png', 'image/jpg', 'image/webp'];

            if (!formatosValidos.includes(file.type.toLowerCase())) {
                this.mostrarAlerta('Formato no admitido. Por favor selecciona una imagen JPG, PNG o WEBP.', 'warning');
                this.cancelarSeleccion();
                return;
            }

            // Validar tamaño máximo de 2 MB (2,097,152 bytes)
            const maxBytes = 2 * 1024 * 1024;
            if (file.size > maxBytes) {
                this.mostrarAlerta('La imagen seleccionada supera el límite máximo de 2 MB. Por favor elige una imagen más ligera.', 'warning');
                this.cancelarSeleccion();
                return;
            }

            this.archivoSeleccionado = file;

            // Generar previsualización mediante FileReader
            const reader = new FileReader();
            reader.onload = (e) => {
                const imgPreview = document.getElementById('imgPrevisualizacionLocal');
                const nombreEl = document.getElementById('nombreArchivoPrevia');
                const tamanoEl = document.getElementById('tamanoArchivoPrevia');
                const promptBox = document.getElementById('dropzonePrompt');
                const previewBox = document.getElementById('dropzonePreview');
                const botonera = document.getElementById('botoneraConfirmarCarga');

                if (imgPreview && e.target) {
                    imgPreview.src = e.target.result;
                }
                if (nombreEl) {
                    nombreEl.textContent = file.name;
                }
                if (tamanoEl) {
                    const kb = Math.round(file.size / 1024);
                    tamanoEl.textContent = kb + ' KB (Listo para guardar)';
                }

                if (promptBox) promptBox.classList.add('hidden');
                if (previewBox) {
                    previewBox.classList.remove('hidden');
                    previewBox.classList.add('flex');
                }
                if (botonera) botonera.classList.remove('hidden');
            };

            reader.readAsDataURL(file);
        },

        /**
         * Cancela la selección actual y restablece la interfaz de carga de imagen.
         * @function cancelarSeleccion
         * @returns {void}
         */
        cancelarSeleccion: function () {
            this.archivoSeleccionado = null;
            const input = document.getElementById('inputFotoPersonal');
            if (input) input.value = '';

            const promptBox = document.getElementById('dropzonePrompt');
            const previewBox = document.getElementById('dropzonePreview');
            const botonera = document.getElementById('botoneraConfirmarCarga');

            if (promptBox) promptBox.classList.remove('hidden');
            if (previewBox) {
                previewBox.classList.add('hidden');
                previewBox.classList.remove('flex');
            }
            if (botonera) botonera.classList.add('hidden');
        },

        /**
         * Envía de forma asíncrona la fotografía al servidor mediante FormData.
         * @async
         * @function subirFotoConfirmada
         * @returns {Promise<void>}
         */
        subirFotoConfirmada: async function () {
            if (!this.archivoSeleccionado) {
                this.mostrarAlerta('No has seleccionado ninguna imagen para subir.', 'warning');
                return;
            }

            const btnConfirmar = document.getElementById('btnSubirFotoConfirmar');
            const spinner = document.getElementById('subiendoSpinner');

            if (btnConfirmar) btnConfirmar.disabled = true;
            if (spinner) spinner.classList.remove('hidden');

            try {
                const formData = new FormData();
                formData.append('foto', this.archivoSeleccionado);

                const baseUrl = this.getBaseUrl();
                const headers = this.getAuthHeaders();

                const response = await fetch(`${baseUrl}/usuario/avatar/subir`, {
                    method: 'POST',
                    headers: headers,
                    credentials: 'same-origin',
                    body: formData
                });

                const contentType = response.headers.get('content-type') || '';
                let data = null;
                if (contentType.includes('application/json')) {
                    try {
                        data = await response.json();
                    } catch (e) {
                        data = null;
                    }
                }

                if (!response.ok || !data || !data.success) {
                    if (response.status === 419) {
                        throw new Error('Tu sesión ha expirado por inactividad. Por favor recarga la página.');
                    }
                    if (response.status === 401) {
                        throw new Error('Sesión no autorizada o expirada. Por favor vuelve a iniciar sesión.');
                    }
                    const errorMsg = data?.message || `No fue posible subir la fotografía (Error HTTP ${response.status}).`;
                    throw new Error(errorMsg);
                }

                // Sincronizar en caliente en la UI
                this.actualizarAvatarEnDOM(data.avatar_efectivo, 'personal');

                // Notificación exitosa
                this.mostrarAlerta(data.message || 'Fotografía de perfil actualizada correctamente.', 'success');

                // Restablecer dropzone
                this.cancelarSeleccion();

                // Mostrar botón de eliminar foto
                const contEliminar = document.getElementById('contenedorBotonEliminarFoto');
                if (contEliminar) contEliminar.classList.remove('hidden');

            } catch (err) {
                this.mostrarAlerta(err.message || 'Ocurrió un error al subir la fotografía.', 'error');
            } finally {
                if (btnConfirmar) btnConfirmar.disabled = false;
                if (spinner) spinner.classList.add('hidden');
            }
        },

        /**
         * Solicita confirmación y elimina la fotografía personal del usuario,
         * revirtiendo automáticamente al avatar de Google o según su género.
         * @async
         * @function eliminarFotoPersonal
         * @returns {Promise<void>}
         */
        eliminarFotoPersonal: async function () {
            const shell = window.RetoIguana?.DashboardShell;
            let confirmar = false;

            if (shell && typeof shell.appConfirm === 'function') {
                confirmar = await shell.appConfirm(
                    '¿Deseas quitar tu fotografía personal? Tu perfil volverá a mostrar tu avatar de Google Workspace o la ilustración institucional según tu género.',
                    'Quitar Fotografía Personal'
                );
            } else if (typeof window.appConfirm === 'function') {
                confirmar = await window.appConfirm(
                    '¿Deseas quitar tu fotografía personal? Tu perfil volverá a mostrar tu avatar de Google Workspace o la ilustración institucional según tu género.',
                    'Quitar Fotografía Personal'
                );
            }

            if (!confirmar) return;

            try {
                const baseUrl = this.getBaseUrl();
                const headers = this.getAuthHeaders();
                headers['Content-Type'] = 'application/json';

                const response = await fetch(`${baseUrl}/usuario/avatar/eliminar`, {
                    method: 'POST',
                    headers: headers,
                    credentials: 'same-origin'
                });

                const contentType = response.headers.get('content-type') || '';
                let data = null;
                if (contentType.includes('application/json')) {
                    try {
                        data = await response.json();
                    } catch (e) {
                        data = null;
                    }
                }

                if (!response.ok || !data || !data.success) {
                    if (response.status === 419) {
                        throw new Error('Tu sesión ha expirado por inactividad. Por favor recarga la página.');
                    }
                    const errorMsg = data?.message || `No fue posible eliminar la fotografía (Error HTTP ${response.status}).`;
                    throw new Error(errorMsg);
                }

                // Sincronizar en caliente en la UI
                this.actualizarAvatarEnDOM(data.avatar_efectivo, data.tipo_avatar);

                // Ocultar botón de eliminar foto personal
                const contEliminar = document.getElementById('contenedorBotonEliminarFoto');
                if (contEliminar) contEliminar.classList.add('hidden');

                this.mostrarAlerta(data.message || 'Fotografía eliminada. Avatar revertido al modo automático.', 'info');

            } catch (err) {
                this.mostrarAlerta(err.message || 'Error al eliminar la fotografía.', 'error');
            }
        },

        /**
         * Cambia y persiste la preferencia de visualización del avatar del usuario
         * ('imagen', 'teki', 'genero', 'iniciales') y actualiza todo el DOM al instante.
         */
        seleccionarEstiloAvatar: async function (codigoEstilo) {
            const baseUrl = this.getBaseUrl();
            const badgeEstado = document.getElementById('badgeEstadoGuardarAvatar');
            if (badgeEstado) badgeEstado.textContent = 'Guardando...';

            document.querySelectorAll('.btn-modo-avatar[data-avatar-style]').forEach((btn) => {
                const activo = btn.getAttribute('data-avatar-style') === codigoEstilo;
                btn.classList.toggle('ring-2', activo);
                btn.classList.toggle('ring-[var(--ri-accent)]', activo);
                btn.classList.toggle('border-[var(--ri-accent)]', activo);
            });

            try {
                const resp = await fetch(`${baseUrl}/usuario/preferencias`, {
                    method: 'POST',
                    headers: {
                        ...this.getAuthHeaders(),
                        'Content-Type': 'application/json',
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify({ avatar_style: codigoEstilo }),
                });
                const data = await resp.json().catch(() => ({}));
                if (!resp.ok || !data.success) {
                    throw new Error(data.message || 'No fue posible actualizar tu preferencia de avatar.');
                }

                const pref = data.preferencias || {};
                this.actualizarAvatarEnDOM(pref.avatar_efectivo || null, pref.tipo_avatar || codigoEstilo);
                if (badgeEstado) badgeEstado.textContent = 'Guardado';
                this.mostrarAlerta('Preferencia de avatar actualizada correctamente.', 'success');
            } catch (err) {
                if (badgeEstado) badgeEstado.textContent = 'Error';
                this.mostrarAlerta(err.message || 'No se pudo cambiar el estilo de avatar.', 'error');
            }
        },

        /**
         * Actualiza dinámicamente en caliente todos los elementos de avatar en el DOM sin .innerHTML.
         * @function actualizarAvatarEnDOM
         * @param {string|null} avatarUrl - URL de la imagen del avatar efectivo o null.
         * @param {string} tipoAvatar - Tipo ('personal', 'google', 'teki', 'genero_masculino', 'genero_femenino', 'iniciales').
         * @returns {void}
         */
        actualizarAvatarEnDOM: function (avatarUrl, tipoAvatar) {
            const sizeMap = {
                xs: 'w-7 h-7 text-xs',
                sm: 'w-8 h-8 text-xs',
                md: 'w-10 h-10 text-sm',
                lg: 'w-12 h-12 text-base',
                xl: 'w-16 h-16 text-xl',
                '2xl': 'w-20 h-20 text-2xl',
                '3xl': 'w-28 h-28 text-3xl'
            };

            const construirSvgGenero = (sizeCls, esFemenino) => {
                const svgNS = 'http://www.w3.org/2000/svg';
                const svg = document.createElementNS(svgNS, 'svg');
                svg.setAttribute('class', `${sizeCls} rounded-full shadow-xs shrink-0`);
                svg.setAttribute('viewBox', '0 0 48 48');
                svg.setAttribute('fill', 'none');

                const c1 = document.createElementNS(svgNS, 'circle');
                c1.setAttribute('cx', '24');
                c1.setAttribute('cy', '24');
                c1.setAttribute('r', '23');
                c1.setAttribute('fill', 'var(--ri-accent)');
                c1.setAttribute('stroke', esFemenino ? 'var(--ri-amber)' : 'var(--ri-accent-hover)');
                c1.setAttribute('stroke-width', '2');

                const c2 = document.createElementNS(svgNS, 'circle');
                c2.setAttribute('cx', '24');
                c2.setAttribute('cy', '18');
                c2.setAttribute('r', esFemenino ? '8.5' : '9');
                c2.setAttribute('fill', 'var(--ri-surface)');

                const pBody = document.createElementNS(svgNS, 'path');
                pBody.setAttribute('d', esFemenino
                    ? 'M11.5 41C11.5 33 17 28.5 24 28.5C31 28.5 36.5 33 36.5 41C33.5 44 29 45.5 24 45.5C19 45.5 14.5 44 11.5 41Z'
                    : 'M12 40C12 32.5 17.5 28 24 28C30.5 28 36 32.5 36 40C33 43.5 28.5 45.5 24 45.5C19.5 45.5 15 43.5 12 40Z');
                pBody.setAttribute('fill', 'var(--ri-surface)');

                const pHair = document.createElementNS(svgNS, 'path');
                pHair.setAttribute('d', esFemenino
                    ? 'M14 17C14 10 18.5 8 24 8C29.5 8 34 10 34 17C34 22 31 24 31 24C31 20 28 15 24 15C20 15 17 20 17 24C17 24 14 22 14 17Z'
                    : 'M16 16C16 11 19 9 24 9C29 9 32 11 32 16C32 17 31 18 31 18C29 15 26 14 24 14C22 14 19 15 17 18C17 18 16 17 16 16Z');
                pHair.setAttribute('fill', 'var(--ri-marino-950)');

                svg.appendChild(c1);
                svg.appendChild(c2);
                svg.appendChild(pBody);
                svg.appendChild(pHair);
                return svg;
            };

            const renderizarEnWrapper = (wrapper, isGrande) => {
                if (!wrapper) return;
                const sizeKey = wrapper.getAttribute('data-avatar-size') || (isGrande ? '3xl' : 'md');
                const sizeCls = sizeMap[sizeKey] || sizeMap.md;
                const initials = wrapper.getAttribute('data-user-initials') || 'RI';
                const genderUpper = (wrapper.getAttribute('data-user-gender') || '').toUpperCase();
                const esMujer = ['F', 'FEMALE', 'MUJER', 'FEMENINO'].includes(genderUpper);
                const esHombre = ['M', 'MALE', 'H', 'HOMBRE', 'MASCULINO'].includes(genderUpper);

                wrapper.replaceChildren();

                if (avatarUrl) {
                    const img = document.createElement('img');
                    img.src = avatarUrl;
                    img.alt = 'Avatar de usuario';
                    img.className = isGrande
                        ? `${sizeCls} rounded-2xl object-cover shadow-md bg-white`
                        : `${sizeCls} rounded-full object-cover border-2 shadow-xs bg-white`;
                    if (!isGrande) img.style.borderColor = 'var(--ri-accent-hover)';
                    wrapper.appendChild(img);
                    return;
                }

                if ((tipoAvatar === 'genero_masculino' || tipoAvatar === 'genero_femenino' || tipoAvatar === 'genero') && (esHombre || esMujer)) {
                    wrapper.appendChild(construirSvgGenero(sizeCls, esMujer || tipoAvatar === 'genero_femenino'));
                    return;
                }

                const mono = document.createElement('div');
                mono.className = `${sizeCls} rounded-full font-extrabold flex items-center justify-center border-2 shadow-xs shrink-0 tracking-wider`;
                mono.style.background = 'linear-gradient(135deg, var(--ri-accent) 0%, var(--ri-primary) 100%)';
                mono.style.color = 'var(--ri-gold)';
                mono.style.borderColor = 'var(--ri-accent-hover)';
                mono.textContent = initials;
                wrapper.appendChild(mono);
            };

            const perfilWrapper = document.querySelector('#perfilAvatarDisplayContainer .user-avatar-wrapper');
            if (perfilWrapper) {
                renderizarEnWrapper(perfilWrapper, true);
            }

            const badgeContainer = document.getElementById('badgeOrigenAvatar');
            if (badgeContainer) {
                badgeContainer.replaceChildren(this.construirBadgeOrigenNodo(tipoAvatar));
            }

            document.querySelectorAll('.topbar-header .user-avatar-wrapper, #userDropdownMenu .user-avatar-wrapper, .user-avatar-wrapper').forEach((wrapper) => {
                if (wrapper.id !== 'perfilAvatarPrincipal') {
                    renderizarEnWrapper(wrapper, false);
                }
            });
        },

        /**
         * Construye un nodo DOM seguro para el badge de origen de avatar según el tipo activo.
         */
        construirBadgeOrigenNodo: function (tipo) {
            const mapa = {
                personal: { cls: 'ri-badge ri-badge-accent py-1 px-3 text-xs font-bold inline-flex items-center gap-1.5', icon: 'fas fa-check-circle text-emerald-400', texto: 'Fotografía Personal (Predeterminada)', border: '', color: '' },
                google: { cls: 'ri-badge ri-badge-outline py-1 px-3 text-xs font-bold inline-flex items-center gap-1.5', icon: 'fab fa-google', texto: 'Cuenta Google Workspace', border: 'var(--ri-primary)', color: 'var(--ri-primary)' },
                teki: { cls: 'ri-badge ri-badge-accent py-1 px-3 text-xs font-bold inline-flex items-center gap-1.5', icon: 'fas fa-dragon text-amber-300', texto: 'Avatar Oficial Tekí', border: '', color: '' },
                genero_masculino: { cls: 'ri-badge ri-badge-outline py-1 px-3 text-xs font-bold inline-flex items-center gap-1.5', icon: 'fas fa-mars', texto: 'Avatar Institucional Masculino', border: 'var(--ri-accent)', color: 'var(--ri-accent)' },
                genero_femenino: { cls: 'ri-badge ri-badge-outline py-1 px-3 text-xs font-bold inline-flex items-center gap-1.5', icon: 'fas fa-venus', texto: 'Avatar Institucional Femenino', border: 'var(--ri-amber)', color: 'var(--ri-amber)' },
                iniciales: { cls: 'ri-badge ri-badge-muted py-1 px-3 text-xs font-bold inline-flex items-center gap-1.5', icon: 'fas fa-font', texto: 'Monograma de Iniciales (Siglas)', border: '', color: '' }
            };
            const cfg = mapa[tipo] || mapa.iniciales;
            const span = document.createElement('span');
            span.className = cfg.cls;
            if (cfg.border) span.style.borderColor = cfg.border;
            if (cfg.color) span.style.color = cfg.color;

            const ico = document.createElement('i');
            ico.className = cfg.icon;
            const txt = document.createElement('span');
            txt.textContent = cfg.texto;

            span.appendChild(ico);
            span.appendChild(txt);
            return span;
        },

        /**
         * Muestra una notificación institucional o diálogo en la aplicación.
         * @function mostrarAlerta
         * @param {string} mensaje - Texto del mensaje.
         * @param {('info'|'success'|'warning'|'error')} [tipo='info'] - Tipo visual de la alerta.
         * @returns {void}
         */
        mostrarAlerta: function (mensaje, tipo = 'info') {
            const shell = window.RetoIguana?.DashboardShell;
            if (shell && typeof shell.appAlert === 'function') {
                shell.appAlert(mensaje, tipo);
            } else if (typeof window.appAlert === 'function') {
                window.appAlert(mensaje, tipo);
            }
        }
    };

    // Publicación en el espacio global RetoIguana
    window.RetoIguana.PerfilUsuario = PerfilUsuario;

    // Aliases globales de retrocompatibilidad
    window.manejarSeleccionFotoPersonal = function (input) {
        PerfilUsuario.manejarSeleccionArchivo(input);
    };
    window.subirFotoPersonal = function () {
        PerfilUsuario.subirFotoConfirmada();
    };
    window.eliminarFotoPersonal = function () {
        PerfilUsuario.eliminarFotoPersonal();
    };

})(window, document);
