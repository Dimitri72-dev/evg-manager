<?php

declare(strict_types=1);

namespace App\Modules\Contact\Models;

use App\Modules\Event\Models\Event;
use App\Shared\Visibility\Visibility;
use Database\Factories\ContactFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Personne a joindre pendant l'evenement : temoin, proprietaire du gite, secours...
 *
 * @property string $id
 * @property string $event_id
 * @property string $name
 * @property string|null $role
 * @property string|null $phone
 * @property string|null $email
 * @property Visibility $visibility
 */
#[Fillable(['name', 'role', 'phone', 'email', 'visibility'])]
#[UseFactory(ContactFactory::class)]
class Contact extends Model
{
    /** @use HasFactory<ContactFactory> */
    use HasFactory, HasUuids;

    /**
     * Evenement concerne.
     *
     * @return BelongsTo<Event, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * Conversions de types des attributs.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['visibility' => Visibility::class];
    }
}
