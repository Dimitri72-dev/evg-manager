<?php

declare(strict_types=1);

namespace App\Modules\Map\Queries;

use App\Modules\Accommodation\Models\Accommodation;
use App\Modules\Accommodation\Queries\GuestAccommodations;
use App\Modules\Activity\Enums\BookingStatus;
use App\Modules\Activity\Models\Activity;
use App\Modules\Event\Models\Event;
use App\Modules\Participant\Models\Participant;
use App\Modules\Planning\Models\ScheduleItem;
use App\Modules\Planning\Queries\GuestSchedule;
use App\Modules\Transport\Models\Trip;
use App\Modules\Transport\Queries\GuestTrips;

/**
 * Lieux reperes sur la carte d'un evenement.
 *
 * @phpstan-type Point array{id: string, kind: string, label: string, place: string|null, latitude: float|null, longitude: float|null}
 */
final readonly class MapPoints
{
    public function __construct(
        private GuestSchedule $schedule,
        private GuestAccommodations $accommodations,
        private GuestTrips $trips,
    ) {}

    /**
     * Tous les lieux, pour les organisateurs, avec le public de chacun.
     *
     * @return list<array<string, mixed>>
     */
    public function forOrganizers(Event $event): array
    {
        $activities = Activity::where('event_id', $event->id)->whereNotNull('latitude')
            ->where('booking_status', '!=', BookingStatus::Cancelled)->orderBy('position')->get()
            ->map(fn (Activity $activity): array => [
                ...$this->point('activity', $activity, $activity->name, $activity->address),
                'visibility' => $activity->visibility,
            ]);
        // Une etape sans repere propre est deja representee par son activite.
        $steps = $event->scheduleItems()->with('activity')->whereNotNull('latitude')->orderBy('starts_at')->get()
            ->reject(fn (ScheduleItem $item): bool => $item->activity?->booking_status === BookingStatus::Cancelled)
            ->map(fn (ScheduleItem $item): array => [
                ...$this->point('step', $item, $item->label(), $item->place()),
                'visibility' => $item->visibility->restrictedBy($item->activity?->visibility),
            ]);
        $accommodations = Accommodation::where('event_id', $event->id)->whereNotNull('latitude')->orderBy('check_in_at')->get()
            ->map(fn (Accommodation $accommodation): array => [
                ...$this->accommodation($accommodation),
                'visibility' => $accommodation->visibility,
            ]);
        $trips = Trip::where('event_id', $event->id)->whereNotNull('latitude')->orderBy('departs_at')->get()
            ->map(fn (Trip $trip): array => [...$this->trip($trip), 'visibility' => $trip->visibility]);

        return [...$activities->values(), ...$steps->values(), ...$accommodations->values(), ...$trips->values()];
    }

    /**
     * Lieux des seuls elements que le participant voit deja dans son espace.
     *
     * @return list<Point>
     */
    public function forGuest(Participant $participant): array
    {
        $steps = $this->schedule->handle($participant)
            ->filter(fn (ScheduleItem $item): bool => $item->pin() !== null)
            ->map(fn (ScheduleItem $item): array => [
                ...$this->point('step', $item, $item->label(), $item->place()),
                ...$item->pin() ?? [],
            ])
            // Une activite prevue deux fois au meme endroit n'a qu'un repere.
            ->unique(fn (array $point): string => "{$point['label']} {$point['latitude']} {$point['longitude']}");
        $accommodations = $this->accommodations->query($participant)->whereNotNull('latitude')->orderBy('check_in_at')->get()->map($this->accommodation(...));
        $trips = $this->trips->query($participant)->whereNotNull('latitude')->orderBy('departs_at')->get()->map($this->trip(...));

        return [...$steps->values(), ...$accommodations->values(), ...$trips->values()];
    }

    /**
     * Repere d'un logement.
     *
     * @return Point
     */
    private function accommodation(Accommodation $accommodation): array
    {
        return $this->point('accommodation', $accommodation, $accommodation->name, $accommodation->address);
    }

    /**
     * Repere du rendez-vous d'un trajet.
     *
     * @return Point
     */
    private function trip(Trip $trip): array
    {
        return $this->point('trip', $trip, $trip->label, $trip->meeting_point ?? $trip->departure_address);
    }

    /**
     * Liste blanche des champs exposes.
     *
     * @return Point
     */
    private function point(string $kind, Activity|ScheduleItem|Accommodation|Trip $source, string $label, ?string $place): array
    {
        return [
            'id' => $source->id,
            'kind' => $kind,
            'label' => $label,
            'place' => $place,
            'latitude' => $source->latitude,
            'longitude' => $source->longitude,
        ];
    }
}
