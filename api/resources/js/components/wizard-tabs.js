/**
 * Controlador Global Wizard & Tabs — Versión 2.1 (Estilo Ejecutivo + Heroicons)
 * Reto Iguana ITNN (PLA-145)
 *
 * Compatible con:
 *  1) Alpine.js (`x-data="wizardTabs(...)"` en páginas Livewire/Blade)
 *  2) Hidratación nativa sin dependencias en módulos SPA inyectados dinámicamente
 *     dentro de `#moduleViewContainer` (`window.RetoIguana.WizardTabs.init(root)`).
 */

// Catálogo base v2.1 + Heroicons institucionales Reto Iguana (Outline 24px -> 16px w-4 h-4)
export const HEROICONS = {
  'user': '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" /></svg>',
  'building': '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" /></svg>',
  'map-pin': '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z" /></svg>',
  'check-circle': '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>',
  'chart-bar': '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z" /></svg>',
  'arrows-right-left': '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21 3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5" /></svg>',
  'shield-check': '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z" /></svg>',
  'cog': '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.325.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 0 1 1.37.49l1.296 2.247a1.125 1.125 0 0 1-.26 1.431l-1.003.827c-.293.241-.438.613-.43.992a7.723 7.723 0 0 1 0 .255c-.008.378.137.75.43.991l1.004.827c.424.35.534.955.26 1.43l-1.298 2.247a1.125 1.125 0 0 1-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.47 6.47 0 0 1-.22.128c-.331.183-.581.495-.644.869l-.213 1.281c-.09.543-.56.94-1.11.94h-2.594c-.55 0-1.019-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 0 1-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 0 1-1.369-.49l-1.297-2.247a1.125 1.125 0 0 1 .26-1.431l1.004-.827c.292-.24.437-.613.43-.991a6.932 6.932 0 0 1 0-.255c.007-.38-.138-.751-.43-.992l-1.004-.827a1.125 1.125 0 0 1-.26-1.43l1.297-2.247a1.125 1.125 0 0 1 1.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.086.22-.128.332-.183.582-.495.644-.869l.214-1.28Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" /></svg>',
  'document-text': '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" /></svg>',
  'credit-card': '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Z" /></svg>',
  'users': '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" /></svg>',
  'calendar': '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" /></svg>',
  'clock': '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>',
  'academic-cap': '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4.26 10.147a60.438 60.438 0 0 0-.491 6.347A48.62 48.62 0 0 1 12 20.904a48.62 48.62 0 0 1 8.232-4.41 60.46 60.46 0 0 0-.491-6.347m-15.482 0a50.636 50.636 0 0 0-2.658-.813A59.906 59.906 0 0 1 12 3.493a59.903 59.903 0 0 1 10.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.717 50.717 0 0 1 12 13.489a50.702 50.702 0 0 1 7.74-3.342M6.75 15a.75.75 0 1 0 0-1.5.75.75 0 0 0 0 1.5Zm0 0v-3.675A55.378 55.378 0 0 1 12 8.443m-7.007 11.55A5.981 5.981 0 0 0 6.75 15.75v-1.5" /></svg>',
  'sparkles': '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09ZM18.259 8.715 18 9.75l-.259-1.035a3.375 3.375 0 0 0-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 0 0 2.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 0 0 2.456 2.456L21.75 6l-1.035.259a3.375 3.375 0 0 0-2.456 2.456Z" /></svg>',
  'adjustments-horizontal': '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 1 1-3 0m3 0a1.5 1.5 0 1 0-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m-9.75 0h9.75" /></svg>',
  'exclamation-triangle': '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" /></svg>',
  'key': '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25a3 3 0 0 1 3 3m3 0a6 6 0 0 1-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1 1 21.75 8.25Z" /></svg>',
  'trophy': '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 18.75h-9m9 0a3 3 0 0 1 3 3h-15a3 3 0 0 1 3-3m9 0v-3.375c0-.621-.503-1.125-1.125-1.125h-.871M7.5 18.75v-3.375c0-.621.504-1.125 1.125-1.125h.872m5.007 0H9.497m5.007 0a7.454 7.454 0 0 1-.982-3.172M9.497 14.25a7.454 7.454 0 0 0 .981-3.172" /></svg>'
};

