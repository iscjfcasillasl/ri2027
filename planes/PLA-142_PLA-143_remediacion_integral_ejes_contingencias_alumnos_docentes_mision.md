# Plan de Acción PLA-142 & PLA-143 — Remediación Integral: Consolidación de Ejes, Contingencias Institucionales, Gestión de Alumnos y Docentes EMS, Diálogos de Misión Instinto y Preservación de Sandbox

**ID del Plan:** PLA-142 & PLA-143  
**Versión:** 1.0  
**Fecha:** 2026-11-19  
**Estado:** Completado (100% Verde, 0 Deuda SP-Only)  
**Agentes Responsables:** `orquestador`, `idea-to-prompt`, `harness-loop`, `arquitecto-datos`, `backend-laravel`, `frontend-livewire-filament`, `disenador-ui-ux`, `seguridad`, `qa-tester`, `analista-funcional`.

---

## 1. Contexto
A partir de la retroalimentación operativa del Director de Plantel EMS y las observaciones de interfaz en el certamen, se identificaron requerimientos de negocio y usabilidad críticos: duplicidad en el eje de matemáticas (`MAT` vs `MATEMATICAS`), solicitudes de contingencia solicitadas erróneamente por CURP individual en lugar de a nivel institucional (plantel y eje temático), limitación del Director de Plantel para editar perfiles de su personal y asignarles ejes temáticos, formulario incompleto en la edición de sustentantes, falta de captura de domicilio personal en el perfil, desvanecimiento de textos blancos en escenarios iluminados de Misión Instinto, reinicio prematuro de sesiones Sandbox antes de cerrar sesión, y presencia de métricas de subsistema irrelevantes en el panel de un Director de Escuela.

---

## 2. Objetivos y Metas
1. **Consolidar el Eje de Matemáticas:** Unificar `MATEMATICAS` hacia el código canónico oficial `MAT` (`Matemáticas y Razonamiento Lógico`), migrando todas las referencias relacionales (`inscripciones_ejes`, `alumno_elegibilidad_eje`, `plantel_oferta_ejes`, `convocatoria_ejes`, `asignaturas`, `examenes_hechos`) sin registros huérfanos.
2. **Protocolo Institucional de Contingencias:** Reestructurar la solicitud de reprogramación por contingencia para que se realice por **Plantel Educativo y Eje(s) Temático(s)** en una ventana modal interactiva (`sp_reprogramar_contingencia_plantel_eje`).
3. **Gestión de Personal Docente por Director EMS:** Habilitar en `seccion_docentes_plantel.blade.php` la edición de datos del personal operativo, alternar estatus activo/inactivo, modificar roles (< DIR_EMS) y asignar ejes temáticos mediante endpoints institucionales seguros.
4. **Formulario Completo de Sustentante:** Ampliar `#modalEditarAlumnoParticipante` con datos generales, domicilio particular completo (C.P., colonia/asentamiento, calle, no. ext, no. int), contacto y toggle de participación en la Olimpiada (`sp_actualizar_domicilio_y_foto_participante` y `sp_validar_inscripcion_alumno`).
5. **Domicilio en Mi Perfil:** Permitir a alumnos y usuarios capturar y persistir su domicilio en `seccion_perfil.blade.php` con búsqueda automática de colonias por Código Postal vía SEPOMEX.
6. **Misión Instinto (Alto Contraste y Tekí por Escenario):** Ajustar diálogos con fondo cristal translúcido, sombras robustas y banner de contraste (`drawTitleBanner`) para que el texto blanco nunca se desvanezca en fondos claros. Mapear dinámicamente los sprites de Tekí por nivel (`N1..N5`).
7. **Preservación de Avance Sandbox hasta Logout:** Mantener los datos y avances de prueba en Sandbox durante toda la navegación de la sesión, postergando el saneamiento automático al cierre explícito de sesión (`LoginWebController::logout`).
8. **Deduplicación y Desjargonización:** Ocultar el card de "Participación Real por Subsistema" para Directores de EMS (relevante solo a nivel estatal) y limpiar el sidebar de tecnicismos (`EMS`, `STEM`, `Sandbox`, `Demo`) con iconos Heroicons unívocos.

---

## 3. Entregables Técnicos
- Migración `2026_11_19_000140_remediacion_integral_pla142.php`: Inserción universal de ejes y vista actualizada de alumnos con domicilio.
- Migración `2026_11_19_000141_consolidar_ejes_matematicas_y_reprogramaciones.php`: Consolidación de `MATEMATICAS` a `MAT`, alteración de `reprogramacion_ventana`, vista `vw_reprogramaciones_ventana` y SP `sp_reprogramar_contingencia_plantel_eje`.
- Vistas actualizadas:
  - `resources/views/dashboard/modulos/seccion_reprogramaciones_y_ventanas.blade.php`
  - `resources/views/dashboard/modulos/seccion_docentes_plantel.blade.php`
  - `resources/views/dashboard/modulos/seccion_alumnos.blade.php`
  - `resources/views/dashboard/modulos/seccion_perfil.blade.php`
  - `resources/views/dashboard/modulos/seccion_dashboard.blade.php`
  - `resources/views/dashboard/modulos/seccion_comunicados.blade.php`
  - `resources/views/livewire/paginas/inicio.blade.php`
  - `resources/views/partials/dashboard-sidebar.blade.php`
- Motor de Videojuego:
  - `public/js/mision-instinto/engine.js`: `drawTitleBanner`, Tekí por escenario N1..N5, alto contraste en hover.
- Controladores:
  - `app/Http/Controllers/OrientadorYContingenciasController.php`
  - `app/Http/Controllers/PlantelesEmsController.php`
  - `app/Http/Controllers/PreferenciaUsuarioController.php`
  - `app/Http/Controllers/Auth/LoginWebController.php`
- Suite de Pruebas:
  - `tests/Feature/Pla142Pla143RemediacionIntegralTest.php` (8 tests, 38 assertions, 100% OK).

---

## 4. Verificación y Resultados
- Suite `Pla142Pla143RemediacionIntegralTest`: 8/8 pasados.
- Suite `Pla141PlantelesExamenDocumentosPerfilTestsMisionTest`: 7/7 pasados.
- Suite `AccesoDatosSpOnlyTest`: 2/2 pasados (0 deuda SP-Only).
- Assets Vite y CSS tokens: Compilación limpia en 8.67s sin errores.
