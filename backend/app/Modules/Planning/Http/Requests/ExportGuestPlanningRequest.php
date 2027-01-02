<?php

declare(strict_types=1);

namespace App\Modules\Planning\Http\Requests;

use App\Modules\Planning\Enums\ExportFormat;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Export du programme par un participant ; son contenu depend de lui, jamais de la requete.
 */
final class ExportGuestPlanningRequest extends FormRequest
{
    /**
     * Regles de validation.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return ['format' => ['required', Rule::enum(ExportFormat::class)]];
    }

    /**
     * Format demande.
     */
    public function exportFormat(): ExportFormat
    {
        return ExportFormat::from($this->string('format')->value());
    }
}
