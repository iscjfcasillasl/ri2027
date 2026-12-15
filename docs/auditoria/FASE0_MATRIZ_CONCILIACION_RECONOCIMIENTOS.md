# FASE 0 — Matriz de Conciliación: Generador de Reconocimientos v3.4 vs BD Real `reto_iguanas_v2`

| Control Documental | Detalle |
| :--- | :--- |
| **Compuerta** | **Gate 0 — Auditoría Obligatoria Solo Lectura (v3.4)** |
| **Fecha de Auditoría** | 2026-12-03 |
| **Responsable** | Agente 0 (`fase0-auditor`) |
| **Base de Datos Auditada** | `reto_iguanas_v2` (MariaDB 10.4.32, `utf8mb4_unicode_ci`, compatible MySQL 8) |
| **Codebase Auditado** | `c:\xampp\htdocs\retoiguana\api` (Laravel 13.40.0 · PHP 8.3 · Filament 5.11 · Livewire 4.4.8 · Vite 8) |
| **Volcado Estructural Gate 0** | `api/storage/logs/fase0_reto_iguana_schema.sql` (`2,972,198` bytes, `--no-data --routines --triggers --events`) |
| **Estado Gate 0** | **APROBADO CON ADAPTACIONES OBLIGATORIAS** (SP-Only Baseline `0`, PKs naturales, ruta QR sin colisión y fallbacks locales Windows) |

---

## 1. Hallazgos Críticos de Gobernanza (Regla de Verdad Fase 0)

1. **Guardia SP-Only con Baseline `0` (`AccesoDatosSpOnlyTest`):**
   - `api/tests/Fixtures/acceso_datos_baseline.json` registra `{"total": 0, "archivos": {}}`.
   - `App\Support\AccesoDatosSpOnly::escanear()` rechaza **cualquier** llamada en `api/app/` que coincida con:
     - `DB::(table|select|selectOne|insert|update|delete|statement|unprepared)(` salvo `DB::table('vw_...')`, `DB::table('vista_...')` o `DB::select|selectOne|statement('CALL ...')`.
     - `::(create|updateOrCreate|firstOrCreate|insert|update|delete)(` en modelos Eloquent.
   - **Impacto Directo en v3.4:** Todas las tablas nuevas y existentes del módulo de Reconocimientos v3.4 **deben** exponer vistas `vw_*` para lectura y procedimientos almacenados `sp_*` para toda escritura/mutación. Los 4 adaptadores y servicios de dominio **no pueden** ejecutar escrituras Eloquent directas ni `DB::table('doc_*')` directo; todo pasa por `vw_*` y `CALL sp_*`.
2. **Estándar de Base de Datos Real (`reto_iguanas_v2`):**
   - **Cero `ENUM`** en toda la BD real (verificado en `INFORMATION_SCHEMA.COLUMNS`).
   - **Cero `AUTO_INCREMENT` en tablas de dominio** (solo existen en tablas internas de framework Laravel: `migrations`, `jobs`, `failed_jobs`).
   - Todas las tablas usan `InnoDB`, `utf8mb4`, `utf8mb4_unicode_ci`.
3. **Ecosistema Preexistente de Plantillas y Documentos (NO duplicar sin conciliar):**
   - Ya existen en `reto_iguanas_v2`:
     - `plantillas_reconocimientos` (`7` registros activos `CONV2027`) + `plantilla_bloques_diseno` (`10` registros) + `cat_bloques_plantilla` + `cat_alineaciones_diseno`.
     - `documentos_expedidos` (`136` registros emitidos con numeración de libro/hoja/registro y sello SHA-256) + `cat_tipos_documento_expedido` (`8` tipos) + `cat_categorias_documento` (`7` categorías).
     - `cat_firmante_autorizado` (`3` registros) + `usuario_firma_autografa`.
     - Vistas vigentes: `vw_plantillas_reconocimientos_catalogo`, `vw_plantillas_reconocimientos_detalle`, `vw_plantilla_bloques_diseno`, `vw_documentos_expedidos_detalle`, `vw_libro_maestro_documentos`, `vw_firmas_autografas_vigentes`.
     - SPs vigentes: `sp_guardar_plantilla_documento`, `sp_guardar_bloque_diseno_plantilla`, `sp_guardar_diseno_documento_plantilla`, `sp_expedir_documento_foliado`, `sp_registrar_documento_libro_maestro`, `sp_guardar_firma_autografa`.
