<?php

use App\Enums\AdmissionStage;
use App\Enums\PathType;
use App\Models\AcademicYear;
use Illuminate\Support\Carbon;

test('a new academic year gets the four paths with default shares and weights', function () {
    $academicYear = AcademicYear::factory()->create();

    expect($academicYear->paths)->toHaveCount(4)
        ->and($academicYear->paths->pluck('percentage', 'type.value')->all())->toBe([
            'domisili' => 40,
            'afirmasi' => 20,
            'perpindahan' => 5,
            'prestasi' => 35,
        ])
        ->and($academicYear->paths->every(fn ($path) => $path->totalWeight() === 100))->toBeTrue();
});

test('quotas give rounding leftovers to domisili', function () {
    $academicYear = AcademicYear::factory()->create(['total_quota' => 281]);

    expect($academicYear->quotas())->toBe([
        'domisili' => 113,
        'afirmasi' => 56,
        'perpindahan' => 14,
        'prestasi' => 98,
    ]);
});

test('inactive paths get no seats', function () {
    $academicYear = AcademicYear::factory()->create(['total_quota' => 200]);
    $academicYear->paths->firstWhere('type', PathType::Transfer)->update(['is_active' => false]);
    $academicYear->paths->firstWhere('type', PathType::Domicile)->update(['percentage' => 45]);

    expect($academicYear->fresh()->quotas())->toBe([
        'domisili' => 90,
        'afirmasi' => 40,
        'perpindahan' => 0,
        'prestasi' => 70,
    ]);
});

test('activating a year deactivates the others', function () {
    $previous = AcademicYear::factory()->active()->create();
    $next = AcademicYear::factory()->create();

    $next->activate();

    expect($previous->fresh()->is_active)->toBeFalse()
        ->and($next->fresh()->is_active)->toBeTrue()
        ->and(AcademicYear::active()->is($next))->toBeTrue();
});

test('the stage follows the schedule', function (string $date, AdmissionStage $expected) {
    $academicYear = AcademicYear::factory()->create([
        'registration_starts_on' => '2027-06-23',
        'registration_ends_on' => '2027-06-25',
        'selection_starts_on' => '2027-06-26',
        'selection_ends_on' => '2027-06-30',
        'announcement_on' => '2027-07-01',
        're_registration_starts_on' => '2027-07-02',
        're_registration_ends_on' => '2027-07-05',
    ]);

    expect($academicYear->stageOn(Carbon::parse($date)))->toBe($expected);
})->with([
    'before registration' => ['2027-06-22', AdmissionStage::NotStarted],
    'first day of registration' => ['2027-06-23', AdmissionStage::Registration],
    'last day of registration' => ['2027-06-25', AdmissionStage::Registration],
    'during selection' => ['2027-06-28', AdmissionStage::Selection],
    'announcement day' => ['2027-07-01', AdmissionStage::Announcement],
    'during re-registration' => ['2027-07-03', AdmissionStage::ReRegistration],
    'after re-registration' => ['2027-07-06', AdmissionStage::Finished],
]);
