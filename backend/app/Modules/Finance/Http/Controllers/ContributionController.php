<?php

declare(strict_types=1);

namespace App\Modules\Finance\Http\Controllers;

use App\Modules\Event\Models\Event;
use App\Modules\Finance\Actions\AccountsLock;
use App\Modules\Finance\Actions\RecordTransfer;
use App\Modules\Finance\Http\Requests\ContributionDuesRequest;
use App\Modules\Finance\Http\Requests\ContributionRequest;
use App\Modules\Finance\Queries\ContributionSummary;
use App\Modules\User\Models\User;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditLogger;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/**
 * Cotisations attendues et versees.
 */
final class ContributionController
{
    /**
     * Situation de chaque participant.
     */
    public function index(Event $event, ContributionSummary $summary): JsonResponse
    {
        return response()->json(['data' => [
            'closed_at' => $event->accounts_closed_at?->toIso8601ZuluString(),
            ...$summary->handle($event),
        ]]);
    }

    /**
     * Fixe les montants attendus.
     */
    public function update(ContributionDuesRequest $request, Event $event, #[CurrentUser] User $user, AccountsLock $lock, AuditLogger $audit): Response
    {
        $dues = $request->dues();

        $lock->whileOpen($event, function (Event $event) use ($dues, $user, $audit): void {
            foreach ($event->participants()->whereKey(array_keys($dues))->get() as $participant) {
                $participant->update(['contribution_due_cents' => $dues[$participant->id]]);
            }
            $audit->record(AuditAction::ContributionsUpdated, $user, $event, ['participants' => count($dues)], $event->id);
        });

        return response()->noContent();
    }

    /**
     * Enregistre une cotisation recue, meme partielle.
     */
    public function store(ContributionRequest $request, Event $event, #[CurrentUser] User $user, RecordTransfer $record): JsonResponse
    {
        $transfer = $record->contribution(
            $event,
            $request->string('participant_id')->toString(),
            $request->integer('amount_cents'),
            $request->string('paid_on')->toString(),
            $user,
        );

        return response()->json(['data' => ['id' => $transfer->id]], 201);
    }
}
