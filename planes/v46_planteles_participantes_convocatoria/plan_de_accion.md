# Plan de Acción - PLA-046
# Planteles Participantes por Convocatoria, Periodos de Director, Docentes por Materia y Coordinador de Plantel

---

## Metadatos del Plan de Acción
- **Identificador**: `PLA-046`
- **Versión**: `v1.0`
- **Fecha**: 2026-10-22
- **Agentes Responsables**: `orquestador` / `arquitecto-datos` / `backend-laravel` / `frontend-livewire-filament` / `qa-tester`
- **Estado**: Completado (núcleo F1–F5; seguimiento F6: dashboard SPA por convocatoria)
- **Análisis base**: [`analisis_planteles_participantes.md`](./analisis_planteles_participantes.md)
- **Documentación asociada**: [`docs/sistema-diseno-visual.md`](../../docs/sistema-diseno-visual.md)

---

## 1. Contexto

El usuario solicitó:
1. **Ajustar el texto del menú del sidebar** para que se aprecie correctamente.
2. **Inscribir planteles EMS por convocatoria**: buscar el plantel existente (CCT, subsistema, asentamiento/CP), completar dirección, teléfono, logotipo y cuenta del director; crear el usuario director si no existe.
3. **Regla de director único activo**: un director sólo puede estar activo en un plantel, con periodos históricos múltiples.
4. **Directores dan de alta docentes** que elaborarán reactivos por categoría/materia (crear el docente si no existe).
5. **Coordinador del plantel** valida que el alumno pre-registrado pertenece a su plantel y le asigna número de control.

El análisis de brechas (A1) confirmó que existía: padrón de 13,643 planteles, `planteles_configuracion`, historial de directores, alta de evaluadores y panel Director, pero **no** inscripción por convocatoria, ni creación de usuario director desde la designación, ni vínculo docente–materia, ni coordinador funcional; además `sp_validar_inscripcion_alumno` estaba roto y había datos sucios (dos directores ACT en un plantel).

## 2. Objetivo

Construir el flujo completo de participación de planteles EMS por convocatoria con directores, docentes y coordinador, sobre un modelo normalizado en español (sin autoincrementales, sin ENUM, sin JSON relacional), con UI en Filament y pruebas automatizadas.

## 3. Metas

1. Sidebar legible: etiquetas completas, ancho expandido 296 px, tooltips y jerarquía tipográfica.
2. Modelo de datos F1: catálogos, pivote por convocatoria, periodos de coordinador, vínculo docente–materia, número de control y reglas de unicidad (índices generados).
3. Saneamiento de datos existentes sin borrar historial.
4. Servicios backend transaccionales: inscripción, designación de director con usuario, alta de docentes por materia y validación/asignación de número de control por coordinador.
5. UI Admin para inscribir planteles por convocatoria y completar datos/director; UI Director para docentes; UI Coordinador para validar alumnos.
6. Pruebas automatizadas y documentación.

## 4. Alcance

- **Datos**: migración `2026_10_22_000046_planteles_participantes_por_convocatoria.php` (aplicada).
- **Backend**: servicios en `api/app/Services/Planteles/`.
- **UI**: Filament Admin (`ConvocatoriaResource` RelationManager de planteles participantes, `PlantelConfiguracionResource`), panel Director (docentes) y Coordinador (validación), dashboard SPA.
- **Sidebar**: `partials/dashboard-sidebar.blade.php`, `tokens.css` y layout del dashboard.
- **Pruebas**: nuevas suites de planteles, docentes y coordinador + regresión.
- **Docs**: este plan, análisis A1 y bitácora PLA-046.

## 5. Fuera de alcance

Módulo InnovaTec, reglas académicas de calificación, migración de framework, rediseño del portal público y limpieza profunda de catálogos con alias (fase posterior).

## 6. Reglas aplicables

