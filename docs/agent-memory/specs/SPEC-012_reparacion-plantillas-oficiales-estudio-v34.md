# SPEC-012 — Reparación Total de Plantillas Oficiales / Estudio Visual v3.4

- **Estado:** `CERRADA` (`CUMPLE` — Veredicto independiente Agente `08`)
- **Fecha:** `2026-12-15`
- **Prioridad:** `P0` (Bloqueante funcional en Estudio de Plantillas)
- **Zonas Protegidas:** `landing-home`, `login-home` y esquema BD **intactos**.

## 1. Defectos Corregidos (9 en total)
1. `api/public/js/modulos/estudio-plantillas-unificado.js`: eliminados bloques de `renderContextualBar` pegados por error dentro de `buildElementNode()` (`ReferenceError: addLabel is not defined`).
2. `api/public/js/modulos/estudio-plantillas-unificado.js`: `refreshTemplates()` lee `res.data?.plantillas` (con fallback `res.data?.data`).
3. `api/public/js/modulos/estudio-plantillas-unificado.js`: `saveCurrentTemplate()` preserva metadatos con merge `{ ...st.currentTpl, ...payload, ...saved }` y envía `estado_codigo`.
4. `api/public/js/modulos/estudio-visual-v34.js`: `case 'activate-template-row'` corregido de `apiJson(` a `apiFetch(`.
5. `api/app/Http/Controllers/ReconocimientosStudioController.php`: `guardar()` conserva `estado_codigo` existente o `'BORRADOR'` en nuevas plantillas (sin forzar `'ACTIVA'`).
6. `api/app/Domains/Reconocimientos/Services/DocumentRenderService.php`: `renderizarHtmlProtegidoOffline()` extrae `.doc-sheet` con o sin `style="..."` (`1` solo `<!DOCTYPE html>`).
7. `api/app/Domains/Reconocimientos/Services/DocumentRenderService.php`: `resolverLogoActivoPorCodigo()` resuelve `logoCode` desde `vw_institucional_recursos_graficos` (`es_activo = 1`).
8. `api/app/Domains/Reconocimientos/Services/DocumentRenderService.php`: corregido `Undefined array key "fit"` en elementos `image`/`logo` sin `fit` explícito.
9. `api/resources/views/reconocimientos/estudio_visual_v34.blade.php`: corregidas categorías `PLANTEL_EMS`/`CERTAMEN_PREMIO` -> `PLANTEL`/`CERTAMEN`.

## 2. Verificación
- `node --check` (`exit 0`) en ambos JS; `Spec012*`, `Spec002*` y `Pla159*`: **15 passed (192 assertions)**.
