# SPEC-032 — Consolidación Nivel B4: Retiro de `cat_activos_institucionales`, Premios en `estimulos_convocatoria`, Cronograma Único e Identidad Institucional

- **Fecha:** 2026-12-16 | **Tipo:** Consolidación BD (`P0`)
- **Estado:** `CERRADA` (`CUMPLE` — Veredicto Agente `08`, local en `dev`)

## 1. Objetivo
- **Para quién:** Estudio de Plantillas, gestión de convocatorias, estímulos y vistas de identidad institucional.
- **Resultado esperado:** Retirar `cat_activos_institucionales`, migrar `convocatoria_premio` -> `estimulos_convocatoria`, unificar cronograma en `convocatoria_cronograma` retirando `2` triggers duplicados y consolidar la vista dinámica `identidad_institucional`.

## 2. Restricciones (Qué SÍ y qué NO)
- **Permitido / Herramientas:** Migración `2026_12_16_000179`, `Pla154*Test`, `Spec029A033*Test`.
- **Fuera de alcance:** Perder activos gráficos vigentes (cubiertos por `vw_institucional_recursos_graficos` / `vw_institucional_recursos`) o premios registrados.
- **Candados aplicables:** Cero triggers duplicados, contrato `CD-011` (`Modelo v2.0.0`).

## 3. Pronto Cuando
- [x] **Criterio 1:** `convocatoria_cronograma`, `estimulos_convocatoria` e `identidad_institucional` consolidados sin triggers duplicados.
- [x] **Validación Independiente (`08`):** `CUMPLE` (`Spec029A033ConsolidacionNivelBTest::test_fase_b4`).
- [x] **Continuidad de adaptador (`2026-12-16`):** En `SPEC-034` se actualizó `RetoIguanaPerfilAdapter::listarActivosGraficos()` de `vw_cat_activos_institucionales` a `vw_institucional_recursos` eliminando HTTP 500 residual en `plantillas-documentos`.

## 4. Afectaciones Quirúrgicas
- **BD y Contratos (`10`):** Migración `2026_12_16_000179`, parte B4 de `CD-011`.

## 5. Cierre REA
- **Evidencia:** `Spec029A033ConsolidacionNivelBTest` (`fase_b4`) en verde.
- **Mapa:** Consolidada en `05_INDEX_PLANES_Y_SPECS.md` y `CD-011`.
- **Límites:** Ficha regularizada en `2026-12-16`.
- **Desconocidos / Pendientes:** Ninguno.
