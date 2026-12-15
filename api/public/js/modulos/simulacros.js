/**
 * @fileoverview Simulador Interactivo de Exámenes (1 Reactivo por Pantalla) - Reto Iguana ITNN
 * @module RetoIguana/Simulacros
 */

(function (window, document) {
    'use strict';

    window.RetoIguana = window.RetoIguana || {};

    const Simulacros = {
        estado: {
            eje: '',
            reactivos: [],
            indice: 0,
            seleccionadas: {},
            verificadas: {},
            aciertos: 0,
            segundosRestantes: 1800,
            timerId: null
        },

        async iniciarSimulacroDemo(eje = '') {
            this.estado.eje = eje || '';
            this.estado.indice = 0;
            this.estado.seleccionadas = {};
            this.estado.verificadas = {};
            this.estado.aciertos = 0;
            this.estado.segundosRestantes = 1800;

            const baseUrl = window.BASE_URL || '';
            try {
                const params = new URLSearchParams({ seccion: 'stem', filtro: this.estado.eje });
                const res = await fetch(`${baseUrl}/dashboard/banco-reactivos/listar?${params.toString()}`, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
                const data = await res.json().catch(() => null);
                const ejeNorm = String(this.estado.eje || '').trim().toUpperCase();
                const lista = (data?.reactivos || []).filter((r) => {
                    if (!r.activo) return false;
                    if (!ejeNorm) return true;
                    const ejeReactivo = String(r.codigo_eje || '').trim().toUpperCase();
                    return ejeReactivo === '' || ejeReactivo === ejeNorm;
                });

                this.estado.reactivos = lista.slice(0, 15);
                if (this.estado.reactivos.length === 0) {
                    const etiquetaEje = ejeNorm || 'seleccionado';
                    this.notificar(`No hay reactivos activos disponibles en el eje ${etiquetaEje} para simular.`, 'warning', 'Sin Reactivos');
                    return;
                }

                document.getElementById('selectorEjesSimulacro')?.classList.add('hidden');
                document.getElementById('salaSimulacroActiva')?.classList.remove('hidden');

                const tituloEl = document.getElementById('simEjeTitulo');
                if (tituloEl) tituloEl.textContent = eje || 'Mixto General';

                this.iniciarTemporizador();
                this.renderizarActual();
                this.notificar(`Simulador iniciado (${this.estado.reactivos.length} reactivos, 1 por pantalla).`, 'success', 'Simulador Activo');
            } catch (e) {
                console.error('Error iniciando simulacro:', e);
                this.notificar('No se pudo cargar el banco de entrenamiento.', 'error', 'Error de Red');
            }
        },

        salirSimulacroDemo() {
            if (this.estado.timerId) {
                clearInterval(this.estado.timerId);
                this.estado.timerId = null;
            }
            document.getElementById('salaSimulacroActiva')?.classList.add('hidden');
            document.getElementById('selectorEjesSimulacro')?.classList.remove('hidden');
            const badgeTimer = document.getElementById('badgeTimerSimulacro');
            if (badgeTimer) badgeTimer.textContent = '⏱️ 30:00 min';
        },

        iniciarTemporizador() {
            if (this.estado.timerId) clearInterval(this.estado.timerId);
            const badgeTimer = document.getElementById('badgeTimerSimulacro');
            this.estado.timerId = setInterval(() => {
                if (this.estado.segundosRestantes > 0) {
                    this.estado.segundosRestantes--;
                    const m = String(Math.floor(this.estado.segundosRestantes / 60)).padStart(2, '0');
                    const s = String(this.estado.segundosRestantes % 60).padStart(2, '0');
                    if (badgeTimer) badgeTimer.textContent = `⏱️ ${m}:${s}`;
                } else {
                    clearInterval(this.estado.timerId);
                    this.notificar(`Tiempo de práctica concluido. Lograste ${this.estado.aciertos} acierto(s).`, 'info', 'Fin del Simulacro');
                }
            }, 1000);
        },

        renderizarActual() {
            const total = this.estado.reactivos.length;
            const idx = this.estado.indice;
            const r = this.estado.reactivos[idx];
            if (!r) return;

            const setTxt = (id, v) => { const el = document.getElementById(id); if (el) el.textContent = String(v); };
            setTxt('simNumActual', idx + 1);
            setTxt('simTotal', total);
            setTxt('simBadgeClave', r.clave);
            setTxt('simAsigEtiqueta', r.asignatura_etiqueta || r.eje_etiqueta || 'Ciencias Básicas');
            setTxt('simScorePill', `${this.estado.aciertos} aciertos`);

            const barra = document.getElementById('simBarraProgreso');
            if (barra) barra.style.width = `${Math.round(((idx + 1) / total) * 100)}%`;

            const btnAnt = document.getElementById('simBtnAnterior');
            if (btnAnt) btnAnt.disabled = idx === 0;
            const btnSig = document.getElementById('simBtnSiguiente');
            if (btnSig) {
                btnSig.replaceChildren();
                const lblSig = document.createElement('span');
                lblSig.textContent = idx >= total - 1 ? 'Finalizar Práctica' : 'Siguiente';
                const icoSig = document.createElement('i');
                icoSig.className = idx >= total - 1 ? 'fas fa-flag-checkered ml-1' : 'fas fa-arrow-right ml-1';
                icoSig.setAttribute('aria-hidden', 'true');
                btnSig.appendChild(lblSig);
                btnSig.appendChild(document.createTextNode(' '));
                btnSig.appendChild(icoSig);
            }

            const planEl = document.getElementById('simPlanteamiento');
            if (planEl) {
                planEl.replaceChildren();
                if (r.planteamiento) {
                    const p = document.createElement('p');
                    const lineas = String(r.planteamiento).split('\n');
                    lineas.forEach((linea, li) => {
                        if (li > 0) p.appendChild(document.createElement('br'));
                        p.appendChild(document.createTextNode(linea));
                    });
                    planEl.appendChild(p);
                }
                if (r.ruta_imagen) {
                    const imgPlanUrl = r.imagen_url || `${(window.BASE_URL || '').replace(/\/+$/, '')}/${String(r.ruta_imagen).replace(/^\/+/, '')}`;
                    const imgWrap = document.createElement('div');
                    imgWrap.className = 'p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 flex justify-center';
                    const imgEl = document.createElement('img');
                    imgEl.src = imgPlanUrl;
                    imgEl.alt = 'Imagen pregunta';
                    imgEl.className = 'max-h-64 rounded-lg object-contain bg-white p-1';
                    imgWrap.appendChild(imgEl);
                    planEl.appendChild(imgWrap);
                }
            }

            const opsEl = document.getElementById('simOpciones');
            if (opsEl) {
                opsEl.replaceChildren();
                const sel = this.estado.seleccionadas[r.clave] || null;
                const yaVerificada = Boolean(this.estado.verificadas[r.clave]);
                (r.opciones || []).forEach(op => {
                    const activo = sel === op.letra_opcion;
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.disabled = yaVerificada;
                    btn.className = `text-left p-4 rounded-2xl border-2 transition flex items-center gap-3 ${yaVerificada ? 'cursor-default opacity-90' : 'cursor-pointer'} ${activo ? 'border-[var(--ri-accent)] bg-teal-50 dark:bg-teal-950/50 ring-2 ring-teal-500/30' : 'border-slate-200 dark:border-slate-700 hover:border-teal-400 bg-white dark:bg-slate-900'}`;
                    btn.addEventListener('click', () => {
                        if (this.estado.verificadas[r.clave]) return;
                        this.estado.seleccionadas[r.clave] = op.letra_opcion;
                        this.renderizarActual();
                    });

                    const badgeLetra = document.createElement('span');
                    badgeLetra.className = `size-8 rounded-xl font-mono font-black text-xs flex items-center justify-center shrink-0 ${activo ? 'bg-[var(--ri-accent)] text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200'}`;
                    badgeLetra.textContent = String(op.letra_opcion || '');

                    const bodySpan = document.createElement('span');
                    bodySpan.className = 'flex-1 text-xs sm:text-sm font-semibold text-slate-800 dark:text-slate-100 space-y-1';

                    if (op.texto_opcion) {
                        const txtSpan = document.createElement('span');
                        txtSpan.className = 'block';
                        txtSpan.textContent = String(op.texto_opcion);
                        bodySpan.appendChild(txtSpan);
                    }
                    if (op.ruta_imagen) {
                        const imgOpUrl = op.imagen_url || `${(window.BASE_URL || '').replace(/\/+$/, '')}/${String(op.ruta_imagen).replace(/^\/+/, '')}`;
                        const imgOp = document.createElement('img');
                        imgOp.src = imgOpUrl;
                        imgOp.alt = `Opción ${op.letra_opcion || ''}`;
                        imgOp.className = 'max-h-24 rounded border bg-white p-0.5 object-contain';
                        bodySpan.appendChild(imgOp);
                    }

                    btn.appendChild(badgeLetra);
                    btn.appendChild(bodySpan);
                    opsEl.appendChild(btn);
                });
            }

            const retro = document.getElementById('simRetroalimentacion');
            if (retro) {
                if (this.estado.verificadas[r.clave]) {
                    this.mostrarRetro(r);
                } else {
                    retro.classList.add('hidden');
                }
            }

            if (window.MathJax && window.MathJax.typesetPromise) {
                window.MathJax.typesetPromise().catch(() => {});
            }
        },

        simVerificarActual() {
            const r = this.estado.reactivos[this.estado.indice];
            if (!r) return;
            const sel = this.estado.seleccionadas[r.clave];
            if (!sel) {
                this.notificar('Selecciona una opción de respuesta antes de verificar.', 'warning', 'Simulador');
                return;
            }
            if (!this.estado.verificadas[r.clave]) {
                const opSel = (r.opciones || []).find(o => o.letra_opcion === sel);
                if (opSel?.es_correcta) this.estado.aciertos++;
                this.estado.verificadas[r.clave] = true;
            }
            this.renderizarActual();
        },

        mostrarRetro(r) {
            const retro = document.getElementById('simRetroalimentacion');
            if (!retro) return;
            const sel = this.estado.seleccionadas[r.clave];
            const opSel = (r.opciones || []).find(o => o.letra_opcion === sel);
            const correcta = (r.opciones || []).find(o => o.es_correcta);
            const esAcierto = Boolean(opSel?.es_correcta);

            retro.className = `p-4 rounded-2xl border text-xs leading-relaxed ${esAcierto ? 'bg-emerald-50 dark:bg-emerald-950/50 border-emerald-300 dark:border-emerald-700 text-emerald-900 dark:text-emerald-200' : 'bg-rose-50 dark:bg-rose-950/50 border-rose-300 dark:border-rose-700 text-rose-900 dark:text-rose-200'}`;
            retro.replaceChildren();
            const tituloRetro = document.createElement('strong');
            tituloRetro.className = 'block mb-1';
            tituloRetro.textContent = esAcierto
                ? '✓ ¡Respuesta correcta!'
                : `✕ Respuesta incorrecta. Inciso correcto: ${correcta?.letra_opcion || 'A'}`;
            const cuerpoRetro = document.createElement('span');
            cuerpoRetro.textContent = r.justificacion || 'Revisa la formulación del reactivo y continúa practicando.';
            retro.appendChild(tituloRetro);
            retro.appendChild(cuerpoRetro);
        },

        simNavegar(delta) {
            const nuevo = this.estado.indice + delta;
            if (nuevo >= 0 && nuevo < this.estado.reactivos.length) {
                this.estado.indice = nuevo;
                this.renderizarActual();
            } else if (nuevo >= this.estado.reactivos.length) {
                this.notificar(`Simulacro completado: ${this.estado.aciertos} de ${this.estado.reactivos.length} aciertos.`, 'success', 'Resultado de Práctica');
                this.salirSimulacroDemo();
            }
        },

        notificar(mensaje, tipo = 'info', titulo = 'Simulador Reto Iguana 2027') {
            if (typeof window.mostrarAvisoInstitucional === 'function') {
                window.mostrarAvisoInstitucional(mensaje, tipo, titulo);
            } else if (typeof window.appAlert === 'function') {
                window.appAlert(mensaje, tipo === 'danger' ? 'error' : tipo, titulo);
            }
        },

        escaparHtml(texto) {
            return String(texto ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }
    };

    window.RetoIguana.Simulacros = Simulacros;
    window.iniciarSimulacroDemo = Simulacros.iniciarSimulacroDemo.bind(Simulacros);
    window.salirSimulacroDemo = Simulacros.salirSimulacroDemo.bind(Simulacros);
    window.simVerificarActual = Simulacros.simVerificarActual.bind(Simulacros);
    window.simNavegar = Simulacros.simNavegar.bind(Simulacros);

})(window, document);
