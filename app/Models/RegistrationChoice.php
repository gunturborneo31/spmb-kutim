<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One school an applicant chose, with its priority (1 = first choice).
 * Selection fills in the score, rank and outcome.
 *
 * @property int $id
 * @property int $registration_id
 * @property int $school_id
 * @property int $priority
 * @property int|null $distance_meters
 * @property bool $in_zone
 * @property string|null $score
 * @property int|null $rank
 * @property bool|null $is_accepted
 * @property-read Registration $registration
 * @property-read School $school
 */
#[Fillable(['school_id', 'priority'])]
class RegistrationChoice extends Model
{
    protected $attributes = [
        'in_zone' => false,
    ];

    protected function casts(): array
    {
        return [
            'priority' => 'integer',
            'distance_meters' => 'integer',
            'in_zone' => 'boolean',
            'score' => 'decimal:2',
            'rank' => 'integer',
            'is_accepted' => 'boolean',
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
     * @return BelongsTo<School, $this>
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function distanceLabel(): string
    {
        return $this->distance_meters === null
            ? '-'
            : number_format($this->distance_meters / 1000, 2, ',', '.').' km';
    }
}
