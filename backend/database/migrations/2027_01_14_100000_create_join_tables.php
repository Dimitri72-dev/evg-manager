<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cree les liens de groupe et les demandes d'inscription en attente.
     */
    public function up(): void
    {
        Schema::create('join_links', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('event_id')->constrained()->cascadeOnDelete();
            $table->string('token_hash', 64)->unique();
            $table->timestampTz('expires_at');
            $table->timestampTz('revoked_at')->nullable();
            $table->unsignedInteger('uses_count')->default(0);
            $table->timestampsTz();
            $table->index('event_id');
        });

        // Une demande traitee est effacee : seules celles en attente sont conservees.
        Schema::create('join_requests', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('event_id')->constrained()->cascadeOnDelete();
            $table->string('display_name', 100);
            $table->string('email', 255);
            $table->timestampsTz();
            $table->unique(['event_id', 'email']);
        });
    }

    /**
     * Annule la migration.
     */
    public function down(): void
    {
        Schema::dropIfExists('join_requests');
        Schema::dropIfExists('join_links');
    }
};
