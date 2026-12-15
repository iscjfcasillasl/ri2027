# Plan de Acción PLA-150: Homogenización de Domicilio (`Calle`, `Número`, `Número interior (opcional)`), Verificación Completa de CURP de Director EMS, Corrección de Guardado del Modal, Notificación Dual por Correo y Activación a `ACTIVO`

- **Identificador:** `PLA-150`
- **Versión:** `1.0`
- **Fecha:** `2026-11-20`
- **Agentes Participantes:** `orquestador`, `idea-to-prompt`, `disenador-ui-ux`, `frontend-livewire-filament`, `backend-laravel`, `seguridad`, `qa-tester`, `harness-loop`.

---

## 1. Especificación Optimizada (`/idea-to-prompt` · Arquitectura de 6 Pilares)

### Pilar 1 — Persona y Rol de Ingeniería
Actuar como Arquitecto Full-Stack Laravel 13 + Especialista en Integridad de Datos y UI/UX Institucional para **Reto Iguana ITNN**, con mentalidad pragmática, defensiva y cero regresiones.

### Pilar 2 — Contexto del Sistema y Archivos Impactados
- **Causa-raíz 1 (Guardado silenciosamente bloqueado en modal Plantel EMS):** `<form id="formEditarPlantelEms">` carecía de `novalidate` mientras `#editCorreo` (`required`) estaba en la Pestaña 1 oculta (`display: none !important`). Al pulsar `Guardar cambios` desde la Pestaña 2 o 3 con correo faltante, la validación nativa HTML5 abortaba silenciosamente el submit sin ejecutar `guardarDatosPlantelEms(event)` ni cerrar el modal.
- **Causa-raíz 2 (Domicilio no homogenizado):** Plantel EMS tenía un único campo `CALLE Y NÚMERO`, mientras el resto de formularios usaba variantes inconsistentes (`Calle / Avenida`, `Núm. Ext.`, `No. Interior`, etc.).
- **Causa-raíz 3 (Director EMS sin verificación de CURP ni validación obligatoria):** La Pestaña 3 solo pedía CURP sin consulta ni validación de conflictos (alumno, director o docente/coordinador vigente en otro plantel) y un solo campo manual de nombre completo. Tampoco enviaba invitación/notificación por correo ni cambiaba el estado del plantel a `ACTIVO` (`CONF`) al completar el expediente.
- **Archivos objetivo:**
  - `api/app/Services/Planteles/DirectorPlantelService.php`
  - `api/app/Services/Planteles/PlantelesV1YActivacionService.php`
  - `api/app/Http/Controllers/PlantelesEmsController.php`
  - `api/routes/web.php`
  - `api/resources/views/dashboard/modulos/seccion_directorio_ems.blade.php`
  - `api/public/js/modulos/directorio-ems.js`
  - `api/resources/views/dashboard/modulos/seccion_coordinadores.blade.php`
  - `api/resources/views/dashboard/modulos/seccion_perfil.blade.php`
  - `api/resources/views/dashboard/modulos/seccion_alumnos.blade.php`
  - `api/resources/views/dashboard/modulos/seccion_docentes_plantel.blade.php`
  - `api/resources/views/dashboard/perfil_institucional/formulario.blade.php`

### Pilar 3 — Requisitos Concretos y Flujo de Datos
1. **Homogenización Global de Domicilio:**
   - Todos los formularios del sistema separan el domicilio en **`Calle`**, **`Número`** y **`Número interior (opcional)`**.
   - En Plantel EMS (`seccion_directorio_ems.blade.php`, `directorio-ems.js`, `PlantelesEmsController`): se muestran los 3 campos separados sincronizados con `calle_y_numero` (`componerDomicilio` / `descomponerDomicilio`) preservando 100 % de compatibilidad con `sp_actualizar_plantel_ems` y contratos previos.
