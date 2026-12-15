# Plan de Acción - PLA-064
# Filtros de Directorio EMS Exclusivos de Preinscritos con Localidad y Pre-Registro Restringido a Confirmados (CONF)

---

## Metadatos del Plan de Acción
- **Identificador**: `PLA-064`
- **Versión**: `v1.0`
- **Fecha**: 2026-10-28
- **Agentes Responsables**: `orquestador` / `arquitecto-datos` / `backend-laravel` / `frontend-livewire-filament` / `qa-tester`
- **Estado**: **Completado (100% Verde)**
- **Entregables Clave**: Migración 85 (`2026_10_28_000085_preregistro_solo_planteles_confirmados.php`), `PlantelesEmsController`, `CatalogoPostalService`, `RegistroAspirante`, `seccion_directorio_ems.blade.php`, `PlantelesEmsYValidacionesSeguridadTest`

---

## 1. Contexto
En el modelo operativo de Reto Iguana se identificaron dos inconsistencias críticas de negocio:
1. En la **Ventana de Planteles EMS**, los filtros de la barra superior cargaban opciones del padrón nacional completo (32 estados, todos los municipios y 46 subsistemas), en lugar de limitarse a los planteles efectivamente preinscritos/inscritos en la convocatoria activa. Además, la rejilla de filtros carecía del campo de **Localidad**, impidiendo combinaciones geográficas completas.
2. En el **Pre-Registro de Aspirantes** (`RegistroAspirante`), las consultas y reglas permitían seleccionar escuelas con estatus preliminar/propuesto (`PROP`). La regla oficial de la Olimpiada establece que los sustentantes únicamente pueden inscribirse en planteles formalmente **Confirmados y Validados al Evento** (`CONF`) por el Comité Organizador del ITNN.

---

## 2. Objetivo
Acotar los filtros del Directorio EMS en frontend y backend exclusivamente a los planteles preinscritos/inscritos (`PROP`/`CONF`) en la convocatoria activa incorporando el selector de Localidad, redefinir a nivel de base de datos la vista `vw_planteles_participantes_postal` con el filtro estricto `cpp.codigo_estado = 'CONF'`, y blindar las reglas de validación en `RegistroAspirante` para rechazar escuelas sin confirmación oficial.

---

## 3. Metas
1. Redefinir `vw_planteles_participantes_postal` mediante la migración 85 para incluir únicamente escuelas con estatus `CONF` en la convocatoria activa.
2. Modificar `PlantelesEmsController::datos()` para derivar estados, municipios, localidades y subsistemas exclusivamente de `vw_planteles_participantes_convocatoria` donde `codigo_estado IN ('PROP', 'CONF')`.
3. Sincronizar el KPI `estados_representados` con el número real de estados con planteles preinscritos (`count($estados)`).
4. Agregar el parámetro y filtro de `$localidad` en `PlantelesEmsController::index()` soportando combinaciones libres de filtros.
5. Incorporar el selector `#filtroLocalidadEms` en una cuadrícula de 5 columnas (`lg:grid-cols-5`) en `seccion_directorio_ems.blade.php`.
6. En `RegistroAspirante::rulesPaso3()`, validar que el plantel sea `CONF`; si es `PROP`, emitir un mensaje de orientación explicando que el plantel está en validación preliminar.
7. Crear 2 nuevas pruebas automatizadas (Tests 9 y 10) en `PlantelesEmsYValidacionesSeguridadTest` y verificar la suite global sin regresiones.

---

## 4. Alcance
- **Base de Datos**: Migración `2026_10_28_000085_preregistro_solo_planteles_confirmados.php` ejecutada.
- **Backend Laravel**: `PlantelesEmsController.php`, `CatalogoPostalService.php` y `RegistroAspirante.php`.
- **Frontend Blade**: `api/resources/views/dashboard/modulos/seccion_directorio_ems.blade.php`.
- **QA**: Pruebas en `PlantelesEmsYValidacionesSeguridadTest.php` y suite global.

---

## 5. Fuera de alcance
- Alteración de reactivos, algoritmos de examen o evaluación psicométrica.
- Funcionalidades del módulo InnovaTec.
- Modificación del flujo de autenticación SSO Google.

