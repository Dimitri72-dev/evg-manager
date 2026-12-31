<?php

declare(strict_types=1);

use App\Modules\Event\Actions\DeleteEvent;
use App\Modules\Event\Enums\EventRole;
use App\Modules\Event\Models\Event;
use App\Modules\Finance\Models\Expense;
use App\Modules\Finance\Models\ExpenseShare;
use App\Modules\Finance\Models\Transfer;
use App\Modules\Participant\Enums\ParticipantStatus;
use App\Modules\Participant\Http\Middleware\AuthenticateGuest;
use App\Modules\Participant\Models\Participant;
use App\Modules\User\Models\User;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditLog;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    $this->event = Event::factory()->withMember($this->user)->create();
    $this->url = "/api/v1/events/{$this->event->id}";

    $this->person = fn (string $name, array $fields = []): Participant => Participant::factory()->for($this->event)
        ->create(['display_name' => $name, 'status' => ParticipantStatus::Confirmed, ...$fields]);
    $this->alice = ($this->person)('Alice');
    $this->bob = ($this->person)('Bob');
    $this->chloe = ($this->person)('Chloe');

    $this->expense = fn (array $fields = []): array => [
        'label' => 'Gite', 'category' => 'accommodation', 'amount_cents' => 24000, 'spent_on' => '2027-06-12',
        'paid_by_id' => $this->alice->id, 'split_mode' => 'all', ...$fields,
    ];
    // Soldes par prenom.
    $this->balances = fn (): array => array_column($this->getJson("$this->url/settlement")->assertOk()->json('data.participants'), 'balance_cents', 'display_name');
});

it('repartit une depense entre les confirmes, hors futur marie, et suit la liste', function (): void {
    ($this->person)('Marie', ['is_honoree' => true]);
    $dan = ($this->person)('Dan', ['status' => ParticipantStatus::Pending]);
    $this->postJson("$this->url/expenses", ($this->expense)())->assertCreated();

    expect(($this->balances)())->toBe(['Alice' => 16000, 'Bob' => -8000, 'Chloe' => -8000, 'Dan' => 0, 'Marie' => 0]);

    $dan->update(['status' => ParticipantStatus::Confirmed]);
    expect(($this->balances)())->toBe(['Alice' => 18000, 'Bob' => -6000, 'Chloe' => -6000, 'Dan' => -6000, 'Marie' => 0]);
    expect(ExpenseShare::count())->toBe(0);
});

it('repartit entre certains ou selon des montants saisis, futur marie compris si on le choisit', function (): void {
    $marie = ($this->person)('Marie', ['is_honoree' => true]);
    $this->postJson("$this->url/expenses", ($this->expense)([
        'amount_cents' => 1001, 'split_mode' => 'selected', 'participant_ids' => [$this->bob->id, $marie->id],
    ]))->assertCreated();
    $this->postJson("$this->url/expenses", ($this->expense)([
        'amount_cents' => 1000, 'split_mode' => 'custom',
        'shares' => [['participant_id' => $this->bob->id, 'amount_cents' => 700], ['participant_id' => $this->chloe->id, 'amount_cents' => 300]],
    ]))->assertCreated();

    $balances = ($this->balances)();
    expect($balances['Alice'])->toBe(2001)
        ->and($balances['Chloe'])->toBe(-300)
        ->and($balances['Bob'] + $balances['Marie'])->toBe(-1701)
        ->and(array_sum($balances))->toBe(0);
});

it('laisse la depense a son payeur si personne n\'est confirme', function (): void {
    $this->postJson("$this->url/expenses", ($this->expense)())->assertCreated();
    Participant::query()->update(['status' => ParticipantStatus::Declined]);

    expect(($this->balances)())->toBe(['Alice' => 0, 'Bob' => 0, 'Chloe' => 0]);
});

it('remplace une depense, change son mode et la supprime', function (): void {
    $id = $this->postJson("$this->url/expenses", ($this->expense)(['split_mode' => 'selected', 'participant_ids' => [$this->bob->id]]))->json('data.id');

    $this->putJson("$this->url/expenses/$id", ($this->expense)(['amount_cents' => 300, 'label' => 'Pain']))->assertNoContent();
    $this->getJson("$this->url/expenses")->assertOk()
        ->assertJsonPath('data.0.label', 'Pain')
        ->assertJsonPath('data.0.spent_on', '2027-06-12')
        ->assertJsonCount(3, 'data.0.shares');
    expect(ExpenseShare::count())->toBe(0);

    $this->deleteJson("$this->url/expenses/$id")->assertNoContent();
    expect(($this->balances)())->toBe(['Alice' => 0, 'Bob' => 0, 'Chloe' => 0])
        ->and(AuditLog::orderBy('id')->get()->pluck('action')->all())
        ->toEqualCanonicalizing([AuditAction::ExpenseCreated, AuditAction::ExpenseUpdated, AuditAction::ExpenseDeleted]);
});

