<?php

use App\Enums\Role;
use App\Models\School;
use App\Models\User;
use App\Models\Village;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

test('regency staff save a school with its logo, capacity and zone', function () {
    Storage::fake('local');
    $this->actingAs(User::factory()->withRole(Role::AdminDinas)->create());
    $school = School::factory()->create(['npsn' => '30404408']);
    $village = Village::factory()->create();

    Livewire::test('pages::admin.settings.school-profile', ['school' => $school])
        ->assertSet('npsn', '30404408')
        ->set('principal_name', 'Drs. Contoh Kepala')
        ->set('principal_nip', '197001012000031001')
        ->set('capacity', '128')
        ->set('zone_radius_meters', '3000')
        ->set('zoneVillageIds', [(string) $village->id])
        ->set('images.logo_path', UploadedFile::fake()->image('logo.png'))
        ->call('save')
        ->assertHasNoErrors();

    $school->refresh();

    expect($school->principal_name)->toBe('Drs. Contoh Kepala')
        ->and($school->capacity)->toBe(128)
        ->and($school->zone_radius_meters)->toBe(3000)
        ->and($school->zoneVillages->modelKeys())->toBe([$village->id])
        ->and($school->logo_path)->not->toBeNull();

    Storage::disk('local')->assertExists($school->logo_path);
});

test('latitude and longitude must be given together', function () {
    $this->actingAs(User::factory()->withRole(Role::AdminDinas)->create());

    Livewire::test('pages::admin.settings.school-profile', ['school' => School::factory()->create()])
        ->set('latitude', '0.4925')
        ->set('longitude', '')
        ->call('save')
        ->assertHasErrors(['longitude' => 'required_with']);
});

test('school staff edit their own school', function () {
    $school = School::factory()->create();
    $this->actingAs(User::factory()->withRole(Role::AdminSpmb)->create(['school_id' => $school->id]));

    $this->get(route('admin.settings.school'))->assertOk()->assertSee($school->name);

    Livewire::test('pages::admin.settings.school-profile')
        ->set('capacity', '64')
        ->call('save')
        ->assertHasNoErrors();

    expect($school->refresh()->capacity)->toBe(64);
});

test('school staff can not open another school', function () {
    $this->actingAs(User::factory()->withRole(Role::AdminSpmb)->create(['school_id' => School::factory()->create()->id]));

    $this->get(route('admin.settings.school', ['school' => School::factory()->create()]))->assertForbidden();
});

test('regency staff without a chosen school are sent to the school list', function () {
    $this->actingAs(User::factory()->withRole(Role::AdminDinas)->create());

    $this->get(route('admin.settings.school'))->assertRedirect(route('admin.schools'));
});

test('verifikator can not open school settings', function () {
    $school = School::factory()->create();

    $this->actingAs(User::factory()->withRole(Role::Verifier)->create(['school_id' => $school->id]))
        ->get(route('admin.settings.school'))
        ->assertForbidden();
});

test('the logo is public but the stamp needs the settings permission for that school', function () {
    Storage::fake('local');
    $school = School::factory()->create();
    $school->forceFill([
        'logo_path' => UploadedFile::fake()->image('logo.png')->store('sekolah', 'local'),
        'stamp_path' => UploadedFile::fake()->image('stempel.png')->store('sekolah', 'local'),
    ])->save();

    $this->get(route('school-image', ['school' => $school, 'image' => 'logo_path']))->assertOk();
    $this->get(route('school-image', ['school' => $school, 'image' => 'stamp_path']))->assertForbidden();

    $this->actingAs(User::factory()->withRole(Role::AdminSpmb)->create(['school_id' => School::factory()->create()->id]))
        ->get(route('school-image', ['school' => $school, 'image' => 'stamp_path']))
        ->assertForbidden();

    $this->actingAs(User::factory()->withRole(Role::AdminSpmb)->create(['school_id' => $school->id]))
        ->get(route('school-image', ['school' => $school, 'image' => 'stamp_path']))
        ->assertOk();
});
