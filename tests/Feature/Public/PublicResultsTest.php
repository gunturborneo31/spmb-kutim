<?php

use App\Models\AcademicYear;
use App\Models\Registration;
use App\Models\School;
use Livewire\Livewire;

beforeEach(function () {
    $this->academicYear = AcademicYear::factory()->active()->create();
    $this->school = School::factory()->create(['name' => 'SMP Negeri 9 Contoh']);
    $this->registration = Registration::factory()->for($this->academicYear)->verified()->choosing($this->school)->create();
    $this->registration->applicant->update(['name' => 'Ahmad Fauzi Rahman', 'birth_date' => '2015-03-04']);
    $this->registration->forceFill(['accepted_school_id' => $this->school->id])->save();
    $this->registration->choices()->update(['is_accepted' => true, 'rank' => 1]);
});

test('the result is found only with the matching birth date', function () {
    Livewire::test('pages::public.result-check')
        ->set('registrationNumber', $this->registration->registration_number)
        ->set('birth_date', '2015-03-05')
        ->call('check')
        ->assertHasErrors('registrationNumber')
        ->set('birth_date', '2015-03-04')
        ->call('check')
        ->assertHasNoErrors()
        ->assertSee('Ahmad Fauzi Rahman');
});

test('acceptance is shown only after results are published and the announcement date comes', function () {
    $this->travelTo($this->academicYear->announcement_on);

    $check = fn () => Livewire::test('pages::public.result-check')
        ->set('registrationNumber', $this->registration->registration_number)
        ->set('birth_date', '2015-03-04')
        ->call('check');

    $check()->assertDontSee('DITERIMA');

    $this->academicYear->forceFill(['results_published_at' => now()])->save();
    $this->travelTo($this->academicYear->announcement_on->subDay());

    $check()->assertDontSee('DITERIMA');

    $this->travelTo($this->academicYear->announcement_on);

    $check()->assertSee('DITERIMA di SMP Negeri 9 Contoh');
});

test('the announcement lists accepted applicants with partly hidden names', function () {
    $this->academicYear->forceFill(['results_published_at' => now()])->save();
    $this->travelTo($this->academicYear->announcement_on);

    $this->get(route('announcement'))
        ->assertOk()
        ->assertSee('SMP Negeri 9 Contoh')
        ->assertSee('Ahmad F*** R***')
        ->assertDontSee('Ahmad Fauzi Rahman');
});

test('the announcement stays hidden until results are published', function () {
    $this->travelTo($this->academicYear->announcement_on);

    $this->get(route('announcement'))
        ->assertOk()
        ->assertSee('Hasil belum diumumkan')
        ->assertDontSee('Ahmad F***');
});

test('the registration slip QR link opens the result check page', function () {
    $this->get(route('result-check', ['nomor' => $this->registration->registration_number]))
        ->assertOk()
        ->assertSee($this->registration->registration_number);
});

test('guessing birth dates is stopped after ten tries a minute', function () {
    $check = fn (string $birthDate) => Livewire::test('pages::public.result-check')
        ->set('registrationNumber', $this->registration->registration_number)
        ->set('birth_date', $birthDate)
        ->call('check');

    foreach (range(1, 10) as $day) {
        $check(sprintf('2015-01-%02d', $day))->assertHasErrors('registrationNumber');
    }

    $check('2015-03-04')->assertDontSee('Ahmad Fauzi Rahman')->assertSee('Terlalu banyak percobaan');

    $this->travel(61)->seconds();

    $check('2015-03-04')->assertHasNoErrors()->assertSee('Ahmad Fauzi Rahman');
});
