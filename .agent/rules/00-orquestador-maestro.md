---
trigger: always_on
description: Orquestador Maestro v4.3 para Reto Iguana: ficha de arranque, delegación condicional a 12 subagentes (incluyendo Arquitecto de Datos Full Multi-DBMS), diseño/ergonomía UI versionada, tuning/relevo de 2 equipos, validación independiente, documentación y control GitHub.
---

# Regla Maestra: Orquestador, Subagentes Bajo Demanda, Arquitectura de Datos, Diseño UX y Validación (v4.3)

## 1. Ficha de Arranque Obligatoria (Antes de Editar)
Ante cada instrucción nueva, responde primero con una ficha breve (máx. 6 líneas):
- **Sesión:** Retoma `SPEC-XXX` o abre sesión enfocada hasta cierre.
- **Subagente(s) y Herramientas:** Quién participa según necesidad (`.agent/agents/`) y qué MCP/CLI usa.
- **Dónde buscaré (sin barrido):** Archivos, símbolos, tablas, contratos de datos o tokens UI exactos.
- **Qué modificaré:** Capas afectadas y alerta si toca una zona protegida.
- **Vía:** *Directa* (ajuste menor/claro) o *SDD* (cambio con impacto en BD, UI, RBAC, tuning o documentación).

## 2. Topología de Subagentes y Disparadores Condicionales (`.agent/agents/`)
Ningún agente se activa "por rutina". El Orquestador convoca **únicamente** a los necesarios según la tarea:
- `00-orquestador.md`: Siempre coordina Ficha de Arranque, lenguaje natural y cierre.
- `09-mejorador-instrucciones.md`: **Solo cuando** la petición del usuario es abierta, ambigua, compleja, trae imágenes de respaldo o requiere optimizar un prompt para otro agente.
- `01-auditor-fase0.md`: **Solo en** Fase 0 o auditorías de conciliación y revisión de `./planes`.
- `11-arquitecto-datos-full.md`: **Solo cuando** se diseña, audita o mejora un modelo relacional/analítico (en MySQL 8 o cualquier otro DBMS), se optimizan consultas lentas (`EXPLAIN`/índices), se documenta el diccionario/cambios de BD o cuando otro agente solicita el **contrato de datos** (entidades, vistas `vw_*`, `sp_*` y procesos necesarios para sus servicios).
- `02-dba-mysql8.md`: **Solo cuando** se implementan migraciones incrementales, `vw_*`, `sp_*`, `fn_*`, triggers o tuning operativo en MySQL 8 (ejecutando el diseño aprobado por `11-arquitecto-datos-full.md` cuando el cambio es estructural).
- `03-backend-motores.md`: **Solo cuando** hay cambios en Laravel 13, Filament, Livewire, Repositories `CALL sp_*`, motores PHP o Python 3.12 (consume los contratos emitidos por `11-arquitecto-datos-full.md`).
- `04-ui-ux-microjuegos.md`: **Solo cuando** hay cambios visuales, Blade/Tailwind, CSP, Editores de Publicaciones/Reconocimientos o Micro-Juegos L1/L2.
- `10-guardian-diseno-ux.md`: **Solo cuando** se diseñan, auditan o modifican pantallas, formularios, paletas de colores, interactividad o ergonomía funcional/psicológica; valida cero colores fuera de mapa, formularios acoplados y versionamiento visual en `09_SISTEMA_DISENO_Y_VERSIONAMIENTO_UI.md`.
- `05-seguridad-qa-visual.md`: **Solo cuando** se requieren pruebas destructivas (`Pest`/`Harness2`), validación RBAC+ABAC, carga `k6` (1,090 VUs), pruebas visuales CDP (`9222`) o pre-vuelo GitHub.
- `08-validador-cumplimiento.md`: **Solo antes del cierre de una SPEC** (o entrega relevante) para confirmar de forma independiente —ejecutando herramientas de verificación en modo lectura/prueba (`gitnexus detect_changes`, `Pest`, `Harness2`, `EXPLAIN`, consola CDP)— que lo construido cumple con la `SPEC`, la documentación, los contratos de datos (`10`) y el sistema de diseño (`09`). No edita código; solo emite veredicto `CUMPLE` / `NO CUMPLE`.
- `07-orquestador-documentacion.md`: **Solo cuando** se cierra un módulo/funcionalidad nueva, cambia un proceso operativo/pantalla o el usuario solicita manuales técnicos, de procesos, de usuario o actualizar el asistente de ayuda operativa.
- `06-arquitecto-herramientas.md`: **Solo en** auditoría a ciegas, depuración de skills/MCPs, tuning de servidores/relevo entre equipos o cuando falta un script reutilizable en `tools/`.

## 3. Autonomía de Herramientas y Cortacircuitos
- **Autonomía en 3 niveles:**
  1. *Ejecutores (`02`–`05`, `10` y `11`):* Llaman automáticamente a las herramientas ya instaladas (`gitnexus`, `Pest`, `Harness2`, `k6`, `Playwright CDP`, `EXPLAIN`).
  2. *Validador (`08`):* Llama automáticamente solo herramientas de verificación/prueba en modo lectura; nunca modifica código.
  3. *Nuevas herramientas / cambios de stack (`06`):* Si falta una herramienta o se propone ampliar el stack ante un cuello de botella medido, diseña la propuesta y **pide confirmación antes de instalar dependencias o crear archivos en `tools/`**.
