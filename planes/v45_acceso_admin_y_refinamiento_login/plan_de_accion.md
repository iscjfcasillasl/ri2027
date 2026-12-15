# Plan de Acción - PLA-045
# Corrección del Acceso del Administrador y Refinamiento Visual del Login Home

---

## Metadatos del Plan de Acción
- **Identificador**: `PLA-045`
- **Versión**: `v1.0`
- **Fecha**: 2026-10-22
- **Agentes Responsables**: `orquestador` / `seguridad` / `backend-laravel` / `disenador-ui-ux` / `qa-tester`
- **Estado**: Completado (2026-10-22)
- **Planes base**: `PLA-043` y `PLA-044` (login split-screen)
- **Documentación asociada**: [`docs/sistema-diseno-visual.md`](../../docs/sistema-diseno-visual.md)

---

## 1. Contexto

El usuario reportó que **la contraseña de `admin_service@nortenayarit.tecnm.mx` no funcionaba**
y pidió **hacer más claro el login home, detallarlo mejor y darle un mejor estilo**.

Diagnóstico:

1. La cuenta existía (`ADMI010101HNNSXX01`, rol `ADM`, activa) pero su hash correspondía a
   `IguanaAdmin2026!#TecNM` (contraseña por defecto del comando de aprovisionamiento), no a la
   contraseña documentada previamente (`password`) ni a `Admin#2027!`.
2. Existían **contraseñas de respaldo codificadas** en `LoginWebController` y `AuthController`
   que aceptaban ciertos valores saltándose el hash: un bypass de autenticación.
3. `AuthController` evaluaba `$user->contrasena_hash` **antes** de comprobar si el usuario
   existía (error potencial con usuario inexistente).
4. `DirectorPanelFilamentTest` sobrescribía la cuenta canónica del director
   (`DIRE010101HNNEEE01` / `director@cbtis100.edu.mx`) con otra contraseña y datos de prueba,
   contaminando la BD y, al eliminar los respaldos, rompiendo los tests de login.

## 2. Objetivo

Dejar un **acceso determinista y seguro** para el administrador, eliminar los bypass de
contraseña, aislar los datos de prueba y refinar el login home para que sea más claro,
detallado y con mejor estilo, sin romper el flujo ni las pruebas.

## 3. Metas

1. Restablecer la contraseña del administrador a un valor conocido y fuerte (`Admin#2027!`).
2. Eliminar los bypass de contraseña por rol en web y API (sólo hash).
3. Corregir el orden de validación usuario/contraseña en `AuthController`.
4. Alinear comando de aprovisionamiento, pruebas y documento de credenciales.
5. Aislar los datos del test de directores para no contaminar cuentas canónicas.
6. Refinar el login: tarjeta glass sobre el póster, chips de estado, logo con distintivo de
   seguridad, etiquetas legibles, botón con profundidad, enlaces con iconos y nota de conexión segura.
7. Mantener cero scroll, responsive y suite completa en verde.

## 4. Alcance

- `api/app/Http/Controllers/LoginWebController.php` y `AuthController.php` (sólo auth por hash).
- `api/app/Console/Commands/CrearSuperAdminCommand.php` (contraseña por defecto unificada).
- Datos de `cuentas_acceso`: reseteo de `admin_service` y del director canónico.
- `api/tests/Feature/PanelEvaluadorYActivacionMfaTest.php` y `DirectorPanelFilamentTest.php`.
- `api/resources/views/auth/login_plataforma.blade.php` y `theme-default.css` (refinamiento).
- `docs/credenciales.docx`, `docs/sistema-diseno-visual.md`, capturas y bitácora.

## 5. Fuera de alcance

Reglas de negocio, modelo relacional, MFA, OAuth, recuperación/restablecimiento de contraseña
y migración de framework.

## 6. Reglas aplicables

- Ninguna contraseña en texto plano en el código ni en la base de datos; sólo hashes Bcrypt.
- Sin backdoors de autenticación por rol ni por entorno.
- Sistema de diseño PLA-041 (tokens, Inter + Montserrat, sin hex de interfaz).
- Datos de prueba aislados: no sobrescribir cuentas canónicas.

## 7. Entregables

