/**
 * @fileoverview Controlador Desacoplado del Dashboard Principal - Reto Iguana ITNN
 * @description Gestión de métricas en vivo, KPIs institucionales, últimos usuarios
 *              y cuadro de honor Top 5 con ciclo de vida limpio y sin bucles infinitos.
 * @module RetoIguana/DashboardInicio
 */

(function (window, document) {
    'use strict';

    window.RetoIguana = window.RetoIguana || {};

    let pollingTimeout = null;
    let isFetching = false;

    const ETIQUETAS_ROLES = {
        SUPER_ADMIN: 'Super Administrador',
        ADM: 'Super Administrador',
        DIR_ITNN: 'Director del ITNN',
        SUB_ACAD: 'Subdirección Académica ITNN',
        DPTO_VINC: 'Departamento de Vinculación',
        DPTO_PLAN: 'Departamento de Planeación',
        DPTO_ACAD: 'Departamento de Desarrollo Académico',
        DIR_EMS: 'Director de Plantel EMS',
        DIR_PLANT: 'Director de Plantel EMS',
        COORD: 'Coordinador de Plantel EMS',
        COORD_EMS: 'Coordinador de Plantel EMS',
        COORD_PLANT: 'Coordinador de Plantel EMS',
        DOC_EVAL: 'Docente Evaluador',
        COMITE_CB: 'Docente Evaluador',
        DOC_EMS: 'Docente de Plantel EMS',
        DOC_ORIENT: 'Docente de Orientación Vocacional',
        DOC_ASESOR: 'Docente Asesor EMS',
        ALUM: 'Alumno Sustentante'
    };

    const resolverEtiquetaRol = (rolValor, rolCodigo) => {
        const codigo = String(rolCodigo || rolValor || '').trim().toUpperCase();
        const texto = String(rolValor || '').trim();
        if (texto !== '' && texto.toUpperCase() !== codigo) {
            return texto;
        }
        return ETIQUETAS_ROLES[codigo] || (texto || 'Participante');
    };

    const hidratarBarrasSsr = (container) => {
        if (!container) return;
        container.querySelectorAll('[data-ri-bar-width]').forEach((bar) => {
            const pct = Math.max(0, Math.min(100, Number(bar.getAttribute('data-ri-bar-width') || 0)));
            bar.style.width = pct + '%';
        });
    };

    const obtenerPayloadJson = async (endpoint) => {
        const shell = window.RetoIguana?.DashboardShell;
        if (shell && typeof shell.apiFetch === 'function') {
            const resp = await shell.apiFetch(endpoint);
            return resp && resp.ok ? resp.data : null;
        }
        if (typeof window.fetchAPI === 'function') {
            const res = await window.fetchAPI(endpoint);
            if (!res || !res.ok) return null;
            return await res.json();
        }
        const base = (window.BASE_URL || '').replace(/\/+$/, '');
        const res = await fetch(base + endpoint, {
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        });
        return res.ok ? await res.json() : null;
    };

    const DashboardInicio = {
        /**
         * Consulta los KPIs globales del concurso y actualiza las tarjetas.
         */
        cargarStats: async function () {
            const container = document.getElementById('sec-dashboard');
            if (!container) return;

            try {
                const data = await obtenerPayloadJson('/admin/stats');
                if (!data) return;

                const setTxt = (id, val) => {
                    const el = document.getElementById(id);
                    if (el) el.textContent = (val !== undefined && val !== null) ? val : '-';
                };

                setTxt('st-alumnos', data.alumnos);
                setTxt('st-evaluadores', data.evaluadores);
                setTxt('st-coordinadores', data.coordinadores);
                setTxt('st-reactivos', data.reactivos);
                setTxt('st-encurso', data.encurso);
                setTxt('st-finalizados', data.finalizados);

                const tbody = document.getElementById('lastUsersBody');
                if (tbody && Array.isArray(data.recientes)) {
                    tbody.replaceChildren();
                    if (data.recientes.length > 0) {
                        data.recientes.forEach((u) => {
                            const tr = document.createElement('tr');
                            tr.className = 'hover:bg-[var(--ri-surface-muted)] transition';

                            const tdName = document.createElement('td');
                            tdName.className = 'py-2.5 px-3 font-extrabold ri-text';
                            tdName.textContent = u.name || 'Participante';

                            const tdRole = document.createElement('td');
                            tdRole.className = 'py-2.5 px-3';
                            const badgeRole = document.createElement('span');
                            badgeRole.className = 'ri-badge ri-badge-primary';
                            badgeRole.textContent = resolverEtiquetaRol(u.role, u.role_code);
                            tdRole.appendChild(badgeRole);

                            const tdEstado = document.createElement('td');
                            tdEstado.className = 'py-2.5 px-3 text-center';
                            const badgeEstado = document.createElement('span');
                            badgeEstado.className = 'ri-badge ri-badge-accent';
                            badgeEstado.textContent = 'Activo';
                            tdEstado.appendChild(badgeEstado);

                            tr.appendChild(tdName);
                            tr.appendChild(tdRole);
                            tr.appendChild(tdEstado);
                            tbody.appendChild(tr);
                        });
                    } else {
                        const trEmpty = document.createElement('tr');
                        const tdEmpty = document.createElement('td');
                        tdEmpty.colSpan = 3;
                        tdEmpty.className = 'text-center py-6 ri-text-soft';
                        tdEmpty.textContent = 'No hay registros recientes aún.';
                        trEmpty.appendChild(tdEmpty);
                        tbody.appendChild(trEmpty);
                    }
                }

                if (data.analitica) {
                    const plantelesLbl = document.getElementById('dashPlantelesActivosLbl');
                    if (plantelesLbl) {
                        plantelesLbl.textContent = (data.analitica.planteles_activos ?? 0) + ' escuelas inscritas';
                    }
                    const promedioLbl = document.getElementById('dashPromedioGlobalLbl');
                    if (promedioLbl) {
                        promedioLbl.textContent = 'Prom. ' + (data.analitica.promedio_general ?? 0) + ' pts';
                    }

                    const subCont = document.getElementById('dashSubsistemasBars');
                    if (subCont && Array.isArray(data.analitica.subsistemas)) {
                        subCont.textContent = '';
                        const lista = data.analitica.subsistemas;
                        const maxAlum = Math.max(1, ...lista.map(s => Number(s.alumnos_inscritos || 0)));
                        if (lista.length === 0) {
                            const emptyP = document.createElement('p');
                            emptyP.className = 'ri-text-soft';
                            emptyP.setAttribute('data-ri-empty-row', '1');
                            emptyP.textContent = 'Sin datos de subsistemas disponibles.';
                            subCont.appendChild(emptyP);
                        } else {
                            lista.forEach((s) => {
                                const wrap = document.createElement('div');
                                wrap.setAttribute('data-ri-item', '1');
                                const header = document.createElement('div');
                                header.className = 'flex justify-between font-bold mb-1';
                                const nameSpan = document.createElement('span');
                                nameSpan.className = 'ri-text';
                                nameSpan.textContent = (s.nombre_subsistema || s.siglas || s.codigo_subsistema || '') + ' (' + (s.planteles_activos || 0) + ' escuelas)';
                                const valSpan = document.createElement('span');
                                valSpan.className = 'ri-text-accent font-mono';
                                valSpan.textContent = (s.alumnos_inscritos || 0) + ' inscritos';
                                header.appendChild(nameSpan);
                                header.appendChild(valSpan);

                                const track = document.createElement('div');
                                track.className = 'w-full h-2 rounded-full bg-slate-200 dark:bg-slate-800 overflow-hidden';
                                const bar = document.createElement('div');
                                bar.className = 'h-2 rounded-full bg-[var(--ri-accent)] transition-all duration-300';
                                const insc = Number(s.alumnos_inscritos || 0);
                                const pct = insc > 0 ? Math.min(100, Math.round((insc / maxAlum) * 100)) : 0;
                                bar.style.width = pct + '%';
                                track.appendChild(bar);

                                wrap.appendChild(header);
                                wrap.appendChild(track);
                                subCont.appendChild(wrap);
                            });
                        }
                        if (window.RetoIguana?.autoMountDataGrids) {
                            window.RetoIguana.autoMountDataGrids(container);
                        }
                        window.RetoIguana?.obtenerDataGrid?.('gridDashSubsistemas')?.refresh();
                    }

                    const ejesCont = document.getElementById('dashEjesBars');
                    if (ejesCont && Array.isArray(data.analitica.ejes)) {
                        ejesCont.textContent = '';
                        const listaEjes = data.analitica.ejes;
                        if (listaEjes.length === 0) {
                            const emptyP = document.createElement('p');
                            emptyP.className = 'ri-text-soft';
                            emptyP.textContent = 'Sin métricas registradas por eje.';
                            ejesCont.appendChild(emptyP);
                        } else {
                            listaEjes.forEach((ej) => {
                                const wrap = document.createElement('div');
                                const header = document.createElement('div');
                                header.className = 'flex justify-between font-bold mb-1';
                                const nameSpan = document.createElement('span');
                                nameSpan.className = 'ri-text';
                                nameSpan.textContent = ej.nombre_eje || ej.codigo_eje || 'Eje';
                                const valSpan = document.createElement('span');
                                valSpan.className = 'text-amber-600 dark:text-amber-300 font-mono';
                                valSpan.textContent = (ej.total_inscritos || 0) + ' alumnos · Prom. ' + (ej.promedio_calificacion || 0);
                                header.appendChild(nameSpan);
                                header.appendChild(valSpan);

                                const track = document.createElement('div');
                                track.className = 'w-full h-2 rounded-full bg-slate-200 dark:bg-slate-800 overflow-hidden';
                                const bar = document.createElement('div');
                                bar.className = 'h-2 rounded-full bg-amber-500 transition-all duration-300';
                                const promVal = Number(ej.promedio_calificacion || 0);
                                const promPct = promVal > 0 ? Math.min(100, Math.round(promVal)) : 0;
                                bar.style.width = promPct + '%';
                                track.appendChild(bar);

                                wrap.appendChild(header);
                                wrap.appendChild(track);
                                ejesCont.appendChild(wrap);
                            });
                        }
                    }
                }
            } catch (err) {
                console.warn('[DashboardInicio] Error al cargar stats:', err);
            }
        },

        /**
         * Consulta el ranking Top 5 para la tarjeta de honor.
         */
        cargarTopRanking: async function () {
            const tbody = document.getElementById('dashRankingBody');
            if (!tbody) return;

            try {
                const data = await obtenerPayloadJson('/admin/ranking?limit=5');
                if (!data) return;

                tbody.replaceChildren();
                if (!Array.isArray(data) || data.length === 0) {
                    const trEmpty = document.createElement('tr');
                    const tdEmpty = document.createElement('td');
                    tdEmpty.colSpan = 4;
                    tdEmpty.className = 'text-center py-6 ri-text-soft';
                    tdEmpty.textContent = 'Aún no hay exámenes validados.';
                    trEmpty.appendChild(tdEmpty);
                    tbody.appendChild(trEmpty);
                    return;
                }

                data.slice(0, 5).forEach((r, i) => {
                    const tr = document.createElement('tr');
                    tr.className = 'hover:bg-[var(--ri-surface-muted)] transition';

                    const tdPos = document.createElement('td');
                    tdPos.className = 'text-center py-2.5 px-3 font-mono font-black text-amber-500';
                    tdPos.textContent = '#' + (i + 1);

                    const tdAlu = document.createElement('td');
                    tdAlu.className = 'py-2.5 px-3 font-extrabold ri-text';
                    tdAlu.textContent = r.alumno || r.nombre || 'Participante';

                    const tdPts = document.createElement('td');
                    tdPts.className = 'text-center py-2.5 px-3 font-mono font-black text-teal-600 dark:text-teal-400';
                    tdPts.textContent = (r.puntuacion ?? r.puntos ?? 0) + ' pts';

                    const tdTmp = document.createElement('td');
                    tdTmp.className = 'text-center py-2.5 px-3 ri-text-soft font-mono text-[11px]';
                    tdTmp.textContent = r.tiempo_formateado || '-';

                    tr.appendChild(tdPos);
                    tr.appendChild(tdAlu);
                    tr.appendChild(tdPts);
                    tr.appendChild(tdTmp);
                    tbody.appendChild(tr);
                });
            } catch (err) {
                console.warn('[DashboardInicio] Error al cargar ranking:', err);
            }
        },

        /**
         * Loop periódico desacoplado con verificación de montaje en DOM.
         */
        iniciarCiclo: async function () {
            if (pollingTimeout) {
                clearTimeout(pollingTimeout);
                pollingTimeout = null;
            }

            const sec = document.getElementById('sec-dashboard');
            if (!sec) return; // Si la vista ya no está activa, detener el polling

            hidratarBarrasSsr(sec);

            if (!isFetching) {
                isFetching = true;
                try {
                    await this.cargarStats();
                    await this.cargarTopRanking();
                } finally {
                    isFetching = false;
                }
            }

            // Programar siguiente actualización solo si sigue montado
            pollingTimeout = setTimeout(() => {
                if (document.getElementById('sec-dashboard')) {
                    this.iniciarCiclo();
                }
            }, 30000); // Cada 30 segundos
        },

        /**
         * Detiene el polling al desmontarse la vista.
         */
        destruir: function () {
            if (pollingTimeout) {
                clearTimeout(pollingTimeout);
                pollingTimeout = null;
            }
        }
    };

    window.RetoIguana.DashboardInicio = DashboardInicio;

    const cicloHandler = {
        mount: function () {
            DashboardInicio.iniciarCiclo();
        },
        unmount: function () {
            DashboardInicio.destruir();
        }
    };

    if (typeof window.RetoIguana.registrarModulo === 'function') {
        window.RetoIguana.registrarModulo('dashboard', cicloHandler);
    }

    document.addEventListener('DOMContentLoaded', function () {
        if (document.getElementById('sec-dashboard')) {
            DashboardInicio.iniciarCiclo();
        }
    });

})(window, document);
