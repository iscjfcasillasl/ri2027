# PLA-159: Estudio Unificado de Plantillas Oficiales, DataGrids Editables, Gráficos Seleccionables y Correos Transaccionales

**Fecha:** 2026-12-07  
**Estado:** En Ejecución (Fase 0 Auditada en `docs/auditoria/INFORME_FASE0_INTEGRACION_ESTUDIO_PLANTILLAS.md`)  
**Alcance:** Exclusivo **Reto Iguana ITNN** (cero InnovaTec)  
**Metodología:** `/idea-to-prompt` (6 Pilares) + Harness² (Propose–Probe–Compose) + SP-Only / View-Only

---

## Pilar 1 — Objetivo Técnico y Funcional
Integrar de forma nativa dentro del Dashboard de Reto Iguana (`Ajustes -> Plantillas Oficiales`) un **Estudio Unificado de Plantillas** con arquitectura de 2 pantallas (*Biblioteca Visual con Miniaturas* + *Estudio de Edición a Espacio Completo*), resolviendo definitivamente el desbordamiento de encabezados y lienzos, eliminando tecnicismos de la interfaz, integrando los colores institucionales de `api/resources/css/tokens.css`, habilitando **DataGrids totalmente editables con orígenes de datos reales** (mostrar, ocultar, agregar, reordenar y renombrar columnas), **Gráficos seleccionables** (Barras Horizontales, Barras Verticales, Radar, Dona, Barras de Progreso) y adaptando todas las plantillas existentes —incluidos los **7 correos transaccionales del sistema** (activación de director, credenciales, código MFA, pre-registro, recuperación de contraseña, resultados y envío de documentos oficiales)— para editarse y renderizarse desde el motor unificado.

## Pilar 2 — Restricciones Absolutas e Invariantes
1. **Base de Datos (`reto_iguanas_v2`, MariaDB 10.4.32):** 0 `AUTO_INCREMENT`, 0 `ENUM`, 0 `JSON_TABLE`, dominio 100% en español, lecturas exclusivamente sobre `vw_*` y escrituras vía `CALL sp_*` (`AccesoDatosSpOnlyTest` deuda = 0).
2. **Seguridad y CSP Estricto:** 0 `onclick=`/`onchange=` inline, 0 `<script>` ejecutables inline, 0 `.innerHTML` con datos de usuario sin sanitizar, validación real MIME en carga de imágenes, sanitización SVG, bloqueo HTTP 403 para roles no autorizados (`DIR_EMS`, `DOC_EVAL`, `ALUM`).
3. **Estándar Visual y Cero Tecnicismos:** Uso exclusivo de variables CSS `var(--ri-*)` en vistas Blade UI (`HomogeneizacionVisualConfiguracionTest` 8/8 y `Pla153` en verde); cero exposición de términos técnicos (`WYSIWYG`, `JSON`, `DOM`, `DRM`, `AES-256`, `Pre-Flight`, `vw_*`, `sp_*`) al usuario final.
4. **Zonas Intocables:** No modificar `login-home`, `landing-home`, autenticación base ni cuentas canónicas ITNN.

## Pilar 3 — Arquitectura de Datos (Fase 1)
Migración `2026_12_07_000160_pla159_estudio_plantillas_origenes_datagrid_graficos_y_correos.php`:
- Crear catálogos normalizados (PK natural `VARCHAR`, 0 `AUTO_INCREMENT`, 0 `ENUM`):
  - `cat_origenes_datos_plantilla` (`codigo_origen`, `nombre`, `descripcion`, `vista_sql`, `soporta_tabla`, `soporta_grafico`, `activo`, `orden`)
  - `cat_origen_datos_columnas` (`codigo_origen`, `codigo_columna`, `etiqueta_default`, `alineacion_default`, `visible_default`, `orden`)
  - `cat_tipos_grafico_plantilla` (`codigo_tipo_grafico`, `nombre`, `descripcion`, `activo`, `orden`)
