# Plan de Acción - Versión 37: Resolución de Validación MFA Google, Reutilización de Historial por CURP, ABAC de Coordinador, Soporte Multimedia IQ, Edición en Caliente de Tests y Notificaciones Institucionales

**Identificador del Plan**: `PLA-037`  
**Versión**: `v1.0`  
**Fecha de Emisión**: 2026-10-19  
**Agente Responsable**: `orquestador` (con `backend-laravel`, `frontend-livewire-filament`, `arquitecto-datos`, `seguridad`, `qa-tester`)  
**Estado**: **Completado**  

---

## 1. Contexto

Durante las pruebas de acceso federado institucional con Google Workspace (`@nortenayarit.tecnm.mx`), el sistema despachaba correctamente el código numérico de verificación de 6 dígitos al correo registrado del usuario, pero ante la pérdida del estado de sesión por redirecciones cruzadas entre el proveedor OAuth y el host local, la pantalla de validación no se presentaba, cayendo en un error genérico `errors.custom`. Asimismo, la aplicación emitía cuadros emergentes nativos del navegador (`alert(...)`) que mostraban "localhost dice" en lugar de componentes institucionales. Finalmente, se plantearon especificaciones académicas y de negocio clave para el evento Reto Iguana 2027:
1. Reutilización de datos históricos de aspirantes y detección por CURP.
2. Restricción estricta de inscripción única en la convocatoria activa.
3. Filtrado de escuelas de procedencia que hayan confirmado su participación (`participa_evento = 1`).
4. Estructura relacional 5NF para preguntas, opciones y evaluación, donde exclusivamente el coordinador asignado al plantel puede validar a sus alumnos (política ABAC).
5. Notificación por correo electrónico con doble logotipo institucional oficial (ITNN y Reto Iguana) en cabecera y pie, estatus dinámico y código QR de verificación rápida.
6. Envío automatizado asíncrono (`ShouldQueue`) de reportes de resultados tras enviar test psicométricos, IQ o de conocimientos STEM.
7. Almacenamiento e integración de preguntas con imágenes y estímulos gráficos (matrices progresivas y razonamiento espacial) en rutas relativas seguras (`ruta_imagen`).
8. Módulo de gestión y edición en caliente de preguntas de exámenes y tests desde la plataforma sin modificar código ni base de datos.

---

## 2. Objetivos y Metas

* **Meta 1 (MFA Google)**: Garantizar la persistencia y despliegue ininterrumpido de la pantalla de validación MFA por correo mediante el parámetro explícito `?mfa=1`, sesión web persistente, opciones de reenvío y cancelación.
* **Meta 2 (Mensajes Institucionales)**: Interceptar transversalmente todo intento de invocación de alertas nativas del navegador (`window.alert`) reemplazándolas por el diálogo modal de identidad institucional TecNM / ITNN (`mostrarAvisoInstitucional`).
* **Meta 3 (Historial y Unicidad por CURP)**: Autocompletar datos personales, georeferenciados y antecedentes escolares al ingresar la CURP si ya existen en `personas` o `alumnos`, bloqueando intentos de re-inscripción en la misma convocatoria activa.
* **Meta 4 (Filtro EMS Participante)**: Restringir los selectores del wizard de registro para presentar únicamente los planteles confirmados con `participa_evento = 1`.
* **Meta 5 (ABAC de Coordinador 5NF)**: Crear la vista SQL `vw_alumnos_coordinador_plantel` y el Stored Procedure `sp_validar_inscripcion_alumno` para que solo el coordinador o director adscrito al plantel del alumno pueda validar o emitir observaciones de su ficha.
* **Meta 6 (Plantillas de Correo con Doble Logotipo y QR)**: Actualizar `NotificacionPreRegistroMailable` y diseñar `NotificacionResultadosEvaluacionMailable` (ambos en colas asíncronas `ShouldQueue`) con logotipos incrustados vía CID de ITNN y Reto Iguana, estatus dinámico y código QR de verificación institucional.
* **Meta 7 (Soporte Multimedia y Rutas Relativas)**: Agregar columnas `ruta_imagen` en tablas de reactivos y opciones, sembrando recursos vectoriales SVG (`images/tests/iq/matriz_progresiva_iq004.svg`) que nunca sufran de enlaces rotos.
* **Meta 8 (Edición en Caliente de Tests)**: Construir `BancoReactivosController` y la interfaz interactiva `seccion_banco_reactivos.blade.php` para editar en tiempo real planteamiento, instrucciones, recursos visuales, opciones, ponderaciones y conmutar el estado activo/inactivo.

