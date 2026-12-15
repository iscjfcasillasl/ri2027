# SPEC-002: Clausura de Rutas Legacy de Examen, Titularidad `OWN`, Suites QA `PLA-160..162` y Editor del Verificador Oficial QR con RBAC Granular
- **Fecha:** `2026-12-08` | **Tipo:** Seguridad / Backend / UI Documental / QA Destructivo (P1)
- **Estado:** `CERRADA` (Veredicto `CUMPLE` de `08-validador-cumplimiento.md`)
- **Plan histórico relacionado:** `PLA-160`, `PLA-161`, `PLA-162` y `docs/gemini-code-1796322577125.md` (§1–2)

## 1. Objetivo
- **Para quién:** Sustentantes (`ALUM`), autoridades académicas/documentales (`SUPER_ADMIN`, `DIR_ITNN`, `SUB_ACAD`, `DPTO_ACAD`, `DPTO_VINC`, `DPTO_ESC`) y consulta pública del Verificador QR.
- **Resultado esperado:**
  1. Cerrar definitivamente los endpoints legacy `/api/examen/*` y `/api/evaluador/*` (`410 Gone`) —eliminando `EvaluatorController::reabrirExamen` y el ensamblado sin exclusión por plantel— y exigir titularidad estricta `OWN` en `PreferenciaUsuarioController::{guardarRespuestaExamen,finalizarExamenSesion}`.
  2. Corregir el fallo fatal detectado en `PLA-162` al generar PDF en `ReconocimientosStudioController::descargarKardexEstudiante` (`descifrarClave` / `renderizarPdfProtegido`).
  3. Integrar la plantilla editable y configuración del **Verificador Oficial de Documentos QR** (`VERIFICADOR_OFICIAL` + `sp_doc_guardar_qr_portal_config` -> `vw_doc_qr_portal_config`) dentro del Estudio Unificado de Plantillas en `main-content`, gobernada por los 4 permisos atómicos `document_templates.{view,create_edit,publish,delete}`.
  4. Cubrir la brecha de pruebas automatizadas y destructivas de `PLA-160`, `PLA-161`, `PLA-162` y `SPEC-002`.

## 2. Matriz de Cascada (7 Capas — `00-orquestador-maestro.md` §6)
| Capa | Impacto Quirúrgico |
| :--- | :--- |
| **1. Entidad / BD / Contratos (`11`)** | Sin `ALTER TABLE`; semillas reversibles en `cat_permisos` (4 permisos `document_templates.*`), `rol_permisos`, `cat_tipos_documento_expedido` (`VERIFICADOR_OFICIAL`), `cat_campos_dinamicos` (3 tokens de verificación) y `doc_plantillas` (`PLT-ITNN-2027-VRF-OF001`). Contrato `CD-005` pasa a `v1.1.0`. |
| **2. `fn_*` / `sp_*` (`02`)** | Creación reversible de `sp_doc_guardar_qr_portal_config` sobre `doc_qr_portal_config` (`DEFAULT_ITNN`). |
| **3. `vw_*`** | Consumo de `vw_doc_qr_portal_config`, `vw_doc_plantillas`, `vw_verificacion_publica_documentos` y `vw_rbac_rol_permisos`. |
| **4. Backend (`03`)** | `api/routes/api.php` (`410 Gone` en `/api/examen/*` y `/api/evaluador/*`), `api/routes/web.php`, `PreferenciaUsuarioController.php` (titularidad `OWN`), `ReconocimientosStudioController.php` (RBAC granular, bugfix Kárdex PDF y endpoints `verificador-config`), `QrVerificationController.php` (hidratación desde `vw_doc_qr_portal_config` + constancia oficial HTML). |
| **5. Formularios / Estudio (`10`)** | Pestaña `Verificador Oficial QR` en `seccion_plantillas_documentos.blade.php` + `estudio-plantillas-unificado.js`, controles sujetos a `permisos_plantillas` y alerta de cambios sin guardar al volver al catálogo. |
| **6. Vistas / CSP / Versión UI (`09`)** | `publico/verificar_documento.blade.php` y `verificar-documento-v34.css` 100 % CSP-safe (`0` inline JS/CSS, `0` `.innerHTML`, `0` exposición de CURP/DRM). Versión en `09` sube a `v1.1.0`. |
| **7. RBAC + ABAC y QA (`05`)** | Permisos `document_templates.{view,create_edit,publish,delete}` validados en backend (`403`) y 3 nuevas suites Feature (`Pla160*`, `Pla161*`, `Pla162YSpec002*`). |

