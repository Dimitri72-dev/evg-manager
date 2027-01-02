<?php

declare(strict_types=1);

namespace App\Modules\Planning\Exports;

use App\Modules\Event\Models\Event;
use App\Modules\Planning\Models\ScheduleItem;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

/**
 * Planning au format iCalendar (RFC 5545).
 *
 * Les heures sont en UTC : chaque agenda les affiche correctement, sans definition de fuseau.
 */
final class IcsPlanning
{
    private const MAX_LINE_BYTES = 75;

    /**
     * Produit le contenu du fichier.
     *
     * @param  Collection<int, ScheduleItem>  $items
     */
    public function render(Event $event, Collection $items): string
    {
        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//EVG Manager//FR',
            'CALSCALE:GREGORIAN',
            'X-WR-CALNAME:'.$this->text($event->name),
        ];
        foreach ($items as $item) {
            array_push($lines, ...$this->entry($item, $event->timezone));
        }
        $lines[] = 'END:VCALENDAR';

        return implode('', array_map($this->fold(...), $lines));
    }

    /**
     * Decrit une etape. L'identifiant est stable : un nouvel import met a jour au lieu de dupliquer.
     *
     * @return list<string>
     */
    private function entry(ScheduleItem $item, string $timezone): array
    {
        $description = implode("\n\n", array_filter([
            $item->travelText($timezone),
            $item->activity?->description,
            $item->notes,
            $item->activity?->website,
        ]));

        $pin = $item->pin();

        return array_values(array_filter([
            'BEGIN:VEVENT',
            "UID:$item->id",
            'DTSTAMP:'.$this->instant(CarbonImmutable::now()),
            'DTSTART:'.$this->instant($item->starts_at),
            $item->ends_at?->greaterThan($item->starts_at) ? 'DTEND:'.$this->instant($item->ends_at) : null,
            'SUMMARY:'.$this->text($item->label()),
            $item->place() === null ? null : 'LOCATION:'.$this->text($item->place()),
            $pin === null ? null : sprintf('GEO:%.6F;%.6F', $pin['latitude'], $pin['longitude']),
            $description === '' ? null : 'DESCRIPTION:'.$this->text($description),
            'END:VEVENT',
        ]));
    }

    /**
     * Presente un instant en UTC.
     */
    private function instant(CarbonImmutable $instant): string
    {
        return $instant->utc()->format('Ymd\THis\Z');
    }

    /**
     * Echappe un texte saisi : sans cela, un retour a la ligne permettrait d'ajouter de fausses proprietes.
     */
    private function text(string $value): string
    {
        $value = str_replace(["\r\n", "\r"], "\n", $value);
        $value = (string) preg_replace('/[\x00-\x09\x0B-\x1F\x7F]/', ' ', $value);

        return strtr($value, ['\\' => '\\\\', ';' => '\;', ',' => '\,', "\n" => '\n']);
    }

    /**
     * Coupe une ligne trop longue, sans jamais couper un caractere.
     */
    private function fold(string $line): string
    {
        $folded = '';
        $prefix = '';
        do {
            $part = mb_strcut($line, 0, self::MAX_LINE_BYTES - strlen($prefix), 'UTF-8');
            $line = substr($line, strlen($part));
            $folded .= $prefix.$part."\r\n";
            $prefix = ' ';
        } while ($line !== '');

        return $folded;
    }
}
