<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cree les photos. Le nom des fichiers se deduit des identifiants.
     */
    public function up(): void
    {
        Schema::create('photos', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('event_id')->constrained()->cascadeOnDelete();
            $table->uuid('participant_id')->nullable();
            $table->unsignedSmallInteger('width');
            $table->unsignedSmallInteger('height');
            $table->string('visibility', 20);
            $table->timestampsTz();
            $table->index(['event_id', 'participant_id']);
        });
        DB::statement("ALTER TABLE photos ADD CONSTRAINT photos_visibility CHECK (visibility IN ('participants', 'everyone'))");
        // Meme evenement. La photo reste, sans auteur, si sa fiche est supprimee.
        DB::statement('ALTER TABLE photos ADD CONSTRAINT photos_participant FOREIGN KEY (event_id, participant_id) REFERENCES participants (event_id, id) ON DELETE SET NULL (participant_id)');
    }

    /**
     * Annule la migration.
     */
    public function down(): void
    {
        Schema::dropIfExists('photos');
    }
};
