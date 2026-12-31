<?php

declare(strict_types=1);

namespace App\Shared\Audit;

/**
 * Actions sensibles consignees dans le journal d'audit.
 */
enum AuditAction: string
{
    case AccountCreated = 'account.created';
    case AccountDeleted = 'account.deleted';
    case LoginSucceeded = 'auth.login_succeeded';
    case LoginFailed = 'auth.login_failed';
    case LoggedOut = 'auth.logged_out';
    case PasswordChanged = 'auth.password_changed';
}
