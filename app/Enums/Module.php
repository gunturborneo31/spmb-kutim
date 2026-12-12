<?php

namespace App\Enums;

/**
 * Admin panel modules. Each module combined with an {@see Ability}
 * forms a permission name such as "peserta.lihat".
 */
enum Module: string
{
    case Dashboard = 'dashboard';
    case Reference = 'referensi';
    case School = 'sekolah';
    case Applicant = 'peserta';
    case Verification = 'verifikasi';
    case Assessment = 'penilaian';
    case Selection = 'seleksi';
    case Announcement = 'pengumuman';
    case Statistic = 'statistik';
    case AuditLog = 'log';
    case Setting = 'pengaturan';
    case User = 'pengguna';

    public function label(): string
    {
        return match ($this) {
            self::Dashboard => 'Dashboard',
            self::Reference => 'Referensi',
            self::School => 'Sekolah & Zonasi',
            self::Applicant => 'Data Peserta',
            self::Verification => 'Verifikasi',
            self::Assessment => 'Penilaian',
            self::Selection => 'Seleksi & Hasil',
            self::Announcement => 'Pengumuman',
            self::Statistic => 'Statistik',
            self::AuditLog => 'Log Aktivitas',
            self::Setting => 'Pengaturan',
            self::User => 'Manajemen User',
        };
    }

    /**
     * The abilities that make sense for this module.
     *
     * @return list<Ability>
     */
    public function abilities(): array
    {
        return match ($this) {
            self::Dashboard => [Ability::View],
            self::Statistic => [Ability::View, Ability::Export],
            self::AuditLog => [Ability::View, Ability::Export],
            self::Verification, self::Assessment => [Ability::View, Ability::Update, Ability::Export],
            self::Setting => [Ability::View, Ability::Update],
            default => Ability::cases(),
        };
    }

    public function permission(Ability $ability): string
    {
        return $this->value.'.'.$ability->value;
    }

    /**
     * Every permission name known to the application.
     *
     * @return list<string>
     */
    public static function allPermissions(): array
    {
        $permissions = [];

        foreach (self::cases() as $module) {
            foreach ($module->abilities() as $ability) {
                $permissions[] = $module->permission($ability);
            }
        }

        return $permissions;
    }
}
