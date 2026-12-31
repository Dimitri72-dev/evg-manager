<?php

declare(strict_types=1);

namespace App\Modules\User\Actions;

use App\Modules\User\Models\User;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Remplace le mot de passe et ferme toutes les sessions deja ouvertes.
 */
final readonly class ChangePassword
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * Applique le nouveau mot de passe. L'appelant rouvre ensuite la session courante.
     */
    public function handle(User $user, string $password): void
    {
        DB::transaction(function () use ($user, $password): void {
            $user->password = $password;
            // Invalide aussi les cookies "rester connecte".
            $user->setRememberToken(Str::random(60));
            $user->save();

            DB::table(config()->string('session.table'))->where('user_id', $user->id)->delete();
            $this->audit->record(AuditAction::PasswordChanged, $user);
        });
    }
}
