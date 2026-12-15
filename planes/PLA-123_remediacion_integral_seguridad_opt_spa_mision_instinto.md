# PLA-123: Remediación Integral — Seguridad, Optimización BD/Cache, Shell SPA Asíncrono, Realismo Misión Instinto e Imparcialidad Absoluta

## 1. Contexto y Metodología
En seguimiento al análisis profundo de la plataforma **Reto Iguana ITNN** ejecutado bajo `/idea-to-prompt`, `/python-analitica-ia`, **Elephant-Goldfish Model (EGM)** (`design_draft_pla123.md` auditado en cero-contexto por subagentes `a35fdb30` y `0b6f309d`), análisis de grafo con **GitNexus** y validación de doble nivel **Harness²** (`Propose–Probe–Compose`), se consolidó la remediación integral en cuatro frentes de trabajo (WS1–WS4) asegurando adherencia total a las 14 Reglas Absolutas (`AGENTS.md`).

---

## 2. Frentes de Trabajo Ejecutados

### WS1 — Seguridad, Autenticación, Sesiones Únicas y RBAC/ABAC Estricto
* **Control de acceso en paneles Filament y rutas internas:**
  * `api/app/Models/User.php` (`canAccessPanel()`): restricción por ID de panel (`admin` y `director`) bloqueando cuentas `ALUM` y roles no administrativos.
  * `api/app/Http/Middleware/BloquearEscrituraSandboxMiddleware.php`: aislamiento estricto de mutaciones sobre sesiones Sandbox iniciadas vía `/simulador` o `/sandbox` (`session('es_sesion_sandbox')`) mediante lista blanca explícita.
  * `api/app/Http/Middleware/VerificarSesionUnica.php` y `api/app/Services/AutenticacionSesionUnicaService.php` (`esSesionActivaValida()`): exclusión segura de rutas de cierre (`/logout`, `/api/logout`) y validación estricta de `token_sesion_activa` sin falsos positivos en llamadas `actingAs()` sin sesión web.
  * `api/app/Http/Controllers/LoginWebController.php`: cierre del endpoint directo `POST /auth/google` sin callback OAuth 2.0 verificado, limpieza de tokens al cerrar sesión y cabecera `Cache-Control: no-store`.
  * `api/app/Http/Controllers/RbacApiController.php` (`consultarResultadosPublicos()`): eliminación de `curp_alumno` y `correo_electronico` en respuestas públicas.
  * `api/app/Services/ResultadosInstitucionalesService.php`: reemplazo de planteles demo predeterminados (`18DIT0001A`) por bloqueo explícito `403` ante cuentas `SCHOOL` (`DIR_EMS`, etc.) sin afiliación de plantel activa.
  * Mantenimiento estricto de línea base `0` en `AccesoDatosSpOnlyTest`.

### WS2 — Optimización de Base de Datos, Vistas, Índices, Búsqueda Postal Unificada y Analítica Python
* **Migración `2026_11_12_000117_optimizacion_vistas_indices_y_saneamiento_pla123.php`:**
  * Creación de vistas optimizadas SP-Only (`vw_historial_alumnos_activos_resumen`, `vw_estado_situacional_examenes_plantel`, `vw_estado_situacional_macroareas_plantel`, `vw_estado_situacional_reactivos_plantel`, `vw_horarios_ventanas_resumen`) e índices B-Tree verificados (`EXPLAIN` sobre `vista_consulta_codigo_postal` con `ref`, `rows: 1`), más `sp_rbac_actualizar_rol_cuenta`.
* **Búsqueda Postal Unificada sin Switcheo (`CatalogoPostalService::buscarUbicacionesUnificadas()`):**
  * Resolución natural unificada por prefijo de Código Postal, localidad/colonia, municipio o estado en una sola consulta caché-respaldada (`/api/v1/ubicaciones/buscar` público para pre-registro y `/dashboard/ubicaciones/buscar` autenticado).
* **Microservicio Python (`python/servidor_analitica.py`):**
  * Parametrización dinámica mediante `APP_VERIFY_BASE_URL` en lugar de la URL heredada `ciencias-basicas`.

