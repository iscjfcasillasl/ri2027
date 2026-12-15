# Plan de Acción - Versión v69: Regla de Diseño Institucional para Data-Grids con Paginación Obligatoria y Selector de Filas por Página

## 1. Contexto
En la interacción con los diferentes módulos operativos de la plataforma Reto Iguana (Directorio de Planteles EMS, Coordinadores de Plantel, Padrón de Alumnos Sustentantes, Banco de Reactivos), se requiere estandarizar la experiencia de usuario en las tablas interactivas (data-grids). Hasta este momento, algunas tablas no contaban con paginación o carecían de la capacidad para que el usuario definiera cuántas filas visualizar por página a su propio criterio, lo que degradaba el rendimiento en conjuntos de datos grandes y restaba ergonomía visual.

El usuario estableció una nueva regla mandataria de diseño de interfaces:
> *"adicionalmente creamos esta regla de diseño en el uso de los data-grid, se debe de emplear la paginacion (y poder seleccionar de cuantas filas se puedan mostrar por pagina a criterio del usuario)."*

## 2. Objetivo
Formalizar, documentar e implementar la **Regla de Diseño Institucional para Data-Grids** en toda la plataforma:
1. Toda tabla o data-grid interactivo con volumen de datos variable **debe** contar con pie de paginación estandarizado.
2. Debe incorporar obligatoriamente un **selector de filas por página** (`10`, `25`, `50`, `100`) configurable por el usuario en tiempo real.
3. Debe presentar el resumen métrico institucional: *"Mostrando X a Y de Z registros"*, con botones de navegación anterior, numeración de páginas y siguiente con estados accesibles y responsivos.
4. Incorporar los estilos canónicos en `theme-default.css` y aplicarlos en los módulos clave del dashboard.

## 3. Metas
- [x] Documentar formalmente la **Regla de Data-Grids y Paginación Ergonómica** en `docs/sistema-diseno-visual.md`.
- [x] Definir tokens y clases canónicas en `api/resources/css/themes/theme-default.css` (`.ri-datagrid`, `.ri-datagrid-footer`, `.ri-datagrid-per-page`, `.ri-datagrid-info`, `.ri-datagrid-pagination`, `.ri-pagination-btn`).
- [x] Publicar y sincronizar el bundle CSS mediante `php artisan retoiguana:publicar-tema`.
- [x] Implementar el selector de filas por página (`per_page`) y paginación en `seccion_coordinadores.blade.php`.
- [x] Implementar el selector de filas por página (`per_page`: 10, 25, 50, 100) en `seccion_directorio_ems.blade.php` conectado al backend `PlantelesEmsController::listar()`.
- [x] Implementar paginación y selector de filas por página en `seccion_alumnos.blade.php`.
- [x] Diseñar y ejecutar pruebas automatizadas en `tests/Feature/ReglaDataGridPaginacionFilasTest.php` validando la regla y su funcionamiento.
- [x] Mantener 100% verde la suite de pruebas y el guard `AccesoDatosSpOnlyTest`.

## 4. Alcance
- `docs/sistema-diseno-visual.md`
- `api/resources/css/themes/theme-default.css`
- `api/public/css/theme-default.css`
- `api/resources/views/dashboard/modulos/seccion_coordinadores.blade.php`
- `api/resources/views/dashboard/modulos/seccion_directorio_ems.blade.php`
- `api/resources/views/dashboard/modulos/seccion_alumnos.blade.php`
- `api/tests/Feature/ReglaDataGridPaginacionFilasTest.php`
- `planes/bitacora.md`

## 5. Fuera de alcance
- Reemplazo de librerías externas o adopción de componentes de terceros incompatibles con la arquitectura Vanilla CSS / Tailwind institucional.
- Módulos de InnovaTec (prohibido por Regla 10).

## 6. Reglas aplicables
- **Regla 4 (Dominio en Español)**: Variables, etiquetas y componentes nombrados en español institucional.
- **Norma Visual (PLA-041)**: Cero estilos hexadecimales sueltos en línea; uso de variables `--ri-*` y clases del tema.
- **Accesibilidad (WCAG 2.1 AA)**: Botones de paginación con tamaño mínimo de interacción, contraste superior a 4.5:1, atributos aria y estados `:disabled` no interactivos.
- **Regla 11 (Auto-invocación de Harness Loop)**: Cero regresiones en el baseline de acceso a datos y en las suites existentes.

## 7. Entregables
1. Sección normativa agregada en `docs/sistema-diseno-visual.md`.
2. Clases canónicas de Data-Grid y paginación en `theme-default.css` y bundle publicado.
3. Selector interactivo de filas por página (`10`, `25`, `50`, `100`) y paginación reactiva en `seccion_coordinadores.blade.php`.
4. Selector interactivo de filas por página (`10`, `25`, `50`, `100`) integrado en `seccion_directorio_ems.blade.php`.
5. Paginación y selector de filas por página en `seccion_alumnos.blade.php`.
6. Suite de pruebas `ReglaDataGridPaginacionFilasTest.php` con 100% de éxito.
7. Registro histórico en `planes/bitacora.md`.

## 8. Implementación
1. **Documentación Normativa**:
   - Adicionar la sección "12. Regla de Diseño para Data-Grids y Tablas Interactivas" en `docs/sistema-diseno-visual.md` estableciendo la obligatoriedad de paginación y selector de filas por página (`10`, `25`, `50`, `100`).
2. **Clases CSS Canónicas**:
   - En `theme-default.css`:
     - `.ri-datagrid-footer`: contenedor flex responsivo con borde superior, fondo surface-muted y espaciado ergonómico.
     - `.ri-datagrid-per-page`: selector compacto `ri-select` con etiqueta institucional `"Filas por página:"`.
     - `.ri-datagrid-info`: texto legible con números en tipografía monoespaciada de alto contraste.
     - `.ri-datagrid-pagination`: grupo de botones accesibles (`.ri-pagination-btn`).
   - Compilar con `php artisan retoiguana:publicar-tema`.
3. **Módulo de Coordinadores**:
   - Agregar variables `paginaActualCoordinadores = 1` y `filasPorPaginaCoordinadores = 10`.
   - Añadir el footer `.ri-datagrid-footer` a la tabla de coordinadores.
   - Implementar renderizado paginado respetando el filtro de búsqueda local.
4. **Módulo de Directorio EMS**:
   - En `seccion_directorio_ems.blade.php`, añadir al pie `#infoPaginacionEms` el selector `<select id="perPageEms" onchange="cambiarFilasPorPaginaEms(this.value)">` con opciones 10, 25, 50, 100.
   - Sincronizar con `consultarPlantelesEms(page, perPage)`.
5. **Módulo de Alumnos**:
   - Incorporar paginación cliente/servidor y selector de filas por página a la tabla de participantes.
6. **Pruebas y Verificación**:
   - Escribir `ReglaDataGridPaginacionFilasTest.php` y correr suite PHPUnit.

## 9. Pruebas
- Validación de que `docs/sistema-diseno-visual.md` documente la regla.
- Validación de que `theme-default.css` exponga las clases canónicas de data-grid.
- Validación de que las vistas contengan el selector de filas por página (`10`, `25`, `50`, `100`).
- Validación de que el endpoint `PlantelesEmsController::listar` respete el parámetro `per_page`.
- Ejecución de la suite de pruebas sin caídas.

## 10. Riesgos
- Selector de filas en pantallas móviles muy angostas: mitigado mediante `flex-col sm:flex-row` y reordenamiento flexible.

## 11. Siguiente paso
Implementar la documentación, componentes visuales, lógica en las vistas y ejecutar los tests automatizados.