4. **Colisión Crítica de Ruta Pública `/verificar/{codigo}`:**
   - En `api/routes/web.php:286` ya existe `Route::get('/verificar/{token}', [AdminController::class, 'verificarParticipante'])` para verificación de participantes.
   - En `api/routes/web.php:79` ya existe `Route::get('/verificar-documento/{folio}', VerificarDocumento::class)->name('verificar.documento')` para documentos oficiales.
   - **Decisión Obligatoria:** **NO** sobrescribir `/verificar/{token}`. Consolidar el portal público QR v3.4 en `GET /verificar-documento/{codigo?}` (compatible con folios existentes, hex y `codigo_corto_qr`) y exponer la API pública en `GET /api/public/verificar-documento/{codigo}` (con `throttle:60,1` y lectura exclusiva desde `vw_verificacion_publica_documentos`).
5. **Zonas Intocables Confirmadas:**
   - `landing-home` (`/`), `login-home` (`/login`, `LoginWebController`, `auth/login_plataforma.blade.php`, `auth-portal.js`, `theme-boot.js`), autenticación base y cuentas canónicas (`cuentas_acceso.es_canonico = 1`) permanecen **100% intactas**.
   - Cero módulos, tablas o código de InnovaTec.

---

## 2. Matriz Tabla por Tabla: Propuesta v3.4 vs BD Real `reto_iguanas_v2`

### 2.1 Entidades Externas Reales (Reutilizar / Adaptar — Cero Duplicación)

