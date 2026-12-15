# PLA-155 — Generador de Reconocimientos v3.4 (Estudio Visual, DRM y Entrega Oficial), Separación de Plantillas Oficiales en Ajustes y Rediseño Limpio de Directores del Plantel

**Fecha:** 2026-12-03  
**Estado:** Completado (100% Verde)  
**Prioridad:** P0 — Emisión Documental Oficial, Seguridad DRM, Gobernanza de Ajustes y Autoridades ITNN  
**Habilidades aplicadas:** `/idea-to-prompt` (6 Pilares), `orquestador`, `arquitecto-datos`, `backend-laravel`, `frontend-livewire-filament`, `disenador-ui-ux`, `seguridad`, `qa-tester`, `harness2`.  
**Documento Gate 0:** [`docs/auditoria/FASE0_MATRIZ_CONCILIACION_RECONOCIMIENTOS.md`](../docs/auditoria/FASE0_MATRIZ_CONCILIACION_RECONOCIMIENTOS.md)

---

## Prompt Optimizado (Arquitectura de 6 Pilares `/idea-to-prompt`)

### Pilar 1 — Contexto, Problema y Objetivo
La plataforma **Reto Iguana ITNN** (Laravel 13.40, Filament 5.11, Livewire 4.4.8, MariaDB/MySQL `reto_iguanas_v2`, SP-Only baseline `0`) cuenta hoy con una gestión inicial de plantillas (`plantillas_reconocimientos`, `plantilla_bloques_diseno`, `documentos_expedidos`) embebida como una sexta pestaña dentro del formulario de Perfil Institucional ITNN, con capacidades limitadas de edición visual, renderizado básico en DomPDF y una pestaña de Directores del Plantel visualmente recargada.

**Objetivo integral de `PLA-155`:**
1. **Integrar progresivamente el Generador y Estudio Visual de Reconocimientos v3.4** respetando estrictamente la Matriz de Conciliación de Fase 0 (cero duplicación de tablas maestras, FKs exactas, 100% SP-Only / View-Only con baseline `0`, cero `AUTO_INCREMENT`, cero `ENUM`).
2. **Separar Plantillas Oficiales de Perfil Institucional dentro de Ajustes:** extraer la pestaña 6 (`seccion-plantillas`) de `perfil_institucional/formulario.blade.php` hacia un módulo dedicado en el menú de **Ajustes** (*Plantillas Oficiales y Reconocimientos*) que brinde acceso a la biblioteca histórica, clonación inmutable, asignación por convocatoria/eje y lanzamiento del **Estudio Visual v3.4** en pantalla completa.
3. **Rediseñar limpiamente Directores del Plantel (`seccion-autoridades`):** depurar la pestaña 5 de Perfil Institucional con jerarquía visual institucional limpia (tarjeta única de titular vigente + tabla histórica encapsulada + modales Wizard-Tab estándar), sincronizando automáticamente al Director vigente como firmante oficial en el Estudio Visual v3.4.
4. **Habilitar el pipeline de emisión segura, DRM y verificación pública QR:** renderizado de alta fidelidad (Chromium Headless 300 DPI con fallback DomPDF), cifrado DRM por `id_plantilla` (QPDF AES-256 con fallback seguro local), exportable HTML offline con SHA-256 puro JS, Libro Maestro transaccional (25 registros/hoja `FOR UPDATE`), entrega con URLs firmadas (TTL 5 min) y portal público unificado en `/verificar-documento/{codigo?}`.

---

