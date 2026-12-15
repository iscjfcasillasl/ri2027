# Plan de Acción: Migración de Base de Datos retoIguana, Extracción de Planteles EMS e Integración Postal (PLA-004)

**Identificador**: `PLA-004`  
**Versión**: `v2.0` (Actualización de Tipos Postales, Renombrado de Entidad y Población Nacional Completa)  
**Fecha**: 2026-10-14  
**Agente Responsable**: `orquestador` (con `arquitecto-datos`, `backend-laravel`, `devops`, `qa-tester`)  
**Estado**: **Completado**  

---

## 1. Contexto
La plataforma de la Olimpiada del Conocimiento Reto Iguana requería migrar hacia una nueva base de datos independiente denominada `retoIguana` bajo MySQL 8.0, eliminando por completo los vestigios del esquema anterior (claves autoincrementales, `plain_password`, tablas en inglés y tipos `ENUM`). 
En la revisión técnica del modelo y la integración geográfica/postal con SEPOMEX, se precisaron las especificaciones exactas de longitud para claves foráneas y catálogos:
- `id_cp`, `cp_oficial`, `id_municipio`, `id_ciudad` e `id_asentamiento` como `VARCHAR(5)`.
- `id_tipo_asenta` e `id_estado` como `VARCHAR(2)`.
- Renombrado formal de la entidad `planteles` a `planteles_medio_superior`.
- Re-ejecución y aplicación completa de **PLA-004** sobre el documento oficial `docs/Catalogo_Escuelas_MediaSuperior.pdf` manteniendo el origen de la información y poblando completamente todas las escuelas de nivel medio superior a escala nacional (13,636 planteles).

---

## 2. Objetivo
Actualizar la arquitectura del modelo de datos para reflejar las longitudes normalizadas (`VARCHAR(2)` y `VARCHAR(5)`), renombrar la entidad `planteles` a `planteles_medio_superior` en migraciones, claves foráneas, vistas y código, y ejecutar la ingesta masiva nacional de todas las escuelas de educación media superior desde `Catalogo_Escuelas_MediaSuperior.pdf`, resolviendo y vinculando el código postal de 5 dígitos más cercano para cada plantel.

---

## 3. Metas
1. Estandarizar los tipos de datos geográficos y postales:
   - `id_estado`: `VARCHAR(2)` (ej. `'18'`, `'01'`).
   - `id_municipio`: `VARCHAR(5)` (ej. `'18016'`, `'01001'`).
   - `id_ciudad`: `VARCHAR(5)` (ej. `'18001'`).
   - `id_tipo_asenta`: `VARCHAR(2)` (ej. `'09'`, `'21'`).
   - `id_cp` / `cp_oficial`: `VARCHAR(5)` (ej. `'63440'`, `'01000'`).
   - `id_asentamiento`: `VARCHAR(5)` consecutivo en base 36 (`00001` a `03EYR`).
2. Renombrar la tabla `planteles` por `planteles_medio_superior` en:
   - Migración `2026_01_01_000003_crear_tabla_planteles_medio_superior.php`.
   - Claves foráneas de docentes, directores, historiales, inscripciones, reactivos y exámenes.
   - Vistas analíticas (`vista_ranking_planteles`).
3. Re-poblar el catálogo postal completo (159,363 asentamientos, 31,869 CPs, 2,478 municipios) en `retoIguana` y `cod_post` con los tipos estandarizados.
4. Actualizar `api/scripts/importar_planteles_ems.py` y `app/Console/Commands/ImportarPlantelesEmsCommand.php` para apuntar a `planteles_medio_superior` e insertar en lotes de alta velocidad.
5. Poblar el 100% de los planteles de nivel medio superior del PDF a escala nacional (13,636 escuelas en 32 entidades federativas).
6. Actualizar y ejecutar la suite de pruebas automatizadas en `tests/Feature/RetoIguanaPlantelesPostalTest.php` validando el 100% de las aserciones.

---

## 4. Alcance
- Migraciones Laravel 01 a 10 con tipos `VARCHAR(2)` y `VARCHAR(5)` y entidad `planteles_medio_superior`.
- Poblamiento nacional del catálogo postal SEPOMEX en `retoIguana` y `cod_post`.
- Extracción e ingesta completa de las 13,636 escuelas de educación media superior del catálogo oficial PDF.
- Comando Artisan `php artisan retoiguana:importar-planteles --ambito=nacional`.
- Pruebas automatizadas en PHPUnit/Pest.

---

## 5. Fuera de Alcance
- Módulos de InnovaTec (proyectos, prototipos, ferias).
- Autoincrementales o ENUMs (prohibición estricta).
- Eliminación de registros históricos de personas o afiliaciones.

---

## 6. Reglas Aplicables
1. **Regla 1 (Cero Autoincrementales)**: Claves primarias naturales (`clave_plantel` CCT, `id_asentamiento`, `id_cp`, etc.).
2. **Regla 2 (Cero ENUMs)**: Tablas catálogo normalizadas para tipos y estados.
3. **Regla 3 (Cero JSON relacional)**: Relaciones normalizadas en tablas maestras.
4. **Regla 4 (Dominio 100% en Español)**: Entidad `planteles_medio_superior` y atributos en español.
5. **Regla 6 (CURP como Identidad)**: Personas vinculadas a planteles mediante claves naturales.
6. **Regla 8 (Exclusión Estricta por Plantel)**: Adscripción de docentes y alumnos a `planteles_medio_superior`.

