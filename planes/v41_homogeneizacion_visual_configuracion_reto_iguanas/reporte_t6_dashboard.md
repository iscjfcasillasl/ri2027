# Reporte T6 — Homogeneización visual del dashboard, sidebar y shell de examen

**Plan:** PLA-041 · **Tarea:** task-5 · **Agente:** `ui-dashboard` · **Fecha:** 2026-10-22
**Documento normativo:** `docs/sistema-diseno-visual.md`
**Fuentes de verdad consumidas:** `api/resources/css/tokens.css` y `api/resources/css/themes/theme-default.css` (sin editar CSS, `public/`, portal, auth, Filament, `.env` ni BD).

---

## 1. Archivos intervenidos

| Archivo | Cambio principal |
|---|---|
| `api/resources/views/layouts/dashboard.blade.php` | Bloque `<style>` cromático de 358 líneas reducido a 175 líneas **solo estructurales** (consume `var(--ri-*)` y dimensiones de sidebar); una única carga de Google Fonts (Inter + Montserrat); header, diálogo global y JS tokenizados. |
| `api/resources/views/layouts/app.blade.php` (sala de examen) | Shell reescrito con `var(--ri-marino-950)`/`var(--ri-marino-900)`, textos blancos/slate, logo oficial con fallback de convocatoria, badge `ri-badge ri-badge-gold` y footer `ri-footer`; se eliminaron `bg-slate-950`, ámbar ad-hoc y tirantes de fuente retiradas. |
| `api/resources/views/partials/dashboard-sidebar.blade.php` | 0 `style=`, 0 hex, 0 `!important`; botón flotante, tooltips, overlay móvil e indicadores con clases del tema/tokens. |
| `api/resources/views/dashboard/admin.blade.php` | Encabezados `ri-page-header`/`ri-page-title`/`ri-page-subtitle`, métricas `ri-stat-card`/`ri-stat-value`/`ri-stat-label`, tarjetas `ri-card`, tablas `ri-table`, botones `ri-btn-*`, badges `ri-badge-*`, modales `ri-card` y formularios `ri-input`/`ri-select`/`ri-label`. Se eliminaron 3 bloques `<style>` (pulse-red, cat-tab, rank-tab). |
| `api/resources/views/dashboard/evaluador.blade.php` | Encabezado y tarjetas al tema; JS de render (paginación, tabs, badges, estados) tokenizado sin hex. |
| `api/resources/views/dashboard/examen.blade.php` | Wrappers y botones al tema; bloque `<style>` propio (wizard/opciones/dropzone) **tokenizado** (0 hex, `color-mix` sobre tokens para estados). |
| `api/resources/views/dashboard/modulos/*.blade.php` (21 archivos) | Encabezados con degradado inline → `ri-page-header`; tarjetas → `ri-card`; tablas → `ri-table`; hex/`dark:bg-slate-*`/bordes/sombras ad-hoc → tokens y superficies del tema; utilidades Tailwind compactadas. |

## 2. CSS cromático eliminado

- `layouts/dashboard.blade.php`: se eliminaron **183 líneas** de CSS (358 → 175). Bloques retirados:
  - `:root` y `html.dark` con `--header-bg`, `--sidebar-bg`, `--bg`, `--bg-canvas`, `--main-content-bg`, `--card`, `--text`, `--border`, `--primary`, `--accent`, `--topbar-*`, `--success/danger/warning`, radios y sombras duplicados (ya existen en `tokens.css`, incluidos alias `--header-*`/`--sidebar-*`).
  - Override universal de `.bg-gradient-to-r` con `linear-gradient(#11244d,#1a3a6c,#0f766e) !important`.
  - Tipografía forzada `font-family: 'Inter' !important` / `'Montserrat' !important` (ahora `--ri-font-sans`/`--ri-font-heading` del tema).
  - Componentes duplicados del tema: `.card`, `.card-header`, `.stats-grid`, `.stat-card`, `.stat-icon/value/label`, tablas globales `table/th/td`, `.btn*`, `.modal*`, `.form-group*`.
  - Se conservó **solo estructura**: layout full-height del sidebar (`top: 4rem !important`, `bottom: 0 !important`, `height: calc(100vh|100dvh - 4rem) !important`), `main-wrap`, `topbar-header`, `sidebar-brand-header`, estados de colapso, flyout de submenú, responsive móvil, overlay del diálogo (`var(--ri-overlay)`), scrollbar y keyframes del skeleton.
- `admin.blade.php`: 3 bloques `<style>` (21 líneas: `pulse-red`, `cat-tab`, `rank-tab`).
- `evaluador.blade.php`, `modulos/*.blade.php`: no tenían bloques `<style>`; se eliminó todo hex de interfaz.
- Resultado del scope: **0 hex de interfaz** (`#[0-9a-fA-F]{6}`) en los 27 archivos entregados; 0 `!important` cromáticos (solo quedan los estructurales del shell y 2 de responsive en `examen`).

## 3. Hex/comportamientos restantes y su justificación

