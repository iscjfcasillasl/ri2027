# Plan de Acción PLA-083: Refactorización Integral del Módulo "Gestión de Planteles EMS"

**Versión**: `v1.2`  
**Fecha**: `2026-10-30`  
**Agentes Responsables**: `orquestador` / `arquitecto-datos` / `backend-laravel` / `frontend-livewire-filament` / `qa-tester` / `disenador-ui-ux` / `seguridad`  
**Estado**: `Completado (100% Verde)`  

---

## 1. Contexto
El módulo "Gestión de Planteles EMS" (padrón de planteles y modal de edición) presentaba tres problemáticas críticas de arquitectura y experiencia de usuario:
1. **Flujo de Activación Bloqueado o Silencioso**: Al pulsar "Activar", planteles con expediente incompleto (sin Director asignado o sin correo electrónico institucional) generaban congelamientos de interfaz por ventanas de confirmación bloqueantes o llamadas innecesarias al backend sin feedback claro ni desbloqueo garantizado en bloques de error.
2. **Limitación Geográfica Artificial en el Modal**: El componente de localización de domicilio acotaba los desplegables de Estado y Municipio únicamente a los planteles preinscritos en el evento (Nayarit), imposibilitando la reubicación o alta de planteles en cualquier código postal o asentamiento de la República Mexicana.
3. **Deuda Técnica de Persistencia y Normalización**: Existía dispersión de consultas directas a tablas, falta de estricta normalización 3NF en la captura geográfica y necesidad de blindar la política innegociable de Cero JSON mediante Procedimientos Almacenados atómicos.

---

## 2. Objetivo
Refactorizar integralmente el módulo "Gestión de Planteles EMS" para garantizar un flujo de activación reactivo con interrupción inmediata en cliente ante expedientes incompletos, expandir el buscador geográfico al catálogo nacional completo de 159,363 asentamientos (SEPOMEX) vía `vista_consulta_codigo_postal`, asegurar persistencia relacional 3NF exclusiva mediante Stored Procedures con DTOs escalares planos (Cero JSON), y optimizar el ciclo de vida del modal con cierre automático y refresco del data-grid.

---

## 3. Metas
- Implementar validación previa en cliente para el botón `Activar`: si el plantel no tiene Director asignado o correo electrónico institucional válido, mostrar notificación Toast de advertencia inmediata sin invocar backend ni congelar la UI.
- Garantizar desbloqueo del estado `loading` del botón `Activar` en bloque `finally`.
- Crear e integrar los Procedimientos Almacenados `sp_activar_plantel_ems`, `sp_actualizar_plantel_ems` y `sp_actualizar_logotipo_plantel`.
- Conectar el buscador geográfico del modal a los 32 estados nacionales y búsqueda omnibox nacional sobre `vista_consulta_codigo_postal` con debounce de 300 ms a partir de 3 caracteres.
- Preservar íntegramente los campos de domicilio y contacto (`calle_y_numero`, `telefono`, `correo`, `sitio_web`) al conmutar o modificar la ubicación geográfica.
- Automatizar el cierre del modal (`cerrarModalEditarPlantel()`) y refresco de tabla al confirmar actualización con código 200.
- Mantener en 0 deudas el baseline de gobierno arquitectónico `AccesoDatosSpOnlyTest`.

---

## 4. Alcance
- **Base de Datos**:
  - Migración `2026_10_29_000093_procedimientos_gestion_planteles_ems_3nf_cero_json.php` con `sp_activar_plantel_ems` y `sp_actualizar_plantel_ems`.
  - Migración `2026_10_29_000094_sp_actualizar_logotipo_plantel.php` con `sp_actualizar_logotipo_plantel`.
- **Backend**:
  - Endpoints V1 en `PlantelesEmsController.php`: `POST /api/v1/planteles/activar`, `PUT /api/v1/planteles/actualizar`, `GET /api/v1/ubicaciones/buscar`, `GET /api/v1/ubicaciones/estados`, `GET /api/v1/ubicaciones/municipios`, `GET /api/v1/ubicaciones/asentamientos`.
  - Rutas equivalentes web para el panel de administración en `routes/web.php`.
  - Refactorización de `validarParticipante` y `guardar` para invocar exclusivamente los Stored Procedures aprobados.
