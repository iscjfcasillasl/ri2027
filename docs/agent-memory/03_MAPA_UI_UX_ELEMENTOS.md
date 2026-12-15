# Índice Breve de UI/UX, Zonas Protegidas y CSP (Complemento de GitNexus y `09`)

> **Política Objetivo:** `Content-Security-Policy: default-src 'self'` · Cero inline JS/CSS · Cero `.innerHTML` · Coherencia con `09_SISTEMA_DISENO_Y_VERSIONAMIENTO_UI.md`.
> **Línea Base Auditada:** `[2026-12-08 | PLAN-000]` sobre 168 vistas Blade, 3 módulos `resources/js/`, 75 scripts `public/js/`, `SecurityHeadersMiddleware.php` y `deploy/produccion-nativo-1k/apache2/retoiguana-vhost.conf`.

---

## 1. Mapa de Pantallas Clave, Zonas Protegidas y Estado CSP Real

| Vista / Módulo | Ruta Principal | Archivo(s) Base | Zona Protegida | Versión UI (`09`) | Estado CSP Real |
| :--- | :--- | :--- | :---: | :---: | :--- |
| `landing-home` | `GET /` (`/home` -> `/`) | `livewire/paginas/inicio.blade.php`, `components/layouts/app.blade.php` | `BLOQUEADO` | `v1.0.0` | **Parcial:** 0 `onclick=`, 0 `<script>` sin nonce, pero usa Alpine (`'unsafe-eval'`), 3 `style="..."` y CDNs externos. |
| `login-home` | `GET /login` | `auth/login_plataforma.blade.php`, `public/js/modulos/auth-portal.js` | `BLOQUEADO` | `v1.0.0` | **Estricto en JS (Nonce Enforced):** `script-src 'self' 'nonce-...'` + `script-src-attr 'none'`; 0 `onclick=`, 0 `style="..."`. Usa Google Fonts/CDN CSS. |
| `dashboard-shell` | `GET /dashboard` (`/dashboard/modulo/{modulo}`) | `layouts/dashboard.blade.php`, `dashboard/admin.blade.php`, `public/js/core/dashboard-shell.js` | Activo | `v1.0.0` | **Transicional (`'unsafe-inline'` en Modo B):** Shell limpio, pero sub-módulos `seccion_*.blade.php` acumulan `onclick=`, `<script>` sin nonce y `.innerHTML`. |
| `estudio-plantillas-v34` | `GET /dashboard/reconocimientos/estudio/{id?}` y `modulo=plantillas-documentos` | `reconocimientos/estudio_visual_v34.blade.php`, `dashboard/modulos/seccion_plantillas_documentos.blade.php`, `public/js/modulos/estudio-plantillas-unificado.js` | `DESIGN-LOCK v3.4` | `v3.4.0` | **Alto cumplimiento DOM:** Delegación `data-*`, JSON en `<script type="application/json">`. Pendiente empaquetar JS en Vite y autohospedar `/fonts/studio/*.woff2`. |
| `verificacion-publica-qr` | `GET /verificar-documento/{folio?}` | `publico/verificar_documento.blade.php`, `public/css/verificar-documento-v34.css` | `PROTEGIDO (DRM/CURP)` | `v3.4.0` | **100% CSP-Safe Nativo:** 0 JS inline, 0 `onclick=`, 0 `style="..."`, 0 exposición de CURP o clave DRM. |
| `editor-publicaciones-v34` | `GET /dashboard/publicaciones` y `modulo=publicaciones` | `publicaciones/editor_publicaciones_v34.blade.php`, `public/js/modulos/publicaciones-v34.js` | Activo | `v3.4.0` | **Alto cumplimiento DOM:** 0 `onclick=`, 0 `style="..."`, 0 `.innerHTML`, `<script type="module">` + JSON bootstrap. |
| `sala-examen-competitivo` | `modulo=aplicacion-fase1` (`/examen/{folio}`) | `dashboard/modulos/seccion_aplicacion_fase1.blade.php`, `public/js/modulos/sala-examen-dashboard.js` | Activo | `v1.0.0` | **Mixto:** 0 `onclick=` en Blade, pero carga MathJax CDN y tiene 9 `.innerHTML` en `sala-examen-dashboard.js`. |
| `mision-instinto-consola` | `GET /mision-instinto` y `modulo=mision-instinto` | `dashboard/modulos/seccion_mision_instinto.blade.php`, `public/js/mision-instinto/engine.js` | Activo | `v1.0.0` | **Parcial:** 0 `onclick=` y 0 `.innerHTML` en `engine.js`, pero 1 `<style>` y 1 `<script>` inline sin nonce en Blade. |
| `kit-modales-y-sepomex` | Transversal en `/dashboard/*` | `components/wizard-tabs.blade.php`, `components/buscador-domicilio-sepomex.blade.php`, `public/js/core/sepomex-unificado.js` | `ESTÁNDAR OFICIAL` | `v2.1.0` / `v1.0.0` | **SEPOMEX 100% CSP-Safe** (`0` inline, `0` `.innerHTML`). `wizard-tabs.js` tiene 2 `.innerHTML` y algunos modales conservan `onclick=` residuales. |
| `paneles-filament` | `GET /admin/*`, `GET /director/*` | `app/Providers/Filament/{Admin,Director}PanelProvider.php` | Activo (Secundario) | `v1.0.0` | **Parcial:** Requiere Alpine/Livewire (`'unsafe-inline'`/`'unsafe-eval'`) y tiene 6 `style="..."` en parciales de marca. |

