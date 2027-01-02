<?php

declare(strict_types=1);

namespace App\Modules\Planning\Http\Requests;

use App\Modules\Planning\Enums\ExportFormat;
use App\Shared\Visibility\Visibility;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Export du planning par un organisateur, qui choisit a qui le fichier est destine.
 */
final class ExportPlanningRequest extends FormRequest
{
    /**
     * Regles de validation. Le public est obligatoire : un oubli ne doit pas devoiler une surprise.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'format' => ['required', Rule::enum(ExportFormat::class)],
            'audience' => ['required', Rule::enum(Visibility::class)],
        ];
    }

    /**
     * Format demande.
     */
    public function exportFormat(): ExportFormat
    {
        return ExportFormat::from($this->string('format')->value());
    }

    /**
     * Destinataires du fichier.
     */
    public function audience(): Visibility
    {
        return Visibility::from($this->string('audience')->value());
    }
}
