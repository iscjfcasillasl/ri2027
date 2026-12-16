# SPEC-034 — Editor Word Enriquecido con Publicador Fiel, Notificaciones Directas Modales (Planteles Confirmados + Filtro Individual) y Regularización Evolutiva

- **Fecha:** 2026-12-16 | **Tipo:** Cambio Mayor UI / Backend / BD / Memoria (`P0`)
- **Estado:** `CERRADA` (`CUMPLE` — Veredicto independiente Agente `08`)
- **Zonas Protegidas:** `landing-home` (`inicio.blade.php`, `app.blade.php`) y `login-home` (`login_plataforma.blade.php`) **intactos**.

## 1. Objetivo
- **Para quién:** Administradores editoriales (`SUPER_ADMIN`, `ADM`, `DIR_ITNN`, comunicación) y planteles confirmados / personal / alumnado destinatario.
- **Resultado esperado:**
  1. Convertir el Editor de Publicaciones en un editor enriquecido tipo documento (Word) usando `content_schema_json` (`schema_version = 1.3`, bloque `DOCUMENTO_WORD`), permitiendo ajustar texto (títulos, negrita, cursiva, subrayado, tachado, alineación, tamaños, colores oficiales `--ri-*`, listas, enlaces, líneas, variables) e insertar imágenes alineables dentro del flujo de texto (izquierda/derecha flotante, centrada, ancho completo, escalado `25%–100%`, marco oficial SVG y pie de foto), logrando renderizado 1:1 en vista previa y en `/noticias/{slug}` sin `style=` inline ni `.innerHTML`.
  2. Trasladar las Notificaciones Directas a un modal acoplado `.ri-modal-shell`, replicando el selector de planteles filtrado **estrictamente a planteles confirmados (`CONF`) no sandbox**, con selección múltiple y filtro progresivo individual (`DIRECTOR`, `DOCENTE`, `ALUMNO`; enviando por defecto al Director de cada plantel confirmado seleccionado si no se elige persona específica).
  3. Regularizar la memoria evolutiva (`specs/SPEC-017..034` y `06_REGISTRO_APRENDIZAJES.md`) y corregir cualquier regresión detectada (ej. unificación de `editor_publicaciones_v34.blade.php` y adaptador `vw_institucional_recursos` en `RetoIguanaPerfilAdapter`).

## 2. Restricciones (Qué SÍ y qué NO)
- **Permitido / Herramientas:** JSON permitido exclusivamente en `content_schema_json` para representación visual/documental; clases CSS `.ri-doc-*`; HTMLPurifier + DOMDocument sanitizer en backend; DOM API puro (`createElement`/`replaceChildren`) en JS; vistas CQRS `vw_pub_planteles_confirmados` y `vw_pub_destinatarios_confirmados`.
- **Fuera de alcance:** Usar `style=` inline o `.innerHTML`, permitir planteles no confirmados o cuentas `es_sandbox = 1`, o realizar `git commit`/`git push` sin autorización.

## 3. Pronto Cuando
- [x] **Criterio 1:** Editor Word (`#pubWordEditor`), barra contextual de imagen (`#pubWordImgToolbar`) y publicador web (`/noticias/{slug}`) conservan formato e imágenes alineadas sin XSS ni `style=` inline.
- [x] **Criterio 2:** Modal `#modalNotificacionDirecta` filtra únicamente planteles confirmados reales (`CONF`, `es_sandbox = 0`), soporta selección múltiple y filtro por rol/persona (Director por defecto si no hay selección individual).
- [x] **Criterio 3:** Ruta `/dashboard/publicaciones` unificada sobre `seccion_publicaciones_combo.blade.php` y adaptador `RetoIguanaPerfilAdapter` actualizado a `vw_institucional_recursos`.
- [x] **Criterio 4:** Planes evolutivos `SPEC-017..034` y `06_REGISTRO_APRENDIZAJES.md` regularizados.
- [x] **Validación Independiente (`08-validador-cumplimiento.md`):** Veredicto `CUMPLE`.

## 4. Afectaciones Quirúrgicas
- **BD y Contratos (`10`):** Migración `2026_12_16_000181_spec034_vistas_destinatarios_confirmados_publicaciones.php` (`vw_pub_planteles_confirmados`, `vw_pub_destinatarios_confirmados`); Contrato `CD-012` (`Modelo v2.1.0`).
- **Código (`gitnexus`):** `PublicationContentValidator`, `PublicacionComboService`, `PublicacionesComboController`, `routes/publicaciones_v34.php`, `noticia-editorial.blade.php`, `seccion_publicaciones_combo.blade.php`, `editor_publicaciones_v34.blade.php`, `publicaciones-v34.css`, `publicaciones-v34.js`, `RetoIguanaPerfilAdapter`, `Spec034EditorWordYNotificacionesModalConfirmadasTest`, `Pla158IntegracionEditorPlantillasPublicacionesYRbacTest`.
- **UI/Diseño (`09`):** `editor-publicaciones` -> `v2.3.0 (v3.4)`.

## 5. Cierre REA
- **Evidencia:** Agente `08` emitió **`CUMPLE`**; `29 passed (303 assertions)` en PHPUnit (`Spec034*`, `Spec025*`, `Spec027Y028*`, `Pla157*`, `Pla158*`, `NoticiasConvocatoriaActivaTest`, `AccesoDatosSpOnlyTest`, `Spec013*`, `Spec029A033*`); `node --check publicaciones-v34.js` `EXIT:0` con `0 .innerHTML`; `212/212` vistas válidas (`vw_pub_planteles_confirmados = 4`, `vw_pub_destinatarios_confirmados = 6`).
- **Mapa:** `224` tablas base, `212` vistas válidas (`+2` en `000181`), `258` SPs, `2` funciones, `18` triggers; memoria evolutiva `SPEC-017..034` y `06_REGISTRO_APRENDIZAJES.md` regularizados.
- **Límites:** Validación ejecutada vía HTTP `TestCase`, inspección estática CSP/HTMLPurifier y `node --check` sin navegación interactiva CDP `9222` en navegador real.
- **Desconocidos / Pendientes:** Renderizado visual en navegador real de imagen flotante/modal; `git commit` y `git push` pendientes de aprobación explícita del usuario.
