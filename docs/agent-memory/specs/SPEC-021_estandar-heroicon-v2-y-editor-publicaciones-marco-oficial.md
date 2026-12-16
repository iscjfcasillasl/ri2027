# SPEC-021 — Estándar Heroicon v2.0.0, Depuración Visual y Editor Operativo de Publicaciones con Marco Oficial

- **Fecha:** 2026-12-15 | **Tipo:** UI / Estandarización / Backend (`P0`)
- **Estado:** `CERRADA` (`CUMPLE` — Veredicto Agente `08`, commit `ff2ae87`)

## 1. Objetivo
- **Para quién:** Administradores de formularios, DataGrids y publicaciones institucionales.
- **Resultado esperado:** Homologar todos los formularios/outputs/acciones con Heroicons v2.0.0 (`<x-ui.heroicon>`, `<x-ui.output>`, `<x-ui.action-icon>`), depurar campos duplicados frente a DataGrids y dotar al editor de publicaciones de slug, marco oficial SVG, portada predeterminada (Logo Reto Iguana) y galería libre.

## 2. Restricciones (Qué SÍ y qué NO)
- **Permitido / Herramientas:** Componentes Blade `<x-ui.*>`, `PublicationContentValidator`, `PublicacionComboService`, SVG `marco_oficial_publicacion.svg`.
- **Fuera de alcance:** Modificar `landing-home` ni `login-home`.
- **Candados aplicables:** Sistema de Diseño `09` (`kit-formularios-base v2.0.0`, `datagrid-institucional v1.1.0`), CSP estricto.

## 3. Pronto Cuando
- [x] **Criterio 1:** Componentes UI homologados con Heroicons v2.0.0 y acciones iconográficas en DataGrids.
- [x] **Criterio 2:** Editor de publicaciones soporta slug, marco oficial SVG y portada fallback al logo Reto Iguana de BD.
- [x] **Validación Independiente (`08`):** `CUMPLE` (`Spec021Y022*Test`).

## 4. Afectaciones Quirúrgicas
- **Código y Vistas:** `bell-alert.blade.php`, `components/ui/{heroicon,output,action-icon}.blade.php`, `marco_oficial_publicacion.svg`, `PublicationContentValidator`, `PublicacionComboService`, `PublicacionesComboController`, `seccion_publicaciones_combo.blade.php`, `publicaciones-v34.js`, `formulario.blade.php`, `perfil-institucional.js`.
- **UI/Diseño (`09`):** `kit-formularios-base v2.0.0`, `datagrid-institucional v1.1.0`.

## 5. Cierre REA
- **Evidencia:** Suite `Spec021Y022*Test` en verde; commit `ff2ae87` en `origin/dev`.
- **Mapa:** Documentado en `05_INDEX_PLANES_Y_SPECS.md` y `09_SISTEMA_DISENO_Y_VERSIONAMIENTO_UI.md`.
- **Límites:** Ficha regularizada retrospectivamente en `2026-12-16` desde `05` y `09`.
- **Desconocidos / Pendientes:** Ninguno.
