<?php

namespace App\Enum;

enum Rarity: string
{
    case Common = 'common';
    case Rare = 'rare';
    case Epic = 'epic';
    case Legendary = 'legendary';

    /**
     * 0 for common, 3 for legendary: used to sort the trophies.
     */
    public function rank(): int
    {
        return array_search($this, self::cases(), true);
    }

    public function label(): string
    {
        return match ($this) {
            self::Common => 'Commun',
            self::Rare => 'Rare',
            self::Epic => 'Épique',
            self::Legendary => 'Légendaire',
        };
    }
}
