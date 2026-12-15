<div class="min-h-screen bg-[var(--ri-marino-950)] text-[var(--ri-cielo-100)] py-10 px-4 sm:px-6 lg:px-8 font-sans">
    <div class="max-w-4xl mx-auto">

        <!-- Encabezado Institucional -->
        <div class="text-center mb-8">
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[var(--ri-marino-900)] border border-[var(--ri-marino-700)] text-[var(--ri-cielo-200)] text-xs font-semibold tracking-wider uppercase mb-3">
                <span class="size-2 rounded-full bg-[var(--ri-gold)] animate-pulse"></span>
                TecNM Campus Norte de Nayarit • Evaluación Psicométrica
            </div>
            <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight text-white">
                Diagnóstico Vocacional y Razonamiento <span class="text-[var(--ri-gold)]">Reto Iguana</span>
            </h1>
            <p class="mt-2 text-sm sm:text-base text-[var(--ri-cielo-300)] max-w-2xl mx-auto">
                Aspirante: <span class="text-white font-medium">{{ $inscripcion->alumno?->persona?->nombre_completo }}</span> •
                Folio: <span class="text-[var(--ri-gold)] font-mono font-bold">{{ $folio_inscripcion }}</span>
            </p>
        </div>

        <!-- Indicador de Fases del Proceso -->
        <div class="flex items-center justify-center gap-2 sm:gap-4 mb-8 text-xs font-semibold uppercase tracking-wider">
            <div class="flex items-center gap-2 px-3 py-1.5 rounded-full {{ $paso_actual === 'VOCACIONAL' ? 'bg-[var(--ri-accent)] text-white font-bold shadow-lg' : 'bg-[var(--ri-marino-900)] text-[var(--ri-cielo-300)]' }}">
                <span>1</span> Preferencias Vocacionales
            </div>
            <span class="text-[var(--ri-marino-500)]">→</span>
            <div class="flex items-center gap-2 px-3 py-1.5 rounded-full {{ in_array($paso_actual, ['INVITACION_IQ', 'IQ_TEST']) ? 'bg-[var(--ri-gold)] text-[var(--ri-marino-950)] font-bold shadow-lg' : 'bg-[var(--ri-marino-900)] text-[var(--ri-cielo-300)]' }}">
                <span>2</span> Razonamiento Lógico (Opcional)
            </div>
            <span class="text-[var(--ri-marino-500)]">→</span>
            <div class="flex items-center gap-2 px-3 py-1.5 rounded-full {{ $paso_actual === 'RESULTADOS' ? 'bg-[var(--ri-accent)] text-white font-bold shadow-lg' : 'bg-[var(--ri-marino-900)] text-[var(--ri-cielo-300)]' }}">
                <span>3</span> Diagnóstico Integral
            </div>
        </div>

        <!-- PASO 1: INVENTARIO VOCACIONAL RIASEC -->
        @if($paso_actual === 'VOCACIONAL')
            <div class="bg-[var(--ri-marino-900)] border border-[var(--ri-marino-700)] rounded-3xl p-6 sm:p-8 shadow-2xl space-y-6">
                <div class="border-b border-[var(--ri-marino-700)] pb-4">
                    <h2 class="text-xl font-bold text-white flex items-center gap-2">
                        <svg class="size-6 text-[var(--ri-gold)]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                        Inventario de Preferencias Vocacionales
                    </h2>
                    <p class="text-xs sm:text-sm text-[var(--ri-cielo-300)] mt-1">
                        Responde con sinceridad según lo que prefieres y disfrutas hacer. Este ejercicio es totalmente imparcial y no tiene respuestas correctas ni incorrectas.
                    </p>
                </div>

                @php
                    $totalVoc = $reactivosVocacionales->count();
                    $idxVoc = max(0, min($indice_vocacional, max(0, $totalVoc - 1)));
                    $reactivo = $reactivosVocacionales->values()->get($idxVoc);
                    $respondidasVoc = count($respuestas_vocacionales);
                    $progresoVoc = $totalVoc > 0 ? round(($respondidasVoc / $totalVoc) * 100) : 0;
                @endphp

                <!-- Indicador de Avance 1 Reactivo por Pantalla -->
                <div class="space-y-2">
                    <div class="flex items-center justify-between text-xs text-[var(--ri-cielo-300)] font-semibold">
                        <span>Afirmación {{ $totalVoc > 0 ? ($idxVoc + 1) : 0 }} de {{ $totalVoc }} · 1 Reactivo / Pantalla</span>
                        <span>{{ $respondidasVoc }} / {{ $totalVoc }} respondidas ({{ $progresoVoc }}%)</span>
                    </div>
                    <div class="w-full h-2 rounded-full bg-[var(--ri-marino-950)] overflow-hidden border border-[var(--ri-marino-700)]">
                        <div class="h-full bg-[var(--ri-accent)] transition-all duration-300" style="width: {{ $progresoVoc }}%"></div>
                    </div>
                </div>

                @if($reactivo)
                    <div wire:key="voc-item-{{ $reactivo->clave_reactivo_psi }}" class="bg-[var(--ri-marino-950)] border border-[var(--ri-marino-700)] rounded-2xl p-6 transition-all">
                        <div class="flex items-start gap-3">
                            <span class="shrink-0 size-8 rounded-full bg-[var(--ri-marino-800)] text-[var(--ri-gold)] font-bold text-xs flex items-center justify-center">
                                {{ $idxVoc + 1 }}
                            </span>
                            <div class="flex-1 space-y-4">
                                @if(!empty($reactivo->planteamiento))
                                    <p class="text-base sm:text-lg text-white font-medium leading-relaxed">
                                        {{ $reactivo->planteamiento }}
                                    </p>
                                @endif

                                @if(!empty($reactivo->ruta_imagen))
                                    <div class="rounded-xl overflow-hidden border border-[var(--ri-marino-700)] bg-[var(--ri-marino-900)] p-2 inline-block">
                                        <img src="{{ str_starts_with($reactivo->ruta_imagen, 'http') ? $reactivo->ruta_imagen : asset(ltrim($reactivo->ruta_imagen, '/')) }}"
                                             alt="Ilustración del reactivo vocacional"
                                             class="max-h-72 w-auto rounded-lg object-contain mx-auto">
                                    </div>
                                @endif

                                <!-- Opciones de Escala Likert 1 a 4 (soporte texto + imagen) -->
                                <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                                    @foreach($reactivo->opciones as $opcion)
                                        @php
                                            $seleccionada = ($respuestas_vocacionales[$reactivo->clave_reactivo_psi] ?? null) === $opcion->letra_opcion;
                                        @endphp
                                        <button
                                            type="button"
                                            wire:click="seleccionarRespuestaVocacional('{{ $reactivo->clave_reactivo_psi }}', '{{ $opcion->letra_opcion }}')"
                                            class="px-3 py-3 rounded-xl text-xs sm:text-sm font-semibold text-center transition cursor-pointer border flex flex-col items-center justify-center gap-2 {{ $seleccionada ? 'bg-[var(--ri-accent)] text-white border-[var(--ri-accent-hover)] font-bold shadow-md' : 'bg-[var(--ri-marino-900)] text-[var(--ri-cielo-200)] border-[var(--ri-marino-700)] hover:bg-[var(--ri-marino-800)]' }}"
                                        >
                                            @if(!empty($opcion->ruta_imagen))
                                                <img src="{{ str_starts_with($opcion->ruta_imagen, 'http') ? $opcion->ruta_imagen : asset(ltrim($opcion->ruta_imagen, '/')) }}"
                                                     alt="Opción {{ $opcion->letra_opcion }}"
                                                     class="max-h-24 w-auto rounded-md object-contain">
                                            @endif
                                            @if(!empty($opcion->texto_opcion))
                                                <span>{{ $opcion->texto_opcion }}</span>
                                            @endif
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Navegación rápida por reactivo -->
                    @if($totalVoc > 1)
                        <div class="flex flex-wrap gap-1.5 justify-center pt-1">
                            @foreach($reactivosVocacionales as $nIdx => $rDot)
                                @php
                                    $contestada = isset($respuestas_vocacionales[$rDot->clave_reactivo_psi]);
                                    $actual = $nIdx === $idxVoc;
                                @endphp
                                <button type="button"
                                        wire:click="irVocacionalIndice({{ $nIdx }})"
                                        class="size-7 rounded-lg text-[11px] font-bold cursor-pointer border transition {{ $actual ? 'bg-[var(--ri-gold)] text-[var(--ri-marino-950)] border-[var(--ri-gold)]' : ($contestada ? 'bg-[var(--ri-accent)] text-white border-[var(--ri-accent-hover)]' : 'bg-[var(--ri-marino-950)] text-[var(--ri-cielo-300)] border-[var(--ri-marino-700)] hover:bg-[var(--ri-marino-800)]') }}">
                                    {{ $nIdx + 1 }}
                                </button>
                            @endforeach
                        </div>
                    @endif
                @endif

                <div class="pt-6 border-t border-[var(--ri-marino-700)] flex items-center justify-between gap-3 flex-wrap">
                    <div class="flex items-center gap-2">
                        <button type="button"
                                wire:click="anteriorVocacional"
                                @disabled($idxVoc <= 0)
                                class="px-4 py-2 rounded-xl text-xs font-bold border border-[var(--ri-marino-600)] text-[var(--ri-cielo-200)] hover:bg-[var(--ri-marino-800)] disabled:opacity-40 cursor-pointer">
                            ← Anterior
                        </button>
                        <button type="button"
                                wire:click="siguienteVocacional"
                                @disabled($idxVoc >= ($totalVoc - 1))
                                class="px-4 py-2 rounded-xl text-xs font-bold border border-[var(--ri-marino-600)] text-[var(--ri-cielo-200)] hover:bg-[var(--ri-marino-800)] disabled:opacity-40 cursor-pointer">
                            Siguiente →
                        </button>
                    </div>
                    <button
                        type="button"
                        wire:click="guardarVocacional"
                        class="ri-btn ri-btn-primary"
                    >
                        Completar Inventario Vocacional
                        <svg class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path>
                        </svg>
                    </button>
                </div>
            </div>
        @endif

        <!-- PASO 2: INVITACIÓN AL TEST DE IQ (ESTRICTAMENTE OPCIONAL) -->
        @if($paso_actual === 'INVITACION_IQ')
            <div class="bg-[var(--ri-marino-900)] border-2 border-[var(--ri-gold)] rounded-3xl p-8 shadow-2xl text-center space-y-6">
                <div class="size-20 bg-[var(--ri-marino-800)] text-[var(--ri-gold)] rounded-3xl flex items-center justify-center mx-auto border border-[var(--ri-oro-700)]">
                    <svg class="size-10" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"></path>
                    </svg>
                </div>

                <div class="max-w-xl mx-auto">
                    <span class="ri-badge ri-badge-gold mb-2">
                        Evaluación Complementaria Opcional
                    </span>
                    <h2 class="text-2xl sm:text-3xl font-extrabold text-white">¿Deseas realizar la Evaluación de Razonamiento Lógico?</h2>
                    <p class="mt-3 text-sm text-[var(--ri-cielo-200)] leading-relaxed">
                        Esta prueba evalúa tu capacidad de deducción lógica, secuencias numéricas y matrices abstractas (6 preguntas).
                        <strong class="text-[var(--ri-gold)] block mt-1">Es 100% opcional y no afecta tu inscripción ni asignación en la Olimpiada Reto Iguana.</strong>
                    </p>
                </div>

                <div class="flex flex-col sm:flex-row items-center justify-center gap-4 pt-4">
                    <button
                        type="button"
                        wire:click="aceptarTestIQ"
                        class="ri-btn ri-btn-gold w-full sm:w-auto"
                    >
                        <span>Sí, realizar la prueba de lógica (5 min)</span>
                        <svg class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"></path>
                        </svg>
                    </button>

                    <button
                        type="button"
                        wire:click="omitirTestIQ"
                        class="ri-btn w-full sm:w-auto border border-[var(--ri-marino-500)] text-[var(--ri-cielo-200)] hover:bg-[var(--ri-marino-800)]"
                    >
                        Omitir y Ver Diagnóstico Vocacional
                    </button>
                </div>
            </div>
        @endif

        <!-- PASO 2.B: TEST DE IQ LÓGICO ABSTRACTO -->
        @if($paso_actual === 'IQ_TEST')
            <div class="bg-[var(--ri-marino-900)] border border-[var(--ri-marino-700)] rounded-3xl p-6 sm:p-8 shadow-2xl space-y-6">
                <div class="border-b border-[var(--ri-marino-700)] pb-4 flex items-center justify-between gap-2 flex-wrap">
                    <div>
                        <h2 class="text-xl font-bold text-white flex items-center gap-2">
                            <span class="size-3 rounded-full bg-[var(--ri-gold)]"></span>
                            Test de Razonamiento Lógico-Abstracto
                        </h2>
                        <p class="text-xs text-[var(--ri-cielo-300)] mt-1">Selecciona la respuesta lógica que completa cada patrón o analogía.</p>
                    </div>
                    <button
                        type="button"
                        wire:click="omitirTestIQ"
                        class="text-xs text-[var(--ri-cielo-300)] hover:text-[var(--ri-gold)] underline cursor-pointer"
                    >
                        Cancelar y omitir
                    </button>
                </div>

                @php
                    $totalIq = $reactivosIQ->count();
                    $idxIq = max(0, min($indice_iq, max(0, $totalIq - 1)));
                    $reactivo = $reactivosIQ->values()->get($idxIq);
                    $respondidasIq = count($respuestas_iq);
                    $progresoIq = $totalIq > 0 ? round(($respondidasIq / $totalIq) * 100) : 0;
                @endphp

                <!-- Indicador de Avance 1 Reactivo por Pantalla -->
                <div class="space-y-2">
                    <div class="flex items-center justify-between text-xs text-[var(--ri-cielo-300)] font-semibold">
                        <span>Reactivo {{ $totalIq > 0 ? ($idxIq + 1) : 0 }} de {{ $totalIq }} · 1 Reactivo / Pantalla</span>
                        <span>{{ $respondidasIq }} / {{ $totalIq }} respondidas ({{ $progresoIq }}%)</span>
                    </div>
                    <div class="w-full h-2 rounded-full bg-[var(--ri-marino-950)] overflow-hidden border border-[var(--ri-marino-700)]">
                        <div class="h-full bg-[var(--ri-gold)] transition-all duration-300" style="width: {{ $progresoIq }}%"></div>
                    </div>
                </div>

                @if($reactivo)
                    <div wire:key="iq-item-{{ $reactivo->clave_reactivo_psi }}" class="bg-[var(--ri-marino-950)] border border-[var(--ri-marino-700)] rounded-2xl p-6 transition-all">
                        <div class="flex items-start gap-3">
                            <span class="shrink-0 size-8 rounded-full bg-[var(--ri-marino-800)] text-[var(--ri-gold)] font-bold text-xs flex items-center justify-center">
                                {{ $idxIq + 1 }}
                            </span>
                            <div class="flex-1 space-y-4">
                                @if(!empty($reactivo->planteamiento))
                                    <p class="text-base sm:text-lg text-white font-medium leading-relaxed">
                                        {{ $reactivo->planteamiento }}
                                    </p>
                                @endif

                                @if(!empty($reactivo->ruta_imagen))
                                    <div class="rounded-xl overflow-hidden border border-[var(--ri-marino-700)] bg-[var(--ri-marino-900)] p-2 inline-block">
                                        <img src="{{ str_starts_with($reactivo->ruta_imagen, 'http') ? $reactivo->ruta_imagen : asset(ltrim($reactivo->ruta_imagen, '/')) }}"
                                             alt="Estímulo visual de razonamiento"
                                             class="max-h-72 w-auto rounded-lg object-contain mx-auto">
                                    </div>
                                @endif

                                <!-- Opciones A, B, C, D (soporte texto + imagen) -->
                                <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    @foreach($reactivo->opciones as $opcion)
                                        @php
                                            $seleccionada = ($respuestas_iq[$reactivo->clave_reactivo_psi] ?? null) === $opcion->letra_opcion;
                                        @endphp
                                        <button
                                            type="button"
                                            wire:click="seleccionarRespuestaIQ('{{ $reactivo->clave_reactivo_psi }}', '{{ $opcion->letra_opcion }}')"
                                            class="flex items-center gap-3 p-3.5 rounded-xl text-xs sm:text-sm text-left transition cursor-pointer border {{ $seleccionada ? 'bg-[var(--ri-marino-800)] text-white border-[var(--ri-gold)] font-bold' : 'bg-[var(--ri-marino-900)] text-[var(--ri-cielo-200)] border-[var(--ri-marino-700)] hover:bg-[var(--ri-marino-800)]' }}"
                                        >
                                            <span class="size-7 shrink-0 rounded-lg flex items-center justify-center font-bold text-xs {{ $seleccionada ? 'bg-[var(--ri-gold)] text-[var(--ri-marino-950)]' : 'bg-[var(--ri-marino-800)] text-[var(--ri-cielo-200)]' }}">
                                                {{ $opcion->letra_opcion }}
                                            </span>
                                            <div class="flex-1 space-y-2">
                                                @if(!empty($opcion->ruta_imagen))
                                                    <img src="{{ str_starts_with($opcion->ruta_imagen, 'http') ? $opcion->ruta_imagen : asset(ltrim($opcion->ruta_imagen, '/')) }}"
                                                         alt="Opción {{ $opcion->letra_opcion }}"
                                                         class="max-h-28 w-auto rounded-md object-contain">
                                                @endif
                                                @if(!empty($opcion->texto_opcion))
                                                    <span class="block">{{ $opcion->texto_opcion }}</span>
                                                @endif
                                            </div>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>

                    @if($totalIq > 1)
                        <div class="flex flex-wrap gap-1.5 justify-center pt-1">
                            @foreach($reactivosIQ as $nIdx => $rDot)
                                @php
                                    $contestada = isset($respuestas_iq[$rDot->clave_reactivo_psi]);
                                    $actual = $nIdx === $idxIq;
                                @endphp
                                <button type="button"
                                        wire:click="irIqIndice({{ $nIdx }})"
                                        class="size-7 rounded-lg text-[11px] font-bold cursor-pointer border transition {{ $actual ? 'bg-[var(--ri-gold)] text-[var(--ri-marino-950)] border-[var(--ri-gold)]' : ($contestada ? 'bg-[var(--ri-accent)] text-white border-[var(--ri-accent-hover)]' : 'bg-[var(--ri-marino-950)] text-[var(--ri-cielo-300)] border-[var(--ri-marino-700)] hover:bg-[var(--ri-marino-800)]') }}">
                                    {{ $nIdx + 1 }}
                                </button>
                            @endforeach
                        </div>
                    @endif
                @endif

                <div class="pt-6 border-t border-[var(--ri-marino-700)] flex items-center justify-between gap-3 flex-wrap">
                    <div class="flex items-center gap-2">
                        <button type="button"
                                wire:click="anteriorIQ"
                                @disabled($idxIq <= 0)
                                class="px-4 py-2 rounded-xl text-xs font-bold border border-[var(--ri-marino-600)] text-[var(--ri-cielo-200)] hover:bg-[var(--ri-marino-800)] disabled:opacity-40 cursor-pointer">
                            ← Anterior
                        </button>
                        <button type="button"
                                wire:click="siguienteIQ"
                                @disabled($idxIq >= ($totalIq - 1))
                                class="px-4 py-2 rounded-xl text-xs font-bold border border-[var(--ri-marino-600)] text-[var(--ri-cielo-200)] hover:bg-[var(--ri-marino-800)] disabled:opacity-40 cursor-pointer">
                            Siguiente →
                        </button>
                    </div>
                    <button
                        type="button"
                        wire:click="guardarIQ"
                        class="ri-btn ri-btn-gold"
                    >
                        Finalizar y Obtener Resultados
                    </button>
                </div>
            </div>
        @endif

        <!-- PASO 3: DIAGNÓSTICO INTEGRAL Y PERFIL VOCACIONAL -->
        @if($paso_actual === 'RESULTADOS')
            <div class="bg-[var(--ri-marino-900)] border-2 border-[var(--ri-accent)] rounded-3xl p-8 shadow-2xl space-y-8 animate-fade-in">

                <div class="text-center">
                    <div class="size-16 bg-[var(--ri-marino-800)] text-[var(--ri-gold)] rounded-full flex items-center justify-center mx-auto mb-4 border border-[var(--ri-oro-700)]">
                        <svg class="size-8" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"></path>
                        </svg>
                    </div>
                    <span class="text-xs uppercase tracking-widest text-[var(--ri-gold)] font-bold">Diagnóstico Oficial Estandarizado</span>
                    <h2 class="text-2xl sm:text-3xl font-extrabold text-white mt-1">Expediente Psicométrico del Aspirante</h2>
                    <p class="text-xs text-[var(--ri-cielo-300)] mt-1">Folio de Inscripción: <strong class="text-[var(--ri-gold)] font-mono">{{ $folio_inscripcion }}</strong></p>
                </div>

                <!-- Perfil de Preferencias Vocacionales Neutral -->
                <div class="bg-[var(--ri-marino-950)] border border-[var(--ri-marino-700)] rounded-2xl p-6">
                    <div class="flex items-center gap-3 mb-3 flex-wrap">
                        <span class="ri-badge ri-badge-accent">
                            Orientación Vocacional Neutral
                        </span>
                        <span class="text-xs text-[var(--ri-cielo-300)]">Exploración Imparcial de Intereses</span>
                    </div>

                    <h3 class="text-xl font-black text-white">
                        {{ $perfil_vocacional }}
                    </h3>

                    <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs sm:text-sm">
                        <div class="bg-[var(--ri-marino-900)] p-4 rounded-xl border border-[var(--ri-marino-700)]">
                            <span class="text-[var(--ri-cielo-300)] block font-semibold mb-1">Área Primaria de Afinidad:</span>
                            <span class="text-[var(--ri-gold)] font-bold text-base">{{ $area_primaria_nombre ?? 'Identificada' }}</span>
                        </div>
                        <div class="bg-[var(--ri-marino-900)] p-4 rounded-xl border border-[var(--ri-marino-700)]">
                            <span class="text-[var(--ri-cielo-300)] block font-semibold mb-1">Área Secundaria de Afinidad:</span>
                            <span class="text-[var(--ri-cielo-100)] font-bold text-base">{{ $area_secundaria_nombre ?? 'Equilibrada' }}</span>
                        </div>
                    </div>

                    <p class="mt-4 text-xs text-[var(--ri-cielo-300)] italic">
                        * Este diagnóstico refleja tus intereses personales y habilidades generales sin predisposición a opciones institucionales específicas.
                    </p>
                </div>

                <!-- Resultado Test de IQ (Opcional) -->
                <div class="bg-[var(--ri-marino-950)] border border-[var(--ri-marino-700)] rounded-2xl p-6">
                    <div class="flex items-center gap-3 mb-3 flex-wrap">
                        <span class="ri-badge ri-badge-gold">
                            Razonamiento Lógico e Inteligencia
                        </span>
                        <span class="text-xs text-[var(--ri-cielo-300)]">Medición Psicométrica No Verbal</span>
                    </div>

                    <h3 class="text-xl font-black text-white">
                        {{ $clasificacion_iq ?? 'No realizada' }}
                    </h3>

                    @if($ci_percentil !== null)
                        <div class="mt-4 flex items-center gap-4">
                            <div class="flex-1 bg-[var(--ri-marino-900)] rounded-full h-3 border border-[var(--ri-marino-700)] overflow-hidden">
                                <div class="bg-[var(--ri-gold)] h-full rounded-full" style="width: {{ $ci_percentil }}%"></div>
                            </div>
                            <span class="text-xs font-mono font-bold text-[var(--ri-gold)]">{{ $ci_percentil }}% Percentil</span>
                        </div>
                    @endif
                </div>

                <div class="text-center pt-4">
                    <a
                        href="{{ url('/dashboard/admin') }}"
                        class="ri-btn ri-btn-primary"
                    >
                        Finalizar y Volver al Panel
                    </a>
                </div>

            </div>
        @endif

    </div>
</div>
