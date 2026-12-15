# Plan de Acción: Población Integral del Catálogo Postal Nacional con Claves Alfanuméricas Consecutivas [00001 - ZZZZZ] (PLA-005)

**Identificador**: `PLA-005`  
**Versión**: `v1.0`  
**Fecha**: 2026-10-14  
**Agente Responsable**: `orquestador` (con `arquitecto-datos`, `backend-laravel`, `devops`, `qa-tester`)  
**Estado**: **Completado**  

---

## 1. Contexto
La plataforma Reto Iguana ITNN requería poblar íntegramente el universo geográfico y postal de México a partir del catálogo oficial de Correos de México (SEPOMEX) provisto en `docs/CPdescargaxls/CPdescarga.xls` y su homólogo texto `docs/CPdescargatxt/CPdescarga.txt` (159,363 registros de asentamientos). Se estipuló que el identificador `id_asentamiento` de cada asentamiento debe ser una clave alfanumérica de 5 caracteres generada autoconsecutivamente en orden ascendente estricto en el rango `[00001 - ZZZZZ]`. Asimismo, el proceso debía reutilizar las claves primarias ya existentes de estados, municipios, ciudades y tipos de asentamiento para preservar la consistencia relacional e historiales previos, poblando de manera sincronizada tanto la base de datos auxiliar `cod_post` como la base de datos núcleo `retoIguana` y habilitando sus respectivas vistas de consulta.

---

## 2. Objetivo
Diseñar, implementar y ejecutar las herramientas de extracción, normalización e ingesta masiva que lean el catálogo SEPOMEX (`CPdescarga.txt` / `CPdescarga.xls`), asignen identificadores alfanuméricos en base 36 `[00001 - ZZZZZ]` para los 159,363 asentamientos, reutilicen catálogos existentes, generen scripts SQL optimizados con control de transacciones y ejecuten la carga masiva en las bases de datos `retoIguana` y `cod_post`, proveyendo tanto un script CLI en Python como un comando Artisan oficial en Laravel (`retoiguana:poblar-codigos-postales`).

---

## 3. Metas
1. Modificar la definición de `asentamientos.id_asentamiento` a `VARCHAR(5)` en `retoIguana` y `cod_post` para dar soporte a claves alfanuméricas `[00001 - ZZZZZ]`.
2. Actualizar la migración oficial de Laravel `2026_01_01_000002_crear_tablas_geografia_cod_post.php` reflejando el tipo `string('id_asentamiento', 5)`.
3. Desarrollar la herramienta de extracción e ingesta masiva `api/scripts/poblar_catalogo_postal_nacional.py` con soporte para lectura de `CPdescarga.txt` y `CPdescarga.xls` (vía `xlrd`), mapeo y reutilización de claves preexistentes y generador secuencial en base 36.
4. Generar los scripts SQL masivos `api/database/sql/05_poblacion_postal_retoiguana.sql` y `05_poblacion_postal_cod_post.sql`.
5. Ejecutar la ingesta masiva poblando los 32 estados, 2,478+ municipios, 660+ ciudades, 25 tipos de asentamiento, 31,875 códigos postales y 159,363 asentamientos en ambas bases de datos.
6. Actualizar las vistas `vista_consulta_codigo_postal` (en `retoIguana` y `cod_post`) y `vista_sepomex` (en `cod_post`) con compatibilidad de cotejamiento `utf8mb4_unicode_ci`.
7. Crear el comando oficial de Laravel `php artisan retoiguana:poblar-codigos-postales`.
8. Implementar pruebas automatizadas en `RetoIguanaPlantelesPostalTest.php` certificando la cobertura nacional, formato alfanumérico y consultas multi-estado.

---

## 4. Alcance
- **Dataset de Entrada**: 159,363 filas del Catálogo Nacional de Códigos Postales de SEPOMEX (`docs/CPdescargatxt/CPdescarga.txt` y `docs/CPdescargaxls/CPdescarga.xls`).
- **Esquema Relacional Geográfico**:
  - `geo_estados` / `estados`: 32 entidades federativas.
  - `geo_municipios` / `municipios`: 2,478+ municipios con claves compuestas `(id_estado * 1000 + cve_mnpio)`.
  - `geo_ciudades` / `ciudades`: 660+ localidades urbanas.
  - `geo_tipos_asentamiento` / `tipos_asentamiento`: 25 tipos normalizados (Colonia, Barrio, Pueblo, Ejido, etc.).
  - `codigos_postales`: 31,875 códigos postales oficiales.
  - `asentamientos`: 159,363 registros indexados con claves alfanuméricas consecutivas ascendentes de 5 caracteres (`00001` a `03EYR`).
- **Bases de Datos Afectadas**: `retoIguana` y `cod_post`.
- **Vistas**: `vista_consulta_codigo_postal` y `vista_sepomex`.

---

## 5. Fuera de Alcance
- Modificación de registros de aspirantes o reactivos ya creados.
- Geocodificación por coordenadas GPS (latitud/longitud) de asentamientos.
- Inclusión de módulos de InnovaTec.

---

