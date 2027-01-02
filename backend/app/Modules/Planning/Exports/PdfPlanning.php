<?php

declare(strict_types=1);

namespace App\Modules\Planning\Exports;

use App\Modules\Event\Models\Event;
use App\Modules\Planning\Models\ScheduleItem;
use App\Shared\Visibility\Visibility;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Database\Eloquent\Collection;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Planning a imprimer.
 */
final class PdfPlanning
{
    /** Au-dela, la mise en page prendrait trop de temps et de memoire. */
    private const MAX_CHARACTERS = 100_000;

    /**
     * Produit le contenu du fichier.
     *
     * @param  Collection<int, ScheduleItem>  $items
     *
     * @throws ConflictHttpException textes trop longs
     */
    public function render(Event $event, Collection $items, Visibility $audience): string
    {
        $length = $items->sum(fn (ScheduleItem $item): int => mb_strlen($item->notes.$item->activity?->description));
        if ($length > self::MAX_CHARACTERS) {
            throw new ConflictHttpException(__('planning.export.too_long'));
        }

        $html = view('planning', [
            'event' => $event,
            'audience' => $audience,
            'days' => $items->groupBy(fn (ScheduleItem $item): string => $item->starts_at->setTimezone($event->timezone)->toDateString()),
        ])->render();

        $pdf = new Dompdf($this->options());
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('A4');
        $pdf->render();

        return (string) $pdf->output();
    }

    /**
     * Le gabarit echappe deja les textes ; par precaution, rien d'externe ne peut etre charge ni execute.
     */
    private function options(): Options
    {
        return new Options([
            'isRemoteEnabled' => false,
            'isPhpEnabled' => false,
            'isJavascriptEnabled' => false,
            'allowedProtocols' => [],
            'defaultFont' => 'DejaVu Sans',
            'fontCache' => storage_path('framework/cache'),
            'tempDir' => sys_get_temp_dir(),
        ]);
    }
}
