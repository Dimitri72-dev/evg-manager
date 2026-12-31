<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cree les logements, leurs chambres et la repartition des participants.
     */
    public function up(): void
    {
        Schema::create('accommodations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('event_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('address', 200)->nullable();
            $table->text('description')->nullable();
            $table->bigInteger('price_cents')->nullable();
            $table->timestampTz('check_in_at')->nullable();
            $table->timestampTz('check_out_at')->nullable();
            $table->unsignedInteger('capacity')->nullable();
            $table->string('owner_contact', 200)->nullable();
            $table->text('booking_notes')->nullable();
            $table->text('access_info')->nullable();
            $table->string('visibility', 20);
            $table->timestampsTz();
            $table->unique(['event_id', 'id']);
        });
        DB::statement("ALTER TABLE accommodations ADD CONSTRAINT accommodations_visibility CHECK (visibility IN ('organizers', 'participants', 'everyone'))");
        DB::statement('ALTER TABLE accommodations ADD CONSTRAINT accommodations_price CHECK (price_cents >= 0)');
        DB::statement('ALTER TABLE accommodations ADD CONSTRAINT accommodations_dates CHECK (check_out_at > check_in_at)');

        Schema::create('rooms', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('accommodation_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->unsignedSmallInteger('beds');
            $table->timestampsTz();
            $table->unique(['accommodation_id', 'id']);
        });
        DB::statement('ALTER TABLE rooms ADD CONSTRAINT rooms_beds CHECK (beds > 0)');

        // Une seule chambre par personne et par logement. Cles composites : meme evenement, meme logement.
        Schema::create('room_assignments', function (Blueprint $table) {
            $table->uuid('event_id');
            $table->uuid('accommodation_id');
            $table->uuid('room_id');
            $table->uuid('participant_id');
            $table->primary(['accommodation_id', 'participant_id']);
            $table->index('room_id');
            $table->foreign(['event_id', 'accommodation_id'])->references(['event_id', 'id'])->on('accommodations')->cascadeOnDelete();
            $table->foreign(['accommodation_id', 'room_id'])->references(['accommodation_id', 'id'])->on('rooms')->cascadeOnDelete();
            $table->foreign(['event_id', 'participant_id'])->references(['event_id', 'id'])->on('participants')->cascadeOnDelete();
        });
    }

    /**
     * Annule la migration.
     */
    public function down(): void
    {
        Schema::dropIfExists('room_assignments');
        Schema::dropIfExists('rooms');
        Schema::dropIfExists('accommodations');
    }
};
