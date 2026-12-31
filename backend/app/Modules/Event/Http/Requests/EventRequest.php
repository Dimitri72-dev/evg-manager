<?php

declare(strict_types=1);

namespace App\Modules\Event\Http\Requests;

use App\Modules\Event\Models\Event;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Validation\Validator;

/**
 * Creation (POST) ou modification partielle (PATCH) d'un evenement.
 *
 * Les dates sont recues en heure locale de l'evenement, telles que l'organisateur les saisit.
 */
final class EventRequest extends FormRequest
{
    private const LOCAL_FORMAT = 'Y-m-d\TH:i';

    /**
     * Regles de validation.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $date = ['nullable', 'date_format:'.self::LOCAL_FORMAT, 'after_or_equal:2000-01-01', 'before:2100-01-01'];

        return [
            'name' => [$this->isMethod('POST') ? 'required' : 'filled', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:5000'],
            'location' => ['nullable', 'string', 'max:200'],
            'practical_info' => ['nullable', 'string', 'max:5000'],
            'timezone' => ['filled', 'string', 'max:64', 'timezone:all_with_bc'],
            // Les deux dates et le fuseau forment un tout : les envoyer ensemble evite tout decalage.
            'starts_at' => ['present_with:ends_at,timezone', 'required_with:ends_at', ...$date],
            'ends_at' => ['present_with:starts_at', ...$date],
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
            $start = $this->instant('starts_at');
            $end = $this->instant('ends_at');

            if ($start !== null && $end !== null && $end->lessThan($start)) {
                $validator->errors()->add('ends_at', __('event.ends_before_start'));
            }
        }];
    }

    /**
     * Donnees validees, dates converties en UTC.
     *
     * @return array<string, mixed>
     */
    public function eventData(): array
    {
        /** @var array<string, mixed> $data */
        $data = $this->validated();

        foreach (['starts_at', 'ends_at'] as $field) {
            if (Arr::has($data, $field)) {
                $data[$field] = $this->instant($field);
            }
        }

        return $data;
    }

    /**
     * Convertit une heure locale en instant UTC.
     */
    private function instant(string $field): ?CarbonImmutable
    {
        $value = $this->input($field);
        $event = $this->route('event');
        $timezone = $this->input('timezone') ?? ($event instanceof Event ? $event->timezone : 'Europe/Paris');

        return is_string($value) && $value !== '' && is_string($timezone)
            ? CarbonImmutable::createFromFormat('!'.self::LOCAL_FORMAT, $value, $timezone)?->utc()
            : null;
    }
}
