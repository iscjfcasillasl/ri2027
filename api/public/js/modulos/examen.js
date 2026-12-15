/**
 * @fileoverview Motor de Aplicación y Navegación del Examen en Vivo - Reto Iguana ITNN
 * @description Controla la experiencia del alumno sustentante durante la resolución de su examen:
 *              temporizador regresivo en tiempo real con auto-envío, barra de progreso general y por disciplina,
 *              navegación wizard entre reactivos, autoguardado continuo de opciones seleccionadas,
 *              subida/eliminación asíncrona de justificaciones fotográficas (desarrollo en papel)
 *              y despliegue final del centro de reconocimientos oficiales y desglose de resultados calificados.
 * @module RetoIguana/Examen
 * @author Tecnológico Nacional de México / Instituto Tecnológico del Norte de Nayarit
 * @version 1.0.0
 */

(function (window, document) {
    'use strict';

    window.RetoIguana = window.RetoIguana || {};

    /**
     * @namespace Examen
     * @description Motor interactivo del examen cronometrado para sustentantes.
     */
    const Examen = {
        /**
         * @property {Object} estado - Estado de la sesión del examen.
         */
        estado: {
            examId: null,
            endAt: null,
            timerInterval: null,
            allQuestions: [],
            currentQIdx: 0,
            uploadedFiles: {},
            selectedOptions: {},
            categoriesList: [],
            baseUrl: window.BASE_URL || ''
        },

        // =====================================================================
        // 1. INICIALIZACIÓN Y CARGA DEL EXAMEN
        // =====================================================================

        /**
         * Solicita al backend el inicio o recuperación del examen activo del alumno.
         * @async
         * @function iniciarExamen
         * @returns {Promise<void>}
         */
        iniciarExamen: async function () {
            try {
                const res = await window.fetchAPI('/examen/iniciar', { method: 'POST' });
                if (!res) return;
                const data = await res.json();

                if (!res.ok) {
                    if (data.message?.includes('completaste') || data.status === 'finished') {
                        this.renderResultados(data);
                        return;
                    } else {
                        const noExam = document.getElementById('noExam');
                        if (noExam) {
                            noExam.style.display = 'block';
                            const p = noExam.querySelector('p');
                            if (p && data.message) p.textContent = data.message;
                        }
                    }
                    return;
                }

                this.estado.examId = data.exam_id;
                if (data.status === 'finished') {
                    this.renderResultados(data);
                    return;
                }

                this.estado.endAt = new Date(data.end_at);
                this.estado.categoriesList = (data.categorias || []).filter(c => c.questions && c.questions.length > 0);

                // Restaurar respuestas previamente guardadas en servidor
                if (data.respuestas_guardadas) {
                    data.respuestas_guardadas.forEach(ans => {
                        if (ans.selected_options) {
                            this.estado.selectedOptions[ans.question_id] = ans.selected_options;
                        } else if (ans.option_id) {
                            this.estado.selectedOptions[ans.question_id] = ans.option_id;
                        }
                        if (ans.justifications) {
                            this.estado.uploadedFiles[ans.question_id] = ans.justifications.map(j => ({
                                id: j.id,
                                url: this.estado.baseUrl + '/storage/' + j.image_path,
                                is_saved: true
                            }));
                        }
                    });
                }

                this.estado.allQuestions = [];
                this.estado.categoriesList.forEach(cat => {
                    cat.questions.forEach(q => {
                        q.cat_name = cat.name;
                        q.cat_id = cat.id;
                        this.estado.allQuestions.push(q);
                    });
                });

                const examContainer = document.getElementById('examContainer');
                if (examContainer) examContainer.style.display = 'block';

                const totalQNum = document.getElementById('totalQNum');
                if (totalQNum) totalQNum.textContent = this.estado.allQuestions.length;

                if (this.estado.allQuestions.length === 0) {
                    if (examContainer) {
                        examContainer.innerHTML = `
                            <div class="ri-card card p-6 mb-6" style="text-align: center; padding: 50px;">
                                <i class="fas fa-exclamation-triangle" style="font-size: 48px; color: var(--ri-amber); margin-bottom: 16px;"></i>
                                <h2>Sin reactivos asignados</h2>
                                <p style="color: var(--ri-text-secondary);">Este concurso no tiene preguntas vinculadas todavía. Contacta al administrador.</p>
                                <button type="button" class="ri-btn ri-btn-primary" data-exam-retry="1" style="margin-top: 20px;">Reintentar</button>
                            </div>
                        `;
                        const retryBtn = examContainer.querySelector('[data-exam-retry]');
                        if (retryBtn) {
                            retryBtn.addEventListener('click', () => this.iniciar());
                        }
                    }
                    return;
                }

                this.renderWizard();
                this.renderQuestion();
                this.startTimer();
                this.updateProgress();
            } catch (e) {
                console.error('[Examen] Error al iniciar examen:', e);
                const noExam = document.getElementById('noExam');
                if (noExam) noExam.style.display = 'block';
            }
        },

        // =====================================================================
        // 2. WIZARD Y RENDERIZADO DE REACTIVOS
        // =====================================================================

        /**
         * Renderiza los pasos del wizard superior según las categorías del examen.
         * @function renderWizard
         * @returns {void}
         */
        renderWizard: function () {
            const container = document.getElementById('catTabs');
            if (!container) return;
            const escEx = (s) => String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
            const icons = { 'Matemáticas': 'fa-square-root-variable', 'Química': 'fa-flask', 'Física': 'fa-atom' };
            container.innerHTML = this.estado.categoriesList.map(c => `
                <div class="wizard-step" id="step-${Number(c.id) || 0}">
                    <i class="fas ${icons[c.name] || 'fa-folder'}"></i>
                    <span>${escEx(c.name)}</span>
                    <small id="stat-${Number(c.id) || 0}">0 / ${Number(c.questions?.length) || 0}</small>
                </div>
            `).join('');
        },

        /**
         * Renderiza la pregunta activa actual en la tarjeta central.
         * @function renderQuestion
         * @returns {void}
         */
        renderQuestion: function () {
            const q = this.estado.allQuestions[this.estado.currentQIdx];
            if (!q) return;

            const container = document.getElementById('questionContent');
            if (!container) return;
            const escEx = (s) => String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
            const qIdNum = Number(q.id) || 0;

            document.querySelectorAll('.wizard-step').forEach(s => s.classList.remove('active'));
            const activeStep = document.getElementById(`step-${q.cat_id}`);
            if (activeStep) activeStep.classList.add('active');

            let opts = (q.options || []).map(opt => {
                let isSelected = false;
                if (q.question_type === 'multiple') {
                    isSelected = Array.isArray(this.estado.selectedOptions[q.id]) && this.estado.selectedOptions[q.id].includes(opt.id);
                } else {
                    isSelected = this.estado.selectedOptions[q.id] == opt.id;
                }
                const imgOpUrl = opt.image_url || (opt.ruta_imagen ? (this.estado.baseUrl + '/' + opt.ruta_imagen.replace(/^\//, '')) : null);
                return `
                <div class="option-btn ${isSelected ? 'selected' : ''}" onclick="selectOption(this, ${qIdNum}, ${Number(opt.id) || 0})">
                    <div class="option-dot"></div>
                    <div style="flex: 1; display: flex; flex-direction: column; gap: 8px;">
                        ${opt.option_text ? `<span>${escEx(opt.option_text)}</span>` : ''}
                        ${imgOpUrl ? `<img src="${escEx(imgOpUrl)}" alt="Opción" style="max-height: 140px; max-width: 100%; object-fit: contain; border-radius: 10px; background: #fff; padding: 4px;">` : ''}
                    </div>
                </div>
                `;
            }).join('');

            const imgQ = q.image_url || (q.ruta_imagen ? (this.estado.baseUrl + '/' + q.ruta_imagen.replace(/^\//, '')) : null);

            container.innerHTML = `
                <div style="font-size: 11px; font-weight: 800; color: var(--ri-accent); text-transform: uppercase; letter-spacing: 1.5px; margin-bottom: 10px;">
                    ${escEx(q.cat_name)} — Reactivo ${this.estado.currentQIdx + 1}
                </div>
                ${q.question_text ? `<h2 style="margin-bottom: 20px; font-size: 22px; line-height: 1.4;">${escEx(q.question_text)}</h2>` : ''}
                ${imgQ ? `<div style="margin-bottom: 24px; text-align: center;"><img src="${escEx(imgQ)}" alt="Imagen del reactivo" style="max-height: 280px; max-width: 100%; object-fit: contain; border-radius: 14px; border: 1px solid var(--ri-border);"></div>` : ''}
                <div style="display: grid; gap: 12px;">${opts}</div>
                
                ${q.requires_justification ? `
                <div style="margin-top: 35px; padding-top: 30px; border-top: 1px solid var(--ri-border-subtle);">
                    <label style="font-size: 12px; font-weight: 800; color: var(--ri-text-soft); margin-bottom: 15px; display: block; text-transform: uppercase; letter-spacing: 1px;">
                        Respaldo de Procedimiento (Obligatorio)
                    </label>
                    <div class="drop-box ${(this.estado.uploadedFiles[q.id] || []).length ? 'has-files' : ''}" id="dz-${q.id}" onclick="document.getElementById('file-${q.id}').click()"
                         ondragover="event.preventDefault(); this.classList.add('dragover')" ondragleave="this.classList.remove('dragover')"
                         ondrop="handleDrop(event, ${q.id})">
                        <i class="fas fa-cloud-upload-alt" style="font-size: 28px; color: var(--ri-accent); margin-bottom: 10px;"></i>
                        <p style="font-size: 14px; font-weight: 600; color: var(--ri-text-muted);">Arrastra tus fotos aquí o haz clic</p>
                        <p style="font-size: 12px; color: var(--ri-text-soft); margin-top: 4px;">Formato JPG, PNG o WebP (Máx. 5MB)</p>
                        <input type="file" id="file-${q.id}" accept="image/*" multiple style="display:none" onchange="handleFiles(this.files, ${q.id})">
                    </div>
                    <div id="preview-${q.id}" class="previews"></div>
                </div>` : `
                <div style="margin-top: 35px; padding: 25px; background: var(--ri-surface-muted); border-radius: 14px; text-align: center; border: 1px solid var(--ri-border);">
                    <p style="font-size: 14px; color: var(--ri-text-soft); font-weight: 600; margin: 0;">
                        <i class="fas fa-info-circle" style="color: var(--ri-accent); margin-right: 8px;"></i> 
                        Este reactivo no requiere justificación de procedimiento.
                    </p>
                </div>
                `}
            `;

            const currentQNum = document.getElementById('currentQNum');
            if (currentQNum) currentQNum.textContent = this.estado.currentQIdx + 1;

            const btnPrev = document.getElementById('btnPrev');
            if (btnPrev) btnPrev.style.visibility = this.estado.currentQIdx === 0 ? 'hidden' : 'visible';

            const btnNext = document.getElementById('btnNext');
            const btnFinalizar = document.getElementById('btnFinalizar');

            if (this.estado.currentQIdx === this.estado.allQuestions.length - 1) {
                if (btnNext) btnNext.style.display = 'none';
                if (btnFinalizar) btnFinalizar.style.display = 'block';
            } else {
                if (btnNext) btnNext.style.display = 'block';
                if (btnFinalizar) btnFinalizar.style.display = 'none';
            }

            this.renderPreviews(q.id);

            if (window.MathJax) {
                window.MathJax.typesetPromise();
            }
        },

        // =====================================================================
        // 3. SELECCIÓN DE RESPUESTAS Y AUTOGUARDADO
        // =====================================================================

        /**
         * Maneja la selección de una opción y la persiste de inmediato en el servidor.
         * @async
         * @function selectOption
         * @param {HTMLElement} card - Elemento DOM de la opción clickeada.
         * @param {number} qId - ID del reactivo.
         * @param {number} optId - ID de la opción elegida.
         * @returns {Promise<void>}
         */
        selectOption: async function (card, qId, optId) {
            const q = this.estado.allQuestions.find(x => x.id === qId);
            const isMultiple = q?.question_type === 'multiple';

            if (isMultiple) {
                if (!Array.isArray(this.estado.selectedOptions[qId])) this.estado.selectedOptions[qId] = [];
                const idx = this.estado.selectedOptions[qId].indexOf(optId);
                if (idx > -1) {
                    this.estado.selectedOptions[qId].splice(idx, 1);
                    card.classList.remove('selected');
                } else {
                    this.estado.selectedOptions[qId].push(optId);
                    card.classList.add('selected');
                }
            } else {
                this.estado.selectedOptions[qId] = optId;
                document.querySelectorAll('.option-btn').forEach(i => i.classList.remove('selected'));
                card.classList.add('selected');
            }

            this.updateProgress();

            try {
                await window.fetchAPI(`/examen/${this.estado.examId}/respuesta`, {
                    method: 'POST',
                    body: JSON.stringify({ question_id: qId, option_id: isMultiple ? this.estado.selectedOptions[qId] : optId })
                });
            } catch (e) {
                console.error('[Examen] Error en autoguardado de respuesta:', e);
            }
        },

        /**
         * Desplaza el índice de la pregunta activa (adelante o atrás).
         * @function moveQ
         * @param {number} dir - Desplazamiento (-1 o 1).
         * @returns {void}
         */
        moveQ: function (dir) {
            this.estado.currentQIdx += dir;
            this.renderQuestion();
            window.scrollTo({ top: 0, behavior: 'smooth' });
        },

        // =====================================================================
        // 4. SUBIDA Y GESTIÓN DE JUSTIFICACIONES FOTOGRÁFICAS
        // =====================================================================

        /**
         * Maneja el evento de soltar archivos en la zona de drop.
         * @function handleDrop
         * @param {DragEvent} e - Evento Drag and Drop.
         * @param {number} qId - ID de la pregunta.
         * @returns {void}
         */
        handleDrop: function (e, qId) {
            e.preventDefault();
            const dz = document.getElementById('dz-' + qId);
            if (dz) dz.classList.remove('dragover');
            this.handleFiles(e.dataTransfer.files, qId);
        },

        /**
         * Sube asíncronamente las imágenes seleccionadas como justificación del reactivo.
         * @async
         * @function handleFiles
         * @param {FileList|Array<File>} files - Archivos seleccionados.
         * @param {number} qId - ID del reactivo.
         * @returns {Promise<void>}
         */
        handleFiles: async function (files, qId) {
            if (!this.estado.uploadedFiles[qId]) this.estado.uploadedFiles[qId] = [];
            const arr = Array.from(files);

            if (this.estado.uploadedFiles[qId].length + arr.length > 5) {
                await window.appAlert('Máximo 5 imágenes por reactivo.', 'warning');
                return;
            }

            const dz = document.getElementById('dz-' + qId);
            const originalHTML = dz ? dz.innerHTML : '';
            if (dz) {
                dz.innerHTML = '<i class="fas fa-spinner fa-spin"></i><p>Subiendo archivos...</p>';
                dz.style.pointerEvents = 'none';
            }

            for (const file of arr) {
                const formData = new FormData();
                formData.append('question_id', qId);
                formData.append('imagen', file);

                try {
                    const res = await window.fetchAPI(`/examen/${this.estado.examId}/justificacion`, {
                        method: 'POST',
                        body: formData
                    });
                    if (!res) return;
                    const data = await res.json();
                    if (res.ok && data.justification) {
                        this.estado.uploadedFiles[qId].push({
                            id: data.justification.id,
                            url: data.url,
                            is_saved: true
                        });
                    }
                } catch (e) {
                    console.error('[Examen] Error al subir justificación:', e);
                }
            }

            if (dz) {
                dz.innerHTML = originalHTML;
                dz.style.pointerEvents = 'auto';
            }

            this.renderPreviews(qId);
            this.updateProgress();
        },

        /**
         * Renderiza la tira de miniaturas de justificaciones adjuntas.
         * @function renderPreviews
         * @param {number} qId - ID de la pregunta.
         * @returns {void}
         */
        renderPreviews: function (qId) {
            const container = document.getElementById('preview-' + qId);
            if (!container) return;
            container.innerHTML = '';
            const dz = document.getElementById('dz-' + qId);

            const files = this.estado.uploadedFiles[qId] || [];
            if (dz) {
                if (files.length > 0) dz.classList.add('has-files');
                else dz.classList.remove('has-files');
            }

            files.forEach((file, idx) => {
                const div = document.createElement('div');
                div.className = 'thumb-wrapper';
                div.innerHTML = `
                    <img src="${file.url}" alt="Vista previa">
                    <button type="button" class="thumb-del" onclick="eliminarFoto(${qId}, ${file.id}, ${idx})">
                        <i class="fas fa-times"></i>
                    </button>
                `;
                container.appendChild(div);
            });
        },

        /**
         * Elimina una justificación fotográfica del servidor y del DOM.
         * @async
         * @function eliminarFoto
         * @param {number} qId - ID del reactivo.
         * @param {number} fileId - ID de la justificación.
         * @param {number} idx - Índice en el array local.
         * @returns {Promise<void>}
         */
        eliminarFoto: async function (qId, fileId, idx) {
            if (!await window.appConfirm('¿Eliminar esta imagen?')) return;
            try {
                const res = await window.fetchAPI(`/examen/justificacion/${fileId}`, {
                    method: 'DELETE'
                });
                if (res && res.ok) {
                    this.estado.uploadedFiles[qId].splice(idx, 1);
                    this.renderPreviews(qId);
                    this.updateProgress();
                }
            } catch (e) {
                console.error('[Examen] Error al eliminar imagen:', e);
            }
        },

        // =====================================================================
        // 5. PROGRESO Y TEMPORIZADOR
        // =====================================================================

        /**
         * Recalcula y actualiza la barra de progreso global y las metas por categoría.
         * @function updateProgress
         * @returns {void}
         */
        updateProgress: function () {
            let total = 0;
            const stats = {};

            this.estado.allQuestions.forEach(q => {
                let hasOption = false;
                if (q.question_type === 'multiple') {
                    hasOption = Array.isArray(this.estado.selectedOptions[q.id]) && this.estado.selectedOptions[q.id].length > 0;
                } else {
                    hasOption = !!this.estado.selectedOptions[q.id];
                }
                const hasFiles = (this.estado.uploadedFiles[q.id] || []).length > 0;
                const isDone = q.requires_justification ? (hasOption && hasFiles) : hasOption;

                if (isDone) {
                    total++;
                    stats[q.cat_id] = (stats[q.cat_id] || 0) + 1;
                }
            });

            this.estado.categoriesList.forEach(cat => {
                const count = stats[cat.id] || 0;
                const statEl = document.getElementById(`stat-${cat.id}`);
                const stepEl = document.getElementById(`step-${cat.id}`);
                if (statEl) statEl.textContent = `${count} / ${cat.questions.length}`;
                if (stepEl) {
                    if (count === cat.questions.length) stepEl.classList.add('completed');
                    else stepEl.classList.remove('completed');
                }
            });

            const pct = this.estado.allQuestions.length > 0
                ? Math.round((total / this.estado.allQuestions.length) * 100)
                : 0;

            const progressBar = document.getElementById('progressBar');
            if (progressBar) progressBar.style.width = pct + '%';

            const progressText = document.getElementById('progressText');
            if (progressText) progressText.textContent = pct + '%';

            const btn = document.getElementById('btnFinalizar');
            if (btn) {
                if (pct < 100) {
                    btn.disabled = true;
                    btn.style.opacity = '0.5';
                } else {
                    btn.disabled = false;
                    btn.style.opacity = '1';
                }
            }
        },

        /**
         * Inicia el temporizador de cuenta regresiva regresivo sincronizado.
         * @function startTimer
         * @returns {void}
         */
        startTimer: function () {
            if (this.estado.timerInterval) clearInterval(this.estado.timerInterval);

            this.estado.timerInterval = setInterval(() => {
                const diff = this.estado.endAt - new Date();
                if (diff <= 0) {
                    clearInterval(this.estado.timerInterval);
                    this.enviarExamen(new Event('submit'));
                    return;
                }
                const h = String(Math.floor(diff / 3600000)).padStart(2, '0');
                const m = String(Math.floor((diff % 3600000) / 60000)).padStart(2, '0');
                const s = String(Math.floor((diff % 60000) / 1000)).padStart(2, '0');
                const timerEl = document.getElementById('timer');
                if (timerEl) timerEl.textContent = `${h}:${m}:${s}`;
            }, 1000);
        },

        // =====================================================================
        // 6. FINALIZACIÓN Y RECONOCIMIENTOS OFICIALES
        // =====================================================================

        /**
         * Envía formalmente el examen completo para revisión final.
         * @async
         * @function enviarExamen
         * @param {Event} e - Evento submit del formulario.
         * @returns {Promise<void>}
         */
        enviarExamen: async function (e) {
            if (e) e.preventDefault();

            const done = this.estado.allQuestions.filter(q => {
                let hasOption = false;
                if (q.question_type === 'multiple') {
                    hasOption = Array.isArray(this.estado.selectedOptions[q.id]) && this.estado.selectedOptions[q.id].length > 0;
                } else {
                    hasOption = !!this.estado.selectedOptions[q.id];
                }
                const hasFiles = (this.estado.uploadedFiles[q.id] || []).length > 0;
                return q.requires_justification ? (hasOption && hasFiles) : hasOption;
            }).length;

            if (done < this.estado.allQuestions.length) {
                window.showAlert('alertExam', 'Debes completar el 100% de los reactivos antes de finalizar.', 'error');
                return;
            }

            if (!await window.appConfirm('¿Estás seguro de que deseas finalizar tu examen? Ya no podrás realizar cambios.')) return;

            if (this.estado.timerInterval) clearInterval(this.estado.timerInterval);
            const btn = document.getElementById('btnFinalizar');
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Enviando...';
            }

            try {
                const res = await window.fetchAPI(`/examen/${this.estado.examId}/enviar`, {
                    method: 'POST',
                    body: JSON.stringify({ respuestas: [] })
                });
                if (!res) return;
                const data = await res.json();
                if (res.ok) {
                    const examContainer = document.getElementById('examContainer');
                    const examDone = document.getElementById('examDone');
                    if (examContainer) examContainer.style.display = 'none';
                    if (examDone) examDone.style.display = 'block';
                    this.renderResultados(data);
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                } else {
                    window.showAlert('alertExam', data.message || 'Error al enviar el examen.', 'error');
                    if (btn) {
                        btn.disabled = false;
                        btn.innerHTML = '<i class="fas fa-check-double"></i> FINALIZAR EXAMEN';
                    }
                }
            } catch (err) {
                window.showAlert('alertExam', 'Error de conexión con el servidor.', 'error');
                if (btn) btn.disabled = false;
            }
        },

        /**
         * Renderiza la pantalla final de resultados calificados y reconocimientos institucionales.
         * @function renderResultados
         * @param {Object} data - Datos devueltos por el servidor sobre el examen y ranking.
         * @returns {void}
         */
        renderResultados: function (data) {
            const examContainer = document.getElementById('examContainer');
            const noExam = document.getElementById('noExam');
            const examDone = document.getElementById('examDone');
            const user = JSON.parse(localStorage.getItem('user') || '{}');

            if (examContainer) examContainer.style.display = 'none';
            if (noExam) noExam.style.display = 'none';
            if (examDone) examDone.style.display = 'block';

            const menuRec = document.getElementById('menuReconocimiento');
            if (menuRec) {
                menuRec.style.display = 'flex';
                menuRec.href = `${this.estado.baseUrl}/admin/usuarios/${user.id}/reconocimiento?tipo=participacion`;
            }

            if (!data.verified_at) {
                if (examDone) {
                    examDone.innerHTML = `
                        <div style="text-align: center; padding: 40px 20px; max-width: 650px; margin: 0 auto;">
                            <i class="fas fa-check-circle" style="font-size: 60px; color: var(--ri-accent); margin-bottom: 20px;"></i>
                            <h2 style="font-family: var(--ri-font-display); font-weight: 800; font-size: 26px;">¡Examen Concluido!</h2>
                            <p style="color: var(--ri-text-secondary); margin: 10px auto 30px; font-size: 14px; line-height: 1.6;">
                                Tus respuestas y justificaciones han sido guardadas con éxito. Los resultados y tu ranking final estarán disponibles una vez que los evaluadores verifiquen tu desarrollo.
                            </p>
                            
                            <div style="background: linear-gradient(135deg, var(--ri-marino-800), var(--ri-marino-950)); color: var(--ri-text-inverse); padding: 30px; border-radius: 16px; margin-bottom: 35px; box-shadow: 0 10px 30px rgba(0,0,0,0.15); position: relative; overflow: hidden; text-align: left; border: 1px solid color-mix(in srgb, var(--ri-text-inverse) 8%, transparent); font-family: var(--ri-font-display);">
                                <div style="position: absolute; right: -15px; top: -15px; font-size: 130px; color: rgba(255,255,255,0.03); font-weight: 800; pointer-events: none;"><i class="fas fa-award"></i></div>
                                
                                <span style="background: color-mix(in srgb, var(--ri-gold) 20%, transparent); color: var(--ri-gold); font-size: 10px; font-weight: 800; padding: 5px 12px; border-radius: 20px; text-transform: uppercase; letter-spacing: 1px; display: inline-block; margin-bottom: 15px; border: 1px solid color-mix(in srgb, var(--ri-gold) 30%, transparent);">
                                    <i class="fas fa-medal"></i> Reconocimiento Disponible
                                </span>
                                
                                <h3 style="margin: 0 0 8px 0; color: var(--ri-text-inverse); font-size: 18px; font-weight: 800; letter-spacing: 0.5px;">Constancia Oficial de Participación</h3>
                                <p style="font-size: 12px; color: var(--ri-text-soft); line-height: 1.6; margin: 0 0 20px 0; font-family: var(--ri-font-sans);">
                                    ¡Muchas felicidades! Al completar tu examen del Concurso de Ciencias Básicas 2026, has obtenido tu Reconocimiento Oficial de Participación. Ya puedes consultarlo y descargarlo en alta definición.
                                </p>
                                
                                <div style="display: flex; gap: 15px; flex-wrap: wrap;">
                                    <a href="${this.estado.baseUrl}/admin/usuarios/${user.id}/reconocimiento?tipo=participacion" target="_blank" class="ri-btn ri-btn-primary" style="background: var(--ri-gold); color: var(--ri-text-inverse); border: none; text-align: center; padding: 14px 20px; font-size: 13px; font-weight: 800; display: inline-flex; align-items: center; justify-content: center; gap: 8px; border-radius: 8px; text-decoration: none; transition: transform 0.2s; box-shadow: var(--shadow-natural); font-family: var(--ri-font-display);">
                                        <i class="fas fa-file-pdf" style="font-size: 16px;"></i> Descargar Reconocimiento (PDF)
                                    </a>
                                    <a href="${this.estado.baseUrl}/admin/usuarios/${user.id}/reconocimiento?tipo=participacion&send_email=true" target="_blank" class="ri-btn ri-btn-outline" style="background: transparent; color: var(--ri-gold); border: 2px solid var(--ri-gold); text-align: center; padding: 12px 20px; font-size: 13px; font-weight: 800; display: inline-flex; align-items: center; justify-content: center; gap: 8px; border-radius: 8px; text-decoration: none; transition: transform 0.2s; font-family: var(--ri-font-display);">
                                        <i class="fas fa-paper-plane" style="font-size: 16px;"></i> Enviar a mi Correo
                                    </a>
                                </div>
                            </div>

                            <div style="display: flex; flex-direction: column; align-items: center; gap: 15px;">
                                <div style="display: inline-flex; align-items: center; gap: 8px; padding: 8px 16px; background: var(--ri-border-subtle); color: var(--ri-text-muted); border-radius: 8px; font-size: 12px; font-weight: 700; border: 1px solid var(--ri-border);">
                                    <i class="fas fa-clock" style="color: var(--ri-text-soft);"></i> Estado de Evaluación: Pendiente de Verificación
                                </div>
                                <button type="button" class="ri-btn ri-btn-outline" data-exam-refresh="1" style="padding: 10px 24px; font-size: 12px; font-weight: 700; color: var(--ri-text-muted); border: 1px solid var(--ri-border-strong); background: var(--ri-surface); border-radius: 8px; cursor: pointer; display: inline-flex; align-items: center; gap: 8px;">
                                    <i class="fas fa-sync-alt"></i> Actualizar Estado
                                </button>
                            </div>
                        </div>
                    `;
                    const refreshBtn = document.querySelector('[data-exam-refresh]');
                    if (refreshBtn) {
                        refreshBtn.addEventListener('click', () => this.iniciar());
                    }
                }
                return;
            }

            const resultsList = document.getElementById('resultsList');
            if (!resultsList) return;

            let awardsHtml = `
                <div style="background: linear-gradient(135deg, var(--ri-marino-800), var(--ri-marino-950)); color: var(--ri-text-inverse); padding: 30px; border-radius: 16px; margin-bottom: 30px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); position: relative; overflow: hidden; font-family: var(--ri-font-display);">
                    <div style="position: absolute; right: -20px; top: -20px; font-size: 120px; color: rgba(255,255,255,0.03); font-weight: 800; pointer-events: none;"><i class="fas fa-award"></i></div>
                    <h3 style="margin-top: 0; color: var(--ri-gold); font-size: 16px; font-weight: 800; letter-spacing: 0.5px; text-transform: uppercase;"><i class="fas fa-medal"></i> Centro de Reconocimientos Oficiales</h3>
                    <p style="font-size: 13px; color: var(--ri-text-soft); line-height: 1.5; margin-bottom: 20px;">Felicidades por completar el Concurso de Ciencias Básicas 2026. A continuación puedes consultar e imprimir tus galardones y constancias oficiales en alta definición.</p>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 15px;">
                        
                        <div style="background: color-mix(in srgb, var(--ri-text-inverse) 5%, transparent); border: 1px solid color-mix(in srgb, var(--ri-text-inverse) 10%, transparent); border-radius: 12px; padding: 20px; display: flex; flex-direction: column; justify-content: space-between;">
                            <div>
                                <span style="background: color-mix(in srgb, var(--ri-gold) 15%, transparent); color: var(--ri-gold); font-size: 10px; font-weight: 800; padding: 4px 10px; border-radius: 20px; text-transform: uppercase; letter-spacing: 0.5px; display: inline-block; margin-bottom: 12px;">Constancia Oficial</span>
                                <h4 style="margin: 0 0 5px 0; font-size: 15px; font-weight: 700; color: var(--ri-text-inverse);">Reconocimiento de Participación</h4>
                                <p style="margin: 0 0 15px 0; font-size: 12px; color: var(--ri-text-soft);">Acreditación oficial por tu destacada participación en el certamen.</p>
                            </div>
                            <div style="display: flex; gap: 8px;">
                                <a href="${this.estado.baseUrl}/admin/usuarios/${data.respuestas_guardadas?.[0]?.exam?.user_id || user.id}/reconocimiento?tipo=participacion" target="_blank" class="ri-btn ri-btn-primary" style="background:var(--ri-gold); border:none; text-align:center; padding: 10px; font-size: 11px; font-weight: 700; display: block; flex: 1; border-radius: 6px; text-decoration: none; color: var(--ri-text-inverse);">
                                    <i class="fas fa-file-pdf"></i> PDF
                                </a>
                                <a href="${this.estado.baseUrl}/admin/usuarios/${data.respuestas_guardadas?.[0]?.exam?.user_id || user.id}/reconocimiento?tipo=participacion&send_email=true" target="_blank" class="ri-btn ri-btn-outline" style="border:2px solid var(--ri-gold); color:var(--ri-gold); text-align:center; padding: 8px; font-size: 11px; font-weight: 700; display: block; flex: 1; border-radius: 6px; text-decoration: none; background: transparent;">
                                    <i class="fas fa-envelope"></i> Correo
                                </a>
                            </div>
                        </div>
            `;

            if (data.ranking_info) {
                const r = data.ranking_info;
                const studentId = data.respuestas_guardadas?.[0]?.exam?.user_id || user.id;

                if (r.global_posicion <= 3) {
                    let badgeColor = r.global_posicion === 1 ? 'var(--ri-gold)' : (r.global_posicion === 2 ? 'var(--ri-border-strong)' : 'var(--ri-naranja-600)');
                    let medalIcon = r.global_posicion === 1 ? 'fa-trophy' : 'fa-medal';
                    awardsHtml += `
                        <div style="background: linear-gradient(135deg, color-mix(in srgb, var(--ri-gold) 20%, transparent), color-mix(in srgb, var(--ri-danger) 20%, transparent)); border: 1px solid var(--ri-gold); border-radius: 12px; padding: 20px; display: flex; flex-direction: column; justify-content: space-between; box-shadow: var(--shadow-natural);">
                            <div>
                                <span style="background: ${badgeColor}; color: var(--ri-text); font-size: 10px; font-weight: 900; padding: 4px 10px; border-radius: 20px; text-transform: uppercase; letter-spacing: 0.5px; display: inline-block; margin-bottom: 12px;">
                                    <i class="fas ${medalIcon}"></i> ¡${r.global_posicion}° LUGAR GLOBAL!
                                </span>
                                <h4 style="margin: 0 0 5px 0; font-size: 15px; font-weight: 700; color: var(--ri-text-inverse);">Galardón al Mérito Global</h4>
                                <p style="margin: 0 0 15px 0; font-size: 12px; color: var(--ri-border);">Por tu excelencia sobresaliente a nivel institucional obteniendo el ${r.global_posicion}° lugar general.</p>
                            </div>
                            <div style="display: flex; gap: 8px;">
                                <a href="${this.estado.baseUrl}/admin/usuarios/${studentId}/reconocimiento?tipo=lugar_global&lugar=${r.global_posicion}" target="_blank" class="ri-btn ri-btn-primary" style="background:var(--ri-accent); border:none; text-align:center; padding: 10px; font-size: 11px; font-weight: 700; display: block; flex: 1; border-radius: 6px; text-decoration: none; color: var(--ri-text-inverse);">
                                    <i class="fas fa-crown"></i> PDF
                                </a>
                                <a href="${this.estado.baseUrl}/admin/usuarios/${studentId}/reconocimiento?tipo=lugar_global&lugar=${r.global_posicion}&send_email=true" target="_blank" class="ri-btn ri-btn-outline" style="border:2px solid var(--ri-accent); color:var(--ri-accent); text-align:center; padding: 8px; font-size: 11px; font-weight: 700; display: block; flex: 1; border-radius: 6px; text-decoration: none; background: transparent;">
                                    <i class="fas fa-envelope"></i> Correo
                                </a>
                            </div>
                        </div>
                    `;
                }

                if (r.categorias_ranking && r.categorias_ranking.length > 0) {
                    r.categorias_ranking.forEach(cr => {
                        if (cr.posicion <= 3) {
                            let badgeColor = cr.posicion === 1 ? 'var(--ri-gold)' : (cr.posicion === 2 ? 'var(--ri-border-strong)' : 'var(--ri-naranja-600)');
                            awardsHtml += `
                                <div style="background: color-mix(in srgb, var(--ri-text-inverse) 8%, transparent); border: 1px solid color-mix(in srgb, var(--ri-text-inverse) 15%, transparent); border-radius: 12px; padding: 20px; display: flex; flex-direction: column; justify-content: space-between;">
                                    <div>
                                        <span style="background: ${badgeColor}; color: var(--ri-text); font-size: 10px; font-weight: 900; padding: 4px 10px; border-radius: 20px; text-transform: uppercase; letter-spacing: 0.5px; display: inline-block; margin-bottom: 12px;">
                                            <i class="fas fa-medal"></i> ¡${cr.posicion}° LUGAR EN ${cr.category_name.toUpperCase()}!
                                        </span>
                                        <h4 style="margin: 0 0 5px 0; font-size: 15px; font-weight: 700; color: var(--ri-text-inverse);">Reconocimiento de Disciplina</h4>
                                        <p style="margin: 0 0 15px 0; font-size: 12px; color: var(--ri-text-soft);">Por tu sobresaliente puntuación en la materia de ${cr.category_name}.</p>
                                    </div>
                                    <div style="display: flex; gap: 8px;">
                                        <a href="${this.estado.baseUrl}/admin/usuarios/${studentId}/reconocimiento?tipo=lugar_categoria&lugar=${cr.posicion}&categoria=${encodeURIComponent(cr.category_name)}" target="_blank" class="ri-btn ri-btn-primary" style="background:var(--ri-primary); border:none; text-align:center; padding: 10px; font-size: 11px; font-weight: 700; display: block; flex: 1; border-radius: 6px; text-decoration: none; color: var(--ri-text-inverse);">
                                            <i class="fas fa-award"></i> PDF
                                        </a>
                                        <a href="${this.estado.baseUrl}/admin/usuarios/${studentId}/reconocimiento?tipo=lugar_categoria&lugar=${cr.posicion}&categoria=${encodeURIComponent(cr.category_name)}&send_email=true" target="_blank" class="ri-btn ri-btn-outline" style="border:2px solid var(--ri-primary); color:var(--ri-primary); text-align:center; padding: 8px; font-size: 11px; font-weight: 700; display: block; flex: 1; border-radius: 6px; text-decoration: none; background: transparent;">
                                            <i class="fas fa-envelope"></i> Correo
                                        </a>
                                    </div>
                                </div>
                            `;
                        }
                    });
                }
            }

            awardsHtml += `
                    </div>
                </div>
            `;

            resultsList.innerHTML = awardsHtml;

            const respuestasMap = {};
            if (data.respuestas_guardadas) {
                data.respuestas_guardadas.forEach(r => {
                    respuestasMap[r.question_id] = r;
                });
            }

            (data.categorias || []).forEach(cat => {
                if (!cat.questions || cat.questions.length === 0) return;

                let catHtml = `<h3 style="margin: 30px 0 15px; padding-bottom: 10px; border-bottom: 2px solid var(--bg); color: var(--ri-accent); font-size: 14px; text-transform: uppercase;">${cat.name}</h3>`;

                cat.questions.forEach(q => {
                    const ans = respuestasMap[q.id];
                    const feedback = ans ? (ans.evaluator_feedback || '') : '';
                    let optionsListHtml = '<div style="margin-bottom: 15px; display: grid; gap: 8px;">';
                    if (q.options) {
                        q.options.forEach(opt => {
                            let isSelected = false;
                            if (q.question_type === 'multiple') {
                                isSelected = ans && ans.selected_options && ans.selected_options.some(id => id == opt.id);
                            } else {
                                isSelected = ans && ans.option_id == opt.id;
                            }

                            let optStyle = "padding: 10px 15px; border-radius: 8px; font-size: 13px; border: 1px solid var(--ri-border); background: var(--ri-surface-muted);";
                            let icon = '<i class="far fa-circle" style="color:var(--ri-text-soft); margin-right:8px;"></i>';

                            if (isSelected) {
                                optStyle = "padding: 10px 15px; border-radius: 8px; font-size: 13px; border: 2px solid var(--ri-accent); background: color-mix(in srgb, var(--ri-accent) 6%, transparent); color: var(--ri-accent); font-weight: 600;";
                                icon = '<i class="fas fa-dot-circle" style="color:var(--ri-accent); margin-right:8px;"></i>';
                            }

                            optionsListHtml += `<div style="${optStyle}">${icon} ${opt.option_text}</div>`;
                        });
                    }
                    optionsListHtml += '</div>';

                    catHtml += `
                        <div style="background: var(--ri-surface); border: 1px solid var(--ri-border); border-radius: 12px; padding: 20px; margin-bottom: 15px;">
                            <div style="display:flex; justify-content:space-between; align-items:start; margin-bottom:10px;">
                                <p style="font-weight: 700; font-size: 15px; margin: 0; flex: 1;">${q.question_text}</p>
                            </div>
                            ${optionsListHtml}
                            ${feedback ? `
                            <div style="background: var(--ri-cielo-50); border-left: 4px solid var(--ri-cielo-500); padding: 12px 15px; border-radius: 4px;">
                                <small style="display:block; font-size:10px; font-weight:800; color:var(--ri-cielo-800); margin-bottom:4px; text-transform:uppercase;">Retroalimentación del Evaluador</small>
                                <p style="font-size: 13px; color: var(--ri-cielo-900); margin: 0; line-height: 1.5;">${feedback}</p>
                            </div>
                            ` : ''}
                        </div>
                    `;
                });
                resultsList.innerHTML += catHtml;
            });

            if (window.MathJax) {
                window.MathJax.typesetPromise();
            }
        },

        /**
         * Inicializa el módulo de examen.
         * @function inicializar
         * @returns {void}
         */
        inicializar: function () {
            this.estado.baseUrl = window.BASE_URL || this.estado.baseUrl;
            const refreshBtn = document.getElementById('btnRefreshExamResults');
            if (refreshBtn && !refreshBtn._riBound) {
                refreshBtn._riBound = true;
                refreshBtn.addEventListener('click', () => {
                    if (window.RetoIguana?.DashboardShell?.recargarModuloActual) {
                        window.RetoIguana.DashboardShell.recargarModuloActual();
                    } else {
                        this.iniciarExamen();
                    }
                });
            }
            this.iniciarExamen();
        }
    };

    // Publicación en el espacio de nombres institucional
    window.RetoIguana.Examen = Examen;

    // =========================================================================
    // RETROCOMPATIBILIDAD GLOBAL DIRECTA EN WINDOW
    // =========================================================================
    window.iniciarExamen = Examen.iniciarExamen.bind(Examen);
    window.renderWizard = Examen.renderWizard.bind(Examen);
    window.renderQuestion = Examen.renderQuestion.bind(Examen);
    window.selectOption = Examen.selectOption.bind(Examen);
    window.moveQ = Examen.moveQ.bind(Examen);
    window.handleDrop = Examen.handleDrop.bind(Examen);
    window.handleFiles = Examen.handleFiles.bind(Examen);
    window.renderPreviews = Examen.renderPreviews.bind(Examen);
    window.eliminarFoto = Examen.eliminarFoto.bind(Examen);
    window.updateProgress = Examen.updateProgress.bind(Examen);
    window.startTimer = Examen.startTimer.bind(Examen);
    window.enviarExamen = Examen.enviarExamen.bind(Examen);
    window.renderResultados = Examen.renderResultados.bind(Examen);

    // Auto-inicialización
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            Examen.inicializar();
        });
    } else {
        Examen.inicializar();
    }

})(window, document);
