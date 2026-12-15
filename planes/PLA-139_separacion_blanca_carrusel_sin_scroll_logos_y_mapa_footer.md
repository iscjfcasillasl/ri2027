# Plan de Acción: PLA-139 - Separación Blanca del Carrusel, Erradicación de Scroll Horizontal en Botones/Texto y Ampliación de Logos y Mapa en Footer

## 1. Contexto
En el portal público y Landing Home (`/`):
1. La franja de separación entre el menú principal institucional y el carrusel de bienvenida tenía fondo azul marino (`#0d1b33`), requiriéndose en color blanco para crear una delimitación nítida con el menú superior.
2. En la sección hero, el bloque de botones y textos informativos presentaba una barra de desplazamiento horizontal nativa antiestética (`overflow-x-auto` + `sm:flex-nowrap`), dificultando la lectura y experiencia ergonómica en pantallas medianas o ventanas ajustadas.
3. En el pie de página institucional ([footer-institucional.blade.php](file:///c:/xampp/htdocs/retoiguana/api/resources/views/partials/footer-institucional.blade.php)), los logotipos oficiales del ITNN y del evento Reto Iguana en la columna 1 se mostraban de tamaño muy reducido (`h-11` / 44px), y la imagen que abre el mapa de ubicación del campus ITNN tenía dimensiones pequeñas (`h-36 sm:h-40` / 144px-160px).

## 2. Diagnóstico y Causa Raíz
* **Separación Carrusel-Menú**: El contenedor divisor tenía la clase `bg-[#0d1b33]` en lugar de blanco puro institucional (`bg-white`).
* **Scroll Horizontal en Botones/Texto**: El contenedor padre de los 4 botones del hero utilizaba `sm:flex-nowrap items-center gap-2.5 sm:gap-3 pt-2 overflow-x-auto pb-1`, lo que forzaba al navegador a dibujar una barra de desplazamiento horizontal (con flechas laterales) siempre que el ancho de la ventana fuera inferior a la suma fija de los botones.
* **Logotipos y Mapa en Footer**:
  - Los logos del ITNN y Reto Iguana estaban parametrizados con `h-11` (44px), resultando visualmente desproporcionados respecto a la tipografía del nombre institucional y la tarjeta de visitas.
  - La tarjeta con imagen de satélite/fachada del campus que abre la ubicación en el mapa tenía un alto máximo de `h-36 sm:h-40`, limitando la visibilidad del predio universitario.

## 3. Solución Implementada
1. **Franja Blanca de Separación**:
   - En [inicio.blade.php](file:///c:/xampp/htdocs/retoiguana/api/resources/views/livewire/paginas/inicio.blade.php), se actualizó el divisor a `<div class="h-6 sm:h-8 lg:h-10 w-full bg-white border-b border-slate-200"></div>`.
2. **Erradicación del Desplazamiento Horizontal en Hero**:
   - Se removió `overflow-x-auto`, `pb-1` y `sm:flex-nowrap`.
   - Se estableció un comportamiento fluido adaptable con `flex flex-wrap items-center gap-2.5 sm:gap-3 pt-2`, permitiendo que los botones se acomoden elegantemente en filas sin forzar jamás barras de scroll horizontal.
   - En la pastilla informativa de pre-registro se aplicó `max-w-full leading-normal` para garantizar retorno de carro natural en cualquier ancho de dispositivo.
3. **Ampliación de Logotipos y Mapa en Footer**:
   - En [footer-institucional.blade.php](file:///c:/xampp/htdocs/retoiguana/api/resources/views/partials/footer-institucional.blade.php), se aumentaron los logotipos de la columna 1 a `h-16 sm:h-20 lg:h-22` (64px - 88px) con espaciado confortable y sombra sutil `drop-shadow-md`.
   - Se amplió la imagen interactiva del campus ITNN a `h-52 sm:h-60 lg:h-64` (208px - 256px) con bordes redondeados `rounded-2xl`, marco institucional `border-2 border-white/20` con hover dorado y enlace directo a Google Maps (`Instituto Tecnológico del Norte de Nayarit, Ruiz, Nayarit`).
   - Se actualizaron los logos de la franja legal inferior a `h-9 sm:h-11`.

## 4. Pruebas y Certificación
- Creada suite [Pla139SeparacionBlancaSinScrollLogosYMapaTest.php](file:///c:/xampp/htdocs/retoiguana/api/tests/Feature/Pla139SeparacionBlancaSinScrollLogosYMapaTest.php) (2 pruebas, 9 aserciones, 100% aprobado).
- Verificado [Pla137SeparacionCarruselMenuCertamenYTablaPlantelesTest.php](file:///c:/xampp/htdocs/retoiguana/api/tests/Feature/Pla137SeparacionCarruselMenuCertamenYTablaPlantelesTest.php) (3 pruebas, 24 aserciones, 100% aprobado).
- Verificado [AccesoDatosSpOnlyTest.php](file:///c:/xampp/htdocs/retoiguana/api/tests/Feature/AccesoDatosSpOnlyTest.php) (2 pruebas, 8 aserciones, 0 violaciones).
- Recompilados estilos con Vite (`app-DTrzyqYY.css`) y publicado tema unificado (`theme-default.css`).
