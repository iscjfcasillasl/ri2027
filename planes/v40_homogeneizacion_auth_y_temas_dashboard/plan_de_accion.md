# Plan de Acción - PLA-040
# Homogeneización de Formularios de Autenticación, Esquema Claro/Oscuro en Dashboard y Plantilla CSS Única Heredable

---

## Metadatos del Plan de Acción
- **Identificador**: `PLA-040`
- **Versión**: `v1.0`
- **Fecha**: 2026-10-20
- **Agentes Responsables**: `orquestador` / `disenador-ui-ux` / `frontend-livewire-filament` / `backend-laravel` / `qa-tester`
- **Estado**: Completado (absorbido y cerrado por PLA-041, 2026-10-22)
- **Rama de Trabajo**: `main`

---

## 1. Contexto y Diagnóstico
El usuario ha solicitado formalmente:
1. **Unificación Visual de Flujos de Autenticación (Landing / Home Content)**:
   - Los formularios de Inicio de Sesión (`/login`), Solicitud de Recuperación (`/recuperar-contrasena`) y Restablecimiento de Contraseña (`/restablecer-contrasena/{token}`) deben renderizarse dentro del contenedor principal del Landing (`#body-home-content`), compartiendo exactamente la misma tarjeta visual institucional:
     - Encabezado con gradiente identificativo ITNN (verde/azul).
     - Logotipo circular ITNN en el centro superior.
     - Tipografía institucional, inputs redondeados (`rounded-xl`), radios de borde (`border-radius: 16px - 24px`), botones de acción y alertas de estado unificados.
2. **Esquema de Colores en Dashboard Administrativo**:
   - **Modo Claro (Light Mode)**:
     - Fondo General (Header, Sidebar y Content): Fondo blanco limpio (`#FFFFFF`).
     - Acentos y Elementos Interactivos: Detalles, bordes activos, botones primarios e íconos utilizando la gama de verdes oscuros (`#0f766e`) o azules institucionales (`#11244d`).
     - Textos en tonalidades oscuras de alto contraste (`#0f172a` / `#1e293b`).
   - **Modo Oscuro (Dark Mode)**:
     - Navegación (Header y Sidebar): Fondo en la gama azul institucional TecNM (azul marino/oscuro `#11244d` / `#142340`) con textos, íconos y elementos activos en tonos claros/blancos de alto contraste (`#ffffff`, `#2dd4bf`, `#facc15`).
     - Área de Contenido (Main Content): Fondo neutro muy claro/suave (un tono off-white/gris extremadamente claro, casi blanco: `#f8fafc` o `#f1f5f9`) para optimizar la legibilidad de las tarjetas y reportes sin fatiga visual.
3. **Gestión de Persistencia y Preferencias de Tema**:
   - Detección automática mediante `prefers-color-scheme` con escucha reactiva de cambios en el sistema operativo.
   - Persistencia de la elección manual (Claro / Oscuro / Auto) en el perfil del usuario mediante `/usuario/preferencias` sincronizado con la base de datos MySQL (`preferencias_usuario` ligada por CURP).
4. **Verificación y Homologación del Sidebar Menu**:
   - Desaturar y limpiar el CSS sobrecargado del sidebar menu, eliminando directivas inline que provocaban inconsistencias en modo claro.
   - Homologar el estilo CSS en una sola plantilla de estilo global (`theme-default.css`) que defina los tokens semánticos y sea heredada de forma limpia por toda la plataforma.

---

## 2. Objetivos
1. Crear una plantilla y componentes unificados de autenticación para Login, Recuperación y Restablecimiento integrados en `#body-home-content`.
2. Actualizar `theme-default.css` para centralizar todas las variables semánticas de tema claro y oscuro (Header, Sidebar, Content, Cards, Inputs, Buttons) en una única hoja de estilos heredable.
3. Limpiar `dashboard-sidebar.blade.php` y `dashboard.blade.php` para que utilicen las variables CSS semánticas de `theme-default.css`, permitiendo que el sidebar sea blanco limpio en Modo Claro y azul marino TecNM en Modo Oscuro.
4. Conectar la persistencia de tema a `/usuario/preferencias` y asegurar la detección automática de `prefers-color-scheme`.
5. Validar con pruebas automatizadas que todos los flujos y estilos respondan conforme a las directivas del usuario.

---

## 3. Entregables
1. `api/resources/css/themes/theme-default.css`: Hoja unificada con tokens semánticos para Modo Claro y Modo Oscuro.
2. `api/resources/views/components/layouts/app.blade.php`: Inclusión del identificador `id="body-home-content"` en el contenedor principal.
3. `api/resources/views/auth/login_plataforma.blade.php`: Homogeneizado con la tarjeta institucional unificada.
4. `api/resources/views/auth/recuperar_contrasena.blade.php`: Homogeneizado con la tarjeta institucional unificada.
5. `api/resources/views/auth/restablecer_contrasena.blade.php`: Homogeneizado con la tarjeta institucional unificada.
6. `api/resources/views/partials/dashboard-sidebar.blade.php`: Limpio de CSS sobrecargado inline, con herencia dinámica de variables CSS.
7. `api/resources/views/layouts/dashboard.blade.php`: Estructuración de temas Claro/Oscuro respetando las especificaciones del usuario y persistencia activa.
8. `api/tests/Feature/HomogeneizacionAuthYTemasDashboardTest.php`: Suite de pruebas automatizadas Pest/PHPUnit.

---

## 4. Criterios de Aceptación
- [ ] En Modo Claro, Header y Sidebar son `#FFFFFF`, con iconos/bordes en verdes y azules institucionales y textos oscuros legibles.
- [ ] En Modo Oscuro, Header y Sidebar son azul marino TecNM (`#11244d`), textos claros y Main Content tiene fondo neutro muy suave/off-white (`#f8fafc`).
- [ ] La preferencia de tema se almacena en `localStorage` y en la base de datos vía `/usuario/preferencias`.
- [ ] Los formularios de Login, Recuperación y Restablecimiento comparten la tarjeta idéntica con degradado institucional superior, logo circular ITNN, inputs y botones homogéneos.
- [ ] No existen claves autoincrementales, ni tipos ENUM, ni JSON relacionales.
- [ ] Todas las pruebas automatizadas pasan con éxito.
