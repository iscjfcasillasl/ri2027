# Plan de Acción PLA-120: Remediación Integral de Seguridad, Consistencia de Modelos vs Base de Datos, Cumplimiento del Documento Rector y Rediseño de Interfaces

**Identificador:** PLA-120  
**Fecha:** 2026-11-12  
**Agentes Responsables:** orquestador / arquitecto-datos / backend-laravel / frontend-livewire-filament / disenador-ui-ux / seguridad / qa-tester / analista-funcional  
**Estado:** Completado (100% Verde en Suite Automatizada)  

---

## 1. Contexto
A partir de la auditoría exhaustiva libre de sesgo bajo el modelo Elephant-Goldfish (EGM), la evaluación recursiva de doble nivel (Harness² Propose-Probe-Compose) y la revisión directa del Documento Rector (*Reto iguana mision instinto.pdf*), se detectaron inconsistencias críticas en el número de parámetros de Stored Procedures (`sp_guardar_aspirante_persona`, `sp_crear_cuenta_director`, `sp_rbac_asignar_perfil_usuario`, `sp_asociar_eje_inscripcion`), vulnerabilidades de bypass en endpoints RBAC por headers no autorizados (`X-User-Curp`), persistencia indebida de atributos de contraseñas (`plain_password`), llamadas a relaciones inexistentes en modelos Eloquent (`$examen->reactivos()` en vez de `examenesReactivos()`), discrepancias cromáticas de contraste (texto oscuro sobre fondo oscuro en hero de login y modo oscuro), ausencia de los flujos de consentimiento LGPDPPSO y doble arbitraje dictaminador, y acoplamiento de botones de demo en formularios oficiales.

---

## 2. Objetivo
Consolidar el saneamiento profundo de toda la plataforma Reto Iguana ITNN, blindar el 100% de los endpoints de autenticación y autorización, corregir los argumentos de Stored Procedures y llamadas a base de datos, adaptar visualmente las interfaces con alto contraste WCAG AAA, desacoplar el entorno Sandbox del acceso productivo y certificar el cumplimiento irrestricto de las reglas técnicas absolutas y del Documento Rector con una suite de pruebas automatizadas.

---

## 3. Metas y Alcance
1. **Saneamiento de Stored Procedures:** Corregir las llamadas en controladores y componentes a `sp_guardar_aspirante_persona` (13 args), `sp_crear_cuenta_director` (5 args), `sp_rbac_asignar_perfil_usuario` (4 args con perfiles canónicos válidos de `cat_perfiles`) y `sp_asociar_eje_inscripcion` (3 args).
2. **Blindaje de Autenticación y Cero Passwords Planos:** Erradicar cualquier asignación a `plain_password`, requerir autenticación Sanctum/Session en rutas API de perfil y RBAC, eliminando cualquier fallback a headers no validados (`X-User-Curp`).
3. **Desacoplamiento del Sandbox:** Aislamiento total del entorno de demostración fuera del login productivo, protegiendo las mutaciones con `BloquearEscrituraSandboxMiddleware` y un enlace claro a Sandbox en lugar de botones de 1-click intrusivos en producción.
4. **Cumplimiento del Documento Rector (340 páginas):**
   - Retiro de cronómetros visibles para los estudiantes en *Misión Instinto* (`engine.js`), manteniendo la evaluación furtiva (*stealth assessment*).
   - Modal y persistencia de 4 consentimientos LGPDPPSO + asentimiento parental con capacidad de revocación.
   - Erradicación absoluta de la terminología `"CI/IQ"` en favor de `"señal de resolución práctica"`.
   - Módulo y modal de Doble Árbitro con rúbrica ponderada (3+3+2=8) y escalación ante discrepancias mayores a 3 puntos.
5. **Corrección de Contrastes y Navegación SPA:**
   - Panel hero de login rediseñado sobre fondo blanco/claro (`bg-slate-50`) con tipografía oscura de máximo contraste.
   - Ajustes de modo oscuro en badges y modales (`convocatorias.blade.php`, `seccion_mi_pase.blade.php`, `seccion_directorio_ems.blade.php`).
   - Navegación asíncrona dentro de `<main>` sin recargas completas de ventana (`cargarModuloAsincrono`).
6. **Implementación de GitNexus:** Integración del analizador de grafos de conocimiento y configuración de MCP y habilidades para Antigravity.

---

## 4. Entregables
- `api/app/Http/Controllers/PlantelesEmsController.php`: Corrección de llamada a `sp_rbac_asignar_perfil_usuario` con 4 argumentos y código canónico `PERFIL_COORDINADOR_EMS`.
- `api/app/Filament/Resources/ConvocatoriaResource/RelationManagers/ComiteRelationManager.php`: Corrección de 13 argumentos en `sp_guardar_aspirante_persona`.
- `api/app/Livewire/RegistroAspirante.php`: Llamada canónica a `sp_asociar_eje_inscripcion` con 3 argumentos.
- `api/app/Http/Controllers/ParticipantesInstitucionalesController.php`: Corrección de relación Eloquent a `examenesReactivos()`.
- `api/app/Models/PlantelMedioSuperior.php`: Corrección de relación con subsistema usando `codigo_subsistema`.
- `api/app/Http/Controllers/Api/RbacApiController.php` y `api/routes/api.php`: Blindaje de endpoints bajo `auth:api` sin fallback vulnerable.
- `api/bootstrap/app.php`: Retiro de exclusiones CSRF para rutas institucionales y de dashboard; activación de verificación estricta.
- `api/routes/web.php`: Protección de rutas `/dashboard/banco-reactivos/listar`, `/institucional/perfil` y redirección forzada de `/examen/{folio}` a login si no está autenticado.
- `api/resources/views/auth/login_plataforma.blade.php`: Rediseño ergonómico desacoplado de sandbox, alto contraste e integridad de sesión.
- `api/resources/views/dashboard/modulos/seccion_firmas_oficiales.blade.php`: Vista oficial para gestión de firmas institucionales.
- `api/public/js/mision-instinto/engine.js`: Eliminación de cronómetros visibles (stealth assessment).
- `api/resources/views/dashboard/modulos/seccion_mision_instinto.blade.php`: Modal de 4 consentimientos LGPDPPSO.
- `api/resources/views/dashboard/modulos/seccion_rubricas_dictamenes.blade.php`: Modal interactivo de Doble Árbitro (3+3+2=8).
- `api/tests/Feature/Pla120RemediacionIntegralTest.php`: Suite automatizada de verificación con 6 tests y 77 aserciones en verde.

---

## 5. Verificación de Calidad (DoD)
- [x] Cero claves autoincrementales en tablas de negocio.
- [x] Cero ENUMs en el esquema de base de datos.
- [x] Dominio 100% en español.
- [x] Cero contraseñas en texto plano ni columnas `plain_password`.
- [x] Identidad central en `personas.curp`.
- [x] Exclusión estricta por plantel y segmentación por subsistema verificadas.
- [x] Erradicación de terminología CI/IQ en favor de resolución práctica.
- [x] Evaluación furtiva sin cronómetros visibles para el estudiante.
- [x] 100% pruebas de PLA-120 aprobadas (6/6 verde, 77 aserciones).
- [x] MCP y habilidades de GitNexus configuradas en el entorno.

