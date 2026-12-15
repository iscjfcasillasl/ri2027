---
name: validacion-cumplimiento-doc
description: Verifica de forma independiente (llamando herramientas de prueba en modo lectura como gitnexus, Pest, Harness2, EXPLAIN y CDP) que el código, BD y UI cumplan exactamente lo expresado en la SPEC, manuales y sistema de diseño.
---

# Skill: Validación y Confirmación de Cumplimiento Documental

## Regla de Independencia
No edites código fuente ni scripts SQL durante la validación. Limítate a invocar herramientas de verificación/prueba en modo lectura (`gitnexus detect_changes`, `Pest`, `Harness2`, `EXPLAIN`, consola CDP `9222`) y reportar evidencia.

## Checklist de Confirmación
1. **Contra `SPEC-XXX.md`:** Recorre cada criterio binario *Pronto cuando* (Sí/No) y verifica evidencia real de cumplimiento.
2. **Contra Reglas Permanentes:** Confirma `01-arquitectura-reto-iguana.md` (cero ENUM/AUTO_INCREMENT, JSON solo pantalla/plantillas, `sp_*` -> `vw_*`, CSP, RBAC+ABAC) y `02-mision-instinto-bd-y-ux.md` (si aplica).
3. **Contra Sistema de Diseño (`09`) y Manuales:** Comprueba cero colores fuera de mapa, cero formularios desacoplados, versión visual registrada en `09_SISTEMA_DISENO_Y_VERSIONAMIENTO_UI.md` y coherencia con `docs/manuales/`.
4. **Veredicto Final (Formato REA):**
   - **Veredicto:** `CUMPLE` o `NO CUMPLE`.
   - **Evidencia:** Salidas reales de pruebas, `gitnexus detect_changes`, `EXPLAIN`, capturas/consola.
   - **Mapa:** Requisitos cubiertos vs. desviaciones exactas.
   - **Límites / Desconocidos:** Qué quedó fuera de prueba automatizada y requiere ojo humano.
