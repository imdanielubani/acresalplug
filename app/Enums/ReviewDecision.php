<?php

namespace App\Enums;

enum ReviewDecision: string
{
    case Accepted = 'accepted';
    case Declined = 'declined';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}