# Manual Técnico — Estudio Visual de Plantillas v3.4 y Verificador Oficial QR

> **Última actualización:** `[2026-12-15 | SPEC-002 / SPEC-006]`  
> **Contrato de Datos:** `CD-005 v1.1.0` (`docs/agent-memory/10_BITACORA_MODELO_DATOS_Y_CONTRATOS.md`)  
> **Versión Visual (`09`):** `editor-reconocimientos v1.1.0 (v3.4)` · `verificador-publico-qr v1.1.0 (v3.4)`

## 1. Arquitectura y Rutas Reales
- **Controladores:**
  - `api/app/Http/Controllers/ReconocimientosStudioController.php` (gestión de plantillas, clonación, publicación, configuración del verificador y descarga de kárdex PDF protegido).
  - `api/app/Http/Controllers/QrVerificationController.php` (verificación pública por folio/QR y descarga de constancia oficial sin fuga de CURP ni clave DRM).
- **Rutas Principales:**
  - Administrativas (autenticadas + RBAC): `/dashboard/modulo/plantillas-documentos`, `/dashboard/reconocimientos/estudio/{id?}`, endpoints JSON `/api/reconocimientos/v34/*` y `/api/reconocimientos/v34/verificador-config`.
  - Públicas (`PROTEGIDO` DRM/CURP): `GET /verificar-documento/{folio?}` y `GET /verificar-documento/{folio}/constancia`.
- **Vistas y Scripts (100 % CSP-safe):**
  - `api/resources/views/dashboard/modulos/seccion_plantillas_documentos.blade.php`
  - `api/resources/views/reconocimientos/estudio_visual_v34.blade.php`
  - `api/resources/views/publico/verificar_documento.blade.php` + `api/public/css/verificar-documento-v34.css`
  - `api/public/js/modulos/estudio-plantillas-unificado.js`

## 2. Esquema de Base de Datos (CQRS)
- **Tablas principales:** `doc_plantillas`, `doc_plantillas_versiones`, `doc_convocatoria_plantillas`, `doc_lotes_emision`, `doc_emisiones_reconocimientos`, `doc_libro_maestro_hojas`, `doc_actas_rectificacion`, `doc_qr_portal_config`, `cat_tipos_documento_expedido`, `cat_campos_dinamicos`.
- **Vistas de lectura (`vw_*`):** `vw_doc_plantillas`, `vw_doc_convocatoria_plantillas`, `vw_doc_lotes_emision`, `vw_doc_emisiones_reconocimientos`, `vw_libro_maestro_documentos`, `vw_verificacion_publica_documentos`, `vw_doc_qr_portal_config`.
- **Procedimientos de escritura (`sp_*`):** `sp_doc_guardar_plantilla`, `sp_doc_clonar_plantilla`, `sp_doc_publicar_version_plantilla`, `sp_doc_activar_plantilla_por_tipo`, `sp_doc_asignar_convocatoria_plantilla`, `sp_doc_crear_lote_emision`, `sp_doc_emitir_reconocimiento`, `sp_registrar_documento_libro_maestro`, `sp_doc_registrar_rectificacion`, `sp_doc_registrar_acceso_documento`, `sp_doc_guardar_qr_portal_config`.
- **Migración incremental `SPEC-002`:** `api/database/migrations/2026_12_08_000164_spec002_permisos_plantillas_y_verificador_oficial_qr.php`.

## 3. Control de Acceso RBAC y Seguridad
- **Permisos atómicos:** `document_templates.view`, `document_templates.create_edit`, `document_templates.publish`, `document_templates.delete`.
- **Regla crítica de aislamiento:** El permiso `reconocimientos.ver` lo posee también `ALUM` para consultar sus propios diplomas; **nunca** autorizar endpoints administrativos del estudio con `reconocimientos.ver`.
- **Candado público:** `/verificar-documento/{folio}` y `/verificar-documento/{folio}/constancia` nunca exponen `CURP` ni contraseñas/hashes DRM en HTML, PDF ni JSON.

## 4. Solución de Fallas Técnicas
- **Error `403 Forbidden` en el Estudio:** Verificar en `vw_rbac_usuario_permisos_efectivos` que el rol del actor tenga asignado el permiso granular `document_templates.*` correspondiente.
- **Descarga de Kárdex PDF (`descargarKardexEstudiante`):** Utiliza `DrmPasswordService::descifrarClave()` y `DocumentRenderService::renderizarPdfProtegido()`; verificar que `qpdf`/`gs` estén accesibles si se habilita cifrado AES-256 en producción.
- **Verificación de pruebas:** `php artisan test tests/Feature/Spec002ClausuraLegacyKardexPdfVerificadorYRbacTest.php tests/Feature/Pla159EstudioUnificadoPlantillasDataGridGraficosYCorreosTest.php`.
