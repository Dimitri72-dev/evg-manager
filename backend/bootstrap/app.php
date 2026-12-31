<?php

declare(strict_types=1);

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        apiPrefix: 'api/v1',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Authentification par cookie de session pour le frontend (Sanctum, mode SPA).
        $middleware->statefulApi();
        // Pas de page de connexion cote serveur : un visiteur non connecte recoit une erreur 401.
        $middleware->redirectGuestsTo(fn (): ?string => null);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // L'application n'expose qu'une API : toutes les erreurs sont en JSON.
        $exceptions->shouldRenderJsonWhen(fn (Request $request): bool => true);
    })->create();
