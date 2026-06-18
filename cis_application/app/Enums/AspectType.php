<?php

namespace App\Enums;

enum AspectType: string
{
    case Medido = 'medido';
    case Julgamento = 'julgamento';

    public function label(): string
    {
        return match ($this) {
            self::Medido => 'Medido',
            self::Julgamento => 'Julgamento',
        };
    }
}
