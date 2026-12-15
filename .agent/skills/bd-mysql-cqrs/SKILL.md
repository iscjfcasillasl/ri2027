---
name: bd-mysql-cqrs
description: Diseña y evoluciona el esquema MySQL 8 de Reto Iguana sin dumps completos, garantizando cero ENUM, cero AUTO_INCREMENT, JSON solo en plantillas/pantalla, lecturas vía sp_* -> vw_*, escrituras vía sp_* y cascadas por FK/triggers.
---

# Skill: Evolución y Mantenimiento del Esquema MySQL 8 (CQRS)

## Protocolo para Modificar o Crear Entidades/Campos/Relaciones
1. **Lectura quirúrgica:** Consulta `docs/agent-memory/01_MAPA_ESQUEMA_BD.md` y únicamente los archivos SQL/migraciones de las tablas involucradas (nunca `mysqldump`).
2. **Validación de candados:**
   - ¿Usa ULID `CHAR(26)` o clave natural/compuesta? (Sin `AUTO_INCREMENT`; en `mi_l1_*`/`mi_l2_*`, cero `id`/`pk`/`uid`).
   - ¿Evita `ENUM` usando `cat_*`?
   - ¿Evita `JSON` relacional? (Permitido solo si es modelo de plantilla como reconocimientos/oficios o representación de pantalla).
   - ¿Las lecturas usan `sp_*` apuntando a `vw_*` optimizadas (`EXPLAIN`)?
   - ¿Las escrituras/ediciones pasan solo por `sp_*` ACID?
   - ¿Requiere `ON UPDATE CASCADE` o trigger de actualización en cascada / `bitacora_sistema`?
3. **Rastreo de cascada:** Lista qué `vw_*`, `sp_*`, triggers y código (cruzando con `gitnexus impact`) deben ajustarse por el cambio de campo, tipo de dato o relación.
4. **Cierre incremental:** Tras pasar pruebas destructivas, actualiza solo las filas afectadas en `01_MAPA_ESQUEMA_BD.md` con `[YYYY-MM-DD | SPEC-XXX]`.
