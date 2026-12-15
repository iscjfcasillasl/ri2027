# Plan de Acción PLA-079: Resolución de Contraste Visual, Prevención de FOUC/CSS Roto, Erradicación de Datos Quemados y Reparación de Enlaces

## 1. Contexto
En la revisión integral de la plataforma pública Reto Iguana ITNN, el usuario reportó que no se aprecia el texto de color claro sobre fondo claro en la barra de navegación del carrusel y secciones adyacentes, y que al cargar la página por primera vez se rompe el CSS. Asimismo, solicitó auditar y erradicar enlaces rotos y datos quemados en código duro, garantizando que todo elemento dinámico (fechas, logos, imágenes y validaciones de periodos) provenga estrictamente de la base de datos de la convocatoria activa.

La inspección técnica reveló cuatro factores causales fundamentales:
1. **Falta de compilación de assets Tailwind v4 en producción**: Los cambios recientes que introdujeron clases utilitarias (`bg-[#0a1424]`, degradados y dimensiones) no estaban presentes en el bundle `public/build/assets/app-*.css`, lo que provocaba que los contenedores heredaran el fondo claro por defecto de `body` (`#f4f6f9`), mientras los textos asumían clases claras (`text-white`, `text-slate-300`, `text-[#ffcd65]`), volviéndose prácticamente invisibles.
2. **FOUC y desbordamiento de slides antes de la carga de Alpine.js**: Los 6 slides del carrusel en `inicio.blade.php` contaban con `x-show` pero carecían de la directiva `x-cloak`. Al ingresar por primera vez, el navegador renderizaba simultáneamente los 6 divs (más de 3,000 px de altura acumulada) hasta que Alpine terminaba de inicializarse, produciendo un colapso visual severo.
3. **Enlaces rotos a documentos normativos**: El enlace a `Convocatoria Oficial_ Reto Iguana 2027.docx` apuntaba a `public/docs/` donde el archivo no existía (estaba únicamente en la raíz `docs/`), generando un error HTTP 404 al intentar descargar las bases oficiales.
4. **Datos quemados en vistas públicas y regresiones de acceso a datos**: Las fechas de fases, periodos escolares, catálogo de disciplinas y estímulos se encontraban codificados en texto estático en lugar de iterar sobre las relaciones de la convocatoria activa (`$convocatoria->fases`, `vw_cat_ejes_conocimiento`, `$convocatoria->cronograma`, `$convocatoria->estimulos`), y se detectaron 6 accesos directos a tablas en `AccesoDatosSpOnlyTest` que requieren migración a vistas `vw_*`.

## 2. Objetivo
Eliminar de forma definitiva los problemas de contraste y legibilidad visual, blindar la carga inicial contra parpadeos y desconfiguraciones CSS (FOUC), reparar los enlaces rotos de descarga y garantizar que el 100% de la información dinámica (fechas, fases, cronograma, ejes STEM, estímulos, logos institucionales y validación de periodos) se obtenga de la base de datos relacional conforme a las directrices de `AGENTS.md` y `harness-loop`.

## 3. Metas
1. Blindar los controles del carrusel y la sección de planteles validados con estilos de alto contraste WCAG 2.1 AA y estilos inline prioritarios (`background-color: #0a1424 !important;`, degradado dorado con texto `#0d1b33` font-weight 900 para el botón activo, y textos `#cbd5e1` para botones inactivos).
2. Incorporar `x-cloak` en todos los slides de `inicio.blade.php` y fijar el fondo oscuro inmutable en el contenedor principal de 500 px para erradicar cualquier salto o deformación en la primera carga.
3. Garantizar la presencia física de todos los documentos y recursos en `api/public/docs/` y recompilar los assets con `npm run build` y `php artisan retoiguana:publicar-tema`.
4. Dinamizar completamente las vistas `inicio.blade.php`, `categorias.blade.php`, `cronograma.blade.php`, `premiacion.blade.php` y `contacto.blade.php` a partir de las entidades relacionales (`convocatorias`, `fases_convocatoria`, `convocatoria_cronograma`, `convocatoria_estimulos`, `vw_cat_ejes_conocimiento`, `perfil_institucional_itnn`).
5. Subsanar los accesos directos observados por `AccesoDatosSpOnlyTest` en `Inicio.php`, `RegistroAspirante.php`, `PlantelesEmsController.php`, `RbacApiController.php` y `VisitasPortalService.php`, restableciendo el baseline estricto en cero (0) deudas.
6. Validar mediante pruebas automatizadas y verificación visual en navegador con `browser_subagent`.

## 4. Alcance
- Vistas Livewire del portal institucional: `inicio.blade.php`, `convocatorias.blade.php`, `categorias.blade.php`, `cronograma.blade.php`, `premiacion.blade.php`, `planteles.blade.php`, `contacto.blade.php`.
- Controladores y servicios: `Inicio.php`, `RegistroAspirante.php`, `PlantelesEmsController.php`, `RbacApiController.php`, `VisitasPortalService.php`.
- Layout principal `components/layouts/app.blade.php` y parciales `header-logos.blade.php`, `footer-institucional.blade.php`, `estilos-paleta-convocatoria.blade.php`.
- Directorio de assets públicos `api/public/docs/` y bundle Vite `api/public/build/`.

## 5. Fuera de alcance
- Módulos de InnovaTec (estrictamente prohibidos por `AGENTS.md`).
- Modificaciones estructurales DDL al motor relacional 5NF que no formen parte de la sincronización de vistas.
- Alteración de claves primarias naturales ni adición de ENUMs.

