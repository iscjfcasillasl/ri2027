# SPEC-016 — Coherencia Total de Plantillas, Logos BD sin 404, QR con Logo ITNN, Cabecera Editable, Fondo/Encabezado/Pie y Grid Orientativo Real

- **Estado:** `CERRADA` (`CUMPLE` — Veredicto independiente Agente `08`)
- **Fecha:** `2026-12-15`
- **Prioridad:** `P0` (Coherencia 1:1 Diseñador ↔ PDF/HTML y Datos Reales del Participante)
- **Zonas Protegidas:** `landing-home` y `login-home` **intactos**.

## 1. Entregables Ejecutados
1. **QR SVG con Logo ITNN al Centro (`CodigoQrService.php`):** `generarSvg()` incrusta el logo activo del ITNN (`LOGO_PRINCIPAL`/`LOGO_ITNN` desde `vw_institucional_recursos_graficos` con fallback `images/logos/logo_itnn.png`) en base64 sobre insignia central blanca, manteniendo `aria-label="Código QR de Validación Oficial"`.
2. **Logos en BD sin 404 y Resolución Dinámica:** `ReconocimientosStudioController::actualizarLogoVersionado()` espejea el archivo en `public/storage/plantillas_media/logos` cuando `public/storage` no es symlink; `estudio-plantillas-unificado.js` y `DocumentRenderService.php` priorizan `logoCode` activo de BD sobre `src` fijo.
3. **Cabecera de Oficio Editable en Kárdex (`000170`):** Migración `2026_12_15_000170_spec016_kardex_cabecera_editable_y_page_config.php` separa `kdx_oficio_meta` en 4 bloques independientes (`kdx_meta_fecha`, `kdx_meta_oficio`, `kdx_meta_asunto`, `kdx_meta_certamen`) e inicializa `page_config`.
4. **Edición Libre + Capas de Hoja 1:1 (`page_config`):** Controles `X/Y/An/Al` en mm y editor de color para `line`/`shape`/`shape_block` en barra contextual, más controles de Encabezado, Pie de página, Imagen de fondo y Marca de agua en `seccion_plantillas_documentos.blade.php`, renderizados 1:1 en `estudio-plantillas-unificado.js` y `DocumentRenderService::construirCapasPaginaHtml()`.
5. **Grid Orientativo Real sin Datos Ficticios (`PlantillaDatosOrigenService.php`):** En modo `real` nunca inyecta filas demo; implementadas consultas reales para `CARRERAS_AFINES` (`vw_orientador_arquetipos`) e `INDICADORES_APTITUD` (`vw_perfil_estimacion`), priorizando alumnos con perfil orientativo real.

## 2. Verificación
- `Spec016*` + `Spec012*` + `Spec002*` + `Pla159*`: **19 passed (213 assertions)**; `node --check` exit `0`.
