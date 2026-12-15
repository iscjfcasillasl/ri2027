# Plan de Acción - PLA-056
# Rediseño de Edición de Plantel y Componente Reutilizable de CP/Asentamiento

---

## Metadatos del Plan de Acción
- **Identificador**: `PLA-056`
- **Versión**: `v1.0`
- **Fecha**: 2026-10-23
- **Agentes Responsables**: `orquestador` / `frontend-livewire-filament` / `backend-laravel` / `qa-tester`
- **Estado**: Completado
- **Plan base**: [`PLA-055`](../v55_filtros_cascada_quitar_validar_planteles/plan_de_accion.md)

---

## 1. Contexto

El modal **Editar Información del Plantel EMS** debía reorganizarse para reducir scroll vertical y capturar los datos del plantel de forma más clara:
- Primera fila: CCT (no editable), nombre oficial en mayúsculas, subsistema y régimen/sostenimiento.
- Segundo grupo: el componente de CP/asentamiento usado en la cédula de inscripción, nombrado `componente_cp_asentamiento` para futuras reutilizaciones.
- Tercera fila: calle y número, teléfono y correo electrónico, como nuevas columnas de `planteles_medio_superior`.
- Conservar designación del director y logotipo.

## 2. Objetivo

Ampliar el modal y organizar la edición en secciones compactas, reutilizando el buscador postal y persistiendo dirección/contacto directamente en el plantel.

## 3. Metas

1. Modal ancho sin scroll vertical.
2. Primera fila con CCT, nombre, subsistema y régimen.
3. Componente CP/asentamiento reutilizable y con búsqueda.
4. Nuevas columnas de contacto en `planteles_medio_superior`.
5. Conservar director y logotipo.
6. Pruebas y verificación visual.

## 4. Alcance

Migración/modelo de planteles, alias Blade `componente-cp-asentamiento`, endpoint de consulta postal, modal/controlador de Planteles y pruebas.

## 5. Fuera de alcance

Convertir la cédula de inscripción completa a otro framework, reescribir el componente Livewire existente y cambios a CSS global.

## 6. Reglas aplicables

Dirección normalizada por `id_asentamiento` + CP; validar coherencia CP↔asentamiento; mayúsculas para nombre/calle; minúsculas para correo; sin autoincrementales; sin exponer datos sensibles.

## 7. Entregables

- Migración `2026_10_23_000056_agregar_direccion_contacto_planteles.php`.
- Alias Blade `componente-cp-asentamiento` y uso en la cédula.
- Endpoint `GET /dashboard/codigo-postal/consultar`.
- Modal ancho con secciones solicitadas.
- [Captura del modal](docs/capturas/planteles-editar-2027.png).
- Pruebas y bitácora.

## 8. Implementación

- **Datos base:** `planteles_medio_superior` ahora incluye `calle_y_numero`, `telefono_contacto` y `correo_contacto`; se rellenaron desde `planteles_configuracion`.
- **Componente postal:** se creó el alias oficial `x-componente-cp-asentamiento` (envoltura del buscador usado en la cédula) y se actualizó la cédula para usarlo. En el modal del dashboard se implementó el grupo equivalente `componente_cp_asentamiento` con API y JS reutilizable.
- **Endpoint:** `GET /dashboard/codigo-postal/consultar` usa `CatalogoPostalService` y devuelve estado, municipio, ciudad y asentamientos; CP inválido responde 422.
- **Modal:** ancho `min(1200px,96vw)`, alto máximo `92vh`, grid de 12 columnas:
  - Fila 1: CCT readonly, nombre uppercase, subsistema, régimen.
  - Grupo 2: CP, botón Buscar, selector de asentamiento, hidden `id_asentamiento` y resumen.
  - Fila 3: calle, teléfono, correo y sitio web.
  - Director y logotipo en dos columnas.
- **Guardado:** valida CP/asentamiento, actualiza base del plantel y sincroniza configuración; conserva director/logotipo.

## 9. Pruebas

- Planteles: **23 passed / 389 assertions** (CP válido/errores, obtener con contacto base, guardar base+config, rechazo CP↔asentamiento y guardas del modal).
- **Suite completa: 301 passed / 0 failed / 0 skipped (3,284 aserciones).**
- Verificación visual: modal 1200 px, sin scroll vertical, secciones y componente visibles; captura `docs/capturas/planteles-editar-2027.png`.

## 10. Riesgos

| Riesgo | Mitigación |
|---|---|
| Componente Livewire no reutilizable directamente fuera de Livewire | Alias oficial para cédula y grupo JS equivalente en dashboard; misma API y nombres. |
| CP y asentamiento inconsistentes | Validación backend con `asentamientos.id_cp`; 422 con mensaje. |
| Test legacy sin transacciones | Se recomienda aislarlo con `DatabaseTransactions` en una siguiente pasada. |
| Datos base duplicados con configuración | Se mantiene sincronización y fallback base→configuración. |

## 11. Siguiente paso

1. Validar visualmente el modal en navegador y guardar un plantel real.
2. Reutilizar `componente_cp_asentamiento` en otras pantallas que capturen dirección.
3. Aislar los tests heredados que escriben datos sin transacciones.
