# Plan de Acción - v66: Reparación de Validación de Alumnos, Edición de Aspirantes, Gestión de Coordinadores de Plantel y Activación Automática al Validar Plantel

## 1. Contexto
En el módulo institucional de participantes ("Padrón General de Participantes Inscritos" en [seccion_alumnos.blade.php](file:///c:/xampp/htdocs/retoiguana/api/resources/views/dashboard/modulos/seccion_alumnos.blade.php)), al intentar validar o emitir observaciones de una inscripción (`/institucional/alumnos/validar`), se producía una excepción 500 visualizada como *"Error de Red: Ocurrió un error al procesar la validación con el servidor."*. El análisis de causa raíz reveló que el procedimiento almacenado `sp_validar_inscripcion_alumno` intentaba insertar en la tabla `bitacora_auditoria_sistema` con nombres de columnas obsoletos (`curp_usuario`, `accion`, etc.) pre-5NF (`SQLSTATE[42S22]: Column not found: 1054 Unknown column 'curp_usuario' in 'field list'`). Adicionalmente, los administradores carecían de una interfaz para editar directamente los datos de contacto y CURP de los sustentantes inscritos, no existía un panel operativo para agregar y editar a los coordinadores de planteles vinculados al servicio `CoordinadorPlantelService`, y el endpoint de validación de participación de planteles (`/dashboard/planteles-ems/{clave}/validar-participante`) no provisionaba la cuenta institucional con rol `DIR_PLANT` ni enviaba el correo de activación con `ActivacionDirectorPlantelMailable`.

## 2. Objetivo
Restablecer el funcionamiento al 100% de la validación formal de inscripciones de alumnos conforme a la auditoría inmutable 5NF, habilitar la edición de datos de aspirantes sustentantes en el padrón, desplegar la gestión integral de coordinadores de planteles EMS (CRUD/designación y ratificación) y disparar automáticamente el aprovisionamiento de cuenta de director de plantel y envío de correo de activación al validar la participación de una institución.

## 3. Metas
1. **Meta 1 (Migración y Reparación de `sp_validar_inscripcion_alumno`)**: Actualizar la definición del SP para auditar en `bitacora_auditoria_sistema` con el esquema canónico 5NF (`folio_auditoria`, `hash_evento`, `nombre_tabla`, `tipo_operacion`, `clave_primaria_anterior`, `clave_primaria_nueva`, `descripcion_evento`, `usuario_bd`, `ip_cliente`, `fecha_hora`) y resolver de forma segura la consulta de existencia sin fallo por zero-fetch.
2. **Meta 2 (Modal y Endpoint de Edición de Alumnos Sustentantes)**: Implementar en [seccion_alumnos.blade.php](file:///c:/xampp/htdocs/retoiguana/api/resources/views/dashboard/modulos/seccion_alumnos.blade.php) el botón de edición y el modal `#modalEditarAlumnoParticipante`, junto con el endpoint `POST /institucional/alumnos/{folio}/actualizar` en [ResultadosInstitucionalesController.php](file:///c:/xampp/htdocs/retoiguana/api/app/Http/Controllers/ResultadosInstitucionalesController.php).
3. **Meta 3 (Módulo Operativo de Coordinadores de Plantel)**: Crear la vista [seccion_coordinadores.blade.php](file:///c:/xampp/htdocs/retoiguana/api/resources/views/dashboard/modulos/seccion_coordinadores.blade.php) invocable desde el side-menu `/dashboard/modulo/coordinadores`, con listado de coordinadores vigentes e históricos, y modal para designar/ratificar coordinadores consumiendo `CoordinadorPlantelService`.
4. **Meta 4 (Aprovisionamiento y Correo de Activación al Validar Plantel)**: Enriquecer `PlantelesEmsController::validarParticipante` para que, al pasar el plantel a estatus `CONF`, garantice la existencia de la cuenta con rol `DIR_PLANT` para el correo de contacto institucional del plantel y emita el correo con enlace de activación firmado mediante `ActivacionDirectorPlantelMailable`.

## 4. Alcance
- Base de datos MariaDB `reto_iguanas_v2`: actualización de `sp_validar_inscripcion_alumno`.
- Backend Laravel: métodos en `ResultadosInstitucionalesController` y `PlantelesEmsController`.
- Frontend Blade/Tailwind: modal de edición en `seccion_alumnos.blade.php`, vista dedicada `seccion_coordinadores.blade.php`, y enrutamiento en `modulo_dinamico.blade.php`.
- Notificaciones: despacho asíncrono de `ActivacionDirectorPlantelMailable` con URL absoluta de activación.

## 5. Fuera de alcance
- Módulos de InnovaTec, rúbricas de prototipos o ferias de proyectos.
- Modificación del algoritmo central de examen aleatorio ni de exclusión por plantel.

## 6. Reglas aplicables
- **Regla 1**: Cero claves primarias autoincrementales.
- **Regla 2**: Cero ENUMs (uso estricto de catálogos normalizados).
- **Regla 5**: Cero contraseñas en texto plano.
- **Regla 6**: `personas.curp` como identidad central única.
- **Regla 7**: Preservación histórica inmutable de periodos de coordinación y dirección.
- **Regla 10**: Alcance exclusivo Reto Iguana ITNN.

## 7. Entregables
1. Migración `database/migrations/2026_01_01_000066_reparar_sp_validar_inscripcion_alumno_y_auditoria.php`.
2. Actualización de `ResultadosInstitucionalesController.php` con `actualizarAlumno()`.
3. Nueva vista `resources/views/dashboard/modulos/seccion_coordinadores.blade.php` y mapeo en `modulo_dinamico.blade.php`.
4. Controlador de Coordinadores o métodos correspondientes en `PlantelesEmsController.php` / `ResultadosInstitucionalesController.php` con rutas en `routes/web.php`.
5. Actualización de `PlantelesEmsController::validarParticipante()` con aprovisionamiento `DIR_PLANT` y despacho de correo `ActivacionDirectorPlantelMailable`.
6. Pruebas automatizadas en `tests/Feature/ValidacionAlumnosYCoordinadoresPlantelTest.php`.

## 8. Implementación
- Ejecutar reemplazo atómico de `sp_validar_inscripcion_alumno` respetando las columnas 5NF de `bitacora_auditoria_sistema`.
- Incorporar control de respuestas en `seccion_alumnos.blade.php` para inspeccionar el cuerpo JSON incluso en errores HTTP y mostrar la causa real al usuario.
- Interconectar la acción de validación del plantel con el correo electrónico registrado en `planteles_medio_superior.correo_contacto` o `planteles_configuracion.correo_contacto`.

## 9. Pruebas
- Validación unitaria y de integración de `sp_validar_inscripcion_alumno` con usuarios `ADM` y con coordinadores adscritos.
- Prueba funcional del modal de edición de aspirante y persistencia de cambios en `personas` y `alumnos`.
- Prueba del flujo de designación de coordinador mediante `CoordinadorPlantelService`.
- Prueba del flujo de validación de plantel verificando que el correo con el token de activación es encolado/enviado y el usuario `DIR_PLANT` queda activo.

## 10. Riesgos
- Planteles que no tengan correo electrónico registrado en su catálogo: se previene alertando de inmediato en la respuesta para que el administrador capture primero el correo oficial del plantel.

## 11. Siguiente paso
Implementar `PLA-067` para la cascada geográfica estricta y el catálogo dinámico de sostenimiento/régimen.
