# Manual Técnico — CSP Apache–Laravel, Kit UI Global, Medios WebP y Tuning BD

> **Última actualización:** `[2026-12-15 | SPEC-003 / SPEC-005 / SPEC-006]`  
> **Versión Modelo BD:** `v1.3.0` · **Versión Visual (`09`):** `tokens-y-tema-global v1.2.0` · `kit-formularios-base v1.2.0`

## 1. Conciliación CSP Apache 2.4 y Laravel 13
- **Apache (`deploy/produccion-nativo-1k/apache2/retoiguana-vhost.conf`):**
  - Usa `Header always setifempty Content-Security-Policy` para respaldar archivos estáticos sin sobrescribir el `nonce` criptográfico por petición que emite Laravel.
  - `Permissions-Policy` habilita `camera=(self)` para captura de fotografía/verificación.
- **Laravel (`api/app/Http/Middleware/SecurityHeadersMiddleware.php`):**
  - Emite `Content-Security-Policy` enforced en todas las rutas, incluyendo `frame-src 'self' blob:` para vistas previas PDF.
  - En `/login`, `/recuperar-contrasena` y `/restablecer-contrasena*` aplica `script-src 'self' 'nonce-...'` + `script-src-attr 'none'`.
- **Fuentes Autohospedadas:** `api/public/css/fonts-locales.css` sirve `Inter` y `Montserrat` desde `api/public/fonts/` y `api/public/vendor/fonts/` (cero peticiones a `fonts.googleapis.com` en `layouts/dashboard.blade.php`).

## 2. Servicio de Imágenes y Kit UI Global (100 % CSP-Safe)
- **Backend (`api/app/Services/Media/ImagenInstitucionalService.php`):**
  - 5 perfiles: `firma_sello` (PNG con canal alfa obligatorio, máx. 2 MB), `logo_institucional` (3 MB), `avatar_usuario` (2 MB, 200×200..4096×4096), `fondo_plantilla` (8 MB) y `evidencia_noticia` (5 MB).
  - Validación binaria (`finfo` + `getimagesize` + cabecera PNG IHDR/`tRNS`), nombres ULID, miniaturas `.webp` y limpieza de archivos huérfanos.
- **Persistencia de Avatares (`PreferenciaUsuarioController.php`):**
  - Escribe y elimina mediante `Storage::disk('public')` (evitando errores de symlink/permisos en Windows/Ubuntu) y persiste vía `sp_actualizar_avatar_personal` / `sp_eliminar_avatar_personal`.
- **Componentes Blade (`api/resources/views/components/ui/`):**
  - `<x-ui.heroicon>`, `<x-ui.input>`, `<x-ui.select>`, `<x-ui.textarea>` (grid proporcional `span="xs|sm|md|lg|full"` + Heroicon interno) y `<x-ui.image-dropzone>`.
- **Scripts Core:** `api/public/js/core/ri-image-dropzone.js` y `api/public/js/core/ri-form-guard.js` (anti-doble envío y dirty-state).
- **Compilación de Tema:** Editar `api/resources/css/themes/theme-default.css` usando únicamente `var(--ri-*)` y ejecutar `php artisan retoiguana:publicar-tema`.

## 3. Tuning de Índices BD (`EXPLAIN` — `SPEC-005`)
- **Migración reversible:** `api/database/migrations/2026_12_15_000166_spec005_indices_optimizacion_historial_y_planteles.php`.
- `historial_alumnos_plantel`: eliminado índice duplicado `idx_hap_plantel_fechafin`; creado `idx_hap_curp_inicio_plantel (curp, fecha_inicio, clave_plantel)`.
- `planteles_medio_superior`: creado `idx_planteles_subsistema_activo_del (codigo_subsistema, activo, deleted_at)` (`EXPLAIN`: de `type=ALL, rows=13558` a `type=ref, rows=7, Using where; Using index`).

## 4. Cierre de Hardening CSP, Integridad ABAC y Servicio Python (`[2026-12-15 | SPEC-007 / SPEC-008]`)
- **Sala de Examen y Test Vocacional L1:** `sala-examen-dashboard.js` migrado a DOM API puro (`0` `.innerHTML`, `0` `onclick=`) y `seccion_test_vocacional.blade.php` a delegación `data-voc-action` / `data-voc-change-opcion` (`0` `onclick=`, `0` `onchange=`).
- **Integridad ABAC (`Modelo v1.4.0`):** Migración `2026_12_15_000167_spec008_fks_usuario_planteles_integridad_abac.php` agrega `fk_usuario_planteles_persona` y `fk_usuario_planteles_plantel`.
- **Servicio Python Nativo (`:8005`):** `python/generador_actas_constancias.py` exige `RETO_IGUANA_ACTAS_SECRET` (cero secreto quemado) y `deploy/produccion-nativo-1k/systemd/retoiguana-analitica-py.service` gestiona `servidor_analitica.py` en `127.0.0.1:8005`.
