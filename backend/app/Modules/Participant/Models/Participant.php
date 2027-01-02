<?php

declare(strict_types=1);

namespace App\Modules\Participant\Models;

use App\Modules\Event\Models\Event;
use App\Modules\Participant\Enums\InvitationStatus;
use App\Modules\Participant\Enums\ParticipantStatus;
use Carbon\CarbonImmutable;
use Database\Factories\ParticipantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Personne prenant part a un evenement, avec ou sans compte.
 *
 * @property string $id
 * @property string $event_id
 * @property string|null $user_id
 * @property string $display_name
 * @property string|null $email
 * @property string|null $phone
 * @property ParticipantStatus $status
 * @property CarbonImmutable|null $responded_at
 * @property bool $is_honoree futur marie
 * @property InvitationStatus|null $invitation_status derniere invitation par email
 * @property CarbonImmutable|null $invitation_sent_at
 * @property bool $accepts_reminders choix du participant, que l'organisateur ne peut pas changer
 * @property int $rsvp_reminders_count
 * @property CarbonImmutable|null $last_reminder_at
 * @property CarbonImmutable|null $event_reminded_for date de l'evenement deja rappelee
 * @property string|null $guest_notes saisies par le participant
 * @property string|null $internal_notes reservees aux organisateurs, jamais montrees au participant
 * @property int $contribution_due_cents cotisation attendue, geree par le module Finance
 * @property-read Event $event
 */
#[Fillable(['event_id', 'user_id', 'display_name', 'email', 'phone', 'status', 'responded_at', 'is_honoree', 'guest_notes', 'internal_notes', 'invitation_status', 'invitation_sent_at', 'contribution_due_cents', 'accepts_reminders', 'rsvp_reminders_count', 'last_reminder_at', 'event_reminded_for'])]
#[UseFactory(ParticipantFactory::class)]
class Participant extends Model
{
    /** @use HasFactory<ParticipantFactory> */
    use HasFactory, HasUuids;

    /** @var array<string, mixed> */
    protected $attributes = ['is_honoree' => false, 'contribution_due_cents' => 0, 'accepts_reminders' => true, 'rsvp_reminders_count' => 0];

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
     * Liens prives.
     *
     * @return HasMany<AccessToken, $this>
     */
    public function accessTokens(): HasMany
    {
        return $this->hasMany(AccessToken::class);
    }

    /**
     * Indique si cette fiche est celle d'un membre de l'organisation.
     */
    public function isOrganizer(): bool
    {
        return $this->user_id !== null
            && $this->event->loadMissing('members')->members->contains('user_id', $this->user_id);
    }

    /**
     * Indique si un lien peut lui etre envoye par email.
     *
     * Le lien du futur marie exige un accord explicite : il n'est jamais envoye avec les autres.
     */
    public function canBeInvitedByEmail(): bool
    {
        return $this->email !== null && ! $this->is_honoree && ! $this->isOrganizer();
    }

    /**
     * Conversions de types des attributs.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ParticipantStatus::class,
            'is_honoree' => 'boolean',
            'responded_at' => 'immutable_datetime',
            'invitation_status' => InvitationStatus::class,
            'invitation_sent_at' => 'immutable_datetime',
            'accepts_reminders' => 'boolean',
            'last_reminder_at' => 'immutable_datetime',
            'event_reminded_for' => 'immutable_datetime',
        ];
    }
}
