# Dashboard Modules (`api/resources/views/dashboard/modulos`)

## Overview
Asynchronous SPA module partials rendered by `DashboardModuloController::cargarModulo` into the institutional dashboard container (`#contenido-modulo-{modulo}`). These templates provide role-scoped tables, KPI cards, hot-edit modals, and analytical panels for students, EMS directors, coordinators, evaluators, and ITNN departments.

## Responsibility
- Route dynamic module slugs (`$modulo`) to their corresponding section partial or fallback state `[modulo_dinamico.blade.php:contenido-modulo]`.
- Render student rosters, coordinator ABAC validations (`CONF`, `OB`), and student profile edit modals `[seccion_alumnos.blade.php:tablaAlumnosInscritos]`.
- Display EMS plantel directories with multi-level geographic/subsystem filters, pagination, and plantel/director CRUD modals `[seccion_directorio_ems.blade.php:contenedorDirectorioEms]`.
- Provide hot-editing and filtering of STEM and psychometric (IQ/RIASEC) item banks `[seccion_banco_reactivos.blade.php:contenedorBancoReactivos]`.
- Render role-specific KPI dashboards, exam schedules, simulations, results, psychometric reports, audit ledgers, and user profile/avatar management.

## Interface
- `modulo_dinamico.blade.php`: Dispatcher template resolving `$modulo` against `$modulosMeta` and including the matching `dashboard.modulos.*` or `dashboard.perfil_institucional.formulario` partial `[modulo_dinamico.blade.php:contenido-modulo]`.
- `seccion_dashboard.blade.php`: Real-time KPI summary (`#dashboardStatsCards`, `#lastUsersBody`) for the main administrative view `[seccion_dashboard.blade.php:sec-dashboard]`.
- `seccion_alumnos.blade.php`: Enrolled student roster (`#tablaAlumnosInscritos`) with coordinator validation (`ejecutarValidacionCoordinador`) and modal editing (`abrirModalEditarAlumno`) `[seccion_alumnos.blade.php:tablaAlumnosInscritos]`.
- `seccion_aplicacion_fase1.blade.php`: Phase 1 basic sciences exam pre-check and honor code gateway linking to `route('examen.sala')` `[seccion_aplicacion_fase1.blade.php:acepto_honor]`.
- `seccion_auditoria_sistema.blade.php`: Immutable system audit log table displaying CURP, action, IP, and SHA-256 hash `[seccion_auditoria_sistema.blade.php:ri-table]`.
- `seccion_banco_reactivos.blade.php`: STEM and psychometric item bank manager (`#contenedorBancoReactivos`) with hot-edit modal (`#modalEdicionReactivo`) `[seccion_banco_reactivos.blade.php:contenedorBancoReactivos]`.
- `seccion_bases_oficiales.blade.php`: Official 2027 call guidelines, eligibility criteria, and downloadable poster link `[seccion_bases_oficiales.blade.php:ri-card]`.
- `seccion_comunicados.blade.php`: Official circulars and technical bulletins board `[seccion_comunicados.blade.php:ri-card]`.
- `seccion_conversion_vocacional.blade.php`: Vocational conversion funnel and RIASEC affinity table for ITNN engineering programs `[seccion_conversion_vocacional.blade.php:ri-table]`.
- `seccion_coordinadores.blade.php`: EMS coordinator directory (`#tablaCoordinadoresPlantel`) and designation modal (`#modalDesignarCoordinador`) `[seccion_coordinadores.blade.php:contenedorCoordinadores]`.
- `seccion_cronograma_hitos.blade.php`: Milestone schedule table for the 2027 olympiad `[seccion_cronograma_hitos.blade.php:ri-table]`.
- `seccion_departamentos_itnn.blade.php`: Specialized KPI panels for ITNN Vinculación, Planeación, Desarrollo Académico, and Subdirección Académica `[seccion_departamentos_itnn.blade.php:seccion-departamentos-itnn]`.
- `seccion_directorio_ems.blade.php`: National EMS plantel directory (`#contenedorDirectorioEms`) with cascading state/municipality/locality/subsystem filters and management modals `[seccion_directorio_ems.blade.php:contenedorDirectorioEms]`.
- `seccion_docentes_plantel.blade.php`: Plantel teacher and accredited evaluator roster (`#tablaDocentesPlantel`) `[seccion_docentes_plantel.blade.php:tablaDocentesPlantel]`.
- `seccion_horarios.blade.php`: Morning and afternoon virtual exam room schedule table `[seccion_horarios.blade.php:ri-table]`.
- `seccion_participacion_cobertura.blade.php`: Northern Nayarit regional coverage KPIs and inter-institutional framework agreements `[seccion_participacion_cobertura.blade.php:ri-stat-card]`.
- `seccion_perfil.blade.php`: User profile and 4-tier avatar precedence manager (`#seccionPerfilUsuario`) including `partials.user-avatar` `[seccion_perfil.blade.php:seccionPerfilUsuario]`.
- `seccion_psicometrico_vocacional.blade.php`: IQ and Holland RIASEC evaluation results table (`#tablaEvaluacionesIq`) `[seccion_psicometrico_vocacional.blade.php:tablaEvaluacionesIq]`.
- `seccion_resultados.blade.php`: Official Phase 1 exam scores and rankings table (`#tablaResultadosExamen`) with thematic axis filter `[seccion_resultados.blade.php:tablaResultadosExamen]`.
- `seccion_simulacros.blade.php`: Practice exam launcher (`iniciarSimulacroDemo`) with KaTeX sample item preview and `js/modulos/simulacros.js` `[seccion_simulacros.blade.php:iniciarSimulacroDemo]`.
- `seccion_soporte_ayuda.blade.php`: Helpdesk contact channels and collapsible FAQ accordion `[seccion_soporte_ayuda.blade.php:ri-card]`.
- `seccion_subsistemas_analisis.blade.php`: Comparative performance table across EMS subsystems (DGETI, CECyTE, DGETAyCM, COBAEN) `[seccion_subsistemas_analisis.blade.php:ri-table]`.
- `seccion_tipos_usuario.blade.php`: RBAC role matrix cards and interactive role simulator (`simularRol`) `[seccion_tipos_usuario.blade.php:seccion-tipos-usuario]`.
- `seccion_usuarios_gestion.blade.php`: Active user account directory displaying CURP, role badge, and plantel assignment `[seccion_usuarios_gestion.blade.php:ri-table]`.

