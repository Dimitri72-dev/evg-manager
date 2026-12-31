<?php

declare(strict_types=1);

namespace App\Modules\Finance\Queries;

use App\Modules\Event\Models\Event;
use App\Modules\Finance\Enums\TransferKind;
use App\Modules\Participant\Enums\ParticipantStatus;
use App\Modules\Participant\Models\Participant;

/**
 * Suit les cotisations attendues et versees.
 */
final readonly class ContributionSummary
{
    /**
     * Situation de chaque participant, par ordre alphabetique.
     *
     * @return array{due_cents: int, paid_cents: int, participants: list<array{id: string, display_name: string, status: ParticipantStatus, is_honoree: bool, is_treasurer: bool, due_cents: int, paid_cents: int, remaining_cents: int}>}
     */
    public function handle(Event $event): array
    {
        $paid = $event->transfers()->where('kind', TransferKind::Contribution)
            ->groupBy('from_participant_id')->selectRaw('from_participant_id, sum(amount_cents) as total')
            ->pluck('total', 'from_participant_id')->all();

        $participants = array_values($event->participants()->orderBy('display_name')->orderBy('id')->get()
            ->map(fn (Participant $participant): array => $this->situation(
                $participant,
                (int) ($paid[$participant->id] ?? 0),
                $participant->id === $event->treasurer_id,
            ))->all());

        return [
            'due_cents' => array_sum(array_column($participants, 'due_cents')),
            'paid_cents' => array_sum(array_column($participants, 'paid_cents')),
            'participants' => $participants,
        ];
    }

    /**
     * Situation d'un participant.
     *
     * Qui ne vient pas ne doit rien. Le tresorier tient la cagnotte : sa cotisation est reputee versee.
     *
     * @return array{id: string, display_name: string, status: ParticipantStatus, is_honoree: bool, is_treasurer: bool, due_cents: int, paid_cents: int, remaining_cents: int}
     */
    private function situation(Participant $participant, int $transferred, bool $isTreasurer): array
    {
        $due = $participant->status === ParticipantStatus::Declined ? 0 : $participant->contribution_due_cents;
        $paid = $isTreasurer ? max($due, $transferred) : $transferred;

        return [
            'id' => $participant->id,
            'display_name' => $participant->display_name,
            'status' => $participant->status,
            'is_honoree' => $participant->is_honoree,
            'is_treasurer' => $isTreasurer,
            'due_cents' => $due,
            'paid_cents' => $paid,
            'remaining_cents' => max(0, $due - $paid),
        ];
    }
}
