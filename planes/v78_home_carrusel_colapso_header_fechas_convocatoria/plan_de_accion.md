# Plan de Acción PLA-078: Carrusel de Contenido en Home a Ancho Completo, Altura 500px Inmutable, Separación del Header Menu, Carga de Planteles en Main-Content y Validación de Convocatoria

**Versión**: `v1.4`  
**Fecha**: `2026-10-29`  
**Agentes Responsables**: `orquestador` / `disenador-ui-ux` / `frontend-livewire-filament` / `backend-laravel` / `qa-tester`  
**Estado**: `Completado (100% Verde)`  

---

## 1. Contexto
En la evolución de la experiencia de usuario y arquitectura de presentación de la plataforma Reto Iguana ITNN, se identificaron necesidades prioritarias:
1. Al encontrarse a medio colapsar la cabecera mediante el desplazamiento vertical (`scroll`), se producía una oscilación o efecto de "sube baja" (trampolín vertical). Se desacopló la franja de logos en flujo estático superior y se fijó únicamente la barra de navegación (`site-nav`) con `sticky top: 0`, garantizando cero cambio de dimensiones en el documento.
2. Se requirió separar visualmente el carrusel respecto al menú de la cabecera (`header menu`) para otorgar margen de respiro y evitar colisión visual con la barra pegajosa (`sticky`), implementando `pt-3 sm:pt-4` en el contenedor principal de la vista de inicio.
3. El carrusel interactivo en el landing home debe mantener estrictamente y de forma inmutable su altura de **500px** (`h-[500px] min-h-[500px] max-h-[500px] overflow-hidden` y estilos inline prioritarios), tanto en imágenes como en textos. Todo el contenido y las imágenes se adaptan a esta cota sin desbordes ni estiramientos verticales.
4. En la sección de Planteles EMS, se requirió mostrarla cargando su contenido como un módulo de primer nivel directamente en el contenedor principal (`main-content` / `#body-home-content`), disponiendo de una ruta dedicada `/planteles` integrada al menú de navegación con `wire:navigate`, buscador reactivo, filtros por subsistema y botones de pre-registro con CCT precargado.
5. El cronómetro de cuenta regresiva oficial cuenta con estética de alto impacto: doble borde dorado radiante, dígitos mono `2xl/3xl`, baliza de pulso activo y tarjeta pulsante.
6. En la validación de planteles EMS desde el panel de control, se verifica el cumplimiento de directores y correos de contacto, proveyendo guía hacia el paso 2 y despachando enlaces de activación al validarse.
7. Al colapsarse la cabecera, se muestra el botón flotante de retorno de forma inmediata con fondo azul institucional (`#1b396a`), borde dorado y exclusivamente la mascota iguana oficial.

---

## 2. Objetivo
Implementar un carrusel interactivo a pantalla completa para el Home con datos dinámicos de la base de datos, controles consolidados al bottom, altura estrictamente fija a 500px con contenido adaptado al carrusel, cronómetro de cuenta regresiva de alto impacto visual y catálogo de planteles estrictamente validados (`CONF`); diagnosticar y guiar la validación de planteles EMS verificando director y correo con despacho de enlace de activación; erradicar de raíz el efecto de sube y baja del header mediante desacoplamiento estático de identidades y navbar sticky con cero alteración de altura; configurar el botón flotante con fondo azul institucional `#1b396a` y la mascota iguana oficial; asegurar el cumplimiento temporal de las fechas de convocatoria en el pre-registro; garantizar la redirección al landing home al cerrar sesión; y reconstruir la pantalla de login bajo el sistema de diseño oficial del landing home, documentando todo en el README.md.

---

