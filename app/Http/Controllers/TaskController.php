<?php

namespace App\Http\Controllers;

use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TaskController extends Controller
{
    /**
     * Obtiene la clave del miembro que tiene la sesión iniciada.
     * Se usa para que cada usuario solo vea y gestione sus tareas.
     */
    private function member(): string
    {
        return (string) session('member_key');
    }

    /**
     * Comprueba que la tarea pertenece al usuario actual.
     * Si no es suya, devuelve error 404.
     */
    private function ownTask(Task $task): Task
    {
        abort_unless($task->member === $this->member(), 404);

        return $task;
    }

    /**
     * Reglas de validación comunes para crear y editar tareas.
     */
    private function rules(): array
    {
        return [
            // Título obligatorio, texto y máximo 120 caracteres
            'title' => ['required', 'string', 'max:120'],

            // Descripción opcional
            'description' => ['nullable', 'string', 'max:1000'],

            // Estado obligatorio y debe existir en la configuración
            'status' => [
                'required',
                Rule::in(array_keys(config('teamtask.statuses')))
            ],

            // Prioridad obligatoria y válida
            'priority' => [
                'required',
                Rule::in(array_keys(config('teamtask.priorities')))
            ],

            // Persona asignada (opcional)
            'assigned_to' => ['nullable', 'string', 'max:60'],

            // Fecha límite (opcional)
            'due_date' => ['nullable', 'date'],
        ];
    }

    /**
     * Ejecuta la validación usando:
     * - Las reglas indicadas.
     * - Los mensajes personalizados.
     * - Los nombres personalizados de los campos.
     */
    private function validated(Request $request, ?array $rules = null): array
    {
        return $request->validate(
            $rules ?? $this->rules(),
            config('teamtask.validation.messages'),
            config('teamtask.validation.attributes')
        );
    }

    /**
     * Muestra el listado de tareas.
     * Permite filtrar por estado y buscar por título.
     */
    public function index(Request $request)
    {
        // Solo tareas del usuario actual
        $query = Task::ownedBy($this->member())
            ->orderByDesc('id');

        // Filtro por estado
        $status = (string) $request->query('status', '');

        if (array_key_exists($status, config('teamtask.statuses'))) {
            $query->where('status', $status);
        }

        // Búsqueda por texto en el título
        $q = trim((string) $request->query('q', ''));

        if ($q !== '') {
            $query->where('title', 'like', '%' . $q . '%');
        }

        // Cargar vista con las tareas encontradas
        return view('tasks.index', [
            'tasks' => $query->get()
        ]);
    }

    /**
     * Muestra el formulario para crear una tarea.
     */
    public function create()
    {
        return view('tasks.form', [
            'task' => new Task()
        ]);
    }

    /**
     * Guarda una nueva tarea.
     */
    public function store(Request $request)
    {
        // Validar datos y añadir el propietario
        $task = Task::create(
            $this->validated($request) + [
                'member' => $this->member()
            ]
        );

        // Si la petición viene por AJAX/Fetch
        if ($request->expectsJson()) {

            return response()->json([
                'task' => $task,

                // HTML de la tarjeta para actualizar la interfaz
                'html' => view('tasks._card', [
                    'task' => $task
                ])->render(),

                'message' => 'Tarea creada',
            ], 201);
        }

        // Si viene desde un formulario normal
        return redirect()
            ->route('tasks.index')
            ->with('ok', 'Tarea creada.');
    }

    /**
     * Muestra el formulario de edición.
     */
    public function edit(Task $task)
    {
        return view('tasks.form', [
            'task' => $this->ownTask($task)
        ]);
    }

    /**
     * Actualiza una tarea existente.
     */
    public function update(Request $request, Task $task)
    {
        // Verificar que es del usuario
        $this->ownTask($task);

        // Actualizar con datos validados
        $task->update(
            $this->validated($request)
        );

        // Respuesta AJAX
        if ($request->expectsJson()) {

            return response()->json([
                'task' => $task->fresh(),
                'message' => 'Tarea actualizada'
            ]);
        }

        // Respuesta normal
        return redirect()
            ->route('tasks.index')
            ->with('ok', 'Tarea actualizada.');
    }

    /**
     * Cambio rápido de estado desde JavaScript (fetch).
     */
    public function status(Request $request, Task $task): JsonResponse
    {
        // Comprobar propiedad de la tarea
        $this->ownTask($task);

        // Validar únicamente el estado
        $data = $this->validated($request, [
            'status' => [
                'required',
                Rule::in(array_keys(config('teamtask.statuses')))
            ],
        ]);

        // Actualizar estado
        $task->update($data);

        return response()->json([
            'task' => $task->fresh(),
            'message' => 'Estado actualizado'
        ]);
    }

    /**
     * Elimina una tarea.
     */
    public function destroy(Request $request, Task $task)
    {
        // Verificar que la tarea pertenece al usuario
        $this->ownTask($task);

        // Eliminar registro
        $task->delete();

        // Respuesta AJAX
        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Tarea eliminada'
            ]);
        }

        // Respuesta normal
        return redirect()
            ->route('tasks.index')
            ->with('ok', 'Tarea eliminada.');
    }

    /**
     * Genera estadísticas del tablero actual.
     * Devuelve una matriz:
     * estado -> prioridad -> cantidad
     */
    public function stats(): JsonResponse
    {
        // Configuración de estados y prioridades
        $statuses = config('teamtask.statuses');
        $priorities = config('teamtask.priorities');

        // Inicializar matriz con ceros
        $matrix = [];

        foreach (array_keys($statuses) as $status) {

            foreach (array_keys($priorities) as $priority) {

                $matrix[$status][$priority] = 0;
            }
        }

        // Obtener número de tareas agrupadas
        // por estado y prioridad
        $rows = Task::ownedBy($this->member())
            ->selectRaw('status, priority, COUNT(*) as total')
            ->groupBy('status', 'priority')
            ->get();

        // Rellenar la matriz con los datos reales
        foreach ($rows as $row) {

            $matrix[$row->status][$row->priority] =
                (int) $row->total;
        }

        // Devolver estadísticas en formato JSON
        return response()->json([
            'matrix' => $matrix,
            'statuses' => $statuses,
            'priorities' => $priorities,

            // Número total de tareas del usuario
            'total' => Task::ownedBy($this->member())->count(),
        ]);
    }
}