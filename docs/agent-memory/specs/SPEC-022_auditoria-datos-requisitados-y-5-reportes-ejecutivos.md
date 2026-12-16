# SPEC-022 — Auditoría de Datos Requisitados (`es_sandbox = 0`) y Catálogo de 5 Reportes Ejecutivos Multiformato

- **Fecha:** 2026-12-15 | **Tipo:** Analítica / BD / Reportes (`P0`)
- **Estado:** `CERRADA` (`CUMPLE` — Veredicto Agente `08`, commit `ff2ae87`)

## 1. Objetivo
- **Para quién:** Superadministradores, directivos ITNN y equipo académico/analítico.
- **Resultado esperado:** Verificar existencia real de información requisitada (`es_sandbox = 0`), reparar el módulo `reportes` del dashboard y habilitar `5` reportes ejecutivos exportables (Excel/CSV/PDF) sustentados en `7` vistas analíticas libres de contaminación sandbox.

## 2. Restricciones (Qué SÍ y qué NO)
- **Permitido / Herramientas:** Migración `000174`, `ExportacionMultiformatoController`, vistas `vw_analitica_*`/`vw_reporte_*`, `seccion_reportes_ejecutivos.blade.php`.
- **Fuera de alcance:** Exportar registros `es_sandbox = 1` en reportes ejecutivos reales.
- **Candados aplicables:** Lecturas CQRS vía `vw_*`, filtro `es_sandbox = 0`, Sistema de Diseño `09` (`reportes-ejecutivos v1.0.0`).

## 3. Pronto Cuando
- [x] **Criterio 1:** Semáforo de información requisitada real vs. sandbox y 5 reportes ejecutivos operando en Excel/CSV/PDF.
- [x] **Validación Independiente (`08`):** `CUMPLE` (`Spec021Y022*Test`).

## 4. Afectaciones Quirúrgicas
- **BD:** Migración `2026_12_15_000174` (`7` vistas `vw_analitica_*` / `vw_reporte_*`).
- **Código:** `ExportacionMultiformatoController`, `modulo_dinamico.blade.php`, `seccion_reportes_ejecutivos.blade.php`.
- **UI/Diseño (`09`):** `reportes-ejecutivos v1.0.0`.

## 5. Cierre REA
- **Evidencia:** Suite `Spec021Y022*Test` en verde; commit `ff2ae87` en `origin/dev`.
- **Mapa:** Documentado en `05_INDEX_PLANES_Y_SPECS.md` y `09_SISTEMA_DISENO_Y_VERSIONAMIENTO_UI.md`.
- **Límites:** Ficha regularizada retrospectivamente en `2026-12-16` desde `05` y `09`.
- **Desconocidos / Pendientes:** Ninguno.
