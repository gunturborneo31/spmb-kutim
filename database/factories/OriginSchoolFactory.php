<?php

namespace Database\Factories;

use App\Enums\SchoolStatus;
use App\Models\OriginSchool;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OriginSchool>
 */
class OriginSchoolFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'npsn' => fake()->unique()->numerify('304#####'),
            'name' => 'SD Negeri '.fake()->unique()->numberBetween(1, 999).' Bengalon',
            'status' => SchoolStatus::Public,
            'district' => 'Bengalon',
            'address' => fake()->streetAddress(),
        ];
    }
}
