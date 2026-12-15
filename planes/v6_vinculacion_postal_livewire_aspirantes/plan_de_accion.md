# Plan de Acción: Vinculación Postal de Persona y Planteles con Autocompletado en Tiempo Real Livewire (PLA-006)

**Identificador**: `PLA-006`  
**Versión**: `v1.0`  
**Fecha**: 2026-10-14  
**Agente Responsable**: `orquestador` (con `arquitecto-datos`, `backend-laravel`, `frontend-livewire-filament`, `disenador-ui-ux`, `qa-tester`)  
**Estado**: **Completado**  

---

## 1. Contexto
Una vez completado el poblamiento oficial del catálogo postal nacional SEPOMEX (159,363 asentamientos con claves consecutivas alfanuméricas base-36 `[00001 - ZZZZZ]`, 31,869 códigos postales y 2,478 municipios) y la ingesta nacional de los 13,636 planteles de nivel medio superior en `retoIguana`, se requiere establecer la vinculación relacional directa entre las entidades raíz del concurso (`personas` y `planteles_medio_superior`) con la geografía postal.
Asimismo, para optimizar la experiencia de registro de aspirantes a la Olimpiada Reto Iguana, se requiere un componente reactivo en Livewire 3 que utilice la entrada del código postal (5 caracteres) para disparar un autocompletado en tiempo real sin recarga de página, desplegando inmediatamente el estado, municipio, ciudad y el selector de colonias/asentamientos identificados por su clave alfanumérica única, además de filtrar dinámicamente los planteles de procedencia del aspirante en su demarcación geográfica.

---

## 2. Objetivo
Vincular relacionalmente las tablas `personas` y `planteles_medio_superior` con `asentamientos(id_asentamiento)` y `codigos_postales(id_cp)`, implementar el servicio de dominio `CatalogoPostalService` de alta velocidad, y desarrollar el componente reactivo Livewire `RegistroAspirante` con diseño institucional ITNN (Teal `#0F766E` y Oro `#FACC15`) con autocompletado en tiempo real y registro transaccional íntegro.

---

## 3. Metas
1. **Modelado y Migración Relacional**:
   * Crear migración `2026_01_01_000011_vincular_persona_planteles_asentamientos.php` agregando:
     * `personas.id_asentamiento` (`VARCHAR(5)` NULL, FK hacia `asentamientos.id_asentamiento`).
     * `planteles_medio_superior.id_asentamiento` (`VARCHAR(5)` NULL, FK hacia `asentamientos.id_asentamiento`).
   * Mantener e indexar `codigo_postal VARCHAR(5)` en ambas tablas para búsquedas concurrentes óptimas.
2. **Servicio Backend de Georreferenciación (`CatalogoPostalService`)**:
   * Método `autocompletarPorCodigoPostal(string $cp)` que retorne estado, municipio, ciudad y el arreglo estructurado de asentamientos (`id_asentamiento`, `nombre_asentamiento`, `tipo_asentamiento`).
   * Método `obtenerDetalleAsentamiento(string $idAsentamiento)` para resolución unívoca.
   * Método `buscarPlantelesPorUbicacion(string $claveEstado, ?string $claveMunicipio = null)` para el filtrado predictivo de escuelas de procedencia.
3. **Componente Reactivo Livewire (`RegistroAspirante`)**:
   * Propiedad reactiva `codigo_postal` vinculada mediante `wire:model.live.debounce.300ms`.
   * Disparo automático del hook `updatedCodigoPostal`:
     * Autocompleta en milisegundos: Estado, Municipio, Ciudad.
     * Carga el catálogo de asentamientos/colonias disponibles para ese código postal.
     * Si sólo existe 1 colonia, la preselecciona automáticamente.
     * Carga los planteles EMS del municipio/estado del aspirante.
   * Validación estricta en tiempo real de CURP (18 caracteres con regex oficial), correo, teléfono y campos académicos.
   * Registro transaccional seguro (`DB::transaction`) en `personas`, `alumnos`, `historial_alumnos_plantel`, e `inscripciones`.
4. **Experiencia de Usuario e Identidad ITNN**:
   * Vista Blade con tokens de Tailwind CSS institucionales: Teal (`#0F766E`), Amarillo Oro (`#FACC15`), microanimaciones de carga, accesibilidad WCAG 2.1 AA.
5. **Pruebas Automatizadas**:
   * Pruebas Pest/PHPUnit en `tests/Feature/RegistroAspiranteAutocompletadoTest.php` validando autocompletado en múltiples estados (Nayarit, Jalisco, CDMX), preselección por clave alfanumérica y persistencia íntegra.

---

## 4. Alcance
- Migración Laravel DDL para Foreign Keys hacia `asentamientos`.
- Modelos Eloquent actualizados (`Persona`, `PlantelMedioSuperior`, `Asentamiento`, `CodigoPostal`, `GeoMunicipio`, `GeoEstado`).
- Servicio de dominio `CatalogoPostalService`.
- Componente Livewire `App\Livewire\RegistroAspirante` y plantilla Blade.
- Ruta web para el formulario de registro de aspirantes `/registro`.
- Suite de pruebas de integración y reactividad.

---