- AGENTS.md: sin autoincrementales, sin `ENUM`, sin JSON relacional, dominio en español, `CURP` como identidad, exclusión por plantel y segmentación por subsistema.
- Histórico inmutable: los cierres de periodos son lógicos (`fecha_fin` + estado `CONC`), nunca `DELETE`.
- Un director/coordinador/docente activo en un solo plantel; la garantía final son índices únicos sobre columna generada `vigente` + validación transaccional con `lockForUpdate`.
- Contraseñas siempre con hash Bcrypt y activación por token; correos únicos.
- Sistema de diseño PLA-041 para toda UI nueva.

## 7. Entregables

1. Migración F1 aplicada y verificada (tablas `convocatoria_planteles_participantes`, `convocatoria_ejes`, `convocatoria_docentes_plantel`, `docente_materias`, `plantel_coordinadores`, `cat_estados_participacion_plantel`, `CONC`, columnas de número de control y `vigente`).
2. `DirectorPlantelService`, `InscripcionPlantelConvocatoriaService`, `DocentePlantelService`, `CoordinadorPlantelService`.
3. UI Admin: inscripción por convocatoria + completitud + designación de director.
4. UI Director: alta de docentes por materia/categoría.
5. UI Coordinador: validación de alumnos y número de control.
6. Sidebar con textos completos y legibles.
7. Pruebas: `PlantelesParticipantesConvocatoriaTest`, `DocentesCoordinadorPlantelTest`, `CoordinadorValidacionTest`, regresión completa.
8. Bitácora y este plan actualizados.

## 8. Implementación (fases)

| Fase | Trabajo | Estado |
|---|---|---|
| F1 · Datos | Migración con catálogos, pivotes, columnas, índices únicos y saneamiento (cierre de duplicados ACT). | Completado |
| F2 · Servicios Admin | `DirectorPlantelService` + `InscripcionPlantelConvocatoriaService` (transacciones, usuario director, exclusividad). | Completado |
| F3 · Servicios docentes/coordinador | `DocentePlantelService` + `CoordinadorPlantelService` (materias por eje convocado, número de control, ABAC). | Completado |
| F4 · UI Admin | RelationManager de planteles participantes en `ConvocatoriaResource`, campos de contacto/logo y acción “Designar/crear director”. | Completado |
| F5 · UI Director/Coordinador | Alta de docentes por materia y validación de alumnos con número de control. | Completado |
| F6 · Cierre | Sidebar, dashboard por convocatoria, pruebas completas, bitácora y documentación. | Sidebar y pruebas completados; dashboard SPA por convocatoria pendiente |

## 9. Pruebas

- Sidebar: captura autenticada 1600×1000 verificando etiquetas completas (`Resultados y Dictámenes` sin truncar), ancho 296 px y sin overflow. Evidencia: `docs/capturas/sidebar-menu-2027.png`.
- Servicios F2/F3: **22 pruebas** con `DatabaseTransactions` sobre planteles/CURPs aislados (10 + 12).
- UI Admin/Director/Coordinador: **16 pruebas** (5 + 11) de RelationManager, designación de director, scoping por plantel, materias de ejes convocados, validación y número de control.
- Registro de aspirantes: validación contra el pivote de la convocatoria activa con transición a la bandera histórica.
- Migración: tablas, índices y saneamiento verificados (`1` director ACT por plantel, `1` docente ACT, vista con `numero_control_ems`).
- **Regresión final: 271 tests passed / 0 failed / 0 skipped (2,595 aserciones, ~74 s).**

## 10. Riesgos

