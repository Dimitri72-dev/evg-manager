<?php

declare(strict_types=1);

namespace App\Modules\Participant\Http\Middleware;

use App\Modules\Participant\Models\Participant;
use App\Modules\Participant\Queries\FindGuestAccess;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use LogicException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Identifie le participant par le cookie de son lien prive, revalide a chaque requete.
 *
 * L'evenement et le participant viennent toujours d'ici, jamais de l'URL.
 */
final readonly class AuthenticateGuest
{
    public const COOKIE = 'evg_guest';

    public function __construct(private FindGuestAccess $findAccess) {}

    /**
     * Refuse la requete (401) sans acces valide.
     *
     * @param  Closure(Request): Response  $next
     *
     * @throws AuthenticationException
     */
    public function handle(Request $request, Closure $next): Response
    {
        $secret = $request->cookie(self::COOKIE);
        $access = is_string($secret) ? $this->findAccess->handle($secret) : null;

        if ($access === null) {
            throw new AuthenticationException(__('participant.invalid_link'));
        }
        $request->attributes->set(self::class, $access->participant);

        return $next($request);
    }

    /**
     * Participant identifie par la requete.
     */
    public static function participant(Request $request): Participant
    {
        $participant = $request->attributes->get(self::class);

        return $participant instanceof Participant ? $participant : throw new LogicException('Route sans AuthenticateGuest.');
    }
}
