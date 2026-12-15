# SPEC-XXX: [Nombre corto de la funcionalidad o cambio]
- **Fecha:** YYYY-MM-DD | **Tipo:** [Mejora Incremental / Cambio de Propuesta / Nuevo]
- **Estado:** [EN_ENTREVISTA / LISTA_PARA_EJECUCION / EN_PROGRESO / VALIDADA / CERRADA]
- **Plan histórico relacionado:** [Nombre archivo en `planes/` o N/A]

## 1. Objetivo
- **Para quién:** [Perfil/rol específico]
- **Resultado esperado:** [Qué debe lograr exactamente]

## 2. Restricciones (Qué SÍ y qué NO)
- **Permitido / Herramientas:** [Stack nativo aprobado y MCPs]
- **Fuera de alcance:** [Qué NO se toca ni inventa]
- **Candados aplicables:** [Cero ENUM/AUTO_INCREMENT, JSON solo pantalla/plantillas, `sp_*` -> `vw_*`, CSP, RBAC+ABAC, Sistema de Diseño `09`, Contrato de Datos `10`]

## 3. Pronto Cuando (Criterios Binarios Sí / No)
- [ ] **Criterio 1:** [Condición objetiva verificable]
- [ ] **Arquitectura de Datos (`11-arquitecto-datos-full.md`, si aplica):** Modelo auditado, `EXPLAIN` optimizado y Contrato de Datos registrado en `10`
- [ ] **Prueba destructiva (Pest/Harness2/Tipos/Inserción/Extracción/Modificación):** [Vector de fallo rechazado]
- [ ] **Sistema de Diseño y Versionamiento (`10-guardian-diseno-ux.md`, si aplica):** Cero colores fuera de mapa, formularios acoplados y versión actualizada en `09`
- [ ] **Validación Independiente (`08-validador-cumplimiento.md`):** Veredicto `CUMPLE`
- [ ] **Documentación (`07-orquestador-documentacion.md`, si aplica):** Manuales / Diccionario BD / Ayuda operativa al día
- [ ] **Mapas Vivos actualizados:** `01` a `04`, `09`/`10` (si aplica) y `00_SESION_ACTIVA.md` al día.

## 4. Afectaciones Quirúrgicas (Sin barrer el repo)
- **BD y Contratos (`01` y `10`):** [Tablas, `vw_*`, `sp_*`, `fn_*`, triggers, ID Contrato `CD-XXX`]
- **Código (`gitnexus`):** [Símbolos, rutas, componentes, vistas]
- **UI/Diseño (`09`):** [Elementos y nueva versión `vX.Y.Z`]
- **Seguridad (`04`):** [Roles, policies, bitácora]
- **Documentación (`docs/manuales/`):** [Técnico / Diccionario BD / Procesos / Usuario / Asistente de ayuda]

## 5. Cierre REA (Evidencia · Mapa · Límites · Desconocidos)
- **Evidencia:**
- **Mapa:**
- **Límites:**
- **Desconocidos / Pendientes:**
