<?php

declare(strict_types=1);

namespace App\Modules\Participant\Queries;

use App\Modules\Event\Enums\EventRole;
use App\Modules\Participant\Enums\InvitationStatus;
use App\Modules\Participant\Enums\ParticipantStatus;
use App\Modules\Participant\Enums\ReminderKind;
use App\Modules\Participant\Models\Participant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Determine a qui un rappel peut etre envoye, et a quel moment.
 */
final readonly class FindReminders
{
    public const MAX_RSVP_REMINDERS = 2;

    private const RSVP_INTERVAL_DAYS = 7;

    private const EVENT_DAYS_BEFORE = 3;

    private const MIN_INTERVAL_DAYS = 2;

    /** Heures d'envoi, au lieu de l'evenement. */
    private const FIRST_HOUR = 9;

    private const LAST_HOUR = 19;

    /**
     * Participants a qui ce rappel est du maintenant.
     *
     * @return Collection<int, Participant>
     */
    public function due(ReminderKind $kind): Collection
    {
        $query = $this->allowed($kind);

        if ($kind === ReminderKind::Rsvp) {
            $limit = now()->subDays(self::RSVP_INTERVAL_DAYS);
            $query->where('rsvp_reminders_count', '<', self::MAX_RSVP_REMINDERS)
                ->where('invitation_sent_at', '<=', $limit)
                ->where(fn (Builder $last) => $last->whereNull('last_reminder_at')->orWhere('last_reminder_at', '<=', $limit));
        } else {
            $query->whereHas('event', fn (Builder $event) => $event
                ->where('starts_at', '<=', now()->addDays(self::EVENT_DAYS_BEFORE))
                ->where(fn (Builder $date) => $date->whereNull('participants.event_reminded_for')->orWhereColumn('participants.event_reminded_for', '!=', 'events.starts_at')))
                ->where(fn (Builder $last) => $last->whereNull('last_reminder_at')->orWhere('last_reminder_at', '<=', now()->subDays(self::MIN_INTERVAL_DAYS)));
        }

        return $query->with('event.members')->orderBy('id')->get()
            ->filter(fn (Participant $participant): bool => $this->isDaytime($participant->event->timezone) && ! $participant->isOrganizer())
            ->values();
    }

    /**
     * Indique si ce rappel reste legitime, sans tenir compte de sa frequence. A verifier juste avant l'envoi.
     */
    public function isAllowed(Participant $participant, ReminderKind $kind): bool
    {
        return $this->allowed($kind)->whereKey($participant->id)->exists() && ! $participant->isOrganizer();
    }

    /**
     * Conditions independantes de la frequence.
     *
     * @return Builder<Participant>
     */
    private function allowed(ReminderKind $kind): Builder
    {
        return Participant::query()
            ->whereNotNull('email')
            ->where('accepts_reminders', true)
            ->where('is_honoree', false)
            // Un acces coupe par l'organisateur le reste : un rappel ne doit pas le rouvrir.
            ->whereHas('accessTokens', fn (Builder $tokens) => $tokens->whereNull('revoked_at')->where('expires_at', '>', now()))
            ->whereHas('event', fn (Builder $event) => $event
                ->where('reminders_enabled', true)
                ->where('starts_at', '>', now())
                // Un compte desactive, pour abus par exemple, n'envoie plus rien.
                ->whereHas('members', fn (Builder $members) => $members->where('role', EventRole::Owner)
                    ->whereHas('user', fn (Builder $user) => $user->whereNull('disabled_at'))))
            ->when(
                $kind === ReminderKind::Rsvp,
                fn (Builder $query) => $query->where('invitation_status', InvitationStatus::Sent)
                    ->whereIn('status', [ParticipantStatus::Invited, ParticipantStatus::Pending]),
                fn (Builder $query) => $query->where('status', ParticipantStatus::Confirmed),
            );
    }

    /**
     * Evite les emails de nuit.
     */
    private function isDaytime(string $timezone): bool
    {
        $hour = now()->setTimezone($timezone)->hour;

        return $hour >= self::FIRST_HOUR && $hour < self::LAST_HOUR;
    }
}
