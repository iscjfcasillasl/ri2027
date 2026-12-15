# Anonymous Blade Layout Components (`api/resources/views/components/layouts`)

## Overview
Provides the root HTML5 anonymous Blade layout components (`<x-layouts.app>`, `<x-layouts.auth>`, `<x-layouts.workspace>`) used by Livewire SPA pages, authentication screens, and the read-only Workspace Explorer.

## Interface
- `[app.blade.php:x-layouts.app]` — Public portal and SPA layout rendering the educational identity banner (`partials.header-logos`), sticky institutional navigation bar (`$menuPrincipal`), dark-mode anti-FOUC script, active call-for-entries color palette (`partials.estilos-paleta-convocatoria`), `{{ $slot }}`, and institutional footer (`partials.footer-institucional`).
- `[auth.blade.php:x-layouts.auth]` — Full-height split-screen authentication layout loading Vite assets, `css/theme-default.css`, `partials.estilos-paleta-convocatoria`, and `{{ $slot }}`.
- `[workspace.blade.php:x-layouts.workspace]` — Dark-themed layout (`bg-[var(--ri-marino-950)]`) for the Workspace Explorer (`ExploradorWorkspace`).

## Invariants
- `[app.blade.php:x-layouts.app]` — Keeps `#bloque-identidades-header` static at the document top and applies `sticky top-0 z-40` only to `<header class="... site-nav">` to prevent layout oscillation on scroll (PLA-078).
- `[app.blade.php:x-layouts.app]` — Executes the inline `localStorage.getItem('theme_mode')` anti-FOUC script in `<head>` prior to painting `<body>`.

## Side Effects
- Reads `localStorage.getItem('theme_mode')` and `window.matchMedia('(prefers-color-scheme: dark)')` in browser runtime to toggle `document.documentElement.classList('dark')`.

## Verification
- Run: `cd api && php artisan test`
