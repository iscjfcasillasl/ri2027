# Plan de Acción - Versión 39: Corrección de Contraste, Tipografía y Heroicons en Sidebar, Rediseño del Dropdown Profile Menu y Carrusel en Home

**Identificador del Plan**: `PLA-039`  
**Versión**: `v1.0`  
**Fecha de Emisión**: 2026-10-20  
**Agente Responsable**: `orquestador` (con `disenador-ui-ux`, `frontend-livewire-filament`, `backend-laravel`, `qa-tester`)  
**Estado**: **Completado**  

---

## 1. Contexto

Tras la entrega del rediseño UI minimalista (PLA-038), la inspección visual en capturas de pantalla reales reveló áreas de mejora fundamentales:
1. **Contraste de Fondo y Texto en Dashboard**: El sidebar administrativo se mostraba con fondo blanco no intencionado debido a clases arbitrarias de Tailwind no procesadas, provocando que los textos cian/teal y los iconos fueran invisibles contra el fondo claro.
2. **Contraste de Texto en Home**: El bloque final de Estímulos y Premios del Home no renderizaba el gradiente oscuro de Tailwind, mostrando texto blanco sobre fondo blanco.
3. **Legibilidad de Texto y Heroicons en Sidebar**: Los títulos de categoría y enlaces del menú lateral poseían tamaños tipográficos reducidos (10px - 13px) e iconos pequeños (20px), demandándose un incremento a tamaños mayores (14px - 15px) y Heroicons destacados (24px) con colores nítidos.
4. **Header-Menu Global**: El estilo minimalista de `theme-default.css` debe homologarse tanto en el topbar administrativo como en el menú de navegación del portal de inicio.
5. **Drop-down Profile Menu**: El menú emergente del perfil de usuario en el header se encontraba desarticulado, sin bordes suaves, con dimensiones comprimidas y carente de diseño minimalista.
6. **Carrusel en Contenido Inicial del Home**: Los bloques informativos de Áreas/Categorías de conocimiento y Fases de la olimpiada deben interactuar como un carrusel dinámico y responsive.

---

## 2. Objetivo

Resolver integralmente los problemas de contraste asegurando fondos oscuros nativos certificados en CSS, elevar el tamaño y legibilidad tipográfica y de Heroicons en el sidebar, aplicar el estilo minimalista al header-menu y rediseñar por completo el dropdown profile menu con curvas de 16-20px y elevación natural, e implementar un carrusel interactivo fluido para los bloques de contenido inicial en el Home.

---

## 3. Metas

* **Meta 1 (Garantía de Contraste Absoluto en Sidebar)**: Fijar `background: #142340 !important;` en `.sidebar-institucional` con texto blanco/slate-100 para garantizar contraste WCAG AA en cualquier estado.
* **Meta 2 (Incremento de Tamaño y Legibilidad en Sidebar)**: Ampliar tipografía a 14px en items principales, 12px en separadores de categoría y escalar Heroicons a 24px (`w-6 h-6`) con trazos nítidos (`stroke-width="2.2"`) y tonos dorados/menta de alto contraste.
* **Meta 3 (Estilo Minimalista en Header-Menu)**: Homologar el Topbar del Dashboard y la barra de navegación del Home con botones redondeados de 12px, hover suave y separadores prolijos.
* **Meta 4 (Rediseño Total del Dropdown Profile Menu)**: Reestructurar `user-dropdown-menu.blade.php` con contenedor de 320px, radio de 20px, sombra flotante `0 15px 35px rgba(0,0,0,0.12)`, padding generoso, switch de temas pulcro y botón de logout diferenciado.
* **Meta 5 (Carrusel de Contenido en Home)**: Convertir las tarjetas de áreas de conocimiento y modalidades en `inicio.blade.php` en un carrusel interactivo con controles de navegación, bullets de posición y transición fluida en Alpine.js.
* **Meta 6 (Corrección de Texto Blanco en Home)**: Inyectar estilos inline robustos en el banner de Premios y Estímulos asegurando fondo oscuro degradado `#11244d` a `#0f766e` con texto blanco y dorado nítido.

---

## 4. Alcance

* `resources/views/layouts/dashboard.blade.php`
* `resources/views/partials/dashboard-sidebar.blade.php`
* `resources/views/partials/user-dropdown-menu.blade.php`
* `resources/views/livewire/paginas/inicio.blade.php`
* `resources/views/components/layouts/app.blade.php`
* `public/css/theme-default.css`
* `tests/Feature/RedisenioUiMinimalistaYTemasTest.php`

---

## 5. Fuera de Alcance

* Ninguna alteración a la lógica de negocio, bases de datos o módulos de InnovaTec.

---

## 6. Reglas Aplicables

* Cero claves autoincrementales, cero ENUMs, cero JSON relacional.
* Tipografía corporativa oficial (Montserrat / Inter).
* Accesibilidad WCAG 2.1 AA (contraste mínimo 4.5:1).
* Registro en `planes/bitacora.md`.

---

## 7. Entregables

1. Sidebar administrativo con fondo `#142340` forzado en CSS, Heroicons de 24px y textos de 14px altamente legibles.
2. Menú desplegable de perfil de usuario (`user-dropdown-menu.blade.php`) con diseño de 20px de radio, sombra difusa y layout armónico.
3. Carrusel interactivo en Home (`inicio.blade.php`) para las categorías y fases del concurso.
4. Sección de Premios y Estímulos con fondo oscuro garantizado y tipografía blanca/dorada de alto contraste.
5. Pruebas automatizadas actualizadas y bitácora al día.

---

## 8. Implementación

1. Ajustar `.sidebar-institucional` en `layouts/dashboard.blade.php` con `background: #142340 !important; color: #f8fafc !important;`.
2. Modificar `dashboard-sidebar.blade.php` para agrandar fuentes e iconos (24px, texto 14px).
3. Rediseñar `user-dropdown-menu.blade.php`.
4. Implementar carrusel en `inicio.blade.php` con Alpine.js (`x-data="{ activeIndex: 0, total: 3 }"`).
5. Corregir contraste de `section` de Premios en `inicio.blade.php` mediante `style="background: linear-gradient(135deg, #11244d 0%, #162e60 50%, #0f766e 100%) !important;"`.
6. Validar con suite Pest / PHPUnit.

---

## 9. Pruebas

* Pruebas automatizadas con `php artisan test --filter=RedisenioUiMinimalistaYTemasTest`.
* Verificación de persistencia de estilos, carrusel y dropdown en HTML renderizado.

---

## 10. Riesgos

* Ruptura de responsive en carrusel en pantallas ultra compactas (< 360px).
  - *Mitigación*: Utilizar flex con `min-w-full` y `snap-x` de CSS nativo combinado con Alpine.js.

---

## 11. Siguiente Paso

Comenzar la implementación inmediata en el Sidebar y layouts.
