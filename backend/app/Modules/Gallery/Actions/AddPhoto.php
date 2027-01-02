<?php

declare(strict_types=1);

namespace App\Modules\Gallery\Actions;

use App\Modules\Event\Models\Event;
use App\Modules\Gallery\Models\Photo;
use App\Modules\Participant\Models\Participant;
use App\Shared\Visibility\Visibility;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Throwable;

/**
 * Ajoute une photo a la galerie.
 */
final readonly class AddPhoto
{
    public function __construct(private ConvertPhoto $convert) {}

    /**
     * Convertit la photo, puis l'enregistre si les quotas le permettent.
     *
     * @throws ConflictHttpException quota atteint
     * @throws Throwable enregistrement impossible
     */
    public function handle(Event $event, ?Participant $author, UploadedFile $file, Visibility $visibility): Photo
    {
        // Evite une conversion inutile ; le controle sous verrou fait foi.
        $this->ensureRoom($event, $author);
        ['width' => $width, 'height' => $height, 'files' => $files] = $this->convert->handle($file->getPathname());

        return DB::transaction(function () use ($event, $author, $visibility, $width, $height, $files): Photo {
            // Verrou : des envois simultanes ne doivent pas depasser le quota.
            Event::whereKey($event->id)->lockForUpdate()->firstOrFail();
            $this->ensureRoom($event, $author);

            $photo = Photo::create([
                'event_id' => $event->id, 'participant_id' => $author?->id,
                'width' => $width, 'height' => $height, 'visibility' => $visibility,
            ]);
            // En dernier : si l'ecriture echoue, la photo n'est pas enregistree.
            foreach ($files as $size => $content) {
                Photo::disk()->put("$event->id/$photo->id-$size.jpg", $content);
            }

            return $photo;
        });
    }

    /**
     * Verifie les quotas de l'evenement et de l'auteur.
     */
    private function ensureRoom(Event $event, ?Participant $author): void
    {
        $photos = Photo::where('event_id', $event->id);

        if ($photos->count() >= config()->integer('evg.gallery_max_photos')) {
            throw new ConflictHttpException(__('gallery.full'));
        }
        if ($author !== null && $photos->where('participant_id', $author->id)->count() >= config()->integer('evg.gallery_max_photos_per_person')) {
            throw new ConflictHttpException(__('gallery.too_many', ['max' => config()->integer('evg.gallery_max_photos_per_person')]));
        }
    }
}