## 6. Reglas aplicables
- `AGENTS.md` y `.agents/rules/reglas-retoiguana.md`: Cero claves autoincrementales, cero ENUMs, dominio en español, cero plain passwords, identidad central CURP.
- `docs/sistema-diseno-visual.md`: Fuente única de verdad visual (`tokens.css` + `theme-default.css`), paleta oficial (azul marino `#0d1b33`/`#1b396a`, dorado `#bc955c`/`#ffcd65`/`#f59e0b`, vino `#611232`).
- Contraste estricto WCAG AA: Prohibición absoluta de textos claros sobre fondos claros o textos oscuros sobre fondos oscuros.
- `harness-loop`: Activación obligatoria ante fallas de tests y restauración del baseline de acceso a datos a cero deudas.

## 7. Entregables
1. `api/resources/views/livewire/paginas/inicio.blade.php` corregido con `x-cloak`, alto contraste inline garantizado y renderizado dinámico de fases, ejes, cronograma y estímulos desde base de datos.
2. `api/resources/views/livewire/paginas/categorias.blade.php`, `cronograma.blade.php`, `premiacion.blade.php` y `contacto.blade.php` dinamizados desde BD.
3. Documentos `Convocatoria Oficial_ Reto Iguana 2027.docx` y `Convocatoria_.png` publicados en `api/public/docs/`.
4. Corrección de los 6 accesos directos en `Inicio.php`, `RegistroAspirante.php`, `PlantelesEmsController.php`, `RbacApiController.php` y `VisitasPortalService.php` usando vistas `vw_*`.
5. Bundle de producción Vite compilado y tema publicado (`npm run build`, `php artisan retoiguana:publicar-tema`).
6. Suite de pruebas PHPUnit y verificación visual automatizada en verde.

## 8. Implementación
- **Fase 1: Corrección de Contraste y Prevención de FOUC**:
  - Incorporar `x-cloak` en cada div de slide (`slideActual === 0..5`).
  - Fijar estilos inline de fondo oscuro, tipografía y bordes en el contenedor del carrusel, controles y tarjeta de planteles validados.
  - Asegurar estilo `:style` dinámico en pastillas del carrusel (activo: degradado dorado `#bc955c` a `#ffcd65` con texto `#0d1b33` negrita 900; inactivo: fondo `rgba(255,255,255,0.1)` con texto `#cbd5e1`).
- **Fase 2: Erradicación de Enlaces Rotos y Publicación de Documentos**:
  - Validar y asegurar la presencia de archivos descargables en `api/public/docs/`.
  - Normalizar rutas de logotipos hacia `institucional_recursos_graficos` y assets institucionales locales con fallback.
- **Fase 3: Dinamización Integral desde Base de Datos**:
  - Conectar los bloques de `inicio.blade.php`:
    - Requisitos y periodo desde `$convocatoria->periodo`.
    - Fechas de Fase 1 y Fase 2 desde `$convocatoria->fases`.
    - 6 Ejes STEM mediante `@foreach($ejes as $eje)` desde `vw_cat_ejes_conocimiento`.
    - Hitos del cronograma desde `$convocatoria->cronograma`.
    - Estímulos y beneficios desde `$convocatoria->estimulos`.
  - Dinamizar `categorias.blade.php` con `$convocatoria->tracks` y ejes.
  - Dinamizar `cronograma.blade.php` iterando sobre `$convocatoria->cronograma`.
  - Dinamizar `premiacion.blade.php` iterando sobre `$convocatoria->estimulos`.
  - Conectar `contacto.blade.php` con `$perfil` institucional.
- **Fase 4: Cumplimiento Arquitectónico Sp-Only (Harness Loop)**:
  - Migrar `cat_ejes_conocimiento` a `vw_cat_ejes_conocimiento` en `Inicio.php`.
  - Migrar `convocatorias` a `vw_convocatorias` o modelo `Convocatoria` en `RegistroAspirante.php`.
  - Ajustar consultas directas en `PlantelesEmsController.php`, `RbacApiController.php` y `VisitasPortalService.php` para consumir vistas `vw_*`.
- **Fase 5: Compilación y Verificación Visual**:
  - Ejecutar `npm run build` y `php artisan retoiguana:publicar-tema`.
  - Verificar en navegador con `browser_subagent` capturando screenshots de validación.

## 9. Pruebas
- `php artisan test --filter AccesoDatosSpOnlyTest`: Baseline de deuda en cero (0).
- `php artisan test --filter CategoriasPublicasTest`: Categorías y títulos institucionales.
- `php artisan test --filter Planteles`: Listado y filtros de planteles EMS.
- Inspección visual en navegador de todos los slides del carrusel y barra de navegación sin textos blancos sobre blanco ni desconfiguración FOUC.

## 10. Riesgos
- **Riesgo**: Que al dinamizar los slides el contenido supere los 500 px fijados en PLA-078.
  - **Mitigación**: Uso de clases compactas (`line-clamp-2`, tamaños de fuente 10-11 px, paddings calculados) garantizando que la altura permanezca exactamente en 500 px.
- **Riesgo**: Que la base de datos no contenga hitos o fases para una convocatoria futura.
  - **Mitigación**: Fallback elegante mediante operadores de fusión null (`??`) preservando los textos institucionales canónicos de respaldo.

## 11. Siguiente paso
Ejecutar la implementación de las Fases 1 a 5, compilar los assets, certificar las pruebas y presentar el informe técnico exhaustivo al usuario.
