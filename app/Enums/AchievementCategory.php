<?php

namespace App\Enums;

enum AchievementCategory: string
{
    case Academic = 'akademik';
    case NonAcademic = 'non-akademik';
    case QuranMemorization = 'hafiz';

    public function label(): string
    {
        return match ($this) {
            self::Academic => 'Akademik',
            self::NonAcademic => 'Non-akademik',
            self::QuranMemorization => 'Hafiz Al-Qur\'an',
        };
    }
}
