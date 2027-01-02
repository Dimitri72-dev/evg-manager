<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Contact\Models\Contact;
use App\Modules\Event\Models\Event;
use App\Shared\Visibility\Visibility;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Contact>
 */
class ContactFactory extends Factory
{
    protected $model = Contact::class;

    /**
     * Contact joignable par telephone.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['event_id' => Event::factory(), 'name' => 'Paul', 'phone' => '06 00 00 00 00', 'visibility' => Visibility::Participants];
    }
}
