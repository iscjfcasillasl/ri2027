# PLA-151 — Logotipos Propios para Planteles Demo Sandbox, Modales Wizard `nav-tab` de Alumnos + Correo Obligatorio + Folio Hexadecimal + Auto-Examen en Activación, Unificación Global `nav-tab`, DataGrid de Medios, Gestión Encapsulada de Directores ITNN y Editor Visual WYSIWYG de Plantillas Oficiales

**Fecha:** 2026-11-20  
**Tipo:** Evolución Integral UI/UX + Lógica Académica + Normalización 5FN SP-Only + Documentación Oficial WYSIWYG  
**Metodología Aplicada:** `idea-to-prompt` (6 Pilares) + Harness² (Propose–Probe–Compose) + SP-Only (`AccesoDatosSpOnlyTest` = 0 deuda)

---

## 1. Contexto y Prompt Estructurado (`idea-to-prompt` · 6 Pilares)

### Pilar 1 — Logotipos Propios para Planteles Demo Sandbox (Cero Logo ITNN)
- Crear un emblema propio para los planteles de prueba/sandbox (`api/public/images/planteles/logo_plantel_demo_sandbox.png`) distinto al logotipo institucional del ITNN.
- Asignarlo mediante `CALL sp_actualizar_logotipo_plantel` a todos los planteles Demo Sandbox (`18DEMO0001D`..`18DEMO0007U`) y garantizar que ningún fallback de plantel Demo recurra a `logo_itnn.png`.

### Pilar 2 — Alumnos: Modales Wizard `nav-tab`, Correo Obligatorio para Validar, Folio Hexadecimal y Auto-Generación de Examen
- Reestructurar tanto `modalEditarAlumnoParticipante` como `modalRegistrarParticipanteAlum` (`seccion_alumnos.blade.php` + `alumnos.js`) bajo el estándar `nav-tab` (`.bs-nav-tabs`) en 3 pestañas limpias: **1. Datos del Alumno**, **2. Domicilio** (`<x-buscador-domicilio-sepomex>` + `Calle` / `Número` / `Número interior (opcional)`), y **3. Matrícula y Participación**.
- Bloquear la validación/confirmación (`CONF`/`CF`) de cualquier sustentante que carezca de correo electrónico válido en frontend y backend (`ResultadosInstitucionalesController::validarInscripcionAlumno`, HTTP `422`), dado que la activación de cuenta y el registro se envían por correo electrónico.
- Generar `folio_inscripcion` en `RegistroParticipanteService::generarFolioInscripcionHex(clavePlantel, curp, fechaYmd)` como código hexadecimal mayúsculo determinístico de 23 caracteres (`^[0-9A-F]{23}$`, compatible con `VARCHAR(25)`) compuesto por: **clave/número del plantel + fecha (`YYYYMMDD` en hex) + últimos 5 caracteres de la CURP**, integrándolo en el registro individual y carga masiva CSV (`ParticipantesInstitucionalesController`).
- Al confirmar la activación de cuenta de un estudiante (`ActivacionCuentaService::completarActivacionConMfa`), invocar automáticamente `AsignadorExamenService::asignarExamenParaInscripcion()` respetando estrictamente la Exclusión por Plantel y la Segmentación por Subsistema.

### Pilar 3 — Unificación Global del Diseño `nav-tab` en Todo el Sistema
- Estandarizar todas las barras de pestañas del sistema al diseño oficial `nav-tab` (`.bs-nav-tabs`, `.bs-tab`, `.bs-tab-active`, `.bs-tab-inactive`, `.bs-tab-panel-wrapper`) en:
  - Perfil Institucional ITNN (`formulario.blade.php` + `perfil-institucional.js`)
  - Convocatorias (`seccion_fases_convocatoria.blade.php` + `convocatorias.js`)
  - Horarios y Ejes (`seccion_horarios.blade.php` + `horarios-ejes.js`)
  - Gestión de Usuarios (`seccion_usuarios_gestion.blade.php` + `usuarios-gestion.js`)
  - Roles y Permisos (`seccion_tipos_usuario.blade.php` + `tipos-usuario.js`)
  - Misión Instinto (`.ri-tabs` estilizado de forma consistente) y todos los modales wizard (`alumnos`, `directores`, `plantillas`).

