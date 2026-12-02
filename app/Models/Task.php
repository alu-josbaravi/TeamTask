<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Task extends Model
{
    use HasFactory;

    protected $fillable = ['member','title','description','status','priority','assigned_to','due_date'];
    protected $casts = ['due_date' => 'date'];

    /** Limita la consulta al tablero de un miembro. */
    public function scopeOwnedBy(Builder $query, string $member): Builder
    {
        return $query->where('member', $member);
    }

    /** Una tarea está vencida si su fecha ya pasó (hoy no cuenta) y no está terminada. */
    public function isOverdue(): bool
    {
        return $this->due_date !== null
            && $this->status !== 'done'
            && $this->due_date->lt(today());
    }

    /** Crea las tareas de ejemplo para un tablero nuevo. */
    public static function createDefaultsFor(string $member): void
    {
        $tasks = [
            ['title' => 'Diseñar interfaz', 'description' => 'Boceto de las pantallas principales.', 'status' => 'doing', 'priority' => 'high', 'assigned_to' => 'Ana', 'due_date' => now()->addDays(5)->toDateString()],
            ['title' => 'Crear pruebas', 'description' => 'Pruebas de aceptación de la aplicación.', 'status' => 'pending', 'priority' => 'medium', 'assigned_to' => 'Luis', 'due_date' => now()->addDays(10)->toDateString()],
            ['title' => 'Preparar exposición', 'description' => 'Presentación final del proyecto.', 'status' => 'pending', 'priority' => 'high', 'assigned_to' => 'Equipo', 'due_date' => now()->addDays(14)->toDateString()],
        ];
        foreach ($tasks as $task) {
            static::create($task + ['member' => $member]);
        }
    }
}
