<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Complete les participants et cree leurs liens prives.
     */
    public function up(): void
    {
        Schema::table('participants', function (Blueprint $table) {
            $table->string('email')->nullable();
            $table->string('phone', 30)->nullable();
            $table->text('guest_notes')->nullable();
            $table->text('internal_notes')->nullable();
            $table->timestampTz('responded_at')->nullable();
        });

        Schema::create('access_tokens', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('event_id');
            $table->uuid('participant_id')->index();
            // Empreinte SHA-256 : le jeton lui-meme n'est jamais stocke.
            $table->char('token_hash', 64)->unique();
            $table->timestampTz('expires_at');
            $table->timestampTz('revoked_at')->nullable();
            $table->timestampTz('last_used_at')->nullable();
            $table->timestampsTz();
            $table->foreign(['event_id', 'participant_id'])->references(['event_id', 'id'])->on('participants')->cascadeOnDelete();
        });
    }

    /**
     * Annule la migration.
     */
    public function down(): void
    {
        Schema::dropIfExists('access_tokens');
        Schema::table('participants', fn (Blueprint $table) => $table->dropColumn([
            'email', 'phone', 'guest_notes', 'internal_notes', 'responded_at',
        ]));
    }
};
