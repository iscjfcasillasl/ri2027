# FASE 0 — Matriz de Conciliación Integral: `docs/Instrec/` Bloques A y B vs. `reto_iguanas_v2` y PLA-155

| Control Documental | Detalle |
| :--- | :--- |
| **Compuerta** | **Gate 0 — Auditoría Obligatoria Solo Lectura (`docs/Instrec/` Bloques A y B)** |
| **Fecha de Auditoría** | 2026-12-04 |
| **Responsable** | Agente Auditor Fase 0 (`instrec-fase0-ab`) |
| **Base de Datos Auditada** | `reto_iguanas_v2` (**MariaDB 10.4.32**, `InnoDB`, `utf8mb4_unicode_ci`, compatible MySQL 8) |
| **Codebase Auditado** | `c:\xampp\htdocs\retoiguana\api` (Laravel 13.40.0 · PHP 8.3.36 · Filament 5.11.2 · Livewire 4.4.8 · Vite 8.3.7) |
| **Volcado Estructural Fase 0** | `api/storage/logs/fase0_instrec_schema.sql` (`3,218,860` bytes, `--no-data --routines --triggers`, 0 datos sensibles) |
| **Fuentes Auditadas** | Bloque A (`A01`–`A04`) vs. `PLA-155` (`2026_12_03_000155`, `Domains/Reconocimientos`, `estudio_visual_v34`) · Bloque B (`B01`–`B07`) vs. `reto_iguanas_v2` |
| **Estado Gate 0** | **APROBADO CON ADAPTACIONES OBLIGATORIAS** (Collation `utf8mb4_unicode_ci`, PKs/FKs reales, SP-Only Baseline `0`, 0 ENUM, 0 AUTO_INCREMENT y separación estricta A vs. B) |

---

## 1. Hallazgos Críticos de Gobernanza y Compatibilidad (`reto_iguanas_v2`)

1. **Incompatibilidad de Collation MySQL 8 vs. MariaDB 10.4.32:**
   - `A02` y `B05` declaran `COLLATE=utf8mb4_0900_ai_ci`, el cual **falla en MariaDB 10.4.32** (`Unknown collation`).
   - **Adaptación obligatoria:** Todas las tablas nuevas deben crearse con `ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci` para empatar con las tablas existentes de `reto_iguanas_v2` y evitar `errno 150` en FKs.
2. **Guardia SP-Only con Baseline `0` (`AccesoDatosSpOnlyTest`):**
   - Toda lectura en `api/app/` debe ejecutarse exclusivamente sobre vistas `vw_*` (`DB::table('vw_...')`) y toda mutación mediante `CALL sp_*` (`DB::selectOne('CALL sp_...')` / `DB::statement('CALL sp_...')`). Prohibidas las mutaciones Eloquent directas o `DB::table('<tabla_base>')`.
3. **PKs / FKs Reales Verificadas en `reto_iguanas_v2`:**
   - `personas.curp`: `CHAR(18)` (`utf8mb4_unicode_ci`)
   - `convocatorias.codigo_convocatoria`: `VARCHAR(20)` (en `A02`/`B05` venía `convocatoria_id CHAR(26)` — **debe cambiarse a `codigo_convocatoria VARCHAR(20)`**)
   - `planteles_medio_superior.clave_plantel`: `VARCHAR(30)` (en `A02`/`B05` venía `VARCHAR(16)`/`VARCHAR(32)` — **usar `VARCHAR(30)`**)
   - `cat_subsistemas.codigo_subsistema`: `VARCHAR(50)` (en `B05` `pub_audiencia_objetivos.clave_objetivo` era `VARCHAR(32)` — **debe ampliarse a `VARCHAR(50)`** para no truncar subsistemas)
   - `cat_roles.codigo_rol`: `VARCHAR(20)` (los códigos de departamento emisor reales en `reto_iguanas_v2` provienen de `cat_roles`: `DIR_ITNN`, `SUB_ACAD`, `SUB_ADM`, `SUB_PLAN`, `DPTO_ACAD`, `DPTO_VINC`, `DPTO_PLAN`, `DPTO_DEP`, `DPTO_ESC`, `DPTO_FIN`, `DPTO_ING`, `DPTO_MAT`, `DPTO_PPP`, `DPTO_RH`)
   - `cat_permisos.codigo_permiso`: `VARCHAR(60)`
   - `perfil_institucional_itnn.clave_plantel`: `CHAR(10)` (`18DIT0005W`)
4. **Regla #6 — Separación Estricta de Módulos (Bloque A vs. Bloque B):**
   - **Bloque A (Motor de Documentos Oficiales y Reconocimientos v3.4):** Tablas `doc_*`, `cat_*` documentales, `documentos_expedidos`, DRM AES-256, Libro Maestro (25 reg/hoja), verificación QR. Operado solo por autoridades ITNN.
   - **Bloque B (Editor de Publicaciones, Combos y Mensajería Privada):** Tablas `pub_*`, `cat_*` de publicaciones y `notification_outbox`. **Cero** emisión de oficios, constancias, diplomas o reconocimientos; **cero** acceso a tablas `doc_*`.
