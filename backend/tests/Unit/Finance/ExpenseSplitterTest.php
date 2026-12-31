<?php

declare(strict_types=1);

use App\Modules\Finance\Domain\ExpenseSplitter;
use App\Modules\Finance\Domain\InvalidSplit;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Motif de refus d'une repartition.
 */
function splitError(Closure $split): ?string
{
    try {
        $split();
    } catch (InvalidSplit $exception) {
        return $exception->reason;
    }

    return null;
}

it('repartit sans perdre un centime, avec un centime d\'ecart au plus', function (): void {
    $random = new Randomizer(new Mt19937(1));

    for ($i = 0; $i < 500; $i++) {
        $amount = $random->getInt(1, 1_000_000);
        $ids = array_map(fn (int $n): string => "p$n", range(1, $random->getInt(1, 40)));
        $shares = (new ExpenseSplitter)->equally($amount, $ids, "depense-$i");

        expect(array_sum($shares))->toBe($amount)
            ->and(max($shares) - min($shares))->toBeLessThanOrEqual(1)
            ->and($shares)->toHaveCount(count($ids));
    }
});

it('donne toujours le meme resultat, quel que soit l\'ordre des participants', function (): void {
    $split = fn (array $ids): array => (new ExpenseSplitter)->equally(1000, $ids, 'depense');

    expect($split(['a', 'b', 'c']))->toBe($split(['c', 'a', 'b']));
});

it('ne penalise pas toujours la meme personne', function (): void {
    $extra = ['a' => 0, 'b' => 0, 'c' => 0];
    for ($i = 0; $i < 300; $i++) {
        $extra[array_search(34, (new ExpenseSplitter)->equally(100, ['a', 'b', 'c'], "depense-$i"), true)]++;
    }

    expect(min($extra))->toBeGreaterThan(70);
});

it('accepte des parts saisies dont le total est exact', function (): void {
    expect((new ExpenseSplitter)->custom(1000, ['a' => 750, 'b' => 250, 'c' => 0]))->toBe(['a' => 750, 'b' => 250]);
});

it('refuse une repartition incoherente', function (Closure $split, string $reason): void {
    expect(splitError($split))->toBe($reason);
})->with([
    'personne' => [fn () => (new ExpenseSplitter)->equally(100, [], 'x'), InvalidSplit::NO_PARTICIPANT],
    'doublon' => [fn () => (new ExpenseSplitter)->equally(100, ['a', 'a'], 'x'), InvalidSplit::DUPLICATE],
    'montant nul' => [fn () => (new ExpenseSplitter)->equally(0, ['a'], 'x'), InvalidSplit::INVALID_AMOUNT],
    'part negative' => [fn () => (new ExpenseSplitter)->custom(100, ['a' => 150, 'b' => -50]), InvalidSplit::INVALID_AMOUNT],
    'total trop faible' => [fn () => (new ExpenseSplitter)->custom(100, ['a' => 99]), InvalidSplit::TOTAL_MISMATCH],
    'aucune part' => [fn () => (new ExpenseSplitter)->custom(100, []), InvalidSplit::TOTAL_MISMATCH],
]);
