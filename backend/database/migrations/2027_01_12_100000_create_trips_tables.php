<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cree les trajets et leurs passagers.
     */
    public function up(): void
    {
        Schema::create('trips', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('event_id')->constrained()->cascadeOnDelete();
            $table->uuid('driver_id')->nullable();
            $table->string('label', 120);
            $table->unsignedSmallInteger('seats');
            $table->timestampTz('departs_at')->nullable();
            $table->string('departure_address', 200)->nullable();
            $table->string('arrival_address', 200)->nullable();
            $table->string('meeting_point', 500)->nullable();
            $table->string('visibility', 20);
            $table->timestampsTz();
            $table->unique(['event_id', 'id']);
            $table->index(['event_id', 'driver_id']);
        });
        DB::statement("ALTER TABLE trips ADD CONSTRAINT trips_visibility CHECK (visibility IN ('organizers', 'participants', 'everyone'))");
        DB::statement('ALTER TABLE trips ADD CONSTRAINT trips_seats CHECK (seats > 0)');
        // Supprimer un conducteur laisse le trajet, sans conducteur.
        DB::statement('ALTER TABLE trips ADD CONSTRAINT trips_driver FOREIGN KEY (event_id, driver_id) REFERENCES participants (event_id, id) ON DELETE SET NULL (driver_id)');

        Schema::create('trip_passengers', function (Blueprint $table) {
            $table->uuid('event_id');
            $table->uuid('trip_id');
            $table->uuid('participant_id');
            $table->primary(['trip_id', 'participant_id']);
            $table->foreign(['event_id', 'trip_id'])->references(['event_id', 'id'])->on('trips')->cascadeOnDelete();
            $table->foreign(['event_id', 'participant_id'])->references(['event_id', 'id'])->on('participants')->cascadeOnDelete();
        });
    }

    /**
     * Annule la migration.
     */
    public function down(): void
    {
        Schema::dropIfExists('trip_passengers');
        Schema::dropIfExists('trips');
    }
};
