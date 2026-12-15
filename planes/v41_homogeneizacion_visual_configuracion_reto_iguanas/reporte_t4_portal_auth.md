# Reporte T4 — Homogeneización del shell público y autenticación (PLA-041)

- **Agente:** `ui-portal-auth` (Frontend Livewire/Filament + UI)
- **Shared task:** `task-3` (T4)
- **Fecha:** 2026-10-22
- **Documento normativo aplicado:** [`docs/sistema-diseno-visual.md`](../../docs/sistema-diseno-visual.md)
- **Fuente de clases:** `api/resources/css/themes/theme-default.css` (leída, **no modificada**) y `api/public/css/theme-default.css` (bundle servido)

---

## 1. Archivos cambiados (14) + 1 eliminado

| Archivo | Cambio |
|---|---|
| `api/resources/views/components/layouts/app.blade.php` | Shell público homologado: fuentes sólo Inter + Montserrat, franja `ri-logo-strip`, barra `ri-nav-principal`/`ri-nav-link`/`ri-nav-icon`, CTA “Ingresar” con `ri-btn-gold`, contenedor general `ri-card`. Conserva `#body-home-content`, `wire:navigate`, menú móvil Alpine, `@vite`, `@livewireStyles`/`@livewireScripts`, anti-FOUC y el interceptor global de errores Livewire. Añadido `@stack('scripts')` para los scripts de vistas. |
| `api/resources/views/auth/login_plataforma.blade.php` | Reescrita sobre `<x-layouts.app>` + `ri-auth-card` (`ri-auth-header`/`ri-auth-body`/`ri-auth-footer`). Conserva MFA, Google OAuth, CSRF, `inputIdentificador`, `inputPassword`, `toggleIcon`, `recordar`, enlaces de recuperación/pre-registro y la ficha + visor del póster oficial. |
| `api/resources/views/auth/recuperar_contrasena.blade.php` | Reescrita dentro del layout y de la tarjeta única; conserva `identificador`, `old()`, `session('status')`, `$errors`, CSRF y action `url('/recuperar-contrasena')`. |
| `api/resources/views/auth/restablecer_contrasena.blade.php` | Reescrita dentro del layout y de la tarjeta única; conserva `password`, `password_confirmation`, `token`, `$correo`, `$curp`, `formRestablecer`, `btnSubmit`, ids `rule-*`, `eye1`/`eye2` y JS `togglePass`/`validarReglas`/`setRuleStatus`. |
| `api/resources/views/partials/header-logos.blade.php` | Sólo rutas oficiales `images/logos/{logo-tecnm,logo_itnn,logo-reto-iguana}.png`, `alt` oficiales, alturas 36–44 px (`h-9 sm:h-11`), contenedor `ri-logo-strip`, badge `ri-badge-accent`. Eliminados `onerror` y rutas duplicadas de `img/`. |
| `api/resources/views/partials/footer-institucional.blade.php` | Superficie `ri-footer` + tokens; mismos enlaces (privacidad/términos/contacto/redes/TecNM/transparencia), lema, dirección y texto legal. |
| `api/resources/views/partials/estilos-paleta-convocatoria.blade.php` | Paleta dinámica reducida a **acentos**: sólo emite `--ri-primary`, `--ri-primary-light`, `--ri-accent`, `--ri-accent-hover`, `--ri-gold` y **nunca** `--ri-header-*`/`--ri-sidebar-*`. Sin hexadecimales de respaldo; `html.dark` sólo ajusta sombras. Conserva el `<link>` a `asset('css/theme-default.css')` (id `link-tema-default-activo`). |
| `api/resources/views/partials/theme-toggle.blade.php` | Colores por tokens (`ri-text-gold`/`ri-text-accent`/`header-icon-btn`); conserva `id`, `showLabel`, `togglePlatformTheme()`. |
| `api/resources/views/partials/user-avatar.blade.php` | SVG y monograma con `var(--ri-*)`; conserva tamaños, lógica de género, fallback de foto, `aria-label` y wrapper `#avatar-*`. |
| `api/resources/views/partials/user-dropdown-menu.blade.php` | `ri-card`, `ri-badge`, `ri-text-*`, hovers con `var(--ri-*)`; conserva `userDropdownMenu`, `userMenuButton`, `topbarUserName`/`topbarUserRole`, `menuUserName`/`menuUserEmail`, `themeBtnLight`/`Dark`/`System`, opciones de menú y JS (`toggleUserMenu`, `cargarModuloAsincrono`, `setPlatformTheme`, `cerrarSesionPlataforma`). |
| `api/resources/views/components/buscador-codigo-postal.blade.php` | `ri-card-flat`, `ri-input`, `ri-select`, `ri-label`, `ri-error`, `ri-tabs`/`ri-tab`, `ri-badge`, `ri-empty`; conserva props, modos, `@this.call`, `select_asentamiento_rapido`/`select_asentamiento_municipio`, uppercase y textos. |
| `api/resources/views/components/buscador-plantel-procedencia.blade.php` | Igual criterio; conserva props, `wire:*`, `clave_plantel` y ficha del plantel. |
| `api/resources/views/components/tab-menu-panel.blade.php` | `ri-card`/`ri-card-flat` + indicadores por tokens; conserva `id`, `tab-menu-panel`, `tab-btn-item`, `tab-panel-body`, `data-step`, `wireClick` y `$slot`. |
| `api/resources/views/livewire/activar-cuenta.blade.php` | Módulo completo en tarjetas del tema (`ri-card`, `ri-input`, `ri-btn`, checklist); conserva `wire:submit="activarCuenta"`, `wire:model` (`contrasena`, `contrasena_confirmation`, `codigo_totp`), `secreto_totp`, `codigo_recuperacion`, `url_destino` y los tres estados (token inválido / éxito / formulario). |
| `api/resources/views/auth/login.blade.php` | **ELIMINADO** (ver §3). |

