# PLA-158 — Integración Total en Dashboard del Motor Documental y Estudio Visual de Plantillas v3.4, Editor de Publicaciones/Combo/Mensajería Privada, Portales de Reconocimientos y Visibilidad RBAC de Privilegios de SuperAdmin

**Fecha:** 2026-12-07
**Estado:** En Ejecución
**Alcance:** Exclusivo Reto Iguana ITNN (cero módulos InnovaTec; zonas inmutables `/login` y `landing-home` intactas)
**Habilidades activadas:** `idea-to-prompt` (6 Pilares), `harness2` (Propose–Probe–Compose), `gitnexus-impact-analysis`.

---

## 1. Diagnóstico de Causa Raíz (Propose — Harness²)

1. **Editor de Plantillas Oficiales v3.4 (`Ajustes -> Plantillas Oficiales` / `modulo=plantillas-documentos`) desconectado e incompleto en la experiencia SPA del Dashboard:**
   - `modulo_dinamico.blade.php` (línea 75) seguía cargando la vista legacy PLA-151 (`seccion_plantillas_documentos.blade.php`) sobre `vw_plantillas_reconocimientos_catalogo`, dejando a `doc_plantillas` vacía (`0` registros frente a `7` plantillas institucionales legacy).
   - El Estudio Visual WYSIWYG v3.4 (`estudio_visual_v34.blade.php` + `estudio-visual-v34.js`) solo vivía en una ruta externa `/dashboard/reconocimientos/estudio` sin integración nativa con pestañas acopladas `.bs-tabs-coupled` en el Dashboard para gestionar el ciclo completo exigido en `A01`–`A04` y `docs/genenerador de reconocimientos/`:
     1. **Biblioteca Oficial y Versionado v3.4** (`doc_plantillas`, `doc_plantillas_versiones`, clonación con nueva credencial DRM, congelamiento HTTP 423 y consulta auditada de clave propietaria DRM para `SUPER_ADMIN`/`ADM`/`DIR_ITNN`).
     2. **Estudio Visual WYSIWYG Milimétrico v3.4 Integrado + Modo Pantalla Completa** (hoja en mm `Carta`/`Oficio`/`A4`/`Tabloide` H/V, cuadrícula 2 mm, guías 12 mm, conmutador en vivo `{{Variables}} / Datos Reales`, 5 pestañas Ribbon, 17 fuentes, formato individual por token `span.dyn-token`, `table_block` con `border_mode: none/all/outer/inner/horizontal`, selector de 1 a 4 autoridades firmantes `doc_plantilla_firmantes`, auditoría Pre-Flight + *Optimizar Todo*, Vista Previa Sandbox, Exportación PDF DRM AES-256 `qpdf` + `gs` y HTML Protegido Offline).
     3. **Asignación a Convocatoria y Firmantes (1 a 4)** (`doc_convocatoria_plantillas` + `doc_plantilla_firmantes`).
     4. **Emisor Atómico por Lotes, Libro Maestro (25 Reg/Hoja) y Actas de Rectificación** (`doc_lotes_emision`, `doc_libro_maestro_hojas`, `doc_emisiones_reconocimientos`, `doc_actas_rectificacion`).
     5. **Verificador QR Oficial Integrado** (`vw_verificacion_publica_documentos`) y **Portales de Destinatarios** (`Mi Reconocimiento` para `ALUM` y `Reconocimientos del Plantel` para `DIR_EMS`/`COORD_EMS` con descarga firmada TTL 5 min).

