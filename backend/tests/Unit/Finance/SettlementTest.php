<?php

declare(strict_types=1);

use App\Modules\Finance\Domain\BalanceCalculator;
use App\Modules\Finance\Domain\ExpenseSplitter;
use App\Modules\Finance\Domain\Payment;
use App\Modules\Finance\Domain\SettlementCalculator;
use App\Modules\Finance\Domain\SharedExpense;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Soldes apres application des remboursements ; vide si tout est regle.
 *
 * @param  array<string, int>  $balances
 * @param  list<Payment>  $payments
 * @return array<string, int>
 */
function remaining(array $balances, array $payments): array
{
    foreach ($payments as $payment) {
        expect($payment->amount)->toBeGreaterThan(0);
        $balances[$payment->fromId] += $payment->amount;
        $balances[$payment->toId] -= $payment->amount;
    }

    return array_filter($balances);
}

/**
 * Nombre maximal de groupes de somme nulle, par recherche exhaustive : reference independante du code teste.
 *
 * @param  list<int>  $amounts  montants a placer
 * @param  list<int>  $groups  somme actuelle de chaque groupe
 */
function bruteForceGroups(array $amounts, array $groups = []): int
{
    if ($amounts === []) {
        return array_filter($groups) === [] ? count($groups) : 0;
    }
    $amount = array_shift($amounts);
    $best = bruteForceGroups($amounts, [...$groups, $amount]);

    foreach (array_keys($groups) as $index) {
        $next = $groups;
        $next[$index] += $amount;
        $best = max($best, bruteForceGroups($amounts, $next));
    }

    return $best;
}

/**
 * Soldes aleatoires non nuls, de somme nulle.
 *
 * @return array<string, int>
 */
function randomBalances(Randomizer $random, int $count, int $max): array
{
    do {
        $balances = [];
        for ($i = 1; $i < $count; $i++) {
            $balances["p$i"] = $random->getInt(1, $max) * ($random->getInt(0, 1) === 0 ? -1 : 1);
        }
        $balances["p$count"] = -array_sum($balances);
    } while ($balances["p$count"] === 0);

    return $balances;
}

it('calcule l\'exemple de la documentation', function (): void {
    $balances = (new BalanceCalculator)->handle(
        [new SharedExpense('alice', ['alice' => 8000, 'bob' => 8000, 'chloe' => 8000])],
        [new Payment('bob', 'alice', 10000), new Payment('chloe', 'alice', 10000)],
    );

    expect($balances)->toBe(['alice' => -4000, 'bob' => 2000, 'chloe' => 2000])
        ->and((new SettlementCalculator)->handle($balances))
        ->isOptimal->toBeTrue()
        ->payments->toEqual([new Payment('alice', 'chloe', 2000), new Payment('alice', 'bob', 2000)]);
});

it('regle dix participants et plusieurs payeurs', function (): void {
    $ids = array_map(fn (int $n): string => "p$n", range(1, 10));
    $split = new ExpenseSplitter;
    $balances = (new BalanceCalculator)->handle([
        new SharedExpense('p1', $split->equally(84999, $ids, 'gite')),
        new SharedExpense('p2', $split->equally(35500, $ids, 'karting')),
        new SharedExpense('p3', $split->equally(12345, ['p1', 'p2', 'p3', 'p4'], 'courses')),
        new SharedExpense('p4', $split->custom(10000, ['p5' => 7500, 'p6' => 2500])),
    ], [new Payment('p7', 'p1', 5000)]);
    $settlement = (new SettlementCalculator)->handle($balances);

    expect(array_sum($balances))->toBe(0)
        ->and(remaining($balances, $settlement->payments))->toBe([])
        ->and($settlement->isOptimal)->toBeTrue()
        ->and(count($settlement->payments))->toBeLessThanOrEqual(9);
});