| Dominio | Tabla Real en `reto_iguanas_v2` | PK Exacta (Tipo y Longitud) | FKs / Columnas Clave | Decisión Fase 0 | Adaptador / Vista / SP |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **Identidad Personas** | `personas` | `curp CHAR(18)` | `nombre`, `primer_apellido`, `segundo_apellido`, `correo_electronico`, `codigo_genero CHAR(1)` | **REUTILIZAR** | `vw_personas_identidad` |
| **Cuentas y Auth** | `cuentas_acceso` | `curp CHAR(18)` | `correo_acceso VARCHAR(150)`, `codigo_rol VARCHAR(20)`, `es_canonico TINYINT(1)` | **REUTILIZAR (INTOCABLE)** | `vw_cuentas_acceso_identidad` |
| **Perfil Institucional ITNN** | `perfil_institucional_itnn` | `clave_plantel CHAR(10)` (`18DIT0005W`) | `nombre_oficial`, `nombre_corto`, `lema`, `eslogan_campana`, domicilio SEPOMEX (`codigo_postal VARCHAR(5)`, `id_asentamiento VARCHAR(5)`) | **REUTILIZAR + ADAPTAR** | `RetoIguanaPerfilAdapter` -> `vw_perfil_institucional_completo`, `vw_perfil_institucional_publico` |
| **Medios y Logos ITNN** | `medios_institucionales` + `institucional_recursos_graficos` | `id_medio CHAR(36)` / `(clave_plantel CHAR(10), codigo_tipo_recurso VARCHAR(30), version SMALLINT)` | `ruta_archivo VARCHAR(255)`, `tipo_mime`, `hash_sha256 CHAR(64)`, `es_activo` | **REUTILIZAR + SINCRONIZAR** | `EntityLogoSyncService` lee `vw_medios_institucionales_catalogo` y `vw_institucional_recursos_graficos` |
| **Directores ITNN (Histórico)** | `historial_directores_itnn` | `(clave_plantel CHAR(10), curp_director CHAR(18), fecha_inicio DATE)` | `nombre_director`, `cargo_director`, `correo_institucional`, `ruta_firma_director`, `ruta_fotografia_director`, `vigente CHAR(1)` | **REUTILIZAR + REDISEÑAR UI** | `vw_historial_directores_itnn`, `sp_registrar_director_itnn_historico`, `sp_actualizar_director_itnn_historico` |
| **Convocatorias** | `convocatorias` | `codigo_convocatoria VARCHAR(20)` | `nombre`, `anio SMALLINT`, `lema`, `ruta_logotipo`, `ruta_logo_institucional`, `ruta_logo_tecnm`, `activo` | **REUTILIZAR** (`convocatoria_id` en v3.4 debe ser **`codigo_convocatoria VARCHAR(20)`** para FK válida sin errno 150) | `vw_convocatorias_catalogo`, `vw_convocatorias_activas` |
| **Ejes de Conocimiento** | `cat_ejes_conocimiento` | `codigo_eje VARCHAR(20)` | `nombre VARCHAR(100)`, `activo` | **REUTILIZAR** (`eje_id` en v3.4 debe ser **`codigo_eje VARCHAR(20)`** para FK válida) | `vw_cat_ejes_conocimiento_activos` |
| **Planteles EMS** | `planteles_medio_superior` | `clave_plantel VARCHAR(30)` | `codigo_subsistema VARCHAR(50)`, `nombre VARCHAR(350)`, `nombre_corto VARCHAR(100)`, domicilio SEPOMEX | **REUTILIZAR** (`plantel_cct` en v3.4 debe usar **`VARCHAR(30)`** para empatar exactamente con `clave_plantel`) | `vw_planteles_detalle_completo` |
| **Plantel Histórico del Participante** | `inscripciones` + `historial_alumnos_plantel` + `convocatoria_docentes_plantel` + `historial_directores_plantel` | `folio_inscripcion VARCHAR(25)` / `(curp CHAR(18), clave_plantel VARCHAR(30), fecha_inicio DATE)` | `inscripciones.clave_plantel` congela el plantel exacto en la convocatoria; `historial_*_plantel` guarda vigencias históricas | **REUTILIZAR (SOLO LECTURA)** | `RetoIguanaPlantelHistoricoAdapter` lee `vw_inscripciones_ejes`, `vw_historial_alumnos_plantel_coordinador`, `vw_convocatoria_docentes_plantel` |
| **Resultados / Ganadores / Premios** | `finalistas` + `premios_asignados` + `inscripciones_ejes` | `(folio_inscripcion VARCHAR(25), codigo_eje VARCHAR(20))` | `lugar_obtenido TINYINT`, `puntaje_final DECIMAL(5,2)`, `codigo_tipo_premio VARCHAR(20)` | **REUTILIZAR (SOLO LECTURA)** | `RetoIguanaElegibilidadAdapter` (agrega compuerta de validación `SUB_ACAD` sobre cuadro de honor) |
| **RBAC (Roles, Perfiles, Permisos)** | `cat_roles`, `cat_perfiles`, `cat_permisos`, `rol_permisos`, `perfil_roles`, `usuario_roles`, `usuario_perfiles` | `codigo_rol VARCHAR(20)`, `codigo_perfil VARCHAR(40)`, `codigo_permiso VARCHAR(60)` | `cat_roles` ya incluye `SUPER_ADMIN`, `ADM`, `DIR_ITNN`, `SUB_ACAD`, `DPTO_VINC`, `DPTO_PLAN`, `DPTO_ACAD`, `DIR_EMS`, `DIR_PLANT`, `COORD_EMS`, `COORD`, `DOC_EMS`, `DOC_EVAL`, `DOC_ASESOR`, `ALUM` | **REUTILIZAR + AGREGAR PERMISOS** | Agregar permisos `reconocimientos.*` en `cat_permisos` y `rol_permisos` vía migración/SP sin tocar cuentas canónicas |
| **Repositorio Documental Actual** | `documentos_expedidos` | `folio_documento VARCHAR(60)` | `codigo_plantilla VARCHAR(40)`, `codigo_convocatoria VARCHAR(20)`, `curp_destinatario CHAR(18)`, `clave_plantel_destinatario VARCHAR(30)`, `numero_libro`, `numero_hoja`, `numero_registro_hoja`, `sello_digital_hash CHAR(64)` | **PUENTE BIDIRECCIONAL (`Bridge`)** | `RetoIguanaDocumentosBridgeAdapter` enlaza `doc_emisiones_reconocimientos.documento_central_id` (`VARCHAR(60)`) con `documentos_expedidos.folio_documento` preservando los `136` documentos históricos |

