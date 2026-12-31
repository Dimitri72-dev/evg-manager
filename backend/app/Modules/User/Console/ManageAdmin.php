<?php

declare(strict_types=1);

namespace App\Modules\User\Console;

use App\Modules\User\Models\User;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditLogger;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Accorde ou retire le role d'administrateur. Volontairement absent de l'API.
 */
final class ManageAdmin extends Command
{
    protected $signature = 'evg:admin {email : Adresse d\'un compte existant} {--revoke : Retire le role}';

    protected $description = 'Accorde ou retire le role d\'administrateur de la plateforme';

    /**
     * Execute la commande.
     */
    public function handle(AuditLogger $audit): int
    {
        $user = User::firstWhere('email', Str::lower(trim($this->argument('email'))));
        $grant = ! $this->option('revoke');

        if ($user === null) {
            $this->components->error('Aucun compte avec cette adresse. Inscrivez-vous d\'abord dans l\'application.');

            return self::FAILURE;
        }
        // Sans verification, l'adresse pourrait avoir ete saisie par n'importe qui.
        if ($grant && ($user->email_verified_at === null || $user->disabled_at !== null)) {
            $this->components->error('Ce compte n\'est pas verifie ou est desactive.');

            return self::FAILURE;
        }

        if ($user->is_admin !== $grant) {
            $user->is_admin = $grant;
            $user->save();
            $audit->record($grant ? AuditAction::AdminGranted : AuditAction::AdminRevoked, subject: $user);
        }
        $this->components->info($grant ? 'Ce compte est administrateur.' : 'Ce compte n\'est plus administrateur.');

        return self::SUCCESS;
    }
}
