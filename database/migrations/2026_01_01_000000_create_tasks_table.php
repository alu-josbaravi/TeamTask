<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->string('member', 60)->index(); // dueño del tablero (nombre en minúsculas)
            $table->string('title', 120);
            $table->text('description')->nullable();
            $table->enum('status', ['pending','doing','done'])->default('pending');
            $table->enum('priority', ['low','medium','high'])->default('medium');
            $table->string('assigned_to', 60)->nullable();
            $table->date('due_date')->nullable();
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('tasks'); }
};
