<?php

declare(strict_types=1);

namespace App\Modules\User\Http\Requests;

use Illuminate\Support\Str;

/**
 * Met l'adresse email en minuscules avant la validation.
 */
trait NormalizesEmail
{
    /**
     * Normalise les donnees recues.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($email = $this->input('email'))) {
            $this->merge(['email' => Str::lower(trim($email))]);
        }
    }
}
