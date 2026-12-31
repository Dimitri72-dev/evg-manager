<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cree les taches des organisateurs.
     */
    public function up(): void
    {
        // Cible de la cle composite : un responsable organise forcement le meme evenement.
        Schema::table('event_members', fn (Blueprint $table) => $table->unique(['event_id', 'id']));

        Schema::create('tasks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('event_id')->constrained()->cascadeOnDelete();
            $table->uuid('assignee_id')->nullable();
            $table->string('title', 120);
            $table->text('description')->nullable();
            $table->date('due_on')->nullable();
            $table->string('status', 20);
            $table->string('priority', 20);
            $table->timestampsTz();
            $table->index(['event_id', 'assignee_id']);
        });
        DB::statement("ALTER TABLE tasks ADD CONSTRAINT tasks_status CHECK (status IN ('todo', 'in_progress', 'done'))");
        DB::statement("ALTER TABLE tasks ADD CONSTRAINT tasks_priority CHECK (priority IN ('low', 'normal', 'high'))");
        // Le depart d'un organisateur libere ses taches, sans les effacer.
        DB::statement('ALTER TABLE tasks ADD CONSTRAINT tasks_assignee FOREIGN KEY (event_id, assignee_id) REFERENCES event_members (event_id, id) ON DELETE SET NULL (assignee_id)');
    }

    /**
     * Annule la migration.
     */
    public function down(): void
    {
        Schema::dropIfExists('tasks');
        Schema::table('event_members', fn (Blueprint $table) => $table->dropUnique(['event_id', 'id']));
    }
};
