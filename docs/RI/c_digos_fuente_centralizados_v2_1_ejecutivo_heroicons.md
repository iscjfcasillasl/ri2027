# Códigos Fuente Centralizados — Versión 2.1 (Estilo Ejecutivo + Heroicons)

Copia o actualiza cada uno de los siguientes archivos en tu proyecto Laravel. Esta versión corrige la navegación libre sin controles de wizard y añade soporte nativo para **Heroicons** (20x20 outline/solid) en los títulos de las pestañas.

---

## 1. Estilos Globales (`resources/css/app.css`)

```css
@tailwind base;
@tailwind components;
@tailwind utilities;

[x-cloak] {
  display: none !important;
}

@layer components {
  /* Contenedor principal para variantes Pills y Executive */
  .bs-wizard-card {
    @apply w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-sm p-5 sm:p-6 transition-colors;
  }

  /* =========================================================
     VARIANTE 1: EXECUTIVE (Por defecto — Compacto y Elegante)
     ========================================================= */
  .bs-nav-executive {
    @apply inline-flex flex-wrap items-center p-1 gap-1 rounded-lg bg-slate-100/90 dark:bg-slate-800/90 border border-slate-200/90 dark:border-slate-700/80 mb-5;
  }

  .bs-exec {
    @apply inline-flex items-center gap-2 px-3.5 py-1.5 text-sm font-medium rounded-md border transition-all duration-150 focus:outline-none focus:ring-2 focus:ring-slate-400/30;
  }

  .bs-exec-active {
    @apply bg-white border-slate-200/90 text-slate-900 shadow-sm font-semibold
           dark:bg-slate-900 dark:border-slate-700 dark:text-white;
  }

  .bs-exec-inactive {
    @apply bg-transparent border-slate-200/60 text-slate-600 hover:text-slate-900 hover:bg-white/60 hover:border-slate-300/70 cursor-pointer
           dark:border-slate-700/50 dark:text-slate-400 dark:hover:text-slate-200 dark:hover:bg-slate-800/80 dark:hover:border-slate-600;
  }

  .bs-exec-disabled {
    @apply bg-transparent border-transparent text-slate-400/70 cursor-not-allowed
           dark:text-slate-600;
  }

  /* =========================================================
     VARIANTE 2: NAV-PILLS (Marcos compactos + acento primario)
     ========================================================= */
  .bs-nav-pills {
    @apply flex flex-wrap gap-1.5 border-b border-slate-200 dark:border-slate-800 pb-4 mb-5;
  }

  .bs-pill {
    @apply inline-flex items-center gap-2 px-3.5 py-2 text-sm font-medium rounded-lg border transition-all duration-150 focus:outline-none focus:ring-2 focus:ring-blue-500/30;
  }

  .bs-pill-active {
    @apply bg-blue-600 border-blue-600 text-white shadow-sm font-semibold
           dark:bg-blue-500 dark:border-blue-500;
  }

  .bs-pill-inactive {
    @apply bg-slate-50/70 border-slate-300/90 text-slate-700 hover:bg-blue-50/70 hover:border-blue-300 hover:text-blue-700 cursor-pointer
           dark:bg-slate-800/60 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:border-blue-400 dark:hover:text-blue-300;
  }

  .bs-pill-disabled {
    @apply bg-slate-100/50 border-slate-200/80 text-slate-400 cursor-not-allowed opacity-60
           dark:bg-slate-800/30 dark:border-slate-800 dark:text-slate-600;
  }

  /* =========================================================
     VARIANTE 3: NAV-TABS CLÁSICOS (Carpeta con borde superior)
     ========================================================= */
  .bs-nav-tabs {
    @apply flex flex-wrap gap-0.5 border-b border-slate-300 dark:border-slate-700 mb-0;
  }

  .bs-tab-item {
    @apply -mb-px;
  }

  .bs-tab {
    @apply inline-flex items-center gap-2 py-2 px-4 text-sm font-medium rounded-t-lg border transition-all duration-150 focus:outline-none;
  }

  .bs-tab-active {
    @apply bg-white border-slate-300 border-t-2 border-t-slate-800 border-b-white text-slate-900 font-semibold
           dark:bg-slate-900 dark:border-slate-700 dark:border-t-2 dark:border-t-blue-400 dark:border-b-slate-900 dark:text-white;
  }

  .bs-tab-inactive {
    @apply bg-slate-100/80 border-slate-300/80 text-slate-600 hover:bg-white hover:text-slate-900 cursor-pointer
           dark:bg-slate-800/70 dark:border-slate-700/80 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-200;
  }

  .bs-tab-disabled {
    @apply bg-slate-50 border-slate-200 text-slate-400 cursor-not-allowed opacity-60
           dark:bg-slate-800/30 dark:border-slate-800 dark:text-slate-600;
  }

  .bs-tab-panel-wrapper {
    @apply p-5 sm:p-6 bg-white dark:bg-slate-900 border border-t-0 border-slate-300 dark:border-slate-700 rounded-b-xl shadow-sm transition-colors;
  }
}
```

