# Plan de Acción - PLA-077: Botón Flotante con Mascota Iguana y Colapso Suave del Bloque Superior de Identidades al Deslizarse

## 1. Contexto
En continuidad a la optimización del portal institucional Reto Iguana ITNN (PLA-076), se requiere que el botón de retorno ("Inicio") al detectar el desplazamiento de la página (`scroll bar`) contenga la mascota iguana oficial del encabezado (`logo-iguana.webp`), y que al deslizarse la página hacia abajo se colapse suavemente el bloque superior de identidades educativas (SEP, TecNM, ITNN, Reto Iguana), permaneciendo fijado en el top únicamente el menú de navegación institucional (`site-nav`), con transiciones fluidas de altura, opacidad y traslación, sin saltos de layout ni permitir que el contenido quede oculto o pase debajo del menú de manera desfasada.

## 2. Objetivo
1. Integrar la mascota oficial iguana del ITNN en el botón flotante de retorno "Inicio", con micro-animaciones interactivas de elevación, estilo institucional en azul marino y dorado, y retorno suave (`smooth scroll`).
2. Implementar el colapso suave del bloque superior de identidades educativas del encabezado al deslizarse la página (`scrolleado = window.pageYOffset > 40`), manteniendo fijado de manera continua y nativa el contenedor institucional en el top de la página (`header-institucional-sticky`, `sticky top-0 z-50`).
3. Eliminar la dependencia de utilidades precompiladas ausentes en Vite y resolver la transición de colapso mediante clases maestras GPU en `theme-default.css` (`header-logos-colapsable` y `.is-collapsed`), garantizando fluidez visual del 100% en navegadores de escritorio y móviles sin saltos de layout (`CLS = 0`).

## 3. Metas
- [x] Inclusión de la mascota iguana oficial (`logo-iguana.webp`) en el botón flotante con diseño en píldora, borde dorado `#bc955c`, tipografía Montserrat/Inter y micro-animación en hover (`group-hover:-translate-y-1 group-hover:scale-110`).
- [x] Creación de clases maestras en el tema visual institucional: `.header-institucional-sticky`, `.header-logos-colapsable` y `.header-logos-colapsable.is-collapsed` en `resources/css/themes/theme-default.css` y `public/css/theme-default.css`.
- [x] Integración de estado reactivo Alpine.js en `app.blade.php`: `scrolleado = (window.pageYOffset > 40)` y `mostrarBotonInicio = (window.pageYOffset > 250)`, con inicialización segura al recargar la página.
- [x] Eliminación de saltos de layout y desfases de contenido al situar el encabezado en flujo documental normal con fijación `sticky top: 0`, permitiendo que el contenido fluya debajo del menú al deslizarse sin requerir espaciadores estáticos arbitrarios.
- [x] Sustitución de `x-collapse` por `x-transition` nativa en el menú móvil para máxima compatibilidad sin dependencias externas.
- [x] Plena responsividad móvil y de escritorio confirmada en Apache.

## 4. Alcance
- `api/resources/views/components/layouts/app.blade.php`: Estructura unificada de encabezado sticky, colapso reactivo `.is-collapsed` y botón flotante con mascota iguana.
- `api/resources/views/partials/header-logos.blade.php`: Franja de identidades educativas con borde integrado en el contenedor colapsable.
- `api/resources/css/themes/theme-default.css` y `api/public/css/theme-default.css`: Reglas canónicas del encabezado colapsable y sticky.
- `planes/bitacora.md` y documentación versionada.

## 5. Fuera de alcance
- Módulos de InnovaTec (prohibición estricta de convocatoria).
- Alteración de las reglas relacionales de base de datos o lógica de examen.

## 6. Reglas aplicables
- **Regla de Identidad Institucional**: Colores oficiales Azul Marino ITNN (`#1b396a`), Dorado (`#bc955c`), Oro brillante (`#ffcd65`) y tipografías normativas Montserrat/Inter.
- **Regla de Accesibilidad**: Botón con `aria-label`, foco visible (`focus:ring-4`), tamaño táctil ergonómico y contraste WCAG 2.1 AA.
- **Regla de Cero Salto de Layout (CLS = 0)**: Header sticky unificado sin saltos DOM ni espaciadores desfasados.

## 7. Entregables
1. `api/resources/views/components/layouts/app.blade.php` (Header colapsable en scroll y botón flotante con mascota iguana).
2. `api/resources/views/partials/header-logos.blade.php` (Franja de identidades adaptada).
3. `api/resources/css/themes/theme-default.css` y `api/public/css/theme-default.css` (Clases canónicas de animación y fijación).
4. `planes/v77_boton_flotante_iguana_y_colapso_identidades_scroll/plan_de_accion.md`.
5. Actualización de `planes/bitacora.md`.

## 8. Implementación
1. **Botón Flotante con Mascota Iguana**:
   - Se integró la imagen oficial de la mascota iguana del ITNN (`https://www.nortenayarit.tecnm.mx/images/optimized/logo-iguana.webp`, fallback circular institucional).
   - Se añadió micro-animación en hover donde la iguana y la flecha superior se elevan (`group-hover:-translate-y-1 group-hover:scale-110`).
   - El botón se despliega suavemente a partir de los 250px de scroll vertical (`mostrarBotonInicio = window.pageYOffset > 250`).
2. **Colapso del Bloque Superior al Deslizarse**:
   - Se configuró el contenedor del encabezado con `.header-institucional-sticky` (`position: sticky; top: 0; z-index: 50;`).
   - La franja de identidades educativas se configuró con `.header-logos-colapsable` y la clase condicional `.is-collapsed` controlada por Alpine.js (`scrolleado = window.pageYOffset > 40`).
   - Al deslizarse, `max-height` transiciona suavemente de 80px a 0px, `opacity` a 0 y `transform: translateY(-8px)` con una curva Bézier `cubic-bezier(0.4, 0, 0.2, 1)`, ocultando completamente la franja de logos y dejando anclado únicamente el menú `site-nav` en el top.
   - Al regresar a la cima (`scroll <= 40px`), la franja de logos se expande suavemente retornando a su estado completo.
   - El menú móvil se actualizó con transiciones nativas `x-transition` para apertura instantánea y sin bloqueos de dependencias.

## 9. Pruebas
1. **Prueba de Renderizado Web (Apache HTTP 200)**: Peticiones a `http://localhost/retoiguana/api/public/` y subpáginas, validando la presencia de las clases `header-institucional-sticky`, `header-logos-colapsable`, `is-collapsed` y el botón con la mascota iguana.
2. **Inspección de Estados Reactivos**: Verificación de los estados `scrolleado` (colapso de franja de identidades) y `mostrarBotonInicio` (aparición del botón con la iguana).
3. **Validación de Responsividad**: Comprobación en resoluciones móviles (<640px) y de escritorio, confirmando la estabilidad del layout sin desbordamientos.

## 10. Riesgos
- *Riesgo*: Interferencia de caché del navegador con las hojas de estilo anteriores.
- *Mitigación*: Enlace versionado en `estilos-paleta-convocatoria.blade.php` con `filemtime` (`?v=...`) para forzar la recarga inmediata del CSS modificado.

## 11. Siguiente paso
- Validación visual directa por parte del usuario en el navegador local y continuidad al siguiente módulo del portal.
