<?php

declare(strict_types=1);

namespace App\Modules\User\Events;

use App\Modules\User\Models\User;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Emis avant la suppression d'un compte : un module peut s'y opposer en levant une exception HTTP.
 */
final class AccountDeletionRequested
{
    use Dispatchable;

    public function __construct(public readonly User $user) {}
}
