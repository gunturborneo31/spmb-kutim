<?php

use App\Enums\Role;
use App\Models\School;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

test('super admin creates a staff user with a role and a school', function () {
    $this->actingAs(User::factory()->withRole(Role::SuperAdmin)->create());
    $school = School::factory()->create();

    Livewire::test('pages::admin.users')
        ->call('create')
        ->set('name', 'Siti Verifikasi')
        ->set('username', 'siti')
        ->set('email', 'siti@example.com')
        ->set('phone', '081234567890')
        ->set('role', Role::Verifier->value)
        ->set('school_id', (string) $school->id)
        ->set('password', 'rahasia-123')
        ->call('save')
        ->assertHasNoErrors();

    $user = User::firstWhere('email', 'siti@example.com');

    expect($user)->not->toBeNull()
        ->and($user->hasRole(Role::Verifier->value))->toBeTrue()
        ->and($user->school_id)->toBe($school->id)
        ->and(Hash::check('rahasia-123', $user->password))->toBeTrue();
});

test('a new user needs a name, role and password but no email', function () {
    $this->actingAs(User::factory()->withRole(Role::SuperAdmin)->create());

    Livewire::test('pages::admin.users')
        ->call('create')
        ->call('save')
        ->assertHasErrors(['name' => 'required', 'role' => 'required', 'password' => 'required'])
        ->assertHasNoErrors('email');
});

test('school roles must be linked to a school', function () {
    $this->actingAs(User::factory()->withRole(Role::SuperAdmin)->create());

    Livewire::test('pages::admin.users')
        ->call('create')
        ->set('name', 'Tanpa Sekolah')
        ->set('role', Role::AdminSpmb->value)
        ->set('password', 'rahasia-123')
        ->call('save')
        ->assertHasErrors('school_id');

    expect(User::firstWhere('name', 'Tanpa Sekolah'))->toBeNull();
});

test('regency roles are saved without a school', function () {
    $this->actingAs(User::factory()->withRole(Role::SuperAdmin)->create());

    Livewire::test('pages::admin.users')
        ->call('create')
        ->set('name', 'Admin Dinas')
        ->set('role', Role::AdminDinas->value)
        ->set('school_id', (string) School::factory()->create()->id)
        ->set('password', 'rahasia-123')
        ->call('save')
        ->assertHasNoErrors();

    expect(User::firstWhere('name', 'Admin Dinas')->school_id)->toBeNull();
});

test('the email of another user is rejected', function () {
    $this->actingAs(User::factory()->withRole(Role::SuperAdmin)->create());
    $existing = User::factory()->create();

    Livewire::test('pages::admin.users')
        ->call('create')
        ->set('name', 'Duplikat')
        ->set('email', $existing->email)
        ->set('role', Role::Assessor->value)
        ->set('password', 'rahasia-123')
        ->call('save')
        ->assertHasErrors(['email' => 'unique']);
});

test('editing a user keeps the password when left empty and logs the role change', function () {
    $this->actingAs(User::factory()->withRole(Role::SuperAdmin)->create());
    $user = User::factory()->withRole(Role::Verifier)->create(['school_id' => School::factory()->create()->id]);
    $originalPassword = $user->password;

    Livewire::test('pages::admin.users')
        ->call('edit', $user->id)
        ->assertSet('role', Role::Verifier->value)
        ->set('role', Role::Assessor->value)
        ->call('save')
        ->assertHasNoErrors();

    $user->refresh();

    expect($user->hasRole(Role::Assessor->value))->toBeTrue()
        ->and($user->hasRole(Role::Verifier->value))->toBeFalse()
        ->and($user->password)->toBe($originalPassword);

    $activity = Activity::query()->where('event', 'role_changed')->sole();

    expect($activity->subject->is($user))->toBeTrue()
        ->and($activity->properties->only(['old', 'new'])->all())->toEqual([
            'old' => Role::Verifier->value,
            'new' => Role::Assessor->value,
        ]);
});

test('only super admin can hand out the super admin role', function () {
    $admin = User::factory()->withRole(Role::AdminSpmb)->create();
    $admin->givePermissionTo(['pengguna.lihat', 'pengguna.tambah']);
    $this->actingAs($admin);

    Livewire::test('pages::admin.users')
        ->call('create')
        ->set('name', 'Penyusup')
        ->set('email', 'penyusup@example.com')
        ->set('role', Role::SuperAdmin->value)
        ->set('password', 'rahasia-123')
        ->call('save')
        ->assertHasErrors(['role' => 'in']);

    expect(User::firstWhere('email', 'penyusup@example.com'))->toBeNull();
});

test('a user without the add permission can not create users', function () {
    $verifier = User::factory()->withRole(Role::Verifier)->create();
    $verifier->givePermissionTo('pengguna.lihat');
    $this->actingAs($verifier);

    Livewire::test('pages::admin.users')
        ->call('create')
        ->assertForbidden();
});

test('a non super admin can not edit a super admin account', function () {
    $admin = User::factory()->withRole(Role::AdminSpmb)->create();
    $admin->givePermissionTo(['pengguna.lihat', 'pengguna.ubah']);
    $superAdmin = User::factory()->withRole(Role::SuperAdmin)->create();
    $this->actingAs($admin);

    Livewire::test('pages::admin.users')
        ->call('toggleActive', $superAdmin->id)
        ->assertForbidden();

    expect($superAdmin->refresh()->is_active)->toBeTrue();
});

test('deactivating a user is recorded in the audit log', function () {
    $this->actingAs(User::factory()->withRole(Role::SuperAdmin)->create());
    $user = User::factory()->withRole(Role::Assessor)->create();

    Livewire::test('pages::admin.users')->call('toggleActive', $user->id);

    expect($user->refresh()->is_active)->toBeFalse();

    $activity = Activity::query()->where('event', 'updated')->whereMorphedTo('subject', $user)->sole();

    expect($activity->attribute_changes->get('old'))->toBe(['is_active' => true])
        ->and($activity->attribute_changes->get('attributes'))->toBe(['is_active' => false])
        ->and($activity->properties->get('ip'))->toBe('127.0.0.1');
});

test('users can not deactivate their own account', function () {
    $superAdmin = User::factory()->withRole(Role::SuperAdmin)->create();
    $this->actingAs($superAdmin);

    Livewire::test('pages::admin.users')->call('toggleActive', $superAdmin->id);

    expect($superAdmin->refresh()->is_active)->toBeTrue();
});

test('the list can be filtered by role', function () {
    $this->actingAs(User::factory()->withRole(Role::SuperAdmin)->create());
    $verifier = User::factory()->withRole(Role::Verifier)->create();
    $applicant = User::factory()->withRole(Role::Applicant)->create();

    Livewire::test('pages::admin.users')
        ->set('roleFilter', Role::Verifier->value)
        ->assertSee($verifier->email)
        ->assertDontSee($applicant->email);
});