2. **Privilegios de Publicaciones de SuperAdmin invisibles y Editor de Publicaciones, Plantillas Combo y Mensajería Privada (`B01`–`B07`) ausente del Dashboard SPA:**
   - **Catálogo de Módulos (`cat_modulos` / `vw_cat_modulos_activos`)**: No existían los códigos `publicaciones` ni `reconocimientos-plantel`, provocando `HTTP 404 Módulo no encontrado` en `PreferenciaUsuarioController::cargarModulo()`.
   - **Menú Lateral (`dashboard-sidebar.blade.php`) y Despachador SPA (`modulo_dinamico.blade.php`)**: No existía entrada de menú para **Publicaciones y Mensajería** (`modulo=publicaciones`) en `SUPER_ADMIN`/`ADM`, `DIR_ITNN`, `SUB_ACAD`, `DPTO_VINC`, `DPTO_ACAD`, `DPTO_PLAN`, ni existía `@elseif($modulo === 'publicaciones')` en `modulo_dinamico.blade.php`.
   - **Brechas RBAC (`rol_permisos`, `RbacAutorizacionService`, `PublicacionesComboController`, `ReconocimientosStudioController`)**:
     - Las cuentas canónicas de Super Administrador usan tanto `ADM` (`ADMI010101HNNSXX01`) como `SUPER_ADMIN` (`ITNN000101HNNSAD00`). A `ADM` le faltaba `publications.combos.manage` en `rol_permisos` y en `PublicacionesComboController::ROLES_COMBOS`, así como en `ReconocimientosStudioController::puedeConsultarDrm()` y `puedeRectificar()`.
     - Los 5 permisos `reconocimientos.*` tenían `0` roles asignados en `rol_permisos` (`roles_asignados_csv = null`).
     - `RbacAutorizacionService::obtenerPermisosCatalogoFilas()` forzaba `strtolower($modulo)` mientras `cat_permisos` tenía `PUBLICACIONES` y `RECONOCIMIENTOS` en mayúsculas, rompiendo el filtro por módulo, y la caché `CacheInstitucionalService::NS_RBAC` conservaba instantáneas previas.
     - En **Mi Perfil** (`seccion_perfil.blade.php`) no se mostraba el panel legible de **Facultades y Privilegios Activos** del perfil (incluyendo Publicaciones, Plantillas Combo, Mensajería Privada y Motor Documental v3.4).
   - **Fidelidad funcional con `B07_Prototipo_Editor_Publicaciones_Reto_Iguana.html` y puente con `Comunicados` / `Rankings`**:
     - `seccion_comunicados.blade.php` no mostraba las publicaciones segmentadas de `pub_publicaciones` (`pubs=0`) ni ofrecía botón directo al Editor de Publicaciones para perfiles autorizados.
     - El Editor de Publicaciones debe vivir integrado en `modulo=publicaciones` con pestañas acopladas `.bs-tabs-coupled` (1. *Editor Cero Diseño y Multimedia*, 2. *Vista Previa Multicanal: Miniatura Portada + Vista Completa + Correo Privado CID*, 3. *Gestión Editorial y Gobernanza*, 4. *Plantillas en Combo Oficiales*, 5. *Bandeja de Salida de Correo*), además de conectar el motor de Rankings de 5 niveles de Bloque C en `modulo=rankings`.

---

## 2. Prompt de Ingeniería Optimizado (`idea-to-prompt` — Arquitectura de 6 Pilares)

### Pilar 1: Persona & Technical Role
Actúa como **Arquitecto Principal Laravel 13 / MariaDB 5NF (SP-Only) e Ingeniero Senior Frontend CSP-Safe**. Ejecuta una integración quirúrgica, defensiva y de cero regresiones que conecte de extremo a extremo en el Dashboard SPA tanto el **Motor Unificado de Documentos Oficiales y Reconocimientos v3.4** como el **Editor de Publicaciones, Plantillas en Combo y Mensajería Privada**, asegurando visibilidad total de privilegios RBAC para `SUPER_ADMIN` / `ADM` y demás roles institucionales conforme a `A01`–`A04` y `B01`–`B07`.

### Pilar 2: Technical Context & File Targets
- **Migración Aditiva SP-Only / View-Only:**
  - `api/database/migrations/2026_12_07_000159_pla158_integracion_modulos_rbac_semillas_plantillas_y_publicaciones.php`
- **Servicios y Controladores Backend (`declare(strict_types=1);`):**
  - `api/app/Services/Rbac/RbacAutorizacionService.php`
  - `api/app/Http/Controllers/PreferenciaUsuarioController.php`
  - `api/app/Http/Controllers/ReconocimientosStudioController.php`
  - `api/app/Http/Controllers/PublicacionesComboController.php`
  - `api/routes/publicaciones_v34.php`
