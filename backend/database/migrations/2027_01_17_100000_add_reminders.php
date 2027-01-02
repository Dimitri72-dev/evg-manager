<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ajoute le reglage des rappels par email et leur suivi.
     */
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table): void {
            $table->boolean('reminders_enabled')->default(false);
        });
        Schema::table('participants', function (Blueprint $table): void {
            $table->boolean('accepts_reminders')->default(true);
            $table->unsignedSmallInteger('rsvp_reminders_count')->default(0);
            $table->timestampTz('last_reminder_at')->nullable();
            // Date de l'evenement annoncee : s'il est reporte, un nouveau rappel est utile.
            $table->timestampTz('event_reminded_for')->nullable();
        });
    }

    /**
     * Annule la migration.
     */
    public function down(): void
    {
        Schema::table('participants', fn (Blueprint $table) => $table->dropColumn(['accepts_reminders', 'rsvp_reminders_count', 'last_reminder_at', 'event_reminded_for']));
        Schema::table('events', fn (Blueprint $table) => $table->dropColumn('reminders_enabled'));
    }
};
