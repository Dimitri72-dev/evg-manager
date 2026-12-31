<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cree les depenses, leurs parts et les versements entre participants.
     *
     * Les cles vers les participants sont differees : la suppression d'un evenement efface tout, dans un ordre
     * quelconque, mais un participant present dans les comptes ne peut pas etre supprime seul.
     */
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->uuid('treasurer_id')->nullable();
            $table->timestampTz('accounts_closed_at')->nullable();
            $table->foreign(['id', 'treasurer_id'])->references(['event_id', 'id'])->on('participants')
                ->deferrable()->initiallyImmediate(false);
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('event_id')->constrained()->cascadeOnDelete();
            $table->string('label', 120);
            $table->string('category', 20);
            $table->bigInteger('amount_cents');
            $table->date('spent_on');
            $table->uuid('paid_by_id');
            $table->string('split_mode', 20);
            $table->text('description')->nullable();
            $table->foreignUuid('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();
            $table->unique(['event_id', 'id']);
            $table->index(['event_id', 'paid_by_id']);
            $table->foreign(['event_id', 'paid_by_id'])->references(['event_id', 'id'])->on('participants')
                ->deferrable()->initiallyImmediate(false);
        });
        DB::statement('ALTER TABLE expenses ADD CONSTRAINT expenses_amount CHECK (amount_cents > 0)');
        DB::statement("ALTER TABLE expenses ADD CONSTRAINT expenses_split_mode CHECK (split_mode IN ('all', 'selected', 'custom'))");
        DB::statement("ALTER TABLE expenses ADD CONSTRAINT expenses_category CHECK (category IN ('accommodation', 'activities', 'restaurants', 'drinks', 'transport', 'groceries', 'gifts', 'other'))");

        Schema::create('expense_shares', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('event_id');
            $table->uuid('expense_id');
            $table->uuid('participant_id');
            $table->bigInteger('amount_cents');
            $table->unique(['expense_id', 'participant_id']);
            $table->index(['event_id', 'participant_id']);
            $table->foreign(['event_id', 'expense_id'])->references(['event_id', 'id'])->on('expenses')->cascadeOnDelete();
            $table->foreign(['event_id', 'participant_id'])->references(['event_id', 'id'])->on('participants')
                ->deferrable()->initiallyImmediate(false);
        });
        DB::statement('ALTER TABLE expense_shares ADD CONSTRAINT expense_shares_amount CHECK (amount_cents >= 0)');

        Schema::create('transfers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('event_id')->constrained()->cascadeOnDelete();
            $table->uuid('from_participant_id');
            $table->uuid('to_participant_id');
            $table->bigInteger('amount_cents');
            $table->string('kind', 20);
            $table->date('paid_on');
            $table->string('note', 200)->nullable();
            $table->timestampsTz();
            foreach (['from_participant_id', 'to_participant_id'] as $column) {
                $table->index(['event_id', $column]);
                $table->foreign(['event_id', $column])->references(['event_id', 'id'])->on('participants')
                    ->deferrable()->initiallyImmediate(false);
            }
        });
        DB::statement('ALTER TABLE transfers ADD CONSTRAINT transfers_amount CHECK (amount_cents > 0)');
        DB::statement('ALTER TABLE transfers ADD CONSTRAINT transfers_two_people CHECK (from_participant_id <> to_participant_id)');
        DB::statement("ALTER TABLE transfers ADD CONSTRAINT transfers_kind CHECK (kind IN ('contribution', 'reimbursement'))");
    }

    /**
     * Annule la migration.
     */
    public function down(): void
    {
        Schema::dropIfExists('transfers');
        Schema::dropIfExists('expense_shares');
        Schema::dropIfExists('expenses');
        Schema::table('events', function (Blueprint $table) {
            $table->dropForeign(['id', 'treasurer_id']);
            $table->dropColumn(['treasurer_id', 'accounts_closed_at']);
        });
    }
};
