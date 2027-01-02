<?php

declare(strict_types=1);

namespace App\Modules\Gallery;

use App\Modules\Event\Models\Event;
use App\Modules\Gallery\Jobs\DeleteEventPhotos;
use Illuminate\Support\ServiceProvider;

/**
 * Supprime les fichiers d'un evenement supprime : la base n'efface que leurs fiches.
 */
class GalleryServiceProvider extends ServiceProvider
{
    /**
     * Ecoute la suppression des evenements.
     */
    public function boot(): void
    {
        Event::deleted(function (Event $event): void {
            DeleteEventPhotos::dispatch($event->id)->afterCommit();
        });
    }
}
