# PLA-117 — Reestructuración Integral conforme a `Reto iguana mision instinto.pdf`, `docs/main`, Convocatorias, Identidad ITNN, Plantillas Inmutables y Eliminación de Auto Pre-Registro

- **Plan:** PLA-117
- **Fecha:** 2026-11-10
- **Estado:** Completado (100% Verde — 529/529 pruebas, 7,678 aserciones)
- **Metodología:** `/idea-to-prompt` (6 pilares) + Elephant–Goldfish Model (`egm-design` / `egm-codebase-details`) + Harness² (`Propose–Probe–Compose`)
- **Documento Fuente de Verdad:** [`docs/teki/Reto iguana mision instinto.pdf`](../docs/teki/Reto%20iguana%20mision%20instinto.pdf)

---

## 1. Contexto
Tras la optimización de concurrencia y *Misión Instinto* (PLA-116), persistían desalineaciones estructurales críticas respecto al documento oficial *Reto iguana mision instinto.pdf* y la maqueta [`docs/main`](../docs/main):
1. El código seguía exponiendo flujos y CTAs públicos de **auto pre-registro estudiantil** (`/registro`, `/api/registro`, hack `Pre-Registro 2027` en Login), contraviniendo la regla oficial de que cada participante es inscrito directamente por su Plantel EMS.
2. El Landing Home y Footer contenían datos institucionales de contacto y redes sociales fijos en Blade en lugar de alimentarse al 100% de las tablas normalizadas (`perfil_institucional_itnn`, `perfil_telefonos_contacto`, `perfil_redes_sociales`, `institucional_recursos_graficos`, `historial_directores_itnn`).
3. No existía interfaz/endpoints unificados para crear nuevas convocatorias con sus fases/cronograma/plantillas, activarlas dinámicamente en el portal público ni versionar plantillas oficiales de constancias, diplomas y oficios conservando su historial inmutable (`R-PLANTILLA-1`).
4. `AsignadorExamenService` contaba con un fallback potencial fuera de subsistema cuando no existían reactivos suficientes, y `PlantelesEmsController` conservaba una clave temporal fija (`P@55word&2027`) en altas de docentes.

## 2. Arquitectura e Implementación Ejecutada

### Base de Datos y Procedimientos Almacenados (SP-Only 5FN)
- **Migración `2026_11_10_000111_convocatorias_plantillas_itnn_y_flujo_pdf_pla117.php`**:
  - Catálogo `cat_tipos_documento_expedido` ampliado con `OFICIO_COMISION` y `PREMIO_ESTATAL`.
  - Versionado e inmutabilidad en `plantillas_reconocimientos` (`version`, `codigo_plantilla_origen`, `curp_autor`, trigger `trg_plantillas_inmutabilidad_bu`, SP `sp_guardar_plantilla_documento` y `sp_expedir_documento_foliado` validando `activo = 1`).
  - Vistas `vw_convocatorias_catalogo`, `vw_plantillas_reconocimientos_catalogo`, `vw_documentos_expedidos_detalle`.
  - Procedimientos `sp_crear_convocatoria` y `sp_activar_convocatoria`.
  - Entidad histórica dedicada `historial_directores_itnn`, `vw_perfil_institucional_completo`, `vw_perfil_institucional_publico`, `sp_registrar_director_itnn_historico`, `sp_agregar_telefono_institucional`, `sp_eliminar_telefono_institucional`, `sp_guardar_red_social_institucional`, `sp_eliminar_red_social_institucional`.
  - Módulo RBAC `'plantillas-documentos'` en `cat_modulos` y SP `sp_inscribir_alumno_institucional`.
- **Migración `2026_11_10_000112_vistas_lectura_identidad_y_plantillas_pla117.php`**:
  - Vistas de lectura `vw_perfil_telefonos_contacto`, `vw_perfil_redes_sociales`, `vw_institucional_recursos_graficos`, `vw_historial_directores_itnn`, `vw_cat_tipos_documento_expedido`, `vw_cat_tipos_telefono` y `vw_cat_redes_sociales`.
- **Migración `2026_11_10_000113_reparar_sp_inscribir_alumno_y_campos_pla117.php`**:
  - Corrección en `sp_inscribir_alumno_institucional` para operar con las columnas reales de `historial_alumnos_plantel` (`fecha_fin IS NULL`) y `cuentas_acceso` (respetando la columna generada `email` y `metodo_autenticacion = 'CREDENCIALES'`).

