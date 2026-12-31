<?php

declare(strict_types=1);

namespace App\Modules\Participant\Queries;

use App\Modules\Event\Models\Event;
use App\Modules\Participant\Enums\ParticipantStatus;
use App\Modules\Participant\Models\Participant;

/**
 * Nombre de participants d'un evenement, par statut.
 */
final readonly class CountParticipants
{
    /**
     * Compte les participants ; chaque statut est present, meme a zero.
     *
     * @return array<string, int> cles : "total" et les valeurs de ParticipantStatus
     */
    public function handle(Event $event): array
    {
        $counts = Participant::query()->where('event_id', $event->id)
            ->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        $result = ['total' => 0];
        foreach (ParticipantStatus::cases() as $status) {
            $result[$status->value] = (int) $counts->get($status->value, 0);
            $result['total'] += $result[$status->value];
        }

        return $result;
    }
}
