# Plan de Acción Técnico - Versión 1.0 (PLA-003)

* **Código de Plan**: `PLA-003`
* **Versión de Instrucciones**: `v1.0`
* **Fecha de Emisión**: 2026-10-14
* **Agente Responsable**: `orquestador` (Coordinando a `arquitecto-datos`, `seguridad`, `backend-laravel`)
* **Estado**: **Completado**

---

## 1. Contexto
A medida que la plataforma Reto Iguana ITNN evoluciona, se identificaron tres necesidades críticas para la estandarización y robustez técnica:
1. **Documentación de la Evolución Histórica**: Formalizar el paso desde el prototipo inicial en inglés con deudas técnicas (claves autoincrementales, `plain_password`, `questions_data` en JSON) hasta el modelo actual relacional normalizado con identidad por CURP.
2. **Nomenclaturas Descriptivas Cortas**: Evitar claves naturales excesivamente extensas o difíciles de indexar (como `DOCENTE_EVALUADOR` o `SUB_CBTA`), estandarizándolas a nomenclaturas descriptivas y compactas (`DOC_EVAL`, `CBTA`, `MAT`, `FIS`, `PROG`, `EVAL`, `FAS_1`, etc.).
3. **Integración Geográfica y Consulta Postal**: Incorporar la base de datos geográfica de códigos postales `cod_post` (alojada en el MySQL local) dentro de `ciencias_basicas` y habilitar una vista oficial (`vista_consulta_codigo_postal`) enriquecida con los planteles y municipios EMS del norte de Nayarit (Acaponeta, Rosamorada, Ruiz, Tecuala, San Blas, Tuxpan, Tepic).

---

## 2. Objetivo
Documentar la trayectoria y evolución histórica del sistema, estandarizar las claves naturales de los catálogos en nomenclaturas descriptivas cortas, e importar e integrar en `ciencias_basicas` las tablas de códigos postales de `cod_post`, creando la vista de consulta optimizada `vista_consulta_codigo_postal`.

---

## 3. Metas e Indicadores de Éxito

| Meta | Indicador |
|---|---|
| Documentación Histórica | 100% de eras y decisiones registradas en `docs/evolucion_historica.md` |
| Nomenclaturas Descriptivas Cortas | 100% de catálogos iniciales estandarizados con códigos cortos y claros |
| Integración de Base de Datos Postal | 100% de tablas geográficas (`geo_estados`, `geo_municipios`, `codigos_postales`, etc.) importadas en `ciencias_basicas` |
| Cobertura Regional EMS ITNN | Municipios y códigos postales de Nayarit incorporados y asociados |
| Vista de Consulta Postal | Vista `vista_consulta_codigo_postal` operativa con tiempo de respuesta $< 50$ ms |
| Registro en Bitácora | Registro fundamental en `planes/bitacora.md` |

---

