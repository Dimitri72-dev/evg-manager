<?php

declare(strict_types=1);

namespace App\Providers;

use App\Modules\Participant\Http\Middleware\AuthenticateGuest;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

/**
 * Reglages globaux de l'application.
 */
class AppServiceProvider extends ServiceProvider
{
    /**
     * Applique les garde-fous communs a tous les modules.
     */
    public function boot(): void
    {
        // Hors production : refuse le chargement paresseux et les attributs inconnus ou ignores.
        Model::shouldBeStrict(! $this->app->isProduction());

        // Interdit migrate:fresh, db:wipe... en production.
        DB::prohibitDestructiveCommands($this->app->isProduction());

        Date::use(CarbonImmutable::class);

        // Modules/X/Models/Y est protege par Modules/X/Policies/YPolicy.
        Gate::guessPolicyNamesUsing(
            fn (string $model): string => str_replace('\\Models\\', '\\Policies\\', $model).'Policy',
        );

        // Longueur plutot que regles de composition, conformement aux recommandations du NIST.
        Password::defaults(fn (): Password => Password::min(12)->max(72));

        $this->configureRateLimiting();
    }

    /**
     * Limites de debit des routes sensibles.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('auth', fn (Request $request): Limit => Limit::perMinute(30)->by((string) $request->ip()));

        // Limites nommees : avec "throttle:60,1", toutes les routes partageraient un seul compteur par utilisateur.
        RateLimiter::for('uploads', fn (Request $request): Limit => Limit::perMinute(60)->by($this->person($request)));
        RateLimiter::for('exports', fn (Request $request): Limit => Limit::perMinute(30)->by($this->person($request)));
        RateLimiter::for('archives', fn (Request $request): Limit => Limit::perMinutes(10, 5)->by($this->person($request)));

        // Limite aussi par destinataire, pour ne pas servir a inonder une boite aux lettres.
        RateLimiter::for('account-email', function (Request $request): array {
            // La validation n'a pas encore eu lieu : le champ peut etre de n'importe quel type.
            $email = $request->input('email');

            return [
                Limit::perMinute(10)->by('ip:'.$request->ip()),
                Limit::perHour(5)->by('email:'.hash('sha256', is_string($email) ? Str::lower(trim($email)) : '')),
            ];
        });
    }

    /**
     * Identifie l'auteur d'une requete : compte, lien prive ou, a defaut, adresse IP.
     *
     * Pendant l'evenement, tout le groupe peut partager le meme Wi-Fi, donc la meme adresse.
     */
    private function person(Request $request): string
    {
        $guest = $request->cookie(AuthenticateGuest::COOKIE);

        return match (true) {
            $request->user() !== null => 'user:'.$request->user()->getAuthIdentifier(),
            is_string($guest) => 'guest:'.hash('sha256', $guest),
            default => 'ip:'.$request->ip(),
        };
    }
}
