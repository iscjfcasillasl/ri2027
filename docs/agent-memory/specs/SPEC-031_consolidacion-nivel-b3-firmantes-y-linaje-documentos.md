# SPEC-031 — Consolidación Nivel B3: Unificación de Firmantes Autorizados (`cat_autoridades_firmantes`) y Linaje Documental

- **Fecha:** 2026-12-16 | **Tipo:** Consolidación BD (`P0`)
- **Estado:** `CERRADA` (`CUMPLE` — Veredicto Agente `08`, local en `dev`)

## 1. Objetivo
- **Para quién:** Motor documental v3.4, Libro Maestro y módulo de firmas autógrafas.
- **Resultado esperado:** Unificar `cat_firmante_autorizado` -> `cat_autoridades_firmantes`, redirigir `vw_firmas_autografas_vigentes` y SPs de dirección/firma, y registrar linaje `doc_plantillas.codigo_plantilla_legado` preservando íntegros los `138` folios históricos.

## 2. Restricciones (Qué SÍ y qué NO)
- **Permitido / Herramientas:** Migración `2026_12_16_000178`, `Pla124RemediacionEstructuralTest`, verificación permisos `public/img/firmas`.
- **Fuera de alcance:** Alterar folios o hashes históricos emitidos en `doc_emisiones_reconocimientos` / Libro Maestro.
- **Candados aplicables:** Cero `ENUM`/`AUTO_INCREMENT`, contrato `CD-011` (`Modelo v2.0.0`).

## 3. Pronto Cuando
- [x] **Criterio 1:** Firmantes consolidados en `cat_autoridades_firmantes`, `138` folios intactos y `vw_firmas_autografas_vigentes` operativa.
- [x] **Validación Independiente (`08`):** `CUMPLE` (`Spec029A033ConsolidacionNivelBTest::test_fase_b3` + `Pla124*`).

## 4. Afectaciones Quirúrgicas
- **BD y Contratos (`10`):** Migración `2026_12_16_000178`, parte B3 de `CD-011`.

## 5. Cierre REA
- **Evidencia:** `Spec029A033ConsolidacionNivelBTest` (`fase_b3`) en verde; `138` folios verificados intactos.
- **Mapa:** Consolidada en `05_INDEX_PLANES_Y_SPECS.md` y `CD-011`.
- **Límites:** Ficha regularizada en `2026-12-16` desde `05` y `10`.
- **Desconocidos / Pendientes:** Ninguno.
