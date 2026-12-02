@echo off
setlocal
title TeamTask - 1. Instalar
cd /d "%~dp0"
echo ================================================
echo   TeamTask - Instalacion
echo ================================================
echo.

call "%~dp0_comun.bat"
if errorlevel 1 goto :fin_error

rem ---------- 1) Crear el proyecto Laravel si no existe ----------
if exist "%PROJ%\artisan" goto :hay_laravel
if exist "%PROJ%\" goto :carpeta_rota
echo [1/6] Creando proyecto Laravel. Puede tardar varios minutos
echo       y necesita conexion a internet...
call composer create-project laravel/laravel "%PROJ%" --prefer-dist --no-interaction
if errorlevel 1 goto :fin_error
goto :copiar

:hay_laravel
echo [1/6] Proyecto Laravel ya existe. Se reutiliza.

rem ---------- 2) Copiar los archivos de TeamTask encima ----------
:copiar
if exist "%RAIZ%artisan" goto :sin_copia
echo [2/6] Copiando archivos de TeamTask al proyecto...
robocopy "%RAIZ%." "%PROJ%" /E /XD teamtask vendor node_modules .git /XF *.bat *.zip /NFL /NDL /NJH /NJS /NP >nul
if errorlevel 8 goto :fin_error
goto :entorno
:sin_copia
echo [2/6] Los archivos ya estan dentro del proyecto Laravel.

rem ---------- 3) Configurar .env y SQLite ----------
:entorno
cd /d "%PROJ%"
echo [3/6] Configurando .env y base de datos SQLite...
if not exist ".env" copy ".env.example" ".env" >nul
powershell -NoProfile -Command "$p=(Resolve-Path '.env'); $l=Get-Content $p | ForEach-Object { $_ -replace '^DB_CONNECTION=.*','DB_CONNECTION=sqlite' -replace '^DB_DATABASE=.*','#DB_DATABASE=' }; [IO.File]::WriteAllLines($p,$l)"
if not exist "database\database.sqlite" type nul > "database\database.sqlite"

rem ---------- 4) Dependencias y clave ----------
echo [4/6] Comprobando dependencias y clave de la aplicacion...
if not exist "vendor\autoload.php" call composer install --no-interaction
if errorlevel 1 goto :fin_error
findstr /b /c:"APP_KEY=base64:" ".env" >nul
if errorlevel 1 php artisan key:generate --force
if errorlevel 1 goto :fin_error

rem El test de ejemplo de Laravel espera 200 en "/", pero esta app
rem redirige (302) al login. Se ajusta para que los tests pasen.
if exist "tests\Feature\ExampleTest.php" powershell -NoProfile -Command "(Get-Content 'tests\Feature\ExampleTest.php' -Raw) -replace 'assertStatus\(200\)','assertStatus(302)' | Set-Content 'tests\Feature\ExampleTest.php' -NoNewline"

rem ---------- 5) Base de datos ----------
if exist ".teamtask_instalado_v2" goto :solo_migrar
echo [5/6] Creando tablas y datos de ejemplo...
php artisan migrate:fresh --seed --force
if errorlevel 1 goto :fin_error
echo ok> ".teamtask_instalado_v2"
goto :limpiar

:solo_migrar
echo [5/6] Ya estaba instalado: se aplican solo migraciones nuevas
echo       (tus datos NO se borran).
php artisan migrate --force
if errorlevel 1 goto :fin_error

rem ---------- 6) Limpiar caches ----------
:limpiar
echo [6/6] Limpiando caches...
php artisan optimize:clear >nul

echo.
echo ================================================
echo   INSTALACION COMPLETADA
echo   Ejecuta ahora:  2_iniciar.bat
echo   Para entrar, escribe cualquier nombre de 3+ letras.
echo ================================================
if /i not "%1"=="auto" pause
exit /b 0

:carpeta_rota
echo.
echo [ERROR] Existe la carpeta "teamtask" pero no contiene Laravel
echo         (una instalacion anterior se interrumpio).
echo         Borra esa carpeta y vuelve a ejecutar este script.
goto :fin_error

:fin_error
echo.
echo ************************************************
echo   La instalacion se detuvo por un ERROR.
echo   Lee el mensaje de arriba para ver el motivo.
echo ************************************************
pause
exit /b 1