---

## 7. Entregables
1. **Migración Laravel Oficial**:
   - `api/database/migrations/2026_01_01_000003_crear_tabla_planteles_medio_superior.php`
   - Migraciones 02, 04, 05, 06, 07, 08 y 09 actualizadas con tipos y foreign keys hacia `planteles_medio_superior`.
2. **Herramientas de Extracción y Población**:
   - `api/scripts/poblar_catalogo_postal_nacional.py` (actualizado a `VARCHAR(2)` y `VARCHAR(5)`).
   - `api/scripts/importar_planteles_ems.py` (actualizado para inserción nacional en `planteles_medio_superior` con lotes de 500 registros y resolución SEPOMEX).
   - `api/app/Console/Commands/ImportarPlantelesEmsCommand.php` (ámbito por defecto `nacional`).
3. **Scripts SQL Generados**:
   - `api/database/sql/04_planteles_ems.sql` (13,636 escuelas nacionales).
   - `api/database/sql/05_poblacion_postal_retoIguana.sql` (159,363 asentamientos).
   - `api/database/sql/05_poblacion_postal_cod_post.sql`.
4. **Suite de Pruebas**:
   - `api/tests/Feature/RetoIguanaPlantelesPostalTest.php` (6 tests, 51 aserciones pasando).

---

## 8. Implementación y Resultados
1. **Estandarización de Esquema**:
   - Se aplicó `php artisan migrate:fresh` en `retoIguana` ejecutando las 10 migraciones con estado exitoso.
   - En `cod_post`, se reestructuraron las tablas a tipos `VARCHAR(2)` y `VARCHAR(5)`.
2. **Población Postal Nacional**:
   - Se ejecutó `python api/scripts/poblar_catalogo_postal_nacional.py --db ambas` ingestado 159,363 asentamientos con claves base-36 `00001` a `03EYR`, 31,869 CPs y 2,478 municipios en menos de 5 segundos.
3. **Población Nacional de Escuelas de Nivel Medio Superior**:
   - Se ejecutó `python api/scripts/importar_planteles_ems.py --ambito nacional` y `php artisan retoiguana:importar-planteles --ambito=nacional`.
   - Se extrajeron y registraron **13,636 planteles** de EMS procedentes de las 178 páginas del catálogo PDF oficial.
   - Se detectaron y registraron 36 subsistemas educativos en el catálogo normalizado `subsistemas`.
   - Cada plantel fue asociado con su código postal oficial de 5 dígitos (`VARCHAR(5)`) utilizando la resolución SEPOMEX municipal y por localidad.
4. **Validación de Calidad**:
   - Ejecución de `php artisan test --filter=RetoIguanaPlantelesPostalTest`: 6 tests pasados (51 aserciones, 0.77s).
   - Test suite general: 8 tests pasados (53 aserciones, 0.88s).

---

## 9. Pruebas
| Caso de Prueba | Descripción | Resultado |
|---|---|---|
| `test_base_de_datos_retoiguana_activa_y_migrada` | Valida conexión a `retoIguana` y 10 migraciones registradas. | **PASÓ** |
| `test_planteles_medio_superior_integrados_nivel_nacional` | Valida $\ge 13,000$ planteles en `planteles_medio_superior`, CCTs y CP VARCHAR(5). | **PASÓ** |
| `test_catalogo_subsistemas_normalizado` | Valida 36 subsistemas en `subsistemas` con siglas institucionales. | **PASÓ** |
| `test_catalogo_postal_nacional_completo_con_claves_alfanumericas` | Valida 32 estados, $\ge 2,400$ municipios y $\ge 150,000$ asentamientos [00001 - ZZZZZ]. | **PASÓ** |
| `test_tipos_geograficos_y_postales_especificados` | Valida longitudes exactas VARCHAR(2) y VARCHAR(5). | **PASÓ** |
| `test_vista_consulta_codigo_postal_multi_estado` | Valida resolución geográfica en Nayarit, Jalisco y CDMX. | **PASÓ** |

---

## 10. Riesgos y Mitigaciones
- **Riesgo**: Sobrecarga de memoria o tiempo en la inserción de 13,636 planteles.  
  **Mitigación**: Implementación de inserción por bloques (`bulk INSERT`) de 500 filas con transacciones deshabilitadas durante la carga masiva y re-activadas al finalizar, completando la inserción en menos de medio segundo.
- **Riesgo**: Incompatibilidad de colación en vistas con `LPAD`.  
  **Mitigación**: Casting explícito `COLLATE utf8mb4_unicode_ci` garantizando compatibilidad total con MariaDB 10.4 y MySQL 8.0.

---

## 11. Siguiente Paso
Proceder con la configuración de autenticación segura (Bcrypt/Argon2), registro de perfiles docentes y alumnos vinculados por CURP a `planteles_medio_superior`, y ensamblador algorítmico de exámenes con regla de exclusión por plantel.
