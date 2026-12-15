# Plan de Acción - PLA-009: Analítica Psicométrica en Python, MFA, Sesión Única Concurrente y Confidencialidad Evaluadora

**Identificador**: PLA-009  
**Versión**: v1.0  
**Fecha**: 2026-10-15  
**Agente Responsable**: `orquestador`  
**Agentes de Apoyo**: `python-analitica-ia`, `seguridad`, `backend-laravel`, `frontend-livewire-filament`, `qa-tester`  
**Estado**: Completado  

---

## 1. Contexto
Tras consolidar la Sala Virtual de Examen Cronometrado en Vivo (`PLA-008`), se requiere robustecer la seguridad institucional y la analítica científica del concurso Reto Iguana 2026. Se establecen requerimientos críticos: la provisión del usuario Super Administrador con autenticación multifactor (MFA), el control estricto de sesión única concurrente (cerrando sesiones antiguas ante nuevos inicios sin perder el avance del examen), la confidencialidad de resultados para los aspirantes hasta la verificación colegiada del Comité Evaluador, y un microservicio en Python 3.11+ para analítica psicométrica avanzada y emisión de actas y constancias con código QR.

---

## 2. Objetivo
1. Implementar en Python 3.11+ (`python-analitica-ia`) un módulo y microservicio FastAPI para analítica psicométrica (discriminación de ítems $D$, correlación biserial puntual $r_{pbi}$, detección de reactivos críticos $\ge 75\%$ de error y sesgo por subsistema DIF), generación de actas oficiales de finalistas con desempate y constancias con código QR de verificación.
2. Crear y aprovisionar la cuenta Super Administrador `admin_service@nortenayarit.tecnm.mx` con identidad CURP única y mecanismo de seguridad MFA (TOTP RFC 6238 y códigos de recuperación).
3. Implementar política de sesión única concurrente: si un usuario inicia sesión en otro equipo o ventana, la sesión previa se invalida de inmediato.
4. Garantizar la preservación incondicional del progreso del examen ante cambios de sesión o reconexiones.
5. Imponer confidencialidad de resultados al participante: las calificaciones no se muestran al alumno al concluir su examen sino hasta que el Comité Evaluador verifique y apruebe las respuestas.

---

## 3. Metas
* **Meta 1 (Módulo Python de Analítica Psicométrica)**: Desarrollar `python/analitica_psicometrica.py`, `python/generador_actas_constancias.py` y `python/servidor_analitica.py` con FastAPI, NumPy y PyMySQL.
* **Meta 2 (Super Admin y MFA)**: Crear migración con soporte MFA (`mfa_secreto`, `mfa_activo`, `token_sesion_activa`), registrar al usuario `admin_service@nortenayarit.tecnm.mx` con CURP centralizada y diseñar `SeguridadMfaService`.
* **Meta 3 (Sesión Única Concurrente)**: Middleware y servicio de sesión que detecten inicios de sesión simultáneos, invalidando la sesión vieja y generando un nuevo token activo.
* **Meta 4 (Preservación de Avance)**: Respaldar que cualquier cierre de sesión forzado mantenga el 100% de las respuestas del examen y el tiempo restante de aplicación.
* **Meta 5 (Confidencialidad de Resultados)**: Adaptar `ExamenCronometradoService` y la vista de la sala virtual para retener la visualización de calificaciones al aspirante hasta la validación oficial del Comité (`verificado_comite` y `resultados_publicados`).
* **Meta 6 (Acreditación de Calidad)**: Suites de prueba automatizadas en PHP (Pest/PHPUnit) y Python (PyTest) aprobadas al 100%.

---

## 4. Alcance
* Migración `2026_01_01_000013_agregar_mfa_sesion_unica_y_verificacion_comite.php`.
* Modelo `User.php` actualizado con campos MFA y token de sesión activa.
* Seeder / Comando para cuenta Super Admin `admin_service@nortenayarit.tecnm.mx`.
* Servicio `App\Services\SeguridadMfaService.php`.
* Middleware `App\Http\Middleware\VerificarSesionUnica.php`.
* Ajuste a `ExamenCronometradoService.php` y `sala-examen.blade.php`.
* Módulos Python en directorio `python/`.
* Pruebas automatizadas `tests/Feature/SeguridadMfaSesionUnicaTest.php` y `python/test_analitica.py`.

---

## 5. Fuera de Alcance
* Módulos de InnovaTec (proyectos y prototipos).
* Integración con hardware de biometría física.

---

## 6. Reglas Aplicables
1. **Cero claves autoincrementales**: Claves naturales y compuestas normalizadas.
2. **Cero ENUMs**: Uso de catálogos para roles y estados.
3. **Cero contraseñas en texto plano**: Hasheo obligatorio con Bcrypt (12 rounds).
4. **CURP como identidad central**: Toda cuenta (`cuentas_acceso`) debe asociarse a una `personas.curp`.
5. **Confidencialidad Académica**: El aspirante nunca ve su calificación hasta la validación oficial del Comité.
6. **Inviolabilidad de la Sesión**: Un usuario no puede operar en más de una terminal simultáneamente.

---