5. **Coexistencia con `noticias_comunicados` y Protección de Zonas Inmutables:**
   - `reto_iguanas_v2` ya contiene `noticias_comunicados` (`4` registros activos) + `noticias_comentarios` + `noticias_reacciones` + `vw_noticias_comunicados_vigentes`, consumidos por `NoticiaEditorial.php` (`/noticias/{codigo}`) y `NoticiasInstitucionalesController.php`.
   - **Decisión Fase 0:** NO eliminar ni romper `noticias_comunicados`. El nuevo Módulo de Publicaciones (`pub_*`) opera en paralelo encapsulado bajo `/dashboard/publicaciones` (`content-main`), expone sus propias vistas `vw_publicaciones_landing_home` y `vw_carrusel_departamentos_landing`, y respeta intactos `/login` (`login-home`) y la estructura protegida de `/`.
6. **Binarios y Paquetes del Entorno Local (Windows XAMPP PHP 8.3.36):**
   - Disponibles: `gd`, `fileinfo`, `mbstring`, `openssl`, `zip`, `ezyang/htmlpurifier`, `barryvdh/laravel-dompdf`, `Chrome`/`Edge`.
   - Ausentes localmente (requieren fallback seguro en dev y obligatorios en producción VPS): `imagick` (fallback `GD` para WebP/PNG/JPG), `enshrined/svg-sanitize` (fallback sanitizador DOMDocument estricto allowlist), `phpoffice/phpword` (para importación `.docx` si se aprueba brecha A-02), `qpdf` y `gs` (ya resueltos con fallback seguro en `DrmPasswordService` de PLA-155).

---

## 2. Bloque A — Contraste `A01`–`A04` vs. Implementación Real PLA-155

### 2.1 Cobertura Ya Implementada en PLA-155 (NO Romper ni Duplicar)

PLA-155 (`2026_12_03_000155_generador_reconocimientos_v34_esquema_sps_vistas.php`, `api/app/Domains/Reconocimientos/*`, `ReconocimientosStudioController`, `estudio_visual_v34.blade.php`) **ya cubre ~85% del Bloque A** con mayor normalización 5FN que `A02`:

| Componente Bloque A (`A01`–`A03`) | Estado en PLA-155 (`reto_iguanas_v2`) | Equivalente Real Implementado |
| :--- | :--- | :--- |
| Catálogos (`cat_tipos_documento`, `cat_tamanos_hoja`, `cat_estados_documento`) | **CUBIERTO (superior)** | `cat_tipos_documento_expedido` (extendido con `prefijo_folio`, `requiere_aprobacion_sub_acad`), `cat_tamanios_papel`, `cat_mascaras_folio`, `cat_estados_plantilla_doc`, `cat_estados_emision_doc`, `cat_estados_lote_doc`, `cat_estados_hoja_doc`, `cat_origenes_plantilla`, `cat_categorias_campos_dinamicos`, `cat_campos_dinamicos`. |
| Firmantes (`doc_autoridades_firmantes`, `doc_plantilla_firmantes`) | **CUBIERTO** | `cat_autoridades_firmantes` (con FK `curp_persona` a `personas`), `doc_plantilla_firmantes` (slots 1–4) + `vw_cat_autoridades_firmantes` + `sp_doc_guardar_autoridad_firmante`. |
| Plantillas y Versiones (`doc_plantillas`, `doc_plantilla_versiones`) | **CUBIERTO** | `doc_plantillas` (PK ULID + `id_plantilla` + `drm_*` + `codigo_convocatoria VARCHAR(20)`), `doc_plantillas_versiones`, `doc_convocatoria_plantillas` (congelada). |
| Libro Maestro 25 reg/hoja (`doc_libro_maestro_control` + `sp_emitir_documento_oficial`) | **CUBIERTO** | `doc_libro_maestro_hojas` (`capacidad_maxima = 25`) + `doc_emisiones_reconocimientos` + `doc_lotes_emision` + `sp_doc_emitir_reconocimiento` (`FOR UPDATE`) + `LedgerBookService`. |
| Rectificación sin pérdida histórica | **CUBIERTO EN BD/SERVICIO** | `doc_actas_rectificacion` + `sp_doc_registrar_rectificacion` + `LedgerBookService::registrarRectificacion()` (falta exponer endpoint HTTP). |
| Bitácora de Accesos (`document_access_logs`) | **CUBIERTO** | `doc_bitacora_accesos` + `vw_doc_bitacora_accesos` + `sp_doc_registrar_acceso_documento`. |
| Vista Pública QR (`vw_verificacion_publica_documentos`) | **CUBIERTO** | `vw_verificacion_publica_documentos` + `GET /verificar-documento/{folio?}` + `GET /api/public/verificar-documento/{codigo}` (`QrVerificationController`, 0 exposición de CURP/DRM). |
| Pipeline Render 300 DPI + GS + QPDF AES-256 + HTML Offline | **CUBIERTO** | `DocumentRenderService` + `DrmPasswordService` (`Symfony\Component\Process\Process` en arreglos, fallback DomPDF). |
| Estudio Visual WYSIWYG + 17 Fuentes + Tablas Grid + Permisos | **CUBIERTO** | `estudio_visual_v34.blade.php` + `public/js/modulos/estudio-visual-v34.js` + permisos `reconocimientos.*` en `cat_permisos`. |