**No se tocó** `api/resources/css/**`, `api/public/css/**`, `api/public/build/**`, `emails/`, `exports/`, `dashboard/`, `filament/`, `api/.env`, BD ni `planes/bitacora.md`.

---

## 2. Estructura única de autenticación

Las tres pantallas comparten exactamente la misma jerarquía:

```
<x-layouts.app>
  section.ri-auth-card
    header.ri-auth-header        → logo ITNN 507×492 en chip circular blanco (88 px) + degradado institucional + h1/subtítulo
    div.ri-auth-body             → alertas ri-alert + formulario (ri-label / ri-input / ri-btn ri-btn-primary)
    footer.ri-auth-footer        → enlaces de regreso / pre-registro + pie institucional
```

`recuperar_contrasena` y `restablecer_contrasena` dejaron de ser documentos HTML independientes
(config `<script src="cdn.tailwindcss.com">` + `tailwind.config` con hex propios) y ahora viven
en el shell único, por lo que comparten tipografía, tokens y comportamiento claro/oscuro.

El *login* añade, **fuera** de la tarjeta, la ficha de la convocatoria activa (póster + datos
oficiales + visor `#posterModal`); es información institucional del portal y mantiene la cobertura
visual histórica del acceso.

---

## 3. `auth/login.blade.php` (42.5 KB): eliminado

Búsqueda exhaustiva en el proyecto (`api/**/*.php`, `*.blade.php`, rutas, controladores, tests,
componentes Livewire, config):

- **Una sola referencia viva:** `LoginWebController::mostrarLogin()` → `view('auth.login_plataforma')`.
- `view('auth.login')` sólo aparece en `planes/v11…v19` (histórico) y en `ejemplo/` (maqueta ajena
  al proyecto Laravel: `ejemplo/routes/web.php`).
- Ninguna ruta, controlador, test, `@include` ni componente lo referencia.

Al ser una vista huérfana (la antigua landing, sustituida por el componente Livewire
`App\Livewire\Paginas\Inicio`), se eliminó para no duplicar estilos ni hex fuera de norma.

---

## 4. Hexadecimales restantes (justificados)

Auditoría regex `#[0-9a-fA-F]{3,8}` sobre los 14 archivos: **un solo bloque**, en
`auth/login_plataforma.blade.php` (4 valores del isotipo oficial de Google:

`#4285F4`, `#34A853`, `#FBBC05`, `#EA4335`).

Justificación: son los colores corporativos obligatorios de la marca Google en el botón
“Ingresar con Google Institucional”; alterarlos incumple los lineamientos de la marca y no
pertenecen a la paleta institucional ITNN. Se documenta como **excepción de marca externa**.
(`#2026` del placeholder `Iguana#2026*` es texto, no color.)

---

## 5. Validación ejecutada