it('garde une somme nulle et solde tout le monde sur des comptes aleatoires', function (): void {
    $random = new Randomizer(new Mt19937(2));

    for ($i = 0; $i < 150; $i++) {
        $ids = array_map(fn (int $n): string => "p$n", range(1, $random->getInt(2, 12)));
        $pick = fn (): string => $ids[$random->getInt(0, count($ids) - 1)];
        $expenses = $payments = [];
        for ($j = 0; $j < 8; $j++) {
            $sharers = array_slice($random->shuffleArray($ids), 0, $random->getInt(1, count($ids)));
            $expenses[] = new SharedExpense($pick(), (new ExpenseSplitter)->equally($random->getInt(1, 90000), $sharers, "$i-$j"));
            $payments[] = new Payment($pick(), $pick(), $random->getInt(1, 20000));
        }
        $balances = (new BalanceCalculator)->handle($expenses, $payments);

        expect(array_sum($balances))->toBe(0)
            ->and(remaining($balances, (new SettlementCalculator)->handle($balances)->payments))->toBe([]);
    }
});

it('trouve le minimum prouve par une recherche exhaustive', function (): void {
    $random = new Randomizer(new Mt19937(3));

    for ($i = 0; $i < 200; $i++) {
        // De petits montants multiplient les groupes possibles, donc les cas difficiles.
        $balances = randomBalances($random, $random->getInt(2, 8), 9);
        $settlement = (new SettlementCalculator)->handle($balances);

        expect(remaining($balances, $settlement->payments))->toBe([])
            ->and($settlement->payments)->toHaveCount(count($balances) - bruteForceGroups(array_values($balances)));
    }
});

it('evite le piege ou regler d\'abord les plus gros soldes coute un versement de plus', function (): void {
    // Deux groupes de trois : 6 = 1 + 5 et 3 + 4 = 7. La methode simple en ferait un seul, donc 5 versements.
    $balances = ['a' => 6, 'b' => -1, 'c' => -5, 'd' => 3, 'e' => 4, 'f' => -7];

    expect((new SettlementCalculator)->handle($balances)->payments)->toHaveCount(4);
});

it('ne depend pas de l\'ordre des soldes', function (): void {
    $balances = randomBalances(new Randomizer(new Mt19937(4)), 10, 50);

    expect((new SettlementCalculator)->handle(array_reverse($balances, true)))->toEqual((new SettlementCalculator)->handle($balances));
});

it('reste rapide a la limite du calcul exact, puis annonce un resultat approche', function (): void {
    $random = new Randomizer(new Mt19937(5));
    // Aucune paire opposee : la limite est reellement atteinte.
    $exact = ['p0' => -array_sum(range(1001, 1014))];
    foreach (range(1001, 1014) as $amount) {
        $exact["p$amount"] = $amount;
    }
    $start = hrtime(true);
    $settlement = (new SettlementCalculator)->handle($exact);

    expect($settlement->isOptimal)->toBeTrue()
        ->and($settlement->payments)->toHaveCount(14)
        ->and((hrtime(true) - $start) / 1e9)->toBeLessThan(2.0);

    $many = randomBalances($random, 60, 100_000);
    $settlement = (new SettlementCalculator)->handle($many);
    expect($settlement->isOptimal)->toBeFalse()
        ->and(count($settlement->payments))->toBeLessThanOrEqual(59)
        ->and(remaining($many, $settlement->payments))->toBe([]);
});

it('reste optimal au-dela de quinze soldes quand des dettes egalent des creances', function (): void {
    $balances = [];
    foreach (range(1, 20) as $n) {
        $balances["d$n"] = -$n;
        $balances["c$n"] = $n;
    }

    expect((new SettlementCalculator)->handle($balances))->isOptimal->toBeTrue()->payments->toHaveCount(20);
});

it('accepte des comptes vides et refuse une somme non nulle', function (): void {
    expect((new SettlementCalculator)->handle(['a' => 0])->payments)->toBe([])
        ->and(fn () => (new SettlementCalculator)->handle(['a' => 1]))->toThrow(LogicException::class);
});