---

### 2.2 Tablas Propuestas en v3.4 (`PROPUESTA_BASE_DATOS_RETO_IGUANA_v3.4.sql`) — Conciliación Exacta

| Tabla Propuesta v3.4 | ¿Existe en `reto_iguanas_v2`? | Colisión / Equivalencia | Decisión Fase 0 | Ajustes Obligatorios de PK/FK y SP-Only |
| :--- | :--- | :--- | :--- | :--- |
| `cat_tipos_documento` | **Equivalente:** `cat_tipos_documento_expedido` (`8` filas) | Mismo propósito funcional; `cat_tipos_documento_expedido` carece de `prefijo_folio` y `requiere_aprobacion_sub_acad`. | **EXTENDER `cat_tipos_documento_expedido`** (o crear vista de compatibilidad) — evitar duplicar catálogo de tipos de documento. | Agregar columnas `prefijo_folio VARCHAR(8)` y `requiere_aprobacion_sub_acad TINYINT(1) DEFAULT 0` a `cat_tipos_documento_expedido` (PK `codigo_tipo_documento VARCHAR(30)`). Todas las FKs v3.4 referencian `cat_tipos_documento_expedido(codigo_tipo_documento)`. |
| `cat_origenes_plantilla` | No | Ninguna | **CREAR** | PK natural `codigo VARCHAR(32)` (`ACTIVO`, `HISTORICO`, `BASE_ITNN`, `CLONADA`). Exponer `vw_cat_origenes_plantilla`. |
| `cat_tamanios_papel` | No | Ninguna | **CREAR** | PK natural `codigo VARCHAR(24)` (`CARTA`, `OFICIO`, `A4`, `TABLOIDE`). Exponer `vw_cat_tamanios_papel`. |
| `cat_mascaras_folio` | No | Ninguna | **CREAR** | PK natural `codigo VARCHAR(24)` (`STANDARD_HEX`, `ANUAL_CONSECUTIVO`, `CORTO_QR`). Exponer `vw_cat_mascaras_folio`. |
| `cat_estados_hoja` | No | Ninguna | **CREAR** | PK natural `codigo VARCHAR(24)` (`ABIERTA`, `CERRADA`, `SELLADA`). Exponer `vw_cat_estados_hoja`. |
| `cat_estados_emision` | No | Ninguna (hoy `documentos_expedidos.codigo_estado` usa `EMITIDO` sin catálogo propio) | **CREAR** | PK natural `codigo VARCHAR(24)` (`VIGENTE`, `RECTIFICADO`, `REVOCADO`, `EMITIDO`). Exponer `vw_cat_estados_emision`. |
| `cat_estados_lote_emision` | No | Ninguna | **CREAR** | PK natural `codigo VARCHAR(32)` (`PENDIENTE`, `EN_PROCESO`, `COMPLETADO`, `COMPLETADO_CON_ERRORES`, `CANCELADO`). Exponer `vw_cat_estados_lote_emision`. |
| `cat_categorias_campos_dinamicos` | No | Ninguna | **CREAR** | PK natural `codigo VARCHAR(32)` (`PARTICIPANTE`, `PLANTEL`, `CERTAMEN`, `LIBRO_MAESTRO`, `INSTITUCION`). Exponer `vw_cat_categorias_campos_dinamicos`. |
| `cat_campos_dinamicos` | No | Ninguna (complementa y supera `PLACEHOLDERS_DOCUMENTO` en `PlantillaDisenoService`) | **CREAR** | PK natural `codigo VARCHAR(64)`, FK a `cat_categorias_campos_dinamicos(codigo)`. Sembrar los 25+ tokens individuales v3.4. Exponer `vw_cat_campos_dinamicos`. |
| `cat_activos_institucionales` | Parcial (`medios_institucionales`, `institucional_recursos_graficos`) | Complementaria: catálogo unificado de assets vivos (logos TecNM, ITNN, Reto Iguana, subsistemas, planteles) referenciables por `asset_ref_id` en el lienzo v3.4. | **CREAR + SINCRONIZAR** | PK ULID `CHAR(26)`, `updated_by CHAR(18)` (FK lógica a `personas.curp`). Sincronizada con `medios_institucionales` e `institucional_recursos_graficos` mediante `EntityLogoSyncService` + `sp_doc_sincronizar_activo_institucional`. Exponer `vw_cat_activos_institucionales`. |
| `cat_autoridades_firmantes` | Parcial (`cat_firmante_autorizado` + `historial_directores_itnn` + `usuario_firma_autografa`) | En `reto_iguanas_v2` los firmantes se ligan a `personas.curp`. | **CREAR (con enlace `curp_persona CHAR(18)`) O EXTENDER** | Recomendación Fase 0: crear `cat_autoridades_firmantes` con PK ULID `CHAR(26)` + columna opcional `curp_persona CHAR(18) NULL` FK a `personas(curp)` y `codigo_firmante_legado VARCHAR(30) NULL` para sincronizar automáticamente con `historial_directores_itnn` (Director vigente) y `cat_firmante_autorizado`. Exponer `vw_cat_autoridades_firmantes` + `sp_doc_guardar_autoridad_firmante`. |
| `doc_qr_portal_config` | No | Ninguna | **CREAR** | PK ULID `CHAR(26)`, `updated_by CHAR(18)`. Sembrar `DEFAULT_ITNN`. Exponer `vw_doc_qr_portal_config` + `sp_doc_guardar_qr_portal_config`. |
| `doc_plantillas` | **Preexistente:** `plantillas_reconocimientos` (`7` filas) | Coexistencia controlada: `plantillas_reconocimientos` alimenta hoy a `PlantillasDocumentosController`, Filament y `documentos_expedidos` (`136` filas). | **CREAR `doc_plantillas` + PUENTE DE COMPATIBILIDAD** | **Tipos FK ajustados:** `codigo_convocatoria VARCHAR(20) NULL` (FK a `convocatorias(codigo_convocatoria)`), `codigo_tipo_documento VARCHAR(30) NOT NULL` (FK a `cat_tipos_documento_expedido(codigo_tipo_documento)`), `created_by CHAR(18)`, `updated_by CHAR(18)`, `codigo_plantilla_legado VARCHAR(40) NULL` (enlace a `plantillas_reconocimientos`). **Cero ruptura** con las 7 plantillas existentes; se migran/clonan como plantillas iniciales del Estudio v3.4. Exponer `vw_doc_plantillas_catalogo`, `vw_doc_plantillas_detalle` y `sp_doc_guardar_plantilla`, `sp_doc_clonar_plantilla`, `sp_doc_congelar_plantilla`. |
| `doc_plantilla_firmantes` | No | Ninguna | **CREAR** | PK ULID `CHAR(26)`, FK a `doc_plantillas(id)` y `cat_autoridades_firmantes(id)`. Exponer `vw_doc_plantilla_firmantes` + `sp_doc_guardar_plantilla_firmante`. |
| `doc_plantillas_versiones` | No | Ninguna | **CREAR** | PK ULID `CHAR(26)`, FK a `doc_plantillas(id)`, `publicado_por CHAR(18)`. Exponer `vw_doc_plantillas_versiones` + `sp_doc_publicar_version_plantilla`. |
| `doc_convocatoria_plantillas` | No | Ninguna | **CREAR** | PK ULID `CHAR(26)`. **Ajuste FK crítico:** `codigo_convocatoria VARCHAR(20) NOT NULL` (FK a `convocatorias`), `codigo_tipo_documento VARCHAR(30) NOT NULL` (FK a `cat_tipos_documento_expedido`), `codigo_eje VARCHAR(20) NULL` (FK a `cat_ejes_conocimiento`), `asignado_por CHAR(18)`. Exponer `vw_doc_convocatoria_plantillas` + `sp_doc_asignar_plantilla_convocatoria`. |
| `doc_lotes_emision` | No | Ninguna | **CREAR** | PK ULID `CHAR(26)`. **Ajuste FK:** `codigo_convocatoria VARCHAR(20)`, `codigo_tipo_documento VARCHAR(30)`, `solicitado_por CHAR(18)`, `aprobado_por CHAR(18)`. Exponer `vw_doc_lotes_emision` + `sp_doc_crear_lote_emision`, `sp_doc_actualizar_estado_lote`. |
| `doc_libro_maestro_hojas` | Parcial (vista `vw_libro_maestro_documentos` sobre `documentos_expedidos`) | No existe tabla física de hojas con control `FOR UPDATE` de 25 registros/hoja. | **CREAR** | PK ULID `CHAR(26)`, `capacidad_maxima TINYINT UNSIGNED DEFAULT 25`. Exponer `vw_doc_libro_maestro_hojas` + `sp_doc_reservar_asiento_libro_maestro` (con `SELECT ... FOR UPDATE` atómico). |
| `doc_emisiones_reconocimientos` | Parcial (`documentos_expedidos` con `136` filas) | Coexistencia vía `documento_central_id`. | **CREAR + BRIDGE** | PK ULID `CHAR(26)`. **Ajustes FK exactos:** `codigo_convocatoria VARCHAR(20) NULL` (FK a `convocatorias`), `participante_curp CHAR(18) NULL` (FK a `personas(curp)`), `clave_plantel VARCHAR(30) NULL` (FK a `planteles_medio_superior(clave_plantel)`), `documento_central_id VARCHAR(60) NULL` (FK opcional a `documentos_expedidos(folio_documento)`), `emitido_por CHAR(18)`. Exponer `vw_doc_emisiones_reconocimientos`, `vw_verificacion_publica_documentos` y `sp_doc_registrar_emision`, `sp_doc_rectificar_emision`, `sp_doc_registrar_descarga`. |
| `vw_verificacion_publica_documentos` | No | Ninguna | **CREAR (UNIFICADA)** | Vista pública de solo lectura que une `doc_emisiones_reconocimientos` (v3.4) y permite compatibilidad con `documentos_expedidos` (legado) **sin exponer jamás `participante_curp`, `drm_owner_password_*` ni rutas internas de servidor**. |