### 2.2 Brechas Reales de Bloque A que Valen la Pena Completar (Aditivas, Cero Ruptura de PLA-155)

Se descartan duplicaciones de tablas ya resueltas en PLA-155. Las **6 brechas reales** son puramente aditivas:

| ID | Brecha Detectada (A01/A02/A03 vs. PLA-155) | Impacto | Solución Aditiva Segura (Sin Romper PLA-155) | Prioridad |
| :--- | :--- | :--- | :--- | :--- |
| **A-01** | **Catálogos parciales de Tipos, Papel y Máscaras:** `cat_tamanios_papel` carece de `HALF_LETTER` (139.7×215.9 mm para Pases) y `LEGAL` (215.9×355.6 mm); `cat_mascaras_folio` carece de `FULL_HEX` (16 hex) y `BASE36` (8–10 chars); `cat_tipos_documento_expedido` carece de `requiere_libro TINYINT(1)` y `regimen_foliacion VARCHAR(32)` así como tipos `CARTA_ACEPTACION`, `PREMIO_PLANTEL`, `PREMIO_SUBSISTEMA`, `PREMIO_GENERAL`. | Medio | `ALTER TABLE` aditivo en `cat_tipos_documento_expedido` (`requiere_libro DEFAULT 1`, `regimen_foliacion DEFAULT 'LIBRO_MAESTRO_HEX'`) + `INSERT IGNORE` en `cat_tamanios_papel`, `cat_mascaras_folio` y `cat_tipos_documento_expedido` + añadir `HALF_LETTER`/`LEGAL` en `DocumentRenderService::resolverDimensiones()` y `FULL_HEX`/`BASE36` en `LedgerBookService::construirFolios()`. | **Alta** |
| **A-02** | **Endpoint HTTP de Rectificación Oficial:** `sp_doc_registrar_rectificacion` y `LedgerBookService::registrarRectificacion()` ya existen, pero `ReconocimientosStudioController` no expone la ruta `POST /api/reconocimientos/v34/emisiones/{emisionId}/rectificar`. | Alto | Agregar acción `rectificarEmision()` en `ReconocimientosStudioController` protegida por permiso `reconocimientos.rectificar` (`SUPER_ADMIN`, `DIR_ITNN`, `SUB_ACAD`) que invoque `LedgerBookService::registrarRectificacion()` y registre acceso en `doc_bitacora_accesos`. | **Alta** |
| **A-03** | **Gestión API de Firmantes de Plantilla (Slots 1–4):** `doc_plantilla_firmantes` y `cat_autoridades_firmantes` existen en BD con vistas y `sp_doc_guardar_autoridad_firmante`, pero falta `sp_doc_guardar_plantilla_firmantes` y endpoints `GET /autoridades-firmantes` + `PUT /plantillas/{id}/firmantes` en `ReconocimientosStudioController`. | Medio | Crear SP `sp_doc_guardar_plantilla_firmante` (upsert slot 1–4) y exponer endpoints de lectura/asignación para el selector de 1–4 autoridades del Estudio Visual. | **Media** |
| **A-04** | **Integración con `notification_outbox` al Emitir Lote:** `RecognitionDeliveryService::emitirLote()` emite y guarda PDFs, pero aún no inserta el evento `DOCUMENTO_OFICIAL` en `notification_outbox` (sin CURP ni claves DRM, solo URL firmada o aviso de disponibilidad). | Medio | Al crear `notification_outbox` en Bloque B, conectar opcionalmente `CALL sp_outbox_encolar(...)` desde `RecognitionDeliveryService` tras emisión exitosa. | **Media** |
| **A-05** | **Importación de Geometría Word (`.docx` -> JSON v3.4):** `A01` especifica `DocxGeometryParser` (conversión `w:pgSz`/`w:pgMar` twips->mm: `1 mm = 56.6929 twips`). No existe aún en `Domains/Reconocimientos/Services/` ni `phpoffice/phpword` en `composer.json`. | Bajo-Medio | Implementar `DocxGeometryParserService` ligero usando `ZipArchive` + `SimpleXML` nativo de PHP (extensión `zip` ya activa, cero dependencia obligatoria de `PhpWord`), extrayendo `w:pgSz`, `w:pgMar`, párrafos y orientación a esquema v3.4 con validación MIME real y rechazo de `.docm`/macros. | **Opcional / Fase 2** |
| **A-06** | **Alias de Ruta Pública `/validar-folio/{codigo}`:** `A01`/`A03` referencian `/validar-folio/{codigo}` mientras PLA-155 consolidó `/verificar-documento/{folio?}`. | Bajo | Agregar ruta `GET /validar-folio/{folio}` que delegue/redirija 301 a `route('verificar.documento', ['folio' => $folio])` sin tocar `/verificar/{token}`. | **Baja** |

