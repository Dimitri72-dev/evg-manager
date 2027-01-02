<?php

declare(strict_types=1);

namespace App\Shared\Visibility;

/**
 * Public autorise a voir un contenu. Les organisateurs voient toujours tout.
 */
enum Visibility: string
{
    case Organizers = 'organizers';
    /** Tous les participants, sauf le futur marie. */
    case Participants = 'participants';
    case Everyone = 'everyone';

    /**
     * Visibilites accessibles a un participant.
     *
     * @return list<self>
     */
    public static function visibleTo(bool $isHonoree): array
    {
        return $isHonoree ? [self::Everyone] : [self::Participants, self::Everyone];
    }

    /**
     * Cette visibilite et celles qui touchent un public plus large.
     *
     * @return list<self>
     */
    public function andWider(): array
    {
        return match ($this) {
            self::Organizers => self::cases(),
            self::Participants => self::visibleTo(false),
            self::Everyone => self::visibleTo(true),
        };
    }

    /**
     * Renvoie la plus restrictive de deux visibilites.
     */
    public function restrictedBy(?self $other): self
    {
        return match (true) {
            $other === null, $other === self::Everyone, $this === self::Organizers => $this,
            $this === self::Everyone => $other,
            default => $other === self::Organizers ? $other : $this,
        };
    }
}
