# Registro de Aprendizajes (Reglas Preventivas Breves)

> **Regla:** Máximo 1 línea por aprendizaje crítico (si activas Hindsight, guarda el detalle allá).

- `[2026-12-08 | PLAN-000]` **Transacciones SP:** 24 de los 272 `sp_*` declaran `START TRANSACTION` interno (ver marca `[TX]` en `01_MAPA_ESQUEMA_BD.md`); jamás invocarlos dentro de `DB::transaction()` en Laravel.
- `[2026-12-08 | PLAN-000]` **Entorno BD Local vs Prod:** XAMPP local corre `10.4.32-MariaDB` (`reto_iguanas_v2`) mientras producción apunta a `MySQL 8.0+`; evitar sintaxis incompatible sin validar en ambos motores.
- `[2026-12-08 | PLAN-000]` **Guard CQRS (`AccesoDatosSpOnly`):** `baseline = 0` actual no detecta `Model::where/find` ni `$model->save/update`; guiar todo desarrollo por los contratos `CD-001..007` de `10_BITACORA_MODELO_DATOS_Y_CONTRATOS.md`.
- `[2026-12-08 | PLAN-000]` **CSP Apache vs Laravel:** `Header always set Content-Security-Policy` en `retoiguana-vhost.conf` pisa el header con `nonce` de `SecurityHeadersMiddleware.php`; conciliar en `SPEC-003` antes de desplegar a Ubuntu.
- `[2026-12-08 | PLAN-000]` **Latencia GitNexus Windows:** Evitar `npx gitnexus` repetitivo en consola; usar el MCP `gitnexus` configurado en `.mcp.json`.
- `[2026-12-08 | SPEC-001]` **Pre-vuelo Primer Commit Git:** `origin/main` ya tiene un commit remoto (`89f80c9`, solo `README.md`) mientras `HEAD` local está *unborn*; al autorizar el primer commit/relevo, enlazar `origin/main` como padre para evitar `unrelated histories`.
- `[2026-12-08 | SPEC-002]` **Aislamiento RBAC Plantillas vs Diplomas:** `reconocimientos.ver` pertenece también a `ALUM` (para ver sus diplomas propios); jamás usarlo para abrir endpoints administrativos del Estudio de Plantillas (usar exclusivamente `document_templates.{view,create_edit,publish,delete}`).
- `[2026-12-08 | SPEC-002]` **Cobertura Binaria PDF en Tests:** Probar siempre el renderizado PDF real sin `?html=1` (permitió detectar y corregir `descifrarClavePropietaria`/`generarPdfProtegido` inexistentes en `PLA-162`).
- `[2026-12-15 | SPEC-003]` **CSP Apache `setifempty` y Cero HEX en `theme-default.css`:** En producción Apache usar `Header always setifempty Content-Security-Policy` para no pisar el nonce dinámico de Laravel, y exigir únicamente tokens `var(--ri-*)` (ej. `var(--ri-text-inverse)` en lugar de `#ffffff`) al ampliar `theme-default.css`.
- `[2026-12-15 | SPEC-004]` **Misión Instinto Neuro-Inclusiva y ASCII Estricto:** Usar códigos ASCII sin `ñ` en catálogos `mi_l1_*`/`mi_l2_*` y ocultar con `class="hidden" aria-hidden="true"` los nodos de telemetría interna cuando el JS legado aún consulta su ID.
- `[2026-12-15 | SPEC-005]` **Persistencia de Medios en Windows/Ubuntu:** Guardar y eliminar archivos vía `Storage::disk('public')` en lugar de `move(public_path('storage/...'))` para evitar fallos `500` con symlinks y garantizar compatibilidad con `Storage::fake('public')`.
- `[2026-12-15 | SPEC-008]` **Cero Secretos Fallback en Scripts Auxiliares:** Exigir siempre variables de entorno (`RETO_IGUANA_ACTAS_SECRET`) con fallo explícito (`ValueError`) en utilidades Python y mantener FKs explícitas en tablas pivote ABAC (`usuario_planteles`).
