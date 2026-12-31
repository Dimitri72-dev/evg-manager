<?php

declare(strict_types=1);

namespace App\Modules\Poll\Http\Requests;

use App\Shared\Http\LocalTime;
use App\Shared\Visibility\Visibility;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Creation ou remplacement d'un sondage. Tout est explicite : l'anonymat et la visibilite ne se devinent pas.
 */
final class PollRequest extends FormRequest
{
    use ReadsDeadline;

    /**
     * Regles de validation.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'question' => ['required', 'string', 'max:200'],
            'options' => ['required', 'list', 'min:2', 'max:20'],
            'options.*' => ['required', 'string', 'max:120', 'distinct:ignore_case'],
            'is_multiple' => ['required', 'boolean'],
            'is_anonymous' => ['required', 'boolean'],
            'visibility' => ['required', Rule::enum(Visibility::class)],
            'closes_at' => ['nullable', ...LocalTime::RULES],
        ];
    }

    /**
     * Choix, dans l'ordre.
     *
     * @return list<string>
     */
    public function labels(): array
    {
        /** @var list<string> */
        return $this->validated('options');
    }

    /**
     * Champs du sondage, hors choix.
     *
     * @return array<string, mixed>
     */
    public function pollData(): array
    {
        /** @var array<string, mixed> $data */
        $data = $this->safe()->except('options');

        return [...$data, 'closes_at' => $this->deadline()];
    }
}