## 5. Fuera de Alcance
- Registro de proyectos o prototipos de InnovaTec (prohibido).
- Autenticación o roles de evaluador en esta pantalla (formulario público para aspirantes).
- Pasarelas de pago o cuotas de inscripción (concurso académico gratuito).

---

## 6. Reglas Aplicables
1. **Regla 1 (Cero Autoincrementales)**: Claves primarias naturales `personas.curp`, `asentamientos.id_asentamiento`, etc.
2. **Regla 2 (Cero ENUMs)**: Estados y géneros normalizados en catálogos.
3. **Regla 4 (Dominio en Español)**: Variables, métodos, tablas y columnas en español.
4. **Regla 5 (Cero contraseñas en texto plano)**: Si se genera cuenta, usar `Hash::make()`.
5. **Regla 6 (CURP como Identidad)**: Unicidad absoluta por CURP.
6. **Regla 7 (Preservación Histórica)**: Registro en `historial_alumnos_plantel` desde el momento del alta.
7. **Regla 8 (Exclusión Estricta por Plantel)**: Adscripción precisa del alumno a su plantel de procedencia.

---

## 7. Entregables
1. `api/database/migrations/2026_01_01_000011_vincular_persona_planteles_asentamientos.php`.
2. `api/app/Models/Persona.php`, `api/app/Models/PlantelMedioSuperior.php`, `api/app/Models/Asentamiento.php`.
3. `api/app/Services/CatalogoPostalService.php`.
4. `api/app/Livewire/RegistroAspirante.php`.
5. `api/resources/views/livewire/registro-aspirante.blade.php`.
6. `api/resources/views/layouts/app.blade.php` (o layout institucional para Livewire).
7. `api/routes/web.php` con ruta `/registro`.
8. `api/tests/Feature/RegistroAspiranteAutocompletadoTest.php`.

---

## 8. Implementación
1. **Esquema Relacional**:
   * Ejecución exitosa de `2026_01_01_000011_vincular_persona_planteles_asentamientos.php` en `retoIguana`.
   * Adición de claves foráneas `id_asentamiento` (`VARCHAR(5)`) en `personas` y `planteles_medio_superior` hacia `asentamientos`.
   * Vinculación de 13,615 planteles nacionales con sus respectivos identificadores de asentamiento SEPOMEX.
2. **Modelos Eloquent**:
   * Creación de `Persona`, `PlantelMedioSuperior`, `Asentamiento`, `CodigoPostal`, `Alumno` e `HistorialAlumnoPlantel` con claves no autoincrementales y relaciones directas.
3. **Servicio Geográfico Postal**:
   * Desarrollo de `CatalogoPostalService` con métodos de autocompletado en tiempo real, resolución por clave alfanumérica y filtrado de escuelas de procedencia.
4. **Componente Livewire 3**:
   * Desarrollo de `RegistroAspirante.php` con debounce de 300ms en `codigo_postal`, autocompletado de estado/municipio/ciudad, auto-selección de colonia única, inferencia de fecha de nacimiento/género desde CURP y registro transaccional en `personas`, `alumnos`, `historial_alumnos_plantel` e `inscripciones`.
   * Diseño de la vista `registro-aspirante.blade.php` con tokens ITNN (Teal `#0F766E` y Oro `#FACC15`) y layout `components/layouts/app.blade.php`.
   * Registro de la ruta oficial `/registro`.

---

## 9. Pruebas
Se ejecutó la suite automatizada en `tests/Feature/RegistroAspiranteAutocompletadoTest.php`:
* `test_servicio_postal_autocompleta_codigo_postal_nacional`: Autocompletado validado en Nayarit (63000), Jalisco (44100) y CDMX (01000). **PASÓ**
* `test_servicio_postal_resuelve_por_id_asentamiento`: Resolución unívoca por clave `00001`. **PASÓ**
* `test_servicio_postal_filtra_planteles_por_ubicacion`: Filtrado contextual de escuelas por municipio y estado. **PASÓ**
* `test_componente_livewire_autocompleta_en_tiempo_real`: Reactividad Livewire y prellenado de campos. **PASÓ**
* `test_componente_livewire_registra_aspirante_con_vinculacion_postal`: Transacción completa en las 4 entidades con claves foráneas. **PASÓ**
* `test_componente_livewire_valida_curp_duplicada`: Validación de unicidad estricta por CURP. **PASÓ**

Resultado general del proyecto: **14 tests pasados (101 aserciones, 0 errores)**.

---

## 10. Riesgos
- **Riesgo**: Latencia en la búsqueda postal si se realizan queries no indexadas.  
  **Mitigación**: Uso directo de índices en `asentamientos(id_cp)`, `codigos_postales(id_cp)` y `asentamientos(id_asentamiento)` garantizando respuesta < 50ms.
- **Riesgo**: Múltiples asentamientos para un mismo CP que confundan al aspirante.  
  **Mitigación**: Despliegue de un `select` intuitivo con el nombre y tipo de asentamiento ordenado alfabéticamente, preseleccionando automáticamente si solo hay una opción.

---

## 11. Siguiente Paso
Continuar con el desarrollo de los paneles en Filament para la administración y validación de inscripciones por parte de los Directores de Plantel EMS y la asignación del examen cronometrado con regla de exclusión estricta por plantel.
