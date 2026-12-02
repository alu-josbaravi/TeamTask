<?php
namespace App\Http\Controllers;

use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class SessionController extends Controller
{
    public function create(Request $request)
    {
        if ($request->session()->has('member_key')) {
            return redirect()->route('tasks.index');
        }
        return view('login');
    }

    public function store(Request $request)
    {
        $data = $request->validate(
            ['name' => ['required', 'string', 'min:3', 'max:60']],
            config('teamtask.validation.messages'),
            config('teamtask.validation.attributes')
        );

        // Se normalizan los espacios: "  Ana   Lopez " -> "Ana Lopez".
        $name = trim(preg_replace('/\s+/', ' ', $data['name']));
        if (mb_strlen($name) < 3) {
            throw ValidationException::withMessages(['name' => 'El campo nombre debe tener al menos 3 caracteres.']);
        }

        // La clave (minúsculas) identifica el tablero: "Ana" y "ana" son el mismo.
        $key = mb_strtolower($name);

        $request->session()->regenerate();
        $request->session()->put(['member_name' => $name, 'member_key' => $key]);

        // Un nombre nuevo empieza con las tareas por defecto.
        if (!Task::ownedBy($key)->exists()) {
            Task::createDefaultsFor($key);
        }

        return redirect()->route('tasks.index')->with('ok', 'Sesión iniciada.');
    }

    public function destroy(Request $request)
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}
