<?php

declare(strict_types=1);

use App\Modules\Event\Enums\EventPermission;
use App\Modules\Event\Enums\EventRole;
use App\Modules\Event\Models\Event;
use App\Modules\Event\Models\EventMember;
use App\Modules\Event\Models\MemberInvitation;
use App\Modules\Event\Notifications\CoOrganizerInvitation;
use App\Modules\Participant\Enums\InvitationStatus;
use App\Modules\Participant\Enums\ParticipantStatus;
use App\Modules\Participant\Models\Participant;
use App\Modules\User\Models\User;
use App\Shared\Audit\AuditLog;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Routing\Route as LaravelRoute;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;

beforeEach(function (): void {
    Notification::fake();
    $this->owner = User::factory()->create(['name' => 'Alice']);
    $this->event = Event::factory()->withMember($this->owner)->create(['name' => 'EVG de Bob']);
    $this->url = "/api/v1/events/{$this->event->id}";
    $this->helper = User::factory()->create(['name' => 'Zoe', 'email' => 'zoe@example.com']);
    $this->invite = fn (string $email = 'zoe@example.com', array $permissions = ['program']) => $this->actingAs($this->owner)
        ->postJson("$this->url/member-invitations", ['email' => $email, 'permissions' => $permissions]);
    // Ajoute directement un co-organisateur.
    $this->join = fn (array $permissions = []): EventMember => $this->event->members()
        ->create(['user_id' => $this->helper->id, 'role' => EventRole::CoOrganizer, 'permissions' => $permissions]);
});

