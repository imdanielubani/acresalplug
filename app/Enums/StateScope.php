<?php

namespace App\Enums;

enum StateScope: string
{
    case OneState = 'one_state';
    case MultipleStates = 'multiple_states';

    public function label(): string
    {
        return match ($this) {
            self::OneState => 'One State',
            self::MultipleStates => 'Multiple States',
        };
    }
}