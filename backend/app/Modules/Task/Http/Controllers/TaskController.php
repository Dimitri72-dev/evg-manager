<?php

declare(strict_types=1);

namespace App\Modules\Task\Http\Controllers;

use App\Modules\Event\Models\Event;
use App\Modules\Event\Models\EventMember;
use App\Modules\Task\Http\Requests\TaskRequest;
use App\Modules\Task\Http\Requests\TaskStatusRequest;
use App\Modules\Task\Models\Task;
use App\Modules\Task\Queries\TaskList;
use App\Modules\User\Models\User;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditLogger;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Taches de preparation, partagees entre tous les organisateurs.
 */
final class TaskController
{
    private const MAX_PER_EVENT = 300;

    /**
     * Liste les taches et les responsables possibles, par leur nom seulement.
     */
    public function index(Event $event, #[CurrentUser] User $user, TaskList $tasks): JsonResponse
    {
        $members = $event->members()->with('user')->get()->sortBy('user.name')->values();

        return response()->json(['data' => [
            'tasks' => $tasks->handle($event, CarbonImmutable::now()),
            'members' => $members->map(fn (EventMember $member): array => [
                'id' => $member->id,
                'name' => $member->user->name,
                'is_me' => $member->user_id === $user->id,
            ]),
        ]]);
    }

    /**
     * Ajoute une tache.
     */
    public function store(TaskRequest $request, Event $event): JsonResponse
    {
        if ($event->tasks()->count() >= self::MAX_PER_EVENT) {
            throw new ConflictHttpException(__('task.too_many'));
        }

        return response()->json(['data' => ['id' => $event->tasks()->create($request->taskData())->id]], 201);
    }

    /**
     * Remplace une tache.
     */
    public function update(TaskRequest $request, Event $event, Task $task): Response
    {
        $task->update($request->taskData());

        return response()->noContent();
    }

    /**
     * Change seulement l'avancement.
     */
    public function setStatus(TaskStatusRequest $request, Event $event, Task $task): Response
    {
        $task->update($request->validated());

        return response()->noContent();
    }

    /**
     * Supprime une tache.
     */
    public function destroy(Event $event, Task $task, #[CurrentUser] User $user, AuditLogger $audit): Response
    {
        $task->delete();
        $audit->record(AuditAction::TaskDeleted, $user, $task, eventId: $event->id);

        return response()->noContent();
    }
}
