# Plan de Acción - PLA-060
# TabNav Wizard en Modal de Edición de Planteles EMS, Nombre Corto y Ubicación Georreferenciada Resuelta

---

## Metadatos del Plan de Acción
- **Identificador**: `PLA-060`
- **Versión**: `v1.0`
- **Fecha**: 2026-10-26
- **Agentes Responsables**: `orquestador` / `frontend-livewire-filament` / `arquitecto-datos` / `backend-laravel` / `qa-tester`
- **Estado**: **Completado (100% Verde)**
- **Entregables Clave**: Migración 84 (`2026_10_26_000084_5fn_fase5b_plantel_nombre_corto_y_ubicacion.php`), `PlantelesEmsCpAsentamientoTest`

---

## 1. Contexto
En la gestión administrativa de planteles de educación media superior (EMS), la edición de información escolar y asignación de autoridades requería una interfaz compacta, libre de saturación visual y sin scrolls horizontales excesivos. Adicionalmente, existían dos problemáticas técnicas:
1. Las entidades `planteles_medio_superior` y `planteles_configuracion` carecían de un campo formal para almacenar siglas o nombre corto (`nombre_corto`), provocando que las tablas y badges rompieran diseño en nombres largos (ej. "Colegio de Estudios Científicos y Tecnológicos del Estado de Nayarit Plantel 01").
2. La columna de ubicación geográfica en la tabla principal del directorio EMS duplicaba con frecuencia el nombre del municipio cuando no existía una localidad diferenciada, en lugar de priorizar el asentamiento/colonia georreferenciado resuelto mediante el catálogo SEPOMEX.

---

## 2. Objetivo
Diseñar e implementar una estructura de navegación tipo **TabNav Wizard** de 2 pasos en el modal de edición de planteles EMS (`#modalEditarPlantelEms`), incorporar a nivel DDL y de procedimientos almacenados el atributo `nombre_corto`, y exponer en vistas normalizadas la localidad y tipo de asentamiento georreferenciados para eliminar redundancias en la tabla de directorio.

---

## 3. Metas
1. Incorporar la columna `nombre_corto VARCHAR(100) NULL` en `planteles_medio_superior` y `planteles_configuracion` mediante migración segura.
2. Actualizar el procedimiento almacenado `sp_actualizar_datos_plantel_general` para recibir y persistir `nombre_corto`.
3. Actualizar las vistas `vw_planteles_detalle_completo` y `vw_planteles_participantes_convocatoria` para exponer `nombre_asentamiento`, `tipo_asentamiento` y `nombre_corto`.
4. Refactorizar el modal `#modalEditarPlantelEms` en una arquitectura de pestañas secuenciales (Paso 1: Datos del Plantel & Ubicación; Paso 2: Designación del Director actual).
5. Certificar que la suite de pruebas automatizadas cubra la persistencia de `nombre_corto` y la exposición en endpoints REST sin regresiones en el baseline SP-Only.

---

## 4. Alcance
- **Base de Datos**: Migración 84 con DDL condicional (`Schema::hasColumn`), recreación de vistas y actualización de rutinas SQL.
- **Backend Laravel**: `PlantelesEmsController::guardar()`, `PlantelesEmsController::obtener()` y `PlantelesEmsController::index()`.
- **Frontend Blade**: `api/resources/views/dashboard/modulos/seccion_directorio_ems.blade.php`.
- **QA**: Pruebas en `PlantelesEmsCpAsentamientoTest`.

---

## 5. Fuera de alcance
- Reescritura del módulo de directores históricos o asignación de periodos pasados.
- Modificación de la pantalla de pre-registro de aspirantes.
- Alteraciones en catálogos de subsistemas o estados federativos.

---

## 6. Reglas aplicables
1. **Cero claves autoincrementales**: Preservar claves primarias naturales (`clave_plantel`).
2. **Cero ENUM**: Catálogos relacionales estrictos.
3. **Acceso exclusivo por Vistas y SPs**: Respetar el baseline 0 de `AccesoDatosSpOnlyTest`.
4. **Dominio 100% en Español**: Nombres de entidades y atributos normativos.

---

## 7. Entregables
1. Migración `api/database/migrations/2026_10_26_000084_5fn_fase5b_plantel_nombre_corto_y_ubicacion.php`.
2. Actualización de `sp_actualizar_datos_plantel_general` y vistas SQL de planteles.
3. Componente Blade del modal con botones `#tabWizardBtnPaso1` y `#tabWizardBtnPaso2` y función JS `cambiarPasoWizardPlantel(paso)`.
4. Prueba automatizada `test_guardar_persiste_nombre_corto_y_expone_ubicacion_georreferenciada` en `PlantelesEmsCpAsentamientoTest`.

---

## 8. Implementación
1. **Migración DDL 84**: Se agregaron las columnas `nombre_corto` en `planteles_medio_superior` y `planteles_configuracion`. Se recreó `vw_planteles_participantes_convocatoria` incluyendo `v.nombre_asentamiento`, `v.tipo_asentamiento` y `p.nombre_corto`.
2. **Procedimiento Almacenado**: Se adaptó `sp_actualizar_datos_plantel_general` para actualizar `nombre_corto` de forma atómica en ambas tablas.
3. **Controlador**: En `PlantelesEmsController::guardar()`, se agregó la validación `'nombre_corto' => 'nullable|string|max:100'` y su paso al SP.
4. **Vista Blade**: Se implementó el contenedor TabNav con indicadores numéricos (`1` y `2`), iconos contextuales (`fa-school`, `fa-user-tie`), y alternancia reactiva de paneles `#pasoWizardPlantelUbicacion` y `#pasoWizardPlantelDirector`.
5. **Ajuste de Celda de Ubicación**: La tabla de planteles EMS evalúa `nombre_asentamiento` y `localidad` antes de recurrir a la repetición de `municipio, estado`.

---

## 9. Pruebas
- Ejecución de `vendor/bin/phpunit tests/Feature/PlantelesEmsCpAsentamientoTest.php`:
  - `test_guardar_persiste_nombre_corto_y_expone_ubicacion_georreferenciada`: **PASS**.
  - 9 pruebas, 185 aserciones en verde.
- Ejecución de `vendor/bin/phpunit tests/Feature/AccesoDatosSpOnlyTest.php`:
  - Baseline estricto verificado en 0 deudas directas: **PASS**.

---

## 10. Riesgos
- **Riesgo**: Desalineación entre los parámetros del SP y el controlador Laravel si se invocan con arrays asociativos.
- **Mitigación**: Invocación posicional estricta y casting explícito a string en `DB::statement("CALL sp_actualizar_datos_plantel_general(...)")`.

---

## 11. Siguiente paso
Consolidar la ergonomía visual del modal mediante la ampliación del lienzo a 1440px y redistribución de filas en grid responsivo de 12 columnas (Plan `PLA-061`).
