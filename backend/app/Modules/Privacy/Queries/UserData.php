<?php

declare(strict_types=1);

namespace App\Modules\Privacy\Queries;

use App\Modules\Event\Models\EventMember;
use App\Modules\Participant\Models\Participant;
use App\Modules\User\Models\User;
use App\Shared\Audit\AuditLog;
use Illuminate\Support\Facades\DB;

/**
 * Donnees personnelles du titulaire d'un compte.
 */
final readonly class UserData
{
    public function __construct(private ParticipantData $participantData) {}

    /**
     * Rassemble ses donnees. Celles des autres personnes relevent de l'export de chaque evenement.
     *
     * @return array<string, mixed>
     */
    public function handle(User $user): array
    {
        return [
            'account' => $user->only(['name', 'email', 'email_verified_at', 'is_admin', 'created_at']),
            'events' => EventMember::where('user_id', $user->id)->join('events', 'events.id', '=', 'event_id')
                ->get(['events.name', 'role', 'permissions'])->toArray(),
            'participations' => Participant::where('user_id', $user->id)->with('event')->orderBy('created_at')->get()
                ->map($this->participantData->handle(...))->all(),
            'sessions' => DB::table(config()->string('session.table'))->where('user_id', $user->id)
                ->get(['ip_address', 'user_agent', DB::raw('to_timestamp(last_activity) AS last_activity')])->all(),
            'activity_log' => AuditLog::where('user_id', $user->id)->orderBy('created_at')->get(['action', 'ip', 'created_at'])->toArray(),
        ];
    }
}
