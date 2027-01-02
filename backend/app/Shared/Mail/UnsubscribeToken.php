<?php

declare(strict_types=1);

namespace App\Shared\Mail;

use Illuminate\Support\Str;

/**
 * Jeton de desinscription : il ne permet rien d'autre, et n'expire pas.
 */
final class UnsubscribeToken
{
    /**
     * Cree le jeton d'un destinataire.
     */
    public static function for(string $id): string
    {
        return $id.'.'.self::sign($id);
    }

    /**
     * Renvoie le destinataire, ou null si le jeton n'est pas authentique.
     */
    public static function read(string $token): ?string
    {
        $id = Str::before($token, '.');

        return Str::isUuid($id) && hash_equals(self::for($id), $token) ? $id : null;
    }

    /**
     * Signe un identifiant ; le prefixe interdit de reutiliser la signature ailleurs.
     */
    private static function sign(string $id): string
    {
        return hash_hmac('sha256', 'unsubscribe:'.$id, config()->string('app.key'));
    }
}
