/* Controlador de Consola Misión Instinto L2 (extraído a módulo externo CSP-safe · SPEC-010) */
(function () {
    'use strict';
    const bootEl = document.getElementById('riMisionInstintoBootstrap');
    const boot = bootEl ? JSON.parse(bootEl.textContent || '{}') : {};
    window.BASE_URL = boot.baseUrl || '';
    window.MISION_CURP = boot.curp || '';
    window.MISION_PASE_URL = boot.paseUrl || '';
    window.MISION_CONSENTIMIENTO_OTORGADO = Boolean(boot.consentimientoOtorgado);
    window.MISION_NIVELES_COMPLETADOS = Array.isArray(boot.nivelesCompletados) ? boot.nivelesCompletados : [];
    window.reiniciarPartida = function () {
        if (window.MisionInstintoInstance) {
            window.MisionInstintoInstance.reiniciarEstado('TITLE');
            window.MisionInstintoInstance.sfx?.select?.();
        }
    };

    window.sincronizarBotonFullscreenMision = function () {
        const esFull = Boolean(document.fullscreenElement || document.webkitFullscreenElement);
        const ico = document.getElementById('icoFullscreenMision');
        const txt = document.getElementById('txtFullscreenMision');
        if (ico) ico.className = esFull ? 'fas fa-compress' : 'fas fa-expand';
        if (txt) txt.textContent = esFull ? 'Salir Pantalla Completa' : 'Pantalla Completa';
    };

    window.togglePantallaCompleta = function () {
        const elem = document.getElementById('gameContainer');
        if (!elem) return;
        const esFull = Boolean(document.fullscreenElement || document.webkitFullscreenElement);
        if (!esFull) {
            const req = elem.requestFullscreen?.() || elem.webkitRequestFullscreen?.() || elem.msRequestFullscreen?.();
            if (req && typeof req.catch === 'function') req.catch(() => {});
        } else {
            const ex = document.exitFullscreen?.() || document.webkitExitFullscreen?.() || document.msExitFullscreen?.();
            if (ex && typeof ex.catch === 'function') ex.catch(() => {});
        }
    };

    window.abrirModalPaseRapido = function () {
        document.getElementById('modalPaseRapido')?.classList.remove('hidden');
    };

    window.mostrarPaseModalEnDashboard = function () {
        window.abrirModalPaseRapido();
    };

    window.cerrarModalPaseRapido = function () {
        document.getElementById('modalPaseRapido')?.classList.add('hidden');
    };

    window.abrirModalConsentimiento = function () {
        document.getElementById('modalConsentimientoLgpd')?.classList.remove('hidden');
    };

    window.cerrarModalConsentimiento = function () {
        document.getElementById('modalConsentimientoLgpd')?.classList.add('hidden');
    };

    window.aceptarTodoConsentimientoLgpd = async function () {
        ['checkConsentTelemetria', 'checkConsentOrientador', 'checkConsentAnonimato'].forEach((id) => {
            const el = document.getElementById(id);
            if (el) el.checked = true;
        });
        await window.guardarConsentimientoLgpd('OTORGAR', true);
    };

    window.guardarConsentimientoLgpd = async function (accion, iniciarTrasGuardar = false) {
        const fb = document.getElementById('consentLgpdFeedback');
        const aceptaTelemetria = document.getElementById('checkConsentTelemetria')?.checked ?? false;
        const aceptaOrientador = document.getElementById('checkConsentOrientador')?.checked ?? false;
        const aceptaAnonimato = document.getElementById('checkConsentAnonimato')?.checked ?? false;
        const esMenorConTutor = document.getElementById('checkConsentTutor')?.checked ?? false;
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        if (accion === 'OTORGAR' && !aceptaTelemetria) {
            if (fb) {
                fb.classList.remove('hidden', 'bg-emerald-50', 'text-emerald-700');
                fb.classList.add('bg-red-50', 'text-red-700');
                fb.textContent = 'Debes marcar al menos el punto 1 (Perfil de Fortalezas Vocacionales) o usar "Aceptar todo y comenzar".';
            }
            return;
        }

        const payload = {
            acepta_vinculacion_vocacional: accion === 'OTORGAR' && aceptaOrientador,
            acepta_anonimato_orientador: accion === 'OTORGAR' && aceptaAnonimato,
            estado_consentimiento: accion === 'REVOCAR' ? 'REVOCADO' : 'OTORGADO',
            tipo_asentimiento: esMenorConTutor ? 'MENOR_CON_TUTOR' : 'ESTUDIANTE_DIRECTO',
        };

        try {
            const resp = await fetch(window.BASE_URL + '/api/mision-instinto/consentimiento', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify(payload),
            });
            const data = await resp.json();
            if (fb) {
                fb.classList.remove('hidden', 'bg-red-50', 'text-red-700', 'bg-emerald-50', 'text-emerald-700');
                if (data.success) {
                    const otorgadoAhora = accion !== 'REVOCAR';
                    window.MISION_CONSENTIMIENTO_OTORGADO = otorgadoAhora;
                    document.getElementById('consentAvisoObligatorio')?.classList.toggle('hidden', otorgadoAhora);
                    fb.classList.add('bg-emerald-50', 'text-emerald-700');
                    fb.textContent = accion === 'REVOCAR'
                        ? 'Consentimiento revocado correctamente. El acceso al juego queda pausado.'
                        : 'Consentimiento guardado permanentemente. ¡Misión Instinto desbloqueada!';
                    setTimeout(() => {
                        window.cerrarModalConsentimiento();
                        if (otorgadoAhora && iniciarTrasGuardar && window.MisionInstintoInstance?.state === 'TITLE') {
                            window.MisionInstintoInstance.entrarAMisionConConsentimiento?.();
                        }
                    }, 750);
                } else {
                    fb.classList.add('bg-red-50', 'text-red-700');
                    fb.textContent = data.error || 'No fue posible registrar la solicitud.';
                }
            }
        } catch (err) {
            if (fb) {
                fb.classList.remove('hidden');
                fb.classList.add('bg-red-50', 'text-red-700');
                fb.textContent = 'Error de conexión al guardar el consentimiento.';
            }
        }
    };

    (function inicializarArcadeYAccionesMisionInstinto() {
        const apiBase = () => String(window.BASE_URL || '').replace(/\/+$/, '');
        const getCsrf = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        const arcadeState = {
            catalogo: [],
            rankingData: null,
            tab: 'catalogo',
            rankingSubtab: 'historia'
        };

        function crearNodoTexto(tag, className, texto) {
            const el = document.createElement(tag);
            if (className) el.className = className;
            if (texto !== undefined && texto !== null) el.textContent = String(texto);
            return el;
        }

        function mostrarFeedbackAlias(mensaje, esError = false) {
            const fb = document.getElementById('arcadeAliasFeedback');
            if (!fb) return;
            fb.classList.remove('hidden', 'bg-red-50', 'text-red-700', 'bg-emerald-50', 'text-emerald-700');
            fb.classList.add(esError ? 'bg-red-50' : 'bg-emerald-50', esError ? 'text-red-700' : 'text-emerald-700');
            fb.textContent = String(mensaje || '');
        }

        function poblarSelectorMicrojuegosRanking(lista) {
            const sel = document.getElementById('rankingFiltroMicrojuego');
            if (!sel || sel.options.length > 1) return;
            lista.forEach((mj) => {
                const opt = document.createElement('option');
                opt.value = mj.codigo_microjuego;
                opt.textContent = `#${String(mj.numero_catalogo).padStart(2, '0')} · ${mj.nombre} (${mj.codigo_nivel})`;
                sel.appendChild(opt);
            });
        }

        function renderizarCatalogoArcade() {
            const grid = document.getElementById('arcadeCatalogoGrid');
            const contador = document.getElementById('arcadeCatalogoContador');
            if (!grid) return;

            const nivel = document.getElementById('arcadeFiltroNivel')?.value || '';
            const motor = document.getElementById('arcadeFiltroMotor')?.value || '';
            const soloHibridos = document.getElementById('arcadeFiltroHibridos')?.value === '1';

            const fuente = arcadeState.catalogo.length > 0
                ? arcadeState.catalogo
                : (Array.isArray(window.MICROGAME_CATALOG) ? window.MICROGAME_CATALOG : []);

            const filtrados = fuente.filter((m) => {
                if (nivel && m.codigo_nivel !== nivel) return false;
                if (motor && m.tipo_motor !== motor) return false;
                if (soloHibridos && Number(m.es_hibrido) !== 1) return false;
                return true;
            });

            if (contador) {
                contador.textContent = `${filtrados.length} de ${fuente.length} microjuegos`;
            }

            grid.replaceChildren();
            if (filtrados.length === 0) {
                const empty = crearNodoTexto('div', 'ri-empty col-span-full', 'No hay microjuegos con los filtros seleccionados.');
                grid.appendChild(empty);
                return;
            }

            const frag = document.createDocumentFragment();
            filtrados.forEach((mj) => {
                const card = document.createElement('article');
                card.className = 'mi-arcade-card';

                const topRow = document.createElement('div');
                topRow.className = 'flex flex-wrap items-center justify-between gap-1.5';
                topRow.appendChild(crearNodoTexto('span', 'ri-badge ri-badge-primary', `#${String(mj.numero_catalogo).padStart(2, '0')} · ${mj.codigo_nivel}`));

                const badgesRight = document.createElement('div');
                badgesRight.className = 'flex items-center gap-1';
                const estilosAmigables = {
                    GRID_ENGINE: 'Lógica y Tablero',
                    CARD_ENGINE: 'Cartas y Reflejos',
                    GRAPH_ENGINE: 'Rutas y Nodos',
                    NARRATIVE_ENGINE: 'Decisiones',
                    HYBRID_ENGINE: 'Combinado',
                };
                badgesRight.appendChild(crearNodoTexto('span', 'ri-badge ri-badge-muted', estilosAmigables[mj.tipo_motor] || 'Desafío'));
                if (Number(mj.es_hibrido) === 1) {
                    badgesRight.appendChild(crearNodoTexto('span', 'ri-badge ri-badge-gold', '2 FASES'));
                }
                topRow.appendChild(badgesRight);

                const body = document.createElement('div');
                body.className = 'space-y-1.5';
                body.appendChild(crearNodoTexto('h4', 'text-sm font-black font-montserrat', mj.nombre));

                const mecTxt = mj.mecanica_secundaria
                    ? `1ª: ${mj.mecanica_primaria} → 2ª: ${mj.mecanica_secundaria}`
                    : `Mecánica: ${mj.mecanica_primaria}`;
                body.appendChild(crearNodoTexto('p', 'text-[11px] font-semibold ri-text-accent', mecTxt));
                body.appendChild(crearNodoTexto('p', 'text-[11px] ri-text-muted', `Aporte: ${mj.aporte_psicometrico}`));

                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'ri-btn ri-btn-primary w-full py-2 px-3 text-xs font-bold cursor-pointer mt-1';
                btn.setAttribute('data-mi-action', 'jugar-arcade');
                btn.setAttribute('data-codigo-microjuego', mj.codigo_microjuego);
                const ico = document.createElement('i');
                ico.className = 'fas fa-play mr-1.5';
                btn.appendChild(ico);
                btn.appendChild(document.createTextNode('Jugar Arcade (15 Niveles)'));

                card.appendChild(topRow);
                card.appendChild(body);
                card.appendChild(btn);
                frag.appendChild(card);
            });
            grid.appendChild(frag);
        }

        async function cargarCatalogoMicrojuegos() {
            try {
                const resp = await fetch(apiBase() + '/api/mision-instinto/microjuegos', {
                    headers: { 'Accept': 'application/json' },
                    credentials: 'same-origin'
                });
                if (resp.ok) {
                    const data = await resp.json();
                    if (data.success && Array.isArray(data.microjuegos)) {
                        arcadeState.catalogo = data.microjuegos;
                    }
                }
            } catch (e) {}

            if (arcadeState.catalogo.length === 0 && Array.isArray(window.MICROGAME_CATALOG)) {
                arcadeState.catalogo = window.MICROGAME_CATALOG;
            }
            poblarSelectorMicrojuegosRanking(arcadeState.catalogo);
            renderizarCatalogoArcade();
        }

        function renderizarTablaRanking() {
            const thead = document.getElementById('arcadeRankingTablaHead');
            const tbody = document.getElementById('arcadeRankingTablaBody');
            if (!thead || !tbody) return;

            thead.replaceChildren();
            tbody.replaceChildren();

            const subtab = arcadeState.rankingSubtab || 'historia';
            const data = arcadeState.rankingData || {};
            const headTr = document.createElement('tr');
            const cols = subtab === 'historia'
                ? ['Pos', 'Alias del Agente', 'Avatar', 'Etapas Superadas (/5)', 'Puntaje Acumulado', 'Tiempo (seg)']
                : (subtab === 'global'
                    ? ['Pos', 'Alias', 'Avatar Tekí', 'Juegos', 'Niveles Acum.', 'Tiempo Acum. (ms)', 'Precisión Prom. (%)']
                    : ['Pos', 'Alias', 'Avatar Tekí', 'Microjuego', 'Nivel (/15)', 'Tiempo (ms)', 'Precisión (%)']);
            cols.forEach((colTxt) => headTr.appendChild(crearNodoTexto('th', '', colTxt)));
            thead.appendChild(headTr);

            const filas = subtab === 'historia'
                ? (data.ranking_historia || [])
                : (subtab === 'global'
                    ? (data.ranking_global || [])
                    : (subtab === 'nivel' ? (data.top_nivel || []) : (data.top_microjuego || [])));

            if (!Array.isArray(filas) || filas.length === 0) {
                const tr = document.createElement('tr');
                const td = crearNodoTexto('td', 'text-center py-6 ri-text-muted', 'Aún no hay marcas registradas para este filtro. ¡Completa etapas o juega en Modo Arcade para aparecer en el Ranking!');
                td.colSpan = cols.length;
                tr.appendChild(td);
                tbody.appendChild(tr);
                return;
            }

            const frag = document.createDocumentFragment();
            filas.forEach((row, idx) => {
                const tr = document.createElement('tr');
                if (row.es_propio) {
                    tr.className = 'font-bold bg-teal-50 dark:bg-teal-950/30';
                }
                tr.appendChild(crearNodoTexto('td', 'font-mono font-bold', `#${idx + 1}`));
                tr.appendChild(crearNodoTexto('td', '', row.alias_jugador || 'Agente'));
                tr.appendChild(crearNodoTexto('td', 'text-xs font-mono', row.codigo_avatar || 'TEKI_AGENTE'));

                if (subtab === 'historia') {
                    tr.appendChild(crearNodoTexto('td', 'font-mono font-bold text-teal-700 dark:text-teal-300', `${row.etapas_completadas ?? 0} / 5`));
                    tr.appendChild(crearNodoTexto('td', 'font-mono font-bold', `${row.puntaje_total ?? 0} pts`));
                    tr.appendChild(crearNodoTexto('td', 'font-mono', `${row.tiempo_total_seg ?? 0}s`));
                } else if (subtab === 'global') {
                    tr.appendChild(crearNodoTexto('td', 'font-mono', String(row.juegos_completados ?? 0)));
                    tr.appendChild(crearNodoTexto('td', 'font-mono font-bold', String(row.niveles_acumulados ?? 0)));
                    tr.appendChild(crearNodoTexto('td', 'font-mono', String(row.tiempo_acumulado_ms ?? 0)));
                    tr.appendChild(crearNodoTexto('td', 'font-mono', `${Number(row.precision_promedio ?? 100).toFixed(1)}%`));
                } else {
                    const mjNombre = row.nombre_microjuego || row.codigo_microjuego || '-';
                    tr.appendChild(crearNodoTexto('td', '', `${mjNombre} (${row.codigo_nivel || 'N1'})`));
                    tr.appendChild(crearNodoTexto('td', 'font-mono font-bold', `${row.nivel_alcanzado ?? 1} / 15`));
                    tr.appendChild(crearNodoTexto('td', 'font-mono', String(row.tiempo_total_ms ?? 0)));
                    tr.appendChild(crearNodoTexto('td', 'font-mono', `${Number(row.precision_porcentaje ?? 100).toFixed(1)}%`));
                }
                frag.appendChild(tr);
            });
            tbody.appendChild(frag);
        }

        async function cargarRankingArcade() {
            const mj = document.getElementById('rankingFiltroMicrojuego')?.value || '';
            const niv = document.getElementById('rankingFiltroNivel')?.value || '';
            const params = new URLSearchParams();
            if (mj) params.set('codigo_microjuego', mj);
            if (niv) params.set('codigo_nivel', niv);

            try {
                const url = apiBase() + '/api/mision-instinto/arcade/ranking' + (params.toString() ? `?${params.toString()}` : '');
                const resp = await fetch(url, {
                    headers: { 'Accept': 'application/json' },
                    credentials: 'same-origin'
                });
                if (resp.ok) {
                    const data = await resp.json();
                    arcadeState.rankingData = data;
                    if (data.perfil_arcade) {
                        const aliasInput = document.getElementById('arcadeAliasInput');
                        const avatarSel = document.getElementById('arcadeAvatarSelect');
                        const optInSel = document.getElementById('arcadeOptInSelect');
                        if (aliasInput && data.perfil_arcade.alias_jugador) aliasInput.value = data.perfil_arcade.alias_jugador;
                        if (avatarSel && data.perfil_arcade.codigo_avatar) avatarSel.value = data.perfil_arcade.codigo_avatar;
                        if (optInSel && data.perfil_arcade.opt_in_activo !== undefined) {
                            optInSel.value = Number(data.perfil_arcade.opt_in_activo) === 1 ? '1' : '0';
                        }
                    }
                }
            } catch (e) {}
            renderizarTablaRanking();
        }

        async function guardarAliasArcade() {
            const alias = (document.getElementById('arcadeAliasInput')?.value || '').trim();
            const codigoAvatar = document.getElementById('arcadeAvatarSelect')?.value || 'TEKI_AR';
            const optIn = (document.getElementById('arcadeOptInSelect')?.value || '1') === '1';

            if (alias.length < 3 || alias.length > 20) {
                mostrarFeedbackAlias('El alias debe tener entre 3 y 20 caracteres.', true);
                return;
            }

            try {
                const resp = await fetch(apiBase() + '/api/mision-instinto/arcade/alias', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': getCsrf()
                    },
                    body: JSON.stringify({
                        alias,
                        codigo_avatar: codigoAvatar,
                        opt_in_activo: optIn
                    })
                });
                const data = await resp.json().catch(() => ({}));
                if (resp.ok && data.success) {
                    mostrarFeedbackAlias('Perfil Arcade actualizado correctamente.', false);
                    cargarRankingArcade();
                } else {
                    mostrarFeedbackAlias(data.error || data.message || 'No fue posible guardar el alias (verifica que no esté duplicado).', true);
                }
            } catch (e) {
                mostrarFeedbackAlias('Error de conexión al guardar tu perfil Arcade.', true);
            }
        }

        function cambiarTabArcade(tab) {
            arcadeState.tab = tab;
            const pCat = document.getElementById('arcadePanelCatalogo');
            const pRank = document.getElementById('arcadePanelRanking');
            const bCat = document.getElementById('tabBtnCatalogo');
            const bRank = document.getElementById('tabBtnRanking');

            pCat?.classList.toggle('hidden', tab !== 'catalogo');
            pRank?.classList.toggle('hidden', tab !== 'ranking');
            if (bCat) {
                const actCat = tab === 'catalogo';
                bCat.classList.toggle('is-active', actCat);
                bCat.classList.toggle('bs-tab-active', actCat);
                bCat.classList.toggle('bs-tab-inactive', !actCat);
                bCat.setAttribute('aria-selected', actCat ? 'true' : 'false');
            }
            if (bRank) {
                const actRank = tab === 'ranking';
                bRank.classList.toggle('is-active', actRank);
                bRank.classList.toggle('bs-tab-active', actRank);
                bRank.classList.toggle('bs-tab-inactive', !actRank);
                bRank.setAttribute('aria-selected', actRank ? 'true' : 'false');
            }

            if (tab === 'ranking') {
                cargarRankingArcade();
            }
        }

        function cambiarSubtabRanking(subtab) {
            arcadeState.rankingSubtab = subtab;
            ['historia', 'microjuego', 'nivel', 'global'].forEach((key) => {
                const btn = document.getElementById('subtabBtn' + key.charAt(0).toUpperCase() + key.slice(1));
                if (!btn) return;
                const act = key === subtab;
                btn.classList.toggle('is-active', act);
                btn.classList.toggle('bs-tab-active', act);
                btn.classList.toggle('bs-tab-inactive', !act);
                btn.setAttribute('aria-selected', act ? 'true' : 'false');
            });
            renderizarTablaRanking();
        }

        window.abrirModalArcadeRanking = function () {
            document.getElementById('modalArcadeRanking')?.classList.remove('hidden');
            cargarCatalogoMicrojuegos();
            cargarRankingArcade();
        };

        window.cerrarModalArcadeRanking = function () {
            document.getElementById('modalArcadeRanking')?.classList.add('hidden');
        };

        const handleActionClick = (event) => {
            const trigger = event.target.closest('[data-mi-action]');
            if (!trigger) return;
            const action = trigger.getAttribute('data-mi-action');

            if (action === 'abrir-consentimiento') window.abrirModalConsentimiento();
            else if (action === 'cerrar-consentimiento') window.cerrarModalConsentimiento();
            else if (action === 'abrir-pase') window.abrirModalPaseRapido();
            else if (action === 'cerrar-pase') window.cerrarModalPaseRapido();
            else if (action === 'imprimir-pase') {
                document.body.classList.add('ri-impresion-pase');
                window.print();
                setTimeout(() => document.body.classList.remove('ri-impresion-pase'), 500);
            }
            else if (action === 'reiniciar') window.reiniciarPartida();
            else if (action === 'fullscreen') window.togglePantallaCompleta();
            else if (action === 'consentimiento-revocar') window.guardarConsentimientoLgpd('REVOCAR');
            else if (action === 'consentimiento-aceptar-todo') window.aceptarTodoConsentimientoLgpd();
            else if (action === 'consentimiento-otorgar') window.guardarConsentimientoLgpd('OTORGAR', true);
            else if (action === 'abrir-arcade') window.abrirModalArcadeRanking();
            else if (action === 'cerrar-arcade') window.cerrarModalArcadeRanking();
            else if (action === 'guardar-alias-arcade') guardarAliasArcade();
            else if (action === 'arcade-tab') cambiarTabArcade(trigger.getAttribute('data-arcade-tab') || 'catalogo');
            else if (action === 'ranking-subtab') cambiarSubtabRanking(trigger.getAttribute('data-ranking-subtab') || 'historia');
            else if (action === 'refrescar-ranking') cargarRankingArcade();
            else if (action === 'jugar-arcade') {
                if (!window.MISION_CONSENTIMIENTO_OTORGADO) {
                    window.cerrarModalArcadeRanking();
                    window.abrirModalConsentimiento();
                    return;
                }
                const codigo = trigger.getAttribute('data-codigo-microjuego');
                window.cerrarModalArcadeRanking();
                const engine = window.MisionInstintoInstance || window.inicializarMisionInstinto?.();
                if (engine && typeof engine.iniciarMicrojuegoArcade === 'function' && codigo) {
                    engine.iniciarMicrojuegoArcade(codigo, 1);
                }
            }
        };

        const handleFilterChange = (event) => {
            const filtro = event.target.closest('[data-mi-filter]');
            if (!filtro) return;
            const tipo = filtro.getAttribute('data-mi-filter');
            if (tipo === 'catalogo') renderizarCatalogoArcade();
            else if (tipo === 'ranking') cargarRankingArcade();
        };

        const handleEscapeKey = (event) => {
            const tag = (event.target?.tagName || '').toUpperCase();
            if (event.key === 'Escape') {
                window.cerrarModalArcadeRanking();
                window.cerrarModalPaseRapido();
                window.cerrarModalConsentimiento();
            } else if ((event.key === 'f' || event.key === 'F') && !['INPUT', 'TEXTAREA', 'SELECT'].includes(tag)) {
                window.togglePantallaCompleta();
            }
        };

        const handleFullscreenChange = () => window.sincronizarBotonFullscreenMision();

        document.addEventListener('click', handleActionClick);
        document.addEventListener('change', handleFilterChange);
        document.addEventListener('keydown', handleEscapeKey);
        document.addEventListener('fullscreenchange', handleFullscreenChange);
        document.addEventListener('webkitfullscreenchange', handleFullscreenChange);

        window.RetoIguana?.DashboardShell?.registrarCleanup?.(() => {
            document.removeEventListener('click', handleActionClick);
            document.removeEventListener('change', handleFilterChange);
            document.removeEventListener('keydown', handleEscapeKey);
            document.removeEventListener('fullscreenchange', handleFullscreenChange);
            document.removeEventListener('webkitfullscreenchange', handleFullscreenChange);
        });
    })();

    function arrancarMotorMision() {
        if (typeof window.inicializarMisionInstinto === 'function') {
            window.inicializarMisionInstinto();
        } else if (!document.getElementById('misionInstintoEngineScript')) {
            const script = document.createElement('script');
            script.id = 'misionInstintoEngineScript';
            script.src = boot.engineJsUrl || (window.BASE_URL + "/js/mision-instinto/engine.js");
            script.onload = () => window.inicializarMisionInstinto?.();
            document.body.appendChild(script);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', arrancarMotorMision, { once: true });
    } else {
        arrancarMotorMision();
    }
})();