- **Vistas Blade del Dashboard SPA y Estudio:**
  - `api/resources/views/layouts/dashboard.blade.php`
  - `api/resources/views/partials/dashboard-sidebar.blade.php`
  - `api/resources/views/dashboard/modulos/modulo_dinamico.blade.php`
  - `api/resources/views/dashboard/modulos/seccion_plantillas_documentos.blade.php`
  - `api/resources/views/reconocimientos/estudio_visual_v34.blade.php`
  - `api/resources/views/dashboard/modulos/seccion_reconocimiento_alumno.blade.php`
  - `api/resources/views/dashboard/modulos/seccion_reconocimientos_plantel.blade.php`
  - `api/resources/views/dashboard/modulos/seccion_publicaciones_combo.blade.php`
  - `api/resources/views/publicaciones/editor_publicaciones_v34.blade.php`
  - `api/resources/views/dashboard/modulos/seccion_comunicados.blade.php`
  - `api/resources/views/dashboard/modulos/seccion_perfil.blade.php`
  - `api/resources/views/dashboard/modulos/seccion_resultados.blade.php`
- **Activos CSS/JS Modulares CSP-Safe:**
  - `api/public/css/estudio-visual-v34.css`
  - `api/public/js/modulos/estudio-visual-v34.js`
  - `api/public/css/publicaciones-v34.css`
  - `api/public/js/modulos/publicaciones-v34.js`
- **Zonas Estrictamente Intocables:**
  - `api/resources/views/auth/login_plataforma.blade.php`, `LoginWebController.php`, `auth-portal.js`, `theme-boot.js`, layout visual de `landing-home` y cuentas canónicas existentes.

### Pilar 3: Concrete Requirements & Data Flow
1. **Migración `000159` (Catálogos, Permisos RBAC y Semillas Iniciales Realistas):**
   - Registrar en `cat_modulos` los módulos activos `publicaciones` (*Publicaciones, Combos y Mensajería Institucional*) y `reconocimientos-plantel` (*Reconocimientos Emitidos del Plantel*).
   - Asignar en `rol_permisos` `publications.combos.manage` también a `ADM`, y asignar los 5 permisos `reconocimientos.*` según matriz oficial (`SUPER_ADMIN`, `ADM`, `DIR_ITNN` con los 5 incluido `reconocimientos.drm_consultar`; `SUB_ACAD` con `ver`, `disenar`, `emitir`, `rectificar`; `DPTO_ACAD` y `DPTO_VINC` con `ver`, `disenar`; `DIR_EMS`, `COORD_EMS`, `DOC_EMS`, `DOC_EVAL`, `ALUM` con `reconocimientos.ver`).
   - Sembrar en `doc_plantillas`, `doc_plantilla_firmantes`, `doc_plantillas_versiones` y `doc_convocatoria_plantillas` las plantillas oficiales v3.4 iniciales (migradas/homologadas desde las 7 plantillas institucionales: *Reconocimiento Institucional de Participación*, *Diploma de Honor — Ganador por Plantel*, *Diploma de Honor — Ganador por Subsistema*, *Galardón Estatal Absoluto Reto Iguana*, *Constancia Docente Asesor / Evaluador*, *Pase Oficial de Acreditación*, *Oficio / Carta Institucional ITNN*) con credenciales DRM AES-256 reales generadas por `DrmPasswordService`, versión congelada `v1` publicada y asignada a `CONV2027` para que la Biblioteca, el Estudio Visual y el Emisor de Lotes operen desde el primer segundo.
   - Sembrar 3 publicaciones institucionales oficiales en `pub_publicaciones` (vinculadas a `pub_plantillas_combo`) para que el feed de `Comunicados` y la `Gestión Editorial` inicien con datos reales coherentes.
2. **RBAC y Visibilidad de Privilegios del SuperAdmin:**
   - Corregir `RbacAutorizacionService::obtenerPermisosCatalogoFilas()` con comparación case-insensitive sobre `modulo`, actualizar `puedeAccederModulo()` para `publicaciones` y `reconocimientos-plantel`, homologar `ADM` junto a `SUPER_ADMIN` en `PublicacionesComboController` y `ReconocimientosStudioController`, e invalidar la caché `NS_RBAC` / `NS_CATALOGOS`.
   - Agregar en `seccion_perfil.blade.php` una pestaña acoplada **Mis Privilegios y Facultades** que muestre de forma clara, agrupada por dominio en español y sin exponer códigos crudos de BD, todas las capacidades activas del usuario (destacando para SuperAdmin: *Publicaciones Institucionales, Plantillas en Combo y Mensajería Privada*, *Diseño y Emisión de Reconocimientos Oficiales v3.4 y Claves DRM*, *Gobernanza de Roles y Usuarios*, etc.).
