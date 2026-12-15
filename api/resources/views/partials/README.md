# Shared Blade Partials (`api/resources/views/partials`)

## Overview
Shared UI partials included across public layouts (`components/layouts/app.blade.php`) and the unified dashboard shell (`layouts/dashboard.blade.php`) for navigation, institutional branding, dynamic call palettes, theme switching, and user avatars.

## Responsibility
- Build the RBAC-filtered collapsible sidebar menu (`dashboard-sidebar.blade.php`) and topbar user dropdown (`user-dropdown-menu.blade.php`).
- Inject active call accent overrides (`estilos-paleta-convocatoria.blade.php`) and light/dark/system theme toggles (`theme-toggle.blade.php`).
- Render the 4-tier precedence user avatar (`user-avatar.blade.php`) and public SEP/TecNM/ITNN/Reto Iguana header and footer bands (`header-logos.blade.php`, `footer-institucional.blade.php`).

## Interface
- `dashboard-sidebar.blade.php`: Role-aware collapsible navigation sidebar (`aside#dashboardSidebar`) building `$menuEstructura` by `$user->codigo_rol` and dispatching `cargarModuloAsincrono` `[dashboard-sidebar.blade.php:$menuEstructura]`.
- `estilos-paleta-convocatoria.blade.php`: Loads `public/css/theme-default.css` and injects `<style id="estilos-paleta-convocatoria-dinamica">` overriding `--ri-primary`, `--ri-primary-light`, `--ri-accent`, `--ri-accent-hover`, and `--ri-gold` from `PerfilColorConvocatoria::obtenerPerfilActivo()` `[estilos-paleta-convocatoria.blade.php:$paletaColores]`.
- `footer-institucional.blade.php`: Official SEP/TecNM/ITNN footer (`footer.site-footer`) displaying campus address, contact links, and visitor counter via `VisitasPortalService::obtenerTotalVisitas()` `[footer-institucional.blade.php:obtenerTotalVisitas]`.
- `header-logos.blade.php`: Top institutional identity band (`div.ids-band`) displaying SEP, TecNM, ITNN, and Reto Iguana 2027 logos `[header-logos.blade.php:ids-band]`.
- `simulador-perfiles.blade.php`: Retired placeholder partial (`PLA-074`) `[simulador-perfiles.blade.php]`.
- `theme-toggle.blade.php`: Light/dark/system theme button (`button#themeToggleBtn`) invoking `togglePlatformTheme()` `[theme-toggle.blade.php:togglePlatformTheme]`.
- `user-avatar.blade.php`: Reusable avatar renderer (`div.user-avatar-wrapper`) enforcing 4-tier precedence (`foto_personal_url` > `avatar_efectivo`/`avatar_url` > gender SVG > `User::getUserInitials($name)`) `[user-avatar.blade.php:$avatarUrl]`.
- `user-dropdown-menu.blade.php`: Topbar user menu (`div#userDropdownContainer`) embedding `partials.user-avatar`, quick links (`perfil`, `tipos-usuario`, `configuracion`), theme selector, and `route('logout')` form `[user-dropdown-menu.blade.php:userDropdownMenu]`.
- Subdirectory [`./heroicons/README.md`](./heroicons/README.md): 33 inline Heroicon SVG partials supporting `@props(['solid' => false])`.

## Key Invariants & Rules
- **Shell Token Preservation**: `estilos-paleta-convocatoria.blade.php` only overrides accent tokens (`--ri-primary*`, `--ri-accent*`, `--ri-gold`) and never mutates `--ri-header-*` or `--ri-sidebar-*` `[estilos-paleta-convocatoria.blade.php:estilos-paleta-convocatoria-dinamica]`.
- **Strict Avatar Precedence**: `user-avatar.blade.php` resolves `$fotoPersonal` first, then Google/effective URL, then gender-specific vector SVG (`M`/`F`), and finally initials monogram `[user-avatar.blade.php:$fotoPersonal]`.

## Side Effects & I/O
- `estilos-paleta-convocatoria.blade.php` queries `\App\Models\PerfilColorConvocatoria::obtenerPerfilActivo()` when `$paletaColores` is not passed `[estilos-paleta-convocatoria.blade.php:obtenerPerfilActivo]`.
- `footer-institucional.blade.php` calls `\App\Services\VisitasPortalService::obtenerTotalVisitas()` when `$totalVisitasPortal` is not pre-populated `[footer-institucional.blade.php:obtenerTotalVisitas]`.
