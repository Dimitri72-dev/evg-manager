<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cree les contacts utiles.
     */
    public function up(): void
    {
        Schema::create('contacts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('event_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('role', 120)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email', 255)->nullable();
            $table->string('visibility', 20);
            $table->timestampsTz();
            $table->index('event_id');
        });
        DB::statement("ALTER TABLE contacts ADD CONSTRAINT contacts_visibility CHECK (visibility IN ('organizers', 'participants', 'everyone'))");
        DB::statement('ALTER TABLE contacts ADD CONSTRAINT contacts_reachable CHECK (phone IS NOT NULL OR email IS NOT NULL)');
    }

    /**
     * Annule la migration.
     */
    public function down(): void
    {
        Schema::dropIfExists('contacts');
    }
};
