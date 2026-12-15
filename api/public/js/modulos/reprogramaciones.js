/**
 * @fileoverview Ventanas Diferidas y Reprogramaciones por Contingencia - Reto Iguana ITNN (PLA-152 / PLA-153)
 * @module RetoIguana/Reprogramaciones
 */
(function (window, document) {
    'use strict';

    window.RetoIguana = window.RetoIguana || {};

    var ORDEN_TABS_MODAL = ['alcance', 'detalles', 'evidencias'];
    var MAX_EVIDENCIAS = 5;
    var MAX_BYTES_EVIDENCIA = 5 * 1024 * 1024;
    var MIMES_PERMITIDOS = ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'];
    var EXTS_PERMITIDAS = ['.pdf', '.jpg', '.jpeg', '.png', '.webp'];

    function textoEstadoAmigable(codigo) {
        var norm = String(codigo || '').toUpperCase().trim();
        if (norm === 'EN_REVISION') return 'En revisión';
        if (norm === 'APROBADA') return 'Aprobada';
        if (norm === 'RECHAZADA') return 'Rechazada';
        if (norm === 'SOLICITADA') return 'Solicitada';
        return norm || 'Sin estado';
    }

    function claseBadgeEstado(codigo) {
        var norm = String(codigo || '').toUpperCase().trim();
        if (norm === 'APROBADA') return 'ri-badge ri-badge-accent';
        if (norm === 'RECHAZADA') return 'ri-badge ri-badge-danger';
        if (norm === 'EN_REVISION') return 'ri-badge ri-badge-primary';
        return 'ri-badge ri-badge-gold';
    }

    function formatearTamano(bytes) {
        var n = Number(bytes || 0);
        if (n >= 1024 * 1024) {
            return (n / (1024 * 1024)).toFixed(2) + ' MB';
        }
        return Math.max(1, Math.round(n / 1024)) + ' KB';
    }

    function limpiarNodo(el) {
        if (!el) return;
        while (el.firstChild) {
            el.removeChild(el.firstChild);
        }
    }

    function crearBadge(texto, clase) {
        var span = document.createElement('span');
        span.className = clase || 'ri-badge ri-badge-muted';
        span.textContent = texto;
        return span;
    }

    function cambiarTabPrincipal(mod, tabName) {
        var panelVen = mod.querySelector('#panelReprogVentanas');
        var panelSol = mod.querySelector('#panelReprogSolicitudes');
        if (panelVen) panelVen.classList.toggle('hidden', tabName !== 'ventanas');
        if (panelSol) panelSol.classList.toggle('hidden', tabName !== 'solicitudes');

        mod.querySelectorAll('.reprog-main-tab').forEach(function (btn) {
            var activo = btn.getAttribute('data-reprog-tab') === tabName;
            btn.setAttribute('aria-selected', activo ? 'true' : 'false');
            btn.classList.toggle('bs-tab-active', activo);
            btn.classList.toggle('bs-tab-inactive', !activo);
        });

        var gridId = tabName === 'solicitudes' ? 'gridReprogramaciones' : 'gridVentanasEje';
        window.RetoIguana?.obtenerDataGrid?.(gridId)?.refresh?.();
    }

    function cambiarTabModal(mod, tabName) {
        var tabActual = ORDEN_TABS_MODAL.includes(tabName) ? tabName : 'alcance';
        mod.dataset.modalReprogTabActual = tabActual;

        var pAlc = mod.querySelector('#panelModalReprogAlcance');
        var pDet = mod.querySelector('#panelModalReprogDetalles');
        var pEvi = mod.querySelector('#panelModalReprogEvidencias');
        var btnPrev = mod.querySelector('#btnModalReprogPrev');
        var btnNext = mod.querySelector('#btnModalReprogNext');
        var btnSub = mod.querySelector('#btnEnviarSolicitudReprog');

        if (pAlc) pAlc.classList.toggle('hidden', tabActual !== 'alcance');
        if (pDet) pDet.classList.toggle('hidden', tabActual !== 'detalles');
        if (pEvi) pEvi.classList.toggle('hidden', tabActual !== 'evidencias');

        var esPrimero = tabActual === 'alcance';
        var esUltimo = tabActual === 'evidencias';

        if (btnPrev) btnPrev.classList.toggle('hidden', esPrimero);
        if (btnNext) btnNext.classList.toggle('hidden', esUltimo);
        if (btnSub) {
            btnSub.classList.toggle('hidden', !esUltimo);
            btnSub.classList.toggle('inline-flex', esUltimo);
        }

        mod.querySelectorAll('.modal-reprog-tab').forEach(function (btn) {
            var activo = btn.getAttribute('data-modal-reprog-tab') === tabActual;
            btn.setAttribute('aria-selected', activo ? 'true' : 'false');
            btn.classList.toggle('bs-tab-active', activo);
            btn.classList.toggle('bs-tab-inactive', !activo);
        });
    }

    function archivoEsPermitido(file) {
        var nombre = String(file.name || '').toLowerCase();
        var mime = String(file.type || '').toLowerCase();
        var extValida = EXTS_PERMITIDAS.some(function (ext) { return nombre.endsWith(ext); });
        var mimeValido = mime === '' || MIMES_PERMITIDOS.includes(mime);
        return extValida && mimeValido;
    }

    function init(root) {
        var scope = root || document;
        var mod = scope.querySelector('#moduloReprogramacionesVentanas') || document.getElementById('moduloReprogramacionesVentanas');
        if (!mod || mod.dataset.riReprogBound === '1') return;
        mod.dataset.riReprogBound = '1';

        var base = (window.BASE_URL || '').replace(/\/+$/, '');
        var csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
        var codigoConvocatoria = mod.getAttribute('data-convocatoria') || 'CONV2027';
        var archivosSeleccionados = [];

        // 1. Nav-Tabs principales (Ventanas vs Solicitudes)
        mod.querySelectorAll('.reprog-main-tab').forEach(function (btn) {
            btn.addEventListener('click', function () {
                cambiarTabPrincipal(mod, btn.getAttribute('data-reprog-tab') || 'ventanas');
            });
        });

        // 2. Modal Nueva Solicitud: abrir / cerrar / wizard 3 tabs
        var modal = mod.querySelector('#modalSolicitarReprogContingencia');
        var formSolicitar = mod.querySelector('#formSolicitarReprog');
        var inputEvidencias = mod.querySelector('#repEvidencias');
        var listaPreviewEvidencias = mod.querySelector('#listaPreviewEvidencias');

        var renderizarPreviewEvidencias = function () {
            if (!listaPreviewEvidencias) return;
            limpiarNodo(listaPreviewEvidencias);

            if (archivosSeleccionados.length === 0) {
                var liVacio = document.createElement('li');
                liVacio.className = 'text-slate-500 dark:text-slate-400 italic';
                liVacio.textContent = 'Aún no has seleccionado archivos adjuntos (opcional).';
                listaPreviewEvidencias.appendChild(liVacio);
                return;
            }

            archivosSeleccionados.forEach(function (file, idx) {
                var li = document.createElement('li');
                li.className = 'flex items-center justify-between gap-2 p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/60';

                var info = document.createElement('div');
                info.className = 'flex items-center gap-2 min-w-0';

                var icono = document.createElement('i');
                var esPdf = String(file.name || '').toLowerCase().endsWith('.pdf') || file.type === 'application/pdf';
                icono.className = esPdf
                    ? 'fas fa-file-pdf text-rose-600 dark:text-rose-300 shrink-0'
                    : 'fas fa-file-image text-teal-600 dark:text-teal-300 shrink-0';
                icono.setAttribute('aria-hidden', 'true');

                var nombreSpan = document.createElement('span');
                nombreSpan.className = 'font-semibold text-slate-800 dark:text-slate-100 truncate';
                nombreSpan.textContent = file.name;

                var pesoBadge = crearBadge(formatearTamano(file.size), 'ri-badge ri-badge-muted text-[10px] shrink-0');

                info.appendChild(icono);
                info.appendChild(nombreSpan);
                info.appendChild(pesoBadge);

                var btnQuitar = document.createElement('button');
                btnQuitar.type = 'button';
                btnQuitar.className = 'ri-btn ri-btn-outline text-[10.5px] py-1 px-2 text-rose-700 dark:text-rose-300 cursor-pointer shrink-0';
                btnQuitar.textContent = 'Quitar';
                btnQuitar.addEventListener('click', function () {
                    archivosSeleccionados.splice(idx, 1);
                    if (inputEvidencias) inputEvidencias.value = '';
                    renderizarPreviewEvidencias();
                });

                li.appendChild(info);
                li.appendChild(btnQuitar);
                listaPreviewEvidencias.appendChild(li);
            });
        };

        var abrirModal = function () {
            if (!modal) return;
            cambiarTabModal(mod, 'alcance');
            renderizarPreviewEvidencias();
            modal.classList.remove('hidden');
        };
        var cerrarModal = function () {
            if (modal) modal.classList.add('hidden');
        };

        mod.querySelector('#btnAbrirModalSolicitarReprog')?.addEventListener('click', abrirModal);
        mod.querySelector('#btnCerrarModalReprog')?.addEventListener('click', cerrarModal);
        mod.querySelector('#btnCancelarModalReprog')?.addEventListener('click', cerrarModal);

        mod.querySelectorAll('.modal-reprog-tab').forEach(function (btn) {
            btn.addEventListener('click', function () {
                cambiarTabModal(mod, btn.getAttribute('data-modal-reprog-tab') || 'alcance');
            });
        });

        mod.querySelector('#btnModalReprogNext')?.addEventListener('click', function () {
            var actual = mod.dataset.modalReprogTabActual || 'alcance';
            var idx = ORDEN_TABS_MODAL.indexOf(actual);
            if (idx >= 0 && idx < ORDEN_TABS_MODAL.length - 1) {
                cambiarTabModal(mod, ORDEN_TABS_MODAL[idx + 1]);
            }
        });
        mod.querySelector('#btnModalReprogPrev')?.addEventListener('click', function () {
            var actual = mod.dataset.modalReprogTabActual || 'alcance';
            var idx = ORDEN_TABS_MODAL.indexOf(actual);
            if (idx > 0) {
                cambiarTabModal(mod, ORDEN_TABS_MODAL[idx - 1]);
            }
        });

        if (inputEvidencias) {
            inputEvidencias.addEventListener('change', function () {
                var nuevos = Array.from(inputEvidencias.files || []);
                if (nuevos.length === 0) return;

                for (var i = 0; i < nuevos.length; i++) {
                    var f = nuevos[i];
                    if (archivosSeleccionados.length >= MAX_EVIDENCIAS) {
                        window.appAlert?.('Solo puedes adjuntar un máximo de ' + MAX_EVIDENCIAS + ' archivos por solicitud.', 'error');
                        break;
                    }
                    if (!archivoEsPermitido(f)) {
                        window.appAlert?.('Archivo no permitido (' + f.name + '). Usa únicamente PDF, JPG, PNG o WEBP.', 'error');
                        continue;
                    }
                    if (f.size <= 0 || f.size > MAX_BYTES_EVIDENCIA) {
                        window.appAlert?.('El archivo «' + f.name + '» supera el límite permitido de 5 MB.', 'error');
                        continue;
                    }
                    archivosSeleccionados.push(f);
                }

                inputEvidencias.value = '';
                renderizarPreviewEvidencias();
            });
        }

        // 3. Checkboxes de Ejes ("Todos los Ejes" vs ejes específicos)
        var chkTodos = mod.querySelector('#repEjeTodos');
        var chksEjes = Array.from(mod.querySelectorAll('.rep-eje-check'));
        if (chkTodos) {
            chkTodos.addEventListener('change', function () {
                if (chkTodos.checked) {
                    chksEjes.forEach(function (c) { c.checked = false; });
                } else if (!chksEjes.some(function (c) { return c.checked; })) {
                    chkTodos.checked = true;
                }
            });
        }
        chksEjes.forEach(function (chk) {
            chk.addEventListener('change', function () {
                if (chk.checked && chkTodos) {
                    chkTodos.checked = false;
                } else if (chkTodos && !chksEjes.some(function (c) { return c.checked; })) {
                    chkTodos.checked = true;
                }
            });
        });

        // 4. Sincronizar fecha de incidencia y propuestas en modal con rango de la fase elegida
        var selFaseRep = mod.querySelector('#repFase');
        var inFechaInc = mod.querySelector('#repFechaIncidencia');
        var inPropIni = mod.querySelector('#repFechaPropInicio');
        var inPropFin = mod.querySelector('#repFechaPropFin');
        var sincronizarFechasModal = function () {
            if (!selFaseRep) return;
            var opt = selFaseRep.options[selFaseRep.selectedIndex];
            if (!opt) return;
            var fIn = opt.getAttribute('data-inicio') || mod.getAttribute('data-conv-inicio') || '';
            var fFin = opt.getAttribute('data-fin') || mod.getAttribute('data-conv-fin') || '';
            if (inFechaInc) {
                if (fIn) inFechaInc.min = fIn;
                if (fFin) inFechaInc.max = fFin;
                if (inFechaInc.value && ((fIn && inFechaInc.value < fIn) || (fFin && inFechaInc.value > fFin))) {
                    inFechaInc.value = '';
                }
            }
            if (inPropIni && fIn && fFin) {
                inPropIni.min = fIn + 'T00:00';
                inPropIni.max = fFin + 'T23:59';
            }
            if (inPropFin && fIn && fFin) {
                inPropFin.min = fIn + 'T00:00';
                inPropFin.max = fFin + 'T23:59';
            }
        };
        selFaseRep?.addEventListener('change', sincronizarFechasModal);
        sincronizarFechasModal();

        // 5. Filtro local de planteles para ventanas diferidas
        var busqPlantelInput = mod.querySelector('#buscarPlantelVentanaInput');
        var selPlantelVen = mod.querySelector('#venPlantel');
        if (busqPlantelInput && selPlantelVen) {
            busqPlantelInput.addEventListener('input', function () {
                var q = String(this.value || '').trim().toLowerCase();
                Array.from(selPlantelVen.options).forEach(function (opt, idx) {
                    if (idx === 0) return;
                    var hay = (opt.getAttribute('data-search') || opt.textContent || '').toLowerCase();
                    opt.hidden = q !== '' && !hay.includes(q);
                });
            });
        }

        // 6. Sincronización de límites datetime-local para ventanas diferidas
        var selFaseVen = mod.querySelector('#venFase');
        var inApertura = mod.querySelector('#venApertura');
        var inCierre = mod.querySelector('#venCierre');
        var lblRango = mod.querySelector('#lblRangoFaseVentana');
        var sincronizarLimitesFase = function () {
            if (!selFaseVen) return;
            var opt = selFaseVen.options[selFaseVen.selectedIndex];
            if (!opt) return;
            var fIn = opt.getAttribute('data-inicio') || '';
            var fFin = opt.getAttribute('data-fin') || '';
            var fLbl = opt.getAttribute('data-label') || '';
            if (inApertura && fIn && fFin) {
                inApertura.min = fIn;
                inApertura.max = fFin;
                if (!inApertura.value || inApertura.value < fIn || inApertura.value > fFin) {
                    inApertura.value = fIn.slice(0, 10) + 'T08:00';
                }
            }
            if (inCierre && fIn && fFin) {
                inCierre.min = fIn;
                inCierre.max = fFin;
                if (!inCierre.value || inCierre.value < fIn || inCierre.value > fFin) {
                    inCierre.value = fFin.slice(0, 10) + 'T20:00';
                }
            }
            if (lblRango && fLbl) {
                lblRango.textContent = 'Vigencia Fase: ' + fLbl;
            }
        };
        selFaseVen?.addEventListener('change', sincronizarLimitesFase);
        sincronizarLimitesFase();

        // 7. Submit: Guardar ventana diferida
        mod.querySelector('#formNuevaVentanaEje')?.addEventListener('submit', async function (e) {
            e.preventDefault();
            var optFase = selFaseVen?.options[selFaseVen.selectedIndex];
            var fIn = optFase?.getAttribute('data-inicio') || '';
            var fFin = optFase?.getAttribute('data-fin') || '';
            var apVal = inApertura?.value || '';
            var ciVal = inCierre?.value || '';
            if (fIn && fFin && (apVal < fIn || ciVal > fFin || ciVal <= apVal)) {
                window.appAlert?.('Las fechas de apertura y cierre deben ubicarse dentro del periodo oficial de la fase seleccionada (' + (optFase?.getAttribute('data-label') || '') + ').', 'error');
                return;
            }
            var payload = Object.fromEntries(new FormData(this).entries());
            payload.codigo_convocatoria = codigoConvocatoria;
            var res = await fetch(base + '/institucional/ventanas/guardar', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
                body: JSON.stringify(payload)
            });
            var data = await res.json().catch(function () { return null; });
            window.appAlert?.(data?.message || 'Operación completada.', data?.success ? 'success' : 'error');
            if (data?.success) {
                window.cargarModuloAsincrono?.('reprogramaciones');
            }
        });

        // 8. Submit: Solicitar reprogramación por contingencia (FormData con multi-tipo, multi-eje, fechas, desglose y evidencias)
        formSolicitar?.addEventListener('submit', async function (e) {
            e.preventDefault();

            var clavePlantel = String(mod.querySelector('#repPlantel')?.value || '').trim();
            if (!clavePlantel) {
                cambiarTabModal(mod, 'alcance');
                window.appAlert?.('Selecciona el plantel educativo para la solicitud.', 'error');
                return;
            }

            var tiposSeleccionados = Array.from(mod.querySelectorAll('.rep-tipo-check:checked'))
                .map(function (c) { return String(c.value || '').trim(); })
                .filter(Boolean);
            if (tiposSeleccionados.length === 0) {
                cambiarTabModal(mod, 'alcance');
                window.appAlert?.('Selecciona al menos un tipo de contingencia.', 'error');
                return;
            }

            var motivoVal = String(mod.querySelector('#repMotivo')?.value || '').trim();
            if (motivoVal.length < 10) {
                cambiarTabModal(mod, 'detalles');
                window.appAlert?.('Captura un motivo detallado de al menos 10 caracteres.', 'error');
                return;
            }

            var pIniVal = String(inPropIni?.value || '').trim();
            var pFinVal = String(inPropFin?.value || '').trim();
            if (pIniVal && pFinVal && pFinVal < pIniVal) {
                cambiarTabModal(mod, 'detalles');
                window.appAlert?.('La fecha propuesta de cierre no puede ser anterior a la apertura propuesta.', 'error');
                return;
            }

            var ejesSeleccionados = [];
            if (chkTodos && chkTodos.checked) {
                ejesSeleccionados = ['TODOS'];
            } else {
                ejesSeleccionados = chksEjes
                    .filter(function (c) { return c.checked; })
                    .map(function (c) { return String(c.value || '').trim(); })
                    .filter(Boolean);
                if (ejesSeleccionados.length === 0) {
                    ejesSeleccionados = ['TODOS'];
                }
            }

            var fd = new FormData();
            fd.append('clave_plantel', clavePlantel);
            fd.append('codigo_fase', String(selFaseRep?.value || 'FASE1LOC'));
            if (inFechaInc?.value) fd.append('fecha_incidencia', inFechaInc.value);
            if (pIniVal) fd.append('fecha_propuesta_inicio', pIniVal);
            if (pFinVal) fd.append('fecha_propuesta_fin', pFinVal);
            var folioTel = String(mod.querySelector('#repFolioTel')?.value || '').trim();
            if (folioTel) fd.append('folio_telefonico', folioTel);
            fd.append('motivo_solicitud', motivoVal);
            var desgloseVal = String(mod.querySelector('#repDesglose')?.value || '').trim();
            if (desgloseVal) fd.append('desglose_afectacion', desgloseVal);

            tiposSeleccionados.forEach(function (t) { fd.append('tipos_contingencia[]', t); });
            ejesSeleccionados.forEach(function (ej) { fd.append('ejes[]', ej); });
            archivosSeleccionados.forEach(function (file) { fd.append('evidencias[]', file, file.name); });

            var btnSubmit = mod.querySelector('#btnEnviarSolicitudReprog');
            if (btnSubmit) btnSubmit.disabled = true;

            try {
                var res = await fetch(base + '/institucional/reprogramaciones/solicitar', {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
                    body: fd
                });
                var data = await res.json().catch(function () { return null; });
                window.appAlert?.(data?.message || 'Operación completada.', data?.success ? 'success' : 'error');
                if (data?.success) {
                    archivosSeleccionados = [];
                    cerrarModal();
                    window.cargarModuloAsincrono?.('reprogramaciones');
                }
            } finally {
                if (btnSubmit) btnSubmit.disabled = false;
            }
        });

        // 9. Ciclo de 3 estados: Iniciar revisión (SOLICITADA -> EN_REVISION)
        mod.querySelectorAll('.btn-iniciar-revision-reprog').forEach(function (btn) {
            btn.addEventListener('click', async function () {
                btn.disabled = true;
                try {
                    var res = await fetch(base + '/institucional/reprogramaciones/resolver', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
                        body: JSON.stringify({
                            codigo_reprogramacion: btn.dataset.codigo || '',
                            curp_alumno: btn.dataset.curp || null,
                            codigo_fase: btn.dataset.fase || '',
                            codigo_estado: 'EN_REVISION',
                            observaciones: 'Solicitud tomada en revisión por Subdirección Académica.'
                        })
                    });
                    var data = await res.json().catch(function () { return null; });
                    window.appAlert?.(data?.message || 'Actualizado.', data?.success ? 'success' : 'error');
                    if (data?.success) window.cargarModuloAsincrono?.('reprogramaciones');
                } finally {
                    btn.disabled = false;
                }
            });
        });

        // 10. Modal Dictamen (Aprobar / Rechazar)
        var modalResolver = mod.querySelector('#modalResolverReprogContingencia');
        var formResolver = mod.querySelector('#formResolverReprog');
        var cerrarModalResolver = function () {
            if (modalResolver) modalResolver.classList.add('hidden');
        };
        mod.querySelector('#btnCerrarModalResolverReprog')?.addEventListener('click', cerrarModalResolver);
        mod.querySelector('#btnCancelarModalResolverReprog')?.addEventListener('click', cerrarModalResolver);

        var abrirModalResolver = function (btn, estadoObjetivo) {
            if (!modalResolver) return;
            var esAprobar = estadoObjetivo === 'APROBADA';
            var cod = btn.dataset.codigo || '';
            var plantelNom = btn.dataset.plantel || '';
            var fechaSugerida = btn.dataset.fechaPropuesta || '';
            if (esAprobar && !fechaSugerida) {
                fechaSugerida = new Date(Date.now() + 48 * 3600 * 1000).toISOString().slice(0, 16);
            }

            var titulo = mod.querySelector('#tituloModalResolverReprog');
            var subtitulo = mod.querySelector('#subtituloModalResolverReprog');
            var grupoFecha = mod.querySelector('#resReprogGrupoFecha');
            var inFecha = mod.querySelector('#resReprogFechaNueva');
            var lblObs = mod.querySelector('#lblResReprogObs');
            var inObs = mod.querySelector('#resReprogObservaciones');
            var btnConf = mod.querySelector('#btnConfirmarResolverReprog');

            if (titulo) titulo.textContent = esAprobar ? 'Aprobar Contingencia' : 'Rechazar Contingencia';
            if (subtitulo) subtitulo.textContent = cod + (plantelNom ? ' · ' + plantelNom : '');
            if (mod.querySelector('#resReprogCodigo')) mod.querySelector('#resReprogCodigo').value = cod;
            if (mod.querySelector('#resReprogCurp')) mod.querySelector('#resReprogCurp').value = btn.dataset.curp || '';
            if (mod.querySelector('#resReprogFase')) mod.querySelector('#resReprogFase').value = btn.dataset.fase || '';
            if (mod.querySelector('#resReprogEstado')) mod.querySelector('#resReprogEstado').value = estadoObjetivo;

            if (grupoFecha) grupoFecha.classList.toggle('hidden', !esAprobar);
            if (inFecha) {
                inFecha.required = esAprobar;
                inFecha.value = esAprobar ? fechaSugerida : '';
            }
            if (lblObs) {
                lblObs.textContent = esAprobar ? 'Observaciones de Autorización (opcional)' : 'Motivo del Rechazo *';
            }
            if (inObs) {
                inObs.required = !esAprobar;
                inObs.value = esAprobar ? 'Aprobada por Subdirección Académica conforme a evidencias presentadas.' : '';
            }
            if (btnConf) {
                btnConf.textContent = esAprobar ? 'Aprobar y Actualizar Ventana' : 'Confirmar Rechazo';
            }

            modalResolver.classList.remove('hidden');
        };

        mod.querySelectorAll('.btn-abrir-aprobar-reprog').forEach(function (btn) {
            btn.addEventListener('click', function () { abrirModalResolver(btn, 'APROBADA'); });
        });
        mod.querySelectorAll('.btn-abrir-rechazar-reprog').forEach(function (btn) {
            btn.addEventListener('click', function () { abrirModalResolver(btn, 'RECHAZADA'); });
        });

        formResolver?.addEventListener('submit', async function (e) {
            e.preventDefault();
            var codigo = String(mod.querySelector('#resReprogCodigo')?.value || '').trim();
            var curp = String(mod.querySelector('#resReprogCurp')?.value || '').trim();
            var fase = String(mod.querySelector('#resReprogFase')?.value || '').trim();
            var estado = String(mod.querySelector('#resReprogEstado')?.value || 'APROBADA').trim();
            var fechaNueva = String(mod.querySelector('#resReprogFechaNueva')?.value || '').trim();
            var obs = String(mod.querySelector('#resReprogObservaciones')?.value || '').trim();

            if (estado === 'APROBADA' && !fechaNueva) {
                window.appAlert?.('Especifica la nueva fecha y hora autorizada.', 'error');
                return;
            }
            if (estado === 'RECHAZADA' && obs.length < 5) {
                window.appAlert?.('Indica el motivo del rechazo (mínimo 5 caracteres).', 'error');
                return;
            }

            var res = await fetch(base + '/institucional/reprogramaciones/resolver', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
                body: JSON.stringify({
                    codigo_reprogramacion: codigo,
                    curp_alumno: curp || null,
                    codigo_fase: fase || null,
                    codigo_estado: estado,
                    fecha_nueva_asignada: estado === 'APROBADA' ? fechaNueva.replace('T', ' ') : null,
                    observaciones: obs
                })
            });
            var data = await res.json().catch(function () { return null; });
            window.appAlert?.(data?.message || 'Actualizado.', data?.success ? 'success' : 'error');
            if (data?.success) {
                cerrarModalResolver();
                window.cargarModuloAsincrono?.('reprogramaciones');
            }
        });

        // 11. Modal Historial Inmutable y Evidencias
        var modalHistorial = mod.querySelector('#modalHistorialReprogContingencia');
        var cerrarModalHistorial = function () {
            if (modalHistorial) modalHistorial.classList.add('hidden');
        };
        mod.querySelector('#btnCerrarModalHistorialReprog')?.addEventListener('click', cerrarModalHistorial);
        mod.querySelector('#btnAceptarModalHistorialReprog')?.addEventListener('click', cerrarModalHistorial);

        mod.querySelectorAll('.btn-ver-historial-reprog').forEach(function (btn) {
            btn.addEventListener('click', async function () {
                var codigo = String(btn.dataset.codigo || '').trim();
                if (!codigo || !modalHistorial) return;

                var resumenBox = mod.querySelector('#historialResumenBox');
                var evLista = mod.querySelector('#historialEvidenciasLista');
                var timelineLista = mod.querySelector('#historialTimelineLista');
                var sub = mod.querySelector('#subtituloModalHistorialReprog');

                if (sub) sub.textContent = 'Folio ' + codigo;
                limpiarNodo(resumenBox);
                limpiarNodo(evLista);
                limpiarNodo(timelineLista);

                var cargando = document.createElement('p');
                cargando.className = 'text-slate-500 dark:text-slate-400';
                cargando.textContent = 'Consultando historial y evidencias...';
                timelineLista?.appendChild(cargando);
                modalHistorial.classList.remove('hidden');

                var res = await fetch(base + '/dashboard/contingencias/' + encodeURIComponent(codigo) + '/historial', {
                    method: 'GET',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
                var data = await res.json().catch(function () { return null; });

                limpiarNodo(resumenBox);
                limpiarNodo(evLista);
                limpiarNodo(timelineLista);

                if (!res.ok || !data?.success) {
                    var errP = document.createElement('p');
                    errP.className = 'text-rose-700 dark:text-rose-300 font-semibold';
                    errP.textContent = data?.message || 'No fue posible cargar el historial de esta contingencia.';
                    timelineLista?.appendChild(errP);
                    return;
                }

                var rep = data.reprogramacion || {};
                if (resumenBox) {
                    var pTitulo = document.createElement('div');
                    pTitulo.className = 'flex items-center justify-between gap-2 flex-wrap';
                    var nomPl = document.createElement('span');
                    nomPl.className = 'font-bold text-slate-900 dark:text-slate-100';
                    nomPl.textContent = rep.nombre_plantel || rep.clave_plantel || rep.nombre_alumno || codigo;
                    pTitulo.appendChild(nomPl);
                    pTitulo.appendChild(crearBadge(textoEstadoAmigable(rep.codigo_estado), claseBadgeEstado(rep.codigo_estado)));
                    resumenBox.appendChild(pTitulo);

                    if (rep.motivo_solicitud) {
                        var pMot = document.createElement('p');
                        pMot.className = 'text-slate-700 dark:text-slate-200 pt-1';
                        pMot.textContent = 'Motivo: ' + rep.motivo_solicitud;
                        resumenBox.appendChild(pMot);
                    }
                    if (rep.desglose_afectacion) {
                        var pDes = document.createElement('p');
                        pDes.className = 'text-slate-600 dark:text-slate-300';
                        pDes.textContent = 'Desglose: ' + rep.desglose_afectacion;
                        resumenBox.appendChild(pDes);
                    }
                }

                var evidencias = Array.isArray(data.evidencias) ? data.evidencias : [];
                if (evLista) {
                    if (evidencias.length === 0) {
                        var sinEv = document.createElement('span');
                        sinEv.className = 'text-slate-500 dark:text-slate-400 italic';
                        sinEv.textContent = 'No se adjuntaron evidencias documentales en esta solicitud.';
                        evLista.appendChild(sinEv);
                    } else {
                        evidencias.forEach(function (ev) {
                            var a = document.createElement('a');
                            a.href = base + '/dashboard/contingencias/evidencia/' + encodeURIComponent(ev.codigo_evidencia);
                            a.target = '_blank';
                            a.rel = 'noopener noreferrer';
                            a.className = 'inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border border-slate-300 dark:border-slate-600 bg-slate-50 dark:bg-slate-800 text-teal-700 dark:text-teal-300 font-semibold hover:bg-teal-50 dark:hover:bg-slate-700 transition';
                            var ic = document.createElement('i');
                            ic.className = 'fas fa-file-arrow-down text-xs';
                            ic.setAttribute('aria-hidden', 'true');
                            var tx = document.createElement('span');
                            tx.textContent = (ev.nombre_original || 'Evidencia') + (ev.tamano_bytes ? ' (' + formatearTamano(ev.tamano_bytes) + ')' : '');
                            a.appendChild(ic);
                            a.appendChild(tx);
                            evLista.appendChild(a);
                        });
                    }
                }

                var historial = Array.isArray(data.historial) ? data.historial : [];
                if (timelineLista) {
                    if (historial.length === 0) {
                        var sinHist = document.createElement('p');
                        sinHist.className = 'text-slate-500 dark:text-slate-400 italic';
                        sinHist.textContent = 'Sin movimientos históricos registrados.';
                        timelineLista.appendChild(sinHist);
                    } else {
                        historial.forEach(function (h) {
                            var item = document.createElement('div');
                            item.className = 'p-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900/60 space-y-1';

                            var top = document.createElement('div');
                            top.className = 'flex items-center justify-between gap-2 flex-wrap';

                            var transicion = document.createElement('div');
                            transicion.className = 'flex items-center gap-1.5 flex-wrap';
                            if (h.estado_anterior) {
                                transicion.appendChild(crearBadge(textoEstadoAmigable(h.estado_anterior), 'ri-badge ri-badge-muted text-[10px]'));
                                var flecha = document.createElement('span');
                                flecha.className = 'text-slate-400';
                                flecha.textContent = '→';
                                transicion.appendChild(flecha);
                            }
                            transicion.appendChild(crearBadge(textoEstadoAmigable(h.estado_nuevo), claseBadgeEstado(h.estado_nuevo) + ' text-[10px]'));

                            var fechaSp = document.createElement('span');
                            fechaSp.className = 'font-mono text-[10.5px] text-slate-500 dark:text-slate-400';
                            fechaSp.textContent = h.fecha_evento || '';

                            top.appendChild(transicion);
                            top.appendChild(fechaSp);
                            item.appendChild(top);

                            if (h.nombre_actor || h.curp_actor) {
                                var actorP = document.createElement('p');
                                actorP.className = 'text-[11px] font-semibold text-slate-700 dark:text-slate-200';
                                actorP.textContent = 'Responsable: ' + (h.nombre_actor || h.curp_actor);
                                item.appendChild(actorP);
                            }

                            if (h.fecha_ventana_nueva) {
                                var venP = document.createElement('p');
                                venP.className = 'font-mono text-[10.5px] text-teal-700 dark:text-teal-300';
                                venP.textContent = 'Ventana aplicada: ' + h.fecha_ventana_nueva + (Number(h.examenes_actualizados || 0) > 0 ? ' · Exámenes actualizados: ' + h.examenes_actualizados : '');
                                item.appendChild(venP);
                            }

                            if (h.observaciones) {
                                var obsP = document.createElement('p');
                                obsP.className = 'text-slate-600 dark:text-slate-300';
                                obsP.textContent = h.observaciones;
                                item.appendChild(obsP);
                            }

                            timelineLista.appendChild(item);
                        });
                    }
                }
            });
        });

        // 12. Cierre de modales con Escape
        document.addEventListener('keydown', function (ev) {
            if (ev.key !== 'Escape') return;
            if (modal && !modal.classList.contains('hidden')) cerrarModal();
            if (modalResolver && !modalResolver.classList.contains('hidden')) cerrarModalResolver();
            if (modalHistorial && !modalHistorial.classList.contains('hidden')) cerrarModalHistorial();
        });
    }

    window.RetoIguana.Reprogramaciones = { init: init };

    if (typeof window.RetoIguana.registrarModulo === 'function') {
        window.RetoIguana.registrarModulo('reprogramaciones', {
            mount: function (container) { init(container); }
        });
        window.RetoIguana.registrarModulo('ventanas-plantel', {
            mount: function (container) { init(container); }
        });
    }

    window.addEventListener('ri:modulo-cargado', function (ev) {
        if (ev?.detail?.modulo === 'reprogramaciones' || ev?.detail?.modulo === 'ventanas-plantel') {
            init(ev.detail.container || document);
        }
    });

    if (document.readyState !== 'loading') {
        init(document);
    } else {
        document.addEventListener('DOMContentLoaded', function () { init(document); });
    }
})(window, document);
