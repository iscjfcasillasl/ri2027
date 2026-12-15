# Plan de Acción PLA-024: Arquitectura Visual de Paneles Filament PHP, Tríada de Logotipos, Sidebar Colapsable Central y Navegación SPA

## 1. Contexto
Para garantizar la congruencia institucional, accesibilidad y alta experiencia de usuario (UX) en los Paneles Administrativos Multi-Perfil (RBAC) de la plataforma Reto Iguana ITNN (Coordinación ITNN, Directores de Plantel EMS, Docentes Evaluadores y Alumnos), se requería implementar una arquitectura visual homogénea en Filament PHP sobre Laravel 13. Dicha arquitectura debía contemplar la paleta institucional unificada (Azul ITNN, Guinda, Verde Reto Iguana, Ámbar), un encabezado superior fijo de ancho completo con la tríada de logotipos oficiales a la izquierda (Reto Iguana, ITNN, TecNM) y el menú de usuario nativo con distintivo de rol a la derecha, un menú lateral (`Sidebar`) colapsable en escritorio con botón conmutador flotante anclado exactamente al centro vertical (50% Y), cuerpo 100% full-width y navegación asíncrona SPA con barra de progreso ámbar.

## 2. Objetivo
Diseñar, implementar y estandarizar la arquitectura visual y técnica de los Paneles Filament PHP (`AdminPanelProvider`, `DirectorPanelProvider` y `PortalPanelProvider`), integrando la tríada oficial de logotipos con protección contra CLS, el botón conmutador central del `Sidebar` conectado al almacén reactivo de Alpine.js (`$store.sidebar.isOpen`), el distintivo de usuario institucional en el `UserMenu`, la paleta de colores institucional y la suite de pruebas automatizadas.

## 3. Metas
1. **Paleta Cromática Unificada**: Configurar en `PanelProvider` los tokens oficiales: `primary` (`#1b396a`), `danger` (`#9d2449`), `success` (`#059669`), `warning` (`#d97706`), `info` (`#0284c7`) y `gray` (`Color::Slate`).
2. **Topbar Fijo de Ancho Completo con Tríada de Logos**: Desarrollar la vista parcial `filament.partials.topbar-triada-logos` mostrando el logotipo del evento (Reto Iguana), separadores sutiles (`h-6 w-px bg-slate-200`), el logotipo del ITNN y el logotipo del TecNM, consumidos desde la caché en memoria de `IdentidadPortalService` con dimensiones explícitas contra CLS.
3. **Sidebar Colapsable con Conmutador Flotante Central**: Habilitar `sidebarCollapsibleOnDesktop()`, anchos de `16.5rem` (expandido) y `4.5rem` (contraído) e inyectar el botón conmutador flotante en `PanelsRenderHook::SIDEBAR_NAV_START` posicionado exactamente en `top-1/2 -translate-y-1/2` sobre el borde derecho, con rotación fluida de íconos y vinculación a `$store.sidebar.isOpen`.
4. **Distintivo de Usuario y Rol Institucional**: Desarrollar `filament.partials.user-role-badge` en `PanelsRenderHook::USER_MENU_BEFORE` e implementar el accesor `rol_etiqueta` en el modelo `User`.
5. **Estilos Institucionales y Supresión del Botón Superior**: Implementar hoja de estilos `resources/css/filament/admin/theme.css` y extender `resources/css/app.css` para ocultar los botones de colapso por defecto en la esquina superior del `Sidebar`, aplicar los bordes y estados activos institucionales y la barra de progreso nprogress ámbar.
6. **Patrón Híbrido de Interfaz (Modales vs. Wizard/Tabs)**: Estandarizar la interacción de tablas de Filament para que las acciones de grid (`CreateAction`, `EditAction`, `ViewAction`) operen en ventanas modal asíncronas (`modalWidth('3xl')` / `modalWidth('4xl')`) sin perder filtros ni paginación, y los formularios complejos de evaluación psicométrica / reactivos carguen en Wizard compacto.
7. **Navegación SPA y Ancho Completo**: Habilitar `->spa()` y `->maxContentWidth(Width::Full)` en todos los paneles administrativos.
8. **Validación Automatizada**: Diseñar la suite `tests/Feature/FilamentPanelTriadaLogosSidebarTest.php` certificando la configuración de paneles, renderizado de vistas parciales, resolución de identidades y estilos CSS.

## 4. Alcance
- Proveedores de paneles Filament (`AdminPanelProvider.php`, `DirectorPanelProvider.php`, `PortalPanelProvider.php`), vistas parciales Blade en `resources/views/filament/partials/`, servicio `IdentidadPortalService.php`, accesor en `User.php`, hojas de estilos CSS y suite de pruebas Pest/PHPUnit.

## 5. Fuera de Alcance
- Módulos de InnovaTec o rúbricas de proyectos no correspondientes a la etapa actual de Reto Iguana.

## 6. Reglas Aplicables
- Cero claves autoincrementales y cero ENUMs.
- Dominio 100% en español.
- Cero contraseñas en texto plano.
- Identidad central en `personas.curp`.
- Desacoplamiento ORM y navegación asíncrona sin recargas completas.

## 7. Entregables
1. `PortalPanelProvider.php`: PanelProvider base reusable con la configuración institucional.
2. `AdminPanelProvider.php` y `DirectorPanelProvider.php`: Paneles actualizados con la arquitectura unificada.
3. `resources/views/filament/partials/topbar-triada-logos.blade.php`: Tríada de logos con separadores y protección CLS.
4. `resources/views/filament/partials/sidebar-mid-toggle.blade.php`: Conmutador flotante al 50% de altura del sidebar.
5. `resources/views/filament/partials/user-role-badge.blade.php`: Distintivo institucional de usuario y rol.
6. `app/Services/IdentidadPortalService.php`: Servicio de resolución de identidades en caché.
7. `resources/css/filament/admin/theme.css` y `resources/css/app.css`: Estilos institucionales del panel.
8. `tests/Feature/FilamentPanelTriadaLogosSidebarTest.php`: Suite de pruebas automatizadas (8 tests pasando al 100%).

## 8. Estado
**Completado** (100% verificado, suite de 8 tests específicos y 48 tests de integración pasando con 298 aserciones exitosas y 0 fallos).
