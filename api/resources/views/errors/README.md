# Error Views (`api/resources/views/errors`)

## Overview
Custom institutional error and invalid-link fallback views for the Reto Iguana ITNN platform.

## Responsibility
- Present user-friendly error notices styled with ITNN institutional tokens when plantel activation tokens fail or expire (`activacion_invalida.blade.php`) or when general application exceptions occur (`custom.blade.php`).

## Interface
- `activacion_invalida.blade.php`: Displays invalid or expired plantel activation link notices (`$titulo`, `$mensaje`, `$esExpirado`, `$nombrePlantel`, `$clavePlantel`) with navigation links to `/` and `/login` `[activacion_invalida.blade.php:$esExpirado]`.
- `custom.blade.php`: Generic institutional security and service notice page displaying `$mensaje` on a dark navy TecNM canvas (`--ri-marino-900`) with links to `url('/')` and `route('login')` `[custom.blade.php:$mensaje]`.

## Key Invariants & Rules
- **Design System Token Compliance**: `custom.blade.php` styles its canvas, card, and buttons exclusively through `public/css/theme-default.css` CSS variables (`--ri-marino-*`, `--ri-accent`, `--ri-amber`) `[custom.blade.php:card]`.
- **Safe Fallbacks**: Both views provide default Spanish messages when `$titulo` or `$mensaje` are omitted and never leak stack traces or internal SQL details `[activacion_invalida.blade.php:$mensaje]`, `[custom.blade.php:$mensaje]`.

## Side Effects & I/O
- Pure presentation templates; load `asset('css/theme-default.css')` and external font/icon stylesheets `[custom.blade.php:theme-default.css]`.
