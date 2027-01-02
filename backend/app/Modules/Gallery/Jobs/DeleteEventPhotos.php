<?php

declare(strict_types=1);

namespace App\Modules\Gallery\Jobs;

use App\Modules\Gallery\Models\Photo;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Supprime les fichiers d'un evenement. En cas d'echec, le nettoyage quotidien prend le relais.
 */
final class DeleteEventPhotos implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly string $eventId) {}

    /**
     * Efface le dossier.
     */
    public function handle(): void
    {
        Photo::disk()->deleteDirectory($this->eventId);
    }
}