3. **Integración End-to-End del Motor Documental y Editor de Plantillas v3.4 (`modulo=plantillas-documentos`):**
   - Reemplazar la vista legacy de `seccion_plantillas_documentos.blade.php` por la suite integrada v3.4 con `.bs-tabs-coupled`:
     - **Tab 1 — Biblioteca y Versiones v3.4**: Tarjetas/tabla de plantillas `doc_plantillas`, estado (`Activa` / `Congelada`), versión actual, botones *Editar en Estudio Integrado*, *Pantalla Completa*, *Clonar*, *Publicar Versión Congelada* y *Consultar Clave DRM Auditada* (solo `SUPER_ADMIN`/`ADM`/`DIR_ITNN`).
     - **Tab 2 — Estudio Visual WYSIWYG v3.4 Integrado**: Mesa milimétrica interactiva en vivo dentro del panel (con opción a pantalla completa), 5 pestañas Ribbon, 17 fuentes, cuadrícula 2 mm, márgenes seguros 12 mm, conmutador `Variables / Datos Reales`, bloques de texto, tablas configurables con o sin bordes, QR Nivel H, firmas (1 a 4 autoridades), formato por token individual, auditoría Pre-Flight + *Optimizar Todo*, Vista Previa Sandbox, *Exportar PDF DRM AES-256* y *Exportar HTML Offline*.
     - **Tab 3 — Asignación a Convocatoria y Firmantes (1 a 4)**: Configuración de 1 a 4 autoridades firmantes por plantilla (`PUT /api/reconocimientos/v34/plantillas/{id}/firmantes`) y asignación oficial de versión congelada por `(Convocatoria, Tipo de Documento, Eje)` + listado de asignaciones vigentes (`vw_doc_convocatoria_plantillas`).
     - **Tab 4 — Emisor por Lotes, Libro Maestro (25 Reg/Hoja) y Rectificación**: KPIs del Libro Maestro, formulario de emisión atómica por lote/plantel (`POST /api/reconocimientos/v34/lotes/emitir`), tabla de hojas del Libro Maestro, listado de emisiones oficiales con descarga firmada TTL 5 min, enlace de verificación QR y modal estándar para registrar **Acta de Rectificación Oficial** (`POST /api/reconocimientos/v34/emisiones/{id}/rectificar`).
   - Integrar además `vw_doc_emisiones_reconocimientos` en `seccion_reconocimiento_alumno.blade.php` (`ALUM`) y crear `seccion_reconocimientos_plantel.blade.php` (`modulo=reconocimientos-plantel` en el menú `Mi Escuela` para `DIR_EMS`/`COORD_EMS`).
