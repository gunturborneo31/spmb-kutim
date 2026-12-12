<?php

namespace App\Enums;

enum GuardianType: string
{
    case Father = 'ayah';
    case Mother = 'ibu';
    case Guardian = 'wali';

    public function label(): string
    {
        return match ($this) {
            self::Father => 'Ayah',
            self::Mother => 'Ibu',
            self::Guardian => 'Wali',
        };
    }

    /**
     * Wali is only filled when the child does not live with their parents.
     */
    public function isRequired(): bool
    {
        return $this !== self::Guardian;
    }
}
