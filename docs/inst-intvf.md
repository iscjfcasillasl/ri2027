# Tarea de Ingeniería UI/UX, Editor Documental y Verificador Oficial, Seguridad RBAC y Estandarización Global — Reto Iguana ITNN

## Contexto y Objetivo
Ejecutar una actualización integral de arquitectura UI/UX, capacidades de diseño documental, seguridad por permisos y estandarización de componentes en toda la plataforma **Reto Iguana ITNN** (Laravel 13, Livewire/Filament, MySQL 8, Tailwind CSS). El objetivo es integrar tanto el **Diseñador de Plantillas Oficiales** como el **Editor del Verificador Oficial de Documentos** directamente dentro del cuerpo principal de la plataforma bajo control RBAC y con retorno automático al listado; dotar al estudio visual de libertad total para tablas/grids con bordes configurables, áreas de texto enriquecido, etiquetas, campos dinámicos, tipografía personalizada y capas de imagen (`delante/detrás del texto`, `sólido/marca de agua`); unificar la carga y validación estricta de todo tipo de imágenes; consolidar el avatar como distintivo personal; rediseñar los formularios con proporcionalidad de campos; y estandarizar el uso de iconografía descriptiva e intuitiva en todo el sistema[cite: 1, 2, 3].

---

## 1. Integración en el Cuerpo de la Plataforma, Permisos RBAC y Retorno Automático
* **Carga Directa en el Cuerpo (`main-content`) Sin Salir de la Plataforma:**
  * Eliminar por completo la apertura en ventanas emergentes (`modal` o `slide-over`), pestañas nuevas o rutas externas para **Ver/Previsualizar**, **Crear**, **Editar** y **Clonar** tanto plantillas de documentos oficiales (`document_templates` / `recognition_templates`) como la plantilla/vista del **Verificador Oficial de Documentos**.
  * Configurar rutas internas dedicadas para que el editor cargue como una página completa dentro del contenedor principal (`main-content`) de la plataforma, manteniendo siempre visibles el menú lateral y la barra superior de navegación del módulo correspondiente.
* **Control de Acceso Granular (RBAC — Jerarquía `Permiso → Rol → Perfil`):**
  * Implementar permisos atómicos en la Matriz Institucional de Permisos para regular quién puede visualizar, crear, editar, clonar o publicar plantillas y configuraciones del verificador:
    * `document_templates.view`: Permite consultar el catálogo y abrir el editor/previsualizador en modo solo lectura.
    * `document_templates.create_edit`: Permite crear plantillas desde cero, clonar diseños (activos, base o históricos congelados), editar borradores y configurar la plantilla del Verificador Oficial de Documentos.
    * `document_templates.publish`: Permite aprobar, publicar y bloquear versiones oficiales para emisión y verificación pública.
    * `document_templates.delete`: Permite eliminar o archivar borradores no emitidos.
  * Vincular estos permisos por defecto a los roles institucionales autorizados (`SUPER_ADMIN`, `DIR_ITNN`, `Coordinador Institucional` y perfiles departamentales habilitados) y permitir su asignación/retiro desde el gestor de roles y perfiles.
  * Aplicar validación estricta tanto en **Backend** (Middlewares, Policies y Gates de Laravel, devolviendo `403 Forbidden` ante accesos directos por URL sin permiso) como en **Frontend** (directivas `@can` para mostrar, deshabilitar u ocultar acciones según el usuario).
* **Flujo de Clonación y Retorno Automático al Listado:**
  * Al clonar una plantilla existente o histórica congelada, abrir en el diseñador (dentro del cuerpo de la plataforma) una copia editable con toda su configuración previa (tamaño de hoja, orientación, márgenes, capas, tablas, campos dinámicos y firmantes) lista para renombrar y guardar.
  * Al terminar o guardar el diseño de la plantilla o del verificador (creación, edición o clonación), mostrar una notificación de confirmación y redirigir automáticamente a la pantalla correspondiente de la **lista de plantillas**, conservando los filtros o pestañas activas.
  * Incluir una acción explícita de **Volver al listado** con advertencia previa si existen cambios sin guardar.

---

