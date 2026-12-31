<?php

declare(strict_types=1);

namespace App\Modules\User;

use App\Modules\User\Console\ManageAdmin;
use App\Modules\User\Models\User;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

/**
 * Authentification des seuls comptes actifs et droit d'administration.
 */
class UserServiceProvider extends ServiceProvider
{
    /**
     * Enregistre le fournisseur d'utilisateurs, le droit d'administrer et la commande associee.
     */
    public function boot(): void
    {
        // Un compte desactive est introuvable pour toute l'authentification : connexion, session ouverte,
        // cookie "rester connecte" et lien de mot de passe.
        Auth::provider('active-users', function (Application $app, array $config): EloquentUserProvider {
            /** @var class-string<User> $model */
            $model = $config['model'];

            return (new EloquentUserProvider($app->make('hash'), $model))
                ->withQuery(fn (Builder $query) => $query->whereNull('disabled_at'));
        });

        Gate::define('administer', fn (User $user): bool => $user->is_admin);

        $this->commands([ManageAdmin::class]);
    }
}
