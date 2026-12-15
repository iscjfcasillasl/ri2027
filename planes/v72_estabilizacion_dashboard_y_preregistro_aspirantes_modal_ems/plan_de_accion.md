# Plan de Acción v72: Estabilización del Dashboard Shell, Menú Contextual/Sidebar y Pre-Registro de Aspirantes con Modal EMS en Cascada

## 1. Contexto
En sesiones recientes de la plataforma Reto Iguana ITNN, se identificaron dos problemáticas críticas reportadas por el usuario:
1. **Dashboard administrativo inestable**: Ciclado de auto-recarga infinita provocado por solicitudes asíncronas no autorizadas (`401 Unauthorized`) desde `dashboard-shell.js` hacia `/api/admin/stats` debido a la ausencia del token JWT en el `localStorage` de usuarios autenticados mediante sesión Web tradicional (`auth:web`), generando redirecciones automáticas a `/login`, las cuales a su vez re-enviaban al dashboard por estar la sesión activa. Adicionalmente, el menú contextual de usuario (`#userDropdownMenu`) y el sidebar (`#sidebar`) quedaban inoperativos por bloqueos de z-index y pantallas desacopladas que competían por los recursos globales.
2. **Pre-registro de aspirantes con selección inadecuada de escuela**: El pre-registro tomaba por defecto un plantel (e.g. Nayarit / 18%) o precargaba el historial escolar previo, contraviniendo el flujo académico oficial donde el alumno debe buscar y seleccionar obligatoriamente y de forma explícita su escuela mediante un modal interactivo con filtros en cascada (Estado, Municipio, Localidad, Subsistema), restringido a planteles inscritos en la convocatoria activa, activos y confirmados (`codigo_estado = 'CONF'`), enviando al finalizar la notificación de activación de cuenta a su correo declarado, el cual funge como su usuario de acceso con perfil de Alumno Sustentante.

---

## 2. Objetivos
1. Detener por completo el ciclado infinito del Dashboard mediante un guardián de desrebote de 12 segundos ante errores 401 y la sincronización automática del JWT desde la sesión web.
2. Garantizar la operabilidad del menú contextual de usuario (`#userDropdownMenu`) elevando su z-index a 100 con sombra de alta fidelidad, y desacoplar los recursos consumidos por cada pantalla del dashboard (`dashboard-inicio.js` y `seccion_dashboard.blade.php`).
3. Modificar el componente `RegistroAspirante.php` para que:
   - No tome ningún plantel por defecto ni en `mount()` ni en `updatedCurp()`.
   - Incorpore un modal interactivo con 4 filtros en cascada (Estado, Municipio, Localidad, Subsistema) y búsqueda por texto sobre la vista de planteles confirmados (`vw_planteles_participantes_postal`).
   - Valide estrictamente que el plantel pertenezca a la convocatoria activa y esté confirmado (`CONF`).
   - Despache el correo oficial `NotificacionPreRegistroMailable` incluyendo el enlace de activación de cuenta (`$enlaceActivacion`), el correo oficial como usuario (`$usuarioCorreo`) y el perfil institucional asignado (`$rolPerfil = 'Alumno Sustentante'`).

---

## 3. Alcance
- **Frontend / Shell**:
  - `api/public/js/core/dashboard-shell.js`: Interceptor anti-loop con guardián de redirección.
  - `api/resources/views/layouts/dashboard.blade.php`: Inyección de JWT desde `Auth::guard('web')->user()` a `localStorage`.
  - `api/resources/views/partials/user-dropdown-menu.blade.php`: `z-index: 100` y `shadow-2xl`.
  - `api/app/Http/Middleware/RoleMiddleware.php`: Soporte multi-guard y resolución de roles semánticos.
  - `api/routes/web.php`: Rutas de datos `/admin/*` para sesión web.
  - `api/resources/views/dashboard/modulos/seccion_dashboard.blade.php`: Vista desacoplada del dashboard de inicio.
  - `api/public/js/modulos/dashboard-inicio.js`: Controlador JS desacoplado con verificación de montaje en DOM.
  - `api/resources/views/dashboard/admin.blade.php`: Inclusión modular de inicio.
- **Pre-Registro y Correo**:
  - `api/app/Mail/NotificacionPreRegistroMailable.php`: Parámetros `$enlaceActivacion`, `$usuarioCorreo`, `$rolPerfil`.
  - `api/resources/views/emails/notificacion_pre_registro.blade.php`: Tarjeta visual de activación de cuenta y credenciales.
  - `api/app/Livewire/RegistroAspirante.php`:
    - Eliminación de planteles por defecto en `mount()` y `updatedCurp()`.
    - Variables de estado del modal y métodos de filtrado en cascada.
    - Envío de credenciales de alumno en llamada a `NotificacionPreRegistroMailable`.
  - `api/resources/views/livewire/registro-aspirante.blade.php`:
    - Botón y ficha de selección de plantel EMS en Paso 3.
    - Markup completo del modal `#modalSeleccionarPlantelEms` con los 4 filtros, búsqueda y listado.

---

## 4. Fuera de Alcance
- Alteraciones al motor de exámenes cronometrados o generador de reactivos.
- Funcionalidades del módulo InnovaTec (prohibido por reglas maestras).
- Creación de nuevas tablas físicas en base de datos (se utilizaron las vistas y stored procedures existentes 5NF).

---

## 5. Reglas Técnicas Aplicables
- Cero claves autoincrementales y cero tipos `ENUM`.
- Persistencia estricta vía Stored Procedures (SP-Only) para escrituras y vistas 5NF para lecturas.
- `CURP` como identificador natural y central de la persona.
- Exclusión por plantel y preservación de aislamiento institucional.

---

## 6. Entregables
1. `api/public/js/core/dashboard-shell.js` actualizado con debounce anti-bucle 401.
2. `api/resources/views/layouts/dashboard.blade.php` con JWT sincronizado.
3. `api/resources/views/partials/user-dropdown-menu.blade.php` con z-index corregido.
4. `api/app/Http/Middleware/RoleMiddleware.php` con compatibilidad de guards y roles.
5. `api/routes/web.php` con endpoints protegidos de datos administrativos.
6. `api/resources/views/dashboard/modulos/seccion_dashboard.blade.php` y `api/public/js/modulos/dashboard-inicio.js` modularizados.
7. `api/app/Mail/NotificacionPreRegistroMailable.php` y `api/resources/views/emails/notificacion_pre_registro.blade.php` con activación de cuenta.
8. `api/app/Livewire/RegistroAspirante.php` con modal de planteles en cascada y sin plantel por defecto.
9. `api/resources/views/livewire/registro-aspirante.blade.php` con interfaz de selección y modal interactivo.
10. Registro en `planes/bitacora.md`.

---

## 7. Pruebas y Validación
- Carga de `/login`, `/dashboard/admin` y `/registro` mediante solicitudes HTTP (200 OK).
- Verificación del renderizado del componente Livewire `RegistroAspirante` sin errores sintácticos de Blade.
- Validación de que ningún plantel se preselecciona en el formulario en blanco.
- Comprobación de que la vista `vw_planteles_participantes_postal` filtra exclusivamente planteles confirmados (`CONF`) en convocatoria activa.
