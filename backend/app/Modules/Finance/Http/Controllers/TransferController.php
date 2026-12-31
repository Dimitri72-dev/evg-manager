<?php

declare(strict_types=1);

namespace App\Modules\Finance\Http\Controllers;

use App\Modules\Event\Models\Event;
use App\Modules\Finance\Actions\RecordTransfer;
use App\Modules\Finance\Http\Requests\TransferRequest;
use App\Modules\Finance\Models\Transfer;
use App\Modules\User\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/**
 * Remboursements declares, et annulation de tout versement.
 */
final class TransferController
{
    /**
     * Enregistre un remboursement deja effectue.
     */
    public function store(TransferRequest $request, Event $event, #[CurrentUser] User $user, RecordTransfer $record): JsonResponse
    {
        /** @var array<string, mixed> $data */
        $data = $request->validated();

        return response()->json(['data' => ['id' => $record->reimbursement($event, $data, $user)->id]], 201);
    }

    /**
     * Annule une declaration faite par erreur.
     */
    public function destroy(Event $event, Transfer $transfer, #[CurrentUser] User $user, RecordTransfer $record): Response
    {
        $record->cancel($event, $transfer, $user);

        return response()->noContent();
    }
}
