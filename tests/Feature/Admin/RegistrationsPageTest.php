<?php

use App\Enums\DocumentType;
use App\Enums\RegistrationStatus;
use App\Enums\Role;
use App\Models\AcademicYear;
use App\Models\Registration;
use App\Models\School;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

beforeEach(function () {
    $this->academicYear = AcademicYear::factory()->active()->create();
    $this->school = School::factory()->create();
    $this->otherSchool = School::factory()->create();
});

function schoolStaff(Role $role, School $school): User
{
    return User::factory()->withRole($role)->create(['school_id' => $school->id]);
}

test('school staff only see registrations that chose their school', function () {
    $ours = Registration::factory()->for($this->academicYear)->submitted()->choosing($this->otherSchool, $this->school)->create();
    $theirs = Registration::factory()->for($this->academicYear)->submitted()->choosing($this->otherSchool)->create();
    $this->actingAs(schoolStaff(Role::AdminSpmb, $this->school));

    Livewire::test('pages::admin.registrations.index')
        ->assertSee($ours->registration_number)
        ->assertDontSee($theirs->registration_number);

    $this->get(route('admin.registrations.show', $theirs))->assertForbidden();
    $this->get(route('admin.registrations.show', $ours))->assertOk();
});

test('regency staff see registrations of every school', function () {
    $registration = Registration::factory()->for($this->academicYear)->submitted()->choosing($this->otherSchool)->create();
    $this->actingAs(User::factory()->withRole(Role::AdminDinas)->create());

    Livewire::test('pages::admin.registrations.index')->assertSee($registration->registration_number);
});

test('the first-choice school verifies a registration', function () {
    $registration = Registration::factory()->for($this->academicYear)->submitted()->choosing($this->school, $this->otherSchool)->create();
    $verifier = schoolStaff(Role::Verifier, $this->school);
    $this->actingAs($verifier);

    Livewire::test('pages::admin.registrations.show', ['registration' => $registration])->call('verify');

    expect($registration->refresh()->status)->toBe(RegistrationStatus::Verified)
        ->and($registration->verified_by)->toBe($verifier->id);
});

test('a later-choice school can see but not verify a registration', function () {
    $registration = Registration::factory()->for($this->academicYear)->submitted()->choosing($this->otherSchool, $this->school)->create();
    $this->actingAs(schoolStaff(Role::Verifier, $this->school));

    Livewire::test('pages::admin.registrations.show', ['registration' => $registration])
        ->call('verify')
        ->assertForbidden();

    expect($registration->refresh()->status)->toBe(RegistrationStatus::Submitted);
});

test('a registration is returned for revision with a note', function () {
    $registration = Registration::factory()->for($this->academicYear)->submitted()->choosing($this->school)->create();
    $this->actingAs(schoolStaff(Role::Verifier, $this->school));

    Livewire::test('pages::admin.registrations.show', ['registration' => $registration])
        ->call('requestRevision')
        ->assertHasErrors(['revisionNote' => 'required'])
        ->set('revisionNote', 'Foto KK buram, unggah ulang.')
        ->call('requestRevision')
        ->assertHasNoErrors();

    expect($registration->refresh()->status)->toBe(RegistrationStatus::NeedsRevision)
        ->and($registration->revision_note)->toBe('Foto KK buram, unggah ulang.');
});

test('assessors enter test and interview scores between 0 and 100', function () {
    $registration = Registration::factory()->for($this->academicYear)->submitted()->choosing($this->school)->create();
    $this->actingAs(schoolStaff(Role::Assessor, $this->school));

    Livewire::test('pages::admin.registrations.show', ['registration' => $registration])
        ->set('test_score', '101')
        ->call('saveScores')
        ->assertHasErrors(['test_score' => 'between'])
        ->set('test_score', '85.5')
        ->set('interview_score', '70')
        ->call('saveScores')
        ->assertHasNoErrors();

    expect($registration->refresh()->test_score)->toBe('85.50')
        ->and($registration->interview_score)->toBe('70.00');
});

test('verifiers can not enter scores', function () {
    $registration = Registration::factory()->for($this->academicYear)->submitted()->choosing($this->school)->create();
    $this->actingAs(schoolStaff(Role::Verifier, $this->school));

    Livewire::test('pages::admin.registrations.show', ['registration' => $registration])
        ->set('test_score', '90')
        ->call('saveScores')
        ->assertForbidden();
});

test('school staff open the slip of a registration that chose their school only', function () {
    $ours = Registration::factory()->for($this->academicYear)->submitted()->choosing($this->school)->create();
    $theirs = Registration::factory()->for($this->academicYear)->submitted()->choosing($this->otherSchool)->create();
    $this->actingAs(schoolStaff(Role::AdminSpmb, $this->school));

    $this->get(route('admin.registrations.proof', $ours))->assertOk();
    $this->get(route('admin.registrations.proof', $theirs))->assertForbidden();
});

test('statistics of school staff only count their school', function () {
    Registration::factory()->for($this->academicYear)->submitted()->choosing($this->school)->create();
    Registration::factory()->count(2)->for($this->academicYear)->submitted()->choosing($this->otherSchool)->create();
    $this->actingAs(schoolStaff(Role::AdminSpmb, $this->school));

    Livewire::test('pages::admin.statistics')
        ->assertSet('statusCounts', [RegistrationStatus::Submitted->value => 1])
        ->assertSee($this->school->name)
        ->assertDontSee($this->otherSchool->name);
});

test('the school committee resets the password of an applicant who chose their school', function () {
    $registration = Registration::factory()->for($this->academicYear)->submitted()->choosing($this->otherSchool, $this->school)->create();
    $this->actingAs(schoolStaff(Role::AdminSpmb, $this->school));

    $component = Livewire::test('pages::admin.registrations.show', ['registration' => $registration])
        ->call('resetPassword')
        ->assertHasNoErrors();

    expect(Hash::check($component->get('newPassword'), $registration->user->refresh()->password))->toBeTrue();
});

test('verifiers can not reset an applicant password', function () {
    $registration = Registration::factory()->for($this->academicYear)->submitted()->choosing($this->school)->create();
    $this->actingAs(schoolStaff(Role::Verifier, $this->school));

    Livewire::test('pages::admin.registrations.show', ['registration' => $registration])
        ->call('resetPassword')
        ->assertForbidden();
});

test('image files open in a preview popup while pdf files open in a new tab', function () {
    $registration = Registration::factory()->for($this->academicYear)->submitted()->choosing($this->school)->create();
    $photo = $registration->documents()->create(['type' => DocumentType::Photo, 'path' => 'pendaftaran/foto.jpg', 'original_name' => 'foto.jpg', 'mime' => 'image/jpeg', 'size' => 10]);
    $familyCard = $registration->documents()->create(['type' => DocumentType::FamilyCard, 'path' => 'pendaftaran/kk.pdf', 'original_name' => 'kk.pdf', 'mime' => 'application/pdf', 'size' => 10]);
    $this->actingAs(schoolStaff(Role::Verifier, $this->school));

    $photoUrl = route('registration-files.document', $photo);

    Livewire::test('pages::admin.registrations.show', ['registration' => $registration])
        ->assertSeeHtml('file-preview-'.md5($photoUrl))
        ->assertSeeHtml(e($photoUrl.'?unduh=1'))
        ->assertSee('Buka di tab baru')
        ->assertDontSeeHtml('file-preview-'.md5(route('registration-files.document', $familyCard)));
});
