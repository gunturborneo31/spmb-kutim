<?php

namespace App\Actions;

use App\Enums\PathType;
use App\Enums\RegistrationStatus;
use App\Models\AcademicYear;
use App\Models\AdmissionPath;
use App\Models\DistancePoint;
use App\Models\Registration;
use App\Models\RegistrationChoice;
use App\Models\School;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Ranks and places every verified applicant of an academic year across all
 * schools at once, so nobody is accepted at two schools.
 *
 * Score per school choice = Σ component × path weight / 100, with components
 * on a 0–100 scale: distance points (from the Poin Jarak table), report
 * average, best approved achievement, test and interview.
 *
 * Within a school and path, applicants are ordered by: zone (Domisili only),
 * score, distance, then submission time. Placement is applicant-proposing
 * deferred acceptance: each applicant is tried at their first choice, and an
 * applicant pushed out by better-ranked ones moves on to their next choice.
 * The outcome is stable: nobody prefers a school that would rank them above
 * someone it accepted.
 *
 * Seats a non-Domisili path cannot fill at a school go to Domisili there.
 */
class RunSelection
{
    /** @var array<int, array{path: string, submitted_at: int, choices: list<int>}> Applicants keyed by registration id. */
    private array $applicants = [];

    /** @var array<int, array<int, array{score: float, in_zone: bool, distance: int|null}>> Choice data keyed by registration id, then school id. */
    private array $choiceData = [];

    /**
     * @return array{participants: int, accepted: int, unplaced: int}
     */
    public function handle(AcademicYear $academicYear): array
    {
        if ($academicYear->results_published_at !== null) {
            throw new LogicException('Results are already published. Withdraw the announcement before running selection again.');
        }

        $academicYear->load('paths');
        $registrations = $this->participants($academicYear);
        $this->score($registrations, $academicYear);

        $schools = School::query()->whereIn('id', collect($this->choiceData)->flatMap(fn (array $choices): array => array_keys($choices))->unique())->get();
        $quotas = $this->baseQuotas($schools, $academicYear);
        $held = $this->placeWithQuotaTransfer($quotas, $academicYear);

        $acceptedSchoolByRegistration = [];

        foreach ($held as $schoolId => $paths) {
            foreach ($paths as $registrationIds) {
                foreach ($registrationIds as $registrationId) {
                    $acceptedSchoolByRegistration[$registrationId] = $schoolId;
                }
            }
        }

        DB::transaction(function () use ($academicYear, $registrations, $acceptedSchoolByRegistration): void {
            $this->clearPreviousResults($academicYear);
            $this->saveRanks($registrations, $acceptedSchoolByRegistration);

            foreach ($registrations as $registration) {
                $registration->forceFill(['accepted_school_id' => $acceptedSchoolByRegistration[$registration->id] ?? null])->save();
            }

            $academicYear->forceFill(['selection_ran_at' => now()])->save();
        });

        activity('seleksi')
            ->performedOn($academicYear)
            ->event('selection_ran')
            ->withProperties(['participants' => $registrations->count(), 'accepted' => count($acceptedSchoolByRegistration)])
            ->log('Seleksi dijalankan');

        return [
            'participants' => $registrations->count(),
            'accepted' => count($acceptedSchoolByRegistration),
            'unplaced' => $registrations->count() - count($acceptedSchoolByRegistration),
        ];
    }

    /**
     * Verified, not withdrawn registrations with a path and at least one choice.
     *
     * @return Collection<int, Registration>
     */
    private function participants(AcademicYear $academicYear): Collection
    {
        return Registration::query()
            ->where('academic_year_id', $academicYear->id)
            ->where('status', RegistrationStatus::Verified)
            ->whereNull('withdrawn_at')
            ->whereNotNull('admission_path_id')
            ->whereHas('choices')
            ->with(['choices', 'grades', 'achievements', 'admissionPath'])
            ->get();
    }

    /**
     * Compute and remember the score of every choice.
     *
     * @param  Collection<int, Registration>  $registrations
     */
    private function score(Collection $registrations, AcademicYear $academicYear): void
    {
        $distancePoints = DistancePoint::query()->orderBy('min_meters')->get();
        $pathsById = $academicYear->paths->keyBy('id');

        foreach ($registrations as $registration) {
            /** @var AdmissionPath $path */
            $path = $pathsById[$registration->admission_path_id];

            $this->applicants[$registration->id] = [
                'path' => $path->type->value,
                'submitted_at' => $registration->submitted_at?->getTimestamp() ?? PHP_INT_MAX,
                'choices' => array_values($registration->choices->map(fn (RegistrationChoice $choice): int => $choice->school_id)->all()),
            ];

            foreach ($registration->choices as $choice) {
                $distanceScore = $choice->distance_meters === null
                    ? 0
                    : (int) ($distancePoints->first(fn (DistancePoint $band): bool => $band->min_meters <= $choice->distance_meters && $band->max_meters >= $choice->distance_meters)->points ?? 0);

                $score = ($distanceScore * $path->weight_distance
                    + ($registration->averageGrade() ?? 0) * $path->weight_grade
                    + $registration->achievementScore() * $path->weight_achievement
                    + (float) $registration->test_score * $path->weight_test
                    + (float) $registration->interview_score * $path->weight_interview) / 100;

                $this->choiceData[$registration->id][$choice->school_id] = [
                    'score' => round($score, 2),
                    'in_zone' => $choice->in_zone,
                    'distance' => $choice->distance_meters,
                ];
            }
        }
    }

