<?php

declare(strict_types=1);

namespace App\Modules\Gallery\Http\Requests;

use App\Shared\Visibility\Visibility;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

/**
 * Envoi d'une photo.
 */
final class PhotoRequest extends FormRequest
{
    /**
     * Regles de validation.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            // Type lu dans le contenu, et non dans le nom du fichier.
            'photo' => ['bail', 'required', 'file', 'mimetypes:image/jpeg,image/png,image/webp', 'max:10240'],
            'show_honoree' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Messages propres a ce formulaire.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'photo.mimetypes' => __('gallery.wrong_type'),
            'photo.max' => __('gallery.too_heavy'),
            'photo.uploaded' => __('gallery.too_heavy'),
        ];
    }

    /**
     * Fichier recu.
     */
    public function photo(): UploadedFile
    {
        /** @var UploadedFile */
        return $this->validated('photo');
    }

    /**
     * Public choisi ; sans choix, le futur marie ne voit pas la photo.
     */
    public function visibility(): Visibility
    {
        return $this->boolean('show_honoree') ? Visibility::Everyone : Visibility::Participants;
    }
}