---

## 3. Bloque B — Conciliación de Esquema SQL (`B05` + `B06` + `B01`–`B04`) vs. `reto_iguanas_v2`

### 3.1 Matriz de Tablas Conciliadas (Cero `ENUM`, Cero `AUTO_INCREMENT`, `utf8mb4_unicode_ci`)

#### A. Catálogos Normalizados (100% sin `ENUM`, PK Natural)

| Tabla Catálogo | PK Exacta | Columnas Clave | Semillas Obligatorias | Justificación Conciliación |
| :--- | :--- | :--- | :--- | :--- |
| `cat_tipos_publicacion` | `codigo VARCHAR(32)` | `nombre VARCHAR(100)`, `es_privado_def TINYINT(1)`, `activo TINYINT(1)` | `AVISO_CONVOCATORIA`, `COMUNICADO_ACADEMICO`, `NOTICIA_EVENTO`, `MENSAJE_PRIVADO` | Directo de B05. |
| `cat_estados_publicacion` | `codigo VARCHAR(24)` | `descripcion VARCHAR(120)`, `activo TINYINT(1)` | `BORRADOR`, `EN_REVISION`, `PUBLICADA`, `CANCELADA` | Directo de B05. |
| `cat_audiencias_publicacion` | `codigo VARCHAR(32)` | `nombre VARCHAR(100)`, `permite_landing_home TINYINT(1)`, `activo TINYINT(1)` | `TODOS_PUBLICO` (1), `SOLO_ALUMNOS` (0), `SOLO_DOCENTES` (0), `PLANTEL_ESPECIFICO` (0), `SUBSISTEMA_ESPECIFICO` (0), `PRIVADO_CORREO` (0) | Directo de B05/B03. |
| `cat_estilos_miniatura_combo` | `codigo VARCHAR(24)` | `nombre VARCHAR(80)`, `activo TINYINT(1)` | `FONDO_CLARO`, `BLUR_TRANSLUCIDO`, `SOLO_CORREO` | Normaliza `estilo_miniatura` (reemplaza `CHECK` suelto de B05 y soporta `SOLO_CORREO` de B07). |
| `cat_tipos_objetivo_audiencia` | `codigo VARCHAR(24)` | `nombre VARCHAR(80)`, `activo TINYINT(1)` | `PLANTEL`, `SUBSISTEMA`, `USUARIO_CURP` | Normaliza `pub_audiencia_objetivos.tipo_objetivo` sin ENUM. |
| `cat_acciones_auditoria_pub` | `codigo VARCHAR(32)` | `descripcion VARCHAR(120)` | `CREAR`, `EDITAR`, `ENVIAR_REVISION`, `APROBAR`, `CANCELAR` | Normaliza `pub_auditoria_eventos.accion`. |
| `cat_tipos_evento_outbox` | `codigo VARCHAR(48)` | `descripcion VARCHAR(140)`, `activo TINYINT(1)` | `PUBLICACION_PRIVADA`, `COMUNICADO_SEGMENTADO`, `DOCUMENTO_OFICIAL` | Normaliza `notification_outbox.evento_tipo` compartido A/B. |
| `cat_estados_outbox` | `codigo VARCHAR(20)` | `descripcion VARCHAR(100)` | `PENDIENTE`, `PROCESANDO`, `ENVIADO`, `FALLIDO` | Normaliza `notification_outbox.estado_envio`. |

#### B. Tablas Operativas Conciliadas (PK ULID `CHAR(26)` + FKs Reales de `reto_iguanas_v2`)

