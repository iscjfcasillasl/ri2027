# SPEC-014 — Blindaje de Seguridad OWASP / RBAC / ABAC

- **Estado:** `CERRADA` (`CUMPLE` — Veredicto independiente Agente `08`)
- **Fecha:** `2026-12-15`
- **Prioridad:** `P0` (Cierre de 3 vulnerabilidades Críticas y 3 Altas/Medias)
- **Zonas Protegidas:** `landing-home`, `login-home` y esquema BD **intactos**.

## 1. Controles Implementados
1. `ReconocimientosStudioController::descargarKardexEstudiante`: rol efectivo vía `RbacAutorizacionService::obtenerRolEfectivo()`, aislamiento ABAC por plantel (`vw_alumnos_perfil.clave_plantel_actual`) para roles `SCHOOL` y `403` para roles no autorizados.
2. `PlantelesEmsController::obtener`: validación `tienePermisoEdicion($user)` bloqueando `ALUM` con `403` (cero fuga PII de directores).
3. `FasesYDictamenesController`: eliminado `svg` de `mimes` en cargas de convocatorias (solo raster `jpg,jpeg,png,webp`).
4. `OrientadorYContingenciasController::listarFirmas`: restringido a roles directivos/administrativos (`DIR_EMS` acotado a su propia CURP; `ALUM` -> `403`).
5. `PublicacionesComboController::mostrarEditor` y `listarCombos`: validan `$this->puedeCrearOEditar($user)` (`403` a `ALUM`).
6. `api/routes/web.php`: agregado `role:ADM,SUPER_ADMIN,DIR_ITNN,SUB_ACAD` a `/dashboard/rbac/*` y `throttle:30,1` a `/reconocimiento/{qr,pdf}/*` y `/api/public/certificados/consultar`.

## 2. Verificación
- `Spec014*`, `Spec002*` y `AccesoDatosSpOnlyTest`: **11 passed (74 assertions)**.