## 7. Entregables
1. [2026_01_01_000013_agregar_mfa_sesion_unica_y_verificacion_comite.php](file:///c:/xampp/htdocs/ciencias-basicas/api/database/migrations/2026_01_01_000013_agregar_mfa_sesion_unica_y_verificacion_comite.php): Migración de base de datos.
2. [CrearSuperAdminCommand.php](file:///c:/xampp/htdocs/ciencias-basicas/api/app/Console/Commands/CrearSuperAdminCommand.php): Comando Artisan para aprovisionar Super Admin con MFA.
3. [SeguridadMfaService.php](file:///c:/xampp/htdocs/ciencias-basicas/api/app/Services/SeguridadMfaService.php): Servicio de TOTP RFC 6238, generación de secretos y códigos de recuperación.
4. [AutenticacionSesionUnicaService.php](file:///c:/xampp/htdocs/ciencias-basicas/api/app/Services/AutenticacionSesionUnicaService.php): Servicio para la política de sesión única activa.
5. [VerificarSesionUnica.php](file:///c:/xampp/htdocs/ciencias-basicas/api/app/Http/Middleware/VerificarSesionUnica.php): Middleware para expulsión de sesiones previas en otras ventanas/equipos.
6. [User.php](file:///c:/xampp/htdocs/ciencias-basicas/api/app/Models/User.php) y [Examen.php](file:///c:/xampp/htdocs/ciencias-basicas/api/app/Models/Examen.php): Modelos adaptados con casts y atributos de seguridad.
7. [ExamenCronometradoService.php](file:///c:/xampp/htdocs/ciencias-basicas/api/app/Services/ExamenCronometradoService.php): Ocultamiento de puntajes al participante y método `verificarYPublicarPorComite`.
8. [sala-examen.blade.php](file:///c:/xampp/htdocs/ciencias-basicas/api/resources/views/livewire/sala-examen.blade.php): Panel institucional de respuestas en custodia del Comité Evaluador.
9. [analitica_psicometrica.py](file:///c:/xampp/htdocs/ciencias-basicas/python/analitica_psicometrica.py): Métricas $D$, $r_{pbi}$, reactivos críticos y DIF.
10. [generador_actas_constancias.py](file:///c:/xampp/htdocs/ciencias-basicas/python/generador_actas_constancias.py): Dictamen de finalistas con desempate y constancias con QR criptográfico.
11. [servidor_analitica.py](file:///c:/xampp/htdocs/ciencias-basicas/python/servidor_analitica.py): Microservicio FastAPI.
12. [test_analitica.py](file:///c:/xampp/htdocs/ciencias-basicas/python/test_analitica.py): Pruebas automatizadas en Python (5/5 passing).
13. [SeguridadMfaSesionUnicaTest.php](file:///c:/xampp/htdocs/ciencias-basicas/api/tests/Feature/SeguridadMfaSesionUnicaTest.php): Suite Feature en Laravel (4/4 passing).

---

## 8. Implementación
1. **Analítica Psicométrica Avanzada en Python 3.11+**:
   - Implementado en `AnalizadorPsicometrico`: cálculo de dificultad $p$, discriminación de Kelly $D = P_{\text{sup}} - P_{\text{inf}}$, correlación biserial puntual $r_{pbi}$, detección de reactivos críticos (error $\ge 75\%$) y sesgo diferencial de ítems (DIF) entre subsistemas escolares.
   - Microservicio FastAPI con endpoints REST `/analitica/reactivo`, `/actas/finalistas` y `/constancias/generar`.
2. **Generación de Actas Oficiales y Constancias con QR**:
   - `dictaminar_finalistas`: Aplica estrictamente los 3 criterios de desempate de la convocatoria: 1) Calificación final obtenida (DESC), 2) Menor duración de examen en segundos (ASC), 3) Aciertos en reactivos de máxima dificultad Nivel 3 (DESC).
   - Generación de token criptográfico HMAC-SHA256 y renderizado de código QR en base64 para validación pública institucional en `/verificar/{token}`.
3. **Super Administrador y Mecanismo MFA**:
   - Aprovisionado el usuario oficial `admin_service@nortenayarit.tecnm.mx` con identidad central CURP `ADMI010101HNNSXX01` y rol `ADM`.
   - Autenticación multifactor activada con secretos Base32 RFC 6238, tolerancia de reloj $\pm 30$s, y códigos de recuperación de emergencia encriptados con Bcrypt.
4. **Política de Sesión Única Concurrente**:
   - `AutenticacionSesionUnicaService` rota un token UUID único en cada inicio de sesión.
   - `VerificarSesionUnica` invalida inmediatamente la sesión abierta en cualquier ventana o equipo anterior.
   - Resguardo incondicional: Cada interacción en el examen es guardada al instante en `respuestas_alumnos`, por lo que el alumno puede iniciar sesión en otro equipo y retomar su examen con 100% de sus respuestas intactas.
5. **Confidencialidad de Resultados para Participantes**:
   - En `ExamenCronometradoService`, `calificacion_obtenida` y `aciertos` se mantienen en `null` para la sesión del alumno hasta que el Comité Evaluador aprueba y publica oficialmente los resultados (`verificado_comite = true` y `resultados_publicados = true`).
   - La interfaz muestra el panel oficial "Respuestas en Custodia del Comité Evaluador".

---

## 9. Pruebas
- Suite Python: `python python/test_analitica.py` (5 pruebas, 0 fallos).
- Suite Laravel: `php artisan test tests/Feature/SeguridadMfaSesionUnicaTest.php` (4 pruebas, 31 aserciones, 0 fallos).
- Suite Global Laravel: 31 pruebas feature (247 aserciones, 0 fallos).

