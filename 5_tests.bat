@echo off
setlocal
title TeamTask - Ejecutar tests
cd /d "%~dp0"

call "%~dp0_comun.bat"
if errorlevel 1 goto :fin_error
if not exist "%PROJ%\artisan" goto :no_instalado

cd /d "%PROJ%"
php artisan config:clear >nul
php artisan test
echo.
pause
exit /b %errorlevel%

:no_instalado
echo [ERROR] Aun no esta instalado. Ejecuta primero 1_instalar.bat
goto :fin_error

:fin_error
echo.
pause
exit /b 1
