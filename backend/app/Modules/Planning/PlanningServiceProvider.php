<?php

declare(strict_types=1);

namespace App\Modules\Planning;

use App\Modules\Event\Models\Event;
use App\Modules\Planning\Actions\ShiftSchedule;
use Illuminate\Support\ServiceProvider;

/**
 * Lien entre le planning et le module Event.
 */
class PlanningServiceProvider extends ServiceProvider
{
    /**
     * Decale le planning quand le fuseau de l'evenement change.
     */
    public function boot(): void
    {
        Event::updated(function (Event $event): void {
            $previous = $event->getOriginal('timezone');

            if ($event->wasChanged('timezone') && is_string($previous)) {
                $this->app->make(ShiftSchedule::class)->handle($event, $previous);
            }
        });
    }
}
