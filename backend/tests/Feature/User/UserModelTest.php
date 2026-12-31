<?php

declare(strict_types=1);

use App\Modules\User\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

it('utilise des identifiants uuid et masque le mot de passe', function (): void {
    $user = User::factory()->create();

    expect(Str::isUuid($user->id))->toBeTrue()
        ->and($user->fresh()?->toArray())->not->toHaveKeys(['password', 'remember_token']);
});

it('s\'execute sur PostgreSQL', function (): void {
    expect(DB::getDriverName())->toBe('pgsql');
});
