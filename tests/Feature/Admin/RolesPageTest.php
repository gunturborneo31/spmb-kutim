<?php

use App\Enums\Role;
use App\Models\User;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

test('super admin grants a permission to a role', function () {
    $this->actingAs(User::factory()->withRole(Role::SuperAdmin)->create());
    $verifier = User::factory()->withRole(Role::Verifier)->create();

    expect($verifier->can('log.lihat'))->toBeFalse();

    $component = Livewire::test('pages::admin.roles');
    $grants = $component->get('grants');
    $grants[Role::Verifier->value][] = 'log.lihat';

    $component->set('grants', $grants)->call('save');

    expect($verifier->fresh()->can('log.lihat'))->toBeTrue();

    $activity = Activity::query()->where('event', 'permissions_changed')->sole();

    expect($activity->properties->get('added'))->toBe(['log.lihat'])
        ->and($activity->properties->get('removed'))->toBe([]);
});

test('unknown permission names are ignored', function () {
    $this->actingAs(User::factory()->withRole(Role::SuperAdmin)->create());

    $component = Livewire::test('pages::admin.roles');
    $grants = $component->get('grants');
    $grants[Role::Assessor->value][] = 'bukan.izin';

    $component->set('grants', $grants)->call('save');

    expect(User::factory()->withRole(Role::Assessor)->create()->getAllPermissions()->pluck('name'))
        ->not->toContain('bukan.izin');
});

test('saving requires the update permission', function () {
    $admin = User::factory()->withRole(Role::AdminSpmb)->create();
    $admin->givePermissionTo('pengguna.lihat');
    $this->actingAs($admin);

    Livewire::test('pages::admin.roles')
        ->call('save')
        ->assertForbidden();
});
