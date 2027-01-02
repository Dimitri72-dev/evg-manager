<?php

declare(strict_types=1);

namespace App\Modules\Gallery\Actions;

use App\Modules\Event\Models\Event;
use App\Modules\Gallery\Models\Photo;
use Illuminate\Support\Str;

/**
 * Supprime les fichiers qui ne correspondent plus a rien : envoi interrompu, suppression inachevee, restauration.
 */
final readonly class CleanGallery
{
    /**
     * Parcourt tout le stockage.
     */
    public function handle(): void
    {
        foreach (Photo::disk()->directories() as $eventId) {
            if (! Str::isUuid($eventId)) {
                continue;
            }
            if (! Event::whereKey($eventId)->exists()) {
                Photo::disk()->deleteDirectory($eventId);

                continue;
            }
            $known = Photo::where('event_id', $eventId)->pluck('id')->flip();

            foreach (Photo::disk()->files($eventId) as $path) {
                // Une heure de delai : un envoi en cours n'est pas encore en base.
                if (! $known->has(substr(basename($path), 0, 36)) && Photo::disk()->lastModified($path) < now()->subHour()->getTimestamp()) {
                    Photo::disk()->delete($path);
                }
            }
        }
    }
}
