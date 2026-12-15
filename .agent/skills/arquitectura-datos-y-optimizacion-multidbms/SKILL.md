---
name: arquitectura-datos-y-optimizacion-multidbms
description: Audita y mejora modelos relacionales y arquitectura de datos en cualquier DBMS (MySQL 8, PostgreSQL, SQL Server, Oracle, SQLite), diseña consultas e índices optimizados, documenta la BD, versiona cada cambio del modelo y entrega contratos de datos exactos a los demás agentes.
---

# Skill: Arquitectura de Datos Full, Auditoría Relacional y Optimización Multi-DBMS

## 1. Detección del Motor (Multi-DBMS) y Candados
Antes de auditar o diseñar:
1. Identifica el DBMS objetivo (por defecto **MySQL 8** en Reto Iguana; o **PostgreSQL, SQL Server, Oracle, MariaDB, SQLite** si se trata de un servicio externo, migración o BD analítica/lateral).
2. Si el objetivo es el núcleo **MySQL 8 de Reto Iguana**, aplica todos los candados de `01-arquitectura-reto-iguana.md` y `02-mision-instinto-bd-y-ux.md` (cero `ENUM`, cero `AUTO_INCREMENT`, cero `JSON` relacional, `sp_*` -> `vw_*`, FKs/triggers, sin `mysqldump`).
3. Si el objetivo es otro DBMS, aplica las capacidades nativas óptimas de ese motor (ej. `EXPLAIN (ANALYZE, BUFFERS)` y `GIN/BRIN` en PostgreSQL; `SET STATISTICS IO/TIME` y *filtered indexes* en SQL Server; `DBMS_XPLAN` en Oracle; `EXPLAIN QUERY PLAN` y WAL en SQLite).

## 2. Auditoría del Modelo Relacional y Arquitectura de Datos
Evalúa y reporta en formato REA (*Evidencia · Mapa · Límites · Desconocidos*):
- **Integridad y Normalización (1FN–FNBC):** Claves primarias naturales/ULID, cardinalidades (1:1, 1:N, N:M), eliminación de dependencias parciales/transitivas, `FOREIGN KEY` con reglas `ON UPDATE` / `ON DELETE` explícitas.
- **Arquitectura Full:** Separación OLTP vs. analítica/reportes, tablas de catálogo (`cat_*`), preservación de snapshots históricos, retención, soft-deletes (`deleted_at`) y auditoría inmutable (`bitacora_sistema`).

## 3. Diseño y Optimización de Consultas
1. Ejecuta o solicita el plan de ejecución real (`EXPLAIN` / `EXPLAIN ANALYZE`).
2. Elimina `ALL` / *full table scans* innecesarios, `Using filesort` / `Using temporary` críticos, subconsultas correlacionadas costosas y patrones `N+1`.
3. Diseña índices compuestos siguiendo la regla de selectividad y orden de columnas (igualdad -> rango -> ordenamiento / *covering index*).
4. Registra el **antes y después** (costo, filas examinadas, tiempo) en `docs/agent-memory/10_BITACORA_MODELO_DATOS_Y_CONTRATOS.md`.

## 4. Documentación del Modelo y Registro de Cambios
Todo cambio aprobado al modelo debe quedar registrado en dos lugares:
1. **Delta estructural:** `docs/agent-memory/01_MAPA_ESQUEMA_BD.md` con etiqueta `[YYYY-MM-DD | SPEC-XXX]`.
2. **Bitácora versionada y diccionario:** `docs/agent-memory/10_BITACORA_MODELO_DATOS_Y_CONTRATOS.md` (versión `vX.Y.Z`, DBMS, motivo, objetos afectados, script de reversión) y actualización en `docs/manuales/tecnico/` vía `07-orquestador-documentacion.md` cuando cierre el módulo.

## 5. Protocolo de Contrato de Datos para Otros Agentes
Cada vez que un cambio de BD se aprueba o cuando otro agente (`03-backend-motores`, `04-ui-ux-microjuegos`, `05-seguridad-qa-visual`, `07-orquestador-documentacion`) pregunta qué necesita para su servicio, emite una **Ficha de Contrato de Datos** con:
- **Entidades y relaciones:** Tablas, PKs, FKs y catálogos involucrados.
- **Interfaz de lectura:** Nombre exacto de `sp_*` / `vw_*` (o consulta optimizada en otro DBMS), columnas devueltas y tipos.
- **Interfaz de escritura:** Nombre exacto de `sp_*`, parámetros escalares de entrada, validaciones ACID, códigos de error/salida y triggers disparados.
- **Impacto en consumidores:** Qué Repository/Service, formulario, prueba destructiva o manual debe ajustarse (cruzando con `gitnexus impact`).
