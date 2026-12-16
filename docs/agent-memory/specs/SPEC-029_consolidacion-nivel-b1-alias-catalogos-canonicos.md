# SPEC-029 — Consolidación Nivel B1: Redirección de Vistas Hijas hacia `cat_*` Canónicos y Retiro de 5 Tablas Alias

- **Fecha:** 2026-12-16 | **Tipo:** Consolidación BD + Backend (`P0`)
- **Estado:** `CERRADA` (`CUMPLE` — Veredicto Agente `08`, local en `dev`)

## 1. Objetivo
- **Para quién:** Núcleo de datos y modelos Eloquent/CQRS (`Role`, `AreaVocacional`, `TipoTestPsicometrico`, `Subsistema`, `RegistroAspirante`).
- **Resultado esperado:** Redirigir todas las vistas hijas que apuntaban a tablas alias hacia los catálogos canónicos `cat_*`, retirar `5` tablas alias redundantes y alinear modelos + registro de aspirantes sin pérdida de registros.

## 2. Restricciones (Qué SÍ y qué NO)
- **Permitido / Herramientas:** Migración `2026_12_16_000176`, modelos Laravel, `RegistroAspirante`.
- **Fuera de alcance:** Modificar datos productivos reales ni introducir `ENUM`/`AUTO_INCREMENT`.
- **Candados aplicables:** Contrato `CD-011`, verificación integral de vistas `SELECT 1 LIMIT 0`.

## 3. Pronto Cuando
- [x] **Criterio 1:** Las 5 tablas alias retiradas, vistas hijas apuntando a `cat_*` canónicos y modelos alineados.
- [x] **Validación Independiente (`08`):** `CUMPLE` (`Spec029A033ConsolidacionNivelBTest::test_fase_b1`).

## 4. Afectaciones Quirúrgicas
- **BD y Contratos (`10`):** Migración `2026_12_16_000176`, parte B1 de `CD-011` (`Modelo v2.0.0`).
- **Código:** `Role`, `AreaVocacional`, `TipoTestPsicometrico`, `Subsistema`, `RegistroAspirante`.

## 5. Cierre REA
- **Evidencia:** `Spec029A033ConsolidacionNivelBTest` en verde (`fase_b1`).
- **Mapa:** Consolidada en `05_INDEX_PLANES_Y_SPECS.md` y `CD-011`.
- **Límites:** Ficha regularizada en `2026-12-16` desde `05` y `10`.
- **Desconocidos / Pendientes:** Ninguno.
