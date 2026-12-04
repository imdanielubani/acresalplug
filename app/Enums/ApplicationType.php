<?php

namespace App\Enums;

enum ApplicationType: string
{
    case Acresal = 'acresal';
    case Others = 'others';

    public function label(): string
    {
        return match ($this) {
            self::Acresal => 'ACRESAL',
            self::Others => 'Others',
        };
    }

    public function isAcresal(): bool
    {
        return $this === self::Acresal;
    }
}