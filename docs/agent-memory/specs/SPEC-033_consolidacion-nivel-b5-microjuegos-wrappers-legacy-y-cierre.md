# SPEC-033 — Consolidación Nivel B5: Respaldo de Microjuegos en `mi_l2_catalogo_microjuegos`, Retiro de Wrappers Legacy y Suite Nivel B

- **Fecha:** 2026-12-16 | **Tipo:** Consolidación BD + Backend (`P0`)
- **Estado:** `CERRADA` (`CUMPLE` — Veredicto Agente `08`, local en `dev`)

## 1. Objetivo
- **Para quién:** Núcleo Misión Instinto L2, controladores administrativos/examen y arquitectura global de BD.
- **Resultado esperado:** Respaldar `microjuego_catalogo` en `mi_l2_catalogo_microjuegos`, retirar `7` wrappers `sp_*_legacy` + `sp_auditar_cobertura_banco`, limpiar referencias heredadas en controladores y blindar todo Nivel B1–B5 con `Spec029A033ConsolidacionNivelBTest`.

## 2. Restricciones (Qué SÍ y qué NO)
- **Permitido / Herramientas:** Migración `2026_12_16_000180`, `AdminController`, `ExamController`, `BancoReactivosController`, `CoordinadorPlantelService`, `Spec029A033*Test`.
- **Fuera de alcance:** Tocar esquemas fuera de inventario auditado ni dejar vistas rotas.
- **Candados aplicables:** Contrato `CD-011` (`Modelo v2.0.0`), verificación `210/210` vistas activas con `SELECT 1 LIMIT 0`.

## 3. Pronto Cuando
- [x] **Criterio 1:** `mi_l2_catalogo_microjuegos` respaldado, cero `*_legacy` SPs restantes y `210/210` vistas válidas.
- [x] **Arquitectura de Datos (`11`):** Inventario `224` tablas base, `210` vistas, `258` SPs, `2` funciones, `18` triggers (`Modelo v2.0.0`).
- [x] **Validación Independiente (`08`):** `CUMPLE` (`Spec029A033ConsolidacionNivelBTest` + `64/64` tests).

## 4. Afectaciones Quirúrgicas
- **BD y Contratos (`10`):** Migración `2026_12_16_000180`, cierre `CD-011` (`Modelo v2.0.0`).
- **Código:** `AdminController`, `ExamController`, `BancoReactivosController`, `CoordinadorPlantelService`, `Spec029A033ConsolidacionNivelBTest`.

## 5. Cierre REA
- **Evidencia:** `Spec029A033ConsolidacionNivelBTest` (`64/64` tests en batería consolidada).
- **Mapa:** Consolidada en `05_INDEX_PLANES_Y_SPECS.md` y `10_BITACORA_MODELO_DATOS_Y_CONTRATOS.md`.
- **Límites:** Ficha regularizada en `2026-12-16` desde `05` y `10`.
- **Desconocidos / Pendientes:** Ninguno.
