<?php

use App\Actions\RunSelection;
use App\Enums\PathType;
use App\Models\AcademicYear;
use App\Models\DistancePoint;
use App\Models\Registration;
use App\Models\School;

/**
 * A registration of the year on the given path, choosing the given schools.
 * Distances (in meters) and zone flags are set per choice, in order.
 *
 * @param  list<School>  $schools
 * @param  list<int>  $distances
 * @param  list<bool>  $inZone
 */
function selectionApplicant(AcademicYear $academicYear, PathType $path, array $schools, array $distances, array $inZone = [], bool $verified = true): Registration
{
    $factory = Registration::factory()->for($academicYear)->onPath($path)->choosing(...$schools);
    $registration = ($verified ? $factory->verified() : $factory->submitted())->create();

    foreach ($registration->choices as $index => $choice) {
        $choice->forceFill(['distance_meters' => $distances[$index], 'in_zone' => $inZone[$index] ?? false])->save();
    }

    return $registration->refresh();
}

/**
 * Give all seats to Domisili, ranked by distance only.
 */
function domicileOnly(AcademicYear $academicYear): AcademicYear
{
    foreach ($academicYear->paths as $path) {
        $path->update(['percentage' => $path->type === PathType::Domicile ? 100 : 0, 'is_active' => $path->type === PathType::Domicile]);
    }

    return $academicYear->refresh();
}

test('an applicant pushed out of a full first choice is placed at the second choice', function () {
    $academicYear = domicileOnly(AcademicYear::factory()->active()->create());
    $first = School::factory()->create(['capacity' => 1]);
    $second = School::factory()->create(['capacity' => 1]);

    $nearer = selectionApplicant($academicYear, PathType::Domicile, [$first], [500]);
    $further = selectionApplicant($academicYear, PathType::Domicile, [$first, $second], [900, 2000]);

    $result = app(RunSelection::class)->handle($academicYear);

    expect($result)->toBe(['participants' => 2, 'accepted' => 2, 'unplaced' => 0])
        ->and($nearer->refresh()->accepted_school_id)->toBe($first->id)
        ->and($further->refresh()->accepted_school_id)->toBe($second->id)
        ->and($further->choices->pluck('is_accepted')->all())->toBe([false, true])
        ->and($further->choices->first()->rank)->toBe(2);
});

test('an applicant is accepted at only one school, the earliest choice with room', function () {
    $academicYear = domicileOnly(AcademicYear::factory()->active()->create());
    $first = School::factory()->create(['capacity' => 5]);
    $second = School::factory()->create(['capacity' => 5]);

    $registration = selectionApplicant($academicYear, PathType::Domicile, [$first, $second], [3000, 100]);

    app(RunSelection::class)->handle($academicYear);

    expect($registration->refresh()->accepted_school_id)->toBe($first->id)
        ->and($registration->choices->where('is_accepted', true))->toHaveCount(1);
});

test('domicile applicants living in the zone rank above closer applicants outside it', function () {
    $academicYear = domicileOnly(AcademicYear::factory()->active()->create());
    $school = School::factory()->create(['capacity' => 1]);

    $outsideZone = selectionApplicant($academicYear, PathType::Domicile, [$school], [100], [false]);
    $insideZone = selectionApplicant($academicYear, PathType::Domicile, [$school], [5000], [true]);

    app(RunSelection::class)->handle($academicYear);

    expect($insideZone->refresh()->accepted_school_id)->toBe($school->id)
        ->and($outsideZone->refresh()->accepted_school_id)->toBeNull();
});

test('seats other paths can not fill go to Domisili', function () {
    $academicYear = AcademicYear::factory()->active()->create();
    $school = School::factory()->create(['capacity' => 10]);

    expect($school->quotasFor($academicYear)[PathType::Domicile->value])->toBe(5);

    foreach (range(1, 7) as $distance) {
        selectionApplicant($academicYear, PathType::Domicile, [$school], [$distance * 100]);
    }

    $result = app(RunSelection::class)->handle($academicYear);

    expect($result['accepted'])->toBe(7);
});

test('the score combines the path weights with distance points and the report average', function () {
    $academicYear = AcademicYear::factory()->active()->create();
    $school = School::factory()->create();
    DistancePoint::create(['min_meters' => 0, 'max_meters' => 1000, 'points' => 100]);

    $registration = selectionApplicant($academicYear, PathType::Affirmation, [$school], [800]);
    $registration->grades()->createMany([['semester' => 1, 'average' => 70], ['semester' => 2, 'average' => 90]]);

    app(RunSelection::class)->handle($academicYear);

    // Afirmasi: 50% distance (100 points) + 50% report average (80).
    expect($registration->choices()->first()->score)->toBe('90.00');
});

test('only verified applicants who have not withdrawn take part', function () {
    $academicYear = domicileOnly(AcademicYear::factory()->active()->create());
    $school = School::factory()->create(['capacity' => 5]);

    $unverified = selectionApplicant($academicYear, PathType::Domicile, [$school], [100], verified: false);
    $withdrawn = selectionApplicant($academicYear, PathType::Domicile, [$school], [200]);
    $withdrawn->forceFill(['withdrawn_at' => now()])->save();
    $verified = selectionApplicant($academicYear, PathType::Domicile, [$school], [300]);

    $result = app(RunSelection::class)->handle($academicYear);

    expect($result['participants'])->toBe(1)
        ->and($verified->refresh()->accepted_school_id)->toBe($school->id)
        ->and($unverified->refresh()->accepted_school_id)->toBeNull()
        ->and($withdrawn->refresh()->accepted_school_id)->toBeNull();
});

test('selection can not run again once results are published', function () {
    $academicYear = AcademicYear::factory()->active()->create();
    $academicYear->forceFill(['results_published_at' => now()])->save();

    app(RunSelection::class)->handle($academicYear);
})->throws(LogicException::class);
