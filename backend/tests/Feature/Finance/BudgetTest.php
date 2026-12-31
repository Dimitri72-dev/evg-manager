<?php

declare(strict_types=1);

use App\Modules\Event\Enums\EventRole;
use App\Modules\Event\Models\Event;
use App\Modules\Finance\Models\BudgetLine;
use App\Modules\Finance\Models\Transfer;
use App\Modules\Participant\Enums\ParticipantStatus;
use App\Modules\Participant\Http\Middleware\AuthenticateGuest;
use App\Modules\Participant\Models\Participant;
use App\Modules\User\Models\User;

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
    // Situation de chacun par prenom.
    $this->situations = fn (): array => array_column($this->getJson("$this->url/contributions")->assertOk()->json('data.participants'), null, 'display_name');
    $this->pay = fn (Participant $from, int $amount) => $this->postJson("$this->url/contributions", [
        'participant_id' => $from->id, 'amount_cents' => $amount, 'paid_on' => '2027-05-01',
    ]);
});

describe('budget', function (): void {
    it('compare le prevu et le depense, et calcule le montant par personne', function (): void {
        ($this->person)('Marie', ['is_honoree' => true]);
        ($this->person)('Dan', ['status' => ParticipantStatus::Pending]);
        $this->putJson("$this->url/budget", ['lines' => [
            ['category' => 'accommodation', 'amount_cents' => 20000], ['category' => 'drinks', 'amount_cents' => 5000],
        ]])->assertNoContent();
        $this->postJson("$this->url/expenses", [
            'label' => 'Bar', 'category' => 'drinks', 'amount_cents' => 6000, 'spent_on' => '2027-06-12', 'paid_by_id' => $this->bob->id, 'split_mode' => 'all',
        ])->assertCreated();

        $data = $this->getJson("$this->url/budget")->assertOk()
            ->assertJsonPath('data.planned_cents', 25000)
            ->assertJsonPath('data.spent_cents', 6000)
            ->assertJsonPath('data.payers', 3)
            // 250 / 3 = 83,33 : arrondi au-dessus, pour couvrir le budget.
            ->assertJsonPath('data.per_person_cents', 8334)
            ->json('data.categories');
        expect($data)->toHaveCount(8)
            ->and(array_column($data, null, 'category')['drinks'])->toBe(['category' => 'drinks', 'planned_cents' => 5000, 'spent_cents' => 6000]);
    });

    it('se remplace, se vide et ne divise pas par zero', function (): void {
        $line = fn (int $amount): array => ['lines' => [['category' => 'gifts', 'amount_cents' => $amount]]];
        $this->putJson("$this->url/budget", $line(100))->assertNoContent();
        $this->putJson("$this->url/budget", $line(200))->assertNoContent();
        expect(BudgetLine::sole()->amount_cents)->toBe(200);

        Participant::query()->update(['status' => ParticipantStatus::Declined]);
        $this->getJson("$this->url/budget")->assertJsonPath('data.per_person_cents', null);
        $this->putJson("$this->url/budget", ['lines' => []])->assertNoContent();
        expect(BudgetLine::count())->toBe(0);
    });

    it('refuse des lignes invalides', function (array $lines, string $error): void {
        $this->putJson("$this->url/budget", ['lines' => $lines])->assertJsonValidationErrors($error);
    })->with([
        'categorie inconnue' => [[['category' => 'x', 'amount_cents' => 1]], 'lines.0.category'],
        'doublon' => [[['category' => 'gifts', 'amount_cents' => 1], ['category' => 'gifts', 'amount_cents' => 2]], 'lines.0.category'],
        'montant negatif' => [[['category' => 'gifts', 'amount_cents' => -1]], 'lines.0.amount_cents'],
    ]);
});

