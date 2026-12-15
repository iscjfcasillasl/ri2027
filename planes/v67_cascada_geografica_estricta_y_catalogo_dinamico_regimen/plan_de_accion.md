# Plan de Acción - v67: Cascada Geográfica Estricta y Catálogo Dinámico de Régimen/Sostenimiento EMS

## 1. Contexto
En el módulo de Directorio EMS ([seccion_directorio_ems.blade.php](file:///c:/xampp/htdocs/retoiguana/api/resources/views/dashboard/modulos/seccion_directorio_ems.blade.php)), los filtros de Estado, Municipio y Localidad presentaban inconsistencias de usabilidad: si el usuario no ha seleccionado un Estado, los selectores de Municipios y Localidades mostraban opciones de todo el país o permanecían activos sin contexto delimitado, en lugar de bloquearse hasta que se determine la entidad federativa. A la par, el selector de Subsistemas debe mantenerse permanentemente accesible a escala nacional/global de los planteles preinscritos. Asimismo, el tipo de régimen/sostenimiento escolar se encontraba estáticamente cableado en HTML y validado en PHP a dos únicos valores duros (`PUBLICO` / `PRIVADO`), imposibilitando categorizaciones granulares reales del sistema educativo mexicano (Federal, Estatal, Autónomo, Particular Empresa, Asociación Civil, etc.) solicitadas por las autoridades.

## 2. Objetivo
Implementar una cascada geográfica estricta donde Municipios y Localidades permanezcan deshabilitados hasta la selección explícita del Estado, manteniendo al Subsistema accesible en todo momento para los planteles preinscritos; y migrar el régimen de sostenimiento de una enumeración estática a una entidad catálogo normalizada en base de datos (`cat_tipos_sostenimiento`), consumida dinámicamente tanto en filtros como en el formulario de edición y visualización de planteles.

## 3. Metas
1. **Meta 1 (Modelo Relacional de Régimen/Sostenimiento 5NF)**: Crear la tabla catálogo `cat_tipos_sostenimiento` (`codigo_sostenimiento`, `nombre_sostenimiento`, `regimen_general`, `descripcion`, `activo`, `orden`) sin ENUMs y con claves naturales.
2. **Meta 2 (Cascada Geográfica Estricta en Backend y Frontend)**: Modificar `PlantelesEmsController::datos()` y la lógica en `seccion_directorio_ems.blade.php` para que, cuando el Estado sea `'TODOS'`, los arrays de Municipios y Localidades retornen vacíos y los selectores queden desactivados con textos explicativos, habilitando Municipios únicamente al elegir Estado, y Localidades únicamente al elegir Municipio.
3. **Meta 3 (Independencia y Ámbito Global del Selector de Subsistemas)**: Asegurar que el catálogo de Subsistemas se alimente de todos los planteles participantes a nivel nacional independientemente de la selección de Estado, permitiendo filtrar por subsistema de forma directa.
4. **Meta 4 (Alimentación Dinámica de Filtro y Edición de Régimen)**: Conectar `#filtroSostenimientoEms` y `#editTipoSostenimiento` a la respuesta dinámica de `/dashboard/planteles-ems/datos`, ajustando la consulta de paginación en `PlantelesEmsController::index` para filtrar tanto por código de sostenimiento específico como por régimen general (`PUBLICO` / `PRIVADO`).

## 4. Alcance
- Base de datos MariaDB: tabla `cat_tipos_sostenimiento` y población de tipos estándar (Federal, Estatal, Autónomo, Privado Particular, Asociación Civil).
- Backend Laravel: ajuste de `PlantelesEmsController::datos` e `index`.
- Frontend Blade/JS: cascada en `seccion_directorio_ems.blade.php`, render dinámico de opciones de régimen y badges en la tabla de planteles.

## 5. Fuera de alcance
- Alterar la integridad de claves CCT ni el historial de afiliaciones docentes.
- Inclusión de módulos ajenos a Reto Iguana (InnovaTec).

## 6. Reglas aplicables
- **Regla 1**: Cero claves autoincrementales (PK natural `codigo_sostenimiento`).
- **Regla 2**: Cero ENUMs (catálogo normalizado de tipos de sostenimiento).
- **Regla 4**: Dominio 100% en español.
- **Regla 10**: Alcance exclusivo Reto Iguana.

## 7. Entregables
1. Migración `database/migrations/2026_01_01_000067_crear_cat_tipos_sostenimiento_y_dinamismo.php`.
2. Actualización de `PlantelesEmsController.php` (métodos `datos()` e `index()`).
3. Actualización de `seccion_directorio_ems.blade.php` con la cascada estricta y selects dinámicos.
4. Pruebas de integración automatizadas en `tests/Feature/CascadaGeograficaYSostenimientoDinamicoTest.php`.

## 8. Implementación
- Crear migración que cree `cat_tipos_sostenimiento` con registros semilla:
  - `FEDERAL`: 'Público Federal'
  - `ESTATAL`: 'Público Estatal'
  - `AUTONOMO`: 'Público Autónomo'
  - `PUBLICO`: 'Público (General)'
  - `PRIVADO_CAPITAL`: 'Privada (Capital de Empresa)'
  - `ASOC_CIVIL`: 'Privada (Asociación Civil / IAP)'
  - `PRIVADO`: 'Privado (General)'
- En `PlantelesEmsController::datos()`, si `$estado === '' || $estado === 'TODOS'`, devolver `municipios = []` y `localidades = []`.
- En `seccion_directorio_ems.blade.php`, deshabilitar `filtroMunicipioEms` y `filtroLocalidadEms` cuando no haya estado seleccionado.
- Rellenar `#filtroSostenimientoEms` y `#editTipoSostenimiento` a partir de `datos.sostenimientos`.

## 9. Pruebas
- Prueba de API `GET /dashboard/planteles-ems/datos`: verificar que sin estado no devuelve municipios ni localidades, y sí devuelve subsistemas y sostenimientos.
- Prueba con estado seleccionado: verificar que devuelve los municipios correspondientes.
- Prueba de filtrado por régimen dinámico en `GET /dashboard/planteles-ems/listar`.

## 10. Riesgos
- Compatibilidad con registros existentes que tengan 'PUBLICO' o 'PRIVADO': mitigado al incluir ambos códigos en el catálogo con régimen general asignado.

## 11. Siguiente paso
Ejecutar las migraciones y pruebas de regresión completas para cerrar la bitácora institucional.
