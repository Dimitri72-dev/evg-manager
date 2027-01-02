<?php

declare(strict_types=1);

namespace App\Providers;

use App\Modules\Participant\Http\Middleware\AuthenticateGuest;
use Dedoc\Scramble\Scramble;
use Dedoc\Scramble\Support\Generator\OpenApi;
use Dedoc\Scramble\Support\Generator\Operation;
use Dedoc\Scramble\Support\Generator\SecurityRequirement;
use Dedoc\Scramble\Support\Generator\SecurityScheme;
use Dedoc\Scramble\Support\Generator\Server;
use Dedoc\Scramble\Support\RouteInfo;
use Illuminate\Support\ServiceProvider;

/**
 * Complete la reference OpenAPI. Sans effet en production, ou Scramble n'est pas installe.
 */
class OpenApiServiceProvider extends ServiceProvider
{
    /**
     * Aucune page de documentation n'est servie : la reference est un fichier du depot.
     */
    public function register(): void
    {
        if (class_exists(Scramble::class)) {
            Scramble::ignoreDefaultRoutes();
        }
    }

    /**
     * Indique quel cookie chaque route exige.
     */
    public function boot(): void
    {
        if (! class_exists(Scramble::class)) {
            return;
        }

        Scramble::configure()
            ->withDocumentTransformers(function (OpenApi $document): void {
                // Relatif : chaque installation a sa propre adresse, et le fichier ne depend pas du poste qui le genere.
                $document->servers = [new Server('/api/v1')];
                $document->components->addSecurityScheme('session', SecurityScheme::apiKey('cookie', config()->string('session.cookie')));
                $document->components->addSecurityScheme('invite', SecurityScheme::apiKey('cookie', AuthenticateGuest::COOKIE));
            })
            ->withOperationTransformers(function (Operation $operation, RouteInfo $route): void {
                $middleware = $route->route->gatherMiddleware();

                if (in_array('auth:sanctum', $middleware, true)) {
                    $operation->addSecurity(new SecurityRequirement(['session' => []]));
                }
                if (in_array(AuthenticateGuest::class, $middleware, true)) {
                    $operation->addSecurity(new SecurityRequirement(['invite' => []]));
                }
            });
    }
}
