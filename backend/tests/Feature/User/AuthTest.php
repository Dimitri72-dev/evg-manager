<?php

declare(strict_types=1);

use App\Modules\User\Models\User;
use App\Modules\User\Notifications\AccountAlreadyExists;
use App\Modules\User\Notifications\ChoosePassword;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

const NEW_PASSWORD = 'phrase-de-passe-solide';

beforeEach(function (): void {
    Notification::fake();
    // Origine du frontend : sans elle, Sanctum n'ouvre pas de session.
    $this->withHeader('Origin', 'http://localhost:5173');
    config(['sanctum.stateful' => ['localhost:5173']]);
});

describe('inscription', function (): void {
    it('cree un compte non verifie et envoie un lien', function (): void {
        $this->postJson('/api/v1/auth/register', ['name' => 'Alice', 'email' => ' Alice@Example.com '])->assertAccepted();

        $user = User::sole();
        expect($user->email)->toBe('alice@example.com')->and($user->email_verified_at)->toBeNull();
        Notification::assertSentTo($user, ChoosePassword::class);
        $this->assertGuest('web');
    });

    it('repond a l\'identique pour une adresse deja inscrite', function (): void {
        $user = User::factory()->create(['email' => 'bob@example.com', 'name' => 'Bob']);

        $known = $this->postJson('/api/v1/auth/register', ['name' => 'Pirate', 'email' => 'bob@example.com']);
        $unknown = $this->postJson('/api/v1/auth/register', ['name' => 'Pirate', 'email' => 'autre@example.com']);

        expect($known->status())->toBe($unknown->status())->and($known->json())->toBe($unknown->json())
            ->and($user->fresh()?->name)->toBe('Bob');
        Notification::assertSentTo($user, AccountAlreadyExists::class);
        Notification::assertNotSentTo($user, ChoosePassword::class);
    });

    it('valide les donnees', function (array $data, string $field): void {
        $this->postJson('/api/v1/auth/register', $data)->assertUnprocessable()->assertJsonValidationErrors($field);
    })->with([
        'nom absent' => [['email' => 'a@example.com'], 'name'],
        'email invalide' => [['name' => 'A', 'email' => 'pas-un-email'], 'email'],
        'email de type inattendu' => [['name' => 'A', 'email' => ['x']], 'email'],
    ]);

    it('limite les emails envoyes a une meme adresse', function (): void {
        foreach (range(1, 5) as $_) {
            $this->postJson('/api/v1/auth/forgot-password', ['email' => 'cible@example.com'])->assertAccepted();
        }

        $this->postJson('/api/v1/auth/register', ['name' => 'A', 'email' => 'CIBLE@example.com'])->assertTooManyRequests();
    });
});

