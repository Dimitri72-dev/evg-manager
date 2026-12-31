<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Event\Enums\EventRole;
use App\Modules\Event\Models\Event;
use App\Modules\User\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    protected $model = Event::class;

    /**
     * Evenement sans date, valeurs minimales.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['name' => 'EVG de '.fake()->firstName(), 'timezone' => 'Europe/Paris'];
    }

    /**
     * Ajoute un membre a l'evenement.
     */
    public function withMember(User $user, EventRole $role = EventRole::Owner): static
    {
        return $this->afterCreating(function (Event $event) use ($user, $role): void {
            $event->members()->create(['user_id' => $user->id, 'role' => $role]);
        });
    }
}
