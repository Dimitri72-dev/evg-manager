<?php

declare(strict_types=1);

use App\Modules\User\Models\User;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditLog;
use Illuminate\Support\Facades\Hash;

beforeEach(function (): void {
    config(['sanctum.stateful' => ['localhost:5173']]);
    $this->withHeader('Origin', 'http://localhost:5173');
    $this->user = User::factory()->create();
    $this->actingAs($this->user, 'web');
});

it('modifie le nom sans toucher aux autres champs', function (): void {
    $this->patchJson('/api/v1/users/me', ['name' => 'Nouveau', 'email' => 'pirate@example.com'])
        ->assertOk()->assertJsonPath('data.name', 'Nouveau');

    expect($this->user->fresh()?->email)->toBe($this->user->email);
});

it('exige le mot de passe actuel pour en changer', function (array $current): void {
    $this->patchJson('/api/v1/users/me', ['password' => 'phrase-de-passe-solide', ...$current])
        ->assertJsonValidationErrors('current_password');

    expect(Hash::check('password', (string) $this->user->fresh()?->password))->toBeTrue();
})->with(['absent' => [[]], 'faux' => [['current_password' => 'faux']]]);

it('change le mot de passe et garde la session courante', function (): void {
    $this->patchJson('/api/v1/users/me', ['password' => 'phrase-de-passe-solide', 'current_password' => 'password'])->assertOk();

    $this->getJson('/api/v1/auth/me')->assertOk();
    expect(Hash::check('phrase-de-passe-solide', (string) $this->user->fresh()?->password))->toBeTrue()
        ->and(AuditLog::sole()->action)->toBe(AuditAction::PasswordChanged);
});

it('supprime le compte apres confirmation', function (): void {
    $this->deleteJson('/api/v1/users/me', ['password' => 'faux'])->assertJsonValidationErrors('password');
    expect($this->user->fresh())->not->toBeNull();

    $this->deleteJson('/api/v1/users/me', ['password' => 'password'])->assertNoContent();

    $this->assertGuest('web');
    expect(User::count())->toBe(0)
        ->and(AuditLog::sole())->user_id->toBeNull()->subject_id->toBe($this->user->id);
});
