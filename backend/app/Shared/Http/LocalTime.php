<?php

declare(strict_types=1);

namespace App\Shared\Http;

use Carbon\CarbonImmutable;

/**
 * Dates echangees avec les formulaires : heure locale de l'evenement, sans decalage horaire.
 */
final class LocalTime
{
    private const FORMAT = 'Y-m-d\TH:i';

    /** Regles de validation d'une date saisie. */
    public const RULES = ['date_format:'.self::FORMAT, 'after_or_equal:2000-01-01', 'before:2100-01-01'];

    /**
     * Convertit une saisie en instant UTC, ou null si elle est vide.
     */
    public static function toUtc(mixed $value, mixed $timezone): ?CarbonImmutable
    {
        return is_string($value) && $value !== '' && is_string($timezone)
            ? CarbonImmutable::createFromFormat('!'.self::FORMAT, $value, $timezone)?->utc()
            : null;
    }
}
