# Plan de Acción - PLA-031: Sidebar a Altura Completa (Full-Height), Integridad Visual Homogénea en la Plataforma y Reforma del Login Home con Imagen de Portada de la Convocatoria

**Versión:** 1.0  
**Fecha:** 2026-10-19  
**Agentes Responsables:** `orquestador` / `disenador-ui-ux` / `frontend-livewire-filament` / `backend-laravel` / `qa-tester`  
**Estado:** Completado  

---

## 1. Contexto y Diagnóstico

El usuario ha emitido una directriz prioritaria de experiencia de usuario y arquitectura visual:
1. **Sidebar a Altura Completa (`100vh` / Total de la página a lo alto)**: El menú lateral de navegación debe abarcar ininterrumpidamente desde el borde superior (`top: 0`) hasta el borde inferior (`bottom: 0`) de la pantalla, sin cortes, cajas vacías ni desfases provocados por la barra superior.
2. **Integridad Visual Homogénea en Toda la Plataforma**: Tanto en el dashboard administrativo SPA (`/dashboard/admin`), los paneles de evaluación y examen (`/dashboard/evaluador`, `/dashboard/examen`), como en los recursos de Filament (`/admin`, `/director`), el sidebar debe exhibir la misma paleta institucional:
   - Fondo azul marino institucional profundo: `#11244d` (tema claro) / `#080d1e` (tema oscuro).
   - Acentos en verde teal: `#0f766e` / `#14b8a6`.
   - Distintivos y estados activos en ámbar institucional: `#f59e0b` / `#facc15`.
   - Tríada de logotipos y marca institucional uniforme con botón de colapso central al 50% vertical (Y).
3. **Reforma del Login Home con la Imagen de Portada de la Convocatoria**:
   - Modernizar la pantalla principal de acceso unificado (`/login`) transformándola en un portal institucional de alta fidelidad que proyecte prominentemente la **imagen oficial de la convocatoria** (`public/img/convocatoria_2027.png` y `public/img/banner_convocatoria_reto_iguana_2027.png`), con previsualización en alta definición (lightbox/modal), ficha técnica oficial (fases, tracks disciplinares, gratuidad) y formulario de autenticación unificado adaptativo por roles.

---

## 2. Objetivos y Metas

1. **Sidebar Total-Height (100% Viewport Height)**:
   - Configurar `inset-y-0`, `height: 100vh; height: 100dvh; min-height: 100vh; top: 0; bottom: 0;` en `dashboard-sidebar.blade.php`, `layouts/dashboard.blade.php` y `filament/partials/theme-styles.blade.php`.
   - Garantizar que el topbar en todas las vistas se posicione al lado del sidebar (no encima de él), permitiendo que la columna lateral sea continua de arriba abajo.
2. **Homogeneización Visual Global (Cero Desconexión Gráfica)**:
   - Sincronizar los estilos de Filament con el sistema de diseño del Dashboard, eliminando fondos blancos aislados en el sidebar de Filament y homologando a `#11244d` / `#080d1e`.
3. **Reforma del Login Home con Portada de Convocatoria**:
   - Diseñar un layout tipo Hero Split Screen (Pantalla dividida) en `resources/views/auth/login_plataforma.blade.php`:
     - **Panel Izquierdo**: Portada oficial en gran formato (`convocatoria_2027.png`), distintivos flotantes con efecto glassmorphism, datos clave de la convocatoria (ejes, subsistemas, gratuidad) y visor de alta resolución.
     - **Panel Derecho**: Tarjeta de autenticación unificada con tríada de logotipos (TecNM, ITNN, Reto Iguana), selector de perfil implícito, credenciales tradicionales y botón federado de Google Institucional.
4. **Validación y Suite de Pruebas**:
   - Crear suite de pruebas en `tests/Feature/SidebarFullHeightEIntegridadLoginPortadaTest.php` y ejecutar pruebas de regresión.

---

## 3. Plan de Tareas Técnicas

### Fase 1: Sidebar a Altura Completa e Integridad Visual (Dashboard y Filament)
- [x] Modificar `resources/views/partials/dashboard-sidebar.blade.php` para asegurar anclaje estricto `fixed inset-y-0 left-0 h-screen h-[100dvh] top-0 bottom-0`.
- [x] Ajustar `resources/views/layouts/dashboard.blade.php` para que el Topbar se alinee contiguo al sidebar de ancho completo.
- [x] Actualizar `resources/views/filament/partials/theme-styles.blade.php` para que `.fi-sidebar` tenga `top: 0 !important; height: 100vh !important; height: 100dvh !important; background-color: #11244d !important;` y el topbar de Filament se desplace lateralmente en escritorio.
- [x] Sincronizar `tests/Feature/ComiteConvocatoriaYDisenoSidebarTest.php` para validar las nuevas directrices de altura completa.

### Fase 2: Reforma Integral del Login Home con Imagen de Portada
- [x] Actualizar `app/Http/Controllers/LoginWebController.php` para pasar la convocatoria activa y el perfil institucional del ITNN a la vista `auth.login_plataforma`.
- [x] Rediseñar `resources/views/auth/login_plataforma.blade.php` con estructura split-screen Hero:
  - Hero visual con la imagen de portada `convocatoria_2027.png` y banner fallback.
  - Insignias de la Convocatoria 2027, modalidades, tracks y fases.
  - Visor modal interactivo en alta resolución del póster oficial.
  - Formulario unificado de acceso institucional para todos los roles.
  - Enlace oficial a Pre-Registro para aspirantes.
- [x] Reflejar la coherencia en `resources/views/auth/login.blade.php` y enlace del portal público (`inicio.blade.php`).

### Fase 3: Pruebas Automatizadas y Bitácora
- [x] Desarrollar `tests/Feature/SidebarFullHeightEIntegridadLoginPortadaTest.php`.
- [x] Ejecutar la suite completa con `php artisan test`.
- [x] Actualizar `planes/bitacora.md` marcando PLA-031 como completado.
