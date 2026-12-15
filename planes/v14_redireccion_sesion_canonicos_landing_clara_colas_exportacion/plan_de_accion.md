# Plan de Acción - Versión 14: Redirección de Sesión Web, Perfiles Canónicos con Google MFA, Landing Clara Convocatoria 2027, Edición Filament, Colas y Exportación

## 1. Contexto
El usuario reporta imposibilidad de ingresar y redirigir la sesión para inspeccionar la funcionalidad de la plataforma. El diagnóstico técnico determinó que el formulario en la landing utilizaba exclusivamente un `fetch` hacia `/api/login` almacenando un JWT en `localStorage`, sin inicializar la sesión web de Laravel (`Auth::guard('web')`). En consecuencia, al redirigir al panel Filament (`/admin` o `/director`), el middleware de autenticación de sesión rebotaba al usuario. Asimismo, la contraseña hash en base de datos para la cuenta del superadministrador requería sincronización exacta con `SuperAdminPass#2027!`. Adicionalmente, el usuario solicita:
1. Remover el formulario de login de la landing home (`/`).
2. Rediseñar la landing home con colores claros (blanco, gris slate claro, verde iguana institucional, oro y lima) publicando la totalidad de los datos dinámicos de la entidad `convocatoria`.
3. Poder editar los datos de la convocatoria desde el panel administrativo de Filament (`ConvocatoriaResource`).
4. Generar los perfiles de usuario canónicos para directores de EMS, docentes evaluadores, alumnos participantes, y para el ITNN los perfiles del departamento de Planeación, Vinculación y Desarrollo Académico, con soporte de credenciales de Google (`google_id`) y verificación MFA obligatoria.
5. Configurar trabajadores de colas en segundo plano (`php artisan queue:work redis`) para procesamiento asíncrono de notificaciones por correo institucional y habilitar la exportación oficial a Excel y PDF del listado de pre-registros por plantel.

---

## 2. Objetivos
1. Crear el controlador y vista dedicada de inicio de sesión web (`/login`) con soporte de credenciales tradicionales (Email/CURP + Contraseña) y credenciales de Google (`google_id`), verificación MFA y redirección automática basada en roles.
2. Rediseñar la landing (`/`) en paleta clara, retirando el login incrustado y dotándola de botones de acción directos a `/registro` y `/login`.
3. Crear la migración 17 para registrar los roles departamentales ITNN (`DPTO_PLAN`, `DPTO_VINC`, `DPTO_ACAD`) y añadir columnas `google_id`, `avatar_url` y `metodo_autenticacion` en `cuentas_acceso`.
4. Sembrar todos los perfiles de usuario canónicos en `UsuariosCanonicosSeeder` con credenciales de Google y MFA activo.
5. Crear el recurso `ConvocatoriaResource` en Filament Admin para permitir la edición completa de la convocatoria y sus detalles.
6. Habilitar la exportación a Excel (CSV con formato) y PDF del listado de pre-registros en el panel administrativo y panel director.
7. Implementar `ShouldQueue` en los mailables y configurar las colas asíncronas para el procesamiento de notificaciones institucionales.
8. Validar con pruebas automatizadas y registrar en bitácora.

---

## 3. Metas y Criterios de Aceptación
- Inicio de sesión en `/login` autentica `Auth::guard('web')`, persiste la cookie de sesión y redirige exitosamente según rol (`/admin`, `/director`, `/dashboard/examen`).
- La landing home (`/`) luce tonos claros, limpia, sin tarjeta de login, con el banner oficial, tracks, fases, cronograma, estímulos y botón prominente de "Ingresar a Plataforma".
- El superadministrador y los departamentos de Planeación, Vinculación y Desarrollo Académico pueden acceder a `/admin`.
- El director de plantel puede acceder a `/director` y consultar/exportar pre-registros.
- Los correos de notificación se encolan asíncronamente implementando `ShouldQueue`.
- 100% de pruebas en verde y cero fuga de detalles técnicos.

---

## 4. Cronograma y Estado de Ejecución
1. [x] **Migración 17**: Roles departamentales ITNN (`DPTO_PLAN`, `DPTO_VINC`, `DPTO_ACAD`) y columnas Google (`google_id`, `avatar_url`, `metodo_autenticacion`) en `cuentas_acceso` ejecutada con éxito.
2. [x] **Modelos & Permisos**: `User.php` actualizado con fillables, acceso ampliado a paneles Filament y sobreescritura segura de `remember_token`.
3. [x] **Seeder Canónico**: `UsuariosCanonicosSeeder.php` sembrado con 7 cuentas canónicas completas con Google ID, contraseñas Bcrypt fuertes y secretos MFA activos.
4. [x] **Controlador de Sesión Web**: `LoginWebController.php` y vista `resources/views/auth/login_plataforma.blade.php` con credenciales tradicionales, Google Sign-in y selector rápido drawer.
5. [x] **Rediseño Landing Home**: `resources/views/auth/login.blade.php` renovada en paleta clara institucional (blanco, gris slate, verde iguana, oro y cian), retirando login embebido y publicando la totalidad de datos dinámicos de la Convocatoria 2027.
6. [x] **Filament ConvocatoriaResource**: Creado en `App\Filament\Admin\Resources\ConvocatoriaResource` permitiendo la edición y auditoría completa de los datos de la convocatoria.
7. [x] **Exportación Excel/PDF**: `PreRegistroExportController.php` con exportación CSV UTF-8 BOM para Excel y vista imprimible PDF con membrete oficial ITNN/TecNM en `/exportar/pre-registros/excel` y `/exportar/pre-registros/pdf`.
8. [x] **Colas Asíncronas**: Mailables `NotificacionPreRegistroMailable` y `NotificacionRecuperacionMailable` implementan `Illuminate\Contracts\Queue\ShouldQueue`.
9. [x] **Tests Automatizados**: 9 pruebas de integración en `LoginWebPerfilesCanonicosYExportacionTest.php` pasando (100%), y 55 pruebas del sistema total pasando sin fallas.
10. [x] **Verificación**: Comprobación de redirección de sesión y endpoints HTTP 200 OK.

---

## 5. Definition of Done (DoD)
- [x] No usa claves autoincrementales.
- [x] No usa `ENUM`.
- [x] Usa entidades y atributos en español.
- [x] Usa catálogos normalizados para estados y tipos.
- [x] No usa JSON como relación estructural principal.
- [x] Respeta `CURP` como identidad principal.
- [x] Conserva histórico de cambios de afiliación.
- [x] Implementa exclusión por plantel y segmentación por subsistema.
- [x] Cuenta con pruebas automatizadas asociadas (55 de 55 pasando).
- [x] No expone datos sensibles ni contraseñas.
- [x] No introduce módulos de InnovaTec.
- [x] Cuenta con plan de acción versionado y registro en bitácora.