- Crear vistas de lectura `vw_cat_origenes_datos_plantilla`, `vw_cat_origen_datos_columnas`, `vw_cat_tipos_grafico_plantilla`.
- Crear SP `sp_doc_activar_plantilla_por_tipo(p_id_plantilla, p_codigo_convocatoria, p_curp_actor)` que activa atómicamente una plantilla y desactiva las demás del mismo `codigo_tipo_documento` en la convocatoria vigente.
- Ampliar `cat_tipos_documento_expedido` con `KARDEX_INTEGRAL` y los 7 tipos de correo transaccional (`CORREO_ACTIVACION_DIRECTOR`, `CORREO_CREDENCIALES`, `CORREO_DOCUMENTO_OFICIAL`, `CORREO_MFA`, `CORREO_PRE_REGISTRO`, `CORREO_RECUPERACION`, `CORREO_RESULTADOS`).
- Ampliar `cat_campos_dinamicos` con la categoría `CORREO` (`correo.codigo_mfa`, `correo.enlace_accion`, `correo.minutos_vigencia`, `correo.usuario_acceso`, `correo.clave_temporal`, `correo.estado_registro`, `resultados.tipo_evaluacion`, `resultados.resumen`, `documento.titulo`).
- Sembrar plantillas iniciales activas en `doc_plantillas` (con su versión y asignación a `CONV2027`) para `KARDEX_INTEGRAL` (con `data_grid` + `chart_block`) y los 7 correos institucionales usando la paleta de `tokens.css` (`#11244D`, `#0F766E`, `#FACC15`).

## Pilar 4 — Servicios Backend y Adaptación de Correos (Fase 2)
1. **`PlantillaDatosOrigenService.php`** (`api/app/Domains/Reconocimientos/Services/`):
   - Lista orígenes de datos, columnas disponibles y tipos de gráfico desde `vw_cat_*`.
   - Resuelve filas y series reales desde `vw_*` (o datos realistas de demostración / prueba extrema de textos largos) para cualquier origen (`RESULTADOS_EJE`, `HISTORIAL_PARTICIPACIONES`, `PERFIL_RIASEC`, `CARRERAS_AFINES`, `INDICADORES_APTITUD`, `RESUMEN_PLANTEL`).
2. **`DocumentRenderService.php` (Extensión):**
   - Renderizado de `data_grid` con columnas filtradas, ordenadas, renombradas, alineadas, estilos de borde (`none`, `horizontal`, `full`) y franjeado cebra.
   - Renderizado vectorial SVG en servidor de `chart_block` para los 5 tipos de gráfico (`BARRAS_H`, `BARRAS_V`, `RADAR`, `DONA`, `PROGRESO`) usando la paleta oficial ITNN.
   - Renderizado de `field` (con etiqueta opcional, disposición inline/stacked y autoajuste), `image`, `logo`, `line`, `button` y opacidad/marca de agua.
3. **`CorreoPlantillaInstitucionalService.php` + Adaptación de los 7 Mailables:**
   - Resuelve la plantilla activa por `codigo_tipo_documento` desde `vw_doc_plantillas`, hidrata variables dinámicas y genera HTML limpio responsivo para correo electrónico.
   - Si no existe plantilla activa o falla la consulta, cae de forma segura a la vista Blade original sin interrumpir el envío.
   - Adaptar: `ActivacionDirectorPlantelMailable`, `CredencialesAlumno`, `EnvioDocumentoOficialAlumnoMailable`, `NotificacionCodigoMfaMailable`, `NotificacionPreRegistroMailable`, `NotificacionRecuperacionMailable`, `NotificacionResultadosEvaluacionMailable`.
4. **Endpoints API (`ReconocimientosStudioController.php` + `routes/api.php`):**
   - `GET /api/reconocimientos/v34/origenes-datos` (catálogos de orígenes, columnas, tipos de gráfico y muestra de datos).
   - `POST /api/reconocimientos/v34/plantillas/{id}/activar` (activación atómica por subtipo vía `sp_doc_activar_plantilla_por_tipo`).
   - `POST /api/reconocimientos/v34/media/upload` (carga validada de imágenes PNG/JPG/WebP/GIF/SVG saneado).