## 2. Capacidades Avanzadas del Diseñador de Documentos y Verificador Oficial
* **Integración del Editor del Verificador Oficial y Mejora de Campos de Control:**
  * Integrar dentro del mismo estudio visual la edición de la plantilla y comprobante del **Verificador Oficial de Documentos** (vista de consulta por Folio/QR y constancia de validación).
  * Mejorar, estandarizar y ajustar los **campos de control** tanto en documentos oficiales como en el verificador: bloques configurables para **Folio Digital** (máscaras estándar, hexadecimal completa, oficio o compacta), **Libro Maestro** (Libro/Año, Hoja, Número de Registro), **Hash SHA-256**, **Código QR de verificación** (con nivel de corrección H y logo ITNN centrado), **Estatus de Vigencia** (Vigente, Rectificado, Revocado, Duplicado) y **Fecha/Hora de Expedición y Validación**, permitiendo ajustar su formato, etiquetas y acomodo con total precisión[cite: 1].
* **Edición Avanzada de Tablas y Cuadrículas (`Grids`):**
  * Incorporar inserción y edición visual de tablas/grids arrastrables en cualquier zona del documento o verificador, con controles granulares para:
    * **Bordes configurables:** Grosor del borde (en `px` o `pt`), tipo de línea (`sólida`, `punteada / dotted`, `discontinua / dashed`, `doble`), color de borde y visibilidad selectiva por lado (superior, inferior, izquierdo, derecho, bordes interiores o **bordes completamente invisibles** para usar la tabla como rejilla limpia de alineación y maquetación).
    * **Estructura y estilo de celdas:** Agregar/eliminar filas y columnas, ajustar anchos/alturas, relleno interno (`padding`), color de fondo por celda o fila alterna (estilo cebra/encabezado) e insertar dentro de cada celda texto, etiquetas, **campos dinámicos (`{{...}}`)**, logotipos o códigos QR[cite: 1, 2].
* **Libertad Absoluta en Campos Dinámicos, Áreas de Texto (`Text Area`) y Etiquetas:**
  * Permitir agregar múltiples **Áreas de Texto (`Text Area`)** enriquecidas y bloques de **etiquetas** en cualquier posición del lienzo (`header_zone`, `body_zone`, `footer_zone`), movibles y redimensionables mediante tiradores y guías magnéticas inteligentes[cite: 1].
  * Garantizar **libertad absoluta para usar e insertar campos dinámicos (`{{entidad.campo}}`)** tanto como elementos independientes arrastrables como insertados en línea dentro de cualquier `Text Area`, párrafo, etiqueta o celda de tabla (datos del participante, docente/evaluador, plantel/CCT/subsistema, convocatoria, premiación, libro maestro, autoridades firmantes de `perfil_institucional_itnn` y verificación)[cite: 1].
  * **Formato Personalizable por Elemento:** Permitir aplicar estilos independientes a cada bloque, etiqueta o fragmento de texto seleccionado: familia tipográfica (catálogo visual de fuentes institucionales, clásicas, caligráficas y monoespaciadas), tamaño de fuente, grosor (`font-weight`: normal, semibold, bold, extrabold), cursiva/subrayado, color de texto, color de resaltado/fondo, interlineado, espaciado entre letras, alineación y opción de autoajuste (`shrink_to_fit`) para prevenir desbordamientos con nombres extensos[cite: 1, 2].
* **Control de Capas de Imagen (`z-index`) y Modos de Fondo:**
  * **Orden de apilamiento (`z-index`):** Incorporar controles explícitos en la barra de herramientas y en el inspector de capas para posicionar cualquier imagen, sello, firma o forma gráfica **delante del texto**, **detrás del texto**, **traer al frente** o **enviar al fondo**, con bloqueo independiente (`candado`) para evitar selecciones accidentales al editar textos encima[cite: 1].
  * **Modos de Imagen y Fondo:** Permitir configurar imágenes de fondo o insertadas en formato **sólido / normal** (ajuste `cover`, `contain` o estirado a sangre completa) o en formato **marca de agua** con control deslizante de opacidad (`0%–100%`), escala y centrado automático[cite: 1].

---

