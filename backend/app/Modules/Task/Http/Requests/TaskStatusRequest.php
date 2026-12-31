<?php

declare(strict_types=1);

namespace App\Modules\Task\Http\Requests;

use App\Modules\Task\Enums\TaskStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Changement d'avancement seul, pour cocher une tache sans ecraser la modification d'un autre organisateur.
 */
final class TaskStatusRequest extends FormRequest
{
    /**
     * Regles de validation.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return ['status' => ['required', Rule::enum(TaskStatus::class)]];
    }
}
