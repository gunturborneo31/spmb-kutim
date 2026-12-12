<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\School;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Sign-in accounts for trying every role locally, all with the password
 * "password". School staff belong to the first school. Only seeded in the
 * local environment.
 */
class DemoAccountSeeder extends Seeder
{
    public function run(): void
    {
        $school = School::query()->orderBy('id')->firstOrFail();

        $staff = [
            ['username' => 'dinas', 'name' => 'Admin Dinas', 'role' => Role::AdminDinas, 'school_id' => null],
            ['username' => 'panitia', 'name' => 'Panitia '.$school->name, 'role' => Role::AdminSpmb, 'school_id' => $school->id],
            ['username' => 'verifikator', 'name' => 'Verifikator '.$school->name, 'role' => Role::Verifier, 'school_id' => $school->id],
            ['username' => 'penilai', 'name' => 'Penilai '.$school->name, 'role' => Role::Assessor, 'school_id' => $school->id],
        ];

        foreach ($staff as $account) {
            User::firstOrCreate(
                ['username' => $account['username']],
                ['name' => $account['name'], 'school_id' => $account['school_id'], 'password' => 'password'],
            )->syncRoles([$account['role']->value]);
        }

        User::firstOrCreate(
            ['nisn' => '0123456789'],
            ['name' => 'Siswa Contoh', 'birth_date' => '2014-05-17', 'phone' => '081234567890', 'password' => 'password'],
        )->syncRoles([Role::Applicant->value]);
    }
}
