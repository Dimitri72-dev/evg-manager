<?php

declare(strict_types=1);

namespace App\Modules\Task\Http\Requests;

use App\Modules\Event\Models\Event;
use App\Modules\Task\Enums\TaskPriority;
use App\Modules\Task\Enums\TaskStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Creation (POST) ou remplacement (PUT) d'une tache.
 */
final class TaskRequest extends FormRequest
{
    /**
     * Regles de validation.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        /** @var Event $event */
        $event = $this->route('event');
        $presence = $this->isMethod('POST') ? 'filled' : 'required';

        return [
            'title' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            // Le responsable doit organiser le meme evenement.
            'assignee_id' => ['nullable', 'uuid', Rule::exists('event_members', 'id')->where('event_id', $event->id)],
            'due_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before:2100-01-01'],
            'status' => [$presence, Rule::enum(TaskStatus::class)],
            'priority' => [$presence, Rule::enum(TaskPriority::class)],
        ];
    }

    /**
     * Tache complete : un champ absent est vide.
     *
     * @return array<string, mixed>
     */
    public function taskData(): array
    {
        /** @var array<string, mixed> $data */
        $data = $this->validated();

        return [
            'description' => null,
            'assignee_id' => null,
            'due_on' => null,
            'status' => TaskStatus::Todo,
            'priority' => TaskPriority::Normal,
            ...$data,
        ];
    }
}
