# Plan de Acción - PLA-048
# Submenú en Sidebar Colapsado y KPIs de Planteles por Convocatoria/Fase

---

## Metadatos del Plan de Acción
- **Identificador**: `PLA-048`
- **Versión**: `v1.0`
- **Fecha**: 2026-10-22
- **Agentes Responsables**: `orquestador` / `disenador-ui-ux` / `frontend-livewire-filament` / `backend-laravel` / `qa-tester`
- **Estado**: Completado
- **Plan base**: [`PLA-047`](../v47_simplificacion_visual_dashboard/plan_de_accion.md)

---

## 1. Contexto

El usuario reportó que, con el sidebar en modo colapsado, el menú contextual/desplegado quedaba inoperante: aparecía un panel flotante con etiquetas truncadas al pasar el cursor y no permitía elegir las opciones. Además pidió que los KPIs de Planteles EMS sean los del evento: **total de planteles inscritos**, **participantes activos**, **subsistemas participantes**, e indicar si corresponde a **Fase 1 o Fase 2**.

## 2. Objetivo

Hacer operable el submenú en modo colapsado (desplegarlo debajo del icono padre, en el mismo formato compacto) y reemplazar los KPIs de padrón por KPIs de participación de la convocatoria activa con badge de fase.

## 3. Metas

1. Submenú colapsado inline debajo del padre, sólo iconos, con tooltip nativo y sin panel flotante dependiente del hover.
2. Indicador visual de la fase activa (Fase 1 / Fase 2) en Planteles EMS.
3. KPIs: Planteles inscritos, Participantes activos, Subsistemas participantes.
4. Mantener compatibilidad con el padrón mientras no existan inscripciones en el pivote.
5. Pruebas y capturas.

## 4. Alcance

- `layouts/dashboard.blade.php` (CSS/JS del modo colapsado, ejecución de scripts de módulos ya existente).
- `partials/dashboard-sidebar.blade.php` (clase de etiqueta de submenú).
- `dashboard/modulos/seccion_directorio_ems.blade.php` (KPIs y badge de fase).
- `app/Http/Controllers/PlantelesEmsController.php` (métricas/fase/convocatoria).
- `tests/Feature/PlantelesEmsYValidacionesSeguridadTest.php`.

## 5. Fuera de alcance

Rediseño de otros módulos, cambio de la fase por fechas de calendario, panel dedicado de coordinador y limpieza de datos duplicados de convocatorias (`CONV2027`/`CRI2027`).

## 6. Reglas aplicables

Diseño PLA-041, sin hex ad-hoc, accesibilidad y navegación por teclado, sin exponer datos personales, participación por convocatoria (PLA-046) y sin borrar históricos.

## 7. Entregables

1. Sidebar colapsado con submenú inline funcional.
2. KPIs del evento con badge de fase.
3. Endpoint `datos` con métricas `planteles_inscritos`, `participantes_activos`, `subsistemas_participantes`, `fuente` y bloque `fase`.
4. Pruebas actualizadas y capturas:
   - `docs/capturas/planteles-ems-2027.png`
   - `docs/capturas/sidebar-colapsado-2027.png`

## 8. Implementación

### Sidebar colapsado
- Se eliminó la regla que ocultaba siempre `.submenu-accordion` y el panel flotante `position: fixed` dependiente de `:hover`.
- En modo colapsado, el submenú abierto se muestra **debajo del icono padre** como columna centrada de iconos (`flex-direction: column`), sin etiquetas (`submenu-label` oculto), con tooltip nativo (`title`) y sin borde lateral.
- Al abrir un submenú se agrega `submenu-open` al grupo para ocultar el tooltip del padre; al cerrarlo se retira.
- `toggleAccordion()` y `abrirAcordeonPadre()` mantienen el estado `aria-expanded` y la clase del grupo.

### KPIs de Planteles EMS
- Convocatoria activa canónica: `CONV2027` (orden por año y código); fase activa desde `fases_convocatoria` (prioriza `activa=1`).
- Etiqueta de fase: `Fase 1 · Eliminatoria Local`, `Fase 2 · Intermedia` o `Fase 2 · Gran Final` según el código de fase.
- KPIs:
  - **Planteles inscritos**: filas del pivote `convocatoria_planteles_participantes` (PROP/CONF).
  - **Participantes activos**: filas del pivote en estado `CONF`.
  - **Subsistemas participantes**: subsistemas distintos de los planteles inscritos.
- **Transición**: si el pivote aún no tiene inscripciones, se usa la bandera histórica `participa_evento` (13,645 planteles) y se devuelve `metricas.fuente = 'padron'`; cuando existan inscripciones, `fuente = 'pivote'`.
- El badge de fase se pinta con `datos.fase.etiqueta` y muestra el nombre completo en el `title`.

## 9. Pruebas

- Endpoint: estructura de `metricas` (incluye las nuevas claves), `fase` con número 1/2 y etiqueta, y `fuente`.
- Módulo: contiene los nuevos labels/IDs de KPI y `faseActivaEms`.
- Sidebar: el shell incluye `submenu-label`/`submenu-open` y ya no contiene el antiguo panel flotante.
- **Suite completa: 271 passed / 0 failed / 0 skipped (2,621+ aserciones).**
- Verificación visual 1708×960: sidebar colapsado a 70 px con submenú inline y KPIs/fase cargados.

## 10. Riesgos

| Riesgo | Mitigación |
|---|---|
| Duplicidad de convocatorias activas (`CONV2027`/`CRI2027`) | Se usa orden determinista (año desc, código asc) y se documenta; limpieza posterior. |
| KPIs en modo padrón hasta que existan inscripciones | `fuente` identifica el origen; al inscribir planteles cambia a pivote automáticamente. |
| Submenú inline en pantallas muy bajas | El contenedor del sidebar ya tiene scroll; el submenú se apila dentro del mismo flujo. |
| Fase definida por `activa=1` y no por fecha | Se muestra la fase activa configurada; si se requiere fase por calendario se ajustará en la siguiente iteración. |

## 11. Siguiente paso

1. Inscribir los planteles reales de la convocatoria 2027 para que los KPIs cambien de `padron` a `pivote`.
2. Validar la navegación del submenú colapsado con teclado y en móvil.
3. Limpiar la convocatoria duplicada `CRI2027`/`CONV2027` y decidir una sola fuente de fase.
