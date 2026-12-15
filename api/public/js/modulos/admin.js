/**
 * @fileoverview Panel de Administración Central - Reto Iguana ITNN
 * @description Gestión integral del concurso: métricas en tiempo real, usuarios (alumnos,
 *              evaluadores, coordinadores), eventos de convocatoria, banco de preguntas con
 *              editor enriquecido Quill y fórmulas matemáticas (MathJax), seguimiento de
 *              exámenes en curso, y ranking institucional con generación de reconocimientos.
 * @module RetoIguana/Admin
 * @author Tecnológico Nacional de México / Instituto Tecnológico del Norte de Nayarit
 * @version 1.0.0
 */

(function (window, document) {
    'use strict';

    window.RetoIguana = window.RetoIguana || {};

    /**
     * @namespace Admin
     * @description Controlador del Panel de Administración de Reto Iguana ITNN.
     */
    const Admin = {
        /**
         * @property {Object} estado - Estado global de la vista administrativa.
         */
        estado: {
            allUsers: [],
            allEventos: [],
            allPreguntas: [],
            allCategorias: [],
            currentFilter: 'all',
            currentCatId: 1,
            isLive: true,
            isFetching: false,
            staffSearchQuery: '',
            studentSearchQuery: '',
            staffCurrentPage: 1,
            studentCurrentPage: 1,
            USERS_PAGE_SIZE: 10,
            currentRankingData: [],
            currentRankingTab: 'General',
            rankingCurrentPage: 1,
            RANKING_PAGE_SIZE: 10,
            questionEditor: null,
            optionEditors: {},
            quillModules: {
                toolbar: [
                    [{ 'font': [] }, { 'size': ['small', false, 'large', 'huge'] }],
                    [{ 'color': [] }, { 'background': [] }],
                    ['bold', 'italic', 'underline'],
                    [{ 'script': 'sub'}, { 'script': 'super' }],
                    ['image', 'formula'],
                    ['clean']
                ]
            }
        },

        // =====================================================================
        // 1. NAVEGACIÓN Y CAMBIO DE SECCIÓN
        // =====================================================================

        /**
         * Alterna la visualización entre las distintas secciones del panel administrativo.
         * @function showSection
         * @memberof module:RetoIguana/Admin
         * @param {string} name - Nombre identificador de la sección ('dashboard', 'usuarios', 'alumnos', 'eventos', 'seguimiento', 'preguntas', 'ranking').
         * @returns {void}
         */
        showSection(name) {
            document.querySelectorAll('.section-panel').forEach(s => s.style.display = 'none');
            document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active', 'is-active'));
            
            const targetSec = document.getElementById('sec-' + name);
            if (targetSec) targetSec.style.display = 'block';
            
            const targetMenu = document.getElementById('menu-' + name);
            if (targetMenu) targetMenu.classList.add('active', 'is-active');

            if (name === 'usuarios' || name === 'alumnos') this.cargarUsuarios();
            if (name === 'eventos') this.cargarEventos();
            if (name === 'seguimiento') this.cargarSeguimiento();
            if (name === 'preguntas') this.cargarPreguntas();
            if (name === 'ranking') this.cargarRanking();
        },

        // =====================================================================
        // 2. MODALES DE USUARIOS
        // =====================================================================

        /**
         * Abre el modal de creación de usuario ajustando campos para alumno o staff.
         * @function abrirModalUsuario
         * @memberof module:RetoIguana/Admin
         * @param {string} type - Tipo de usuario a crear ('student' o 'staff').
         * @returns {void}
         */
        abrirModalUsuario(type) {
            const titleEl = document.querySelector('#modalUsuario h3');
            const roleContainer = document.getElementById('nu-role-container');
            const roleSelect = document.getElementById('nu-role');
            
            const form = document.querySelector('#modalUsuario form');
            if (form) form.reset();

            const alertM = document.getElementById('alertModal');
            if (alertM) { alertM.style.display = 'none'; alertM.textContent = ''; }

            if (type === 'student') {
                if (titleEl) titleEl.innerHTML = '<i class="fas fa-user-graduate" style="color:var(--ri-accent);"></i> Nuevo Alumno';
                if (roleSelect) roleSelect.innerHTML = '<option value="student" selected>Alumno</option>';
                if (roleContainer) roleContainer.style.display = 'none';
                const sFields = document.getElementById('studentFields');
                if (sFields) sFields.style.display = 'block';
                const cContainer = document.getElementById('nu-categories-container');
                if (cContainer) cContainer.style.display = 'block';
            } else {
                if (titleEl) titleEl.innerHTML = '<i class="fas fa-user-tie" style="color:var(--ri-accent);"></i> Nuevo Usuario (Personal)';
                if (roleSelect) {
                    roleSelect.innerHTML = `
                        <option value="">Seleccionar rol...</option>
                        <option value="evaluator">Evaluador / Maestro Revisor</option>
                        <option value="coordinator">Coordinador del Examen</option>
                    `;
                }
                if (roleContainer) roleContainer.style.display = 'block';
                const sFields = document.getElementById('studentFields');
                if (sFields) sFields.style.display = 'none';
                const cContainer = document.getElementById('nu-categories-container');
                if (cContainer) cContainer.style.display = 'none';
            }

            const modal = document.getElementById('modalUsuario');
            if (modal) modal.classList.add('show');
        },

        /**
         * Cierra el modal de creación de usuario.
         * @function cerrarModal
         * @memberof module:RetoIguana/Admin
         * @returns {void}
         */
        cerrarModal() {
            const modal = document.getElementById('modalUsuario');
            if (modal) modal.classList.remove('show');
        },

        /**
         * Alterna la visibilidad de campos de estudiante según el rol seleccionado.
         * @function toggleStudentFields
         * @memberof module:RetoIguana/Admin
         * @returns {void}
         */
        toggleStudentFields() {
            const roleEl = document.getElementById('nu-role');
            const role = roleEl ? roleEl.value : '';
            const sFields = document.getElementById('studentFields');
            if (sFields) sFields.style.display = role === 'student' ? 'block' : 'none';
            const cContainer = document.getElementById('nu-categories-container');
            if (cContainer) cContainer.style.display = ['student', 'evaluator', 'coordinator'].includes(role) ? 'block' : 'none';
        },

        /**
         * Abre el modal de edición de usuario precargando sus datos.
         * @function abrirModalEditUsuario
         * @memberof module:RetoIguana/Admin
         * @param {number|string} id - ID del usuario a editar.
         * @returns {void}
         */
        abrirModalEditUsuario(id) {
            const u = this.estado.allUsers.find(x => x.id === id);
            if (!u) return;
            
            const titleEl = document.querySelector('#modalEditUsuario h3');
            const roleContainer = document.getElementById('eu-role-container');
            const roleSelect = document.getElementById('eu-role');
            
            const alertE = document.getElementById('alertEditModal');
            if (alertE) { alertE.style.display = 'none'; alertE.textContent = ''; }

            const setVal = (elmId, val) => {
                const el = document.getElementById(elmId);
                if (el) el.value = val !== undefined && val !== null ? val : '';
            };

            setVal('eu-id', u.id);
            setVal('eu-name', u.name);
            setVal('eu-email', u.email);
            setVal('eu-password', '');
            setVal('eu-school', u.school || '');
            setVal('eu-control', u.control_number || '');
            setVal('eu-curp', u.curp || '');
            setVal('eu-gender', u.gender || '');
            setVal('eu-phone', u.phone || '');

            const roleName = u.role?.name || '';

            if (roleName === 'student') {
                if (titleEl) titleEl.innerHTML = '<i class="fas fa-user-edit" style="color:var(--ri-accent);"></i> Editar Alumno';
                if (roleSelect) roleSelect.innerHTML = '<option value="student" selected>Alumno</option>';
                if (roleContainer) roleContainer.style.display = 'none';
                const sFields = document.getElementById('editStudentFields');
                if (sFields) sFields.style.display = 'block';
                const cContainer = document.getElementById('eu-categories-container');
                if (cContainer) cContainer.style.display = 'block';
            } else {
                if (titleEl) titleEl.innerHTML = '<i class="fas fa-user-edit" style="color:var(--ri-accent);"></i> Editar Usuario (Personal)';
                if (roleSelect) {
                    roleSelect.innerHTML = `
                        <option value="evaluator">Evaluador / Maestro Revisor</option>
                        <option value="coordinator">Coordinador del Examen</option>
                    `;
                    roleSelect.value = roleName;
                }
                if (roleContainer) roleContainer.style.display = 'block';
                const sFields = document.getElementById('editStudentFields');
                if (sFields) sFields.style.display = 'none';
                const cContainer = document.getElementById('eu-categories-container');
                if (cContainer) cContainer.style.display = ['student', 'evaluator', 'coordinator'].includes(roleName) ? 'block' : 'none';
            }
            
            // Cargar categorias del usuario
            document.querySelectorAll('input[name="eu_cat"]').forEach(cb => cb.checked = false);
            if (u.categories && u.categories.length) {
                u.categories.forEach(c => {
                    const cb = document.getElementById('eu-cat-' + c.id);
                    if (cb) cb.checked = true;
                });
            }

            const modal = document.getElementById('modalEditUsuario');
            if (modal) modal.classList.add('show');
        },

        /**
         * Cierra el modal de edición de usuario.
         * @function cerrarModalEdit
         * @memberof module:RetoIguana/Admin
         * @returns {void}
         */
        cerrarModalEdit() {
            const modal = document.getElementById('modalEditUsuario');
            if (modal) modal.classList.remove('show');
        },

        /**
         * Alterna la visibilidad de campos de edición según el rol en modal de edición.
         * @function toggleEditStudentFields
         * @memberof module:RetoIguana/Admin
         * @returns {void}
         */
        toggleEditStudentFields() {
            const roleEl = document.getElementById('eu-role');
            const role = roleEl ? roleEl.value : '';
            const sFields = document.getElementById('editStudentFields');
            if (sFields) sFields.style.display = role === 'student' ? 'block' : 'none';
            const cContainer = document.getElementById('eu-categories-container');
            if (cContainer) cContainer.style.display = ['student', 'evaluator', 'coordinator'].includes(role) ? 'block' : 'none';
        },

        // =====================================================================
        // 3. CRUD DE USUARIOS
        // =====================================================================

        /**
         * Envía petición para registrar un nuevo usuario y notificar credenciales.
         * @async
         * @function crearUsuario
         * @memberof module:RetoIguana/Admin
         * @param {Event} e - Evento submit del formulario.
         * @returns {Promise<void>}
         */
        async crearUsuario(e) {
            if (e) e.preventDefault();
            const btn = document.getElementById('btnCrearUsuario');
            if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Enviando...'; }
            
            const body = {
                name: document.getElementById('nu-name')?.value,
                email: document.getElementById('nu-email')?.value,
                role: document.getElementById('nu-role')?.value,
            };
            if (body.role === 'student') {
                body.school = document.getElementById('nu-school')?.value;
                body.control_number = document.getElementById('nu-control')?.value;
                body.curp = document.getElementById('nu-curp')?.value;
                body.gender = document.getElementById('nu-gender')?.value;
                body.phone = document.getElementById('nu-phone')?.value;
            }
            if (['student', 'evaluator', 'coordinator'].includes(body.role)) {
                body.categories = Array.from(document.querySelectorAll('input[name="nu_cat"]:checked')).map(cb => parseInt(cb.value));
            }

            try {
                const res = await window.fetchAPI('/admin/usuarios', { method: 'POST', body: JSON.stringify(body) });
                if (!res) return;
                const data = await res.json();
                if (res.ok) {
                    window.showAlert('alertUsuarios', data.message, 'success');
                    this.cerrarModal();
                    if (e && e.target) e.target.reset();
                    this.cargarUsuarios();
                    this.cargarStats();
                } else {
                    window.showAlert('alertModal', Object.values(data.errors || {}).flat().join(' '), 'error');
                }
            } catch (err) {
                window.showAlert('alertModal', 'Error al procesar el registro.', 'error');
            } finally {
                if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fas fa-paper-plane"></i> Crear y Enviar Credenciales'; }
            }
        },

        /**
         * Actualiza los datos de un usuario existente.
         * @async
         * @function actualizarUsuarioAction
         * @memberof module:RetoIguana/Admin
         * @param {Event} e - Evento submit del formulario.
         * @returns {Promise<void>}
         */
        async actualizarUsuarioAction(e) {
            if (e) e.preventDefault();
            const id = document.getElementById('eu-id')?.value;
            const btn = document.getElementById('btnEditarUsuario');
            if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Guardando...'; }
            
            const body = {
                name: document.getElementById('eu-name')?.value,
                email: document.getElementById('eu-email')?.value,
                role: document.getElementById('eu-role')?.value,
            };
            const pass = document.getElementById('eu-password')?.value;
            if (pass) body.password = pass;

            if (body.role === 'student') {
                body.school = document.getElementById('eu-school')?.value;
                body.control_number = document.getElementById('eu-control')?.value;
                body.curp = document.getElementById('eu-curp')?.value;
                body.gender = document.getElementById('eu-gender')?.value;
                body.phone = document.getElementById('eu-phone')?.value;
            }
            if (['student', 'evaluator', 'coordinator'].includes(body.role)) {
                body.categories = Array.from(document.querySelectorAll('input[name="eu_cat"]:checked')).map(cb => parseInt(cb.value));
            }

            try {
                const res = await window.fetchAPI('/admin/usuarios/' + id, { method: 'PUT', body: JSON.stringify(body) });
                if (!res) return;
                const data = await res.json();
                if (res.ok) {
                    window.showAlert('alertUsuarios', data.message, 'success');
                    this.cerrarModalEdit();
                    this.cargarUsuarios();
                    this.cargarStats();
                } else {
                    window.showAlert('alertEditModal', Object.values(data.errors || {}).flat().join(' '), 'error');
                }
            } catch (err) {
                window.showAlert('alertEditModal', 'Error al guardar cambios.', 'error');
            } finally {
                if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fas fa-save"></i> Guardar Cambios'; }
            }
        },

        /**
         * Elimina un usuario del sistema previa confirmación.
         * @async
         * @function eliminarUsuario
         * @memberof module:RetoIguana/Admin
         * @param {number|string} id - ID del usuario.
         * @param {string} nombre - Nombre del usuario.
         * @returns {Promise<void>}
         */
        async eliminarUsuario(id, nombre) {
            if (typeof window.appConfirm !== 'function') return;
            const ok = await window.appConfirm('¿Eliminar a ' + nombre + '?', 'Confirmar Eliminación');
            if (!ok) return;

            try {
                const res = await window.fetchAPI('/admin/usuarios/' + id, { method: 'DELETE' });
                if (!res) return;
                const data = await res.json();
                window.showAlert('alertUsuarios', data.message, res.ok ? 'success' : 'error');
                this.cargarUsuarios();
                this.cargarStats();
            } catch (e) {
                window.showAlert('alertUsuarios', 'Error al eliminar usuario.', 'error');
            }
        },

        /**
         * Carga el listado completo de usuarios desde el backend.
         * @async
         * @function cargarUsuarios
         * @memberof module:RetoIguana/Admin
         * @returns {Promise<void>}
         */
        async cargarUsuarios() {
            try {
                const res = await window.fetchAPI('/admin/usuarios');
                if (!res) return;
                this.estado.allUsers = await res.json();
                this.renderUsers();
            } catch (e) {
                console.error('Fetch error:', e);
                window.showAlert('alertEvento', 'Error al cargar usuarios. Verifica tu conexión.', 'error');
            }
        },

        /**
         * Filtra usuarios tipo personal según el término ingresado.
         * @function onSearchStaff
         * @memberof module:RetoIguana/Admin
         * @returns {void}
         */
        onSearchStaff() {
            const input = document.getElementById('buscarStaffInput');
            this.estado.staffSearchQuery = input ? input.value.toLowerCase().trim() : '';
            this.estado.staffCurrentPage = 1;
            this.renderUsers();
        },

        /**
         * Filtra usuarios tipo alumno según el término ingresado.
         * @function onSearchStudent
         * @memberof module:RetoIguana/Admin
         * @returns {void}
         */
        onSearchStudent() {
            const input = document.getElementById('buscarStudentInput');
            this.estado.studentSearchQuery = input ? input.value.toLowerCase().trim() : '';
            this.estado.studentCurrentPage = 1;
            this.renderUsers();
        },

        /**
         * Cambia la página visible de la tabla de personal.
         * @function changeStaffPage
         * @memberof module:RetoIguana/Admin
         * @param {number} page - Número de página de destino.
         * @returns {void}
         */
        changeStaffPage(page) {
            this.estado.staffCurrentPage = page;
            this.renderUsers();
        },

        /**
         * Cambia la página visible de la tabla de alumnos.
         * @function changeStudentPage
         * @memberof module:RetoIguana/Admin
         * @param {number} page - Número de página de destino.
         * @returns {void}
         */
        changeStudentPage(page) {
            this.estado.studentCurrentPage = page;
            this.renderUsers();
        },

        /**
         * Renderiza la paginación numérica reutilizable.
         * @function renderPagination
         * @memberof module:RetoIguana/Admin
         * @param {string} btnsId - ID del contenedor de botones.
         * @param {string} infoId - ID del contenedor de información.
         * @param {number} totalItems - Cantidad total de registros.
         * @param {number} currentPage - Página activa.
         * @param {number} pageSize - Registros por página.
         * @param {string} pageChangeFnName - Nombre de la función de callback.
         * @returns {void}
         */
        renderPagination(btnsId, infoId, totalItems, currentPage, pageSize, pageChangeFnName) {
            const btnsContainer = document.getElementById(btnsId);
            const infoContainer = document.getElementById(infoId);
            if (!btnsContainer || !infoContainer) return;

            const totalPages = Math.ceil(totalItems / pageSize) || 1;
            const start = totalItems === 0 ? 0 : (currentPage - 1) * pageSize + 1;
            const end = Math.min(currentPage * pageSize, totalItems);
            infoContainer.textContent = `Mostrando ${start}-${end} de ${totalItems}`;

            let btnsHtml = `
                <button type="button" class="ri-btn ${currentPage === 1 ? 'opacity-50 cursor-not-allowed' : 'cursor-pointer'} ri-btn-outline text-[11px]" style="padding: 4px 10px; background: ${currentPage === 1 ? 'var(--ri-surface-muted)' : 'var(--ri-surface)'}; border: 1px solid var(--ri-border-strong); color: ${currentPage === 1 ? 'var(--ri-text-soft)' : 'var(--ri-text)'};" ${currentPage === 1 ? 'disabled' : ''} onclick="${pageChangeFnName}(${currentPage - 1})">
                    <i class="fas fa-chevron-left text-[10px]"></i>
                </button>
            `;

            let startPage = Math.max(1, currentPage - 2);
            let endPage = Math.min(totalPages, startPage + 4);
            if (endPage - startPage < 4) {
                startPage = Math.max(1, endPage - 4);
            }

            for (let i = startPage; i <= endPage; i++) {
                const isCurrent = i === currentPage;
                btnsHtml += `
                    <button type="button" class="ri-btn ${isCurrent ? 'ri-btn-primary' : 'ri-btn-outline'} text-[11px]" style="padding: 4px 10px; font-weight: 700; ${isCurrent ? '' : 'background: var(--ri-surface); color: var(--ri-text); border: 1px solid var(--ri-border-strong);'}" onclick="${pageChangeFnName}(${i})">
                        ${i}
                    </button>
                `;
            }

            btnsHtml += `
                <button type="button" class="ri-btn ${currentPage === totalPages ? 'opacity-50 cursor-not-allowed' : 'cursor-pointer'} ri-btn-outline text-[11px]" style="padding: 4px 10px; background: ${currentPage === totalPages ? 'var(--ri-surface-muted)' : 'var(--ri-surface)'}; border: 1px solid var(--ri-border-strong); color: ${currentPage === totalPages ? 'var(--ri-text-soft)' : 'var(--ri-text)'};" ${currentPage === totalPages ? 'disabled' : ''} onclick="${pageChangeFnName}(${currentPage + 1})">
                    <i class="fas fa-chevron-right text-[10px]"></i>
                </button>
            `;

            btnsContainer.innerHTML = btnsHtml;
        },

        /**
         * Renderiza las tablas de personal y de alumnos participantes.
         * @function renderUsers
         * @memberof module:RetoIguana/Admin
         * @returns {void}
         */
        renderUsers() {
            let staff = this.estado.allUsers.filter(u => u.role?.name !== 'student');
            let students = this.estado.allUsers.filter(u => u.role?.name === 'student');
            
            const activeEvent = this.estado.allEventos.find(h => h.is_active);
            if (activeEvent) {
                students = students.filter(u => {
                    if (!u.exams || u.exams.length === 0) return true;
                    return u.exams.some(e => e.exam_schedule_id === activeEvent.id);
                });
            }
            
            const roleBadges = { 
                admin: '<span class="ri-badge ri-badge-primary">Admin</span>', 
                coordinator: '<span class="ri-badge ri-badge-primary">Coordinador</span>', 
                evaluator: '<span class="ri-badge ri-badge-gold">Evaluador</span>', 
                student: '<span class="ri-badge ri-badge-accent">Alumno</span>' 
            };
            
            if (this.estado.staffSearchQuery) {
                staff = staff.filter(u => 
                    u.name.toLowerCase().includes(this.estado.staffSearchQuery) || 
                    u.email.toLowerCase().includes(this.estado.staffSearchQuery) ||
                    (u.role?.name && u.role.name.toLowerCase().includes(this.estado.staffSearchQuery))
                );
            }

            if (this.estado.studentSearchQuery) {
                students = students.filter(u => 
                    u.name.toLowerCase().includes(this.estado.studentSearchQuery) || 
                    u.email.toLowerCase().includes(this.estado.studentSearchQuery) ||
                    (u.school && u.school.toLowerCase().includes(this.estado.studentSearchQuery)) ||
                    (u.control_number && u.control_number.toLowerCase().includes(this.estado.studentSearchQuery))
                );
            }

            // Paginate Staff
            const totalStaff = staff.length;
            const totalStaffPages = Math.ceil(totalStaff / this.estado.USERS_PAGE_SIZE) || 1;
            if (this.estado.staffCurrentPage > totalStaffPages) this.estado.staffCurrentPage = totalStaffPages;
            const staffStart = (this.estado.staffCurrentPage - 1) * this.estado.USERS_PAGE_SIZE;
            const pagedStaff = staff.slice(staffStart, staffStart + this.estado.USERS_PAGE_SIZE);

            // Paginate Students
            const totalStudents = students.length;
            const totalStudentPages = Math.ceil(totalStudents / this.estado.USERS_PAGE_SIZE) || 1;
            if (this.estado.studentCurrentPage > totalStudentPages) this.estado.studentCurrentPage = totalStudentPages;
            const studentStart = (this.estado.studentCurrentPage - 1) * this.estado.USERS_PAGE_SIZE;
            const pagedStudents = students.slice(studentStart, studentStart + this.estado.USERS_PAGE_SIZE);

            // Render Staff Table
            const escStaff = (s) => String(s ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
            const escJsArg = (s) => JSON.stringify(String(s ?? '')).replace(/"/g, '&quot;');
            const staffTbody = document.getElementById('staffBody');
            if (staffTbody) {
                if (!pagedStaff.length) {
                    staffTbody.innerHTML = '<tr><td colspan="6" style="text-align:center;">Sin personal registrado</td></tr>';
                } else {
                    staffTbody.innerHTML = pagedStaff.map(u => {
                        const safeId = Number(u.id) || 0;
                        return `<tr>
                        <td><strong>${escStaff(u.name)}</strong></td>
                        <td>${escStaff(u.email)}</td>
                        <td>${roleBadges[u.role?.name] || '-'}</td>
                        <td>${u.last_login_at ? '<span class="ri-badge ri-badge-accent">Activo</span>' : '<span class="ri-badge ri-badge-muted">Pendiente</span>'}</td>
                        <td>${u.last_login_at ? escStaff(new Date(u.last_login_at).toLocaleString()) : 'Nunca'}</td>
                        <td>
                            ${u.role?.name === 'evaluator' ? `
                                <button class="ri-btn ri-btn-outline text-[11px]" style="background:var(--ri-accent);color:var(--ri-text-inverse);margin-right:4px;" onclick="abrirReconocimientoEspecial(${safeId}, 'evaluador', '', '')" title="Ver Reconocimiento"><i class="fas fa-award"></i></button>
                                <button class="ri-btn ri-btn-outline text-[11px]" style="background:var(--ri-primary-light);color:var(--ri-text-inverse);margin-right:4px;" onclick="enviarReconocimientoDirecto(${safeId}, 'evaluador', ${escJsArg(u.name)})" title="Enviar Reconocimiento por Correo"><i class="fas fa-paper-plane"></i></button>
                            ` : ''}
                            ${u.role?.name !== 'admin' ? `
                                <button class="ri-btn ri-btn-outline text-[11px]" style="background:var(--ri-amber);color:var(--ri-text-inverse);margin-right:4px;" onclick="reenviarCredenciales(${safeId}, ${escJsArg(u.name)})" title="Reenviar Credenciales"><i class="fas fa-envelope"></i></button>
                                <button class="ri-btn ri-btn-outline text-[11px]" style="background:var(--ri-accent);color:var(--ri-text-inverse);margin-right:4px;" onclick="abrirModalEditUsuario(${safeId})" title="Editar"><i class="fas fa-edit"></i></button>
                                <button class="ri-btn ri-btn-danger text-[11px]" onclick="eliminarUsuario(${safeId}, ${escJsArg(u.name)})" title="Eliminar"><i class="fas fa-trash"></i></button>
                            ` : ''}
                        </td>
                    </tr>`;
                    }).join('');
                }
            }
            this.renderPagination('staffPaginationBtns', 'staffPaginationInfo', totalStaff, this.estado.staffCurrentPage, this.estado.USERS_PAGE_SIZE, 'changeStaffPage');

            // Render Students Table
            const studentsTbody = document.getElementById('studentsBody');
            if (studentsTbody) {
                if (!pagedStudents.length) {
                    studentsTbody.innerHTML = '<tr><td colspan="8" style="text-align:center;">Sin alumnos participantes</td></tr>';
                } else {
                    const esc = (s) => String(s ?? '')
                        .replace(/&/g, '&amp;')
                        .replace(/</g, '&lt;')
                        .replace(/>/g, '&gt;')
                        .replace(/"/g, '&quot;')
                        .replace(/'/g, '&#039;');
                    studentsTbody.innerHTML = pagedStudents.map(u => `<tr>
                        <td><strong>${esc(u.name)}</strong></td>
                        <td>${esc(u.email)}</td>
                        <td><span class="ri-badge ri-badge-muted">Protegida (Hash)</span></td>
                        <td>${esc(u.school || '-')}</td>
                        <td>${esc(u.control_number || '-')}</td>
                        <td>${u.last_login_at ? '<span class="ri-badge ri-badge-accent">Activo</span>' : '<span class="ri-badge ri-badge-muted">Pendiente</span>'}</td>
                        <td>${u.last_login_at ? esc(new Date(u.last_login_at).toLocaleString()) : 'Nunca'}</td>
                        <td>
                            <button class="ri-btn ri-btn-outline text-[11px]" style="background:var(--ri-accent);color:var(--ri-text-inverse);margin-right:4px;" onclick="abrirReconocimiento(${Number(u.id) || 0})" title="Ver Reconocimiento"><i class="fas fa-award"></i></button>
                            <button class="ri-btn ri-btn-outline text-[11px]" style="background:var(--ri-primary-light);color:var(--ri-text-inverse);margin-right:4px;" onclick="enviarReconocimientoDirecto(${Number(u.id) || 0}, 'participacion', '${esc(u.name)}')" title="Enviar Reconocimiento por Correo"><i class="fas fa-paper-plane"></i></button>
                            <button class="ri-btn ri-btn-outline text-[11px]" style="background:var(--ri-amber);color:var(--ri-text-inverse);margin-right:4px;" onclick="reenviarCredenciales(${Number(u.id) || 0},'${esc(u.name)}')" title="Reenviar Credenciales"><i class="fas fa-envelope"></i></button>
                            <button class="ri-btn ri-btn-outline text-[11px]" style="background:var(--ri-accent);color:var(--ri-text-inverse);margin-right:4px;" onclick="abrirModalEditUsuario(${Number(u.id) || 0})" title="Editar"><i class="fas fa-edit"></i></button>
                            <button class="ri-btn ri-btn-danger text-[11px]" onclick="eliminarUsuario(${Number(u.id) || 0},'${esc(u.name)}')" title="Eliminar"><i class="fas fa-trash"></i></button>
                        </td>
                    </tr>`).join('');
                }
            }
            this.renderPagination('studentPaginationBtns', 'studentPaginationInfo', totalStudents, this.estado.studentCurrentPage, this.estado.USERS_PAGE_SIZE, 'changeStudentPage');
        },

        /**
         * Abre el certificado o reconocimiento de participación de un alumno.
         * @function abrirReconocimiento
         * @memberof module:RetoIguana/Admin
         * @param {number|string} id - ID del alumno.
         * @returns {void}
         */
        abrirReconocimiento(id) {
            window.open((window.BASE_URL || '') + '/admin/usuarios/' + id + '/reconocimiento', '_blank');
        },

        /**
         * Abre un reconocimiento especial con parámetros específicos.
         * @function abrirReconocimientoEspecial
         * @memberof module:RetoIguana/Admin
         * @param {number|string} id - ID del usuario.
         * @param {string} tipo - Tipo de reconocimiento.
         * @param {string} lugar - Posición/lugar ('1', '2', '3').
         * @param {string} categoria - Disciplina o categoría académica.
         * @returns {void}
         */
        abrirReconocimientoEspecial(id, tipo, lugar, categoria) {
            let url = (window.BASE_URL || '') + '/admin/usuarios/' + id + '/reconocimiento?tipo=' + tipo;
            if (lugar) url += '&lugar=' + lugar;
            if (categoria) url += '&categoria=' + encodeURIComponent(categoria);
            window.open(url, '_blank');
        },

        /**
         * Envía por correo electrónico el reconocimiento oficial al destinatario.
         * @async
         * @function enviarReconocimientoDirecto
         * @memberof module:RetoIguana/Admin
         * @param {number|string} id - ID del usuario.
         * @param {string} tipo - Tipo de certificado.
         * @param {string} nombre - Nombre del usuario.
         * @returns {Promise<void>}
         */
        async enviarReconocimientoDirecto(id, tipo, nombre) {
            if (typeof window.appConfirm !== 'function') return;
            const ok = await window.appConfirm('¿Deseas generar y enviar el reconocimiento oficial por correo a ' + nombre + '?', 'Enviar Reconocimiento');
            if (!ok) return;

            try {
                const endpoint = tipo === 'evaluador' ? `/evaluador/${id}/enviar-reconocimiento` : `/admin/usuarios/${id}/enviar-reconocimiento`;
                const formData = new FormData();
                formData.append('tipo', tipo);
                
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
                const res = await fetch((window.BASE_URL || '') + endpoint, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrfToken },
                    body: formData
                });
                const data = await res.json();
                if (res.ok) {
                    window.showAlert('alertUsuarios', data.message || 'El correo ha sido enviado con éxito a ' + nombre, 'success');
                } else {
                    window.showAlert('alertUsuarios', data.message || 'Error al intentar enviar el correo.', 'error');
                }
            } catch (e) { 
                console.error(e);
                window.showAlert('alertUsuarios', 'Error de conexión con el servidor.', 'error'); 
            }
        },

        /**
         * Regenera y reenvía credenciales de acceso al correo de un usuario.
         * @async
         * @function reenviarCredenciales
         * @memberof module:RetoIguana/Admin
         * @param {number|string} id - ID del usuario.
         * @param {string} nombre - Nombre del usuario.
         * @returns {Promise<void>}
         */
        async reenviarCredenciales(id, nombre) {
            if (typeof window.appConfirm !== 'function') return;
            const ok = await window.appConfirm('¿Generar y enviar nueva contraseña por correo a ' + nombre + '?', 'Reenviar Credenciales');
            if (!ok) return;

            try {
                const resCred = await window.fetchAPI('/admin/usuarios/' + id + '/reenviar-credenciales', { method: 'POST' });
                if (!resCred) return;
                const data = await resCred.json();
                window.showAlert('alertUsuarios', data.message, resCred.ok ? 'success' : 'error');
                if (resCred.ok) this.cargarUsuarios();
            } catch (e) {
                window.showAlert('alertUsuarios', 'Error de conexión.', 'error');
            }
        },

        // =====================================================================
        // 4. EVENTOS DE CONVOCATORIA
        // =====================================================================

        /**
         * Carga los eventos del concurso desde el servidor y los renderiza en la tabla.
         * @async
         * @function cargarEventos
         * @memberof module:RetoIguana/Admin
         * @returns {Promise<void>}
         */
        async cargarEventos() {
            try {
                const res = await window.fetchAPI('/admin/eventos');
                if (!res) return;
                this.estado.allEventos = await res.json();
                const data = this.estado.allEventos;
                const tbody = document.getElementById('eventosBody');
                if (!tbody) return;

                if (!data.length) {
                    tbody.innerHTML = '<tr><td colspan="5" style="text-align:center;">Sin eventos creados</td></tr>';
                    return;
                }
                
                const parseLocal = (dtStr) => {
                    if (!dtStr) return new Date();
                    const clean = dtStr.substring(0, 19).replace('T', ' ');
                    return new Date(clean);
                };
                
                const now = new Date();
                tbody.innerHTML = data.map(h => {
                    const start = parseLocal(h.start_at);
                    const end = parseLocal(h.end_at);
                    let estado = '<span class="ri-badge ri-badge-muted">Inactivo</span>';
                    if (h.is_active) {
                        if (now < start) estado = '<span class="ri-badge ri-badge-primary">Programado</span>';
                        else if (now >= start && now <= end) estado = '<span class="ri-badge ri-badge-accent">EVENTO ACTIVO</span>';
                        else estado = '<span class="ri-badge ri-badge-danger">Finalizado (Activo)</span>';
                    }
                    
                    return `<tr>
                        <td><strong>${h.title}</strong> ${h.is_active ? '⭐' : ''}</td>
                        <td>${start.toLocaleString('es-MX')}</td>
                        <td>${end.toLocaleString('es-MX')}</td>
                        <td>${estado}</td>
                        <td>
                            <button class="ri-btn ri-btn-outline text-[11px]" style="background:var(--ri-accent);color:var(--ri-text-inverse);margin-right:4px;" onclick="abrirModalEditEvento(${h.id})"><i class="fas fa-edit"></i></button>
                            <button class="ri-btn ri-btn-danger text-[11px]" onclick="eliminarEvento(${h.id})"><i class="fas fa-trash"></i></button>
                        </td>
                    </tr>`;
                }).join('');
            } catch (e) {
                console.error('Fetch error:', e);
                window.showAlert('alertEvento', 'Error al cargar eventos. Verifica tu conexión.', 'error');
            }
        },

        /**
         * Abre modal de edición de evento con sus fechas precargadas.
         * @function abrirModalEditEvento
         * @memberof module:RetoIguana/Admin
         * @param {number|string} id - ID del evento.
         * @returns {void}
         */
        abrirModalEditEvento(id) {
            const h = this.estado.allEventos.find(x => x.id === id);
            if (!h) return;
            document.getElementById('eh-id').value = h.id;
            document.getElementById('eh-title').value = h.title;
            document.getElementById('eh-start').value = h.start_at.replace(' ', 'T').substring(0, 16);
            document.getElementById('eh-end').value = h.end_at.replace(' ', 'T').substring(0, 16);
            document.getElementById('eh-active').checked = h.is_active;
            
            const modal = document.getElementById('modalEditEvento');
            if (modal) modal.classList.add('show');
        },

        /**
         * Cierra el modal de edición de evento.
         * @function cerrarModalEditEvento
         * @memberof module:RetoIguana/Admin
         * @returns {void}
         */
        cerrarModalEditEvento() {
            const modal = document.getElementById('modalEditEvento');
            if (modal) modal.classList.remove('show');
        },

        /**
         * Actualiza un evento en el servidor.
         * @async
         * @function actualizarEventoAction
         * @memberof module:RetoIguana/Admin
         * @param {Event} e - Evento submit.
         * @returns {Promise<void>}
         */
        async actualizarEventoAction(e) {
            if (e) e.preventDefault();
            const id = document.getElementById('eh-id')?.value;
            const body = {
                title: document.getElementById('eh-title')?.value,
                start_at: document.getElementById('eh-start')?.value,
                end_at: document.getElementById('eh-end')?.value,
                is_active: document.getElementById('eh-active')?.checked
            };
            try {
                const res = await window.fetchAPI('/admin/eventos/' + id, { method: 'PUT', body: JSON.stringify(body) });
                if (!res) return;
                const data = await res.json();
                if (res.ok) {
                    window.showAlert('alertEvento', 'Evento actualizado.', 'success');
                    this.cerrarModalEditEvento();
                    this.cargarEventos();
                } else {
                    window.showAlert('alertEditEvento', Object.values(data.errors || {}).flat().join(' '), 'error');
                }
            } catch (err) {
                window.showAlert('alertEditEvento', 'Error al actualizar evento.', 'error');
            }
        },

        /**
         * Abre el modal de creación de un nuevo evento.
         * @function abrirModalEvento
         * @memberof module:RetoIguana/Admin
         * @returns {void}
         */
        abrirModalEvento() {
            const modal = document.getElementById('modalEvento');
            if (modal) modal.classList.add('show');
        },

        /**
         * Cierra el modal de creación de evento.
         * @function cerrarModalEvento
         * @memberof module:RetoIguana/Admin
         * @returns {void}
         */
        cerrarModalEvento() {
            const modal = document.getElementById('modalEvento');
            if (modal) modal.classList.remove('show');
        },

        /**
         * Elimina un evento previa confirmación.
         * @async
         * @function eliminarEvento
         * @memberof module:RetoIguana/Admin
         * @param {number|string} id - ID del evento.
         * @returns {Promise<void>}
         */
        async eliminarEvento(id) {
            if (typeof window.appConfirm !== 'function') return;
            const ok = await window.appConfirm('¿Seguro que deseas eliminar este evento?', 'Eliminar Evento');
            if (!ok) return;

            try {
                const res = await window.fetchAPI('/admin/eventos/' + id, { method: 'DELETE' });
                if (res && res.ok) { this.cargarEventos(); }
            } catch (e) {
                console.error('Fetch error:', e);
                window.showAlert('alertEvento', 'Error al eliminar evento.', 'error');
            }
        },

        /**
         * Registra un nuevo evento en el concurso.
         * @async
         * @function crearEvento
         * @memberof module:RetoIguana/Admin
         * @param {Event} e - Evento submit.
         * @returns {Promise<void>}
         */
        async crearEvento(e) {
            if (e) e.preventDefault();
            const title = document.getElementById('schedTitle')?.value;
            const start_at = document.getElementById('schedStart')?.value;
            const end_at = document.getElementById('schedEnd')?.value;
            const is_active = document.getElementById('schedActive')?.checked;
            if (!title || !start_at || !end_at) {
                window.showAlert('alertModalEvento', 'Campos requeridos.', 'error');
                return;
            }

            const btn = document.getElementById('btnCrearEvento');
            if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creando...'; }

            try {
                const res = await window.fetchAPI('/admin/eventos', { method: 'POST', body: JSON.stringify({ title, start_at, end_at, is_active }) });
                if (!res) return;
                if (res.ok) {
                    window.showAlert('alertEvento', 'Evento creado con éxito.', 'success');
                    this.cerrarModalEvento();
                    document.getElementById('schedTitle').value = '';
                    document.getElementById('schedStart').value = '';
                    document.getElementById('schedEnd').value = '';
                    this.cargarEventos();
                    this.cargarStats();
                } else {
                    const d = await res.json();
                    window.showAlert('alertModalEvento', Object.values(d.errors || {}).flat().join(' '), 'error');
                }
            } catch (err) {
                console.error('Fetch error:', err);
                window.showAlert('alertModalEvento', 'Error de conexión.', 'error');
            } finally {
                if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fas fa-save"></i> Crear Evento'; }
            }
        },

        // =====================================================================
        // 5. BANCO DE PREGUNTAS Y EDITOR QUILL CON MATHJAX
        // =====================================================================

        /**
         * Carga el banco completo de reactivos desde el backend.
         * @async
         * @function cargarPreguntas
         * @memberof module:RetoIguana/Admin
         * @returns {Promise<void>}
         */
        async cargarPreguntas() {
            try {
                const res = await window.fetchAPI('/admin/preguntas');
                if (!res) return;
                this.estado.allPreguntas = await res.json();
                this.renderPreguntas();
            } catch (e) {
                console.error('Fetch error:', e);
                window.showAlert('alertEvento', 'Error al cargar preguntas. Verifica tu conexión.', 'error');
            }
        },

        /**
         * Filtra la lista de preguntas por categoría temática.
         * @function filtrarPreguntas
         * @memberof module:RetoIguana/Admin
         * @param {number|string} catId - ID de la categoría seleccionada.
         * @param {HTMLElement} btn - Botón presionado.
         * @returns {void}
         */
        filtrarPreguntas(catId, btn) {
            this.estado.currentCatId = catId;
            document.querySelectorAll('.cat-tab').forEach(b => b.classList.remove('active', 'is-active'));
            if (btn) btn.classList.add('active', 'is-active');
            this.renderPreguntas();
        },

        /**
         * Renderiza la tabla de preguntas activas en la categoría seleccionada.
         * @function renderPreguntas
         * @memberof module:RetoIguana/Admin
         * @returns {void}
         */
        renderPreguntas() {
            const filtered = this.estado.allPreguntas.filter(q => q.category_id == this.estado.currentCatId);
            const tbody = document.getElementById('preguntasBody');
            if (!tbody) return;

            if (!filtered.length) {
                tbody.innerHTML = '<tr><td colspan="4" style="text-align:center;">Sin reactivos en esta categoría (para el evento activo)</td></tr>';
                return;
            }

            tbody.innerHTML = filtered.map((q, i) => `<tr>
                <td>${i+1}</td>
                <td>
                    <strong>${q.question_text}</strong><br>
                    <small style="color:var(--ri-text-soft)">Evento: ${q.exam_schedule?.title || 'Desasignado'}</small>
                </td>
                <td>${q.requires_justification ? '<span class="ri-badge ri-badge-primary">Requerida</span>' : '<span class="ri-badge ri-badge-muted">Opcional</span>'}</td>
                <td>
                    <button class="ri-btn ri-btn-outline text-[11px]" style="background:var(--ri-accent);color:var(--ri-text-inverse);" onclick="editarPreguntaById(${q.id})"><i class="fas fa-edit"></i></button>
                    <button class="ri-btn ri-btn-danger text-[11px]" onclick="eliminarPregunta(${q.id})"><i class="fas fa-trash"></i></button>
                </td>
            </tr>`).join('');

            if (window.MathJax && typeof window.MathJax.typesetPromise === 'function') {
                window.MathJax.typesetPromise();
            }
        },

        /**
         * Inicializa el editor enriquecido Quill para el enunciado si aún no existe.
         * @function initQuillIfNull
         * @memberof module:RetoIguana/Admin
         * @returns {void}
         */
        initQuillIfNull() {
            if (!this.estado.questionEditor && window.Quill && document.querySelector('#pq-text-editor')) {
                this.estado.questionEditor = new window.Quill('#pq-text-editor', {
                    theme: 'snow',
                    placeholder: 'Escribe la pregunta o pega una imagen/fórmula de Word aquí...',
                    modules: this.estado.quillModules
                });
            }
        },

        /**
         * Actualiza el tipo de selector (radio / checkbox) para las opciones de respuesta.
         * @function actualizarTiposDeOpcion
         * @memberof module:RetoIguana/Admin
         * @returns {void}
         */
        actualizarTiposDeOpcion() {
            const type = document.getElementById('pq-type')?.value;
            const inputType = type === 'single' ? 'radio' : 'checkbox';
            document.querySelectorAll('.opt-correct-chk').forEach(el => {
                el.type = inputType;
                if (type === 'single') el.name = 'opt_correct';
                else el.removeAttribute('name');
            });
        },

        /**
         * Abre modal de edición de reactivo localizándolo por su ID.
         * @function editarPreguntaById
         * @memberof module:RetoIguana/Admin
         * @param {number|string} id - ID del reactivo.
         * @returns {void}
         */
        editarPreguntaById(id) {
            const q = this.estado.allPreguntas.find(x => x.id === id);
            if (q) this.abrirModalPregunta(q);
        },

        /**
         * Abre el modal para crear o editar un reactivo.
         * @function abrirModalPregunta
         * @memberof module:RetoIguana/Admin
         * @param {Object|null} q - Reactivo a editar o null para crear uno nuevo.
         * @returns {void}
         */
        abrirModalPregunta(q = null) {
            this.initQuillIfNull();
            const title = document.getElementById('pregModalTitle');
            const container = document.getElementById('optionsContainer');
            const schedSelect = document.getElementById('pq-schedule');
            if (container) container.innerHTML = '';
            this.estado.optionEditors = {};
            
            if (schedSelect) {
                schedSelect.innerHTML = this.estado.allEventos.map(h => 
                    `<option value="${h.id}">${h.title} ${h.is_active ? '(Activo)' : ''}</option>`
                ).join('');
            }

            if (q) {
                if (title) title.innerHTML = '<i class="fas fa-edit"></i> Editar Pregunta';
                document.getElementById('pq-id').value = q.id;
                document.getElementById('pq-category').value = q.category_id;
                document.getElementById('pq-schedule').value = q.exam_schedule_id;
                document.getElementById('pq-type').value = q.question_type || 'single';
                if (this.estado.questionEditor) this.estado.questionEditor.root.innerHTML = q.question_text;
                document.getElementById('pq-requires-justification').checked = q.requires_justification;
                if (q.options && q.options.length) {
                    q.options.forEach(opt => this.agregarOpcionRow(opt.option_text, opt.is_correct));
                }
            } else {
                if (title) title.innerHTML = '<i class="fas fa-plus"></i> Nueva Pregunta';
                document.getElementById('pq-id').value = '';
                document.getElementById('pq-category').value = this.estado.currentCatId;
                document.getElementById('pq-type').value = 'single';
                if (this.estado.questionEditor) this.estado.questionEditor.root.innerHTML = '';
                document.getElementById('pq-requires-justification').checked = true;
                const activeSched = this.estado.allEventos.find(s => s.is_active);
                if (activeSched && schedSelect) schedSelect.value = activeSched.id;
                this.agregarOpcionRow('', true);
                this.agregarOpcionRow('', false);
            }
            
            const modal = document.getElementById('modalPregunta');
            if (modal) modal.classList.add('show');
        },

        /**
         * Cierra el modal de reactivos.
         * @function cerrarModalPregunta
         * @memberof module:RetoIguana/Admin
         * @returns {void}
         */
        cerrarModalPregunta() {
            const modal = document.getElementById('modalPregunta');
            if (modal) modal.classList.remove('show');
        },

        /**
         * Añade una fila de opción de respuesta con editor enriquecido Quill embebido.
         * @function agregarOpcionRow
         * @memberof module:RetoIguana/Admin
         * @param {string} text - Texto HTML inicial de la opción.
         * @param {boolean} isCorrect - Si la opción está marcada como correcta.
         * @returns {void}
         */
        agregarOpcionRow(text = '', isCorrect = false) {
            const type = document.getElementById('pq-type')?.value || 'single';
            const inputType = type === 'single' ? 'radio' : 'checkbox';
            const inputName = type === 'single' ? 'name="opt_correct"' : '';

            const divId = 'opt-' + Date.now() + '-' + Math.floor(Math.random() * 1000);
            const div = document.createElement('div');
            div.style = "display:flex; gap:10px; align-items:start;";
            div.innerHTML = `
                <input type="${inputType}" ${inputName} ${isCorrect ? 'checked' : ''} class="opt-correct-chk" style="accent-color:var(--ri-accent); width:18px; height:18px; margin-top:10px;">
                <div style="flex:1;">
                    <div id="${divId}" style="height:100px; background:var(--ri-surface); border-bottom-left-radius:6px; border-bottom-right-radius:6px;"></div>
                </div>
                <button type="button" class="ri-btn ri-btn-danger text-[11px]" onclick="this.parentElement.remove()" style="padding:5px 10px; margin-top:8px;"><i class="fas fa-times"></i></button>
            `;
            const container = document.getElementById('optionsContainer');
            if (container) container.appendChild(div);
            
            if (window.Quill) {
                const editor = new window.Quill(`#${divId}`, {
                    theme: 'snow',
                    placeholder: 'Opción...',
                    modules: { 
                        toolbar: [
                            [{ 'font': [] }, { 'size': ['small', false, 'large', 'huge'] }],
                            [{ 'color': [] }, { 'background': [] }],
                            ['bold', 'italic'], 
                            [{ 'script': 'sub'}, { 'script': 'super' }], 
                            ['image', 'formula']
                        ] 
                    }
                });
                editor.root.innerHTML = text;
                div.dataset.editorId = divId;
                this.estado.optionEditors[divId] = editor;
            }
        },

        /**
         * Guarda o actualiza un reactivo en la base de datos con todas sus opciones.
         * @async
         * @function guardarPregunta
         * @memberof module:RetoIguana/Admin
         * @param {Event} e - Evento submit.
         * @returns {Promise<void>}
         */
        async guardarPregunta(e) {
            if (e) e.preventDefault();
            const id = document.getElementById('pq-id')?.value;
            const btn = document.getElementById('btnGuardarPregunta');
            if (btn) btn.disabled = true;
            
            const options = [];
            document.querySelectorAll('#optionsContainer > div').forEach(div => {
                const editorId = div.dataset.editorId;
                if (editorId && this.estado.optionEditors[editorId]) {
                    const htmlText = this.estado.optionEditors[editorId].root.innerHTML;
                    if (htmlText !== '<p><br></p>') {
                        options.push({
                            option_text: htmlText,
                            is_correct: div.querySelector('.opt-correct-chk')?.checked || false
                        });
                    }
                }
            });

            let qText = this.estado.questionEditor ? this.estado.questionEditor.root.innerHTML : '';
            if (qText === '<p><br></p>') qText = '';

            const body = {
                category_id: document.getElementById('pq-category')?.value,
                exam_schedule_id: document.getElementById('pq-schedule')?.value,
                question_text: qText,
                requires_justification: document.getElementById('pq-requires-justification')?.checked,
                question_type: document.getElementById('pq-type')?.value,
                options: options
            };

            try {
                const url = id ? '/admin/preguntas/' + id : '/admin/preguntas';
                const method = id ? 'PUT' : 'POST';
                const res = await window.fetchAPI(url, { method, body: JSON.stringify(body) });
                if (!res) return;
                if (res.ok) {
                    this.cerrarModalPregunta();
                    this.cargarPreguntas();
                } else {
                    const d = await res.json();
                    window.showAlert('alertPregunta', Object.values(d.errors || {}).flat().join(' '), 'error');
                }
            } catch (err) {
                window.showAlert('alertPregunta', 'Error al procesar el reactivo.', 'error');
            } finally {
                if (btn) btn.disabled = false;
            }
        },

        /**
         * Elimina un reactivo previa confirmación.
         * @async
         * @function eliminarPregunta
         * @memberof module:RetoIguana/Admin
         * @param {number|string} id - ID del reactivo.
         * @returns {Promise<void>}
         */
        async eliminarPregunta(id) {
            if (typeof window.appConfirm !== 'function') return;
            const ok = await window.appConfirm('¿Eliminar reactivo?', 'Eliminar Reactivo');
            if (!ok) return;

            try {
                const res = await window.fetchAPI('/admin/preguntas/' + id, { method: 'DELETE' });
                if (res && res.ok) this.cargarPreguntas();
            } catch (e) {
                console.error('Fetch error:', e);
                window.showAlert('alertEvento', 'Error al eliminar reactivo.', 'error');
            }
        },

        // =====================================================================
        // 6. CATEGORÍAS ACADÉMICAS
        // =====================================================================

        /**
         * Carga categorías académicas desde la API y pobla selectores/checkboxes.
         * @async
         * @function cargarCategorias
         * @memberof module:RetoIguana/Admin
         * @returns {Promise<void>}
         */
        async cargarCategorias() {
            try {
                const res = await window.fetchAPI('/admin/categorias');
                if (!res) return;
                this.estado.allCategorias = await res.json();
                
                const uniqueCats = [];
                const seen = new Set();
                for (const c of this.estado.allCategorias) {
                    if (!seen.has(c.name)) {
                        seen.add(c.name);
                        uniqueCats.push(c);
                    }
                }

                const nuCatEl = document.getElementById('nu-categories');
                if (nuCatEl) {
                    nuCatEl.innerHTML = uniqueCats.map(c => `
                        <label class="ri-label" style="display:flex; align-items:center; gap:5px; cursor:pointer; font-size:12px;">
                            <input type="checkbox" class="h-4 w-4 accent-[var(--ri-accent)]" name="nu_cat" value="${c.id}"> ${c.name}
                        </label>
                    `).join('');
                }

                const euCatEl = document.getElementById('eu-categories');
                if (euCatEl) {
                    euCatEl.innerHTML = uniqueCats.map(c => `
                        <label class="ri-label" style="display:flex; align-items:center; gap:5px; cursor:pointer; font-size:12px;">
                            <input type="checkbox" class="h-4 w-4 accent-[var(--ri-accent)]" name="eu_cat" id="eu-cat-${c.id}" value="${c.id}"> ${c.name}
                        </label>
                    `).join('');
                }
            } catch (e) {
                console.error('Error cargando categorias', e);
            }
        },

        // =====================================================================
        // 7. RANKING Y RESULTADOS OFICIALES
        // =====================================================================

        /**
         * Filtra la tabla de ranking en respuesta a la búsqueda de texto.
         * @function filtrarRankingBusqueda
         * @memberof module:RetoIguana/Admin
         * @returns {void}
         */
        filtrarRankingBusqueda() {
            this.estado.rankingCurrentPage = 1;
            this.renderRankingTable();
        },

        /**
         * Cambia la página visible de la tabla de ranking.
         * @function changeRankingPage
         * @memberof module:RetoIguana/Admin
         * @param {number} page - Número de página de destino.
         * @returns {void}
         */
        changeRankingPage(page) {
            this.estado.rankingCurrentPage = page;
            this.renderRankingTable();
        },

        /**
         * Renderiza las pestañas de disciplinas del ranking (General, Matemáticas, etc.).
         * @function renderRankingTabs
         * @memberof module:RetoIguana/Admin
         * @returns {void}
         */
        renderRankingTabs() {
            const wrap = document.getElementById('rankingTabsWrap');
            if (!wrap) return;
            
            let html = `
                <button class="ri-tab rank-tab ${this.estado.currentRankingTab === 'General' ? 'active' : ''}" onclick="filtrarRanking('General', this)">
                    <i class="fas fa-trophy"></i> General
                </button>
            `;
            
            const icons = { 'Matemáticas': 'fa-square-root-variable', 'Química': 'fa-flask', 'Física': 'fa-atom' };
            const uniqueCats = [];
            const seenNames = new Set();
            this.estado.allCategorias.forEach(c => {
                const cleanName = c.name.trim();
                if (!seenNames.has(cleanName)) {
                    seenNames.add(cleanName);
                    uniqueCats.push({ id: c.id, name: cleanName });
                }
            });
            
            uniqueCats.forEach(c => {
                const isActive = this.estado.currentRankingTab === c.name;
                const icon = icons[c.name] || 'fa-folder';
                html += `
                <button class="ri-tab rank-tab ${isActive ? 'active' : ''}" onclick="filtrarRanking('${c.name}', this)">
                    <i class="fas ${icon}"></i> ${c.name}
                </button>
                `;
            });
            
            wrap.innerHTML = html;
        },

        /**
         * Cambia la pestaña activa del ranking y regenera la tabla.
         * @function filtrarRanking
         * @memberof module:RetoIguana/Admin
         * @param {string} tab - Nombre de la disciplina o 'General'.
         * @param {HTMLElement} btnElement - Elemento del botón.
         * @returns {void}
         */
        filtrarRanking(tab, btnElement) {
            this.estado.currentRankingTab = tab;
            this.estado.rankingCurrentPage = 1;
            this.renderRankingTabs();
            this.renderRankingTable();
        },

        /**
         * Renderiza la tabla completa del ranking con ordenamiento y paginación.
         * @function renderRankingTable
         * @memberof module:RetoIguana/Admin
         * @returns {void}
         */
        renderRankingTable() {
            const tbody = document.getElementById('rankingBody');
            const thead = document.getElementById('rankingHeaders');
            if (!tbody || !thead) return;

            let data = [...this.estado.currentRankingData];
            
            const uniqueCatNames = [];
            const seenTableNames = new Set();
            this.estado.allCategorias.forEach(c => {
                const cleanName = c.name.trim();
                if (!seenTableNames.has(cleanName)) {
                    seenTableNames.add(cleanName);
                    uniqueCatNames.push(cleanName);
                }
            });

            // 1. Filtrar por búsqueda
            const searchInput = document.getElementById('rankingSearchInput');
            const searchVal = searchInput ? searchInput.value.toLowerCase().trim() : '';
            if (searchVal) {
                data = data.filter(r => 
                    (r.alumno && r.alumno.toLowerCase().includes(searchVal)) ||
                    (r.escuela && r.escuela.toLowerCase().includes(searchVal)) ||
                    (r.no_control && r.no_control.toLowerCase().includes(searchVal))
                );
            }

            // 2. Filtrar y ordenar por tab de categoría
            if (this.estado.currentRankingTab !== 'General') {
                data = data.filter(r => r.categorias && r.categorias[this.estado.currentRankingTab] !== undefined);
                data.sort((a, b) => {
                    const scoreA = a.categorias[this.estado.currentRankingTab] || 0;
                    const scoreB = b.categorias[this.estado.currentRankingTab] || 0;
                    if (scoreA === scoreB) return a.duration - b.duration;
                    return scoreB - scoreA;
                });
                thead.innerHTML = `<th>#</th><th>Alumno</th><th>Escuela / No. Control</th><th style="text-align:center;">${this.estado.currentRankingTab}</th><th style="text-align:center;">Tiempo</th><th style="text-align:center;">Acciones</th>`;
            } else {
                let cols = uniqueCatNames.map(name => `<th style="text-align:center;">${name}</th>`).join('');
                thead.innerHTML = `<th>#</th><th>Alumno</th><th>Escuela / No. Control</th>${cols}<th style="text-align:center;">General</th><th style="text-align:center;">Tiempo</th><th style="text-align:center;">Acciones</th>`;
            }

            // 3. Paginación
            const totalRankingItems = data.length;
            const startIndex = (this.estado.rankingCurrentPage - 1) * this.estado.RANKING_PAGE_SIZE;
            const endIndex = startIndex + this.estado.RANKING_PAGE_SIZE;
            const paginatedData = data.slice(startIndex, endIndex);

            if (!paginatedData.length) { 
                tbody.innerHTML = `<tr><td colspan="12" style="text-align:center; padding: 40px; color: var(--ri-text-soft);"><i class="fas fa-info-circle" style="font-size:24px; margin-bottom:10px; display:block;"></i> Sin resultados para ${this.estado.currentRankingTab}</td></tr>`; 
                this.renderPagination('rankingPaginationBtns', 'rankingPaginationInfo', 0, 1, this.estado.RANKING_PAGE_SIZE, 'changeRankingPage');
                return;
            }

            tbody.innerHTML = paginatedData.map((r, i) => {
                const globalRankIndex = startIndex + i;
                let tipo = 'participacion';
                let lugar = '';
                let categoria = '';
                let btnLabel = '🎓 Participación';
                let btnStyle = 'background:var(--ri-accent-soft); border:1px solid var(--ri-accent); color:var(--ri-accent);';

                if (globalRankIndex === 0) {
                    tipo = this.estado.currentRankingTab === 'General' ? 'lugar_global' : 'lugar_categoria';
                    lugar = '1';
                    categoria = this.estado.currentRankingTab === 'General' ? '' : this.estado.currentRankingTab;
                    btnLabel = '🥇 1er Lugar';
                    btnStyle = 'background:var(--ri-oro-100); border:1px solid var(--ri-amber); color:var(--ri-oro-800);';
                } else if (globalRankIndex === 1) {
                    tipo = this.estado.currentRankingTab === 'General' ? 'lugar_global' : 'lugar_categoria';
                    lugar = '2';
                    categoria = this.estado.currentRankingTab === 'General' ? '' : this.estado.currentRankingTab;
                    btnLabel = '🥈 2do Lugar';
                    btnStyle = 'background:var(--ri-surface-subtle); border:1px solid var(--ri-text-soft); color:var(--ri-text-muted);';
                } else if (globalRankIndex === 2) {
                    tipo = this.estado.currentRankingTab === 'General' ? 'lugar_global' : 'lugar_categoria';
                    lugar = '3';
                    categoria = this.estado.currentRankingTab === 'General' ? '' : this.estado.currentRankingTab;
                    btnLabel = '🥉 3er Lugar';
                    btnStyle = 'background:var(--ri-naranja-50); border:1px solid var(--ri-naranja-500); color:var(--ri-naranja-700);';
                }

                const actionBtn = `<button class="ri-btn ri-btn-outline text-[11px]" style="${btnStyle} font-weight:700; padding:6px 12px; border-radius:6px; font-size:11px; cursor:pointer; display:inline-flex; align-items:center; gap:5px;" onclick="abrirReconocimientoEspecial(${r.alumno_id}, '${tipo}', '${lugar}', '${categoria}')"><i class="fas fa-award"></i> ${btnLabel}</button>`;

                if (this.estado.currentRankingTab === 'General') {
                    let catScores = uniqueCatNames.map(name => `<td style="text-align:center;">${r.categorias[name] !== undefined ? r.categorias[name] : '-'}</td>`).join('');
                    return `
                    <tr style="animation: fadeIn 0.3s forwards;">
                        <td><span style="display:inline-flex; width:28px; height:28px; border-radius:50%; align-items:center; justify-content:center; font-weight:800; background:${globalRankIndex<3?'var(--ri-oro-100)':'var(--ri-surface-subtle)'}; color:${globalRankIndex<3?'var(--ri-oro-800)':'var(--ri-text-soft)'};">
                            ${globalRankIndex === 0 ? '🥇' : globalRankIndex === 1 ? '🥈' : globalRankIndex === 2 ? '🥉' : globalRankIndex + 1}
                        </span></td>
                        <td><strong>${r.alumno}</strong></td>
                        <td><div style="font-size:11px; font-weight:700;">${r.escuela || '-'}</div><div style="font-size:10px; color:var(--ri-text-soft);">${r.no_control || '-'}</div></td>
                        ${catScores}
                        <td style="text-align:center;"><span style="font-size:16px; font-weight:900; color:var(--ri-accent);">${r.puntuacion}</span></td>
                        <td style="text-align:center;"><span class="ri-badge ri-badge-muted"><i class="far fa-clock"></i> ${r.tiempo_formateado}</span></td>
                        <td style="text-align:center;">${actionBtn}</td>
                    </tr>`;
                } else {
                    let scoreDisplay = r.categorias[this.estado.currentRankingTab] || 0;
                    return `
                    <tr style="animation: fadeIn 0.3s forwards;">
                        <td><span style="display:inline-flex; width:28px; height:28px; border-radius:50%; align-items:center; justify-content:center; font-weight:800; background:${globalRankIndex<3?'var(--ri-oro-100)':'var(--ri-surface-subtle)'}; color:${globalRankIndex<3?'var(--ri-oro-800)':'var(--ri-text-soft)'};">
                            ${globalRankIndex === 0 ? '🥇' : globalRankIndex === 1 ? '🥈' : globalRankIndex === 2 ? '🥉' : globalRankIndex + 1}
                        </span></td>
                        <td><strong>${r.alumno}</strong></td>
                        <td><div style="font-size:11px; font-weight:700;">${r.escuela || '-'}</div><div style="font-size:10px; color:var(--ri-text-soft);">${r.no_control || '-'}</div></td>
                        <td style="text-align:center;"><span style="font-size:16px; font-weight:900; color:var(--ri-accent);">${scoreDisplay}</span></td>
                        <td style="text-align:center;"><span class="ri-badge ri-badge-muted"><i class="far fa-clock"></i> ${r.tiempo_formateado}</span></td>
                        <td style="text-align:center;">${actionBtn}</td>
                    </tr>`;
                }
            }).join('');

            this.renderPagination('rankingPaginationBtns', 'rankingPaginationInfo', totalRankingItems, this.estado.rankingCurrentPage, this.estado.RANKING_PAGE_SIZE, 'changeRankingPage');
        },

        /**
         * Carga los datos de ranking general o limitado.
         * @async
         * @function cargarRanking
         * @memberof module:RetoIguana/Admin
         * @param {number|null} limit - Límite de registros a recuperar (ej. 5 para widget del dashboard).
         * @returns {Promise<void>}
         */
        async cargarRanking(limit = null) {
            try {
                const url = limit ? `/admin/ranking?limit=${limit}` : '/admin/ranking';
                const res = await window.fetchAPI(url);
                if (!res) return;
                const data = await res.json();
                
                if (!limit) {
                    this.estado.currentRankingData = data;
                    this.renderRankingTabs();
                    this.renderRankingTable();
                }

                // Renderizar en Dashboard (Top 5)
                const dashTbody = document.getElementById('dashRankingBody');
                if (dashTbody) {
                    const top5 = limit ? data : data.slice(0, 5);
                    if (!top5.length) {
                        dashTbody.innerHTML = '<tr><td colspan="4" style="text-align:center;">Sin datos</td></tr>';
                    } else {
                        dashTbody.innerHTML = top5.map((r, i) => `
                            <tr>
                                <td><strong>${i+1}</strong></td>
                                <td style="font-size:12px;">${r.alumno}</td>
                                <td style="text-align:center;"><strong>${r.puntuacion}</strong></td>
                                <td style="text-align:center;"><small>${r.tiempo_formateado}</small></td>
                            </tr>`).join('');
                    }
                }
            } catch (e) {
                console.error('Fetch error:', e);
            }
        },

        // =====================================================================
        // 8. SEGUIMIENTO EN VIVO Y KPIs
        // =====================================================================

        /**
         * Carga el seguimiento de sustentantes activos resolviendo su examen.
         * @async
         * @function cargarSeguimiento
         * @memberof module:RetoIguana/Admin
         * @returns {Promise<void>}
         */
        async cargarSeguimiento() {
            try {
                const res = await window.fetchAPI('/admin/examenes');
                if (!res) return;
                const data = await res.json();
                const tbody = document.getElementById('trackingBody');
                if (!tbody) return;

                if (!data.length) {
                    tbody.innerHTML = '<tr><td colspan="5" style="text-align:center;">Sin exámenes iniciados</td></tr>';
                    return;
                }
                tbody.innerHTML = data.map(e => `<tr>
                    <td><strong>${e.user?.name}</strong><br><small>${e.user?.school || '-'}</small></td>
                    <td>${e.schedule?.title || 'General'}</td>
                    <td>${new Date(e.started_at).toLocaleString()}</td>
                    <td>${e.status === 'finished' ? '<span class="ri-badge ri-badge-accent">Finalizado</span>' : '<span class="ri-badge ri-badge-primary">En curso</span>'}</td>
                    <td>${e.status === 'finished' ? 'Completo' : 'Pendiente'}</td>
                </tr>`).join('');
            } catch (e) {
                console.error('Fetch error:', e);
                window.showAlert('alertEvento', 'Error al cargar seguimiento.', 'error');
            }
        },

        /**
         * Carga los indicadores clave (KPIs) del dashboard.
         * @async
         * @function cargarStats
         * @memberof module:RetoIguana/Admin
         * @returns {Promise<void>}
         */
        async cargarStats() {
            try {
                const res = await window.fetchAPI('/admin/stats');
                if (!res) return;
                const data = await res.json();
                
                const setTxt = (id, val) => {
                    const el = document.getElementById(id);
                    if (el) el.textContent = val !== undefined && val !== null ? val : '-';
                };

                setTxt('st-alumnos', data.alumnos);
                setTxt('st-evaluadores', data.evaluadores);
                setTxt('st-coordinadores', data.coordinadores);
                setTxt('st-reactivos', data.reactivos);
                setTxt('st-encurso', data.encurso);
                setTxt('st-finalizados', data.finalizados);
                
                const secDash = document.getElementById('sec-dashboard');
                if (secDash && secDash.style.display !== 'none') {
                    const tbody = document.getElementById('lastUsersBody');
                    if (tbody && data.recientes) {
                        tbody.innerHTML = data.recientes.map(u => `<tr>
                            <td><strong>${u.name}</strong></td>
                            <td><span class="ri-badge ri-badge-primary">${u.role}</span></td>
                            <td>${u.last_login_at ? '<span class="ri-badge ri-badge-accent">Activo</span>' : '<span class="ri-badge ri-badge-muted">Pendiente</span>'}</td>
                        </tr>`).join('');
                    }
                }
            } catch (e) {
                console.error('Fetch error:', e);
            }
        },

        /**
         * Loop periódico para actualizar métricas y datos en vivo de forma asíncrona segura.
         * @async
         * @function updateDashboardData
         * @memberof module:RetoIguana/Admin
         * @returns {Promise<void>}
         */
        async updateDashboardData() {
            if (!this.estado.isLive || this.estado.isFetching) return;
            
            this.estado.isFetching = true;
            try {
                await this.cargarStats();
                
                const secDash = document.getElementById('sec-dashboard');
                const secRank = document.getElementById('sec-ranking');
                const secUser = document.getElementById('sec-usuarios');
                const secAlum = document.getElementById('sec-alumnos');
                const secSeg = document.getElementById('sec-seguimiento');

                if (secDash && secDash.style.display !== 'none') {
                    await this.cargarRanking(5);
                    await this.cargarUsuarios();
                } else if (secRank && secRank.style.display !== 'none') {
                    await this.cargarRanking();
                }
                
                if ((secUser && secUser.style.display !== 'none') || (secAlum && secAlum.style.display !== 'none')) {
                    await this.cargarUsuarios();
                }
                
                if (secSeg && secSeg.style.display !== 'none') {
                    await this.cargarSeguimiento();
                }
            } catch (e) {
                console.error('Error en polling:', e);
            } finally {
                this.estado.isFetching = false;
                setTimeout(() => this.updateDashboardData(), 20000);
            }
        },

        // =====================================================================
        // 9. INICIALIZACIÓN
        // =====================================================================

        /**
         * Inicializa secuencialmente las consultas iniciales del panel administrativo.
         * @async
         * @function init
         * @memberof module:RetoIguana/Admin
         * @returns {Promise<void>}
         */
        async init() {
            try {
                await this.cargarStats();
                await this.cargarCategorias();
                await this.cargarEventos();
                this.updateDashboardData();
            } catch (err) {
                console.error('Error durante init de Admin:', err);
            }
        }
    };

    // Publicación en Namespace
    window.RetoIguana.Admin = Admin;

    // =========================================================================
    // EXPORTACIÓN DE ALIASES GLOBALES PARA RETROCOMPATIBILIDAD EN BLADE
    // =========================================================================
    window.showSection = Admin.showSection.bind(Admin);
    window.abrirModalUsuario = Admin.abrirModalUsuario.bind(Admin);
    window.cerrarModal = Admin.cerrarModal.bind(Admin);
    window.toggleStudentFields = Admin.toggleStudentFields.bind(Admin);
    window.abrirModalEditUsuario = Admin.abrirModalEditUsuario.bind(Admin);
    window.cerrarModalEdit = Admin.cerrarModalEdit.bind(Admin);
    window.toggleEditStudentFields = Admin.toggleEditStudentFields.bind(Admin);
    window.crearUsuario = Admin.crearUsuario.bind(Admin);
    window.actualizarUsuarioAction = Admin.actualizarUsuarioAction.bind(Admin);
    window.eliminarUsuario = Admin.eliminarUsuario.bind(Admin);
    window.cargarUsuarios = Admin.cargarUsuarios.bind(Admin);
    window.onSearchStaff = Admin.onSearchStaff.bind(Admin);
    window.onSearchStudent = Admin.onSearchStudent.bind(Admin);
    window.changeStaffPage = Admin.changeStaffPage.bind(Admin);
    window.changeStudentPage = Admin.changeStudentPage.bind(Admin);
    window.renderPagination = Admin.renderPagination.bind(Admin);
    window.renderUsers = Admin.renderUsers.bind(Admin);
    window.abrirReconocimiento = Admin.abrirReconocimiento.bind(Admin);
    window.abrirReconocimientoEspecial = Admin.abrirReconocimientoEspecial.bind(Admin);
    window.enviarReconocimientoDirecto = Admin.enviarReconocimientoDirecto.bind(Admin);
    window.reenviarCredenciales = Admin.reenviarCredenciales.bind(Admin);
    window.cargarEventos = Admin.cargarEventos.bind(Admin);
    window.abrirModalEditEvento = Admin.abrirModalEditEvento.bind(Admin);
    window.cerrarModalEditEvento = Admin.cerrarModalEditEvento.bind(Admin);
    window.actualizarEventoAction = Admin.actualizarEventoAction.bind(Admin);
    window.abrirModalEvento = Admin.abrirModalEvento.bind(Admin);
    window.cerrarModalEvento = Admin.cerrarModalEvento.bind(Admin);
    window.eliminarEvento = Admin.eliminarEvento.bind(Admin);
    window.crearEvento = Admin.crearEvento.bind(Admin);
    window.cargarPreguntas = Admin.cargarPreguntas.bind(Admin);
    window.filtrarPreguntas = Admin.filtrarPreguntas.bind(Admin);
    window.renderPreguntas = Admin.renderPreguntas.bind(Admin);
    window.initQuillIfNull = Admin.initQuillIfNull.bind(Admin);
    window.actualizarTiposDeOpcion = Admin.actualizarTiposDeOpcion.bind(Admin);
    window.editarPreguntaById = Admin.editarPreguntaById.bind(Admin);
    window.abrirModalPregunta = Admin.abrirModalPregunta.bind(Admin);
    window.cerrarModalPregunta = Admin.cerrarModalPregunta.bind(Admin);
    window.agregarOpcionRow = Admin.agregarOpcionRow.bind(Admin);
    window.guardarPregunta = Admin.guardarPregunta.bind(Admin);
    window.eliminarPregunta = Admin.eliminarPregunta.bind(Admin);
    window.cargarCategorias = Admin.cargarCategorias.bind(Admin);
    window.filtrarRankingBusqueda = Admin.filtrarRankingBusqueda.bind(Admin);
    window.changeRankingPage = Admin.changeRankingPage.bind(Admin);
    window.renderRankingTabs = Admin.renderRankingTabs.bind(Admin);
    window.filtrarRanking = Admin.filtrarRanking.bind(Admin);
    window.renderRankingTable = Admin.renderRankingTable.bind(Admin);
    window.cargarRanking = Admin.cargarRanking.bind(Admin);
    window.cargarSeguimiento = Admin.cargarSeguimiento.bind(Admin);
    window.cargarStats = Admin.cargarStats.bind(Admin);
    window.updateDashboardData = Admin.updateDashboardData.bind(Admin);

    // Auto-arranque
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => Admin.init());
    } else {
        Admin.init();
    }

})(window, document);
