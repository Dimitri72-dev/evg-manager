<?php

declare(strict_types=1);

namespace App\Modules\Gallery\Http\Requests;

use App\Shared\Visibility\Visibility;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Choix de montrer ou non des photos au futur marie.
 */
final class PhotoVisibilityRequest extends FormRequest
{
    /**
     * Regles de validation.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return ['show_honoree' => ['required', 'boolean']];
    }

    /**
     * Public choisi.
     */
    public function visibility(): Visibility
    {
        return $this->boolean('show_honoree') ? Visibility::Everyone : Visibility::Participants;
    }
}
