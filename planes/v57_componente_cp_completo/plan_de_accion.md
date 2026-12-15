# Plan de Acción - PLA-057
# Componente `componente_cp_asentamiento` Completo e Hidratación de Ubicación

---

## Metadatos del Plan de Acción
- **Identificador**: `PLA-057`
- **Versión**: `v1.0`
- **Fecha**: 2026-10-23
- **Agentes Responsables**: `orquestador` / `frontend-livewire-filament` / `backend-laravel` / `qa-tester`
- **Estado**: Completado
- **Plan base**: [`PLA-056`](../v56_editar_plantel_componente_cp/plan_de_accion.md)

---

## 1. Contexto

Se aclaró que `componente_cp_asentamiento` debe buscar en `vista_consulta_codigo_postal` por **código postal, estado, municipio o localidad**, devolver `id_asentamiento` + `codigo_postal` para guardarlos/actualizarlos en `planteles_medio_superior`, hidratar la ubicación completa (asentamiento, tipo, localidad/ciudad, municipio, estado, CP concatenado) y activar la búsqueda al hacer clic o seleccionar el input (**Cambiar**).

## 2. Objetivo

Convertir el bloque de ubicación del modal Editar Plantel en un buscador completo y reutilizable sobre la vista postal, con hidratación de todos los componentes de la dirección y persistencia de id/CP.

## 3. Metas

1. API con criterios CP/estado/municipio/localidad/término.
2. Respuesta con id/CP y descripción concatenada.
3. Hidratación del plantel al abrir el modal.
4. Búsqueda al focus/click/Enter y botón **Cambiar**.
5. Selección de resultado que actualiza hidden id/CP y resumen.
6. Pruebas y documentación.

## 4. Alcance

`PlantelesEmsController`, `seccion_directorio_ems`, rutas y pruebas de CP/Planteles.

## 5. Fuera de alcance

Migraciones, modelo, CSS global, autenticación, director/logotipo y otros módulos.

## 6. Reglas aplicables

Búsqueda sobre `vista_consulta_codigo_postal`; CP exacto de 5 dígitos; estado/municipio exactos; localidad en asentamiento/ciudad; término libre; máximo 30 resultados; guardado de id/CP con coherencia.

## 7. Entregables

- Endpoint `GET /dashboard/codigo-postal/consultar` con criterios y descripción completa.
- `obtener()` con `tipo_asentamiento`, ciudad/localidad y `descripcion_ubicacion`.
- Buscador UI con dropdown, activación al foco/click/Enter y selección que hidrata.
- Pruebas y documentación.

## 8. Implementación

- **API:** consulta directa a `vista_consulta_codigo_postal`; `codigo_postal` exacto (inválido → 422), `estado`/`municipio` exactos, `localidad` LIKE en asentamiento/ciudad, `termino` LIKE en CP/asentamiento/ciudad/municipio/estado; `limite` 1–30; sin criterios devuelve los primeros 30. Cada resultado incluye `id_asentamiento`, `codigo_postal`, `asentamiento`, `tipo_asentamiento`, `localidad`, `ciudad`, `municipio`, `estado` y `descripcion_completa` “ASENTAMIENTO (TIPO) · CIUDAD · MUNICIPIO · ESTADO · CP XXXXX”. Se conserva `asentamientos` por compatibilidad.
- **Hidratación:** `obtener($clave)` devuelve tipo/ciudad/estado/CP/id y `descripcion_ubicacion`; el modal muestra el resumen al abrir.
- **UI:** input único “CP, estado, municipio o localidad” + **Cambiar**; búsqueda al focus/click/Enter con debounce; dropdown con descripción completa; al seleccionar se hidrata el resumen y los hidden `id_asentamiento`/`codigo_postal`; Escape/click fuera cierran; IDs y `inicializarComponenteCpAsentamiento()` se mantienen.
- **Persistencia:** el guardado existente valida coherencia CP↔asentamiento y actualiza la base del plantel y su configuración.

## 9. Pruebas

- `PlantelesEmsCpAsentamientoTest` (8): CP, inválidos, búsqueda por estado/municipio/localidad/término, sin criterios ≤30 con descripción concatenada, obtener con descripción, guardar base+config y rechazo CP↔asentamiento.
- Filtros Planteles: **25 passed / 472 assertions**.
- **Suite completa: 303 passed / 0 failed / 0 skipped (3,375 aserciones).**
- `php -l`, `view:cache`, `view:clear` y `node --check` correctos.

## 10. Riesgos

| Riesgo | Mitigación |
|---|---|
| LIKE sobre localidad/término | Acotado a 30 resultados. |
| CP exacto sin coincidencias | 422 con mensaje explícito. |
| Otros criterios sin coincidencias | `success=true` con lista vacía. |
| Estado/municipio con diferencias de mayúsculas | Colación CI de la base. |

## 11. Siguiente paso

1. Validar en navegador el dropdown y la hidratación con un plantel real.
2. Reutilizar la API en la cédula de inscripción o Filament.
3. Evaluar índices adicionales si el volumen de búsquedas crece.
