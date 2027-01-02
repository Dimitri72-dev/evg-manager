<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ajoute le suivi de la duree de conservation.
     */
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table): void {
            // Prolongation demandee par l'organisateur.
            $table->timestampTz('retention_until')->nullable();
            // Email d'avertissement envoye : sans lui, rien n'est supprime.
            $table->timestampTz('purge_notified_at')->nullable();
        });
    }

    /**
     * Annule la migration.
     */
    public function down(): void
    {
        Schema::table('events', fn (Blueprint $table) => $table->dropColumn(['retention_until', 'purge_notified_at']));
    }
};
