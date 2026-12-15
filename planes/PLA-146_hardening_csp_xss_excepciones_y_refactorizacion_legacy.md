# Plan de Acción PLA-146 — Hardening CSP/XSS Estricto, Saneamiento de Excepciones, Cierre de IDOR/CSRF y Compactación de Controladores Legacy

**ID del Plan:** PLA-146  
**Versión:** 1.0  
**Fecha:** 2026-11-20  
**Estado:** Implementado y Verificado  
**Agentes Responsables:** `orquestador`, `idea-to-prompt`, `seguridad`, `backend-laravel`, `frontend-livewire-filament`, `qa-tester`.

---

## 1. Contexto
Como segunda fase derivada de la auditoría integral ejecutada en PLA-144 (y tras la unificación visual global v2.1 en PLA-145), se atendieron las vulnerabilidades de XSS almacenado/DOM en módulos JS y vistas Blade/PDF, la fuga de detalles técnicos (`$e->getMessage()`) en endpoints JSON, el logout vulnerable a CSRF por `GET`, la protección de rutas `/api/v1/planteles/*` y `/sandbox` en producción, el IDOR en `EvaluatorController`, las últimas dos tablas sin paginación y la corrupción de saltos de línea en `PlantelesEmsController.php`.

---

## 2. Entregables Técnicos
1. **Sanitizador HTML Estricto (`HtmlSanitizerService.php`):** Basado en `DOMDocument` con allowlist de etiquetas/atributos y validación de URLs de imagen, integrado en `livewire/sala-examen.blade.php` y `dashboard/reconocimiento_carta_pdf.blade.php`.
2. **Mitigación DOM/Stored XSS en JS y Blade:** Escape completo en `admin.js`, `directorio-ems.js`, `examen.js` y creación segura de nodos `<option>` con `textContent` en `seccion_perfil.blade.php`.
3. **Saneamiento Centralizado de Excepciones (`App\Support\ErrorSeguro`):** Integrado en `RbacApiController`, `MisionInstintoController` y `PreferenciaUsuarioController` para evitar exponer SQL/tablas en JSON manteniendo mensajes de negocio `SQLSTATE 45000 / 1644`.
4. **Cierre de CSRF Logout, Rutas V1, IDOR Evaluador y Sandbox Producción:**
   - `/logout` restringido a `POST` con CSRF obligatorio (`routes/web.php` y `bootstrap/app.php`).
   - Eliminación de ruta duplicada sobrescrita `web.php:249`.
   - `/simulador`, `/sandbox` y `POST /sandbox/reiniciar` condicionados a `config('app.sandbox_enabled', !app()->isProduction())`.
   - `/api/v1/planteles/activar` y `/api/v1/planteles/actualizar` protegidos con `auth:api,web` y `throttle:60,1` en `/api/v1/ubicaciones/*`.
   - Protección anti-IDOR y exclusión por plantel en `EvaluatorController::finalizarVerificacion`, `reabrirVerificacion` y `reabrirExamen`, y autorización estricta en `ExploradorWorkspace::refrescar()`.
5. **100% Cobertura de Paginación en DataGrids:** Paginación `ri-datagrid` añadida a `gridDelegacionMision` (`seccion_alumnos.blade.php`) y `gridArcadeRanking` (`seccion_mision_instinto.blade.php`).
6. **Compactación de `PlantelesEmsController.php`:** Eliminación de miles de saltos de línea en blanco corruptos con verificación `php -l`.
7. **Suite Automatizada:** `tests/Feature/Pla146HardeningCspXssExcepcionesYLegacyTest.php`.
