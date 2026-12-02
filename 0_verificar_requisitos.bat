@echo off
setlocal
set "XDEBUG_MODE=off"
title TeamTask - 0. Verificar requisitos
echo ================================================
echo   TeamTask - Verificacion de requisitos
echo ================================================
echo.

where php >nul 2>&1
if errorlevel 1 if exist "C:\xampp\php\php.exe" set "PATH=C:\xampp\php;%PATH%"

where php >nul 2>&1
if errorlevel 1 goto :sin_php
echo PHP (necesario 8.2 o superior):
php -v | findstr /b "PHP"
php -r "exit(version_compare(PHP_VERSION,'8.2.0','>=')?0:1);"
if errorlevel 1 (echo   [FALTA] Version de PHP demasiado antigua) else (echo   [OK]    Version valida)
echo.
echo Extensiones obligatorias:
for %%X in (pdo_sqlite sqlite3 mbstring openssl fileinfo tokenizer xml ctype) do call :chk %%X
echo.
echo Extensiones recomendadas (para Composer y tests):
for %%X in (zip curl dom xmlwriter) do call :chk %%X
goto :composer

:sin_php
echo   [FALTA] PHP no esta en el PATH.

:composer
echo.
echo Composer:
where composer >nul 2>&1
if errorlevel 1 (echo   [FALTA] Composer no encontrado) else (echo   [OK]    Composer instalado)
echo.
echo Puerto 8000:
netstat -ano | findstr /r /c:":8000 .*LISTENING" >nul
if errorlevel 1 (echo   [OK]    Libre) else (echo   [AVISO] Ocupado - 2_iniciar.bat usara otro puerto)
echo.
echo Node.js / npm NO son necesarios para este proyecto.
echo.
pause
exit /b 0

:chk
php -d xdebug.mode=off -r "exit(extension_loaded('%1')?0:1);"
if errorlevel 1 (echo   [FALTA] %1) else (echo   [OK]    %1)
exit /b 0
