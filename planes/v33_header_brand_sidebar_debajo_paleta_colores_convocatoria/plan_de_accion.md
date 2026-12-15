# Plan de Acción - PLA-033: Header Institucional con Marca, Menú Sidebar por Debajo del Header con Botón Centrado, Eliminación de Footer de Usuario y Sistema Universal de Paleta de Colores de Convocatoria

**Versión:** 1.0  
**Fecha:** 2026-10-19  
**Agentes Responsables:** `orquestador` / `disenador-ui-ux` / `frontend-livewire-filament` / `backend-laravel` / `arquitecto-datos` / `qa-tester`  
**Estado:** Completado  

---

## 1. Contexto y Diagnóstico

El usuario ha solicitado una serie de refinamientos estructurales y cromáticos clave para la plataforma Reto Iguana ITNN:
1. **Reubicación de Marca Institucional al Header**: El encabezado `sidebar-brand-header` (con logotipo Reto Iguana, nombre y leyenda "TecNM · ITNN") debe situarse dentro del Header superior institucional de ancho completo (`topbar-header`).
2. **Menú Sidebar por Debajo del Header**: El sidebar de navegación debe iniciar inmediatamente por debajo de la barra superior (a `top: 4rem` / `64px`, `height: calc(100vh - 4rem)`), estableciendo una jerarquía visual limpia y sin solapamientos.
3. **Botón de Colapso Centrado en la Línea Externa**: El botón flotante de colapso/expansión (`#sidebarCenterToggle`) debe ubicarse al 50% de la altura vertical (Y) y centrado exactamente sobre la línea divisoria externa que separa el sidebar del área de contenido principal (`-right-3.5` con formato circular concéntrico).
4. **Eliminación del Footer de Usuario en Sidebar**: Retirar el avatar, conmutador rápido y botón de logout del sidebar para mantenerlo 100% enfocado en las opciones de navegación; toda la gestión de perfil y cierre de sesión se consolida en el Header superior a través de `user-dropdown-menu`.
5. **Preservación Estricta del Tema Activo**: Garantizar que el modo claro/oscuro seleccionado persista sin parpadeos (Anti-FOUC) en `localStorage` y sesión de base de datos a lo largo de todas las navegaciones y recargas.
6. **Estilo Visual Universal Basado en la Paleta de la Convocatoria Activa**:
   - Variables CSS globales universales (`--color-primario`, `--color-secundario`, `--color-acento`, `--color-resalte`, `--color-sidebar`, etc.) inyectadas dinámicamente en `:root`.
   - Módulo en el Perfil Institucional del ITNN para editar las variables cromáticas y registrar nuevos perfiles cromáticos según la convocatoria activa.

---

## 2. Objetivos y Metas

1. Diseñar el esquema relacional 5NF `perfiles_color_convocatoria` (cero autoincrementales, cero ENUMs, dominio en español) vinculado a `convocatorias(codigo_convocatoria)`.
2. Crear el modelo `PerfilColorConvocatoria` con método `obtenerPerfilActivo()` y fallback resiliente a la paleta oficial de Reto Iguana 2027.
3. Inyectar el parcial de estilos globales `partials/estilos-paleta-convocatoria.blade.php` en los layouts `dashboard.blade.php` y `app.blade.php`.
4. Reubicar `sidebar-brand-header` en la zona izquierda del Header institucional `topbar-header` y posicionar el menú sidebar a `top: 4rem`, `height: calc(100vh - 4rem)`.
5. Centrar el botón `#sidebarCenterToggle` al 50% vertical en el eje externo del menú lateral (`top-1/2 -translate-y-1/2 -right-3.5`).
6. Eliminar el pie de usuario del sidebar (`sidebar-user-footer`, avatar, logout).
7. Incorporar en el Perfil Institucional ITNN la sección **Paleta y Estilo Convocatoria** (`tab-btn-paleta` / `seccion-paleta`) con selectores de color en tiempo real, creación de perfiles y guardado asíncrono vía `guardarPaletaConvocatoria()`.
8. Validar con pruebas automatizadas que alcancen el 100% de éxito.

---

## 3. Plan de Tareas Técnicas

### Fase 1: Arquitectura de Datos y Migración
- [x] Crear migración `2026_01_01_000028_crear_perfiles_color_convocatoria.php` con clave natural `codigo_perfil_color` VARCHAR(40).
- [x] Sembrar paleta oficial `PALETA_RETO_IGUANA_2027` vinculada a `CONV2027`.
- [x] Ejecutar `php artisan migrate`.
- [x] Crear modelo `app/Models/PerfilColorConvocatoria.php`.

### Fase 2: Layout y Componentes Visuales
- [x] Crear parcial `resources/views/partials/estilos-paleta-convocatoria.blade.php`.
- [x] Actualizar `resources/views/layouts/dashboard.blade.php`:
  - Header institucional fijo de ancho completo a `top: 0` conteniendo `sidebar-brand-header`.
  - Sidebar posicionado por debajo del header (`top: 4rem`).
  - Botón flotante `#sidebarCenterToggle` circular centrado en la línea divisoria externa.
  - Script Anti-FOUC e inclusión de estilos de paleta.
- [x] Actualizar `resources/views/partials/dashboard-sidebar.blade.php`:
  - Retiro de `sidebar-brand-header` y de `sidebar-user-footer`.
- [x] Actualizar `resources/views/components/layouts/app.blade.php`:
  - Inclusión de Anti-FOUC script y estilos de paleta universal.

### Fase 3: Controlador, Rutas y Módulo en Perfil Institucional ITNN
- [x] Modificar `app/Http/Controllers/PerfilInstitucionalController.php` agregando `guardarPaleta()` y pasando listas de paletas y convocatorias a la vista.
- [x] Registrar rutas en `routes/web.php` (`institucional.perfil.guardar_paleta`, `institucional.perfil.paleta_activa`).
- [x] Actualizar `resources/views/dashboard/perfil_institucional/formulario.blade.php`:
  - Agregar botón Tab 6 `tab-btn-paleta`.
  - Construir sección `seccion-paleta` con selectores de color, creación de perfiles y previsualización en vivo.
  - Añadir funciones JS `guardarPaletaConvocatoria()`, `seleccionarPerfilColor()`, `nuevoPerfilColor()` y actualización reactiva de `:root`.

### Fase 4: Pruebas Automatizadas y Bitácora
- [x] Desarrollar `tests/Feature/PaletaColorConvocatoriaYSidebarAjustadoTest.php`.
- [x] Sincronizar `tests/Feature/SidebarFullHeightEIntegridadLoginPortadaTest.php`.
- [x] Ejecutar la suite completa y registrar en `planes/bitacora.md`.

---

## 4. Definition of Done (DoD)

- [x] Cero claves autoincrementables (PK natural `codigo_perfil_color`).
- [x] Cero ENUMs (uso de booleanos y entidades normalizadas).
- [x] Nombres en español en entidades y columnas de negocio.
- [x] Marca del sidebar reubicada al Header institucional.
- [x] Sidebar inicia por debajo del Header (`top: 4rem`).
- [x] Botón de colapso centrado exactamente sobre la línea externa del sidebar (`-right-3.5`).
- [x] Eliminados del sidebar avatar, conmutador rápido y logout.
- [x] Modo claro/oscuro persistente sin parpadeos.
- [x] Variables CSS de la convocatoria activa inyectadas globalmente.
- [x] Pestaña de edición cromática en Perfil Institucional ITNN funcional.
- [x] 100% de pruebas PHPUnit pasando (33 tests, 585 assertions).
