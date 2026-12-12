<?php

namespace Database\Factories;

use App\Enums\PathType;
use App\Enums\RegistrationStatus;
use App\Enums\Role;
use App\Models\AcademicYear;
use App\Models\Registration;
use App\Models\School;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Registration>
 */
class RegistrationFactory extends Factory
{
    /**
     * Define the model's default state: a draft with biodata. Roles must
     * already exist (see RolePermissionSeeder).
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->withRole(Role::Applicant),
            'academic_year_id' => AcademicYear::factory(),
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Registration $registration): void {
            if ($registration->applicant()->doesntExist()) {
                $registration->applicant()->create([
                    'nisn' => fake()->unique()->numerify('##########'),
                    'name' => $registration->user->name,
                    'birth_date' => now()->subYears(12)->toDateString(),
                ]);
            }
        });
    }

    /**
     * Put the registration on a path of its academic year.
     */
    public function onPath(PathType $type): static
    {
        return $this->afterCreating(function (Registration $registration) use ($type): void {
            $registration->update([
                'admission_path_id' => $registration->academicYear->paths->firstWhere('type', $type)?->id,
            ]);
        });
    }

    public function submitted(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => RegistrationStatus::Submitted,
            'registration_number' => fake()->unique()->numerify('2027-01-####'),
            'submitted_at' => now(),
        ]);
    }

    public function verified(): static
    {
        return $this->submitted()->state(fn (array $attributes) => [
            'status' => RegistrationStatus::Verified,
            'verified_at' => now(),
        ]);
    }

    /**
     * Choose the given schools, in order of preference.
     */
    public function choosing(School ...$schools): static
    {
        return $this->afterCreating(function (Registration $registration) use ($schools): void {
            foreach (array_values($schools) as $index => $school) {
                $registration->choices()->create(['school_id' => $school->id, 'priority' => $index + 1]);
            }
        });
    }
}
