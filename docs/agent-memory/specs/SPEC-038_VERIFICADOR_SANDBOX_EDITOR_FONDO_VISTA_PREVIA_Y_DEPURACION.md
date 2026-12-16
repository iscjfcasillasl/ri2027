# SPEC-038 — Verificador Público QR Sandbox/ASCII-HEX, Fondo Integrado en Estudio Visual v3.4, Vista Previa Completa, Firma Transparente y Depuración de Imágenes/Logos

- **Fecha:** 2026-12-16
- **Estado:** `CERRADA` — Veredicto Independiente Agente 08: **`CUMPLE`**
- **Capas afectadas:** BD (`000186`), Backend (`RetoIguanaDocumentosBridgeAdapter`, `QrVerificationController`, `DocumentRenderService`), UI (`seccion_plantillas_documentos`, `estudio-plantillas-unificado.js`, `seccion_reconocimiento_alumno`, `verificar_documento`, `verificar-documento-v34.css`, `theme-default.css`), Activos de Disco y QA (`Spec038*Test`).
- **Zonas Protegidas (`landing-home`, `login-home`):** Intactas (`0` cambios).

## 1. Objetivo y Causas Raíz Resueltas
1. **Validación pública QR de folios Sandbox y ASCII-HEX:**
   - *Causa raíz:* `RetoIguanaDocumentosBridgeAdapter::consultarVerificacionPublica()` no decodificaba variantes ASCII-HEX (`FolioHexadecimalService::obtenerVariantesBusqueda`) ni consultaba `vw_documentos_expedidos_detalle` / `vw_mision_instinto_pase_oficial` ni identificaba registros Sandbox.
   - *Solución:* Búsqueda View-Only multi-variante (ASCII-HEX + folio legible) sobre `vw_verificacion_publica_documentos`, `vw_documentos_expedidos_detalle` y `vw_mision_instinto_pase_oficial`, con bandera `es_sandbox` y badge `ENTORNO SANDBOX · PRUEBA` en estados `VIGENTE` y `RECTIFICADO`, manteniendo **0 fuga de CURP ni claves DRM** y **0 inline CSS/JS**.
2. **Estudio Visual v3.4 — Integración de Imagen de Fondo y Reparación de `schema_json`:**
   - *Causa raíz:* `openEditor()` parseaba `schema_json` (recibido como `string` desde MySQL `vw_doc_plantillas`) a una variable local sin asignarlo de vuelta a `st.currentTpl.schema_json`, haciendo que `page_config` siempre evaluara `{}` (ocultando el fondo en el editor y borrándolo al guardar). Además Pestaña 4 carecía de controles completos de fondo y las miniaturas del catálogo no pintaban `background_image`.
   - *Solución:* `parseSchema(tpl)` unificado + `st.currentTpl.schema_json = schema`, render de fondo en miniaturas del catálogo y lienzo, controles completos en Pestaña 4 (`selectFondoRapidoPlantilla`, `btnSubirFondoPlantilla`, `selectBackgroundFit`, `inputBackgroundOpacity`, `btnQuitarFondoPlantilla`, `inputBackgroundImageUrl`), render seguro CSP de texto enriquecido (`appendRichTextSafely` + `appendTextWithPills(..., clear = true)` verificado empíricamente en Node) y normalización `http(s)://.../(storage|images|img)/...` -> data URI base64 en `DocumentRenderService::normalizarSrcImagenParaRender()` con blindaje `realpath()` anti path-traversal.
3. **Vista Previa Completa del Alumno y Firma Transparente RGBA:**
   - *Causa raíz:* `seccion_reconocimiento_alumno.blade.php` usaba `aspect-[8.5/11]` no compilado en el bundle Vite (recortando el iframe a ~150 px), y el archivo de firma del director vigente tenía fondo gris opaco incompatible con DomPDF.
   - *Solución:* Clases `.ri-doc-preview-shell` y `.ri-doc-preview-frame` (`height: 1056px; min-height: 1056px; aspect-ratio: 8.5 / 11;`) en `resources/css/themes/theme-default.css` publicadas con `retoiguana:publicar-tema` (`--check` = 0), y reemplazo de los PNGs activos de firma del director por PNG RGBA transparente (`corner alpha = 127`).
4. **Depuración de Imágenes y Logos Duplicados (Disco + BD):**
   - Eliminación segura de **88 archivos duplicados/huérfanos** (`28.25 MB` liberados), incluyendo `public/img/reconocimiento_extracted/`, copias obsoletas de logos/Teki y 40+ artefactos de pruebas de `70 B–175 B` sin referencias en código ni BD.
   - Migración reversible `2026_12_16_000186_spec038_depuracion_logos_duplicados_y_rutas_oficiales.php`: purga 22 versiones basura de prueba en `LOGO_TECNM` dentro de `institucional_recursos_graficos`, deja activo `images/logos/logo-tecnm.png` y corrige `LOGO_SEP` a `images/logos/logo-sep.webp`.

## 2. Verificación Independiente
- **Pest + Node empírico:** `Spec038` (`5 passed / 65 assertions`) + regresión completa (`Spec035`–`Spec038`, `Spec002`, `Pla158`, `AccesoDatosSpOnlyTest`: `31 passed / 530 assertions`).
- **BD MySQL 8:** `215/215` vistas válidas; migración `000186` aplicada.
- **Tema CSS:** `php artisan retoiguana:publicar-tema --check` -> `EXIT=0`.
- **GitNexus:** `detect-changes --scope all` -> `Risk level: low`, `Affected processes: 0`.
- **Agente 08 (Goldfish Solo Lectura):** Ciclo 1 detectó bug DOM en `appendRichTextSafely` (`replaceChildren()` borrando nodos previos); tras corrección + prueba empírica Node + hardening `realpath()`, Ciclo 2 emitió veredicto definitivo **`CUMPLE`**.
