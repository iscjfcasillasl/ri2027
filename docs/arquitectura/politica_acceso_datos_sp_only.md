# Política de acceso a datos: vistas y procedimientos almacenados

**PLA-059 · Fase 5 (gobierno y guard).** Estado: **en ejecución**; el legado se reduce por módulos, no se declara cumplido todavía.

## Regla

1. Toda **lectura** de negocio se hace por una **vista** (`vw_*`, `vista_*`) creada para ese contrato.
2. Toda **escritura** se hace por un **procedimiento almacenado**; no se permite `INSERT/UPDATE/DELETE` directo desde PHP.
3. Las tablas son un detalle interno del esquema; la aplicación no las referencia.
4. Los reportes pesados usan vistas de negocio y, si aplica, tablas de resumen refrescadas por SP.
5. Cada cambio de esquema deja una fila en `esquema_versiones` y su migración correspondiente.

## Estado actual (inventario)

- **166 accesos directos** en **32 archivos** de `api/app` (facade `DB::` + escrituras estáticas de modelos).
- El baseline está en `api/tests/Fixtures/acceso_datos_baseline.json` y solo puede **reducirse**.
- Módulos ya migrados a la capa vista/SP: preferencias, tracks, perfil institucional/recursos, asignación y cronometrado de exámenes, auditoría atómica.
- El resto del legado está inventariado y pendiente de migración por agregado.

## Guard de no regresión

`AccesoDatosSpOnlyTest` escanea `api/app` y falla si:

- aparece un archivo nuevo con accesos directos;
- aumenta el número de accesos de un archivo existente;
- crece el total del baseline.

Comando de consulta/actualización controlada:

```bash
php artisan retoiguana:auditar-acceso-datos
php artisan retoiguana:auditar-acceso-datos --json
php artisan retoiguana:auditar-acceso-datos --write-baseline
```

`--write-baseline` solo debe ejecutarse cuando un cambio **reduce** el inventario y fue revisado en el plan/bitácora. Nunca para aceptar deuda nueva.

## Cómo agregar una funcionalidad nueva

1. Crear la vista de lectura y/o el procedimiento de escritura en una migración.
2. Documentar su contrato en el plan de acción.
3. Consumirla desde Laravel con `DB::select('CALL ...')` o consultando la vista.
4. Ejecutar el guard y la suite.
5. Si el cambio reduce accesos directos, regenerar el baseline y registrar la reducción.

## Plan de cierre de la Fase 5

| Paso | Acción |
|---|---|
| 5.1 | Crear vistas/SP por agregado (planteles, usuarios, resultados, catálogos). |
| 5.2 | Migrar controladores/servicios/Livewire/Filament módulo por módulo y reducir el baseline. |
| 5.3 | Crear usuario de aplicación con `SELECT` solo sobre vistas y `EXECUTE` sobre rutinas; sin DML sobre tablas. |
| 5.4 | Cambiar `.env` al usuario restringido y ejecutar la suite completa. |
| 5.5 | Baseline en 0 y guard como bloqueo de CI. |

## Riesgo actual

Cambiar el usuario de BD a uno restringido sin completar 5.2 rompería los 166 accesos directos inventariados. Por eso la Fase 5 se ejecuta como **ratchet**: primero se impide crecer, luego se reduce y al final se restringe el usuario.





