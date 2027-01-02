<?php

declare(strict_types=1);

namespace App\Modules\Participant\Actions;

use App\Modules\Participant\Enums\ReminderKind;
use App\Modules\Participant\Jobs\SendReminder;
use App\Modules\Participant\Models\Participant;
use App\Modules\Participant\Queries\FindReminders;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Met en file d'attente les rappels dus.
 */
final readonly class SendReminders
{
    private const DAY = 86400;

    public function __construct(private FindReminders $find) {}

    /**
     * Traite tous les evenements et renvoie le nombre de rappels demandes.
     */
    public function handle(): int
    {
        $sent = 0;

        // Le rappel de l'evenement passe avant : il ne peut pas attendre.
        foreach ([ReminderKind::Event, ReminderKind::Rsvp] as $kind) {
            foreach ($this->find->due($kind) as $participant) {
                $sent += $this->send($participant, $kind) ? 1 : 0;
            }
        }

        return $sent;
    }

    /**
     * Demande un rappel, au plus un par jour et par adresse, tous evenements confondus.
     */
    private function send(Participant $participant, ReminderKind $kind): bool
    {
        $key = 'reminders:email:'.hash('sha256', Str::lower((string) $participant->email));

        if (RateLimiter::tooManyAttempts($key, 1)) {
            return false;
        }
        RateLimiter::hit($key, self::DAY);

        // Note avant l'envoi : mieux vaut un rappel perdu qu'un rappel repete.
        $participant->update([
            'last_reminder_at' => now(),
            ...$kind === ReminderKind::Rsvp
                ? ['rsvp_reminders_count' => $participant->rsvp_reminders_count + 1]
                : ['event_reminded_for' => $participant->event->starts_at],
        ]);
        SendReminder::dispatch($participant, $kind);

        return true;
    }
}