### Controladores, Servicios y Seguridad
- [`AuthController`](../api/app/Http/Controllers/AuthController.php), [`routes/web.php`](../api/routes/web.php) y [`registro_restringido.blade.php`](../api/resources/views/paginas/registro_restringido.blade.php): bloqueo total HTTP `403` del auto pre-registro público (`GET /registro` y `POST /api/registro`).
- [`PreRegistroExportController`](../api/app/Http/Controllers/PreRegistroExportController.php): protegido con `auth` + `autorizarYScopear()` (401/403 + aislamiento por plantel para roles EMS).
- [`PerfilInstitucionalService`](../api/app/Services/PerfilInstitucionalService.php) y [`PerfilInstitucionalController`](../api/app/Http/Controllers/PerfilInstitucionalController.php): eliminación del bypass `X-User-Curp` en `resolverUsuario()`, gestión CRUD SP-Only de teléfonos, redes sociales y relevo histórico de Director ITNN, más invalidación automática de caché pública.
- [`FasesYDictamenesController`](../api/app/Http/Controllers/FasesYDictamenesController.php): creación, listado, activación de convocatorias, inscripción de planteles EMS y registro de auditoría atómica vía `AuditoriaAtomicaService::registrarEvento()`.
- [`PlantillasDocumentosController`](../api/app/Http/Controllers/PlantillasDocumentosController.php): gestión SP-Only de plantillas documentales versionadas e inmutables.
- [`ParticipantesInstitucionalesController`](../api/app/Http/Controllers/ParticipantesInstitucionalesController.php): alta individual, carga masiva CSV por Plantel EMS (`ABAC`), generación de tokens de activación y disparo controlado de [`AsignadorExamenService`](../api/app/Services/AsignadorExamenService.php) con exclusión estricta por plantel y cero fallback entre subsistemas.
- [`PlantelesEmsController`](../api/app/Http/Controllers/PlantelesEmsController.php): eliminación de contraseña temporal fija `P@55word&2027` reemplazándola por `Str::password(16)` + enlace de activación seguro.
- [`PsicometricoEstudianteController`](../api/app/Http/Controllers/PsicometricoEstudianteController.php): resolución dinámica de la convocatoria vigente y plantilla activa sin hardcodes `'CONV2027'`/`'PLANTILLA-PART-RI2027'`.
- [`ActivarCuenta`](../api/app/Livewire/ActivarCuenta.php): redirección directa de `ALUM` tras activar cuenta hacia `/dashboard/admin?modulo=mision-instinto`.

### Interfaz `docs/main`, Portal DB-Driven y Módulos del Dashboard
- [`AppServiceProvider`](../api/app/Providers/AppServiceProvider.php), [`Inicio`](../api/app/Livewire/Paginas/Inicio.php), [`inicio.blade.php`](../api/resources/views/livewire/paginas/inicio.blade.php), [`app.blade.php`](../api/resources/views/components/layouts/app.blade.php), [`footer-institucional.blade.php`](../api/resources/views/partials/footer-institucional.blade.php), [`redes-sticky.blade.php`](../api/resources/views/partials/redes-sticky.blade.php): portal alimentado dinámicamente desde BD (`convocatoria`, `ejes`, `telefonos`, `redes`, `recursos`, `perfil`) sin CTAs de auto pre-registro ni hack oculto en [`login_plataforma.blade.php`](../api/resources/views/auth/login_plataforma.blade.php).
- [`dashboard-sidebar.blade.php`](../api/resources/views/partials/dashboard-sidebar.blade.php), [`modulo_dinamico.blade.php`](../api/resources/views/dashboard/modulos/modulo_dinamico.blade.php): nuevo módulo `'plantillas-documentos'` (`seccion_plantillas_documentos.blade.php`).
- [`seccion_fases_convocatoria.blade.php`](../api/resources/views/dashboard/modulos/seccion_fases_convocatoria.blade.php): selector multi-convocatoria, modal "Nueva Convocatoria", botón de publicación inmediata en Landing Home e incorporación de planteles EMS.
- [`formulario.blade.php`](../api/resources/views/dashboard/perfil_institucional/formulario.blade.php): gestores en vivo de múltiples teléfonos, redes sociales y relevo/historial de Directores ITNN.
- [`seccion_alumnos.blade.php`](../api/resources/views/dashboard/modulos/seccion_alumnos.blade.php): modales ergonómicos de "Registrar Participante" y "Carga Masiva CSV" con descarga de plantilla de ejemplo y botón por fila para generar examen cronometrado.

## 3. Verificación Adversarial (`AdversarialIntegridadNegocioPla117Test`)
Suite diseñada para inducir al error (`401`, `403`, `422`, `QueryException` por trigger `R-PLANTILLA-1`, `DomainException` en `AsignadorExamenService` sin fallback entre subsistemas ni mezcla del mismo plantel, CSV mixto con filas válidas e inválidas y validación ABAC).

