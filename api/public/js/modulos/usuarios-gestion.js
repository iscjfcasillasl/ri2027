/**
 * @fileoverview Controlador ES6 Modular para Gestión de Usuarios, Jerarquía RBAC y Adscripción ITNN (PLA-124)
 */
const registrar = () => {
    const shell = window.RetoIguana?.DashboardShell;
    const RI = window.RetoIguana || {};
    if (!shell) return;

    let rootEl = null;
    let gridPadron = null;
    let state = {
        curpPlantel: '',
        curpRoles: '',
        curpEjes: '',
        curpEditar: '',
        csvRegistros: [],
        buscadores: [],
        perPage: 10,
        page: 1,
        query: '',
    };

    function notificar(mensaje, tipo = 'info', titulo = null) {
        if (shell?.appAlert) {
            return shell.appAlert(mensaje, tipo, titulo);
        }
        console.warn('[RetoIguana/UsuariosGestion]', mensaje);
        return Promise.resolve();
    }

    function confirmar(mensaje, titulo = 'Confirmación Institucional') {
        if (shell?.appConfirm) {
            return shell.appConfirm(mensaje, titulo);
        }
        return Promise.resolve(false);
    }

    function el(tag, className, text) {
        const node = document.createElement(tag);
        if (className) node.className = className;
        if (text !== undefined && text !== null) node.textContent = String(text);
        return node;
    }

    function cambiarTab(tab) {
        const secciones = {
            padron: document.getElementById('seccionPadronUsuarios'),
            canonicos: document.getElementById('seccionCanonicosUsuarios'),
            lote: document.getElementById('seccionLoteUsuarios'),
        };
        const botones = {
            padron: document.getElementById('tabBtnPadron'),
            canonicos: document.getElementById('tabBtnCanonicos'),
            lote: document.getElementById('tabBtnLote'),
        };

        Object.values(secciones).forEach((s) => s?.classList.add('hidden'));
        Object.values(botones).forEach((b) => {
            if (!b) return;
            b.className = 'bs-tab bs-tab-inactive whitespace-nowrap';
            b.setAttribute('aria-selected', 'false');
        });

        secciones[tab]?.classList.remove('hidden');
        if (botones[tab]) {
            botones[tab].className = 'bs-tab bs-tab-active whitespace-nowrap';
            botones[tab].setAttribute('aria-selected', 'true');
        }

        if (tab === 'canonicos') {
            RI.obtenerDataGrid?.('gridUsuariosCanonicos')?.refresh();
        }
    }

    function construirBadgeRol(rolCode) {
        const code = String(rolCode || '').toUpperCase();
        if (code === 'SUPER_ADMIN' || code === 'ADM') {
            return el('span', 'ri-badge ri-badge-accent font-black text-[10.5px]', 'SUPER ADMIN');
        }
        if (code === 'DIR_ITNN' || code === 'DIR_PLANT') {
            return el('span', 'ri-badge ri-badge-primary font-bold text-[10.5px]', 'DIRECTOR ITNN');
        }
        if (code === 'DIR_EMS') {
            return el('span', 'ri-badge ri-badge-gold font-bold text-[10.5px]', 'DIRECTOR EMS');
        }
        if (code === 'DOC_EMS' || code === 'DOC_EVAL') {
            return el('span', 'ri-badge ri-badge-outline font-bold text-[10.5px]', code === 'DOC_EVAL' ? 'EVALUADOR' : 'DOCENTE EMS');
        }
        if (code === 'COORD_EMS') {
            return el('span', 'ri-badge ri-badge-primary font-bold text-[10.5px]', 'COORDINADOR EMS');
        }
        if (code.startsWith('DPTO_') || code.startsWith('SUB_')) {
            return el('span', 'ri-badge ri-badge-muted font-bold text-[10.5px]', code);
        }
        return el('span', 'ri-badge ri-badge-outline text-[10.5px] font-mono', code || 'SIN ROL');
    }

    function crearBtnAccion(accion, title, iconClass, extraClass, dataset = {}) {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.title = title;
        btn.className = `p-1.5 rounded-lg transition cursor-pointer ${extraClass}`;
        btn.dataset.accion = accion;
        Object.entries(dataset).forEach(([k, v]) => {
            if (v !== undefined && v !== null) {
                btn.dataset[k] = String(v);
            }
        });
        const icon = document.createElement('i');
        icon.className = iconClass;
        btn.appendChild(icon);
        return btn;
    }

    function renderizarFilasPadron(usuarios) {
        const tbody = document.getElementById('cuerpoTablaUsuarios');
        if (!tbody) return;
        while (tbody.firstChild) tbody.removeChild(tbody.firstChild);

        if (!Array.isArray(usuarios) || usuarios.length === 0) {
            const tr = document.createElement('tr');
            const td = el('td', 'p-8 text-center text-slate-400 text-xs font-semibold', 'No se encontraron cuentas con los criterios seleccionados.');
            td.colSpan = 6;
            tr.appendChild(td);
            tbody.appendChild(tr);
            return;
        }

        usuarios.forEach((usr) => {
            const curp = String(usr.curp || '').toUpperCase();
            const esCanonico = Boolean(Number(usr.es_canonico || 0));
            const rolCode = String(usr.codigo_rol_principal || usr.codigo_rol || '').toUpperCase();
            const activo = Boolean(Number(usr.activo ?? 1));
            const clavePlantel = String(usr.clave_plantel || usr.clave_plantel_asignada || '').trim();
            const nombrePlantel = String(usr.nombre_plantel || '').trim();
            const subsistema = String(usr.codigo_subsistema || '').trim();

            const tr = document.createElement('tr');
            tr.className = 'hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition fila-usuario';

            // Col 1: CURP
            const tdCurp = el('td', 'p-3 whitespace-nowrap');
            const wrapCurp = el('div', 'font-mono font-bold text-teal-800 dark:text-teal-300 flex items-center gap-1.5');
            wrapCurp.appendChild(el('span', '', curp));
            if (esCanonico) {
                const shield = el('span', 'text-amber-500 text-xs');
                shield.title = 'Cuenta Canónica ITNN';
                shield.appendChild(el('i', 'fas fa-shield-alt'));
                wrapCurp.appendChild(shield);
            }
            tdCurp.appendChild(wrapCurp);
            tdCurp.appendChild(el('span', 'text-[10px] text-slate-400 font-mono', esCanonico ? 'Canónica ITNN' : 'Persona Central'));

            // Col 2: Nombre + Correo + Teléfono
            const tdNom = el('td', 'p-3');
            tdNom.appendChild(el('div', 'font-bold text-slate-800 dark:text-slate-100', usr.nombre_completo || ''));
            const mailRow = el('div', 'text-[11px] text-slate-500 font-mono flex items-center gap-1 mt-0.5');
            mailRow.appendChild(el('i', 'fas fa-envelope text-[10px] text-slate-400'));
            mailRow.appendChild(el('span', '', usr.correo_acceso || 'Sin correo'));
            tdNom.appendChild(mailRow);
            if (usr.telefono) {
                tdNom.appendChild(el('div', 'text-[10px] text-slate-400 font-mono mt-0.5', `Tel: ${usr.telefono}`));
            }

            // Col 3: Rol
            const tdRol = el('td', 'p-3 text-center');
            tdRol.appendChild(construirBadgeRol(rolCode));

            // Col 4: Plantel
            const tdPlantel = el('td', 'p-3');
            const wrapPl = el('div', 'flex items-center justify-between gap-1.5');
            const infoPl = el('div', 'min-w-0');
            const cctLine = el('div', 'font-bold text-slate-800 dark:text-slate-100 truncate text-xs flex items-center gap-1');
            cctLine.appendChild(el('i', 'fas fa-school text-teal-600 dark:text-teal-400 text-[10px]'));
            cctLine.appendChild(el('span', '', clavePlantel || 'Sin adscripción'));
            infoPl.appendChild(cctLine);
            if (nombrePlantel) {
                const lblPl = el('div', 'text-[10px] text-slate-500 dark:text-slate-400 truncate max-w-[180px]', nombrePlantel);
                lblPl.title = nombrePlantel;
                infoPl.appendChild(lblPl);
            }
            if (subsistema) {
                infoPl.appendChild(el('span', 'inline-block mt-0.5 px-1.5 py-0.2 rounded text-[9px] font-mono font-bold bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300', subsistema));
            }
            wrapPl.appendChild(infoPl);
            wrapPl.appendChild(crearBtnAccion(
                'asignar-plantel',
                'Asignar o cambiar plantel educativo',
                'fas fa-pen-to-square text-xs',
                'text-slate-500 dark:text-slate-300 hover:text-teal-600 dark:hover:text-teal-300 hover:bg-teal-50 dark:hover:bg-teal-950/40 shrink-0',
                { curp, nombre: usr.nombre_completo || '', plantel: clavePlantel }
            ));
            tdPlantel.appendChild(wrapPl);

            // Col 5: Estado
            const tdEst = el('td', 'p-3 text-center');
            const pill = el(
                'span',
                activo
                    ? 'inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300'
                    : 'inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-red-100 text-red-800 dark:bg-red-950/60 dark:text-red-300'
            );
            pill.appendChild(el('span', `w-1.5 h-1.5 rounded-full ${activo ? 'bg-emerald-500' : 'bg-red-500'}`));
            pill.appendChild(document.createTextNode(activo ? ' Activo' : ' Inactivo'));
            tdEst.appendChild(pill);

            // Col 6: Acciones
            const tdAcc = el('td', 'p-3 text-center');
            const bar = el('div', 'flex items-center justify-center gap-1');

            const userPayload = {
                curp,
                nombre: usr.nombre || '',
                primerApellido: usr.primer_apellido || '',
                segundoApellido: usr.segundo_apellido || '',
                nombreCompleto: usr.nombre_completo || '',
                correo: usr.correo_acceso || '',
                telefono: usr.telefono || '',
                plantel: clavePlantel,
                nombrePlantel,
                rol: rolCode,
                rolesDetalle: usr.roles_asignados_detalle || '',
                ejes: usr.ejes_asignados || '',
                activo: activo ? '1' : '0',
                canonico: esCanonico ? '1' : '0',
            };

            bar.appendChild(crearBtnAccion(
                'editar-usuario',
                'Editar titular / datos del usuario',
                'fas fa-user-pen text-xs',
                'text-slate-600 dark:text-slate-300 hover:text-indigo-600 dark:hover:text-indigo-300 hover:bg-indigo-50 dark:hover:bg-indigo-950/40',
                userPayload
            ));
            bar.appendChild(crearBtnAccion(
                'gestionar-roles',
                'Gestionar roles estándar y personalizados',
                'fas fa-shield-halved text-xs',
                'text-slate-600 dark:text-slate-300 hover:text-teal-600 dark:hover:text-teal-300 hover:bg-teal-50 dark:hover:bg-teal-950/40',
                userPayload
            ));
            bar.appendChild(crearBtnAccion(
                'gestionar-ejes',
                'Asignar ejes temáticos',
                'fas fa-layer-group text-xs',
                'text-slate-600 dark:text-slate-300 hover:text-sky-600 dark:hover:text-sky-300 hover:bg-sky-50 dark:hover:bg-sky-950/40',
                userPayload
            ));
            bar.appendChild(crearBtnAccion(
                'restablecer-clave',
                'Restablecer contraseña temporal segura',
                'fas fa-key text-xs',
                'text-slate-600 dark:text-slate-300 hover:text-amber-600 dark:hover:text-amber-300 hover:bg-amber-50 dark:hover:bg-amber-950/40',
                userPayload
            ));
            bar.appendChild(crearBtnAccion(
                'alternar-estado',
                activo ? 'Desactivar cuenta' : 'Activar cuenta',
                `fas ${activo ? 'fa-user-slash' : 'fa-user-check'} text-xs`,
                activo
                    ? 'text-slate-600 dark:text-slate-300 hover:text-rose-600 dark:hover:text-rose-300 hover:bg-rose-50 dark:hover:bg-rose-950/40'
                    : 'text-slate-600 dark:text-slate-300 hover:text-emerald-600 dark:hover:text-emerald-300 hover:bg-emerald-50 dark:hover:bg-emerald-950/40',
                userPayload
            ));

            tdAcc.appendChild(bar);
            tr.append(tdCurp, tdNom, tdRol, tdPlantel, tdEst, tdAcc);
            tbody.appendChild(tr);
        });
    }

    async function cargarPadronServidor(page = state.page, perPage = state.perPage, query = state.query) {
        state.page = page || 1;
        state.perPage = perPage || 10;
        state.query = (query ?? document.getElementById('filtroBusquedaUsuario')?.value ?? '').trim();

        const rol = document.getElementById('filtroRolUsuario')?.value || '';
        const activo = document.getElementById('filtroEstadoUsuario')?.value || '';

        const qs = new URLSearchParams({
            q: state.query,
            rol,
            activo,
            page: String(state.page),
            per_page: String(state.perPage),
        });

        try {
            const { ok, data } = await window.RetoIguana.apiFetch(`/dashboard/rbac/usuarios/buscar?${qs.toString()}`);
            if (!ok || !data?.success) {
                throw new Error(data?.message || 'Error al consultar usuarios.');
            }
            renderizarFilasPadron(data.data || []);
            if (gridPadron && data.meta) {
                gridPadron.setServerMeta(data.meta);
            }
        } catch (err) {
            notificar(err.message || 'No se pudo cargar el padrón de usuarios.', 'error');
        }
    }

    function abrirModalEditarUsuario(ds) {
        state.curpEditar = ds.curp || '';
        document.getElementById('euCurpLabel').textContent = state.curpEditar;
        document.getElementById('euCurpInput').value = state.curpEditar;
        document.getElementById('euNombre').value = ds.nombre || '';
        document.getElementById('euPrimerApellido').value = ds.primerApellido || '';
        document.getElementById('euSegundoApellido').value = ds.segundoApellido || '';
        document.getElementById('euCorreo').value = ds.correo || '';
        document.getElementById('euTelefono').value = ds.telefono || '';
        document.getElementById('euPassword').value = '';
        document.getElementById('euPlantelClave').value = ds.plantel || '';
        document.getElementById('euPlantelInput').value = ds.plantel
            ? (ds.nombrePlantel ? `${ds.plantel} — ${ds.nombrePlantel}` : ds.plantel)
            : '';

        const aviso = document.getElementById('euAvisoJerarquia');
        if (aviso) {
            aviso.classList.toggle('hidden', ds.canonico !== '1');
        }
        document.getElementById('modalEditarUsuarioInst')?.classList.remove('hidden');
    }

    async function guardarEdicionUsuario(e) {
        e.preventDefault();
        const btn = document.getElementById('btnGuardarEdicionUsuario');
        if (btn) btn.disabled = true;

        const payload = {
            curp_objetivo: document.getElementById('euCurpInput').value.trim(),
            nombre: document.getElementById('euNombre').value.trim(),
            primer_apellido: document.getElementById('euPrimerApellido').value.trim(),
            segundo_apellido: document.getElementById('euSegundoApellido').value.trim(),
            correo_acceso: document.getElementById('euCorreo').value.trim(),
            telefono: document.getElementById('euTelefono').value.trim(),
            clave_plantel: document.getElementById('euPlantelClave').value.trim(),
        };
        const pass = document.getElementById('euPassword').value;
        if (pass && pass.trim() !== '') {
            payload.contrasena = pass.trim();
        }

        try {
            const { ok, data } = await window.RetoIguana.apiFetch('/dashboard/rbac/usuarios/actualizar', {
                method: 'POST',
                body: JSON.stringify(payload),
            });
            if (!ok || !data?.success) {
                throw new Error(data?.message || 'No fue posible actualizar los datos del usuario.');
            }
            document.getElementById('modalEditarUsuarioInst')?.classList.add('hidden');
            await notificar(data.message || 'Usuario actualizado correctamente.', 'success');
            cargarPadronServidor(state.page, state.perPage, state.query);
        } catch (err) {
            notificar(err.message, 'error', 'Restricción Jerárquica / Validación');
        } finally {
            if (btn) btn.disabled = false;
        }
    }

    function abrirModalAsignarPlantel(ds) {
        state.curpPlantel = ds.curp || '';
        document.getElementById('apCurpUsuario').textContent = state.curpPlantel;
        document.getElementById('apNombreUsuario').textContent = ds.nombre || ds.nombreCompleto || state.curpPlantel;
        document.getElementById('apPlantelClave').value = ds.plantel || '';
        document.getElementById('apPlantelInput').value = ds.plantel
            ? (ds.nombrePlantel ? `${ds.plantel} — ${ds.nombrePlantel}` : ds.plantel)
            : '';
        document.getElementById('apPlantelResultados')?.classList.add('hidden');
        document.getElementById('apEsPrincipal').checked = true;
        document.getElementById('modalAsignarPlantelUsuario')?.classList.remove('hidden');
    }

    async function ejecutarAsignacionPlantel() {
        const clave = document.getElementById('apPlantelClave')?.value.trim() || '';
        if (!state.curpPlantel || !clave) {
            notificar('Selecciona un plantel válido desde el buscador.', 'warning');
            return;
        }
        const btn = document.getElementById('btnGuardarAsignarPlantel');
        if (btn) btn.disabled = true;

        try {
            const { ok, data } = await window.RetoIguana.apiFetch('/dashboard/rbac/usuarios/asignar-plantel', {
                method: 'POST',
                body: JSON.stringify({
                    curp_objetivo: state.curpPlantel,
                    clave_plantel: clave,
                    es_principal: document.getElementById('apEsPrincipal')?.checked ?? true,
                }),
            });
            if (!ok || !data?.success) {
                throw new Error(data?.message || 'No fue posible asignar el plantel.');
            }
            document.getElementById('modalAsignarPlantelUsuario')?.classList.add('hidden');
            await notificar(data.message || 'Plantel asignado exitosamente.', 'success');
            cargarPadronServidor(state.page, state.perPage, state.query);
        } catch (err) {
            notificar(err.message, 'error');
        } finally {
            if (btn) btn.disabled = false;
        }
    }

    function renderizarRolesActuales(rolesDetalle, rolPrincipal) {
        const cont = document.getElementById('mgrListaRolesActuales');
        if (!cont) return;
        while (cont.firstChild) cont.removeChild(cont.firstChild);

        const rolesArr = String(rolesDetalle || '').split('||').filter(Boolean);
        if (rolesArr.length === 0) {
            const box = el('div', 'p-2.5 rounded-xl border border-slate-200 dark:border-slate-800 flex items-center justify-between text-xs');
            const left = el('div', 'flex items-center gap-2');
            left.appendChild(el('span', 'font-bold text-slate-800 dark:text-slate-200', rolPrincipal || 'Sin rol'));
            left.appendChild(el('span', 'px-1.5 py-0.5 rounded text-[9px] font-black uppercase bg-teal-100 dark:bg-teal-950/60 text-teal-800 dark:text-teal-300', 'Principal'));
            box.appendChild(left);
            cont.appendChild(box);
            return;
        }

        rolesArr.forEach((item) => {
            const [codigo = '', nombre = '', prin = '0'] = item.split(':');
            const esPrin = prin === '1';

            const row = el('div', 'p-2.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 flex items-center justify-between text-xs');
            const left = el('div', 'flex items-center gap-2 flex-wrap');
            left.appendChild(el('span', 'font-bold text-slate-800 dark:text-slate-200', nombre || codigo));
            left.appendChild(el('span', 'font-mono text-[10px] text-slate-500 dark:text-slate-400', `(${codigo})`));
            left.appendChild(el(
                'span',
                esPrin
                    ? 'px-1.5 py-0.5 rounded text-[9px] font-black uppercase bg-teal-100 dark:bg-teal-950/60 text-teal-800 dark:text-teal-300'
                    : 'px-1.5 py-0.5 rounded text-[9px] font-bold text-slate-600 dark:text-slate-300 bg-slate-100 dark:bg-slate-800',
                esPrin ? 'Principal' : 'Secundario'
            ));
            row.appendChild(left);

            if (!esPrin) {
                const btnRev = document.createElement('button');
                btnRev.type = 'button';
                btnRev.className = 'px-2 py-0.5 rounded text-[10.5px] font-bold text-rose-600 dark:text-rose-300 hover:bg-rose-50 dark:hover:bg-rose-950/40 transition cursor-pointer';
                btnRev.dataset.accion = 'revocar-rol-modal';
                btnRev.dataset.codigoRol = codigo;
                btnRev.appendChild(el('i', 'fas fa-xmark mr-1'));
                btnRev.appendChild(document.createTextNode('Revocar'));
                row.appendChild(btnRev);
            }
            cont.appendChild(row);
        });
    }

    function abrirModalRoles(ds) {
        state.curpRoles = ds.curp || '';
        document.getElementById('mgrTituloUsuario').textContent = `Roles: ${ds.nombreCompleto || state.curpRoles}`;
        document.getElementById('mgrCurpUsuario').textContent = `CURP: ${state.curpRoles}`;
        renderizarRolesActuales(ds.rolesDetalle || '', ds.rol || '');
        document.getElementById('modalGestionRolesUsuario')?.classList.remove('hidden');
    }

    async function ejecutarAsignacionRol() {
        const select = document.getElementById('mgrSelectRol');
        if (!state.curpRoles || !select?.value) return;
        const btn = document.getElementById('btnEjecutarAsignacionRol');
        if (btn) btn.disabled = true;

        try {
            const { ok, data } = await window.RetoIguana.apiFetch('/dashboard/rbac/usuarios/asignar-rol', {
                method: 'POST',
                body: JSON.stringify({
                    curp_objetivo: state.curpRoles,
                    codigo_rol: select.value,
                    es_principal: document.getElementById('mgrEsPrincipal')?.checked || false,
                }),
            });
            if (!ok || !data?.success) {
                throw new Error(data?.message || 'Error al asignar el rol.');
            }
            document.getElementById('modalGestionRolesUsuario')?.classList.add('hidden');
            await notificar(data.message || 'Rol asignado exitosamente.', 'success');
            cargarPadronServidor(state.page, state.perPage, state.query);
        } catch (err) {
            notificar(err.message, 'error');
        } finally {
            if (btn) btn.disabled = false;
        }
    }

    async function ejecutarRevocacionRol(codigoRol) {
        if (!state.curpRoles || !codigoRol) return;
        const okConf = await confirmar(`¿Revocar el rol ${codigoRol} al usuario ${state.curpRoles}?`);
        if (!okConf) return;

        try {
            const { ok, data } = await window.RetoIguana.apiFetch('/dashboard/rbac/usuarios/revocar-rol', {
                method: 'POST',
                body: JSON.stringify({
                    curp_objetivo: state.curpRoles,
                    codigo_rol: codigoRol,
                }),
            });
            if (!ok || !data?.success) {
                throw new Error(data?.message || 'Error al revocar el rol.');
            }
            document.getElementById('modalGestionRolesUsuario')?.classList.add('hidden');
            await notificar(data.message || 'Rol revocado exitosamente.', 'success');
            cargarPadronServidor(state.page, state.perPage, state.query);
        } catch (err) {
            notificar(err.message, 'error');
        }
    }

    function abrirModalEjes(ds) {
        state.curpEjes = ds.curp || '';
        document.getElementById('ejesCurpLabel').textContent = state.curpEjes;
        document.getElementById('ejesNombreLabel').textContent = ds.nombreCompleto || state.curpEjes;
        const activos = new Set(String(ds.ejes || '').split(',').map((s) => s.trim().toUpperCase()).filter(Boolean));
        document.querySelectorAll('#modalEjesUsuarioInst input[name="ejes_usuario[]"]').forEach((chk) => {
            chk.checked = activos.has(String(chk.value || '').toUpperCase());
        });
        document.getElementById('modalEjesUsuarioInst')?.classList.remove('hidden');
    }

    async function guardarEjesUsuario(e) {
        e.preventDefault();
        if (!state.curpEjes) return;
        const ejes = Array.from(document.querySelectorAll('#modalEjesUsuarioInst input[name="ejes_usuario[]"]:checked')).map((c) => c.value);
        const btn = document.getElementById('btnGuardarEjesUsuario');
        if (btn) btn.disabled = true;

        try {
            const { ok, data } = await window.RetoIguana.apiFetch('/dashboard/rbac/usuarios/ejes', {
                method: 'POST',
                body: JSON.stringify({ curp_objetivo: state.curpEjes, ejes }),
            });
            if (!ok || !data?.success) {
                throw new Error(data?.message || 'Error al actualizar ejes temáticos.');
            }
            document.getElementById('modalEjesUsuarioInst')?.classList.add('hidden');
            await notificar(data.message || 'Ejes temáticos actualizados.', 'success');
            cargarPadronServidor(state.page, state.perPage, state.query);
        } catch (err) {
            notificar(err.message, 'error');
        } finally {
            if (btn) btn.disabled = false;
        }
    }

    async function guardarNuevoUsuario(e) {
        e.preventDefault();
        const form = document.getElementById('formNuevoUsuarioInst');
        const btn = document.getElementById('btnGuardarNuevoUsuario');
        if (!form) return;
        if (btn) btn.disabled = true;

        try {
            const payload = Object.fromEntries(new FormData(form));
            const { ok, data } = await window.RetoIguana.apiFetch('/admin/usuarios', {
                method: 'POST',
                body: JSON.stringify(payload),
            });
            if (!ok || !data?.success) {
                throw new Error(data?.message || 'Error al registrar el usuario institucional.');
            }
            document.getElementById('modalNuevoUsuarioInst')?.classList.add('hidden');
            form.reset();
            await notificar(data.message || 'Usuario registrado exitosamente.', 'success');
            cargarPadronServidor(1, state.perPage, '');
        } catch (err) {
            notificar(err.message, 'error');
        } finally {
            if (btn) btn.disabled = false;
        }
    }

    async function restablecerClave(ds) {
        const okConf = await confirmar(
            `¿Restablecer la contraseña de ${ds.curp}? Se generará una clave temporal segura con Bcrypt y se notificará a ${ds.correo}.`
        );
        if (!okConf) return;

        try {
            const { ok, data } = await window.RetoIguana.apiFetch(`/admin/usuarios/${encodeURIComponent(ds.curp)}/reenviar-credenciales`, {
                method: 'POST',
            });
            if (!ok || !data?.success) {
                throw new Error(data?.message || 'No fue posible restablecer credenciales.');
            }
            notificar(data.message || 'Contraseña restablecida correctamente.', 'success');
        } catch (err) {
            notificar(err.message, 'error');
        }
    }

    async function alternarEstadoCuenta(ds) {
        const nuevoActivo = ds.activo !== '1';
        const accion = nuevoActivo ? 'activar' : 'desactivar';
        const okConf = await confirmar(`¿Confirmas ${accion} la cuenta ${ds.curp}?`);
        if (!okConf) return;

        try {
            const { ok, data } = await window.RetoIguana.apiFetch('/dashboard/rbac/usuarios/estado', {
                method: 'POST',
                body: JSON.stringify({
                    curp_objetivo: ds.curp,
                    activo: nuevoActivo,
                }),
            });
            if (!ok || !data?.success) {
                throw new Error(data?.message || `No fue posible ${accion} la cuenta.`);
            }
            await notificar(data.message || `Cuenta ${accion}da exitosamente.`, 'success');
            cargarPadronServidor(state.page, state.perPage, state.query);
        } catch (err) {
            notificar(err.message, 'error', 'Restricción de Seguridad');
        }
    }

    function descargarPlantillaCsv() {
        const contenido = 'curp,nombre,primer_apellido,segundo_apellido,correo,rol,clave_plantel,codigo_eje\n'
            + 'DOCE800101MNNXXA01,JUAN,PEREZ,LOPEZ,docente1@plantel.edu.mx,DOC_EMS,18DIT0005W,MATEMATICAS\n'
            + 'EVAL850505HNNXXB02,MARIA,GARCIA,RODRIGUEZ,evaluador1@plantel.edu.mx,DOC_EVAL,18DIT0005W,FISICA\n';
        const blob = new Blob([contenido], { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'plantilla_personal_ems_retoiguana.csv';
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(url);
    }

    function procesarCsv(file) {
        if (!file) return;
        const reader = new FileReader();
        reader.onload = (e) => {
            const lineas = String(e.target?.result || '').split(/\r?\n/).filter((l) => l.trim().length > 0);
            if (lineas.length <= 1) {
                notificar('El archivo CSV no contiene registros.', 'warning');
                return;
            }
            state.csvRegistros = [];
            const cuerpo = document.getElementById('cuerpoPreviaCsv');
            if (cuerpo) while (cuerpo.firstChild) cuerpo.removeChild(cuerpo.firstChild);

            for (let i = 1; i < lineas.length; i++) {
                const cols = lineas[i].split(',').map((c) => c.trim().replace(/^["']|["']$/g, ''));
                if (cols.length >= 5) {
                    const obj = {
                        curp: cols[0],
                        nombre: `${cols[1]} ${cols[2] || ''} ${cols[3] || ''}`.trim(),
                        correo: cols[4],
                        rol: cols[5] || 'DOC_EMS',
                        plantel: cols[6] || '',
                        eje: cols[7] || '',
                    };
                    state.csvRegistros.push(obj);
                    if (cuerpo) {
                        const tr = document.createElement('tr');
                        tr.appendChild(el('td', 'p-2 font-bold text-teal-800 dark:text-teal-300', obj.curp));
                        tr.appendChild(el('td', 'p-2', obj.nombre));
                        tr.appendChild(el('td', 'p-2', obj.correo));
                        tr.appendChild(el('td', 'p-2 font-bold', obj.rol));
                        tr.appendChild(el('td', 'p-2', obj.plantel || 'Sin plantel'));
                        tr.appendChild(el('td', 'p-2', obj.eje || 'General'));
                        cuerpo.appendChild(tr);
                    }
                }
            }
            document.getElementById('contadorPreviaCsv').textContent = String(state.csvRegistros.length);
            document.getElementById('contenedorPreviaCsv')?.classList.remove('hidden');
        };
        reader.readAsText(file);
    }

    async function confirmarCsv() {
        if (!state.csvRegistros.length) {
            notificar('No hay registros cargados.', 'warning');
            return;
        }
        const btn = document.getElementById('btnConfirmarImportacionCsv');
        if (btn) btn.disabled = true;
        let okCount = 0;
        let errCount = 0;

        for (const reg of state.csvRegistros) {
            try {
                const { ok } = await window.RetoIguana.apiFetch('/admin/usuarios', {
                    method: 'POST',
                    body: JSON.stringify({
                        curp: reg.curp,
                        name: reg.nombre,
                        email: reg.correo,
                        role: reg.rol,
                        school: reg.plantel,
                        codigo_eje: reg.eje,
                    }),
                });
                if (ok) okCount++;
                else errCount++;
            } catch (_) {
                errCount++;
            }
        }
        if (btn) btn.disabled = false;
        await notificar(`Importación finalizada: ${okCount} exitosos, ${errCount} omitidos/error.`, okCount > 0 ? 'success' : 'warning');
        cargarPadronServidor(1, state.perPage, '');
    }

    function onClickDelegado(e) {
        const target = e.target.closest('[data-accion]');
        if (!target || !rootEl?.contains(target)) return;
        const accion = target.dataset.accion;

        if (accion === 'tab') return cambiarTab(target.dataset.tab || 'padron');
        if (accion === 'abrir-nuevo-usuario') return document.getElementById('modalNuevoUsuarioInst')?.classList.remove('hidden');
        if (accion === 'cerrar-modal') return document.getElementById(target.dataset.modal)?.classList.add('hidden');
        if (accion === 'asignar-plantel') return abrirModalAsignarPlantel(target.dataset);
        if (accion === 'editar-usuario') return abrirModalEditarUsuario(target.dataset);
        if (accion === 'gestionar-roles') return abrirModalRoles(target.dataset);
        if (accion === 'gestionar-ejes') return abrirModalEjes(target.dataset);
        if (accion === 'restablecer-clave') return restablecerClave(target.dataset);
        if (accion === 'alternar-estado') return alternarEstadoCuenta(target.dataset);
        if (accion === 'plantel-itnn-rapido') {
            document.getElementById('apPlantelClave').value = '18DIT0005W';
            document.getElementById('apPlantelInput').value = '18DIT0005W — Instituto Tecnológico del Norte de Nayarit';
            document.getElementById('apPlantelResultados')?.classList.add('hidden');
            return;
        }
        if (accion === 'guardar-plantel') return ejecutarAsignacionPlantel();
        if (accion === 'ejecutar-asignar-rol') return ejecutarAsignacionRol();
        if (accion === 'revocar-rol-modal') return ejecutarRevocacionRol(target.dataset.codigoRol);
        if (accion === 'toggle-password') {
            const inp = document.getElementById(target.dataset.input);
            const icon = document.getElementById(target.dataset.icon);
            if (!inp) return;
            const visible = inp.type === 'text';
            inp.type = visible ? 'password' : 'text';
            icon?.classList.toggle('fa-eye', visible);
            icon?.classList.toggle('fa-eye-slash', !visible);
            return;
        }
        if (accion === 'descargar-csv') return descargarPlantillaCsv();
        if (accion === 'abrir-selector-csv') return document.getElementById('inputCsvPersonal')?.click();
        if (accion === 'confirmar-csv') return confirmarCsv();
    }

    shell.registrarModulo('usuarios', {
        mount() {
            rootEl = document.getElementById('moduloGestionUsuarios');
            if (!rootEl) return;

            gridPadron = new RI.RiDataGrid({
                gridId: 'gridUsuariosPadron',
                tbody: 'cuerpoTablaUsuarios',
                searchInput: 'filtroBusquedaUsuario',
                perPage: 10,
                onPageChange: ({ page, perPage, query }) => cargarPadronServidor(page, perPage, query),
            });

            if (typeof RI.montarBuscadorPlantel === 'function') {
                state.buscadores.push(
                    RI.montarBuscadorPlantel({
                        input: 'apPlantelInput',
                        hidden: 'apPlantelClave',
                        list: 'apPlantelResultados',
                        incluirItnn: true,
                    }),
                    RI.montarBuscadorPlantel({
                        input: 'nuPlantelInput',
                        hidden: 'nuPlantelClave',
                        list: 'nuPlantelResultados',
                        incluirItnn: true,
                    }),
                    RI.montarBuscadorPlantel({
                        input: 'euPlantelInput',
                        hidden: 'euPlantelClave',
                        list: 'euPlantelResultados',
                        incluirItnn: true,
                    })
                );
            }

            rootEl.addEventListener('click', onClickDelegado);
            document.getElementById('filtroRolUsuario')?.addEventListener('change', () => cargarPadronServidor(1, state.perPage));
            document.getElementById('filtroEstadoUsuario')?.addEventListener('change', () => cargarPadronServidor(1, state.perPage));
            document.getElementById('formNuevoUsuarioInst')?.addEventListener('submit', guardarNuevoUsuario);
            document.getElementById('formEditarUsuarioInst')?.addEventListener('submit', guardarEdicionUsuario);
            document.getElementById('formEjesUsuarioInst')?.addEventListener('submit', guardarEjesUsuario);
            document.getElementById('inputCsvPersonal')?.addEventListener('change', (ev) => procesarCsv(ev.target.files?.[0]));

            cargarPadronServidor(1, 10, '');
        },
        unmount() {
            if (rootEl) rootEl.removeEventListener('click', onClickDelegado);
            state.buscadores.forEach((b) => b?.destroy?.());
            state.buscadores = [];
            gridPadron = null;
            rootEl = null;
        },
    });
};

registrar();