2. **Verificación Previa y Estricta de CURP del Director(a):**
   - Endpoint `GET /dashboard/planteles-ems/consultar-curp-director?curp=...&clave_plantel=...` respaldado por `DirectorPlantelService::consultarPorCurp()`:
     - Valida estructura oficial RENAPO (18 caracteres, fecha calendario, entidad federativa).
     - Consulta `vw_personas_docente`, `vw_cuentas_acceso_director`, `vw_curp_es_alumno`, `vw_historial_directores_plantel`, `vw_docentes_docente`, `vw_plantel_coordinadores_coordinador` y `vw_usuarios_planteles_activos`.
     - **Bloquea** si la CURP pertenece a un alumno registrado o si ya está asignada en otro plantel como director, docente, coordinador o personal activo.
     - Hidrata identidad y contacto si ya existe sin conflictos, o deriva género/fecha de nacimiento para alta nueva; permite siempre cambiar persona/CURP con **`Cambiar persona / CURP`**.
   - Mismas validaciones aplicadas defensivamente en `PlantelesEmsController::guardar()` y `DirectorPlantelService::ejecutarDesignacion()`.
3. **Validación Obligatoria, Guardado Efectivo, Notificación Dual y Activación `ACTIVO`:**
   - `<form id="formEditarPlantelEms" novalidate>` + validación explícita de los 3 pasos en `guardarDatosPlantelEms()` que salta automáticamente a la pestaña con el dato faltante o conflictivo y enfoca el campo.
   - Al guardar un plantel con expediente completo (correo oficial válido + director verificado con CURP, nombre, primer apellido y correo asociado) y participación activa (`participa_evento = 1`):
     - Registra o actualiza `personas` (`sp_guardar_persona_director`), `directores` (`sp_asegurar_director`), `historial_directores_plantel` (`sp_actualizar_plantel_ems`) y cuenta `DIR_PLANT` (`sp_crear_cuenta_director`).
     - Envía correo `ActivacionDirectorPlantelMailable` al **correo oficial del plantel** y al **correo asociado al director** (deduplicados).
     - Cambia el estado de participación a `CONF` (**`ACTIVO`**) mediante `sp_validar_participacion_plantel` + `sp_conmutar_participacion_plantel(clave, 1)` y reporta `estado_validacion = 'ACTIVO'`, `notificacion_enviada` y `correos_notificados`.
     - Cierra el modal y refresca métricas y tabla en vivo.

### Pilar 4 — Restricciones Absolutas (Negativas)
- Cero `AUTO_INCREMENT`, cero `ENUM`, cero JSON relacional, dominio 100 % español, cero contraseñas en texto plano, cero InnovaTec.
- Acceso a BD estrictamente `SP-Only` (escrituras por `CALL sp_*`, lecturas por `vw_*` / `vista_*`).
- Cero exposición de nombres de vistas/SPs/triggers en UI (`Regla #15`).

### Pilar 5 — Manejo de Errores y Casos Borde
- CURP inválida RENAPO o incompleta -> HTTP `422` y alerta inline sin perder el resto del formulario.
- CURP de estudiante o asignada en otro plantel como director/docente/coordinador -> HTTP `422` (en guardado) / `bloqueado: true` (en consulta) con mensaje explícito indicando el plantel en conflicto.
- Fallo temporal del servidor SMTP -> la actualización y activación del plantel se conservan, devolviendo `notificacion_enviada: false` y aviso claro sin error 500.
- Llamadores legados que solo envían `calle_y_numero` o datos parciales sin director -> 100 % retrocompatibles.

### Pilar 6 — Criterios de Aceptación y Verificación Determinista
- Suite `Pla150HomogenizacionDomicilioVerificacionDirectorYActivacionTest.php` verificando:
  1. Homogenización `Calle`, `Número` y `Número interior (opcional)` en Plantel EMS, Coordinadores, Perfil, Alumnos, Docentes y Perfil Institucional ITNN, más composición/descomposición en `guardar()` y `obtener()`.
  2. `consultar-curp-director` detecta y bloquea CURP de alumno, CURP de director en otro plantel y CURP de docente en otro plantel, e hidrata personas válidas o deriva datos para nuevas.
  3. `guardar()` exige datos obligatorios del director cuando se designa, rechaza conflictos con `422`, registra/actualiza persona+director+cuenta, despacha `ActivacionDirectorPlantelMailable` al correo oficial del plantel Y al correo asociado al director (`Mail::fake()`), y transiciona el estado en convocatoria a `CONF` (`ACTIVO`).
  4. `formEditarPlantelEms` incluye `novalidate` y `directorio-ems.js` valida explícitamente los 3 pasos, verifica CURP y cierra el modal al guardar.
- Regresión verde contra `Pla149`, `Pla148`, `Pla147`, `PlantelesEmsCpAsentamientoTest`, `GestionPlantelesEmsSp3nfTest` y `AccesoDatosSpOnlyTest`.
