# SPEC-024 — Extracción CSP-Safe en Reporte Pedagógico (`reporte-pedagogico.js`) y Desglose por Plantel EMS

- **Fecha:** 2026-12-15 | **Tipo:** Seguridad CSP / Analítica UI (`P1`)
- **Estado:** `CERRADA` (`CUMPLE` — Veredicto Agente `08`, commit `3aea8da`)

## 1. Objetivo
- **Para quién:** Administradores y orientadores consultando cobertura por plantel y reporte pedagógico.
- **Resultado esperado:** Extraer cualquier `<script>` inline del Reporte Pedagógico hacia `reporte-pedagogico.js` e incorporar desglose individual por plantel EMS en cobertura con Heroicons.

## 2. Restricciones (Qué SÍ y qué NO)
- **Permitido / Herramientas:** JS externo modular bajo `public/js/`, Chart.js diferido con bootstrap JSON, Heroicons v2.0.0.
- **Fuera de alcance:** `<script>` o `style=` inline en Blade.
- **Candados aplicables:** CSP estricto `default-src 'self'`.

## 3. Pronto Cuando
- [x] **Criterio 1:** `reporte-pedagogico.js` externo operativo y cobertura con desglose individual por plantel EMS + Heroicons.
- [x] **Validación Independiente (`08`):** `CUMPLE` (`Spec024*Test`).

## 4. Afectaciones Quirúrgicas
- **Código y Vistas:** `public/js/modulos/reporte-pedagogico.js`, `seccion_reporte_pedagogico.blade.php`, `seccion_participacion_cobertura.blade.php`.

## 5. Cierre REA
- **Evidencia:** Suite `Spec024*Test` en verde; commit `3aea8da` en `origin/dev`.
- **Mapa:** Documentado en `05_INDEX_PLANES_Y_SPECS.md`.
- **Límites:** Ficha regularizada retrospectivamente en `2026-12-16` desde `05_INDEX_PLANES_Y_SPECS.md`.
- **Desconocidos / Pendientes:** Ninguno.
