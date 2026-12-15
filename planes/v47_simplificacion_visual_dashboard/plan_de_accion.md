# Plan de Acción - PLA-047
# Simplificación Visual del Dashboard: Sin Líneas en Header/Sidebar, Menos Texto, KPIs Claros y Planteles de Todo el País

---

## Metadatos del Plan de Acción
- **Identificador**: `PLA-047`
- **Versión**: `v1.0`
- **Fecha**: 2026-10-22
- **Agentes Responsables**: `orquestador` / `disenador-ui-ux` / `frontend-livewire-filament` / `backend-laravel` / `qa-tester`
- **Estado**: Completado
- **Documentación asociada**: [`docs/sistema-diseno-visual.md`](../../docs/sistema-diseno-visual.md)

---

## 1. Contexto

El usuario pidió, tras revisar la pantalla de Planteles EMS:
1. **Quitar las líneas del header y del menú lateral** (bordes y separadores).
2. **Reducir el texto a lo más relevante**: cada pantalla debe ser descriptiva con la menor información y adorno posibles, intuitiva y gráficamente clara.
3. Eliminar datos irrelevantes como el número en «Planteles EMS (13,642)» y el **uso exagerado de encabezados**.
4. KPIs **claros y concretos**.
5. Permitir **planteles de otros estados**, no sólo de Nayarit.

## 2. Objetivo

Simplificar el chrome del dashboard y la pantalla de Planteles EMS, dejando una interfaz más limpia, con menos texto, indicadores reales y cobertura nacional del padrón EMS.

## 3. Metas

1. Header y sidebar sin líneas divisorias.
2. Etiquetas de menú cortas y sin números irrelevantes.
3. Pantalla Planteles EMS sin hero, con título compacto y 3 KPIs reales.
4. Filtro de estado por defecto «Todos los estados» y consulta nacional.
5. Corregir la carga de datos/KPIs del módulo.
6. Mantener modales y funcionalidad existente; suite en verde.

## 4. Alcance

- `layouts/dashboard.blade.php` (header, subtítulo, separadores, ejecución de scripts de módulos).
- `partials/dashboard-sidebar.blade.php` (líneas de categoría, etiquetas).
- `theme-default.css` (bordes del header/sidebar y encabezados de página compactos).
- `dashboard/modulos/seccion_directorio_ems.blade.php` y `PlantelesEmsController` (KPIs, filtros y textos).
- Pruebas y capturas.

## 5. Fuera de alcance

- Rediseño completo de los 20+ módulos restantes (se aplicó la base global y se simplificó Planteles; el resto queda como iteración siguiente).
- KPI de participación por convocatoria (el flujo por convocatoria existe desde PLA-046; el KPI actual sigue la bandera histórica).
- Catálogos con alias y SP legacy.

## 6. Reglas aplicables

Sistema de diseño PLA-041 (tokens, tipografía Intef/Montserrat, sin hex ad-hoc), dominio en español, sin datos personales en pantalla, sin romper endpoints/ids existentes y cobertura nacional del padrón.

## 7. Entregables

1. Chrome del dashboard sin líneas en header, borde del sidebar ni separadores de categoría.
2. Etiquetas de menú reducidas (`Planteles EMS`, `Coordinadores`, `Resultados`, `Reportes`, `Participación`, `Conversión`, `Subsistemas`, `Cronograma`, `Comunicados`, `Directorio EMS`).
3. Pantalla Planteles EMS compacta con 3 KPIs reales y filtros nacionales.
4. Corrección del cargador AJAX de módulos para ejecutar sus scripts.
5. Capturas: `docs/capturas/planteles-ems-2027.png` y `docs/capturas/sidebar-menu-2027.png`.
6. Suite completa en verde.

## 8. Implementación

- **Header/sidebar:** se retiró el borde inferior del topbar, el borde derecho del sidebar, el divisor interno del header (marca vs. título), el subtítulo «Instituto Tecnológico…» y los separadores horizontales de categoría. La jerarquía queda sólo por tipografía y color.
- **Menú:** etiquetas cortas sin números; se conservan iconos Heroicons y tooltips.
- **Encabezados de página:** `.ri-page-header` más compacto (padding, título, kicker y subtítulo reducidos) para bajar el peso visual en los módulos.
- **Planteles EMS:** se eliminó el gran hero con eyebrow, descripción y número; ahora fila compacta «Planteles EMS» + «Padrón nacional de Educación Media Superior» + acciones. Tres KPIs: **Planteles registrados**, **Planteles activos**, **Estados representados**; el endpoint `datos` calcula métricas nacionales y devuelve el catálogo de 32 estados. Filtro de estado por defecto **Todos los estados**; tabla simplificada sin CP/CURP; modales intactos.
- **Bug de carga corregido:** los módulos se inyectan por AJAX con `innerHTML`, que no ejecuta sus `<script>`; por eso los KPIs quedaban en «0/-» y la tabla en «Cargando registros…». El cargador ahora recrea y ejecuta los scripts del módulo, inicializando KPIs, filtros y tabla.
- **Cobertura nacional:** verificado con el padrón de 32 entidades; consulta de Jalisco (489 planteles, 120 municipios) y Aguascalientes en la tabla; ya no hay valores por defecto de Nayarit en el módulo/endpoint.

## 9. Pruebas

- **Suite completa: 271 passed / 0 failed / 0 skipped (2,621 aserciones).**
- KPIs verificados por DOM tras cargar el módulo: `13,645` planteles registrados, `13,645` planteles activos, `32` estados representados.
- Captura autenticada 1708×960 sin líneas en header/sidebar y con tabla nacional cargada.
- `retoiguana:publicar-tema --check` sincronizado, `view:cache` OK y `npm run build` OK.

## 10. Riesgos

| Riesgo | Mitigación |
|---|---|
| La re-ejecución de scripts de módulos podría duplicar declaraciones globales en recargas repetidas | Cada script se recrea por separado y se captura el error para no romper la navegación; probar los módulos al agregar nuevos. |
| KPIs de participación aún globales (no por convocatoria) | Documentado; siguiente iteración usa el pivote de PLA-046. |
| Otros módulos conservan encabezados largos | Se redujo la base global; la limpieza fina se hará módulo por módulo. |
| Números hardcodeados en pantallas administrativas (p. ej. 13,642 en departamentos ITNN) | Revisión pendiente en la siguiente pasada de simplificación. |

## 11. Siguiente paso

1. Aplicar el mismo criterio (título mínimo, pocos KPIs, sin adornos) a los módulos restantes.
2. Cambiar el KPI de participación a **por convocatoria** con el pivote de PLA-046.
3. Eliminar números hardcodeados de las pantallas administrativas y revisar textos largos restantes.
