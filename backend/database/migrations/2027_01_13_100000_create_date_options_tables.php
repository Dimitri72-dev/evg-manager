<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cree les dates candidates et les disponibilites.
     */
    public function up(): void
    {
        Schema::create('date_options', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('event_id')->constrained()->cascadeOnDelete();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->timestampsTz();
            $table->unique(['event_id', 'id']);
            $table->unique(['event_id', 'starts_on', 'ends_on']);
        });
        DB::statement('ALTER TABLE date_options ADD CONSTRAINT date_options_period CHECK (ends_on >= starts_on)');

        Schema::create('date_answers', function (Blueprint $table) {
            $table->uuid('event_id');
            $table->uuid('date_option_id');
            $table->uuid('participant_id');
            $table->string('answer', 10);
            $table->primary(['date_option_id', 'participant_id']);
            $table->foreign(['event_id', 'date_option_id'])->references(['event_id', 'id'])->on('date_options')->cascadeOnDelete();
            $table->foreign(['event_id', 'participant_id'])->references(['event_id', 'id'])->on('participants')->cascadeOnDelete();
        });
        DB::statement("ALTER TABLE date_answers ADD CONSTRAINT date_answers_answer CHECK (answer IN ('yes', 'maybe', 'no'))");
    }

    /**
     * Annule la migration.
     */
    public function down(): void
    {
        Schema::dropIfExists('date_answers');
        Schema::dropIfExists('date_options');
    }
};
