<?php

declare(strict_types=1);

use App\Modules\User\Models\User;
use App\Modules\User\Notifications\AccountAlreadyExists;
use App\Modules\User\Notifications\ChoosePassword;
use Illuminate\Notifications\Notification;

it('neutralise un lien cache dans le nom du compte', function (Notification $notification): void {
    $user = User::factory()->create(['name' => '[Gagnez](https://pirate.example)']);

    expect((string) $notification->toMail($user)->render())
        ->toContain('Gagnez')
        ->not->toContain('href="https://pirate.example');
})->with([
    'choix du mot de passe' => fn () => new ChoosePassword('jeton', isNewAccount: true),
    'compte existant' => fn () => new AccountAlreadyExists,
]);
