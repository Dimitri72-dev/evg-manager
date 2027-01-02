<?php

declare(strict_types=1);

namespace App\Modules\Planning\Enums;

/**
 * Format d'export du planning.
 */
enum ExportFormat: string
{
    case Ics = 'ics';
    case Pdf = 'pdf';

    /**
     * Type MIME du fichier.
     */
    public function contentType(): string
    {
        return $this === self::Ics ? 'text/calendar; charset=utf-8' : 'application/pdf';
    }
}
