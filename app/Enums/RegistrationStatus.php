<?php

namespace App\Enums;

enum RegistrationStatus: string
{
    case Draft = 'draf';
    case Submitted = 'terkirim';
    case NeedsRevision = 'perlu_perbaikan';
    case Verified = 'terverifikasi';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Submitted => 'Terkirim',
            self::NeedsRevision => 'Perlu perbaikan',
            self::Verified => 'Terverifikasi',
        };
    }

    /**
     * Flux badge color.
     */
    public function color(): string
    {
        return match ($this) {
            self::Draft => 'zinc',
            self::Submitted => 'sky',
            self::NeedsRevision => 'amber',
            self::Verified => 'green',
        };
    }
}
