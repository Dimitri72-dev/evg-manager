<?php

declare(strict_types=1);

use App\Modules\Accommodation\Models\Accommodation;
use App\Modules\Event\Enums\EventRole;
use App\Modules\Event\Models\Event;
use App\Modules\Gallery\Models\Photo;
use App\Modules\Participant\Http\Middleware\AuthenticateGuest;
use App\Modules\Participant\Models\AccessToken;
use App\Modules\Participant\Models\Participant;
use App\Modules\Poll\Models\Poll;
use App\Modules\Privacy\Queries\EventData;
use App\Modules\Transport\Models\Trip;
use App\Modules\User\Models\User;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditLog;
use App\Shared\Visibility\Visibility;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    Storage::fake('gallery');
    config(['sanctum.stateful' => ['localhost:5173']]);
    $this->user = User::factory()->create(['name' => 'Alice', 'email' => 'alice@example.com']);
    $this->event = Event::factory()->withMember($this->user)->create(['name' => 'EVG de Bob']);
    $this->zoe = Participant::factory()->for($this->event)->withToken('jeton')
        ->create(['display_name' => 'Zoe', 'email' => 'zoe@example.com', 'guest_notes' => 'Allergie', 'internal_notes' => 'Note interne']);
    $this->url = "/api/v1/events/{$this->event->id}/export";

    // Sondages, logement, trajet et depense, tous lies a Zoe.
    $this->fill = function (Visibility $visibility): void {
        foreach (['Nominatif' => false, 'Anonyme' => true] as $question => $anonymous) {
            $poll = Poll::factory()->for($this->event)->create(['question' => $question, 'is_anonymous' => $anonymous, 'visibility' => $visibility]);
            $option = $poll->options()->create(['label' => "Choix $question", 'position' => 0]);
            DB::table('poll_votes')->insert(['event_id' => $this->event->id, 'poll_id' => $poll->id, 'poll_option_id' => $option->id, 'participant_id' => $this->zoe->id]);
        }
        $accommodation = Accommodation::factory()->for($this->event)->create(['name' => 'Gite secret', 'visibility' => $visibility]);
        $room = $accommodation->rooms()->create(['name' => 'Chambre bleue', 'beds' => 2]);
        DB::table('room_assignments')->insert(['event_id' => $this->event->id, 'accommodation_id' => $accommodation->id, 'room_id' => $room->id, 'participant_id' => $this->zoe->id]);
        Trip::factory()->for($this->event)->create(['label' => 'Voiture secrete', 'driver_id' => $this->zoe->id, 'visibility' => $visibility]);
        $this->event->expenses()->create(['label' => 'Cadeau surprise', 'category' => 'other', 'amount_cents' => 5000, 'spent_on' => '2027-01-01', 'paid_by_id' => $this->zoe->id, 'split_mode' => 'all']);
    };
    // Export demande par Zoe depuis son espace.
    $this->guestExport = fn (): string => (string) $this->withHeader('Origin', 'http://localhost:5173')->withCredentials()
        ->withCookie(AuthenticateGuest::COOKIE, 'jeton')->getJson('/api/v1/guest/export')->assertOk()->assertDownload()->getContent();
});

