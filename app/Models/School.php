<?php

namespace App\Models;

use App\Enums\SchoolStatus;
use Database\Factories\SchoolFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * A destination school ("SMP tujuan") taking part in SPMB.
 *
 * @property int $id
 * @property string $name
 * @property string $npsn
 * @property SchoolStatus $status
 * @property string|null $address
 * @property string|null $district
 * @property string|null $regency
 * @property string|null $phone
 * @property string|null $email
 * @property string|null $principal_name
 * @property string|null $principal_nip
 * @property string|null $latitude
 * @property string|null $longitude
 * @property int|null $zone_radius_meters
 * @property int|null $capacity
 * @property string|null $logo_path
 * @property string|null $stamp_path
 * @property string|null $signature_path
 * @property bool $is_active
 */
#[Fillable([
    'name', 'npsn', 'status', 'address', 'district', 'regency', 'phone', 'email',
    'principal_name', 'principal_nip', 'latitude', 'longitude', 'zone_radius_meters', 'capacity', 'is_active',
])]
class School extends Model
{
    /** @use HasFactory<SchoolFactory> */
    use HasFactory, LogsActivity;

    /**
     * Uploadable images: column => label. Files live on the private applicant disk.
     */
    public const IMAGES = [
        'logo_path' => 'Logo sekolah',
        'stamp_path' => 'Stempel',
        'signature_path' => 'Tanda tangan kepala sekolah',
    ];

    protected $attributes = [
        'is_active' => true,
    ];

    protected function casts(): array
    {
        return [
            'status' => SchoolStatus::class,
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'zone_radius_meters' => 'integer',
            'capacity' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('sekolah')
            ->logFillable()
            ->logOnly(array_keys(self::IMAGES))
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * Villages whose residents count as living in this school's zone.
     *
     * @return BelongsToMany<Village, $this>
     */
    public function zoneVillages(): BelongsToMany
    {
        return $this->belongsToMany(Village::class, 'school_zones');
    }

    /**
     * @return HasMany<RegistrationChoice, $this>
     */
    public function choices(): HasMany
    {
        return $this->hasMany(RegistrationChoice::class);
    }

    /**
     * @return HasMany<User, $this>
     */
    public function staff(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * @param  Builder<School>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function hasLocation(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }

    /**
     * Seats for an academic year: the school's own capacity, or the
     * regency default set on the academic year.
     */
    public function capacityFor(AcademicYear $academicYear): int
    {
        return $this->capacity ?? $academicYear->total_quota;
    }

    /**
     * Seats per path for an academic year, keyed by path type value.
     *
     * @return array<string, int>
     */
    public function quotasFor(AcademicYear $academicYear): array
    {
        return $academicYear->quotas($this->capacityFor($academicYear));
    }
}
