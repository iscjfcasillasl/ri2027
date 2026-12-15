# Reporte T7 — Homogeneización visual de paneles Filament (PLA-041)

- **Tarea**: `task-6` · T7 (fase F del plan PLA-041)
- **Agente**: `ui-filament` (frontend-livewire-filament)
- **Fecha**: 2026-10-22
- **Alcance**: `api/app/Providers/Filament/**`, `api/resources/views/filament/**`, `api/resources/css/filament/admin/theme.css`
- **Documento normativo**: [`docs/sistema-diseno-visual.md`](../../docs/sistema-diseno-visual.md) · tokens en `api/resources/css/tokens.css`
- **Resultado global**: **OK** — ambos paneles cargan la hoja única `public/css/theme-default.css`, comparten la paleta de tokens y no queda CSS cromático con hex sueltos en las vistas Blade de Filament.

---

## 1. Archivos modificados

| Archivo | Cambio |
|---|---|
| `api/app/Providers/Filament/AdminPanelProvider.php` | Hook `PanelsRenderHook::HEAD_START` con `<link rel="stylesheet" href="{{ asset('css/theme-default.css') }}">` (Blade::render); paleta alineada a tokens; import muerto `Filament\Navigation\NavigationItem` eliminado. Rutas, middleware y recursos intactos. |
| `api/app/Providers/Filament/DirectorPanelProvider.php` | Mismo hook `HEAD_START` + paleta alineada; eliminados imports muertos `NavigationItem` y `FilamentInfoWidget`; eliminado `->brandName()` duplicado (se conserva el de la línea base del panel). Rutas, middleware y recursos intactos. |
| `api/app/Providers/Filament/PortalPanelProvider.php` | **ELIMINADO** (duplicado no registrado, id `'admin'`, ruta `'panel'`, sin uso). Ver §2. |
| `api/resources/views/filament/partials/theme-styles.blade.php` | Reescrito: pasa de 29 hex a **0 hex**; todo color por `var(--ri-*)`. Se conservan **todos** los selectores funcionales y `!important` (ocultar botones nativos de colapso, `.fi-sidebar-header` oculto, `.fi-sidebar` full-height 100vh/100dvh, sidebar/topbar, ítem activo, tabla, nprogress) y se añaden las clases de los parciales (`fi-sidebar-mid-toggle`, `fi-user-badge-*`, `fi-admin-footer*`, `fi-publicacion-*`, `fi-dot-*`) y scrollbar con `var(--ri-border)`. |
| `api/resources/css/filament/admin/theme.css` | Puente mínimo documentado y alineado a `var(--ri-*)`; **0 hex**. No se elimina (existe como referencia de build Tailwind de Filament), aunque ningún provider lo registra con `->viteTheme()` (los paneles usan la hoja pública). |
| `api/resources/views/filament/partials/topbar-header-brand.blade.php` | Retirado `style` cromático del contenedor y del separador (`#cbd5e1`) → clase `.fi-topbar-brand-divider`. Se conservan logos oficiales (`images/logos/*`), `alt`, dimensiones/alturas y estructura. |
| `api/resources/views/filament/partials/sidebar-mid-toggle.blade.php` | Retirados `bg-[#1b396a]`, `hover:bg-[#9d2449]` y `focus:ring-[#f59e0b]` → clase `.fi-sidebar-mid-toggle` (tokens). Se conservan Alpine (`$store.sidebar`), `x-bind:style` con `16.5rem/4.5rem`, ARIA e iconos. |
| `api/resources/views/filament/partials/user-role-badge.blade.php` | `text-[#1b396a]` → `.fi-user-badge-name` (`var(--ri-primary)`); `bg-[#10b981]` → `.fi-user-badge-dot` (`var(--ri-accent)`). Datos/rol intactos. |
| `api/resources/views/filament/partials/admin-footer.blade.php` | Eliminados todos los `style` con hex → clases `.fi-admin-footer*` con tokens. Se conserva logo ITNN y textos institucionales. |
| `api/resources/views/filament/admin/pages/publicacion-resultados-page.blade.php` | Retirados gradientes y clases cromáticas ad-hoc (teal/emerald/amber/rose) → clases del tema `ri-page-header`, `ri-page-title`, `ri-page-subtitle`, `ri-page-kicker`, `ri-card`, `ri-badge-*`, `ri-btn-*`, `ri-text-accent`, `ri-table`, más `fi-publicacion-*`/`fi-dot-*`. Se conservan `wire:click`, `wire:confirm`, `$this->…`, iconos y estructura. |
| `api/resources/views/filament/partials/topbar-triada-logos.blade.php` | (Fuera de la lista inicial, dentro del scope de escritura) retirado el hex `text-[#1b396a]` del fallback `onerror` → clase neutra slate. Parcial no usado por los providers (sólo por tests de QA); sin otros cambios. |

