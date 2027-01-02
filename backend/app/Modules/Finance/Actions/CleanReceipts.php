<?php

declare(strict_types=1);

namespace App\Modules\Finance\Actions;

use App\Modules\Finance\Models\Expense;
use Illuminate\Support\Str;

/**
 * Supprime les justificatifs qui ne correspondent plus a aucune depense : envoi interrompu ou restauration.
 *
 * Ceux d'un evenement supprime disparaissent avec son dossier (voir CleanGallery).
 */
final readonly class CleanReceipts
{
    /**
     * Parcourt tout le stockage.
     */
    public function handle(): void
    {
        $disk = Expense::receiptDisk();

        foreach (array_filter($disk->directories(), Str::isUuid(...)) as $eventId) {
            $known = Expense::where('event_id', $eventId)->whereNotNull('receipt')->pluck('receipt')->flip();

            foreach ($disk->files(Expense::receiptDirectory($eventId)) as $path) {
                // Une heure de delai : un envoi en cours n'est pas encore en base.
                if (! $known->has(basename($path)) && $disk->lastModified($path) < now()->subHour()->getTimestamp()) {
                    $disk->delete($path);
                }
            }
        }
    }
}
