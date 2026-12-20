<?php

namespace App\Models;

use App\Enums\AdmissionStage;
use App\Enums\PathType;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Factories\AcademicYearFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * An SPMB period ("tahun pelajaran") with its schedule, shared by every school.
 * total_quota is the default capacity for a school that has not set its own.
 *
 * @property int $id
 * @property string $name
 * @property int $total_quota
 * @property CarbonImmutable $registration_starts_on
 * @property CarbonImmutable $registration_ends_on
 * @property CarbonImmutable $selection_starts_on
 * @property CarbonImmutable $selection_ends_on
 * @property CarbonImmutable $announcement_on
 * @property CarbonImmutable $re_registration_starts_on
 * @property CarbonImmutable $re_registration_ends_on
 * @property bool $is_active
 * @property CarbonImmutable|null $selection_ran_at
 * @property CarbonImmutable|null $results_published_at
 */
#[Fillable([
    'name', 'total_quota',
    'registration_starts_on', 'registration_ends_on',
    'selection_starts_on', 'selection_ends_on',
    'announcement_on',
    're_registration_starts_on', 're_registration_ends_on',
])]
class AcademicYear extends Model
{
    /** @use HasFactory<AcademicYearFactory> */
    use HasFactory, LogsActivity;

    /**
     * Schedule columns in chronological order, with their labels.
     */
    public const SCHEDULE = [
        'registration_starts_on' => 'Pendaftaran dibuka',
        'registration_ends_on' => 'Pendaftaran ditutup',
        'selection_starts_on' => 'Seleksi dimulai',
        'selection_ends_on' => 'Seleksi selesai',
        'announcement_on' => 'Pengumuman',
        're_registration_starts_on' => 'Daftar ulang dibuka',
        're_registration_ends_on' => 'Daftar ulang ditutup',
    ];

    protected $attributes = [
        'is_active' => false,
    ];

    protected function casts(): array
    {
        return [
            'total_quota' => 'integer',
            'registration_starts_on' => 'date',
            'registration_ends_on' => 'date',
            'selection_starts_on' => 'date',
            'selection_ends_on' => 'date',
            'announcement_on' => 'date',
            're_registration_starts_on' => 'date',
            're_registration_ends_on' => 'date',
            'is_active' => 'boolean',
            'selection_ran_at' => 'datetime',
            'results_published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::created(function (AcademicYear $academicYear): void {
            foreach (PathType::cases() as $type) {
                $academicYear->paths()->create([
                    'type' => $type,
                    'percentage' => $type->defaultPercentage(),
                    ...$type->defaultWeights(),
                ]);
            }
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('referensi')
            ->logFillable()
            ->logOnly(['is_active'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * @return HasMany<AdmissionPath, $this>
     */
    public function paths(): HasMany
    {
        return $this->hasMany(AdmissionPath::class)->orderBy('id');
    }

    /**
     * The academic year currently used for SPMB, if any.
     */
    public static function active(): ?self
    {
        return static::query()->where('is_active', true)->first();
    }

    /**
     * Make this the only active academic year.
     */
    public function activate(): void
    {
        DB::transaction(function (): void {
            static::query()->whereKeyNot($this->getKey())->where('is_active', true)->get()
                ->each(fn (AcademicYear $other) => $other->forceFill(['is_active' => false])->save());

            $this->forceFill(['is_active' => true])->save();
        });
    }

    public function stageOn(?CarbonInterface $date = null): AdmissionStage
    {
        $today = ($date ?? now())->toDateString();

        return match (true) {
            $today < $this->registration_starts_on->toDateString() => AdmissionStage::NotStarted,
            $today <= $this->registration_ends_on->toDateString() => AdmissionStage::Registration,
            $today <= $this->selection_ends_on->toDateString() => AdmissionStage::Selection,
            $today < $this->announcement_on->toDateString() => AdmissionStage::WaitingAnnouncement,
            $today < $this->re_registration_starts_on->toDateString() => AdmissionStage::Announcement,
            $today <= $this->re_registration_ends_on->toDateString() => AdmissionStage::ReRegistration,
            default => AdmissionStage::Finished,
        };
    }

    public function isRegistrationOpen(?CarbonInterface $date = null): bool
    {
        return $this->stageOn($date) === AdmissionStage::Registration;
    }

    /**
     * Whether selection results are public: published by Dinas and the
     * announcement date has come.
     */
    public function hasPublishedResults(?CarbonInterface $date = null): bool
    {
        return $this->results_published_at !== null
            && ($date ?? now())->toDateString() >= $this->announcement_on->toDateString();
    }

    /**
     * Seats per path for a school capacity (default: the year's default
     * capacity per school), keyed by path type value. Each active path gets
     * percentage × capacity (rounded down); seats left over by rounding
     * go to Domisili. Inactive paths get no seats.
     *
     * @return array<string, int>
     */
    public function quotas(?int $capacity = null): array
    {
        $capacity ??= $this->total_quota;
        $quotas = [];

        foreach ($this->paths as $path) {
            $quotas[$path->type->value] = $path->is_active
                ? intdiv($capacity * $path->percentage, 100)
                : 0;
        }

        $activePercentage = $this->paths->where('is_active', true)->sum('percentage');
        $domicile = $this->paths->first(fn (AdmissionPath $path): bool => $path->type === PathType::Domicile);

        if ($activePercentage === 100 && $domicile !== null && $domicile->is_active) {
            $leftover = $capacity - array_sum($quotas);
            $quotas[$domicile->type->value] = ($quotas[$domicile->type->value] ?? 0) + $leftover;
        }

        return $quotas;
    }
}
