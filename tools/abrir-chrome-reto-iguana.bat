@echo off
setlocal enabledelayedexpansion

:: ============================================================================
:: Lanzador de Chrome con Sesion Persistente (CDP 9222) — Reto Iguana v4.2
:: ============================================================================

set "PORT=9222"
set "PROFILE_DIR=C:\xampp\htdocs\retoiguana\.agent\browser-profile"
set "APP_URL=http://localhost/retoiguana"

netstat -ano | findstr ":%PORT% " | findstr "LISTENING" >nul
if %errorlevel%==0 (
    echo [INFO] Ya existe una sesion de Chrome escuchando en el puerto %PORT%.
    echo [INFO] Los agentes ya pueden conectarse a http://127.0.0.1:%PORT%
    pause
    exit /b 0
)

set "CHROME_EXE="
if exist "%ProgramFiles%\Google\Chrome\Application\chrome.exe" (
    set "CHROME_EXE=%ProgramFiles%\Google\Chrome\Application\chrome.exe"
) else if exist "%ProgramFiles(x86)%\Google\Chrome\Application\chrome.exe" (
    set "CHROME_EXE=%ProgramFiles(x86)%\Google\Chrome\Application\chrome.exe"
) else if exist "%LocalAppData%\Google\Chrome\Application\chrome.exe" (
    set "CHROME_EXE=%LocalAppData%\Google\Chrome\Application\chrome.exe"
)

if "%CHROME_EXE%"=="" (
    echo [ERROR] No se encontro chrome.exe en las rutas estandar.
    pause
    exit /b 1
)

if not exist "%PROFILE_DIR%" (
    mkdir "%PROFILE_DIR%"
)

echo [OK] Iniciando Chrome con perfil persistente en: %PROFILE_DIR%
echo [OK] Puerto CDP activo en: http://127.0.0.1:%PORT%

start "" "%CHROME_EXE%" ^
    --remote-debugging-port=%PORT% ^
    --user-data-dir="%PROFILE_DIR%" ^
    --no-first-run ^
    --no-default-browser-check ^
    "%APP_URL%"

endlocal
exit /b 0