| Tabla Operativa | PK | Columnas Conciliadas con `reto_iguanas_v2` | FKs y Constraints `CHECK` Inviolables |
| :--- | :--- | :--- | :--- |
| `pub_plantillas_combo` | `id CHAR(26)` | `codigo_combo VARCHAR(32) UNIQUE`, `tipo_publicacion_cod VARCHAR(32)`, `nombre VARCHAR(140)`, `estilo_miniatura_cod VARCHAR(24)`, `color_acento_hex CHAR(7)`, `encabezado_bloqueado TINYINT(1) DEFAULT 1`, `pie_bloqueado TINYINT(1) DEFAULT 1`, `config_combo_json LONGTEXT` (`CHECK (JSON_VALID(config_combo_json))`), `activo TINYINT(1)` | FK `tipo_publicacion_cod` -> `cat_tipos_publicacion(codigo)`; FK `estilo_miniatura_cod` -> `cat_estilos_miniatura_combo(codigo)` (`ON UPDATE CASCADE ON DELETE RESTRICT`). |
| `pub_publicaciones` | `id CHAR(26)` | `codigo_convocatoria VARCHAR(20) NULL` *(conciliado vs `CHAR(26)` de B05)*, `tipo_publicacion_cod VARCHAR(32)`, `combo_id CHAR(26)`, `audiencia_cod VARCHAR(32)`, `estado_cod VARCHAR(24) DEFAULT 'BORRADOR'`, `mostrar_en_landing_home TINYINT(1) DEFAULT 0`, `enviar_correo_privado TINYINT(1) DEFAULT 0`, `departamento_emisor_cod VARCHAR(20)` *(conciliado con `cat_roles.codigo_rol`)*, `titulo VARCHAR(220)`, `subtitulo VARCHAR(260) NULL`, `resumen_corto VARCHAR(400) NULL`, `content_schema_json LONGTEXT` (`CHECK (JSON_VALID(content_schema_json))`), `creado_por_curp CHAR(18)`, `aprobado_por_curp CHAR(18) NULL`, `publicado_at TIMESTAMP NULL`, `vigente_hasta_at TIMESTAMP NULL`, `cancelado_por_curp CHAR(18) NULL`, `cancelado_at TIMESTAMP NULL`, `motivo_cancelacion VARCHAR(255) NULL`, `created_at`, `updated_at`, `deleted_at` | FKs a `convocatorias(codigo_convocatoria)`, `cat_tipos_publicacion(codigo)`, `pub_plantillas_combo(id)`, `cat_audiencias_publicacion(codigo)`, `cat_estados_publicacion(codigo)`, `cat_roles(codigo_rol)` (depto emisor), `personas(curp)` (`creado_por_curp`, `aprobado_por_curp`, `cancelado_por_curp`). **CHECKs Inviolables:** `chk_no_fuga_landing CHECK (mostrar_en_landing_home = 0 OR audiencia_cod = 'TODOS_PUBLICO')` y `chk_privado_correo CHECK (audiencia_cod <> 'PRIVADO_CORREO' OR (mostrar_en_landing_home = 0 AND enviar_correo_privado = 1))`. |
| `pub_audiencia_objetivos` | `id CHAR(26)` | `publicacion_id CHAR(26)`, `tipo_objetivo_cod VARCHAR(24)`, `clave_objetivo VARCHAR(50)` *(ampliado de `32` a `50` para soportar `cat_subsistemas.codigo_subsistema VARCHAR(50)`, `planteles_medio_superior.clave_plantel VARCHAR(30)` y `personas.curp CHAR(18)`)* | `UNIQUE (publicacion_id, tipo_objetivo_cod, clave_objetivo)`; FK `publicacion_id` -> `pub_publicaciones(id)` (`ON DELETE CASCADE`); FK `tipo_objetivo_cod` -> `cat_tipos_objetivo_audiencia(codigo)`. |
| `pub_media_assets` | `id CHAR(26)` | `publicacion_id CHAR(26) NULL`, `mime_original VARCHAR(64)`, `sha256_original CHAR(64)`, `path_web_webp VARCHAR(255)`, `path_thumb_webp VARCHAR(255)`, `path_email_print VARCHAR(255)`, `alt_text VARCHAR(220)`, `ancho_px INT UNSIGNED`, `alto_px INT UNSIGNED`, `peso_bytes INT UNSIGNED`, `subido_por_curp CHAR(18)`, `created_at` | FK `publicacion_id` -> `pub_publicaciones(id)` (`ON DELETE SET NULL`); FK `subido_por_curp` -> `personas(curp)`. |
| `notification_outbox` | `id CHAR(26)` | `evento_tipo_cod VARCHAR(48)`, `referencia_id CHAR(26)`, `destinatario_email VARCHAR(180)`, `asunto VARCHAR(220)`, `payload_json LONGTEXT` (`CHECK (JSON_VALID(payload_json))`), `estado_envio_cod VARCHAR(20) DEFAULT 'PENDIENTE'`, `intentos TINYINT UNSIGNED DEFAULT 0`, `ultimo_error VARCHAR(255) NULL`, `created_at`, `procesado_at TIMESTAMP NULL` | FK `evento_tipo_cod` -> `cat_tipos_evento_outbox(codigo)`; FK `estado_envio_cod` -> `cat_estados_outbox(codigo)`; `INDEX idx_outbox_pend (estado_envio_cod, created_at)`. |
| `pub_auditoria_eventos` | `id CHAR(26)` | `publicacion_id CHAR(26)`, `accion_cod VARCHAR(32)`, `actor_curp CHAR(18)`, `detalle VARCHAR(255) NULL`, `registrado_at TIMESTAMP` | FK `publicacion_id` -> `pub_publicaciones(id)`; FK `accion_cod` -> `cat_acciones_auditoria_pub(codigo)`; FK `actor_curp` -> `personas(curp)`. |