### WS3 — Shell Institucional Fijo, Menú Dinámico por Rol y Carga Asíncrona SPA
* **Diseño Homogéneo (`docs/main` & `docs/sistema-diseno-visual.md`):**
  * Fuente tipográfica autohospedada (`api/public/vendor/fonts/montserrat-latin-var.woff2`) integrada en `api/resources/css/themes/theme-default.css` y publicada mediante `php artisan retoiguana:publicar-tema` (`65,652 bytes`).
  * Parciales Heroicons completos (`scale.blade.php`, `document-check.blade.php`) y erradicación de color hex heredado `#14b8a6` en `dashboard/perfil_institucional/formulario.blade.php`.
  * Shell SPA (`api/public/js/core/dashboard-shell.js`): registro/ejecución de funciones de limpieza al cambiar de módulo (`registrarCleanup()`, `ejecutarCleanups()`), eliminación de `location.reload()` y cabeceras `X-User-Curp`, delegación CSP sin `onclick` inline en sidebar/módulos y corrección de variable `$macroareas` en `seccion_estado_situacional_plantel.blade.php`.

### WS4 — Misión Instinto Realista, Cero Jerga Técnica e Imparcialidad Institucional Absoluta
* **Imparcialidad Total fuera de `landing-home` (`inicio.blade.php`):**
  * `api/app/Services/PerfilPsicometricoIntegralService.php`: cálculo neutral sobre las 15 macroáreas universales (`vw_mision_instinto_macro_areas`), retornando `'carrera_recomendada' => 'NEUTRO'` y `'nombre_carrera_itnn' => null`.
  * `api/app/Http/Controllers/MisionInstintoController.php` (`finalizarSesion()`): exposición explícita de `'carrera' => 'NEUTRO'` y eliminación de sesgo institucional.
  * `api/app/Services/EvaluacionPsicometricaService.php`: eliminación de términos clínicos y abreviaturas (`RIASEC`, `CI ~`, `Rango Muy Superior`) sustituidos por descriptores neutrales de intereses vocacionales y desempeño lógico-abstracto porcentual.
  * `api/resources/views/dashboard/modulos/seccion_mision_instinto.blade.php`: consulta corregida a `vw_mision_consentimientos` por `curp_alumno`, casillas sin pre-marcado (`OTORGADO` explícito), delegación `[data-mi-action]` con cleanup SPA y remoción de jerga (`LGPDPPSO`, `5FN`, etc.).
  * `api/public/js/mision-instinto/engine.js`: escenas Canvas realistas por capas (`bg-title.png`, proporciones Tekí con sombra de contacto), `MAPA_CANONICO_MACRO_AREA` y `R4_ECOSISTEMA_VIVO` en lugar de `ITIC`/`IGEM`/`IDCO`/`R4_CAMPUS_ITNN`, eliminación de códigos internos (`R-PROV-*`, `R-FRACASO-*`) y temporizadores distractores visibles en N4M2/N5M1, cierre seguro de audio (`SoundFX.close()`) e integración con `DashboardShell.registrarCleanup()`.

---

## 3. Verificación Post-Edición y Cumplimiento DoD
* **Suite PHPUnit Completa (`cd api; php artisan test`):** **564 passed (8,184 assertions)**, 0 fallos, 0 omitidas.
  * Incluye `Pla123RemediacionIntegralTest` (`7 passed`), `AccesoDatosSpOnlyTest` (`2 passed`), `ZeroTrustPoLPSecurityTest` (`3 passed`), `SeguridadMfaSesionUnicaTest`, `Pla122EstadoSituacionalYPortalTest`, `Pla121GobernanzaSesionesYJuegoTest`, `AdversarialAlgoritmosYIntegridadPla118Test`, `AdversarialIntegridadNegocioPla117Test` y `HomogeneizacionVisualConfiguracionTest`.
* **Microservicio Python:** `python -m py_compile python/servidor_analitica.py` y `python -m unittest python/test_analitica.py` -> **Ran 3 tests OK**.
* **Validación JS (`node -c`) y Sintaxis PHP (`php -l`):** Cero errores en todos los archivos JS y PHP intervenidos.
* **Tema CSS:** `php artisan retoiguana:publicar-tema --check` -> Sincronizado (`65,652 bytes`).
* **Saneamiento Demo:** `CALL sp_sanear_cuentas_demo()` ejecutado con éxito.
