<?php

namespace App\Models;

use App\Enums\PathType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * A path ("jalur") within an academic year, with its quota share and score weights.
 *
 * @property int $id
 * @property int $academic_year_id
 * @property PathType $type
 * @property int $percentage
 * @property bool $is_active
 * @property int $weight_distance
 * @property int $weight_grade
 * @property int $weight_achievement
 * @property int $weight_test
 * @property int $weight_interview
 * @property-read AcademicYear $academicYear
 */
#[Fillable([
    'type', 'percentage', 'is_active',
    'weight_distance', 'weight_grade', 'weight_achievement', 'weight_test', 'weight_interview',
])]
class AdmissionPath extends Model
{
    use LogsActivity;

    /**
     * Score components and their labels. Final score = Σ (component score × weight / 100).
     */
    public const WEIGHTS = [
        'weight_distance' => 'Jarak',
        'weight_grade' => 'Nilai rapor',
        'weight_achievement' => 'Prestasi',
        'weight_test' => 'Tes',
        'weight_interview' => 'Wawancara',
    ];

    protected $attributes = [
        'is_active' => true,
    ];

    protected function casts(): array
    {
        return [
            'type' => PathType::class,
            'percentage' => 'integer',
            'is_active' => 'boolean',
            'weight_distance' => 'integer',
            'weight_grade' => 'integer',
            'weight_achievement' => 'integer',
            'weight_test' => 'integer',
            'weight_interview' => 'integer',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('referensi')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * @return BelongsTo<AcademicYear, $this>
     */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function totalWeight(): int
    {
        return array_sum(array_map(fn (string $field): int => $this->{$field}, array_keys(self::WEIGHTS)));
    }
}
