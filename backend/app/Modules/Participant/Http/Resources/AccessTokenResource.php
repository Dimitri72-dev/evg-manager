<?php

declare(strict_types=1);

namespace App\Modules\Participant\Http\Resources;

use App\Modules\Participant\Models\AccessToken;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Lien prive, sans son jeton.
 *
 * @mixin AccessToken
 */
final class AccessTokenResource extends JsonResource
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
            'created_at' => $this->created_at->toIso8601ZuluString(),
            'expires_at' => $this->expires_at->toIso8601ZuluString(),
            'last_used_at' => $this->last_used_at?->toIso8601ZuluString(),
        ];
    }
}
