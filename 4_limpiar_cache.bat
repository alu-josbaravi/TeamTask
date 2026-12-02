@echo off
setlocal
title TeamTask - Limpiar cache
cd /d "%~dp0"

call "%~dp0_comun.bat"
if errorlevel 1 goto :fin_error
if not exist "%PROJ%\artisan" goto :no_instalado

cd /d "%PROJ%"
echo Limpiando caches de Laravel...
php artisan optimize:clear
if errorlevel 1 goto :fin_error
php artisan view:clear
echo.
echo Regenerando autoload de Composer...
call composer dump-autoload
if errorlevel 1 goto :fin_error
echo.
echo Listo. Si algo fallaba por cache, ya deberia funcionar.
pause
exit /b 0

:no_instalado
echo [ERROR] Aun no esta instalado. Ejecuta primero 1_instalar.bat
goto :fin_error

:fin_error
echo.
pause
exit /b 1