## Pilar 5 — Interfaz Nativa del Estudio Unificado sin Desbordamiento (Fase 3)
Refactorización de `seccion_plantillas_documentos.blade.php`, `estudio-visual-v34.css` y `estudio-visual-v34.js`:
- **Vista 1 (Biblioteca de Plantillas):** Pestañas por categoría (*Todas, Kárdex y Resultados, Constancias y Oficios, Reconocimientos y Diplomas, Publicaciones y Avisos, Correos Institucionales*), filtros (*Todas, Activas, Base*), buscador, tarjetas con miniatura viva escalada, conmutador de activación por subtipo, botones *Editar*, *Duplicar*, *Vista Previa*, *Nueva Plantilla*.
- **Vista 2 (Estudio Visual a Espacio Completo dentro del Dashboard):**
  - Colapsa automáticamente el menú lateral del Dashboard al entrar al editor y lo restaura al volver a la biblioteca.
  - Barra superior compacta iconográfica sin desbordamiento (Regresar, Título editable, Deshacer/Rehacer, Modo de Datos [Plantilla / Alumno Real / Prueba Extrema], Guías, Zoom con *Ajustar a pantalla*, Vista Previa, Guardar).
  - Directorio izquierdo colapsable (*Por Secciones / Capas*, buscador, mostrar/ocultar, bloquear, subir/bajar capa, eliminar).
  - Cinta compacta de 4 pestañas (*Inicio*, *Insertar*, *Datos Automáticos*, *Diseño y Papel*) con botones dedicados para insertar **Tabla de Datos (Data Grid)**, **Gráfico Seleccionable**, **Campo Dinámico**, **Imagen**, **Logo ITNN**, **Firma**, **Código QR**, **Línea**, **Botón**.
  - Barra contextual inteligente según el bloque seleccionado:
    - Para **Tabla de Datos (`data_grid`)**: selector de origen de datos, gestor interactivo de columnas (casillas mostrar/ocultar, agregar columna disponible, subir/bajar orden, editar encabezado, alineación), estilo de bordes y cebra.
    - Para **Gráfico (`chart_block`)**: selector de tipo de gráfico (*Barras Horizontales, Barras Verticales, Radar, Dona, Barras de Progreso*), selector de origen de datos, título y paleta institucional.
    - Para **Campo Dinámico / Texto**: etiqueta, ancho/alto reservado (mm), modo de ajuste (*Autoajustar al espacio*, *Varias líneas*, *Recortar con `...`*), tamaño mínimo.
    - Para **Imagen**: subir/reemplazar imagen, ajuste (*Cubrir / Contener*), capa (*Delante / Detrás / Marca de agua*) y opacidad.
  - Lienzo centrado con `overflow: auto`, auto-fit zoom dinámico (`50%–200%`), 8 tiradores de redimensionamiento, guías magnéticas y recorte estricto de hoja.

## Pilar 6 — Plan de Verificación y Criterios de Aceptación (Fase 4)
- Compilación limpia: `php -l`, `node --check`, `php artisan retoiguana:publicar-tema --check`, `npm.cmd run build`.
- Suite nueva `Pla159EstudioUnificadoPlantillasDataGridGraficosYCorreosTest.php` verificando:
  1. Catálogos de orígenes de datos, columnas, tipos de gráfico y plantillas sembradas (Kárdex + 7 correos).
  2. Renderizado real de `data_grid` con columnas ocultas/reordenadas/renombradas y los 5 tipos de `chart_block` en `DocumentRenderService`.
  3. Activación atómica por subtipo (`POST /api/reconocimientos/v34/plantillas/{id}/activar`) y bloqueo 403 a roles no autorizados.
  4. Renderizado unificado de los 7 Mailables desde `doc_plantillas` sin tokens sin hidratar.
- Regresiones en verde: `Pla158*`, `Pla157*`, `Pla155*`, `AccesoDatosSpOnlyTest`, `HomogeneizacionVisualConfiguracionTest`.
- Registro final en `planes/bitacora.md`.
