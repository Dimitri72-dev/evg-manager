<?php

declare(strict_types=1);

namespace App\Modules\Privacy\Queries;

use App\Modules\Finance\Models\Expense;
use App\Modules\Finance\Models\Transfer;
use App\Modules\Finance\Queries\LoadLedger;
use App\Modules\Participant\Models\Participant;
use App\Shared\Visibility\Visibility;
use Illuminate\Support\Facades\DB;

/**
 * Donnees d'une personne dans un evenement.
 *
 * Elle n'y apprend rien de plus que dans son espace : ni notes internes, ni contenu cache, ni surprise pour le futur marie.
 */
final readonly class ParticipantData
{
    public function __construct(private LoadLedger $loadLedger) {}

    /**
     * Rassemble ses donnees.
     *
     * @return array<string, mixed>
     */
    public function handle(Participant $participant): array
    {
        $id = $participant->id;
        $isHonoree = $participant->is_honoree;
        $visible = $participant->isOrganizer() ? Visibility::cases() : Visibility::visibleTo($isHonoree);
        $ledger = $this->loadLedger->handle($participant->event);
        // Un libelle de depense pourrait trahir une surprise.
        $label = fn (Expense $expense): array => $isHonoree ? [] : ['label' => $expense->label];

        return [
            'event' => ['name' => $participant->event->name, 'starts_at' => $participant->event->starts_at, 'ends_at' => $participant->event->ends_at],
            'profile' => $participant->only([
                'display_name', 'email', 'phone', 'status', 'responded_at', 'guest_notes', 'invitation_sent_at', 'contribution_due_cents', 'created_at',
                ...$isHonoree ? [] : ['accepts_reminders', 'last_reminder_at'],
            ]),
            'private_links' => $participant->accessTokens()->orderBy('created_at')->get(['created_at', 'expires_at', 'last_used_at', 'revoked_at'])->toArray(),
            'date_answers' => DB::table('date_answers')->join('date_options', 'date_options.id', '=', 'date_option_id')
                ->where('participant_id', $id)->orderBy('starts_on')->get(['starts_on', 'ends_on', 'answer'])->all(),
            'votes' => DB::table('poll_votes')->join('polls', 'polls.id', '=', 'poll_votes.poll_id')->join('poll_options', 'poll_options.id', '=', 'poll_option_id')
                // Un vote anonyme n'est relu a personne, pas meme a son auteur.
                ->where('participant_id', $id)->where('is_anonymous', false)->whereIn('visibility', $visible)
                ->get(['question', 'label as answer'])->all(),
            'rooms' => DB::table('room_assignments')->join('rooms', 'rooms.id', '=', 'room_id')->join('accommodations', 'accommodations.id', '=', 'room_assignments.accommodation_id')
                ->where('participant_id', $id)->whereIn('visibility', $visible)->get(['accommodations.name as accommodation', 'rooms.name as room'])->all(),
            'trips' => [
                'driver' => $participant->event->trips()->where('driver_id', $id)->whereIn('visibility', $visible)->get(['label', 'departs_at'])->toArray(),
                'passenger' => $participant->event->trips()->whereIn('visibility', $visible)
                    ->whereHas('passengers', fn ($passengers) => $passengers->where('participant_id', $id))->get(['label', 'departs_at'])->toArray(),
            ],
            'expenses_paid' => $ledger->expenses->where('paid_by_id', $id)->map(fn (Expense $expense): array => [
                ...$label($expense), 'spent_on' => $expense->spent_on->toDateString(), 'amount_cents' => $expense->amount_cents,
            ])->values()->all(),
            'expense_shares' => $ledger->expenses->filter(fn (Expense $expense): bool => isset($ledger->shares[$expense->id][$id]))->map(fn (Expense $expense): array => [
                ...$label($expense), 'spent_on' => $expense->spent_on->toDateString(), 'share_cents' => $ledger->shares[$expense->id][$id],
            ])->values()->all(),
            'transfers' => $ledger->transfers->filter(fn (Transfer $transfer): bool => in_array($id, [$transfer->from_participant_id, $transfer->to_participant_id], true))
                ->map(fn (Transfer $transfer): array => [
                    'direction' => $transfer->from_participant_id === $id ? 'sent' : 'received',
                    'amount_cents' => $transfer->amount_cents, 'kind' => $transfer->kind, 'paid_on' => $transfer->paid_on->toDateString(),
                ])->values()->all(),
            'photos' => $participant->event->photos()->where('participant_id', $id)->orderBy('id')->get(['id', 'created_at'])->toArray(),
        ];
    }
}
