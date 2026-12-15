# Plan de Acción - PLA-058
# Reparación de `componente_cp_asentamiento` y Filtro de Escuelas Inscritas en Preregistro

---

## Metadatos del Plan de Acción
- **Identificador**: `PLA-058`
- **Versión**: `v1.0`
- **Fecha**: 2026-10-23
- **Agentes Responsables**: `orquestador` / `frontend-livewire-filament` / `backend-laravel` / `qa-tester`
- **Estado**: Completado
- **Plan base**: [`PLA-057`](../v57_componente_cp_completo/plan_de_accion.md)

---

## 1. Contexto

El `componente_cp_asentamiento` del modal Editar Plantel estaba visualmente roto (input diminuto, labels desalineados, resumen sin comportamiento) y no replicaba el buscador funcional del preregistro. Además, en el preregistro se debía garantizar que la escuela de procedencia sólo se pueda elegir si está inscrita en la convocatoria activa.

## 2. Objetivo

Reparar la UI/UX del componente para que funcione como el buscador del preregistro y restringir las sugerencias de escuela a los planteles inscritos en la convocatoria activa.

## 3. Metas

1. UI con tabs **C.P./Colonia** y **Estado y Municipio**.
2. Resumen actual hidratado con botón **Cambiar**.
3. Búsqueda por CP/colonia/municipio/estado con lista alfabética y badge de CP.
4. Selección que hidrata id/CP y resumen.
5. Preregistro limitado a planteles inscritos en el pivote activo.
6. Pruebas y verificación visual.

## 4. Alcance

Modal Editar Plantel (vista/JS/tests) y búsqueda de planteles del preregistro (`CatalogoPostalService`).

## 5. Fuera de alcance

Endpoint postal (ya soportaba criterios), migraciones, modelo, CSS global y otros módulos.

## 6. Reglas aplicables

Búsqueda sobre `vista_consulta_codigo_postal`; selección con id/CP coherentes; solo planteles PROP/CONF de la convocatoria activa en preregistro; accesibilidad (labels, aria, Enter/Escape); sin scroll horizontal.

## 7. Entregables

- Componente rediseñado en el modal.
- Filtro de escuelas inscritas en sugerencias del preregistro.
- [Captura del componente](docs/capturas/planteles-componente-cp-2027.png).
- Pruebas y bitácora.

## 8. Implementación

- **UI del componente:** encabezado “Localización de domicilio”; tabs `C.P./Colonia` y `Estado y Municipio`; modo resumen con check, ID, `descripcion_ubicacion` y botón **Cambiar**; modo CP con input grande, Buscar, debounce y búsqueda al focus/click/Enter; lista alfabética A-Z con descripción y badge CP; modo Estado/Municipio con selects en cascada y lista de asentamientos.
- **Selección:** al elegir un resultado se actualizan hidden `id_asentamiento`/`codigo_postal`, se hidrata el resumen y se vuelve al modo resumen; Escape/click fuera cierran.
- **Preregistro:** `CatalogoPostalService::buscarPlantelesParticipantesPorTermino` ahora exige que el plantel exista en `convocatoria_planteles_participantes` de la convocatoria activa con estado PROP/CONF, además de activo y participa_evento.
- **Compatibilidad:** se conservan IDs `componente_cp_asentamiento*`, `inicializarComponenteCpAsentamiento()` y alias de funciones; el modal sigue ancho y director/logotipo no cambian.

## 9. Pruebas

- Planteles: **25 passed / 490 assertions**, incluyendo tabs, resumen/ID, input ancho, botones, lista de resultados, selects, hidden id y handlers de click/focus/hidratación.
- Preregistro/registro: pruebas de autocompletado y registro con plantel inscrito en la convocatoria activa en verde.
- **Suite completa: 303 passed / 0 failed / 0 skipped (3,407 aserciones).**
- Verificación visual: captura `docs/capturas/planteles-componente-cp-2027.png` con tabs, input grande y lista con CP.

## 10. Riesgos

| Riesgo | Mitigación |
|---|---|
| Lista de resultados extensa | Contenedor con scroll interno y máximo de resultados de la API. |
| Modo Estado/Municipio usa catálogo de planteles para municipios | Los asentamientos se consultan en el catálogo postal; se puede añadir endpoint dedicado si se requiere. |
| Planteles sin inscripción activa en preregistro | Ya no aparecen en sugerencias. |
| Pruebas heredadas sin transacciones | Revisar en una pasada de QA. |

## 11. Siguiente paso

1. Validar el componente en navegador con un plantel real.
2. Revisar el modo Estado/Municipio para catálogos postales dedicados.
3. Confirmar con el Comité que “escuela a la que pertenece” se garantiza por inscripción activa.