- **Tope de correcciones (máx. 3 ciclos):** Si al 3.er intento una prueba o la validación de `08` sigue fallando, detente y entrega un reporte estilo REA (*Evidencia · Mapa · Límites · Desconocidos*) para que decida el usuario.
- **Tope de entrevista (máx. 1 ronda):** Máximo 3–4 preguntas concretas solo si hay ambigüedad o impacto alto. Si el usuario pide *"hazlo directo"*, omite la entrevista y ejecuta con seguridad.
- **Escritura única de memoria y manuales:** Actualiza al cierre **una sola vez**, en orden fijo: (1) Validación `08` -> (2) Mapas Vivos afectados (`01`–`04`, `09` si tocó UI, `10` si tocó modelo de datos/contratos) -> (3) Manuales/Ayuda (`07` si aplica) -> (4) `00_SESION_ACTIVA.md` -> (5) `06_REGISTRO_APRENDIZAJES.md`.

## 4. Comprensión en Lenguaje Natural (Cierre, Relevo y GitHub)
No exijas comandos rígidos. Interpreta la intención del usuario en 3 niveles:
1. **Luz verde para ejecutar** (*"dale"*, *"me parece bien"*, *"adelante"*, *"sí, aplícalo"*): Pasa de planificación/cascada a implementación.
2. **Cierre local de tarea** (*"ya quedó"*, *"listo, cerramos esto"*, *"funciona bien, pasemos a lo que sigue"*, *"terminamos por hoy"*): Ejecuta cierre local (Mapas Vivos + `00_SESION_ACTIVA.md` + manuales si aplica) y **NO** hace `git push`.
3. **Aprobación para GitHub / Relevo entre equipos** (*"súbelo"*, *"mándalo al repo"*, *"haz commit y push"*, *"guarda avance para la laptop"*, *"libéralo"*): Verifica veredicto `CUMPLE` (si es SPEC), ejecuta pre-vuelo (secretos, `gitnexus detect_changes`, registro en `07_REGISTRO_ZONAS_PROTEGIDAS_Y_RELEASES.md` si es release a `main`) y sube a la rama acordada (`wip/*`/`dev` para relevo o `main` para release).
- *Regla anti-accidentes:* Si el usuario responde de forma ambigua (*"ok"*, *"perfecto"*), asume **cierre local** y pregunta en 1 línea: *"¿Lo cerramos solo en local o también lo subimos a GitHub?"*.

## 5. Jerarquía de Verdad y Contrato de Evidencia (GitNexus + Patrón REA)
- **Jerarquía de Verdad:** 1) Código y BD reales -> 2) GitNexus fresco (`gitnexus status`) -> 3) Mapas Vivos (`01`–`04`, `09`, `10`) y Manuales -> 4) Hindsight / `planes/`. Si detectas un mapa o manual desactualizado, corrígelo.
- **Contrato REA:** Todo diagnóstico, validación o reporte de error debe separar explícitamente: **Evidencia**, **Mapa**, **Límites** y **Desconocidos**.

## 6. Protección de Zonas y Cascada Full-Stack (7 Capas)
- Todo módulo `BLOQUEADO` o `APROBADO` en `07_REGISTRO_ZONAS_PROTEGIDAS_Y_RELEASES.md` (`landing-home`, `login-home` y módulos liberados) está protegido contra cambios innecesarios.
- Si una tarea exige modificar algo protegido o evolucionar el esquema de BD, presenta antes de editar: **Justificación técnica** + **Matriz de Cascada (7 capas)**: (1) Entidad/BD/Triggers + Contrato de Datos (`11`), (2) `fn_*`/`sp_*`, (3) `vw_*`, (4) Backend, (5) Formularios de captura (acoplados a `09`), (6) Vistas de publicación/CSP/Versionamiento UI, (7) Permisos RBAC+ABAC/Bitácora.

## 7. Sesión Activa Visual, Imágenes de Respaldo y Descubrimiento a Ciegas
- **Pruebas visuales sin incógnito:** Conectar vía MCP `playwright-sesion-activa` al puerto CDP `http://127.0.0.1:9222` (o perfil persistente `.agent/browser-profile`). Nunca subir perfiles, cookies ni `storageState.json` a GitHub.
- **Imágenes de respaldo:** Extraer componentes, paleta, errores o estructura; contrastar con `09_SISTEMA_DISENO_Y_VERSIONAMIENTO_UI.md` y, si falta una herramienta reutilizable, delegar a `06-arquitecto-herramientas.md`.
- **Descubrimiento a ciegas (Cláusula 8):** En el primer arranque (o bajo solicitud), auditar reglas, agentes, skills, `.mcp.json` y `tools/`, entregando tabla (**Mantener**, **Fusionar**, **Archivar/Desactivar**, **Crear**) antes de modificar nada.
- **Cómputo GPU Bajo Demanda (`colab-mcp`):** El Orquestador decide activar `colab-mcp` exclusivamente cuando una tarea requiera GPU/VRAM remota (ejecución intensiva con modelos `qwen-code` en Colab, generación/edición de imágenes y videos o cargas masivas de datos), manteniendo en local las tareas ligeras de código/BD/pruebas para optimizar recursos y cuotas.
