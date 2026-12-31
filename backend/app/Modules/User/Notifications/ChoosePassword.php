<?php

declare(strict_types=1);

namespace App\Modules\User\Notifications;

use App\Modules\User\Models\User;
use App\Shared\Mail\SafeText;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Lien permettant de choisir un mot de passe (nouveau compte ou oubli).
 */
final class ChoosePassword extends Notification
{
    public function __construct(
        private readonly string $token,
        private readonly bool $isNewAccount,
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
    public function toMail(User $user): MailMessage
    {
        $key = $this->isNewAccount ? 'account.mail.welcome' : 'account.mail.reset';

        return (new MailMessage)
            ->subject(__("$key.subject"))
            ->greeting(SafeText::trans('account.mail.greeting', ['name' => $user->name]))
            ->line(__("$key.intro"))
            ->action(__("$key.action"), $this->url($user))
            ->line(__('account.mail.expiry', ['minutes' => config()->integer('auth.passwords.users.expire')]))
            ->line(__("$key.ignore"))
            ->salutation(__('account.mail.salutation'));
    }

    /**
     * Adresse du frontend. Apres le #, le jeton n'est transmis ni aux journaux ni au Referer.
     */
    private function url(User $user): string
    {
        return config()->string('app.url').'/mot-de-passe#'.http_build_query([
            'token' => $this->token,
            'email' => $user->email,
        ]);
    }
}