## 3. Pronto Cuando (Criterios Binarios Sí / No)
- [x] **Criterio 1 (Clausura Legacy y Titularidad `OWN`):** `/api/examen/*` y `/api/evaluador/*` responden `410 Gone`, y `POST /dashboard/examen/{guardar-respuesta,finalizar}` rechaza con `403` a `SUPER_ADMIN`/`DOC_EVAL` cuando intentan responder o cerrar el examen de otro sustentante real.
- [x] **Criterio 2 (Bugfix Kárdex PDF y Aislamiento CURP `PLA-162`):** `GET /api/reconocimientos/v34/kardex-estudiante/{curp?}` genera tanto HTML (`?html=1`) como PDF protegido (`application/pdf`) sin error de método indefinido y bloquea con `403` el acceso cruzado entre alumnos (`ALUM`).
- [x] **Criterio 3 (RBAC Granular `document_templates.*`):** Los 4 permisos existen en `cat_permisos` y `ReconocimientosStudioController` distingue lectura (`view`), edición/clonación (`create_edit`), publicación/activación (`publish`) y desactivación (`delete`) devolviendo `403` cuando falta el permiso requerido.
- [x] **Criterio 4 (Editor y Portal del Verificador Oficial QR):** Existe la plantilla activa `VERIFICADOR_OFICIAL` en el Estudio Unificado (`data-lib-cat="VERIFICADOR"`), `sp_doc_guardar_qr_portal_config` actualiza `doc_qr_portal_config`, y `/verificar-documento/{folio?}` refleja la configuración y expide comprobante sin exponer jamás `CURP` ni claves DRM.
- [x] **Criterio 5 (Suites QA `PLA-160`, `PLA-161`, `PLA-162` y `AccesoDatosSpOnlyTest`):** Todas las nuevas suites Feature y `AccesoDatosSpOnlyTest` pasan al 100 % en verde.
- [x] **Validación Independiente (`08-validador-cumplimiento.md`):** Veredicto `CUMPLE` en formato REA.
- [x] **Mapas Vivos actualizados:** `01`, `02`, `03`, `04`, `05`, `08`, `09` (`v1.1.0`), `10` (`CD-005 v1.1.0`) y `00_SESION_ACTIVA.md` al día.

## 4. Cierre REA (Evidencia · Mapa · Límites · Desconocidos)
- **Evidencia:** Migración `2026_12_08_000164` aplicada (`355ms`); `retoiguana:auditar-acceso-datos = 0`; `AccesoDatosSpOnlyTest` (`2/2 PASS`), `Pla159*Test` (`7/7 PASS`), `Spec002*Test` (`6/6 PASS`, 15 tests / 187 assertions totales); veredicto independiente Agente `08`: **`CUMPLE`**.
- **Mapa:** 10 archivos modificados + 1 migración + 1 suite Feature; zonas protegidas `landing-home` y `login-home` intactas; UI `v1.1.0` y contrato `CD-005 v1.1.0` registrados.
- **Límites:** Validación interactiva en navegador CDP (`9222`) y carga `k6` reservadas para fases visuales/carga posteriores.
- **Desconocidos:** Pendiente push de rama `dev` a `origin/dev` tras completar inicio de sesión OAuth de `jfcaslom` en GitHub.
