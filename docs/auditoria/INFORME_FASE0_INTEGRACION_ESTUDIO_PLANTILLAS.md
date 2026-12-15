# Informe de Auditoría Técnica — Fase 0: Integración del Estudio Unificado de Plantillas, DataGrids, Gráficos y Correos Institucionales (PLA-159)

**Fecha:** 2026-12-07  
**Proyecto:** Plataforma Reto Iguana ITNN (Olimpiada del Conocimiento)  
**Stack Verificado:** PHP 8.3.36 · Laravel 13.40.0 · Filament 5.11.2 · Livewire 4.4.8 · Vite 8.3.7 · Tailwind CSS 4.3.5 · MariaDB 10.4.32 (`reto_iguanas_v2`, `utf8mb4_unicode_ci`) · QPDF 12.4.2 · Ghostscript 10.08.0 · Chrome Headless 158 · HTMLPurifier 4.19.1  
**Alcance:** Exclusivo **Reto Iguana ITNN** (cero InnovaTec).  
**Referencia Normativa:** `docs/Plantillas oficiales/gemini-code-1796673102741.md`, `docs/Plantillas oficiales/README_MANIFIESTO_v3.4.md`, `docs/Plantillas oficiales/estudio_de_plantillas_reto_iguana_itnn (1).html`, `AGENTS.md`, `reglas-retoiguana.md`.

---

## 1. Inventario del Estado Real del Proyecto y Base de Datos (`reto_iguanas_v2`)

### 1.1 Tablas y Vistas Existentes del Motor Documental y Publicaciones
Todas las lecturas de aplicación operan en modo estricto **SP-Only / View-Only** (`AccesoDatosSpOnlyTest` deuda = 0):

| Dominio | Tablas Físicas | Vistas de Lectura (`vw_*`) | Estado Actual |
| :--- | :--- | :--- | :--- |
| **Motor Documental v3.4** | `doc_plantillas`, `doc_plantilla_firmantes`, `doc_plantillas_versiones`, `doc_convocatoria_plantillas`, `doc_lotes_emision`, `doc_libro_maestro_hojas`, `doc_emisiones_reconocimientos`, `doc_actas_rectificacion` | `vw_doc_plantillas`, `vw_doc_plantilla_firmantes`, `vw_doc_plantillas_versiones`, `vw_doc_convocatoria_plantillas`, `vw_doc_lotes_emision`, `vw_doc_libro_maestro_hojas`, `vw_doc_emisiones_reconocimientos`, `vw_doc_actas_rectificacion`, `vw_documentos_expedidos_detalle` | Operativo (7 plantillas oficiales con DRM AES-256) |
| **Catálogos Documentales** | `cat_tipos_documento_expedido` (12 tipos), `cat_campos_dinamicos`, `cat_autoridades_firmantes` | `vw_cat_tipos_documento_expedido`, `vw_cat_campos_dinamicos` | Operativo; faltan subtipos de Kárdex Integral y los 7 correos transaccionales |
| **Publicaciones y Mensajería** | `pub_plantillas_combo`, `pub_publicaciones`, `pub_audiencia_objetivos`, `pub_media_assets`, `notification_outbox` | `vw_pub_plantillas_combo`, `vw_pub_publicaciones_gestion`, `vw_pub_feed_interno_segmentado`, `vw_publicaciones_landing_home`, `vw_pub_media_assets` | Operativo; se preserva el flujo de redacción libre de diseño en `Publicaciones y Mensajería` |
| **Resultados, Ranking y Analítica** | `evaluaciones`, `resultados_evaluacion`, `ranking_snapshots`, `perfiles_vocacionales` | `vw_resultados_alumnos_detalle`, `vw_resultados_evaluacion_consolidables`, `vw_resultados_oficiales_evento`, `vw_analitica_por_eje`, `vw_analitica_por_subsistema`, `vw_analitica_institucional_resumen`, `vw_ranking_global_vigente`, `vw_ranking_plantel_vigente` | Operativo y listo como fuentes de datos para DataGrids y Gráficos |
| **Orientación Vocacional y Misión Instinto** | `mision_instinto_*`, `perfil_estimacion` | `vw_perfil_macro_area_puntaje`, `vw_perfil_estimacion`, `vw_orientador_arquetipos`, `vw_mision_instinto_macro_areas`, `vw_mision_instinto_telemetria_resumen` | Operativo; sujeto a regla ética de no etiquetar como diagnóstico clínico |
| **Identidad Institucional** | `perfil_institucional_itnn`, `directores_plantel` | `vw_perfil_institucional_completo`, `vw_perfil_institucional_publico`, `vw_perfil_institucional_recursos`, `vw_planteles_participantes_convocatoria` | Operativo; provee logotipos, nombre oficial y director vigente |

