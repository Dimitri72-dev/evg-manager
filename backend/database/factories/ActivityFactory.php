<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Activity\Enums\BookingStatus;
use App\Modules\Activity\Models\Activity;
use App\Modules\Event\Models\Event;
use App\Shared\Visibility\Visibility;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Activity>
 */
class ActivityFactory extends Factory
{
    protected $model = Activity::class;

    /**
     * Idee d'activite, valeurs minimales.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_id' => Event::factory(),
            'name' => 'Karting',
            'booking_status' => BookingStatus::Idea,
            'visibility' => Visibility::Participants,
            'position' => 1,
        ];
    }
}
