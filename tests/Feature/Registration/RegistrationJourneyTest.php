<?php

use App\Enums\DocumentType;
use App\Enums\PathType;
use App\Enums\RegistrationChannel;
use App\Enums\RegistrationStatus;
use App\Enums\RegistrationStep;
use App\Enums\Role;
use App\Models\AcademicYear;
use App\Models\OriginSchool;
use App\Models\Registration;
use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

/*
 * Whole registrations as people go through them: an applicant signs up,
 * fills every step of the form and submits; the first-choice school
 * verifies or returns it; Dinas runs selection and publishes; the applicant
 * reads the result; the accepting school records re-registration.
 *
 * Registration is open today rather than travelled to, because Livewire's
 * temporary uploads look expired after a jump in time. Later stages travel
 * forward once the files are stored.
 */

beforeEach(function () {
    Storage::fake('local');

    $this->academicYear = AcademicYear::factory()->active()->create([
        'registration_starts_on' => today()->subDay(),
        'registration_ends_on' => today()->addDays(2),
        'selection_starts_on' => today()->addDays(3),
        'selection_ends_on' => today()->addDays(6),
        'announcement_on' => today()->addDays(7),
        're_registration_starts_on' => today()->addDays(8),
        're_registration_ends_on' => today()->addDays(10),
    ]);

    $this->originSchool = OriginSchool::factory()->create();
    $this->schoolA = School::factory()->at(0.5, 117.55)->create(['name' => 'SMP Negeri 1 Contoh']);
    $this->schoolB = School::factory()->at(0.52, 117.57)->create(['name' => 'SMP Negeri 2 Contoh']);

    $this->dinas = User::factory()->withRole(Role::AdminDinas)->create();
    $this->verifierA = User::factory()->withRole(Role::Verifier)->create(['school_id' => $this->schoolA->id]);
    $this->committeeA = User::factory()->withRole(Role::AdminSpmb)->create(['school_id' => $this->schoolA->id]);
    $this->committeeB = User::factory()->withRole(Role::AdminSpmb)->create(['school_id' => $this->schoolB->id]);
});

/**
 * Sign up through the public registration form, then sign out.
 */
function journeySignUp(TestCase $test, string $nisn, string $name = 'Siti Aminah'): User
{
    $test->post(route('register.store'), [
        'nisn' => $nisn,
        'name' => $name,
        'birth_date' => '2014-05-17',
        'phone' => '081234567890',
        'password' => 'rahasia123',
        'password_confirmation' => 'rahasia123',
    ])->assertSessionHasNoErrors();

    $test->post(route('logout'));

    return User::firstWhere('nisn', $nisn);
}

/**
 * Open the form as the applicant; the first visit creates the registration.
 */
function journeyOpenForm(TestCase $test, User $applicant): Registration
{
    $test->post(route('login.store'), ['login' => $applicant->nisn, 'password' => 'rahasia123'])->assertSessionHasNoErrors();
    $test->get(route('pendaftar.formulir'))->assertOk();

    return $applicant->currentRegistration();
}

/**
 * Save one wizard step the way the applicant does and expect no errors.
 *
 * @param  array<string, mixed>  $values
 */
function journeySaveStep(Registration $registration, string $component, array $values = [], string $action = 'save'): void
{
    $step = Livewire::test("registration.{$component}", ['registration' => $registration->fresh()]);

    foreach ($values as $property => $value) {
        $step->set($property, $value);
    }

    $step->call($action)->assertHasNoErrors();
}

/**
 * The first steps: path, registration data, personal data and parents.
 */
function journeyFillIdentity(Registration $registration, PathType $pathType, int $originSchoolId): void
{
    $pathId = $registration->academicYear->paths->firstWhere('type', $pathType)->id;

    journeySaveStep($registration, 'step-jalur', ['admission_path_id' => (string) $pathId]);
    journeySaveStep($registration, 'step-registrasi', [
        'origin_school_id' => $originSchoolId,
        'nik' => '6408015705140001',
        'family_card_number' => '6408010101100002',
    ]);
    journeySaveStep($registration, 'step-data-pribadi', [
        'gender' => 'P',
        'birth_place' => 'Sangatta',
        'birth_date' => '2014-05-17',
        'religion' => 'islam',
        'has_kip' => $pathType === PathType::Affirmation,
        'kip_number' => $pathType === PathType::Affirmation ? 'KIP123456' : '',
    ]);
    journeySaveStep($registration, 'step-orang-tua', [
        'guardians.ayah.name' => 'Ahmad',
        'guardians.ibu.name' => 'Aisyah',
    ]);
}