1. `dashboard/examen.blade.php` conserva un bloque `<style>` de componentes de examen (`.wizard-step`, `.option-btn`, `.drop-box`, `.timer-card`, `.thumb-*`). Está **100 % tokenizado** (`var(--ri-*)`, `color-mix` sobre tokens, `0` hex): son estados visuales del motor de examen que aún no existen como clases en `theme-default.css`; moverlos requeriría editar CSS (fuera de alcance de T6). Se recomienda migrarlos al tema en una fase posterior.
2. Tonos neutros de sombra `rgba(0,0,0,0.0x)` en `box-shadow` inline (no son color de interfaz) se conservaron para no alterar la elevación; se sustituyeron todas las sombras de marca por `var(--shadow-natural)`.
3. Algunos contenedores internos conservan `style="…"` con **medidas** y `var(--ri-*)` (padding, grid, posicionamiento); no contienen color literal.
4. `modulos/*` conserva utilidades Tailwind de paleta (`text-teal-*`, `bg-amber-*`, `dark:bg-teal-950/*`) en chips informativos; son utilidades del compilador, no hex sueltos, y no afectan navegación/superficies. Las superficies principales ya usan tokens (blancas con borde slate en ambos modos, según PLA-040).
5. La paleta dinámica por convocatoria (`partials/estilos-paleta-convocatoria.blade.php`, ajena a esta tarea) redefine alias legacy `--primary/--accent`, mientras las clases `ri-*` leen `--ri-*`; hasta que el partial publique también `--ri-*`, los acentos dinámicos no se reflejarán en los componentes nuevos. **Riesgo para el Lead/otro scope.**

## 4. Ids/clases funcionales preservados (JS/tests)

- Layout: `theme_mode` (anti-FOUC), `sidebar-is-collapsed`, `html.dark`, `sidebar_collapsed`, `#mainContent`, `#mainContentSkeleton`, `#moduleViewContainer`, `#mainWrap`, `@yield('styles'|'scripts'|'content')`, `@include('partials.estilos-paleta-convocatoria')`, `@vite`, `asset('css/theme-default.css')`, `sidebar-brand-header`, `topbar-header`, `header-brand-title`, `header-text-main/sec`, `header-logo-chip`.
- Sidebar: `#sidebar`, `top-16`, `bottom-0`, `#sidebarCenterToggle`, `top-1/2 -translate-y-1/2`, `-right-3.5`, `#toggleChevronLeft/Right`, `sidebar-tooltip`, `role="tooltip"`, `submenu-accordion`, `toggleAccordion()`, `chevron-accordion`, `sidebar-text-expand`, `sidebar-category-header`, `sidebar-divider-line`, `custom-scrollbar`, `nav-link-btn`, `submenu-item`, `text-[14px]`, `w-6 h-6` (24 px) y `nav-subicon-wrapper`.
- Admin: `#st-*`, `stats-grid`, `stat-card`, `#lastUsersBody`, `#dashRankingBody`, `#staffBody`, `#studentsBody`, `#trackingBody`, `#eventosBody`, `#preguntasBody`, `#rankingBody`, ids de modales/formularios (`nu-*`, `eu-*`, `pq-*`, `eh-*`, `sched*`), `#appDialog*`, `#userDropdownMenu` (partial intacto), `userDropdownMenu`, `cat-tab`/`rank-tab` (con estado `active` + `is-active` para el tema), `abrirModal*`, `filtrar*`, `cargarStats`, `showSection`.
- Evaluador: `#sec-*`, `#examsBody`, `#alumnosBody`, `#categoryTabsContainer`, `#examsPagination`, `#alumnosPagination`, `#reconocimientoPreviewContainer`, `#modalVerImagen`, funciones de carga/calificación sin cambios.
- Examen: `#noExam`, `#examContainer`, `#timer`, `#progressBar`, `#catTabs`, `#examForm`, `#questionContent`, `#btnPrev/btnNext/btnFinalizar`, `#examDone`, `#resultsList`, funciones `iniciarExamen`, `renderWizard`, `renderQuestion`, `selectOption`, `enviarExamen`, etc.
- Módulos: ids de formularios/tablas/acciones y directivas `@php/@foreach/@if` intactas; solo se tocó presentación.

## 5. Validación ejecutada

```
C:\xampp\php\php.exe artisan view:cache   → INFO Blade templates cached successfully.
C:\xampp\php\php.exe artisan view:clear   → INFO Compiled views cleared successfully.
C:\xampp\php\php.exe artisan retoiguana:publicar-tema --check → theme-default.css sincronizado.
```

No se ejecutó `npm run build`, suite de tests ni migraciones (según instrucción). Auditoría estática del scope: **0 hex**, **0 `<style>` cromáticos** salvo el de examen tokenizado, **0 clases legacy `card`/`btn`/`form-group`/`alert`** en admin/evaluador/examen.

## 6. Riesgos y avisos al Lead

1. **Tests legacy v39/V31 codifican el diseño anterior**: `RedisenioUiMinimalistaYTemasTest` espera `--sidebar-bg: #142340` / `background: #142340 !important;` y `SidebarFullHeightEIntegridadLoginPortadaTest` espera `bg-[#11244d]` en el sidebar. Ya no existen por diseño PLA-041; deben actualizarse (plan §14) — QA/Lead.
2. **Tailwind pendiente de build**: se introdujeron utilidades nuevas (`grid-cols-*`, `bg-[var(--ri-*)]`, `z-[100]`, etc.). Requieren `npm run build` en `api/` (fase G) para materializarse; las clases `ri-*` y el tema sí funcionan ya desde `public/css/theme-default.css`.
3. `examen.blade.php` mantiene su bloque `<style>` tokenizado (ver §3.1). Si se exige “cero `<style>` en vistas”, debe moverse a `theme-default.css` (otro scope).
4. La paleta dinámica de convocatoria no publica `--ri-*` (ver §3.5): los acentos dinámicos no afectan a `ri-*` todavía.
5. No se verificó visualmente en navegador (sin `npm run build` ni suite); la comprobación fue `view:cache` + auditoría estática + revisión manual de marcado.
