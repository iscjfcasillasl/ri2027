/**
 * @fileoverview Módulo Desacoplado de Gestión Integral de Personal del Plantel (Req #10 · PLA-152)
 */
(function (window, document) {
    'use strict';

    window.RetoIguana = window.RetoIguana || {};

    const ROLES_PERMITIDOS_PLANTEL = new Set(['COORD_EMS', 'DOC_EVAL', 'DOC_EMS', 'DOC_ORIENT', 'DOC_ASESOR']);
    const ROLES_CON_EJES_ACADEMICOS = new Set(['DOC_EVAL', 'DOC_EMS']);

    let rootEl = null;

    function shell() {
        return window.RetoIguana?.DashboardShell;
    }

    function notificar(mensaje, tipo = 'info', titulo = 'Personal del Plantel') {
        if (shell()?.appAlert) return shell().appAlert(mensaje, tipo, titulo);
        if (typeof window.appAlert === 'function') return window.appAlert(mensaje, tipo, titulo);
        console.warn('[RetoIguana/DocentesPlantel]', mensaje);
        return Promise.resolve();
    }

    function confirmar(mensaje, titulo = 'Confirmación de Plantel') {
        if (shell()?.appConfirm) return shell().appConfirm(mensaje, titulo);
        if (typeof window.appConfirm === 'function') return window.appConfirm(mensaje, titulo);
        return Promise.resolve(false);
    }

    function canonicalizarRolPlantel(codigo) {
        const c = String(codigo || '').toUpperCase().trim();
        if (c === 'COORD' || c === 'COORD_PLANT' || c === 'COORDINADOR') return 'COORD_EMS';
        if (c === 'DIR_PLANT' || c === 'DIRECTOR_EMS') return 'DIR_EMS';
        if (c === 'ORIENTADOR') return 'DOC_ORIENT';
        if (c === 'EVALUADOR' || c === 'DOCENTE_EVALUADOR') return 'DOC_EVAL';
        if (c === 'DOCENTE') return 'DOC_EMS';
        if (c === 'ASESOR') return 'DOC_ASESOR';
        return c;
    }

    const DocentesPlantel = {
        tabActual: 1,

        inicializar() {
            rootEl = document.getElementById('moduloDocentesPlantel');
            if (!rootEl) return;

            if (rootEl.dataset.riDocentesBound !== '1') {
                rootEl.dataset.riDocentesBound = '1';
                rootEl.addEventListener('click', (e) => this.onClickDelegado(e));
                rootEl.addEventListener('change', (e) => {
                    if (e.target && e.target.matches('input[name="pers_roles[]"]')) {
                        this.actualizarEstadoSeccionEjes();
                    }
                });
            }

            document.getElementById('pers_curp')?.addEventListener('input', (e) => this.procesarCurp(e.target.value));
            document.getElementById('formGestionPersonalPlantel')?.addEventListener('submit', (e) => this.guardarGestionPersonal(e));

            if (window.RetoIguana?.SepomexUnificado?.init) {
                window.RetoIguana.SepomexUnificado.init(rootEl);
            }
        },

        onClickDelegado(e) {
            const target = e.target.closest('[data-accion]');
            if (!target || !rootEl?.contains(target)) return;
            const accion = target.dataset.accion;

            if (accion === 'abrir-registro-docente') return this.abrirModalCrear();
            if (accion === 'editar-personal') return this.abrirModalEditar(target.dataset, 1);
            if (accion === 'roles-personal') return this.abrirModalEditar(target.dataset, 3);
            if (accion === 'estado-personal') return this.alternarEstadoPersonal(target.dataset);
            if (accion === 'cerrar-modal') {
                const modalId = target.dataset.modal;
                if (modalId) document.getElementById(modalId)?.classList.add('hidden');
                return;
            }
            if (accion === 'tab-personal') {
                return this.cambiarTab(Number(target.dataset.tab || 1));
            }
            if (accion === 'pers-nav') {
                const dir = Number(target.dataset.dir || 1);
                return this.cambiarTab(Math.min(3, Math.max(1, this.tabActual + dir)));
            }
        },

        cambiarTab(tab) {
            const destino = [1, 2, 3].includes(Number(tab)) ? Number(tab) : 1;
            const modo = document.getElementById('pers_modo')?.value || 'crear';

            if (destino > this.tabActual && modo === 'crear') {
                if (this.tabActual === 1 && !this.validarTab1(false)) return;
            }

            this.tabActual = destino;

            document.querySelectorAll('#modalGestionPersonalPlantel .pers-tab-panel').forEach((panel, idx) => {
                panel.classList.toggle('hidden', idx + 1 !== destino);
            });

            document.querySelectorAll('#modalGestionPersonalPlantel .pers-tab-btn').forEach((btn) => {
                const activo = Number(btn.dataset.tab || 1) === destino;
                btn.className = `pers-tab-btn bs-tab ${activo ? 'bs-tab-active' : 'bs-tab-inactive'} whitespace-nowrap cursor-pointer`;
                btn.setAttribute('aria-selected', activo ? 'true' : 'false');
            });

            document.getElementById('btnPersAnterior')?.classList.toggle('hidden', destino === 1);
            document.getElementById('btnPersSiguiente')?.classList.toggle('hidden', destino === 3);
        },

        abrirModalCrear() {
            const modal = document.getElementById('modalGestionPersonalPlantel');
            if (!modal) return;

            const setVal = (id, val) => {
                const el = document.getElementById(id);
                if (el) el.value = val;
            };

            setVal('pers_modo', 'crear');
            setVal('pers_curp', '');
            setVal('pers_genero', 'M');
            setVal('pers_fecha_nacimiento', '');
            setVal('pers_nombre', '');
            setVal('pers_primer_apellido', '');
            setVal('pers_segundo_apellido', '');
            setVal('pers_correo', '');
            setVal('pers_telefono', '');
            setVal('pers_especialidad', '');
            setVal('pers_cedula', '');
            setVal('pers_calle', '');
            setVal('pers_numero_exterior', '');
            setVal('pers_numero_interior', '');
            const pwdEl = document.getElementById('pers_password');
            if (pwdEl) pwdEl.value = '';

            const curpEl = document.getElementById('pers_curp');
            if (curpEl) {
                curpEl.readOnly = false;
                curpEl.classList.remove('opacity-75', 'cursor-not-allowed');
            }
            document.getElementById('pers_bloque_password')?.classList.add('hidden');
            document.getElementById('pers_tel_req')?.classList.remove('hidden');

            const partEl = document.getElementById('pers_participa_convocatoria');
            if (partEl) partEl.checked = true;

            document.querySelectorAll('#modalGestionPersonalPlantel input[name="pers_roles[]"]').forEach((cb) => {
                cb.checked = cb.value === 'DOC_EVAL';
            });
            document.querySelectorAll('#modalGestionPersonalPlantel input[name="pers_ejes[]"]').forEach((cb) => {
                cb.checked = false;
            });
            this.actualizarEstadoSeccionEjes();

            window.RetoIguana?.SepomexUnificado?.limpiar('pers_plantel');

            const tit = document.getElementById('tituloModalGestionPersonal');
            if (tit) tit.textContent = 'Registrar Personal del Plantel';
            const sub = document.getElementById('subtituloModalGestionPersonal');
            if (sub) sub.textContent = 'Alta y acreditación de Coordinadores, Evaluadores, Docentes, Orientadores y Asesores';
            const btnTxt = document.getElementById('txtBtnGuardarPersonal');
            if (btnTxt) btnTxt.textContent = 'Registrar y Acreditar';

            this.tabActual = 1;
            this.cambiarTab(1);
            modal.classList.remove('hidden');
        },

        abrirModalEditar(ds, tabInicial = 1) {
            const modal = document.getElementById('modalGestionPersonalPlantel');
            if (!modal) return;

            const setVal = (id, val) => {
                const el = document.getElementById(id);
                if (el) el.value = val ?? '';
            };

            setVal('pers_modo', 'editar');
            setVal('pers_curp', ds.curp || '');
            setVal('pers_genero', ds.codigoGenero || 'M');
            setVal('pers_fecha_nacimiento', ds.fechaNacimiento || '');
            setVal('pers_nombre', ds.nombre || '');
            setVal('pers_primer_apellido', ds.primerApellido || '');
            setVal('pers_segundo_apellido', ds.segundoApellido || '');
            setVal('pers_correo', ds.correo || '');
            setVal('pers_telefono', ds.telefono || '');
            setVal('pers_especialidad', ds.especialidad || '');
            setVal('pers_cedula', ds.cedulaProfesional || '');
            setVal('pers_calle', ds.calle || '');
            setVal('pers_numero_exterior', ds.numeroExterior || '');
            setVal('pers_numero_interior', ds.numeroInterior || '');
            if (ds.clavePlantel) setVal('pers_clave_plantel', ds.clavePlantel);

            const pwdEl = document.getElementById('pers_password');
            if (pwdEl) pwdEl.value = '';

            const curpEl = document.getElementById('pers_curp');
            if (curpEl) {
                curpEl.readOnly = true;
                curpEl.classList.add('opacity-75', 'cursor-not-allowed');
            }
            document.getElementById('pers_bloque_password')?.classList.remove('hidden');
            document.getElementById('pers_tel_req')?.classList.add('hidden');

            const partEl = document.getElementById('pers_participa_convocatoria');
            if (partEl) partEl.checked = String(ds.participaConvocatoria ?? '1') !== '0';

            // Roles canónicos activos sin duplicados (COORD == COORD_EMS)
            const rolesSet = new Set();
            String(ds.rolesDetalle || '').split('||').filter(Boolean).forEach((item) => {
                const codRaw = String(item.split(':')[0] || '').trim();
                const canon = canonicalizarRolPlantel(codRaw);
                if (ROLES_PERMITIDOS_PLANTEL.has(canon)) {
                    rolesSet.add(canon);
                }
            });
            if (ds.rol) {
                const canonPrincipal = canonicalizarRolPlantel(ds.rol);
                if (ROLES_PERMITIDOS_PLANTEL.has(canonPrincipal)) {
                    rolesSet.add(canonPrincipal);
                }
            }
            document.querySelectorAll('#modalGestionPersonalPlantel input[name="pers_roles[]"]').forEach((cb) => {
                cb.checked = rolesSet.has(canonicalizarRolPlantel(cb.value));
            });

            // Ejes temáticos por coincidencia exacta de código (NUNCA .includes())
            const ejesActivos = new Set(
                String(ds.ejes || '')
                    .split(',')
                    .map((s) => s.trim().toUpperCase())
                    .filter(Boolean)
            );
            document.querySelectorAll('#modalGestionPersonalPlantel input[name="pers_ejes[]"]').forEach((cb) => {
                cb.checked = ejesActivos.has(String(cb.value || '').trim().toUpperCase());
            });
            this.actualizarEstadoSeccionEjes();

            if (ds.codigoPostal && ds.idAsentamiento) {
                window.RetoIguana?.SepomexUnificado?.hidratar('pers_plantel', {
                    codigo_postal: ds.codigoPostal,
                    id_asentamiento: ds.idAsentamiento,
                });
            } else {
                window.RetoIguana?.SepomexUnificado?.limpiar('pers_plantel');
            }

            const tit = document.getElementById('tituloModalGestionPersonal');
            if (tit) tit.textContent = `Editar Personal: ${ds.nombreCompleto || ds.curp || ''}`;
            const sub = document.getElementById('subtituloModalGestionPersonal');
            if (sub) sub.textContent = `CURP: ${ds.curp || ''} · Datos personales, domicilio, roles y ejes temáticos`;
            const btnTxt = document.getElementById('txtBtnGuardarPersonal');
            if (btnTxt) btnTxt.textContent = 'Guardar Cambios';

            this.tabActual = 1;
            this.cambiarTab(tabInicial);
            modal.classList.remove('hidden');
        },

        procesarCurp(curpValue) {
            const modo = document.getElementById('pers_modo')?.value || 'crear';
            if (modo !== 'crear') return;

            const curp = (curpValue || '').toUpperCase().trim();
            const inputCurp = document.getElementById('pers_curp');
            if (inputCurp) inputCurp.value = curp;

            if (curp.length >= 11) {
                const aa = curp.substring(4, 6);
                const mm = curp.substring(6, 8);
                const dd = curp.substring(8, 10);
                const gen = curp.substring(10, 11);
                const siglo = parseInt(aa, 10) < 30 ? '20' : '19';
                const inputFecha = document.getElementById('pers_fecha_nacimiento');
                if (inputFecha && !inputFecha.value && /^\d{6}$/.test(aa + mm + dd)) {
                    inputFecha.value = `${siglo}${aa}-${mm}-${dd}`;
                }
                const selectGenero = document.getElementById('pers_genero');
                if (selectGenero) {
                    if (gen === 'H') selectGenero.value = 'M';
                    else if (gen === 'M') selectGenero.value = 'F';
                }
            }
        },

        validarTab1(mostrarErrores = true) {
            const modo = document.getElementById('pers_modo')?.value || 'crear';
            const curp = (document.getElementById('pers_curp')?.value || '').trim().toUpperCase();
            const nombre = (document.getElementById('pers_nombre')?.value || '').trim();
            const ape1 = (document.getElementById('pers_primer_apellido')?.value || '').trim();
            const correo = (document.getElementById('pers_correo')?.value || '').trim();
            const tel = (document.getElementById('pers_telefono')?.value || '').trim();

            if (!curp || curp.length !== 18) {
                if (mostrarErrores) notificar('La CURP oficial debe contener exactamente 18 caracteres.', 'warning');
                return false;
            }
            if (!nombre || !ape1) {
                if (mostrarErrores) notificar('Nombre y primer apellido son obligatorios.', 'warning');
                return false;
            }
            if (!correo || !correo.includes('@')) {
                if (mostrarErrores) notificar('Ingresa un correo electrónico institucional válido.', 'warning');
                return false;
            }
            if (modo === 'crear' && !/^\d{10}$/.test(tel)) {
                if (mostrarErrores) notificar('El teléfono móvil debe contener exactamente 10 dígitos numéricos.', 'warning');
                return false;
            }
            if (modo === 'editar' && tel !== '' && !/^\d{10}$/.test(tel)) {
                if (mostrarErrores) notificar('Si capturas teléfono, debe contener exactamente 10 dígitos.', 'warning');
                return false;
            }
            return true;
        },

        obtenerRolesSeleccionadosSinDuplicados() {
            const seleccionados = Array.from(
                document.querySelectorAll('#modalGestionPersonalPlantel input[name="pers_roles[]"]:checked')
            ).map((cb) => canonicalizarRolPlantel(cb.value));

            const unicos = [];
            const vistos = new Set();
            for (const rol of seleccionados) {
                if (!ROLES_PERMITIDOS_PLANTEL.has(rol)) {
                    return { error: 'Solo se permiten roles operativos de plantel inferiores a Dirección EMS.', roles: [] };
                }
                if (vistos.has(rol)) {
                    return { error: 'Se detectó un rol duplicado en la selección.', roles: [] };
                }
                vistos.add(rol);
                unicos.push(rol);
            }

            if (unicos.length === 0) {
                return { error: 'Debes asignar al menos un rol operativo al personal del plantel.', roles: [] };
            }

            return { error: null, roles: unicos };
        },

        rolesPermitenEjesSeleccionados() {
            const seleccionados = Array.from(
                document.querySelectorAll('#modalGestionPersonalPlantel input[name="pers_roles[]"]:checked')
            ).map((cb) => canonicalizarRolPlantel(cb.value));

            return seleccionados.some((rol) => ROLES_CON_EJES_ACADEMICOS.has(rol));
        },

        actualizarEstadoSeccionEjes() {
            const permiteEjes = this.rolesPermitenEjesSeleccionados();
            const aviso = document.getElementById('avisoEjesNoDisponibles');
            const grid = document.getElementById('gridCheckboxesEjesPersonal');

            if (aviso) {
                aviso.classList.toggle('hidden', permiteEjes);
            }
            if (grid) {
                grid.classList.toggle('opacity-50', !permiteEjes);
                grid.classList.toggle('pointer-events-none', !permiteEjes);
            }

            document.querySelectorAll('#modalGestionPersonalPlantel input[name="pers_ejes[]"]').forEach((cb) => {
                cb.disabled = !permiteEjes;
                if (!permiteEjes) {
                    cb.checked = false;
                }
            });
        },

        async guardarGestionPersonal(event) {
            event.preventDefault();

            if (!this.validarTab1(true)) {
                this.cambiarTab(1);
                return;
            }

            const { error: errorRoles, roles } = this.obtenerRolesSeleccionadosSinDuplicados();
            if (errorRoles) {
                this.cambiarTab(3);
                notificar(errorRoles, 'warning');
                return;
            }

            const modo = document.getElementById('pers_modo')?.value || 'crear';
            const btn = document.getElementById('btnGuardarGestionPersonal');
            if (btn) btn.disabled = true;

            const val = (id) => (document.getElementById(id)?.value || '').trim();
            const permiteEjes = this.rolesPermitenEjesSeleccionados();
            const ejes = permiteEjes
                ? Array.from(
                    document.querySelectorAll('#modalGestionPersonalPlantel input[name="pers_ejes[]"]:checked')
                ).map((cb) => String(cb.value || '').trim().toUpperCase()).filter(Boolean)
                : [];

            const participaConv = Boolean(document.getElementById('pers_participa_convocatoria')?.checked);

            const datosComunes = {
                nombre: val('pers_nombre'),
                primer_apellido: val('pers_primer_apellido'),
                segundo_apellido: val('pers_segundo_apellido'),
                codigo_genero: val('pers_genero') || 'M',
                fecha_nacimiento: val('pers_fecha_nacimiento') || null,
                telefono: val('pers_telefono'),
                codigo_postal: val('pers_plantel_codigo_postal') || null,
                id_asentamiento: val('pers_plantel_id_asentamiento') || null,
                calle: val('pers_calle') || null,
                numero_exterior: val('pers_numero_exterior') || null,
                numero_interior: val('pers_numero_interior'),
                especialidad: val('pers_especialidad'),
                cedula_profesional: val('pers_cedula'),
                participa_convocatoria: participaConv,
                clave_plantel: val('pers_clave_plantel'),
                roles,
                ejes,
            };

            const esCrear = modo === 'crear';
            const endpoint = esCrear
                ? '/dashboard/planteles-ems/docentes/registrar'
                : '/dashboard/planteles-ems/docentes/editar';

            const payload = esCrear
                ? {
                    ...datosComunes,
                    curp: val('pers_curp').toUpperCase(),
                    correo_electronico: val('pers_correo').toLowerCase(),
                    funcion_institucional: roles[0],
                }
                : {
                    ...datosComunes,
                    curp_objetivo: val('pers_curp').toUpperCase(),
                    correo_acceso: val('pers_correo').toLowerCase(),
                };

            if (!esCrear) {
                const pwd = document.getElementById('pers_password')?.value || '';
                if (pwd.trim() !== '') {
                    payload.contrasena = pwd.trim();
                }
            }

            try {
                const { ok, data } = await window.RetoIguana.apiFetch(endpoint, {
                    method: 'POST',
                    body: JSON.stringify(payload),
                });
                if (!ok || !data?.success) {
                    throw new Error(data?.message || 'No fue posible guardar los datos del personal.');
                }
                document.getElementById('modalGestionPersonalPlantel')?.classList.add('hidden');
                await notificar(data.message || 'Personal actualizado correctamente.', 'success');
                shell()?.cargarModuloAsincrono?.('docentes-plantel');
            } catch (err) {
                notificar(err.message, 'error');
            } finally {
                if (btn) btn.disabled = false;
            }
        },

        async alternarEstadoPersonal(ds) {
            const activar = ds.activo !== '1';
            const okConf = await confirmar(`¿${activar ? 'Activar' : 'Desactivar'} al personal ${ds.nombreCompleto || ds.curp} en este plantel?`);
            if (!okConf) return;

            try {
                const { ok, data } = await window.RetoIguana.apiFetch('/dashboard/planteles-ems/docentes/estado', {
                    method: 'POST',
                    body: JSON.stringify({
                        curp_objetivo: ds.curp,
                        activo: activar,
                    }),
                });
                if (!ok || !data?.success) {
                    throw new Error(data?.message || 'Error al cambiar el estado del personal.');
                }
                await notificar(data.message || 'Estado actualizado.', 'success');
                shell()?.cargarModuloAsincrono?.('docentes-plantel');
            } catch (err) {
                notificar(err.message, 'error');
            }
        },
    };

    window.RetoIguana.DocentesPlantel = DocentesPlantel;

    const svcShell = shell();
    if (svcShell) {
        svcShell.registrarModulo('docentes-plantel', {
            mount() {
                DocentesPlantel.inicializar();
            },
            unmount() {
                rootEl = null;
            },
        });
    }
})(window, document);
