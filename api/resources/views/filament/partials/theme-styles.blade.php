{{-- Estilos de los paneles Filament (PLA-041): sólo variables `var(--ri-*)`.
     La hoja única `public/css/theme-default.css` se inyecta en HEAD_START desde
     AdminPanelProvider y DirectorPanelProvider, por lo que aquí no se declara
     ningún color hexadecimal: la paleta vive en `resources/css/tokens.css`. --}}
<style>
/* =========================================================================
   1. BOTONES DE COLAPSO: OCULTAR LOS NATIVOS PARA USAR EL CONMUTADOR CENTRAL
   ========================================================================= */
.fi-sidebar-header .fi-sidebar-close-collapse-sidebar-btn,
.fi-topbar .fi-topbar-open-collapse-sidebar-btn,
.fi-topbar .fi-topbar-close-collapse-sidebar-btn,
.fi-sidebar-header button[x-on\:click*="sidebar.close"],
.fi-topbar button[x-on\:click*="sidebar.open"]:not(.lg\:hidden) {
    display: none !important;
}

/* =========================================================================
   2. ELIMINACIÓN DE LA CABECERA REDUNDANTE EN EL SIDEBAR Y ALINEACIÓN DE MENÚ
   ========================================================================= */
/* 1. Elimina por completo el contenedor vacío arriba del menú lateral */
.fi-sidebar-header .fi-sidebar-header-logo-ctn,
.fi-sidebar-header .fi-logo,
.fi-sidebar-header .fi-sidebar-brand-wrapper,
.fi-sidebar-header {
    display: none !important;
    height: 0 !important;
    min-height: 0 !important;
    padding: 0 !important;
    border: none !important;
    margin: 0 !important;
    overflow: hidden !important;
}

/* 2. El Sidebar abarca el TOTAL DE LA PÁGINA A LO ALTO (Full-Height 100vh)
   con los tokens de navegación del sistema de diseño (claro/oscuro). */
.fi-sidebar {
    top: 0 !important;
    bottom: 0 !important;
    height: 100vh !important;
    height: 100dvh !important;
    min-height: 100vh !important;
    background-color: var(--ri-sidebar-bg) !important;
    border-right: 1px solid var(--ri-sidebar-border) !important;
    z-index: 50 !important;
    box-shadow: 4px 0 24px rgba(2, 6, 23, 0.15) !important;
}

html.dark .fi-sidebar {
    background-color: var(--ri-sidebar-bg) !important;
    border-right-color: var(--ri-sidebar-border) !important;
}

.fi-sidebar-nav {
    padding-top: 1rem !important;
}

/* Tipografía, enlaces e íconos del Sidebar Filament alineados a la plataforma */
.fi-sidebar-item a,
.fi-sidebar-item .fi-sidebar-item-btn {
    color: var(--ri-sidebar-text) !important;
    font-weight: 600 !important;
    border-radius: 0.75rem !important;
    transition: all 0.2s ease !important;
}

.fi-sidebar-item:hover a,
.fi-sidebar-item:hover .fi-sidebar-item-btn {
    background-color: var(--ri-sidebar-hover-bg) !important;
    color: var(--ri-sidebar-hover-text) !important;
}

.fi-sidebar-item svg,
.fi-sidebar-item-icon {
    color: var(--ri-sidebar-icon) !important;
}

.fi-sidebar-group-label {
    color: var(--ri-sidebar-text-muted) !important;
    font-size: 10px !important;
    font-weight: 800 !important;
    text-transform: uppercase !important;
    letter-spacing: 0.08em !important;
}

/* 3. Consistencia total en el color de fondo del lienzo y cuerpo */
body.fi-body,
.fi-main-ctn,
.fi-main {
    background-color: var(--ri-canvas) !important;
}

html.dark body.fi-body,
html.dark .fi-main-ctn,
html.dark .fi-main {
    background-color: var(--ri-content-bg) !important;
}

/* 4. Topbar limpio alineado al lado del sidebar a altura completa */
.fi-topbar > nav,
.fi-topbar {
    height: 4rem !important;
    background-color: var(--ri-header-bg) !important;
    border-bottom: 2px solid var(--ri-primary) !important;
    box-shadow: var(--shadow-subtle) !important;
}

@media (min-width: 1024px) {
    .fi-topbar {
        margin-left: 16.5rem !important;
        width: calc(100% - 16.5rem) !important;
    }
}

/* Exhibir los logotipos equilibrados de Reto Iguana e ITNN en el Header / Topbar */
.fi-topbar-start {
    display: flex !important;
    align-items: center !important;
    gap: 0.75rem !important;
}

.fi-topbar-header-brand {
    display: inline-flex !important;
    flex-direction: row !important;
    align-items: center !important;
    gap: 10px !important;
    white-space: nowrap !important;
    height: 100% !important;
}

.fi-topbar-header-brand img {
    height: 34px !important;
    width: 34px !important;
    min-width: 34px !important;
    object-fit: contain !important;
    flex-shrink: 0 !important;
}

