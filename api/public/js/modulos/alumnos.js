/**
 * =============================================================================
 * Plataforma Reto Iguana ITNN - Módulo Alumnos Sustentantes
 * Archivo: public/js/modulos/alumnos.js
 * =============================================================================
 * Gestión del padrón de sustentantes preinscritos, edición de datos personales,
 * validación académica ABAC por coordinadores y paginación institucional (PLA-069).
 * 
 * PLA-070: Desacoplamiento y Modularización Integral con JSDoc exhaustivo,
 * patrón Namespace (window.RetoIguana.Alumnos) y retrocompatibilidad total.
 * =============================================================================
 */

(function (window, document) {
    'use strict';

    // Inicializar el espacio de nombres institucional si no existe
    window.RetoIguana = window.RetoIguana || {};

    /**
     * Objeto del módulo Alumnos Sustentantes
     * @namespace window.RetoIguana.Alumnos
     */
    const Alumnos = {
        /**
         * Estado global reactivo del padrón de alumnos
         * @property {number} paginaActual - Página activa en la paginación de la tabla
         * @property {number} filasPorPagina - Cantidad de filas visibles por página (PLA-069)
         */
        estado: {
            paginaActual: 1,
            filasPorPagina: 10
        },

        /**
         * Inicializa la paginación y listeners de la tabla de sustentantes.
         * @function inicializar
         * @memberof window.RetoIguana.Alumnos
         */
        inicializar() {
            this.actualizarPaginacionAlumnos();
        },

        /**
         * Abre el modal para editar los datos personales de un alumno sustentante.
         * @function abrirModalEditarAlumno
         * @memberof window.RetoIguana.Alumnos
         * @param {string} folio - Folio de inscripción del alumno
         * @param {string} nombreCompleto - Nombre completo concatenado
         * @param {string} curp - CURP del aspirante
         * @param {string} correo - Correo electrónico de contacto
         * @param {string} telefono - Teléfono del aspirante
         */
        abrirModalEditarAlumno(folio, nombreCompleto, curp, correo, telefono, numeroControl, semestre) {
            const modal = document.getElementById('modalEditarAlumnoParticipante');
            if (!modal) return;

            const setVal = (id, val) => {
                const el = document.getElementById(id);
                if (el) el.value = val || '';
            };

            setVal('edit_alumno_folio', folio);
            const lblFolio = document.getElementById('label_folio_alumno');
            if (lblFolio) lblFolio.textContent = folio;

            setVal('edit_alumno_curp', curp);
            setVal('edit_alumno_correo', correo);
            setVal('edit_alumno_telefono', telefono);
            setVal('edit_alumno_numero_control', numeroControl || '');
            setVal('edit_alumno_semestre', semestre || '6');

            const partes = (nombreCompleto || '').trim().split(' ');
            if (partes.length === 1) {
                setVal('edit_alumno_nombre', partes[0] || '');
                setVal('edit_alumno_primer_apellido', '');
                setVal('edit_alumno_segundo_apellido', '');
            } else if (partes.length === 2) {
                setVal('edit_alumno_nombre', partes[0] || '');
                setVal('edit_alumno_primer_apellido', partes[1] || '');
                setVal('edit_alumno_segundo_apellido', '');
            } else {
                setVal('edit_alumno_nombre', partes.slice(0, partes.length - 2).join(' ') || partes[0]);
                setVal('edit_alumno_primer_apellido', partes[partes.length - 2] || '');
                setVal('edit_alumno_segundo_apellido', partes[partes.length - 1] || '');
            }

            modal.classList.remove('hidden');
        },

        /**
         * Cierra el modal de edición de datos del sustentante.
         * @function cerrarModalEditarAlumno
         * @memberof window.RetoIguana.Alumnos
         */
        cerrarModalEditarAlumno() {
            const modal = document.getElementById('modalEditarAlumnoParticipante');
            if (modal) modal.classList.add('hidden');
        },

        /**
         * Envía la solicitud asíncrona para actualizar los datos personales del aspirante.
         * @async
         * @function guardarEdicionAlumno
         * @memberof window.RetoIguana.Alumnos
         * @param {Event} event - Evento del formulario de edición
         * @returns {Promise<void>}
         */
        async guardarEdicionAlumno(event) {
            event.preventDefault();
            const folio = document.getElementById('edit_alumno_folio')?.value;
            if (!folio) return;

            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const btn = document.getElementById('btnGuardarAlumno');
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Guardando...';
            }

            const getVal = (id) => (document.getElementById(id)?.value || '').trim();

            const payload = {
                nombre: getVal('edit_alumno_nombre'),
                primer_apellido: getVal('edit_alumno_primer_apellido'),
                segundo_apellido: getVal('edit_alumno_segundo_apellido'),
                curp: getVal('edit_alumno_curp').toUpperCase(),
                numero_control_ems: getVal('edit_alumno_numero_control').toUpperCase(),
                semestre: parseInt(getVal('edit_alumno_semestre'), 10) || 6,
                correo_electronico: getVal('edit_alumno_correo'),
                telefono: getVal('edit_alumno_telefono'),
            };

            try {
                const baseUrl = window.BASE_URL || '';
                const res = await fetch(`${baseUrl}/institucional/alumnos/${encodeURIComponent(folio)}/actualizar`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': token,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(payload)
                });

                const data = await res.json().catch(() => null);

                if (res.ok && data?.success) {
                    if (window.mostrarAvisoInstitucional) {
                        window.mostrarAvisoInstitucional(data.message, 'success', 'Actualización Exitosa');
                    }
                    this.cerrarModalEditarAlumno();
                    if (typeof window.cargarModuloAsincrono === 'function') {
                        setTimeout(() => window.cargarModuloAsincrono('estudiantes'), 400);
                    }
                } else {
                    const errMsg = data?.message || (data?.errors ? Object.values(data.errors).flat().join('<br>') : 'Error al actualizar el aspirante.');
                    if (window.mostrarAvisoInstitucional) {
                        window.mostrarAvisoInstitucional(errMsg, 'danger', 'Validación de Datos');
                    }
                }
            } catch (err) {
                console.error('Error al guardar edición de alumno:', err);
                if (window.mostrarAvisoInstitucional) {
                    window.mostrarAvisoInstitucional(err.message || 'Error de comunicación con el servidor.', 'danger', 'Error de Red');
                }
            } finally {
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fas fa-save mr-1"></i> Guardar Cambios';
                }
            }
        },

        /**
         * Ejecuta la validación u observación académica de un aspirante por parte del coordinador.
         * @async
         * @function ejecutarValidacionCoordinador
         * @memberof window.RetoIguana.Alumnos
         * @param {string} folio - Folio de inscripción del sustentante
         * @param {string} nuevoEstado - 'CONF' para validar, 'OBS' para observar
         * @returns {Promise<void>}
         */
        async ejecutarValidacionCoordinador(folio, nuevoEstado, correoRegistrado = null) {
            if (!folio) return;

            const estadoNorm = String(nuevoEstado || '').trim().toUpperCase();
            if ((estadoNorm === 'CONF' || estadoNorm === 'CF') && correoRegistrado !== null) {
                const correoLimpio = String(correoRegistrado || '').trim();
                const emailValido = correoLimpio !== ''
                    && /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(correoLimpio)
                    && correoLimpio.toLowerCase() !== 'correo@institucion.edu.mx'
                    && !correoLimpio.toLowerCase().endsWith('@sin-correo.local');
                if (!emailValido) {
                    const msgCorreo = 'No se puede enviar la validación porque el estudiante no tiene un correo electrónico válido registrado. Edita primero sus datos, ya que por ese medio se envía la activación de cuenta y el registro oficial.';
                    if (window.mostrarAvisoInstitucional) {
                        window.mostrarAvisoInstitucional(msgCorreo, 'warning', 'Correo Electrónico Obligatorio');
                    } else if (typeof window.appAlert === 'function') {
                        window.appAlert(msgCorreo, 'warning', 'Correo Electrónico Obligatorio');
                    }
                    return;
                }
            }

            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const estadoTexto = estadoNorm === 'CONF' ? 'Aprobar y Validar' : 'Observar';

            try {
                const baseUrl = window.BASE_URL || '';
                const res = await fetch(`${baseUrl}/institucional/alumnos/validar`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': token,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        folio_inscripcion: folio,
                        nuevo_estado: nuevoEstado,
                        observaciones: `Validación efectuada por coordinador institucional (${estadoTexto}).`
                    })
                });

                const data = await res.json().catch(() => null);

                if (res.ok && data?.success) {
                    if (window.mostrarAvisoInstitucional) {
                        window.mostrarAvisoInstitucional(data.message, 'success', 'Validación Exitosa');
                    }
                    if (typeof window.cargarModuloAsincrono === 'function') {
                        setTimeout(() => window.cargarModuloAsincrono('estudiantes'), 400);
                    }
                } else {
                    const msg = data?.message || `Error del servidor (${res.status})`;
                    if (window.mostrarAvisoInstitucional) {
                        window.mostrarAvisoInstitucional(msg, 'danger', 'Aviso Institucional');
                    }
                }
            } catch (err) {
                console.error('Error al validar alumno:', err);
                if (window.mostrarAvisoInstitucional) {
                    window.mostrarAvisoInstitucional(err.message || 'Ocurrió un error al procesar la validación con el servidor.', 'danger', 'Error de Red');
                }
            }
        },

        /**
         * Modifica la cantidad de filas mostradas por página en el data-grid (PLA-069).
         * @function cambiarFilasPorPaginaAlumnos
         * @memberof window.RetoIguana.Alumnos
         * @param {string|number} valor - Filas por página
         */
        /**
         * Consulta y visualiza en modal la delegación de sustentantes con Pase Oficial de Misión Instinto (Gate N1).
         * @function consultarDelegacionMisionInstinto
         * @memberof window.RetoIguana.Alumnos
         * @param {string} clavePlantel - Clave CCT del plantel a consultar
         */
        async consultarDelegacionMisionInstinto(clavePlantel) {
            const modal = document.getElementById('modalDelegacionMisionInstinto');
            const cuerpo = document.getElementById('cuerpoTablaDelegacionMision');
            const badgeTotal = document.getElementById('badgeTotalPasesMision');
            if (!modal || !cuerpo) return;

            modal.classList.remove('hidden');
            cuerpo.innerHTML = `
                <tr>
                    <td colspan="5" class="text-center py-6 text-slate-400">
                        <i class="fas fa-spinner fa-spin text-lg text-teal-500 mb-2"></i>
                        <p class="text-xs">Consultando pases oficiales de Misión Instinto...</p>
                    </td>
                </tr>
            `;

            try {
                const baseUrl = window.BASE_URL || '';
                const cct = clavePlantel || '18DCM0002V';
                const res = await fetch(`${baseUrl}/api/mision-instinto/delegacion/${encodeURIComponent(cct)}`, {
                    headers: { 'Accept': 'application/json' }
                });
                const data = await res.json().catch(() => null);

                if (res.ok && data?.success) {
                    const alumnos = data.alumnos || [];
                    if (badgeTotal) badgeTotal.textContent = `${alumnos.length} pases emitidos`;

                    if (alumnos.length === 0) {
                        cuerpo.innerHTML = `
                            <tr>
                                <td colspan="5" class="text-center py-8 text-slate-400">
                                    <i class="fas fa-info-circle text-xl text-amber-500 mb-1.5 block"></i>
                                    <p class="text-xs font-bold text-slate-300">Aún no hay sustentantes acreditados en este plantel</p>
                                    <p class="text-[11px] text-slate-500 mt-0.5">Los alumnos deben ingresar a Misión Instinto y completar el Gate N1 (El Patrón Oculto) para generar su Pase Oficial.</p>
                                </td>
                            </tr>
                        `;
                        return;
                    }

                    cuerpo.innerHTML = alumnos.map(alum => {
                        const folio = alum.folio_pase || 'RI2027-PASE';
                        const curp = alum.curp || '';
                        const fecha = alum.fecha_pase ? new Date(alum.fecha_pase).toLocaleDateString('es-MX') : '2027';
                        return `
                            <tr class="border-b border-slate-100 dark:border-slate-800 text-xs">
                                <td class="py-2.5 px-3 font-mono font-bold text-teal-600 dark:text-teal-400">${folio}</td>
                                <td class="py-2.5 px-3">
                                    <div class="font-bold text-slate-800 dark:text-slate-100">${alum.nombre_completo || 'Sustentante'}</div>
                                    <div class="text-[10px] font-mono text-slate-500">${curp} · Control: ${alum.numero_control_ems || 'N/A'}</div>
                                </td>
                                <td class="py-2.5 px-3 text-slate-600 dark:text-slate-300">${alum.semestre || 6}° Sem.</td>
                                <td class="py-2.5 px-3 text-slate-500 dark:text-slate-400 font-mono">${fecha}</td>
                                <td class="py-2.5 px-3 text-center">
                                    <a href="${baseUrl}/mision-instinto/pase/${encodeURIComponent(curp)}" target="_blank"
                                       class="px-2.5 py-1 rounded-lg text-[10px] font-bold text-white bg-emerald-600 hover:bg-emerald-700 transition inline-flex items-center gap-1 shadow-xs">
                                        <i class="fas fa-qrcode"></i> Pase QR
                                    </a>
                                </td>
                            </tr>
                        `;
                    }).join('');
                } else {
                    cuerpo.innerHTML = `
                        <tr>
                            <td colspan="5" class="text-center py-6 text-rose-500 text-xs">
                                Error al consultar la delegación de pases oficiales.
                            </td>
                        </tr>
                    `;
                }
            } catch (err) {
                console.error('Error al consultar delegacion mision instinto:', err);
                cuerpo.innerHTML = `
                    <tr>
                        <td colspan="5" class="text-center py-6 text-rose-500 text-xs">
                            Error de conexión al obtener los pases oficiales.
                        </td>
                    </tr>
                `;
            }
        },

        /**
         * Cierra el modal de delegación de Misión Instinto.
         * @function cerrarModalDelegacionMisionInstinto
         * @memberof window.RetoIguana.Alumnos
         */
        cerrarModalDelegacionMisionInstinto() {
            const modal = document.getElementById('modalDelegacionMisionInstinto');
            if (modal) modal.classList.add('hidden');
        },

        cambiarFilasPorPaginaAlumnos(valor) {
            this.estado.filasPorPagina = Math.min(30, Math.max(10, parseInt(valor, 10) || 10));
            this.estado.paginaActual = 1;
            this.actualizarPaginacionAlumnos();
        },

        /**
         * Conmuta hacia una página específica del data-grid de sustentantes.
         * @function cambiarPaginaAlumnos
         * @memberof window.RetoIguana.Alumnos
         * @param {number} pagina - Número de página
         */
        cambiarPaginaAlumnos(pagina) {
            this.estado.paginaActual = pagina;
            this.actualizarPaginacionAlumnos();
        },

        /**
         * Actualiza la visibilidad de filas y los botones de paginación del listado de alumnos.
         * @function actualizarPaginacionAlumnos
         * @memberof window.RetoIguana.Alumnos
         */
        actualizarPaginacionAlumnos() {
            const tabla = document.getElementById('tablaAlumnosInscritos');
            if (!tabla) return;
            const filas = Array.from(tabla.querySelectorAll('tbody tr'));
            const total = filas.length;
            const totalPaginas = Math.ceil(total / this.estado.filasPorPagina) || 1;

            if (this.estado.paginaActual > totalPaginas) this.estado.paginaActual = totalPaginas;
            if (this.estado.paginaActual < 1) this.estado.paginaActual = 1;

            const desde = (this.estado.paginaActual - 1) * this.estado.filasPorPagina;
            const hasta = Math.min(desde + this.estado.filasPorPagina, total);

            filas.forEach((fila, idx) => {
                if (idx >= desde && idx < hasta) {
                    fila.style.display = '';
                } else {
                    fila.style.display = 'none';
                }
            });

            const info = document.getElementById('infoPaginacionAlumnos');
            if (info) {
                info.innerHTML = `Mostrando <strong>${total > 0 ? desde + 1 : 0}</strong> a <strong>${hasta}</strong> de <strong>${total}</strong> sustentantes`;
            }

            const controles = document.getElementById('controlesPaginacionAlumnos');
            if (controles) {
                let html = '';
                html += `
                    <button
                        type="button"
                        onclick="cambiarPaginaAlumnos(${this.estado.paginaActual - 1})"
                        class="ri-pagination-btn"
                        ${this.estado.paginaActual <= 1 ? 'disabled' : ''}
                        aria-label="Página anterior">
                        <i class="fas fa-chevron-left text-[11px]"></i>
                    </button>
                `;

                html += `
                    <span class="ri-pagination-current text-xs">
                        ${this.estado.paginaActual} / ${totalPaginas}
                    </span>
                `;

                html += `
                    <button
                        type="button"
                        onclick="cambiarPaginaAlumnos(${this.estado.paginaActual + 1})"
                        class="ri-pagination-btn"
                        ${this.estado.paginaActual >= totalPaginas ? 'disabled' : ''}
                        aria-label="Página siguiente">
                        <i class="fas fa-chevron-right text-[11px]"></i>
                    </button>
                `;

                controles.innerHTML = html;
            }
        }
    };

    // Publicar en espacio de nombres institucional
    window.RetoIguana.Alumnos = Alumnos;

    // Aliases globales en window para garantizar retrocompatibilidad total sin colapsos
    window.abrirModalEditarAlumno = Alumnos.abrirModalEditarAlumno.bind(Alumnos);
    window.cerrarModalEditarAlumno = Alumnos.cerrarModalEditarAlumno.bind(Alumnos);
    window.guardarEdicionAlumno = Alumnos.guardarEdicionAlumno.bind(Alumnos);
    window.ejecutarValidacionCoordinador = Alumnos.ejecutarValidacionCoordinador.bind(Alumnos);
    window.cambiarFilasPorPaginaAlumnos = Alumnos.cambiarFilasPorPaginaAlumnos.bind(Alumnos);
    window.cambiarPaginaAlumnos = Alumnos.cambiarPaginaAlumnos.bind(Alumnos);
    window.actualizarPaginacionAlumnos = Alumnos.actualizarPaginacionAlumnos.bind(Alumnos);
    window.consultarDelegacionMisionInstinto = Alumnos.consultarDelegacionMisionInstinto.bind(Alumnos);
    window.cerrarModalDelegacionMisionInstinto = Alumnos.cerrarModalDelegacionMisionInstinto.bind(Alumnos);

    // Auto-inicialización inmediata si el elemento contenedor ya está montado
    if (document.readyState === 'complete' || document.readyState === 'interactive') {
        setTimeout(() => {
            if (document.getElementById('tablaAlumnosInscritos')) {
                Alumnos.inicializar();
            }
        }, 50);
    } else {
        document.addEventListener('DOMContentLoaded', () => {
            if (document.getElementById('tablaAlumnosInscritos')) {
                Alumnos.inicializar();
            }
        });
    }

})(window, document);
