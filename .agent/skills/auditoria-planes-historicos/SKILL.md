---
name: auditoria-planes-historicos
description: Contrasta los documentos de ./planes contra el código y esquema MySQL 8 reales para identificar cumplimiento real, brechas y priorizar SPEC.
---

# Skill: Auditoría de Planes Históricos

## Protocolo
1. Localiza los archivos en `./planes` (o `C:\xampp\htdocs\retoiguana\planes`). Si la ruta no existe, pregunta al usuario antes de asumir.
2. Por cada plan encontrado, contrasta sus objetivos contra el código real (`gitnexus`) y la BD real (`01_MAPA_ESQUEMA_BD.md`).
3. Clasifica cada punto como: `CUMPLIDO`, `PARCIAL`, `PENDIENTE` o `OBSOLETO`.
4. Registra el resultado en `docs/agent-memory/08_AUDITORIA_PLANES_HISTORICOS.md`, vincúlalo en `05_INDEX_PLANES_Y_SPECS.md` y propón las siguientes `SPEC` priorizadas.
