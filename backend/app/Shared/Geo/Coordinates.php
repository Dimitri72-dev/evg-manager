<?php

declare(strict_types=1);

namespace App\Shared\Geo;

/**
 * Repere pose a la main sur la carte. Aucune adresse n'est envoyee a un service de recherche.
 */
final class Coordinates
{
    /** Regles de validation : les deux valeurs, ou aucune. */
    public const RULES = [
        'latitude' => ['nullable', 'required_with:longitude', 'numeric', 'between:-90,90'],
        'longitude' => ['nullable', 'required_with:latitude', 'numeric', 'between:-180,180'],
    ];
}
