<?php

namespace Database\Factories;

use App\Enums\SchoolStatus;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<School>
 */
class SchoolFactory extends Factory
{
    /**
     * Define the model's default state. Coordinates are around Sangatta.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'SMP Negeri '.fake()->unique()->numberBetween(1, 999).' Kutai Timur',
            'npsn' => fake()->unique()->numerify('304#####'),
            'status' => SchoolStatus::Public,
            'district' => 'Sangatta Utara',
            'regency' => 'Kutai Timur',
            'latitude' => fake()->randomFloat(7, 0.45, 0.55),
            'longitude' => fake()->randomFloat(7, 117.50, 117.60),
            'capacity' => 100,
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => ['is_active' => false]);
    }

    public function at(float $latitude, float $longitude): static
    {
        return $this->state(fn (array $attributes) => ['latitude' => $latitude, 'longitude' => $longitude]);
    }
}
