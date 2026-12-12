<?php

namespace Database\Seeders;

use App\Enums\AchievementCategory;
use App\Enums\AchievementLevel;
use App\Enums\SchoolStatus;
use App\Models\AcademicYear;
use App\Models\AchievementPoint;
use App\Models\DistancePoint;
use App\Models\District;
use App\Models\School;
use Illuminate\Database\Seeder;

/**
 * Starting reference data: the kecamatan of Kutai Timur, a first school,
 * and example point tables for panitia to adjust. Each table is only
 * filled when it is still empty. Further schools and villages are
 * imported from CSV in the admin panel.
 */
class ReferenceSeeder extends Seeder
{
    public function run(): void
    {
        foreach (District::KUTAI_TIMUR as $name) {
            District::firstOrCreate(['name' => $name]);
        }

        if (School::query()->doesntExist()) {
            School::create([
                'name' => 'SMP Negeri 1 Bengalon',
                'npsn' => '30404408',
                'status' => SchoolStatus::Public,
                'district' => 'Bengalon',
                'regency' => config('spmb.regency'),
            ]);
        }

        if (AcademicYear::query()->doesntExist()) {
            AcademicYear::create([
                'name' => '2027/2028',
                'total_quota' => 280,
                'registration_starts_on' => '2027-06-23',
                'registration_ends_on' => '2027-06-25',
                'selection_starts_on' => '2027-06-26',
                'selection_ends_on' => '2027-06-30',
                'announcement_on' => '2027-07-01',
                're_registration_starts_on' => '2027-07-02',
                're_registration_ends_on' => '2027-07-05',
            ])->activate();
        }

        if (DistancePoint::query()->doesntExist()) {
            $bands = [
                [0, 1000, 100], [1001, 2000, 90], [2001, 3000, 80], [3001, 4000, 70],
                [4001, 5000, 60], [5001, 7500, 50], [7501, 10000, 40], [10001, 999999, 30],
            ];

            foreach ($bands as [$min, $max, $points]) {
                DistancePoint::create(['min_meters' => $min, 'max_meters' => $max, 'points' => $points]);
            }
        }

        if (AchievementPoint::query()->doesntExist()) {
            $firstPlacePoints = [
                AchievementLevel::School->value => 10,
                AchievementLevel::District->value => 20,
                AchievementLevel::Regency->value => 30,
                AchievementLevel::Province->value => 40,
                AchievementLevel::National->value => 50,
                AchievementLevel::International->value => 60,
            ];

            foreach (AchievementLevel::cases() as $level) {
                foreach ([AchievementCategory::Academic, AchievementCategory::NonAcademic] as $category) {
                    foreach ([1, 2, 3] as $rank) {
                        AchievementPoint::create([
                            'level' => $level,
                            'category' => $category,
                            'rank' => $rank,
                            'points' => $firstPlacePoints[$level->value] - ($rank - 1) * 2,
                        ]);
                    }
                }
            }
        }
    }
}
