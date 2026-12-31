<?php

declare(strict_types=1);

namespace App\Modules\User\Actions;

use App\Modules\User\Events\AccountDeletionRequested;
use App\Modules\User\Models\User;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/**
 * Supprime definitivement un compte et ses donnees personnelles.
 */
final readonly class DeleteAccount
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * Verifie qu'aucun module ne s'oppose a la suppression. A appeler avant de fermer la session.
     *
     * @throws HttpExceptionInterface suppression refusee
     */
    public function ensureAllowed(User $user): void
    {
        AccountDeletionRequested::dispatch($user);
    }

    /**
     * Efface le compte, ses sessions et ses liens en attente.
     */
    public function handle(User $user): void
    {
        DB::transaction(function () use ($user): void {
            DB::table(config()->string('session.table'))->where('user_id', $user->id)->delete();
            DB::table(config()->string('auth.passwords.users.table'))->where('email', $user->email)->delete();
            $user->delete();

            // Sans auteur : le compte n'existe plus, seul son identifiant technique est conserve.
            $this->audit->record(AuditAction::AccountDeleted, subject: $user);
        });
    }
}
