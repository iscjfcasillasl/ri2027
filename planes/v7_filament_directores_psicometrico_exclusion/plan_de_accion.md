# Plan de Acción - PLA-007: Paneles Filament Directores EMS, Pruebas Psicométricas Neutrales y Asignación con Exclusión

**Identificador**: PLA-007  
**Versión**: v1.0  
**Fecha**: 2026-10-15  
**Agente Responsable**: `orquestador`  
**Agentes de Apoyo**: `arquitecto-datos`, `backend-laravel`, `frontend-livewire-filament`, `disenador-ui-ux`, `qa-tester`, `seguridad`  
**Estado**: En Progreso  

---

## 1. Contexto
La plataforma oficial **Reto Iguana ITNN** ha consolidado con éxito:
1. La arquitectura relacional en español con claves naturales normalizadas (`PLA-001` - `PLA-003`).
2. El catálogo unificado de 13,636 planteles de Educación Media Superior (EMS) a nivel nacional (`PLA-004`).
3. La base postal SEPOMEX nacional con 159,363 asentamientos codificados unívocamente (`PLA-005`).
4. El componente Livewire de registro de aspirantes con autocompletado en tiempo real (`PLA-006`).

Corresponde ahora materializar la capa administrativa para los **Directores de Plantel EMS**, el registro enriquecido del aspirante con evaluación psicométrica neutral (test de CI opcional y test vocacional no sesgado), y el motor de asignación de exámenes con cumplimiento riguroso de la regla de exclusión estricta por plantel.

---

## 2. Objetivo
Construir e integrar el ecosistema de administración y asignación de Reto Iguana que comprende:
1. El panel en Filament para Directores de Plantel EMS para la validación, revisión y seguimiento de aspirantes adscritos a su plantel.
2. La extensión del flujo de registro del alumno con un test psicométrico de medición de Inteligencia (IQ) no verbal de carácter estrictamente opcional y un inventario vocacional estandarizado neutral (modelo RIASEC) sin sesgo ni inducción hacia carreras específicas del ITNN.
3. El servicio de asignación algorítmica del examen cronometrado que garantiza de forma inviolable la regla de exclusión por plantel (`clave_plantel_autor != clave_plantel_alumno`) y la segmentación por subsistema.

---

## 3. Metas
* **Meta 1 (Paneles Filament EMS)**: Configurar un panel administrativo Filament (`/director`) donde cada Director de Plantel autenticado únicamente pueda gestionar las inscripciones de su propio plantel EMS (`clave_plantel`), permitiendo validar, observar o rechazar folios.
* **Meta 2 (Evaluaciones Psicométricas Neutrales)**: Diseñar y migrar el esquema relacional (`tipos_test_psicometrico`, `areas_vocacionales`, `reactivos_psicometricos`, `opciones_psicometricas`, `evaluaciones_aspirantes`, `respuestas_aspirantes_psi`) sin autoincrementales ni ENUMs.
* **Meta 3 (Neutralidad Vocacional y Test IQ)**: Implementar el test de CI lógico abstracto (opcional) y el inventario vocacional balanceado en las 6 áreas universales (RIASEC: Realista, Investigativo, Artístico, Social, Emprendedor, Convencional), garantizando cero sesgo hacia las ingenierías ITNN.
* **Meta 4 (Motor de Asignación con Exclusión)**: Desarrollar `AsignadorExamenService` en Laravel, asegurando transaccionalmente que ningún reactivo de un docente pertenezca al mismo plantel del alumno evaluado.
* **Meta 5 (Aseguramiento de Calidad)**: Diseñar y pasar al 100% una suite de pruebas automatizadas que certifique la exclusión por plantel, la neutralidad vocacional y la segregación de acceso del director.

---

## 4. Alcance
* Migración DDL para las entidades psicométricas normalizadas en español.
* Seeder con el catálogo RIASEC y reactivos psicométricos universales no verbales.
* Modelos Eloquent completos con claves primarias no autoincrementales (`string`).
* Servicio de asignación de exámenes cronometrados con filtro estricto de exclusión y subsistema.
* Servicio psicométrico de cálculo de perfil vocacional y percentil de CI.
* Panel Filament (`DirectorPanelProvider`) y recursos para directores de plantel EMS.
* Extensión reactiva Livewire para la resolución de las pruebas opcional y vocacional en el registro.
* Suite de pruebas automatizadas con Pest / PHPUnit.

