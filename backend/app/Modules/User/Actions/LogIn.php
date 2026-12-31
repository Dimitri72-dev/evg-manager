<?php

declare(strict_types=1);

namespace App\Modules\User\Actions;

use App\Modules\User\Models\User;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditLogger;
use Illuminate\Auth\AuthManager;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Validation\ValidationException;

/**
 * Connecte un utilisateur et bloque les echecs repetes.
 */
final readonly class LogIn
{
    private const MAX_FAILURES = 5;

    private const LOCK_SECONDS = 60;

    public function __construct(
        private AuthManager $auth,
        private RateLimiter $limiter,
        private AuditLogger $audit,
    ) {}

    /**
     * Verifie les identifiants et ouvre la session.
     *
     * Le blocage porte sur le couple email et adresse IP : un tiers ne peut pas verrouiller le compte d'autrui.
     *
     * @throws ValidationException identifiants refuses, sans preciser lequel est faux
     * @throws ThrottleRequestsException trop d'echecs
     */
    public function handle(string $email, string $password, bool $remember, string $ip): User
    {
        $key = 'login:'.hash('sha256', $email.'|'.$ip);

        if ($this->limiter->tooManyAttempts($key, self::MAX_FAILURES)) {
            throw new ThrottleRequestsException(
                __('account.throttled'),
                headers: ['Retry-After' => $this->limiter->availableIn($key)],
            );
        }

        if (! $this->auth->guard('web')->attempt(['email' => $email, 'password' => $password], $remember)) {
            $this->limiter->hit($key, self::LOCK_SECONDS);
            $this->audit->record(AuditAction::LoginFailed, User::firstWhere('email', $email));

            throw ValidationException::withMessages(['email' => __('account.failed')]);
        }

        $this->limiter->clear($key);

        /** @var User $user */
        $user = $this->auth->guard('web')->user();
        $this->audit->record(AuditAction::LoginSucceeded, $user);

        return $user;
    }
}
