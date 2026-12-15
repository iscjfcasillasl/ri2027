# Tarea de Ingeniería UI/UX, Editor Documental y Verificador Oficial, Seguridad RBAC y Estandarización Global — Reto Iguana ITNN

## Contexto y Objetivo
Ejecutar una actualización integral de arquitectura UI/UX, capacidades de diseño documental, seguridad por permisos y estandarización de componentes en toda la plataforma **Reto Iguana ITNN** (Laravel 13, Livewire/Filament, MySQL 8, Tailwind CSS). El objetivo es:
1. Integrar tanto el **Diseñador de Plantillas de Documentos y Reconocimientos** como el **Editor del Verificador Oficial de Documentos** directamente dentro del cuerpo principal de la plataforma bajo control RBAC y con retorno automático al listado.
2. Dotar al estudio visual de herramientas completas para agregar y gestionar logos e imágenes, tablas/grids con bordes configurables, áreas de texto enriquecido, etiquetas, campos dinámicos y tipografía personalizada.
3. Unificar la carga y validación estricta de todo tipo de imágenes.
4. Consolidar el avatar como distintivo personal del usuario.
5. Rediseñar todos los formularios del sistema aplicando proporcionalidad de campos e incorporando como **regla global obligatoria un icono Heroicon representativo dentro de cada `input`** según el tipo de dato capturado.
6. Estandarizar el uso de iconografía descriptiva e intuitiva en todas las acciones de cada pantalla, formulario y sección.

---

## 1. Integración en el Cuerpo de la Plataforma, Permisos RBAC y Retorno Automático
* **Carga Directa en el Cuerpo (`main-content`) Sin Salir de la Plataforma:**
  * Eliminar por completo la apertura en ventanas emergentes (`modal` o `slide-over`), pestañas nuevas o rutas externas para **Ver/Previsualizar**, **Crear**, **Editar** y **Clonar** tanto plantillas de documentos y reconocimientos (`document_templates` / `recognition_templates`) como la plantilla/vista del **Verificador Oficial de Documentos**.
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
  * Al clonar una plantilla existente o histórica congelada, abrir en el diseñador (dentro del cuerpo de la plataforma) una copia editable con toda su configuración previa (tamaño de hoja, orientación, márgenes, capas, logos/imágenes, tablas, campos dinámicos y firmantes) lista para renombrar y guardar.
  * Al terminar o guardar el diseño de la plantilla o del verificador (creación, edición o clonación), mostrar una notificación de confirmación y redirigir automáticamente a la pantalla correspondiente de la **lista de plantillas**, conservando los filtros o pestañas activas.
  * Incluir una acción explícita de **Volver al listado** con advertencia previa si existen cambios sin guardar.

---

## 2. Capacidades Avanzadas del Diseñador de Documentos, Reconocimientos y Verificador Oficial
* **Inserción y Gestión de Logos e Imágenes en el Lienzo:**
  * Incorporar en la barra de herramientas y panel lateral del editor un módulo dedicado para **Agregar Logos e Imágenes** al documento, reconocimiento o verificador desde dos orígenes:
    1. **Biblioteca de Logos y Medios Institucionales (`perfil_institucional_itnn` y `perfil_medios_institucionales`):** Permitir insertar con un clic o arrastrando al lienzo los logotipos oficiales vigentes (ITNN, TecNM, SEP, Reto Iguana, sello oficial, plecas de encabezado/pie, marcas de agua y logos de planteles/subsistemas). Mantener vinculación dinámica con la fuente única de verdad institucional (de modo que al actualizar el logo del ITNN, se actualice automáticamente tanto en los slots vinculados como en el centro del **Código QR**), e incluir acceso directo para **agregar o actualizar nuevas entidades de logos**.
    2. **Carga de Imágenes Personalizadas en el Editor (`document_template_assets`):** Permitir subir imágenes específicas para la plantilla directamente desde el editor mediante Drag & Drop o selector (aplicando la validación estricta de formato, transparencia PNG, dimensiones y peso) para fondos a sangre completa (*full-bleed*), marcos decorativos, sellos o gráficos adicionales.
  * **Control de Capas (`z-index`), Modos de Imagen y Edición Directa:**
    * Permitir posicionar cualquier imagen, logo, sello o forma gráfica **delante del texto**, **detrás del texto**, **traer al frente** o **enviar al fondo**, con bloqueo independiente (`candado`).
    * Soportar modo **sólido / normal** (ajuste `cover`, `contain` o estirado) y modo **marca de agua** con control de opacidad (`0%–100%`), redimensionamiento proporcional (bloqueo de relación de aspecto), reemplazo rápido de imagen manteniendo posición/tamaño, agrupación/desagrupación (`Ctrl+G` / `Ctrl+Shift+G`) y eliminación con tecla `Suprimir` + deshacer (`Ctrl+Z`).
