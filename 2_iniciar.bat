@echo off
setlocal
title TeamTask - Servidor
cd /d "%~dp0"

call "%~dp0_comun.bat"
if errorlevel 1 goto :fin_error

rem --- Si todavia no esta instalado, instalar primero
if not exist "%PROJ%\vendor\autoload.php" goto :instalar
if not exist "%PROJ%\.env" goto :instalar
if not exist "%PROJ%\.teamtask_instalado_v2" goto :instalar
goto :puerto

:instalar
echo El proyecto no esta instalado todavia. Instalando...
echo.
call "%~dp01_instalar.bat" auto
if errorlevel 1 exit /b 1

rem --- Buscar un puerto libre a partir del 8000
:puerto
set /a PORT=8000
:buscar
netstat -ano | findstr /r /c:":%PORT% .*LISTENING" >nul
if errorlevel 1 goto :libre
set /a PORT+=1
if %PORT% GTR 8020 goto :sin_puerto
goto :buscar

:libre
cd /d "%PROJ%"
echo ================================================
echo   TeamTask funcionando en:
echo   http://127.0.0.1:%PORT%
echo   Pulsa CTRL+C para detener el servidor.
echo ================================================
echo.
start "" cmd /c "timeout /t 4 /nobreak >nul & start http://127.0.0.1:%PORT%"
php artisan serve --host=127.0.0.1 --port=%PORT%
echo.
echo Servidor detenido.
pause
exit /b 0

:sin_puerto
echo [ERROR] No hay puertos libres entre 8000 y 8020.
goto :fin_error

:fin_error
echo.
pause
exit /b 1
