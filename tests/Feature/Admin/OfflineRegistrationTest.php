<?php

use App\Enums\RegistrationChannel;
use App\Enums\Role;
use App\Models\AcademicYear;
use App\Models\School;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

test('posko staff make an offline applicant account that signs in with the NISN', function () {
    $academicYear = AcademicYear::factory()->active()->create();
    $this->travelTo($academicYear->registration_starts_on);
    $this->actingAs(User::factory()->withRole(Role::AdminSpmb)->create(['school_id' => School::factory()->create()->id]));

    $component = Livewire::test('pages::admin.registrations.offline')
        ->set('nisn', '0123456789')
        ->set('name', 'Budi Santoso')
        ->set('birth_date', now()->subYears(12)->toDateString())
        ->call('save')
        ->assertHasNoErrors();

    $user = User::firstWhere('nisn', '0123456789');
    $password = $component->get('created')['password'];

    expect($user->hasRole(Role::Applicant->value))->toBeTrue()
        ->and($user->email)->toBeNull()
        ->and(Hash::check($password, $user->password))->toBeTrue()
        ->and($user->currentRegistration()->channel)->toBe(RegistrationChannel::Offline);
});

test('an NISN that already has an account is refused', function () {
    $academicYear = AcademicYear::factory()->active()->create();
    $this->travelTo($academicYear->registration_starts_on);
    User::factory()->create(['nisn' => '0123456789']);
    $this->actingAs(User::factory()->withRole(Role::AdminDinas)->create());

    Livewire::test('pages::admin.registrations.offline')
        ->set('nisn', '0123456789')
        ->set('name', 'Duplikat')
        ->set('birth_date', now()->subYears(12)->toDateString())
        ->call('save')
        ->assertHasErrors(['nisn' => 'unique']);
});

test('verifiers can not make offline accounts', function () {
    $this->actingAs(User::factory()->withRole(Role::Verifier)->create(['school_id' => School::factory()->create()->id]))
        ->get(route('admin.registrations.offline'))
        ->assertForbidden();
});
