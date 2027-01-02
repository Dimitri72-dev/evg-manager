<?php

declare(strict_types=1);

namespace App\Modules\Gallery\Enums;

/**
 * Versions conservees d'une photo.
 */
enum PhotoSize: string
{
    case Full = 'full';
    case Thumb = 'thumb';

    /**
     * Plus grand cote, en pixels.
     */
    public function pixels(): int
    {
        return match ($this) {
            self::Full => 2048,
            self::Thumb => 480,
        };
    }
}
