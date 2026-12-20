<?php

namespace App\Enums;

/**
 * Files an applicant uploads. Achievement certificates are uploaded per
 * achievement instead (see RegistrationAchievement).
 */
enum DocumentType: string
{
    case FamilyCard = 'kartu_keluarga';
    case BirthCertificate = 'akta_kelahiran';
    case Photo = 'pas_foto';
    case GraduationCertificate = 'ijazah_skl';
    case Report = 'rapor';
    case SocialAidCard = 'kartu_bantuan';
    case TransferLetter = 'surat_pindah_tugas';
    case DomicileLetter = 'surat_domisili';

    public function label(): string
    {
        return match ($this) {
            self::FamilyCard => 'Kartu Keluarga',
            self::BirthCertificate => 'Akta kelahiran',
            self::Photo => 'Pas foto 3×4',
            self::GraduationCertificate => 'Ijazah / Surat Keterangan Lulus',
            self::Report => 'Rapor semester 1–5',
            self::SocialAidCard => 'Kartu KIP / PKH / KKS',
            self::TransferLetter => 'Surat penugasan pindah tugas orang tua',
            self::DomicileLetter => 'Surat keterangan domisili',
        };
    }

    public function hint(): string
    {
        return match ($this) {
            self::FamilyCard => 'Seluruh halaman KK terlihat, termasuk tanggal terbit dan tanda tangan. Diterbitkan paling lambat 1 tahun sebelum pendaftaran.',
            self::BirthCertificate => 'Halaman yang memuat nama dan tanggal lahir anak.',
            self::Photo => 'Latar merah atau biru, wajah terlihat jelas.',
            self::GraduationCertificate => 'Boleh menyusul jika belum terbit.',
            self::Report => 'Gabungkan halaman nilai semester 1–5 dalam satu PDF.',
            self::SocialAidCard => 'Wajib untuk jalur Afirmasi.',
            self::TransferLetter => 'Wajib untuk jalur Perpindahan.',
            self::DomicileLetter => 'Hanya jika alamat KK berbeda dengan tempat tinggal.',
        };
    }

    /**
     * Documents shown on the upload step for a path.
     *
     * @return list<self>
     */
    public static function forPath(PathType $path): array
    {
        $documents = [self::FamilyCard, self::BirthCertificate, self::Photo, self::GraduationCertificate, self::Report];

        return match ($path) {
            PathType::Domicile => [...$documents, self::DomicileLetter],
            PathType::Affirmation => [...$documents, self::SocialAidCard],
            PathType::Transfer => [...$documents, self::TransferLetter],
            PathType::Achievement => $documents,
        };
    }

    /**
     * Documents that must be uploaded before the form can be submitted.
     *
     * @return list<self>
     */
    public static function requiredFor(PathType $path): array
    {
        $required = [self::FamilyCard, self::BirthCertificate, self::Photo, self::Report];

        return match ($path) {
            PathType::Affirmation => [...$required, self::SocialAidCard],
            PathType::Transfer => [...$required, self::TransferLetter],
            default => $required,
        };
    }
}