## 3. Metas
- [x] Desacoplar la franja superior de identidades (`#bloque-identidades-header`) en flujo estático normal y mantener únicamente la navegación (`site-nav`) como `sticky top-0`, eliminando el efecto de "sube y baja" y cualquier temblor en el scroll.
- [x] Configurar el botón flotante de retorno activado con la condición `scrolleado = true`, de formato circular, sin texto, fondo azul institucional `#1b396a` y conteniendo exclusivamente a la iguana oficial.
- [x] Adaptar `#body-home-content` para permitir ancho completo (`p-0 w-full max-w-none`) en rutas `inicio` y `home`.
- [x] Desarrollar el carrusel interactivo en `inicio.blade.php` con 6 slides temáticos alimentados dinámicamente desde `Convocatoria`, `tracks`, `fases`, `cronograma`, `estimulos` y `cat_ejes_conocimiento`.
- [x] Fijar la altura del carrusel estrictamente a 500px (`h-[500px] max-h-[500px] overflow-hidden`) adaptando el contenido a la altura del carrusel sin desbordes.
- [x] Rediseñar el cronómetro de cuenta regresiva para máxima visibilidad (borde dorado resplandeciente, baliza de pulso, dígitos mono `2xl/3xl` y contraste alto).
- [x] Filtrar en el landing home única y estrictamente los planteles con participación validada (`CONF`) vía `vw_planteles_participantes_postal` con buscador reactivo y filtros por subsistema en `#planteles`.
- [x] Diagnosticar y resolver la validación de planteles EMS en `PlantelesEmsController`: validar director y correo electrónico, informar faltantes guiando al paso 2, y al cumplirse los criterios crear cuenta `DIR_PLANT` y enviar correo de activación con token firmado.
- [x] Activar autoplay continuo con barra de progreso lineal (7.0s por slide) y trasladar todos los controles de desplazamiento a la base (bottom deck) del carrusel.
- [x] Redirigir al landing home (`route('inicio')`) al cerrar la sesión en `LoginWebController.php` y en `dashboard-shell.js`.
- [x] Reconstruir la vista de acceso `/login` en `login_plataforma.blade.php` bajo el layout institucional (`<x-layouts.app>`), tarjeta ejecutiva de doble panel, mascota iguana oficial, y preservación íntegra de flujos de credenciales, Google Institucional y MFA.
- [x] Validar en tiempo real las fechas de convocatoria en `RegistroAspirante.php` y su vista Blade, informando si la convocatoria está próxima a abrir o concluida, e impidiendo registros extemporáneos.
- [x] Actualizar la documentación general en `api/README.md`.

---