---

## 2. Lógica Global y Catálogo de Heroicons (`resources/js/components/wizard-tabs.js`)

Acepta tanto cadenas simples (`'Resumen'`) como objetos con Heroicon (`{ label: 'Resumen', icon: 'chart-bar' }` o SVG personalizado `{ label: 'Perfil', svg: '<svg ...>' }`), y garantiza que cuando `wizardMode` es `false` todas las pestañas sean clicables desde el primer instante.

```javascript
// Catálogo base de Heroicons (Outline 24px -> renderizados en 16px w-4 h-4)
const HEROICONS = {
  'user': '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" /></svg>',
  'building': '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" /></svg>',
  'map-pin': '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z" /></svg>',
  'check-circle': '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>',
  'chart-bar': '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z" /></svg>',
  'arrows-right-left': '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21 3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5" /></svg>',
  'shield-check': '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z" /></svg>',
  'cog': '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.325.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 0 1 1.37.49l1.296 2.247a1.125 1.125 0 0 1-.26 1.431l-1.003.827c-.293.241-.438.613-.43.992a7.723 7.723 0 0 1 0 .255c-.008.378.137.75.43.991l1.004.827c.424.35.534.955.26 1.43l-1.298 2.247a1.125 1.125 0 0 1-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.47 6.47 0 0 1-.22.128c-.331.183-.581.495-.644.869l-.213 1.281c-.09.543-.56.94-1.11.94h-2.594c-.55 0-1.019-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 0 1-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 0 1-1.369-.49l-1.297-2.247a1.125 1.125 0 0 1 .26-1.431l1.004-.827c.292-.24.437-.613.43-.991a6.932 6.932 0 0 1 0-.255c.007-.38-.138-.751-.43-.992l-1.004-.827a1.125 1.125 0 0 1-.26-1.43l1.297-2.247a1.125 1.125 0 0 1 1.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.086.22-.128.332-.183.582-.495.644-.869l.214-1.28Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" /></svg>',
  'document-text': '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" /></svg>',
  'credit-card': '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Z" /></svg>'
};

document.addEventListener('alpine:init', () => {
  Alpine.data('wizardTabs', ({
    steps = [],
    variant = 'executive',
    wizardMode = true,
    validate = false,
    initialStep = 1
  } = {}) => ({
    step: initialStep,
    maxStep: wizardMode ? initialStep : steps.length,
    steps,
    variant,
    wizardMode,
    validate,

    init() {
      this.$watch('wizardMode', (isWizard) => {
        if (!isWizard) {
          this.maxStep = this.steps.length;
        } else if (this.maxStep > this.step) {
          this.maxStep = this.step;
        }
      });
    },

    get totalSteps() {
      return this.steps.length;
    },

    getStepLabel(item) {
      return typeof item === 'string' ? item : (item.label || '');
    },

    getStepIcon(item) {
      if (typeof item === 'string') return '';
      if (item.svg) return item.svg;
      if (item.icon && HEROICONS[item.icon]) return HEROICONS[item.icon];
      return '';
    },

    canVisit(n) {
      if (!this.wizardMode) return true;
      return n <= this.maxStep;
    },

    isCompleted(n) {
      return this.wizardMode && n < this.maxStep && n !== this.step;
    },

    goTo(n) {
      if (this.canVisit(n)) {
        this.step = n;
      }
    },

    navListClass() {
      if (this.variant === 'tabs') return 'bs-nav-tabs';
      if (this.variant === 'pills') return 'bs-nav-pills';
      return 'bs-nav-executive';
    },

    buttonClass(n) {
      const prefixMap = {
        tabs: 'bs-tab',
        pills: 'bs-pill',
        executive: 'bs-exec'
      };
      const prefix = prefixMap[this.variant] || 'bs-exec';

      if (this.step === n) return `${prefix} ${prefix}-active`;
      if (this.canVisit(n)) return `${prefix} ${prefix}-inactive`;
      return `${prefix} ${prefix}-disabled`;
    },

    next() {
      if (this.validate) {
        const panel = this.$el.querySelector(`[data-step='${this.step}']`);
        const inputs = panel ? panel.querySelectorAll('input, select, textarea') : [];
        const isValid = [...inputs].every((input) => input.reportValidity());
        if (!isValid) return;
      }

      if (this.step < this.totalSteps) {
        this.step++;
        if (this.step > this.maxStep) {
          this.maxStep = this.step;
        }
      }
    },

    prev() {
      if (this.step > 1) {
        this.step--;
      }
    }
  }));
});
```

