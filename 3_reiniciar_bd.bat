@echo off
setlocal
title TeamTask - Reiniciar base de datos
cd /d "%~dp0"

call "%~dp0_comun.bat"
if errorlevel 1 goto :fin_error
if not exist "%PROJ%\artisan" goto :no_instalado

echo ================================================
echo   ATENCION: se BORRARAN todas las tareas y se
echo   volveran a crear los 3 datos de ejemplo.
echo ================================================
set "R="
set /p "R=Escribe S para continuar o cualquier otra tecla para cancelar: "
if /i not "%R%"=="S" goto :cancelado

cd /d "%PROJ%"
if not exist "database\database.sqlite" type nul > "database\database.sqlite"
php artisan migrate:fresh --seed --force
if errorlevel 1 goto :fin_error
php artisan optimize:clear >nul
echo ok> ".teamtask_instalado_v2"
echo.
echo Base de datos reiniciada correctamente.
pause
exit /b 0

:cancelado
echo Cancelado. No se ha modificado nada.
pause
exit /b 0

:no_instalado
echo [ERROR] Aun no esta instalado. Ejecuta primero 1_instalar.bat
goto :fin_error

:fin_error
echo.
pause
exit /b 1
