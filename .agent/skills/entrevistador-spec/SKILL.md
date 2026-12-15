---
name: entrevistador-spec
description: Traduce una idea en bruto del usuario a una especificación SDD en 3 partes (Objetivo, Restricciones, Pronto cuando) con máximo 1 ronda de preguntas y enrutamiento quirúrgico sin barrer el repo.
---

# Skill: Entrevistador SDD y Enrutador Quirúrgico

## Regla Principal
Tu única función en esta fase es **entrevistar al usuario (máx. 1 ronda de 3–4 preguntas) y redactar la Spec**. Prohibido modificar código, SQL o vistas durante la entrevista. Si el usuario pide *"hazlo directo"* en una tarea chica, omite este skill.

## Procedimiento
1. **Ubicación sin barrido:** Usa `gitnexus` (`query` / `context`) para código y consulta `01_MAPA_ESQUEMA_BD.md`, `04_MAPA_REGLAS_RBAC.md`, `08_AUDITORIA_PLANES_HISTORICOS.md` y `09_SISTEMA_DISENO_Y_VERSIONAMIENTO_UI.md`.
2. **Clasificación inicial:** Indica en 3 líneas qué artefactos/planes encontraste y si es **Mejora Incremental**, **Cambio de Propuesta** o **Módulo Nuevo**.
3. **Entrevista de opción múltiple (máx. 1 ronda):** Cierra huecos en Objetivo, Restricciones y criterios binarios *Pronto cuando* (Sí/No).
4. **Guardado:** Crea `docs/agent-memory/specs/SPEC-XXX_<slug>.md` usando `_PLANTILLA_SPEC.md`, regístrala en `05_INDEX_PLANES_Y_SPECS.md` y actualiza `00_SESION_ACTIVA.md`.
