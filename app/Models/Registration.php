<?php

namespace App\Models;

use App\Enums\DocumentType;
use App\Enums\GuardianType;
use App\Enums\PathType;
use App\Enums\RegistrationChannel;
use App\Enums\RegistrationStatus;
use App\Enums\RegistrationStep;
use App\Support\Geo;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Factories\RegistrationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;
use LogicException;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * One applicant's registration for one academic year.
 *
 * @property int $id
 * @property int $user_id
 * @property int $academic_year_id
 * @property int|null $admission_path_id
 * @property string|null $registration_number
 * @property RegistrationChannel $channel
 * @property RegistrationStatus $status
 * @property int|null $origin_school_id
 * @property string|null $latitude
 * @property string|null $longitude
 * @property string|null $test_score
 * @property string|null $interview_score
 * @property string|null $revision_note
 * @property CarbonImmutable|null $submitted_at
 * @property CarbonImmutable|null $verified_at
 * @property int|null $verified_by
 * @property int|null $accepted_school_id
 * @property CarbonImmutable|null $re_registered_at
 * @property CarbonImmutable|null $withdrawn_at
 * @property-read User $user
 * @property-read User|null $verifier
 * @property-read School|null $acceptedSchool
 * @property-read AcademicYear $academicYear
 * @property-read AdmissionPath|null $admissionPath
 * @property-read OriginSchool|null $originSchool
 * @property-read Applicant|null $applicant
 * @property-read Collection<int, RegistrationChoice> $choices
 */
#[Fillable(['academic_year_id', 'admission_path_id', 'channel', 'origin_school_id', 'latitude', 'longitude'])]
class Registration extends Model
{
    /** @use HasFactory<RegistrationFactory> */
    use HasFactory, LogsActivity;

    protected $attributes = [
        'channel' => 'daring',
        'status' => 'draf',
    ];

