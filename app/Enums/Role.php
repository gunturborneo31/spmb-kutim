<?php

namespace App\Enums;

enum Role: string
{
    case SuperAdmin = 'super-admin';
    case AdminDinas = 'admin-dinas';
    case AdminSpmb = 'admin-spmb';
    case Verifier = 'verifikator';
    case Assessor = 'penilai';
    case Applicant = 'pendaftar';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::AdminDinas => 'Admin Dinas',
            self::AdminSpmb => 'Panitia Sekolah',
            self::Verifier => 'Verifikator',
            self::Assessor => 'Penilai',
            self::Applicant => 'Pendaftar',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Tim IT pengelola aplikasi. Akses penuh ke semua menu.',
            self::AdminDinas => 'Panitia SPMB tingkat kabupaten: referensi, sekolah & zonasi, seleksi, pengumuman, statistik.',
            self::AdminSpmb => 'Panitia SPMB di satu sekolah: data peserta, verifikasi, penilaian, daftar ulang.',
            self::Verifier => 'Petugas verifikasi data dan berkas peserta di sekolahnya.',
            self::Assessor => 'Guru penguji: input nilai tes dan wawancara peserta di sekolahnya.',
            self::Applicant => 'Calon peserta didik / orang tua.',
        };
    }

    /**
     * Whether this role signs in to the admin panel.
     */
    public function isStaff(): bool
    {
        return $this !== self::Applicant;
    }

    /**
     * Staff role values, for use in role middleware and queries.
     *
     * @return list<string>
     */
    public static function staffValues(): array
    {
        return array_values(array_map(
            fn (self $role): string => $role->value,
            array_filter(self::cases(), fn (self $role): bool => $role->isStaff()),
        ));
    }

    /**
     * Permissions granted when the application is first seeded.
     * Super Admin is not listed because it passes every Gate check.
     *
     * @return list<string>
     */
    public function defaultPermissions(): array
    {
        return match ($this) {
            self::SuperAdmin, self::Applicant => [],
            self::AdminDinas => Module::allPermissions(),
            self::AdminSpmb => [
                Module::Dashboard->permission(Ability::View),
                Module::Reference->permission(Ability::View),
                Module::School->permission(Ability::View),
                ...array_map(fn (Ability $ability): string => Module::Applicant->permission($ability), Module::Applicant->abilities()),
                ...array_map(fn (Ability $ability): string => Module::Verification->permission($ability), Module::Verification->abilities()),
                ...array_map(fn (Ability $ability): string => Module::Assessment->permission($ability), Module::Assessment->abilities()),
                Module::Selection->permission(Ability::View),
                Module::Selection->permission(Ability::Update),
                Module::Selection->permission(Ability::Export),
                Module::Announcement->permission(Ability::View),
                Module::Statistic->permission(Ability::View),
                Module::Statistic->permission(Ability::Export),
                Module::Setting->permission(Ability::View),
                Module::Setting->permission(Ability::Update),
            ],
            self::Verifier => [
                Module::Dashboard->permission(Ability::View),
                Module::Applicant->permission(Ability::View),
                Module::Verification->permission(Ability::View),
                Module::Verification->permission(Ability::Update),
            ],
            self::Assessor => [
                Module::Dashboard->permission(Ability::View),
                Module::Applicant->permission(Ability::View),
                Module::Assessment->permission(Ability::View),
                Module::Assessment->permission(Ability::Update),
            ],
        };
    }
}
