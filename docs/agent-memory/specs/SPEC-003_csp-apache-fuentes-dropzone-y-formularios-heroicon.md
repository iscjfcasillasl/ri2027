# SPEC-003 — Conciliación CSP Apache–Laravel, Fuentes Locales, Componente Global Drag & Drop de Imágenes y Formularios Proporcionales con Heroicons

- **Estado:** `CERRADA` (`CUMPLE` — Veredicto independiente Agente `08`)
- **Fecha:** `2026-12-15`
- **Prioridad:** `P1` (Seguridad CSP Producción + Sistema de Diseño UI `v1.2.0`)
- **Zonas Protegidas:** `landing-home`, `login-home`, `verificador-publico-qr` y esquema BD **intactos** (`0` modificaciones).

## 1. Objetivo
1. Eliminar la colisión crítica de `Content-Security-Policy` entre Apache 2.4 (`retoiguana-vhost.conf`) y Laravel (`SecurityHeadersMiddleware.php`) y habilitar `frame-src 'self' blob:`.
2. Autohospedar las tipografías oficiales `Inter` y `Montserrat` en el shell autenticado (`/dashboard`) sin dependencia de Google Fonts.
3. Implementar el servicio único backend `ImagenInstitucionalService` (5 perfiles oficiales, validación binaria `finfo` + `getimagesize` + canal alfa PNG, nombres ULID, miniaturas WebP y limpieza de huérfanos) y el componente global Drag & Drop `<x-ui.image-dropzone>` + `ri-image-dropzone.js` (100% CSP-safe).
4. Estandarizar el kit de formularios proporcionales con Heroicon interno (`<x-ui.heroicon>`, `<x-ui.input>`, `<x-ui.select>`, `<x-ui.textarea>`) y protección global anti-doble envío / dirty-state (`ri-form-guard.js`), adoptándolo en `seccion_perfil.blade.php` y compilando el tema oficial (`theme-default.css`).

## 2. Entregables Ejecutados
- **CSP Apache–Laravel y Fuentes Locales:**
  - `deploy/produccion-nativo-1k/apache2/retoiguana-vhost.conf`: `Header always setifempty Content-Security-Policy` y `Permissions-Policy ... camera=(self)`.
  - `api/app/Http/Middleware/SecurityHeadersMiddleware.php`: incorporación de `frame-src 'self' blob:`.
  - `api/public/css/fonts-locales.css` + `api/resources/views/layouts/dashboard.blade.php`: carga local de `Inter` y `Montserrat` y scripts diferidos `ri-image-dropzone.js` y `ri-form-guard.js`.
- **Servicio de Imágenes y Derivados WebP:**
  - `api/app/Services/Media/ImagenInstitucionalService.php`.
- **Kit UI Global (100% tokens `var(--ri-*)`, 0 `.innerHTML`, 0 `onclick=`):**
  - `api/resources/views/components/ui/{heroicon,input,select,textarea,image-dropzone}.blade.php`
  - `api/public/js/core/{ri-image-dropzone,ri-form-guard}.js`
  - `api/resources/css/themes/theme-default.css` -> publicado en `api/public/css/theme-default.css` (`php artisan retoiguana:publicar-tema`).
  - Adopción en `api/resources/views/dashboard/modulos/seccion_perfil.blade.php` (`#formPerfilGeneralUsuario`).

## 3. Verificación y Evidencia
- `php artisan retoiguana:auditar-acceso-datos`: `0` accesos directos.
- `php artisan test tests/Feature/Spec003CspApacheFuentesDropzoneYFormulariosHeroiconTest.php tests/Feature/Pla147HardeningFase3CspNonceExcepcionesYDescomposicionTest.php tests/Feature/AccesoDatosSpOnlyTest.php`: **12 passed (102 assertions)**.
- **Agente `08` (Validador Independiente):** Detectó y validó corrección de `color: var(--ri-text-inverse)` en `.ri-btn-danger-outline:hover`, emitiendo veredicto final **`CUMPLE`**.
