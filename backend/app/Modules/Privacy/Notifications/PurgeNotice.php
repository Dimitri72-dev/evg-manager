<?php

declare(strict_types=1);

namespace App\Modules\Privacy\Notifications;

use App\Modules\Event\Models\Event;
use App\Shared\Mail\SafeText;
use Carbon\CarbonImmutable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/**
 * Annonce la suppression automatique d'un evenement.
 */
final class PurgeNotice extends Notification
{
    public function __construct(
        private readonly string $ownerName,
        private readonly Event $event,
        private readonly CarbonImmutable $date,
    ) {}

    /**
     * Canaux d'envoi.
     *
     * @return list<string>
     */
    public function via(): array
    {
        return ['mail'];
    }

    /**
     * Construit l'email.
     */
    public function toMail(): MailMessage
    {
        $date = (string) $this->date->setTimezone($this->event->timezone)->isoFormat('D MMMM YYYY');

        return (new MailMessage)
            ->subject(__('privacy.notice.subject', ['event' => Str::squish($this->event->name)]))
            ->greeting(SafeText::trans('privacy.notice.greeting', ['name' => $this->ownerName]))
            ->line(SafeText::trans('privacy.notice.intro', ['event' => $this->event->name, 'date' => $date]))
            ->line(__('privacy.notice.choice'))
            ->action(__('privacy.notice.action'), config()->string('app.url')."/evenements/{$this->event->id}/modifier")
            ->salutation(__('privacy.notice.salutation'));
    }
}