### Pilar 2 — Reglas de Negocio Inviolables y Restricciones
1. **Compuerta Fase 0 Cumplida:** Todo nombre de tabla, tipo PK/FK y ruta se rige por `docs/auditoria/FASE0_MATRIZ_CONCILIACION_RECONOCIMIENTOS.md`.
2. **SP-Only / View-Only (Baseline `0`):** Toda lectura desde vistas `vw_*` y toda escritura desde `CALL sp_*`. `AccesoDatosSpOnlyTest` debe mantenerse en `0` incidencias.
3. **Estándar de BD Reto Iguana:** Cero `AUTO_INCREMENT` (ULID `CHAR(26)` o códigos naturales), cero `ENUM` (tablas catálogo `cat_*` con `ON UPDATE CASCADE` y `ON DELETE RESTRICT`), 100% español, `personas.curp` como identidad raíz, preservación del plantel histórico de la convocatoria (`inscripciones.clave_plantel` / `historial_*_plantel`).
4. **Zonas Intocables y Alcance:** Prohibido modificar `landing-home`, `login-home`, autenticación base o cuentas canónicas (`cuentas_acceso.es_canonico = 1`). Cero código o tablas de InnovaTec.
5. **Seguridad, Privacidad y CSP Estricto:**
   - Cero `exec()` / `shell_exec()` con concatenación; todo binario (`chrome`, `qpdf`, `gs`) se ejecuta exclusivamente con `Symfony\Component\Process\Process` en arreglo de argumentos.
   - Cero JS/CSS inline inseguro (`onclick=`, `style=` inline); todo JS del Estudio Visual se empaqueta con Vite (`type="module"`) y delegación de eventos.
   - Prohibido exponer `CURP`, claves DRM (`drm_owner_password_*`), ni nombres de vistas/SPs/tablas en la UI, correos, HTML exportado o `/verificar-documento/{codigo?}` (Regla #15).
   - No colisionar con `GET /verificar/{token}` (verificación de participantes); usar `GET /verificar-documento/{codigo?}` y `GET /api/public/verificar-documento/{codigo}`.
6. **Aislamiento RBAC + ABAC:** `DIR_EMS` solo accede a documentos de su plantel (`clave_plantel`), `ALUM`/`DOC_EMS`/`EVAL_EMS` solo a sus propios documentos (`curp`), `SUB_ACAD` es autoridad aprobadora para diplomas de cuadro de honor, y solo `SUPER_ADMIN`/`DIR_ITNN` pueden consultar claves DRM bajo auditoría.

---

### Pilar 3 — Arquitectura de Datos, Migración Incremental y Adaptadores (Fase 1)
**Migración incremental `000155_generador_reconocimientos_v34_esquema_sp_vistas.php`:**
1. **Extensión no destructiva de catálogo existente:**
   - `cat_tipos_documento_expedido`: agregar `prefijo_folio VARCHAR(8)` y `requiere_aprobacion_sub_acad TINYINT(1) DEFAULT 0`.
2. **Catálogos nuevos (sin `ENUM`, sin `AUTO_INCREMENT`):**
   - `cat_origenes_plantilla`, `cat_tamanios_papel`, `cat_mascaras_folio`, `cat_estados_hoja`, `cat_estados_emision`, `cat_estados_lote_emision`, `cat_categorias_campos_dinamicos`, `cat_campos_dinamicos`, `cat_activos_institucionales`, `cat_autoridades_firmantes`.
3. **Tablas maestras y operativas v3.4 (PK ULID `CHAR(26)` y FKs conciliadas con `reto_iguanas_v2`):**
   - `doc_qr_portal_config`
   - `doc_plantillas` (`codigo_convocatoria VARCHAR(20)`, `codigo_tipo_documento VARCHAR(30)`, `codigo_plantilla_legado VARCHAR(40)`)
   - `doc_plantilla_firmantes`
   - `doc_plantillas_versiones`
   - `doc_convocatoria_plantillas` (`codigo_convocatoria VARCHAR(20)`, `codigo_tipo_documento VARCHAR(30)`, `codigo_eje VARCHAR(20)`)
   - `doc_lotes_emision`
   - `doc_libro_maestro_hojas` (capacidad 25 registros/hoja)
   - `doc_emisiones_reconocimientos` (`participante_curp CHAR(18)`, `clave_plantel VARCHAR(30)`, `documento_central_id VARCHAR(60)` enlace a `documentos_expedidos.folio_documento`).
4. **Vistas `vw_*` y Procedimientos `sp_*` (cumplimiento SP-Only baseline `0`):**
   - Vistas de catálogo y operación: `vw_cat_*`, `vw_doc_plantillas_catalogo`, `vw_doc_plantillas_detalle`, `vw_doc_plantillas_versiones`, `vw_doc_convocatoria_plantillas`, `vw_doc_lotes_emision`, `vw_doc_libro_maestro_hojas`, `vw_doc_emisiones_reconocimientos`, `vw_verificacion_publica_documentos`.
   - SPs transaccionales: `sp_doc_guardar_plantilla`, `sp_doc_clonar_plantilla`, `sp_doc_publicar_version_plantilla`, `sp_doc_asignar_plantilla_convocatoria`, `sp_doc_crear_lote_emision`, `sp_doc_reservar_asiento_libro_maestro` (`FOR UPDATE`), `sp_doc_registrar_emision`, `sp_doc_rectificar_emision`, `sp_doc_registrar_descarga`, `sp_doc_sincronizar_activo_institucional`, `sp_doc_guardar_autoridad_firmante`.
5. **Dominio Modular `api/app/Domains/Reconocimientos/` y 4 Adaptadores:**
   - `RetoIguanaPerfilAdapter` (`PerfilInstitucionalProvider`)
   - `RetoIguanaElegibilidadAdapter` (`DestinatariosElegiblesProvider`)
   - `RetoIguanaPlantelHistoricoAdapter` (`PlantelHistoricoResolver`)
   - `RetoIguanaDocumentosBridgeAdapter` (`RepositorioDocumentalBridge`)
   - Permisos `reconocimientos.*` en `cat_permisos`/`rol_permisos` y Policies RBAC/ABAC.

---

### Pilar 4 — Frontend, Separación en Ajustes, Estudio Visual v3.4 y Directores del Plantel (Fase 2A y 2B)
1. **Separación de Plantillas Oficiales en Ajustes:**
   - Retirar la pestaña 6 (`tab-btn-plantillas` y `#seccion-plantillas`) de `api/resources/views/dashboard/perfil_institucional/formulario.blade.php` y actualizar el botón final de la pestaña 5 para no redirigir a plantillas.
   - Ubicar **Plantillas Oficiales y Reconocimientos** como sección independiente dentro del menú **Ajustes** del dashboard y como recursos Filament (`/dashboard/reconocimientos/*`), mostrando biblioteca histórica, clonación, versiones congeladas, asignación por convocatoria/eje y botón *"Abrir en Estudio Visual"*.
2. **Rediseño Limpio de Directores del Plantel (Pestaña 5 de Perfil Institucional):**
   - Consolidar una tarjeta limpia del Director(a) ITNN vigente (avatar, nombre, cargo, vigencia, oficio, correo institucional permanente, firma autógrafa y botón único `+ Registrar Relevo`).
   - Depurar redundancias de texto/botones, estandarizar el DataGrid histórico y los modales Wizard-Tab (3 pasos) bajo el diseño oficial del modal *Editar Información del Plantel EMS*.
   - Al registrar o actualizar director vigente, sincronizar automáticamente `cat_autoridades_firmantes` vía SP para reflejo inmediato en el Estudio Visual v3.4.
3. **Estudio Visual v3.4 Pantalla Completa (`/dashboard/reconocimientos/estudio/{idPlantilla?}`):**
   - Design-Lock v3.4: paleta `#1B396A`, `#0F766E`, `#D4AF37`, `#CBD5E1`; 5 pestañas Ribbon; iconos SVG descriptivos (`16×16`/`18×18`, `stroke-width: 1.75`) con tooltips y atajos; 17 fuentes locales en `/fonts/studio/*.woff2`.
   - Responsividad real en 4 breakpoints (`390px` móvil + bottom sheet, `820px` tablet + drawer, `1280px` laptop, `1600px` monitor con telemetría `mm`).
   - Campos dinámicos individuales por las 5 categorías (`{{destinatario.*}}`, `{{plantel.*}}`, `{{convocatoria.*}}`, `{{registro.*}}`, `{{institucion.*}}`) con formato en 2 niveles (global `global_style_json` + individual por token `span.dyn-token`).
   - Tablas / Grid configurables (`1–12` filas × `1–8` columnas, modo sin bordes `none`, tipos `solid`/`dashed`/`dotted`/`double`, grosor `0.0–3.0 mm`, celdas `rich_text`/`logo`/`qr`).
   - Pre-Flight automático (márgenes `12 mm`, `shrink_to_fit`, QR `>= 22 mm`, solapamientos) y bloqueo de solo lectura (`HTTP 423`) en plantillas congeladas.
   - JS modular ES6 compilado con Vite bajo CSP estricto (cero `onclick`).
4. **Portales Livewire de Descarga:**
   - *"Mis Reconocimientos"* (`ALUM`, `DOC_EMS`, `EVAL_EMS`) filtrado estrictamente por `CURP`.
   - *"Reconocimientos de Mi Plantel"* (`DIR_EMS`, `COORD_EMS`) filtrado estrictamente por `clave_plantel` (descarga individual y ZIP por plantel).

---

### Pilar 5 — Motor PDF 300 DPI, Seguridad DRM, Libro Maestro y Portal QR (Fase 2C)
1. **`DynamicTokenHydratorService`:** escapa cada variable con `e()`, preserva estilos por token `span.dyn-token` y sanea HTML con allowlist estricto (HTMLPurifier / `HtmlSanitizerService` reforzado).
2. **`DocumentRenderService`:**
   - Motor primario: Chromium/Edge Headless (`RECONOCIMIENTOS_CHROME_BIN`) a 300 DPI vía `Process` en arreglo, renderizando `render-sheet.blade.php` milimétrico (`@page { size: {W}mm {H}mm; margin: 0; }`).
   - Fallback seguro: `barryvdh/laravel-dompdf` si no hay binario Chromium configurado.
   - Paso opcional Ghostscript (`-dNoOutputFonts`) solo si `drm_vectorizar_fuentes = true` y `RECONOCIMIENTOS_GS_BIN` existe.
3. **`DrmPasswordService`:**
   - Clave por plantilla: `UNLOCK@{id_plantilla}#{salt}` (`random_bytes`), hash SHA-256 + `Crypt::encryptString` (`#[Hidden]`).
   - Cifrado PDF AES-256 vía `qpdf` (`Process` en arreglo: abrir sin clave, imprimir permitido, copiar/editar/extraer bloqueado); fallback local determinístico con DomPDF `setEncryption` cuando `qpdf` no esté presente en desarrollo Windows, registrando motor usado.
   - Exportable HTML protegido offline-safe (`protected-html-wrapper.blade.php`) con `OWNER_HASH` (jamás la clave) y SHA-256 puro JS (FIPS 180-4) para `file://`.
4. **`EntityLogoSyncService` & `LedgerBookService` & `RecognitionDeliveryService`:**
   - Sincronización segura de logos BD (saneamiento SVG) + QR Nivel H (30%) con logo ITNN al 24%.
   - Libro Maestro con bloqueo pesimista `FOR UPDATE` (25 registros/hoja) + Actas de Rectificación.
   - Emisión masiva idempotente (`Bus::batch`, driver Redis en prod / `database` en local Windows) con `llave_unicidad_activa`, descarga exclusiva por URL firmada temporal (TTL 5 min) y notificaciones sin CURP ni claves DRM.
5. **Portal Público QR (`VerificarDocumento` / `QrVerificationController`):**
   - Ruta canónica `GET /verificar-documento/{codigo?}` + `GET /api/public/verificar-documento/{codigo}` (`throttle:60,1`), consultando `vw_verificacion_publica_documentos`, mostrando dictámenes **VIGENTE**, **RECTIFICADO** y **NO VÁLIDO** sin exponer CURP ni DRM.

---

### Pilar 6 — Plan de Ejecución por Fases, Pruebas y Definition of Done (Fase 3 QA)

| Fase | Responsable | Entregables Clave | Criterio de Salida |
| :--- | :--- | :--- | :--- |
| **Fase 0 (Completada)** | `fase0-auditor` | `FASE0_MATRIZ_CONCILIACION_RECONOCIMIENTOS.md`, `PLA-155`, dump `fase0_reto_iguana_schema.sql` | Gate 0 aprobado |
| **Fase 1** | `arquitecto-datos` + `backend-laravel` | Migración `000155`, SPs, Vistas `vw_*`, 4 Adaptadores, Seeder inicial, Permisos/Policies | `php artisan migrate`, `AccesoDatosSpOnlyTest` = 0 |
| **Fase 2A** | `frontend-livewire-filament` + `disenador-ui-ux` | Separación Plantillas Oficiales en Ajustes + Estudio Visual v3.4 (Vite/CSP, 4 viewports, SVG, 5 tabs, Tablas Grid) + Portales Livewire | `npm run build` limpio, 0 errores consola en 390/820/1280/1600px |
| **Fase 2B** | `frontend-livewire-filament` + `disenador-ui-ux` | Rediseño limpio de Directores del Plantel (`seccion-autoridades`) + sincronización automática de firmante | Flujo relevo/edición probado + sync firmante |
| **Fase 2C** | `backend-laravel` + `seguridad` | Motor PDF 300 DPI + DRM (`qpdf`/fallback) + HTML offline SHA-256 + Libro Maestro `FOR UPDATE` + URLs firmadas + `/verificar-documento/{codigo?}` | Emisión idempotente, DRM verificado, 0 fugas CURP/DRM |
| **Fase 3 QA** | `qa-tester` + `seguridad` | Suite PHPUnit/Pest verde, `AccesoDatosSpOnlyTest` baseline 0, pruebas 403 aislamiento EMS/CURP, auditoría DRM, validación 4 viewports, registro en `planes/bitacora.md` | 100% DoD verde |

### Definition of Done (`PLA-155`)
- [ ] Cero `AUTO_INCREMENT` y cero `ENUM` en todas las tablas nuevas.
- [ ] Entidades y columnas 100% en español; `personas.curp` y plantel histórico preservados.
- [ ] `AccesoDatosSpOnlyTest` en verde con baseline `0`.
- [ ] Plantillas Oficiales separada de Perfil Institucional dentro de Ajustes.
- [ ] Directores del Plantel rediseñado limpiamente y sincronizado con firmantes del Estudio Visual.
- [ ] Estudio Visual v3.4 funcional bajo CSP estricto en `390px`, `820px`, `1280px` y `1600px`.
- [ ] PDF protegido (abrir sin clave, imprimir permitido, copiar/editar bloqueado) + HTML offline SHA-256 validados.
- [ ] `/verificar-documento/{codigo?}` operativo sin colisionar con `/verificar/{token}` y sin exponer CURP ni DRM.
- [ ] Zonas `landing-home`, `login-home` y cuentas canónicas intactas; cero InnovaTec.
- [ ] Suite completa de pruebas automatizadas en verde y registro actualizado en `planes/bitacora.md`.
