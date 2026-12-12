<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([RolePermissionSeeder::class, ReferenceSeeder::class]);

        $superAdmin = User::firstOrCreate(
            ['email' => 'admin@spmb.test'],
            [
                'name' => 'Super Admin',
                'username' => 'admin',
                'password' => 'password',
                'email_verified_at' => now(),
            ],
        );

        $superAdmin->syncRoles([Role::SuperAdmin->value]);

        if (app()->isLocal()) {
            $this->call(DemoAccountSeeder::class);
        }
    }
}
