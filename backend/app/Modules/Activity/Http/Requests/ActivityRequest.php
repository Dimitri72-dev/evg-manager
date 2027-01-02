<?php

declare(strict_types=1);

namespace App\Modules\Activity\Http\Requests;

use App\Modules\Activity\Enums\BookingStatus;
use App\Shared\Geo\Coordinates;
use App\Shared\Visibility\Visibility;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Creation (POST) ou remplacement (PUT) d'une activite.
 */
final class ActivityRequest extends FormRequest
{
    private const MAX_CENTS = 100_000_000;

    /**
     * Regles de validation.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        // Au remplacement, une visibilite oubliee ne doit pas devoiler une surprise.
        $choice = $this->isMethod('POST') ? 'filled' : 'required';

        return [
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:5000'],
            'duration_minutes' => ['nullable', 'integer', 'min:1', 'max:10080'],
            'address' => ['nullable', 'string', 'max:200'],
            'price_per_person_cents' => ['nullable', 'integer', 'min:0', 'max:'.self::MAX_CENTS],
            'price_total_cents' => ['nullable', 'integer', 'min:0', 'max:'.self::MAX_CENTS],
            'min_participants' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'max_participants' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'contact' => ['nullable', 'string', 'max:200'],
            // http(s) uniquement : une adresse "javascript:" s'executerait au clic.
            'website' => ['nullable', 'string', 'url:http,https', 'max:2000'],
            'booking_status' => [$choice, Rule::enum(BookingStatus::class)],
            'booking_notes' => ['nullable', 'string', 'max:5000'],
            ...Coordinates::RULES,
            'visibility' => [$choice, Rule::enum(Visibility::class)],
        ];
    }

    /**
     * Compare les tailles de groupe.
     *
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isEmpty()
                && $this->filled(['min_participants', 'max_participants'])
                && $this->integer('max_participants') < $this->integer('min_participants')) {
                $validator->errors()->add('max_participants', __('activity.max_below_min'));
            }
        }];
    }

    /**
     * Fiche complete : un champ absent est vide.
     *
     * @return array<string, mixed>
     */
    public function activityData(): array
    {
        /** @var array<string, mixed> $data */
        $data = $this->validated();

        return [
            ...array_fill_keys(array_keys($this->rules()), null),
            'booking_status' => BookingStatus::Idea,
            'visibility' => Visibility::Participants,
            ...$data,
        ];
    }
}
