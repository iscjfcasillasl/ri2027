# Plan de Acción PLA-100: Módulo Director EMS (Registro de Docentes Evaluadores/Coordinadores, Edición de Alumnos con Matrícula y Buscador de Domicilio Unificado)

**Fecha:** 2026-11-05  
**Autor:** Antigravity (Director Técnico / Agente Orquestador)  
**Versión:** 1.0.0  
**Estado:** En Ejecución  

---

## 1. Contexto
El Director de Educación Media Superior (EMS) debe contar con autonomía operativa para:
1. Dar de alta docentes de su plantel acreditándolos como Evaluadores (`DOC_EVAL`) o Coordinadores (`COORD`), usando un modal interactivo multipaso con la misma identidad visual del pre-registro.
2. Editar los datos de los alumnos participantes de su institución, agregando el número de control/matrícula escolar y validando el semestre en que se encuentran inscritos (1° a 6°).
3. En el formulario oficial de Pre-Registro (`RegistroAspirante`), incorporar el campo de número de control o matrícula escolar con el mismo estándar de diseño y validación.
4. Unificar el componente de localización de domicilio para permitir la búsqueda en una sola línea combinando código postal, colonia/localidad, municipio y estado simultáneamente en todos los formularios de la plataforma.

---

## 2. Objetivos
1. Modernizar el motor de búsqueda domiciliaria para admitir consultas multitermino unificadas (CP + Colonia + Municipio + Estado).
2. Agregar `numero_control_ems` en el pre-registro de aspirantes con persistencia en `alumnos`.
3. Implementar la edición completa de alumnos por parte del Director EMS con validación de matrícula y semestre.
4. Implementar el modal de registro y acreditación de docentes (Evaluadores y Coordinadores) en el módulo de Docentes del Plantel.
5. Mantener la suite de pruebas automatizadas y el test de integridad Zero-Trust `AccesoDatosSpOnlyTest` en 100% verde sin deuda técnica.

---

## 3. Metas y Criterios de Aceptación (DoD)
- [x] Búsqueda omnibox que resuelva coincidencias combinando CP, asentamiento, municipio y estado en una sola línea.
- [x] Pre-registro exige y almacena número de control escolar.
- [x] Modal de edición de alumnos permite modificar nombre, CURP, correo, teléfono, número de control y semestre escolar.
- [x] Modal multipaso en el perfil Director EMS para registrar docentes evaluadores o coordinadores.
- [x] Cero claves autoincrementales, cero ENUMs, dominio 100% en español.
- [x] Cumplimiento de Zero-Trust Data Layer (consultas por vistas `vw_*`, mutaciones por `sp_*`).
- [x] Pruebas automatizadas verdes.

---

## 4. Tareas Específicas
1. **Buscador Domiciliario Unificado**:
   - `CatalogoPostalService::buscarAsentamientosPorTermino`: Búsqueda multitermino con tokens en `codigo_postal`, `asentamiento`, `tipo_asentamiento`, `municipio`, `ciudad`, `estado`.
   - `PlantelesEmsController::buscarUbicacionesV1`: Soporte multitermino en endpoint `/dashboard/ubicaciones/buscar`.
   - `components/buscador-codigo-postal.blade.php`: Actualización de textos, placeholders y ayudas visuales.
2. **Pre-Registro Oficial**:
   - `RegistroAspirante.php`: Propiedad `$numero_control_ems`, validación y guardado con `sp_actualizar_numero_control_alumno`.
   - `registro-aspirante.blade.php`: Campo visual en Paso 3.
3. **Edición de Alumnos por Director EMS**:
   - `PreferenciaUsuarioController.php` / `PlantelesEmsController.php`: Endpoint `POST /institucional/alumnos/{folio}/actualizar`.
   - `seccion_alumnos.blade.php`: Modal renovado con campos de matrícula y semestre (1-6).
   - `public/js/modulos/alumnos.js`: Lógica de apertura, población y envío.
4. **Registro de Docentes por Director EMS**:
   - `seccion_docentes_plantel.blade.php`: Botón de registro y Modal multipaso (Identidad, Domicilio omnibox, Asignación Institucional `DOC_EVAL`/`COORD`).
   - `public/js/modulos/docentes-plantel.js`: Controlador JS desacoplado.
   - `PlantelesEmsController::registrarDocenteInstitucional`: Endpoint `POST /dashboard/planteles-ems/docentes/registrar`.
5. **Verificación y Tests**:
   - `DirectorEmsDocentesAlumnosYPostalTest.php`.
   - Ejecución de PHPUnit.
