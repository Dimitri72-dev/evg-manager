<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLES = ['activities', 'schedule_items', 'accommodations', 'trips'];

    /**
     * Ajoute un repere facultatif a chaque lieu.
     */
    public function up(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table): void {
                // Six decimales : une dizaine de centimetres.
                $table->decimal('latitude', 8, 6)->nullable();
                $table->decimal('longitude', 9, 6)->nullable();
            });
            DB::statement("ALTER TABLE $name ADD CONSTRAINT {$name}_coordinates CHECK ((latitude IS NULL) = (longitude IS NULL) AND latitude BETWEEN -90 AND 90 AND longitude BETWEEN -180 AND 180)");
        }
    }

    /**
     * Annule la migration.
     */
    public function down(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn(['latitude', 'longitude']));
        }
    }
};
