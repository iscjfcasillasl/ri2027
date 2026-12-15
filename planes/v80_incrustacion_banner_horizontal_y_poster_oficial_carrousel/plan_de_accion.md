# Plan de Acción PLA-080: Incrustación de Banner Horizontal en Carrusel y Despliegue de Póster Oficial Vertical

## 1. Contexto
El usuario proporcionó las dos piezas gráficas oficiales definitivas de la Convocatoria Reto Iguana 2027 generadas por el equipo de diseño institucional del ITNN:
1. Una imagen horizontal panorámica (1024x409 px) conteniendo la infografía completa con mascota, campus ITNN, planteles participantes, requisitos oficiales, proceso de evaluación en 2 fases y los 7 ejes disciplinares STEM.
2. Una imagen vertical en formato póster oficial (682x1024 px) con la misma identidad para difusión normativa y afiches.

## 2. Objetivo
Incrustar de forma armónica y responsiva el banner horizontal en el carrusel de la página de inicio respetando la altura inmutable de 500px, vincular el póster oficial vertical en la portada del carrusel y en la página de convocatoria, e incorporar modales de visualización en alta resolución con opciones de descarga directa.

## 3. Metas
- Incrustar el banner horizontal oficial en el Slide 1 del carrusel de `inicio.blade.php`, con borde dorado `#bc955c`, sombra institucional y modal de pantalla completa al hacer clic.
- Desplegar el póster oficial vertical en la tarjeta lateral del Slide 0 y en la barra lateral de la página de convocatoria oficial (`convocatorias.blade.php`).
- Suministrar botones de descarga en formatos `.png` y `.jpg` para ambos recursos gráficos normativos.
- Mantener la suite de deuda técnica `AccesoDatosSpOnlyTest` en 0 violaciones.

## 4. Alcance
- Vistas Livewire: `inicio.blade.php` y `convocatorias.blade.php`.
- Almacenamiento público: `public/img/banner_horizontal_reto_iguana_2027.png`, `public/img/poster_oficial_reto_iguana_2027.jpg`, `public/img/convocatoria_2027.png`, `public/docs/poster_oficial_reto_iguana_2027.jpg` y `public/docs/Convocatoria_.png`.
- Recompilación de bundle Vite (`npm run build`).

## 5. Fuera de alcance
- Modificación de esquemas o catálogos en base de datos.
- Módulos de InnovaTec o ferias tecnológicas.

## 6. Reglas aplicables
- Altura inmutable del carrusel a 500px (`overflow: hidden`).
- Accesibilidad visual y contraste WCAG 2.1 AA.
- Cero deudas en la política SP-Only (`AccesoDatosSpOnlyTest`).

## 7. Entregables
1. Imágenes optimizadas en `api/public/img/` y `api/public/docs/`.
2. Slide 1 del carrusel actualizado con el banner horizontal de 1024x409 y modal para alta resolución.
3. Slide 0 del carrusel con el póster oficial vertical interactivo.
4. Sección lateral de `convocatorias.blade.php` con tarjeta del Cartel Oficial 2027 y modales para ambos formatos.
5. Evidencias de pruebas capturadas por el subagente de navegación.

## 8. Implementación
- Se copiaron y convirtieron las imágenes originales a `api/public/img/` y `api/public/docs/`.
- En `inicio.blade.php`, se reemplazaron las cajas estáticas de texto del Slide 1 por el banner panorámico enmarcado con control de zoom interactivo en modal Alpine.js.
- En `convocatorias.blade.php`, se integró la sección "Cartel Oficial 2027" en la barra lateral con accesos para ampliar y descargar en alta resolución.
- Se recompilaron los estilos mediante `npm run build` y se limpiaron cachés de Blade.

## 9. Pruebas
- Validación visual con `browser_subagent`: capturas `landing_hero_poster_1793321072844.png`, `poster_modal_open_1793321089936.png`, `carousel_slide1_banner_1793321198075.png`, `banner_modal_open_1793321244930.png` y `convocatoria_page_cartel_1793321222790.png`.
- Suite automatizada `AccesoDatosSpOnlyTest` aprobada al 100% con 0 deudas.

## 10. Riesgos
- Almacenamiento en caché de imágenes en navegadores de usuarios recurrentes (resuelto con nombres de archivo explícitos y cache-busting).

## 11. Siguiente paso
Entrega al usuario con enlaces directos y confirmación visual.
