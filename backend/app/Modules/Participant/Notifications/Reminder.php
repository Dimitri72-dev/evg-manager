<?php

declare(strict_types=1);

namespace App\Modules\Participant\Notifications;

use App\Modules\Participant\Enums\ReminderKind;
use App\Modules\Participant\Models\Participant;
use App\Shared\Mail\SafeText;
use App\Shared\Mail\UnsubscribeToken;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Symfony\Component\Mime\Email;

/**
 * Rappel : reponse attendue, ou evenement proche.
 */
final class Reminder extends Notification
{
    public function __construct(
        private readonly Participant $participant,
        private readonly ReminderKind $kind,
        private readonly ?string $url,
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
     * Construit l'email. Le lieu n'y figure pas : il se lit dans l'espace, toujours a jour.
     */
    public function toMail(): MailMessage
    {
        $event = $this->participant->event;
        $key = 'participant.reminder.'.$this->kind->value;
        $date = (string) $event->starts_at?->setTimezone($event->timezone)->isoFormat('dddd D MMMM YYYY [à] HH:mm');
        $token = UnsubscribeToken::for($this->participant->id);
        $site = config()->string('app.url');

        $mail = (new MailMessage)
            ->subject(__("$key.subject", ['event' => Str::squish($event->name)]))
            ->greeting(SafeText::trans('participant.mail.greeting', ['name' => $this->participant->display_name]))
            ->line(SafeText::trans("$key.intro", ['event' => $event->name, 'date' => $date]));

        if ($this->url === null) {
            $mail->line(__('participant.reminder.usual_link'));
        } else {
            $mail->action(__("$key.action"), $this->url)->line(__('participant.mail.personal'));
        }

        return $mail
            ->line(new HtmlString(__('participant.reminder.unsubscribe', ['url' => "$site/desinscription#$token"])))
            ->salutation(__('participant.mail.salutation'))
            // Bouton de desinscription des messageries (RFC 8058) : un POST, sans ouvrir de page.
            ->withSymfonyMessage(function (Email $email) use ($site, $token): void {
                $email->getHeaders()
                    ->addTextHeader('List-Unsubscribe', "<$site/api/v1/reminders/unsubscribe/$token>")
                    ->addTextHeader('List-Unsubscribe-Post', 'List-Unsubscribe=One-Click');
            });
    }
}
