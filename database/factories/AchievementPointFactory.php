<?php

namespace Database\Factories;

use App\Enums\AchievementCategory;
use App\Enums\AchievementLevel;
use App\Models\AchievementPoint;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AchievementPoint>
 */
class AchievementPointFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'level' => AchievementLevel::Regency,
            'category' => AchievementCategory::Academic,
            'rank' => 1,
            'points' => 50,
        ];
    }
}