it('reunit toutes les donnees et les photos de l\'evenement, sans secret ni vote anonyme', function (): void {
    ($this->fill)(Visibility::Participants);
    $photo = Photo::create(['event_id' => $this->event->id, 'width' => 1, 'height' => 1, 'visibility' => Visibility::Participants]);
    Storage::disk('gallery')->put("{$this->event->id}/$photo->id-full.jpg", 'contenu');
    Participant::factory()->create(['display_name' => 'Intrus']);

    $response = $this->actingAs($this->user)->get($this->url)->assertOk()->assertHeader('Content-Type', 'application/zip');
    $path = $response->baseResponse->getFile()->getPathname();
    $zip = new ZipArchive;
    $zip->open($path);
    $json = (string) $zip->getFromName('donnees.json');
    $data = json_decode($json, true);

    expect($zip->getFromName("photos/$photo->id.jpg"))->toBe('contenu')
        ->and($data['event']['name'])->toBe('EVG de Bob')
        ->and(array_column($data['participants'], 'internal_notes'))->toContain('Note interne')
        ->and($data['event_members'][0]['email'])->toBe('alice@example.com')
        ->and($data['poll_votes'])->toHaveCount(1)
        ->and($data['rooms'][0]['name'])->toBe('Chambre bleue')
        ->and($json)->not->toContain('Intrus', AccessToken::hash('jeton'), 'token_hash')
        ->and(AuditLog::where('action', AuditAction::DataExported)->count())->toBe(1);

    // Rien ne reste sur le serveur apres l'envoi.
    ob_start();
    $response->baseResponse->sendContent();
    ob_end_clean();
    expect(file_exists($path))->toBeFalse();
});

it('n\'oublie aucune table liee a un evenement', function (): void {
    $tables = DB::table('information_schema.columns')->where('table_schema', 'public')->where('column_name', 'event_id')->pluck('table_name')->all();

    expect([...EventData::TABLES, ...EventData::SPECIFIC, ...EventData::EXCLUDED])->toEqualCanonicalizing($tables);
});

it('reserve l\'archive a l\'organisateur principal', function (): void {
    $this->actingAs($helper = User::factory()->create());
    $this->event->members()->create(['user_id' => $helper->id, 'role' => EventRole::CoOrganizer, 'permissions' => ['details', 'participants']]);
    $this->getJson($this->url)->assertForbidden();
});

it('donne au participant ses donnees, sans les notes internes ni son vote anonyme', function (): void {
    ($this->fill)(Visibility::Participants);

    expect(($this->guestExport)())
        ->toContain('zoe@example.com', 'Allergie', 'Choix Nominatif', 'Chambre bleue', 'Voiture secrete', 'Cadeau surprise')
        ->not->toContain('Note interne', 'Anonyme', 'alice@example.com', AccessToken::hash('jeton'), $this->zoe->id);
});

it('tait au participant ce que l\'organisateur garde pour lui', function (): void {
    ($this->fill)(Visibility::Organizers);

    expect(($this->guestExport)())->not->toContain('Choix', 'Chambre', 'Voiture');
});

it('ne trahit aucune surprise au futur marie', function (): void {
    ($this->fill)(Visibility::Participants);
    $this->zoe->update(['is_honoree' => true]);

    expect(($this->guestExport)())->toContain('Allergie', '"amount_cents": 5000')
        ->not->toContain('Choix', 'secret', 'Chambre', 'surprise', 'reminder');
});

it('donne au titulaire d\'un compte ses donnees, et pas celles des autres', function (): void {
    Participant::factory()->for($this->event)->create(['user_id' => $this->user->id, 'display_name' => 'Alice']);
    $content = (string) $this->actingAs($this->user)->getJson('/api/v1/users/me/export')->assertOk()->assertDownload()->getContent();

    expect($content)->toContain('alice@example.com', 'EVG de Bob', '"role": "owner"', 'data.exported')
        ->not->toContain('zoe@example.com', 'password', 'remember_token');
});

it('exige une identification', function (): void {
    foreach (['/api/v1/users/me/export', '/api/v1/guest/export', $this->url] as $url) {
        $this->getJson($url)->assertUnauthorized();
    }
});

it('publie les vraies durees et le contact de l\'hebergeur', function (): void {
    config(['evg.event_retention_days' => 100, 'evg.privacy_controller' => 'Asso', 'evg.privacy_contact' => '']);
    $this->getJson('/api/v1/privacy')->assertOk()
        ->assertJsonPath('data.event_retention_days', 100)->assertJsonPath('data.controller', 'Asso')->assertJsonPath('data.contact', null);
});