.fi-topbar-brand-divider {
    height: 26px !important;
    width: 1px !important;
    background-color: var(--ri-border) !important;
    flex-shrink: 0 !important;
}

.fi-sidebar-brand-wrapper img {
    height: 34px !important;
    width: 34px !important;
    min-width: 34px !important;
    object-fit: contain !important;
    flex-shrink: 0 !important;
}

.fi-sidebar-brand-divider {
    height: 22px !important;
    width: 1px !important;
    background-color: var(--ri-border) !important;
    flex-shrink: 0 !important;
}

.fi-sidebar-brand-text {
    display: flex !important;
    flex-direction: column !important;
    text-align: left !important;
    line-height: 1.15 !important;
    flex-shrink: 0 !important;
}

.fi-sidebar-brand-title {
    font-weight: 900 !important;
    font-size: 13px !important;
    color: var(--ri-primary) !important;
    letter-spacing: -0.02em !important;
    text-transform: uppercase !important;
}

.fi-sidebar-brand-subtitle {
    font-weight: 800 !important;
    font-size: 10px !important;
    color: var(--ri-amber) !important;
    text-transform: uppercase !important;
    letter-spacing: 0.05em !important;
    margin-top: 1px !important;
}

/* =========================================================================
   3. ÍTEM ACTIVO EN EL SIDEBAR (TOKENS --ri-sidebar-active-*)
   ========================================================================= */
.fi-sidebar-item.fi-active > a,
.fi-sidebar-item.fi-active .fi-sidebar-item-btn,
.fi-sidebar-item-active > a,
.fi-sidebar-item-active .fi-sidebar-item-btn {
    background-color: var(--ri-sidebar-active-bg) !important;
    color: var(--ri-sidebar-active-text) !important;
    border-left: 4px solid var(--ri-sidebar-active-border) !important;
    border-radius: 0 0.5rem 0.5rem 0 !important;
    box-shadow: var(--shadow-subtle) !important;
}

.fi-sidebar-item.fi-active span,
.fi-sidebar-item.fi-active p,
.fi-sidebar-item.fi-active .fi-sidebar-item-label,
.fi-sidebar-item-active span,
.fi-sidebar-item-active .fi-sidebar-item-label {
    color: var(--ri-sidebar-active-text) !important;
    font-weight: 700 !important;
}

.fi-sidebar-item.fi-active svg,
.fi-sidebar-item-active svg {
    color: var(--ri-sidebar-active-border) !important;
}

/* Efecto hover suave en los ítems no activos */
.fi-sidebar-item:not(.fi-active) > a:hover,
.fi-sidebar-item:not(.fi-active) .fi-sidebar-item-btn:hover {
    background-color: var(--ri-sidebar-hover-bg) !important;
    color: var(--ri-sidebar-hover-text) !important;
}

/* =========================================================================
   4. TOPBAR SUPERIOR (FRANJA DEL TEMA CON BORDE INFERIOR PRIMARIO)
   ========================================================================= */
.fi-topbar > nav,
.fi-topbar {
    background-color: var(--ri-header-bg) !important;
    border-bottom: 3px solid var(--ri-primary) !important;
    box-shadow: var(--shadow-subtle) !important;
}

/* =========================================================================
   5. TABLAS Y TARJETAS: PROPORCIONES DE DISTRIBUCIÓN EQUILIBRADAS
   ========================================================================= */
.fi-ta-table {
    border-radius: 0.75rem !important;
    overflow: hidden !important;
    width: 100% !important;
}

.fi-ta-header-cell {
    background-color: var(--ri-surface-muted) !important;
    color: var(--ri-text-secondary) !important;
    font-size: 0.75rem !important;
    font-weight: 800 !important;
    text-transform: uppercase !important;
    letter-spacing: 0.05em !important;
    border-bottom: 2px solid var(--ri-border) !important;
    padding-top: 0.85rem !important;
    padding-bottom: 0.85rem !important;
}

.fi-ta-row:hover {
    background-color: var(--ri-amber-soft) !important; /* Ámbar suave institucional */
}

/* =========================================================================
   6. BARRA DE PROGRESO DE NAVEGACIÓN ASÍNCRONA (wire:navigate)
   ========================================================================= */
#nprogress .bar,
.nprogress-bar {
    background: linear-gradient(90deg, var(--ri-amber), var(--ri-primary)) !important;
    height: 3px !important;
}

/* =========================================================================
   7. SCROLLBAR DE LOS PANELES (TOKEN DE BORDE, SIN HEX SUELTOS)
   ========================================================================= */
.fi-sidebar-nav::-webkit-scrollbar,
.fi-main::-webkit-scrollbar {
    width: 8px !important;
    height: 8px !important;
}

.fi-sidebar-nav::-webkit-scrollbar-thumb,
.fi-main::-webkit-scrollbar-thumb {
    background-color: var(--ri-border) !important;
    border-radius: var(--radius-full) !important;
}

.fi-sidebar-nav::-webkit-scrollbar-track,
.fi-main::-webkit-scrollbar-track {
    background-color: transparent !important;
}

/* =========================================================================
   8. COMPONENTES DE LOS PARCIALES FILAMENT (clases del tema, sin `style` cromático)
   ========================================================================= */