describe('lien de mot de passe', function (): void {
    it('repond a l\'identique que le compte existe ou non', function (): void {
        $user = User::factory()->create();

        $known = $this->postJson('/api/v1/auth/forgot-password', ['email' => $user->email]);
        $unknown = $this->postJson('/api/v1/auth/forgot-password', ['email' => 'inconnu@example.com']);

        expect($known->status())->toBe(202)->and($unknown->status())->toBe(202)->and($known->json())->toBe($unknown->json());
        Notification::assertSentToTimes($user, ChoosePassword::class, 1);
    });

    it('place le jeton apres le # de l\'adresse', function (): void {
        $user = User::factory()->unverified()->create();
        $mail = (new ChoosePassword('jeton-secret', isNewAccount: true))->toMail($user);

        expect(parse_url($mail->actionUrl, PHP_URL_FRAGMENT))->toContain('token=jeton-secret')
            ->and(parse_url($mail->actionUrl, PHP_URL_QUERY))->toBeNull()
            ->and((string) $mail->render())->toContain('Choisir mon mot de passe', 'Tous droits réservés')
            ->not->toContain("If you're having trouble");
    });

    it('verifie l\'adresse, connecte et ferme les autres sessions', function (): void {
        $user = User::factory()->unverified()->create(['remember_token' => 'ancien']);
        DB::table('sessions')->insert(['id' => 's1', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);
        $data = ['email' => $user->email, 'token' => Password::createToken($user), 'password' => NEW_PASSWORD];

        $this->postJson('/api/v1/auth/reset-password', $data)->assertOk()->assertJsonPath('data.id', $user->id);

        $this->assertAuthenticatedAs($user, 'web');
        $user->refresh();
        expect($user->email_verified_at)->not->toBeNull()
            ->and(Hash::check(NEW_PASSWORD, $user->password))->toBeTrue()
            ->and($user->getRememberToken())->not->toBe('ancien')
            ->and(DB::table('sessions')->where('id', 's1')->exists())->toBeFalse();

        // Le lien ne sert qu'une fois.
        $this->postJson('/api/v1/auth/reset-password', $data)->assertJsonValidationErrors('token');
    });

    it('refuse un lien invalide, expire ou un compte inconnu avec la meme erreur', function (): void {
        $user = User::factory()->create();
        $token = Password::createToken($user);
        $attempt = fn (string $email, string $token) => $this->postJson('/api/v1/auth/reset-password', [
            'email' => $email, 'token' => $token, 'password' => NEW_PASSWORD,
        ]);

        $wrong = $attempt($user->email, 'faux')->assertUnprocessable()->json();
        $unknown = $attempt('inconnu@example.com', $token)->assertUnprocessable()->json();
        $this->travel(61)->minutes();
        $expired = $attempt($user->email, $token)->assertUnprocessable()->json();

        expect($wrong)->toBe($unknown)->toBe($expired);
        $this->assertGuest('web');
    });

    it('refuse un mot de passe trop court', function (): void {
        $user = User::factory()->create();

        $this->postJson('/api/v1/auth/reset-password', [
            'email' => $user->email, 'token' => Password::createToken($user), 'password' => 'court',
        ])->assertJsonValidationErrors(['password' => 'au moins 12 caractères']);
    });
});

describe('connexion', function (): void {
    it('connecte puis deconnecte', function (): void {
        $user = User::factory()->create(['email' => 'alice@example.com']);

        $this->postJson('/api/v1/auth/login', ['email' => 'ALICE@example.com', 'password' => 'password'])
            ->assertOk()
            ->assertExactJson(['data' => ['id' => $user->id, 'name' => $user->name, 'email' => 'alice@example.com', 'is_admin' => false]]);
        $this->getJson('/api/v1/auth/me')->assertOk()->assertJsonPath('data.id', $user->id);

        $this->postJson('/api/v1/auth/logout')->assertNoContent();
        $this->assertGuest('web');
        expect(AuditLog::pluck('action')->all())->toBe([AuditAction::LoginSucceeded, AuditAction::LoggedOut]);
    });

    it('donne la meme erreur pour un compte inconnu et un mauvais mot de passe', function (): void {
        $user = User::factory()->create();

        $wrong = $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'faux'])->assertUnprocessable();
        $unknown = $this->postJson('/api/v1/auth/login', ['email' => 'x@example.com', 'password' => 'faux'])->assertUnprocessable();

        expect($wrong->json())->toBe($unknown->json());
    });

    it('bloque apres cinq echecs, meme avec le bon mot de passe, puis debloque', function (): void {
        $user = User::factory()->create();
        foreach (range(1, 5) as $_) {
            $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'faux'])->assertUnprocessable();
        }
        $login = fn () => $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'password']);

        $login()->assertTooManyRequests()->assertHeader('Retry-After');
        $this->travel(61)->seconds();
        $login()->assertOk();
    });

    it('refuse une origine inconnue', function (): void {
        $user = User::factory()->create();

        $this->withHeader('Origin', 'https://pirate.example')
            ->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'password'])
            ->assertForbidden();
    });

    it('n\'enregistre ni email ni mot de passe dans le journal', function (): void {
        $this->postJson('/api/v1/auth/login', ['email' => 'secret@example.com', 'password' => 'tres-secret']);

        expect(AuditLog::sole()->toJson())->toContain('auth.login_failed')->not->toContain('secret');
    });
});

it('exige une connexion, y compris sans en-tete Accept', function (string $method, string $uri): void {
    $this->call($method, $uri)->assertUnauthorized();
})->with([
    ['GET', '/api/v1/auth/me'],
    ['POST', '/api/v1/auth/logout'],
    ['PATCH', '/api/v1/users/me'],
    ['DELETE', '/api/v1/users/me'],
]);
