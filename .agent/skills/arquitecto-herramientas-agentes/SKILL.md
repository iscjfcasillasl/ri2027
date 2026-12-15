---
name: arquitecto-herramientas-agentes
description: Audita a ciegas reglas, agentes, skills y MCPs previos; diseña scripts reutilizables en tools/ o nuevos skills y propone fusiones, ampliaciones de stack basadas en evidencia o depuraciones.
---

# Skill: Arquitecto de Herramientas y Depuración de Skills/MCPs

## Protocolo
1. **Diagnóstico:** Inspecciona `GEMINI.md`, `AGENTS.md`, `CLAUDE.md`, `.agent/rules/`, `.agent/agents/`, `.agent/skills/`, `.mcp.json` y `tools/`; señala duplicidades, conflictos o brechas.
2. **Propuesta:** Presenta tabla con acción (**Mantener**, **Fusionar**, **Archivar/Desactivar**, **Crear**), ruta propuesta y beneficio concreto. Si se propone agregar una nueva pieza al stack tecnológico, adjunta evidencia de cuello de botella (`k6`/`EXPLAIN`).
3. **Confirmación:** Respalda archivos originales y espera luz verde en lenguaje natural del usuario antes de crear, instalar, editar o archivar.
4. **Registro:** Documenta el nuevo script o skill de forma breve en `06_REGISTRO_APRENDIZAJES.md`.