    protected function casts(): array
    {
        return [
            'channel' => RegistrationChannel::class,
            'status' => RegistrationStatus::class,
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'test_score' => 'decimal:2',
            'interview_score' => 'decimal:2',
            'submitted_at' => 'datetime',
            'verified_at' => 'datetime',
            're_registered_at' => 'datetime',
            'withdrawn_at' => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('pendaftaran')
            ->logOnly(['status', 'registration_number', 'admission_path_id', 'submitted_at', 'test_score', 'interview_score', 'accepted_school_id', 're_registered_at', 'withdrawn_at'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<AcademicYear, $this>
     */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /**
     * @return BelongsTo<AdmissionPath, $this>
     */
    public function admissionPath(): BelongsTo
    {
        return $this->belongsTo(AdmissionPath::class);
    }

    /**
     * @return BelongsTo<OriginSchool, $this>
     */
    public function originSchool(): BelongsTo
    {
        return $this->belongsTo(OriginSchool::class);
    }

    /**
     * @return HasOne<Applicant, $this>
     */
    public function applicant(): HasOne
    {
        return $this->hasOne(Applicant::class);
    }

    /**
     * Chosen schools, first choice first.
     *
     * @return HasMany<RegistrationChoice, $this>
     */
    public function choices(): HasMany
    {
        return $this->hasMany(RegistrationChoice::class)->orderBy('priority');
    }

    /**
     * @return BelongsTo<School, $this>
     */
    public function acceptedSchool(): BelongsTo
    {
        return $this->belongsTo(School::class, 'accepted_school_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * Limit the query to registrations that list the given school among their choices.
     *
     * @param  Builder<Registration>  $query
     */
    public function scopeChoosingSchool(Builder $query, int $schoolId): void
    {
        $query->whereHas('choices', fn (Builder $choices) => $choices->where('school_id', $schoolId));
    }

    /**
     * Limit the query to what a staff member may see: everything for regency
     * staff, only registrations choosing their school for school staff.
     *
     * @param  Builder<Registration>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $query->when($user->school_id !== null, fn (Builder $query) => $query->choosingSchool($user->school_id));
    }

    /**
     * @return HasMany<Guardian, $this>
     */
    public function guardians(): HasMany
    {
        return $this->hasMany(Guardian::class);
    }

    /**
     * @return HasMany<RegistrationGrade, $this>
     */
    public function grades(): HasMany
    {
        return $this->hasMany(RegistrationGrade::class)->orderBy('semester');
    }

    /**
     * @return HasMany<RegistrationAchievement, $this>
     */
    public function achievements(): HasMany
    {
        return $this->hasMany(RegistrationAchievement::class);
    }

    /**
     * @return HasMany<RegistrationDocument, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(RegistrationDocument::class);
    }

    public function pathType(): ?PathType
    {
        return $this->admissionPath?->type;
    }

    /**
     * Whether the applicant may still change the form. A draft can be edited
     * while registration is open; a returned form until selection ends.
     */
    public function isEditable(?CarbonInterface $date = null): bool
    {
        $today = ($date ?? now())->toDateString();

        return match ($this->status) {
            RegistrationStatus::Draft => $this->academicYear->isRegistrationOpen($date),
            RegistrationStatus::NeedsRevision => $today <= $this->academicYear->selection_ends_on->toDateString(),
            default => false,
        };
    }

    /**
     * Wizard steps for this registration. Prestasi is only asked on the Prestasi path.
     *
     * @return list<RegistrationStep>
     */
    public function steps(): array
    {
        return array_values(array_filter(
            RegistrationStep::cases(),
            fn (RegistrationStep $step): bool => $step !== RegistrationStep::Achievements || $this->pathType() === PathType::Achievement,
        ));
    }

    /**
     * What is still missing before the form can be submitted, keyed by step value.
     *
     * @return array<string, list<string>>
     */
    public function missingItems(): array
    {
        $this->loadMissing(['applicant', 'guardians', 'grades', 'achievements', 'documents', 'admissionPath', 'choices']);

        $applicant = $this->applicant;
        $missing = [];

        if ($this->admissionPath === null) {
            $missing[RegistrationStep::Path->value][] = 'Jalur pendaftaran belum dipilih.';
        }

        if ($this->origin_school_id === null || blank($applicant?->nik)) {
            $missing[RegistrationStep::Registration->value][] = 'Asal sekolah dan NIK wajib diisi.';
        }

        if ($applicant === null || blank($applicant->gender) || blank($applicant->birth_place) || $applicant->birth_date === null || blank($applicant->religion)) {
            $missing[RegistrationStep::Personal->value][] = 'Data pribadi belum lengkap.';
        }

        foreach (GuardianType::cases() as $type) {
            if ($type->isRequired() && $this->guardians->doesntContain('type', $type)) {
                $missing[RegistrationStep::Guardians->value][] = "Data {$type->label()} belum diisi.";
            }
        }

        if ($applicant === null || blank($applicant->address) || blank($applicant->village) || blank($applicant->phone)) {
            $missing[RegistrationStep::Contact->value][] = 'Alamat dan nomor HP wajib diisi.';
        }

        if ($this->latitude === null || $this->longitude === null) {
            $missing[RegistrationStep::Contact->value][] = 'Titik lokasi rumah belum dipilih di peta.';
        }

        if ($this->choices->isEmpty()) {
            $missing[RegistrationStep::Schools->value][] = 'Pilih minimal satu sekolah tujuan.';
        }

        if ($applicant === null || $applicant->height_cm === null || $applicant->weight_kg === null) {
            $missing[RegistrationStep::Periodic->value][] = 'Tinggi dan berat badan wajib diisi.';
        }

        if ($this->grades->count() < config('spmb.grade_semesters')) {
            $missing[RegistrationStep::Grades->value][] = 'Nilai rapor semester 1–'.config('spmb.grade_semesters').' belum lengkap.';
        }

        if ($this->pathType() === PathType::Achievement && $this->achievements->isEmpty()) {
            $missing[RegistrationStep::Achievements->value][] = 'Jalur Prestasi wajib mencantumkan minimal satu prestasi.';
        }

        if ($this->pathType() !== null) {
            foreach (DocumentType::requiredFor($this->pathType()) as $type) {
                if ($this->documents->doesntContain('type', $type)) {
                    $missing[RegistrationStep::Documents->value][] = "Berkas {$type->label()} belum diunggah.";
                }
            }
        }

        return $missing;
    }

    public function isComplete(): bool
    {
        return $this->missingItems() === [];
    }

    /**
     * Save the home location and refresh the distance to every chosen school.
     */
    public function setLocation(float $latitude, float $longitude): void
    {
        $this->latitude = (string) $latitude;
        $this->longitude = (string) $longitude;
        $this->save();

        $this->refreshChoiceMeasures();
    }

    /**
     * Replace the chosen schools, keeping the given order as priority.
     *
     * @param  list<int>  $schoolIds
     */
    public function syncChoices(array $schoolIds): void
    {
        DB::transaction(function () use ($schoolIds): void {
            $this->choices()->delete();

            foreach (array_values(array_unique($schoolIds)) as $index => $schoolId) {
                $this->choices()->create(['school_id' => $schoolId, 'priority' => $index + 1]);
            }
        });

        $this->unsetRelation('choices');
        $this->refreshChoiceMeasures();
    }

    /**
     * Recalculate the straight-line distance and the zone flag of every choice.
     * A home is in a school's zone when its village is listed in the zone, or
     * when it lies within the school's zone radius.
     */
    public function refreshChoiceMeasures(): void
    {
        $this->load('choices.school.zoneVillages', 'applicant');
        $villageId = $this->applicant?->village_id;

        foreach ($this->choices as $choice) {
            $school = $choice->school;

            $choice->distance_meters = $this->latitude !== null && $this->longitude !== null && $school->hasLocation()
                ? (int) round(Geo::distanceInMeters((float) $this->latitude, (float) $this->longitude, (float) $school->latitude, (float) $school->longitude))
                : null;

            $choice->in_zone = ($villageId !== null && $school->zoneVillages->contains('id', $villageId))
                || ($school->zone_radius_meters !== null && $choice->distance_meters !== null && $choice->distance_meters <= $school->zone_radius_meters);

            $choice->save();
        }
    }

    public function firstChoice(): ?RegistrationChoice
    {
        return $this->choices->first();
    }

    public function averageGrade(): ?float
    {
        return $this->grades->isEmpty() ? null : round((float) $this->grades->avg('average'), 2);
    }

    /**
     * Lock the form and issue the registration number (kept on resubmission).
     */
    public function submit(): void
    {
        if (! in_array($this->status, [RegistrationStatus::Draft, RegistrationStatus::NeedsRevision], true)) {
            throw new LogicException('Only a draft or a returned registration can be submitted.');
        }

        DB::transaction(function (): void {
            if ($this->registration_number === null) {
                $this->registration_number = static::nextRegistrationNumber($this->academicYear, $this->channel);
            }

            $this->status = RegistrationStatus::Submitted;
            $this->submitted_at = now();
            $this->save();
        });
    }

    public function isVerifiable(): bool
    {
        return in_array($this->status, [RegistrationStatus::Submitted, RegistrationStatus::Verified], true);
    }

    /**
     * Mark the data and files as checked. Only verified registrations take part in selection.
     */
    public function verify(User $verifier): void
    {
        if (! $this->isVerifiable()) {
            throw new LogicException('Only a submitted registration can be verified.');
        }

        $this->forceFill([
            'status' => RegistrationStatus::Verified,
            'verified_at' => now(),
            'verified_by' => $verifier->id,
            'revision_note' => null,
        ])->save();
    }

    /**
     * Return the form to the applicant with a note on what to fix.
     */
    public function requestRevision(User $verifier, string $note): void
    {
        if (! $this->isVerifiable()) {
            throw new LogicException('Only a submitted registration can be returned.');
        }

        $this->forceFill([
            'status' => RegistrationStatus::NeedsRevision,
            'verified_at' => null,
            'verified_by' => $verifier->id,
            'revision_note' => $note,
        ])->save();
    }

    /**
     * Highest approved achievement points (0 when there is none).
     */
    public function achievementScore(): int
    {
        return (int) $this->achievements->where('is_approved', true)->max('points');
    }

    /**
     * Whether the applicant can see the selection outcome.
     */
    public function hasPublishedResult(?CarbonInterface $date = null): bool
    {
        return $this->status === RegistrationStatus::Verified && $this->academicYear->hasPublishedResults($date);
    }

    public function isAccepted(): bool
    {
        return $this->accepted_school_id !== null && $this->withdrawn_at === null;
    }

    /**
     * Next number for a year and channel, e.g. 2027-01-0042 (past 9999 it grows to 2027-01-10000).
     *
     * Call it inside a transaction: the academic year row is locked so that
     * simultaneous submissions queue up instead of taking the same number.
     * The last number is read with a lock too, because a plain read in MySQL
     * would see the transaction's older snapshot and miss numbers issued while
     * it waited. Numbers are ordered by length first because they are stored as text.
     */
    public static function nextRegistrationNumber(AcademicYear $academicYear, RegistrationChannel $channel): string
    {
        $prefix = substr($academicYear->name, 0, 4).'-'.$channel->code().'-';

        AcademicYear::query()->whereKey($academicYear->id)->lockForUpdate()->value('id');

        $last = static::query()
            ->where('academic_year_id', $academicYear->id)
            ->where('registration_number', 'like', $prefix.'%')
            ->orderByRaw('LENGTH(registration_number) DESC')
            ->orderByDesc('registration_number')
            ->lockForUpdate()
            ->value('registration_number');

        $sequence = $last === null ? 1 : ((int) substr((string) $last, strlen($prefix))) + 1;

        return $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }
}
