<?php

declare(strict_types=1);

namespace App\Modules\Finance\Actions;

use App\Modules\Event\Models\Event;
use App\Modules\Finance\Enums\TransferKind;
use App\Modules\Finance\Models\Transfer;
use App\Modules\User\Models\User;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditLogger;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Enregistre ou annule un versement deja effectue. L'application n'effectue aucun paiement.
 */
final readonly class RecordTransfer
{
    private const MAX_PER_EVENT = 1000;

    public function __construct(private AccountsLock $lock, private AuditLogger $audit) {}

    /**
     * Enregistre un remboursement, y compris apres la cloture : c'est alors qu'on se rembourse.
     *
     * @param  array<string, mixed>  $data  donnees validees
     */
    public function reimbursement(Event $event, array $data, User $author): Transfer
    {
        return $this->lock->run($event, fn (Event $event): Transfer => $this->create($event, [...$data, 'kind' => TransferKind::Reimbursement], $author));
    }

    /**
     * Enregistre une cotisation versee au tresorier, tant que les comptes sont ouverts.
     *
     * Refuse si aucun tresorier n'est designe, et du tresorier lui-meme, qui tient la cagnotte.
     *
     * @throws ConflictHttpException
     */
    public function contribution(Event $event, string $participantId, int $amount, string $paidOn, User $author): Transfer
    {
        return $this->lock->whileOpen($event, function (Event $event) use ($participantId, $amount, $paidOn, $author): Transfer {
            if ($event->treasurer_id === null) {
                throw new ConflictHttpException(__('finance.no_treasurer'));
            }
            if ($event->treasurer_id === $participantId) {
                throw ValidationException::withMessages(['participant_id' => __('finance.treasurer_contribution')]);
            }

            return $this->create($event, [
                'from_participant_id' => $participantId,
                'to_participant_id' => $event->treasurer_id,
                'amount_cents' => $amount,
                'paid_on' => $paidOn,
                'kind' => TransferKind::Contribution,
            ], $author);
        });
    }

    /**
     * Annule une declaration faite par erreur. La cloture fige les cotisations.
     */
    public function cancel(Event $event, Transfer $transfer, User $author): void
    {
        $cancel = function (Event $event) use ($transfer, $author): void {
            $transfer->delete();
            $this->audit->record(AuditAction::TransferDeleted, $author, $transfer, $this->metadata($transfer), $event->id);
        };

        $transfer->kind === TransferKind::Contribution ? $this->lock->whileOpen($event, $cancel) : $this->lock->run($event, $cancel);
    }

    /**
     * Ajoute le versement et le consigne.
     *
     * @param  array<string, mixed>  $data
     */
    private function create(Event $event, array $data, User $author): Transfer
    {
        if ($event->transfers()->count() >= self::MAX_PER_EVENT) {
            throw new ConflictHttpException(__('finance.too_many'));
        }
        $transfer = $event->transfers()->create($data);
        $this->audit->record(AuditAction::TransferCreated, $author, $transfer, $this->metadata($transfer), $event->id);

        return $transfer;
    }

    /**
     * Details consignes au journal.
     *
     * @return array<string, mixed>
     */
    private function metadata(Transfer $transfer): array
    {
        return ['amount_cents' => $transfer->amount_cents, 'kind' => $transfer->kind->value];
    }
}
