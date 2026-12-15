# Reto Iguana — Instrucciones Maestras (v4.3 Consolidada)

1. **Reglas Permanentes:** Obedece siempre `.agent/rules/00-orquestador-maestro.md`, `.agent/rules/01-arquitectura-reto-iguana.md` y (cuando el trabajo toque Misión Instinto L1/L2) `.agent/rules/02-mision-instinto-bd-y-ux.md`.
2. **Jerarquía de Verdad (en caso de conflicto):**
   1) Código fuente y esquema de BD reales (MySQL 8 o DBMS objetivo).
   2) Índice fresco de GitNexus (`gitnexus status`).
   3) Mapas Vivos en `docs/agent-memory/` (`01` a `04`, `09` y `10_BITACORA_MODELO_DATOS_Y_CONTRATOS.md`) y Manuales en `docs/manuales/`.
   4) Hindsight y carpeta `planes/` histórica.
3. **Arranque sin barrido:** Al abrir sesión lee únicamente `docs/agent-memory/00_SESION_ACTIVA.md`. Usa MCP `gitnexus` para código y los Mapas Vivos para BD, Contratos de Datos, RBAC y Sistema de Diseño.
4. **Activación Bajo Demanda (Cero Sobrecarga):** Cada uno de los 12 agentes (`.agent/agents/`) y 13 skills se activa **solo cuando su disparador aplica** (mejora de instrucciones, arquitectura/auditoría de datos multi-DBMS, ejecución técnica, diseño/ergonomía UI, tuning/relevo, validación contra documentación o generación de manuales).
5. **Corazón del Sistema (BD y Arquitectura de Datos):** En el núcleo MySQL 8 de Reto Iguana: cero `ENUM` (usar `cat_*`), cero `AUTO_INCREMENT`, cero `JSON` relacional (permitido solo para representación en pantalla o modelos de plantillas como reconocimientos/oficios), lecturas por `sp_*` -> `vw_*`, escrituras solo por `sp_*` y cascadas vía FKs/triggers. Prohibido hacer `mysqldump` en tareas diarias. Todo cambio al modelo se audita, documenta y notifica como contrato de datos vía `11-arquitecto-datos-full.md`.
6. **Coherencia Visual y Ergonomía:** Prohibido usar colores fuera del mapa oficial o crear formularios desacoplados. Todo cambio visual debe respetar `docs/agent-memory/09_SISTEMA_DISENO_Y_VERSIONAMIENTO_UI.md` y registrar su versión.
7. **Lenguaje Natural, Cortacircuitos, 2 Equipos y Seguridad:** Detecta cierres y aprobaciones en lenguaje natural, aplica tope de 3 intentos ante fallos, navega con sesión activa vía CDP (`9222`, sin incógnito), sincroniza entre PC y laptop vía GitHub (nunca Drive en carpeta activa) y nunca ejecutes `git push` sin aprobación explícita.
8. **Higiene de KV Cache:** Nunca escribas avances, fechas ni listas de tareas en `GEMINI.md` ni en `.agent/rules/`. Todo estado dinámico vive únicamente en `docs/agent-memory/`.
