<?php

declare(strict_types=1);

namespace App\Modules\Participant\Actions;

use App\Modules\Participant\Models\AccessToken;
use App\Modules\Participant\Models\JoinLink;
use App\Modules\Participant\Models\JoinRequest;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Depose une demande de participation a partir d'un lien de groupe.
 */
final readonly class RequestToJoin
{
    /**
     * Retrouve un lien valable.
     *
     * @throws AuthenticationException lien inconnu, revoque, expire ou epuise, sans distinction
     */
    public function link(string $secret): JoinLink
    {
        return JoinLink::usable()->with('event')->firstWhere('token_hash', AccessToken::hash($secret))
            ?? throw new AuthenticationException(__('participant.invalid_link'));
    }

    /**
     * Enregistre la demande. Rien n'indique si l'adresse est deja connue : ce serait reveler un participant.
     *
     * @throws AuthenticationException
     */
    public function handle(string $secret, string $name, string $email): void
    {
        DB::transaction(function () use ($secret, $name, $email): void {
            $link = $this->link($secret);
            // Condition reverifiee par la base : des demandes simultanees ne depassent pas la limite.
            if (JoinLink::usable()->whereKey($link->id)->increment('uses_count') === 0) {
                throw new AuthenticationException(__('participant.invalid_link'));
            }

            // Une seconde demande ne modifie pas la premiere : n'importe qui peut saisir cette adresse.
            JoinRequest::insertOrIgnore([
                'id' => (string) Str::uuid7(),
                'event_id' => $link->event_id,
                'display_name' => $name,
                'email' => Str::lower($email),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });
    }
}
