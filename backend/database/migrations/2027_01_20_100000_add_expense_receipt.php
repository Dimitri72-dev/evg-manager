<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ajoute le justificatif d'une depense.
     */
    public function up(): void
    {
        // Nom du fichier, choisi par l'application et different a chaque envoi.
        Schema::table('expenses', fn (Blueprint $table) => $table->string('receipt', 50)->nullable());
    }

    /**
     * Annule la migration.
     */
    public function down(): void
    {
        Schema::table('expenses', fn (Blueprint $table) => $table->dropColumn('receipt'));
    }
};
