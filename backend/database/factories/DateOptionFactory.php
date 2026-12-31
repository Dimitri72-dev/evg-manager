<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Availability\Models\DateOption;
use App\Modules\Event\Models\Event;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DateOption>
 */
class DateOptionFactory extends Factory
{
    protected $model = DateOption::class;

    /**
     * Un week-end.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['event_id' => Event::factory(), 'starts_on' => '2027-06-12', 'ends_on' => '2027-06-13'];
    }
}
