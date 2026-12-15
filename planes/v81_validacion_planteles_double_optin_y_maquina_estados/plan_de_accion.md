# Plan de Acción PLA-081: Validación de Planteles EMS con Double Opt-In, Prevalidación de Requisitos y Máquina de Estados

## 1. Contexto
Al intentar validar un plantel de Educación Media Superior (EMS) desde el panel institucional (`/dashboard/admin?modulo=planteles`), el botón de acción se quedaba en estado de carga infinito ("Procesando..."), bloqueando la interfaz de usuario.
El análisis de causa raíz evidenció:
1. Ausencia de prevalidación de los dos requisitos obligatorios:
   - **Requisito A**: Existencia de correo electrónico institucional/contacto del plantel.
   - **Requisito B**: Director de plantel asignado (persona o datos del titular vigentes).
2. Carencia de un bloque `finally` en la llamada asíncrona del cliente (`directorio-ems.js`), impidiendo restaurar el estado del botón en caso de error HTTP o fallo de validación.
3. El proceso de validación requería formalizarse mediante un flujo de confirmación transaccional **Double Opt-In** por correo electrónico hacia el Director con token seguro (TTL 48 horas) y una máquina de estados de cuatro estados (`INCOMPLETO`, `PENDIENTE_ACTIVACION`, `ACTIVO` / `VALIDADO`, `EXPIRADO`).

## 2. Objetivo
Corregir el bug del estado de carga infinito en el frontend y reestructurar la lógica de validación backend/frontend implementando la prevalidación estricta de correo y director, el flujo Double Opt-In con enlace de activación temporal y la máquina de estados completa del plantel EMS.

## 3. Metas
- Implementar prevalidación visual y asíncrona en frontend impidiendo el estado `loading` y notificando mensajes exactos según los requisitos faltantes.
- Envolver obligatoriamente toda llamada asíncrona en bloques `try/catch/finally` garantizando la reactivación del botón disparador.
- Diseñar la máquina de 4 estados (`INCOMPLETO`, `PENDIENTE_ACTIVACION`, `ACTIVO`, `EXPIRADO`) con catálogo `cat_estados_participacion_plantel` normalizado y badges semánticos en el data-grid.
- Modelar e implementar los Stored Procedures atómicos `sp_iniciar_activacion_plantel` y `sp_confirmar_activacion_plantel` para el ciclo de vida del token de activación (48h TTL) y conmutación de participación.
- Exponer endpoints web (`/activar-plantel/{token}`) y API REST (`/api/planteles/confirmar-activacion`) para la confirmación del Director.
- Diseñar la plantilla de correo institucional `emails.activacion_director_plantel` con enlace formal y botón de acción.
- Mantener la regla Zero-Trust SP-Only (`AccesoDatosSpOnlyTest`) con cero deudas y cobertura automatizada del 100% en la suite de planteles.

## 4. Alcance
- Base de datos: Migración `2026_10_29_000091_maquina_estados_validacion_plantel_double_optin.php` con estados `PEND_ACTIVACION` y `EXPIRADO`, y procedimientos `sp_iniciar_activacion_plantel` y `sp_confirmar_activacion_plantel`.
- Backend Laravel: `PlantelesEmsController.php` (métodos `index`, `validarParticipante`, `confirmarActivacionPlantel` y `confirmarActivacionPlantelApi`), `routes/web.php`, `routes/api.php`, `ActivacionDirectorPlantelMailable.php`.
- Frontend: `public/js/modulos/directorio-ems.js`, `resources/views/dashboard/modulos/seccion_directorio_ems.blade.php`, `resources/views/emails/activacion_director_plantel.blade.php`, `resources/views/errors/activacion_invalida.blade.php`.
- Pruebas automatizadas: `tests/Feature/ValidacionPlantelDoubleOptInTest.php` (7 casos de prueba integrales).

## 5. Fuera de alcance
- Módulos de InnovaTec, rúbricas de prototipos o ferias de proyectos.
- Alteración de claves primarias naturales o introducción de tipos ENUM / JSON estructurales.

