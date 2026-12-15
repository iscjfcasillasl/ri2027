# Tema Institucional por Defecto (`api/resources/css/themes`)

Definición de clases utilitarias y componentes visuales institucionales (`.ri-*`, `.login-shell`, `.login-hero`, `.login-panel`) consumidos por las vistas Blade, Livewire y Filament.

## Interface

- `theme-default.css` — Reglas de componentes visuales (`.ri-btn`, `.ri-card`, `.ri-input`, `.ri-badge`, `.login-shell`) basadas exclusivamente en variables `--ri-*` definidas en `../tokens.css` (`[theme-default.css:.ri-btn]`).

## Key Invariants

- **Sincronización de Bundle**: Concatenado junto con `../tokens.css` para producir `public/css/theme-default.css` (`[theme-default.css]`).

## Side Effects

- Ninguno (`[theme-default.css]`).
