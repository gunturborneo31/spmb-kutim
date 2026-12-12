<?php

use App\Enums\Module;
use App\Enums\Role;
use App\Models\User;

test('pendaftar can not open the admin panel', function () {
    $user = User::factory()->withRole(Role::Applicant)->create();

    $this->actingAs($user)
        ->get(route('admin.dashboard'))
        ->assertForbidden();
});

test('staff can not open the pendaftar area', function () {
    $user = User::factory()->withRole(Role::AdminSpmb)->create();

    $this->actingAs($user)
        ->get(route('pendaftar.beranda'))
        ->assertForbidden();
});

test('users without a role can not open either area', function (string $routeName) {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route($routeName))
        ->assertForbidden();
})->with(['admin.dashboard', 'pendaftar.beranda']);

test('admin pages require their permission', function (Role $role, string $routeName, bool $allowed) {
    $user = User::factory()->withRole($role)->create();

    $response = $this->actingAs($user)->get(route($routeName));

    $allowed ? $response->assertOk() : $response->assertForbidden();
})->with([
    'super admin opens users' => [Role::SuperAdmin, 'admin.users', true],
    'super admin opens roles' => [Role::SuperAdmin, 'admin.roles', true],
    'super admin opens audit log' => [Role::SuperAdmin, 'admin.audit-log', true],
    'admin dinas opens users' => [Role::AdminDinas, 'admin.users', true],
    'admin dinas opens schools' => [Role::AdminDinas, 'admin.schools', true],
    'admin dinas opens selection' => [Role::AdminDinas, 'admin.selection', true],
    'admin dinas opens regions' => [Role::AdminDinas, 'admin.reference.regions', true],
    'panitia sekolah is refused users' => [Role::AdminSpmb, 'admin.users', false],
    'panitia sekolah is refused roles' => [Role::AdminSpmb, 'admin.roles', false],
    'panitia sekolah is refused audit log' => [Role::AdminSpmb, 'admin.audit-log', false],
    'panitia sekolah opens registrations' => [Role::AdminSpmb, 'admin.registrations', true],
    'panitia sekolah opens statistics' => [Role::AdminSpmb, 'admin.statistics', true],
    'verifikator opens registrations' => [Role::Verifier, 'admin.registrations', true],
    'verifikator is refused selection' => [Role::Verifier, 'admin.selection', false],
    'verifikator is refused audit log' => [Role::Verifier, 'admin.audit-log', false],
    'penilai is refused users' => [Role::Assessor, 'admin.users', false],
]);

test('super admin passes every permission check', function () {
    $user = User::factory()->withRole(Role::SuperAdmin)->create();

    foreach (Module::allPermissions() as $permission) {
        expect($user->can($permission))->toBeTrue("Super Admin should have {$permission}");
    }
});

test('seeded roles get their default permissions', function (Role $role) {
    $user = User::factory()->withRole($role)->create();

    foreach (Module::allPermissions() as $permission) {
        expect($user->can($permission))->toBe(
            in_array($permission, $role->defaultPermissions(), true),
            "{$role->label()} permission {$permission}",
        );
    }
})->with([Role::AdminDinas, Role::AdminSpmb, Role::Verifier, Role::Assessor, Role::Applicant]);
