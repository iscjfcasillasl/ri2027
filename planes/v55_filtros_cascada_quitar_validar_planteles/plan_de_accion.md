# Plan de Acción - PLA-055
# Filtros en Cascada, Alta por Fila, Quitar y Validar Planteles Participantes

---

## Metadatos del Plan de Acción
- **Identificador**: `PLA-055`
- **Versión**: `v1.0`
- **Fecha**: 2026-10-23
- **Agentes Responsables**: `orquestador` / `frontend-livewire-filament` / `backend-laravel` / `qa-tester`
- **Estado**: Completado
- **Planes base**: [`PLA-053`](../v53_planteles_inscritos_diseno_compacto/plan_de_accion.md) / [`PLA-054`](../v54_proteccion_rutas_dashboard/plan_de_accion.md)

---

## 1. Contexto

Se pidió:
- Mostrar en la columna **Ubicación** de los planteles participantes la localidad, el municipio y el estado.
- Rehacer los filtros del modal **Agregar plantel** en una sola fila: Estado, Municipio, Localidad y Subsistema; grid vacío por defecto; Estado habilita Municipio/Subsistema, Municipio habilita Localidad.
- Modal suficientemente ancho, sin scroll horizontal.
- Botón **Agregar** por cada fila del resultado; al agregar, el plantel desaparece de disponibles.
- El botón final del modal pasa a **Terminar** (sólo cierra).
- En la tabla de participantes, acciones **Quitar** y **Validar** por fila. Al quitar, si hay alumnos inscritos no se borra el registro: pasa a “no participa” (BAJA); si no hay alumnos se elimina el pivote. Al re-agregar vuelve a participar.

## 2. Objetivo

Hacer operativa la administración de planteles participantes desde una sola pantalla, con filtros geográficos claros y control de baja/validación sin perder historial cuando existen alumnos.

## 3. Metas

1. Ubicación completa en el grid.
2. Filtros en una fila con cascada y grid vacío inicial.
3. Modal ancho sin scroll horizontal.
4. Alta por fila y cierre con **Terminar**.
5. Quitar/Validar por fila con regla de alumnos inscritos.
6. Pruebas y documentación.

## 4. Alcance

`PlantelesEmsController`, `seccion_directorio_ems`, rutas y pruebas de Planteles.

## 5. Fuera de alcance

Cambios a migraciones, CSS global, autenticación, sidebar y otros módulos.

## 6. Reglas aplicables

Sólo se listan participantes PROP/CONF; histórico de participación; BAJA cuando hay alumnos; validación por servicio; datos normalizados por asentamiento; permisos de edición.

## 7. Entregables

- Endpoints de disponibles con cascada vacía sin estado, quitar-participante y validar-participante.
- UI con ubicación completa, filtros en una fila, alta por fila y acciones Quitar/Validar.
- Pruebas filtradas y suite completa.
- Bitácora y este plan.

## 8. Implementación

- **Ubicación:** cada fila muestra localidad, municipio y estado.
- **Disponibles:** sin estado devuelve `data=[]`; con estado calcula municipios; con municipio calcula localidades; aplica estado/municipio/localidad/subsistema. El modal abre vacío con «Seleccione un estado».
- **Cascada UI:** Estado siempre activo; Municipio y Subsistema se habilitan al elegir Estado; Localidad se habilita al elegir Municipio. Una sola fila de filtros y modal `width:min(1280px,96vw)` sin scroll horizontal.
- **Alta por fila:** cada resultado tiene **Agregar**; al confirmar se inscribe con `mantener_director=true`, se elimina la fila de disponibles y se refrescan KPIs/listado. El footer tiene **Cerrar** y **Terminar** (sólo cierra).
- **Quitar:** valida alumnos en `inscripciones` (estado distinto de IC). Si hay alumnos, el pivote pasa a BAJA (`modo='baja'`) y se conserva; si no hay, se elimina el pivote (`modo='eliminado'`). En ambos casos sale del listado.
- **Validar:** por fila, llama a `InscripcionPlantelConvocatoriaService::validar` con la CURP del usuario autenticado y deja la participación en CONF.
- **Reingreso:** al volver a agregar un plantel dado de baja, el servicio lo devuelve a PROP y reaparece como participante.

## 9. Pruebas

- Planteles: **17 passed / 318 assertions** (grid vacío sin estado, cascada, alta por fila, quitar BAJA vs eliminado, reingreso y validar CONF).
- **Suite completa: 295 passed / 0 failed / 0 skipped (3,207 aserciones).**
- Verificación de sintaxis PHP, `node --check` del JS y `view:cache`.

## 10. Riesgos

| Riesgo | Mitigación |
|---|---|
| Quitar sin alumnos elimina el pivote | Es el comportamiento solicitado; si se exige conservar todo, cambiar a BAJA siempre. |
| Conteo de alumnos | Se excluyen inscripciones canceladas (IC); ajustable si el Comité lo requiere. |
| Roles sin permiso | Quitar/Validar responden 403 y el listado exige sesión autenticada. |
| Scroll horizontal | Modal con ancho máximo y tabla compacta; validado en pruebas. |

## 11. Siguiente paso

1. Validar visualmente el modal y las acciones en navegador.
2. Confirmar con el Comité si las inscripciones canceladas deben bloquear la eliminación.
3. Probar el alta por fila con un plantel sin director.
