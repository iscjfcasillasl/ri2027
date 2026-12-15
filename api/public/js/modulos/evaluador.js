/**
 * @fileoverview Módulo de Evaluación y Revisión de Exámenes - Reto Iguana ITNN
 * @description Gestiona la interfaz del panel de evaluación para docentes y evaluadores oficiales:
 *              revisión y calificación de reactivos con justificación fotográfica (cálculos en papel),
 *              listado de alumnos asignados por categoría con consulta y reenvío de credenciales,
 *              tabs dinámicos por disciplina, paginación, filtros de búsqueda,
 *              finalización/reapertura de verificación de exámenes y consulta/descarga
 *              del reconocimiento institucional oficial.
 * @module RetoIguana/Evaluador
 * @author Tecnológico Nacional de México / Instituto Tecnológico del Norte de Nayarit
 * @version 1.0.0
 */

(function (window, document) {
    'use strict';

    window.RetoIguana = window.RetoIguana || {};

    const catColors = [
        { bg: 'var(--ri-cielo-100)', txt: 'var(--ri-cielo-800)', border: 'var(--ri-cielo-200)', activeBg: 'var(--ri-cielo-800)', activeTxt: 'var(--ri-text-inverse)' },
        { bg: 'var(--ri-iguana-100)', txt: 'var(--ri-iguana-800)', border: 'var(--ri-iguana-200)', activeBg: 'var(--ri-iguana-800)', activeTxt: 'var(--ri-text-inverse)' },
        { bg: 'var(--ri-oro-100)', txt: 'var(--ri-oro-800)', border: 'var(--ri-oro-300)', activeBg: 'var(--ri-oro-800)', activeTxt: 'var(--ri-text-inverse)' },
        { bg: 'var(--ri-marino-100)', txt: 'var(--ri-marino-700)', border: 'var(--ri-marino-200)', activeBg: 'var(--ri-marino-700)', activeTxt: 'var(--ri-text-inverse)' },
        { bg: 'var(--ri-naranja-100)', txt: 'var(--ri-naranja-800)', border: 'var(--ri-naranja-200)', activeBg: 'var(--ri-naranja-800)', activeTxt: 'var(--ri-text-inverse)' }
    ];

    /**
     * @namespace Evaluador
     * @description Motor del Panel de Evaluación de Exámenes y Alumnos.
     */
    const Evaluador = {
        /**
         * @property {Object} estado - Estado global de la vista del evaluador.
         */
        estado: {
            allAlumnos: [],
            currentAlumnosPage: 1,
            alumnosPerPage: 10,
            alumnosActiveCategoryFilter: null,
            alumnosSearchTerm: '',

            allExams: [],
            currentExamsPage: 1,
            examsPerPage: 10,
            evaluatorCategories: [],
            activeCategoryFilter: null,

            evaluadorId: null,
            baseUrl: window.BASE_URL || ''
        },

        // =====================================================================
        // 1. NAVEGACIÓN ENTRE SECCIONES
        // =====================================================================

        escapeHtml: function (value) {
            return String(value ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        },

        /**
         * Conmuta la visibilidad de las secciones del panel de evaluación.
         * @function showSection
         * @param {('examenes'|'alumnos'|'reconocimiento')} name - Identificador de la sección.
         * @returns {void}
         */
        showSection: function (name) {
            document.querySelectorAll('.section-panel').forEach(s => {
                s.classList.add('hidden');
                s.style.display = '';
            });
            document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));

            const sec = document.getElementById('sec-' + name);
            if (sec) {
                sec.classList.remove('hidden');
                sec.style.display = 'block';
            }

            const menu = document.getElementById('menu-' + name);
            if (menu) menu.classList.add('active');

            const titleEl = document.getElementById('pageTitle');
            const descEl = document.getElementById('pageDesc');

            if (name === 'examenes') {
                if (titleEl) {
                    titleEl.replaceChildren();
                    const icon = document.createElement('i');
                    icon.className = 'fas fa-clipboard-check text-[var(--ri-accent-ink)]';
                    titleEl.appendChild(icon);
                    titleEl.appendChild(document.createTextNode(' Panel de Evaluación'));
                }
                if (descEl) descEl.innerText = 'Revisa y califica los exámenes de los participantes';
                this.cargarExamenes();
            }
            if (name === 'alumnos') {
                if (titleEl) {
                    titleEl.replaceChildren();
                    const icon = document.createElement('i');
                    icon.className = 'fas fa-users text-[var(--ri-accent-ink)]';
                    titleEl.appendChild(icon);
                    titleEl.appendChild(document.createTextNode(' Alumnos'));
                }
                if (descEl) descEl.innerText = 'Consulta los participantes asignados y reenvía accesos';
                this.cargarAlumnos();
            }
            if (name === 'reconocimiento') {
                if (titleEl) {
                    titleEl.replaceChildren();
                    const icon = document.createElement('i');
                    icon.className = 'fas fa-medal text-[var(--ri-gold)]';
                    titleEl.appendChild(icon);
                    titleEl.appendChild(document.createTextNode(' Mi Reconocimiento'));
                }
                if (descEl) descEl.innerText = 'Visualiza, descarga o envía tu reconocimiento oficial';
                this.cargarReconocimiento();
            }
        },

        // =====================================================================
        // 2. GESTIÓN DE ALUMNOS (CONTRASEÑAS Y CREDENCIALES)
        // =====================================================================

        /**
         * Recupera el listado de alumnos asignados al evaluador.
         * @async
         * @function cargarAlumnos
         * @returns {Promise<void>}
         */
        cargarAlumnos: async function () {
            try {
                const res = await window.fetchAPI('/evaluador/alumnos');
                if (!res) return;
                this.estado.allAlumnos = await res.json();
                this.renderAlumnosCategoryTabs();
                this.renderAlumnosPage();
            } catch (e) {
                console.error('[Evaluador] Error al cargar alumnos:', e);
            }
        },

        /**
         * Renderiza las pestañas de categorías para filtrar la lista de alumnos.
         * @function renderAlumnosCategoryTabs
         * @returns {void}
         */
        renderAlumnosCategoryTabs: function () {
            const container = document.getElementById('alumnosCategoryTabs');
            if (!container) return;

            const catMap = {};
            this.estado.allAlumnos.forEach(a => {
                (a.participant_categories || []).forEach(c => { catMap[c.id] = c; });
            });
            const cats = Object.values(catMap);

            const isAllActive = this.estado.alumnosActiveCategoryFilter === null;
            let html = `<button onclick="setAlumnosCategoryTab(null)" style="padding:8px 18px; border-radius:25px; font-size:13px; font-weight:700; cursor:pointer; border:2px solid var(--ri-text-soft); background:${isAllActive ? 'var(--ri-text-secondary)' : 'var(--ri-surface-subtle)'}; color:${isAllActive ? 'var(--ri-text-inverse)' : 'var(--ri-text-secondary)'};"><i class="fas fa-th-list"></i> Todos (${this.estado.allAlumnos.length})</button>`;

            cats.forEach((cat, idx) => {
                const col = catColors[idx % catColors.length];
                const count = this.estado.allAlumnos.filter(a => (a.participant_categories || []).some(c => c.id === cat.id)).length;
                const isActive = this.estado.alumnosActiveCategoryFilter === cat.id;
                html += `<button onclick="setAlumnosCategoryTab(${cat.id})" style="padding:8px 18px; border-radius:25px; font-size:13px; font-weight:700; cursor:pointer; border:2px solid ${col.border}; background:${isActive ? col.activeBg : col.bg}; color:${isActive ? col.activeTxt : col.txt};"><i class="fas fa-tag"></i> ${cat.name} (${count})</button>`;
            });

            container.innerHTML = html;
        },

        /**
         * Establece el filtro de categoría activo para los alumnos.
         * @function setAlumnosCategoryTab
         * @param {number|null} catId - ID de la categoría o null para todas.
         * @returns {void}
         */
        setAlumnosCategoryTab: function (catId) {
            this.estado.alumnosActiveCategoryFilter = catId;
            this.estado.currentAlumnosPage = 1;
            const label = document.getElementById('alumnosActiveCatLabel');
            if (label) {
                const cat = this.estado.allAlumnos.flatMap(a => a.participant_categories || []).find(c => c.id === catId);
                label.textContent = catId === null ? 'Todos' : (cat?.name || 'Categoría');
            }
            this.renderAlumnosCategoryTabs();
            this.renderAlumnosPage();
        },

        /**
         * Filtra la lista de alumnos en base al término ingresado en la búsqueda.
         * @function onAlumnosSearch
         * @returns {void}
         */
        onAlumnosSearch: function () {
            const input = document.getElementById('alumnosSearchInput');
            this.estado.alumnosSearchTerm = (input?.value || '').toLowerCase().trim();
            const clearBtn = document.getElementById('clearSearchBtn');
            if (clearBtn) {
                clearBtn.classList.toggle('hidden', !this.estado.alumnosSearchTerm);
                clearBtn.style.display = '';
            }
            this.estado.currentAlumnosPage = 1;
            this.renderAlumnosPage();
        },

        /**
         * Limpia el campo de búsqueda de alumnos y restaura la lista.
         * @function clearAlumnosSearch
         * @returns {void}
         */
        clearAlumnosSearch: function () {
            const input = document.getElementById('alumnosSearchInput');
            if (input) input.value = '';
            this.estado.alumnosSearchTerm = '';
            const clearBtn = document.getElementById('clearSearchBtn');
            if (clearBtn) {
                clearBtn.classList.add('hidden');
                clearBtn.style.display = '';
            }
            this.estado.currentAlumnosPage = 1;
            this.renderAlumnosPage();
        },

        /**
         * Renderiza la tabla paginada de alumnos con resaltado de búsqueda.
         * @function renderAlumnosPage
         * @returns {void}
         */
        renderAlumnosPage: function () {
            const tbody = document.getElementById('alumnosBody');
            const infoEl = document.getElementById('alumnosPaginationInfo');
            const btnsEl = document.getElementById('alumnosPaginationButtons');
            if (!tbody || !infoEl || !btnsEl) return;

            let filtered = this.estado.alumnosActiveCategoryFilter === null
                ? this.estado.allAlumnos
                : this.estado.allAlumnos.filter(a => (a.participant_categories || []).some(c => c.id === this.estado.alumnosActiveCategoryFilter));

            if (this.estado.alumnosSearchTerm) {
                const term = this.estado.alumnosSearchTerm;
                filtered = filtered.filter(a =>
                    (a.name || '').toLowerCase().includes(term) ||
                    (a.school || '').toLowerCase().includes(term) ||
                    (a.control_number || '').toLowerCase().includes(term)
                );
            }

            if (!filtered.length) {
                const escTerm = this.escapeHtml(this.estado.alumnosSearchTerm || '');
                tbody.innerHTML = `<tr><td colspan="5" style="text-align:center; padding:30px; color:var(--ri-text-muted);"><i class="fas fa-search text-2xl opacity-50 mb-2"></i><br>${escTerm ? 'Sin resultados para "' + escTerm + '"' : 'Sin alumnos en esta categoría'}</td></tr>`;
                infoEl.textContent = 'Sin resultados';
                btnsEl.innerHTML = '';
                return;
            }

            const total = filtered.length;
            const totalPages = Math.ceil(total / this.estado.alumnosPerPage);

            if (this.estado.currentAlumnosPage > totalPages) this.estado.currentAlumnosPage = totalPages;
            if (this.estado.currentAlumnosPage < 1) this.estado.currentAlumnosPage = 1;

            const start = (this.estado.currentAlumnosPage - 1) * this.estado.alumnosPerPage;
            const end = Math.min(start + this.estado.alumnosPerPage, total);
            const pageAlumnos = filtered.slice(start, end);

            infoEl.textContent = `Mostrando ${start + 1}-${end} de ${total} alumnos`;

            const esc = (s) => this.escapeHtml(s);

            const highlight = (str) => {
                const limpio = esc(str || '-');
                if (!this.estado.alumnosSearchTerm || !str) return limpio;
                const safeTerm = esc(this.estado.alumnosSearchTerm).replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
                const re = new RegExp(`(${safeTerm})`, 'gi');
                return limpio.replace(re, '<mark class="bg-amber-200 dark:bg-amber-700/60 text-slate-900 dark:text-white rounded px-0.5">$1</mark>');
            };

            tbody.innerHTML = pageAlumnos.map(e => {
                const catBadges = (e.participant_categories || []).map(c =>
                    `<span class="ri-badge ri-badge-primary text-[11px] font-semibold whitespace-nowrap"><i class="fas fa-tag"></i> ${esc(c.name)}</span>`
                ).join(' ');
                const nombreJs = JSON.stringify(String(e.name ?? '')).replace(/"/g, '&quot;');

                return `
                    <tr>
                        <td><strong>${highlight(e.name)}</strong></td>
                        <td class="text-[13px]">${highlight(e.school)}</td>
                        <td class="text-[13px]">${highlight(e.control_number)}</td>
                        <td>${catBadges || '<span class="text-xs text-[var(--ri-text-muted)]">Sin categoría</span>'}</td>
                        <td><button type="button" class="ri-btn ri-btn-gold text-[11px] cursor-pointer" onclick="reenviarCredenciales(${Number(e.id) || 0}, ${nombreJs})" title="Reenviar Credenciales"><i class="fas fa-envelope"></i> Generar y Enviar</button></td>
                    </tr>
                `;
            }).join('');

            let btnsHtml = '';
            if (this.estado.currentAlumnosPage > 1) {
                btnsHtml += `<button class="ri-btn ri-btn-outline text-[11px]" style="background:var(--ri-surface-subtle); color:var(--ri-text);" onclick="changeAlumnosPage(${this.estado.currentAlumnosPage - 1})"><i class="fas fa-chevron-left"></i> Anterior</button>`;
            } else {
                btnsHtml += `<button class="ri-btn ri-btn-outline text-[11px]" style="background:var(--ri-surface-subtle); color:var(--ri-border-strong); cursor:not-allowed;" disabled><i class="fas fa-chevron-left"></i> Anterior</button>`;
            }

            for (let i = 1; i <= totalPages; i++) {
                if (i === this.estado.currentAlumnosPage) {
                    btnsHtml += `<button class="ri-btn ri-btn-primary text-[11px]" style="padding: 6px 12px; font-weight:700;">${i}</button>`;
                } else {
                    btnsHtml += `<button class="ri-btn ri-btn-outline text-[11px]" style="background:var(--ri-surface-subtle); color:var(--ri-text);" onclick="changeAlumnosPage(${i})">${i}</button>`;
                }
            }

            if (this.estado.currentAlumnosPage < totalPages) {
                btnsHtml += `<button class="ri-btn ri-btn-outline text-[11px]" style="background:var(--ri-surface-subtle); color:var(--ri-text);" onclick="changeAlumnosPage(${this.estado.currentAlumnosPage + 1})">Siguiente <i class="fas fa-chevron-right"></i></button>`;
            } else {
                btnsHtml += `<button class="ri-btn ri-btn-outline text-[11px]" style="background:var(--ri-surface-subtle); color:var(--ri-border-strong); cursor:not-allowed;" disabled>Siguiente <i class="fas fa-chevron-right"></i></button>`;
            }

            btnsEl.innerHTML = btnsHtml;
        },

        /**
         * Cambia la página activa en el listado de alumnos.
         * @function changeAlumnosPage
         * @param {number} p - Número de página.
         * @returns {void}
         */
        changeAlumnosPage: function (p) {
            this.estado.currentAlumnosPage = p;
            this.renderAlumnosPage();
        },

        /**
         * Solicita al servidor generar y reenviar nuevas credenciales por correo electrónico al alumno.
         * @async
         * @function reenviarCredenciales
         * @param {number} id - ID del usuario/alumno.
         * @param {string} nombre - Nombre del alumno.
         * @returns {Promise<void>}
         */
        reenviarCredenciales: async function (id, nombre) {
            if (!await window.appConfirm('¿Generar y enviar nueva contraseña por correo a ' + nombre + '?')) return;
            try {
                const res = await window.fetchAPI('/evaluador/alumnos/' + id + '/reenviar-credenciales', { method: 'POST' });
                if (!res) return;
                const data = await res.json();
                window.showAlert('alertEval', data.message, res.ok ? 'success' : 'error');
                if (res.ok) this.cargarAlumnos();
            } catch (e) {
                window.showAlert('alertEval', 'Error de conexión.', 'error');
            }
        },

        // =====================================================================
        // 3. REVISIÓN Y EVALUACIÓN DE EXÁMENES
        // =====================================================================

        /**
         * Recupera los exámenes finalizados asignados al evaluador.
         * @async
         * @function cargarExamenes
         * @returns {Promise<void>}
         */
        cargarExamenes: async function () {
            try {
                const res = await window.fetchAPI('/evaluador/examenes');
                if (!res) return;
                const data = await res.json();
                this.estado.allExams = data.exams || [];
                this.estado.evaluatorCategories = data.evaluator_categories || [];

                this.renderCategoryTabs();
                this.renderExamsPage();
            } catch (e) {
                console.error('[Evaluador] Error al cargar exámenes:', e);
            }
        },

        /**
         * Renderiza las pestañas de categorías para la lista de exámenes.
         * @function renderCategoryTabs
         * @returns {void}
         */
        renderCategoryTabs: function () {
            const container = document.getElementById('categoryTabsContainer');
            const summaryBadges = document.getElementById('examsSummaryBadges');
            if (!container) return;

            const allCount = this.estado.allExams.length;
            const isAllActive = this.estado.activeCategoryFilter === null;
            let tabsHtml = `<button onclick="setActiveCategoryTab(null)" style="
                padding: 8px 18px; border-radius: 25px; font-size: 13px; font-weight: 700; cursor: pointer;
                border: 2px solid var(--ri-text-soft);
                background: ${isAllActive ? 'var(--ri-text-secondary)' : 'var(--ri-surface-subtle)'};
                color: ${isAllActive ? 'var(--ri-text-inverse)' : 'var(--ri-text-secondary)'};
                transition: all 0.2s;
            "><i class="fas fa-th-list"></i> Todas (${allCount})</button>`;

            this.estado.evaluatorCategories.forEach((cat, idx) => {
                const col = catColors[idx % catColors.length];
                const catCount = this.estado.allExams.filter(e => (e.participant_categories || []).some(pc => pc.id === cat.id)).length;
                const isActive = this.estado.activeCategoryFilter === cat.id;
                tabsHtml += `<button onclick="setActiveCategoryTab(${cat.id})" style="
                    padding: 8px 18px; border-radius: 25px; font-size: 13px; font-weight: 700; cursor: pointer;
                    border: 2px solid ${col.border};
                    background: ${isActive ? col.activeBg : col.bg};
                    color: ${isActive ? col.activeTxt : col.txt};
                    transition: all 0.2s;
                "><i class="fas fa-tag"></i> ${cat.name} (${catCount})</button>`;
            });

            container.innerHTML = tabsHtml;

            if (summaryBadges) {
                const verified = this.estado.allExams.filter(e => e.verified_at).length;
                const pending = this.estado.allExams.length - verified;
                summaryBadges.innerHTML = `
                    <span style="background:var(--ri-iguana-100); color:var(--ri-iguana-800); border:1px solid var(--ri-iguana-200); padding:3px 10px; border-radius:20px; font-size:12px; font-weight:700;">
                        <i class="fas fa-check-double"></i> Verificados: ${verified}
                    </span>
                    <span style="background:var(--ri-oro-100); color:var(--ri-oro-800); border:1px solid var(--ri-oro-300); padding:3px 10px; border-radius:20px; font-size:12px; font-weight:700;">
                        <i class="fas fa-clock"></i> Pendientes: ${pending}
                    </span>`;
            }
        },

        /**
         * Selecciona la categoría activa para filtrar exámenes.
         * @function setActiveCategoryTab
         * @param {number|null} catId - ID de categoría o null para todas.
         * @returns {void}
         */
        setActiveCategoryTab: function (catId) {
            this.estado.activeCategoryFilter = catId;
            this.estado.currentExamsPage = 1;

            const label = document.getElementById('activeCatLabel');
            if (label) {
                if (catId === null) {
                    label.textContent = 'Todas las categorías';
                } else {
                    const cat = this.estado.evaluatorCategories.find(c => c.id === catId);
                    label.textContent = cat ? cat.name : 'Categoría';
                }
            }

            this.renderCategoryTabs();
            this.renderExamsPage();
        },

        /**
         * Renderiza la tabla de exámenes paginada.
         * @function renderExamsPage
         * @returns {void}
         */
        renderExamsPage: function () {
            const tbody = document.getElementById('examsBody');
            const infoEl = document.getElementById('examsPaginationInfo');
            const btnsEl = document.getElementById('examsPaginationButtons');
            if (!tbody || !infoEl || !btnsEl) return;

            const filteredExams = this.estado.activeCategoryFilter === null
                ? this.estado.allExams
                : this.estado.allExams.filter(e => (e.participant_categories || []).some(pc => pc.id === this.estado.activeCategoryFilter));

            if (!filteredExams.length) {
                tbody.innerHTML = `<tr><td colspan="8" style="text-align:center; padding:30px; color:var(--ri-text-soft);"><i class="fas fa-inbox" style="font-size:28px; opacity:0.4;"></i><br>Sin exámenes en esta categoría</td></tr>`;
                infoEl.textContent = 'Mostrando 0 alumnos';
                btnsEl.innerHTML = '';
                return;
            }

            const total = filteredExams.length;
            const totalPages = Math.ceil(total / this.estado.examsPerPage);

            if (this.estado.currentExamsPage > totalPages) this.estado.currentExamsPage = totalPages;
            if (this.estado.currentExamsPage < 1) this.estado.currentExamsPage = 1;

            const start = (this.estado.currentExamsPage - 1) * this.estado.examsPerPage;
            const end = Math.min(start + this.estado.examsPerPage, total);
            const pageExams = filteredExams.slice(start, end);

            infoEl.textContent = `Mostrando ${start + 1}-${end} de ${total} alumnos`;

            const esc = (s) => this.escapeHtml(s);
            tbody.innerHTML = pageExams.map(e => {
                let statusBadge = '';
                if (e.verified_at) {
                    statusBadge = `<span class="ri-badge ri-badge-success text-[11px] font-bold"><i class="fas fa-check-double"></i> Verificado</span>`;
                } else if (e.evaluator_graded_answers === e.evaluator_total_answers && e.evaluator_total_answers > 0) {
                    statusBadge = `<span class="ri-badge ri-badge-primary text-[11px] font-bold"><i class="fas fa-check"></i> Evaluado (${Number(e.evaluator_graded_answers) || 0}/${Number(e.evaluator_total_answers) || 0})</span>`;
                } else {
                    statusBadge = `<span class="ri-badge ri-badge-gold text-[11px] font-bold"><i class="fas fa-clock"></i> Pendiente (${Number(e.evaluator_graded_answers) || 0}/${Number(e.evaluator_total_answers) || 0})</span>`;
                }

                const displayCats = this.estado.activeCategoryFilter !== null
                    ? (e.participant_categories || []).filter(c => c.id === this.estado.activeCategoryFilter)
                    : (e.participant_categories || []);

                const catBadges = displayCats.map(c =>
                    `<span class="ri-badge ri-badge-primary text-[11px] font-semibold whitespace-nowrap"><i class="fas fa-tag"></i> ${esc(c.name)}</span>`
                ).join(' ');

                return `
                    <tr>
                        <td><strong>${esc(e.user?.name || '-')}</strong></td>
                        <td class="text-[13px]">${esc(e.user?.school || '-')}</td>
                        <td class="text-[13px]">${esc(e.user?.control_number || '-')}</td>
                        <td>${catBadges || '<span class="text-xs text-[var(--ri-text-muted)]">—</span>'}</td>
                        <td class="text-center font-bold text-[15px]">${esc(e.total_score ?? '-')}</td>
                        <td class="text-xs">${e.finished_at ? esc(new Date(e.finished_at).toLocaleString('es-MX')) : '-'}</td>
                        <td>${statusBadge}</td>
                        <td><button type="button" class="ri-btn ri-btn-primary text-[11px] cursor-pointer" onclick="verExamen(${Number(e.id) || 0})"><i class="fas fa-eye"></i> Evaluar</button></td>
                    </tr>
                `;
            }).join('');

            let btnsHtml = '';
            if (this.estado.currentExamsPage > 1) {
                btnsHtml += `<button class="ri-btn ri-btn-outline text-[11px]" style="background:var(--ri-surface-subtle); color:var(--ri-text);" onclick="changeExamsPage(${this.estado.currentExamsPage - 1})"><i class="fas fa-chevron-left"></i> Anterior</button>`;
            } else {
                btnsHtml += `<button class="ri-btn ri-btn-outline text-[11px]" style="background:var(--ri-surface-subtle); color:var(--ri-border-strong); cursor:not-allowed;" disabled><i class="fas fa-chevron-left"></i> Anterior</button>`;
            }

            for (let i = 1; i <= totalPages; i++) {
                if (i === this.estado.currentExamsPage) {
                    btnsHtml += `<button class="ri-btn ri-btn-primary text-[11px]" style="padding: 6px 12px; font-weight:700;">${i}</button>`;
                } else {
                    btnsHtml += `<button class="ri-btn ri-btn-outline text-[11px]" style="background:var(--ri-surface-subtle); color:var(--ri-text);" onclick="changeExamsPage(${i})">${i}</button>`;
                }
            }

            if (this.estado.currentExamsPage < totalPages) {
                btnsHtml += `<button class="ri-btn ri-btn-outline text-[11px]" style="background:var(--ri-surface-subtle); color:var(--ri-text);" onclick="changeExamsPage(${this.estado.currentExamsPage + 1})">Siguiente <i class="fas fa-chevron-right"></i></button>`;
            } else {
                btnsHtml += `<button class="ri-btn ri-btn-outline text-[11px]" style="background:var(--ri-surface-subtle); color:var(--ri-border-strong); cursor:not-allowed;" disabled>Siguiente <i class="fas fa-chevron-right"></i></button>`;
            }

            btnsEl.innerHTML = btnsHtml;
        },

        /**
         * Cambia la página activa en el listado de exámenes.
         * @function changeExamsPage
         * @param {number} p - Número de página.
         * @returns {void}
         */
        changeExamsPage: function (p) {
            this.estado.currentExamsPage = p;
            this.renderExamsPage();
        },

        /**
         * Carga el detalle completo de un examen para calificar reactivos y justificaciones.
         * @async
         * @function verExamen
         * @param {number} examId - ID del examen.
         * @returns {Promise<void>}
         */
        verExamen: async function (examId) {
            const listCard = document.getElementById('examListCard');
            const detailCard = document.getElementById('examDetail');
            if (listCard) listCard.style.display = 'none';
            if (detailCard) {
                detailCard.classList.remove('hidden');
                detailCard.style.display = 'block';
            }

            try {
                const res = await window.fetchAPI('/evaluador/examenes/' + examId);
                if (!res) return;
                const exam = await res.json();
                const container = document.getElementById('detailContent');
                if (!container) return;

                const esc = (s) => this.escapeHtml(s);
                const examIdNum = Number(exam.id) || 0;

                const verifiedBadge = exam.verified_at
                    ? '<span class="ri-badge ri-badge-accent"><i class="fas fa-check-double"></i> VERIFICADO</span>'
                    : '<span class="ri-badge ri-badge-gold"><i class="fas fa-clock"></i> PENDIENTE DE VERIFICACIÓN</span>';

                let html = `<div class="ri-card p-6 mb-6">
                    <div class="flex justify-between items-center gap-4 flex-wrap">
                        <div>
                            <h3 class="m-0 font-bold text-[var(--ri-text)]"><i class="fas fa-user text-[var(--ri-accent-ink)] mr-1"></i> ${esc(exam.user?.name)}</h3>
                            <p class="text-[var(--ri-text-muted)] text-[13px] mt-1">${esc(exam.user?.school)} — No. Control: ${esc(exam.user?.control_number)}</p>
                        </div>
                        <div class="text-right">
                            <div class="mb-2">${verifiedBadge}</div>
                            <div class="text-lg font-black text-[var(--ri-text)]">Puntaje: ${esc(exam.total_score)}</div>
                        </div>
                    </div>
                    <div class="mt-5 pt-5 border-t border-[var(--ri-border)] flex justify-end gap-2.5 flex-wrap">
                        <button type="button" class="ri-btn ri-btn-outline cursor-pointer" onclick="reabrirExamen(${examIdNum})">
                            <i class="fas fa-undo"></i> Reabrir Examen para Alumno
                        </button>
                        ${!exam.verified_at ? `
                        <button type="button" class="ri-btn ri-btn-primary px-6 py-2.5 cursor-pointer" onclick="finalizarVerificacion(${examIdNum})">
                            <i class="fas fa-check-double"></i> Finalizar Verificación
                        </button>
                        ` : `
                        <button type="button" class="ri-btn ri-btn-gold px-6 py-2.5 cursor-pointer" onclick="reabrirVerificacion(${examIdNum})">
                            <i class="fas fa-lock-open"></i> Reabrir Verificación
                        </button>
                        `}
                    </div>
                </div>`;

                const buildAnswerCard = (ans, num) => {
                    const ansIdNum = Number(ans.id) || 0;
                    const correctBadge = ans.is_correct
                        ? '<span class="ri-badge ri-badge-accent text-[10px] ml-2.5 shrink-0"><i class="fas fa-check-circle"></i> CORRECTA</span>'
                        : '<span class="ri-badge ri-badge-danger text-[10px] ml-2.5 shrink-0"><i class="fas fa-times-circle"></i> INCORRECTA</span>';

                    let optionsListHtml = '<div class="mb-4 grid gap-2">';
                    if (ans.question?.options) {
                        ans.question.options.forEach(opt => {
                            let isSelected = (ans.question.question_type === 'multiple')
                                ? (ans.selected_options && ans.selected_options.some(id => id == opt.id))
                                : (ans.option_id == opt.id);
                            let optStyle = 'padding:10px 15px; border-radius:8px; font-size:13px; border:1px solid var(--ri-border); background:var(--ri-surface-muted); color:var(--ri-text);';
                            let icon = '<i class="far fa-circle" style="color:var(--ri-icon-muted); margin-right:8px;"></i>';
                            if (isSelected && opt.is_correct)   { optStyle = 'padding:10px 15px; border-radius:8px; font-size:13px; border:2px solid var(--ri-accent); background:var(--ri-accent-soft); color:var(--ri-text);'; icon = '<i class="fas fa-check-circle" style="color:var(--ri-accent-ink); margin-right:8px;"></i>'; }
                            else if (isSelected && !opt.is_correct) { optStyle = 'padding:10px 15px; border-radius:8px; font-size:13px; border:2px solid var(--ri-danger); background:var(--ri-danger-soft); color:var(--ri-text);'; icon = '<i class="fas fa-times-circle" style="color:var(--ri-danger-ink); margin-right:8px;"></i>'; }
                            else if (!isSelected && opt.is_correct) { optStyle = 'padding:10px 15px; border-radius:8px; font-size:13px; border:2px dashed var(--ri-accent); background:var(--ri-surface); color:var(--ri-text);'; icon = '<i class="fas fa-check" style="color:var(--ri-accent-ink); margin-right:8px;"></i>'; }
                            optionsListHtml += `<div style="${optStyle}">${icon} ${esc(opt.option_text)}</div>`;
                        });
                    }
                    optionsListHtml += '</div>';

                    let justHtml = '';
                    if (ans.justifications?.length) {
                        justHtml = `<div class="flex gap-2 flex-wrap mb-4 bg-[var(--ri-surface-muted)] p-2.5 rounded-xl border border-[var(--ri-border)]">`;
                        ans.justifications.forEach(j => {
                            const imgUrl = esc(`${this.estado.baseUrl}/storage/${j.image_path}`);
                            justHtml += `<img src="${imgUrl}" alt="Justificación del sustentante" class="max-w-[150px] rounded-lg border border-[var(--ri-border)] cursor-pointer hover:opacity-90 transition" onclick="abrirImagenModal(this.src)">`;
                        });
                        justHtml += `</div>`;
                    }

                    const scoreControlHtml = ans.is_correct
                        ? `<div class="w-40 text-center shrink-0"><label for="score_${ansIdNum}" class="text-[10px] font-extrabold text-[var(--ri-text-muted)] block mb-1">PUNTAJE (EDITABLE)</label><select id="score_${ansIdNum}" class="ri-select w-full font-bold text-[13px] cursor-pointer"><option value="10" ${ans.evaluator_score === 10 || ans.evaluator_score === null ? 'selected' : ''}>Aceptada (10 Pts)</option><option value="0" ${ans.evaluator_score === 0 ? 'selected' : ''}>Anulada (0 Pts)</option></select></div>`
                        : `<div class="w-40 text-center shrink-0"><span class="text-[10px] font-extrabold text-[var(--ri-text-muted)] block mb-1">PUNTAJE (FIJO)</span><span class="text-base font-black text-[var(--ri-danger-ink)] leading-9 inline-block"><i class="fas fa-times-circle"></i> 0 Pts</span><input type="hidden" id="score_${ansIdNum}" value="0"></div>`;

                    return `<div class="ri-card card p-5 mb-3">
                        <div class="flex justify-between items-start gap-2">
                            <p class="font-semibold mb-2 text-[var(--ri-text)]">${num}. ${esc(ans.question?.question_text || '')}</p>
                            ${correctBadge}
                        </div>
                        ${optionsListHtml}${justHtml}
                        <div class="flex gap-3 items-center bg-[var(--ri-surface-subtle)] p-4 rounded-xl flex-wrap border border-[var(--ri-border)]">
                            ${scoreControlHtml}
                            <div class="flex-1 min-w-[250px]">
                                <label for="fb_${ansIdNum}" class="text-[10px] font-extrabold text-[var(--ri-text-muted)] block mb-1">RETROALIMENTACIÓN</label>
                                <input type="text" id="fb_${ansIdNum}" value="${esc(ans.evaluator_feedback || '')}" placeholder="Escribe tus observaciones sobre el desarrollo..." class="ri-input w-full text-xs">
                            </div>
                            <button type="button" class="ri-btn ri-btn-primary mt-4 cursor-pointer" onclick="calificar(${ansIdNum})"><i class="fas fa-check"></i> Guardar Revisión</button>
                        </div>
                    </div>`;
                };

                const groups = exam.answers_by_category || [];

                if (!groups.length) {
                    html += `<div class="ri-card card p-5 mb-3" style="text-align:center; padding:40px; color:var(--ri-text-soft);">
                        <i class="fas fa-inbox" style="font-size:32px; opacity:0.4;"></i>
                        <p style="margin-top:12px;">Sin reactivos para evaluar en este examen.</p>
                    </div>`;
                    container.innerHTML = html;
                    return;
                }

                let activeCatIdx = 0;
                const panelId = 'examCatPanel_' + exam.id;

                let tabsBtns = groups.map((group, idx) => {
                    const col = catColors[idx % catColors.length];
                    const graded = group.answers.filter(a => a.evaluator_score !== null && a.evaluator_score !== undefined).length;
                    const total = group.answers.length;
                    const isDone = graded === total && total > 0;
                    const progressBadge = isDone
                        ? `<span style="background:var(--ri-iguana-100); color:var(--ri-iguana-800); border-radius:10px; font-size:10px; padding:1px 6px; margin-left:6px;"><i class="fas fa-check"></i> ${graded}/${total}</span>`
                        : `<span style="background:var(--ri-oro-100); color:var(--ri-oro-800); border-radius:10px; font-size:10px; padding:1px 6px; margin-left:6px;">${graded}/${total}</span>`;
                    return `<button type="button" id="catTab_${examIdNum}_${idx}" onclick="switchExamCat(${examIdNum}, ${idx})" style="
                        padding: 10px 20px; border-radius: 10px 10px 0 0; font-size: 13px; font-weight: 700; cursor: pointer;
                        border: 2px solid ${col.border}; border-bottom: none;
                        background: ${idx === activeCatIdx ? col.activeBg : col.bg};
                        color: ${idx === activeCatIdx ? col.activeTxt : col.txt};
                        transition: all 0.15s; margin-right: 4px;
                    "><i class="fas fa-tag"></i> ${esc(group.category_name)} ${progressBadge}</button>`;
                }).join('');

                html += `<div style="margin-bottom:-2px; display:flex; flex-wrap:wrap; align-items:flex-end;">${tabsBtns}</div>`;
                html += `<div id="${panelId}" style="border: 2px solid var(--ri-border); border-radius: 0 12px 12px 12px; background: var(--ri-card-bg); padding: 20px;">`;

                groups.forEach((group, idx) => {
                    const col = catColors[idx % catColors.length];
                    html += `<div id="catPanel_${examIdNum}_${idx}" style="display:${idx === activeCatIdx ? 'block' : 'none'};">
                        <div style="display:flex; align-items:center; gap:10px; margin-bottom:18px; padding-bottom:14px; border-bottom:2px solid ${col.border};">
                            <span style="background:${col.bg}; color:${col.txt}; border:2px solid ${col.border}; padding:6px 14px; border-radius:20px; font-size:13px; font-weight:800;">
                                <i class="fas fa-layer-group"></i> ${esc(group.category_name)}
                            </span>
                            <span class="text-[13px] text-[var(--ri-text-muted)]">${group.answers.length} reactivo${group.answers.length !== 1 ? 's' : ''}</span>
                        </div>`;
                    group.answers.forEach((ans, ansIdx) => { html += buildAnswerCard(ans, ansIdx + 1); });
                    html += `</div>`;
                });

                html += `</div>`;
                container.innerHTML = html;

                window.switchExamCat = function (eid, idx) {
                    const grps = exam.answers_by_category || [];
                    grps.forEach((_, i) => {
                        const panel = document.getElementById(`catPanel_${eid}_${i}`);
                        const tab   = document.getElementById(`catTab_${eid}_${i}`);
                        const col   = catColors[i % catColors.length];
                        if (panel) panel.style.display = (i === idx) ? 'block' : 'none';
                        if (tab) {
                            tab.style.background = (i === idx) ? col.activeBg : col.bg;
                            tab.style.color      = (i === idx) ? col.activeTxt : col.txt;
                        }
                    });
                };

                if (window.MathJax) {
                    window.MathJax.typesetPromise();
                }
            } catch (e) {
                console.error('[Evaluador] Error al ver examen:', e);
                const container = document.getElementById('detailContent');
                if (container) container.innerHTML = '<p>Error al cargar el examen.</p>';
            }
        },

        /**
         * Guarda la calificación y retroalimentación asignada a una respuesta de examen.
         * @async
         * @function calificar
         * @param {number} answerId - ID de la respuesta a calificar.
         * @returns {Promise<void>}
         */
        calificar: async function (answerId) {
            const feedback = document.getElementById('fb_' + answerId)?.value || '';
            const score = document.getElementById('score_' + answerId)?.value || '0';
            try {
                const res = await window.fetchAPI('/evaluador/respuestas/' + answerId + '/calificar', {
                    method: 'PUT',
                    body: JSON.stringify({ evaluator_feedback: feedback, score: parseInt(score, 10) })
                });
                const data = await res.json();
                if (!res.ok) {
                    window.showAlert('alertEval', data.message || 'Error al calificar.', 'error');
                    return;
                }
                window.showAlert('alertEval', 'Calificación guardada. Puntaje total: ' + data.total_score, 'success');
            } catch (e) {
                window.showAlert('alertEval', 'Error de conexión.', 'error');
            }
        },

        /**
         * Regresa del detalle del examen a la lista principal de exámenes.
         * @function volverLista
         * @returns {void}
         */
        volverLista: function () {
            const listCard = document.getElementById('examListCard');
            const detailCard = document.getElementById('examDetail');
            if (listCard) listCard.style.display = 'block';
            if (detailCard) {
                detailCard.classList.add('hidden');
                detailCard.style.display = '';
            }
            this.cargarExamenes();
        },

        /**
         * Finaliza la verificación del examen para publicar resultados al alumno.
         * @async
         * @function finalizarVerificacion
         * @param {number} examId - ID del examen.
         * @returns {Promise<void>}
         */
        finalizarVerificacion: async function (examId) {
            if (!await window.appConfirm('¿Finalizar verificación? El alumno podrá ver sus resultados inmediatamente.')) return;
            try {
                const res = await window.fetchAPI('/evaluador/examenes/' + examId + '/finalizar', { method: 'POST' });
                if (res && res.ok) {
                    window.showAlert('alertEval', 'Examen verificado correctamente.', 'success');
                    this.verExamen(examId);
                }
            } catch (e) {
                window.showAlert('alertEval', 'Error al finalizar verificación.', 'error');
            }
        },

        /**
         * Reabre la verificación de un examen previamente verificado.
         * @async
         * @function reabrirVerificacion
         * @param {number} examId - ID del examen.
         * @returns {Promise<void>}
         */
        reabrirVerificacion: async function (examId) {
            if (!await window.appConfirm('¿Reabrir la verificación? El alumno dejará de ver sus resultados temporalmente.')) return;
            try {
                const res = await window.fetchAPI('/evaluador/examenes/' + examId + '/reabrir-verificacion', { method: 'POST' });
                if (res && res.ok) {
                    window.showAlert('alertEval', 'Verificación reabierta.', 'success');
                    this.verExamen(examId);
                }
            } catch (e) {
                window.showAlert('alertEval', 'Error al reabrir verificación.', 'error');
            }
        },

        /**
         * Reabre el examen completo para que el alumno pueda continuar contestando.
         * @async
         * @function reabrirExamen
         * @param {number} examId - ID del examen.
         * @returns {Promise<void>}
         */
        reabrirExamen: async function (examId) {
            if (!await window.appConfirm('¿Estás seguro de reabrir el examen completo para el alumno? Esto le permitirá seguir contestando y cambiar respuestas. El examen desaparecerá de esta lista hasta que lo vuelva a finalizar.')) return;
            try {
                const res = await window.fetchAPI('/evaluador/examenes/' + examId + '/reabrir-examen', { method: 'POST' });
                if (res && res.ok) {
                    window.showAlert('alertEval', 'Examen reabierto para el alumno.', 'success');
                    this.volverLista();
                }
            } catch (e) {
                window.showAlert('alertEval', 'Error al reabrir examen.', 'error');
            }
        },

        /**
         * Abre el modal de visualización en alta resolución de una justificación gráfica.
         * @function abrirImagenModal
         * @param {string} src - URL de la imagen.
         * @returns {void}
         */
        abrirImagenModal: function (src) {
            const img = document.getElementById('imagenCompletaSrc');
            const modal = document.getElementById('modalVerImagen');
            if (img) img.src = src;
            if (modal) {
                modal.classList.remove('hidden');
                modal.classList.add('flex');
            }
        },

        /**
         * Cierra el modal de vista ampliada de justificaciones.
         * @function cerrarImagenModal
         * @param {Event|null} [e=null] - Evento click.
         * @returns {void}
         */
        cerrarImagenModal: function (e = null) {
            if (e && e.target && e.target.id !== 'modalVerImagen') return;
            const modal = document.getElementById('modalVerImagen');
            const img = document.getElementById('imagenCompletaSrc');
            if (modal) {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }
            if (img) img.src = '';
        },

        // =====================================================================
        // 4. CATEGORÍAS ASIGNADAS Y RECONOCIMIENTO OFICIAL
        // =====================================================================

        /**
         * Recupera el perfil del evaluador y despliega sus categorías asignadas en el subtítulo.
         * @async
         * @function cargarCategoriasAsignadas
         * @returns {Promise<void>}
         */
        cargarCategoriasAsignadas: async function () {
            try {
                const res = await window.fetchAPI('/perfil');
                if (res && res.ok) {
                    const u = await res.json();
                    localStorage.setItem('user', JSON.stringify(u));
                    const descEl = document.getElementById('pageDesc');
                    if (descEl && u.categories && u.categories.length > 0) {
                        descEl.replaceChildren();
                        descEl.appendChild(document.createTextNode('Revisa y califica los exámenes de los participantes '));
                        const sep = document.createElement('span');
                        sep.className = 'text-white/80 ml-2';
                        sep.textContent = '| Categorías asignadas:';
                        descEl.appendChild(sep);
                        u.categories.forEach(cat => {
                            const badge = document.createElement('span');
                            badge.className = 'ri-badge ri-badge-primary ml-1.5 text-[11px] font-bold';
                            badge.textContent = cat.name || '';
                            descEl.appendChild(badge);
                        });
                    }
                }
            } catch (e) {
                console.error('[Evaluador] Error al cargar categorías asignadas:', e);
            }
        },

        /**
         * Carga la vista previa del reconocimiento oficial del evaluador en un iframe.
         * @function cargarReconocimiento
         * @returns {void}
         */
        cargarReconocimiento: function () {
            const user = JSON.parse(localStorage.getItem('user') || '{}');
            const id = user?.id || this.estado.evaluadorId;
            if (!id) return;

            const container = document.getElementById('reconocimientoPreviewContainer');
            const actions   = document.getElementById('reconocimientoActions');
            const url = `${this.estado.baseUrl}/evaluador/${id}/reconocimiento`;

            if (container) {
                container.innerHTML = `
                    <div style="width:100%; background:var(--ri-surface-muted); border-radius:12px; overflow:hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.08);">
                        <iframe id="reconocimientoIframe"
                            src="${url}"
                            style="width:100%; height:85vh; border:none; display:block;"
                            onload="this.parentElement.querySelector('.iframe-loading')?.remove();"
                        ></iframe>
                    </div>`;
            }

            if (actions) {
                actions.classList.remove('hidden');
                actions.classList.add('flex');
            }
        },

        /**
         * Abre la descarga directa del PDF del reconocimiento oficial.
         * @function descargarReconocimiento
         * @returns {void}
         */
        descargarReconocimiento: function () {
            const user = JSON.parse(localStorage.getItem('user') || '{}');
            const id = user?.id || this.estado.evaluadorId;
            if (!id) return;
            window.open(`${this.estado.baseUrl}/evaluador/${id}/reconocimiento?download=true`, '_blank');
        },

        /**
         * Inicializa el módulo evaluador al cargar la vista.
         * @function inicializar
         * @returns {void}
         */
        inicializar: function () {
            this.estado.baseUrl = window.BASE_URL || this.estado.baseUrl;
            const user = JSON.parse(localStorage.getItem('user') || '{}');
            this.estado.evaluadorId = user?.id || null;

            // Control de visibilidad del Panel Admin en base a rol
            if (user && (user.role?.name === 'admin' || user.role?.name === 'coordinator')) {
                const adminSec = document.getElementById('admin-nav-section');
                if (adminSec) adminSec.style.display = 'block';
            }

            const searchInput = document.getElementById('alumnosSearchInput');
            if (searchInput) {
                searchInput.addEventListener('input', () => this.onAlumnosSearch());
            }

            const modalImg = document.getElementById('modalVerImagen');
            if (modalImg) {
                modalImg.addEventListener('click', (ev) => this.cerrarImagenModal(ev));
            }

            document.addEventListener('click', (ev) => {
                const trigger = ev.target?.closest('[data-eval-accion]');
                if (!trigger) return;
                const accion = trigger.getAttribute('data-eval-accion');
                if (accion === 'volver-lista') this.volverLista();
                else if (accion === 'limpiar-busqueda') this.clearAlumnosSearch();
                else if (accion === 'descargar-rec') this.descargarReconocimiento();
                else if (accion === 'cerrar-imagen') this.cerrarImagenModal(null);
            });

            this.cargarExamenes();
            this.cargarCategoriasAsignadas();
        }
    };

    // Publicación en el espacio de nombres institucional
    window.RetoIguana.Evaluador = Evaluador;

    // =========================================================================
    // RETROCOMPATIBILIDAD GLOBAL DIRECTA EN WINDOW
    // =========================================================================
    window.showSection = Evaluador.showSection.bind(Evaluador);
    window.cargarAlumnos = Evaluador.cargarAlumnos.bind(Evaluador);
    window.renderAlumnosCategoryTabs = Evaluador.renderAlumnosCategoryTabs.bind(Evaluador);
    window.setAlumnosCategoryTab = Evaluador.setAlumnosCategoryTab.bind(Evaluador);
    window.onAlumnosSearch = Evaluador.onAlumnosSearch.bind(Evaluador);
    window.clearAlumnosSearch = Evaluador.clearAlumnosSearch.bind(Evaluador);
    window.renderAlumnosPage = Evaluador.renderAlumnosPage.bind(Evaluador);
    window.changeAlumnosPage = Evaluador.changeAlumnosPage.bind(Evaluador);
    window.reenviarCredenciales = Evaluador.reenviarCredenciales.bind(Evaluador);
    window.cargarExamenes = Evaluador.cargarExamenes.bind(Evaluador);
    window.renderCategoryTabs = Evaluador.renderCategoryTabs.bind(Evaluador);
    window.setActiveCategoryTab = Evaluador.setActiveCategoryTab.bind(Evaluador);
    window.renderExamsPage = Evaluador.renderExamsPage.bind(Evaluador);
    window.changeExamsPage = Evaluador.changeExamsPage.bind(Evaluador);
    window.verExamen = Evaluador.verExamen.bind(Evaluador);
    window.calificar = Evaluador.calificar.bind(Evaluador);
    window.volverLista = Evaluador.volverLista.bind(Evaluador);
    window.finalizarVerificacion = Evaluador.finalizarVerificacion.bind(Evaluador);
    window.reabrirVerificacion = Evaluador.reabrirVerificacion.bind(Evaluador);
    window.reabrirExamen = Evaluador.reabrirExamen.bind(Evaluador);
    window.abrirImagenModal = Evaluador.abrirImagenModal.bind(Evaluador);
    window.cerrarImagenModal = Evaluador.cerrarImagenModal.bind(Evaluador);
    window.cargarCategoriasAsignadas = Evaluador.cargarCategoriasAsignadas.bind(Evaluador);
    window.cargarReconocimiento = Evaluador.cargarReconocimiento.bind(Evaluador);
    window.descargarReconocimiento = Evaluador.descargarReconocimiento.bind(Evaluador);

    // Auto-inicialización
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            Evaluador.inicializar();
        });
    } else {
        Evaluador.inicializar();
    }

})(window, document);