/**
 * The remaining steps: address with map point, school choices, periodic
 * data, report grades and the required files.
 *
 * @param  list<School>  $schools
 * @param  list<DocumentType>|null  $documents  Defaults to every required file of the path.
 */
function journeyFillRest(Registration $registration, array $schools, float $latitude = 0.5, float $longitude = 117.551, ?array $documents = null): void
{
    journeySaveStep($registration, 'step-kontak', [
        'regency' => config('spmb.regency'),
        'district' => 'Sangatta Utara',
        'village' => 'Swarga Bara',
        'address' => 'Jl. Yos Sudarso No. 5',
        'phone' => '081234567890',
        'latitude' => (string) $latitude,
        'longitude' => (string) $longitude,
    ]);

    $schoolStep = Livewire::test('registration.step-sekolah', ['registration' => $registration->fresh()]);
    foreach ($schools as $school) {
        $schoolStep->call('choose', $school->id);
    }
    $schoolStep->call('save')->assertHasNoErrors();

    journeySaveStep($registration, 'step-data-periodik', ['height_cm' => '148', 'weight_kg' => '40']);
    journeySaveStep($registration, 'step-nilai', ['averages' => [1 => '85', 2 => '86', 3 => '87.5', 4 => '88', 5 => '90']]);

    $documentStep = Livewire::test('registration.step-berkas', ['registration' => $registration->fresh()]);
    foreach ($documents ?? DocumentType::requiredFor($registration->fresh()->pathType()) as $type) {
        $documentStep->set("uploads.{$type->value}", UploadedFile::fake()->image("{$type->value}.jpg", 800, 600))->assertHasNoErrors();
    }
}

function journeySubmit(Registration $registration): void
{
    Livewire::test('registration.step-ringkasan', ['registration' => $registration->fresh()])
        ->set('confirmed', true)
        ->call('submit')
        ->assertHasNoErrors()
        ->assertRedirect(route('pendaftar.beranda'));
}

/**
 * A complete, submitted registration for a new applicant.
 *
 * @param  list<School>  $schools
 */
function journeySubmittedApplicant(TestCase $test, string $nisn, array $schools, PathType $pathType = PathType::Domicile, float $latitude = 0.5, float $longitude = 117.551): Registration
{
    $registration = journeyOpenForm($test, journeySignUp($test, $nisn));
    journeyFillIdentity($registration, $pathType, $test->originSchool->id);
    journeyFillRest($registration, $schools, $latitude, $longitude);
    journeySubmit($registration);

    return $registration->fresh();
}

/**
 * Verified Domisili applicants living in the school's zone, who rank above
 * anyone outside it and fill the seats first.
 *
 * @return Collection<int, Registration>
 */
function journeyZoneRivals(AcademicYear $academicYear, School $school, int $count): Collection
{
    return Registration::factory()->count($count)->for($academicYear)->verified()->onPath(PathType::Domicile)->choosing($school)->create()
        ->each(fn (Registration $registration) => $registration->choices()->update(['distance_meters' => 50, 'in_zone' => true]));
}

function journeyVerify(TestCase $test, User $verifier, Registration $registration): void
{
    $test->actingAs($verifier);

    Livewire::test('pages::admin.registrations.show', ['registration' => $registration])
        ->call('verify')
        ->assertHasNoErrors();
}

function journeyRunAndPublishSelection(TestCase $test): void
{
    $test->actingAs($test->dinas);

    Livewire::test('pages::admin.selection')
        ->call('runSelection')
        ->assertHasNoErrors()
        ->call('publish')
        ->assertHasNoErrors();
}

function journeyCheckResult(Registration $registration): Testable
{
    return Livewire::test('pages::public.result-check')
        ->set('registrationNumber', $registration->registration_number)
        ->set('birth_date', '2014-05-17')
        ->call('check')
        ->assertHasNoErrors();
}