* **Integración del Editor del Verificador Oficial y Mejora de Campos de Control:**
  * Integrar dentro del mismo estudio visual la edición de la plantilla y comprobante del **Verificador Oficial de Documentos** (vista de consulta por Folio/QR y constancia de validación).
  * Mejorar, estandarizar y ajustar los **campos de control** tanto en documentos oficiales como en el verificador: bloques configurables para **Folio Digital** (máscaras estándar, hexadecimal completa, oficio o compacta), **Libro Maestro** (Libro/Año, Hoja, Número de Registro), **Hash SHA-256**, **Código QR de verificación** (con nivel de corrección H y logo institucional ITNN centrado actualizable), **Estatus de Vigencia** (Vigente, Rectificado, Revocado, Duplicado) y **Fecha/Hora de Expedición y Validación**, permitiendo ajustar su formato, etiquetas y acomodo con total precisión.
* **Edición Avanzada de Tablas y Cuadrículas (`Grids`):**
  * Incorporar inserción y edición visual de tablas/grids arrastrables en cualquier zona del documento o verificador, con controles granulares para:
    * **Bordes configurables:** Grosor del borde (en `px` o `pt`), tipo de línea (`sólida`, `punteada / dotted`, `discontinua / dashed`, `doble`), color de borde y visibilidad selectiva por lado (superior, inferior, izquierdo, derecho, bordes interiores o **bordes completamente invisibles** para usar la tabla como rejilla limpia de alineación y maquetación).
    * **Estructura y estilo de celdas:** Agregar/eliminar filas y columnas, ajustar anchos/alturas, relleno interno (`padding`), color de fondo por celda o fila alterna (estilo cebra/encabezado) e insertar dentro de cada celda texto, etiquetas, **campos dinámicos (`{{...}}`)**, logotipos o códigos QR.
* **Libertad Absoluta en Campos Dinámicos, Áreas de Texto (`Text Area`) y Etiquetas:**
  * Permitir agregar múltiples **Áreas de Texto (`Text Area`)** enriquecidas y bloques de **etiquetas** en cualquier posición del lienzo (`header_zone`, `body_zone`, `footer_zone`), movibles y redimensionables mediante tiradores y guías magnéticas inteligentes.
  * Garantizar **libertad absoluta para usar e insertar campos dinámicos (`{{entidad.campo}}`)** tanto como elementos independientes arrastrables como insertados en línea dentro de cualquier `Text Area`, párrafo, etiqueta o celda de tabla (datos del participante, docente/evaluador, plantel/CCT/subsistema, convocatoria, premiación, libro maestro, autoridades firmantes de `perfil_institucional_itnn` y verificación).
  * **Formato Personalizable por Elemento:** Permitir aplicar estilos independientes a cada bloque, etiqueta o fragmento de texto seleccionado: familia tipográfica (catálogo visual de fuentes institucionales, clásicas, caligráficas y monoespaciadas), tamaño de fuente, grosor (`font-weight`: normal, semibold, bold, extrabold), cursiva/subrayado, color de texto, color de resaltado/fondo, interlineado, espaciado entre letras, alineación y opción de autoajuste (`shrink_to_fit`) para prevenir desbordamientos con nombres extensos.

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

