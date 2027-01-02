<?php

declare(strict_types=1);

namespace App\Modules\Accommodation\Http\Requests;

use App\Modules\Event\Models\Event;
use App\Shared\Geo\Coordinates;
use App\Shared\Http\LocalTime;
use App\Shared\Visibility\Visibility;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Creation (POST) ou remplacement (PUT) d'un logement.
 */
final class AccommodationRequest extends FormRequest
{
    private const MAX_CENTS = 100_000_000;

    /**
     * Regles de validation.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:5000'],
            'price_cents' => ['nullable', 'integer', 'min:0', 'max:'.self::MAX_CENTS],
            'check_in_at' => ['nullable', 'required_with:check_out_at', ...LocalTime::RULES],
            'check_out_at' => ['nullable', ...LocalTime::RULES, 'after:check_in_at'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'owner_contact' => ['nullable', 'string', 'max:200'],
            'booking_notes' => ['nullable', 'string', 'max:5000'],
            'access_info' => ['nullable', 'string', 'max:5000'],
            ...Coordinates::RULES,
            // Au remplacement, une visibilite oubliee ne doit pas devoiler une surprise.
            'visibility' => [$this->isMethod('POST') ? 'filled' : 'required', Rule::enum(Visibility::class)],
        ];
    }

    /**
     * Fiche complete : un champ absent est vide.
     *
     * @return array<string, mixed>
     */
    public function accommodationData(): array
    {
        /** @var Event $event */
        $event = $this->route('event');
        /** @var array<string, mixed> $data */
        $data = $this->validated();

        return [
            ...array_fill_keys(array_keys($this->rules()), null),
            'visibility' => Visibility::Participants,
            ...$data,
            'check_in_at' => LocalTime::toUtc($data['check_in_at'] ?? null, $event->timezone),
            'check_out_at' => LocalTime::toUtc($data['check_out_at'] ?? null, $event->timezone),
        ];
    }
}
