<?php

namespace App\Http\Controllers;

use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class SessionController extends Controller
{
    /**
     * Muestra el formulario de inicio de sesión.
     */
    public function create(Request $request)
    {
        // Si el usuario ya tiene una sesión iniciada,
        // se le redirige directamente al listado de tareas.
        if ($request->session()->has('member_key')) {
            return redirect()->route('tasks.index');
        }

        // Si no ha iniciado sesión, mostrar el formulario login.
        return view('login');
    }

    /**
     * Procesa el inicio de sesión.
     */
    public function store(Request $request)
    {
        // Validar que el nombre existe y tiene entre 3 y 60 caracteres.
        $data = $request->validate(
            [
                'name' => [
                    'required',
                    'string',
                    'min:3',
                    'max:60'
                ]
            ],
            config('teamtask.validation.messages'),
            config('teamtask.validation.attributes')
        );

        /*
         * Limpiar el nombre introducido:
         * - Elimina espacios repetidos.
         * - Elimina espacios al principio y al final.
         *
         * Ejemplo:
         * "   Ana     Lopez   "
         * pasa a ser:
         * "Ana Lopez"
         */
        $name = trim(
            preg_replace('/\s+/', ' ', $data['name'])
        );

        /*
         * Comprobación adicional.
         * Después de limpiar espacios, el nombre todavía
         * debe tener al menos 3 caracteres.
         */
        if (mb_strlen($name) < 3) {

            throw ValidationException::withMessages([
                'name' => 'El campo nombre debe tener al menos 3 caracteres.'
            ]);
        }

        /*
         * Se genera una clave única para identificar
         * el tablero del usuario.
         *
         * Se convierte todo a minúsculas para que:
         *
         * "Ana"
         * "ANA"
         * "ana"
         *
         * sean considerados el mismo usuario.
         */
        $key = mb_strtolower($name);

        /*
         * Regenera el identificador de sesión.
         * Esto mejora la seguridad y evita ataques
         * de fijación de sesión.
         */
        $request->session()->regenerate();

        /*
         * Guardar en sesión:
         *
         * member_name -> nombre mostrado al usuario
         * member_key  -> identificador interno
         */
        $request->session()->put([
            'member_name' => $name,
            'member_key'  => $key
        ]);

        /*
         * Si este usuario entra por primera vez y no tiene
         * tareas creadas, se generan las tareas iniciales
         * definidas por la aplicación.
         */
        if (!Task::ownedBy($key)->exists()) {
            Task::createDefaultsFor($key);
        }

        // Redirigir al listado de tareas mostrando mensaje.
        return redirect()
            ->route('tasks.index')
            ->with('ok', 'Sesión iniciada.');
    }

    /**
     * Cerrar sesión.
     */
    public function destroy(Request $request)
    {
        /*
         * Elimina todos los datos almacenados en la sesión.
         */
        $request->session()->invalidate();

        /*
         * Genera un nuevo token CSRF para la siguiente sesión.
         */
        $request->session()->regenerateToken();

        // Volver a la pantalla de login.
        return redirect()->route('login');
    }
}