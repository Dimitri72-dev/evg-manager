<?php

declare(strict_types=1);

use App\Modules\Event\Enums\EventRole;
use App\Modules\Event\Models\Event;
use App\Modules\Finance\Actions\CleanReceipts;
use App\Modules\Finance\Models\Expense;
use App\Modules\Gallery\Actions\CleanGallery;
use App\Modules\Participant\Models\Participant;
use App\Modules\User\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    Storage::fake('gallery');
    $this->disk = Storage::disk('gallery');
    $this->actingAs($this->user = User::factory()->create());
    $this->event = Event::factory()->withMember($this->user)->create();
    $alice = Participant::factory()->for($this->event)->create();
    $this->expense = $this->event->expenses()->create([
        'label' => 'Gite', 'category' => 'accommodation', 'amount_cents' => 24000, 'spent_on' => '2027-06-12', 'paid_by_id' => $alice->id, 'split_mode' => 'all',
    ]);
    $this->url = "/api/v1/events/{$this->event->id}/expenses/{$this->expense->id}";

    // Pas UploadedFile::fake() : il deduit le type du nom, sans lire le contenu.
    $this->send = function (string $content, string $name = 'recu.pdf') {
        file_put_contents($path = (string) tempnam(sys_get_temp_dir(), 'evg'), $content);

        return $this->post("$this->url/receipt", ['receipt' => new UploadedFile($path, $name, test: true)], ['Accept' => 'application/json']);
    };
    $this->pdf = "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF";
    $this->files = fn (): array => $this->disk->files("{$this->event->id}/receipts");
    $this->png = function (): string {
        ob_start();
        imagepng(imagecreatetruecolor(20, 10));

        return ob_get_clean().'GPS-SECRET';
    };
});

it('convertit une photo sans ses metadonnees et l\'affiche', function (): void {
    ($this->send)(($this->png)())->assertNoContent();
    $response = $this->get("$this->url/receipt")->assertOk()->assertHeader('Content-Type', 'image/jpeg')->assertHeader('X-Content-Type-Options', 'nosniff');

    expect($response->streamedContent())->toStartWith("\xFF\xD8")->not->toContain('GPS-SECRET')
        ->and($response->headers->get('Content-Disposition'))->toStartWith('inline');
    $this->getJson("/api/v1/events/{$this->event->id}/expenses")->assertJsonPath('data.0.receipt', 'jpg');
});

it('garde un PDF et ne le sert qu\'en telechargement', function (): void {
    ($this->send)($this->pdf)->assertNoContent();

    expect($this->get("$this->url/receipt")->assertOk()->assertDownload('justificatif.pdf')->streamedContent())->toBe($this->pdf);
});

it('refuse un autre contenu, quel que soit son nom', function (string $content, string $name): void {
    ($this->send)($content, $name)->assertUnprocessable()->assertJsonValidationErrors('receipt');
    expect(($this->files)())->toBe([]);
})->with([
    'page web' => ['<html><script>alert(1)</script></html>', 'recu.pdf'],
    'image abimee' => ["\xFF\xD8\xFF\xE0\0\x10JFIF\0", 'recu.jpg'],
    'trop lourd' => ['%PDF-1.4'.str_repeat(' ', 10_500_000), 'recu.pdf'],
]);

it('remplace, retire et supprime les fichiers avec la depense', function (): void {
    ($this->send)($this->pdf)->assertNoContent();
    ($this->send)(($this->png)())->assertNoContent();
    expect(($this->files)())->toHaveCount(1);

    // Modifier la depense ne touche pas au justificatif.
    $this->putJson($this->url, [...$this->expense->only(['label', 'category', 'amount_cents', 'paid_by_id', 'split_mode']), 'spent_on' => '2027-06-13'])->assertNoContent();
    $this->get("$this->url/receipt")->assertOk();

    $this->deleteJson("$this->url/receipt")->assertNoContent();
    expect(($this->files)())->toBe([]);
    $this->getJson("$this->url/receipt")->assertNotFound();

    ($this->send)($this->pdf)->assertNoContent();
    $this->deleteJson($this->url)->assertNoContent();
    expect(($this->files)())->toBe([]);
});

it('fige les justificatifs une fois les comptes clos, sans les cacher', function (): void {
    ($this->send)($this->pdf)->assertNoContent();
    $this->event->update(['accounts_closed_at' => now()]);

    ($this->send)(($this->png)())->assertConflict();
    $this->deleteJson("$this->url/receipt")->assertConflict();
    expect($this->get("$this->url/receipt")->assertOk()->streamedContent())->toBe($this->pdf);
});

it('limite la place occupee, sans compter le fichier remplace', function (): void {
    config(['evg.receipts_max_mb' => 1]);
    $large = $this->pdf.str_repeat(' ', 900_000);
    ($this->send)($large)->assertNoContent();
    ($this->send)($large)->assertNoContent();

    $other = $this->expense->replicate(['receipt']);
    $other->save();
    $this->url = "/api/v1/events/{$this->event->id}/expenses/$other->id";
    ($this->send)($large)->assertConflict();
    expect(($this->files)())->toHaveCount(1);
});

it('laisse lire un co-organisateur sans lui laisser modifier, et rien a un autre evenement', function (): void {
    ($this->send)($this->pdf)->assertNoContent();
    $this->actingAs($helper = User::factory()->create());
    $this->getJson("$this->url/receipt")->assertNotFound();

    $mine = Event::factory()->withMember($helper)->create();
    $this->getJson("/api/v1/events/$mine->id/expenses/{$this->expense->id}/receipt")->assertNotFound();

    $this->event->members()->create(['user_id' => $helper->id, 'role' => EventRole::CoOrganizer, 'permissions' => ['details']]);
    $this->get("$this->url/receipt")->assertOk();
    ($this->send)($this->pdf)->assertForbidden();
    $this->deleteJson("$this->url/receipt")->assertForbidden();
});

it('figure dans l\'archive de l\'evenement', function (): void {
    ($this->send)($this->pdf)->assertNoContent();
    $zip = new ZipArchive;
    $zip->open($this->get("/api/v1/events/{$this->event->id}/export")->assertOk()->baseResponse->getFile()->getPathname());

    expect($zip->getFromName("justificatifs/{$this->expense->fresh()?->receipt}"))->toBe($this->pdf);
});

it('ne nettoie que les fichiers orphelins, puis tout avec l\'evenement', function (): void {
    ($this->send)($this->pdf)->assertNoContent();
    $this->disk->put("{$this->event->id}/receipts/orphelin.pdf", 'x');
    app(CleanReceipts::class)->handle();
    expect(($this->files)())->toHaveCount(2);

    $this->travel(2)->hours();
    app(CleanReceipts::class)->handle();
    app(CleanGallery::class)->handle();
    expect(($this->files)())->toBe([Expense::sole()->receiptPath()]);

    $this->event->delete();
    expect($this->disk->allFiles())->toBe([]);
});
