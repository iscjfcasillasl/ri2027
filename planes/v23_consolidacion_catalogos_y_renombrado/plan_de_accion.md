# Plan de Acción PLA-023: Consolidación de Entidades Duplicadas, Renombrado Normativo de Catálogos (cat_*) y Actualización de Capa SQL (Vistas, Funciones y Procedimientos)

## 1. Contexto
Durante la evolución y convergencia de las etapas previas del sistema Reto Iguana ITNN, se identificaron entidades con propósitos redundantes o de catálogo no homogeneizadas bajo una convención unívoca. En particular, coexistían tablas como `subsistemas` (con 42 registros nacionales) y `cat_subsistemas` (con 9 registros), `cronograma_convocatoria` (con los hitos oficiales del certamen) y `convocatoria_cronograma` (estructura 5NF), `bitacora_cambios_catalogos` y `bitacora_auditoria_sistema`, así como claves duplicadas en ejes temáticos (`MT1` y `MAT`). Adicionalmente, era imperativo consolidar bajo el estándar institucional el prefijo normativo `cat_*` para todas las entidades que fungen estrictamente como catálogo, conservando las estructuras y datos que abarcan la mayor cantidad de información y manteniendo compatibilidad transparente hacia las vistas (`vw_*`), funciones (`fn_*`), procedimientos almacenados (`sp_*`), disparadores (`trg_*`) y aplicaciones en Laravel 13, Livewire y Filament.

## 2. Objetivo
Auditar de manera integral la base de datos MySQL 8+ (`retoIguana`), eliminar y/o consolidar entidades duplicadas conservando la versión más completa y representativa de la información, renombrar todas las entidades de catálogo bajo la nomenclatura estándar `cat_*`, desplegar vistas de compatibilidad sin roturas en el código preexistente y sincronizar todas las vistas de negocio, funciones y procedimientos almacenados.

## 3. Metas
1. **Auditoría y Fusión de Subsistemas**: Migrar y fusionar íntegramente los 42 subsistemas nacionales de Educación Media Superior de `subsistemas` hacia `cat_subsistemas`, alcanzando 45 registros únicos canónicos, transformando la tabla previa en una vista de compatibilidad directa.
2. **Consolidación de Cronograma de Convocatorias**: Unificar los hitos oficiales y sincronizar atómicamente la tabla base `cronograma_convocatoria` (6 hitos oficiales) con la tabla 5NF `convocatoria_cronograma` mediante disparadores automáticos bidireccionales (`trg_cronograma_convocatoria_ai_sync`, `trg_cronograma_convocatoria_au_sync`).
3. **Consolidación de Auditoría Forense**: Concentrar toda la trazabilidad de auditoría de catálogos y sistema en `bitacora_auditoria_sistema` (con UUID v4, SHA-256 e inmutabilidad estricta), convirtiendo `bitacora_cambios_catalogos` en una vista de compatibilidad retroactiva.
4. **Depuración de Ejes Duplicados**: Consolidar la duplicidad de claves `MT1` / `MAT` en favor del código canónico `MAT` (Matemáticas), actualizando asignaturas, inscripciones y exámenes.
5. **Renombrado Sistemático de Catálogos (`cat_*`)**: Renombrar las tablas base de catálogo a `cat_generos`, `cat_roles`, `cat_estados_inscripcion`, `cat_estados_examen`, `cat_estados_reactivo`, `cat_estados_historial`, `cat_tipos_pregunta`, `cat_tipos_premio`, `cat_tipos_test_psicometrico`, `cat_areas_vocacionales`, `cat_ejes_conocimiento`, `cat_reglas_lineamientos`, `cat_tipos_actividad`, `cat_estados`, `cat_municipios`, `cat_ciudades` y `cat_tipos_asentamiento`.
6. **Vistas de Compatibilidad y Negocio**: Crear 22 vistas SQL de compatibilidad sin prefijo para garantizar cero regresiones en consultas legacy y actualizar vistas de negocio (`vw_convocatorias_resumen`, `vw_planteles_medio_superior_detalle`, `vw_preregistros_detalle`, `vista_ranking_planteles`, `vista_reactivos_criticos`).
7. **Actualización de Procedimientos, Funciones y Triggers**: Adecuar `sp_registrar_participante_reto`, `sp_actualizar_plantel_medio_superior`, `fn_generar_folio_compacto`, `fn_validar_curp` y disparadores para operar transparentemente con las entidades consolidadas.
8. **Validación Automatizada**: Construir y ejecutar suite de pruebas automatizadas con Pest/PHPUnit validando integridad referencial, vistas de compatibilidad y operaciones transaccionales.

## 4. Alcance
- Motor de base de datos MySQL 8+ (`retoIguana`), DDL de consolidación, vistas SQL, rutinas almacenadas, modelos Eloquent, servicios Livewire/Filament y suite de pruebas.

## 5. Fuera de Alcance
- Módulos de InnovaTec, ferias de proyectos o rúbricas de prototipos.

## 6. Reglas Aplicables
- Cero claves autoincrementales (`AUTO_INCREMENT`).
- Cero tipos `ENUM` en base de datos.
- Dominio 100% en español.
- Cero contraseñas en texto plano.
- Preservación histórica y reglas de exclusión por plantel.
- Desacoplamiento ORM y Zero-Trust Data Layer.

## 7. Entregables
1. Script SQL de consolidación y renombrado: `api/database/sql/consolidacion_catalogos_y_renombrado.sql`.
2. Script complementario de compatibilidad de vistas y datos: `scratch/aplicar_ajustes_compatibilidad.php`.
3. 22 vistas SQL de compatibilidad desplegadas en el motor de base de datos.
4. Triggers de sincronización atómica de cronograma y auditoría de catálogos.
5. Suite de pruebas automatizadas: `tests/Feature/ConsolidacionCatalogosRenombradoTest.php`.
6. Actualización y corrección de suites de prueba complementarias (`PanelEvaluadorYActivacionMfaTest.php`, `RegistroAspiranteAutocompletadoTest.php`).

## 8. Estado
**Completado** (100% verificado en base de datos `retoIguana`, 38 pruebas unitarias y de integración pasando con 255 aserciones exitosas y 0 fallos).
