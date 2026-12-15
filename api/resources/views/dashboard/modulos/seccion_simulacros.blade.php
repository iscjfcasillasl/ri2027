<div class="space-y-5" id="contenedorSimulacros">
    <!-- Encabezado compacto -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <span class="ri-section-kicker">Entrenamiento Oficial · Navegación Unitaria 1x1</span>
            <h2 class="ri-section-title text-lg sm:text-xl">Simuladores de Examen — Reto Iguana 2027</h2>
            <p class="ri-help">Pruebas interactivas de familiarización con un reactivo por pantalla, soporte multimedia, fórmulas MathJax y temporizador.</p>
        </div>
        <div class="flex items-center gap-2 shrink-0 flex-wrap">
            <a href="{{ url('/simulador') }}" class="ri-btn ri-btn-accent text-xs">
                <i class="fas fa-flask mr-1"></i> Ir al Entorno de Práctica Oficial
            </a>
            <span class="ri-badge ri-badge-muted font-mono" id="badgeTimerSimulacro">⏱️ 30:00 min</span>
            <span class="ri-badge ri-badge-primary">1 Reactivo / Pantalla</span>
        </div>
    </div>

    <div class="ri-alert ri-alert-info text-xs">
        <i class="fas fa-info-circle"></i>
        <span>Este módulo heredado fue reemplazado en la navegación principal por el <a href="{{ url('/simulador') }}" class="underline font-bold">Entorno de Práctica / Simulador Interactivo</a> con datos aislados y reinicio por rol.</span>
    </div>

    <!-- Selector de Ejes de Práctica -->
    <div id="selectorEjesSimulacro" class="ri-card divide-y divide-slate-200 dark:divide-slate-700/80 overflow-hidden">
        <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition">
            <div class="flex items-center gap-3.5">
                <span class="size-10 rounded-xl bg-[var(--ri-accent-soft)] text-[var(--ri-accent)] flex items-center justify-center font-black text-lg shrink-0">∫</span>
                <div>
                    <h3 class="ri-section-title text-sm">Matemáticas y Ciencias Exactas</h3>
                    <p class="ri-help">Cálculo diferencial e integral, álgebra, funciones y geometría analítica.</p>
                </div>
            </div>
            <button type="button" onclick="iniciarSimulacroDemo('MATEMATICAS')" class="ri-btn ri-btn-primary text-xs cursor-pointer shrink-0">
                <i class="fas fa-play mr-1"></i> Iniciar Simulacro
            </button>
        </div>

        <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition">
            <div class="flex items-center gap-3.5">
                <span class="size-10 rounded-xl bg-[var(--ri-amber-soft)] text-[var(--ri-amber)] flex items-center justify-center font-black text-base shrink-0">F</span>
                <div>
                    <h3 class="ri-section-title text-sm">Física Clásica y Aplicada</h3>
                    <p class="ri-help">Mecánica, cinemática, energía, electromagnetismo y óptica.</p>
                </div>
            </div>
            <button type="button" onclick="iniciarSimulacroDemo('FIS')" class="ri-btn ri-btn-gold text-xs cursor-pointer shrink-0">
                <i class="fas fa-play mr-1"></i> Iniciar Simulacro
            </button>
        </div>

        <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition">
            <div class="flex items-center gap-3.5">
                <span class="size-10 rounded-xl bg-[var(--ri-primary-soft)] text-[var(--ri-primary)] flex items-center justify-center font-black text-sm shrink-0">pH</span>
                <div>
                    <h3 class="ri-section-title text-sm">Química General y Orgánica</h3>
                    <p class="ri-help">Estequiometría, enlaces químicos, termoquímica y equilibrio ácido-base.</p>
                </div>
            </div>
            <button type="button" onclick="iniciarSimulacroDemo('QUI')" class="ri-btn ri-btn-secondary text-xs cursor-pointer shrink-0">
                <i class="fas fa-play mr-1"></i> Iniciar Simulacro
            </button>
        </div>

        <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition">
            <div class="flex items-center gap-3.5">
                <span class="size-10 rounded-xl bg-purple-100 dark:bg-purple-950/60 text-purple-700 dark:text-purple-300 flex items-center justify-center font-black text-xs shrink-0">ALL</span>
                <div>
                    <h3 class="ri-section-title text-sm">Simulador Mixto General (Todos los Ejes)</h3>
                    <p class="ri-help">Entrenamiento integral aleatorio con reactivos del banco autorizado.</p>
                </div>
            </div>
            <button type="button" onclick="iniciarSimulacroDemo('')" class="ri-btn ri-btn-primary text-xs cursor-pointer shrink-0">
                <i class="fas fa-bolt mr-1"></i> Iniciar Mixto
            </button>
        </div>
    </div>

    <!-- Sala Activa del Simulacro (1 Reactivo por Pantalla) -->
    <div id="salaSimulacroActiva" class="hidden space-y-4">
        <!-- Barra de progreso y cronómetro -->
        <div class="ri-card p-4 sm:p-5 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2 text-xs font-bold">
                <div class="flex items-center gap-2">
                    <span class="size-2 rounded-full bg-teal-500 animate-pulse"></span>
                    <span>Simulacro <span id="simEjeTitulo" class="text-[var(--ri-accent)]">General</span></span>
                    <span class="text-slate-400">·</span>
                    <span>Reactivo <strong id="simNumActual" class="font-mono">1</strong> de <strong id="simTotal" class="font-mono">0</strong></span>
                </div>
                <div class="flex items-center gap-2">
                    <span id="simScorePill" class="px-2.5 py-1 rounded-full bg-emerald-100 dark:bg-emerald-950/70 text-emerald-800 dark:text-emerald-300 font-mono text-[11px] font-black">0 aciertos</span>
                    <button type="button" onclick="salirSimulacroDemo()" class="ri-btn ri-btn-outline text-[11px] px-2.5 py-1 cursor-pointer">
                        <i class="fas fa-arrow-left mr-1"></i> Cambiar Eje
                    </button>
                </div>
            </div>
            <div class="w-full h-2 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                <div id="simBarraProgreso" class="h-full bg-gradient-to-r from-teal-500 to-amber-400 transition-all duration-300" style="width: 0%;"></div>
            </div>
        </div>

        <!-- Tarjeta Única del Reactivo Actual -->
        <div id="simTarjetaReactivo" class="ri-card p-6 sm:p-8 space-y-5 transition-all duration-200">
            <div class="flex items-center justify-between pb-3 border-b border-slate-200 dark:border-slate-700/80 gap-2 flex-wrap">
                <span class="ri-badge ri-badge-accent font-mono" id="simBadgeClave">REA-000</span>
                <span class="text-xs text-slate-500 dark:text-slate-400" id="simAsigEtiqueta">Ciencias Básicas</span>
            </div>

            <div id="simPlanteamiento" class="text-sm sm:text-base font-semibold text-[var(--ri-text)] leading-relaxed space-y-3 mathjax-latex-content"></div>

            <div id="simOpciones" class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1"></div>

            <div id="simRetroalimentacion" class="hidden p-4 rounded-2xl border text-xs leading-relaxed"></div>

            <div class="pt-4 border-t border-slate-200 dark:border-slate-700/80 flex items-center justify-between gap-3 flex-wrap">
                <button type="button" id="simBtnAnterior" onclick="simNavegar(-1)" class="ri-btn ri-btn-outline text-xs cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed">
                    <i class="fas fa-arrow-left mr-1"></i> Anterior
                </button>
                <div class="flex items-center gap-2">
                    <button type="button" onclick="simVerificarActual()" class="ri-btn ri-btn-secondary text-xs cursor-pointer">
                        <i class="fas fa-check-circle mr-1"></i> Verificar Respuesta
                    </button>
                    <button type="button" id="simBtnSiguiente" onclick="simNavegar(1)" class="ri-btn ri-btn-primary text-xs cursor-pointer">
                        <span>Siguiente</span> <i class="fas fa-arrow-right ml-1"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="{{ asset('js/modulos/simulacros.js') }}?v={{ filemtime(public_path('js/modulos/simulacros.js')) }}"></script>
