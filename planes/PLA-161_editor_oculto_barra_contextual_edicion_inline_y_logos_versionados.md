# PLA-161: Ocultamiento Estricto del Editor, Barra Contextual Dorada, Edición Directa por Doble Clic y Versionado Histórico de Logos en BD

**Fecha:** 2026-12-07  
**Estado:** En Verificación Final  
**Referencia:** `docs/Plantillas oficiales/estudio_de_plantillas_reto_iguana_itnn (1).html`

## Correcciones e Implementaciones
1. **Visibilidad exclusiva Pantalla 1 vs Pantalla 2:** Corrección de precedencia CSS (`.is-hidden` / `[hidden]` con `display: none !important`) y atributo nativo `hidden` en `#studioV34App`, garantizando que el editor permanezca oculto hasta abrir/editar/crear una plantilla y que cada pantalla ocupe su propia vista completa dentro de la plataforma.
2. **Tarjetas limpias en Catálogo Visual:** Insignias `ACTIVA` (superior izquierda) + formato (`Vertical Carta` / `Horizontal Carta` / `Formato Correo` / `Formato Web`), vista previa enriquecida en correos, toggle `☑ Activa / ☐ Activar` e iconos rápidos (*Editar, Copiar, Vista Previa, Desactivar sin borrado físico*).
3. **Edición intuitiva, etiquetas sin tecnicismos y barra contextual dorada:** Nombres humanos en `ELEMENTOS DEL DOCUMENTO` (doble clic para renombrar), cápsulas amigables de datos automáticos, edición directa por doble clic en lienzo, controles de **Borde + color** e iconos de alineación en `Inicio`, y barra contextual dorada con *Reemplazar dato automático*, cuadro de texto editable y 6 botones `Alinear a hoja: Izq | Cen H | Der | Arr | Med V | Abj`.
4. **Actualización de Logos con Versionado Histórico Inmutable en BD:** Migración `2026_12_07_000162` (`cat_tipos_recurso` + `vw_institucional_logos_versiones` + `sp_doc_registrar_nueva_version_logo`) y endpoints `GET /api/reconocimientos/v34/logos/historial` y `POST /api/reconocimientos/v34/logos/actualizar` que guardan una nueva versión activa preservando las imágenes y registros anteriores intactos para documentos ya emitidos.
