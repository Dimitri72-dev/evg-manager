<?php

declare(strict_types=1);

namespace App\Modules\Privacy\Actions;

use App\Modules\Event\Actions\DeleteEvent;
use App\Modules\Event\Models\Event;
use App\Modules\Event\Models\EventMember;
use App\Modules\Privacy\Jobs\SendPurgeNotice;
use App\Modules\User\Actions\DeleteAccount;
use App\Modules\User\Models\User;

/**
 * Supprime les donnees dont la duree de conservation est depassee.
 */
final readonly class PurgeExpiredData
{
    /** Un compte jamais active peut porter l'adresse de quelqu'un qui n'a rien demande. */
    private const UNVERIFIED_ACCOUNT_DAYS = 30;

    public function __construct(private DeleteEvent $deleteEvent, private DeleteAccount $deleteAccount) {}

    /**
     * Traite les evenements, puis les comptes jamais actives.
     */
    public function handle(): void
    {
        if (config()->integer('evg.event_retention_days') > 0) {
            $this->events();
        }
        User::whereNull('email_verified_at')->whereNull('disabled_at')
            ->where('created_at', '<', now()->subDays(self::UNVERIFIED_ACCOUNT_DAYS))
            ->whereNotIn('id', EventMember::select('user_id'))
            ->get()->each(fn (User $user) => $this->deleteAccount->handle($user));
    }

    /**
     * Avertit, puis supprime une fois le delai ecoule.
     */
    private function events(): void
    {
        $now = now()->toImmutable();
        $notice = Event::PURGE_NOTICE_DAYS;

        // Date modifiee ou conservation prolongee depuis l'avertissement : il faudra avertir de nouveau.
        Event::whereNotNull('purge_notified_at')
            ->whereNotIn('id', Event::retentionEndedAt($now->addDays($notice))->select('id'))
            ->toBase()->update(['purge_notified_at' => null]);

        Event::retentionEndedAt($now)->where('purge_notified_at', '<=', $now->subDays($notice))
            ->get()->each(fn (Event $event) => $this->deleteEvent->handle($event, null));

        Event::retentionEndedAt($now->addDays($notice))->whereNull('purge_notified_at')
            ->get()->each(fn (Event $event) => SendPurgeNotice::dispatch($event));
    }
}
