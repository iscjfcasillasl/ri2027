# SPEC-023 — Exportador Dedicado de Reporte Pedagógico, Analítica Real de Subsistemas/Conversión y Limpieza CSP Final

- **Fecha:** 2026-12-15 | **Tipo:** Analítica / Seguridad CSP (`P1`)
- **Estado:** `CERRADA` (`CUMPLE` — Veredicto Agente `08`, commit `3aea8da`)

## 1. Objetivo
- **Para quién:** Dirección Académica, Comité Científico y administradores de analítica.
- **Resultado esperado:** Habilitar exportador dedicado de Reporte Pedagógico, calcular eje dominante real por subsistema, mostrar tasa de conversión vocacional real con oferta ITNN de `6` carreras y eliminar atributos CSP inseguros (`0 style=`, `0 onclick=`).

## 2. Restricciones (Qué SÍ y qué NO)
- **Permitido / Herramientas:** `ExportacionMultiformatoController`, vistas analíticas y componentes Blade.
- **Fuera de alcance:** Datos quemados o scripts/estilos inline.
- **Candados aplicables:** CSP estricto (`0 style=`, `0 onclick=`), CQRS `vw_*`.

## 3. Pronto Cuando
- [x] **Criterio 1:** Reporte Pedagógico exportable, analítica de subsistemas/conversión alimentada desde BD real y limpieza CSP verificada.
- [x] **Validación Independiente (`08`):** `CUMPLE` (`Spec023*Test`).

## 4. Afectaciones Quirúrgicas
- **Código y Vistas:** `ExportacionMultiformatoController`, `seccion_reporte_pedagogico.blade.php`, `seccion_subsistemas_analisis.blade.php`, `seccion_conversion_vocacional.blade.php`, `topbar-header-brand.blade.php`, `modulo_dinamico.blade.php`.

## 5. Cierre REA
- **Evidencia:** Suite `Spec023*Test` en verde; commit `3aea8da` en `origin/dev`.
- **Mapa:** Documentado en `05_INDEX_PLANES_Y_SPECS.md`.
- **Límites:** Ficha regularizada retrospectivamente en `2026-12-16` desde `05_INDEX_PLANES_Y_SPECS.md`.
- **Desconocidos / Pendientes:** Ninguno.