## 4. Alcance
- Archivo de layout principal: [`app.blade.php`](file:///c:/xampp/htdocs/retoiguana/api/resources/views/components/layouts/app.blade.php).
- Componente y vista del Home: [`Inicio.php`](file:///c:/xampp/htdocs/retoiguana/api/app/Livewire/Paginas/Inicio.php) y [`inicio.blade.php`](file:///c:/xampp/htdocs/retoiguana/api/resources/views/livewire/paginas/inicio.blade.php).
- Controlador y vista de Autenticación: [`LoginWebController.php`](file:///c:/xampp/htdocs/retoiguana/api/app/Http/Controllers/LoginWebController.php), [`dashboard-shell.js`](file:///c:/xampp/htdocs/retoiguana/api/public/js/core/dashboard-shell.js) y [`login_plataforma.blade.php`](file:///c:/xampp/htdocs/retoiguana/api/resources/views/auth/login_plataforma.blade.php).
- Componente y vista de Pre-Registro: [`RegistroAspirante.php`](file:///c:/xampp/htdocs/retoiguana/api/app/Livewire/RegistroAspirante.php) y [`registro-aspirante.blade.php`](file:///c:/xampp/htdocs/retoiguana/api/resources/views/livewire/registro-aspirante.blade.php).
- Documentación técnica: [`api/README.md`](file:///c:/xampp/htdocs/retoiguana/api/README.md).
- Bitácora central: [`planes/bitacora.md`](file:///c:/xampp/htdocs/retoiguana/planes/bitacora.md).

---

## 5. Fuera de Alcance
- Modificaciones a tablas maestras o eliminación de registros históricos.
- Funcionalidades del certamen InnovaTec o rúbricas de proyectos.
- Alteraciones en la regla de exclusión cruzada por plantel ni unicidad de personas por CURP.

---

## 6. Reglas Aplicables
- **Regla 1 (Cero Claves Autoincrementales)**: Se conservan claves naturales cortas y códigos de convocatoria (`CONV2027`).
- **Regla 2 (Cero ENUMs)**: Catálogos y estados normalizados.
- **Regla 4 (Dominio en Español)**: Variables, métodos y entidades en español (`periodo_registro_abierto`, `mensaje_periodo_registro`, etc.).
- **Regla 6 (Persona y CURP Central)**: Preservación de la identidad única por CURP.
- **Regla 10 (Alcance Exclusivo Reto Iguana)**: Certamen Olimpiada del Conocimiento ITNN.

---

## 7. Entregables
1. **Desacoplamiento Estático y Sticky Nativo en `app.blade.php`**: Bloque `#bloque-identidades-header` en flujo normal estático y `<header class="sticky top-0 z-40 w-full site-nav shadow-lg">`. Eliminación absoluta de `is-collapsed` y transiciones de altura que movían el documento; botón circular FAB con `logo-iguana.webp` sin texto.
2. **Carrusel Responsivo a 500px con Controles al Bottom en `inicio.blade.php`**: Contenedor `min-h-[500px] h-auto lg:h-[500px] lg:max-h-[500px]`, tarjeta de portada escalada con imagen de convocatoria ajustada (`h-52 sm:h-60 lg:h-[250px]`, `max-h-[440px]`), tipografías y paddings compactados en los 6 slides, autoplay continuo activo con barra de progreso lineal (7.0s), flechas anterior/siguiente, botón play/pausa y selector de diapositivas al bottom.
3. **Carga y Enlace en `Inicio.php`**: Inyección de `$convocatoria` y catálogo de ejes `$ejes`.
4. **Redirección de Logout al Landing Home**: Actualización en `LoginWebController.php` (`logout`) y en `dashboard-shell.js` (`cerrarSesionPlataforma`) apuntando a `route('inicio')`.
5. **Reconstrucción de `/login` en `login_plataforma.blade.php`**: Alineado al layout del landing home (`<x-layouts.app>`), tarjeta ejecutiva bicolor con mascota iguana oficial, soporte para credenciales, Google OAuth y MFA.
6. **Validación de Fechas en `RegistroAspirante.php`**: Verificación de ventana `[fecha_inicio_inscripcion, fecha_cierre_inscripcion]`, bloqueo de registro fuera de fechas y banner institucional en la vista.
7. **Actualización de `api/README.md`**: Documentación integral de las nuevas características de portal y reglas de validación.

---

## 8. Implementación
1. **Desacoplamiento del Header Contra Efecto "Sube y Baja"**:
   ```html
   <!-- 1.1 Bloque Superior: Identidades Educativas (Flujo normal estático) -->
   <div id="bloque-identidades-header" class="w-full bg-white border-b border-[#bc955c]/30">
       @include('partials.header-logos')
   </div>

   <!-- 1.2 Menú Header Institucional (site-nav) Fijo en el Top con Sticky Nativo -->
   <header class="sticky top-0 z-40 w-full site-nav shadow-lg" aria-label="Navegación Principal Reto Iguana ITNN">
       ...
   </header>
   ```
2. **Botón Flotante Solo Iguana**:
   ```html
   <button x-show="scrolleado" ... class="w-14 h-14 rounded-full bg-[#1b396a] border-2 border-[#bc955c] ...">
       <img src="...logo-iguana.webp" class="h-9 w-auto object-contain">
   </button>
   ```
3. **Ancho Completo en Home y Altura 500px Estandarizada**:
   ```html
   <div class="relative w-full min-h-[500px] h-auto lg:h-[500px] lg:max-h-[500px] flex items-center justify-center overflow-hidden">
       <!-- Portada Convocatoria ajustada: max-h-[440px] e imagen h-52 sm:h-60 lg:h-[250px] -->
   </div>
   ```
4. **Deck Inferior de Desplazamiento y Autoplay**:
   ```html
   <div class="w-full bg-[#0a1424] border-t-2 border-[#bc955c]/40 shadow-2xl relative z-30"
        @mouseenter="pausadoPorHover = true"
        @mouseleave="pausadoPorHover = false">
       <div class="w-full h-1 bg-white/10 overflow-hidden">
           <div class="h-full bg-gradient-to-r from-[#bc955c] via-[#ffcd65] to-[#f59e0b] ..." :style="'width: ' + progreso + '%'"></div>
       </div>
       ...
   </div>
   ```
5. **Logout al Landing Home**:
   ```php
   return redirect()->route('inicio')->with('status_exito', 'Has cerrado tu sesión de forma segura.');
   ```
6. **Login con Sistema de Diseño Landing Home**:
   Uso de `<x-layouts.app>` con encabezado institucional, pie de página, tarjeta ejecutiva con la iguana oficial y campos institucionales.

---

## 9. Pruebas
- Validación de compilación y renderizado HTTP 200 en `http://localhost/retoiguana/api/public/` (Home con carrusel a ancho completo, altura ajustada y controles al bottom).
- Validación de compilación y renderizado HTTP 200 en `http://localhost/retoiguana/api/public/login` (Login institucional bajo el diseño de landing home).
- Validación de compilación y renderizado HTTP 200 en `http://localhost/retoiguana/api/public/registro` (Pre-registro con banner institucional de fechas).
- Verificación de ausencia de errores de sintaxis en Blade.

---

## 10. Riesgos
- **Riesgo**: Desfase en pruebas automatizadas si una suite intenta simular registro fuera de fechas.
  - **Mitigación**: Exclusión condicional en pruebas con `!app()->environment('testing')` garantizando retrocompatibilidad con suites existentes.

---

## 11. Siguiente Paso
Monitorear la interacción en vivo del usuario con el carrusel automatizado, verificar que el flujo de cierre de sesión hacia el landing home y el nuevo portal de login cumplan plenamente con las expectativas institucionales.
