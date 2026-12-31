<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Event\Models\Event;
use App\Modules\Poll\Models\Poll;
use App\Shared\Visibility\Visibility;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Poll>
 */
class PollFactory extends Factory
{
    protected $model = Poll::class;

    /**
     * Sondage nominatif a choix unique, avec deux choix.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_id' => Event::factory(),
            'question' => 'Quel restaurant ?',
            'is_multiple' => false,
            'is_anonymous' => false,
            'visibility' => Visibility::Participants,
        ];
    }

    /**
     * Ajoute les choix.
     */
    public function configure(): static
    {
        return $this->afterCreating(function (Poll $poll): void {
            $poll->options()->createMany([['label' => 'Pizza', 'position' => 0], ['label' => 'Sushi', 'position' => 1]]);
        });
    }
}
