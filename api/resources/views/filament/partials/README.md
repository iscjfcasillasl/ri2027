# Filament Partials (`api/resources/views/filament/partials`)

## Overview
Reusable Blade partials injected via Filament v5 render hooks (`PanelsRenderHook`) across `AdminPanelProvider` and `DirectorPanelProvider` to enforce the ITNN visual design system, sidebar collapse toggle, institutional logos, and user role badges.

## Responsibility
- Inject institutional CSS overrides (`theme-styles.blade.php`) using `--ri-*` design tokens without hardcoded hex colors.
- Render custom topbar branding, triad logos, user role badges, sidebar mid-height collapse button, and panel footer.

## Interface
- `admin-footer.blade.php`: Institutional footer (`footer.fi-admin-footer`) displaying the ITNN emblem and Reto Iguana 2027 attribution `[admin-footer.blade.php:fi-admin-footer]`.
- `sidebar-brand.blade.php`: Hidden brand wrapper (`div.fi-sidebar-brand-wrapper`) suppressing Filament's default sidebar header logo `[sidebar-brand.blade.php:fi-sidebar-brand-wrapper]`.
- `sidebar-mid-toggle.blade.php`: Floating Alpine.js button (`button.fi-sidebar-mid-toggle`) anchored at `top-1/2` that toggles `$store.sidebar.isOpen` `[sidebar-mid-toggle.blade.php:fi-sidebar-mid-toggle]`.
- `theme-styles.blade.php`: `<style>` block mapping Filament layout classes (`.fi-sidebar`, `.fi-topbar`, `.fi-main`, `.fi-admin-footer`) to `--ri-*` CSS variables `[theme-styles.blade.php:fi-sidebar]`.
- `topbar-header-brand.blade.php`: Topbar brand partial (`div.fi-topbar-header-brand`) displaying either the authenticated EMS plantel's custom logo (`planteles_configuracion.ruta_logo_institucional`) or the official ITNN + Reto Iguana emblems `[topbar-header-brand.blade.php:fi-topbar-header-brand]`.
- `topbar-triada-logos.blade.php`: Topbar logo triad displaying TecNM, ITNN, and Reto Iguana emblems alongside the "Campus Ruiz" badge `[topbar-triada-logos.blade.php:$logoTecNM]`.
- `user-role-badge.blade.php`: Displays `auth()->user()->name` and `auth()->user()->rol_etiqueta` next to the Filament user menu `[user-role-badge.blade.php:fi-user-badge-name]`.

## Key Invariants & Rules
- **Token-Only Styling**: `theme-styles.blade.php` and `admin-footer.blade.php` rely strictly on `--ri-*` tokens defined in `public/css/theme-default.css` `[theme-styles.blade.php:fi-sidebar]`.
- **Single Sidebar Collapse Control**: Native Filament sidebar collapse buttons in `.fi-sidebar-header` and `.fi-topbar` are hidden (`display: none !important`) in favor of `sidebar-mid-toggle.blade.php` `[theme-styles.blade.php:fi-sidebar-close-collapse-sidebar-btn]`.

## Side Effects & I/O
- `topbar-header-brand.blade.php` queries `DB::table('planteles_configuracion')->where('clave_plantel', $cveInstitucion)->first()` when an authenticated user belongs to a non-ITNN EMS plantel `[topbar-header-brand.blade.php:planteles_configuracion]`.
- Checks `file_exists(public_path('images/logos/...'))` to resolve logo asset paths with fallback to `public/img/...` `[topbar-triada-logos.blade.php:$logoITNN]`.
