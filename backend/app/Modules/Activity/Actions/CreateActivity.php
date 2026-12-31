<?php

declare(strict_types=1);

namespace App\Modules\Activity\Actions;

use App\Modules\Activity\Models\Activity;
use App\Modules\Event\Models\Event;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Ajoute une activite a la fin du catalogue.
 */
final readonly class CreateActivity
{
    private const MAX_PER_EVENT = 200;

    /**
     * Enregistre l'activite.
     *
     * @param  array<string, mixed>  $data  donnees validees
     *
     * @throws ConflictHttpException catalogue plein
     */
    public function handle(Event $event, array $data): Activity
    {
        return DB::transaction(function () use ($event, $data): Activity {
            // Verrou : deux ajouts simultanes n'obtiennent pas la meme position.
            Event::whereKey($event->id)->lockForUpdate()->firstOrFail();

            if ($event->activities()->count() >= self::MAX_PER_EVENT) {
                throw new ConflictHttpException(__('activity.too_many'));
            }
            $last = $event->activities()->max('position');

            return $event->activities()->create([...$data, 'position' => (is_numeric($last) ? (int) $last : 0) + 1]);
        });
    }
}
