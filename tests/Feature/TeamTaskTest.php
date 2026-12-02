<?php
namespace Tests\Feature;

use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeamTaskTest extends TestCase
{
    use RefreshDatabase;

    /** Simula una sesión iniciada con ese nombre. */
    private function login(string $name = 'Ana'): static
    {
        return $this->withSession(['member_name' => $name, 'member_key' => mb_strtolower($name)]);
    }

    private function makeTask(string $member, array $extra = []): Task
    {
        return Task::create($extra + [
            'member' => $member,
            'title' => 'Tarea de prueba',
            'status' => 'pending',
            'priority' => 'medium',
        ]);
    }

    public function test_invitado_es_redirigido_al_login(): void
    {
        $this->get('/tasks')->assertRedirect(route('login'));
    }

    public function test_login_crea_las_tareas_por_defecto_una_sola_vez(): void
    {
        $this->post('/login', ['name' => 'Marta'])->assertRedirect(route('tasks.index'));
        $this->assertSame(3, Task::ownedBy('marta')->count());

        // Entrar de nuevo con otra capitalización no duplica nada.
        $this->post('/login', ['name' => 'MARTA'])->assertRedirect(route('tasks.index'));
        $this->assertSame(3, Task::ownedBy('marta')->count());
    }

    public function test_login_valida_el_nombre(): void
    {
        $this->post('/login', ['name' => 'ab'])->assertSessionHasErrors('name');
    }

    public function test_cada_miembro_ve_solo_su_tablero(): void
    {
        Task::createDefaultsFor('ana');
        $this->makeTask('luis', ['title' => 'Solo de Luis']);

        $this->login('Ana')->get('/tasks')
            ->assertOk()
            ->assertSee('Diseñar interfaz')
            ->assertDontSee('Solo de Luis');
    }

    public function test_crear_tarea_guarda_el_dueno(): void
    {
        $this->login('Ana')
            ->post('/tasks', ['title' => 'Nueva', 'status' => 'pending', 'priority' => 'high'])
            ->assertRedirect(route('tasks.index'));

        $this->assertDatabaseHas('tasks', ['title' => 'Nueva', 'member' => 'ana']);
    }

    public function test_errores_de_validacion(): void
    {
        $this->login('Ana')
            ->post('/tasks', ['title' => '', 'status' => 'xx', 'priority' => 'high'])
            ->assertSessionHasErrors(['title', 'status']);
    }

    public function test_no_se_puede_editar_ni_borrar_tareas_ajenas(): void
    {
        $ajena = $this->makeTask('luis');

        $this->login('Ana')->get(route('tasks.edit', $ajena))->assertNotFound();
        $this->login('Ana')->delete(route('tasks.destroy', $ajena))->assertNotFound();
        $this->login('Ana')->patchJson(route('tasks.status', $ajena), ['status' => 'done'])->assertNotFound();

        $this->assertDatabaseHas('tasks', ['id' => $ajena->id, 'status' => 'pending']);
    }

    public function test_filtros_por_texto_y_estado(): void
    {
        Task::createDefaultsFor('ana');

        $this->login('Ana')->get('/tasks?q=Crear')
            ->assertSee('Crear pruebas')
            ->assertDontSee('Preparar exposición');

        $this->login('Ana')->get('/tasks?status=doing')
            ->assertSee('Diseñar interfaz')
            ->assertDontSee('Crear pruebas');
    }

    public function test_cambio_rapido_de_estado_por_json(): void
    {
        $tarea = $this->makeTask('ana');

        $this->login('Ana')->patchJson(route('tasks.status', $tarea), ['status' => 'done'])->assertOk();
        $this->assertDatabaseHas('tasks', ['id' => $tarea->id, 'status' => 'done']);

        $this->login('Ana')->patchJson(route('tasks.status', $tarea), ['status' => 'otro'])->assertStatus(422);
    }

    public function test_alta_rapida_por_json_devuelve_la_tarjeta(): void
    {
        $this->login('Ana')
            ->postJson('/tasks', ['title' => 'Rápida', 'status' => 'pending', 'priority' => 'low'])
            ->assertCreated()
            ->assertJsonStructure(['task' => ['id'], 'html', 'message']);
    }

    public function test_eliminar_por_json(): void
    {
        $tarea = $this->makeTask('ana');

        $this->login('Ana')->deleteJson(route('tasks.destroy', $tarea))->assertOk();
        $this->assertDatabaseMissing('tasks', ['id' => $tarea->id]);
    }

    public function test_la_matriz_de_estadisticas_coincide_con_los_registros(): void
    {
        Task::createDefaultsFor('ana');
        $this->makeTask('luis'); // no debe contarse

        $this->login('Ana')->getJson('/tasks/stats')
            ->assertOk()
            ->assertJsonPath('total', 3)
            ->assertJsonPath('matrix.doing.high', 1)
            ->assertJsonPath('matrix.pending.medium', 1)
            ->assertJsonPath('matrix.pending.high', 1)
            ->assertJsonPath('matrix.done.low', 0);
    }

    public function test_tarea_vencida(): void
    {
        $this->assertTrue((new Task(['due_date' => now()->subDay(), 'status' => 'pending']))->isOverdue());
        $this->assertFalse((new Task(['due_date' => now(), 'status' => 'pending']))->isOverdue());
        $this->assertFalse((new Task(['due_date' => now()->subDay(), 'status' => 'done']))->isOverdue());
        $this->assertFalse((new Task(['status' => 'pending']))->isOverdue());
    }
}