- **Frontend**:
  - `api/public/js/modulos/directorio-ems.js`: refactorización de `validarParticipante`, `cargarEstadosComponenteCpAsentamiento`, `cargarMunicipiosComponenteCpAsentamiento`, `programarBusquedaComponenteCpAsentamiento` (300ms debounce), `buscarComponenteCpAsentamiento` y `guardarDatosPlantelEms`.
- **Testing**:
  - `tests/Feature/GestionPlantelesEmsSp3nfTest.php`: 4 pruebas automatizadas, 36 aserciones.
  - `tests/Feature/AccesoDatosSpOnlyTest.php`: 2 pruebas automatizadas, 8 aserciones.

---

## 5. Fuera de Alcance
- Módulos de InnovaTec (proyectos, prototipos, rúbricas).
- Modificación del esquema de autenticación multi-rol o login SSO.

---

## 6. Reglas Aplicables
- Cero claves primarias autoincrementales y Cero ENUMs.
- Cero JSON relacional: transferencia de datos por parámetros escalares individuales planos.
- Persistencia exclusiva vía Stored Procedures (SPs).
- Normalización geográfica relacional (3NF): `planteles_medio_superior` solo almacena la dupla `(id_asentamiento, codigo_postal)` y `calle_y_numero`.
- Exclusión por plantel y preservación de identidad por CURP.

---

## 7. Entregables
1. `api/database/migrations/2026_10_29_000093_procedimientos_gestion_planteles_ems_3nf_cero_json.php`: DDL de `sp_activar_plantel_ems` y `sp_actualizar_plantel_ems`.
2. `api/database/migrations/2026_10_29_000094_sp_actualizar_logotipo_plantel.php`: DDL de `sp_actualizar_logotipo_plantel`.
3. `api/app/Http/Controllers/PlantelesEmsController.php`: métodos V1 escalares, cero accesos directos a tablas.
4. `api/routes/api.php` y `api/routes/web.php`: rutas REST y dashboard.
5. `api/public/js/modulos/directorio-ems.js`: lógica frontend de activación, debounce, búsqueda SEPOMEX y cierre de modal.
6. `api/tests/Feature/GestionPlantelesEmsSp3nfTest.php`: suite de validación 3NF, Cero JSON y SPs.
7. Registro PLA-083 en `planes/bitacora.md`.

---

## 8. Implementación
1. **Modelado y Stored Procedures**:
   - `sp_activar_plantel_ems`: Verifica que el plantel exista, valida asignación de Director (`curp_director` 18 caracteres y nombre presente) y correo electrónico institucional válido. Si falta algún criterio, retorna `p_codigo_resultado = 400` con el mensaje descriptivo innegociable. Si cumple, asegura la existencia de registro en `directores`, transiciona el estado de participación a `'PEND_ACTIVACION'`, activa `participa_evento = 1`, ejecuta `COMMIT` y retorna `p_codigo_resultado = 200`.
   - `sp_actualizar_plantel_ems`: Recibe 13 parámetros escalares individuales (CCT, nombres, subsistema, sostenimiento, dupla geográfica, domicilio, teléfono, correo, sitio web, director). Valida en `asentamientos` la existencia de `(p_id_asentamiento, p_codigo_postal)`. Si es inválido retorna `422`. Si es válido, actualiza atómicamente `planteles_medio_superior` y `planteles_configuracion`, asegurando además el historial en `historial_directores_plantel`.
   - `sp_actualizar_logotipo_plantel`: Actualiza atómicamente la ruta del logotipo sin sentencias directas desde el ORM.
2. **Controlador y Endpoints**:
   - Construcción de métodos desacoplados con DTOs planos. Sustitución de accesos directos por consultas sobre `vista_consulta_codigo_postal` y llamadas `CALL sp_*`.
