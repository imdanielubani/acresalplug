<?php

namespace App\Enums;

enum ReviewType: string
{
    case Panel = 'panel';
    case Technical = 'technical';
    case Inhouse = 'inhouse';

    public function label(): string
    {
        return match ($this) {
            self::Panel => 'Panel Review',
            self::Technical => 'Technical Review',
            self::Inhouse => 'In-House Review',
        };
    }
}