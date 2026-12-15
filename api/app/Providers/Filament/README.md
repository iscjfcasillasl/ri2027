# Filament Panel Providers

## Overview

Configures the Filament v5 administrative (`admin`) and EMS campus director (`director`) panels with ITNN institutional branding, CSS design-token injection (`/css/theme-default.css`), SPA navigation, full-width layouts, and automatic discovery of panel resources, pages, and widgets.

## Interface

- `[AdminPanelProvider.php:AdminPanelProvider::panel]`: Configures the `admin` Filament panel at `/admin`, discovers resources/pages/widgets under `App\Filament\Admin\*`, and registers standard web/session/CSRF and `Authenticate` middleware.
- `[DirectorPanelProvider.php:DirectorPanelProvider::panel]`: Configures the `director` Filament panel at `/director`, discovers resources/pages/widgets under `App\Filament\Director\*`, and registers standard web/session/CSRF and `Authenticate` middleware.

## Invariants

- Both panels inject `<link rel="stylesheet" href="/css/theme-default.css">` via `PanelsRenderHook::HEAD_END` and bind semantic palette colors (`primary`, `warning`, `danger`, `info`, `success`, `gray`) to `--ri-*` CSS custom properties (`--ri-primario-700`, `--ri-acento-500`, etc.) `[AdminPanelProvider.php:AdminPanelProvider::panel]`, `[DirectorPanelProvider.php:DirectorPanelProvider::panel]`.
- Both panels enforce `MaxWidth::Full`, `sidebarCollapsibleOnDesktop()`, `spa()`, and `darkMode(true, isForced: false)`.

## Side Effects

- **Framework Registration**: Registers Filament panel routes, middleware stacks, asset render hooks, and component discovery paths into the Laravel container during provider boot.

## Verification

- Run `cd api && php artisan test` to verify Filament panel provider registration and access control.
