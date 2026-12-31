<?php

declare(strict_types=1);

namespace App\Modules\User\Jobs;

use App\Modules\User\Models\User;
use App\Modules\User\Notifications\AccountAlreadyExists;
use App\Modules\User\Notifications\ChoosePassword;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditLogger;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * Cree un compte sans mot de passe utilisable, puis envoie le lien pour en choisir un.
 *
 * Execute en file d'attente : ni la reponse HTTP ni sa duree ne revelent si l'adresse est deja connue.
 */
final class RegisterAccount implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $name,
        public readonly string $email,
    ) {}

    /**
     * Traite la demande d'inscription.
     */
    public function handle(AuditLogger $audit): void
    {
        // Le mot de passe aleatoire n'est communique a personne.
        $user = User::firstOrCreate(['email' => $this->email], ['name' => $this->name, 'password' => Str::random(64)]);

        if ($user->wasRecentlyCreated) {
            $audit->record(AuditAction::AccountCreated, $user);
        }

        if ($user->disabled_at !== null) {
            return;
        }

        if ($user->email_verified_at !== null) {
            $user->notify(new AccountAlreadyExists);

            return;
        }

        Password::sendResetLink(
            ['email' => $user->email],
            fn (User $user, string $token) => $user->notify(new ChoosePassword($token, isNewAccount: true)),
        );
    }
}
