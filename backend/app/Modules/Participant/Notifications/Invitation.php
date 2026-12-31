<?php

declare(strict_types=1);

namespace App\Modules\Participant\Notifications;

use App\Shared\Mail\SafeText;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/**
 * Invitation contenant le lien prive du participant.
 */
final class Invitation extends Notification
{
    public function __construct(
        private readonly string $participantName,
        private readonly string $organizerName,
        private readonly string $eventName,
        private readonly string $url,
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
        return (new MailMessage)
            ->subject(__('participant.mail.subject', ['event' => Str::squish($this->eventName)]))
            ->greeting(SafeText::trans('participant.mail.greeting', ['name' => $this->participantName]))
            ->line(SafeText::trans('participant.mail.intro', ['organizer' => $this->organizerName, 'event' => $this->eventName]))
            ->action(__('participant.mail.action'), $this->url)
            ->line(__('participant.mail.personal'))
            ->line(__('participant.mail.ignore'))
            ->salutation(__('participant.mail.salutation'));
    }
}
