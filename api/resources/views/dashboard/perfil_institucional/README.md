# Institutional Profile View (`api/resources/views/dashboard/perfil_institucional`)

## Overview
Contains the Blade form template for viewing and updating the host institution's official identity, logos, contact channels, authorities, and visual color palette (ITNN).

## Responsibility
- Render the 7-tab institutional configuration interface (`#perfilInstitucionalApp`) populated via `PerfilInstitucionalService::obtenerPerfil()` `[formulario.blade.php:perfilInstitucionalApp]`.
- Enforce read-only mode (`$soloLectura`) when the authenticated user role is not `SUPER_ADMIN`, `ADMIN`, or `ADM` `[formulario.blade.php:$soloLectura]`.

## Interface
- `formulario.blade.php`: Multi-tab configuration form (`seccion-identidad`, `seccion-imagen`, `seccion-contacto`, `seccion-direccion`, `seccion-autoridades`, `seccion-paleta`, `seccion-previa`) submitting to `enviarFormularioPerfil(event)` `[formulario.blade.php:formPerfilInstitucional]`.

## Key Invariants & Rules
- **RBAC Write Protection**: Only `SUPER_ADMIN`, `ADMIN`, and `ADM` roles can modify fields or upload institutional logos; other roles receive disabled inputs and a read-only alert banner `[formulario.blade.php:$esAdmin]`.
- **Institutional Palette Presets**: Color pickers and presets synchronize CSS custom properties (`--ri-primary`, `--ri-accent`, `--ri-gold`) with the live preview tab `[formulario.blade.php:seccion-paleta]`.

## Side Effects & I/O
- Calls `app(\App\Services\PerfilInstitucionalService::class)->obtenerPerfil()` directly if `$perfil` is not pre-injected into the view context `[formulario.blade.php:obtenerPerfil]`.
- Triggers client-side handlers `cambiarSeccionTab`, `restaurarPerfilPorDefecto`, and `enviarFormularioPerfil` to persist institutional profile changes and logo uploads via AJAX `[formulario.blade.php:enviarFormularioPerfil]`.
