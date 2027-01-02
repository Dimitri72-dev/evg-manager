<?php

declare(strict_types=1);

namespace App\Modules\Privacy\Jobs;

use App\Modules\Event\Enums\EventRole;
use App\Modules\Event\Models\Event;
use App\Modules\Privacy\Notifications\PurgeNotice;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\WithoutRelations;
use Illuminate\Support\Facades\Notification;

/**
 * Avertit l'organisateur principal que son evenement va etre supprime.
 */
final class SendPurgeNotice implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public bool $deleteWhenMissingModels = true;

    public function __construct(
        #[WithoutRelations]
        public readonly Event $event,
    ) {}

    /**
     * Delais avant chaque nouvel essai, en secondes.
     *
     * @return list<int>
     */
    public function backoff(): array
    {
        return [10, 60];
    }

    /**
     * Envoie l'email, puis fait courir le delai. En cas d'echec rien n'est note : rien ne sera supprime.
     */
    public function handle(): void
    {
        $date = $this->event->retainedUntil();

        if ($this->event->purge_notified_at !== null || $date === null) {
            return;
        }
        $owner = $this->event->members()->where('role', EventRole::Owner)->with('user')->sole()->user;
        Notification::route('mail', $owner->email)->notifyNow(new PurgeNotice($owner->name, $this->event, $date));

        // Sans toucher a updated_at, d'ou part le delai d'un evenement sans date.
        Event::whereKey($this->event->id)->toBase()->update(['purge_notified_at' => now()]);
    }
}
