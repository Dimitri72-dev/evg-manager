<?php

declare(strict_types=1);

namespace App\Modules\Finance\Http\Requests;

use App\Modules\Event\Models\Event;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Designation du tresorier, qui ne peut pas etre le futur marie.
 */
final class TreasurerRequest extends FormRequest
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

        return ['participant_id' => ['required', 'string', Rule::in($event->participants()->where('is_honoree', false)->pluck('id'))]];
    }
}