export function createWizardTabsConfig({
  steps = [],
  variant = 'executive',
  wizardMode = true,
  validate = false,
  initialStep = 1
} = {}) {
  return {
    step: initialStep,
    maxStep: wizardMode ? initialStep : steps.length,
    steps,
    variant,
    wizardMode,
    validate,

    init() {
      if (typeof this.$watch === 'function') {
        this.$watch('wizardMode', (isWizard) => {
          if (!isWizard) {
            this.maxStep = this.steps.length;
          } else if (this.maxStep > this.step) {
            this.maxStep = this.step;
          }
        });
      }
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
        const panel = this.$el?.querySelector(`[data-step='${this.step}']`);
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
  };
}

// Registro Alpine.js (Livewire 4 / Alpine nativo)
function registerWithAlpine() {
  if (window.Alpine && typeof window.Alpine.data === 'function') {
    window.Alpine.data('wizardTabs', createWizardTabsConfig);
  }
}

document.addEventListener('alpine:init', registerWithAlpine);
if (window.Alpine) {
  registerWithAlpine();
}

// Hidratador Vanilla SPA para contenedores `<x-wizard-tabs>` cargados sin Alpine (Dashboard AJAX)
export function hydrateVanillaWizardTabs(scope = document) {
  if (window.Alpine) return;
  const roots = scope.querySelectorAll('[data-bs-wizard-root]:not([data-bs-wizard-bound="1"])');
  roots.forEach((root) => {
    root.dataset.bsWizardBound = '1';
    let cfg = {};
    try {
      cfg = JSON.parse(root.dataset.bsWizardConfig || '{}');
    } catch {
      cfg = {};
    }
    const state = createWizardTabsConfig(cfg);
    const navList = root.querySelector('[data-bs-wizard-nav]');
    const panels = Array.from(root.querySelectorAll(':scope [data-step]'));
    const btnPrev = root.querySelector('[data-bs-wizard-prev]');
    const btnNext = root.querySelector('[data-bs-wizard-next]');
    const btnSubmit = root.querySelector('[data-bs-wizard-submit]');
    const lblStep = root.querySelector('[data-bs-wizard-step-num]');
    const lblTotal = root.querySelector('[data-bs-wizard-step-total]');

    function render() {
      if (navList) {
        navList.className = state.navListClass();
        navList.innerHTML = '';
        state.steps.forEach((item, idx) => {
          const n = idx + 1;
          const li = document.createElement('li');
          if (state.variant === 'tabs') li.className = 'bs-tab-item';
          const btn = document.createElement('button');
          btn.type = 'button';
          btn.setAttribute('role', 'tab');
          btn.disabled = !state.canVisit(n);
          btn.setAttribute('aria-selected', state.step === n ? 'true' : 'false');
          btn.className = state.buttonClass(n);

          if (state.isCompleted(n)) {
            const chk = document.createElement('span');
            chk.className = 'inline-flex items-center justify-center w-4 h-4 text-[10px] font-bold rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-900/60 dark:text-emerald-300';
            chk.textContent = '✓';
            btn.appendChild(chk);
          } else {
            const iconHtml = state.getStepIcon(item);
            if (iconHtml) {
              const iconSpan = document.createElement('span');
              iconSpan.className = 'inline-flex items-center';
              iconSpan.innerHTML = iconHtml;
              btn.appendChild(iconSpan);
            }
          }

          const lbl = document.createElement('span');
          lbl.textContent = state.getStepLabel(item);
          btn.appendChild(lbl);
          btn.addEventListener('click', () => {
            state.goTo(n);
            render();
          });
          li.appendChild(btn);
          navList.appendChild(li);
        });
      }

      panels.forEach((p) => {
        const num = Number(p.getAttribute('data-step') || '0');
        const visible = num === state.step;
        p.classList.toggle('hidden', !visible);
        if (visible) p.removeAttribute('x-cloak');
      });

      if (lblStep) lblStep.textContent = String(state.step);
      if (lblTotal) lblTotal.textContent = String(state.totalSteps);
      if (btnPrev) btnPrev.disabled = state.step === 1;
      if (btnNext) btnNext.classList.toggle('hidden', state.step >= state.totalSteps);
      if (btnSubmit) btnSubmit.classList.toggle('hidden', state.step !== state.totalSteps);
    }

    btnPrev?.addEventListener('click', () => {
      state.prev();
      render();
    });
    btnNext?.addEventListener('click', () => {
      state.$el = root;
      state.next();
      render();
    });

    render();
  });
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', () => hydrateVanillaWizardTabs(document));
} else {
  hydrateVanillaWizardTabs(document);
}

window.RetoIguana = Object.assign(window.RetoIguana || {}, {
  WizardTabs: {
    HEROICONS,
    createWizardTabsConfig,
    init: hydrateVanillaWizardTabs
  }
});
