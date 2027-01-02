<?php

declare(strict_types=1);

namespace App\Modules\Transport\Http\Requests;

use App\Modules\Event\Models\Event;
use App\Shared\Geo\Coordinates;
use App\Shared\Http\LocalTime;
use App\Shared\Visibility\Visibility;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Creation (POST) ou remplacement (PUT) d'un trajet, hors passagers.
 */
final class TripRequest extends FormRequest
{
    /**
     * Regles de validation.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'label' => ['required', 'string', 'max:120'],
            'driver_id' => ['nullable', 'uuid', Rule::exists('participants', 'id')->where('event_id', $this->event()->id)],
            'seats' => ['required', 'integer', 'min:1', 'max:100'],
            'departs_at' => ['nullable', ...LocalTime::RULES],
            'departure_address' => ['nullable', 'string', 'max:200'],
            'arrival_address' => ['nullable', 'string', 'max:200'],
            'meeting_point' => ['nullable', 'string', 'max:500'],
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
    public function tripData(): array
    {
        /** @var array<string, mixed> $data */
        $data = $this->validated();

        return [
            ...array_fill_keys(array_keys($this->rules()), null),
            'visibility' => Visibility::Participants,
            ...$data,
            'departs_at' => LocalTime::toUtc($data['departs_at'] ?? null, $this->event()->timezone),
        ];
    }

    /**
     * Evenement de la route.
     */
    private function event(): Event
    {
        /** @var Event */
        return $this->route('event');
    }
}
