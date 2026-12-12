<?php

namespace Database\Factories;

use App\Models\DistancePoint;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DistancePoint>
 */
class DistancePointFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'min_meters' => 0,
            'max_meters' => 1000,
            'points' => 100,
        ];
    }
}