it('refuse une depense incoherente, sans rien enregistrer', function (Closure $fields, string $error): void {
    $this->postJson("$this->url/expenses", ($this->expense)($fields->call($this)))->assertJsonValidationErrors($error);
    expect(Expense::count())->toBe(0);
})->with([
    'montant nul' => [fn () => ['amount_cents' => 0], 'amount_cents'],
    'montant a virgule' => [fn () => ['amount_cents' => 10.5], 'amount_cents'],
    'date invalide' => [fn () => ['spent_on' => '2027-02-30'], 'spent_on'],
    'mode inconnu' => [fn () => ['split_mode' => 'x'], 'split_mode'],
    'mode de type inattendu' => [fn () => ['split_mode' => ['all']], 'split_mode'],
    'payeur inconnu' => [fn () => ['paid_by_id' => Participant::factory()->create()->id], 'paid_by_id'],
    'personne' => [fn () => ['split_mode' => 'selected', 'participant_ids' => []], 'participant_ids'],
    'participant d\'ailleurs' => [fn () => ['split_mode' => 'selected', 'participant_ids' => [Participant::factory()->create()->id]], 'participant_ids.0'],
    'total faux' => [fn () => ['split_mode' => 'custom', 'shares' => [['participant_id' => $this->bob->id, 'amount_cents' => 1]]], 'shares'],
    'part negative' => [fn () => ['split_mode' => 'custom', 'shares' => [['participant_id' => $this->bob->id, 'amount_cents' => -1]]], 'shares.0.amount_cents'],
    'doublon' => [fn () => ['split_mode' => 'custom', 'shares' => array_fill(0, 2, ['participant_id' => $this->bob->id, 'amount_cents' => 12000])], 'shares.0.participant_id'],
]);

it('propose des remboursements qui soldent les comptes une fois declares', function (): void {
    $this->postJson("$this->url/expenses", ($this->expense)())->assertCreated();
    $payments = $this->getJson("$this->url/settlement")->assertJsonPath('data.spent_cents', 24000)->assertJsonPath('data.is_optimal', true)->json('data.payments');
    expect($payments)->toHaveCount(2);

    foreach ($payments as $payment) {
        $this->postJson("$this->url/transfers", [...$payment, 'paid_on' => '2027-06-20'])->assertCreated();
    }
    $this->getJson("$this->url/settlement")->assertJsonCount(0, 'data.payments')->assertJsonCount(2, 'data.transfers');
    expect(($this->balances)())->toBe(['Alice' => 0, 'Bob' => 0, 'Chloe' => 0]);

    $this->deleteJson("$this->url/transfers/".Transfer::firstOrFail()->id)->assertNoContent();
    $this->getJson("$this->url/settlement")->assertJsonCount(1, 'data.payments');
});

it('refuse un remboursement a soi-meme ou hors de l\'evenement', function (): void {
    $transfer = ['from_participant_id' => $this->bob->id, 'amount_cents' => 100, 'paid_on' => '2027-06-20'];

    $this->postJson("$this->url/transfers", [...$transfer, 'to_participant_id' => $this->bob->id])->assertJsonValidationErrors('to_participant_id');
    $this->postJson("$this->url/transfers", [...$transfer, 'to_participant_id' => Participant::factory()->create()->id])->assertJsonValidationErrors('to_participant_id');
});

it('fige les depenses et les parts a la cloture, mais accepte les remboursements', function (): void {
    $id = $this->postJson("$this->url/expenses", ($this->expense)())->json('data.id');
    $this->postJson("$this->url/accounts/close")->assertNoContent();
    $before = ($this->balances)();

    $this->postJson("$this->url/expenses", ($this->expense)())->assertConflict();
    $this->putJson("$this->url/expenses/$id", ($this->expense)())->assertConflict();
    $this->deleteJson("$this->url/expenses/$id")->assertConflict();
    $this->postJson("$this->url/accounts/close")->assertConflict();
    $this->chloe->update(['status' => ParticipantStatus::Declined]);
    expect(($this->balances)())->toBe($before);
    $this->postJson("$this->url/transfers", [
        'from_participant_id' => $this->bob->id, 'to_participant_id' => $this->alice->id, 'amount_cents' => 8000, 'paid_on' => '2027-06-20',
    ])->assertCreated();

    $this->postJson("$this->url/accounts/reopen")->assertNoContent();
    // Chloe ne vient plus : le gite se partage a deux.
    expect(($this->balances)())->toBe(['Alice' => 4000, 'Bob' => -4000, 'Chloe' => 0]);
});

it('designe un tresorier, qui ne peut pas etre le futur marie', function (): void {
    $marie = ($this->person)('Marie', ['is_honoree' => true]);

    $this->putJson("$this->url/accounts/treasurer", ['participant_id' => $marie->id])->assertJsonValidationErrors('participant_id');
    $this->putJson("$this->url/accounts/treasurer", ['participant_id' => Participant::factory()->create()->id])->assertJsonValidationErrors('participant_id');
    $this->putJson("$this->url/accounts/treasurer", ['participant_id' => $this->bob->id])->assertNoContent();
    $this->getJson("$this->url/settlement")->assertJsonPath('data.treasurer_id', $this->bob->id);
    $this->deleteJson("$this->url/participants/{$this->bob->id}")->assertConflict();
});

