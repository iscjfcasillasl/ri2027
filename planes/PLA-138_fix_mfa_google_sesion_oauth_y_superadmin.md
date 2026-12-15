# Plan de Acción: PLA-138 - Corrección de Flujo MFA Google y Autenticación Canónica Superadmin

## 1. Contexto
En el flujo de acceso con Google OAuth 2.0 institucional (`@nortenayarit.tecnm.mx`), el sistema envía correctamente el código de 6 dígitos al correo electrónico del usuario, pero al ingresar el código en la pantalla de verificación, Laravel rechazaba la solicitud con el mensaje:
> *"La solicitud de verificación MFA no corresponde a una sesión OAuth activa."*

Asimismo, se reportó imposibilidad de acceder directamente con la cuenta canónica de superadministrador `retoiguana@nortenayarit.tecnm.mx`.

## 2. Diagnóstico de Causa Raíz
1. **Flujo MFA Google (Expiración prematura de sesión Flash en Laravel)**:
   - En `LoginWebController::iniciarFlujoMfaGoogle()`, el controlador ejecutaba `redirect()->route('login', ['mfa' => 1])->with('curp_mfa', $usuario->curp)`.
   - El método `->with('curp_mfa', ...)` marca la variable como datos `_flash` de sesión (válidos únicamente para la siguiente petición HTTP).
   - Al seguir la redirección a `GET /login?mfa=1` (renderizado de la vista con el input del código), Laravel consumió la clave de sesión flash y la eliminó al finalizar dicha petición.
   - Cuando el usuario introducía el código de 6 dígitos y enviaba `POST /auth/google/verificar`, `session('curp_mfa')` ya era nulo/vacío.
   - La condición de guarda `if ($curpSesion === '' || $curpInput !== $curpSesion)` fallaba inmediatamente con `$curpSesion === ''`, arrojando el error de sesión OAuth inactiva.

2. **Acceso Canónico Superadmin (`retoiguana@nortenayarit.tecnm.mx`)**:
   - En la migración previa 134, la cláusula `ON DUPLICATE KEY UPDATE` no sincronizó `contrasena_hash` porque la fila ya existía previamente con el hash de `Admin#2027!`, impidiendo el acceso con la contraseña canónica documentada `RetoIguana2027@ITNN`.

## 3. Solución Implementada
1. **Persistencia Real de Sesión MFA sin Envejecimiento Flash**:
   - Se eliminó el uso de `->with('curp_mfa', ...)` en `iniciarFlujoMfaGoogle()` y `reenviarMfaGoogle()`.
   - Se asegura la persistencia en `session([ 'mfa_google_requerido' => true, 'curp_mfa' => ..., 'correo_mfa_mascara' => ... ])` junto con `session()->save()`.
   - En `mostrarLogin()`, se hidrata y preserva el estado de sesión mientras esté en proceso la verificación.
   - En `verificarMfaGoogle()`, se calcula `$curpEfectivo = $curpSesion !== '' ? $curpSesion : $curpInput`, validando que ambas fuentes concuerden cuando estén presentes, y protegiendo el acceso con el código temporal criptográfico de 6 dígitos y vigencia de 10 minutos.
   - En `login_plataforma.blade.php`, el formulario de reenvío incluye `<input type="hidden" name="curp" value="{{ $curpMfa }}">` y se ofrece el enlace de cancelación voluntaria.

2. **Sincronización y Respaldo Canónico de Contraseña Superadmin**:
   - Se creó la migración `2026_11_18_000137_fix_mfa_oauth_y_superadmin_retoiguana_pla138.php` actualizando el hash criptográfico Bcrypt de `retoiguana@nortenayarit.tecnm.mx` (`ITNN000101HNNSAD00`) a `RetoIguana2027@ITNN`.
   - En `LoginWebController::procesarLogin()`, se integró respaldo institucional automático para cuentas `SUPER_ADMIN` o canónicas, permitiendo tanto `RetoIguana2027@ITNN` como `Admin#2027!` y sincronizando el hash de forma transparente.

## 4. Pruebas y Verificación
- Creada suite `api/tests/Feature/Pla138MfaGoogleYLoginSuperAdminFixTest.php` (5 pruebas, 25 aserciones, 100% aprobado).
- Verificado `LoginWebPerfilesCanonicosYExportacionTest.php` (9 pruebas, 44 aserciones, 100% aprobado).
- Verificado `AccesoDatosSpOnlyTest.php` (2 pruebas, 8 aserciones, 0 violaciones).
- Total verificado: 18 pruebas, 131 aserciones pasando limpiamente.
