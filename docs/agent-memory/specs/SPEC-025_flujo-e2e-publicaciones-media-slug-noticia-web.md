# SPEC-025 — Flujo E2E de Publicaciones: Espejo Físico XAMPP, Lectura Pública `/noticias/{slug}` con Marco Oficial y Guarda de Audiencia

- **Fecha:** 2026-12-15 | **Tipo:** Corrección E2E / Media / Seguridad (`P0`)
- **Estado:** `CERRADA` (`CUMPLE` — Veredicto Agente `08`, commit `3aea8da`)

## 1. Objetivo
- **Para quién:** Editores institucionales, visitantes públicos (`/noticias/{slug}`) y audiencia autenticada.
- **Resultado esperado:** Corregir persistencia física de imágenes en Windows/XAMPP mediante `PublicationMediaService`, renderizar la nota pública `/noticias/{slug}` con marco oficial y bloques libres, y reforzar la guarda de audiencia privada vs. pública.

## 2. Restricciones (Qué SÍ y qué NO)
- **Permitido / Herramientas:** `PublicationMediaService`, `NoticiaEditorial`, `noticia-editorial.blade.php`, `publicaciones-v34.js`.
- **Fuera de alcance:** Modificar `landing-home` ni exponer publicaciones privadas en ruta pública.
- **Candados aplicables:** CSP estricto, validación de rutas de imagen locales, control de audiencia/autorización.

## 3. Pronto Cuando
- [x] **Criterio 1:** Ciclo completo carga de imagen → creación → publicación → lectura web por slug sin 404.
- [x] **Validación Independiente (`08`):** `CUMPLE` (`Spec025PublicacionCompletaMediaSlugYNoticiaWebTest`).

## 4. Afectaciones Quirúrgicas
- **Código y Vistas:** `PublicationMediaService`, `NoticiaEditorial`, `noticia-editorial.blade.php`, `publicaciones-v34.js`.

## 5. Cierre REA
- **Evidencia:** Suite `Spec025PublicacionCompletaMediaSlugYNoticiaWebTest` en verde; commit `3aea8da` en `origin/dev`.
- **Mapa:** Documentado en `05_INDEX_PLANES_Y_SPECS.md`.
- **Límites:** Ficha regularizada retrospectivamente en `2026-12-16` desde `05_INDEX_PLANES_Y_SPECS.md`.
- **Desconocidos / Pendientes:** Ninguno.