test('lancar: an applicant registers, is verified, accepted at the first choice and re-registers', function () {
    $applicant = journeySignUp($this, '0012345678');
    $registration = journeyOpenForm($this, $applicant);

    expect($registration->status)->toBe(RegistrationStatus::Draft)
        ->and($registration->channel)->toBe(RegistrationChannel::Online);

    journeyFillIdentity($registration, PathType::Domicile, $this->originSchool->id);
    journeyFillRest($registration, [$this->schoolA, $this->schoolB]);

    expect($registration->fresh()->missingItems())->toBe([])
        ->and(DB::table('applicants')->where('registration_id', $registration->id)->value('nik'))->not->toContain('6408015705140001')
        ->and($registration->fresh()->applicant->nik)->toBe('6408015705140001');

    journeySubmit($registration);
    $registration->refresh();

    expect($registration->status)->toBe(RegistrationStatus::Submitted)
        ->and($registration->registration_number)->toStartWith(explode('/', $this->academicYear->name)[0].'-01-')
        ->and($registration->choices()->pluck('school_id')->all())->toBe([$this->schoolA->id, $this->schoolB->id]);

    $this->get(route('pendaftar.beranda'))->assertSee('menunggu verifikasi panitia');
    $this->get(route('pendaftar.bukti'))->assertOk()->assertHeader('content-type', 'application/pdf');
    $this->get(route('pendaftar.formulir'))->assertRedirect(route('pendaftar.beranda'));

    journeyVerify($this, $this->verifierA, $registration);
    expect($registration->refresh()->status)->toBe(RegistrationStatus::Verified);

    journeyRunAndPublishSelection($this);
    expect($registration->refresh()->accepted_school_id)->toBe($this->schoolA->id);

    $this->travelTo($this->academicYear->announcement_on);
    $this->actingAs($applicant)->get(route('pendaftar.beranda'))->assertSee('Selamat! Diterima di SMP Negeri 1 Contoh');
    journeyCheckResult($registration)->assertSee('DITERIMA di SMP Negeri 1 Contoh');
    $this->get(route('announcement'))->assertSee('SMP Negeri 1 Contoh');

    $this->travelTo($this->academicYear->re_registration_starts_on);
    $this->actingAs($this->committeeA);
    Livewire::test('pages::admin.selection')->call('markReRegistered', $registration->id)->assertHasNoErrors();

    expect($registration->refresh()->re_registered_at)->not->toBeNull();
    $this->actingAs($applicant)->get(route('pendaftar.beranda'))->assertSee('Daftar ulang sudah tercatat');
});

test('draf: an unfinished form keeps its data, can not be submitted and takes no part in selection', function () {
    $applicant = journeySignUp($this, '0012345679');
    $registration = journeyOpenForm($this, $applicant);
    journeyFillIdentity($registration, PathType::Domicile, $this->originSchool->id);

    $this->get(route('pendaftar.formulir', ['langkah' => RegistrationStep::Personal->value]))
        ->assertOk()
        ->assertSee('Sangatta');

    Livewire::test('registration.step-ringkasan', ['registration' => $registration->fresh()])
        ->set('confirmed', true)
        ->call('submit')
        ->assertHasErrors('confirmed');

    $registration->refresh();
    expect($registration->status)->toBe(RegistrationStatus::Draft)
        ->and($registration->registration_number)->toBeNull()
        ->and(array_keys($registration->missingItems()))->toContain(
            RegistrationStep::Contact->value,
            RegistrationStep::Schools->value,
            RegistrationStep::Grades->value,
            RegistrationStep::Documents->value,
        );

    $this->travelTo($this->academicYear->registration_ends_on->addDay());
    $this->get(route('pendaftar.formulir'))->assertRedirect(route('pendaftar.beranda'));

    journeyRunAndPublishSelection($this);
    expect($registration->refresh()->accepted_school_id)->toBeNull()
        ->and($registration->status)->toBe(RegistrationStatus::Draft);
});

test('perbaikan: a returned form is corrected and sent again with the same number, then accepted', function () {
    $registration = journeySubmittedApplicant($this, '0012345680', [$this->schoolA]);
    $number = $registration->registration_number;
    $applicant = $registration->user;

    $this->actingAs($this->verifierA);
    Livewire::test('pages::admin.registrations.show', ['registration' => $registration])
        ->set('revisionNote', 'Foto Kartu Keluarga buram, unggah ulang.')
        ->call('requestRevision')
        ->assertHasNoErrors();

    expect($registration->refresh()->status)->toBe(RegistrationStatus::NeedsRevision);

    $this->actingAs($applicant);
    $this->get(route('pendaftar.beranda'))
        ->assertSee('Panitia meminta perbaikan data')
        ->assertSee('Foto Kartu Keluarga buram, unggah ulang.');
    $this->get(route('pendaftar.formulir'))->assertOk()->assertSee('Foto Kartu Keluarga buram');

    Livewire::test('registration.step-berkas', ['registration' => $registration->fresh()])
        ->set('uploads.'.DocumentType::FamilyCard->value, UploadedFile::fake()->image('kk-jelas.jpg', 1200, 900))
        ->assertHasNoErrors();
    journeySubmit($registration);

    expect($registration->refresh()->status)->toBe(RegistrationStatus::Submitted)
        ->and($registration->registration_number)->toBe($number)
        ->and($registration->documents()->where('type', DocumentType::FamilyCard)->sole()->original_name)->toBe('kk-jelas.jpg');

    journeyVerify($this, $this->verifierA, $registration);
    journeyRunAndPublishSelection($this);

    expect($registration->refresh()->accepted_school_id)->toBe($this->schoolA->id);
});