**No se modificó** ningún CSS de portal/dashboard, vistas públicas, auth, `.env`, BD ni bitácora. No se crearon rutas, middleware ni recursos nuevos. No se requirió ninguna clase nueva fuera del tema: las clases añadidas viven en `theme-styles.blade.php` (hoja de los paneles).

## 2. Paleta de paneles (compartida)

Ambos providers declaran exactamente:

```php
'primary' => Color::hex('#11244d'), // --ri-primary
'success' => Color::hex('#0f766e'), // --ri-accent
'warning' => Color::hex('#f59e0b'), // --ri-amber
'danger'  => Color::hex('#9d2449'), // --ri-danger
'info'    => Color::hex('#1f5cad'), // --ri-info
'gray'    => Color::Slate,
```

## 3. `PortalPanelProvider`: eliminado y referencias

- `bootstrap/providers.php` sólo registra `AdminPanelProvider` y `DirectorPanelProvider` → el duplicado (id `'admin'`, ruta `'panel'`, `->default()`) era código muerto.
- **Referencia detectada (la única en código)**: `api/tests/Feature/FilamentPanelTriadaLogosSidebarTest.php` (import + caso 3 `test_portal_panel_provider_base_reutilizable`). Decisión del Lead: eliminar el provider; **no** tocar tests (propiedad de QA). QA debe quitar ese import/caso al actualizar el test a PLA-041. Tras eliminarlo no queda ninguna referencia en `app/`, `config/`, `routes/`, `bootstrap/` ni `composer.json`; sólo menciones históricas en `planes/v24_*`, `planes/v25_*` y `planes/v41_*/plan_de_accion.md`.
- **Otras referencias**: el mismo test de QA también exige el diseño anterior (`#1b396a`, `#f59e0b`, `#f4f6f9`, `background-color: #11244d !important` en `theme-styles`) y `bg-[#10b981]` en el badge; con PLA-041 fallará hasta que QA lo actualice. No es un fallo de esta implementación.

## 4. Hex restantes y justificación

| Ubicación | Hex | Justificación |
|---|---|---|
| `AdminPanelProvider` / `DirectorPanelProvider` (`->colors`) | `#11244d`, `#0f766e`, `#f59e0b`, `#9d2449`, `#1f5cad` | Requeridos por la API de Filament (`Color::hex`), que no acepta variables CSS. Son **exactamente** los valores canónicos de `tokens.css` y quedan documentados en el propio provider. |
| `api/resources/views/filament/**/*.blade.php` | **ninguno** | Verificado por grep: 0 coincidencias de `#rgb/#rrggbb`. |
| `api/resources/css/filament/admin/theme.css` | **ninguno** | Puente documentado sólo con `var(--ri-*)`. |

Los únicos `style="…"` que permanecen en los parciales son **geométricos no cromáticos** (alto/ancho/`object-fit` de los logos para evitar CLS, `display:none` del brand del sidebar y `x-bind:style` del toggle). Se conservan por requisito de alturas/JS.

## 5. Validación ejecutada (sólo comandos permitidos)