### 1.2 Correos Transaccionales Existentes (`api/app/Mail/`)
Se auditaron los **7 Mailables reales** del repositorio y sus vistas Blade actuales:

| # | Clase Mailable | Vista Blade Actual (Respaldo) | Código de Plantilla Unificada (`PLA-159`) | Variables Dinámicas Clave |
| :--- | :--- | :--- | :--- | :--- |
| 1 | `ActivacionDirectorPlantelMailable` | `emails.activacion_director_plantel` | `CORREO_ACTIVACION_DIRECTOR` | `participante.nombre`, `plantel.nombre`, `correo.enlace_accion`, `correo.minutos_vigencia`, `correo.usuario_acceso` |
| 2 | `CredencialesAlumno` | `emails.credenciales` | `CORREO_CREDENCIALES` | `participante.nombre`, `correo.usuario_acceso`, `correo.clave_temporal`, `correo.enlace_accion` |
| 3 | `EnvioDocumentoOficialAlumnoMailable` | `emails.envio_documento_oficial_alumno` | `CORREO_DOCUMENTO_OFICIAL` | `participante.nombre`, `documento.titulo`, `registro.folio_principal`, `registro.codigo_corto_qr`, `correo.enlace_accion` |
| 4 | `NotificacionCodigoMfaMailable` | `emails.notificacion_codigo_mfa` | `CORREO_MFA` | `participante.nombre`, `correo.codigo_mfa`, `correo.minutos_vigencia` |
| 5 | `NotificacionPreRegistroMailable` | `emails.notificacion_pre_registro` | `CORREO_PRE_REGISTRO` | `participante.nombre`, `participante.curp`, `registro.folio_principal`, `plantel.nombre`, `correo.enlace_accion`, `correo.estado_registro` |
| 6 | `NotificacionRecuperacionMailable` | `emails.recuperacion_contrasena` | `CORREO_RECUPERACION` | `participante.nombre`, `correo.enlace_accion`, `correo.minutos_vigencia` |
| 7 | `NotificacionResultadosEvaluacionMailable` | `emails.notificacion_resultados_evaluacion` | `CORREO_RESULTADOS` | `participante.nombre`, `participante.curp`, `registro.folio_principal`, `resultados.tipo_evaluacion`, `resultados.resumen`, `correo.enlace_accion` |

---

## 2. Detección de Solapamientos y Decisiones Arquitectónicas (No Duplicar)

