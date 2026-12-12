<?php

use App\Enums\Role;
use App\Models\User;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('users are sent to the home page of their role', function (Role $role, string $expectedRoute) {
    $user = User::factory()->withRole($role)->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertRedirect(route($expectedRoute));
})->with([
    'super admin' => [Role::SuperAdmin, 'admin.dashboard'],
    'admin spmb' => [Role::AdminSpmb, 'admin.dashboard'],
    'verifikator' => [Role::Verifier, 'admin.dashboard'],
    'penilai' => [Role::Assessor, 'admin.dashboard'],
    'pendaftar' => [Role::Applicant, 'pendaftar.beranda'],
]);

test('staff can visit the admin dashboard', function () {
    $user = User::factory()->withRole(Role::Verifier)->create();

    $this->actingAs($user)
        ->get(route('admin.dashboard'))
        ->assertOk();
});
