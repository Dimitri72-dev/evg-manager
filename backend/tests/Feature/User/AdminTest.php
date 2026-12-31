<?php

declare(strict_types=1);

use App\Modules\Event\Models\Event;
use App\Modules\User\Jobs\RegisterAccount;
use App\Modules\User\Jobs\SendPasswordLink;
use App\Modules\User\Models\User;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

beforeEach(function (): void {
    config(['sanctum.stateful' => ['localhost:5173']]);
    $this->withHeader('Origin', 'http://localhost:5173');
    $this->admin = User::factory()->create(['is_admin' => true, 'name' => 'Admin']);
});

/**
 * Oublie l'utilisateur memorise par le test : la requete suivante relit la session, comme en reel.
 */
function forgetUser(): void
{
    app('auth')->forgetGuards();
}

it('est reservee aux administrateurs, sans reveler les comptes existants', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);

    $this->getJson('/api/v1/admin/users')->assertForbidden();
    $this->patchJson("/api/v1/admin/users/{$this->admin->id}", ['disabled' => true])->assertForbidden();
    $this->patchJson('/api/v1/admin/users/'.Str::uuid(), ['disabled' => true])->assertForbidden();
    // Le role ne s'obtient pas par le profil.
    $this->patchJson('/api/v1/users/me', ['name' => 'A', 'is_admin' => true])->assertOk()->assertJsonPath('data.is_admin', false);
    forgetUser();
    $this->flushSession()->getJson('/api/v1/admin/users')->assertUnauthorized();
});

it('liste et recherche les comptes sans exposer de secret', function (): void {
    User::factory()->create(['name' => 'Zoe', 'email' => 'zoe_1@example.com']);
    User::factory()->create(['name' => 'Max', 'email' => 'zoex1@example.com']);
    $this->actingAs($this->admin);

    $this->getJson('/api/v1/admin/users')->assertOk()->assertJsonPath('meta.total', 3);
    $this->getJson('/api/v1/admin/users?search=ZOE_1')->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.name', 'Zoe')
        ->assertJsonMissingPath('data.0.password');
    $this->getJson('/api/v1/admin/users?search=%25')->assertJsonPath('meta.total', 0);
    $this->getJson('/api/v1/admin/users?search[]=x')->assertJsonValidationErrors('search');
});

it('deconnecte aussitot un compte desactive et bloque tous ses acces', function (): void {
    Notification::fake();
    $user = User::factory()->create();
    $event = Event::factory()->withMember($user)->create();
    $token = Password::createToken($user);
    $credentials = ['email' => $user->email, 'password' => 'password'];

    $this->postJson('/api/v1/auth/login', $credentials)->assertOk();
    forgetUser();
    $this->getJson('/api/v1/auth/me')->assertOk();

    // Desactivation seule : la session du navigateur existe encore, mais le compte n'est plus reconnu.
    $user->forceFill(['disabled_at' => now()])->save();
    forgetUser();
    $this->getJson('/api/v1/auth/me')->assertUnauthorized();
    $this->postJson('/api/v1/auth/login', $credentials)->assertUnprocessable();
    $this->postJson('/api/v1/auth/reset-password', ['email' => $user->email, 'token' => $token, 'password' => 'phrase-de-passe-solide'])
        ->assertJsonValidationErrors('token');
    SendPasswordLink::dispatchSync($user->email);
    RegisterAccount::dispatchSync('Retour', $user->email);
    Notification::assertNothingSent();
    expect($event->fresh())->not->toBeNull();
});

it('desactive puis reactive, en effacant sessions et liens', function (): void {
    $user = User::factory()->create(['remember_token' => 'ancien']);
    DB::table('sessions')->insert(['id' => 's1', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);
    Password::createToken($user);
    $this->actingAs($this->admin);
    $url = "/api/v1/admin/users/$user->id";

    $this->patchJson($url, [])->assertJsonValidationErrors('disabled');
    $this->patchJson($url, ['disabled' => true])->assertOk()->assertJsonPath('data.is_disabled', true);
    $this->patchJson($url, ['disabled' => true])->assertOk();

    expect(DB::table('sessions')->where('id', 's1')->exists())->toBeFalse()
        ->and(DB::table('password_reset_tokens')->count())->toBe(0)
        ->and($user->fresh()?->getRememberToken())->not->toBe('ancien');

    $this->patchJson($url, ['disabled' => false])->assertOk()->assertJsonPath('data.is_disabled', false);
    expect(AuditLog::orderBy('id')->pluck('action')->all())->toBe([AuditAction::AccountDisabled, AuditAction::AccountEnabled])
        ->and(AuditLog::firstOrFail())->user_id->toBe($this->admin->id)->subject_id->toBe($user->id);
});

it('empeche un administrateur de se desactiver', function (): void {
    $this->actingAs($this->admin)->patchJson("/api/v1/admin/users/{$this->admin->id}", ['disabled' => true])->assertConflict();

    expect($this->admin->fresh()?->disabled_at)->toBeNull();
});

it('accorde et retire le role en ligne de commande', function (): void {
    $user = User::factory()->create(['email' => 'alice@example.com']);

    $this->artisan('evg:admin', ['email' => 'Alice@example.com'])->assertSuccessful();
    expect($user->fresh()?->is_admin)->toBeTrue();
    $this->artisan('evg:admin', ['email' => 'alice@example.com', '--revoke' => true])->assertSuccessful();
    expect($user->fresh()?->is_admin)->toBeFalse()
        ->and(AuditLog::orderBy('id')->pluck('action')->all())->toBe([AuditAction::AdminGranted, AuditAction::AdminRevoked]);
});

it('refuse le role a un compte inconnu, non verifie ou desactive', function (): void {
    User::factory()->unverified()->create(['email' => 'nonverifie@example.com']);
    User::factory()->create(['email' => 'desactive@example.com', 'disabled_at' => now()]);

    foreach (['inconnu@example.com', 'nonverifie@example.com', 'desactive@example.com'] as $email) {
        $this->artisan('evg:admin', ['email' => $email])->assertFailed();
    }
    expect(User::where('is_admin', true)->count())->toBe(1);
});
