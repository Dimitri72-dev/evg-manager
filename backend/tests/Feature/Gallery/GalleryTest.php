<?php

declare(strict_types=1);

use App\Modules\Event\Enums\EventRole;
use App\Modules\Event\Models\Event;
use App\Modules\Gallery\Actions\CleanGallery;
use App\Modules\Gallery\Actions\ConvertPhoto;
use App\Modules\Gallery\Models\Photo;
use App\Modules\Participant\Enums\ParticipantStatus;
use App\Modules\Participant\Http\Middleware\AuthenticateGuest;
use App\Modules\Participant\Models\Participant;
use App\Modules\User\Models\User;
use App\Shared\Visibility\Visibility;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Photo JPEG rouge a gauche et bleue a droite, avec une orientation et une position dans ses metadonnees.
 */
function phonePhoto(int $orientation = 1, int $width = 60, int $height = 40): string
{
    $image = imagecreatetruecolor($width, $height);
    imagefilledrectangle($image, 0, 0, intdiv($width, 2), $height, (int) imagecolorallocate($image, 255, 0, 0));
    imagefilledrectangle($image, intdiv($width, 2), 0, $width, $height, (int) imagecolorallocate($image, 0, 0, 255));
    ob_start();
    imagejpeg($image, null, 95);
    $jpeg = (string) ob_get_clean();
    $exif = "Exif\0\0II*\0".pack('VvvvVvvV', 8, 1, 0x0112, 3, 1, $orientation, 0, 0).'GPS-SECRET';

    return substr($jpeg, 0, 2)."\xFF\xE1".pack('n', strlen($exif) + 2).$exif.substr($jpeg, 2);
}

/**
 * Couleur dominante d'un point : rouge ou bleu.
 */
function colorAt(string $jpeg, float $x, float $y): string
{
    $image = imagecreatefromstring($jpeg);
    $color = imagecolorat($image, (int) (imagesx($image) * $x), (int) (imagesy($image) * $y));

    return ($color >> 16 & 255) > ($color & 255) ? 'rouge' : 'bleu';
}

/**
 * Fichier a envoyer.
 */
function upload(?string $content = null): UploadedFile
{
    // Pas UploadedFile::fake() : il deduit le type du nom, sans lire le contenu.
    $path = (string) tempnam(sys_get_temp_dir(), 'evg');
    file_put_contents($path, $content ?? phonePhoto());

    return new UploadedFile($path, 'photo.jpg', test: true);
}

beforeEach(function (): void {
    Storage::fake('gallery');
    config(['sanctum.stateful' => ['localhost:5173']]);
    $this->user = User::factory()->create();
    $this->event = Event::factory()->withMember($this->user)->create(['starts_at' => now()->subDay()]);
    $this->url = "/api/v1/events/{$this->event->id}/gallery";
    $this->headers = ['Accept' => 'application/json', 'Origin' => 'http://localhost:5173'];
    // Cree un participant confirme, puis agit en son nom.
    $this->guest = function (array $fields = []): Participant {
        $token = Str::random(20);
        $participant = Participant::factory()->for($this->event)->withToken($token)->create(['status' => ParticipantStatus::Confirmed, ...$fields]);
        $this->as = fn () => $this->withHeaders($this->headers)->withCredentials()->withCookie(AuthenticateGuest::COOKIE, $token);
        ($this->as)();

        return $participant;
    };
});

it('ne conserve aucune metadonnee et redresse la photo', function (): void {
    $this->actingAs($this->user)->post($this->url, ['photo' => upload(phonePhoto(6))], $this->headers)->assertCreated();
    $photo = Photo::sole();

    expect($photo)->width->toBe(40)->height->toBe(60)->visibility->toBe(Visibility::Participants);
    foreach (['full', 'thumb'] as $size) {
        $file = $this->get("$this->url/$photo->id/$size")->assertOk()->assertHeader('Content-Type', 'image/jpeg')->streamedContent();
        expect($file)->not->toContain('GPS-SECRET', 'Exif')
            ->and(colorAt($file, 0.5, 0.1))->toBe('rouge')->and(colorAt($file, 0.5, 0.9))->toBe('bleu');
    }
});

it('respecte les huit orientations', function (int $orientation, float $x, float $y): void {
    $photo = upload(phonePhoto($orientation));
    $file = app(ConvertPhoto::class)->handle($photo->getPathname())['files']['full'];

    expect(colorAt($file, $x, $y))->toBe('rouge')->and(colorAt($file, 1 - $x, 1 - $y))->toBe('bleu');
})->with([[1, .1, .5], [2, .9, .5], [3, .9, .5], [4, .1, .5], [5, .5, .1], [6, .5, .1], [7, .5, .9], [8, .5, .9]]);