> **Nota de compatibilidad JSON vs 5FN (Regla #3 de `AGENTS.md`):**
> En `doc_plantillas` (`schema_json`, `global_style_json`), `doc_plantillas_versiones` (`schema_json`, `logos_snapshot_json`) y `doc_emisiones_reconocimientos` (`datos_hidratados_json`), el JSON almacena exclusivamente **configuración gráfica del lienzo WYSIWYG y snapshots inmutables de auditoría/renderizado**, mientras toda relación de negocio (tipos, estados, categorías, campos dinámicos, firmantes, versiones, asignaciones por convocatoria/eje, lotes, hojas de libro maestro, destinatarios CURP y planteles CCT) permanece **100% normalizada en tablas relacionales 5FN con PKs naturales/ULID y FKs explícitas**.

---

## 3. Auditoría de Binarios Locales (Windows XAMPP) y Plan de Compatibilidad / Fallback Seguro

| Componente / Binario | Estado en Entorno Actual (Windows) | Ruta / Versión Verificada | Estrategia de Compatibilidad y Fallback Seguro |
| :--- | :--- | :--- | :--- |
| **PHP** | **DISPONIBLE** | `C:\xampp\php\php.exe` (PHP 8.3.36) | Activo y alineado con Laravel 13 (`declare(strict_types=1);`). |
| **MySQL / MariaDB** | **DISPONIBLE** | `C:\xampp\mysql\bin\mysql.exe` (MariaDB 10.4.32) | Activo (`reto_iguanas_v2`). |
| **Node.js / npm / Vite** | **DISPONIBLE** | `C:\Program Files\nodejs\node.exe` (Node 22 LTS, Vite 8) | Activo para compilación CSP-strict del Estudio Visual v3.4 (`npm run build`). |
| **Composer** | **DISPONIBLE** | `C:\ProgramData\ComposerSetup\bin\composer.bat` | Activo. |
| **Google Chrome / Edge** | **DISPONIBLE (ruta absoluta)** | `C:\Program Files\Google\Chrome\Application\chrome.exe` y `C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe` | **Motor primario 300 DPI:** invocar `chrome.exe --headless=new --disable-gpu --no-sandbox --print-to-pdf=...` vía `Symfony\Component\Process\Process` en arreglo (cero `exec`/`shell_exec`), configurable por `RECONOCIMIENTOS_CHROME_BIN` en `.env`. |
| **DomPDF (`barryvdh/laravel-dompdf`)** | **DISPONIBLE** (`^3.1` en `composer.json`) | Instalado en `api/vendor/` | **Fallback automático de renderizado PDF** si `RECONOCIMIENTOS_CHROME_BIN` no está disponible o falla en entorno restringido; además soporta `setEncryption('', $ownerPass, ['print'])` como fallback DRM. |
| **QPDF (`qpdf`)** | **NO INSTALADO LOCALMENTE** | Ausente en `PATH` y `C:\Program Files\qpdf*` | **Contrato adaptativo en `DrmPasswordService`:** 1) Si `RECONOCIMIENTOS_QPDF_BIN` existe y es ejecutable, invocar `qpdf --encrypt "" <ownerPass> 256 --print=full --extract=n --modify=none --annotate=n --assemble=n --form=n --accessibility=n -- <in> <out>` vía `Process` (arreglo). 2) Si `qpdf` no está instalado en desarrollo local Windows, aplicar fallback determinístico vía DomPDF `setEncryption('', $ownerPass, ['print'])` y registrar telemetría `drm_engine = dompdf_fallback` (vs `qpdf_aes256` en producción Linux/VPS o tras instalar `qpdf` Windows). En producción Linux/Apache 2.4, `qpdf` es obligatorio para AES-256 y `qpdf --show-encryption`. |
| **Ghostscript (`gs` / `gswin64c`)** | **NO INSTALADO LOCALMENTE** | Ausente en `PATH` y `C:\Program Files\gs` | **Opcional por diseño v3.4 (`drm_vectorizar_fuentes = false` por defecto).** Si se solicita vectorización y `RECONOCIMIENTOS_GS_BIN` no existe, omitir paso con advertencia controlada en bitácora sin abortar emisión. |
| **Redis (`redis-server` / `redis-cli`)** | **NO INSTALADO LOCALMENTE** | Ausente en `PATH` (`QUEUE_CONNECTION` actual `sync`/`database`) | En desarrollo Windows usar driver `database` (`jobs` + `job_batches` ya existen en `reto_iguanas_v2`) o `sync` en tests; en producción VPS ITNN usar Redis (`queues: documents, notifications`) con `systemd`. El código usa `Bus::batch(...)` agnóstico al driver de cola. |
| **HTMLPurifier (`ezyang/htmlpurifier`)** | **NO INSTALADO EN `composer.json`** | `App\Services\HtmlSanitizerService` ya existe en el proyecto | Evaluar instalar `ezyang/htmlpurifier` o reforzar `App\Services\HtmlSanitizerService` con DOMDocument allowlist estricto (etiquetas seguras `span, strong, em, u, br, p, div, table, tr, td` y propiedades CSS seguras para tokens `span.dyn-token`, bloqueando `script`, `iframe`, `on*`, `javascript:`, `expression()`). |
| **Tipografías Locales (`/fonts/studio/*.woff2`)** | **PARCIAL** (`Lora`, `Montserrat` en `api/public/fonts/`) | Faltan 15 de las 17 fuentes en `/public/fonts/studio/` | Provisionar/declarar el manifiesto de 17 fuentes locales en `api/public/fonts/studio/` con fallback de pila institucional (`Montserrat`, `Lora`, `Georgia`, `DejaVu Sans`) sin CDN externo bajo CSP estricto. |

