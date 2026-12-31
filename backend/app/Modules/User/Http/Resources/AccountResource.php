<?php

declare(strict_types=1);

namespace App\Modules\User\Http\Resources;

use App\Modules\User\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Compte, tel que presente a un administrateur.
 *
 * @mixin User
 */
final class AccountResource extends JsonResource
{
    /**
     * Champs exposes.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'is_admin' => $this->is_admin,
            'is_verified' => $this->email_verified_at !== null,
            'is_disabled' => $this->disabled_at !== null,
            'created_at' => $this->created_at->toIso8601ZuluString(),
        ];
    }
}