---

## 3. Componente Contenedor (`resources/views/components/wizard-tabs.blade.php`)

Renderiza el Heroicon automáticamente (ya sea por nombre del catálogo o SVG personalizado) y garantiza el cambio fluido en modo libre (`:wizard="false"`).

```blade
@props([
    'steps' => [],
    'variant' => 'executive', // 'executive' (defecto), 'pills' o 'tabs'
    'wizard' => true,
    'validate' => false,
    'showControls' => true,
    'submitLabel' => 'Finalizar',
    'initialStep' => 1,
])

<div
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
    <ul :class="navListClass()" role="tablist">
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
    <div :class="variant === 'tabs' ? 'bs-tab-panel-wrapper' : 'min-h-[120px]'">
        {{ $slot }}

        <!-- Controles inferiores del Wizard -->
        @if ($showControls)
            <div class="flex justify-between items-center pt-4 mt-6 border-t border-slate-200 dark:border-slate-800">
                <button
                    type="button"
                    @click="prev()"
                    :disabled="step === 1"
                    class="px-4 py-2 text-sm font-medium text-slate-700 bg-white border border-slate-300 rounded-lg hover:bg-slate-50 disabled:opacity-40 disabled:cursor-not-allowed transition-colors dark:bg-slate-800 dark:text-slate-200 dark:border-slate-700 dark:hover:bg-slate-700"
                >
                    Anterior
                </button>

                <span class="text-xs font-medium text-slate-400 dark:text-slate-500">
                    Paso <span x-text="step"></span> de <span x-text="totalSteps"></span>
                </span>

                <button
                    type="button"
                    x-show="step < totalSteps"
                    @click="next()"
                    class="px-4 py-2 text-sm font-medium text-white bg-slate-900 rounded-lg hover:bg-slate-800 shadow-sm transition-colors dark:bg-blue-600 dark:hover:bg-blue-500"
                >
                    Siguiente
                </button>

                <button
                    type="submit"
                    x-show="step === totalSteps"
                    x-cloak
                    class="px-4 py-2 text-sm font-medium text-white bg-emerald-600 rounded-lg hover:bg-emerald-700 shadow-sm transition-colors dark:bg-emerald-500 dark:hover:bg-emerald-600"
                >
                    {{ $submitLabel }}
                </button>
            </div>
        @endif
    </div>
</div>
```

---

## 4. Subcomponente de Panel (`resources/views/components/wizard-step.blade.php`)

```blade
@props(['number'])

<div
    data-step="{{ $number }}"
    x-show="step === {{ (int) $number }}"
    x-cloak
    x-transition:enter="transition ease-out duration-200"
    x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100"
    role="tabpanel"
    {{ $attributes }}
>
    {{ $slot }}
</div>
```