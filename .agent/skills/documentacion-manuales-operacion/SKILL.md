---
name: documentacion-manuales-operacion
description: Orquesta la creación y actualización incremental de Manuales Técnicos, Manuales de Procesos, Manuales de Usuario por rol y la base del Asistente de Ayuda Operativa en docs/manuales/.
---

# Skill: Orquestación de Manuales y Asistente de Ayuda Operativa

## Cuándo Ejecutar
Solo al cerrar una `SPEC` o módulo con impacto real en procesos, arquitectura o interfaz, o cuando el usuario solicite documentación.

## Entregables Incrementales (Solo lo Afectado)
1. **Manual Técnico (`docs/manuales/tecnico/<modulo>.md`):** Arquitectura, tablas, `vw_*`, `sp_*`, triggers, rutas, servicios (`gitnexus`), permisos RBAC+ABAC, versión visual (`09`) y solución de fallas técnicas.
2. **Manual de Procesos (`docs/manuales/procesos/<proceso>.md`):** Actores, prerrequisitos, flujo paso a paso, reglas de negocio, excepciones y auditoría en `bitacora_sistema`.
3. **Manual de Usuario (`docs/manuales/usuario/<rol>_<modulo>.md`):** Lenguaje claro sin jerga de código, pasos numerados, validaciones visibles y capturas reales en sesión activa CDP (`9222`) si se requieren.
4. **Asistente de Ayuda Operativa (`docs/manuales/asistente-ayuda/<modulo>_faq.md`):** Preguntas frecuentes reales, mensajes de error comunes y acción inmediata de resolución para soporte en vivo durante el evento.

## Regla Anti-Relleno
Actualiza solo las secciones cambiadas con etiqueta `[YYYY-MM-DD | SPEC-XXX]`. Nunca inventes pantallas, botones ni flujos que no existan en el código verificado.
