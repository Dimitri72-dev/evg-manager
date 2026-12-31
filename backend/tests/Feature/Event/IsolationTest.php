<?php

declare(strict_types=1);

use App\Modules\Event\Models\Event;
use App\Modules\User\Models\User;
use Illuminate\Routing\Route as LaravelRoute;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/**
 * Toutes les routes d'un evenement, sous la forme [methode, uri]. Une route ajoutee est testee d'office.
 *
 * @return list<array{string, string}>
 */
function eventRoutes(string $eventId): array
{
    return collect(Route::getRoutes()->getRoutes())
        ->filter(fn (LaravelRoute $route): bool => str_contains($route->uri(), '{event}'))
        ->flatMap(fn (LaravelRoute $route) => collect($route->methods())->reject('HEAD')->map(fn (string $method): array => [
            $method,
            '/'.preg_replace('/\{\w+\??\}/', (string) Str::uuid(), str_replace('{event}', $eventId, $route->uri())),
        ]))
        ->values()->all();
}

it('cache l\'evenement a tout non-membre, sur toutes les routes', function (bool $isAdmin): void {
    $event = Event::factory()->withMember(User::factory()->create())->create();
    // Organisateur ailleurs : son role ne doit pas deborder sur les autres evenements.
    $outsider = User::factory()->create(['is_admin' => $isAdmin]);
    Event::factory()->withMember($outsider)->create();
    $this->actingAs($outsider);

    $routes = eventRoutes($event->id);
    expect(count($routes))->toBeGreaterThanOrEqual(4);

    foreach ($routes as [$method, $uri]) {
        $forbidden = $this->json($method, $uri);
        $missing = $this->json($method, str_replace($event->id, (string) Str::uuid(), $uri));

        expect($forbidden->status())->toBe(404, "$method $uri")
            ->and($forbidden->getContent())->toBe($missing->getContent());
    }
    expect($event->fresh())->not->toBeNull();
})->with(['organisateur d\'un autre evenement' => false, 'administrateur de la plateforme' => true]);

it('exige une connexion sur toutes les routes', function (): void {
    $event = Event::factory()->withMember(User::factory()->create())->create();

    foreach (eventRoutes($event->id) as [$method, $uri]) {
        expect($this->json($method, $uri)->status())->toBe(401, "$method $uri");
    }
});

it('isole aussi une route qui oublierait son controle d\'acces', function (): void {
    Route::middleware('api')->get('/api/v1/events/{event}/oubli', fn (Event $event) => $event);
    $event = Event::factory()->withMember(User::factory()->create())->create();

    $this->getJson("/api/v1/events/$event->id/oubli")->assertNotFound();
    $this->actingAs(User::factory()->create())->getJson("/api/v1/events/$event->id/oubli")->assertNotFound();
});

it('repond 404 a un identifiant mal forme', function (): void {
    $this->actingAs(User::factory()->create())->getJson('/api/v1/events/1%20or%201=1')->assertNotFound();
});
