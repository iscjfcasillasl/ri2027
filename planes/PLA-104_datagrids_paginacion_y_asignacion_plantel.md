# PLA-104 — Cumplimiento de Data-Grids (paginación 10) y Asignación de Plantel a Usuarios

**Fecha:** 2026-11-06 · **Estado:** Completado

## Objetivo
1. Aplicar la Sección 12 de `docs/sistema-diseno-visual.md` (PLA-069): pie `.ri-datagrid-footer`, selector 10/25/50/100 con **10 por defecto**, resumen métrico y botonera de navegación.
2. Permitir asignar/cambiar el plantel de cualquier usuario desde "Gestión de Cuentas y Accesos Institucionales".
3. Garantizar que todas las cuentas demo estén en el plantel demo `18DCT0100F` (subsistema `UEMSTIS`).

## Cambios
- `vw_usuarios_roles_asignacion`: resuelve `clave_plantel`, `nombre_plantel`, `codigo_subsistema` con jerarquía de respaldo (`usuario_planteles` → inscripciones → directores → docentes → coordinadores → sede ITNN).
- `UsuariosDemoSandboxSeeder`: registra a las 14 cuentas demo en `usuario_planteles` (`18DCT0100F`).
- `RbacAutorizacionService::asignarPlantelAUsuario()` → `CALL sp_rbac_asignar_plantel_usuario` (Zero-Trust SP-Only); se corrigió la llamada inexistente `auditar()` → `registrarAuditoria()`.
- `RbacGestionController::asignarPlantelUsuario()` + ruta `POST /dashboard/rbac/usuarios/asignar-plantel`.
- `PreferenciaUsuarioController`: inyecta `$plantelesCatalogo` leído desde `vw_planteles_medio_superior_detalle`.
- `seccion_usuarios_gestion.blade.php`: columna de plantel con nombre y subsistema, botón de edición, modal `modalAsignarPlantelUsuario`, motor de paginación integrado con los filtros.
- `seccion_docentes_plantel.blade.php`: pie de paginación (10 por defecto).

## Pruebas
- `tests/Feature/DataGridPaginacionYAsignacionPlantelTest.php` (4/4).
- `AccesoDatosSpOnlyTest` (2/2, baseline 0), `PerfilInstitucionalMediosYTelemetriaTest` (4/4).

## Pendiente
Homologar el pie de paginación en los data-grids restantes: alumnos, resultados, coordinadores, directorio EMS, banco de reactivos, psicométrico, auditoría, etc.
