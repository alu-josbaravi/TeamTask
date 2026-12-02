<?php
namespace Database\Seeders;

use App\Models\Task;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Crea el tablero de ejemplo del miembro "demo". */
    public function run(): void
    {
        if (!Task::ownedBy('demo')->exists()) {
            Task::createDefaultsFor('demo');
        }
    }
}
