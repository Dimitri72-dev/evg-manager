<?php

declare(strict_types=1);

namespace App\Modules\Planning\Actions;

use App\Modules\Event\Models\Event;
use App\Modules\Planning\Enums\ExportFormat;
use App\Modules\Planning\Exports\IcsPlanning;
use App\Modules\Planning\Exports\PdfPlanning;
use App\Modules\Planning\Queries\VisibleSchedule;
use App\Shared\Visibility\Visibility;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/**
 * Produit le fichier d'export du planning.
 */
final readonly class ExportPlanning
{
    public function __construct(
        private VisibleSchedule $schedule,
        private IcsPlanning $ics,
        private PdfPlanning $pdf,
    ) {}

    /**
     * Exporte les seules etapes que ce public peut voir.
     */
    public function handle(Event $event, Visibility $audience, ExportFormat $format): Response
    {
        $items = $this->schedule->handle($event->id, $audience->andWider());
        $content = $format === ExportFormat::Ics
            ? $this->ics->render($event, $items)
            : $this->pdf->render($event, $items, $audience);

        // Str::slug ne laisse que des lettres, des chiffres et des tirets : rien a echapper dans l'en-tete.
        $name = Str::limit(Str::slug($event->name), 60, '') ?: 'planning';
        // Le fichier du futur marie ne doit pas laisser deviner qu'il en existe un autre.
        $suffix = $audience === Visibility::Everyone ? '' : '-'.__("planning.export.suffix.$audience->value");

        return response($content, 200, [
            'Content-Type' => $format->contentType(),
            'Content-Disposition' => "attachment; filename=\"$name$suffix.$format->value\"",
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