> **Nota JSON vs. 5FN:** `pub_publicaciones.content_schema_json` y `pub_plantillas_combo.config_combo_json` contienen únicamente bloques editoriales (contrato `B06` v1.1) y diseño visual del combo; toda segmentación, estado, tipo, audiencia, objetivos, autoría y auditoría vive 100% normalizada en tablas relacionales con FKs explícitas.

---

### 3.2 Matriz de Vistas SQL (`vw_*` — Lectura CQRS SP-Only Baseline `0`)

| Vista SQL | Tablas Fuente | Propósito / Consumidor | Reglas de Seguridad |
| :--- | :--- | :--- | :--- |
| `vw_cat_tipos_publicacion` | `cat_tipos_publicacion` | Selector de tipo en Editor Cero Diseño | Solo `activo = 1` en UI. |
| `vw_cat_estados_publicacion` | `cat_estados_publicacion` | Filtros y badges de flujo editorial | Solo lectura. |
| `vw_cat_audiencias_publicacion` | `cat_audiencias_publicacion` | Selector de audiencia con bandera `permite_landing_home` | Solo lectura. |
| `vw_pub_plantillas_combo` | `pub_plantillas_combo` + `cat_tipos_publicacion` + `cat_estilos_miniatura_combo` | `GET /api/v1/publications/combos` y vinculación automática | Expone configuración bloqueada del combo. |
| `vw_pub_publicaciones_gestion` | `pub_publicaciones` + catálogos + `pub_plantillas_combo` + `personas` | Listado y detalle de gestión en `/dashboard/publicaciones` | Filtrado por departamento/rol en Policy. |
| `vw_pub_audiencia_objetivos` | `pub_audiencia_objetivos` + `cat_tipos_objetivo_audiencia` | Consulta de objetivos (`PLANTEL`, `SUBSISTEMA`, `USUARIO_CURP`) | Usado por motor ABAC del feed interno y outbox. |
| `vw_pub_media_assets` | `pub_media_assets` | Consulta de variantes `web`/`thumb`/`email_print` | URLs firmadas si publicación no es `TODOS_PUBLICO`. |
| `vw_pub_auditoria_eventos` | `pub_auditoria_eventos` + `personas` | Historial inmutable de gobernanza editorial | Solo lectura. |
| `vw_publicaciones_landing_home` | `pub_publicaciones` + `cat_tipos_publicacion` + `pub_plantillas_combo` | Feed público y carrusel de Landing-Home (`/`) | **Filtro inviolable:** `estado_cod = 'PUBLICADA' AND mostrar_en_landing_home = 1 AND audiencia_cod = 'TODOS_PUBLICO' AND deleted_at IS NULL AND (vigente_hasta_at IS NULL OR vigente_hasta_at >= CURRENT_TIMESTAMP)`. |
| `vw_carrusel_departamentos_landing` | `vw_publicaciones_landing_home` | Agrupado por `departamento_emisor_cod` para carrusel | Hereda el blindaje anti-fuga de `vw_publicaciones_landing_home`. |
| `vw_pub_feed_interno_segmentado` | `pub_publicaciones` + `pub_plantillas_combo` + `cat_tipos_publicacion` | Feed en `/dashboard` para Alumnos, Docentes y Planteles | Filtrado en backend contra `audiencia_cod` + `vw_pub_audiencia_objetivos` según rol, `clave_plantel`, `codigo_subsistema` y `curp`. |
| `vw_notification_outbox` | `notification_outbox` + `cat_tipos_evento_outbox` + `cat_estados_outbox` | Worker de correo CID y monitor de envíos | Jamás expone claves DRM ni CURP en payload. |

---

### 3.3 Matriz de Procedimientos Almacenados (`sp_*` — Escritura CQRS SP-Only)

