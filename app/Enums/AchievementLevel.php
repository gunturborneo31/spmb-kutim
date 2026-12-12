<?php

namespace App\Enums;

enum AchievementLevel: string
{
    case School = 'sekolah';
    case District = 'kecamatan';
    case Regency = 'kabupaten';
    case Province = 'provinsi';
    case National = 'nasional';
    case International = 'internasional';

    public function label(): string
    {
        return match ($this) {
            self::School => 'Sekolah',
            self::District => 'Kecamatan',
            self::Regency => 'Kabupaten/Kota',
            self::Province => 'Provinsi',
            self::National => 'Nasional',
            self::International => 'Internasional',
        };
    }
}
