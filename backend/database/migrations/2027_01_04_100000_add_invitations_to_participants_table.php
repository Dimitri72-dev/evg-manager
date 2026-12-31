<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ajoute le suivi des invitations par email.
     */
    public function up(): void
    {
        Schema::table('participants', function (Blueprint $table) {
            $table->string('invitation_status', 20)->nullable();
            $table->timestampTz('invitation_sent_at')->nullable();
        });
    }

    /**
     * Annule la migration.
     */
    public function down(): void
    {
        Schema::table('participants', fn (Blueprint $table) => $table->dropColumn(['invitation_status', 'invitation_sent_at']));
    }
};
