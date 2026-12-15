# Mapa Vivo de Reglas RBAC + ABAC

> **Prohibición estricta:** `exam_answers.update` nunca debe habilitarse. Toda autorización se valida en backend (Rol + Vigencia + Ámbito ABAC + Bitácora inmutable).
> **Línea Base Auditada:** `[2026-12-08 | PLAN-000]` sobre `cat_roles` (26), `cat_permisos` (46), `rol_permisos` (299), `RbacAutorizacionService.php` y Middlewares HTTP.

---

## 1. Verificación Forense de `exam_answers.update` e Inmutabilidad de Respuestas
- **Catálogo y Código (`exam_answers.update`):** **`0` ocurrencias** en `cat_permisos`, migraciones, rutas y controladores. El sustentante únicamente posee `examenes.present` (ámbito `OWN`).
- **Doble Candado Activo en Motor 5NF (`USR-06`):**
  1. **Backend (`SandboxExamenApiV1Controller::responderReactivo` y `ExamenCronometradoService::guardarRespuesta`):** Solo acepta `CALL sp_guardar_respuesta_examen` mientras `codigo_estado = 'INIC'` y dentro del reloj del servidor (`409 USR-06` / `422 USR-03` al cerrar o expirar).
  2. **Base de Datos (`trg_respuestas_alumnos_bloqueo_insert` y `trg_respuestas_alumnos_bloqueo_update` en `respuestas_alumnos`):** Lanza `SIGNAL SQLSTATE '45000' ('USR-06: Examen cerrado o expirado; respuestas inmutables.')` si `fecha_finalizacion IS NOT NULL` o `codigo_estado IN ('ENTR','EVAL','EXPI')`.
- **Vectores Residuales Resueltos `[2026-12-08 | SPEC-002]`:**
  - **[RESUELTO]** Rutas legacy `/api/examen/*` y `/api/evaluador/*` (`EvaluatorController::reabrirExamen` y `calificar`) clausuradas con HTTP `410 Gone` (`LEGACY_ROUTE_RETIRED`); `/dashboard/{examen,evaluador}` redirigen a `/dashboard/admin`.
  - **[RESUELTO]** `PreferenciaUsuarioController::{guardarRespuestaExamen,finalizarExamenSesion}` eliminó la exención de roles administrativos/evaluadores y exige titularidad estricta `OWN` sobre `vw_examenes_asignados` (`403` ante terceros).
  - **[NUEVO RBAC `SPEC-002`]** 4 permisos atómicos `document_templates.{view,create_edit,publish,delete}` activos en `cat_permisos` (`50` permisos totales) y aplicados en `ReconocimientosStudioController` + `esPermisoDeEscritura()` de `RbacAutorizacionService`. *(Regla crítica: `reconocimientos.ver` es para alumnos consultando sus propios diplomas y NUNCA da acceso al catálogo administrativo de plantillas).*

---

## 2. Matriz Oficial de Roles (`26 cat_roles`) y Ámbitos ABAC (`6 cat_ambitos_acceso`)

