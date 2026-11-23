<?php

namespace App\Enums;

/**
 * Charge categories; suppliers use the same list as their type.
 */
enum ExpenseCategory: string
{
    case Fabric = 'fabric';
    case Sewing = 'sewing';
    case Printing = 'printing';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Fabric => 'Tissu',
            self::Sewing => 'Couture',
            self::Printing => 'Impression',
            self::Other => 'Autre',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return array_column(array_map(fn (self $c) => [$c->value, $c->label()], self::cases()), 1, 0);
    }
}