---

## 5. Fuera de Alcance
* Módulos de InnovaTec (feria de proyectos, rúbricas de prototipos).
* Integración de videovigilancia o proctoring biométrico durante el examen (previsto para etapas futuras).
* Pasarelas de pago o cuotas de recuperación (Reto Iguana es de acceso público y gratuito).

---

## 6. Reglas Aplicables
1. **Cero claves autoincrementales**: Toda tabla utiliza identificadores naturales o folios alfanuméricos significativos (`clave_reactivo_psi`, `folio_evaluacion_psi`, `folio_examen`, etc.).
2. **Cero ENUMs**: Tipos y estados resueltos por catálogos (`tipos_test_psicometrico`, `areas_vocacionales`, `estados_inscripcion`, `estados_examen`).
3. **Cero JSON relacional**: Estructura maestro -> detalle -> catálogo normalizada.
4. **Dominio 100% en Español**: Nombres de entidades y atributos íntegramente en español.
5. **Cero contraseñas en plano**: Hashing Bcrypt/Argon2.
6. **CURP como Identidad Central**: Vínculo con `alumnos.curp` y `directores.curp`.
7. **Exclusión Estricta por Plantel**: `clave_plantel_autor != clave_plantel_alumno`.
8. **Segmentación por Subsistema**: Reactivos correspondientes al subsistema del aspirante.
9. **Neutralidad Vocacional Absoluta**: Prohibido ponderar o dirigir el resultado vocacional hacia carreras del ITNN (TICs, IGE, IDC). El perfil debe reflejar con objetividad científica las áreas de preferencia del alumno.
10. **Carácter Opcional del Test de CI**: El aspirante puede declinar o saltar la evaluación de CI sin afectar su inscripción o asignación de examen.

---

## 7. Entregables
1. Migración `2026_01_01_000012_crear_tablas_evaluaciones_psicometricas.php`.
2. Modelos Eloquent:
   - `App\Models\Director`
   - `App\Models\HistorialDirectorPlantel`
   - `App\Models\Inscripcion`
   - `App\Models\InscripcionEje`
   - `App\Models\Examen`
   - `App\Models\ExamenReactivo`
   - `App\Models\Reactivo`
   - `App\Models\OpcionRespuesta`
   - `App\Models\TipoTestPsicometrico`
   - `App\Models\AreaVocacional`
   - `App\Models\ReactivoPsicometrico`
   - `App\Models\OpcionPsicometrica`
   - `App\Models\EvaluacionAspirante`
   - `App\Models\RespuestaAspirantePsi`
3. Servicios de Dominio:
   - `App\Services\AsignadorExamenService`
   - `App\Services\EvaluacionPsicometricaService`
4. Seeder `PsicometricoSeeder.php` con reactivos psicométricos y áreas RIASEC.
5. Panel Filament de Directores de Plantel EMS y Recursos asociados.
6. Componente Livewire `EvaluacionAspirantePaso` o actualización de `RegistroAspirante`.
7. Suite de pruebas en `tests/Feature/AsignacionExamenExclusionTest.php` y `tests/Feature/EvaluacionPsicometricaTest.php`.

---

## 8. Implementación
1. **Instalación de Filament v5**:
   - Integrado en el proyecto mediante Composer con compatibilidad para Laravel 12 y PHP 8.2.
   - Configuración de dos paneles independientes:
     - Panel Directores EMS: `/director` (`DirectorPanelProvider`) con identidad visual institucional ITNN (Teal y Ámbar).
     - Panel Administración Central: `/admin` (`AdminPanelProvider`).
2. **Modelado DDL y Migración Psicométrica**:
   - Creación de la migración `2026_01_01_000012_crear_tablas_evaluaciones_psicometricas.php`.
   - Normalización de 6 tablas: `tipos_test_psicometrico`, `areas_vocacionales`, `reactivos_psicometricos`, `opciones_psicometricas`, `evaluaciones_aspirantes`, `respuestas_aspirantes_psi`.
   - Cero autoincrementales y cero ENUMs.
