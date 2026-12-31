<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Event\Models\Event;
use App\Modules\Transport\Models\Trip;
use App\Shared\Visibility\Visibility;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Trip>
 */
class TripFactory extends Factory
{
    protected $model = Trip::class;

    /**
     * Trajet a deux places, sans conducteur.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['event_id' => Event::factory(), 'label' => 'Voiture bleue', 'seats' => 2, 'visibility' => Visibility::Participants];
    }
}
