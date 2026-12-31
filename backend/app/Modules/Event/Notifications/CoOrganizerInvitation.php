<?php

declare(strict_types=1);

namespace App\Modules\Event\Notifications;

use App\Shared\Mail\SafeText;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/**
 * Annonce une invitation a co-organiser. L'email ne donne aucun acces : il faut se connecter avec cette adresse.
 */
final class CoOrganizerInvitation extends Notification
{
    public function __construct(private readonly string $ownerName, private readonly string $eventName) {}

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
            ->subject(__('event.mail.subject', ['event' => Str::squish($this->eventName)]))
            ->greeting(__('event.mail.greeting'))
            ->line(SafeText::trans('event.mail.intro', ['owner' => $this->ownerName, 'event' => $this->eventName]))
            ->line(__('event.mail.how'))
            ->action(__('event.mail.action'), config()->string('app.url').'/evenements')
            ->line(__('event.mail.secret'))
            ->line(__('event.mail.ignore'))
            ->salutation(__('event.mail.salutation'));
    }
}