| Procedimiento Almacenado | Parámetros Principales | Comportamiento Transaccional |
| :--- | :--- | :--- |
| `sp_pub_guardar_combo` | `p_id`, `p_codigo_combo`, `p_tipo_cod`, `p_nombre`, `p_estilo_mini_cod`, `p_color_hex`, `p_config_json`, `p_activo` | Upsert de Plantilla en Combo (exclusivo `publications.combos.manage`). |
| `sp_pub_guardar_borrador` | `p_id`, `p_codigo_convocatoria`, `p_tipo_cod`, `p_combo_id`, `p_audiencia_cod`, `p_mostrar_landing`, `p_enviar_correo`, `p_depto_cod`, `p_titulo`, `p_subtitulo`, `p_resumen`, `p_content_json`, `p_actor_curp`, `p_vigente_hasta`, `p_audit_id` | Crea o actualiza borrador (bloqueado si `estado_cod = 'CANCELADA'`); valida coherencia audiencia/landing; registra `CREAR`/`EDITAR` en `pub_auditoria_eventos`. |
| `sp_pub_reemplazar_objetivos_audiencia` | `p_publicacion_id`, `p_objetivos_json` (o inserción por registro `sp_pub_limpiar_objetivos` + `sp_pub_agregar_objetivo`) | Limpia y registra objetivos (`PLANTEL`, `SUBSISTEMA`, `USUARIO_CURP`) en `pub_audiencia_objetivos` dentro de transacción. *(Nota MariaDB 10.4: usar par `sp_pub_limpiar_objetivos` + `sp_pub_agregar_objetivo` evita `JSON_TABLE`, que no existe en MariaDB 10.4).* |
| `sp_pub_registrar_media_asset` | `p_id`, `p_publicacion_id`, `p_mime`, `p_sha256`, `p_web`, `p_thumb`, `p_email`, `p_alt`, `p_ancho`, `p_alto`, `p_peso`, `p_actor_curp` | Inserta activo procesado con sus 3 variantes (`web`, `thumb`, `email_print`). |
| `sp_aprobar_y_publicar_comunicado` | `p_publicacion_id`, `p_aprobador_curp`, `p_permitir_landing TINYINT(1)`, `p_audit_id` | Transacción atómica: cambia `BORRADOR`/`EN_REVISION` -> `PUBLICADA`, fuerza `mostrar_en_landing_home = 0` si `p_permitir_landing = 0` o `audiencia_cod <> 'TODOS_PUBLICO'`, registra `APROBAR` en `pub_auditoria_eventos`. |
| `sp_cancelar_publicacion` | `p_publicacion_id`, `p_actor_curp`, `p_motivo`, `p_audit_id` | Transacción atómica: marca `estado_cod = 'CANCELADA'`, fuerza `mostrar_en_landing_home = 0`, registra `cancelado_por_curp`, `cancelado_at`, `motivo_cancelacion` y evento `CANCELAR` en `pub_auditoria_eventos`. |
| `sp_outbox_encolar` | `p_id`, `p_evento_tipo_cod`, `p_referencia_id`, `p_email`, `p_asunto`, `p_payload_json` | Inserta registro `PENDIENTE` en `notification_outbox` dentro de la misma transacción de aprobación o emisión. |
| `sp_outbox_actualizar_estado` | `p_id`, `p_estado_cod`, `p_ultimo_error` | Incrementa `intentos`, actualiza `estado_envio_cod` (`ENVIADO`/`FALLIDO`) y `procesado_at`. |

---

### 3.4 Matriz de Endpoints REST y Rutas Web (Bloque B + Brechas Bloque A)

| Método y Ruta | Middleware / Permiso | Operación / SP Invocado |
| :--- | :--- | :--- |
| **Bloque B — Web Dashboard (Encapsulado TailAdmin)** | | |
| `GET /dashboard/publicaciones` | `auth:web` + `publications.view` | Carga Editor Cero Diseño (6 vistas de B07 en CSP estricto + JS ES6 Vite, cero inline `onclick`) y feed segmentado según rol. |
| **Bloque B — API REST v1 (`/api/v1/publications`)** | | |
| `GET /api/v1/publications/combos` | `auth:web,api` + `publications.view` | Lee `vw_pub_plantillas_combo` + catálogos (`tipos`, `audiencias`, `estados`) + activos institucionales ITNN. |
| `GET /api/v1/publications` | `auth:web,api` + `publications.view` | Lee `vw_pub_publicaciones_gestion` (ITNN) o `vw_pub_feed_interno_segmentado` (EMS/ALUM con filtro ABAC estricto). |
| `POST /api/v1/publications` | `auth:web,api` + `publications.create` | Valida JSON `B06` v1.1 (`PublicationContentValidator`), llama `sp_pub_guardar_borrador` + `sp_pub_agregar_objetivo`. |
| `PUT /api/v1/publications/{ulid}` | `auth:web,api` + `publications.update` | Actualiza borrador/en revisión (rechaza `409` si `CANCELADA`); llama `sp_pub_guardar_borrador`. |
| `POST /api/v1/publications/{ulid}/approve` | `auth:web,api` + `publications.approve` (+ `publications.publish_landing` si `mostrar_en_landing_home=1`) | Llama `sp_aprobar_y_publicar_comunicado` y encola destinatarios vía `sp_outbox_encolar` (CID). |
| `POST /api/v1/publications/{ulid}/cancel` | `auth:web,api` + `publications.cancel` | Llama `sp_cancelar_publicacion` y purga caché de Landing-Home/feeds inmediatamente. |
| `POST /api/v1/publications/media/upload` | `auth:web,api` + `publications.media.upload` | Pipeline universal de imágenes (magic bytes `finfo`, máx. 10 MB, strip EXIF, sanitizado SVG, genera `web`/`thumb`/`email_print`) + `sp_pub_registrar_media_asset`. |
| `POST /api/v1/publications/combos` | `auth:web,api` + `publications.combos.manage` | Gestión de Combos Oficiales (`sp_pub_guardar_combo`). |
| **Bloque A — Brechas Aditivas (`/api/reconocimientos/v34`)** | | |
| `POST /api/reconocimientos/v34/emisiones/{emisionId}/rectificar` | `auth:web,api` + `reconocimientos.rectificar` | Invoca `LedgerBookService::registrarRectificacion()` (`sp_doc_registrar_rectificacion`). |
| `GET /api/reconocimientos/v34/autoridades-firmantes` | `auth:web,api` + `reconocimientos.disenar` | Lee `vw_cat_autoridades_firmantes`. |
| `PUT /api/reconocimientos/v34/plantillas/{id}/firmantes` | `auth:web,api` + `reconocimientos.disenar` | Asigna slots 1–4 (`sp_doc_guardar_plantilla_firmante`). |
| `GET /validar-folio/{folio}` | Público (`throttle:60,1`) | Alias 301 hacia `/verificar-documento/{folio}` (sin tocar `/verificar/{token}`). |