4. **Integración End-to-End del Editor de Publicaciones, Plantillas Combo y Mensajería Privada (`modulo=publicaciones` + `comunicados`):**
   - Añadir **Publicaciones y Mensajería** (`modulo => 'publicaciones'`) en `dashboard-sidebar.blade.php` (para `SUPER_ADMIN`/`ADM`, `DIR_ITNN`, `SUB_ACAD`, `DPTO_VINC`, `DPTO_ACAD`, `DPTO_PLAN`) y despacharlo en `modulo_dinamico.blade.php` + `PreferenciaUsuarioController::cargarModulo()`.
   - Implementar `seccion_publicaciones_combo.blade.php` + evolución de `publicaciones-v34.js` / `publicaciones-v34.css` con `.bs-tabs-coupled` fiel a `B07`:
     - **Tab 1 — Editor Cero Diseño y Multimedia**: Tipo de publicación, Combo automático/seleccionable, Audiencia destino, selectores asistidos de objetivos (Subsistemas, Planteles EMS, Roles, Usuarios), barra de herramientas de formato CSP-safe (Negrita, Cursiva, Viñetas, Recuadro Destacado), carga real de imagen con marco y escala (`50%`, `75%`, `100%`), CTA opcional, *Guardar Borrador* y *Guardar y Publicar Directamente* (para aprobadores).
     - **Tab 2 — Vista Previa Multicanal en Vivo**: Miniatura/Carrusel de Portada (con indicador automático de regla de visibilidad en portada vs segmentación interna), Vista Completa con Encabezado/Pie bloqueados del Combo, y Plantilla de Correo Privado Institucional (CID).
     - **Tab 3 — Gestión Editorial y Gobernanza**: Listado filtrable con acciones *Cargar en Editor*, *Aprobar y Difundir*, *Cancelar Publicación*, y matriz visual de alcance por perfil.
     - **Tab 4 — Plantillas en Combo Oficiales** (visible/editable para `SUPER_ADMIN`/`ADM`/`DIR_ITNN`): Gestión de combos (`codigo_combo`, `nombre`, `tipo_publicacion_cod`, `estilo_miniatura_cod`, `color_acento_hex`).
     - **Tab 5 — Bandeja de Salida de Correo (`notification_outbox`)**: Trazabilidad de correos institucionales encolados/enviados.
   - Conectar `seccion_comunicados.blade.php` con el feed segmentado real de `PublicacionComboService` y botón directo *"Abrir Editor de Publicaciones y Mensajería"* para usuarios con privilegio editorial.
   - Conectar en `seccion_resultados.blade.php` (cuando `$modulo === 'rankings'`) el resumen oficial de los **5 Niveles de Ranking con Desempate Determinístico** (`vw_ranking_general_evento`, `vw_ranking_por_subsistema`, `vw_ranking_por_plantel`, `vw_ranking_por_eje`, `vw_ranking_equipos_escuela`) y acceso directo a emisión de reconocimientos para perfiles autorizados.

### Pilar 4: Explicit Negative Constraints & Prohibitions
- PROHIBIDO usar `AUTO_INCREMENT`, `ENUM`, `JSON_TABLE` o consultas directas a tablas base desde PHP (`AccesoDatosSpOnlyTest` deuda = `0`).
- PROHIBIDO usar `onclick=`, `onchange=`, scripts ejecutables inline o `.innerHTML` con datos de usuario (cumplimiento CSP estricto).
- PROHIBIDO exponer nombres de tablas, vistas (`vw_*`), procedimientos (`sp_*`), códigos crudos (`TODOS_PUBLICO`, `COMUNICADO_ACADEMICO`, `PLT-...` secretos DRM o `CURP` en verificaciones públicas) en etiquetas de usuario final (Regla #15).
- PROHIBIDO alterar `/login` (`login-home`), `landing-home`, ni implementar módulos de InnovaTec.

### Pilar 5: Error Handling, Resilience & Edge Cases
- Plantillas congeladas (`congelada = 1`) devuelven `HTTP 423 Locked` ante intentos de sobreescritura e invitan a clonar una nueva versión.
- En el Dashboard SPA, `estudio-visual-v34.js` y `publicaciones-v34.js` deben re-hidratarse de forma idempotente cada vez que se dispare `ri:modulo-cargado` sin duplicar listeners globales sobre `document` o `window`.
- Si una audiencia distinta a `TODOS_PUBLICO` intenta marcar `mostrar_en_landing_home`, tanto la UI como el servicio y el `CHECK` SQL lo bloquean limpiamente (`HTTP 422`).

### Pilar 6: Acceptance Criteria & Deterministic Verification
- `php -l` en todos los archivos PHP modificados y `node --check` en los módulos JS modificados.
- `php artisan migrate --force` sin errores en MariaDB 10.4.32.
- `php artisan retoiguana:publicar-tema --check` y `npm.cmd run build` exitosos.
- Suite nueva `api/tests/Feature/Pla158IntegracionEditorPlantillasPublicacionesYRbacTest.php` + suites de regresión `Pla157*`, `RetoIguanaDestructiveAuditTest`, `Pla156*`, `Pla155*`, `Pla154*`, `AccesoDatosSpOnlyTest` (0 violaciones) y `HomogeneizacionVisualConfiguracionTest` (8/8) 100% en verde.
