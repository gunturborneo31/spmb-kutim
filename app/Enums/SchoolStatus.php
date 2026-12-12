<?php

namespace App\Enums;

enum SchoolStatus: string
{
    case Public = 'negeri';
    case Private = 'swasta';

    public function label(): string
    {
        return match ($this) {
            self::Public => 'Negeri',
            self::Private => 'Swasta',
        };
    }
}
