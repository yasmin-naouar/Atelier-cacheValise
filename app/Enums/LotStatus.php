<?php

namespace App\Enums;

enum LotStatus: string
{
    case Preparation = 'preparation';
    case Finished = 'finished';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Preparation => 'En préparation',
            self::Finished => 'Terminé',
            self::Cancelled => 'Annulé',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Preparation => 'amber',
            self::Finished => 'green',
            self::Cancelled => 'red',
        };
    }
}
