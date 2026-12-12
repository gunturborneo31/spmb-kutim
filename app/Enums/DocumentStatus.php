<?php

namespace App\Enums;

enum DocumentStatus: string
{
    case Pending = 'menunggu';
    case Accepted = 'sesuai';
    case Incomplete = 'kurang';
    case Rejected = 'tidak_sesuai';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu verifikasi',
            self::Accepted => 'Sesuai',
            self::Incomplete => 'Kurang',
            self::Rejected => 'Tidak sesuai',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'zinc',
            self::Accepted => 'green',
            self::Incomplete => 'amber',
            self::Rejected => 'red',
        };
    }
}
