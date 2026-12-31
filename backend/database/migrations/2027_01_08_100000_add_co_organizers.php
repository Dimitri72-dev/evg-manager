<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ajoute les permissions des co-organisateurs et leurs invitations.
     */
    public function up(): void
    {
        // Vide pour l'organisateur principal, qui a tous les droits.
        Schema::table('event_members', fn (Blueprint $table) => $table->jsonb('permissions')->default('[]'));

        Schema::create('member_invitations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('event_id')->constrained()->cascadeOnDelete();
            $table->string('email')->index();
            $table->jsonb('permissions')->default('[]');
            $table->string('status', 20);
            $table->timestampTz('expires_at')->index();
            $table->timestampsTz();
            $table->unique(['event_id', 'email']);
        });
    }

    /**
     * Annule la migration.
     */
    public function down(): void
    {
        Schema::dropIfExists('member_invitations');
        Schema::table('event_members', fn (Blueprint $table) => $table->dropColumn('permissions'));
    }
};
