<?php

declare(strict_types=1);

namespace App\Modules\Finance\Domain;

use LogicException;

/**
 * Propose le moins de remboursements possible pour solder les comptes.
 *
 * Un groupe de n personnes dont les soldes s'annulent se regle en n - 1 versements. Il faut donc former
 * le plus grand nombre de groupes de somme nulle, ce qui est fait exactement tant que le calcul reste court.
 */
final readonly class SettlementCalculator
{
    /** Au-dela, le calcul exact double de duree a chaque personne ajoutee. */
    private const EXACT_LIMIT = 15;

    /**
     * Calcule les remboursements ; le resultat ne depend pas de l'ordre des soldes.
     *
     * @param  array<string, int>  $balances  soldes en centimes, de somme nulle
     *
     * @throws LogicException somme non nulle
     */
    public function handle(array $balances): Settlement
    {
        if (array_sum($balances) !== 0) {
            throw new LogicException('La somme des soldes doit etre nulle.');
        }
        $balances = array_filter($balances);
        ksort($balances, SORT_STRING);

        [$payments, $rest] = $this->pairOpposites($balances);
        $isOptimal = count($rest) <= self::EXACT_LIMIT;

        foreach ($isOptimal ? $this->zeroSumGroups($rest) : [$rest] as $group) {
            array_push($payments, ...$this->settleGroup($group));
        }

        return new Settlement($payments, $isOptimal);
    }

    /**
     * Regle d'abord les dettes egales a une creance.
     *
     * L'optimum est preserve : si les deux personnes etaient dans deux groupes, les reunir sans elles donne
     * encore un groupe de somme nulle, donc au moins autant de groupes.
     *
     * @param  array<string, int>  $balances
     * @return array{list<Payment>, array<string, int>} versements et soldes restants
     */
    private function pairOpposites(array $balances): array
    {
        $payments = [];

        foreach ($balances as $debtor => $balance) {
            $creditor = $balance < 0 ? array_search(-$balance, $balances, true) : false;
            if ($creditor !== false) {
                $payments[] = new Payment($debtor, $creditor, -$balance);
                unset($balances[$debtor], $balances[$creditor]);
            }
        }

        return [$payments, $balances];
    }

    /**
     * Partage les soldes en un nombre maximal de groupes de somme nulle.
     *
     * Un sous-ensemble de personnes est represente par les bits d'un entier. En ajoutant les personnes une a une,
     * chaque passage par une somme nulle ferme un groupe : on cherche l'ordre qui en ferme le plus.
     *
     * @param  array<string, int>  $balances
     * @return list<array<string, int>>
     */
    private function zeroSumGroups(array $balances): array
    {
        $ids = array_keys($balances);
        $amounts = array_values($balances);
        $count = count($ids);
        $full = (1 << $count) - 1;
        // Pour chaque sous-ensemble : somme, nombre de groupes fermes, derniere personne ajoutee.
        /** @var array<int, int> $sums */
        $sums = [0];
        /** @var array<int, int> $closed */
        $closed = [0];
        /** @var array<int, int> $last */
        $last = [0];

        for ($set = 1; $set <= $full; $set++) {
            $best = -1;
            $chosen = 0;
            for ($i = 0; $i < $count; $i++) {
                if (($set & (1 << $i)) !== 0 && $closed[$set ^ (1 << $i)] > $best) {
                    $best = $closed[$set ^ (1 << $i)];
                    $chosen = $i;
                }
            }
            $last[$set] = $chosen;
            $sums[$set] = $sums[$set ^ (1 << $chosen)] + $amounts[$chosen];
            $closed[$set] = $best + ($sums[$set] === 0 ? 1 : 0);
        }

        // Remonte l'ordre trouve ; chaque somme nulle rencontree commence un nouveau groupe.
        $groups = [];
        $group = [];
        for ($set = $full; $set !== 0; $set ^= 1 << $last[$set]) {
            if ($sums[$set] === 0 && $group !== []) {
                $groups[] = $group;
                $group = [];
            }
            $group[$ids[$last[$set]]] = $amounts[$last[$set]];
        }
        if ($group !== []) {
            $groups[] = $group;
        }

        return $groups;
    }

    /**
     * Regle un groupe : la plus grosse dette rembourse la plus grosse creance, ce qui en solde au moins une.
     *
     * @param  array<string, int>  $balances  soldes de somme nulle
     * @return list<Payment>
     */
    private function settleGroup(array $balances): array
    {
        $payments = [];

        while ($balances !== []) {
            // A egalite, l'ordre des identifiants rend le resultat reproductible.
            ksort($balances, SORT_STRING);
            asort($balances);
            $debtor = array_key_first($balances);
            $creditor = array_key_last($balances);
            $amount = min(-$balances[$debtor], $balances[$creditor]);

            $payments[] = new Payment($debtor, $creditor, $amount);
            $balances[$debtor] += $amount;
            $balances[$creditor] -= $amount;
            $balances = array_filter($balances);
        }

        return $payments;
    }
}
