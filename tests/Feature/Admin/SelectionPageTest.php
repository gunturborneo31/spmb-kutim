<?php

use App\Enums\PathType;
use App\Enums\Role;
use App\Models\AcademicYear;
use App\Models\Registration;
use App\Models\School;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->academicYear = AcademicYear::factory()->active()->create();
    $this->school = School::factory()->create();
});

test('regency staff run selection and publish the results', function () {
    $registration = Registration::factory()->for($this->academicYear)->verified()->onPath(PathType::Domicile)->choosing($this->school)->create();
    $this->actingAs(User::factory()->withRole(Role::AdminDinas)->create());

    Livewire::test('pages::admin.selection')
        ->call('runSelection')
        ->call('publish');

    expect($registration->refresh()->accepted_school_id)->toBe($this->school->id)
        ->and($this->academicYear->refresh()->results_published_at)->not->toBeNull();
});

test('selection does not run again while results are published', function () {
    $this->academicYear->forceFill(['selection_ran_at' => now(), 'results_published_at' => now()])->save();
    Registration::factory()->for($this->academicYear)->verified()->onPath(PathType::Domicile)->choosing($this->school)->create();
    $this->actingAs(User::factory()->withRole(Role::AdminDinas)->create());

    Livewire::test('pages::admin.selection')->call('runSelection');

    expect($this->academicYear->refresh()->selection_ran_at->isToday())->toBeTrue()
        ->and(Registration::query()->whereNotNull('accepted_school_id')->exists())->toBeFalse();
});

test('school staff can not run selection or publish results', function () {
    $this->actingAs(User::factory()->withRole(Role::AdminSpmb)->create(['school_id' => $this->school->id]));

    Livewire::test('pages::admin.selection')->call('runSelection')->assertForbidden();
    Livewire::test('pages::admin.selection')->call('publish')->assertForbidden();
});

test('the accepting school records re-registration and withdrawal', function () {
    $registration = Registration::factory()->for($this->academicYear)->verified()->onPath(PathType::Domicile)->choosing($this->school)->create();
    $registration->forceFill(['accepted_school_id' => $this->school->id])->save();
    $this->actingAs(User::factory()->withRole(Role::AdminSpmb)->create(['school_id' => $this->school->id]));

    Livewire::test('pages::admin.selection')->call('markReRegistered', $registration->id);

    expect($registration->refresh()->re_registered_at)->not->toBeNull();

    Livewire::test('pages::admin.selection')->call('markWithdrawn', $registration->id);

    expect($registration->refresh()->withdrawn_at)->not->toBeNull()
        ->and($registration->re_registered_at)->toBeNull()
        ->and($registration->isAccepted())->toBeFalse();
});

test('another school can not record re-registration', function () {
    $registration = Registration::factory()->for($this->academicYear)->verified()->choosing($this->school)->create();
    $registration->forceFill(['accepted_school_id' => $this->school->id])->save();
    $this->actingAs(User::factory()->withRole(Role::AdminSpmb)->create(['school_id' => School::factory()->create()->id]));

    Livewire::test('pages::admin.selection')
        ->call('markReRegistered', $registration->id)
        ->assertForbidden();
});
