<?php

namespace App\Enums;

/**
 * Steps of the applicant form wizard, in order.
 */
enum RegistrationStep: string
{
    case Path = 'jalur';
    case Registration = 'registrasi';
    case Personal = 'data-pribadi';
    case Guardians = 'orang-tua';
    case Contact = 'kontak';
    case Schools = 'sekolah';
    case Periodic = 'data-periodik';
    case Grades = 'nilai';
    case Achievements = 'prestasi';
    case Documents = 'berkas';
    case Summary = 'ringkasan';

    public function label(): string
    {
        return match ($this) {
            self::Path => 'Pilih jalur',
            self::Registration => 'Data registrasi',
            self::Personal => 'Data pribadi',
            self::Guardians => 'Orang tua/wali',
            self::Contact => 'Alamat & kontak',
            self::Schools => 'Pilih sekolah',
            self::Periodic => 'Data periodik',
            self::Grades => 'Nilai rapor',
            self::Achievements => 'Prestasi',
            self::Documents => 'Berkas',
            self::Summary => 'Ringkasan',
        };
    }

    /**
     * Livewire component that renders this step.
     */
    public function component(): string
    {
        return 'registration.step-'.$this->value;
    }
}