## 6. Reglas Aplicables
1. **Regla 1 (Cero Autoincrementales)**: `id_asentamiento` se modela como clave primaria alfanumérica determinística `[00001 - ZZZZZ]` sin `AUTO_INCREMENT`.
2. **Regla 2 (Cero ENUMs)**: Estados y tipos de asentamiento desacoplados en catálogos normalizados.
3. **Regla 4 (Dominio en Español)**: Entidades, atributos y vistas enteramente en español.
4. **Reutilización de Claves**: Pre-carga y preservación de claves existentes (ej. Nayarit = 18, Querétaro = 22, Colonia = 9, Fraccionamiento = 21, Barrio = 2).

---

## 7. Entregables
1. **Herramienta de Extracción y Población**: [`api/scripts/poblar_catalogo_postal_nacional.py`](file:///c:/xampp/htdocs/ciencias-basicas/api/scripts/poblar_catalogo_postal_nacional.py).
2. **Comando Artisan**: [`api/app/Console/Commands/PoblarCatalogoPostalCommand.php`](file:///c:/xampp/htdocs/ciencias-basicas/api/app/Console/Commands/PoblarCatalogoPostalCommand.php).
3. **Scripts SQL Generados**:
   - [`api/database/sql/05_poblacion_postal_retoiguana.sql`](file:///c:/xampp/htdocs/ciencias-basicas/api/database/sql/05_poblacion_postal_retoiguana.sql) (9.30 MB).
   - [`api/database/sql/05_poblacion_postal_cod_post.sql`](file:///c:/xampp/htdocs/ciencias-basicas/api/database/sql/05_poblacion_postal_cod_post.sql) (9.30 MB).
4. **Migración Actualizada**: [`api/database/migrations/2026_01_01_000002_crear_tablas_geografia_cod_post.php`](file:///c:/xampp/htdocs/ciencias-basicas/api/database/migrations/2026_01_01_000002_crear_tablas_geografia_cod_post.php).
5. **Vistas Actualizadas**: `vista_consulta_codigo_postal` en ambas bases de datos.
6. **Suite de Pruebas**: [`api/tests/Feature/RetoIguanaPlantelesPostalTest.php`](file:///c:/xampp/htdocs/ciencias-basicas/api/tests/Feature/RetoIguanaPlantelesPostalTest.php).

---

## 8. Implementación
1. **Estructura Alfanumérica en MySQL**:
   - Modificación DDL de `asentamientos.id_asentamiento` a `VARCHAR(5)` con cotejamiento `utf8mb4_unicode_ci`.
2. **Generador Consecutivo Base 36**:
   - Función `int_to_base36(n, 5)` que mapea los enteros `1` a `159,363` en el espacio lexicográfico `[00001 - ZZZZZ]` (`00001`, `00002`, ..., `0000Z`, `00010`, ..., `03EYR`).
3. **Algoritmo de Reutilización de Claves**:
   - Consulta previa de catálogos existentes en MySQL (`estados`, `municipios`, `ciudades`, `tipos_asentamiento`).
   - Mapeo por texto normalizado (sin acentos, mayúsculas) para enlazar claves existentes antes de asignar nuevos identificadores.
4. **Lotes de Inserción y Control de Memoria**:
   - Inserción multi-fila en bloques de 2,500 asentamientos con `COMMIT` periódico cada 10,000 registros para evitar el desbordamiento del buffer pool de MariaDB/MySQL (16 MB por defecto en XAMPP).
5. **Vistas con Collation Homogéneo**:
   - Aplicación explícita de `CAST(LPAD(cp.cp_oficial, 5, '0') AS CHAR(5)) COLLATE utf8mb4_unicode_ci` y `SET collation_connection = 'utf8mb4_unicode_ci';` para prevenir el error `1267 Illegal mix of collations` en consultas WHERE complejas de Laravel.

---

## 9. Pruebas
1. **Conteo en Base de Datos**:
   - `retoIguana.asentamientos`: 159,363 registros.
   - `cod_post.asentamientos`: 159,363 registros.
   - `retoIguana.geo_estados`: 32 estados.
   - `retoIguana.geo_municipios`: 2,486 municipios.
2. **Verificación de Claves Alfanuméricas**:
   - Primer registro: `00001` (San Ángel, Álvaro Obregón, CDMX).
   - Guadalajara Centro: `01C93` (CP 44100).
   - Tepic Centro: `01X8N` (CP 63000).
   - Último registro: `03EYR` (Zacatecas).
3. **Pruebas Automatizadas (PHPUnit/Pest)**:
   - Ejecución: `php artisan test`
   - Resultado: 8 tests pasados, 40 aserciones exitosas en 0.70 segundos.

---

## 10. Riesgos
1. **Agotamiento de Buffer Pool en Inserciones Masivas**: Inserciones masivas sin commits intermedios pueden agotar el buffer pool de InnoDB en entornos XAMPP limitados (16M).  
   *Mitigación*: Implementación de commits incrementales cada 10,000 registros y control estricto de autocommit.
2. **Colisiones de Collation entre Tablas y Vistas**: Diferencias entre `utf8mb4_unicode_ci` y `utf8mb4_general_ci` en campos calculados (`LPAD`).  
   *Mitigación*: Se forzó el collation `utf8mb4_unicode_ci` a nivel de columna calculada en la vista.

---

## 11. Siguiente Paso
Continuar con la construcción de los modelos Eloquent en Laravel con soporte de claves naturales y alfanuméricas, y el ensamblado de los paneles administrativos de Filament para la gestión de aspirantes, planteles y el simulador de examen cronometrado de Reto Iguana.
