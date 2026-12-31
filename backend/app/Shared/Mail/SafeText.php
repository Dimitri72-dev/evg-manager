<?php

declare(strict_types=1);

namespace App\Shared\Mail;

use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * Textes d'email contenant des valeurs saisies par les utilisateurs.
 *
 * Le corps des emails est du Markdown : sans precaution, un nom tel que "[Cliquez](https://...)"
 * deviendrait un lien piege, envoye par notre serveur.
 */
final class SafeText
{
    /**
     * Traduit un message en neutralisant le Markdown et le HTML des valeurs inserees.
     *
     * @param  array<string, string>  $values
     */
    public static function trans(string $key, array $values): HtmlString
    {
        return new HtmlString((string) __($key, array_map(self::encode(...), $values)));
    }

    /**
     * Remplace toute ponctuation par son entite HTML, que les versions HTML et texte affichent telle quelle.
     */
    private static function encode(string $value): string
    {
        return (string) preg_replace_callback(
            '/[!-\/:-@\[-`{-~]/',
            fn (array $match): string => '&#'.ord($match[0]).';',
            Str::squish($value),
        );
    }
}
