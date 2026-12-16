# SPEC-037 — Plantillas Oficiales Studio v3.4 con Formato Institucional (Imagen 1) e Imágenes Visuales en Test IQ

- **Estado:** `CERRADA` (`CUMPLE` verificado independientemente por Agente 08; pendiente aprobación explícita de `git commit`/`git push`)
- **Fecha:** `2026-12-16`
- **Subagentes convocados:** `00-orquestador`, `11-arquitecto-datos-full`, `02-dba-mysql8`, `03-backend-motores`, `04-ui-ux-microjuegos`, `10-guardian-diseno-ux`, `05-seguridad-qa-visual`, `08-validador-cumplimiento`

## 1. Objetivo
1. Eliminar la disparidad visual entre la vista previa del reconocimiento y el PDF descargado: adoptar el formato institucional oficial Carta Vertical (Imagen 1: fondo marco TecNM guinda/floral, encabezado SEP + TecNM, logos ITNN y Reto Iguana, tipografía oficial, código QR con logo ITNN al centro, firma transparente del Director vigente, certificación digital, caja de Libro Maestro y pie Margarita Maza / TecNM) directamente dentro de las 7 plantillas oficiales editables en Estudio Visual v3.4 (`doc_plantillas`).
2. Alojar los recursos institucionales de `api/public/img/` (`background_frame.jpg`, `header_logos.png`, `logo_itnn_circular.png`, `logo_reto_iguana_oficial.png`, `footer.png`, `sello_itnn.jpg` y `firma_director.png` con fondo transparente) dentro de `/storage/plantillas_media/oficiales/` (y espejo `public/storage/plantillas_media/oficiales/`) para que queden disponibles en los archivos de plantilla.
3. Unificar la vista previa de `seccion_reconocimiento_alumno.blade.php` para que renderice directamente desde `DocumentRenderService::renderizarHtmlDocumento()` (paridad 1:1 Vista Previa = Estudio Visual v3.4 = PDF Descargado = Envío por Correo).
4. Enriquecer el Test de Razonamiento Lógico (`IQ_LOGICO`) con diagramas SVG vectoriales nítidos en **10 preguntas visuales** (`reactivos_psicometricos.ruta_imagen`) y **20 opciones de respuesta visuales** (`opciones_psicometricas.ruta_imagen`).

## 2. Cambios Implementados
### Activos Oficiales de Plantilla y Diagramas IQ
- `api/storage/app/public/plantillas_media/oficiales/` (+ espejo `api/public/storage/plantillas_media/oficiales/`): `fondo_marco_tecnm.jpg`, `encabezado_sep_tecnm.png`, `logo_itnn_circular.png`, `logo_reto_iguana_oficial.png`, `pie_margarita_maza_tecnm.png`, `sello_itnn.jpg`, `firma_director_itnn.png` (PNG transparente sin caja gris).
- `api/public/images/tests/iq/`: 30 SVG vectoriales CSP-safe (`10` preguntas: `IQ_002`, `IQ_003`, `IQ_004`, `IQ_006`, `IQ_007`, `IQ_009`, `IQ_011`, `IQ_014`, `IQ_017`, `IQ_018`; y `20` opciones de respuesta en `IQ_002`, `IQ_004`, `IQ_006`, `IQ_007`, `IQ_017`).

### Base de Datos (`2026_12_16_000185_spec037_plantillas_formato_oficial_e_imagenes_iq.php`)
- Nuevo SP `sp_actualizar_imagen_opcion_psicometrica(p_clave_reactivo, p_letra_opcion, p_ruta_imagen)`.
- Actualización de las 7 plantillas oficiales en `doc_plantillas` (`01JPLT34REC0PART1C1PANT001`, `01JPLT34CARTAACEPTAC10N007`, `01JPLT34PASED1RECT01TNN006`, `01JPLT34C0NSTANC1AASES0005`, `01JPLT34D1PLGANAD0RPLAN002`, `01JPLT34D1PLSUBS1STEMAE003`, `01JPLT34GALARD0NGENERAL004`) a `CARTA` vertical (`215.9 × 279.4 mm`, `borde_decorativo = 0`) con esquema v3.6 fiel 1:1 al formato oficial.
- Vinculación de las 10 imágenes de preguntas y 20 imágenes de opciones IQ vía SPs (`sp_actualizar_imagen_reactivo_psicometrico`, `sp_actualizar_imagen_opcion_psicometrica`).

### Motor de Renderizado, Vista Previa Unificada y Test IQ
- `DocumentRenderService.php`: soporte de `background_fit = 'fill'`, tipografía avanzada (`letterSpacing`, `textTransform`, `lineHeight`, `fontWeight`, `borderRadiusMm`, `paddingMm`), `qr_block` con imagen PNG QR+logo ITNN y leyenda `VALIDACIÓN PÚBLICA QR`, y `signature_block` con firma transparente (`mix-blend-mode: multiply`) y subtítulo institucional.
- `DynamicTokenHydratorService.php` y `PsicometricoEstudianteController.php`: hidratación completa de `destinatario.prefijo_genero`, `destinatario.tipo`, `registro.folio_participante`, `registro.sello_corto`, `registro.fase`, `registro.qr_png_base64` e `institucion.director_firma_base64`.
- `seccion_reconocimiento_alumno.blade.php`: vista previa unificada 1:1 (`data-origen-plantilla="studio-v34"`) mediante `<iframe id="iframeLienzoReconocimiento" srcdoc="...">` generado directamente por `DocumentRenderService`.
- `seccion_test_iq.blade.php`: tarjetas de opción mejoradas con miniatura visual nítida junto al texto (`size-14 sm:size-16`), 0 scroll y CSP estricto.

## 3. Verificación
- `Spec037PlantillasFormatoOficialEImagenesIqTest` + `Spec036*` + `Spec035*` + `AccesoDatosSpOnlyTest` + `Pla157*` + `Pla158*` + render visual real verificado en Chromium (`preview_reco_spec037.png`) + Agente `08`.
