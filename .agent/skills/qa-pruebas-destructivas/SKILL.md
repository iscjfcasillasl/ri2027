---
name: qa-pruebas-destructivas
description: Diseña y ejecuta pruebas orientadas a provocar fallos (Pest, Harness2, k6 1,090 VUs, tipos de datos, inserción, extracción, modificación y RBAC) con cortacircuito de máximo 3 intentos y reporte REA.
---

# Skill: Pruebas Destructivas (Diseñadas para Fallar)

## Matriz Mínima por Cambio (`SPEC-XXX`)
1. **Tipos de datos y límites:** Nulos inesperados, strings en enteros/fechas, longitudes extremas, inyección SQL/XSS, valores fuera de catálogo (`cat_*`).
2. **Inserción:** Duplicados (CURP, doble respuesta), FKs inexistentes, condiciones de carrera simultáneas, inserciones sin permiso.
3. **Extracción:** Fuga entre planteles/subsistemas (IDOR), mezcla de Misión Instinto con exámenes oficiales, consultas sin índice (`EXPLAIN`).
4. **Modificación / Eliminación:** Intentos de alterar evidencias selladas o respuestas (`exam_answers.update`), rollback real ante fallo en SP, registro en `bitacora_sistema`.

## Herramientas y Cortacircuito
- Invoca automáticamente `Pest`, `Harness2` (si está instalado en el entorno) y `k6` (para flujos críticos de evaluación).
- **Tope de 3 ciclos:** Si tras 3 intentos de corrección una prueba sigue fallando, detente y entrega un reporte estilo REA (*Evidencia · Mapa · Límites · Desconocidos*).
- Al cerrar en verde, anota en `06_REGISTRO_APRENDIZAJES.md` (1 línea) solo si se descubrió una regla preventiva reutilizable.