## Key Invariants & Rules
- **ABAC Plantel Scoping**: When `$user->codigo_rol` is `DIR_EMS` or `DIR_PLANT`, views scope student, teacher, coordinator, psychometric, and result listings strictly to `$user->clave_plantel_asignada` `[seccion_alumnos.blade.php:$esDirectorEms]`, `[seccion_resultados.blade.php:$esDirectorEms]`.
- **Plantel Exclusion Notice**: Item bank, teacher, and exam views enforce and surface Rule 9 (exclusion of items authored by teachers from the student's own plantel) `[seccion_banco_reactivos.blade.php:contenedorBancoReactivos]`, `[seccion_docentes_plantel.blade.php:tablaDocentesPlantel]`.
- **Avatar Hierarchy**: User profile management enforces the 4-tier avatar precedence: `personal` > `google` > `genero_masculino`/`genero_femenino` > `iniciales` `[seccion_perfil.blade.php:seccionPerfilUsuario]`.

## Side Effects & I/O
- Invokes global JavaScript handlers (`cargarModuloAsincrono`, `ejecutarValidacionCoordinador`, `abrirModalEditarAlumno`, `recargarBancoReactivos`, `cargarListadoCoordinadores`, `recargarDirectorioEms`, `simularRol`) that issue asynchronous `fetch` requests to `/api/*` and `/panel/*` endpoints `[seccion_dashboard.blade.php:cargarModuloAsincrono]`, `[seccion_alumnos.blade.php:ejecutarValidacionCoordinador]`, `[seccion_tipos_usuario.blade.php:simularRol]`.
- Loads `public/js/modulos/simulacros.js` with cache-busting `filemtime` in the simulations partial `[seccion_simulacros.blade.php:simulacros.js]`.