/* Botón conmutador central del sidebar (sidebar-mid-toggle) */
.fi-sidebar-mid-toggle {
    background-color: var(--ri-primary) !important;
    color: var(--ri-text-inverse) !important;
    border-color: var(--ri-border) !important;
}

.fi-sidebar-mid-toggle:hover {
    background-color: var(--ri-danger) !important;
}

.fi-sidebar-mid-toggle:focus-visible {
    outline: none !important;
    box-shadow: var(--ri-focus-ring) !important;
}

/* Distintivo de usuario/rol (user-role-badge) */
.fi-user-badge-name {
    color: var(--ri-primary) !important;
}

.fi-user-badge-dot {
    background-color: var(--ri-accent) !important;
}

/* Pie institucional de paneles (admin-footer) */
.fi-admin-footer {
    width: 100% !important;
    padding: 14px 24px !important;
    margin-top: 36px !important;
    border-top: 1px solid var(--ri-border) !important;
    background-color: var(--ri-surface) !important;
    box-sizing: border-box !important;
    user-select: none !important;
}

.fi-admin-footer-inner {
    display: flex !important;
    flex-direction: row !important;
    align-items: center !important;
    justify-content: space-between !important;
    flex-wrap: wrap !important;
    gap: 12px !important;
    font-size: 12px !important;
    color: var(--ri-text-soft) !important;
}

.fi-admin-footer-left {
    display: flex !important;
    flex-direction: row !important;
    align-items: center !important;
    gap: 8px !important;
}

.fi-admin-footer-logo {
    height: 22px !important;
    width: 22px !important;
    object-fit: contain !important;
    flex-shrink: 0 !important;
    display: block !important;
}

.fi-admin-footer-brand {
    font-weight: 800 !important;
    color: var(--ri-primary) !important;
}

.fi-admin-footer-sep {
    color: var(--ri-border-strong) !important;
}

.fi-admin-footer-inst {
    font-weight: 600 !important;
    color: var(--ri-text-secondary) !important;
}

.fi-admin-footer-evento {
    font-weight: 700 !important;
    color: var(--ri-amber) !important;
}

.fi-admin-footer-right {
    font-size: 11px !important;
    color: var(--ri-text-soft) !important;
    font-weight: 500 !important;
}

/* Página de publicación de resultados (publicacion-resultados-page) */
.fi-publicacion-card-selected {
    border-color: var(--ri-accent) !important;
    box-shadow: var(--ri-focus-ring) !important;
}

.fi-publicacion-row:hover {
    background-color: var(--ri-surface-muted) !important;
}

.fi-publicacion-reserva-icon {
    background-color: var(--ri-amber-soft) !important;
    border-color: var(--ri-oro-300) !important;
    color: var(--ri-amber) !important;
}

.fi-dot-success {
    background-color: var(--ri-accent) !important;
}

.fi-dot-warning {
    background-color: var(--ri-amber) !important;
}

/* =========================================================================
   9. BORDES RECTOS (preferencia institucional: sin curvas pronunciadas)
   Aplica a modales, formularios, botones, inputs, tablas, badges y pestañas
   del wizard. Se usa un radio mínimo para conservar legibilidad.
   ========================================================================= */
.fi-modal-window,
.fi-modal-content,
.fi-section,
.fi-section-content,
.fi-section-content-ctn,
.fi-ta,
.fi-ta-table,
.fi-ta-cell,
.fi-btn,
.fi-btn-group,
.fi-input,
.fi-input-wrp,
.fi-select-input,
.fi-textarea,
.fi-file-upload,
.fi-dropdown-panel,
.fi-dropdown-list,
.fi-badge,
.fi-tabs,
.fi-tabs-item,
.fi-fo-wizard-header,
.fi-fo-wizard-header-step,
.fi-fo-placeholder,
.fi-wi-stats-overview-stat {
    border-radius: 3px !important;
}

.fi-modal-window {
    border-radius: 4px !important;
}

.fi-modal-header,
.fi-modal-footer {
    border-radius: 0 !important;
}

/* El modal debe quedar por encima del sidebar fijo (z-index 50) y de su overlay. */
.fi-modal,
.fi-modal-window {
    z-index: 80 !important;
}

.fi-modal-close-overlay {
    z-index: 79 !important;
}

/* El sidebar queda debajo del overlay/modal para que el modal ancho no se
   recorte contra el menú lateral. */
.fi-sidebar {
    z-index: 30 !important;
}

/* Wizard: navegación compacta de 5 pasos, sin descripciones largas que
   desborden el ancho del modal. */
.fi-sc-wizard-header-step-description {
    display: none !important;
}

.fi-sc-wizard-header {
    gap: 0.25rem !important;
}

.fi-sc-wizard-header-step,
.fi-sc-wizard-header-step-btn,
.fi-sc-wizard-header-step-text {
    min-width: 0 !important;
}

.fi-sc-wizard-header-step-label {
    font-size: 0.75rem !important;
    font-weight: 800 !important;
    white-space: nowrap !important;
}
</style>