it('reduit les grandes photos', function (): void {
    $photo = upload(phonePhoto(1, 4000, 3000));
    $result = app(ConvertPhoto::class)->handle($photo->getPathname());
    [$width] = getimagesizefromstring($result['files']['thumb']);

    expect($result)->width->toBe(2048)->height->toBe(1536)->and($width)->toBe(480);
});

it('refuse un fichier qui n\'est pas une photo utilisable', function (string $content, string $message): void {
    $this->actingAs($this->user)->post($this->url, ['photo' => upload($content)], $this->headers)
        ->assertJsonValidationErrors(['photo' => __("gallery.$message")]);
    expect(Photo::count())->toBe(0)->and(Storage::disk('gallery')->allFiles())->toBe([]);
})->with([
    'HEIC' => ["\0\0\0\x18ftypheic\0\0\0\0mif1heic".str_repeat("\0", 200), 'wrong_type'],
    'HTML' => ['<html><script>alert(1)</script></html>', 'wrong_type'],
    'SVG' => ['<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"/>', 'wrong_type'],
    'PHP' => ['<?php echo 1;', 'wrong_type'],
    'JPEG abime' => ["\xFF\xD8\xFF\xE0\0\x10JFIF\0\x01\x01\0\0\x01\0\x01\0\0".str_repeat('x', 50), 'unreadable'],
    // En-tete PNG annoncant 50 000 x 50 000 pixels, en quelques octets.
    'image demesuree' => ["\x89PNG\r\n\x1a\n".pack('N', 13).($header = 'IHDR'.pack('NNC5', 50000, 50000, 8, 2, 0, 0, 0)).pack('N', crc32($header)), 'too_many_pixels'],
]);

it('applique les quotas par personne et par evenement', function (string $quota): void {
    config([$quota => 1]);
    $this->actingAs($this->user)->post($this->url, ['photo' => upload()], $this->headers)->assertCreated();
    Photo::query()->update(['participant_id' => Participant::factory()->for($this->event)->create(['user_id' => $this->user->id])->id]);
    $this->post($this->url, ['photo' => upload()], $this->headers)->assertConflict();
    expect(Photo::count())->toBe(1);
})->with(['evg.gallery_max_photos', 'evg.gallery_max_photos_per_person']);

it('cache au futur marie ce qui ne lui est pas destine', function (): void {
    ($this->guest)();
    $zoe = $this->as;
    $hidden = $this->post('/api/v1/guest/gallery', ['photo' => upload()], $this->headers)->assertCreated()->json('data.id');
    $shown = $this->post('/api/v1/guest/gallery', ['photo' => upload(), 'show_honoree' => '1'], $this->headers)->assertCreated()->json('data.id');

    ($this->guest)(['is_honoree' => true, 'status' => ParticipantStatus::Invited]);
    $this->getJson('/api/v1/guest/gallery')->assertExactJson([
        'data' => [['id' => $shown, 'width' => 60, 'height' => 40, 'can_edit' => false]], 'meta' => ['can_upload' => true],
    ]);
    $this->get("/api/v1/guest/gallery/$shown/full")->assertOk();
    $this->get("/api/v1/guest/gallery/$hidden/full", $this->headers)->assertNotFound();
    $this->get("/api/v1/guest/gallery/$hidden/thumb", $this->headers)->assertNotFound();
    $mine = $this->post('/api/v1/guest/gallery', ['photo' => upload(), 'show_honoree' => '0'], $this->headers)->assertCreated()->json('data.id');

    $zoe();
    expect($this->getJson('/api/v1/guest/gallery')->json('data.*.id'))->toBe([$mine, $shown, $hidden]);
    $this->deleteJson("/api/v1/guest/gallery/$mine")->assertNotFound();
    $this->deleteJson("/api/v1/guest/gallery/$hidden")->assertNoContent();
    expect(Storage::disk('gallery')->allFiles())->toHaveCount(4);
});

