<?php

declare(strict_types=1);

use App\Modules\Event\Enums\EventRole;
use App\Modules\Event\Models\Event;
use App\Modules\Task\Enums\TaskPriority;
use App\Modules\Task\Enums\TaskStatus;
use App\Modules\Task\Models\Task;
use App\Modules\User\Models\User;
use Illuminate\Database\QueryException;

beforeEach(function (): void {
    $this->user = User::factory()->create(['name' => 'Alice']);
    $this->actingAs($this->user);
    $this->event = Event::factory()->withMember($this->user)->create(['timezone' => 'Europe/Paris']);
    $this->url = "/api/v1/events/{$this->event->id}/tasks";
    $this->me = $this->event->members()->sole();
    $this->task = fn (array $fields = []): Task => Task::factory()->for($this->event)->create($fields);
});

it('cree, modifie, coche et supprime une tache', function (): void {
    $id = $this->postJson($this->url, ['title' => 'Louer un van'])->assertCreated()->json('data.id');
    $this->getJson($this->url)->assertOk()->assertExactJson(['data' => [
        'tasks' => [['id' => $id, 'title' => 'Louer un van', 'description' => null, 'assignee_id' => null, 'due_on' => null, 'status' => 'todo', 'priority' => 'normal', 'urgency' => null]],
        'members' => [['id' => $this->me->id, 'name' => 'Alice', 'is_me' => true]],
    ]]);

    $this->putJson("$this->url/$id", ['title' => 'Louer deux vans', 'assignee_id' => $this->me->id, 'due_on' => '2027-05-01', 'status' => 'in_progress', 'priority' => 'high'])->assertNoContent();
    $this->patchJson("$this->url/$id/status", ['status' => 'done', 'title' => 'ignore'])->assertNoContent();
    expect(Task::sole())->title->toBe('Louer deux vans')->status->toBe(TaskStatus::Done)->assignee_id->toBe($this->me->id);

    $this->deleteJson("$this->url/$id")->assertNoContent();
    expect(Task::count())->toBe(0);
});

it('refuse une saisie invalide', function (array $input, string $field): void {
    $this->postJson($this->url, ['title' => 'Tache', ...$input])->assertJsonValidationErrors($field);
})->with([
    'titre vide' => [['title' => ''], 'title'],
    'date mal formee' => [['due_on' => '01/05/2027'], 'due_on'],
    'statut inconnu' => [['status' => 'perdu'], 'status'],
    'priorite inconnue' => [['priority' => 'max'], 'priority'],
]);

it('refuse un responsable qui n\'organise pas cet evenement', function (): void {
    $other = Event::factory()->withMember($this->user)->create()->members()->sole();

    $this->postJson($this->url, ['title' => 'Tache', 'assignee_id' => $other->id])->assertJsonValidationErrors('assignee_id');
    expect(fn () => ($this->task)(['assignee_id' => $other->id]))->toThrow(QueryException::class, 'tasks_assignee');
});

it('place d\'abord les taches qui pressent, et les terminees a la fin', function (): void {
    $this->travelTo('2027-05-10 12:00');
    ($this->task)(['title' => 'terminee', 'status' => TaskStatus::Done, 'due_on' => '2027-01-01']);
    ($this->task)(['title' => 'sans date']);
    ($this->task)(['title' => 'sans date, urgente', 'priority' => TaskPriority::High]);
    ($this->task)(['title' => 'lointaine', 'due_on' => '2027-05-18']);
    ($this->task)(['title' => 'proche', 'due_on' => '2027-05-17']);
    ($this->task)(['title' => 'en retard', 'due_on' => '2027-05-09']);

    $tasks = $this->getJson($this->url)->json('data.tasks');
    expect(array_column($tasks, 'urgency', 'title'))->toBe([
        'en retard' => 'overdue', 'proche' => 'soon', 'lointaine' => null, 'sans date, urgente' => null, 'sans date' => null, 'terminee' => null,
    ]);
    $this->getJson("/api/v1/events/{$this->event->id}/dashboard")
        ->assertJsonPath('data.tasks.total', 6)->assertJsonPath('data.tasks.open', 5)->assertJsonPath('data.tasks.overdue', 1)
        ->assertJsonPath('data.tasks.urgent.*.title', ['en retard', 'proche']);
});

it('calcule le retard dans le calendrier du lieu', function (): void {
    ($this->task)(['due_on' => '2027-05-10']);

    // 23h30 a Paris, encore le 10.
    $this->travelTo('2027-05-10 21:30');
    $this->getJson($this->url)->assertJsonPath('data.tasks.0.urgency', 'soon');
    // 00h30 a Paris, deja le 11, alors qu'il est 22h30 UTC.
    $this->travelTo('2027-05-10 22:30');
    $this->getJson($this->url)->assertJsonPath('data.tasks.0.urgency', 'overdue');
});

it('est ouvert a tout co-organisateur, sans permission particuliere', function (): void {
    $helper = User::factory()->create(['name' => 'Zoe', 'email' => 'zoe@example.com']);
    $member = $this->event->members()->create(['user_id' => $helper->id, 'role' => EventRole::CoOrganizer]);
    $task = ($this->task)();
    $this->actingAs($helper);

    $this->patchJson("$this->url/$task->id/status", ['status' => 'done'])->assertNoContent();
    $response = $this->postJson($this->url, ['title' => 'Playlist', 'assignee_id' => $member->id])->assertCreated();
    // Les adresses email restent reservees a l'organisateur principal.
    expect($this->getJson($this->url)->getContent())->toContain('Alice')->not->toContain('@');

    // Son depart libere la tache, sans l'effacer.
    $this->deleteJson("/api/v1/events/{$this->event->id}/membership")->assertNoContent();
    expect(Task::findOrFail($response->json('data.id'))->assignee_id)->toBeNull();
});

it('ne donne pas acces a la tache d\'un autre evenement', function (): void {
    $foreign = Task::factory()->create();

    $this->patchJson("$this->url/$foreign->id/status", ['status' => 'done'])->assertNotFound();
    $this->deleteJson("$this->url/$foreign->id")->assertNotFound();
});

it('disparait avec l\'evenement', function (): void {
    ($this->task)(['assignee_id' => $this->me->id]);
    $this->deleteJson("/api/v1/events/{$this->event->id}", ['name' => $this->event->name])->assertNoContent();
    expect(Task::count())->toBe(0);
});
