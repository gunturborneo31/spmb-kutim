<?php

namespace App\Enums;

enum Ability: string
{
    case View = 'lihat';
    case Create = 'tambah';
    case Update = 'ubah';
    case Delete = 'hapus';
    case Export = 'ekspor';

    public function label(): string
    {
        return match ($this) {
            self::View => 'Lihat',
            self::Create => 'Tambah',
            self::Update => 'Ubah',
            self::Delete => 'Hapus',
            self::Export => 'Ekspor',
        };
    }
}
