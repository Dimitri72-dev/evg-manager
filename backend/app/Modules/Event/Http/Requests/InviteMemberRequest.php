<?php

declare(strict_types=1);

namespace App\Modules\Event\Http\Requests;

use App\Modules\User\Http\Requests\NormalizesEmail;

/**
 * Invitation d'un co-organisateur.
 */
final class InviteMemberRequest extends PermissionsRequest
{
    use NormalizesEmail;

    /**
     * Regles de validation.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return ['email' => ['required', 'string', 'email:rfc', 'max:255'], ...parent::rules()];
    }
}