it('garde un participant present dans les comptes', function (): void {
    $this->postJson("$this->url/expenses", ($this->expense)(['split_mode' => 'selected', 'participant_ids' => [$this->bob->id]]))->assertCreated();

    $this->deleteJson("$this->url/participants/{$this->alice->id}")->assertConflict();
    $this->deleteJson("$this->url/participants/{$this->bob->id}")->assertConflict();
    $this->deleteJson("$this->url/participants/{$this->chloe->id}")->assertNoContent();
});

it('isole les comptes de deux evenements du meme organisateur', function (): void {
    $id = $this->postJson("$this->url/expenses", ($this->expense)())->json('data.id');
    $other = Event::factory()->withMember($this->user)->create();
    $payer = Participant::factory()->for($other)->create();

    $this->putJson("/api/v1/events/$other->id/expenses/$id", ($this->expense)(['paid_by_id' => $payer->id]))->assertNotFound();
    $this->deleteJson("/api/v1/events/$other->id/expenses/$id")->assertNotFound();
    $this->getJson("/api/v1/events/$other->id/settlement")->assertJsonPath('data.spent_cents', 0);

    expect(function () use ($id, $payer): void {
        DB::table('expenses')->where('id', $id)->update(['paid_by_id' => $payer->id]);
        DB::statement('SET CONSTRAINTS ALL IMMEDIATE');
    })->toThrow(QueryException::class, 'foreign key');
});

it('limite un co-organisateur a la consultation', function (): void {
    $this->actingAs($helper = User::factory()->create());
    $this->event->members()->create(['user_id' => $helper->id, 'role' => EventRole::CoOrganizer]);

    $this->getJson("$this->url/settlement")->assertOk();
    $this->getJson("$this->url/expenses")->assertOk();
    $this->postJson("$this->url/expenses", ($this->expense)())->assertForbidden();
    $this->postJson("$this->url/transfers")->assertForbidden();
    $this->postJson("$this->url/accounts/close")->assertForbidden();
});

it('se supprime avec son evenement', function (): void {
    $this->postJson("$this->url/expenses", ($this->expense)(['split_mode' => 'selected', 'participant_ids' => [$this->bob->id]]))->assertCreated();
    $this->putJson("$this->url/accounts/treasurer", ['participant_id' => $this->bob->id])->assertNoContent();

    app(DeleteEvent::class)->handle($this->event, $this->user);
    DB::statement('SET CONSTRAINTS ALL IMMEDIATE');

    expect(Expense::count())->toBe(0)->and(ExpenseShare::count())->toBe(0);
});

describe('espace participant', function (): void {
    beforeEach(function (): void {
        $this->postJson("$this->url/expenses", ($this->expense)(['description' => 'Note interne']))->assertCreated();
        $this->postJson("$this->url/expenses", ($this->expense)([
            'label' => 'Entre deux', 'split_mode' => 'selected', 'participant_ids' => [$this->alice->id, $this->chloe->id],
        ]))->assertCreated();
        config(['sanctum.stateful' => ['localhost:5173']]);
        $this->withHeader('Origin', 'http://localhost:5173')->withCredentials();
        $this->open = function (Participant $participant): void {
            $participant->accessTokens()->create(['event_id' => $participant->event_id, 'token_hash' => hash('sha256', $participant->id), 'expires_at' => now()->addDay()]);
            $this->withCookie(AuthenticateGuest::COOKIE, $participant->id);
        };
    });

    it('ne montre que ses propres comptes, et a qui payer seulement apres la cloture', function (): void {
        ($this->open)($this->bob);

        $open = $this->getJson('/api/v1/guest/finances')->assertOk()
            ->assertJsonPath('data.balance_cents', -8000)
            ->assertJsonPath('data.expenses', [['label' => 'Gite', 'spent_on' => '2027-06-12', 'share_cents' => 8000]])
            ->assertJsonPath('data.payments', []);
        expect($open->getContent())->not->toContain('Alice', 'Chloe', 'Entre deux', 'Note interne', $this->alice->id);

        $this->postJson("$this->url/accounts/close")->assertNoContent();
        $this->getJson('/api/v1/guest/finances')
            ->assertJsonPath('data.is_closed', true)
            ->assertJsonPath('data.payments', [['direction' => 'send', 'name' => 'Alice', 'amount_cents' => 8000]]);
    });

    it('ne donne aucun libelle au futur marie, meme s\'il participe aux frais', function (): void {
        $marie = ($this->person)('Marie', ['is_honoree' => true]);
        $this->postJson("$this->url/expenses", ($this->expense)([
            'label' => 'Karting surprise', 'amount_cents' => 500, 'split_mode' => 'selected', 'participant_ids' => [$marie->id],
        ]))->assertCreated();
        ($this->open)($marie);

        $response = $this->getJson('/api/v1/guest/finances')->assertOk()->assertJsonPath('data.balance_cents', -500)->assertJsonPath('data.expenses', []);
        expect($response->getContent())->not->toContain('surprise');
    });
});
