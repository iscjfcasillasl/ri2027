# SPEC-030 — Consolidación Nivel B2: Unificación de `pub_publicaciones` y `plantel_medios_contacto` con Filtro `es_sandbox = 0`

- **Fecha:** 2026-12-16 | **Tipo:** Consolidación BD + Backend (`P0`)
- **Estado:** `CERRADA` (`CUMPLE` — Veredicto Agente `08`, local en `dev`)

## 1. Objetivo
- **Para quién:** Portales de noticias, perfil institucional y servicios de comunicación.
- **Resultado esperado:** Unificar `noticias_comunicados` -> `pub_publicaciones` (filtrando `es_sandbox = 0` en noticias públicas) y consolidar `perfil_telefonos_contacto` / `perfil_redes_sociales` / `convocatoria_contacto` -> `plantel_medios_contacto` sin pérdida de datos ni ruptura de vistas/SPs.

## 2. Restricciones (Qué SÍ y qué NO)
- **Permitido / Herramientas:** Migración `2026_12_16_000177`, `NoticiasInstitucionalesController`, vistas de proyección y SPs unificados.
- **Fuera de alcance:** Perder noticias publicadas o canales de contacto migrados.
- **Candados aplicables:** Cero `ENUM`/`AUTO_INCREMENT`, contrato `CD-011`, cero contaminación sandbox en noticias públicas.

## 3. Pronto Cuando
- [x] **Criterio 1:** Tablas duplicadas de noticias y medios de contacto consolidadas en `pub_publicaciones` y `plantel_medios_contacto` con cero pérdida de datos.
- [x] **Validación Independiente (`08`):** `CUMPLE` (`Spec029A033ConsolidacionNivelBTest::test_fase_b2`).

## 4. Afectaciones Quirúrgicas
- **BD y Contratos (`10`):** Migración `2026_12_16_000177`, parte B2 de `CD-011` (`Modelo v2.0.0`).
- **Código:** `NoticiasInstitucionalesController`, vistas de proyección y SPs unificados.

## 5. Cierre REA
- **Evidencia:** `Spec029A033ConsolidacionNivelBTest` en verde (`fase_b2`).
- **Mapa:** Consolidada en `05_INDEX_PLANES_Y_SPECS.md` y `CD-011`.
- **Límites:** Ficha regularizada en `2026-12-16` desde `05` y `10`.
- **Desconocidos / Pendientes:** Ninguno.
