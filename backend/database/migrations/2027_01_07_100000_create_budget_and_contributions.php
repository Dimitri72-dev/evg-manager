<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cree le budget previsionnel et les cotisations attendues.
     */
    public function up(): void
    {
        Schema::create('budget_lines', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('event_id')->constrained()->cascadeOnDelete();
            $table->string('category', 20);
            $table->bigInteger('amount_cents');
            $table->unique(['event_id', 'category']);
        });
        DB::statement('ALTER TABLE budget_lines ADD CONSTRAINT budget_lines_amount CHECK (amount_cents > 0)');
        DB::statement("ALTER TABLE budget_lines ADD CONSTRAINT budget_lines_category CHECK (category IN ('accommodation', 'activities', 'restaurants', 'drinks', 'transport', 'groceries', 'gifts', 'other'))");

        Schema::table('participants', fn (Blueprint $table) => $table->bigInteger('contribution_due_cents')->default(0));
        DB::statement('ALTER TABLE participants ADD CONSTRAINT participants_contribution_due CHECK (contribution_due_cents >= 0)');
    }

    /**
     * Annule la migration.
     */
    public function down(): void
    {
        Schema::table('participants', fn (Blueprint $table) => $table->dropColumn('contribution_due_cents'));
        Schema::dropIfExists('budget_lines');
    }
};
