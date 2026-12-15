# Reto Iguana ITNN — Aplicación Laravel (`api/`)

Backend y frontend de la plataforma **Reto Iguana** (Olimpiada del Conocimiento
ITNN): portal público, pre-registro, sala de examen, dashboards institucionales y
paneles Filament.

> Documentación del proyecto: [`../docs/`](../docs/) · Planes y bitácora:
> [`../planes/`](../planes/) · Sistema de diseño: [`../docs/sistema-diseno-visual.md`](../docs/sistema-diseno-visual.md).

## Stack (verificado en `composer.lock`)

- **PHP** 8.2+ (XAMPP 8.2.30) · **Laravel** 12.70.0
- **Filament** 5.10.2 (paneles `admin` y `director`) · **Livewire** 4.4.7
- **Base de datos** MariaDB 10.4 / MySQL, `utf8mb4_unicode_ci`, BD **`reto_iguanas`**
- **Tailwind CSS 4** + Vite 7 · **JWT** (`tymon/jwt-auth`) para la API

Dependencia de producción que no debe romperse: `barryvdh/laravel-dompdf` (PDF
oficiales y reconocimientos).

## Configuración

```powershell
copy .env.example .env
php artisan key:generate
php artisan config:clear; php artisan cache:clear
```

Variables relevantes (ver `.env.example`):

| Variable | Valor local |
|---|---|
| `APP_URL` | `http://localhost/retoiguana/api/public` |
| `DB_CONNECTION` | `mysql` |
| `DB_DATABASE` | `reto_iguanas` |
| `DB_USERNAME` / `DB_PASSWORD` | `root` / (vacío en XAMPP) |
| `SESSION_DRIVER` / `CACHE_STORE` | `file` / `file` |
| `MAIL_MAILER` | `smtp` (Gmail institucional; usar App Password) |

Los tests usan la misma BD (`phpunit.xml` → `reto_iguanas`), separada de la BD
histórica `retoiguana`. Nunca apuntar la suite a `retoiguana`.

## Comandos útiles

```powershell
php artisan serve                                  # servidor de desarrollo
php artisan retoiguana:publicar-tema               # publicar CSS institucional
php artisan retoiguana:publicar-tema --check       # verificar sincronización
npm run build                                      # compilar Tailwind/Vite
php artisan test                                   # suite Pest/PHPUnit
php artisan retoiguana:crear-super-admin           # provisión de super admin
php artisan retoiguana:importar-planteles          # catálogo EMS
php artisan retoiguana:poblar-codigos-postales     # catálogo postal SEPOMEX
```

## Funcionalidades Clave y Arquitectura de Portal

### 1. Header Institucional Desacoplado y Botón Flotante Iguana con Azul Institucional
- **Arquitectura Desacoplada sin Efecto Sube y Baja**: La franja superior de identidades educativas reside en flujo estático normal del documento y la barra de navegación (`site-nav`) se fija con `sticky top: 0` nativo. Al deslizarse verticalmente, los logos se desplazan suavemente fuera de la vista y la barra de navegación queda anclada de manera continua sin alterar la altura del documento (`CLS = 0`), erradicando de raíz cualquier oscilación o efecto de "sube y baja".
- **Botón Flotante con Fondo Azul Institucional (`#1b396a`)**: Al detectar desplazamiento en la ventana (`pageYOffset > 50`), aparece un botón flotante circular (`FAB`) con la mascota oficial del ITNN, borde dorado (`#bc955c`), sombra de alta definición y fondo azul marino institucional `#1b396a` garantizado mediante `!important` (sin texto), permitiendo retornar de forma fluida a la cima de la página.

### 2. Home en Formato de Carrusel a Altura Fija de 500px y Contenido Adaptado
- **Diseño a Ancho Completo (`100vw` / `w-full`)**: El cuerpo principal de la vista de inicio se extiende a todo el ancho disponible, con slides inmersivos y contrastantes.
- **Altura Estricta de 500px sin Desbordes**: Contenedor maestro con altura fija de 500px (`relative w-full h-[500px] max-h-[500px] flex items-center justify-center overflow-hidden`), donde el contenido se adapta obligatoriamente a la altura del carrusel y no la altura al contenido, manteniendo proporciones perfectas en cualquier resolución.
- **Portada y Contenido Escalado**: La tarjeta de portada de la convocatoria se ajusta a `max-h-[380px]` con imagen de `h-44 sm:h-48 lg:h-[195px]`, y todos los textos de los 6 slides están sintetizados y compactados armónicamente.
- **Cronómetro de Cuenta Regresiva de Alto Impacto Visual**: En el Slide 0, el temporizador oficial fue transformado para ser altamente perceptible, destacando con doble borde dorado radiante (`border-2 border-[#ffcd65] shadow-[0_0_25px_rgba(255,205,101,0.25)]`), números agrandados de máxima legibilidad (`text-2xl sm:text-3xl font-black text-[#ffcd65] font-mono`), baliza de pulso activo (`animate-ping`) e indicador de segundos con latido dinámico.
- **Activación Automática Continua**: Avance automático cronometrado (7.0s por slide) activo al cargar la página, con una barra de progreso visual continua en el borde del deck inferior y pausa inteligente al interactuar con los botones.
- **Controles de Desplazamiento al Bottom**: Todos los controles de navegación (flechas anterior/siguiente, botón play/pausa, contador de diapositivas, pastillas de acceso directo por módulo y soporte de teclado ← / →) se consolidan exclusivamente en el panel inferior, liberando la parte superior y lateral de los slides.
- **Catálogo de Planteles Validados (`#planteles`)**: Enlace directo desde el carrusel (Slide 4) y la barra de navegación hacia la sección de escuelas participantes, la cual consulta estrictamente la vista normalizada `vw_planteles_participantes_postal` mostrando exclusivamente los planteles confirmados (`codigo_estado = 'CONF'` y `activo = 1`), con buscador reactivo instantáneo por CCT, nombre o municipio y filtros por subsistema.

