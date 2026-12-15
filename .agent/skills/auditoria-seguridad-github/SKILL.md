---
name: auditoria-seguridad-github
description: Evalúa modificaciones sobre zonas protegidas en 7 capas de cascada y ejecuta el pre-vuelo obligatorio antes de cualquier commit o push a GitHub tras aprobación en lenguaje natural.
---

# Skill: Control de Cascada (7 Capas) y Pre-vuelo GitHub

## Parte A — Matriz de Cascada (Antes de Tocar Zonas Protegidas o BD)
Si se altera un módulo `BLOQUEADO`/`APROBADO` o el esquema de BD, entrega primero la tabla de 7 capas:
1. Entidad / BD / Triggers · 2. `fn_*` / `sp_*` · 3. Vistas `vw_*` · 4. Backend · 5. Formularios (acoplados al sistema de diseño `09`) · 6. Páginas de publicación / CSP / Versión UI · 7. Permisos RBAC+ABAC / Bitácora.

## Parte B — Pre-vuelo GitHub (Solo Tras Aprobación Explícita)
Nunca ejecutes `git push` sin aprobación explícita del usuario en lenguaje natural (*"súbelo"*, *"haz commit y push"*, *"guarda avance para la laptop"*, *"libéralo"*).
1. **Verificación previa:** Confirma veredicto `CUMPLE` de `08-validador-cumplimiento.md` (si aplica `SPEC`).
2. **Revisión de secretos:** Verifica `git status` y `git diff` para confirmar que no entren `.env`, `*.sql`, `*.pem`, `*.key`, `*AccessKey*.csv`, `.agent/browser-profile/` ni `storageState.json`.
3. **Alcance de cambios:** Ejecuta `gitnexus detect_changes` para confirmar que solo se tocaron los archivos planeados.
4. **Rama y Cierre:** Usa rama `dev` o `wip/*` para relevo diario entre PC y laptop; reserva `main` y tags (`vX.Y.Z`) para releases aprobados, registrándolos en `07_REGISTRO_ZONAS_PROTEGIDAS_Y_RELEASES.md`.