describe('cotisations', function (): void {
    beforeEach(function (): void {
        $this->putJson("$this->url/accounts/treasurer", ['participant_id' => $this->alice->id])->assertNoContent();
        $this->putJson("$this->url/contributions", ['dues' => array_map(
            fn (Participant $participant): array => ['participant_id' => $participant->id, 'amount_cents' => 10000],
            [$this->alice, $this->bob, $this->chloe],
        )])->assertNoContent();
    });

    it('suit les versements partiels et les retardataires', function (): void {
        ($this->pay)($this->bob, 4000)->assertCreated();
        ($this->pay)($this->bob, 6000)->assertCreated();
        ($this->pay)($this->chloe, 2500)->assertCreated();

        $situations = ($this->situations)();
        expect(array_map(fn (array $s): array => [$s['paid_cents'], $s['remaining_cents']], $situations))
            ->toBe(['Alice' => [10000, 0], 'Bob' => [10000, 0], 'Chloe' => [2500, 7500]])
            ->and($situations['Alice']['is_treasurer'])->toBeTrue();
        $this->getJson("$this->url/contributions")->assertJsonPath('data.due_cents', 30000)->assertJsonPath('data.paid_cents', 22500);
        $this->getJson("$this->url/dashboard")->assertJsonPath('data.finances.contributions_paid_cents', 22500);
    });

    it('n\'attend rien de qui ne vient plus, mais compte ce qui a ete verse', function (): void {
        ($this->pay)($this->chloe, 2500)->assertCreated();
        $this->chloe->update(['status' => ParticipantStatus::Declined]);

        expect(($this->situations)()['Chloe'])->toMatchArray(['due_cents' => 0, 'paid_cents' => 2500, 'remaining_cents' => 0]);
        // La cagnotte lui sera rendue par le calcul des remboursements.
        $this->getJson("$this->url/settlement")->assertJsonPath('data.payments', [
            ['from_participant_id' => $this->alice->id, 'to_participant_id' => $this->chloe->id, 'amount_cents' => 2500],
        ]);
    });

    it('entre dans les soldes : exemple de la documentation', function (): void {
        ($this->pay)($this->bob, 10000);
        ($this->pay)($this->chloe, 10000);
        $this->postJson("$this->url/expenses", [
            'label' => 'Gite', 'category' => 'accommodation', 'amount_cents' => 24000, 'spent_on' => '2027-06-12', 'paid_by_id' => $this->alice->id, 'split_mode' => 'all',
        ]);

        $people = $this->getJson("$this->url/settlement")->json('data.participants');
        expect(array_column($people, 'balance_cents', 'display_name'))->toBe(['Alice' => -4000, 'Bob' => 2000, 'Chloe' => 2000]);
    });

    it('refuse un versement sans tresorier, du tresorier ou d\'ailleurs', function (): void {
        ($this->pay)($this->alice, 100)->assertJsonValidationErrors('participant_id');
        ($this->pay)(Participant::factory()->create(), 100)->assertJsonValidationErrors('participant_id');
        ($this->pay)($this->bob, 0)->assertJsonValidationErrors('amount_cents');
        $this->event->update(['treasurer_id' => null]);
        ($this->pay)($this->bob, 100)->assertConflict();
        $this->putJson("$this->url/contributions", ['dues' => [['participant_id' => Participant::factory()->create()->id, 'amount_cents' => 1]]])
            ->assertJsonValidationErrors('dues.0.participant_id');
        expect(Transfer::count())->toBe(0);
    });

    it('fige les cotisations a la cloture', function (): void {
        $id = ($this->pay)($this->bob, 100)->json('data.id');
        $this->postJson("$this->url/accounts/close")->assertNoContent();

        ($this->pay)($this->bob, 100)->assertConflict();
        $this->deleteJson("$this->url/transfers/$id")->assertConflict();
        $this->putJson("$this->url/contributions", ['dues' => [['participant_id' => $this->bob->id, 'amount_cents' => 1]]])->assertConflict();

        $this->postJson("$this->url/accounts/reopen");
        $this->deleteJson("$this->url/transfers/$id")->assertNoContent();
        expect(($this->situations)()['Bob']['paid_cents'])->toBe(0);
    });

    it('indique au participant ce qu\'il lui reste a verser, et a qui', function (): void {
        ($this->pay)($this->bob, 4000);
        config(['sanctum.stateful' => ['localhost:5173']]);
        $this->bob->accessTokens()->create(['event_id' => $this->event->id, 'token_hash' => hash('sha256', 'jeton'), 'expires_at' => now()->addDay()]);
        $this->withHeader('Origin', 'http://localhost:5173')->withCredentials()->withCookie(AuthenticateGuest::COOKIE, 'jeton');

        $response = $this->getJson('/api/v1/guest/finances')->assertOk()
            ->assertJsonPath('data.contribution', ['due_cents' => 10000, 'paid_cents' => 4000, 'remaining_cents' => 6000, 'treasurer' => 'Alice']);
        expect($response->getContent())->not->toContain('Chloe');

        ($this->pay)($this->bob, 6000);
        $this->getJson('/api/v1/guest/finances')->assertJsonPath('data.contribution.treasurer', null);
    });

    it('limite un co-organisateur a la consultation', function (): void {
        $this->actingAs($helper = User::factory()->create());
        $this->event->members()->create(['user_id' => $helper->id, 'role' => EventRole::CoOrganizer]);

        $this->getJson("$this->url/budget")->assertOk();
        $this->getJson("$this->url/contributions")->assertOk();
        $this->putJson("$this->url/budget", ['lines' => []])->assertForbidden();
        $this->putJson("$this->url/contributions")->assertForbidden();
        ($this->pay)($this->bob, 100)->assertForbidden();
    });
});
