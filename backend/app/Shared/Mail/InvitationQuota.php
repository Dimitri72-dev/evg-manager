<?php

declare(strict_types=1);

namespace App\Shared\Mail;

use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

/**
 * Limite les invitations par email, pour que l'application ne serve pas a du spam.
 */
final class InvitationQuota
{
    private const DAY = 86400;

    /**
     * Compte ces envois pour leur auteur et pour chaque destinataire, ou les refuse tous.
     *
     * @param  list<string>  $emails
     *
     * @throws TooManyRequestsHttpException limite quotidienne atteinte
     */
    public function consume(string $authorId, array $emails): void
    {
        $authorKey = 'invitations:user:'.$authorId;
        $recipients = collect($emails)
            ->countBy(fn (string $email): string => 'invitations:email:'.hash('sha256', Str::lower($email)));

        $exceeded = RateLimiter::attempts($authorKey) + count($emails) > config()->integer('evg.invitations_per_day')
            || $recipients->contains(fn (int $count, string $key): bool => RateLimiter::attempts($key) + $count > config()->integer('evg.invitations_per_recipient_per_day'));

        if ($exceeded) {
            throw new TooManyRequestsHttpException(message: __('participant.too_many_invitations'));
        }

        RateLimiter::increment($authorKey, self::DAY, count($emails));
        $recipients->each(fn (int $count, string $key) => RateLimiter::increment($key, self::DAY, $count));
    }
}