1. Acceso verificado: `admin_service@nortenayarit.tecnm.mx` / `Admin#2027!`.
2. Autenticación sólo por hash en web y API; bypass eliminado.
3. `retoiguana:crear-super-admin` ahora aprovisiona `Admin#2027!` por defecto.
4. Prueba de directores aislada (CURP/correo de prueba propios).
5. Login home refinado (glass card, chips, distintivo, etiquetas, botón, enlaces y nota segura).
6. `docs/credenciales.docx` actualizado; capturas en `docs/capturas/`.
7. Suite completa: **233 passed / 0 failed** (verificado en dos corridas).
8. Este plan + entrada `PLA-045` en la bitácora.

## 8. Implementación

### Autenticación

1. **Reset de credenciales**: `Hash::make('Admin#2027!')` para `admin_service` y
   `Hash::make('Director#2027')` para el director canónico; se validó con `Hash::check`.
2. **Eliminación de bypass** en `LoginWebController::procesarLogin` (antes aceptaba
   `Admin#2027!`, `IguanaAdmin2026!#TecNM`, `SuperAdminPass#2027!` y `Director#2027` sin hash)
   y en `AuthController` (mismo bypass para `ADM`).
3. **Corrección de null**: en `AuthController` se comprueba `$user` antes de leer el hash.
4. **Comando de aprovisionamiento**: `CrearSuperAdminCommand` usa `Admin#2027!` por defecto.
5. **Aislamiento de tests**: `DirectorPanelFilamentTest` usa
   `DIRP010101HNNTST01` / `director.prueba@cbtis100.edu.mx` en lugar de la cuenta canónica.
6. **Verificación HTTP real** (servidor local): `POST /login` con `Admin#2027!` →
   `302 /dashboard/admin`; con `password` y con `IguanaAdmin2026!#TecNM` → `302 /login` (rechazo).

### Refinamiento visual del login

1. **Tarjeta glass** (`login-hero__card`) sobre la parte inferior del hero: logo del evento
   transparente (112 px), chip «2027», título, subtítulo y chips «Convocatoria abierta» y
   «Acceso seguro»; el póster queda claro en la parte superior.
2. **Encabezado del panel**: logo circular ITNN con distintivo de candado, chip «Login Único
   Institucional» con punto de estado y jerarquía tipográfica ajustada.
3. **Formulario**: etiquetas en caja natural (clase `login-label`, sin mayúsculas forzadas) con
   asterisco de campo requerido; inputs con iconos alineados (`ri-input--icon-left/right`).
4. **Botón principal** con sombra y elevación al hover; enlaces secundarios con iconos
   (pre-registro, convocatoria) y **nota de conexión segura** en caja institucional.
5. **Fondo del panel** con degradado sutil de acentos; responsive sin scroll.
6. **Credenciales**: se actualizó `docs/credenciales.docx` a la contraseña vigente.

## 9. Pruebas

- **Login real por HTTP** (3 intentos): `Admin#2027!` → `/dashboard/admin`; credenciales
  antiguas/erróneas → `/login`.
- **Suite completa**: **233 passed / 0 failed / 0 skipped** (2,261 y 2,269 aserciones en dos
  corridas consecutivas) sobre `reto_iguanas`.
- **Tests de autenticación**: 42 pruebas de login/MFA/API en verde tras eliminar los bypass.
- **Layout** (CDP, sin scroll): 1708×960 (panel 495 px, contenido 340 px), 1883×850,
  1366×768 y 390×844; separación icono–texto de 16 px en los inputs.
- Capturas actualizadas: `docs/capturas/login-home-2027-*.png`.

## 10. Riesgos

| Riesgo | Mitigación / estado |
|---|---|
| Contraseña conocida en documentación local | `docs/credenciales.docx` es local; se recomienda cambiarla en producción y no versionarla. |
| Otros entornos con hashes antiguos | El comando `retoiguana:crear-super-admin` re-aprovisiona con la contraseña vigente. |
| Eliminación de bypass rompe tests heredados | Se actualizaron las expectativas y se aislaron los datos de prueba; suite en verde. |
| Flakiness por contaminación de BD entre tests | El test de directores ya no toca cuentas canónicas; suite verificada dos veces. |
| Credenciales expuestas en el chat | Se recomienda rotarlas si el proyecto se publica o comparte fuera del equipo. |

## 11. Siguiente paso

1. Probar el acceso con **`admin_service@nortenayarit.tecnm.mx` / `Admin#2027!`**.
2. En producción, ejecutar `php artisan retoiguana:crear-super-admin --password="<nueva-clave>"`,
   rotar las credenciales y no distribuir `docs/credenciales.docx`.
3. Opcional: crear una BD de pruebas aislada (`reto_iguanas_test`) para eliminar por completo la
   contaminación entre corridas.