## 3. Componente Global de Carga de Imágenes (Drag & Drop) y Validación Integral
* **Componente Reutilizable en Toda la Plataforma:**
  * Sustituir todos los inputs de archivo tradicionales del sistema por un componente único de carga y edición de imágenes (aplicable a `perfil_institucional_itnn`, `perfil_autoridades_firmantes`, `perfil_medios_institucionales`, `document_template_assets`, avatar de usuario, logos de planteles/subsistemas, evidencias y noticias).
  * Soportar **arrastrar y soltar (Drag & Drop)** con retroalimentación visual (`dragover`), **clic y explorar** desde el dispositivo, **vista previa instantánea** (con patrón ajedrezado sutil para validar transparencias en firmas y logos PNG) y controles rápidos con iconos descriptivos para **reemplazar** o **eliminar**.
* **Validación Estricta en Frontend y Backend para Todo Tipo de Imagen:**
  * **Reglas por Categoría de Imagen:**
    * *Firmas autógrafas y sellos oficiales:* Formato obligatorio `PNG` (verificando canal alfa/transparencia), peso máximo **2 MB**, resolución óptima para impresión (300 DPI).
    * *Logotipos institucionales y de convocatoria (ITNN, TecNM, SEP, Reto Iguana, planteles EMS):* Formatos `PNG` o `WebP` (y `JPG` donde no se requiera transparencia), peso máximo **3 MB**.
    * *Avatares / Fotografías de identificación de usuario:* Formatos `JPG/JPEG`, `PNG` o `WebP`, peso máximo **2 MB**, dimensiones mínimas (`200×200 px`) y máximas (`4096×4096 px`).
    * *Fondos de plantillas documentales, marcas de agua, portadas y plecas:* Formatos `PNG`, `JPG/JPEG` o `WebP`, peso máximo **8 MB**, validación de resolución mínima acorde al tamaño de hoja.
    * *Evidencias, noticias y recursos generales:* Formatos `PNG`, `JPG/JPEG` o `WebP`, peso máximo **5 MB**.
  * **Validación en Frontend (Inmediata):** Validar extensión, tipo MIME, peso máximo en MB/KB y decodificación real en memoria mediante `Image()` para bloquear archivos corruptos o dimensiones inválidas antes de subir, mostrando errores claros *inline*.
  * **Validación en Backend (Laravel 13):** Aplicar reglas estrictas (`image`, `mimes`, `mimetypes`, `max`, `dimensions`), verificar firma binaria real (`finfo` / `getimagesize()`), almacenar con nombres sanitizados únicos (ULID / SHA-256), eliminar archivos huérfanos en `storage` al reemplazar/borrar y auditar cambios sobre activos institucionales.

---

## 4. Avatar / Fotografía de Identificación en Datos Personales
* **Ubicación en Datos Personales:** Integrar la carga y edición del **avatar (fotografía de usuario / medio de identificación)** directamente dentro de la sección **Datos Personales** del perfil del usuario, utilizando el componente global Drag & Drop con su perfil de validación correspondiente.
* **Distintivo Personal del Usuario:**
  * Configurar el avatar como el distintivo visual principal del usuario autenticado en toda la plataforma.
  * Mostrarlo de forma consistente en la barra superior de navegación (junto al nombre y rol activo), en la tarjeta de perfil y en credenciales, pases o encabezados internos donde se identifique al participante, docente, evaluador o administrativo.
  * Incluir un respaldo (*fallback*) limpio con las iniciales del usuario cuando aún no haya cargado su fotografía.

---

## 5. Rediseño Visual y Proporcionalidad de Inputs en Formularios
* **Estética Unificada:** Estandarizar todos los controles de formulario (`input`, `select`, `textarea`) bajo la identidad visual del ITNN: bordes limpios, esquinas redondeadas consistentes, estados `:focus` bien definidos, etiquetas claras, indicadores de obligatoriedad y mensajes de validación *inline* debajo de cada campo.
* **Ancho y Longitud Acorde al Dato (Grid Proporcional):** Evitar que todos los campos ocupen el 100% del contenedor por defecto. Estructurar los formularios mediante rejillas responsivas (`grid`) asignando el ancho visual (`col-span`) y el atributo `maxlength` según la longitud real del dato almacenado[cite: 3]:
  * **Campos ultra-cortos (3–6 caracteres):** Código Postal (`maxlength="5"`), siglas, año, número de grupo o lista.
  * **Campos cortos / identificadores (8–18 caracteres):** Folios compactos (`8–10` caracteres), teléfonos (`maxlength="10"`), RFC (`12–13` caracteres), CURP (`maxlength="18"`), matrículas.
  * **Campos medianos:** Nombres, apellidos, correos electrónicos, cargos institucionales.
  * **Campos largos (ancho completo):** Domicilios completos, nombres de planteles o subsistemas, observaciones y descripciones extensas.
