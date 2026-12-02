@echo off
rem ===============================================================
rem  _comun.bat - lo usan los demas .bat. NO lo ejecutes solo.
rem  Comprueba PHP, Composer y extensiones, y calcula la carpeta
rem  del proyecto Laravel (variable PROJ).
rem ===============================================================
set "RAIZ=%~dp0"
set "XDEBUG_MODE=off"

rem --- Si PHP no esta en el PATH, probar con XAMPP
where php >nul 2>&1
if errorlevel 1 if exist "C:\xampp\php\php.exe" set "PATH=C:\xampp\php;%PATH%"

where php >nul 2>&1
if errorlevel 1 goto :sin_php

php -r "exit(version_compare(PHP_VERSION,'8.2.0','>=')?0:1);"
if errorlevel 1 goto :php_viejo

where composer >nul 2>&1
if errorlevel 1 goto :sin_composer

set "FALTAN="
for %%X in (pdo_sqlite sqlite3 mbstring openssl fileinfo tokenizer xml ctype) do call :chk %%X
if defined FALTAN goto :faltan_ext

rem --- Carpeta del proyecto: si hay artisan aqui, es esta; si no, .\teamtask
set "PROJ=%RAIZ%teamtask"
if exist "%RAIZ%artisan" set "PROJ=%RAIZ:~0,-1%"
exit /b 0

:chk
php -d xdebug.mode=off -r "exit(extension_loaded('%1')?0:1);"
if errorlevel 1 set "FALTAN=%FALTAN% %1"
exit /b 0

:sin_php
echo.
echo [ERROR] PHP no esta instalado o no esta en el PATH.
echo         Instala PHP 8.2 o superior (XAMPP, Laragon o php.net)
echo         y anade su carpeta al PATH de Windows.
exit /b 1

:php_viejo
echo.
echo [ERROR] Se necesita PHP 8.2 o superior. Tu version es:
php -v | findstr /b "PHP"
exit /b 1

:sin_composer
echo.
echo [ERROR] Composer no esta instalado o no esta en el PATH.
echo         Descargalo de https://getcomposer.org/download/
echo         (cierra y vuelve a abrir esta ventana despues de instalarlo).
exit /b 1

:faltan_ext
echo.
echo [ERROR] Faltan extensiones de PHP:%FALTAN%
echo         Ejecuta "php --ini" para ver donde esta tu php.ini, abrelo
echo         y quita el punto y coma (;) de las lineas extension=...
echo         correspondientes. Despues vuelve a ejecutar este script.
exit /b 1
