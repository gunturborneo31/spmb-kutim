<?php

use App\Enums\DocumentType;
use App\Enums\Role;
use App\Models\AcademicYear;
use App\Models\Registration;
use App\Models\School;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    $this->school = School::factory()->create();
    $this->registration = Registration::factory()
        ->for(AcademicYear::factory()->active())
        ->submitted()
        ->choosing($this->school)
        ->create();

    Storage::disk('local')->put('pendaftaran/kk.pdf', '%PDF-1.4 contoh');
    $this->document = $this->registration->documents()->create([
        'type' => DocumentType::FamilyCard,
        'path' => 'pendaftaran/kk.pdf',
        'original_name' => 'kk.pdf',
        'mime' => 'application/pdf',
        'size' => 15,
    ]);
    $this->url = route('registration-files.document', $this->document);
});

test('applicants can download their own files', function () {
    $this->actingAs($this->registration->user)
        ->get($this->url)
        ->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertHeader('Content-Disposition', 'inline; filename=kk.pdf');
});

test('files are sent as a download under their original name when asked', function () {
    $this->actingAs($this->registration->user)
        ->get(route('registration-files.document', [$this->document, 'unduh' => 1]))
        ->assertOk()
        ->assertDownload('kk.pdf');
});

test('guests and other applicants can not download an applicant file', function () {
    $this->get($this->url)->assertRedirect(route('login'));

    $otherApplicant = Registration::factory()->create()->user;

    $this->actingAs($otherApplicant)->get($this->url)->assertForbidden();
});

test('only staff of a chosen school or the regency can download an applicant file', function () {
    $staffOf = fn (?School $school) => User::factory()->withRole(Role::Verifier)->create(['school_id' => $school?->id]);

    $this->actingAs($staffOf(School::factory()->create()))->get($this->url)->assertForbidden();
    $this->actingAs($staffOf($this->school))->get($this->url)->assertOk();
    $this->actingAs(User::factory()->withRole(Role::AdminDinas)->create())->get($this->url)->assertOk();
});
