<?php

declare(strict_types=1);

namespace App\Modules\Privacy\Actions;

use App\Modules\Event\Models\Event;
use App\Modules\Gallery\Enums\PhotoSize;
use App\Modules\Gallery\Models\Photo;
use App\Modules\Privacy\Queries\EventData;
use RuntimeException;
use ZipArchive;

/**
 * Reunit les donnees et les photos d'un evenement dans une archive.
 */
final readonly class BuildEventArchive
{
    public function __construct(private EventData $data) {}

    /**
     * Cree l'archive et renvoie son chemin. A supprimer apres l'envoi.
     */
    public function handle(Event $event): string
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'evg-export-');
        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Archive impossible a creer.');
        }
        $zip->addFromString('donnees.json', json_encode($this->data->handle($event), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));

        foreach ($event->photos()->get() as $photo) {
            $file = $photo->path(PhotoSize::Full);

            if (Photo::disk()->exists($file)) {
                $zip->addFile(Photo::disk()->path($file), "photos/$photo->id.jpg");
                // Un JPEG ne se comprime plus : gagne du temps.
                $zip->setCompressionName("photos/$photo->id.jpg", ZipArchive::CM_STORE);
            }
        }

        return $zip->close() ? $path : throw new RuntimeException('Archive impossible a ecrire.');
    }
}
