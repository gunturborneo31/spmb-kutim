<?php

namespace App\Models;

use App\Enums\Gender;
use App\Enums\Religion;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Applicant biodata ("peserta_biodata"), one per registration.
 *
 * @property int $id
 * @property int $registration_id
 * @property string $nisn
 * @property string|null $nik
 * @property string|null $family_card_number
 * @property string $name
 * @property Gender|null $gender
 * @property string|null $birth_place
 * @property CarbonImmutable|null $birth_date
 * @property Religion|null $religion
 * @property string|null $address
 * @property string|null $rt
 * @property string|null $rw
 * @property string|null $village
 * @property int|null $village_id
 * @property string|null $district
 * @property string|null $regency
 * @property string|null $postal_code
 * @property string|null $phone
 * @property string|null $email
 * @property bool $has_kip
 * @property string|null $kip_number
 * @property bool $has_pkh_kps
 * @property string|null $pkh_kps_number
 * @property int|null $height_cm
 * @property int|null $weight_kg
 * @property int|null $head_circumference_cm
 * @property int|null $siblings_count
 * @property int|null $travel_time_minutes
 * @property string|null $transportation
 */
#[Fillable([
    'nisn', 'nik', 'family_card_number', 'name', 'gender', 'birth_place', 'birth_date', 'religion',
    'address', 'rt', 'rw', 'village', 'village_id', 'district', 'regency', 'postal_code', 'phone', 'email',
    'has_kip', 'kip_number', 'has_pkh_kps', 'pkh_kps_number',
    'height_cm', 'weight_kg', 'head_circumference_cm', 'siblings_count', 'travel_time_minutes', 'transportation',
])]
class Applicant extends Model
{
    protected $attributes = [
        'has_kip' => false,
        'has_pkh_kps' => false,
    ];

    protected function casts(): array
    {
        return [
            'gender' => Gender::class,
            'religion' => Religion::class,
            'nik' => 'encrypted',
            'family_card_number' => 'encrypted',
            'birth_date' => 'date',
            'has_kip' => 'boolean',
            'has_pkh_kps' => 'boolean',
            'height_cm' => 'integer',
            'weight_kg' => 'integer',
            'head_circumference_cm' => 'integer',
            'siblings_count' => 'integer',
            'travel_time_minutes' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Registration, $this>
     */
    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    /**
     * @return BelongsTo<Village, $this>
     */
    public function villageRecord(): BelongsTo
    {
        return $this->belongsTo(Village::class, 'village_id');
    }
}