---

## 6. Reglas aplicables
1. **Regla de Negocio de Convocatoria**: Solo escuelas con estatus `CONF` participan en la fase de registro de sustentantes.
2. **Cero claves autoincrementales y Cero ENUM**: Modelado relacional canónico.
3. **Acceso exclusivo por Vistas y SPs**: Cero regresiones en el baseline de `AccesoDatosSpOnlyTest`.
4. **Dominio 100% en Español**: Nomenclatura en español para entidades y atributos.

---

## 7. Entregables
1. Migración `api/database/migrations/2026_10_28_000085_preregistro_solo_planteles_confirmados.php`.
2. Controlador `PlantelesEmsController.php` actualizado con catálogos de preinscritos y filtro por localidad.
3. Servicio `CatalogoPostalService.php` consumiendo la vista de escuelas confirmadas.
4. Componente `RegistroAspirante.php` con validación estricta de estatus `CONF`.
5. Vista `seccion_directorio_ems.blade.php` con rejilla responsiva de 5 filtros.
6. Tests automatizados 9 y 10 en `PlantelesEmsYValidacionesSeguridadTest.php`.

---

## 8. Implementación
1. **Migración 85**: Se redefinió `vw_planteles_participantes_postal` con el predicado:
   ```sql
   WHERE cpp.codigo_estado = 'CONF' AND c.activo = 1
   ```
2. **Controlador `PlantelesEmsController`**:
   - En `datos()`: se leen los valores únicos de Estado, Municipio, Localidad y Subsistema a partir de `vw_planteles_participantes_convocatoria` filtrando por `codigo_estado IN ('PROP', 'CONF')`.
   - En `index()`: se recibe `$localidad` y se aplica el filtro exacto en la consulta.
3. **Frontend Rejilla de 5 Columnas**:
   - Se modificó la cuadrícula a `grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-5`.
   - Se añadió el selector `<select id="filtroLocalidadEms" onchange="alCambiarLocalidadEms()">`.
   - Se sincronizaron los manejadores JS `cargarMetricasYFiltrosEms()` y `limpiarFiltrosEms()`.
4. **Validación en Pre-Registro**:
   - `CatalogoPostalService::obtenerMunicipiosPlanteles()` y `obtenerPlantelesPorMunicipio()` consultan `vw_planteles_participantes_postal`.
   - En `RegistroAspirante::rulesPaso3()`, si el registro en `convocatoria_planteles_participantes` tiene `codigo_estado === 'PROP'`, se emite fallo de validación explicativo.

---

## 9. Pruebas
- **Ejecución de PHPUnit**:
  `vendor/bin/phpunit tests/Feature/PlantelesEmsYValidacionesSeguridadTest.php`
  - Test 9: `test_filtros_directorio_ems_derivan_exclusivamente_de_planteles_preinscritos`: **PASS**.
  - Test 10: `test_preregistro_solo_permite_planteles_confirmados_y_validados_al_evento`: **PASS**.
  - Resultado: **10/10 pruebas, 145 aserciones, 100% OK**.
- **Suite de Regresión Global**:
  `PlantelesEmsCpAsentamientoTest`, `RegistroAspiranteAutocompletadoTest`, `PreRegistroWizardIdentidadCacheTest`, `MfaCorreoGoogleYRegistroAspiranteTest`, `SidebarCategoriasYValidacionCorreoTest`, `HomogeneizacionVisualConfiguracionTest`:
  - Resultado: **45/45 pruebas, 411 aserciones, 0 errores, 0 fallos, 100% OK**.

---

## 10. Riesgos
- **Riesgo**: Que un aspirante quede bloqueado si su escuela aún no ha sido dictaminada por el Comité Organizador.
- **Mitigación**: Mensaje orientativo en pantalla informando que el plantel está propuesto y sugiriendo contactar al director del plantel o al Comité ITNN.

---

## 11. Siguiente paso
Planificación y formulación del Plan `PLA-065`: Desacoplamiento y Modularización de Scripts JS y CSS por Módulos (Directorio EMS), Reutilización de Funciones con JSDoc y Zero-Downtime Cache-Busting.
