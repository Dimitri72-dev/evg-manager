<?php

declare(strict_types=1);

namespace App\Modules\User\Actions;

use App\Modules\User\Models\User;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Desactive ou reactive un compte. Ses evenements sont conserves.
 */
final readonly class SetAccountStatus
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * Applique le nouvel etat ; sans effet s'il est deja en place.
     */
    public function handle(User $user, bool $disabled, User $author): void
    {
        if (($user->disabled_at !== null) === $disabled) {
            return;
        }

        DB::transaction(function () use ($user, $disabled, $author): void {
            $user->disabled_at = $disabled ? now()->toImmutable() : null;
            // Une reactivation ne doit pas ranimer d'anciennes sessions ni d'anciens liens.
            $user->setRememberToken(Str::random(60));
            $user->save();
            DB::table(config()->string('session.table'))->where('user_id', $user->id)->delete();
            DB::table(config()->string('auth.passwords.users.table'))->where('email', $user->email)->delete();

            $this->audit->record($disabled ? AuditAction::AccountDisabled : AuditAction::AccountEnabled, $author, $user);
        });
    }
}
