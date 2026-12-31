<?php

declare(strict_types=1);

namespace App\Modules\Task\Queries;

use App\Modules\Event\Models\Event;
use App\Modules\Task\Enums\TaskPriority;
use App\Modules\Task\Enums\TaskStatus;
use App\Modules\Task\Enums\TaskUrgency;
use App\Modules\Task\Models\Task;
use Carbon\CarbonImmutable;

/**
 * Taches d'un evenement, les plus pressantes d'abord.
 */
final readonly class TaskList
{
    private const DASHBOARD_SIZE = 5;

    /**
     * Toutes les taches : a faire par echeance puis priorite, et enfin celles qui sont terminees.
     *
     * @return list<array{id: string, title: string, description: string|null, assignee_id: string|null, due_on: string|null, status: TaskStatus, priority: TaskPriority, urgency: TaskUrgency|null}>
     */
    public function handle(Event $event, CarbonImmutable $now): array
    {
        $today = $now->setTimezone($event->timezone);
        $order = "status = 'done', due_on ASC NULLS LAST, CASE priority WHEN 'high' THEN 0 WHEN 'normal' THEN 1 ELSE 2 END, created_at, id";

        return array_values($event->tasks()->orderByRaw($order)->get()->map(fn (Task $task): array => [
            'id' => $task->id,
            'title' => $task->title,
            'description' => $task->description,
            'assignee_id' => $task->assignee_id,
            'due_on' => $task->due_on?->toDateString(),
            'status' => $task->status,
            'priority' => $task->priority,
            'urgency' => $task->urgency($today),
        ])->all());
    }

    /**
     * Resume pour le tableau de bord : nombre de taches ouvertes et en retard, et les premieres qui pressent.
     *
     * @return array{total: int, open: int, overdue: int, urgent: list<array{id: string, title: string, due_on: string|null, urgency: TaskUrgency|null}>}
     */
    public function summary(Event $event, CarbonImmutable $now): array
    {
        $tasks = collect($this->handle($event, $now));
        $urgent = $tasks->whereNotNull('urgency');

        return [
            'total' => $tasks->count(),
            'open' => $tasks->where('status', '!==', TaskStatus::Done)->count(),
            'overdue' => $urgent->where('urgency', TaskUrgency::Overdue)->count(),
            'urgent' => array_values($urgent->take(self::DASHBOARD_SIZE)->map(fn (array $task): array => [
                'id' => $task['id'],
                'title' => $task['title'],
                'due_on' => $task['due_on'],
                'urgency' => $task['urgency'],
            ])->all()),
        ];
    }
}
