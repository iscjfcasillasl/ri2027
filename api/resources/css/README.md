# Fuente Única de Tokens y Estilos CSS (`api/resources/css`)

Hojas de estilo fuente del sistema de diseño visual institucional ITNN para **Reto Iguana**, compiladas hacia `api/public/css/theme-default.css` mediante `php artisan retoiguana:publicar-tema` y empaquetadas con Tailwind CSS v4 + Vite.

## Interface

- `tokens.css` — Variables CSS raíz (`:root` y `.dark`) que definen la paleta institucional (`--ri-navy`, `--ri-tecnm`, `--ri-primary`, `--ri-accent`, `--ri-gold`, `--ri-guinda`), tipografías (`--ri-font-sans`, `--ri-font-display`) y tokens semánticos de superficie y borde (`[tokens.css::root]`).
- `app.css` — Punto de entrada CSS de Vite que importa Tailwind CSS v4, `tokens.css` y `themes/theme-default.css` (`[app.css]`).
- [themes](./themes/README.md) — Tema institucional por defecto (`theme-default.css`) con componentes reutilizables `.ri-*`.
- [filament](./filament/README.md) — Hojas de estilo específicas para los paneles administrativos Filament.

## Key Invariants

- **Fuente Única de Verdad**: `tokens.css` y `themes/theme-default.css` constituyen la única fuente autorizada de estilos; `public/css/theme-default.css` es un artefacto generado y verificable con `php artisan retoiguana:publicar-tema --check` (`[tokens.css::root]`).

## Side Effects

- Ninguno en tiempo de ejecución; consumido por el comando `PublicarTemaCss` y el compilador Vite (`[app.css]`).
