# PLA-137: Separación Header-Carrusel, Habilitación de Menú Certamen, Navegación Inmediata de Hero y Directorio de Planteles Validados en Table-Data con Paginación y Escudos

## 1. Contexto
A partir de la retroalimentación del usuario sobre el portal público de la **Olimpiada del Conocimiento Reto Iguana 2027 (ITNN)**, se identificaron y atendieron cuatro requerimientos clave de diseño y experiencia de usuario:
1. **Separación de Cabecera y Carrusel:** Falta de espacio y respiración visual entre el menú de navegación institucional superior (`site-nav`) y el contenedor del carrusel fotográfico.
2. **Claridad e Integración Fotográfica de Teki en el Carrusel:** Las imágenes requerían mayor iluminación y claridad visual; además, se incorporó como diapositiva estelar la imagen oficial de Teki frente al edificio del ITNN (`hero-4-teki-itnn.webp`).
3. **Navegación del Botón del Hero:** El botón principal de exploración realizaba un desplazamiento excesivo hasta secciones distantes en lugar de conducir de forma natural a la bienvenida del certamen académico (`#bienvenida-title`).
4. **Habilitación Total del Menú Desplegable "Certamen":** El dropdown presentaba clases CSS que provocaban bloqueo (`pointer-events-none`) impidiendo interactuar libremente con sus opciones.
5. **Directorio de Planteles Validados en Modalidad Tabla (Table-Data):** El padrón oficial de bachilleratos y preparatorias confirmadas requería desplegarse como tabla de datos estructurada con paginación configurable (10, 20, 30 registros), filtros en vivo y presentación de su escudo o logotipo institucional en miniatura.

## 2. Objetivo
Proporcionar una transición visual espaciosa entre la barra de navegación y el carrusel con mayor luminosidad y presencia del avatar oficial Teki, asegurar que el menú "Certamen" sea 100% interactivo, afinar el anclaje del botón explorar y transformar la vista de `/planteles` en un DataGrid profesional con selector de vista (tabla/tarjetas), paginación y miniaturas de escudos.

## 3. Entregables Técnicos
- Migración de base de datos: [`2026_11_18_000136_ampliar_emblemas_planteles_validados_pla137.php`](file:///c:/xampp/htdocs/retoiguana/api/database/migrations/2026_11_18_000136_ampliar_emblemas_planteles_validados_pla137.php).
- Componentes Livewire y Vistas Blade:
  - [`app.blade.php`](file:///c:/xampp/htdocs/retoiguana/api/resources/views/components/layouts/app.blade.php)
  - [`Inicio.php`](file:///c:/xampp/htdocs/retoiguana/api/app/Livewire/Paginas/Inicio.php) y [`inicio.blade.php`](file:///c:/xampp/htdocs/retoiguana/api/resources/views/livewire/paginas/inicio.blade.php)
  - [`Planteles.php`](file:///c:/xampp/htdocs/retoiguana/api/app/Livewire/Paginas/Planteles.php) y [`planteles.blade.php`](file:///c:/xampp/htdocs/retoiguana/api/resources/views/livewire/paginas/planteles.blade.php)
- Recursos multimedia:
  - [`hero-4-teki-itnn.webp`](file:///c:/xampp/htdocs/retoiguana/api/public/images/hero/hero-4-teki-itnn.webp)
- Pruebas automatizadas:
  - [`Pla137SeparacionCarruselMenuCertamenYTablaPlantelesTest.php`](file:///c:/xampp/htdocs/retoiguana/api/tests/Feature/Pla137SeparacionCarruselMenuCertamenYTablaPlantelesTest.php)

## 4. Verificación Post-Edición
- Migración ejecutada con éxito (`2026_11_18_000136 DONE`).
- Compilación de tema y bundle Vite realizada sin errores (`vite v8.3.7`).
- Pruebas unitarias y de integración automatizadas ejecutadas: **43 passed, 0 failures**.