    /**
     * @param  Collection<int, School>  $schools
     * @return array<int, array<string, int>> Seats keyed by school id, then path type value.
     */
    private function baseQuotas(Collection $schools, AcademicYear $academicYear): array
    {
        return $schools->mapWithKeys(fn (School $school): array => [$school->id => $school->quotasFor($academicYear)])->all();
    }

    /**
     * Run placement; move seats no applicant of a path can use to Domisili, and
     * place again until nothing moves.
     *
     * @param  array<int, array<string, int>>  $quotas
     * @return array<int, array<string, list<int>>> Accepted registration ids keyed by school id, then path.
     */
    private function placeWithQuotaTransfer(array $quotas, AcademicYear $academicYear): array
    {
        $domicile = PathType::Domicile->value;
        $domicileIsActive = (bool) $academicYear->paths->first(fn (AdmissionPath $path): bool => $path->type === PathType::Domicile)?->is_active;

        for ($round = 0; $round < 5; $round++) {
            $held = $this->place($quotas);

            if (! $domicileIsActive) {
                return $held;
            }

            $moved = false;

            foreach ($quotas as $schoolId => $paths) {
                foreach ($paths as $pathType => $seats) {
                    $filled = count($held[$schoolId][$pathType] ?? []);

                    if ($pathType !== $domicile && $filled < $seats) {
                        $quotas[$schoolId][$domicile] = ($quotas[$schoolId][$domicile] ?? 0) + $seats - $filled;
                        $quotas[$schoolId][$pathType] = $filled;
                        $moved = true;
                    }
                }
            }

            if (! $moved) {
                return $held;
            }
        }

        return $this->place($quotas);
    }

    /**
     * Applicant-proposing deferred acceptance.
     *
     * @param  array<int, array<string, int>>  $quotas
     * @return array<int, array<string, list<int>>>
     */
    private function place(array $quotas): array
    {
        $held = [];
        $nextChoice = array_fill_keys(array_keys($this->applicants), 0);
        $queue = array_keys($this->applicants);

        while ($queue !== []) {
            $registrationId = array_shift($queue);
            $applicant = $this->applicants[$registrationId];
            $index = $nextChoice[$registrationId]++;

            if (! isset($applicant['choices'][$index])) {
                continue;
            }

            $schoolId = $applicant['choices'][$index];
            $path = $applicant['path'];
            $seats = $quotas[$schoolId][$path] ?? 0;

            if ($seats < 1) {
                $queue[] = $registrationId;

                continue;
            }

            $held[$schoolId][$path][] = $registrationId;
            usort($held[$schoolId][$path], fn (int $a, int $b): int => $this->compare($schoolId, $path, $a, $b));

            if (count($held[$schoolId][$path]) > $seats) {
                $queue[] = array_pop($held[$schoolId][$path]);
            }
        }

        return $held;
    }

    /**
     * Order two applicants at a school: negative when $a ranks above $b.
     */
    private function compare(int $schoolId, string $path, int $a, int $b): int
    {
        $first = $this->choiceData[$a][$schoolId];
        $second = $this->choiceData[$b][$schoolId];

        if ($path === PathType::Domicile->value && $first['in_zone'] !== $second['in_zone']) {
            return $first['in_zone'] ? -1 : 1;
        }

        return [$second['score'], $first['distance'] ?? PHP_INT_MAX, $this->applicants[$a]['submitted_at'], $a]
            <=> [$first['score'], $second['distance'] ?? PHP_INT_MAX, $this->applicants[$b]['submitted_at'], $b];
    }

    private function clearPreviousResults(AcademicYear $academicYear): void
    {
        $registrationIds = Registration::query()->where('academic_year_id', $academicYear->id)->select('id');

        RegistrationChoice::query()->whereIn('registration_id', $registrationIds)->update(['score' => null, 'rank' => null, 'is_accepted' => null]);
        Registration::query()->where('academic_year_id', $academicYear->id)->update(['accepted_school_id' => null]);
    }

    /**
     * Rank every applicant at every school they chose, within their path.
     *
     * @param  Collection<int, Registration>  $registrations
     * @param  array<int, int>  $acceptedSchoolByRegistration
     */
    private function saveRanks(Collection $registrations, array $acceptedSchoolByRegistration): void
    {
        $bySchoolAndPath = [];

        foreach ($this->applicants as $registrationId => $applicant) {
            foreach ($applicant['choices'] as $schoolId) {
                $bySchoolAndPath[$schoolId][$applicant['path']][] = $registrationId;
            }
        }

        $ranks = [];

        foreach ($bySchoolAndPath as $schoolId => $paths) {
            foreach ($paths as $path => $registrationIds) {
                usort($registrationIds, fn (int $a, int $b): int => $this->compare($schoolId, $path, $a, $b));

                foreach ($registrationIds as $position => $registrationId) {
                    $ranks[$registrationId][$schoolId] = $position + 1;
                }
            }
        }

        foreach ($registrations as $registration) {
            foreach ($registration->choices as $choice) {
                $choice->forceFill([
                    'score' => $this->choiceData[$registration->id][$choice->school_id]['score'],
                    'rank' => $ranks[$registration->id][$choice->school_id],
                    'is_accepted' => ($acceptedSchoolByRegistration[$registration->id] ?? null) === $choice->school_id,
                ])->save();
            }
        }
    }
}