test('ditolak verifikasi: a returned form that is not corrected in time takes no part in selection', function () {
    $registration = journeySubmittedApplicant($this, '0012345681', [$this->schoolA]);

    $this->actingAs($this->verifierA);
    Livewire::test('pages::admin.registrations.show', ['registration' => $registration])
        ->set('revisionNote', 'Akta kelahiran tidak sesuai nama.')
        ->call('requestRevision');

    $this->travelTo($this->academicYear->selection_ends_on->addDay());
    expect($registration->refresh()->isEditable())->toBeFalse();

    $this->actingAs($registration->user)->get(route('pendaftar.formulir'))->assertRedirect(route('pendaftar.beranda'));

    journeyRunAndPublishSelection($this);
    $this->travelTo($this->academicYear->announcement_on);

    expect($registration->refresh()->accepted_school_id)->toBeNull();
    journeyCheckResult($registration)
        ->assertSee('Panitia meminta perbaikan')
        ->assertDontSee('DITERIMA');
});

test('tidak diterima: every chosen school is full with applicants who rank higher', function () {
    $this->schoolA->update(['capacity' => 2]);
    $this->schoolB->update(['capacity' => 1]);
    $rivals = journeyZoneRivals($this->academicYear, $this->schoolA, 2)
        ->merge(journeyZoneRivals($this->academicYear, $this->schoolB, 1));

    $registration = journeySubmittedApplicant($this, '0012345682', [$this->schoolA, $this->schoolB], latitude: 0.9, longitude: 117.9);
    journeyVerify($this, $this->verifierA, $registration);
    journeyRunAndPublishSelection($this);

    expect($registration->refresh()->accepted_school_id)->toBeNull()
        ->and($rivals->every(fn (Registration $rival) => $rival->refresh()->accepted_school_id !== null))->toBeTrue()
        ->and($registration->choices()->pluck('rank')->all())->toBe([3, 2]);

    $this->travelTo($this->academicYear->announcement_on);
    $this->actingAs($registration->user)->get(route('pendaftar.beranda'))->assertSee('Belum diterima di sekolah pilihan');
    journeyCheckResult($registration)->assertSee('Belum diterima di sekolah pilihan')->assertDontSee('DITERIMA di');
});

test('diterima di pilihan kedua: an applicant pushed out of a full first choice is placed at the second', function () {
    $this->schoolA->update(['capacity' => 1]);
    journeyZoneRivals($this->academicYear, $this->schoolA, 1);

    $registration = journeySubmittedApplicant($this, '0012345683', [$this->schoolA, $this->schoolB], latitude: 0.9, longitude: 117.9);
    journeyVerify($this, $this->verifierA, $registration);
    journeyRunAndPublishSelection($this);

    expect($registration->refresh()->accepted_school_id)->toBe($this->schoolB->id);

    $this->travelTo($this->academicYear->announcement_on);
    journeyCheckResult($registration)->assertSee('DITERIMA di SMP Negeri 2 Contoh');

    $this->actingAs($this->committeeA);
    Livewire::test('pages::admin.selection')->call('markReRegistered', $registration->id)->assertForbidden();

    $this->actingAs($this->committeeB);
    Livewire::test('pages::admin.selection')->call('markReRegistered', $registration->id)->assertHasNoErrors();
    expect($registration->refresh()->re_registered_at)->not->toBeNull();
});

test('mengundurkan diri: an accepted applicant who withdraws is no longer shown as accepted', function () {
    $registration = journeySubmittedApplicant($this, '0012345684', [$this->schoolA]);
    journeyVerify($this, $this->verifierA, $registration);
    journeyRunAndPublishSelection($this);

    $this->travelTo($this->academicYear->re_registration_starts_on);
    $this->actingAs($this->committeeA);
    Livewire::test('pages::admin.selection')->call('markWithdrawn', $registration->id)->assertHasNoErrors();

    expect($registration->refresh()->isAccepted())->toBeFalse();
    journeyCheckResult($registration)->assertDontSee('DITERIMA di');
});

