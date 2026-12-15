/**
 * =============================================================================
 * Plataforma Reto Iguana ITNN - Módulo Perfil Institucional ITNN
 * Archivo: public/js/modulos/perfil-institucional.js
 * =============================================================================
 * Gestión centralizada de identidad institucional del plantel sede (ITNN):
 * datos de dirección, logotipos oficiales, firmas, georreferenciación postal,
 * simulador interactivo en tiempo real y personalizador de paletas cromáticas.
 * 
 * PLA-070: Desacoplamiento y Modularización Integral con JSDoc exhaustivo,
 * patrón Namespace (window.RetoIguana.PerfilInstitucional) y retrocompatibilidad total.
 * =============================================================================
 */

(function (window, document) {
    'use strict';

    // Inicializar el espacio de nombres institucional si no existe
    window.RetoIguana = window.RetoIguana || {};

    /**
     * Objeto del módulo Perfil Institucional ITNN
     * @namespace window.RetoIguana.PerfilInstitucional
     */
    const PerfilInstitucional = {
        /**
         * Estado local del perfil institucional
         * @property {number|null} temporizadorCp - ID del temporizador debounce para consultas postales
         * @property {Array<string>} catalogoEstados - Lista de estados para la búsqueda postal
         * @property {string} modoBusquedaCp - Modo postal activo: 'cp' o 'estado'
         * @property {Object} paletasDatos - Diccionario de paletas cargadas en memoria
         */
        estado: {
            paletasDatos: {},
            nuevoDirTabActual: 'personales',
            editDirTabActual: 'personales',
            correoDirectorPermanente: 'direccion@nortenayarit.tecnm.mx'
        },

        /**
         * Resuelve la URL base de la aplicación de forma robusta e infalible.
         * @function getBaseUrl
         * @memberof window.RetoIguana.PerfilInstitucional
         * @returns {string}
         */
        getBaseUrl() {
            if (window.BASE_URL) return window.BASE_URL.replace(/\/+$/, '');
            if (window.RetoIguana?.DashboardShell?.baseUrl) return window.RetoIguana.DashboardShell.baseUrl.replace(/\/+$/, '');
            const metaBase = document.querySelector('meta[name="base-url"]')?.getAttribute('content');
            if (metaBase) return metaBase.replace(/\/+$/, '');
            const match = window.location.pathname.match(/^(.*?\/public)/);
            if (match) return window.location.origin + match[1];
            return '';
        },

        /**
         * Inicializa la configuración del perfil y precarga datos si están en el DOM.
         * @function inicializar
         * @memberof window.RetoIguana.PerfilInstitucional
         * @param {Object} [config={}] - Opciones de inicialización
         * @param {Object} [config.paletas] - Diccionario opcional de perfiles cromáticos
         */
        inicializar(config = {}) {
            const app = document.getElementById('perfilInstitucionalApp');
            if (config.paletas) {
                this.estado.paletasDatos = config.paletas;
            } else if (app?.dataset.paletas) {
                try {
                    this.estado.paletasDatos = JSON.parse(app.dataset.paletas);
                } catch (_err) {
                    this.estado.paletasDatos = {};
                }
            }

            if (document.getElementById('tbodyMediosContactoBD') || document.getElementById('listaTelefonosBD') || document.getElementById('tablaHistorialDirectoresBD')) {
                this.cargarEntidadesIdentidadBD();
            }

            window.SepomexUnificado?.initTodo?.();
            this.vincularEventosModulo();
        },

        vincularEventosModulo() {
            const app = document.getElementById('perfilInstitucionalApp');
            if (!app || app.dataset.eventosBound === '1') return;
            app.dataset.eventosBound = '1';

            app.addEventListener('click', (ev) => {
                const tabBtn = ev.target.closest('[data-tab-target]');
                if (tabBtn) {
                    this.cambiarSeccionTab(tabBtn.dataset.tabTarget);
                    return;
                }
                const tabNav = ev.target.closest('[data-tab-nav]');
                if (tabNav) {
                    this.cambiarSeccionTab(tabNav.dataset.tabNav);
                    return;
                }
                const nuevoDirTab = ev.target.closest('[data-nuevo-dir-tab]');
                if (nuevoDirTab) {
                    this.cambiarTabNuevoDirectorItnn(nuevoDirTab.dataset.nuevoDirTab);
                    return;
                }
                const editDirTab = ev.target.closest('[data-edit-dir-tab]');
                if (editDirTab) {
                    this.cambiarTabEditarDirectorItnn(editDirTab.dataset.editDirTab);
                    return;
                }

                const accionBtn = ev.target.closest('[data-perfil-accion]');
                if (accionBtn) {
                    const acc = accionBtn.dataset.perfilAccion;
                    if (acc === 'guardar') this.enviarFormularioPerfil();
                    else if (acc === 'abrir-medio') this.abrirModalMedioInstitucional();
                    else if (acc === 'cerrar-medio') this.cerrarModalMedioInstitucional();
                    else if (acc === 'sincronizar-entidades') this.cargarEntidadesIdentidadBD();
                    else if (acc === 'agregar-telefono') this.agregarTelefonoInstitucionalBD();
                    else if (acc === 'guardar-red') this.guardarRedSocialInstitucionalBD();
                    else if (acc === 'guardar-medio-contacto') this.guardarMedioContactoBD();
                    else if (acc === 'cancelar-medio-contacto') this.cancelarEdicionMedioContacto();
                    else if (acc === 'abrir-nuevo-director') this.abrirModalNuevoDirectorItnn();
                    else if (acc === 'cerrar-nuevo-director') this.cerrarModalNuevoDirectorItnn();
                    else if (acc === 'cerrar-editar-director') this.cerrarModalEditarDirectorHistorico();
                }
            });

            document.getElementById('btnNuevoDirPrev')?.addEventListener('click', () => {
                const orden = ['personales', 'domicilio', 'firma'];
                const idx = orden.indexOf(this.estado.nuevoDirTabActual);
                if (idx > 0) this.cambiarTabNuevoDirectorItnn(orden[idx - 1]);
            });
            document.getElementById('btnNuevoDirNext')?.addEventListener('click', () => {
                const orden = ['personales', 'domicilio', 'firma'];
                const idx = orden.indexOf(this.estado.nuevoDirTabActual);
                if (idx < orden.length - 1) this.cambiarTabNuevoDirectorItnn(orden[idx + 1]);
            });

            document.getElementById('btnEditDirPrev')?.addEventListener('click', () => {
                const orden = ['personales', 'domicilio', 'firma'];
                const idx = orden.indexOf(this.estado.editDirTabActual);
                if (idx > 0) this.cambiarTabEditarDirectorItnn(orden[idx - 1]);
            });
            document.getElementById('btnEditDirNext')?.addEventListener('click', () => {
                const orden = ['personales', 'domicilio', 'firma'];
                const idx = orden.indexOf(this.estado.editDirTabActual);
                if (idx < orden.length - 1) this.cambiarTabEditarDirectorItnn(orden[idx + 1]);
            });

            document.getElementById('formPerfilInstitucional')?.addEventListener('submit', (e) => {
                e.preventDefault();
                this.enviarFormularioPerfil();
            });
            document.getElementById('formMedioInstitucional')?.addEventListener('submit', (e) => this.guardarMedioInstitucionalBD(e));
            document.getElementById('formNuevoDirectorItnn')?.addEventListener('submit', (e) => this.registrarRelevoDirectorItnn(e));
            document.getElementById('formEditarDirectorHistorico')?.addEventListener('submit', (e) => this.guardarEdicionDirectorHistorico(e));

            document.getElementById('medioInstArchivo')?.addEventListener('change', (e) => this.previsualizarMedioModal(e.target));
            document.getElementById('histDirFoto')?.addEventListener('change', (e) => this.previsualizarFotoNuevoDir(e.target));
            document.getElementById('histDirFirma')?.addEventListener('change', (e) => this.previsualizarFirmaNuevoDir(e.target));
            document.getElementById('editHistDirFoto')?.addEventListener('change', (e) => this.previsualizarArchivoDirector(e.target, 'previewEditDirFoto', 'iconEditDirFoto'));
            document.getElementById('editHistDirFirma')?.addEventListener('change', (e) => this.previsualizarArchivoDirector(e.target, 'previewEditDirFirma', 'placeholderEditDirFirma'));

            document.getElementById('nombre_oficial')?.addEventListener('input', (e) => this.validarCampoEnVivo(e.target, 'El nombre oficial es obligatorio (mínimo 5 caracteres)', 5));
            document.getElementById('nombre_corto')?.addEventListener('input', (e) => {
                e.target.value = e.target.value.toUpperCase();
                this.validarCampoEnVivo(e.target, 'Las siglas son obligatorias', 2);
            });
            document.getElementById('lema')?.addEventListener('input', (e) => this.validarCampoEnVivo(e.target, 'El lema institucional es obligatorio', 5));
            document.getElementById('descripcion')?.addEventListener('input', (e) => {
                const cnt = document.getElementById('charCountDesc');
                if (cnt) cnt.textContent = `${e.target.value.length} / 500 caracteres`;
            });
            document.getElementById('sitio_web')?.addEventListener('input', (e) => this.validarUrlEnVivo(e.target));
            document.getElementById('correo_institucional')?.addEventListener('input', (e) => this.validarEmailEnVivo(e.target));
            document.getElementById('calle')?.addEventListener('input', (e) => this.validarCampoEnVivo(e.target, 'La calle es obligatoria', 3));

            app.addEventListener('sepomex:seleccionado', (ev) => {
                const detail = ev.detail || {};
                if (detail.prefix === 'itnn_perfil') {
                    const setH = (id, v) => { const el = document.getElementById(id); if (el && v) el.value = v; };
                    setH('itnn_perfil_colonia', detail.localidad || detail.asentamiento || '');
                    setH('itnn_perfil_municipio', detail.municipio || '');
                    setH('itnn_perfil_estado', detail.estado || '');
                }
            });
        },

        previsualizarArchivoDirector(input, imgId, placeholderId) {
            if (!input?.files?.[0]) return;
            const reader = new FileReader();
            reader.onload = (ev) => {
                const img = document.getElementById(imgId);
                const ph = document.getElementById(placeholderId);
                if (img) { img.src = String(ev.target?.result || ''); img.classList.remove('hidden'); }
                if (ph) ph.classList.add('hidden');
            };
            reader.readAsDataURL(input.files[0]);
        },

        /**
         * Conmuta entre las secciones principales del formulario mediante el stepper.
         * @function cambiarSeccionTab
         * @memberof window.RetoIguana.PerfilInstitucional
         * @param {string} seccionId - ID del contenedor de la pestaña a activar
         */
        cambiarSeccionTab(seccionId) {
            document.querySelectorAll('.seccion-tab-content').forEach(el => el.classList.add('hidden'));
            const target = document.getElementById(seccionId);
            if (target) {
                target.classList.remove('hidden');
            }

            // Actualizar estado visual de los botones del nav-tab oficial (PLA-151)
            document.querySelectorAll('.tab-nav-btn').forEach(btn => {
                btn.className = 'tab-nav-btn bs-tab bs-tab-inactive whitespace-nowrap';
                btn.setAttribute('aria-selected', 'false');
            });

            const activeBtn = document.querySelector(`[data-tab-target="${seccionId}"]`)
                || document.querySelector(`[onclick="cambiarSeccionTab('${seccionId}')"]`);
            if (activeBtn) {
                activeBtn.className = 'tab-nav-btn active bs-tab bs-tab-active whitespace-nowrap';
                activeBtn.setAttribute('aria-selected', 'true');
            }

            const app = document.getElementById('perfilInstitucionalApp');
            if (app) {
                window.scrollTo({ top: app.offsetTop - 20, behavior: 'smooth' });
            }
        },

        /**
         * Previsualiza en tiempo real una imagen cargada por el usuario validando su peso.
         * @function previsualizarArchivo
         * @memberof window.RetoIguana.PerfilInstitucional
         * @param {HTMLInputElement} input - Elemento input file
         * @param {string} previewId - ID de la etiqueta img destino
         * @param {number} [maxMb=2] - Tamaño máximo permitido en megabytes
         */
        previsualizarArchivo(input, previewId, maxMb = 2) {
            if (!input.files || !input.files[0]) return;
            const file = input.files[0];

            if (file.size > maxMb * 1024 * 1024) {
                this.mostrarNotificacion(`El archivo "${file.name}" supera el tamaño máximo permitido de ${maxMb} MB.`, 'error');
                input.value = '';
                return;
            }

            const reader = new FileReader();
            reader.onload = (e) => {
                const img = document.getElementById(previewId);
                if (img) img.src = e.target.result;

                if (previewId === 'preview_logo_principal') {
                    const headerImg = document.getElementById('headerLogoPreview');
                    if (headerImg) headerImg.src = e.target.result;
                }
            };
            reader.readAsDataURL(file);
        },

        /**
         * Valida en tiempo real la longitud mínima de un campo de texto.
         * @function validarCampoEnVivo
         * @memberof window.RetoIguana.PerfilInstitucional
         * @param {HTMLInputElement} input - Campo a validar
         * @param {string} mensaje - Mensaje de error
         * @param {number} [minLen=1] - Longitud mínima
         */
        validarCampoEnVivo(input, mensaje, minLen = 1) {
            const err = input?.parentElement?.querySelector('.error-msg');
            if (!err) return;
            if (!input.value || input.value.trim().length < minLen) {
                err.textContent = mensaje;
                err.classList.remove('hidden');
                input.classList.add('border-red-500', 'bg-red-50', 'dark:bg-red-950/20');
            } else {
                err.classList.add('hidden');
                input.classList.remove('border-red-500', 'bg-red-50', 'dark:bg-red-950/20');
            }
        },

        /**
         * Valida en tiempo real el formato de una dirección URL.
         * @function validarUrlEnVivo
         * @memberof window.RetoIguana.PerfilInstitucional
         * @param {HTMLInputElement} input - Campo URL
         */
        validarUrlEnVivo(input) {
            const err = input?.parentElement?.querySelector('.error-msg');
            if (!err) return;
            const urlRegex = /^(https?:\/\/)?([\da-z\.-]+)\.([a-z\.]{2,6})([\/\w \.-]*)*\/?$/i;
            if (!urlRegex.test(input.value.trim())) {
                err.textContent = 'Ingrese una URL válida (ej. https://nortenayarit.tecnm.mx)';
                err.classList.remove('hidden');
                input.classList.add('border-red-500');
            } else {
                err.classList.add('hidden');
                input.classList.remove('border-red-500');
            }
        },

        /**
         * Valida en tiempo real el formato de un correo electrónico.
         * @function validarEmailEnVivo
         * @memberof window.RetoIguana.PerfilInstitucional
         * @param {HTMLInputElement} input - Campo Email
         */
        validarEmailEnVivo(input) {
            const err = input?.parentElement?.querySelector('.error-msg');
            if (!err) return;
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(input.value.trim())) {
                err.textContent = 'Ingrese un correo electrónico válido';
                err.classList.remove('hidden');
                input.classList.add('border-red-500');
            } else {
                err.classList.add('hidden');
                input.classList.remove('border-red-500');
            }
        },

        /**
         * Valida en tiempo real el formato de un teléfono numérico a 10 dígitos.
         * @function validarTelefonoEnVivo
         * @memberof window.RetoIguana.PerfilInstitucional
         * @param {HTMLInputElement} input - Campo teléfono
         */
        validarTelefonoEnVivo(input) {
            const err = input?.parentElement?.querySelector('.error-msg');
            if (!err) return;
            const clean = input.value.replace(/[^0-9]/g, '');
            if (clean.length < 10) {
                err.textContent = 'El teléfono debe contener al menos 10 dígitos numéricos';
                err.classList.remove('hidden');
                input.classList.add('border-red-500');
            } else {
                err.classList.add('hidden');
                input.classList.remove('border-red-500');
            }
        },

        /**
         * Valida en tiempo real el formato de código postal de 5 dígitos.
         * @function validarCodigoPostalEnVivo
         * @memberof window.RetoIguana.PerfilInstitucional
         * @param {HTMLInputElement} input - Campo Código Postal
         */
        validarCodigoPostalEnVivo(input) {
            const err = input?.parentElement?.querySelector('.error-msg');
            if (!err) return;
            const cpRegex = /^[0-9]{5}$/;
            if (!cpRegex.test(input.value.trim())) {
                err.textContent = 'El código postal debe tener exactamente 5 dígitos';
                err.classList.remove('hidden');
                input.classList.add('border-red-500');
            } else {
                err.classList.add('hidden');
                input.classList.remove('border-red-500');
            }
        },

        /**
         * Muestra una notificación flotante informativa o de error (CSP-safe sin innerHTML).
         * @function mostrarNotificacion
         * @memberof window.RetoIguana.PerfilInstitucional
         * @param {string} mensaje - Texto de la notificación
         * @param {string} [tipo='success'] - 'success', 'error' o 'info'
         */
        mostrarNotificacion(mensaje, tipo = 'success') {
            const alerta = document.getElementById('alertaPerfil');
            if (!alerta) return;

            alerta.textContent = '';
            alerta.className = 'rounded-xl p-4 text-xs font-bold flex items-center gap-3 transition-all';
            const icon = document.createElement('i');
            if (tipo === 'success') {
                alerta.classList.add('bg-teal-50', 'dark:bg-teal-950/40', 'border', 'border-teal-300', 'dark:border-teal-700', 'text-teal-900', 'dark:text-teal-200');
                icon.className = 'fas fa-circle-check text-teal-600 text-base shrink-0';
            } else {
                alerta.classList.add('bg-red-50', 'dark:bg-red-950/40', 'border', 'border-red-300', 'dark:border-red-700', 'text-red-900', 'dark:text-red-200');
                icon.className = 'fas fa-circle-exclamation text-red-600 text-base shrink-0';
            }
            const span = document.createElement('span');
            span.textContent = String(mensaje || '');
            alerta.append(icon, span);

            alerta.classList.remove('hidden');
            alerta.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            setTimeout(() => {
                alerta.classList.add('hidden');
            }, 7000);
        },

        /**
         * Envía de forma asíncrona todos los datos del perfil institucional mediante Fetch.
         * @async
         * @function enviarFormularioPerfil
         * @memberof window.RetoIguana.PerfilInstitucional
         * @returns {Promise<void>}
         */
        async enviarFormularioPerfil() {
            const form = document.getElementById('formPerfilInstitucional');
            if (!form) return;

            const btn = document.getElementById('btnGuardarPerfilGlobal');
            const spinner = document.getElementById('btnGuardarSpinner');
            const icono = document.getElementById('btnGuardarIcono');
            const texto = document.getElementById('btnGuardarTexto');

            if (btn) btn.disabled = true;
            if (spinner) spinner.classList.remove('hidden');
            if (icono) icono.classList.add('hidden');
            if (texto) texto.textContent = 'Guardando información...';

            const formData = new FormData(form);

            try {
                const baseUrl = this.getBaseUrl();
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || document.querySelector('input[name="_token"]')?.value || '';
                const token = localStorage.getItem('jwt_token') || '';

                const headers = {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                };
                if (csrfToken) headers['X-CSRF-TOKEN'] = csrfToken;
                if (token) headers['Authorization'] = 'Bearer ' + token;

                const res = await fetch(`${baseUrl}/institucional/perfil-institucional/guardar`, {
                    method: 'POST',
                    headers: headers,
                    credentials: 'same-origin',
                    body: formData
                });

                const contentType = res.headers.get('content-type') || '';
                let data = null;
                if (contentType.includes('application/json')) {
                    try {
                        data = await res.json();
                    } catch (e) {
                        data = null;
                    }
                }

                if (!res.ok || !data) {
                    if (res.status === 419) {
                        throw new Error('Tu sesión ha expirado por inactividad. Por favor recarga la página.');
                    }
                    const errorMsg = data?.message || `Error del servidor (${res.status} ${res.statusText})`;
                    throw new Error(errorMsg);
                }

                if (res.ok && data.success) {
                    this.mostrarNotificacion(data.message || 'Perfil institucional del ITNN actualizado correctamente.', 'success');
                } else {
                    let errorTxt = data.message || 'Error al procesar la solicitud.';
                    if (data.errors) {
                        const primerError = Object.values(data.errors)[0];
                        if (primerError && primerError.length > 0) {
                            errorTxt = primerError[0];
                        }
                    }
                    this.mostrarNotificacion(errorTxt, 'error');
                }
            } catch (err) {
                console.error('Error al enviar perfil institucional:', err);
                this.mostrarNotificacion('Error de conexión al enviar el perfil institucional: ' + err.message, 'error');
            } finally {
                if (btn) btn.disabled = false;
                if (spinner) spinner.classList.add('hidden');
                if (icono) icono.classList.remove('hidden');
                if (texto) texto.textContent = 'Guardar';
            }
        },

        // =========================================================================
        // PALETAS CROMÁTICAS Y VARIABLES CSS UNIVERSALES
        // =========================================================================

        /**
         * Sincroniza el valor del color picker con el input de texto en mayúsculas.
         * @function syncColorInput
         * @memberof window.RetoIguana.PerfilInstitucional
         * @param {string} key - Clave del color
         * @param {string} hex - Valor hexadecimal
         */
        syncColorInput(key, hex) {
            const textInput = document.getElementById('paleta_' + key);
            if (textInput) textInput.value = hex.toUpperCase();
            this.actualizarPreviaPaleta();
        },

        /**
         * Sincroniza el picker de color cuando el usuario escribe manualmente un valor hexadecimal.
         * @function syncColorPicker
         * @memberof window.RetoIguana.PerfilInstitucional
         * @param {string} key - Clave del color
         * @param {string} hex - Valor hexadecimal escrito
         */
        syncColorPicker(key, hex) {
            if (/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/.test(hex)) {
                const picker = document.getElementById('picker_' + key);
                if (picker) picker.value = hex;
                this.actualizarPreviaPaleta();
            }
        },

        /**
         * Actualiza en tiempo real los bloques de demostración de la paleta activa.
         * @function actualizarPreviaPaleta
         * @memberof window.RetoIguana.PerfilInstitucional
         */
        actualizarPreviaPaleta() {
            const pPrimario = document.getElementById('paleta_color_primario')?.value || 'var(--ri-primary)';
            const pSecundario = document.getElementById('paleta_color_secundario')?.value || 'var(--ri-primary-light)';
            const pAcento = document.getElementById('paleta_color_acento')?.value || 'var(--ri-accent)';
            const pResalte = document.getElementById('paleta_color_resalte')?.value || 'var(--ri-amber)';
            const pSidebar = document.getElementById('paleta_color_sidebar')?.value || 'var(--ri-primary)';
            const pFondo = document.getElementById('paleta_color_fondo')?.value || 'var(--ri-canvas)';

            const demoContainer = document.getElementById('demoPaletaPreview');
            if (demoContainer) demoContainer.style.backgroundColor = pFondo;

            const blkPrim = document.getElementById('demo_bloque_primario');
            if (blkPrim) blkPrim.style.backgroundColor = pPrimario;

            const blkAcento = document.getElementById('demo_bloque_acento');
            if (blkAcento) blkAcento.style.backgroundColor = pAcento;

            const blkResalte = document.getElementById('demo_bloque_resalte');
            if (blkResalte) blkResalte.style.backgroundColor = pResalte;

            const blkSidebar = document.getElementById('demo_bloque_sidebar');
            if (blkSidebar) blkSidebar.style.backgroundColor = pSidebar;
        },

        /**
         * Carga una paleta seleccionada en los campos de edición.
         * @function seleccionarPerfilColor
         * @memberof window.RetoIguana.PerfilInstitucional
         * @param {string} codigo - Código de la paleta
         */
        seleccionarPerfilColor(codigo) {
            const perfil = this.estado.paletasDatos[codigo];
            if (!perfil) return;

            const setVal = (id, val) => {
                const el = document.getElementById(id);
                if (el) el.value = val;
            };

            setVal('paleta_codigo_perfil_color', perfil.codigo_perfil_color);
            setVal('paleta_nombre_perfil', perfil.nombre_perfil);
            setVal('paleta_codigo_convocatoria', perfil.codigo_convocatoria || '');

            const keys = ['color_primario', 'color_secundario', 'color_acento', 'color_acento_hover', 'color_resalte', 'color_sidebar', 'color_fondo', 'color_superficie'];
            keys.forEach(k => {
                const val = perfil[k] || 'var(--ri-primary)';
                const txt = document.getElementById('paleta_' + k);
                const pkr = document.getElementById('picker_' + k);
                if (txt) txt.value = val;
                if (pkr) pkr.value = val;
            });

            this.actualizarPreviaPaleta();
        },

        /**
         * Genera un identificador aleatorio para crear un nuevo perfil de color.
         * @function nuevoPerfilColor
         * @memberof window.RetoIguana.PerfilInstitucional
         */
        nuevoPerfilColor() {
            const idRandom = 'PALETA_' + Math.random().toString(36).substring(2, 7).toUpperCase();
            const setVal = (id, val) => {
                const el = document.getElementById(id);
                if (el) el.value = val;
            };
            setVal('paleta_codigo_perfil_color', idRandom);
            setVal('paleta_nombre_perfil', 'Nueva Paleta Convocatoria ' + new Date().getFullYear());
            setVal('paleta_codigo_convocatoria', '');
            this.mostrarNotificacion('Complete las variables de color y guarde para registrar el nuevo perfil.', 'info');
        },

        /**
         * Guarda en la base de datos la paleta de colores y aplica inmediatamente las variables a :root.
         * @async
         * @function guardarPaletaConvocatoria
         * @memberof window.RetoIguana.PerfilInstitucional
         * @returns {Promise<void>}
         */
        async guardarPaletaConvocatoria() {
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const getVal = (id, def = '') => (document.getElementById(id)?.value || def).trim();

            const payload = {
                codigo_perfil_color: getVal('paleta_codigo_perfil_color'),
                nombre_perfil: getVal('paleta_nombre_perfil'),
                codigo_convocatoria: document.getElementById('paleta_codigo_convocatoria')?.value || null,
                color_primario: getVal('paleta_color_primario', 'var(--ri-primary)'),
                color_secundario: getVal('paleta_color_secundario', 'var(--ri-primary-light)'),
                color_acento: getVal('paleta_color_acento', 'var(--ri-accent)'),
                color_acento_hover: getVal('paleta_color_acento_hover', 'var(--ri-accent-hover)'),
                color_resalte: getVal('paleta_color_resalte', 'var(--ri-amber)'),
                color_fondo: getVal('paleta_color_fondo', 'var(--ri-canvas)'),
                color_superficie: getVal('paleta_color_superficie', 'var(--ri-surface)'),
                color_texto: 'var(--ri-text)',
                color_sidebar: getVal('paleta_color_sidebar', 'var(--ri-primary)'),
                es_activo: 1
            };

            if (!payload.codigo_perfil_color || !payload.nombre_perfil) {
                this.mostrarNotificacion('El identificador y nombre del perfil de color son obligatorios.', 'error');
                return;
            }

            try {
                const baseUrl = this.getBaseUrl();
                const jwtToken = localStorage.getItem('jwt_token') || '';

                const headers = {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token,
                    'X-Requested-With': 'XMLHttpRequest'
                };
                if (jwtToken) headers['Authorization'] = 'Bearer ' + jwtToken;

                const res = await fetch(`${baseUrl}/institucional/perfil-institucional/paleta/guardar`, {
                    method: 'POST',
                    headers: headers,
                    credentials: 'same-origin',
                    body: JSON.stringify(payload)
                });

                const contentType = res.headers.get('content-type') || '';
                let data = null;
                if (contentType.includes('application/json')) {
                    try {
                        data = await res.json();
                    } catch (e) {
                        data = null;
                    }
                }

                if (!res.ok || !data) {
                    if (res.status === 419) {
                        throw new Error('Tu sesión ha expirado por inactividad. Por favor recarga la página.');
                    }
                    const errorMsg = data?.message || `Error del servidor (${res.status} ${res.statusText})`;
                    throw new Error(errorMsg);
                }
                if (res.ok && data.success) {
                    this.mostrarNotificacion(data.message || 'Perfil de color guardado y aplicado universalmente.', 'success');

                    // Aplicar inmediatamente las variables CSS globales a :root
                    const root = document.documentElement;
                    root.style.setProperty('--primary', payload.color_primario);
                    root.style.setProperty('--primary-light', payload.color_secundario);
                    root.style.setProperty('--accent', payload.color_acento);
                    root.style.setProperty('--accent-hover', payload.color_acento_hover);
                    root.style.setProperty('--warning', payload.color_resalte);
                    root.style.setProperty('--sidebar-bg', payload.color_sidebar);
                    root.style.setProperty('--bg', payload.color_fondo);
                    root.style.setProperty('--card', payload.color_superficie);

                    root.style.setProperty('--color-primario', payload.color_primario);
                    root.style.setProperty('--color-secundario', payload.color_secundario);
                    root.style.setProperty('--color-acento', payload.color_acento);
                    root.style.setProperty('--color-resalte', payload.color_resalte);
                    root.style.setProperty('--color-sidebar', payload.color_sidebar);
                } else {
                    this.mostrarNotificacion(data.message || 'No fue posible guardar la paleta de colores.', 'error');
                }
            } catch (err) {
                console.error('Error al guardar paleta:', err);
                this.mostrarNotificacion('Error de conexión al guardar la paleta: ' + err.message, 'error');
            }
        },

        // =========================================================================
        // ENTIDADES NORMALIZADAS DE CONTACTO Y HISTORIAL DE DIRECTORES (BD)
        // =========================================================================

        _csrfToken() {
            return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        },

        async cargarEntidadesIdentidadBD() {
            try {
                const res = await fetch(`${this.getBaseUrl()}/institucional/perfil/entidades`, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin'
                });
                if (!res.ok) return;
                const data = await res.json();
                if (!data.success) return;

                const selTel = document.getElementById('nuevoTelTipo');
                if (selTel && Array.isArray(data.catalogo_telefonos)) {
                    selTel.textContent = '';
                    data.catalogo_telefonos.forEach((t) => {
                        const opt = document.createElement('option');
                        opt.value = t.codigo_tipo_telefono || '';
                        opt.textContent = t.nombre || t.codigo_tipo_telefono || '';
                        selTel.appendChild(opt);
                    });
                }

                const selRed = document.getElementById('nuevaRedCodigo');
                if (selRed && Array.isArray(data.catalogo_redes)) {
                    selRed.textContent = '';
                    data.catalogo_redes.forEach((r) => {
                        const opt = document.createElement('option');
                        opt.value = r.codigo_red_social || '';
                        opt.textContent = r.nombre || r.codigo_red_social || '';
                        selRed.appendChild(opt);
                    });
                }

                const selTipoMedio = document.getElementById('medioInstTipo');
                if (selTipoMedio && Array.isArray(data.catalogo_tipos_medio)) {
                    selTipoMedio.textContent = '';
                    data.catalogo_tipos_medio.forEach((tm) => {
                        const opt = document.createElement('option');
                        opt.value = tm.cve_tipo_medio || '';
                        opt.textContent = tm.nombre_tipo || tm.cve_tipo_medio || '';
                        selTipoMedio.appendChild(opt);
                    });
                }

                this.estado.correoDirectorPermanente = data.correo_director_permanente || 'direccion@nortenayarit.tecnm.mx';
                this.estado.catalogoTiposContacto = Array.isArray(data.catalogo_tipos_contacto) ? data.catalogo_tipos_contacto : [];
                this.poblarSelectorTiposContacto(this.estado.catalogoTiposContacto);
                this.renderizarMediosInstitucionalesBD(data.medios_institucionales || []);
                this.renderizarMediosContactoBD(data.medios_contacto || []);
                this.renderizarTelefonosBD(data.telefonos || []);
                this.renderizarRedesBD(data.redes || []);
                this.renderizarHistorialDirectoresBD(data.historial_directores || []);
            } catch (err) {
                console.error('Error al cargar entidades de identidad BD:', err);
            }
        },

        renderizarMediosInstitucionalesBD(lista) {
            const tbody = document.getElementById('tbodyMediosInstitucionalesBD');
            if (!tbody) return;
            tbody.textContent = '';

            const contador = document.getElementById('contadorMediosInst');
            if (contador) contador.textContent = `${lista.length} imagen(es) activas · Evento en curso`;

            if (!lista.length) {
                const tr = document.createElement('tr');
                const td = document.createElement('td');
                td.colSpan = 5;
                td.className = 'py-8 text-center text-slate-400 italic text-xs';
                td.textContent = 'Sin imágenes institucionales registradas para el evento en curso.';
                tr.appendChild(td);
                tbody.appendChild(tr);
                return;
            }

            const appEl = document.getElementById('perfilInstitucionalApp');
            const soloLectura = appEl?.dataset.soloLectura === '1';

            lista.forEach((m) => {
                const tr = document.createElement('tr');
                tr.dataset.riItem = '1';
                tr.className = 'hover:bg-teal-50/40 dark:hover:bg-slate-800/40 transition-colors';

                // 1. Miniatura
                const tdMini = document.createElement('td');
                tdMini.className = 'py-2.5 px-3.5 text-center';
                const boxImg = document.createElement('div');
                boxImg.className = 'w-16 h-12 mx-auto rounded-lg bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 flex items-center justify-center p-1 overflow-hidden';
                const img = document.createElement('img');
                img.src = m.url_preview || `${this.getBaseUrl()}/${String(m.ruta_archivo || '').replace(/^\/+/, '')}`;
                img.alt = m.nombre_tipo_medio || m.cve_tipo_medio || 'Imagen';
                img.className = 'max-h-full max-w-full object-contain';
                img.addEventListener('error', () => {
                    img.classList.add('hidden');
                    const ph = document.createElement('span');
                    ph.className = 'text-[9px] font-bold text-slate-400';
                    ph.textContent = 'IMG';
                    boxImg.appendChild(ph);
                });
                boxImg.appendChild(img);
                tdMini.appendChild(boxImg);

                // 2. Tipo de Imagen
                const tdTipo = document.createElement('td');
                tdTipo.className = 'py-2.5 px-3.5';
                const badgeTipo = document.createElement('div');
                badgeTipo.className = 'font-bold text-slate-800 dark:text-slate-100';
                badgeTipo.textContent = m.nombre_tipo_medio || m.cve_tipo_medio || 'Imagen';
                const codTipo = document.createElement('span');
                codTipo.className = 'inline-block mt-0.5 px-2 py-0.5 rounded bg-teal-50 dark:bg-teal-900/40 text-teal-800 dark:text-teal-300 font-mono text-[10px] font-bold';
                codTipo.textContent = m.cve_tipo_medio || '';
                tdTipo.append(badgeTipo, codTipo);

                // 3. Archivo y Descripción
                const tdDesc = document.createElement('td');
                tdDesc.className = 'py-2.5 px-3.5';
                const nom = document.createElement('div');
                nom.className = 'font-semibold text-slate-700 dark:text-slate-200 truncate max-w-[260px]';
                nom.textContent = m.texto_alternativo || m.nombre_archivo || 'Recurso gráfico';
                const meta = document.createElement('div');
                meta.className = 'text-[10px] font-mono text-slate-400 truncate max-w-[260px]';
                const kb = m.peso_bytes ? `${Math.max(1, Math.round(Number(m.peso_bytes) / 1024))} KB` : '';
                meta.textContent = [m.nombre_archivo, m.tipo_mime, kb].filter(Boolean).join(' · ');
                tdDesc.append(nom, meta);

                // 4. Vigencia
                const tdVig = document.createElement('td');
                tdVig.className = 'py-2.5 px-3.5 text-center';
                const badgeVig = document.createElement('span');
                badgeVig.className = Number(m.es_principal) === 1
                    ? 'px-2.5 py-0.5 rounded-full text-[10px] font-black bg-emerald-100 dark:bg-emerald-950/60 text-emerald-800 dark:text-emerald-300'
                    : 'px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300';
                badgeVig.textContent = Number(m.es_principal) === 1 ? 'VIGENTE EVENTO' : 'ACTIVA';
                tdVig.appendChild(badgeVig);

                // 5. Acciones
                const tdAcc = document.createElement('td');
                tdAcc.className = 'py-2.5 px-3.5 text-center';
                if (!soloLectura) {
                    const grp = document.createElement('div');
                    grp.className = 'flex items-center justify-center gap-1.5';

                    const btnEd = document.createElement('button');
                    btnEd.type = 'button';
                    btnEd.className = 'px-2.5 py-1 rounded-lg border border-teal-300 dark:border-teal-700 text-teal-700 dark:text-teal-300 hover:bg-teal-50 dark:hover:bg-teal-950/40 text-[11px] font-bold cursor-pointer';
                    btnEd.textContent = 'Editar';
                    btnEd.addEventListener('click', () => this.abrirModalMedioInstitucional(m));

                    const btnDel = document.createElement('button');
                    btnDel.type = 'button';
                    btnDel.className = 'px-2.5 py-1 rounded-lg border border-rose-300 dark:border-rose-700 text-rose-600 dark:text-rose-300 hover:bg-rose-50 dark:hover:bg-rose-950/40 text-[11px] font-bold cursor-pointer';
                    btnDel.textContent = 'Eliminar';
                    btnDel.addEventListener('click', () => this.eliminarMedioInstitucionalBD(m.id_medio, m.nombre_tipo_medio || m.cve_tipo_medio));

                    grp.append(btnEd, btnDel);
                    tdAcc.appendChild(grp);
                }

                tr.append(tdMini, tdTipo, tdDesc, tdVig, tdAcc);
                tbody.appendChild(tr);
            });

            if (window.RetoIguana?.RiDataGrid) {
                if (!this._gridMedios) {
                    this._gridMedios = new window.RetoIguana.RiDataGrid({
                        gridId: 'gridMediosInstitucionales',
                        tbody: tbody,
                        searchInput: 'filtroBuscarMedioInst',
                        perPage: 10
                    });
                } else {
                    this._gridMedios.refresh();
                }
            }
        },

        abrirModalMedioInstitucional(medio = null) {
            const modal = document.getElementById('modalMedioInstitucional');
            if (!modal) return;
            const tit = document.getElementById('tituloModalMedioInst');
            const idEl = document.getElementById('medioInstId');
            const tipoEl = document.getElementById('medioInstTipo');
            const altEl = document.getElementById('medioInstAlt');
            const fileEl = document.getElementById('medioInstArchivo');
            const prevEl = document.getElementById('medioInstPreview');

            if (fileEl) fileEl.value = '';
            if (medio) {
                if (tit) tit.textContent = `Editar / Reemplazar: ${medio.nombre_tipo_medio || medio.cve_tipo_medio}`;
                if (idEl) idEl.value = medio.id_medio || '';
                if (tipoEl) tipoEl.value = medio.cve_tipo_medio || '';
                if (altEl) altEl.value = medio.texto_alternativo || '';
                if (prevEl && medio.url_preview) prevEl.src = medio.url_preview;
            } else {
                if (tit) tit.textContent = 'Agregar Nueva Imagen Institucional (Evento en Curso)';
                if (idEl) idEl.value = '';
                if (altEl) altEl.value = '';
                if (prevEl) prevEl.src = `${this.getBaseUrl()}/images/logos/logo_itnn.png`;
            }
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        },

        cerrarModalMedioInstitucional() {
            const modal = document.getElementById('modalMedioInstitucional');
            if (modal) {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }
        },

        previsualizarMedioModal(input) {
            if (!input?.files?.[0]) return;
            const reader = new FileReader();
            reader.onload = (ev) => {
                const prev = document.getElementById('medioInstPreview');
                if (prev) prev.src = ev.target.result;
            };
            reader.readAsDataURL(input.files[0]);
        },

        async guardarMedioInstitucionalBD(event) {
            event.preventDefault();
            const idMedio = (document.getElementById('medioInstId')?.value || '').trim();
            const tipo = (document.getElementById('medioInstTipo')?.value || '').trim();
            const alt = (document.getElementById('medioInstAlt')?.value || '').trim();
            const fileInput = document.getElementById('medioInstArchivo');

            if (!tipo) {
                return this.mostrarNotificacion('Selecciona el tipo de imagen institucional.', 'error');
            }
            if (!idMedio && !fileInput?.files?.[0]) {
                return this.mostrarNotificacion('Selecciona el archivo de imagen para subirlo.', 'error');
            }

            const fd = new FormData();
            if (idMedio) fd.append('id_medio', idMedio);
            fd.append('cve_tipo_medio', tipo);
            fd.append('texto_alternativo', alt);
            fd.append('es_principal', '1');
            if (fileInput?.files?.[0]) fd.append('archivo_medio', fileInput.files[0]);

            const btn = document.getElementById('btnGuardarMedioInst');
            if (btn) btn.disabled = true;
            try {
                const res = await fetch(`${this.getBaseUrl()}/institucional/perfil-institucional/medios/guardar`, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this._csrfToken(),
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    credentials: 'same-origin',
                    body: fd
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok || !data.success) {
                    return this.mostrarNotificacion(data.message || 'No se pudo guardar la imagen institucional.', 'error');
                }
                this.renderizarMediosInstitucionalesBD(data.medios_institucionales || []);
                this.cerrarModalMedioInstitucional();
                this.mostrarNotificacion(data.message || 'Imagen institucional guardada.', 'success');
            } finally {
                if (btn) btn.disabled = false;
            }
        },

        async eliminarMedioInstitucionalBD(idMedio, etiqueta) {
            const confirmar = typeof window.appConfirm === 'function'
                ? await window.appConfirm(`¿Deseas retirar "${etiqueta}" de las imágenes activas del evento en curso?`, 'Retirar Imagen Institucional')
                : window.confirm(`¿Retirar "${etiqueta}" del catálogo activo?`);
            if (!confirmar) return;

            const res = await fetch(`${this.getBaseUrl()}/institucional/perfil-institucional/medios/eliminar`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': this._csrfToken(),
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin',
                body: JSON.stringify({ id_medio: idMedio })
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok || !data.success) {
                return this.mostrarNotificacion(data.message || 'No fue posible retirar la imagen.', 'error');
            }
            this.renderizarMediosInstitucionalesBD(data.medios_institucionales || []);
            this.mostrarNotificacion(data.message || 'Imagen retirada del catálogo activo.', 'success');
        },

        renderizarTelefonosBD(lista) {
            const box = document.getElementById('listaTelefonosBD');
            if (!box) return;
            box.textContent = '';
            if (!lista.length) {
                const p = document.createElement('p');
                p.className = 'text-[11px] italic text-slate-400';
                p.textContent = 'Sin teléfonos registrados.';
                box.appendChild(p);
                return;
            }
            lista.forEach((t) => {
                const row = document.createElement('div');
                row.className = 'flex items-center justify-between gap-2 px-3 py-2 rounded-lg bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700';

                const info = document.createElement('div');
                const badge = document.createElement('span');
                badge.className = 'text-[10px] font-black uppercase text-teal-700 dark:text-amber-300 mr-1.5';
                badge.textContent = t.tipo_telefono || t.codigo_tipo_telefono || 'TEL';
                const num = document.createElement('span');
                num.className = 'font-mono font-bold text-slate-800 dark:text-slate-100';
                num.textContent = `${t.numero || ''}${t.extension ? ' Ext. ' + t.extension : ''}`;
                info.append(badge, num);

                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'text-[11px] font-bold text-rose-600 dark:text-rose-300 hover:underline cursor-pointer';
                btn.textContent = 'Retirar';
                btn.addEventListener('click', () => {
                    this.eliminarTelefonoInstitucionalBD(t.codigo_tipo_telefono, t.numero);
                });

                row.append(info, btn);
                box.appendChild(row);
            });
        },

        renderizarRedesBD(lista) {
            const box = document.getElementById('listaRedesBD');
            if (!box) return;
            box.textContent = '';
            if (!lista.length) {
                const p = document.createElement('p');
                p.className = 'text-[11px] italic text-slate-400';
                p.textContent = 'Sin redes sociales activas.';
                box.appendChild(p);
                return;
            }
            lista.forEach((r) => {
                const row = document.createElement('div');
                row.className = 'flex items-center justify-between gap-2 px-3 py-2 rounded-lg bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700';

                const info = document.createElement('div');
                info.className = 'min-w-0';
                const badge = document.createElement('span');
                badge.className = 'text-[10px] font-black uppercase text-teal-700 dark:text-amber-300 mr-1.5';
                badge.textContent = r.nombre_red || r.codigo_red_social || 'RED';
                const link = document.createElement('a');
                link.href = r.url_perfil || '#';
                link.target = '_blank';
                link.rel = 'noopener noreferrer';
                link.className = 'text-[11px] font-mono text-indigo-600 dark:text-indigo-300 hover:underline truncate inline-block max-w-[230px] align-bottom';
                link.textContent = r.url_perfil || '';
                info.append(badge, link);

                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'text-[11px] font-bold text-rose-600 dark:text-rose-300 hover:underline shrink-0 cursor-pointer';
                btn.textContent = 'Retirar';
                btn.addEventListener('click', () => {
                    this.eliminarRedSocialInstitucionalBD(r.codigo_red_social);
                });

                row.append(info, btn);
                box.appendChild(row);
            });
        },

        renderizarHistorialDirectoresBD(lista) {
            const box = document.getElementById('tablaHistorialDirectoresBD');
            if (!box) return;
            box.textContent = '';
            if (!lista.length) {
                const p = document.createElement('p');
                p.className = 'p-6 text-center text-xs italic text-slate-400';
                p.textContent = 'Aún no hay directores registrados en el historial oficial del plantel.';
                box.appendChild(p);
                return;
            }

            const appEl = document.getElementById('perfilInstitucionalApp');
            const esSuperAdmin = appEl?.dataset.esSuperAdmin === '1';

            const wrap = document.createElement('div');
            wrap.className = 'overflow-x-auto bg-white dark:bg-slate-800';
            const table = document.createElement('table');
            table.className = 'w-full text-left text-[11px]';

            const thead = document.createElement('thead');
            thead.className = 'bg-slate-100 dark:bg-slate-900 font-black uppercase text-[10px] text-slate-700 dark:text-slate-200 border-b border-slate-200 dark:border-slate-700';
            const hRow = document.createElement('tr');
            ['Director', 'Cargo / Oficio', 'Periodo', 'Firma', 'Estado', ...(esSuperAdmin ? ['Acciones'] : [])].forEach((titulo) => {
                const th = document.createElement('th');
                th.className = 'p-3';
                th.textContent = titulo;
                hRow.appendChild(th);
            });
            thead.appendChild(hRow);

            const tbody = document.createElement('tbody');
            tbody.id = 'tbodyDirectoresItnnGrid';
            tbody.dataset.riAutolist = 'gridDirectoresItnn';
            tbody.className = 'divide-y divide-slate-200 dark:divide-slate-700';

            lista.forEach((d) => {
                const tr = document.createElement('tr');
                tr.dataset.riItem = '1';
                const vigente = d.vigente === 'S' || Number(d.vigente) === 1;
                if (vigente) tr.className = 'bg-emerald-50/35 dark:bg-emerald-950/15';

                // 1. Director (Avatar + Nombre completo)
                const tdTit = document.createElement('td');
                tdTit.className = 'p-3';
                const flexTit = document.createElement('div');
                flexTit.className = 'flex items-center gap-2.5';

                const avatar = document.createElement('div');
                avatar.className = 'w-9 h-9 rounded-full bg-teal-700 text-white font-black text-[11px] flex items-center justify-center overflow-hidden shrink-0 border border-slate-200 dark:border-slate-700';
                const nombreDir = d.nombre_director || d.nombre_completo || d.nombre || 'Director ITNN';
                const iniciales = nombreDir.split(/\s+/).filter(Boolean).slice(0, 2).map(s => s[0]).join('').toUpperCase() || 'DI';
                if (d.foto_url) {
                    const imgAv = document.createElement('img');
                    imgAv.src = d.foto_url;
                    imgAv.alt = nombreDir;
                    imgAv.className = 'w-full h-full object-cover';
                    imgAv.addEventListener('error', () => {
                        avatar.textContent = iniciales;
                    });
                    avatar.appendChild(imgAv);
                } else {
                    avatar.textContent = iniciales;
                }

                const divNom = document.createElement('div');
                divNom.className = 'font-bold text-slate-800 dark:text-slate-100';
                divNom.textContent = nombreDir;
                flexTit.append(avatar, divNom);
                tdTit.appendChild(flexTit);

                // 2. Cargo / Oficio
                const tdCargo = document.createElement('td');
                tdCargo.className = 'p-3';
                const divCar = document.createElement('div');
                divCar.className = 'font-semibold text-slate-700 dark:text-slate-200';
                divCar.textContent = d.cargo_director || '';
                const divOf = document.createElement('div');
                divOf.className = 'text-[10px] text-slate-500';
                const oficio = d.oficio_designacion || d.documento_designacion || '';
                divOf.textContent = oficio ? `Oficio: ${oficio}` : 'Correo institucional: ' + (d.correo_institucional || 'direccion@nortenayarit.tecnm.mx');
                tdCargo.append(divCar, divOf);

                // 3. Periodo
                const tdVig = document.createElement('td');
                tdVig.className = 'p-3 font-mono whitespace-nowrap';
                tdVig.textContent = `${d.fecha_inicio || '—'} → ${d.fecha_fin || 'Vigente'}`;

                // 4. Firma (Vista previa limpia + Estado visual: Cargada / Sin firma)
                const tdFirma = document.createElement('td');
                tdFirma.className = 'p-3';
                const firmaWrap = document.createElement('div');
                firmaWrap.className = 'flex items-center gap-2';

                const badgeFirma = document.createElement('span');
                const setBadgeSinFirma = () => {
                    badgeFirma.className = 'inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400';
                    badgeFirma.textContent = 'Sin firma';
                };

                if (d.firma_url) {
                    const imgF = document.createElement('img');
                    imgF.src = d.firma_url;
                    imgF.alt = 'Firma oficial';
                    imgF.className = 'h-7 max-w-[110px] object-contain bg-white rounded border border-slate-200 px-1.5';
                    imgF.addEventListener('error', () => {
                        imgF.remove();
                        setBadgeSinFirma();
                    });
                    badgeFirma.className = 'inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800';
                    badgeFirma.textContent = 'Cargada';
                    firmaWrap.append(imgF, badgeFirma);
                } else {
                    setBadgeSinFirma();
                    firmaWrap.appendChild(badgeFirma);
                }
                tdFirma.appendChild(firmaWrap);

                // 5. Estado
                const tdEst = document.createElement('td');
                tdEst.className = 'p-3';
                const badge = document.createElement('span');
                badge.className = vigente
                    ? 'px-2.5 py-0.5 rounded-full text-[10px] font-black bg-emerald-100 dark:bg-emerald-950/60 text-emerald-800 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800'
                    : 'px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-300';
                badge.textContent = vigente ? 'ACTIVO' : 'HISTÓRICO';
                tdEst.appendChild(badge);

                tr.append(tdTit, tdCargo, tdVig, tdFirma, tdEst);

                if (esSuperAdmin) {
                    const tdAcc = document.createElement('td');
                    tdAcc.className = 'p-3';
                    const btnEd = document.createElement('button');
                    btnEd.type = 'button';
                    btnEd.className = 'px-2.5 py-1 rounded-lg border border-indigo-300 dark:border-indigo-700 text-indigo-700 dark:text-indigo-300 text-[10px] font-bold hover:bg-indigo-50 dark:hover:bg-indigo-950/40 cursor-pointer';
                    btnEd.textContent = 'Editar';
                    btnEd.addEventListener('click', () => this.abrirModalEditarDirectorHistorico(d));
                    tdAcc.appendChild(btnEd);
                    tr.appendChild(tdAcc);
                }

                tbody.appendChild(tr);
            });

            table.append(thead, tbody);
            wrap.appendChild(table);
            box.appendChild(wrap);

            if (window.RetoIguana?.RiDataGrid) {
                new window.RetoIguana.RiDataGrid({
                    gridId: 'gridDirectoresItnn',
                    tbody: tbody,
                    perPage: 10
                });
            }
        },

        actualizarBannerDirectorActivo(perfil, listaDirectores = []) {
            const activo = (Array.isArray(listaDirectores) ? listaDirectores : []).find(
                (d) => d.vigente === 'S' || Number(d.vigente) === 1
            );
            if (!activo) return;

            const nom = activo.nombre_director || perfil?.director_nombre || 'Dirección General ITNN';
            const cargo = activo.cargo_director || 'Director del Instituto Tecnológico del Norte de Nayarit';
            const correo = perfil?.director_correo || activo.correo_institucional || this.estado.correoDirectorPermanente || 'direccion@nortenayarit.tecnm.mx';

            const dn = document.getElementById('director_nombre');
            const dc = document.getElementById('director_cargo');
            const de = document.getElementById('director_correo');
            if (dn) dn.value = nom;
            if (dc) dc.value = cargo;
            if (de) de.value = correo;
        },

        abrirModalNuevoDirectorItnn() {
            const modal = document.getElementById('modalNuevoDirectorItnn');
            if (!modal) return;
            document.getElementById('formNuevoDirectorItnn')?.reset();
            const correoEl = document.getElementById('histDirCorreo');
            if (correoEl) correoEl.value = this.estado.correoDirectorPermanente || 'direccion@nortenayarit.tecnm.mx';
            const cargoEl = document.getElementById('histDirCargo');
            if (cargoEl) cargoEl.value = 'Director del Instituto Tecnológico del Norte de Nayarit';
            document.getElementById('previewHistDirFoto')?.classList.add('hidden');
            document.getElementById('iconHistDirFoto')?.classList.remove('hidden');
            document.getElementById('previewHistDirFirma')?.classList.add('hidden');
            document.getElementById('placeholderHistDirFirma')?.classList.remove('hidden');
            window.SepomexUnificado?.initTodo?.();
            window.SepomexUnificado?.limpiar?.('nuevo_dir_itnn');
            this.cambiarTabNuevoDirectorItnn('personales');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        },

        cerrarModalNuevoDirectorItnn() {
            const modal = document.getElementById('modalNuevoDirectorItnn');
            if (modal) {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }
        },

        cambiarTabNuevoDirectorItnn(tab) {
            const tabNorm = ['personales', 'domicilio', 'firma'].includes(tab) ? tab : 'personales';
            this.estado.nuevoDirTabActual = tabNorm;
            document.getElementById('nuevoDirPanelPersonales')?.classList.toggle('hidden', tabNorm !== 'personales');
            document.getElementById('nuevoDirPanelDomicilio')?.classList.toggle('hidden', tabNorm !== 'domicilio');
            document.getElementById('nuevoDirPanelFirma')?.classList.toggle('hidden', tabNorm !== 'firma');
            document.getElementById('btnNuevoDirPrev')?.classList.toggle('hidden', tabNorm === 'personales');
            document.getElementById('btnNuevoDirNext')?.classList.toggle('hidden', tabNorm === 'firma');
            document.querySelectorAll('.nuevo-dir-tab-btn').forEach((b) => {
                const act = b.dataset.nuevoDirTab === tabNorm;
                b.setAttribute('aria-selected', act ? 'true' : 'false');
                b.className = 'nuevo-dir-tab-btn bs-tab whitespace-nowrap ' + (act ? 'bs-tab-active' : 'bs-tab-inactive');
            });
        },

        previsualizarFotoNuevoDir(input) {
            this.previsualizarArchivoDirector(input, 'previewHistDirFoto', 'iconHistDirFoto');
        },

        previsualizarFirmaNuevoDir(input) {
            this.previsualizarArchivoDirector(input, 'previewHistDirFirma', 'placeholderHistDirFirma');
        },

        async agregarTelefonoInstitucionalBD() {
            const payload = {
                codigo_tipo_telefono: document.getElementById('nuevoTelTipo')?.value || '',
                numero: document.getElementById('nuevoTelNumero')?.value?.trim() || '',
                extension: document.getElementById('nuevoTelExt')?.value?.trim() || ''
            };
            const res = await fetch(`${this.getBaseUrl()}/institucional/perfil/telefonos`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': this._csrfToken(),
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin',
                body: JSON.stringify(payload)
            });
            const data = await res.json();
            if (!res.ok || !data.success) {
                return this.mostrarNotificacion(data.message || 'No se pudo agregar el teléfono.', 'error');
            }
            const numEl = document.getElementById('nuevoTelNumero');
            const extEl = document.getElementById('nuevoTelExt');
            if (numEl) numEl.value = '';
            if (extEl) extEl.value = '';
            this.renderizarTelefonosBD(data.telefonos || []);
            this.mostrarNotificacion(data.message, 'success');
        },

        async eliminarTelefonoInstitucionalBD(codigoTipo, numero) {
            const res = await fetch(`${this.getBaseUrl()}/institucional/perfil/telefonos/eliminar`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': this._csrfToken(),
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin',
                body: JSON.stringify({ codigo_tipo_telefono: codigoTipo, numero })
            });
            const data = await res.json();
            if (res.ok && data.success) {
                this.renderizarTelefonosBD(data.telefonos || []);
                this.mostrarNotificacion(data.message, 'success');
            }
        },

        async guardarRedSocialInstitucionalBD() {
            const payload = {
                codigo_red_social: document.getElementById('nuevaRedCodigo')?.value || '',
                url_perfil: document.getElementById('nuevaRedUrl')?.value?.trim() || ''
            };
            const res = await fetch(`${this.getBaseUrl()}/institucional/perfil/redes`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': this._csrfToken(),
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin',
                body: JSON.stringify(payload)
            });
            const data = await res.json();
            if (!res.ok || !data.success) {
                return this.mostrarNotificacion(data.message || 'No se pudo guardar la red social.', 'error');
            }
            const urlEl = document.getElementById('nuevaRedUrl');
            if (urlEl) urlEl.value = '';
            this.renderizarRedesBD(data.redes || []);
            this.mostrarNotificacion(data.message, 'success');
        },

        async eliminarRedSocialInstitucionalBD(codigoRed) {
            const res = await fetch(`${this.getBaseUrl()}/institucional/perfil/redes/eliminar`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': this._csrfToken(),
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin',
                body: JSON.stringify({ codigo_red_social: codigoRed })
            });
            const data = await res.json();
            if (res.ok && data.success) {
                this.renderizarRedesBD(data.redes || []);
                this.mostrarNotificacion(data.message, 'success');
            }
        },

        // =========================================================================
        // SPEC-018 (#2): DIRECTORIO UNIFICADO DE MEDIOS DE CONTACTO CON HEROICONS
        // =========================================================================
        crearHeroiconContacto(nombreIcono) {
            const paths = {
                'globe-alt': 'M12 21a9.004 9.004 0 0 0 8.716-6.747M12 21a9.004 9.004 0 0 1-8.716-6.747M12 21c2.485 0 4.5-4.03 4.5-9S14.485 3 12 3m0 18c-2.485 0-4.5-4.03-4.5-9S9.515 3 12 3m0 0a8.997 8.997 0 0 1 7.843 4.582M12 3a8.997 8.997 0 0 0-7.843 4.582m15.686 0A11.953 11.953 0 0 1 12 10.5c-2.998 0-5.74-1.1-7.843-2.918m15.686 0A8.959 8.959 0 0 1 21 12c0 .778-.099 1.533-.284 2.253m0 0A17.919 17.919 0 0 1 12 16.5a17.92 17.92 0 0 1-8.716-2.247m0 0A9 9 0 0 1 3 12c0-1.605.42-3.113 1.157-4.418',
                'envelope': 'M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75',
                'phone': 'M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 0 0 2.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 0 1-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 0 0-1.091-.852H4.5A2.25 2.25 0 0 0 2.25 4.5v2.25Z',
                'chat-bubble-left-right': 'M20.25 8.511c.884.284 1.5 1.128 1.5 2.097v4.286c0 1.136-.847 2.1-1.98 2.193-.34.027-.68.052-1.02.072v3.091l-3-3c-1.354 0-2.694-.055-4.02-.163a2.115 2.115 0 0 1-.825-.242m9.345-8.334a2.126 2.126 0 0 0-.476-.095 48.64 48.64 0 0 0-8.048 0c-1.131.094-1.976 1.057-1.976 2.192v4.286c0 .837.46 1.58 1.155 1.951m9.345-8.334V6.637c0-1.621-1.152-3.026-2.76-3.235A48.455 48.455 0 0 0 11.25 3c-2.115 0-4.198.137-6.24.402-1.608.209-2.76 1.614-2.76 3.235v6.226c0 1.621 1.152 3.026 2.76 3.235.577.075 1.157.14 1.74.194V21l4.155-4.155',
                'share': 'M7.217 10.907a2.25 2.25 0 1 0 0 2.186m0-2.186c.18.324.283.696.283 1.093s-.103.77-.283 1.093m0-2.186 9.566-5.314m-9.566 7.5 9.566 5.314m0 0a2.25 2.25 0 1 0 3.935 2.186 2.25 2.25 0 0 0-3.935-2.186Zm0-12.814a2.25 2.25 0 1 0 3.933-2.185 2.25 2.25 0 0 0-3.933 2.185Z',
                'camera': 'M6.827 6.175A2.31 2.31 0 0 1 5.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 0 0-1.134-.175 2.31 2.31 0 0 1-1.64-1.055l-.822-1.316a2.192 2.192 0 0 0-1.736-1.039 48.774 48.774 0 0 0-5.232 0 2.192 2.192 0 0 0-1.736 1.039l-.821 1.316Z',
                'play-circle': 'M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9.75-3.375 5.25 3.375-5.25 3.375v-6.75Z',
                'at-symbol': 'M16.5 12a4.5 4.5 0 1 1-9 0 4.5 4.5 0 0 1 9 0Zm0 0c0 1.657 1.007 3 2.25 3S21 13.657 21 12a9 9 0 1 0-2.636 6.364M16.5 12V8.25',
                'musical-note': 'M9 9l10.5-3m0 6.553v3.75a2.25 2.25 0 0 1-1.632 2.163l-1.32.377a1.803 1.803 0 1 1-.99-3.467l2.31-.66a2.25 2.25 0 0 0 1.632-2.163Zm0 0V2.25L9 5.25v10.303m0 0v3.75a2.25 2.25 0 0 1-1.632 2.163l-1.32.377a1.803 1.803 0 0 1-.99-3.467l2.31-.66A2.25 2.25 0 0 0 9 15.553Z',
                'briefcase': 'M20.25 14.15v4.25c0 1.094-.787 2.036-1.872 2.18-2.087.277-4.216.42-6.378.42s-4.291-.143-6.378-.42c-1.085-.144-1.872-1.086-1.872-2.18v-4.25m16.5 0a2.18 2.18 0 0 0 .75-1.661V8.706c0-1.081-.768-2.015-1.837-2.175a48.114 48.114 0 0 0-3.413-.387m4.5 8.006c-.194.165-.42.295-.673.38A23.978 23.978 0 0 1 12 15.75c-2.648 0-5.195-.429-7.577-1.22a2.016 2.016 0 0 1-.673-.38m0 0A2.18 2.18 0 0 1 3 12.489V8.706c0-1.081.768-2.015 1.837-2.175a48.111 48.111 0 0 1 3.413-.387m7.5 0V5.25A2.25 2.25 0 0 0 13.5 3h-3a2.25 2.25 0 0 0-2.25 2.25v.894m7.5 0a48.667 48.667 0 0 0-7.5 0',
                'code-bracket': 'M17.25 6.75 22.5 12l-5.25 5.25m-10.5 0L1.5 12l5.25-5.25m7.5-3-4.5 16.5',
                'pencil-square': 'm16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10',
                'trash': 'm14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0',
                'plus': 'M12 4.5v15m7.5-7.5h-15',
                'check': 'm4.5 12.75 6 6 9-13.5'
            };
            const ns = 'http://www.w3.org/2000/svg';
            const svg = document.createElementNS(ns, 'svg');
            svg.setAttribute('viewBox', '0 0 24 24');
            svg.setAttribute('fill', 'none');
            svg.setAttribute('stroke', 'currentColor');
            svg.setAttribute('stroke-width', '1.8');
            svg.setAttribute('class', 'w-4 h-4 shrink-0 text-teal-600 dark:text-[#ffcd65]');
            const path = document.createElementNS(ns, 'path');
            path.setAttribute('stroke-linecap', 'round');
            path.setAttribute('stroke-linejoin', 'round');
            path.setAttribute('d', paths[nombreIcono] || paths['globe-alt']);
            svg.appendChild(path);
            return svg;
        },

        poblarSelectorTiposContacto(catalogo) {
            const sel = document.getElementById('nuevoMedioContactoTipo');
            if (!sel) return;
            sel.textContent = '';
            catalogo.forEach((t) => {
                const opt = document.createElement('option');
                opt.value = t.codigo_tipo_contacto || '';
                opt.textContent = t.nombre || t.codigo_tipo_contacto || '';
                sel.appendChild(opt);
            });
            if (!sel.dataset.boundTipoContacto) {
                sel.dataset.boundTipoContacto = '1';
                sel.addEventListener('change', () => this.actualizarValidacionTipoContacto());
            }
            this.actualizarValidacionTipoContacto();
        },

        actualizarValidacionTipoContacto() {
            const sel = document.getElementById('nuevoMedioContactoTipo');
            const inp = document.getElementById('nuevoMedioContactoValor');
            const hint = document.getElementById('hintValidacionMedioContacto');
            const wrapExt = document.getElementById('wrapMedioContactoExt');
            if (!sel || !inp) return;

            const tipo = (this.estado.catalogoTiposContacto || []).find((t) => t.codigo_tipo_contacto === sel.value);
            const val = (tipo?.tipo_validacion || 'URL').toUpperCase();
            inp.placeholder = tipo?.placeholder || 'https://...';

            if (val === 'EMAIL') {
                inp.type = 'email';
                if (hint) hint.textContent = 'Validación activa: correo electrónico RFC válido (ej. contacto@nortenayarit.tecnm.mx).';
            } else if (val === 'TELEFONO' || val === 'WHATSAPP') {
                inp.type = 'tel';
                if (hint) hint.textContent = 'Validación activa: número telefónico/WhatsApp de 7 a 15 dígitos (ej. 3192330440).';
            } else if (val === 'RED_SOCIAL') {
                inp.type = 'url';
                if (hint) hint.textContent = `Validación activa: URL oficial de ${tipo?.nombre || 'red social'} iniciando con https://.`;
            } else {
                inp.type = 'url';
                if (hint) hint.textContent = 'Validación activa: URL completa iniciando con https:// o http://.';
            }

            if (wrapExt) {
                wrapExt.classList.toggle('hidden', val !== 'TELEFONO');
            }
        },

        renderizarMediosContactoBD(lista) {
            const tbody = document.getElementById('tbodyMediosContactoBD');
            if (!tbody) return;
            tbody.textContent = '';

            const contador = document.getElementById('contadorMediosContacto');
            if (contador) contador.textContent = `${lista.length} canal(es) activos`;

            // Sincronizar campos ocultos de compatibilidad (sitio_web, correo_institucional)
            const webPrin = lista.find((x) => x.codigo_tipo_contacto === 'PAGINA_WEB' && Number(x.es_principal) === 1) || lista.find((x) => x.codigo_tipo_contacto === 'PAGINA_WEB');
            const mailPrin = lista.find((x) => x.codigo_tipo_contacto === 'EMAIL' && Number(x.es_principal) === 1) || lista.find((x) => x.codigo_tipo_contacto === 'EMAIL');
            if (webPrin && document.getElementById('sitio_web')) document.getElementById('sitio_web').value = webPrin.valor || '';
            if (mailPrin && document.getElementById('correo_institucional')) document.getElementById('correo_institucional').value = mailPrin.valor || '';

            if (!lista.length) {
                const tr = document.createElement('tr');
                const td = document.createElement('td');
                td.colSpan = 5;
                td.className = 'py-6 text-center text-slate-400 italic text-xs';
                td.textContent = 'Sin medios de contacto registrados. Agrega página web, correo, teléfono o redes arriba.';
                tr.appendChild(td);
                tbody.appendChild(tr);
                return;
            }

            const appEl = document.getElementById('perfilInstitucionalApp');
            const soloLectura = appEl?.dataset.soloLectura === '1';

            lista.forEach((item) => {
                const tr = document.createElement('tr');
                tr.className = 'hover:bg-slate-50 dark:hover:bg-slate-800/40 transition';

                // Col 1: Heroicon + Nombre de tipo
                const tdTipo = document.createElement('td');
                tdTipo.className = 'py-2.5 px-3';
                const wrapTipo = document.createElement('div');
                wrapTipo.className = 'flex items-center gap-2 font-bold text-slate-800 dark:text-slate-100';
                wrapTipo.appendChild(this.crearHeroiconContacto(item.icono_heroicon || 'globe-alt'));
                const spTipo = document.createElement('span');
                spTipo.textContent = item.nombre_tipo_contacto || item.codigo_tipo_contacto;
                wrapTipo.appendChild(spTipo);
                tdTipo.appendChild(wrapTipo);

                // Col 2: Valor (enlace seguro según tipo)
                const tdVal = document.createElement('td');
                tdVal.className = 'py-2.5 px-3 font-mono text-[11.5px]';
                const tipoVal = String(item.tipo_validacion || '').toUpperCase();
                const valorTxt = String(item.valor || '');
                if ((tipoVal === 'URL' || tipoVal === 'RED_SOCIAL') && /^https?:\/\//i.test(valorTxt)) {
                    const a = document.createElement('a');
                    a.href = valorTxt;
                    a.target = '_blank';
                    a.rel = 'noopener noreferrer';
                    a.className = 'text-teal-700 dark:text-[#ffcd65] hover:underline break-all';
                    a.textContent = valorTxt;
                    tdVal.appendChild(a);
                } else if (tipoVal === 'EMAIL') {
                    const a = document.createElement('a');
                    a.href = `mailto:${valorTxt}`;
                    a.className = 'text-teal-700 dark:text-[#ffcd65] hover:underline';
                    a.textContent = valorTxt;
                    tdVal.appendChild(a);
                } else {
                    const sp = document.createElement('span');
                    sp.className = 'text-slate-700 dark:text-slate-200';
                    sp.textContent = valorTxt;
                    tdVal.appendChild(sp);
                }

                // Col 3: Etiqueta + Extensión
                const tdEtiq = document.createElement('td');
                tdEtiq.className = 'py-2.5 px-3 text-slate-600 dark:text-slate-300';
                const partes = [];
                if (item.etiqueta) partes.push(item.etiqueta);
                if (item.extension) partes.push(`Ext. ${item.extension}`);
                tdEtiq.textContent = partes.join(' · ') || '—';

                // Col 4: Principal
                const tdPrin = document.createElement('td');
                tdPrin.className = 'py-2.5 px-3 text-center';
                if (Number(item.es_principal) === 1) {
                    const badge = document.createElement('span');
                    badge.className = 'inline-block px-2 py-0.5 rounded-full text-[10px] font-black bg-teal-100 text-teal-800 dark:bg-teal-900/50 dark:text-teal-200';
                    badge.textContent = 'Principal';
                    tdPrin.appendChild(badge);
                } else {
                    tdPrin.textContent = 'Secundario';
                    tdPrin.className += ' text-slate-400 text-[10.5px]';
                }

                // Col 5: Acciones con iconografía Heroicon (sin textos repetitivos)
                const tdAcc = document.createElement('td');
                tdAcc.className = 'py-2.5 px-3 text-right whitespace-nowrap';
                if (!soloLectura) {
                    const wrapAcc = document.createElement('div');
                    wrapAcc.className = 'inline-flex items-center justify-end gap-1.5';

                    const btnEd = document.createElement('button');
                    btnEd.type = 'button';
                    btnEd.title = `Editar ${item.nombre_tipo_contacto || 'contacto'}`;
                    btnEd.setAttribute('aria-label', `Editar ${item.nombre_tipo_contacto || 'contacto'}`);
                    btnEd.className = 'inline-flex items-center justify-center w-8 h-8 rounded-lg border border-slate-300 dark:border-slate-600 text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700 transition cursor-pointer';
                    const icoEd = this.crearHeroiconContacto('pencil-square');
                    icoEd.setAttribute('class', 'w-4 h-4');
                    btnEd.appendChild(icoEd);
                    btnEd.addEventListener('click', () => this.editarMedioContactoBD(item));

                    const btnDel = document.createElement('button');
                    btnDel.type = 'button';
                    btnDel.title = `Eliminar ${item.nombre_tipo_contacto || 'contacto'}`;
                    btnDel.setAttribute('aria-label', `Eliminar ${item.nombre_tipo_contacto || 'contacto'}`);
                    btnDel.className = 'inline-flex items-center justify-center w-8 h-8 rounded-lg border border-red-200 dark:border-red-800 text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-950/40 transition cursor-pointer';
                    const icoDel = this.crearHeroiconContacto('trash');
                    icoDel.setAttribute('class', 'w-4 h-4');
                    btnDel.appendChild(icoDel);
                    btnDel.addEventListener('click', () => this.eliminarMedioContactoBD(item.id_medio_contacto, `${item.nombre_tipo_contacto}: ${item.valor}`));

                    wrapAcc.appendChild(btnEd);
                    wrapAcc.appendChild(btnDel);
                    tdAcc.appendChild(wrapAcc);
                }

                tr.appendChild(tdTipo);
                tr.appendChild(tdVal);
                tr.appendChild(tdEtiq);
                tr.appendChild(tdPrin);
                tr.appendChild(tdAcc);
                tbody.appendChild(tr);
            });
        },

        editarMedioContactoBD(item) {
            const idEl = document.getElementById('editMedioContactoId');
            const sel = document.getElementById('nuevoMedioContactoTipo');
            const val = document.getElementById('nuevoMedioContactoValor');
            const etiq = document.getElementById('nuevoMedioContactoEtiqueta');
            const ext = document.getElementById('nuevoMedioContactoExt');
            const prin = document.getElementById('nuevoMedioContactoPrincipal');
            const btnSave = document.getElementById('btnGuardarMedioContacto');
            const btnCan = document.getElementById('btnCancelarMedioContacto');

            if (idEl) idEl.value = item.id_medio_contacto || '';
            if (sel) sel.value = item.codigo_tipo_contacto || '';
            this.actualizarValidacionTipoContacto();
            if (val) val.value = item.valor || '';
            if (etiq) etiq.value = item.etiqueta || '';
            if (ext) ext.value = item.extension || '';
            if (prin) prin.checked = Number(item.es_principal) === 1;
            if (btnSave) {
                btnSave.textContent = '';
                btnSave.title = 'Actualizar medio de contacto';
                btnSave.setAttribute('aria-label', 'Actualizar medio de contacto');
                const ico = this.crearHeroiconContacto('check');
                ico.setAttribute('class', 'w-4 h-4');
                btnSave.appendChild(ico);
            }
            if (btnCan) btnCan.classList.remove('hidden');
            val?.focus();
        },

        cancelarEdicionMedioContacto() {
            const idEl = document.getElementById('editMedioContactoId');
            const val = document.getElementById('nuevoMedioContactoValor');
            const etiq = document.getElementById('nuevoMedioContactoEtiqueta');
            const ext = document.getElementById('nuevoMedioContactoExt');
            const prin = document.getElementById('nuevoMedioContactoPrincipal');
            const btnSave = document.getElementById('btnGuardarMedioContacto');
            const btnCan = document.getElementById('btnCancelarMedioContacto');

            if (idEl) idEl.value = '';
            if (val) val.value = '';
            if (etiq) etiq.value = '';
            if (ext) ext.value = '';
            if (prin) prin.checked = false;
            if (btnSave) {
                btnSave.textContent = '';
                btnSave.title = 'Guardar medio de contacto';
                btnSave.setAttribute('aria-label', 'Guardar medio de contacto');
                const ico = this.crearHeroiconContacto('plus');
                ico.setAttribute('class', 'w-4 h-4');
                btnSave.appendChild(ico);
            }
            if (btnCan) btnCan.classList.add('hidden');
        },

        async guardarMedioContactoBD() {
            const idMedio = (document.getElementById('editMedioContactoId')?.value || '').trim();
            const codigoTipo = (document.getElementById('nuevoMedioContactoTipo')?.value || '').trim();
            const valor = (document.getElementById('nuevoMedioContactoValor')?.value || '').trim();
            const etiqueta = (document.getElementById('nuevoMedioContactoEtiqueta')?.value || '').trim();
            const extension = (document.getElementById('nuevoMedioContactoExt')?.value || '').trim();
            const esPrincipal = !!document.getElementById('nuevoMedioContactoPrincipal')?.checked;

            if (!codigoTipo || !valor) {
                return this.mostrarNotificacion('Selecciona el tipo de contacto y captura su valor.', 'error');
            }

            const btn = document.getElementById('btnGuardarMedioContacto');
            if (btn) btn.disabled = true;
            try {
                const res = await fetch(`${this.getBaseUrl()}/institucional/perfil/medios-contacto/guardar`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this._csrfToken(),
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify({
                        id_medio_contacto: idMedio || null,
                        codigo_tipo_contacto: codigoTipo,
                        valor,
                        etiqueta: etiqueta || null,
                        extension: extension || null,
                        es_principal: esPrincipal
                    })
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok || !data.success) {
                    return this.mostrarNotificacion(data.message || 'Verifica el formato del medio de contacto.', 'error');
                }
                this.renderizarMediosContactoBD(data.medios_contacto || []);
                this.cancelarEdicionMedioContacto();
                this.mostrarNotificacion(data.message || 'Medio de contacto guardado.', 'success');
            } finally {
                if (btn) btn.disabled = false;
            }
        },

        async eliminarMedioContactoBD(idMedio, descripcion) {
            const confirmar = typeof window.appConfirm === 'function'
                ? await window.appConfirm(`¿Deseas retirar "${descripcion}" del directorio de contacto?`, 'Retirar Medio de Contacto')
                : window.confirm(`¿Retirar "${descripcion}"?`);
            if (!confirmar) return;

            const res = await fetch(`${this.getBaseUrl()}/institucional/perfil/medios-contacto/eliminar`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': this._csrfToken(),
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin',
                body: JSON.stringify({ id_medio_contacto: idMedio })
            });
            const data = await res.json().catch(() => ({}));
            if (res.ok && data.success) {
                this.renderizarMediosContactoBD(data.medios_contacto || []);
                this.mostrarNotificacion(data.message || 'Medio de contacto retirado.', 'success');
            } else {
                this.mostrarNotificacion(data.message || 'No se pudo retirar el medio de contacto.', 'error');
            }
        },

        async registrarRelevoDirectorItnn(event) {
            if (event) event.preventDefault();

            const curp = (document.getElementById('histDirCurp')?.value || '').trim().toUpperCase();
            const nombre = (document.getElementById('histDirNombre')?.value || '').trim();
            const paterno = (document.getElementById('histDirPaterno')?.value || '').trim();
            const fechaInicio = (document.getElementById('histDirFechaInicio')?.value || '').trim();

            if (!/^[A-Z]{4}[0-9]{6}[HM][A-Z]{5}[0-9A-Z][0-9]$/.test(curp) || !nombre || !paterno) {
                this.cambiarTabNuevoDirectorItnn('personales');
                return this.mostrarNotificacion('Completa CURP oficial (18 caracteres), Nombre(s) y Primer Apellido.', 'error');
            }
            if (!fechaInicio) {
                this.cambiarTabNuevoDirectorItnn('firma');
                return this.mostrarNotificacion('Indica la fecha de inicio de gestión.', 'error');
            }

            const firmaInput = document.getElementById('histDirFirma');
            if (!firmaInput?.files?.[0]) {
                this.cambiarTabNuevoDirectorItnn('firma');
                return this.mostrarNotificacion('Adjunta la firma autógrafa digital del nuevo director.', 'error');
            }

            const formData = new FormData();
            formData.append('curp_director', curp);
            formData.append('nombre', nombre);
            formData.append('primer_apellido', paterno);
            formData.append('segundo_apellido', (document.getElementById('histDirMaterno')?.value || '').trim());
            formData.append('codigo_genero', (document.getElementById('histDirGenero')?.value || '').trim());
            formData.append('fecha_nacimiento', (document.getElementById('histDirFechaNac')?.value || '').trim());
            formData.append('telefono_personal', (document.getElementById('histDirTelefonoPersonal')?.value || '').trim());
            formData.append('correo_personal', (document.getElementById('histDirCorreoPersonal')?.value || '').trim());
            formData.append('codigo_postal', (document.getElementById('histDirCodigoPostal')?.value || '').trim());
            formData.append('id_asentamiento', (document.getElementById('histDirIdAsentamiento')?.value || '').trim());
            formData.append('calle', (document.getElementById('histDirCalle')?.value || '').trim());
            formData.append('numero_exterior', (document.getElementById('histDirNumExt')?.value || '').trim());
            formData.append('numero_interior', (document.getElementById('histDirNumInt')?.value || '').trim());
            formData.append('cargo_director', 'Director del Instituto Tecnológico del Norte de Nayarit');
            formData.append('correo_director', (document.getElementById('histDirCorreo')?.value || this.estado.correoDirectorPermanente || 'direccion@nortenayarit.tecnm.mx').trim());
            formData.append('fecha_inicio', fechaInicio);
            formData.append('oficio', (document.getElementById('histDirOficio')?.value || '').trim());
            formData.append('firma_director', firmaInput.files[0]);

            const fotoInput = document.getElementById('histDirFoto');
            if (fotoInput?.files?.[0]) {
                formData.append('foto_director', fotoInput.files[0]);
            }

            const btn = document.getElementById('btnGuardarNuevoDirector');
            if (btn) btn.disabled = true;

            try {
                const res = await fetch(`${this.getBaseUrl()}/institucional/perfil/director-historico`, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this._csrfToken(),
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    credentials: 'same-origin',
                    body: formData
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok || !data.success) {
                    const detalle = data.errors ? Object.values(data.errors).flat().join(' ') : '';
                    return this.mostrarNotificacion((data.message || 'Error al registrar director') + (detalle ? ' ' + detalle : ''), 'error');
                }

                this.renderizarHistorialDirectoresBD(data.historial_directores || []);
                this.actualizarBannerDirectorActivo(data.perfil, data.historial_directores || []);
                this.cerrarModalNuevoDirectorItnn();
                this.mostrarNotificacion(data.message, 'success');
            } finally {
                if (btn) btn.disabled = false;
            }
        },

        cambiarTabEditarDirectorItnn(tab) {
            const tabNorm = ['personales', 'domicilio', 'firma'].includes(tab) ? tab : 'personales';
            this.estado.editDirTabActual = tabNorm;
            document.getElementById('editDirPanelPersonales')?.classList.toggle('hidden', tabNorm !== 'personales');
            document.getElementById('editDirPanelDomicilio')?.classList.toggle('hidden', tabNorm !== 'domicilio');
            document.getElementById('editDirPanelFirma')?.classList.toggle('hidden', tabNorm !== 'firma');
            document.getElementById('btnEditDirPrev')?.classList.toggle('hidden', tabNorm === 'personales');
            document.getElementById('btnEditDirNext')?.classList.toggle('hidden', tabNorm === 'firma');
            document.querySelectorAll('.edit-dir-tab-btn').forEach((b) => {
                const act = b.dataset.editDirTab === tabNorm;
                b.setAttribute('aria-selected', act ? 'true' : 'false');
                b.className = 'edit-dir-tab-btn bs-tab whitespace-nowrap ' + (act ? 'bs-tab-active' : 'bs-tab-inactive');
            });
        },

        abrirModalEditarDirectorHistorico(d) {
            const modal = document.getElementById('modalEditarDirectorHistorico');
            if (!modal) return;
            const setVal = (id, v) => { const el = document.getElementById(id); if (el) el.value = v || ''; };

            const partes = String(d.nombre_director || d.nombre_completo || '').trim().split(/\s+/).filter(Boolean);
            setVal('editHistDirCurp', d.curp_director);
            setVal('editHistDirFechaInicio', d.fecha_inicio);
            setVal('editHistDirNombrePila', d.nombre_pila || partes[0] || '');
            setVal('editHistDirPaterno', d.primer_apellido || partes[1] || '');
            setVal('editHistDirMaterno', d.segundo_apellido || partes.slice(2).join(' ') || '');
            setVal('editHistDirGenero', d.codigo_genero || '');
            setVal('editHistDirFechaNac', d.fecha_nacimiento || '');
            setVal('editHistDirTelefonoPersonal', d.telefono_personal || '');
            setVal('editHistDirCorreoPersonal', d.correo_personal || '');
            setVal('editHistDirCargo', 'Director del Instituto Tecnológico del Norte de Nayarit');
            setVal('editHistDirCorreo', d.correo_institucional);
            setVal('editHistDirCalle', d.calle || '');
            setVal('editHistDirNumExt', d.numero_exterior || '');
            setVal('editHistDirNumInt', d.numero_interior || '');
            setVal('editHistDirOficio', d.oficio_designacion || d.documento_designacion);
            setVal('editHistDirFechaFin', d.fecha_fin);
            setVal('editHistDirEstatus', d.cve_estatus_cargo || 'INACTIVO');

            const fotoInput = document.getElementById('editHistDirFoto');
            if (fotoInput) fotoInput.value = '';
            const firmaInput = document.getElementById('editHistDirFirma');
            if (firmaInput) firmaInput.value = '';

            const imgFoto = document.getElementById('previewEditDirFoto');
            const iconFoto = document.getElementById('iconEditDirFoto');
            if (imgFoto && iconFoto) {
                if (d.foto_url) {
                    imgFoto.src = d.foto_url;
                    imgFoto.classList.remove('hidden');
                    iconFoto.classList.add('hidden');
                } else {
                    imgFoto.classList.add('hidden');
                    iconFoto.classList.remove('hidden');
                }
            }

            const imgFirma = document.getElementById('previewEditDirFirma');
            const phFirma = document.getElementById('placeholderEditDirFirma');
            if (imgFirma && phFirma) {
                if (d.firma_url) {
                    imgFirma.src = d.firma_url;
                    imgFirma.classList.remove('hidden');
                    phFirma.classList.add('hidden');
                } else {
                    imgFirma.classList.add('hidden');
                    phFirma.classList.remove('hidden');
                }
            }

            window.SepomexUnificado?.initTodo?.();
            if (d.codigo_postal && d.id_asentamiento) {
                const resumen = [d.nombre_asentamiento, d.nombre_municipio, d.nombre_entidad, `CP ${d.codigo_postal}`].filter(Boolean).join(' · ');
                window.SepomexUnificado?.hidratar?.('edit_dir_itnn', {
                    codigo_postal: d.codigo_postal,
                    id_asentamiento: d.id_asentamiento,
                    resumen
                });
            } else {
                window.SepomexUnificado?.limpiar?.('edit_dir_itnn');
            }

            this.cambiarTabEditarDirectorItnn('personales');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        },

        cerrarModalEditarDirectorHistorico() {
            const modal = document.getElementById('modalEditarDirectorHistorico');
            if (modal) {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }
        },

        async guardarEdicionDirectorHistorico(event) {
            event.preventDefault();
            const nombrePila = (document.getElementById('editHistDirNombrePila')?.value || '').trim();
            const paterno = (document.getElementById('editHistDirPaterno')?.value || '').trim();
            const materno = (document.getElementById('editHistDirMaterno')?.value || '').trim();
            if (!nombrePila || !paterno) {
                this.cambiarTabEditarDirectorItnn('personales');
                return this.mostrarNotificacion('El nombre y primer apellido son obligatorios.', 'error');
            }

            const fd = new FormData();
            fd.append('curp_director', (document.getElementById('editHistDirCurp')?.value || '').trim());
            fd.append('fecha_inicio', (document.getElementById('editHistDirFechaInicio')?.value || '').trim());
            fd.append('nombre', nombrePila);
            fd.append('primer_apellido', paterno);
            fd.append('segundo_apellido', materno);
            fd.append('nombre_director', [nombrePila, paterno, materno].filter(Boolean).join(' '));
            fd.append('codigo_genero', (document.getElementById('editHistDirGenero')?.value || '').trim());
            fd.append('fecha_nacimiento', (document.getElementById('editHistDirFechaNac')?.value || '').trim());
            fd.append('telefono_personal', (document.getElementById('editHistDirTelefonoPersonal')?.value || '').trim());
            fd.append('correo_personal', (document.getElementById('editHistDirCorreoPersonal')?.value || '').trim());
            fd.append('codigo_postal', (document.getElementById('editHistDirCodigoPostal')?.value || '').trim());
            fd.append('id_asentamiento', (document.getElementById('editHistDirIdAsentamiento')?.value || '').trim());
            fd.append('calle', (document.getElementById('editHistDirCalle')?.value || '').trim());
            fd.append('numero_exterior', (document.getElementById('editHistDirNumExt')?.value || '').trim());
            fd.append('numero_interior', (document.getElementById('editHistDirNumInt')?.value || '').trim());
            fd.append('cargo_director', 'Director del Instituto Tecnológico del Norte de Nayarit');
            fd.append('correo_director', (document.getElementById('editHistDirCorreo')?.value || '').trim());
            fd.append('oficio', (document.getElementById('editHistDirOficio')?.value || '').trim());
            fd.append('fecha_fin', (document.getElementById('editHistDirFechaFin')?.value || '').trim());
            fd.append('cve_estatus_cargo', (document.getElementById('editHistDirEstatus')?.value || 'INACTIVO').trim());
            const fotoInput = document.getElementById('editHistDirFoto');
            if (fotoInput?.files?.[0]) fd.append('foto_director', fotoInput.files[0]);
            const fInput = document.getElementById('editHistDirFirma');
            if (fInput?.files?.[0]) fd.append('firma_director', fInput.files[0]);

            const btn = document.getElementById('btnGuardarEditDirector');
            if (btn) btn.disabled = true;

            try {
                const res = await fetch(`${this.getBaseUrl()}/institucional/perfil/director-historico/editar`, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this._csrfToken(),
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    credentials: 'same-origin',
                    body: fd
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok || !data.success) {
                    const detalle = data.errors ? Object.values(data.errors).flat().join(' ') : '';
                    return this.mostrarNotificacion((data.message || 'No se pudo actualizar el registro histórico.') + (detalle ? ' ' + detalle : ''), 'error');
                }
                this.renderizarHistorialDirectoresBD(data.historial_directores || []);
                this.actualizarBannerDirectorActivo(data.perfil, data.historial_directores || []);
                this.cerrarModalEditarDirectorHistorico();
                this.mostrarNotificacion(data.message, 'success');
            } finally {
                if (btn) btn.disabled = false;
            }
        }
    };

    // Publicar en espacio de nombres institucional
    window.RetoIguana.PerfilInstitucional = PerfilInstitucional;

    // Aliases globales en window para garantizar retrocompatibilidad total sin colapsos
    window.cambiarSeccionTab = PerfilInstitucional.cambiarSeccionTab.bind(PerfilInstitucional);
    window.previsualizarArchivo = PerfilInstitucional.previsualizarArchivo.bind(PerfilInstitucional);
    window.validarCampoEnVivo = PerfilInstitucional.validarCampoEnVivo.bind(PerfilInstitucional);
    window.validarUrlEnVivo = PerfilInstitucional.validarUrlEnVivo.bind(PerfilInstitucional);
    window.validarEmailEnVivo = PerfilInstitucional.validarEmailEnVivo.bind(PerfilInstitucional);
    window.validarTelefonoEnVivo = PerfilInstitucional.validarTelefonoEnVivo.bind(PerfilInstitucional);
    window.validarCodigoPostalEnVivo = PerfilInstitucional.validarCodigoPostalEnVivo.bind(PerfilInstitucional);

    window.mostrarNotificacion = PerfilInstitucional.mostrarNotificacion.bind(PerfilInstitucional);
    window.enviarFormularioPerfil = PerfilInstitucional.enviarFormularioPerfil.bind(PerfilInstitucional);

    window.syncColorInput = PerfilInstitucional.syncColorInput.bind(PerfilInstitucional);
    window.syncColorPicker = PerfilInstitucional.syncColorPicker.bind(PerfilInstitucional);
    window.actualizarPreviaPaleta = PerfilInstitucional.actualizarPreviaPaleta.bind(PerfilInstitucional);
    window.seleccionarPerfilColor = PerfilInstitucional.seleccionarPerfilColor.bind(PerfilInstitucional);
    window.nuevoPerfilColor = PerfilInstitucional.nuevoPerfilColor.bind(PerfilInstitucional);
    window.guardarPaletaConvocatoria = PerfilInstitucional.guardarPaletaConvocatoria.bind(PerfilInstitucional);

    window.cargarEntidadesIdentidadBD = PerfilInstitucional.cargarEntidadesIdentidadBD.bind(PerfilInstitucional);
    window.agregarTelefonoInstitucionalBD = PerfilInstitucional.agregarTelefonoInstitucionalBD.bind(PerfilInstitucional);
    window.eliminarTelefonoInstitucionalBD = PerfilInstitucional.eliminarTelefonoInstitucionalBD.bind(PerfilInstitucional);
    window.guardarRedSocialInstitucionalBD = PerfilInstitucional.guardarRedSocialInstitucionalBD.bind(PerfilInstitucional);
    window.eliminarRedSocialInstitucionalBD = PerfilInstitucional.eliminarRedSocialInstitucionalBD.bind(PerfilInstitucional);
    window.registrarRelevoDirectorItnn = PerfilInstitucional.registrarRelevoDirectorItnn.bind(PerfilInstitucional);
    window.abrirModalEditarDirectorHistorico = PerfilInstitucional.abrirModalEditarDirectorHistorico.bind(PerfilInstitucional);
    window.cerrarModalEditarDirectorHistorico = PerfilInstitucional.cerrarModalEditarDirectorHistorico.bind(PerfilInstitucional);
    window.guardarEdicionDirectorHistorico = PerfilInstitucional.guardarEdicionDirectorHistorico.bind(PerfilInstitucional);
    window.abrirModalMedioInstitucional = PerfilInstitucional.abrirModalMedioInstitucional.bind(PerfilInstitucional);
    window.cerrarModalMedioInstitucional = PerfilInstitucional.cerrarModalMedioInstitucional.bind(PerfilInstitucional);
    window.previsualizarMedioModal = PerfilInstitucional.previsualizarMedioModal.bind(PerfilInstitucional);
    window.guardarMedioInstitucionalBD = PerfilInstitucional.guardarMedioInstitucionalBD.bind(PerfilInstitucional);
    window.eliminarMedioInstitucionalBD = PerfilInstitucional.eliminarMedioInstitucionalBD.bind(PerfilInstitucional);
    window.abrirModalNuevoDirectorItnn = PerfilInstitucional.abrirModalNuevoDirectorItnn.bind(PerfilInstitucional);
    window.cerrarModalNuevoDirectorItnn = PerfilInstitucional.cerrarModalNuevoDirectorItnn.bind(PerfilInstitucional);
    window.cambiarTabNuevoDirectorItnn = PerfilInstitucional.cambiarTabNuevoDirectorItnn.bind(PerfilInstitucional);
    window.cambiarTabEditarDirectorItnn = PerfilInstitucional.cambiarTabEditarDirectorItnn.bind(PerfilInstitucional);
    window.previsualizarFotoNuevoDir = PerfilInstitucional.previsualizarFotoNuevoDir.bind(PerfilInstitucional);
    window.previsualizarFirmaNuevoDir = PerfilInstitucional.previsualizarFirmaNuevoDir.bind(PerfilInstitucional);

    const mountPerfil = () => {
        if (document.getElementById('perfilInstitucionalApp')) {
            PerfilInstitucional.inicializar();
        }
    };

    if (window.RetoIguana?.DashboardShell?.registrarModulo) {
        window.RetoIguana.DashboardShell.registrarModulo('perfil-institucional', { mount: mountPerfil });
        window.RetoIguana.DashboardShell.registrarModulo('perfil', { mount: mountPerfil });
    }

    // Auto-inicialización inmediata si el elemento contenedor ya está montado
    if (document.readyState === 'complete' || document.readyState === 'interactive') {
        setTimeout(mountPerfil, 50);
    } else {
        document.addEventListener('DOMContentLoaded', mountPerfil);
    }

})(window, document);
