# SPEC-027 — Rediseño Simplificado de Publicaciones y Mensajería en 3 Pestañas Limpias, Fix CSS `.pub-panel` y Portada Enmarcada

- **Fecha:** 2026-12-16 | **Tipo:** UI / UX / CSP (`P0`)
- **Estado:** `CERRADA` (`CUMPLE` — Veredicto Agente `08`, local en `dev`)

## 1. Objetivo
- **Para quién:** Administradores editoriales en Dashboard SPA.
- **Resultado esperado:** Reorganizar el módulo de Publicaciones y Mensajería en 3 pestañas limpias (`1. Publicaciones`, `2. Editor`, `3. Notificaciones Directas`), corregir el conflicto CSS `.pub-panel.is-active:not(.hidden)` que ocultaba el editor y mostrar vista previa de portada enmarcada en vivo con Heroicons v2.0.0.

## 2. Restricciones (Qué SÍ y qué NO)
- **Permitido / Herramientas:** `seccion_publicaciones_combo.blade.php`, `publicaciones-v34.css`, `publicaciones-v34.js`.
- **Fuera de alcance:** Modificar `landing-home` ni `login-home`.
- **Candados aplicables:** Sistema de Diseño `09` (`editor-publicaciones v2.2.0`), cero `.innerHTML`, CSP estricto.

## 3. Pronto Cuando
- [x] **Criterio 1:** Las 3 pestañas alternan limpiamente sin conflicto CSS `.pub-panel` y renderizan portada enmarcada + segmentación conectada.
- [x] **Sistema de Diseño (`09`):** `editor-publicaciones` actualizado a `v2.2.0 (v3.4)`.
- [x] **Validación Independiente (`08`):** `CUMPLE` (`Spec027Y028PublicacionesSimplificadasYDepuracionBdTest`).

## 4. Afectaciones Quirúrgicas
- **Código y Vistas:** `seccion_publicaciones_combo.blade.php`, `publicaciones-v34.css`, `publicaciones-v34.js`.
- **UI/Diseño (`09`):** `editor-publicaciones v2.2.0 (v3.4)`.

## 5. Cierre REA
- **Evidencia:** Suite `Spec027Y028PublicacionesSimplificadasYDepuracionBdTest` en verde.
- **Mapa:** Evolucionada directamente en `SPEC-034` (editor Word + notificaciones modales).
- **Límites:** Ficha regularizada en `2026-12-16` desde `05` y `09`.
- **Desconocidos / Pendientes:** Ninguno.
