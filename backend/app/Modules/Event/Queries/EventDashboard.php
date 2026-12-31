<?php

declare(strict_types=1);

namespace App\Modules\Event\Queries;

use App\Modules\Event\Models\Event;
use App\Modules\Finance\Queries\BudgetSummary;
use App\Modules\Finance\Queries\ContributionSummary;
use App\Modules\Participant\Queries\CountParticipants;
use App\Modules\Task\Queries\TaskList;
use Carbon\CarbonImmutable;

/**
 * Synthese de l'avancement d'un evenement. Chaque module y ajoutera ses propres indicateurs.
 */
final readonly class EventDashboard
{
    public function __construct(
        private CountParticipants $countParticipants,
        private BudgetSummary $budget,
        private ContributionSummary $contributions,
        private TaskList $tasks,
    ) {}

    /**
     * Rassemble les indicateurs.
     *
     * @return array{countdown: array{state: string, days: int|null}, participants: array<string, int>, join_requests: int, finances: array<string, int>, tasks: array<string, mixed>, checklist: list<array{key: string, done: bool}>}
     */
    public function handle(Event $event, CarbonImmutable $now): array
    {
        $participants = $this->countParticipants->handle($event);
        $budget = $this->budget->handle($event);
        $contributions = $this->contributions->handle($event);

        return [
            'countdown' => $this->countdown($event, $now),
            'participants' => $participants,
            'join_requests' => $event->joinRequests()->count(),
            'finances' => [
                'planned_cents' => $budget['planned_cents'],
                'spent_cents' => $budget['spent_cents'],
                'contributions_due_cents' => $contributions['due_cents'],
                'contributions_paid_cents' => $contributions['paid_cents'],
            ],
            'tasks' => $this->tasks->summary($event, $now),
            'checklist' => [
                ['key' => 'date', 'done' => $event->starts_at !== null],
                ['key' => 'location', 'done' => $event->location !== null],
                // L'organisateur est participant d'office : il faut au moins une autre personne.
                ['key' => 'participants', 'done' => $participants['total'] > 1],
                ['key' => 'planning', 'done' => $event->scheduleItems()->exists()],
                ['key' => 'practical_info', 'done' => $event->practical_info !== null],
            ],
        ];
    }

    /**
     * Compte les jours restants dans le calendrier du lieu : la veille au soir, il reste un jour.
     *
     * Sans date de fin, l'evenement est considere en cours jusqu'a la fin de la journee.
     *
     * @return array{state: 'undated'|'upcoming'|'ongoing'|'past', days: int|null}
     */
    public function countdown(Event $event, CarbonImmutable $now): array
    {
        if ($event->starts_at === null) {
            return ['state' => 'undated', 'days' => null];
        }

        $start = $event->starts_at->setTimezone($event->timezone);
        $end = $event->ends_at ?? $start->endOfDay();

        if ($now->lessThan($start)) {
            $today = $now->setTimezone($event->timezone)->startOfDay();

            // Arrondi : une journee de changement d'heure dure 23 ou 25 heures.
            return ['state' => 'upcoming', 'days' => (int) round($today->diffInDays($start->startOfDay()))];
        }

        return ['state' => $now->greaterThan($end) ? 'past' : 'ongoing', 'days' => null];
    }
}
