<?php

declare(strict_types=1);

namespace App\Modules\Availability\Http\Requests;

use App\Modules\Availability\Enums\Answer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Disponibilite a une date candidate.
 */
final class AnswerRequest extends FormRequest
{
    /**
     * Regles de validation.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return ['answer' => ['required', Rule::enum(Answer::class)]];
    }

    /**
     * Reponse choisie.
     */
    public function answer(): Answer
    {
        return Answer::from($this->string('answer')->value());
    }
}