### 3. Diagnóstico y Validación de Planteles EMS con Enlace de Activación
- **Criterios de Evaluación Obligatorios**: Al presionar "Validar Participante" desde el Directorio EMS, `PlantelesEmsController::validarParticipante` audita que el plantel cuente con Director asignado (con CURP válida de 18 caracteres) y correo electrónico institucional/personal verificado.
- **Diálogo Asistido e Interactivo**: Si alguno de los criterios no se cumple, el sistema no se queda inerte; despliega una alerta amigable explicando el requisito faltante y ofrece un botón de acceso directo al Paso 2 del asistente de edición del plantel para completar la designación.
- **Aprovisionamiento Canónico y Correo de Activación**: Al cumplirse los criterios, se confirma la participación (`CONF` y `participa_evento = 1`), se provisiona la cuenta de Director (`DIR_PLANT`) mediante el procedimiento almacenado `sp_crear_cuenta_director` y se envía automáticamente el correo con el enlace firmado de activación (`ActivacionDirectorPlantelMailable`).

### 4. Validación de Fechas Oficiales de Convocatoria
- **Cumplimiento Temporal de Registro**: El componente `RegistroAspirante` evalúa en tiempo real si la fecha actual se encuentra dentro del rango oficial (`fecha_inicio_inscripcion` a `fecha_cierre_inscripcion`).
- **Insignias y Avisos Institucionales**: Informa con claridad a los aspirantes si la convocatoria está próxima a abrir (con fecha exacta de inicio) o si ya ha concluido, previniendo el envío extemporáneo de registros.

### 5. Cierre de Sesión Unificado al Landing Home
- **Redirección al Landing Principal**: Al concluir la sesión desde el menú de usuario del shell institucional o cualquier llamada a `/logout`, el sistema destruye tokens locales (`localStorage`, `sessionStorage`, CSRF) y redirige de forma unificada a la página de bienvenida (`route('inicio')` / `/`).

### 6. Reconstrucción del Login con Identidad del Landing Home
- **Integración con Layout Público Oficial (`<x-layouts.app>`)**: La pantalla `/login` adopta el encabezado con logos de la SEP, TecNM e ITNN, el menú de navegación completo, el pie de página institucional y el botón flotante de retorno.
- **Tarjeta Ejecutiva Bicolor**: Incorpora en escritorio un panel lateral azul marino con la mascota oficial del ITNN (Iguana), lema oficial y garantías del certamen, junto con el panel blanco de acceso para credenciales tradicionales, Google Institucional (@nortenayarit.tecnm.mx) y comprobación MFA en dos pasos.

## Estructura rápida y Subdirectorios (EGM Intermediate Blueprint)

- [app](./app/README.md) — Núcleo de dominio en español, arquitectura hexagonal (`Domain`, `Application`, `Infrastructure`), servicios 5NF, controladores HTTP, componentes Livewire y paneles Filament (`Admin`, `Director`).
- [config](./config/README.md) — Archivos de configuración de Laravel 12 para guardias de autenticación (`web`, `api` JWT, `sp_hexagonal`), conexiones a base de datos (`reto_iguanas` / `reto_iguanas_v2`), correo institucional y sesiones.
- [database](./database/README.md) — Migraciones 5NF con claves naturales, vistas analíticas (`vw_*`), triggers de integridad/exclusión (`trg_*`), procedimientos almacenados (`sp_*`), seeders y scripts DDL SQL.
- [resources](./resources/README.md) — Puntos de entrada JavaScript/Vite, tokens del sistema de diseño visual (`tokens.css` + `theme-default.css`) y plantillas Blade para portal público, dashboard SPA, paneles Filament, correos y exportaciones PDF.
- [routes](./routes/README.md) — Definiciones de rutas HTTP (`web.php`), API REST sin estado (`api.php`) y tareas programadas de consola (`console.php`).
- [scripts](./scripts/README.md) — Scripts CLI de mantenimiento, generación de PDFs oficiales con DomPDF y verificación de procedimientos almacenados.


