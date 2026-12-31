<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Event\Models\Event;
use App\Modules\Participant\Enums\ParticipantStatus;
use App\Modules\Participant\Models\AccessToken;
use App\Modules\Participant\Models\Participant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Participant>
 */
class ParticipantFactory extends Factory
{
    protected $model = Participant::class;

    /**
     * Participant invite, sans compte.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_id' => Event::factory(),
            'display_name' => fake()->firstName(),
            'status' => ParticipantStatus::Invited,
        ];
    }

    /**
     * Ajoute un lien prive de jeton connu.
     */
    public function withToken(string $token): static
    {
        return $this->afterCreating(function (Participant $participant) use ($token): void {
            $participant->accessTokens()->create([
                'event_id' => $participant->event_id,
                'token_hash' => AccessToken::hash($token),
                'expires_at' => now()->addMonth(),
            ]);
        });
    }
}
