# Plan de Acción - PLA-050
# Normalización de Direcciones por Asentamiento y Convocatoria Única Activa

---

## Metadatos del Plan de Acción
- **Identificador**: `PLA-050`
- **Versión**: `v1.0`
- **Fecha**: 2026-10-22
- **Agentes Responsables**: `orquestador` / `arquitecto-datos` / `backend-laravel` / `frontend-livewire-filament` / `qa-tester`
- **Estado**: Completado
- **Respaldo previo**: `respaldos/retoiguanas_pre_plaz050_20261022_203713.sql` (SHA-256 `F98F75E0…DCEB06`)

---

## 1. Contexto

El usuario aclaró que:
1. El dashboard SPA es la vista válida y no reflejaba los cambios.
2. `planteles_medio_superior` no debe almacenar `entidad`, `municipio` ni `localidad`: esos datos se obtienen por la unión con `asentamientos`/`codigos_postales`/`cat_municipios`/`cat_estados`/`cat_ciudades`.
3. Toda entidad con dirección debe guardar `id_asentamiento` + `codigo_postal`, y el componente postal hidrata asentamiento/colonia, localidad/ciudad, municipio y estado.
4. Se deben eliminar las convocatorias duplicadas, permitir sólo **una convocatoria activa**, desactivar la anterior al crear una nueva (trigger/comportamiento) y desactivar automáticamente las que ya cumplieron su ciclo; conservando la data para análisis.

## 2. Objetivo

Normalizar las direcciones en el modelo relacional, limpiar las convocatorias duplicadas, garantizar una sola convocatoria activa y reflejar los datos normalizados en el dashboard.

## 3. Metas

1. Eliminar `entidad`, `municipio`, `localidad` de `planteles_medio_superior`.
2. Leer ubicación desde asentamientos/CP en dashboard, servicios y Filament.
3. Estandarizar `id_asentamiento` + `codigo_postal` en entidades con dirección (`planteles_configuracion`, `perfil_institucional_itnn`).
4. Consolidar duplicados `CRI2027`/`CRI2026` en `CONV2027`, dejando `CONV-2026` como histórico inactivo.
5. Garantizar una sola convocatoria activa y desactivar vencidas por fecha.
6. KPIs del dashboard con datos reales de inscripción (0 por defecto).

## 4. Alcance

Migración de normalización, triggers/índice único/observador de convocatoria, comando de vencimiento, controlador/servicios/modelos/consultas y pruebas.

## 5. Fuera de alcance

Rediseño total del dashboard, migración de todas las vistas heredadas y automatización de correo.

## 6. Reglas aplicables

Sin autoincrementales ni ENUM, claves naturales, histórico conservado (no borrar datos de negocio, sólo consolidar duplicados), `id_asentamiento` como referencia canónica de dirección, una sola convocatoria activa.

## 7. Entregables

1. Migración `2026_10_22_000050_normalizacion_direcciones_y_convocatoria_unica.php`.
2. `planteles_medio_superior` sin columnas derivadas; consultas por vista/joins.
3. `planteles_configuracion.id_asentamiento`, `perfil_institucional_itnn.id_asentamiento`.
4. Convocatorias consolidadas + observador de activa única + evento/command de vencimiento.
5. Dashboard con KPIs reales, ubicación hidratada y botón «Inscribir» por plantel.
6. Suite en verde.

## 8. Implementación

- **Migración**: consolidar `CRI2027` en `CONV2027` (mover inscripciones, eliminar ejes/fases duplicados), eliminar `CRI2026`, marcar `CONV-2026` inactiva y `CONV2027` activa; añadir columna generada `activa_unica` con UNIQUE; añadir `id_asentamiento` a configuración/perfil; eliminar columnas derivadas de planteles.
- **Convocatoria única**: MariaDB no permite que un trigger actualice la misma tabla que lo disparó (error 1442); se garantiza con índice único + observer de modelo que desactiva la anterior antes de guardar, y comando programado para vencidas.
- **Direcciones**: lecturas por `vw_planteles_medio_superior_detalle`/joins; escrituras sólo `codigo_postal` + `id_asentamiento`.
- **Dashboard**: KPIs calculados desde el pivote de la convocatoria activa (sin fallback al padrón), ubicación/director desde la vista normalizada y acción **Inscribir** por plantel que agrega la fila al pivote.
- **Pruebas**: fixtures actualizados, 6 pruebas nuevas PLA-050 y suite completa en verde.

## 9. Pruebas

- Migración aplicada sobre `reto_iguanas` con respaldo previo.
- Suite completa: **283 passed / 0 failed / 0 skipped (2,842 aserciones)**.
- Verificación de que sólo hay una convocatoria activa y que un insert nuevo desactiva la anterior.
- Dashboard: planteles inscritos = 0 por defecto; tabla con estado «No inscrito/Inscrito» y acción Inscribir; verificación visual en `docs/capturas/planteles-inscripcion-2027.png`.

## 10. Riesgos

| Riesgo | Mitigación |
|---|---|
| Pérdida de datos por drop/consolidación | Respaldo `respaldos/retoiguanas_pre_plaz050_20261022_203713.sql` y verificación de conteos. |
| Consultas que usan columnas eliminadas | Revisión con suite y búsqueda de referencias. |
| Trigger imposible en MariaDB | Hook de modelo + evento diario + comando; documentado (error 1442). |
| Histórico de convocatoria | Se conserva `CONV-2026` inactiva; sólo se eliminan duplicados. |

## 11. Siguiente paso

Desplegar en producción con `php artisan migrate --force` y validar el dashboard.