---

## 3. Entregables Técnicos

1. **Migración DDL 37** (`2026_01_01_000037_agregar_multimedia_reactivos_iq_y_politicas_coordinador.php`):
   - Columnas `ruta_imagen` en `reactivos_psicometricos`, `opciones_psicometricas`, `reactivos` y `opciones_respuesta`.
   - Vista SQL `vw_alumnos_coordinador_plantel` (5NF con joins hacia `personas`, `alumnos`, `planteles_medio_superior` y `convocatorias`).
   - Stored Procedure `sp_validar_inscripcion_alumno(folio, curp_coord, nuevo_estado, observaciones)` con validación ABAC y auditoría inmutable en `bitacora_auditoria_sistema`.
2. **Controlador y Vistas de Autenticación**:
   - `LoginWebController.php`: Redirección con `redirect()->route('login', ['mfa' => 1])`, método `reenviarMfaGoogle` y persistencia en sesión.
   - `resources/views/auth/login_plataforma.blade.php`: Tarjeta de validación MFA con caja centralizada de 6 dígitos numéricos, máscara, botón de confirmación, reenvío y regreso.
   - `resources/views/errors/custom.blade.php`: Rediseño con paleta navy/teal y botones claros de retorno y nuevo inicio de sesión.
3. **Mails y Notificaciones Asíncronas**:
   - `app/Mail/NotificacionPreRegistroMailable.php` & `resources/views/emails/notificacion_pre_registro.blade.php`: Doble logotipo oficial en cabecera y pie, estatus dinámico y código QR de verificación.
   - `app/Mail/NotificacionResultadosEvaluacionMailable.php` & `resources/views/emails/notificacion_resultados_evaluacion.blade.php`: Reporte asíncrono de resultados por email para exámenes STEM, inventario RIASEC y test de IQ.
   - Despacho automático en `ExamenCronometradoService::finalizarExamen` y `EvaluacionPsicometricaService::finalizarEvaluacion`.
4. **Módulo de Gestión Centralizada y Edición en Caliente**:
   - `app/Http/Controllers/BancoReactivosController.php`: Endpoints `index`, `actualizar` y `conmutarEstado` con validación RBAC para `DPTO_ACAD`, `SUB_ACAD`, `ADM` y `SUPER_ADMIN`.
   - `resources/views/dashboard/modulos/seccion_banco_reactivos.blade.php`: Pestañas STEM vs. Psicométrico/IQ, filtros por eje, previsualización de estímulos gráficos y modal de edición en caliente.
5. **Políticas de Coordinador y Alumnos**:
   - `ResultadosInstitucionalesController.php`: Endpoints `validarInscripcionAlumno` y `obtenerAlumnosCoordinador`.
   - `seccion_alumnos.blade.php`: Botones interactivos para validación por coordinador escolar con intercepción ABAC.
6. **Alertas Institucionales**:
   - `layouts/dashboard.blade.php`: Intercepción de `window.alert` y sustitución por `mostrarAvisoInstitucional`.
7. **Suite de Pruebas Automatizadas**:
   - `tests/Feature/FlujoMfaHistorialValidacionTest.php`: 6 pruebas de integración pasando al 100%.

---

## 4. Verificación y Resultados

* `php artisan test --filter=FlujoMfaHistorialValidacionTest`: **6 passed (193 assertions)**.
* `php artisan test --filter=RegistroAspiranteAutocompletadoTest`: **9 passed (69 assertions)**.
* Cero claves autoincrementales añadidas.
* Cero ENUMs en base de datos.
* Rutas relativas indestructibles para recursos gráficos en el servidor.