### Pilar 4 — Perfil Institucional Tab 2 (`Imagen y Logos`): DataGrid con Miniatura, Tipo, Editar/Reemplazar y Eliminar
- Sustituir las tarjetas sueltas de `#seccion-imagen` por un **DataGrid paginado** (`gridMediosInstitucionales`) con miniatura real, tipo de imagen (`cat_tipos_medio_institucional`), descripción/estatus del evento en curso y acciones para **Editar / Reemplazar** (modal dedicado) y **Eliminar** (baja lógica SP-Only `sp_eliminar_medio_institucional`, sincronizando con `institucional_recursos_graficos` y `perfil_institucional_itnn`).

### Pilar 5 — Perfil Institucional Tab 5 (`Dirección del Plantel`): Encapsulamiento Limpio, DataGrid de Directores, Modal Wizard `nav-tab`, Correo Permanente ITNN y Correo de Actualización de Contraseña
- Eliminar la desorganización inline y corregir la violación de Regla #15 (eliminar toda referencia visible a `historial_directores_itnn` en Blade y JS).
- Mostrar un **DataGrid paginado** (`gridDirectoresItnn`) de directores con: **Avatar/Fotografía**, **Titular / CURP / Cargo**, **Firma Autógrafa** (sin `<img>` rotos) + **Firma Digital SHA-256**, **Periodo**, **Estado (`ACTIVO` / `HISTÓRICO`)** y **Acciones**.
- Incorporar botón **`+ Nuevo Director(a)`** con modal Wizard `nav-tab` (Tab 1: Datos Personales, Cargo, Fotografía y Correo Institucional Permanente solo lectura; Tab 2: Firma Autógrafa + generación SHA-256).
- Al designar un nuevo director: cerrar automáticamente el periodo del director previo, preservar inmutable el correo institucional `direccion@nortenayarit.tecnm.mx` y despachar automáticamente un **correo seguro de actualización de contraseña** (`RecuperacionContrasenaService::solicitarRecuperacion` -> `NotificacionRecuperacionMailable`) a dicha cuenta institucional.

### Pilar 6 — Perfil Institucional Tab 6 (`Plantillas Oficiales`): Editor Visual WYSIWYG Fiel en Impresión, PDF y Adjunto por Correo
- Modelar en 5FN normalizada (`cat_bloques_plantilla`, `cat_alineaciones_diseno`, `plantilla_bloques_diseno` + `vw_plantilla_bloques_diseno` + `sp_guardar_bloque_diseno_plantilla` — cero `AUTO_INCREMENT`, cero `ENUM`, cero `JSON`) el orden, visibilidad, alineación, escala tipográfica, margen y etiqueta personalizada de los 10 bloques del documento.
- Convertir `modalEditarPlantilla` en un **Editor Visual WYSIWYG en vivo** a pantalla dividida (izquierda: `nav-tab` con `1. Textos y Datos`, `2. Acomodo y Elementos`, `3. Estilo e Imágenes`; derecha: lienzo en tiempo real que refleja exactamente cómo se verá el documento mientras se construye).
- Compartir `PlantillaDisenoService` y renderizado por bloques ordenados entre: **Previsualización / Impresión** (`previsualizacion_plantilla.blade.php`), **Exportación PDF directa** (`GET /institucional/plantillas/{codigo}/pdf`), y **Descarga / Envío de PDF adjunto al estudiante** (`reconocimiento_carta_pdf.blade.php` + `PsicometricoEstudianteController`).

---

## 2. Reglas de Cumplimiento Verificadas
- Cero `AUTO_INCREMENT`, cero `ENUM`, cero `JSON` estructural, 100% español.
- SP-Only estricto (`AccesoDatosSpOnlyTest` = 0 deuda).
- Regla #15: Cero exposición de nombres de tablas/vistas/SPs (`historial_directores_itnn`, `vw_*`, `sp_*`) en UI.
- Regla #16: Modales estándar oficial + `<x-buscador-domicilio-sepomex>` + domicilio homogeneizado (`Calle`, `Número`, `Número interior (opcional)`).
- CSP estricta sin código inline inseguro ni `.innerHTML` con datos de usuario.
