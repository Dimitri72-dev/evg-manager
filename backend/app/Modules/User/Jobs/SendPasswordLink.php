<?php

declare(strict_types=1);

namespace App\Modules\User\Jobs;

use App\Modules\User\Models\User;
use App\Modules\User\Notifications\ChoosePassword;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Password;

/**
 * Envoie le lien de reinitialisation si l'adresse correspond a un compte, sinon ne fait rien.
 */
final class SendPasswordLink implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public function __construct(public readonly string $email) {}

    /**
     * Traite la demande de reinitialisation.
     */
    public function handle(): void
    {
        Password::sendResetLink(
            ['email' => $this->email],
            fn (User $user, string $token) => $user->notify(
                new ChoosePassword($token, isNewAccount: $user->email_verified_at === null),
            ),
        );
    }
}
