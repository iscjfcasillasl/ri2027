# SPEC-026 — Eliminación Integral de Datos Quemados en Oficios, Kárdex, Sandbox Real (`es_sandbox = 1`), Publicaciones, Convocatorias y Soporte (`100 % vw_*`)

- **Fecha:** 2026-12-15 | **Tipo:** Calidad de Datos / Integridad (`P0`)
- **Estado:** `CERRADA` (`CUMPLE` — Veredicto Agente `08`, commit `3aea8da`)

## 1. Objetivo
- **Para quién:** Toda la operación real y sandbox de la plataforma Reto Iguana.
- **Resultado esperado:** Erradicar todo dato quemado en hidratación de oficios/Kárdex, entregas sandbox (`es_sandbox = 1`), publicaciones/outbox/ABAC, convocatorias, exportaciones, resultados y vistas de soporte, garantizando origen `100 % vw_*`.

## 2. Restricciones (Qué SÍ y qué NO)
- **Permitido / Herramientas:** Servicios de dominio (`DynamicTokenHydratorService`, `PlantillaDatosOrigenService`, `PublicacionComboService`, `ExportacionAnaliticaService`), controladores y vistas Blade.
- **Fuera de alcance:** Hardcodear años, instituciones, correos o folios en PHP o Blade.
- **Candados aplicables:** Lecturas CQRS vía `vw_*`, separación estricta `es_sandbox = 0` vs `es_sandbox = 1`.

## 3. Pronto Cuando
- [x] **Criterio 1:** Hydrator, plantillas, sandbox, publicaciones, exportaciones, resultados y soporte obtienen todos sus valores desde `vw_*`.
- [x] **Validación Independiente (`08`):** `CUMPLE` (`Spec026*Test`).

## 4. Afectaciones Quirúrgicas
- **Código y Vistas:** `DynamicTokenHydratorService`, `PlantillaDatosOrigenService`, `ReconocimientosStudioController`, `PublicacionComboService`, `PublicacionesComboController`, `NoticiaEditorial`, `FasesYDictamenesController`, `ExportacionMultiformatoController`, `ExportacionAnaliticaService`, `seccion_resultados.blade.php`, `seccion_soporte_ayuda.blade.php`, `seccion_alumnos.blade.php`.

## 5. Cierre REA
- **Evidencia:** Suite `Spec026*Test` en verde; commit `3aea8da` en `origin/dev`.
- **Mapa:** Documentado en `05_INDEX_PLANES_Y_SPECS.md`.
- **Límites:** Ficha regularizada retrospectivamente en `2026-12-16` desde `05_INDEX_PLANES_Y_SPECS.md`.
- **Desconocidos / Pendientes:** Ninguno.
