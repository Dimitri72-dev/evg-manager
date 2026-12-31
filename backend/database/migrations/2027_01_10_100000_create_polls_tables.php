<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cree les sondages, leurs choix et les votes.
     */
    public function up(): void
    {
        Schema::create('polls', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('event_id')->constrained()->cascadeOnDelete();
            $table->string('question', 200);
            $table->boolean('is_multiple');
            $table->boolean('is_anonymous');
            $table->string('visibility', 20);
            $table->timestampTz('closes_at')->nullable();
            // Renseigne une fois un sondage anonyme depouille : ses votes sont alors effaces.
            $table->unsignedInteger('final_voters_count')->nullable();
            $table->timestampsTz();
            $table->unique(['event_id', 'id']);
        });
        DB::statement("ALTER TABLE polls ADD CONSTRAINT polls_visibility CHECK (visibility IN ('organizers', 'participants', 'everyone'))");

        Schema::create('poll_options', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('poll_id')->constrained()->cascadeOnDelete();
            $table->string('label', 120);
            $table->unsignedSmallInteger('position');
            $table->unsignedInteger('final_votes_count')->nullable();
            $table->unique(['poll_id', 'id']);
        });

        // Sans date : l'ordre des votes ne doit rien reveler. Cles composites : meme evenement, meme sondage.
        Schema::create('poll_votes', function (Blueprint $table) {
            $table->uuid('event_id');
            $table->uuid('poll_id');
            $table->uuid('poll_option_id');
            $table->uuid('participant_id');
            $table->primary(['poll_option_id', 'participant_id']);
            $table->index(['poll_id', 'participant_id']);
            $table->foreign(['event_id', 'poll_id'])->references(['event_id', 'id'])->on('polls')->cascadeOnDelete();
            $table->foreign(['poll_id', 'poll_option_id'])->references(['poll_id', 'id'])->on('poll_options')->cascadeOnDelete();
            $table->foreign(['event_id', 'participant_id'])->references(['event_id', 'id'])->on('participants')->cascadeOnDelete();
        });
    }

    /**
     * Annule la migration.
     */
    public function down(): void
    {
        Schema::dropIfExists('poll_votes');
        Schema::dropIfExists('poll_options');
        Schema::dropIfExists('polls');
    }
};
