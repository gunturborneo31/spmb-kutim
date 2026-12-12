<?php

namespace App\Enums;

/**
 * Where an academic year's SPMB schedule stands on a given date.
 */
enum AdmissionStage: string
{
    case NotStarted = 'belum-dibuka';
    case Registration = 'pendaftaran';
    case Selection = 'seleksi';
    case WaitingAnnouncement = 'menunggu-pengumuman';
    case Announcement = 'pengumuman';
    case ReRegistration = 'daftar-ulang';
    case Finished = 'selesai';

    public function label(): string
    {
        return match ($this) {
            self::NotStarted => 'Belum dibuka',
            self::Registration => 'Pendaftaran dibuka',
            self::Selection => 'Masa seleksi',
            self::WaitingAnnouncement => 'Menunggu pengumuman',
            self::Announcement => 'Pengumuman',
            self::ReRegistration => 'Daftar ulang',
            self::Finished => 'Selesai',
        };
    }
}
