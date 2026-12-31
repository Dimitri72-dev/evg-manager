<?php

declare(strict_types=1);

namespace App\Modules\Activity\Actions;

use App\Modules\Event\Models\Event;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Classe les activites d'un evenement.
 */
final readonly class OrderActivities
{
    /**
     * Enregistre l'ordre donne, qui doit contenir toutes les activites.
     *
     * @param  list<string>  $ids
     *
     * @throws ConflictHttpException la liste a change entre-temps
     */
    public function handle(Event $event, array $ids): void
    {
        DB::transaction(function () use ($event, $ids): void {
            Event::whereKey($event->id)->lockForUpdate()->firstOrFail();
            $activities = $event->activities()->get()->keyBy('id');

            if ($activities->count() !== count($ids) || $activities->only($ids)->count() !== count($ids)) {
                throw new ConflictHttpException(__('activity.list_changed'));
            }
            foreach ($ids as $index => $id) {
                $activities[$id]->update(['position' => $index + 1]);
            }
        });
    }
}