* **Responsividad:** Agrupar armoniosamente los campos cortos en filas multipropósito en escritorio/tablet sin dejar espacios vacíos desproporcionados, y apilarlos de forma limpia en dispositivos móviles[cite: 3].

---

## 6. Estandarización Global de Iconografía Descriptiva e Intuitiva
* **Cobertura en Toda la Plataforma:** Auditar y actualizar todos los botones, enlaces de acción, barras de herramientas, cabeceras de sección, tablas de registros y formularios de **toda la plataforma** para incorporar iconos descriptivos e intuitivos que comuniquen de inmediato cada acción.
* **Catálogo Único de Mapeo Acción → Icono (Heroicons / SVG Unificado):**
  * **Nuevo / Crear / Agregar:** `plus` / `plus-circle` / `document-plus`.
  * **Guardar / Confirmar / Aplicar:** `check` / `check-circle` / `document-check`.
  * **Editar / Modificar:** `pencil-square` / `pencil`.
  * **Clonar / Duplicar:** `document-duplicate` / `square-2-stack`.
  * **Borrar / Eliminar:** `trash` (reservando el color rojo `#DC3545` exclusivamente para acciones destructivas y estados de error).
  * **Ver / Vista Previa / Detalle:** `eye`.
  * **Descargar / Exportar:** `arrow-down-tray`.
  * **Subir / Cargar Archivo:** `cloud-arrow-up` / `arrow-up-tray`.
  * **Regresar / Volver al Listado:** `arrow-left`.
  * **Publicar / Aprobar / Bloquear:** `check-badge` / `lock-closed`.
  * **Buscar / Filtrar / Limpiar Filtros:** `magnifying-glass` / `funnel` / `x-mark`.
* **Consistencia y Accesibilidad:** Mantener tamaños uniformes (`w-4 h-4` en acciones de tabla/botones compactos; `w-5 h-5` en acciones principales y cabeceras) con alineación `inline-flex items-center gap-1.5`, etiquetas claras en botones principales y `tooltip` / `aria-label` descriptivos en acciones compactas de tablas.

---

## Criterios de Aceptación
1. **Editor y Verificador integrados, seguros y con retorno:** Tanto el diseñador de plantillas oficiales como el editor del Verificador Oficial de Documentos abren dentro del cuerpo principal de la plataforma (sin modales ni salir del sistema), validan permisos RBAC (`view`, `create_edit`, `publish`, `delete`) en frontend y backend, y al guardar redirigen automáticamente a la lista de plantillas correspondiente.
2. **Libertad total de diseño documental:** El estudio permite ajustar campos de control, editar tablas/grids (grosor, estilo y visibilidad/invisibilidad de bordes), insertar áreas de texto y etiquetas con campos dinámicos libres y formato tipográfico completo, así como controlar capas de imagen (`delante/detrás del texto`) y fondos (`sólido` o `marca de agua`).
3. **Carga y validación total de imágenes:** Todas las imágenes del sistema (firmas, sellos, logos, avatares, fondos y evidencias) se gestionan mediante Drag & Drop o clic y superan validaciones estrictas de formato, transparencia, peso, dimensiones e integridad binaria en frontend y backend.
4. **Identidad personal y formularios proporcionales:** El avatar se gestiona desde Datos Personales como distintivo visual del usuario en toda la interfaz, y todos los formularios ajustan el ancho de cada `input` a la longitud real del dato.
5. **Iconografía intuitiva global:** Todas las acciones de la plataforma (guardar, editar, borrar, nuevo, clonar, volver, descargar, etc.) en cualquier pantalla, tabla o formulario emplean iconos descriptivos estandarizados.