3. **Frontend y UX**:
   - `validarParticipante`: Detección en cliente de `!tieneDirector || !tieneCorreo`. Despliegue de advertencia inmediata Toast: *"No se puede activar el plantel: Debe asignar un Director y registrar un correo electrónico institucional antes de proceder."* sin llamadas de red ni spinners. En caso de cumplir, entra en estado `loading`, invoca el endpoint, muestra Toast *"Enlace de activación enviado correctamente al Director del plantel"*, actualiza `estado_validacion` a `PENDIENTE_ACTIVACION` y desbloquea el botón en bloque `finally`.
   - Buscador geográfico nacional: Conexión a `/dashboard/ubicaciones/estados` (32 estados), `/municipios`, `/asentamientos` y `/buscar?q=...` con debounce de 300 ms a partir de 3 caracteres. No asume colonia si se ingresa únicamente CP de 5 dígitos (despliega lista de asentamientos asociados).
   - Preservación de formulario: selección geográfica sin limpiar `editCalleNumero`, `editTelefono`, `editCorreo` ni `editSitioWeb`.
   - Cierre automático: al guardar cambios exitosamente, emite Toast de confirmación, invoca `this.cerrarModalEditarPlantel()`, refresca métricas y la tabla principal.

---

## 9. Pruebas
- `tests/Feature/GestionPlantelesEmsSp3nfTest.php`:
  - `test_sp_activar_plantel_rechaza_expediente_incompleto`: PASS (Retorna 400 y mensaje oficial).
  - `test_sp_activar_plantel_activa_expediente_completo`: PASS (Retorna 200 y activa en `convocatoria_planteles_participantes`).
  - `test_sp_actualizar_plantel_valida_geografia_3nf`: PASS (Rechaza 422 ubicación inválida, aprueba 200 ubicación válida).
  - `test_endpoints_api_v1_planteles_y_ubicaciones`: PASS (Catálogos nacionales de 32 estados, municipios, búsqueda CP 63200, activar y actualizar escalares).
- `tests/Feature/AccesoDatosSpOnlyTest.php`:
  - `test_el_acceso_directo_a_tablas_no_crece_respecto_al_baseline`: PASS (0 accesos directos no aprobados, baseline intacto).
  - `test_el_baseline_conserva_el_inventario_y_su_total`: PASS.

### Correcciones v1.1 (2026-10-30)
- **Migración 95** (`2026_10_30_000095_corregir_sp_actualizar_plantel_ems_historial_director.php`): `sp_actualizar_plantel_ems` escribía `vigente_hdp` (columna GENERADA) y el estado inexistente `'ACTIVO'`, lo que devolvía 500 al guardar un plantel con director. Ahora solo toca el historial si el CURP cambia, valida persona (422) y director vigente en otro plantel (422), concluye el periodo previo con `CONC` e inserta `ACT`.
- **Seguridad**: `activarPlantelV1` y `actualizarPlantelV1` quedaban sin autenticación; ahora exigen sesión con permiso de edición (403 en caso contrario).
- **`guardar()`**: ya no devuelve éxito falso; propaga `codigo_resultado` del SP (404/422/500) como JSON `success:false`.
- **Pruebas heredadas con defectos propios** corregidas: `PlantelesEmsCpAsentamientoTest` usaba la columna eliminada `asentamientos.id_cp` (ahora `codigo_postal`); `PlantelesEmsYValidacionesSeguridadTest` esperaba `tipo_sostenimiento = PUBLICO` cuando el filtro agrupa por `regimen_general` (ESTATAL, FEDERAL, ...).
- **Nueva prueba de regresión** `test_sp_actualizar_plantel_cambia_director_y_conserva_historial` (limpia sus datos porque los SPs hacen COMMIT).
- Resultado: 5 pruebas en `GestionPlantelesEmsSp3nfTest` (46 aserciones) y 32 pruebas / 420 aserciones en las 5 suites relacionadas.

---

## 10. Riesgos
- **Riesgo**: Selección de códigos postales foráneos sin asentamiento seleccionado.
  - **Mitigación**: `guardarDatosPlantelEms` valida en cliente que si se especifica CP, debe seleccionarse el `id_asentamiento` correspondiente, y `sp_actualizar_plantel_ems` valida la integridad referencial en la base de datos rechazando con código 422 cualquier inconsistencia.

---

## 11. Siguiente paso
- Realizar pruebas exploratorias en navegador mediante el subagente para validar visualmente la interactividad del modal de planteles EMS y el flujo reactivo del botón Activar.
