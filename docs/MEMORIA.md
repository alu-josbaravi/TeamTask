# Memoria técnica

## Arquitectura
Patrón MVC de Laravel. `Task` es el objeto de dominio; `TaskController` y `SessionController`
procesan los datos y las vistas Blade (`layouts/app`, `login`, `tasks/index`, `tasks/form` y el parcial
`tasks/_card`) generan la interfaz.

## Sesiones y tableros por miembro
Al iniciar sesión se normaliza el nombre (espacios y mayúsculas) y se guardan en sesión `member_name`
(para mostrar) y `member_key` (en minúsculas, identifica el tablero). La tabla `tasks` tiene la columna
`member`. El modelo ofrece `scopeOwnedBy()` y todas las consultas del controlador se limitan al tablero
actual. Si una tarea no pertenece al miembro, el controlador responde 404 (`ownTask()`).
Un nombre nuevo recibe las tareas de ejemplo (`Task::createDefaultsFor()`).

## Flujo cliente-servidor
Los formularios tradicionales usan GET y POST/PATCH. La alta rápida, el cambio de estado, la eliminación
y las estadísticas usan `fetch` con token CSRF y JSON. El servidor devuelve la tarjeta ya renderizada
(`html`) al crear, de modo que Blade es la única fuente de marcado.

## Arrays, matrices y objetos
- PHP: estados, prioridades y mensajes son arrays de configuración. `stats()` construye una matriz
  estado × prioridad con una única consulta agrupada.
- JavaScript: `AppState` es un objeto propio; `deletedIds`, `createdIds` y `matrix` son arrays;
  `Date`, `URL`, `FormData`, `window` y `console` son objetos predefinidos.

## Pruebas de aceptación (automatizadas con `5_tests.bat`)
1. No se accede a tareas sin sesión.
2. Un nombre nuevo recibe 3 tareas y no se duplican al volver a entrar.
3. Cada miembro solo ve y modifica su tablero (404 en tareas ajenas).
4. Se puede crear, filtrar, cambiar de estado y eliminar una tarea.
5. Los errores de validación se muestran al usuario en español.
6. La matriz estadística coincide con los registros.
7. La interfaz se adapta a móvil y la vista de impresión oculta controles (comprobación manual).