---

## 4. Auditoría de Interfaces Actuales: Ajustes (Plantillas Oficiales) y Directores del Plantel

1. **Separación de Plantillas Oficiales en Ajustes:**
   - Actualmente en `api/resources/views/dashboard/perfil_institucional/formulario.blade.php` (líneas 166–180 y 1291–1294), **Plantillas Oficiales** está incrustada como **Tab 6** (`tab-btn-plantillas` -> `@include('dashboard.modulos.seccion_plantillas_documentos')`) dentro del formulario de Perfil Institucional del Plantel ITNN.
   - **Acción Planificada (`PLA-155`):** Desacoplar **Plantillas Oficiales** de `perfil_institucional/formulario.blade.php` (dejando Perfil Institucional con 5 pestañas limpias: *1. Identidad*, *2. Imagen y Logos*, *3. Contacto*, *4. Dirección*, *5. Directores del Plantel*) y promover **Plantillas Oficiales y Estudio Visual v3.4** como entrada/módulo propio en el grupo **Ajustes / Configuración** del panel administrativo (con acceso directo al Estudio Visual pantalla completa `/dashboard/reconocimientos/estudio/{idPlantilla?}`).
2. **Rediseño Limpio de Directores del Plantel (`seccion-autoridades`):**
   - Actualmente en `formulario.blade.php` (líneas 755–864) conviven el encabezado de sección, un banner verde de director activo, un bloque condicional duplicado de botón `+ Nuevo Director(a)`, campos ocultos legacy y la tarjeta del DataGrid con textos repetitivos.
   - **Acción Planificada (`PLA-155`):** Limpiar y simplificar la pestaña *5. Directores del Plantel* con una jerarquía visual nítida (Tarjeta única del Titular Vigente con avatar, periodo, oficio, correo institucional permanente, vista previa de firma autógrafa y acción primaria `+ Registrar Relevo de Director(a)`, seguida de la tabla histórica encapsulada con filtros y modales Wizard-Tab estándar), sincronizando automáticamente el firmante vigente con `cat_autoridades_firmantes` del Estudio Visual v3.4.