| Componente | Existente en Repositorio | Decisión | Justificación Técnica |
| :--- | :--- | :--- | :--- |
| **Motor de Plantillas y Versiones** | `doc_plantillas`, `doc_plantillas_versiones`, `doc_convocatoria_plantillas` | **COMPLEMENTAR** | Ya cumple 0 `AUTO_INCREMENT`, 0 `ENUM`, ULIDs y DRM AES-256. Se amplía `cat_tipos_documento_expedido` con Kárdex y los 7 tipos de correo, y se agrega el SP `sp_doc_activar_plantilla_por_tipo` para activación atómica por subtipo desde la Biblioteca. |
| **Estudio Visual Frontend (`seccion_plantillas_documentos.blade.php` + `estudio-visual-v34.js/css`)** | Estudio embebido con encabezado que desbordaba y 5 pestañas técnicas | **ABSORBER / REFACTORIZAR** | Se reemplaza el layout saturado por el flujo limpio de **2 vistas nativas dentro de `#mainContent`**: (1) Biblioteca con miniaturas vivas y conmutador de activación por subtipo, y (2) Estudio Visual a espacio completo (colapsando automáticamente el menú lateral del Dashboard), con barra superior iconográfica sin desbordamiento, directorio lateral colapsable (*Por Secciones / Capas*), cinta compacta de 4 pestañas (*Inicio, Insertar, Datos Automáticos, Diseño y Segmentación*) y barra contextual inteligente. |
| **Renderizador Documental (`DocumentRenderService.php`)** | Soporta `text_block`, `table_block`, `qr_block`, `signature_block`, `shape_block` | **COMPLEMENTAR** | Se extiende con soporte nativo para `data_grid` (conectado a fuentes reales `vw_*` con columnas configurables), `chart_block` (generación SVG vectorial en servidor para 5 tipos de gráfico: Barras H, Barras V, Radar, Dona, Progreso), `field` con autoajuste (`auto`/`wrap`/`ellipsis`), `image`, `logo`, `line`, `button` y orden de capas/marca de agua. |
| **Orígenes de Datos para Tablas y Gráficos** | No existía catálogo normalizado de fuentes/columnas para plantillas | **CREAR** | Se crean `cat_origenes_datos_plantilla`, `cat_origen_datos_columnas` y `cat_tipos_grafico_plantilla` (0 `AUTO_INCREMENT`, 0 `ENUM`) con vistas `vw_cat_*` y el servicio `PlantillaDatosOrigenService`. |
| **Correos Transaccionales (7 Mailables)** | 7 vistas Blade estáticas en `api/resources/views/emails/` | **ABSORBER CON RESPALDO** | Se crea `CorreoPlantillaInstitucionalService` que busca la plantilla activa en `vw_doc_plantillas`, hidrata sus campos y renderiza HTML seguro compatible con clientes de correo; si no existiera plantilla activa, mantiene respaldo automático a la vista Blade original (cero regresiones en MFA/Recuperación/Activación). |
| **Publicaciones y Mensajería (`Publicaciones y Mensajería`)** | `seccion_publicaciones_combo.blade.php`, `PublicacionComboService` | **PRESERVAR Y ENLAZAR** | Los usuarios publicadores siguen usando plantillas aprobadas sin diseñar; los diseños de plantillas de avisos y correos se administran en el Estudio Unificado. |

---

## 3. Integración de la Paleta Institucional Oficial (`api/resources/css/tokens.css`)

Los colores de la plataforma Reto Iguana ITNN se integran como fuente única de verdad tanto en la interfaz del Estudio (usando **exclusivamente variables CSS `var(--ri-*)`** en vistas Blade UI para cumplir `HomogeneizacionVisualConfiguracionTest` y `Pla153`) como en los lienzos y documentos exportados:

| Token Oficial (`tokens.css`) | Valor Hexadecimal | Rol en el Estudio y Plantillas |
| :--- | :--- | :--- |
| `--ri-primary` | `#11244D` | Azul Marino TecNM — Encabezados institucionales, barra superior del estudio, encabezados de DataGrid y barras principales de gráficos |
| `--ri-primary-light` | `#1B396A` | Azul Institucional TecNM — Títulos de documentos, marcos oficiales y series secundarias |
| `--ri-accent` | `#0F766E` | Verde Teal ITNN — Botones de acción principal, estado *Activa*, acentos de gráficas y badges de verificación |
| `--ri-gold` / `--ri-oro-500` | `#FACC15` / `#F5AE06` | Oro Institucional — Filetes decorativos, botones de llamado a la acción (CTA), destacados de mérito |
| `--ri-iguana` | `#458D1E` | Verde Iguana — Serie complementaria en gráficas RIASEC / resultados por eje |
| `--ri-danger` | `#9D2449` | Guinda Institucional — Alertas de desbordamiento, estados críticos y acciones destructivas |
| `--ri-surface` | `#FFFFFF` | Fondo de tarjetas de biblioteca y papel base |
| `--ri-canvas` | `#F8FAFC` | Fondo del espacio de trabajo y paneles laterales |