describe('invitation', function (): void {
    it('invite puis accueille un co-organisateur avec ses permissions', function (): void {
        ($this->invite)('Zoe@Example.com')->assertCreated();
        Notification::assertSentOnDemand(CoOrganizerInvitation::class, fn ($notification, array $channels, AnonymousNotifiable $to): bool => $to->routes['mail'] === 'zoe@example.com');
        $this->getJson("$this->url/members")->assertOk()
            ->assertJsonPath('data.members.0.name', 'Alice')
            ->assertJsonPath('data.invitations.0.status', 'sent')
            ->assertJsonPath('data.invitations.0.permissions', ['program']);

        $this->actingAs($this->helper)->getJson($this->url)->assertNotFound();
        $id = $this->getJson('/api/v1/member-invitations')->assertOk()
            ->assertJsonPath('data.0.event_name', 'EVG de Bob')->assertJsonPath('data.0.owner_name', 'Alice')->json('data.0.id');
        $this->postJson("/api/v1/member-invitations/$id/accept")->assertOk()->assertJsonPath('data.event_id', $this->event->id);

        $this->getJson($this->url)->assertOk()->assertJsonPath('data.can', [
            'update' => false, 'manage_participants' => false, 'manage_program' => true,
            'manage_logistics' => false, 'manage_finances' => false, 'manage_members' => false, 'delete' => false,
        ]);
        expect(MemberInvitation::count())->toBe(0)
            ->and(Participant::where('user_id', $this->helper->id)->sole()->status)->toBe(ParticipantStatus::Confirmed);
        $this->postJson("/api/v1/member-invitations/$id/accept")->assertNotFound();
    });

    it('repond de la meme facon que l\'adresse ait un compte ou non', function (): void {
        $known = ($this->invite)()->assertCreated();
        $unknown = ($this->invite)('inconnu@example.com')->assertCreated();
        expect(array_keys($known->json('data')))->toBe(array_keys($unknown->json('data')));

        $list = $this->getJson("$this->url/members")->json('data.invitations');
        expect(array_keys($list[0]))->toBe(array_keys($list[1]))->and(json_encode($list))->not->toContain('Zoe');
    });

    it('reserve l\'invitation au compte qui a confirme cette adresse', function (): void {
        $id = ($this->invite)()->json('data.id');
        $this->actingAs(User::factory()->create());
        $this->getJson('/api/v1/member-invitations')->assertJsonCount(0, 'data');
        $this->postJson("/api/v1/member-invitations/$id/accept")->assertNotFound();
        $this->deleteJson("/api/v1/member-invitations/$id")->assertNotFound();

        $this->helper->forceFill(['email_verified_at' => null])->save();
        $this->actingAs($this->helper)->postJson("/api/v1/member-invitations/$id/accept")->assertNotFound();
        expect(EventMember::count())->toBe(1);
    });

    it('peut etre annulee, refusee, remplacee ou expirer', function (): void {
        $id = ($this->invite)()->json('data.id');
        $this->deleteJson("$this->url/member-invitations/$id")->assertNoContent();
        $this->actingAs($this->helper)->postJson("/api/v1/member-invitations/$id/accept")->assertNotFound();

        $id = ($this->invite)()->json('data.id');
        expect(($this->invite)(permissions: ['finances'])->json('data.id'))->toBe($id)
            ->and(MemberInvitation::sole()->permissions)->toBe(['finances']);
        $this->actingAs($this->helper)->deleteJson("/api/v1/member-invitations/$id")->assertNoContent();

        $id = ($this->invite)()->json('data.id');
        $this->travel(31)->days();
        $this->actingAs($this->helper)->postJson("/api/v1/member-invitations/$id/accept")->assertNotFound();
        $this->artisan('model:prune', ['--model' => [MemberInvitation::class]]);
        expect(MemberInvitation::count())->toBe(0);
    });

    it('refuse un membre, le futur marie et des permissions inconnues', function (): void {
        Participant::factory()->for($this->event)->create(['is_honoree' => true, 'email' => 'Bob@example.com']);

        ($this->invite)($this->owner->email)->assertJsonValidationErrors('email');
        ($this->invite)('bob@example.com')->assertJsonValidationErrors('email');
        ($this->invite)(permissions: ['members'])->assertJsonValidationErrors('permissions.0');
        ($this->invite)(permissions: ['owner', 'delete'])->assertUnprocessable();
        Notification::assertNothingSent();
    });

    it('limite les envois a une meme adresse', function (): void {
        config(['evg.invitations_per_recipient_per_day' => 1]);
        ($this->invite)()->assertCreated();
        ($this->invite)()->assertTooManyRequests();
    });

    it('rattache la fiche du participant deja invite, sans toucher a sa reponse', function (): void {
        $known = Participant::factory()->for($this->event)->create(['email' => 'ZOE@example.com', 'status' => ParticipantStatus::Pending]);
        $id = ($this->invite)()->json('data.id');
        $this->actingAs($this->helper)->postJson("/api/v1/member-invitations/$id/accept")->assertOk();

        expect($this->event->participants()->sole()->id)->toBe($known->id)
            ->and($known->fresh()->user_id)->toBe($this->helper->id)
            ->and($known->fresh()->status)->toBe(ParticipantStatus::Pending);
    });

    it('neutralise les noms pieges dans l\'email', function (): void {
        $text = (string) (new CoOrganizerInvitation('[Cliquez](https://mal.example)', 'EVG'))->toMail()->render();
        expect($text)->not->toContain('href="https://mal.example"');
    });
});

