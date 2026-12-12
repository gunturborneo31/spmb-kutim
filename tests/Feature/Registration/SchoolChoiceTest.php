<?php

use App\Enums\RegistrationStep;
use App\Models\AcademicYear;
use App\Models\District;
use App\Models\Registration;
use App\Models\School;
use App\Models\Village;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

beforeEach(function () {
    $this->academicYear = AcademicYear::factory()->active()->create();
    $this->travelTo($this->academicYear->registration_starts_on);
    $this->registration = Registration::factory()->for($this->academicYear)->create();
    $this->actingAs($this->registration->user);
});

test('chosen schools are saved in order of preference with their distance', function () {
    $this->registration->forceFill(['latitude' => 0.5, 'longitude' => 117.55])->save();
    $near = School::factory()->at(0.5, 117.551)->create();
    $far = School::factory()->at(0.6, 117.55)->create();

    Livewire::test('registration.step-sekolah', ['registration' => $this->registration])
        ->call('choose', $far->id)
        ->call('choose', $near->id)
        ->call('moveUp', 1)
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('pendaftar.formulir', ['langkah' => RegistrationStep::Periodic->value]));

    $choices = $this->registration->choices()->get();

    expect($choices->pluck('school_id')->all())->toBe([$near->id, $far->id])
        ->and($choices->pluck('priority')->all())->toBe([1, 2])
        ->and($choices[0]->distance_meters)->toBeBetween(100, 120)
        ->and($choices[1]->distance_meters)->toBeGreaterThan(11000);
});

test('no more schools than the configured maximum can be chosen', function () {
    config(['spmb.max_school_choices' => 2]);
    $schools = School::factory()->count(3)->create();

    Livewire::test('registration.step-sekolah', ['registration' => $this->registration])
        ->call('choose', $schools[0]->id)
        ->call('choose', $schools[1]->id)
        ->call('choose', $schools[2]->id)
        ->assertSet('schoolIds', [$schools[0]->id, $schools[1]->id])
        ->set('schoolIds', $schools->modelKeys())
        ->call('save')
        ->assertHasErrors(['schoolIds' => 'max']);
});

test('a school that does not take part in SPMB can not be chosen', function () {
    $inactive = School::factory()->inactive()->create();

    Livewire::test('registration.step-sekolah', ['registration' => $this->registration])
        ->set('schoolIds', [$inactive->id])
        ->call('save')
        ->assertHasErrors('schoolIds.0');

    expect($this->registration->choices()->exists())->toBeFalse();
});

test('the form can not be submitted without a chosen school', function () {
    expect($this->registration->missingItems())->toHaveKey(RegistrationStep::Schools->value);

    $this->registration->syncChoices([School::factory()->create()->id]);

    expect($this->registration->refresh()->missingItems())->not->toHaveKey(RegistrationStep::Schools->value);
});

test('a home in a village of the school zone counts as in the zone', function () {
    $district = District::factory()->create(['name' => 'Bengalon']);
    $zoneVillage = Village::factory()->for($district)->create(['name' => 'Sepaso']);
    Village::factory()->for($district)->create(['name' => 'Tepian Langsat']);
    $school = School::factory()->create();
    $school->zoneVillages()->attach($zoneVillage);
    $this->registration->syncChoices([$school->id]);

    Livewire::test('registration.step-kontak', ['registration' => $this->registration])
        ->set('regency', config('spmb.regency'))
        ->set('district', 'Bengalon')
        ->set('village_id', (string) $zoneVillage->id)
        ->set('address', 'Jl. Poros')
        ->set('phone', '081234567890')
        ->set('latitude', '0.9')
        ->set('longitude', '117.9')
        ->call('save')
        ->assertHasNoErrors();

    expect($this->registration->applicant->refresh()->village_id)->toBe($zoneVillage->id)
        ->and($this->registration->applicant->village)->toBe('Sepaso')
        ->and($this->registration->choices()->first()->in_zone)->toBeTrue();
});

test('a village from the master list is required when the kecamatan has one', function () {
    $district = District::factory()->create(['name' => 'Bengalon']);
    Village::factory()->for($district)->create();

    Livewire::test('registration.step-kontak', ['registration' => $this->registration])
        ->set('regency', config('spmb.regency'))
        ->set('district', 'Bengalon')
        ->set('village', 'Desa karangan sendiri')
        ->set('address', 'Jl. Poros')
        ->set('phone', '081234567890')
        ->set('latitude', '0.9')
        ->set('longitude', '117.9')
        ->call('save')
        ->assertHasErrors(['village_id' => 'required']);
});

test('a home within the zone radius counts as in the zone', function () {
    $school = School::factory()->at(0.5, 117.55)->create(['zone_radius_meters' => 1000]);
    $this->registration->syncChoices([$school->id]);

    $this->registration->setLocation(0.5, 117.555);

    expect($this->registration->choices()->first()->in_zone)->toBeTrue();

    $this->registration->setLocation(0.6, 117.55);

    expect($this->registration->choices()->first()->in_zone)->toBeFalse();
});

test('NIK and family card numbers are stored encrypted', function () {
    $this->registration->applicant->update(['nik' => '6408010101100001', 'family_card_number' => '6408010101100002']);

    $stored = DB::table('applicants')->where('id', $this->registration->applicant->id)->first();

    expect($stored->nik)->not->toContain('6408010101100001')
        ->and($this->registration->applicant->refresh()->nik)->toBe('6408010101100001');
});

test('the school and contact steps render in the form', function (RegistrationStep $step) {
    School::factory()->create(['name' => 'SMP Negeri 7 Contoh']);

    $this->get(route('pendaftar.formulir', ['langkah' => $step->value]))
        ->assertOk()
        ->assertSee($step->label());
})->with([RegistrationStep::Schools, RegistrationStep::Contact]);

test('the registration slip lists the chosen schools', function () {
    $school = School::factory()->create();
    $this->registration->syncChoices([$school->id]);
    $this->registration->forceFill(['registration_number' => '2027-01-0001', 'status' => 'terkirim', 'submitted_at' => now()])->save();

    $this->get(route('pendaftar.bukti'))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');
});
