<?php

declare(strict_types=1);

namespace App\Modules\User\Notifications;

use App\Modules\User\Models\User;
use App\Shared\Mail\SafeText;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Previent le titulaire d'un compte qu'une inscription a ete tentee avec son adresse.
 */
final class AccountAlreadyExists extends Notification
{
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
    public function toMail(User $user): MailMessage
    {
        return (new MailMessage)
            ->subject(__('account.mail.exists.subject'))
            ->greeting(SafeText::trans('account.mail.greeting', ['name' => $user->name]))
            ->line(__('account.mail.exists.intro'))
            ->action(__('account.mail.exists.action'), config()->string('app.url').'/connexion')
            ->line(__('account.mail.exists.ignore'))
            ->salutation(__('account.mail.salutation'));
    }
}