---

### 3.5 Matriz RBAC / ABAC (`publications.*` en `cat_permisos` y `rol_permisos`)

| Código Permiso (`cat_permisos`, módulo `PUBLICACIONES`) | `SUPER_ADMIN`, `ADM`, `DIR_ITNN`, `SUB_ACAD` | `SUB_ADM`, `SUB_PLAN`, `DPTO_ACAD`, `DPTO_VINC`, `DPTO_PLAN`, `DPTO_*` | `COMITE_CB` (Redactor / Operador) | `DIR_EMS`, `DIR_PLANT`, `COORD`, `COORD_EMS`, `DOC_EMS`, `DOC_ASESOR`, `DOC_EVAL`, `DOC_ORIENT`, `ALUM` |
| :--- | :---: | :---: | :---: | :---: |
| `publications.view` | Sí (Total) | Sí (Total/Depto.) | Sí (Propio/Lectura) | Sí (**Solo lectura segmentada** por rol/plantel/subsistema/CURP) |
| `publications.create` | Sí | Sí (Depto.) | Sí (Solo borrador) | **NO (403)** |
| `publications.update` | Sí | Sí (Depto.) | Sí (Solo borrador propio) | **NO (403)** |
| `publications.media.upload` | Sí | Sí (Depto.) | Sí (Borrador propio) | **NO (403)** |
| `publications.approve` | Sí | Sí (Depto. interno) | **NO (403)** | **NO (403)** |
| `publications.publish_landing` | Sí | Solo con delegación explícita | **NO (403)** | **NO (403)** |
| `publications.cancel` | Sí | Sí (Propios de su depto.) | **NO (403)** | **NO (403)** |
| `publications.combos.manage` | Sí (`SUPER_ADMIN`, `DIR_ITNN`) | **NO (403)** | **NO (403)** | **NO (403)** |

> **Regla de Oro ABAC y Separación de Módulos:** Ningún rol EMS (`DIR_EMS`, `DOC_EMS`, `ALUM`, etc.) puede mutar publicaciones (`403` garantizado en Policy + Middleware). Ningún endpoint de `/api/v1/publications/*` accede a tablas `doc_*` ni emite documentos oficiales.

---

## 4. Checklist de Aprobación Gate 0 (Bloques A y B)

- [x] Esquema real exportado con `mysqldump --no-data --routines --triggers reto_iguanas_v2` en `api/storage/logs/fase0_instrec_schema.sql` (`3,218,860` bytes).
- [x] Collation real verificada (`utf8mb4_unicode_ci` en MariaDB 10.4.32; bloqueado uso de `utf8mb4_0900_ai_ci` y `JSON_TABLE`).
- [x] PKs/FKs reales conciliadas: `personas.curp CHAR(18)`, `convocatorias.codigo_convocatoria VARCHAR(20)`, `planteles_medio_superior.clave_plantel VARCHAR(30)`, `cat_subsistemas.codigo_subsistema VARCHAR(50)`, `cat_roles.codigo_rol VARCHAR(20)`.
- [x] Bloque A contrastado contra PLA-155: 85% ya cubierto; identificadas exactamente **6 brechas reales aditivas (`A-01` a `A-06`)** sin romper PLA-155.
- [x] Bloque B conciliado con **0 ENUM**, **0 AUTO_INCREMENT**, **SP-Only Baseline `0`** (`12` vistas `vw_*`, `8` SPs `sp_*`), `CHECK` anti-fuga a Landing-Home (`chk_no_fuga_landing`, `chk_privado_correo`) y separación total del módulo de Reconocimientos.
- [x] Coexistencia validada con `noticias_comunicados` y protección intacta de `/` (`landing-home`) y `/login` (`login-home`).
- [x] Fallbacks seguros definidos para entorno local Windows (`GD` si falta `Imagick`, sanitizador DOMDocument allowlist si falta `enshrined/svg-sanitize`, `database`/`sync` queue local vs `Redis` en VPS).

**Dictamen Gate 0:** Compuerta superada. Se autoriza la ejecución de las fases de implementación aditiva de **Bloque A (brechas `A-01`–`A-04`/`A-06`)** y construcción completa de **Bloque B (Publicaciones, Combos y Mensajería CID)** bajo esta matriz.
