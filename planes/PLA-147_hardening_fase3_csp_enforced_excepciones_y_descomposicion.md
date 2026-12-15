# Plan de Acción PLA-147 — Fase 3 Final: CSP Enforced con Nonce Criptográfico, Cero `onerror=` Inline, Saneamiento 100 % de Excepciones y Descomposición Modular de `PlantelesEmsController`

**ID del Plan:** PLA-147  
**Versión:** 1.0  
**Fecha:** 2026-11-20  
**Estado:** Implementado y Verificado  
**Agentes Responsables:** `orquestador`, `seguridad`, `backend-laravel`, `frontend-livewire-filament`, `qa-tester`, `harness-loop`.

---

## 1. Contexto
Tras concluir PLA-144 (remediación crítica inicial), PLA-145 (integración global Wizard & Tabs v2.1) y PLA-146 (hardening Fase 2), quedaba pendiente la Fase 3 final para cerrar integralmente todas las recomendaciones de seguridad y arquitectura: migrar los bloques `<script>` inline de autenticación/layouts/estado situacional, erradicar el 100 % de manejadores `onerror=` en Blade, elevar `SecurityHeadersMiddleware` a `Content-Security-Policy` **ENFORCED** con `nonce` criptográfico por petición, eliminar el 100 % de fugas crudas de `$e->getMessage()` en los 12 controladores restantes y descomponer `PlantelesEmsController.php` en servicios cohesivos de dominio.

---

## 2. Entregables Técnicos
1. **Saneamiento 100 % Global de Excepciones (`ErrorSeguro`):**
   - Eliminación total de respuestas JSON crudas con `$e->getMessage()` en `BancoReactivosController`, `CoordinadorPlantelController`, `FasesYDictamenesController`, `MisionInstintoController`, `NoticiasInstitucionalesController`, `OrientadorYContingenciasController`, `ParticipantesInstitucionalesController`, `PerfilInstitucionalController`, `PlantelesEmsController`, `PlantillasDocumentosController`, `PsicometricoEstudianteController` y `ResultadosInstitucionalesController`.
2. **Descomposición Modular de `PlantelesEmsController.php` (16,925 → 1,298 líneas):**
   - Creación de 3 servicios cohesivos de dominio bajo `SP-Only` y tipado estricto:
     - `app/Services/Planteles/UbicacionesNacionalesService.php`
     - `app/Services/Planteles/PersonalPlantelService.php` (corrigiendo también el cast `(int)` sobre la clave natural `id_asentamiento`)
     - `app/Services/Planteles/PlantelesV1YActivacionService.php` (agregando validación estricta de mimes `png,jpg,jpeg,webp` bloqueando `.svg`/ejecutables en `logo_plantel`)
   - Inyección por constructor en `PlantelesEmsController.php` conservando 100 % de contratos HTTP y rutas.
3. **Hardening CSP Enforced con Nonce Criptográfico y Migración de Scripts/Handlers Inline:**
   - Creación de `public/js/core/theme-boot.js` (anti-FOUC síncrono desde `data-*` y captura global CSP-safe para `data-ri-fallback-src`, `data-ri-fallback-hide`, `data-ri-fallback-badge` y `data-ri-avatar-img`).
   - Creación de `public/js/modulos/auth-portal.js` y retiro completo de scripts inline en `login_plataforma.blade.php`, `recuperar_contrasena.blade.php` y `restablecer_contrasena.blade.php`.
   - Creación de `public/js/modulos/estado-situacional.js` leyendo `<script type="application/json" id="riSituacionalChartsData">` en `seccion_estado_situacional_plantel.blade.php` y soporte de propagación de `csp-nonce` + omisión segura de `application/json` en `dashboard-shell.js`.
   - Migración del 100 % de los 42 atributos `onerror="..."` en todas las vistas Blade (`0` restantes).
   - Actualización de `SecurityHeadersMiddleware.php`: nonce criptográfico único por petición (`Vite::useCspNonce` + `View::share('cspNonce')`), `Content-Security-Policy` **ENFORCED** global y política estricta sin `'unsafe-inline'` ni `'unsafe-eval'` (`script-src 'self' 'nonce-...'` + `script-src-attr 'none'`) en rutas de autenticación.
4. **Suite Automatizada:** `tests/Feature/Pla147HardeningFase3CspNonceExcepcionesYDescomposicionTest.php`.

---

## 3. Verificación
- **Linting estático:** `php -l` limpio en 16 archivos PHP (middleware, 3 servicios nuevos, 12 controladores y suite); `node --check` limpio en `theme-boot.js`, `auth-portal.js`, `estado-situacional.js` y `dashboard-shell.js`.
- **Auditoría automatizada:** `0` atributos `onerror=` en todo `api/resources/views/`, `0` scripts inline ejecutables en vistas de autenticación, layouts principales y `seccion_estado_situacional_plantel`, `0` fugas crudas de `$e->getMessage()` en controladores.
- **Suite PHPUnit (12 suites):** **67/67 pasados (576 assertions), 0 failures, 0 errors, 0 deuda `SP-Only`** (`37.42s`).
