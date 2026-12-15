# Plataforma Reto Iguana ITNN — Puente de Gobernanza hacia Kit Agéntico v4.3

> **Fuente Única de Instrucciones Maestras:** Consulta y obedece [`GEMINI.md`](GEMINI.md) y las reglas activas en [`.agent/rules/`](.agent/rules/):
> - [`.agent/rules/00-orquestador-maestro.md`](.agent/rules/00-orquestador-maestro.md) — Orquestador Maestro, Ficha de Arranque (máx. 6 líneas), 12 subagentes bajo demanda y formato REA.
> - [`.agent/rules/01-arquitectura-reto-iguana.md`](.agent/rules/01-arquitectura-reto-iguana.md) — Stack 100 % nativo (cero Docker/Sail/Nginx), MySQL 8 CQRS (`sp_*` -> `vw_*`, cero `ENUM`, cero `AUTO_INCREMENT`, `JSON` solo en plantillas/pantalla, cero `mysqldump`), CSP estricto y RBAC+ABAC (`0` `exam_answers.update`).
> - [`.agent/rules/02-mision-instinto-bd-y-ux.md`](.agent/rules/02-mision-instinto-bd-y-ux.md) — Reglas específicas y neuro-inclusivas para Misión Instinto (`mi_l1_*` / `mi_l2_*`).
> - **Arranque sin barrido:** Al iniciar sesión lee únicamente [`docs/agent-memory/00_SESION_ACTIVA.md`](docs/agent-memory/00_SESION_ACTIVA.md) y apóyate en los Mapas Vivos (`01`–`10`) y en el MCP `gitnexus`.

<!-- gitnexus:start -->
# GitNexus — Code Intelligence

This project is indexed by GitNexus as **retoiguana** (36843 symbols, 76525 relationships, 727 execution flows).

> Index stale? Run `node .gitnexus/run.cjs analyze --index-only` from the project root — it auto-selects an available runner. No `.gitnexus/run.cjs` yet? Bootstrap with `npx`, `bunx`, or `pnpm dlx` — e.g. `bunx gitnexus@latest analyze` (npm 11 npx crash; #1939).

## Always Do

- **MUST run impact before editing.** Use `impact({target: "symbolName", direction: "upstream"})` or `node .gitnexus/run.cjs impact "symbolName" --direction upstream --repo .`; report callers, processes, and risk. Never substitute grep for graph analysis.
- **MUST analyze graph changes before committing.** Use `detect_changes({scope: "all"})` (MCP) or `node .gitnexus/run.cjs detect-changes --scope all --repo .` (CLI fallback). `partial: true` or `truncated: true` is not a clean check — a zero means unseen, not unaffected; re-run it. For regression review: `detect_changes({scope: "compare", base_ref: "main"})` or `node .gitnexus/run.cjs detect-changes --scope compare --base-ref "main" --repo .`.
- MUST warn on HIGH/CRITICAL `risk` pre-edit; never use `riskSharedAxes` to waive a HIGH/CRITICAL `risk` warning. Compare File/symbol: MCP File omits axes; Graph-RAG expands File.
- **MUST treat `risk: UNKNOWN` as unresolved, not as low.** An empty caller set is not evidence the symbol is unused — it can also mean the callers are not resolvable by the index (plain-object property access, dynamic dispatch, cross-language calls). `impact` pairs `UNKNOWN` with a `riskNote` saying so. Confirm with a text search before treating the symbol as safe to change or delete; do not proceed on the strength of a zero.
- **MUST use `query({search_query: "concept"})` for concepts/flows, `context({name: "symbolName"})` for a named symbol, or `impact` for blast radius, on read-only callers, dependencies, imports, or execution flow.** Graph first; text search only for empty/`UNKNOWN`/literals.
- For security review, `explain({target: "fileOrSymbol"})` lists taint findings (source→sink flows; needs `analyze --pdg`).

## Never Do

- NEVER edit a function, class, or method before MCP/CLI impact analysis.
- NEVER ignore HIGH or CRITICAL risk warnings from impact analysis, and never read `UNKNOWN` as an all-clear — it means the walk could not answer, which is the one verdict that requires confirming by other means.
- NEVER rename symbols with find-and-replace — use `rename` which understands the call graph.
- NEVER commit before MCP/CLI graph change analysis.

## Resources

| Resource | Use for |
| --- | --- |
| `gitnexus://repo/retoiguana/context` | Codebase overview, check index freshness |
| `gitnexus://repo/retoiguana/clusters` | All functional areas |
| `gitnexus://repo/retoiguana/processes` | All execution flows |
| `gitnexus://repo/retoiguana/process/{name}` | Step-by-step execution trace |

## CLI

| Task | Read this skill file |
| --- | --- |
| Understand architecture / "How does X work?" | `.claude/skills/gitnexus-exploring/SKILL.md` |
| Blast radius / "What breaks if I change X?" | `.claude/skills/gitnexus-impact-analysis/SKILL.md` |
| Trace bugs / "Why is X failing?" | `.claude/skills/gitnexus-debugging/SKILL.md` |
| Rename / extract / split / refactor | `.claude/skills/gitnexus-refactoring/SKILL.md` |
| Tools, resources, schema reference | `.claude/skills/gitnexus-guide/SKILL.md` |
| Index, status, clean, wiki CLI commands | `.claude/skills/gitnexus-cli/SKILL.md` |

<!-- gitnexus:end -->
