@echo off
setlocal enabledelayedexpansion

:: ============================================================================
:: Asistente de Relevo Seguro entre PC y Laptop via GitHub — Reto Iguana v4.2
:: (Evita usar Google Drive en la carpeta activa del repositorio)
:: ============================================================================

cd /d "C:\xampp\htdocs\retoiguana"

for /f "delims=" %%b in ('git rev-parse --abbrev-ref HEAD 2^>nul') do set "BRANCH=%%b"
if "%BRANCH%"=="" (
    echo [ERROR] Esta carpeta no tiene un repositorio Git inicializado.
    pause
    exit /b 1
)

echo ============================================================================
echo  RELEVO ENTRE EQUIPOS — RETO IGUANA  (Rama actual: %BRANCH%)
echo ============================================================================
echo  1. Recibir cambios del otro equipo (git pull + refrescar GitNexus)
echo  2. Revisar estado y preparar relevo (git status + deteccion de sensibles)
echo  3. Salir
echo ============================================================================
set /p OPC="Selecciona una opcion [1-3]: "

if "%OPC%"=="1" (
    echo.
    echo [1/2] Trayendo cambios desde origin/%BRANCH% ...
    git pull origin %BRANCH%
    echo [2/2] Actualizando indice local de GitNexus sin tocar reglas...
    call npx -y gitnexus analyze --index-only
    echo.
    echo [INFO] Recuerda ejecutar "composer install" o migraciones solo si hubo cambios en dependencias o BD.
    pause
    exit /b 0
)

if "%OPC%"=="2" (
    echo.
    echo [INFO] Estado actual de Git:
    git status -s
    echo.
    echo [RECORDATORIO] Nunca subas .env, *.sql, *.pem, *.key, *AccessKey*.csv ni .agent/browser-profile/
    echo [RECORDATORIO] Si estas en "main", cambia a una rama de trabajo (ej. git checkout -b dev) para relevos diarios.
    echo Cuando estes listo, indica en Antigravity: "guarda avance y subelo a la rama %BRANCH%".
    pause
    exit /b 0
)

endlocal
exit /b 0
