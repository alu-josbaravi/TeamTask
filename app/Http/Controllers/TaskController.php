<?php
namespace App\Http\Controllers;

use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TaskController extends Controller
{
    /** Clave del tablero del miembro con sesión iniciada. */
    private function member(): string
    {
        return (string) session('member_key');
    }

    /** Solo se puede tocar una tarea del propio tablero; si no, 404. */
    private function ownTask(Task $task): Task
    {
        abort_unless($task->member === $this->member(), 404);
        return $task;
    }

    private function rules(): array
    {
        return [
            'title' => ['required','string','max:120'],
            'description' => ['nullable','string','max:1000'],
            'status' => ['required', Rule::in(array_keys(config('teamtask.statuses')))],
            'priority' => ['required', Rule::in(array_keys(config('teamtask.priorities')))],
            'assigned_to' => ['nullable','string','max:60'],
            'due_date' => ['nullable','date'],
        ];
    }

    private function validated(Request $request, ?array $rules = null): array
    {
        return $request->validate(
            $rules ?? $this->rules(),
            config('teamtask.validation.messages'),
            config('teamtask.validation.attributes')
        );
    }

    public function index(Request $request)
    {
        $query = Task::ownedBy($this->member())->orderByDesc('id');

        $status = (string) $request->query('status', '');
        if (array_key_exists($status, config('teamtask.statuses'))) {
            $query->where('status', $status);
        }

        $q = trim((string) $request->query('q', ''));
        if ($q !== '') {
            $query->where('title', 'like', '%'.$q.'%');
        }

        return view('tasks.index', ['tasks' => $query->get()]);
    }

    public function create()
    {
        return view('tasks.form', ['task' => new Task()]);
    }

    public function store(Request $request)
    {
        $task = Task::create($this->validated($request) + ['member' => $this->member()]);

        if ($request->expectsJson()) {
            return response()->json([
                'task' => $task,
                'html' => view('tasks._card', ['task' => $task])->render(),
                'message' => 'Tarea creada',
            ], 201);
        }
        return redirect()->route('tasks.index')->with('ok', 'Tarea creada.');
    }

    public function edit(Task $task)
    {
        return view('tasks.form', ['task' => $this->ownTask($task)]);
    }

    public function update(Request $request, Task $task)
    {
        $this->ownTask($task)->update($this->validated($request));

        if ($request->expectsJson()) {
            return response()->json(['task' => $task->fresh(), 'message' => 'Tarea actualizada']);
        }
        return redirect()->route('tasks.index')->with('ok', 'Tarea actualizada.');
    }

    /** Cambio rápido de estado (lo usa fetch desde la tarjeta). */
    public function status(Request $request, Task $task): JsonResponse
    {
        $this->ownTask($task);
        $data = $this->validated($request, [
            'status' => ['required', Rule::in(array_keys(config('teamtask.statuses')))],
        ]);
        $task->update($data);

        return response()->json(['task' => $task->fresh(), 'message' => 'Estado actualizado']);
    }

    public function destroy(Request $request, Task $task)
    {
        $this->ownTask($task)->delete();

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Tarea eliminada']);
        }
        return redirect()->route('tasks.index')->with('ok', 'Tarea eliminada.');
    }

    /** Matriz estado x prioridad del tablero actual. */
    public function stats(): JsonResponse
    {
        $statuses = config('teamtask.statuses');
        $priorities = config('teamtask.priorities');

        $matrix = [];
        foreach (array_keys($statuses) as $status) {
            foreach (array_keys($priorities) as $priority) {
                $matrix[$status][$priority] = 0;
            }
        }

        $rows = Task::ownedBy($this->member())
            ->selectRaw('status, priority, COUNT(*) as total')
            ->groupBy('status', 'priority')
            ->get();

        foreach ($rows as $row) {
            $matrix[$row->status][$row->priority] = (int) $row->total;
        }

        return response()->json([
            'matrix' => $matrix,
            'statuses' => $statuses,
            'priorities' => $priorities,
            'total' => Task::ownedBy($this->member())->count(),
        ]);
    }
}
