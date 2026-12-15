/**
 * Módulo de Gestión Integral de Convocatorias y Fases (CRUD + Activación + Planteles)
 * Reto Iguana ITNN — CSP strict modular ES6 controller.
 */
(function (window, document) {
    'use strict';

    window.RetoIguana = window.RetoIguana || {};

    function getBaseUrl() {
        return (window.BASE_URL || '').replace(/\/+$/, '');
    }

    function getCsrfToken() {
        return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    }

    function notificar(mensaje, tipo = 'info', titulo = 'Convocatorias') {
        if (typeof window.appAlert === 'function') {
            window.appAlert(mensaje, tipo, titulo);
        }
    }

    function abrirModal(id) {
        const modal = document.getElementById(id);
        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }
    }

    function cerrarModal(id) {
        const modal = document.getElementById(id);
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    }

    function cargarConvocatoriaEnModalEditar(conv) {
        if (!conv) return;
        const setVal = (id, v) => {
            const el = document.getElementById(id);
            if (el) el.value = v ?? '';
        };
        setVal('edit_conv_codigo', conv.codigo_convocatoria || '');
        setVal('edit_conv_codigo_label', conv.codigo_convocatoria || '');
        setVal('edit_conv_nombre', conv.nombre || '');
        setVal('edit_conv_anio', conv.anio || new Date().getFullYear());
        setVal('edit_conv_periodo', conv.periodo || '');
        setVal('edit_conv_lema', conv.lema || '');
        setVal('edit_conv_sede_campus', conv.sede_campus || '');
        setVal('edit_conv_inicio_inscripcion', (conv.fecha_inicio_inscripcion || '').slice(0, 10));
        setVal('edit_conv_cierre_inscripcion', (conv.fecha_cierre_inscripcion || '').slice(0, 10));
        setVal('edit_conv_fecha_evento', (conv.fecha_evento || '').slice(0, 10));
        setVal('edit_conv_objetivo_general', conv.objetivo_general || '');

        const chkPermite = document.getElementById('edit_conv_permite_registro');
        if (chkPermite) chkPermite.checked = Number(conv.permite_registro ?? 1) === 1;
        const chkActivo = document.getElementById('edit_conv_activo');
        if (chkActivo) chkActivo.checked = Number(conv.activo ?? 0) === 1;

        abrirModal('modalEditarConvocatoria');
    }

    function recargarVistaConvocatorias(params = {}) {
        if (typeof window.cargarModuloAsincrono === 'function') {
            window.cargarModuloAsincrono('fases-convocatoria', params);
        } else {
            window.location.reload();
        }
    }

    async function conmutarFaseConvocatoria(codConv, codFase, nuevoEstado) {
        const accion = nuevoEstado ? 'ACTIVAR' : 'DESACTIVAR';
        if (typeof window.appConfirm === 'function') {
            const ok = await window.appConfirm(
                `¿Deseas ${accion} la fase ${codFase} de la convocatoria?\nEsto afectará inmediatamente las pantallas de los participantes.`,
                `${accion} Fase ${codFase}`
            );
            if (!ok) return;
        }

        try {
            const res = await fetch(`${getBaseUrl()}/institucional/convocatoria/fases/conmutar`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin',
                body: JSON.stringify({
                    codigo_convocatoria: codConv,
                    codigo_fase: codFase,
                    activa: Number(nuevoEstado) === 1
                })
            });
            const data = await res.json().catch(() => null);
            if (!res.ok || !data || !data.success) {
                throw new Error(data?.message || 'Error al actualizar la fase.');
            }
            const tieneGen = typeof data.examenes_generados === 'number';
            const tipoAviso = tieneGen && Array.isArray(data.pendientes_por_deficit) && data.pendientes_por_deficit.length > 0
                ? 'warning'
                : 'success';
            notificar(data.message, tipoAviso, 'Fase Actualizada');
            recargarVistaConvocatorias({ codigo_convocatoria: codConv, conv_tab: 'fases' });
        } catch (err) {
            notificar(err.message || 'No se pudo actualizar la fase.', 'error', 'Error');
        }
    }

    async function guardarParametrosConvocatoriaForm(e) {
        e.preventDefault();
        const form = document.getElementById('formParametrosConvocatoria');
        const btn = document.getElementById('btnGuardarParametrosConv');
        if (!form || !btn) return;

        btn.disabled = true;
        btn.textContent = 'Guardando...';
        try {
            const res = await fetch(`${getBaseUrl()}/institucional/convocatoria/parametros/guardar`, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin',
                body: new FormData(form)
            });
            const data = await res.json();
            if (!res.ok || !data.success) {
                throw new Error(data.message || 'Error al guardar los parámetros.');
            }
            notificar(data.message, 'success', 'Parámetros Guardados');
            const cod = form.querySelector('input[name="codigo_convocatoria"]')?.value || '';
            recargarVistaConvocatorias(cod ? { codigo_convocatoria: cod } : {});
        } catch (err) {
            notificar(err.message || 'No se pudieron guardar los parámetros.', 'error', 'Error');
        } finally {
            btn.disabled = false;
            btn.textContent = 'Guardar Parámetros';
        }
    }

    function cargarSeccionEnFormulario(sec) {
        if (!sec) return;
        const setVal = (id, val) => {
            const el = document.getElementById(id);
            if (el) el.value = val ?? '';
        };
        setVal('sec_codigo_seccion', sec.codigo_seccion || '');
        setVal('sec_codigo_tipo_seccion', sec.codigo_tipo_seccion || 'BASES');
        setVal('sec_orden', sec.orden_seccion || 1);
        setVal('sec_titulo', sec.titulo_seccion || '');
        setVal('sec_codigo_bloque', sec.codigo_bloque || '');
        setVal('sec_subtitulo', sec.subtitulo || sec.titulo_seccion || '');
        setVal('sec_contenido_texto', sec.contenido_texto || '');
        const chk = document.getElementById('sec_activo');
        if (chk) chk.checked = Number(sec.seccion_activa ?? 1) === 1;
        const heading = document.getElementById('tituloEditorSeccionConv');
        if (heading) heading.textContent = `Editando sección ${sec.codigo_seccion || ''}`;
        document.getElementById('editorSeccionConvocatoriaCard')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    function prepararNuevaSeccion(modo = false) {
        const setVal = (id, val) => {
            const el = document.getElementById(id);
            if (el) el.value = val ?? '';
        };
        const root = document.getElementById('seccionFasesConvocatoria');
        const codConv = root?.dataset.codigoConvActiva || 'CONV2027';
        if (modo === true || modo === 'CASOS_NO_PREVISTOS') {
            setVal('sec_codigo_seccion', 'SEC-17-CASOS-NO-PREVISTOS');
            setVal('sec_codigo_tipo_seccion', 'CASOS_NO_PREVISTOS');
            setVal('sec_orden', 17);
            setVal('sec_titulo', '17. Casos No Previstos y Disposiciones Finales');
            setVal('sec_codigo_bloque', 'BLQ-17-COMITE-RESUELVE');
            setVal('sec_subtitulo', 'Resolución Definitiva por el Comité Académico y Comité Organizador');
            setVal(
                'sec_contenido_texto',
                'Todo caso no previsto en la presente convocatoria, así como cualquier situación académica, técnica o administrativa extraordinaria que se presente durante el certamen, será resuelto de manera definitiva e inapelable por el Comité Académico y el Comité Organizador del Instituto Tecnológico del Norte de Nayarit (ITNN).'
            );
        } else if (modo === 'INDICACIONES') {
            const codClean = codConv.replace(/[^A-Za-z0-9]/g, '').toUpperCase();
            setVal('sec_codigo_seccion', `SEC-${codClean}-INDICACIONES`.slice(0, 40));
            setVal('sec_codigo_tipo_seccion', 'INDICACIONES');
            setVal('sec_orden', 2);
            setVal('sec_titulo', 'Indicaciones Generales y Logística Operativa');
            setVal('sec_codigo_bloque', `BLQ-SEC-${codClean}-INDICACIONES`.slice(0, 50));
            setVal('sec_subtitulo', 'Disposiciones operativas e instrucciones para planteles y sustentantes');
            setVal('sec_contenido_texto', document.getElementById('conv_indicaciones_generales')?.value || '');
        } else {
            setVal('sec_codigo_seccion', '');
            setVal('sec_codigo_tipo_seccion', 'BASES');
            setVal('sec_titulo', '');
            setVal('sec_codigo_bloque', '');
            setVal('sec_subtitulo', '');
            setVal('sec_contenido_texto', '');
        }
        const chk = document.getElementById('sec_activo');
        if (chk) chk.checked = true;
        const heading = document.getElementById('tituloEditorSeccionConv');
        if (heading) {
            heading.textContent = (modo === true || modo === 'CASOS_NO_PREVISTOS')
                ? 'Cláusula de Casos No Previstos'
                : (modo === 'INDICACIONES' ? 'Indicaciones Generales de la Convocatoria' : 'Nueva Sección Normativa');
        }
        document.getElementById('editorSeccionConvocatoriaCard')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    function cargarHitoEnModalEditar(hito) {
        const root = document.getElementById('seccionFasesConvocatoria');
        const setVal = (id, v) => {
            const el = document.getElementById(id);
            if (el) el.value = v ?? '';
        };
        const esNuevo = !hito || !hito.codigo_hito;
        setVal('edit_hito_conv', hito?.codigo_convocatoria || root?.dataset.codigoConvActiva || '');
        setVal('edit_hito_codigo', hito?.codigo_hito || '');
        setVal('edit_hito_orden', hito?.orden || 1);
        setVal('edit_hito_fecha_texto', hito?.fecha_texto || '');
        setVal('edit_hito_inicio', formatearDatetimeLocal(hito?.fecha_inicio));
        setVal('edit_hito_fin', formatearDatetimeLocal(hito?.fecha_fin));
        setVal('edit_hito_actividad', hito?.actividad || '');
        setVal('edit_hito_sede', hito?.sede_canal || '');
        const heading = document.getElementById('tituloModalEditarHito');
        if (heading) heading.textContent = esNuevo ? 'Agregar Hito al Calendario' : `Editar Hito ${hito.codigo_hito}`;
        abrirModal('modalEditarHito');
    }

    async function guardarHitoConvocatoriaForm(e) {
        e.preventDefault();
        const form = document.getElementById('formEditarHito');
        const btn = document.getElementById('btnGuardarHitoConv');
        if (!form || !btn) return;

        const payload = Object.fromEntries(new FormData(form).entries());
        btn.disabled = true;
        btn.textContent = 'Guardando...';
        try {
            const res = await fetch(`${getBaseUrl()}/institucional/convocatoria/hitos/guardar`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin',
                body: JSON.stringify(payload)
            });
            const data = await res.json().catch(() => null);
            if (!res.ok || !data?.success) {
                throw new Error(data?.message || 'No se pudo guardar el hito del calendario.');
            }
            cerrarModal('modalEditarHito');
            notificar(data.message, 'success', 'Calendario Actualizado');
            recargarVistaConvocatorias({ codigo_convocatoria: payload.codigo_convocatoria || '', conv_tab: 'fases' });
        } catch (err) {
            notificar(err.message || 'No se pudo guardar el hito del calendario.', 'error', 'Error');
        } finally {
            btn.disabled = false;
            btn.textContent = 'Guardar Hito';
        }
    }

    async function guardarSeccionConvocatoriaForm(e) {
        e.preventDefault();
        const form = document.getElementById('formSeccionConvocatoria');
        const btn = document.getElementById('btnGuardarSeccionConv');
        if (!form || !btn) return;

        const payload = Object.fromEntries(new FormData(form).entries());
        payload.activo = Boolean(document.getElementById('sec_activo')?.checked);

        btn.disabled = true;
        btn.textContent = 'Guardando...';
        try {
            const res = await fetch(`${getBaseUrl()}/institucional/convocatoria/secciones/guardar`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin',
                body: JSON.stringify(payload)
            });
            const data = await res.json().catch(() => null);
            if (!res.ok || !data?.success) {
                const detalle = data?.errors ? Object.values(data.errors).flat().join(' ') : '';
                throw new Error((data?.message || 'No se pudo guardar la sección normativa.') + (detalle ? ' ' + detalle : ''));
            }
            notificar(data.message, 'success', 'Sección Guardada');
            recargarVistaConvocatorias({ codigo_convocatoria: payload.codigo_convocatoria || '', conv_tab: 'bases' });
        } catch (err) {
            notificar(err.message || 'No se pudo guardar la sección normativa.', 'error', 'Error');
        } finally {
            btn.disabled = false;
            btn.textContent = 'Guardar Sección Normativa';
        }
    }

    async function crearNuevaConvocatoria(e) {
        e.preventDefault();
        const form = document.getElementById('formNuevaConvocatoria');
        const btn = document.getElementById('btnCrearNuevaConvocatoria');
        if (!form || !btn) return;

        const payload = Object.fromEntries(new FormData(form).entries());
        payload.activar = Boolean(form.querySelector('input[name="activar"]')?.checked);
        payload.permite_registro = Boolean(form.querySelector('input[name="permite_registro"]')?.checked ?? true);

        btn.disabled = true;
        btn.textContent = 'Creando...';
        try {
            const res = await fetch(`${getBaseUrl()}/institucional/convocatorias/crear`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin',
                body: JSON.stringify(payload)
            });
            const data = await res.json();
            if (!res.ok || !data.success) {
                const detalle = data.errors ? Object.values(data.errors).flat().join(' ') : '';
                throw new Error((data.message || 'Error') + (detalle ? ' ' + detalle : ''));
            }
            cerrarModal('modalNuevaConvocatoria');
            notificar(data.message, 'success', 'Convocatoria Creada');
            recargarVistaConvocatorias({ codigo_convocatoria: payload.codigo_convocatoria?.toUpperCase() || '' });
        } catch (err) {
            notificar(err.message || 'No se pudo crear la convocatoria.', 'error', 'Error');
        } finally {
            btn.disabled = false;
            btn.textContent = 'Crear Convocatoria';
        }
    }

    async function actualizarConvocatoriaForm(e) {
        e.preventDefault();
        const form = document.getElementById('formEditarConvocatoria');
        const btn = document.getElementById('btnActualizarConvocatoria');
        if (!form || !btn) return;

        const payload = Object.fromEntries(new FormData(form).entries());
        payload.permite_registro = Boolean(document.getElementById('edit_conv_permite_registro')?.checked);
        payload.activo = Boolean(document.getElementById('edit_conv_activo')?.checked);

        btn.disabled = true;
        btn.textContent = 'Actualizando...';
        try {
            const res = await fetch(`${getBaseUrl()}/institucional/convocatorias/actualizar`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin',
                body: JSON.stringify(payload)
            });
            const data = await res.json();
            if (!res.ok || !data.success) {
                const detalle = data.errors ? Object.values(data.errors).flat().join(' ') : '';
                throw new Error((data.message || 'Error') + (detalle ? ' ' + detalle : ''));
            }
            cerrarModal('modalEditarConvocatoria');
            notificar(data.message, 'success', 'Convocatoria Actualizada');
            recargarVistaConvocatorias({ codigo_convocatoria: payload.codigo_convocatoria || '' });
        } catch (err) {
            notificar(err.message || 'No se pudo actualizar la convocatoria.', 'error', 'Error');
        } finally {
            btn.disabled = false;
            btn.textContent = 'Guardar Cambios';
        }
    }

    function formatearDatetimeLocal(valor) {
        if (!valor) return '';
        const limpio = String(valor).trim().replace(' ', 'T');
        return limpio.length >= 16 ? limpio.slice(0, 16) : limpio;
    }

    function cargarFaseEnModalEditar(fase) {
        const val = (id, v) => {
            const el = document.getElementById(id);
            if (el) el.value = v ?? '';
        };
        val('edit_fase_conv', fase.codigo_convocatoria);
        val('edit_fase_codigo', fase.codigo_fase);
        val('edit_fase_nombre', fase.nombre);
        val('edit_fase_modalidad', fase.modalidad);
        val('edit_fase_sede', fase.sede);
        val('edit_fase_inicio', formatearDatetimeLocal(fase.fecha_inicio));
        val('edit_fase_fin', formatearDatetimeLocal(fase.fecha_fin));
        val('edit_fase_descripcion', fase.descripcion);
        val('edit_fase_regla', fase.regla_clave);
        const chkAct = document.getElementById('edit_fase_activa');
        if (chkAct) chkAct.checked = Boolean(Number(fase.activa ?? 1));
        abrirModal('modalEditarFase');
    }

    async function actualizarFaseForm(e) {
        e.preventDefault();
        const form = document.getElementById('formEditarFase');
        const btn = document.getElementById('btnGuardarFaseEditada');
        if (!form || !btn) return;

        const payload = Object.fromEntries(new FormData(form).entries());
        payload.activa = Boolean(document.getElementById('edit_fase_activa')?.checked);

        btn.disabled = true;
        btn.textContent = 'Guardando...';
        try {
            const res = await fetch(`${getBaseUrl()}/institucional/convocatoria/fases/actualizar`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin',
                body: JSON.stringify(payload)
            });
            const data = await res.json();
            if (!res.ok || !data.success) {
                throw new Error(data.message || 'No se pudo actualizar la fase.');
            }
            cerrarModal('modalEditarFase');
            const tieneGen = typeof data.examenes_generados === 'number';
            const tipoAviso = tieneGen && Array.isArray(data.pendientes_por_deficit) && data.pendientes_por_deficit.length > 0
                ? 'warning'
                : 'success';
            notificar(data.message, tipoAviso, 'Fase Actualizada');
            recargarVistaConvocatorias({ codigo_convocatoria: payload.codigo_convocatoria || '', conv_tab: 'fases' });
        } catch (err) {
            notificar(err.message || 'No se pudo actualizar la fase.', 'error', 'Error');
        } finally {
            btn.disabled = false;
            btn.textContent = 'Guardar Fase';
        }
    }

    async function activarConvocatoriaEnPortal(codigoConv) {
        if (typeof window.appConfirm === 'function') {
            const ok = await window.appConfirm(
                `¿Publicar ${codigoConv} como la convocatoria activa en el Landing Home y plataforma?`,
                'Activar Convocatoria'
            );
            if (!ok) return;
        }
        try {
            const res = await fetch(`${getBaseUrl()}/institucional/convocatorias/activar`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin',
                body: JSON.stringify({ codigo_convocatoria: codigoConv })
            });
            const data = await res.json();
            if (!res.ok || !data.success) throw new Error(data.message || 'Error al activar convocatoria.');
            notificar(data.message, 'success', 'Portal Actualizado');
            recargarVistaConvocatorias({ codigo_convocatoria: codigoConv });
        } catch (err) {
            notificar(err.message || 'Error al activar convocatoria.', 'error', 'Error');
        }
    }

    async function generarExamenesPendientesConv(codigoConv, btn) {
        if (btn) {
            btn.disabled = true;
        }
        try {
            const res = await fetch(`${getBaseUrl()}/dashboard/fases/generar-examenes-pendientes`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin',
                body: JSON.stringify({ codigo_convocatoria: codigoConv })
            });
            const data = await res.json().catch(() => null);
            if (!res.ok || !data?.success) {
                throw new Error(data?.message || 'No fue posible generar los exámenes pendientes.');
            }
            const hayDeficits = Array.isArray(data.pendientes_por_deficit) && data.pendientes_por_deficit.length > 0;
            notificar(data.message, hayDeficits ? 'warning' : 'success', 'Generación de Exámenes');
            recargarVistaConvocatorias({ codigo_convocatoria: codigoConv, conv_tab: 'fases' });
        } catch (err) {
            notificar(err.message || 'Error al generar exámenes pendientes.', 'error', 'Error');
        } finally {
            if (btn) {
                btn.disabled = false;
            }
        }
    }

    async function inscribirPlantelEnConvocatoria(codigoConv) {
        const clavePlantel = document.getElementById('convPlantelClave')?.value || '';
        const cuota = Number(document.getElementById('cuotaMaxPlantelConv')?.value || 30);
        if (!clavePlantel) {
            return notificar('Busca y selecciona un plantel EMS primero.', 'warning', 'Validación');
        }
        try {
            const res = await fetch(`${getBaseUrl()}/institucional/convocatorias/inscribir-plantel`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin',
                body: JSON.stringify({ codigo_convocatoria: codigoConv, clave_plantel: clavePlantel, cuota_alumnos_max: cuota })
            });
            const data = await res.json();
            if (!res.ok || !data.success) throw new Error(data.message || 'Error al incorporar plantel.');
            notificar(data.message, 'success', 'Plantel Incorporado');
        } catch (err) {
            notificar(err.message || 'Error al incorporar plantel.', 'error', 'Error');
        }
    }

    function mountConvocatorias() {
        const root = document.getElementById('seccionFasesConvocatoria');
        if (!root || root.dataset.bound === '1') return;
        root.dataset.bound = '1';

        const host = document.getElementById('buscadorPlantelConvHost');
        const hiddenClave = document.getElementById('convPlantelClave');
        if (host && hiddenClave && typeof window.RetoIguana?.montarBuscadorPlantel === 'function') {
            window.RetoIguana.montarBuscadorPlantel(host, {
                placeholder: 'Buscar CCT o nombre del plantel EMS...',
                onSelect: (pl) => {
                    hiddenClave.value = pl?.clave_plantel || '';
                }
            });
        }

        const selConv = document.getElementById('selectorConvocatoriaActiva');
        if (selConv) {
            selConv.addEventListener('change', () => {
                recargarVistaConvocatorias({ codigo_convocatoria: selConv.value, conv_tab: 'parametros' });
            });
        }

        document.getElementById('formParametrosConvocatoria')?.addEventListener('submit', guardarParametrosConvocatoriaForm);
        document.getElementById('formNuevaConvocatoria')?.addEventListener('submit', crearNuevaConvocatoria);
        document.getElementById('formEditarConvocatoria')?.addEventListener('submit', actualizarConvocatoriaForm);
        document.getElementById('formEditarFase')?.addEventListener('submit', actualizarFaseForm);
        document.getElementById('formEditarHito')?.addEventListener('submit', guardarHitoConvocatoriaForm);
        document.getElementById('formSeccionConvocatoria')?.addEventListener('submit', guardarSeccionConvocatoriaForm);

        root.addEventListener('click', async (ev) => {
            const tabBtn = ev.target.closest('[data-conv-tab]');
            if (tabBtn) {
                const tab = tabBtn.dataset.convTab;
                root.dataset.convTab = tab;
                const mapPanel = {
                    parametros: 'panelConvTabParametros',
                    fases: 'panelConvTabFases',
                    planteles: 'panelConvTabPlanteles',
                    bases: 'panelConvTabBases'
                };
                Object.entries(mapPanel).forEach(([k, id]) => {
                    document.getElementById(id)?.classList.toggle('hidden', k !== tab);
                });
                root.querySelectorAll('#convocatoriaWizardTabs [data-conv-tab]').forEach((b) => {
                    const activo = b.dataset.convTab === tab;
                    b.setAttribute('aria-selected', activo ? 'true' : 'false');
                    b.className = 'conv-wiz-tab bs-tab whitespace-nowrap ' + (activo ? 'bs-tab-active' : 'bs-tab-inactive');
                });
                return;
            }

            const btn = ev.target.closest('[data-accion-convocatoria]');
            if (!btn) return;
            const acc = btn.dataset.accionConvocatoria;
            if (acc === 'nueva') {
                abrirModal('modalNuevaConvocatoria');
            } else if (acc === 'cerrar-nueva') {
                cerrarModal('modalNuevaConvocatoria');
            } else if (acc === 'cerrar-editar') {
                cerrarModal('modalEditarConvocatoria');
            } else if (acc === 'cerrar-editar-fase') {
                cerrarModal('modalEditarFase');
            } else if (acc === 'cerrar-editar-hito') {
                cerrarModal('modalEditarHito');
            } else if (acc === 'nuevo-hito') {
                cargarHitoEnModalEditar({ codigo_convocatoria: btn.dataset.conv || root.dataset.codigoConvActiva || '' });
            } else if (acc === 'editar-hito') {
                try {
                    const hito = JSON.parse(btn.dataset.hitoJson || '{}');
                    cargarHitoEnModalEditar(hito);
                } catch (_e) {
                    // JSON invalido ignorado
                }
            } else if (acc === 'seleccionar-conv' || acc === 'editar-parametros-inline') {
                const codTarget = btn.dataset.codigo || '';
                if (codTarget && codTarget === root.dataset.codigoConvActiva) {
                    const tabParam = root.querySelector('[data-conv-tab="parametros"]');
                    if (tabParam) tabParam.click();
                    document.getElementById('panelConvTabParametros')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                } else {
                    recargarVistaConvocatorias({ codigo_convocatoria: codTarget, conv_tab: 'parametros' });
                }
            } else if (acc === 'sincronizar-fechas') {
                btn.disabled = true;
                try {
                    const res = await fetch(`${getBaseUrl()}/institucional/convocatoria/fases/sincronizar-fechas`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': getCsrfToken(),
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        credentials: 'same-origin',
                        body: JSON.stringify({ codigo_convocatoria: btn.dataset.codigo || root.dataset.codigoConvActiva || '' })
                    });
                    const data = await res.json().catch(() => null);
                    if (!res.ok || !data?.success) throw new Error(data?.message || 'Error al sincronizar fases por fecha.');
                    notificar(data.message, 'success', 'Fases Sincronizadas');
                    recargarVistaConvocatorias({ codigo_convocatoria: btn.dataset.codigo || '', conv_tab: 'fases' });
                } catch (err) {
                    btn.disabled = false;
                    notificar(err.message || 'No se pudieron sincronizar las fases.', 'error', 'Error');
                }
            } else if (acc === 'editar-fase') {
                try {
                    const fase = JSON.parse(btn.dataset.faseJson || '{}');
                    cargarFaseEnModalEditar(fase);
                } catch (_e) {
                    // JSON invalido ignorado
                }
            } else if (acc === 'editar-seccion') {
                try {
                    const sec = JSON.parse(btn.dataset.seccionJson || '{}');
                    cargarSeccionEnFormulario(sec);
                } catch (_e) {
                    // JSON invalido ignorado
                }
            } else if (acc === 'nueva-seccion') {
                prepararNuevaSeccion(false);
            } else if (acc === 'editar-indicaciones') {
                const btnInd = root.querySelector('[data-accion-convocatoria="editar-seccion"][data-seccion-json*="INDICACIONES"]');
                if (btnInd) {
                    try {
                        cargarSeccionEnFormulario(JSON.parse(btnInd.dataset.seccionJson || '{}'));
                        return;
                    } catch (_e) {}
                }
                prepararNuevaSeccion('INDICACIONES');
            } else if (acc === 'nueva-casos-no-previstos') {
                const btnCasos = root.querySelector('[data-accion-convocatoria="editar-seccion"][data-seccion-json*="SEC-17-CASOS-NO-PREVISTOS"]');
                if (btnCasos) {
                    try {
                        cargarSeccionEnFormulario(JSON.parse(btnCasos.dataset.seccionJson || '{}'));
                        return;
                    } catch (_e) {}
                }
                prepararNuevaSeccion(true);
            } else if (acc === 'editar') {
                try {
                    const conv = JSON.parse(btn.dataset.conv || '{}');
                    cargarConvocatoriaEnModalEditar(conv);
                } catch (_e) {
                    // JSON invalido ignorado
                }
            } else if (acc === 'activar') {
                activarConvocatoriaEnPortal(btn.dataset.codigo || '');
            } else if (acc === 'conmutar-fase') {
                conmutarFaseConvocatoria(btn.dataset.conv || '', btn.dataset.fase || '', Number(btn.dataset.estado || 0));
            } else if (acc === 'generar-examenes-pendientes') {
                generarExamenesPendientesConv(btn.dataset.conv || root.dataset.codigoConvActiva || '', btn);
            } else if (acc === 'inscribir-plantel') {
                inscribirPlantelEnConvocatoria(btn.dataset.conv || '');
            }
        });
    }

    if (window.RetoIguana?.DashboardShell?.registrarModulo) {
        window.RetoIguana.DashboardShell.registrarModulo('fases-convocatoria', { mount: mountConvocatorias });
        window.RetoIguana.DashboardShell.registrarModulo('convocatorias', { mount: mountConvocatorias });
        window.RetoIguana.DashboardShell.registrarModulo('cronograma', { mount: mountConvocatorias });
    }

    document.addEventListener('click', (ev) => {
        const enlace = ev.target.closest('a[data-ir-edicion-convocatoria]');
        if (!enlace || typeof window.cargarModuloAsincrono !== 'function') return;
        ev.preventDefault();
        window.cargarModuloAsincrono('fases-convocatoria', {
            conv_tab: 'bases',
            codigo_convocatoria: enlace.dataset.codigoConv || ''
        });
    });

    if (document.readyState === 'complete' || document.readyState === 'interactive') {
        setTimeout(mountConvocatorias, 50);
    } else {
        document.addEventListener('DOMContentLoaded', mountConvocatorias);
    }
})(window, document);
