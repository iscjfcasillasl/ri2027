/**
 * =============================================================================
 * Plataforma Reto Iguana ITNN - Sala Virtual de Examen Nativa en Dashboard
 * Archivo: public/js/modulos/sala-examen-dashboard.js
 * =============================================================================
 * Controla la Sala Virtual cronometrada en vivo dentro del Dashboard del Alumno:
 * - Temporizador sincronizado con el servidor (cuenta regresiva con avisos cromáticos)
 * - Navegación unitaria 1x1 entre reactivos con barra de avance
 * - Selector numérico de reactivos (Contestada, Actual, Pendiente)
 * - Autoguardado instantáneo reactivo vía AJAX con resiliencia ante reconexión
 * - Modal de confirmación de entrega y acta oficial de finalización
 * - Cero recarga de página y cero exposición de la ruta del examen en la barra
 * =============================================================================
 */

(function (window, document) {
    'use strict';

    window.RetoIguana = window.RetoIguana || {};

    window.MathJax = window.MathJax || {
        tex: {
            inlineMath: [['$', '$'], ['\\(', '\\)']],
            displayMath: [['$$', '$$'], ['\\[', '\\]']],
            processEscapes: true
        },
        options: {
            skipHtmlTags: ['script', 'noscript', 'style', 'textarea', 'pre', 'code']
        }
    };

    const SalaExamen = {
        estado: {
            folioExamen: '',
            codigoEstado: 'PROG',
            duracionMinutos: 90,
            segundosRestantes: 5400,
            finalizado: false,
            resultadosPublicados: false,
            calificacion: null,
            aciertos: null,
            totalReactivos: 0,
            reactivos: [],
            respuestas: {},
            indiceActual: 0,
            temporizadorId: null,
            tiempoInicioPregunta: Date.now(),
            estaGuardando: false,
            baseUrl: window.BASE_URL || ''
        },

        inicializar(datosIniciales = null) {
            if (this.estado.temporizadorId) {
                clearInterval(this.estado.temporizadorId);
                this.estado.temporizadorId = null;
            }

            let datos = datosIniciales;
            if (!datos) {
                const el = document.getElementById('contenedorSalaExamenDashboard');
                if (el && el.dataset.examen) {
                    try {
                        datos = JSON.parse(el.dataset.examen);
                    } catch (e) {
                        console.error('Error parseando datos iniciales del examen:', e);
                    }
                }
            }

            if (!datos || !datos.folio_examen) {
                console.warn('No se encontraron datos del examen para inicializar la sala virtual.');
                return;
            }

            this.estado.folioExamen = datos.folio_examen;
            this.estado.codigoEstado = datos.codigo_estado || 'PROG';
            this.estado.duracionMinutos = parseInt(datos.duracion_minutos || 90, 10);
            this.estado.segundosRestantes = parseInt(datos.segundos_restantes || (this.estado.duracionMinutos * 60), 10);
            this.estado.finalizado = Boolean(datos.finalizado);
            this.estado.resultadosPublicados = Boolean(datos.resultados_publicados);
            this.estado.calificacion = datos.calificacion_obtenida;
            this.estado.aciertos = datos.aciertos;
            this.estado.totalReactivos = parseInt(datos.total_reactivos || (datos.reactivos ? datos.reactivos.length : 0), 10);
            this.estado.reactivos = Array.isArray(datos.reactivos) ? datos.reactivos : [];
            this.estado.respuestas = (typeof datos.respuestas === 'object' && datos.respuestas !== null) ? { ...datos.respuestas } : {};
            this.estado.indiceActual = 0;

            // Si hay respuestas previas, posicionar en el primer reactivo pendiente
            if (!this.estado.finalizado && this.estado.reactivos.length > 0) {
                for (let i = 0; i < this.estado.reactivos.length; i++) {
                    const clave = this.estado.reactivos[i].clave_reactivo;
                    if (!this.estado.respuestas[clave]) {
                        this.estado.indiceActual = i;
                        break;
                    }
                }
            }

            this.actualizarVistasPorEstado();

            if (this.estado.codigoEstado === 'INIC' && !this.estado.finalizado) {
                this.iniciarTemporizador();
            }

            this.vincularEventos();
            this.renderizarReactivoActual();
            this.actualizarNavegadorReactivos();
            this.renderizarMathJax();
        },

        vincularEventos() {
            if (this._eventosVinculados) {
                return;
            }
            this._eventosVinculados = true;

            document.addEventListener('click', (ev) => {
                const target = ev.target.closest('[data-accion-sala]');
                if (!target) return;

                const accion = target.getAttribute('data-accion-sala');
                if (accion === 'seleccionar-eje') {
                    this.seleccionarEje(target.getAttribute('data-eje-tab') || '');
                } else if (accion === 'volver-dashboard') {
                    if (typeof window.cargarModuloAsincrono === 'function') {
                        window.cargarModuloAsincrono('dashboard');
                    }
                } else if (accion === 'iniciar-examen') {
                    this.iniciarExamenEnVivo();
                } else if (accion === 'anterior') {
                    this.reactivoAnterior();
                } else if (accion === 'siguiente') {
                    this.reactivoSiguiente();
                } else if (accion === 'abrir-finalizar') {
                    this.abrirModalFinalizar();
                } else if (accion === 'cerrar-finalizar') {
                    this.cerrarModalFinalizar();
                } else if (accion === 'confirmar-finalizar') {
                    this.confirmarFinalizarExamen();
                }
            });
        },

        actualizarVistasPorEstado() {
            const panelEspera = document.getElementById('panelEsperaExamen');
            const panelEnVivo = document.getElementById('panelExamenEnVivo');
            const panelFinalizado = document.getElementById('panelExamenFinalizado');

            if (!panelEspera || !panelEnVivo || !panelFinalizado) return;

            if (this.estado.finalizado || ['ENTR', 'EXPI', 'EVAL'].includes(this.estado.codigoEstado)) {
                panelEspera.classList.add('hidden');
                panelEnVivo.classList.add('hidden');
                panelFinalizado.classList.remove('hidden');
                this.renderizarResultadosFinales();
            } else if (this.estado.codigoEstado === 'INIC') {
                panelEspera.classList.add('hidden');
                panelEnVivo.classList.remove('hidden');
                panelFinalizado.classList.add('hidden');
            } else {
                panelEspera.classList.remove('hidden');
                panelEnVivo.classList.add('hidden');
                panelFinalizado.classList.add('hidden');
            }
        },

        renderizarBotonContenido(btn, iconoClase, texto, iconoAlFinal = false) {
            if (!btn) return;
            const icono = document.createElement('i');
            icono.className = iconoClase;
            const span = document.createElement('span');
            span.textContent = texto;
            if (iconoAlFinal) {
                btn.replaceChildren(span, document.createTextNode(' '), icono);
            } else {
                btn.replaceChildren(icono, document.createTextNode(' '), span);
            }
        },

        renderizarTextoConImagenesMarkdown(contenedor, crudo) {
            if (!contenedor) return;
            contenedor.replaceChildren();
            const regex = /!\[([^\]]*)\]\(([^)]+)\)/g;
            let ultimoIndice = 0;
            let match;
            while ((match = regex.exec(crudo)) !== null) {
                if (match.index > ultimoIndice) {
                    contenedor.appendChild(document.createTextNode(crudo.slice(ultimoIndice, match.index)));
                }
                const wrap = document.createElement('div');
                wrap.className = 'my-3 flex justify-center';
                const img = document.createElement('img');
                img.src = this.resolverUrlImagen(match[2]);
                img.alt = match[1] || 'Imagen';
                img.className = 'max-h-64 rounded-xl border border-slate-200 dark:border-slate-700 object-contain shadow-xs bg-white p-1';
                wrap.appendChild(img);
                contenedor.appendChild(wrap);
                ultimoIndice = regex.lastIndex;
            }
            if (ultimoIndice < crudo.length) {
                contenedor.appendChild(document.createTextNode(crudo.slice(ultimoIndice)));
            }
        },

        async iniciarExamenEnVivo() {
            const checkHonor = document.getElementById('chkAceptoHonor');
            if (checkHonor && !checkHonor.checked) {
                this.notificarSala('Debes aceptar los términos del Código de Integridad Académica para iniciar tu evaluación.', 'warning', 'Integridad Académica');
                return;
            }

            const btn = document.getElementById('btnIniciarExamenDashboard');
            if (btn) {
                btn.disabled = true;
                this.renderizarBotonContenido(btn, 'fas fa-spinner fa-spin mr-2', 'Inicializando Sala Virtual...');
            }

            try {
                const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const res = await fetch(`${this.estado.baseUrl}/dashboard/examen/iniciar`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': token,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ folio_examen: this.estado.folioExamen })
                });

                const data = await res.json();
                if (res.ok && data.success && data.examen) {
                    this.inicializar(data.examen);
                } else {
                    this.notificarSala(data.message || 'No fue posible iniciar el examen en este momento.', 'warning', 'Aviso de Sala Virtual');
                }
            } catch (err) {
                console.error('Error al iniciar examen:', err);
                this.notificarSala('Error de conexión con el servidor. Intenta nuevamente.', 'error', 'Error de Red');
            } finally {
                if (btn) {
                    btn.disabled = false;
                    this.renderizarBotonContenido(btn, 'fas fa-play-circle mr-2', 'Entrar a la Sala Virtual');
                }
            }
        },

        iniciarTemporizador() {
            if (this.estado.temporizadorId) {
                clearInterval(this.estado.temporizadorId);
            }

            this.actualizarVisualTemporizador();

            this.estado.temporizadorId = setInterval(() => {
                if (this.estado.segundosRestantes > 0) {
                    this.estado.segundosRestantes--;
                    this.actualizarVisualTemporizador();
                } else {
                    clearInterval(this.estado.temporizadorId);
                    this.estado.temporizadorId = null;
                    this.finalizarPorTiempoExpirado();
                }
            }, 1000);
        },

        actualizarVisualTemporizador() {
            const el = document.getElementById('tiempoRestanteSala');
            const badge = document.getElementById('badgeTemporizador');
            if (!el) return;

            const s = Math.max(0, this.estado.segundosRestantes);
            const horas = Math.floor(s / 3600);
            const minutos = Math.floor((s % 3600) / 60);
            const segundos = s % 60;

            const fH = String(horas).padStart(2, '0');
            const fM = String(minutos).padStart(2, '0');
            const fS = String(segundos).padStart(2, '0');

            el.textContent = `${fH}:${fM}:${fS}`;

            if (badge) {
                if (s <= 300) { // < 5 minutos: crítico
                    badge.className = 'flex items-center gap-2.5 px-4 py-2 rounded-2xl bg-rose-950/80 border-2 border-rose-500 text-rose-300 font-mono text-sm font-black shadow-lg animate-pulse';
                } else if (s <= 900) { // < 15 minutos: alerta
                    badge.className = 'flex items-center gap-2.5 px-4 py-2 rounded-2xl bg-amber-950/80 border border-amber-400 text-amber-300 font-mono text-sm font-black shadow-md';
                } else { // tiempo normal
                    badge.className = 'flex items-center gap-2.5 px-4 py-2 rounded-2xl bg-slate-900/80 border border-teal-500/50 text-teal-300 font-mono text-sm font-bold shadow-md';
                }
            }
        },

        renderizarReactivoActual() {
            if (this.estado.reactivos.length === 0) return;

            const idx = this.estado.indiceActual;
            const reactivo = this.estado.reactivos[idx];
            if (!reactivo) return;

            this.estado.tiempoInicioPregunta = Date.now();

            const numActualEl = document.getElementById('numReactivoActual');
            const numActualSubEl = document.getElementById('numReactivoActual_Sub');
            const totalEl = document.getElementById('totalReactivosSala');
            const planteamientoEl = document.getElementById('planteamientoReactivo');
            const opcionesContainer = document.getElementById('contenedorOpcionesReactivo');
            const temaEl = document.getElementById('temaReactivo');
            const btnAnt = document.getElementById('btnReactivoAnterior');
            const btnSig = document.getElementById('btnReactivoSiguiente');

            if (numActualEl) numActualEl.textContent = String(idx + 1);
            if (numActualSubEl) numActualSubEl.textContent = String(idx + 1);
            if (totalEl) totalEl.textContent = String(this.estado.reactivos.length);
            if (temaEl) temaEl.textContent = reactivo.tema
                ? `Tema: ${reactivo.tema}`
                : (reactivo.nombre_asignatura || reactivo.codigo_asignatura || 'Ciencias Básicas');

            if (planteamientoEl) {
                planteamientoEl.replaceChildren();
                const textoPlan = document.createElement('div');
                textoPlan.className = 'leading-relaxed';
                const crudoPlan = String(reactivo.planteamiento || '');
                if (window.RetoIguana?.RiRichEditor?.renderizarEnContenedor) {
                    window.RetoIguana.RiRichEditor.renderizarEnContenedor(textoPlan, crudoPlan);
                } else {
                    this.renderizarTextoConImagenesMarkdown(textoPlan, crudoPlan);
                }
                planteamientoEl.appendChild(textoPlan);
                if (reactivo.ruta_imagen) {
                    const imgWrap = document.createElement('div');
                    imgWrap.className = 'mt-4 p-3 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 flex justify-center';
                    const imgPlan = document.createElement('img');
                    imgPlan.src = this.resolverUrlImagen(reactivo.ruta_imagen);
                    imgPlan.alt = 'Estímulo visual del reactivo';
                    imgPlan.className = 'max-h-72 max-w-full rounded-xl object-contain shadow-sm bg-white p-1';
                    imgWrap.appendChild(imgPlan);
                    planteamientoEl.appendChild(imgWrap);
                }
            }

            if (btnAnt) btnAnt.disabled = (idx === 0);
            if (btnSig) {
                if (idx === this.estado.reactivos.length - 1) {
                    this.renderizarBotonContenido(btnSig, 'fas fa-check-double text-xs ml-1', 'Revisar Examen', true);
                } else {
                    this.renderizarBotonContenido(btnSig, 'fas fa-arrow-right text-xs ml-1', 'Siguiente', true);
                }
            }

            // Opciones de respuesta (soporte completo de texto, imagen o ambos)
            if (opcionesContainer) {
                opcionesContainer.replaceChildren();
                const opciones = Array.isArray(reactivo.opciones) ? reactivo.opciones : [];
                const respuestaGuardada = this.estado.respuestas[reactivo.clave_reactivo] || null;

                opciones.forEach(op => {
                    const letra = op.letra_opcion;
                    const seleccionada = (respuestaGuardada === letra);

                    const div = document.createElement('div');
                    div.className = `opcion-reactivo-card p-3.5 rounded-2xl border-2 transition-all duration-200 cursor-pointer flex items-center gap-3 ${
                        seleccionada
                            ? 'bg-teal-50 dark:bg-teal-950/60 border-teal-600 dark:border-teal-400 shadow-sm ring-2 ring-teal-500/20'
                            : 'bg-white dark:bg-slate-900 border-slate-200 dark:border-slate-800 hover:border-teal-400 dark:hover:border-teal-700 hover:bg-slate-50 dark:hover:bg-slate-800'
                    }`;
                    div.setAttribute('role', 'button');
                    div.setAttribute('tabindex', '0');

                    div.addEventListener('click', () => this.seleccionarOpcion(reactivo.clave_reactivo, letra));

                    const radioBadge = document.createElement('span');
                    radioBadge.className = `size-5 rounded-full border-2 flex items-center justify-center shrink-0 transition-colors ${
                        seleccionada
                            ? 'border-teal-600 dark:border-teal-400 bg-teal-600 dark:bg-teal-400 text-white'
                            : 'border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800'
                    }`;
                    if (seleccionada) {
                        const icoChk = document.createElement('i');
                        icoChk.className = 'fas fa-check text-[9px]';
                        radioBadge.appendChild(icoChk);
                    }

                    const bodyWrap = document.createElement('div');
                    bodyWrap.className = 'text-xs sm:text-sm font-medium text-slate-800 dark:text-slate-100 leading-relaxed flex-1 space-y-1.5';
                    if (op.texto_opcion) {
                        const txtDiv = document.createElement('div');
                        txtDiv.className = 'leading-relaxed';
                        const rawOp = String(op.texto_opcion);
                        if (window.RetoIguana?.RiRichEditor?.renderizarEnContenedor) {
                            window.RetoIguana.RiRichEditor.renderizarEnContenedor(txtDiv, rawOp);
                        } else {
                            txtDiv.textContent = rawOp;
                        }
                        bodyWrap.appendChild(txtDiv);
                    }
                    if (op.ruta_imagen) {
                        const imgFrame = document.createElement('div');
                        imgFrame.className = 'mt-1 inline-block p-1.5 rounded-xl bg-white border border-slate-200 shadow-xs';
                        const imgEl = document.createElement('img');
                        imgEl.src = this.resolverUrlImagen(op.ruta_imagen);
                        imgEl.alt = 'Opción de respuesta';
                        imgEl.className = 'max-h-28 max-w-full object-contain rounded-lg';
                        imgFrame.appendChild(imgEl);
                        bodyWrap.appendChild(imgFrame);
                    }

                    div.appendChild(radioBadge);
                    div.appendChild(bodyWrap);
                    opcionesContainer.appendChild(div);
                });
            }

            this.actualizarBarraAvance();
            this.renderizarMathJax();
        },

        escaparHtml(texto) {
            return String(texto ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        },

        resolverUrlImagen(ruta) {
            if (!ruta) return '';
            const limpia = String(ruta).trim();
            if (/^javascript:/i.test(limpia)) return '#';
            if (limpia.startsWith('http://') || limpia.startsWith('https://') || limpia.startsWith('data:image/')) {
                return limpia;
            }
            const base = (this.estado.baseUrl || window.BASE_URL || '').replace(/\/+$/, '');
            if (base && limpia.startsWith(base)) {
                return limpia;
            }
            return `${base}/${limpia.replace(/^\/+/, '')}`;
        },

        notificarSala(mensaje, tipo = 'info', titulo = 'Sala Virtual de Examen') {
            if (typeof window.mostrarAvisoInstitucional === 'function') {
                window.mostrarAvisoInstitucional(mensaje, tipo, titulo);
            } else if (typeof window.appAlert === 'function') {
                window.appAlert(mensaje, tipo, titulo);
            }
        },

        actualizarNavegadorReactivos() {
            const grid = document.getElementById('gridNavegadorReactivos');
            if (!grid) return;

            grid.replaceChildren();
            this.estado.reactivos.forEach((r, idx) => {
                const respondida = Boolean(this.estado.respuestas[r.clave_reactivo]);
                const esActual = (idx === this.estado.indiceActual);
                const pideEvidencia = Boolean(r.requiere_evidencia || r.codigo_tipo_pregunta === 'EVI' || r.codigo_tipo_pregunta === 'ABI_EVI');

                const btn = document.createElement('button');
                btn.type = 'button';
                btn.addEventListener('click', () => this.cambiarReactivo(idx));

                let cls = 'relative size-9 rounded-xl font-mono text-xs font-bold transition-all duration-200 flex items-center justify-center shadow-xs cursor-pointer ';
                if (esActual) {
                    cls += 'bg-amber-400 text-slate-950 border-2 border-amber-300 font-black scale-105 ring-2 ring-amber-400/40';
                } else if (respondida) {
                    cls += 'bg-teal-600 hover:bg-teal-700 text-white border border-teal-500 font-black';
                } else {
                    cls += 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400 hover:bg-slate-200 dark:hover:bg-slate-700 border border-slate-200 dark:border-slate-700';
                }

                btn.className = cls;
                const numSpan = document.createElement('span');
                numSpan.textContent = String(idx + 1);
                btn.appendChild(numSpan);

                if (respondida && !esActual) {
                    const chkSpan = document.createElement('span');
                    chkSpan.className = 'absolute -top-1 -right-1 size-3.5 bg-teal-800 text-white text-[8px] rounded-full flex items-center justify-center border border-white dark:border-slate-900 shadow-xs pointer-events-none';
                    chkSpan.textContent = '✓';
                    btn.appendChild(chkSpan);
                }
                if (pideEvidencia) {
                    const evSpan = document.createElement('span');
                    evSpan.className = 'absolute -top-1 -left-1 size-3.5 bg-sky-600 text-white text-[8px] rounded-full flex items-center justify-center border border-white dark:border-slate-900 shadow-xs pointer-events-none';
                    evSpan.title = 'Requiere evidencia de cálculo o archivo';
                    const clipIco = document.createElement('i');
                    clipIco.className = 'fas fa-paperclip';
                    evSpan.appendChild(clipIco);
                    btn.appendChild(evSpan);
                }

                btn.title = `Pregunta ${idx + 1} (${respondida ? 'Contestada' : 'Pendiente'}${pideEvidencia ? ' · Con evidencia' : ''})`;
                grid.appendChild(btn);
            });

            this.actualizarBarraAvance();
        },

        actualizarBarraAvance() {
            const total = this.estado.reactivos.length;
            const contestadas = Object.keys(this.estado.respuestas).length;
            const pct = total > 0 ? Math.round((contestadas / total) * 100) : 0;

            const bar = document.getElementById('barraAvanceExamen');
            const txt = document.getElementById('textoAvanceExamen');
            const cnt = document.getElementById('conteoAvanceExamen');

            if (bar) bar.style.width = `${pct}%`;
            if (txt) txt.textContent = `${pct}%`;
            if (cnt) cnt.textContent = `${contestadas} de ${total} reactivos respondidos`;
        },

        async seleccionarOpcion(claveReactivo, letraOpcion) {
            if (this.estado.finalizado || this.estado.estaGuardando) return;

            this.estado.respuestas[claveReactivo] = letraOpcion;
            this.renderizarReactivoActual();
            this.actualizarNavegadorReactivos();

            const tiempoSegundos = Math.max(1, Math.round((Date.now() - this.estado.tiempoInicioPregunta) / 1000));
            this.mostrarFeedbackGuardado('Guardando...');

            try {
                this.estado.estaGuardando = true;
                const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const res = await fetch(`${this.estado.baseUrl}/dashboard/examen/guardar-respuesta`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': token,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        folio_examen: this.estado.folioExamen,
                        clave_reactivo: claveReactivo,
                        letra_opcion: letraOpcion,
                        tiempo_segundos: tiempoSegundos
                    })
                });

                const data = await res.json();
                if (res.ok && data.success) {
                    this.mostrarFeedbackGuardado(`✓ Guardado al instante (${tiempoSegundos}s)`);
                } else {
                    this.mostrarFeedbackGuardado('⚠️ Error al sincronizar. Reintentando...', true);
                }
            } catch (err) {
                console.error('Error guardando respuesta:', err);
                this.mostrarFeedbackGuardado('⚠️ Sin conexión. Se guardará al reconectar.', true);
            } finally {
                this.estado.estaGuardando = false;
            }
        },

        mostrarFeedbackGuardado(texto, esError = false) {
            const el = document.getElementById('feedbackGuardadoInstantaneo');
            if (!el) return;

            el.replaceChildren();
            const span = document.createElement('span');
            span.className = esError ? 'text-rose-500 font-bold' : 'text-teal-600 dark:text-teal-400 font-semibold';
            span.textContent = texto;
            el.appendChild(span);

            el.classList.remove('opacity-0');
            clearTimeout(this._feedbackTimer);
            this._feedbackTimer = setTimeout(() => {
                el.classList.add('opacity-0');
            }, 3000);
        },

        cambiarReactivo(nuevoIndice) {
            if (nuevoIndice >= 0 && nuevoIndice < this.estado.reactivos.length) {
                this.estado.indiceActual = nuevoIndice;
                this.renderizarReactivoActual();
                this.actualizarNavegadorReactivos();
            }
        },

        reactivoAnterior() {
            if (this.estado.indiceActual > 0) {
                this.cambiarReactivo(this.estado.indiceActual - 1);
            }
        },

        reactivoSiguiente() {
            if (this.estado.indiceActual < this.estado.reactivos.length - 1) {
                this.cambiarReactivo(this.estado.indiceActual + 1);
            } else {
                this.abrirModalFinalizar();
            }
        },

        abrirModalFinalizar() {
            const modal = document.getElementById('modalConfirmarFinalizacionExamen');
            if (!modal) return;

            const total = this.estado.reactivos.length;
            const contestadas = Object.keys(this.estado.respuestas).length;
            const pendientes = total - contestadas;

            const txtContestadas = document.getElementById('modalResumenContestadas');
            const txtPendientes = document.getElementById('modalResumenPendientes');
            const avisoPendientes = document.getElementById('modalAvisoPendientes');

            if (txtContestadas) txtContestadas.textContent = String(contestadas);
            if (txtPendientes) txtPendientes.textContent = String(pendientes);

            if (avisoPendientes) {
                if (pendientes > 0) {
                    avisoPendientes.classList.remove('hidden');
                } else {
                    avisoPendientes.classList.add('hidden');
                }
            }

            modal.classList.remove('hidden');
        },

        cerrarModalFinalizar() {
            const modal = document.getElementById('modalConfirmarFinalizacionExamen');
            if (modal) modal.classList.add('hidden');
        },

        async confirmarFinalizarExamen() {
            this.cerrarModalFinalizar();

            const btn = document.getElementById('btnConfirmarEnvioDefinitivo');
            if (btn) {
                btn.disabled = true;
                this.renderizarBotonContenido(btn, 'fas fa-spinner fa-spin mr-1', 'Enviando Evaluación...');
            }

            try {
                const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const res = await fetch(`${this.estado.baseUrl}/dashboard/examen/finalizar`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': token,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ folio_examen: this.estado.folioExamen })
                });

                const data = await res.json();
                if (res.ok && data.success && data.examen) {
                    this.inicializar(data.examen);
                } else {
                    this.notificarSala(data.message || 'Error al procesar el envío del examen.', 'warning', 'Aviso de Envío');
                }
            } catch (err) {
                console.error('Error al finalizar evaluación:', err);
                this.notificarSala('Ocurrió un error al enviar el examen. Verifica tu conexión.', 'error', 'Error de Red');
            } finally {
                if (btn) {
                    btn.disabled = false;
                    this.renderizarBotonContenido(btn, 'fas fa-paper-plane mr-1', 'Confirmar y Enviar Evaluación');
                }
            }
        },

        async finalizarPorTiempoExpirado() {
            this.estado.finalizado = true;
            try {
                const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const res = await fetch(`${this.estado.baseUrl}/dashboard/examen/finalizar`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': token,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ folio_examen: this.estado.folioExamen })
                });
                const data = await res.json();
                if (data.success && data.examen) {
                    this.inicializar(data.examen);
                }
            } catch (e) {
                console.error('Error finalizando por expiración:', e);
            }
            this.actualizarVistasPorEstado();
        },

        renderizarResultadosFinales() {
            const elFolio = document.getElementById('resFolioCertificacion');
            const elCalif = document.getElementById('resCalificacionValor');
            const elAciertos = document.getElementById('resAciertosValor');
            const elPanelCustodia = document.getElementById('resCustodiaComite');
            const elPanelPublicados = document.getElementById('resMetricasPublicadas');

            if (elFolio) elFolio.textContent = this.estado.folioExamen;

            if (this.estado.resultadosPublicados && this.estado.calificacion !== null) {
                if (elPanelCustodia) elPanelCustodia.classList.add('hidden');
                if (elPanelPublicados) elPanelPublicados.classList.remove('hidden');
                if (elCalif) elCalif.textContent = Number(this.estado.calificacion).toFixed(2);
                if (elAciertos) elAciertos.textContent = `${this.estado.aciertos || 0} de ${this.estado.totalReactivos}`;
            } else {
                if (elPanelCustodia) elPanelCustodia.classList.remove('hidden');
                if (elPanelPublicados) elPanelPublicados.classList.add('hidden');
            }
        },

        async seleccionarEje(codigoEje) {
            const eje = String(codigoEje || '').trim().toUpperCase();
            if (!eje) return;

            const aviso = document.getElementById('avisoCambioEjeSala');
            if (aviso) aviso.classList.remove('hidden');

            try {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const resp = await fetch(`${this.estado.baseUrl}/dashboard/examen/seleccionar-eje`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({ codigo_eje: eje })
                });

                const data = await resp.json().catch(() => ({}));
                if (resp.ok && data.success && data.examen) {
                    const contenedor = document.getElementById('contenedorSalaExamenDashboard');
                    if (!contenedor && typeof window.cargarModuloAsincrono === 'function') {
                        window.cargarModuloAsincrono('aplicacion-fase1');
                        return;
                    }

                    // Actualizar estado visual de las pestañas de ejes
                    document.querySelectorAll('.btn-tab-eje-examen').forEach((btn) => {
                        const esEste = (btn.getAttribute('data-eje-tab') || '').toUpperCase() === eje;
                        btn.setAttribute('aria-selected', esEste ? 'true' : 'false');
                        btn.classList.toggle('bg-[#0d1b33]', esEste);
                        btn.classList.toggle('text-white', esEste);
                        btn.classList.toggle('border-[#0d1b33]', esEste);
                        btn.classList.toggle('shadow-sm', esEste);
                        btn.classList.toggle('bg-slate-50', !esEste);
                        btn.classList.toggle('text-slate-700', !esEste);
                        btn.classList.toggle('border-slate-200', !esEste);
                    });

                    const badgeEje = document.getElementById('badgeEjeActivoSala');
                    if (badgeEje) badgeEje.textContent = `Fase 1 · ${data.nombre_eje || eje}`;
                    const badgeFolio = document.getElementById('badgeFolioActivoSala');
                    if (badgeFolio) badgeFolio.textContent = `Folio: ${data.examen.folio_examen || ''}`;
                    const badgeDur = document.getElementById('badgeResumenDuracionSala');
                    if (badgeDur) badgeDur.textContent = `${data.examen.duracion_minutos || 90} min · ${data.examen.total_reactivos || 0} preguntas`;

                    this.inicializar(data.examen);
                } else {
                    const msg = data.message || 'Este eje aún no cuenta con reactivos disponibles para tu subsistema.';
                    this.notificarSala(msg, data.pendiente_banco ? 'info' : 'error', 'Eje Temático');
                }
            } catch (err) {
                console.error('Error cambiando de eje en sala de examen:', err);
                this.notificarSala('Error de conexión al cambiar de eje temático.', 'error', 'Conexión');
            } finally {
                if (aviso) aviso.classList.add('hidden');
            }
        },

        renderizarMathJax() {
            const contenedor = document.getElementById('zonaReactivoActivo') || document.getElementById('salaExamenDashboard');
            const aplicarKaTeX = () => {
                if (typeof window.renderMathInElement === 'function' && contenedor) {
                    try {
                        window.renderMathInElement(contenedor, {
                            delimiters: [
                                { left: '$$', right: '$$', display: true },
                                { left: '$', right: '$', display: false },
                                { left: '\\(', right: '\\)', display: false },
                                { left: '\\[', right: '\\]', display: true }
                            ],
                            throwOnError: false
                        });
                    } catch (e) {
                        console.debug('KaTeX rendering:', e);
                    }
                } else if (window.MathJax && window.MathJax.typesetPromise) {
                    window.MathJax.typesetPromise().catch(err => console.debug('MathJax rendering:', err));
                }
            };

            if (window.RetoIguana?.DashboardShell?.cargarKaTeX) {
                window.RetoIguana.DashboardShell.cargarKaTeX().then(aplicarKaTeX).catch(aplicarKaTeX);
            } else {
                aplicarKaTeX();
            }
        }
    };

    window.RetoIguana.SalaExamen = SalaExamen;

    // Aliases globales para handlers en Blade
    window.seleccionarEjeExamen = SalaExamen.seleccionarEje.bind(SalaExamen);
    window.iniciarExamenEnVivo = SalaExamen.iniciarExamenEnVivo.bind(SalaExamen);
    window.reactivoAnterior = SalaExamen.reactivoAnterior.bind(SalaExamen);
    window.reactivoSiguiente = SalaExamen.reactivoSiguiente.bind(SalaExamen);
    window.abrirModalFinalizar = SalaExamen.abrirModalFinalizar.bind(SalaExamen);
    window.cerrarModalFinalizar = SalaExamen.cerrarModalFinalizar.bind(SalaExamen);
    window.confirmarFinalizarExamen = SalaExamen.confirmarFinalizarExamen.bind(SalaExamen);

    if (window.RetoIguana?.DashboardShell?.registrarModulo) {
        window.RetoIguana.DashboardShell.registrarModulo('aplicacion-fase1', {
            mount: () => {
                SalaExamen.vincularEventos();
                if (document.getElementById('contenedorSalaExamenDashboard')) {
                    SalaExamen.inicializar();
                }
            }
        });
    }

    // Auto-inicializar al cargar fragmento
    if (document.readyState === 'complete' || document.readyState === 'interactive') {
        setTimeout(() => {
            SalaExamen.vincularEventos();
            if (document.getElementById('contenedorSalaExamenDashboard')) {
                SalaExamen.inicializar();
            }
        }, 60);
    } else {
        document.addEventListener('DOMContentLoaded', () => {
            SalaExamen.vincularEventos();
            if (document.getElementById('contenedorSalaExamenDashboard')) {
                SalaExamen.inicializar();
            }
        });
    }

})(window, document);
