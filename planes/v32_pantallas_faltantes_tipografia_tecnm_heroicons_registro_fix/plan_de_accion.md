# Plan de Acción PLA-032: Pantallas Faltantes del Sidebar, Tipografía Oficial TecNM, Heroicons en Submenús y Corrección del Pre-Registro

## 1. Identificación y Control del Plan
* **Identificador**: PLA-032
* **Versión**: v1.0
* **Fecha**: 2026-10-19
* **Agentes Responsables**: `orquestador` / `frontend-livewire-filament` / `disenador-ui-ux` / `backend-laravel` / `qa-tester`
* **Estado**: En Ejecución

---

## 2. Contexto
El usuario ha emitido requerimientos prioritarios para la plataforma Reto Iguana:
1. **Desbloqueo del Pre-Registro**: Al llenar el formulario de pre-registro (`/registro`), la pantalla se bloqueaba mostrando un overlay oscuro de error. Se identificó la causa-raíz en MySQL/Laravel (`Table 'laravel.sessions' doesn't exist`) al fallar una petición asíncrona de Livewire, sumado a la falta de intercepción del modal negro nativo de Livewire.
2. **Ajuste del Formulario al Content**: El formulario de pre-registro se encontraba atrapado dentro de múltiples paneles y contenedores anidados con padding y sombras redundantes. Debe ajustarse limpiamente al `#content` eliminando/reduciendo el panel de fondo exterior sin alterar sus campos, pasos ni validaciones.
3. **Generación de Pantallas Faltantes**: Desarrollar todas las pantallas y módulos operativos descritos en el sidebar y sus opciones (`simulacros`, `aplicacion-fase1`, `horarios`, `banco-reactivos`, `directorio-ems/planteles`, `participacion`, `conversion`, `subsistemas`, `comunicados`, `bases-oficiales`, `cronograma`, `usuarios`, `auditoria`, `soporte`), eliminando la tarjeta genérica de "Sección en Proceso".
4. **Tipografía Oficial TecNM y Aumento del Tamaño de Letra**:
   - Títulos, cabeceras, enlaces de navegación y badges: **Montserrat** (font-display).
   - Textos de contenido, tablas y descripciones: **Inter** / **Nunito**.
   - Aumento general de tamaños de letra en el sidebar y módulos, eliminando tamaños microscópicos (`text-[10px]`) e implementando tamaños legibles (12px - 14px - 16px).
5. **Heroicons Descriptivos para Todo Menú y Submenú**:
   - Cada elemento padre y cada elemento hijo de submenú en `dashboard-sidebar.blade.php` debe contar con su propio Heroicon descriptivo vectorial (reemplazando los puntos circulares previos).

---

## 3. Metas y Entregables
1. **Configuración de Sesiones y Blindaje Livewire**:
   - `.env` y `config/session.php` configurados con `SESSION_DRIVER=file`.
   - `config/database.php` con fallback `'retoIguana'`.
   - Interceptor JavaScript global en `components/layouts/app.blade.php` para prevenir modales oscuros bloqueantes.
2. **Ajuste Ergonómico del Pre-Registro**:
   - Simplificación del contenedor exterior en `resources/views/livewire/registro-aspirante.blade.php` y `components/layouts/app.blade.php`.
   - Preservación exacta de la lógica de negocio, 3 pasos, validaciones y diseño interno del formulario.
3. **Colección de Heroicons Vectoriales**:
   - Generación de todos los componentes SVG faltantes en `resources/views/partials/heroicons/` (`users`, `chart-bar`, `sparkles`, `beaker`, `play-circle`, `clock`, `archive-box`, `exclamation-triangle`, `document-text`, `megaphone`, `arrow-trending-up`, `table-cells`, `calendar`, `key`, `shield-exclamation`, `adjustments-horizontal`, `check-badge`, `chevron-right`, `document-chart-bar`).
4. **Sidebar Homologado con Tipografía TecNM y Heroicons**:
   - Actualización de `resources/views/partials/dashboard-sidebar.blade.php` con claves `'icono'` en todos los submenús y renderizado dinámico de Heroicons.
   - Incremento de tamaño de tipografía a `text-sm font-display font-bold` (Montserrat).
5. **Nuevas Pantallas y Vistas Modulares Operativas**:
   - Creación de vistas en `resources/views/dashboard/modulos/`:
     - `seccion_simulacros.blade.php`
     - `seccion_aplicacion_fase1.blade.php`
     - `seccion_horarios.blade.php`
     - `seccion_banco_reactivos.blade.php`
     - `seccion_directorio_ems.blade.php`
     - `seccion_participacion_cobertura.blade.php`
     - `seccion_conversion_vocacional.blade.php`
     - `seccion_subsistemas_analisis.blade.php`
     - `seccion_comunicados.blade.php`
     - `seccion_bases_oficiales.blade.php`
     - `seccion_cronograma_hitos.blade.php`
     - `seccion_usuarios_gestion.blade.php`
     - `seccion_auditoria_sistema.blade.php`
     - `seccion_soporte_ayuda.blade.php`
   - Actualización de `modulo_dinamico.blade.php` y `PreferenciaUsuarioController.php`.
6. **Pruebas y Verificación**:
   - Test automatizado Pest que verifique la carga HTTP 200 de todos los módulos sin pantallas vacías, la ausencia de bloqueo en pre-registro y la aplicación de tokens tipográficos.
