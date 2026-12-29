<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\CreatesNewUsers;

/**
 * Creates an applicant account. Staff accounts are made from the admin panel.
 */
class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            ...$this->profileRules(),
            'nisn' => ['required', 'digits:10', Rule::unique(User::class)],
            'birth_date' => ['required', 'date', 'before:today', 'after:'.now()->subYears(20)->toDateString()],
            'phone' => ['required', 'string', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'],
            'password' => $this->passwordRules(forApplicant: true),
        ], [
            'nisn.unique' => __('NISN ini sudah terdaftar. Silakan masuk dengan akun yang sudah ada.'),
            'phone.regex' => __('Nomor HP harus diawali 08 dan berisi 10–14 angka.'),
        ], [
            'nisn' => 'NISN',
            'birth_date' => __('tanggal lahir'),
            'phone' => __('nomor HP'),
        ])->validate();

        $user = User::create([
            'name' => $input['name'],
            'nisn' => $input['nisn'],
            'birth_date' => $input['birth_date'],
            'phone' => $input['phone'],
            'email' => filled($input['email'] ?? null) ? $input['email'] : null,
            'password' => $input['password'],
        ]);

        $user->assignRole(Role::Applicant->value);

        return $user;
    }
}
