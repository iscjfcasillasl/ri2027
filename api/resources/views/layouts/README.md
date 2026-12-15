# Application & Dashboard Layouts (`api/resources/views/layouts`)

## Overview
Master HTML shell templates (`layouts.app` and `layouts.dashboard`) providing typography, KaTeX/MathJax math rendering, Vite asset bundles, dark-mode/sidebar anti-FOUC initialization, and JWT session bootstrapping for the Reto Iguana ITNN platform.

## Responsibility
- Provide a distraction-free, full-width dark navy layout (`app.blade.php`) for synchronous exam rooms and standalone Livewire views.
- Provide the fixed-header, collapsible-sidebar SPA shell (`dashboard.blade.php`) for the unified institutional dashboard.

## Interface
- `app.blade.php`: Full-width Livewire layout rendering `$title`, `$convocatoriaActiva?->logotipo_url`, KaTeX (`0.16.8`), `@vite(['resources/css/app.css', 'resources/js/app.js'])`, `css/theme-default.css`, and `{{ $slot }}` `[app.blade.php:$slot]`.
- `dashboard.blade.php`: Master dashboard layout rendering `@yield('title')`, `@yield('topbar-title')`, `@yield('styles')`, `@yield('content')` inside `#moduleViewContainer`, `@yield('scripts')`, global dialog `#appDialogOverlay`, and `js/core/dashboard-shell.js` `[dashboard.blade.php:moduleViewContainer]`.

## Key Invariants & Rules
- **Anti-FOUC Initialization**: `dashboard.blade.php` synchronously reads `localStorage.getItem('theme_mode')` and `localStorage.getItem('sidebar_collapsed')` in `<head>` before first paint to apply `.dark` and `.sidebar-is-collapsed` on `<html>` `[dashboard.blade.php:theme_mode]`.
- **Structural-Only Inline CSS**: `dashboard.blade.php` restricts its inline `<style>` block to layout dimensions (`--sidebar-expanded-w: 296px`, `--sidebar-collapsed-w: 70px`) and transitions, delegating all colors to `tokens.css` / `theme-default.css` and `partials.estilos-paleta-convocatoria` `[dashboard.blade.php:sidebar-institucional]`.

## Side Effects & I/O
- `dashboard.blade.php` mints a JWT token via `\Tymon\JWTAuth\Facades\JWTAuth::fromUser($authUser)` for the authenticated user and writes `jwt_token` and serialized `user` metadata (`curp`, `name`, `email`, `codigo_rol`, `rol_etiqueta`) into browser `localStorage` `[dashboard.blade.php:$jwtTokenGenerado]`.
- Includes `partials.estilos-paleta-convocatoria`, `partials.theme-toggle`, `partials.user-dropdown-menu`, and `partials.dashboard-sidebar`, and loads `public/js/core/dashboard-shell.js` `[dashboard.blade.php:dashboard-shell.js]`.
