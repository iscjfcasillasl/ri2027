# Plan de Acción - PLA-026: Gestión Integral de Planteles EMS (Directores y Periodos Históricos), Periodos de Convocatoria, Identidad Institucional ITNN y Plantillas de Reconocimientos Foliados con Firma Digital y QR

## 1. Contexto
En la plataforma oficial **Reto Iguana ITNN**, la gestión de instituciones de Educación Media Superior (EMS) requiere un alcance completo que abarque a la totalidad de los planteles adscritos (más de 13,000 centros educativos), permitiendo la administración de sus autoridades escolares (directores) con registro histórico de periodos de nombramiento ("quién es o fue director del plantel X en tal periodo"), con capacidad de dar de alta al director en caso de no existir previamente en el sistema. Asimismo, se requiere habilitar la gestión de periodos para las convocatorias, la configuración de la sede anfitriona ITNN (datos oficiales, logos, domicilio, teléfonos e identidad corporativa), y el sistema formal de plantillas de reconocimientos y diplomas con encabezado, fondo, pie de página, expedición foliada a alumnos, docentes y escuelas, firma digital de autoridades y código QR con verificación pública.

---

## 2. Objetivo
Diseñar e implementar la arquitectura integral de datos y módulos administrativos en Laravel 13, Filament y MySQL 8 para:
1. Listar y configurar a **todos los planteles de Educación Media Superior**, vinculando su historial de directores por periodos y permitiendo el alta inmediata de autoridades faltantes.
2. Gestionar la creación de los **periodos oficiales de las convocatorias**.
3. Administrar la **identidad y configuración institucional del ITNN**.
4. Modelar y operar las **plantillas de diplomas y reconocimientos**, expidiendo documentos foliados con firma digital criptográfica (SHA-256) y validación mediante código QR.

---

## 3. Metas Específicas
* **Módulo EMS y Directores**:
  - `PlantelMedioSuperiorResource`: listar todos los planteles EMS (búsqueda por CCT, nombre, subsistema, municipio).
  - Gestión de activos visuales (`ruta_logotipo`, `ruta_fachada`) y contacto en `planteles_configuracion`.
  - RelationManager `DirectoresPeriodosRelationManager`: consulta cronológica de quién es o fue director en cada periodo (`fecha_inicio`, `fecha_fin`, `codigo_estado`, `oficio_designacion`).
  - Acción de registro directo para directores nuevos (creación atómica en `personas`, `directores` e `historial_directores_plantel`).
* **Periodos de Convocatoria**:
  - Gestión explícita de periodos y fases de convocatoria (`fases_convocatoria` / `convocatoria_cronograma`) con validaciones cronológicas.
* **Identidad Institucional ITNN**:
  - Recurso administrativo `IdentidadInstitucionalResource` para gestionar metadatos oficiales del ITNN (`identidad_institucional` con `codigo_institucion = 'ITNN'`).
* **Plantillas de Reconocimientos y Diplomas con QR**:
  - Catálogo `cat_tipos_documento_expedido` (`DIPLOMA_GANADOR`, `CONSTANCIA_PARTICIPANTE`, `CONSTANCIA_ASESOR`, `RECONOCIMIENTO_PLANTEL`).
  - Tabla `plantillas_reconocimientos`: encabezado, fondo, pie de página, tipografía, colores, textos institucionales, firmas digitales de autoridades y QR.
  - Tabla `documentos_expedidos`: folio único, destinatario (alumno/docente/escuela), distinción, sello digital SHA-256, cadena original, QR.
  - Stored Procedure `sp_expedir_documento_foliado`.
  - Vistas `vw_plantillas_reconocimientos_detalle` y `vw_documentos_expedidos_detalle`.
  - Recurso Filament `PlantillaReconocimientoResource` y `DocumentoExpedidoResource`.
  - Ruta pública de verificación `/verificar-documento/{folio}`.

---

## 4. Reglas Técnicas Absolutas
* Cero claves autoincrementales: PKs naturales (`clave_plantel`, `curp`, `codigo_plantilla`, `folio_documento`, `codigo_institucion`).
* Cero ENUMs: estados y tipos normalizados en catálogos.
* Cero JSON relacional como fuente de verdad.
* Preservación estricta de históricos (nunca sobrescribir ni eliminar directores pasados).
* Nombres 100% en español.
* Suite de pruebas automatizadas al 100%.

---

## 5. Fases de Ejecución
- **Fase 1**: Migración DDL en MySQL 8 (plantillas reconocimientos, documentos expedidos, SPs, vistas y ajustes a directores).
- **Fase 2**: Modelos Eloquent (`PlantillaReconocimiento`, `DocumentoExpedido`, `CatTipoDocumentoExpedido`, mejoras en `PlantelMedioSuperior`, `Director`, `HistorialDirectorPlantel`).
- **Fase 3**: Recurso Filament para Planteles EMS con RelationManager de Directores y creación modal/inline.
- **Fase 4**: Recurso Filament para Identidad Institucional ITNN y Periodos de Convocatoria.
- **Fase 5**: Recurso Filament para Plantillas de Reconocimientos, Expedición Foliada y Validación Pública con QR.
- **Fase 6**: Pruebas automatizadas de regresión y validación en navegador.
