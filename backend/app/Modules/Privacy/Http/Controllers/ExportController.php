<?php

declare(strict_types=1);

namespace App\Modules\Privacy\Http\Controllers;

use App\Modules\Event\Models\Event;
use App\Modules\Participant\Http\Middleware\AuthenticateGuest;
use App\Modules\Privacy\Actions\BuildEventArchive;
use App\Modules\Privacy\Queries\ParticipantData;
use App\Modules\Privacy\Queries\UserData;
use App\Modules\User\Models\User;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditLogger;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Exports de donnees personnelles. Aucun n'est garde en cache ni sur le serveur.
 */
final class ExportController
{
    /**
     * Exporte tout un evenement, pour son organisateur principal.
     */
    public function event(Event $event, #[CurrentUser] User $user, BuildEventArchive $build, AuditLogger $audit): BinaryFileResponse
    {
        $path = $build->handle($event);
        $audit->record(AuditAction::DataExported, $user, $event, eventId: $event->id);

        return response()->download($path, 'evg-'.now()->toDateString().'.zip', ['Content-Type' => 'application/zip', 'Cache-Control' => 'no-store'])
            ->deleteFileAfterSend();
    }

    /**
     * Exporte les donnees du compte connecte.
     */
    public function user(#[CurrentUser] User $user, UserData $data, AuditLogger $audit): JsonResponse
    {
        $audit->record(AuditAction::DataExported, $user, $user);

        return $this->file($data->handle($user));
    }

    /**
     * Exporte les donnees du participant identifie par son lien.
     */
    public function guest(Request $request, ParticipantData $data): JsonResponse
    {
        return $this->file($data->handle(AuthenticateGuest::participant($request)));
    }

    /**
     * Fichier JSON lisible.
     *
     * @param  array<string, mixed>  $data
     */
    private function file(array $data): JsonResponse
    {
        return response()->json($data, headers: [
            'Content-Disposition' => 'attachment; filename="mes-donnees-evg-'.now()->toDateString().'.json"',
            'Cache-Control' => 'no-store',
        ], options: JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
