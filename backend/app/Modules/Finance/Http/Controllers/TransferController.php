<?php

declare(strict_types=1);

namespace App\Modules\Finance\Http\Controllers;

use App\Modules\Event\Models\Event;
use App\Modules\Finance\Actions\AccountsLock;
use App\Modules\Finance\Enums\TransferKind;
use App\Modules\Finance\Http\Requests\TransferRequest;
use App\Modules\Finance\Models\Transfer;
use App\Modules\User\Models\User;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditLogger;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Remboursements declares. Ils restent possibles apres la cloture : c'est alors qu'on se rembourse.
 */
final class TransferController
{
    private const MAX_PER_EVENT = 1000;

    /**
     * Enregistre un remboursement deja effectue.
     */
    public function store(TransferRequest $request, Event $event, #[CurrentUser] User $user, AccountsLock $lock, AuditLogger $audit): JsonResponse
    {
        $transfer = $lock->run($event, function (Event $event) use ($request, $user, $audit): Transfer {
            if ($event->transfers()->count() >= self::MAX_PER_EVENT) {
                throw new ConflictHttpException(__('finance.too_many'));
            }
            /** @var array<string, mixed> $data */
            $data = $request->validated();
            $transfer = $event->transfers()->create([...$data, 'kind' => TransferKind::Reimbursement]);
            $audit->record(AuditAction::TransferCreated, $user, $transfer, ['amount_cents' => $transfer->amount_cents], $event->id);

            return $transfer;
        });

        return response()->json(['data' => ['id' => $transfer->id]], 201);
    }

    /**
     * Annule une declaration faite par erreur.
     */
    public function destroy(Event $event, Transfer $transfer, #[CurrentUser] User $user, AccountsLock $lock, AuditLogger $audit): Response
    {
        $lock->run($event, function (Event $event) use ($transfer, $user, $audit): void {
            $transfer->delete();
            $audit->record(AuditAction::TransferDeleted, $user, $transfer, ['amount_cents' => $transfer->amount_cents], $event->id);
        });

        return response()->noContent();
    }
}
