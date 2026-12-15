# SPEC-013 — Aislamiento Total Sandbox vs. Operación Real (`es_sandbox`, Cuarentena, Requisitado y Vistas CQRS)

- **Estado:** `CERRADA` (`CUMPLE` — Veredicto independiente Agente `08`)
- **Fecha:** `2026-12-15`
- **Prioridad:** `P0` (Integridad de Operación Real · Modelo BD `v1.6.0`)
- **Zonas Protegidas:** `landing-home` y `login-home` **intactos**.

## 1. Entregables Ejecutados
- **Migración reversible `000169` (`92.85ms DONE`):**
  - Agregada columna `es_sandbox TINYINT(1) NOT NULL DEFAULT 0` + índices compuestos en 11 tablas (`planteles_medio_superior`, `cat_subsistemas`, `personas`, `cuentas_acceso`, `inscripciones`, `examenes_hechos`, `reactivos`, `documentos_expedidos`, `ranking_snapshots`, `mi_l1_sesiones_vocacionales`, `mi_l2_sesiones_cognitivas`).
  - Creada convocatoria dedicada `CONV-SANDBOX-2027` (`es_sandbox = 1`).
  - Liberado el plantel oficial `18DCT0100F` (`es_sandbox = 0`) y requisitados los 7 planteles `18DEMO0001D`..`18DEMO0007U`, las 17 cuentas/personas `DEMO*` (domicilio válido, `rol_activo`, correo sincronizado) y docentes demo (`cedula_profesional`).
  - Blindadas las vistas productivas `vw_planteles_activos`, `vw_inscripciones_aspirantes`, `vw_ranking_snapshot_detalle`, `vw_mi_l1_sesiones_resumen`, `vw_mi_l2_sesiones_resumen` (`es_sandbox = 0`) y creada `vw_planteles_sandbox`.
- **Servicios y Seeders:**
  - `SandboxGuardService`: `PLANTEL_DEMO_PRINCIPAL = '18DEMO0001D'`, `esSandboxActivo()` valida `$actor->es_sandbox`, `esCorreoDemo()` sin falso positivo sobre `@retoiguana.mx`.
  - `UsuariosDemoSandboxSeeder` y `SandboxLoad1090Seeder` desacoplados de planteles reales (`vw_planteles_sandbox` + `CONV-SANDBOX-2027`).
- **Verificación:** `Spec013*`, `Spec004*` y `AccesoDatosSpOnlyTest`: **8 passed (382 assertions)**.
