# Gobernanza de Servidores MCP — Reto Iguana (v4.2)

Para evitar saturación de contexto y proteger la cuota de Antigravity, solo se mantienen activos por defecto los **2 servidores MCP de mayor retorno**:

1. **`gitnexus` (Código Fuente PHP / JS / Python):**
   - Provee `query`, `context`, `impact`, `trace`, `detect_changes` y `rename`.
   - Verificar `gitnexus status` antes de confiar en resultados.
   - Para refrescar el índice sin sobrescribir reglas: `npx gitnexus analyze --index-only`.
   - Para múltiples subagentes en paralelo (solo lectura o módulos independientes), usa `tools/iniciar-gitnexus-mcp.bat` y la configuración de `.agent/mcp/mcp.multiagente.ejemplo.json` (`http://127.0.0.1:3111/mcp`).

2. **`playwright-sesion-activa` (Pruebas Visuales sin Incógnito):**
   - Se conecta al navegador abierto por `tools/abrir-chrome-reto-iguana.bat` en `http://127.0.0.1:9222`.
   - Conserva cookies y sesión autenticada dentro de `.agent/browser-profile` (excluido en `.gitignore`).

3. **Servicios Opcionales y CLI Bajo Demanda:**
   - **`hindsight`:** Memoria semántica de largo plazo (mantener `"disabled": true` hasta iniciar su servicio local).
   - **Pruebas destructivas / carga (`Pest`, `Harness2`, `k6`, `Python`):** Ejecutar automáticamente vía CLI cuando el agente ejecutor o validador lo necesite, sin inflar el contexto de cada turno con herramientas MCP ociosas.