3. **Población Seeder Estandarizada (RIASEC y CI)**:
   - Registro de las 6 áreas universales RIASEC (Realista, Investigativo, Artístico, Social, Emprendedor, Convencional).
   - Ingesta de 18 reactivos vocacionales balanceados con escala Likert y 6 reactivos de lógica no verbal.
4. **Mapeo de Usuario hacia `cuentas_acceso`**:
   - El modelo `User` hereda de `Authenticatable` e implementa `FilamentUser` con mapeo a la tabla `cuentas_acceso`.
   - Clave primaria natural `curp`, contraseñas con hash Bcrypt y autorización por rol (`DIR_PLANT`, `ADM`, `COORD`).
5. **Recurso Filament para Directores de Plantel EMS**:
   - `InscripcionDirectorResource`: Aislamiento estricto de aspirantes por el plantel adscrito del director (`clave_plantel_asignada`).
   - Acciones de validación (`CONF`), observación (`OBS`) y ensamble de exámenes con exclusión.
   - Widget de métricas `DirectorPlantelStatsWidget`.
6. **Servicios de Dominio**:
   - `EvaluacionPsicometricaService`: Diagnóstico RIASEC objetivo y percentil de CI sin sesgo hacia carreras ITNN específicas.
   - `AsignadorExamenService`: Ensamble de exámenes con filtro de exclusión por plantel autor (`clave_plantel_autor != clave_plantel_alumno`) y segmentación por subsistema.
7. **Componente Livewire para Aspirantes**:
   - `EvaluacionPsicometricaAspirante`: Flujo de evaluación accesible en `/evaluacion-vocacional/{folio}` y vinculado al éxito del registro.

---

## 9. Pruebas
Se crearon y ejecutaron con éxito 3 suites de pruebas automatizadas:
* `tests/Feature/AsignacionExamenExclusionTest.php`:
  - `test_asignador_cumple_estrictamente_regla_de_exclusion_por_plantel`: Cero reactivos del plantel del alumno asignados. **PASÓ**
  - `test_asignador_filtra_por_subsistema_del_alumno`: Cumplimiento de subsistema (DGETI). **PASÓ**
* `tests/Feature/EvaluacionPsicometricaTest.php`:
  - `test_catalogo_riasec_contiene_las_seis_areas_universales_neutrales`: 6 dimensiones RIASEC activas y test IQ opcional. **PASÓ**
  - `test_evaluacion_vocacional_calcula_perfil_riasec_neutral`: Diagnóstico objetivo sin inducción a carreras ITNN. **PASÓ**
  - `test_evaluacion_iq_opcional_calcula_percentil_y_clasificacion`: Medición de CI lógico no verbal. **PASÓ**
* `tests/Feature/DirectorPanelFilamentTest.php`:
  - `test_director_resuelve_su_plantel_adscrito_correctamente`: Resolución del plantel en `historial_directores_plantel`. **PASÓ**
  - `test_recurso_director_aplica_filtro_estricto_por_plantel`: Aislamiento de datos en la query del panel. **PASÓ**

Resultado general de las suites: **19 tests pasados (157 aserciones, 0 errores)**.

---

## 10. Riesgos
- **Riesgo**: Insuficiencia de reactivos aprobados de otros planteles en convocatorias tempranas.  
  **Mitigación**: `AsignadorExamenService` verifica la disponibilidad del banco y toma los reactivos transversales aprobados garantizando siempre que ninguno pertenezca al plantel del alumno.
- **Riesgo**: Deserción durante el test vocacional si es demasiado extenso.  
  **Mitigación**: Instrumento optimizado a 18 reactivos Likert intuitivos con respuesta en un solo clic y separación clara del test de CI opcional.

---

## 11. Siguiente Paso
Proceder con la implementación de la sala virtual de aplicación del examen cronometrado para el alumno (interfaz reactiva Livewire con temporizador sincronizado por servidor/Redis, navegación entre reactivos y bloqueo de opciones al concluir el tiempo).

