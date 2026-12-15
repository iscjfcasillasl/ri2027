@props([
    'steps' => [],
    'variant' => 'executive', // 'executive' (defecto), 'pills' o 'tabs'
    'wizard' => true,
    'validate' => false,
    'showControls' => true,
    'submitLabel' => 'Finalizar',
    'initialStep' => 1,
])

@php
    $wizardConfig = [
        'steps' => $steps,
        'variant' => $variant,
        'wizardMode' => (bool) $wizard,
        'validate' => (bool) $validate,
        'initialStep' => (int) $initialStep,
    ];
@endphp

<div
    data-bs-wizard-root="1"
    data-bs-wizard-config='@json($wizardConfig)'
    x-data="wizardTabs({
        steps: @js($steps),
        variant: @js($variant),
        wizardMode: @js((bool) $wizard),
        validate: @js((bool) $validate),
        initialStep: @js((int) $initialStep)
    })"
    {{ $attributes->merge(['class' => $variant === 'tabs' ? 'w-full' : 'bs-wizard-card']) }}
>
    <!-- Barra de Pestañas -->
    <ul data-bs-wizard-nav="1" :class="navListClass()" class="{{ $variant === 'tabs' ? 'bs-nav-tabs' : ($variant === 'pills' ? 'bs-nav-pills' : 'bs-nav-executive') }}" role="tablist">
        <template x-for="(item, index) in steps" :key="index">
            <li :class="variant === 'tabs' ? 'bs-tab-item' : ''">
                <button
                    type="button"
                    role="tab"
                    @click="goTo(index + 1)"
                    :disabled="!canVisit(index + 1)"
                    :aria-selected="step === index + 1"
                    :class="buttonClass(index + 1)"
                >
                    <!-- Checkmark automático en pasos completados (solo modo wizard) -->
                    <span
                        x-show="isCompleted(index + 1)"
                        x-cloak
                        class="inline-flex items-center justify-center w-4 h-4 text-[10px] font-bold rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-900/60 dark:text-emerald-300"
                    >
                        ✓
                    </span>

                    <!-- Heroicon del título (si se definió y el paso no está marcado como completado) -->
                    <span
                        x-show="!isCompleted(index + 1) && getStepIcon(item)"
                        x-html="getStepIcon(item)"
                        class="inline-flex items-center"
                    ></span>

                    <span x-text="getStepLabel(item)"></span>
                </button>
            </li>
        </template>
    </ul>

    <!-- Contenedor de Paneles -->
    <div :class="variant === 'tabs' ? 'bs-tab-panel-wrapper' : 'min-h-[120px]'" class="{{ $variant === 'tabs' ? 'bs-tab-panel-wrapper' : 'min-h-[120px]' }}">
        {{ $slot }}

        <!-- Controles inferiores del Wizard -->
        @if ($showControls)
            <div class="flex justify-between items-center pt-4 mt-6 border-t border-slate-200 dark:border-slate-800">
                <button
                    type="button"
                    data-bs-wizard-prev="1"
                    @click="prev()"
                    :disabled="step === 1"
                    class="px-4 py-2 text-sm font-medium text-slate-700 bg-white border border-slate-300 rounded-lg hover:bg-slate-50 disabled:opacity-40 disabled:cursor-not-allowed transition-colors cursor-pointer dark:bg-slate-800 dark:text-slate-200 dark:border-slate-700 dark:hover:bg-slate-700"
                >
                    Anterior
                </button>

                <span class="text-xs font-medium text-slate-400 dark:text-slate-500">
                    Paso <span data-bs-wizard-step-num="1" x-text="step">{{ (int) $initialStep }}</span> de <span data-bs-wizard-step-total="1" x-text="totalSteps">{{ count($steps) }}</span>
                </span>

                <button
                    type="button"
                    data-bs-wizard-next="1"
                    x-show="step < totalSteps"
                    @click="next()"
                    class="px-4 py-2 text-sm font-medium text-white bg-slate-900 rounded-lg hover:bg-slate-800 shadow-sm transition-colors cursor-pointer dark:bg-blue-600 dark:hover:bg-blue-500"
                >
                    Siguiente
                </button>

                <button
                    type="submit"
                    data-bs-wizard-submit="1"
                    x-show="step === totalSteps"
                    x-cloak
                    class="px-4 py-2 text-sm font-medium text-white bg-emerald-600 rounded-lg hover:bg-emerald-700 shadow-sm transition-colors cursor-pointer dark:bg-emerald-500 dark:hover:bg-emerald-600"
                >
                    {{ $submitLabel }}
                </button>
            </div>
        @endif
    </div>
</div>