| Rol Canónico (Aliases) | Jerarquía | Ámbito ABAC | Permisos Clave (`cat_permisos` / Módulos) | Restricciones Estrictas (Anti-IDOR y Negocio) |
| :--- | :---: | :---: | :--- | :--- |
| `SUPER_ADMIN` (`ADM`) | `100` | `GLOBAL` | Todos los 46 permisos (`roles.manage`, `usuarios.manage`, `convocatorias.manage`, `planteles.manage`, `reconocimientos.*` incl. `drm_consultar`, `publications.combos.manage`, Simulador de Perfiles). | En Modo Simulación (`rbac_modo_simulacion_readonly`) `RoleMiddleware` y `RbacPermissionMiddleware` bloquean todo `POST/PUT/PATCH/DELETE` (`403`). No se puede desactivar al último `SUPER_ADMIN`. |
| `DIR_ITNN` | `90` | `INSTITUTION` (`18DIT0005W`) | Supervisión total ITNN, `diplomas.issue`, `reconocimientos.*` (incl. `drm_consultar`), `publications.combos.manage`, `publications.publish_landing`, sustitución de directores EMS. | No inicia Simulador de Perfiles; cuentas canónicas ITNN protegidas contra `DELETE` por `trg_cuentas_acceso_proteger_canonicos_del`. |
| `SUB_ACAD` | `85` | `INSTITUTION` (`18DIT0005W`) | `evaluadores.validate`, `resultados.approve`, `dictamenes.approve`, `reprogramaciones.approve`, `reconocimientos.{ver,disenar,emitir,rectificar}`, `publications.publish_landing`, consolidación de ranking y auditoría forense. | **Sin** `reconocimientos.drm_consultar` ni `publications.combos.manage`. |
| `SUB_ADM` / `SUB_PLAN` | `85` | `INSTITUTION` (`18DIT0005W`) | Métricas institucionales, auditoría (`SUB_ADM`), cobertura/convenios EMS (`SUB_PLAN`), estado situacional y publicaciones departamentales. | Sin acceso a banco de reactivos, calificación de sustentantes, claves DRM ni gestión RBAC. |
| `DPTO_ACAD` | `75` | `INSTITUTION` (`18DIT0005W`) | `reactivos.view`, `reactivos.criticos` ($\ge 75\%$), `resultados.view`, `iq_riasec.view`, `ventanas.manage`, diseño en Estudio Visual v3.4 y rúbricas/dictámenes. | Sin consulta de clave DRM, sin publicación directa en `landing-home` (salvo asignación explícita) ni `roles.manage`. |
| `COMITE_CB` | `70` | `INSTITUTION` | Elaboración, revisión y dictamen colegiado en banco de reactivos STEM, `reactivos.criticos`, reporte pedagógico y supervisión de resultados. | Sin administración RBAC, sin gestión de combos maestros ni claves DRM. |
| `DPTO_VINC` | `70` | `INSTITUTION` (`18DIT0005W`) | `planteles.view`, sustitución de directores EMS, gestión de coordinadores, cobertura/convenios, Estudio Visual v3.4 y reconocimientos por plantel. | Sin acceso al banco de reactivos ni calificación académica. |
| `DPTO_PLAN` | `70` | `AGGREGATE` | `alumnos.export`, `metricas.view`, `egresados.view`, analítica agregada por subsistema y conversión vocacional. | Solo lectura estadística agregada; sin edición académica ni emisión DRM. |
| `DPTO_ESC`, `DPTO_ING`, `DPTO_PPP`, `DPTO_DEP`, `DPTO_FIN`, `DPTO_RH`, `DPTO_MAT` | `70` | `INSTITUTION` (`18DIT0005W`) | Módulos operativos acotados (`DPTO_ESC` incluye `estudiantes`, `egresados.manage`, `plantillas-documentos` y `reconocimientos-plantel`). | Confinados a su mapa modular en `RbacAutorizacionService::puedeAccederModulo`. |
| `DIR_EMS` (`DIR_PLANT`) | `60` | `SCHOOL` (`clave_plantel`) | `alumnos.view_school`, `docentes.view`, `resultados.view`, `iq_riasec.view`, `reprogramaciones.request`, validación de inscripciones, alta de coordinadores/docentes de su plantel y descarga de reconocimientos de su escuela. | **Anti-IDOR `SCHOOL`:** HTTP `403` + `BLOQUEO_IDOR_PLANTEL` en bitácora ante cualquier otro `clave_plantel`. Solo asigna roles con `jerarquia < 60`. **Sin acceso al banco de reactivos real.** |
| `COORD_EMS` (`COORD`) | `55` | `SCHOOL` (`clave_plantel`) | Pre-registro/importación CSV y validación de alumnos de su plantel, gestión de docentes locales, horarios/reprogramaciones y reconocimientos del plantel. | Prohibido gestionar ejes temáticos (`ROLES_SIN_FACULTAD_EJES`), prohibido escalar privilegios ($\ge 55$) y aislado a su `clave_plantel`. |
| `DOC_EVAL` | `50` | `AXIS` (`usuario_ejes`) | `reactivos.view`, `reactivos.review`, `resultados.evaluate` exclusivamente en sus ejes asignados. | **Exclusión Estricta por Plantel** (PHP `PLT-05` + `trg_validar_exclusion_plantel_evaluador`): bloqueado (`403` + `BLOQUEO_EXCLUSION_PLANTEL`) frente a sustentantes de su mismo `clave_plantel`. |
| `DOC_EMS` | `50` | `AXIS` / `SCHOOL` | Propuesta de reactivos con autoría completa (`curp_autor`, `clave_plantel_autor`, `codigo_subsistema_autor`) y consulta de resultados/reporte pedagógico de su plantel. | Sus reactivos jamás se ensamblan en exámenes de alumnos de su mismo plantel. |
| `DOC_ORIENT` | `50` | `SCHOOL` (`clave_plantel`) | `orientador.view` (perfil no etiquetador de fortalezas/arquetipos grupales e individuales de su plantel) y seguimiento vocacional. | Sujeto a consentimiento LGPDPPSO (`perfil_consentimiento`); sin acceso a banco STEM. |
| `DOC_ASESOR` | `45` | `AXIS` / `SCHOOL` | Seguimiento de alumnos asesorados, simulacros y resultados publicados de su plantel. | Sin facultad sobre ejes, inscripciones, banco de reactivos ni usuarios. |
| `ALUM` | `10` | `OWN` (`curp` propia) | `alumnos.view_own`, `examenes.present`, `resultados.view` (solo si `resultados_publicados = 1`), Misión Instinto, Pase Oficial y descarga de sus propios reconocimientos/Kárdex. | Prohibido editar nombre civil o matrícula; prohibido ver aciertos antes de publicación (`PLT-04`); **cero `exam_answers.update` (`USR-06`)**; aislamiento `OWN` absoluto (`403` ante otro CURP). |
