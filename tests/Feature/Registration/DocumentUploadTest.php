<?php

use App\Enums\DocumentType;
use App\Enums\PathType;
use App\Models\AcademicYear;
use App\Models\Registration;
use App\Support\ApplicantFileStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Livewire\Livewire;

beforeEach(function () {
    Storage::fake('local');
    // Registration is open today. Livewire's temporary uploads expire, so these tests can not travel in time.
    $this->academicYear = AcademicYear::factory()->active()->create([
        'registration_starts_on' => today()->subDay(),
        'registration_ends_on' => today()->addWeek(),
    ]);
    $this->registration = Registration::factory()->for($this->academicYear)->onPath(PathType::Domicile)->create();
    $this->actingAs($this->registration->user);
});

test('a phone photo is stored scaled down to the maximum dimension', function () {
    Livewire::test('registration.step-berkas', ['registration' => $this->registration])
        ->set('uploads.'.DocumentType::FamilyCard->value, UploadedFile::fake()->image('kk.jpg', 4000, 3000))
        ->assertHasNoErrors();

    $document = $this->registration->documents()->sole();

    expect($document->mime)->toBe('image/jpeg')
        ->and(getimagesizefromstring(Storage::disk('local')->get($document->path))[0])->toBe(1600);
});

test('photos may be larger than PDFs', function (UploadedFile $file, bool $passes) {
    $validator = Validator::make(['file' => $file], ['file' => ApplicantFileStorage::rules()]);

    expect($validator->passes())->toBe($passes);
})->with([
    '6 MB photo' => fn () => [UploadedFile::fake()->image('kk.jpg')->size(6000), true],
    '11 MB photo' => fn () => [UploadedFile::fake()->image('kk.jpg')->size(11000), false],
    '2 MB PDF' => fn () => [UploadedFile::fake()->create('rapor.pdf', 2000, 'application/pdf'), true],
    '3 MB PDF' => fn () => [UploadedFile::fake()->create('rapor.pdf', 3000, 'application/pdf'), false],
]);

test('the path step explains who each path is for', function () {
    $this->get(route('pendaftar.formulir', ['langkah' => 'jalur']))
        ->assertOk()
        ->assertSee(PathType::Affirmation->description())
        ->assertSee('Bingung memilih?');
});
