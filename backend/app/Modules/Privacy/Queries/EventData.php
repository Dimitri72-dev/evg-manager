<?php

declare(strict_types=1);

namespace App\Modules\Privacy\Queries;

use App\Modules\Event\Models\Event;
use Illuminate\Support\Facades\DB;

/**
 * Toutes les donnees d'un evenement, telles qu'elles sont enregistrees.
 *
 * Un test verifie que chaque table liee a un evenement figure ici ou parmi les exclusions.
 */
final readonly class EventData
{
    /** Tables copiees en entier. */
    public const TABLES = [
        'participants', 'contacts', 'activities', 'schedule_items', 'accommodations', 'room_assignments', 'trips', 'trip_passengers',
        'tasks', 'polls', 'date_options', 'date_answers', 'budget_lines', 'expenses', 'expense_shares', 'transfers', 'photos', 'join_requests',
    ];

    /** Tables traitees a part, ci-dessous. */
    public const SPECIFIC = ['event_members', 'member_invitations', 'poll_votes'];

    /** Secrets d'acces, et journal qui contient les adresses IP des autres organisateurs. */
    public const EXCLUDED = ['access_tokens', 'join_links', 'audit_logs'];

    /**
     * Rassemble les donnees, par table.
     *
     * @return array<string, mixed>
     */
    public function handle(Event $event): array
    {
        $data = ['event' => $event->attributesToArray()];

        foreach (self::TABLES as $table) {
            $data[$table] = DB::table($table)->where('event_id', $event->id)->get()->map($this->row(...))->all();
        }

        $data['rooms'] = DB::table('rooms')->whereIn('accommodation_id', $event->accommodations()->select('id'))->get()->map($this->row(...))->all();
        $data['poll_options'] = DB::table('poll_options')->whereIn('poll_id', $event->polls()->select('id'))->get()->map($this->row(...))->all();
        // L'anonymat promis aux votants vaut aussi pour l'export.
        $data['poll_votes'] = DB::table('poll_votes')->whereIn('poll_id', $event->polls()->where('is_anonymous', false)->select('id'))
            ->get()->map($this->row(...))->all();
        $data['event_members'] = $event->members()->with('user')->get()->map(fn ($member): array => [
            'name' => $member->user->name, 'email' => $member->user->email, 'role' => $member->role, 'permissions' => $member->permissions,
        ])->all();
        $data['member_invitations'] = $event->memberInvitations()->get(['email', 'permissions', 'status', 'expires_at', 'created_at'])->toArray();

        return $data;
    }

    /**
     * Ligne sans l'identifiant de l'evenement, identique partout.
     *
     * @return array<string, mixed>
     */
    private function row(object $row): array
    {
        return array_diff_key((array) $row, ['event_id' => true]);
    }
}