it('reserve la galerie a ceux qui viennent, et l\'envoi a l\'evenement commence', function (): void {
    ($this->guest)(['status' => ParticipantStatus::Declined]);
    $photo = Photo::create(['event_id' => $this->event->id, 'width' => 1, 'height' => 1, 'visibility' => Visibility::Everyone]);
    $this->getJson('/api/v1/guest/gallery')->assertExactJson(['data' => [], 'meta' => ['can_upload' => false]]);
    $this->getJson("/api/v1/guest/gallery/$photo->id/full")->assertNotFound();
    $this->post('/api/v1/guest/gallery', ['photo' => upload()], $this->headers)->assertForbidden();

    $this->event->update(['starts_at' => now()->addDay()]);
    ($this->guest)();
    $this->post('/api/v1/guest/gallery', ['photo' => upload()], $this->headers)->assertForbidden();
});

it('isole les evenements', function (): void {
    $other = Photo::create(['event_id' => Event::factory()->create()->id, 'width' => 1, 'height' => 1, 'visibility' => Visibility::Everyone]);
    ($this->guest)();
    $this->getJson("/api/v1/guest/gallery/$other->id/full")->assertNotFound();
    $this->deleteJson("/api/v1/guest/gallery/$other->id")->assertNotFound();
    $this->actingAs($this->user)->getJson("$this->url/$other->id/full")->assertNotFound();
    $this->deleteJson("$this->url/$other->id")->assertNotFound();
});

it('laisse un co-organisateur sans permission gerer ses seules photos', function (): void {
    $helper = User::factory()->create();
    $this->event->members()->create(['user_id' => $helper->id, 'role' => EventRole::CoOrganizer]);
    $author = Participant::factory()->for($this->event)->create(['user_id' => $helper->id]);
    $theirs = Photo::create(['event_id' => $this->event->id, 'width' => 1, 'height' => 1, 'visibility' => Visibility::Participants]);
    $this->actingAs($helper)->post($this->url, ['photo' => upload()], $this->headers)->assertCreated();
    $mine = Photo::firstWhere('participant_id', $author->id);

    expect($this->getJson($this->url)->json('data.*.can_edit'))->toBe([true, false]);
    $this->putJson("$this->url/$mine->id", ['show_honoree' => true])->assertNoContent();
    $this->putJson("$this->url/$theirs->id", ['show_honoree' => true])->assertForbidden();
    $this->deleteJson("$this->url/$theirs->id")->assertForbidden();
    $this->putJson("$this->url/visibility", ['show_honoree' => true])->assertForbidden();

    $this->actingAs($this->user)->putJson("$this->url/visibility", ['show_honoree' => true])->assertNoContent();
    expect($theirs->fresh()?->visibility)->toBe(Visibility::Everyone);
});

it('supprime les fichiers avec l\'evenement, mais garde les photos d\'une fiche supprimee', function (): void {
    $zoe = ($this->guest)();
    $this->post('/api/v1/guest/gallery', ['photo' => upload()], $this->headers)->assertCreated();
    $zoe->delete();
    expect(Photo::sole()->participant_id)->toBeNull()->and(Storage::disk('gallery')->allFiles())->toHaveCount(2);

    $this->actingAs($this->user)->deleteJson("/api/v1/events/{$this->event->id}", ['name' => $this->event->name])->assertNoContent();
    expect(Storage::disk('gallery')->allFiles())->toBe([])->and(Photo::count())->toBe(0);
});

it('nettoie les fichiers orphelins sans toucher aux autres', function (): void {
    $this->actingAs($this->user)->post($this->url, ['photo' => upload()], $this->headers)->assertCreated();
    $disk = Storage::disk('gallery');
    $kept = [...$disk->allFiles(), "{$this->event->id}/".Str::uuid().'-full.jpg', 'temoin.txt'];
    $disk->put($kept[2], 'envoi en cours');
    $disk->put('temoin.txt', 'x');
    $disk->put("{$this->event->id}/".($old = Str::uuid()).'-full.jpg', 'x');
    touch($disk->path("{$this->event->id}/$old-full.jpg"), now()->subHours(2)->getTimestamp());
    $disk->put(Str::uuid().'/'.Str::uuid().'-full.jpg', 'x');

    app(CleanGallery::class)->handle();

    expect($disk->allFiles())->toEqualCanonicalizing($kept);
});

it('limite les envois par personne, et non pour tout le Wi-Fi du groupe', function (): void {
    ($this->guest)();
    foreach (range(1, 60) as $_) {
        $this->postJson('/api/v1/guest/gallery')->assertUnprocessable();
    }
    $this->postJson('/api/v1/guest/gallery')->assertTooManyRequests();
    $this->getJson('/api/v1/guest/export')->assertOk();

    ($this->guest)();
    $this->postJson('/api/v1/guest/gallery')->assertUnprocessable();
});
