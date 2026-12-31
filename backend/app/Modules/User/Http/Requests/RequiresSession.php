<?php

declare(strict_types=1);

namespace App\Modules\User\Http\Requests;

/**
 * Reserve la requete au frontend : sans origine reconnue, Sanctum n'ouvre pas de session.
 */
trait RequiresSession
{
    /**
     * Refuse (403) les requetes sans session.
     */
    public function authorize(): bool
    {
        return $this->hasSession();
    }
}
