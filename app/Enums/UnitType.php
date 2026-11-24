<?php

namespace App\Enums;

enum UnitType: string
{
    case Kg = 'kg';
    case Piece = 'piece';
    case Box = 'box';

    public function label(): string
    {
        return match ($this) {
            self::Kg => 'kg',
            self::Piece => 'piece',
            self::Box => 'box',
        };
    }
}