---

## 2. Diagnóstico Forense de CSP y Brechas UX Críticas
1. **Colisión Crítica Laravel vs. Apache en Producción (`retoiguana-vhost.conf:83`):**
   - `SecurityHeadersMiddleware.php` envía Modo A estricto con `nonce` en `/login` y Modo B con `'unsafe-inline' 'unsafe-eval'` + CDNs (`jsdelivr`, `cdnjs`, `fonts.googleapis`, `accounts.google.com`) en el resto, junto con `Content-Security-Policy-Report-Only`.
   - En cambio, `deploy/produccion-nativo-1k/apache2/retoiguana-vhost.conf:83` fuerza `Header always set Content-Security-Policy "default-src 'self'; script-src 'self'; ..."`, lo que **sobrescribe a Laravel y bloquearía en producción** Livewire/Alpine, Google OAuth, MathJax/KaTeX/Chart.js/FontAwesome CDN y scripts inline pendientes.
2. **Deuda cuantificada hacia CSP `default-src 'self'` puro:**
   - `api/resources/views/` (168 Blade): **123 `onclick=`** en 18 vistas, **~265 `style="..."`** en UI (fuera de `emails/` y `exports/`), **21 `<script>` ejecutables sin nonce** y **1 `.innerHTML`**.
   - `api/public/js/` (75 archivos sin Vite): **148 `.innerHTML`** en módulos propios (`admin.js` [45], `directorio-ems.js` [38], `evaluador.js` [15], `examen.js` [13]) y **61 `onclick=`** en plantillas JS.
3. **Brechas UX de Misión Instinto frente a `.agent/rules/02-mision-instinto-bd-y-ux.md`:**
   - **Viewport Lock parcial:** `.game-viewport` usa `calc(100vh - 150px)` dentro de `dashboard.blade.php` con `overflow-y: auto` (no aplica `h-dvh w-screen overflow-hidden` salvo en Fullscreen).
   - **Presencia de contadores `n/N` y relojes visibles:** `engine.js` renderiza `Ronda ${ronda}/5`, `Nivel ${nivel}/15` y temporizadores `Tiempo: ${t}s` (líneas `2068, 2082, 2404, 2504, 2615, 2695, 2733, 2895`), y `seccion_test_vocacional.blade.php:60` muestra `#segundosEnPregunta`.
   - **Neuro-inclusión pendiente:** `0` implementación actual de **Modo Dislexia** y `0` implementación de **audio-lectura TTS** (`speechSynthesis`).
