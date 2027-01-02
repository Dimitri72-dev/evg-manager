<?php

declare(strict_types=1);

namespace App\Modules\Planning\Http\Requests;

use App\Modules\Event\Models\Event;
use App\Shared\Geo\Coordinates;
use App\Shared\Http\LocalTime;
use App\Shared\Visibility\Visibility;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Creation (POST) ou remplacement (PUT) d'une etape. Les dates sont en heure locale de l'evenement.
 */
final class ScheduleItemRequest extends FormRequest
{
    /**
     * Regles de validation.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            // L'activite doit appartenir au meme evenement.
            'activity_id' => ['nullable', 'uuid', Rule::exists('activities', 'id')->where('event_id', $this->event()->id)],
            'title' => ['nullable', 'required_without:activity_id', 'string', 'max:120'],
            'starts_at' => ['required', ...LocalTime::RULES],
            'ends_at' => ['nullable', ...LocalTime::RULES],
            'travel_minutes' => ['nullable', 'integer', 'min:1', 'max:1440'],
            'address' => ['nullable', 'string', 'max:200'],
            'notes' => ['nullable', 'string', 'max:2000'],
            ...Coordinates::RULES,
            // Au remplacement, une visibilite oubliee ne doit pas devoiler une surprise.
            'visibility' => [$this->isMethod('POST') ? 'filled' : 'required', Rule::enum(Visibility::class)],
        ];
    }

    /**
     * Compare les dates une fois converties dans le fuseau de l'evenement.
     *
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            $timezone = $this->event()->timezone;
            $end = LocalTime::toUtc($this->input('ends_at'), $timezone);

            if ($end?->lessThan(LocalTime::toUtc($this->input('starts_at'), $timezone)) === true) {
                $validator->errors()->add('ends_at', __('event.ends_before_start'));
            }
        }];
    }

    /**
     * Etape complete, dates converties en UTC : un champ absent est vide.
     *
     * @return array<string, mixed>
     */
    public function itemData(): array
    {
        /** @var array<string, mixed> $data */
        $data = $this->validated();
        $timezone = $this->event()->timezone;

        return [
            ...array_fill_keys(array_keys($this->rules()), null),
            'visibility' => Visibility::Participants,
            ...$data,
            'starts_at' => LocalTime::toUtc($data['starts_at'], $timezone),
            'ends_at' => LocalTime::toUtc($data['ends_at'] ?? null, $timezone),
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
