{{-- Planning imprimable : que du texte echappe, aucune ressource externe. --}}
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>{{ $event->name }}</title>
<style>
    @page { margin: 18mm 16mm; }
    body { font-family: "DejaVu Sans", sans-serif; font-size: 10pt; line-height: 1.35; color: #1e1b2e; }
    h1 { font-size: 20pt; margin: 0 0 2mm; color: #4c1d95; }
    h2 { font-size: 13pt; margin: 7mm 0 2mm; border-bottom: 1px solid #c4b5fd; page-break-after: avoid; }
    p { margin: 0 0 1mm; }
    table { width: 100%; border-collapse: collapse; }
    tr { page-break-inside: avoid; }
    td { vertical-align: top; padding: 2mm 0; border-bottom: 1px solid #ede9fe; word-wrap: break-word; }
    .slot { width: 34mm; font-weight: bold; padding-right: 4mm; }
    .label { font-weight: bold; font-size: 11pt; }
    .muted { color: #475569; font-size: 9pt; }
    .notice { background: #fef3c7; padding: 2mm 3mm; margin: 3mm 0; }
</style>
</head>
<body>
<h1>{{ $event->name }}</h1>
@if ($audience !== \App\Shared\Visibility\Visibility::Everyone)
<p class="notice">{{ __("planning.export.notice.$audience->value") }}</p>
@endif
<p class="muted">{{ __('planning.export.localTimes') }}</p>
@forelse ($days as $items)
<h2>{{ Str::ucfirst($items->first()->starts_at->setTimezone($event->timezone)->isoFormat('dddd D MMMM YYYY')) }}</h2>
<table>
@foreach ($items as $item)
<tr>
<td class="slot">{{ $item->slotText($event->timezone) }}</td>
<td>
<p class="label">{{ $item->label() }}</p>
@if ($item->place())<p>{{ $item->place() }}</p>@endif
@if ($travel = $item->travelText($event->timezone))<p class="muted">{{ $travel }}</p>@endif
@if ($item->activity?->description)<p>{!! nl2br(e($item->activity->description)) !!}</p>@endif
@if ($item->notes)<p>{!! nl2br(e($item->notes)) !!}</p>@endif
@if ($item->activity?->website)<p class="muted">{{ $item->activity->website }}</p>@endif
</td>
</tr>
@endforeach
</table>
@empty
<p>{{ __('planning.export.empty') }}</p>
@endforelse
</body>
</html>
