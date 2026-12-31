<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Accommodation\Models\Accommodation;
use App\Modules\Event\Models\Event;
use App\Shared\Visibility\Visibility;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Accommodation>
 */
class AccommodationFactory extends Factory
{
    protected $model = Accommodation::class;

    /**
     * Logement sans chambre, valeurs minimales.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['event_id' => Event::factory(), 'name' => 'Gite du lac', 'visibility' => Visibility::Participants];
    }
}