test('jalur afirmasi: the aid card file is required before the form can be sent', function () {
    $registration = journeyOpenForm($this, journeySignUp($this, '0012345685'));
    journeyFillIdentity($registration, PathType::Affirmation, $this->originSchool->id);
    journeyFillRest($registration, [$this->schoolA], documents: [
        DocumentType::FamilyCard, DocumentType::BirthCertificate, DocumentType::Photo, DocumentType::Report,
    ]);

    expect($registration->fresh()->missingItems())->toHaveKey(RegistrationStep::Documents->value);

    Livewire::test('registration.step-ringkasan', ['registration' => $registration->fresh()])
        ->set('confirmed', true)
        ->call('submit')
        ->assertHasErrors('confirmed');

    Livewire::test('registration.step-berkas', ['registration' => $registration->fresh()])
        ->set('uploads.'.DocumentType::SocialAidCard->value, UploadedFile::fake()->image('kip.jpg', 800, 500))
        ->assertHasNoErrors();
    journeySubmit($registration);

    expect($registration->refresh()->status)->toBe(RegistrationStatus::Submitted);
});

test('jalur afirmasi: a family without KIP must state its PKH or KPS card', function () {
    $registration = journeyOpenForm($this, journeySignUp($this, '0012345686'));
    journeySaveStep($registration, 'step-jalur', ['admission_path_id' => (string) $this->academicYear->paths->firstWhere('type', PathType::Affirmation)->id]);

    Livewire::test('registration.step-data-pribadi', ['registration' => $registration->fresh()])
        ->set('gender', 'L')
        ->set('birth_place', 'Sangatta')
        ->set('birth_date', '2014-05-17')
        ->set('religion', 'islam')
        ->call('save')
        ->assertHasErrors('has_pkh_kps');
});

test('jalur prestasi: at least one achievement is required before the form can be sent', function () {
    $registration = journeyOpenForm($this, journeySignUp($this, '0012345687'));
    journeyFillIdentity($registration, PathType::Achievement, $this->originSchool->id);
    journeyFillRest($registration, [$this->schoolA]);

    expect($registration->fresh()->missingItems())->toHaveKey(RegistrationStep::Achievements->value);

    Livewire::test('registration.step-prestasi', ['registration' => $registration->fresh()])
        ->set('name', 'Olimpiade Sains Nasional')
        ->set('level', 'kabupaten')
        ->set('category', 'akademik')
        ->set('rank', '1')
        ->set('year', (string) now()->year)
        ->set('certificate', UploadedFile::fake()->image('piagam.jpg', 1000, 700))
        ->call('add')
        ->assertHasNoErrors();

    journeySubmit($registration);
    expect($registration->refresh()->status)->toBe(RegistrationStatus::Submitted);
});

test('pendaftaran luring: an account made at the posko signs in with the NISN and gets an offline number', function () {
    $this->actingAs($this->committeeA);
    $offline = Livewire::test('pages::admin.registrations.offline')
        ->set('nisn', '0012345688')
        ->set('name', 'Budi Santoso')
        ->set('birth_date', '2014-05-17')
        ->call('save')
        ->assertHasNoErrors();

    $password = $offline->get('created')['password'];
    $this->post(route('logout'));

    $this->post(route('login.store'), ['login' => '0012345688', 'password' => $password])->assertSessionHasNoErrors();
    $registration = User::firstWhere('nisn', '0012345688')->currentRegistration();

    expect($registration->channel)->toBe(RegistrationChannel::Offline);

    journeyFillIdentity($registration, PathType::Domicile, $this->originSchool->id);
    journeyFillRest($registration, [$this->schoolA]);
    journeySubmit($registration);

    expect($registration->refresh()->registration_number)->toStartWith(explode('/', $this->academicYear->name)[0].'-02-');
});

test('a verified form can no longer be changed by the applicant', function () {
    $registration = journeySubmittedApplicant($this, '0012345689', [$this->schoolA]);
    journeyVerify($this, $this->verifierA, $registration);

    $this->actingAs($registration->user);
    $this->get(route('pendaftar.formulir'))->assertRedirect(route('pendaftar.beranda'));

    Livewire::test('registration.step-data-periodik', ['registration' => $registration->fresh()])
        ->set('height_cm', '150')
        ->set('weight_kg', '42')
        ->call('save')
        ->assertForbidden();
});
