<?php

declare(strict_types=1);

namespace App\Modules\Gallery\Models;

use App\Modules\Event\Models\Event;
use App\Modules\Gallery\Enums\PhotoSize;
use App\Modules\Participant\Models\Participant;
use App\Shared\Visibility\Visibility;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Photo partagee. Ses fichiers sont hors de la racine web et passent toujours par un controle des droits.
 *
 * @property string $id
 * @property string $event_id
 * @property string|null $participant_id auteur
 * @property int $width
 * @property int $height
 * @property Visibility $visibility
 * @property CarbonImmutable $created_at
 * @property-read Participant|null $participant
 */
#[Fillable(['event_id', 'participant_id', 'width', 'height', 'visibility'])]
class Photo extends Model
{
    use HasUuids;

    /**
     * Espace de stockage des photos.
     */
    public static function disk(): Filesystem&FilesystemAdapter
    {
        return Storage::disk('gallery');
    }

    /**
     * Evenement concerne.
     *
     * @return BelongsTo<Event, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * Auteur, null si sa fiche a ete supprimee.
     *
     * @return BelongsTo<Participant, $this>
     */
    public function participant(): BelongsTo
    {
        return $this->belongsTo(Participant::class);
    }

    /**
     * Chemin d'une version.
     */
    public function path(PhotoSize $size): string
    {
        return "$this->event_id/$this->id-$size->value.jpg";
    }

    /**
     * Sert une version. A appeler apres le controle des droits.
     */
    public function file(PhotoSize $size): Response
    {
        $path = $this->path($size);
        abort_unless(self::disk()->exists($path), 404);

        // Cache court et prive : une photo retiree ne doit pas rester visible longtemps.
        return self::disk()->response($path, headers: [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Supprime la photo et ses fichiers.
     */
    public function erase(): void
    {
        $this->delete();
        self::disk()->delete(array_map($this->path(...), PhotoSize::cases()));
    }

    /**
     * Conversions de types des attributs.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['visibility' => Visibility::class];
    }
}
