<?php

namespace App\Enums;

enum Religion: string
{
    case Islam = 'islam';
    case Protestant = 'kristen';
    case Catholic = 'katolik';
    case Hindu = 'hindu';
    case Buddhist = 'buddha';
    case Confucian = 'konghucu';
    case Belief = 'kepercayaan';

    public function label(): string
    {
        return match ($this) {
            self::Islam => 'Islam',
            self::Protestant => 'Kristen',
            self::Catholic => 'Katolik',
            self::Hindu => 'Hindu',
            self::Buddhist => 'Buddha',
            self::Confucian => 'Konghucu',
            self::Belief => 'Kepercayaan terhadap Tuhan YME',
        };
    }
}
