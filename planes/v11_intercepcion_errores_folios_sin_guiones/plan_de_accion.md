# Plan de Acción - PLA-011: Intercepción Global de Errores Técnicos y Folios Sin Guiones Ni Espacios

**Identificador**: PLA-011  
**Versión**: v1.0  
**Fecha**: 2026-10-15  
**Agente Responsable**: `orquestador`  
**Agentes de Apoyo**: `seguridad`, `backend-laravel`, `disenador-ui-ux`, `qa-tester`  
**Estado**: Completado  

---

## 1. Contexto
Durante el inicio de sesión con la cuenta de Super Administrador en la interfaz web pública, se detectó una fuga de detalle técnico en pantalla (`SQLSTATE[42S22]: Column not found: 1054 Unknown column 'email' in 'where clause'`), originada por la discrepancia entre el nombre de columna del framework (`email`) y la entidad en español normalizada (`correo_acceso`), aunado a la falta de intercepción de excepciones a nivel global y de controlador. Asimismo, el usuario estableció como regla prioritaria institucional que **jamás se deben mostrar detalles técnicos de errores a los usuarios finales** y que **todos los folios del certamen deberán generarse estrictamente sin guiones y sin espacios**.

---

## 2. Objetivo
1. Erradicar por completo la exposición de detalles técnicos (SQLSTATE, nombres de tablas, columnas o stack traces) ante cualquier usuario en todas las capas del sistema.
2. Interceptar de forma global y en controladores cualquier excepción no controlada, registrándola de manera privada en logs internos y retornando únicamente mensajes institucionales amigables y comprensibles.
3. Incorporar columna virtual generada `email` sobre `cuentas_acceso` para garantizar interoperabilidad transparente con guardas y paquetes que consulten por correo.
4. Adaptar de forma transversal los generadores de folios (`RegistroParticipanteService`, `RegistroAspirante`, `AsignadorExamenService`, `EvaluacionPsicometricaService`) para producir claves continuas compactas **sin guiones (`-`) y sin espacios (` `)**.

---

## 3. Metas
* **Meta 1 (Cero Fugas Técnicas)**: Interceptar excepciones en `bootstrap/app.php`, `AuthController.php` y vistas Blade (`login.blade.php`, `errors/custom.blade.php`).
* **Meta 2 (Ambiente Seguro sin Debug)**: Establecer `APP_DEBUG=false` y configuración en español en `.env`.
* **Meta 3 (Compatibilidad de Autenticación)**: Migración `2026_01_01_000015_agregar_columna_virtual_email_cuentas_acceso.php` y alineación del modelo `Role` y `User`.
* **Meta 4 (Folios sin Guiones ni Espacios)**: Normalización en generadores de folios de participantes, inscripciones, exámenes y psicometría (`FOLIOPART...`, `INS...`, `EX...`, `EV...`).
* **Meta 5 (Certificación de Pruebas)**: Agregar y ejecutar pruebas automatizadas validando la no exposición de errores y el formato continuo de folios.

---

## 4. Alcance
- `api/bootstrap/app.php`: Manejador global de excepciones con sanitización para API JSON y vistas HTML.
- `api/resources/views/errors/custom.blade.php`: Plantilla institucional ITNN para errores HTTP 500/404 sin información sensible.
- `api/app/Http/Controllers/AuthController.php`: Intercepción de login, compatibilidad multidentificador (`email`, `correo_acceso`, `curp`).
- `api/resources/views/auth/login.blade.php`: Filtro regex en frontend contra palabras clave técnicas (`SQLSTATE`, `Exception`, `where clause`, etc.).
- `api/.env`: `APP_DEBUG=false`, `APP_LOCALE=es`.
- `api/database/migrations/2026_01_01_000015_agregar_columna_virtual_email_cuentas_acceso.php`.
- `api/app/Models/Role.php` y `api/app/Models/User.php`.
- `api/app/Services/RegistroParticipanteService.php`: Formato `FOLIOPART{CONVOCATORIA}{CURP}`.
- `api/app/Livewire/RegistroAspirante.php`: Formato `INS{ANIO}{CURP10}`.
- `api/app/Services/AsignadorExamenService.php`: Formato `EX{EJE}{CURP6}{TIMESTAMP}`.
- `api/app/Services/EvaluacionPsicometricaService.php`: Formato `EV{TIPO}{CURP8}{TIMESTAMP}`.
- `api/tests/Feature/PanelEvaluadorYActivacionMfaTest.php`: Tests de intercepción y validación de folios limpios.

