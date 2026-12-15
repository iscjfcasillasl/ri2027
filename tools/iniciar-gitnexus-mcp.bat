@echo off
setlocal

:: ============================================================================
:: Indexador (--index-only) y Servidor MCP HTTP Compartido de GitNexus (v4.2)
:: ============================================================================

cd /d "C:\xampp\htdocs\retoiguana"

echo [1/2] Actualizando indice de GitNexus sin sobrescribir reglas...
call npx -y gitnexus analyze --index-only

echo [2/2] Iniciando servidor MCP HTTP compartido en http://127.0.0.1:3111/mcp ...
call npx -y gitnexus mcp --http --port 3111

endlocal