## 6. Reglas aplicables
- Reglas Técnicas Absolutas del Reto Iguana (cero autoincrementales, cero ENUMs, dominio 100% en español, persona por CURP).
- Política Zero-Trust: lecturas exclusivas mediante vistas (`vw_*`) y escrituras mediante Stored Procedures (`sp_*`).
- Cierre estricto de UI asíncrona mediante cláusulas `finally`.
- Accesibilidad visual y lineamientos de diseño institucional ITNN (Teal `#0F766E`, Oro `#C5A059`, Slate `#0F172A`).

## 7. Entregables
1. **Migración DDL / Procedimientos Almacenados**: `api/database/migrations/2026_10_29_000091_maquina_estados_validacion_plantel_double_optin.php`.
2. **Controlador y Endpoints REST/Web**: `PlantelesEmsController.php` con contratos de respuesta HTTP 400 (`MISSING_REQUIREMENTS`), HTTP 200 (`ACTIVATION_EMAIL_SENT`) y HTTP 200 (`PLANTEL_ACTIVATED`).
3. **Módulo Frontend**: `directorio-ems.js` y `seccion_directorio_ems.blade.php` con columna "Estado", badges y desbloqueo garantizado en `finally`.
4. **Plantillas Institucionales**: `activacion_director_plantel.blade.php` y `activacion_invalida.blade.php`.
5. **Suite de Pruebas Feature**: `ValidacionPlantelDoubleOptInTest.php` con 7 pruebas que cubren todos los escenarios de éxito, rechazo y expiración.

## 8. Implementación
- Se ejecutó la migración 91 insertando los estados `PEND_ACTIVACION` y `EXPIRADO` en `cat_estados_participacion_plantel`, y creando `sp_iniciar_activacion_plantel` y `sp_confirmar_activacion_plantel`.
- En `PlantelesEmsController.php`, se programó la prevalidación de `correo` y `director_id` retornando HTTP 400 estructurado. Si se cumplen ambos, se genera un token criptográfico de 64 caracteres con 48 horas de vigencia y se envía el correo al Director mediante `ActivacionDirectorPlantelMailable`.
- Se añadieron las rutas web `/activar-plantel/{token}` y API `/api/planteles/confirmar-activacion` para resolver tokens vigentes, transicionar estados a `ACTIVO` (`CONF`), activar cuentas de Director o marcar como `EXPIRADO`.
- En `directorio-ems.js`, se añadió prevalidación inmediata en el cliente antes de disparar peticiones de red, emitiendo los tres textos normativos de advertencia según la ausencia de correo, director o ambos. La llamada asíncrona se protegió con `try/catch/finally` asegurando que el botón vuelva a su estado habilitado.
- Se corrigió la cabecera del data-grid en `seccion_directorio_ems.blade.php` agregando la columna `ESTADO` y adaptando `renderizarTablaPlanteles` con badges `INCOMPLETO`, `PENDIENTE`, `ACTIVO`, `EXPIRADO` y botones contextuales ("Activar", "Reenviar", "Reactivar").

## 9. Pruebas
- Suite `ValidacionPlantelDoubleOptInTest.php`: 7 tests, 31 aserciones, 100% aprobadas.
- Suite `ValidacionAlumnosYCoordinadoresPlantelTest.php`: 4 tests, 33 aserciones, 100% aprobadas.
- Suite `PlantelesEmsYValidacionesSeguridadTest.php`: 10 tests, 150 aserciones, 100% aprobadas.
- Guardián `AccesoDatosSpOnlyTest.php`: 2 tests, 8 aserciones, 0 deudas en baseline SP-Only.
- Verificación visual en navegador: tabla cargada con 6 columnas, KPIs reales, estados semánticos y botones dinámicos.

## 10. Riesgos
- Reenvío excesivo de tokens de activación: mitigado mediante validación de estado existente y actualización segura en `cuentas_acceso` y `convocatoria_planteles_participantes`.
- Desfase horario en validación de 48 horas: resuelto mediante timestamps basados en hora del servidor MySQL/MariaDB (`NOW()`).

## 11. Siguiente paso
Entrega al usuario y certificación de los entregables del módulo.
