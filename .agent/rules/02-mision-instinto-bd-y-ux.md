---
trigger: model_decision
description: Reglas permanentes específicas de Misión Instinto (Línea 1 RIASEC V2 y Línea 2 Psicometría Cognitiva, Neuro-Inclusiva y 20 Micro-Juegos). Activar siempre que se trabaje en módulos mi_l1_* o mi_l2_*.
---

# Reglas Permanentes — Misión Instinto (Línea 1 y Línea 2)

## 1. Nomenclatura por Línea
- Línea 1 (RIASEC Adaptativo): prefijo `mi_l1_` (tablas), `vw_mi_l1_` (vistas), `sp_mi_l1_` (SPs).
- Línea 2 (Psicometría, Neuro-Inclusión y 20 Micro-Juegos): prefijo `mi_l2_`, `vw_mi_l2_`, `sp_mi_l2_`.

## 2. Reglas de Base de Datos Específicas (MySQL 8+)
- Prohibido usar identificadores cortos como `id`, `pk` o `uid` en tablas de Misión Instinto.
- Usar exclusivamente claves primarias naturales descriptivas y claves compuestas para entidades dependientes e históricas.
- Nombres de tablas, columnas, índices, vistas y procedimientos 100% en español, `snake_case` minúsculas, sin acentos, sin eñes y <= 64 caracteres.
- Normalización estricta (FNBC). Prohibido `AUTO_INCREMENT`, `ENUM` y vectores JSON (`esquema_visual_json` solo para directivas de renderizado visual).
- Preservar siempre snapshots históricos (`clave_plantel_historico`, `codigo_subsistema_historico`, `clave_generacion_escolar`) para conservar la trayectoria del estudiante aunque cambie de plantel.

## 3. Reglas Éticas, Neuro-Inclusivas y de UX (Pantalla Única)
- Nunca etiquetar resultados como diagnóstico clínico (ni IQ, ni autismo, ni dislexia, ni TDAH).
- Aislamiento estricto: nunca mezclar puntajes de Misión Instinto con el ranking competitivo de Reto Iguana.
- Viewport Lock absoluto (`h-dvh w-screen overflow-hidden`): cero scroll vertical u horizontal.
- Cero contadores `n/N`, cero porcentajes `%` y cero temporizadores visibles en pantalla.
- Mantener activos en L1 y L2 el modo de lectura amigable para dislexia y la audio-lectura (TTS).