---

## 4. Catálogo de Orígenes de Datos Reales para DataGrids y Gráficos

| Código de Origen | Nombre Amigable (UI) | Vista Base Real (`vw_*`) | Tipo Permitido | Columnas Configurables (Mostrar / Ocultar / Reordenar / Renombrar) |
| :--- | :--- | :--- | :--- | :--- |
| `RESULTADOS_EJE` | Resultados por Eje Temático | `vw_analitica_por_eje` / `vw_resultados_alumnos_detalle` | Tabla + Gráfico | Eje Temático, Puntaje Obtenido, Aciertos, Porcentaje, Nivel de Desempeño |
| `HISTORIAL_PARTICIPACIONES` | Historial de Participaciones | `vw_alumnos_inscritos_resultados` | Tabla | Convocatoria, Eje Temático, Plantel, Calificación, Estatus |
| `PERFIL_RIASEC` | Perfil Vocacional (Áreas de Interés) | `vw_perfil_macro_area_puntaje` | Tabla + Gráfico | Área de Interés, Afinidad (%), Nivel, Descripción Breve |
| `CARRERAS_AFINES` | Carreras Afines ITNN | `vw_orientador_arquetipos` | Tabla | Carrera ITNN, Área de Conocimiento, Nivel de Afinidad, Modalidad |
| `INDICADORES_APTITUD` | Indicadores de Razonamiento | `vw_perfil_estimacion` | Tabla + Gráfico | Dimensión, Puntaje Estimado, Percentil, Nivel Orientativo |
| `RESUMEN_PLANTEL` | Desglose por Plantel EMS | `vw_planteles_participantes_convocatoria` | Tabla + Gráfico | Plantel EMS, Subsistema, Municipio, Participantes, Promedio |

> **Regla Ética:** Ninguna etiqueta de `PERFIL_RIASEC` o `INDICADORES_APTITUD` usará terminología de diagnóstico clínico ni mezclará estos indicadores con el ranking competitivo oficial.

---

## 5. Mapa de Impacto, Seguridad RBAC y Zonas Intocables

### 5.1 Matriz RBAC
- **Diseño, edición, carga de imágenes y activación de plantillas (`reconocimientos.disenar` / `plantillas.editar`):** Exclusivo para `SUPER_ADMIN`, `ADM`, `DIR_ITNN`, `SUB_ACAD`, `DPTO_ACAD`, `DPTO_VINC`.
- **Bloqueo 403 estricto:** `DIR_EMS`, `COORD_EMS`, `DOC_EVAL`, `ALUM` no pueden consultar endpoints de escritura, ni subir medios, ni activar plantillas.
- **Emisión y envío automático:** Usa únicamente la plantilla marcada como **Activa** para el tipo de documento o correo correspondiente.

### 5.2 Zonas Intocables Verificadas
- `/login` (`login-home`), `landing-home` visual, autenticación base y cuentas canónicas ITNN: **0 modificaciones**.
- Reglas de pruebas contractuales preservadas: `Pla155` (marcadores de acceso al Estudio y Portal QR), `Pla153` (estándar modal limpio, 0 hex prohibidos en `.blade.php`), `AccesoDatosSpOnlyTest` (0 queries directos a tablas físicas fuera de migraciones), `HomogeneizacionVisualConfiguracionTest` (8/8 en verde).
- Lenguaje 100% natural para el usuario final (Regla #15): cero siglas técnicas (`WYSIWYG`, `JSON`, `DOM`, `DRM`, `AES-256`, `Pre-Flight`, `ULID`, `vw_*`, `sp_*`) en etiquetas visibles.