## 5. Rediseño Visual, Heroicon Representativo en Cada Input y Proporcionalidad en Formularios
* **Regla Global Obligatoria — Heroicon Representativo en Cada Input del Sistema:**
  * **Cobertura Total:** Todo campo de entrada (`input`, `select`, `textarea`) en **todos los formularios de la plataforma** (registro/pre-registro, datos personales, perfil institucional ITNN, autoridades firmantes, planteles, usuarios/roles, convocatorias, buscadores y filtros) debe integrar un **Heroicon** representativo del tipo de dato que se captura.
  * **Diseño e Implementación Técnica:**
    * Crear/estandarizar un componente base reutilizable (ej. `<x-ui.input icon="..." />`, `<x-ui.select icon="..." />`, `<x-ui.textarea icon="..." />`) que posicione el icono dentro del borde izquierdo del campo (`pointer-events-none`, tamaño `w-4 h-4` o `w-5 h-5`, margen izquierdo `pl-3` y relleno en el texto `pl-10`; alineado en la esquina superior izquierda `top-3` para `textarea`).
    * **Estados Visuales Dinámicos:** Color neutro en reposo (`text-slate-400`), transición suave al color institucional al enfocar el campo (`group-focus-within:text-[#1B396A]` o `#0F766E`), estado atenuado en campos `readonly` o `disabled`, y cambio a rojo (`text-[#DC3545]`) cuando el campo presente error de validación.
  * **Catálogo Estándar Tipo de Dato → Heroicon:**
    * **Nombre de persona / Apellidos / Usuario:** `user`
    * **Institución / Plantel / Subsistema / Departamento:** `building-office-2` / `academic-cap`
    * **Teléfono / Celular / Extensión:** `phone` / `device-phone-mobile`
    * **Correo electrónico:** `envelope`
    * **CURP / Matrícula / RFC / Identificación oficial:** `identification`
    * **CCT / Clave institucional / Folio / Código numérico:** `hashtag` / `qr-code`
    * **Domicilio / Calle / Número / Localidad / Código Postal:** `map-pin` / `home`
    * **Cargo / Puesto / Grado académico:** `briefcase`
    * **Rol / Perfil / Permiso / Contraseña:** `shield-check` / `lock-closed`
    * **Fecha / Año / Vigencia / Hora:** `calendar` / `clock`
    * **Sitio web / URL / Enlace:** `globe-alt` / `link`
    * **Color institucional / Paleta:** `swatch`
    * **Búsqueda / Filtro:** `magnifying-glass` / `funnel`
    * **Observaciones / Descripción / Leyenda / Notas:** `document-text`
* **Estética Unificada y Ancho Acorde al Dato (Grid Proporcional):**
  * Estandarizar bordes limpios, esquinas redondeadas consistentes, estados `:focus` bien definidos, etiquetas claras, indicadores de obligatoriedad y mensajes de validación *inline* debajo de cada campo.
  * Evitar que todos los campos ocupen el 100% del contenedor por defecto. Estructurar los formularios mediante rejillas responsivas (`grid`) asignando el ancho visual (`col-span`) y el atributo `maxlength` según la longitud real del dato almacenado (considerando el espacio del icono interno):
    * **Campos ultra-cortos (3–6 caracteres):** Código Postal (`maxlength="5"`), siglas, año, número de grupo o lista.
    * **Campos cortos / identificadores (8–18 caracteres):** Folios compactos (`8–10` caracteres), teléfonos (`maxlength="10"`), RFC (`12–13` caracteres), CURP (`maxlength="18"`), matrículas.
    * **Campos medianos:** Nombres, apellidos, correos electrónicos, cargos institucionales.
    * **Campos largos (ancho completo):** Domicilios completos, nombres de planteles o subsistemas, observaciones y descripciones extensas.
  * Agrupar armoniosamente los campos cortos en filas multipropósito en escritorio/tablet sin dejar espacios vacíos desproporcionados, y apilarlos de forma limpia en dispositivos móviles.

---

## 6. Estandarización Global de Iconografía Descriptiva e Intuitiva en Acciones
* **Cobertura en Toda la Plataforma:** Auditar y actualizar todos los botones, enlaces de acción, barras de herramientas, cabeceras de sección y tablas de registros de **toda la plataforma** para incorporar Heroicons descriptivos e intuitivos que comuniquen de inmediato cada acción, manteniendo coherencia visual con los iconos de los formularios.
* **Catálogo Único de Mapeo Acción → Heroicon:**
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
2. **Logos, imágenes y libertad total de diseño documental:** El editor permite insertar y gestionar logos institucionales (vinculados a `perfil_institucional_itnn` y al centro del QR) e imágenes personalizadas en el lienzo, controlar capas (`delante/detrás del texto`) y fondos (`sólido` o `marca de agua`), ajustar campos de control, editar tablas/grids (grosor, estilo y visibilidad/invisibilidad de bordes) e insertar áreas de texto y etiquetas con campos dinámicos libres y formato tipográfico completo.
3. **Carga y validación total de imágenes:** Todas las imágenes del sistema (firmas, sellos, logos, avatares, fondos y evidencias) se gestionan mediante Drag & Drop o clic y superan validaciones estrictas de formato, transparencia, peso, dimensiones e integridad binaria en frontend y backend.
4. **Identidad personal y formularios con Heroicons y proporcionalidad:** El avatar se gestiona desde Datos Personales como distintivo visual del usuario en toda la interfaz; **cada `input` del sistema incorpora su Heroicon representativo del tipo de dato** y ajusta su ancho visual (`grid`/`col-span`) y `maxlength` a la longitud real del dato capturado.
5. **Iconografía intuitiva global en acciones:** Todas las acciones de la plataforma (guardar, editar, borrar, nuevo, clonar, volver, descargar, etc.) en cualquier pantalla, tabla o formulario emplean Heroicons descriptivos estandarizados.