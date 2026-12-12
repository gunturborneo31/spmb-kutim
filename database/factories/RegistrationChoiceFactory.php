<?php

namespace Database\Factories;

use App\Models\Registration;
use App\Models\RegistrationChoice;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RegistrationChoice>
 */
class RegistrationChoiceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'registration_id' => Registration::factory(),
            'school_id' => School::factory(),
            'priority' => 1,
        ];
    }
}
