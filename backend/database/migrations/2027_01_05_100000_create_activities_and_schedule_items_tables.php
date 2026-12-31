<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cree le catalogue d'activites et le planning.
     */
    public function up(): void
    {
        Schema::create('activities', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('event_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->unsignedInteger('duration_minutes')->nullable();
            $table->string('address', 200)->nullable();
            $table->bigInteger('price_per_person_cents')->nullable();
            $table->bigInteger('price_total_cents')->nullable();
            $table->unsignedInteger('min_participants')->nullable();
            $table->unsignedInteger('max_participants')->nullable();
            $table->string('contact', 200)->nullable();
            $table->string('website', 2000)->nullable();
            $table->string('booking_status', 20);
            $table->text('booking_notes')->nullable();
            $table->string('visibility', 20);
            $table->unsignedInteger('position');
            $table->timestampsTz();
            $table->unique(['event_id', 'id']);
        });
        DB::statement("ALTER TABLE activities ADD CONSTRAINT activities_booking_status CHECK (booking_status IN ('idea', 'to_book', 'booked', 'cancelled'))");
        DB::statement("ALTER TABLE activities ADD CONSTRAINT activities_visibility CHECK (visibility IN ('organizers', 'participants', 'everyone'))");
        DB::statement('ALTER TABLE activities ADD CONSTRAINT activities_prices CHECK (price_per_person_cents >= 0 AND price_total_cents >= 0)');
        DB::statement('ALTER TABLE activities ADD CONSTRAINT activities_group_size CHECK (max_participants >= min_participants)');

        Schema::create('schedule_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('event_id')->constrained()->cascadeOnDelete();
            $table->uuid('activity_id')->nullable();
            $table->string('title', 120)->nullable();
            $table->timestampTz('starts_at');
            $table->timestampTz('ends_at')->nullable();
            $table->unsignedInteger('travel_minutes')->nullable();
            $table->string('address', 200)->nullable();
            $table->text('notes')->nullable();
            $table->string('visibility', 20);
            $table->timestampsTz();
            $table->index(['event_id', 'starts_at']);
            $table->index(['event_id', 'activity_id']);
            // Differee : supprimer l'evenement efface activites et etapes, dans un ordre quelconque.
            $table->foreign(['event_id', 'activity_id'])->references(['event_id', 'id'])->on('activities')
                ->deferrable()->initiallyImmediate(false);
        });
        DB::statement("ALTER TABLE schedule_items ADD CONSTRAINT schedule_items_visibility CHECK (visibility IN ('organizers', 'participants', 'everyone'))");
        DB::statement('ALTER TABLE schedule_items ADD CONSTRAINT schedule_items_dates CHECK (ends_at >= starts_at)');
        DB::statement('ALTER TABLE schedule_items ADD CONSTRAINT schedule_items_label CHECK (title IS NOT NULL OR activity_id IS NOT NULL)');
    }

    /**
     * Annule la migration.
     */
    public function down(): void
    {
        Schema::dropIfExists('schedule_items');
        Schema::dropIfExists('activities');
    }
};
