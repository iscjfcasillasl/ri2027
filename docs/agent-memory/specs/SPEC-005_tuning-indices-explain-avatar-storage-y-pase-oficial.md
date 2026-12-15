# SPEC-005 — Tuning de Índices `EXPLAIN`, Corrección de Persistencia de Avatar en `Storage::disk('public')` y Alineación de Suite del Pase Oficial

- **Estado:** `CERRADA` (`CUMPLE` — Veredicto independiente Agente `08`)
- **Fecha:** `2026-12-15`
- **Prioridad:** `P1` (Rendimiento BD `v1.3.0` + Estabilidad de Avatar en Windows/Ubuntu + QA)
- **Zonas Protegidas:** `landing-home`, `login-home` y `verificador-publico-qr` **intactos**.

## 1. Objetivo
1. Optimizar índices en `historial_alumnos_plantel` y `planteles_medio_superior` con evidencia `EXPLAIN` (eliminando índice duplicado y creando índices compuestos cubrientes).
2. Corregir el error `500` en `POST /usuario/avatar/subir` ocasionado por escritura directa sobre `public_path('storage/avatares')` cuando `public/storage` es enlace simbólico o directorio sin permiso en Windows/XAMPP.
3. Alinear `MisionInstintoGameEngineTest` al contrato oficial vigente del pase (`PLA-155`).

## 2. Entregables Ejecutados
- **Base de Datos (`Modelo v1.3.0`):**
  - Migración reversible `api/database/migrations/2026_12_15_000166_spec005_indices_optimizacion_historial_y_planteles.php` (`73.55ms DONE`):
    - Eliminado índice duplicado `idx_hap_plantel_fechafin` en `historial_alumnos_plantel`.
    - Creado `idx_hap_curp_inicio_plantel (curp, fecha_inicio, clave_plantel)` en `historial_alumnos_plantel`.
    - Creado `idx_planteles_subsistema_activo_del (codigo_subsistema, activo, deleted_at)` en `planteles_medio_superior` (`EXPLAIN`: `type=ref | rows=7 | Using where; Using index`, desde `type=ALL | rows=13558`).
- **Backend y Pruebas:**
  - `api/app/Http/Controllers/PreferenciaUsuarioController.php` (`subirAvatar`, `eliminarAvatar`): persistencia y borrado vía `Storage::disk('public')`, con respaldo condicional en `public/storage/avatares` solo si no es symlink y es escribible; mantiene `sp_actualizar_avatar_personal` / `sp_eliminar_avatar_personal`.
  - `api/tests/Feature/MisionInstintoGameEngineTest.php`: aserciones actualizadas a `Carta Oficial de Aceptación y Pase`, `ITNN-2027-ACPT-` y `Verificación oficial:`.

## 3. Verificación y Evidencia
- `GestionAvatarPerfilUsuarioTest` (7/7), `MisionInstintoGameEngineTest` (5/5) y `AccesoDatosSpOnlyTest` (2/2): **14 passed (106 assertions)**.
- **Agente `08` (Validador Independiente):** Verificación en `INFORMATION_SCHEMA.STATISTICS`, controlador y suites -> veredicto **`CUMPLE`**.