---

## 5. Checklist de Aprobación Gate 0

- [x] Esquema estructural puro exportado en `api/storage/logs/fase0_reto_iguana_schema.sql` (`2.97 MB`, cero datos sensibles).
- [x] Tipos exactos de PK/FK verificados en `reto_iguanas_v2` (cero riesgo `errno 150`: `convocatorias.codigo_convocatoria VARCHAR(20)`, `cat_ejes_conocimiento.codigo_eje VARCHAR(20)`, `planteles_medio_superior.clave_plantel VARCHAR(30)`, `personas.curp CHAR(18)`, `cat_tipos_documento_expedido.codigo_tipo_documento VARCHAR(30)`).
- [x] Tabla/columna exacta del plantel histórico del participante identificada (`inscripciones.clave_plantel` + `historial_alumnos_plantel` + `convocatoria_docentes_plantel` + `historial_directores_plantel`).
- [x] Códigos exactos de roles y perfiles verificados en `cat_roles` y `cat_perfiles` sin tocar cuentas canónicas.
- [x] Colisión de ruta `/verificar/{token}` detectada y resuelta hacia `/verificar-documento/{codigo?}`.
- [x] Guardia `AccesoDatosSpOnlyTest` (baseline `0`) incorporada como requisito arquitectónico de todas las fases.
- [x] Binarios nativos auditados en entorno local Windows y fallbacks seguros definidos (`Chrome/Edge` + `DomPDF`, `QPDF` opcional local / obligatorio prod, `database` queue local / `Redis` prod).

**Dictamen Gate 0:** Compuerta superada. Se autoriza el arranque de **PLA-155 (Fase 1 -> Fase 2 Paralela -> Fase 3 QA)** sujeto estrictamente a esta matriz.