---

## 5. Fuera de Alcance
- Modificación de bases de datos externas ajenas a `retoIguana`.
- Módulos de InnovaTec.

---

## 6. Reglas Aplicables
1. **Regla de Oro de Seguridad y UX**: Jamás exponer mensajes crudos de base de datos ni excepciones técnicas al usuario.
2. **Folios Continuos**: Estrictamente `preg_replace('/[^A-Z0-9]/', '', ...)` sin guiones ni espacios.
3. **Cero claves autoincrementales y Cero ENUMs**: Se mantiene íntegro el modelo relacional normalizado.
4. **Dominio en Español**: Entidades maestras `cuentas_acceso(correo_acceso)` preservadas como fuente canónica de verdad.

---

## 7. Entregables
1. Migración `2026_01_01_000015_agregar_columna_virtual_email_cuentas_acceso.php`.
2. Interceptor global de excepciones en `bootstrap/app.php`.
3. Plantilla de error institucional `resources/views/errors/custom.blade.php`.
4. Controlador `AuthController.php` y vista `login.blade.php` reforzados.
5. Generadores de folios actualizados en los 4 servicios y componentes centrales.
6. 40 pruebas automatizadas aprobadas (306 aserciones) en `php artisan test`.

---

## 8. Implementación
1. **Intercepción de Excepciones**:
   - Se configuró el cierre `$exceptions->render()` en `bootstrap/app.php`. Las excepciones se canalizan a `Log::error()` con metadatos de depuración, mientras que a las solicitudes API se les retorna un mensaje homogéneo en formato JSON y a las solicitudes web la vista `errors.custom`.
   - En `login.blade.php` se implementó validación defensiva en Javascript para descartar cualquier mensaje que contenga patrones como `SQLSTATE`, `Unknown column` o `where clause`.
2. **Autenticación sin Fugas**:
   - Se añadió la columna virtual `email` mapeando en tiempo real a `correo_acceso` en `cuentas_acceso`.
   - Se actualizó el modelo `Role` y las relaciones `role()` y `rol()` en `User`.
   - El método `login` de `AuthController` implementa bloque `try/catch` integral y autenticación mediante `Hash::check`.
3. **Generación de Folios sin Guiones ni Espacios**:
   - `generarFolioParticipante`: `FOLIOPART{CONVOCATORIA}{CURP}` (ej. `FOLIOPARTCONV2026ALUM080808HNNRXX01`).
   - `folio_inscripcion`: `INS{ANIO}{CURP10}` (ej. `INS2026ALUM080808`).
   - `folio_examen`: `EX{EJE}{CURP6}{TIMESTAMP}` (ej. `EXMATALUM08261015181735`).
   - `folio_evaluacion_psi`: `EV{TIPO}{CURP8}{TIMESTAMP}` (ej. `EVVOCALUM0808261015181735`).

---

## 9. Pruebas
- Suite `tests/Feature/PanelEvaluadorYActivacionMfaTest.php`: 9 pruebas ejecutadas y aprobadas exitosamente (59 aserciones).
- Suite integral del sistema: 40 pruebas aprobadas (306 aserciones), certificando cero fallos ni regresiones.

---

## 10. Riesgos
- **Riesgo**: Que interfaces heredadas esperen guiones al parsear folios.
  - **Mitigación**: Los modelos utilizan búsquedas exactas por clave primaria (`where('folio_examen', ...)`), por lo que la ausencia de separadores optimiza el almacenamiento, indexación y legibilidad.

---

## 11. Siguiente paso
- Continuar con el simulacro de carga concurrente y generación masiva de actas con códigos QR.
