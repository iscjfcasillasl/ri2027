# Plan de Acción PLA-148 — Prohibición de Estructuras BD en UI, Progreso Real 0 %, Exclusión de Planteles Test/Demo, Estándar Oficial de Modales (3 Pestañas + Logo Sin Marco), Pre-Validación CURP y Componente SEPOMEX Predeterminado

**ID del Plan:** PLA-148  
**Versión:** 1.0  
**Fecha:** 2026-11-20  
**Estado:** Implementado y Verificado  
**Agentes Responsables:** `orquestador`, `idea-to-prompt`, `disenador-ui-ux`, `frontend-livewire-filament`, `backend-laravel`, `seguridad`, `qa-tester`, `harness-loop`.

---

## 1. Contexto y Especificación Optimizada (Arquitectura de 6 Pilares `idea-to-prompt`)

### Pilar 1 — Rol y Enfoque Técnico
Arquitecto Full-Stack Laravel 13 / Frontend Institucional UI-UX con mentalidad defensiva, cero exposición de metadatos internos de base de datos, consistencia visual estricta y validación previa determinista.

### Pilar 2 — Archivos Objetivo y Contratos
- **Vistas Analíticas sin Exposición de BD:** `seccion_reporte_pedagogico.blade.php`, `seccion_estado_situacional_plantel.blade.php`, `perfil_institucional/formulario.blade.php`, `publicacion-resultados-page.blade.php`, `livewire/paginas/resultados.blade.php`.
- **Progreso Real en Gráficas (0 = 0 %):** `seccion_dashboard.blade.php`, `public/js/modulos/dashboard-inicio.js`, `seccion_departamentos_itnn.blade.php`.
- **Exclusión de Planteles Test/Demo en Evento Activo:** `PlantelesEmsController.php`, `FasesYDictamenesController.php`, `CoordinadorPlantelController.php`.
- **Estándar Oficial de Modales + 3 Pestañas + Logo Sin Marco:** `theme-default.css`, `seccion_directorio_ems.blade.php`, `public/js/modulos/directorio-ems.js`, `seccion_coordinadores.blade.php`, `seccion_alumnos.blade.php`, `seccion_docentes_plantel.blade.php`.
- **Componente SEPOMEX Unificado Predeterminado + Pre-Validación CURP:** `components/buscador-domicilio-sepomex.blade.php`, `public/js/core/sepomex-unificado.js`, `layouts/dashboard.blade.php`, `public/js/core/dashboard-shell.js`, `CoordinadorPlantelService.php`, `CoordinadorPlantelController.php`, `public/js/modulos/coordinadores.js`, `seccion_perfil.blade.php`.

### Pilar 3 — Requerimientos Concretos y Flujo de Datos
1. **Cero exposición de estructuras de BD:** Retirar toda referencia visible o en comentarios HTML a `vw_*`, `sp_*`, `trg_*`, `vista_*`, `vistas SQL` en todos los módulos y perfiles, codificando la prohibición como Regla #15 en `.agents/rules/reglas-retoiguana.md`.
2. **Progreso real 0 %:** Cuando un subsistema tenga `0 inscritos` o un eje tenga `0.00` promedio (o `0 %`), la barra de progreso debe renderizar exactamente `width: 0%` (sin mínimos artificiales `max(4, ...)` ni `max(2, ...)`).
3. **Exclusión de planteles Test/Demo del evento vigente:** Filtrar `TEST%`, `DEMO%`, `18DEMO%`, `SBX%`, `PRUEBA%` y nombres de prueba en `disponibles`, `index` (usuarios reales), `buscarPlantelesAsync` y `plantelesElegibles`, y rechazar su inscripción con HTTP `422` en `inscribirParticipante`, `inscribirConvocatoria` e `inscribirPlantelConvocatoria`.
4. **Estándar oficial de modales (estilo Plantel EMS):** Separar el modal *Editar Información del Plantel EMS* en 3 pestañas (`1. Datos del Plantel`, `2. Localización y Domicilio`, `3. Designación del Director(a) actual`), retirar el marco del logotipo (`previewLogoPlantel` limpio sin caja ni borde punteado, restringiendo a `PNG, JPG, WEBP`), codificar clases `.ri-modal-*` y homologar los modales de Coordinadores, Alumnos y Personal de Plantel.
5. **Validación previa CURP + SEPOMEX predeterminado:** Validar formato RENAPO completo (18 caracteres, fecha calendario válida con siglo, sexo `H/M`, código de entidad federativa oficial) tanto en cliente como en servidor antes de avanzar pasos o enviar; ocultar `Identidad verificada (protegida)` y deshabilitar `Siguiente`/`Guardar` ante CURP bloqueada o de estudiante; derivar automáticamente género y fecha de nacimiento; corregir sobrescritura de domicilio en `CoordinadorPlantelService::designar`; e integrar `<x-buscador-domicilio-sepomex>` en todas las entidades con `codigo_postal` + `id_asentamiento` (Coordinadores, Perfil, Registro/Edición de Alumnos y Registro de Docentes).

### Pilar 4 — Prohibiciones Estrictas
- Cero `AUTO_INCREMENT`, cero `ENUM`, cero JSON relacional, cero escrituras DML fuera de SP (`SP-Only`).
- Cero exposición de nombres de vistas/SP/triggers/tablas en UI o comentarios HTML.
- Cero `innerHTML` sin escape ni atributos inline `onerror=`/`onclick=` nuevos en componentes nuevos.

### Pilar 5 — Casos Borde y Resiliencia
- CURP con fecha inexistente (ej. `ABCD990230HNTXYZ01`) o entidad inválida (`HZZ`) → bloqueo preventivo inmediato + HTTP `422`.
- CURP perteneciente a un estudiante registrado → bloquea paso siguiente y botón guardar, oculta insignia de identidad verificada y limpia datos previos.
- Intento directo vía API de inscribir `TEST_GEO_03` / `TEST_COMPL_02` / `TEST_INCOMPL_01` / `18DEMO*` → HTTP `422`.
- Subsistema o eje con valor `0` → barra en `0%` sin relleno falso.

### Pilar 6 — Verificación Determinista
- `php artisan retoiguana:publicar-tema` (`70,865 bytes`), `php artisan view:clear`, `node --check` limpio en 5 módulos JS, `php -l` limpio en 5 archivos PHP.
- Suite PHPUnit integral de 11 archivos (`Pla148`, `Pla147`, `Pla146`, `Pla145`, `Pla144`, `PlantelesEmsAgregarParticipanteTest`, `GestionPlantelesEmsSp3nfTest`, `Pla134`, `Pla140`, `Pla142Pla143`, `AccesoDatosSpOnlyTest`): **67/67 pruebas pasadas (640 assertions), 0 failures, 0 errors, 0 deuda `SP-Only`** (`37.08s`).
