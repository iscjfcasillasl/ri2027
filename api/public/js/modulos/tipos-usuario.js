/**
 * @fileoverview Controlador ES6 Modular para Roles y Permisos en Filas (PLA-124)
 */
(function (window, document) {
    'use strict';

    window.RetoIguana = window.RetoIguana || {};

    let rootEl = null;
    let permisosActivosRol = new Set();

    function shell() {
        return window.RetoIguana?.DashboardShell;
    }

    function notificar(mensaje, tipo = 'info', titulo = null) {
        if (shell()?.appAlert) return shell().appAlert(mensaje, tipo, titulo);
        console.warn('[RetoIguana/TiposUsuario]', mensaje);
        return Promise.resolve();
    }

    function confirmar(mensaje, titulo = 'Confirmación Institucional') {
        if (shell()?.appConfirm) return shell().appConfirm(mensaje, titulo);
        return Promise.resolve(false);
    }

    function conmutarTab(tab) {
        const secciones = {
            catalogo: document.getElementById('seccionRolesCatalogo'),
            nuevo: document.getElementById('seccionRolesNuevo'),
            matriz: document.getElementById('seccionRolesMatriz'),
            simulador: document.getElementById('seccionRolesSimulador'),
        };
        const botones = {
            catalogo: document.getElementById('tabBtnRolesCatalogo'),
            nuevo: document.getElementById('tabBtnRolesNuevo'),
            matriz: document.getElementById('tabBtnRolesMatriz'),
            simulador: document.getElementById('tabBtnRolesSimulador'),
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

        if (tab === 'catalogo') {
            window.RetoIguana.obtenerDataGrid?.('gridRolesRows')?.refresh();
        } else if (tab === 'matriz') {
            const selectRol = document.getElementById('selectRolParaMatriz');
            if (selectRol) cargarPermisosRol(selectRol.value);
            window.RetoIguana.obtenerDataGrid?.('gridPermisosFilas')?.refresh();
        }
    }

    async function cargarPermisosRol(codigoRol) {
        if (!codigoRol) return;
        const checks = document.querySelectorAll('.checkbox-permiso-fila');
        checks.forEach((cb) => { cb.checked = false; });

        try {
            const { ok, data } = await window.RetoIguana.apiFetch(`/dashboard/rbac/roles/${encodeURIComponent(codigoRol)}/permisos`);
            if (ok && Array.isArray(data?.permisos)) {
                permisosActivosRol = new Set(data.permisos);
                checks.forEach((cb) => {
                    cb.checked = permisosActivosRol.has(cb.value);
                });
            }
        } catch (err) {
            console.error('[TiposUsuario] Error cargando permisos del rol:', err);
        }
    }

    function aplicarFiltrosPermisosFilas() {
        const modFiltro = (document.getElementById('filtroModuloPermisosFilas')?.value || '').toUpperCase().trim();
        document.querySelectorAll('#cuerpoTablaPermisosFilas tr[data-modulo]').forEach((tr) => {
            const modRow = (tr.dataset.modulo || '').toUpperCase();
            tr.dataset.riOculto = (!modFiltro || modRow === modFiltro) ? '0' : '1';
        });
        const grid = window.RetoIguana.obtenerDataGrid?.('gridPermisosFilas');
        if (grid) {
            grid.currentPage = 1;
            grid.refresh();
        }
    }

    function abrirModalEditarRol(ds) {
        document.getElementById('erCodigoDisplay').textContent = ds.codigoRol || '';
        document.getElementById('erCodigoRol').value = ds.codigoRol || '';
        document.getElementById('erNombre').value = ds.nombre || '';
        document.getElementById('erDescripcion').value = ds.descripcion || '';
        document.getElementById('erAmbito').value = ds.ambito || 'GLOBAL';
        document.getElementById('erJerarquia').value = ds.jerarquia || '40';
        document.getElementById('erActivo').checked = ds.activo !== '0';
        document.getElementById('modalEditarRol')?.classList.remove('hidden');
    }

    async function guardarEdicionRol(e) {
        e.preventDefault();
        const codigoRol = document.getElementById('erCodigoRol')?.value.trim();
        if (!codigoRol) return;
        const btn = document.getElementById('btnGuardarEditarRol');
        if (btn) btn.disabled = true;

        try {
            const { ok, data } = await window.RetoIguana.apiFetch(`/dashboard/rbac/roles/${encodeURIComponent(codigoRol)}`, {
                method: 'PUT',
                body: JSON.stringify({
                    nombre: document.getElementById('erNombre').value.trim(),
                    descripcion: document.getElementById('erDescripcion').value.trim(),
                    codigo_ambito: document.getElementById('erAmbito').value,
                    jerarquia: Number(document.getElementById('erJerarquia').value || 40),
                    activo: document.getElementById('erActivo').checked,
                }),
            });
            if (!ok || !data?.success) {
                throw new Error(data?.message || 'Error al actualizar el rol.');
            }
            document.getElementById('modalEditarRol')?.classList.add('hidden');
            await notificar(data.message || 'Rol actualizado correctamente.', 'success');
            shell()?.cargarModuloAsincrono?.('tipos-usuario');
        } catch (err) {
            notificar(err.message, 'error');
        } finally {
            if (btn) btn.disabled = false;
        }
    }

    function abrirModalPermiso(ds = null) {
        const codigoInput = document.getElementById('gpCodigoPermiso');
        if (ds && ds.codigoPermiso) {
            document.getElementById('gpTituloModal').textContent = 'Editar Permiso del Catálogo';
            codigoInput.value = ds.codigoPermiso;
            codigoInput.readOnly = true;
            document.getElementById('gpNombre').value = ds.nombre || '';
            document.getElementById('gpModulo').value = ds.modulo || 'SISTEMA';
            document.getElementById('gpAmbito').value = ds.ambito || 'GLOBAL';
            document.getElementById('gpDescripcion').value = ds.descripcion || '';
            document.getElementById('gpActivo').checked = ds.activo !== '0';
        } else {
            document.getElementById('gpTituloModal').textContent = 'Nuevo / Personalizar Permiso';
            codigoInput.value = '';
            codigoInput.readOnly = false;
            document.getElementById('gpNombre').value = '';
            document.getElementById('gpModulo').value = 'RBAC';
            document.getElementById('gpAmbito').value = 'GLOBAL';
            document.getElementById('gpDescripcion').value = '';
            document.getElementById('gpActivo').checked = true;
        }
        document.getElementById('modalGuardarPermiso')?.classList.remove('hidden');
    }

    async function guardarPermisoCatalogo(e) {
        e.preventDefault();
        const btn = document.getElementById('btnGuardarPermisoCatalogo');
        if (btn) btn.disabled = true;

        try {
            const { ok, data } = await window.RetoIguana.apiFetch('/dashboard/rbac/permisos', {
                method: 'POST',
                body: JSON.stringify({
                    codigo_permiso: document.getElementById('gpCodigoPermiso').value.trim().toLowerCase(),
                    nombre: document.getElementById('gpNombre').value.trim(),
                    modulo: document.getElementById('gpModulo').value.trim().toUpperCase(),
                    codigo_ambito: document.getElementById('gpAmbito').value,
                    descripcion: document.getElementById('gpDescripcion').value.trim(),
                    activo: document.getElementById('gpActivo').checked,
                }),
            });
            if (!ok || !data?.success) {
                throw new Error(data?.message || 'Error al guardar el permiso.');
            }
            document.getElementById('modalGuardarPermiso')?.classList.add('hidden');
            await notificar(data.message || 'Permiso guardado correctamente.', 'success');
            shell()?.cargarModuloAsincrono?.('tipos-usuario');
        } catch (err) {
            notificar(err.message, 'error');
        } finally {
            if (btn) btn.disabled = false;
        }
    }

    async function crearRolPersonalizado(e) {
        e.preventDefault();
        const form = document.getElementById('formCrearRolPersonalizado');
        const btn = document.getElementById('btnSubmitCrearRol');
        if (!form) return;
        if (btn) btn.disabled = true;

        try {
            const payload = Object.fromEntries(new FormData(form));
            const { ok, data } = await window.RetoIguana.apiFetch('/dashboard/rbac/roles', {
                method: 'POST',
                body: JSON.stringify(payload),
            });
            if (!ok || !data?.success) {
                throw new Error(data?.message || 'Error al crear rol personalizado.');
            }
            form.reset();
            await notificar(data.message || 'Rol personalizado creado.', 'success');
            shell()?.cargarModuloAsincrono?.('tipos-usuario');
        } catch (err) {
            notificar(err.message, 'error');
        } finally {
            if (btn) btn.disabled = false;
        }
    }

    async function guardarPermisosRolSeleccionado() {
        const select = document.getElementById('selectRolParaMatriz');
        const codigoRol = select?.value;
        if (!codigoRol) return;
        const btn = document.getElementById('btnGuardarPermisosMatriz');
        if (btn) btn.disabled = true;

        const seleccionados = Array.from(document.querySelectorAll('.checkbox-permiso-fila:checked')).map((cb) => cb.value);

        try {
            const { ok, data } = await window.RetoIguana.apiFetch(`/dashboard/rbac/roles/${encodeURIComponent(codigoRol)}/permisos`, {
                method: 'POST',
                body: JSON.stringify({ permisos: seleccionados }),
            });
            if (!ok || !data?.success) {
                throw new Error(data?.message || 'Error al guardar permisos del rol.');
            }
            await notificar(data.message || 'Permisos asignados exitosamente.', 'success');
            shell()?.cargarModuloAsincrono?.('tipos-usuario');
        } catch (err) {
            notificar(err.message, 'error');
        } finally {
            if (btn) btn.disabled = false;
        }
    }

    async function eliminarRolPersonalizado(codigoRol) {
        const okConf = await confirmar(`¿Eliminar el rol personalizado ${codigoRol}? Se revocarán sus asignaciones.`);
        if (!okConf) return;

        try {
            const { ok, data } = await window.RetoIguana.apiFetch(`/dashboard/rbac/roles/${encodeURIComponent(codigoRol)}`, {
                method: 'DELETE',
            });
            if (!ok || !data?.success) {
                throw new Error(data?.message || 'Error al eliminar el rol.');
            }
            await notificar(data.message || 'Rol eliminado exitosamente.', 'success');
            shell()?.cargarModuloAsincrono?.('tipos-usuario');
        } catch (err) {
            notificar(err.message, 'error');
        }
    }

    async function simularRol(codigoRol) {
        const confirmado = await confirmar(`¿Deseas simular la navegación institucional bajo el rol ${codigoRol}?`, 'Simulación de Perfil RBAC');
        if (!confirmado) return;

        try {
            const { ok, data } = await window.RetoIguana.apiFetch('/institucional/simular-perfil', {
                method: 'POST',
                body: JSON.stringify({ codigo_rol: codigoRol }),
            });
            if (ok && data?.success) {
                window.location.reload();
                return;
            }
            notificar(data?.message || 'Error al conmutar perfil.', 'error', 'Control de Accesos');
        } catch (err) {
            notificar(`Error de conexión: ${err.message}`, 'error');
        }
    }

    function onClickDelegado(e) {
        const target = e.target.closest('[data-accion]');
        if (!target || !rootEl?.contains(target)) return;
        const accion = target.dataset.accion;

        if (accion === 'tab-rol') return conmutarTab(target.dataset.tab || 'catalogo');
        if (accion === 'editar-rol') return abrirModalEditarRol(target.dataset);
        if (accion === 'configurar-permisos-rol') {
            conmutarTab('matriz');
            const sel = document.getElementById('selectRolParaMatriz');
            if (sel && target.dataset.codigoRol) {
                sel.value = target.dataset.codigoRol;
                cargarPermisosRol(target.dataset.codigoRol);
            }
            return;
        }
        if (accion === 'eliminar-rol') return eliminarRolPersonalizado(target.dataset.codigoRol);
        if (accion === 'cerrar-modal') return document.getElementById(target.dataset.modal)?.classList.add('hidden');
        if (accion === 'nuevo-permiso') return abrirModalPermiso(null);
        if (accion === 'editar-permiso') return abrirModalPermiso(target.dataset);
        if (accion === 'marcar-todos-permisos') {
            const estado = target.dataset.estado === '1';
            document.querySelectorAll('#cuerpoTablaPermisosFilas tr:not(.hidden) .checkbox-permiso-fila').forEach((cb) => {
                cb.checked = estado;
            });
            return;
        }
        if (accion === 'guardar-permisos-rol') return guardarPermisosRolSeleccionado();
        if (accion === 'simular-rol') return simularRol(target.dataset.codigoRol);
    }

    const TiposUsuario = { simularRol };
    window.RetoIguana.TiposUsuario = TiposUsuario;
    window.simularRol = simularRol;

    const svcShell = shell();
    if (svcShell) {
        svcShell.registrarModulo('tipos-usuario', {
            mount() {
                rootEl = document.getElementById('moduloRolesYPermisos');
                if (!rootEl) return;

                rootEl.addEventListener('click', onClickDelegado);
                document.getElementById('formCrearRolPersonalizado')?.addEventListener('submit', crearRolPersonalizado);
                document.getElementById('formEditarRol')?.addEventListener('submit', guardarEdicionRol);
                document.getElementById('formGuardarPermiso')?.addEventListener('submit', guardarPermisoCatalogo);
                document.getElementById('selectRolParaMatriz')?.addEventListener('change', (ev) => cargarPermisosRol(ev.target.value));
                document.getElementById('filtroModuloPermisosFilas')?.addEventListener('change', aplicarFiltrosPermisosFilas);
            },
            unmount() {
                if (rootEl) rootEl.removeEventListener('click', onClickDelegado);
                rootEl = null;
            },
        });
    }
})(window, document);