En `api/` con `C:\xampp\php\php.exe`:

| Comando | Resultado |
|---|---|
| `php artisan config:clear` | `INFO Configuration cache cleared successfully.` |
| `php artisan route:list` | OK, exit code 0; se listan `admin` y `director` (login, dashboards, `admin/publicacion-resultados`) sin errores. |
| `php artisan view:cache` | `INFO Blade templates cached successfully.` |
| `php artisan view:clear` | `INFO Compiled views cleared successfully.` |

Validaciones adicionales de criterio (sin suite de tests):

1. Bootstrap de Laravel + introspección de los dos paneles:
   - `admin` y `director` registran el hook `HEAD_START` con
     `<link rel="stylesheet" href="http://localhost/retoiguana/api/public/css/theme-default.css">`.
   - `HEAD_END` (theme-styles) contiene **57 usos de `var(--ri-*)`**.
   - Paleta resuelta en ambos: primary/success/warning/danger/info y `gray` = escala Slate.
2. Render HTTP real de las páginas de acceso (kernel HTTP):
   - `GET /admin/login` → **200**; `GET /director/login` → **200**.
   - Ambas incluyen `css/theme-default.css`, `.fi-sidebar`, `fi-topbar-header-brand`, `fi-sidebar-mid-toggle` y **ya no** contienen `#1b396a`.
3. `grep` de hex en `api/resources/views/filament/**` → 0 coincidencias.
4. `grep` de `PortalPanelProvider` y de `viteTheme|theme.css` en `app/` → sin referencias.

No se ejecutó `npm run build`, ni migraciones, ni la suite de tests (según instrucción).

## 6. Riesgos y notas

1. **Tests de QA desalineados** (bloqueante sólo para la suite): `FilamentPanelTriadaLogosSidebarTest` (caso 3 y asserts de hex), `SidebarFullHeightEIntegridadLoginPortadaTest` (asserts de `#11244d`, `#080d1e`, `#cbd5e1`, `#14b8a6` y `html.dark .fi-sidebar`) y `ComiteConvocatoriaYDisenoSidebarTest` (asserts `#f4f6f9`, `#1b396a`) codifican el diseño v24. Fase G (QA) debe actualizarlos a PLA-041; esta tarea no tocó tests.
2. **Sidebar en modo claro**: al usar `var(--ri-sidebar-bg)` (blanco en claro, marino en `html.dark`), el sidebar de Filament queda blanco con iconos teal y activo `--ri-sidebar-active-*`. Es lo que define `docs/sistema-diseno-visual.md` §3 para modo claro; los paneles usan `->darkMode(false)`. Si se desea sidebar marino permanente en claro, implicaría fijar tokens en el provider/hoja del panel (decisión del Lead; no se hizo para no duplicar hex).
3. **`theme.css` no se carga**: los paneles no registran `->viteTheme()`; se deja como puente documentado (no se elimina por si un build de Filament lo referencia). La hoja efectiva es `public/css/theme-default.css` + `theme-styles.blade.php`.
4. **`public/css/theme-default.css` es generado**: si alguien regenera el bundle (`retoiguana:publicar-tema`) no afecta a los paneles, que sólo consumen tokens/clases estables. No se editó el bundle.
5. **Parcial `topbar-triada-logos.blade.php`** no lo usan los providers (sólo tests); se dejó limpio de hex pero con sus utilidades Tailwind históricas.
6. **Orden de carga**: `HEAD_START` coloca la hoja antes de los estilos de Filament y de `theme-styles`; `theme-styles` usa `!important` sólo donde debe vencer a Filament, igual que antes.

## 7. Siguiente paso

QA (fase G): actualizar `FilamentPanelTriadaLogosSidebarTest` (quitar `PortalPanelProvider` y asserts de hex) y los tests de diseño v24 a la especificación PLA-041; después `npm run build`, `retoiguana:publicar-tema --check` y suite completa sobre `reto_iguanas`.