## 4. Alcance
1. Redacción y publicación de [docs/evolucion_historica.md](file:///c:/xampp/htdocs/ciencias-basicas/docs/evolucion_historica.md).
2. Actualización de catálogos DDL con códigos cortos en [02_catalogos_iniciales.sql](file:///c:/xampp/htdocs/ciencias-basicas/api/database/sql/02_catalogos_iniciales.sql) y [01_modelo_retoiguana_ddl.sql](file:///c:/xampp/htdocs/ciencias-basicas/api/database/sql/01_modelo_retoiguana_ddl.sql).
3. Creación y ejecución del script [api/database/sql/03_integracion_cod_post_vistas.sql](file:///c:/xampp/htdocs/ciencias-basicas/api/database/sql/03_integracion_cod_post_vistas.sql).
4. Verificación de `vista_consulta_codigo_postal` en la base de datos `ciencias_basicas`.

---

## 5. Fuera de Alcance
* Modificaciones a servicios de georreferenciación externos o APIs de mapas (Google Maps).
* Módulos de InnovaTec.

---

## 6. Reglas Aplicables
* **Cero Claves Autoincrementales en Dominio de Negocio**: Códigos primarios naturales cortos (`ADM`, `CBTA`, `MAT`).
* **Cero ENUMs**: Normalización en catálogos.
* **Segregación y Alcance Exclusivo Reto Iguana**.

---

## 7. Entregables
1. **Documento Histórico**: [docs/evolucion_historica.md](file:///c:/xampp/htdocs/ciencias-basicas/docs/evolucion_historica.md).
2. **Catálogos Estandarizados**: [api/database/sql/02_catalogos_iniciales.sql](file:///c:/xampp/htdocs/ciencias-basicas/api/database/sql/02_catalogos_iniciales.sql).
3. **DDL Actualizado**: [api/database/sql/01_modelo_retoiguana_ddl.sql](file:///c:/xampp/htdocs/ciencias-basicas/api/database/sql/01_modelo_retoiguana_ddl.sql).
4. **Script de Integración Postal**: [api/database/sql/03_integracion_cod_post_vistas.sql](file:///c:/xampp/htdocs/ciencias-basicas/api/database/sql/03_integracion_cod_post_vistas.sql).
5. **Vista en Producción**: `ciencias_basicas.vista_consulta_codigo_postal`.
6. **Bitácora Actualizada**: [planes/bitacora.md](file:///c:/xampp/htdocs/ciencias-basicas/planes/bitacora.md).

---

## 8. Fases de Implementación

### Fase 1: Documentación Histórica (`orquestador` + `analista-funcional`)
* [x] Redactar `docs/evolucion_historica.md` describiendo las cuatro eras arquitectónicas del sistema.

### Fase 2: Estandarización de Nomenclaturas Cortas (`arquitecto-datos`)
* [x] Normalizar claves a identificadores descriptivos cortos:
  * Roles: `ADM`, `COORD`, `DOC_EVAL`, `DIR_PLANT`, `ALUM`.
  * Subsistemas: `CBTA`, `CECYTE`, `COBAEN`, `CBTIS`, `CONALEP`, `PREPA`.
  * Ejes: `MAT`, `FIS`, `QUI`, `BIO`, `ADM`.
  * Estados Examen: `PROG`, `INIC`, `ENTR`, `EVAL`, `EXPI`.
  * Tipos Pregunta: `OPC_UNI`, `OPC_MUL`, `ABI_JUS`.
  * Fases: `FAS_1`, `FAS_2`.
  * Premios: `PAS_DIR`, `BEC_100`, `BEC_50`, `REC_MER`.

### Fase 3: Integración de `cod_post` y Vista Postal (`arquitecto-datos`)
* [x] Generar `03_integracion_cod_post_vistas.sql` con la estructura de `geo_estados`, `geo_municipios`, `geo_ciudades`, `geo_tipos_asentamiento`, `codigos_postales` y `asentamientos`.
* [x] Importar registros desde `cod_post` e insertar datos regionales de Nayarit (Acaponeta, Ruiz, Tecuala, Rosamorada, etc.).
* [x] Crear vista optimizada `vista_consulta_codigo_postal`.
* [x] Ejecutar script en la base de datos local `ciencias_basicas`.

---

## 9. Pruebas y Criterios de Aceptación
1. **Prueba de Consulta por Código Postal**:
   ```sql
   SELECT * FROM vista_consulta_codigo_postal WHERE codigo_postal = '63440';
   ```
   *Resultado*: Retorna asentamientos de Acaponeta Centro e Infonavit vinculados a Nayarit.
2. **Prueba de Cobertura**:
   *Resultado*: 2,735 registros postales integrados en `ciencias_basicas`.
3. **Prueba de Consistencia de Claves Cortas**:
   *Resultado*: Todos los catálogos en `02_catalogos_iniciales.sql` usan nomenclaturas cortas sin pérdidas de significado.

---

## 10. Riesgos y Mitigaciones
* **Riesgo**: Colisión de IDs enteros en `cod_post`.
* **Mitigación**: Los IDs geográficos provienen del estándar SEPOMEX/INEGI; en el dominio de negocio las relaciones se indexan por código postal de 5 dígitos y municipio.

---

## 11. Siguiente Paso
El **Agente Orquestador** coordinará al agente **`backend-laravel`** para generar el controlador y endpoint API `GET /api/geo/codigo-postal/{cp}` que consuma directamente la `vista_consulta_codigo_postal` para autocompletar la dirección de alumnos y planteles en las vistas de Livewire y Filament.
