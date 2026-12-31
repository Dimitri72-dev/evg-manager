<?php

declare(strict_types=1);

namespace App\Providers;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;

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
    }
}