| Comprobación | Resultado |
|---|---|
| `C:\xampp\php\php.exe artisan view:cache` (en `api/`) | **OK** — “Blade templates cached successfully.” |
| `C:\xampp\php\php.exe artisan view:clear` | ejecutado al cierre (ver §7) |
| Render kernel `/login` | 200 (42.5 KB); contiene `ri-auth-card/header/body/footer`, `inputIdentificador`, `inputPassword`, Google, MFA, `posterModal`, ficha de convocatoria |
| Render kernel `/recuperar-contrasena` | 200 |
| Render directo `auth.restablecer_contrasena` con datos | OK; `ri-auth-card`, `formRestablecer`, `rule-*`, textos |
| Render kernel `/`, `/registro`, `/categorias`, `/convocatoria`, `/cronograma`, `/premiacion`, `/resultados`, `/contacto`, `/aviso-de-privacidad`, `/terminos-de-uso`, `/activar-cuenta/token-invalido` | 200 |
| Render kernel `/dashboard/admin` (usa `theme-toggle`, `user-dropdown-menu`, `user-avatar`, `estilos-paleta`) | 200; ids y opciones de menú presentes |
| Render de `tab-menu-panel`, `buscador-codigo-postal`, `buscador-plantel-procedencia`, `activar-cuenta` | OK |
| Fuentes prohibidas (Nunito/Lilita One/Kalam/Plus Jakarta) en mis archivos | 0 coincidencias |
| `!important` / `style="background:#…"` en mis archivos | 0 coincidencias |

No se ejecutó `npm run build`, ni la suite de tests, ni migraciones (corresponde a QA).

---

## 6. Riesgos y pendientes (para Lead / QA)

1. **Tests que codifican el diseño anterior** (deben actualizarse a PLA-041, no eliminarse):
   - `RedisenioUiMinimalistaYTemasTest::test_pantalla_login_incluye_logos_simetricos_y_campos_estilizados`
     espera `TecNM.png` (ruta duplicada `img/TecNM.png` prohibida por §6 del documento normativo;
     ahora se sirve `images/logos/logo-tecnm.png`). El resto de sus aserciones
     (`logo_itnn.png`, “Logo Oficial ITNN” vía `title`, “Iniciar Sesión”, “Acceder a la Plataforma”,
     `inputIdentificador`, `inputPassword`) **sí se conservan**.
   - `SidebarColapsableModoOscuroYAvatarTest::test_componente_avatar_renderiza_diferenciado_segun_genero_e_iniciales`
     espera `stroke="#14B8A6"` y `stroke="#F59E0B"`; ahora `stroke="var(--ri-accent-hover)"` /
     `stroke="var(--ri-amber)"`.
   - `RedisenioUiMinimalistaYTemasTest` (tests 4 y 6) espera hex `#142340` del sidebar: pertenece a
     `layouts/dashboard.blade.php` (fuera de mi alcance, T5).
2. **`--color-sidebar` heredado** ahora resuelve a `var(--ri-sidebar-bg)` (blanco en modo claro) en
   lugar de `#142340`. Sólo afecta a vistas de dashboard aún no homogeneizadas (T5); el portal y la
   autenticación no lo usan. Cuando T5 termine, el alias puede retirarse.
3. **Build de Tailwind (QA):** los hovers nuevos usan clases arbitrarias
   (`hover:bg-[var(--ri-surface-muted)]`, `hover:text-[var(--ri-accent)]`). Si el build fallara, se
   pierde el estado hover, nunca la estructura ni el contenido.
4. **Test v31 de portada (`SidebarFullHeightEIntegridadLoginPortadaTest`):** eliminado el
   split-screen, pero todas sus aserciones de contenido siguen presentes en la nueva vista
   (póster `convocatoria_2027.png`, `posterModal`, `abrirModalPoster()`, `cerrarModalPoster()`,
   “Convocatoria Oficial”, “Educación Media Superior”, “Inscripción Gratuita”, “4 Disciplinas”,
   “Login Único Institucional”, “Pre-Registro 2027”).
5. **Observación fuera de alcance:** `/privacidad` y `/terminos` no son URIs válidas
   (las reales son `/aviso-de-privacidad` y `/terminos-de-uso`, ambas 200); el manejador global
   convierte ese 404 en 500. No proviene de estos cambios.
6. **Concurrencia:** durante la validación se registró un `rename(...): Acceso denegado` en
   `storage/framework/views` por compilación Blade simultánea de varios agentes. No se reprodujo en
   ejecución aislada; conviene que QA compile con los demás agentes detenidos.

---

## 7. Cierre

- `view:cache` → OK; `view:clear` → ejecutado (caché limpia para la suite de QA).
- Tarea `task-3` marcada como **completed** y resumen enviado al Lead.
