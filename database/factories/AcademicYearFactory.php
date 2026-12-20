<?php

namespace Database\Factories;

use App\Models\AcademicYear;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AcademicYear>
 */
class AcademicYearFactory extends Factory
{
    /**
     * Define the model's default state. Registration opens on 23 June of the year.
     * Years stay before 2038 because MySQL TIMESTAMP columns end on 2038-01-19.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $year = fake()->unique()->numberBetween(2027, 2036);
        $opens = now()->setDate($year, 6, 23)->startOfDay();

        return [
            'name' => $year.'/'.($year + 1),
            'total_quota' => 280,
            'registration_starts_on' => $opens,
            'registration_ends_on' => $opens->addDays(2),
            'selection_starts_on' => $opens->addDays(3),
            'selection_ends_on' => $opens->addDays(6),
            'announcement_on' => $opens->addDays(7),
            're_registration_starts_on' => $opens->addDays(8),
            're_registration_ends_on' => $opens->addDays(10),
        ];
    }

    public function active(): static
    {
        return $this->afterCreating(fn (AcademicYear $academicYear) => $academicYear->activate());
    }
}
