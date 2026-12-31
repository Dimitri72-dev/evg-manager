<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cree les evenements, leurs membres et le socle des participants.
     */
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->string('location', 200)->nullable();
            $table->text('practical_info')->nullable();
            $table->timestampTz('starts_at')->nullable();
            $table->timestampTz('ends_at')->nullable();
            $table->string('timezone', 64)->default('Europe/Paris');
            $table->char('currency', 3)->default('EUR');
            $table->timestampsTz();
        });
        DB::statement('ALTER TABLE events ADD CONSTRAINT events_dates CHECK (ends_at IS NULL OR (starts_at IS NOT NULL AND ends_at >= starts_at))');

        Schema::create('event_members', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('event_id')->constrained()->cascadeOnDelete();
            // Restrict : la base refuse de laisser un evenement sans organisateur principal.
            $table->foreignUuid('user_id')->index()->constrained()->restrictOnDelete();
            $table->string('role', 20);
            $table->timestampsTz();
            $table->unique(['event_id', 'user_id']);
        });
        DB::statement("ALTER TABLE event_members ADD CONSTRAINT event_members_role CHECK (role IN ('owner', 'co_organizer'))");
        DB::statement("CREATE UNIQUE INDEX event_members_single_owner ON event_members (event_id) WHERE role = 'owner'");

        Schema::create('participants', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('event_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->nullable()->index()->constrained()->nullOnDelete();
            $table->string('display_name', 100);
            $table->string('status', 20);
            $table->boolean('is_honoree')->default(false);
            $table->timestampsTz();
            // Cible des cles etrangeres composites, qui interdisent tout lien entre deux evenements.
            $table->unique(['event_id', 'id']);
            $table->unique(['event_id', 'user_id']);
        });
        DB::statement("ALTER TABLE participants ADD CONSTRAINT participants_status CHECK (status IN ('invited', 'pending', 'confirmed', 'declined'))");
        DB::statement('CREATE UNIQUE INDEX participants_single_honoree ON participants (event_id) WHERE is_honoree');

        Schema::table('audit_logs', function (Blueprint $table) {
            $table->foreignUuid('event_id')->nullable()->index()->constrained()->nullOnDelete();
        });
    }

    /**
     * Annule la migration.
     */
    public function down(): void
    {
        Schema::table('audit_logs', fn (Blueprint $table) => $table->dropConstrainedForeignId('event_id'));
        Schema::dropIfExists('participants');
        Schema::dropIfExists('event_members');
        Schema::dropIfExists('events');
    }
};
