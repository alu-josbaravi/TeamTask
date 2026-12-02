# TeamTask - Proyecto de aplicación web en grupo

Aplicación web para gestionar las tareas de un equipo. Preparada para Laravel 11/12.
**Cada nombre de usuario tiene su propio tablero**: un nombre nuevo empieza con 3 tareas de ejemplo
y nadie ve ni modifica las tareas de otro.

## Arranque rápido en Windows
1. Extrae este zip en una carpeta (por ejemplo `C:\TeamTask`).
2. Doble clic en `0_verificar_requisitos.bat` (PHP 8.2+, Composer y extensiones).
3. Doble clic en `2_iniciar.bat`: instala todo la primera vez y abre el navegador.

| Archivo | Función |
|---|---|
| `0_verificar_requisitos.bat` | Comprueba PHP, Composer y extensiones |
| `1_instalar.bat` | Crea Laravel, copia la app, configura SQLite y crea las tablas |
| `2_iniciar.bat` | Arranca el servidor (puerto libre desde 8000) y abre el navegador |
| `3_reiniciar_bd.bat` | Borra todos los datos y deja la base como recién instalada |
| `4_limpiar_cache.bat` | Limpia cachés y regenera el autoload |
| `5_tests.bat` | Ejecuta las pruebas automáticas |

No hace falta Node.js ni npm: el CSS y el JS están en `public/`.

## Instalación manual (cualquier sistema)
```bash
composer create-project laravel/laravel teamtask
cd teamtask
```
Copia el contenido de esta entrega (sin los .bat) sobre el proyecto y ejecuta:
```bash
php artisan migrate:fresh --seed
php artisan serve
```
Abre http://127.0.0.1:8000 y escribe un nombre de al menos 3 caracteres.

## Requisitos cubiertos
- Laravel: rutas, controladores, modelo, migración, seeder, middleware y vistas Blade con parcial.
- PHP: funciones, arrays de configuración y matriz de estadísticas estado × prioridad.
- Sesiones (`member_name`, `member_key`) y variables globales mediante `config/teamtask.php`.
- GET para filtros y páginas; POST/PATCH/DELETE para operaciones.
- HTML/CSS responsive, accesible (etiquetas, foco visible, `aria-live`, enlace de salto) y vista de impresión.
- JavaScript: objeto propio `AppState`, arrays y matrices, objetos predefinidos (`Date`, `URL`, `FormData`, `window`, `console`).
- DOM dinámico: filtro en vivo, alta rápida, cambio de estado y eliminación sin recargar.
- Ventanas: `confirm`, `window.open` para imprimir, eventos `load`, `afterprint`, `online` y `offline`.
- Cliente-servidor con `fetch`, token CSRF y respuestas JSON.
- Pruebas automáticas en `tests/Feature/TeamTaskTest.php`.

## Reparto sugerido
1. Backend: modelo, migración y controladores.
2. Frontend: Blade, CSS y accesibilidad.
3. JavaScript: DOM, ventanas y peticiones `fetch`.
4. Calidad: pruebas, documentación y exposición.
