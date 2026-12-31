<?php

declare(strict_types=1);

namespace App\Modules\Availability\Http\Requests;

use App\Modules\Event\Models\Event;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Nouvelle date candidate ; sans fin, elle dure un seul jour.
 */
final class DateOptionRequest extends FormRequest
{
    /**
     * Regles de validation.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        // Le jour meme se lit dans le calendrier du lieu.
        $today = CarbonImmutable::now($this->event()->timezone)->toDateString();

        return [
            'starts_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$today, 'before:2100-01-01'],
            'ends_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:starts_on', 'before:2100-01-01'],
        ];
    }

    /**
     * Refuse une date deja proposee.
     *
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isEmpty() && $this->event()->dateOptions()->where($this->period())->exists()) {
                $validator->errors()->add('starts_on', __('availability.duplicate'));
            }
        }];
    }

    /**
     * Premier et dernier jour.
     *
     * @return array{starts_on: string, ends_on: string}
     */
    public function period(): array
    {
        $start = $this->string('starts_on')->value();

        return ['starts_on' => $start, 'ends_on' => $this->filled('ends_on') ? $this->string('ends_on')->value() : $start];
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
