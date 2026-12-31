<?php

declare(strict_types=1);

namespace App\Shared\Http;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Etat de l'application, utilise par la supervision et les health checks Docker.
 */
final class HealthController
{
    /**
     * Verifie que l'API repond et que la base de donnees est joignable.
     *
     * Le detail de l'erreur part dans les journaux, jamais dans la reponse.
     */
    public function __invoke(): JsonResponse
    {
        try {
            DB::select('select 1');
            $databaseIsUp = true;
        } catch (Throwable $exception) {
            report($exception);
            $databaseIsUp = false;
        }

        return new JsonResponse([
            'data' => [
                'status' => $databaseIsUp ? 'ok' : 'error',
                'database' => $databaseIsUp ? 'ok' : 'error',
            ],
        ], $databaseIsUp ? 200 : 503);
    }
}
