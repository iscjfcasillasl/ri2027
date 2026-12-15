# Authentication Blade Views (`api/resources/views/auth`)

## Overview
Renders the institutional login, password recovery request, and password reset Blade templates for the Reto Iguana ITNN platform, supporting CURP/email credentials, institutional Google OAuth, and 6-digit email MFA verification.

## Interface
- `[login_plataforma.blade.php:login_plataforma]` — Split-screen institutional login view (`<x-layouts.app>`) supporting standard CURP/email + password login (`route('login.post')`), institutional Google OAuth (`route('auth.google.redirect')`), and 6-digit MFA verification (`route('login.google.verificar')`, `route('login.google.reenviar')`).
- `[recuperar_contrasena.blade.php:ajustarIdentificador]` — Password recovery request view (`<x-layouts.auth>`) posting `identificador` (CURP or institutional email) to `url('/recuperar-contrasena')` with client-side helper `ajustarIdentificador(input)`.
- `[restablecer_contrasena.blade.php:validarReglas]` — Password reset view (`<x-layouts.auth>`) posting `token`, `password`, and `password_confirmation` to `url('/restablecer-contrasena')` with real-time complexity checker `validarReglas()` and visibility toggle `togglePass(id, iconId)`.

## Invariants
- `[restablecer_contrasena.blade.php:validarReglas]` — Enforces client-side password rules (8–14 characters, uppercase, lowercase, digit, special character `@$!%*?&#^._-`, and confirmation match) before form submission.
- `[recuperar_contrasena.blade.php:ajustarIdentificador]` — Dynamically switches `maxlength` (18 for CURP vs 150 for email) and `inputmode` based on whether `identificador` contains `@`.

## Side Effects
- Submits CSRF-protected `POST` requests to `login.post`, `login.google.verificar`, `login.google.reenviar`, `/recuperar-contrasena`, and `/restablecer-contrasena`.

## Verification
- Run: `cd api && php artisan test`