describe('permissions', function (): void {
    it('n\'ouvre que le module accorde', function (string $permission, string $right): void {
        ($this->join)([$permission]);
        $can = $this->actingAs($this->helper)->getJson($this->url)->json('data.can');
        expect(array_keys(array_filter($can)))->toBe([$right]);
    })->with([['details', 'update'], ['participants', 'manage_participants'], ['program', 'manage_program'], ['logistics', 'manage_logistics'], ['finances', 'manage_finances']]);

    it('s\'applique reellement aux requetes', function (): void {
        ($this->join)(['participants', 'details']);
        $this->actingAs($this->helper);
        $this->postJson("$this->url/participants", ['display_name' => 'Dan'])->assertCreated();
        $this->patchJson($this->url, ['name' => 'Nouveau nom'])->assertOk();
        $this->postJson("$this->url/activities", ['name' => 'Karting'])->assertForbidden();
        $this->putJson("$this->url/budget", ['lines' => []])->assertForbidden();
        $this->deleteJson($this->url, ['name' => 'Nouveau nom'])->assertForbidden();
    });

    it('exige un droit precis sur chaque route d\'ecriture', function (): void {
        $rights = ['update', 'delete', 'manageMembers', 'manageParticipants', 'manageProgram', 'manageLogistics', 'manageFinances', 'manageTasks', 'vote', 'sharePhotos'];
        $open = collect(Route::getRoutes()->getRoutes())
            ->filter(fn (LaravelRoute $route): bool => str_contains($route->uri(), '{event}') && array_diff($route->methods(), ['GET', 'HEAD']) !== [])
            ->reject(fn (LaravelRoute $route): bool => array_intersect($route->gatherMiddleware(), array_map(fn (string $right): string => "can:$right,event", $rights)) !== [])
            ->map(fn (LaravelRoute $route): string => $route->methods()[0].' '.$route->uri())->values()->all();

        // Quitter l'organisation : ouvert a tout membre, pour lui-meme.
        expect($open)->toBe(['DELETE api/v1/events/{event}/membership']);
    });

    it('ne laisse aucun co-organisateur gerer les membres', function (): void {
        $member = ($this->join)(array_column(EventPermission::cases(), 'value'));
        $this->actingAs($this->helper);

        $this->getJson("$this->url/members")->assertForbidden();
        $this->patchJson("$this->url/members/$member->id", ['permissions' => []])->assertForbidden();
        $this->postJson("$this->url/member-invitations", ['email' => 'ami@example.com', 'permissions' => []])->assertForbidden();
    });

    it('se modifient et prennent effet aussitot', function (): void {
        $member = ($this->join)(['program']);
        $this->actingAs($this->owner)->patchJson("$this->url/members/$member->id", ['permissions' => []])->assertNoContent();
        $this->actingAs($this->helper)->postJson("$this->url/activities", ['name' => 'Karting'])->assertForbidden();
        expect(AuditLog::where('action', 'member.updated')->count())->toBe(1);
    });
});

describe('depart', function (): void {
    it('retire un co-organisateur, dont la fiche reste', function (): void {
        $member = ($this->join)();
        $participant = Participant::factory()->for($this->event)->create(['user_id' => $this->helper->id]);

        $this->actingAs($this->owner)->deleteJson("$this->url/members/$member->id")->assertNoContent();
        $this->actingAs($this->helper)->getJson($this->url)->assertNotFound();
        expect($participant->fresh()->user_id)->toBeNull();
    });

    it('permet de quitter l\'organisation, sauf a l\'organisateur principal', function (): void {
        ($this->join)();
        $this->actingAs($this->helper)->deleteJson("$this->url/membership")->assertNoContent();
        $this->getJson($this->url)->assertNotFound();

        $owner = $this->event->members()->sole();
        $this->actingAs($this->owner)->deleteJson("$this->url/membership")->assertConflict();
        $this->deleteJson("$this->url/members/$owner->id")->assertConflict();
        $this->patchJson("$this->url/members/$owner->id", ['permissions' => []])->assertConflict();
    });

    it('ne touche pas au membre d\'un autre evenement', function (): void {
        $other = Event::factory()->withMember(User::factory()->create())->create();
        $id = $other->members()->sole()->id;
        $this->actingAs($this->owner)->deleteJson("$this->url/members/$id")->assertNotFound();
    });

    it('efface les invitations d\'un compte supprime', function (): void {
        $this->event->memberInvitations()->create(['email' => 'zoe@example.com', 'permissions' => [], 'status' => InvitationStatus::Sent, 'expires_at' => now()->addDay()]);
        $this->helper->delete();
        expect(MemberInvitation::count())->toBe(0);
    });
});