| Riesgo | Mitigación |
|---|---|
| Datos sucios (ACT duplicados, catálogos con alias) | Limpieza determinista en migración antes de crear índices; no borrar historial. |
| MariaDB 10.4 sin índices parciales | Columna generada `vigente` + UNIQUE (NULLs múltiples) + validación de servicio. |
| Concurrencia en designación de director/coordinador | Transacción + `lockForUpdate` + captura de `QueryException` 1062. |
| Correo duplicado al crear usuarios | `DomainException` con mensaje de negocio, nunca error SQL. |
| `planteles_configuracion` casi vacía | Crear fila al inscribir; completar datos en el mismo flujo. |
| Regresión por cambios de esquema | Migración guardada (`hasTable/hasColumn`) y pruebas de regresión completas. |

## 11. Siguiente paso

1. **Pendiente F6 (seguimiento):** selector de convocatoria y conmutador de participación por convocatoria en el dashboard SPA (`seccion_directorio_ems`), sustituyendo la bandera global.
2. Validar visualmente en el panel Admin la pestaña **Convocatorias → Planteles participantes** y en el panel Director **Docentes del plantel** y **Validación de aspirantes**.
3. Carga real de los planteles participantes de la convocatoria 2027 usando el flujo nuevo (inscripción + completitud + director + docentes).
4. Limpieza posterior de catálogos con alias (`MAT`/`MATEMATICAS`, variantes de subsistema) y del `sp_validar_inscripcion_alumno` legacy (sustituido por servicio).

---

## 12. Resultados de ejecución (2026-10-22)

| Frente | Resultado verificable |
|---|---|
| **Sidebar** | Ancho expandido 296 px, etiquetas completas («Resultados y Dictámenes», «Reactivos Críticos (≥75%)», «Cuadro de Honor»), tooltips con `title`, `aria-hidden` en tooltips y mayor área de texto; sin truncamientos ni overflow. Captura: `docs/capturas/sidebar-menu-2027.png`. |
| **F1 · Datos** | Migración aplicada: `cat_estados_participacion_plantel` (PROP/CONF/RECH/BAJA), `convocatoria_planteles_participantes`, `convocatoria_ejes` (24 filas), `convocatoria_docentes_plantel`, `docente_materias`, `plantel_coordinadores`, estado `CONC`, columnas `vigente_*` con índices únicos, número de control en historial, columnas de verificación y vista del coordinador ampliada. Saneamiento: cerrado el director ACT duplicado de `18DIT0001A` y docentes ACT duplicados, conservando historial. |
| **F2/F3 · Servicios** | `DirectorPlantelService`, `InscripcionPlantelConvocatoriaService`, `DocentePlantelService`, `CoordinadorPlantelService` con transacciones, `lockForUpdate`, `DomainException` institucional, exclusividad activa, cuentas Bcrypt + token de activación y auditoría best-effort. 22 pruebas en verde. |
| **F4 · UI Admin** | `PlantelesParticipantesRelationManager` en Convocatoria (CCT, subsistema, estado, director vigente, completitud 0–4; acciones inscribir/editar/validar/baja); `PlantelConfiguracionResource` con calle/teléfono y acciones **Designar director** y **Designar coordinador** (ambas con enlace de activación de cuenta); 5 pruebas. |
| **F5 · UI Director/Coordinador** | Panel Director: `DocentePlantelResource` (alta por CURP con materias de ejes convocados) y `ValidacionAspiranteResource` (bandeja del coordinador, ABAC por plantel, acción de validar y asignar número de control); 11 pruebas. |
| **Registro** | `RegistroAspirante` valida la participación del plantel contra el pivote de la convocatoria activa (con transición a la bandera global y validación de ejes contra `cat_ejes_conocimiento`). |
| **QA** | Suite completa **271 passed / 0 failed / 0 skipped (2,595 aserciones)**, incluyendo corrección de flakiness preexistente en auditoría de perfil y aislamiento de datos de `DirectorPanelFilamentTest`. |

**Deuda documentada:** dashboard SPA sigue usando el flag global `participa_evento` (F6); catálogos con alias y el SP legacy de validación quedan para una limpieza posterior; el panel Coordinador se apoya en el panel Director (rol `COORD`) en lugar de un panel dedicado.
