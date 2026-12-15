# SPEC-015 — Consistencia BD–Formularios y Eliminación de Fallas Recurrentes

- **Estado:** `CERRADA` (`CUMPLE` — Veredicto independiente Agente `08`)
- **Fecha:** `2026-12-15`
- **Prioridad:** `P1` (Eliminación de errores `SQLSTATE[22001]` y `500` de vistas faltantes)
- **Zonas Protegidas:** `landing-home`, `login-home` y esquema BD **intactos**.

## 1. Entregables Ejecutados
1. `api/resources/views/partials/heroicons/globe-alt.blade.php`: parcial SVG `outline`/`solid` CSP-safe creado (elimina error `500 View not found`).
2. `api/app/Http/Controllers/PreferenciaUsuarioController.php`: `id_asentamiento` `max:5` + condición de actualización de domicilio ampliada con `$numExt`, `$numInt` e `$idAsent` (elimina pérdida silenciosa).
3. `api/app/Services/Planteles/PersonalPlantelService.php`: `id_asentamiento` `max:5` en los 3 métodos de captura de domicilio.
4. `api/app/Services/Planteles/PlantelEdicionYNotificacionService.php`: `tipo_sostenimiento` `max:20`, `director_telefono` `max:20`, `director_codigo_genero` `max:1|in:M,F,H,X`.
5. `api/app/Http/Controllers/FasesYDictamenesController.php`: `fecha_evento` incluye `after_or_equal:fecha_cierre_inscripcion`.

## 2. Verificación
- `Spec012` + `Spec013` + `Spec014` + `Spec015` + `Spec002` + `Pla159*` + `AccesoDatosSpOnlyTest`: **25 passed (248 assertions)**, `0` accesos directos BD.
