<?php

declare(strict_types=1);

use App\Modules\Activity\Enums\BookingStatus;
use App\Modules\Activity\Models\Activity;
use App\Modules\Event\Models\Event;
use App\Modules\Participant\Http\Middleware\AuthenticateGuest;
use App\Modules\Participant\Models\Participant;
use App\Modules\Planning\Exports\PdfPlanning;
use App\Modules\Planning\Models\ScheduleItem;
use App\Modules\User\Models\User;
use App\Shared\Visibility\Visibility;

/**
 * Annule la coupure des lignes longues.
 */
function unfoldIcs(string $ics): string
{
    return str_replace("\r\n ", '', $ics);
}

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    $this->event = Event::factory()->withMember($this->user)->create(['name' => 'EVG de Bob']);
    $this->url = "/api/v1/events/{$this->event->id}/planning/export";
    $this->step = fn (array $fields = []): ScheduleItem => ScheduleItem::factory()->for($this->event)->create($fields);
});

it('produit un agenda valide, en UTC', function (): void {
    $item = ($this->step)(['title' => 'Karting', 'ends_at' => '2027-06-12 09:00', 'address' => 'Piste, Annecy', 'travel_minutes' => 30, 'notes' => "Casque ; gants\nEau"]);

    $response = $this->get("$this->url?format=ics&audience=participants")->assertOk()
        ->assertHeader('Content-Type', 'text/calendar; charset=utf-8')
        ->assertHeader('Content-Disposition', 'attachment; filename="evg-de-bob-participants.ics"');
    $ics = unfoldIcs($response->getContent());

    expect($ics)->toStartWith("BEGIN:VCALENDAR\r\nVERSION:2.0\r\n")->toEndWith("END:VCALENDAR\r\n")
        ->toContain("UID:$item->id\r\n", "DTSTART:20270612T070000Z\r\n", "DTEND:20270612T090000Z\r\n", 'LOCATION:Piste\, Annecy')
        ->toContain('DESCRIPTION:30 min de trajet\, départ à 08:30\n\nCasque \; gants\nEau');
});

it('empeche un texte saisi d\'ajouter des proprietes, et coupe les lignes sans couper un caractere', function (): void {
    ($this->step)(['title' => str_repeat('é', 100), 'notes' => "Fin\r\nEND:VEVENT\rATTACH:http://mal.example\\"]);
    $ics = $this->get("$this->url?format=ics&audience=participants")->getContent();

    foreach (explode("\r\n", $ics) as $line) {
        expect(strlen($line))->toBeLessThanOrEqual(75)->and(mb_check_encoding($line, 'UTF-8'))->toBeTrue()
            ->and($line)->not->toStartWith('ATTACH');
    }
    expect(substr_count($ics, "\r\nEND:VEVENT\r\n"))->toBe(1)
        ->and(unfoldIcs($ics))->toContain('SUMMARY:'.str_repeat('é', 100), 'Fin\nEND:VEVENT\nATTACH:http://mal.example\\\\');
});

it('n\'exporte que ce que le public choisi peut voir', function (string $audience, array $expected): void {
    ($this->step)(['title' => 'Pour tous', 'visibility' => Visibility::Everyone]);
    ($this->step)(['title' => 'Surprise', 'visibility' => Visibility::Participants]);
    ($this->step)(['title' => 'Interne', 'visibility' => Visibility::Organizers]);
    $hidden = Activity::factory()->for($this->event)->create(['visibility' => Visibility::Organizers]);
    ($this->step)(['title' => 'Activite interne', 'visibility' => Visibility::Everyone, 'activity_id' => $hidden->id]);
    $cancelled = Activity::factory()->for($this->event)->create(['booking_status' => BookingStatus::Cancelled]);
    ($this->step)(['title' => 'Annulee', 'visibility' => Visibility::Everyone, 'activity_id' => $cancelled->id]);

    preg_match_all('/SUMMARY:(.+)\r/', $this->get("$this->url?format=ics&audience=$audience")->getContent(), $found);
    expect($found[1])->toEqualCanonicalizing($expected);
})->with([
    ['everyone', ['Pour tous']],
    ['participants', ['Pour tous', 'Surprise']],
    ['organizers', ['Pour tous', 'Surprise', 'Interne', 'Activite interne']],
]);

it('exige un format et un public connus', function (string $query, string $field): void {
    $this->getJson("$this->url?$query")->assertJsonValidationErrors($field);
})->with([['format=ics', 'audience'], ['audience=everyone', 'format'], ['format=exe&audience=everyone', 'format'], ['format=ics&audience=x', 'audience']]);

it('produit un PDF, meme pour un planning vide', function (): void {
    $empty = $this->get("$this->url?format=pdf&audience=everyone")->assertOk()->assertHeader('Content-Type', 'application/pdf')
        ->assertHeader('Content-Disposition', 'attachment; filename="evg-de-bob.pdf"');
    expect($empty->getContent())->toStartWith('%PDF-');

    ($this->step)(['title' => 'Karting']);
    expect($this->get("$this->url?format=pdf&audience=participants")->getContent())->toStartWith('%PDF-');
});

it('refuse un PDF demesure, sans bloquer l\'agenda', function (): void {
    ScheduleItem::factory()->for($this->event)->count(51)->create(['notes' => str_repeat('x', 2000)]);
    $this->getJson("$this->url?format=pdf&audience=participants")->assertConflict();
    $this->get("$this->url?format=ics&audience=participants")->assertOk();
});

it('echappe les textes du PDF et ne previent jamais le futur marie d\'une autre version', function (): void {
    $item = ($this->step)(['title' => '<img src="file:///etc/passwd">', 'notes' => '<script>1</script>', 'ends_at' => '2027-06-13 00:30']);
    $view = fn (Visibility $audience): string => view('planning', ['event' => $this->event, 'audience' => $audience, 'days' => collect([collect([$item])])])->render();

    expect($view(Visibility::Everyone))->not->toContain('<img', '<script', 'class="notice"', 'marié')
        ->toContain('&lt;img', 'Samedi 12 juin 2027', '09:00 – dim. 02:30')
        ->and($view(Visibility::Participants))->toContain('ne pas montrer au futur marié');
    expect(app(PdfPlanning::class)->render($this->event, $this->event->scheduleItems, Visibility::Everyone))->toStartWith('%PDF-');
});

it('donne au participant son programme, et au futur marie le sien', function (): void {
    config(['sanctum.stateful' => ['localhost:5173']]);
    $this->withHeader('Origin', 'http://localhost:5173')->withCredentials()->withCookie(AuthenticateGuest::COOKIE, 'jeton');
    $guest = Participant::factory()->for($this->event)->withToken('jeton')->create();
    ($this->step)(['title' => 'Surprise']);
    ($this->step)(['title' => 'Interne', 'visibility' => Visibility::Organizers]);

    // Le public demande est ignore : seul le participant compte.
    $url = '/api/v1/guest/planning/export?format=ics&audience=organizers';
    expect($this->get($url)->assertOk()->getContent())->toContain('Surprise')->not->toContain('Interne');

    $guest->update(['is_honoree' => true]);
    $response = $this->get($url)->assertOk()->assertHeader('Content-Disposition', 'attachment; filename="evg-de-bob.ics"');
    expect($response->getContent())->not->toContain('Surprise', 'Interne');

    $this->withCookie(AuthenticateGuest::COOKIE, 'inconnu')->getJson($url)->assertUnauthorized();
});
