<?php

namespace App\Enums;

/**
 * The four SPMB admission paths.
 */
enum PathType: string
{
    case Domicile = 'domisili';
    case Affirmation = 'afirmasi';
    case Transfer = 'perpindahan';
    case Achievement = 'prestasi';

    public function label(): string
    {
        return match ($this) {
            self::Domicile => 'Domisili',
            self::Affirmation => 'Afirmasi',
            self::Transfer => 'Perpindahan',
            self::Achievement => 'Prestasi',
        };
    }

    /**
     * Who the path is for, in plain words for parents.
     */
    public function description(): string
    {
        return match ($this) {
            self::Domicile => 'Untuk semua calon siswa. Diutamakan yang tinggal di desa zona sekolah atau paling dekat dengan sekolah.',
            self::Affirmation => 'Untuk siswa dari keluarga kurang mampu yang memiliki kartu KIP, PKH, atau KKS.',
            self::Transfer => 'Untuk siswa yang orang tua/walinya pindah tugas kerja, dibuktikan dengan surat penugasan.',
            self::Achievement => 'Untuk siswa dengan nilai rapor tinggi atau sertifikat juara lomba akademik maupun non-akademik.',
        };
    }

    /**
     * Tailwind background class for badges and dots (see resources/css/app.css).
     */
    public function colorClass(): string
    {
        return match ($this) {
            self::Domicile => 'bg-jalur-domisili',
            self::Affirmation => 'bg-jalur-afirmasi',
            self::Transfer => 'bg-jalur-perpindahan',
            self::Achievement => 'bg-jalur-prestasi',
        };
    }

    /**
     * Starting quota share, in percent, for a new academic year.
     * Panitia adjusts these on the Jalur page.
     */
    public function defaultPercentage(): int
    {
        return match ($this) {
            self::Domicile => 40,
            self::Affirmation => 20,
            self::Transfer => 5,
            self::Achievement => 35,
        };
    }

    /**
     * Starting score weights, in percent, for a new academic year.
     * Panitia adjusts these on the Bobot page.
     *
     * @return array{weight_distance: int, weight_grade: int, weight_achievement: int, weight_test: int, weight_interview: int}
     */
    public function defaultWeights(): array
    {
        return match ($this) {
            self::Domicile, self::Transfer => ['weight_distance' => 100, 'weight_grade' => 0, 'weight_achievement' => 0, 'weight_test' => 0, 'weight_interview' => 0],
            self::Affirmation => ['weight_distance' => 50, 'weight_grade' => 50, 'weight_achievement' => 0, 'weight_test' => 0, 'weight_interview' => 0],
            self::Achievement => ['weight_distance' => 0, 'weight_grade' => 50, 'weight_achievement' => 50, 'weight_test' => 0, 'weight_interview' => 0],
        };
    }
}
