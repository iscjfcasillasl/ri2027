# Blade Views (`api/resources/views/README.md`)

## Overview
Root directory for all Laravel Blade templates, Livewire component views, Filament panel customizations, transactional emails, and PDF export layouts in the Reto Iguana ITNN platform.

## Subdirectories & Boundaries
- `auth`: [`./auth/README.md`](./auth/README.md) - Unified authentication, MFA challenge, password recovery, and director plantel confirmation views.
- `components`: [`./components/README.md`](./components/README.md) - Anonymous Blade components including the institutional AI chat widget (`asistente-ia.blade.php`) and public portal layout (`layouts/app.blade.php`).
- `dashboard`: [`./dashboard/README.md`](./dashboard/README.md) - Unified role-adaptive SPA dashboard views, synchronous exam interface, recognition certificates, and modular SPA partials (`modulos`, `perfil_institucional`).
- `emails`: [`./emails/README.md`](./emails/README.md) - Transactional HTML email templates for director activation, credentials, MFA codes, pre-registration receipts, evaluation results, and password reset.
- `errors`: [`./errors/README.md`](./errors/README.md) - Institutional error and expired/invalid activation link fallback pages.
- `exports`: [`./exports/README.md`](./exports/README.md) - Printable letter-sized HTML/PDF export templates for official student pre-registration rosters.
- `filament`: [`./filament/README.md`](./filament/README.md) - Custom Filament v5 admin page templates (`admin/pages`) and render-hook branding/theme partials (`partials`).
- `layouts`: [`./layouts/README.md`](./layouts/README.md) - Master HTML shell layouts for distraction-free exam rooms (`app.blade.php`) and the collapsible-sidebar dashboard (`dashboard.blade.php`).
- `livewire`: [`./livewire/README.md`](./livewire/README.md) - Reactive Livewire views for account activation, student registration, psychometric testing, live exam execution, public pages (`paginas`), plantel directory (`planteles`), and workspace explorer (`workspace`).
- `partials`: [`./partials/README.md`](./partials/README.md) - Shared header/footer bands, RBAC sidebar, dynamic call palette styles, theme toggle, 4-tier user avatar, user dropdown menu, and Heroicon SVGs (`heroicons`).
